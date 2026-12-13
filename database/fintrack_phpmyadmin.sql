SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

CREATE DATABASE IF NOT EXISTS `fintrack` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `fintrack`;

DELIMITER $$
DROP PROCEDURE IF EXISTS `sp_eliminar_usuario`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_eliminar_usuario` (IN `p_id_usuario` INT UNSIGNED, IN `p_id_admin` INT UNSIGNED)   BEGIN
  DELETE FROM usuarios
   WHERE id_usuario = p_id_usuario
     AND id_usuario <> p_id_admin
     AND rol <> 'admin';
  SELECT ROW_COUNT() AS filas;
END$$

DROP PROCEDURE IF EXISTS `sp_estado_presupuestos`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_estado_presupuestos` (IN `p_id_usuario` INT UNSIGNED, IN `p_anio` SMALLINT, IN `p_mes` TINYINT)   BEGIN
  SELECT
    p.id_presupuesto,
    p.id_categoria,
    c.clave,
    c.nombre,
    c.color,
    p.monto_limite,
    COALESCE(SUM(g.monto), 0)                  AS gastado,
    p.monto_limite - COALESCE(SUM(g.monto), 0) AS disponible,
    ROUND(COALESCE(SUM(g.monto), 0) * 100 / p.monto_limite, 1) AS porcentaje
  FROM presupuestos p
  JOIN categorias c ON c.id_categoria = p.id_categoria
  LEFT JOIN gastos g
         ON g.id_usuario = p.id_usuario
        AND g.id_categoria = p.id_categoria
        AND YEAR(g.fecha) = p.anio
        AND MONTH(g.fecha) = p.mes
  WHERE p.id_usuario = p_id_usuario AND p.anio = p_anio AND p.mes = p_mes
  GROUP BY p.id_presupuesto, p.id_categoria, c.clave, c.nombre, c.color, p.monto_limite
  ORDER BY porcentaje DESC;
END$$

DROP PROCEDURE IF EXISTS `sp_guardar_presupuesto`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_guardar_presupuesto` (IN `p_id_usuario` INT UNSIGNED, IN `p_id_categoria` INT UNSIGNED, IN `p_anio` SMALLINT, IN `p_mes` TINYINT, IN `p_limite` DECIMAL(12,2))   BEGIN
  INSERT INTO presupuestos (id_usuario, id_categoria, anio, mes, monto_limite)
  SELECT p_id_usuario, c.id_categoria, p_anio, p_mes, p_limite
  FROM categorias c
  WHERE c.id_categoria = p_id_categoria
    AND c.tipo = 'gasto'
    AND (c.id_usuario IS NULL OR c.id_usuario = p_id_usuario)
  ON DUPLICATE KEY UPDATE monto_limite = VALUES(monto_limite);
  SELECT ROW_COUNT() AS filas;
END$$

DROP PROCEDURE IF EXISTS `sp_registrar_aportacion`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_registrar_aportacion` (IN `p_id_usuario` INT UNSIGNED, IN `p_id_meta` INT UNSIGNED, IN `p_monto` DECIMAL(12,2), IN `p_fecha` DATE, IN `p_nota` VARCHAR(255))   BEGIN
  INSERT INTO aportaciones_ahorro (id_meta, monto, fecha, nota)
  SELECT m.id_meta, p_monto, p_fecha, p_nota
  FROM metas_ahorro m
  WHERE m.id_meta = p_id_meta AND m.id_usuario = p_id_usuario;
  SELECT ROW_COUNT() AS filas;
END$$

DROP PROCEDURE IF EXISTS `sp_registrar_gasto`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_registrar_gasto` (IN `p_id_usuario` INT UNSIGNED, IN `p_id_categoria` INT UNSIGNED, IN `p_descripcion` VARCHAR(255), IN `p_monto` DECIMAL(12,2), IN `p_fecha` DATE)   BEGIN
  INSERT INTO gastos (id_usuario, id_categoria, descripcion, monto, fecha)
  SELECT p_id_usuario, c.id_categoria, p_descripcion, p_monto, p_fecha
  FROM categorias c
  WHERE c.id_categoria = p_id_categoria
    AND c.tipo = 'gasto'
    AND (c.id_usuario IS NULL OR c.id_usuario = p_id_usuario);
  SELECT ROW_COUNT() AS filas;
END$$

DROP PROCEDURE IF EXISTS `sp_registrar_ingreso`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_registrar_ingreso` (IN `p_id_usuario` INT UNSIGNED, IN `p_id_categoria` INT UNSIGNED, IN `p_descripcion` VARCHAR(255), IN `p_monto` DECIMAL(12,2), IN `p_fecha` DATE)   BEGIN
  INSERT INTO ingresos (id_usuario, id_categoria, descripcion, monto, fecha)
  SELECT p_id_usuario, c.id_categoria, p_descripcion, p_monto, p_fecha
  FROM categorias c
  WHERE c.id_categoria = p_id_categoria
    AND c.tipo = 'ingreso'
    AND (c.id_usuario IS NULL OR c.id_usuario = p_id_usuario);
  SELECT ROW_COUNT() AS filas;
END$$

