<?php
require __DIR__ . '/../app/bootstrap.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Frame-Options: DENY');                          // nobody else may embed this page
header("Content-Security-Policy: frame-ancestors 'none'");

/* ---- Abuse limits (per visitor IP). Raise them if many people share one network/IP. ---- */
const VF_ALL_MAX     = 120;   // requests allowed per minute
const VF_FAIL_MAX    = 20;    // failed lookups (wrong / damaged codes) allowed ...
const VF_FAIL_WINDOW = 600;   // ... per 10 minutes

/**
 * Tiny per-IP counter kept in files under storage/ratelimit (no extra setup needed).
 * Records a hit when $add is true and returns how many hits the IP has in the last $window seconds.
 */
function vf_rl(string $bucket, int $window, bool $add): int
{
    $dir = (defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__)) . '/storage/ratelimit';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        return 0;                                          // cannot store counters: never block anyone
    }
    $file = $dir . '/' . $bucket . '_' . sha1($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '.json';
    $fh = @fopen($file, 'c+');
    if (!$fh) {
        return 0;
    }
    flock($fh, LOCK_EX);
    $hits = json_decode(stream_get_contents($fh) ?: '[]', true);
    $now = time();
    $hits = is_array($hits)
        ? array_values(array_filter($hits, fn($t) => is_int($t) && $t > $now - $window))
        : [];
    if ($add) {
        $hits[] = $now;
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($hits));
    flock($fh, LOCK_UN);
    fclose($fh);
    return count($hits);
}

function vf_too_many(): void
{
    http_response_code(429);
    header('Retry-After: 60');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex, nofollow"><title>Too many requests</title></head>'
        . '<body style="font-family:Segoe UI,Arial,sans-serif;background:#eef1f6;padding:40px 16px;text-align:center;color:#1c2330">'
        . '<h1 style="font-size:22px">Too many requests</h1>'
        . '<p>Please wait a minute and try again. If you keep seeing this, contact the institute.</p></body></html>';
    exit;
}

/** 1 => 1<sup>st</sup> */
function vf_ord(string $d): string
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

/** "22nd to 27th May 2026" (safe HTML built only from dates) */
function vf_range(?string $a, ?string $b): string
{
    $ta = $a ? strtotime($a) : false;
    $tb = $b ? strtotime($b) : false;
    if (!$ta || !$tb) {
        return '';
    }
    if ($ta === $tb) {
        return vf_ord($a) . ' ' . date('F Y', $ta);
    }
    if (date('Y-m', $ta) === date('Y-m', $tb)) {
        return vf_ord($a) . ' to ' . vf_ord($b) . ' ' . date('F Y', $tb);
    }
    return vf_ord($a) . ' ' . date('F Y', $ta) . ' to ' . vf_ord($b) . ' ' . date('F Y', $tb);
}

/** Relative image URL if the file exists, otherwise '' */
function vf_img(string $file): string
{
    return is_file(__DIR__ . '/assets/img/' . $file) ? 'assets/img/' . $file : '';
}

// Stop clearly abusive visitors before doing any database or PDF work
if (vf_rl('all', 60, true) > VF_ALL_MAX || vf_rl('fail', VF_FAIL_WINDOW, false) >= VF_FAIL_MAX) {
    vf_too_many();
}

$hash = strtolower(trim((string)($_GET['h'] ?? '')));
$state = 'invalid';   // valid | revoked | notfound | invalid | error
$c = null;

if ($hash !== '' && preg_match('/^[a-f0-9]{32}$/', $hash)) {
    try {
        $c = Certificate::findByHash($hash);
        if (!$c || $c['status'] === 'draft') {
            $state = 'notfound';
            $c = null;
        } elseif ($c['status'] === 'revoked') {
            $state = 'revoked';
        } else {
            $state = 'valid';
        }
    } catch (Throwable $e) {
        error_log('verify.php: ' . $e->getMessage());
        $state = 'error';
        $c = null;
    }
}

