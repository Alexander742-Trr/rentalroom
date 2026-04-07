<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
function ownerNavActive($file) {
    $selfPath = str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? '');
    return strpos($selfPath, '/RoomOwner/' . $file) !== false ? 'active' : '';
}

// Support include usage both from /RoomOwner/* and external modules like /chat_system/*
$selfPath = str_replace('\\', '/', $_SERVER['PHP_SELF'] ?? '');
$ownerBase = (strpos($selfPath, '/RoomOwner/') !== false) ? '' : '../RoomOwner/';
$kycActive = (strpos($selfPath, '/kyc/') !== false) ? 'active' : '';

// Check Maintenance Mode
if (isset($conn) && $conn instanceof mysqli && @$conn->ping()) {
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
    <title>Room Owner Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assests/css/dashboard.css">

    <style>
        * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Poppins', sans-serif;
}

/* ===== LAYOUT ===== */
.dashboard {
    display: flex;
    min-height: 100vh;
    background: #F9FAFB;
}

/* ===== SIDEBAR ===== */
.sidebar {
    width: 230px;
    background: #0e0e0e;
    padding: 30px 20px;
    color: white;
}

.logo {
    margin-bottom: 40px;
    font-size: 22px;
    text-align: center;
}

.sidebar nav a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 10px;
    font-size: 14px;
}

.sidebar nav a:hover,
.sidebar nav .active {
    background: rgba(255, 255, 255, 0.2);
}

/* ===== MAIN ===== */
.main {
    flex: 1;
    padding: 30px 40px;
}

/* ===== TOP BAR ===== */
.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.topbar h1 {
    font-size: 24px;
}

.add-btn {
    padding: 10px 18px;
    background: #22C55E;
    border: none;
    color: white;
    border-radius: 8px;
    cursor: pointer;
}

/* ===== STATS ===== */
.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 40px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
}

.card h3 {
    font-size: 28px;
    color: #131314;
}

.card p {
    color: #6B7280;
}

/* ===== ROOMS TABLE ===== */
.rooms h2 {
    margin-bottom: 15px;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: white;
    border-radius: 10px;
    overflow: hidden;
}

thead {
    background: #EEF2FF;
}

th, td {
    padding: 14px;
    text-align: left;
    font-size: 14px;
}

tbody tr {
    border-bottom: 1px solid #E5E7EB;
}

.active {
    color: #22C55E;
    font-weight: 600;
}

.inactive {
    color: #EF4444;
    font-weight: 600;
}

td button {
    padding: 6px 12px;
    border: none;
    border-radius: 6px;
    background: #141314;
    color: white;
    cursor: pointer;
}
.edit-btn {
  background: #fbc02d;
  border: none;
  padding: 5px 10px;
  margin-right: 5px;
  cursor: pointer;
  border-radius: 4px;
}

.delete-btn {
  background: #e53935;
  color: white;
  border: none;
  padding: 5px 10px;
  cursor: pointer;
  border-radius: 4px;
}


/* ===== RESPONSIVE ===== */
@media (max-width: 900px) {
    .dashboard {
        flex-direction: column;
    }

    .sidebar {
        width: 100%;
        display: flex;
        justify-content: space-around;
    }

    .sidebar nav {
        display: flex;
        gap: 10px;
    }
}

/* ===== OWNER EXTRA PAGES ===== */
.page-header {
    margin-bottom: 20px;
}

.page-header h1 {
    font-size: 26px;
    margin-bottom: 6px;
}

.page-header p {
    color: #6B7280;
}

.form-card {
    background: #fff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    max-width: 980px;
}

.grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
}

.field {
    margin-bottom: 20px;
}

.field label {
    display: block;
    font-size: 14px;
    margin-bottom: 6px;
    color: #374151;
}

.field input,
.field textarea,
.field select {
    width: 100%;
    padding: 12px;
    border-radius: 8px;
    border: 1px solid #D1D5DB;
    outline: none;
}

.field input:focus,
.field textarea:focus,
.field select:focus {
    border-color: #111827;
}

