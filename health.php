<?php
require_once __DIR__ . '/db/config.php';

$ok = ($conn instanceof mysqli) && @$conn->ping();
header('Content-Type: application/json');
echo json_encode([
    'status' => $ok ? 'ok' : 'degraded',
    'time' => date('c'),
    'db' => $ok ? 'connected' : 'disconnected'
]);
