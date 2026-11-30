<?php
class ReportController
{
    private const TYPES = [
        'issued'  => 'Issued certificates',
        'summary' => 'Summary (course / university)',
        'prints'  => 'Print history',
    ];

    private function filters(): array
    {
        $from = trim($_GET['from'] ?? '');
        $to = trim($_GET['to'] ?? '');
        $status = $_GET['status'] ?? '';
        return [
            'course_id'  => (int)($_GET['course_id'] ?? 0),
            'university' => trim($_GET['university'] ?? ''),
            'from'       => ($from !== '' && strtotime($from)) ? date('Y-m-d', strtotime($from)) : '',
            'to'         => ($to !== '' && strtotime($to)) ? date('Y-m-d', strtotime($to)) : '',
            'status'     => in_array($status, ['approved', 'printed', 'revoked'], true) ? $status : '',
        ];
    }

    private function fetch(string $sql, array $p = []): array
    {
        $s = db()->prepare($sql);
        $s->execute($p);
        return $s->fetchAll();
    }

    private function universities(): array
    {
        return db()->query(
            "SELECT DISTINCT university FROM students WHERE university IS NOT NULL AND university <> '' ORDER BY university"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    /** WHERE clause for certificate based reports. $summary = count only approved/printed certificates. */
    private function certWhere(array $f, bool $summary): array
    {
        $w = [];
        $p = [];
        if ($summary) {
            $w[] = "c.status IN ('approved','printed')";
        } elseif ($f['status'] !== '') {
            $w[] = 'c.status = ?';
            $p[] = $f['status'];
        } else {
            $w[] = "c.status <> 'draft'";
        }
        if ($f['course_id']) {
            $w[] = 'c.course_id = ?';
            $p[] = $f['course_id'];
        }
        if ($f['university'] !== '') {
            $w[] = 's.university = ?';
            $p[] = $f['university'];
        }
        if ($f['from'] !== '') {
            $w[] = 'c.issued_date >= ?';
            $p[] = $f['from'];
        }
        if ($f['to'] !== '') {
            $w[] = 'c.issued_date <= ?';
            $p[] = $f['to'];
        }
        return [' WHERE ' . implode(' AND ', $w), $p];
    }

    /** Returns a list of sections: ['title' => ..., 'columns' => [label => key], 'rows' => [...]] */
    private function build(string $type, array $f): array
    {
        $name = "TRIM(CONCAT_WS(' ', s.title, s.name))";

        if ($type === 'summary') {
            [$w, $p] = $this->certWhere($f, true);
            $byCourse = $this->fetch(
                "SELECT co.title AS course_title, COUNT(*) AS total, SUM(c.status = 'printed') AS printed
                 FROM certificates c
                 JOIN students s ON s.id = c.student_id
                 JOIN courses co ON co.id = c.course_id
                 $w GROUP BY co.id, co.title ORDER BY total DESC, co.title",
                $p
            );
            $byUni = $this->fetch(
                "SELECT COALESCE(NULLIF(s.university, ''), '(not set)') AS uni, COUNT(*) AS total, SUM(c.status = 'printed') AS printed
                 FROM certificates c
                 JOIN students s ON s.id = c.student_id
                 JOIN courses co ON co.id = c.course_id
                 $w GROUP BY uni ORDER BY total DESC, uni",
                $p
            );
            return [
                ['title' => 'Certificates by course / training', 'columns' => ['Course / Training' => 'course_title', 'Certificates' => 'total', 'Printed' => 'printed'], 'rows' => $byCourse],
                ['title' => 'Certificates by university', 'columns' => ['University' => 'uni', 'Certificates' => 'total', 'Printed' => 'printed'], 'rows' => $byUni],
            ];
        }

        if ($type === 'prints') {
            $w = [];
            $p = [];
            if ($f['course_id']) {
                $w[] = 'c.course_id = ?';
                $p[] = $f['course_id'];
            }
            if ($f['from'] !== '') {
                $w[] = 'pl.printed_at >= ?';
                $p[] = $f['from'] . ' 00:00:00';
            }
            if ($f['to'] !== '') {
                $w[] = 'pl.printed_at <= ?';
                $p[] = $f['to'] . ' 23:59:59';
            }
            $where = $w ? ' WHERE ' . implode(' AND ', $w) : '';
            $rows = $this->fetch(
                "SELECT pl.printed_at, u.name AS user_name, c.cert_no, $name AS student_name, co.title AS course_title
                 FROM print_logs pl
                 LEFT JOIN users u ON u.id = pl.user_id
                 JOIN certificates c ON c.id = pl.certificate_id
                 JOIN students s ON s.id = c.student_id
                 JOIN courses co ON co.id = c.course_id
                 $where ORDER BY pl.id DESC LIMIT 1000",
                $p
            );
            return [[
                'title' => 'Print history (latest 1000)',
                'columns' => ['Printed at' => 'printed_at', 'Printed by' => 'user_name', 'Cert No' => 'cert_no', 'Student' => 'student_name', 'Course' => 'course_title'],
                'rows' => $rows,
            ]];
        }

        // issued
        [$w, $p] = $this->certWhere($f, false);
        $rows = $this->fetch(
            "SELECT c.cert_no, c.status, c.issued_date, $name AS student_name, s.reg_no, s.university, co.title AS course_title
             FROM certificates c
             JOIN students s ON s.id = c.student_id
             JOIN courses co ON co.id = c.course_id
             $w ORDER BY c.issued_date DESC, s.name, c.id LIMIT 5000",
            $p
        );
        return [[
            'title' => 'Issued certificates',
            'columns' => [
                'Cert No' => 'cert_no', 'Student' => 'student_name', 'Reg No' => 'reg_no', 'University' => 'university',
                'Course' => 'course_title', 'Issued' => 'issued_date', 'Status' => 'status',
            ],
            'rows' => $rows,
        ]];
    }

    public function index(): void
    {
        require_permission('reports.view');
        $type = $_GET['type'] ?? 'issued';
        if (!isset(self::TYPES[$type])) {
            $type = 'issued';
        }
        $f = $this->filters();
        view('reports/index', [
            'title' => 'Reports', 'type' => $type, 'types' => self::TYPES, 'f' => $f,
            'sections' => $this->build($type, $f),
            'courses' => Course::all(), 'universities' => $this->universities(),
        ]);
    }

    public function export(): void
    {
        require_permission('reports.view');
        $type = $_GET['type'] ?? 'issued';
        if (!isset(self::TYPES[$type])) {
            $type = 'issued';
        }
        $f = $this->filters();
        $sections = $this->build($type, $f);
        audit_log('export', 'report', null, $type);

        // Stops spreadsheet programs from running text such as =1+1 as a formula.
        $safe = function ($v): string {
            $v = (string)($v ?? '');
            return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
        };

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="report_' . $type . '_' . date('Ymd') . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        foreach ($sections as $sec) {
            fputcsv($out, [$sec['title']], ',', '"', '\\');
            fputcsv($out, array_keys($sec['columns']), ',', '"', '\\');
            foreach ($sec['rows'] as $r) {
                $line = [];
                foreach ($sec['columns'] as $key) {
                    $line[] = $safe($r[$key] ?? '');
                }
                fputcsv($out, $line, ',', '"', '\\');
            }
            fputcsv($out, [], ',', '"', '\\');
        }
        fclose($out);
        exit;
    }
}