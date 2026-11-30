<div class="card narrow">
    <form method="post" action="<?= url('certificates/store') ?>">
        <?= csrf_field() ?>
        <label>Student *
            <select name="student_id" required>
                <option value="">- select -</option>
                <?php foreach ($students as $s): ?>
                    <option value="<?= (int)$s['id'] ?>">
                        <?= e(trim(($s['title'] ?? '') . ' ' . $s['name'])) ?> (<?= e($s['reg_no']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Course *
            <select name="course_id" required>
                <option value="">- select -</option>
                <?php foreach ($courses as $c): ?>
                    <option value="<?= (int)$c['id'] ?>"><?= e($c['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Template *
            <select name="template_id" required>
                <?php foreach ($templates as $t): ?>
                    <option value="<?= (int)$t['id'] ?>"><?= e($t['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Issue date *
            <input type="date" name="issued_date" required value="<?= e(date('Y-m-d')) ?>">
        </label>
        <button class="btn">Create draft</button>
        <a class="btn alt" href="<?= url('certificates/index') ?>">Cancel</a>
    </form>
</div>