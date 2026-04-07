<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Buyer') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle Cancel
if (isset($_GET['cancel'])) {
    $booking_id = (int)$_GET['cancel'];
    // Only allow cancelling own pending bookings
    $conn->query("UPDATE bookings SET status = 'Cancelled' WHERE id = $booking_id AND user_id = $user_id AND status = 'Pending'");
    header("Location: bookings.php");
    exit();
}

$sql = "SELECT b.*, r.title, r.city, r.price, r.images 
        FROM bookings b 
        JOIN rooms r ON b.room_id = r.id 
        WHERE b.user_id = $user_id 
        ORDER BY b.created_at DESC";
$result = $conn->query($sql);

include_once("include/header.php");
?>

<div class="container" style="max-width: 1000px; margin: 40px auto; padding: 0 20px;">
    <h2>My Bookings</h2>
    
    <div style="background: #fff; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr style="background: #f8f9fa; text-align: left;">
                    <th style="padding: 15px; border-bottom: 2px solid #dee2e6;">Room</th>
                    <th style="padding: 15px; border-bottom: 2px solid #dee2e6;">Details</th>
                    <th style="padding: 15px; border-bottom: 2px solid #dee2e6;">Status</th>
                    <th style="padding: 15px; border-bottom: 2px solid #dee2e6;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if($result->num_rows > 0): ?>
                    <?php while($row = $result->fetch_assoc()): 
                        $images = explode(',', $row['images']);
                        $thumb = !empty($images[0]) ? '../' . $images[0] : '../assests/img/default-room.jpg';
                    ?>
                    <tr>
                        <td style="padding: 15px; border-bottom: 1px solid #dee2e6; width: 100px;">
                            <img src="<?php echo $thumb; ?>" style="width: 80px; height: 60px; object-fit: cover; border-radius: 4px;">
                        </td>
                        <td style="padding: 15px; border-bottom: 1px solid #dee2e6;">
                            <a href="../room-details.php?id=<?php echo $row['room_id']; ?>" style="font-weight: 600; text-decoration: none; color: #333; font-size: 16px;">
                                <?php echo htmlspecialchars($row['title']); ?>
                            </a>
                            <div style="color: #666; font-size: 14px; margin-top: 5px;">
                                <?php echo htmlspecialchars($row['city']); ?> - Rs <?php echo number_format($row['price']); ?>
                                <br>
                                <small>Booked on: <?php echo date('d M Y', strtotime($row['created_at'])); ?></small>
                            </div>
                        </td>
                        <td style="padding: 15px; border-bottom: 1px solid #dee2e6;">
                            <span style="padding: 5px 10px; border-radius: 20px; font-size: 12px; background: <?php echo $row['status']=='Active'?'#d4edda':($row['status']=='Pending'?'#fff3cd':'#f8d7da'); ?>; color: <?php echo $row['status']=='Active'?'#155724':($row['status']=='Pending'?'#856404':'#721c24'); ?>;">
                                <?php echo $row['status']; ?>
                            </span>
                        </td>
                        <td style="padding: 15px; border-bottom: 1px solid #dee2e6;">
                            <?php if($row['status'] == 'Pending'): ?>
                                <a href="?cancel=<?php echo $row['id']; ?>" onclick="return confirm('Are you sure you want to cancel this booking?');" style="color: #dc3545; text-decoration: none; font-size: 14px;">Cancel</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4" style="padding: 30px; text-align: center; color: #666;">You haven't booked any rooms yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once("include/footer.php"); ?>
