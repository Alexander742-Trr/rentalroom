<?php
session_start();
require_once '../db/config.php';
require_once '../include/security.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Buyer') {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    safeRedirectBack('index.php');
}
requireCsrfPost();

$user_id = (int)$_SESSION['user_id'];
$room_id = (int)($_POST['room_id'] ?? 0);

if ($room_id > 0) {
    $check_stmt = $conn->prepare('SELECT id FROM saved_rooms WHERE user_id = ? AND room_id = ?');
    $check_stmt->bind_param('ii', $user_id, $room_id);
    $check_stmt->execute();
    $exists = $check_stmt->get_result()->num_rows > 0;
    $check_stmt->close();

    if ($exists) {
        $del_stmt = $conn->prepare('DELETE FROM saved_rooms WHERE user_id = ? AND room_id = ?');
        $del_stmt->bind_param('ii', $user_id, $room_id);
        $del_stmt->execute();
        $del_stmt->close();
    } else {
        $ins_stmt = $conn->prepare('INSERT INTO saved_rooms (user_id, room_id) VALUES (?, ?)');
        $ins_stmt->bind_param('ii', $user_id, $room_id);
        $ins_stmt->execute();
        $ins_stmt->close();
    }
}

safeRedirectBack('index.php');
?>

