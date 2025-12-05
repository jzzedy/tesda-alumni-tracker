<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

define('MAIL_HOST', 'smtp.gmail.com');  // Gmail SMTP server
define('MAIL_PORT', 587);                // TLS port
define('MAIL_USERNAME', 'tesdatest35@gmail.com');  //yung mag sesend sa alumni
define('MAIL_PASSWORD', 'eftnpvjxezacbvcj');     // Gmail App Password (not regular password)
define('MAIL_FROM_EMAIL', 'tesdatest35@gmail.com'); //lagay nyo dito yung sender.
define('MAIL_FROM_NAME', 'TESDA Alumni Tracker');
define('MAIL_ENCRYPTION', 'tls');        //for port 465


function send_email($to_email, $to_name, $subject, $body, $is_html = true) {
    $mail = new PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = MAIL_ENCRYPTION;
        $mail->Port       = MAIL_PORT;
        
        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($to_email, $to_name);
        
        $mail->isHTML($is_html);
        $mail->Subject = $subject;
        $mail->Body    = $body;
        
        if ($is_html) {
            $mail->AltBody = strip_tags($body);
        }
        
        $mail->send();
        return true;
        
    } catch (Exception $e) {
        error_log("Email Error: {$mail->ErrorInfo}");
        return false;
    }
}

function get_welcome_email($name) {
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
            <h2 style='color: #0d6efd;'>Welcome to TESDA Alumni Tracker!</h2>
            <p>Dear {$name},</p>
            <p>Thank you for registering with the TESDA Alumni Tracking System.</p>
            <p>You can now login and:</p>
            <ul>
                <li>Update your profile information</li>
                <li>Upload your certificates</li>
                <li>Update employment status</li>
                <li>Receive important reminders</li>
            </ul>
            <p><a href='" . get_base_url() . "/login.php' style='background: #0d6efd; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>Login Now</a></p>
            <hr style='margin: 20px 0;'>
            <p style='font-size: 12px; color: #666;'>TESDA Provincial Office - Baler, Aurora</p>
        </div>
    </body>
    </html>
    ";
}

function get_password_reset_email($name, $reset_link) {
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
            <h2 style='color: #0d6efd;'>Password Reset Request</h2>
            <p>Dear {$name},</p>
            <p>We received a request to reset your password. Click the button below to create a new password:</p>
            <p><a href='{$reset_link}' style='background: #0d6efd; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>Reset Password</a></p>
            <p>This link will expire in 1 hour.</p>
            <p>If you didn't request this, please ignore this email.</p>
            <hr style='margin: 20px 0;'>
            <p style='font-size: 12px; color: #666;'>TESDA Provincial Office - Baler, Aurora</p>
        </div>
    </body>
    </html>
    ";
}

function get_reminder_email($name, $subject, $message, $due_date = null) {
    $due_text = $due_date ? "<p><strong>Due Date:</strong> " . date('F d, Y', strtotime($due_date)) . "</p>" : "";
    
    return "
    <html>
    <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
        <div style='max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;'>
            <h2 style='color: #0d6efd;'>{$subject}</h2>
            <p>Dear {$name},</p>
            <p>{$message}</p>
            {$due_text}
            <p><a href='" . get_base_url() . "/alumni/reminders.php' style='background: #0d6efd; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>View in Dashboard</a></p>
            <hr style='margin: 20px 0;'>
            <p style='font-size: 12px; color: #666;'>TESDA Provincial Office - Baler, Aurora</p>
        </div>
    </body>
    </html>
    ";
}

function get_base_url() {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
    $host = $_SERVER['HTTP_HOST'];
    return $protocol . "://" . $host . "/tesda-alumni-tracker";
}

function get_verification_email($full_name, $verification_link) {
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #0033A0; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
            .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
            .button { display: inline-block; padding: 12px 30px; background: #0033A0; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h2>Email Verification Required</h2>
            </div>
            <div class="content">
                <p>Dear ' . htmlspecialchars($full_name) . ',</p>
                
                <p>Thank you for registering with TESDA Alumni Tracker!</p>
                
                <p>To complete your registration and activate your account, please verify your email address by clicking the button below:</p>
                
                <div style="text-align: center;">
                    <a href="' . htmlspecialchars($verification_link) . '" class="button">Verify Email Address</a>
                </div>
                
                <p>Or copy and paste this link into your browser:</p>
                <p style="word-break: break-all; color: #0033A0;">' . htmlspecialchars($verification_link) . '</p>
                
                <p><strong>This link will expire in 24 hours.</strong></p>
                
                <p>If you did not create an account, please ignore this email.</p>
                
                <p>Best regards,<br>
                TESDA Aurora Provincial Office<br>
                Baler, Aurora</p>
            </div>
            <div class="footer">
                <p>This is an automated message. Please do not reply to this email.</p>
            </div>
        </div>
    </body>
    </html>';
    
    return $html;
}
?>