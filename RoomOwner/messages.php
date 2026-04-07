<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Room Owner') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch Messages
$sql = "SELECT DISTINCT CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END as contact_id, 
        u.name as contact_name, u.last_seen_at, p.profile_image as contact_image
        FROM messages m 
        JOIN users u ON (CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END) = u.id
        LEFT JOIN profiles p ON p.user_id = u.id
        WHERE sender_id = ? OR receiver_id = ?";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param("iiii", $user_id, $user_id, $user_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$unread_map = [];
$has_is_read = false;
$col_check = $conn->query("SHOW COLUMNS FROM messages LIKE 'is_read'");
if ($col_check && $col_check->num_rows > 0) {
    $has_is_read = true;
}
if ($has_is_read) {
    $stmt_unread = $conn->prepare("SELECT sender_id, COUNT(*) as unread_count FROM messages WHERE receiver_id = ? AND is_read = 0 GROUP BY sender_id");
    $stmt_unread->bind_param("i", $user_id);
    $stmt_unread->execute();
    $unread_result = $stmt_unread->get_result();
    while ($u = $unread_result->fetch_assoc()) {
        $unread_map[(int)$u['sender_id']] = (int)$u['unread_count'];
    }
    $stmt_unread->close();
}

include_once("include/header.php");
?>

<style>
.messages-page-title {
    margin: 0 0 14px;
    font-size: 24px;
}
.messages-list {
    margin-top: 10px;
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    overflow: hidden;
    background: #fff;
    box-shadow: 0 6px 16px rgba(0,0,0,0.06);
}
.chat-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 14px;
    border-bottom: 1px solid #eef2f7;
}
.chat-item:last-child { border-bottom: 0; }
.chat-link {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: inherit;
    flex: 1;
}
.chat-avatar {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    object-fit: cover;
    border: 1px solid #e5e7eb;
}
.chat-badge {
    margin-left: auto;
    background: #ef4444;
    color: #fff;
    border-radius: 999px;
    padding: 2px 8px;
    font-size: 12px;
}
.chat-actions { display: flex; gap: 8px; }
.chat-actions a {
    text-decoration: none;
    color: #fff;
    padding: 6px 10px;
    border-radius: 6px;
    font-size: 12px;
}
.chat-call { background: #16a34a; }
.chat-video { background: #0284c7; }
</style>

<h2 class="messages-page-title">Chats</h2>
<div class="messages-list">
    <?php if ($result->num_rows === 0): ?>
        <div style="padding:18px; color:#6b7280;">No chats yet.</div>
    <?php endif; ?>
    <?php while($row = $result->fetch_assoc()): ?>
        <?php $avatar = !empty($row['contact_image']) ? ('../' . $row['contact_image']) : '../assests/img/default-avatar.png'; ?>
        <div class="chat-item">
            <a class="chat-link" href="../chat_system/chat.php?user_id=<?php echo $row['contact_id']; ?>">
                <img src="<?php echo htmlspecialchars($avatar); ?>" class="chat-avatar" alt="avatar">
                <div>
                    <strong><?php echo htmlspecialchars($row['contact_name']); ?></strong><br>
                    <?php $is_online = !empty($row['last_seen_at']) && strtotime($row['last_seen_at']) >= (time() - 120); ?>
                    <small style="color:<?php echo $is_online ? '#16a34a' : '#6b7280'; ?>;"><?php echo $is_online ? 'Online' : 'Offline'; ?></small>
                </div>
                <?php if (!empty($unread_map[(int)$row['contact_id']])): ?>
                    <span class="chat-badge"><?php echo $unread_map[(int)$row['contact_id']]; ?></span>
                <?php endif; ?>
            </a>
            <div class="chat-actions">
                <a class="chat-call" href="../chat_system/call.php?user_id=<?php echo (int)$row['contact_id']; ?>&mode=audio">Call</a>
                <a class="chat-video" href="../chat_system/call.php?user_id=<?php echo (int)$row['contact_id']; ?>&mode=video">Video</a>
            </div>
        </div>
    <?php endwhile; ?>
</div>
<?php include_once("include/footer.php"); ?>


