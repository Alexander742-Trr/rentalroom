<?php
session_start();
require_once __DIR__ . '/../db/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
    exit();
}

$userId = (int)$_SESSION['user_id'];
$peerId = (int)($_POST['user_id'] ?? 0);
$message = trim((string)($_POST['message'] ?? ''));

if ($peerId <= 0 || $peerId === $userId || $message === '') {
    echo json_encode(['ok' => false, 'error' => 'Invalid payload']);
    exit();
}

$stmt = $conn->prepare('INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)');
$stmt->bind_param('iis', $userId, $peerId, $message);
$stmt->execute();
$id = (int)$stmt->insert_id;
$stmt->close();

echo json_encode(['ok' => true, 'id' => $id]);
