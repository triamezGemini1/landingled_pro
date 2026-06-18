<?php

declare(strict_types=1);

$config = require dirname(__DIR__, 2) . '/config/config.php';

$autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Falta vendor/autoload.php. Ejecute: composer install --no-dev';
    exit;
}

require_once $autoload;
require_once dirname(__DIR__, 2) . '/lib/Database.php';
require_once dirname(__DIR__, 2) . '/lib/SolicitudService.php';
require_once dirname(__DIR__, 2) . '/lib/UsuarioService.php';
require_once dirname(__DIR__, 2) . '/lib/EstadoService.php';
require_once dirname(__DIR__, 2) . '/lib/NotificationService.php';
require_once dirname(__DIR__, 2) . '/lib/RecordatorioService.php';

try {
    $pdo = Database::connection($config['db']);
    $usuarioService = new UsuarioService($pdo);
    $emailAdmin = (string) (
        $config['admin']['email']
        ?? $config['mail']['from_email']
        ?? $config['mail']['notify_to']
        ?? ''
    );
    $usuarioService->asegurarAdminDesdeConfig($config['admin'] ?? [], $emailAdmin);
    $estadoService = new EstadoService($pdo);
    $service = new SolicitudService($pdo, $config['app'] ?? [], $usuarioService);
    $notificationService = new NotificationService($pdo, $config, $usuarioService);
} catch (PDOException $e) {
    error_log('admin bootstrap DB error: ' . $e->getMessage());
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Error al conectar con la base de datos.' . PHP_EOL
        . 'Detalle: ' . $e->getMessage() . PHP_EOL
        . 'Revise DB_HOST, DB_NAME, DB_USER y DB_PASS en .env o config.local.php.';
    exit;
} catch (Throwable $e) {
    error_log('admin bootstrap error: ' . $e->getMessage());
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Error al iniciar el panel de administración.' . PHP_EOL
        . 'Detalle: ' . $e->getMessage();
    exit;
}
