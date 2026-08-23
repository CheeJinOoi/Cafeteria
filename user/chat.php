<?php
include '../base.php';
auth('student');
$_title = 'Support Chat';
include '../head.php';

$stm = $_db->prepare('SELECT * FROM chat_messages WHERE user_id = ? ORDER BY created_at ASC');
$stm->execute([$_user->user_id]);
$messages = $stm->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.chat-container {
    display: flex;
    flex-direction: column;
    height: calc(100vh - 280px);
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    min-height: 500px;
    margin: 20px auto;
    max-width: 800px;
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

.message.user {
    justify-content: flex-end;
}

.message.admin {
    justify-content: flex-start;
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

.message.user .message-bubble {
    background: #d4af37;
    color: #000;
}

.message.admin .message-bubble {
    background: #e3f2fd;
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

#chat-input-container {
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

#chat-input {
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

#chat-input:focus {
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
        max-width: 100%;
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

.chat-header {
    padding: 22px 26px;
    background: #17212b;
    border-bottom: 0;
}

.chat-header h2 {
    color: #fff;
    font-size: 18px;
    letter-spacing: .01em;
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
    padding: 12px 16px;
    border-radius: 16px;
    box-shadow: 0 2px 6px rgba(28, 39, 53, 0.06);
}

.message.user .message-bubble {
    background: #d4af37;
}

.message.admin .message-bubble {
    background: #fff;
    border: 1px solid #e3e8ee;
}

#chat-input-container {
    padding: 18px 22px 22px;
    background: #fff;
}

#chat-input {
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
    width: min(960px, calc(100% - 32px));
    min-height: 620px;
    margin: 28px auto;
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

#chat-input {
    color: #111820;
    min-height: 46px;
}

#chat-input::placeholder {
    color: #84909c;
}

.empty-chat {
    color: #71808f;
}
</style>

<div class="chat-container">
    <div class="chat-header">
        <h2>💬 Support Chat</h2>
        <p>Chat with TAR UMT Cafeteria Support Team</p>
    </div>

    <div id="chat-messages">
        <?php if (count($messages) > 0): ?>
            <?php foreach ($messages as $msg): ?>
                <div class="message <?= $msg['sender'] ?>">
                    <div>
                        <?php if (!empty($msg['message'])): ?>
                            <div class="message-bubble"><?= htmlspecialchars($msg['message']) ?></div>
                        <?php endif; ?>
                        
                        <?php if (!empty($msg['file_data'])): ?>
                            <?php 
                                $files = json_decode($msg['file_data'], true);
                                if (is_array($files) && !empty($files)):
                                    foreach ($files as $file):
                                        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                            ?>
                                <?php if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])): ?>
                                    <img src="<?= htmlspecialchars($file['url']) ?>" alt="<?= htmlspecialchars($file['name']) ?>">
                                <?php else: ?>
                                    <div class="message-file">
                                        <span class="message-file-icon">📄</span>
                                        <div class="message-file-info">
                                            <div class="message-file-name"><?= htmlspecialchars($file['name']) ?></div>
                                            <div class="message-file-size"><?= round($file['size'] / 1024, 1) ?> KB</div>
                                        </div>
                                        <a href="<?= htmlspecialchars($file['url']) ?>" download class="message-file-download">⬇</a>
                                    </div>
                                <?php endif; ?>
                            <?php 
                                    endforeach;
                                endif;
                            ?>
                        <?php endif; ?>
                        
                        <div class="message-time"><?= date('M d, H:i', strtotime($msg['created_at'])) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-chat">No messages yet. Send a message to start!</div>
        <?php endif; ?>
    </div>

    <div id="chat-input-container">
        <div id="attachment-preview"></div>
        <div class="input-group">
            <textarea id="chat-input" placeholder="Type a message..." rows="1"></textarea>
            <label for="file-upload" class="file-input-label">📎</label>
            <input type="file" id="file-upload" accept="image/*,application/pdf,text/plain,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document">
            <button id="send-button" onclick="sendMessage()">Send</button>
        </div>
    </div>
</div>

