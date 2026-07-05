<?php
/**
 * ============================================================================
 * PRODUCT LIST PAGE
 * ============================================================================
 * Displays all products with filtering and cart management
 * - Team Member: 1 (READ - Viewing Products)
 * 
 * Features:
 * - Filter products by type and price
 * - Display all products
 * - Manage shopping cart
 * ============================================================================
 */

include '../base.php';

// Process cart updates when user adds/updates item quantity
if (is_post() && req('id') !== null && req('unit') !== null) {
    if (!$_user) {
        temp('info', 'Please log in to add items to your cart.');
        redirect('/user/login.php');
        exit;
    }
    
    if ($_user->role !== 'student') {
        temp('info', 'Only students can add items to cart.');
        redirect('/product/list.php');
        exit;
    }
    
    $id   = req('id');
    $unit = req('unit');
    update_cart($id, $unit);
    redirect();
}

// Get all categories from database
$catStmt = $_db->prepare('SELECT category_id, category_name FROM "category" ORDER BY category_name ASC');
$catStmt->execute();
$categories = $catStmt->fetchAll();

// Handle AJAX request for product filtering
if (isset($_GET['action']) && $_GET['action'] === 'filter') {
    $type = $_GET['type'] ?? [];
    $price = $_GET['price'] ?? [];
    
    // Build query with filters
    $sql = 'SELECT * FROM "product" WHERE 1=1';
    $args = [];
    
    if (!empty($type)) {
        $categoryConditions = [];
        foreach ($type as $catId) {
            $categoryConditions[] = 'category_id = ?';
            $args[] = $catId;
        }
        $sql .= ' AND (' . implode(' OR ', $categoryConditions) . ')';
    }
    
    if (!empty($price)) {
        $priceConditions = [];
        if (in_array('low', $price)) {
            $priceConditions[] = 'price < 5';
        }
        if (in_array('mid', $price)) {
            $priceConditions[] = 'price >= 5 AND price < 7';
        }
        if (in_array('high', $price)) {
            $priceConditions[] = 'price >= 7';
        }
        $sql .= ' AND (' . implode(' OR ', $priceConditions) . ')';
    }
    
    $stmt = $_db->prepare($sql);
    $stmt->execute($args);
    $arr = $stmt->fetchAll();
    
    include 'product_grid.php';
    exit;
}

// Get active filters from query parameters
$type = $_GET['type'] ?? [];
$price = $_GET['price'] ?? [];

// Build main query with all filter conditions
$sql = 'SELECT * FROM "product"';
$args = [];

// Filter by category (using category_id)
if (!empty($type)) {
    $categoryConditions = [];
    foreach ($type as $catId) {
        $categoryConditions[] = 'category_id = ?';
        $args[] = $catId;
    }
    $sql .= ' AND (' . implode(' OR ', $categoryConditions) . ')';
}

// Filter by price range (Low: <RM5, Mid: RM5-6.99, High: RM7+)
if (!empty($price)) {
    $priceConditions = [];
    if (in_array('low', $price)) {
        $priceConditions[] = 'price < 5';
    }
    if (in_array('mid', $price)) {
        $priceConditions[] = 'price >= 5 AND price < 7';
    }
    if (in_array('high', $price)) {
        $priceConditions[] = 'price >= 7';
    }
    $sql .= ' AND (' . implode(' OR ', $priceConditions) . ')';
}

// Execute the filtered product query
$stmt = $_db->prepare($sql);
$stmt->execute($args);
$arr = $stmt->fetchAll();

$_title = 'Product | List';
include '../head.php';
?>

