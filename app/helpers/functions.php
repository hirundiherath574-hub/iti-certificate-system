<?php
function config(string $key, $default = null)
{
    return $GLOBALS['config'][$key] ?? $default;
}

function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

function base_path(): string
{
    return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
}

function url(string $route = '', array $params = []): string
{
    return base_path() . '/index.php?' . http_build_query(['r' => $route] + $params);
}

function asset(string $path): string
{
    return base_path() . '/assets/' . ltrim($path, '/');
}

function redirect(string $route, array $params = []): void
{
    header('Location: ' . url($route, $params));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function not_found(): void
{
    http_response_code(404);
    exit('404 - Not Found');
}

function flash_set(string $type, string $msg): void
{
    $_SESSION['flash'][] = [$type, $msg];
}

function flash_get(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(419);
        exit('Invalid or expired form token. Go back, refresh the page and try again.');
    }
}

function view(string $__name, array $__data = [], ?string $__layout = 'layout/main'): void
{
    extract($__data, EXTR_SKIP);
    ob_start();
    require APP_PATH . '/views/' . $__name . '.php';
    $content = ob_get_clean();
    if ($__layout) {
        require APP_PATH . '/views/' . $__layout . '.php';
    } else {
        echo $content;
    }
}

function verify_url(string $hash): string
{
    $base = config('base_url');
    if (!$base) {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $base = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path();
    }
    return rtrim($base, '/') . '/verify.php?h=' . $hash;
}

function img_data_uri(string $file): ?string
{
    $path = ROOT_PATH . '/public/assets/img/' . basename($file);
    if (!is_file($path)) {
        return null;
    }
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $mime = $ext === 'jpg' || $ext === 'jpeg' ? 'image/jpeg' : 'image/png';
    return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
}

function fmt_date(?string $d): string
{
    return $d ? date('d F Y', strtotime($d)) : '';
}

function status_badge(string $status): string
{
    return '<span class="badge ' . e($status) . '">' . e(ucfirst($status)) . '</span>';
}
