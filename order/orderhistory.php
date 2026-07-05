<?php
/**
 * ============================================================================
 * ORDER HISTORY & MANAGEMENT PAGE
 * ============================================================================
 * Displays order history for members and management tools for admins
 * 
 * Features for Members:
 * - View their own orders and order details
 * - Cancel pending orders
 * 
 * Features for Admins:
 * - View all orders system-wide
 * - Mark orders as completed
 * - Award reward points to users on order completion
 * - Track order fulfillment status
 * ============================================================================
 */

include '../base.php';

// ============================================================================
// Authorization: Only students, staff and admins can access
// ============================================================================

auth();

// ============================================================================
// Handle order status changes (Complete or Cancel)
// ============================================================================

if (is_post()) {
    $order_id = req('order_id');
    $btn = req('btn');

    // Admin or Staff marks payment as completed
    if ($btn == 'toggle_payment' && ($_user->role == 'admin' || $_user->role == 'staff')) {
        $stm = $_db->prepare('SELECT payment_completed FROM `order` WHERE order_id = ?');
        $stm->execute([$order_id]);
        $order = $stm->fetch();

        if ($order) {
            $new_status = $order->payment_completed ? 0 : 1;
            $stm = $_db->prepare('UPDATE `order` SET payment_completed = ? WHERE order_id = ?');
            $stm->execute([$new_status, $order_id]);
        }

        redirect();
    }

    // Admin or Staff completes order
    if ($btn == 'complete' && ($_user->role == 'admin' || $_user->role == 'staff')) {
        $stm = $_db->prepare('SELECT user_id FROM `order` WHERE order_id = ?');
        $stm->execute([$order_id]);
        $order = $stm->fetch();

        if ($order) {
            $stm = $_db->prepare('UPDATE `order` SET status = "Completed", action_by = ?, action_at = NOW() WHERE order_id = ?');
            $stm->execute([$_user->user_id, $order_id]);
        }

        redirect();
    }

    // Student, Staff or Admin cancels pending order
    if ($btn == 'cancel') {
        $stm = $_db->prepare('SELECT user_id, status FROM `order` WHERE order_id = ?');
        $stm->execute([$order_id]);
        $order = $stm->fetch(PDO::FETCH_OBJ); // <- important

        if ($order) {
            $status = strtolower(trim($order->status ?? 'pending'));
            $role = strtolower(trim($_user->role));

            if ($status === 'pending') {
                if ($role === 'admin' || $role === 'staff' || $_user->user_id == $order->user_id) {
                    $stm = $_db->prepare('UPDATE `order` SET status = "Cancelled", action_by = ?, action_at = NOW() WHERE order_id = ?');
                    $stm->execute([$_user->user_id, $order_id]);
                    redirect();
                }
            }
        }

    }

}



// Handle notification send
if ($_user->role == 'staff' || $_user->role == 'admin') {
    if (is_post() && req('btn') == 'send_notification') {
        $order_id = req('order_id');
        $stm = $_db->prepare('SELECT user_id, total_quantity, total_price FROM `order` WHERE order_id = ?');
        $stm->execute([$order_id]);
        $order = $stm->fetch();

        if ($order) {
            $user_id = $order->user_id;
            $message = "Your order is prepared and ready for pickup! Order ID: {$order_id}";
            
            $stm = $_db->prepare('INSERT INTO notifications (user_id, message, timestamp, is_read) VALUES (?, ?, NOW(), 0)');
            $stm->execute([$user_id, $message]);
        }
        redirect();
    }
}

// ============================================================================
// Handle AJAX filter requests
// ============================================================================

