<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('STUDENT');
$p = student_profile($u['id']);
$events = student_approved_events($u['id']);
$now = new DateTime();
$upcoming = array_values(array_filter($events, function ($e) use ($now) {
    return new DateTime($e['event_end_datetime'] ?: $e['event_datetime']) >= $now;
}));
$upcoming = array_slice($upcoming, 0, 3);

render_header('Dashboard', 'student/dashboard.php');
?>
<div class="grid g3">
  <div class="card stat"><b><?= student_registered_count($u['id']) ?></b><span>Registered events</span></div>
  <div class="card stat"><b><?= student_active_event_count($u['id']) ?></b><span>Active events</span></div>
  <div class="card stat"><b><?= student_report_count($u['id']) ?></b><span>Reports submitted</span></div>
</div>

<div class="grid g2">
  <div class="card">
    <h3>Welcome, <?= e($p['first_name']) ?>!</h3>
    <p class="muted"><?= e($p['student_id']) ?> · <?= e($p['program']) ?> <?= e($p['section']) ?></p>
    <div style="display:flex;gap:16px;align-items:center;margin-top:10px">
      <img class="avatar" src="<?= e(url('student/picture.php')) ?>?t=<?= time() ?>" alt="Profile picture">
      <div><a class="btn navy sm" href="<?= e(url('student/profile.php')) ?>">Edit profile</a></div>
    </div>
  </div>
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center">
      <h3>Upcoming events</h3><a href="<?= e(url('student/events.php')) ?>">View all</a>
    </div>
    <?php if (!$upcoming): ?><p class="muted">No upcoming approved events for your program yet.</p><?php endif; ?>
    <?php foreach ($upcoming as $ev): ?>
      <div style="padding:10px 0;border-bottom:1px solid #eee">
        <b><?= e($ev['event_name']) ?></b>
        <div class="muted"><?= e(fmt_range($ev['event_datetime'], $ev['event_end_datetime'])) ?> · <?= e($ev['venue']) ?></div>
        <?= $ev['registration_id'] ? '<span class="badge ok">Registered</span>' : '' ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php render_footer();
