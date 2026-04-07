<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM rooms WHERE id = $id");
    header("Location: rooms.php");
    exit();
}

$result = $conn->query("SELECT r.*, u.name as owner FROM rooms r JOIN users u ON r.user_id = u.id ORDER BY r.created_at DESC");

include_once("include/header.php");
?>

<div class="card mb-4">
    <div class="card-header">
        <h3 class="card-title">All Rooms</h3>
    </div>
    <div class="card-body p-0">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Owner</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo htmlspecialchars($row['title']); ?></td>
                    <td><?php echo htmlspecialchars($row['owner']); ?></td>
                    <td>Rs <?php echo $row['price']; ?></td>
                    <td><span class="badge text-bg-<?php echo $row['status'] == 'Active' ? 'success' : 'secondary'; ?>"><?php echo $row['status']; ?></span></td>
                    <td>
                        <a href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this room?');" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Delete</a>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include_once("include/footer.php"); ?>
