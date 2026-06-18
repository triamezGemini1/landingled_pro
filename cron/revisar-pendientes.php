<?php

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php';
require_once dirname(__DIR__, 2) . '/lib/Database.php';
require_once dirname(__DIR__, 2) . '/lib/UsuarioService.php';
require_once dirname(__DIR__, 2) . '/lib/NotificationService.php';
require_once dirname(__DIR__, 2) . '/lib/RecordatorioService.php';

$config = require dirname(__DIR__, 2) . '/config/config.php';

$secret = trim((string) ($config['cron']['secret'] ?? ''));
$provided = trim((string) ($_GET['secret'] ?? $_SERVER['HTTP_X_CRON_SECRET'] ?? ''));

if ($secret === '' || !hash_equals($secret, $provided)) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'No autorizado'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $pdo = Database::connection($config['db']);
    $usuarioService = new UsuarioService($pdo);
    $notificationService = new NotificationService($pdo, $config, $usuarioService);
    $recordatorioService = new RecordatorioService($pdo, $notificationService);

    $resultado = $recordatorioService->revisarPendientes();

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => true,
        'procesadas' => $resultado['procesadas'],
        'notificadas' => $resultado['notificadas'],
        'ejecutado_en' => date('c'),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('cron revisar-pendientes: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Error interno'], JSON_UNESCAPED_UNICODE);
}
