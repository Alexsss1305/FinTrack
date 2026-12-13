<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/icons.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL . '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('FINTRACKSESSID');
    session_start();
}

header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');

handle_language_switch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_valid()) {
    flash('error', t('msg.csrf'));
    header('Location: ' . ($_SERVER['REQUEST_URI'] ?? url('index.php')));
    exit;
}
