<?php
class CertificateController
{
    public function index(): void
    {
        require_permission('certificates.view');
        $f = [
            'status' => $_GET['status'] ?? '',
            'course_id' => (int)($_GET['course_id'] ?? 0),
            'q' => trim($_GET['q'] ?? ''),
        ];
        view('certificates/index', [
            'title' => 'Certificates', 'certs' => Certificate::search($f),
            'courses' => Course::all(), 'f' => $f,
        ]);
    }

    /** Single certificate form */
    public function create(): void
    {
        require_permission('certificates.create');
        view('certificates/create', [
            'title' => 'Generate Certificate', 'students' => Student::search(),
            'courses' => Course::all(), 'templates' => Template::all(),
        ]);
    }

    public function store(): void
    {
        require_permission('certificates.create');
        if (!is_post()) {
            not_found();
        }
        $sid = (int)post('student_id');
        $cid = (int)post('course_id');
        $tid = (int)post('template_id');
        $date = post('issued_date') ?: date('Y-m-d');

        if (!Student::find($sid) || !Course::find($cid) || !Template::find($tid) || !strtotime($date)) {
            flash_set('error', 'Please select a valid student, course, template and date.');
            redirect('certificates/create');
        }
        if (Certificate::exists($sid, $cid)) {
            flash_set('error', 'This student already has a certificate for that course (revoke it first to re-issue).');
            redirect('certificates/create');
        }
        // The database also has a UNIQUE key (one non-revoked certificate per student and course);
        // it catches a double click or two admins saving at the same time (MySQL error 1062).
        try {
            $newId = Certificate::create([
                'student_id' => $sid, 'course_id' => $cid, 'template_id' => $tid,
                'issued_date' => date('Y-m-d', strtotime($date)),
                'created_by' => auth_user()['id'],
            ]);
        } catch (PDOException $e) {
            if (self::isDuplicate($e)) {
                flash_set('error', 'This student already has a certificate for that course (revoke it first to re-issue).');
                redirect('certificates/create');
                return;
            }
            throw $e;
        }
        audit_log('create', 'certificate', $newId, 'single draft created');
        flash_set('success', 'Draft certificate created. Review the spelling, then approve it.');
        redirect('certificates/review');
    }

    /** Bulk: choose batch + course, then tick students */
    public function bulk(): void
    {
        require_permission('certificates.create');
        $batch = trim($_GET['batch'] ?? '');
        $courseId = (int)($_GET['course_id'] ?? 0);
        $students = $batch !== '' ? Student::search('', $batch) : [];
        $issued = [];
        if ($courseId) {
            foreach ($students as $s) {
                $issued[$s['id']] = Certificate::exists((int)$s['id'], $courseId);
            }
        }
        view('certificates/bulk', [
            'title' => 'Bulk Generate', 'batches' => Student::batches(), 'courses' => Course::all(),
            'templates' => Template::all(), 'batch' => $batch, 'courseId' => $courseId,
            'students' => $students, 'issued' => $issued,
        ]);
    }

