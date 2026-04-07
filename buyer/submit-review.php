<?php
session_start();
require_once '../db/config.php';
require_once '../include/security.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Buyer') {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    requireCsrfPost();

    $room_id = (int)($_POST['room_id'] ?? 0);
    $user_id = (int)$_SESSION['user_id'];
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($room_id > 0 && $rating >= 1 && $rating <= 5 && $comment !== '') {
        $check_stmt = $conn->prepare("SELECT id FROM bookings WHERE user_id = ? AND room_id = ? AND status IN ('Active', 'Completed')");
        $check_stmt->bind_param("ii", $user_id, $room_id);
        $check_stmt->execute();
        $has_booking = $check_stmt->get_result()->num_rows > 0;
        $check_stmt->close();

        if ($has_booking) {
            $stmt = $conn->prepare("INSERT INTO reviews (room_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("iiis", $room_id, $user_id, $rating, $comment);
            $stmt->execute();
            $stmt->close();
        }
    }

    header("Location: room-details.php?id=" . $room_id);
    exit();
}

header("Location: index.php");
exit();
?>

