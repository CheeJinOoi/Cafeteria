<?php
/**
 * ============================================================================
 * DELETE PRODUCT STAFF PAGE
 * ============================================================================
 * Staff interface for deleting menu items
 * - Team Member: 3+ (DELETE - Removing Products)
 * 
 * Features:
 * - Delete product from system
 * - Confirmation before deletion
 * - Delete via AJAX or form submission
 * ============================================================================
 */

include '../base.php';

auth('admin', 'staff');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $product_id = $_POST['product_id'] ?? null;

    if ($product_id) {
        try {
            $stmt = $_db->prepare('DELETE FROM "product" WHERE product_id = ?');
            if ($stmt->execute([$product_id])) {
                echo json_encode(['success' => true, 'message' => 'Product deleted successfully.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Failed to delete product.']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID.']);
    }
    exit;
}

$_title = 'Admin | Delete Product';
include '../head.php';
?>

<?php if (is_post() && !isset($_POST['product_id'])): ?>
    <div style="text-align: center; padding: 40px; color: #10b981; font-size: 18px; font-weight: 600;">
        Product deleted successfully!
        <br><a href="/product/list.php" style="margin-top: 20px; display: inline-block; padding: 10px 20px; background: #d4af37; color: #0f1419; text-decoration: none; border-radius: 6px;">Back to Products</a>
    </div>
<?php endif; ?>
