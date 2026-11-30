<?php
$showCourse = in_array($type, ['issued', 'summary', 'prints'], true);
$showUni = in_array($type, ['issued', 'summary'], true);
$showStatus = $type === 'issued';

$exportParams = array_filter(array_merge(['type' => $type], $f), fn($v) => $v !== '' && $v !== 0);

$cell = function (string $key, $val): string {
    if ($key === 'status') {
        return status_badge((string)$val);
    }
    if ($key === 'issued_date') {
        return e(fmt_date($val));
    }
    return e((string)($val ?? ''));
};
?>
<style>
    .rep-tabs { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:14px; }
    .rep-filter { display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end; }
    .rep-filter label { display:flex; flex-direction:column; font-size:13px; gap:4px; }
    .rep-actions { display:flex; gap:8px; margin-top:12px; flex-wrap:wrap; }
    .rep-count { margin:10px 0; }
    @media print {
        .sidebar, .topbar, .rep-tabs, .rep-filter, .rep-actions, .footer { display:none !important; }
        .main { margin:0 !important; }
    }
</style>

<div class="card">
    <div class="rep-tabs">
        <?php foreach ($types as $key => $label): ?>
            <a class="btn small <?= $type === $key ? '' : 'alt' ?>" href="<?= url('reports/index', ['type' => $key]) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
    </div>

    <form method="get" class="rep-filter">
        <input type="hidden" name="r" value="reports/index">
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <?php if ($showCourse): ?>
            <label>Course / Training
                <select name="course_id">
                    <option value="">All courses</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (int)$f['course_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>
        <?php if ($showUni): ?>
            <label>University
                <select name="university">
                    <option value="">All universities</option>
                    <?php foreach ($universities as $u): ?>
                        <option value="<?= e($u) ?>" <?= $f['university'] === $u ? 'selected' : '' ?>><?= e($u) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>
        <?php if ($showStatus): ?>
            <label>Status
                <select name="status">
                    <option value="">Approved, printed and revoked</option>
                    <?php foreach (['approved' => 'Approved', 'printed' => 'Printed', 'revoked' => 'Revoked'] as $k => $l): ?>
                        <option value="<?= $k ?>" <?= $f['status'] === $k ? 'selected' : '' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        <?php endif; ?>
        <label>From <input type="date" name="from" value="<?= e($f['from']) ?>"></label>
        <label>To <input type="date" name="to" value="<?= e($f['to']) ?>"></label>
        <button class="btn">Show report</button>
        <a class="btn alt" href="<?= url('reports/index', ['type' => $type]) ?>">Clear filters</a>
    </form>

    <div class="rep-actions">
        <a class="btn small" href="<?= url('reports/export', $exportParams) ?>">Export CSV (Excel)</a>
        <button type="button" class="btn small alt" onclick="window.print()">Print this page</button>
    </div>
</div>

<?php foreach ($sections as $sec): ?>
<div class="card">
    <h3><?= e($sec['title']) ?></h3>
    <?php if (!$sec['rows']): ?>
        <p class="muted">No records found for these filters.</p>
    <?php else: ?>
        <p class="muted rep-count"><?= count($sec['rows']) ?> row<?= count($sec['rows']) === 1 ? '' : 's' ?></p>
        <table>
            <tr>
                <?php foreach ($sec['columns'] as $label => $key): ?><th><?= e($label) ?></th><?php endforeach; ?>
            </tr>
            <?php foreach ($sec['rows'] as $r): ?>
                <tr>
                    <?php foreach ($sec['columns'] as $key): ?><td><?= $cell($key, $r[$key] ?? '') ?></td><?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>
<?php endforeach; ?>