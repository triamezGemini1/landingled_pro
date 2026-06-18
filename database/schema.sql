-- Base de datos: dominoled_crm
-- Ejecutar desde phpMyAdmin o: mysql -u root < database/schema.sql

CREATE DATABASE IF NOT EXISTS dominoled_crm
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE dominoled_crm;

-- Tabla geografica (estados de Venezuela)
CREATE TABLE IF NOT EXISTS estados (
    id      INT NOT NULL PRIMARY KEY,
    nombre  VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS solicitudes (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo              VARCHAR(20) NOT NULL UNIQUE,
    nombre_empresa      VARCHAR(200) NOT NULL,
    nombre_contacto     VARCHAR(200) NOT NULL,
    tamano_nomina       TINYINT UNSIGNED NOT NULL COMMENT '1=<50, 2=50-150, 3=>150',
    tamano_nomina_label VARCHAR(80) NOT NULL,
    telefono            VARCHAR(40) NOT NULL,
    correo              VARCHAR(150) NOT NULL,
    comentarios         TEXT NULL,
    estado_id           INT NULL,
    estado              ENUM(
        'nueva',
        'contactada',
        'en_negociacion',
        'propuesta_enviada',
        'cerrada_ganada',
        'cerrada_perdida',
        'sin_respuesta'
    ) NOT NULL DEFAULT 'nueva',
    prioridad           ENUM('baja', 'media', 'alta', 'urgente') NOT NULL DEFAULT 'media',
    asignado_a          VARCHAR(100) NULL,
    asignado_usuario_id INT UNSIGNED NULL,
    proximo_seguimiento DATETIME NULL,
    origen              VARCHAR(50) NOT NULL DEFAULT 'web_form',
    ip_origen           VARCHAR(45) NULL,
    user_agent          VARCHAR(500) NULL,
    email_notificado    TINYINT(1) NOT NULL DEFAULT 0,
    email_error         TEXT NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_estado (estado),
    INDEX idx_prioridad (prioridad),
    INDEX idx_proximo_seguimiento (proximo_seguimiento),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS interacciones (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    solicitud_id        INT UNSIGNED NOT NULL,
    tipo                ENUM(
        'respuesta_inicial',
        'llamada',
        'email',
        'whatsapp',
        'reunion',
        'nota_interna',
        'propuesta',
        'cierre',
        'cambio_estado'
    ) NOT NULL,
    canal               ENUM('email', 'telefono', 'whatsapp', 'presencial', 'sistema') NOT NULL DEFAULT 'sistema',
    asunto              VARCHAR(200) NULL,
    mensaje             TEXT NOT NULL,
    resultado           ENUM('pendiente', 'positivo', 'neutral', 'negativo', 'sin_respuesta') NOT NULL DEFAULT 'pendiente',
    proxima_accion      VARCHAR(255) NULL,
    fecha_proxima_accion DATETIME NULL,
    realizado_por       VARCHAR(100) NOT NULL DEFAULT 'sistema',
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_interacciones_solicitud
        FOREIGN KEY (solicitud_id) REFERENCES solicitudes(id)
        ON DELETE CASCADE,
    INDEX idx_solicitud_id (solicitud_id),
    INDEX idx_tipo (tipo),
    INDEX idx_fecha_proxima (fecha_proxima_accion)
) ENGINE=InnoDB;

-- Usuarios operadores (admin general y regional)
CREATE TABLE IF NOT EXISTS usuarios (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username            VARCHAR(50) NOT NULL UNIQUE,
    password_hash       VARCHAR(255) NOT NULL,
    nombre              VARCHAR(150) NOT NULL,
    email               VARCHAR(150) NOT NULL,
    telefono            VARCHAR(40) NULL,
    rol                 ENUM('admin_general', 'admin_regional') NOT NULL DEFAULT 'admin_regional',
    estado_id           INT NULL,
    telegram_chat_id    VARCHAR(50) NULL,
    notif_email         TINYINT(1) NOT NULL DEFAULT 1,
    notif_telegram      TINYINT(1) NOT NULL DEFAULT 1,
    notif_push          TINYINT(1) NOT NULL DEFAULT 1,
    activo              TINYINT(1) NOT NULL DEFAULT 1,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_usuarios_rol (rol),
    INDEX idx_usuarios_activo (activo)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS push_subscriptions (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id      INT UNSIGNED NOT NULL,
    endpoint        VARCHAR(500) NOT NULL,
    p256dh          VARCHAR(255) NOT NULL,
    auth            VARCHAR(255) NOT NULL,
    user_agent      VARCHAR(255) NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_push_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    UNIQUE KEY uq_push_endpoint (endpoint(191)),
    INDEX idx_push_usuario (usuario_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS solicitud_recordatorios (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    solicitud_id    INT UNSIGNED NOT NULL,
    usuario_id      INT UNSIGNED NOT NULL,
    tipo            ENUM('nueva_solicitud', 'pendiente_respuesta', 'asignacion') NOT NULL,
    enviado_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_recordatorio_solicitud FOREIGN KEY (solicitud_id) REFERENCES solicitudes(id) ON DELETE CASCADE,
    CONSTRAINT fk_recordatorio_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_recordatorio_busqueda (solicitud_id, tipo, usuario_id, enviado_at)
) ENGINE=InnoDB;

-- Inventario de elementos para eventos de dominó
CREATE TABLE IF NOT EXISTS inventario_evento (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo          VARCHAR(30) NOT NULL UNIQUE,
    descripcion     VARCHAR(255) NOT NULL,
    caracteristicas TEXT NULL,
    costo           DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    precio_venta    DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    proveedor       VARCHAR(150) NULL,
    imagen_1        VARCHAR(255) NULL COMMENT 'Ruta relativa imagen principal',
    imagen_2        VARCHAR(255) NULL COMMENT 'Ruta relativa imagen secundaria',
    activo          TINYINT(1) NOT NULL DEFAULT 1,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_inventario_activo (activo),
    INDEX idx_inventario_proveedor (proveedor)
) ENGINE=InnoDB;

-- Presupuestos de eventos
CREATE TABLE IF NOT EXISTS presupuestos (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo           VARCHAR(20) NOT NULL UNIQUE,
    solicitud_id     INT UNSIGNED NULL,
    titulo           VARCHAR(200) NOT NULL,
    cliente_empresa  VARCHAR(200) NOT NULL,
    cliente_contacto VARCHAR(200) NULL,
    estado           ENUM('borrador', 'enviado', 'aprobado', 'rechazado', 'vencido') NOT NULL DEFAULT 'borrador',
    notas            TEXT NULL,
    subtotal         DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    total            DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    vigencia_hasta   DATE NULL,
    elaborado_por    VARCHAR(100) NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_presupuestos_solicitud
        FOREIGN KEY (solicitud_id) REFERENCES solicitudes(id)
        ON DELETE SET NULL,
    INDEX idx_presupuesto_estado (estado),
    INDEX idx_presupuesto_solicitud (solicitud_id)
) ENGINE=InnoDB;

-- Líneas de presupuesto (ítems)
CREATE TABLE IF NOT EXISTS presupuesto_items (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    presupuesto_id   INT UNSIGNED NOT NULL,
    inventario_id    INT UNSIGNED NULL,
    item_descripcion VARCHAR(255) NOT NULL,
    caracteristicas  TEXT NULL,
    cantidad         DECIMAL(10, 2) NOT NULL DEFAULT 1.00,
    precio           DECIMAL(12, 2) NOT NULL DEFAULT 0.00 COMMENT 'Precio unitario de venta',
    costo_unitario   DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    monto            DECIMAL(12, 2) NOT NULL DEFAULT 0.00 COMMENT 'cantidad * precio',
    orden            SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_presupuesto_items_presupuesto
        FOREIGN KEY (presupuesto_id) REFERENCES presupuestos(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_presupuesto_items_inventario
        FOREIGN KEY (inventario_id) REFERENCES inventario_evento(id)
        ON DELETE SET NULL,
    INDEX idx_presupuesto_items_presupuesto (presupuesto_id)
) ENGINE=InnoDB;
