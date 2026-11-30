<?php
const SESSION_IDLE_MINUTES = 60;

// Roles used across the system.
const ROLE_ADMIN    = 'admin';
const ROLE_STAFF    = 'staff';     // create + review only
const ROLE_DIRECTOR = 'director';  // approve only

/**
 * Permission map. Admin has everything ('*').
 *  - staff:    manage students/courses, generate + review drafts, print (no approve)
 *  - director: see drafts and approve them (no create / edit)
 */
const ROLE_PERMISSIONS = [
    ROLE_ADMIN    => ['*'],
    ROLE_STAFF    => [
        'students.manage', 'courses.manage',
        'certificates.create', 'certificates.review', 'certificates.print',
        'certificates.view', 'drafts.view', 'reports.view',
    ],
    ROLE_DIRECTOR => [
        'certificates.approve',
        'certificates.view', 'drafts.view', 'reports.view',
    ],
];

const ROLE_LABELS = [
    ROLE_ADMIN    => 'Administrator',
    ROLE_STAFF    => 'Staff',
    ROLE_DIRECTOR => 'Director / Approver',
];

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();

    // Log out people who have been idle for too long.
    if (isset($_SESSION['user'], $_SESSION['last_active'])
        && time() - (int)$_SESSION['last_active'] > SESSION_IDLE_MINUTES * 60) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    if (isset($_SESSION['user'])) {
        $_SESSION['last_active'] = time();
    }
}

function auth_user(): ?array
{
    static $checked = false;
    if (!isset($_SESSION['user'])) {
        return null;
    }
    if (!$checked) {
        $checked = true;
        try {
            // Re-read the user from the database so deleted users are logged out
            // and role changes apply immediately.
            $s = db()->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
            $s->execute([(int)($_SESSION['user']['id'] ?? 0)]);
            $row = $s->fetch();
            if (!$row) {
                unset($_SESSION['user']);
                return null;
            }
            $_SESSION['user'] = [
                'id' => (int)$row['id'], 'name' => $row['name'],
                'email' => $row['email'], 'role' => $row['role'],
            ];
        } catch (Throwable $e) {
            // If the database check fails, keep the existing session data.
        }
    }
    return $_SESSION['user'] ?? null;
}

function user_role(): string
{
    return (string)(auth_user()['role'] ?? '');
}

function is_admin(): bool
{
    return user_role() === ROLE_ADMIN;
}

function is_staff(): bool
{
    return user_role() === ROLE_STAFF;
}

function is_director(): bool
{
    return user_role() === ROLE_DIRECTOR;
}

function role_label(?string $role = null): string
{
    $role = $role ?? user_role();
    return ROLE_LABELS[$role] ?? ucfirst($role);
}

/** Can the current user do this? e.g. can('certificates.approve') */
function can(string $permission): bool
{
    $perms = ROLE_PERMISSIONS[user_role()] ?? [];
    return in_array('*', $perms, true) || in_array($permission, $perms, true);
}

function require_login(): void
{
    if (!auth_user()) {
        redirect('auth/login');
    }
}

function deny_access(): void
{
    http_response_code(403);
    exit('403 - You do not have permission to do this.');
}

function require_role(string ...$roles): void
{
    require_login();
    if (!in_array(user_role(), $roles, true)) {
        deny_access();
    }
}

/** Preferred way to guard actions: require_permission('certificates.approve'); */
function require_permission(string $permission): void
{
    require_login();
    if (!can($permission)) {
        deny_access();
    }
}