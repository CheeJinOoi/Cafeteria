<?php
include '../base.php';

header('Content-Type: application/json');

if (!$_user || $_user->role !== 'student') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$stm = $_db->prepare('
    SELECT notification_id AS id, message, timestamp, is_read
    FROM notifications
    WHERE user_id = ?
    ORDER BY timestamp DESC
    LIMIT 50
');
$stm->execute([$_user->user_id]);
$notifications = $stm->fetchAll();

echo json_encode([
    'notifications' => $notifications ?: []
]);
