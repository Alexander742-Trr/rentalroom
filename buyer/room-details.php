<?php
session_start();
require_once '../db/config.php';
require_once '../include/security.php';
require_once '../include/room_pricing.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Buyer') {
    header("Location: ../auth/login.php");
    exit();
}

$room_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Fetch Room Details + Owner Info
$sql = "SELECT r.*, u.name as owner_name, u.email as owner_email, p.phone_number, p.profile_image as owner_image 
        FROM rooms r 
        JOIN users u ON r.user_id = u.id 
        LEFT JOIN profiles p ON u.id = p.user_id 
        WHERE r.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $room_id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();

if (!$room) {
    die("Room not found.");
}
$pricing = roomPricingMeta($room);

// Increment View Count
$stmt_view = $conn->prepare("UPDATE rooms SET views = views + 1 WHERE id = ?");
$stmt_view->bind_param("i", $room_id);
$stmt_view->execute();
$stmt_view->close();

// Check if Saved
$check_save = $conn->prepare("SELECT id FROM saved_rooms WHERE user_id = ? AND room_id = ?");
$check_save->bind_param("ii", $user_id, $room_id);
$check_save->execute();
$is_saved = $check_save->get_result()->num_rows > 0;
$check_save->close();

// --- Fetch Reviews ---
$sql_reviews = "SELECT r.*, u.name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.room_id = ? ORDER BY r.created_at DESC";
$stmt_rev = $conn->prepare($sql_reviews);
$stmt_rev->bind_param("i", $room_id);
$stmt_rev->execute();
$reviews_result = $stmt_rev->get_result();

// --- Check if User Can Review (Has Active/Completed Booking) ---
$can_review = false;
$check_booking = $conn->prepare("SELECT id FROM bookings WHERE user_id = ? AND room_id = ? AND status IN ('Active', 'Completed')");
$check_booking->bind_param("ii", $user_id, $room_id);
$check_booking->execute();
if ($check_booking->get_result()->num_rows > 0) {
    $can_review = true;
}
$check_booking->close();

include_once("include/header.php");
?>

