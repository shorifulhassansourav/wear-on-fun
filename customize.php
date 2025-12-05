<?php 
include 'header.php'; 
$pageTitle = 'Customize'; 
include 'config/db.php';

// Handle form submission
if (isset($_POST['add_to_cart'])) {
    $quantity = $_POST['quantity'] ?? 50;
    $description = $_POST['description'] ?? '';
    $note = $_POST['note'] ?? '';
    $mockupFile = '';
    
    // Handle mockup file upload
    if (isset($_FILES['mockup']) && $_FILES['mockup']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $ext = strtolower(pathinfo($_FILES['mockup']['name'], PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            $mockupFile = 'uploads/' . uniqid() . '_' . basename($_FILES['mockup']['name']);
            move_uploaded_file($_FILES['mockup']['tmp_name'], $mockupFile);
        }
    }
    
    // Set price to 0 for custom products (admin will determine actual price)
    $basePrice = 0.00;
    
    // Calculate total (will be 0 since price is 0)
    $total = $basePrice * $quantity;
    
    // Add to cart
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    $_SESSION['cart'][] = [
        'id' => 0, // Custom products don't have an ID
        'name' => 'Custom Product',
        'price' => $basePrice,
        'quantity' => $quantity,
        'total' => $total,
        'description' => $description,
        'note' => $note,
        'mockup_file' => $mockupFile,
        'source' => 'custom_product'
    ];
    
    // Redirect to cart page with success parameter
    header('Location: cart.php?success=1');
    exit;
}
?>

<style>
/* Preview image styling */
.preview-container {
    position: relative;
    width: 100%;
    height: 300px;
    border: 2px dashed #ddd;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    background-color: #f8f9fa;
}

.preview-container img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}

.preview-container .placeholder-text {
    color: #6c757d;
    font-size: 1.1rem;
    text-align: center;
}

.upload-btn {
    position: relative;
    overflow: hidden;
    display: inline-block;
}

.upload-btn input[type=file] {
    position: absolute;
    left: 0;
    top: 0;
    opacity: 0;
    width: 100%;
    height: 100%;
    cursor: pointer;
}
</style>

<main class="py-5" style="background: #fff; min-height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card p-4 shadow-sm rounded-3">
                    <h2 class="fw-bold mb-4 text-center">Customize Your Product</h2>
                    <span class="position-relative d-inline-block me-2">
                        <span class="position-absolute top-50 start-50 translate-middle fs-1" style="color: #000;">✦</span>
                    </span>
                    
                    <form method="POST" enctype="multipart/form-data">
                        <!-- Upload Mockup -->
                        <div class="mb-4 text-center">
                            <h5 class="fw-bold mb-3">Upload Your Mock Up</h5>
                            <div class="preview-container mb-3" id="previewContainer">
                                <div class="placeholder-text">No image uploaded</div>
                            </div>
                            <div class="upload-btn">
                                <button type="button" class="btn btn-outline-dark rounded-pill px-4 py-2 w-100">
                                    <i class="bi bi-cloud-upload me-2"></i> Choose File (JPG/PNG/JPEG)
                                </button>
                                <input type="file" name="mockup" accept="image/jpeg,image/jpg,image/png" onchange="previewMockup(this)">
                            </div>
                        </div>
                        
                        <!-- Description -->
                        <div class="mb-4">
                            <label for="description" class="form-label fw-bold">Special Instructions</label>
                            <textarea name="description" id="description" class="form-control rounded-3" rows="4" placeholder="Please describe your custom product requirements in detail..."></textarea>
                        </div>
                        
                        <!-- Quantity Input -->
                        <div class="mb-4">
                            <label for="quantity" class="form-label fw-bold">Quantity (Minimum 50)</label>
                            <div class="input-group">
                                <button type="button" class="btn btn-outline-dark rounded-start" id="decreaseQty">-</button>
                                <input type="number" name="quantity" id="quantity" class="form-control text-center" value="50" min="50">
                                <button type="button" class="btn btn-outline-dark rounded-end" id="increaseQty">+</button>
                            </div>
                            <small class="text-muted d-block mt-1">Minimum order quantity is 50 pieces</small>
                        </div>
                        
                        <!-- Order Note -->
                        <div class="mb-4">
                            <label for="note" class="form-label fw-bold">Order Note</label>
                            <input type="text" name="note" id="note" class="form-control rounded-3" placeholder="Any additional notes for your order">
                        </div>
                        
                        <!-- Pricing Notice -->
                        <div class="alert alert-info mb-4">
                            <i class="bi bi-info-circle me-2"></i>
                            <strong>Pricing Information:</strong> The price for custom products will be determined after you place your order. Our admin will review your requirements and contact you with a quote.
                        </div>
                        
                        <!-- Add to Cart Button -->
                        <button type="submit" name="add_to_cart" class="btn btn-dark rounded-pill px-5 py-3 fs-4 w-100">Add to Cart</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Function to preview mockup image
function previewMockup(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            const previewContainer = document.getElementById('previewContainer');
            previewContainer.innerHTML = '<img src="' + e.target.result + '" id="mockupPreview" alt="Mockup Preview">';
        }
        reader.readAsDataURL(input.files[0]);
    }
}

// Quantity decrease button
document.getElementById('decreaseQty').addEventListener('click', function() {
    const qtyInput = document.getElementById('quantity');
    const minValue = parseInt(qtyInput.min);
    let currentValue = parseInt(qtyInput.value);
    
    if (currentValue > minValue) {
        qtyInput.value = currentValue - 1;
    }
});

// Quantity increase button
document.getElementById('increaseQty').addEventListener('click', function() {
    const qtyInput = document.getElementById('quantity');
    let currentValue = parseInt(qtyInput.value);
    qtyInput.value = currentValue + 1;
});

// Validate quantity when manually changed
document.getElementById('quantity').addEventListener('change', function() {
    const qtyInput = this;
    const minValue = parseInt(qtyInput.min);
    let currentValue = parseInt(qtyInput.value);
    
    // Ensure quantity is at least the minimum
    if (isNaN(currentValue) || currentValue < minValue) {
        qtyInput.value = minValue;
    }
});
</script>

<?php include 'footer.php'; ?>