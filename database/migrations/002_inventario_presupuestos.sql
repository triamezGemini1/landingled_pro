-- Migración: inventario y presupuestos
-- Ejecutar si ya tienes dominoled_crm creada: mysql -u root dominoled_crm < database/migrations/002_inventario_presupuestos.sql

USE dominoled_crm;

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

CREATE TABLE IF NOT EXISTS presupuesto_items (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    presupuesto_id   INT UNSIGNED NOT NULL,
    inventario_id    INT UNSIGNED NULL,
    item_descripcion VARCHAR(255) NOT NULL,
    caracteristicas  TEXT NULL,
    cantidad         DECIMAL(10, 2) NOT NULL DEFAULT 1.00,
    precio           DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    costo_unitario   DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    monto            DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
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
