<?php
/** Punto de entrada: envía al dashboard si hay sesión, o al login si no. */
require_once __DIR__ . '/includes/session.php';

redirect(current_user() !== null ? 'vistas/dashboard.php' : 'vistas/login.php');
