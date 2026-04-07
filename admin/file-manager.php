<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

requirePermission('manage_settings');

// Base directory (Root of the project)
$base_dir = realpath(__DIR__ . '/../'); // Points to h:\xampp\htdocs\rentalroom\
$current_dir = $base_dir;
$relative_path = '';

// Helper: Recursive Copy
function recurseCopy($src, $dst) {
    $dir = opendir($src);
    @mkdir($dst);
    while(false !== ( $file = readdir($dir)) ) {
        if (( $file != '.' ) && ( $file != '..' )) {
            if ( is_dir($src . '/' . $file) ) {
                recurseCopy($src . '/' . $file,$dst . '/' . $file);
            }
            else {
                copy($src . '/' . $file,$dst . '/' . $file);
            }
        }
    }
    closedir($dir);
}

// Helper: Zip
function zipData($source, $destination) {
    if (extension_loaded('zip') && file_exists($source)) {
        $zip = new ZipArchive();
        if ($zip->open($destination, ZipArchive::CREATE)) {
            $source = realpath($source);
            if (is_dir($source)) {
                $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
                foreach ($files as $file) {
                    $file = realpath($file);
                    if (is_dir($file)) {
                        $zip->addEmptyDir(str_replace($source . DIRECTORY_SEPARATOR, '', $file . DIRECTORY_SEPARATOR));
                    } else if (is_file($file)) {
                        $zip->addFromString(str_replace($source . DIRECTORY_SEPARATOR, '', $file), file_get_contents($file));
                    }
                }
            } else if (is_file($source)) {
                $zip->addFromString(basename($source), file_get_contents($source));
            }
            return $zip->close();
        }
    }
    return false;
}

// Navigation Logic
if (isset($_GET['dir'])) {
    $requested_dir = realpath($base_dir . '/' . $_GET['dir']);
    if ($requested_dir && strpos($requested_dir, $base_dir) === 0 && is_dir($requested_dir)) {
        $current_dir = $requested_dir;
        $relative_path = $_GET['dir'];
    }
}

