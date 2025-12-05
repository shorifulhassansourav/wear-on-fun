<?php
include 'email_helper.php';
include 'header.php';
 $pageTitle = 'Register';
include 'config/db.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    // Validate both phone and email are provided
    if (empty($phone)) {
        $error = "Phone number is required.";
    } elseif (!preg_match('/^[0-9]{10,11}$/', $phone)) {
        $error = "Please provide a valid phone number (10-11 digits).";
    } elseif (empty($email)) {
        $error = "Email address is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please provide a valid email address.";
    } else {
        // Check if phone already exists
        $stmt = $pdo->prepare("SELECT phone FROM accounts WHERE phone = ?");
        $stmt->execute([$phone]);
        if ($stmt->fetch()) {
            $error = "Phone number already registered. Please login instead.";
        } else {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT email FROM accounts WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Email address already registered. Please login instead.";
            }
        }
        
        // If no errors, proceed with registration
        if (!isset($error)) {
            // Generate 4-digit verification code
            $verificationCode = rand(1000, 9999);
            
            // Store user data and verification code in session
            $_SESSION['verification_code'] = $verificationCode;
            $_SESSION['registration_data'] = [
                'phone' => $phone,
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT)
            ];
            $_SESSION['verification_type'] = 'registration';
            
            // Send verification code to email
 $subject = "Your Registration Verification Code";
 $message = "Your verification code is: " . $verificationCode;

if (sendVerificationCode($email, $subject, $message, $verificationCode)) {
                // Redirect to verification page
                header('Location: verification.php');
                exit;
            } else {
                $error = "Failed to send verification code. Please try again.";
            }
        }
    }
}
?>

<main class="py-5" style="background: #fff; min-height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card p-4 shadow-sm rounded-3">
                    <h2 class="fw-bold mb-4 text-center">Create Account</h2>
                    <?php if (isset($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>
                    <form method="POST" action="register.php" class="text-start">
                        <div class="mb-3">
                            <label for="phone" class="form-label fw-bold">Phone Number *</label>
                            <input type="tel" name="phone" id="phone" class="form-control rounded-3" pattern="[0-9]{10,11}" placeholder="e.g., 01712345678" required>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label fw-bold">Email Address *</label>
                            <input type="email" name="email" id="email" class="form-control rounded-3" placeholder="e.g., user@example.com" required>
                            <div class="form-text">Verification code will be sent to this email</div>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label fw-bold">Password</label>
                            <input type="password" name="password" id="password" class="form-control rounded-3" required>
                        </div>
                        <button type="submit" class="btn btn-dark rounded-pill px-5 py-3 fs-4 w-100">Register</button>
                    </form>
                    <div class="text-center mt-3">
                        <p>Already have an account? <a href="login.php">Login</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<?php include 'footer.php'; ?>