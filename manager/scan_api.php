<?php
// JSON endpoint used by the scanner page.
require __DIR__ . '/../includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
$u = current_user();
if (!$u || $u['role'] !== 'EVENT_MANAGER') { http_response_code(403); echo json_encode(['ok' => false, 'error' => 'Not signed in as an event manager.']); exit; }
if (!is_post()) { http_response_code(405); echo json_encode(['ok' => false, 'error' => 'POST only.']); exit; }
csrf_check();
try {
    $d = record_attendance_qr(post('payload'), $u['id']);
    $photo = null;
    if (!empty($d['profile_picture'])) {
        $info = @getimagesizefromstring($d['profile_picture']);
        $photo = 'data:' . ($info['mime'] ?? 'image/png') . ';base64,' . base64_encode($d['profile_picture']);
    }
    echo json_encode(['ok' => true, 'student_id' => $d['student_id'], 'name' => $d['name'], 'program' => $d['program'],
                      'section' => $d['section'], 'event' => $d['event_name'], 'photo' => $photo]);
} catch (RuntimeException $ex) {
    echo json_encode(['ok' => false, 'error' => $ex->getMessage()]);
} catch (PDOException $ex) {
    echo json_encode(['ok' => false, 'error' => 'Database error. Please try again.']);
}
