<?php

declare(strict_types=1);

require_once __DIR__ . '/Mailer.php';

class NotificationService
{
    /** @var PDO */
    private $pdo;

    /** @var array */
    private $config;

    /** @var UsuarioService */
    private $usuarioService;

    /** @var Mailer */
    private $mailer;

    public function __construct(PDO $pdo, array $config, UsuarioService $usuarioService)
    {
        $this->pdo = $pdo;
        $this->config = $config;
        $this->usuarioService = $usuarioService;
        $this->mailer = new Mailer($config['mail'] ?? []);
    }

    /**
     * Notifica nueva solicitud al admin general y al operador asignado (si existe).
     *
     * @param array<string, mixed> $solicitud
     */
    public function notificarNuevaSolicitud(array $solicitud): void
    {
        $destinatarios = $this->destinatariosParaSolicitud(
            isset($solicitud['asignado_usuario_id']) ? (int) $solicitud['asignado_usuario_id'] : null
        );

        $titulo = 'Nueva solicitud: ' . $solicitud['codigo'];
        $mensaje = $this->textoNuevaSolicitud($solicitud);
        $url = $this->urlSolicitud((int) $solicitud['id']);

        foreach ($destinatarios as $usuario) {
            $this->enviarAUsuario($usuario, $titulo, $mensaje, $url, 'nueva_solicitud', (int) $solicitud['id']);
        }
    }

    /**
     * Notifica asignación de solicitud a un operador regional.
     *
     * @param array<string, mixed> $solicitud
     */
    public function notificarAsignacion(array $solicitud, int $usuarioId): void
    {
        $usuario = $this->usuarioService->obtenerPorId($usuarioId);
        if (!$usuario) {
            return;
        }

        $titulo = 'Solicitud asignada: ' . $solicitud['codigo'];
        $mensaje = "Se te asignó la solicitud de {$solicitud['nombre_empresa']} ({$solicitud['codigo']}).";
        $url = $this->urlSolicitud((int) $solicitud['id']);

        $this->enviarAUsuario($usuario, $titulo, $mensaje, $url, 'asignacion', (int) $solicitud['id']);

        foreach ($this->usuarioService->listarAdminGeneral() as $admin) {
            if ($admin['id'] === $usuarioId) {
                continue;
            }
            $msgAdmin = "La solicitud {$solicitud['codigo']} fue asignada a {$usuario['nombre']}.";
            $this->enviarAUsuario($admin, $titulo, $msgAdmin, $url, 'asignacion', (int) $solicitud['id']);
        }
    }

    /**
     * Recordatorio de solicitud pendiente de respuesta.
     *
     * @param array<string, mixed> $solicitud
     */
    public function notificarPendienteRespuesta(array $solicitud): void
    {
        $asignadoId = isset($solicitud['asignado_usuario_id'])
            ? (int) $solicitud['asignado_usuario_id']
            : null;

        $destinatarios = $this->destinatariosParaSolicitud($asignadoId);
        $etiquetas = SolicitudService::etiquetasEstado();
        $estadoLabel = $etiquetas[$solicitud['estado']] ?? $solicitud['estado'];

        $titulo = 'Pendiente de respuesta: ' . $solicitud['codigo'];
        $mensaje = "La solicitud {$solicitud['codigo']} ({$solicitud['nombre_empresa']}) sigue pendiente.\n"
            . "Estado: {$estadoLabel}.\n"
            . 'Requiere seguimiento hasta su cierre.';
        $url = $this->urlSolicitud((int) $solicitud['id']);

        foreach ($destinatarios as $usuario) {
            if ($this->recordatorioReciente((int) $solicitud['id'], $usuario['id'], 'pendiente_respuesta')) {
                continue;
            }
            $this->enviarAUsuario($usuario, $titulo, $mensaje, $url, 'pendiente_respuesta', (int) $solicitud['id']);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function destinatariosParaSolicitud(?int $asignadoUsuarioId): array
    {
        $map = [];

        foreach ($this->usuarioService->listarAdminGeneral() as $admin) {
            $map[$admin['id']] = $admin;
        }

        if ($asignadoUsuarioId) {
            $asignado = $this->usuarioService->obtenerPorId($asignadoUsuarioId);
            if ($asignado && $asignado['activo']) {
                $map[$asignado['id']] = $asignado;
            }
        }

        return array_values($map);
    }

    /**
     * @param array<string, mixed> $usuario
     */
    private function enviarAUsuario(
        array $usuario,
        string $titulo,
        string $mensaje,
        string $url,
        string $tipoRecordatorio,
        int $solicitudId
    ): void {
        if (!empty($usuario['notif_email'])) {
            $this->mailer->sendOperadorNotification(
                $usuario['email'],
                $usuario['nombre'],
                $titulo,
                $mensaje,
                $url
            );
        }

        if (!empty($usuario['notif_telegram']) && !empty($usuario['telegram_chat_id'])) {
            $this->enviarTelegram($usuario['telegram_chat_id'], $titulo, $mensaje, $url);
        }

        if (!empty($usuario['notif_push'])) {
            $this->enviarPush((int) $usuario['id'], $titulo, $mensaje, $url);
        }

        $this->registrarRecordatorio($solicitudId, (int) $usuario['id'], $tipoRecordatorio);
    }

    private function enviarTelegram(string $chatId, string $titulo, string $mensaje, string $url): void
    {
        $token = trim((string) ($this->config['telegram']['bot_token'] ?? ''));
        if ($token === '') {
            return;
        }

        $texto = "<b>" . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . "</b>\n\n"
            . htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8')
            . "\n\n<a href=\"" . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . "\">Abrir en panel</a>";

        $payload = http_build_query([
            'chat_id' => $chatId,
            'text' => $texto,
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => 'true',
        ]);

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $payload,
                'timeout' => 10,
                'ignore_errors' => true,
            ],
        ]);

