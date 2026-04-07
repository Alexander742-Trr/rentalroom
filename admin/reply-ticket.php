<?php
session_start();
require_once '../db/config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $subject = $_POST['subject'];
    $message = $_POST['reply_message'];
    
    // Fetch site settings for "From" header
    $settings = $conn->query("SELECT contact_email, site_name FROM settings WHERE id = 1")->fetch_assoc();
    $from_email = $settings['contact_email'] ?? 'admin@roomify.com';
    $site_name = $settings['site_name'] ?? 'Roomify';

    $headers = "From: $site_name <$from_email>\r\n";
    $headers .= "Reply-To: $from_email\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

    // Simple HTML email template
    $html_message = "
    <html>
    <head>
        <title>$subject</title>
    </head>
    <body>
        <p>Hello,</p>
        <p>" . nl2br(htmlspecialchars($message)) . "</p>
        <br>
        <p>Best regards,<br>$site_name Support Team</p>
    </body>
    </html>
    ";

    if (mail($email, $subject, $html_message, $headers)) {
        $_SESSION['success_msg'] = "Reply sent successfully to $email";
    } else {
        $_SESSION['error_msg'] = "Failed to send email. Check server mail configuration.";
    }
}

header("Location: support-tickets.php");
exit();
?>
