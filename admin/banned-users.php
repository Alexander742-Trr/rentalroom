<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Unban User Logic
if (isset($_GET['unban'])) {
    $id = (int)$_GET['unban'];
    $conn->query("UPDATE users SET status = 'Active' WHERE id = $id");
    $_SESSION['success_msg'] = "User unbanned successfully.";
    header("Location: banned-users.php");
    exit();
}

$result = $conn->query("SELECT * FROM users WHERE role != 'Admin' AND status = 'Banned' ORDER BY id DESC");

include_once("include/header.php");
?>

<?php if (isset($_SESSION['success_msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="card mb-4 border-danger">
    <div class="card-header bg-danger text-white">
        <h3 class="card-title">Banned Users</h3>
    </div>
    <div class="card-body p-0">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                    <td><?php echo htmlspecialchars($row['email']); ?></td>
                    <td><span class="badge text-bg-secondary"><?php echo $row['role']; ?></span></td>
                    <td>
                        <a href="?unban=<?php echo $row['id']; ?>" onclick="return confirm('Unban this user?');" class="btn btn-sm btn-success"><i class="bi bi-check-circle"></i> Unban</a>
                    </td>
                </tr>
                <?php endwhile; ?>
                <?php if($result->num_rows == 0): ?>
                    <tr><td colspan="5" class="text-center">No banned users found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once("include/footer.php"); ?>
