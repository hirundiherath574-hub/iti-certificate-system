<?php
class AuthController
{
    private const MAX_FAILS = 5;
    private const WINDOW_MIN = 15;

    /** Failed logins from this IP in the last WINDOW_MIN minutes (0 if the log table is unavailable). */
    private function recentFails(): int
    {
        try {
            $s = db()->prepare(
                "SELECT COUNT(*) FROM audit_logs
                 WHERE action = 'login_failed' AND ip = ?
                 AND created_at > (NOW() - INTERVAL " . self::WINDOW_MIN . " MINUTE)"
            );
            $s->execute([$_SERVER['REMOTE_ADDR'] ?? '']);
            return (int)$s->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    public function login(): void
    {
        if (auth_user()) {
            redirect('home/index');
        }
        $error = null;
        if (is_post()) {
            csrf_check();   // <- aluth: form token eka verify karanawa

            if ($this->recentFails() >= self::MAX_FAILS) {
                $error = 'Too many failed login attempts. Please wait ' . self::WINDOW_MIN . ' minutes and try again.';
            } else {
                $u = User::findByEmail(post('email'));
                if ($u && password_verify(post('password'), $u['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
                    audit_log('login', 'user', (int)$u['id'], $u['email']);
                    redirect('home/index');
                }
                // Only a real email address is recorded. If someone typed a password into the email box by mistake, it is NOT saved.
                $tried = trim(post('email'));
                audit_log(
                    'login_failed',
                    'user',
                    $u ? (int)$u['id'] : null,
                    filter_var($tried, FILTER_VALIDATE_EMAIL) ? 'email: ' . $tried : 'email: (not a valid email, not recorded)'
                );
                $error = 'Invalid email or password.';
            }
        }
        view('auth/login', ['title' => 'Login', 'error' => $error], null);
    }

    public function logout(): void
    {
        if (!is_post()) {
            not_found();
        }
        csrf_check();   // <- aluth

        $u = auth_user();
        if ($u) {
            audit_log('logout', 'user', (int)($u['id'] ?? 0), $u['email'] ?? null);
        }
        $_SESSION = [];
        session_destroy();
        header('Location: ' . url('auth/login'));
        exit;
    }
}