<?php
include 'config/db.php';

// Check if order_id is provided
if (!isset($_GET['order_id']) || empty($_GET['order_id'])) {
    echo '<div class="alert alert-danger">Order ID is required.</div>';
    exit;
}

 $orderId = $_GET['order_id'];

try {
    // Fetch designs for this order
    $stmt = $pdo->prepare("SELECT * FROM dtf_order_images WHERE order_id = ?");
    $stmt->execute([$orderId]);
    $designs = $stmt->fetchAll();
    
    if (!empty($designs)):
    ?>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Design</th>
                        <th>Instructions</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($designs as $design): ?>
                        <tr>
                            <td>
                                <img src="<?php echo htmlspecialchars($design['image_path']); ?>" alt="Design" class="img-thumbnail" style="max-height: 100px; max-width: 150px;">
                            </td>
                            <td>
                                <?php 
                                // Check if instructions are in session
                                $instructions = '';
                                if (isset($_SESSION['dtf_instructions']) && isset($_SESSION['dtf_instructions'][$design['id']])) {
                                    $instructions = $_SESSION['dtf_instructions'][$design['id']];
                                } elseif (isset($design['instructions'])) {
                                    $instructions = $design['instructions'];
                                }
                                echo htmlspecialchars($instructions ?: 'No instructions provided');
                                ?>
                            </td>
                            <td>
                                <a href="<?php echo htmlspecialchars($design['image_path']); ?>" download class="btn btn-sm btn-primary">
                                    <i class="bi bi-download"></i> Download
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info">No designs found for this order.</div>
    <?php endif; ?>
<?php
} catch (PDOException $e) {
    echo '<div class="alert alert-danger">Error fetching designs: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
?>