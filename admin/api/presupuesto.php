<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/lib/PresupuestoService.php';

adminRequireAuth($config);

$presupuestoService = new PresupuestoService($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = (int) ($_GET['id'] ?? 0);
    try {
        if ($id > 0) {
            $presupuesto = $presupuestoService->obtenerCompleto($id);
            if (!$presupuesto) {
                jsonResponse(['ok' => false, 'error' => 'Presupuesto no encontrado.'], 404);
            }
            jsonResponse([
                'ok' => true,
                'presupuesto' => $presupuesto,
                'estados' => PresupuestoService::etiquetasEstado(),
            ]);
        }

        jsonResponse([
            'ok' => true,
            'presupuestos' => $presupuestoService->listar(),
            'estados' => PresupuestoService::etiquetasEstado(),
        ]);
    } catch (Throwable $e) {
        error_log('presupuesto list error: ' . $e->getMessage());
        jsonResponse(['ok' => false, 'error' => 'No se pudieron cargar los presupuestos.'], 500);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Método no permitido'], 405);
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw ?: '', true);
if (!is_array($payload)) {
    jsonResponse(['ok' => false, 'error' => 'JSON inválido'], 400);
}

$action = (string) ($payload['action'] ?? 'save');

try {
    if ($action === 'delete') {
        $id = (int) ($payload['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(['ok' => false, 'error' => 'ID requerido'], 422);
        }
        $presupuestoService->eliminar($id);
        jsonResponse(['ok' => true, 'message' => 'Presupuesto eliminado.']);
    }

    $id = !empty($payload['id']) ? (int) $payload['id'] : null;
    $cabecera = $payload['cabecera'] ?? $payload;
    $items = $payload['items'] ?? [];
    $presupuesto = $presupuestoService->guardar($id, $cabecera, $items, adminUsuario());

    jsonResponse([
        'ok' => true,
        'message' => $id ? 'Presupuesto actualizado.' : 'Presupuesto creado.',
        'presupuesto' => $presupuesto,
    ]);
} catch (InvalidArgumentException $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (RuntimeException $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 404);
} catch (Throwable $e) {
    error_log('presupuesto save error: ' . $e->getMessage());
    jsonResponse(['ok' => false, 'error' => 'No se pudo guardar el presupuesto.'], 500);
}
