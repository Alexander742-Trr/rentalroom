<?php
require_once __DIR__ . '/../bootstrap.php';

apiRequireMethod('GET');
$userId = apiRequireLogin(['Buyer', 'Room Owner']);

$stmt = $conn->prepare('SELECT user_role, kyc_level, document_type, document_number, status, review_note, created_at, updated_at FROM kyc_requests WHERE user_id = ? LIMIT 1');
$stmt->bind_param('i', $userId);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    apiRespond(['ok' => true, 'exists' => false, 'status' => 'Not Submitted']);
}

apiRespond(['ok' => true, 'exists' => true, 'data' => $row]);
?>
