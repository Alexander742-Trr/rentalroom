<?php
session_start();
require_once __DIR__ . '/../db/config.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

$me = (int)$_SESSION['user_id'];
$peer = (int)($_GET['user_id'] ?? 0);
$mode = ($_GET['mode'] ?? '') === 'video' ? 'video' : 'audio';
$callId = (int)($_GET['call_id'] ?? 0);
$amCaller = true;

if ($peer <= 0 || $peer === $me) {
    die('Invalid call user.');
}

$stmt = $conn->prepare('SELECT id, name FROM users WHERE id = ?');
$stmt->bind_param('i', $peer);
$stmt->execute();
$peerUser = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$peerUser) {
    die('User not found.');
}

if ($callId > 0) {
    $callStmt = $conn->prepare('SELECT id, caller_id, receiver_id, call_type FROM call_logs WHERE id = ? LIMIT 1');
    $callStmt->bind_param('i', $callId);
    $callStmt->execute();
    $callRow = $callStmt->get_result()->fetch_assoc();
    $callStmt->close();

    if (!$callRow) {
        die('Invalid call session.');
    }

    $caller = (int)$callRow['caller_id'];
    $receiver = (int)$callRow['receiver_id'];
    if (!(($caller === $me && $receiver === $peer) || ($caller === $peer && $receiver === $me))) {
        die('Call access denied.');
    }

    $amCaller = ($caller === $me);
    $mode = ($callRow['call_type'] === 'video') ? 'video' : 'audio';
} else {
    // Allow direct call links (messages/room details) to start a proper ringing call.
    $ins = $conn->prepare("INSERT INTO call_logs (caller_id, receiver_id, call_type, status, ring_started_at) VALUES (?, ?, ?, 'ringing', NOW())");
    $ins->bind_param('iis', $me, $peer, $mode);
    $ins->execute();
    $callId = (int)$ins->insert_id;
    $ins->close();
}

