<?php
require_once __DIR__ . '/../base.php';

class UserDB {
    private $_db;
    
    public function __construct() {
        global $_db;
        $this->_db = $_db;
    }
    
    /**
     * Create a new user
     * @param string $name User's full name
     * @param string $email User's email (must be unique)
     * @param string $phone User's phone number
     * @param string $password_hash Hashed password
     * @param string $role Role (student, staff, admin)
     * @return int|false User ID if successful, false otherwise
     */
    public function create($name, $email, $phone, $password_hash, $role = 'student') {
        try {
            $stm = $this->_db->prepare('INSERT INTO "user" (name, email, phone, password_hash, role, verified) VALUES (?, ?, ?, ?, ?, 0)');
            $stm->execute([$name, $email, $phone, $password_hash, $role]);
            return $this->_db->lastInsertId();
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get user by ID
     * @param int $user_id User ID
     * @return object|null User object or null if not found
     */
    public function getById($user_id) {
        $stm = $this->_db->prepare('SELECT * FROM "user" WHERE user_id = ?');
        $stm->execute([$user_id]);
        return $stm->fetch();
    }
    
    /**
     * Get user by email
     * @param string $email User's email
     * @return object|null User object or null if not found
     */
    public function getByEmail($email) {
        $stm = $this->_db->prepare('SELECT * FROM "user" WHERE email = ?');
        $stm->execute([$email]);
        return $stm->fetch();
    }
    
    /**
     * Get all users with optional filtering
     * @param string $role Optional role filter (student, staff, admin)
     * @param string $sort Column to sort by (default: name)
     * @param string $dir Sort direction (asc, desc)
     * @return array Array of user objects
     */
    public function getAll($role = null, $sort = 'name', $dir = 'asc') {
        $query = 'SELECT * FROM "user"';
        $params = [];
        
        if ($role) {
            $query .= ' WHERE role = ?';
            $params[] = $role;
        }
        
        $query .= ' ORDER BY ' . (in_array($sort, ['name', 'email', 'created_at']) ? $sort : 'name') . ' ';
        $query .= (strtolower($dir) === 'desc' ? 'DESC' : 'ASC');
        
        $stm = $this->_db->prepare($query);
        $stm->execute($params);
        return $stm->fetchAll();
    }
    
    /**
     * Update user information
     * @param int $user_id User ID
     * @param array $data Associative array of fields to update
     * @return bool True if successful
     */
    public function update($user_id, $data) {
        $allowed_fields = ['name', 'email', 'phone', 'password_hash', 'role', 'verified'];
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
        $query = 'UPDATE "user" SET ' . implode(', ', $updates) . ' WHERE user_id = ?';
        
        $stm = $this->_db->prepare($query);
        return $stm->execute($params);
    }
    
    /**
     * Delete user by ID
     * @param int $user_id User ID
     * @return bool True if successful
     */
    public function delete($user_id) {
        $stm = $this->_db->prepare('DELETE FROM "user" WHERE user_id = ?');
        return $stm->execute([$user_id]);
    }
    
    /**
     * Verify user email
     * @param int $user_id User ID
     * @return bool True if successful
     */
    public function verify($user_id) {
        $stm = $this->_db->prepare('UPDATE "user" SET verified = 1 WHERE user_id = ?');
        return $stm->execute([$user_id]);
    }
    
    /**
     * Check if email is unique (for registration/update)
     * @param string $email Email to check
     * @param int $exclude_user_id Optional user ID to exclude (for updates)
     * @return bool True if email is unique
     */
    public function isEmailUnique($email, $exclude_user_id = null) {
        $query = 'SELECT COUNT(*) FROM "user" WHERE email = ?';
        $params = [$email];
        
        if ($exclude_user_id) {
            $query .= ' AND user_id != ?';
            $params[] = $exclude_user_id;
        }
        
        $stm = $this->_db->prepare($query);
        $stm->execute($params);
        return $stm->fetchColumn() == 0;
    }
}
?>
