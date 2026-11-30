<div class="card narrow">
    <form method="post" action="<?= url('account/update') ?>">
        <?= csrf_field() ?>
        <label>Current password * <small>(the password you use to log in now)</small>
            <input type="password" name="current" required autocomplete="current-password"></label>
        <label>New password * <small>(8 to 72 characters)</small>
            <input type="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password"></label>
        <label>Confirm new password * <small>(type the same new password again)</small>
            <input type="password" name="password2" required minlength="8" maxlength="72" autocomplete="new-password"></label>
        <button class="btn">Change password</button>
        <a class="btn alt" href="<?= url('home/index') ?>">Cancel</a>
    </form>
</div>