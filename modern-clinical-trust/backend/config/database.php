<?php
// Configure via environment variables or edit defaults (XAMPP: root / empty password).
date_default_timezone_set('Asia/Kolkata');
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *'); // In production, replace * with your Vercel domain.
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }

function out($d, int $c = 200) { http_response_code($c); echo json_encode($d); exit; }
function fail(int $c, string $m) { out(['error' => $m], $c); }
function body(): array { $j = json_decode(file_get_contents('php://input'), true); return is_array($j) ? $j : []; }
set_exception_handler(function ($e) { error_log($e); fail(500, 'Server error. Please try again.'); });

function db(): PDO {
  static $p = null;
  if (!$p) {
    $dsn = 'mysql:host=sql212.infinityfree.com;dbname=if0_42990250_modern_clinical_trust;charset=utf8mb4';

$p = new PDO($dsn, 'if0_42990250', 'dhWWk8jbF9vH5q', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false
]);
  }
  return $p;
}

// Free 30-minute slots: ['HH:MM' => [doctorIds...]] for a department (optionally one doctor) on a date.
function free_slots(PDO $p, int $dept, int $doc, string $date): array {
  $sql = "SELECT a.doctor_id,a.start_time,a.end_time FROM doctor_availability a JOIN doctors d ON d.id=a.doctor_id
          WHERE d.status='active' AND a.status='available' AND a.available_date=? AND d.department_id=?" . ($doc ? " AND d.id=?" : "") . " ORDER BY a.doctor_id";
  $s = $p->prepare($sql); $s->execute($doc ? [$date, $dept, $doc] : [$date, $dept]); $rows = $s->fetchAll();
  $b = $p->prepare("SELECT doctor_id, TIME_FORMAT(appointment_time,'%H:%i') t FROM appointments WHERE appointment_date=? AND appointment_status<>'Cancelled'");
  $b->execute([$date]); $busy = [];
  foreach ($b->fetchAll() as $x) $busy[$x['doctor_id']][$x['t']] = 1;
  $out = [];
  foreach ($rows as $r) {
    $t = strtotime("$date {$r['start_time']}"); $e = strtotime("$date {$r['end_time']}");
    for (; $t + 1800 <= $e; $t += 1800) {
      $k = date('H:i', $t);
      if ($t <= time() || isset($busy[$r['doctor_id']][$k])) continue;
      $out[$k][] = (int)$r['doctor_id'];
    }
  }
  ksort($out); return $out;
}
