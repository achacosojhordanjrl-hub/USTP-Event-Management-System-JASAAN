<?php
// Data layer: PDO connection, schema compatibility, password hashing, queries.
// Table/column names and the PBKDF2 hash format are identical to the Java app,
// so both apps can share one eventmanagement2 database.

function app_config(): array {
    static $c = null;
    if ($c === null) { $c = require __DIR__ . '/config.php'; }
    return $c;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) { return $pdo; }
    $c = app_config();
    $dsn = 'mysql:host=' . $c['db_host'] . ';port=' . $c['db_port'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+08:00'"); // Asia/Manila, same as the JDBC serverTimezone
    if (empty($_SESSION['schema_ok'])) {
        ensure_compatibility($pdo);
        $_SESSION['schema_ok'] = true;
    }
    return $pdo;
}

/** Adds columns that older databases may lack (port of DB.ensureCompatibility). */
function ensure_compatibility(PDO $pdo): void {
    $want = [
        ['Events', 'event_image', 'LONGBLOB NULL'],
        ['Events', 'event_end_datetime', 'DATETIME NULL'],
        ['Events', 'approval_status', "VARCHAR(20) NOT NULL DEFAULT 'PENDING'"],
        ['Events', 'school_admin_message', 'TEXT NULL'],
        ['Events', 'target_program', "VARCHAR(20) NOT NULL DEFAULT 'ALL'"],
        ['Student', 'profile_picture', 'LONGBLOB NULL'],
        ['Student', 'is_enabled', 'TINYINT(1) NOT NULL DEFAULT 1'],
        ['EventManager', 'is_enabled', 'TINYINT(1) NOT NULL DEFAULT 1'],
        ['Admin', 'is_enabled', 'TINYINT(1) NOT NULL DEFAULT 1'],
        ['SchoolAdmin', 'is_enabled', 'TINYINT(1) NOT NULL DEFAULT 1'],
        ['Reports', 'manager_reply', 'TEXT NULL'],
        ['Reports', 'report_status', "VARCHAR(20) NOT NULL DEFAULT 'PENDING'"],
        ['Reports', 'replied_at', 'TIMESTAMP NULL'],
    ];
    $st = $pdo->query("SELECT LOWER(table_name) AS t, LOWER(column_name) AS c FROM information_schema.columns WHERE table_schema = DATABASE()");
    $have = [];
    foreach ($st->fetchAll() as $r) { $have[$r['t'] . '.' . $r['c']] = true; }
    foreach ($want as $w) {
        if (!isset($have[strtolower($w[0]) . '.' . strtolower($w[1])])) {
            $pdo->exec('ALTER TABLE `' . $w[0] . '` ADD COLUMN `' . $w[1] . '` ' . $w[2]);
        }
    }
    $pdo->exec("UPDATE Reports SET report_status = CASE WHEN manager_reply IS NOT NULL AND TRIM(manager_reply) <> '' THEN 'REPLIED' ELSE 'PENDING' END");
}

function q(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    foreach (array_values($params) as $i => $v) {
        if (is_int($v)) { $st->bindValue($i + 1, $v, PDO::PARAM_INT); }
        elseif ($v === null) { $st->bindValue($i + 1, null, PDO::PARAM_NULL); }
        else { $st->bindValue($i + 1, (string)$v, PDO::PARAM_STR); }
    }
    $st->execute();
    return $st;
}
function rows(string $sql, array $params = []): array { return q($sql, $params)->fetchAll(); }
function row(string $sql, array $params = []): ?array { $r = q($sql, $params)->fetch(); return $r === false ? null : $r; }
function scalar(string $sql, array $params = []): int { $r = q($sql, $params)->fetch(PDO::FETCH_NUM); return $r ? (int)$r[0] : 0; }
function blank_null($s): ?string { $s = trim((string)$s); return $s === '' ? null : $s; }

/* ------------------------------ passwords ------------------------------ */