    public function bulkStore(): void
    {
        require_permission('certificates.create');
        if (!is_post()) {
            not_found();
        }
        $cid = (int)post('course_id');
        $tid = (int)post('template_id');
        $date = post('issued_date') ?: date('Y-m-d');
        $ids = array_values(array_unique(array_map('intval', (array)($_POST['student_ids'] ?? []))));

        if (!Course::find($cid) || !Template::find($tid) || !$ids || !strtotime($date)) {
            flash_set('error', 'Select a course, template, date and at least one student.');
            redirect('certificates/bulk');
        }
        $made = $skipped = 0;
        $skippedRegs = [];   // students who already have a certificate for this course (first few shown)
        foreach ($ids as $sid) {
            $st = Student::find($sid);
            if (!$st) {
                $skipped++;
                continue;
            }
            if (Certificate::exists($sid, $cid)) {
                $skipped++;
                self::noteSkipped($skippedRegs, $st);
                continue;
            }
            try {
                Certificate::create([
                    'student_id' => $sid, 'course_id' => $cid, 'template_id' => $tid,
                    'issued_date' => date('Y-m-d', strtotime($date)),
                    'created_by' => auth_user()['id'],
                ]);
                $made++;
            } catch (PDOException $e) {
                if (!self::isDuplicate($e)) {
                    throw $e;
                }
                $skipped++;
                self::noteSkipped($skippedRegs, $st);
            }
        }
        audit_log('bulk_create', 'certificate', null, "$made drafts created, $skipped skipped (course #$cid)");

        $msg = "$made draft certificate(s) created";
        if ($skipped > 0) {
            $msg .= ", $skipped skipped (already have a certificate for this course"
                . ($skippedRegs ? ': ' . implode(', ', $skippedRegs) . ($skipped > count($skippedRegs) ? ', ...' : '') : '')
                . ')';
        }
        flash_set('success', $msg . '.');
        redirect('certificates/review');
    }

    /** Review page: all drafts, check spelling and approve */
    public function review(): void
    {
        require_permission('drafts.view');
        view('certificates/review', [
            'title' => 'Review Drafts',
            'certs' => Certificate::search(['status' => 'draft']),
        ]);
    }

    public function edit(): void
    {
        require_permission('certificates.review');
        $c = Certificate::findFull((int)($_GET['id'] ?? 0));
        if (!$c) {
            not_found();
        }
        view('certificates/edit', ['title' => 'Edit Certificate', 'cert' => $c, 'templates' => Template::all()]);
    }

    public function update(): void
    {
        require_permission('certificates.review');
        if (!is_post()) {
            not_found();
        }
        $id = (int)post('id');
        $c = Certificate::find($id);
        if (!$c || $c['status'] !== 'draft') {
            flash_set('error', 'Only draft certificates can be edited.');
            redirect('certificates/index');
        }
        $date = post('issued_date') ?: date('Y-m-d');
        if (!Template::find((int)post('template_id')) || !strtotime($date)) {
            flash_set('error', 'Invalid template or date.');
            redirect('certificates/edit', ['id' => $id]);
        }
        Certificate::update($id, (int)post('template_id'), '', date('Y-m-d', strtotime($date)));
        audit_log('update', 'certificate', $id, $c['cert_no']);
        flash_set('success', 'Certificate updated.');
        redirect('certificates/review');
    }

    /** HTML preview (also usable with browser Print -> Save as PDF) */
    public function preview(): void
    {
        require_permission('certificates.view');
        $c = Certificate::findFull((int)($_GET['id'] ?? 0));
        if (!$c) {
            not_found();
        }
        echo (new PdfService())->html([$c]);
    }

    /** Single PDF (approved / printed only) */
    public function pdf(): void
    {
        require_permission('certificates.print');
        $c = Certificate::findFull((int)($_GET['id'] ?? 0));
        if (!$c) {
            not_found();
        }
        if (!in_array($c['status'], ['approved', 'printed'], true)) {
            flash_set('error', 'Only approved certificates can be downloaded as PDF. Use Preview for drafts.');
            redirect('certificates/index');
        }
        $pdf = (new PdfService())->render([$c]);
        $file = 'storage/certificates/' . $c['cert_no'] . '.pdf';
        file_put_contents(ROOT_PATH . '/' . $file, $pdf);
        Certificate::setPdfPath((int)$c['id'], $file);
        audit_log('pdf', 'certificate', (int)$c['id'], $c['cert_no']);
        $this->stream($pdf, $c['cert_no'] . '.pdf');
    }