        $endpoint = 'https://api.telegram.org/bot' . $token . '/sendMessage';
        $result = @file_get_contents($endpoint, false, $context);
        if ($result === false) {
            error_log('dominoled telegram error: no se pudo enviar mensaje a ' . $chatId);
        }
    }

    private function enviarPush(int $usuarioId, string $titulo, string $mensaje, string $url): void
    {
        $vapidPublic = trim((string) ($this->config['push']['vapid_public'] ?? ''));
        $vapidPrivate = trim((string) ($this->config['push']['vapid_private'] ?? ''));
        $vapidSubject = trim((string) ($this->config['push']['vapid_subject'] ?? 'mailto:admin@local'));

        if ($vapidPublic === '' || $vapidPrivate === '') {
            return;
        }

        if (!class_exists('Minishlink\\WebPush\\WebPush')) {
            return;
        }

        $subscriptions = $this->usuarioService->listarPushSubscriptions($usuarioId);
        if (!$subscriptions) {
            return;
        }

        try {
            $auth = [
                'VAPID' => [
                    'subject' => $vapidSubject,
                    'publicKey' => $vapidPublic,
                    'privateKey' => $vapidPrivate,
                ],
            ];

            $webPush = new Minishlink\WebPush\WebPush($auth);
            $payload = json_encode([
                'title' => $titulo,
                'body' => $mensaje,
                'url' => $url,
            ], JSON_UNESCAPED_UNICODE);

            foreach ($subscriptions as $sub) {
                $webPush->queueNotification(
                    Minishlink\WebPush\Subscription::create([
                        'endpoint' => $sub['endpoint'],
                        'keys' => [
                            'p256dh' => $sub['p256dh'],
                            'auth' => $sub['auth'],
                        ],
                    ]),
                    $payload
                );
            }

            foreach ($webPush->flush() as $report) {
                if (!$report->isSuccess()) {
                    error_log('dominoled push error: ' . $report->getReason());
                }
            }
        } catch (Throwable $e) {
            error_log('dominoled push error: ' . $e->getMessage());
        }
    }

    private function registrarRecordatorio(int $solicitudId, int $usuarioId, string $tipo): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO solicitud_recordatorios (solicitud_id, usuario_id, tipo) VALUES (:s, :u, :t)'
        );
        $stmt->execute([
            's' => $solicitudId,
            'u' => $usuarioId,
            't' => $tipo,
        ]);
    }

    private function recordatorioReciente(int $solicitudId, int $usuarioId, string $tipo): bool
    {
        $horas = (int) ($this->config['notificaciones']['intervalo_recordatorio_horas'] ?? 24);
        if ($horas < 1) {
            $horas = 24;
        }

        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM solicitud_recordatorios
             WHERE solicitud_id = :s AND usuario_id = :u AND tipo = :t
               AND enviado_at >= DATE_SUB(NOW(), INTERVAL :h HOUR)'
        );
        $stmt->bindValue('s', $solicitudId, PDO::PARAM_INT);
        $stmt->bindValue('u', $usuarioId, PDO::PARAM_INT);
        $stmt->bindValue('t', $tipo, PDO::PARAM_STR);
        $stmt->bindValue('h', $horas, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn() > 0;
    }

    private function urlSolicitud(int $id): string
    {
        $base = rtrim((string) ($this->config['app']['base_url'] ?? ''), '/');

        return $base . '/admin/solicitud.php?id=' . $id;
    }

    /** @param array<string, mixed> $solicitud */
    private function textoNuevaSolicitud(array $solicitud): string
    {
        $lineas = [
            'Empresa: ' . $solicitud['nombre_empresa'],
            'Contacto: ' . $solicitud['nombre_contacto'],
            'Teléfono: ' . $solicitud['telefono'],
            'Correo: ' . $solicitud['correo'],
            'Nómina: ' . $solicitud['tamano_nomina_label'],
        ];
        if (!empty($solicitud['estado_nombre'])) {
            $lineas[] = 'Estado: ' . $solicitud['estado_nombre'];
        }

        if (!empty($solicitud['comentarios'])) {
            $lineas[] = 'Comentarios: ' . $solicitud['comentarios'];
        }

        return implode("\n", $lineas);
    }
}
