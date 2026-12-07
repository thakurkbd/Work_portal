<?php
/**
 * Chat — Real-time messaging
 * Robust version — works with minimal schema
 */

require_once __DIR__ . '/../config/bootstrap.php';
require_login();

$currentUserId = $_SESSION['user_id'] ?? $_SESSION['admin_id'] ?? 0;
$roomId = (int)($_GET['room'] ?? 0);

// ============================================================
// FETCH CHAT ROOMS — Safe with try/catch
// ============================================================
$rooms = [];
try {
    $stmt = $pdo->prepare("
        SELECT cr.*,
               (SELECT cm2.last_read_at 
                FROM chat_members cm2 
                WHERE cm2.room_id = cr.id AND cm2.user_id = ?) AS my_last_read,
               (SELECT COUNT(*) FROM chat_messages cm 
                WHERE cm.room_id = cr.id 
                  AND cm.user_id != ?
                  AND (cm.is_deleted = 0 OR cm.is_deleted IS NULL)
                  AND cm.created_at > COALESCE(
                      (SELECT last_read_at FROM chat_members 
                       WHERE room_id = cr.id AND user_id = ?), 
                      '1970-01-01'
                  )
               ) AS unread_count,
               (SELECT message FROM chat_messages 
                WHERE room_id = cr.id 
                  AND (is_deleted = 0 OR is_deleted IS NULL) 
                ORDER BY id DESC LIMIT 1) AS last_message,
               (SELECT created_at FROM chat_messages 
                WHERE room_id = cr.id 
                  AND (is_deleted = 0 OR is_deleted IS NULL) 
                ORDER BY id DESC LIMIT 1) AS last_message_time
        FROM chat_rooms cr
        JOIN chat_members cm ON cm.room_id = cr.id AND cm.user_id = ?
        ORDER BY COALESCE(cr.last_message_at, cr.created_at) DESC
    ");
    $stmt->execute([$currentUserId, $currentUserId, $currentUserId, $currentUserId]);
    $rooms = $stmt->fetchAll();
} catch (Exception $e) {
    error_log("Chat rooms error: " . $e->getMessage());
    $rooms = [];
}

// ============================================================
// GET OTHER USER INFO FOR DIRECT CHATS
// ============================================================
foreach ($rooms as &$r) {
    $roomType = $r['type'] ?? 'direct';

    if ($roomType === 'direct') {
        try {
            $stmt2 = $pdo->prepare("
                SELECT u.id, u.full_name, u.avatar 
                FROM chat_members cm 
                JOIN users u ON cm.user_id = u.id 
                WHERE cm.room_id = ? AND cm.user_id != ?
                LIMIT 1
            ");
            $stmt2->execute([$r['id'], $currentUserId]);
            $other = $stmt2->fetch();
            if ($other) {
                $r['display_name']   = $other['full_name'];
                $r['display_avatar'] = $other['avatar'];
                $r['other_user_id']  = $other['id'];
            } else {
                $r['display_name']   = $r['name'] ?: 'Unknown';
                $r['display_avatar'] = null;
            }
        } catch (Exception $e) {
            $r['display_name']   = $r['name'] ?: 'Unknown';
            $r['display_avatar'] = null;
        }
    } else {
        $r['display_name']   = $r['name'] ?: 'Group Chat';
        $r['display_avatar'] = $r['avatar'] ?? null;
    }
}
unset($r);

// ============================================================
// FETCH ALL USERS FOR NEW CHAT
// ============================================================
$allUsers = [];
try {
    $stmt = $pdo->prepare("
        SELECT id, full_name, avatar, designation 
        FROM users 
        WHERE is_active = 1 
          AND (deleted_at IS NULL OR deleted_at = '0000-00-00 00:00:00')
          AND id != ?
        ORDER BY full_name
    ");
    $stmt->execute([$currentUserId]);
    $allUsers = $stmt->fetchAll();
} catch (Exception $e) {
    $allUsers = [];
}

// ============================================================
// CURRENT ROOM
// ============================================================
$currentRoom = null;
if ($roomId) {
    foreach ($rooms as $r) {
        if ($r['id'] == $roomId) {
            $currentRoom = $r;
            break;
        }
    }
    // If not in list, fetch directly
    if (!$currentRoom) {
        try {
            $stmt = $pdo->prepare("
                SELECT cr.*, 
                       (SELECT u.full_name FROM chat_members cm 
                        JOIN users u ON cm.user_id = u.id 
                        WHERE cm.room_id = cr.id AND cm.user_id != ? LIMIT 1) AS other_name,
                       (SELECT u.avatar FROM chat_members cm 
                        JOIN users u ON cm.user_id = u.id 
                        WHERE cm.room_id = cr.id AND cm.user_id != ? LIMIT 1) AS other_avatar
                FROM chat_rooms cr
                JOIN chat_members cm ON cm.room_id = cr.id AND cm.user_id = ?
                WHERE cr.id = ?
            ");
            $stmt->execute([$currentUserId, $currentUserId, $currentUserId, $roomId]);
            $found = $stmt->fetch();
            if ($found) {
                $found['display_name'] = $found['other_name'] ?? $found['name'] ?? 'Chat';
                $found['display_avatar'] = $found['other_avatar'] ?? $found['avatar'] ?? null;
                $currentRoom = $found;
            }
        } catch (Exception $e) {
            $currentRoom = null;
        }
    }
}

$flashes = function_exists('get_flashes') ? get_flashes() : [];

include __DIR__ . '/../includes/header.php';
?>

<link rel="stylesheet" href="/work-portal/assets/css/admin-pages/chat.css">

<div class="chat-container">

    <!-- SIDEBAR: Chat rooms -->
    <div class="chat-sidebar">
        <div class="chat-sidebar-header">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0"><i class="bi bi-chat-dots-fill text-primary"></i> Chats</h5>
                <button class="btn btn-sm btn-primary" onclick="showNewChat()">
                    <i class="bi bi-plus-lg"></i>
                </button>
            </div>
            <div class="chat-search">
                <i class="bi bi-search"></i>
                <input type="text" placeholder="Search chats..." id="chatSearchInput" oninput="filterRooms(this.value)">
            </div>
        </div>

        <div class="chat-rooms" id="chatRoomsList">
            <?php if (empty($rooms)): ?>
                <div class="text-center py-5 text-muted small px-3">
                    <i class="bi bi-chat" style="font-size:32px;opacity:0.3;display:block;margin-bottom:8px;"></i>
                    No chats yet<br>
                    <button class="btn btn-sm btn-primary mt-2" onclick="showNewChat()">
                        Start a conversation
                    </button>
                </div>
            <?php else: foreach ($rooms as $r): ?>
                <a href="?room=<?= (int)$r['id'] ?>" 
                   class="chat-room <?= $roomId == $r['id'] ? 'active' : '' ?>"
                   data-name="<?= htmlspecialchars(strtolower($r['display_name'])) ?>">
                    <div class="position-relative">
                        <img src="<?= htmlspecialchars(get_avatar_url($r['display_avatar'], $r['display_name'])) ?>" 
                             class="chat-room-avatar">
                    </div>
                    <div class="chat-room-content">
                        <div class="chat-room-header">
                            <div class="chat-room-name"><?= htmlspecialchars($r['display_name']) ?></div>
                            <div class="chat-room-time">
                                <?= !empty($r['last_message_time']) && function_exists('time_ago') ? time_ago($r['last_message_time']) : '' ?>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <div class="chat-room-preview">
                                <?= htmlspecialchars(!empty($r['last_message']) ? substr($r['last_message'], 0, 40) : 'No messages yet') ?>
                            </div>
                            <?php if (!empty($r['unread_count']) && $r['unread_count'] > 0): ?>
                                <span class="chat-room-unread"><?= $r['unread_count'] > 99 ? '99+' : (int)$r['unread_count'] ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
            <?php endforeach; endif; ?>
        </div>
    </div>

    <!-- MAIN: Chat area -->
    <div class="chat-main">
        <?php if (!$currentRoom): ?>
            <div class="chat-empty">
                <i class="bi bi-chat-square-text" style="font-size:80px;opacity:0.3;"></i>
                <h4>Welcome to Chat</h4>
                <p class="text-muted">Select a conversation or start a new one</p>
                <button class="btn btn-primary" onclick="showNewChat()">
                    <i class="bi bi-plus-lg"></i> Start New Chat
                </button>
            </div>
        <?php else: ?>
            <div class="chat-header">
                <div class="chat-header-user">
                    <img src="<?= htmlspecialchars(get_avatar_url($currentRoom['display_avatar'], $currentRoom['display_name'])) ?>" 
                         class="rounded-circle" width="40" height="40">
                    <div>
                        <div style="font-weight:600;"><?= htmlspecialchars($currentRoom['display_name']) ?></div>
                        <small class="text-muted">
                            <?= ($currentRoom['type'] ?? 'direct') === 'direct' ? 'Direct message' : (($currentRoom['type'] ?? '') === 'department' ? 'Department chat' : 'Group chat') ?>
                        </small>
                    </div>
                </div>
                <button class="btn btn-sm btn-light" onclick="scrollToBottom()">
                    <i class="bi bi-arrow-down"></i>
                </button>
            </div>

            <div class="chat-messages" id="chatMessages">
                <div class="text-center text-muted small py-3">
                    <i class="bi bi-shield-check"></i> Messages are private
                </div>
            </div>

            <div class="chat-typing" id="typingIndicator"></div>

            <div class="chat-input-area">
                <div class="chat-input-wrap">
                    <label class="chat-btn mb-0" style="cursor:pointer;" title="Attach file">
                        <i class="bi bi-paperclip"></i>
                        <input type="file" id="fileInput" style="display:none;" onchange="uploadFile(this)">
                    </label>
                    <textarea id="messageInput" class="chat-input" rows="1" 
                              placeholder="Type a message..." 
                              onkeypress="handleEnter(event)"
                              oninput="handleTyping(this)"></textarea>
                    <button class="chat-btn send" onclick="sendMessage()">
                        <i class="bi bi-send-fill"></i>
                    </button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- New Chat Modal -->
<div class="modal fade" id="newChatModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Start New Chat</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <input type="text" class="form-control" id="userSearch" 
                           placeholder="Search users..." oninput="filterUsers(this.value)">
                </div>
                <div style="max-height:400px;overflow-y:auto;" id="usersList">
                    <?php if (empty($allUsers)): ?>
                        <div class="text-center text-muted py-3">No users found</div>
                    <?php else: foreach ($allUsers as $u): ?>
                        <div class="user-list-item" data-name="<?= htmlspecialchars(strtolower($u['full_name'])) ?>" 
                             onclick="startDirectChat(<?= (int)$u['id'] ?>)">
                            <img src="<?= htmlspecialchars(get_avatar_url($u['avatar'] ?? null, $u['full_name'])) ?>" 
                                 class="rounded-circle" width="40" height="40">
                            <div>
                                <div style="font-weight:600;font-size:13.5px;"><?= htmlspecialchars($u['full_name']) ?></div>
                                <small class="text-muted"><?= htmlspecialchars($u['designation'] ?? 'Employee') ?></small>
                            </div>
                        </div>
                    <?php endforeach; endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const ROOM_ID = <?= (int)$roomId ?>;
const CURRENT_USER_ID = <?= (int)$currentUserId ?>;
const CSRF = '<?= function_exists('csrf_token') ? csrf_token() : '' ?>';
let lastMessageId = 0;
let pollInterval = null;

// ============ MESSAGES ============
function loadMessages() {
    if (!ROOM_ID) return;
    fetch('api/chat-messages.php?room_id=' + ROOM_ID + '&since_id=' + lastMessageId)
        .then(r => r.json())
        .then(data => {
            if (data.messages && data.messages.length > 0) {
                data.messages.forEach(msg => {
                    appendMessage(msg);
                    lastMessageId = Math.max(lastMessageId, parseInt(msg.id));
                });
                scrollToBottom();
            }
            if (data.typing && data.typing.length > 0) {
                document.getElementById('typingIndicator').textContent = data.typing[0] + ' is typing...';
            } else {
                document.getElementById('typingIndicator').textContent = '';
            }
        })
        .catch(e => console.error('Load error:', e));
}

function appendMessage(msg) {
    const container = document.getElementById('chatMessages');
    const isMine = parseInt(msg.user_id) === CURRENT_USER_ID;

    const div = document.createElement('div');
    div.className = 'chat-msg ' + (isMine ? 'mine' : '');
    div.innerHTML = `
        <img src="${msg.avatar_url || ''}" class="chat-msg-avatar">
        <div>
            <div class="chat-msg-content">
                <div class="chat-msg-author">${escapeHtml(msg.author_name || '')}</div>
                ${msg.message ? `<div class="chat-msg-text">${escapeHtml(msg.message)}</div>` : ''}
                ${msg.attachment ? `
                    <a href="${msg.attachment}" target="_blank" class="chat-msg-attachment">
                        <i class="bi bi-paperclip"></i> ${escapeHtml(msg.attachment_name || 'File')}
                    </a>
                ` : ''}
                <div class="chat-msg-time">${formatTime(msg.created_at)}</div>
            </div>
        </div>
    `;
    container.appendChild(div);
}

function sendMessage() {
    const input = document.getElementById('messageInput');
    const message = input.value.trim();
    if (!message) return;

    fetch('api/chat-send.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'room_id=' + ROOM_ID + '&message=' + encodeURIComponent(message) + '&csrf=' + CSRF
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            input.value = '';
            input.style.height = 'auto';
            loadMessages();
        } else {
            if (window.showToast) window.showToast('❌ ' + d.message, 'danger');
        }
    })
    .catch(e => console.error('Send error:', e));
}

function handleEnter(e) {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
}

function handleTyping(el) {
    el.style.height = 'auto';
    el.style.height = Math.min(el.scrollHeight, 120) + 'px';

    fetch('api/chat-typing.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'room_id=' + ROOM_ID + '&csrf=' + CSRF
    }).catch(() => {});
}

function uploadFile(input) {
    if (!input.files[0]) return;
    const file = input.files[0];
    if (file.size > 10 * 1024 * 1024) {
        alert('Max file size 10 MB');
        input.value = '';
        return;
    }

    const fd = new FormData();
    fd.append('file', file);
    fd.append('room_id', ROOM_ID);
    fd.append('csrf', CSRF);

    if (window.showToast) window.showToast('📤 Uploading...', 'info');

    fetch('api/chat-upload.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(d => {
            if (d.success) {
                loadMessages();
                if (window.showToast) window.showToast('✅ File sent', 'success');
            } else {
                if (window.showToast) window.showToast('❌ ' + d.message, 'danger');
            }
        })
        .catch(() => {
            if (window.showToast) window.showToast('❌ Upload failed', 'danger');
        });
    input.value = '';
}

