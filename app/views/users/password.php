<div class="card narrow">
    <p>Set a new password for <b><?= e($target['name']) ?></b> (<?= e($target['email']) ?>).</p>
    <form method="post" action="<?= url('users/setPassword') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$target['id'] ?>">
        <label>New password * <small>(at least 8 characters)</small>
            <input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        <label>Confirm new password * <input type="password" name="password2" required minlength="8" autocomplete="new-password"></label>
        <button class="btn">Reset password</button>
        <a class="btn alt" href="<?= url('users/index') ?>">Cancel</a>
    </form>
</div>