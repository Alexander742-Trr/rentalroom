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

// Auto-expire stale ringing calls (45s)
$expire = $conn->prepare("UPDATE call_logs SET status = 'missed', ended_at = NOW(), duration_sec = 0 WHERE receiver_id = ? AND status = 'ringing' AND ring_started_at IS NOT NULL AND TIMESTAMPDIFF(SECOND, ring_started_at, NOW()) > 45");
$expire->bind_param('i', $me);
$expire->execute();
$expire->close();

$stmt = $conn->prepare("SELECT c.id, c.caller_id, c.receiver_id, c.call_type, c.status, c.ring_started_at, u.name AS caller_name FROM call_logs c JOIN users u ON u.id = c.caller_id WHERE c.receiver_id = ? AND c.status = 'ringing' ORDER BY c.id DESC LIMIT 1");
$stmt->bind_param('i', $me);
$stmt->execute();
$call = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$call) {
    echo json_encode(['ok' => true, 'incoming' => null]);
    exit();
}

echo json_encode(['ok' => true, 'incoming' => $call]);