DROP PROCEDURE IF EXISTS `sp_registrar_usuario`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_registrar_usuario` (IN `p_username` VARCHAR(30), IN `p_nombre` VARCHAR(100), IN `p_email` VARCHAR(120), IN `p_hash` VARCHAR(255), IN `p_idioma` CHAR(2))   BEGIN
  INSERT INTO usuarios (username, nombre, email, password_hash, rol, idioma)
  VALUES (p_username, p_nombre, p_email, p_hash, 'usuario', p_idioma);
END$$

DROP PROCEDURE IF EXISTS `sp_resumen_financiero`$$
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_resumen_financiero` (IN `p_id_usuario` INT UNSIGNED, IN `p_anio` SMALLINT, IN `p_mes` TINYINT)   BEGIN
  DECLARE v_ingresos DECIMAL(14,2) DEFAULT 0;
  DECLARE v_gastos   DECIMAL(14,2) DEFAULT 0;
  DECLARE v_ahorros  DECIMAL(14,2) DEFAULT 0;

  SELECT COALESCE(SUM(monto), 0) INTO v_ingresos FROM ingresos WHERE id_usuario = p_id_usuario;
  SELECT COALESCE(SUM(monto), 0) INTO v_gastos   FROM gastos   WHERE id_usuario = p_id_usuario;
  SELECT COALESCE(SUM(a.monto), 0) INTO v_ahorros
    FROM aportaciones_ahorro a
    JOIN metas_ahorro m ON m.id_meta = a.id_meta
   WHERE m.id_usuario = p_id_usuario;

  SELECT
    v_ingresos AS total_ingresos,
    v_gastos   AS total_gastos,
    v_ahorros  AS total_ahorros,
    (v_ingresos - v_gastos - v_ahorros) AS saldo,
    (SELECT COALESCE(SUM(monto), 0) FROM ingresos
      WHERE id_usuario = p_id_usuario AND YEAR(fecha) = p_anio AND MONTH(fecha) = p_mes) AS ingresos_mes,
    (SELECT COALESCE(SUM(monto), 0) FROM gastos
      WHERE id_usuario = p_id_usuario AND YEAR(fecha) = p_anio AND MONTH(fecha) = p_mes) AS gastos_mes,
    (SELECT COALESCE(SUM(a.monto), 0) FROM aportaciones_ahorro a
       JOIN metas_ahorro m ON m.id_meta = a.id_meta
      WHERE m.id_usuario = p_id_usuario AND YEAR(a.fecha) = p_anio AND MONTH(a.fecha) = p_mes) AS ahorros_mes;
END$$

DELIMITER ;

