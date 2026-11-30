<?php
/**
 * app/controllers/ProgramController.php
 *
 * "Program certificate" (Capacity Building Program format).
 * Staff type: names (one per line), program line, program title, designation,
 * date text, signer.  One PDF page per name.
 *
 * Routes: programs/index, programs/create, programs/store,
 *         programs/pdf&ids=1,2,3  (or &id=1 / &batch=1),  programs/sample (CSV template),
 *         programs/delete (POST)
 *
 * Views:  app/views/program/form.php, app/views/program/index.php
 * Template: app/views/pdf_templates/_program_cert.php
 */

class ProgramController
{
    private const DEFAULTS = [
        'names'         => '',
        'program_label' => 'Capacity Building Program on',
        'program_title' => 'Enhancing Technical Knowledge and Practical Skills',
        'designation'   => "Technical Aides\nof\nIrrigation Department",
        'date_text'     => '',
        'signer_name'   => 'Eng. P. Rasikaran',
        'signer_title'  => "Director\nIrrigation Training Institute\nIrrigation Department\nGalgamuwa",
    ];

    /* ---------- list ---------- */
    public function index(): void
    {
        $rows = $this->db()
            ->query('SELECT * FROM program_certificates ORDER BY id DESC LIMIT 300')
            ->fetchAll(PDO::FETCH_ASSOC);
        $this->render('program/index', ['rows' => $rows]);
    }

    /* ---------- form ---------- */
    public function create(): void
    {
        $d = self::DEFAULTS;
        try {
            if (class_exists('SettingsService')) {
                $set = new SettingsService($this->db());
                $nm  = trim((string)$set->get('signatory_1_name', ''));
                $tt  = trim((string)$set->get('signatory_1_title', ''));
                if ($nm !== '') {
                    $d['signer_name'] = $nm;
                }
                if ($tt !== '') {
                    $d['signer_title'] = $tt;
                }
            }
        } catch (Throwable $e) {
            // keep the built-in defaults
        }
        // remember the last typed values after a validation error
        if (!empty($_SESSION['program_old']) && is_array($_SESSION['program_old'])) {
            $d = array_merge($d, $_SESSION['program_old']);
            unset($_SESSION['program_old']);
        }
        $this->render('program/form', ['d' => $d]);
    }

