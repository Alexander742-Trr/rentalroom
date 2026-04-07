<?php
require_once __DIR__ . '/bootstrap.php';
apiRespond([
    'ok' => true,
    'service' => 'Roomify API',
    'version' => 'v1',
    'endpoints' => [
        'GET /api/rooms/list.php',
        'GET /api/rooms/details.php?id={room_id}',
        'GET /api/kyc/status.php (auth)',
        'POST /api/kyc/submit.php (auth+csrf)'
    ]
]);
?>
