<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('SCHOOL_ADMIN');

if (is_post()) {
    csrf_check();
    $status = post('decision') === 'approve' ? 'APPROVED' : 'DISAPPROVED';
    $msg = post('message');
    if ($status === 'DISAPPROVED' && $msg === '') {
        flash('err', 'Enter the reason for disapproval before continuing.');
    } else {
        try {
            decide_event((int)post('event_id'), $status, $msg);
            flash('ok', 'Event ' . strtolower($status) . '.');
        } catch (RuntimeException $ex) { flash('err', $ex->getMessage()); }
    }
    redirect('school/events.php' . (post('filter') !== '' ? '?filter=' . urlencode(post('filter')) : ''));
}

$filter = strtoupper($_GET['filter'] ?? 'ALL');
if (!in_array($filter, ['ALL', 'PENDING', 'APPROVED', 'DISAPPROVED'], true)) { $filter = 'ALL'; }
$events = school_events($filter);

function render_school_list(array $events, string $filter): void {
    if (!$events) { echo '<div class="card muted">No events found.</div>'; return; }
    echo '<div class="events">';
    foreach ($events as $i => $ev) {
        $pending = $ev['approval_status'] === 'PENDING';
        ?>
        <div class="event">
          <div class="img"><?php if ($ev['has_image']): ?><img src="<?= e(url('event_image.php?id=' . (int)$ev['id'])) ?>" alt=""><?php endif; ?></div>
          <div class="body">
            <div><?= status_badge($ev['approval_status']) ?> <span class="pill"><?= e(audience($ev['target_program'])) ?></span></div>
            <h3><?= e($ev['event_name']) ?></h3>
            <div class="meta">📅 <?= e(fmt_range($ev['event_datetime'], $ev['event_end_datetime'])) ?></div>
            <div class="meta">📍 <?= e($ev['venue']) ?> · by <?= e($ev['manager_email']) ?></div>
            <div class="desc" style="max-height:none"><?= nl2br(e($ev['description'])) ?></div>
            <?php if ($ev['school_admin_message'] !== ''): ?><div class="reply"><b>Message:</b> <?= e($ev['school_admin_message']) ?></div><?php endif; ?>
            <form method="post" style="margin-top:8px">
              <?= csrf_field() ?><input type="hidden" name="event_id" value="<?= (int)$ev['id'] ?>"><input type="hidden" name="filter" value="<?= e($filter === 'ALL' ? '' : $filter) ?>">
              <textarea name="message" placeholder="Message to the manager (required when disapproving)" style="min-height:56px"><?= $pending ? '' : e($ev['school_admin_message']) ?></textarea>
              <div class="actions" style="margin-top:8px">
                <button class="btn green sm" name="decision" value="approve" type="submit">Approve</button>
                <button class="btn red sm" name="decision" value="disapprove" type="submit">Disapprove</button>
              </div>
            </form>
          </div>
        </div>
        <?php
    }
    echo '</div>';
}

// Fragment mode: used by the 4-second auto refresh.
if (isset($_GET['fragment'])) { render_school_list($events, $filter); exit; }

render_header('Event Approvals', 'school/events.php');
?>
<div class="toolbar">
  <?php foreach (['ALL' => 'All', 'PENDING' => 'Pending', 'APPROVED' => 'Approved', 'DISAPPROVED' => 'Disapproved'] as $k => $label): ?>
    <a class="btn sm <?= $filter === $k ? 'navy' : 'out' ?>" href="?filter=<?= e($k) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div>
<div id="list"><?php render_school_list($events, $filter); ?></div>
<script>
// Check for new/updated events every 4 seconds, but never while the admin is typing.
setInterval(function () {
  var a = document.activeElement, list = document.getElementById('list');
  if (a && (a.tagName === 'TEXTAREA') && list.contains(a)) return;
  var typing = Array.prototype.some.call(list.querySelectorAll('textarea'), function (t) { return t.value !== t.defaultValue; });
  if (typing || document.hidden) return;
  fetch('?filter=<?= e($filter) ?>&fragment=1', { credentials: 'same-origin' })
    .then(function (r) { return r.ok ? r.text() : null; })
    .then(function (html) { if (html !== null && html.indexOf('<!DOCTYPE') !== 0) list.innerHTML = html; });
}, 4000);
</script>
<?php render_footer();
