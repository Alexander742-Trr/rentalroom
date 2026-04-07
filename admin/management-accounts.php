<?php
session_start();
require_once '../db/config.php';
require_once '../include/security.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header('Location: ../auth/login.php');
    exit();
}

requirePermission('manage_users');

$management_roles = ['Manager', 'HR', 'Operations', 'Finance', 'Sales', 'Support', 'Marketing'];
$errors = [];

$edit_id = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$edit_user = null;

if ($edit_id > 0) {
    $stmt_edit = $conn->prepare("SELECT id, name, email, role, status FROM users WHERE id = ? AND role IN ('Manager','HR','Operations','Finance','Sales','Support','Marketing') LIMIT 1");
    $stmt_edit->bind_param('i', $edit_id);
    $stmt_edit->execute();
    $edit_user = $stmt_edit->get_result()->fetch_assoc();
    $stmt_edit->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfPost();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_account') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $role = trim((string)($_POST['role'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($name === '' || strlen($name) < 2) {
            $errors[] = 'Name is required.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required.';
        }
        if (!in_array($role, $management_roles, true)) {
            $errors[] = 'Invalid management role selected.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }

        if (empty($errors)) {
            $stmt_check = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt_check->bind_param('s', $email);
            $stmt_check->execute();
            $exists = $stmt_check->get_result()->num_rows > 0;
            $stmt_check->close();

            if ($exists) {
                $errors[] = 'Email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $status = 'Active';
                $verified = 1;
                $stmt = $conn->prepare('INSERT INTO users (name, email, password, role, status, is_verified) VALUES (?, ?, ?, ?, ?, ?)');
                $stmt->bind_param('sssssi', $name, $email, $hash, $role, $status, $verified);
                if ($stmt->execute()) {
                    $_SESSION['success_msg'] = 'Management account created successfully.';
                } else {
                    $_SESSION['error_msg'] = 'Failed to create account.';
                }
                $stmt->close();
                header('Location: management-accounts.php');
                exit();
            }
        }
    }

    if ($action === 'update_account') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $name = trim((string)($_POST['name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $role = trim((string)($_POST['role'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($user_id <= 0) {
            $errors[] = 'Invalid account selected.';
        }
        if ($name === '' || strlen($name) < 2) {
            $errors[] = 'Name is required.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Valid email is required.';
        }
        if (!in_array($role, $management_roles, true)) {
            $errors[] = 'Invalid management role selected.';
        }
        if ($password !== '' && strlen($password) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        }

        if (empty($errors)) {
            $stmt_exists = $conn->prepare("SELECT id FROM users WHERE id = ? AND role IN ('Manager','HR','Operations','Finance','Sales','Support','Marketing') LIMIT 1");
            $stmt_exists->bind_param('i', $user_id);
            $stmt_exists->execute();
            $ok_user = $stmt_exists->get_result()->num_rows > 0;
            $stmt_exists->close();

            if (!$ok_user) {
                $errors[] = 'Management account not found.';
            } else {
                $stmt_email = $conn->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
                $stmt_email->bind_param('si', $email, $user_id);
                $stmt_email->execute();
                $email_taken = $stmt_email->get_result()->num_rows > 0;
                $stmt_email->close();

                if ($email_taken) {
                    $errors[] = 'Email already in use by another account.';
                } else {
                    if ($password !== '') {
                        $hash = password_hash($password, PASSWORD_DEFAULT);
                        $stmt_upd = $conn->prepare('UPDATE users SET name = ?, email = ?, role = ?, password = ? WHERE id = ?');
                        $stmt_upd->bind_param('ssssi', $name, $email, $role, $hash, $user_id);
                    } else {
                        $stmt_upd = $conn->prepare('UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?');
                        $stmt_upd->bind_param('sssi', $name, $email, $role, $user_id);
                    }

                    if ($stmt_upd->execute()) {
                        $_SESSION['success_msg'] = 'Management account updated successfully.';
                    } else {
                        $_SESSION['error_msg'] = 'Failed to update account.';
                    }
                    $stmt_upd->close();
                    header('Location: management-accounts.php');
                    exit();
                }
            }
        }

        $edit_id = $user_id;
        $edit_user = [
            'id' => $user_id,
            'name' => $name,
            'email' => $email,
            'role' => $role,
            'status' => 'Active'
        ];
    }

    if ($action === 'change_status') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $new_status = (string)($_POST['new_status'] ?? 'Active');
        if ($user_id > 0 && in_array($new_status, ['Active', 'Banned'], true)) {
            $stmt = $conn->prepare("UPDATE users SET status = ? WHERE id = ? AND role IN ('Manager','HR','Operations','Finance','Sales','Support','Marketing')");
            $stmt->bind_param('si', $new_status, $user_id);
            $stmt->execute();
            $stmt->close();
            $_SESSION['success_msg'] = 'Account status updated.';
        }
        header('Location: management-accounts.php');
        exit();
    }
}

