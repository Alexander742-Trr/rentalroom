<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function ensureCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    $token = ensureCsrfToken();
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
}

function validateCsrfToken(?string $token): bool {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function requireCsrfPost(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        die('Method not allowed');
    }
    $token = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($token)) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }
}

function safeRedirectBack(string $fallback): void {
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    if (!empty($ref)) {
        header("Location: " . $ref);
    } else {
        header("Location: " . $fallback);
    }
    exit();
}

function secureImageUpload(array $file, string $targetDir, int $maxSizeBytes = 5242880): array {
    if (!isset($file['error']) || is_array($file['error'])) {
        return [false, null, 'Invalid upload payload.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [false, null, 'Upload failed with error code ' . $file['error']];
    }
    if ($file['size'] <= 0 || $file['size'] > $maxSizeBytes) {
        return [false, null, 'Image size must be between 1 byte and 5MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($allowed[$mime])) {
        return [false, null, 'Only JPG, PNG and WEBP images are allowed.'];
    }

    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        return [false, null, 'Unable to create upload directory.'];
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $dest = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return [false, null, 'Failed to move uploaded image.'];
    }

    return [true, $filename, null];
}

function secureDocumentUpload(array $file, string $targetDir, array $allowedMimes, int $maxSizeBytes = 8388608): array {
    if (!isset($file['error']) || is_array($file['error'])) {
        return [false, null, 'Invalid upload payload.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [false, null, 'Upload failed with error code ' . $file['error']];
    }
    if ($file['size'] <= 0 || $file['size'] > $maxSizeBytes) {
        return [false, null, 'File size must be between 1 byte and 8MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowedMimes[$mime])) {
        return [false, null, 'Unsupported file type uploaded.'];
    }

    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        return [false, null, 'Unable to create upload directory.'];
    }

    $filename = bin2hex(random_bytes(20)) . '.' . $allowedMimes[$mime];
    $dest = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return [false, null, 'Failed to move uploaded file.'];
    }

    return [true, $filename, null];
}
