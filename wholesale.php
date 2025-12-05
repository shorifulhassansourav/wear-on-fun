<?php
include 'header.php';
$pageTitle = 'Wholesale';
include 'config/db.php';

// Fetch All Products
$stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
$prods = $stmt->fetchAll();
?>
<main>
    <!-- Hero Section -->
    <section class="hero py-3" style="background: #f8f9fa; padding-top: 1rem !important; min-height: 25vh; text-align: center;">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-12">
                    <h1 class="display-3 fw-bold mb-4" style="line-height: 1.1; white-space: nowrap;">Boost Your Business with WEAR ON!</h1>
                    <p class="lead fs-5 mb-4">Save your design name as their size(W:H) & piece. Example: A3(5piece).png, A4(10piece).jpg, 5x4(7piece).png, etc.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Wholesale Products Section -->
    <section class="py-3">
        <div class="container">
            <h2 class="text-center mb-3 fw-bold fs-1">Our Wholesale Products</h2>
            <div class="row row-cols-1 row-cols-md-4 g-4 justify-content-center">
                <?php foreach($prods as $p): ?>
                <div class="col">
                    <div class="card border-0 shadow-sm h-100 text-center p-3 bg-white rounded-3">
                        <img src="<?php echo htmlspecialchars($p['image'] ?? 'assets/images/default.jpg'); ?>" class="card-img-top rounded-top" alt="<?php echo htmlspecialchars($p['name']); ?>" style="height: 250px; object-fit: cover; width: 100%;">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <h5 class="card-title mt-2"><?php echo htmlspecialchars($p['name']); ?></h5>
                            <p class="fw-bold fs-4 mb-3"><?php echo number_format($p['price'], 2); ?> TK</p>
                            <p class="small mb-3"><?php echo htmlspecialchars($p['description']); ?></p>
                            <p class="text-muted mb-3">Minimum Order Quantity: 50 pieces</p>
                            <a href="product-detail.php?id=<?php echo $p['id']; ?>" class="btn btn-dark rounded-pill mt-auto">ORDER NOW</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($prods)): ?>
                <div class="col-12 text-center">
                    <p class="lead">No products available yet.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Happy Customers Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-5 fw-bold fs-1">OUR HAPPY CUSTOMERS</h2>
            <div class="row row-cols-1 row-cols-md-3 g-4 justify-content-center">
                <?php
                $stmt = $pdo->query("SELECT * FROM testimonials");
                $tests = $stmt->fetchAll();
                foreach($tests as $t): ?>
                <div class="col">
                    <div class="card border-0 shadow-sm h-100 p-4 text-start bg-white rounded-3">
                        <img src="assets/images/<?php echo htmlspecialchars($t['image'] ?? 'sarah.jpg'); ?>" class="rounded-circle mx-auto d-block mb-3" alt="<?php echo htmlspecialchars($t['name']); ?>" style="width: 80px; height: 80px; object-fit: cover;">
                        <div class="text-warning mb-2 fs-5 text-center">⭐⭐⭐⭐ <?php echo round($t['rating']); ?>/5</div>
                        <h6 class="fw-bold mb-2 text-center"><?php echo htmlspecialchars($t['name']); ?></h6>
                        <p class="small lh-sm text-muted"><?php echo substr($t['message'], 0, 100) . '...'; ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>
<?php include 'footer.php'; ?>