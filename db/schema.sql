-- Roomify Rental Project Schema + Seed Data
-- Import with: phpMyAdmin or mysql -u root -p < db/schema.sql

CREATE DATABASE IF NOT EXISTS roomrental
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE roomrental;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS user_reports;
DROP TABLE IF EXISTS visitor_logs;
DROP TABLE IF EXISTS support_tickets;
DROP TABLE IF EXISTS newsletter_subscribers;
DROP TABLE IF EXISTS blog_posts;
DROP TABLE IF EXISTS faqs;
DROP TABLE IF EXISTS site_analytics;
DROP TABLE IF EXISTS admin_logs;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS kyc_requests;
DROP TABLE IF EXISTS call_signals;
DROP TABLE IF EXISTS call_logs;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS wishlist;
DROP TABLE IF EXISTS saved_rooms;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS rooms;
DROP TABLE IF EXISTS profiles;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS user_tokens;
DROP TABLE IF EXISTS roles;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('Admin','Room Owner','Buyer','Manager','HR','Operations','Finance','Sales','Support','Marketing') NOT NULL DEFAULT 'Buyer',
  status ENUM('Active','Banned') NOT NULL DEFAULT 'Active',
  is_verified TINYINT(1) NOT NULL DEFAULT 0,
  auth_version INT NOT NULL DEFAULT 1,
  last_login DATETIME NULL,
  last_seen_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE roles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_name VARCHAR(80) NOT NULL UNIQUE,
  permissions JSON NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE profiles (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  phone_number VARCHAR(25) NULL,
  address VARCHAR(255) NULL,
  city VARCHAR(100) NULL,
  state VARCHAR(100) NULL,
  pincode VARCHAR(20) NULL,
  about_me TEXT NULL,
  profile_image VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_profiles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE rooms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  billing_cycle ENUM('monthly','daily','both') NOT NULL DEFAULT 'monthly',
  price_monthly DECIMAL(10,2) NULL,
  price_daily DECIMAL(10,2) NULL,
  city VARCHAR(120) NOT NULL,
  area VARCHAR(120) NOT NULL,
  description TEXT NULL,
  images TEXT NULL,
  rent_type ENUM('Prepaid','Postpaid') NOT NULL DEFAULT 'Prepaid',
  status ENUM('Active','Inactive') NOT NULL DEFAULT 'Active',
  views INT NOT NULL DEFAULT 0,
  latitude DECIMAL(10,7) NULL,
  longitude DECIMAL(10,7) NULL,
  current_tenant_id INT NULL,
  occupied_since DATE NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_rooms_owner (user_id),
  INDEX idx_rooms_city (city),
  INDEX idx_rooms_status (status),
  INDEX idx_rooms_status_city_created (status, city, created_at),
  INDEX idx_rooms_geo (latitude, longitude),
  INDEX idx_rooms_tenant (current_tenant_id),
  CONSTRAINT fk_rooms_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE kyc_requests (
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
  INDEX idx_kyc_role_status (user_role, status),
  CONSTRAINT fk_kyc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE bookings (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  owner_id INT UNSIGNED NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NULL,
  status ENUM('Pending','Active','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  payment_status ENUM('Unpaid','Paid') NOT NULL DEFAULT 'Unpaid',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_bookings_user (user_id),
  INDEX idx_bookings_owner (owner_id),
  INDEX idx_bookings_room (room_id),
  INDEX idx_bookings_user_owner_status (user_id, owner_id, status),
  CONSTRAINT fk_bookings_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
  CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_bookings_owner FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE saved_rooms (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  room_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_saved_rooms (user_id, room_id),
  CONSTRAINT fk_saved_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_saved_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE wishlist (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  room_id INT UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_wishlist (user_id, room_id),
  CONSTRAINT fk_wishlist_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_wishlist_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  room_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_reviews_room (room_id),
  INDEX idx_reviews_user (user_id),
  CONSTRAINT fk_reviews_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sender_id INT UNSIGNED NOT NULL,
  receiver_id INT UNSIGNED NOT NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_messages_sender (sender_id),
  INDEX idx_messages_receiver (receiver_id),
  INDEX idx_messages_sender_receiver_created (sender_id, receiver_id, created_at),
  CONSTRAINT fk_messages_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_messages_receiver FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE call_signals (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sender_id INT NOT NULL,
  receiver_id INT NOT NULL,
  signal_type ENUM('offer','answer','candidate','ring','accept','reject','hangup') NOT NULL,
  payload LONGTEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_call_receiver_id (receiver_id, id),
  INDEX idx_call_sender_receiver (sender_id, receiver_id, id)
) ENGINE=InnoDB;

CREATE TABLE call_logs (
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
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  message VARCHAR(255) NOT NULL,
  link VARCHAR(255) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notif_user (user_id),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE admin_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT UNSIGNED NOT NULL,
  action VARCHAR(120) NOT NULL,
  details TEXT NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_admin_logs_admin (admin_id),
  CONSTRAINT fk_admin_logs_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE support_tickets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  subject VARCHAR(190) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('Open','Closed') NOT NULL DEFAULT 'Open',
  priority ENUM('High','Medium','Low') NOT NULL DEFAULT 'Medium',
  assigned_to INT UNSIGNED NULL,
  due_date DATE NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_tickets_user (user_id),
  INDEX idx_tickets_assigned (assigned_to),
  CONSTRAINT fk_tickets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_tickets_assigned FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE visitor_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  page_url VARCHAR(255) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  user_agent VARCHAR(255) NULL,
  visit_time DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_visitor_user (user_id),
  INDEX idx_visitor_time (visit_time),
  CONSTRAINT fk_visitor_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE site_analytics (
  id INT AUTO_INCREMENT PRIMARY KEY,
  visit_date DATE NOT NULL UNIQUE,
  views INT DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE user_reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reporter_id INT UNSIGNED NOT NULL,
  room_id INT UNSIGNED NULL,
  reason TEXT NOT NULL,
  status ENUM('Pending','Reviewed') NOT NULL DEFAULT 'Pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_reports_reporter (reporter_id),
  INDEX idx_reports_room (room_id),
  CONSTRAINT fk_reports_reporter FOREIGN KEY (reporter_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_reports_room FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE faqs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  question VARCHAR(255) NOT NULL,
  answer TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE newsletter_subscribers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  status ENUM('Active','Unsubscribed') NOT NULL DEFAULT 'Active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE blog_posts (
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
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  token VARCHAR(120) NOT NULL UNIQUE,
  expiry DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE user_tokens (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  selector VARCHAR(64) NOT NULL UNIQUE,
  hashed_validator VARCHAR(255) NOT NULL,
  expiry DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tokens_user (user_id),
  CONSTRAINT fk_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE settings (
  id INT UNSIGNED PRIMARY KEY,
  site_name VARCHAR(120) NOT NULL DEFAULT 'Roomify',
  site_logo VARCHAR(255) NULL,
  maintenance_mode TINYINT(1) NOT NULL DEFAULT 0,
  primary_color VARCHAR(20) NOT NULL DEFAULT '#2563eb',
  secondary_color VARCHAR(20) NOT NULL DEFAULT '#111827',
  contact_email VARCHAR(190) NOT NULL DEFAULT 'support@roomify.local',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO settings (id, site_name, site_logo, maintenance_mode, primary_color, secondary_color, contact_email)
VALUES (1, 'Roomify', NULL, 0, '#2563eb', '#111827', 'support@roomify.local');

INSERT INTO roles (role_name, permissions) VALUES
('Admin', JSON_ARRAY('all')),
('Room Owner', JSON_ARRAY('manage_rooms','manage_bookings')),
('Buyer', JSON_ARRAY('browse_rooms')),
('Manager', JSON_ARRAY('manage_bookings','view_logs','view_reports')),
('HR', JSON_ARRAY('manage_users')),
('Operations', JSON_ARRAY('manage_rooms','manage_bookings','manage_tickets')),
('Finance', JSON_ARRAY('manage_bookings','view_reports')),
('Sales', JSON_ARRAY('manage_rooms','view_reports')),
('Support', JSON_ARRAY('manage_tickets','view_logs')),
('Marketing', JSON_ARRAY('manage_content','view_reports'));

-- Passwords:
-- Admin@123 / Owner@123 / Buyer@123
INSERT INTO users (id, name, email, password, role, status, is_verified, auth_version, last_login) VALUES
(1, 'Super Admin', 'admin@roomify.local', '$2y$10$JG4EFP3WGOyVAj0armZp/u6G0VqBO4JwumJICyKxn.EVfTE0jOJXa', 'Admin', 'Active', 1, 1, NOW()),
(2, 'Rohan Owner', 'owner@roomify.local', '$2y$10$9T7aX0Wej1KTcMYCuntKeO0e7LwNxdLMLa5pHl76H3zjV/aO4B1QC', 'Room Owner', 'Active', 1, 1, NOW()),
(3, 'Priya Buyer', 'buyer@roomify.local', '$2y$10$yad0NuxvtWrJ/MKIyc0W2O8NwGmd/LjWgf3WQqS95Ydklh.7rZiri', 'Buyer', 'Active', 1, 1, NOW());

INSERT INTO profiles (user_id, phone_number, address, city, state, pincode, about_me, profile_image) VALUES
(2, '9876543210', 'Sector 18', 'Noida', 'UP', '201301', 'Verified owner profile', NULL),
(3, '9988776655', 'MG Road', 'Bengaluru', 'Karnataka', '560001', 'Looking for clean furnished room', NULL);

INSERT INTO rooms (id, user_id, title, price, city, area, description, images, rent_type, status, views) VALUES
(1, 2, '1 BHK Furnished Room', 12000, 'Delhi', 'Rohini', 'Spacious furnished room near metro station.', 'assests/img/pexels-fotoaibe-1669799.jpg', 'Prepaid', 'Active', 18),
(2, 2, 'PG Room for Students', 7000, 'Noida', 'Sector 62', 'Budget room with WiFi and food included.', 'assests/img/image2.jpg', 'Postpaid', 'Active', 11);
UPDATE rooms SET price_monthly = price WHERE price_monthly IS NULL;

INSERT INTO bookings (room_id, user_id, owner_id, start_date, end_date, status, payment_status) VALUES
(1, 3, 2, CURDATE(), DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'Pending', 'Unpaid');

INSERT INTO saved_rooms (user_id, room_id) VALUES (3, 1);
INSERT INTO wishlist (user_id, room_id) VALUES (3, 2);

INSERT INTO reviews (room_id, user_id, rating, comment) VALUES
(1, 3, 5, 'Room is clean and owner is responsive.');

INSERT INTO messages (sender_id, receiver_id, message, is_read) VALUES
(3, 2, 'Hi, is this room still available?', 0),
(2, 3, 'Yes, it is available for immediate move-in.', 0);

INSERT INTO notifications (user_id, message, link, is_read) VALUES
(3, 'Your booking request is submitted.', 'buyer/bookings.php', 0),
(2, 'New booking request received.', 'RoomOwner/manage-rentals.php', 0);

INSERT INTO support_tickets (user_id, name, email, subject, message, status, priority, assigned_to, due_date) VALUES
(3, 'Priya Buyer', 'buyer@roomify.local', 'Payment Issue', 'I could not complete the payment flow.', 'Open', 'High', 1, DATE_ADD(CURDATE(), INTERVAL 3 DAY));

INSERT INTO visitor_logs (user_id, page_url, ip_address, user_agent, visit_time) VALUES
(1, '/rentalroom/admin/index.php', '127.0.0.1', 'Local Dev Browser', NOW()),
(2, '/rentalroom/RoomOwner/index.php', '127.0.0.1', 'Local Dev Browser', NOW()),
(3, '/rentalroom/buyer/index.php', '127.0.0.1', 'Local Dev Browser', NOW());

INSERT INTO admin_logs (admin_id, action, details, ip_address) VALUES
(1, 'INIT_SETUP', 'Imported schema and sample data', '127.0.0.1');

INSERT INTO user_reports (reporter_id, room_id, reason, status) VALUES
(3, 2, 'Potentially misleading listing information.', 'Pending');

INSERT INTO faqs (question, answer) VALUES
('How do I post a room?', 'Login as Room Owner and use Add New Room page.'),
('How do I book a room?', 'Login as Buyer and click Book Now on room details page.');

INSERT INTO newsletter_subscribers (email, status) VALUES
('buyer@roomify.local', 'Active');

INSERT INTO blog_posts (title, slug, excerpt, content, status, author_id, published_at) VALUES
('Rental Market Update', 'rental-market-update', 'Latest trends in rental demand this month.', 'Demand is increasing in metro-connected localities with furnished options.', 'Published', 1, NOW());