<style>
    .page-container {
        display: flex;
        align-items: flex-start;
        gap: 30px;
        padding: 40px;
        max-width: 1600px;
        margin: 0 auto;
    }

    .product-sections {
        flex: 1;
    }

    .product-sections h3 {
        font-size: 20px;
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 24px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .products {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 24px;
        margin-bottom: 40px;
    }

    .product {
        height: 320px;
        position: relative;
        border-radius: 14px;
        overflow: hidden;
        border: 1px solid rgba(212, 175, 55, 0.15);
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
        background: linear-gradient(135deg, rgba(26, 31, 46, 0.5), rgba(30, 41, 59, 0.5));
    }

    .product:hover {
        transform: translateY(-8px) scale(1.02);
        box-shadow: 0 16px 48px rgba(212, 175, 55, 0.25);
        border-color: rgba(212, 175, 55, 0.3);
    }

    .product img {
        display: block;
        width: 100%;
        height: 60%;
        cursor: pointer;
        transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
        object-fit: cover;
    }

    .product:hover img {
        transform: scale(1.1);
    }

    .product-info {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        background: linear-gradient(180deg, transparent -10%, rgba(0, 0, 0, 0.98) 50%);
        padding: 8px 10px;
        color: var(--text-primary);
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .product-name {
        font-weight: 700;
        font-size: 14px;
        line-height: 1.3;
        flex-shrink: 0;
    }

    .product-price {
        font-weight: 600;
        font-size: 13px;
        color: var(--primary);
        line-height: 1.3;
        flex-shrink: 0;
    }

    .add-to-cart-form {
        display: flex;
        gap: 6px;
        align-items: center;
        height: 32px;
        flex-shrink: 0;
        margin-top: 4px;
        margin-left: -8px;
    }

    .quantity-selector {
        display: flex;
        align-items: center;
        gap: 0;
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(6, 182, 212, 0.15));
        border: 1.5px solid rgba(16, 185, 129, 0.5);
        border-radius: 6px;
        padding: 3px;
        flex: 0 0 auto;
        height: 100%;
        box-shadow: 0 2px 8px rgba(16, 185, 129, 0.2);
    }

    .qty-btn {
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.2), rgba(212, 175, 55, 0.1));
        color: var(--text-primary);
        border: none;
        width: 26px;
        height: 26px;
        cursor: pointer;
        font-weight: 700;
        font-size: 16px;
        transition: all 0.2s ease;
        border-radius: 4px;
        padding: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .qty-btn:hover {
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.4), rgba(212, 175, 55, 0.3));
        transform: scale(1.1);
    }

    .qty-btn:active {
        transform: scale(0.95);
    }

    .qty-input {
        background: transparent;
        color: var(--text-primary);
        border: none;
        padding: 0 4px;
        font-weight: 700;
        cursor: pointer;
        text-align: center;
        font-size: 14px;
        width: 32px;
        height: 26px;
        flex-shrink: 0;
        appearance: none;
    }

    .qty-input:focus {
        outline: none;
    }

    .add-to-cart-btn {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
        border: 2px solid rgba(16, 185, 129, 0.6);
        border-radius: 8px;
        padding: 6px 12px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        font-size: 13px;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        white-space: nowrap;
        flex: 1;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        box-shadow: 0 6px 16px rgba(16, 185, 129, 0.35);
        min-width: 80px;
        position: relative;
        overflow: hidden;
    }

    .add-to-cart-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.2);
        transition: left 0.3s ease;
    }

    .add-to-cart-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(16, 185, 129, 0.5);
        border-color: rgba(16, 185, 129, 1);
    }

    .add-to-cart-btn:hover::before {
        left: 100%;
    }

    .add-to-cart-btn:active {
        transform: translateY(-1px);
    }

    .add-to-cart-btn.remove {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important;
        border-color: rgba(239, 68, 68, 1) !important;
    }

    .add-to-cart-btn.remove:hover {
        box-shadow: 0 8px 20px rgba(239, 68, 68, 0.5) !important;
    }

    .login-prompt {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, rgba(0, 0, 0, 0.8), rgba(0, 0, 0, 0.7));
        border-radius: 14px;
        text-align: center;
        color: var(--text-primary);
        padding: 20px;
        font-weight: 700;
        z-index: 10;
    }

    .login-prompt a {
        display: inline-block;
        margin-top: 12px;
        padding: 8px 16px;
        background: var(--primary);
        color: var(--bg-dark);
        text-decoration: none;
        border-radius: 6px;
        font-size: 12px;
        transition: all 0.3s ease;
    }

    .login-prompt a:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(212, 175, 55, 0.3);
    }

    .unavailable-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(135deg, rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.6));
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 14px;
        z-index: 5;
    }

    .unavailable-text {
        background: #ef4444;
        color: white;
        padding: 12px 20px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 14px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .status-form {
        position: absolute;
        top: 50%;
        right: 10px;
        transform: translateY(-50%);
        z-index: 10;
    }

    .status-form select {
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: var(--bg-dark);
        border: 2px solid rgba(255, 255, 255, 0.2);
        border-radius: 6px;
        padding: 6px 10px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        box-shadow: 0 4px 12px rgba(212, 175, 55, 0.35);
        appearance: none;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%230f1419' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right 6px center;
        background-size: 16px;
        padding-right: 28px;
    }

    .status-form select:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(212, 175, 55, 0.5);
        border-color: rgba(255, 255, 255, 0.4);
    }

    .status-form select:active {
        transform: translateY(-50%);
    }

    .status-form select option {
        background: var(--bg-dark);
        color: var(--text-primary);
        padding: 8px;
    }

    @media (max-width: 1200px) {
        .products {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    @media (max-width: 768px) {
        .page-container {
            flex-direction: column;
            gap: 20px;
            padding: 20px;
        }

        .products {
            grid-template-columns: repeat(2, 1fr);
        }

        #filters {
            width: 100%;
        }
    }

    @media (max-width: 480px) {
        .page-container {
            padding: 16px;
        }

        .products {
            grid-template-columns: 1fr;
        }

        .product {
            height: 280px;
        }
    }
</style>

<div class="page-container">
    <!-- Filter Panel -->
    <div id="filters">
        <div class="filter-form">
            <div class="filter-group">
                <h4>Category</h4>
                <?php foreach ($categories as $cat): ?>
                    <label><input type="checkbox" name="type[]" value="<?= $cat->category_id ?>" class="filter-checkbox" <?= in_array($cat->category_id, $type) ? 'checked' : '' ?>> <?= htmlspecialchars($cat->category_name) ?></label>
                <?php endforeach ?>
            </div>

            <div class="filter-group">
                <h4>Price</h4>
                <label><input type="checkbox" name="price[]" value="low" class="filter-checkbox" <?= in_array('low', $price) ? 'checked' : '' ?>> Under RM 5</label>
                <label><input type="checkbox" name="price[]" value="mid" class="filter-checkbox" <?= in_array('mid', $price) ? 'checked' : '' ?>> RM 5 - RM 6.99</label>
                <label><input type="checkbox" name="price[]" value="high" class="filter-checkbox" <?= in_array('high', $price) ? 'checked' : '' ?>> RM 7 and above</label>
            </div>

            <button type="button" class="apply-filters" onclick="applyFilters()">Apply Filters</button>
        </div>
    </div>

    <!-- Product Sections -->
    <div class="product-sections">
        <h3>All Products</h3>
        <div class="products" id="productsContainer">
        </div>
    </div>
</div>

<script>
    function applyFilters() {
        const typeCheckboxes = document.querySelectorAll('input[name="type[]"]:checked');
        const priceCheckboxes = document.querySelectorAll('input[name="price[]"]:checked');
        
        const types = Array.from(typeCheckboxes).map(cb => cb.value);
        const prices = Array.from(priceCheckboxes).map(cb => cb.value);
        
        let url = 'list.php?action=filter';
        types.forEach(t => url += '&type[]=' + encodeURIComponent(t));
        prices.forEach(p => url += '&price[]=' + encodeURIComponent(p));
        
        const xhr = new XMLHttpRequest();
        xhr.onreadystatechange = function() {
            if (this.readyState === 4 && this.status === 200) {
                document.getElementById('productsContainer').innerHTML = this.responseText;
                initProductHandlers();
            }
        };
        xhr.open('GET', url, true);
        xhr.send();
    }
    
    function initProductHandlers() {
        $('form.add-to-cart-form').each(function() {
            const $form = $(this);
            const $qtyInput = $form.find('select[name="unit"]');
            const $minusBtn = $form.find('.qty-minus');
            const $plusBtn = $form.find('.qty-plus');
            const $submitBtn = $form.find('.add-to-cart-btn');

            $minusBtn.on('click', e => {
                e.preventDefault();
                const current = parseInt($qtyInput.val());
                if (current > 0) {
                    $qtyInput.val(current - 1).change();
                }
            });

            $plusBtn.on('click', e => {
                e.preventDefault();
                const current = parseInt($qtyInput.val());
                if (current < 10) {
                    $qtyInput.val(current + 1).change();
                }
            });

            $qtyInput.on('change', e => {
                const qty = parseInt($(e.target).val());
                if (qty === 0) {
                    $submitBtn.text('🗑️ REMOVE');
                    $submitBtn.addClass('remove');
                } else {
                    $submitBtn.text('🛒 ADD');
                    $submitBtn.removeClass('remove');
                }
            });

            $form.on('submit', function(e) {
                const qty = parseInt($qtyInput.val());
                if (qty === 0) {
                    if (!confirm('Remove this item from cart?')) {
                        e.preventDefault();
                    }
                }
            });
        });

        $('form.status-form select').on('change', function () {
            if (confirm('Change status?')) {
                this.form.submit();
            } else {
                this.selectedIndex = [...this.options].findIndex(opt => opt.defaultSelected);
            }
        });
    }
    
    $(() => {
        // Load initial products
        applyFilters();
        
        // Add listener to filter checkboxes for auto-filtering
        document.querySelectorAll('.filter-checkbox').forEach(checkbox => {
            checkbox.addEventListener('change', applyFilters);
        });
    });
</script>
<?php include '../foot.php'; ?>
