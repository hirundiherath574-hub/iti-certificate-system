<?php
/**
 * add_program_menu.php  -  run ONCE from the project folder (C:\xampp\htdocs\iti-certificate-system):
 *     C:\xampp\php\php.exe add_program_menu.php
 * It copies the "Single certificate" sidebar item, makes the copy point to
 * programs/create with the text "Program certificate", and inserts it right below.
 * A backup (file.bak) is made first. Safe to run twice.
 */
$dir   = __DIR__ . '/app/views/layout';
$files = glob($dir . '/*.php') ?: [];
if (!$files) {
    exit("Folder not found or empty: $dir\nRun this from the iti-certificate-system folder.\n");
}

foreach ($files as $file) {
    $s = file_get_contents($file);
    if (strpos($s, 'Single certificate') === false) {
        continue;
    }
    if (strpos($s, 'Program certificate') !== false) {
        exit("Already added in " . basename($file) . ". Nothing to do.\n");
    }

    $pos    = strpos($s, 'Single certificate');
    $aStart = strrpos(substr($s, 0, $pos), '<a');
    $aEndP  = strpos($s, '</a>', $pos);
    if ($aStart === false || $aEndP === false) {
        exit("Found the text in " . basename($file) . " but not as a link. Send me this file.\n");
    }
    $start = $aStart;
    $end   = $aEndP + 4;

    // include a wrapping <li> ... </li> when there is one
    if (preg_match('/<li\b[^>]*>\s*$/', substr($s, max(0, $start - 200), min(200, $start)), $m)
        && preg_match('/^\s*<\/li>/', substr($s, $end, 20), $m2)) {
        $start -= strlen($m[0]) - strlen(ltrim($m[0]));
        $start  = strrpos(substr($s, 0, $aStart), '<li');
        $end   += strlen($m2[0]);
    }

    $block = substr($s, $start, $end - $start);
    $new   = preg_replace('/href="[^"]*"/', 'href="index.php?r=programs%2Fcreate"', $block, 1);
    $new   = str_replace(
        ['Single certificate', 'certificates/single', 'certificates%2Fsingle'],
        ['Program certificate', 'programs/create', 'programs%2Fcreate'],
        $new
    );

    // same indentation as the original
    $lineStart = strrpos(substr($s, 0, $start), "\n");
    $indent    = $lineStart === false ? '' : substr($s, $lineStart + 1, $start - $lineStart - 1);
    if (trim($indent) !== '') {
        $indent = '';
    }

    copy($file, $file . '.bak');
    $s = substr($s, 0, $end) . "\n" . $indent . $new . substr($s, $end);
    file_put_contents($file, $s);
    exit("Done. Added 'Program certificate' to " . basename($file) . " (backup: " . basename($file) . ".bak)\nNow press Ctrl+F5 in the browser.\n");
}
exit("Could not find 'Single certificate' in app/views/layout/*.php.\nSend me the sidebar file and I will add the link by hand.\n");