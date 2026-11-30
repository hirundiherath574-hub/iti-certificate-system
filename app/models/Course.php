<?php
class Course extends Model
{
    protected static string $table = 'courses';

    public static function all(): array
    {
        return db()->query('SELECT * FROM courses ORDER BY title')->fetchAll();
    }

    public static function create(array $d): int
    {
        $s = db()->prepare('INSERT INTO courses (title, start_date, end_date) VALUES (?,?,?)');
        $s->execute([
            $d['title'],
            ($d['start_date'] ?? '') ?: null,
            ($d['end_date'] ?? '') ?: null,
        ]);
        return (int)db()->lastInsertId();
    }

    public static function update(int $id, array $d): void
    {
        $s = db()->prepare('UPDATE courses SET title=?, start_date=?, end_date=? WHERE id=?');
        $s->execute([
            $d['title'],
            ($d['start_date'] ?? '') ?: null,
            ($d['end_date'] ?? '') ?: null,
            $id,
        ]);
    }
}