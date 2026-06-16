<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/auth.php';

adminRequireAuth($config);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Método no permitido'], 405);
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: '', true);

if (!is_array($payload)) {
    jsonResponse(['ok' => false, 'error' => 'JSON inválido'], 400);
}

$id = (int) ($payload['id'] ?? 0);
if ($id <= 0) {
    jsonResponse(['ok' => false, 'error' => 'ID de solicitud requerido.'], 422);
}

try {
    $detalle = $service->registrarRespuesta($id, $payload, adminUsuario());
    jsonResponse([
        'ok' => true,
        'message' => 'Respuesta registrada correctamente.',
        'solicitud' => $detalle,
    ]);
} catch (InvalidArgumentException $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (RuntimeException $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 404);
} catch (Throwable $e) {
    error_log('admin responder error: ' . $e->getMessage());
    jsonResponse(['ok' => false, 'error' => 'No se pudo registrar la respuesta.'], 500);
}
