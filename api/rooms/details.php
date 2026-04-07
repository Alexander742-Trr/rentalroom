<?php
require_once __DIR__ . '/../bootstrap.php';

apiRequireMethod('GET');
$roomId = (int)($_GET['id'] ?? 0);
if ($roomId <= 0) {
    apiRespond(['ok' => false, 'message' => 'Invalid room id'], 422);
}

$sql = "SELECT r.*, u.name AS owner_name, u.email AS owner_email, p.phone_number
        FROM rooms r
        JOIN users u ON r.user_id = u.id
        LEFT JOIN profiles p ON p.user_id = u.id
        WHERE r.id = ? LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $roomId);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    apiRespond(['ok' => false, 'message' => 'Room not found'], 404);
}

apiRespond(['ok' => true, 'room' => $room]);
?>
