<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/auth.php';

adminRequireAuth($config);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $publicKey = trim((string) ($config['push']['vapid_public'] ?? ''));
    jsonResponse([
        'ok' => true,
        'publicKey' => $publicKey,
        'enabled' => $publicKey !== '',
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['ok' => false, 'error' => 'Método no permitido.'], 405);
}

$userId = adminUsuarioId();
if (!$userId) {
    jsonResponse(['ok' => false, 'error' => 'Sesión sin usuario en base de datos.'], 422);
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);

if (!is_array($payload) || empty($payload['subscription'])) {
    jsonResponse(['ok' => false, 'error' => 'Suscripción inválida.'], 422);
}

try {
    $usuarioService->guardarPushSubscription($userId, $payload['subscription']);
    jsonResponse(['ok' => true, 'message' => 'Notificaciones push activadas.']);
} catch (InvalidArgumentException $e) {
    jsonResponse(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log('push subscribe error: ' . $e->getMessage());
    jsonResponse(['ok' => false, 'error' => 'No se pudo guardar la suscripción.'], 500);
}