// Handle Download
if (isset($_GET['download'])) {
    $file_path = realpath($base_dir . '/' . $_GET['download']);
    if ($file_path && strpos($file_path, $base_dir) === 0 && is_file($file_path)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="'.basename($file_path).'"');
        header('Content-Length: ' . filesize($file_path));
        readfile($file_path);
        logAdminAction('Download File', "Downloaded " . basename($file_path));
        exit;
    }
}

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $path = isset($_POST['path']) ? realpath($base_dir . '/' . $_POST['path']) : '';

    // Security Check
    if ($path && strpos($path, $base_dir) !== 0) {
        $_SESSION['error_msg'] = "Access denied.";
    } else {
        if ($action === 'upload' && isset($_FILES['file'])) {
            $target = $current_dir . '/' . basename($_FILES['file']['name']);
            if (move_uploaded_file($_FILES['file']['tmp_name'], $target)) {
                logAdminAction('File Upload', "Uploaded " . basename($target));
                $_SESSION['success_msg'] = "File uploaded successfully.";
            } else {
                $_SESSION['error_msg'] = "Upload failed.";
            }
        } elseif ($action === 'create_folder') {
            $new_folder = $current_dir . '/' . preg_replace('/[^a-zA-Z0-9_\-]/', '', $_POST['folder_name']);
            if (!file_exists($new_folder) && mkdir($new_folder)) {
                logAdminAction('Create Folder', "Created folder " . basename($new_folder));
                $_SESSION['success_msg'] = "Folder created.";
            }
        } elseif ($action === 'create_file') {
            $new_file = $current_dir . '/' . preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $_POST['file_name']);
            if (!file_exists($new_file) && file_put_contents($new_file, '') !== false) {
                logAdminAction('Create File', "Created file " . basename($new_file));
                $_SESSION['success_msg'] = "File created.";
            }
        } elseif ($action === 'delete') {
            if (is_file($path)) {
                unlink($path);
                logAdminAction('Delete File', "Deleted " . basename($path));
                $_SESSION['success_msg'] = "File deleted.";
            } elseif (is_dir($path)) {
                // Simple rmdir (only works if empty)
                if (@rmdir($path)) {
                    logAdminAction('Delete Folder', "Deleted folder " . basename($path));
                    $_SESSION['success_msg'] = "Folder deleted.";
                } else {
                    $_SESSION['error_msg'] = "Folder must be empty to delete.";
                }
            }
        } elseif ($action === 'edit_file') {
            $content = $_POST['content'];
            file_put_contents($path, $content);
            logAdminAction('Edit File', "Edited " . basename($path));
            $_SESSION['success_msg'] = "File saved.";
        }
        elseif ($action === 'rename') {
            $new_name = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', $_POST['new_name']);
            $new_path = dirname($path) . '/' . $new_name;
            if (!file_exists($new_path)) {
                rename($path, $new_path);
                logAdminAction('Rename', "Renamed " . basename($path) . " to $new_name");
                $_SESSION['success_msg'] = "Renamed successfully.";
            } else {
                $_SESSION['error_msg'] = "File already exists.";
            }
        }
        elseif ($action === 'copy') {
            $dest_folder = realpath($base_dir . '/' . $_POST['destination']);
            if ($dest_folder && strpos($dest_folder, $base_dir) === 0 && is_dir($dest_folder)) {
                $dest_path = $dest_folder . '/' . basename($path);
                if (!file_exists($dest_path)) {
                    if (is_dir($path)) recurseCopy($path, $dest_path);
                    else copy($path, $dest_path);
                    logAdminAction('Copy', "Copied " . basename($path));
                    $_SESSION['success_msg'] = "Copied successfully.";
                }
            }
        }
        elseif ($action === 'move') {
            $dest_folder = realpath($base_dir . '/' . $_POST['destination']);
            if ($dest_folder && strpos($dest_folder, $base_dir) === 0 && is_dir($dest_folder)) {
                $dest_path = $dest_folder . '/' . basename($path);
                if (!file_exists($dest_path)) {
                    rename($path, $dest_path);
                    logAdminAction('Move', "Moved " . basename($path));
                    $_SESSION['success_msg'] = "Moved successfully.";
                }
            }
        }
        elseif ($action === 'zip') {
            $zip_name = $path . '.zip';
            if (zipData($path, $zip_name)) {
                logAdminAction('Zip', "Compressed " . basename($path));
                $_SESSION['success_msg'] = "Archive created.";
            }
        }
        elseif ($action === 'unzip') {
            $zip = new ZipArchive;
            if ($zip->open($path) === TRUE) {
                $zip->extractTo(dirname($path));
                $zip->close();
                logAdminAction('Unzip', "Extracted " . basename($path));
                $_SESSION['success_msg'] = "Extracted successfully.";
            } else {
                $_SESSION['error_msg'] = "Failed to extract.";
            }
        }
    }
    header("Location: file-manager.php?dir=" . urlencode($relative_path));
    exit();
}

// Read Directory
$items = scandir($current_dir);
if ($items === false) $items = [];
$folders = [];
$files = [];
foreach ($items as $item) {
    if ($item === '.' || $item === '..') continue;
    $item_path = $current_dir . '/' . $item;
    $rel_item_path = ($relative_path ? $relative_path . '/' : '') . $item;
    
    if (is_dir($item_path)) {
        $folders[] = ['name' => $item, 'path' => $rel_item_path];
    } else {
        $ext = pathinfo($item_path, PATHINFO_EXTENSION);
        $size = round(filesize($item_path) / 1024, 2) . ' KB';
        $files[] = ['name' => $item, 'path' => $rel_item_path, 'ext' => $ext, 'size' => $size];
    }
}

// Handle Edit View
$edit_file = null;
$edit_content = '';
if (isset($_GET['edit'])) {
    $file_to_edit = realpath($base_dir . '/' . $_GET['edit']);
    if ($file_to_edit && strpos($file_to_edit, $base_dir) === 0 && is_file($file_to_edit)) {
        $edit_file = $_GET['edit'];
        $edit_content = file_get_contents($file_to_edit);
    }
}

include_once("include/header.php");
?>

