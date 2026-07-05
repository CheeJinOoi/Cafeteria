<?php
include '../base.php';

header('Content-Type: application/json');

if (!$_user || $_user->role != 'student') {
    echo json_encode(['total' => 0]);
    exit;
}

$cart = get_cart();
$total = 0;

foreach ($cart as $quantity) {
    $total += (int) $quantity;
}

echo json_encode(['total' => $total]);
?>
