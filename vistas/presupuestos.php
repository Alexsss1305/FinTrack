<?php
/**
 * PRESUPUESTOS: límites de gasto mensuales por categoría.
 * - Crear/actualizar: procedimiento sp_guardar_presupuesto
 * - Estado (gastado, disponible, %): procedimiento sp_estado_presupuestos
 */
require_once __DIR__ . '/../includes/auth.php';   // protege la página

$uid = (int) $USER['id_usuario'];
[$year, $month, $periodStr] = selected_period();
$back = url('vistas/presupuestos.php') . '?mes=';

/** Presupuesto del usuario actual o null. */
function find_budget(int $id, int $uid): ?array
{
    return db_row('SELECT * FROM presupuestos WHERE id_presupuesto = ? AND id_usuario = ?', 'ii', [$id, $uid]);
}

$form = ['id' => 0, 'id_categoria' => '', 'monto_limite' => '', 'periodo' => $periodStr];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    $id = (int) post('id', '0');

    if ($action === 'delete') {
        $ok = db_exec('DELETE FROM presupuestos WHERE id_presupuesto = ? AND id_usuario = ?', 'ii', [$id, $uid]);
        flash($ok ? 'success' : 'error', $ok ? t('msg.deleted') : t('msg.not_found'));
        header('Location: ' . $back . urlencode(post('periodo', $periodStr)));
        exit;
    }

    if ($action === 'save') {
        $form = [
            'id'           => $id,
            'id_categoria' => post('id_categoria'),
            'monto_limite' => post('monto_limite'),
            'periodo'      => post('periodo'),
        ];
        $limit = parse_amount($form['monto_limite']);
        $catId = (int) $form['id_categoria'];
        $validPeriod = preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $form['periodo'], $pm) === 1;

        $errors = [];
        if ($limit === null) $errors[] = t('msg.amount_invalid');
        if (!$validPeriod)   $errors[] = t('msg.date_invalid');
        if (!category_allowed($uid, $catId, 'gasto')) $errors[] = t('msg.category_invalid');
        if ($id > 0 && !find_budget($id, $uid)) $errors[] = t('msg.not_found');

        if (!$errors) {
            [$py, $pmo] = [(int) $pm[1], (int) $pm[2]];
            try {
                if ($id > 0) {
                    db_exec(
                        'UPDATE presupuestos SET id_categoria = ?, anio = ?, mes = ?, monto_limite = ?
                          WHERE id_presupuesto = ? AND id_usuario = ?',
                        'iiidii',
                        [$catId, $py, $pmo, $limit, $id, $uid]
                    );
                    flash('success', t('msg.updated'));
                } else {
                    // Crea o actualiza el límite si ya existía para esa categoría y mes
                    db_query('CALL sp_guardar_presupuesto(?, ?, ?, ?, ?)', 'iiiid', [$uid, $catId, $py, $pmo, $limit]);
                    flash('success', t('msg.saved'));
                }
                header('Location: ' . $back . urlencode($form['periodo']));
                exit;
            } catch (mysqli_sql_exception $ex) {
                // 1062: al editar, ya existe otro presupuesto para esa categoría y mes
                $errors[] = $ex->getCode() === 1062 ? t('bud.duplicate') : t('msg.error');
            }
        }
        foreach ($errors as $err) {
            flash('error', $err);
        }
    }
}

$editId = (int) get_param('edit', '0');
if ($editId > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($b = find_budget($editId, $uid)) {
        $form = [
            'id'           => (int) $b['id_presupuesto'],
            'id_categoria' => (string) $b['id_categoria'],
            'monto_limite' => $b['monto_limite'],
            'periodo'      => sprintf('%04d-%02d', $b['anio'], $b['mes']),
        ];
    } else {
        flash('error', t('msg.not_found'));
    }
}
$editing = $form['id'] > 0;

$budgets    = db_query('CALL sp_estado_presupuestos(?, ?, ?)', 'iii', [$uid, $year, $month]);
$categories = user_categories($uid, 'gasto');

$totLimit = array_sum(array_column($budgets, 'monto_limite'));
$totSpent = array_sum(array_column($budgets, 'gastado'));
$exceeded = array_filter($budgets, fn($b) => (float) $b['porcentaje'] > 100);

$pageTitle  = t('bud.title');
$activePage = 'presupuestos';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= e(t('bud.title')) ?></h1>
        <p class="muted"><?= e(t('bud.subtitle')) ?></p>
    </div>
    <form method="get" class="period-picker">
        <?= icon('calendar', 'icon-sm') ?>
        <label class="sr-only" for="mes"><?= e(t('bud.period')) ?></label>
        <input type="month" id="mes" name="mes" value="<?= e($periodStr) ?>" data-autosubmit>
    </form>
</div>

<?php if ($exceeded): ?>
    <div class="alert alert-danger">
        <?= icon('alert') ?>
        <p><?= e(t('bud.alert_over', ['list' => implode(', ', array_map('category_name', $exceeded))])) ?></p>
    </div>
<?php endif; ?>

