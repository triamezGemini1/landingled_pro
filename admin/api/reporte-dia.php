<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/auth.php';

adminRequireAuth($config);

$fecha = isset($_GET['fecha']) ? (string) $_GET['fecha'] : '';
$prioridad = isset($_GET['prioridad']) && $_GET['prioridad'] !== ''
    ? (string) $_GET['prioridad']
    : null;

if ($fecha === '') {
    jsonResponse(['ok' => false, 'error' => 'Fecha requerida.'], 422);
}

try {
    $reporte = $service->reporteDelDia($fecha, $prioridad);
    jsonResponse(['ok' => true, 'reporte' => $reporte]);
} catch (InvalidArgumentException $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log('admin reporte-dia error: ' . $e->getMessage());
    jsonResponse(['ok' => false, 'error' => 'No se pudo generar el reporte.'], 500);
}
