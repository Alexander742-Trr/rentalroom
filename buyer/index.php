<?php
session_start();
require_once '../db/config.php';
require_once '../include/room_pricing.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Buyer') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$preferred_location = trim($_GET['location'] ?? ($_SESSION['preferred_location'] ?? ''));
if ($preferred_location !== '') {
    $_SESSION['preferred_location'] = $preferred_location;
}

// --- Fetch Stats ---
$total_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE user_id = $user_id")->fetch_assoc()['count'];
$active_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE user_id = $user_id AND status = 'Active'")->fetch_assoc()['count'];
$wishlist_count = $conn->query("SELECT COUNT(*) as count FROM wishlist WHERE user_id = $user_id")->fetch_assoc()['count'];

// --- Fetch Recent Bookings ---
$recent_bookings = $conn->query("
    SELECT b.*, r.title, r.city, r.price, r.billing_cycle, r.price_monthly, r.price_daily
    FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    WHERE b.user_id = $user_id 
    ORDER BY b.created_at DESC LIMIT 5
");

// --- Fetch Available Rooms (Recommendations) ---
if ($preferred_location !== '') {
    $loc_like = "%" . $preferred_location . "%";
    $stmt_rooms = $conn->prepare("
        SELECT * FROM rooms
        WHERE status = 'Active'
        ORDER BY (city LIKE ? OR area LIKE ?) DESC, created_at DESC
        LIMIT 6
    ");
    $stmt_rooms->bind_param("ss", $loc_like, $loc_like);
    $stmt_rooms->execute();
    $rooms_res = $stmt_rooms->get_result();
} else {
    $total_active = (int)($conn->query("SELECT COUNT(*) as c FROM rooms WHERE status = 'Active'")->fetch_assoc()['c'] ?? 0);
    $max_offset = max(0, $total_active - 6);
    $random_offset = $max_offset > 0 ? random_int(0, $max_offset) : 0;
    $rooms_res = $conn->query("SELECT * FROM rooms WHERE status = 'Active' ORDER BY created_at DESC LIMIT 6 OFFSET $random_offset");
}

include_once("include/header.php");
?>

<div class="container" style="max-width: 1200px; margin: 40px auto; padding: 0 20px;">
    <h2 style="margin-bottom: 20px;">Buyer Dashboard</h2>
    
    <!-- Stats Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 40px;">
        <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); border-left: 5px solid #007bff;">
            <h3 style="margin: 0; font-size: 36px; color: #333;"><?php echo $total_bookings; ?></h3>
            <p style="margin: 0; color: #666;">Total Bookings</p>
        </div>
        <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); border-left: 5px solid #28a745;">
            <h3 style="margin: 0; font-size: 36px; color: #333;"><?php echo $active_bookings; ?></h3>
            <p style="margin: 0; color: #666;">Active Bookings</p>
        </div>
        <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); border-left: 5px solid #dc3545;">
            <h3 style="margin: 0; font-size: 36px; color: #333;"><?php echo $wishlist_count; ?></h3>
            <p style="margin: 0; color: #666;">Wishlist Items</p>
        </div>
    </div>

    <!-- Recent Bookings -->
    <div style="background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 40px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0;">Recent Bookings</h3>
            <a href="bookings.php" class="btn" style="padding: 5px 15px; font-size: 14px;">View All</a>
        </div>
        
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8f9fa; text-align: left;">
                        <th style="padding: 12px; border-bottom: 2px solid #dee2e6;">Room</th>
                        <th style="padding: 12px; border-bottom: 2px solid #dee2e6;">City</th>
                        <th style="padding: 12px; border-bottom: 2px solid #dee2e6;">Price</th>
                        <th style="padding: 12px; border-bottom: 2px solid #dee2e6;">Date</th>
                        <th style="padding: 12px; border-bottom: 2px solid #dee2e6;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($recent_bookings->num_rows > 0): ?>
                        <?php while($row = $recent_bookings->fetch_assoc()): ?>
                        <tr>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">
                                <a href="../room-details.php?id=<?php echo $row['room_id']; ?>" style="text-decoration: none; font-weight: 600;">
                                    <?php echo htmlspecialchars($row['title']); ?>
                                </a>
                            </td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;"><?php echo htmlspecialchars($row['city']); ?></td>
                            <?php $bookPricing = roomPricingMeta($row); ?>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">Rs <?php echo number_format($bookPricing['primary_value']); ?> <?php echo $bookPricing['primary_suffix']; ?></td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;"><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                            <td style="padding: 12px; border-bottom: 1px solid #dee2e6;">
                                <span style="padding: 5px 10px; border-radius: 20px; font-size: 12px; background: <?php echo $row['status']=='Active'?'#d4edda':($row['status']=='Pending'?'#fff3cd':'#f8d7da'); ?>; color: <?php echo $row['status']=='Active'?'#155724':($row['status']=='Pending'?'#856404':'#721c24'); ?>;">
                                    <?php echo $row['status']; ?>
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" style="padding: 20px; text-align: center; color: #666;">No bookings found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Available Rooms -->
    <div>
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h3 style="margin: 0;">Explore Rooms</h3>
            <a href="search.php" class="btn" style="padding: 5px 15px; font-size: 14px;">Search More</a>
        </div>
        <?php if ($preferred_location !== ''): ?>
            <p style="margin-bottom: 12px; color: #4b5563; font-size: 14px;">Showing results near: <strong><?php echo htmlspecialchars($preferred_location); ?></strong></p>
        <?php endif; ?>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 25px;">
            <?php while($room = $rooms_res->fetch_assoc()): ?>
                <?php 
                    $images = explode(',', $room['images']);
                    $first_image = !empty($images[0]) ? '../' . $images[0] : '../assests/img/default-room.jpg';
                ?>
                <div style="background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.08); transition: transform 0.2s;">
                    <img src="<?php echo $first_image; ?>" alt="Room" style="width: 100%; height: 200px; object-fit: cover;">
                    <div style="padding: 15px;">
                        <h3 style="margin: 0 0 5px; font-size: 18px;"><?php echo htmlspecialchars($room['title']); ?></h3>
                        <p style="color: #666; font-size: 14px; margin-bottom: 10px;">
                            Location: <?php echo htmlspecialchars($room['city']) . ', ' . htmlspecialchars($room['area']); ?>
                        </p>
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <?php $roomPricing = roomPricingMeta($room); ?>
                            <span style="color: #2563eb; font-weight: bold; font-size: 16px;">Rs <?php echo number_format($roomPricing['primary_value']); ?> <?php echo $roomPricing['primary_suffix']; ?></span>
                            <a href="../room-details.php?id=<?php echo $room['id']; ?>" style="background: #111; color: white; padding: 8px 12px; text-decoration: none; border-radius: 5px; font-size: 13px;">View Details</a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
            <?php if($rooms_res->num_rows == 0): ?>
                <p style="color: #666;">No rooms available at the moment.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
include_once("include/footer.php");
?>

