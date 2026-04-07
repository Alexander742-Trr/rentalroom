<?php
$rootDir = dirname(__DIR__);
$storageDir = $rootDir . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs';
if (!is_dir($storageDir)) {
    @mkdir($storageDir, 0755, true);
}
$logFile = $storageDir . DIRECTORY_SEPARATOR . 'app.log';

if (!function_exists('appLog')) {
    function appLog(string $level, string $message): void {
        global $logFile;
        $ts = date('Y-m-d H:i:s');
        @file_put_contents($logFile, "[$ts] [$level] $message" . PHP_EOL, FILE_APPEND);
    }
}

set_error_handler(function ($severity, $message, $file, $line) {
    appLog('ERROR', "$message in $file:$line");
    return false;
});

set_exception_handler(function ($exception) {
    appLog('EXCEPTION', $exception->getMessage() . ' in ' . $exception->getFile() . ':' . $exception->getLine());
    http_response_code(500);
    echo '<h1>Something went wrong</h1><p>Please try again later.</p>';
    exit();
});

register_shutdown_function(function () {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        appLog('FATAL', $error['message'] . ' in ' . $error['file'] . ':' . $error['line']);
    }
});

// Lightweight .env loader
$envPath = $rootDir . DIRECTORY_SEPARATOR . '.env';
if (is_file($envPath)) {
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0 || strpos($line, '=') === false) {
            continue;
        }
        [$key, $val] = explode('=', $line, 2);
        $key = trim($key);
        $val = trim($val, " \t\n\r\0\x0B\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$val");
            $_ENV[$key] = $val;
        }
    }
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'roomrental');

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error && DB_NAME !== 'rentalroom') {
    $conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, 'rentalroom');
}

if ($conn->connect_error) {
    appLog('DB', 'Connection failed: ' . $conn->connect_error);
    http_response_code(503);
    echo '<h1>Database unavailable</h1><p>Please try again in a moment.</p>';
    exit();
}

$conn->set_charset('utf8mb4');

// --- Force Logout Check ---
if (isset($_SESSION['user_id']) && isset($_SESSION['auth_version'])) {
    $check_uid = (int)$_SESSION['user_id'];
    $check_ver = (int)$_SESSION['auth_version'];
    $stmt_ver = $conn->prepare('SELECT auth_version FROM users WHERE id = ?');
    if ($stmt_ver) {
        $stmt_ver->bind_param('i', $check_uid);
        $stmt_ver->execute();
        $ver_res = $stmt_ver->get_result();
        if ($ver_res && ($row = $ver_res->fetch_assoc())) {
            if ((int)$row['auth_version'] !== $check_ver) {
                session_unset();
                session_destroy();
                header('Location: ' . (defined('BASE_URL') ? BASE_URL : '/rentalroom') . '/auth/login.php?msg=session_expired');
                exit();
            }
        }
        $stmt_ver->close();
    }
}

if (isset($_SESSION['user_id'])) {
    $now = time();
    $lastPing = (int)($_SESSION['last_seen_ping'] ?? 0);
    if (($now - $lastPing) >= 60) {
        $uid = (int)$_SESSION['user_id'];
        $stmt_seen = $conn->prepare('UPDATE users SET last_seen_at = NOW() WHERE id = ?');
        if ($stmt_seen) {
            $stmt_seen->bind_param('i', $uid);
            $stmt_seen->execute();
            $stmt_seen->close();
        }
        $_SESSION['last_seen_ping'] = $now;
    }
}

function hasPermission($permission) {
    global $conn;
    if (!isset($_SESSION['user_role'])) return false;

    if (!isset($_SESSION['permissions'])) {
        $role = $_SESSION['user_role'];
        $stmt = $conn->prepare('SELECT permissions FROM roles WHERE role_name = ?');
        if ($stmt) {
            $stmt->bind_param('s', $role);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row = $res->fetch_assoc()) {
                $_SESSION['permissions'] = json_decode($row['permissions'], true) ?? [];
            } else {
                $_SESSION['permissions'] = [];
            }
            $stmt->close();
        } else {
            $_SESSION['permissions'] = [];
        }
    }

    $perms = $_SESSION['permissions'] ?? [];
    if (in_array('all', $perms, true)) return true;
    return in_array($permission, $perms, true);
}

function requirePermission($permission) {
    if (!hasPermission($permission)) {
        die('<div style="padding:50px;text-align:center;font-family:sans-serif;"><h1>Access Denied</h1><p>You do not have permission to access this page.</p><a href="index.php">Back to Dashboard</a></div>');
    }
}

function logAdminAction($action, $details = '') {
    global $conn;
    if (isset($_SESSION['user_id']) && ($_SESSION['user_role'] ?? '') === 'Admin') {
        $admin_id = (int)$_SESSION['user_id'];
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $stmt = $conn->prepare('INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES (?, ?, ?, ?)');
        if ($stmt) {
            $stmt->bind_param('isss', $admin_id, $action, $details, $ip);
            $stmt->execute();
            $stmt->close();
        }
    }
}

function sendNotification($user_id, $message, $link = null) {
    global $conn;
    $uid = (int)$user_id;
    $stmt = $conn->prepare('INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)');
    if ($stmt) {
        $stmt->bind_param('iss', $uid, $message, $link);
        $stmt->execute();
        $stmt->close();
    }
}

function getRtcIceServers(): array {
    $servers = [];

    $stunUrls = getenv('RTC_STUN_URLS') ?: '';
    if ($stunUrls !== '') {
        $urls = array_values(array_filter(array_map('trim', explode(',', $stunUrls))));
        if (!empty($urls)) {
            $servers[] = ['urls' => $urls];
        }
    }

    $turnUrls = getenv('RTC_TURN_URLS') ?: '';
    $turnUser = getenv('RTC_TURN_USERNAME') ?: '';
    $turnPass = getenv('RTC_TURN_PASSWORD') ?: '';
    if ($turnUrls !== '' && $turnUser !== '' && $turnPass !== '') {
        $urls = array_values(array_filter(array_map('trim', explode(',', $turnUrls))));
        if (!empty($urls)) {
            $servers[] = [
                'urls' => $urls,
                'username' => $turnUser,
                'credential' => $turnPass
            ];
        }
    }

    // Fallback public STUN if no ICE servers configured.
    if (empty($servers)) {
        $servers[] = ['urls' => ['stun:stun.l.google.com:19302']];
    }

    return $servers;
}
?>
