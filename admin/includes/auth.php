<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function adminIsLoggedIn(): bool
{
    return !empty($_SESSION['admin_logged_in']);
}

function adminUsuarioId(): ?int
{
    return isset($_SESSION['admin_user_id']) ? (int) $_SESSION['admin_user_id'] : null;
}

function adminEstadoId(): ?int
{
    return isset($_SESSION['admin_estado_id']) && $_SESSION['admin_estado_id'] !== null
        ? (int) $_SESSION['admin_estado_id']
        : null;
}

function adminRol(): string
{
    return $_SESSION['admin_rol'] ?? 'admin_general';
}

function adminEsGeneral(): bool
{
    return adminRol() === 'admin_general';
}

function adminRequireRol(array $rolesPermitidos): void
{
    if (!in_array(adminRol(), $rolesPermitidos, true)) {
        jsonResponse(['ok' => false, 'error' => 'Acceso denegado.'], 403);
    }
}

function adminRequireAuth(array $config): void
{
    if (adminIsLoggedIn()) {
        return;
    }

    $loginUrl = adminBaseUrl($config) . '/login.php';
    $isApi = strpos((string) ($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/api/') !== false;

    if ($isApi) {
        jsonResponse(['ok' => false, 'error' => 'No autorizado'], 401);
    }

    header('Location: ' . $loginUrl);
    exit;
}

function adminLogin(array $config, string $username, string $password, ?UsuarioService $usuarioService = null): bool
{
    if ($usuarioService) {
        try {
            $user = $usuarioService->authenticate($username, $password);
            if ($user) {
                session_regenerate_id(true);
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_user_id'] = $user['id'];
                $_SESSION['admin_user'] = $user['username'];
                $_SESSION['admin_nombre'] = $user['nombre'];
                $_SESSION['admin_rol'] = $user['rol'];
                $_SESSION['admin_estado_id'] = $user['estado_id'] ?? null;
                return true;
            }
        } catch (Throwable $e) {
            error_log('adminLogin DB: ' . $e->getMessage());
        }
    }

    $adminUser = $config['admin']['username'] ?? '';
    $adminPass = $config['admin']['password'] ?? '';

    if ($username === $adminUser && $password === $adminPass) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $username;
        $_SESSION['admin_nombre'] = 'Administrador';
        $_SESSION['admin_rol'] = 'admin_general';
        $_SESSION['admin_user_id'] = null;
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
    return $_SESSION['admin_nombre'] ?? $_SESSION['admin_user'] ?? 'admin';
}

function adminUsername(): string
{
    return $_SESSION['admin_user'] ?? 'admin';
}

function adminBaseUrl(array $config): string
{
    return rtrim((string) ($config['app']['base_url'] ?? ''), '/');
}

/** @param array<string, mixed> $data */
function jsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
