<?php
/**
 * ADMINISTRAR USUARIOS (exclusivo del rol 'admin').
 *
 * - require_admin() bloquea en el servidor a cualquier usuario que no sea administrador,
 *   aunque escriba la URL directamente.
 * - La eliminación usa el procedimiento sp_eliminar_usuario, que además impide borrar
 *   al propio administrador o a otros administradores. Los datos del usuario
 *   eliminado se borran en cascada (ON DELETE CASCADE).
 */
require_once __DIR__ . '/../includes/auth.php';
$USER = require_admin();

$adminId = (int) $USER['id_usuario'];
$self    = url('vistas/usuarios.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'delete') {
    $id = (int) post('id', '0');
    $target = db_row('SELECT id_usuario, username, rol FROM usuarios WHERE id_usuario = ?', 'i', [$id]);

    if (!$target) {
        flash('error', t('msg.not_found'));
    } elseif ($id === $adminId || $target['rol'] === 'admin') {
        flash('error', t('msg.user_protected'));
    } else {
        $res = db_query('CALL sp_eliminar_usuario(?, ?)', 'ii', [$id, $adminId]);
        $ok = (int) ($res[0]['filas'] ?? 0) > 0;
        flash($ok ? 'success' : 'error', $ok ? t('msg.user_deleted', ['name' => $target['username']]) : t('msg.user_protected'));
    }
    header('Location: ' . $self);
    exit;
}

// --- Detalle de un usuario ---
$viewId = (int) get_param('ver', '0');
$detail = null;
if ($viewId > 0) {
    $detail = db_row(
        'SELECT u.id_usuario, u.username, u.nombre, u.email, u.rol, u.idioma, u.fecha_registro,
                (SELECT COUNT(*) FROM ingresos i WHERE i.id_usuario = u.id_usuario) AS ingresos,
                (SELECT COUNT(*) FROM gastos g WHERE g.id_usuario = u.id_usuario) AS gastos,
                (SELECT COUNT(*) FROM presupuestos p WHERE p.id_usuario = u.id_usuario) AS presupuestos,
                (SELECT COUNT(*) FROM metas_ahorro m WHERE m.id_usuario = u.id_usuario) AS metas,
                (SELECT COUNT(*) FROM categorias c WHERE c.id_usuario = u.id_usuario) AS categorias
           FROM usuarios u WHERE u.id_usuario = ?',
        'i', [$viewId]
    );
    if (!$detail) {
        flash('error', t('msg.not_found'));
    }
}

// --- Listado con búsqueda ---
$search = mb_substr(get_param('q'), 0, 100);
$sql = 'SELECT u.id_usuario, u.username, u.nombre, u.email, u.rol, u.fecha_registro,
               (SELECT COUNT(*) FROM ingresos i WHERE i.id_usuario = u.id_usuario)
             + (SELECT COUNT(*) FROM gastos g WHERE g.id_usuario = u.id_usuario) AS movimientos
          FROM usuarios u';
if ($search !== '') {
    $like  = '%' . $search . '%';
    $users = db_query($sql . ' WHERE u.username LIKE ? OR u.nombre LIKE ? OR u.email LIKE ? ORDER BY u.id_usuario', 'sss', [$like, $like, $like]);
} else {
    $users = db_query($sql . ' ORDER BY u.id_usuario');
}

$counts = db_row(
    "SELECT COUNT(*) AS total,
            SUM(rol = 'admin') AS admins,
            SUM(YEAR(fecha_registro) = YEAR(CURDATE()) AND MONTH(fecha_registro) = MONTH(CURDATE())) AS nuevos
       FROM usuarios"
);

$pageTitle  = t('adm.title');
$activePage = 'usuarios';
require __DIR__ . '/../includes/header.php';

/** Botón eliminar (o etiqueta "Protegido" si es el admin actual u otro admin). */
$deleteButton = function (array $u) use ($adminId, $self): string {
    if ((int) $u['id_usuario'] === $adminId || $u['rol'] === 'admin') {
        return '<span class="tag" title="' . e(t('msg.user_protected')) . '">' . icon('lock', 'icon-sm') . e(t('adm.protected')) . '</span>';
    }
    return '<form method="post" action="' . $self . '" data-confirm="' . e(t('adm.confirm', ['name' => $u['username']])) . '">'
        . csrf_field()
        . '<input type="hidden" name="action" value="delete">'
        . '<input type="hidden" name="id" value="' . (int) $u['id_usuario'] . '">'
        . '<button type="submit" class="icon-btn icon-btn-danger" title="' . e(t('common.delete')) . '" aria-label="' . e(t('common.delete')) . '">' . icon('trash') . '</button>'
        . '</form>';
};
?>
<div class="page-head">
    <div>
        <h1><?= e(t('adm.title')) ?></h1>
        <p class="muted"><?= e(t('adm.subtitle')) ?></p>
    </div>
</div>

<section class="stats-row">
    <article class="stat">
        <span class="stat-icon"><?= icon('users') ?></span>
        <div><small><?= e(t('adm.total_users')) ?></small><strong><?= (int) $counts['total'] ?></strong></div>
    </article>
    <article class="stat stat-savings">
        <span class="stat-icon"><?= icon('shield') ?></span>
        <div><small><?= e(t('adm.admins')) ?></small><strong><?= (int) $counts['admins'] ?></strong></div>
    </article>
    <article class="stat stat-income">
        <span class="stat-icon"><?= icon('plus') ?></span>
        <div><small><?= e(t('adm.new_this_month')) ?></small><strong><?= (int) $counts['nuevos'] ?></strong></div>
    </article>
