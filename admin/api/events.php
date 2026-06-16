<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/auth.php';

adminRequireAuth($config);

$prioridad = isset($_GET['prioridad']) && $_GET['prioridad'] !== ''
    ? (string) $_GET['prioridad']
    : null;
$start = isset($_GET['start']) ? (string) $_GET['start'] : null;
$end = isset($_GET['end']) ? (string) $_GET['end'] : null;

if (!$start || !$end) {
    jsonResponse(['ok' => false, 'error' => 'Rango de fechas requerido.'], 422);
}

try {
    $resumen = $service->resumenCalendarioPorDia($prioridad, $start, $end);
    jsonResponse(['ok' => true, 'resumen' => $resumen]);
} catch (Throwable $e) {
    error_log('admin events error: ' . $e->getMessage());
    jsonResponse(['ok' => false, 'error' => 'No se pudo cargar el resumen del calendario.'], 500);
}
