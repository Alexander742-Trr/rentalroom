<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Check Permission
requirePermission('manage_roles');

// Available Permissions List
$available_permissions = [
    'manage_users' => 'Manage Users',
    'manage_rooms' => 'Manage Rooms',
    'manage_bookings' => 'Manage Bookings',
    'manage_tickets' => 'Support Tickets',
    'manage_content' => 'Knowledge Base',
    'manage_settings' => 'System Settings',
    'view_reports' => 'View Reports',
    'view_logs' => 'Activity Logs',
    'manage_roles' => 'Manage Roles'
];

// Handle Add/Edit Role
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_role'])) {
    $role_name = trim($_POST['role_name']);
    $perms = isset($_POST['permissions']) ? json_encode($_POST['permissions']) : json_encode([]);
    $role_id = isset($_POST['role_id']) ? (int)$_POST['role_id'] : 0;

    if (!empty($role_name)) {
        if ($role_id > 0) {
            // Update
            $stmt = $conn->prepare("UPDATE roles SET role_name = ?, permissions = ? WHERE id = ?");
            $stmt->bind_param("ssi", $role_name, $perms, $role_id);
        } else {
            // Insert
            $stmt = $conn->prepare("INSERT INTO roles (role_name, permissions) VALUES (?, ?)");
            $stmt->bind_param("ss", $role_name, $perms);
        }
        
        if ($stmt->execute()) {
            $_SESSION['success_msg'] = "Role saved successfully.";
        } else {
            $_SESSION['error_msg'] = "Error saving role. Name might be duplicate.";
        }
    }
    header("Location: user-roles.php");
    exit();
}

// Handle Delete Role
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $check = $conn->query("SELECT role_name FROM roles WHERE id = $id")->fetch_assoc();
    if ($check && $check['role_name'] !== 'Admin') {
        $conn->query("DELETE FROM roles WHERE id = $id");
        $_SESSION['success_msg'] = "Role deleted successfully.";
    } else {
        $_SESSION['error_msg'] = "Cannot delete Admin role.";
    }
    header("Location: user-roles.php");
    exit();
}

// Fetch Role for Editing
$edit_role = null;
$edit_perms = [];
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_role = $conn->query("SELECT * FROM roles WHERE id = $edit_id")->fetch_assoc();
    if ($edit_role) {
        $edit_perms = json_decode($edit_role['permissions'], true) ?? [];
    }
}

$result = $conn->query("SELECT * FROM roles ORDER BY id ASC");

include_once("include/header.php");
?>

<?php if (isset($_SESSION['success_msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (isset($_SESSION['error_msg'])): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?php echo $_SESSION['error_msg']; unset($_SESSION['error_msg']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row">
    <!-- Form Column -->
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title"><?php echo $edit_role ? 'Edit Role' : 'Create New Role'; ?></h3></div>
            <form method="POST">
                <div class="card-body">
                    <input type="hidden" name="role_id" value="<?php echo $edit_role['id'] ?? 0; ?>">
                    <div class="mb-3">
                        <label class="form-label">Role Name</label>
                        <input type="text" name="role_name" class="form-control" value="<?php echo htmlspecialchars($edit_role['role_name'] ?? ''); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Permissions</label>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($available_permissions as $key => $label): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="permissions[]" value="<?php echo $key; ?>" id="perm_<?php echo $key; ?>" 
                                        <?php echo (in_array($key, $edit_perms) || ($edit_role && in_array('all', $edit_perms))) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="perm_<?php echo $key; ?>"><?php echo $label; ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" name="save_role" class="btn btn-primary"><?php echo $edit_role ? 'Update Role' : 'Create Role'; ?></button>
                    <?php if($edit_role): ?><a href="user-roles.php" class="btn btn-secondary">Cancel</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- List Column -->
    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">Existing Roles</h3></div>
            <div class="card-body p-0">
                <table class="table table-striped">
                    <thead><tr><th>Role Name</th><th>Permissions</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()): 
                            $p = json_decode($row['permissions'], true);
                            $p_count = is_array($p) ? (in_array('all', $p) ? 'All Access' : count($p) . ' Permissions') : 'None';
                        ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['role_name']); ?></td>
                            <td><span class="badge text-bg-info"><?php echo $p_count; ?></span></td>
                            <td>
                                <a href="?edit=<?php echo $row['id']; ?>" class="btn btn-sm btn-primary"><i class="bi bi-pencil"></i></a>
                                <?php if($row['role_name'] !== 'Admin'): ?>
                                    <a href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this role?');" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i></a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include_once("include/footer.php"); ?>