    /* ---------- save + open PDF (typed names and/or CSV) ---------- */
    public function store(): void
    {
        $this->requirePost();

        $in = [];
        foreach (self::DEFAULTS as $k => $_) {
            $in[$k] = trim((string)($_POST[$k] ?? ''));
        }

        // 1) rows from the textarea (name only)
        $rows = [];
        foreach (preg_split('/\R/', $in['names']) as $n) {
            $n = trim(preg_replace('/\s+/', ' ', $n));
            if ($n !== '') {
                $rows[] = ['name' => $n, 'designation' => '', 'organization' => '', 'program_title' => '', 'date_text' => ''];
            }
        }

        // 2) rows from the CSV file
        $error = '';
        if (isset($_FILES['csv']) && ($_FILES['csv']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['csv']['error'] !== UPLOAD_ERR_OK) {
                $error = 'CSV upload failed. Try again.';
            } elseif ($_FILES['csv']['size'] > 2 * 1024 * 1024) {
                $error = 'CSV file is too large (max 2 MB).';
            } elseif (!in_array(strtolower(pathinfo($_FILES['csv']['name'], PATHINFO_EXTENSION)), ['csv', 'txt'], true)) {
                $error = 'Please upload a .csv file.';
            } else {
                $rows = array_merge($rows, $this->readCsv($_FILES['csv']['tmp_name']));
            }
        }

        // 3) fill blanks from the form values and validate every row
        $final = [];
        if ($error === '') {
            if (!$rows) {
                $error = 'Enter at least one name or upload a CSV file.';
            } elseif (count($rows) > 500) {
                $error = 'Maximum 500 certificates at a time.';
            }
        }
        if ($error === '') {
            foreach ($rows as $i => $r) {
                $no = $i + 1;
                if ($r['organization'] !== '') {
                    $desig = ($r['designation'] !== '' ? $r['designation'] : 'Participant') . "\nof\n" . $r['organization'];
                } elseif ($r['designation'] !== '') {
                    $desig = str_replace('|', "\n", $r['designation']);
                } else {
                    $desig = $in['designation'];
                }
                $title = $r['program_title'] !== '' ? $r['program_title'] : $in['program_title'];
                $date  = $r['date_text'] !== '' ? $r['date_text'] : $in['date_text'];

                if ($r['name'] === '')      { $error = "Row $no: name is empty.";        break; }
                if (mb_strlen($r['name']) > 150) { $error = "Row $no: name is too long."; break; }
                if ($title === '')          { $error = "Row $no: program title is missing."; break; }
                if ($desig === '')          { $error = "Row $no: designation is missing.";   break; }
                if ($date === '')           { $error = "Row $no: date is missing.";          break; }

                $final[] = ['name' => $r['name'], 'title' => $title, 'desig' => $desig, 'date' => $date];
            }
        }
        if ($error === '' && $in['signer_name'] === '') {
            $error = 'Signer name is required.';
        }

        if ($error !== '') {
            $this->session();
            $in['names'] = $in['names'];
            $_SESSION['program_old'] = $in;
            $this->flash($error, 'error');
            $this->redirect('programs/create');
            return;
        }

        $pdo = $this->db();
        $st  = $pdo->prepare(
            'INSERT INTO program_certificates
             (recipient_name, program_label, program_title, designation, date_text, signer_name, signer_title)
             VALUES (:n, :l, :t, :d, :dt, :sn, :st)'
        );
        $ids = [];
        $pdo->beginTransaction();
        try {
            foreach ($final as $f) {
                $st->execute([
                    ':n'  => $f['name'],
                    ':l'  => $in['program_label'],
                    ':t'  => $f['title'],
                    ':d'  => $f['desig'],
                    ':dt' => $f['date'],
                    ':sn' => $in['signer_name'],
                    ':st' => $in['signer_title'],
                ]);
                $ids[] = (int)$pdo->lastInsertId();
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $this->session();
        $_SESSION['program_batch'] = $ids;
        $this->redirect('programs/pdf&batch=1');
    }

    /* ---------- sample CSV download ---------- */
    public function sample(): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="program-certificates-sample.csv"');
        echo "\xEF\xBB\xBF";
        echo "name,designation,organization,program_title,date_text\r\n";
        echo "N.M.C.D. Bandara,Technical Aides,Irrigation Department,,\r\n";
        echo "K.L. Perera,Technical Officers,Irrigation Department,,\r\n";
        echo "S. Fernando,Work Supervisors,Irrigation Department,,\r\n";
        exit;
    }

    /** Reads a CSV file into rows. Header names: name, designation, organization, program_title, date_text. */
    private function readCsv(string $path): array
    {
        $raw = (string)file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        if (function_exists('mb_check_encoding') && !mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }
        $firstLine = strtok($raw, "\n") ?: '';
        $delim = ',';
        $best  = substr_count($firstLine, ',');
        foreach ([';', "\t"] as $d) {
            if (substr_count($firstLine, $d) > $best) {
                $best  = substr_count($firstLine, $d);
                $delim = $d;
            }
        }

        $aliases = [
            'name' => 'name', 'recipient' => 'name', 'recipient_name' => 'name', 'full_name' => 'name',
            'designation' => 'designation', 'post' => 'designation', 'position' => 'designation',
            'organization' => 'organization', 'organisation' => 'organization', 'department' => 'organization',
            'program_title' => 'program_title', 'program' => 'program_title', 'title' => 'program_title',
            'date_text' => 'date_text', 'date' => 'date_text', 'dates' => 'date_text',
        ];

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $raw);
        rewind($fh);

        $map  = null;
        $rows = [];
        while (($cols = fgetcsv($fh, 0, $delim)) !== false) {
            $cols = array_map(fn($v) => trim((string)$v), $cols);
            if (!array_filter($cols, 'strlen')) {
                continue;
            }
            if ($map === null) {
                $norm = array_map(fn($h) => $aliases[str_replace([' ', '-'], '_', strtolower($h))] ?? '', $cols);
                if (in_array('name', $norm, true)) {          // first line is a header
                    $map = [];
                    foreach ($norm as $pos => $field) {
                        if ($field !== '' && !isset($map[$field])) {
                            $map[$field] = $pos;
                        }
                    }
                    continue;
                }
                // no header: assume the default column order
                $map = ['name' => 0, 'designation' => 1, 'organization' => 2, 'program_title' => 3, 'date_text' => 4];
            }
            $row = [];
            foreach (['name', 'designation', 'organization', 'program_title', 'date_text'] as $f) {
                $row[$f] = isset($map[$f]) ? trim(preg_replace('/\s+/', ' ', (string)($cols[$map[$f]] ?? ''))) : '';
            }
            $rows[] = $row;
        }
        fclose($fh);
        return $rows;
    }

