<?php

namespace App\Services;

class VerificationService
{
    private $storageDir;

    public function __construct()
    {
        $this->storageDir = __DIR__ . '/../../php-api/verifications';
        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0777, true);
        }
    }

    /**
     * Store verification code for a user
     */
    public function store($email, $code, $expiresIn = 86400)
    {
        $data = [
            'email' => $email,
            'code' => $code,
            'createdAt' => date('Y-m-d H:i:s'),
            'expiresAt' => date('Y-m-d H:i:s', time() + $expiresIn),
        ];

        $filename = $this->storageDir . '/' . md5($email) . '.json';
        file_put_contents($filename, json_encode($data, JSON_PRETTY_PRINT));
        error_log("Verification stored for: $email");

        return $data;
    }

    /**
     * Get verification code for a user
     */
    public function get($email)
    {
        $filename = $this->storageDir . '/' . md5($email) . '.json';
        
        if (!file_exists($filename)) {
            return null;
        }

        $data = json_decode(file_get_contents($filename), true);

        // Check if expired
        if (strtotime($data['expiresAt']) < time()) {
            @unlink($filename);
            error_log("Verification code expired for: $email");
            return null;
        }

        return $data;
    }

    /**
     * Verify and delete the verification record
     */
    public function verify($email, $code)
    {
        $verification = $this->get($email);

        if (!$verification) {
            return false;
        }

        if ($verification['code'] !== $code) {
            return false;
        }

        // Delete the verification record
        $filename = $this->storageDir . '/' . md5($email) . '.json';
        @unlink($filename);

        error_log("Verification successful for: $email");
        return true;
    }

    /**
     * Generate verification link
     */
    public function generateLink($email, $code)
    {
        return "http://localhost:8080/verify-email.html?code=$code&email=" . urlencode($email);
    }
}
