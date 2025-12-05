<?php include 'header.php'; $pageTitle = 'Thank You'; 
$orderType = isset($_GET['order_type']) ? $_GET['order_type'] : 'regular';
?>
<main class="py-5" style="background: #fff; min-height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 text-center">
                <div class="card p-5 shadow-sm rounded-3">
                    <div class="text-center mb-4">
                        <i class="bi bi-check-circle-fill text-success" style="font-size: 4rem;"></i>
                    </div>
                    <h1 class="display-4 fw-bold mb-4">Thank You!</h1>
                    <span class="position-relative d-inline-block me-2">
                        <span class="position-absolute top-50 start-50 translate-middle fs-1" style="color: #000;">✦</span>
                    </span>
                    
                    <?php if ($orderType === 'dtf'): ?>
                        <p class="lead fs-5 mb-4">Your DTF printing order has been received. Our team will review your designs and contact you soon!</p>
                        <div class="alert alert-info mb-4">
                            <i class="bi bi-info-circle me-2"></i> We'll process your designs within 24 hours and confirm the pricing.
                        </div>
                    <?php elseif ($orderType === 'wholesale'): ?>
                        <p class="lead fs-5 mb-4">Your wholesale order has been received. We'll contact you soon to confirm availability and delivery details!</p>
                        <div class="alert alert-info mb-4">
                            <i class="bi bi-info-circle me-2"></i> For wholesale orders, please expect a call within 1 business day.
                        </div>
                    <?php else: ?>
                        <p class="lead fs-5 mb-4">Your order has been received. We'll contact you soon to confirm details and arrange delivery!</p>
                        <div class="alert alert-info mb-4">
                            <i class="bi bi-info-circle me-2"></i> You'll receive a confirmation message shortly.
                        </div>
                    <?php endif; ?>
                    
                    <div class="d-flex justify-content-center gap-3 flex-wrap">
                        <a href="index.php" class="btn btn-dark rounded-pill px-5 py-3 fs-4">Return to Home</a>
                        <?php if ($orderType === 'dtf'): ?>
                            <a href="dtf.php" class="btn btn-outline-dark rounded-pill px-5 py-3 fs-4">Upload More Designs</a>
                        <?php elseif ($orderType === 'wholesale'): ?>
                            <a href="wholesale.php" class="btn btn-outline-dark rounded-pill px-5 py-3 fs-4">Browse More Products</a>
                        <?php else: ?>
                            <a href="wholesale.php" class="btn btn-outline-dark rounded-pill px-5 py-3 fs-4">Continue Shopping</a>
                        <?php endif; ?>
                    </div>
                    
                    <div class="mt-5">
                        <h5 class="fw-bold mb-3">What happens next?</h5>
                        <div class="row text-start">
                            <div class="col-md-4 mb-3">
                                <div class="d-flex align-items-start">
                                    <span class="badge bg-dark rounded-pill me-2" style="width: 30px; height: 30px; display: flex; align-items: center; justify-content: center;">1</span>
                                    <div>
                                        <h6 class="fw-bold">Order Confirmation</h6>
                                        <p class="small text-muted">We'll review your order and contact you within 24 hours.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="d-flex align-items-start">
                                    <span class="badge bg-dark rounded-pill me-2" style="width: 30px; height: 30px; display: flex; align-items: center; justify-content: center;">2</span>
                                    <div>
                                        <h6 class="fw-bold">Processing</h6>
                                        <p class="small text-muted">Our team will prepare your order with care and precision.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <div class="d-flex align-items-start">
                                    <span class="badge bg-dark rounded-pill me-2" style="width: 30px; height: 30px; display: flex; align-items: center; justify-content: center;">3</span>
                                    <div>
                                        <h6 class="fw-bold">Delivery</h6>
                                        <p class="small text-muted">We'll deliver your order to your specified address.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <p class="text-muted">Have questions? <a href="#" class="text-dark fw-bold">Contact our support team</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>
<?php include 'footer.php'; ?>