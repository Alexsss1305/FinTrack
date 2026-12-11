<?php
/**
 * PROTECCIÓN DE PÁGINAS PRIVADAS
 *
 * Toda página privada comienza con:
 *     require_once __DIR__ . '/../includes/auth.php';
 *
 * Si no hay sesión iniciada, el servidor redirige al login ANTES de ejecutar
 * cualquier consulta o mostrar contenido (no basta con ocultar el menú).
 * Tras incluirlo, $USER contiene los datos del usuario autenticado.
 */

require_once __DIR__ . '/session.php';

$USER = require_login();
