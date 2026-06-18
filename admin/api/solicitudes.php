<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/auth.php';

adminRequireAuth($config);

$filtros = [];
if (!empty($_GET['prioridad'])) {
    $filtros['prioridad'] = (string) $_GET['prioridad'];
}
if (!empty($_GET['estado'])) {
    $filtros['estado'] = (string) $_GET['estado'];
}
if (!empty($_GET['q'])) {
    $filtros['q'] = (string) $_GET['q'];
}

if (!adminEsGeneral()) {
    $filtros['usuario_id'] = adminUsuarioId();
    $filtros['rol'] = adminRol();
    $filtros['estado_usuario_id'] = adminEstadoId();
}

try {
    $solicitudes = $service->listar($filtros);
    $etiquetasEstado = SolicitudService::etiquetasEstado();
    $etiquetasPrioridad = SolicitudService::etiquetasPrioridad();

    $items = array_map(static function (array $row) use ($etiquetasEstado, $etiquetasPrioridad) {
        return [
            'id' => (int) $row['id'],
            'codigo' => $row['codigo'],
            'nombre_empresa' => $row['nombre_empresa'],
            'nombre_contacto' => $row['nombre_contacto'],
            'correo' => $row['correo'],
            'telefono' => $row['telefono'],
            'estado' => $row['estado'],
            'estado_label' => $etiquetasEstado[$row['estado']] ?? $row['estado'],
            'prioridad' => $row['prioridad'],
            'prioridad_label' => $etiquetasPrioridad[$row['prioridad']] ?? $row['prioridad'],
            'proximo_seguimiento' => $row['proximo_seguimiento'],
            'asignado_usuario_id' => isset($row['asignado_usuario_id']) ? (int) $row['asignado_usuario_id'] : null,
            'asignado_nombre' => $row['asignado_nombre'] ?? $row['asignado_a'] ?? null,
            'estado_id' => isset($row['estado_id']) ? (int) $row['estado_id'] : null,
            'estado_nombre' => $row['estado_nombre'] ?? null,
            'created_at' => $row['created_at'],
        ];
    }, $solicitudes);

    jsonResponse([
        'ok' => true,
        'solicitudes' => $items,
        'estados' => $etiquetasEstado,
        'prioridades' => $etiquetasPrioridad,
    ]);
} catch (Throwable $e) {
    error_log('admin solicitudes error: ' . $e->getMessage());
    jsonResponse(['ok' => false, 'error' => 'No se pudieron cargar las solicitudes.'], 500);
}
