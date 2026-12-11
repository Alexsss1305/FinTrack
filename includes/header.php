<?php
/**
 * Cabecera de las páginas privadas: <head>, sidebar y barra superior.
 * Variables esperadas: $USER (de auth.php), $pageTitle, $activePage.
 */
$pageTitle  = $pageTitle  ?? APP_NAME;
$activePage = $activePage ?? '';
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
<body class="app">

<?php require __DIR__ . '/sidebar.php'; ?>

<div class="main">
    <header class="topbar">
        <button type="button" class="icon-btn menu-toggle" data-menu-toggle aria-label="<?= e(t('nav.open_menu')) ?>">
            <?= icon('menu') ?>
        </button>
        <h1 class="topbar-title"><?= e($pageTitle) ?></h1>

        <div class="topbar-right">
            <div class="lang-switch" role="group" aria-label="<?= e(t('lang.switch')) ?>">
                <?= icon('globe', 'icon-sm') ?>
                <?php foreach (AVAILABLE_LANGS as $code): ?>
                    <a href="<?= e(current_url_with(['lang' => $code])) ?>"
                       class="<?= current_lang() === $code ? 'active' : '' ?>"
                       hreflang="<?= $code ?>"><?= strtoupper($code) ?></a>
                <?php endforeach; ?>
            </div>

            <a class="user-chip" href="<?= url('pages/perfil.php') ?>" title="<?= e(t('nav.logged_as')) ?> <?= e($USER['username']) ?>">
                <span class="avatar"><?= e(initials($USER['nombre'])) ?></span>
                <span class="user-chip-text">
                    <strong>@<?= e($USER['username']) ?></strong>
                    <small><?= e(t('role.' . $USER['rol'])) ?></small>
                </span>
            </a>
        </div>
    </header>

    <main class="content">
