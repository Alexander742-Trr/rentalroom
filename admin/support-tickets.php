<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Handle Bulk Delete
if (isset($_POST['bulk_delete']) && !empty($_POST['selected_tickets'])) {
    $ids = array_map('intval', $_POST['selected_tickets']);
    $ids_str = implode(',', $ids);
    $conn->query("DELETE FROM support_tickets WHERE id IN ($ids_str)");
    $_SESSION['success_msg'] = "Selected tickets deleted successfully.";
    header("Location: support-tickets.php");
    exit();
}

// Handle Due Date Update
if (isset($_POST['update_due_date'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : NULL;
    
    if ($due_date) {
        $stmt = $conn->prepare("UPDATE support_tickets SET due_date = ? WHERE id = ?");
        $stmt->bind_param("si", $due_date, $ticket_id);
        $stmt->execute();
    } else {
        $conn->query("UPDATE support_tickets SET due_date = NULL WHERE id = $ticket_id");
    }
    $_SESSION['success_msg'] = "Due date updated.";
    header("Location: support-tickets.php");
    exit();
}

// Handle Ticket Assignment
if (isset($_POST['assign_ticket'])) {
    $ticket_id = (int)$_POST['ticket_id'];
    $assigned_to = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : 'NULL';
    $conn->query("UPDATE support_tickets SET assigned_to = $assigned_to WHERE id = $ticket_id");
    $_SESSION['success_msg'] = "Ticket assignment updated.";
    header("Location: support-tickets.php");
    exit();
}

// Delete Ticket Logic
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $conn->query("DELETE FROM support_tickets WHERE id = $id");
    header("Location: support-tickets.php");
    exit();
}

// Toggle Status Logic
if (isset($_GET['toggle_status'])) {
    $id = (int)$_GET['toggle_status'];
    $t_res = $conn->query("SELECT user_id, subject, status FROM support_tickets WHERE id = $id");
    if ($t_res && $row = $t_res->fetch_assoc()) {
        $new_status = ($row['status'] == 'Open') ? 'Closed' : 'Open';
        $conn->query("UPDATE support_tickets SET status = '$new_status' WHERE id = $id");
        if($row['user_id']) sendNotification($row['user_id'], "Your ticket '{$row['subject']}' has been marked as $new_status.");
    }
    header("Location: support-tickets.php");
    exit();
}

// Search Logic
$status_filter = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$assigned_filter = $_GET['assigned_to'] ?? '';

$sql = "SELECT * FROM support_tickets WHERE 1=1";
if (!empty($status_filter)) {
    $sql .= " AND status = '" . $conn->real_escape_string($status_filter) . "'";
}
if ($assigned_filter == 'me') {
    $my_id = $_SESSION['user_id'];
    $sql .= " AND assigned_to = $my_id";
}
if (!empty($search)) {
    $search_term = "%$search%";
    $sql .= " AND (subject LIKE '$search_term' OR email LIKE '$search_term')";
}
$sql .= " ORDER BY FIELD(priority, 'High', 'Medium', 'Low'), created_at DESC";
$result = $conn->query($sql);

// Fetch Admins for Dropdown
$admins_res = $conn->query("SELECT id, name FROM users WHERE role = 'Admin'");
$admins = [];
while($a = $admins_res->fetch_assoc()) {
    $admins[] = $a;
}

include_once("include/header.php");
?>

<?php if (isset($_SESSION['success_msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['success_msg']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['success_msg']); ?>
<?php endif; ?>

<?php if (isset($_SESSION['error_msg'])): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo $_SESSION['error_msg']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['error_msg']); ?>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-header">
        <h3 class="card-title">Support Tickets</h3>
        <div class="card-tools">
            <form action="" method="GET">
                <div class="input-group input-group-sm" style="width: 450px;">
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">All Status</option>
                        <option value="Open" <?php if($status_filter == 'Open') echo 'selected'; ?>>Open</option>
                        <option value="Closed" <?php if($status_filter == 'Closed') echo 'selected'; ?>>Closed</option>
                    </select>
                    <a href="?assigned_to=me" class="btn btn-outline-primary <?php echo ($assigned_filter == 'me') ? 'active' : ''; ?>">My Tickets</a>
                    <input type="text" name="search" class="form-control float-right" placeholder="Search subject or email" value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-secondary"><i class="bi bi-search"></i></button>
                </div>
            </form>
        </div>
    </div>
    <form method="POST" onsubmit="return confirm('Are you sure you want to delete selected tickets?');">
        <div class="card-body p-0">
            <div class="p-2">
                <button type="submit" name="bulk_delete" class="btn btn-danger btn-sm">
                    <i class="bi bi-trash"></i> Delete Selected
                </button>
            </div>
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th style="width: 40px;"><input type="checkbox" onclick="document.querySelectorAll('.ticket-checkbox').forEach(c => c.checked = this.checked);"></th>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Subject</th>
                        <th>Priority</th>
                        <th>Assign To</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): ?>
                    <tr class="<?php echo ($row['priority'] == 'High') ? 'table-danger' : ''; ?>">
                        <td><input type="checkbox" name="selected_tickets[]" value="<?php echo $row['id']; ?>" class="ticket-checkbox"></td>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><?php echo htmlspecialchars($row['email']); ?></td>
                        <td><?php echo htmlspecialchars($row['subject']); ?></td>
                        <td>
                            <?php 
                                $badgeClass = match($row['priority']) {
                                    'High' => 'text-bg-danger',
                                    'Medium' => 'text-bg-warning',
                                    default => 'text-bg-secondary'
                                };
                            ?>
                            <span class="badge <?php echo $badgeClass; ?>"><?php echo $row['priority']; ?></span>
                        </td>
                        <td>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="ticket_id" value="<?php echo $row['id']; ?>">
                                <select name="assigned_to" class="form-select form-select-sm" onchange="this.form.submit()" style="width: 130px;">
                                    <option value="">Unassigned</option>
                                    <?php foreach($admins as $admin): ?>
                                        <option value="<?php echo $admin['id']; ?>" <?php echo ($row['assigned_to'] == $admin['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($admin['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="hidden" name="assign_ticket" value="1">
                            </form>
                        </td>
                        <td>
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="ticket_id" value="<?php echo $row['id']; ?>">
                                <input type="date" name="due_date" class="form-control form-control-sm" value="<?php echo $row['due_date'] ?? ''; ?>" onchange="this.form.submit()" style="width: 135px;">
                                <input type="hidden" name="update_due_date" value="1">
                            </form>
                        </td>
                        <td>
                            <span class="badge text-bg-<?php echo ($row['status'] ?? 'Open') == 'Open' ? 'success' : 'secondary'; ?>">
                                <?php echo htmlspecialchars($row['status'] ?? 'Open'); ?>
                            </span>
                        </td>
                        <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                        <td>
                            <a href="?toggle_status=<?php echo $row['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Toggle Status">
                                <i class="bi bi-arrow-repeat"></i>
                            </a>
                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#replyModal<?php echo $row['id']; ?>">
                                <i class="bi bi-reply"></i> Reply
                            </button>
                            <a href="?delete=<?php echo $row['id']; ?>" onclick="return confirm('Delete this ticket?');" class="btn btn-sm btn-danger"><i class="bi bi-trash"></i> Delete</a>
                            
                            <!-- Reply Modal -->
                            <div class="modal fade" id="replyModal<?php echo $row['id']; ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" style="color: black;">Reply to <?php echo htmlspecialchars($row['name']); ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <form action="reply-ticket.php" method="POST">
                                            <div class="modal-body" style="text-align: left; color: black;">
                                                <input type="hidden" name="ticket_id" value="<?php echo $row['id']; ?>">
                                                <input type="hidden" name="email" value="<?php echo htmlspecialchars($row['email']); ?>">
                                                <div class="mb-3">
                                                    <label class="form-label">Subject</label>
                                                    <input type="text" name="subject" class="form-control" value="Re: <?php echo htmlspecialchars($row['subject']); ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Message</label>
                                                    <div class="p-2 bg-light border rounded mb-2">
                                                        <small class="text-muted">User wrote:</small><br>
                                                        <?php echo nl2br(htmlspecialchars($row['message'])); ?>
                                                    </div>
                                                    <textarea name="reply_message" class="form-control" rows="5" placeholder="Type your reply here..." required></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                <button type="submit" class="btn btn-primary">Send Email</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </form>
</div>

<?php include_once("include/footer.php"); ?>
