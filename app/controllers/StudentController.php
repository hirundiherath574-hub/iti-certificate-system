<?php
/**
 * app/controllers/StudentController.php
 *
 * Students: list (search), add, edit, delete.
 * Fields: title (Mr./Ms./Dr.), name, university.
 *
 * Routes used (public/index.php?r=...):
 *   students/index, students/create, students/store, students/import, students/sample,
 *   students/edit&id=N, students/update&id=N, students/delete (POST),
 *   students/save   (add when there is no id, update when there is an id)
 *
 * Views expected:
 *   app/views/students/index.php  ($students, $q)
 *   app/views/students/form.php   ($student, $action, $heading)
 *
 * The small helper methods at the bottom (db, render, redirect, flash, csrf)
 * use your project's own helper functions if they exist, otherwise a fallback.
 */

class StudentController
{
    private const TITLES = ['Mr.', 'Ms.', 'Mrs.', 'Dr.', 'Prof.', 'Rev.'];

    /* ---------- list ---------- */
    public function index(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        if ($q !== '') {
            $st = $this->db()->prepare(
                'SELECT * FROM students WHERE name LIKE :q OR university LIKE :q ORDER BY name ASC'
            );
            $st->execute([':q' => '%' . $q . '%']);
        } else {
            $st = $this->db()->query('SELECT * FROM students ORDER BY name ASC');
        }
        $students = $st->fetchAll(PDO::FETCH_ASSOC);

        $this->render('students/index', [
            'students' => $students,
            'q'        => $q,
            'titles'   => self::TITLES,
        ]);
    }

    /* ---------- add ---------- */
    public function create(): void
    {
        $this->render('students/form', [
            'student' => ['id' => '', 'title' => 'Mr.', 'name' => '', 'university' => ''],
            'action'  => 'students/store',
            'heading' => 'Add student',
            'titles'  => self::TITLES,
        ]);
    }

    public function store(): void
    {
        $this->requirePost();
        [$data, $error] = $this->validated();
        if ($error !== '') {
            $this->flash($error, 'error');
            $this->redirect('students/create');
            return;
        }

        $st = $this->db()->prepare(
            'INSERT INTO students (title, name, university) VALUES (:title, :name, :university)'
        );
        $st->execute($data);

        $this->flash('Student added.');
        $this->redirect('students/index');
    }

    /* ---------- save: add (no id) or update (with id) ---------- */
    public function save(): void
    {
        $this->requirePost();
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        if ($id > 0) {
            $this->update();
        } else {
            $this->store();
        }
    }

    /* ---------- edit ---------- */
    public function edit(): void
    {
        $student = $this->find((int)($_GET['id'] ?? 0));
        if (!$student) {
            $this->flash('Student not found.', 'error');
            $this->redirect('students/index');
            return;
        }

        $this->render('students/form', [
            'student' => $student,
            'action'  => 'students/update&id=' . (int)$student['id'],
            'heading' => 'Edit student',
            'titles'  => self::TITLES,
        ]);
    }

    public function update(): void
    {
        $this->requirePost();
        $id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
        if (!$this->find($id)) {
            $this->flash('Student not found.', 'error');
            $this->redirect('students/index');
            return;
        }

        [$data, $error] = $this->validated();
        if ($error !== '') {
            $this->flash($error, 'error');
            $this->redirect('students/edit&id=' . $id);
            return;
        }

        $data[':id'] = $id;
        $st = $this->db()->prepare(
            'UPDATE students SET title = :title, name = :name, university = :university WHERE id = :id'
        );
        $st->execute($data);

        $this->flash('Student updated.');
        $this->redirect('students/index');
    }

    /* ---------- CSV import (GET = form, POST = import) ---------- */
    public function import(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->render('students/import', ['titles' => self::TITLES]);
            return;
        }

