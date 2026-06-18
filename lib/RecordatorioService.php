<?php

declare(strict_types=1);

class RecordatorioService
{
    /** @var PDO */
    private $pdo;

    /** @var NotificationService */
    private $notificationService;

    public function __construct(PDO $pdo, NotificationService $notificationService)
    {
        $this->pdo = $pdo;
        $this->notificationService = $notificationService;
    }

    /**
     * Revisa solicitudes abiertas pendientes de respuesta y envía recordatorios.
     *
     * @return array{procesadas: int, notificadas: int}
     */
    public function revisarPendientes(): array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM solicitudes
             WHERE estado NOT IN ('cerrada_ganada', 'cerrada_perdida')
               AND (
                    estado IN ('nueva', 'sin_respuesta')
                    OR (proximo_seguimiento IS NOT NULL AND proximo_seguimiento <= NOW())
               )
             ORDER BY created_at ASC"
        );

        $procesadas = 0;
        $notificadas = 0;

        foreach ($stmt->fetchAll() as $row) {
            $procesadas++;
            $antes = $this->contarRecordatoriosRecientes((int) $row['id']);
            $this->notificationService->notificarPendienteRespuesta($row);
            $despues = $this->contarRecordatoriosRecientes((int) $row['id']);
            if ($despues > $antes) {
                $notificadas++;
            }
        }

        return ['procesadas' => $procesadas, 'notificadas' => $notificadas];
    }

    private function contarRecordatoriosRecientes(int $solicitudId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM solicitud_recordatorios
             WHERE solicitud_id = :id AND tipo = 'pendiente_respuesta'
               AND enviado_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)"
        );
        $stmt->execute(['id' => $solicitudId]);

        return (int) $stmt->fetchColumn();
    }
}