    /* ---------- PDF ---------- */
    public function pdf(): void
    {
        $this->session();
        if (!empty($_GET['batch']) && !empty($_SESSION['program_batch'])) {
            $ids = array_map('intval', (array)$_SESSION['program_batch']);
        } else {
            $raw = (string)($_GET['ids'] ?? $_GET['id'] ?? '');
            $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', $raw)))));
        }
        @ini_set('memory_limit', '768M');
        @set_time_limit(300);
        if (!$ids) {
            $this->redirect('programs/index');
            return;
        }

        $in   = implode(',', array_fill(0, count($ids), '?'));
        $st   = $this->db()->prepare("SELECT * FROM program_certificates WHERE id IN ($in) ORDER BY recipient_name ASC");
        $st->execute($ids);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        if (!$rows) {
            $this->flash('Nothing to print.', 'error');
            $this->redirect('programs/index');
            return;
        }

        $this->loadDompdf();
        $this->ensureCodes($rows);

        // Logos / seal / signature uploaded in Settings (same source as the other certificates)
        $logoLeft = $logoCenter = $logoRight = $seal = '';
        $sigSettingName = '';
        $sigSettingImg  = '';
        try {
            if (class_exists('SettingsService')) {
                $set        = new SettingsService($this->db());
                $logoLeft   = (string)$set->imageDataUri('logo_left');
                $logoCenter = (string)$set->imageDataUri('logo_center');
                $logoRight  = (string)$set->imageDataUri('logo_right');
                $seal       = (string)$set->imageDataUri('seal');
                $sigSettingName = trim((string)$set->get('signatory_1_name', ''));
                $sigSettingImg  = (string)$set->imageDataUri('signature_1');
            }
        } catch (Throwable $e) {
            // fall back to the pictures in public/assets/img
        }

        $tpl  = dirname(__DIR__) . '/views/pdf_templates/_program_cert.php';
        $html = '<html><head><meta charset="utf-8"></head><body style="margin:0;padding:0;">';
        $n    = count($rows);
        foreach ($rows as $i => $p) {
            $last = ($i === $n - 1);
            $qr   = $this->qrFor((string)($p['qr_hash'] ?? ''));
            // the Director's signature picture only when the signer is that person
            $sigImg = ($sigSettingName !== '' && strcasecmp(trim((string)$p['signer_name']), $sigSettingName) === 0)
                ? $sigSettingImg : '';
            ob_start();
            include $tpl;
            $html .= ob_get_clean();
        }
        $html .= '</body></html>';

        $opt = new \Dompdf\Options();
        $opt->set('isRemoteEnabled', false);
        $opt->set('defaultFont', 'Times');
        $dompdf = new \Dompdf\Dompdf($opt);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();
        $dompdf->stream('program-certificates.pdf', ['Attachment' => false]);
        exit;
    }

