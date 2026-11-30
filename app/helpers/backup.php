<?php
/**
 * Backup helpers. Used by BackupController (web) and cli/backup.php (Windows Task Scheduler).
 * Needs ROOT_PATH and db() to be available.
 */

const BACKUP_NAME_RE = '/^(auto|manual|pre-restore)_\d{4}-\d{2}-\d{2}_\d{2}-\d{2}-\d{2}\.sql$/';

/** storage/backups, created on first use and blocked from web access. */
function backup_dir(): string
{
    $dir = ROOT_PATH . '/storage/backups';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
        throw new RuntimeException('Could not create the folder storage/backups.');
    }
    $ht = $dir . '/.htaccess';
    if (!is_file($ht)) {
        @file_put_contents($ht, "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n");
    }
    if (!is_file($dir . '/index.html')) {
        @file_put_contents($dir . '/index.html', '');
    }
    if (!is_writable($dir)) {
        throw new RuntimeException('The folder storage/backups is not writable.');
    }
    return $dir;
}

/** Streams a full SQL dump of the database to $out(string). */
function backup_dump(PDO $pdo, callable $out): void
{
    $out("-- ITI Certificate System backup\n-- Created: " . date('Y-m-d H:i:s') . "\n\n");
    $out("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $t) {
        $create = $pdo->query('SHOW CREATE TABLE `' . $t . '`')->fetch(PDO::FETCH_NUM);
        $out("DROP TABLE IF EXISTS `$t`;\n" . $create[1] . ";\n\n");

        $stmt = $pdo->query('SELECT * FROM `' . $t . '`');
        $chunk = [];
        while ($r = $stmt->fetch(PDO::FETCH_NUM)) {
            $chunk[] = '(' . implode(',', array_map(
                fn($v) => $v === null ? 'NULL' : $pdo->quote((string)$v),
                $r
            )) . ')';
            if (count($chunk) >= 100) {
                $out("INSERT INTO `$t` VALUES\n" . implode(",\n", $chunk) . ";\n");
                $chunk = [];
            }
        }
        if ($chunk) {
            $out("INSERT INTO `$t` VALUES\n" . implode(",\n", $chunk) . ";\n");
        }
        $out("\n");
    }
    $out("SET FOREIGN_KEY_CHECKS=1;\n");
}

/** Writes a backup file into storage/backups and returns its full path. $type: auto | manual | pre-restore */
function backup_create(string $type = 'manual'): string
{
    $dir = backup_dir();
    $path = $dir . '/' . $type . '_' . date('Y-m-d_H-i-s') . '.sql';
    $tmp = $path . '.part';
    $fh = @fopen($tmp, 'wb');
    if (!$fh) {
        throw new RuntimeException('Could not write to storage/backups.');
    }
    try {
        backup_dump(db(), function (string $s) use ($fh) {
            fwrite($fh, $s);
        });
    } catch (Throwable $e) {
        fclose($fh);
        @unlink($tmp);
        throw $e;
    }
    fclose($fh);
    if (!@rename($tmp, $path)) {
        @unlink($tmp);
        throw new RuntimeException('Could not save the backup file.');
    }
    return $path;
}

/** Saved backups, newest first: [ [name, type, size, time], ... ] */
function backup_list(): array
{
    $dir = backup_dir();
    $out = [];
    foreach (glob($dir . '/*.sql') ?: [] as $p) {
        $n = basename($p);
        if (!preg_match(BACKUP_NAME_RE, $n, $m)) {
            continue;
        }
        $out[] = ['name' => $n, 'type' => $m[1], 'size' => (int)filesize($p), 'time' => (int)filemtime($p)];
    }
    usort($out, fn($a, $b) => $b['time'] <=> $a['time'] ?: strcmp($b['name'], $a['name']));
    return $out;
}

function backup_last_auto(): ?array
{
    foreach (backup_list() as $b) {
        if ($b['type'] === 'auto') {
            return $b;
        }
    }
    return null;
}

/** Keeps only the newest $keep files of one type. Returns how many were removed. */
function backup_prune(string $type, int $keep): int
{
    $n = 0;
    $i = 0;
    foreach (backup_list() as $b) {
        if ($b['type'] !== $type) {
            continue;
        }
        if (++$i > $keep && @unlink(backup_dir() . '/' . $b['name'])) {
            $n++;
        }
    }
    return $n;
}

function backup_human_size(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    return number_format(max($bytes, 1) / 1024, 0) . ' KB';
}

/** Splits an SQL dump into statements (respects quotes, backticks and comments). */
function backup_split_sql(string $sql): array
{
    $out = [];
    $buf = '';
    $len = strlen($sql);
    $inStr = false;
    $q = '';
    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        if ($inStr) {
            $buf .= $ch;
            if ($ch === '\\' && $i + 1 < $len) {
                $buf .= $sql[++$i];
                continue;
            }
            if ($ch === $q) {
                $inStr = false;
            }
            continue;
        }
        if ($ch === "'" || $ch === '"') {
            $inStr = true;
            $q = $ch;
            $buf .= $ch;
            continue;
        }
        if ($ch === '`') {
            $j = strpos($sql, '`', $i + 1);
            if ($j === false) {
                $buf .= substr($sql, $i);
                break;
            }
            $buf .= substr($sql, $i, $j - $i + 1);
            $i = $j;
            continue;
        }
        $isDashComment = $ch === '-' && ($sql[$i + 1] ?? '') === '-' && in_array($sql[$i + 2] ?? "\n", [' ', "\t", "\r", "\n"], true);
        if ($isDashComment || $ch === '#') {
            $nl = strpos($sql, "\n", $i);
            if ($nl === false) {
                break;
            }
            $i = $nl;
            $buf .= "\n";
            continue;
        }
        if ($ch === ';') {
            $s = trim($buf);
            if ($s !== '') {
                $out[] = $s;
            }
            $buf = '';
            continue;
        }
        $buf .= $ch;
    }
    $s = trim($buf);
    if ($s !== '') {
        $out[] = $s;
    }
    return $out;
}

/** Only plain table restore statements are allowed. Returns an error message, or null if all are fine. */
function backup_check_statements(array $stmts): ?string
{
    $setOk = 'NAMES|FOREIGN_KEY_CHECKS|UNIQUE_CHECKS|SQL_MODE|TIME_ZONE|SQL_NOTES|AUTOCOMMIT|CHARACTER_SET|@';
    foreach ($stmts as $stmt) {
        $s = preg_replace('/^(?:\s|\/\*(?!!).*?\*\/)+/s', '', $stmt);
        $ok = preg_match('/^SET\s+(' . $setOk . ')/i', $s)
            || preg_match('/^\/\*!\d*\s*SET\s+(' . $setOk . ')/i', $s)
            || preg_match('/^(DROP\s+TABLE\s+IF\s+EXISTS|DROP\s+TABLE|CREATE\s+TABLE(?:\s+IF\s+NOT\s+EXISTS)?|INSERT\s+INTO|ALTER\s+TABLE|LOCK\s+TABLES)\s+`[A-Za-z0-9_]+`(?!\.)/i', $s)
            || preg_match('/^(UNLOCK\s+TABLES|START\s+TRANSACTION|COMMIT)$/i', $s);
        if (!$ok) {
            return 'The file contains a statement that a normal backup does not contain ("' . mb_substr($s, 0, 60) . '..."), so it was rejected. Nothing was changed.';
        }
    }
    return null;
}