<?php

class InventarioService
{
    private const MAX_IMAGE_BYTES = 3145728; // 3 MB
    private const ALLOWED_MIME = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    /** @var PDO */
    private $pdo;

    /** @var string */
    private $uploadDir;

    public function __construct(PDO $pdo, ?string $projectRoot = null)
    {
        $this->pdo = $pdo;
        $root = $projectRoot ?? dirname(__DIR__);
        $this->uploadDir = $root . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'inventario';
        $this->asegurarDirectorio();
    }

    public function listar(bool $soloActivos = false): array
    {
        $sql = 'SELECT * FROM inventario_evento';
        if ($soloActivos) {
            $sql .= ' WHERE activo = 1';
        }
        $sql .= ' ORDER BY descripcion ASC';

        return $this->pdo->query($sql)->fetchAll();
    }

    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM inventario_evento WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, mixed> $archivos $_FILES normalizado
     */
    public function guardar(?int $id, array $data, array $archivos = []): array
    {
        $codigo = trim((string) ($data['codigo'] ?? ''));
        $descripcion = trim((string) ($data['descripcion'] ?? ''));
        $caracteristicas = trim((string) ($data['caracteristicas'] ?? '')) ?: null;
        $costo = $this->decimal($data['costo'] ?? 0);
        $precioVenta = $this->decimal($data['precio_venta'] ?? 0);
        $proveedor = trim((string) ($data['proveedor'] ?? '')) ?: null;
        $activo = !empty($data['activo']) ? 1 : 0;

        if ($codigo === '' || $descripcion === '') {
            throw new InvalidArgumentException('Código y descripción son obligatorios.');
        }

        $existente = $id ? $this->obtenerPorId($id) : null;
        if ($id && !$existente) {
            throw new RuntimeException('Ítem no encontrado.');
        }

        $imagen1 = $existente['imagen_1'] ?? null;
        $imagen2 = $existente['imagen_2'] ?? null;

        if (!empty($data['quitar_imagen_1'])) {
            $this->eliminarArchivo($imagen1);
            $imagen1 = null;
        }
        if (!empty($data['quitar_imagen_2'])) {
            $this->eliminarArchivo($imagen2);
            $imagen2 = null;
        }

        if (!empty($archivos['imagen_1']) && ($archivos['imagen_1']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $this->eliminarArchivo($imagen1);
            $imagen1 = $this->procesarSubida($archivos['imagen_1'], $codigo, 1);
        }
        if (!empty($archivos['imagen_2']) && ($archivos['imagen_2']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $this->eliminarArchivo($imagen2);
            $imagen2 = $this->procesarSubida($archivos['imagen_2'], $codigo, 2);
        }

        if ($imagen1 === null && $imagen2 === null) {
            throw new InvalidArgumentException('Debes subir al menos una imagen de referencia (máximo dos).');
        }

        if ($id) {
            $stmt = $this->pdo->prepare(
                'UPDATE inventario_evento SET
                    codigo = :codigo, descripcion = :descripcion, caracteristicas = :caracteristicas,
                    costo = :costo, precio_venta = :precio_venta, proveedor = :proveedor,
                    imagen_1 = :imagen_1, imagen_2 = :imagen_2, activo = :activo
                 WHERE id = :id'
            );
            $stmt->execute([
                'codigo' => $codigo,
                'descripcion' => $descripcion,
                'caracteristicas' => $caracteristicas,
                'costo' => $costo,
                'precio_venta' => $precioVenta,
                'proveedor' => $proveedor,
                'imagen_1' => $imagen1,
                'imagen_2' => $imagen2,
                'activo' => $activo,
                'id' => $id,
            ]);
            return $this->obtenerPorId($id);
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO inventario_evento (
                codigo, descripcion, caracteristicas, costo, precio_venta, proveedor, imagen_1, imagen_2, activo
            ) VALUES (
                :codigo, :descripcion, :caracteristicas, :costo, :precio_venta, :proveedor, :imagen_1, :imagen_2, :activo
            )'
        );
        $stmt->execute([
            'codigo' => $codigo,
            'descripcion' => $descripcion,
            'caracteristicas' => $caracteristicas,
            'costo' => $costo,
            'precio_venta' => $precioVenta,
            'proveedor' => $proveedor,
            'imagen_1' => $imagen1,
            'imagen_2' => $imagen2,
            'activo' => $activo,
        ]);

        return $this->obtenerPorId((int) $this->pdo->lastInsertId());
    }

    public function eliminar(int $id): void
    {
        $item = $this->obtenerPorId($id);
        if (!$item) {
            throw new RuntimeException('Ítem no encontrado.');
        }

        $this->eliminarArchivo($item['imagen_1'] ?? null);
        $this->eliminarArchivo($item['imagen_2'] ?? null);

        $stmt = $this->pdo->prepare('DELETE FROM inventario_evento WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public static function urlImagen(?string $rutaRelativa, string $baseUrl): ?string
    {
        if (!$rutaRelativa) {
            return null;
        }
        return rtrim($baseUrl, '/') . '/' . ltrim($rutaRelativa, '/');
    }

    private function asegurarDirectorio(): void
    {
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }

  /** @param array<string, mixed> $file */
    private function procesarSubida(array $file, string $codigo, int $slot): string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Error al subir la imagen ' . $slot . '.');
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_IMAGE_BYTES) {
            throw new InvalidArgumentException('La imagen ' . $slot . ' supera el tamaño máximo (3 MB).');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset(self::ALLOWED_MIME[$mime])) {
            throw new InvalidArgumentException('Formato no permitido en imagen ' . $slot . '. Usa JPG, PNG, WEBP o GIF.');
        }

        $slug = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $codigo) ?: 'item';
        $nombre = sprintf('%s-%d-%s.%s', $slug, $slot, bin2hex(random_bytes(4)), self::ALLOWED_MIME[$mime]);
        $destino = $this->uploadDir . DIRECTORY_SEPARATOR . $nombre;

        if (!move_uploaded_file($file['tmp_name'], $destino)) {
            throw new RuntimeException('No se pudo guardar la imagen ' . $slot . '.');
        }

        return 'uploads/inventario/' . $nombre;
    }

    private function eliminarArchivo(?string $rutaRelativa): void
    {
        if (!$rutaRelativa) {
            return;
        }
        $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rutaRelativa);
        if (is_file($path)) {
            unlink($path);
        }
    }

    private function decimal($value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
