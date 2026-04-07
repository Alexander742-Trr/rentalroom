<?php
session_start();
require_once '../db/config.php';

// Clear Remember Me Token from DB
if (isset($_SESSION['user_id']) && isset($_COOKIE['remember_selector'])) {
    $selector = $_COOKIE['remember_selector'];
    $stmt = $conn->prepare("DELETE FROM user_tokens WHERE selector = ?");
    $stmt->bind_param("s", $selector);
    $stmt->execute();
}

// Clear Cookies
if (isset($_COOKIE['remember_selector'])) {
    setcookie('remember_selector', '', time() - 3600, '/');
    setcookie('remember_validator', '', time() - 3600, '/');
}

session_unset();
session_destroy();
header("Location: ../index.php");
exit();
?>