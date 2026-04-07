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
    $site_name = trim($_POST['site_name']);
    $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
    $logo_path = $settings['site_logo'];

    // Handle Logo Upload
    if (isset($_FILES['site_logo']) && $_FILES['site_logo']['error'] == 0) {
        $target_dir = "../assests/img/";
        $file_name = "logo_" . time() . "_" . basename($_FILES["site_logo"]["name"]);
        $target_file = $target_dir . $file_name;
        
        if (move_uploaded_file($_FILES["site_logo"]["tmp_name"], $target_file)) {
            $logo_path = "assests/img/" . $file_name;
        }
    }

    $stmt = $conn->prepare("UPDATE settings SET site_name = ?, site_logo = ?, maintenance_mode = ? WHERE id = 1");
    $stmt->bind_param("ssi", $site_name, $logo_path, $maintenance_mode);
    
    if ($stmt->execute()) {
        $message = "Settings updated successfully.";
        $settings = $conn->query("SELECT * FROM settings WHERE id = 1")->fetch_assoc(); // Refresh
    } else {
        $message = "Error updating settings.";
    }
}

include_once("include/header.php");
?>

<div class="card card-primary card-outline mb-4">
    <div class="card-header">
        <h3 class="card-title">System Settings</h3>
    </div>
    <form method="POST" enctype="multipart/form-data">
        <div class="card-body">
            <?php if($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>

            <div class="mb-3">
                <label class="form-label">Site Name</label>
                <input type="text" name="site_name" class="form-control" value="<?php echo htmlspecialchars($settings['site_name']); ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Current Logo</label><br>
                <?php if(!empty($settings['site_logo'])): ?>
                    <img src="../<?php echo $settings['site_logo']; ?>" alt="Site Logo" style="height: 50px; background: #ccc; padding: 5px; border-radius: 4px;">
                <?php else: ?>
                    <span class="text-muted">No logo uploaded</span>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label class="form-label">Upload New Logo</label>
                <input type="file" name="site_logo" class="form-control">
            </div>

            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch" id="maintenance_mode" name="maintenance_mode" <?php echo $settings['maintenance_mode'] ? 'checked' : ''; ?>>
                <label class="form-check-label" for="maintenance_mode">Enable Maintenance Mode</label>
                <div class="form-text text-danger">If enabled, only Admins can access the site.</div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary">Save Settings</button>
        </div>
    </form>
</div>

<?php include_once("include/footer.php"); ?>
