<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('director'); require_password_changed();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $year = trim((string)($_POST['year_name'] ?? ''));
        if ($year === '' || strlen($year) > 30) $error = 'Enter an academic year (maximum 30 characters).';
        else {
            try {
                $stmt = $pdo->prepare('INSERT INTO academic_years (year_name, is_current) VALUES (?, 0)');
                $stmt->execute([$year]);
                $_SESSION['flash'] = 'Academic year added.';
                header('Location: /secondary_school/admin/manage_years.php'); exit;
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') $error = 'That academic year already exists.';
                else throw $e;
            }
        }
    } elseif ($action === 'current') {
        $yearId = (int)($_POST['year_id'] ?? 0);
        $stmt = $pdo->prepare('SELECT id FROM academic_years WHERE id=?');
        $stmt->execute([$yearId]);
        if (!$stmt->fetchColumn()) $error = 'Academic year not found.';
        else {
            $pdo->beginTransaction();
            $pdo->exec('UPDATE academic_years SET is_current=0');
            $stmt = $pdo->prepare('UPDATE academic_years SET is_current=1 WHERE id=?');
            $stmt->execute([$yearId]);
            $pdo->commit();
            $_SESSION['flash'] = 'Current academic year updated.';
            header('Location: /secondary_school/admin/manage_years.php'); exit;
        }
    }
}
$years = $pdo->query('SELECT * FROM academic_years ORDER BY id DESC')->fetchAll();
page_start('Manage academic years');
if ($error) echo '<div class="error">' . e($error) . '</div>';
?>
<div class="panel"><h2>Add academic year</h2><form method="post" class="inlineform"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add"><label>Year name<input name="year_name" required placeholder="e.g. 2027/2028" maxlength="30"></label><button type="submit">Add year</button></form></div>
<div class="panel"><h2>Choose current year</h2><div class="tablewrap"><table><thead><tr><th>Academic year</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach ($years as $y): ?><tr><td><?= e($y['year_name']) ?></td><td><?= (int)$y['is_current']===1?'Current':'Previous / upcoming' ?></td><td><?php if (!(int)$y['is_current']): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="current"><input type="hidden" name="year_id" value="<?= (int)$y['id'] ?>"><button type="submit">Set current</button></form><?php else: ?>—<?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><p class="muted">Set only the year your school is currently using. Confirm the year before opening annual registration.</p></div>
<?php page_end(); ?>
