<?php
require __DIR__ . '/../config/database.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail(405, 'POST required');
$i = body(); $n = trim($i['name'] ?? ''); $e = trim($i['email'] ?? ''); $m = trim($i['message'] ?? '');
if ($n === '' || !filter_var($e, FILTER_VALIDATE_EMAIL) || $m === '') fail(422, 'Name, a valid email and a message are required');
db()->prepare("INSERT INTO contact_messages(name,email,phone,subject,message) VALUES(?,?,?,?,?)")
  ->execute([mb_substr($n, 0, 100), $e, mb_substr(trim($i['phone'] ?? ''), 0, 20), mb_substr(trim($i['subject'] ?? ''), 0, 150), mb_substr($m, 0, 3000)]);
out(['ok' => true], 201);
