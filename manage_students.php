<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('director'); require_password_changed();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $studentPk = (int)($_POST['student_pk'] ?? 0);
    $status = (string)($_POST['status'] ?? '');
    $accountActive = isset($_POST['account_active']) ? 1 : 0;
    if (!in_array($status, ['active','graduated','withdrawn','suspended'], true)) {
        $_SESSION['flash'] = 'Invalid enrollment status.';
    } else {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('UPDATE students SET enrollment_status=? WHERE id=?');
        $stmt->execute([$status, $studentPk]);
        $stmt = $pdo->prepare('UPDATE users SET is_active=? WHERE student_record_id=? AND role="student"');
        $stmt->execute([$accountActive, $studentPk]);
        $pdo->commit();
        $_SESSION['flash'] = 'Student status and login access updated.';
    }
    header('Location: /secondary_school/admin/manage_students.php'); exit;
}
$rows = $pdo->query('SELECT s.*, u.username, u.is_active AS account_active FROM students s LEFT JOIN users u ON u.student_record_id=s.id ORDER BY s.grade, s.section, s.last_name')->fetchAll();
page_start('Manage students');
?>
<div class="panel">
<p><a class="button-link" href="/secondary_school/admin/add_student.php">+ Add student</a></p>
<div class="tablewrap"><table><thead><tr><th>Student ID</th><th>Name</th><th>Grade/Section</th><th>Username</th><th>Enrollment & access</th><th>Save</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= e($r['student_id']) ?></td><td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td><td><?= (int)$r['grade'] ?> / <?= e($r['section']) ?></td><td><?= e($r['username']) ?></td><td>
<form method="post" class="inlineform"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="student_pk" value="<?= (int)$r['id'] ?>">
<select name="status"><?php foreach (['active','graduated','withdrawn','suspended'] as $s): ?><option value="<?= $s ?>" <?= $r['enrollment_status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
<label class="check"><input type="checkbox" name="account_active" value="1" <?= (int)$r['account_active']===1?'checked':'' ?>> Login enabled</label>
</td><td><button type="submit">Save</button></form></td></tr>
<?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="6">No students have been added yet.</td></tr><?php endif; ?>
</tbody></table></div>
<p class="muted">Set a student's enrollment status accurately. Disable login for students who should no longer access the system. Historical results are retained.</p>
</div>
<?php page_end(); ?>
