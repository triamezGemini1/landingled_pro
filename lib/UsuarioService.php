<?php

declare(strict_types=1);

class UsuarioService
{
    /** @var PDO */
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** @return array<string, string> */
    public static function etiquetasRol(): array
    {
        return [
            'admin_general' => 'Administrador general',
            'admin_regional' => 'Administrador regional',
        ];
    }

    public function authenticate(string $username, string $password): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.*, e.nombre AS estado_nombre
             FROM usuarios u
             LEFT JOIN estados e ON e.id = u.estado_id
             WHERE u.username = :username AND u.activo = 1 LIMIT 1'
        );
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return null;
        }

        return $this->formatear($user);
    }

    public function obtenerPorId(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.*, e.nombre AS estado_nombre
             FROM usuarios u
             LEFT JOIN estados e ON e.id = u.estado_id
             WHERE u.id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->formatear($row) : null;
    }

    /** @return list<array<string, mixed>> */
    public function listar(bool $soloActivos = false): array
    {
        $sql = 'SELECT u.*, e.nombre AS estado_nombre FROM usuarios u LEFT JOIN estados e ON e.id = u.estado_id';
        if ($soloActivos) {
            $sql .= ' WHERE u.activo = 1';
        }
        $sql .= ' ORDER BY u.rol ASC, u.nombre ASC';

        $stmt = $this->pdo->query($sql);

        return array_map([$this, 'formatear'], $stmt->fetchAll());
    }

    /** @return list<array<string, mixed>> */
    public function listarOperadoresActivos(): array
    {
        $stmt = $this->pdo->query(
            'SELECT u.*, e.nombre AS estado_nombre
             FROM usuarios u
             LEFT JOIN estados e ON e.id = u.estado_id
             WHERE u.activo = 1
             ORDER BY u.nombre ASC'
        );

        return array_map([$this, 'formatear'], $stmt->fetchAll());
    }

    /** @return list<array<string, mixed>> */
    public function listarAdminGeneral(): array
    {
        $stmt = $this->pdo->query(
            "SELECT * FROM usuarios WHERE activo = 1 AND rol = 'admin_general'"
        );

        return array_map([$this, 'formatear'], $stmt->fetchAll());
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function crear(array $data): array
    {
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $nombre = trim((string) ($data['nombre'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $rol = (string) ($data['rol'] ?? 'admin_regional');

        $this->validarDatos($username, $password, $nombre, $email, $rol, true);

        $stmt = $this->pdo->prepare(
            'INSERT INTO usuarios (
                username, password_hash, nombre, email, telefono, rol, estado_id,
                telegram_chat_id, notif_email, notif_telegram, notif_push, activo
            ) VALUES (
                :username, :password_hash, :nombre, :email, :telefono, :rol, :estado_id,
                :telegram_chat_id, :notif_email, :notif_telegram, :notif_push, :activo
            )'
        );

        $estadoId = $this->normalizarEstadoId($data['estado_id'] ?? null, $rol);

        $stmt->execute([
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'nombre' => $nombre,
            'email' => $email,
            'telefono' => trim((string) ($data['telefono'] ?? '')) ?: null,
            'rol' => $rol,
            'estado_id' => $estadoId,
            'telegram_chat_id' => trim((string) ($data['telegram_chat_id'] ?? '')) ?: null,
            'notif_email' => !empty($data['notif_email']) ? 1 : 0,
            'notif_telegram' => !empty($data['notif_telegram']) ? 1 : 0,
            'notif_push' => !empty($data['notif_push']) ? 1 : 0,
            'activo' => !isset($data['activo']) || $data['activo'] ? 1 : 0,
        ]);

        $user = $this->obtenerPorId((int) $this->pdo->lastInsertId());
        if (!$user) {
            throw new RuntimeException('No se pudo crear el usuario.');
        }

        return $user;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function actualizar(int $id, array $data): array
    {
        $actual = $this->obtenerPorId($id);
        if (!$actual) {
            throw new RuntimeException('Usuario no encontrado.');
        }

        $username = trim((string) ($data['username'] ?? $actual['username']));
        $nombre = trim((string) ($data['nombre'] ?? $actual['nombre']));
        $email = trim((string) ($data['email'] ?? $actual['email']));
        $rol = (string) ($data['rol'] ?? $actual['rol']);
        $password = (string) ($data['password'] ?? '');

        $this->validarDatos($username, $password ?: 'placeholder1', $nombre, $email, $rol, false);

        $params = [
            'username' => $username,
            'nombre' => $nombre,
            'email' => $email,
            'telefono' => trim((string) ($data['telefono'] ?? $actual['telefono'] ?? '')) ?: null,
            'rol' => $rol,
            'estado_id' => $this->normalizarEstadoId($data['estado_id'] ?? $actual['estado_id'] ?? null, $rol),
            'telegram_chat_id' => trim((string) ($data['telegram_chat_id'] ?? $actual['telegram_chat_id'] ?? '')) ?: null,
            'notif_email' => !empty($data['notif_email']) ? 1 : 0,
            'notif_telegram' => !empty($data['notif_telegram']) ? 1 : 0,
            'notif_push' => !empty($data['notif_push']) ? 1 : 0,
            'activo' => !isset($data['activo']) ? (int) $actual['activo'] : ($data['activo'] ? 1 : 0),
            'id' => $id,
        ];

        $sql = 'UPDATE usuarios SET
            username = :username, nombre = :nombre, email = :email, telefono = :telefono,
            rol = :rol, estado_id = :estado_id, telegram_chat_id = :telegram_chat_id,
            notif_email = :notif_email, notif_telegram = :notif_telegram, notif_push = :notif_push,
            activo = :activo';

        if ($password !== '') {
            $sql .= ', password_hash = :password_hash';
            $params['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $sql .= ' WHERE id = :id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        $user = $this->obtenerPorId($id);
        if (!$user) {
            throw new RuntimeException('No se pudo actualizar el usuario.');
        }

        return $user;
    }

    public function eliminar(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM usuarios WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * Crea el admin inicial desde credenciales de config si no hay usuarios.
     *
     * @return array<string, mixed>|null
     */
    public function asegurarAdminDesdeConfig(array $configAdmin, string $emailFallback = ''): ?array
    {
        $count = (int) $this->pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
        if ($count > 0) {
            return null;
        }

        $username = trim((string) ($configAdmin['username'] ?? ''));
        $password = (string) ($configAdmin['password'] ?? '');
        if ($username === '' || $password === '') {
            return null;
        }

        $email = trim((string) ($configAdmin['email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = trim($emailFallback);
        }

        return $this->crear([
            'username' => $username,
            'password' => $password,
            'nombre' => 'Administrador general',
            'email' => $email,
            'rol' => 'admin_general',
            'notif_email' => 1,
            'notif_telegram' => 1,
            'notif_push' => 1,
            'activo' => 1,
        ]);
    }

    /**
     * @param array<string, mixed> $subscription
     */
    public function guardarPushSubscription(int $usuarioId, array $subscription): void
    {
        $keys = $subscription['keys'] ?? [];
        $endpoint = trim((string) ($subscription['endpoint'] ?? ''));
        $p256dh = trim((string) ($keys['p256dh'] ?? ''));
        $auth = trim((string) ($keys['auth'] ?? ''));

        if ($endpoint === '' || $p256dh === '' || $auth === '') {
            throw new InvalidArgumentException('Suscripción push inválida.');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO push_subscriptions (usuario_id, endpoint, p256dh, auth, user_agent)
             VALUES (:usuario_id, :endpoint, :p256dh, :auth, :user_agent)
             ON DUPLICATE KEY UPDATE
                usuario_id = VALUES(usuario_id),
                p256dh = VALUES(p256dh),
                auth = VALUES(auth),
                user_agent = VALUES(user_agent)'
        );

        $stmt->execute([
            'usuario_id' => $usuarioId,
            'endpoint' => $endpoint,
            'p256dh' => $p256dh,
            'auth' => $auth,
            'user_agent' => isset($_SERVER['HTTP_USER_AGENT'])
                ? substr((string) $_SERVER['HTTP_USER_AGENT'], 0, 255)
                : null,
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function listarPushSubscriptions(int $usuarioId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM push_subscriptions WHERE usuario_id = :id'
        );
        $stmt->execute(['id' => $usuarioId]);

        return $stmt->fetchAll();
    }

    /**
     * Operador regional activo con menos solicitudes abiertas en el estado indicado.
     */
    public function resolverOperadorPorEstado(int $estadoId): ?int
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.id
             FROM usuarios u
             LEFT JOIN solicitudes s ON s.asignado_usuario_id = u.id
                AND s.estado NOT IN ('cerrada_ganada', 'cerrada_perdida')
             WHERE u.rol = 'admin_regional'
               AND u.activo = 1
               AND u.estado_id = :estado_id
             GROUP BY u.id
             ORDER BY COUNT(s.id) ASC, u.id ASC
             LIMIT 1"
        );
        $stmt->execute(['estado_id' => $estadoId]);
        $id = $stmt->fetchColumn();

        return $id ? (int) $id : null;
    }

    /** @param array<string, mixed> $row */
    private function formatear(array $row): array
    {
        $estadoNombre = $row['estado_nombre'] ?? null;
        if ($estadoNombre === null && !empty($row['estado_id'])) {
            $estadoNombre = $this->nombreEstado((int) $row['estado_id']);
        }

        return [
            'id' => (int) $row['id'],
            'username' => $row['username'],
            'nombre' => $row['nombre'],
            'email' => $row['email'],
            'telefono' => $row['telefono'],
            'rol' => $row['rol'],
            'rol_label' => self::etiquetasRol()[$row['rol']] ?? $row['rol'],
            'estado_id' => isset($row['estado_id']) ? (int) $row['estado_id'] : null,
            'estado_nombre' => $estadoNombre,
            'telegram_chat_id' => $row['telegram_chat_id'],
            'notif_email' => (bool) $row['notif_email'],
            'notif_telegram' => (bool) $row['notif_telegram'],
            'notif_push' => (bool) $row['notif_push'],
            'activo' => (bool) $row['activo'],
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
    }

    private function validarDatos(
        string $username,
        string $password,
        string $nombre,
        string $email,
        string $rol,
        bool $esNuevo
    ): void {
        if ($username === '' || mb_strlen($username) < 3) {
            throw new InvalidArgumentException('El usuario debe tener al menos 3 caracteres.');
        }
        if ($esNuevo && mb_strlen($password) < 8) {
            throw new InvalidArgumentException('La contraseña debe tener al menos 8 caracteres.');
        }
        if ($nombre === '') {
            throw new InvalidArgumentException('El nombre es obligatorio.');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Correo electrónico inválido.');
        }
        if (!isset(self::etiquetasRol()[$rol])) {
            throw new InvalidArgumentException('Rol no válido.');
        }
    }

    /** @param mixed $estadoId */
    private function normalizarEstadoId($estadoId, string $rol): ?int
    {
        if ($rol === 'admin_general') {
            return null;
        }

        $id = (int) $estadoId;
        if ($id <= 0) {
            throw new InvalidArgumentException('El administrador regional debe tener un estado asignado.');
        }

        $stmt = $this->pdo->prepare('SELECT 1 FROM estados WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        if (!$stmt->fetchColumn()) {
            throw new InvalidArgumentException('Estado no válido.');
        }

        return $id;
    }

    private function nombreEstado(int $estadoId): ?string
    {
        $stmt = $this->pdo->prepare('SELECT nombre FROM estados WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $estadoId]);
        $nombre = $stmt->fetchColumn();

        return $nombre ? (string) $nombre : null;
    }
}
