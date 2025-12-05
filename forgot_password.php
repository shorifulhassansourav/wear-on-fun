<?php
include 'email_helper.php';
include 'header.php';
 $pageTitle = 'Forgot Password';
include 'config/db.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['credential'])) {
    $credential = $_POST['credential'];
    
    // Check if credential is phone or email
    if (filter_var($credential, FILTER_VALIDATE_EMAIL)) {
        // It's an email
        $stmt = $pdo->prepare("SELECT phone, email, name, address FROM accounts WHERE email = ?");
    } else {
        // It's a phone number
        $stmt = $pdo->prepare("SELECT phone, email, name, address FROM accounts WHERE phone = ?");
    }
    
    $stmt->execute([$credential]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Generate 4-digit verification code
        $verificationCode = rand(1000, 9999);
        
        // Store verification code and user info in session
        $_SESSION['verification_code'] = $verificationCode;
        $_SESSION['verification_user'] = $user;
        $_SESSION['verification_type'] = 'password_reset';
        
        // Send verification code to email
        $subject = "Your Password Reset Verification Code";
        $message = "Your verification code for password reset is: " . $verificationCode;

        if (sendVerificationCode($user['email'], $subject, $message, $verificationCode)) {
            // Redirect to reset password page
            header('Location: reset_password.php');
            exit;
        } else {
            echo '<div class="alert alert-danger text-center">Failed to send verification code. Please try again.</div>';
        }
    } else {
        echo '<div class="alert alert-danger text-center">Phone number or email not found.</div>';
    }
}
?>

<main class="py-5" style="background: #fff; min-height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card p-4 shadow-sm rounded-3">
                    <h2 class="fw-bold mb-4 text-center">Forgot Password</h2>
                    <p class="text-center mb-4">Enter your phone number or email address to reset your password.</p>
                    <form method="POST" action="forgot_password.php" class="text-start">
                        <div class="mb-3">
                            <label for="credential" class="form-label fw-bold">Phone Number or Email</label>
                            <input type="text" name="credential" id="credential" class="form-control rounded-3" placeholder="e.g., 01712345678 or user@example.com" required>
                        </div>
                        <button type="submit" class="btn btn-dark rounded-pill px-5 py-3 fs-4 w-100">Send Verification Code</button>
                    </form>
                    <div class="text-center mt-3">
                        <p>Remembered your password? <a href="login.php">Login</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<?php include 'footer.php'; ?>