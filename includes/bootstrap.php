<?php
/**
 * Punto de arranque común de todas las páginas (públicas y privadas):
 * configuración, conexión, sesión segura, idioma y verificación CSRF.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/icons.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL . '/',
        'httponly' => true,       // JavaScript no puede leer la cookie de sesión
        'samesite' => 'Lax',
    ]);
    session_name('FINTRACKSESSID');
    session_start();
}

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');

handle_language_switch();

// Todo formulario POST debe traer un token CSRF válido.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valid()) {
    flash('error', t('msg.csrf'));
    header('Location: ' . ($_SERVER['REQUEST_URI'] ?? url('index.php')));
    exit;
}
