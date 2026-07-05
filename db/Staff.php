<?php
require_once __DIR__ . '/../base.php';

class StaffDB {
    private $_db;
    
    public function __construct() {
        global $_db;
        $this->_db = $_db;
    }
    
    /**
     * Create a new staff member
     * @param int $user_id User ID (must exist in User table with role='staff')
     * @param string $staff_id Unique staff ID
     * @param string $department Department name
     * @return bool True if successful
     */
    public function create($user_id, $staff_id, $department = null) {
        try {
            $stm = $this->_db->prepare('INSERT INTO "staff" (user_id, staff_id, department) VALUES (?, ?, ?)');
            return $stm->execute([$user_id, $staff_id, $department]);
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get staff by user ID
     * @param int $user_id User ID
     * @return object|null Staff object or null if not found
     */
    public function getByUserId($user_id) {
        $stm = $this->_db->prepare('SELECT s.*, u.name, u.email, u.phone FROM "staff" s JOIN "user" u ON s.user_id = u.user_id WHERE s.user_id = ?');
        $stm->execute([$user_id]);
        return $stm->fetch();
    }
    
    /**
     * Get staff by staff ID
     * @param string $staff_id Staff ID
     * @return object|null Staff object or null if not found
     */
    public function getByStaffId($staff_id) {
        $stm = $this->_db->prepare('SELECT s.*, u.name, u.email, u.phone FROM "staff" s JOIN "user" u ON s.user_id = u.user_id WHERE s.staff_id = ?');
        $stm->execute([$staff_id]);
        return $stm->fetch();
    }
    
    /**
     * Get all staff members
     * @param string $department Optional department filter
     * @param string $sort Column to sort by (default: name)
     * @param string $dir Sort direction (asc, desc)
     * @return array Array of staff objects
     */
    public function getAll($department = null, $sort = 'u.name', $dir = 'asc') {
        $query = 'SELECT s.*, u.name, u.email, u.phone FROM "staff" s JOIN "user" u ON s.user_id = u.user_id';
        $params = [];
        
        if ($department) {
            $query .= ' WHERE s.department = ?';
            $params[] = $department;
        }
        
        $allowed_sorts = ['u.name', 's.staff_id', 's.department', 'u.email'];
        $sort = in_array($sort, $allowed_sorts) ? $sort : 'u.name';
        $query .= ' ORDER BY ' . $sort . ' ' . (strtolower($dir) === 'desc' ? 'DESC' : 'ASC');
        
        $stm = $this->_db->prepare($query);
        $stm->execute($params);
        return $stm->fetchAll();
    }
    
    /**
     * Update staff information
     * @param int $user_id User ID
     * @param array $data Associative array with fields to update
     * @return bool True if successful
     */
    public function update($user_id, $data) {
        $allowed_fields = ['staff_id', 'department'];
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
        
        $params[] = $user_id;
        $query = 'UPDATE "staff" SET ' . implode(', ', $updates) . ' WHERE user_id = ?';
        
        $stm = $this->_db->prepare($query);
        return $stm->execute($params);
    }
    
    /**
     * Delete staff by user ID
     * @param int $user_id User ID
     * @return bool True if successful
     */
    public function delete($user_id) {
        $stm = $this->_db->prepare('DELETE FROM "staff" WHERE user_id = ?');
        return $stm->execute([$user_id]);
    }
    
    /**
     * Check if staff ID is unique
     * @param string $staff_id Staff ID to check
     * @param int $exclude_user_id Optional user ID to exclude
     * @return bool True if staff ID is unique
     */
    public function isStaffIdUnique($staff_id, $exclude_user_id = null) {
        $query = 'SELECT COUNT(*) FROM "staff" WHERE staff_id = ?';
        $params = [$staff_id];
        
        if ($exclude_user_id) {
            $query .= ' AND user_id != ?';
            $params[] = $exclude_user_id;
        }
        
        $stm = $this->_db->prepare($query);
        $stm->execute($params);
        return $stm->fetchColumn() == 0;
    }
    
    /**
     * Get staff by department
     * @param string $department Department name
     * @return array Array of staff objects
     */
    public function getByDepartment($department) {
        return $this->getAll($department);
    }
}
?>
