<?php
session_start();
require_once '../db/config.php';
require_once '../include/security.php';
require_once '../include/room_pricing.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Room Owner') {
    header("Location: ../auth/login.php");
    exit();
}

// Handle Status Update + Room assignment sync
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $action = $_GET['action'];
    $csrf = $_GET['csrf_token'] ?? '';
    if (!validateCsrfToken($csrf)) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }
    $conn->begin_transaction();
    try {
        $booking_stmt = $conn->prepare("SELECT id, room_id, user_id, start_date, status FROM bookings WHERE id = ? AND owner_id = ?");
        $booking_stmt->bind_param("ii", $id, $_SESSION['user_id']);
        $booking_stmt->execute();
        $booking = $booking_stmt->get_result()->fetch_assoc();
        $booking_stmt->close();

        if (!$booking) {
            throw new Exception('Booking not found');
        }

        if ($action === 'confirm') {
            $upd = $conn->prepare("UPDATE bookings SET status = 'Active' WHERE id = ? AND owner_id = ?");
            $upd->bind_param("ii", $id, $_SESSION['user_id']);
            $upd->execute();
            $upd->close();

            $room_upd = $conn->prepare("UPDATE rooms SET current_tenant_id = ?, occupied_since = ?, status = 'Inactive' WHERE id = ? AND user_id = ?");
            $room_upd->bind_param("isii", $booking['user_id'], $booking['start_date'], $booking['room_id'], $_SESSION['user_id']);
            $room_upd->execute();
            $room_upd->close();
        } elseif ($action === 'mark_paid') {
            $upd = $conn->prepare("UPDATE bookings SET payment_status = 'Paid', status = CASE WHEN status = 'Pending' THEN 'Active' ELSE status END WHERE id = ? AND owner_id = ?");
            $upd->bind_param("ii", $id, $_SESSION['user_id']);
            $upd->execute();
            $upd->close();
        } elseif ($action === 'complete') {
            $upd = $conn->prepare("UPDATE bookings SET status = 'Completed' WHERE id = ? AND owner_id = ?");
            $upd->bind_param("ii", $id, $_SESSION['user_id']);
            $upd->execute();
            $upd->close();

            $room_upd = $conn->prepare("UPDATE rooms SET current_tenant_id = NULL, occupied_since = NULL, status = 'Active' WHERE id = ? AND user_id = ?");
            $room_upd->bind_param("ii", $booking['room_id'], $_SESSION['user_id']);
            $room_upd->execute();
            $room_upd->close();
        } elseif ($action === 'cancel') {
            $upd = $conn->prepare("UPDATE bookings SET status = 'Cancelled' WHERE id = ? AND owner_id = ?");
            $upd->bind_param("ii", $id, $_SESSION['user_id']);
            $upd->execute();
            $upd->close();

            $room_upd = $conn->prepare("UPDATE rooms SET current_tenant_id = NULL, occupied_since = NULL, status = 'Active' WHERE id = ? AND user_id = ? AND current_tenant_id = ?");
            $room_upd->bind_param("iii", $booking['room_id'], $_SESSION['user_id'], $booking['user_id']);
            $room_upd->execute();
            $room_upd->close();
        }
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
    }
    header("Location: manage-rentals.php");
    exit();
}

$owner_id = $_SESSION['user_id'];
$sql = "SELECT b.*, r.title, u.name as buyer_name, u.email as buyer_email, r.price, r.billing_cycle, r.price_monthly, r.price_daily
        FROM bookings b 
        JOIN rooms r ON b.room_id = r.id 
        JOIN users u ON b.user_id = u.id 
        WHERE b.owner_id = ? ORDER BY b.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $owner_id);
$stmt->execute();
$result = $stmt->get_result();
$action_token = ensureCsrfToken();

include_once("include/header.php");
?>

<div class="page-header">
    <h1>Manage Rentals</h1>
    <p>Track payments and tenant status</p>
</div>

<div style="overflow-x: auto; margin-top: 20px;">
    <table style="width: 100%; border-collapse: collapse; background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
        <thead>
            <tr style="background: #f3f4f6; text-align: left;">
                <th style="padding: 12px;">Tenant</th>
                <th style="padding: 12px;">Room</th>
                <th style="padding: 12px;">Start Date</th>
                <th style="padding: 12px;">Rent</th>
                <th style="padding: 12px;">Status</th>
                <th style="padding: 12px;">Payment</th>
                <th style="padding: 12px;">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr style="border-bottom: 1px solid #eee;">
                <td style="padding: 12px;"><strong><?php echo htmlspecialchars($row['buyer_name']); ?></strong><br><small><?php echo $row['buyer_email']; ?></small></td>
                <td style="padding: 12px;"><?php echo htmlspecialchars($row['title']); ?></td>
                <td style="padding: 12px;"><?php echo $row['start_date']; ?></td>
                <?php $pricing = roomPricingMeta($row); ?>
                <td style="padding: 12px;">Rs <?php echo number_format($pricing['primary_value']); ?> <?php echo $pricing['primary_suffix']; ?></td>
                <td style="padding: 12px;"><?php echo $row['status']; ?></td>
                <td style="padding: 12px; color: <?php echo $row['payment_status']=='Paid'?'green':'red'; ?>; font-weight: bold;"><?php echo $row['payment_status']; ?></td>
                <td style="padding: 12px;">
                    <?php if($row['status'] === 'Pending'): ?>
                        <a href="?action=confirm&id=<?php echo $row['id']; ?>&csrf_token=<?php echo urlencode($action_token); ?>" style="color: #2563eb; text-decoration: none; margin-right: 10px;">Confirm</a>
                    <?php endif; ?>
                    <?php if($row['payment_status'] == 'Unpaid'): ?>
                        <a href="?action=mark_paid&id=<?php echo $row['id']; ?>&csrf_token=<?php echo urlencode($action_token); ?>" style="color: green; text-decoration: none; margin-right: 10px;">Mark Paid</a>
                    <?php endif; ?>
                    <?php if($row['status'] === 'Active'): ?>
                        <a href="?action=complete&id=<?php echo $row['id']; ?>&csrf_token=<?php echo urlencode($action_token); ?>" style="color: #7c3aed; text-decoration: none; margin-right: 10px;">Complete</a>
                    <?php endif; ?>
                    <?php if($row['status'] != 'Cancelled' && $row['status'] != 'Completed'): ?>
                        <a href="?action=cancel&id=<?php echo $row['id']; ?>&csrf_token=<?php echo urlencode($action_token); ?>" style="color: red; text-decoration: none;" onclick="return confirm('Cancel this booking?');">Cancel</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include_once("include/footer.php"); ?>

