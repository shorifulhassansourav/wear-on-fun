<?php
ob_start(); // Start output buffering to prevent header errors
include 'header.php';
 $pageTitle = 'Admin Panel';
include 'config/db.php';

// Basic Admin Check
if (!isset($_SESSION['admin']) || $_SESSION['admin'] !== true) {
    if (isset($_POST['login'])) {
        if ($_POST['password'] === 'admin123') {
            $_SESSION['admin'] = true;
        } else {
            $error = '<div class="alert alert-danger text-center mt-3">Incorrect password!</div>';
        }
    }
    if (!isset($_SESSION['admin'])) {
        ?>
        <main class="py-5" style="background: #fff; min-height: 100vh;">
            <div class="container">
                <div class="row justify-content-center">
                    <div class="col-md-4 text-center">
                        <h2 class="display-4 fw-bold mb-4">Admin Login</h2>
                        <form method="POST" class="p-4 bg-white rounded shadow">
                            <div class="mb-3">
                                <label for="password" class="form-label fw-bold">Password</label>
                                <input type="password" name="password" id="password" class="form-control rounded-3" required>
                            </div>
                            <?php echo $error ?? ''; ?>
                            <button type="submit" name="login" class="btn btn-dark rounded-pill px-5 py-2">Login</button>
                        </form>
                    </div>
                </div>
            </div>
        </main>
        <?php
        include 'footer.php';
        exit;
    }
}

// Handle Product Actions
if (isset($_POST['add_product'])) {
    $name = $_POST['name'] ?? '';
    $price = filter_var($_POST['price'], FILTER_VALIDATE_FLOAT) ?: 0.00;
    $description = $_POST['description'] ?? '';
    $quantity_ranges = $_POST['quantity_ranges'] ?? '';
    $colors = $_POST['colors'] ?? '';
    $sizes = $_POST['sizes'] ?? '';
    $image_path = '';

    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $target = 'assets/images/' . uniqid() . '_' . basename($_FILES['image']['name']);
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                $image_path = $target;
            } else {
                $message = '<div class="alert alert-warning text-center mt-3">Failed to upload image.</div>';
            }
        } else {
            $message = '<div class="alert alert-warning text-center mt-3">Only JPG/PNG/JPEG allowed.</div>';
        }
    }

    if (!empty($name) && $price > 0 && !empty($quantity_ranges) && !empty($colors) && !empty($sizes)) {
        $stmt = $pdo->prepare("INSERT INTO products (name, price, image, description, quantity_ranges, colors, sizes) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $price, $image_path ?: NULL, $description, $quantity_ranges, $colors, $sizes]);
        $message = '<div class="alert alert-success text-center mt-3">Product added successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger text-center mt-3">All fields are required and price must be a valid number!</div>';
    }
}

if (isset($_POST['edit_product'])) {
    $id = $_POST['id'] ?? 0;
    if ($id > 0) {
        $name = $_POST['name'] ?? '';
        $price = filter_var($_POST['price'], FILTER_VALIDATE_FLOAT) ?: 0.00;
        $description = $_POST['description'] ?? '';
        $quantity_ranges = $_POST['quantity_ranges'] ?? '';
        $colors = $_POST['colors'] ?? '';
        $sizes = $_POST['sizes'] ?? '';
        $image_path = '';

        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png'];
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, $allowed)) {
                $target = 'assets/images/' . uniqid() . '_' . basename($_FILES['image']['name']);
                if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                    $image_path = $target;
                }
            }
        }

        $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, image = ?, description = ?, quantity_ranges = ?, colors = ?, sizes = ? WHERE id = ?");
        $stmt->execute([$name, $price, $image_path ?: $product['image'], $description, $quantity_ranges, $colors, $sizes, $id]);
        $message = '<div class="alert alert-success text-center mt-3">Product updated successfully!</div>';
    }
}

 $edit_product = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$_GET['edit']]);
    $edit_product = $stmt->fetch();
}

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$_GET['delete']]);
    header('Location: admin.php');
    exit;
}

