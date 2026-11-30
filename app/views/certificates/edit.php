<div class="card narrow">
    <p><b><?= e($cert['student_name']) ?></b> &middot; <?= e($cert['cert_no']) ?><br><span class="muted"><?= e($cert['course_title']) ?></span></p>
    <form method="post" action="<?= url('certificates/update') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$cert['id'] ?>">
        <label>Template
            <select name="template_id">
                <?php foreach ($templates as $t): ?>
                    <option value="<?= (int)$t['id'] ?>" <?= (int)$t['id'] === (int)$cert['template_id'] ? 'selected' : '' ?>><?= e($t['name']) ?></option>
                <?php endforeach; ?>
            </select></label>
        <label>Grade <input name="grade" value="<?= e($cert['grade']) ?>"></label>
        <label>Issue date <input type="date" name="issued_date" value="<?= e($cert['issued_date']) ?>" required></label>
        <button class="btn">Save</button>
        <a class="btn alt" href="<?= url('certificates/review') ?>">Cancel</a>
    </form>
</div>
