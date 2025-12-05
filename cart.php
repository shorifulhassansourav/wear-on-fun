<?php
include 'header.php';
 $pageTitle = 'Cart';
include 'config/db.php';

// Debug: Show all session variables related to cart (for development, consider disabling in production)
error_log('Session cart data: ' . print_r([
    'cart' => $_SESSION['cart'] ?? [],
    'dtf_uploads' => $_SESSION['dtf_uploads'] ?? [],
    'wholesale_cart' => $_SESSION['wholesale_cart'] ?? []
], true));

// Handle item deletion from cart
if (isset($_GET['delete_item']) && isset($_GET['item_index'])) {
    $itemIndex = $_GET['item_index'];
    if (isset($_SESSION['cart'][$itemIndex])) {
        unset($_SESSION['cart'][$itemIndex]);
        // Reindex the array to prevent gaps
        $_SESSION['cart'] = array_values($_SESSION['cart']);
        header('Location: cart.php');
        exit;
    }
}

// Handle order submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['name'], $_POST['address'], $_POST['phone'], $_POST['email'])) {
    $name = $_POST['name'];
    $address = $_POST['address'];
    $phone = $_POST['phone'];
    $email = $_POST['email'];
    $orderType = $_POST['order_type'] ?? 'regular';

    $pdo->beginTransaction();

    try {
        // Insert or update account
        $stmt = $pdo->prepare("INSERT INTO accounts (name, phone, address, email) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE name = ?, address = ?, email = ?");
        $stmt->execute([$name, $phone, $address, $email, $name, $address, $email]);

        // Handle Product Details Orders (Regular Products)
        if (isset($_SESSION['cart']) && !empty($_SESSION['cart'])) {
            foreach ($_SESSION['cart'] as $item) {
                if (isset($item['source']) && $item['source'] === 'product_details') {
                    $stmt = $pdo->prepare("INSERT INTO orders (phone, product_name, price, quantity, color, size, range_val, total, order_type) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $phone,
                        $item['name'],
                        $item['price'],
                        $item['quantity'],
                        $item['color'] ?: 'N/A',
                        $item['size'] ?: 'N/A',
                        $item['range'] ?: 'N/A',
                        $item['total'],
                        'regular'
                    ]);
                } elseif (isset($item['source']) && $item['source'] === 'custom_product') {
                    // Insert into custom_orders table
                    $stmt = $pdo->prepare("INSERT INTO custom_orders (customer_name, customer_phone, customer_email, shipping_address, design_details, size, color, quantity, total_amount, notes, design_image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $name,
                        $phone,
                        $email,
                        $address,
                        $item['description'],
                        $item['size'] ?? 'N/A',
                        $item['color'] ?? 'N/A',
                        $item['quantity'],
                        $item['total'],
                        $item['note'] ?? '',
                        $item['mockup_file'] ?? null
                    ]);
                }
            }
        }

        // Handle DTF Orders
        if (isset($_SESSION['dtf_uploads']) && !empty($_SESSION['dtf_uploads'])) {
            // Insert order
            $stmt = $pdo->prepare("INSERT INTO dtf_orders (customer_name, phone, email, address, designs_count) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $phone, $email, $address, count($_SESSION['dtf_uploads'])]);
            
            $orderId = $pdo->lastInsertId();
            
            // Insert each image - TEMPORARILY SKIPPING INSTRUCTIONS COLUMN
            foreach ($_SESSION['dtf_uploads'] as $file) {
                try {
                    $fileInstructions = is_string($file['instructions']) ? $file['instructions'] : '';
                    error_log("Inserting DTF image - Order ID: $orderId, Path: {$file['file']}, Instructions: $fileInstructions");
                    
                    // TEMPORARY: Skip the instructions column entirely
                    $sql = "INSERT INTO dtf_order_images (order_id, image_path) VALUES (?, ?)";
                    $stmt = $pdo->prepare($sql);
                    $result = $stmt->execute([$orderId, $file['file']]);
                    
                    if ($result) {
                        $lastInsertId = $pdo->lastInsertId();
                        error_log("Successfully inserted DTF image with ID: $lastInsertId");
                        
                        // TEMPORARY: Store instructions in session for later retrieval
                        if (!isset($_SESSION['dtf_instructions'])) {
                            $_SESSION['dtf_instructions'] = [];
                        }
                        $_SESSION['dtf_instructions'][$lastInsertId] = $fileInstructions;
                    } else {
                        $errorInfo = $stmt->errorInfo();
                        throw new PDOException("Insert Error: " . $errorInfo[2]);
                    }
                } catch (PDOException $e) {
                    error_log("Error inserting DTF image: " . $e->getMessage());
                    error_log("Order ID: " . $orderId);
                    error_log("File path: " . $file['file']);
                    error_log("Instructions: " . $fileInstructions);
                    error_log("Error info: " . print_r($stmt->errorInfo(), true));
                    throw $e;
                }
            }
        }

        // Handle Wholesale Orders (now using the orders table)
        if ($orderType === 'wholesale' && isset($_SESSION['wholesale_cart']) && !empty($_SESSION['wholesale_cart'])) {
            $totalAmount = 0;
            $orderDetails = json_encode($_SESSION['wholesale_cart']);
            foreach ($_SESSION['wholesale_cart'] as $item) {
                $totalAmount += $item['total'];
            }
            
            // Insert wholesale order into the orders table
            $stmt = $pdo->prepare("INSERT INTO orders (phone, product_name, price, quantity, color, size, range_val, total, order_type, order_details) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $phone,
                'Wholesale Order',
                $totalAmount,
                1, // Quantity for wholesale order as a whole
                'N/A',
                'N/A',
                'N/A',
                $totalAmount,
                'wholesale',
                $orderDetails
            ]);
        }

        // Clear all session carts
        unset($_SESSION['cart']);
        unset($_SESSION['dtf_uploads']);
        // Note: We're keeping dtf_instructions in session for admin panel use

        $pdo->commit();
        
        // Redirect to thank you page
        header('Location: thank_you.php?order_type=' . urlencode($orderType));
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Order processing error: " . $e->getMessage());
        echo '<div class="alert alert-danger text-center">An error occurred while processing your order. Please try again or contact support.</div>';
    }
}

 $success = isset($_GET['success']) && $_GET['success'] == 1;
 $orderType = $_GET['order_type'] ?? 'regular';

