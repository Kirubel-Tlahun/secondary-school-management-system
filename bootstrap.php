<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/app_key.php';

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('Invalid request token. Go back, refresh the page, and try again.');
    }
}
function require_login(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: /secondary_school/auth/login.php');
        exit;
    }
}
function require_role(string $role): void {
    require_login();
    if (($_SESSION['role'] ?? '') !== $role) {
        http_response_code(403);
        exit('Access denied.');
    }
}
function current_student_id(PDO $pdo): int {
    $stmt = $pdo->prepare('SELECT student_record_id FROM users WHERE id = ? AND role = "student" AND is_active = 1');
    $stmt->execute([$_SESSION['user_id']]);
    $id = $stmt->fetchColumn();
    if (!$id) {
        http_response_code(403);
        exit('Student account is not linked to an active account record.');
    }
    return (int)$id;
}
function encrypt_sensitive(string $plain): string {
    $key = hex2bin(APP_ENCRYPTION_KEY);
    $iv = random_bytes(12);
    $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) throw new RuntimeException('Unable to protect sensitive information.');
    return base64_encode($iv . $tag . $cipher);
}
function decrypt_sensitive(?string $encoded): string {
    if (!$encoded) return '';
    $raw = base64_decode($encoded, true);
    if ($raw === false || strlen($raw) < 29) return '';
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', hex2bin(APP_ENCRYPTION_KEY), OPENSSL_RAW_DATA, substr($raw,0,12), substr($raw,12,16));
    return $plain === false ? '' : $plain;
}
function save_private_image(array $file, string $prefix): ?string {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) throw new RuntimeException('Image upload failed. Please try again.');
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) throw new RuntimeException('Each image must be 5 MB or smaller.');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $extensions = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    if (!isset($extensions[$mime])) throw new RuntimeException('Upload a JPG, PNG, or WEBP image only.');
    $dir = dirname(__DIR__) . '/storage/private_uploads';
    if (!is_dir($dir) && !mkdir($dir, 0700, true)) throw new RuntimeException('Private upload folder is unavailable.');
    $name = $prefix . '_' . bin2hex(random_bytes(18)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) throw new RuntimeException('Could not save uploaded image.');
    return $name;
}
function page_start(string $title): void {
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>' . e($title) . ' - School Management</title><link rel="stylesheet" href="/secondary_school/assets/style.css"></head><body>';
    echo '<header class="topbar"><a href="/secondary_school/index.php" class="brand">Secondary School Management</a>';
    if (!empty($_SESSION['user_id'])) {
        echo '<nav><span>' . e($_SESSION['username'] ?? '') . ' (' . e($_SESSION['role'] ?? '') . ')</span> <a href="/secondary_school/auth/change_credentials.php">Account</a> <a href="/secondary_school/auth/logout.php">Log out</a></nav>';
    }
    echo '</header><main class="container"><h1>' . e($title) . '</h1>';
    if (!empty($_SESSION['flash'])) {
        echo '<div class="notice">' . e($_SESSION['flash']) . '</div>';
        unset($_SESSION['flash']);
    }
}
function page_end(): void {
    echo '</main><footer>School Management System · Keep student information private</footer></body></html>';
}
function require_password_changed(): void {
    if (!empty($_SESSION['must_change_password']) &&
        basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'change_credentials.php' &&
        basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'logout.php') {
        header('Location: /secondary_school/auth/change_credentials.php');
        exit;
    }
}
