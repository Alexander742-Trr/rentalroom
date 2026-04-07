<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Helper function to highlight active sidebar link
function isActive($page) {
    return basename($_SERVER['PHP_SELF']) == $page ? 'active' : '';
}

// Fetch Notification Counts (if DB connection exists)
$notif_bookings = 0;
$notif_tickets = 0;
$maintenance_mode = 0;
if (isset($conn)) {
    $notif_bookings = $conn->query("SELECT COUNT(*) as count FROM bookings WHERE status = 'Pending'")->fetch_assoc()['count'];
    $notif_tickets = $conn->query("SELECT COUNT(*) as count FROM support_tickets WHERE status = 'Open'")->fetch_assoc()['count'];
    
    // Check Maintenance Mode
    $m_res = $conn->query("SELECT maintenance_mode FROM settings WHERE id = 1");
    if ($m_res && $m_res->num_rows > 0) {
        $maintenance_mode = $m_res->fetch_assoc()['maintenance_mode'];
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Roomify | Admin Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    
    <!-- Fonts -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fontsource/source-sans-3@5.0.12/index.css" />
    
    <!-- Third Party Plugin(OverlayScrollbars) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/overlayscrollbars@2.11.0/styles/overlayscrollbars.min.css" />
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" />
    
    <!-- AdminLTE CSS (Ensure this file exists in admin/css/) -->
    <link rel="stylesheet" href="css/adminlte.css" />

    <!-- ApexCharts -->
    <link
      rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/apexcharts@3.37.1/dist/apexcharts.css"
      integrity="sha256-4MX+61mt9NVvvuPjUWdUdyfZfxSB1/Rf9WtqRHgG5S0="
      crossorigin="anonymous"
    />
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">
        <!-- Navbar -->
        <nav class="app-header navbar navbar-expand bg-body">
            <div class="container-fluid">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button"><i class="bi bi-list"></i></a>
                    </li>
                    <li class="nav-item d-none d-md-block"><a href="../index.php" class="nav-link">Visit Website</a></li>
                </ul>
                <ul class="navbar-nav ms-auto">
                    <!-- Maintenance Mode Indicator -->
                    <?php if ($maintenance_mode): ?>
                    <li class="nav-item">
                        <a href="settings.php" class="nav-link text-danger fw-bold" title="Maintenance Mode is Active">
                            <i class="bi bi-cone-striped"></i> Maintenance Mode
                        </a>
                    </li>
                    <?php endif; ?>
                    <!-- Notifications Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link" data-bs-toggle="dropdown" href="#">
                            <i class="bi bi-bell-fill"></i>
                            <?php if(($notif_bookings + $notif_tickets) > 0): ?>
                                <span class="navbar-badge badge text-bg-warning"><?php echo $notif_bookings + $notif_tickets; ?></span>
                            <?php endif; ?>
                        </a>
                        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                            <span class="dropdown-item dropdown-header"><?php echo $notif_bookings + $notif_tickets; ?> Notifications</span>
                            <div class="dropdown-divider"></div>
                            <a href="index.php" class="dropdown-item">
                                <i class="bi bi-calendar-check me-2"></i> <?php echo $notif_bookings; ?> Pending Bookings
                            </a>
                            <div class="dropdown-divider"></div>
                            <a href="support-tickets.php?status=Open" class="dropdown-item">
                                <i class="bi bi-envelope me-2"></i> <?php echo $notif_tickets; ?> Open Tickets
                            </a>
                        </div>
                    </li>
                    <li class="nav-item">
                        <a href="../auth/logout.php" class="nav-link text-danger">Logout</a>
                    </li>
                </ul>
            </div>
        </nav>
        
        <!-- Sidebar -->
        <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
            <div class="sidebar-brand">
                <a href="index.php" class="brand-link">
                    <span class="brand-text fw-light">Roomify Admin</span>
                </a>
            </div>
            <div class="sidebar-wrapper">
                <nav class="mt-2">
                    <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="navigation">
                        <li class="nav-item">
                            <a href="index.php" class="nav-link <?php echo isActive('index.php'); ?>">
                                <i class="nav-icon bi bi-speedometer"></i>
                                <p>Dashboard</p>
                            </a>
                        </li>
                        <?php if(hasPermission('manage_users')): ?>
                        <li class="nav-item">
                            <a href="users.php" class="nav-link <?php echo isActive('users.php'); ?>">
                                <i class="nav-icon bi bi-people"></i>
                                <p>Manage Users</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="management-accounts.php" class="nav-link <?php echo isActive('management-accounts.php'); ?>">
                                <i class="nav-icon bi bi-person-workspace"></i>
                                <p>Management Accounts</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(hasPermission('manage_users')): ?>
                        <li class="nav-item">
                            <a href="banned-users.php" class="nav-link <?php echo isActive('banned-users.php'); ?>">
                                <i class="nav-icon bi bi-slash-circle"></i>
                                <p>Banned Users</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(hasPermission('manage_users')): ?>
                        <li class="nav-item">
                            <a href="verify-owners.php" class="nav-link <?php echo isActive('verify-owners.php'); ?>">
                                <i class="nav-icon bi bi-patch-check"></i>
                                <p>Verify Owners</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="kyc.php" class="nav-link <?php echo isActive('kyc.php'); ?>">
                                <i class="nav-icon bi bi-card-checklist"></i>
                                <p>KYC Requests</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="mass-email.php" class="nav-link <?php echo isActive('mass-email.php'); ?>">
                                <i class="nav-icon bi bi-envelope-paper"></i>
                                <p>Mass Email</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="newsletter.php" class="nav-link <?php echo isActive('newsletter.php'); ?>">
                                <i class="nav-icon bi bi-newspaper"></i>
                                <p>Newsletter</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(hasPermission('manage_roles')): ?>
                        <li class="nav-item">
                            <a href="user-roles.php" class="nav-link <?php echo isActive('user-roles.php'); ?>">
                                <i class="nav-icon bi bi-shield-lock"></i>
                                <p>User Roles</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(hasPermission('view_logs')): ?>
                        <li class="nav-item">
                            <a href="activity-logs.php" class="nav-link <?php echo isActive('activity-logs.php'); ?>">
                                <i class="nav-icon bi bi-clock-history"></i>
                                <p>Activity Logs</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="audit-logs.php" class="nav-link <?php echo isActive('audit-logs.php'); ?>">
                                <i class="nav-icon bi bi-journal-text"></i>
                                <p>Audit Trail</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(hasPermission('manage_rooms')): ?>
                        <li class="nav-item">
                            <a href="rooms.php" class="nav-link <?php echo isActive('rooms.php'); ?>">
                                <i class="nav-icon bi bi-house"></i>
                                <p>Manage Rooms</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(hasPermission('manage_bookings')): ?>
                        <li class="nav-item">
                            <a href="bookings.php" class="nav-link <?php echo isActive('bookings.php'); ?>">
                                <i class="nav-icon bi bi-calendar-check"></i>
                                <p>Manage Bookings</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(hasPermission('manage_settings')): ?>
                        <li class="nav-item">
                            <a href="settings.php" class="nav-link <?php echo isActive('settings.php'); ?>">
                                <i class="nav-icon bi bi-gear"></i>
                                <p>System Settings</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="theme-settings.php" class="nav-link <?php echo isActive('theme-settings.php'); ?>">
                                <i class="nav-icon bi bi-palette"></i>
                                <p>Theme Settings</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="file-manager.php" class="nav-link <?php echo isActive('file-manager.php'); ?>">
                                <i class="nav-icon bi bi-folder"></i>
                                <p>File Manager</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="system-info.php" class="nav-link <?php echo isActive('system-info.php'); ?>">
                                <i class="nav-icon bi bi-info-circle"></i>
                                <p>System Info</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="db-manager.php" class="nav-link <?php echo isActive('db-manager.php'); ?>">
                                <i class="nav-icon bi bi-database-gear"></i>
                                <p>DB Manager</p>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="blogs.php" class="nav-link <?php echo isActive('blogs.php'); ?>">
                                <i class="nav-icon bi bi-journal-richtext"></i>
                                <p>Blog Manager</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a href="profile.php" class="nav-link <?php echo isActive('profile.php'); ?>">
                                <i class="nav-icon bi bi-person-circle"></i>
                                <p>Profile Settings</p>
                            </a>
                        </li>
                        <?php if(hasPermission('view_reports')): ?>
                        <li class="nav-item">
                            <a href="reports.php" class="nav-link <?php echo isActive('reports.php'); ?>">
                                <i class="nav-icon bi bi-file-earmark-bar-graph"></i>
                                <p>Reports</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(hasPermission('manage_tickets')): ?>
                        <li class="nav-item">
                            <a href="support-tickets.php" class="nav-link <?php echo isActive('support-tickets.php'); ?>">
                                <i class="nav-icon bi bi-chat-square-text"></i>
                                <p>Support Tickets</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(hasPermission('manage_tickets')): ?>
                        <li class="nav-item">
                            <a href="manage-reports.php" class="nav-link <?php echo isActive('manage-reports.php'); ?>">
                                <i class="nav-icon bi bi-flag-fill"></i>
                                <p>User Reports</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(hasPermission('manage_content')): ?>
                        <li class="nav-item">
                            <a href="reviews.php" class="nav-link <?php echo isActive('reviews.php'); ?>">
                                <i class="nav-icon bi bi-star-half"></i>
                                <p>Manage Reviews</p>
                            </a>
                        </li>
                        <?php endif; ?>
                        <?php if(hasPermission('manage_content')): ?>
                        <li class="nav-item">
                            <a href="knowledge-base.php" class="nav-link <?php echo isActive('knowledge-base.php'); ?>">
                                <i class="nav-icon bi bi-question-circle"></i>
                                <p>Knowledge Base</p>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        </aside>

        <!-- Main Content Wrapper -->
        <main class="app-main">
            <div class="app-content-header">
                <div class="container-fluid">
                    <?php
                        // Define Page Titles
                        $page_titles = [
                            'index.php' => 'Dashboard',
                            'users.php' => 'Manage Users',
                            'management-accounts.php' => 'Management Accounts',
                            'rooms.php' => 'Manage Rooms',
                            'bookings.php' => 'Manage Bookings',
                            'settings.php' => 'System Settings',
                            'theme-settings.php' => 'Theme Settings',
                            'file-manager.php' => 'File Manager',
                            'system-info.php' => 'System Info',
                            'profile.php' => 'Profile Settings',
                            'reports.php' => 'Reports',
                            'support-tickets.php' => 'Support Tickets',
                            'manage-reports.php' => 'User Reports',
                            'reviews.php' => 'Manage Reviews',
                            'knowledge-base.php' => 'Knowledge Base',
                            'banned-users.php' => 'Banned Users',
                            'verify-owners.php' => 'Verify Owners',
                            'mass-email.php' => 'Mass Email',
                            'newsletter.php' => 'Newsletter',
                            'user-roles.php' => 'User Roles',
                            'activity-logs.php' => 'Activity Logs',
                            'audit-logs.php' => 'Audit Trail',
                            'edit-user.php' => 'Edit User',
                            'db-manager.php' => 'Database Manager'
                        ];
                        $current_page = basename($_SERVER['PHP_SELF']);
                        $page_title = $page_titles[$current_page] ?? 'Admin Panel';
                    ?>
                    <div class="row">
                        <div class="col-sm-6">
                            <h3 class="mb-0"><?php echo $page_title; ?></h3>
                        </div>
                        <div class="col-sm-6">
                            <ol class="breadcrumb float-sm-end">
                                <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                                <li class="breadcrumb-item active" aria-current="page"><?php echo $page_title; ?></li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>
            <div class="app-content">
                <div class="container-fluid">
