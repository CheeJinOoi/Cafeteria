<?php
require_once __DIR__ . '/../base.php';

class CategoryDB {
    private $_db;
    
    public function __construct() {
        global $_db;
        $this->_db = $_db;
    }
    
    /**
     * Create a new category
     * @param string $category_name Category name
     * @param string $description Category description (optional)
     * @return int|false Category ID if successful, false otherwise
     */
    public function create($category_name, $description = null) {
        try {
            $stm = $this->_db->prepare('INSERT INTO "category" (category_name, description) VALUES (?, ?)');
            $stm->execute([$category_name, $description]);
            return $this->_db->lastInsertId();
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get category by ID
     * @param int $category_id Category ID
     * @return object|null Category object or null if not found
     */
    public function getById($category_id) {
        $stm = $this->_db->prepare('SELECT * FROM "category" WHERE category_id = ?');
        $stm->execute([$category_id]);
        return $stm->fetch();
    }
    
    /**
     * Get all categories
     * @param string $sort Column to sort by (default: category_name)
     * @param string $dir Sort direction (asc, desc)
     * @return array Array of category objects
     */
    public function getAll($sort = 'category_name', $dir = 'asc') {
        $allowed_sorts = ['category_id', 'category_name'];
        $sort = in_array($sort, $allowed_sorts) ? $sort : 'category_name';
        
        $query = 'SELECT * FROM "category" ORDER BY ' . $sort . ' ' . (strtolower($dir) === 'desc' ? 'DESC' : 'ASC');
        
        $stm = $this->_db->prepare($query);
        $stm->execute();
        return $stm->fetchAll();
    }
    
    /**
     * Get category with product count
     * @param int $category_id Category ID
     * @return object|null Category object with product count or null if not found
     */
    public function getWithCount($category_id) {
        $stm = $this->_db->prepare('
            SELECT c.*, COUNT(p.product_id) as product_count 
            FROM "category" c 
            LEFT JOIN "product" p ON c.category_id = p.category_id 
            WHERE c.category_id = ? 
            GROUP BY c.category_id
        ');
        $stm->execute([$category_id]);
        return $stm->fetch();
    }
    
    /**
     * Get all categories with product counts
     * @param string $sort Column to sort by (default: category_name)
     * @param string $dir Sort direction (asc, desc)
     * @return array Array of category objects with product counts
     */
    public function getAllWithCount($sort = 'category_name', $dir = 'asc') {
        $allowed_sorts = ['category_id', 'category_name', 'product_count'];
        $sort = in_array($sort, $allowed_sorts) ? $sort : 'category_name';
        
        $query = 'SELECT c.*, COUNT(p.product_id) as product_count 
              FROM "category" c 
              LEFT JOIN "product" p ON c.category_id = p.category_id 
                  GROUP BY c.category_id 
                  ORDER BY ' . $sort . ' ' . (strtolower($dir) === 'desc' ? 'DESC' : 'ASC');
        
        $stm = $this->_db->prepare($query);
        $stm->execute();
        return $stm->fetchAll();
    }
    
    /**
     * Update category
     * @param int $category_id Category ID
     * @param array $data Associative array with fields to update
     * @return bool True if successful
     */
    public function update($category_id, $data) {
        $allowed_fields = ['category_name', 'description'];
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
        
        $params[] = $category_id;
        $query = 'UPDATE "category" SET ' . implode(', ', $updates) . ' WHERE category_id = ?';
        
        $stm = $this->_db->prepare($query);
        return $stm->execute($params);
    }
    
    /**
     * Delete category by ID
     * @param int $category_id Category ID
     * @return bool True if successful
     */
    public function delete($category_id) {
        $stm = $this->_db->prepare('DELETE FROM "category" WHERE category_id = ?');
        return $stm->execute([$category_id]);
    }
    
    /**
     * Check if category name is unique
     * @param string $category_name Category name to check
     * @param int $exclude_category_id Optional category ID to exclude (for updates)
     * @return bool True if category name is unique
     */
    public function isCategoryNameUnique($category_name, $exclude_category_id = null) {
        $query = 'SELECT COUNT(*) FROM "category" WHERE category_name = ?';
        $params = [$category_name];
        
        if ($exclude_category_id) {
            $query .= ' AND category_id != ?';
            $params[] = $exclude_category_id;
        }
        
        $stm = $this->_db->prepare($query);
        $stm->execute($params);
        return $stm->fetchColumn() == 0;
    }
}
?>
