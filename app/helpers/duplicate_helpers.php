<?php
declare(strict_types=1);

/**
 * Duplicate checks for the ITI Certificate System.
 * Put this file in your app (e.g. app/helpers/duplicates.php) and require_once it where needed.
 * All functions take the PDO connection your system already uses.
 *
 * The UNIQUE keys from duplicate_prevention.sql are the final safety net;
 * these helpers give the admin a clear message BEFORE the database refuses.
 */

/** Trim and collapse repeated spaces (use on names, titles, reg no before saving). */
function dup_clean(string $s): string {
    return trim(preg_replace('/\s+/u', ' ', $s) ?? $s);
}

/** True when a PDOException is MySQL error 1062 (duplicate entry). */
function dup_is_duplicate_error(Throwable $e): bool {
    return $e instanceof PDOException && (int)($e->errorInfo[1] ?? 0) === 1062;
}

/** Same title + start date + batch already exists? ($excludeId = the course being edited) */
function find_duplicate_course(PDO $db, string $title, string $startDate, ?string $batch, ?int $excludeId = null): ?array {
    $st = $db->prepare('SELECT id, title, start_date, end_date, batch FROM courses
                        WHERE title = ? AND start_date = ? AND batch <=> ? AND id <> ? LIMIT 1');
    $st->execute([dup_clean($title), $startDate, ($batch === null || $batch === '') ? null : $batch, $excludeId ?? 0]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Registration number already used by another student? */
function find_duplicate_student(PDO $db, string $regNo, ?int $excludeId = null): ?array {
    $st = $db->prepare('SELECT id, reg_no, title, name FROM students WHERE reg_no = ? AND id <> ? LIMIT 1');
    $st->execute([dup_clean($regNo), $excludeId ?? 0]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Warning only (not a block): students with the same name but another reg no. */
function find_same_name_students(PDO $db, string $name, ?int $excludeId = null): array {
    $st = $db->prepare('SELECT id, reg_no, title, name, university FROM students WHERE name = ? AND id <> ? LIMIT 5');
    $st->execute([dup_clean($name), $excludeId ?? 0]);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}

/** The student's existing non-revoked certificate for this course, or null. */
function find_active_certificate(PDO $db, int $studentId, int $courseId): ?array {
    $st = $db->prepare("SELECT id, cert_no, status FROM certificates
                        WHERE student_id = ? AND course_id = ? AND status <> 'revoked' LIMIT 1");
    $st->execute([$studentId, $courseId]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

/**
 * For bulk generate: split the chosen student ids into those who can get a new certificate
 * and those who already have one for this course.
 * @return array{new: int[], skipped: array<int, array{id:int, reg_no:string, name:string, cert_no:string, status:string}>}
 */
function split_students_for_course(PDO $db, array $studentIds, int $courseId): array {
    $ids = array_values(array_unique(array_map('intval', $studentIds)));
    if (!$ids) return ['new' => [], 'skipped' => []];

    $in = implode(',', array_fill(0, count($ids), '?'));
    $st = $db->prepare("SELECT s.id, s.reg_no, s.name, c.cert_no, c.status
                        FROM certificates c JOIN students s ON s.id = c.student_id
                        WHERE c.course_id = ? AND c.status <> 'revoked' AND c.student_id IN ($in)");
    $st->execute(array_merge([$courseId], $ids));
    $skipped = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $skipped[(int)$r['id']] = [
            'id' => (int)$r['id'], 'reg_no' => (string)$r['reg_no'], 'name' => (string)$r['name'],
            'cert_no' => (string)$r['cert_no'], 'status' => (string)$r['status'],
        ];
    }
    return [
        'new' => array_values(array_filter($ids, fn($id) => !isset($skipped[$id]))),
        'skipped' => array_values($skipped),
    ];
}