if (isset($_GET['action']) && $_GET['action'] === 'filter') {
    $filter_year = req('filter_year', '');
    $date_from = req('date_from', '');
    $date_to = req('date_to', '');
    
    // Validate year
    if ($filter_year && (!preg_match('/^\d{4}$/', $filter_year) || strlen($filter_year) !== 4)) {
        http_response_code(400);
        exit;
    }
    
    // Validate dates
    if ($date_from && !strtotime($date_from)) {
        http_response_code(400);
        exit;
    }
    if ($date_to && !strtotime($date_to)) {
        http_response_code(400);
        exit;
    }
    if ($date_from && $date_to && strtotime($date_from) > strtotime($date_to)) {
        http_response_code(400);
        exit;
    }
    
    if ($_user->role == 'staff' || $_user->role == 'admin') {
        $query = '
            SELECT o.*, u.name AS action_by_name
            FROM `order` o
            LEFT JOIN `User` u ON o.action_by = u.user_id
            WHERE 1=1
        ';
        $params = [];
        
        if ($filter_year) {
            $query .= ' AND YEAR(o.timestamp) = ?';
            $params[] = $filter_year;
        }
        
        if ($date_from && $date_to) {
            $query .= ' AND DATE(o.timestamp) BETWEEN ? AND ?';
            $params[] = $date_from;
            $params[] = $date_to;
        }
        
        $query .= ' ORDER BY o.timestamp DESC';
        $stm = $_db->prepare($query);
        $stm->execute($params);
        $arr = $stm->fetchAll();
        
        include 'order_table.php';
    }
    exit;
}

// ============================================================================
// Fetch orders based on user role
// ============================================================================

$filter_year = req('filter_year', '');
$date_from = req('date_from', '');
$date_to = req('date_to', '');
$arr = [];

if ($_user->role == 'student') {
    // Students see only their own orders
    $query = 'SELECT * FROM `order` WHERE user_id = ?';
    $params = [$_user->user_id];
    
    if ($filter_year) {
        $query .= ' AND YEAR(timestamp) = ?';
        $params[] = $filter_year;
    }
    
    if ($date_from && $date_to) {
        $query .= ' AND DATE(timestamp) BETWEEN ? AND ?';
        $params[] = $date_from;
        $params[] = $date_to;
    }
    
    $query .= ' ORDER BY timestamp DESC';
    $stm = $_db->prepare($query);
    $stm->execute($params);
    $arr = $stm->fetchAll();
} elseif ($_user->role == 'staff' || $_user->role == 'admin') {
    // Staff and Admins see all orders with staff name who processed it
    $query = '
        SELECT o.*, u.name AS action_by_name
        FROM `order` o
        LEFT JOIN `User` u ON o.action_by = u.user_id
        WHERE 1=1
    ';
    $params = [];
    
    if ($filter_year) {
        $query .= ' AND YEAR(o.timestamp) = ?';
        $params[] = $filter_year;
    }
    
    if ($date_from && $date_to) {
        $query .= ' AND DATE(o.timestamp) BETWEEN ? AND ?';
        $params[] = $date_from;
        $params[] = $date_to;
    }
    
    $query .= ' ORDER BY o.timestamp DESC';
    $stm = $_db->prepare($query);
    $stm->execute($params);
    $arr = $stm->fetchAll();
}

// ============================================================================

$_title = 'Order | History';
include '../head.php';
?>



