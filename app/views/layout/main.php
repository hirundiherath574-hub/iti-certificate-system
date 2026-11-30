<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Dashboard') ?> - <?= e(config('app_name')) ?></title>
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
<style>
    .pw-wrap { position: relative; display: block; }
    .pw-wrap input { width: 100%; box-sizing: border-box; padding-right: 44px; }
    .pw-toggle {
        position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
        background: none; border: 0; padding: 4px; cursor: pointer; color: #666;
        display: flex; align-items: center;
    }
    .pw-toggle:hover { color: #1a3c6e; }
</style>
</head>
<body>
<?php require __DIR__ . '/sidebar.php'; ?>
<main class="main">
<?php require __DIR__ . '/header.php'; ?>
<?php foreach (flash_get() as [$type, $msg]): ?>
    <div class="alert <?= e($type) ?>"><?= e($msg) ?></div>
<?php endforeach; ?>
<?= $content ?>
<?php require __DIR__ . '/footer.php'; ?>
</main>
<script src="<?= e(asset('js/app.js')) ?>"></script>

<script>
// Logout fix: link eka POST form ekak widihata yawanawa, form eke token nathnam add karanawa
(function () {
    var token = <?= json_encode(csrf_token()) ?>;
    var logoutUrl = <?= json_encode(url('auth/logout')) ?>;

    function addToken(form) {
        if (!form.querySelector('input[name="csrf_token"]')) {
            var i = document.createElement('input');
            i.type = 'hidden'; i.name = 'csrf_token'; i.value = token;
            form.appendChild(i);
        }
    }

    // Existing logout forms
    document.querySelectorAll('form[action*="auth/logout"]').forEach(addToken);

    // Logout links (<a href="...auth/logout">)
    document.querySelectorAll('a[href*="auth/logout"]').forEach(function (a) {
        a.addEventListener('click', function (e) {
            e.preventDefault();
            var f = document.createElement('form');
            f.method = 'post';
            f.action = logoutUrl;
            addToken(f);
            document.body.appendChild(f);
            f.submit();
        });
    });
})();
</script>

<script>
(function () {
    var eye = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
    var eyeOff = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12A3 3 0 1 1 9.88 9.88"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

    document.querySelectorAll('input[type="password"]').forEach(function (input) {
        var wrap = document.createElement('span');
        wrap.className = 'pw-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pw-toggle';
        btn.setAttribute('aria-label', 'Show password');
        btn.innerHTML = eye;
        wrap.appendChild(btn);

        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? eyeOff : eye;
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            input.focus();
        });
    });
})();
</script>
</body>