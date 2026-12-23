<?php
require __DIR__ . '/../../config/database.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'POST required');
$i = body();
$name = trim($i['full_name'] ?? ''); $age = filter_var($i['age'] ?? null, FILTER_VALIDATE_INT);
$gender = $i['gender'] ?? ''; $phone = trim($i['phone'] ?? ''); $email = trim($i['email'] ?? ''); $addr = trim($i['address'] ?? '');
$dept = (int)($i['department_id'] ?? 0); $tr = (int)($i['treatment_id'] ?? 0); $doc = (int)($i['doctor_id'] ?? 0); $ins = (int)($i['insurance_id'] ?? 0);
$date = $i['appointment_date'] ?? ''; $time = $i['appointment_time'] ?? ''; $reason = mb_substr(trim($i['reason'] ?? ''), 0, 500);
$e = [];
if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $e[] = 'Enter a valid full name';
if ($age === false || $age < 0 || $age > 120) $e[] = 'Enter a valid age';
if (!in_array($gender, ['Male', 'Female', 'Other'], true)) $e[] = 'Select a gender';
if (!preg_match('/^[0-9+\-\s]{7,15}$/', $phone)) $e[] = 'Enter a valid phone number';
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $e[] = 'Enter a valid email';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date < date('Y-m-d')) $e[] = 'Choose a valid future date';
if (!preg_match('/^\d{2}:\d{2}$/', $time)) $e[] = 'Choose a time';
if ($e) fail(422, implode('. ', $e));

$p = db();
$bail = function (int $c, string $m) use ($p) { if ($p->inTransaction()) $p->rollBack(); fail($c, $m); };
try {
  $p->beginTransaction();
  $q = $p->prepare("SELECT treatment_name,fee,insurance_allowed FROM treatments WHERE id=? AND department_id=? AND status='active'");
  $q->execute([$tr, $dept]); $t = $q->fetch(); if (!$t) $bail(422, 'Invalid treatment for this department');
  $q = $p->prepare("SELECT insurance_name,discount_percentage FROM insurance WHERE id=? AND status='active'");
  $q->execute([$ins]); $in = $q->fetch(); if (!$in) $bail(422, 'Invalid insurance option');

  $slots = free_slots($p, $dept, $doc, $date);
  if (!isset($slots[$time])) $bail(409, 'That time is no longer available. Please pick another slot.');
  $doctorId = $doc ?: $slots[$time][0];   // automatic assignment when no doctor chosen

  $fee = (float)$t['fee'];
  $disc = $t['insurance_allowed'] ? round($fee * $in['discount_percentage'] / 100, 2) : 0.0;
  $pay = $fee - $disc;

  $p->prepare("INSERT INTO patients(full_name,age,gender,phone,email,address) VALUES(?,?,?,?,?,?)")->execute([$name, $age, $gender, $phone, $email, $addr]);
  $pid = (int)$p->lastInsertId();

  $yr = (int)date('Y');   // unique token from DB counter (row-locked inside the transaction)
  $p->prepare("INSERT INTO token_counter(yr,n) VALUES(?,LAST_INSERT_ID(1)) ON DUPLICATE KEY UPDATE n=LAST_INSERT_ID(n+1)")->execute([$yr]);
  $token = sprintf('MCT-%d-%04d', $yr, (int)$p->query("SELECT LAST_INSERT_ID()")->fetchColumn());

  $p->prepare("INSERT INTO appointments(token_number,patient_id,doctor_id,department_id,treatment_id,appointment_date,appointment_time,reason,insurance_type,treatment_fee,insurance_discount,payable_amount)
               VALUES(?,?,?,?,?,?,?,?,?,?,?,?)")
    ->execute([$token, $pid, $doctorId, $dept, $tr, $date, $time . ':00', $reason, $in['insurance_name'], $fee, $disc, $pay]);
  $aid = (int)$p->lastInsertId(); $apt = sprintf('MCT-APT-%04d', $aid);
  $p->prepare("UPDATE appointments SET appointment_id=? WHERE id=?")->execute([$apt, $aid]);
  $d = $p->prepare("SELECT name,specialty FROM doctors WHERE id=?"); $d->execute([$doctorId]); $dr = $d->fetch();
  $p->commit();
} catch (PDOException $ex) {
  if ($p->inTransaction()) $p->rollBack();
  if ($ex->getCode() === '23000') fail(409, 'That slot was just booked by someone else. Please pick another time.'); // unique slot guard
  throw $ex;
}
out(['appointment_id' => $apt, 'token_number' => $token, 'doctor' => $dr['name'], 'specialty' => $dr['specialty'], 'appointment_date' => $date,
     'appointment_time' => $time, 'treatment' => $t['treatment_name'], 'treatment_fee' => $fee, 'insurance_discount' => $disc, 'payable_amount' => $pay], 201);
