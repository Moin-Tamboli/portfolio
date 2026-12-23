<?php
require __DIR__ . '/../config/database.php';
$p = db(); $t = $_GET['type'] ?? 'catalog';
if ($t === 'catalog') out([
  'departments' => $p->query("SELECT id,department_name,description FROM departments ORDER BY id")->fetchAll(),
  'treatments'  => $p->query("SELECT id,department_id,treatment_name,description,fee,insurance_allowed FROM treatments WHERE status='active' ORDER BY id")->fetchAll(),
  'doctors'     => $p->query("SELECT id,name,department_id,specialty,qualification,experience,consultation_fee,schedule FROM doctors WHERE status='active' ORDER BY id")->fetchAll(),
  'insurance'   => $p->query("SELECT id,insurance_name,discount_percentage FROM insurance WHERE status='active' ORDER BY id")->fetchAll(),
]);
if ($t === 'slots') {
  $date = $_GET['date'] ?? '';
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) fail(422, 'Invalid date');
  out(['slots' => array_keys(free_slots($p, (int)($_GET['department_id'] ?? 0), (int)($_GET['doctor_id'] ?? 0), $date))]);
}
fail(400, 'Unknown type');
