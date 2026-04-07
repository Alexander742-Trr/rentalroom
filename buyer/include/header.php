<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
function buyerNavActive($file) {
    $selfPath = str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? '');
    return strpos($selfPath, '/buyer/' . $file) !== false ? 'active' : '';
}

// Support include usage both from /buyer/* and external modules like /chat_system/*
$selfPath = str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? '');
$buyerBase = (strpos($selfPath, '/buyer/') !== false) ? '' : '../buyer/';
$kycActive = (strpos($selfPath, '/kyc/') !== false) ? 'active' : '';

// Check Maintenance Mode (assuming $conn is available from parent include)
if (isset($conn)) {
    $m_res = $conn->query("SELECT maintenance_mode FROM settings WHERE id = 1");
    if ($m_res && ($m_check = $m_res->fetch_assoc())) {
        if (!empty($m_check['maintenance_mode']) && (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'Admin')) {
            die('<div style="display:flex;justify-content:center;align-items:center;height:100vh;flex-direction:column;font-family:sans-serif;text-align:center;"><h1>Site Under Maintenance</h1><p>We are currently performing scheduled maintenance.</p><a href="../auth/logout.php" style="color:red;">Logout</a></div>');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Roomify - Buyer Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assests/css/main.css">
</head>
<body>

<header class="navbar">
    <div class="logo">Roomify</div>
    <nav>
        <a href="<?php echo $buyerBase; ?>index.php" class="<?php echo buyerNavActive('index.php'); ?>">Dashboard</a>
        <a href="<?php echo $buyerBase; ?>search.php" class="<?php echo buyerNavActive('search.php'); ?>">Search Rooms</a>
        <a href="<?php echo $buyerBase; ?>bookings.php" class="<?php echo buyerNavActive('bookings.php'); ?>">My Bookings</a>
        <a href="<?php echo $buyerBase; ?>wishlist.php" class="<?php echo buyerNavActive('wishlist.php'); ?>">Wishlist</a>
        <a href="<?php echo $buyerBase; ?>notifications.php" class="<?php echo buyerNavActive('notifications.php'); ?>">Notifications</a>
        <a href="<?php echo $buyerBase; ?>messages.php" class="<?php echo buyerNavActive('messages.php'); ?>">Messages</a>
        <a href="<?php echo $buyerBase; ?>my-rentals.php" class="<?php echo buyerNavActive('my-rentals.php'); ?>">My Rentals</a>
        <a href="<?php echo $buyerBase; ?>saved-rooms.php" class="<?php echo buyerNavActive('saved-rooms.php'); ?>">Saved Rooms</a>
        <a href="../kyc/buyer.php" class="<?php echo $kycActive; ?>">KYC</a>
        <a href="<?php echo $buyerBase; ?>profile.php" class="<?php echo buyerNavActive('profile.php'); ?>">My Profile</a>
        <span style="color: #ccc; margin: 0 10px;">|</span>
        <a href="../auth/logout.php" style="color: #ff4d4d;">Logout</a>
    </nav>
</header>
<div class="container" style="padding: 20px;">
