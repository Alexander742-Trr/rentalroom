<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role = $_SESSION['user_role'] ?? '';
$isLoggedIn = isset($_SESSION['user_id']);
$script = basename($_SERVER['PHP_SELF'] ?? '');
function publicNavActive(string $file, string $script): string {
    return $script === $file ? 'active' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Roomify - Find Your Room</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assests/css/main.css">
</head>
<body>
<header class="navbar">
    <div class="logo">Roomify</div>
    <nav>
        <a href="index.php" class="<?php echo publicNavActive('index.php', $script); ?>">Home</a>
        <a href="BrowseRooms.php" class="<?php echo publicNavActive('BrowseRooms.php', $script); ?>">Browse Rooms</a>
        <a href="blogs.php" class="<?php echo publicNavActive('blogs.php', $script); ?>">Blogs</a>
        <?php if ($isLoggedIn): ?>
            <?php if ($role === 'Buyer'): ?>
                <a href="buyer/index.php">Buyer Panel</a>
            <?php elseif ($role === 'Room Owner'): ?>
                <a href="RoomOwner/index.php">Owner Panel</a>
            <?php elseif ($role === 'Admin'): ?>
                <a href="admin/index.php">Admin Panel</a>
            <?php else: ?>
                <a href="management/index.php">Management Panel</a>
            <?php endif; ?>
            <a href="auth/logout.php" style="color:#ff7171;">Logout</a>
        <?php else: ?>
            <a href="auth/login.php">Login</a>
            <a href="auth/register.php" class="btn">Register</a>
        <?php endif; ?>
    </nav>
</header>
