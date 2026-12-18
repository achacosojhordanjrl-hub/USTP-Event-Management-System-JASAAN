<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('EVENT_MANAGER');
$rows = manager_attendance($u['id']);
$eventFilter = trim($_GET['event'] ?? '');
$events = array_values(array_unique(array_column($rows, 'event_name')));
if ($eventFilter !== '') { $rows = array_values(array_filter($rows, function ($r) use ($eventFilter) { return $r['event_name'] === $eventFilter; })); }
$present = count(array_filter($rows, function ($r) { return $r['status'] === 'Present'; }));

render_header('Attendance', 'manager/attendance.php');
?>
<form class="toolbar" method="get">
  <div><label>Event</label><select name="event" onchange="this.form.submit()"><option value="">All events</option><?= options($events, $eventFilter) ?></select></div>
  <a class="btn navy sm" href="<?= e(url('manager/export.php?format=xlsx&event=' . urlencode($eventFilter))) ?>">Export XLSX</a>
  <a class="btn navy sm" href="<?= e(url('manager/export.php?format=pdf&event=' . urlencode($eventFilter))) ?>">Export PDF</a>
  <a class="btn out sm" href="<?= e(url('manager/export.php?format=csv&event=' . urlencode($eventFilter))) ?>">Export CSV</a>
</form>
<p class="muted"><?= (int)$present ?> present of <?= count($rows) ?> registered. Exports list present students only.</p>
<div class="card tablewrap">
<table>
  <tr><th>Student ID</th><th>Name</th><th>Program</th><th>Section</th><th>Event</th><th>Date &amp; Time</th><th>Status</th></tr>
  <?php foreach ($rows as $r): ?>
  <tr><td><?= e($r['student_id']) ?></td><td><?= e($r['name']) ?></td><td><?= e($r['program']) ?></td><td><?= e($r['section']) ?></td><td><?= e($r['event_name']) ?></td>
      <td><?= e(fmt_dt($r['attended_at'])) ?></td>
      <td><span class="badge <?= $r['status'] === 'Present' ? 'ok' : 'gray' ?>"><?= e($r['status']) ?></span></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="muted">No registrations for your events yet.</td></tr><?php endif; ?>
</table>
</div>
<?php render_footer();
