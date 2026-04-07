<?php
session_start();
require_once '../db/config.php';

$errors = [];

// If user is already logged in, redirect by role
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['user_role'] ?? '';
    if ($role === 'Room Owner') {
        header("Location: ../RoomOwner/index.php");
    } elseif ($role === 'Buyer') {
        header("Location: ../buyer/index.php");
    } elseif ($role === 'Admin') {
        header("Location: ../admin/index.php");
    } else {
        header("Location: ../management/index.php");
    }
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    $next = $_POST['next'] ?? '';

    if (empty($email) || empty($password)) {
        $errors[] = "Email and password are required.";
    } else {
        $stmt = $conn->prepare("SELECT id, name, email, password, role, status, auth_version FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && $user['status'] === 'Banned') {
            $errors[] = "Your account has been suspended. Please contact support.";
        } elseif ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['auth_version'] = $user['auth_version']; // Store auth version
            
            // Update Last Login & Clear Cached Permissions
            $stmt_last = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
            $stmt_last->bind_param("i", $user['id']);
            $stmt_last->execute();
            $stmt_last->close();
            unset($_SESSION['permissions']);

            // --- Remember Me Logic ---
            if ($remember) {
                $selector = bin2hex(random_bytes(16));
                $validator = bin2hex(random_bytes(32));
                $hashed_validator = password_hash($validator, PASSWORD_DEFAULT);
                $expiry = date('Y-m-d H:i:s', time() + (86400 * 30)); // 30 days

                // Store in DB
                $stmt_token = $conn->prepare("INSERT INTO user_tokens (user_id, selector, hashed_validator, expiry) VALUES (?, ?, ?, ?)");
                $stmt_token->bind_param("isss", $user['id'], $selector, $hashed_validator, $expiry);
                $stmt_token->execute();

                // Set Cookies
                setcookie('remember_selector', $selector, time() + (86400 * 30), '/', '', false, true);
                setcookie('remember_validator', $validator, time() + (86400 * 30), '/', '', false, true);
            }

            if (!empty($next) && str_starts_with($next, '/rentalroom/')) {
                header("Location: " . $next);
            } elseif( $user['role'] == "Room Owner"){
                header("Location: ../RoomOwner/index.php");
            } elseif( $user['role'] == "Buyer"){
                header("Location: ../buyer/index.php");
            } elseif( $user['role'] == "Admin"){
                header("Location: ../admin/index.php");
            } else {
                header("Location: ../management/index.php");
            }

            exit();
        } else {
            $errors[] = "Invalid email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login | Roomify</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assests/css/auth.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-card">
        <h2>Welcome Back</h2>
        <p>Login to your account</p>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <input type="hidden" name="next" value="<?php echo htmlspecialchars($_GET['next'] ?? ''); ?>">
            <input name="email" type="email" placeholder="Email address" required>
            <input name="password" type="password" placeholder="Password" required>

            <div style="text-align: left; margin-bottom: 15px;">
                <input type="checkbox" name="remember" id="remember" style="width: auto;">
                <label for="remember" style="font-size: 14px; color: #666;">Remember me</label>
            </div>

            <button type="submit">Login</button>
        </form>
        <div style="text-align:left; margin-top:8px;">
            <a href="forgot-password.php" style="font-size:13px; color:#2563eb;">Forgot Password?</a>
        </div>

        <span class="switch">
            Don't have an account?
            <a href="register.php">Register</a>
        </span>
    </div>
</div>

</body>
</html>


