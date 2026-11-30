<?php
class UserController
{
    public function __construct()
    {
        require_role('admin');
    }

    private function me(): int
    {
        $u = auth_user();
        return is_array($u) ? (int)($u['id'] ?? 0) : 0;
    }

    private function adminCount(): int
    {
        return (int)db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
    }

    private function find(int $id): ?array
    {
        $s = db()->prepare('SELECT id, name, email, role, created_at FROM users WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    private function back(int $id): void
    {
        $id ? redirect('users/edit', ['id' => $id]) : redirect('users/create');
    }

    public function index(): void
    {
        $rows = db()->query('SELECT id, name, email, role, created_at FROM users ORDER BY role, name')->fetchAll();

        // Last successful login (time + IP) of every user, taken from the audit log.
        $lastLogin = [];
        try {
            $logins = db()->query(
                "SELECT a.user_id, a.created_at, a.ip
                 FROM audit_logs a
                 JOIN (SELECT user_id, MAX(id) AS mid FROM audit_logs
                       WHERE action = 'login' AND user_id IS NOT NULL GROUP BY user_id) m ON m.mid = a.id"
            )->fetchAll();
            foreach ($logins as $l) {
                $lastLogin[(int)$l['user_id']] = $l;
            }
        } catch (Throwable $e) {
            $lastLogin = [];
        }

        view('users/index', ['title' => 'Users', 'users' => $rows, 'me' => $this->me(), 'lastLogin' => $lastLogin]);
    }

    public function create(): void
    {
        view('users/form', ['title' => 'Add User', 'user' => null]);
    }

    public function edit(): void
    {
        $u = $this->find((int)($_GET['id'] ?? 0));
        if (!$u) {
            not_found();
        }
        view('users/form', ['title' => 'Edit User', 'user' => $u]);
    }

    public function save(): void
    {
        if (!is_post()) {
            not_found();
        }
        $id = (int)post('id');
        $name = post('name');
        $email = strtolower(post('email'));
        $role = post('role');
        $pw = post('password');
        $pw2 = post('password2');

        if ($name === '' || $email === '') {
            flash_set('error', 'Name and email are required.');
            $this->back($id);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash_set('error', 'Please enter a valid email address.');
            $this->back($id);
        }
        if (!array_key_exists($role, ROLE_PERMISSIONS)) {
            flash_set('error', 'Please choose a role.');
            $this->back($id);
        }

        try {
            if ($id) {
                $old = $this->find($id);
                if (!$old) {
                    not_found();
                }
                if ($old['role'] === 'admin' && $role !== 'admin' && $this->adminCount() <= 1) {
                    flash_set('error', 'At least one admin is required.');
                    $this->back($id);
                }
                $s = db()->prepare('UPDATE users SET name = ?, email = ?, role = ? WHERE id = ?');
                $s->execute([$name, $email, $role, $id]);
                audit_log('update', 'user', $id, "$email ($role)");
                flash_set('success', 'User updated.');
            } else {
                if (strlen($pw) < 8) {
                    flash_set('error', 'Password must be at least 8 characters.');
                    $this->back(0);
                }
                if ($pw !== $pw2) {
                    flash_set('error', 'Passwords do not match.');
                    $this->back(0);
                }
                $s = db()->prepare('INSERT INTO users (name, email, password, role) VALUES (?,?,?,?)');
                $s->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT), $role]);
                audit_log('create', 'user', (int)db()->lastInsertId(), "$email ($role)");
                flash_set('success', 'User created.');
            }
        } catch (PDOException $e) {
            flash_set('error', $e->getCode() === '23000' ? 'That email is already in use.' : 'Database error.');
            $this->back($id);
        }
        redirect('users/index');
    }

    public function password(): void
    {
        $u = $this->find((int)($_GET['id'] ?? 0));
        if (!$u) {
            not_found();
        }
        view('users/password', ['title' => 'Reset Password', 'target' => $u]);
    }

    public function setPassword(): void
    {
        if (!is_post()) {
            not_found();
        }
        $id = (int)post('id');
        $u = $this->find($id);
        if (!$u) {
            not_found();
        }
        $pw = post('password');
        if (strlen($pw) < 8) {
            flash_set('error', 'Password must be at least 8 characters.');
            redirect('users/password', ['id' => $id]);
        }
        if ($pw !== post('password2')) {
            flash_set('error', 'Passwords do not match.');
            redirect('users/password', ['id' => $id]);
        }
        $s = db()->prepare('UPDATE users SET password = ? WHERE id = ?');
        $s->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
        audit_log('password_reset', 'user', $id, $u['email']);
        flash_set('success', 'Password reset for ' . $u['email'] . '.');
        redirect('users/index');
    }

    public function delete(): void
    {
        if (!is_post()) {
            not_found();
        }
        $id = (int)post('id');
        $u = $this->find($id);
        if (!$u) {
            not_found();
        }
        if ($id === $this->me()) {
            flash_set('error', 'You cannot delete your own account.');
            redirect('users/index');
        }
        if ($u['role'] === 'admin' && $this->adminCount() <= 1) {
            flash_set('error', 'At least one admin is required.');
            redirect('users/index');
        }
        $s = db()->prepare('DELETE FROM users WHERE id = ?');
        $s->execute([$id]);
        audit_log('delete', 'user', $id, $u['email']);
        flash_set('success', 'User deleted.');
        redirect('users/index');
    }
}