if ($state === 'notfound' || $state === 'invalid') {
    vf_rl('fail', VF_FAIL_WINDOW, true);   // counts towards the failed-lookup limit
    http_response_code(404);
} elseif ($state === 'error') {
    http_response_code(503);
}

// The certificate itself (same layout as the PDF), shown below the details.
$certHtml = '';
if ($c && in_array($state, ['valid', 'revoked'], true)) {
    try {
        $certHtml = (new PdfService())->html([$c]);
    } catch (Throwable $e) {
        error_log('verify.php certificate preview failed: ' . $e->getMessage());
        $certHtml = '';
    }
}

$banner = [
    'valid'    => ['ok',   '&#10003;', 'Certificate verified', 'This certificate is genuine and was issued by the institute.'],
    'revoked'  => ['bad',  '&#10005;', 'Certificate revoked', 'This certificate has been revoked and is no longer valid.'],
    'notfound' => ['warn', '!',        'Certificate not found', 'No valid certificate was found for this code. It may be fake or the QR code may be damaged. Please contact the institute.'],
    'invalid'  => ['warn', '!',        'Invalid verification link', 'Please scan the QR code printed on the certificate again.'],
    'error'    => ['warn', '!',        'Temporarily unavailable', 'The verification service could not be reached. Please try again in a few minutes.'],
][$state];

