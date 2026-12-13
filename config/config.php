<?php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'fintrack');
define('DB_PORT', 3306);

define('APP_NAME', 'FinTrack');
$docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$appRoot = realpath(dirname(__DIR__));
define('BASE_URL', $docRoot && $appRoot && stripos($appRoot, $docRoot) === 0
    ? rtrim(str_replace('\\', '/', substr($appRoot, strlen($docRoot))), '/')
    : '/FinTrack');
unset($docRoot, $appRoot);
define('DEFAULT_LANG', 'es');
define('AVAILABLE_LANGS', ['es', 'en']);
define('CURRENCY', '$');
define('INTEGRANTES', 'Margel Pérez, Alexis González y Diego Alvarez');

define('MODO_DEMO', true);

date_default_timezone_set('America/Panama');
