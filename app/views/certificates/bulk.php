<div class="card">
    <h3>Step 1 - choose batch and course</h3>
    <form method="get" class="filters">
        <input type="hidden" name="r" value="certificates/bulk">
        <select name="batch" required>
            <option value="">- batch -</option>
            <?php foreach ($batches as $b): ?><option value="<?= e($b) ?>" <?= $b === $batch ? 'selected' : '' ?>><?= e($b) ?></option><?php endforeach; ?>
        </select>
        <select name="course_id" required>
            <option value="">- course -</option>
            <?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $courseId ? 'selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?>
        </select>
        <button class="btn">Load students</button>
    </form>
</div>

<?php if ($batch !== '' && $courseId): ?>
<div class="card">
    <h3>Step 2 - select students (batch <?= e($batch) ?>)</h3>
    <form method="post" action="<?= url('certificates/bulkStore') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="course_id" value="<?= (int)$courseId ?>">
        <div class="filters">
            <select name="template_id" required>
                <?php foreach ($templates as $t): ?><option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option><?php endforeach; ?>
            </select>
            <input type="date" name="issued_date" value="<?= date('Y-m-d') ?>" required>
        </div>
        <table>
            <tr><th><input type="checkbox" data-check-all></th><th>Reg No</th><th>Name</th><th>Grade (optional)</th><th></th></tr>
            <?php foreach ($students as $s): $done = !empty($issued[$s['id']]); ?>
                <tr>
                    <td><input type="checkbox" name="student_ids[]" value="<?= (int)$s['id'] ?>" <?= $done ? 'disabled' : 'checked' ?>></td>
                    <td><?= e($s['reg_no']) ?></td><td><?= e($s['name']) ?></td>
                    <td><input name="grade[<?= (int)$s['id'] ?>]" <?= $done ? 'disabled' : '' ?> placeholder="Pass / Merit / Distinction"></td>
                    <td><?= $done ? '<span class="muted">Already issued</span>' : '' ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$students): ?><tr><td colspan="5" class="muted">No students in this batch.</td></tr><?php endif; ?>
        </table>
        <button class="btn">Create draft certificates</button>
    </form>
</div>
<?php endif; ?>
