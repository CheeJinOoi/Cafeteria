<?php
include '../base.php';

header('Content-Type: application/json');

if (!$_user || $_user->role !== 'student') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
$notification_id = $data['notification_id'] ?? null;

if (!$notification_id) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing notification_id']);
    exit;
}

$stm = $_db->prepare('UPDATE `notifications` SET is_read = 1 WHERE notification_id = ? AND user_id = ?');
$stm->execute([$notification_id, $_user->user_id]);

$countStm = $_db->prepare('SELECT COUNT(*) as cnt FROM `notifications` WHERE user_id = ? AND is_read = 0');
$countStm->execute([$_user->user_id]);
$countRow = $countStm->fetch();
$unread_count = $countRow?->cnt ?? 0;

echo json_encode([
    'success' => true,
    'unread_count' => $unread_count
]);