.upload-box {
    border: 2px dashed #CBD5E1;
    padding: 25px;
    text-align: center;
    border-radius: 10px;
    color: #6B7280;
}

.upload-box input {
    display: block;
    margin: 0 auto 10px;
}

.submit-btn {
    background: #22C55E;
    color: #fff;
    border: none;
    padding: 14px 28px;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
}

.submit-btn:hover {
    background: #16A34A;
}

.preview {
    display: flex;
    gap: 10px;
    margin-top: 15px;
    flex-wrap: wrap;
}

.preview img {
    width: 120px;
    height: 90px;
    object-fit: cover;
    border-radius: 8px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.form-container {
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
    padding: 24px;
    max-width: 1100px;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 24px;
}

.form-column {
    min-width: 0;
}

.form-group {
    margin-bottom: 16px;
}

.form-group label {
    display: block;
    margin-bottom: 6px;
    color: #374151;
    font-size: 14px;
    font-weight: 600;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 10px 12px;
    border: 1px solid #d1d5db;
    border-radius: 8px;
    outline: none;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    border-color: #111827;
}

.profile-preview {
    width: 80px;
    height: 80px;
    object-fit: cover;
    border-radius: 50%;
    display: block;
    margin-bottom: 10px;
    border: 2px solid #e5e7eb;
}

/* ===== CHAT LIST ===== */
.messages-list {
    margin-top: 20px;
    border: 1px solid #e5e7eb;
    border-radius: 10px;
    overflow: hidden;
    background: #fff;
}

.chat-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px;
    border-bottom: 1px solid #eef2f7;
}

.chat-item:last-child {
    border-bottom: 0;
}

.chat-link {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: inherit;
    flex: 1;
}

.chat-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    object-fit: cover;
}

.chat-badge {
    margin-left: auto;
    background: #ef4444;
    color: #fff;
    border-radius: 999px;
    padding: 2px 8px;
    font-size: 12px;
}

.chat-actions {
    display: flex;
    gap: 8px;
}

.chat-actions a {
    text-decoration: none;
    color: #fff;
    padding: 6px 10px;
    border-radius: 6px;
    font-size: 12px;
}

.chat-call {
    background: #16a34a;
}

.chat-video {
    background: #0284c7;
}

.form-actions {
    margin-top: 8px;
}

.btn-submit {
    background: #22C55E;
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 12px 18px;
    font-weight: 600;
    cursor: pointer;
}

.btn-submit:hover {
    background: #16A34A;
}

.alert {
    padding: 12px 14px;
    border-radius: 8px;
    margin-bottom: 16px;
}

.alert-danger {
    background: #fee2e2;
    color: #991b1b;
}

.alert-success {
    background: #dcfce7;
    color: #166534;
}
    </style>
</head>

<body>

<div class="dashboard">
    <aside class="sidebar">
        <h2 class="logo">Roomify</h2>
        <nav>
            <a href="<?php echo $ownerBase; ?>index.php" class="<?php echo ownerNavActive('index.php'); ?>">Dashboard</a>
            <a href="<?php echo $ownerBase; ?>add-room.php" class="<?php echo ownerNavActive('add-room.php'); ?>">Add Room</a>
            <a href="<?php echo $ownerBase; ?>MyRooms.php" class="<?php echo ownerNavActive('MyRooms.php'); ?>">My Rooms</a>
            <a href="<?php echo $ownerBase; ?>manage-rentals.php" class="<?php echo ownerNavActive('manage-rentals.php'); ?>">Manage Rentals</a>
            <a href="<?php echo $ownerBase; ?>messages.php" class="<?php echo ownerNavActive('messages.php'); ?>">Messages</a>
            <a href="../kyc/owner.php" class="<?php echo $kycActive; ?>">KYC</a>
            <a href="<?php echo $ownerBase; ?>editprofile.php" class="<?php echo ownerNavActive('editprofile.php'); ?>">Profile</a>
            <a href="../auth/logout.php" class="logout-btn">Logout</a>
        </nav>
    </aside>
    <main class="main">
