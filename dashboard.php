<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('teacher');
require_password_changed();
$stmt = $pdo->prepare('SELECT t.* FROM teachers t JOIN users u ON u.teacher_record_id=t.id WHERE u.id=? AND u.role="teacher" AND u.is_active=1 LIMIT 1');
$stmt->execute([$_SESSION['user_id']]);
$teacher = $stmt->fetch();
if (!$teacher || $teacher['status'] !== 'active') {
    http_response_code(403);
    exit('Your teacher profile is inactive or not linked. Contact the director.');
}
page_start('Teacher dashboard');
?>
<div class="panel">
<h2>Welcome, <?= e($teacher['first_name'] . ' ' . $teacher['last_name']) ?></h2>
<p><strong>Teacher code:</strong> <?= e($teacher['teacher_code']) ?></p>
<p><strong>Qualification:</strong> <?= e($teacher['qualification'] ?? 'Not provided') ?></p>
<p><strong>Specialization:</strong> <?= e($teacher['specialization'] ?? 'Not provided') ?></p>
<p class="muted">Your teacher account is active. Subject/class assignments and attendance tools will be added in the next Phase 1 steps.</p>
</div>
<?php page_end(); ?>
