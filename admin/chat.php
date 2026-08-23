<?php
include '../base.php';

auth('admin', 'staff');

$_title = 'Support Chat';
include '../head.php';

$stm = $_db->query("SELECT u.user_id, u.name, MAX(cm.id) AS last_message_id, MAX(cm.created_at) AS last_timestamp,
    COUNT(*) FILTER (WHERE cm.sender = 'user' AND cm.is_read = FALSE) AS unread_count
    FROM chat_messages cm JOIN \"user\" u ON u.user_id = cm.user_id
    WHERE u.role = 'student' AND COALESCE(cm.is_deleted, FALSE) = FALSE
    GROUP BY u.user_id, u.name ORDER BY last_message_id DESC");
$students = $stm->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.chat-container {
    display: flex;
    height: calc(100vh - 280px);
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    min-height: 500px;
    margin: 20px auto;
}

.students-list {
    width: 300px;
    border-right: 1px solid #e5e5e5;
    overflow-y: auto;
    flex-shrink: 0;
    background: white;
}

.student-item {
    padding: 12px 15px;
    border-bottom: 1px solid #f0f0f0;
    cursor: pointer;
    transition: background 0.2s ease;
    display: flex;
    gap: 12px;
    align-items: center;
}

.student-item:hover {
    background: #f5f5f5;
}

.student-item.active {
    background: #f0f0f0;
    border-left: 3px solid #d4af37;
    padding-left: 12px;
}

.student-avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: #d4af37;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    color: white;
    flex-shrink: 0;
    font-size: 18px;
}

.student-info {
    flex: 1;
    min-width: 0;
}

.student-name {
    font-weight: 600;
    color: #000;
    font-size: 14px;
    margin-bottom: 4px;
}

.student-preview {
    font-size: 12px;
    color: #999;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.student-unread {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #25d366;
    color: white;
    border-radius: 50%;
    min-width: 20px;
    height: 20px;
    font-size: 11px;
    font-weight: bold;
    flex-shrink: 0;
}

.no-students {
    padding: 30px 20px;
    text-align: center;
    color: #999;
}

.chat-messages-section {
    flex: 1;
    display: flex;
    flex-direction: column;
    background: #fff;
    min-width: 0;
    min-height: 0;
}

#chat-content {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-height: 0;
}

.chat-header {
    padding: 15px 20px;
    border-bottom: 1px solid #e5e5e5;
    flex-shrink: 0;
    background: white;
}

.chat-header h2 {
    margin: 0;
    font-size: 16px;
    font-weight: 600;
    color: #000;
}

.chat-header p {
    margin: 4px 0 0 0;
    font-size: 12px;
    color: #999;
}

#chat-messages {
    flex: 1;
    overflow-y: auto;
    min-height: 0;
    padding: 15px 20px;
    background: white;
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.empty-chat {
    display: flex;
    align-items: center;
    justify-content: center;
    height: 100%;
    color: #999;
    font-size: 14px;
}

.message {
    display: flex;
    margin-bottom: 8px;
    animation: fadeIn 0.2s ease-in;
}

.message.admin {
    justify-content: flex-start;
}

.message.student {
    justify-content: flex-end;
}

.message-bubble {
    max-width: 65%;
    padding: 10px 14px;
    border-radius: 8px;
    word-wrap: break-word;
    word-break: break-word;
    line-height: 1.4;
    font-size: 14px;
}

.message.admin .message-bubble {
    background: #e3f2fd;
    color: #000;
}

.message.student .message-bubble {
    background: #d4af37;
    color: #000;
}

.message-time {
    font-size: 11px;
    color: #999;
    margin-top: 3px;
    padding: 0 5px;
}

.message img,
.message-bubble img {
    max-width: 100%;
    max-height: 180px;
    border-radius: 6px;
    margin-bottom: 4px;
    display: block;
    object-fit: cover;
}

.message-file {
    background: rgba(0, 0, 0, 0.05);
    padding: 10px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 4px;
}

.message-file-icon {
    font-size: 20px;
}

.message-file-info {
    flex: 1;
    min-width: 0;
}

.message-file-name {
    font-weight: 600;
    font-size: 12px;
    word-break: break-all;
}

.message-file-size {
    font-size: 11px;
    color: #999;
}

.message-file-download {
    text-decoration: none;
    color: #0d47a1;
    font-weight: 600;
}

.chat-input-section {
    padding: 15px 20px;
    border-top: 1px solid #e5e5e5;
    background: white;
    flex-shrink: 0;
}

#attachment-preview {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 10px;
}

