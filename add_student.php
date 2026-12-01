<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('director'); require_password_changed();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $sid = trim((string)($_POST['student_id'] ?? ''));
    $first = trim((string)($_POST['first_name'] ?? ''));
    $last = trim((string)($_POST['last_name'] ?? ''));
    $grade = (int)($_POST['grade'] ?? 0);
    $section = trim((string)($_POST['section'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['initial_password'] ?? '');
    if ($sid === '' || $first === '' || $last === '' || $section === '' ||
        !in_array($grade, [9,10,11,12], true) ||
        !preg_match('/^[A-Za-z0-9_.-]{4,50}$/', $username) || strlen($password) < 10) {
        $error = 'Complete all fields. Username must be 4–50 allowed characters and initial password at least 10 characters.';
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO students (student_id, first_name, last_name, grade, section, enrollment_status) VALUES (?, ?, ?, ?, ?, "active")');
            $stmt->execute([$sid, $first, $last, $grade, $section]);
            $studentPk = (int)$pdo->lastInsertId();
            $stmt = $pdo->prepare('INSERT INTO users (student_record_id, username, password_hash, role, must_change_password, is_active) VALUES (?, ?, ?, "student", 1, 1)');
            $stmt->execute([$studentPk, $username, password_hash($password, PASSWORD_DEFAULT)]);
            $pdo->commit();
            $_SESSION['flash'] = 'Student and login account created. Give the initial credentials to the student privately.';
            header('Location: /secondary_school/admin/manage_students.php'); exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            if ($e->getCode() === '23000') $error = 'Student ID or username already exists.';
            else throw $e;
        }
    }
}
page_start('Add student and create login');
if ($error) echo '<div class="error">' . e($error) . '</div>';
?>
<form method="post" class="panel">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
<div class="formgrid">
<label>Student ID<input name="student_id" required maxlength="30" placeholder="e.g. SCH-2026-001"></label>
<label>First name<input name="first_name" required maxlength="100"></label>
<label>Last name<input name="last_name" required maxlength="100"></label>
<label>Grade<select name="grade" required><option value="">Choose grade</option><?php foreach ([9,10,11,12] as $g): ?><option value="<?= $g ?>">Grade <?= $g ?></option><?php endforeach; ?></select></label>
<label>Section<input name="section" required maxlength="20" placeholder="e.g. A"></label>
<label>Username<input name="username" required minlength="4" maxlength="50" pattern="[A-Za-z0-9_.-]+"></label>
<label>Initial password<input type="password" name="initial_password" required minlength="10" autocomplete="new-password"></label>
</div>
<p class="muted">The student must change the initial password after the first login. Never reuse the same initial password for many students.</p>
<button type="submit">Create student account</button>
</form>
<?php page_end(); ?>
