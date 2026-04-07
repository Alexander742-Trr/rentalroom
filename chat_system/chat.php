<?php
session_start();
require_once __DIR__ . '/../db/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$role = $_SESSION['user_role'] ?? '';
$contact_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$call_state = trim((string)($_GET['call'] ?? ''));

if ($contact_id <= 0 || $contact_id === $user_id) {
    die('Invalid chat user.');
}

$stmt_user = $conn->prepare('SELECT u.id, u.name, u.last_seen_at, p.profile_image FROM users u LEFT JOIN profiles p ON p.user_id = u.id WHERE u.id = ?');
$stmt_user->bind_param('i', $contact_id);
$stmt_user->execute();
$contact = $stmt_user->get_result()->fetch_assoc();
$stmt_user->close();

if (!$contact) {
    die('Chat user not found.');
}
$contact_avatar = !empty($contact['profile_image']) ? ('../' . $contact['profile_image']) : '../assests/img/default-avatar.png';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $message = trim((string)($_POST['message'] ?? ''));
    if ($message !== '') {
        $stmt_send = $conn->prepare('INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)');
        $stmt_send->bind_param('iis', $user_id, $contact_id, $message);
        $stmt_send->execute();
        $stmt_send->close();
    }
    header('Location: chat.php?user_id=' . $contact_id);
    exit();
}

if ($role === 'Buyer') {
    include_once __DIR__ . '/../buyer/include/header.php';
} elseif ($role === 'Room Owner') {
    include_once __DIR__ . '/../RoomOwner/include/header.php';
}
?>

