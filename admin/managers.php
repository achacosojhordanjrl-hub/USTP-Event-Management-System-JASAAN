<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('ADMIN');
const MIN_PASSWORD = 8;

if (is_post()) {
    csrf_check();
    try {
        switch (post('action')) {
            case 'create':
                $email = post('email'); $dept = post('department'); $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password2'] ?? '';
                if (!preg_match('/^[\w.+-]+@[\w-]+(\.[\w-]+)+$/', $email)) { throw new RuntimeException('Enter a valid email address.'); }
                if (!in_array($dept, DEPARTMENTS, true)) { throw new RuntimeException('Choose a department.'); }
                if (strlen($pw) < MIN_PASSWORD) { throw new RuntimeException('The password must be at least ' . MIN_PASSWORD . ' characters.'); }
                if ($pw !== $pw2) { throw new RuntimeException('Passwords do not match.'); }
                try { create_manager($email, $pw, $dept); }
                catch (PDOException $ex) { throw new RuntimeException($ex->getCode() === '23000' ? 'That email is already used by a manager account.' : 'Could not create the account.'); }
                flash('ok', 'Manager account created.');
                break;
            case 'enable': set_enabled('EventManager', (int)post('id'), true); flash('ok', 'Manager enabled.'); break;
            case 'disable': set_enabled('EventManager', (int)post('id'), false); flash('ok', 'Manager disabled.'); break;
            case 'password':
                $pw = $_POST['password'] ?? ''; $pw2 = $_POST['password2'] ?? '';
                if (strlen($pw) < MIN_PASSWORD) { throw new RuntimeException('The password must be at least ' . MIN_PASSWORD . ' characters.'); }
                if ($pw !== $pw2) { throw new RuntimeException('Passwords do not match.'); }
                reset_manager_password((int)post('id'), $pw);
                flash('ok', 'Password changed.');
                break;
        }
    } catch (RuntimeException $ex) { flash('err', $ex->getMessage()); }
    redirect('admin/managers.php');
}
$managers = manager_accounts();

render_header('Manager Accounts', 'admin/managers.php');
?>
<div class="card">
  <h3>Create manager account</h3>
  <form method="post" style="margin-top:12px">
    <?= csrf_field() ?><input type="hidden" name="action" value="create">
    <div class="row">
      <div><label>Email</label><input type="email" name="email" required></div>
      <div><label>Department / Program</label><select name="department"><?= options(DEPARTMENTS) ?></select></div>
    </div>
    <div class="row">
      <div><label>Password</label><input type="password" name="password" minlength="8" required><div class="hint">Use at least 8 characters</div></div>
      <div><label>Confirm password</label><input type="password" name="password2" required></div>
    </div>
    <button class="btn" type="submit">Create account</button>
  </form>
</div>
<div class="card tablewrap">
<table>
  <tr><th>Email</th><th>Department</th><th>Status</th><th>Actions</th></tr>
  <?php foreach ($managers as $m): $on = (int)$m['is_enabled'] === 1; ?>
  <tr>
    <td><?= e($m['email']) ?></td><td><?= e($m['department']) ?></td>
    <td><span class="badge <?= $on ? 'ok' : 'bad' ?>"><?= $on ? 'Active' : 'Disabled' ?></span></td>
    <td>
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
        <button class="btn sm <?= $on ? 'red' : 'green' ?>" name="action" value="<?= $on ? 'disable' : 'enable' ?>" type="submit"><?= $on ? 'Disable' : 'Enable' ?></button>
      </form>
      <details style="display:inline-block;margin-left:6px"><summary class="btn sm out" style="list-style:none;display:inline-block">Change password</summary>
        <form method="post" style="margin-top:8px;min-width:220px"><?= csrf_field() ?><input type="hidden" name="action" value="password"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
          <input type="password" name="password" placeholder="New password (min 8)" minlength="8" required style="margin-bottom:6px">
          <input type="password" name="password2" placeholder="Confirm password" required style="margin-bottom:6px">
          <button class="btn navy sm" type="submit">Save</button></form>
      </details>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$managers): ?><tr><td colspan="4" class="muted">No manager accounts yet.</td></tr><?php endif; ?>
</table>
</div>
<?php render_footer();
