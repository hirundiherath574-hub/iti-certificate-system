<?php
/** Shared certificate layout. Template files set $t = [...] then require this file. */
$color  = $t['color'];
$accent = $t['accent'];
?>
<div class="page<?= !empty($last) ? ' last' : '' ?>">
    <div class="b1" style="border-color:<?= $color ?>"></div>
    <div class="b2" style="border-color:<?= $accent ?>"></div>

    <div class="content">
        <?php if (!empty($logo)): ?><img src="<?= $logo ?>" style="height:20mm"><?php endif; ?>
        <div class="inst" style="color:<?= $color ?>"><?= e(config('institute')) ?></div>
        <div class="title" style="color:<?= $color ?>"><?= e($t['title']) ?></div>
        <div class="sub"><?= e($t['subtitle']) ?></div>
        <div class="lead"><?= e($t['lead']) ?></div>
        <div class="name"><?= e($c['student_name']) ?></div>
        <?php if (!empty($c['student_university'])): ?>
            <div class="lead" style="margin-top:1mm">of <b><?= e($c['student_university']) ?></b></div>
        <?php endif; ?>
        <div class="lead" style="margin-top:4mm"><?= e($t['body']) ?></div>
        <div class="course" style="color:<?= $color ?>"><?= e($c['course_title']) ?></div>
        <div class="meta">
            <?php if (!empty($c['course_start_date']) && !empty($c['course_end_date'])): ?>
                Training period: <b><?= e(fmt_date($c['course_start_date'])) ?></b> to <b><?= e(fmt_date($c['course_end_date'])) ?></b> &nbsp;|&nbsp;
            <?php endif; ?>
            <?php if (!empty($c['grade'])): ?>Result: <b><?= e($c['grade']) ?></b> &nbsp;|&nbsp; <?php endif; ?>
            <?php if (!empty($c['course_duration'])): ?>Duration: <?= e($c['course_duration']) ?> &nbsp;|&nbsp; <?php endif; ?>
            Date of issue: <?= e(fmt_date($c['issued_date'])) ?>
        </div>
    </div>

    <table class="foot">
        <tr>
            <td>
                <div class="sigspace"><?php if (!empty($sign)): ?><img src="<?= $sign ?>"><?php endif; ?></div>
                <div class="sigline"><?= e(config('signatory_1_name')) ?><br><small><?= e(config('signatory_1_title')) ?></small></div>
            </td>
            <td class="qr">
                <img src="<?= $qr ?>">
                <small>Scan to verify</small>
            </td>
            <td>
                <div class="sigspace"><?php if (!empty($seal)): ?><img src="<?= $seal ?>"><?php endif; ?></div>
                <div class="sigline"><?= e(config('signatory_2_name')) ?><br><small><?= e(config('signatory_2_title')) ?></small></div>
            </td>
        </tr>
    </table>

    <div class="certno">Certificate No: <?= e($c['cert_no']) ?> &nbsp;&bull;&nbsp; Reg No: <?= e($c['reg_no']) ?> &nbsp;&bull;&nbsp; Verify: <?= e(verify_url($c['qr_hash'])) ?></div>
</div>