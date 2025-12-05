<?php
include 'header.php';
 $pageTitle = 'Product Detail';
include 'config/db.php';

 $id = $_GET['id'] ?? 0;
if ($id <= 0) {
    header('Location: wholesale.php');
    exit;
}

 $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
 $stmt->execute([$id]);
 $product = $stmt->fetch();
if (!$product) {
    header('Location: wholesale.php');
    exit;
}

// Handle Add to Cart
if (isset($_POST['add_to_cart'])) {
    $quantity = $_POST['quantity'] ?? 50;
    $color = $_POST['color'] ?? '';
    $size = $_POST['size'] ?? '';
    $range = $_POST['range'] ?? '';
    
    // Find the price for the selected range
    $rangePrice = 0.00; // Default price
    $ranges = explode(',', $product['quantity_ranges'] ?? '');
    
    if (!empty($ranges) && $range) {
        foreach ($ranges as $r) {
            $rangeParts = explode(':', $r);
            if (count($rangeParts) >= 2) {
                $rangeVal = trim($rangeParts[0]);
                $price = trim($rangeParts[1]);
                
                if ($rangeVal === $range) {
                    $rangePrice = floatval($price);
                    break;
                }
            }
        }
    }
    
    // Calculate total
    $total = $rangePrice * $quantity;
    
    // Store in cart with source
    $_SESSION['cart'][] = [
        'id' => $id,
        'name' => $product['name'],
        'price' => $rangePrice,
        'quantity' => $quantity,
        'color' => $color,
        'size' => $size,
        'range' => $range,
        'total' => $total,
        'source' => 'product_details'
    ];
    
    // Redirect to cart page
    header('Location: cart.php');
    exit;
}
?>

<style>
/* Custom styles for color selection */
.color-option {
    position: relative;
    display: inline-block;
}

.color-option .color-btn {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: 2px solid transparent;
    cursor: pointer;
    transition: all 0.2s ease;
}

.color-option .color-btn:hover {
    transform: scale(1.05);
}

.color-option .color-btn.active {
    border: 3px solid #fff;
    box-shadow: 0 0 0 1px rgba(0,0,0,0.2);
}

.color-option .checkmark {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    pointer-events: none;
}

.color-option .checkmark i {
    color: #fff;
    font-size: 1.2rem;
    text-shadow: 0 0 2px rgba(0,0,0,0.5);
}
</style>

