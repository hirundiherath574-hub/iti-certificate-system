<?php
class Student extends Model
{
    protected static string $table = 'students';

    public const TITLES = ['Mr.', 'Mrs.', 'Ms.', 'Miss', 'Dr.', 'Rev.', 'Prof.', 'Eng.'];

    /** "Mr. Nimal Perera" => ['Mr.', 'Nimal Perera'];  "Nimal Perera" => ['', 'Nimal Perera'] */
    public static function splitTitle(string $full): array
    {
        $full = trim((string)preg_replace('/\s+/', ' ', $full));
        if (preg_match('/^(Mrs|Mr|Ms|Miss|Dr|Rev|Prof|Eng)(?:\.\s*|\s+)(.+)$/i', $full, $m)) {
            $map = [
                'mr' => 'Mr.', 'mrs' => 'Mrs.', 'ms' => 'Ms.', 'miss' => 'Miss',
                'dr' => 'Dr.', 'rev' => 'Rev.', 'prof' => 'Prof.', 'eng' => 'Eng.',
            ];
            return [$map[strtolower($m[1])], trim($m[2])];
        }
        return ['', $full];
    }

    public static function search(string $q = '', string $batch = ''): array
    {
        $sql = 'SELECT * FROM students WHERE 1';
        $p = [];
        if ($q !== '') {
            $sql .= ' AND (name LIKE ? OR university LIKE ?)';
            $p[] = "%$q%";
            $p[] = "%$q%";
        }
        if ($batch !== '') {
            $sql .= ' AND batch = ?';
            $p[] = $batch;
        }
        $s = db()->prepare($sql . ' ORDER BY name');
        $s->execute($p);
        return $s->fetchAll();
    }

    public static function batches(): array
    {
        return db()->query('SELECT DISTINCT batch FROM students WHERE batch IS NOT NULL ORDER BY batch')->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function create(array $d): int
    {
        $s = db()->prepare('INSERT INTO students (title, name, university) VALUES (?,?,?)');
        $s->execute([
            ($d['title'] ?? '') ?: null,
            $d['name'],
            ($d['university'] ?? '') ?: null,
        ]);
        return (int)db()->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        $s = db()->prepare('UPDATE students SET title=?, name=?, university=? WHERE id=?');
        $s->execute([
            ($d['title'] ?? '') ?: null,
            $d['name'],
            ($d['university'] ?? '') ?: null,
            $id,
        ]);
    }
}