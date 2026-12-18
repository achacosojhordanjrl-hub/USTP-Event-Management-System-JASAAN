<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('EVENT_MANAGER');
if (is_post()) {
    csrf_check();
    $reply = post('reply');
    if ($reply === '') { flash('err', 'Please type a reply first.'); }
    else {
        try { reply_report((int)post('report_id'), $u['id'], $reply); flash('ok', 'Reply sent.'); }
        catch (RuntimeException $ex) { flash('err', $ex->getMessage()); }
    }
    redirect('manager/reports.php');
}
$reports = manager_reports($u['id']);
render_header('Reports', 'manager/reports.php');
?>
<p class="muted">Reports are anonymous: student names and IDs are never shown here.</p>
<?php if (!$reports): ?><div class="card muted">No reports for your events.</div><?php endif; ?>
<?php foreach ($reports as $r): ?>
<div class="card reportcard">
  <div style="display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap"><b><?= e($r['event_name']) ?></b><span class="muted"><?= e(fmt_dt($r['created_at'])) ?></span></div>
  <p><?= nl2br(e($r['report_text'])) ?></p>
  <?php if ($r['manager_reply'] !== ''): ?><div class="reply"><b>Your reply:</b><br><?= nl2br(e($r['manager_reply'])) ?></div><?php endif; ?>
  <form method="post" style="margin-top:10px">
    <?= csrf_field() ?><input type="hidden" name="report_id" value="<?= (int)$r['id'] ?>">
    <textarea name="reply" placeholder="Write a reply…" style="min-height:60px"></textarea>
    <button class="btn navy sm" type="submit" style="margin-top:8px"><?= $r['manager_reply'] !== '' ? 'Update reply' : 'Send reply' ?></button>
  </form>
</div>
<?php endforeach; ?>
<?php render_footer();
