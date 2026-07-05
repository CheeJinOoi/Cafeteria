<?php
require_once __DIR__ . '/../base.php';

class ProductDB {
    private $_db;
    
    public function __construct() {
        global $_db;
        $this->_db = $_db;
    }
    
    /**
     * Create a new product
     * @param string $product_name Product name
     * @param string $description Product description
     * @param float $price Product price
     * @param int $availability Stock availability
     * @param int $category_id Category ID
     * @param string $photo Photo filename (optional)
     * @param string $status Product status (Available/Unavailable)
     * @return int|false Product ID if successful, false otherwise
     */
    public function create($product_name, $description, $price, $availability, $category_id, $photo = null, $status = 'Available') {
        try {
            $stm = $this->_db->prepare('
                INSERT INTO "product" (product_name, description, price, availability, category_id, photo, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ');
            $stm->execute([$product_name, $description, $price, $availability, $category_id, $photo, $status]);
            return $this->_db->lastInsertId();
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get product by ID
     * @param int $product_id Product ID
     * @return object|null Product object with category info or null if not found
     */
    public function getById($product_id) {
        $stm = $this->_db->prepare('
            SELECT p.*, c.category_name 
            FROM "product" p 
            LEFT JOIN "category" c ON p.category_id = c.category_id 
            WHERE p.product_id = ?
        ');
        $stm->execute([$product_id]);
        return $stm->fetch();
    }
    
    /**
     * Get all products
     * @param int $category_id Optional category filter
     * @param string $status Optional status filter (Available/Unavailable)
     * @param string $sort Column to sort by (default: product_name)
     * @param string $dir Sort direction (asc, desc)
     * @return array Array of product objects
     */
    public function getAll($category_id = null, $status = null, $sort = 'product_name', $dir = 'asc') {
        $query = 'SELECT p.*, c.category_name FROM "product" p LEFT JOIN "category" c ON p.category_id = c.category_id WHERE 1=1';
        $params = [];
        
        if ($category_id) {
            $query .= ' AND p.category_id = ?';
            $params[] = $category_id;
        }
        
        if ($status) {
            $query .= ' AND p.status = ?';
            $params[] = $status;
        }
        
        $allowed_sorts = ['product_name', 'price', 'availability', 'status', 'category_name', 'created_at'];
        $sort = in_array($sort, $allowed_sorts) ? $sort : 'product_name';
        $query .= ' ORDER BY ' . $sort . ' ' . (strtolower($dir) === 'desc' ? 'DESC' : 'ASC');
        
        $stm = $this->_db->prepare($query);
        $stm->execute($params);
        return $stm->fetchAll();
    }
    
    /**
     * Get available products
     * @param int $category_id Optional category filter
     * @param string $sort Column to sort by (default: product_name)
     * @param string $dir Sort direction (asc, desc)
     * @return array Array of available product objects
     */
    public function getAvailable($category_id = null, $sort = 'product_name', $dir = 'asc') {
        return $this->getAll($category_id, 'Available', $sort, $dir);
    }
    
    /**
     * Get products by category ID
     * @param int $category_id Category ID
     * @param string $sort Column to sort by (default: product_name)
     * @param string $dir Sort direction (asc, desc)
     * @return array Array of product objects
     */
    public function getByCategory($category_id, $sort = 'product_name', $dir = 'asc') {
        return $this->getAll($category_id, null, $sort, $dir);
    }
    
    /**
     * Search products by name
     * @param string $search Search term
     * @param string $sort Column to sort by (default: product_name)
     * @param string $dir Sort direction (asc, desc)
     * @return array Array of matching product objects
     */
    public function search($search, $sort = 'product_name', $dir = 'asc') {
        $query = 'SELECT p.*, c.category_name FROM "product" p LEFT JOIN "category" c ON p.category_id = c.category_id 
              WHERE p.product_name LIKE ? OR p.description LIKE ? 
              ORDER BY ' . (in_array($sort, ['product_name', 'price']) ? $search : 'product_name') . ' ' . (strtolower($dir) === 'desc' ? 'DESC' : 'ASC');
        
        $search_term = "%$search%";
        $stm = $this->_db->prepare($query);
        $stm->execute([$search_term, $search_term]);
        return $stm->fetchAll();
    }
    
    /**
     * Update product
     * @param int $product_id Product ID
     * @param array $data Associative array with fields to update
     * @return bool True if successful
     */
    public function update($product_id, $data) {
        $allowed_fields = ['product_name', 'description', 'price', 'availability', 'category_id', 'photo', 'status'];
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
        
        $params[] = $product_id;
        $query = 'UPDATE "product" SET ' . implode(', ', $updates) . ' WHERE product_id = ?';
        
        $stm = $this->_db->prepare($query);
        return $stm->execute($params);
    }
    
    /**
     * Update product availability
     * @param int $product_id Product ID
     * @param int $quantity Quantity change (positive or negative)
     * @return bool True if successful
     */
    public function updateAvailability($product_id, $quantity) {
        $stm = $this->_db->prepare('UPDATE "product" SET availability = availability + ? WHERE product_id = ?');
        return $stm->execute([$quantity, $product_id]);
    }
    
    /**
     * Delete product by ID
     * @param int $product_id Product ID
     * @return bool True if successful
     */
    public function delete($product_id) {
        $stm = $this->_db->prepare('DELETE FROM "product" WHERE product_id = ?');
        return $stm->execute([$product_id]);
    }
    
    /**
     * Get low stock products
     * @param int $threshold Minimum stock threshold (default: 5)
     * @return array Array of low stock product objects
     */
    public function getLowStock($threshold = 5) {
        $query = 'SELECT p.*, c.category_name FROM "product" p 
              LEFT JOIN "category" c ON p.category_id = c.category_id 
              WHERE p.availability <= ? AND p.status = "Available"
                  ORDER BY p.availability ASC';
        
        $stm = $this->_db->prepare($query);
        $stm->execute([$threshold]);
        return $stm->fetchAll();
    }
    
    /**
     * Check if product name is unique
     * @param string $product_name Product name to check
     * @param int $exclude_product_id Optional product ID to exclude (for updates)
     * @return bool True if product name is unique
     */
    public function isProductNameUnique($product_name, $exclude_product_id = null) {
        $query = 'SELECT COUNT(*) FROM "product" WHERE product_name = ?';
        $params = [$product_name];
        
        if ($exclude_product_id) {
            $query .= ' AND product_id != ?';
            $params[] = $exclude_product_id;
        }
        
        $stm = $this->_db->prepare($query);
        $stm->execute($params);
        return $stm->fetchColumn() == 0;
    }
}
?>
