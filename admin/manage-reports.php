<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Mark as Reviewed
if (isset($_GET['review'])) {
    $id = (int)$_GET['review'];
    $conn->query("UPDATE user_reports SET status = 'Reviewed' WHERE id = $id");
    header("Location: manage-reports.php");
    exit();
}

// Fetch Reports
$sql = "SELECT ur.*, r.title as room_title, u1.name as reporter_name, u2.name as owner_name, u2.id as owner_id 
        FROM user_reports ur
        JOIN users u1 ON ur.reporter_id = u1.id
        LEFT JOIN rooms r ON ur.room_id = r.id
        LEFT JOIN users u2 ON r.user_id = u2.id
        ORDER BY ur.status ASC, ur.created_at DESC";
$result = $conn->query($sql);

include_once("include/header.php");
?>

<div class="card mb-4">
    <div class="card-header">
        <h3 class="card-title">User Reports (Fake Owners/Scams)</h3>
    </div>
    <div class="card-body p-0">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Reported Room</th>
                    <th>Owner</th>
                    <th>Reporter</th>
                    <th>Reason</th>
                    <th>Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td>
                        <?php if($row['room_title']): ?>
                            <a href="../room-details.php?id=<?php echo $row['room_id']; ?>" target="_blank"><?php echo htmlspecialchars($row['room_title']); ?></a>
                        <?php else: ?>
                            <span class="text-muted">Room Deleted</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if($row['owner_name']): ?>
                            <a href="edit-user.php?id=<?php echo $row['owner_id']; ?>"><?php echo htmlspecialchars($row['owner_name']); ?></a>
                        <?php else: ?>
                            <span class="text-muted">Unknown</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($row['reporter_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['reason']); ?></td>
                    <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                    <td>
                        <span class="badge text-bg-<?php echo $row['status'] == 'Pending' ? 'danger' : 'success'; ?>">
                            <?php echo $row['status']; ?>
                        </span>
                    </td>
                    <td>
                        <?php if($row['status'] == 'Pending'): ?>
                            <a href="?review=<?php echo $row['id']; ?>" class="btn btn-sm btn-success"><i class="bi bi-check2"></i> Mark Reviewed</a>
                        <?php endif; ?>
                        <a href="rooms.php?delete=<?php echo $row['room_id']; ?>" onclick="return confirm('Delete this room?');" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Delete Room</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once("include/footer.php"); ?>
