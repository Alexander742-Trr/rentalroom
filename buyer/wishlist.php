<?php
session_start();
require_once '../db/config.php';
require_once '../include/security.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Buyer') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$limit = 12;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_room_id'])) {
    requireCsrfPost();
    $room_id = (int)$_POST['remove_room_id'];
    $del_stmt = $conn->prepare('DELETE FROM wishlist WHERE user_id = ? AND room_id = ?');
    $del_stmt->bind_param('ii', $user_id, $room_id);
    $del_stmt->execute();
    $del_stmt->close();
    header('Location: wishlist.php?page=' . $page);
    exit();
}

$count_stmt = $conn->prepare('SELECT COUNT(*) as total FROM wishlist WHERE user_id = ?');
$count_stmt->bind_param('i', $user_id);
$count_stmt->execute();
$total_rows = (int)($count_stmt->get_result()->fetch_assoc()['total'] ?? 0);
$count_stmt->close();
$total_pages = max(1, (int)ceil($total_rows / $limit));

$sql = "SELECT r.*
        FROM wishlist w
        JOIN rooms r ON w.room_id = r.id
        WHERE w.user_id = ?
        ORDER BY w.created_at DESC
        LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('iii', $user_id, $limit, $offset);
$stmt->execute();
$result = $stmt->get_result();

include_once('include/header.php');
?>

<div class="container" style="max-width: 1200px; margin: 40px auto; padding: 0 20px;">
    <h2>My Wishlist</h2>

    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; margin-top: 20px;">
        <?php if ($result->num_rows > 0): ?>
            <?php while($row = $result->fetch_assoc()): ?>
                <?php
                    $images = explode(',', $row['images']);
                    $first_image = !empty($images[0]) ? '../' . $images[0] : '../assests/img/default-room.jpg';
                ?>
                <div style="background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.08); position: relative;">
                    <form method="POST" style="position:absolute;top:10px;right:10px;">
                        <?php echo csrfField(); ?>
                        <input type="hidden" name="remove_room_id" value="<?php echo (int)$row['id']; ?>">
                        <button type="submit" onclick="return confirm('Remove from wishlist?');" style="background: rgba(255,255,255,0.9); border: none; border-radius: 50%; width: 30px; height: 30px; color: #dc3545; font-weight: bold; cursor:pointer;">&times;</button>
                    </form>

                    <img src="<?php echo $first_image; ?>" alt="Room" style="width: 100%; height: 200px; object-fit: cover;">
                    <div style="padding: 15px;">
                        <h3 style="margin: 0 0 5px; font-size: 18px;"><?php echo htmlspecialchars($row['title']); ?></h3>
                        <p style="color: #666; font-size: 14px; margin-bottom: 10px;">
                            <?php echo htmlspecialchars($row['city']) . ', ' . htmlspecialchars($row['area']); ?>
                        </p>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: #2563eb; font-weight: bold; font-size: 16px;">Rs<?php echo number_format($row['price']); ?>/mo</span>
                            <a href="../room-details.php?id=<?php echo (int)$row['id']; ?>" style="background: #111; color: white; padding: 8px 12px; text-decoration: none; border-radius: 5px; font-size: 13px;">View Details</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="grid-column: 1/-1; text-align: center; padding: 40px; color: #666;">
                <h3>Your wishlist is empty.</h3>
                <p><a href="../index.php">Browse rooms</a> to add some!</p>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($total_pages > 1): ?>
        <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:25px;">
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>" style="padding:8px 12px; border-radius:6px; text-decoration:none; border:1px solid #d1d5db; <?php echo ($i === $page) ? 'background:#111827;color:#fff;border-color:#111827;' : 'color:#111827;'; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<?php
$stmt->close();
include_once('include/footer.php');
?>

