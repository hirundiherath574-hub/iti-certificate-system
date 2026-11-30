<header class="topbar">
    <h1><?= e($title ?? '') ?></h1>
    <form method="post" action="<?= url('auth/logout') ?>" class="userbox">
        <?= csrf_field() ?>
        <span><?= e(auth_user()['name'] ?? '') ?> <em>(<?= e(auth_user()['role'] ?? '') ?>)</em></span>
        <a class="btn small alt" href="<?= url('account/password') ?>">My password</a>
        <button class="btn small alt">Logout</button>
    </form>
</header>