function hash_password(string $p): string {
    $salt = random_bytes(16);
    $it = 160000;
    $h = hash_pbkdf2('sha256', $p, $salt, $it, 32, true);
    return 'PBKDF2$' . $it . '$' . base64_encode($salt) . '$' . base64_encode($h);
}

function verify_password(string $p, ?string $stored): bool {
    if ($stored === null) { return false; }
    if (strpos($stored, 'PBKDF2$') === 0) {
        $a = explode('$', $stored);
        if (count($a) !== 4) { return false; }
        $h = hash_pbkdf2('sha256', $p, base64_decode($a[2]), (int)$a[1], 32, true);
        return hash_equals($h, base64_decode($a[3]));
    }
    if (strpos($stored, 'SHA256$') === 0) {
        $a = explode('$', $stored);
        if (count($a) !== 3) { return false; }
        return hash_equals(hash('sha256', base64_decode($a[1]) . $p, true), base64_decode($a[2]));
    }
    return hash_equals($stored, $p); // legacy plaintext bootstrap passwords
}

/* -------------------------------- login -------------------------------- */

/** Returns a user array, null for bad credentials, or throws RuntimeException for disabled accounts. */
function db_login(string $email, string $password): ?array {
    $tables = [['Admin', 'ADMIN'], ['SchoolAdmin', 'SCHOOL_ADMIN'], ['EventManager', 'EVENT_MANAGER'], ['Student', 'STUDENT']];
    foreach ($tables as $t) {
        $r = row('SELECT * FROM ' . $t[0] . ' WHERE email = ? LIMIT 1', [$email]);
        if (!$r) { continue; }
        if ((int)$r['is_enabled'] !== 1) { throw new RuntimeException('This account is disabled. Contact the administrator.'); }
        $stored = $r['password'];
        if (!verify_password($password, $stored)) { return null; }
        if ($stored !== null && strpos($stored, 'SHA256$') !== 0 && strpos($stored, 'PBKDF2$') !== 0) {
            q('UPDATE ' . $t[0] . ' SET password = ? WHERE id = ?', [hash_password($password), (int)$r['id']]);
        }
        $u = ['id' => (int)$r['id'], 'email' => $email, 'role' => $t[1], 'studentId' => null, 'firstName' => null,
              'lastName' => null, 'program' => null, 'section' => null, 'department' => null];
        if ($t[1] === 'STUDENT') {
            $u['studentId'] = $r['student_id']; $u['firstName'] = $r['first_name']; $u['lastName'] = $r['last_name'];
            $u['program'] = $r['program']; $u['section'] = $r['section'];
        }
        if ($t[1] === 'EVENT_MANAGER') { $u['department'] = $r['department']; }
        return $u;
    }
    return null;
}

/* ------------------------------- students ------------------------------ */

function register_student(string $id, string $pw, string $first, string $last, string $middle, string $ext, int $age,
                          string $birth, string $sex, string $address, string $program, string $section): void {
    q('INSERT INTO Student(student_id,email,password,first_name,last_name,middle_name,extension,age,birthdate,sex,address,program,section,is_enabled) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,1)',
      [$id, $id, hash_password($pw), $first, $last, blank_null($middle), blank_null($ext), $age, $birth, $sex, $address, $program, $section]);
}

function student_profile(int $id): ?array {
    return row('SELECT first_name,last_name,middle_name,extension,age,address,sex,birthdate,section,program,student_id FROM Student WHERE id = ?', [$id]);
}

function update_profile(int $id, array $d): void {
    q('UPDATE Student SET first_name=?,middle_name=?,last_name=?,extension=?,age=?,address=?,sex=?,birthdate=?,section=?,program=? WHERE id=?',
      [$d['first'], blank_null($d['middle']), $d['last'], blank_null($d['ext']), (int)$d['age'], $d['address'], $d['sex'], $d['birth'], $d['section'], $d['program'], $id]);
}

function save_picture(int $id, string $bytes): void {
    $st = db()->prepare('UPDATE Student SET profile_picture = ? WHERE id = ?');
    $st->bindValue(1, $bytes, PDO::PARAM_LOB);
    $st->bindValue(2, $id, PDO::PARAM_INT);
    $st->execute();
}

