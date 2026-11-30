<?php
/**
 * app/views/pdf_templates/_iti_printed.php   (GOLD design, Dompdf-safe)
 * ONE certificate page (ITI Galgamuwa printed format). Included by PdfService::fragment().
 *
 * Available variables: $c (certificate row), $qr, $logoLeft, $logoCenter, $logoRight,
 *                      $seal, $sig1, $sig2, $last
 *
 * Self-contained: all styles are inside this file (classes "gc-"), so _style.css is not needed
 * for this page.
 *
 * ALL the decoration (gold frame, corner mandalas, watermark emblem, lines, date box, QR box)
 * is ONE picture:  public/assets/img/cert_bg.jpg
 * Only 2 more pictures are needed:  public/assets/img/seal.png  (+ the logos, as before).
 * If those files are not found in public/assets/img, the folder of this file is searched too,
 * and the missing file name is written to the PHP error log (xampp/apache/logs/error.log).
 * Everything that changes per certificate is placed on top of the picture at fixed positions
 * (pt units), so the page looks the same for every certificate.
 * Dompdf notes: no flex/grid/gradients/calc/var() are used on purpose.
 */

if (!function_exists('gc_img')) {
    /** data: URI for an image in public/assets/img/ (tries img_data_uri() for png, reads the file directly for jpg). */
    function gc_img(string $name): string
    {
        static $cache = [];
        if (isset($cache[$name])) {
            return $cache[$name];
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $v = '';
        if ($ext !== 'jpg' && $ext !== 'jpeg' && function_exists('img_data_uri')) {
            $v = (string)img_data_uri($name);
        }
        if ($v === '') {
            $dirs = [];
            if (defined('ROOT_PATH')) {
                $dirs[] = ROOT_PATH . '/public/assets/img';
                $dirs[] = ROOT_PATH . '/assets/img';
            }
            $root = dirname(__DIR__, 3);
            $dirs[] = $root . '/public/assets/img';
            $dirs[] = $root . '/public/assets/images';
            $dirs[] = $root . '/public/assets';
            $dirs[] = $root . '/public/img';
            $dirs[] = $root . '/public';
            $dirs[] = __DIR__;   // the same folder as this file (app/views/pdf_templates)
            $found = '';
            foreach ($dirs as $d) {            // 1) the exact file name
                if (is_file($d . '/' . $name)) {
                    $found = $d . '/' . $name;
                    break;
                }
            }
            if ($found === '') {               // 2) same name + extra text, e.g. "seal (2).png", "cert_bg (1).jpg"
                $base = pathinfo($name, PATHINFO_FILENAME);
                foreach ($dirs as $d) {
                    $g = glob($d . '/' . $base . '*.*') ?: [];
                    foreach ($g as $cand) {
                        if (in_array(strtolower(pathinfo($cand, PATHINFO_EXTENSION)), ['png', 'jpg', 'jpeg'], true)) {
                            $found = $cand;
                            break 2;
                        }
                    }
                }
            }
            if ($found !== '') {
                $fe   = strtolower(pathinfo($found, PATHINFO_EXTENSION));
                $mime = ($fe === 'jpg' || $fe === 'jpeg') ? 'image/jpeg' : 'image/png';
                $v    = 'data:' . $mime . ';base64,' . base64_encode((string)file_get_contents($found));
            }
            if ($v === '') {
                error_log('[ITI certificate] image not found: ' . $name . ' (looked in: ' . implode(', ', $dirs) . ')');
            }
        }
        return $cache[$name] = $v;
    }
}

if (!function_exists('gc_cut_white')) {
    /** Makes the white background around a logo transparent (flood fill from the image edges). */
    function gc_cut_white(string $src, int $tol = 40): string
    {
        if ($src === '' || !function_exists('imagecreatefromstring')) {
            return $src;
        }
        static $mem = [];
        $key = md5($src);
        if (isset($mem[$key])) {
            return $mem[$key];
        }
        $cacheFile = sys_get_temp_dir() . '/gc_cut_' . $key . '_' . $tol . '.png';
        if (is_file($cacheFile)) {
            return $mem[$key] = 'data:image/png;base64,' . base64_encode((string)file_get_contents($cacheFile));
        }

        if (strpos($src, 'data:') === 0) {
            $comma = strpos($src, ',');
            $raw   = $comma !== false ? base64_decode(substr($src, $comma + 1)) : '';
        } elseif (is_file($src)) {
            $raw = file_get_contents($src);
        } else {
            return $src;
        }
        $im = @imagecreatefromstring((string)$raw);
        if (!$im) {
            return $src;
        }
        $w = imagesx($im);
        $h = imagesy($im);
        $out = imagecreatetruecolor($w, $h);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127));
        imagecopy($out, $im, 0, 0, 0, 0, $w, $h);
        imagedestroy($im);

        $lim  = 255 - $tol;
        $isBg = function (int $c) use ($lim): bool {
            if ((($c >> 24) & 127) >= 100) {
                return true;                      // already transparent
            }
            return (($c >> 16) & 255) >= $lim && (($c >> 8) & 255) >= $lim && ($c & 255) >= $lim;
        };

        $seen  = str_repeat("\0", $w * $h);
        $stack = [];
        $push  = function (int $x, int $y) use (&$seen, &$stack, $w, $h, $out, $isBg) {
            if ($x < 0 || $y < 0 || $x >= $w || $y >= $h) {
                return;
            }
            $i = $y * $w + $x;
            if ($seen[$i] !== "\0") {
                return;
            }
            if ($isBg(imagecolorat($out, $x, $y))) {
                $seen[$i] = "\1";
                $stack[]  = $i;
            }
        };
        for ($x = 0; $x < $w; $x++) {
            $push($x, 0);
            $push($x, $h - 1);
        }
        for ($y = 0; $y < $h; $y++) {
            $push(0, $y);
            $push($w - 1, $y);
        }

        $clear = imagecolorallocatealpha($out, 255, 255, 255, 127);
        $edge  = [];
        while ($stack) {
            $i = array_pop($stack);
            $x = $i % $w;
            $y = intdiv($i, $w);
            imagesetpixel($out, $x, $y, $clear);
            foreach ([[1, 0], [-1, 0], [0, 1], [0, -1]] as $d) {
                $nx = $x + $d[0];
                $ny = $y + $d[1];
                if ($nx < 0 || $ny < 0 || $nx >= $w || $ny >= $h) {
                    continue;
                }
                $ni = $ny * $w + $nx;
                if ($seen[$ni] !== "\0") {
                    continue;
                }
                if ($isBg(imagecolorat($out, $nx, $ny))) {
                    $seen[$ni] = "\1";
                    $stack[]   = $ni;
                } else {
                    $edge[$ni] = true;            // pixel touching the removed area
                }
            }
        }

        // Soften the edge: light pixels next to the removed area become semi-transparent (no white halo)
        foreach (array_keys($edge) as $i) {
            $x = $i % $w;
            $y = intdiv($i, $w);
            $c = imagecolorat($out, $x, $y);
            $r = ($c >> 16) & 255;
            $g = ($c >> 8) & 255;
            $b = $c & 255;
            $m = min($r, $g, $b);
            if ($m >= 170) {
                $t = (255 - $m) / 85;             // 0 = white ... 1 = solid colour
                imagesetpixel($out, $x, $y, imagecolorallocatealpha($out, $r, $g, $b, (int)round(127 * (1 - $t))));
            }
        }

        ob_start();
        imagepng($out);
        $png = (string)ob_get_clean();
        imagedestroy($out);
        @file_put_contents($cacheFile, $png);
        return $mem[$key] = 'data:image/png;base64,' . base64_encode($png);
    }
}

