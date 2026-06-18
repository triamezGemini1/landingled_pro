<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/auth.php';

adminRequireAuth($config);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Método no permitido.'], 405);
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);

if (!is_array($payload)) {
    jsonResponse(['ok' => false, 'error' => 'JSON inválido.'], 422);
}

$id = (int) ($payload['id'] ?? 0);
$usuarioId = isset($payload['usuario_id']) && $payload['usuario_id'] !== ''
    ? (int) $payload['usuario_id']
    : null;

if ($id <= 0) {
    jsonResponse(['ok' => false, 'error' => 'ID inválido.'], 422);
}

try {
    $solicitud = $service->asignarOperador($id, $usuarioId, adminUsuario());

    if ($usuarioId) {
        $notificationService->notificarAsignacion($solicitud, $usuarioId);
    }

    $detalle = $service->obtenerDetalle($id);

    jsonResponse([
        'ok' => true,
        'message' => $usuarioId ? 'Operador asignado correctamente.' : 'Asignación removida.',
        'solicitud' => $detalle,
    ]);
} catch (InvalidArgumentException $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log('admin asignar error: ' . $e->getMessage());
    jsonResponse(['ok' => false, 'error' => 'No se pudo asignar la solicitud.'], 500);
}