    /* ---------- delete ---------- */
    public function delete(): void
    {
        $this->requirePost();
        $id = (int)($_POST['id'] ?? 0);
        $this->db()->prepare('DELETE FROM program_certificates WHERE id = :id')->execute([':id' => $id]);
        $this->flash('Deleted.');
        $this->redirect('programs/index');
    }

    /** Gives every row a certificate number and a verify hash (needs program_certificates_qr.sql). */
    private function ensureCodes(array &$rows): void
    {
        $upd = $this->db()->prepare('UPDATE program_certificates SET cert_no = :no, qr_hash = :h WHERE id = :id');
        foreach ($rows as &$r) {
            if (!empty($r['qr_hash']) && !empty($r['cert_no'])) {
                continue;
            }
            $r['qr_hash'] = bin2hex(random_bytes(16));
            $year         = date('Y', strtotime((string)($r['created_at'] ?? 'now')) ?: time());
            $r['cert_no'] = 'PC-' . $year . '-' . str_pad((string)$r['id'], 5, '0', STR_PAD_LEFT);
            $upd->execute([':no' => $r['cert_no'], ':h' => $r['qr_hash'], ':id' => $r['id']]);
        }
        unset($r);
    }

    /** QR picture (data: URI) pointing to public/verify_program.php next to the normal verify page. */
    private function qrFor(string $hash): string
    {
        if ($hash === '' || !class_exists('QrService') || !function_exists('verify_url')) {
            return '';
        }
        $dir = preg_replace('#[^/]*$#', '', (string)strtok((string)verify_url('x'), '?'));
        return (string)QrService::dataUri($dir . 'verify_program.php?h=' . $hash);
    }

    /* =====================================================================
     * internals / adapters (use project helpers when they exist)
     * ===================================================================== */

    private function loadDompdf(): void
    {
        if (class_exists('\Dompdf\Dompdf')) {
            return;
        }
        $roots = [];
        if (defined('ROOT_PATH')) {
            $roots[] = ROOT_PATH;
        }
        $roots[] = dirname(__DIR__, 2);
        foreach ($roots as $r) {
            if (is_file($r . '/vendor/autoload.php')) {
                require_once $r . '/vendor/autoload.php';
                return;
            }
        }
    }

    private function session(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    private function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->redirect('programs/index');
            exit;
        }
    }

    private function db(): PDO
    {
        if (function_exists('db')) {
            return db();
        }
        if (class_exists('Database') && method_exists('Database', 'connection')) {
            return Database::connection();
        }
        static $pdo = null;
        if ($pdo === null) {
            $pdo = new PDO(
                'mysql:host=127.0.0.1;dbname=iti_certificate_system;charset=utf8mb4',
                'root',
                '',
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
        }
        return $pdo;
    }

    private function render(string $view, array $vars = []): void
    {
        if (function_exists('view')) {
            view($view, $vars);
            return;
        }
        if (function_exists('render')) {
            render($view, $vars);
            return;
        }
        extract($vars, EXTR_SKIP);
        $file = dirname(__DIR__) . '/views/' . $view . '.php';
        $layout = dirname(__DIR__) . '/views/layout.php';
        if (is_file($layout)) {
            $content = $file;
            require $layout;
        } else {
            require $file;
        }
    }

    /** $route may carry extra query parameters, e.g. "programs/pdf&batch=1". */
    private function redirect(string $route): void
    {
        $extra = '';
        if (($p = strpos($route, '&')) !== false) {
            $extra = substr($route, $p);
            $route = substr($route, 0, $p);
        }
        header('Location: index.php?r=' . str_replace('/', '%2F', $route) . $extra);
        exit;
    }

    private function flash(string $msg, string $type = 'success'): void
    {
        if (function_exists('flash')) {
            flash($msg, $type);
            return;
        }
        $this->session();
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
    }
}