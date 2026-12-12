<?php
/**
 * Módulo compartido de INGRESOS y GASTOS (CRUD completo).
 *
 * vistas/ingresos.php y vistas/gastos.php solo definen $TIPO ('ingreso' | 'gasto')
 * e incluyen este archivo, así la lógica no se duplica.
 *
 * - Alta: procedimiento almacenado sp_registrar_ingreso / sp_registrar_gasto.
 * - Edición y borrado: consultas preparadas que SIEMPRE filtran por id_usuario,
 *   de modo que nadie puede modificar registros de otro usuario.
 *
 * Requiere: includes/auth.php ya incluido ($USER disponible).
 */

$CONFIGS = [
    'ingreso' => [
        'table'  => 'ingresos',
        'pk'     => 'id_ingreso',
        'proc'   => 'sp_registrar_ingreso',
        'key'    => 'income',
        'page'   => 'vistas/ingresos.php',
        'active' => 'ingresos',
        'icon'   => 'income',
    ],
    'gasto' => [
        'table'  => 'gastos',
        'pk'     => 'id_gasto',
        'proc'   => 'sp_registrar_gasto',
        'key'    => 'expense',
        'page'   => 'vistas/gastos.php',
        'active' => 'gastos',
        'icon'   => 'expense',
    ],
];
$cfg = $CONFIGS[$TIPO];
$uid = (int) $USER['id_usuario'];
$k   = 'mov.' . $cfg['key'] . '.';     // prefijo de traducciones
// Nombres de tabla/columna provienen de la lista blanca $CONFIGS, nunca del usuario.
$T = $cfg['table'];
$PK = $cfg['pk'];

/** Busca un movimiento del usuario actual (o null si no existe / no es suyo). */
$findOwned = function (int $id) use ($T, $PK, $uid): ?array {
    return db_row("SELECT * FROM $T WHERE $PK = ? AND id_usuario = ?", 'ii', [$id, $uid]);
};

/* ---------------------------- Acciones POST ---------------------------- */
$form = ['id' => 0, 'descripcion' => '', 'monto' => '', 'fecha' => date('Y-m-d'), 'id_categoria' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    $id = (int) post('id', '0');

    if ($action === 'delete') {
        $deleted = db_exec("DELETE FROM $T WHERE $PK = ? AND id_usuario = ?", 'ii', [$id, $uid]);
        flash($deleted ? 'success' : 'error', $deleted ? t('msg.deleted') : t('msg.not_found'));
        header('Location: ' . url($cfg['page']) . '?' . http_build_query(['mes' => post('mes', date('Y-m'))]));
        exit;
    }

    if ($action === 'save') {
        $form = [
            'id'           => $id,
            'descripcion'  => mb_substr(post('descripcion'), 0, 255),
            'monto'        => post('monto'),
            'fecha'        => post('fecha'),
            'id_categoria' => post('id_categoria'),
        ];
        $amount = parse_amount($form['monto']);
        $catId  = (int) $form['id_categoria'];

        $errors = [];
        if ($form['descripcion'] === '') $errors[] = t('msg.required');
        if ($amount === null)            $errors[] = t('msg.amount_invalid');
        if (!valid_date($form['fecha'])) $errors[] = t('msg.date_invalid');
        if (!category_allowed($uid, $catId, $TIPO)) $errors[] = t('msg.category_invalid');
        if ($id > 0 && !$findOwned($id)) $errors[] = t('msg.not_found');

        if (!$errors) {
            if ($id > 0) {
                db_exec(
                    "UPDATE $T SET descripcion = ?, monto = ?, fecha = ?, id_categoria = ?
                      WHERE $PK = ? AND id_usuario = ?",
                    'sdsiii',
                    [$form['descripcion'], $amount, $form['fecha'], $catId, $id, $uid]
                );
                flash('success', t('msg.updated'));
            } else {
                // Alta mediante procedimiento almacenado
                $res = db_query(
                    "CALL {$cfg['proc']}(?, ?, ?, ?, ?)",
                    'iisds',
                    [$uid, $catId, $form['descripcion'], $amount, $form['fecha']]
                );
                $ok = (int) ($res[0]['filas'] ?? 0) > 0;
                flash($ok ? 'success' : 'error', $ok ? t('msg.saved') : t('msg.category_invalid'));
            }
            header('Location: ' . url($cfg['page']) . '?' . http_build_query(['mes' => substr($form['fecha'], 0, 7)]));
            exit;
        }
        foreach ($errors as $err) {
            flash('error', $err);
        }
    }
}

