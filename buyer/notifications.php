<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Buyer') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Mark as Read
if (isset($_GET['read'])) {
    $notif_id = (int)$_GET['read'];
    $conn->query("UPDATE notifications SET is_read = 1 WHERE id = $notif_id AND user_id = $user_id");
    
    // Redirect to link if present
    if (isset($_GET['link']) && !empty($_GET['link'])) {
        header("Location: " . $_GET['link']);
        exit();
    }
    header("Location: notifications.php");
    exit();
}

// Mark All as Read
if (isset($_GET['read_all'])) {
    $conn->query("UPDATE notifications SET is_read = 1 WHERE user_id = $user_id");
    header("Location: notifications.php");
    exit();
}

// Fetch Notifications
$sql = "SELECT * FROM notifications WHERE user_id = $user_id ORDER BY created_at DESC";
$result = $conn->query($sql);

include_once("include/header.php");
?>

<div class="container" style="max-width: 800px; margin: 40px auto; padding: 0 20px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <h2>Notifications</h2>
        <?php if ($result->num_rows > 0): ?>
            <a href="?read_all=1" class="btn" style="padding: 8px 15px; font-size: 14px;">Mark All as Read</a>
        <?php endif; ?>
    </div>

    <div class="notifications-list">
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <div style="background: <?php echo $row['is_read'] ? '#fff' : '#f0f7ff'; ?>; padding: 15px; border-radius: 8px; border: 1px solid #eee; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <p style="margin: 0; color: #333; font-weight: <?php echo $row['is_read'] ? 'normal' : 'bold'; ?>;">
                            <?php echo htmlspecialchars($row['message']); ?>
                        </p>
                        <small style="color: #888;"><?php echo date('d M Y h:i A', strtotime($row['created_at'])); ?></small>
                    </div>
                    <?php if ($row['link']): ?>
                        <a href="?read=<?php echo $row['id']; ?>&link=<?php echo urlencode($row['link']); ?>" class="btn" style="padding: 5px 10px; font-size: 12px;">View</a>
                    <?php elseif (!$row['is_read']): ?>
                        <a href="?read=<?php echo $row['id']; ?>" style="color: #2563eb; text-decoration: none; font-size: 12px;">Mark Read</a>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="text-align: center; color: #666; padding: 20px;">No notifications yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php include_once("include/footer.php"); ?>
