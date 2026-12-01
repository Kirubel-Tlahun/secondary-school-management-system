<?php
require_once __DIR__ . '/../config/bootstrap.php';
if (!empty($_SESSION['user_id'])) {
    header('Location: /secondary_school/index.php'); exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $stmt = $pdo->prepare('SELECT id, username, password_hash, role, must_change_password, is_active FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && (int)$user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['must_change_password'] = (bool)$user['must_change_password'];
        header('Location: /secondary_school/index.php'); exit;
    }
    $error = 'Invalid username or password, or this account is disabled.';
}
page_start('Login');
if ($error) echo '<div class="error">' . e($error) . '</div>';
?>
<form method="post" class="panel narrow">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <label>Username<input name="username" required maxlength="50" autocomplete="username"></label>
  <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
  <button type="submit">Log in</button>
  <p class="muted">Student accounts are created by the school director. Public sign-up is disabled.</p>
</form>
<?php page_end(); ?>
