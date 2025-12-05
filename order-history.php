<?php
include 'header.php';
 $pageTitle = 'Order History';
include 'config/db.php';

// Check if user is logged in (handle both session formats)
 $isLoggedIn = false;
 $phone = '';
 $userName = 'Customer';

if (isset($_SESSION['user_phone'])) {
    $isLoggedIn = true;
    $phone = $_SESSION['user_phone'];
} elseif (isset($_SESSION['user']) && isset($_SESSION['user']['phone'])) {
    $isLoggedIn = true;
    $phone = $_SESSION['user']['phone'];
    $userName = $_SESSION['user']['name'] ?? 'Customer';
}

// Redirect to login page if not logged in
if (!$isLoggedIn) {
    header('Location: login.php?redirect=order-history.php');
    exit;
}

// Get user details from database
 $stmt = $pdo->prepare("SELECT name, address FROM accounts WHERE phone = ?");
 $stmt->execute([$phone]);
 $account = $stmt->fetch();

if ($account && $account['name']) {
    $userName = $account['name'];
}

// Update session to ensure consistent format
 $_SESSION['user'] = [
    'phone' => $phone,
    'name' => $userName
];

// Fetch all orders for the logged-in user
 $allOrders = [];

// Fetch Wholesale Orders (from orders table)
try {
    $stmt = $pdo->prepare("SELECT *, 'wholesale' as order_type FROM orders WHERE phone = ? ORDER BY order_date DESC");
    $stmt->execute([$phone]);
    $wholesaleOrders = $stmt->fetchAll();
    $allOrders = array_merge($allOrders, $wholesaleOrders);
} catch (PDOException $e) {
    echo '<div class="alert alert-danger">Error fetching wholesale orders: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

// Fetch Custom Orders (from custom_orders table)
try {
    $stmt = $pdo->prepare("SELECT *, 'custom' as order_type FROM custom_orders WHERE customer_phone = ? ORDER BY order_date DESC");
    $stmt->execute([$phone]);
    $customOrders = $stmt->fetchAll();
    $allOrders = array_merge($allOrders, $customOrders);
} catch (PDOException $e) {
    echo '<div class="alert alert-danger">Error fetching custom orders: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

// Fetch DTF Orders (from dtf_orders table)
try {
    $stmt = $pdo->prepare("SELECT *, 'dtf' as order_type FROM dtf_orders WHERE phone = ? ORDER BY created_at DESC");
    $stmt->execute([$phone]);
    $dtfOrders = $stmt->fetchAll();
    $allOrders = array_merge($allOrders, $dtfOrders);
} catch (PDOException $e) {
    echo '<div class="alert alert-danger">Error fetching DTF orders: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

// Sort all orders by date
usort($allOrders, function($a, $b) {
    $dateA = isset($a['order_date']) ? strtotime($a['order_date']) : strtotime($a['created_at']);
    $dateB = isset($b['order_date']) ? strtotime($b['order_date']) : strtotime($b['created_at']);
    return $dateB - $dateA;
});
?>

<main class="py-5" style="background: #fff; min-height: 100vh;">
    <div class="container">
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="display-4 fw-bold text-center">Order History</h1>
                <p class="text-center text-muted">Welcome back, <?php echo htmlspecialchars($userName); ?>! Here's your order history.</p>
            </div>
        </div>

        <!-- Order Summary Cards -->
        <div class="row mb-4">
            <div class="col-md-4 mb-3">
                <div class="card text-white bg-primary o-hidden h-100">
                    <div class="card-body">
                        <div class="card-body-icon">
                            <i class="bi bi-basket"></i>
                        </div>
                        <div class="text-right">
                            <h5 class="card-title">Total Orders</h5>
                            <h3 class="card-title"><?php echo count($allOrders); ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-3">
                <div class="card text-white bg-success o-hidden h-100">
                    <div class="card-body">
                        <div class="card-body-icon">
                            <i class="bi bi-check-circle"></i>
                        </div>
                        <div class="text-right">
                            <h5 class="card-title">Completed Orders</h5>
                            <h3 class="card-title"><?php 
                                $completed = 0;
                                foreach ($allOrders as $order) {
                                    if (isset($order['status']) && ($order['status'] === 'delivered' || $order['status'] === 'completed')) {
                                        $completed++;
                                    }
                                }
                                echo $completed;
                            ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4 mb-3">
                <div class="card text-white bg-warning o-hidden h-100">
                    <div class="card-body">
                        <div class="card-body-icon">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <div class="text-right">
                            <h5 class="card-title">Pending Orders</h5>
                            <h3 class="card-title"><?php 
                                $pending = 0;
                                foreach ($allOrders as $order) {
                                    if (isset($order['status']) && ($order['status'] === 'pending' || $order['status'] === 'processing')) {
                                        $pending++;
                                    }
                                }
                                echo $pending;
                            ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order History Table -->
        <?php if ($allOrders): ?>
            <div class="card shadow-sm rounded-3 overflow-hidden">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0">Your Orders</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Order ID</th>
                                <th>Order Date</th>
                                <th>Order Type</th>
                                <th>Product/Service</th>
                                <th>Quantity</th>
                                <th>Total (TK)</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($allOrders as $order): ?>
                                <tr>
                                    <!-- Order ID -->
                                    <td><?php echo htmlspecialchars($order['id']); ?></td>
                                    
                                    <!-- Order Date -->
                                    <td><?php echo htmlspecialchars(date('M j, Y', strtotime(isset($order['order_date']) ? $order['order_date'] : $order['created_at']))); ?></td>
                                    
                                    <!-- Order Type -->
                                    <td>
                                        <?php
                                        $orderType = $order['order_type'];
                                        $typeLabel = ucfirst($orderType);
                                        $typeClass = '';
                                        
                                        switch($orderType) {
                                            case 'wholesale':
                                                $typeClass = 'bg-primary';
                                                break;
                                            case 'custom':
                                                $typeClass = 'bg-info';
                                                break;
                                            case 'dtf':
                                                $typeClass = 'bg-warning';
                                                break;
                                        }
                                        
                                        echo '<span class="badge ' . $typeClass . '">' . $typeLabel . '</span>';
                                        ?>
                                    </td>
                                    
                                    <!-- Product/Service Details -->
                                    <td>
                                        <?php
                                        if ($orderType === 'wholesale') {
                                            echo htmlspecialchars($order['product_name']);
                                        } elseif ($orderType === 'custom') {
                                            echo htmlspecialchars(substr($order['design_details'], 0, 30)) . '...';
                                        } elseif ($orderType === 'dtf') {
                                            echo 'DTF Printing Service';
                                        }
                                        ?>
                                    </td>
                                    
                                    <!-- Quantity -->
                                    <td>
                                        <?php
                                        if ($orderType === 'wholesale') {
                                            echo htmlspecialchars($order['quantity']);
                                        } elseif ($orderType === 'custom') {
                                            echo htmlspecialchars($order['quantity']);
                                        } elseif ($orderType === 'dtf') {
                                            echo htmlspecialchars($order['designs_count'] ?? 'N/A');
                                        }
                                        ?>
                                    </td>
                                    
                                    <!-- Total -->
                                    <td>
                                        <?php
                                        $total = isset($order['total']) ? number_format($order['total'], 2) : 
                                                (isset($order['total_amount']) ? number_format($order['total_amount'], 2) : 'N/A');
                                        echo $total;
                                        ?>
                                    </td>
                                    
                                    <!-- Status -->
                                    <td>
                                        <?php
                                        $status = isset($order['status']) ? htmlspecialchars($order['status']) : 'pending';
                                        $statusClass = '';
                                        
                                        switch($status) {
                                            case 'pending':
                                                $statusClass = 'bg-warning';
                                                break;
                                            case 'confirmed':
                                                $statusClass = 'bg-info';
                                                break;
                                            case 'processing':
                                                $statusClass = 'bg-primary';
                                                break;
                                            case 'shipped':
                                                $statusClass = 'bg-secondary';
                                                break;
                                            case 'delivered':
                                            case 'completed':
                                                $statusClass = 'bg-success';
                                                break;
                                            case 'cancelled':
                                                $statusClass = 'bg-danger';
                                                break;
                                            default:
                                                $statusClass = 'bg-secondary';
                                        }
                                        
                                        echo '<span class="badge ' . $statusClass . '">' . ucfirst($status) . '</span>';
                                        ?>
                                    </td>
                                    
                                    <!-- Actions -->
                                    <td>
                                        <div class="btn-group" role="group">
                                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#orderModal<?php echo $order['id']; ?>">
                                                <i class="bi bi-eye"></i> View
                                            </button>
                                            <?php if (in_array($status, ['pending', 'confirmed']) && $orderType !== 'dtf'): ?>
                                                <a href="contact.php?order_id=<?php echo $order['id']; ?>&type=<?php echo $orderType; ?>" class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-x-circle"></i> Cancel
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center py-4">
                <i class="bi bi-inbox me-2"></i>
                You haven't placed any orders yet. <a href="wholesale.php" class="alert-link">Browse our products</a> to get started.
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Order Details Modals -->
<?php foreach ($allOrders as $order): ?>
    <?php
    $orderType = $order['order_type'];
    $status = isset($order['status']) ? htmlspecialchars($order['status']) : 'pending';
    $statusClass = '';
    
    switch($status) {
        case 'pending':
            $statusClass = 'bg-warning';
            break;
        case 'confirmed':
            $statusClass = 'bg-info';
            break;
        case 'processing':
            $statusClass = 'bg-primary';
            break;
        case 'shipped':
            $statusClass = 'bg-secondary';
            break;
        case 'delivered':
        case 'completed':
            $statusClass = 'bg-success';
            break;
        case 'cancelled':
            $statusClass = 'bg-danger';
            break;
        default:
            $statusClass = 'bg-secondary';
    }
    
    $total = isset($order['total']) ? number_format($order['total'], 2) : 
            (isset($order['total_amount']) ? number_format($order['total_amount'], 2) : 'N/A');
    ?>
    
    <div class="modal fade" id="orderModal<?php echo $order['id']; ?>" tabindex="-1" aria-labelledby="orderModalLabel<?php echo $order['id']; ?>" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="orderModalLabel<?php echo $order['id']; ?>">Order #<?php echo $order['id']; ?> Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Order Information</h6>
                            <p><strong>Order ID:</strong> <?php echo $order['id']; ?></p>
                            <p><strong>Order Type:</strong> <?php echo ucfirst($order['order_type']); ?></p>
                            <p><strong>Order Date:</strong> <?php echo date('F j, Y, g:i a', strtotime(isset($order['order_date']) ? $order['order_date'] : $order['created_at'])); ?></p>
                            <p><strong>Status:</strong> 
                                <span class="badge <?php echo $statusClass; ?>"><?php echo ucfirst($status); ?></span>
                            </p>
                        </div>
                        <div class="col-md-6">
                            <h6>Customer Information</h6>
                            <p><strong>Name:</strong> <?php echo htmlspecialchars($userName); ?></p>
                            <p><strong>Phone:</strong> <?php echo htmlspecialchars($phone); ?></p>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <h6>Order Details</h6>
                    <?php if ($orderType === 'wholesale'): ?>
                        <p><strong>Product:</strong> <?php echo htmlspecialchars($order['product_name']); ?></p>
                        <p><strong>Price:</strong> <?php echo number_format($order['price'], 2); ?> TK</p>
                        <p><strong>Quantity:</strong> <?php echo htmlspecialchars($order['quantity']); ?></p>
                        <p><strong>Color:</strong> <?php echo htmlspecialchars($order['color'] ?? 'N/A'); ?></p>
                        <p><strong>Size:</strong> <?php echo htmlspecialchars($order['size'] ?? 'N/A'); ?></p>
                        <p><strong>Range:</strong> <?php echo htmlspecialchars($order['range_val'] ?? 'N/A'); ?></p>
                    <?php elseif ($orderType === 'custom'): ?>
                        <p><strong>Design Details:</strong> <?php echo nl2br(htmlspecialchars($order['design_details'])); ?></p>
                        <p><strong>Size:</strong> <?php echo htmlspecialchars($order['size'] ?? 'N/A'); ?></p>
                        <p><strong>Color:</strong> <?php echo htmlspecialchars($order['color'] ?? 'N/A'); ?></p>
                        <p><strong>Quantity:</strong> <?php echo htmlspecialchars($order['quantity']); ?></p>
                        <p><strong>Notes:</strong> <?php echo nl2br(htmlspecialchars($order['notes'] ?? 'N/A')); ?></p>
                    <?php elseif ($orderType === 'dtf'): ?>
                        <p><strong>Service:</strong> DTF Printing</p>
                        <p><strong>Designs Count:</strong> <?php echo htmlspecialchars($order['designs_count'] ?? 'N/A'); ?></p>
                        <p><strong>Design Details:</strong> <?php echo nl2br(htmlspecialchars($order['design_details'] ?? 'N/A')); ?></p>
                    <?php endif; ?>
                    
                    <p><strong>Total Amount:</strong> <?php echo $total; ?> TK</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<?php include 'footer.php'; ?>