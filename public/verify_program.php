<?php
/**
 * public/verify_program.php
 * Opened when someone scans the QR code on a Program certificate. No login needed.
 */
require __DIR__ . '/../app/bootstrap.php';

$hash = (string)($_GET['h'] ?? '');
$row  = null;
if (preg_match('/^[a-f0-9]{16,64}$/', $hash)) {
    $st = db()->prepare('SELECT * FROM program_certificates WHERE qr_hash = :h LIMIT 1');
    $st->execute([':h' => $hash]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}
if (!$row) {
    http_response_code(404);
}
$h = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$inst = function_exists('config') ? (string)config('institute') : 'Irrigation Training Institute - Galgamuwa';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Certificate verification</title>
<style>
  body{margin:0;background:#f3f4f6;font-family:Arial,Helvetica,sans-serif;color:#1f2a44;}
  .wrap{max-width:560px;margin:28px auto;padding:0 14px;}
  .head{background:#14284b;color:#fff;padding:18px 20px;border-radius:10px 10px 0 0;}
  .head b{display:block;font-size:18px;}
  .card{background:#fff;padding:22px 20px;border-radius:0 0 10px 10px;box-shadow:0 1px 4px rgba(0,0,0,.08);}
  .ok{display:inline-block;background:#dcfce7;color:#166534;padding:5px 12px;border-radius:20px;font-weight:bold;font-size:14px;}
  .bad{display:inline-block;background:#fee2e2;color:#991b1b;padding:5px 12px;border-radius:20px;font-weight:bold;font-size:14px;}
  dl{margin:18px 0 0;} dt{font-size:12px;color:#6b7280;margin-top:12px;text-transform:uppercase;letter-spacing:.5px;}
  dd{margin:2px 0 0;font-size:16px;font-weight:bold;white-space:pre-line;}
</style>
</head>
<body>
<div class="wrap">
  <div class="head"><b>Certificate verification</b><?= $h($inst) ?></div>
  <div class="card">
  <?php if ($row): ?>
    <span class="ok">&#10003; Valid certificate</span>
    <dl>
      <dt>Certificate No</dt><dd><?= $h($row['cert_no']) ?></dd>
      <dt>Awarded to</dt><dd><?= $h($row['recipient_name']) ?></dd>
      <dt>Designation</dt><dd><?= $h(str_replace("\n", ' ', $row['designation'])) ?></dd>
      <dt><?= $h($row['program_label'] ?: 'Program') ?></dt><dd><?= $h($row['program_title']) ?></dd>
      <dt>Date</dt><dd><?= $h($row['date_text']) ?></dd>
    </dl>
  <?php else: ?>
    <span class="bad">&#10007; Certificate not found</span>
    <p>This code does not match any certificate issued by the institute.</p>
  <?php endif; ?>
  </div>
</div>
</body>
</html>