<?php

class SolicitudService
{
    /** @var PDO */
    private $pdo;

    /** @var array */
    private $appConfig;

    /** @var UsuarioService|null */
    private $usuarioService;

    private static $nominaLabels = [
        '1' => 'Menos de 50 empleados',
        '2' => 'Entre 50 y 150 empleados',
        '3' => 'Más de 150 empleados',
    ];

    public function __construct(PDO $pdo, array $appConfig = [], ?UsuarioService $usuarioService = null)
    {
        $this->pdo = $pdo;
        $this->appConfig = $appConfig;
        $this->usuarioService = $usuarioService;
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

    public function crearDesdeFormulario(array $data, ?string $ip, ?string $userAgent, ?EstadoService $estadoService = null): array
    {
        $tamano = (string) ($data['tamanoNomina'] ?? '');
        if (!isset(self::$nominaLabels[$tamano])) {
            throw new InvalidArgumentException('Tamaño de nómina inválido.');
        }

        $estadoId = (int) ($data['estadoId'] ?? $data['estado_id'] ?? 0);
        if ($estadoId <= 0) {
            throw new InvalidArgumentException('Selecciona el estado o región de la empresa.');
        }
        if ($estadoService && !$estadoService->existe($estadoId)) {
            throw new InvalidArgumentException('Estado o región no válido.');
        }

        $codigo = $this->generarCodigo();
        $comentarios = trim((string) ($data['comentariosAdicionales'] ?? '')) ?: null;

        $stmt = $this->pdo->prepare(
            'INSERT INTO solicitudes (
                codigo, nombre_empresa, nombre_contacto, tamano_nomina, tamano_nomina_label,
                telefono, correo, comentarios, estado_id, ip_origen, user_agent
            ) VALUES (
                :codigo, :nombre_empresa, :nombre_contacto, :tamano_nomina, :tamano_nomina_label,
                :telefono, :correo, :comentarios, :estado_id, :ip_origen, :user_agent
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
            'estado_id' => $estadoId,
            'ip_origen' => $ip,
            'user_agent' => $userAgent ? substr($userAgent, 0, 500) : null,
        ]);

        $solicitudId = (int) $this->pdo->lastInsertId();

        $estadoNombre = null;
        if ($estadoService) {
            $estado = $estadoService->obtenerPorId($estadoId);
            $estadoNombre = $estado['nombre'] ?? null;
        }

        $this->registrarInteraccion($solicitudId, [
            'tipo' => 'respuesta_inicial',
            'canal' => 'sistema',
            'asunto' => 'Registro de solicitud — ' . $codigo,
            'mensaje' => $this->construirRegistroRecepcion($codigo, $data, self::$nominaLabels[$tamano], $estadoNombre),
            'resultado' => 'pendiente',
            'proxima_accion' => 'Realizar contacto inicial en menos de 24 horas',
            'fecha_proxima_accion' => date('Y-m-d H:i:s', strtotime('+1 day')),
            'realizado_por' => 'sistema',
        ]);

        $this->asignarAutomaticamentePorEstado($solicitudId, $estadoId);

        return $this->obtenerPorId($solicitudId);
    }

