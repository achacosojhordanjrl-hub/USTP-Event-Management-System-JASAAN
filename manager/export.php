<?php
require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/exporter.php';
$u = require_role('EVENT_MANAGER');
$format = $_GET['format'] ?? 'csv';
$eventFilter = trim($_GET['event'] ?? '');

$headers = ['Student ID', 'Name', 'Program', 'Section', 'Event', 'Date & Time', 'Status'];
$data = [];
foreach (manager_attendance($u['id']) as $r) {
    if ($r['status'] !== 'Present') { continue; }
    if ($eventFilter !== '' && $r['event_name'] !== $eventFilter) { continue; }
    $data[] = [$r['student_id'], $r['name'], $r['program'], $r['section'], $r['event_name'], fmt_dt($r['attended_at']), $r['status']];
}
$stamp = date('Ymd_His');
try {
    if ($format === 'xlsx') {
        $bytes = export_xlsx($headers, $data); $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'; $name = "attendance_$stamp.xlsx";
    } elseif ($format === 'pdf') {
        $bytes = export_pdf($headers, $data, 'USTP JASAAN - ATTENDANCE RECORD', 'Present students only'); $type = 'application/pdf'; $name = "attendance_$stamp.pdf";
    } else {
        $bytes = export_csv($headers, $data); $type = 'text/csv; charset=utf-8'; $name = "attendance_$stamp.csv";
    }
} catch (RuntimeException $ex) {
    flash('err', $ex->getMessage());
    redirect('manager/attendance.php');
}
header('Content-Type: ' . $type);
header('Content-Disposition: attachment; filename="' . $name . '"');
header('Content-Length: ' . strlen($bytes));
echo $bytes;
