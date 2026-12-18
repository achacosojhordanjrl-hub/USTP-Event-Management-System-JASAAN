<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('ADMIN');

if (is_post()) {
    csrf_check();
    $id = (int)post('id');
    try {
        switch (post('action')) {
            case 'enable': set_enabled('Student', $id, true); flash('ok', 'Student account enabled.'); break;
            case 'disable': set_enabled('Student', $id, false); flash('ok', 'Student account disabled.'); break;
            case 'reset': reset_student_password($id); flash('ok', "Password reset to the student's School ID."); break;
        }
    } catch (RuntimeException $ex) { flash('err', $ex->getMessage()); }
    redirect('admin/students.php?' . http_build_query(['program' => post('program'), 'section' => post('section'), 'search' => post('search')]));
}
$program = $_GET['program'] ?? 'All Programs';
$section = $_GET['section'] ?? 'All Sections';
$search = $_GET['search'] ?? '';
$students = admin_students($program, $section, $search);

render_header('Registered Students', 'admin/students.php');
?>
<form class="toolbar" method="get">
  <div><label>Program</label><select name="program"><?= options(array_merge(['All Programs'], PROGRAMS), $program) ?></select></div>
  <div><label>Year / Section</label><select name="section"><?= options(array_merge(['All Sections', '1st Year', '2nd Year', '3rd Year', '4th Year'], SECTIONS), $section) ?></select></div>
  <div><label>Search</label><input name="search" value="<?= e($search) ?>" placeholder="School ID or name"></div>
  <button class="btn navy" type="submit">Filter</button>
</form>
<p class="muted"><?= count($students) ?> student(s)</p>
<div class="card tablewrap">
<table>
  <tr><th>Student ID</th><th>First</th><th>Last</th><th>Middle</th><th>Ext.</th><th>Age</th><th>Birthdate</th><th>Sex</th><th>Address</th><th>Section</th><th>Program</th><th>Status</th><th>Actions</th></tr>
  <?php foreach ($students as $s): $on = (int)$s['is_enabled'] === 1; ?>
  <tr>
    <td><?= e($s['student_id']) ?></td><td><?= e($s['first_name']) ?></td><td><?= e($s['last_name']) ?></td><td><?= e($s['middle_name']) ?></td><td><?= e($s['extension']) ?></td>
    <td><?= (int)$s['age'] ?></td><td><?= e($s['birthdate']) ?></td><td><?= e($s['sex']) ?></td><td><?= e($s['address']) ?></td><td><?= e($s['section']) ?></td><td><?= e($s['program']) ?></td>
    <td><span class="badge <?= $on ? 'ok' : 'bad' ?>"><?= $on ? 'Active' : 'Disabled' ?></span></td>
    <td style="white-space:nowrap">
      <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
        <input type="hidden" name="program" value="<?= e($program) ?>"><input type="hidden" name="section" value="<?= e($section) ?>"><input type="hidden" name="search" value="<?= e($search) ?>">
        <button class="btn sm <?= $on ? 'red' : 'green' ?>" name="action" value="<?= $on ? 'disable' : 'enable' ?>" type="submit"><?= $on ? 'Disable' : 'Enable' ?></button>
        <button class="btn sm out" name="action" value="reset" type="submit" data-confirm="Reset this student's password to their School ID?">Reset password</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$students): ?><tr><td colspan="13" class="muted">No students match your filters.</td></tr><?php endif; ?>
</table>
</div>
<?php render_footer();
