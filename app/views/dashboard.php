<?php
$draft = (int)($counts['draft'] ?? 0);
$printed = (int)($counts['printed'] ?? 0);

// Greeting in Sri Lanka time.
$tz = new DateTimeZone('Asia/Colombo');
$now = new DateTime('now', $tz);
$hour = (int)$now->format('G');
$greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
$me = auth_user();

// Stroke icons (24x24).
$icons = [
    'students'   => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'courses'    => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
    'printed'    => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="m9 15 2 2 4-4"/>',
    'draft'      => '<path d="M12 22h6a2 2 0 0 0 2-2V7l-5-5H6a2 2 0 0 0-2 2v10"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M10.4 12.6a2 2 0 1 1 3 3L8 21l-4 1 1-4z"/>',
    'generate'   => '<rect x="8" y="8" width="14" height="14" rx="2"/><path d="M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2"/>',
    'addstudent' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6"/><path d="M22 11h-6"/>',
    'history'    => '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l4 2"/>',
    'check'      => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
    'database'   => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/>',
    'shield'     => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
    'upload'     => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
    'clock'      => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
];
$icon = function (string $name, int $size = 20) use ($icons): string {
    return '<svg viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($icons[$name] ?? '') . '</svg>';
};

$badge = function (string $status): string {
    return '<span class="d-badge d-b-' . e($status) . '">' . e(ucfirst($status)) . '</span>';
};

// Pick an icon + colour for an audit action.
$activityIcon = function (string $action): array {
    $a = strtolower($action);
    if (strpos($a, 'print') !== false)   return ['check', 'green'];
    if (strpos($a, 'approv') !== false)  return ['check', 'green'];
    if (strpos($a, 'backup') !== false)  return ['database', 'blue'];
    if (strpos($a, 'login') !== false)   return ['shield', 'red'];
    if (strpos($a, 'import') !== false)  return ['upload', 'blue'];
    if (strpos($a, 'generat') !== false) return ['generate', 'blue'];
    return ['clock', 'grey'];
};

// "Today", "Yesterday" or a short date.
$friendlyDay = function (?string $ts) use ($tz): string {
    if (!$ts) return '';
    try {
        $d = new DateTime($ts, $tz);
    } catch (Exception $ex) {
        return $ts;
    }
    $today = new DateTime('today', $tz);
    $that  = (clone $d)->setTime(0, 0);
    $diff  = (int)$today->diff($that)->format('%r%a');
    if ($diff === 0)  return 'Today';
    if ($diff === -1) return 'Yesterday';
    return $d->format('j M Y');
};

