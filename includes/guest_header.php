<?php
/** Diseño de las pantallas públicas (login / registro). Espera $pageTitle. */
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= APP_NAME ?></title>
    <link rel="icon" href="<?= url('assets/img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('assets/css/styles.css') ?>">
</head>
<body class="guest">
<div class="auth-shell">
    <section class="auth-hero">
        <a class="brand" href="<?= url('auth/login.php') ?>">
            <span class="brand-mark"><?= icon('logo') ?></span>
            <span class="brand-name">Fin<b>Track</b></span>
        </a>
        <div class="auth-hero-body">
            <h2><?= e(t('auth.hero_title')) ?></h2>
            <p><?= e(t('auth.hero_text')) ?></p>
            <ul>
                <li><?= icon('chart') ?><?= e(t('auth.hero_point1')) ?></li>
                <li><?= icon('budget') ?><?= e(t('auth.hero_point2')) ?></li>
                <li><?= icon('savings') ?><?= e(t('auth.hero_point3')) ?></li>
            </ul>
        </div>
    </section>

    <section class="auth-panel">
        <div class="auth-top">
            <div class="lang-switch" role="group" aria-label="<?= e(t('lang.switch')) ?>">
                <?= icon('globe', 'icon-sm') ?>
                <?php foreach (AVAILABLE_LANGS as $code): ?>
                    <a href="<?= e(current_url_with(['lang' => $code])) ?>" class="<?= current_lang() === $code ? 'active' : '' ?>" hreflang="<?= $code ?>"><?= strtoupper($code) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="auth-card">
