<?php
class Certificate extends Model
{
    protected static string $table = 'certificates';

    private const BASE = "SELECT c.*,
        TRIM(CONCAT_WS(' ', s.title, s.name)) AS student_name,
        s.name AS student_plain_name, s.title AS student_title,
        s.reg_no, s.batch, s.university AS student_university,
        co.title AS course_title, co.duration AS course_duration,
        co.start_date AS course_start_date, co.end_date AS course_end_date,
        t.name AS template_name, t.file_name AS template_file
        FROM certificates c
        JOIN students s ON s.id = c.student_id
        JOIN courses co ON co.id = c.course_id
        JOIN templates t ON t.id = c.template_id";

    public static function search(array $f = []): array
    {
        $sql = self::BASE . ' WHERE 1';
        $p = [];
        if (!empty($f['status'])) {
            $sql .= ' AND c.status = ?';
            $p[] = $f['status'];
        }
        if (!empty($f['course_id'])) {
            $sql .= ' AND c.course_id = ?';
            $p[] = (int)$f['course_id'];
        }
        if (!empty($f['q'])) {
            $sql .= ' AND (s.name LIKE ? OR s.reg_no LIKE ? OR c.cert_no LIKE ? OR s.university LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($p, $like, $like, $like, $like);
        }
        $s = db()->prepare($sql . ' ORDER BY c.id DESC');
        $s->execute($p);
        return $s->fetchAll();
    }

    public static function findFull(int $id): ?array
    {
        $s = db()->prepare(self::BASE . ' WHERE c.id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public static function findByHash(string $hash): ?array
    {
        $s = db()->prepare(self::BASE . ' WHERE c.qr_hash = ?');
        $s->execute([$hash]);
        return $s->fetch() ?: null;
    }

    /** Certificates for the given ids, sorted alphabetically by student name WITHOUT the title (ceremony call order). */
    public static function byIds(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $s = db()->prepare(self::BASE . " WHERE c.id IN ($in) ORDER BY s.name, c.id");
        $s->execute($ids);
        return $s->fetchAll();
    }

    public static function exists(int $studentId, int $courseId): bool
    {
        $s = db()->prepare("SELECT COUNT(*) FROM certificates WHERE student_id=? AND course_id=? AND status <> 'revoked'");
        $s->execute([$studentId, $courseId]);
        return (int)$s->fetchColumn() > 0;
    }

    public static function create(array $d): int
    {
        for ($i = 0; $i < 5; $i++) {
            try {
                $s = db()->prepare('INSERT INTO certificates
                    (cert_no, student_id, course_id, template_id, issued_date, grade, qr_hash, created_by)
                    VALUES (?,?,?,?,?,?,?,?)');
                $s->execute([
                    CertNumberService::next(),
                    $d['student_id'], $d['course_id'], $d['template_id'], $d['issued_date'],
                    ($d['grade'] ?? '') !== '' ? $d['grade'] : null,
                    bin2hex(random_bytes(16)),
                    $d['created_by'] ?? null,
                ]);
                return (int)db()->lastInsertId();
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000' || $i === 4) {
                    throw $e;
                }
            }
        }
        throw new RuntimeException('Could not create certificate.');
    }

    public static function update(int $id, int $templateId, string $grade, string $date): void
    {
        $s = db()->prepare('UPDATE certificates SET template_id=?, grade=?, issued_date=? WHERE id=?');
        $s->execute([$templateId, $grade !== '' ? $grade : null, $date, $id]);
    }

    /** Change status of many certificates. $onlyFrom restricts which current status may change. */
    public static function setStatus(array $ids, string $status, ?string $onlyFrom = null): int
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids) {
            return 0;
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $sql = "UPDATE certificates SET status = ? WHERE id IN ($in)";
        $p = array_merge([$status], $ids);
        if ($onlyFrom !== null) {
            $sql .= ' AND status = ?';
            $p[] = $onlyFrom;
        }
        $s = db()->prepare($sql);
        $s->execute($p);
        return $s->rowCount();
    }

    public static function deleteDraft(int $id): bool
    {
        $s = db()->prepare("DELETE FROM certificates WHERE id = ? AND status = 'draft'");
        $s->execute([$id]);
        return $s->rowCount() > 0;
    }

    public static function setPdfPath(int $id, string $path): void
    {
        $s = db()->prepare('UPDATE certificates SET pdf_path = ? WHERE id = ?');
        $s->execute([$path, $id]);
    }

    public static function statusCounts(): array
    {
        return db()->query('SELECT status, COUNT(*) FROM certificates GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
}