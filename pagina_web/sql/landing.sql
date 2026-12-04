-- ============================================================
--  Lubricantes Sapahaqueño · Tablas de la página pública
--  Ejecutar sobre la base de datos: tarjeta_control
--  Es seguro volver a ejecutarlo (usa IF NOT EXISTS / INSERT IGNORE).
-- ============================================================

CREATE TABLE IF NOT EXISTS productos_aceite (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre        VARCHAR(120) NOT NULL,
    marca         VARCHAR(80)  NOT NULL DEFAULT 'Lubricantes Sapahaqueño',
    tipo          ENUM('Sintético','Semisintético','Mineral','Alto kilometraje') NOT NULL DEFAULT 'Sintético',
    presentacion  VARCHAR(40)  NOT NULL,
    litros        DECIMAL(5,2) NOT NULL,
    precio        DECIMAL(10,2) NOT NULL,
    imagen        VARCHAR(200) NOT NULL DEFAULT '',
    destacado     TINYINT(1)   NOT NULL DEFAULT 0,
    activo        TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_activo_tipo (activo, tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mensajes_contacto (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre     VARCHAR(100) NOT NULL,
    telefono   VARCHAR(30)  NOT NULL,
    email      VARCHAR(120) NULL,
    servicio   VARCHAR(80)  NULL,
    mensaje    TEXT         NOT NULL,
    ip         VARCHAR(45)  NULL,
    creado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_creado (creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO productos_aceite
    (id, nombre, marca, tipo, presentacion, litros, precio, imagen, destacado, activo)
VALUES
    (1, 'Sintético 5W-30',        'Lubricantes Sapahaqueño', 'Sintético',        'Botella', 1.00,   90.00, 'img/landing/prod-botella.svg', 1, 1),
    (2, 'Sintético 5W-30',        'Lubricantes Sapahaqueño', 'Sintético',        'Galón',   4.00,  330.00, 'img/landing/prod-galon.svg',   1, 1),
    (3, 'Sintético 0W-20',        'Lubricantes Sapahaqueño', 'Sintético',        'Botella', 1.00,  105.00, 'img/landing/prod-botella.svg', 0, 1),
    (4, 'Semisintético 10W-40',   'Lubricantes Sapahaqueño', 'Semisintético',    'Galón',   4.00,  250.00, 'img/landing/prod-galon.svg',   1, 1),
    (5, 'Semisintético 15W-40',   'Lubricantes Sapahaqueño', 'Semisintético',    'Balde',   5.00,  300.00, 'img/landing/prod-balde.svg',   0, 1),
    (6, 'Mineral 20W-50',         'Lubricantes Sapahaqueño', 'Mineral',          'Galón',   4.00,  195.00, 'img/landing/prod-galon.svg',   0, 1),
    (7, 'Alto kilometraje 10W-40','Lubricantes Sapahaqueño', 'Alto kilometraje', 'Galón',   4.00,  270.00, 'img/landing/prod-galon.svg',   0, 1),
    (8, 'Flota diésel 15W-40',    'Lubricantes Sapahaqueño', 'Mineral',          'Bidón',  20.00, 1450.00, 'img/landing/prod-bidon.svg',   1, 1);