.attachment-item {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #f0f0f0;
    padding: 6px 10px;
    border-radius: 4px;
    font-size: 12px;
}

.attachment-item span {
    max-width: 100px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.remove-attachment {
    background: none;
    border: none;
    color: #999;
    cursor: pointer;
    font-size: 14px;
    padding: 0;
    margin-left: 4px;
}

.input-group {
    display: flex;
    gap: 8px;
    align-items: flex-end;
}

#message {
    flex: 1;
    padding: 10px 14px;
    border: 1px solid #ddd;
    border-radius: 20px;
    font-size: 14px;
    font-family: inherit;
    resize: none;
    min-height: 40px;
    max-height: 100px;
}

#message:focus {
    outline: none;
    border-color: #d4af37;
    box-shadow: 0 0 0 2px rgba(212, 175, 55, 0.1);
}

#send-button {
    padding: 10px 20px;
    background: #d4af37;
    color: #000;
    border: none;
    border-radius: 20px;
    font-weight: 600;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.2s ease;
    flex-shrink: 0;
}

#send-button:hover {
    background: #c9a028;
}

#send-button:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

.file-input-label {
    padding: 10px 15px;
    background: #f0f0f0;
    color: #666;
    border: none;
    border-radius: 20px;
    cursor: pointer;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    flex-shrink: 0;
}

.file-input-label:hover {
    background: #e0e0e0;
}

.file-input-label input {
    display: none;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(5px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (max-width: 768px) {
    .chat-container {
        flex-direction: column;
    }

    .students-list {
        width: 100%;
        border-right: none;
        border-bottom: 1px solid #e5e5e5;
        max-height: 150px;
    }

    .message-bubble {
        max-width: 85%;
    }
}

body {
    background: #f4f6f8;
}

.chat-container {
    border: 1px solid #e5e9ef;
    border-radius: 16px;
    box-shadow: 0 14px 40px rgba(28, 39, 53, 0.08);
    background: #fbfcfd;
}

.students-list {
    background: #fff;
}

.student-item {
    padding: 15px 18px;
}

.student-item.active {
    background: #f4f7f9;
    border-left-color: #d4af37;
}

.chat-header {
    padding: 22px 26px;
    background: #17212b;
    border-bottom: 0;
}

.chat-header h2 {
    color: #fff;
    font-size: 18px;
}

.chat-header p {
    color: #aebbc8;
}

#chat-messages {
    padding: 24px 26px;
    background: #f8fafb;
    gap: 8px;
}

.message-bubble {
    width: fit-content;
    padding: 12px 16px;
    border-radius: 16px;
    box-shadow: 0 2px 6px rgba(28, 39, 53, 0.06);
}

.message.admin .message-bubble {
    background: #d4af37;
}

.message.student .message-bubble {
    background: #fff;
    border: 1px solid #e3e8ee;
}

.chat-input-section {
    padding: 18px 22px 22px;
    background: #fff;
}

#message {
    border-color: #d9e0e7;
    background: #f8fafb;
}

#send-button {
    padding: 11px 22px;
    background: #17212b;
    color: #fff;
}

#send-button:hover {
    background: #263746;
}

.file-input-label {
    background: #eef2f5;
    color: #526171;
}

.chat-container {
    width: min(1180px, calc(100% - 32px));
    min-height: 620px;
    margin: 28px auto;
}

.chat-messages-section {
    min-width: 0;
}

.message-bubble,
.message-bubble * {
    color: #111820 !important;
}

.message-bubble {
    max-width: min(70%, 560px);
    line-height: 1.55;
}

.message-time {
    color: #71808f;
}

#message {
    color: #111820;
    min-height: 46px;
}

#message::placeholder {
    color: #84909c;
}

.empty-chat,
.no-students {
    color: #71808f;
}
</style>

<div class="chat-container">
    <div class="students-list" id="students-list">
        <?php if (count($students) > 0): ?>
            <?php foreach ($students as $student): ?>
                <div class="student-item" onclick="loadStudentChat(<?= $student['user_id'] ?>)" data-user-id="<?= $student['user_id'] ?>">
                    <div class="student-avatar"><?= strtoupper(substr($student['name'], 0, 1)) ?></div>
                    <div class="student-info">
                        <div class="student-name"><?= htmlspecialchars($student['name']) ?></div>
                        <div class="student-preview"><?= date('M d, H:i', strtotime($student['last_timestamp'] ?? 'now')) ?></div>
                    </div>
                    <?php if ($student['unread_count'] > 0): ?>
                        <div class="student-unread"><?= $student['unread_count'] ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="no-students">No conversations yet</div>
        <?php endif; ?>
    </div>

    <div class="chat-messages-section">
        <div id="chat-content">
            <div class="empty-chat">Select a student to view messages</div>
        </div>
    </div>