// Short summary from details, e.g. "2 printed: A, B" becomes "2 printed".
$shortDetail = function (?string $details): string {
    $details = trim((string)$details);
    if ($details === '') return '';
    return trim(preg_split('/[:,]/', $details)[0]);
};
?>
<style>
    /* Every class here starts with "d-" and is scoped under .dash so it cannot clash with style.css */
    .dash {
        --navy:#1f4579; --ink:#14171f; --muted:#667085; --line:#e3e6ee; --soft:#f3f4f7;
        --green:#1f8a5b; --green-bg:#d8f3e4; --blue:#2b5aa0; --gold:#a8741a; --red:#b3261e;
        color:var(--ink); max-width:1200px; line-height:1.4;
    }
    .dash *, .dash *::before, .dash *::after { box-sizing:border-box; }
    .dash a { text-decoration:none; }
    .dash svg { display:block; flex:none; }
    .dash h2, .dash h3 { margin:0; padding:0; font-family:inherit; text-transform:none; letter-spacing:0; line-height:1.25; }

    /* Welcome */
    .dash .d-welcome { background:var(--soft); border-radius:12px; padding:18px 22px; margin:0 0 18px; }
    .dash .d-welcome .d-hi { color:var(--muted); font-size:14px; }
    .dash .d-welcome h2 { margin:4px 0 6px; font-size:22px; font-weight:600; }
    .dash .d-welcome p { margin:0; color:var(--muted); font-size:14px; }

    /* Stat cards */
    .dash .d-stats { display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:16px; margin:0 0 26px; }
    .dash .d-stat { display:flex; flex-direction:column; gap:2px; background:#fff; border:1px solid var(--line); border-radius:12px;
        padding:18px 20px; color:inherit; transition:border-color .15s; }
    .dash .d-stat:hover { border-color:#c5cbd9; }
    .dash .d-stat .d-ico { color:var(--blue); margin-bottom:10px; }
    .dash .d-stat .d-num { font-size:34px; line-height:1.1; font-weight:600; color:var(--blue); font-variant-numeric:tabular-nums; }
    .dash .d-stat .d-lbl { color:var(--muted); font-size:14px; margin-top:4px; }
    .dash .d-stat.d-green .d-ico, .dash .d-stat.d-green .d-num { color:var(--green); }
    .dash .d-stat.d-gold .d-ico { color:var(--gold); }
    .dash .d-stat.d-gold .d-num { color:var(--ink); }
    .dash .d-stat.d-gold.d-has .d-num { color:var(--gold); }

    /* Section titles */
    .dash .d-sec { font-size:17px; font-weight:600; margin:0 0 12px; }

    /* Quick actions */
    .dash .d-actions { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:16px; margin:0 0 26px; }
    .dash .d-qa { display:flex; flex-direction:column; justify-content:space-between; gap:18px; min-height:96px; padding:18px 20px;
        border-radius:12px; background:#fff; color:var(--ink); border:1px solid var(--line); font-weight:600; font-size:16px; transition:border-color .15s, background .15s; }
    .dash .d-qa:hover { border-color:#c5cbd9; }
    .dash .d-qa .d-ico { color:var(--blue); }
    .dash .d-qa.d-primary { background:var(--navy); border-color:var(--navy); color:#fff; }
    .dash .d-qa.d-primary .d-ico { color:#fff; }
    .dash .d-qa.d-primary:hover { background:#193a69; }

    /* Focus rings */
    .dash .d-stat:focus-visible, .dash .d-qa:focus-visible, .dash .d-link:focus-visible { outline:2px solid var(--navy); outline-offset:2px; }

    /* List cards */
    .dash .d-cols { display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:16px; align-items:stretch; }
    .dash .d-card { background:#fff; border:1px solid var(--line); border-radius:12px; padding:20px 22px; }
    .dash .d-card-head { display:flex; justify-content:space-between; align-items:center; margin:0 0 4px; min-height:28px; }
    .dash .d-card-head h3 { font-size:17px; font-weight:600; }
    .dash .d-link { color:var(--blue); font-size:14px; }
    .dash .d-link:hover { text-decoration:underline; }
    .dash .d-link.d-iconlink { color:var(--muted); }

    .dash .d-row { display:flex; align-items:center; gap:14px; padding:14px 0; border-bottom:1px solid var(--line); }
    .dash .d-row:last-child { border-bottom:0; padding-bottom:0; }
    .dash .d-lead { color:var(--green); }
    .dash .d-lead.d-blue { color:var(--blue); }
    .dash .d-lead.d-red { color:var(--red); }
    .dash .d-lead.d-grey { color:var(--muted); }
    .dash .d-body { flex:1 1 auto; min-width:0; }
    .dash .d-title { font-weight:600; font-size:15px; overflow-wrap:anywhere; }
    .dash .d-sub { color:var(--muted); font-size:13px; margin-top:2px; }

    /* Status badges */
    .dash .d-badge { display:inline-block; padding:3px 12px; border-radius:12px; font-size:12px; font-weight:600; line-height:1.5; white-space:nowrap; }
    .dash .d-b-printed  { background:var(--green-bg); color:#13703f; }
    .dash .d-b-approved { background:#dde7f7; color:#1a3c6e; }
    .dash .d-b-draft    { background:#fff1c9; color:#8a6d00; }
    .dash .d-b-revoked  { background:#fbe0de; color:#a3231b; }

    .dash .d-empty { padding:20px 0 4px; color:var(--muted); font-size:14px; }
    .dash .d-empty a { color:var(--blue); font-weight:600; }

    /* Responsive */
    @media (max-width: 900px) { .dash .d-cols { grid-template-columns:1fr; } }
    @media (max-width: 800px) { .dash .d-stats { grid-template-columns:repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 480px) {
        .dash .d-actions { grid-template-columns:1fr; }
        .dash .d-stat .d-num { font-size:30px; }
    }
</style>

<div class="dash">

<div class="d-welcome">
    <div class="d-hi">Welcome back</div>
    <h2><?= e($greet) ?>, <?= e($me['name'] ?? '') ?></h2>
    <p><?= is_director() ? 'Review and approve certificate drafts.' : 'Manage students, courses and certificates.' ?></p>
</div>

<?php if (is_admin() && (int)$failedLogins > 0): ?>
<div class="alert error" style="margin-bottom:18px">
    <b>Security notice:</b> <?= (int)$failedLogins ?> failed login attempt<?= (int)$failedLogins === 1 ? '' : 's' ?> in the last 24 hours.
    <a href="<?= url('audit/index', ['action' => 'login_failed']) ?>">View details</a>
</div>
<?php endif; ?>

<div class="d-stats">
    <?php if (can('students.manage')): ?>
    <a class="d-stat" href="<?= url('students/index') ?>">
        <span class="d-ico"><?= $icon('students') ?></span>
        <span class="d-num"><?= (int)$students ?></span>
        <span class="d-lbl">Students</span>
    </a>
    <?php else: ?>
    <div class="d-stat">
        <span class="d-ico"><?= $icon('students') ?></span>
        <span class="d-num"><?= (int)$students ?></span>
        <span class="d-lbl">Students</span>
    </div>
    <?php endif; ?>
    <?php if (can('courses.manage')): ?>
    <a class="d-stat" href="<?= url('courses/index') ?>">
        <span class="d-ico"><?= $icon('courses') ?></span>
        <span class="d-num"><?= (int)$courses ?></span>
        <span class="d-lbl">Courses</span>
    </a>
    <?php else: ?>
    <div class="d-stat">
        <span class="d-ico"><?= $icon('courses') ?></span>
        <span class="d-num"><?= (int)$courses ?></span>
        <span class="d-lbl">Courses</span>
    </div>
    <?php endif; ?>
    <a class="d-stat d-green" href="<?= url('certificates/index', ['status' => 'printed']) ?>">
        <span class="d-ico"><?= $icon('printed') ?></span>
        <span class="d-num"><?= $printed ?></span>
        <span class="d-lbl">Printed certificates</span>
    </a>
    <a class="d-stat d-gold<?= $draft > 0 ? ' d-has' : '' ?>" href="<?= url('certificates/review') ?>">
        <span class="d-ico"><?= $icon('draft') ?></span>
        <span class="d-num"><?= $draft ?></span>
        <span class="d-lbl">Pending drafts</span>
    </a>
</div>

<h3 class="d-sec">Quick actions</h3>
<!-- If a link gives "page not found", change the route name to match your sidebar link. -->
<div class="d-actions">
    <?php if (can('certificates.create')): ?>
    <a class="d-qa d-primary" href="<?= url('certificates/bulk') ?>"><span class="d-ico"><?= $icon('generate') ?></span>Generate certificates</a>
    <?php endif; ?>
    <?php if (can('certificates.approve') && !can('certificates.create')): ?>
    <a class="d-qa d-primary" href="<?= url('certificates/review') ?>"><span class="d-ico"><?= $icon('draft') ?></span>Review &amp; approve drafts<?= $draft > 0 ? ' (' . $draft . ')' : '' ?></a>
    <a class="d-qa" href="<?= url('certificates/index') ?>"><span class="d-ico"><?= $icon('printed') ?></span>All certificates</a>
    <?php endif; ?>
    <?php if (can('students.manage')): ?>
    <a class="d-qa" href="<?= url('students/create') ?>"><span class="d-ico"><?= $icon('addstudent') ?></span>Add student</a>
    <?php endif; ?>
</div>

<div class="d-cols">
    <div class="d-card">
        <div class="d-card-head"><h3>Recent certificates</h3><a class="d-link" href="<?= url('certificates/index') ?>">View all &rarr;</a></div>
        <?php if (!$recent): ?>
            <div class="d-empty">No certificates yet.<?php if (can('certificates.create')): ?> <a href="<?= url('certificates/bulk') ?>">Generate your first batch</a><?php endif; ?></div>
        <?php else: ?>
            <?php foreach ($recent as $c): ?>
                <div class="d-row">
                    <span class="d-lead"><?= $icon('printed', 22) ?></span>
                    <div class="d-body">
                        <div class="d-title"><?= e($c['cert_no']) ?></div>
                        <div class="d-sub"><?= e($c['student_name']) ?></div>
                    </div>
                    <?= $badge((string)$c['status']) ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if (is_admin()): ?>
    <div class="d-card">
        <div class="d-card-head"><h3>Recent activity</h3><a class="d-link d-iconlink" href="<?= url('audit/index') ?>" aria-label="View full audit log" title="View full audit log"><?= $icon('history', 22) ?></a></div>
        <?php if (!$activity): ?>
            <div class="d-empty">No approvals, prints or other important activity recorded yet.</div>
        <?php else: ?>
            <?php foreach ($activity as $a): ?>
                <?php [$ico, $col] = $activityIcon((string)$a['action']); ?>
                <?php $sub = $shortDetail($a['details'] ?? ''); $day = $friendlyDay($a['created_at'] ?? null); ?>
                <div class="d-row">
                    <span class="d-lead d-<?= $col ?>"><?= $icon($ico, 22) ?></span>
                    <div class="d-body">
                        <div class="d-title"><?= e($actionLabels[$a['action']] ?? $a['action']) ?></div>
                        <div class="d-sub"><?= e(trim($sub . ($sub !== '' && $day !== '' ? ' · ' : '') . $day)) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</div>

</div>