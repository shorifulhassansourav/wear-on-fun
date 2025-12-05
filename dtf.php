<?php 
include 'header.php'; 
 $pageTitle = 'DTF'; 
include 'config/db.php'; 

// Create uploads directory if it doesn't exist
if (!file_exists('uploads')) {
    mkdir('uploads', 0777, true);
}

// Clear any previously uploaded designs when the page loads
// This ensures only designs uploaded in the current session are shown
if (isset($_SESSION['dtf_uploads']) && !empty($_SESSION['dtf_uploads'])) {
    // Check if we're coming from a page that should preserve the designs
    $referer = isset($_SERVER['HTTP_REFERER']) ? parse_url($_SERVER['HTTP_REFERER'], PHP_URL_PATH) : '';
    
    // Only clear if we're not coming from cart.php or thank_you.php AND not processing a form submission
    $shouldClear = true;
    
    // Check if coming from cart.php or thank_you.php
    if (strpos($referer, 'cart.php') !== false || strpos($referer, 'thank_you.php') !== false) {
        $shouldClear = false;
    }
    
    // Check if processing a form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $shouldClear = false;
    }
    
    if ($shouldClear) {
        // Delete the files from the server
        foreach ($_SESSION['dtf_uploads'] as $design) {
            if (file_exists($design['file'])) {
                @unlink($design['file']); // Use @ to suppress errors
            }
        }
        // Clear the session
        $_SESSION['dtf_uploads'] = [];
    }
}

// Initialize session for uploads if not exists
if (!isset($_SESSION['dtf_uploads'])) {
    $_SESSION['dtf_uploads'] = [];
}

