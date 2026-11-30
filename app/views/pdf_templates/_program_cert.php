<?php
/**
 * app/views/pdf_templates/_program_cert.php   (GOLD design, same look as _iti_printed.php)
 * ONE certificate page in the "Capacity Building Program" format.
 * Variables: $p (row from program_certificates), $last (bool), $qr, $logoLeft, $logoCenter,
 *            $logoRight, $seal, $sigImg
 * Pictures (public/assets/img): cert_bg.jpg, logo_left.png, logo_center.png, logo_right.png,
 *                               seal.png, signature.png (optional)
 * Dompdf-safe: no flex/grid/calc/var().
 *
 * The helper functions below are the same as in _iti_printed.php (guarded with function_exists,
 * so it does not matter which template is loaded first).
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
            $dirs[] = __DIR__;
            $found = '';
            foreach ($dirs as $d) {
                if (is_file($d . '/' . $name)) {
                    $found = $d . '/' . $name;
                    break;
                }
            }
            if ($found === '') {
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
                return true;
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
                    $edge[$ni] = true;
                }
            }
        }

        foreach (array_keys($edge) as $i) {
            $x = $i % $w;
            $y = intdiv($i, $w);
            $c = imagecolorat($out, $x, $y);
            $r = ($c >> 16) & 255;
            $g = ($c >> 8) & 255;
            $b = $c & 255;
            $m = min($r, $g, $b);
            if ($m >= 170) {
                $t = (255 - $m) / 85;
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

$e   = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$len = fn($s) => function_exists('mb_strlen') ? mb_strlen($s) : strlen($s);
$up  = fn($s) => function_exists('mb_strtoupper') ? mb_strtoupper((string)$s) : strtoupper((string)$s);

/* ---- easy settings (keep the same values as in _iti_printed.php) ------------------ */
$certTitle   = 'Certificate';
$certSub     = 'of Participation';   // line under the heading ('' to hide)
$goldTint    = '#F2D98A';
$goldOpacity = 0.45;
$logoCutTol  = 40;
/* ---------------------------------------------------------------------------------- */

$name     = trim((string)preg_replace('/,(?=\S)/u', ', ', (string)$p['recipient_name']));
$label    = trim((string)$p['program_label']);
$title    = $up(trim((string)$p['program_title']));
$datesRaw = trim((string)$p['date_text']);
$dates    = preg_replace('/(\d)(st|nd|rd|th)\b/', '$1<sup>$2</sup>', $e($datesRaw));

$desig = array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$p['designation'])), 'strlen'));

$sigName  = trim((string)$p['signer_name']);
$sigLines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string)$p['signer_title'])), 'strlen'));
$sigRole  = $sigLines ? array_shift($sigLines) : '';

$nameLen   = $len($name);
$nameSize  = $nameLen <= 24 ? 28 : ($nameLen <= 30 ? 24 : ($nameLen <= 38 ? 20 : ($nameLen <= 48 ? 16 : 13)));
$titleLen  = $len($title);
$titleSize = $titleLen <= 40 ? 14 : ($titleLen <= 70 ? 13 : 11.5);
$dateLen   = $len($datesRaw);
$dateSize  = $dateLen <= 30 ? 15 : ($dateLen <= 36 ? 13 : 11);

// ---- even vertical spacing for the program text block (between the name line and the date box) ----
$titleLh    = $titleSize + 4;
$titleLines = max(1, (int)ceil($titleLen * ($titleSize * 0.68 + 1.2) / 395));
$desigRows  = max(1, count($desig));
$hasLabel   = ($label !== '');
$blockH     = 14 + ($hasLabel ? 14 : 0) + $titleLines * $titleLh + 14 + $desigRows * 14.5;
$gapWeights = ($hasLabel ? 1 : 0) + 1 + 2 + 1;           // has->label, label->title, title->conducted (x2), conducted->designation
$areaTop    = 380;                                       // just under the line below the name
$areaH      = 530 - $areaTop;                            // ends ~10pt above the date box
$gap        = max(2, min(9, ($areaH - $blockH) / $gapWeights));
$flowTop    = $areaTop + max(0, ($areaH - $blockH - $gap * $gapWeights) / 2);

// Pictures: Settings first (passed in by the controller), otherwise public/assets/img
$bg         = gc_img('cert_bg.jpg');
$seal       = !empty($seal) ? (string)$seal : gc_img('seal.png');
$sig        = isset($sigImg) ? (string)$sigImg : gc_img('signature.png');
$logoLeft   = !empty($logoLeft)   ? (string)$logoLeft   : gc_img('logo_left.png');
$logoCenter = !empty($logoCenter) ? (string)$logoCenter : gc_img('logo_center.png');
$logoRight  = !empty($logoRight)  ? (string)$logoRight  : gc_img('logo_right.png');

// Remove the white box around the three logos (they sit on the gold background)
$logoLeft   = gc_cut_white($logoLeft,   $logoCutTol);
$logoCenter = gc_cut_white($logoCenter, $logoCutTol);
$logoRight  = gc_cut_white($logoRight,  $logoCutTol);

$qrImg  = (string)($qr ?? '');
$certNo = trim((string)($p['cert_no'] ?? ''));
?>
<div class="gc-page<?= !empty($last) ? ' gc-last' : '' ?>">
  <style>