    /** Merged PDF, alphabetical order. Input: ids[] */
    public function printBatch(): void
    {
        require_permission('certificates.print');
        if (!is_post()) {
            not_found();
        }
        $ids = (array)($_POST['ids'] ?? []);
        $certs = array_values(array_filter(
            Certificate::byIds($ids),
            fn($c) => in_array($c['status'], ['approved', 'printed'], true)
        ));
        if (!$certs) {
            flash_set('error', 'No approved certificates selected. Drafts must be approved before printing.');
            redirect('certificates/index');
        }
        $pdf = (new PdfService())->render($certs);

        $printIds = array_map(fn($c) => (int)$c['id'], $certs);
        Certificate::setStatus($printIds, 'printed', 'approved');
        foreach ($printIds as $cid) {
            PrintLog::add(auth_user()['id'], $cid);
        }
        $nos = implode(', ', array_map(fn($c) => $c['cert_no'], $certs));
        audit_log('print', 'certificate', null, count($certs) . ' printed: ' . $nos);
        $this->stream($pdf, 'certificates-' . date('Ymd-His') . '.pdf');
    }

    public function approve(): void
    {
        require_permission('certificates.approve');
        if (!is_post()) {
            not_found();
        }
        $ids = (array)($_POST['ids'] ?? []);
        $drafts = array_values(array_filter(
            Certificate::byIds($ids),
            fn($c) => $c['status'] === 'draft'
        ));
        $n = Certificate::setStatus($ids, 'approved', 'draft');
        if ($n) {
            // Record who approved and when (needs the approved_by / approved_at columns from migration_roles.sql).
            $draftIds = array_map(fn($c) => (int)$c['id'], $drafts);
            if ($draftIds) {
                try {
                    $in = implode(',', array_fill(0, count($draftIds), '?'));
                    $s = db()->prepare("UPDATE certificates SET approved_by = ?, approved_at = NOW()
                                        WHERE id IN ($in) AND status = 'approved' AND approved_by IS NULL");
                    $s->execute(array_merge([(int)auth_user()['id']], $draftIds));
                } catch (PDOException $e) {
                    error_log('approved_by not saved: ' . $e->getMessage());
                }
            }
            $nos = implode(', ', array_map(fn($c) => $c['cert_no'], $drafts));
            audit_log('approve', 'certificate', null, "$n approved: $nos");
        }
        flash_set($n ? 'success' : 'error', $n ? "$n certificate(s) approved." : 'Nothing selected.');
        redirect('certificates/review');
    }

    public function revoke(): void
    {
        require_role('admin');
        if (!is_post()) {
            not_found();
        }
        $id = (int)post('id');
        $c = Certificate::find($id);
        if (!$c) {
            flash_set('error', 'Certificate not found.');
            redirect('certificates/index');
        }
        Certificate::setStatus([$id], 'revoked');
        audit_log('revoke', 'certificate', $id, $c['cert_no']);
        flash_set('success', 'Certificate revoked. The QR verification page now shows it as revoked.');
        redirect('certificates/index');
    }

    public function delete(): void
    {
        require_role('admin');
        if (!is_post()) {
            not_found();
        }
        $id = (int)post('id');
        $c = Certificate::find($id);
        if ($c && Certificate::deleteDraft($id)) {
            audit_log('delete', 'certificate', $id, $c['cert_no'] . ' (draft)');
            flash_set('success', 'Draft deleted.');
        } else {
            flash_set('error', 'Only drafts can be deleted. Use Revoke for issued certificates.');
        }
        redirect('certificates/review');
    }

    private function stream(string $pdf, string $filename): void
    {
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }

    /** MySQL error 1062 = duplicate entry (UNIQUE key: one non-revoked certificate per student and course). */
    private static function isDuplicate(PDOException $e): bool
    {
        return (int)($e->errorInfo[1] ?? 0) === 1062;
    }

    /** Remember up to 5 registration numbers of skipped students for the result message. */
    private static function noteSkipped(array &$regs, array $student): void
    {
        if (count($regs) < 5 && !empty($student['reg_no'])) {
            $regs[] = (string)$student['reg_no'];
        }
    }
}