        $f = $_FILES['csv'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $this->flash('Choose a CSV file first.', 'error');
            $this->redirect('students/import');
            return;
        }
        if ($f['size'] > 2 * 1024 * 1024) {
            $this->flash('CSV file is too large (max 2 MB).', 'error');
            $this->redirect('students/import');
            return;
        }
        if (!in_array(strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)), ['csv', 'txt'], true)) {
            $this->flash('Please upload a .csv file.', 'error');
            $this->redirect('students/import');
            return;
        }

        $rows = $this->readCsv($f['tmp_name']);
        if (!$rows) {
            $this->flash('No rows found in the file.', 'error');
            $this->redirect('students/import');
            return;
        }

        $pdo   = $this->db();
        $check = $pdo->prepare('SELECT id FROM students WHERE LOWER(name) = LOWER(:n) AND LOWER(university) = LOWER(:u) LIMIT 1');
        $ins   = $pdo->prepare('INSERT INTO students (title, name, university) VALUES (:title, :name, :university)');

        $added = $dups = $bad = 0;
        $pdo->beginTransaction();
        try {
            foreach ($rows as $r) {
                $name  = $r['name'];
                $title = $r['title'];
                // "Mr. Kamal Perera" typed in the name column -> split the title off
                if ($title === '' && preg_match('/^(Mr|Ms|Mrs|Dr|Prof|Rev)\.?\s+(.+)$/i', $name, $m)) {
                    $title = ucfirst(strtolower($m[1])) . '.';
                    $name  = trim($m[2]);
                }
                if (!in_array($title, self::TITLES, true)) {
                    $title = '';
                }
                if ($name === '' || mb_strlen($name) > 150 || mb_strlen($r['university']) > 200) {
                    $bad++;
                    continue;
                }
                $check->execute([':n' => $name, ':u' => $r['university']]);
                if ($check->fetch()) {
                    $dups++;
                    continue;
                }
                $ins->execute([':title' => $title, ':name' => $name, ':university' => $r['university']]);
                $added++;
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $msg = "Imported $added student(s).";
        if ($dups) $msg .= " Skipped $dups duplicate(s).";
        if ($bad)  $msg .= " $bad row(s) were invalid.";
        $this->flash($msg, $added > 0 ? 'success' : 'error');
        $this->redirect('students/index');
    }

    /* ---------- sample CSV download ---------- */
    public function sample(): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="students-sample.csv"');
        echo "\xEF\xBB\xBF";
        echo "title,name,university\r\n";
        echo "Mr.,N.M.C.D. Bandara,University of Peradeniya\r\n";
        echo "Ms.,K.L. Perera,University of Moratuwa\r\n";
        exit;
    }

    /** @return array<int,array{title:string,name:string,university:string}> */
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
            'title' => 'title', 'salutation' => 'title', 'prefix' => 'title',
            'name' => 'name', 'full_name' => 'name', 'student_name' => 'name',
            'university' => 'university', 'institute' => 'university', 'campus' => 'university',
            'institution' => 'university',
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
                if (in_array('name', $norm, true)) {            // header row
                    $map = [];
                    foreach ($norm as $pos => $field) {
                        if ($field !== '' && !isset($map[$field])) {
                            $map[$field] = $pos;
                        }
                    }
                    continue;
                }
                $n = count($cols);                              // no header: guess by column count
                $map = $n >= 3 ? ['title' => 0, 'name' => 1, 'university' => 2]
                     : ($n === 2 ? ['name' => 0, 'university' => 1] : ['name' => 0]);
            }
            $row = [];
            foreach (['title', 'name', 'university'] as $k) {
                $row[$k] = isset($map[$k]) ? trim(preg_replace('/\s+/', ' ', (string)($cols[$map[$k]] ?? ''))) : '';
            }
            $rows[] = $row;
        }
        fclose($fh);
        return $rows;
    }

    /* ---------- delete ---------- */
    public function delete(): void
    {
        $this->requirePost();
        $id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);

        try {
            $st = $this->db()->prepare('DELETE FROM students WHERE id = :id');
            $st->execute([':id' => $id]);
            $this->flash('Student deleted.');
        } catch (PDOException $e) {
            // foreign key: the student already has certificates
            $this->flash('This student has certificates. Delete those certificates first.', 'error');
        }
        $this->redirect('students/index');
    }

    /* =====================================================================
     * internals
     * ===================================================================== */

    private function find(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $st = $this->db()->prepare('SELECT * FROM students WHERE id = :id');
        $st->execute([':id' => $id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /** @return array{0:array,1:string} [params, error message] */
    private function validated(): array
    {
        $title      = trim((string)($_POST['title'] ?? ''));
        $name       = trim(preg_replace('/\s+/', ' ', (string)($_POST['name'] ?? '')));
        $university = trim(preg_replace('/\s+/', ' ', (string)($_POST['university'] ?? '')));

        if (!in_array($title, self::TITLES, true)) {
            $title = '';
        }
        $error = '';
        if ($name === '') {
            $error = 'Student name is required.';
        } elseif (mb_strlen($name) > 150) {
            $error = 'Student name is too long.';
        } elseif (mb_strlen($university) > 200) {
            $error = 'University name is too long.';
        }

        return [[':title' => $title, ':name' => $name, ':university' => $university], $error];
    }

    private function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $this->redirect('students/index');
            exit;
        }
    }

    /* ---------- adapters: use project helpers when present ---------- */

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
        if (!is_file($file)) {
            http_response_code(500);
            echo 'View not found: ' . htmlspecialchars($view);
            return;
        }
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
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
    }
}