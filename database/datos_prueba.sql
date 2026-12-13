SET NAMES utf8mb4;
USE fintrack;

DELETE FROM usuarios WHERE username IN ('demo', 'ana', 'carlos');

INSERT INTO usuarios (username, nombre, email, password_hash, rol, idioma, fecha_registro) VALUES
('demo',   'Daniela Morales', 'demo@fintrack.local',
 '$2y$10$WQO0nvI23LwZIQcAPQEKxOrogmqLiPaE6Ie.e3NpB5AjdgMl5/pz.', 'usuario', 'es', DATE_SUB(NOW(), INTERVAL 6 MONTH)),
('ana',    'Ana Gómez',       'ana@fintrack.local',
 '$2y$10$WQO0nvI23LwZIQcAPQEKxOrogmqLiPaE6Ie.e3NpB5AjdgMl5/pz.', 'usuario', 'en', DATE_SUB(NOW(), INTERVAL 3 MONTH)),
('carlos', 'Carlos Rivera',   'carlos@fintrack.local',
 '$2y$10$WQO0nvI23LwZIQcAPQEKxOrogmqLiPaE6Ie.e3NpB5AjdgMl5/pz.', 'usuario', 'es', NOW());

SET @demo = (SELECT id_usuario FROM usuarios WHERE username = 'demo');
SET @ana  = (SELECT id_usuario FROM usuarios WHERE username = 'ana');

INSERT INTO categorias (id_usuario, clave, nombre, tipo, color) VALUES
(@demo, NULL, 'Mascotas', 'gasto', '#c2410c');
SET @mascotas = LAST_INSERT_ID();

DROP TEMPORARY TABLE IF EXISTS plantilla_mes;
CREATE TEMPORARY TABLE plantilla_mes (
    tipo        ENUM('ingreso', 'gasto') NOT NULL,
    clave       VARCHAR(30) NOT NULL,
    descripcion VARCHAR(255) NOT NULL,
    monto       DECIMAL(12,2) NOT NULL,
    dia         TINYINT NOT NULL,
    fijo        TINYINT NOT NULL DEFAULT 0
);

INSERT INTO plantilla_mes (tipo, clave, descripcion, monto, dia, fijo) VALUES
('ingreso', 'salary',        'Salario - primera quincena',  925.00, 10, 1),
('ingreso', 'salary',        'Salario - segunda quincena',  925.00, 25, 1),
('ingreso', 'freelance',     'Diseño de página web',        280.00,  3, 0),
('ingreso', 'investments',   'Intereses cuenta de ahorro',   18.50, 27, 0),
('gasto',   'housing',       'Alquiler del apartamento',    450.00,  2, 1),
('gasto',   'utilities',     'Electricidad',                 68.00,  8, 0),
('gasto',   'utilities',     'Internet y teléfono',          45.00, 10, 1),
('gasto',   'utilities',     'Agua',                         14.00, 12, 0),
('gasto',   'education',     'Curso en línea de inglés',     39.99,  6, 1),
('gasto',   'entertainment', 'Suscripción de streaming',     12.99,  4, 1),
('gasto',   'food',          'Supermercado',                 96.40,  5, 0),
('gasto',   'food',          'Supermercado',                 82.15, 13, 0),
('gasto',   'food',          'Almuerzo con compañeros',      18.75, 17, 0),
('gasto',   'food',          'Supermercado',                104.30, 23, 0),
('gasto',   'transport',     'Combustible',                  40.00,  7, 0),
('gasto',   'transport',     'Combustible',                  38.00, 21, 0),
('gasto',   'transport',     'Taxi / app de transporte',      9.50, 25, 0),
('gasto',   'health',        'Farmacia',                     22.80, 11, 0),
('gasto',   'entertainment', 'Cine',                         16.00, 19, 0),
('gasto',   'shopping',      'Ropa',                         54.90, 24, 0),
('gasto',   'other_expense', 'Regalo de cumpleaños',         25.00, 26, 0);

