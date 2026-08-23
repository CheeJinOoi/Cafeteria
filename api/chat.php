<?php
require_once __DIR__ . '/../base.php';

auth();
header('Content-Type: application/json; charset=utf-8');

function chat_response($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function chat_user_id() {
    global $_user;
    return (int) ($_user->user_id ?? $_SESSION['user_id'] ?? 0);
}

function chat_is_staff() {
    global $_user;
    return in_array($_user->role ?? '', ['admin', 'staff'], true);
}

function chat_payload() {
    if (!empty($_POST) || !empty($_FILES)) {
        return $_POST;
    }

    $payload = json_decode(file_get_contents('php://input'), true);
    return is_array($payload) ? $payload : [];
}

function chat_messages($user_id, $since_id = 0) {
    global $_db;
    $query = 'SELECT * FROM chat_messages WHERE user_id = ? AND COALESCE(is_deleted, FALSE) = FALSE';
    $params = [$user_id];

    if ($since_id > 0) {
        $query .= ' AND id > ?';
        $params[] = $since_id;
    }

    $query .= ' ORDER BY id ASC';
    $stm = $_db->prepare($query);
    $stm->execute($params);
    return $stm->fetchAll(PDO::FETCH_ASSOC);
}

function chat_uploads() {
    $files_info = [];
    if (empty($_FILES['files'])) {
        return $files_info;
    }

    $upload_dir = __DIR__ . '/../uploads/chat';
    if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true)) {
        chat_response(['error' => 'Unable to create upload directory'], 500);
    }

    $files = $_FILES['files'];
    $names = is_array($files['name']) ? $files['name'] : [$files['name']];
    $tmp_names = is_array($files['tmp_name']) ? $files['tmp_name'] : [$files['tmp_name']];
    $types = is_array($files['type']) ? $files['type'] : [$files['type']];
    $sizes = is_array($files['size']) ? $files['size'] : [$files['size']];

    foreach ($names as $index => $name) {
        if ($sizes[$index] > 2 * 1024 * 1024 || !is_uploaded_file($tmp_names[$index])) {
            continue;
        }

        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $filename = bin2hex(random_bytes(16)) . ($extension ? '.' . $extension : '');
        if (!move_uploaded_file($tmp_names[$index], $upload_dir . '/' . $filename)) {
            continue;
        }

        $files_info[] = [
            'name' => basename($name),
            'type' => $types[$index],
            'size' => (int) $sizes[$index],
            'url' => '/uploads/chat/' . $filename,
        ];
    }

    return $files_info;
}

$payload = chat_payload();
$action = $_GET['action'] ?? $payload['action'] ?? 'messages';

if ($action === 'messages') {
    $requested_user_id = (int) ($_GET['user_id'] ?? $payload['user_id'] ?? 0);
    $user_id = chat_is_staff() ? $requested_user_id : chat_user_id();
    if ($user_id < 1) {
        chat_response(['error' => 'A valid conversation is required'], 400);
    }

    $since_id = max(0, (int) ($_GET['since_id'] ?? $payload['since_id'] ?? 0));
    $messages = chat_messages($user_id, $since_id);

    if (!chat_is_staff()) {
        $stm = $_db->prepare("UPDATE chat_messages SET is_read = TRUE WHERE user_id = ? AND sender = 'admin' AND is_read = FALSE");
        $stm->execute([$user_id]);
    } else {
        $stm = $_db->prepare("UPDATE chat_messages SET is_read = TRUE WHERE user_id = ? AND sender = 'user' AND is_read = FALSE");
        $stm->execute([$user_id]);
    }

    chat_response(['success' => true, 'messages' => $messages]);
}

if ($action === 'conversations' && chat_is_staff()) {
    $stm = $_db->query("SELECT u.user_id, u.name, MAX(cm.id) AS last_message_id, MAX(cm.created_at) AS last_timestamp,
        COUNT(*) FILTER (WHERE cm.sender = 'user' AND cm.is_read = FALSE) AS unread_count
        FROM chat_messages cm JOIN \"user\" u ON u.user_id = cm.user_id
        WHERE u.role = 'student' AND COALESCE(cm.is_deleted, FALSE) = FALSE
        GROUP BY u.user_id, u.name ORDER BY last_message_id DESC");
    chat_response(['success' => true, 'conversations' => $stm->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'send') {
    $sender = chat_is_staff() ? 'admin' : 'user';
    $user_id = chat_is_staff() ? (int) ($payload['user_id'] ?? 0) : chat_user_id();
    $message = trim((string) ($payload['message'] ?? ''));
    $files = chat_uploads();

    if ($user_id < 1 || ($message === '' && !$files)) {
        chat_response(['error' => 'Message or attachment is required'], 400);
    }

    $stm = $_db->prepare('INSERT INTO chat_messages (user_id, message, sender, file_data, is_read) VALUES (?, ?, ?, ?, FALSE) RETURNING id');
    $stm->execute([$user_id, $message, $sender, $files ? json_encode($files) : null]);
    chat_response(['success' => true, 'message' => $_db->query('SELECT * FROM chat_messages WHERE id = ' . (int) $stm->fetchColumn())->fetch(PDO::FETCH_ASSOC)]);
}

chat_response(['error' => 'Invalid chat action'], 400);