<script>
const chatMessages = document.getElementById('chat-messages');
const chatInput = document.getElementById('chat-input');
const sendButton = document.getElementById('send-button');
const fileUpload = document.getElementById('file-upload');
const attachmentPreview = document.getElementById('attachment-preview');
let selectedFiles = [];
let lastMessageId = <?= !empty($messages) ? (int) end($messages)['id'] : 0 ?>;

function escapeHtml(text) {
    const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
    return text.replace(/[&<>"']/g, m => map[m]);
}

window.addEventListener('load', () => {
    chatMessages.scrollTop = chatMessages.scrollHeight;
    setInterval(pollMessages, 2000);
});

function messageHtml(msg) {
    let content = '';
    if (msg.message) content += `<div class="message-bubble">${escapeHtml(msg.message)}</div>`;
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
    return `<div class="message ${msg.sender}"><div>${content}<div class="message-time">${new Date(msg.created_at).toLocaleString()}</div></div></div>`;
}

function appendMessages(messages) {
    const empty = chatMessages.querySelector('.empty-chat');
    if (empty && messages.length) empty.remove();
    messages.forEach(msg => {
        chatMessages.insertAdjacentHTML('beforeend', messageHtml(msg));
        lastMessageId = Math.max(lastMessageId, Number(msg.id));
    });
}

function pollMessages() {
    fetch(`/api/chat.php?action=messages&since_id=${lastMessageId}`)
        .then(response => response.json())
        .then(data => {
            if (!data.success || !data.messages.length) return;
            const isAtBottom = chatMessages.scrollHeight - chatMessages.scrollTop - chatMessages.clientHeight < 50;
            appendMessages(data.messages);
            if (isAtBottom) chatMessages.scrollTop = chatMessages.scrollHeight;
        })
        .catch(error => console.error('Chat polling failed:', error));
}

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

        selectedFiles.push(file);

        const item = document.createElement('div');
        item.className = 'attachment-item';
        item.innerHTML = `
            <span>${escapeHtml(file.name)}</span>
            <button type="button" class="remove-attachment" data-index="${selectedFiles.length - 1}">×</button>
        `;

        item.querySelector('.remove-attachment').addEventListener('click', (e) => {
            e.preventDefault();
            const idx = parseInt(e.target.getAttribute('data-index'));
            selectedFiles.splice(idx, 1);
            item.remove();
        });

        attachmentPreview.appendChild(item);
    }

    fileUpload.value = '';
});

function sendMessage() {
    const message = chatInput.value.trim();
    const hasAttachments = selectedFiles.length > 0;
    const isAtBottom = chatMessages.scrollHeight - chatMessages.scrollTop - chatMessages.clientHeight < 50;

    if (!message && !hasAttachments) return;

    sendButton.disabled = true;

    if (hasAttachments) {
        const formData = new FormData();
        formData.append('action', 'send');
        formData.append('message', message);
        formData.append('sender', 'user');

        selectedFiles.forEach(file => {
            formData.append('files[]', file);
        });

        fetch('/api/chat.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                chatInput.value = '';
                attachmentPreview.innerHTML = '';
                selectedFiles = [];
                pollMessages();
                if (isAtBottom) {
                    setTimeout(() => {
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    }, 50);
                }
            } else {
                alert(data.error || 'Failed to send message');
            }
            sendButton.disabled = false;
        })
        .catch(err => {
            console.error('Error:', err);
            alert(data.error || 'Failed to send message');
            sendButton.disabled = false;
        });
    } else {
        fetch('/api/chat.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                action: 'send',
                message: message,
                sender: 'user'
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                chatInput.value = '';
                pollMessages();
                if (isAtBottom) {
                    setTimeout(() => {
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    }, 50);
                }
            } else {
                alert('Failed to send message');
            }
            sendButton.disabled = false;
        })
        .catch(err => {
            console.error('Error:', err);
            alert('Failed to send message');
            sendButton.disabled = false;
        });
    }
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && !e.shiftKey && e.ctrlKey && document.activeElement === chatInput) {
        e.preventDefault();
        sendMessage();
    }
});
</script>

<?php include '../foot.php'; ?>
