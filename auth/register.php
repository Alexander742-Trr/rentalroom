<?php
session_start();

require_once '../db/config.php';

$errors = [];
$success_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (empty($name) || empty($email) || empty($password) || empty($role)) {
        $errors[] = "All fields are required.";
    }
    // Password Strength Validation
    if (!preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/", $password)) {
        $errors[] = "Password must be at least 8 chars long, contain 1 uppercase, 1 lowercase, 1 number, and 1 symbol.";
    }

    if (empty($errors)) {
        // Hash the password for security before storing it
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        // Bind the hashed password, not the original one
        $stmt->bind_param("ssss", $name, $email, $hashed_password, $role);

        if ($stmt->execute()) {
            $success_message = "Registration successful! You can now <a href='login.php'>login</a>.";
        } else {
            if ($conn->errno === 1062) {
                $errors[] = "An account with this email address already exists.";
            } else {
                $errors[] = "Error: " . $stmt->error;
            }
        }
        $stmt->close();
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register | Roomify</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assests/css/auth.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-card">
        <h2>Create Account</h2>
        <p>Join Roomify today</p>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($success_message): ?>
            <div class="success-box"><?php echo $success_message; ?></div>
        <?php else: ?>

        <form method="POST" action="register.php" id="registerForm">
            <input name="name" type="text" placeholder="Full Name" required>
            <input name="email" type="email" placeholder="Email address" required>
            <input name="password" type="password" placeholder="Password"  required>

            <!-- Role Selection -->
            <div class="role-box">
                <label>
                    <input type="radio" name="role" value="Buyer" checked>
                    Buyer
                </label>
                <label>
                    <input type="radio" name="role" value="Room Owner" >
                    Room Owner
                </label>
            </div>

            <button type="submit">Register</button>
        </form>
        <?php endif; ?>

        <span class="switch">
            Already have an account?
            <a href="login.php">Login</a>
        </span>
    </div>
</div>

<script>
document.getElementById('registerForm')?.addEventListener('submit', function(e) {
    var pwd = this.password.value;
    var rule = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/;
    if (!rule.test(pwd)) {
        e.preventDefault();
        alert('Password must be at least 8 chars and include uppercase, lowercase, number and symbol.');
    }
});
</script>
</body>
</html>


