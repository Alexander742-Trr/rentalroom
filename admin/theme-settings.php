<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

requirePermission('manage_settings');

$message = "";
$settings = $conn->query("SELECT * FROM settings WHERE id = 1")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $primary_color = $_POST['primary_color'];
    $secondary_color = $_POST['secondary_color'];

    $stmt = $conn->prepare("UPDATE settings SET primary_color = ?, secondary_color = ? WHERE id = 1");
    $stmt->bind_param("ss", $primary_color, $secondary_color);
    
    if ($stmt->execute()) {
        $message = "Theme settings updated successfully.";
        $settings = $conn->query("SELECT * FROM settings WHERE id = 1")->fetch_assoc(); // Refresh
    } else {
        $message = "Error updating settings.";
    }
}

include_once("include/header.php");
?>

<div class="card card-primary card-outline mb-4">
    <div class="card-header">
        <h3 class="card-title">Theme Settings</h3>
    </div>
    <form method="POST">
        <div class="card-body">
            <?php if($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Primary Color</label>
                        <div class="input-group">
                            <input type="color" class="form-control form-control-color" id="primary_color" name="primary_color" value="<?php echo htmlspecialchars($settings['primary_color'] ?? '#007bff'); ?>" title="Choose your color">
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($settings['primary_color'] ?? '#007bff'); ?>" readonly>
                        </div>
                        <div class="form-text">Used for buttons, links, and highlights.</div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Secondary Color</label>
                        <div class="input-group">
                            <input type="color" class="form-control form-control-color" id="secondary_color" name="secondary_color" value="<?php echo htmlspecialchars($settings['secondary_color'] ?? '#6c757d'); ?>" title="Choose your color">
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($settings['secondary_color'] ?? '#6c757d'); ?>" readonly>
                        </div>
                        <div class="form-text">Used for secondary buttons and backgrounds.</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
    </form>
</div>

<?php include_once("include/footer.php"); ?>
