<?php
/**
 * ============================================================================
 * SHOPPING CART PAGE
 * ============================================================================
 * Manages user shopping cart - view, modify quantities, and checkout
 * - Team Member: 2 (UPDATE - Modifying Cart Items)
 * 
 * Features:
 * - Display cart contents with item details
 * - Modify product quantities
 * - Clear entire cart
 * - Calculate totals and points
 * - Proceed to checkout
 * ============================================================================
 */

include '../base.php';

// Process cart operations (update quantities or clear cart)
if (is_post()) {
    $btn = req('btn');
    if ($btn == 'clear') {
        set_cart(); // Clear entire cart
        redirect('?');
    }

    $id   = req('product_id');
    $unit = (int) req('quantity');

    update_cart($id, $unit);
    redirect();
}

// ============================================================================

$_title = 'Order | Shopping Cart';
include '../head.php';
?>

<style>
    .cart-container {
        max-width: 1000px;
        margin: 30px auto;
        padding: 30px;
    }

    .cart-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        padding-bottom: 20px;
        border-bottom: 2px solid rgba(212, 175, 55, 0.15);
    }

    .cart-header h2 {
        margin: 0;
        color: var(--primary);
        font-size: 28px;
    }

    .cart-summary {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
        margin-top: 25px;
    }

    .summary-card {
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.08), rgba(212, 175, 55, 0.03));
        padding: 20px;
        border-radius: 10px;
        border: 1px solid rgba(212, 175, 55, 0.2);
        text-align: center;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
    }

    .summary-card:hover {
        border-color: rgba(212, 175, 55, 0.4);
        box-shadow: 0 6px 16px rgba(212, 175, 55, 0.15);
    }

    .summary-card h3 {
        color: var(--text-secondary);
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 10px;
        font-weight: 600;
    }

    .summary-card .value {
        color: var(--primary);
        font-size: 24px;
        font-weight: 800;
    }

    .cart-actions {
        display: flex;
        gap: 15px;
        margin-top: 30px;
        justify-content: center;
    }

    .cart-actions button,
    .cart-actions form button {
        padding: 14px 32px;
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: var(--bg-dark);
        font-size: 15px;
        font-weight: 700;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 8px 24px rgba(212, 175, 55, 0.2);
    }

    .cart-actions button:hover,
    .cart-actions form button:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 36px rgba(212, 175, 55, 0.4);
    }

    .cart-actions [data-post] {
        background: linear-gradient(135deg, #ef4444, #ff6b6b);
        box-shadow: 0 8px 24px rgba(239, 68, 68, 0.2);
    }

    .cart-actions [data-post]:hover {
        box-shadow: 0 12px 36px rgba(239, 68, 68, 0.4);
    }

    .table {
        margin: 0 auto !important;
        width: 100%;
        border-collapse: collapse;
    }

    .table th {
        background: rgba(212, 175, 55, 0.1);
        border-bottom: 2px solid rgba(212, 175, 55, 0.3);
        padding: 14px 10px;
        text-align: left;
        color: var(--primary);
        font-weight: 700;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .table td {
        padding: 12px 10px;
        border-bottom: 1px solid rgba(212, 175, 55, 0.1);
        font-size: 13px;
    }

    .table td.right,
    .table th.right {
        text-align: right;
    }

    .table tr:hover {
        background: rgba(212, 175, 55, 0.05);
    }

    .popup {
        width: 60px;
        height: 60px;
        border-radius: 6px;
        transition: all 0.3s ease;
        cursor: pointer;
        border: 1px solid rgba(212, 175, 55, 0.2);
    }

    .popup:hover {
        transform: scale(1.08);
        box-shadow: 0 6px 14px rgba(212, 175, 55, 0.25);
        border-color: var(--primary);
    }

    .table form {
        margin: 0;
        padding: 0;
        background: none;
        border: none;
        box-shadow: none;
        max-width: 100%;
    }

    .table select {
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.1), rgba(212, 175, 55, 0.05));
        color: var(--text-primary);
        border: 1px solid rgba(212, 175, 55, 0.3);
        border-radius: 5px;
        padding: 6px 8px;
        font-weight: 600;
        font-size: 12px;
        cursor: pointer;
        transition: all 0.3s ease;
        min-width: 60px;
    }

    .table select:hover {
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.15), rgba(212, 175, 55, 0.1));
        border-color: var(--primary);
    }

    .table select:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        color: var(--text-secondary);
    }

    .empty-state h3 {
        color: var(--primary);
        margin-bottom: 15px;
        font-size: 20px;
    }

    .table {
        font-size: 12px;
    }

    .table th {
        padding: 10px 8px;
    }

    .table td {
        padding: 10px 8px;
    }

    @media (max-width: 768px) {
        .cart-container {
            padding: 20px;
            max-width: 100%;
        }

        .cart-header {
            flex-direction: column;
            text-align: center;
            gap: 15px;
        }

        .cart-summary {
            grid-template-columns: 1fr;
        }

        .cart-actions {
            flex-direction: column;
        }

        .cart-actions button {
            width: 100%;
        }

        .table {
            font-size: 11px;
        }

        .table select {
            min-width: 50px;
            padding: 4px 6px;
        }

        .popup {
            width: 45px;
            height: 45px;
        }
    }
