<?php
class SettingsController
{
    /** key => [file name, label, hint] */
    private const IMAGES = [
        'logo_left'   => ['logo_left.png',   'Left logo',          'Institute emblem, printed at the top left of the certificate'],
        'logo_center' => ['logo_center.png', 'Centre logo',        'State emblem, printed at the top centre'],
        'logo_right'  => ['logo_right.png',  'Right logo',         'ITI logo, printed at the top right'],
        'signature'   => ['signature.png',   'Director signature', 'A transparent PNG works best. Printed above the Director name'],
        'seal'        => ['seal.png',        'Institute seal',     'A transparent PNG works best. Printed at the bottom right'],
        'bg_front'    => ['bg_front.png',    'Watermark photo',    'Building photo, shown faded at the bottom of the certificate'],
    ];

    /** Used when a key has not been saved in app/config/app.php yet. */
    private const DEFAULTS = [
        'institute_address' => '',
        'institute_phone'   => '',
        'institute_email'   => '',
        'cert_footer'       => '',
        'signatory_2_name'  => '',
        'signatory_2_title' => '',
        'timezone'          => 'Asia/Colombo',
        'dashboard_rows'    => 5,
        'max_failed_logins' => 5,
    ];

    public function __construct()
    {
        require_role('admin');
    }

    private function configPath(): string
    {
        return ROOT_PATH . '/app/config/app.php';
    }

    private function imageDir(): string
    {
        return ROOT_PATH . '/public/assets/img/';
    }

    private function cfg(): array
    {
        $c = is_file($this->configPath()) ? require $this->configPath() : [];
        return is_array($c) ? $c : [];
    }

    private function clean(string $v): string
    {
        return trim((string)preg_replace('/[\x00-\x1F\x7F]/u', '', $v));
    }

    public function index(): void
    {
        $dir = $this->imageDir();
        $files = [];
        foreach (self::IMAGES as $key => [$file]) {
            $p = $dir . $file;
            if ($key === 'bg_front' && !is_file($p) && is_file($dir . 'bg_front.jpg')) {
                $file = 'bg_front.jpg';
                $p = $dir . $file;
            }
            $files[$key] = is_file($p) ? ['file' => $file, 'v' => (int)filemtime($p)] : null;
        }
        view('settings/index', [
            'title' => 'Settings',
            'cfg' => array_merge(self::DEFAULTS, $this->cfg()),
            'images' => self::IMAGES,
            'files' => $files,
            'writable' => is_writable($this->configPath()),
            'timezones' => DateTimeZone::listIdentifiers(),
        ]);
    }

    public function save(): void
    {
        if (!is_post()) {
            not_found();
        }
        $in = [
            'app_name'          => $this->clean((string)post('app_name')),
            'institute'         => $this->clean((string)post('institute')),
            'institute_address' => $this->clean((string)post('institute_address')),
            'institute_phone'   => $this->clean((string)post('institute_phone')),
            'institute_email'   => $this->clean((string)post('institute_email')),
            'cert_prefix'       => $this->clean((string)post('cert_prefix')),
            'cert_footer'       => $this->clean((string)post('cert_footer')),
            'base_url'          => rtrim($this->clean((string)post('base_url')), '/'),
            'signatory_1_name'  => $this->clean((string)post('signatory_1_name')),
            'signatory_1_title' => $this->clean((string)post('signatory_1_title')),
            'signatory_2_name'  => $this->clean((string)post('signatory_2_name')),
            'signatory_2_title' => $this->clean((string)post('signatory_2_title')),
            'timezone'          => $this->clean((string)post('timezone')),
        ];
        $rows  = $this->clean((string)post('dashboard_rows'));
        $fails = $this->clean((string)post('max_failed_logins'));

        $err = [];
        if ($in['app_name'] === '' || mb_strlen($in['app_name']) > 100) {
            $err[] = 'System name is required (up to 100 characters).';
        }
        if ($in['institute'] === '' || mb_strlen($in['institute']) > 150) {
            $err[] = 'Institute name is required (up to 150 characters).';
        }
        if (mb_strlen($in['institute_address']) > 200) {
            $err[] = 'Address is too long (up to 200 characters).';
        }
        if ($in['institute_phone'] !== '' && !preg_match('/^[0-9+()\s-]{3,30}$/', $in['institute_phone'])) {
            $err[] = 'Phone may contain only numbers, spaces, + ( ) and - (up to 30 characters).';
        }
        if ($in['institute_email'] !== '' && (mb_strlen($in['institute_email']) > 100 || !filter_var($in['institute_email'], FILTER_VALIDATE_EMAIL))) {
            $err[] = 'Enter a valid institute email address.';
        }
        if (!preg_match('/^[A-Za-z0-9_-]{1,30}$/', $in['cert_prefix'])) {
            $err[] = 'Certificate prefix may contain only letters, numbers, - and _ (up to 30 characters), for example ITI-GAL-2026-';
        }
        if (mb_strlen($in['cert_footer']) > 150) {
            $err[] = 'Certificate footer text is too long (up to 150 characters).';
        }
        if ($in['base_url'] !== '' && !preg_match('#^https?://[^\s"\'<>]+$#i', $in['base_url'])) {
            $err[] = 'Base URL must start with http:// or https:// (or be left empty).';
        }
        if ($in['signatory_1_name'] === '' || mb_strlen($in['signatory_1_name']) > 100) {
            $err[] = 'Director name is required (up to 100 characters).';
        }
        if (mb_strlen($in['signatory_1_title']) > 100) {
            $err[] = 'Director title is too long (up to 100 characters).';
        }
        if (mb_strlen($in['signatory_2_name']) > 100 || mb_strlen($in['signatory_2_title']) > 100) {
            $err[] = 'Second signatory name and title must be up to 100 characters each.';
        }
        if (!in_array($in['timezone'], DateTimeZone::listIdentifiers(), true)) {
            $err[] = 'Choose a valid time zone.';
        }
        if (!ctype_digit($rows) || (int)$rows < 3 || (int)$rows > 20) {
            $err[] = 'Dashboard rows must be a number between 3 and 20.';
        }
        if (!ctype_digit($fails) || (int)$fails < 3 || (int)$fails > 20) {
            $err[] = 'Failed login limit must be a number between 3 and 20.';
        }
        if ($err) {
            flash_set('error', implode(' ', $err));
            redirect('settings/index');
        }
        $in['dashboard_rows']    = (int)$rows;
        $in['max_failed_logins'] = (int)$fails;

        $old = $this->cfg();
        $new = array_merge($old, $in);
        $changed = [];
        foreach ($in as $k => $v) {
            if (($old[$k] ?? (self::DEFAULTS[$k] ?? null)) !== $v) {
                $changed[] = $k;
            }
        }
        if (!$changed) {
            flash_set('success', 'No changes to save.');
            redirect('settings/index');
        }

        $path = $this->configPath();
        if (!is_writable($path)) {
            flash_set('error', 'The file app/config/app.php is not writable, so the settings could not be saved.');
            redirect('settings/index');
        }
        @copy($path, $path . '.bak');
        $php = "<?php\n// Main application settings. Edit these from Admin > Settings.\nreturn " . var_export($new, true) . ";\n";
        if (file_put_contents($path, $php, LOCK_EX) === false) {
            flash_set('error', 'Could not write app/config/app.php.');
            redirect('settings/index');
        }
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($path, true);
        }
        audit_log('settings', 'settings', null, 'changed: ' . implode(', ', $changed));

