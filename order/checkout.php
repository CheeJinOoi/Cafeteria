<?php
include '../base.php';

auth('student');

$_title = 'Order | Checkout';

$cart = get_cart();

if (empty($cart) || !is_array($cart)) {
    temp('info', 'Your cart is empty.');
    redirect('/order/cart.php');
    exit;
}

$errors = [];
$payment_method = '';
$delivery_method = '';
$delivery_time = '';

if (is_post()) {
    $payment_method = req('payment_method');
    $delivery_method = req('delivery_method');
    $delivery_time = req('delivery_time');

    if (!$payment_method) {
        $errors['payment_method'] = 'Payment method is required';
    }
    if (!$delivery_method) {
        $errors['delivery_method'] = 'Delivery method is required';
    }
    if (!$delivery_time) {
        $errors['delivery_time'] = 'Delivery time is required';
    } else {
        list($hour, $minute) = explode(':', $delivery_time);
        $hour = (int)$hour;
        $minute = (int)$minute;
        if ($hour < 9 || $hour > 17 || ($hour == 17 && $minute > 0)) {
            $errors['delivery_time'] = 'Delivery time must be between 9:00 AM and 5:00 PM';
        }
    }

    // Map delivery_method to fulfillment_id
    $fulfillment_map = [
        'main_foyer' => 5, // delivery
        'block_m'    => 8, // delivery
        'cafeteria'  => 7, // pickup
    ];
    $fulfillment_id = $fulfillment_map[$delivery_method] ?? null;

    if (!$fulfillment_id) {
        $errors['delivery_method'] = 'Invalid delivery/pickup selection';
    }

    if (empty($errors)) {
        try {
            global $_user;
            if (!$_user || !isset($_user->user_id)) {
                throw new Exception("User not logged in.");
            }
            $user_id = $_user->user_id;

            $_db->beginTransaction();

            // Insert order with fulfillment_id
            $stmtOrder = $_db->prepare("INSERT INTO \"order\" 
                (timestamp, total_quantity, total_price, payment_method, user_id, status, delivery_time, fulfillment_id) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmtItemInsert = $_db->prepare("INSERT INTO \"product_order\" 
                (order_id, product_id, quantity, subtotal_price) VALUES (?, ?, ?, ?)");
            
            $stmtFetchItem = $_db->prepare("SELECT price FROM \"product\" WHERE product_id = ?");

            // Create order with default totals 0
            $stmtOrder->execute([date('Y-m-d H:i:s'), 0, 0.00, $payment_method, $user_id, 'Pending', $delivery_time, $fulfillment_id]);
            $order_id = $_db->lastInsertId();

            $total_items = 0;
            $total_amount = 0.00;

            foreach ($cart as $item_id => $quantity) {
                $stmtFetchItem->execute([$item_id]);
                $item = $stmtFetchItem->fetch(PDO::FETCH_ASSOC);

                if (!$item) {
                    throw new Exception("Item not found: ID $item_id");
                }

                $item_price = (float)$item['price'];
                $subtotal = $item_price * (int)$quantity;

                $stmtItemInsert->execute([$order_id, $item_id, $quantity, $subtotal]);

                $total_items += (int)$quantity;
                $total_amount += $subtotal;
            }

            // Update order totals
            $stmtUpdateOrder = $_db->prepare("UPDATE \"order\" SET total_quantity = ?, total_price = ? WHERE order_id = ?");
            $stmtUpdateOrder->execute([$total_items, $total_amount, $order_id]);

            $_db->commit();
            set_cart([]); // clear cart

            temp('info', "Order placed successfully! Order ID: $order_id");
            redirect("/order/orderhistory.php");
            exit;

        } catch (Exception $e) {
            if ($_db->inTransaction()) {
                $_db->rollBack();
            }
            $errors['submit'] = 'Failed to place order: ' . $e->getMessage();
        }
    }
}

include '../head.php';
?>

<style>
    .checkout-container {
        max-width: 900px;
        margin: 40px auto;
        padding: 40px;
    }

    .checkout-form {
        background: linear-gradient(135deg, rgba(26, 31, 46, 0.8), rgba(20, 25, 40, 0.8));
        padding: 40px;
        border-radius: 12px;
        border: 1px solid rgba(212, 175, 55, 0.15);
    }

    .form-section {
        margin-bottom: 30px;
    }

    .form-section h3 {
        color: var(--primary);
        margin-bottom: 20px;
        font-size: 18px;
        border-bottom: 2px solid rgba(212, 175, 55, 0.3);
        padding-bottom: 10px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        color: var(--text-primary);
        font-weight: 600;
    }

    .form-group input,
    .form-group select,
    .form-group textarea {
        width: 100%;
        padding: 12px;
        border: 1px solid rgba(212, 175, 55, 0.3);
        border-radius: 6px;
        background: rgba(15, 20, 25, 0.6);
        color: white;
        font-size: 14px;
    }

    .form-group textarea {
        resize: vertical;
        min-height: 100px;
    }

    .form-group input:focus,
    .form-group select:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
    }

    .form-group input[type="time"] {
        font-size: 16px;
        padding: 14px;
        background: linear-gradient(135deg, rgba(15, 20, 25, 0.7), rgba(20, 25, 40, 0.7));
        border: 2px solid rgba(212, 175, 55, 0.3);
        transition: all 0.3s ease;
    }

    .form-group input[type="time"]:focus {
        border-color: var(--primary);
        background: linear-gradient(135deg, rgba(15, 20, 25, 0.9), rgba(20, 25, 40, 0.9));
        box-shadow: 0 0 0 4px rgba(212, 175, 55, 0.15), 0 4px 12px rgba(212, 175, 55, 0.2);
    }

    .error {
        color: #ef4444;
        font-size: 13px;
        margin-top: 5px;
        display: flex;
        align-items: center;
        gap: 6px;
        animation: slideDown 0.3s ease-out;
    }

    .error::before {
        content: '⚠';
        font-size: 16px;
    }

    .time-info {
        font-size: 12px;
        color: var(--text-secondary);
        margin-top: 8px;
        padding: 10px;
        background: rgba(212, 175, 55, 0.08);
        border-left: 3px solid rgba(212, 175, 55, 0.4);
        border-radius: 4px;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .order-summary {
        background: rgba(212, 175, 55, 0.05);
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 30px;
        border: 1px solid rgba(212, 175, 55, 0.2);
    }

    .order-summary h4 {
        color: var(--primary);
        margin-bottom: 15px;
    }

    .summary-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 10px;
        color: var(--text-secondary);
    }

    .summary-row.total {
        border-top: 1px solid rgba(212, 175, 55, 0.2);
        padding-top: 10px;
        font-weight: 600;
        color: var(--primary);
    }

    .button-group {
        display: flex;
        gap: 15px;
        margin-top: 30px;
    }

    .button-group button,
    .button-group a {
        flex: 1;
        padding: 14px;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        text-align: center;
        transition: all 0.3s ease;
    }

    .button-group button {
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: var(--bg-dark);
    }

    .button-group button:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 24px rgba(212, 175, 55, 0.3);
    }

    .button-group a {
        background: rgba(212, 175, 55, 0.1);
        color: var(--primary);
        border: 1px solid rgba(212, 175, 55, 0.3);
    }

    .button-group a:hover {
        background: rgba(212, 175, 55, 0.15);
    }

    .form-error {
        background: rgba(239, 68, 68, 0.1);
        border: 1px solid #ef4444;
        color: #fca5a5;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
    }