if (!function_exists('gc_title_case')) {
    /** "university of peradeniya" -> "University of Peradeniya" (only when the text is ALL lower case). */
    function gc_title_case(string $s): string
    {
        if ($s === '' || $s !== mb_strtolower($s)) {
            return $s;
        }
        $small = ['of', 'and', 'the', 'for', 'in', 'at', 'on'];
        $w = explode(' ', $s);
        foreach ($w as $i => $x) {
            if ($i > 0 && in_array($x, $small, true)) {
                continue;
            }
            $w[$i] = mb_strtoupper(mb_substr($x, 0, 1)) . mb_substr($x, 1);
        }
        return implode(' ', $w);
    }
}

if (!function_exists('iti_ordinal')) {
    function iti_ordinal(int $n): string
    {
        $suffix = ($n % 100 >= 11 && $n % 100 <= 13) ? 'th' : ([1 => 'st', 2 => 'nd', 3 => 'rd'][$n % 10] ?? 'th');
        return $n . '<sup>' . $suffix . '</sup>';
    }
}

if (!function_exists('iti_date_range')) {
    function iti_date_range(?string $start, ?string $end): string
    {
        if (!$start || !$end) {
            return '';
        }
        try {
            $a = new DateTime($start);
            $b = new DateTime($end);
        } catch (Exception $e) {
            return '';
        }
        if ($a == $b) {
            return 'On ' . iti_ordinal((int)$a->format('j')) . ' ' . $a->format('F Y');
        }
        if ($a->format('Y-m') === $b->format('Y-m')) {
            return 'From ' . iti_ordinal((int)$a->format('j')) . ' to ' . iti_ordinal((int)$b->format('j')) . ' ' . $b->format('F Y');
        }
        if ($a->format('Y') === $b->format('Y')) {
            return 'From ' . iti_ordinal((int)$a->format('j')) . ' ' . $a->format('F') . ' to '
                 . iti_ordinal((int)$b->format('j')) . ' ' . $b->format('F Y');
        }
        return 'From ' . iti_ordinal((int)$a->format('j')) . ' ' . $a->format('F Y') . ' to '
             . iti_ordinal((int)$b->format('j')) . ' ' . $b->format('F Y');
    }
}