<main class="py-5" style="background: #fff; min-height: 100vh;">
    <div class="container">
        <div class="row g-4">
            <!-- Product Image -->
            <div class="col-md-6">
                <div class="card border-0 shadow-sm p-3 rounded-3">
                    <?php
                    $imagePath = htmlspecialchars($product['image'] ?? 'assets/images/one-life-tshirt.jpg');
                    if (file_exists($imagePath)) {
                        echo '<img src="' . $imagePath . '" class="card-img-top rounded-top" alt="' . htmlspecialchars($product['name']) . '" style="height: 400px; object-fit: cover; width: 100%;">';
                    } else {
                        echo '<img src="https://via.placeholder.com/600x400" class="img-fluid rounded" alt="' . htmlspecialchars($product['name']) . '" style="height: 400px; object-fit: cover; width: 100%;">';
                    }
                    ?>
                </div>
            </div>

            <!-- Product Details -->
            <div class="col-md-6">
                <div class="card border-0 shadow-sm p-4 rounded-3">
                    <h1 class="display-5 fw-bold mb-2"><?php echo htmlspecialchars($product['name'] ?? 'Unnamed Product'); ?></h1>
                    <p class="text-muted mb-2">Minimum 50 pieces</p>
                    <h2 class="fw-bold fs-3 mb-4" id="productPrice"><?php echo number_format(floatval($product['price'] ?? 0.00), 2); ?> TK</h2>
                    <p class="mb-4"><?php echo htmlspecialchars($product['description'] ?? 'No description available.'); ?></p>

                    <form method="POST" id="productForm">
                        <!-- Quantity Range -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Quantity Range</label>
                            <div class="btn-group w-100 mb-2" role="group" id="rangeGroup">
                                <?php
                                $ranges = explode(',', $product['quantity_ranges'] ?? '');
                                $selectedRange = $_POST['range'] ?? ($ranges[0] ?? '');
                                if (!empty($ranges)) {
                                    foreach ($ranges as $range) {
                                        // Split the range string into range value and price
                                        $rangeParts = explode(':', $range);
                                        if (count($rangeParts) >= 2) {
                                            $rangeVal = trim($rangeParts[0]);
                                            $price = trim($rangeParts[1]);
                                            
                                            // Extract min and max values from range
                                            if (strpos($rangeVal, '+') !== false) {
                                                // Handle "200+" format
                                                $minValue = intval(str_replace('+', '', $rangeVal));
                                                $maxValue = 999999; // A very large number to represent infinity
                                                $displayText = "Minimum: $minValue";
                                            } else {
                                                // Handle "50-99" format
                                                $minMaxParts = explode('-', $rangeVal);
                                                if (count($minMaxParts) >= 2) {
                                                    $minValue = intval(trim($minMaxParts[0]));
                                                    $maxValue = intval(trim($minMaxParts[1]));
                                                    $displayText = "$minValue-$maxValue";
                                                } else {
                                                    // Default values if format is unexpected
                                                    $minValue = 50;
                                                    $maxValue = 100;
                                                    $displayText = "$minValue-$maxValue";
                                                }
                                            }
                                            
                                            $active = ($selectedRange === $rangeVal) ? 'active' : '';
                                            echo "<button type='button' data-value='$rangeVal' data-min='$minValue' data-max='$maxValue' data-display='$displayText' data-price='$price' class='btn btn-outline-dark $active rounded-pill' onclick='updateRange(this)'>$rangeVal: " . number_format(floatval($price), 2) . " TK</button>";
                                        }
                                    }
                                } else {
                                    echo "<p class='text-muted'>No ranges available.</p>";
                                }
                                ?>
                            </div>
                            <input type="hidden" name="range" id="selectedRange" value="<?php echo htmlspecialchars($selectedRange); ?>">
                        </div>

                        <!-- Select Colors -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Select Colors</label>
                            <div class="d-flex flex-wrap gap-2 mb-2" id="colorGroup">
                                <?php
                                $colors = explode(',', $product['colors'] ?? '');
                                $selectedColor = $_POST['color'] ?? ($colors[0] ?? '');
                                if (!empty($colors)) {
                                    foreach ($colors as $color) {
                                        $active = ($selectedColor === $color) ? 'active' : '';
                                        echo "
                                        <div class='color-option'>
                                            <button type='button' data-value='$color' class='color-btn $active' 
                                                    style='background-color: $color;' 
                                                    onclick='updateSelection(this, \"color\")'>
                                            </button>
                                            <div class='checkmark'>
                                                <i class='bi bi-check-lg " . ($active ? '' : 'd-none') . "'></i>
                                            </div>
                                        </div>";
                                    }
                                } else {
                                    echo "<p class='text-muted'>No colors available.</p>";
                                }
                                ?>
                            </div>
                            <input type="hidden" name="color" id="selectedColor" value="<?php echo htmlspecialchars($selectedColor); ?>">
                        </div>

                        <!-- Choose Size -->
                        <div class="mb-3">
                            <label class="form-label fw-bold">Choose Size</label>
                            <div class="btn-group w-100 mb-2" role="group" id="sizeGroup">
                                <?php
                                $sizes = explode(',', $product['sizes'] ?? '');
                                $selectedSize = $_POST['size'] ?? ($sizes[0] ?? '');
                                if (!empty($sizes)) {
                                    foreach ($sizes as $size) {
                                        $active = ($selectedSize === $size) ? 'active' : '';
                                        echo "<button type='button' data-value='$size' class='btn btn-outline-dark $active rounded-pill' onclick='updateSelection(this, \"size\")'>$size</button>";
                                    }
                                } else {
                                    echo "<p class='text-muted'>No sizes available.</p>";
                                }
                                ?>
                            </div>
                            <input type="hidden" name="size" id="selectedSize" value="<?php echo htmlspecialchars($selectedSize); ?>">
                        </div>

                        <!-- Quantity Input -->
                        <div class="mb-3">
                            <label for="quantity" class="form-label fw-bold">Quantity</label>
                            <div class="input-group">
                                <button type="button" class="btn btn-outline-dark rounded-start" id="decreaseQty">-</button>
                                <input type="number" name="quantity" id="quantity" class="form-control text-center" value="<?php echo $_POST['quantity'] ?? 50; ?>" min="50">
                                <button type="button" class="btn btn-outline-dark rounded-end" id="increaseQty">+</button>
                            </div>
                            <small class="text-muted d-block mt-1" id="quantityHint">Minimum: 50 pieces</small>
                        </div>

                        <!-- Add to Cart Button -->
                        <div>
                            <?php if (isset($_POST['add_to_cart'])) echo '<div class="alert alert-success text-center mb-3">Added to cart!</div>'; ?>
                            <button type="submit" name="add_to_cart" class="btn btn-dark rounded-pill px-5 py-3 fs-4 w-100">Add to Cart</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Function to update range selection and quantity
