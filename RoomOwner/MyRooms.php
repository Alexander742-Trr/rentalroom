<?php
session_start();
require_once '../db/config.php';
require_once '../include/room_pricing.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Room Owner') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch rooms with current tenant details
$sql = "SELECT r.*, u.name AS tenant_name, u.email AS tenant_email
        FROM rooms r
        LEFT JOIN users u ON r.current_tenant_id = u.id
        WHERE r.user_id = ?
        ORDER BY r.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

include_once("include/header.php");
?>

<div class="page-header">
    <h1>My Rooms</h1>
    <p>Manage your listings</p>
</div>

<div class="room-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; margin-top: 20px;">
    <?php if ($result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>
            <?php 
                // Get first image
                $images = explode(',', $row['images']);
                $first_image = !empty($images[0]) ? '../' . $images[0] : '../assests/img/default-room.jpg';
            ?>
            <div class="room-card" style="background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <img src="<?php echo $first_image; ?>" alt="Room Image" style="width: 100%; height: 200px; object-fit: cover;">
                <div class="room-info" style="padding: 15px;">
                    <h3 style="margin: 0 0 10px; font-size: 18px;"><?php echo htmlspecialchars($row['title']); ?></h3>
                    <p style="margin: 5px 0; color: #666;">Location: <?php echo htmlspecialchars($row['city']) . ', ' . htmlspecialchars($row['area']); ?></p>
                    <?php $pricing = roomPricingMeta($row); ?>
                    <p style="margin: 5px 0; font-weight: bold; color: #2563eb;">Rs <?php echo number_format($pricing['primary_value']); ?> <?php echo $pricing['primary_suffix']; ?></p>
                    <?php if (!empty($pricing['secondary'])): ?>
                        <p style="margin: 5px 0; color:#4b5563; font-size: 13px;"><?php echo htmlspecialchars($pricing['secondary']); ?></p>
                    <?php endif; ?>
                    <p style="font-size: 12px; color: <?php echo $row['status'] == 'Active' ? 'green' : 'red'; ?>;">
                        Status: <?php echo $row['status']; ?>
                    </p>
                    <?php if (!empty($row['tenant_name'])): ?>
                        <p style="font-size:12px; color:#374151; margin-top:6px;">
                            Tenant: <strong><?php echo htmlspecialchars($row['tenant_name']); ?></strong><br>
                            <small><?php echo htmlspecialchars($row['tenant_email']); ?></small>
                        </p>
                    <?php endif; ?>
                    
                    <div class="actions" style="margin-top: 15px; display: flex; gap: 10px;">
                        <a href="edit-room.php?id=<?php echo $row['id']; ?>" style="flex: 1; text-align: center; padding: 8px; background: #f3f4f6; color: #333; text-decoration: none; border-radius: 5px;">Edit</a>
                        <a href="delete-room.php?id=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure you want to delete this room?');" style="flex: 1; text-align: center; padding: 8px; background: #fee2e2; color: #dc2626; text-decoration: none; border-radius: 5px;">Delete</a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <p>You haven't added any rooms yet. <a href="add-room.php">Add your first room</a>.</p>
    <?php endif; ?>
</div>

<?php
$stmt->close();
include_once("include/footer.php");
?>