$e  = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$up = fn($v) => function_exists('mb_strtoupper') ? mb_strtoupper((string)$v) : strtoupper((string)$v);

/* ---- easy settings --------------------------------------------------------------- */
$certTitle = 'Certificate';    // big heading
$certSub   = 'of Completion';  // line under the heading ('' to hide)

// Gold background layer (drawn over cert_bg.jpg, under all text and logos).
// Darker gold: use '#E8C766' or raise the opacity. Lighter: lower the opacity (0.30). '' tint = no gold layer.
$goldTint    = '#F2D98A';
$goldOpacity = 0.45;

// Logo white-background removal: raise (e.g. 60) if a faint white edge is still visible.
$logoCutTol  = 40;
/* ---------------------------------------------------------------------------------- */

$fullName = trim(($c['student_title'] ?? '') . ' ' . ($c['student_plain_name'] ?? ($c['student_name'] ?? '')));
$course   = $up(trim((string)($c['course_title'] ?? '')));
$uniFull  = trim((string)($c['student_university'] ?? ''));

// "International College ... (ICBT CAMPUS)"  ->  two lines
$uni1 = $uniFull;
$uni2 = '';
if (preg_match('/^(.*?)\s*(\([^)]*\))\s*$/', $uniFull, $m)) {
    $uni1 = $m[1];
    $uni2 = $m[2];
}

$uni1 = gc_title_case($uni1);

$dates = iti_date_range($c['course_start_date'] ?? null, $c['course_end_date'] ?? null);

// Long text gets a smaller font so it always fits on one line
$len = fn($s) => function_exists('mb_strlen') ? mb_strlen($s) : strlen($s);
$nameLen    = $len($fullName);
$nameSize   = $nameLen <= 24 ? 30 : ($nameLen <= 30 ? 26 : ($nameLen <= 38 ? 22 : 18));
$courseLen  = $len($course);
$courseSize = $courseLen <= 22 ? 18 : ($courseLen <= 30 ? 15 : 12.5);
$univSize   = $len($uni1) <= 36 ? 15.5 : 13;

// Images (fallbacks from public/assets/img/ when nothing is uploaded in Settings)
$bg         = gc_img('cert_bg.jpg');
$seal       = gc_img('seal.png') ?: (string)($seal ?? '');
$logoLeft   = ($logoLeft ?? '')   ?: gc_img('logo_left.png');
$logoCenter = ($logoCenter ?? '') ?: gc_img('logo_center.png');
$logoRight  = ($logoRight ?? '')  ?: gc_img('logo_right.png');

// Remove the white box around the three logos (they sit on the gold background)
$logoLeft   = gc_cut_white((string)$logoLeft,   $logoCutTol);
$logoCenter = gc_cut_white((string)$logoCenter, $logoCutTol);
$logoRight  = gc_cut_white((string)$logoRight,  $logoCutTol);

// Signature block: first line of the title = role, the rest = organisation lines
$sigName  = trim((string)($sig1['name'] ?? ''));
$sigLines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string)($sig1['title'] ?? ''))), 'strlen'));
$sigRole  = $sigLines ? array_shift($sigLines) : '';
if (stripos(implode(' ', $sigLines) . ' ' . $sigRole, 'Irrigation Training') === false) {
    $sigLines = array_merge($sigLines, ['Irrigation Training Institute', 'Irrigation Department', 'Galgamuwa']);
}

