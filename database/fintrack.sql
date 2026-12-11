-- =====================================================================
--  FinTrack - Administrador de finanzas personales
--  Script de creación de la base de datos `fintrack`
--  Motor: MySQL / MariaDB (XAMPP)  ·  Importar desde phpMyAdmin (pestaña Importar)
--
--  Contenido:
--    1. Base de datos y tablas (PK, FK, restricciones, integridad referencial)
--    2. Datos iniciales: usuario administrador y categorías predefinidas
--    3. Procedimientos almacenados (invocados desde PHP con CALL)
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '-05:00';

CREATE DATABASE IF NOT EXISTS fintrack
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE fintrack;

-- Se eliminan en orden inverso a las dependencias (reinstalación limpia)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS aportaciones_ahorro;
DROP TABLE IF EXISTS metas_ahorro;
DROP TABLE IF EXISTS presupuestos;
DROP TABLE IF EXISTS gastos;
DROP TABLE IF EXISTS ingresos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. TABLAS
-- ---------------------------------------------------------------------

-- Usuarios. PK = id_usuario (inmutable). `username` también es inmutable:
-- el perfil solo permite cambiar nombre, correo, contraseña e idioma.
CREATE TABLE usuarios (
  id_usuario      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username        VARCHAR(30)  NOT NULL,
  nombre          VARCHAR(100) NOT NULL,
  email           VARCHAR(120) NOT NULL,
  password_hash   VARCHAR(255) NOT NULL,
  rol             ENUM('admin','usuario') NOT NULL DEFAULT 'usuario',
  idioma          CHAR(2)      NOT NULL DEFAULT 'es',
  fecha_registro  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_usuario),
  UNIQUE KEY uq_usuarios_username (username),
  UNIQUE KEY uq_usuarios_email (email),
  CONSTRAINT chk_usuarios_idioma CHECK (idioma IN ('es','en'))
) ENGINE=InnoDB;

-- Categorías. id_usuario NULL = categoría predefinida (global, visible para todos);
-- id_usuario con valor = categoría propia de ese usuario.
-- `clave` identifica las predefinidas para traducirlas (lang/es.php, lang/en.php).
CREATE TABLE categorias (
  id_categoria  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario    INT UNSIGNED NULL,
  clave         VARCHAR(30)  NULL,
  nombre        VARCHAR(50)  NOT NULL,
  tipo          ENUM('ingreso','gasto') NOT NULL,
  color         CHAR(7)      NOT NULL DEFAULT '#257de0',
  PRIMARY KEY (id_categoria),
  KEY idx_categorias_usuario (id_usuario, tipo),
  UNIQUE KEY uq_categorias_usuario_nombre (id_usuario, tipo, nombre),
  CONSTRAINT fk_categorias_usuario FOREIGN KEY (id_usuario)
    REFERENCES usuarios (id_usuario) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE ingresos (
  id_ingreso    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario    INT UNSIGNED NOT NULL,
  id_categoria  INT UNSIGNED NULL,
  descripcion   VARCHAR(255) NOT NULL,
  monto         DECIMAL(12,2) NOT NULL,
  fecha         DATE NOT NULL,
  creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_ingreso),
  KEY idx_ingresos_usuario_fecha (id_usuario, fecha),
  CONSTRAINT fk_ingresos_usuario FOREIGN KEY (id_usuario)
    REFERENCES usuarios (id_usuario) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_ingresos_categoria FOREIGN KEY (id_categoria)
    REFERENCES categorias (id_categoria) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT chk_ingresos_monto CHECK (monto > 0)
) ENGINE=InnoDB;

