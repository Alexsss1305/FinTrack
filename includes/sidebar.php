<?php
/**
 * Menú lateral. El enlace "Administrar usuarios" solo se muestra al administrador,
 * pero la página admin/usuarios.php además lo verifica en el servidor (require_admin).
 */
$menu = [
    'nav.main' => [
        'dashboard'    => ['pages/dashboard.php',    'dashboard', 'nav.dashboard'],
        'ingresos'     => ['pages/ingresos.php',     'income',    'nav.incomes'],
        'gastos'       => ['pages/gastos.php',       'expense',   'nav.expenses'],
        'presupuestos' => ['pages/presupuestos.php', 'budget',    'nav.budgets'],
        'ahorros'      => ['pages/ahorros.php',      'savings',   'nav.savings'],
    ],
    'nav.management' => [
        'categorias'   => ['pages/categorias.php',   'tag',       'nav.categories'],
        'perfil'       => ['pages/perfil.php',       'user',      'nav.profile'],
    ],
];
if ($USER['rol'] === 'admin') {
    $menu['nav.admin'] = [
        'usuarios' => ['admin/usuarios.php', 'users', 'nav.users'],
    ];
}
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="<?= url('pages/dashboard.php') ?>">
        <span class="brand-mark"><?= icon('logo') ?></span>
        <span class="brand-name">Fin<b>Track</b></span>
    </a>

    <nav class="nav">
        <?php foreach ($menu as $sectionKey => $items): ?>
            <p class="nav-section"><?= e(t($sectionKey)) ?></p>
            <?php foreach ($items as $key => [$href, $ico, $label]): ?>
                <a href="<?= url($href) ?>" class="nav-link <?= $activePage === $key ? 'active' : '' ?>"
                   <?= $activePage === $key ? 'aria-current="page"' : '' ?>>
                    <?= icon($ico) ?><span><?= e(t($label)) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <span class="avatar avatar-lg"><?= e(initials($USER['nombre'])) ?></span>
            <div>
                <small><?= e(t('nav.logged_as')) ?></small>
                <strong><?= e($USER['nombre']) ?></strong>
                <span>@<?= e($USER['username']) ?></span>
            </div>
        </div>
        <form method="post" action="<?= url('auth/logout.php') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="nav-link nav-logout"><?= icon('logout') ?><span><?= e(t('nav.logout')) ?></span></button>
        </form>
    </div>
</aside>
<div class="sidebar-backdrop" data-menu-toggle></div>
