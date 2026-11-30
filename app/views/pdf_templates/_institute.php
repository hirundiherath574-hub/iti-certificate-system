<?php
/** Certificate layout based on the institute's printed format (A4 portrait). */

if (!function_exists('cx_ord')) {
    function cx_ord(string $d): string
    {
        $t = strtotime($d);
        if (!$t) {
            return '';
        }
        $n = (int)date('j', $t);
        $suffix = 'th';
        if ($n % 100 < 11 || $n % 100 > 13) {
            $suffix = [1 => 'st', 2 => 'nd', 3 => 'rd'][$n % 10] ?? 'th';
        }
        return $n . '<sup>' . $suffix . '</sup>';
    }
}

if (!function_exists('cx_range')) {
    function cx_range(?string $a, ?string $b): string
    {
        $ta = $a ? strtotime($a) : false;
        $tb = $b ? strtotime($b) : false;
        if (!$ta || !$tb) {
            return '';
        }
        if ($ta === $tb) {
            return cx_ord($a) . ' ' . date('F Y', $ta);
        }
        if (date('Y-m', $ta) === date('Y-m', $tb)) {
            return cx_ord($a) . ' to ' . cx_ord($b) . ' ' . date('F Y', $tb);
        }
        return cx_ord($a) . ' ' . date('F Y', $ta) . ' to ' . cx_ord($b) . ' ' . date('F Y', $tb);
    }
}

if (!function_exists('cx_logo')) {
    function cx_logo(string $file): string
    {
        $p = dirname(__DIR__, 3) . '/public/assets/img/' . $file;
        if (!is_file($p)) {
            return '';
        }
        $ext = strtolower(pathinfo($p, PATHINFO_EXTENSION));
        $mime = in_array($ext, ['jpg', 'jpeg'], true) ? 'image/jpeg' : 'image/png';
        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($p));
    }
}

if (!function_exists('cx_watermark')) {
    /**
     * Grayscale watermark that fades to white at the top (192mm x 148mm).
     * $strength = how visible the photo is at the very bottom (0.1 faint ... 0.4 strong).
     * Returns a data URI, or '' if the image/GD is missing.
     */
    function cx_watermark(string $file, float $strength = 0.25): string
    {
        static $cache = [];
        if (isset($cache[$file])) {
            return $cache[$file];
        }
        $cache[$file] = '';
        $p = dirname(__DIR__, 3) . '/public/assets/img/' . $file;
        if (!is_file($p) || !function_exists('imagecreatetruecolor')) {
            return '';
        }
        $info = @getimagesize($p);
        if (!$info) {
            return '';
        }
        $src = false;
        if ($info[2] === IMAGETYPE_JPEG) {
            $src = @imagecreatefromjpeg($p);
        } elseif ($info[2] === IMAGETYPE_PNG) {
            $src = @imagecreatefrompng($p);
        }
        if (!$src) {
            return '';
        }

        $sw = imagesx($src);
        $sh = imagesy($src);
        $tw = 800;
        $th = 617; // same shape as 192mm x 148mm
        $target = $tw / $th;
        if ($sw / $sh > $target) {
            $cw = (int)round($sh * $target);
            $ch = $sh;
            $cx = (int)(($sw - $cw) / 2);
            $cy = 0;
        } else {
            $cw = $sw;
            $ch = (int)round($sw / $target);
            $cx = 0;
            $cy = (int)(($sh - $ch) / 2);
        }

        $dst = imagecreatetruecolor($tw, $th);
        imagecopyresampled($dst, $src, 0, 0, $cx, $cy, $tw, $th, $cw, $ch);
        imagedestroy($src);
        imagefilter($dst, IMG_FILTER_GRAYSCALE);

        // White overlay: fully white at the top, fading to (1 - strength) at the bottom.
        imagealphablending($dst, true);
        for ($y = 0; $y < $th; $y++) {
            $t = $y / ($th - 1);
            $t = $t * $t * (3 - 2 * $t); // smooth fade
            $alpha = (int)round(127 * $strength * $t);
            $col = imagecolorallocatealpha($dst, 255, 255, 255, $alpha);
            imagefilledrectangle($dst, 0, $y, $tw, $y, $col);
        }

        ob_start();
        imagepng($dst, null, 9);
        $data = ob_get_clean();
        imagedestroy($dst);

        return $cache[$file] = 'data:image/png;base64,' . base64_encode($data);
    }
}

$logos = array_values(array_filter([
    cx_logo('logo_left.png'), cx_logo('logo_center.png'), cx_logo('logo_right.png'),
]));
if (!$logos && !empty($logo)) {
    $logos = [$logo];
}
$instParts = array_map('e', explode(' - ', mb_strtoupper(config('institute'))));
$range = cx_range($c['course_start_date'] ?? null, $c['course_end_date'] ?? null);
$verifyShort = (string)config('verify_short');