CREATE TABLE gastos (
  id_gasto      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario    INT UNSIGNED NOT NULL,
  id_categoria  INT UNSIGNED NULL,
  descripcion   VARCHAR(255) NOT NULL,
  monto         DECIMAL(12,2) NOT NULL,
  fecha         DATE NOT NULL,
  creado_en     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_gasto),
  KEY idx_gastos_usuario_fecha (id_usuario, fecha),
  CONSTRAINT fk_gastos_usuario FOREIGN KEY (id_usuario)
    REFERENCES usuarios (id_usuario) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_gastos_categoria FOREIGN KEY (id_categoria)
    REFERENCES categorias (id_categoria) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT chk_gastos_monto CHECK (monto > 0)
) ENGINE=InnoDB;

-- Presupuesto mensual por categoría de gasto (uno por categoría y mes).
CREATE TABLE presupuestos (
  id_presupuesto  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario      INT UNSIGNED NOT NULL,
  id_categoria    INT UNSIGNED NOT NULL,
  anio            SMALLINT UNSIGNED NOT NULL,
  mes             TINYINT UNSIGNED NOT NULL,
  monto_limite    DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (id_presupuesto),
  UNIQUE KEY uq_presupuesto_periodo (id_usuario, id_categoria, anio, mes),
  CONSTRAINT fk_presupuestos_usuario FOREIGN KEY (id_usuario)
    REFERENCES usuarios (id_usuario) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_presupuestos_categoria FOREIGN KEY (id_categoria)
    REFERENCES categorias (id_categoria) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT chk_presupuestos_mes CHECK (mes BETWEEN 1 AND 12),
  CONSTRAINT chk_presupuestos_limite CHECK (monto_limite > 0)
) ENGINE=InnoDB;

CREATE TABLE metas_ahorro (
  id_meta         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario      INT UNSIGNED NOT NULL,
  nombre          VARCHAR(100) NOT NULL,
  monto_objetivo  DECIMAL(12,2) NOT NULL,
  fecha_limite    DATE NULL,
  creado_en       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_meta),
  KEY idx_metas_usuario (id_usuario),
  CONSTRAINT fk_metas_usuario FOREIGN KEY (id_usuario)
    REFERENCES usuarios (id_usuario) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT chk_metas_objetivo CHECK (monto_objetivo > 0)
) ENGINE=InnoDB;

-- Aportaciones a una meta. El dueño se obtiene a través de la meta.
CREATE TABLE aportaciones_ahorro (
  id_aportacion  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_meta        INT UNSIGNED NOT NULL,
  monto          DECIMAL(12,2) NOT NULL,
  fecha          DATE NOT NULL,
  nota           VARCHAR(255) NULL,
  creado_en      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_aportacion),
  KEY idx_aportaciones_meta (id_meta, fecha),
  CONSTRAINT fk_aportaciones_meta FOREIGN KEY (id_meta)
    REFERENCES metas_ahorro (id_meta) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT chk_aportaciones_monto CHECK (monto > 0)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. DATOS INICIALES
-- ---------------------------------------------------------------------

-- Administrador: usuario `admin`, contraseña `adminX1473`
-- (almacenada con password_hash(PASSWORD_DEFAULT) / bcrypt, nunca en texto plano)
INSERT INTO usuarios (username, nombre, email, password_hash, rol, idioma) VALUES
('admin', 'Administrador', 'admin@fintrack.local',
 '$2y$12$fblcjv1BEW4TLAoB/aOLDOBmHoBkNr7fS1xsjFgJwaCGiNbdhQX8C', 'admin', 'es');

-- Categorías predefinidas (globales)
INSERT INTO categorias (id_usuario, clave, nombre, tipo, color) VALUES
(NULL, 'salary',        'Salario',          'ingreso', '#257de0'),
(NULL, 'freelance',     'Trabajo independiente', 'ingreso', '#00b894'),
(NULL, 'investments',   'Inversiones',      'ingreso', '#6a4ce2'),
(NULL, 'gifts',         'Regalos',          'ingreso', '#ee7fac'),
(NULL, 'other_income',  'Otros ingresos',   'ingreso', '#8a94a6'),
(NULL, 'food',          'Alimentación',     'gasto',   '#f47230'),
(NULL, 'housing',       'Vivienda',         'gasto',   '#257de0'),
(NULL, 'transport',     'Transporte',       'gasto',   '#00b894'),
(NULL, 'utilities',     'Servicios',        'gasto',   '#f2a600'),
(NULL, 'health',        'Salud',            'gasto',   '#ec4647'),
(NULL, 'education',     'Educación',        'gasto',   '#6a4ce2'),
(NULL, 'entertainment', 'Entretenimiento',  'gasto',   '#ee7fac'),
(NULL, 'shopping',      'Compras',          'gasto',   '#008a17'),
(NULL, 'other_expense', 'Otros gastos',     'gasto',   '#8a94a6');

