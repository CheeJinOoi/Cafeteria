<?php
include '../base.php';

// Ensure the user is authenticated
auth();
$user_id = $_user->user_id ?? null;

// For debugging
$log_dir = "../logs";
if (!is_dir($log_dir)) {
    mkdir($log_dir, 0777, true);
}
$log_file = fopen("$log_dir/user_chat_debug.log", "a");
fwrite($log_file, date('Y-m-d H:i:s') . " - User chatHandle.php accessed\n");

// Check if this is a file upload (multipart/form-data) or regular JSON request
if (!empty($_FILES)) {
    $action = $_POST['action'] ?? null;
    $data = $_POST;
    
    // Log file upload details
    fwrite($log_file, "File upload detected. FILES: " . json_encode($_FILES) . "\n");
    fwrite($log_file, "POST data: " . json_encode($_POST) . "\n");
} else {
    $data = json_decode(file_get_contents('php://input'), true);
    $action = $data['action'] ?? null;
}

// Log the request data
fwrite($log_file, "Action: " . $action . "\n");
fwrite($log_file, "Data: " . json_encode($data) . "\n");
fwrite($log_file, "User ID from session: " . $user_id . "\n");

if ($action === 'send') {
    $message = $data['message'] ?? '';
    $sender = $data['sender'] ?? 'user';
    $target_user_id = $user_id;
    
    // Create uploads directory if it doesn't exist
    $upload_dir = "../uploads/chat";
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // Log the send action details
    fwrite($log_file, "Send action - Message: $message, Sender: $sender, Target User ID: $target_user_id\n");

    // Process file uploads if any
    $files_info = [];
    if (!empty($_FILES['files'])) {
        $files = $_FILES['files'];
        
        // Log file upload information
        fwrite($log_file, "Files received: " . json_encode($files) . "\n");
        
        // Create uploads directory if it doesn't exist
        if (!is_dir($upload_dir)) {
            if (!mkdir($upload_dir, 0777, true)) {
                fwrite($log_file, "Failed to create directory: $upload_dir\n");
            } else {
                fwrite($log_file, "Created directory: $upload_dir\n");
            }
        }
        
        // Check if it's a single file or multiple files
        if (is_array($files['name'])) {
            // Multiple files
            for ($i = 0; $i < count($files['name']); $i++) {
                // Check file size (max 2MB)
                if ($files['size'][$i] > 2 * 1024 * 1024) {
                    fwrite($log_file, "File too large: " . $files['name'][$i] . " - " . $files['size'][$i] . " bytes\n");
                    continue;
                }
                
                // Generate a unique filename
                $file_extension = pathinfo($files['name'][$i], PATHINFO_EXTENSION);
                $unique_filename = uniqid() . '_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . '/' . $unique_filename;
                
                fwrite($log_file, "Attempting to upload file to: $upload_path\n");
                
                // Move the uploaded file
                if (move_uploaded_file($files['tmp_name'][$i], $upload_path)) {
                    // Store file information
                    $file_info = [
                        'name' => $files['name'][$i],
                        'type' => $files['type'][$i],
                        'size' => $files['size'][$i],
                        'url' => '/uploads/chat/' . $unique_filename
                    ];
                    $files_info[] = $file_info;
                    
                    fwrite($log_file, "File uploaded successfully: " . json_encode($file_info) . "\n");
                } else {
                    fwrite($log_file, "Failed to upload file: " . $files['name'][$i] . " - Error: " . error_get_last()['message'] . "\n");
                }
            }
        } else {
            // Single file
            // Check file size (max 2MB)
            if ($files['size'] > 2 * 1024 * 1024) {
                fwrite($log_file, "File too large: " . $files['name'] . " - " . $files['size'] . " bytes\n");
            } else {
                // Generate a unique filename
                $file_extension = pathinfo($files['name'], PATHINFO_EXTENSION);
                $unique_filename = uniqid() . '_' . time() . '.' . $file_extension;
                $upload_path = $upload_dir . '/' . $unique_filename;
                
                fwrite($log_file, "Attempting to upload file to: $upload_path\n");
                
                // Move the uploaded file
                if (move_uploaded_file($files['tmp_name'], $upload_path)) {
                    // Store file information
                    $file_info = [
                        'name' => $files['name'],
                        'type' => $files['type'],
                        'size' => $files['size'],
                        'url' => '/uploads/chat/' . $unique_filename
                    ];
                    $files_info[] = $file_info;
                    
                    fwrite($log_file, "File uploaded successfully: " . json_encode($file_info) . "\n");
                } else {
                    fwrite($log_file, "Failed to upload file: " . $files['name'] . " - Error: " . error_get_last()['message'] . "\n");
                }
            }
        }
    }

    if (($message || !empty($files_info)) && $sender && $target_user_id) {
        try {
            // Check if is_read column exists
            $result = $_db->query("SHOW COLUMNS FROM `chat_messages` LIKE 'is_read'");
            $is_read_exists = $result->rowCount() > 0;
            
            // Check if file_data column exists
            $result2 = $_db->query("SHOW COLUMNS FROM `chat_messages` LIKE 'file_data'");
            $file_data_exists = $result2->rowCount() > 0;
            
            $file_data = !empty($files_info) ? json_encode($files_info) : null;
            
            // Save the message to the database with appropriate columns
            if ($is_read_exists && $file_data_exists) {
                $stm = $_db->prepare('INSERT INTO chat_messages (user_id, message, sender, file_data, is_read) VALUES (?, ?, ?, ?, 0)');
                $stm->execute([$target_user_id, $message, $sender, $file_data]);
            } elseif ($file_data_exists) {
                $stm = $_db->prepare('INSERT INTO chat_messages (user_id, message, sender, file_data) VALUES (?, ?, ?, ?)');
                $stm->execute([$target_user_id, $message, $sender, $file_data]);
            } else {
                $stm = $_db->prepare('INSERT INTO chat_messages (user_id, message, sender) VALUES (?, ?, ?)');
                $stm->execute([$target_user_id, $message, $sender]);
            }
            $message_id = $_db->lastInsertId();
            
            // Log success
            fwrite($log_file, "Message saved successfully to database with ID: $message_id\n");
            
            echo json_encode([
                'success' => true, 
                'message_id' => $message_id,
                'files' => $files_info
            ]);
            exit;
        } catch (Exception $e) {
            // Log database error
            fwrite($log_file, "Database error: " . $e->getMessage() . "\n");
            
            http_response_code(500);
            echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    } else {
        // Log validation error
        fwrite($log_file, "Invalid send request - Missing required fields\n");
        
        http_response_code(400);
        echo json_encode(['error' => 'Invalid send request']);
        exit;
    }
}

if ($action === 'delete') {
    $message_id = $data['message_id'] ?? null;
    $delete_type = $data['delete_type'] ?? 'self'; // 'self' or 'all'
    
    // Log the delete action details
    fwrite($log_file, "Delete action - Message ID: $message_id, Type: $delete_type\n");
    
    if ($message_id) {
        try {
            // Check if is_deleted column exists
            $result = $_db->query("SHOW COLUMNS FROM `chat_messages` LIKE 'is_deleted'");
            $is_deleted_exists = $result->rowCount() > 0;
            
            if ($delete_type === 'all') {
                // For "delete for everyone", we mark the message as deleted but keep it in the database
                if ($is_deleted_exists) {
                    $stm = $_db->prepare('UPDATE chat_messages SET message = "[Message deleted]", is_deleted = 1 
                                         WHERE id = ? AND user_id = ? AND sender = "user"');
                } else {
                    $stm = $_db->prepare('UPDATE chat_messages SET message = "[Message deleted]" 
                                         WHERE id = ? AND user_id = ? AND sender = "user"');
                }
                $stm->execute([$message_id, $user_id]);
            } else {
                // For "delete for me", we just delete it from the database
                $stm = $_db->prepare('DELETE FROM chat_messages WHERE id = ? AND user_id = ? AND sender = "user"');
                $stm->execute([$message_id, $user_id]);
            }
            
            if ($stm->rowCount() > 0) {
                // Log success
                fwrite($log_file, "Message " . ($delete_type === 'all' ? "marked as deleted" : "deleted") . " successfully\n");
                
                echo json_encode(['success' => true]);
            } else {
                // Log failure
                fwrite($log_file, "Message deletion failed - No matching message or not authorized\n");
                
                http_response_code(403);
                echo json_encode(['error' => 'Not authorized to delete this message']);
            }
            exit;
        } catch (Exception $e) {
            // Log database error
            fwrite($log_file, "Database error during deletion: " . $e->getMessage() . "\n");
            
            http_response_code(500);
            echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
            exit;
        }
    } else {
        // Log validation error
        fwrite($log_file, "Invalid delete request - Missing message_id\n");
        
        http_response_code(400);
        echo json_encode(['error' => 'Invalid delete request']);
        exit;
    }
}

if ($action === 'load') {
    $target_user_id = $data['user_id'] ?? $user_id;

    if ($target_user_id) {
        // Check if is_deleted column exists
        $result = $_db->query("SHOW COLUMNS FROM `chat_messages` LIKE 'is_deleted'");
        $is_deleted_exists = $result->rowCount() > 0;
        
        // Retrieve chat history for the user
        if ($is_deleted_exists) {
            // If is_deleted column exists, include it in the query
            $stm = $_db->prepare('SELECT * FROM chat_messages WHERE user_id = ? ORDER BY created_at ASC');
        } else {
            // If is_deleted column doesn't exist, use the original query
            $stm = $_db->prepare('SELECT * FROM chat_messages WHERE user_id = ? ORDER BY created_at ASC');
        }
        $stm->execute([$target_user_id]);
        $messages = $stm->fetchAll(PDO::FETCH_ASSOC);
        
        // Process file attachments
        foreach ($messages as &$message) {
            if (!empty($message['file_data'])) {
                $files = json_decode($message['file_data'], true);
                $message['files'] = $files;
                
                // Log file data for debugging
                fwrite($log_file, "Message ID: " . $message['id'] . " has file_data: " . $message['file_data'] . "\n");
                fwrite($log_file, "Parsed files: " . json_encode($files) . "\n");
            }
        }

        echo json_encode(['messages' => $messages]);
        exit;
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid load request']);
        exit;
    }
}

http_response_code(400);
echo json_encode(['error' => 'Invalid request']);
fclose($log_file);
exit;