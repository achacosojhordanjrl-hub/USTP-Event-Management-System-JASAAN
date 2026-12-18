<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('ADMIN');
$events = admin_approved_events();
render_header('Approved Events', 'admin/events.php');
?>
<div class="card tablewrap">
<table>
  <tr><th>ID</th><th>Event</th><th>Program</th><th>Date &amp; Time</th><th>Venue</th><th>Department</th><th>Registered</th></tr>
  <?php foreach ($events as $ev): ?>
  <tr><td><?= (int)$ev['id'] ?></td><td><?= e($ev['event_name']) ?></td><td><?= e(audience($ev['target_program'])) ?></td>
      <td><?= e(fmt_range($ev['event_datetime'], $ev['event_end_datetime'])) ?></td><td><?= e($ev['venue']) ?></td><td><?= e($ev['department']) ?></td><td><?= (int)$ev['attendees'] ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$events): ?><tr><td colspan="7" class="muted">No approved events yet.</td></tr><?php endif; ?>
</table>
</div>
<?php render_footer();
