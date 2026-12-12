<?php
/** Cierre de sesión (solo por POST con token CSRF, para evitar cierres forzados por enlaces). */
require_once __DIR__ . '/../includes/session.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    logout_user();
    flash('success', t('msg.logged_out'));
}

redirect('vistas/login.php');
