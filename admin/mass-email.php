<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

requirePermission('manage_users');

$msg = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $role = $_POST['role'];
    $subject = trim($_POST['subject']);
    $message = trim($_POST['message']);
    
    $where = "";
    $table = "users";
    
    if ($role == 'Newsletter') {
        $table = "newsletter_subscribers";
    } elseif ($role != 'All') {
        $where = "WHERE role = '" . $conn->real_escape_string($role) . "'";
    }
    
    $emails = [];
    // Fetch emails based on selection
    $res = $conn->query("SELECT email FROM $table $where");
    while($row = $res->fetch_assoc()) {
        $emails[] = $row['email'];
    }
    
    // In a real production environment, use a queue or SMTP library like PHPMailer
    // For this demo, we use mail() in a loop (not recommended for thousands of users)
    $headers = "From: Admin <admin@roomify.com>\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    
    $count = 0;
    foreach($emails as $to) {
        if(mail($to, $subject, nl2br($message), $headers)) {
            $count++;
        }
    }
    
    $msg = "Email sent to $count users.";
}

include_once("include/header.php");
?>

<div class="card card-primary card-outline mb-4">
    <div class="card-header"><h3 class="card-title">Mass Email / Announcement</h3></div>
    <form method="POST">
        <div class="card-body">
            <?php if($msg) echo "<div class='alert alert-info'>$msg</div>"; ?>
            
            <div class="mb-3">
                <label class="form-label">Send To</label>
                <select name="role" class="form-select">
                    <option value="All">All Users</option>
                    <option value="Room Owner">Room Owners Only</option>
                    <option value="Buyer">Buyers Only</option>
                    <option value="Newsletter">Newsletter Subscribers</option>
                </select>
            </div>
            <div class="mb-3"><label class="form-label">Subject</label><input type="text" name="subject" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Message</label><textarea name="message" class="form-control" rows="6" required></textarea></div>
        </div>
        <div class="card-footer"><button type="submit" class="btn btn-primary"><i class="bi bi-send"></i> Send Email</button></div>
    </form>
</div>

<?php include_once("include/footer.php"); ?>