<style>
@import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css');
.chat-shell {
    max-width: 980px;
    margin: 18px auto;
    border-radius: 18px;
    background: #ffffff;
    border: 1px solid #e6e8ee;
    overflow: hidden;
    box-shadow: 0 14px 32px rgba(15, 23, 42, 0.08);
}
.chat-head {
    background: linear-gradient(135deg, #111827 0%, #1f2937 100%);
    color: #fff;
    padding: 14px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.chat-head-left {
    display: flex;
    align-items: center;
    gap: 12px;
}
.chat-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid rgba(255,255,255,0.35);
}
.chat-name {
    font-weight: 700;
    font-size: 15px;
}
.chat-presence {
    font-size: 12px;
    color: #c7d2fe;
}
.chat-head-actions {
    display: flex;
    gap: 8px;
}
.chat-head-actions button {
    border: 0;
    padding: 8px 12px;
    border-radius: 999px;
    font-size: 12px;
    color: #fff;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.btn-audio { background: #16a34a; }
.btn-video { background: #0284c7; }
.call-notice {
    display: none;
    padding: 10px 14px;
    border-bottom: 1px solid #dbeafe;
    background: #eff6ff;
}
.call-notice span {
    color: #1e3a8a;
    font-size: 13px;
}
.call-notice-actions {
    float: right;
    display: flex;
    gap: 8px;
}
.call-notice-actions button {
    border: 0;
    color: #fff;
    border-radius: 8px;
    padding: 6px 10px;
    font-size: 12px;
    cursor: pointer;
}
.btn-pick { background: #16a34a; }
.btn-reject, .btn-cancel { background: #dc2626; }
.chat-body {
    height: 560px;
    overflow-y: auto;
    padding: 16px;
    background: radial-gradient(circle at top right, #f0f9ff 0%, #f8fafc 45%, #f8fafc 100%);
}
.msg-row {
    display: flex;
    margin-bottom: 10px;
}
.msg-row.me { justify-content: flex-end; }
.msg-row.you { justify-content: flex-start; }
.msg-bubble {
    max-width: 72%;
    border-radius: 18px;
    padding: 10px 12px;
    line-height: 1.4;
    font-size: 14px;
    word-wrap: break-word;
}
.msg-row.me .msg-bubble {
    background: linear-gradient(135deg, #2563eb 0%, #3b82f6 100%);
    color: #fff;
    border-bottom-right-radius: 6px;
}
.msg-row.you .msg-bubble {
    background: #ffffff;
    color: #111827;
    border: 1px solid #e5e7eb;
    border-bottom-left-radius: 6px;
}
.msg-time {
    display: block;
    margin-top: 4px;
    opacity: 0.75;
    font-size: 11px;
}
.call-event {
    max-width: 80%;
    padding: 8px 10px;
    border-radius: 10px;
    background: #e2e8f0;
    color: #334155;
    font-size: 12px;
}
.chat-foot {
    border-top: 1px solid #e5e7eb;
    background: #fff;
    padding: 12px;
}
.chat-foot form {
    display: flex;
    gap: 10px;
}
.chat-foot input {
    flex: 1;
    border: 1px solid #d1d5db;
    border-radius: 999px;
    padding: 12px 14px;
    font-size: 14px;
    outline: none;
}
.chat-foot input:focus { border-color: #2563eb; }
.chat-foot button {
    border: 0;
    border-radius: 999px;
    padding: 10px 16px;
    background: #111827;
    color: #fff;
    cursor: pointer;
    font-size: 13px;
}
.chat-toast {
    position: fixed;
    top: 14px;
    right: 14px;
    z-index: 9999;
    background: #111827;
    color: #fff;
    padding: 10px 12px;
    border-radius: 10px;
    font-size: 13px;
    display: none;
}
@media (max-width: 900px) {
    .chat-shell { margin: 10px; border-radius: 12px; }
    .chat-body { height: 66vh; }
    .msg-bubble { max-width: 82%; }
}
</style>

<div id="chatToast" class="chat-toast"></div>

<div class="chat-shell">
    <div class="chat-head">
        <div class="chat-head-left">
            <img src="<?php echo htmlspecialchars($contact_avatar); ?>" class="chat-avatar" alt="avatar">
            <div>
                <div class="chat-name"><?php echo htmlspecialchars($contact['name']); ?></div>
                <div id="presenceText" class="chat-presence">Checking status...</div>
            </div>
        </div>
        <div class="chat-head-actions">
            <button id="audioCallBtn" class="btn-audio" type="button"><i class="bi bi-telephone-fill"></i> Audio</button>
            <button id="videoCallBtn" class="btn-video" type="button"><i class="bi bi-camera-video-fill"></i> Video</button>
        </div>
    </div>

    <div id="callNotice" class="call-notice">
        <span id="callNoticeText"></span>
        <div class="call-notice-actions">
            <button id="acceptCallBtn" class="btn-pick" type="button" style="display:none;"><i class="bi bi-telephone-inbound-fill"></i> Pick</button>
            <button id="rejectCallBtn" class="btn-reject" type="button" style="display:none;"><i class="bi bi-telephone-x-fill"></i> Reject</button>
            <button id="cancelCallBtn" class="btn-cancel" type="button" style="display:none;"><i class="bi bi-telephone-x-fill"></i> Cancel</button>
        </div>
        <div style="clear:both;"></div>
    </div>

    <div id="messagesWrap" class="chat-body"></div>

    <div class="chat-foot">
        <form method="POST">
            <input type="text" name="message" placeholder="Message..." required autocomplete="off">
            <button type="submit">Send</button>
        </form>
    </div>
</div>

<script>
const myId = <?php echo $user_id; ?>;
const peerId = <?php echo $contact_id; ?>;
const initialCallState = '<?php echo htmlspecialchars($call_state, ENT_QUOTES); ?>';
let lastSignalId = 0;
let incoming = null;
let outgoing = null;
let lastRenderedMsgId = 0;

function toast(msg) {
  const t = document.getElementById('chatToast');
  t.textContent = msg;
  t.style.display = 'block';
  setTimeout(() => { t.style.display = 'none'; }, 2200);
}

if (initialCallState === 'ended') toast('Call ended');
if (initialCallState === 'missed') toast('Missed call');
if (initialCallState === 'rejected') toast('Call rejected');

function escapeHtml(s) {
  const d = document.createElement('div');
  d.textContent = s || '';
  return d.innerHTML;
}

function formatDuration(sec) {
  sec = parseInt(sec || 0, 10);
  const m = Math.floor(sec / 60);
  const s = sec % 60;
  return m > 0 ? `${m}m ${s}s` : `${s}s`;
}

function renderCallEvent(raw, isMine, ts) {
  const parts = raw.split('|');
  const status = parts[1] || 'completed';
  const type = parts[2] || 'audio';
  const duration = parseInt(parts[3] || '0', 10);

  let text = '';
  if (status === 'completed') text = `${type} call ended (${formatDuration(duration)})`;
  else if (status === 'rejected') text = `${type} call rejected`;
  else if (status === 'missed') text = `${type} call missed`;
  else text = `${type} call ${status}`;

  const who = isMine ? 'You' : 'Contact';
  return `<div class="call-event">${who}: ${escapeHtml(text)}<br><small class="msg-time">${escapeHtml(ts)}</small></div>`;
}

function renderMessages(list) {
  const wrap = document.getElementById('messagesWrap');
  if (!Array.isArray(list)) return;

  const shouldStickBottom = (wrap.scrollTop + wrap.clientHeight + 80) >= wrap.scrollHeight;
  let html = '';
  let maxId = lastRenderedMsgId;

  for (const msg of list) {
    const id = parseInt(msg.id, 10);
    if (id > maxId) maxId = id;
    const isMine = parseInt(msg.sender_id, 10) === myId;
    const ts = new Date(msg.created_at.replace(' ', 'T')).toLocaleString();
    const text = msg.message || '';

    if (text.startsWith('__CALL__|')) {
      html += `<div class="msg-row ${isMine ? 'me' : 'you'}">${renderCallEvent(text, isMine, ts)}</div>`;
    } else {
      html += `<div class="msg-row ${isMine ? 'me' : 'you'}"><div class="msg-bubble"><div>${escapeHtml(text)}</div><small class="msg-time">${escapeHtml(ts)}</small></div></div>`;
    }
  }

  wrap.innerHTML = html || '<p style="color:#64748b;">No messages yet. Start conversation.</p>';
  lastRenderedMsgId = maxId;
  if (shouldStickBottom) wrap.scrollTop = wrap.scrollHeight;
}

async function refreshChat() {
  try {
    const res = await fetch('chat_messages.php?user_id=' + peerId, { cache: 'no-store' });
    const data = await res.json();
    if (!data.ok) return;

    renderMessages(data.messages || []);

    const p = document.getElementById('presenceText');
    if (data.contact && data.contact.online) {
      p.textContent = 'Online';
      p.style.color = '#86efac';
    } else {
      p.textContent = data.contact && data.contact.last_seen_at ? ('Last seen: ' + data.contact.last_seen_at) : 'Offline';
      p.style.color = '#c7d2fe';
    }
  } catch {}
}

async function sendSignal(type, payload) {
  const fd = new FormData();
  fd.append('peer_id', peerId);
  fd.append('type', type);
  fd.append('payload', JSON.stringify(payload || {}));
  await fetch('call_signal.php', { method: 'POST', body: fd });
}

async function callEvent(action, callId, type='audio') {
  const fd = new FormData();
  fd.append('action', action);
  if (callId) fd.append('call_id', callId);
  if (action === 'start') {
    fd.append('peer_id', peerId);
    fd.append('type', type);
  }
  const res = await fetch('call_event.php', { method: 'POST', body: fd });
  return await res.json();
}

function showCallNotice(text, opts = {}) {
  document.getElementById('callNotice').style.display = 'block';
  document.getElementById('callNoticeText').textContent = text;
  document.getElementById('acceptCallBtn').style.display = opts.accept ? 'inline-block' : 'none';
  document.getElementById('rejectCallBtn').style.display = opts.reject ? 'inline-block' : 'none';
  document.getElementById('cancelCallBtn').style.display = opts.cancel ? 'inline-block' : 'none';
}

function hideCallNotice() {
  document.getElementById('callNotice').style.display = 'none';
  incoming = null;
  outgoing = null;
}

async function startOutgoingCall(type) {
  const data = await callEvent('start', 0, type);
  if (!data.ok || !data.call_id) {
    toast('Unable to start call');
    return;
  }

  outgoing = { call_id: parseInt(data.call_id, 10), type: type };
  await sendSignal('ring', outgoing);
  window.location.href = `call.php?user_id=${peerId}&call_id=${outgoing.call_id}&mode=${type}`;
}

async function pollSignals() {
  try {
    const res = await fetch('call_signal.php?peer_id=' + peerId + '&since=' + lastSignalId, { cache: 'no-store' });
    const data = await res.json();
    if (!data.ok || !Array.isArray(data.signals)) return;

    for (const sig of data.signals) {
      lastSignalId = Math.max(lastSignalId, parseInt(sig.id, 10));
      let payload = {};
      try { payload = JSON.parse(sig.payload || '{}'); } catch {}

      if (sig.signal_type === 'ring') {
        incoming = { call_id: parseInt(payload.call_id, 10), type: payload.type === 'video' ? 'video' : 'audio' };
        showCallNotice(`Incoming ${incoming.type} call...`, { accept: true, reject: true });
      }

      if (sig.signal_type === 'reject' && outgoing && parseInt(payload.call_id, 10) === outgoing.call_id) {
        showCallNotice('Call rejected', {});
        setTimeout(hideCallNotice, 1400);
      }

      if (sig.signal_type === 'hangup') {
        showCallNotice('Call ended', {});
        setTimeout(hideCallNotice, 1200);
      }
    }
  } catch {}
}

document.getElementById('audioCallBtn').addEventListener('click', () => startOutgoingCall('audio'));
document.getElementById('videoCallBtn').addEventListener('click', () => startOutgoingCall('video'));

document.getElementById('cancelCallBtn').addEventListener('click', async () => {
  if (!outgoing) return;
  await callEvent('end', outgoing.call_id);
  await sendSignal('hangup', { call_id: outgoing.call_id });
  showCallNotice('Call cancelled', {});
  setTimeout(hideCallNotice, 1200);
});

document.getElementById('acceptCallBtn').addEventListener('click', async () => {
  if (!incoming) return;
  await callEvent('accept', incoming.call_id);
  await sendSignal('accept', { call_id: incoming.call_id });
  window.location.href = `call.php?user_id=${peerId}&call_id=${incoming.call_id}&mode=${incoming.type}`;
});

document.getElementById('rejectCallBtn').addEventListener('click', async () => {
  if (!incoming) return;
  await callEvent('reject', incoming.call_id);
  await sendSignal('reject', { call_id: incoming.call_id });
  showCallNotice('Call rejected', {});
  setTimeout(hideCallNotice, 1200);
});

refreshChat();
pollSignals();
setInterval(refreshChat, 1800);
setInterval(pollSignals, 1000);
</script>

<?php
if ($role === 'Buyer') {
    include_once __DIR__ . '/../buyer/include/footer.php';
} elseif ($role === 'Room Owner') {
    include_once __DIR__ . '/../RoomOwner/include/footer.php';
}
?>