</style>

<div class="cart-container">
    <div class="cart-header">
        <h2>🛒 Shopping Cart</h2>
    </div>

    <table class="table">
    <tr>
        <th>Id</th>
        <th>Name</th>
        <th>Price (RM)</th>
        <th>Unit</th>
        <th>Subtotal (RM)</th>
        <th>Photo</th>
    </tr>

    <?php
        $count = 0;
        $total = 0;

        $stm = $_db->prepare('SELECT * FROM "product" WHERE product_id = ?');
        $cart = get_cart();

        foreach ($cart as $id => $unit):
            if ((int)$unit === 0) continue;
            $stm->execute([$id]);
            $p = $stm->fetch();

            if (!$p) continue;

            $subtotal = $p->price * $unit;
            $count += $unit;
            $total += $subtotal;
    ?>
        <tr>
            <td><?= $p->product_id ?></td>
            <td><?= $p->product_name ?></td>
            <td class="right"><?= $p->price ?></td>
            <td>
                <form method="post">
                    <?= html_hidden('product_id', $p->product_id) ?>
                    <?= html_select('quantity', $_units, $unit ?? 0) ?>
                </form>
            </td>
            <td class="right"><?= sprintf('%.2f', $subtotal) ?></td>
            <td class="right">
                <img src="/image/<?= $p->photo ?>" class="popup">
            </td>
        </tr>
    <?php endforeach ?>

    <tr>
        <th colspan="3"></th>
        <th class="right"><?= $count ?></th>
        <th class="right"><?= sprintf('%.2f', $total) ?></th>
    </tr>
</table>

<?php if ($cart): ?>
    <div class="cart-summary">
        <div class="summary-card">
            <h3>Total Items</h3>
            <div class="value"><?= $count ?></div>
        </div>
        <div class="summary-card">
            <h3>Total Amount</h3>
            <div class="value">RM <?= sprintf('%.2f', $total) ?></div>
        </div>
    </div>

    <div class="cart-actions">
        <form method="post" action="/order/checkout.php" style="margin: 0;">
            <button type="submit">Proceed to Checkout</button>
        </form>
        <button data-post="?btn=clear" data-confirm="Are you sure you want to clear the cart?">Clear Cart</button>
    </div>
<?php else: ?>
    <div class="empty-state">
        <h3>Your Cart is Empty</h3>
        <p>Continue shopping to add items to your cart.</p>
        <br>
        <a href="/product/list.php" style="color: var(--primary); font-weight: 700;">Back to Shopping</a>
    </div>
<?php endif; ?>

</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(() => {
    // Auto focus and error handling
    $('form :input:not(button):first').focus();
    $('.err:first').prev().focus();
    $('.err:first').prev().find(':input:first').focus();

    // Auto-submit cart quantity forms
    $('.table select[name="quantity"]').on('change', function() {
        $(this).closest('form').submit();
    });

    // Confirm for data-confirm buttons
    $('[data-confirm]').on('click', e => {
        const text = e.target.dataset.confirm || 'Are you sure?';
        if (!confirm(text)) {
            e.preventDefault();
            e.stopImmediatePropagation();
        }
    });

    // GET handler
    $('[data-get]').on('click', e => {
        e.preventDefault();
        const url = e.target.dataset.get;
        location = url || location;
    });

    // POST handler
    $('[data-post]').on('click', e => {
        e.preventDefault();
        const url = e.target.dataset.post;
        const f = $('<form>').appendTo(document.body)[0];
        f.method = 'POST';
        f.action = url || location;
        f.submit();
    });

    // Reset to current page
    $('[type=reset]').on('click', e => {
        e.preventDefault();
        location = location;
    });

    // Auto-uppercase
    $('[data-upper]').on('input', e => {
        const a = e.target.selectionStart;
        const b = e.target.selectionEnd;
        e.target.value = e.target.value.toUpperCase();
        e.target.setSelectionRange(a, b);
    });

    // Image preview on upload
    $('label.upload input[type=file]').on('change', e => {
        const f = e.target.files[0];
        const img = $(e.target).siblings('img')[0];
        if (!img) return;

        img.dataset.src ??= img.src;

        if (f?.type.startsWith('image/')) {
            img.src = URL.createObjectURL(f);
        } else {
            img.src = img.dataset.src;
            e.target.value = '';
        }
    });

    // ✅ Quantity change with 0-check confirmation
    $('select[name="item_amount"]').on('change', function () {
        const selectedVal = parseInt(this.value, 10);
        const oldVal = this.defaultValue; // fallback to original selection

        if (selectedVal === 0) {
            if (!confirm('Are you sure you want to remove this item from the cart?')) {
                this.value = oldVal; // revert to previous value
                return;
            }
        }

        this.form.submit();
    });
});
</script>
