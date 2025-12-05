<?php include 'header.php'; $pageTitle = 'Home'; include 'config/db.php'; 
// Fetch top selling products
try {
    $topSellingProducts = $pdo->query("SELECT * FROM products WHERE top_selling = 1 LIMIT 4")->fetchAll();
} catch (PDOException $e) {
    $topSellingProducts = [];
    $error = "Error fetching top selling products: " . htmlspecialchars($e->getMessage());
}

// Fetch testimonials
 $tests = $pdo->query("SELECT * FROM testimonials")->fetchAll(); 
?>
<main>
<!-- Hero Section -->
<section class="hero py-4" style="background: #f8f9fa; padding-top: 1rem !important; min-height: 70vh;">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 order-lg-1">
                <h1 class="display-3 fw-bold mb-4" style="line-height: 1.1;">PRINT YOUR<br>DREAM! FEEL<br>YOUR VIBE.</h1>
                <p class="lead fs-5 mb-4">Best DTF print manufacturer in Bangladesh and a leading garments apparel supplier.</p>
                
                <!-- Buttons Section -->
                <div class="mt-4">
                    <a href="dtf.php" class="btn btn-dark rounded-pill px-4 py-2 fw-bold me-2" style="display: inline-block;">Print Now</a>
                </div>
            </div>
            <div class="col-lg-6 order-lg-2 position-relative">
                <!-- Direct image tag without file_exists check -->
                <img src="assets/images/hero_couple.png" 
                     class="img-fluid rounded shadow" 
                     alt="Fashion couple in hoodies" 
                     style="height: auto; max-height: 500px; width: 100%; object-fit: contain; display: block;"
                     onerror="this.src='https://via.placeholder.com/600x400?text=Image+Not+Found'; this.onerror=null;">
                
                <span class="position-absolute top-0 start-0 translate-middle fs-1 text-dark mt-2 ms-2">✦</span>
                <span class="position-absolute bottom-0 end-0 translate-middle fs-2 text-dark me-3 mb-3">✦</span>
            </div>
        </div>
        <!-- Stats Row -->
        <div class="row justify-content-center text-center mt-4 pt-3">
            <div class="col-md-4">
                <h2 class="display-6 fw-bold">37+</h2>
                <p class="mb-0 small">National & International Brands</p>
            </div>
            <div class="col-md-4">
                <h2 class="display-6 fw-bold">10000+</h2>
                <p class="mb-0 small">High-Quality Products</p>
            </div>
            <div class="col-md-4">
                <h2 class="display-6 fw-bold">1000+</h2>
                <p class="mb-0 small">Happy Customers</p>
            </div>
        </div>
    </div>
