<?php
/**
 * Menú lateral. El enlace "Administrar usuarios" solo se muestra al administrador,
 * pero la página vistas/usuarios.php además lo verifica en el servidor (require_admin).
 */
$menu = [
    'nav.main' => [
        'dashboard'    => ['vistas/dashboard.php',    'dashboard', 'nav.dashboard'],
        'ingresos'     => ['vistas/ingresos.php',     'income',    'nav.incomes'],
        'gastos'       => ['vistas/gastos.php',       'expense',   'nav.expenses'],
        'presupuestos' => ['vistas/presupuestos.php', 'budget',    'nav.budgets'],
        'ahorros'      => ['vistas/ahorros.php',      'savings',   'nav.savings'],
    ],
    'nav.management' => [
        'categorias'   => ['vistas/categorias.php',   'tag',       'nav.categories'],
        'perfil'       => ['vistas/perfil.php',       'user',      'nav.profile'],
    ],
];
if ($USER['rol'] === 'admin') {
    $menu['nav.admin'] = [
        'usuarios' => ['vistas/usuarios.php', 'users', 'nav.users'],
    ];
}
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-head">
        <a class="brand" href="<?= url('vistas/dashboard.php') ?>" title="FinTrack">
            <span class="brand-mark"><?= icon('logo') ?></span>
            <span class="brand-name">Fin<b>Track</b></span>
        </a>
        <!-- Control para contraer / expandir la barra lateral -->
        <button type="button" class="sidebar-toggle" data-sidebar-toggle
                aria-controls="sidebar" aria-expanded="<?= $sidebarCollapsed ? 'false' : 'true' ?>"
                data-label-collapse="<?= e(t('nav.collapse')) ?>" data-label-expand="<?= e(t('nav.expand')) ?>"
                aria-label="<?= e(t($sidebarCollapsed ? 'nav.expand' : 'nav.collapse')) ?>"
                title="<?= e(t($sidebarCollapsed ? 'nav.expand' : 'nav.collapse')) ?>">
            <?= icon('chevrons-left') ?>
        </button>
    </div>

    <nav class="nav">
        <?php foreach ($menu as $sectionKey => $items): ?>
            <p class="nav-section"><?= e(t($sectionKey)) ?></p>
            <?php foreach ($items as $key => [$href, $ico, $label]): ?>
                <a href="<?= url($href) ?>" class="nav-link <?= $activePage === $key ? 'active' : '' ?>"
                   data-label="<?= e(t($label)) ?>"
                   <?= $activePage === $key ? 'aria-current="page"' : '' ?>>
                    <?= icon($ico) ?><span><?= e(t($label)) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <small><?= e(t('nav.logged_as')) ?></small>
            <strong><?= e($USER['nombre']) ?></strong>
        </div>
        <form method="post" action="<?= url('vistas/salir.php') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="nav-link nav-logout" data-label="<?= e(t('nav.logout')) ?>"><?= icon('logout') ?><span><?= e(t('nav.logout')) ?></span></button>
        </form>
    </div>
</aside>
<div class="sidebar-backdrop" data-menu-toggle></div>
