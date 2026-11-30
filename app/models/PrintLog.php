<?php
class PrintLog extends Model
{
    protected static string $table = 'print_logs';

    public static function add(?int $userId, int $certificateId): void
    {
        db()->prepare('INSERT INTO print_logs (user_id, certificate_id) VALUES (?,?)')->execute([$userId, $certificateId]);
    }

    public static function recent(int $limit = 300): array
    {
        return db()->query('SELECT p.printed_at, u.name AS user_name, c.cert_no, s.name AS student_name, co.title AS course_title
            FROM print_logs p
            LEFT JOIN users u ON u.id = p.user_id
            JOIN certificates c ON c.id = p.certificate_id
            JOIN students s ON s.id = c.student_id
            JOIN courses co ON co.id = c.course_id
            ORDER BY p.id DESC LIMIT ' . (int)$limit)->fetchAll();
    }
}
