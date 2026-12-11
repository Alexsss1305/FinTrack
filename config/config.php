<?php
/**
 * Configuración general de FinTrack.
 * Ajusta estos valores si tu XAMPP usa otro usuario/contraseña de MySQL
 * o si la carpeta del proyecto tiene otro nombre dentro de htdocs.
 */

// --- Base de datos (MySQL / MariaDB de XAMPP) ---
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'fintrack');
define('DB_PORT', 3306);

// --- Aplicación ---
define('APP_NAME', 'FinTrack');
define('BASE_URL', '/FinTrack');          // ruta pública: http://localhost/FinTrack/
define('DEFAULT_LANG', 'es');             // idioma por defecto
define('AVAILABLE_LANGS', ['es', 'en']);  // idiomas disponibles
define('CURRENCY', '$');                  // USD / Balboa

date_default_timezone_set('America/Panama');
