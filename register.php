<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_role('student'); require_password_changed();
$studentPk=current_student_id($pdo);
$stmt=$pdo->prepare('SELECT * FROM students WHERE id=?'); $stmt->execute([$studentPk]); $student=$stmt->fetch();
$year=$pdo->query('SELECT id,year_name FROM academic_years WHERE is_current=1 LIMIT 1')->fetch();
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf();
 try {
  if (!$student || $student['enrollment_status']!=='active') throw new RuntimeException('Your enrollment is not active. Contact the Director.');
  if (!$year) throw new RuntimeException('The Director has not selected the current academic year.');
  $dob=trim($_POST['date_of_birth']??''); $sex=trim($_POST['sex']??''); $phone=trim($_POST['phone']??'');
  $guardian=trim($_POST['guardian_name']??''); $guardianPhone=trim($_POST['guardian_phone']??''); $address=trim($_POST['address']??'');
  $fayda=preg_replace('/\s+/', '', (string)($_POST['fayda_id']??''));
  if ($dob==='' || !in_array($sex,['Female','Male','Other'],true) || $phone==='' || $guardian==='' || $guardianPhone==='' || $address==='' || !preg_match('/^[0-9]{12}$/',$fayda)) throw new RuntimeException('Complete all required fields. Fayda ID must contain exactly 12 digits.');
  $front=save_private_image($_FILES['fayda_front']??[],'fayda_front');
  $back=save_private_image($_FILES['fayda_back']??[],'fayda_back');
  $photo=save_private_image($_FILES['profile_photo']??[],'profile');
  if ((!$front && empty($student['fayda_front_path'])) || (!$back && empty($student['fayda_back_path']))) throw new RuntimeException('Upload clear photos of both the front and back of your Fayda ID.');
  $stmt=$pdo->prepare('SELECT id FROM registrations WHERE student_record_id=? AND academic_year_id=?'); $stmt->execute([$studentPk,$year['id']]);
  $already=$stmt->fetchColumn();
  $pdo->beginTransaction();
  $stmt=$pdo->prepare('UPDATE students SET date_of_birth=?,sex=?,phone=?,guardian_name=?,guardian_phone=?,address=?,fayda_id_encrypted=?,fayda_id_last4=?,fayda_front_path=COALESCE(?,fayda_front_path),fayda_back_path=COALESCE(?,fayda_back_path),profile_photo_path=COALESCE(?,profile_photo_path),profile_submitted_at=NOW() WHERE id=?');
  $stmt->execute([$dob,$sex,$phone,$guardian,$guardianPhone,$address,encrypt_sensitive($fayda),substr($fayda,-4),$front,$back,$photo,$studentPk]);
  if (!$already) { $stmt=$pdo->prepare('INSERT INTO registrations (student_record_id,academic_year_id,grade,section) VALUES (?,?,?,?)'); $stmt->execute([$studentPk,$year['id'],$student['grade'],$student['section']]); }
  $pdo->commit(); $_SESSION['flash']=$already?'Your student information and Fayda documents have been updated.':'Registration submitted successfully for '.$year['year_name'].'.';
  header('Location: /secondary_school/student/dashboard.php'); exit;
 } catch (Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); $error=$e instanceof PDOException && $e->getCode()==='23000'?'You have already registered for this academic year.':$e->getMessage(); }
}
$stmt=$pdo->prepare('SELECT id FROM registrations WHERE student_record_id=? AND academic_year_id=?'); if($year){$stmt->execute([$studentPk,$year['id']]);$existing=$stmt->fetchColumn();}else{$existing=false;}
page_start('Student registration and Fayda verification'); if($error) echo '<div class="error">'.e($error).'</div>';
?>
<div class="panel"><p>Your Director-created Student ID is <strong><?=e($student['student_id'])?></strong>. Your name, grade and section are matched to your existing school record. Current year: <strong><?=e($year['year_name']??'Not configured')?></strong>.</p>
<?php if($student['enrollment_status']!=='active'): ?><p>Your enrollment is not active. Contact the Director.</p><?php else: ?>
<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
<div class="formgrid">
<label>Student ID (Director assigned)<input value="<?=e($student['student_id'])?>" disabled></label><label>Full name<input value="<?=e($student['first_name'].' '.$student['last_name'])?>" disabled></label>
<label>Grade<input value="<?= (int)$student['grade']?>" disabled></label><label>Section<input value="<?=e($student['section'])?>" disabled></label>
<label>Date of birth<input type="date" name="date_of_birth" required value="<?=e($student['date_of_birth']??'')?>"></label>
<label>Sex<select name="sex" required><option value="">Choose</option><?php foreach(['Female','Male','Other'] as $v):?><option <?=($student['sex']??'')===$v?'selected':''?>><?=$v?></option><?php endforeach;?></select></label>
<label>Student phone<input name="phone" required maxlength="30" value="<?=e($student['phone']??'')?>"></label><label>Parent/guardian name<input name="guardian_name" required value="<?=e($student['guardian_name']??'')?>"></label>
<label>Parent/guardian phone<input name="guardian_phone" required value="<?=e($student['guardian_phone']??'')?>"></label><label>Address<input name="address" required value="<?=e($student['address']??'')?>"></label>
<label>Fayda ID number (12 digits)<input name="fayda_id" inputmode="numeric" pattern="[0-9]{12}" maxlength="12" required placeholder="12 digits"></label>
<label>Profile photo (optional)<input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp"><small>JPG, PNG or WEBP; maximum 5 MB.</small></label>
<label>Fayda ID — Front photo<input type="file" name="fayda_front" accept="image/jpeg,image/png,image/webp" <?=empty($student['fayda_front_path'])?'required':''?>><small>Clear, readable photo; maximum 5 MB.</small></label>
<label>Fayda ID — Back photo<input type="file" name="fayda_back" accept="image/jpeg,image/png,image/webp" <?=empty($student['fayda_back_path'])?'required':''?>><small>Clear, readable photo; maximum 5 MB.</small></label>
</div><p class="muted">Your Fayda number is encrypted in the database. Only the Director can view your submitted documents. Upload only your own information.</p>
<button type="submit"><?=$existing?'Update information':'Submit registration'?></button></form><?php endif;?></div><p><a href="/secondary_school/student/dashboard.php">Back to dashboard</a></p>
<?php page_end(); ?>