html,body{margin:0;padding:0;}
.gc-page{position:relative;width:210mm;height:296mm;overflow:hidden;background:#F9EECA;page-break-after:always;font-family:'Times',serif;color:#231f1a;text-align:left;}
.gc-last{page-break-after:avoid;}
.gc-t{position:absolute;margin:0;padding:0;white-space:nowrap;font-weight:bold;}
.gc-t sup,.gp-flow sup{font-size:65%;line-height:0;}
.gc-bg{position:absolute;left:0;top:0;width:210mm;height:296mm;}
.gc-gold{position:absolute;left:0;top:0;width:210mm;height:296mm;}
.gc-inst1{left:0;width:595.28pt;top:150.88pt;font-size:16.5pt;line-height:16.5pt;color:#6F4708;letter-spacing:1.16pt;text-align:center;}
.gc-inst2{left:0;width:595.28pt;top:173.75pt;font-size:14.0pt;line-height:14.0pt;color:#6F4708;letter-spacing:3.92pt;text-align:center;}
.gc-title{left:0;width:595.28pt;top:223.97pt;font-size:34.0pt;line-height:34.0pt;color:#9A6A12;letter-spacing:4.76pt;text-align:center;}
.gc-subt{left:0;width:595.28pt;top:264.62pt;font-size:11.5pt;line-height:11.5pt;color:#6F4708;letter-spacing:4.83pt;text-align:center;}
.gc-lead{left:0;width:595.28pt;top:303.63pt;font-size:15.0pt;line-height:15.0pt;color:#5B5247;letter-spacing:0.3pt;text-align:center;font-style:italic;}
.gc-name{left:0;width:595.28pt;top:333.2pt;color:#9A6A12;letter-spacing:0.0pt;text-align:center;font-style:italic;}
.gc-dates{left:0;width:595.28pt;top:545.42pt;color:#231F1A;letter-spacing:0.6pt;text-align:center;}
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
/* program text block: starts where "Successfully completed the" starts on the student certificate */
.gp-flow{position:absolute;left:0;top:380pt;width:595.28pt;text-align:center;margin:0;padding:0;}
.gp-i{font-style:italic;font-size:12pt;line-height:14pt;color:#5B5247;}
.gp-bi{font-style:italic;font-weight:bold;font-size:12.5pt;line-height:14pt;color:#231F1A;}
.gp-title{font-weight:bold;color:#6F4708;letter-spacing:1pt;margin:0 100pt;}
.gp-d{font-weight:bold;font-size:12pt;line-height:14.5pt;letter-spacing:0.5pt;color:#231F1A;}
  </style>

  <?php if ($bg !== ''): ?><img class="gc-bg" src="<?= $bg ?>"><?php endif; ?>
  <?php if ($goldTint !== ''): ?><div class="gc-gold" style="background-color:<?= $e($goldTint) ?>;opacity:<?= (float)$goldOpacity ?>;"></div><?php endif; ?>

  <?php if ($logoLeft !== ''):   ?><img class="gc-t gc-logo-l" src="<?= $logoLeft ?>"><?php endif; ?>
  <?php if ($logoCenter !== ''): ?><img class="gc-t gc-emblem" src="<?= $logoCenter ?>"><?php endif; ?>
  <?php if ($logoRight !== ''):  ?><img class="gc-t gc-logo-r" src="<?= $logoRight ?>"><?php endif; ?>

  <div class="gc-t gc-inst1">IRRIGATION TRAINING INSTITUTE</div>
  <div class="gc-t gc-inst2">GALGAMUWA</div>

  <div class="gc-t gc-title"><?= $e($up($certTitle)) ?></div>
  <?php if ($certSub !== ''): ?><div class="gc-t gc-subt" style="top:265.6pt;font-size:9.5pt;line-height:9.5pt;letter-spacing:3pt;"><?= $e($up($certSub)) ?></div><?php endif; ?>

  <div class="gc-t gc-lead">This is to certify that</div>
  <div class="gc-t gc-name" style="font-size:<?= $nameSize ?>pt;line-height:<?= $nameSize ?>pt;"><?= $e($name) ?></div>

  <div class="gp-flow" style="top:<?= round($flowTop, 2) ?>pt;">
    <div class="gp-i">has participated in the</div>
    <?php if ($hasLabel): ?><div class="gp-bi" style="margin-top:<?= round($gap, 2) ?>pt;"><?= $e($label) ?></div><?php endif; ?>
    <div class="gp-title" style="margin-top:<?= round($gap, 2) ?>pt;font-size:<?= $titleSize ?>pt;line-height:<?= $titleLh ?>pt;"><?= $e($title) ?></div>
    <div class="gp-i" style="margin-top:<?= round($gap * 2, 2) ?>pt;">conducted at this Institute for</div>
    <div style="margin-top:<?= round($gap, 2) ?>pt;">
      <?php foreach ($desig as $line): ?>
        <?php if (strtolower($line) === 'of'): ?>
          <div class="gp-i" style="line-height:14.5pt;">of</div>
        <?php else: ?>
          <div class="gp-d"><?= $e($line) ?></div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="gc-t gc-dates" style="font-size:<?= $dateSize ?>pt;line-height:<?= $dateSize ?>pt;"><?= $dates ?></div>

  <?php if ($sig !== ''): ?><img class="gc-t gc-sigimg" src="<?= $sig ?>"><?php endif; ?>
  <div class="gc-t gc-sname"><?= $e($sigName) ?></div>
  <?php if ($sigRole !== ''): ?><div class="gc-t gc-srole"><?= $e($up($sigRole)) ?></div><?php endif; ?>
  <div class="gc-t gc-sorg"><?= implode('<br>', array_map($e, $sigLines)) ?></div>

  <?php if ($qrImg !== ''): ?>
    <img class="gc-t gc-qr" src="<?= $qrImg ?>">
    <div class="gc-t gc-scan">SCAN TO VERIFY</div>
    <?php if ($certNo !== ''): ?><div class="gc-t gc-vl"><?= $e($certNo) ?></div><?php endif; ?>
  <?php endif; ?>

  <?php if ($seal !== ''): ?><img class="gc-t gc-seal" src="<?= $seal ?>"><?php endif; ?>
</div>