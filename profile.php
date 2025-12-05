<?php
include 'header.php';
 $pageTitle = 'Profile';
include 'config/db.php';

// Check if user is logged in using the correct session variable
if (!isset($_SESSION['user_phone']) && !isset($_SESSION['user']['phone'])) {
    header('Location: login.php');
    exit;
}

// Get phone number from session
 $phone = isset($_SESSION['user_phone']) ? $_SESSION['user_phone'] : $_SESSION['user']['phone'];

// Get user details from database
 $stmt = $pdo->prepare("SELECT name, address FROM accounts WHERE phone = ?");
 $stmt->execute([$phone]);
 $account = $stmt->fetch();

// Set up user session in the format expected by order-history.php
if (!isset($_SESSION['user']) || !isset($_SESSION['user']['phone'])) {
    $_SESSION['user'] = [
        'phone' => $phone,
        'name' => $account['name'] ?? 'Customer'
    ];
}
?>

<main class="py-5" style="background: #fff; min-height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card p-4 shadow-sm rounded-3">
                    <h2 class="fw-bold mb-4 text-center">Your Profile</h2>
                    <?php if ($account): ?>
                        <div class="mb-3">
                            <p class="mb-1"><strong>Phone:</strong> <?php echo htmlspecialchars($phone); ?></p>
                            <p class="mb-1"><strong>Name:</strong> <?php echo htmlspecialchars($account['name'] ?? 'Not set'); ?></p>
                            <p class="mb-1"><strong>Address:</strong> <?php echo htmlspecialchars($account['address'] ?? 'Not set'); ?></p>
                        </div>
                        <div class="d-grid gap-2">
                            <a href="order-history.php" class="btn btn-dark rounded-pill">View Order History</a>
                            <a href="logout.php" class="btn btn-outline-dark rounded-pill">Logout</a>
                        </div>
                    <?php else: ?>
                        <p class="text-muted">No account details found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>
<?php include 'footer.php'; ?>