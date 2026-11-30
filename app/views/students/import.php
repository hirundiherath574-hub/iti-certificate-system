<?php
/** app/views/students/import.php */
?>
<h1 style="margin:0 0 16px;">Import students (CSV)</h1>

<div class="card" style="background:#fff;border-radius:10px;padding:22px;max-width:760px;">
  <form method="post" action="index.php?r=students%2Fimport" enctype="multipart/form-data">
    <?php if (function_exists('csrf_field')) { echo csrf_field(); } ?>

    <p style="margin-top:0;">
      Columns: <b>title</b> (Mr./Ms./Dr.), <b>name</b>, <b>university</b>. Only name is required.<br>
      A student with the same name and university that already exists is skipped.<br>
      <a href="index.php?r=students%2Fsample">Download sample CSV</a>
    </p>

    <input type="file" name="csv" accept=".csv,.txt" required>
    <div style="margin-top:20px;">
      <button type="submit" style="padding:10px 20px;border:0;border-radius:6px;background:#14284b;color:#fff;font:inherit;cursor:pointer;">Import</button>
      <a href="index.php?r=students%2Findex" style="margin-left:14px;">Back to students</a>
    </div>
  </form>
</div>