<?php if (isset($_SESSION['success_msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?php echo $_SESSION['success_msg']; unset($_SESSION['success_msg']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>
<?php if (isset($_SESSION['error_msg'])): ?>
    <div class="alert alert-danger alert-dismissible fade show"><?php echo $_SESSION['error_msg']; unset($_SESSION['error_msg']); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card card-primary card-outline mb-4">
    <div class="card-header">
        <h3 class="card-title">
            <a href="file-manager.php"><i class="bi bi-hdd-network"></i> Project Root</a>
            <?php if ($relative_path): ?>
                / <?php echo htmlspecialchars($relative_path); ?>
            <?php endif; ?>
        </h3>
        <div class="card-tools">
            <?php if (!$edit_file): ?>
            <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#uploadModal"><i class="bi bi-upload"></i> Upload</button>
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createModal"><i class="bi bi-plus-lg"></i> New</button>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <?php if ($edit_file): ?>
            <form method="POST">
                <input type="hidden" name="action" value="edit_file">
                <input type="hidden" name="path" value="<?php echo $edit_file; ?>">
                <div class="mb-3">
                    <label>Editing: <?php echo htmlspecialchars(basename($edit_file)); ?></label>
                    <textarea name="content" class="form-control" rows="20" style="font-family: monospace;"><?php echo htmlspecialchars($edit_content); ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="file-manager.php?dir=<?php echo urlencode(dirname($edit_file) == '.' ? '' : dirname($edit_file)); ?>" class="btn btn-secondary">Cancel</a>
            </form>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Name</th><th>Size</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php if ($relative_path): ?>
                            <tr>
                                <td colspan="3"><a href="?dir=<?php echo urlencode(dirname($relative_path) == '.' ? '' : dirname($relative_path)); ?>"><i class="bi bi-arrow-return-left"></i> ..</a></td>
                            </tr>
                        <?php endif; ?>
                        
                        <?php foreach ($folders as $folder): ?>
                            <tr>
                                <td><a href="?dir=<?php echo urlencode($folder['path']); ?>"><i class="bi bi-folder-fill text-warning"></i> <?php echo htmlspecialchars($folder['name']); ?></a></td>
                                <td>-</td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-xs btn-secondary dropdown-toggle" data-bs-toggle="dropdown">Action</button>
                                        <ul class="dropdown-menu">
                                            <li><a class="dropdown-item" href="#" onclick="openRenameModal('<?php echo $folder['path']; ?>', '<?php echo $folder['name']; ?>')"><i class="bi bi-pencil-square"></i> Rename</a></li>
                                            <li><a class="dropdown-item" href="#" onclick="openMoveModal('<?php echo $folder['path']; ?>')"><i class="bi bi-arrows-move"></i> Move</a></li>
                                            <li><a class="dropdown-item" href="#" onclick="openCopyModal('<?php echo $folder['path']; ?>')"><i class="bi bi-files"></i> Copy</a></li>
                                            <li><a class="dropdown-item" href="#" onclick="submitAction('zip', '<?php echo $folder['path']; ?>')"><i class="bi bi-file-zip"></i> Compress</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item text-danger" href="#" onclick="if(confirm('Delete folder?')) submitAction('delete', '<?php echo $folder['path']; ?>')"><i class="bi bi-trash"></i> Delete</a></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php foreach ($files as $file): ?>
                            <tr>
                                <td>
                                    <?php 
                                        $icon = 'bi-file-earmark';
                                        if (in_array($file['ext'], ['jpg','png','gif'])) $icon = 'bi-file-image';
                                        if ($file['ext'] == 'php') $icon = 'bi-filetype-php';
                                        if ($file['ext'] == 'html') $icon = 'bi-filetype-html';
                                        if ($file['ext'] == 'css') $icon = 'bi-filetype-css';
                                        if ($file['ext'] == 'js') $icon = 'bi-filetype-js';
                                    ?>
                                    <i class="bi <?php echo $icon; ?>"></i> <?php echo htmlspecialchars($file['name']); ?>
                                </td>
                                <td><?php echo $file['size']; ?></td>
                                <td>
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-xs btn-secondary dropdown-toggle" data-bs-toggle="dropdown">Action</button>
                                        <ul class="dropdown-menu">
                                            <li><a class="dropdown-item" href="?edit=<?php echo urlencode($file['path']); ?>"><i class="bi bi-pencil"></i> Edit</a></li>
                                            <li><a class="dropdown-item" href="#" onclick="openRenameModal('<?php echo $file['path']; ?>', '<?php echo $file['name']; ?>')"><i class="bi bi-pencil-square"></i> Rename</a></li>
                                            <li><a class="dropdown-item" href="#" onclick="openMoveModal('<?php echo $file['path']; ?>')"><i class="bi bi-arrows-move"></i> Move</a></li>
                                            <li><a class="dropdown-item" href="#" onclick="openCopyModal('<?php echo $file['path']; ?>')"><i class="bi bi-files"></i> Copy</a></li>
                                            <li><a class="dropdown-item" href="?download=<?php echo urlencode($file['path']); ?>"><i class="bi bi-download"></i> Download</a></li>
                                            <li><a class="dropdown-item" href="#" onclick="submitAction('zip', '<?php echo $file['path']; ?>')"><i class="bi bi-file-zip"></i> Compress</a></li>
                                            <?php if($file['ext'] == 'zip'): ?>
                                                <li><a class="dropdown-item" href="#" onclick="submitAction('unzip', '<?php echo $file['path']; ?>')"><i class="bi bi-box-seam"></i> Extract</a></li>
                                            <?php endif; ?>
                                            <li><hr class="dropdown-divider"></li>
                                            <li><a class="dropdown-item text-danger" href="#" onclick="if(confirm('Delete file?')) submitAction('delete', '<?php echo $file['path']; ?>')"><i class="bi bi-trash"></i> Delete</a></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Upload File</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="action" value="upload">
                <input type="hidden" name="path" value="<?php echo $relative_path; ?>">
                <input type="file" name="file" class="form-control" required>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary">Upload</button></div>
        </form>
    </div>
</div>

<!-- Create Modal -->
<div class="modal fade" id="createModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Create New</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="path" value="<?php echo $relative_path; ?>">
                <div class="mb-3">
                    <label>Type</label>
                    <select name="action" class="form-select" id="createType">
                        <option value="create_file">File</option>
                        <option value="create_folder">Folder</option>
                    </select>
                </div>
                <div class="mb-3" id="fileNameGroup">
                    <label>Name</label>
                    <input type="text" name="file_name" class="form-control" placeholder="e.g. new_page.php">
                </div>
                <div class="mb-3 d-none" id="folderNameGroup">
                    <label>Folder Name</label>
                    <input type="text" name="folder_name" class="form-control" placeholder="e.g. images">
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary">Create</button></div>
        </form>
    </div>
</div>

<!-- Rename Modal -->
<div class="modal fade" id="renameModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Rename</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="action" value="rename">
                <input type="hidden" name="path" id="renamePath">
                <div class="mb-3">
                    <label>New Name</label>
                    <input type="text" name="new_name" id="renameName" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary">Rename</button></div>
        </form>
    </div>
</div>

<!-- Move/Copy Modal -->
<div class="modal fade" id="moveCopyModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header"><h5 class="modal-title" id="moveCopyTitle">Move/Copy</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <input type="hidden" name="action" id="moveCopyAction">
                <input type="hidden" name="path" id="moveCopyPath">
                <div class="mb-3">
                    <label>Destination Folder (Relative to Root)</label>
                    <input type="text" name="destination" class="form-control" placeholder="e.g. assests/img" value="<?php echo htmlspecialchars($relative_path); ?>" required>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary">Submit</button></div>
        </form>
    </div>
</div>

<!-- Hidden Form for Actions -->
<form id="actionForm" method="POST" style="display:none;">
    <input type="hidden" name="action" id="formAction">
    <input type="hidden" name="path" id="formPath">
</form>

<script>
    document.getElementById('createType').addEventListener('change', function() {
        if(this.value == 'create_folder') {
            document.getElementById('fileNameGroup').classList.add('d-none');
            document.getElementById('folderNameGroup').classList.remove('d-none');
        } else {
            document.getElementById('fileNameGroup').classList.remove('d-none');
            document.getElementById('folderNameGroup').classList.add('d-none');
        }
    });

    function submitAction(action, path) {
        document.getElementById('formAction').value = action;
        document.getElementById('formPath').value = path;
        document.getElementById('actionForm').submit();
    }

    function openRenameModal(path, name) {
        document.getElementById('renamePath').value = path;
        document.getElementById('renameName').value = name;
        new bootstrap.Modal(document.getElementById('renameModal')).show();
    }

    function openMoveModal(path) {
        document.getElementById('moveCopyTitle').innerText = 'Move Item';
        document.getElementById('moveCopyAction').value = 'move';
        document.getElementById('moveCopyPath').value = path;
        new bootstrap.Modal(document.getElementById('moveCopyModal')).show();
    }

    function openCopyModal(path) {
        document.getElementById('moveCopyTitle').innerText = 'Copy Item';
        document.getElementById('moveCopyAction').value = 'copy';
        document.getElementById('moveCopyPath').value = path;
        new bootstrap.Modal(document.getElementById('moveCopyModal')).show();
    }
</script>

<?php include_once("include/footer.php"); ?>
