<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Buyer') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT r.* FROM rooms r JOIN saved_rooms s ON r.id = s.room_id WHERE s.user_id = ? ORDER BY s.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

include_once("include/header.php");
?>

<h2>My Saved Rooms</h2>

<div class="room-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px; margin-top: 20px;">
    <?php if ($result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>
            <?php 
                $images = explode(',', $row['images']);
                $first_image = !empty($images[0]) ? '../' . $images[0] : '../assests/img/default-room.jpg';
            ?>
            <div class="room-card" style="background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.08);">
                <img src="<?php echo $first_image; ?>" alt="Room" style="width: 100%; height: 200px; object-fit: cover;">
                <div class="room-info" style="padding: 15px;">
                    <h3 style="margin: 0 0 5px; font-size: 18px;"><?php echo htmlspecialchars($row['title']); ?></h3>
                    <p style="color: #666; font-size: 14px;">Location: <?php echo htmlspecialchars($row['city']); ?></p>
                    <p style="color: #2563eb; font-weight: bold;">Rs <?php echo number_format($row['price']); ?>/mo</p>
                    <a href="room-details.php?id=<?php echo $row['id']; ?>" style="display: block; text-align: center; background: #111; color: white; padding: 8px; margin-top: 10px; text-decoration: none; border-radius: 5px;">View Details</a>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>You haven't saved any rooms yet.</p>
    <?php endif; ?>
</div>

<?php
$stmt->close();
include_once("include/footer.php");
?>
