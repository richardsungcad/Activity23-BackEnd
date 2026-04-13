<?php

namespace App\Http\Controllers;

use App\Database;
use App\Models\User;
use App\Response;
use App\Validator;
use App\Mail\MailService;
use App\Services\VerificationService;

class AuthController
{
    private $mailService;
    private $verificationService;

    public function __construct()
    {
        $this->mailService = new MailService();
        $this->verificationService = new VerificationService();
    }

    public function register()
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

        error_log('Register input: ' . json_encode($input));

        $validator = new Validator($input);
        $validator->validate([
            'name' => 'required|min:2|max:255',
            'email' => 'required|email|unique',
            'password' => 'required|min:6|max:255|confirmed',
            'password_confirmation' => 'required',
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();
            error_log('Validation failed: ' . json_encode($errors));
            foreach ($errors as $field => $messages) {
                error_log("$field: " . implode(', ', $messages));
            }
            Response::validationError($errors);
        }

        if (User::exists($input['email'])) {
            error_log('Email already exists: ' . $input['email']);
            Response::error('Email already exists', 400);
        }

        $verificationCode = bin2hex(random_bytes(16));

        $userId = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
            'verification_code' => $verificationCode,
        ]);

        error_log('User created with ID: ' . $userId);

        // Store verification code locally for dev fallback
        $this->verificationService->store($input['email'], $verificationCode);

        // Send verification email (all emails, real SMTP or local fallback)
        $this->mailService->sendVerificationEmail(
            $input['email'],
            $input['name'],
            $verificationCode
        );

        // Generate verification link
        $verificationLink = $this->verificationService->generateLink($input['email'], $verificationCode);

        Response::success([
            'id' => $userId,
            'email' => $input['email'],
            'verificationCode' => $verificationCode,
            'verificationLink' => $verificationLink,
            'message' => 'Registration successful! Verification email has been sent to ' . $input['email'] . '. Please check your email and click the verification link.',
        ], 'User registered. Verification email sent.', 201);
    }

    public function login()
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

        $validator = new Validator($input);
        $validator->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);

        if ($validator->fails()) {
            Response::validationError($validator->errors());
        }

        $user = User::findByEmail($input['email']);

        if (!$user || !password_verify($input['password'], $user['password'])) {
            Response::error('Invalid email or password', 401);
        }

        if (!$user['verified']) {
            Response::error('Please verify your email before logging in', 403);
        }

        // Remove sensitive data
        unset($user['password'], $user['verification_code'], $user['reset_code']);

        Response::success([
            'user' => $user,
            'token' => $this->generateToken($user['id']),
        ], 'Login successful');
    }

    public function verifyEmail()
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_GET;

        if (empty($input['code']) || empty($input['email'])) {
            Response::error('Invalid verification request', 400);
        }

        $user = User::findByEmail($input['email']);

        if (!$user) {
            Response::notFound('User not found');
        }

        if ($user['verified']) {
            Response::error('Email already verified', 400);
        }

        // Verify using VerificationService
        if (!$this->verificationService->verify($input['email'], $input['code'])) {
            Response::error('Invalid verification code', 400);
        }

        // Update user as verified
        User::update($user['id'], [
            'verified' => 1,
            'verification_code' => null,
        ]);

        Response::success([], 'Email verified successfully');
    }

    public function forgotPassword()
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

        $validator = new Validator($input);
        $validator->validate([
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            Response::validationError($validator->errors());
        }

        $user = User::findByEmail($input['email']);

        if (!$user) {
            // Don't reveal if email exists
            Response::success([], 'If that email is registered, you will receive a password reset link');
            return;
        }

        $resetCode = bin2hex(random_bytes(16));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

        User::update($user['id'], [
            'reset_code' => $resetCode,
            'reset_code_expires' => $expiresAt,
        ]);

        $this->mailService->sendPasswordResetEmail(
            $user['email'],
            $user['name'],
            $resetCode
        );

        Response::success([], 'Password reset link sent to your email');
    }

    public function resetPassword()
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        
        error_log('Reset password request: ' . json_encode($input));

        $validator = new Validator($input);
        $validator->validate([
            'code' => 'required',
            'password' => 'required|min:6|confirmed',
            'password_confirmation' => 'required',
        ]);

        if ($validator->fails()) {
            error_log('Validation failed: ' . json_encode($validator->errors()));
            Response::validationError($validator->errors());
        }

        error_log('Finding user by reset code: ' . ($input['code'] ?? 'NO CODE'));
        $user = User::findByResetCode($input['code']);

        if (!$user) {
            error_log('User not found by reset code');
            Response::error('Invalid reset code', 400);
        }

        error_log('User found. Checking expiration: ' . $user['reset_code_expires']);
        if (strtotime($user['reset_code_expires']) < time()) {
            error_log('Reset code expired');
            Response::error('Reset code has expired', 400);
        }

        error_log('Updating password for user ID: ' . $user['id']);
        User::update($user['id'], [
            'password' => password_hash($input['password'], PASSWORD_BCRYPT),
            'reset_code' => null,
            'reset_code_expires' => null,
        ]);

        Response::success([], 'Password reset successfully');
    }

    public function updateProfile($userId = null)
    {
        // Get userId from token if not provided in URL
        if (!$userId) {
            $userId = $this->getUserIdFromToken();
        }

        if (!$userId) {
            Response::unauthorized();
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $user = User::find($userId);

        if (!$user) {
            Response::notFound('User not found');
        }

        $updateData = [];

        if (!empty($input['name'])) {
            $updateData['name'] = $input['name'];
        }

        if (!empty($input['phone'])) {
            $updateData['phone'] = $input['phone'];
        }

        if (!empty($input['password'])) {
            $validator = new Validator($input);
            $validator->validate([
                'password' => 'min:6',
                'password_confirmation' => 'confirmed',
            ]);

            if ($validator->fails()) {
                Response::validationError($validator->errors());
            }

            $updateData['password'] = password_hash($input['password'], PASSWORD_BCRYPT);
        }

        if (!empty($updateData)) {
            User::update($userId, $updateData);
        }

        $user = User::find($userId);
        unset($user['password'], $user['verification_code'], $user['reset_code']);

        Response::success($user, 'Profile updated successfully');
    }

    public function getProfile()
    {
        $userId = $this->getUserIdFromToken();

        if (!$userId) {
            Response::unauthorized();
        }

        $user = User::find($userId);

        if (!$user) {
            Response::notFound('User not found');
        }

        unset($user['password'], $user['verification_code'], $user['reset_code']);

        Response::success($user);
    }

    public function uploadProfilePicture($userId = null)
    {
        // Get userId from token if not provided in URL
        if (!$userId) {
            $userId = $this->getUserIdFromToken();
        }

        if (!$userId) {
            Response::unauthorized();
        }

        $user = User::find($userId);
        if (!$user) {
            Response::notFound('User not found');
        }

        // Check if file was uploaded
        if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            Response::error('No file uploaded or file upload error', 400);
        }

        $file = $_FILES['file'];
        
        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (!in_array($file['type'], $allowedTypes)) {
            Response::error('Invalid file type. Only JPG, PNG, and GIF are allowed.', 400);
        }

        // Validate file size (max 5MB)
        if ($file['size'] > 5 * 1024 * 1024) {
            Response::error('File size must be less than 5MB', 400);
        }

        // Create uploads directory if it doesn't exist
        $uploadsDir = __DIR__ . '/../../../php-api/uploads/user_' . $userId;
        if (!is_dir($uploadsDir)) {
            mkdir($uploadsDir, 0755, true);
        }

        // Generate unique filename
        $filename = 'profile_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . pathinfo($file['name'], PATHINFO_EXTENSION);
        $filepath = $uploadsDir . '/' . $filename;

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $filepath)) {
            Response::error('Failed to save file', 500);
        }

        // Save profile picture path to database
        $profilePicturePath = '/php-api/uploads/user_' . $userId . '/' . $filename;
        User::update($userId, [
            'profile_picture' => $profilePicturePath
        ]);

        Response::success([
            'profile_picture' => $profilePicturePath
        ], 'Profile picture uploaded successfully');
    }

    public function changePassword($userId = null)
    {
        // Get userId from token if not provided in URL
        if (!$userId) {
            $userId = $this->getUserIdFromToken();
        }

        if (!$userId) {
            Response::unauthorized();
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        
        $validator = new Validator($input);
        $validator->validate([
            'oldPassword' => 'required',
            'newPassword' => 'required|min:6',
            'confirmPassword' => 'required'
        ]);

        if ($validator->fails()) {
            Response::validationError($validator->errors());
        }

        $user = User::find($userId);
        if (!$user) {
            Response::notFound('User not found');
        }

        // Verify old password
        if (!password_verify($input['oldPassword'], $user['password'])) {
            Response::error('Current password is incorrect', 401);
        }

        // Check if new passwords match
        if ($input['newPassword'] !== $input['confirmPassword']) {
            Response::error('New passwords do not match', 400);
        }

        // Update password
        User::update($userId, [
            'password' => password_hash($input['newPassword'], PASSWORD_BCRYPT)
        ]);

        Response::success([], 'Password changed successfully');
    }

    private function generateToken($userId)
    {
        $secret = getenv('JWT_SECRET') ?: 'your-secret-key';
        $header = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = base64_encode(json_encode([
            'user_id' => $userId,
            'iat' => time(),
            'exp' => time() + 3600,
        ]));

        $signature = base64_encode(hash_hmac('sha256', "$header.$payload", $secret, true));

        return "$header.$payload.$signature";
    }

    private function getUserIdFromToken()
    {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? '';

        if (empty($authHeader)) {
            return null;
        }

        preg_match('/Bearer\s+(.+)/', $authHeader, $matches);
        $token = $matches[1] ?? '';

        if (empty($token)) {
            return null;
        }

        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        $payload = json_decode(base64_decode($parts[1]), true);

        return $payload['user_id'] ?? null;
    }

    /**
     * Development endpoint to retrieve verification code
     * Only available in local development
     */
    public function getVerificationCodeForDev($email)
    {
        if (getenv('APP_ENV') !== 'local') {
            Response::error('This endpoint is only available in development', 403);
        }

        $user = User::findByEmail($email);

        if (!$user) {
            Response::notFound('User not found');
        }

        if ($user['verified']) {
            Response::error('User is already verified', 400);
        }

        $verificationLink = "http://localhost:8080/verify-email.html?code=" . $user['verification_code'] . "&email=" . urlencode($user['email']);

        Response::success([
            'email' => $user['email'],
            'verification_code' => $user['verification_code'],
            'verification_link' => $verificationLink,
        ], 'Verification code retrieved for development (dev endpoint)');
    }
}