<section class="stats-row">
    <article class="stat">
        <span class="stat-icon"><?= icon('budget') ?></span>
        <div><small><?= e(t('bud.total_budget')) ?></small><strong><?= money($totLimit) ?></strong><em><?= e(format_period($year, $month)) ?></em></div>
    </article>
    <article class="stat stat-expense">
        <span class="stat-icon"><?= icon('expense') ?></span>
        <div><small><?= e(t('bud.total_spent')) ?></small><strong><?= money($totSpent) ?></strong><em><?= $totLimit > 0 ? round($totSpent * 100 / $totLimit) : 0 ?>%</em></div>
    </article>
    <article class="stat stat-income">
        <span class="stat-icon"><?= icon('wallet') ?></span>
        <div><small><?= e(t('bud.total_remaining')) ?></small><strong class="<?= $totLimit - $totSpent < 0 ? 'negative' : '' ?>"><?= money($totLimit - $totSpent) ?></strong><em><?= e(t('common.records', ['n' => count($budgets)])) ?></em></div>
    </article>
</section>

<div class="layout-split">
    <section class="card form-card <?= $editing ? 'is-editing' : '' ?>" id="form">
        <header class="card-head">
            <h3><?= icon($editing ? 'edit' : 'plus', 'icon-sm') ?><?= e(t($editing ? 'bud.edit' : 'bud.new')) ?></h3>
        </header>
        <form method="post" class="form" action="<?= url('vistas/presupuestos.php') ?>?mes=<?= e($periodStr) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
            <label class="field">
                <span><?= e(t('common.category')) ?></span>
                <select name="id_categoria" required>
                    <option value=""><?= e(t('mov.select_category')) ?></option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id_categoria'] ?>" <?= (string) $c['id_categoria'] === (string) $form['id_categoria'] ? 'selected' : '' ?>><?= e($c['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <div class="grid-2">
                <label class="field">
                    <span><?= e(t('bud.limit')) ?></span>
                    <div class="input-prefix"><b><?= CURRENCY ?></b>
                        <input type="number" name="monto_limite" value="<?= e($form['monto_limite']) ?>" min="0.01" step="0.01" placeholder="0.00" required>
                    </div>
                </label>
                <label class="field">
                    <span><?= e(t('bud.period')) ?></span>
                    <input type="month" name="periodo" value="<?= e($form['periodo']) ?>" required>
                </label>
            </div>
            <?php if (!$editing): ?><small class="hint hint-block"><?= e(t('bud.form_hint')) ?></small><?php endif; ?>
            <div class="form-actions">
                <?php if ($editing): ?>
                    <a class="btn btn-ghost" href="<?= url('vistas/presupuestos.php') ?>?mes=<?= e($periodStr) ?>"><?= e(t('common.cancel')) ?></a>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary"><?= icon('check', 'icon-sm') ?><?= e(t($editing ? 'common.save_changes' : 'common.save')) ?></button>
            </div>
        </form>
    </section>

    <section>
        <?php if (!$budgets): ?>
            <div class="card empty">
                <?= icon('budget') ?>
                <p><strong><?= e(t('bud.empty', ['period' => format_period($year, $month)])) ?></strong></p>
                <p class="muted"><?= e(t('bud.empty_hint')) ?></p>
            </div>
        <?php else: ?>
            <div class="budget-grid">
                <?php foreach ($budgets as $b):
                    [$cls, $ico, $lbl] = budget_status((float) $b['porcentaje']);
                    $name = category_name($b); ?>
                    <article class="card budget-card budget-<?= $cls ?>">
                        <header class="budget-head">
                            <span class="cat-dot" style="background: <?= e($b['color']) ?>"></span>
                            <h4 class="truncate"><?= e($name) ?></h4>
                            <span class="status status-<?= $cls ?>"><?= icon($ico, 'icon-sm') ?><?= e(t($lbl)) ?></span>
                        </header>
                        <div class="budget-amounts">
                            <strong><?= money($b['gastado']) ?></strong>
                            <span class="muted">/ <?= money($b['monto_limite']) ?></span>
                        </div>
                        <div class="progress progress-lg progress-<?= $cls ?>"><span style="width: <?= min(100, (float) $b['porcentaje']) ?>%"></span></div>
                        <div class="budget-foot">
                            <span class="small <?= $b['disponible'] < 0 ? 'negative' : 'muted' ?>">
                                <?= $b['disponible'] < 0
                                    ? e(t('bud.exceeded_by', ['amount' => money(-$b['disponible'])]))
                                    : e(t('bud.remaining')) . ': ' . money($b['disponible']) ?>
                            </span>
                            <b><?= e($b['porcentaje']) ?>%</b>
                        </div>
                        <div class="card-actions">
                            <a class="icon-btn" href="?mes=<?= e($periodStr) ?>&edit=<?= (int) $b['id_presupuesto'] ?>#form" title="<?= e(t('common.edit')) ?>" aria-label="<?= e(t('common.edit')) ?>"><?= icon('edit') ?></a>
                            <form method="post" action="<?= url('vistas/presupuestos.php') ?>" data-confirm="<?= e(t('bud.confirm', ['name' => $name])) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $b['id_presupuesto'] ?>">
                                <input type="hidden" name="periodo" value="<?= e($periodStr) ?>">
                                <button type="submit" class="icon-btn icon-btn-danger" title="<?= e(t('common.delete')) ?>" aria-label="<?= e(t('common.delete')) ?>"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
