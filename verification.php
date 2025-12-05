<?php
include 'header.php';
 $pageTitle = 'Verification';
include 'config/db.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if verification code is set in session
if (!isset($_SESSION['verification_code']) || !isset($_SESSION['verification_type'])) {
    header('Location: index.php');
    exit;
}

// Handle verification form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verification_code'])) {
    $enteredCode = $_POST['verification_code'];
    
    if ($enteredCode == $_SESSION['verification_code']) {
        // Verification successful
        if ($_SESSION['verification_type'] == 'registration') {
            // Complete registration
            $userData = $_SESSION['registration_data'];
            
            $stmt = $pdo->prepare("INSERT INTO accounts (phone, email, password) VALUES (?, ?, ?)");
            if ($stmt->execute([$userData['phone'], $userData['email'], $userData['password']])) {
                // Set session variables
                $_SESSION['user_phone'] = $userData['phone'];
                $_SESSION['user_email'] = $userData['email'];
                
                // Clear verification data
                unset($_SESSION['verification_code']);
                unset($_SESSION['registration_data']);
                unset($_SESSION['verification_type']);
                
                header('Location: profile.php');
                exit;
            } else {
                $error = "Registration failed. Please try again.";
            }
        } elseif ($_SESSION['verification_type'] == 'login') {
            // Complete login
            $user = $_SESSION['verification_user'];
            
            // Set session variables
            $_SESSION['user_phone'] = $user['phone'];
            $_SESSION['user_email'] = $user['email'];
            
            // Clear verification data
            unset($_SESSION['verification_code']);
            unset($_SESSION['verification_user']);
            unset($_SESSION['verification_type']);
            
            header('Location: profile.php');
            exit;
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
                    <h2 class="fw-bold mb-4 text-center">Verification</h2>
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    <p class="text-center mb-4">We've sent a 4-digit verification code to your email address. Please enter it below.</p>
                    <form method="POST" action="verification.php" class="text-start">
                        <div class="mb-3">
                            <label for="verification_code" class="form-label fw-bold">Verification Code</label>
                            <input type="text" name="verification_code" id="verification_code" class="form-control rounded-3" pattern="[0-9]{4}" maxlength="4" placeholder="Enter 4-digit code" required>
                        </div>
                        <button type="submit" class="btn btn-dark rounded-pill px-5 py-3 fs-4 w-100">Verify</button>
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
            type: '<?php echo $_SESSION['verification_type']; ?>'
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
</script>

<?php include 'footer.php'; ?>