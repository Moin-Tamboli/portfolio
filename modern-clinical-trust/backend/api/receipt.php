<?php
require __DIR__ . '/../config/database.php';
$q = db()->prepare("SELECT a.appointment_id,a.token_number,a.appointment_date,a.appointment_time,a.treatment_fee,a.insurance_discount,a.payable_amount,a.created_at,a.appointment_status,
  p.full_name,p.age,p.gender,p.phone,p.email, d.name doctor,d.specialty, dp.department_name department, t.treatment_name treatment,
  pay.payment_id,pay.payment_method,pay.payment_status
  FROM appointments a JOIN patients p ON p.id=a.patient_id JOIN doctors d ON d.id=a.doctor_id JOIN departments dp ON dp.id=a.department_id
  JOIN treatments t ON t.id=a.treatment_id LEFT JOIN payments pay ON pay.appointment_id=a.id WHERE a.appointment_id=?");
$q->execute([trim($_GET['appointment_id'] ?? '')]); $r = $q->fetch();
$r ? out($r) : fail(404, 'Appointment not found');
