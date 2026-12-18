<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) { redirect(HOME[current_user()['role']]); }

$v = ['student_id' => '', 'first' => '', 'middle' => '', 'last' => '', 'ext' => '', 'age' => '', 'birth' => '',
      'sex' => 'MALE', 'address' => '', 'program' => 'BSIT', 'section' => '1A'];
$error = '';
if (is_post()) {
    csrf_check();
    foreach ($v as $k => $_) { $v[$k] = post($k); }
    $pw = $_POST['password'] ?? '';
    $pw2 = $_POST['password2'] ?? '';
    $birth = null;
    if ($v['birth'] !== '') {
        $d = DateTime::createFromFormat('!Y-m-d', $v['birth']);
        if ($d && $d->format('Y-m-d') === $v['birth']) { $birth = $v['birth']; }
    }
    if (!preg_match('/^\d{10}$/', $v['student_id'])) { $error = 'School ID must contain exactly 10 digits.'; }
    elseif ($v['first'] === '' || $v['last'] === '' || $v['age'] === '' || $v['birth'] === '' || $v['address'] === '' || $pw === '') { $error = 'Please complete all required fields.'; }
    elseif ($pw !== $pw2) { $error = 'Passwords do not match.'; }
    elseif (strlen($pw) < 6) { $error = 'Password must be at least 6 characters.'; }
    elseif (!ctype_digit($v['age'])) { $error = 'Age must be a valid number.'; }
    elseif ((int)$v['age'] < 15 || (int)$v['age'] > 100) { $error = 'Age must be between 15 and 100.'; }
    elseif ($birth === null) { $error = 'Birthdate is not a valid date.'; }
    elseif (!in_array($v['sex'], ['MALE', 'FEMALE'], true) || !in_array($v['program'], PROGRAMS, true) || !in_array($v['section'], SECTIONS, true)) { $error = 'Please choose a valid sex, program and section.'; }
    else {
        try {
            register_student($v['student_id'], $pw, $v['first'], $v['last'], $v['middle'], $v['ext'], (int)$v['age'], $birth, $v['sex'], $v['address'], $v['program'], $v['section']);
            flash('ok', 'Registration successful. You can now log in using your School ID and password.');
            redirect('login.php');
        } catch (PDOException $ex) {
            $error = ($ex->getCode() === '23000') ? 'This School ID is already registered.' : 'Registration failed. Please try again.';
        }
    }
}
render_header('Register');
?>
<div class="authcard wide">
  <img class="logo" src="<?= e(url('assets/img/ustp_logo.png')) ?>" alt="USTP Jasaan">
  <h2>Student Registration</h2>
  <p class="sub">Your 10-digit School ID is also your login.</p>
  <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="row">
      <div><label>School ID</label><input name="student_id" value="<?= e($v['student_id']) ?>" maxlength="10" inputmode="numeric" pattern="\d{10}" placeholder="e.g. 2025300058" required></div>
      <div><label>Password</label><div class="pwwrap"><input type="password" name="password" data-pw required><button type="button" data-toggle-pw>Show</button></div></div>
    </div>
    <div class="row">
      <div><label>First name</label><input name="first" value="<?= e($v['first']) ?>" required></div>
      <div><label>Check password</label><input type="password" name="password2" data-pw required></div>
    </div>
    <div class="row">
      <div><label>Middle name</label><input name="middle" value="<?= e($v['middle']) ?>"></div>
      <div><label>Last name</label><input name="last" value="<?= e($v['last']) ?>" required></div>
    </div>
    <div class="row">
      <div><label>Ext. (JR, SR, etc.)</label><input name="ext" value="<?= e($v['ext']) ?>" placeholder="e.g. JR."></div>
      <div><label>Birthdate</label><input type="date" name="birth" value="<?= e($v['birth']) ?>" required></div>
    </div>
    <div class="row">
      <div><label>Age</label><input name="age" value="<?= e($v['age']) ?>" maxlength="3" inputmode="numeric" required></div>
      <div><label>Sex</label><select name="sex"><?= options(['MALE', 'FEMALE'], $v['sex']) ?></select></div>
    </div>
    <div class="field"><label>Address</label><input name="address" value="<?= e($v['address']) ?>" required></div>
    <div class="row">
      <div><label>Program</label><select name="program"><?= options(PROGRAMS, $v['program']) ?></select></div>
      <div><label>Section</label><select name="section"><?= options(SECTIONS, $v['section']) ?></select></div>
    </div>
    <button class="btn" type="submit">REGISTER</button>
  </form>
  <p class="alt"><a href="<?= e(url('login.php')) ?>">Back to login</a></p>
</div>
<?php render_footer();
