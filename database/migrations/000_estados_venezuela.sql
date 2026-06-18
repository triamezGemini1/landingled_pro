-- Tabla geografica: estados de Venezuela
-- Ejecutar en la BD de produccion: laestaci2_dominoled_crm
-- phpMyAdmin: importar este archivo seleccionando la base correcta

CREATE TABLE IF NOT EXISTS estados (
    id      INT NOT NULL PRIMARY KEY,
    nombre  VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO estados (id, nombre) VALUES
(1, 'FALCON'),
(2, 'BOLIVAR'),
(3, 'PORTUGUESA'),
(4, 'MIRANDA'),
(5, 'ARAGUA'),
(6, 'ANZOATEGUI'),
(7, 'TRUJILLO'),
(8, 'CARABOBO'),
(9, 'TACHIRA'),
(10, 'SUCRE'),
(11, 'COJEDES'),
(12, 'DELTA AMACURO'),
(13, 'DISTRITO CAPITAL'),
(14, 'AMAZONAS'),
(15, 'MERIDA'),
(16, 'GUARICO'),
(17, 'LARA'),
(18, 'APURE'),
(19, 'LA GUAIRA'),
(20, 'BARINAS'),
(21, 'ZULIA'),
(23, 'MONAGAS'),
(24, 'YARACUY'),
(26, 'NUEVA ESPARTA');