/* ------------------------------ Edición ------------------------------- */
$editId = (int) get_param('edit', '0');
if ($editId > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $row = $findOwned($editId);
    if ($row) {
        $form = [
            'id'           => (int) $row[$PK],
            'descripcion'  => $row['descripcion'],
            'monto'        => $row['monto'],
            'fecha'        => $row['fecha'],
            'id_categoria' => (string) $row['id_categoria'],
        ];
    } else {
        flash('error', t('msg.not_found'));
    }
}
$editing = $form['id'] > 0;

/* ------------------------------ Filtros ------------------------------- */
$allMonths = get_param('mes') === 'all';
[$year, $month, $periodStr] = selected_period();
$filterCat = (int) get_param('cat', '0');
$search    = mb_substr(get_param('q'), 0, 100);

$where  = ['m.id_usuario = ?'];
$types  = 'i';
$params = [$uid];
if (!$allMonths) {
    $where[] = 'YEAR(m.fecha) = ? AND MONTH(m.fecha) = ?';
    $types  .= 'ii';
    array_push($params, $year, $month);
}
if ($filterCat > 0) {
    $where[] = 'm.id_categoria = ?';
    $types  .= 'i';
    $params[] = $filterCat;
}
if ($search !== '') {
    $where[] = 'm.descripcion LIKE ?';
    $types  .= 's';
    $params[] = '%' . $search . '%';
}
$whereSql = implode(' AND ', $where);

$rows = db_query(
    "SELECT m.$PK AS id, m.descripcion, m.monto, m.fecha, m.id_categoria,
            c.clave, c.nombre, c.color
       FROM $T m
       LEFT JOIN categorias c ON c.id_categoria = m.id_categoria
      WHERE $whereSql
      ORDER BY m.fecha DESC, m.$PK DESC",
    $types,
    $params
);

$total = array_sum(array_column($rows, 'monto'));
$count = count($rows);
$byCategory = [];
foreach ($rows as $r) {
    $label = $r['id_categoria'] ? category_name($r) : t('common.uncategorized');
    $byCategory[$label] = ($byCategory[$label] ?? 0) + (float) $r['monto'];
}
arsort($byCategory);
$topCategory = $byCategory ? array_key_first($byCategory) : '—';

$categories = user_categories($uid, $TIPO);
$periodLabel = $allMonths ? t('mov.all_months') : format_period($year, $month);

/* ------------------------------- Vista -------------------------------- */
$pageTitle  = t($k . 'title');
$activePage = $cfg['active'];
require __DIR__ . '/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= e(t($k . 'title')) ?></h1>
        <p class="muted"><?= e(t($k . 'subtitle')) ?></p>
    </div>
    <a class="btn btn-ghost" href="<?= url('vistas/categorias.php') ?>"><?= icon('tag', 'icon-sm') ?><?= e(t('mov.manage_categories')) ?></a>
</div>

<section class="stats-row">
    <article class="stat stat-<?= $cfg['key'] ?>">
        <span class="stat-icon"><?= icon($cfg['icon']) ?></span>
        <div><small><?= e(t($k . 'total')) ?></small><strong><?= money($total) ?></strong><em><?= e($periodLabel) ?></em></div>
    </article>
    <article class="stat">
        <span class="stat-icon"><?= icon('history') ?></span>
        <div><small><?= e(t('mov.count')) ?></small><strong><?= $count ?></strong><em><?= e(t('mov.average')) ?>: <?= money($count ? $total / $count : 0) ?></em></div>
    </article>
    <article class="stat">
        <span class="stat-icon"><?= icon('tag') ?></span>
        <div><small><?= e(t('mov.top_category')) ?></small><strong class="truncate"><?= e($topCategory) ?></strong><em><?= $byCategory ? money(reset($byCategory)) : '—' ?></em></div>
    </article>
</section>

