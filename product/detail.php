<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include '../base.php';

if (is_post()) {
    $id = req('id');
    
    if ($_user && ($_user->role == 'admin' || $_user->role == 'staff')) {
        $action = req('action') ?? null;
        
        if ($action === 'delete_product') {
        $stm = $_db->prepare('DELETE FROM "product" WHERE product_id = ?');
        $stm->execute([$id]);
        temp('info', 'Product deleted successfully.');
        redirect('/product/list.php'); // redirect to product list after deletion
        } 

        if ($action === 'update_status') {
            $status = req('status');
            $stm = $_db->prepare('UPDATE "product" SET status = ? WHERE product_id = ?');
            $stm->execute([$status, $id]);
            temp('info', 'Product status updated successfully.');
        } elseif ($action === 'update_stock') {
            $availability = req('availability');
            $stm = $_db->prepare('UPDATE "product" SET availability = ? WHERE product_id = ?');
            $stm->execute([$availability, $id]);
            temp('info', 'Product stock updated successfully.');
        }
        redirect();
    } else {
        $unit = req('unit');
        update_cart($id, $unit);
        redirect();
    }
}

$id = req('id');
$stm = $_db->prepare('SELECT p.*, c.category_name FROM "product" p LEFT JOIN "category" c ON p.category_id = c.category_id WHERE p.product_id = ?');
$stm->execute([$id]);
$p = $stm->fetch();
if (!$p) redirect('/product/list.php');

$_title = 'Product | Detail';
include '../head.php';
?>

<style>
    .detail-container {
        max-width: 1000px;
        margin: 0 auto;
        padding: 40px 20px;
    }

    .detail-header {
        display: flex;
        align-items: center;
        gap: 15px;
        margin-bottom: 30px;
    }

    .back-btn {
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.3), rgba(212, 175, 55, 0.2));
        color: var(--primary);
        border: 1px solid rgba(212, 175, 55, 0.5);
        padding: 8px 16px;
        border-radius: 6px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }

    .back-btn:hover {
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.5), rgba(212, 175, 55, 0.4));
        border-color: rgba(212, 175, 55, 0.8);
        transform: translateX(-4px);
    }

    .detail-content {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 40px;
        background: linear-gradient(135deg, rgba(26, 31, 46, 0.4), rgba(30, 41, 59, 0.4));
        border: 1px solid rgba(212, 175, 55, 0.15);
        border-radius: 12px;
        padding: 30px;
    }

    .detail-image {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .detail-image img {
        max-width: 100%;
        height: auto;
        border-radius: 10px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
        border: 1px solid rgba(212, 175, 55, 0.2);
    }

    .detail-info {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .product-title {
        font-size: 28px;
        font-weight: 700;
        color: var(--primary);
        margin: 0;
    }

    .product-description {
        color: var(--text-secondary);
        font-size: 15px;
        line-height: 1.6;
        margin: 0;
    }

    .info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 16px;
    }

    .info-item {
        background: rgba(0, 0, 0, 0.2);
        padding: 12px;
        border-radius: 8px;
        border: 1px solid rgba(212, 175, 55, 0.1);
    }

    .info-label {
        font-size: 12px;
        color: var(--text-secondary);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 600;
        margin-bottom: 6px;
    }

    .info-value {
        font-size: 16px;
        color: var(--text-primary);
        font-weight: 600;
        word-break: break-word;
    }

    .price-badge {
        background: linear-gradient(135deg, var(--primary), #e8c547);
        color: var(--bg-dark);
        padding: 12px;
        border-radius: 8px;
        text-align: center;
        font-size: 24px;
        font-weight: 700;
    }

    .status-badge {
        display: inline-block;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 13px;
        font-weight: 600;
        text-align: center;
    }

    .status-available {
        background: rgba(16, 185, 129, 0.2);
        color: #10b981;
    }

    .status-unavailable {
        background: rgba(239, 68, 68, 0.2);
        color: #ef4444;
    }

    .form-section {
        background: rgba(0, 0, 0, 0.2);
        padding: 16px;
        border-radius: 8px;
        border: 1px solid rgba(212, 175, 55, 0.1);
        margin-top: 10px;
    }

    .form-group {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-bottom: 12px;
    }

    .form-group:last-child {
        margin-bottom: 0;
    }

    .form-label {
        font-size: 12px;
        color: var(--text-secondary);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        font-weight: 600;
    }

    .form-input, .form-select {
        background: rgba(255, 255, 255, 0.08);
        color: var(--text-primary);
        border: 1px solid rgba(212, 175, 55, 0.3);
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 14px;
        font-weight: 500;
        transition: all 0.3s ease;
    }

    .form-input:focus, .form-select:focus {
        outline: none;
        background: rgba(255, 255, 255, 0.12);
        border-color: rgba(212, 175, 55, 0.6);
        box-shadow: 0 0 8px rgba(212, 175, 55, 0.2);
    }

    .form-select {
        appearance: none;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23d4af37' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 8px center;
        background-size: 16px;
        padding-right: 32px;
    }

    .action-buttons {
        display: flex;
        gap: 10px;
        margin-top: 20px;
    }

    .btn {
        flex: 1;
        padding: 10px 16px;
        border: none;
        border-radius: 6px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        text-align: center;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .btn-primary {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        border: 2px solid rgba(16, 185, 129, 0.6);
        position: relative;
        overflow: hidden;
    }

    .btn-primary::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.2);
        transition: left 0.3s ease;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.4);
        border-color: rgba(16, 185, 129, 1);
    }

    .btn-primary:hover::before {
        left: 100%;
    }

    .btn-secondary {
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.3), rgba(212, 175, 55, 0.2));
        color: var(--primary);
        border: 1px solid rgba(212, 175, 55, 0.5);
    }

    .btn-secondary:hover {
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.5), rgba(212, 175, 55, 0.4));
        border-color: rgba(212, 175, 55, 0.8);
        transform: translateY(-2px);
    }

    .btn-update {
        background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        color: white;
    }

    .btn-update:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
    }

    @media (max-width: 768px) {
        .detail-content {
            grid-template-columns: 1fr;
            gap: 20px;
            padding: 20px;
        }

        .info-grid {
            grid-template-columns: 1fr;
        }

        .action-buttons {
            flex-direction: column;
        }
    }
