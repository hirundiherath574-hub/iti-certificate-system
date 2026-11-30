<?php
class SettingsService
{
    public const TEXT_KEYS = ['signatory_1_name', 'signatory_1_title', 'signatory_2_name', 'signatory_2_title'];

    /** image key => default file in public/assets/img/ */
    public const IMAGE_KEYS = [
        'logo_left'   => 'logo_left.png',
        'logo_center' => 'logo_center.png',
        'logo_right'  => 'logo_right.png',
        'signature_1' => 'signature.png',
        'signature_2' => 'signature2.png',
        'seal'        => 'seal.png',
    ];

    private PDO $pdo;
    private ?array $cache = null;

    public function __construct(PDO $pdo) { $this->pdo = $pdo; }

    private function load(): array
    {
        if ($this->cache === null) {
            $this->cache = $this->pdo->query('SELECT setting_key, setting_value FROM settings')
                                     ->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        return $this->cache;
    }

    public function get(string $key, string $default = ''): string
    {
        $v = $this->load()[$key] ?? null;
        return ($v === null || $v === '') ? $default : (string)$v;
    }

    public function set(string $key, ?string $value): void
    {
        $st = $this->pdo->prepare(
            'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        $st->execute([$key, $value]);
        $this->cache = null;
    }

    public function uploadDir(): string { return ROOT_PATH . '/public/uploads/settings'; }

    /** Returns an error message, or null when OK / nothing uploaded. */
    public function saveImage(string $key, array $file): ?string
    {
        if (!isset(self::IMAGE_KEYS[$key])) return 'Invalid image field.';
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
        if ($file['error'] !== UPLOAD_ERR_OK) return 'Upload failed (' . $key . ').';
        if ($file['size'] > 2 * 1024 * 1024) return 'Image must be under 2 MB (' . $key . ').';

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext  = ['image/png' => 'png', 'image/jpeg' => 'jpg'][$mime] ?? null;
        if (!$ext || !@getimagesize($file['tmp_name'])) return 'Only PNG or JPG images are allowed (' . $key . ').';

        $dir = $this->uploadDir();
        if (!is_dir($dir)) mkdir($dir, 0775, true);

        $name = $key . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) return 'Could not save image (' . $key . ').';

        $old = $this->get($key);
        if ($old !== '' && is_file($dir . '/' . basename($old))) @unlink($dir . '/' . basename($old));

        $this->set($key, $name);
        return null;
    }

    public function removeImage(string $key): void
    {
        $old = $this->get($key);
        if ($old !== '') {
            $f = $this->uploadDir() . '/' . basename($old);
            if (is_file($f)) @unlink($f);
        }
        $this->set($key, null);
    }

    /** Uploaded image URL for previews, or '' */
    public function imageFile(string $key): string
    {
        $v = $this->get($key);
        return ($v !== '' && is_file($this->uploadDir() . '/' . basename($v))) ? $this->uploadDir() . '/' . basename($v) : '';
    }

    /** data: URI for the PDF. Uploaded image first, else default in assets/img, else ''. */
    public function imageDataUri(string $key): string
    {
        $f = $this->imageFile($key);
        if ($f !== '') {
            $mime = strtolower(pathinfo($f, PATHINFO_EXTENSION)) === 'png' ? 'image/png' : 'image/jpeg';
            return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($f));
        }
        return function_exists('img_data_uri') ? (string)img_data_uri(self::IMAGE_KEYS[$key]) : '';
    }
}