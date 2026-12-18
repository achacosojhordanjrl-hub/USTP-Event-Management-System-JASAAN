<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('STUDENT');

if (is_post()) {
    csrf_check();
    $text = post('report_text');
    if ($text === '') { flash('err', 'Please write your report.'); }
    else {
        try { send_student_report($u['id'], (int)post('event_id'), $text); flash('ok', 'Your anonymous report was sent to the event manager.'); }
        catch (RuntimeException $ex) { flash('err', $ex->getMessage()); }
    }
    redirect('student/reports.php');
}
$events = student_report_events($u['id']);
$reports = student_reports($u['id']);

render_header('Reports', 'student/reports.php');
?>
<div class="card">
  <h3>Send an anonymous report</h3>
  <p class="muted">Event managers see your message but never your name or School ID. You can only report events you registered for.</p>
  <?php if (!$events): ?>
    <p class="muted">Register for an approved event first.</p>
  <?php else: ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="field"><label>Event</label>
      <select name="event_id" required><?php foreach ($events as $ev): ?><option value="<?= (int)$ev['id'] ?>"><?= e($ev['event_name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Your report / concern</label><textarea name="report_text" required></textarea></div>
    <button class="btn" type="submit">Submit report</button>
  </form>
  <?php endif; ?>
</div>

<h3 style="margin:6px 0 10px">My submitted reports</h3>
<?php if (!$reports): ?><div class="card muted">You haven't submitted any reports yet.</div><?php endif; ?>
<?php foreach ($reports as $r): ?>
  <div class="card reportcard">
    <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
      <b><?= e($r['event_name']) ?></b>
      <span class="muted"><?= e(fmt_dt($r['created_at'], 'M d, Y')) ?> · <span class="badge <?= $r['report_status'] === 'REPLIED' ? 'ok' : 'warn' ?>"><?= e(ucfirst(strtolower($r['report_status']))) ?></span></span>
    </div>
    <p><?= nl2br(e($r['report_text'])) ?></p>
    <?php if ($r['manager_reply'] !== ''): ?><div class="reply"><b>Manager reply:</b><br><?= nl2br(e($r['manager_reply'])) ?></div><?php endif; ?>
  </div>
<?php endforeach; ?>
<?php render_footer();
