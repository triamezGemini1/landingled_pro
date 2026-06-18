<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/auth.php';

adminRequireAuth($config);

try {
    jsonResponse(['ok' => true, 'estados' => $estadoService->listar()]);
} catch (Throwable $e) {
    error_log('admin estados error: ' . $e->getMessage());
    jsonResponse(['ok' => false, 'error' => 'No se pudieron cargar los estados.'], 500);
}
