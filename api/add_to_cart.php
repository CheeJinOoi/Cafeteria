<?php
include '../base.php';

auth('student');

if (is_post()) {
    $product_id = req('product_id');
    $quantity = (int) req('quantity');
    
    if (!$product_id) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid product']);
        exit;
    }
    
    if ($quantity <= 0) {
        update_cart($product_id, 0);
    } else {
        $cart = get_cart();
        $current = $cart[$product_id] ?? 0;
        $new_quantity = $current + $quantity;
        
        if ($new_quantity > 10) {
            $new_quantity = 10;
        }
        
        update_cart($product_id, $new_quantity);
    }
    
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}
?>
