<?php
include 'email_helper.php';
include 'header.php';
 $pageTitle = 'Reset Password';
include 'config/db.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if verification code is set in session and type is password_reset
if (!isset($_SESSION['verification_code']) || !isset($_SESSION['verification_type']) || $_SESSION['verification_type'] !== 'password_reset') {
    header('Location: forgot_password.php');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verification_code']) && isset($_POST['password'])) {
    $enteredCode = $_POST['verification_code'];
    $newPassword = $_POST['password'];
    
    if ($enteredCode == $_SESSION['verification_code']) {
        // Verification successful, update password
        $user = $_SESSION['verification_user'];
        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
        
        // Use phone number as identifier (since accounts table doesn't have id column)
        $stmt = $pdo->prepare("UPDATE accounts SET password = ? WHERE phone = ?");
        if ($stmt->execute([$hashedPassword, $user['phone']])) {
            // Clear verification data
            unset($_SESSION['verification_code']);
            unset($_SESSION['verification_user']);
            unset($_SESSION['verification_type']);
            
            // Redirect to login page with success message
            header('Location: login.php?reset=success');
            exit;
        } else {
            $error = "Failed to reset password. Please try again.";
        }
    } else {
        $error = "Invalid verification code. Please try again.";
    }
}
?>

<main class="py-5" style="background: #fff; min-height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card p-4 shadow-sm rounded-3">
                    <h2 class="fw-bold mb-4 text-center">Reset Password</h2>
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    <p class="text-center mb-4">We've sent a 4-digit verification code to your email address. Please enter it below and set a new password.</p>
                    <form method="POST" action="reset_password.php" class="text-start">
                        <div class="mb-3">
                            <label for="verification_code" class="form-label fw-bold">Verification Code</label>
                            <input type="text" name="verification_code" id="verification_code" class="form-control rounded-3" pattern="[0-9]{4}" maxlength="4" placeholder="Enter 4-digit code" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label fw-bold">New Password</label>
                            <input type="password" name="password" id="password" class="form-control rounded-3" required>
                        </div>
                        <div class="mb-3">
                            <label for="confirm_password" class="form-label fw-bold">Confirm New Password</label>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control rounded-3" required>
                        </div>
                        <button type="submit" class="btn btn-dark rounded-pill px-5 py-3 fs-4 w-100">Reset Password</button>
                    </form>
                    <div class="text-center mt-3">
                        <p>Didn't receive the code? <a href="#" id="resendCode">Resend</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.getElementById('resendCode').addEventListener('click', function(e) {
    e.preventDefault();
    
    // Show loading state
    this.textContent = 'Sending...';
    this.disabled = true;
    
    // Make AJAX request to resend verification code
    fetch('resend_code.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            type: 'password_reset'
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Verification code resent successfully!');
        } else {
            alert('Failed to resend verification code. Please try again.');
        }
        
        // Reset button
        this.textContent = 'Resend';
        this.disabled = false;
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred. Please try again.');
        
        // Reset button
        this.textContent = 'Resend';
        this.disabled = false;
    });
});

// Password confirmation validation
document.querySelector('form').addEventListener('submit', function(e) {
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    if (password !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match. Please try again.');
    }
});
</script>

<?php include 'footer.php'; ?>