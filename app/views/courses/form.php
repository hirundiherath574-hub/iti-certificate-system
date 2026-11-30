<div class="card narrow">
    <form method="post" action="<?= url('courses/save') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)($course['id'] ?? 0) ?>">
        <label>Course / Training title * <input name="title" required value="<?= e($course['title'] ?? '') ?>"></label>
        <label>Start date <input type="date" name="start_date" value="<?= e($course['start_date'] ?? '') ?>"></label>
        <label>End date <input type="date" name="end_date" value="<?= e($course['end_date'] ?? '') ?>"></label>
        <button class="btn">Save</button>
        <a class="btn alt" href="<?= url('courses/index') ?>">Cancel</a>
    </form>
</div>