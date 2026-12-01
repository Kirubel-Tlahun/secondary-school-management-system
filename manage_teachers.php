<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('director');
require_password_changed();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'save') {
            $teacherId = (int)($_POST['teacher_id'] ?? 0);
            $code = trim((string)($_POST['teacher_code'] ?? ''));
            $first = trim((string)($_POST['first_name'] ?? ''));
            $last = trim((string)($_POST['last_name'] ?? ''));
            $sex = trim((string)($_POST['sex'] ?? ''));
            $phone = trim((string)($_POST['phone'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $qualification = trim((string)($_POST['qualification'] ?? ''));
            $specialization = trim((string)($_POST['specialization'] ?? ''));
            $hireDate = trim((string)($_POST['hire_date'] ?? ''));
            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');

            if ($code === '' || $first === '' || $last === '') {
                throw new RuntimeException('Teacher code, first name and last name are required.');
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Enter a valid email address or leave it blank.');
            }
            if ($hireDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $hireDate)) {
                throw new RuntimeException('Enter a valid hire date.');
            }
            if ($username !== '' && !preg_match('/^[A-Za-z0-9_.-]{4,50}$/', $username)) {
                throw new RuntimeException('Username must be 4–50 characters and use only letters, numbers, dots, underscores or hyphens.');
            }
            if ($password !== '' && strlen($password) < 8) {
                throw new RuntimeException('Initial password must contain at least 8 characters.');
            }
            // A new teacher must receive a login account at creation time.
            if ($teacherId < 1 && ($username === '' || $password === '')) {
                throw new RuntimeException('Enter both a login username and an initial password to create the teacher account.');
            }

            $pdo->beginTransaction();
            if ($teacherId > 0) {
                // Check teacher code before updating so the Director gets a precise message.
                $check = $pdo->prepare('SELECT id FROM teachers WHERE teacher_code=? AND id<>? LIMIT 1');
                $check->execute([$code, $teacherId]);
                if ($check->fetchColumn()) throw new RuntimeException('This teacher code is already registered.');
                $stmt = $pdo->prepare('UPDATE teachers SET teacher_code=?, first_name=?, last_name=?, sex=?, phone=?, email=?, qualification=?, specialization=?, hire_date=? WHERE id=?');
                $stmt->execute([$code, $first, $last, $sex ?: null, $phone ?: null, $email ?: null, $qualification ?: null, $specialization ?: null, $hireDate ?: null, $teacherId]);
                $stmt = $pdo->prepare('SELECT id FROM users WHERE teacher_record_id=? AND role="teacher"');
                $stmt->execute([$teacherId]);
                $accountExists = (bool)$stmt->fetchColumn();
                if ($username !== '' || $password !== '') {
                    if (!$accountExists) {
                        if ($username === '' || strlen($password) < 8) {
                            throw new RuntimeException('To create a teacher login, enter a username and a password of at least 8 characters.');
                        }
                        $check = $pdo->prepare('SELECT id FROM users WHERE username=? LIMIT 1');
                        $check->execute([$username]);
                        if ($check->fetchColumn()) throw new RuntimeException('This login username is already used by another account. Choose a different username.');
                        $ins = $pdo->prepare('INSERT INTO users (teacher_record_id, username, password_hash, role, must_change_password, is_active) VALUES (?, ?, ?, "teacher", 1, 1)');
                        $ins->execute([$teacherId, $username, password_hash($password, PASSWORD_DEFAULT)]);
                    } else {
                        if ($username !== '') {
                            $check = $pdo->prepare('SELECT id FROM users WHERE username=? AND teacher_record_id<>? LIMIT 1');
                            $check->execute([$username, $teacherId]);
                            if ($check->fetchColumn()) throw new RuntimeException('This login username is already used by another account. Choose a different username.');
                            $upd = $pdo->prepare('UPDATE users SET username=? WHERE teacher_record_id=? AND role="teacher"');
                            $upd->execute([$username, $teacherId]);
                        }
                        if ($password !== '') {
                            if (strlen($password) < 8) throw new RuntimeException('Password must contain at least 8 characters.');
                            $upd = $pdo->prepare('UPDATE users SET password_hash=?, must_change_password=1 WHERE teacher_record_id=? AND role="teacher"');
                            $upd->execute([password_hash($password, PASSWORD_DEFAULT), $teacherId]);
                        }
                    }
                }
                $_SESSION['flash'] = 'Teacher information updated.';
            } else {
                $check = $pdo->prepare('SELECT id FROM teachers WHERE teacher_code=? LIMIT 1');
                $check->execute([$code]);
                if ($check->fetchColumn()) throw new RuntimeException('This teacher code is already registered.');
                $check = $pdo->prepare('SELECT id FROM users WHERE username=? LIMIT 1');
                $check->execute([$username]);
                if ($check->fetchColumn()) throw new RuntimeException('This login username is already used by another account. Choose a different username.');

                $stmt = $pdo->prepare('INSERT INTO teachers (teacher_code, first_name, last_name, sex, phone, email, qualification, specialization, hire_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$code, $first, $last, $sex ?: null, $phone ?: null, $email ?: null, $qualification ?: null, $specialization ?: null, $hireDate ?: null]);
                $newTeacherId = (int)$pdo->lastInsertId();
                $ins = $pdo->prepare('INSERT INTO users (teacher_record_id, username, password_hash, role, must_change_password, is_active) VALUES (?, ?, ?, "teacher", 1, 1)');
                $ins->execute([$newTeacherId, $username, password_hash($password, PASSWORD_DEFAULT)]);
                $_SESSION['flash'] = 'Teacher and initial login account created successfully. The teacher must change the password after first login.';
            }
            $pdo->commit();
            header('Location: /secondary_school/admin/manage_teachers.php');
            exit;
        }

        if ($action === 'status') {
            $teacherId = (int)($_POST['teacher_id'] ?? 0);
            $status = (string)($_POST['status'] ?? '');
            if ($teacherId < 1 || !in_array($status, ['active', 'inactive'], true)) {
                throw new RuntimeException('Invalid teacher status.');
            }
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('UPDATE teachers SET status=? WHERE id=?');
            $stmt->execute([$status, $teacherId]);
            $stmt = $pdo->prepare('UPDATE users SET is_active=? WHERE teacher_record_id=? AND role="teacher"');
            $stmt->execute([$status === 'active' ? 1 : 0, $teacherId]);
            $pdo->commit();
            $_SESSION['flash'] = $status === 'active' ? 'Teacher and linked login activated.' : 'Teacher and linked login deactivated. Records were kept.';
            header('Location: /secondary_school/admin/manage_teachers.php');
            exit;
        }
        throw new RuntimeException('Unknown action.');
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ($ex instanceof PDOException) {
            // Keep technical database details in the PHP error log, not on the public page.
            error_log('Teacher save failed: ' . $ex->getMessage());
            if ((string)$ex->getCode() === '23000') {
                $error = 'A unique value is already in use (teacher code or login username). Check both values and try again.';
            } else {
                $error = 'The teacher could not be saved because of a database error. Check the PHP error log or contact the system administrator.';
            }
        } else {
            $error = $ex->getMessage();
        }
    }
}

$editId = (int)($_GET['edit'] ?? 0);
$edit = null;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT t.*, u.username FROM teachers t LEFT JOIN users u ON u.teacher_record_id=t.id AND u.role="teacher" WHERE t.id=?');
    $stmt->execute([$editId]);
    $edit = $stmt->fetch();
    if (!$edit) { http_response_code(404); exit('Teacher not found.'); }
}
$teachers = $pdo->query('SELECT t.*, u.username, u.is_active AS account_active FROM teachers t LEFT JOIN users u ON u.teacher_record_id=t.id AND u.role="teacher" ORDER BY t.status, t.last_name, t.first_name')->fetchAll();
page_start('Teacher management');
if ($error !== '') echo '<div class="error">' . e($error) . '</div>';
?>
<div class="panel">
<h2><?= $edit ? 'Edit teacher' : 'Add teacher' ?></h2>
<form method="post">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="action" value="save">
<input type="hidden" name="teacher_id" value="<?= (int)($edit['id'] ?? 0) ?>">
<div class="formgrid">
<label>Teacher code *<input name="teacher_code" required maxlength="30" value="<?= e($edit['teacher_code'] ?? '') ?>" placeholder="e.g. TCH-001"></label>
<label>First name *<input name="first_name" required maxlength="100" value="<?= e($edit['first_name'] ?? '') ?>"></label>
<label>Last name *<input name="last_name" required maxlength="100" value="<?= e($edit['last_name'] ?? '') ?>"></label>
<label>Sex<select name="sex"><option value="">Select</option><?php foreach (['Male','Female','Other'] as $v): ?><option value="<?= e($v) ?>" <?= ($edit['sex'] ?? '') === $v ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></label>
<label>Phone<input name="phone" maxlength="30" value="<?= e($edit['phone'] ?? '') ?>"></label>
<label>Email<input type="email" name="email" maxlength="150" value="<?= e($edit['email'] ?? '') ?>"></label>
<label>Qualification<input name="qualification" maxlength="150" value="<?= e($edit['qualification'] ?? '') ?>" placeholder="e.g. BSc in Mathematics"></label>
<label>Specialization<input name="specialization" maxlength="150" value="<?= e($edit['specialization'] ?? '') ?>"></label>
<label>Hire date<input type="date" name="hire_date" value="<?= e($edit['hire_date'] ?? '') ?>"></label>
<label>Login username <?= $edit && !empty($edit['username']) ? '(leave blank to keep current)' : '(required for new teacher login)' ?><input name="username" maxlength="50" minlength="4" pattern="[A-Za-z0-9_.-]+" value="<?= e($edit['username'] ?? '') ?>" autocomplete="off" <?= (!$edit || empty($edit['username'])) ? 'required' : '' ?>></label>
<label>Initial / new password <?= $edit && !empty($edit['username']) ? '(optional; leave blank to keep current)' : '(required; minimum 8 characters)' ?><input type="password" name="password" minlength="8" autocomplete="new-password" <?= (!$edit || empty($edit['username'])) ? 'required' : '' ?>></label>
</div>
<p class="muted">If you create a login, the teacher must change the initial password after signing in. Do not reuse a personal password.</p>
<button type="submit"><?= $edit ? 'Save changes' : 'Add teacher' ?></button>
<?php if ($edit): ?> <a class="button-link secondary" href="/secondary_school/admin/manage_teachers.php">Cancel edit</a><?php endif; ?>
</form>
</div>
<div class="panel">
<h2>Teacher list</h2>
<div class="tablewrap"><table><thead><tr><th>Code</th><th>Name</th><th>Contact</th><th>Specialization</th><th>Login</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($teachers as $t): ?>
<tr>
<td><?= e($t['teacher_code']) ?></td><td><?= e($t['first_name'] . ' ' . $t['last_name']) ?></td>
<td><?= e($t['phone'] ?? '') ?><br><?= e($t['email'] ?? '') ?></td><td><?= e($t['specialization'] ?? '') ?></td>
<td><?= e($t['username'] ?? 'Not created') ?><?php if ($t['username']): ?><br><small><?= (int)$t['account_active'] ? 'Login enabled' : 'Login disabled' ?></small><?php endif; ?></td>
<td><?= e(ucfirst($t['status'])) ?></td>
<td><a href="/secondary_school/admin/manage_teachers.php?edit=<?= (int)$t['id'] ?>">Edit</a>
<form method="post" style="display:inline" onsubmit="return confirm('Change this teacher and linked login status?');">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="teacher_id" value="<?= (int)$t['id'] ?>">
<input type="hidden" name="status" value="<?= $t['status'] === 'active' ? 'inactive' : 'active' ?>">
<button type="submit"><?= $t['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button></form></td>
</tr>
<?php endforeach; ?>
<?php if (!$teachers): ?><tr><td colspan="7">No teachers added yet.</td></tr><?php endif; ?>
</tbody></table></div>
<p class="muted">Deactivating a teacher also disables the linked login. Teacher records and historical information are not deleted.</p>
</div>
<?php page_end(); ?>
