<?php
require_once __DIR__ . '/../base.php';

class CartDB {
    private $_db;
    
    public function __construct() {
        global $_db;
        $this->_db = $_db;
    }
    
    /**
     * Add product to cart
     * @param int $user_id User ID
     * @param int $product_id Product ID
     * @param int $quantity Quantity
     * @return bool True if successful
     */
    public function add($user_id, $product_id, $quantity = 1) {
        try {
            // Check if product already in cart
            $existing = $this->getItem($user_id, $product_id);
            
            if ($existing) {
                // Update quantity
                return $this->update($user_id, $product_id, $existing->quantity + $quantity);
            } else {
                // Insert new item
                $stm = $this->_db->prepare('
                    INSERT INTO "cart" (user_id, product_id, quantity) 
                    VALUES (?, ?, ?)
                ');
                return $stm->execute([$user_id, $product_id, $quantity]);
            }
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get specific cart item
     * @param int $user_id User ID
     * @param int $product_id Product ID
     * @return object|null Cart item object or null if not found
     */
    public function getItem($user_id, $product_id) {
        $stm = $this->_db->prepare('SELECT * FROM "cart" WHERE user_id = ? AND product_id = ?');
        $stm->execute([$user_id, $product_id]);
        return $stm->fetch();
    }
    
    /**
     * Get entire cart for a user with product details
     * @param int $user_id User ID
     * @return array Array of cart items with product information
     */
    public function get($user_id) {
        $stm = $this->_db->prepare('
            SELECT c.*, p.product_name, p.price, p.photo, p.status 
            FROM "cart" c 
            JOIN "product" p ON c.product_id = p.product_id 
            WHERE c.user_id = ? 
            ORDER BY c.created_at ASC
        ');
        $stm->execute([$user_id]);
        return $stm->fetchAll();
    }
    
    /**
     * Get cart summary (total price and quantity)
     * @param int $user_id User ID
     * @return object|null Object with total_items, total_quantity, and total_price or null if empty
     */
    public function getSummary($user_id) {
        $stm = $this->_db->prepare('
            SELECT 
                COUNT(*) as total_items,
                SUM(c.quantity) as total_quantity,
                SUM(c.quantity * p.price) as total_price
            FROM "cart" c
            JOIN "product" p ON c.product_id = p.product_id
            WHERE c.user_id = ?
        ');
        $stm->execute([$user_id]);
        return $stm->fetch();
    }
    
    /**
     * Update cart item quantity
     * @param int $user_id User ID
     * @param int $product_id Product ID
     * @param int $quantity New quantity (0 to remove)
     * @return bool True if successful
     */
    public function update($user_id, $product_id, $quantity) {
        if ($quantity <= 0) {
            // Remove if quantity is 0 or less
            return $this->remove($user_id, $product_id);
        }
        
        $stm = $this->_db->prepare('UPDATE "cart" SET quantity = ? WHERE user_id = ? AND product_id = ?');
        return $stm->execute([$quantity, $user_id, $product_id]);
    }
    
    /**
     * Remove product from cart
     * @param int $user_id User ID
     * @param int $product_id Product ID
     * @return bool True if successful
     */
    public function remove($user_id, $product_id) {
        $stm = $this->_db->prepare('DELETE FROM "cart" WHERE user_id = ? AND product_id = ?');
        return $stm->execute([$user_id, $product_id]);
    }
    
    /**
     * Clear entire cart for user
     * @param int $user_id User ID
     * @return bool True if successful
     */
    public function clear($user_id) {
        $stm = $this->_db->prepare('DELETE FROM "cart" WHERE user_id = ?');
        return $stm->execute([$user_id]);
    }
    
    /**
     * Check if cart is empty
     * @param int $user_id User ID
     * @return bool True if cart is empty
     */
    public function isEmpty($user_id) {
        $stm = $this->_db->prepare('SELECT COUNT(*) FROM "cart" WHERE user_id = ?');
        $stm->execute([$user_id]);
        return $stm->fetchColumn() == 0;
    }
    
    /**
     * Get number of items in cart
     * @param int $user_id User ID
     * @return int Number of different products in cart
     */
    public function getItemCount($user_id) {
        $stm = $this->_db->prepare('SELECT COUNT(*) FROM "cart" WHERE user_id = ?');
        $stm->execute([$user_id]);
        return $stm->fetchColumn();
    }
    
    /**
     * Get total quantity in cart
     * @param int $user_id User ID
     * @return int Total quantity of all items
     */
    public function getTotalQuantity($user_id) {
        $stm = $this->_db->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE user_id = ?');
        $stm->execute([$user_id]);
        return (int)$stm->fetchColumn();
    }
    
    /**
     * Get cart total price
     * @param int $user_id User ID
     * @return float Total price of cart
     */
    public function getTotalPrice($user_id) {
        $stm = $this->_db->prepare('
              SELECT COALESCE(SUM(c.quantity * p.price), 0) 
              FROM "cart" c 
              JOIN "product" p ON c.product_id = p.product_id 
              WHERE c.user_id = ?
        ');
        $stm->execute([$user_id]);
        return (float)$stm->fetchColumn();
    }
    
    /**
     * Check product availability in cart
     * @param int $user_id User ID
     * @param int $product_id Product ID
     * @return bool True if product in cart, false otherwise
     */
    public function hasProduct($user_id, $product_id) {
        $stm = $this->_db->prepare('SELECT COUNT(*) FROM cart WHERE user_id = ? AND product_id = ?');
        $stm->execute([$user_id, $product_id]);
        return $stm->fetchColumn() > 0;
    }
}
?>
