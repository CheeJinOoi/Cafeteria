<?php foreach ($arr as $o): ?>
<tr>
    <td><?= $o->user_id ?></td>
    <td><?= $o->order_id ?></td>
    <td><?= $o->timestamp ?></td>
    <td class="right"><?= $o->total_quantity ?></td>
    <td class="right"><?= number_format($o->total_price, 2) ?></td>
    <td>
        <div class="popup">
            <?php
            $stm = $_db->prepare('
                SELECT p.photo 
                FROM "product_order" AS po
                JOIN "product" AS p ON po.product_id = p.product_id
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
    <td>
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
                echo "<br><small>By: {$byName}<br>At: {$o->action_at}</small>";
            }
            ?>
        </div>
    </td>
    <?php if ($_user->role == 'admin' || $_user->role == 'staff'): ?>
        <td>
            <?php
            $place = '-';
            $ptime = $o->delivery_time ?? '-';
            if ($o->fulfillment_id) {
                $stm = $_db->prepare('
                    SELECT f.type, d.delivery_location, d.delivery_time_estimate, p.pickup_counter, p.estimated_time
                    FROM "fulfillment" f
                    LEFT JOIN "delivery" d ON f.fulfillment_id = d.fulfillment_id
                    LEFT JOIN "pickup" p ON f.fulfillment_id = p.fulfillment_id
                    WHERE f.fulfillment_id = ?
                ');
                $stm->execute([$o->fulfillment_id]);
                $ff = $stm->fetch();
                if ($ff) {
                    if ($ff->type === 'delivery') {
                        $place = $ff->delivery_location ?: '-';
                        $ptime = $ptime !== '-' ? $ptime : ($ff->delivery_time_estimate ?: '-');
                    } else {
                        $place = $ff->pickup_counter ?: '-';
                        $ptime = $ptime !== '-' ? $ptime : ($ff->estimated_time ?: '-');
                    }
                }
            }
            echo htmlspecialchars($place);
            ?>
        </td>
        <td><?= htmlspecialchars($ptime) ?></td>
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
                <form method="post" class="small-form" onsubmit="return confirm('Cancel this order?')">
                    <input type="hidden" name="btn" value="cancel">
                    <input type="hidden" name="order_id" value="<?= $o->order_id ?>">
                    <button type="submit" class="action-btn btn-cancel">Cancel</button>
                </form>
                <form method="post" class="small-form" onsubmit="return confirm('Mark this order as completed?')">
                    <input type="hidden" name="btn" value="complete">
                    <input type="hidden" name="order_id" value="<?= $o->order_id ?>">
                    <button type="submit" class="action-btn btn-complete">Complete</button>
                </form>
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
