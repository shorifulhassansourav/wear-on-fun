<?php
include 'email_helper.php';
include 'header.php';
 $pageTitle = 'Login';
include 'config/db.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Show success message if password was reset
if (isset($_GET['reset']) && $_GET['reset'] === 'success') {
    echo '<div class="alert alert-success text-center">Your password has been reset successfully. Please login with your new password.</div>';
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['credential']) && isset($_POST['password'])) {
    $credential = $_POST['credential'];
    $password = $_POST['password'];
    
    // Check if credential is phone or email
    if (filter_var($credential, FILTER_VALIDATE_EMAIL)) {
        // It's an email
        $stmt = $pdo->prepare("SELECT * FROM accounts WHERE email = ?");
    } else {
        // It's a phone number
        $stmt = $pdo->prepare("SELECT * FROM accounts WHERE phone = ?");
    }
    
    $stmt->execute([$credential]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        // Generate 4-digit verification code
        $verificationCode = rand(1000, 9999);
        
        // Store verification code and user info in session
        $_SESSION['verification_code'] = $verificationCode;
        $_SESSION['verification_user'] = $user;
        $_SESSION['verification_type'] = 'login';
        
        // Send verification code to email
 $subject = "Your Login Verification Code";
 $message = "Your verification code is: " . $verificationCode;

if (sendVerificationCode($user['email'], $subject, $message, $verificationCode)) {
    // Redirect to verification page
    header('Location: verification.php');
    exit;
} else {
    echo '<div class="alert alert-danger text-center">Failed to send verification code. Please try again.</div>';
}
    } else {
        echo '<div class="alert alert-danger text-center">Invalid credentials or password.</div>';
    }
}
?>

<main class="py-5" style="background: #fff; min-height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card p-4 shadow-sm rounded-3">
                    <h2 class="fw-bold mb-4 text-center">Login</h2>
                    <form method="POST" action="login.php" class="text-start">
                        <div class="mb-3">
                            <label for="credential" class="form-label fw-bold">Phone Number or Email</label>
                            <input type="text" name="credential" id="credential" class="form-control rounded-3" placeholder="e.g., 01712345678 or user@example.com" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label fw-bold">Password</label>
                            <input type="password" name="password" id="password" class="form-control rounded-3" required>
                        </div>
                        <button type="submit" class="btn btn-dark rounded-pill px-5 py-3 fs-4 w-100">Login</button>
                    </form>
                    <div class="text-center mt-3">
                        <p><a href="forgot_password.php">Forgot Password?</a></p>
                        <p>Don't have an account? <a href="register.php">Register here</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<?php include 'footer.php'; ?>