</section>

<?php if ($detail): ?>
    <section class="card detail-card">
        <header class="card-head">
            <h3><?= icon('eye', 'icon-sm') ?><?= e(t('adm.detail')) ?></h3>
            <a class="btn btn-ghost btn-sm" href="<?= $self ?>"><?= icon('x', 'icon-sm') ?><?= e(t('common.close')) ?></a>
        </header>
        <div class="detail-body">
            <div class="detail-id">
                <span class="avatar avatar-lg"><?= e(initials($detail['nombre'])) ?></span>
                <div>
                    <strong><?= e($detail['nombre']) ?></strong>
                    <span class="muted">@<?= e($detail['username']) ?> · ID <?= (int) $detail['id_usuario'] ?></span>
                </div>
            </div>
            <dl class="detail-list">
                <div><dt><?= e(t('auth.email')) ?></dt><dd><?= e($detail['email']) ?></dd></div>
                <div><dt><?= e(t('prof.role')) ?></dt><dd><?= e(t('role.' . $detail['rol'])) ?></dd></div>
                <div><dt><?= e(t('prof.language')) ?></dt><dd><?= $detail['idioma'] === 'en' ? 'English' : 'Español' ?></dd></div>
                <div><dt><?= e(t('adm.registered')) ?></dt><dd><?= e(format_date($detail['fecha_registro'])) ?></dd></div>
            </dl>
            <div>
                <h4 class="small muted"><?= e(t('adm.data_counts')) ?></h4>
                <ul class="profile-stats profile-stats-5">
                    <li><b><?= (int) $detail['ingresos'] ?></b><small><?= e(t('nav.incomes')) ?></small></li>
                    <li><b><?= (int) $detail['gastos'] ?></b><small><?= e(t('nav.expenses')) ?></small></li>
                    <li><b><?= (int) $detail['presupuestos'] ?></b><small><?= e(t('adm.budgets')) ?></small></li>
                    <li><b><?= (int) $detail['metas'] ?></b><small><?= e(t('adm.goals')) ?></small></li>
                    <li><b><?= (int) $detail['categorias'] ?></b><small><?= e(t('adm.custom_categories')) ?></small></li>
                </ul>
                <p class="small muted"><?= icon('info', 'icon-sm') ?><?= e(t('adm.privacy_note')) ?></p>
            </div>
        </div>
        <footer class="detail-foot"><?= $deleteButton($detail) ?></footer>
    </section>
<?php endif; ?>

<section class="card">
    <header class="card-head">
        <h3><?= e(t('adm.total_users')) ?></h3>
        <form method="get" class="filters filters-compact" action="<?= $self ?>">
            <div class="input-icon"><?= icon('search') ?>
                <input type="search" name="q" value="<?= e($search) ?>" placeholder="<?= e(t('adm.search_ph')) ?>" aria-label="<?= e(t('common.search')) ?>">
            </div>
            <button class="btn btn-ghost btn-sm" type="submit"><?= e(t('common.search')) ?></button>
            <?php if ($search !== ''): ?><a class="btn-link" href="<?= $self ?>"><?= e(t('common.clear')) ?></a><?php endif; ?>
        </form>
    </header>

    <?php if (!$users): ?>
        <div class="empty empty-sm"><?= icon('users') ?><p><?= e(t('adm.no_results')) ?></p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th>ID</th>
                    <th><?= e(t('auth.username')) ?></th>
                    <th><?= e(t('common.name')) ?></th>
                    <th><?= e(t('auth.email')) ?></th>
                    <th><?= e(t('prof.role')) ?></th>
                    <th><?= e(t('adm.registered')) ?></th>
                    <th class="num"><?= e(t('adm.activity')) ?></th>
                    <th class="actions"><span class="sr-only"><?= e(t('common.actions')) ?></span></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $u): $isMe = (int) $u['id_usuario'] === $adminId; ?>
                    <tr class="<?= $viewId === (int) $u['id_usuario'] ? 'row-active' : '' ?>">
                        <td class="muted">#<?= (int) $u['id_usuario'] ?></td>
                        <td>
                            <div class="user-cell">
                                <span class="avatar avatar-sm"><?= e(initials($u['nombre'])) ?></span>
                                <strong>@<?= e($u['username']) ?></strong>
                                <?php if ($isMe): ?><span class="tag tag-custom"><?= e(t('common.you')) ?></span><?php endif; ?>
                            </div>
                        </td>
                        <td><?= e($u['nombre']) ?></td>
                        <td class="muted"><?= e($u['email']) ?></td>
                        <td><span class="tag <?= $u['rol'] === 'admin' ? 'tag-admin' : '' ?>"><?= e(t('role.' . $u['rol'])) ?></span></td>
                        <td class="nowrap muted"><?= e(format_date($u['fecha_registro'])) ?></td>
                        <td class="num"><?= (int) $u['movimientos'] ?></td>
                        <td class="actions">
                            <a class="icon-btn" href="?ver=<?= (int) $u['id_usuario'] ?><?= $search !== '' ? '&q=' . urlencode($search) : '' ?>" title="<?= e(t('common.view')) ?>" aria-label="<?= e(t('common.view')) ?>"><?= icon('eye') ?></a>
                            <?= $deleteButton($u) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
