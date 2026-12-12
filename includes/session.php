<?php
/**
 * Funciones de sesión y autenticación (usadas por páginas públicas y privadas).
 * Para PROTEGER una página se incluye includes/auth.php, no este archivo.
 */

require_once __DIR__ . '/bootstrap.php';

/** Usuario autenticado (leído de la BD en cada petición) o null. */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (!empty($_SESSION['user_id'])) {
        $user = db_row(
            'SELECT id_usuario, username, nombre, email, rol, idioma, fecha_registro
               FROM usuarios WHERE id_usuario = ?',
            'i',
            [(int) $_SESSION['user_id']]
        );
    }
    return $user;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['rol'] === 'admin';
}

/** Inicia la sesión de un usuario ya validado. */
function login_user(array $user): void
{
    session_regenerate_id(true);   // evita fijación de sesión
    $_SESSION['user_id'] = (int) $user['id_usuario'];
    $_SESSION['lang'] = $user['idioma'];
    unset($_SESSION['csrf']);
}

function logout_user(): void
{
    $lang = current_lang();
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['lang'] = $lang;     // conservar el idioma en la pantalla de login
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        if (!empty($_SESSION['user_id'])) {
            // La cuenta ya no existe (p. ej. la eliminó el administrador)
            logout_user();
            flash('error', t('msg.account_gone'));
        } else {
            flash('info', t('msg.login_required'));
        }
        redirect('vistas/login.php');
    }
    return $user;
}

function require_admin(): array
{
    $user = require_login();
    if ($user['rol'] !== 'admin') {
        http_response_code(403);
        flash('error', t('msg.forbidden'));
        redirect('vistas/dashboard.php');
    }
    return $user;
}

