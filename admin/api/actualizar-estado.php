<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/auth.php';

adminRequireAuth($config);

header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Método no permitido'], 405);
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: '', true);

if (!is_array($payload)) {
    jsonResponse(['ok' => false, 'error' => 'JSON inválido'], 400);
}

$id = (int) ($payload['id'] ?? 0);
$estado = trim((string) ($payload['estado'] ?? ''));

if ($id <= 0 || $estado === '') {
    jsonResponse(['ok' => false, 'error' => 'ID y estado son obligatorios.'], 422);
}

try {
    $solicitud = $service->actualizarEstado($id, $estado, adminUsuario());
    $etiquetas = SolicitudService::etiquetasEstado();

    jsonResponse([
        'ok' => true,
        'message' => 'Estado actualizado correctamente.',
        'solicitud' => [
            'id' => (int) $solicitud['id'],
            'codigo' => $solicitud['codigo'],
            'estado' => $solicitud['estado'],
            'estado_label' => $etiquetas[$solicitud['estado']] ?? $solicitud['estado'],
            'prioridad' => $solicitud['prioridad'],
        ],
    ]);
} catch (InvalidArgumentException $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (RuntimeException $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 404);
} catch (Throwable $e) {
    error_log('admin actualizar-estado error: ' . $e->getMessage());
    jsonResponse(['ok' => false, 'error' => 'No se pudo actualizar el estado.'], 500);
}
