<?php
// Common bootstrap: session, timezone, helpers, auth, CSRF, flash messages.
$__cfg = require __DIR__ . '/config.php';
date_default_timezone_set($__cfg['timezone']);
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
require_once __DIR__ . '/db.php';

const PROGRAMS = ['BSIT', 'BSNAME', 'BSTCM', 'BSMET', 'BSESM'];
const SECTIONS = ['1A', '1B', '1C', '2A', '2B', '2C', '3A', '3B', '3C', '4A', '4B', '4C'];
const DEPARTMENTS = ['BSIT', 'BSNAME', 'BSTCM', 'BSESM', 'BSMET', 'Registrar', 'Guidance', 'Student Affairs', 'Library', 'Other'];

function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** Web path of the project root (works in a sub-folder such as /ems_php). */
function base_url(): string {
    static $b = null;
    if ($b !== null) { return $b; }
    $root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $doc = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $b = ($doc !== '' && strpos($root, $doc) === 0) ? substr($root, strlen($doc)) : '';
    return rtrim($b, '/');
}
function url(string $path = ''): string { return base_url() . '/' . ltrim($path, '/'); }
function redirect(string $path): void { header('Location: ' . url($path)); exit; }

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function take_flash(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        exit('Invalid or expired form token. Go back, reload the page and try again.');
    }
}
function is_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function post(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) ? trim($v) : ''; }

/* ------------------------------ auth ------------------------------ */

const HOME = [
    'ADMIN' => 'admin/students.php',
    'SCHOOL_ADMIN' => 'school/events.php',
    'EVENT_MANAGER' => 'manager/post_event.php',
    'STUDENT' => 'student/dashboard.php',
];
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_role(string $role): array {
    $u = current_user();
    if (!$u) { redirect('login.php'); }
    if ($u['role'] !== $role) { redirect(HOME[$u['role']]); }
    return $u;
}
function logout_and_redirect(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    header('Location: ' . url('login.php'));
    exit;
}

/* --------------------------- formatting --------------------------- */

/** "Dec 10–12, 2026 | 8:00 AM–5:00 PM" (same shape as the Java student event card). */
function fmt_range(?string $start, ?string $end): string {
    if (!$start) { return ''; }
    $s = new DateTime($start);
    $x = new DateTime($end ?: $start);
    if ($s->format('Y-m-d') === $x->format('Y-m-d')) { $d = $s->format('M j, Y'); }
    elseif ($s->format('Y-m') === $x->format('Y-m')) { $d = $s->format('M j') . '–' . $x->format('j, Y'); }
    else { $d = $s->format('M j, Y') . '–' . $x->format('M j, Y'); }
    return $d . ' | ' . $s->format('g:i A') . '–' . $x->format('g:i A');
}
function fmt_dt(?string $v, string $f = 'M d, Y h:i A'): string { return $v ? (new DateTime($v))->format($f) : ''; }
function audience(string $t): string { return $t === 'ALL' ? 'All Programs' : $t; }
function program_of_department(?string $dept): ?string {
    foreach (PROGRAMS as $p) { if ($dept !== null && strcasecmp($p, $dept) === 0) { return $p; } }
    return null;
}
function status_badge(string $s): string {
    $s = strtoupper($s);
    $cls = $s === 'APPROVED' ? 'ok' : ($s === 'DISAPPROVED' ? 'bad' : 'warn');
    return '<span class="badge ' . $cls . '">' . e(ucfirst(strtolower($s))) . '</span>';
}
function options(array $list, ?string $selected = null): string {
    $o = '';
    foreach ($list as $v) { $o .= '<option value="' . e($v) . '"' . ($v === $selected ? ' selected' : '') . '>' . e($v) . '</option>'; }
    return $o;
}

