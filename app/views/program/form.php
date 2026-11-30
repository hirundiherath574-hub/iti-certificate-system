<?php
/** app/views/program/form.php   ($d = field values) */
$e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
?>
<h1 style="margin:0 0 16px;">Program certificate</h1>

<div class="card" style="background:#fff;border-radius:10px;padding:22px;max-width:760px;">
  <form method="post" action="index.php?r=programs%2Fstore" enctype="multipart/form-data">
    <?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>

    <style>
      .pf label{display:block;font-weight:600;margin:14px 0 4px;}
      .pf input[type=text],.pf textarea{width:100%;box-sizing:border-box;padding:9px 10px;border:1px solid #c9ced8;border-radius:6px;font:inherit;}
      .pf small{color:#6b7280;}
      .pf button{margin-top:20px;padding:10px 20px;border:0;border-radius:6px;background:#14284b;color:#fff;font:inherit;cursor:pointer;}
    </style>
    <div class="pf">
      <label>Names (one per line)</label>
      <textarea name="names" rows="6" placeholder="N.M.C.D. Bandara&#10;K.L. Perera"><?= $e($d['names']) ?></textarea>

      <label>Or import a CSV file</label>
      <input type="file" name="csv" accept=".csv,.txt">
      <small><a href="index.php?r=programs%2Fsample">Download sample CSV</a></small>

      <label>Program line</label>
      <input type="text" name="program_label" value="<?= $e($d['program_label']) ?>">

      <label>Program title</label>
      <input type="text" name="program_title" value="<?= $e($d['program_title']) ?>">

      <label>Designation</label>
      <textarea name="designation" rows="3"><?= $e($d['designation']) ?></textarea>

      <label>Date</label>
      <input type="text" name="date_text" value="<?= $e($d['date_text']) ?>" placeholder="on 29th and 30th of October 2026">

      <label>Signer name</label>
      <input type="text" name="signer_name" value="<?= $e($d['signer_name']) ?>">

      <label>Signer title lines (one line each)</label>
      <textarea name="signer_title" rows="4"><?= $e($d['signer_title']) ?></textarea>

      <button type="submit">Generate PDF</button>
      <a href="index.php?r=programs%2Findex" style="margin-left:14px;">Previous certificates</a>
    </div>
  </form>
</div>