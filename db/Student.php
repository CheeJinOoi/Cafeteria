<?php
require_once __DIR__ . '/../base.php';

class StudentDB {
    private $_db;
    
    public function __construct() {
        global $_db;
        $this->_db = $_db;
    }
    
    /**
     * Create a new student
     * @param int $user_id User ID (must exist in User table with role='student')
     * @param string $student_id Unique student ID
     * @param string $faculty Faculty name
     * @return bool True if successful
     */
    public function create($user_id, $student_id, $faculty = null) {
        try {
            $stm = $this->_db->prepare('INSERT INTO "student" (user_id, student_id, faculty) VALUES (?, ?, ?)');
            return $stm->execute([$user_id, $student_id, $faculty]);
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get student by user ID
     * @param int $user_id User ID
     * @return object|null Student object or null if not found
     */
    public function getByUserId($user_id) {
        $stm = $this->_db->prepare('SELECT s.*, u.name, u.email, u.phone FROM "student" s JOIN "user" u ON s.user_id = u.user_id WHERE s.user_id = ?');
        $stm->execute([$user_id]);
        return $stm->fetch();
    }
    
    /**
     * Get student by student ID
     * @param string $student_id Student ID
     * @return object|null Student object or null if not found
     */
    public function getByStudentId($student_id) {
        $stm = $this->_db->prepare('SELECT s.*, u.name, u.email, u.phone FROM "student" s JOIN "user" u ON s.user_id = u.user_id WHERE s.student_id = ?');
        $stm->execute([$student_id]);
        return $stm->fetch();
    }
    
    /**
     * Get all students
     * @param string $faculty Optional faculty filter
     * @param string $sort Column to sort by (default: name)
     * @param string $dir Sort direction (asc, desc)
     * @return array Array of student objects
     */
    public function getAll($faculty = null, $sort = 'u.name', $dir = 'asc') {
        $query = 'SELECT s.*, u.name, u.email, u.phone FROM "student" s JOIN "user" u ON s.user_id = u.user_id';
        $params = [];
        
        if ($faculty) {
            $query .= ' WHERE s.faculty = ?';
            $params[] = $faculty;
        }
        
        $allowed_sorts = ['u.name', 's.student_id', 's.faculty', 'u.email'];
        $sort = in_array($sort, $allowed_sorts) ? $sort : 'u.name';
        $query .= ' ORDER BY ' . $sort . ' ' . (strtolower($dir) === 'desc' ? 'DESC' : 'ASC');
        
        $stm = $this->_db->prepare($query);
        $stm->execute($params);
        return $stm->fetchAll();
    }
    
    /**
     * Update student information
     * @param int $user_id User ID
     * @param array $data Associative array with fields to update
     * @return bool True if successful
     */
    public function update($user_id, $data) {
        $allowed_fields = ['student_id', 'faculty'];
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
        $query = 'UPDATE "student" SET ' . implode(', ', $updates) . ' WHERE user_id = ?';
        
        $stm = $this->_db->prepare($query);
        return $stm->execute($params);
    }
    
    /**
     * Delete student by user ID
     * @param int $user_id User ID
     * @return bool True if successful
     */
    public function delete($user_id) {
        $stm = $this->_db->prepare('DELETE FROM "student" WHERE user_id = ?');
        return $stm->execute([$user_id]);
    }
    
    /**
     * Check if student ID is unique
     * @param string $student_id Student ID to check
     * @param int $exclude_user_id Optional user ID to exclude
     * @return bool True if student ID is unique
     */
    public function isStudentIdUnique($student_id, $exclude_user_id = null) {
        $query = 'SELECT COUNT(*) FROM "student" WHERE student_id = ?';
        $params = [$student_id];
        
        if ($exclude_user_id) {
            $query .= ' AND user_id != ?';
            $params[] = $exclude_user_id;
        }
        
        $stm = $this->_db->prepare($query);
        $stm->execute($params);
        return $stm->fetchColumn() == 0;
    }
    
    /**
     * Get students by faculty
     * @param string $faculty Faculty name
     * @return array Array of student objects
     */
    public function getByFaculty($faculty) {
        return $this->getAll($faculty);
    }
}
?>
