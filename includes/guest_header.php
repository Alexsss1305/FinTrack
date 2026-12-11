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
    <link rel="stylesheet" href="<?= url('assets/css/styles.css') ?>">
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
        <!-- Ilustración decorativa: tarjeta de saldo -->
        <div class="hero-card" aria-hidden="true">
            <div class="hero-card-row"><span>Balance</span><span class="pill-up">+12.4%</span></div>
            <strong>$8,240.50</strong>
            <svg viewBox="0 0 240 60" preserveAspectRatio="none"><path d="M0 48 L30 40 L60 44 L90 30 L120 34 L150 20 L180 24 L210 10 L240 14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/></svg>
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