</style>

<div class="detail-container">
    <div class="detail-header">
        <a href="list.php" class="back-btn">← Back to Products</a>
    </div>

    <div class="detail-content">
        <div class="detail-image">
            <img src="/<?= strpos($p->photo, '/') === 0 ? ltrim($p->photo, '/') : 'image/' . $p->photo ?>" 
                 alt="<?= htmlspecialchars($p->product_name) ?>" 
                 onerror="this.src='/image/logo.png'">
        </div>

        <div class="detail-info">
            <h1 class="product-title"><?= htmlspecialchars($p->product_name) ?></h1>
            
            <?php if ($p->description): ?>
                <p class="product-description"><?= htmlspecialchars($p->description) ?></p>
            <?php endif ?>

            <div class="price-badge">RM <?= number_format($p->price, 2) ?></div>

            <div class="info-grid">
                <div class="info-item">
                    <div class="info-label">Product ID</div>
                    <div class="info-value">#<?= $p->product_id ?></div>
                </div>

                <div class="info-item">
                    <div class="info-label">Category</div>
                    <div class="info-value"><?= htmlspecialchars($p->category_name ?? 'N/A') ?></div>
                </div>

                <div class="info-item">
                    <div class="info-label">Stock Available</div>
                    <div class="info-value"><?= $p->availability ?> units</div>
                </div>

                <div class="info-item">
                    <div class="info-label">Status</div>
                    <div class="info-value">
                        <span class="status-badge <?= $p->status === 'Available' ? 'status-available' : 'status-unavailable' ?>">
                            <?= $p->status === 'Available' ? '✓ Available' : '✗ Unavailable' ?>
                        </span>
                    </div>
                </div>

                <div class="info-item">
                    <div class="info-label">Created Date</div>
                    <div class="info-value"><?= date('d M Y', strtotime($p->created_at)) ?></div>
                </div>
            </div>

            <?php if ($_user && ($_user->role == 'admin' || $_user->role == 'staff')): ?>
                <div class="form-section">
                    <h3 style="margin: 0 0 16px 0; color: var(--primary); font-size: 14px; text-transform: uppercase; letter-spacing: 0.5px;">Admin Controls</h3>
                    
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <!-- Status Form -->
                        <form method="post" style="display: contents;">
                            <?= html_hidden('id', $p->product_id) ?>
                            <?= html_hidden('action', 'update_status') ?>
                            <div class="form-group">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select" onchange="this.form.submit()">
                                    <option value="Available" <?= $p->status == 'Available' ? 'selected' : '' ?>>Available</option>
                                    <option value="Unavailable" <?= $p->status == 'Unavailable' ? 'selected' : '' ?>>Unavailable</option>
                                </select>
                            </div>
                        </form>

                        <!-- Stock Form -->
                        <form method="post" style="display: contents;">
                            <?= html_hidden('id', $p->product_id) ?>
                            <?= html_hidden('action', 'update_stock') ?>
                            <div class="form-group">
                                <label class="form-label">Stock</label>
                                <input type="number" name="availability" class="form-input" value="<?= $p->availability ?>" min="0" onchange="this.form.submit()">
                            </div>
                        </form>
                    </div>

                    <!-- Edit & Delete Buttons -->
                    <div style="display: flex; gap: 12px; margin-top: 12px;">
                        <a href="editproduct.php?id=<?= htmlspecialchars($p->product_id) ?>" class="btn btn-update" style="flex: 1;">✏️ Edit Product Details</a>

                        <form method="post" style="flex: 1;" onsubmit="return confirm('Are you sure you want to delete this product?');">
                            <?= html_hidden('id', $p->product_id) ?>
                            <?= html_hidden('action', 'delete_product') ?>
                            <button type="submit" class="btn btn-secondary" style="width: 100%;">🗑️ Delete Product</button>
                        </form>
                    </div>
                </div>

            <?php elseif ($_user && $_user->role == 'student'): ?>
                <?php if ($p->status == 'Available'): ?>
                    <form method="post" class="action-buttons">
                        <?= html_hidden('id', $p->product_id) ?>
                        <div class="form-group" style="margin: 0;">
                            <label class="form-label">Quantity</label>
                            <div style="display: flex; gap: 8px;">
                                <select name="unit" class="form-select" style="flex: 1;">
                                    <?php foreach ($_units as $k => $v): ?>
                                        <option value="<?= $k ?>"><?= $v ?></option>
                                    <?php endforeach ?>
                                </select>
                                <button type="submit" class="btn btn-primary" style="flex: 1; margin: 0;">🛒 ADD TO CART</button>
                            </div>
                        </div>
                    </form>
                <?php else: ?>
                    <div style="background: rgba(239, 68, 68, 0.2); color: #ef4444; padding: 12px; border-radius: 6px; text-align: center; font-weight: 600; border: 1px solid rgba(239, 68, 68, 0.3);">
                        ✗ This product is currently unavailable
                    </div>
                <?php endif ?>
            <?php endif ?>
        </div>
    </div>
</div>

<script src="/js/cart.js"></script>
<?php include '../foot.php'; ?>