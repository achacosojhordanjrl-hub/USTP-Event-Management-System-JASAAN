<?php
// A student's own profile picture.
require __DIR__ . '/../includes/bootstrap.php';
$u = require_role('STUDENT');
$r = row('SELECT profile_picture FROM Student WHERE id=?', [$u['id']]);
if (!$r || $r['profile_picture'] === null) {
    header('Location: ' . url('assets/img/ustp_logo.png'));
    exit;
}
send_image($r['profile_picture']);
