<div class="card">
    <div class="card-head">
        <form method="get" class="filters">
            <input type="hidden" name="r" value="students/index">
            <input name="q" placeholder="Search name / university" value="<?= e($q) ?>">
            <button class="btn">Search</button>
        </form>
        <div>
            <a class="btn" href="<?= url('students/create') ?>">+ Add student</a>
            <a class="btn alt" href="<?= url('students/import') ?>">Import CSV</a>
        </div>
    </div>
    <table>
        <tr><th>Name</th><th>University</th><th></th></tr>
        <?php foreach ($students as $s): ?>
            <tr>
                <td><?= e(trim(($s['title'] ?? '') . ' ' . $s['name'])) ?></td>
                <td><?= e($s['university'] ?? '') ?></td>
                <td class="actions">
                    <a class="btn small" href="<?= url('students/edit', ['id' => $s['id']]) ?>">Edit</a>
                    <?php if (is_admin()): ?>
                    <form method="post" action="<?= url('students/delete') ?>" data-confirm="Delete this student?">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                        <button class="btn small danger">Delete</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$students): ?><tr><td colspan="3" class="muted">No students found.</td></tr><?php endif; ?>
    </table>
</div>