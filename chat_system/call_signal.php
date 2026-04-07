<?php
session_start();
require_once __DIR__ . '/../db/config.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit();
}

header('Content-Type: application/json');
$me = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $peer = (int)($_POST['peer_id'] ?? 0);
    $type = $_POST['type'] ?? '';
    $payload = $_POST['payload'] ?? '';
    $allowed = ['offer', 'answer', 'candidate', 'ring', 'accept', 'reject', 'hangup'];

    if ($peer <= 0 || !in_array($type, $allowed, true) || $payload === '') {
        echo json_encode(['ok' => false, 'error' => 'Invalid payload']);
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO call_signals (sender_id, receiver_id, signal_type, payload) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiss", $me, $peer, $type, $payload);
    $stmt->execute();
    $id = $stmt->insert_id;
    $stmt->close();
    echo json_encode(['ok' => true, 'id' => $id]);
    exit();
}

$peer = (int)($_GET['peer_id'] ?? 0);
$since = (int)($_GET['since'] ?? 0);
if ($peer <= 0) {
    echo json_encode(['ok' => false, 'error' => 'Invalid peer']);
    exit();
}

$stmt = $conn->prepare("SELECT id, signal_type, payload, sender_id, created_at FROM call_signals WHERE receiver_id = ? AND sender_id = ? AND id > ? ORDER BY id ASC");
$stmt->bind_param("iii", $me, $peer, $since);
$stmt->execute();
$res = $stmt->get_result();
$signals = [];
while ($row = $res->fetch_assoc()) {
    $signals[] = $row;
}
$stmt->close();

echo json_encode(['ok' => true, 'signals' => $signals]);


