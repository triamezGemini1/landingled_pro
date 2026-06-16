<?php

class PresupuestoService
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** @return array<string, string> */
    public static function etiquetasEstado(): array
    {
        return [
            'borrador' => 'Borrador',
            'enviado' => 'Enviado',
            'aprobado' => 'Aprobado',
            'rechazado' => 'Rechazado',
            'vencido' => 'Vencido',
        ];
    }

    public function generarCodigo(): string
    {
        $year = date('Y');
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM presupuestos WHERE YEAR(created_at) = :year'
        );
        $stmt->execute(['year' => $year]);
        $count = (int) $stmt->fetchColumn() + 1;

        return sprintf('PRE-%s-%05d', $year, $count);
    }

    public function listar(): array
    {
        $sql = 'SELECT p.*, s.codigo AS solicitud_codigo
                FROM presupuestos p
                LEFT JOIN solicitudes s ON s.id = p.solicitud_id
                ORDER BY p.created_at DESC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, s.codigo AS solicitud_codigo, s.nombre_empresa AS solicitud_empresa
             FROM presupuestos p
             LEFT JOIN solicitudes s ON s.id = p.solicitud_id
             WHERE p.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function listarItems(int $presupuestoId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT pi.*, ie.codigo AS inventario_codigo
             FROM presupuesto_items pi
             LEFT JOIN inventario_evento ie ON ie.id = pi.inventario_id
             WHERE pi.presupuesto_id = :id
             ORDER BY pi.orden ASC, pi.id ASC'
        );
        $stmt->execute(['id' => $presupuestoId]);
        return $stmt->fetchAll();
    }

    public function obtenerCompleto(int $id): ?array
    {
        $presupuesto = $this->obtenerPorId($id);
        if (!$presupuesto) {
            return null;
        }
        $presupuesto['items'] = $this->listarItems($id);
        $etiquetas = self::etiquetasEstado();
        $presupuesto['estado_label'] = $etiquetas[$presupuesto['estado']] ?? $presupuesto['estado'];
        return $presupuesto;
    }

    /**
     * @param list<array<string, mixed>> $items
     */
    public function guardar(?int $id, array $cabecera, array $items, string $usuario): array
    {
        $titulo = trim((string) ($cabecera['titulo'] ?? ''));
        $clienteEmpresa = trim((string) ($cabecera['cliente_empresa'] ?? ''));
        if ($titulo === '' || $clienteEmpresa === '') {
            throw new InvalidArgumentException('Título y empresa del cliente son obligatorios.');
        }

        $estados = self::etiquetasEstado();
        $estado = (string) ($cabecera['estado'] ?? 'borrador');
        if (!isset($estados[$estado])) {
            $estado = 'borrador';
        }

        $solicitudId = !empty($cabecera['solicitud_id']) ? (int) $cabecera['solicitud_id'] : null;
        $clienteContacto = trim((string) ($cabecera['cliente_contacto'] ?? '')) ?: null;
        $notas = trim((string) ($cabecera['notas'] ?? '')) ?: null;
        $vigencia = !empty($cabecera['vigencia_hasta']) ? (string) $cabecera['vigencia_hasta'] : null;

        $lineas = $this->normalizarItems($items);
        $subtotal = array_sum(array_column($lineas, 'monto'));
        $total = $subtotal;

        $this->pdo->beginTransaction();
        try {
            if ($id) {
                $stmt = $this->pdo->prepare(
                    'UPDATE presupuestos SET
                        titulo = :titulo, cliente_empresa = :cliente_empresa, cliente_contacto = :cliente_contacto,
                        solicitud_id = :solicitud_id, estado = :estado, notas = :notas,
                        subtotal = :subtotal, total = :total, vigencia_hasta = :vigencia_hasta,
                        elaborado_por = :elaborado_por
                     WHERE id = :id'
                );
                $stmt->execute([
                    'titulo' => $titulo,
                    'cliente_empresa' => $clienteEmpresa,
                    'cliente_contacto' => $clienteContacto,
                    'solicitud_id' => $solicitudId,
                    'estado' => $estado,
                    'notas' => $notas,
                    'subtotal' => $this->decimal($subtotal),
                    'total' => $this->decimal($total),
                    'vigencia_hasta' => $vigencia,
                    'elaborado_por' => $usuario,
                    'id' => $id,
                ]);
                $this->pdo->prepare('DELETE FROM presupuesto_items WHERE presupuesto_id = :id')
                    ->execute(['id' => $id]);
                $presupuestoId = $id;
            } else {
                $codigo = $this->generarCodigo();
                $stmt = $this->pdo->prepare(
                    'INSERT INTO presupuestos (
                        codigo, titulo, cliente_empresa, cliente_contacto, solicitud_id,
                        estado, notas, subtotal, total, vigencia_hasta, elaborado_por
                    ) VALUES (
                        :codigo, :titulo, :cliente_empresa, :cliente_contacto, :solicitud_id,
                        :estado, :notas, :subtotal, :total, :vigencia_hasta, :elaborado_por
                    )'
                );
                $stmt->execute([
                    'codigo' => $codigo,
                    'titulo' => $titulo,
                    'cliente_empresa' => $clienteEmpresa,
                    'cliente_contacto' => $clienteContacto,
                    'solicitud_id' => $solicitudId,
                    'estado' => $estado,
                    'notas' => $notas,
                    'subtotal' => $this->decimal($subtotal),
                    'total' => $this->decimal($total),
                    'vigencia_hasta' => $vigencia,
                    'elaborado_por' => $usuario,
                ]);
                $presupuestoId = (int) $this->pdo->lastInsertId();
            }

            $ins = $this->pdo->prepare(
                'INSERT INTO presupuesto_items (
                    presupuesto_id, inventario_id, item_descripcion, caracteristicas,
                    cantidad, precio, costo_unitario, monto, orden
                ) VALUES (
                    :presupuesto_id, :inventario_id, :item_descripcion, :caracteristicas,
                    :cantidad, :precio, :costo_unitario, :monto, :orden
                )'
            );

            foreach ($lineas as $orden => $linea) {
                $ins->execute([
                    'presupuesto_id' => $presupuestoId,
                    'inventario_id' => $linea['inventario_id'],
                    'item_descripcion' => $linea['item_descripcion'],
                    'caracteristicas' => $linea['caracteristicas'],
                    'cantidad' => $linea['cantidad'],
                    'precio' => $linea['precio'],
                    'costo_unitario' => $linea['costo_unitario'],
                    'monto' => $linea['monto'],
                    'orden' => $orden + 1,
                ]);
            }

            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return $this->obtenerCompleto($presupuestoId);
    }

    public function eliminar(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM presupuestos WHERE id = :id');
        $stmt->execute(['id' => $id]);
        if ($stmt->rowCount() === 0) {
            throw new RuntimeException('Presupuesto no encontrado.');
        }
    }

    /** @return list<array<string, mixed>> */
    private function normalizarItems(array $items): array
    {
        $lineas = [];
        foreach ($items as $item) {
            $descripcion = trim((string) ($item['item_descripcion'] ?? $item['item'] ?? ''));
            if ($descripcion === '') {
                continue;
            }
            $cantidad = max(0.01, (float) ($item['cantidad'] ?? 1));
            $precio = (float) ($item['precio'] ?? 0);
            $costo = (float) ($item['costo_unitario'] ?? $item['costo'] ?? 0);
            $monto = round($cantidad * $precio, 2);

            $lineas[] = [
                'inventario_id' => !empty($item['inventario_id']) ? (int) $item['inventario_id'] : null,
                'item_descripcion' => $descripcion,
                'caracteristicas' => trim((string) ($item['caracteristicas'] ?? '')) ?: null,
                'cantidad' => $this->decimal($cantidad),
                'precio' => $this->decimal($precio),
                'costo_unitario' => $this->decimal($costo),
                'monto' => $this->decimal($monto),
            ];
        }

        if (!$lineas) {
            throw new InvalidArgumentException('Agrega al menos un ítem al presupuesto.');
        }

        return $lineas;
    }

    private function decimal($value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