</div>

<script>
let currentUserId = null;
let currentSelectedFiles = [];
let lastMessageId = 0;

function escapeHtml(text) {
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return text.replace(/[&<>"']/g, m => map[m]);
}

function loadStudentChat(userId) {
    currentUserId = userId;
    document.querySelectorAll('.student-item').forEach(el => el.classList.remove('active'));
    const selectedStudent = document.querySelector(`[data-user-id="${userId}"]`);
    if (selectedStudent) selectedStudent.classList.add('active');
    
    fetch(`/api/chat.php?action=messages&user_id=${userId}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const studentName = selectedStudent?.querySelector('.student-name')?.textContent || 'Student';
                renderChatUI(studentName, userId, data.messages || []);
            }
        })
        .catch(err => console.error('Error:', err));
}

function renderChatUI(studentName, userId, messages) {
    currentSelectedFiles = [];
    
    const messagesHtml = messages.map(msg => {
        let content = '';
        
        if (msg.message) {
            content += escapeHtml(msg.message);
        }
        
        if (msg.file_data) {
            try {
                const files = typeof msg.file_data === 'string' ? JSON.parse(msg.file_data) : msg.file_data;
                if (Array.isArray(files) && files.length > 0) {
                    files.forEach(file => {
                        const ext = file.name.split('.').pop().toLowerCase();
                        if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)) {
                            content += `<img src="${escapeHtml(file.url)}" alt="${escapeHtml(file.name)}">`;
                        } else {
                            content += `<div class="message-file">
                                <span class="message-file-icon">📄</span>
                                <div class="message-file-info">
                                    <div class="message-file-name">${escapeHtml(file.name)}</div>
                                    <div class="message-file-size">${(file.size / 1024).toFixed(1)} KB</div>
                                </div>
                                <a href="${escapeHtml(file.url)}" download class="message-file-download">⬇</a>
                            </div>`;
                        }
                    });
                }
            } catch (e) {
                console.error('Error parsing files:', e);
            }
        }
        
        lastMessageId = Math.max(lastMessageId, Number(msg.id));
        return `
            <div class="message ${msg.sender}">
                <div>
                    <div class="message-bubble">${content}</div>
                    <div class="message-time">${new Date(msg.created_at).toLocaleString()}</div>
                </div>
            </div>
        `;
    }).join('');
    
    const html = `
        <div class="chat-header">
            <h2>${escapeHtml(studentName)}</h2>
            <p>Student ID: ${userId}</p>
        </div>
        <div id="chat-messages">
            ${messages.length === 0 ? '<div class="empty-chat">No messages yet</div>' : messagesHtml}
        </div>
        <div class="chat-input-section">
            <div id="attachment-preview"></div>
            <div class="input-group">
                <textarea id="message" placeholder="Type a message..." rows="1"></textarea>
                <label for="file-upload" class="file-input-label">📎</label>
                <input type="file" id="file-upload" accept="image/*,application/pdf,text/plain,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
                <button id="send-button" onclick="sendMessage(${userId})">Send</button>
            </div>
        </div>
    `;
    
    document.getElementById('chat-content').innerHTML = html;
    
    const chatMessages = document.getElementById('chat-messages');
    if (messages.length > 0) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
    
    document.getElementById('message').focus();
    setupFileUpload();
}

function pollSelectedChat() {
    if (!currentUserId) return;
    fetch(`/api/chat.php?action=messages&user_id=${currentUserId}&since_id=${lastMessageId}`)
        .then(response => response.json())
        .then(data => {
            if (!data.success || !data.messages.length) return;
            const messages = document.getElementById('chat-messages');
            const isAtBottom = messages.scrollHeight - messages.scrollTop - messages.clientHeight < 50;
            const selectedStudent = document.querySelector(`[data-user-id="${currentUserId}"]`);
            const studentName = selectedStudent?.querySelector('.student-name')?.textContent || 'Student';
            const existing = messages.querySelector('.empty-chat');
            if (existing) existing.remove();
            data.messages.forEach(msg => messages.insertAdjacentHTML('beforeend', messageHtml(msg)));
            if (isAtBottom) messages.scrollTop = messages.scrollHeight;
        })
        .catch(error => console.error('Chat polling failed:', error));
}

function messageHtml(msg) {
    let content = msg.message ? `<div class="message-bubble">${escapeHtml(msg.message)}</div>` : '';
    if (msg.file_data) {
        try {
            const files = typeof msg.file_data === 'string' ? JSON.parse(msg.file_data) : msg.file_data;
            files.forEach(file => {
                const ext = file.name.split('.').pop().toLowerCase();
                content += ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext)
                    ? `<img src="${escapeHtml(file.url)}" alt="${escapeHtml(file.name)}">`
                    : `<div class="message-file"><span class="message-file-icon">📄</span><div class="message-file-info"><div class="message-file-name">${escapeHtml(file.name)}</div><div class="message-file-size">${(file.size / 1024).toFixed(1)} KB</div></div><a href="${escapeHtml(file.url)}" download class="message-file-download">⬇</a></div>`;
            });
        } catch (error) { console.error('Error parsing files:', error); }
    }
    lastMessageId = Math.max(lastMessageId, Number(msg.id));
    return `<div class="message ${msg.sender}"><div>${content}<div class="message-time">${new Date(msg.created_at).toLocaleString()}</div></div></div>`;
}

function refreshConversations() {
    fetch('/api/chat.php?action=conversations')
        .then(response => response.json())
        .then(data => {
            if (!data.success) return;
            const list = document.getElementById('students-list');
            list.innerHTML = data.conversations.length ? data.conversations.map(student => `
                <div class="student-item${Number(student.user_id) === currentUserId ? ' active' : ''}" onclick="loadStudentChat(${Number(student.user_id)})" data-user-id="${Number(student.user_id)}">
                    <div class="student-avatar">${escapeHtml(student.name).charAt(0).toUpperCase()}</div>
                    <div class="student-info"><div class="student-name">${escapeHtml(student.name)}</div><div class="student-preview">${new Date(student.last_timestamp).toLocaleString()}</div></div>
                    ${Number(student.unread_count) ? `<div class="student-unread">${Number(student.unread_count)}</div>` : ''}
                </div>`).join('') : '<div class="no-students">No conversations yet</div>';
        })
        .catch(error => console.error('Conversation polling failed:', error));
}

setInterval(pollSelectedChat, 2000);
setInterval(refreshConversations, 5000);

function setupFileUpload() {
    const fileUpload = document.getElementById('file-upload');
    const attachmentPreview = document.getElementById('attachment-preview');
    
    fileUpload.addEventListener('change', (e) => {
        const files = e.target.files;
        if (!files.length) return;
        
        const maxSize = 2 * 1024 * 1024;
        
        for (let i = 0; i < files.length; i++) {
            const file = files[i];
            
            if (file.size > maxSize) {
                alert(`File exceeds 2MB limit`);
                continue;
            }
            
            currentSelectedFiles.push(file);
            
            const item = document.createElement('div');
            item.className = 'attachment-item';
            item.innerHTML = `
                <span>${escapeHtml(file.name)}</span>
                <button type="button" class="remove-attachment" data-index="${currentSelectedFiles.length - 1}">×</button>
            `;
            
            item.querySelector('.remove-attachment').addEventListener('click', (e) => {
                e.preventDefault();
                const idx = parseInt(e.target.getAttribute('data-index'));
                currentSelectedFiles.splice(idx, 1);
                item.remove();
            });
            
            attachmentPreview.appendChild(item);
        }
        
        fileUpload.value = '';
    });
}

function sendMessage(userId) {
    const message = document.getElementById('message').value.trim();
    const isAtBottom = document.getElementById('chat-messages').scrollHeight - document.getElementById('chat-messages').scrollTop - document.getElementById('chat-messages').clientHeight < 50;
    
    if (!message && currentSelectedFiles.length === 0) return;
    
    document.getElementById('send-button').disabled = true;
    
    const formData = new FormData();
    formData.append('action', 'send');
    formData.append('message', message);
    formData.append('sender', 'admin');
    formData.append('user_id', userId);
    
    currentSelectedFiles.forEach(file => {
        formData.append('files[]', file);
    });
    
    fetch('/api/chat.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            loadStudentChat(userId);
            if (isAtBottom) {
                setTimeout(() => {
                    const cm = document.getElementById('chat-messages');
                    cm.scrollTop = cm.scrollHeight;
                }, 50);
            }
        } else {
            alert(data.error || 'Failed to send message');
        }
        document.getElementById('send-button').disabled = false;
    })
    .catch(err => {
        console.error('Error:', err);
        alert(data.error || 'Failed to send message');
        document.getElementById('send-button').disabled = false;
    });
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey && e.ctrlKey && currentUserId) {
        e.preventDefault();
        sendMessage(currentUserId);
    }
});
</script>

<?php include '../foot.php'; ?>