DROP TABLE IF EXISTS `aportaciones_ahorro`;
CREATE TABLE `aportaciones_ahorro` (
  `id_aportacion` int(10) UNSIGNED NOT NULL,
  `id_meta` int(10) UNSIGNED NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `fecha` date NOT NULL,
  `nota` varchar(255) DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ;

INSERT INTO `aportaciones_ahorro` (`id_aportacion`, `id_meta`, `monto`, `fecha`, `nota`, `creado_en`) VALUES
(29, 11, 150.00, '2026-07-16', 'Primer aporte', '2026-12-13 13:32:53'),
(30, 11, 150.00, '2026-08-16', NULL, '2026-12-13 13:32:53'),
(31, 11, 200.00, '2026-09-16', 'Aporte extra', '2026-12-13 13:32:53'),
(32, 11, 150.00, '2026-10-16', NULL, '2026-12-13 13:32:53'),
(33, 11, 150.00, '2026-11-16', NULL, '2026-12-13 13:32:53'),
(34, 12, 100.00, '2026-09-29', NULL, '2026-12-13 13:32:53'),
(35, 12, 120.00, '2026-10-28', NULL, '2026-12-13 13:32:53'),
(36, 12, 100.00, '2026-11-28', NULL, '2026-12-13 13:32:53'),
(37, 12, 80.00, '2026-12-05', 'Ahorro de la semana', '2026-12-13 13:32:53'),
(38, 13, 200.00, '2026-07-28', NULL, '2026-12-13 13:32:53'),
(39, 13, 200.00, '2026-08-28', NULL, '2026-12-13 13:32:53'),
(40, 13, 200.00, '2026-09-28', 'Meta cumplida', '2026-12-13 13:32:53'),
(41, 14, 90.00, '2026-11-21', NULL, '2026-12-13 13:32:53');

DROP TABLE IF EXISTS `categorias`;
CREATE TABLE `categorias` (
  `id_categoria` int(10) UNSIGNED NOT NULL,
  `id_usuario` int(10) UNSIGNED DEFAULT NULL,
  `clave` varchar(30) DEFAULT NULL,
  `nombre` varchar(50) NOT NULL,
  `tipo` enum('ingreso','gasto') NOT NULL,
  `color` char(7) NOT NULL DEFAULT '#17a597'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `categorias` (`id_categoria`, `id_usuario`, `clave`, `nombre`, `tipo`, `color`) VALUES
(1, NULL, 'salary', 'Salario', 'ingreso', '#338ced'),
(2, NULL, 'freelance', 'Trabajo independiente', 'ingreso', '#17a597'),
(3, NULL, 'investments', 'Inversiones', 'ingreso', '#9887ef'),
(4, NULL, 'gifts', 'Regalos', 'ingreso', '#e24d8b'),
(5, NULL, 'other_income', 'Otros ingresos', 'ingreso', '#8a94a6'),
(6, NULL, 'food', 'Alimentación', 'gasto', '#e76624'),
(7, NULL, 'housing', 'Vivienda', 'gasto', '#338ced'),
(8, NULL, 'transport', 'Transporte', 'gasto', '#17a597'),
(9, NULL, 'utilities', 'Servicios', 'gasto', '#d28e05'),
(10, NULL, 'health', 'Salud', 'gasto', '#eb6263'),
(11, NULL, 'education', 'Educación', 'gasto', '#9887ef'),
(12, NULL, 'entertainment', 'Entretenimiento', 'gasto', '#e24d8b'),
(13, NULL, 'shopping', 'Compras', 'gasto', '#0aac23'),
(14, NULL, 'other_expense', 'Otros gastos', 'gasto', '#8a94a6'),
(19, 12, NULL, 'Mascotas', 'gasto', '#c2410c');

DROP TABLE IF EXISTS `gastos`;
CREATE TABLE `gastos` (
  `id_gasto` int(10) UNSIGNED NOT NULL,
  `id_usuario` int(10) UNSIGNED NOT NULL,
  `id_categoria` int(10) UNSIGNED DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `fecha` date NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ;

INSERT INTO `gastos` (`id_gasto`, `id_usuario`, `id_categoria`, `descripcion`, `monto`, `fecha`, `creado_en`) VALUES
(509, 12, 7, 'Alquiler del apartamento', 450.00, '2026-07-02', '2026-12-13 13:32:53'),
(510, 12, 9, 'Electricidad', 67.18, '2026-07-08', '2026-12-13 13:32:53'),
(511, 12, 9, 'Internet y teléfono', 45.00, '2026-07-10', '2026-12-13 13:32:53'),
(512, 12, 9, 'Agua', 13.30, '2026-07-12', '2026-12-13 13:32:53'),
(513, 12, 11, 'Curso en línea de inglés', 39.99, '2026-07-06', '2026-12-13 13:32:53'),
(514, 12, 12, 'Suscripción de streaming', 12.99, '2026-07-04', '2026-12-13 13:32:53'),
(515, 12, 6, 'Supermercado', 84.25, '2026-07-05', '2026-12-13 13:32:53'),
(516, 12, 6, 'Supermercado', 81.16, '2026-07-13', '2026-12-13 13:32:53'),
(517, 12, 6, 'Almuerzo con compañeros', 17.81, '2026-07-17', '2026-12-13 13:32:53'),
(518, 12, 6, 'Supermercado', 103.05, '2026-07-23', '2026-12-13 13:32:53'),
(519, 12, 8, 'Combustible', 38.00, '2026-07-07', '2026-12-13 13:32:53'),
(520, 12, 8, 'Combustible', 34.66, '2026-07-21', '2026-12-13 13:32:53'),
(521, 12, 8, 'Taxi / app de transporte', 8.30, '2026-07-25', '2026-12-13 13:32:53'),
(522, 12, 10, 'Farmacia', 20.79, '2026-07-11', '2026-12-13 13:32:53'),
(523, 12, 12, 'Cine', 16.42, '2026-07-19', '2026-12-13 13:32:53'),
(524, 12, 13, 'Ropa', 56.33, '2026-07-24', '2026-12-13 13:32:53'),
(525, 12, 14, 'Regalo de cumpleaños', 22.80, '2026-07-26', '2026-12-13 13:32:53'),
(540, 12, 7, 'Alquiler del apartamento', 450.00, '2026-08-02', '2026-12-13 13:32:53'),
(541, 12, 9, 'Electricidad', 68.00, '2026-08-08', '2026-12-13 13:32:53'),
(542, 12, 9, 'Internet y teléfono', 45.00, '2026-08-10', '2026-12-13 13:32:53'),
(543, 12, 9, 'Agua', 13.44, '2026-08-12', '2026-12-13 13:32:53'),
(544, 12, 11, 'Curso en línea de inglés', 39.99, '2026-08-06', '2026-12-13 13:32:53'),
(545, 12, 12, 'Suscripción de streaming', 12.99, '2026-08-04', '2026-12-13 13:32:53'),
(546, 12, 6, 'Supermercado', 104.11, '2026-08-05', '2026-12-13 13:32:53'),
(547, 12, 6, 'Supermercado', 82.15, '2026-08-13', '2026-12-13 13:32:53'),
(548, 12, 6, 'Almuerzo con compañeros', 18.00, '2026-08-17', '2026-12-13 13:32:53'),
(549, 12, 6, 'Supermercado', 104.30, '2026-08-23', '2026-12-13 13:32:53'),
(550, 12, 8, 'Combustible', 38.40, '2026-08-07', '2026-12-13 13:32:53'),
(551, 12, 8, 'Combustible', 34.96, '2026-08-21', '2026-12-13 13:32:53'),
(552, 12, 8, 'Taxi / app de transporte', 10.26, '2026-08-25', '2026-12-13 13:32:53'),
(553, 12, 10, 'Farmacia', 20.98, '2026-08-11', '2026-12-13 13:32:53'),
(554, 12, 12, 'Cine', 16.64, '2026-08-19', '2026-12-13 13:32:53'),
(555, 12, 13, 'Ropa', 57.10, '2026-08-24', '2026-12-13 13:32:53'),
(556, 12, 14, 'Regalo de cumpleaños', 23.00, '2026-08-26', '2026-12-13 13:32:53'),
(571, 12, 7, 'Alquiler del apartamento', 450.00, '2026-09-02', '2026-12-13 13:32:53'),
(572, 12, 9, 'Electricidad', 70.50, '2026-09-08', '2026-12-13 13:32:53'),
(573, 12, 9, 'Internet y teléfono', 45.00, '2026-09-10', '2026-12-13 13:32:53'),
(574, 12, 9, 'Agua', 13.91, '2026-09-12', '2026-12-13 13:32:53'),
(575, 12, 11, 'Curso en línea de inglés', 39.99, '2026-09-06', '2026-12-13 13:32:53'),
(576, 12, 12, 'Suscripción de streaming', 12.99, '2026-09-04', '2026-12-13 13:32:53'),
(577, 12, 6, 'Supermercado', 108.28, '2026-09-05', '2026-12-13 13:32:53'),
(578, 12, 6, 'Supermercado', 85.17, '2026-09-13', '2026-12-13 13:32:53'),
(579, 12, 6, 'Almuerzo con compañeros', 18.63, '2026-09-17', '2026-12-13 13:32:53'),
(580, 12, 6, 'Supermercado', 108.14, '2026-09-23', '2026-12-13 13:32:53'),
(581, 12, 8, 'Combustible', 39.74, '2026-09-07', '2026-12-13 13:32:53'),
(582, 12, 8, 'Combustible', 44.32, '2026-09-21', '2026-12-13 13:32:53'),
(583, 12, 8, 'Taxi / app de transporte', 10.67, '2026-09-25', '2026-12-13 13:32:53'),
(584, 12, 10, 'Farmacia', 26.59, '2026-09-11', '2026-12-13 13:32:53'),
(585, 12, 12, 'Cine', 17.28, '2026-09-19', '2026-12-13 13:32:53'),
(586, 12, 13, 'Ropa', 59.29, '2026-09-24', '2026-12-13 13:32:53'),
(587, 12, 14, 'Regalo de cumpleaños', 29.16, '2026-09-26', '2026-12-13 13:32:53'),
(602, 12, 7, 'Alquiler del apartamento', 450.00, '2026-10-02', '2026-12-13 13:32:53'),
(603, 12, 9, 'Electricidad', 60.68, '2026-10-08', '2026-12-13 13:32:53'),
(604, 12, 9, 'Internet y teléfono', 45.00, '2026-10-10', '2026-12-13 13:32:53'),
(605, 12, 9, 'Agua', 14.67, '2026-10-12', '2026-12-13 13:32:53'),
(606, 12, 11, 'Curso en línea de inglés', 39.99, '2026-10-06', '2026-12-13 13:32:53'),
(607, 12, 12, 'Suscripción de streaming', 12.99, '2026-10-04', '2026-12-13 13:32:53'),
(608, 12, 6, 'Supermercado', 93.51, '2026-10-05', '2026-12-13 13:32:53'),
(609, 12, 6, 'Supermercado', 73.31, '2026-10-13', '2026-12-13 13:32:53'),
(610, 12, 6, 'Almuerzo con compañeros', 19.64, '2026-10-17', '2026-12-13 13:32:53'),
(611, 12, 6, 'Supermercado', 93.08, '2026-10-23', '2026-12-13 13:32:53'),
(612, 12, 8, 'Combustible', 41.90, '2026-10-07', '2026-12-13 13:32:53'),
(613, 12, 8, 'Combustible', 38.33, '2026-10-21', '2026-12-13 13:32:53'),
(614, 12, 8, 'Taxi / app de transporte', 9.22, '2026-10-25', '2026-12-13 13:32:53'),
(615, 12, 10, 'Farmacia', 23.00, '2026-10-11', '2026-12-13 13:32:53'),
(616, 12, 12, 'Cine', 14.90, '2026-10-19', '2026-12-13 13:32:53'),
(617, 12, 13, 'Ropa', 51.12, '2026-10-24', '2026-12-13 13:32:53'),
(618, 12, 14, 'Regalo de cumpleaños', 25.22, '2026-10-26', '2026-12-13 13:32:53'),
(633, 12, 7, 'Alquiler del apartamento', 450.00, '2026-11-02', '2026-12-13 13:32:53'),
(634, 12, 9, 'Electricidad', 82.25, '2026-11-08', '2026-12-13 13:32:53'),
(635, 12, 9, 'Internet y teléfono', 45.00, '2026-11-10', '2026-12-13 13:32:53'),
(636, 12, 9, 'Agua', 16.31, '2026-11-12', '2026-12-13 13:32:53'),
(637, 12, 11, 'Curso en línea de inglés', 39.99, '2026-11-06', '2026-12-13 13:32:53'),
(638, 12, 12, 'Suscripción de streaming', 12.99, '2026-11-04', '2026-12-13 13:32:53'),
(639, 12, 6, 'Supermercado', 103.65, '2026-11-05', '2026-12-13 13:32:53'),
(640, 12, 6, 'Supermercado', 99.37, '2026-11-13', '2026-12-13 13:32:53'),
(641, 12, 6, 'Almuerzo con compañeros', 21.84, '2026-11-17', '2026-12-13 13:32:53'),
(642, 12, 6, 'Supermercado', 126.16, '2026-11-23', '2026-12-13 13:32:53'),
(643, 12, 8, 'Combustible', 46.59, '2026-11-07', '2026-12-13 13:32:53'),
(644, 12, 8, 'Combustible', 42.56, '2026-11-21', '2026-12-13 13:32:53'),
(645, 12, 8, 'Taxi / app de transporte', 10.21, '2026-11-25', '2026-12-13 13:32:53'),
(646, 12, 10, 'Farmacia', 25.54, '2026-11-11', '2026-12-13 13:32:53'),
(647, 12, 12, 'Cine', 16.49, '2026-11-19', '2026-12-13 13:32:53'),
(648, 12, 13, 'Ropa', 56.57, '2026-11-24', '2026-12-13 13:32:53'),
(649, 12, 14, 'Regalo de cumpleaños', 28.00, '2026-11-26', '2026-12-13 13:32:53'),
(664, 12, 7, 'Alquiler del apartamento', 450.00, '2026-12-02', '2026-12-13 13:32:53'),
(665, 12, 9, 'Electricidad', 70.72, '2026-12-08', '2026-12-13 13:32:53'),
(666, 12, 9, 'Internet y teléfono', 45.00, '2026-12-10', '2026-12-13 13:32:53'),
(667, 12, 9, 'Agua', 14.00, '2026-12-12', '2026-12-13 13:32:53'),
(668, 12, 11, 'Curso en línea de inglés', 39.99, '2026-12-06', '2026-12-13 13:32:53'),
(669, 12, 12, 'Suscripción de streaming', 12.99, '2026-12-04', '2026-12-13 13:32:53'),
(670, 12, 6, 'Supermercado', 88.69, '2026-12-05', '2026-12-13 13:32:53'),
(671, 12, 6, 'Supermercado', 85.44, '2026-12-13', '2026-12-13 13:32:53'),
(672, 12, 8, 'Combustible', 40.00, '2026-12-07', '2026-12-13 13:32:53'),
(673, 12, 10, 'Farmacia', 21.89, '2026-12-11', '2026-12-13 13:32:53'),
(679, 12, 12, 'Entradas para concierto', 55.00, '2026-12-01', '2026-12-13 13:32:53'),
(680, 12, 19, 'Alimento para mascota', 32.50, '2026-12-01', '2026-12-13 13:32:53'),
(681, 12, 19, 'Veterinario', 45.00, '2026-11-10', '2026-12-13 13:32:53'),
(682, 12, 19, 'Alimento para mascota', 31.90, '2026-11-03', '2026-12-13 13:32:53'),
(683, 12, NULL, 'Gasto sin categoría', 8.00, '2026-11-15', '2026-12-13 13:32:53'),
(684, 13, 7, 'Alquiler del apartamento', 450.00, '2026-10-02', '2026-12-13 13:32:53'),
(685, 13, 9, 'Electricidad', 50.05, '2026-10-08', '2026-12-13 13:32:53'),
(686, 13, 9, 'Internet y teléfono', 45.00, '2026-10-10', '2026-12-13 13:32:53'),
(687, 13, 9, 'Agua', 12.10, '2026-10-12', '2026-12-13 13:32:53'),
(688, 13, 11, 'Curso en línea de inglés', 39.99, '2026-10-06', '2026-12-13 13:32:53'),
(689, 13, 12, 'Suscripción de streaming', 12.99, '2026-10-04', '2026-12-13 13:32:53'),
(690, 13, 6, 'Supermercado', 77.12, '2026-10-05', '2026-12-13 13:32:53'),
(691, 13, 6, 'Supermercado', 60.46, '2026-10-13', '2026-12-13 13:32:53'),
(692, 13, 6, 'Almuerzo con compañeros', 16.20, '2026-10-17', '2026-12-13 13:32:53'),
(693, 13, 6, 'Supermercado', 76.76, '2026-10-23', '2026-12-13 13:32:53'),
(694, 13, 8, 'Combustible', 34.56, '2026-10-07', '2026-12-13 13:32:53'),
(695, 13, 8, 'Combustible', 31.62, '2026-10-21', '2026-12-13 13:32:53'),
(696, 13, 8, 'Taxi / app de transporte', 7.60, '2026-10-25', '2026-12-13 13:32:53'),
(697, 13, 10, 'Farmacia', 18.97, '2026-10-11', '2026-12-13 13:32:53'),
(698, 13, 12, 'Cine', 12.29, '2026-10-19', '2026-12-13 13:32:53'),
(699, 13, 13, 'Ropa', 42.16, '2026-10-24', '2026-12-13 13:32:53'),
(700, 13, 14, 'Regalo de cumpleaños', 20.80, '2026-10-26', '2026-12-13 13:32:53'),
(715, 13, 7, 'Alquiler del apartamento', 450.00, '2026-11-02', '2026-12-13 13:32:53'),
(716, 13, 9, 'Electricidad', 62.42, '2026-11-08', '2026-12-13 13:32:53'),
(717, 13, 9, 'Internet y teléfono', 45.00, '2026-11-10', '2026-12-13 13:32:53'),
(718, 13, 9, 'Agua', 12.38, '2026-11-12', '2026-12-13 13:32:53'),
(719, 13, 11, 'Curso en línea de inglés', 39.99, '2026-11-06', '2026-12-13 13:32:53'),
(720, 13, 12, 'Suscripción de streaming', 12.99, '2026-11-04', '2026-12-13 13:32:53'),
(721, 13, 6, 'Supermercado', 78.66, '2026-11-05', '2026-12-13 13:32:53'),
(722, 13, 6, 'Supermercado', 75.41, '2026-11-13', '2026-12-13 13:32:53'),
(723, 13, 6, 'Almuerzo con compañeros', 16.58, '2026-11-17', '2026-12-13 13:32:53'),
(724, 13, 6, 'Supermercado', 95.75, '2026-11-23', '2026-12-13 13:32:53'),
(725, 13, 8, 'Combustible', 35.36, '2026-11-07', '2026-12-13 13:32:53'),
(726, 13, 8, 'Combustible', 32.30, '2026-11-21', '2026-12-13 13:32:53'),
(727, 13, 8, 'Taxi / app de transporte', 7.75, '2026-11-25', '2026-12-13 13:32:53'),
(728, 13, 10, 'Farmacia', 19.38, '2026-11-11', '2026-12-13 13:32:53'),
(729, 13, 12, 'Cine', 12.51, '2026-11-19', '2026-12-13 13:32:53'),
(730, 13, 13, 'Ropa', 42.93, '2026-11-24', '2026-12-13 13:32:53'),
(731, 13, 14, 'Regalo de cumpleaños', 21.25, '2026-11-26', '2026-12-13 13:32:53'),
(746, 13, 7, 'Alquiler del apartamento', 450.00, '2026-12-02', '2026-12-13 13:32:53'),
(747, 13, 9, 'Electricidad', 63.65, '2026-12-08', '2026-12-13 13:32:53'),
(748, 13, 9, 'Internet y teléfono', 45.00, '2026-12-10', '2026-12-13 13:32:53'),
(749, 13, 9, 'Agua', 12.60, '2026-12-12', '2026-12-13 13:32:53'),
(750, 13, 11, 'Curso en línea de inglés', 39.99, '2026-12-06', '2026-12-13 13:32:53'),
(751, 13, 12, 'Suscripción de streaming', 12.99, '2026-12-04', '2026-12-13 13:32:53'),
(752, 13, 6, 'Supermercado', 79.82, '2026-12-05', '2026-12-13 13:32:53'),
(753, 13, 6, 'Supermercado', 76.89, '2026-12-13', '2026-12-13 13:32:53'),
(754, 13, 8, 'Combustible', 36.00, '2026-12-07', '2026-12-13 13:32:53'),
(755, 13, 10, 'Farmacia', 19.70, '2026-12-11', '2026-12-13 13:32:53');

DROP TABLE IF EXISTS `ingresos`;
CREATE TABLE `ingresos` (
  `id_ingreso` int(10) UNSIGNED NOT NULL,
  `id_usuario` int(10) UNSIGNED NOT NULL,
  `id_categoria` int(10) UNSIGNED DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL,
  `monto` decimal(12,2) NOT NULL,
  `fecha` date NOT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ;

INSERT INTO `ingresos` (`id_ingreso`, `id_usuario`, `id_categoria`, `descripcion`, `monto`, `fecha`, `creado_en`) VALUES
(85, 12, 1, 'Salario - primera quincena', 925.00, '2026-07-10', '2026-12-13 13:32:53'),
(86, 12, 1, 'Salario - segunda quincena', 925.00, '2026-07-25', '2026-12-13 13:32:53'),
(87, 12, 3, 'Intereses cuenta de ahorro', 17.58, '2026-07-27', '2026-12-13 13:32:53'),
(88, 12, 1, 'Salario - primera quincena', 925.00, '2026-08-10', '2026-12-13 13:32:53'),
(89, 12, 1, 'Salario - segunda quincena', 925.00, '2026-08-25', '2026-12-13 13:32:53'),
(90, 12, 2, 'Diseño de página web', 280.00, '2026-08-03', '2026-12-13 13:32:53'),
(91, 12, 3, 'Intereses cuenta de ahorro', 17.76, '2026-08-27', '2026-12-13 13:32:53'),
(95, 12, 1, 'Salario - primera quincena', 925.00, '2026-09-10', '2026-12-13 13:32:53'),
(96, 12, 1, 'Salario - segunda quincena', 925.00, '2026-09-25', '2026-12-13 13:32:53'),
(97, 12, 3, 'Intereses cuenta de ahorro', 18.38, '2026-09-27', '2026-12-13 13:32:53'),
(98, 12, 1, 'Salario - primera quincena', 925.00, '2026-10-10', '2026-12-13 13:32:53'),
(99, 12, 1, 'Salario - segunda quincena', 925.00, '2026-10-25', '2026-12-13 13:32:53'),
(100, 12, 2, 'Diseño de página web', 249.87, '2026-10-03', '2026-12-13 13:32:53'),
(101, 12, 3, 'Intereses cuenta de ahorro', 19.38, '2026-10-27', '2026-12-13 13:32:53'),
(105, 12, 1, 'Salario - primera quincena', 925.00, '2026-11-10', '2026-12-13 13:32:53'),
(106, 12, 1, 'Salario - segunda quincena', 925.00, '2026-11-25', '2026-12-13 13:32:53'),
(107, 12, 3, 'Intereses cuenta de ahorro', 21.55, '2026-11-27', '2026-12-13 13:32:53'),
(108, 12, 1, 'Salario - primera quincena', 925.00, '2026-12-10', '2026-12-13 13:32:53'),
(109, 12, 2, 'Diseño de página web', 291.20, '2026-12-03', '2026-12-13 13:32:53'),
(111, 12, 4, 'Regalo de cumpleaños de la familia', 100.00, '2026-11-12', '2026-12-13 13:32:53'),
(112, 13, 1, 'Salario - primera quincena', 925.00, '2026-10-10', '2026-12-13 13:32:53'),
(113, 13, 1, 'Salario - segunda quincena', 925.00, '2026-10-25', '2026-12-13 13:32:53'),
(114, 13, 2, 'Diseño de página web', 206.08, '2026-10-03', '2026-12-13 13:32:53'),
(115, 13, 3, 'Intereses cuenta de ahorro', 15.98, '2026-10-27', '2026-12-13 13:32:53'),
(119, 13, 1, 'Salario - primera quincena', 925.00, '2026-11-10', '2026-12-13 13:32:53'),
(120, 13, 1, 'Salario - segunda quincena', 925.00, '2026-11-25', '2026-12-13 13:32:53'),
(121, 13, 3, 'Intereses cuenta de ahorro', 16.35, '2026-11-27', '2026-12-13 13:32:53'),
(122, 13, 1, 'Salario - primera quincena', 925.00, '2026-12-10', '2026-12-13 13:32:53'),
(123, 13, 2, 'Diseño de página web', 262.08, '2026-12-03', '2026-12-13 13:32:53');

DROP TABLE IF EXISTS `metas_ahorro`;
CREATE TABLE `metas_ahorro` (
  `id_meta` int(10) UNSIGNED NOT NULL,
  `id_usuario` int(10) UNSIGNED NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `monto_objetivo` decimal(12,2) NOT NULL,
  `fecha_limite` date DEFAULT NULL,
  `creado_en` datetime NOT NULL DEFAULT current_timestamp()
) ;

INSERT INTO `metas_ahorro` (`id_meta`, `id_usuario`, `nombre`, `monto_objetivo`, `fecha_limite`, `creado_en`) VALUES
(11, 12, 'Fondo de emergencia', 3000.00, '2027-08-01', '2026-12-13 13:32:53'),
(12, 12, 'Laptop nueva', 1200.00, '2027-03-01', '2026-12-13 13:32:53'),
(13, 12, 'Viaje a Boquete', 600.00, '2026-11-30', '2026-12-13 13:32:53'),
(14, 13, 'Bicicleta', 450.00, '2027-04-01', '2026-12-13 13:32:53');

DROP TABLE IF EXISTS `presupuestos`;
CREATE TABLE `presupuestos` (
  `id_presupuesto` int(10) UNSIGNED NOT NULL,
  `id_usuario` int(10) UNSIGNED NOT NULL,
  `id_categoria` int(10) UNSIGNED NOT NULL,
  `anio` smallint(5) UNSIGNED NOT NULL,
  `mes` tinyint(3) UNSIGNED NOT NULL,
  `monto_limite` decimal(12,2) NOT NULL
) ;

INSERT INTO `presupuestos` (`id_presupuesto`, `id_usuario`, `id_categoria`, `anio`, `mes`, `monto_limite`) VALUES
(38, 12, 6, 2026, 12, 320.00),
(39, 12, 6, 2026, 11, 320.00),
(40, 12, 7, 2026, 12, 450.00),
(41, 12, 7, 2026, 11, 450.00),
(42, 12, 8, 2026, 12, 95.00),
(43, 12, 8, 2026, 11, 95.00),
(44, 12, 9, 2026, 12, 140.00),
(45, 12, 9, 2026, 11, 140.00),
(46, 12, 12, 2026, 12, 45.00),
(47, 12, 12, 2026, 11, 45.00),
(48, 12, 13, 2026, 12, 60.00),
(49, 12, 13, 2026, 11, 60.00),
(53, 12, 19, 2026, 12, 70.00),
(54, 13, 6, 2026, 12, 250.00);

DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE `usuarios` (
  `id_usuario` int(10) UNSIGNED NOT NULL,
  `username` varchar(30) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `rol` enum('admin','usuario') NOT NULL DEFAULT 'usuario',
  `idioma` char(2) NOT NULL DEFAULT 'es',
  `fecha_registro` datetime NOT NULL DEFAULT current_timestamp()
) ;

INSERT INTO `usuarios` (`id_usuario`, `username`, `nombre`, `email`, `password_hash`, `rol`, `idioma`, `fecha_registro`) VALUES
(1, 'admin', 'Administrador', 'admin@fintrack.local', '$2y$12$fblcjv1BEW4TLAoB/aOLDOBmHoBkNr7fS1xsjFgJwaCGiNbdhQX8C', 'admin', 'es', '2026-12-11 17:00:52'),
(12, 'demo', 'Daniela Morales', 'demo@fintrack.local', '$2y$10$WQO0nvI23LwZIQcAPQEKxOrogmqLiPaE6Ie.e3NpB5AjdgMl5/pz.', 'usuario', 'es', '2026-06-13 13:32:53'),
(13, 'ana', 'Ana Gómez', 'ana@fintrack.local', '$2y$10$WQO0nvI23LwZIQcAPQEKxOrogmqLiPaE6Ie.e3NpB5AjdgMl5/pz.', 'usuario', 'en', '2026-09-13 13:32:53'),
(14, 'carlos', 'Carlos Rivera', 'carlos@fintrack.local', '$2y$10$WQO0nvI23LwZIQcAPQEKxOrogmqLiPaE6Ie.e3NpB5AjdgMl5/pz.', 'usuario', 'es', '2026-12-13 13:32:53');


ALTER TABLE `aportaciones_ahorro`
  ADD PRIMARY KEY (`id_aportacion`),
  ADD KEY `idx_aportaciones_meta` (`id_meta`,`fecha`);

ALTER TABLE `categorias`
  ADD PRIMARY KEY (`id_categoria`),
  ADD UNIQUE KEY `uq_categorias_usuario_nombre` (`id_usuario`,`tipo`,`nombre`),
  ADD KEY `idx_categorias_usuario` (`id_usuario`,`tipo`);

ALTER TABLE `gastos`
  ADD PRIMARY KEY (`id_gasto`),
  ADD KEY `idx_gastos_usuario_fecha` (`id_usuario`,`fecha`),
  ADD KEY `fk_gastos_categoria` (`id_categoria`);

ALTER TABLE `ingresos`
  ADD PRIMARY KEY (`id_ingreso`),
  ADD KEY `idx_ingresos_usuario_fecha` (`id_usuario`,`fecha`),
  ADD KEY `fk_ingresos_categoria` (`id_categoria`);

ALTER TABLE `metas_ahorro`
  ADD PRIMARY KEY (`id_meta`),
  ADD KEY `idx_metas_usuario` (`id_usuario`);

ALTER TABLE `presupuestos`
  ADD PRIMARY KEY (`id_presupuesto`),
  ADD UNIQUE KEY `uq_presupuesto_periodo` (`id_usuario`,`id_categoria`,`anio`,`mes`),
  ADD KEY `fk_presupuestos_categoria` (`id_categoria`);

ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD UNIQUE KEY `uq_usuarios_username` (`username`),
  ADD UNIQUE KEY `uq_usuarios_email` (`email`);


ALTER TABLE `aportaciones_ahorro`
  MODIFY `id_aportacion` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `categorias`
  MODIFY `id_categoria` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

ALTER TABLE `gastos`
  MODIFY `id_gasto` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `ingresos`
  MODIFY `id_ingreso` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `metas_ahorro`
  MODIFY `id_meta` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `presupuestos`
  MODIFY `id_presupuesto` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

ALTER TABLE `usuarios`
  MODIFY `id_usuario` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;


ALTER TABLE `aportaciones_ahorro`
  ADD CONSTRAINT `fk_aportaciones_meta` FOREIGN KEY (`id_meta`) REFERENCES `metas_ahorro` (`id_meta`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `categorias`
  ADD CONSTRAINT `fk_categorias_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `gastos`
  ADD CONSTRAINT `fk_gastos_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id_categoria`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_gastos_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `ingresos`
  ADD CONSTRAINT `fk_ingresos_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id_categoria`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ingresos_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `metas_ahorro`
  ADD CONSTRAINT `fk_metas_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `presupuestos`
  ADD CONSTRAINT `fk_presupuestos_categoria` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id_categoria`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_presupuestos_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `aportaciones_ahorro`
  ADD CONSTRAINT `chk_aportaciones_monto` CHECK (`monto` > 0);

ALTER TABLE `gastos`
  ADD CONSTRAINT `chk_gastos_monto` CHECK (`monto` > 0);

ALTER TABLE `ingresos`
  ADD CONSTRAINT `chk_ingresos_monto` CHECK (`monto` > 0);

ALTER TABLE `metas_ahorro`
  ADD CONSTRAINT `chk_metas_objetivo` CHECK (`monto_objetivo` > 0);

ALTER TABLE `presupuestos`
  ADD CONSTRAINT `chk_presupuestos_limite` CHECK (`monto_limite` > 0),
  ADD CONSTRAINT `chk_presupuestos_mes` CHECK (`mes` between 1 and 12);

ALTER TABLE `usuarios`
  ADD CONSTRAINT `chk_usuarios_idioma` CHECK (`idioma` in ('es','en'));
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
