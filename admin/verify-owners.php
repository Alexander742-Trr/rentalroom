<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

requirePermission('manage_users');

// Toggle Verification
if (isset($_GET['toggle'])) {
    $id = (int)$_GET['toggle'];
    $conn->query("UPDATE users SET is_verified = NOT is_verified WHERE id = $id");
    header("Location: verify-owners.php");
    exit();
}

$sql = "SELECT u.*, p.phone_number, p.city 
        FROM users u 
        LEFT JOIN profiles p ON u.id = p.user_id 
        WHERE u.role = 'Room Owner' 
        ORDER BY u.id DESC";
$result = $conn->query($sql);

include_once("include/header.php");
?>

<div class="card mb-4">
    <div class="card-header">
        <h3 class="card-title">Verify Room Owners</h3>
    </div>
    <div class="card-body p-0">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>City</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>
                        <?php echo htmlspecialchars($row['name']); ?>
                        <?php if($row['is_verified']): ?>
                            <i class="bi bi-patch-check-fill text-primary" title="Verified"></i>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                    <td><?php echo htmlspecialchars($row['phone_number'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($row['city'] ?? 'N/A'); ?></td>
                    <td><span class="badge text-bg-<?php echo $row['status'] == 'Active' ? 'success' : 'danger'; ?>"><?php echo $row['status']; ?></span></td>
                    <td>
                        <?php if($row['is_verified']): ?>
                            <a href="?toggle=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-danger">Unverify</a>
                        <?php else: ?>
                            <a href="?toggle=<?php echo $row['id']; ?>" class="btn btn-sm btn-success">Verify</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once("include/footer.php"); ?>