<style>
    .popup {
        display: grid;
        grid: auto / repeat(auto-fit, minmax(50px, 1fr));
        gap: 8px;
        border: none;
        position: relative;
        background: transparent;
        padding: 0;
        border-radius: 4px;
    }

    .popup img {
        width: 50px;
        height: 50px;
        outline: 1px solid rgba(212, 175, 55, 0.3);
        border-radius: 4px;
        transition: all 0.2s ease;
        object-fit: cover;
    }

    .popup img:hover {
        filter: brightness(1.2);
        outline: 1px solid var(--primary);
        transform: scale(1.05);
    }

    .status-completed { background: #10b981; color: #0b2e22; font-weight: 700; padding: 6px 10px; border-radius: 6px; display: inline-block; }
    .status-cancelled { background: #ef4444; color: #3a0a0a; font-weight: 700; padding: 6px 10px; border-radius: 6px; display: inline-block; }
    .status-pending { background: #f59e0b; color: #3a2a04; font-weight: 700; padding: 6px 10px; border-radius: 6px; display: inline-block; }

    .status-container {
        position: relative;
        display: inline-block;
    }

    .notification-ring {
        position: absolute;
        top: -6px;
        right: -6px;
        width: 8px;
        height: 8px;
        background-color: #ff4444;
        border: 1px solid white;
        border-radius: 50%;
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0%, 100% { transform: scale(1); opacity: 1; }
        50% { transform: scale(1.2); opacity: 0.7; }
    }

    .payment-badge {
        display: inline-flex;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
        align-items: center;
        justify-content: center;
    }

    .payment-completed {
        background-color: #4caf50;
        color: white;
    }

    .payment-pending {
        background-color: #ff9800;
        color: white;
    }

    .notify-btn {
        background: none;
        border: none;
        color: var(--primary);
        font-size: 18px;
        cursor: pointer;
        padding: 1px 2px;
        border-radius: 1px;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .notify-btn:hover {
        background: rgba(212, 175, 55, 0.1);
        color: var(--accent);
        transform: scale(1.1);
    }

    .small-form {
        display: inline;
    }

    .action-btn {
        padding: 8px 16px;
        border: none;
        border-radius: 6px;
        font-weight: 600;
        font-size: 12px;
        cursor: pointer;
        transition: all 0.3s ease;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        height: 36px;
        min-width: 110px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .btn-cancel {
        background: linear-gradient(135deg, #ef4444, #dc2626);
        color: white;
        border: 1px solid #ef4444;
    }

    .btn-cancel:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
    }

    .btn-complete {
        background: linear-gradient(135deg, #10b981, #059669);
        color: white;
        border: 1px solid #10b981;
    }

    .btn-complete:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
    }

    .filter-controls {
        background: linear-gradient(135deg, rgba(26, 31, 46, 0.5), rgba(15, 20, 25, 0.5));
        padding: 20px;
        border-radius: 12px;
        margin-bottom: 30px;
        border: 1px solid rgba(212, 175, 55, 0.15);
        display: flex;
        gap: 20px;
        flex-wrap: wrap;
        align-items: flex-end;
    }

    .filter-form {
        display: flex;
        gap: 15px;
        flex-wrap: wrap;
        align-items: flex-end;
        flex: 1;
        min-width: 300px;
    }

    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .filter-group label {
        font-size: 12px;
        font-weight: 600;
        color: var(--primary);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .filter-group input[type="date"],
    .filter-group input[type="text"] {
        padding: 10px 12px;
        background: rgba(15, 20, 25, 0.8);
        border: 1px solid rgba(212, 175, 55, 0.3);
        border-radius: 6px;
        color: var(--text-primary);
        font-size: 13px;
        transition: all 0.3s ease;
        min-width: 140px;
    }

    .filter-group input[type="date"]:focus,
    .filter-group input[type="text"]:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
    }

    .btn-filter, .btn-reset {
        padding: 10px 20px;
        border: none;
        border-radius: 6px;
        font-weight: 600;
        font-size: 13px;
        cursor: pointer;
        transition: all 0.3s ease;
        white-space: nowrap;
        height: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 100px;
    }

    .btn-filter {
        background: linear-gradient(135deg, var(--primary), rgba(212, 175, 55, 0.8));
        color: var(--bg-dark);
        border: 1px solid var(--primary);
    }

    .btn-filter:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(212, 175, 55, 0.3);
        border-color: var(--primary);
    }

    .btn-reset {
        background: rgba(212, 175, 55, 0.1);
        color: var(--primary);
        border: 1px solid rgba(212, 175, 55, 0.2);
        text-decoration: none;
    }

    .btn-reset:hover {
        background: rgba(212, 175, 55, 0.15);
        border-color: var(--primary);
        transform: translateY(-2px);
    }

    .table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
        overflow-x: auto;
    }

    .table th {
        background: rgba(212, 175, 55, 0.1);
        border-bottom: 2px solid rgba(212, 175, 55, 0.3);
        padding: 12px 8px;
        text-align: left;
        color: var(--primary);
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        white-space: nowrap;
    }

    .table td {
        padding: 12px 8px;
        border-bottom: 1px solid rgba(212, 175, 55, 0.1);
        font-size: 12px;
        max-width: 150px;
        word-wrap: break-word;
    }

    .table td.right {
        text-align: right;
        white-space: nowrap;
    }
 
    .table tr:hover {
        background: rgba(212, 175, 55, 0.05);
    }

    .col-actions { text-align: right; }
    .actions-cell .small-form { width: auto; display: inline-block; }
    .actions-cell .action-btn { width: auto; height: 28px; min-width: 80px; padding: 4px 8px; font-size: 12px; }
    .actions-cell .notify-btn { width: auto; height: 28px; padding: 0 8px; border: 1px solid rgba(212,175,55,0.25); border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; }
    .actions-cell .payment-badge { width: auto; height: 28px; padding: 4px 8px; font-size: 12px; }

    .col-user { width: 60px; }
    .col-order { width: 70px; }
    .col-time { width: 140px; }
    .col-count { width: 60px; }
    .col-total { width: 90px; }
    .col-photos { width: 120px; }
    .col-status { width: 100px; }
    .col-place { width: 140px; }
    .col-deliverytime { width: 100px; }
    .table th, .table td { box-sizing: border-box; }

    @media (max-width: 1024px) {
        .table {
            font-size: 11px;
        }

        .table th, .table td {
            padding: 10px 6px;
        }

        .popup img {
            width: 40px;
            height: 40px;
        }
    }

    @media (max-width: 768px) {
        .table {
            font-size: 10px;
        }

        .table th, .table td {
            padding: 8px 4px;
        }

        .popup {
            grid: auto / repeat(auto-fit, minmax(35px, 1fr));
        }

        .popup img {
            width: 35px;
            height: 35px;
        }

        .payment-badge {
            padding: 4px 6px;
            font-size: 10px;
        }

        .filter-controls {
            flex-direction: column;
            align-items: stretch;
        }

        .filter-form {
            min-width: 100%;
        }

        .filter-group input[type="date"] {
            min-width: 100%;
        }

        .btn-filter, .btn-reset {
            width: 100%;
            min-width: unset;
        }

        .action-btn {
            min-width: 90px;
            font-size: 11px;
            padding: 6px 12px;
        }
        .actions-cell { min-width: 160px; grid-template-columns: 1fr; }
    }

    
</style>

<?php if ($_user->role == 'student'): ?>
    <h2 style="color: var(--primary); margin-bottom: 20px;">📋 Your Orders</h2>
<?php elseif ($_user->role == 'staff' || $_user->role == 'admin'): ?>
    <h2 style="color: var(--primary); margin-bottom: 20px;">📊 All Orders Management</h2>
    
    <div class="filter-controls">
        <form id="filterForm" class="filter-form" onsubmit="applyFilter(event)">
            <div class="filter-group">
                <label for="filter_year">Year:</label>
                <input type="text" id="filter_year" name="filter_year" placeholder="YYYY" maxlength="4" value="" pattern="\d{4}" title="Enter 4 digits only">
            </div>
            <div class="filter-group">
                <label for="date_from">From Date:</label>
                <input type="date" id="date_from" name="date_from" value="<?= htmlspecialchars($date_from) ?>">
            </div>
            <div class="filter-group">
                <label for="date_to">To Date:</label>
                <input type="date" id="date_to" name="date_to" value="<?= htmlspecialchars($date_to) ?>">
            </div>
            <div class="filter-group">
                <button type="submit" class="btn-filter">🔍 Filter</button>
                <a href="?" class="btn-reset">↺ Reset</a>
            </div>
        </form>
        <button type="button" class="btn-filter" onclick="downloadExcel()" style="background: linear-gradient(135deg, rgba(16, 185, 129, 0.3), rgba(16, 185, 129, 0.2)); color: #10b981; border: 1px solid rgba(16, 185, 129, 0.5);">📥 Download Excel</button>
        <div id="filterError" style="color: #ef4444; font-weight: 600; display: none;"></div>
        <div id="filterLoading" style="display: none; color: var(--primary);">Loading...</div>
    </div>
<?php endif ?>


<table class="table" id="ordersTable">
    <tr>
        <th class="col-user">User ID</th>
        <th class="col-order">Order ID</th>
        <th class="col-time">Datetime</th>
        <th class="col-count">Count</th>
        <th class="col-total">Total (RM)</th>
        <th class="col-photos">Photos</th>
        <th class="col-status">Status</th>
        <?php if ($_user->role == 'admin' || $_user->role == 'staff'): ?>
            <th class="col-place">Delivery Place</th>
            <th class="col-deliverytime">Delivery Time</th>
        <?php endif ?>
        <th class="col-actions">Actions</th>
    </tr>

    <?php foreach ($arr as $o): ?>
    <tr>
        <td class="col-user"><?= $o->user_id ?></td>
        <td class="col-order"><?= $o->order_id ?></td>
        <td class="col-time"><?= $o->timestamp ?></td>
        <td class="right col-count"><?= $o->total_quantity ?></td>
        <td class="right col-total"><?= number_format($o->total_price, 2) ?></td>
        <td class="col-photos">
            <div class="popup">
                <?php
                $stm = $_db->prepare('
                    SELECT p.photo 
                    FROM product_order AS po
                    JOIN Product AS p ON po.product_id = p.product_id
                    WHERE po.order_id = ?
                ');
                $stm->execute([$o->order_id]);
                $photos = $stm->fetchAll(PDO::FETCH_COLUMN);
                foreach ($photos as $photo) {
                    echo "<img src='/image/$photo'>";
                }
                ?>
            </div>
        </td>
        <td class="col-status">
            <div class="status-container">
                <?php
                $status = $o->status ?? 'Pending';
                $class = 'status-' . strtolower($status);
                echo "<span class='$class'>$status</span>";

                if ($status === 'Pending' && ($_user->role === 'admin' || $_user->role === 'staff')) {
                    echo "<div class='notification-ring'></div>";
                }

                if ($status !== 'Pending' && ($_user->role === 'admin' || $_user->role === 'staff') && $o->action_by) {
                    $byName = $o->action_by_name ?? $o->action_by;
                    $actionAt = $o->action_at ?? null;
                    $actionAtDisplay = $actionAt;
                    if ($actionAt) {
                        try {
                            $dt = new DateTime($actionAt, new DateTimeZone('UTC'));
                            $dt->setTimezone(new DateTimeZone('Asia/Kuala_Lumpur'));
                            $actionAtDisplay = $dt->format('Y-m-d H:i:s');
                        } catch (Exception $e) {
                            // fallback to raw value if parsing fails
                            $actionAtDisplay = $actionAt;
                        }
                    }

                    echo "<br><small>By: {$byName}<br>At: {$actionAtDisplay}</small>";
                }
                ?>
            </div>
        </td>
        <?php if ($_user->role == 'admin' || $_user->role == 'staff'): ?>
            <?php
            $place = '-';
            $ptime = $o->delivery_time ?? '-';

            if ($o->fulfillment_id) {
                $stm = $_db->prepare('
                    SELECT f.type, d.delivery_location, d.delivery_time_estimate, p.pickup_counter, p.estimated_time
                    FROM Fulfillment f
                    LEFT JOIN Delivery d ON f.fulfillment_id = d.fulfillment_id
                    LEFT JOIN Pickup p ON f.fulfillment_id = p.fulfillment_id
                    WHERE f.fulfillment_id = ?
                ');
                $stm->execute([$o->fulfillment_id]);
                $rows = $stm->fetchAll(PDO::FETCH_OBJ);

                if (!empty($rows)) {
                    foreach ($rows as $ff) {

                        // ✅ 1. Always prefer user's selected time
                        if (!empty($ff->delivery_time)) {
                            $ptime = $ff->delivery_time;
                        }

                        // 🚚 Delivery
                        if ($ff->type === 'delivery') {
                            if (!empty($ff->delivery_location)) {
                                $place = $ff->delivery_location;
                            }

                            // fallback only if no order delivery_time
                            if ($ptime === '-' && !empty($ff->delivery_time_estimate)) {
                                $ptime = $ff->delivery_time_estimate;
                            }
                        }

                        // 🏃 Pickup
                        if ($ff->type === 'pickup') {
                            if (!empty($ff->pickup_counter)) {
                                $place = $ff->pickup_counter;
                            }

                            if ($ptime === '-' && !empty($ff->estimated_time)) {
                                $ptime = $ff->estimated_time;
                            }
                        }
                    }
                }

            }


            ?>
            <td class="col-place"><?= htmlspecialchars($place) ?></td>
            <td class="col-deliverytime"><?= htmlspecialchars($ptime) ?></td>
            <td class="actions-cell">
                <form method="post" class="small-form">
                    <input type="hidden" name="btn" value="toggle_payment">
                    <input type="hidden" name="order_id" value="<?= $o->order_id ?>">
                    <?php
                    $payment_class = ($o->payment_completed ?? 0) ? 'payment-completed' : 'payment-pending';
                    $payment_text = ($o->payment_completed ?? 0) ? '✓ Paid' : '✗ Unpaid';
                    ?>
                    <button type="submit" class="payment-badge <?= $payment_class ?>"><?= $payment_text ?></button>
                </form>
                <form method="post" class="small-form" onsubmit="return confirm('Send notification to customer?')">
                    <input type="hidden" name="btn" value="send_notification">
                    <input type="hidden" name="order_id" value="<?= $o->order_id ?>">
                    <button type="submit" class="notify-btn" title="Send 'Prepared' notification">
                        <i class="fa-solid fa-bell"></i>
                    </button>
                </form>
                <?php if (($o->status ?? 'Pending') == 'Pending'): ?>
                    <?php if ($_user->role == 'admin' || $_user->role == 'staff' || $_user->user_id == $o->user_id): ?>
                        <form method="post" class="small-form" onsubmit="return confirm('Cancel this order?')">
                            <input type="hidden" name="btn" value="cancel">
                            <input type="hidden" name="order_id" value="<?= $o->order_id ?>">
                            <button type="submit" class="action-btn btn-cancel">Cancel</button>
                        </form>
                    <?php endif ?>
                    <?php if ($_user->role == 'admin' || $_user->role == 'staff'): ?>
                        <form method="post" class="small-form" onsubmit="return confirm('Mark this order as completed?')">
                            <input type="hidden" name="btn" value="complete">
                            <input type="hidden" name="order_id" value="<?= $o->order_id ?>">
                            <button type="submit" class="action-btn btn-complete">Complete</button>
                        </form>
                    <?php endif ?>
                <?php endif ?>
            </td>
        <?php else: ?>
            <td class="actions-cell">
                <?php if (($o->status ?? 'Pending') == 'Pending' && ($_user->user_id == $o->user_id)): ?>
                    <form method="post" class="small-form" onsubmit="return confirm('Cancel this order?')">
                        <input type="hidden" name="btn" value="cancel">
                        <input type="hidden" name="order_id" value="<?= $o->order_id ?>">
                        <button type="submit" class="action-btn btn-cancel">Cancel</button>
                    </form>
                <?php endif ?>
            </td>
        <?php endif ?>
    </tr>
    <?php endforeach ?>
</table>

<script>
function applyFilter(e) {
    e.preventDefault();
    
    const filterYear = document.getElementById('filter_year').value;
    const dateFrom = document.getElementById('date_from').value;
    const dateTo = document.getElementById('date_to').value;
    const filterError = document.getElementById('filterError');
    const filterLoading = document.getElementById('filterLoading');
    const ordersTable = document.getElementById('ordersTable');
    
    filterError.style.display = 'none';
    filterError.textContent = '';
    
    // Validation
    if (filterYear && (!/^\d{4}$/.test(filterYear) || filterYear.length !== 4)) {
        filterError.textContent = 'Year must be exactly 4 digits';
        filterError.style.display = 'block';
        return;
    }
    if (dateFrom && !isValidDate(dateFrom)) {
        filterError.textContent = 'Invalid start date format';
        filterError.style.display = 'block';
        return;
    }
    if (dateTo && !isValidDate(dateTo)) {
        filterError.textContent = 'Invalid end date format';
        filterError.style.display = 'block';
        return;
    }
    if (dateFrom && dateTo && new Date(dateFrom) > new Date(dateTo)) {
        filterError.textContent = 'Start date must be before end date';
        filterError.style.display = 'block';
        return;
    }
    
    filterLoading.style.display = 'block';
    
    const params = new URLSearchParams();
    params.append('action', 'filter');
    if (filterYear) params.append('filter_year', filterYear);
    if (dateFrom) params.append('date_from', dateFrom);
    if (dateTo) params.append('date_to', dateTo);
    
    fetch('orderhistory.php?' + params.toString())
        .then(response => {
            if (response.status === 400) {
                filterError.textContent = 'Invalid date range';
                filterError.style.display = 'block';
                filterLoading.style.display = 'none';
                return null;
            }
            if (!response.ok) throw new Error(response.statusText);
            return response.text();
        })
        .then(html => {
            if (html) {
                ordersTable.innerHTML = html;
                filterLoading.style.display = 'none';
            }
        })
        .catch(error => {
            filterError.textContent = 'Error loading orders: ' + error.message;
            filterError.style.display = 'block';
            filterLoading.style.display = 'none';
        });
}

function isValidDate(dateString) {
    const regex = /^\d{4}-\d{2}-\d{2}$/;
    if (!regex.test(dateString)) return false;
    const date = new Date(dateString);
    return date instanceof Date && !isNaN(date);
}

function downloadExcel() {
    const table = document.getElementById('ordersTable');
    let csv = [];
    const rows = table.querySelectorAll('tr');
    const headers = Array.from(rows[0].querySelectorAll('th')).map(th => th.innerText.trim());
    
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const rowData = [];
        cols.forEach((col, idx) => {
            if (idx !== 5) {
                const header = headers[idx] ? headers[idx].toLowerCase() : '';
                let text;
                if (header === 'actions') {
                    const badge = col.querySelector('.payment-badge');
                    if (badge) {
                        const cls = badge.classList;
                        if (cls.contains('payment-completed')) {
                            text = 'PAID';
                        } else if (cls.contains('payment-pending')) {
                            text = 'UNPAID';
                        } else {
                            text = '';
                        }
                    } else {
                        text = '';
                    }
                } else {
                    text = col.innerText.trim().replace(/,/g, '');
                    text = text.replace(/[✓✗]/g, '').trim();
                }
                rowData.push('"' + text.replace(/"/g, '""') + '"');
            }
        });
        csv.push(rowData.join(','));
    });
    
    const csvContent = '\uFEFF' + csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    const url = URL.createObjectURL(blob);
    
    link.setAttribute('href', url);
    link.setAttribute('download', 'orders_' + new Date().toISOString().split('T')[0] + '.csv');
    link.style.visibility = 'hidden';
    
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

document.addEventListener('DOMContentLoaded', function() {
    const yearInput = document.getElementById('filter_year');
    if (yearInput) {
        yearInput.addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/[^\d]/g, '').slice(0, 4);
        });
    }
});
</script>