-- ---------------------------------------------------------------------
-- 3. PROCEDIMIENTOS ALMACENADOS
--    En phpMyAdmin este archivo se importa tal cual (reconoce DELIMITER).
--    Desde PHP se invocan con sentencias preparadas:  CALL sp_nombre(?, ?, ...)
-- ---------------------------------------------------------------------

DROP PROCEDURE IF EXISTS sp_registrar_usuario;
DROP PROCEDURE IF EXISTS sp_registrar_ingreso;
DROP PROCEDURE IF EXISTS sp_registrar_gasto;
DROP PROCEDURE IF EXISTS sp_registrar_aportacion;
DROP PROCEDURE IF EXISTS sp_resumen_financiero;
DROP PROCEDURE IF EXISTS sp_estado_presupuestos;
DROP PROCEDURE IF EXISTS sp_guardar_presupuesto;
DROP PROCEDURE IF EXISTS sp_eliminar_usuario;

DELIMITER $$

-- Registra un usuario nuevo con rol 'usuario'. El hash llega ya calculado desde PHP.
-- Uso PHP: CALL sp_registrar_usuario(?, ?, ?, ?, ?)
CREATE PROCEDURE sp_registrar_usuario(
  IN p_username VARCHAR(30),
  IN p_nombre   VARCHAR(100),
  IN p_email    VARCHAR(120),
  IN p_hash     VARCHAR(255),
  IN p_idioma   CHAR(2)
)
BEGIN
  INSERT INTO usuarios (username, nombre, email, password_hash, rol, idioma)
  VALUES (p_username, p_nombre, p_email, p_hash, 'usuario', p_idioma);
END$$

-- Registra un ingreso. Solo inserta si la categoría es de tipo 'ingreso' y es
-- global o pertenece al mismo usuario. Devuelve `filas` (1 = insertado, 0 = rechazado).
-- Uso PHP: CALL sp_registrar_ingreso(?, ?, ?, ?, ?)
CREATE PROCEDURE sp_registrar_ingreso(
  IN p_id_usuario   INT UNSIGNED,
  IN p_id_categoria INT UNSIGNED,
  IN p_descripcion  VARCHAR(255),
  IN p_monto        DECIMAL(12,2),
  IN p_fecha        DATE
)
BEGIN
  INSERT INTO ingresos (id_usuario, id_categoria, descripcion, monto, fecha)
  SELECT p_id_usuario, c.id_categoria, p_descripcion, p_monto, p_fecha
  FROM categorias c
  WHERE c.id_categoria = p_id_categoria
    AND c.tipo = 'ingreso'
    AND (c.id_usuario IS NULL OR c.id_usuario = p_id_usuario);
  SELECT ROW_COUNT() AS filas;
END$$

-- Registra un gasto (mismas reglas que sp_registrar_ingreso, con tipo 'gasto').
-- Uso PHP: CALL sp_registrar_gasto(?, ?, ?, ?, ?)
CREATE PROCEDURE sp_registrar_gasto(
  IN p_id_usuario   INT UNSIGNED,
  IN p_id_categoria INT UNSIGNED,
  IN p_descripcion  VARCHAR(255),
  IN p_monto        DECIMAL(12,2),
  IN p_fecha        DATE
)
BEGIN
  INSERT INTO gastos (id_usuario, id_categoria, descripcion, monto, fecha)
  SELECT p_id_usuario, c.id_categoria, p_descripcion, p_monto, p_fecha
  FROM categorias c
  WHERE c.id_categoria = p_id_categoria
    AND c.tipo = 'gasto'
    AND (c.id_usuario IS NULL OR c.id_usuario = p_id_usuario);
  SELECT ROW_COUNT() AS filas;
