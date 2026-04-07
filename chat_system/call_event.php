<?php
session_start();
require_once __DIR__ . '/../db/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit();
}

$me = (int)$_SESSION['user_id'];
$action = $_POST['action'] ?? '';

function addCallChatEvent(mysqli $conn, int $senderId, int $receiverId, string $status, string $type, int $duration, int $callId): void {
    $payload = '__CALL__|' . $status . '|' . $type . '|' . $duration . '|' . $callId;
    $stmt = $conn->prepare('INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)');
    $stmt->bind_param('iis', $senderId, $receiverId, $payload);
    $stmt->execute();
    $stmt->close();
}

if ($action === 'start') {
    $peer = (int)($_POST['peer_id'] ?? 0);
    $type = ($_POST['type'] ?? '') === 'video' ? 'video' : 'audio';
    if ($peer <= 0 || $peer === $me) {
        echo json_encode(['ok' => false, 'error' => 'Invalid peer']);
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO call_logs (caller_id, receiver_id, call_type, status, ring_started_at) VALUES (?, ?, ?, 'ringing', NOW())");
    $stmt->bind_param('iis', $me, $peer, $type);
    $stmt->execute();
    $callId = (int)$stmt->insert_id;
    $stmt->close();

    // Cleanup stale signaling packets between these two users.
    $clean = $conn->prepare("DELETE FROM call_signals WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)");
    $clean->bind_param('iiii', $me, $peer, $peer, $me);
    $clean->execute();
    $clean->close();

    echo json_encode(['ok' => true, 'call_id' => $callId]);
    exit();
}

$callId = (int)($_POST['call_id'] ?? 0);
if ($callId <= 0) {
    echo json_encode(['ok' => false, 'error' => 'Invalid call']);
    exit();
}

$stmt = $conn->prepare('SELECT id, caller_id, receiver_id, call_type, status, started_at FROM call_logs WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $callId);
$stmt->execute();
$call = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$call) {
    echo json_encode(['ok' => false, 'error' => 'Call not found']);
    exit();
}

$caller = (int)$call['caller_id'];
$receiver = (int)$call['receiver_id'];
if ($me !== $caller && $me !== $receiver) {
    echo json_encode(['ok' => false, 'error' => 'Forbidden']);
    exit();
}

if ($action === 'accept') {
    if ($me !== $receiver || $call['status'] !== 'ringing') {
        echo json_encode(['ok' => false, 'error' => 'Cannot accept']);
        exit();
    }
    $upd = $conn->prepare("UPDATE call_logs SET status = 'ongoing', started_at = NOW() WHERE id = ?");
    $upd->bind_param('i', $callId);
    $upd->execute();
    $upd->close();
    echo json_encode(['ok' => true]);
    exit();
}

if ($action === 'reject') {
    if ($me !== $receiver || $call['status'] !== 'ringing') {
        echo json_encode(['ok' => false, 'error' => 'Cannot reject']);
        exit();
    }
    $upd = $conn->prepare("UPDATE call_logs SET status = 'rejected', ended_at = NOW(), duration_sec = 0 WHERE id = ?");
    $upd->bind_param('i', $callId);
    $upd->execute();
    $upd->close();

    addCallChatEvent($conn, $receiver, $caller, 'rejected', $call['call_type'], 0, $callId);
    echo json_encode(['ok' => true]);
    exit();
}

if ($action === 'end') {
    $finalStatus = 'completed';
    $duration = 0;

    if ($call['status'] === 'ringing') {
        $finalStatus = 'missed';
    } elseif ($call['status'] === 'ongoing') {
        $durStmt = $conn->prepare('SELECT TIMESTAMPDIFF(SECOND, started_at, NOW()) AS d FROM call_logs WHERE id = ?');
        $durStmt->bind_param('i', $callId);
        $durStmt->execute();
        $durationRow = $durStmt->get_result()->fetch_assoc();
        $durStmt->close();
        $duration = max(0, (int)($durationRow['d'] ?? 0));
    } else {
        echo json_encode(['ok' => true]);
        exit();
    }

    $upd = $conn->prepare('UPDATE call_logs SET status = ?, ended_at = NOW(), duration_sec = ? WHERE id = ?');
    $upd->bind_param('sii', $finalStatus, $duration, $callId);
    $upd->execute();
    $upd->close();

    $peer = ($me === $caller) ? $receiver : $caller;
    addCallChatEvent($conn, $me, $peer, $finalStatus, $call['call_type'], $duration, $callId);

    echo json_encode(['ok' => true, 'status' => $finalStatus, 'duration' => $duration]);
    exit();
}

echo json_encode(['ok' => false, 'error' => 'Unknown action']);

