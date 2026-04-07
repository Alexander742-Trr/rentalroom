<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

requirePermission('manage_content');

// Delete Review
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM reviews WHERE id = $id");
    $_SESSION['success_msg'] = "Review deleted successfully.";
    header("Location: reviews.php");
    exit();
}

$sql = "SELECT rv.*, r.title as room_title, u.name as user_name 
        FROM reviews rv 
        JOIN rooms r ON rv.room_id = r.id 
        JOIN users u ON rv.user_id = u.id 
        ORDER BY rv.created_at DESC";
$result = $conn->query($sql);

include_once("include/header.php");
?>

<?php if (isset($_SESSION['success_msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header">
        <h3 class="card-title">Manage Reviews</h3>
    </div>
    <div class="card-body p-0">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Room</th>
                    <th>User</th>
                    <th>Rating</th>
                    <th>Comment</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><a href="../room-details.php?id=<?php echo $row['room_id']; ?>" target="_blank"><?php echo htmlspecialchars($row['room_title']); ?></a></td>
                    <td><?php echo htmlspecialchars($row['user_name']); ?></td>
                    <td><span class="text-warning"><?php echo str_repeat('*', $row['rating']); ?></span> (<?php echo $row['rating']; ?>/5)</td>
                    <td><?php echo htmlspecialchars($row['comment']); ?></td>
                    <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                    <td>
                        <a href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this review?');" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once("include/footer.php"); ?>
