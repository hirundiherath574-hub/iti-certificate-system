<div class="card">
    <div class="card-head"><h3>All courses</h3><a class="btn" href="<?= url('courses/create') ?>">+ Add course</a></div>
    <table>
        <tr><th>Title</th><th>Start date</th><th>End date</th><th></th></tr>
        <?php foreach ($courses as $c): ?>
            <tr><td><?= e($c['title']) ?></td>
                <td><?= e($c['start_date'] ?? '') ?></td><td><?= e($c['end_date'] ?? '') ?></td>
                <td class="actions">
                    <a class="btn small" href="<?= url('courses/edit', ['id' => $c['id']]) ?>">Edit</a>
                    <?php if (is_admin()): ?>
                    <form method="post" action="<?= url('courses/delete') ?>" data-confirm="Delete this course?">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                        <button class="btn small danger">Delete</button>
                    </form>
                    <?php endif; ?>
                </td></tr>
        <?php endforeach; ?>
        <?php if (!$courses): ?><tr><td colspan="4" class="muted">No courses found.</td></tr><?php endif; ?>
    </table>
</div>