// Watermark photo disabled: on the gold background it shows up as a white patch.
// To bring it back, replace the next line with the two cx_watermark() calls.
$bg = '';
?>
<style>
    @page { size: A4 portrait; margin: 0; }
    html, body { background: #F7E9BC; margin: 0; padding: 0; }
    .cx-page { position: relative; width: 210mm; height: 292mm; overflow: hidden; font-family: times, serif; color: #111; background: #F7E9BC; }
    .cx-bg { position: absolute; left: 9mm; top: 136mm; width: 192mm; height: 148mm; }
    .cx-border { position: absolute; left: 7.8mm; top: 7.8mm; width: 192mm; height: 274mm; border: 1.2mm solid #1a1a1a; }
    .cx-frame { position: absolute; left: 4mm; top: 4mm; width: 202mm; height: 284mm; }
    .cx-main { position: absolute; left: 30mm; top: 28mm; width: 150mm; text-align: center; }
    .cx-logos { width: 100%; }
    .cx-logos td { text-align: center; }
    .cx-logos img { height: 26mm; }
    .cx-inst { margin-top: 31mm; font-size: 20pt; font-weight: bold; line-height: 1.35; }
    .cx-line { margin-top: 6mm; font-size: 13pt; font-weight: bold; }
    .cx-it { margin-top: 6mm; font-size: 13pt; font-style: italic; font-weight: bold; }
    .cx-name { margin-top: 7mm; font-size: 18pt; font-weight: bold; font-style: italic; }
    .cx-course { margin-top: 6mm; font-size: 16pt; font-weight: bold; font-style: italic; }
    .cx-foot { position: absolute; left: 30mm; top: 212mm; width: 150mm; }
    .cx-foot table { width: 100%; }
    .cx-foot td { vertical-align: bottom; }
    .cx-sig { font-size: 10.5pt; font-weight: bold; line-height: 1.35; text-align: left; }
    .cx-sig img { height: 17mm; }
    .cx-qr { text-align: center; font-size: 6.5pt; line-height: 1.4; white-space: nowrap; }
    .cx-qr img { width: 24mm; height: 24mm; }
    .cx-seal { text-align: right; }
    .cx-seal img { height: 38mm; }
    .cx-ver { position: absolute; left: 20mm; top: 268mm; width: 170mm; text-align: center; font-size: 6.5pt; line-height: 1.3; color: #555; word-wrap: break-word; word-break: break-all; }
</style>
<div class="cx-page"<?= empty($last) ? ' style="page-break-after: always;"' : '' ?>>
    <?php if ($bg !== ''): ?><img class="cx-bg" src="<?= $bg ?>"><?php endif; ?>
    <?php $frame = cx_logo('border.png'); ?>
    <?php if ($frame !== ''): ?><img class="cx-frame" src="<?= $frame ?>"><?php else: ?><div class="cx-border"></div><?php endif; ?>

    <div class="cx-main">
        <?php if ($logos): ?>
            <table class="cx-logos"><tr>
                <?php foreach ($logos as $l): ?><td><img src="<?= $l ?>"></td><?php endforeach; ?>
            </tr></table>
        <?php endif; ?>
        <div class="cx-inst"><?= implode('<br>', $instParts) ?></div>

        <div class="cx-line" style="margin-top:14mm">This is to certify that</div>
        <div class="cx-name"><?= e($c['student_name']) ?></div>
        <div class="cx-line">Successfully completed the</div>
        <div class="cx-course"><?= e($c['course_title']) ?></div>
        <div class="cx-line">Conducted at this Institute</div>
        <?php if (!empty($c['student_university'])): ?>
            <div class="cx-it">for the students of</div>
            <div class="cx-line" style="margin-top:3mm"><?= e($c['student_university']) ?></div>
        <?php endif; ?>
        <?php if ($range !== ''): ?>
            <div class="cx-line">From <?= $range ?></div>
        <?php endif; ?>
        <?php if (!empty($c['grade'])): ?>
            <div class="cx-line" style="font-size:11pt">Result: <?= e($c['grade']) ?></div>
        <?php endif; ?>
    </div>

    <div class="cx-foot">
        <table><tr>
            <td style="width:36%">
                <div class="cx-sig">
                    <?php if (!empty($sign)): ?><img src="<?= $sign ?>"><br><?php endif; ?>
                    <?= e(config('signatory_1_name')) ?><br>
                    <?= e(config('signatory_1_title')) ?><br>
                    Irrigation Training Institute<br>
                    Irrigation Department<br>
                    Galgamuwa
                </div>
            </td>
            <td style="width:28%" class="cx-qr">
                <img src="<?= $qr ?>"><br>
                Scan to verify<br>
                Verify at: <?= e($verifyShort) ?><br>
                Issued: <?= e(fmt_date($c['issued_date'])) ?>
            </td>
            <td style="width:36%" class="cx-seal">
                <?php if (!empty($seal)): ?><img src="<?= $seal ?>"><?php endif; ?>
            </td>
        </tr></table>
    </div>

    <?php /* Long verify link removed (the QR code already carries it):
    <div class="cx-ver">Verify: <?= e(verify_url($c['qr_hash'])) ?></div> */ ?>
</div>