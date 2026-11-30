<?php
class Template extends Model
{
    protected static string $table = 'templates';

    /** Folder that holds the certificate view files (e.g. certificate_template.php) - adjust to your project */
    public const VIEW_DIR = __DIR__ . '/../Views/';

    /** Folder that holds logo_left.png, emblem.png, logo_right.png, signature.png, seal.png */
    public const ASSETS_DIR = __DIR__ . '/../../public/assets/certificate/';

    public const DEFAULT_FILE = 'certificate_template.php';

    public static function all(): array
    {
        return db()->query('SELECT * FROM templates ORDER BY id')->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = db()->prepare('SELECT * FROM templates WHERE id = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /**
     * Render one certificate row (from Certificate::findFull() / byIds() / findByHash())
     * to an HTML string for Dompdf. The view file comes from templates.file_name.
     */
    public static function renderCertificate(array $cert): string
    {
        $file = basename((string)($cert['template_file'] ?? '')) ?: self::DEFAULT_FILE;
        $path = self::VIEW_DIR . $file;
        if (!is_file($path)) {
            $path = self::VIEW_DIR . self::DEFAULT_FILE;
        }

        return self::renderFile($path, [
            'title'      => $cert['student_title'] ?? '',
            'name'       => $cert['student_plain_name'] ?? '',
            'course'     => $cert['course_title'] ?? '',
            'university' => $cert['student_university'] ?? '',
            'start_date' => $cert['course_start_date'] ?? date('Y-m-d'),
            'end_date'   => $cert['course_end_date'] ?? date('Y-m-d'),
        ]);
    }

    private static function renderFile(string $path, array $data): string
    {
        $data['assets'] = self::ASSETS_DIR;
        extract($data, EXTR_SKIP);
        ob_start();
        include $path;
        return (string) ob_get_clean();
    }
}