// Handle Top Selling Product Actions
if (isset($_GET['set_top_selling'])) {
    $id = $_GET['set_top_selling'] ?? 0;
    if ($id > 0) {
        // Set the selected product as top selling (without affecting others)
        $stmt = $pdo->prepare("UPDATE products SET top_selling = 1 WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['status_message'] = '<div class="alert alert-success text-center mt-3">Product marked as top selling successfully!</div>';
        header('Location: admin.php#products');
        exit;
    }
}

if (isset($_GET['unset_top_selling'])) {
    $id = $_GET['unset_top_selling'] ?? 0;
    if ($id > 0) {
        // Unset only the selected product from top selling
        $stmt = $pdo->prepare("UPDATE products SET top_selling = 0 WHERE id = ?");
        $stmt->execute([$id]);
        
        $_SESSION['status_message'] = '<div class="alert alert-success text-center mt-3">Product removed from top selling successfully!</div>';
        header('Location: admin.php#products');
        exit;
    }
}

// Handle Order Status Updates
if (isset($_POST['update_status'])) {
    $orderId = $_POST['order_id'] ?? 0;
    $status = $_POST['status'] ?? 'pending';
    $orderType = $_POST['order_type'] ?? 'wholesale';

    if ($orderId > 0) {
        try {
            switch ($orderType) {
                case 'dtf':
                    $stmt = $pdo->prepare("UPDATE dtf_orders SET status = ? WHERE id = ?");
                    $messageType = 'DTF';
                    break;
                case 'custom':
                    $stmt = $pdo->prepare("UPDATE custom_orders SET status = ? WHERE id = ?");
                    $messageType = 'Custom';
                    break;
                default: // wholesale orders
                    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                    $messageType = 'Wholesale';
            }
            
            $result = $stmt->execute([$status, $orderId]);
            
            if ($result !== false && $stmt->rowCount() > 0) {
                $message = '<div class="alert alert-success text-center mt-3">' . $messageType . ' order status updated to ' . htmlspecialchars($status) . '!</div>';
            } else {
                $message = '<div class="alert alert-warning text-center mt-3">No changes made or order not found.</div>';
            }
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger text-center mt-3">Error updating status: ' . htmlspecialchars($e->getMessage()) . '</div>';
        }
    }
}

// Handle User Actions
if (isset($_POST['add_user'])) {
    $name = $_POST['name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    
    if (!empty($name) && !empty($phone) && !empty($address)) {
        $stmt = $pdo->prepare("INSERT INTO accounts (name, phone, address) VALUES (?, ?, ?)");
        $stmt->execute([$name, $phone, $address]);
        $message = '<div class="alert alert-success text-center mt-3">User added successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger text-center mt-3">All fields are required!</div>';
    }
}

if (isset($_POST['edit_user'])) {
    $name = $_POST['name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $address = $_POST['address'] ?? '';
    
    // For accounts table without an ID, we'll use name and phone as identifiers
    if (!empty($name) && !empty($phone) && !empty($address)) {
        $stmt = $pdo->prepare("UPDATE accounts SET name = ?, phone = ?, address = ? WHERE name = ? AND phone = ?");
        $stmt->execute([$name, $phone, $address, $_POST['original_name'], $_POST['original_phone']]);
        $message = '<div class="alert alert-success text-center mt-3">User updated successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger text-center mt-3">All fields are required!</div>';
    }
}

if (isset($_GET['delete_user'])) {
    // For accounts table without an ID, we'll use name and phone as identifiers
    $name = $_GET['delete_user_name'] ?? '';
    $phone = $_GET['delete_user_phone'] ?? '';
    
    if (!empty($name) && !empty($phone)) {
        $stmt = $pdo->prepare("DELETE FROM accounts WHERE name = ? AND phone = ?");
        $stmt->execute([$name, $phone]);
        header('Location: admin.php#users');
        exit;
    }
}

// Handle Subscriber Actions
if (isset($_POST['edit_subscriber'])) {
    $id = $_POST['id'] ?? 0;
    $email = $_POST['email'] ?? '';
    
    if ($id > 0 && !empty($email)) {
        $stmt = $pdo->prepare("UPDATE subscribers SET email = ? WHERE id = ?");
        $stmt->execute([$email, $id]);
        $message = '<div class="alert alert-success text-center mt-3">Subscriber updated successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger text-center mt-3">Email is required!</div>';
    }
}

if (isset($_POST['send_email'])) {
    $subject = $_POST['subject'] ?? '';
    $message_content = $_POST['message'] ?? '';
    
    if (!empty($subject) && !empty($message_content)) {
        // Get all subscribers
        $stmt = $pdo->query("SELECT email FROM subscribers");
        $subscribers = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $successCount = 0;
        $failCount = 0;
        
        foreach ($subscribers as $email) {
            $headers = "From: noreply@yourdomain.com\r\n";
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            
            if (mail($email, $subject, $message_content, $headers)) {
                $successCount++;
            } else {
                $failCount++;
            }
        }
        
        $message = '<div class="alert alert-success text-center mt-3">Email sent to ' . $successCount . ' subscribers. ' . ($failCount > 0 ? $failCount . ' failed.' : '') . '</div>';
    } else {
        $message = '<div class="alert alert-danger text-center mt-3">Subject and message are required!</div>';
    }
}

// Handle Testimonial Actions
if (isset($_POST['add_testimonial'])) {
    $name = $_POST['name'] ?? '';
    $rating = $_POST['rating'] ?? 5;
    $message_content = $_POST['message'] ?? '';
    $image_path = '';
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $target = 'assets/images/testimonials/' . uniqid() . '_' . basename($_FILES['image']['name']);
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                $image_path = $target;
            } else {
                $message = '<div class="alert alert-warning text-center mt-3">Failed to upload image.</div>';
            }
        } else {
            $message = '<div class="alert alert-warning text-center mt-3">Only JPG/PNG/JPEG allowed.</div>';
        }
    }
    
    if (!empty($name) && !empty($message_content)) {
        $stmt = $pdo->prepare("INSERT INTO testimonials (name, rating, message, image) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $rating, $message_content, $image_path ?: NULL]);
        $message = '<div class="alert alert-success text-center mt-3">Testimonial added successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger text-center mt-3">Name and message are required!</div>';
    }
}

if (isset($_POST['edit_testimonial'])) {
    $id = $_POST['id'] ?? 0;
    $name = $_POST['name'] ?? '';
    $rating = $_POST['rating'] ?? 5;
    $message_content = $_POST['message'] ?? '';
    $image_path = '';
    
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $target = 'assets/images/testimonials/' . uniqid() . '_' . basename($_FILES['image']['name']);
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
                $image_path = $target;
            }
        }
    }
    
    if ($id > 0 && !empty($name) && !empty($message_content)) {
        if (!empty($image_path)) {
            $stmt = $pdo->prepare("UPDATE testimonials SET name = ?, rating = ?, message = ?, image = ? WHERE id = ?");
            $stmt->execute([$name, $rating, $message_content, $image_path, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE testimonials SET name = ?, rating = ?, message = ? WHERE id = ?");
            $stmt->execute([$name, $rating, $message_content, $id]);
        }
        $message = '<div class="alert alert-success text-center mt-3">Testimonial updated successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger text-center mt-3">Name and message are required!</div>';
    }
}

if (isset($_GET['delete_testimonial'])) {
    $stmt = $pdo->prepare("DELETE FROM testimonials WHERE id = ?");
    $stmt->execute([$_GET['delete_testimonial']]);
    header('Location: admin.php#testimonials');
    exit;
}

// Handle Custom Order Image Download
if (isset($_GET['download_custom_image']) && !empty($_GET['order_id'])) {
    $orderId = (int)$_GET['order_id'];
    
    try {
        $stmt = $pdo->prepare("SELECT design_image, customer_name FROM custom_orders WHERE id = ?");
        $stmt->execute([$orderId]);
        $order = $stmt->fetch();
        
        if ($order && !empty($order['design_image'])) {
            $imagePath = $order['design_image'];
            $customerName = $order['customer_name'];
            
            if (file_exists($imagePath)) {
                // Get file extension
                $extension = pathinfo($imagePath, PATHINFO_EXTENSION);
                
                // Sanitize customer name for filename
                $sanitizedName = preg_replace('/[^a-zA-Z0-9-_\.]/', '_', $customerName);
                if (empty($sanitizedName)) {
                    $sanitizedName = 'custom_order_' . $orderId;
                }
                $filename = $sanitizedName . '.' . $extension;
                
                // Set headers for download
                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Expires: 0');
                header('Cache-Control: must-revalidate');
                header('Pragma: public');
                header('Content-Length: ' . filesize($imagePath));
                
                // Clear output buffer
                if (ob_get_level()) {
                    ob_end_clean();
                }
                
                // Output the file
                readfile($imagePath);
                exit;
            } else {
                $message = '<div class="alert alert-danger text-center mt-3">Image file not found on server.</div>';
            }
        } else {
            $message = '<div class="alert alert-danger text-center mt-3">Order or image not found.</div>';
        }
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger text-center mt-3">Database error: ' . htmlspecialchars($e->getMessage()) . '</div>';
    }
}

// Display status or other messages
 $message = $message ?? ($_SESSION['status_message'] ?? '');
if ($message) {
    echo $message;
    unset($_SESSION['status_message']);
}

// Fetch Wholesale Orders (from orders table)
try {
    $stmt = $pdo->query("SELECT o.*, a.name as customer_name FROM orders o LEFT JOIN accounts a ON o.phone = a.phone ORDER BY o.id DESC");
    $wholesaleOrders = $stmt->fetchAll();
} catch (PDOException $e) {
    $wholesaleOrders = [];
    $message = '<div class="alert alert-danger text-center mt-3">Error fetching wholesale orders: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

// Fetch DTF Orders
try {
    $stmt = $pdo->query("SELECT * FROM dtf_orders ORDER BY created_at DESC");
    $dtfOrders = $stmt->fetchAll();
} catch (PDOException $e) {
    $dtfOrders = [];
    $message = '<div class="alert alert-danger text-center mt-3">Error fetching DTF orders: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

// Fetch Custom Orders
try {
    $stmt = $pdo->query("SELECT * FROM custom_orders ORDER BY order_date DESC");
    $customOrders = $stmt->fetchAll();
} catch (PDOException $e) {
    $customOrders = [];
    $message = '<div class="alert alert-danger text-center mt-3">Error fetching custom orders: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

// Fetch Users - Using name as the primary identifier since id might not exist
try {
    $stmt = $pdo->query("SELECT * FROM accounts ORDER BY name ASC");
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $users = [];
    $message = '<div class="alert alert-danger text-center mt-3">Error fetching users: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

// Fetch Subscribers
try {
    $stmt = $pdo->query("SELECT * FROM subscribers ORDER BY id DESC");
    $subscribers = $stmt->fetchAll();
} catch (PDOException $e) {
    $subscribers = [];
    $message = '<div class="alert alert-danger text-center mt-3">Error fetching subscribers: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

// Fetch Testimonials
try {
    $stmt = $pdo->query("SELECT * FROM testimonials ORDER BY id DESC");
    $testimonials = $stmt->fetchAll();
} catch (PDOException $e) {
    $testimonials = [];
    $message = '<div class="alert alert-danger text-center mt-3">Error fetching testimonials: ' . htmlspecialchars($e->getMessage()) . '</div>';
}

// Helper function to safely get array values
function safeGet($array, $key, $default = '') {
    return isset($array[$key]) ? $array[$key] : $default;
}
?>
<main class="py-5" style="background: #fff; min-height: 100vh;">
    <div class="container">
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="text-center fw-bold">Admin Panel</h1>
                <p class="text-center text-muted">Manage products, orders, users, subscribers, and testimonials</p>
            </div>
        </div>

        <!-- Display status messages -->
        <?php if (isset($message)): ?>
            <div class="row mb-4">
                <div class="col-12">
                    <?php echo $message; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Navigation Tabs -->
        <ul class="nav nav-tabs mb-4" id="adminTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="products-tab" data-bs-toggle="tab" data-bs-target="#products" type="button" role="tab">Products</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="wholesale-orders-tab" data-bs-toggle="tab" data-bs-target="#wholesale-orders" type="button" role="tab">Wholesale Orders</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="custom-orders-tab" data-bs-toggle="tab" data-bs-target="#custom-orders" type="button" role="tab">Custom Orders</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="dtf-orders-tab" data-bs-toggle="tab" data-bs-target="#dtf-orders" type="button" role="tab">DTF Orders</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="users-tab" data-bs-toggle="tab" data-bs-target="#users" type="button" role="tab">Users</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="subscribers-tab" data-bs-toggle="tab" data-bs-target="#subscribers" type="button" role="tab">Subscribers</button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="testimonials-tab" data-bs-toggle="tab" data-bs-target="#testimonials" type="button" role="tab">Testimonials</button>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content" id="adminTabsContent">
            <!-- Products Tab -->
            <div class="tab-pane fade show active" id="products" role="tabpanel">
                <div class="card p-4 shadow-sm rounded-3 mb-5">
                    <h5 class="fw-bold mb-4">Add/Edit Product</h5>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="name" class="form-label fw-bold">Product Name</label>
                            <input type="text" name="name" id="name" class="form-control rounded-3" value="<?php echo isset($edit_product['name']) ? htmlspecialchars($edit_product['name']) : ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="price" class="form-label fw-bold">Price (TK)</label>
                            <input type="number" step="0.01" name="price" id="price" class="form-control rounded-3" value="<?php echo isset($edit_product['price']) ? htmlspecialchars($edit_product['price']) : ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label fw-bold">Description</label>
                            <textarea name="description" id="description" class="form-control rounded-3" rows="3"><?php echo isset($edit_product['description']) ? htmlspecialchars($edit_product['description']) : ''; ?></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="quantity_ranges" class="form-label fw-bold">Quantity Ranges (e.g., 50:160.00,100:150.00)</label>
                            <input type="text" name="quantity_ranges" id="quantity_ranges" class="form-control rounded-3" value="<?php echo isset($edit_product['quantity_ranges']) ? htmlspecialchars($edit_product['quantity_ranges']) : ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="colors" class="form-label fw-bold">Colors (e.g., red,blue,green)</label>
                            <input type="text" name="colors" id="colors" class="form-control rounded-3" value="<?php echo isset($edit_product['colors']) ? htmlspecialchars($edit_product['colors']) : ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="sizes" class="form-label fw-bold">Sizes (e.g., Small,Medium,Large)</label>
                            <input type="text" name="sizes" id="sizes" class="form-control rounded-3" value="<?php echo isset($edit_product['sizes']) ? htmlspecialchars($edit_product['sizes']) : ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label for="image" class="form-label fw-bold">Upload Image (JPG/PNG/JPEG)</label>
                            <input type="file" name="image" id="image" class="form-control rounded-3" accept="image/jpeg,image/jpg,image/png">
                            <?php if (isset($edit_product['image']) && !empty($edit_product['image'])): ?>
                                <div class="mt-2">
                                    <img src="<?php echo htmlspecialchars($edit_product['image']); ?>" alt="Product Image" class="img-thumbnail" style="max-height: 100px;">
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" name="<?php echo isset($edit_product) ? 'edit_product' : 'add_product'; ?>" class="btn btn-dark rounded-pill px-5 py-2">
                                <?php echo isset($edit_product) ? 'Update Product' : 'Add Product'; ?>
                            </button>
                            <?php if (isset($edit_product)): ?>
                                <a href="admin.php" class="btn btn-outline-secondary rounded-pill px-5 py-2">Cancel</a>
                            <?php endif; ?>
                        </div>
                        <?php if (isset($edit_product)): ?>
                            <input type="hidden" name="id" value="<?php echo $edit_product['id']; ?>">
                        <?php endif; ?>
                    </form>
                </div>

                <!-- Products List -->
                <div class="card p-4 shadow-sm rounded-3">
                    <h5 class="fw-bold mb-4">Products List</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Image</th>
                                    <th>Name</th>
                                    <th>Price</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                try {
                                    $stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
                                    while ($product = $stmt->fetch()) {
                                        echo '<tr>';
                                        echo '<td>' . $product['id'] . '</td>';
                                        echo '<td>';
                                        if (!empty($product['image'])) {
                                            echo '<img src="' . htmlspecialchars($product['image']) . '" alt="Product" class="img-thumbnail" style="max-height: 50px;">';
                                        }
                                        echo '</td>';
                                        echo '<td>' . htmlspecialchars($product['name']) . '</td>';
                                        echo '<td>' . number_format($product['price'], 2) . ' TK</td>';
                                        echo '<td>
                                                <a href="admin.php?edit=' . $product['id'] . '" class="btn btn-sm btn-outline-primary">Edit</a>
                                                <a href="admin.php?delete=' . $product['id'] . '" class="btn btn-sm btn-outline-danger" onclick="return confirm(\'Are you sure?\')">Delete</a>
                                              </td>';
                                        echo '</tr>';
                                    }
                                } catch (PDOException $e) {
                                    echo '<tr><td colspan="5" class="text-center text-danger">Error fetching products: ' . htmlspecialchars($e->getMessage()) . '</td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Manage Top Selling Products -->
                <div class="card p-4 shadow-sm rounded-3 mt-4">
                    <h5 class="fw-bold mb-4">Manage Top Selling Products</h5>
                    <div class="alert alert-info mb-4">
                        <i class="bi bi-info-circle me-2"></i>You can mark multiple products as top selling. Click "Set as Top Selling" to add a product to the top selling list, or "Unset Top Selling" to remove it.
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Image</th>
                                    <th>Name</th>
                                    <th>Price</th>
                                    <th>Top Selling</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                try {
                                    $stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
                                    while ($product = $stmt->fetch()) {
                                        echo '<tr>';
                                        echo '<td>' . $product['id'] . '</td>';
                                        echo '<td>';
                                        if (!empty($product['image'])) {
                                            echo '<img src="' . htmlspecialchars($product['image']) . '" alt="Product" class="img-thumbnail" style="max-height: 50px;">';
                                        }
                                        echo '</td>';
                                        echo '<td>' . htmlspecialchars($product['name']) . '</td>';
                                        echo '<td>' . number_format($product['price'], 2) . ' TK</td>';
                                        echo '<td>';
                                        if ($product['top_selling']) {
                                            echo '<span class="badge bg-success">Yes</span>';
                                        } else {
                                            echo '<span class="badge bg-secondary">No</span>';
                                        }
                                        echo '</td>';
                                        echo '<td>';
                                        if ($product['top_selling']) {
                                            echo '<a href="admin.php?unset_top_selling=' . $product['id'] . '" class="btn btn-sm btn-outline-warning">Unset Top Selling</a> ';
                                        } else {
                                            echo '<a href="admin.php?set_top_selling=' . $product['id'] . '" class="btn btn-sm btn-outline-primary">Set as Top Selling</a> ';
                                        }
                                        echo '<a href="admin.php?edit=' . $product['id'] . '" class="btn btn-sm btn-outline-primary">Edit</a> ';
                                        echo '<a href="admin.php?delete=' . $product['id'] . '" class="btn btn-sm btn-outline-danger" onclick="return confirm(\'Are you sure?\')">Delete</a>';
                                        echo '</td>';
                                        echo '</tr>';
                                    }
                                } catch (PDOException $e) {
                                    echo '<tr><td colspan="7" class="text-center text-danger">Error fetching products: ' . htmlspecialchars($e->getMessage()) . '</td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            

          <!-- Wholesale Orders Tab -->
<div class="tab-pane fade" id="wholesale-orders" role="tabpanel">
    <div class="card p-4 shadow-sm rounded-3">
        <h5 class="fw-bold mb-4">Wholesale Orders</h5>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer Name</th>
                        <th>Customer Phone</th>
                        <th>Address</th>
                        <th>Product Name</th>
                        <th>Price (TK)</th>
                        <th>Quantity</th>
                        <th>Color</th>
                        <th>Size</th>
                        <th>Range</th>
                        <th>Total (TK)</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // Updated SQL query to include address
                    try {
                        $stmt = $pdo->query("SELECT o.*, a.name as customer_name, a.address FROM orders o LEFT JOIN accounts a ON o.phone = a.phone ORDER BY o.id DESC");
                        $wholesaleOrders = $stmt->fetchAll();
                    } catch (PDOException $e) {
                        $wholesaleOrders = [];
                        $message = '<div class="alert alert-danger text-center mt-3">Error fetching wholesale orders: ' . htmlspecialchars($e->getMessage()) . '</div>';
                    }
                    
                    foreach ($wholesaleOrders as $order): 
                    ?>
                    <tr>
                        <td><?php echo $order['id']; ?></td>
                        <td><?php echo htmlspecialchars(safeGet($order, 'customer_name', 'N/A')); ?></td>
                        <td><?php echo htmlspecialchars(safeGet($order, 'phone', 'N/A')); ?></td>
                        <td><?php echo htmlspecialchars(substr(safeGet($order, 'address', 'N/A'), 0, 50)) . (strlen(safeGet($order, 'address', '')) > 50 ? '...' : ''); ?></td>
                        <td><?php echo htmlspecialchars(safeGet($order, 'product_name', 'N/A')); ?></td>
                        <td><?php echo number_format(safeGet($order, 'price', 0), 2); ?></td>
                        <td><?php echo htmlspecialchars(safeGet($order, 'quantity', 0)); ?></td>
                        <td><?php echo htmlspecialchars(safeGet($order, 'color', 'N/A')); ?></td>
                        <td><?php echo htmlspecialchars(safeGet($order, 'size', 'N/A')); ?></td>
                        <td><?php echo htmlspecialchars(safeGet($order, 'range_val', 'N/A')); ?></td>
                        <td><?php echo number_format(safeGet($order, 'total', 0), 2); ?></td>
                        <td>
                            <span class="badge bg-<?php echo safeGet($order, 'status') === 'pending' ? 'warning' : (safeGet($order, 'status') === 'confirmed' ? 'success' : (safeGet($order, 'status') === 'delivered' ? 'info' : 'danger')); ?>">
                                <?php echo ucfirst(htmlspecialchars(safeGet($order, 'status', 'pending'))); ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <input type="hidden" name="order_type" value="wholesale">
                                <select name="status" class="form-select form-select-sm me-2">
                                    <option value="pending" <?php echo safeGet($order, 'status') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="confirmed" <?php echo safeGet($order, 'status') === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                    <option value="delivered" <?php echo safeGet($order, 'status') === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                    <option value="cancelled" <?php echo safeGet($order, 'status') === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                                <button type="submit" name="update_status" class="btn btn-sm btn-outline-primary">Update</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($wholesaleOrders)): ?>
                    <tr>
                        <td colspan="13" class="text-center">No wholesale orders yet.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

          <!-- Custom Orders Tab -->
<div class="tab-pane fade" id="custom-orders" role="tabpanel">
    <div class="card p-4 shadow-sm rounded-3">
        <h5 class="fw-bold mb-4">Custom Product Orders</h5>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer Name</th>
                        <th>Customer Phone</th>
                        <th>Address</th>
                        <th>Product</th>
                        <th>Size/Color</th>
                        <th>Quantity</th>
                        <th>Design Image</th>
                        <th>Total (TK)</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customOrders as $order): ?>
                    <tr>
                        <td><?php echo $order['id']; ?></td>
                        <td><?php echo htmlspecialchars(safeGet($order, 'customer_name', 'N/A')); ?></td>
                        <td><?php echo htmlspecialchars(safeGet($order, 'customer_phone', 'N/A')); ?></td>
                        <td><?php echo htmlspecialchars(substr(safeGet($order, 'shipping_address', 'N/A'), 0, 50)) . (strlen(safeGet($order, 'shipping_address', '')) > 50 ? '...' : ''); ?></td>
                        <td><?php echo htmlspecialchars(safeGet($order, 'design_details', 'N/A')); ?></td>
                        <td><?php echo htmlspecialchars(safeGet($order, 'size', 'N/A') . '/' . safeGet($order, 'color', 'N/A')); ?></td>
                        <td><?php echo safeGet($order, 'quantity', 0); ?></td>
                        <td>
                            <?php 
                            $designImage = safeGet($order, 'design_image', '');
                            if (!empty($designImage)): 
                            ?>
                                <div class="d-flex align-items-center">
                                    <img src="<?php echo htmlspecialchars($designImage); ?>" alt="Design" style="max-height: 50px; max-width: 80px; object-fit: cover;" class="img-thumbnail me-2">
                                    <a href="admin.php?download_custom_image=1&order_id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="bi bi-download"></i> Download
                                    </a>
                                </div>
                            <?php 
                            else: 
                                echo 'No image';
                            endif; 
                            ?>
                        </td>
                        <td><?php echo number_format(safeGet($order, 'total_amount', 0), 2); ?></td>
                        <td><?php echo safeGet($order, 'order_date') ? date('M j, Y', strtotime($order['order_date'])) : 'N/A'; ?></td>
                        <td>
                            <span class="badge bg-<?php echo safeGet($order, 'status') === 'pending' ? 'warning' : (safeGet($order, 'status') === 'confirmed' ? 'success' : (safeGet($order, 'status') === 'delivered' ? 'info' : 'danger')); ?>">
                                <?php echo ucfirst(htmlspecialchars(safeGet($order, 'status', 'pending'))); ?>
                            </span>
                        </td>
                        <td>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <input type="hidden" name="order_type" value="custom">
                                <select name="status" class="form-select form-select-sm me-2">
                                    <option value="pending" <?php echo safeGet($order, 'status') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="confirmed" <?php echo safeGet($order, 'status') === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                    <option value="delivered" <?php echo safeGet($order, 'status') === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                    <option value="cancelled" <?php echo safeGet($order, 'status') === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                                <button type="submit" name="update_status" class="btn btn-sm btn-outline-primary">Update</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($customOrders)): ?>
                    <tr>
                        <td colspan="12" class="text-center">No custom orders yet.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

           <!-- DTF Orders Tab -->
<div class="tab-pane fade" id="dtf-orders" role="tabpanel">
    <div class="card p-4 shadow-sm rounded-3">
        <h5 class="fw-bold mb-4">DTF Orders</h5>
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer Name</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Date & Time</th>
                        <th>Designs Count</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dtfOrders as $order): ?>
                    <tr>
                        <td><?php echo $order['id']; ?></td>
                        <td><?php echo htmlspecialchars(safeGet($order, 'customer_name', 'N/A')); ?></td>
                        <td><?php echo htmlspecialchars(safeGet($order, 'phone', 'N/A')); ?></td>
                        <td><?php echo htmlspecialchars(substr(safeGet($order, 'address', ''), 0, 50)) . '...'; ?></td>
                        <td><?php echo htmlspecialchars(safeGet($order, 'created_at', 'N/A')); ?></td>
                        <td><?php echo htmlspecialchars(safeGet($order, 'designs_count', 0)); ?></td>
                        <td>
                            <span class="badge bg-<?php echo safeGet($order, 'status') === 'pending' ? 'warning' : (safeGet($order, 'status') === 'confirmed' ? 'success' : (safeGet($order, 'status') === 'delivered' ? 'info' : 'danger')); ?>">
                                <?php echo ucfirst(htmlspecialchars(safeGet($order, 'status', 'pending'))); ?>
                            </span>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-primary me-2 view-designs-btn" data-order-id="<?php echo $order['id']; ?>">
                                View Designs
                            </button>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                <input type="hidden" name="order_type" value="dtf">
                                <select name="status" class="form-select form-select-sm me-2">
                                    <option value="pending" <?php echo safeGet($order, 'status') === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="confirmed" <?php echo safeGet($order, 'status') === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                    <option value="delivered" <?php echo safeGet($order, 'status') === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                    <option value="cancelled" <?php echo safeGet($order, 'status') === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                                <button type="submit" name="update_status" class="btn btn-sm btn-outline-primary">Update</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($dtfOrders)): ?>
                    <tr>
                        <td colspan="8" class="text-center">No DTF orders yet.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Template (will be dynamically filled) -->
<div class="modal fade" id="designsModal" tabindex="-1" aria-labelledby="designsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="designsModalLabel">DTF Order - Designs</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="designsModalBody">
                <!-- Content will be loaded dynamically -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

            <!-- Users Tab -->
            <div class="tab-pane fade" id="users" role="tabpanel">
                <div class="card p-4 shadow-sm rounded-3 mb-5">
                    <h5 class="fw-bold mb-4">Add New User</h5>
                    <form method="POST">
                        <div class="mb-3">
                            <label for="name" class="form-label fw-bold">Name</label>
                            <input type="text" name="name" id="name" class="form-control rounded-3" required>
                        </div>
                        <div class="mb-3">
                            <label for="phone" class="form-label fw-bold">Phone</label>
                            <input type="text" name="phone" id="phone" class="form-control rounded-3" required>
                        </div>
                        <div class="mb-3">
                            <label for="address" class="form-label fw-bold">Address</label>
                            <textarea name="address" id="address" class="form-control rounded-3" rows="3" required></textarea>
                        </div>
                        <button type="submit" name="add_user" class="btn btn-dark rounded-pill px-5 py-2">Add User</button>
                    </form>
                </div>

                <div class="card p-4 shadow-sm rounded-3">
                    <h5 class="fw-bold mb-4">Users List</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Address</th>
                                    <th>Created At</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['name']); ?></td>
                                    <td><?php echo htmlspecialchars($user['phone']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($user['address'], 0, 50)) . '...'; ?></td>
                                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <a href="admin.php?edit_user=<?php echo urlencode($user['name']); ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <a href="admin.php?delete_user_name=<?php echo urlencode($user['name']); ?>&delete_user_phone=<?php echo urlencode($user['phone']); ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure?')">Delete</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="5" class="text-center">No users yet.</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Subscribers Tab -->
            <div class="tab-pane fade" id="subscribers" role="tabpanel">
                <div class="card p-4 shadow-sm rounded-3 mb-5">
                    <h5 class="fw-bold mb-4">Send Email to All Subscribers</h5>
                    <form method="POST">
                        <div class="mb-3">
                            <label for="subject" class="form-label fw-bold">Subject</label>
                            <input type="text" name="subject" id="subject" class="form-control rounded-3" required>
                        </div>
                        <div class="mb-3">
                            <label for="message" class="form-label fw-bold">Message</label>
                            <textarea name="message" id="message" class="form-control rounded-3" rows="5" required></textarea>
                        </div>
                        <button type="submit" name="send_email" class="btn btn-dark rounded-pill px-5 py-2">Send Email</button>
                    </form>
                </div>

                <div class="card p-4 shadow-sm rounded-3">
                    <h5 class="fw-bold mb-4">Subscribers List</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Email</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subscribers as $subscriber): ?>
                                <tr>
                                    <td><?php echo $subscriber['id']; ?></td>
                                    <td><?php echo htmlspecialchars($subscriber['email']); ?></td>
                                    <td>
                                        <a href="admin.php?edit_subscriber=<?php echo $subscriber['id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($subscribers)): ?>
                                <tr>
                                    <td colspan="3" class="text-center">No subscribers yet.</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Testimonials Tab -->
            <div class="tab-pane fade" id="testimonials" role="tabpanel">
                <div class="card p-4 shadow-sm rounded-3 mb-5">
                    <h5 class="fw-bold mb-4">Add New Testimonial</h5>
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="name" class="form-label fw-bold">Name</label>
                            <input type="text" name="name" id="name" class="form-control rounded-3" required>
                        </div>
                        <div class="mb-3">
                            <label for="rating" class="form-label fw-bold">Rating (1-5)</label>
                            <select name="rating" id="rating" class="form-select rounded-3">
                                <option value="1">1 Star</option>
                                <option value="2">2 Stars</option>
                                <option value="3">3 Stars</option>
                                <option value="4">4 Stars</option>
                                <option value="5" selected>5 Stars</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="message" class="form-label fw-bold">Message</label>
                            <textarea name="message" id="message" class="form-control rounded-3" rows="4" required></textarea>
                        </div>
                        <div class="mb-3">
                            <label for="image" class="form-label fw-bold">Upload Image (JPG/PNG/JPEG)</label>
                            <input type="file" name="image" id="image" class="form-control rounded-3" accept="image/jpeg,image/jpg,image/png">
                        </div>
                        <button type="submit" name="add_testimonial" class="btn btn-dark rounded-pill px-5 py-2">Add Testimonial</button>
                    </form>
                </div>

                <div class="card p-4 shadow-sm rounded-3">
                    <h5 class="fw-bold mb-4">Testimonials List</h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Rating</th>
                                    <th>Message</th>
                                    <th>Image</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($testimonials as $testimonial): ?>
                                <tr>
                                    <td><?php echo $testimonial['id']; ?></td>
                                    <td><?php echo htmlspecialchars($testimonial['name']); ?></td>
                                    <td>
                                        <?php
                                        $rating = intval($testimonial['rating']);
                                        for ($i = 1; $i <= 5; $i++) {
                                            if ($i <= $rating) {
                                                echo '<i class="bi bi-star-fill text-warning"></i>';
                                            } else {
                                                echo '<i class="bi bi-star text-warning"></i>';
                                            }
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo htmlspecialchars(substr($testimonial['message'], 0, 50)) . '...'; ?></td>
                                    <td>
                                        <?php if (!empty($testimonial['image'])): ?>
                                            <img src="<?php echo htmlspecialchars($testimonial['image']); ?>" alt="Testimonial" class="img-thumbnail" style="max-height: 50px;">
                                        <?php else: ?>
                                            No image
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="admin.php?edit_testimonial=<?php echo $testimonial['id']; ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                        <a href="admin.php?delete_testimonial=<?php echo $testimonial['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure?')">Delete</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($testimonials)): ?>
                                <tr>
                                    <td colspan="6" class="text-center">No testimonials yet.</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Ensure modals work properly
document.addEventListener('DOMContentLoaded', function() {
    var modals = document.querySelectorAll('.modal');
    modals.forEach(function(modal) {
        modal.addEventListener('show.bs.modal', function() {
            // Any additional modal initialization can go here
        });
    });
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle view designs button clicks
    const viewDesignsButtons = document.querySelectorAll('.view-designs-btn');
    const designsModal = new bootstrap.Modal(document.getElementById('designsModal'));
    
    viewDesignsButtons.forEach(button => {
        button.addEventListener('click', function() {
            const orderId = this.getAttribute('data-order-id');
            
            // Fetch designs for this order via AJAX
            fetch(`get_dtf_designs.php?order_id=${orderId}`)
                .then(response => response.text())
                .then(html => {
                    // Update modal content
                    document.getElementById('designsModalBody').innerHTML = html;
                    
                    // Update modal title
                    document.getElementById('designsModalLabel').textContent = `DTF Order #${orderId} - Designs`;
                    
                    // Show modal
                    designsModal.show();
                })
                .catch(error => {
                    console.error('Error fetching designs:', error);
                    document.getElementById('designsModalBody').innerHTML = 
                        '<div class="alert alert-danger">Error loading designs. Please try again.</div>';
                    designsModal.show();
                });
        });
    });
});
</script>

<?php
ob_end_flush(); // Flush the output buffer
include 'footer.php';
?>