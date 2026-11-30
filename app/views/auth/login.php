<?php
// app/views/auth/login.php
// Logic controller eke (AuthController::login) thiyenawa. $error variable eka controller eken enawa.
$error = $error ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login - <?= e(config('app_name')) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
<style>
    .pw-wrap { position: relative; display: block; margin-top: 6px; }
    .pw-wrap input { width: 100%; box-sizing: border-box; padding-right: 44px; margin: 0; }
    .pw-toggle {
        position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
        background: none; border: 0; padding: 4px; cursor: pointer; color: #666;
        display: flex; align-items: center;
    }
    .pw-toggle:hover { color: #1a3c6e; }
</style>
</head>
<body class="login-body">
<form method="post" action="<?= e(url('auth/login')) ?>" class="login-box">
    <h2><?= e(config('app_name')) ?></h2>
    <p class="muted"><?= e(config('institute')) ?></p>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <label>Email<input type="email" name="email" required autofocus></label>
    <label>Password
        <span class="pw-wrap">
            <input type="password" name="password" id="password" required>
            <button type="button" class="pw-toggle" id="pwToggle" aria-label="Show password"></button>
        </span>
    </label>
    <button class="btn block">Login</button>
</form>

<script>
(function () {
    var eye = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
    var eyeOff = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12A3 3 0 1 1 9.88 9.88"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
    var input = document.getElementById('password');
    var btn = document.getElementById('pwToggle');
    btn.innerHTML = eye;
    btn.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.innerHTML = show ? eyeOff : eye;
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        input.focus();
    });
})();
</script>
</body>
</html>