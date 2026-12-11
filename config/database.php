<?php
/**
 * Conexión a MySQL mediante MySQLi.
 *
 * - Una única conexión por petición (patrón "singleton" sencillo con static).
 * - MYSQLI_REPORT_STRICT hace que los errores lancen excepciones (mysqli_sql_exception),
 *   así no pasan desapercibidos.
 * - Todas las consultas de la aplicación usan sentencias preparadas (ver db_query / db_exec
 *   en includes/helpers.php) para evitar inyección SQL.
 */

require_once __DIR__ . '/config.php';

function db(): mysqli
{
    static $conn = null;

    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
            $conn->set_charset('utf8mb4');
            $conn->query("SET time_zone = '-05:00'");
        } catch (mysqli_sql_exception $e) {
            http_response_code(500);
            exit('<h1>FinTrack</h1><p>No se pudo conectar a la base de datos <b>' . DB_NAME
                . '</b>. Verifica que MySQL esté iniciado en XAMPP y que hayas importado '
                . '<code>database/fintrack.sql</code> en phpMyAdmin.</p>');
        }
    }

    return $conn;
}
