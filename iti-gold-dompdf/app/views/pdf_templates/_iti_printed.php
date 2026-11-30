<?php
/**
 * app/views/pdf_templates/_iti_printed.php   (GOLD design, Dompdf-safe)
 * ONE certificate page (ITI Galgamuwa printed format). Included by PdfService::fragment().
 *
 * Available variables: $c (certificate row), $qr, $logoLeft, $logoCenter, $logoRight,
 *                      $seal, $sig1, $sig2, $last
 *
 * Self-contained: all styles are inside this file (classes "gc-"), so _style.css is not needed
 * for this page. Images come from public/assets/img/ (see the list in README.txt).
 * Dompdf notes: no flex/grid/gradients/calc/var() are used on purpose.
 */

if (!function_exists('gc_img')) {
    /** data: URI for an image in public/assets/img/ (tries img_data_uri(), then reads the file directly). */
    function gc_img(string $name): string
    {
        static $cache = [];
        if (isset($cache[$name])) {
            return $cache[$name];
        }
        $v = function_exists('img_data_uri') ? (string)img_data_uri($name) : '';
        if ($v === '') {
            $dirs = [];
            if (defined('ROOT_PATH')) {
                $dirs[] = ROOT_PATH . '/public/assets/img';
                $dirs[] = ROOT_PATH . '/assets/img';
            }
            $dirs[] = dirname(__DIR__, 3) . '/public/assets/img';
            foreach ($dirs as $d) {
                $f = $d . '/' . $name;
                if (is_file($f)) {
                    $v = 'data:image/png;base64,' . base64_encode((string)file_get_contents($f));
                    break;
                }
            }
        }
        return $cache[$name] = $v;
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

$e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

/* ---- easy settings --------------------------------------------------------------- */
$paper     = '#FFFFFF';        // page colour (the old test template used cream: #F7E9BC)
$certTitle = 'Certificate';    // big heading
$certSub   = 'of Completion';  // line under the heading ('' to hide)
/* ---------------------------------------------------------------------------------- */

$fullName = trim(($c['student_title'] ?? '') . ' ' . ($c['student_plain_name'] ?? ($c['student_name'] ?? '')));
$course   = $c['course_title'] ?? '';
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

// Long names get a smaller font so they always fit on one line
$nameLen  = function_exists('mb_strlen') ? mb_strlen($fullName) : strlen($fullName);
$nameSize = $nameLen <= 24 ? 30 : ($nameLen <= 30 ? 26 : ($nameLen <= 38 ? 22 : 18));

// Images (fallbacks from public/assets/img/ when nothing is uploaded in Settings)
$seal     = $seal ?: gc_img('seal.png');
$frameImg = gc_img('border-gold-a4.png');
$wmImg    = gc_img('watermark-pdf.png');
$imgDiv   = gc_img('gc-divider.png');
$imgNl    = gc_img('gc-nameline.png');
$imgLl    = gc_img('gc-line-l.png');
$imgLr    = gc_img('gc-line-r.png');
$imgSl    = gc_img('gc-signline.png');

// Signature block: first line of the title = role, the rest = organisation lines
$sigName  = trim((string)($sig1['name'] ?? ''));
$sigLines = array_values(array_filter(array_map('trim', preg_split('/\R/', (string)($sig1['title'] ?? ''))), 'strlen'));
$sigRole  = $sigLines ? array_shift($sigLines) : '';
if (stripos(implode(' ', $sigLines) . ' ' . $sigRole, 'Irrigation Training') === false) {
    $sigLines = array_merge($sigLines, ['Irrigation Training Institute', 'Irrigation Department', 'Galgamuwa']);
}
$sigTop = !empty($sig1['img']) ? 207 : 218;   // mm from the top of the page

// Short verify address under the QR (no certificate ID): config 'verify_short', else derived from verify_url()
$verifyShort = function_exists('config') ? (string)config('verify_short') : '';
if ($verifyShort === '' && function_exists('verify_url')) {
    $verifyShort = preg_replace('#^https?://#i', '', (string)strtok((string)verify_url((string)($c['qr_hash'] ?? '')), '?'));
}
$verifyHtml = $e($verifyShort);
if (strlen($verifyShort) > 30) {
    // break the long link once, after the last "/" that lies within the first ~70% of the text
    $cut = -1;
    for ($i = 0, $n = strlen($verifyShort); $i < $n; $i++) {
        if ($verifyShort[$i] === '/' && $i <= $n * 0.7) {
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
.gc-page{position:relative;width:210mm;height:296mm;overflow:hidden;background:<?= $e($paper) ?>;page-break-after:always;font-family:'Times',serif;color:#231f1a;text-align:left;}
.gc-last{page-break-after:avoid;}
.gc-border{position:absolute;left:0;top:0;width:210mm;height:297mm;}
.gc-fb{position:absolute;left:7mm;top:7mm;width:190mm;height:276mm;border:3pt double #b8862a;}
.gc-wm{position:absolute;left:49mm;top:84mm;width:112mm;}
.gc-logo-l{position:absolute;left:51mm;top:20.5mm;height:22mm;}
.gc-emblem{position:absolute;left:93mm;top:17mm;height:29mm;}
.gc-logo-r{position:absolute;left:137mm;top:20.5mm;height:22mm;}
.gc-flow{position:absolute;left:24mm;top:51mm;width:162mm;text-align:center;}
.gc-inst{font-size:16pt;font-weight:bold;letter-spacing:1.3pt;line-height:1.35;color:#6f4708;text-transform:uppercase;}
.gc-inst2{font-size:13pt;letter-spacing:5pt;}
.gc-orn{margin-top:3mm;text-align:center;}
.gc-orn img{width:96mm;height:4mm;}
.gc-title{margin-top:3mm;font-size:38pt;font-weight:bold;letter-spacing:6pt;padding-left:6pt;line-height:1.1;color:#9a6a12;text-transform:uppercase;}
.gc-subt{width:120mm;margin:1.5mm auto 0 auto;border-collapse:collapse;}
.gc-subt td{padding:0;vertical-align:middle;}
.gc-subt td.l{width:24mm;text-align:right;}
.gc-subt td.r{width:24mm;text-align:left;}
.gc-subt td.t{text-align:center;font-size:11pt;font-weight:bold;letter-spacing:4.5pt;color:#6f4708;text-transform:uppercase;padding:0 3mm 0 7.5pt;}
.gc-subt img{width:22mm;height:.6mm;}
.gc-lead{margin-top:7mm;font-size:15pt;font-style:italic;font-weight:bold;color:#5b5247;}
.gc-name{margin-top:3mm;font-style:italic;font-weight:bold;color:#9a6a12;line-height:1.15;}
.gc-nl{margin-top:1.5mm;text-align:center;}
.gc-nl img{width:112mm;height:.55mm;}
.gc-sub{margin-top:4mm;font-size:15pt;font-style:italic;font-weight:bold;color:#5b5247;}
.gc-course{margin-top:3.5mm;font-size:18pt;font-weight:bold;letter-spacing:2.2pt;line-height:1.25;color:#6f4708;text-transform:uppercase;}
.gc-b{margin-top:5mm;font-size:15pt;font-weight:bold;letter-spacing:.4pt;}
.gc-i{margin-top:1mm;font-size:14pt;font-style:italic;font-weight:bold;color:#5b5247;}
.gc-univ{margin-top:3mm;font-size:15.5pt;font-weight:bold;letter-spacing:1pt;line-height:1.3;color:#6f4708;}
.gc-univ2{margin-top:1mm;font-size:13.5pt;}
.gc-dates{width:118mm;margin:5mm auto 0 auto;padding:2.2mm 0;border-top:.4mm solid #c99a2e;border-bottom:.4mm solid #c99a2e;font-size:15pt;font-weight:bold;letter-spacing:.5pt;}
.gc-sign{position:absolute;left:30mm;width:62mm;font-size:10pt;line-height:1.4;text-align:left;}
.gc-sign img.sg{height:11mm;margin-bottom:1mm;}
.gc-sign img.ln{width:54mm;height:.5mm;margin-bottom:2mm;}
.gc-sign .nm{font-size:12pt;font-weight:bold;}
.gc-sign .rl{font-size:9pt;font-weight:bold;letter-spacing:1.4pt;color:#6f4708;text-transform:uppercase;margin:.4mm 0 .8mm 0;}
.gc-sign .og{font-weight:bold;color:#5b5247;}
.gc-qr{position:absolute;left:77mm;top:225mm;width:56mm;text-align:center;}
.gc-qrf{width:25mm;margin:0 auto 1.4mm auto;padding:1.6mm;background:#ffffff;border:.3mm solid #c99a2e;}
.gc-qrf img{width:25mm;height:25mm;}
.gc-scan{font-size:7pt;font-weight:bold;letter-spacing:1.6pt;color:#6f4708;text-transform:uppercase;}
.gc-vl{margin-top:.8mm;font-size:6.4pt;font-weight:bold;color:#5b5247;line-height:1.3;}
.gc-seal{position:absolute;left:151mm;top:214mm;width:35mm;}

  </style>

  <?php if (!empty($frameImg)): ?><img class="gc-border" src="<?= $frameImg ?>"><?php else: ?><div class="gc-fb"></div><?php endif; ?>
  <?php if (!empty($wmImg)): ?><img class="gc-wm" src="<?= $wmImg ?>"><?php endif; ?>

  <?php if (!empty($logoLeft)):   ?><img class="gc-logo-l" src="<?= $logoLeft ?>"><?php endif; ?>
  <?php if (!empty($logoCenter)): ?><img class="gc-emblem" src="<?= $logoCenter ?>"><?php endif; ?>
  <?php if (!empty($logoRight)):  ?><img class="gc-logo-r" src="<?= $logoRight ?>"><?php endif; ?>

  <div class="gc-flow">
    <div class="gc-inst">IRRIGATION TRAINING INSTITUTE<div class="gc-inst2">GALGAMUWA</div></div>
    <?php if (!empty($imgDiv)): ?><div class="gc-orn"><img src="<?= $imgDiv ?>"></div><?php endif; ?>

    <div class="gc-title"><?= $e($certTitle) ?></div>
    <?php if ($certSub !== ''): ?>
    <table class="gc-subt"><tr>
      <td class="l"><?php if (!empty($imgLl)): ?><img src="<?= $imgLl ?>"><?php endif; ?></td>
      <td class="t"><?= $e($certSub) ?></td>
      <td class="r"><?php if (!empty($imgLr)): ?><img src="<?= $imgLr ?>"><?php endif; ?></td>
    </tr></table>
    <?php endif; ?>

    <div class="gc-lead">This is to certify that</div>
    <div class="gc-name" style="font-size:<?= $nameSize ?>pt;"><?= $e($fullName) ?></div>
    <?php if (!empty($imgNl)): ?><div class="gc-nl"><img src="<?= $imgNl ?>"></div><?php endif; ?>
    <div class="gc-sub">Successfully completed the</div>
    <div class="gc-course"><?= $e($course) ?></div>
    <div class="gc-b">Conducted at this Institute</div>
    <div class="gc-i">for the students of</div>
    <div class="gc-univ"><?= $e($uni1) ?></div>
    <?php if ($uni2 !== ''): ?><div class="gc-univ gc-univ2"><?= $e($uni2) ?></div><?php endif; ?>
    <?php if ($dates !== ''): ?><div class="gc-dates"><?= $dates ?></div><?php endif; ?>
  </div>

  <div class="gc-sign" style="top:<?= $sigTop ?>mm;">
    <?php if (!empty($sig1['img'])): ?><img class="sg" src="<?= $sig1['img'] ?>"><br><?php endif; ?>
    <?php if (!empty($imgSl)): ?><img class="ln" src="<?= $imgSl ?>"><br><?php endif; ?>
    <div class="nm"><?= $e($sigName) ?></div>
    <?php if ($sigRole !== ''): ?><div class="rl"><?= $e($sigRole) ?></div><?php endif; ?>
    <div class="og"><?= implode('<br>', array_map($e, $sigLines)) ?></div>
  </div>

  <?php if (!empty($qr)): ?>
  <div class="gc-qr">
    <div class="gc-qrf"><img src="<?= $qr ?>"></div>
    <div class="gc-scan">Scan to verify</div>
    <?php if ($verifyHtml !== ''): ?><div class="gc-vl"><?= $verifyHtml ?></div><?php endif; ?>
  </div>
  <?php endif; ?>

  <?php if (!empty($seal)): ?><img class="gc-seal" src="<?= $seal ?>"><?php endif; ?>
</div>
