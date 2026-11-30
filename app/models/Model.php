<?php
abstract class Model
{
    protected static string $table = '';

    public static function find(int $id): ?array
    {
        $s = db()->prepare('SELECT * FROM ' . static::$table . ' WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public static function delete(int $id): void
    {
        $s = db()->prepare('DELETE FROM ' . static::$table . ' WHERE id = ?');
        $s->execute([$id]);
    }

    public static function total(): int
    {
        return (int)db()->query('SELECT COUNT(*) FROM ' . static::$table)->fetchColumn();
    }
}
