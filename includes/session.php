<?php

require_once __DIR__ . '/bootstrap.php';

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

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id_usuario'];
    $_SESSION['lang'] = $user['idioma'];
    unset($_SESSION['csrf']);
}

function logout_user(): void
{
    $lang = current_lang();
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['lang'] = $lang;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        if (!empty($_SESSION['user_id'])) {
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

