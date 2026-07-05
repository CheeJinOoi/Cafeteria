<?php
include '../base.php';
auth('admin', 'staff');

if (is_post()) {
    $product_id = req('id');
    $status  = req('status');
    $stm = $_db->prepare('UPDATE "product" SET status = ? WHERE product_id = ?');
    $stm->execute([$status, $product_id]);
}

redirect('list.php');
