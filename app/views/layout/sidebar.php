<?php
$route = trim($_GET['r'] ?? '', '/');
if ($route === '') {
    $route = 'home/index';
}
[$c, $a] = array_pad(explode('/', $route, 2), 2, 'index');
$a = $a === '' ? 'index' : $a;

// Which menu item is active.
$active = $c;
if ($c === 'programs') {
    $active = 'cert-program';
}
if ($c === 'certificates') {
    if (in_array($a, ['bulk', 'bulkStore'], true)) {
        $active = 'cert-bulk';
    } elseif (in_array($a, ['create', 'store'], true)) {
        $active = 'cert-single';
    } elseif (in_array($a, ['review', 'edit', 'update', 'approve', 'delete'], true)) {
        $active = 'cert-review';
    } else {
        $active = 'cert-all';
    }
}

// Number of drafts waiting for review (shown as a small badge).
$drafts = 0;
try {
    $drafts = (int)(Certificate::statusCounts()['draft'] ?? 0);
} catch (Throwable $e) {
    $drafts = 0;
}

$icon = fn(string $paths): string => '<svg class="nav-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';

$ICO = [
    'dash'   => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
    'course' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
    'people' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'filep'  => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><line x1="9" y1="15" x2="15" y2="15"/>',
    'award'  => '<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>',
    'check'  => '<polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
    'list'   => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
    'chart'  => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
    'user'   => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'audit'  => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>',
    'db'     => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>',
    'gear'   => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
];

// [key, label, route, icon, permission (optional)]
$groups = [
    ['title' => null, 'items' => [
        ['home', 'Dashboard', 'home/index', 'dash'],
    ]],
    ['title' => 'Training', 'items' => [
        ['courses', 'Courses', 'courses/index', 'course', 'courses.manage'],
        ['students', 'Students', 'students/index', 'people', 'students.manage'],
    ]],
    ['title' => 'Certificates', 'items' => [
        ['cert-bulk', 'Generate (bulk)', 'certificates/bulk', 'filep', 'certificates.create'],
        ['cert-single', 'Single certificate', 'certificates/create', 'award', 'certificates.create'],
        ['cert-program', 'Program certificate', 'programs/create', 'award', 'certificates.create'],
        ['cert-review', 'Review drafts', 'certificates/review', 'check', 'drafts.view'],
        ['cert-all', 'All certificates', 'certificates/index', 'list', 'certificates.view'],
    ]],
    ['title' => 'Reports', 'items' => [
        ['reports', 'Reports', 'reports/index', 'chart', 'reports.view'],
    ]],
];
if (is_admin()) {
    $groups[] = ['title' => 'Admin', 'items' => [
        ['users', 'Users', 'users/index', 'user'],
        ['audit', 'Audit log', 'audit/index', 'audit'],
        ['settings', 'Settings', 'settings/index', 'gear'],
        ['backup', 'Backup', 'backup/index', 'db'],
    ]];
}

// Show each person only the menu items their role may use (admin sees everything).
foreach ($groups as $gi => $g) {
    $groups[$gi]['items'] = array_values(array_filter(
        $g['items'],
        fn($it) => !isset($it[4]) || can($it[4])
    ));
}
$groups = array_values(array_filter($groups, fn($g) => !empty($g['items'])));
?>
<style>
    .sidebar nav a { display: flex; align-items: center; gap: 10px; }
    .sidebar .nav-ico { width: 18px; height: 18px; flex: 0 0 auto; opacity: .85; }
    .sidebar nav a.active .nav-ico { opacity: 1; }
    .sidebar .nav-pill { margin-left: auto; background: #c9a227; color: #fff; border-radius: 10px;
        font-size: 11px; font-weight: 700; padding: 1px 8px; }
</style>
<aside class="sidebar">
    <div class="brand"><?= e(config('app_name')) ?><small><?= e(config('institute')) ?></small></div>
    <nav>
        <?php foreach ($groups as $g): ?>
            <?php if ($g['title'] !== null): ?><div class="nav-sub"><?= e($g['title']) ?></div><?php endif; ?>
            <?php foreach ($g['items'] as [$key, $label, $r, $ic]): ?>
                <a href="<?= url($r) ?>" class="<?= $active === $key ? 'active' : '' ?>">
                    <?= $icon($ICO[$ic]) ?>
                    <span><?= e($label) ?></span>
                    <?php if ($key === 'cert-review' && $drafts > 0): ?><span class="nav-pill"><?= $drafts ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>
</aside>