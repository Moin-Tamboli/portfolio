<?php
// Simulated payment: records method/status only. Never send or store card numbers or CVV.
require __DIR__ . '/../../config/database.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'POST required');
$i = body(); $apt = trim($i['appointment_id'] ?? ''); $m = $i['payment_method'] ?? '';
$map = ['Cash at Hospital' => 'Pay at Hospital', 'UPI' => 'Paid', 'Debit/Credit Card' => 'Paid', 'Online Payment' => 'Paid'];
if (!isset($map[$m])) fail(422, 'Choose a payment method');
$p = db(); $p->beginTransaction();
$q = $p->prepare("SELECT id,payable_amount FROM appointments WHERE appointment_id=? FOR UPDATE"); $q->execute([$apt]); $a = $q->fetch();
if (!$a) { $p->rollBack(); fail(404, 'Appointment not found'); }
$q = $p->prepare("SELECT 1 FROM payments WHERE appointment_id=?"); $q->execute([$a['id']]);
if ($q->fetch()) { $p->rollBack(); fail(409, 'Payment already recorded for this appointment'); }
$pid = 'PAY-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
$p->prepare("INSERT INTO payments(appointment_id,payment_id,amount,payment_method,payment_status) VALUES(?,?,?,?,?)")->execute([$a['id'], $pid, $a['payable_amount'], $m, $map[$m]]);
if ($map[$m] === 'Paid') $p->prepare("UPDATE appointments SET appointment_status='Confirmed' WHERE id=?")->execute([$a['id']]);
$p->commit();
out(['payment_id' => $pid, 'payment_status' => strtoupper($map[$m]), 'payment_method' => $m], 201);