DROP PROCEDURE IF EXISTS sp_demo_cargar_mes;
DELIMITER $$
CREATE PROCEDURE sp_demo_cargar_mes(IN p_uid INT UNSIGNED, IN p_meses_atras INT, IN p_factor DECIMAL(5,2))
BEGIN
    DECLARE v_inicio DATE DEFAULT DATE_SUB(DATE_FORMAT(CURDATE(), '%Y-%m-01'), INTERVAL p_meses_atras MONTH);

    INSERT INTO ingresos (id_usuario, id_categoria, descripcion, monto, fecha)
    SELECT p_uid, c.id_categoria, p.descripcion,
           IF(p.fijo, p.monto, ROUND(p.monto * p_factor * (0.92 + ((p.dia + p_meses_atras) MOD 5) * 0.04), 2)),
           DATE_ADD(v_inicio, INTERVAL p.dia - 1 DAY)
      FROM plantilla_mes p
      JOIN categorias c ON c.clave = p.clave AND c.id_usuario IS NULL
     WHERE p.tipo = 'ingreso'
       AND DATE_ADD(v_inicio, INTERVAL p.dia - 1 DAY) <= CURDATE()
       AND NOT (p.clave = 'freelance' AND p_meses_atras MOD 2 = 1);

    INSERT INTO gastos (id_usuario, id_categoria, descripcion, monto, fecha)
    SELECT p_uid, c.id_categoria, p.descripcion,
           IF(p.fijo, p.monto, ROUND(p.monto * p_factor * (0.92 + ((p.dia + p_meses_atras) MOD 5) * 0.04), 2)),
           DATE_ADD(v_inicio, INTERVAL p.dia - 1 DAY)
      FROM plantilla_mes p
      JOIN categorias c ON c.clave = p.clave AND c.id_usuario IS NULL
     WHERE p.tipo = 'gasto'
       AND DATE_ADD(v_inicio, INTERVAL p.dia - 1 DAY) <= CURDATE();
END$$
DELIMITER ;

CALL sp_demo_cargar_mes(@demo, 5, 0.95);
CALL sp_demo_cargar_mes(@demo, 4, 1.00);
CALL sp_demo_cargar_mes(@demo, 3, 1.08);
CALL sp_demo_cargar_mes(@demo, 2, 0.97);
CALL sp_demo_cargar_mes(@demo, 1, 1.12);
CALL sp_demo_cargar_mes(@demo, 0, 1.00);

SET @mes_actual   = DATE_FORMAT(CURDATE(), '%Y-%m-01');
SET @mes_anterior = DATE_SUB(@mes_actual, INTERVAL 1 MONTH);

INSERT INTO gastos (id_usuario, id_categoria, descripcion, monto, fecha) VALUES
(@demo, (SELECT id_categoria FROM categorias WHERE clave = 'entertainment'), 'Entradas para concierto', 55.00, @mes_actual),
(@demo, @mascotas, 'Alimento para mascota', 32.50, @mes_actual),
(@demo, @mascotas, 'Veterinario',           45.00, DATE_ADD(@mes_anterior, INTERVAL 9 DAY)),
(@demo, @mascotas, 'Alimento para mascota', 31.90, DATE_ADD(@mes_anterior, INTERVAL 2 DAY)),
(@demo, NULL, 'Gasto sin categoría', 8.00, DATE_ADD(@mes_anterior, INTERVAL 14 DAY));

INSERT INTO ingresos (id_usuario, id_categoria, descripcion, monto, fecha) VALUES
(@demo, (SELECT id_categoria FROM categorias WHERE clave = 'gifts'), 'Regalo de cumpleaños de la familia', 100.00, DATE_ADD(@mes_anterior, INTERVAL 11 DAY));

INSERT INTO presupuestos (id_usuario, id_categoria, anio, mes, monto_limite)
SELECT @demo, c.id_categoria, YEAR(m.fecha), MONTH(m.fecha), l.limite
  FROM (SELECT @mes_actual AS fecha UNION ALL SELECT @mes_anterior) m
  JOIN (SELECT 'food' AS clave, 320.00 AS limite
        UNION ALL SELECT 'housing',       450.00
        UNION ALL SELECT 'transport',      95.00
        UNION ALL SELECT 'utilities',     140.00
        UNION ALL SELECT 'entertainment',  45.00
        UNION ALL SELECT 'shopping',       60.00) l
  JOIN categorias c ON c.clave = l.clave AND c.id_usuario IS NULL;

INSERT INTO presupuestos (id_usuario, id_categoria, anio, mes, monto_limite) VALUES
(@demo, @mascotas, YEAR(@mes_actual), MONTH(@mes_actual), 70.00);

INSERT INTO metas_ahorro (id_usuario, nombre, monto_objetivo, fecha_limite) VALUES
(@demo, 'Fondo de emergencia', 3000.00, DATE_ADD(@mes_actual, INTERVAL 8 MONTH));
SET @meta_fondo = LAST_INSERT_ID();

