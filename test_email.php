<?php
include 'email_helper.php';

// Test sending a verification code
 $testEmail = 'test@example.com';
 $testSubject = 'Test Verification Code';
 $testMessage = 'This is a test verification code';
 $testCode = rand(1000, 9999);

echo "<h1>Testing Email Functionality</h1>";
echo "<p>Test Email: $testEmail</p>";
echo "<p>Test Code: $testCode</p>";

 $result = sendVerificationCode($testEmail, $testSubject, $testMessage, $testCode);

if ($result) {
    echo "<p>Email sent successfully!</p>";
} else {
    echo "<p>Failed to send email.</p>";
}

// Check if the log file exists and has content
 $logFile = 'verification_code_log.txt';
if (file_exists($logFile)) {
    echo "<h2>Log File Content:</h2>";
    echo "<pre>" . file_get_contents($logFile) . "</pre>";
} else {
    echo "<p>Log file does not exist.</p>";
}
?>