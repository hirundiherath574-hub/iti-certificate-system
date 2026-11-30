<?php
$typeLabels = ['auto' => 'Automatic', 'manual' => 'Manual', 'pre-restore' => 'Before restore'];
$hoursSinceAuto = $lastAuto ? (time() - $lastAuto['time']) / 3600 : null;
$autoStale = $lastAuto === null || $hoursSinceAuto > 36;
?>
<style>
    .bk { max-width: 980px; }
    .bk .card { margin-bottom: 16px; }
    .bk .bk-two { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: start; }
    .bk .bk-two .card { margin-bottom: 0; }
    @media (max-width: 900px) { .bk .bk-two { grid-template-columns: 1fr; } }
    .bk .bk-danger { background: #b3261e !important; }
    .bk .bk-row { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
    .bk .bk-row input[type=text] { width: 150px; }
    .bk .bk-actions { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
    .bk .bk-actions form { display: flex; gap: 6px; align-items: center; margin: 0; }
    .bk .bk-actions input[type=text] { width: 100px; padding: 5px 8px; }
    .bk .bk-tag { display: inline-block; padding: 1px 9px; border-radius: 10px; font-size: 12px; font-weight: 600; background: #e6ecf7; color: #1a3c6e; }
    .bk .bk-tag.auto { background: #dff3e2; color: #1f6b2a; }
    .bk .bk-tag.pre-restore { background: #fff4cc; color: #8a6d00; }
    .bk .bk-status { padding: 10px 14px; border-radius: 8px; background: #dff3e2; color: #1f6b2a; margin-bottom: 12px; }
    .bk .bk-status.warn { background: #fbe0de; color: #a3231b; }
    .bk ol { margin: 8px 0 0 18px; padding: 0; }
    .bk ol li { margin: 6px 0; }
    .bk code { background: #f3f4f7; padding: 1px 6px; border-radius: 4px; word-break: break-all; }
    .bk-warnbox { background: #fff4cc; color: #6b5400; border-radius: 8px; padding: 10px 14px; margin: 0 0 12px; font-size: 14px; }
</style>

<div class="bk">
    <?php if ($dirError): ?>
        <div class="alert error">The backup folder has a problem: <?= e($dirError) ?></div>
    <?php endif; ?>

    <div class="bk-two" style="margin-bottom:16px">
        <div class="card">
            <h3>Database backup</h3>
            <p>A full copy of the system data (students, courses, certificates, users and logs) as one <b>.sql</b> file.</p>
            <div class="bk-row">
                <form method="post" action="<?= url('backup/download') ?>">
                    <?= csrf_field() ?>
                    <button class="btn">Download backup (.sql)</button>
                </form>
                <form method="post" action="<?= url('backup/createNow') ?>">
                    <?= csrf_field() ?>
                    <button class="btn alt">Save a copy on the server</button>
                </form>
            </div>
            <p class="muted" style="margin-top:14px">
                Take a backup before every batch of certificates and after big changes. Keep a downloaded copy on a USB drive or Google Drive, not only on this computer.
                The file contains student names, phone numbers, emails and user password hashes, so keep it private.
            </p>
        </div>

        <div class="card">
            <h3>Restore from a file</h3>
            <div class="bk-warnbox"><b>Restore replaces all current data</b> (students, certificates, users, logs) with the data in the file. A safety copy of the current data is saved first.</div>
            <form method="post" action="<?= url('backup/restoreUpload') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <label>Backup file (.sql, up to 50 MB)
                    <input type="file" name="sqlfile" accept=".sql" required></label>
                <label>Type <b>RESTORE</b> to confirm
                    <input type="text" name="confirm" autocomplete="off" placeholder="RESTORE" required></label>
                <button class="btn bk-danger" onclick="return confirm('Replace ALL current data with the data in this file?');">Restore</button>
            </form>
            <p class="muted" style="margin-top:12px">Use files made by this page only. Files from other systems are rejected.</p>
        </div>
    </div>

    <div class="card">
        <h3>Saved backups</h3>
        <?php if ($lastAuto): ?>
            <div class="bk-status<?= $autoStale ? ' warn' : '' ?>">
                Last automatic backup: <b><?= e(date('j M Y, H:i', $lastAuto['time'])) ?></b>
                <?php if ($autoStale): ?> (more than a day and a half ago, check Windows Task Scheduler below)<?php endif; ?>
            </div>
        <?php else: ?>
            <div class="bk-status warn">No automatic backup has run yet. Set up the daily task below.</div>
        <?php endif; ?>

        <?php if (!$backups): ?>
            <p class="muted">No backups are saved on the server yet. Use "Save a copy on the server" above.</p>
        <?php else: ?>
            <table>
                <tr><th>File</th><th>Type</th><th>Size</th><th>Created</th><th>Actions</th></tr>
                <?php foreach ($backups as $b): ?>
                    <tr>
                        <td><?= e($b['name']) ?></td>
                        <td><span class="bk-tag <?= e($b['type']) ?>"><?= e($typeLabels[$b['type']] ?? $b['type']) ?></span></td>
                        <td><?= e(backup_human_size($b['size'])) ?></td>
                        <td><?= e(date('j M Y, H:i', $b['time'])) ?></td>
                        <td>
                            <div class="bk-actions">
                                <form method="post" action="<?= url('backup/downloadSaved') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="name" value="<?= e($b['name']) ?>">
                                    <button class="btn small">Download</button>
                                </form>
                                <form method="post" action="<?= url('backup/restoreSaved') ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="name" value="<?= e($b['name']) ?>">
                                    <input type="text" name="confirm" autocomplete="off" placeholder="type RESTORE" required>
                                    <button class="btn small bk-danger" onclick="return confirm('Replace ALL current data with this backup?');">Restore</button>
                                </form>
                                <form method="post" action="<?= url('backup/delete') ?>" onsubmit="return confirm('Delete this backup file?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="name" value="<?= e($b['name']) ?>">
                                    <button class="btn small alt">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Automatic daily backup</h3>
        <p>Windows Task Scheduler runs this file every day. It saves a backup in <code>storage/backups</code> and keeps the last 14 automatic backups.</p>
        <p><code><?= e($batPath) ?></code></p>
        <ol>
            <li>Press the Windows key, type <b>Task Scheduler</b> and open it.</li>
            <li>On the right click <b>Create Basic Task...</b>, name it <b>ITI Certificate Backup</b>, then Next.</li>
            <li>Trigger: <b>Daily</b>, choose a time when the computer is on (for example 12:30 PM), then Next.</li>
            <li>Action: <b>Start a program</b>. In <b>Program/script</b> paste the file path shown above, then Next and Finish.</li>
            <li>Double-click the new task, open the <b>Settings</b> tab, tick <b>Run task as soon as possible after a scheduled start is missed</b>, then OK.</li>
            <li>Right-click the task and choose <b>Run</b> to test it. This page shows "Last automatic backup" when it worked.</li>
        </ol>
        <p class="muted" style="margin-top:12px">MySQL (XAMPP) must be running when the task starts. If it is not, the backup fails and the reason is written to <code>storage/logs/backup.log</code>.</p>
    </div>
</div>