function student_registered_count(int $id): int { return scalar('SELECT COUNT(*) FROM Registrations WHERE student_id = ?', [$id]); }
function student_report_count(int $id): int { return scalar('SELECT COUNT(*) FROM Reports WHERE student_id = ?', [$id]); }
function student_active_event_count(int $id): int {
    return scalar("SELECT COUNT(*) FROM Events e JOIN Student s ON s.id=? WHERE e.approval_status='APPROVED' AND COALESCE(e.event_end_datetime,e.event_datetime)>=NOW() AND (e.target_program='ALL' OR e.target_program=s.program)", [$id]);
}

/** Every approved event open to this student's program; registration_id is null when not registered. */
function student_approved_events(int $studentId): array {
    return rows("SELECT e.id,e.event_name,e.event_datetime,e.event_end_datetime,e.venue,e.target_program,e.description,
                        (e.event_image IS NOT NULL) AS has_image, r.id AS registration_id
                 FROM Events e JOIN Student s ON s.id=? LEFT JOIN Registrations r ON r.event_id=e.id AND r.student_id=s.id
                 WHERE e.approval_status='APPROVED' AND (e.target_program='ALL' OR e.target_program=s.program)
                 ORDER BY e.event_datetime ASC", [$studentId]);
}

function register_approved_event(int $eventId, int $studentId): int {
    $r = row('SELECT e.target_program,e.approval_status,s.program FROM Events e JOIN Student s ON s.id=? WHERE e.id=?', [$studentId, $eventId]);
    if (!$r) { throw new RuntimeException('Event or student was not found.'); }
    if (strcasecmp($r['approval_status'], 'APPROVED') !== 0) { throw new RuntimeException('Only approved events can be registered.'); }
    if (strcasecmp($r['target_program'], 'ALL') !== 0 && strcasecmp($r['target_program'], $r['program']) !== 0) {
        throw new RuntimeException('This event is not available for your program.');
    }
    $x = row('SELECT id FROM Registrations WHERE event_id=? AND student_id=?', [$eventId, $studentId]);
    if ($x) { return (int)$x['id']; }
    try {
        q('INSERT INTO Registrations(event_id,student_id) VALUES(?,?)', [$eventId, $studentId]);
        return (int)db()->lastInsertId();
    } catch (PDOException $e) {
        $x = row('SELECT id FROM Registrations WHERE event_id=? AND student_id=?', [$eventId, $studentId]);
        if ($x) { return (int)$x['id']; }
        throw $e;
    }
}

function registration_qr_payload(int $registrationId): string { return 'USTP-JASAAN|REG|' . $registrationId; }

function student_report_events(int $studentId): array {
    return rows("SELECT e.id,e.event_name FROM Registrations r JOIN Events e ON e.id=r.event_id WHERE r.student_id=? AND e.approval_status='APPROVED' ORDER BY e.event_datetime DESC", [$studentId]);
}
function send_student_report(int $studentId, int $eventId, string $text): void {
    $st = q("INSERT INTO Reports(event_id,student_id,report_text) SELECT e.id,?,? FROM Events e JOIN Registrations r ON r.event_id=e.id AND r.student_id=? WHERE e.id=? AND e.approval_status='APPROVED' LIMIT 1",
            [$studentId, $text, $studentId, $eventId]);
    if ($st->rowCount() !== 1) { throw new RuntimeException('Choose an event you have registered for.'); }
}
function student_reports(int $studentId): array {
    return rows("SELECT e.event_name,r.report_text,r.created_at,COALESCE(r.manager_reply,'') AS manager_reply,COALESCE(r.report_status,'PENDING') AS report_status FROM Reports r JOIN Events e ON e.id=r.event_id WHERE r.student_id=? ORDER BY r.created_at DESC", [$studentId]);
}

/* -------------------------------- events -------------------------------- */

function post_event(int $manager, string $name, string $target, string $start, string $end, string $venue, string $desc, string $image): int {
    $st = db()->prepare("INSERT INTO Events(manager_id,event_name,target_program,event_datetime,event_end_datetime,venue,description,event_image,approval_status) VALUES(?,?,?,?,?,?,?,?,'PENDING')");
    $st->bindValue(1, $manager, PDO::PARAM_INT);
    $st->bindValue(2, $name); $st->bindValue(3, $target); $st->bindValue(4, $start); $st->bindValue(5, $end);
    $st->bindValue(6, $venue); $st->bindValue(7, $desc);
    $st->bindValue(8, $image, PDO::PARAM_LOB);
    $st->execute();
    return (int)db()->lastInsertId();
}
function manager_events(int $manager): array {
    return rows("SELECT id,event_name,target_program,event_datetime,event_end_datetime,venue,approval_status,COALESCE(school_admin_message,'') AS school_admin_message FROM Events WHERE manager_id=? ORDER BY created_at DESC", [$manager]);
}
function school_events(?string $status): array {
    $sql = "SELECT e.id,e.event_name,e.target_program,e.event_datetime,e.event_end_datetime,e.venue,e.description,COALESCE(e.school_admin_message,'') AS school_admin_message,e.approval_status,COALESCE(em.email,'Unknown Manager') AS manager_email,(e.event_image IS NOT NULL) AS has_image FROM Events e LEFT JOIN EventManager em ON em.id=e.manager_id";
    $p = [];
    if ($status !== null && strtoupper($status) !== 'ALL') { $sql .= ' WHERE e.approval_status=?'; $p[] = strtoupper($status); }
    return rows($sql . ' ORDER BY e.created_at DESC', $p);
}
function decide_event(int $id, string $status, ?string $message): void {
    if ($status !== 'APPROVED' && $status !== 'DISAPPROVED') { throw new InvalidArgumentException('Invalid status'); }
    $st = q('UPDATE Events SET approval_status=?,school_admin_message=? WHERE id=?', [$status, blank_null($message), $id]);
    $ok = scalar('SELECT COUNT(*) FROM Events WHERE id=?', [$id]);
    if ($ok !== 1) { throw new RuntimeException('Event not found.'); }
}

/* ------------------------------- attendance ----------------------------- */

function parse_qr_registration_id(string $payload): int {
    $t = trim($payload);
    $prefix = 'USTP-JASAAN|REG|';
    if (strpos($t, $prefix) === 0) { $t = substr($t, strlen($prefix)); }
    if (!ctype_digit($t)) { throw new RuntimeException('Invalid event registration QR code.'); }
    return (int)$t;
}

/** Records attendance for a scanned QR; returns student info. Throws on invalid/duplicate. */
function record_attendance_qr(string $payload, int $managerId): array {
    $rid = parse_qr_registration_id($payload);
    $d = row("SELECT s.student_id,CONCAT(s.first_name,' ',s.last_name) AS name,s.program,s.section,e.event_name,s.profile_picture
              FROM Registrations r JOIN Student s ON s.id=r.student_id JOIN Events e ON e.id=r.event_id
              WHERE r.id=? AND e.manager_id=? AND e.approval_status='APPROVED'", [$rid, $managerId]);
    if (!$d) { throw new RuntimeException('This QR is not for an approved event owned by your manager account.'); }
    $st = q('INSERT IGNORE INTO Attendance(registration_id,scanned_by) VALUES(?,?)', [$rid, $managerId]);
    if ($st->rowCount() === 0) { throw new RuntimeException('Attendance was already recorded for this registration.'); }
    return $d;
}

function manager_attendance(int $managerId): array {
    return rows("SELECT s.student_id,CONCAT(s.first_name,' ',s.last_name) AS name,s.program,s.section,e.event_name,a.attended_at,IF(a.id IS NULL,'Not Yet Recorded','Present') AS status
                 FROM Registrations r JOIN Student s ON s.id=r.student_id JOIN Events e ON e.id=r.event_id LEFT JOIN Attendance a ON a.registration_id=r.id
                 WHERE e.manager_id=? ORDER BY e.event_datetime DESC,s.last_name,s.first_name", [$managerId]);
}

/* -------------------------------- reports ------------------------------- */

function manager_reports(int $managerId): array {
    // Intentionally omits every student identity field.
    return rows("SELECT r.id,e.event_name,r.report_text,r.created_at,COALESCE(r.manager_reply,'') AS manager_reply FROM Reports r JOIN Events e ON e.id=r.event_id WHERE e.manager_id=? ORDER BY r.created_at DESC", [$managerId]);
}
function reply_report(int $reportId, int $managerId, string $reply): void {
    $st = q("UPDATE Reports r JOIN Events e ON e.id=r.event_id SET r.manager_reply=?,r.report_status='REPLIED',r.replied_at=NOW() WHERE r.id=? AND e.manager_id=?", [$reply, $reportId, $managerId]);
    if ($st->rowCount() < 1) {
        $own = scalar('SELECT COUNT(*) FROM Reports r JOIN Events e ON e.id=r.event_id WHERE r.id=? AND e.manager_id=?', [$reportId, $managerId]);
        if ($own !== 1) { throw new RuntimeException('Report not found or it does not belong to your events.'); }
    }
}

/* --------------------------------- admin -------------------------------- */

function admin_students(?string $program, ?string $section, ?string $search): array {
    $sql = "SELECT id,student_id,first_name,last_name,COALESCE(middle_name,'') AS middle_name,COALESCE(extension,'') AS extension,age,birthdate,sex,address,section,program,is_enabled FROM Student WHERE 1=1";
    $p = [];
    if ($program !== null && $program !== '' && $program !== 'All Programs') { $sql .= ' AND program=?'; $p[] = $program; }
    if ($section !== null && $section !== '' && $section !== 'All Sections') {
        if (in_array($section, ['1st Year', '2nd Year', '3rd Year', '4th Year'], true)) { $sql .= ' AND section LIKE ?'; $p[] = substr($section, 0, 1) . '%'; }
        else { $sql .= ' AND section=?'; $p[] = $section; }
    }
    if ($search !== null && trim($search) !== '') {
        $sql .= ' AND (student_id LIKE ? OR first_name LIKE ? OR last_name LIKE ?)';
        $x = '%' . trim($search) . '%'; $p[] = $x; $p[] = $x; $p[] = $x;
    }
    return rows($sql . ' ORDER BY program,section,last_name,first_name', $p);
}
function admin_approved_events(): array {
    return rows("SELECT e.id,e.event_name,e.target_program,e.event_datetime,e.event_end_datetime,e.venue,em.department,(SELECT COUNT(*) FROM Registrations r WHERE r.event_id=e.id) AS attendees
                 FROM Events e JOIN EventManager em ON em.id=e.manager_id WHERE e.approval_status='APPROVED' ORDER BY e.event_datetime DESC");
}
function set_enabled(string $table, int $id, bool $enabled): void {
    if ($table !== 'Student' && $table !== 'EventManager') { throw new InvalidArgumentException('Bad table'); }
    q('UPDATE ' . $table . ' SET is_enabled=? WHERE id=?', [$enabled ? 1 : 0, $id]);
}
function reset_student_password(int $id): void {
    $r = row('SELECT email FROM Student WHERE id=?', [$id]);
    if (!$r) { throw new RuntimeException('Student not found.'); }
    q('UPDATE Student SET password=? WHERE id=?', [hash_password($r['email']), $id]);
}
function manager_accounts(): array {
    return rows('SELECT id,email,department,is_enabled FROM EventManager ORDER BY department,email');
}
function create_manager(string $email, string $password, string $dept): void {
    q('INSERT INTO EventManager(email,password,department,is_enabled) VALUES(?,?,?,1)', [$email, hash_password($password), $dept]);
}
function reset_manager_password(int $id, string $password): void {
    q('UPDATE EventManager SET password=? WHERE id=?', [hash_password($password), $id]);
    if (scalar('SELECT COUNT(*) FROM EventManager WHERE id=?', [$id]) !== 1) { throw new RuntimeException('Manager account was not found.'); }
}