</section>

    <!-- Brand Logos -->
    <section class="bg-dark text-white py-3">
        <div class="container">
            <div class="row justify-content-center align-items-center g-4">
                <div class="col-auto"><img src="assets/images/versace.png" alt="Versace" class="img-fluid" style="max-height: 40px; opacity: 0.8;" width="80"></div>
                <div class="col-auto"><img src="assets/images/zara.png" alt="Zara" class="img-fluid" style="max-height: 40px; opacity: 0.8;" width="80"></div>
                <div class="col-auto"><img src="assets/images/gucci.png" alt="Gucci" class="img-fluid" style="max-height: 40px; opacity: 0.8;" width="80"></div>
                <div class="col-auto"><img src="assets/images/prada.png" alt="Prada" class="img-fluid" style="max-height: 40px; opacity: 0.8;" width="80"></div>
                <div class="col-auto"><img src="assets/images/ck.png" alt="CK" class="img-fluid" style="max-height: 40px; opacity: 0.8;" width="80"></div>
            </div>
        </div>
    </section>

    <!-- Wholesale Service -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5 fw-bold fs-1">OUR WHOLESALE SERVICE</h2>
            <div class="row row-cols-1 row-cols-md-4 g-4 justify-content-center">
                <!-- Summer Card -->
                <div class="col">
                    <div class="card border-0 shadow-sm h-100 text-center p-3 bg-white rounded-3">
                        <img src="assets/images/summer.jpg" class="card-img-top rounded-top" alt="Summer Collections" style="height: 200px; object-fit: cover; width: 100%;">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <h5 class="card-title mt-2">Summer Collections</h5>
                            <div class="text-warning mb-3 fs-5">⭐⭐⭐⭐⭐ 4.5/5</div>
                            <a href="wholesale.php?cat=summer" class="btn btn-dark rounded-pill mt-auto">ORDER NOW</a>
                        </div>
                    </div>
                </div>
                <!-- Winter Card -->
                <div class="col">
                    <div class="card border-0 shadow-sm h-100 text-center p-3 bg-white rounded-3">
                        <img src="assets/images/winter.jpg" class="card-img-top rounded-top" alt="Winter Collections" style="height: 200px; object-fit: cover; width: 100%;">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <h5 class="card-title mt-2">Winter Collections</h5>
                            <div class="text-warning mb-3 fs-5">⭐⭐⭐ 3.5/5</div>
                            <a href="wholesale.php?cat=winter" class="btn btn-dark rounded-pill mt-auto">ORDER NOW</a>
                        </div>
                    </div>
                </div>
                <!-- Tote Bags Card -->
                <div class="col">
                    <div class="card border-0 shadow-sm h-100 text-center p-3 bg-white rounded-3">
                        <img src="assets/images/tote.jpg" class="card-img-top rounded-top" alt="Tote Bags" style="height: 200px; object-fit: cover; width: 100%;">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <h5 class="card-title mt-2">Tote Bags</h5>
                            <div class="text-warning mb-3 fs-5">⭐⭐⭐⭐ 4.5/5</div>
                            <a href="wholesale.php?cat=tote" class="btn btn-dark rounded-pill mt-auto">ORDER NOW</a>
                        </div>
                    </div>
                </div>
                <!-- Customize Card -->
                <div class="col">
                    <div class="card border-0 shadow-sm h-100 text-center p-3 bg-white rounded-3">
                        <img src="assets/images/customize.png" class="card-img-top rounded-top" alt="Customize" style="height: 200px; object-fit: cover; width: 100%;">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <h5 class="card-title mt-2">Customize</h5>
                            <div class="text-warning mb-3 fs-5">⭐⭐⭐⭐ 4.5/5</div>
                            <a href="customize.php" class="btn btn-dark rounded-pill mt-auto">ORDER NOW</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Top Selling Products -->
    <?php if (!empty($topSellingProducts)): ?>
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-5 fw-bold fs-1">Top selling</h2>
            <div class="row row-cols-1 row-cols-md-4 g-4 justify-content-center">
                <?php foreach($topSellingProducts as $p): ?>
                <div class="col">
                    <div class="card border-0 shadow-sm h-100 text-center p-3 bg-white rounded-3">
                        <div class="position-relative">
                            <?php 
                            // Check if image path starts with 'http' or 'https' for external URLs
                            if (filter_var($p['image'], FILTER_VALIDATE_URL)) {
                                $imageSrc = $p['image'];
                            } else {
                                // For local images, ensure the path is correct
                                $imageSrc = $p['image'];
                                // If image doesn't start with 'assets/', prepend it
                                if (strpos($p['image'], 'assets/') !== 0) {
                                    $imageSrc = 'assets/images/' . $p['image'];
                                }
                            }
                            ?>
                            <img src="<?php echo htmlspecialchars($imageSrc); ?>" class="card-img-top rounded-top" alt="<?php echo htmlspecialchars($p['name']); ?>" style="height: 250px; object-fit: cover; width: 100%;">
                            <span class="position-absolute top-0 end-0 badge bg-danger m-2">TOP SELLING</span>
                        </div>
                        <div class="card-body d-flex flex-column justify-content-between">
                            <h5 class="card-title mt-2"><?php echo htmlspecialchars($p['name']); ?></h5>
                            <div class="text-warning mb-3 fs-5">⭐⭐⭐⭐ 4.5/5</div>
                            <p class="fw-bold fs-4 mb-3"><?php echo number_format($p['price'], 2); ?> TK</p>
                            <a href="product-detail.php?id=<?php echo $p['id']; ?>" class="btn btn-dark rounded-pill mt-auto">View All</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Happy Customers -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-5 fw-bold fs-1">OUR HAPPY CUSTOMERS</h2>
            <div class="row row-cols-1 row-cols-md-3 g-4 justify-content-center">
                <?php foreach($tests as $t): ?>
                <div class="col">
                    <div class="card border-0 shadow-sm h-100 p-4 text-start bg-white rounded-3">
                        <?php 
                        // Handle testimonial image path similarly
                        $testimonialImage = $t['image'] ?? 'sarah.jpg';
                        if (!filter_var($testimonialImage, FILTER_VALIDATE_URL) && strpos($testimonialImage, 'assets/') !== 0) {
                            $testimonialImage = 'assets/images/' . $testimonialImage;
                        }
                        ?>
                        <img src="<?php echo htmlspecialchars($testimonialImage); ?>" class="rounded-circle mx-auto d-block mb-3" alt="<?php echo htmlspecialchars($t['name']); ?>" style="width: 80px; height: 80px; object-fit: cover;">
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