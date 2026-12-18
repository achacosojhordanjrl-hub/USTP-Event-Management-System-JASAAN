<?php
// Serves an event's image. Students only see approved events open to their program; staff roles see all.
require __DIR__ . '/includes/bootstrap.php';
$u = current_user();
if (!$u) { http_response_code(403); exit; }
$id = (int)($_GET['id'] ?? 0);
if ($u['role'] === 'STUDENT') {
    $r = row("SELECT e.event_image FROM Events e JOIN Student s ON s.id=? WHERE e.id=? AND e.approval_status='APPROVED' AND (e.target_program='ALL' OR e.target_program=s.program)", [$u['id'], $id]);
} elseif ($u['role'] === 'EVENT_MANAGER') {
    $r = row('SELECT event_image FROM Events WHERE id=? AND manager_id=?', [$id, $u['id']]);
} else {
    $r = row('SELECT event_image FROM Events WHERE id=?', [$id]);
}
send_image($r ? $r['event_image'] : null);