</style>

<div class="checkout-container">
    <h1>Checkout</h1>

    <?php if ($errors && isset($errors['submit'])): ?>
        <div class="form-error">
            <strong>Error:</strong> <?= htmlspecialchars($errors['submit']) ?>
        </div>
    <?php endif; ?>

    <div class="checkout-form">
        <div class="order-summary">
            <h4>📦 Order Summary</h4>
            <?php
                $total = 0;
                $count = 0;
                $stm = $_db->prepare('SELECT product_id, product_name, price FROM Product WHERE product_id = ?');
                foreach ($cart as $id => $unit) {
                    if ((int)$unit === 0) continue;
                    $stm->execute([$id]);
                    $p = $stm->fetch();
                    if (!$p) continue;
                    $subtotal = $p->price * $unit;
                    $total += $subtotal;
                    $count += $unit;
                    echo "<div class='summary-row'>";
                    echo "<span>" . htmlspecialchars($p->product_name) . " x" . $unit . "</span>";
                    echo "<span>RM " . sprintf('%.2f', $subtotal) . "</span>";
                    echo "</div>";
                }
            ?>
            <div class="summary-row total">
                <span>Total Amount:</span>
                <span>RM <?= sprintf('%.2f', $total) ?></span>
            </div>
        </div>

        <form method="post" onsubmit="return validateDeliveryTime()">
            <div class="form-section">
                <h3>💳 Payment Method</h3>
                <div class="form-group">
                    <label for="payment_method">Select Payment Method *</label>
                    <select name="payment_method" id="payment_method" onchange="updatePaymentDisplay();clearError('payment_method')" required>
                        <option value="">-- Choose Payment Method --</option>
                        <option value="tng" <?= $payment_method === 'tng' ? 'selected' : '' ?>>TNG</option>
                        <option value="cash" <?= $payment_method === 'cash' ? 'selected' : '' ?>>Cash</option>
                    </select>
                    <div id="payment_method_error" class="error" style="<?php echo ($errors['payment_method'] ?? false) ? '' : 'display:none;'; ?>">
                        <?= $errors['payment_method'] ?? '' ?>
                    </div>
                </div>
                <div id="payment_display" style="margin-top: 15px;"></div>
            </div>

            <div class="form-section">
                <h3>🚚 Pickup Location</h3>
                <div class="form-group">
                    <label for="delivery_method">Select Pickup Location *</label>
                    <select name="delivery_method" id="delivery_method" onchange="clearError('delivery_method')" required>
                        <option value="">-- Choose Pickup Location --</option>
                        <option value="cafeteria" <?= $delivery_method === 'cafeteria' ? 'selected' : '' ?>>Pickup at Cafeteria</option>
                        <option value="main_foyer" <?= $delivery_method === 'main_foyer' ? 'selected' : '' ?>>Main Foyer</option>
                        <option value="block_m" <?= $delivery_method === 'block_m' ? 'selected' : '' ?>>Block M</option>
                    </select>
                    <div id="delivery_method_error" class="error" style="<?php echo ($errors['delivery_method'] ?? false) ? '' : 'display:none;'; ?>">
                        <?= $errors['delivery_method'] ?? '' ?>
                    </div>
                </div>
            </div>

            <div class="form-section">
                <h3>⏰ Delivery Time</h3>
                <div class="form-group">
                    <label for="delivery_time">Select Delivery Time *</label>
                    <input type="time" name="delivery_time" id="delivery_time" min="09:00" max="17:00" value="<?= htmlspecialchars($delivery_time) ?>" onchange="clearError('delivery_time')" oninput="validateTimeInput()" required>
                    <div class="time-info">🕐 Available: 9:00 AM - 5:00 PM</div>
                    <div id="delivery_time_error" class="error" style="<?php echo ($errors['delivery_time'] ?? false) ? '' : 'display:none;'; ?>">
                        <?= $errors['delivery_time'] ?? '' ?>
                    </div>
                </div>
            </div>

            <div class="button-group">
                <button type="submit">✓ Place Order</button>
                <a href="/order/cart.php">← Back to Cart</a>
            </div>
        </form>

        <script>
        function updatePaymentDisplay() {
            const paymentMethod = document.getElementById('payment_method').value;
            const displayDiv = document.getElementById('payment_display');
            
            if (paymentMethod === 'tng') {
                displayDiv.innerHTML = '<img src="/photo/tng.jpg" alt="TNG Payment" style="max-width: 100%; height: auto; border-radius: 8px; margin-top: 10px;">';
            } else if (paymentMethod === 'cash') {
                displayDiv.innerHTML = '<div style="background: rgba(212, 175, 55, 0.1); border: 2px solid #d4af37; padding: 20px; border-radius: 8px; text-align: center; margin-top: 10px;"><p style="color: var(--primary); font-size: 18px; font-weight: 600; margin: 0;">Please pay at counter</p></div>';
            } else {
                displayDiv.innerHTML = '';
            }
        }
        
        function clearError(fieldName) {
            const errorDiv = document.getElementById(fieldName + '_error');
            if (errorDiv) {
                errorDiv.style.display = 'none';
            }
        }

        function validateTimeInput() {
            const timeInput = document.getElementById('delivery_time');
            const errorDiv = document.getElementById('delivery_time_error');
            
            if (!timeInput.value) {
                errorDiv.style.display = 'none';
                return true;
            }

            const [hour, minute] = timeInput.value.split(':').map(Number);
            
            if (hour < 9 || hour > 17 || (hour === 17 && minute > 0)) {
                errorDiv.textContent = 'Delivery time must be between 9:00 AM and 5:00 PM';
                errorDiv.style.display = 'flex';
                return false;
            }
            
            errorDiv.style.display = 'none';
            return true;
        }

        function validateDeliveryTime() {
            return validateTimeInput();
        }
        
        window.addEventListener('load', function() {
            updatePaymentDisplay();
            const timeInput = document.getElementById('delivery_time');
            if (timeInput) {
                timeInput.addEventListener('input', validateTimeInput);
                timeInput.addEventListener('change', validateTimeInput);
                timeInput.addEventListener('blur', validateTimeInput);
            }
        });
        </script>
    </div>
</div>
