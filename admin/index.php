<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

// --- 1. Fetch Key Metrics ---
$total_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE role != 'Admin'")->fetch_assoc()['count'];
$total_rooms = $conn->query("SELECT COUNT(*) as count FROM rooms")->fetch_assoc()['count'];
$total_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings")->fetch_assoc()['count'];

// Calculate Total Revenue (Sum of price for all bookings)
$revenue_res = $conn->query("SELECT SUM(r.price) as total FROM bookings b JOIN rooms r ON b.room_id = r.id WHERE b.payment_status = 'Paid'");
$total_revenue = $revenue_res->fetch_assoc()['total'] ?? 0;

// --- 1.1 Today's Stats (Real-time) ---
$today = date('Y-m-d');
$rooms_today = $conn->query("SELECT COUNT(*) as count FROM rooms WHERE DATE(created_at) = '$today'")->fetch_assoc()['count'];
$bookings_today = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE DATE(created_at) = '$today'")->fetch_assoc()['count'];

// --- 2. Fetch Latest Members (Users) ---
$latest_users = $conn->query("SELECT u.*, p.profile_image FROM users u LEFT JOIN profiles p ON p.user_id = u.id WHERE u.role != 'Admin' ORDER BY u.id DESC LIMIT 8");

// --- 3. Fetch Latest Bookings (Orders) ---
$latest_bookings = $conn->query("
    SELECT b.*, r.title, u.name as buyer_name 
    FROM bookings b 
    JOIN rooms r ON b.room_id = r.id 
    JOIN users u ON b.user_id = u.id 
    ORDER BY b.created_at DESC LIMIT 7
");

// --- 4. Fetch Recent Messages (Direct Chat) ---
$latest_messages = $conn->query("
    SELECT m.*, u.name as sender_name, u.role as sender_role, p.profile_image as sender_image
    FROM messages m 
    JOIN users u ON m.sender_id = u.id 
    LEFT JOIN profiles p ON p.user_id = u.id
    ORDER BY m.created_at DESC LIMIT 5
");

// --- 5. Top Performing Rooms (Most Viewed) ---
$top_rooms = $conn->query("SELECT * FROM rooms ORDER BY views DESC LIMIT 5");

// --- 6. Ticket Stats ---
$tickets_open = $conn->query("SELECT COUNT(*) as count FROM support_tickets WHERE status = 'Open'")->fetch_assoc()['count'];
$tickets_closed = $conn->query("SELECT COUNT(*) as count FROM support_tickets WHERE status = 'Closed'")->fetch_assoc()['count'];
$my_id = $_SESSION['user_id'];
$my_tickets = $conn->query("SELECT COUNT(*) as count FROM support_tickets WHERE assigned_to = $my_id AND status = 'Open'")->fetch_assoc()['count'];

// --- 6.1 KYC Stats ---
$kyc_pending = 0;
$kyc_approved = 0;
$kyc_rejected = 0;
$qk1 = $conn->query("SELECT COUNT(*) as c FROM kyc_requests WHERE status = 'Pending'");
if ($qk1) { $kyc_pending = (int)($qk1->fetch_assoc()['c'] ?? 0); }
$qk2 = $conn->query("SELECT COUNT(*) as c FROM kyc_requests WHERE status = 'Approved'");
if ($qk2) { $kyc_approved = (int)($qk2->fetch_assoc()['c'] ?? 0); }
$qk3 = $conn->query("SELECT COUNT(*) as c FROM kyc_requests WHERE status = 'Rejected'");
if ($qk3) { $kyc_rejected = (int)($qk3->fetch_assoc()['c'] ?? 0); }

// --- 7. Recent Activity ---
$recent_activity = $conn->query("
    SELECT v.*, u.name 
    FROM visitor_logs v 
    LEFT JOIN users u ON v.user_id = u.id 
    ORDER BY v.visit_time DESC LIMIT 5");

// --- 7. System Health Data ---
$db_status = $conn->ping() ? 'Online' : 'Offline';
$server_os = PHP_OS;
$php_version = phpversion();
$memory_usage = round(memory_get_usage() / 1024 / 1024, 2) . ' MB';

// --- 5. Prepare Chart Data (Live from visitor_logs) ---
$range = $_GET['range'] ?? 'week';
$chart_labels = [];
$chart_data = [];

if ($range == 'year') {
    // Last 12 Months
    for ($i = 11; $i >= 0; $i--) {
        $month_start = date('Y-m-01', strtotime("-$i months"));
        $month_end = date('Y-m-t', strtotime("-$i months"));
        $chart_labels[] = date('M Y', strtotime($month_start));
        
        $res = $conn->query("SELECT COUNT(*) as total FROM visitor_logs WHERE visit_time BETWEEN '$month_start 00:00:00' AND '$month_end 23:59:59'");
        $chart_data[] = $res->fetch_assoc()['total'];
    }
} elseif ($range == 'month') {
    // Last 30 Days
    for ($i = 29; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $chart_labels[] = date('d M', strtotime($date));
        $res = $conn->query("SELECT COUNT(*) as total FROM visitor_logs WHERE DATE(visit_time) = '$date'");
        $chart_data[] = $res->fetch_assoc()['total'];
    }
} else {
    // Default: Last 7 Days (Week)
    for ($i = 6; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $chart_labels[] = date('d M', strtotime($date));
        $res = $conn->query("SELECT COUNT(*) as total FROM visitor_logs WHERE DATE(visit_time) = '$date'");
        $chart_data[] = $res->fetch_assoc()['total'];
    }
}

include_once("include/header.php");
?>

<!-- Info Boxes -->
<div class="row">
    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box">
            <span class="info-box-icon text-bg-primary shadow-sm"><i class="bi bi-people-fill"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total Users</span>
                <span class="info-box-number"><?php echo $total_users; ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box">
            <span class="info-box-icon text-bg-success shadow-sm"><i class="bi bi-house-door-fill"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Total Rooms</span>
                <span class="info-box-number"><?php echo $total_rooms; ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box">
            <span class="info-box-icon text-bg-warning shadow-sm"><i class="bi bi-cart-fill"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Bookings</span>
                <span class="info-box-number"><?php echo $total_bookings; ?></span>
            </div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-md-3">
        <div class="info-box">
            <span class="info-box-icon text-bg-danger shadow-sm"><i class="bi bi-currency-rupee"></i></span>
            <div class="info-box-content">
                <span class="info-box-text">Revenue</span>
                <span class="info-box-number">Rs <?php echo number_format($total_revenue); ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Today's Activity Row -->
<div class="row">
    <div class="col-md-6">
        <div class="small-box text-bg-info">
            <div class="inner">
                <h3><?php echo $rooms_today; ?></h3>
                <p>Rooms Added Today</p>
            </div>
            <div class="small-box-icon"><i class="bi bi-building-add"></i></div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="small-box text-bg-secondary">
            <div class="inner">
                <h3><?php echo $bookings_today; ?></h3>
                <p>Bookings Made Today</p>
            </div>
            <div class="small-box-icon"><i class="bi bi-bookmark-check"></i></div>
        </div>
    </div>
</div>

<!-- Support Ticket Stats Row -->
<div class="row">
    <div class="col-md-4">
        <div class="small-box text-bg-danger">
            <div class="inner">
                <h3><?php echo $tickets_open; ?></h3>
                <p>Open Support Tickets</p>
            </div>
            <div class="small-box-icon"><i class="bi bi-exclamation-circle-fill"></i></div>
            <a href="support-tickets.php?status=Open" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">More info <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
    <div class="col-md-4">
        <div class="small-box text-bg-primary">
            <div class="inner">
                <h3><?php echo $my_tickets; ?></h3>
                <p>My Assigned Tickets</p>
            </div>
            <div class="small-box-icon"><i class="bi bi-person-check-fill"></i></div>
            <a href="support-tickets.php?assigned_to=me" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">View My Tickets <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
    <div class="col-md-4">
        <div class="small-box text-bg-success">
            <div class="inner">
                <h3><?php echo $tickets_closed; ?></h3>
                <p>Closed Support Tickets</p>
            </div>
            <div class="small-box-icon"><i class="bi bi-check-circle-fill"></i></div>
            <a href="support-tickets.php?status=Closed" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">More info <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
</div>

<!-- KYC Stats Row -->
<div class="row">
    <div class="col-md-4">
        <div class="small-box text-bg-warning">
            <div class="inner">
                <h3><?php echo $kyc_pending; ?></h3>
                <p>Pending KYC Requests</p>
            </div>
            <div class="small-box-icon"><i class="bi bi-hourglass-split"></i></div>
            <a href="kyc.php" class="small-box-footer link-dark link-underline-opacity-0 link-underline-opacity-50-hover">Review now <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
    <div class="col-md-4">
        <div class="small-box text-bg-success">
            <div class="inner">
                <h3><?php echo $kyc_approved; ?></h3>
                <p>Approved KYC</p>
            </div>
            <div class="small-box-icon"><i class="bi bi-patch-check-fill"></i></div>
            <a href="kyc.php" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">View list <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
    <div class="col-md-4">
        <div class="small-box text-bg-danger">
            <div class="inner">
                <h3><?php echo $kyc_rejected; ?></h3>
                <p>Rejected KYC</p>
            </div>
            <div class="small-box-icon"><i class="bi bi-x-octagon-fill"></i></div>
            <a href="kyc.php" class="small-box-footer link-light link-underline-opacity-0 link-underline-opacity-50-hover">View list <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
</div>

<!-- Main Row -->
<div class="row">
    <!-- Left Col -->
    <div class="col-md-8">
        
        <!-- Analytics Chart -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title">Site Analytics</h5>
                <div class="card-tools">
                    <div class="btn-group">
                        <a href="?range=week" class="btn btn-sm btn-outline-primary <?php echo $range=='week'?'active':''; ?>">Week</a>
                        <a href="?range=month" class="btn btn-sm btn-outline-primary <?php echo $range=='month'?'active':''; ?>">Month</a>
                        <a href="?range=year" class="btn btn-sm btn-outline-primary <?php echo $range=='year'?'active':''; ?>">Year</a>
                    </div>
                    <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse"><i class="bi bi-dash-lg"></i></button>
                </div>
            </div>
            <div class="card-body">
                <div id="visitors-chart"></div>
            </div>
        </div>

        <!-- Latest Bookings (Orders) -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Latest Bookings</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse"><i class="bi bi-dash-lg"></i></button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table m-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Room</th>
                                <th>Buyer</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($booking = $latest_bookings->fetch_assoc()): ?>
                            <tr>
                                <td><a href="#">#<?php echo $booking['id']; ?></a></td>
                                <td><?php echo htmlspecialchars($booking['title']); ?></td>
                                <td><?php echo htmlspecialchars($booking['buyer_name']); ?></td>
                                <td>
                                    <?php if($booking['status'] == 'Active'): ?>
                                        <span class="badge text-bg-success">Active</span>
                                    <?php elseif($booking['status'] == 'Pending'): ?>
                                        <span class="badge text-bg-warning">Pending</span>
                                    <?php else: ?>
                                        <span class="badge text-bg-danger"><?php echo $booking['status']; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d M', strtotime($booking['created_at'])); ?></td>
                                <td>
                                    <a href="../buyer/room-details.php?id=<?php echo $booking['room_id']; ?>" target="_blank" class="btn btn-sm btn-primary">View Room</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Top Performing Rooms -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Top Performing Rooms</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse"><i class="bi bi-dash-lg"></i></button>
                </div>
            </div>
            <div class="card-body p-0">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>Room</th>
                            <th>Location</th>
                            <th>Price</th>
                            <th>Views</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($room = $top_rooms->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($room['title']); ?></td>
                            <td><?php echo htmlspecialchars($room['city']); ?></td>
                            <td>Rs <?php echo number_format($room['price']); ?></td>
                            <td><span class="badge text-bg-success"><?php echo $room['views']; ?> <i class="bi bi-eye"></i></span></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Col -->
    <div class="col-md-4">
        
        <!-- System Health Widget -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">System Health</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse"><i class="bi bi-dash-lg"></i></button>
                </div>
            </div>
            <div class="card-body p-0">
                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <span class="nav-link">
                            Database Status
                            <span class="float-end badge text-bg-<?php echo $db_status == 'Online' ? 'success' : 'danger'; ?>">
                                <?php echo $db_status; ?>
                            </span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link">
                            Server OS
                            <span class="float-end text-secondary"><?php echo $server_os; ?></span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link">
                            PHP Version
                            <span class="float-end text-primary"><?php echo $php_version; ?></span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link">
                            Memory Usage
                            <span class="float-end text-warning"><?php echo $memory_usage; ?></span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a href="backup-db.php" class="nav-link text-danger">
                            <i class="bi bi-database-down"></i> Backup Database
                            <span class="float-end text-danger"><i class="bi bi-download"></i></span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Support Tickets Chart -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Support Tickets</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse"><i class="bi bi-dash-lg"></i></button>
                </div>
            </div>
            <div class="card-body">
                <div id="tickets-chart"></div>
            </div>
            <div class="card-footer p-0">
                <ul class="nav nav-pills flex-column">
                    <li class="nav-item">
                        <a href="support-tickets.php?status=Open" class="nav-link">
                            Open Tickets
                            <span class="float-end text-danger"><?php echo $tickets_open; ?></span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="support-tickets.php?status=Closed" class="nav-link">
                            Closed Tickets
                            <span class="float-end text-success"><?php echo $tickets_closed; ?></span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Latest Members -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Latest Members</h3>
                <div class="card-tools">
                    <span class="badge text-bg-danger">New</span>
                    <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse"><i class="bi bi-dash-lg"></i></button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="row text-center m-1">
                    <?php while($user = $latest_users->fetch_assoc()): ?>
                    <?php $member_avatar = !empty($user['profile_image']) ? ('../' . $user['profile_image']) : '../assests/img/default-avatar.png'; ?>
                    <div class="col-3 p-2">
                        <img class="img-fluid rounded-circle" src="<?php echo htmlspecialchars($member_avatar); ?>" alt="User Image" style="width: 50px; height: 50px; object-fit: cover;">
                        <a class="btn fw-bold fs-7 text-secondary text-truncate w-100 p-0" href="#">
                            <?php echo htmlspecialchars($user['name']); ?>
                        </a>
                        <div class="fs-8"><?php echo $user['role']; ?></div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
            <div class="card-footer text-center">
                <a href="users.php" class="link-primary">View All Users</a>
            </div>
        </div>

        <!-- Recent Activity Widget -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title">Recent Activity</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse"><i class="bi bi-dash-lg"></i></button>
                </div>
            </div>
            <div class="card-body p-0">
                <ul class="products-list product-list-in-card pl-2 pr-2">
                    <?php while($log = $recent_activity->fetch_assoc()): ?>
                    <li class="item">
                        <div class="product-info" style="margin-left: 10px;">
                            <a href="javascript:void(0)" class="product-title">
                                <?php echo htmlspecialchars($log['name'] ?? 'Guest'); ?>
                                <span class="badge float-end text-bg-light"><?php echo date('H:i', strtotime($log['visit_time'])); ?></span>
                            </a>
                            <span class="product-description">
                                Visited: <?php echo htmlspecialchars($log['page_url']); ?>
                            </span>
                        </div>
                    </li>
                    <?php endwhile; ?>
                </ul>
            </div>
            <div class="card-footer text-center">
                <a href="activity-logs.php" class="uppercase">View All Activity</a>
            </div>
        </div>

        <!-- Direct Chat (Latest Messages) -->
        <div class="card direct-chat direct-chat-primary mb-4">
            <div class="card-header">
                <h3 class="card-title">Recent Messages</h3>
                <div class="card-tools">
                    <button type="button" class="btn btn-tool" data-lte-toggle="card-collapse"><i class="bi bi-dash-lg"></i></button>
                </div>
            </div>
            <div class="card-body">
                <div class="direct-chat-messages">
                    <?php while($msg = $latest_messages->fetch_assoc()): ?>
                    <?php $msg_avatar = !empty($msg['sender_image']) ? ('../' . $msg['sender_image']) : '../assests/img/default-avatar.png'; ?>
                    <div class="direct-chat-msg">
                        <div class="direct-chat-infos clearfix">
                            <span class="direct-chat-name float-start"><?php echo htmlspecialchars($msg['sender_name']); ?></span>
                            <span class="direct-chat-timestamp float-end"><?php echo date('d M h:i A', strtotime($msg['created_at'])); ?></span>
                        </div>
                        <img class="direct-chat-img" src="<?php echo htmlspecialchars($msg_avatar); ?>" alt="User">
                        <div class="direct-chat-text">
                            <?php echo htmlspecialchars(substr($msg['message'], 0, 50)) . '...'; ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Pass PHP Data to JS -->
<script>
    const chartLabels = <?php echo json_encode($chart_labels); ?>;
    const chartData = <?php echo json_encode($chart_data); ?>;
    const ticketLabels = ['Open', 'Closed'];
    const ticketData = [<?php echo $tickets_open; ?>, <?php echo $tickets_closed; ?>];
</script>

<?php include_once("include/footer.php"); ?>
