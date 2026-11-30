<?php
// Main application settings. Edit these for your institute.

/* ------------------------------------------------------------------------------------
 * LIVE HOSTING: host karapu gaman methana domain eka danna (quotes athule), e.g.
 *     $LIVE_BASE_URL = 'https://certificates.your-domain.lk';          // public/ = document root
 *     $LIVE_BASE_URL = 'https://your-domain.lk/iti-certificate-system/public';
 * Host karanna kalin eka '' widihata thiyanna.
 * ------------------------------------------------------------------------------------ */
$LIVE_BASE_URL = '';

/* ------------------------------------------------------------------------------------
 * LOCAL TEST: site eka localhost eken open karapu welawata QR eka "localhost" wenna
 * epa (phone eken open wenne nehe). Ekata laptop eke WiFi/LAN IP eka automatically
 * gannawa. Domain ekakin open karapu welawata meka wada karanne nehe.
 * ------------------------------------------------------------------------------------ */
$baseUrl = $LIVE_BASE_URL;
if ($baseUrl === '' && PHP_SAPI !== 'cli') {
    $hostHeader = (string)($_SERVER['HTTP_HOST'] ?? '');
    $hostOnly   = strtolower((string)preg_replace('/:\d+$/', '', $hostHeader));
    if ($hostOnly === 'localhost' || $hostOnly === '127.0.0.1' || $hostOnly === '::1') {
        $ip = @gethostbyname((string)gethostname());
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && strpos($ip, '127.') !== 0) {
            $port    = preg_match('/:(\d+)$/', $hostHeader, $m) ? ':' . $m[1] : '';
            $https   = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
            $path    = rtrim(str_replace('\\', '/', dirname((string)($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
            $baseUrl = ($https ? 'https' : 'http') . '://' . $ip . $port . $path;
        }
    }
}

return [
    'app_name'     => 'ITI Certificate System Galgamuwa',
    'institute'    => 'Irrigation Training Institute - Galgamuwa',
    'cert_prefix'  => 'ITI-GAL-2026-',   // certificate numbers: ITI-GAL-2026-0001

    // QR / verify link eke base URL eka (uda thiyena $LIVE_BASE_URL / auto IP walin enawa).
    // '' = auto-detect (HTTP_HOST eka use karanawa).
    'base_url'     => $baseUrl,

    // Student certificate eke QR yatath print wena short verify address eka (http:// nathuwa).
    // Live hosting karanakota hari domain eka danna, e.g. 'your-domain.lk/verify'
    'verify_short' => 'iti.example.lk/verify',

    'signatory_1_name'  => 'Eng. P. Rasikaran',
    'signatory_1_title' => 'Director',
    'signatory_2_name'  => 'Eng. S. Rajkumar',
    'signatory_2_title' => 'Chief Engineer',
];