$logos = array_values(array_filter([vf_img('logo_left.png'), vf_img('logo_center.png'), vf_img('logo_right.png')]));
$now = new DateTime('now', new DateTimeZone('Asia/Colombo'));
$range = $c ? vf_range($c['course_start_date'] ?? null, $c['course_end_date'] ?? null) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Certificate verification - <?= e(config('institute')) ?></title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; background: #eef1f6; font-family: "Segoe UI", Arial, sans-serif; color: #1c2330; padding: 24px 14px; }
    .wrap { max-width: 720px; margin: 0 auto; }
    .card { background: #fff; border-radius: 12px; box-shadow: 0 2px 12px rgba(20, 40, 80, .1); overflow: hidden; margin-bottom: 18px; }
    .head { padding: 22px 22px 14px; text-align: center; border-bottom: 1px solid #eef0f4; }
    .logos { display: flex; justify-content: center; align-items: center; gap: 16px; margin-bottom: 12px; }
    .logos img { height: 54px; width: auto; }
    .inst { font-weight: 700; font-size: 15px; letter-spacing: .3px; color: #1a3c6e; text-transform: uppercase; }
    .sub { font-size: 13px; color: #667; margin-top: 2px; }
    .banner { padding: 22px; text-align: center; }
    .banner .icon { width: 58px; height: 58px; border-radius: 50%; margin: 0 auto 10px; display: flex;
        align-items: center; justify-content: center; font-size: 30px; font-weight: 700; color: #fff; }
    .banner h1 { margin: 0 0 6px; font-size: 22px; }
    .banner p { margin: 0; font-size: 14px; line-height: 1.5; }
    .ok { background: #e8f6ea; } .ok .icon { background: #2e7d32; } .ok h1 { color: #1f6b2a; }
    .bad { background: #fdeceb; } .bad .icon { background: #b3261e; } .bad h1 { color: #a3231b; }
    .warn { background: #fff6dc; } .warn .icon { background: #c9a227; } .warn h1 { color: #7a5f00; }
    dl { margin: 0; padding: 6px 22px 16px; }
    .row { display: flex; justify-content: space-between; gap: 16px; padding: 11px 0; border-bottom: 1px solid #eef0f4; font-size: 14px; }
    .row:last-child { border-bottom: 0; }
    dt { color: #667; flex: 0 0 38%; }
    dd { margin: 0; text-align: right; font-weight: 600; flex: 1; word-break: break-word; }
    .foot { padding: 12px 22px 18px; font-size: 12px; color: #778; text-align: center; line-height: 1.5; }
    .cert-title { padding: 14px 22px 0; font-size: 14px; color: #667; text-align: center; }
    .cert-box { position: relative; overflow: hidden; margin: 12px; background: #fff; border: 1px solid #dfe3ea; }
    .cert-box iframe { position: absolute; left: 0; top: 0; width: 794px; height: 1123px; border: 0;
        transform-origin: 0 0; background: #fff; }
    .stamp { position: absolute; left: 0; right: 0; top: 40%; text-align: center; pointer-events: none;
        font-size: clamp(36px, 13vw, 96px); font-weight: 800; color: rgba(179, 38, 30, .55);
        transform: rotate(-22deg); letter-spacing: 6px; }
</style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <div class="head">
            <?php if ($logos): ?>
                <div class="logos"><?php foreach ($logos as $l): ?><img src="<?= e($l) ?>" alt=""><?php endforeach; ?></div>
            <?php endif; ?>
            <div class="inst"><?= e(config('institute')) ?></div>
            <div class="sub">Certificate verification</div>
        </div>

        <div class="banner <?= e($banner[0]) ?>">
            <div class="icon"><?= $banner[1] ?></div>
            <h1><?= e($banner[2]) ?></h1>
            <p><?= e($banner[3]) ?></p>
        </div>

        <?php if ($c): ?>
        <dl>
            <div class="row"><dt>Certificate No</dt><dd><?= e($c['cert_no']) ?></dd></div>
            <div class="row"><dt>Awarded to</dt><dd><?= e($c['student_name']) ?></dd></div>
            <div class="row"><dt>Training</dt><dd><?= e($c['course_title']) ?></dd></div>
            <?php if (!empty($c['student_university'])): ?>
                <div class="row"><dt>University</dt><dd><?= e($c['student_university']) ?></dd></div>
            <?php endif; ?>
            <?php if ($range !== ''): ?>
                <div class="row"><dt>Training period</dt><dd><?= $range ?></dd></div>
            <?php endif; ?>
            <div class="row"><dt>Date of issue</dt><dd><?= e(fmt_date($c['issued_date'])) ?></dd></div>
            <?php if (!empty($c['grade'])): ?>
                <div class="row"><dt>Result</dt><dd><?= e($c['grade']) ?></dd></div>
            <?php endif; ?>
            <div class="row"><dt>Status</dt><dd><?= $state === 'valid' ? 'Valid' : 'Revoked' ?></dd></div>
            <?php if ($state === 'revoked' && !empty($c['revoked_at'])): ?>
                <div class="row"><dt>Revoked on</dt><dd><?= e(fmt_date(substr((string)$c['revoked_at'], 0, 10))) ?></dd></div>
            <?php endif; ?>
        </dl>
        <?php endif; ?>

        <div class="foot">
            Checked on <?= e($now->format('j F Y, g:i A')) ?><br>
            If the details above do not match the certificate you hold, please contact the institute.
        </div>
    </div>

    <?php if ($certHtml !== ''): ?>
    <div class="card">
        <div class="cert-title">The certificate</div>
        <div class="cert-box" id="certBox">
            <iframe id="certFrame" title="Certificate" sandbox
                    srcdoc="<?= htmlspecialchars($certHtml, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"></iframe>
            <?php if ($state === 'revoked'): ?><div class="stamp">REVOKED</div><?php endif; ?>
        </div>
    </div>
    <script>
    (function () {
        var box = document.getElementById('certBox');
        var frame = document.getElementById('certFrame');
        function fit() {
            var s = Math.min(1, box.clientWidth / 794);
            frame.style.transform = 'scale(' + s + ')';
            box.style.height = Math.ceil(1123 * s) + 'px';
        }
        fit();
        window.addEventListener('resize', fit);
    })();
    </script>
    <?php endif; ?>
</div>
</body>
</html>