<?php
class HomeController
{
    /** Actions shown in "Recent activity" on the dashboard (everything stays in the Audit log page). */
    private const IMPORTANT_ACTIONS = [
        'approve' => 'Approved',
        'revoke' => 'Revoked',
        'print' => 'Printed',
        'delete' => 'Deleted',
        'bulk_create' => 'Bulk generated',
        'import' => 'Imported students',
        'backup' => 'Backup downloaded',
    ];

    /** Run a SELECT and return all rows; an empty list if anything fails, so the dashboard never breaks. */
    private function rows(string $sql, array $params = []): array
    {
        try {
            $s = db()->prepare($sql);
            $s->execute($params);
            return $s->fetchAll();
        } catch (Throwable $e) {
            error_log('Dashboard query failed: ' . $e->getMessage());
            return [];
        }
    }

    public function index(): void
    {
        // Certificates issued this month (revoked ones not counted).
        $thisMonth = 0;
        $r = $this->rows(
            "SELECT COUNT(*) AS n FROM certificates
             WHERE status <> 'revoked'
               AND YEAR(issued_date) = YEAR(CURDATE()) AND MONTH(issued_date) = MONTH(CURDATE())"
        );
        if ($r) {
            $thisMonth = (int)$r[0]['n'];
        }

        $recent = $this->rows(
            "SELECT c.cert_no, c.status, c.issued_date,
                    TRIM(CONCAT_WS(' ', s.title, s.name)) AS student_name,
                    co.title AS course_title
             FROM certificates c
             JOIN students s ON s.id = c.student_id
             JOIN courses co ON co.id = c.course_id
             ORDER BY c.id DESC LIMIT 8"
        );

        $byCourse = $this->rows(
            "SELECT co.title, COUNT(*) AS n
             FROM certificates c JOIN courses co ON co.id = c.course_id
             WHERE c.status <> 'revoked'
             GROUP BY co.id, co.title ORDER BY n DESC LIMIT 5"
        );

        $byUniversity = $this->rows(
            "SELECT s.university, COUNT(*) AS n
             FROM certificates c JOIN students s ON s.id = c.student_id
             WHERE c.status <> 'revoked' AND s.university IS NOT NULL AND s.university <> ''
             GROUP BY s.university ORDER BY n DESC LIMIT 5"
        );

        $activity = [];
        $failedLogins = 0;
        if (is_admin()) {
            $keys = array_keys(self::IMPORTANT_ACTIONS);
            $in = implode(',', array_fill(0, count($keys), '?'));
            $activity = $this->rows(
                "SELECT a.action, a.entity, a.details, a.created_at, u.name AS user_name
                 FROM audit_logs a LEFT JOIN users u ON u.id = a.user_id
                 WHERE a.action IN ($in)
                 ORDER BY a.id DESC LIMIT 8",
                $keys
            );

            // Failed login attempts in the last 24 hours (security warning for admins).
            $f = $this->rows(
                "SELECT COUNT(*) AS n FROM audit_logs
                 WHERE action = 'login_failed' AND created_at > (NOW() - INTERVAL 24 HOUR)"
            );
            if ($f) {
                $failedLogins = (int)$f[0]['n'];
            }
        }

        view('dashboard', [
            'title'        => 'Dashboard',
            'students'     => Student::total(),
            'courses'      => Course::total(),
            'counts'       => Certificate::statusCounts(),
            'thisMonth'    => $thisMonth,
            'recent'       => $recent,
            'byCourse'     => $byCourse,
            'byUniversity' => $byUniversity,
            'activity'     => $activity,
            'actionLabels' => self::IMPORTANT_ACTIONS,
            'failedLogins' => $failedLogins,
        ]);
    }
}