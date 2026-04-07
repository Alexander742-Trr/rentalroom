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
    $owner_id = (int)($_POST['owner_id'] ?? 0);
    $user_id = (int)$_SESSION['user_id'];
    $start_date = $_POST['start_date'] ?? '';
    $end_date = $_POST['end_date'] ?? null;
    if ($end_date === '') {
        $end_date = null;
    }

    if ($room_id > 0 && $owner_id > 0 && $start_date !== '') {
        $check_stmt = $conn->prepare("SELECT id FROM bookings WHERE user_id = ? AND room_id = ? AND status IN ('Pending', 'Active')");
        $check_stmt->bind_param("ii", $user_id, $room_id);
        $check_stmt->execute();
        $check = $check_stmt->get_result();

        if ($check->num_rows === 0) {
            $stmt = $conn->prepare("INSERT INTO bookings (room_id, user_id, owner_id, start_date, end_date) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiiss", $room_id, $user_id, $owner_id, $start_date, $end_date);
            if ($stmt->execute()) {
                $stmt->close();
                $check_stmt->close();
                header("Location: my-rentals.php?msg=booked");
                exit();
            }
            $stmt->close();
        }

        $check_stmt->close();
    }
}

header("Location: index.php");
exit();
?>

