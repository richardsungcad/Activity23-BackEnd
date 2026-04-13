<?php

namespace App\Mail;

use App\Database;

class MailService
{
    public function sendVerificationEmail($email, $name, $verificationCode)
    {
        try {
            $subject = 'Email Verification - Richard Tools Hub';
            $verificationLink = "http://localhost:8080/verify-email.html?code=$verificationCode&email=" . urlencode($email);

            $htmlBody = "
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f5f5f5; }
                        .content { background: white; padding: 20px; border-radius: 5px; }
                        .button { background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 10px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='content'>
                            <h2>Email Verification</h2>
                            <p>Hello $name,</p>
                            <p>Thank you for registering! Please verify your email address to activate your account.</p>
                            <a href='$verificationLink' class='button'>Verify Email</a>
                            <p>Or copy this code: <strong>$verificationCode</strong></p>
                            <p>This link expires in 24 hours.</p>
                        </div>
                    </div>
                </body>
                </html>
            ";

            return $this->sendMail($email, $name, $subject, $htmlBody);
        } catch (\Exception $e) {
            error_log("Mail error: " . $e->getMessage());
            return false;
        }
    }

    public function sendPasswordResetEmail($email, $name, $resetCode)
    {
        try {
            $subject = 'Password Reset - Richard Tools Hub';
            $resetLink = "http://localhost:8080/reset-password.html?code=$resetCode&email=" . urlencode($email);

            $htmlBody = "
                <html>
                <head>
                    <style>
                        body { font-family: Arial, sans-serif; }
                        .container { max-width: 600px; margin: 0 auto; padding: 20px; background: #f5f5f5; }
                        .content { background: white; padding: 20px; border-radius: 5px; }
                        .button { background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 10px; }
                    </style>
                </head>
                <body>
                    <div class='container'>
                        <div class='content'>
                            <h2>Password Reset Request</h2>
                            <p>Hello $name,</p>
                            <p>We received a request to reset your password. Click the button below to reset it.</p>
                            <a href='$resetLink' class='button'>Reset Password</a>
                            <p>Or copy this code: <strong>$resetCode</strong></p>
                            <p>This link expires in 1 hour.</p>
                            <p>If you didn't request this, please ignore this email.</p>
                        </div>
                    </div>
                </body>
                </html>
            ";

            return $this->sendMail($email, $name, $subject, $htmlBody);
        } catch (\Exception $e) {
            error_log("Mail error: " . $e->getMessage());
            return false;
        }
    }

    private function sendMail($toEmail, $toName, $subject, $htmlBody)
    {
        $fromEmail = getenv('MAIL_FROM_ADDRESS') ?: 'noreply@example.com';
        $fromName = getenv('MAIL_FROM_NAME') ?: 'Richard Tools Hub';

        error_log("=== EMAIL SEND ATTEMPT ===");
        error_log("To: $toEmail");
        error_log("Subject: $subject");
        
        // Always log to file for development reference
        $this->logEmailToFile($toEmail, $toName, $subject, $htmlBody, "[QUEUED]");
        
        // Try sending via SMTP
        $smtpHost = getenv('MAIL_HOST');
        $smtpPort = getenv('MAIL_PORT') ?: 465;
        $smtpUsername = getenv('MAIL_USERNAME');
        $smtpPassword = getenv('MAIL_PASSWORD');
        
        if ($smtpHost && $smtpUsername && $smtpPassword) {
            error_log("Attempting SMTP send to: $smtpHost:$smtpPort");
            if ($this->sendViaSMTP($toEmail, $toName, $subject, $htmlBody, $fromEmail, $fromName, $smtpHost, $smtpPort, $smtpUsername, $smtpPassword)) {
                error_log("SMTP send succeeded");
                return true;
            }
            error_log("SMTP send failed, trying PHP mail() function as fallback");
            
            // Try PHP mail() function as fallback
            $headers = "From: \"$fromName\" <$fromEmail>\r\n";
            $headers .= "To: \"$toName\" <$toEmail>\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            
            if (@mail($toEmail, $subject, $htmlBody, $headers)) {
                error_log("Email sent successfully via PHP mail()");
                return true;
            }
            error_log("PHP mail() also failed, email queued for pickup");
        }
        
        // For development: email is logged and available via dev endpoint
        error_log("Email queued. Access via: http://localhost:5000/dev/verify-code/$toEmail");
        return true;
    }
    
    private function sendViaSMTP($toEmail, $toName, $subject, $htmlBody, $fromEmail, $fromName, $host, $port, $username, $password)
    {
        try {
            $eol = "\r\n";
            
            error_log("=== GMAIL SMTP (Port $port) ===");
            
            // Port 465 = SSL from start, Port 587 = STARTTLS
            $isSSLPort = ($port == 465);
            
            if ($isSSLPort) {
                // Port 465: Use SSL from the start
                $socket = @fsockopen(
                    "ssl://$host",
                    $port,
                    $errno,
                    $errstr,
                    30
                );
            } else {
                // Port 587: Plain connection, will upgrade with STARTTLS
                $socket = @fsockopen(
                    "tcp://$host",
                    $port,
                    $errno,
                    $errstr,
                    30
                );
            }
            
            if (!$socket) {
                error_log("❌ Connection failed: $errstr (Code: $errno)");
                return false;
            }
            
            error_log("✓ Connected via " . ($isSSLPort ? "SSL" : "TCP"));
            stream_set_blocking($socket, true);
            stream_set_timeout($socket, 30);
            
            // Read server greeting
            $response = fgets($socket, 1024);
            error_log("Server: " . trim($response));
            
            if (strpos($response, '220') === false) {
                fclose($socket);
                error_log("❌ Invalid greeting");
                return false;
            }
            
            // Send EHLO
            fputs($socket, "EHLO " . gethostname() . $eol);
            $response = fgets($socket, 1024);
            
            // Read multiline EHLO response
            while ($response && strpos($response, '250 ') !== 0) {
                $response = fgets($socket, 1024);
            }
            
            // If not SSL, upgrade to TLS
            if (!$isSSLPort) {
                fputs($socket, "STARTTLS" . $eol);
                $response = fgets($socket, 1024);
                error_log("STARTTLS: " . trim($response));
                
                if (strpos($response, '220') === false) {
                    fclose($socket);
                    error_log("❌ STARTTLS not ready");
                    return false;
                }
                
                // Disable certificate verification for Windows MAMP compatibility
                stream_context_set_option($socket, 'ssl', 'verify_peer', false);
                stream_context_set_option($socket, 'ssl', 'verify_peer_name', false);
                stream_context_set_option($socket, 'ssl', 'allow_self_signed', true);
                
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    error_log("❌ TLS failed");
                    fclose($socket);
                    return false;
                }
                
                error_log("✓ TLS enabled");
            } else {
                error_log("✓ SSL already established");
            }
            
            // Send EHLO after TLS/SSL
            fputs($socket, "EHLO " . gethostname() . $eol);
            $response = fgets($socket, 1024);
            while ($response && strpos($response, '250 ') !== 0) {
                $response = fgets($socket, 1024);
            }
            
            // Authenticate
            fputs($socket, "AUTH LOGIN" . $eol);
            $response = fgets($socket, 1024);
            
            if (strpos($response, '334') === false) {
                fclose($socket);
                error_log("❌ AUTH not supported");
                return false;
            }
            
            fputs($socket, base64_encode($username) . $eol);
            $response = fgets($socket, 1024);
            
            fputs($socket, base64_encode($password) . $eol);
            $response = fgets($socket, 1024);
            error_log("Auth: " . trim($response));
            
            if (strpos($response, '235') === false) {
                fclose($socket);
                error_log("❌ Auth failed");
                return false;
            }
            
            error_log("✓ Authenticated");
            
            // Send email
            fputs($socket, "MAIL FROM:<$fromEmail>" . $eol);
            fgets($socket, 1024);
            
            fputs($socket, "RCPT TO:<$toEmail>" . $eol);
            fgets($socket, 1024);
            
            fputs($socket, "DATA" . $eol);
            fgets($socket, 1024);
            
            $message = "From: \"$fromName\" <$fromEmail>" . $eol;
            $message .= "To: \"$toName\" <$toEmail>" . $eol;
            $message .= "Subject: $subject" . $eol;
            $message .= "MIME-Version: 1.0" . $eol;
            $message .= "Content-Type: text/html; charset=UTF-8" . $eol;
            $message .= $eol;
            $message .= $htmlBody . $eol . $eol;
            $message .= "." . $eol;
            
            fputs($socket, $message);
            $response = fgets($socket, 1024);
            
            if (strpos($response, '250') === false) {
                fclose($socket);
                error_log("❌ Email rejected");
                return false;
            }
            
            fputs($socket, "QUIT" . $eol);
            fclose($socket);
            
            error_log("✅ EMAIL SENT successfully!");
            return true;
            
        } catch (\Exception $e) {
            error_log("❌ Exception: " . $e->getMessage());
            return false;
        }
    }
    
    private function logEmailToFile($toEmail, $toName, $subject, $htmlBody, $status = "")
    {
        try {
            $logDir = __DIR__ . '/../../php-api/mail-logs';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0777, true);
            }
            
            $timestamp = date('Y-m-d H:i:s');
            $logFile = $logDir . '/emails.log';
            $logEntry = "[$timestamp] $status To: $toEmail ($toName)\nSubject: $subject\n\n$htmlBody\n" . str_repeat("=", 80) . "\n\n";
            file_put_contents($logFile, $logEntry, FILE_APPEND);
            return true;
        } catch (\Exception $e) {
            error_log("Failed to log email: " . $e->getMessage());
            return false;
        }
    }
}
