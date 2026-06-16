-- Base de datos: dominoled_crm
-- Ejecutar desde phpMyAdmin o: mysql -u root < database/schema.sql

CREATE DATABASE IF NOT EXISTS dominoled_crm
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE dominoled_crm;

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
