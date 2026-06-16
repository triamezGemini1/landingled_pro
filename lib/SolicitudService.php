<?php

class SolicitudService
{
    /** @var PDO */
    private $pdo;

    /** @var array */
    private $appConfig;

    private static $nominaLabels = [
        '1' => 'Menos de 50 empleados',
        '2' => 'Entre 50 y 150 empleados',
        '3' => 'Más de 150 empleados',
    ];

    public function __construct(PDO $pdo, array $appConfig = [])
    {
        $this->pdo = $pdo;
        $this->appConfig = $appConfig;
    }

    public static function nominaLabel($value): string
    {
        return self::$nominaLabels[(string) $value] ?? 'No especificado';
    }

    public function generarCodigo(): string
    {
        $year = date('Y');
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM solicitudes WHERE YEAR(created_at) = :year"
        );
        $stmt->execute(['year' => $year]);
        $count = (int) $stmt->fetchColumn() + 1;

        return sprintf('SOL-%s-%05d', $year, $count);
    }

    public function crearDesdeFormulario(array $data, ?string $ip, ?string $userAgent): array
    {
        $tamano = (string) ($data['tamanoNomina'] ?? '');
        if (!isset(self::$nominaLabels[$tamano])) {
            throw new InvalidArgumentException('Tamaño de nómina inválido.');
        }

        $codigo = $this->generarCodigo();
        $comentarios = trim((string) ($data['comentariosAdicionales'] ?? '')) ?: null;

        $stmt = $this->pdo->prepare(
            'INSERT INTO solicitudes (
                codigo, nombre_empresa, nombre_contacto, tamano_nomina, tamano_nomina_label,
                telefono, correo, comentarios, ip_origen, user_agent
            ) VALUES (
                :codigo, :nombre_empresa, :nombre_contacto, :tamano_nomina, :tamano_nomina_label,
                :telefono, :correo, :comentarios, :ip_origen, :user_agent
            )'
        );

        $stmt->execute([
            'codigo' => $codigo,
            'nombre_empresa' => trim($data['nombreEmpresa']),
            'nombre_contacto' => trim($data['contacto']),
            'tamano_nomina' => (int) $tamano,
            'tamano_nomina_label' => self::$nominaLabels[$tamano],
            'telefono' => trim($data['telefono']),
            'correo' => trim($data['correo']),
            'comentarios' => $comentarios,
            'ip_origen' => $ip,
            'user_agent' => $userAgent ? substr($userAgent, 0, 500) : null,
        ]);

        $solicitudId = (int) $this->pdo->lastInsertId();

        $this->registrarInteraccion($solicitudId, [
            'tipo' => 'respuesta_inicial',
            'canal' => 'sistema',
            'asunto' => 'Solicitud recibida desde formulario web',
            'mensaje' => 'El cliente envió el formulario de cotización. Pendiente de contacto inicial.',
            'resultado' => 'pendiente',
            'proxima_accion' => 'Realizar contacto inicial en menos de 24 horas',
            'fecha_proxima_accion' => date('Y-m-d H:i:s', strtotime('+1 day')),
            'realizado_por' => 'sistema',
        ]);

        $solicitud = $this->obtenerPorId($solicitudId);

        return $solicitud;
    }

    public function marcarEmailEnviado(int $id, bool $ok, ?string $error = null): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE solicitudes SET email_notificado = :ok, email_error = :error WHERE id = :id'
        );
        $stmt->execute([
            'ok' => $ok ? 1 : 0,
            'error' => $error,
            'id' => $id,
        ]);
    }

    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM solicitudes WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function listar(array $filtros = []): array
    {
        $sql = 'SELECT * FROM solicitudes WHERE 1=1';
        $params = [];

        if (!empty($filtros['estado'])) {
            $sql .= ' AND estado = :estado';
            $params['estado'] = $filtros['estado'];
        }
        if (!empty($filtros['prioridad'])) {
            $sql .= ' AND prioridad = :prioridad';
            $params['prioridad'] = $filtros['prioridad'];
        }
        if (!empty($filtros['q'])) {
            $sql .= ' AND (codigo LIKE :q OR nombre_empresa LIKE :q OR nombre_contacto LIKE :q OR correo LIKE :q)';
            $params['q'] = '%' . $filtros['q'] . '%';
        }

        $sql .= ' ORDER BY
            CASE prioridad
                WHEN "urgente" THEN 1
                WHEN "alta" THEN 2
                WHEN "media" THEN 3
                ELSE 4
            END,
            proximo_seguimiento IS NULL,
            proximo_seguimiento ASC,
            created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function actualizarSeguimiento(int $id, array $data, string $usuario): void
    {
        $actual = $this->obtenerPorId($id);
        if (!$actual) {
            throw new RuntimeException('Solicitud no encontrada.');
        }

        $stmt = $this->pdo->prepare(
            'UPDATE solicitudes SET
                estado = :estado,
                prioridad = :prioridad,
                asignado_a = :asignado_a,
                proximo_seguimiento = :proximo_seguimiento
             WHERE id = :id'
        );

        $stmt->execute([
            'estado' => $data['estado'],
            'prioridad' => $data['prioridad'],
            'asignado_a' => $data['asignado_a'] ?: null,
            'proximo_seguimiento' => $data['proximo_seguimiento'] ?: null,
            'id' => $id,
        ]);

        if ($actual['estado'] !== $data['estado']) {
            $this->registrarInteraccion($id, [
                'tipo' => 'cambio_estado',
                'canal' => 'sistema',
                'asunto' => 'Cambio de estado',
                'mensaje' => 'Estado actualizado de "' . $actual['estado'] . '" a "' . $data['estado'] . '".',
                'resultado' => 'neutral',
                'realizado_por' => $usuario,
            ]);
        }
    }

    public function registrarInteraccion(int $solicitudId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO interacciones (
                solicitud_id, tipo, canal, asunto, mensaje, resultado,
                proxima_accion, fecha_proxima_accion, realizado_por
            ) VALUES (
                :solicitud_id, :tipo, :canal, :asunto, :mensaje, :resultado,
                :proxima_accion, :fecha_proxima_accion, :realizado_por
            )'
        );

        $stmt->execute([
            'solicitud_id' => $solicitudId,
            'tipo' => $data['tipo'],
            'canal' => $data['canal'] ?? 'sistema',
            'asunto' => $data['asunto'] ?? null,
            'mensaje' => $data['mensaje'],
            'resultado' => $data['resultado'] ?? 'pendiente',
            'proxima_accion' => $data['proxima_accion'] ?? null,
            'fecha_proxima_accion' => $data['fecha_proxima_accion'] ?? null,
            'realizado_por' => $data['realizado_por'] ?? 'sistema',
        ]);

        if (!empty($data['fecha_proxima_accion'])) {
            $upd = $this->pdo->prepare(
                'UPDATE solicitudes SET proximo_seguimiento = :fecha WHERE id = :id'
            );
            $upd->execute([
                'fecha' => $data['fecha_proxima_accion'],
                'id' => $solicitudId,
            ]);
        }

        return (int) $this->pdo->lastInsertId();
    }

    public function listarInteracciones(int $solicitudId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM interacciones WHERE solicitud_id = :id ORDER BY created_at DESC'
        );
        $stmt->execute(['id' => $solicitudId]);
        return $stmt->fetchAll();
    }

    public function estadisticas(): array
    {
        $total = (int) $this->pdo->query('SELECT COUNT(*) FROM solicitudes')->fetchColumn();
        $nuevas = (int) $this->pdo->query("SELECT COUNT(*) FROM solicitudes WHERE estado = 'nueva'")->fetchColumn();
        $pendientes = (int) $this->pdo->query(
            "SELECT COUNT(*) FROM solicitudes WHERE proximo_seguimiento IS NOT NULL AND proximo_seguimiento <= NOW() AND estado NOT IN ('cerrada_ganada','cerrada_perdida')"
        )->fetchColumn();

        return compact('total', 'nuevas', 'pendientes');
    }
}