// ============ HELPERS ============
function escapeHtml(s) {
    const div = document.createElement('div');
    div.textContent = s || '';
    return div.innerHTML;
}

function formatTime(dt) {
    if (!dt) return '';
    try {
        const d = new Date(dt.replace(' ', 'T'));
        return d.toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});
    } catch (e) {
        return dt;
    }
}

function scrollToBottom() {
    const el = document.getElementById('chatMessages');
    if (el) el.scrollTop = el.scrollHeight;
}

// ============ ROOM MANAGEMENT ============
function showNewChat() {
    const modal = new bootstrap.Modal(document.getElementById('newChatModal'));
    modal.show();
}

function filterUsers(q) {
    q = q.toLowerCase();
    document.querySelectorAll('#usersList .user-list-item').forEach(el => {
        el.style.display = el.dataset.name.includes(q) ? '' : 'none';
    });
}

function filterRooms(q) {
    q = q.toLowerCase();
    document.querySelectorAll('.chat-room').forEach(el => {
        el.style.display = el.dataset.name.includes(q) ? '' : 'none';
    });
}

function startDirectChat(userId) {
    fetch('api/chat-create-room.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'user_id=' + userId + '&csrf=' + CSRF
    })
    .then(r => r.json())
    .then(d => {
        if (d.success && d.room_id) {
            window.location.href = '?room=' + d.room_id;
        } else {
            if (window.showToast) window.showToast('❌ ' + (d.message || 'Failed'), 'danger');
        }
    })
    .catch(e => console.error('Create room error:', e));
}

// ============ INITIALIZATION ============
if (ROOM_ID) {
    loadMessages();
    setTimeout(scrollToBottom, 200);
    pollInterval = setInterval(loadMessages, 3000);
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>   