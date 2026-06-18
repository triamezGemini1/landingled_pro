<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/auth.php';

adminRequireAuth($config);

try {
    $operadores = $usuarioService->listarOperadoresActivos();
    jsonResponse(['ok' => true, 'operadores' => $operadores]);
} catch (Throwable $e) {
    error_log('admin operadores error: ' . $e->getMessage());
    jsonResponse(['ok' => false, 'error' => 'No se pudieron cargar los operadores.'], 500);
}
