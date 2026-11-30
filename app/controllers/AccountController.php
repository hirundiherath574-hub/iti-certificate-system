<?php
class AccountController
{
    public function password(): void
    {
        view('account/password', ['title' => 'Change Password']);
    }

    public function update(): void
    {
        if (!is_post()) {
            not_found();
        }
        $u = auth_user();
        $uid = is_array($u) ? (int)($u['id'] ?? 0) : 0;

        $cur = post('current');
        $new = post('password');
        $new2 = post('password2');

        $s = db()->prepare('SELECT password FROM users WHERE id = ?');
        $s->execute([$uid]);
        $hash = $s->fetchColumn();

        if (!$hash || !password_verify($cur, $hash)) {
            flash_set('error', 'The CURRENT password you typed is incorrect. Enter the password you use to log in now.');
            redirect('account/password');
        }

        $len = mb_strlen($new);
        if ($len < 8) {
            flash_set('error', "New password is too short ($len characters). Use at least 8 characters.");
            redirect('account/password');
        }
        if (strlen($new) > 72) {
            flash_set('error', 'New password is too long. Use at most 72 characters.');
            redirect('account/password');
        }
        if ($new !== $new2) {
            flash_set('error', 'The two NEW password boxes do not match. Please type the same password in both.');
            redirect('account/password');
        }
        if ($new === $cur) {
            flash_set('error', 'The new password must be different from the current password.');
            redirect('account/password');
        }

        $s = db()->prepare('UPDATE users SET password = ? WHERE id = ?');
        $s->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
        audit_log('password_change', 'user', $uid);
        flash_set('success', 'Password changed. Use the new password the next time you log in.');
        redirect('home/index');
    }
}