// Check if cart has DTF designs
 $hasDTFDesigns = isset($_SESSION['dtf_uploads']) && !empty($_SESSION['dtf_uploads']);

// Check if cart has product details
 $hasProductDetails = isset($_SESSION['cart']) && !empty($_SESSION['cart']);

// Check if cart has wholesale items
 $hasWholesaleItems = isset($_SESSION['wholesale_cart']) && !empty($_SESSION['wholesale_cart']);

// Check if cart has custom products
 $hasCustomProducts = false;
if ($hasProductDetails) {
    foreach ($_SESSION['cart'] as $item) {
        if (isset($item['source']) && $item['source'] === 'custom_product') {
            $hasCustomProducts = true;
            break;
        }
    }
}

// Check if cart has regular products
 $hasRegularProducts = false;
if ($hasProductDetails) {
    foreach ($_SESSION['cart'] as $item) {
        if (isset($item['source']) && $item['source'] === 'product_details') {
            $hasRegularProducts = true;
            break;
        }
    }
}
?>
<main class="py-5" style="background: #fff; min-height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 text-center">
                <h1 class="display-4 fw-bold mb-4">Your Cart</h1>
                <span class="position-relative d-inline-block me-2">
                    <span class="position-absolute top-50 start-50 translate-middle fs-1" style="color: #000;">✦</span>
                </span>

                <?php if ($success): ?>
                    <div class="alert alert-success text-center mb-4">
                        Order placed successfully! Your <?php echo ucfirst($orderType); ?> order history is saved.
                    </div>
                <?php endif; ?>

                <!-- Debug Information (Remove in production) -->
                <div class="alert alert-info mb-4 text-start">
                    <h5>Debug Information:</h5>
                    <p><strong>DTF Designs:</strong> <?php echo $hasDTFDesigns ? 'Yes (' . count($_SESSION['dtf_uploads']) . ' items)' : 'No'; ?></p>
                    <p><strong>Custom Products:</strong> <?php echo $hasCustomProducts ? 'Yes' : 'No'; ?></p>
                    <p><strong>Regular Products:</strong> <?php echo $hasRegularProducts ? 'Yes' : 'No'; ?></p>
                    <p><strong>Wholesale Items:</strong> <?php echo $hasWholesaleItems ? 'Yes' : 'No'; ?></p>
                </div>

                <!-- Display DTF Items -->
                <?php if ($hasDTFDesigns): ?>
                    <div class="mb-5">
                        <h3 class="fw-bold mb-3">DTF Designs</h3>
                        <div class="row row-cols-1 row-cols-md-3 g-3">
                            <?php foreach ($_SESSION['dtf_uploads'] as $index => $item): ?>
                                <div class="col">
                                    <div class="card h-100">
                                        <img src="<?php echo htmlspecialchars($item['file']); ?>" class="card-img-top" alt="Design <?php echo $index + 1; ?>" style="height: 150px; object-fit: cover;">
                                        <div class="card-body p-2">
                                            <p class="small mb-2 text-truncate"><?php echo basename($item['file']); ?></p>
                                            <p class="small text-muted mb-2"><?php echo htmlspecialchars($item['instructions'] ?? 'No instructions'); ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- DTF Pricing Notice -->
                        <div class="alert alert-info mt-4">
                            <i class="bi bi-info-circle me-2"></i>
                            <strong>Pricing Information:</strong> After you place your order, our team will review your designs and contact you with the final pricing based on the design specifications and quantity.
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Display Custom Products -->
                <?php if ($hasCustomProducts): ?>
                    <div class="mb-5">
                        <h3 class="fw-bold mb-3">Custom Products</h3>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Quantity</th>
                                        <th>Description</th>
                                        <th>Mockup</th>
                                        <th>Total (TK)</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $customTotal = 0;
                                    foreach ($_SESSION['cart'] as $index => $item):
                                        if (isset($item['source']) && $item['source'] === 'custom_product'):
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                                            <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                                            <td><?php echo htmlspecialchars($item['description']); ?></td>
                                            <td>
                                                <?php if (!empty($item['mockup_file'])): ?>
                                                    <img src="<?php echo htmlspecialchars($item['mockup_file']); ?>" alt="Mockup" style="max-height: 50px;">
                                                <?php else: ?>
                                                    No mockup
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo number_format($item['total'], 2); ?></td>
                                            <td>
                                                <a href="cart.php?delete_item=1&item_index=<?php echo $index; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to remove this item?')">
                                                    <i class="bi bi-trash"></i> Remove
                                                </a>
                                            </td>
                                        </tr>
                                    <?php
                                            $customTotal += $item['total'];
                                        endif;
                                    endforeach;
                                    ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Custom Product Pricing Notice -->
                        <div class="alert alert-info mt-3">
                            <i class="bi bi-info-circle me-2"></i>
                            <strong>Pricing Information:</strong> The price for custom products will be determined after you place your order. Our admin will review your requirements and contact you with a quote.
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Display Regular Products -->
                <?php if ($hasRegularProducts): ?>
                    <div class="mb-5">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h3 class="fw-bold mb-0">Regular Products</h3>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Price (TK)</th>
                                        <th>Quantity</th>
                                        <th>Color</th>
                                        <th>Size</th>
                                        <th>Range</th>
                                        <th>Total (TK)</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $regularTotal = 0;
                                    foreach ($_SESSION['cart'] as $index => $item):
                                        if (isset($item['source']) && $item['source'] === 'product_details'):
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                                            <td><?php echo number_format($item['price'], 2); ?></td>
                                            <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                                            <td><?php echo htmlspecialchars($item['color'] ?: 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($item['size'] ?: 'N/A'); ?></td>
                                            <td><?php echo htmlspecialchars($item['range'] ?: 'N/A'); ?></td>
                                            <td><?php echo number_format($item['total'], 2); ?></td>
                                            <td>
                                                <a href="cart.php?delete_item=1&item_index=<?php echo $index; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to remove this item?')">
                                                    <i class="bi bi-trash"></i> Remove
                                                </a>
                                            </td>
                                        </tr>
                                    <?php
                                            $regularTotal += $item['total'];
                                        endif;
                                    endforeach;
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Display Wholesale Items -->
                <?php if ($hasWholesaleItems): ?>
                    <div class="mb-5">
                        <h3 class="fw-bold mb-3">Wholesale Items</h3>
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Price (TK)</th>
                                        <th>Quantity</th>
                                        <th>Total (TK)</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $wholesaleTotal = 0;
                                    foreach ($_SESSION['wholesale_cart'] as $index => $item):
                                    ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                                            <td><?php echo number_format($item['price'], 2); ?></td>
                                            <td><?php echo htmlspecialchars($item['quantity']); ?></td>
                                            <td><?php echo number_format($item['total'], 2); ?></td>
                                            <td>
                                                <a href="wholesale.php?remove=<?php echo $index; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to remove this item?')">
                                                    <i class="bi bi-trash"></i> Remove
                                                </a>
                                            </td>
                                        </tr>
                                    <?php
                                        $wholesaleTotal += $item['total'];
                                    endforeach;
                                    ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Wholesale Pricing Notice -->
                        <div class="alert alert-info mt-3">
                            <i class="bi bi-info-circle me-2"></i>
                            <strong>Pricing Information:</strong> Wholesale orders will be processed with bulk pricing. Our team will contact you to confirm the final pricing and delivery details.
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Empty Cart Message -->
                <?php if (!$hasDTFDesigns && !$hasProductDetails && !$hasWholesaleItems): ?>
                    <div class="alert alert-info text-center mb-4">
                        <i class="bi bi-cart-x me-2"></i>
                        Your cart is empty. <a href="wholesale.php" class="alert-link">Browse products</a> to add items.
                    </div>
                <?php endif; ?>

                <!-- User Input Form -->
                <?php if ($hasDTFDesigns || $hasProductDetails || $hasWholesaleItems): ?>
                    <div class="card p-4 shadow-sm rounded-3 mb-5">
                        <h5 class="fw-bold mb-4">Shipping Details</h5>
                        <form method="POST" action="cart.php" class="text-start">
                            <div class="mb-3">
                                <label for="name" class="form-label fw-bold">Full Name</label>
                                <input type="text" name="name" id="name" class="form-control rounded-3" required>
                            </div>
                            <div class="mb-3">
                                <label for="address" class="form-label fw-bold">Address</label>
                                <textarea name="address" id="address" class="form-control rounded-3" rows="3" required></textarea>
                            </div>
                            <div class="mb-3">
                                <label for="phone" class="form-label fw-bold">Phone Number</label>
                                <input type="tel" name="phone" id="phone" class="form-control rounded-3" pattern="[0-9]{10,11}" placeholder="e.g., 01712345678" required>
                            </div>
                            <div class="mb-3">
                                <label for="email" class="form-label fw-bold">Email Address</label>
                                <input type="email" name="email" id="email" class="form-control rounded-3" placeholder="e.g., user@example.com" required>
                            </div>
                            <input type="hidden" name="order_type" value="<?php echo $hasDTFDesigns ? 'dtf' : ($hasWholesaleItems ? 'wholesale' : ($hasCustomProducts ? 'custom' : $orderType)); ?>">
                            <button type="submit" class="btn btn-dark rounded-pill px-5 py-3 fs-4">Place Order</button>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- Pricing Information Section -->
                <?php if ($hasDTFDesigns): ?>
                    <div class="alert alert-warning text-center">
                        <i class="bi bi-telephone me-2"></i>
                        <strong>Next Steps:</strong> After confirming your order, our admin will contact you to discuss the final pricing and details for your DTF printing job.
                    </div>
                <?php elseif ($hasCustomProducts): ?>
                    <div class="alert alert-warning text-center">
                        <i class="bi bi-telephone me-2"></i>
                        <strong>Next Steps:</strong> After confirming your order, our admin will contact you to discuss the final pricing and details for your custom product.
                    </div>
                <?php elseif ($hasWholesaleItems): ?>
                    <div class="alert alert-warning text-center">
                        <i class="bi bi-telephone me-2"></i>
                        <strong>Next Steps:</strong> After confirming your order, our admin will contact you to discuss the final pricing and details for your wholesale order.
                    </div>
                <?php elseif ($hasRegularProducts): ?>
                    <!-- Grand Total (only for non-DTF orders) -->
                    <p class="fw-bold fs-4 text-end">Grand Total: <?php echo number_format($regularTotal, 2); ?> TK</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
<?php include 'footer.php'; ?>