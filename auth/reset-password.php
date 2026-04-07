<?php
require_once '../db/config.php';
$message = '';
$token = $_GET['token'] ?? '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $token = $_POST['token'];
    $password = $_POST['password'];
    $password_rule = "/^(?=.*[a-z])(?=.*[A-Z])(?=.*\\d)(?=.*[@$!%*?&])[A-Za-z\\d@$!%*?&]{8,}$/";
    
    // Validate Token
    $stmt = $conn->prepare("SELECT email FROM password_resets WHERE token = ? AND expiry > NOW()");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        if (!preg_match($password_rule, $password)) {
            $message = "Password must be 8+ chars with uppercase, lowercase, number and symbol.";
        } else {
        $email = $result->fetch_assoc()['email'];
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Update Password
        $stmt_upd = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt_upd->bind_param("ss", $hashed_password, $email);
        $stmt_upd->execute();
        
        // Delete Token
        $stmt_del = $conn->prepare("DELETE FROM password_resets WHERE email = ?");
        $stmt_del->bind_param("s", $email);
        $stmt_del->execute();
        $stmt_del->close();
        
        $message = "Password reset successful! <a href='login.php'>Login now</a>";
        }
    } else {
        $message = "Invalid or expired token.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Reset Password</title>
    <link rel="stylesheet" href="assests/css/auth.css">
</head>
<body>
<div class="auth-container">
    <div class="auth-card">
        <h2>Reset Password</h2>
        <?php if($message) echo "<p style='color:green'>$message</p>"; ?>
        <form method="POST" id="resetForm">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            <input type="password" name="password" placeholder="New Password" required>
            <button type="submit">Update Password</button>
        </form>
        <p id="passHint" style="font-size:12px;color:#666;margin-top:8px;">Use 8+ chars with upper, lower, number and special symbol.</p>
    </div>
</div>
<script>
document.getElementById('resetForm').addEventListener('submit', function(e) {
    var p = this.password.value;
    var re = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\\d)(?=.*[@$!%*?&])[A-Za-z\\d@$!%*?&]{8,}$/;
    if (!re.test(p)) {
        e.preventDefault();
        alert('Password must be 8+ chars with uppercase, lowercase, number and symbol.');
    }
});
</script>
</body>
</html>


