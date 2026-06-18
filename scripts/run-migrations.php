<?php
$c = require __DIR__ . '/../config/config.php';
$pdo = new PDO(
    'mysql:host=' . $c['db']['host'] . ';dbname=' . $c['db']['name'] . ';charset=utf8mb4',
    $c['db']['user'],
    $c['db']['pass'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$steps = [
    "CREATE TABLE IF NOT EXISTS usuarios (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        nombre VARCHAR(150) NOT NULL,
        email VARCHAR(150) NOT NULL,
        telefono VARCHAR(40) NULL,
        rol ENUM('admin_general', 'admin_regional') NOT NULL DEFAULT 'admin_regional',
        estado_id INT NULL,
        telegram_chat_id VARCHAR(50) NULL,
        notif_email TINYINT(1) NOT NULL DEFAULT 1,
        notif_telegram TINYINT(1) NOT NULL DEFAULT 1,
        notif_push TINYINT(1) NOT NULL DEFAULT 1,
        activo TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_usuarios_rol (rol),
        INDEX idx_usuarios_activo (activo),
        INDEX idx_usuarios_estado_id (estado_id)
    ) ENGINE=InnoDB",
    "CREATE TABLE IF NOT EXISTS push_subscriptions (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        usuario_id INT UNSIGNED NOT NULL,
        endpoint VARCHAR(500) NOT NULL,
        p256dh VARCHAR(255) NOT NULL,
        auth VARCHAR(255) NOT NULL,
        user_agent VARCHAR(255) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_push_endpoint (endpoint(191)),
        INDEX idx_push_usuario (usuario_id),
        CONSTRAINT fk_push_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
    ) ENGINE=InnoDB",
    "CREATE TABLE IF NOT EXISTS solicitud_recordatorios (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        solicitud_id INT UNSIGNED NOT NULL,
        usuario_id INT UNSIGNED NOT NULL,
        tipo ENUM('nueva_solicitud', 'pendiente_respuesta', 'asignacion') NOT NULL,
        enviado_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_recordatorio_busqueda (solicitud_id, tipo, usuario_id, enviado_at),
        CONSTRAINT fk_recordatorio_solicitud FOREIGN KEY (solicitud_id) REFERENCES solicitudes(id) ON DELETE CASCADE,
        CONSTRAINT fk_recordatorio_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
    ) ENGINE=InnoDB",
    "ALTER TABLE solicitudes ADD COLUMN asignado_usuario_id INT UNSIGNED NULL AFTER asignado_a",
    "ALTER TABLE solicitudes ADD COLUMN estado_id INT NULL AFTER comentarios",
    "ALTER TABLE solicitudes ADD INDEX idx_asignado_usuario (asignado_usuario_id)",
    "ALTER TABLE solicitudes ADD INDEX idx_solicitud_estado_id (estado_id)",
    "ALTER TABLE solicitudes ADD CONSTRAINT fk_solicitud_asignado FOREIGN KEY (asignado_usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL",
    "ALTER TABLE solicitudes ADD CONSTRAINT fk_solicitud_estado FOREIGN KEY (estado_id) REFERENCES estados(id) ON DELETE SET NULL",
    "ALTER TABLE usuarios ADD CONSTRAINT fk_usuario_estado FOREIGN KEY (estado_id) REFERENCES estados(id) ON DELETE SET NULL",
];

foreach ($steps as $sql) {
    try {
        $pdo->exec($sql);
        echo "OK\n";
    } catch (PDOException $e) {
        echo 'SKIP/ERR: ' . $e->getMessage() . "\n";
    }
}
