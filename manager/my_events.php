<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('EVENT_MANAGER');
$events = manager_events($u['id']);
render_header('My Posted Events', 'manager/my_events.php');
?>
<div class="card tablewrap">
<table>
  <tr><th>ID</th><th>Event</th><th>Program</th><th>Date &amp; Time</th><th>Venue</th><th>Status</th><th>School Admin Message</th></tr>
  <?php foreach ($events as $ev): ?>
  <tr>
    <td><?= (int)$ev['id'] ?></td><td><?= e($ev['event_name']) ?></td><td><?= e(audience($ev['target_program'])) ?></td>
    <td><?= e(fmt_range($ev['event_datetime'], $ev['event_end_datetime'])) ?></td><td><?= e($ev['venue']) ?></td>
    <td><?= status_badge($ev['approval_status']) ?></td><td><?= e($ev['school_admin_message']) ?></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$events): ?><tr><td colspan="7" class="muted">You have not posted any events yet.</td></tr><?php endif; ?>
</table>
</div>
<?php render_footer();
