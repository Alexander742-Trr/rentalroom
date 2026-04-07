<?php
include_once __DIR__ . '/include/header.php';
require_once __DIR__ . '/include/role_matrix.php';

$role = $_SESSION['user_role'] ?? 'Management';
$uid = (int)$_SESSION['user_id'];
$roleWork = managementRoleWork($role);
$rolePermissions = managementRolePermissions($role);

$open_tickets = 0;
$my_messages = 0;
$blog_count = 0;
$kyc_pending = 0;
$daily_rooms = 0;

$q1 = $conn->query("SELECT COUNT(*) as c FROM support_tickets WHERE status = 'Open'");
if ($q1) { $open_tickets = (int)($q1->fetch_assoc()['c'] ?? 0); }

$stmt_msg = $conn->prepare("SELECT COUNT(*) as c FROM messages WHERE receiver_id = ? AND is_read = 0");
$stmt_msg->bind_param("i", $uid);
$stmt_msg->execute();
$my_messages = (int)($stmt_msg->get_result()->fetch_assoc()['c'] ?? 0);
$stmt_msg->close();

$q3 = $conn->query("SELECT COUNT(*) as c FROM blog_posts WHERE status = 'Published'");
if ($q3) { $blog_count = (int)($q3->fetch_assoc()['c'] ?? 0); }

$q4 = $conn->query("SELECT COUNT(*) as c FROM kyc_requests WHERE status = 'Pending'");
if ($q4) { $kyc_pending = (int)($q4->fetch_assoc()['c'] ?? 0); }

$q5 = $conn->query("SELECT COUNT(*) as c FROM rooms WHERE billing_cycle IN ('daily','both') AND status = 'Active'");
if ($q5) { $daily_rooms = (int)($q5->fetch_assoc()['c'] ?? 0); }
?>

<h1 style="margin-top:0;">Management Dashboard</h1>
<p style="color:#6b7280;">Logged in as: <strong><?php echo htmlspecialchars($role); ?></strong></p>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-top:20px;">
    <div class="card">
        <h3 style="margin:0;font-size:30px;"><?php echo $open_tickets; ?></h3>
        <p style="margin:6px 0 0;color:#6b7280;">Open Support Tickets</p>
    </div>
    <div class="card">
        <h3 style="margin:0;font-size:30px;"><?php echo $my_messages; ?></h3>
        <p style="margin:6px 0 0;color:#6b7280;">Unread Messages</p>
    </div>
    <div class="card">
        <h3 style="margin:0;font-size:30px;"><?php echo $blog_count; ?></h3>
        <p style="margin:6px 0 0;color:#6b7280;">Published Blogs</p>
    </div>
    <div class="card">
        <h3 style="margin:0;font-size:30px;"><?php echo $kyc_pending; ?></h3>
        <p style="margin:6px 0 0;color:#6b7280;">Pending KYC Requests</p>
    </div>
    <div class="card">
        <h3 style="margin:0;font-size:30px;"><?php echo $daily_rooms; ?></h3>
        <p style="margin:6px 0 0;color:#6b7280;">Active Daily-Rent Rooms</p>
    </div>
</div>

<section id="work" class="card" style="margin-top:20px;">
    <h3 style="margin-top:0;">Role Work Definition</h3>
    <p style="color:#6b7280;margin-top:0;">Assigned responsibilities for <strong><?php echo htmlspecialchars($role); ?></strong></p>
    <ul style="margin:0;padding-left:18px;line-height:1.8;">
        <?php foreach ($roleWork as $w): ?>
            <li><?php echo htmlspecialchars($w); ?></li>
        <?php endforeach; ?>
    </ul>
</section>

<section id="permissions" class="card" style="margin-top:20px;">
    <h3 style="margin-top:0;">Role Permissions</h3>
    <?php if (!empty($rolePermissions)): ?>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <?php foreach ($rolePermissions as $perm): ?>
                <span style="background:#eef2ff;color:#3730a3;border-radius:999px;padding:6px 10px;font-size:12px;">
                    <?php echo htmlspecialchars($perm); ?>
                </span>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p style="color:#b91c1c;margin:0;">No permissions mapped for this role yet.</p>
    <?php endif; ?>
</section>

<?php include_once __DIR__ . '/include/footer.php'; ?>
