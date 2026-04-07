<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

requirePermission('manage_bookings');

// Handle Status Update
if (isset($_GET['cancel'])) {
    $id = (int)$_GET['cancel'];
    // Fetch booking details for notification
    $b_res = $conn->query("SELECT user_id FROM bookings WHERE id = $id");
    if ($b_res && $row = $b_res->fetch_assoc()) {
        $conn->query("UPDATE bookings SET status = 'Cancelled' WHERE id = $id");
        sendNotification($row['user_id'], "Your booking #$id has been cancelled by admin.", "bookings.php");
        $_SESSION['success_msg'] = "Booking cancelled successfully.";
    }
    header("Location: bookings.php");
    exit();
}

// Search & Filter
$search = $_GET['search'] ?? '';
$status = $_GET['status'] ?? '';
$where = "WHERE 1=1";

if ($status) {
    $where .= " AND b.status = '$status'";
}
if ($search) {
    $where .= " AND (u.name LIKE '%$search%' OR r.title LIKE '%$search%')";
}

$sql = "SELECT b.*, r.title as room_title, u.name as user_name, u.email as user_email 
        FROM bookings b 
        JOIN rooms r ON b.room_id = r.id 
        JOIN users u ON b.user_id = u.id 
        $where 
        ORDER BY b.created_at DESC";
$result = $conn->query($sql);

include_once("include/header.php");
?>

<?php if (isset($_SESSION['success_msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header">
        <h3 class="card-title">Manage Bookings</h3>
        <div class="card-tools">
            <form action="" method="GET" class="d-flex gap-2">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="">All Status</option>
                    <option value="Pending" <?php if($status=='Pending') echo 'selected'; ?>>Pending</option>
                    <option value="Active" <?php if($status=='Active') echo 'selected'; ?>>Active</option>
                    <option value="Cancelled" <?php if($status=='Cancelled') echo 'selected'; ?>>Cancelled</option>
                    <option value="Completed" <?php if($status=='Completed') echo 'selected'; ?>>Completed</option>
                </select>
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search User or Room" value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
            </form>
        </div>
    </div>
    <div class="card-body p-0">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Room</th>
                    <th>Tenant</th>
                    <th>Check-in</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>#<?php echo $row['id']; ?></td>
                    <td><a href="../room-details.php?id=<?php echo $row['room_id']; ?>" target="_blank"><?php echo htmlspecialchars($row['room_title']); ?></a></td>
                    <td>
                        <?php echo htmlspecialchars($row['user_name']); ?><br>
                        <small class="text-muted"><?php echo htmlspecialchars($row['user_email']); ?></small>
                    </td>
                    <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                    <td><span class="badge text-bg-<?php echo match($row['status']){'Active'=>'success','Pending'=>'warning','Cancelled'=>'danger',default=>'secondary'}; ?>"><?php echo $row['status']; ?></span></td>
                    <td>
                        <?php if($row['status'] !== 'Cancelled'): ?>
                            <a href="?cancel=<?php echo $row['id']; ?>" onclick="return confirm('Cancel this booking?');" class="btn btn-sm btn-danger"><i class="bi bi-x-circle"></i> Cancel</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once("include/footer.php"); ?>