        $msg = 'Settings saved.';
        if (in_array('base_url', $changed, true)) {
            $msg .= ' The QR code on certificates printed from now on uses the new base URL. Certificates printed earlier keep their old QR code.';
        }
        flash_set('success', $msg);
        redirect('settings/index');
    }

    public function images(): void
    {
        if (!is_post()) {
            not_found();
        }
        $dir = $this->imageDir();
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            flash_set('error', 'The image folder public/assets/img could not be created.');
            redirect('settings/index');
        }

        $done = [];
        $errors = [];
        $remove = (array)($_POST['remove'] ?? []);

        foreach (self::IMAGES as $key => [$file, $label]) {
            if (isset($remove[$key])) {
                $names = $key === 'bg_front' ? ['bg_front.png', 'bg_front.jpg', 'bg_front.jpeg'] : [$file];
                $removed = false;
                foreach ($names as $n) {
                    if (is_file($dir . $n) && @unlink($dir . $n)) {
                        $removed = true;
                    }
                }
                if ($removed) {
                    $done[] = "$label removed";
                }
                continue;
            }
            $up = $_FILES['img_' . $key] ?? null;
            if (!$up || $up['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $e = $this->saveImage($up, $dir . $file);
            if ($e !== null) {
                $errors[] = "$label: $e";
                continue;
            }
            if ($key === 'bg_front') {
                foreach (['bg_front.jpg', 'bg_front.jpeg'] as $oldName) {
                    @unlink($dir . $oldName);
                }
            }
            $done[] = "$label updated";
        }

        if ($done) {
            audit_log('settings_images', 'settings', null, implode(', ', $done));
        }
        if ($errors) {
            flash_set('error', implode(' ', $errors));
        } elseif ($done) {
            flash_set('success', implode('. ', $done) . '.');
        } else {
            flash_set('error', 'Nothing was uploaded.');
        }
        redirect('settings/index');
    }

    /** Re-encodes an uploaded PNG/JPG as a PNG. Returns an error message or null on success. */
    private function saveImage(array $up, string $target): ?string
    {
        if ($up['error'] === UPLOAD_ERR_INI_SIZE || $up['error'] === UPLOAD_ERR_FORM_SIZE) {
            return 'the file is larger than the server upload limit.';
        }
        if ($up['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($up['tmp_name'])) {
            return 'the upload failed, please try again.';
        }
        if ($up['size'] > 4 * 1024 * 1024) {
            return 'the file is larger than 4 MB.';
        }
        if (!function_exists('imagecreatetruecolor')) {
            return 'the PHP GD extension is not enabled.';
        }
        $info = @getimagesize($up['tmp_name']);
        if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
            return 'only PNG or JPG images are allowed.';
        }
        if ($info[0] > 3000 || $info[1] > 3000) {
            return 'the image is larger than 3000 x 3000 pixels, please make it smaller.';
        }
        $src = $info[2] === IMAGETYPE_PNG ? @imagecreatefrompng($up['tmp_name']) : @imagecreatefromjpeg($up['tmp_name']);
        if (!$src) {
            return 'the image could not be read.';
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $dst = imagecreatetruecolor($w, $h);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 255, 255, 255, 127));
        imagecopy($dst, $src, 0, 0, 0, 0, $w, $h);
        $ok = @imagepng($dst, $target, 6);
        imagedestroy($src);
        imagedestroy($dst);
        return $ok ? null : 'the image could not be saved (check that the folder is writable).';
    }
}