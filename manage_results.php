<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('director'); require_password_changed();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'subject') {
        $name = trim((string)($_POST['subject_name'] ?? ''));
        $grade = (int)($_POST['grade'] ?? 0);
        if ($name === '' || !in_array($grade,[9,10,11,12],true)) $error = 'Enter a subject name and valid grade.';
        else {
            try {
                $stmt = $pdo->prepare('INSERT INTO subjects (subject_name, grade) VALUES (?, ?)');
                $stmt->execute([$name,$grade]);
                $_SESSION['flash']='Subject added.';
                header('Location: /secondary_school/admin/manage_results.php'); exit;
            } catch (PDOException $e) {
                if ($e->getCode()==='23000') $error='That subject already exists for this grade.';
                else throw $e;
            }
        }
    } elseif ($action === 'result') {
        $studentPk=(int)($_POST['student_record_id']??0);
        $yearId=(int)($_POST['academic_year_id']??0);
        $subjectId=(int)($_POST['subject_id']??0);
        $score=filter_var($_POST['score']??null,FILTER_VALIDATE_FLOAT);
        $check=$pdo->prepare('SELECT grade FROM students WHERE id=?');
        $check->execute([$studentPk]); $studentGrade=$check->fetchColumn();
        $check=$pdo->prepare('SELECT grade FROM subjects WHERE id=?');
        $check->execute([$subjectId]); $subjectGrade=$check->fetchColumn();
        if ($studentGrade===false || $subjectGrade===false || (int)$studentGrade!==(int)$subjectGrade || !$yearId || $score===false || $score<0 || $score>100) {
            $error='Check student, academic year, matching grade/subject, and score from 0 to 100.';
        } else {
            try {
                $stmt=$pdo->prepare('INSERT INTO results (student_record_id, academic_year_id, subject_id, score) VALUES (?,?,?,?)');
                $stmt->execute([$studentPk,$yearId,$subjectId,$score]);
                $_SESSION['flash']='Result saved.';
                header('Location: /secondary_school/admin/manage_results.php'); exit;
            } catch (PDOException $e) {
                if ($e->getCode()==='23000') $error='A result for this student, year and subject already exists.';
                else throw $e;
            }
        }
    }
}
$students=$pdo->query("SELECT id, student_id, first_name, last_name, grade FROM students ORDER BY grade, last_name")->fetchAll();
$years=$pdo->query('SELECT id, year_name FROM academic_years ORDER BY id DESC')->fetchAll();
$subjects=$pdo->query('SELECT id, subject_name, grade FROM subjects ORDER BY grade, subject_name')->fetchAll();
$recent=$pdo->query('SELECT r.id, s.student_id, s.first_name, s.last_name, y.year_name, sub.subject_name, r.score FROM results r JOIN students s ON s.id=r.student_record_id JOIN academic_years y ON y.id=r.academic_year_id JOIN subjects sub ON sub.id=r.subject_id ORDER BY r.id DESC LIMIT 100')->fetchAll();
page_start('Manage subjects and results');
if ($error) echo '<div class="error">' . e($error) . '</div>';
?>
<div class="panel"><h2>Add subject</h2><form method="post" class="inlineform"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="subject"><label>Subject name<input name="subject_name" required maxlength="100" placeholder="e.g. Mathematics"></label><label>Grade<select name="grade" required><?php foreach([9,10,11,12] as $g): ?><option value="<?= $g ?>">Grade <?= $g ?></option><?php endforeach; ?></select></label><button type="submit">Add subject</button></form></div>
<div class="panel"><h2>Enter result</h2>
<?php if (!$students || !$years || !$subjects): ?><p>Add students, academic years and subjects before entering results.</p><?php else: ?>
<form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="result"><div class="formgrid">
<label>Student<select name="student_record_id" required><option value="">Choose student</option><?php foreach($students as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['student_id'].' — '.$s['first_name'].' '.$s['last_name'].' (Grade '.$s['grade'].')') ?></option><?php endforeach; ?></select></label>
<label>Academic year<select name="academic_year_id" required><option value="">Choose year</option><?php foreach($years as $y): ?><option value="<?= (int)$y['id'] ?>"><?= e($y['year_name']) ?></option><?php endforeach; ?></select></label>
<label>Subject<select name="subject_id" required><option value="">Choose subject</option><?php foreach($subjects as $s): ?><option value="<?= (int)$s['id'] ?>">Grade <?= (int)$s['grade'] ?> — <?= e($s['subject_name']) ?></option><?php endforeach; ?></select></label>
<label>Score (0–100)<input type="number" name="score" required min="0" max="100" step="0.01"></label>
</div><p class="muted">Select a subject that matches the student's grade. To change a mark already entered, use a controlled update process rather than creating a duplicate.</p><button type="submit">Save result</button></form><?php endif; ?></div>
<div class="panel"><h2>Recent results</h2><div class="tablewrap"><table><thead><tr><th>Student ID</th><th>Student</th><th>Year</th><th>Subject</th><th>Score</th></tr></thead><tbody><?php foreach($recent as $r): ?><tr><td><?= e($r['student_id']) ?></td><td><?= e($r['first_name'].' '.$r['last_name']) ?></td><td><?= e($r['year_name']) ?></td><td><?= e($r['subject_name']) ?></td><td><?= e((string)$r['score']) ?></td></tr><?php endforeach; ?><?php if(!$recent): ?><tr><td colspan="5">No results entered yet.</td></tr><?php endif; ?></tbody></table></div></div>
<?php page_end(); ?>
