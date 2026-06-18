<?php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido'], JSON_UNESCAPED_UNICODE);
    exit;
}

$respondError = static function (string $message, int $code = 500, ?string $detail = null): void {
    http_response_code($code);
    $payload = ['ok' => false, 'error' => $message];
    if ($detail !== null && $detail !== '') {
        $payload['detail'] = $detail;
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
};

try {
    $configPath = __DIR__ . '/../config/config.php';
    if (!is_file($configPath)) {
        $respondError('Sistema no configurado.', 503, 'Falta config/config.php');
    }

    $config = require $configPath;

    $databasePath = __DIR__ . '/../lib/Database.php';
    $estadoServicePath = __DIR__ . '/../lib/EstadoService.php';
    if (!is_file($databasePath) || !is_file($estadoServicePath)) {
        $respondError('Archivos del sistema incompletos en el servidor.', 500, 'Suba el paquete completo (lib/Database.php, lib/EstadoService.php).');
    }

    require_once $databasePath;
    require_once $estadoServicePath;

    $pdo = Database::connection($config['db']);
    $estadoService = new EstadoService($pdo);
    $estados = $estadoService->listar();

    echo json_encode([
        'ok' => true,
        'estados' => $estados,
        'total' => count($estados),
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('api estados error [' . ($config['db']['name'] ?? '?') . ']: ' . $e->getMessage());
    $respondError(
        'No se pudieron cargar los estados.',
        500,
        $e->getMessage()
    );
}
