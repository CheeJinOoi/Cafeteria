<?php
require_once __DIR__ . '/../base.php';

class OrderDB {
    private $_db;
    
    public function __construct() {
        global $_db;
        $this->_db = $_db;
    }
    
    /**
     * Create a new order
     * @param int $user_id User ID
     * @param float $total_price Total order price
     * @param int $total_quantity Total items quantity
     * @param string $payment_method Payment method
     * @param int $fulfillment_id Fulfillment ID (optional)
     * @return int|false Order ID if successful, false otherwise
     */
    public function create($user_id, $total_price, $total_quantity, $payment_method, $fulfillment_id = null) {
        try {
            $stm = $this->_db->prepare('
                INSERT INTO "order" (user_id, total_price, total_quantity, payment_method, fulfillment_id, status) 
                VALUES (?, ?, ?, ?, ?, "Pending")
            ');
            $stm->execute([$user_id, $total_price, $total_quantity, $payment_method, $fulfillment_id]);
            return $this->_db->lastInsertId();
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get order by ID
     * @param int $order_id Order ID
     * @return object|null Order object with user details or null if not found
     */
    public function getById($order_id) {
        $stm = $this->_db->prepare('
            SELECT o.*, u.name, u.email, u.phone 
            FROM "order" o 
            JOIN "user" u ON o.user_id = u.user_id 
            WHERE o.order_id = ?
        ');
        $stm->execute([$order_id]);
        return $stm->fetch();
    }
    
    /**
     * Get all orders for a user
     * @param int $user_id User ID
     * @param string $status Optional status filter
     * @param string $sort Column to sort by (default: timestamp)
     * @param string $dir Sort direction (asc, desc)
     * @return array Array of order objects
     */
    public function getByUserId($user_id, $status = null, $sort = 'timestamp', $dir = 'desc') {
        $query = 'SELECT o.*, u.name, u.email FROM "order" o JOIN "user" u ON o.user_id = u.user_id WHERE o.user_id = ?';
        $params = [$user_id];
        
        if ($status) {
            $query .= ' AND o.status = ?';
            $params[] = $status;
        }
        
        $allowed_sorts = ['order_id', 'timestamp', 'status', 'total_price', 'total_quantity'];
        $sort = in_array($sort, $allowed_sorts) ? $sort : 'timestamp';
        $query .= ' ORDER BY ' . $sort . ' ' . (strtolower($dir) === 'desc' ? 'DESC' : 'ASC');
        
        $stm = $this->_db->prepare($query);
        $stm->execute($params);
        return $stm->fetchAll();
    }
    
    /**
     * Get all orders
     * @param string $status Optional status filter
     * @param string $sort Column to sort by (default: timestamp)
     * @param string $dir Sort direction (asc, desc)
     * @return array Array of order objects
     */
    public function getAll($status = null, $sort = 'timestamp', $dir = 'desc') {
        $query = 'SELECT o.*, u.name, u.email FROM "order" o JOIN "user" u ON o.user_id = u.user_id WHERE 1=1';
        $params = [];
        
        if ($status) {
            $query .= ' AND o.status = ?';
            $params[] = $status;
        }
        
        $allowed_sorts = ['order_id', 'timestamp', 'status', 'total_price', 'total_quantity'];
        $sort = in_array($sort, $allowed_sorts) ? $sort : 'timestamp';
        $query .= ' ORDER BY ' . $sort . ' ' . (strtolower($dir) === 'desc' ? 'DESC' : 'ASC');
        
        $stm = $this->_db->prepare($query);
        $stm->execute($params);
        return $stm->fetchAll();
    }
    
    /**
     * Get order items (products in order)
     * @param int $order_id Order ID
     * @return array Array of product_order objects with product details
     */
    public function getItems($order_id) {
        $stm = $this->_db->prepare('
            SELECT po.*, p.product_name, p.price 
            FROM "product_order" po 
            JOIN "product" p ON po.product_id = p.product_id 
            WHERE po.order_id = ?
        ');
        $stm->execute([$order_id]);
        return $stm->fetchAll();
    }
    
    /**
     * Add item to order
     * @param int $order_id Order ID
     * @param int $product_id Product ID
     * @param int $quantity Quantity
     * @param float $subtotal_price Subtotal price for this item
     * @return bool True if successful
     */
    public function addItem($order_id, $product_id, $quantity, $subtotal_price) {
        try {
            $stm = $this->_db->prepare('
                INSERT INTO "product_order" (order_id, product_id, quantity, subtotal_price)
                VALUES (?, ?, ?, ?)
            ');
            return $stm->execute([$order_id, $product_id, $quantity, $subtotal_price]);
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Update order status
     * @param int $order_id Order ID
     * @param string $status New status (Pending, Completed, Cancelled)
     * @return bool True if successful
     */
    public function updateStatus($order_id, $status) {
        $valid_statuses = ['Pending', 'Completed', 'Cancelled'];
        if (!in_array($status, $valid_statuses)) {
            return false;
        }
        
        $stm = $this->_db->prepare('UPDATE "order" SET status = ? WHERE order_id = ?');
        return $stm->execute([$status, $order_id]);
    }
    
    /**
     * Update order fulfillment
     * @param int $order_id Order ID
     * @param int $fulfillment_id Fulfillment ID
     * @return bool True if successful
     */
    public function updateFulfillment($order_id, $fulfillment_id) {
        $stm = $this->_db->prepare('UPDATE "order" SET fulfillment_id = ? WHERE order_id = ?');
        return $stm->execute([$fulfillment_id, $order_id]);
    }
    
    /**
     * Update order
     * @param int $order_id Order ID
     * @param array $data Associative array with fields to update
     * @return bool True if successful
     */
    public function update($order_id, $data) {
        $allowed_fields = ['total_price', 'total_quantity', 'payment_method', 'status', 'fulfillment_id'];
        $updates = [];
        $params = [];
        
        foreach ($allowed_fields as $field) {
            if (isset($data[$field])) {
                $updates[] = "$field = ?";
                $params[] = $data[$field];
            }
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $params[] = $order_id;
        $query = 'UPDATE "order" SET ' . implode(', ', $updates) . ' WHERE order_id = ?';
        
        $stm = $this->_db->prepare($query);
        return $stm->execute($params);
    }
    
    /**
     * Delete order by ID
     * @param int $order_id Order ID
     * @return bool True if successful
     */
    public function delete($order_id) {
        $stm = $this->_db->prepare('DELETE FROM "order" WHERE order_id = ?');
        return $stm->execute([$order_id]);
    }
    
    /**
     * Get orders by status
     * @param string $status Order status
     * @return array Array of order objects
     */
    public function getByStatus($status) {
        return $this->getAll($status);
    }
    
    /**
     * Get orders within date range
     * @param string $start_date Start date (YYYY-MM-DD)
     * @param string $end_date End date (YYYY-MM-DD)
     * @return array Array of order objects
     */
    public function getByDateRange($start_date, $end_date) {
        $query = 'SELECT o.*, u.name, u.email FROM "order" o 
              JOIN "user" u ON o.user_id = u.user_id 
              WHERE DATE(o.timestamp) BETWEEN ? AND ? 
              ORDER BY o.timestamp DESC';
        
        $stm = $this->_db->prepare($query);
        $stm->execute([$start_date, $end_date]);
        return $stm->fetchAll();
    }
}
?>
