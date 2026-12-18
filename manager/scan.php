<?php
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('EVENT_MANAGER');
$recent = array_values(array_filter(manager_attendance($u['id']), function ($r) { return $r['status'] === 'Present'; }));
usort($recent, function ($a, $b) { return strcmp((string)$b['attended_at'], (string)$a['attended_at']); });
$recent = array_slice($recent, 0, 10);
render_header('Scan QR Attendance', 'manager/scan.php', '<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>');
?>
<div class="grid g2">
  <div class="card">
    <h3>Camera scanner</h3>
    <p class="muted">Point the camera at the student's QR code. (Cameras need HTTPS or <code>localhost</code>.)</p>
    <div id="reader"></div>
    <div style="margin-top:10px;display:flex;gap:8px">
      <button class="btn navy sm" id="startBtn" type="button">Start camera</button>
      <button class="btn out sm" id="stopBtn" type="button" style="display:none">Stop camera</button>
    </div>
    <hr style="border:0;border-top:1px solid #eee;margin:16px 0">
    <h3>Manual entry</h3>
    <p class="muted">Use this with a USB barcode/QR scanner or paste the QR text.</p>
    <form id="manualForm" class="toolbar" style="margin:0">
      <div><input id="manual" placeholder="USTP-JASAAN|REG|123" autocomplete="off"></div>
      <button class="btn sm" type="submit">Record</button>
    </form>
  </div>
  <div class="card">
    <h3>Result</h3>
    <div id="result" class="scanres"></div>
    <p id="placeholder" class="muted">Scan a QR code to record attendance.</p>
  </div>
</div>
<div class="card tablewrap">
  <h3 style="margin-bottom:10px">Recently recorded (<a href="<?= e(url('manager/attendance.php')) ?>">full attendance</a>)</h3>
  <table><tr><th>Student ID</th><th>Name</th><th>Program</th><th>Section</th><th>Event</th><th>Time</th></tr>
  <?php foreach ($recent as $r): ?>
    <tr><td><?= e($r['student_id']) ?></td><td><?= e($r['name']) ?></td><td><?= e($r['program']) ?></td><td><?= e($r['section']) ?></td><td><?= e($r['event_name']) ?></td><td><?= e(fmt_dt($r['attended_at'])) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$recent): ?><tr><td colspan="6" class="muted">No attendance recorded yet.</td></tr><?php endif; ?>
  </table>
</div>
<script>
(function () {
  var CSRF = <?= json_encode(csrf_token()) ?>;
  var API = <?= json_encode(url('manager/scan_api.php')) ?>;
  var result = document.getElementById('result'), placeholder = document.getElementById('placeholder');
  var scanner = null, busy = false, lastText = '', lastAt = 0;

  function show(cls, html) { placeholder.style.display = 'none'; result.className = 'scanres ' + cls; result.innerHTML = html; }
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; }

  function submit(text) {
    if (busy) return; busy = true;
    var body = new URLSearchParams(); body.set('payload', text); body.set('csrf', CSRF);
    fetch(API, { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-CSRF-Token': CSRF } })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (d.ok) {
          show('ok', (d.photo ? '<img src="' + d.photo + '" alt="">' : '') +
            '<div><b>✔ Attendance recorded</b><br>' + esc(d.name) + '<br>' + esc(d.student_id) + ' · ' + esc(d.program) + ' ' + esc(d.section) + '<br><span class="muted">' + esc(d.event) + '</span></div>');
        } else { show('err', '✖ ' + esc(d.error)); }
      })
      .catch(function () { show('err', '✖ Could not reach the server.'); })
      .then(function () { setTimeout(function () { busy = false; }, 1200); });
  }

  document.getElementById('manualForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var t = document.getElementById('manual').value.trim();
    if (t) { submit(t); document.getElementById('manual').value = ''; }
  });

  document.getElementById('startBtn').addEventListener('click', function () {
    if (!window.Html5Qrcode) { show('err', '✖ The scanner library could not load (check your internet connection). Use manual entry instead.'); return; }
    scanner = new Html5Qrcode('reader');
    scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 240 }, function (text) {
      var now = Date.now();
      if (text === lastText && now - lastAt < 4000) return; // ignore repeat reads of the same code
      lastText = text; lastAt = now; submit(text);
    }, function () {}).then(function () {
      document.getElementById('startBtn').style.display = 'none';
      document.getElementById('stopBtn').style.display = '';
    }).catch(function (err) { show('err', '✖ Cannot start the camera: ' + esc(String(err))); });
  });
  document.getElementById('stopBtn').addEventListener('click', function () {
    if (scanner) scanner.stop().then(function () { scanner.clear(); document.getElementById('startBtn').style.display = ''; document.getElementById('stopBtn').style.display = 'none'; });
  });
})();
</script>
<?php render_footer();