$iceServers = getRtcIceServers();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Call</title>
    <style>
        @import url('https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css');
        *{box-sizing:border-box}
        body{margin:0;font-family:Poppins,Arial,sans-serif;background:#020617;color:#fff;overflow:hidden}
        .stage{position:fixed;inset:0;background:#000}
        .remote{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;background:#000}
        .local-wrap{position:absolute;top:18px;right:18px;width:180px;height:250px;border-radius:16px;overflow:hidden;border:2px solid rgba(255,255,255,.3);background:#111827}
        .local{width:100%;height:100%;object-fit:cover;background:#111827}
        .top-bar{position:absolute;top:16px;left:16px;right:220px;display:flex;justify-content:space-between;align-items:center;gap:12px;z-index:10}
        .peer{background:rgba(15,23,42,.58);padding:8px 12px;border-radius:999px;backdrop-filter: blur(6px)}
        .peer strong{font-size:14px;display:block}
        .meta{font-size:12px;color:#cbd5e1}
        .warn{font-size:11px;color:#fca5a5;margin-top:4px}
        .dock{position:absolute;left:0;right:0;bottom:24px;display:flex;justify-content:center;z-index:12}
        .dock-inner{display:flex;gap:12px;background:rgba(2,6,23,.62);padding:10px 12px;border-radius:999px;backdrop-filter: blur(8px)}
        .ctrl{width:46px;height:46px;border:0;border-radius:50%;cursor:pointer;font-size:16px;font-weight:600;color:#fff;background:#334155;display:flex;align-items:center;justify-content:center}
        .ctrl.end{background:#dc2626}
        .ctrl.active{background:#0ea5e9}
        .status{position:absolute;left:16px;bottom:100px;background:rgba(15,23,42,.55);padding:8px 10px;border-radius:10px;font-size:12px;color:#dbeafe}
        .back{position:absolute;left:16px;bottom:24px;background:rgba(15,23,42,.55);border:1px solid rgba(148,163,184,.4);color:#fff;padding:8px 12px;border-radius:999px;text-decoration:none;font-size:12px;z-index:12}
        .inchat{position:absolute;top:16px;left:16px;width:320px;max-width:calc(100vw - 36px);height:360px;background:rgba(2,6,23,.72);border:1px solid rgba(148,163,184,.35);border-radius:14px;display:none;flex-direction:column;z-index:12;backdrop-filter: blur(8px)}
        .inchat-head{padding:10px 12px;border-bottom:1px solid rgba(148,163,184,.25);font-size:12px;color:#cbd5e1;display:flex;justify-content:space-between;align-items:center}
        .inchat-head button{border:0;background:transparent;color:#fff;cursor:pointer}
        .inchat-body{flex:1;overflow-y:auto;padding:10px}
        .inchat-msg{margin-bottom:8px;font-size:12px;line-height:1.35}
        .inchat-msg.me{text-align:right}
        .inchat-msg .bubble{display:inline-block;max-width:86%;padding:7px 9px;border-radius:10px;background:#1e293b}
        .inchat-msg.me .bubble{background:#2563eb}
        .inchat-foot{padding:9px;border-top:1px solid rgba(148,163,184,.25);display:flex;gap:8px}
        .inchat-foot input{flex:1;padding:8px 10px;border:1px solid #475569;border-radius:999px;background:#0f172a;color:#fff}
        .inchat-foot button{border:0;padding:8px 11px;border-radius:999px;background:#111827;color:#fff;cursor:pointer}
        @media(max-width:700px){
            .local-wrap{width:120px;height:170px;top:12px;right:12px}
            .top-bar{right:140px}
            .inchat{height:300px}
        }
    </style>
</head>
<body>
<div class="stage">
    <video id="remoteVideo" class="remote" autoplay playsinline></video>
    <div class="local-wrap"><video id="localVideo" class="local" autoplay playsinline muted></video></div>

    <div class="top-bar">
        <div class="peer">
            <strong><?php echo htmlspecialchars($peerUser['name']); ?></strong>
            <div id="status" class="meta">Ready</div>
            <div id="timer" class="meta">00:00</div>
            <?php if (empty($iceServers)): ?>
                <div class="warn">TURN/STUN not configured (OK for localhost test)</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="status" id="callMode"><?php echo strtoupper($mode); ?> CALL</div>
    <div id="inCallChat" class="inchat">
        <div class="inchat-head">
            <span>In-Call Chat</span>
            <button type="button" id="closeChatBtn">x</button>
        </div>
        <div id="inCallChatBody" class="inchat-body"></div>
        <form id="inCallChatForm" class="inchat-foot">
            <input id="inCallChatInput" type="text" placeholder="Type message..." autocomplete="off" required>
            <button type="submit">Send</button>
        </form>
    </div>

    <div class="dock">
        <div class="dock-inner">
            <button id="muteBtn" class="ctrl" type="button" title="Mute"><i class="bi bi-mic-fill"></i></button>
            <button id="camBtn" class="ctrl" type="button" title="Camera"><i class="bi bi-camera-video-fill"></i></button>
            <button id="swapBtn" class="ctrl" type="button" title="Swap Camera"><i class="bi bi-arrow-repeat"></i></button>
            <button id="chatBtn" class="ctrl" type="button" title="In-Call Chat"><i class="bi bi-chat-dots-fill"></i></button>
            <button id="endBtn" class="ctrl end" type="button" title="End Call"><i class="bi bi-telephone-x-fill"></i></button>
        </div>
    </div>

    <a class="back" href="chat.php?user_id=<?php echo $peer; ?>">Back to chat</a>
</div>

<script>
const peer = <?php echo $peer; ?>;
const callId = <?php echo $callId; ?>;
const amCaller = <?php echo $amCaller ? 'true' : 'false'; ?>;
const defaultMode = '<?php echo $mode; ?>';
const iceServers = <?php echo json_encode($iceServers, JSON_UNESCAPED_SLASHES); ?>;

let pc = null;
let localStream = null;
let remoteStream = null;
let lastSignalId = 0;
let ended = false;
let timerInt = null;
let connectedAt = null;
let micMuted = false;
let camMuted = defaultMode !== 'video';
let usingFront = true;
let chatLastId = 0;
let answerReceived = false;
let offerRetryInt = null;

function setStatus(t){ document.getElementById('status').textContent = t; }
function gotoChat(flag='ended') { window.location.href = 'chat.php?user_id=' + peer + '&call=' + encodeURIComponent(flag); }

function startTimer() {
    if (timerInt) return;
    connectedAt = Date.now();
    timerInt = setInterval(() => {
        const sec = Math.floor((Date.now() - connectedAt) / 1000);
        const mm = String(Math.floor(sec / 60)).padStart(2, '0');
        const ss = String(sec % 60).padStart(2, '0');
        document.getElementById('timer').textContent = mm + ':' + ss;
    }, 1000);
}

function stopTimer() {
    if (timerInt) {
        clearInterval(timerInt);
        timerInt = null;
    }
}

function ensurePc() {
    if (pc) return;
    pc = new RTCPeerConnection({ iceServers: iceServers });
    remoteStream = new MediaStream();
    document.getElementById('remoteVideo').srcObject = remoteStream;

    pc.ontrack = (e) => {
        e.streams[0].getTracks().forEach((tr) => remoteStream.addTrack(tr));
    };

    pc.onicecandidate = async (e) => {
        if (e.candidate) {
            await sendSignal('candidate', JSON.stringify({call_id: callId, candidate: e.candidate}));
        }
    };

    pc.onconnectionstatechange = () => {
        const st = pc.connectionState;
        if (st === 'connected') {
            setStatus('Connected');
            startTimer();
        }
        if (st === 'failed' || st === 'disconnected' || st === 'closed') {
            if (!ended) {
                setStatus('Call disconnected');
            }
        }
    };
}

async function getMedia(withVideo) {
    const constraints = {
        audio: true,
        video: withVideo ? { facingMode: usingFront ? 'user' : 'environment' } : false
    };
    return await navigator.mediaDevices.getUserMedia(constraints);
}

async function attachLocalStream(withVideo) {
    if (localStream) return;
    localStream = await getMedia(withVideo);
    document.getElementById('localVideo').srcObject = localStream;
    localStream.getTracks().forEach((t) => pc.addTrack(t, localStream));
}

async function sendSignal(type, payload) {
    const fd = new FormData();
    fd.append('peer_id', String(peer));
    fd.append('type', type);
    fd.append('payload', payload);
    await fetch('call_signal.php', { method: 'POST', body: fd });
}

async function sendInitialRing() {
    const fd = new FormData();
    fd.append('peer_id', String(peer));
    fd.append('type', 'ring');
    fd.append('payload', JSON.stringify({ call_id: callId, type: defaultMode }));
    await fetch('call_signal.php', { method: 'POST', body: fd });
}

async function callEvent(action) {
    if (!callId) return;
    const fd = new FormData();
    fd.append('action', action);
    fd.append('call_id', String(callId));
    await fetch('call_event.php', { method: 'POST', body: fd });
}

async function startCall(withVideo) {
    try {
        ensurePc();
        await attachLocalStream(withVideo);
        const offer = await pc.createOffer();
        await pc.setLocalDescription(offer);
        await sendSignal('offer', JSON.stringify({call_id: callId, sdp: offer}));
        setStatus('Calling...');
        if (offerRetryInt) clearInterval(offerRetryInt);
        offerRetryInt = setInterval(async () => {
            if (ended || answerReceived || !pc || !pc.localDescription) {
                clearInterval(offerRetryInt);
                offerRetryInt = null;
                return;
            }
            await sendSignal('offer', JSON.stringify({call_id: callId, sdp: pc.localDescription}));
        }, 3000);
    } catch (e) {
        setStatus('Call error: ' + e.message);
    }
}

async function processSignal(sig) {
    ensurePc();
    let payload = {};
    try { payload = JSON.parse(sig.payload || '{}'); } catch {}

    if (sig.signal_type === 'offer') {
        if (payload.call_id && callId && parseInt(payload.call_id, 10) !== callId) return;
        if (!amCaller) {
            try { await callEvent('accept'); } catch {}
        }
        await attachLocalStream(defaultMode === 'video');
        const offer = payload.sdp || payload;
        await pc.setRemoteDescription(new RTCSessionDescription(offer));
        const answer = await pc.createAnswer();
        await pc.setLocalDescription(answer);
        await sendSignal('answer', JSON.stringify({call_id: callId, sdp: answer}));
        setStatus('Connected');
        startTimer();
    } else if (sig.signal_type === 'answer') {
        if (payload.call_id && callId && parseInt(payload.call_id, 10) !== callId) return;
        const ans = payload.sdp || payload;
        await pc.setRemoteDescription(new RTCSessionDescription(ans));
        answerReceived = true;
        if (offerRetryInt) {
            clearInterval(offerRetryInt);
            offerRetryInt = null;
        }
        setStatus('Connected');
        startTimer();
    } else if (sig.signal_type === 'candidate') {
        if (payload.call_id && callId && parseInt(payload.call_id, 10) !== callId) return;
        const cand = payload.candidate || payload;
        try { await pc.addIceCandidate(new RTCIceCandidate(cand)); } catch {}
    } else if (sig.signal_type === 'hangup') {
        if (payload.call_id && callId && parseInt(payload.call_id, 10) !== callId) return;
        await hangup(false, 'ended');
        setStatus('Remote hung up');
    }
}

async function pollSignals() {
    try {
        const r = await fetch('call_signal.php?peer_id=' + peer + '&since=' + lastSignalId, { cache: 'no-store' });
        const data = await r.json();
        if (data.ok && Array.isArray(data.signals)) {
            for (const s of data.signals) {
                lastSignalId = Math.max(lastSignalId, parseInt(s.id, 10));
                await processSignal(s);
            }
        }
    } catch {}
}

function stopTracks(stream) {
    if (!stream) return;
    stream.getTracks().forEach((t) => t.stop());
}

async function hangup(send = true, reason = 'ended') {
    if (ended) return;
    ended = true;

    if (send) {
        await sendSignal('hangup', JSON.stringify({call_id: callId}));
    }
    await callEvent('end');

    if (pc) { pc.close(); pc = null; }
    stopTracks(localStream); localStream = null;
    stopTracks(remoteStream); remoteStream = null;
    if (offerRetryInt) {
        clearInterval(offerRetryInt);
        offerRetryInt = null;
    }
    stopTimer();

    document.getElementById('localVideo').srcObject = null;
    document.getElementById('remoteVideo').srcObject = null;
    setStatus('Call ended');

    setTimeout(() => gotoChat(reason), 450);
}


function toggleMic() {
    if (!localStream) return;
    const tracks = localStream.getAudioTracks();
    if (!tracks.length) return;
    micMuted = !micMuted;
    tracks.forEach(t => { t.enabled = !micMuted; });
    const btn = document.getElementById('muteBtn');
    btn.classList.toggle('active', micMuted);
    btn.innerHTML = micMuted ? '<i class=\"bi bi-mic-mute-fill\"></i>' : '<i class=\"bi bi-mic-fill\"></i>';
}

function toggleCam() {
    if (!localStream) return;
    const tracks = localStream.getVideoTracks();
    if (!tracks.length) return;
    camMuted = !camMuted;
    tracks.forEach(t => { t.enabled = !camMuted; });
    const btn = document.getElementById('camBtn');
    btn.classList.toggle('active', camMuted);
    btn.innerHTML = camMuted ? '<i class=\"bi bi-camera-video-off-fill\"></i>' : '<i class=\"bi bi-camera-video-fill\"></i>';
}

async function swapCamera() {
    if (defaultMode !== 'video') return;
    usingFront = !usingFront;
    if (!localStream) return;

    const oldVideo = localStream.getVideoTracks()[0];
    if (!oldVideo) return;

    try {
        const newStream = await getMedia(true);
        const newVideo = newStream.getVideoTracks()[0];
        if (!newVideo) return;

        const sender = pc ? pc.getSenders().find(s => s.track && s.track.kind === 'video') : null;
        if (sender) await sender.replaceTrack(newVideo);

        oldVideo.stop();
        const audioTracks = localStream.getAudioTracks();
        localStream = new MediaStream([...audioTracks, newVideo]);
        document.getElementById('localVideo').srcObject = localStream;
    } catch {}
}

document.getElementById('muteBtn').addEventListener('click', toggleMic);
document.getElementById('camBtn').addEventListener('click', toggleCam);
document.getElementById('swapBtn').addEventListener('click', swapCamera);
document.getElementById('endBtn').addEventListener('click', () => hangup(true, 'ended'));
document.getElementById('chatBtn').addEventListener('click', () => {
    const box = document.getElementById('inCallChat');
    box.style.display = box.style.display === 'flex' ? 'none' : 'flex';
});
document.getElementById('closeChatBtn').addEventListener('click', () => {
    document.getElementById('inCallChat').style.display = 'none';
});

function renderInCallMessages(list) {
    const box = document.getElementById('inCallChatBody');
    if (!Array.isArray(list)) return;
    let html = '';
    let maxId = chatLastId;
    for (const msg of list) {
        const id = parseInt(msg.id, 10);
        if (id > maxId) maxId = id;
        const text = msg.message || '';
        if (text.startsWith('__CALL__|')) continue;
        const mine = parseInt(msg.sender_id, 10) === <?php echo $me; ?>;
        html += `<div class=\"inchat-msg ${mine ? 'me' : ''}\"><span class=\"bubble\">${text.replace(/[&<>\"]/g, (c)=>({'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;'}[c]))}</span></div>`;
    }
    chatLastId = maxId;
    box.innerHTML = html || '<div style=\"font-size:12px;color:#94a3b8;\">No messages yet</div>';
    box.scrollTop = box.scrollHeight;
}

async function pollInCallChat() {
    try {
        const res = await fetch('chat_messages.php?user_id=' + peer, { cache: 'no-store' });
        const data = await res.json();
        if (data.ok) renderInCallMessages(data.messages || []);
    } catch {}
}

document.getElementById('inCallChatForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const input = document.getElementById('inCallChatInput');
    const msg = input.value.trim();
    if (!msg) return;
    const fd = new FormData();
    fd.append('user_id', String(peer));
    fd.append('message', msg);
    try {
        const res = await fetch('chat_send.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.ok) {
            input.value = '';
            pollInCallChat();
        }
    } catch {}
});

setInterval(pollSignals, 1000);
setInterval(pollInCallChat, 1500);
window.addEventListener('beforeunload', function () { if (!ended) { callEvent('end'); } });

window.addEventListener('load', async () => {
    await pollInCallChat();
    if (amCaller) {
        await sendInitialRing();
        await startCall(defaultMode === 'video');
    } else {
        setStatus('Joined. Waiting for caller media...');
    }
});
</script>
</body>
</html>

