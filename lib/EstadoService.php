<?php

declare(strict_types=1);

class EstadoService
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function tablaExiste(): bool
    {
        $stmt = $this->pdo->query("SHOW TABLES LIKE 'estados'");
        return (bool) $stmt->fetchColumn();
    }

    /** @return list<array{id: int, nombre: string}> */
    public function listar(): array
    {
        if (!$this->tablaExiste()) {
            throw new RuntimeException('La tabla estados no existe en la base de datos configurada.');
        }

        $stmt = $this->pdo->query('SELECT id, nombre FROM estados ORDER BY nombre ASC');
        $rows = $stmt->fetchAll();

        if (!$rows) {
            throw new RuntimeException('La tabla estados está vacía. Importe database/migrations/000_estados_venezuela.sql');
        }

        return array_map(static function (array $row): array {
            return [
                'id' => (int) $row['id'],
                'nombre' => $row['nombre'],
            ];
        }, $rows);
    }

    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, nombre FROM estados WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'nombre' => $row['nombre'],
        ];
    }

    public function existe(int $id): bool
    {
        if (!$this->tablaExiste()) {
            return false;
        }

        $stmt = $this->pdo->prepare('SELECT 1 FROM estados WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);

        return (bool) $stmt->fetchColumn();
    }
}
