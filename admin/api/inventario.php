<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__, 2) . '/lib/InventarioService.php';

adminRequireAuth($config);

$inventarioService = new InventarioService($pdo);
$baseUrl = rtrim($config['app']['base_url'] ?? '', '/');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $items = array_map(static function (array $row) use ($baseUrl) {
            $row['imagen_1_url'] = InventarioService::urlImagen($row['imagen_1'] ?? null, $baseUrl);
            $row['imagen_2_url'] = InventarioService::urlImagen($row['imagen_2'] ?? null, $baseUrl);
            return $row;
        }, $inventarioService->listar());
        jsonResponse(['ok' => true, 'items' => $items, 'base_url' => $baseUrl]);
    } catch (Throwable $e) {
        error_log('inventario list error: ' . $e->getMessage());
        jsonResponse(['ok' => false, 'error' => 'No se pudo cargar el inventario.'], 500);
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Método no permitido'], 405);
}

$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$isMultipart = strpos($contentType, 'multipart/form-data') !== false;

if ($isMultipart) {
    $payload = $_POST;
    $archivos = $_FILES;
} else {
    $raw = file_get_contents('php://input');
    $payload = json_decode($raw ?: '', true);
    $archivos = [];
    if (!is_array($payload)) {
        jsonResponse(['ok' => false, 'error' => 'JSON inválido'], 400);
    }
}

$action = (string) ($payload['action'] ?? 'save');

try {
    if ($action === 'delete') {
        $id = (int) ($payload['id'] ?? 0);
        if ($id <= 0) {
            jsonResponse(['ok' => false, 'error' => 'ID requerido'], 422);
        }
        $inventarioService->eliminar($id);
        jsonResponse(['ok' => true, 'message' => 'Ítem eliminado.']);
    }

    $id = !empty($payload['id']) ? (int) $payload['id'] : null;
    $item = $inventarioService->guardar($id, $payload, $archivos);
    $item['imagen_1_url'] = InventarioService::urlImagen($item['imagen_1'] ?? null, $baseUrl);
    $item['imagen_2_url'] = InventarioService::urlImagen($item['imagen_2'] ?? null, $baseUrl);

    jsonResponse([
        'ok' => true,
        'message' => $id ? 'Ítem actualizado.' : 'Ítem registrado.',
        'item' => $item,
    ]);
} catch (InvalidArgumentException $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (RuntimeException $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 404);
} catch (Throwable $e) {
    error_log('inventario save error: ' . $e->getMessage());
    jsonResponse(['ok' => false, 'error' => 'No se pudo guardar el ítem.'], 500);
}
