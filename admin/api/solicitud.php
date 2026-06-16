<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/auth.php';

adminRequireAuth($config);

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    jsonResponse(['ok' => false, 'error' => 'ID inválido.'], 422);
}

try {
    $detalle = $service->obtenerDetalle($id);
    if (!$detalle) {
        jsonResponse(['ok' => false, 'error' => 'Solicitud no encontrada.'], 404);
    }

    jsonResponse([
        'ok' => true,
        'solicitud' => $detalle,
        'estados' => SolicitudService::etiquetasEstado(),
    ]);
} catch (Throwable $e) {
    error_log('admin solicitud detalle error: ' . $e->getMessage());
    jsonResponse(['ok' => false, 'error' => 'No se pudo cargar la solicitud.'], 500);
}
