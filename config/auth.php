<?php
declare(strict_types=1);

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('RP_QUEUE_SESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function get_csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function is_admin_logged_in(): bool
{
    start_secure_session();
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

function current_admin(): ?array
{
    if (!is_admin_logged_in()) {
        return null;
    }
    return [
        'id' => (int) $_SESSION['admin_id'],
        'username' => (string) $_SESSION['admin_username'],
        'full_name' => (string) ($_SESSION['admin_full_name'] ?? 'Admin'),
    ];
}

function login_admin(array $admin): void
{
    start_secure_session();
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['admin_username'] = (string) $admin['username'];
    $_SESSION['admin_full_name'] = (string) ($admin['full_name'] ?? $admin['username']);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function logout_admin(): void
{
    start_secure_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }
    session_destroy();
}

function require_admin(string $nextPage = 'admin.php'): array
{
    if (!is_admin_logged_in()) {
        $allowed = ['admin.php', 'whatsapp.php'];
        $safeNext = in_array($nextPage, $allowed, true) ? $nextPage : 'admin.php';
        $params = ['next' => $safeNext];
        if (!empty($_GET['token'])) {
            $params['token'] = (string) $_GET['token'];
        }
        header('Location: login.php?' . http_build_query($params));
        exit;
    }
    return current_admin();
}

function require_admin_api(): array
{
    if (!is_admin_logged_in()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'error' => 'Admin session required. Please sign in to continue.',
        ]);
        exit;
    }
    return current_admin();
}