    private function asignarAutomaticamentePorEstado(int $solicitudId, int $estadoId): void
    {
        if (!$this->usuarioService) {
            return;
        }

        $operadorId = $this->usuarioService->resolverOperadorPorEstado($estadoId);
        if (!$operadorId) {
            return;
        }

        $this->asignarOperador($solicitudId, $operadorId, 'sistema');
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
        $stmt = $this->pdo->prepare(
            'SELECT s.*, e.nombre AS estado_nombre
             FROM solicitudes s
             LEFT JOIN estados e ON e.id = s.estado_id
             WHERE s.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function listar(array $filtros = []): array
    {
        $sql = 'SELECT s.*, u.nombre AS asignado_nombre, u.rol AS asignado_rol, e.nombre AS estado_nombre
                FROM solicitudes s
                LEFT JOIN usuarios u ON u.id = s.asignado_usuario_id
                LEFT JOIN estados e ON e.id = s.estado_id
                WHERE 1=1';
        $params = [];

        if (!empty($filtros['estado'])) {
            $sql .= ' AND s.estado = :estado';
            $params['estado'] = $filtros['estado'];
        }
        if (!empty($filtros['prioridad'])) {
            $sql .= ' AND s.prioridad = :prioridad';
            $params['prioridad'] = $filtros['prioridad'];
        }
        if (!empty($filtros['q'])) {
            $sql .= ' AND (s.codigo LIKE :q OR s.nombre_empresa LIKE :q OR s.nombre_contacto LIKE :q OR s.correo LIKE :q)';
            $params['q'] = '%' . $filtros['q'] . '%';
        }
        if (!empty($filtros['usuario_id']) && ($filtros['rol'] ?? '') === 'admin_regional') {
            $sql .= ' AND (
                s.asignado_usuario_id = :usuario_id
                OR (s.asignado_usuario_id IS NULL AND s.estado_id = :estado_usuario_id)
            )';
            $params['usuario_id'] = (int) $filtros['usuario_id'];
            $params['estado_usuario_id'] = (int) ($filtros['estado_usuario_id'] ?? 0);
        }

        $sql .= ' ORDER BY
            CASE s.prioridad
                WHEN "urgente" THEN 1
                WHEN "alta" THEN 2
                WHEN "media" THEN 3
                ELSE 4
            END,
            s.proximo_seguimiento IS NULL,
            s.proximo_seguimiento ASC,
            s.created_at DESC';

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

        $asignadoId = isset($data['asignado_usuario_id']) && $data['asignado_usuario_id'] !== ''
            ? (int) $data['asignado_usuario_id']
            : null;

        $stmt = $this->pdo->prepare(
            'UPDATE solicitudes SET
                estado = :estado,
                prioridad = :prioridad,
                asignado_usuario_id = :asignado_usuario_id,
                asignado_a = :asignado_a,
                proximo_seguimiento = :proximo_seguimiento
             WHERE id = :id'
        );

        $asignadoNombre = null;
        if ($asignadoId) {
            $uStmt = $this->pdo->prepare('SELECT nombre FROM usuarios WHERE id = :id');
            $uStmt->execute(['id' => $asignadoId]);
            $asignadoNombre = $uStmt->fetchColumn() ?: null;
        }

        $stmt->execute([
            'estado' => $data['estado'],
            'prioridad' => $data['prioridad'],
            'asignado_usuario_id' => $asignadoId,
            'asignado_a' => $asignadoNombre,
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

    /**
     * Asigna solicitud a un operador regional.
     *
     * @return array<string, mixed>
     */
    public function asignarOperador(int $id, ?int $usuarioId, string $realizadoPor): array
    {
        $actual = $this->obtenerPorId($id);
        if (!$actual) {
            throw new RuntimeException('Solicitud no encontrada.');
        }

        $asignadoNombre = null;
        if ($usuarioId) {
            $uStmt = $this->pdo->prepare('SELECT nombre FROM usuarios WHERE id = :id AND activo = 1');
            $uStmt->execute(['id' => $usuarioId]);
            $asignadoNombre = $uStmt->fetchColumn();
            if (!$asignadoNombre) {
                throw new InvalidArgumentException('Operador no válido.');
            }
        }

        $stmt = $this->pdo->prepare(
            'UPDATE solicitudes SET asignado_usuario_id = :uid, asignado_a = :nombre WHERE id = :id'
        );
        $stmt->execute([
            'uid' => $usuarioId,
            'nombre' => $asignadoNombre,
            'id' => $id,
        ]);

        $mensaje = $usuarioId
            ? 'Solicitud asignada a ' . $asignadoNombre . '.'
            : 'Se removió la asignación de la solicitud.';

        $this->registrarInteraccion($id, [
            'tipo' => 'nota_interna',
            'canal' => 'sistema',
            'asunto' => 'Asignación de operador',
            'mensaje' => $mensaje,
            'resultado' => 'neutral',
            'realizado_por' => $realizadoPor,
        ]);

        return $this->obtenerPorId($id);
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

    public static function ladoInteraccion(string $tipo, string $realizadoPor): string
    {
        if ($tipo === 'respuesta_inicial' || $realizadoPor === 'cliente') {
            return 'cliente';
        }

        return 'empresa';
    }

    /** @return array<string, string> */
    public static function etiquetasLado(): array
    {
        return [
            'cliente' => 'Cliente',
            'empresa' => 'La Estación del Dominó',
        ];
    }

    /**
     * Detalle completo de solicitud con historial cronológico.
     *
     * @return array<string, mixed>|null
     */
    public function obtenerDetalle(int $id): ?array
    {
        $solicitud = $this->obtenerPorId($id);
        if (!$solicitud) {
            return null;
        }

        $etiquetasEstado = self::etiquetasEstado();
        $etiquetasPrioridad = self::etiquetasPrioridad();
        $etiquetasLado = self::etiquetasLado();

        $stmt = $this->pdo->prepare(
            'SELECT * FROM interacciones WHERE solicitud_id = :id ORDER BY created_at ASC'
        );
        $stmt->execute(['id' => $id]);
        $interacciones = [];

        foreach ($stmt->fetchAll() as $row) {
            $lado = self::ladoInteraccion($row['tipo'], $row['realizado_por']);
            $interacciones[] = [
                'id' => (int) $row['id'],
                'tipo' => $row['tipo'],
                'canal' => $row['canal'],
                'asunto' => $row['asunto'],
                'mensaje' => $row['mensaje'],
                'resultado' => $row['resultado'],
                'proxima_accion' => $row['proxima_accion'],
                'fecha_proxima_accion' => $row['fecha_proxima_accion'],
                'realizado_por' => $row['realizado_por'],
                'created_at' => $row['created_at'],
                'lado' => $lado,
                'lado_label' => $etiquetasLado[$lado],
            ];
        }

        return [
            'id' => (int) $solicitud['id'],
            'codigo' => $solicitud['codigo'],
            'nombre_empresa' => $solicitud['nombre_empresa'],
            'nombre_contacto' => $solicitud['nombre_contacto'],
            'telefono' => $solicitud['telefono'],
            'correo' => $solicitud['correo'],
            'tamano_nomina_label' => $solicitud['tamano_nomina_label'],
            'comentarios' => $solicitud['comentarios'],
            'estado' => $solicitud['estado'],
            'estado_label' => $etiquetasEstado[$solicitud['estado']] ?? $solicitud['estado'],
            'prioridad' => $solicitud['prioridad'],
            'prioridad_label' => $etiquetasPrioridad[$solicitud['prioridad']] ?? $solicitud['prioridad'],
            'proximo_seguimiento' => $solicitud['proximo_seguimiento'],
            'asignado_usuario_id' => isset($solicitud['asignado_usuario_id'])
                ? (int) $solicitud['asignado_usuario_id']
                : null,
            'asignado_nombre' => $solicitud['asignado_a'] ?? null,
            'estado_id' => isset($solicitud['estado_id']) ? (int) $solicitud['estado_id'] : null,
            'estado_nombre' => $solicitud['estado_nombre'] ?? null,
            'created_at' => $solicitud['created_at'],
            'interacciones' => $interacciones,
        ];
    }

    /**
     * Registra respuesta del equipo y actualiza seguimiento si aplica.
     *
     * @return array<string, mixed>
     */
    public function registrarRespuesta(int $id, array $data, string $usuario): array
    {
        $solicitud = $this->obtenerPorId($id);
        if (!$solicitud) {
            throw new RuntimeException('Solicitud no encontrada.');
        }

        $mensaje = trim((string) ($data['mensaje'] ?? ''));
        if ($mensaje === '') {
            throw new InvalidArgumentException('El mensaje de respuesta es obligatorio.');
        }

        $canal = (string) ($data['canal'] ?? 'email');
        $canalesValidos = ['email', 'telefono', 'whatsapp', 'presencial', 'sistema'];
        if (!in_array($canal, $canalesValidos, true)) {
            throw new InvalidArgumentException('Canal no válido.');
        }

        $tipoPorCanal = [
            'email' => 'email',
            'telefono' => 'llamada',
            'whatsapp' => 'whatsapp',
            'presencial' => 'reunion',
            'sistema' => 'nota_interna',
        ];
        $tipo = (string) ($data['tipo'] ?? $tipoPorCanal[$canal]);

        $resultado = (string) ($data['resultado'] ?? 'neutral');
        $resultadosValidos = ['pendiente', 'positivo', 'neutral', 'negativo', 'sin_respuesta'];
        if (!in_array($resultado, $resultadosValidos, true)) {
            $resultado = 'neutral';
        }

        $asunto = trim((string) ($data['asunto'] ?? ''));
        if ($asunto === '') {
            $asunto = 'Respuesta a solicitud ' . $solicitud['codigo'];
        }

        $fechaProxima = !empty($data['fecha_proxima_accion'])
            ? date('Y-m-d H:i:s', strtotime((string) $data['fecha_proxima_accion']))
            : null;

        $this->registrarInteraccion($id, [
            'tipo' => $tipo,
            'canal' => $canal,
            'asunto' => $asunto,
            'mensaje' => $mensaje,
            'resultado' => $resultado,
            'proxima_accion' => trim((string) ($data['proxima_accion'] ?? '')) ?: null,
            'fecha_proxima_accion' => $fechaProxima,
            'realizado_por' => $usuario,
        ]);

        if ($solicitud['estado'] === 'nueva') {
            $this->actualizarEstado($id, 'contactada', $usuario);
        }

        $detalle = $this->obtenerDetalle($id);
        if (!$detalle) {
            throw new RuntimeException('No se pudo recuperar el detalle actualizado.');
        }

        return $detalle;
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

    /** @return array<string, string> */
    public static function etiquetasEstado(): array
    {
        return [
            'nueva' => 'Recibida',
            'contactada' => 'Respondida',
            'en_negociacion' => 'En negociación',
            'propuesta_enviada' => 'Propuesta enviada',
            'cerrada_ganada' => 'Aceptada',
            'cerrada_perdida' => 'Rechazada',
            'sin_respuesta' => 'Sin respuesta',
        ];
    }

    /** @return array<string, string> */
    public static function etiquetasPrioridad(): array
    {
        return [
            'urgente' => 'Urgente',
            'alta' => 'Alta',
            'media' => 'Media',
            'baja' => 'Baja',
        ];
    }

    public static function colorPrioridad(string $prioridad): string
    {
        $map = [
            'urgente' => '#e11d48',
            'alta' => '#be123c',
            'media' => '#171717',
            'baja' => '#737373',
        ];

        return $map[$prioridad] ?? '#171717';
    }

    public function actualizarEstado(int $id, string $estado, string $usuario = 'admin'): array
    {
        $etiquetas = self::etiquetasEstado();
        if (!isset($etiquetas[$estado])) {
            throw new InvalidArgumentException('Estado no válido.');
        }

        $actual = $this->obtenerPorId($id);
        if (!$actual) {
            throw new RuntimeException('Solicitud no encontrada.');
        }

        if ($actual['estado'] === $estado) {
            return $actual;
        }

        $stmt = $this->pdo->prepare('UPDATE solicitudes SET estado = :estado WHERE id = :id');
        $stmt->execute(['estado' => $estado, 'id' => $id]);

        $this->registrarInteraccion($id, [
            'tipo' => 'cambio_estado',
            'canal' => 'sistema',
            'asunto' => 'Cambio de estado',
            'mensaje' => sprintf(
                'Estado actualizado de "%s" a "%s".',
                $etiquetas[$actual['estado']] ?? $actual['estado'],
                $etiquetas[$estado]
            ),
            'resultado' => 'neutral',
            'realizado_por' => $usuario,
        ]);

        return $this->obtenerPorId($id);
    }

  /** @return 'recibida'|'atendida'|'no_atendida' */
    public static function categoriaEstado(string $estado): string
    {
        if ($estado === 'nueva') {
            return 'recibida';
        }
        if (in_array($estado, ['contactada', 'en_negociacion', 'propuesta_enviada', 'cerrada_ganada'], true)) {
            return 'atendida';
        }

        return 'no_atendida';
    }

    /**
     * Conteos diarios para celdas del calendario (solicitudes recibidas ese día).
     *
     * @return array<string, array{recibidas: int, atendidas: int, no_atendidas: int}>
     */
    public function resumenCalendarioPorDia(?string $prioridad, string $start, string $end): array
    {
        $params = [
            'start' => substr($start, 0, 10),
            'end' => substr($end, 0, 10),
        ];
        $filtroPrioridad = '';

        if ($prioridad !== null && $prioridad !== '') {
            $filtroPrioridad = ' AND prioridad = :prioridad';
            $params['prioridad'] = $prioridad;
        }

        $sql = "
            SELECT DATE(created_at) AS dia,
                SUM(CASE WHEN estado = 'nueva' THEN 1 ELSE 0 END) AS recibidas,
                SUM(CASE WHEN estado IN ('contactada','en_negociacion','propuesta_enviada','cerrada_ganada') THEN 1 ELSE 0 END) AS atendidas,
                SUM(CASE WHEN estado IN ('sin_respuesta','cerrada_perdida') THEN 1 ELSE 0 END) AS no_atendidas
            FROM solicitudes
            WHERE DATE(created_at) BETWEEN :start AND :end
            {$filtroPrioridad}
            GROUP BY DATE(created_at)
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        $resumen = [];
        foreach ($stmt->fetchAll() as $row) {
            $resumen[$row['dia']] = [
                'recibidas' => (int) $row['recibidas'],
                'atendidas' => (int) $row['atendidas'],
                'no_atendidas' => (int) $row['no_atendidas'],
            ];
        }

        return $resumen;
    }

    /**
     * Reporte detallado al seleccionar un día del calendario.
     *
     * @return array<string, mixed>
     */
    public function reporteDelDia(string $fecha, ?string $prioridad = null): array
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
            throw new InvalidArgumentException('Fecha inválida.');
        }

        $params = ['fecha' => $fecha];
        $filtroPrioridad = '';

        if ($prioridad !== null && $prioridad !== '') {
            $filtroPrioridad = ' AND prioridad = :prioridad';
            $params['prioridad'] = $prioridad;
        }

        $stmt = $this->pdo->prepare(
            "SELECT * FROM solicitudes WHERE DATE(created_at) = :fecha {$filtroPrioridad} ORDER BY created_at ASC"
        );
        $stmt->execute($params);
        $filas = $stmt->fetchAll();

        $etiquetasEstado = self::etiquetasEstado();
        $etiquetasPrioridad = self::etiquetasPrioridad();

        $bloques = [
            'recibidas' => [],
            'atendidas' => [],
            'por_atender' => [],
        ];

        foreach ($filas as $row) {
            $item = $this->formatearSolicitudReporte($row, $etiquetasEstado, $etiquetasPrioridad);
            $categoria = self::categoriaEstado($row['estado']);

            if ($categoria === 'recibida') {
                $bloques['recibidas'][] = $item;
                $bloques['por_atender'][] = $item;
            } elseif ($categoria === 'atendida') {
                $item['respuestas'] = $this->interaccionesRespuesta((int) $row['id']);
                $bloques['atendidas'][] = $item;
            } else {
                $bloques['por_atender'][] = $item;
            }
        }

        return [
            'fecha' => $fecha,
            'fecha_label' => date('d/m/Y', strtotime($fecha)),
            'totales' => [
                'recibidas' => count($bloques['recibidas']),
                'atendidas' => count($bloques['atendidas']),
                'por_atender' => count($bloques['por_atender']),
            ],
            'bloques' => $bloques,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function interaccionesRespuesta(int $solicitudId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, tipo, canal, asunto, mensaje, resultado, realizado_por, created_at
             FROM interacciones
             WHERE solicitud_id = :id AND tipo != 'respuesta_inicial'
             ORDER BY created_at ASC"
        );
        $stmt->execute(['id' => $solicitudId]);

        return array_map(static function (array $row) {
            return [
                'id' => (int) $row['id'],
                'tipo' => $row['tipo'],
                'canal' => $row['canal'],
                'asunto' => $row['asunto'],
                'mensaje' => $row['mensaje'],
                'resultado' => $row['resultado'],
                'realizado_por' => $row['realizado_por'],
                'created_at' => $row['created_at'],
            ];
        }, $stmt->fetchAll());
    }

    /** @param array<string, string> $etiquetasEstado */
    /** @param array<string, string> $etiquetasPrioridad */
    private function formatearSolicitudReporte(array $row, array $etiquetasEstado, array $etiquetasPrioridad): array
    {
        $registro = null;
        $interacciones = $this->listarInteracciones((int) $row['id']);
        foreach ($interacciones as $inter) {
            if ($inter['tipo'] === 'respuesta_inicial') {
                $registro = [
                    'asunto' => $inter['asunto'],
                    'mensaje' => $inter['mensaje'],
                    'created_at' => $inter['created_at'],
                ];
                break;
            }
        }

        return [
            'id' => (int) $row['id'],
            'codigo' => $row['codigo'],
            'nombre_empresa' => $row['nombre_empresa'],
            'nombre_contacto' => $row['nombre_contacto'],
            'telefono' => $row['telefono'],
            'correo' => $row['correo'],
            'tamano_nomina_label' => $row['tamano_nomina_label'],
            'comentarios' => $row['comentarios'],
            'estado' => $row['estado'],
            'estado_label' => $etiquetasEstado[$row['estado']] ?? $row['estado'],
            'prioridad' => $row['prioridad'],
            'prioridad_label' => $etiquetasPrioridad[$row['prioridad']] ?? $row['prioridad'],
            'created_at' => $row['created_at'],
            'proximo_seguimiento' => $row['proximo_seguimiento'],
            'registro_recepcion' => $registro,
        ];
    }

    private function construirRegistroRecepcion(string $codigo, array $data, string $nominaLabel, ?string $estadoNombre = null): string
    {
        $comentarios = trim((string) ($data['comentariosAdicionales'] ?? ''));
        $lineas = [
            '═══ REGISTRO DE SOLICITUD ═══',
            '',
            'Código: ' . $codigo,
            'Fecha de recepción: ' . date('d/m/Y H:i'),
            'Origen: Formulario web',
            '',
            '── DATOS DE LA EMPRESA ──',
            'Empresa: ' . trim($data['nombreEmpresa'] ?? ''),
            'Contacto: ' . trim($data['contacto'] ?? ''),
            'Teléfono: ' . trim($data['telefono'] ?? ''),
            'Correo: ' . trim($data['correo'] ?? ''),
            'Tamaño de nómina: ' . $nominaLabel,
            'Estado / región: ' . ($estadoNombre ?: 'No especificado'),
            '',
            '── REQUERIMIENTO ──',
            $comentarios !== '' ? $comentarios : '(Sin comentarios adicionales — solicita cotización de servicios corporativos LOPCYMAT)',
            '',
            '── ESTADO INICIAL ──',
            'Recibida — Pendiente de contacto inicial (plazo: 24 horas).',
        ];

        return implode("\n", $lineas);
    }
}