<div class="details-container" style="display: flex; flex-wrap: wrap; gap: 30px; margin-top: 20px;">
    
    <!-- Left: Images -->
    <div class="gallery" style="flex: 1.5; min-width: 300px;">
        <?php 
            $images = explode(',', $room['images']);
            $main_image = !empty($images[0]) ? '../' . $images[0] : '../assests/img/default-room.jpg';
        ?>
        <img src="<?php echo $main_image; ?>" style="width: 100%; border-radius: 10px; height: 400px; object-fit: cover; margin-bottom: 10px;">
        
        <div class="thumbnails" style="display: flex; gap: 10px; overflow-x: auto;">
            <?php foreach($images as $img): if(empty($img)) continue; ?>
                <img src="../<?php echo $img; ?>" style="width: 80px; height: 60px; object-fit: cover; border-radius: 5px; cursor: pointer; opacity: 0.8;" onclick="this.parentElement.previousElementSibling.src=this.src">
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Right: Info -->
    <div class="info" style="flex: 1; min-width: 300px;">
        <h1 style="font-size: 28px; margin-bottom: 10px;"><?php echo htmlspecialchars($room['title']); ?></h1>
        <p style="font-size: 18px; color: #666; margin-bottom: 20px;">
            Location: <?php echo htmlspecialchars($room['city']) . ', ' . htmlspecialchars($room['area']); ?>
        </p>

        <div style="font-size: 24px; font-weight: bold; color: #2563eb; margin-bottom: 20px;">
            Rs <?php echo number_format($pricing['primary_value']); ?> 
            <span style="font-size: 16px; color: #666; font-weight: normal;"><?php echo $pricing['primary_suffix']; ?></span>
            <span style="font-size: 14px; background: #eee; padding: 2px 8px; border-radius: 4px; color: #333; margin-left: 10px;">
                <?php echo htmlspecialchars($room['rent_type'] ?? 'Prepaid'); ?>
            </span>
        </div>
        <?php if (!empty($pricing['secondary'])): ?>
            <p style="color:#4b5563;margin-top:-8px;margin-bottom:12px;"><?php echo htmlspecialchars($pricing['secondary']); ?></p>
        <?php endif; ?>

        <div class="description" style="background: #f9f9f9; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
            <h3 style="margin-top: 0;">Description</h3>
            <p style="line-height: 1.6; color: #444;"><?php echo nl2br(htmlspecialchars($room['description'])); ?></p>
        </div>

        <!-- Owner Card -->
        <div class="owner-card" style="border: 1px solid #eee; padding: 15px; border-radius: 10px; display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
            <img src="../<?php echo !empty($room['owner_image']) ? $room['owner_image'] : 'assests/img/default-avatar.png'; ?>" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;">
            <div>
                <p style="margin: 0; font-weight: bold;">Owner: <?php echo htmlspecialchars($room['owner_name']); ?></p>
                <p style="margin: 0; color: #666; font-size: 14px;">Phone: <?php echo !empty($room['phone_number']) ? htmlspecialchars($room['phone_number']) : 'Contact via Email'; ?></p>
            </div>
        </div>

        <!-- Renting Form -->
        <div class="rent-box" style="margin-bottom: 20px; padding: 15px; border: 1px solid #2563eb; border-radius: 10px; background: #f0f7ff;">
            <h3 style="margin-top: 0; color: #2563eb;">Interested? Rent this Room</h3>
            <form action="book-room.php" method="POST" style="display: flex; gap: 10px; align-items: flex-end;">
                <?php echo csrfField(); ?>
                <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                <input type="hidden" name="owner_id" value="<?php echo $room['user_id']; ?>">
                <div style="flex: 1;">
                    <label style="font-size: 12px; font-weight: bold;">Start Date</label>
                    <input type="date" name="start_date" required min="<?php echo date('Y-m-d'); ?>" style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 5px;">
                </div>
                <?php if (in_array($pricing['cycle'], ['daily', 'both'], true)): ?>
                <div style="flex: 1;">
                    <label style="font-size: 12px; font-weight: bold;">End Date</label>
                    <input type="date" name="end_date" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" style="width: 100%; padding: 8px; border: 1px solid #ccc; border-radius: 5px;">
                </div>
                <?php endif; ?>
                <button type="submit" style="padding: 10px 20px; background: #2563eb; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">Rent Now</button>
            </form>
        </div>

        <div class="actions" style="display: flex; gap: 10px; flex-wrap: wrap;">
            <a href="mailto:<?php echo $room['owner_email']; ?>" style="flex: 1; text-align: center; background: #111; color: white; padding: 12px; border-radius: 5px; text-decoration: none;">Contact Owner</a>
            <a href="../chat_system/call.php?user_id=<?php echo (int)$room['user_id']; ?>&mode=audio" style="flex: 1; text-align: center; background: #16a34a; color: white; padding: 12px; border-radius: 5px; text-decoration: none;">Audio Call</a>
            <a href="../chat_system/call.php?user_id=<?php echo (int)$room['user_id']; ?>&mode=video" style="flex: 1; text-align: center; background: #0ea5e9; color: white; padding: 12px; border-radius: 5px; text-decoration: none;">Video Call</a>
            <a href="../chat_system/chat.php?user_id=<?php echo (int)$room['user_id']; ?>" style="flex: 1; text-align: center; background: #6366f1; color: white; padding: 12px; border-radius: 5px; text-decoration: none;">Message</a>
            
            <!-- Message Modal Trigger / Simple Form -->
            <form action="../send-message.php" method="POST" style="flex: 2; display: flex; gap: 5px;">
                <input type="hidden" name="receiver_id" value="<?php echo $room['user_id']; ?>">
                <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                <input type="text" name="message" placeholder="Send a message..." required style="flex: 1; padding: 10px; border: 1px solid #ccc; border-radius: 5px;">
                <button type="submit" style="background: #2563eb; color: white; border: none; padding: 0 15px; border-radius: 5px; cursor: pointer;">Send</button>
            </form>
            
            <form action="toggle-save.php" method="POST" style="flex: 1;">
                <?php echo csrfField(); ?>
                <input type="hidden" name="room_id" value="<?php echo $room['id']; ?>">
                <button type="submit" style="width: 100%; padding: 12px; border-radius: 5px; border: 1px solid #2563eb; background: <?php echo $is_saved ? '#2563eb' : 'white'; ?>; color: <?php echo $is_saved ? 'white' : '#2563eb'; ?>; cursor: pointer;">
                    <?php echo $is_saved ? 'Saved' : 'Save Room'; ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Reviews Section (Full Width) -->
    <div class="reviews-section" style="flex-basis: 100%; margin-top: 30px; border-top: 1px solid #eee; padding-top: 20px;">
        <h3 style="margin-bottom: 20px;">Reviews & Ratings</h3>
        
        <?php if($can_review): ?>
        <div style="background: #f9f9f9; padding: 20px; border-radius: 10px; margin-bottom: 30px;">
            <h4 style="margin-top: 0;">Leave a Review</h4>
            <form action="submit-review.php" method="POST">
                <?php echo csrfField(); ?>
                <input type="hidden" name="room_id" value="<?php echo $room_id; ?>">
                <div style="margin-bottom: 10px;">
                    <label style="font-weight: bold;">Rating:</label>
                    <select name="rating" required style="padding: 5px; border-radius: 5px;">
                        <option value="5">***** (Excellent)</option>
                        <option value="4">**** (Good)</option>
                        <option value="3">*** (Average)</option>
                        <option value="2">** (Poor)</option>
                        <option value="1">* (Terrible)</option>
                    </select>
                </div>
                <textarea name="comment" rows="3" placeholder="Share your experience..." required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; margin-bottom: 10px;"></textarea>
                <button type="submit" style="background: #2563eb; color: white; padding: 8px 20px; border: none; border-radius: 5px; cursor: pointer;">Submit Review</button>
            </form>
        </div>
        <?php endif; ?>

        <div class="reviews-list">
            <?php if ($reviews_result->num_rows > 0): ?>
                <?php while($rev = $reviews_result->fetch_assoc()): ?>
                    <div class="review-card" style="border-bottom: 1px solid #eee; padding: 15px 0;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <strong><?php echo htmlspecialchars($rev['name']); ?></strong>
                            <span style="color: #f59e0b;"><?php echo str_repeat('*', $rev['rating']); ?></span>
                        </div>
                        <p style="color: #555; margin: 5px 0;"><?php echo htmlspecialchars($rev['comment']); ?></p>
                        <small style="color: #999;"><?php echo date('d M Y', strtotime($rev['created_at'])); ?></small>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="color: #666; font-style: italic;">No reviews yet for this room.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include_once("include/footer.php"); ?>

