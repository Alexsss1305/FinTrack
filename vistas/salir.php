<?php
require_once __DIR__ . '/../includes/session.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    logout_user();
    flash('success', t('msg.logged_out'));
}

redirect('vistas/login.php');
