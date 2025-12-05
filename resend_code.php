<?php
// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Include email helper
require 'email_helper.php';

// Set content type to JSON
header('Content-Type: application/json');

// Check if verification type is set in session
if (!isset($_SESSION['verification_code']) || !isset($_SESSION['verification_type'])) {
    echo json_encode(['success' => false, 'message' => 'Session expired']);
    exit;
}

// Get POST data
 $data = json_decode(file_get_contents('php://input'), true);
 $type = $data['type'] ?? '';

// Verify the type matches the session
if ($type !== $_SESSION['verification_type']) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

// Generate new verification code
 $verificationCode = rand(1000, 9999);
 $_SESSION['verification_code'] = $verificationCode;

// Send verification code to email
if ($_SESSION['verification_type'] == 'registration') {
    $email = $_SESSION['registration_data']['email'];
    $subject = "Your Registration Verification Code";
} elseif ($_SESSION['verification_type'] == 'login') {
    $email = $_SESSION['verification_user']['email'];
    $subject = "Your Login Verification Code";
} elseif ($_SESSION['verification_type'] == 'password_reset') {
    $email = $_SESSION['verification_user']['email'];
    $subject = "Your Password Reset Verification Code";
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid verification type']);
    exit;
}

 $message = "Your verification code is: " . $verificationCode;

if (sendVerificationCode($email, $subject, $message, $verificationCode)) {
    echo json_encode(['success' => true, 'message' => 'Verification code resent']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to send email']);
}
?>