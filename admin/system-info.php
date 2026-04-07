<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

requirePermission('manage_settings');

// If raw output requested (for iframe)
if (isset($_GET['raw'])) {
    phpinfo();
    exit;
}

include_once("include/header.php");
?>

<div class="card card-info card-outline mb-4">
    <div class="card-header">
        <h3 class="card-title">System Information (PHP Info)</h3>
        <div class="card-tools">
            <a href="?raw=1" target="_blank" class="btn btn-tool" title="Open in new tab">
                <i class="bi bi-box-arrow-up-right"></i>
            </a>
            <button type="button" class="btn btn-tool" data-lte-toggle="card-maximize">
                <i data-lte-icon="maximize" class="bi bi-fullscreen"></i>
                <i data-lte-icon="minimize" class="bi bi-fullscreen-exit" style="display: none;"></i>
            </button>
        </div>
    </div>
    <div class="card-body p-0">
        <iframe src="?raw=1" style="width: 100%; height: 800px; border: none; display: block;"></iframe>
    </div>
</div>

<?php include_once("include/footer.php"); ?>
