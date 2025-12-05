<!-- Newsletter Section -->
<section class="bg-dark text-white py-5 text-center">
    <div class="container">
        <h2 class="mb-4 fw-bold fs-3">STAY UPTO DATE ABOUT OUR LATEST OFFERS</h2>
        <form method="POST" class="d-flex justify-content-center">
            <input type="email" name="email" placeholder="Enter your email address" class="form-control rounded-pill me-3 px-4 py-2" style="max-width: 350px; border: none;" required>
            <button type="submit" name="sub" class="btn btn-light rounded-pill px-4 py-2">Subscribe to Newsletter</button>
        </form>
        <?php if (isset($_POST['sub'])) { 
            include 'config/db.php'; 
            $stmt = $pdo->prepare("INSERT IGNORE INTO subscribers (email) VALUES (?)");
            $stmt->execute([$_POST['email']]);
            echo '<div class="alert alert-success mt-3 small">Thanks! You’re subscribed!</div>';
        } ?>
    </div>
</section>

<!-- Main Footer -->
<footer class="bg-dark text-white py-5">
    <div class="container">
        <div class="row g-5">
            <!-- WEARON Info + Social -->
            <div class="col-md-3">
                <h5 class="fw-bold mb-4">WEARON</h5>
                <p class="mb-4">Best DTF print manufacturer in Bangladesh and a leading garments apparel supplier.</p>
                <div class="d-flex gap-4">
                    <a href="#" class="text-white fs-3"><i class="bi bi-twitter-x"></i></a>
                    <a href="#" class="text-white fs-3"><i class="bi bi-facebook"></i></a>
                    <a href="#" class="text-white fs-3"><i class="bi bi-linkedin"></i></a>
                    <a href="#" class="text-white fs-3"><i class="bi bi-instagram"></i></a>
                </div>
            </div>
            
            <!-- Company Links -->
            <div class="col-md-3">
                <h6 class="fw-bold mb-4">Company</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="#" class="text-white text-decoration-none">About</a></li>
                    <li class="mb-2"><a href="#" class="text-white text-decoration-none">Features</a></li>
                    <li class="mb-2"><a href="#" class="text-white text-decoration-none">Works</a></li>
                    <li class="mb-2"><a href="#" class="text-white text-decoration-none">Career</a></li>
                </ul>
            </div>
            
            <!-- Help Links -->
            <div class="col-md-3">
                <h6 class="fw-bold mb-4">Help</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="#" class="text-white text-decoration-none">Customer Support</a></li>
                    <li class="mb-2"><a href="#" class="text-white text-decoration-none">Delivery Details</a></li>
                    <li class="mb-2"><a href="#" class="text-white text-decoration-none">Terms & Conditions</a></li>
                    <li class="mb-2"><a href="#" class="text-white text-decoration-none">Privacy Policy</a></li>
                </ul>
            </div>
            
            <!-- Resources Links -->
            <div class="col-md-3">
                <h6 class="fw-bold mb-4">Resources</h6>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="#" class="text-white text-decoration-none">Free eBooks</a></li>
                    <li class="mb-2"><a href="#" class="text-white text-decoration-none">Development Tutorial</a></li>
                    <li class="mb-2"><a href="#" class="text-white text-decoration-none">How to - Blog</a></li>
                    <li class="mb-2"><a href="#" class="text-white text-decoration-none">Youtube Playlist</a></li>
                </ul>
            </div>
        </div>
        
        <!-- Copyright -->
        <div class="text-center mt-4 pt-4 border-top border-secondary">
            <p class="small mb-0">wearonbd © 2024-2025, All Rights Reserved</p>
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>