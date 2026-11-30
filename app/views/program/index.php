<?php
/** app/views/program/index.php   ($rows) */
$e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<h1 style="margin:0 0 16px;">Program certificates</h1>

<div class="card" style="background:#fff;border-radius:10px;padding:22px;">
  <div style="text-align:right;margin-bottom:14px;">
    <a href="index.php?r=programs%2Fcreate"
       style="background:#14284b;color:#fff;padding:9px 16px;border-radius:6px;text-decoration:none;">+ New program certificate</a>
  </div>

  <table style="width:100%;border-collapse:collapse;">
    <thead>
      <tr style="background:#f3f4f6;text-align:left;">
        <th style="padding:10px;">Cert. No</th>
        <th style="padding:10px;">Name</th>
        <th style="padding:10px;">Program</th>
        <th style="padding:10px;">Designation</th>
        <th style="padding:10px;">Date</th>
        <th style="padding:10px;"></th>
      </tr>
    </thead>
    <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="6" style="padding:14px;color:#6b7280;">No program certificates yet.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $r): ?>
        <tr style="border-top:1px solid #e5e7eb;">
          <td style="padding:10px;white-space:nowrap;"><?= $e($r['cert_no'] ?? '') ?></td>
          <td style="padding:10px;"><?= $e($r['recipient_name']) ?></td>
          <td style="padding:10px;"><?= $e($r['program_title']) ?></td>
          <td style="padding:10px;"><?= $e(str_replace("\n", ' ', $r['designation'])) ?></td>
          <td style="padding:10px;"><?= $e($r['date_text']) ?></td>
          <td style="padding:10px;white-space:nowrap;">
            <a href="index.php?r=programs%2Fpdf&id=<?= (int)$r['id'] ?>" target="_blank"
               style="background:#14284b;color:#fff;padding:5px 10px;border-radius:5px;text-decoration:none;">Print</a>
            <form method="post" action="index.php?r=programs%2Fdelete" style="display:inline;"
                  onsubmit="return confirm('Delete this record?');">
              <?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>
              <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
              <button type="submit" style="background:#b91c1c;color:#fff;border:0;padding:5px 10px;border-radius:5px;cursor:pointer;">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>