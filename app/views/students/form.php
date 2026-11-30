<?php
$selTitle = $student['title'] ?? '';
$plainName = $student['name'] ?? '';
if ($selTitle === '' && $plainName !== '') {
    [$selTitle, $plainName] = Student::splitTitle($plainName);
}
?>
<div class="card narrow">
    <form method="post" action="<?= url('students/save') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)($student['id'] ?? 0) ?>">
        <label>Title <small>(printed before the name on the certificate)</small>
            <select name="title">
                <option value="">- none -</option>
                <?php foreach (Student::TITLES as $t): ?>
                    <option value="<?= e($t) ?>" <?= $selTitle === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Full name * <small>(without the title, exactly as it must appear on the certificate)</small>
            <input name="name" required value="<?= e($plainName) ?>"></label>
        <label>University <small>(will be printed on the certificate)</small>
            <input name="university" placeholder="University of Peradeniya" value="<?= e($student['university'] ?? '') ?>"></label>
        <button class="btn">Save</button>
        <a class="btn alt" href="<?= url('students/index') ?>">Cancel</a>
    </form>
</div>