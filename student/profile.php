<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('STUDENT');

if (is_post()) {
    csrf_check();
    $action = post('action');
    try {
        if ($action === 'profile') {
            $d = ['first' => post('first'), 'middle' => post('middle'), 'last' => post('last'), 'ext' => post('ext'), 'age' => post('age'),
                  'address' => post('address'), 'sex' => post('sex'), 'birth' => post('birth'), 'section' => post('section'), 'program' => post('program')];
            $bd = DateTime::createFromFormat('!Y-m-d', $d['birth']);
            if ($d['first'] === '' || $d['last'] === '' || $d['address'] === '') { throw new RuntimeException('First name, last name and address are required.'); }
            if (!ctype_digit($d['age']) || (int)$d['age'] < 15 || (int)$d['age'] > 100) { throw new RuntimeException('Age must be between 15 and 100.'); }
            if (!$bd || $bd->format('Y-m-d') !== $d['birth']) { throw new RuntimeException('Birthdate is not a valid date.'); }
            if (!in_array($d['sex'], ['MALE', 'FEMALE'], true) || !in_array($d['program'], PROGRAMS, true) || !in_array($d['section'], SECTIONS, true)) { throw new RuntimeException('Please choose a valid sex, program and section.'); }
            update_profile($u['id'], $d);
            $_SESSION['user']['firstName'] = $d['first']; $_SESSION['user']['lastName'] = $d['last'];
            $_SESSION['user']['program'] = $d['program']; $_SESSION['user']['section'] = $d['section'];
            flash('ok', 'Profile updated.');
        } elseif ($action === 'picture') {
            save_picture($u['id'], read_uploaded_image('picture', 5 * 1048576));
            flash('ok', 'Profile picture updated.');
        } elseif ($action === 'password') {
            $cur = $_POST['current'] ?? ''; $new = $_POST['new'] ?? ''; $conf = $_POST['confirm'] ?? '';
            $r = row('SELECT password FROM Student WHERE id=?', [$u['id']]);
            if (!$r || !verify_password($cur, $r['password'])) { throw new RuntimeException('Current password is incorrect.'); }
            if (strlen($new) < 6) { throw new RuntimeException('Password must be at least 6 characters.'); }
            if ($new !== $conf) { throw new RuntimeException('New passwords do not match.'); }
            q('UPDATE Student SET password=? WHERE id=?', [hash_password($new), $u['id']]);
            flash('ok', 'Password changed.');
        }
    } catch (RuntimeException $ex) { flash('err', $ex->getMessage()); }
    redirect('student/profile.php');
}
$p = student_profile($u['id']);

render_header('Profile', 'student/profile.php');
?>
<div class="grid g2">
<div class="card">
  <h3>My profile</h3>
  <div style="display:flex;gap:16px;align-items:center;margin:12px 0">
    <img class="avatar" src="<?= e(url('student/picture.php')) ?>?t=<?= time() ?>" alt="Profile picture">
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?><input type="hidden" name="action" value="picture">
      <input type="file" name="picture" accept="image/png,image/jpeg" required>
      <div class="hint">JPG or PNG, up to 5MB. Managers see this photo when they scan your QR.</div>
      <button class="btn navy sm" type="submit" style="margin-top:8px">Upload picture</button>
    </form>
  </div>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="action" value="profile">
    <div class="field"><label>School ID</label><input value="<?= e($p['student_id']) ?>" disabled></div>
    <div class="row">
      <div><label>First name</label><input name="first" value="<?= e($p['first_name']) ?>" required></div>
      <div><label>Middle name</label><input name="middle" value="<?= e($p['middle_name']) ?>"></div>
    </div>
    <div class="row">
      <div><label>Last name</label><input name="last" value="<?= e($p['last_name']) ?>" required></div>
      <div><label>Ext.</label><input name="ext" value="<?= e($p['extension']) ?>"></div>
    </div>
    <div class="row">
      <div><label>Age</label><input name="age" value="<?= e($p['age']) ?>" inputmode="numeric" required></div>
      <div><label>Birthdate</label><input type="date" name="birth" value="<?= e($p['birthdate']) ?>" required></div>
    </div>
    <div class="row">
      <div><label>Sex</label><select name="sex"><?= options(['MALE', 'FEMALE'], $p['sex']) ?></select></div>
      <div><label>Program</label><select name="program"><?= options(PROGRAMS, $p['program']) ?></select></div>
    </div>
    <div class="row">
      <div><label>Section</label><select name="section"><?= options(SECTIONS, $p['section']) ?></select></div>
      <div><label>Address</label><input name="address" value="<?= e($p['address']) ?>" required></div>
    </div>
    <button class="btn" type="submit">Save changes</button>
  </form>
</div>
<div class="card">
  <h3>Change password</h3>
  <form method="post" style="margin-top:12px">
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <div class="field"><label>Current password</label><input type="password" name="current" required></div>
    <div class="field"><label>New password</label><input type="password" name="new" minlength="6" required></div>
    <div class="field"><label>Confirm new password</label><input type="password" name="confirm" required></div>
    <button class="btn navy" type="submit">Update password</button>
  </form>
</div>
</div>
<?php render_footer();
