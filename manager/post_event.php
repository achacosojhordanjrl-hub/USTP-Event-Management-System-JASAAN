<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('EVENT_MANAGER');
$ownProgram = program_of_department($u['department']);

$v = ['name' => '', 'target' => 'All Programs', 'sd' => '', 'ed' => '', 'st' => '', 'et' => '', 'venue' => '', 'desc' => ''];
if (is_post()) {
    csrf_check();
    $v = ['name' => post('name'), 'target' => post('target'), 'sd' => post('sd'), 'ed' => post('ed'), 'st' => post('st'), 'et' => post('et'), 'venue' => post('venue'), 'desc' => post('desc')];
    try {
        if ($v['name'] === '') { throw new RuntimeException('Event name is required.'); }
        foreach (['sd' => 'start date', 'ed' => 'end date', 'st' => 'start time', 'et' => 'end time'] as $k => $label) {
            if ($v[$k] === '') { throw new RuntimeException('Please enter the event ' . $label . '.'); }
        }
        if ($v['venue'] === '') { throw new RuntimeException('Please enter the venue.'); }
        if ($v['desc'] === '') { throw new RuntimeException('Please add a description.'); }
        $start = DateTime::createFromFormat('!Y-m-d H:i', $v['sd'] . ' ' . $v['st']);
        $end = DateTime::createFromFormat('!Y-m-d H:i', $v['ed'] . ' ' . $v['et']);
        if (!$start || !$end) { throw new RuntimeException('Date or time is not valid.'); }
        if ($end <= $start) { throw new RuntimeException('End date and time must be after the start date and time.'); }
        $target = $ownProgram !== null ? $ownProgram : ($v['target'] === 'All Programs' ? 'ALL' : $v['target']);
        if ($target !== 'ALL' && !in_array($target, PROGRAMS, true)) { throw new RuntimeException('Invalid audience.'); }
        $image = read_uploaded_image('image', 10 * 1048576);
        post_event($u['id'], $v['name'], $target, $start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'), $v['venue'], $v['desc'], $image);
        flash('ok', 'Event submitted. It stays PENDING until the School Admin approves it.');
        redirect('manager/my_events.php');
    } catch (RuntimeException $ex) { flash('err', $ex->getMessage()); }
}

render_header('Post Event', 'manager/post_event.php');
?>
<div class="card">
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="row">
      <div><label>Event name</label><input name="name" value="<?= e($v['name']) ?>" required></div>
      <div><label>What program should join?</label>
        <?php if ($ownProgram !== null): ?>
          <select disabled><option><?= e($ownProgram) ?></option></select>
          <div class="hint">Your department's events are limited to <?= e($ownProgram) ?>.</div>
        <?php else: ?>
          <select name="target"><?= options(array_merge(PROGRAMS, ['All Programs']), $v['target']) ?></select>
        <?php endif; ?>
      </div>
    </div>
    <div class="row">
      <div><label>Start date</label><input type="date" name="sd" value="<?= e($v['sd']) ?>" required></div>
      <div><label>End date</label><input type="date" name="ed" value="<?= e($v['ed']) ?>" required></div>
      <div><label>Start time</label><input type="time" name="st" value="<?= e($v['st']) ?>" required></div>
      <div><label>End time</label><input type="time" name="et" value="<?= e($v['et']) ?>" required></div>
    </div>
    <div class="field"><label>Venue</label><input name="venue" value="<?= e($v['venue']) ?>" required></div>
    <div class="field"><label>Description</label><textarea name="desc" required><?= e($v['desc']) ?></textarea></div>
    <div class="field"><label>Event image / logo</label><input type="file" name="image" accept="image/png,image/jpeg" required>
      <div class="hint">JPG or PNG, 10MB max.</div></div>
    <button class="btn" type="submit">Submit event for approval</button>
  </form>
</div>
<?php render_footer();