INSERT INTO metas_ahorro (id_usuario, nombre, monto_objetivo, fecha_limite) VALUES
(@demo, 'Laptop nueva', 1200.00, DATE_ADD(@mes_actual, INTERVAL 3 MONTH));
SET @meta_laptop = LAST_INSERT_ID();

INSERT INTO metas_ahorro (id_usuario, nombre, monto_objetivo, fecha_limite) VALUES
(@demo, 'Viaje a Boquete', 600.00, DATE_SUB(@mes_actual, INTERVAL 1 DAY));
SET @meta_viaje = LAST_INSERT_ID();

INSERT INTO aportaciones_ahorro (id_meta, monto, fecha, nota) VALUES
(@meta_fondo,  150.00, DATE_ADD(DATE_SUB(@mes_actual, INTERVAL 5 MONTH), INTERVAL 15 DAY), 'Primer aporte'),
(@meta_fondo,  150.00, DATE_ADD(DATE_SUB(@mes_actual, INTERVAL 4 MONTH), INTERVAL 15 DAY), NULL),
(@meta_fondo,  200.00, DATE_ADD(DATE_SUB(@mes_actual, INTERVAL 3 MONTH), INTERVAL 15 DAY), 'Aporte extra'),
(@meta_fondo,  150.00, DATE_ADD(DATE_SUB(@mes_actual, INTERVAL 2 MONTH), INTERVAL 15 DAY), NULL),
(@meta_fondo,  150.00, DATE_ADD(@mes_anterior, INTERVAL 15 DAY), NULL),
(@meta_laptop, 100.00, DATE_ADD(DATE_SUB(@mes_actual, INTERVAL 3 MONTH), INTERVAL 28 DAY), NULL),
(@meta_laptop, 120.00, DATE_ADD(DATE_SUB(@mes_actual, INTERVAL 2 MONTH), INTERVAL 27 DAY), NULL),
(@meta_laptop, 100.00, DATE_ADD(@mes_anterior, INTERVAL 27 DAY), NULL),
(@meta_laptop,  80.00, LEAST(DATE_ADD(@mes_actual, INTERVAL 4 DAY), CURDATE()), 'Ahorro de la semana'),
(@meta_viaje,  200.00, DATE_ADD(DATE_SUB(@mes_actual, INTERVAL 5 MONTH), INTERVAL 27 DAY), NULL),
(@meta_viaje,  200.00, DATE_ADD(DATE_SUB(@mes_actual, INTERVAL 4 MONTH), INTERVAL 27 DAY), NULL),
(@meta_viaje,  200.00, DATE_ADD(DATE_SUB(@mes_actual, INTERVAL 3 MONTH), INTERVAL 27 DAY), 'Meta cumplida');

CALL sp_demo_cargar_mes(@ana, 2, 0.80);
CALL sp_demo_cargar_mes(@ana, 1, 0.85);
CALL sp_demo_cargar_mes(@ana, 0, 0.90);

INSERT INTO presupuestos (id_usuario, id_categoria, anio, mes, monto_limite)
SELECT @ana, id_categoria, YEAR(@mes_actual), MONTH(@mes_actual), 250.00
  FROM categorias WHERE clave = 'food' AND id_usuario IS NULL;

INSERT INTO metas_ahorro (id_usuario, nombre, monto_objetivo, fecha_limite) VALUES
(@ana, 'Bicicleta', 450.00, DATE_ADD(@mes_actual, INTERVAL 4 MONTH));
INSERT INTO aportaciones_ahorro (id_meta, monto, fecha, nota) VALUES
(LAST_INSERT_ID(), 90.00, DATE_ADD(@mes_anterior, INTERVAL 20 DAY), NULL);

DROP PROCEDURE IF EXISTS sp_demo_cargar_mes;
DROP TEMPORARY TABLE IF EXISTS plantilla_mes;

SELECT u.username AS usuario,
       (SELECT COUNT(*) FROM ingresos i WHERE i.id_usuario = u.id_usuario) AS ingresos,
       (SELECT COUNT(*) FROM gastos g   WHERE g.id_usuario = u.id_usuario) AS gastos,
       (SELECT COUNT(*) FROM presupuestos p WHERE p.id_usuario = u.id_usuario) AS presupuestos,
       (SELECT COUNT(*) FROM metas_ahorro m WHERE m.id_usuario = u.id_usuario) AS metas
  FROM usuarios u
 WHERE u.username IN ('demo', 'ana', 'carlos');
