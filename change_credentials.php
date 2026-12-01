<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_login();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim((string)($_POST['username'] ?? ''));
    $current = (string)($_POST['current_password'] ?? '');
    $new = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_.-]{4,50}$/', $username)) {
        $error = 'Username must be 4–50 characters and use only letters, numbers, dots, underscores or hyphens.';
    } elseif (strlen($new) < 10) {
        $error = 'New password must contain at least 10 characters.';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match.';
    } else {
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $hash = $stmt->fetchColumn();
        if (!$hash || !password_verify($current, $hash)) {
            $error = 'Current password is incorrect.';
        } else {
            try {
                $stmt = $pdo->prepare('UPDATE users SET username = ?, password_hash = ?, must_change_password = 0 WHERE id = ?');
                $stmt->execute([$username, password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
                $_SESSION['username'] = $username;
                $_SESSION['must_change_password'] = false;
                $_SESSION['flash'] = 'Account credentials updated successfully.';
                header('Location: /secondary_school/index.php'); exit;
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') $error = 'That username is already taken.';
                else throw $e;
            }
        }
    }
}
page_start('Change username and password');
if ($error) echo '<div class="error">' . e($error) . '</div>';
?>
<form method="post" class="panel narrow">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <label>New username<input name="username" required minlength="4" maxlength="50" pattern="[A-Za-z0-9_.-]+" value="<?= e($_SESSION['username'] ?? '') ?>"></label>
  <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
  <label>New password (at least 10 characters)<input type="password" name="new_password" required minlength="10" autocomplete="new-password"></label>
  <label>Confirm new password<input type="password" name="confirm_password" required minlength="10" autocomplete="new-password"></label>
  <button type="submit">Update credentials</button>
</form>
<?php page_end(); ?>
