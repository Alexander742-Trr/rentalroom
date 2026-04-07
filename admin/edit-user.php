<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

$id = $_GET['id'] ?? 0;
$message = "";
$error = "";

// Fetch User
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die("User not found.");
}

// Handle Force Logout
if (isset($_POST['force_logout'])) {
    // Increment auth_version to invalidate existing sessions
    $conn->query("UPDATE users SET auth_version = auth_version + 1 WHERE id = $id");
    $message = "User has been forced to logout.";
    // Re-fetch user to get updated data if needed, though not strictly necessary here
}

// Handle Update
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];
    $new_password = trim($_POST['new_password']);

    if (!empty($new_password)) {
        // Update with password reset
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, role=?, password=? WHERE id=?");
        $stmt->bind_param("ssssi", $name, $email, $role, $hashed_password, $id);
        $message = "User updated & Password reset successfully!";
    } else {
        // Update details only
        $stmt = $conn->prepare("UPDATE users SET name=?, email=?, role=? WHERE id=?");
        $stmt->bind_param("sssi", $name, $email, $role, $id);
        $message = "User details updated successfully!";
    }

    if ($stmt->execute()) {
        // Refresh user data
        $user['name'] = $name;
        $user['email'] = $email;
        $user['role'] = $role;
    } else {
        $error = "Error updating user.";
    }
}

include_once("include/header.php");
?>

<div class="card card-primary card-outline mb-4">
    <div class="card-header">
        <h3 class="card-title">Edit User: <?php echo htmlspecialchars($user['name']); ?></h3>
    </div>
    <form method="POST">
        <div class="card-body">
            <?php if($message) echo "<div class='alert alert-success'>$message</div>"; ?>
            <?php if($error) echo "<div class='alert alert-danger'>$error</div>"; ?>

            <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Role</label>
                <select name="role" class="form-select">
                    <?php 
                    $roles_res = $conn->query("SELECT role_name FROM roles ORDER BY role_name");
                    while($r = $roles_res->fetch_assoc()): 
                    ?>
                        <option value="<?php echo htmlspecialchars($r['role_name']); ?>" <?php if($user['role'] == $r['role_name']) echo 'selected'; ?>><?php echo htmlspecialchars($r['role_name']); ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label text-danger">Reset Password (Optional)</label>
                <input type="text" name="new_password" class="form-control border-danger" placeholder="Enter new password to reset (leave empty to keep current)">
                <div class="form-text">Only fill this if the user forgot their password.</div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">Update User</button>
            <a href="users.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
    
    <div class="card-footer border-top">
        <h5 class="text-danger fs-6">Danger Zone</h5>
        <form method="POST" onsubmit="return confirm('Are you sure? This will log the user out from all devices immediately.');">
            <button type="submit" name="force_logout" class="btn btn-danger btn-sm"><i class="bi bi-power"></i> Force Logout</button>
        </form>
    </div>
</div>

<?php include_once("include/footer.php"); ?>