<div class="layout-split">
    <!-- Formulario de alta / edición -->
    <section class="card form-card <?= $editing ? 'is-editing' : '' ?>" id="form">
        <header class="card-head">
            <h3><?= icon($editing ? 'edit' : 'plus', 'icon-sm') ?><?= e(t($k . ($editing ? 'edit' : 'new'))) ?></h3>
        </header>
        <form method="post" class="form" action="<?= url($cfg['page']) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">

            <label class="field">
                <span><?= e(t('common.description')) ?></span>
                <input type="text" name="descripcion" value="<?= e($form['descripcion']) ?>" maxlength="255"
                       placeholder="<?= e(t($k . 'placeholder')) ?>" required>
            </label>
            <div class="grid-2">
                <label class="field">
                    <span><?= e(t('common.amount')) ?></span>
                    <div class="input-prefix"><b><?= CURRENCY ?></b>
                        <input type="number" name="monto" value="<?= e($form['monto']) ?>" min="0.01" step="0.01" inputmode="decimal" placeholder="0.00" required>
                    </div>
                </label>
                <label class="field">
                    <span><?= e(t('common.date')) ?></span>
                    <input type="date" name="fecha" value="<?= e($form['fecha']) ?>" required>
                </label>
            </div>
            <label class="field">
                <span><?= e(t('common.category')) ?></span>
                <select name="id_categoria" required>
                    <option value=""><?= e(t('mov.select_category')) ?></option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id_categoria'] ?>" <?= (string) $c['id_categoria'] === (string) $form['id_categoria'] ? 'selected' : '' ?>>
                            <?= e($c['label']) ?><?= $c['id_usuario'] ? ' ★' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="form-actions">
                <?php if ($editing): ?>
                    <a class="btn btn-ghost" href="<?= url($cfg['page']) ?>"><?= e(t('common.cancel')) ?></a>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary btn-<?= $cfg['key'] ?>"><?= icon('check', 'icon-sm') ?><?= e(t($editing ? 'common.save_changes' : 'common.save')) ?></button>
            </div>
        </form>
    </section>

    <!-- Listado con filtros -->
    <section class="card">
        <header class="card-head">
            <h3><?= e(t($k . 'list')) ?></h3>
            <span class="badge"><?= e(t('common.records', ['n' => $count])) ?></span>
        </header>

        <form method="get" class="filters" action="<?= url($cfg['page']) ?>">
            <label class="field field-inline">
                <span class="sr-only"><?= e(t('common.month')) ?></span>
                <input type="month" name="mes" value="<?= $allMonths ? '' : e($periodStr) ?>" data-autosubmit>
            </label>
            <label class="field field-inline">
                <span class="sr-only"><?= e(t('common.category')) ?></span>
                <select name="cat" data-autosubmit>
                    <option value="0"><?= e(t('common.category')) ?>: <?= e(t('common.all')) ?></option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id_categoria'] ?>" <?= $filterCat === (int) $c['id_categoria'] ? 'selected' : '' ?>><?= e($c['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="field field-inline field-grow">
                <span class="sr-only"><?= e(t('common.search')) ?></span>
                <div class="input-icon"><?= icon('search') ?>
                    <input type="search" name="q" value="<?= e($search) ?>" placeholder="<?= e(t('common.search')) ?>…">
                </div>
            </label>
            <button class="btn btn-ghost btn-sm" type="submit"><?= icon('filter', 'icon-sm') ?><?= e(t('common.filter')) ?></button>
            <a class="btn-link" href="<?= url($cfg['page']) ?>?mes=all"><?= e(t('mov.all_months')) ?></a>
        </form>

        <?php if (!$rows): ?>
            <div class="empty">
                <?= icon($cfg['icon']) ?>
                <p><?= e(t($k . 'empty')) ?></p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th><?= e(t('common.date')) ?></th>
                        <th><?= e(t('common.description')) ?></th>
                        <th><?= e(t('common.category')) ?></th>
                        <th class="num"><?= e(t('common.amount')) ?></th>
                        <th class="actions"><span class="sr-only"><?= e(t('common.actions')) ?></span></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr class="<?= $editing && $form['id'] === (int) $r['id'] ? 'row-active' : '' ?>">
                            <td class="nowrap muted"><?= e(format_date($r['fecha'])) ?></td>
                            <td><?= e($r['descripcion']) ?></td>
                            <td>
                                <span class="cat-pill" style="--c: <?= e($r['color'] ?? '#8a94a6') ?>">
                                    <?= e($r['id_categoria'] ? category_name($r) : t('common.uncategorized')) ?>
                                </span>
                            </td>
                            <td class="num amount-<?= $cfg['key'] ?>"><?= money($TIPO === 'ingreso' ? $r['monto'] : -$r['monto']) ?></td>
                            <td class="actions">
                                <a class="icon-btn" href="<?= e(current_url_with(['edit' => $r['id']])) ?>#form" title="<?= e(t('common.edit')) ?>" aria-label="<?= e(t('common.edit')) ?>"><?= icon('edit') ?></a>
                                <form method="post" action="<?= url($cfg['page']) ?>" data-confirm="<?= e(t($k . 'confirm', ['name' => $r['descripcion']])) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <input type="hidden" name="mes" value="<?= e(substr($r['fecha'], 0, 7)) ?>">
                                    <button type="submit" class="icon-btn icon-btn-danger" title="<?= e(t('common.delete')) ?>" aria-label="<?= e(t('common.delete')) ?>"><?= icon('trash') ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="3"><?= e(t('common.total')) ?></td>
                        <td class="num"><?= money($total) ?></td>
                        <td></td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/footer.php'; ?>