// Handle file upload
if (isset($_POST['upload'])) {
    $uploaded = 0;
    $errors = [];
    
    for ($i = 1; $i <= count($_FILES); $i++) {
        if (isset($_FILES['design' . $i]) && $_FILES['design' . $i]['error'] == 0) {
            $allowed = ['jpg', 'jpeg', 'png'];
            $ext = strtolower(pathinfo($_FILES['design' . $i]['name'], PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $target = 'uploads/' . uniqid() . '_' . basename($_FILES['design' . $i]['name']);
                
                if (move_uploaded_file($_FILES['design' . $i]['tmp_name'], $target)) {
                    $uploaded++;
                    
                    // Updated code to store instructions with each design
                    $_SESSION['dtf_uploads'][] = [
                        'file' => $target,
                        'instructions' => $_POST['instructions' . $i] ?? '',
                        'id' => uniqid() // Unique ID for deletion
                    ];
                } else {
                    $errors[] = "Failed to save design $i.";
                }
            } else {
                $errors[] = "Design $i must be JPG/PNG/JPEG.";
            }
        }
    }
    
    if ($uploaded > 0) {
        echo '<div class="alert alert-success text-center mt-3">' . $uploaded . ' design(s) uploaded!</div>';
    }
    
    if (!empty($errors)) {
        echo '<div class="alert alert-warning text-center mt-3"><ul class="mb-0">' . implode('', array_map(fn($e) => "<li>$e</li>", $errors)) . '</ul></div>';
    }
}

// Handle design deletion
if (isset($_POST['delete_design']) && isset($_POST['design_id'])) {
    $designId = $_POST['design_id'];
    $deleted = false;
    
    // Find and remove the design with the matching ID
    foreach ($_SESSION['dtf_uploads'] as $key => $design) {
        if (isset($design['id']) && $design['id'] === $designId) {
            // Delete the file from the server
            if (file_exists($design['file'])) {
                @unlink($design['file']); // Use @ to suppress errors
            }
            // Remove from session
            unset($_SESSION['dtf_uploads'][$key]);
            $deleted = true;
            break;
        }
    }
    
    // Reindex array to prevent gaps
    if ($deleted) {
        $_SESSION['dtf_uploads'] = array_values($_SESSION['dtf_uploads']);
        echo '<div class="alert alert-success text-center mt-3">Design deleted successfully!</div>';
    } else {
        echo '<div class="alert alert-danger text-center mt-3">Design not found!</div>';
    }
}

// Handle clear all designs
if (isset($_POST['clear_all'])) {
    // Delete all files from the server
    foreach ($_SESSION['dtf_uploads'] as $design) {
        if (file_exists($design['file'])) {
            @unlink($design['file']); // Use @ to suppress errors
        }
    }
    // Clear the session
    $_SESSION['dtf_uploads'] = [];
    echo '<div class="alert alert-success text-center mt-3">All designs cleared!</div>';
}
?>
<main class="py-5" style="background: #fff; min-height: 100vh;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 text-center">
                <h1 class="display-3 fw-bold mb-3" style="line-height: 1;">Upload Your<br>Design!</h1>
                <span class="position-relative d-inline-block me-2">
                    <span class="position-absolute top-50 start-50 translate-middle fs-1" style="color: #000;">✦</span>
                </span>
                <p class="lead fs-5 mb-5">Save your design name as their size(W:H) & piece. Example: A3(5piece).png, A4(10piece).jpg, 5x4(7piece).png, etc.</p>

                <!-- Display Uploaded Designs -->
                <?php if (!empty($_SESSION['dtf_uploads'])): ?>
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="mb-0">Your Uploaded Designs</h4>
                            <form method="POST" class="d-inline">
                                <button type="submit" name="clear_all" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to clear all designs?')">
                                    <i class="bi bi-trash"></i> Clear All
                                </button>
                            </form>
                        </div>
                        <div class="row row-cols-1 row-cols-md-3 g-3">
                            <?php foreach ($_SESSION['dtf_uploads'] as $index => $design): ?>
                                <div class="col">
                                    <div class="card h-100">
                                        <img src="<?php echo htmlspecialchars($design['file']); ?>" class="card-img-top" alt="Design <?php echo $index + 1; ?>" style="height: 150px; object-fit: cover;">
                                        <div class="card-body p-2">
                                            <p class="small mb-2 text-truncate"><?php echo basename($design['file']); ?></p>
                                            <p class="small text-muted mb-2"><?php echo htmlspecialchars($design['instructions'] ?? 'No instructions'); ?></p>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="design_id" value="<?php echo $design['id']; ?>">
                                                <button type="submit" name="delete_design" class="btn btn-sm btn-outline-danger">
                                                    <i class="bi bi-trash"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" id="uploadForm" class="mb-5">
                    <div id="uploadSlots"></div>
                    <button type="button" id="addMore" class="btn btn-outline-dark rounded-pill px-4 py-2 mb-4">Add More</button>
                    <button type="submit" name="upload" class="btn btn-dark rounded-pill px-5 py-3 fs-4">Upload Designs</button>
                </form>

                <div class="bengali text-start p-4 rounded bg-light shadow mb-5" style="font-family: 'Noto Sans Bengali', sans-serif; line-height: 1.6;">
                    <h5 class="fw-bold mb-4 text-center">ডিটিএফ প্রিন্টিং প্রাইস:</h5>
                    <ul class="list-unstyled fs-5">
                        <li>• ১-৯ মিটার: প্রতি মিটার ৪২০ টাকা (০.৪৫ পয়সা প্রতি স্কয়ার ইঞ্চি)</li>
                        <li>• ১০ মিটার প্লাস: প্রতি মিটার ৪০০ টাকা (০.৪৩ পয়সা প্রতি স্কয়ার ইঞ্চি)</li>
                        <li>খুচরা ১/২ পিস প্রিন্টিং প্রাইস:</li>
                        <li>• ৯০ টাকা (A3 সাইজ / ১১*১৬ ইঞ্চি)</li>
                        <li>• ৫০ টাকা (A4 সাইজ / ৭.৫*১১ ইঞ্চি)</li>
                        <li>• ২৫ টাকা (৫*৫ ইঞ্চি)</li>
                        <li>• ১০ টাকা (৩.৫*৩.৫ ইঞ্চি)</li>
                    </ul>
                    <p class="small mt-3">ডিটিএফ প্রিন্ট এর ক্ষেত্রে প্রিন্ট ফাইল সাজিয়ে প্রিন্ট খরচ বের করা হয়ে থাকে, আপনি আপনার প্রয়োজন অনুযায়ী ডিজাইন আপলোড এবং Add To Cart করে অর্ডার করুন...</p>
                </div>

                <?php if (!empty($_SESSION['dtf_uploads'])): ?>
                    <a href="cart.php" class="btn btn-dark rounded-pill px-5 py-3 fs-4">Add to Cart</a>
                <?php else: ?>
                    <button class="btn btn-secondary rounded-pill px-5 py-3 fs-4" disabled>Add to Cart</button>
                    <p class="text-muted mt-2">Please upload at least one design</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script>
let slotCount = 1;

function addUploadSlot() {
    const slot = document.createElement('div');
    slot.className = 'upload-slot mb-4';
    slot.innerHTML = `
        <label class="form-label fw-bold fs-6">Design ${slotCount}</label>
        <input type="file" name="design${slotCount}" class="d-none" id="design${slotCount}" accept="image/jpeg,image/jpg,image/png" onchange="previewDesign(this, 'preview${slotCount}')">
        <label for="design${slotCount}" class="btn btn-outline-dark rounded-pill px-4 py-2 w-100">
            <i class="bi bi-cloud-upload me-2"></i> Choose File (JPG/PNG/JPEG)
        </label>
        <img id="preview${slotCount}" class="mt-3 rounded shadow mx-auto d-block" style="max-width: 200px; display: none;">
        <small class="text-muted d-block mt-1">Ex: A3(5piece).png</small>
        <div class="mt-3">
            <label class="form-label fw-bold fs-6">Instructions for Design ${slotCount}</label>
            <textarea name="instructions${slotCount}" class="form-control rounded-3 p-2" rows="3" placeholder="Ex: A4 size hole, Background Remove, etc." style="width: 100%;"></textarea>
        </div>
    `;
    document.getElementById('uploadSlots').appendChild(slot);
    slotCount++;
}

function previewDesign(input, previewId) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById(previewId).src = e.target.result;
            document.getElementById(previewId).style.display = 'block';
        }
        reader.readAsDataURL(input.files[0]);
    }
}

// Start with one slot
addUploadSlot();

// Add more on button click
document.getElementById('addMore').addEventListener('click', addUploadSlot);
</script>
<?php include 'footer.php'; ?>