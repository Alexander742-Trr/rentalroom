<?php
require_once __DIR__ . '/config.php';

function columnExists(mysqli $conn, string $table, string $column): bool {
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    $stmt->bind_param("ss", $table, $column);
    $stmt->execute();
    $count = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();
    return $count > 0;
}

function indexExists(mysqli $conn, string $table, string $index): bool {
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?");
    $stmt->bind_param("ss", $table, $index);
    $stmt->execute();
    $count = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();
    return $count > 0;
}

function tableExists(mysqli $conn, string $table): bool {
    $stmt = $conn->prepare("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    $stmt->bind_param("s", $table);
    $stmt->execute();
    $count = (int)($stmt->get_result()->fetch_assoc()['c'] ?? 0);
    $stmt->close();
    return $count > 0;
}

function runSql(mysqli $conn, string $sql): void {
    if (!$conn->query($sql)) {
        echo "FAILED: $sql\nError: " . $conn->error . "\n";
        return;
    }
    echo "OK: $sql\n";
}

if (!columnExists($conn, 'rooms', 'latitude')) {
    runSql($conn, "ALTER TABLE rooms ADD COLUMN latitude DECIMAL(10,7) NULL AFTER views");
}
if (!columnExists($conn, 'rooms', 'longitude')) {
    runSql($conn, "ALTER TABLE rooms ADD COLUMN longitude DECIMAL(10,7) NULL AFTER latitude");
}
if (!columnExists($conn, 'rooms', 'current_tenant_id')) {
    runSql($conn, "ALTER TABLE rooms ADD COLUMN current_tenant_id INT NULL AFTER longitude");
}
if (!columnExists($conn, 'rooms', 'occupied_since')) {
    runSql($conn, "ALTER TABLE rooms ADD COLUMN occupied_since DATE NULL AFTER current_tenant_id");
}
if (!columnExists($conn, 'rooms', 'billing_cycle')) {
    runSql($conn, "ALTER TABLE rooms ADD COLUMN billing_cycle ENUM('monthly','daily','both') NOT NULL DEFAULT 'monthly' AFTER price");
}
if (!columnExists($conn, 'rooms', 'price_monthly')) {
    runSql($conn, "ALTER TABLE rooms ADD COLUMN price_monthly DECIMAL(10,2) NULL AFTER billing_cycle");
}
if (!columnExists($conn, 'rooms', 'price_daily')) {
    runSql($conn, "ALTER TABLE rooms ADD COLUMN price_daily DECIMAL(10,2) NULL AFTER price_monthly");
}
runSql($conn, "UPDATE rooms SET price_monthly = price WHERE price_monthly IS NULL");

if (!indexExists($conn, 'rooms', 'idx_rooms_status_city_created')) {
    runSql($conn, "CREATE INDEX idx_rooms_status_city_created ON rooms (status, city, created_at)");
}
if (!indexExists($conn, 'rooms', 'idx_rooms_geo')) {
    runSql($conn, "CREATE INDEX idx_rooms_geo ON rooms (latitude, longitude)");
}
if (!indexExists($conn, 'rooms', 'idx_rooms_tenant')) {
    runSql($conn, "CREATE INDEX idx_rooms_tenant ON rooms (current_tenant_id)");
}
if (!indexExists($conn, 'bookings', 'idx_bookings_user_owner_status')) {
    runSql($conn, "CREATE INDEX idx_bookings_user_owner_status ON bookings (user_id, owner_id, status)");
}
if (!indexExists($conn, 'messages', 'idx_messages_sender_receiver_created')) {
    runSql($conn, "CREATE INDEX idx_messages_sender_receiver_created ON messages (sender_id, receiver_id, created_at)");
}

echo "Index migration completed.\n";
if (!columnExists($conn, 'messages', 'is_read')) {
    runSql($conn, "ALTER TABLE messages ADD COLUMN is_read TINYINT(1) NOT NULL DEFAULT 0 AFTER message");
}
if (!columnExists($conn, 'users', 'last_seen_at')) {
    runSql($conn, "ALTER TABLE users ADD COLUMN last_seen_at DATETIME NULL AFTER last_login");
}

runSql($conn, "ALTER TABLE users MODIFY role ENUM('Admin','Room Owner','Buyer','Manager','HR','Operations','Finance','Sales','Support','Marketing') NOT NULL DEFAULT 'Buyer'");

runSql($conn, "INSERT IGNORE INTO roles (role_name, permissions) VALUES
('Manager', JSON_ARRAY('manage_bookings','view_logs','view_reports')),
('HR', JSON_ARRAY('manage_users')),
('Operations', JSON_ARRAY('manage_rooms','manage_bookings','manage_tickets')),
('Finance', JSON_ARRAY('manage_bookings','view_reports')),
('Sales', JSON_ARRAY('manage_rooms','view_reports')),
('Support', JSON_ARRAY('manage_tickets','view_logs')),
('Marketing', JSON_ARRAY('manage_content','view_reports'))");

runSql($conn, "UPDATE roles SET permissions = JSON_ARRAY('manage_bookings','view_logs','view_reports') WHERE role_name = 'Manager'");
runSql($conn, "UPDATE roles SET permissions = JSON_ARRAY('manage_users') WHERE role_name = 'HR'");
runSql($conn, "UPDATE roles SET permissions = JSON_ARRAY('manage_rooms','manage_bookings','manage_tickets') WHERE role_name = 'Operations'");
runSql($conn, "UPDATE roles SET permissions = JSON_ARRAY('manage_bookings','view_reports') WHERE role_name = 'Finance'");
runSql($conn, "UPDATE roles SET permissions = JSON_ARRAY('manage_rooms','view_reports') WHERE role_name = 'Sales'");
runSql($conn, "UPDATE roles SET permissions = JSON_ARRAY('manage_tickets','view_logs') WHERE role_name = 'Support'");
runSql($conn, "UPDATE roles SET permissions = JSON_ARRAY('manage_content','view_reports') WHERE role_name = 'Marketing'");

if (!tableExists($conn, 'blog_posts')) {
    runSql($conn, "CREATE TABLE blog_posts (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      title VARCHAR(200) NOT NULL,
      slug VARCHAR(220) NOT NULL UNIQUE,
      excerpt TEXT NULL,
      content LONGTEXT NOT NULL,
      status ENUM('Draft','Published') NOT NULL DEFAULT 'Draft',
      author_id INT NOT NULL,
      published_at DATETIME NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      INDEX idx_blog_status_published (status, published_at),
      INDEX idx_blog_author (author_id)
    ) ENGINE=InnoDB");
}

if (!tableExists($conn, 'call_signals')) {
    runSql($conn, "CREATE TABLE call_signals (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      sender_id INT NOT NULL,
      receiver_id INT NOT NULL,
      signal_type ENUM('offer','answer','candidate','hangup') NOT NULL,
      payload LONGTEXT NOT NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      INDEX idx_call_receiver_id (receiver_id, id),
      INDEX idx_call_sender_receiver (sender_id, receiver_id, id)
    ) ENGINE=InnoDB");
} else {
    runSql($conn, "ALTER TABLE call_signals MODIFY signal_type ENUM('offer','answer','candidate','ring','accept','reject','hangup') NOT NULL");
}

if (!tableExists($conn, 'call_logs')) {
    runSql($conn, "CREATE TABLE call_logs (
      id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      caller_id INT NOT NULL,
      receiver_id INT NOT NULL,
      call_type ENUM('audio','video') NOT NULL DEFAULT 'audio',
      status ENUM('ringing','ongoing','completed','missed','rejected') NOT NULL DEFAULT 'ringing',
      ring_started_at DATETIME NULL,
      started_at DATETIME NULL,
      ended_at DATETIME NULL,
      duration_sec INT NOT NULL DEFAULT 0,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      INDEX idx_call_logs_pair (caller_id, receiver_id, created_at),
      INDEX idx_call_logs_status (status, created_at)
    ) ENGINE=InnoDB");
}

if (!tableExists($conn, 'site_analytics')) {
    runSql($conn, "CREATE TABLE site_analytics (
      id INT AUTO_INCREMENT PRIMARY KEY,
      visit_date DATE NOT NULL UNIQUE,
      views INT DEFAULT 0
    ) ENGINE=InnoDB");
}

if (!tableExists($conn, 'kyc_requests')) {
    runSql($conn, "CREATE TABLE kyc_requests (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      user_id INT UNSIGNED NOT NULL UNIQUE,
      user_role ENUM('Buyer','Room Owner') NOT NULL,
      kyc_level ENUM('Basic','Advanced') NOT NULL DEFAULT 'Basic',
      document_type VARCHAR(60) NOT NULL,
      document_number VARCHAR(40) NOT NULL,
      front_document VARCHAR(255) NOT NULL,
      back_document VARCHAR(255) NULL,
      selfie_document VARCHAR(255) NULL,
      business_document VARCHAR(255) NULL,
      property_document VARCHAR(255) NULL,
      status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
      review_note VARCHAR(255) NULL,
      reviewed_by INT UNSIGNED NULL,
      reviewed_at DATETIME NULL,
      created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      INDEX idx_kyc_status_created (status, created_at),
      INDEX idx_kyc_role_status (user_role, status)
    ) ENGINE=InnoDB");
}
