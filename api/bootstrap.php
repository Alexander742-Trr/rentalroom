<?php
session_start();
require_once __DIR__ . '/../db/config.php';
require_once __DIR__ . '/../include/security.php';

header('Content-Type: application/json; charset=utf-8');

function apiRespond(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit();
}

function apiRequireMethod(string $method): void {
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== strtoupper($method)) {
        apiRespond(['ok' => false, 'message' => 'Method not allowed'], 405);
    }
}

function apiRequireLogin(?array $roles = null): int {
    if (!isset($_SESSION['user_id'])) {
        apiRespond(['ok' => false, 'message' => 'Login required'], 401);
    }
    if (is_array($roles) && !in_array($_SESSION['user_role'] ?? '', $roles, true)) {
        apiRespond(['ok' => false, 'message' => 'Access denied'], 403);
    }
    return (int)$_SESSION['user_id'];
}

function apiRequireCsrf(): void {
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!validateCsrfToken($token)) {
        apiRespond(['ok' => false, 'message' => 'Invalid CSRF token'], 403);
    }
}
?>
