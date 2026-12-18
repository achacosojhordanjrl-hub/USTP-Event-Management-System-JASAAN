<?php
require __DIR__ . '/includes/bootstrap.php';
if (current_user()) { redirect(HOME[current_user()['role']]); }

$error = '';
$email = '';
if (is_post()) {
    csrf_check();
    $email = post('email');
    $pw = $_POST['password'] ?? '';
    if ($email === '' || $pw === '') {
        $error = 'Please enter your email / School ID and password.';
    } else {
        try {
            $u = db_login($email, $pw);
            if ($u === null) {
                $error = 'Invalid email or password.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user'] = $u;
                redirect(HOME[$u['role']]);
            }
        } catch (RuntimeException $ex) {
            $error = $ex->getMessage();
        } catch (PDOException $ex) {
            $error = 'Cannot reach the database. Check includes/config.php and that MySQL is running.';
        }
    }
}
render_header('Log in');
?>
<div class="authcard">
  <img class="logo" src="<?= e(url('assets/img/ustp_logo.png')) ?>" alt="USTP Jasaan">
  <h2>Event Management System</h2>
  <p class="sub">Sign in with your email or School ID</p>
  <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
  <form method="post" autocomplete="on">
    <?= csrf_field() ?>
    <div class="field"><label for="email">Email / School ID</label>
      <input id="email" name="email" value="<?= e($email) ?>" required autofocus></div>
    <div class="field"><label for="password">Password</label>
      <div class="pwwrap"><input id="password" type="password" name="password" data-pw required>
      <button type="button" data-toggle-pw>Show</button></div></div>
    <button class="btn" type="submit">LOG IN</button>
  </form>
  <p class="alt">New student? <a href="<?= e(url('register.php')) ?>">Create an account</a></p>
</div>
<?php render_footer();
