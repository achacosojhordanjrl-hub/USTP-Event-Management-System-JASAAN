<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('STUDENT');

if (is_post()) {
    csrf_check();
    try {
        register_approved_event((int)post('event_id'), $u['id']);
        flash('ok', 'You are registered! Open "View QR" to get your attendance QR code.');
    } catch (RuntimeException $ex) {
        flash('err', $ex->getMessage());
    }
    redirect('student/events.php');
}

$events = student_approved_events($u['id']);
$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $events = array_values(array_filter($events, function ($e) use ($search) {
        return stripos($e['event_name'] . ' ' . $e['venue'] . ' ' . $e['description'], $search) !== false;
    }));
}

render_header('Events', 'student/events.php', '<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>');
?>
<form class="toolbar" method="get">
  <div><label>Search events</label><input name="q" value="<?= e($search) ?>" placeholder="Name, venue, description"></div>
  <button class="btn navy" type="submit">Search</button>
</form>

<?php if (!$events): ?><div class="card muted">No approved events are available for your program right now.</div><?php endif; ?>
<div class="events">
<?php foreach ($events as $i => $ev): ?>
  <div class="event" style="animation-delay:<?= min($i, 8) * 0.05 ?>s">
    <div class="img"><?php if ($ev['has_image']): ?><img src="<?= e(url('event_image.php?id=' . (int)$ev['id'])) ?>" alt=""><?php endif; ?></div>
    <div class="body">
      <span class="pill"><?= e(audience($ev['target_program'])) ?></span>
      <h3><?= e($ev['event_name']) ?></h3>
      <div class="meta">📅 <?= e(fmt_range($ev['event_datetime'], $ev['event_end_datetime'])) ?></div>
      <div class="meta">📍 <?= e($ev['venue']) ?></div>
      <div class="desc"><?= e($ev['description']) ?></div>
      <div class="actions">
        <?php if ($ev['registration_id']): ?>
          <button class="btn navy sm" type="button" data-qr="<?= e(registration_qr_payload((int)$ev['registration_id'])) ?>" data-title="<?= e($ev['event_name']) ?>">View QR</button>
          <span class="badge ok" style="align-self:center">Registered</span>
        <?php else: ?>
          <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="event_id" value="<?= (int)$ev['id'] ?>">
            <button class="btn sm" type="submit">Register</button></form>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>

<div class="modal" id="qrmodal"><div class="box">
  <h3 id="qrtitle">Attendance QR</h3>
  <div id="qrbox"></div>
  <p class="muted">Show this QR code to the event manager at the entrance.</p>
  <button class="btn navy sm" type="button" data-close>Close</button>
</div></div>
<script>
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-qr]');
  if (!b) return;
  document.getElementById('qrtitle').textContent = b.getAttribute('data-title');
  var box = document.getElementById('qrbox'); box.innerHTML = '';
  if (window.QRCode) {
    new QRCode(box, { text: b.getAttribute('data-qr'), width: 220, height: 220, correctLevel: QRCode.CorrectLevel.M });
  } else {
    box.textContent = b.getAttribute('data-qr'); // offline fallback: show the code text
  }
  document.getElementById('qrmodal').classList.add('open');
});
</script>
<?php render_footer();
