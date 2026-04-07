<?php
session_start();
require_once '../db/config.php';
$errors = [];

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Room Owner') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// --- Fetch Statistics ---
// 1. Total Rooms
$sql_total = "SELECT COUNT(*) as total FROM rooms WHERE user_id = $user_id";
$res_total = $conn->query($sql_total);
$total_rooms = $res_total->fetch_assoc()['total'];

// 2. Active Listings
$sql_active = "SELECT COUNT(*) as active FROM rooms WHERE user_id = $user_id AND status = 'Active'";
$res_active = $conn->query($sql_active);
$active_listings = $res_active->fetch_assoc()['active'];

// 3. Total Views
$sql_views = "SELECT SUM(views) as total_views FROM rooms WHERE user_id = $user_id";
$res_views = $conn->query($sql_views);
$row_views = $res_views->fetch_assoc();
$total_views = $row_views['total_views'] ? $row_views['total_views'] : 0;

// --- Fetch Profile Info ---
$sql_profile = "SELECT u.name, u.email, p.profile_image FROM users u LEFT JOIN profiles p ON u.id = p.user_id WHERE u.id = $user_id";
$res_profile = $conn->query($sql_profile);
$profile = $res_profile->fetch_assoc();

include_once("include/header.php");
?>

<div class="page-header">
    <h1>Dashboard</h1>
    <p>Welcome back, <?php echo htmlspecialchars($profile['name']); ?>!</p>
</div>

<!-- Profile Summary -->
<div class="profile-summary" style="display: flex; align-items: center; gap: 20px; background: #fff; padding: 20px; border-radius: 10px; margin-bottom: 30px; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
    <img src="../<?php echo !empty($profile['profile_image']) ? $profile['profile_image'] : 'assests/img/default-avatar.png'; ?>" alt="Profile" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover;">
    <div>
        <h2 style="margin: 0; font-size: 20px;"><?php echo htmlspecialchars($profile['name']); ?></h2>
        <p style="margin: 5px 0; color: #666;"><?php echo htmlspecialchars($profile['email']); ?></p>
        <a href="editprofile.php" style="color: #2563eb; text-decoration: none; font-size: 14px;">Edit Profile &rarr;</a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
    <div class="stat-card" style="background: #fff; padding: 20px; border-radius: 10px; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
        <h3 style="font-size: 36px; margin: 0; color: #2563eb;"><?php echo $total_rooms; ?></h3>
        <p style="color: #666; margin-top: 5px;">Total Rooms</p>
    </div>
    
    <div class="stat-card" style="background: #fff; padding: 20px; border-radius: 10px; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
        <h3 style="font-size: 36px; margin: 0; color: #10b981;"><?php echo $active_listings; ?></h3>
        <p style="color: #666; margin-top: 5px;">Active Listings</p>
    </div>
    
    <div class="stat-card" style="background: #fff; padding: 20px; border-radius: 10px; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
        <h3 style="font-size: 36px; margin: 0; color: #f59e0b;"><?php echo $total_views; ?></h3>
        <p style="color: #666; margin-top: 5px;">Total Views</p>
    </div>
</div>

<?php
include_once("include/footer.php");
?>