$list = $conn->query("SELECT id, name, email, role, status, created_at, last_login FROM users WHERE role IN ('Manager','HR','Operations','Finance','Sales','Support','Marketing') ORDER BY created_at DESC");

include_once 'include/header.php';
?>

<?php if (isset($_SESSION['success_msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($_SESSION['success_msg']); unset($_SESSION['success_msg']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (isset($_SESSION['error_msg'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($_SESSION['error_msg']); unset($_SESSION['error_msg']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $e): ?>
            <div><?php echo htmlspecialchars($e); ?></div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-4">
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title"><?php echo $edit_user ? 'Edit Management Account' : 'Add Management Account'; ?></h3></div>
            <form method="POST">
                <div class="card-body">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="<?php echo $edit_user ? 'update_account' : 'create_account'; ?>">
                    <?php if ($edit_user): ?>
                        <input type="hidden" name="user_id" value="<?php echo (int)$edit_user['id']; ?>">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars((string)($edit_user['name'] ?? '')); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars((string)($edit_user['email'] ?? '')); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <select name="role" class="form-select" required>
                            <option value="">Select Role</option>
                            <?php foreach ($management_roles as $r): ?>
                                <option value="<?php echo htmlspecialchars($r); ?>" <?php echo (($edit_user['role'] ?? '') === $r) ? 'selected' : ''; ?>><?php echo htmlspecialchars($r); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo $edit_user ? 'New Password (optional)' : 'Password'; ?></label>
                        <input type="password" name="password" class="form-control" minlength="8" <?php echo $edit_user ? '' : 'required'; ?>>
                        <small class="text-muted"><?php echo $edit_user ? 'Leave blank to keep current password.' : 'Minimum 8 characters'; ?></small>
                    </div>
                </div>
                <div class="card-footer d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi <?php echo $edit_user ? 'bi-pencil-square' : 'bi-person-plus'; ?>"></i>
                        <?php echo $edit_user ? 'Update' : 'Create'; ?>
                    </button>
                    <?php if ($edit_user): ?>
                        <a href="management-accounts.php" class="btn btn-secondary">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <div class="col-md-8">
        <div class="card mb-4">
            <div class="card-header"><h3 class="card-title">Management Accounts</h3></div>
            <div class="card-body p-0">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($list && $list->num_rows > 0): ?>
                        <?php while ($u = $list->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($u['name']); ?></td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td><span class="badge text-bg-info"><?php echo htmlspecialchars($u['role']); ?></span></td>
                                <td>
                                    <span class="badge text-bg-<?php echo $u['status'] === 'Active' ? 'success' : 'danger'; ?>">
                                        <?php echo htmlspecialchars($u['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo !empty($u['last_login']) ? date('d M Y h:i A', strtotime($u['last_login'])) : 'Never'; ?></td>
                                <td class="d-flex gap-1">
                                    <a href="management-accounts.php?edit=<?php echo (int)$u['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                    <form method="POST" style="display:inline-block;">
                                        <?php echo csrfField(); ?>
                                        <input type="hidden" name="action" value="change_status">
                                        <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                                        <input type="hidden" name="new_status" value="<?php echo $u['status'] === 'Active' ? 'Banned' : 'Active'; ?>">
                                        <button type="submit" class="btn btn-sm btn-<?php echo $u['status'] === 'Active' ? 'warning' : 'success'; ?>">
                                            <?php echo $u['status'] === 'Active' ? 'Ban' : 'Activate'; ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center py-3">No management accounts found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include_once 'include/footer.php'; ?>