END$$

-- Registra una aportación solo si la meta pertenece al usuario. Devuelve `filas`.
-- Uso PHP: CALL sp_registrar_aportacion(?, ?, ?, ?, ?)
CREATE PROCEDURE sp_registrar_aportacion(
  IN p_id_usuario INT UNSIGNED,
  IN p_id_meta    INT UNSIGNED,
  IN p_monto      DECIMAL(12,2),
  IN p_fecha      DATE,
  IN p_nota       VARCHAR(255)
)
BEGIN
  INSERT INTO aportaciones_ahorro (id_meta, monto, fecha, nota)
  SELECT m.id_meta, p_monto, p_fecha, p_nota
  FROM metas_ahorro m
  WHERE m.id_meta = p_id_meta AND m.id_usuario = p_id_usuario;
  SELECT ROW_COUNT() AS filas;
END$$

-- Resumen financiero del usuario: totales históricos y del mes indicado.
-- saldo = ingresos - gastos - aportaciones a metas de ahorro.
-- Uso PHP: CALL sp_resumen_financiero(?, ?, ?)   -- (id_usuario, año, mes)
CREATE PROCEDURE sp_resumen_financiero(
  IN p_id_usuario INT UNSIGNED,
  IN p_anio       SMALLINT,
  IN p_mes        TINYINT
)
BEGIN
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

-- Estado de los presupuestos de un mes: límite, gastado, disponible y porcentaje.
-- Uso PHP: CALL sp_estado_presupuestos(?, ?, ?)   -- (id_usuario, año, mes)
CREATE PROCEDURE sp_estado_presupuestos(
  IN p_id_usuario INT UNSIGNED,
  IN p_anio       SMALLINT,
  IN p_mes        TINYINT
)
BEGIN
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

-- Crea o actualiza (si ya existe para esa categoría y mes) un presupuesto.
-- Solo acepta categorías de gasto globales o propias del usuario. Devuelve `filas`.
-- Uso PHP: CALL sp_guardar_presupuesto(?, ?, ?, ?, ?)
CREATE PROCEDURE sp_guardar_presupuesto(
  IN p_id_usuario   INT UNSIGNED,
  IN p_id_categoria INT UNSIGNED,
  IN p_anio         SMALLINT,
  IN p_mes          TINYINT,
  IN p_limite       DECIMAL(12,2)
)
BEGIN
  INSERT INTO presupuestos (id_usuario, id_categoria, anio, mes, monto_limite)
  SELECT p_id_usuario, c.id_categoria, p_anio, p_mes, p_limite
  FROM categorias c
  WHERE c.id_categoria = p_id_categoria
    AND c.tipo = 'gasto'
    AND (c.id_usuario IS NULL OR c.id_usuario = p_id_usuario)
  ON DUPLICATE KEY UPDATE monto_limite = VALUES(monto_limite);
  SELECT ROW_COUNT() AS filas;
END$$

-- Elimina un usuario (sus datos se borran en cascada). Nunca elimina administradores
-- ni al propio usuario que ejecuta la acción. Devuelve `filas`.
-- Uso PHP: CALL sp_eliminar_usuario(?, ?)   -- (id_a_eliminar, id_admin_actual)
CREATE PROCEDURE sp_eliminar_usuario(
  IN p_id_usuario INT UNSIGNED,
  IN p_id_admin   INT UNSIGNED
)
BEGIN
  DELETE FROM usuarios
   WHERE id_usuario = p_id_usuario
     AND id_usuario <> p_id_admin
     AND rol <> 'admin';
  SELECT ROW_COUNT() AS filas;
END$$

DELIMITER ;
