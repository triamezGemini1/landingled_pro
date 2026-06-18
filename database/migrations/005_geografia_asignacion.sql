-- Geografía: estado del solicitante y asignación automática por región
-- Requiere tabla `estados` (id, nombre) ya cargada
-- Ejecutar: mysql -u root dominoled_crm < database/migrations/005_geografia_asignacion.sql

USE dominoled_crm;

-- Ubicación del solicitante en cada solicitud
ALTER TABLE solicitudes
    ADD COLUMN estado_id INT NULL AFTER comentarios;

ALTER TABLE solicitudes
    ADD INDEX idx_solicitud_estado_id (estado_id);

ALTER TABLE solicitudes
    ADD CONSTRAINT fk_solicitud_estado
        FOREIGN KEY (estado_id) REFERENCES estados(id)
        ON DELETE SET NULL;

-- Operadores regionales vinculados a un estado (si usuarios ya existe con `region`, migrar a estado_id)
ALTER TABLE usuarios
    ADD COLUMN estado_id INT NULL AFTER rol;

ALTER TABLE usuarios
    ADD INDEX idx_usuarios_estado_id (estado_id);

ALTER TABLE usuarios
    ADD CONSTRAINT fk_usuario_estado
        FOREIGN KEY (estado_id) REFERENCES estados(id)
        ON DELETE SET NULL;
