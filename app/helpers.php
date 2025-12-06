<?php
/**
 * Helper Functions
 */

/**
 * Escape output để phòng XSS
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Generate CSRF token
 */
function csrf_token() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function csrf_verify() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $token = $_POST['csrf_token'] ?? '';

    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Check if user is admin
 */
function is_admin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['user']) &&
           ($_SESSION['user']['role'] ?? 'user') === 'admin';
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    return isset($_SESSION['user']);
}

/**
 * Redirect if not logged in
 */
function require_login($redirect_to = '/auth/login') {
    if (!is_logged_in()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header('Location: ' . $redirect_to);
        exit;
    }
}

/**
 * Redirect if not admin
 */
function require_admin() {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        die('Access Denied. Admin only.');
    }
}

/**
 * Format currency VND
 */
function format_vnd($amount) {
    return number_format($amount, 0, ',', '.') . 'đ';
}

/**
 * Upload image with validation
 */
function upload_image($file, $upload_dir = 'uploads') {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $filename = $file['name'];
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed)) {
        return ['error' => 'File không hợp lệ. Chỉ cho phép: ' . implode(', ', $allowed)];
    }

    if ($file['size'] > 5000000) {
        return ['error' => 'File quá lớn. Tối đa 5MB'];
    }

    $newFilename = uniqid() . '.' . $ext;
    // Upload vào public/uploads/
    $uploadPath = __DIR__ . '/../public/' . $upload_dir . '/' . $newFilename;

    // Tạo thư mục nếu chưa tồn tại
    $uploadDir = __DIR__ . '/../public/' . $upload_dir;
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return ['success' => true, 'filename' => $newFilename];
    }

    return ['error' => 'Upload thất bại'];
}

/**
 * Delete image file
 */
function delete_image($filename, $upload_dir = 'uploads') {
    if ($filename) {
        $path = __DIR__ . '/../public/' . $upload_dir . '/' . $filename;
        if (file_exists($path)) {
            @unlink($path);
        }
    }
}
