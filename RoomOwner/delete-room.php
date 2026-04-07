<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Room Owner') {
    header("Location: ../auth/login.php");
    exit();
}

if (isset($_GET['id'])) {
    $room_id = $_GET['id'];
    $user_id = $_SESSION['user_id'];

    // Ensure the user owns the room before deleting
    $stmt = $conn->prepare("DELETE FROM rooms WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $room_id, $user_id);
    $stmt->execute();
    $stmt->close();
}

header("Location: MyRooms.php");
exit();
?>
