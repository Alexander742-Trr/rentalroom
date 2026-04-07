<?php
session_start();
require_once 'db/config.php';
require_once 'include/security.php';
require_once 'include/room_pricing.php';

$document_root = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
$script_dir = str_replace('\\', '/', __DIR__);
$base_url = str_replace($document_root, '', $script_dir);
define('BASE_URL', $base_url);

$room_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$sql = "SELECT r.*, u.name as owner_name, u.email as owner_email, p.phone_number
        FROM rooms r
        JOIN users u ON r.user_id = u.id
        LEFT JOIN profiles p ON u.id = p.user_id
        WHERE r.id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $room_id);
$stmt->execute();
$room = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$room) {
    die('Room not found.');
}

$stmt_view = $conn->prepare('UPDATE rooms SET views = views + 1 WHERE id = ?');
$stmt_view->bind_param('i', $room_id);
$stmt_view->execute();
$stmt_view->close();

$in_wishlist = false;
if (isset($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    $check_stmt = $conn->prepare('SELECT id FROM wishlist WHERE user_id = ? AND room_id = ?');
    $check_stmt->bind_param('ii', $uid, $room_id);
    $check_stmt->execute();
    $in_wishlist = $check_stmt->get_result()->num_rows > 0;
    $check_stmt->close();
}

$isBuyer = isset($_SESSION['user_id']) && (($_SESSION['user_role'] ?? '') === 'Buyer');
$loginNext = '/rentalroom/room-details.php?id=' . $room_id;
$pricing = roomPricingMeta($room);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Room Details | Roomify</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assests/css/main.css">
    <style>
        .details-container { max-width: 1200px; margin: 40px auto; padding: 0 20px; display: grid; grid-template-columns: 1.2fr 1fr; gap: 40px; align-items: start; }
        .gallery { display: flex; flex-direction: column; gap: 15px; position: sticky; top: 20px; }
        .main-img-container { width: 100%; height: 500px; background: #fff; border-radius: 8px; overflow: hidden; border: 1px solid #e0e0e0; display: flex; align-items: center; justify-content: center; padding: 10px; }
        .main-img { max-width: 100%; max-height: 100%; object-fit: contain; }
        .thumbs { display: flex; gap: 10px; overflow-x: auto; padding: 5px 0; }
        .thumbs img { width: 70px; height: 70px; object-fit: cover; border-radius: 4px; cursor: pointer; border: 2px solid transparent; }
        .thumbs img:hover { border-color: #2563eb; }
        .info h1 { font-size: 28px; margin-bottom: 10px; }
        .location { color: #007185; font-size: 15px; margin-bottom: 20px; }
        .price { font-size: 28px; color: #B12704; margin-bottom: 20px; }
        .price span { font-size: 14px; color: #565959; margin-left: 5px; }
        .desc { font-size: 16px; line-height: 1.6; color: #333; margin-bottom: 25px; border-top: 1px solid #e7e7e7; padding-top: 20px; }
        .owner-info { background: #fff; border: 1px solid #d5d9d9; border-radius: 8px; padding: 20px; margin-bottom: 25px; }
        .buttons { display: grid; gap: 10px; }
        .buttons button { width: 100%; padding: 12px 20px; border: none; border-radius: 25px; font-size: 16px; font-weight: 600; cursor: pointer; background: #FFD814; color: #111; border: 1px solid #FCD200; }
        .buttons button:hover { background: #F7CA00; }
        .btn-report { background: #fff !important; color: #dc3545 !important; border: 1px solid #dc3545 !important; }
        .btn-report:hover { background: #f8d7da !important; }
        .btn-order { background: #16a34a !important; color: #fff !important; border: 1px solid #15803d !important; }
        .btn-video { background: #0ea5e9 !important; color: #fff !important; border: 1px solid #0284c7 !important; }
        .modal { display:none; position:fixed; z-index:1000; left:0; top:0; width:100%; height:100%; background-color:rgba(0,0,0,0.5); }
        .modal-content { background:#fff; margin:8% auto; padding:20px; border:1px solid #888; width:90%; max-width:500px; border-radius:8px; position:relative; }
        .close { position:absolute; right:15px; top:10px; color:#aaa; font-size:28px; font-weight:bold; cursor:pointer; }
        .close:hover { color:black; }
        .report-form textarea,.report-form input[type="date"] { width:100%; padding:10px; margin:10px 0; border:1px solid #ddd; border-radius:4px; }
        .report-form button { background:#dc3545; color:white; border:none; padding:10px; border-radius:4px; cursor:pointer; width:100%; }
        @media (max-width: 768px) { .details-container { grid-template-columns: 1fr; gap: 20px; } .main-img-container { height: 300px; } }
    </style>
</head>
<body>
<header class="navbar">
    <div class="logo">Roomify</div>
    <nav>
        <a href="index.php">Home</a>
        <a href="BrowseRooms.php">Browse Rooms</a>
        <a href="blogs.php">Blogs</a>
        <?php if (isset($_SESSION['user_id'])): ?>
            <?php $role = $_SESSION['user_role'] ?? ''; ?>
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

<section class="details-container">
    <div class="gallery">
        <?php $images = explode(',', $room['images']); $main_image = !empty($images[0]) ? $images[0] : 'assests/img/default-room.jpg'; ?>
        <div class="main-img-container"><img src="<?php echo BASE_URL . '/' . $main_image; ?>" class="main-img" alt="Room Image"></div>
        <div class="thumbs">
            <?php foreach($images as $img): if(empty($img)) continue; ?>
                <img src="<?php echo BASE_URL . '/' . $img; ?>" onclick="document.querySelector('.main-img').src=this.src" alt="Thumbnail">
            <?php endforeach; ?>
        </div>
    </div>

    <div class="info">
        <h1><?php echo htmlspecialchars($room['title']); ?></h1>
        <p class="location"><?php echo htmlspecialchars($room['city']) . ', ' . htmlspecialchars($room['area']); ?></p>
        <div class="price">Rs <?php echo number_format($pricing['primary_value']); ?> <span><?php echo $pricing['primary_suffix']; ?></span></div>
        <?php if (!empty($pricing['secondary'])): ?>
            <p style="margin-top:-10px;margin-bottom:16px;color:#4b5563;"><?php echo htmlspecialchars($pricing['secondary']); ?></p>
        <?php endif; ?>
        <p class="desc"><?php echo nl2br(htmlspecialchars($room['description'])); ?></p>

        <div class="owner-info">
            <p><strong>Owner:</strong> <?php echo htmlspecialchars($room['owner_name']); ?></p>
            <p><strong>Phone:</strong> <?php echo !empty($room['phone_number']) ? htmlspecialchars($room['phone_number']) : 'N/A'; ?></p>
        </div>

        <div class="buttons">
            <?php if (!$isBuyer): ?>
                <a href="auth/login.php?next=<?php echo urlencode($loginNext); ?>" style="text-decoration:none;"><button type="button">Contact Owner</button></a>
            <?php else: ?>
                <a href="mailto:<?php echo $room['owner_email']; ?>" style="text-decoration:none;"><button type="button">Contact Owner</button></a>
                <a href="chat_system/chat.php?user_id=<?php echo (int)$room['user_id']; ?>" style="text-decoration:none;"><button type="button">Message Owner</button></a>
                <a href="chat_system/call.php?user_id=<?php echo (int)$room['user_id']; ?>&mode=audio" style="text-decoration:none;"><button type="button">Audio Call</button></a>
                <a href="chat_system/call.php?user_id=<?php echo (int)$room['user_id']; ?>&mode=video" style="text-decoration:none;"><button type="button" class="btn-video">Video Call</button></a>
                <button type="button" class="btn-order" onclick="document.getElementById('orderModal').style.display='block'">Order Now</button>
            <?php endif; ?>
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="toggle-wishlist.php?id=<?php echo $room_id; ?>" style="text-decoration:none;">
                    <button type="button" style="background: <?php echo $in_wishlist ? '#ff4757' : '#fff'; ?>; color: <?php echo $in_wishlist ? 'white' : '#ff4757'; ?>; border: 1px solid #ff4757;">
                        <?php echo $in_wishlist ? 'In Wishlist' : 'Add to Wishlist'; ?>
                    </button>
                </a>
            <?php endif; ?>
            <?php if(isset($_SESSION['user_id']) && $_SESSION['user_id'] != $room['user_id']): ?>
                <button type="button" class="btn-report" onclick="document.getElementById('reportModal').style.display='block'">Report Owner / Room</button>
            <?php endif; ?>
        </div>
    </div>
</section>

<div id="reportModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="document.getElementById('reportModal').style.display='none'">&times;</span>
        <h2 style="margin-bottom: 15px; font-size: 20px;">Report this Room</h2>
        <form action="submit-report.php" method="POST" class="report-form">
            <?php echo csrfField(); ?>
            <input type="hidden" name="room_id" value="<?php echo $room_id; ?>">
            <label>Why are you reporting this?</label>
            <textarea name="reason" rows="4" placeholder="e.g., Fake owner, wrong information, scam..." required></textarea>
            <button type="submit">Submit Report</button>
        </form>
    </div>
</div>

<?php if (isset($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'Buyer'): ?>
<div id="orderModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="document.getElementById('orderModal').style.display='none'">&times;</span>
        <h2 style="margin-bottom: 15px; font-size: 20px;">Order This Room</h2>
        <form action="buyer/book-room.php" method="POST" class="report-form">
            <?php echo csrfField(); ?>
            <input type="hidden" name="room_id" value="<?php echo (int)$room_id; ?>">
            <input type="hidden" name="owner_id" value="<?php echo (int)$room['user_id']; ?>">
            <label>Start Date</label>
            <input type="date" name="start_date" min="<?php echo date('Y-m-d'); ?>" required>
            <?php if (in_array($pricing['cycle'], ['daily', 'both'], true)): ?>
                <label>End Date</label>
                <input type="date" name="end_date" min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>" required>
            <?php endif; ?>
            <button type="submit" style="background:#16a34a;">Confirm Order</button>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
window.onclick = function(event) {
    var report = document.getElementById('reportModal');
    var order = document.getElementById('orderModal');
    if (event.target === report) report.style.display = 'none';
    if (order && event.target === order) order.style.display = 'none';
};
</script>
<script src="<?php echo BASE_URL; ?>/assests/js/room-details.js"></script>
</body>
</html>

