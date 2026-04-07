<?php
session_start();
require_once '../db/config.php';

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    
    // Check if email exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $token = bin2hex(random_bytes(32));
        $expiry = date('Y-m-d H:i:s', time() + 3600); // 1 hour expiry
        
        $stmt_ins = $conn->prepare("INSERT INTO password_resets (email, token, expiry) VALUES (?, ?, ?)");
        $stmt_ins->bind_param("sss", $email, $token, $expiry);
        $stmt_ins->execute();
        $stmt_ins->close();
        
        // Send Email (Simulation)
        // In a real server, use mail() or PHPMailer
        $resetLink = "http://localhost/rentalroom/auth/reset-password.php?token=" . $token;
        $message = "Reset link generated (Check Console/Logs in real app): <a href='$resetLink'>Click here to reset</a>";
    } else {
        $message = "Email not found.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Forgot Password</title>
    <link rel="stylesheet" href="assests/css/auth.css">
</head>
<body>
<div class="auth-container">
    <div class="auth-card">
        <h2>Forgot Password</h2>
        <?php if($message) echo "<p style='color:green'>$message</p>"; ?>
        <form method="POST">
            <input type="email" name="email" placeholder="Enter your email" required>
            <button type="submit">Send Reset Link</button>
        </form>
    </div>
</div>
</body>
</html>


