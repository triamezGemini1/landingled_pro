<?php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Método no permitido']);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../lib/Database.php';
require_once __DIR__ . '/../lib/Mailer.php';
require_once __DIR__ . '/../lib/SolicitudService.php';
require_once __DIR__ . '/../lib/UsuarioService.php';
require_once __DIR__ . '/../lib/EstadoService.php';
require_once __DIR__ . '/../lib/NotificationService.php';

$config = require __DIR__ . '/../config/config.php';

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);

if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'JSON inválido']);
    exit;
}

function validarPayload(array $p): array
{
    $errors = [];

    if (empty(trim($p['nombreEmpresa'] ?? ''))) {
        $errors[] = 'El nombre de la empresa es obligatorio.';
    }
    if (empty(trim($p['contacto'] ?? ''))) {
        $errors[] = 'El nombre y cargo del contacto es obligatorio.';
    }
    if (!in_array((string) ($p['tamanoNomina'] ?? ''), ['1', '2', '3'], true)) {
        $errors[] = 'Selecciona el tamaño estimado de la nómina.';
    }

    $telefono = trim($p['telefono'] ?? '');
    $telefonoDigits = preg_replace('/\D/', '', $telefono);
    if (!$telefono || strlen($telefonoDigits) < 8) {
        $errors[] = 'Ingresa un teléfono válido (mínimo 8 dígitos).';
    }

    $correo = trim($p['correo'] ?? '');
    if (!$correo || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Ingresa un correo institucional válido.';
    }

    $comentarios = trim($p['comentariosAdicionales'] ?? '');
    if ($comentarios !== '') {
        if (mb_strlen($comentarios) < 20) {
            $errors[] = 'Si deseas dejar comentarios, agrega al menos 20 caracteres.';
        }
        if (mb_strlen($comentarios) > 500) {
            $errors[] = 'Los comentarios no pueden superar 500 caracteres.';
        }
    }

    $estadoId = (int) ($p['estadoId'] ?? $p['estado_id'] ?? 0);
    if ($estadoId <= 0) {
        $errors[] = 'Selecciona el estado o región donde opera la empresa.';
    }

    return $errors;
}

$errors = validarPayload($payload);
if ($errors) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'errors' => $errors]);
    exit;
}

try {
    $pdo = Database::connection($config['db']);
    $usuarioService = new UsuarioService($pdo);
    $usuarioService->asegurarAdminDesdeConfig($config['admin'] ?? []);
    $estadoService = new EstadoService($pdo);
    $service = new SolicitudService($pdo, $config['app'], $usuarioService);

    if (!empty($payload['estadoId']) && !$estadoService->existe((int) $payload['estadoId'])) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'errors' => ['Estado o región no válido.']]);
        exit;
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

    $solicitud = $service->crearDesdeFormulario($payload, $ip, $userAgent, $estadoService);

    $baseUrl = rtrim($config['app']['base_url'], '/');
    $mailData = $solicitud;
    $mailData['admin_url'] = $baseUrl . '/admin/solicitud.php?id=' . $solicitud['id'];

    $mailer = new Mailer($config['mail']);
    $mailResult = $mailer->sendSolicitudNotification($mailData);

    try {
        $notificationService = new NotificationService($pdo, $config, $usuarioService);
        $notificationService->notificarNuevaSolicitud($solicitud);
    } catch (Throwable $notifyErr) {
        error_log('dominoled_crm notify error: ' . $notifyErr->getMessage());
    }

    $service->marcarEmailEnviado(
        (int) $solicitud['id'],
        $mailResult['success'],
        $mailResult['success'] ? null : ($mailResult['error'] ?? 'Error desconocido')
    );

    if (!$mailResult['success']) {
        error_log('dominoled_crm mail error: ' . ($mailResult['error'] ?? ''));
    }

    echo json_encode([
        'ok' => true,
        'codigo' => $solicitud['codigo'],
        'message' => 'Solicitud registrada correctamente.',
        'email_sent' => $mailResult['success'],
    ]);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'errors' => [$e->getMessage()]]);
} catch (Throwable $e) {
    error_log('dominoled_crm submit error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'No se pudo procesar la solicitud. Intenta nuevamente en unos minutos.',
    ]);
}
