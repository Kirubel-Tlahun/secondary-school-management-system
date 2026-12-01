<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('student'); require_password_changed();
$studentPk=current_student_id($pdo);
$stmt=$pdo->prepare('SELECT y.year_name, s.subject_name, s.grade, r.score FROM results r JOIN academic_years y ON y.id=r.academic_year_id JOIN subjects s ON s.id=r.subject_id WHERE r.student_record_id=? ORDER BY y.id DESC, s.grade, s.subject_name');
$stmt->execute([$studentPk]); $results=$stmt->fetchAll();
page_start('My academic results');
?>
<div class="panel"><p>Only your own results are displayed here. Contact the director if you believe a result is incorrect.</p><div class="tablewrap"><table><thead><tr><th>Academic year</th><th>Grade</th><th>Subject</th><th>Score</th></tr></thead><tbody><?php foreach($results as $r): ?><tr><td><?= e($r['year_name']) ?></td><td><?= (int)$r['grade'] ?></td><td><?= e($r['subject_name']) ?></td><td><?= e((string)$r['score']) ?></td></tr><?php endforeach; ?><?php if(!$results): ?><tr><td colspan="4">No results are available yet.</td></tr><?php endif; ?></tbody></table></div><p><a href="/secondary_school/student/dashboard.php">Back to dashboard</a></p></div>
<?php page_end(); ?>