// Short verify address under the QR (no certificate ID): config 'verify_short', else derived from verify_url()
$verifyShort = function_exists('config') ? (string)config('verify_short') : '';
if ($verifyShort === '' && function_exists('verify_url')) {
    $verifyShort = preg_replace('#^https?://#i', '', (string)strtok((string)verify_url((string)($c['qr_hash'] ?? '')), '?'));
}
$verifyHtml = $e($verifyShort);
if (strlen($verifyShort) > 30) {
    // break the long link once, after the last "/" that lies within the first ~80% of the text
    $cut = -1;
    for ($i = 0, $n = strlen($verifyShort); $i < $n; $i++) {
        if ($verifyShort[$i] === '/' && $i <= $n * 0.8) {
            $cut = $i;
        }
    }
    if ($cut >= 0) {
        $verifyHtml = $e(substr($verifyShort, 0, $cut + 1)) . '<br>' . $e(substr($verifyShort, $cut + 1));
    }
}
?>
<div class="gc-page<?= !empty($last) ? ' gc-last' : '' ?>">
  <style>

html,body{margin:0;padding:0;}
.gc-page{position:relative;width:210mm;height:296mm;overflow:hidden;background:#F9EECA;page-break-after:always;font-family:'Times',serif;color:#231f1a;text-align:left;}
.gc-last{page-break-after:avoid;}
.gc-t{position:absolute;margin:0;padding:0;white-space:nowrap;font-weight:bold;}
.gc-t sup{font-size:65%;line-height:0;}
.gc-bg{position:absolute;left:0;top:0;width:210mm;height:296mm;}
.gc-gold{position:absolute;left:0;top:0;width:210mm;height:296mm;}
.gc-inst1{left:0;width:595.28pt;top:150.88pt;font-size:16.5pt;line-height:16.5pt;color:#6F4708;letter-spacing:1.16pt;text-align:center;}
.gc-inst2{left:0;width:595.28pt;top:173.75pt;font-size:14.0pt;line-height:14.0pt;color:#6F4708;letter-spacing:3.92pt;text-align:center;}
.gc-title{left:0;width:595.28pt;top:223.97pt;font-size:34.0pt;line-height:34.0pt;color:#9A6A12;letter-spacing:4.76pt;text-align:center;}
.gc-subt{left:0;width:595.28pt;top:264.62pt;font-size:11.5pt;line-height:11.5pt;color:#6F4708;letter-spacing:4.83pt;text-align:center;}
.gc-lead{left:0;width:595.28pt;top:303.63pt;font-size:15.0pt;line-height:15.0pt;color:#5B5247;letter-spacing:0.3pt;text-align:center;font-style:italic;}
.gc-name{left:0;width:595.28pt;top:333.2pt;font-size:30.0pt;line-height:30.0pt;color:#9A6A12;letter-spacing:0.0pt;text-align:center;font-style:italic;}
.gc-sub{left:0;width:595.28pt;top:387.94pt;font-size:15.0pt;line-height:15.0pt;color:#5B5247;letter-spacing:0.0pt;text-align:center;font-style:italic;}
.gc-course{left:0;width:595.28pt;top:417.61pt;font-size:18.0pt;line-height:18.0pt;color:#6F4708;letter-spacing:2.52pt;text-align:center;}
.gc-b{left:0;width:595.28pt;top:457.42pt;font-size:15.0pt;line-height:15.0pt;color:#231F1A;letter-spacing:0.45pt;text-align:center;}
.gc-i{left:0;width:595.28pt;top:477.66pt;font-size:14.0pt;line-height:14.0pt;color:#5B5247;letter-spacing:0.0pt;text-align:center;font-style:italic;}
.gc-univ{left:0;width:595.28pt;top:504.79pt;font-size:15.5pt;line-height:15.5pt;color:#6F4708;letter-spacing:1.24pt;text-align:center;}
.gc-dates{left:0;width:595.28pt;top:545.42pt;font-size:15.0pt;line-height:15.0pt;color:#231F1A;letter-spacing:0.6pt;text-align:center;}
.gc-scan{left:0;width:595.28pt;top:719.99pt;font-size:7.0pt;line-height:7.0pt;color:#6F4708;letter-spacing:1.4pt;text-align:center;}
.gc-sname{left:85.01pt;top:630.83pt;font-size:12pt;line-height:12pt;color:#231F1A;letter-spacing:0.24pt;text-align:left;}
.gc-srole{left:85.01pt;top:648.15pt;font-size:9pt;line-height:9pt;color:#6F4708;letter-spacing:1.26pt;text-align:left;}
.gc-sorg{left:85.01pt;top:663.05pt;font-size:10pt;line-height:14.1pt;color:#5B5247;text-align:left;}
.gc-sigimg{left:87.91pt;top:581.35pt;height:35.84pt;}
.gc-vl{left:237.74pt;width:119.87pt;top:731.23pt;font-size:7pt;line-height:9pt;color:#5B5247;text-align:center;white-space:normal;}
.gc-logo-l{left:144.54pt;top:59.73pt;width:62.23pt;}
.gc-emblem{left:263.72pt;top:48.48pt;width:67.43pt;}
.gc-logo-r{left:388.08pt;top:59.73pt;width:62.13pt;}
.gc-qr{left:263.22pt;top:641.27pt;width:68.93pt;height:68.69pt;}
.gc-seal{left:418.15pt;top:597.27pt;width:118.17pt;}

  </style>

  <?php if ($bg !== ''): ?><img class="gc-bg" src="<?= $bg ?>"><?php endif; ?>
  <?php if ($goldTint !== ''): ?><div class="gc-gold" style="background-color:<?= $e($goldTint) ?>;opacity:<?= (float)$goldOpacity ?>;"></div><?php endif; ?>

  <?php if (!empty($logoLeft)):   ?><img class="gc-t gc-logo-l" src="<?= $logoLeft ?>"><?php endif; ?>
  <?php if (!empty($logoCenter)): ?><img class="gc-t gc-emblem" src="<?= $logoCenter ?>"><?php endif; ?>
  <?php if (!empty($logoRight)):  ?><img class="gc-t gc-logo-r" src="<?= $logoRight ?>"><?php endif; ?>

  <div class="gc-t gc-inst1">IRRIGATION TRAINING INSTITUTE</div>
  <div class="gc-t gc-inst2">GALGAMUWA</div>

  <div class="gc-t gc-title"><?= $e($up($certTitle)) ?></div>
  <?php if ($certSub !== ''): ?><div class="gc-t gc-subt"><?= $e($up($certSub)) ?></div><?php endif; ?>

  <div class="gc-t gc-lead">This is to certify that</div>
  <div class="gc-t gc-name" style="font-size:<?= $nameSize ?>pt;line-height:<?= $nameSize ?>pt;"><?= $e($fullName) ?></div>
  <div class="gc-t gc-sub">Successfully completed the</div>
  <div class="gc-t gc-course" style="font-size:<?= $courseSize ?>pt;line-height:<?= $courseSize ?>pt;letter-spacing:<?= round($courseSize * 0.14, 2) ?>pt;"><?= $e($course) ?></div>

  <div class="gc-t gc-b">Conducted at this Institute</div>
  <?php if ($uniFull !== ''): ?>
    <div class="gc-t gc-i">for the students of</div>
    <div class="gc-t gc-univ" style="<?= $uni2 !== '' ? 'top:497pt;' : '' ?>font-size:<?= $univSize ?>pt;line-height:<?= $univSize ?>pt;"><?= $e($uni1) ?></div>
    <?php if ($uni2 !== ''): ?><div class="gc-t gc-univ" style="top:514pt;font-size:12.5pt;line-height:12.5pt;"><?= $e($uni2) ?></div><?php endif; ?>
  <?php endif; ?>
  <?php if ($dates !== ''): ?><div class="gc-t gc-dates"><?= $dates ?></div><?php endif; ?>

  <?php if (!empty($sig1['img'])): ?><img class="gc-t gc-sigimg" src="<?= $sig1['img'] ?>"><?php endif; ?>
  <div class="gc-t gc-sname"><?= $e($sigName) ?></div>
  <?php if ($sigRole !== ''): ?><div class="gc-t gc-srole"><?= $e($up($sigRole)) ?></div><?php endif; ?>
  <div class="gc-t gc-sorg"><?= implode('<br>', array_map($e, $sigLines)) ?></div>

  <?php if (!empty($qr)): ?>
    <img class="gc-t gc-qr" src="<?= $qr ?>">
    <div class="gc-t gc-scan">SCAN TO VERIFY</div>
    <?php if ($verifyHtml !== ''): ?><div class="gc-t gc-vl"><?= $verifyHtml ?></div><?php endif; ?>
  <?php endif; ?>

  <?php if (!empty($seal)): ?><img class="gc-t gc-seal" src="<?= $seal ?>"><?php endif; ?>
</div>