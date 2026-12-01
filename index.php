<?php
require_once __DIR__ . '/config/bootstrap.php';
if (empty($_SESSION['user_id'])) {
    header('Location: /secondary_school/auth/login.php');
    exit;
}
require_password_changed();
if (($_SESSION['role'] ?? '') === 'director') {
    header('Location: /secondary_school/admin/dashboard.php');
} elseif (($_SESSION['role'] ?? '') === 'teacher') {
    header('Location: /secondary_school/teacher/dashboard.php');
} else {
    header('Location: /secondary_school/student/dashboard.php');
}
exit;
