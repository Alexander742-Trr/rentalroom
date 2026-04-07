<?php
require_once __DIR__ . '/../bootstrap.php';

apiRequireMethod('GET');

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = (int)($_GET['limit'] ?? 12);
if ($limit < 1) {
    $limit = 12;
}
if ($limit > 30) {
    $limit = 30;
}
$offset = ($page - 1) * $limit;

$city = trim((string)($_GET['city'] ?? ''));
$status = 'Active';

$sql = "SELECT id, user_id, title, price, billing_cycle, price_monthly, price_daily, city, area, images, rent_type, latitude, longitude, created_at FROM rooms WHERE status = ?";
$types = 's';
$params = [$status];

if ($city !== '') {
    $sql .= ' AND city LIKE ?';
    $types .= 's';
    $params[] = '%' . $city . '%';
}

$sql .= ' ORDER BY created_at DESC LIMIT ? OFFSET ?';
$types .= 'ii';
$params[] = $limit;
$params[] = $offset;

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

apiRespond(['ok' => true, 'page' => $page, 'limit' => $limit, 'rooms' => $rows]);
?>
