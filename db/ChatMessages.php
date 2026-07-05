<?php
require_once __DIR__ . '/../base.php';

class ChatMessagesDB {
    private $_db;
    
    public function __construct() {
        global $_db;
        $this->_db = $_db;
    }
    
    /**
     * Create a new chat message
     * @param int $user_id User ID
     * @param string $message Message content
     * @param string $sender Sender type (user or admin)
     * @param string $file_data Optional file data
     * @return int|false Message ID if successful, false otherwise
     */
    public function create($user_id, $message, $sender = 'user', $file_data = null) {
        try {
            if (!in_array($sender, ['user', 'admin'])) {
                return false;
            }
            
            $stm = $this->_db->prepare('
                INSERT INTO chat_messages (user_id, message, sender, file_data, is_read) 
                VALUES (?, ?, ?, ?, 0)
            ');
            $stm->execute([$user_id, $message, $sender, $file_data]);
            return $this->_db->lastInsertId();
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get message by ID
     * @param int $message_id Message ID
     * @return object|null Message object or null if not found
     */
    public function getById($message_id) {
        $stm = $this->_db->prepare('SELECT * FROM chat_messages WHERE id = ?');
        $stm->execute([$message_id]);
        return $stm->fetch();
    }
    
    /**
     * Get all messages for a user
     * @param int $user_id User ID
     * @param bool $include_deleted Include deleted messages (default: false)
     * @param string $sort Sort by column (default: created_at)
     * @param string $dir Sort direction (asc, desc)
     * @return array Array of message objects
     */
    public function getByUserId($user_id, $include_deleted = false, $sort = 'created_at', $dir = 'asc') {
        $query = 'SELECT * FROM chat_messages WHERE user_id = ?';
        $params = [$user_id];
        
        if (!$include_deleted) {
            $query .= ' AND is_deleted = 0';
        }
        
        $allowed_sorts = ['id', 'created_at', 'sender'];
        $sort = in_array($sort, $allowed_sorts) ? $sort : 'created_at';
        $query .= ' ORDER BY ' . $sort . ' ' . (strtolower($dir) === 'desc' ? 'DESC' : 'ASC');
        
        $stm = $this->_db->prepare($query);
        $stm->execute($params);
        return $stm->fetchAll();
    }
    
    /**
     * Get all messages
     * @param bool $include_deleted Include deleted messages (default: false)
     * @param string $sort Sort by column (default: created_at)
     * @param string $dir Sort direction (asc, desc)
     * @return array Array of message objects
     */
    public function getAll($include_deleted = false, $sort = 'created_at', $dir = 'desc') {
        $query = 'SELECT * FROM chat_messages WHERE 1=1';
        $params = [];
        
        if (!$include_deleted) {
            $query .= ' AND is_deleted = 0';
        }
        
        $allowed_sorts = ['id', 'user_id', 'created_at', 'sender'];
        $sort = in_array($sort, $allowed_sorts) ? $sort : 'created_at';
        $query .= ' ORDER BY ' . $sort . ' ' . (strtolower($dir) === 'desc' ? 'DESC' : 'ASC');
        
        $stm = $this->_db->prepare($query);
        $stm->execute($params);
        return $stm->fetchAll();
    }
    
    /**
     * Get messages with user information
     * @param int $user_id User ID
     * @param bool $include_deleted Include deleted messages
     * @return array Array of message objects with user details
     */
    public function getWithUserInfo($user_id, $include_deleted = false) {
        $query = 'SELECT cm.*, u.name, u.email FROM chat_messages cm 
                  JOIN User u ON cm.user_id = u.user_id 
                  WHERE cm.user_id = ?';
        $params = [$user_id];
        
        if (!$include_deleted) {
            $query .= ' AND cm.is_deleted = 0';
        }
        
        $query .= ' ORDER BY cm.created_at ASC';
        
        $stm = $this->_db->prepare($query);
        $stm->execute($params);
        return $stm->fetchAll();
    }
    
    /**
     * Get unread messages for a user
     * @param int $user_id User ID
     * @return array Array of unread message objects
     */
    public function getUnread($user_id) {
        $stm = $this->_db->prepare('
            SELECT * FROM chat_messages 
            WHERE user_id = ? AND is_read = 0 AND is_deleted = 0 
            ORDER BY created_at ASC
        ');
        $stm->execute([$user_id]);
        return $stm->fetchAll();
    }
    
    /**
     * Get unread message count for a user
     * @param int $user_id User ID
     * @return int Number of unread messages
     */
    public function getUnreadCount($user_id) {
        $stm = $this->_db->prepare('SELECT COUNT(*) FROM chat_messages WHERE user_id = ? AND is_read = 0 AND is_deleted = 0');
        $stm->execute([$user_id]);
        return (int)$stm->fetchColumn();
    }
    
    /**
     * Mark message as read
     * @param int $message_id Message ID
     * @return bool True if successful
     */
    public function markAsRead($message_id) {
        $stm = $this->_db->prepare('UPDATE chat_messages SET is_read = 1 WHERE id = ?');
        return $stm->execute([$message_id]);
    }
    
    /**
     * Mark all messages as read for a user
     * @param int $user_id User ID
     * @return bool True if successful
     */
    public function markAllAsRead($user_id) {
        $stm = $this->_db->prepare('UPDATE chat_messages SET is_read = 1 WHERE user_id = ? AND is_read = 0');
        return $stm->execute([$user_id]);
    }
    
    /**
     * Soft delete message (mark as deleted)
     * @param int $message_id Message ID
     * @return bool True if successful
     */
    public function softDelete($message_id) {
        $stm = $this->_db->prepare('UPDATE chat_messages SET is_deleted = 1 WHERE id = ?');
        return $stm->execute([$message_id]);
    }
    
    /**
     * Soft delete all messages for a user
     * @param int $user_id User ID
     * @return bool True if successful
     */
    public function softDeleteByUserId($user_id) {
        $stm = $this->_db->prepare('UPDATE chat_messages SET is_deleted = 1 WHERE user_id = ?');
        return $stm->execute([$user_id]);
    }
    
    /**
     * Permanently delete message
     * @param int $message_id Message ID
     * @return bool True if successful
     */
    public function delete($message_id) {
        $stm = $this->_db->prepare('DELETE FROM chat_messages WHERE id = ?');
        return $stm->execute([$message_id]);
    }
    
    /**
     * Permanently delete all messages for a user
     * @param int $user_id User ID
     * @return bool True if successful
     */
    public function deleteByUserId($user_id) {
        $stm = $this->_db->prepare('DELETE FROM chat_messages WHERE user_id = ?');
        return $stm->execute([$user_id]);
    }
    
    /**
     * Get conversation between user and admin
     * @param int $user_id User ID
     * @param bool $include_deleted Include deleted messages
     * @return array Array of conversation messages
     */
    public function getConversation($user_id, $include_deleted = false) {
        $query = 'SELECT * FROM chat_messages WHERE user_id = ?';
        $params = [$user_id];
        
        if (!$include_deleted) {
            $query .= ' AND is_deleted = 0';
        }
        
        $query .= ' ORDER BY created_at ASC';
        
        $stm = $this->_db->prepare($query);
        $stm->execute($params);
        return $stm->fetchAll();
    }
    
    /**
     * Get messages by sender type
     * @param int $user_id User ID
     * @param string $sender Sender type (user or admin)
     * @return array Array of message objects
     */
    public function getBySender($user_id, $sender) {
        if (!in_array($sender, ['user', 'admin'])) {
            return [];
        }
        
        $stm = $this->_db->prepare('
            SELECT * FROM chat_messages 
            WHERE user_id = ? AND sender = ? AND is_deleted = 0 
            ORDER BY created_at ASC
        ');
        $stm->execute([$user_id, $sender]);
        return $stm->fetchAll();
    }
    
    /**
     * Get messages within date range
     * @param int $user_id User ID
     * @param string $start_date Start date (YYYY-MM-DD)
     * @param string $end_date End date (YYYY-MM-DD)
     * @return array Array of message objects
     */
    public function getByDateRange($user_id, $start_date, $end_date) {
        $stm = $this->_db->prepare('
            SELECT * FROM chat_messages 
            WHERE user_id = ? AND is_deleted = 0 AND DATE(created_at) BETWEEN ? AND ? 
            ORDER BY created_at ASC
        ');
        $stm->execute([$user_id, $start_date, $end_date]);
        return $stm->fetchAll();
    }
}
?>
