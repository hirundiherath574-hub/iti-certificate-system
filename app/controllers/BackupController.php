<?php
require_once __DIR__ . '/../helpers/backup.php';

class BackupController
{
    private const MAX_UPLOAD = 50 * 1024 * 1024; // 50 MB

    public function __construct()
    {
        require_role('admin');
    }

    public function index(): void
    {
        $error = null;
        $backups = [];
        try {
            $backups = backup_list();
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
        $lastAuto = null;
        foreach ($backups as $b) {
            if ($b['type'] === 'auto') {
                $lastAuto = $b;
                break;
            }
        }
        view('backup/index', [
            'title'    => 'Backup',
            'backups'  => $backups,
            'lastAuto' => $lastAuto,
            'dirError' => $error,
            'batPath'  => str_replace('/', '\\', ROOT_PATH) . '\\cli\\backup_daily.bat',
        ]);
    }

    /** Download a fresh backup straight to the browser (same as before). */
    public function download(): void
    {
        if (!is_post()) {
            not_found();
        }
        @set_time_limit(0);
        $file = 'iti_backup_' . date('Y-m-d_H-i') . '.sql';

        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        backup_dump(db(), function (string $s) {
            echo $s;
        });

        if (function_exists('audit_log')) {
            audit_log('backup', 'database', null, $file);
        }
        exit;
    }

    /** Create a backup file on the server (kept in storage/backups). */
    public function createNow(): void
    {
        if (!is_post()) {
            not_found();
        }
        @set_time_limit(0);
        try {
            $name = basename(backup_create('manual'));
        } catch (Throwable $e) {
            flash_set('error', 'Backup failed: ' . $e->getMessage());
            redirect('backup/index');
        }
        audit_log('backup', 'database', null, $name);
        flash_set('success', 'Backup saved on the server: ' . $name);
        redirect('backup/index');
    }

    /** Download one of the saved backups. */
    public function downloadSaved(): void
    {
        if (!is_post()) {
            not_found();
        }
        $path = $this->savedPath((string)post('name'));
        if ($path === null) {
            flash_set('error', 'That backup file was not found.');
            redirect('backup/index');
        }
        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit;
    }

    public function delete(): void
    {
        if (!is_post()) {
            not_found();
        }
        $path = $this->savedPath((string)post('name'));
        if ($path === null || !@unlink($path)) {
            flash_set('error', 'Could not delete that backup file.');
            redirect('backup/index');
        }
        audit_log('backup_delete', 'database', null, basename($path));
        flash_set('success', 'Backup deleted: ' . basename($path));
        redirect('backup/index');
    }

    /** Restore from a backup saved on the server. */
    public function restoreSaved(): void
    {
        if (!is_post()) {
            not_found();
        }
        $this->requireConfirm();
        $path = $this->savedPath((string)post('name'));
        if ($path === null) {
            flash_set('error', 'That backup file was not found.');
            redirect('backup/index');
        }
        $this->runRestore((string)file_get_contents($path), basename($path));
    }

    /** Restore from an uploaded .sql file. */
    public function restoreUpload(): void
    {
        if (!is_post()) {
            not_found();
        }
        $this->requireConfirm();
        $up = $_FILES['sqlfile'] ?? null;
        if (!$up || $up['error'] === UPLOAD_ERR_NO_FILE) {
            flash_set('error', 'Choose a .sql backup file first.');
            redirect('backup/index');
        }
        if ($up['error'] === UPLOAD_ERR_INI_SIZE || $up['error'] === UPLOAD_ERR_FORM_SIZE) {
            flash_set('error', 'The file is larger than the server upload limit.');
            redirect('backup/index');
        }
        if ($up['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($up['tmp_name'])) {
            flash_set('error', 'The upload failed, please try again.');
            redirect('backup/index');
        }
        if (strtolower(pathinfo((string)$up['name'], PATHINFO_EXTENSION)) !== 'sql') {
            flash_set('error', 'Only .sql files can be restored.');
            redirect('backup/index');
        }
        if ($up['size'] > self::MAX_UPLOAD) {
            flash_set('error', 'The file is larger than 50 MB.');
            redirect('backup/index');
        }
        $this->runRestore((string)file_get_contents($up['tmp_name']), basename((string)$up['name']));
    }

    // ------------------------------------------------------------------

    private function requireConfirm(): void
    {
        if (trim((string)post('confirm')) !== 'RESTORE') {
            flash_set('error', 'Restore cancelled. Type RESTORE (capital letters) to confirm.');
            redirect('backup/index');
        }
    }

    /** Returns the full path of a saved backup, or null if the name is not a valid saved backup. */
    private function savedPath(string $name): ?string
    {
        if (!preg_match(BACKUP_NAME_RE, $name)) {
            return null;
        }
        try {
            $p = backup_dir() . '/' . $name;
        } catch (Throwable $e) {
            return null;
        }
        return is_file($p) ? $p : null;
    }

    private function runRestore(string $sql, string $label): void
    {
        @set_time_limit(0);
        ignore_user_abort(true);
        $sql = (string)preg_replace('/^\xEF\xBB\xBF/', '', $sql);

        foreach (['users', 'students', 'courses', 'certificates'] as $t) {
            if (!preg_match('/CREATE\s+TABLE\s+(IF\s+NOT\s+EXISTS\s+)?`' . $t . '`/i', $sql)) {
                flash_set('error', 'This file does not look like a backup of this system (table "' . $t . '" is missing). Nothing was changed.');
                redirect('backup/index');
            }
        }
        $stmts = backup_split_sql($sql);
        if (!$stmts) {
            flash_set('error', 'The file is empty. Nothing was changed.');
            redirect('backup/index');
        }
        $bad = backup_check_statements($stmts);
        if ($bad !== null) {
            flash_set('error', $bad);
            redirect('backup/index');
        }

        // Safety copy of the current data before anything is replaced.
        try {
            $safety = basename(backup_create('pre-restore'));
            backup_prune('pre-restore', 10);
        } catch (Throwable $e) {
            flash_set('error', 'Could not create the safety backup, so nothing was restored: ' . $e->getMessage());
            redirect('backup/index');
        }

        $pdo = db();
        $failed = null;
        try {
            $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
            foreach ($stmts as $i => $s) {
                try {
                    $pdo->exec($s);
                } catch (PDOException $e) {
                    $failed = 'statement ' . ($i + 1) . ' of ' . count($stmts) . ': ' . $e->getMessage();
                    break;
                }
            }
        } finally {
            try {
                $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
            } catch (Throwable $e) {
                // ignore
            }
        }

        if ($failed !== null) {
            try {
                audit_log('restore_failed', 'database', null, $label);
            } catch (Throwable $e) {
                // the audit table may be half restored
            }
            flash_set('error', 'Restore stopped at ' . $failed . '. The data may be partly restored. Your data from before the restore is saved as ' . $safety . ' in the list below, restore that file to go back.');
            redirect('backup/index');
        }

        try {
            audit_log('restore', 'database', null, 'from ' . $label . ' (safety copy: ' . $safety . ')');
        } catch (Throwable $e) {
            // the logged-in user may not exist in the restored data
        }
        flash_set('success', 'Database restored from ' . $label . '. Your data from before the restore was saved as ' . $safety . '. If you are asked to sign in again, use a user from the restored data.');
        redirect('backup/index');
    }
}