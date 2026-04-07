<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Handle Clear Logs
if (isset($_POST['clear_logs'])) {
    $conn->query("DELETE FROM visitor_logs WHERE visit_time < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    $_SESSION['success_msg'] = "Logs older than 30 days have been cleared.";
    header("Location: activity-logs.php");
    exit();
}

// Filter by User
$user_id = $_GET['user_id'] ?? '';
$where = "WHERE 1=1";
if (!empty($user_id)) {
    $where .= " AND v.user_id = " . (int)$user_id;
}

// Pagination
$limit = 20;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// Fetch Logs
$sql = "SELECT v.*, u.name, u.email, u.role 
        FROM visitor_logs v 
        LEFT JOIN users u ON v.user_id = u.id 
        $where 
        ORDER BY v.visit_time DESC 
        LIMIT $offset, $limit";
$result = $conn->query($sql);

// Count Total for Pagination
$total_sql = "SELECT COUNT(*) as count FROM visitor_logs v $where";
$total_rows = $conn->query($total_sql)->fetch_assoc()['count'];
$total_pages = ceil($total_rows / $limit);

// Fetch Users for Filter
$users = $conn->query("SELECT id, name FROM users ORDER BY name");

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
        <h3 class="card-title">User Activity Logs</h3>
        <div class="card-tools">
            <div class="d-inline-block me-2">
                <form method="POST" onsubmit="return confirm('Are you sure you want to delete logs older than 30 days?');">
                    <button type="submit" name="clear_logs" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Clear Logs (>30 Days)</button>
                </form>
            </div>
            <form action="" method="GET" class="d-flex">
                <select name="user_id" class="form-select form-select-sm me-2" onchange="this.form.submit()" style="min-width: 200px;">
                    <option value="">All Users</option>
                    <?php while($u = $users->fetch_assoc()): ?>
                        <option value="<?php echo $u['id']; ?>" <?php echo ($user_id == $u['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($u['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </form>
        </div>
    </div>
    <div class="card-body p-0">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Role</th>
                    <th>Page Visited</th>
                    <th>IP Address</th>
                    <th>Time</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = $result->fetch_assoc()): ?>
                <tr>
                    <td>
                        <?php if($row['name']): ?>
                            <a href="edit-user.php?id=<?php echo $row['user_id']; ?>">
                                <?php echo htmlspecialchars($row['name']); ?>
                            </a>
                            <br><small class="text-muted"><?php echo htmlspecialchars($row['email']); ?></small>
                        <?php else: ?>
                            <span class="text-muted">Guest</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $row['role'] ?? 'Guest'; ?></td>
                    <td><code><?php echo htmlspecialchars($row['page_url']); ?></code></td>
                    <td><?php echo htmlspecialchars($row['ip_address']); ?></td>
                    <td><?php echo date('d M Y h:i A', strtotime($row['visit_time'])); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer clearfix">
        <div class="float-start">Showing <?php echo $result->num_rows; ?> of <?php echo $total_rows; ?> entries</div>
        <ul class="pagination pagination-sm m-0 float-end">
            <?php if($page > 1): ?>
                <li class="page-item"><a class="page-link" href="?user_id=<?php echo $user_id; ?>&page=<?php echo $page-1; ?>">&laquo;</a></li>
            <?php endif; ?>
            
            <?php for($i=1; $i<=$total_pages; $i++): ?>
                <?php if($i == $page || $i == $page-1 || $i == $page+1 || $i == 1 || $i == $total_pages): ?>
                    <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                        <a class="page-link" href="?user_id=<?php echo $user_id; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    </li>
                <?php elseif($i == $page-2 || $i == $page+2): ?>
                    <li class="page-item disabled"><a class="page-link" href="#">...</a></li>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if($page < $total_pages): ?>
                <li class="page-item"><a class="page-link" href="?user_id=<?php echo $user_id; ?>&page=<?php echo $page+1; ?>">&raquo;</a></li>
            <?php endif; ?>
        </ul>
    </div>
</div>

<?php include_once("include/footer.php"); ?>
