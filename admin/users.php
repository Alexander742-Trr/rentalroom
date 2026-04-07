<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Check Permission
requirePermission('manage_users');

// Ban User Logic
if (isset($_GET['ban'])) {
    $id = (int)$_GET['ban'];
    $conn->query("UPDATE users SET status = 'Banned' WHERE id = $id");
    logAdminAction('Ban User', "Banned user ID: $id");
    $_SESSION['success_msg'] = "User has been banned.";
    header("Location: users.php");
    exit();
}

// Delete User Logic
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM users WHERE id = $id");
    logAdminAction('Delete User', "Deleted user ID: $id");
    header("Location: users.php");
    exit();
}

// --- Search Logic ---
$search = $_GET['search'] ?? '';
$sql = "SELECT * FROM users WHERE role != 'Admin' AND status = 'Active'";
if (!empty($search)) {
    $search_term = "%$search%";
    $sql .= " AND (name LIKE '$search_term' OR email LIKE '$search_term')";
}
$sql .= " ORDER BY id DESC";
$result = $conn->query($sql);

include_once("include/header.php");
?>

<?php if (isset($_SESSION['success_msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header">
        <h3 class="card-title">Registered Users</h3>
        <div class="card-tools">
            <form action="" method="GET">
                <div class="input-group input-group-sm" style="width: 250px;">
                    <input type="text" name="search" class="form-control float-right" placeholder="Search name or email" value="<?php echo htmlspecialchars($search); ?>">
                    <div class="input-group-append">
                        <button type="submit" class="btn btn-default"><i class="bi bi-search"></i></button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <div class="card-body p-0">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Last Login</th>
                    <th>Role</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td>
                        <?php echo htmlspecialchars($row['name']); ?>
                        <?php if($row['is_verified']): ?>
                            <i class="bi bi-patch-check-fill text-primary" title="Verified"></i>
                        <?php endif; ?>
                    </td>
                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                    <td>
                        <?php if(!empty($row['last_login'])): ?>
                            <?php echo date('d M Y h:i A', strtotime($row['last_login'])); ?>
                        <?php else: ?>
                            <span class="text-muted">Never</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge text-bg-<?php echo $row['role'] == 'Buyer' ? 'info' : 'warning'; ?>"><?php echo $row['role']; ?></span></td>
                    <td>
                        <a href="edit-user.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary"><i class="bi bi-pencil-square"></i> Edit</a>
                        <a href="?ban=<?php echo $row['id']; ?>" onclick="return confirm('Ban this user? They will not be able to login.');" class="btn btn-sm btn-warning"><i class="bi bi-slash-circle"></i> Ban</a>
                        <a href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this user?');" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Delete</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once("include/footer.php"); ?>
