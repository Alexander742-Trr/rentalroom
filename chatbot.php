<?php
session_start();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'reply' => 'Method not allowed']);
    exit();
}

$raw = trim((string)($_POST['message'] ?? ''));
if ($raw === '') {
    echo json_encode(['ok' => true, 'reply' => 'Please type your question.']);
    exit();
}

$msg = strtolower($raw);
$reply = "I can help with rooms, booking, rent payment, and owner contact. Try: 'book room', 'pay rent', 'view rentals', or 'contact owner'.";

$map = [
    'book' => "To book a room, open room details and click Order Now. Owner confirmation moves booking from Pending to Active.",
    'rent' => "You can pay rent from Buyer panel > My Rentals using Pay Rent. Owner dashboard will reflect payment status.",
    'owner' => "Use Contact Owner or Message from room details. Live call is available from chat and call buttons.",
    'call' => "Audio and video call run directly inside this app. Both users must allow mic/camera permissions.",
    'video' => "Use the Video button to start a video call. Stable internet and HTTPS are recommended for reliability.",
    'forgot' => "Use Forgot Password on login page. Reset link/token flow lets you set a new password.",
    'location' => "Allow location permission on search page to improve nearby room sorting.",
    'blog' => "Open Blogs page for latest rental updates and announcements."
];

foreach ($map as $k => $v) {
    if (strpos($msg, $k) !== false) {
        $reply = $v;
        break;
    }
}

echo json_encode(['ok' => true, 'reply' => $reply]);
