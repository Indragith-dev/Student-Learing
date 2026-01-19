<?php
// Email Configuration
// For production, use PHPMailer or SMTP
// For development/testing, we'll use PHP's mail() function

define('SMTP_ENABLED', false); // Set to true for production

// SMTP Settings (for production)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'your-email@gmail.com');
define('SMTP_PASSWORD', 'your-app-password');
define('SMTP_FROM_EMAIL', 'noreply@danceacademy.com');
define('SMTP_FROM_NAME', 'Dance Academy');

// Function to send email
function sendEmail($to, $subject, $message, $from_name = 'Dance Academy') {
    if (SMTP_ENABLED) {
        // Use PHPMailer for production
        // require 'vendor/autoload.php';
        // Implementation with PHPMailer here
        return false;
    } else {
        // Use PHP mail() for development
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: $from_name <noreply@danceacademy.com>" . "\r\n";
        
        return mail($to, $subject, $message, $headers);
    }
}

// Generate random security code
function generateSecurityCode() {
    return sprintf("%06d", mt_rand(100000, 999999));
}

// Function to send password reset email
function sendPasswordResetEmail($email, $code, $user_type) {
    $subject = "Dance Academy - Password Reset Code";
    
    $message = "
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: linear-gradient(135deg, #2563eb, #0ea5e9); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f8fafc; padding: 30px; border-radius: 0 0 10px 10px; }
            .code-box { background: white; border: 3px solid #2563eb; border-radius: 10px; padding: 20px; text-align: center; margin: 20px 0; }
            .code { font-size: 32px; font-weight: bold; color: #2563eb; letter-spacing: 5px; }
            .footer { text-align: center; margin-top: 20px; color: #64748b; font-size: 14px; }
            .btn { display: inline-block; padding: 12px 30px; background: #2563eb; color: white; text-decoration: none; border-radius: 8px; margin: 10px 0; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h1>🩰 Dance Academy</h1>
                <p>Password Reset Request</p>
            </div>
            <div class='content'>
                <p>Hello,</p>
                <p>We received a request to reset your password for your " . ucfirst($user_type) . " account.</p>
                <p>Your password reset security code is:</p>
                
                <div class='code-box'>
                    <div class='code'>" . $code . "</div>
                </div>
                
                <p><strong>This code will expire in 15 minutes.</strong></p>
                <p>If you didn't request this password reset, please ignore this email or contact support if you have concerns.</p>
                
                <p>Best regards,<br>Dance Academy Team</p>
            </div>
            <div class='footer'>
                <p>This is an automated email. Please do not reply.</p>
                <p>&copy; " . date('Y') . " Dance Academy. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";
    
    return sendEmail($email, $subject, $message);
}
?>