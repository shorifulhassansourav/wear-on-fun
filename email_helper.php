<?php
// Import PHPMailer classes into the global namespace
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

// Load PHPMailer manually
require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

// Set environment (change to 'production' when deploying)
 $environment = 'development';

function sendEmail($to, $subject, $message, $isHtml = false) {
    global $environment;
    
    $config = require 'email_config.php';
    $settings = $config[$environment];
    
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host = $settings['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $settings['username'];
        $mail->Password = $settings['password'];
        $mail->SMTPSecure = $settings['encryption'];
        $mail->Port = $settings['port'];
        
        // Recipients
        $mail->setFrom($settings['from']['email'], $settings['from']['name']);
        $mail->addAddress($to);
        
        // Content
        $mail->isHTML($isHtml);
        $mail->Subject = $subject;
        $mail->Body = $message;
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        // Log error
        error_log("Email sending failed: " . $mail->ErrorInfo);
        return false;
    }
}

function sendVerificationCode($email, $subject, $message, $verificationCode) {
    global $environment;
    
    // For development, log the code to a file and display it
    if ($environment === 'development') {
        // Create log file if it doesn't exist
        $logFile = 'verification_code_log.txt';
        if (!file_exists($logFile)) {
            // Create the file with empty content
            file_put_contents($logFile, '');
        }
        
        // Log the verification code to the file
        $logMessage = date('Y-m-d H:i:s') . " - Verification Code: $verificationCode for $email\n";
        file_put_contents($logFile, $logMessage, FILE_APPEND);
        
        // Display the code on the page for development
        echo '<div class="alert alert-info text-center">Development Mode: Verification code is: ' . $verificationCode . '</div>';
        return true;
    }
    
    // For production, send the email
    return sendEmail($email, $subject, $message);
}
?>