function updateRange(button) {
    // Remove active class from all buttons in the group
    const group = button.parentElement;
    group.querySelectorAll('.btn').forEach(b => b.classList.remove('active'));
    
    // Add active class to clicked button
    button.classList.add('active');
    
    // Update hidden input value
    const value = button.getAttribute('data-value');
    document.getElementById('selectedRange').value = value;
    
    // Get min, max, display, and price values
    const minQty = parseInt(button.getAttribute('data-min'));
    const maxQty = parseInt(button.getAttribute('data-max'));
    const displayText = button.getAttribute('data-display');
    const price = parseFloat(button.getAttribute('data-price'));
    
    // Get quantity input, hint, and price elements
    const qtyInput = document.getElementById('quantity');
    const qtyHint = document.getElementById('quantityHint');
    const productPrice = document.getElementById('productPrice');
    
    // Set the quantity to the minimum value for this range
    qtyInput.value = minQty;
    
    // Set min and max attributes
    qtyInput.setAttribute('min', minQty);
    qtyInput.setAttribute('max', maxQty);
    
    // Update hint text
    if (displayText.includes('Minimum')) {
        // For "200+" format
        qtyHint.textContent = `${displayText} pieces`;
    } else {
        // For "50-99" format
        qtyHint.textContent = `Quantity: ${displayText} pieces`;
    }
    
    // Update price display
    productPrice.textContent = price.toFixed(2) + ' TK';
    
    // Trigger change event to ensure consistency
    qtyInput.dispatchEvent(new Event('change'));
    
    // Debug output
    console.log('Range updated:', {
        value: value,
        minQty: minQty,
        maxQty: maxQty,
        displayText: displayText,
        price: price
    });
}

// Function to update color and size selections
function updateSelection(button, type) {
    if (type === 'color') {
        // For colors, we need to handle the parent div and checkmark
        const colorOptions = document.querySelectorAll('#colorGroup .color-option');
        colorOptions.forEach(colorOption => {
            const btn = colorOption.querySelector('.color-btn');
            const checkmark = colorOption.querySelector('.checkmark i');
            
            if (btn === button) {
                btn.classList.add('active');
                checkmark.classList.remove('d-none');
            } else {
                btn.classList.remove('active');
                checkmark.classList.add('d-none');
            }
        });
        
        // Update hidden input value
        const value = button.getAttribute('data-value');
        document.getElementById('selectedColor').value = value;
    } else {
        // For sizes, use the original logic
        const group = button.parentElement;
        group.querySelectorAll('.btn').forEach(b => b.classList.remove('active'));
        button.classList.add('active');
        
        // Update hidden input value
        const value = button.getAttribute('data-value');
        document.getElementById('selectedSize').value = value;
    }
}

// Quantity decrease button
document.getElementById('decreaseQty').addEventListener('click', function() {
    const qtyInput = document.getElementById('quantity');
    const minValue = parseInt(qtyInput.getAttribute('min'));
    let currentValue = parseInt(qtyInput.value);
    
    if (currentValue > minValue) {
        qtyInput.value = currentValue - 1;
        qtyInput.dispatchEvent(new Event('change'));
    }
});

// Quantity increase button
document.getElementById('increaseQty').addEventListener('click', function() {
    const qtyInput = document.getElementById('quantity');
    const maxValue = parseInt(qtyInput.getAttribute('max'));
    let currentValue = parseInt(qtyInput.value);
    
    if (currentValue < maxValue) {
        qtyInput.value = currentValue + 1;
        qtyInput.dispatchEvent(new Event('change'));
    }
});

// Validate quantity when manually changed
document.getElementById('quantity').addEventListener('change', function() {
    const qtyInput = this;
    const minValue = parseInt(qtyInput.getAttribute('min'));
    const maxValue = parseInt(qtyInput.getAttribute('max'));
    let currentValue = parseInt(qtyInput.value);
    
    // Ensure quantity is within range
    if (isNaN(currentValue) || currentValue < minValue) {
        qtyInput.value = minValue;
    } else if (currentValue > maxValue) {
        qtyInput.value = maxValue;
    }
});

// Initialize the page when DOM is fully loaded
document.addEventListener('DOMContentLoaded', function() {
    // Find the first range button (if any)
    const firstRangeBtn = document.querySelector('#rangeGroup .btn');
    if (firstRangeBtn) {
        // Trigger the updateRange function on the first button
        updateRange(firstRangeBtn);
    }
    
    // Find the first color button (if any)
    const firstColorBtn = document.querySelector('#colorGroup .color-btn');
    if (firstColorBtn) {
        // Trigger the updateSelection function on the first button
        updateSelection(firstColorBtn, 'color');
    }
    
    // Find the first size button (if any)
    const firstSizeBtn = document.querySelector('#sizeGroup .btn');
    if (firstSizeBtn) {
        // Trigger the updateSelection function on the first button
        updateSelection(firstSizeBtn, 'size');
    }
});
</script>

<?php include 'footer.php'; ?>