<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../db/config.php';
require_once __DIR__ . '/role_matrix.php';

$blocked_roles = ['Admin', 'Buyer', 'Room Owner'];
if (!isset($_SESSION['user_id']) || in_array($_SESSION['user_role'] ?? '', $blocked_roles, true)) {
    header("Location: ../auth/login.php");
    exit();
}

function mgmtActive($file) {
    return basename($_SERVER['PHP_SELF']) === $file ? 'active' : '';
}

function mgmtCan(string $permission): bool {
    return hasPermission($permission);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Management Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box;font-family:'Poppins',sans-serif}
        body{margin:0;background:#f5f7fb}
        .wrap{display:flex;min-height:100vh}
        .side{width:240px;background:#111827;color:#fff;padding:24px 16px}
        .brand{font-size:20px;font-weight:600;margin-bottom:20px}
        .side a{display:block;color:#fff;text-decoration:none;padding:10px 12px;border-radius:8px;margin-bottom:8px}
        .side a:hover,.side a.active{background:rgba(255,255,255,.18)}
        .main{flex:1;padding:24px}
        .card{background:#fff;border-radius:12px;box-shadow:0 6px 16px rgba(0,0,0,.06);padding:18px}
    </style>
</head>
<body>
<div class="wrap">
    <aside class="side">
        <div class="brand">Management</div>
        <a class="<?php echo mgmtActive('index.php'); ?>" href="index.php">Dashboard</a>
        <a class="<?php echo mgmtActive('matrix.php'); ?>" href="matrix.php">Role Matrix</a>
        <a href="index.php#work">My Work</a>
        <a href="index.php#permissions">My Permissions</a>
        <a href="../blogs.php">Public Blogs</a>
        <a href="../auth/logout.php">Logout</a>
    </aside>
    <main class="main">
