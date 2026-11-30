<div class="card narrow">
    <form method="post" action="<?= url('users/save') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)($user['id'] ?? 0) ?>">
        <label>Full name * <input name="name" required value="<?= e($user['name'] ?? '') ?>"></label>
        <label>Email * <input type="email" name="email" required value="<?= e($user['email'] ?? '') ?>"></label>
        <label>Role *
            <select name="role" required>
                <option value="staff" <?= ($user['role'] ?? 'staff') === 'staff' ? 'selected' : '' ?>>Staff (create drafts, print, mark collected)</option>
                <option value="admin" <?= ($user['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin (also approve, revoke, delete, manage users)</option>
            </select>
        </label>
        <?php if (!$user): ?>
            <label>Password * <small>(at least 8 characters)</small>
                <input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
            <label>Confirm password * <input type="password" name="password2" required minlength="8" autocomplete="new-password"></label>
        <?php else: ?>
            <p class="muted">To change this user's password use <b>Reset password</b> on the Users page.</p>
        <?php endif; ?>
        <button class="btn">Save</button>
        <a class="btn alt" href="<?= url('users/index') ?>">Cancel</a>
    </form>
</div>