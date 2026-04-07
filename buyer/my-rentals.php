<?php
session_start();
require_once '../db/config.php';
require_once '../include/security.php';
require_once '../include/room_pricing.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Buyer') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if (isset($_GET['action'], $_GET['id']) && $_GET['action'] === 'pay') {
    $csrf = $_GET['csrf_token'] ?? '';
    $booking_id = (int)$_GET['id'];
    if (!validateCsrfToken($csrf)) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }
    $pay_stmt = $conn->prepare("UPDATE bookings SET payment_status = 'Paid' WHERE id = ? AND user_id = ? AND status IN ('Pending','Active')");
    $pay_stmt->bind_param("ii", $booking_id, $user_id);
    $pay_stmt->execute();
    $pay_stmt->close();
    header("Location: my-rentals.php");
    exit();
}

$sql = "SELECT b.*, r.title, r.price, r.rent_type, r.city, r.billing_cycle, r.price_monthly, r.price_daily FROM bookings b JOIN rooms r ON b.room_id = r.id WHERE b.user_id = ? ORDER BY b.created_at DESC";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

include_once("include/header.php");
$action_token = ensureCsrfToken();
?>

<h2>My Rentals & Bookings</h2>

<div style="overflow-x: auto; margin-top: 20px;">
    <table style="width: 100%; border-collapse: collapse; background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
        <thead>
            <tr style="background: #f3f4f6; text-align: left;">
                <th style="padding: 12px;">Room</th>
                <th style="padding: 12px;">Start Date</th>
                <th style="padding: 12px;">Rent Type</th>
                <th style="padding: 12px;">Amount</th>
                <th style="padding: 12px;">Status</th>
                <th style="padding: 12px;">Payment</th>
                <th style="padding: 12px;">Action</th>
            </tr>
        </thead>
        <tbody>
            <?php while($row = $result->fetch_assoc()): ?>
            <tr style="border-bottom: 1px solid #eee;">
                <td style="padding: 12px;">
                    <strong><?php echo htmlspecialchars($row['title']); ?></strong><br>
                    <small><?php echo htmlspecialchars($row['city']); ?></small>
                </td>
                <td style="padding: 12px;"><?php echo $row['start_date']; ?></td>
                <td style="padding: 12px;"><?php echo $row['rent_type']; ?></td>
                <?php $pricing = roomPricingMeta($row); ?>
                <td style="padding: 12px;">Rs <?php echo number_format($pricing['primary_value']); ?> <?php echo $pricing['primary_suffix']; ?></td>
                <td style="padding: 12px;"><span style="padding: 4px 8px; border-radius: 4px; background: <?php echo $row['status']=='Active'?'#d1fae5':'#fff3cd'; ?>; color: <?php echo $row['status']=='Active'?'#065f46':'#854d0e'; ?>;"><?php echo $row['status']; ?></span></td>
                <td style="padding: 12px;"><span style="font-weight: bold; color: <?php echo $row['payment_status']=='Paid'?'green':'red'; ?>;"><?php echo $row['payment_status']; ?></span></td>
                <td style="padding: 12px;">
                    <?php if ($row['payment_status'] === 'Unpaid' && ($row['status'] === 'Pending' || $row['status'] === 'Active')): ?>
                        <a href="?action=pay&id=<?php echo (int)$row['id']; ?>&csrf_token=<?php echo urlencode($action_token); ?>" style="background:#16a34a;color:#fff;padding:6px 10px;border-radius:6px;text-decoration:none;">Pay Rent</a>
                    <?php else: ?>
                        <span style="color:#6b7280;">-</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<?php include_once("include/footer.php"); ?>