/** Validate an uploaded JPG/PNG image; returns raw bytes or throws RuntimeException. */
function read_uploaded_image(string $field, int $maxBytes): string {
    $f = $_FILES[$field] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) { throw new RuntimeException('Please choose an image.'); }
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) { throw new RuntimeException('Image is too large (check upload_max_filesize / post_max_size in php.ini).'); }
    if ($f['error'] !== UPLOAD_ERR_OK) { throw new RuntimeException('Upload failed. Please try again.'); }
    if ($f['size'] > $maxBytes) { throw new RuntimeException('Image must be ' . intval($maxBytes / 1048576) . 'MB or smaller.'); }
    $bytes = file_get_contents($f['tmp_name']);
    $info = @getimagesizefromstring($bytes);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) { throw new RuntimeException('Only JPG or PNG images are allowed.'); }
    return $bytes;
}
function send_image(?string $bytes): void {
    if ($bytes === null || $bytes === '') { http_response_code(404); exit; }
    $info = @getimagesizefromstring($bytes);
    header('Content-Type: ' . ($info['mime'] ?? 'application/octet-stream'));
    header('Cache-Control: private, max-age=300');
    header('X-Content-Type-Options: nosniff');
    echo $bytes; exit;
}

/* ------------------------------ layout ------------------------------ */

function nav_for(string $role): array {
    switch ($role) {
        case 'STUDENT': return [['student/dashboard.php', 'Dashboard'], ['student/events.php', 'Events'], ['student/reports.php', 'Reports'], ['student/profile.php', 'Profile']];
        case 'EVENT_MANAGER': return [['manager/post_event.php', 'Post Event'], ['manager/my_events.php', 'My Posted Events'], ['manager/scan.php', 'Scan QR Attendance'], ['manager/attendance.php', 'Attendance'], ['manager/reports.php', 'Reports']];
        case 'SCHOOL_ADMIN': return [['school/events.php', 'Event Approvals']];
        case 'ADMIN': return [['admin/students.php', 'Registered Students'], ['admin/events.php', 'Approved Events'], ['admin/managers.php', 'Manager Accounts']];
    }
    return [];
}
function role_label(string $role): string {
    return ['STUDENT' => 'Student', 'EVENT_MANAGER' => 'Event Manager', 'SCHOOL_ADMIN' => 'School Admin', 'ADMIN' => 'Admin'][$role] ?? $role;
}

function render_header(string $title, string $active = '', string $extraHead = ''): void {
    $u = current_user();
    ?><!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | USTP Jasaan Event Manager</title>
<link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
<?= $extraHead ?>
</head><body class="<?= $u ? 'app' : 'guest' ?>">
<?php if ($u): ?>
<aside class="sidebar">
  <div class="brand"><img src="<?= e(url('assets/img/ustp_logo.png')) ?>" alt="USTP"><div><b>Event Manager</b><small>USTP Jasaan</small></div></div>
  <nav>
  <?php foreach (nav_for($u['role']) as $n): ?>
    <a href="<?= e(url($n[0])) ?>" class="<?= $n[0] === $active ? 'on' : '' ?>"><?= e($n[1]) ?></a>
  <?php endforeach; ?>
  </nav>
  <form method="post" action="<?= e(url('logout.php')) ?>" class="logout"><?= csrf_field() ?><button class="btn ghost" type="submit">Log out</button></form>
</aside>
<main class="content">
  <header class="topbar"><h1><?= e($title) ?></h1>
    <span class="who"><?= e(role_label($u['role'])) ?> · <?= e($u['role'] === 'STUDENT' ? trim($u['firstName'] . ' ' . $u['lastName']) : $u['email']) ?></span></header>
<?php else: ?>
<main class="guestwrap">
<?php endif;
    foreach (take_flash() as $f) { echo '<div class="flash ' . e($f[0]) . '">' . e($f[1]) . '</div>'; }
}

function render_footer(string $extraScripts = ''): void {
    echo '</main>';
    echo '<script src="' . e(url('assets/app.js')) . '"></script>';
    echo $extraScripts;
    echo '</body></html>';
}
