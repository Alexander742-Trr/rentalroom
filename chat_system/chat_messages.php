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
$contactId = (int)($_GET['user_id'] ?? 0);
if ($contactId <= 0 || $contactId === $userId) {
    echo json_encode(['ok' => false, 'error' => 'Invalid chat user']);
    exit();
}

$stmtUser = $conn->prepare('SELECT id, name, last_seen_at FROM users WHERE id = ? LIMIT 1');
$stmtUser->bind_param('i', $contactId);
$stmtUser->execute();
$contact = $stmtUser->get_result()->fetch_assoc();
$stmtUser->close();

if (!$contact) {
    echo json_encode(['ok' => false, 'error' => 'User not found']);
    exit();
}

$hasIsRead = false;
$colCheck = $conn->query("SHOW COLUMNS FROM messages LIKE 'is_read'");
if ($colCheck && $colCheck->num_rows > 0) {
    $hasIsRead = true;
}
if ($hasIsRead) {
    $stmtRead = $conn->prepare('UPDATE messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?');
    $stmtRead->bind_param('ii', $contactId, $userId);
    $stmtRead->execute();
    $stmtRead->close();
}

$stmt = $conn->prepare('SELECT id, sender_id, receiver_id, message, created_at FROM messages WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?) ORDER BY id ASC');
$stmt->bind_param('iiii', $userId, $contactId, $contactId, $userId);
$stmt->execute();
$res = $stmt->get_result();
$messages = [];
while ($row = $res->fetch_assoc()) {
    $messages[] = $row;
}
$stmt->close();

$online = false;
if (!empty($contact['last_seen_at'])) {
    $online = (strtotime($contact['last_seen_at']) >= (time() - 120));
}

echo json_encode([
    'ok' => true,
    'contact' => [
        'id' => (int)$contact['id'],
        'name' => $contact['name'],
        'online' => $online,
        'last_seen_at' => $contact['last_seen_at']
    ],
    'messages' => $messages
]);


