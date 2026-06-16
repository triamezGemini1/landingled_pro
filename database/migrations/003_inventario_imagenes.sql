-- Imágenes de referencia en inventario (1 o 2 por ítem)
-- Ejecutar una sola vez: mysql -u root dominoled_crm < database/migrations/003_inventario_imagenes.sql

USE dominoled_crm;

ALTER TABLE inventario_evento
    ADD COLUMN imagen_1 VARCHAR(255) NULL COMMENT 'Ruta relativa imagen principal' AFTER proveedor,
    ADD COLUMN imagen_2 VARCHAR(255) NULL COMMENT 'Ruta relativa imagen secundaria' AFTER imagen_1;
