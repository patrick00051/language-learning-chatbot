<?php
declare(strict_types=1);

function startAuthSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure,
        'httponly' => true, 'samesite' => 'Lax']);
    session_name('LINGUAFLOW_SESSION');
    if (!session_start()) throw new RuntimeException('Unable to start session.');
}

function loginSession(int $userId): void
{
    startAuthSession();
    session_regenerate_id(true);
    $_SESSION = ['user_id' => $userId];
}

function requireAuth(): int
{
    startAuthSession();
    $id = $_SESSION['user_id'] ?? null;
    if (!is_int($id) || $id < 1) errorResponse(401, 'Please log in first.');
    return $id;
}

function logoutSession(): void
{
    startAuthSession();
    $_SESSION = [];
    $params = session_get_cookie_params();
    setcookie(session_name(), '', ['expires' => time() - 3600,
        'path' => $params['path'], 'domain' => $params['domain'],
        'secure' => $params['secure'], 'httponly' => $params['httponly'],
        'samesite' => 'Lax']);
    session_destroy();
}
