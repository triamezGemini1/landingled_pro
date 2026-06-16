<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function adminIsLoggedIn(): bool
{
    return !empty($_SESSION['admin_logged_in']);
}

function adminRequireAuth(array $config): void
{
    if (adminIsLoggedIn()) {
        return;
    }

    $loginUrl = adminBaseUrl($config) . '/login.php';
    $isApi = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/api/');

    if ($isApi) {
        jsonResponse(['ok' => false, 'error' => 'No autorizado'], 401);
    }

    header('Location: ' . $loginUrl);
    exit;
}

function adminLogin(array $config, string $username, string $password): bool
{
    $adminUser = $config['admin']['username'] ?? '';
    $adminPass = $config['admin']['password'] ?? '';

    if ($username === $adminUser && $password === $adminPass) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $username;
        return true;
    }

    return false;
}

function adminLogout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function adminUsuario(): string
{
    return $_SESSION['admin_user'] ?? 'admin';
}
