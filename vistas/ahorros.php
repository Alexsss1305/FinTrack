<?php
/**
 * AHORROS: metas de ahorro y sus aportaciones.
 * - Las aportaciones se registran con el procedimiento sp_registrar_aportacion,
 *   que solo inserta si la meta pertenece al usuario.
 * - Las aportaciones se descuentan del saldo disponible (ver sp_resumen_financiero).
 */
require_once __DIR__ . '/../includes/auth.php';   // protege la página

$uid  = (int) $USER['id_usuario'];
$self = url('vistas/ahorros.php');

function find_goal(int $id, int $uid): ?array
{
    return db_row('SELECT * FROM metas_ahorro WHERE id_meta = ? AND id_usuario = ?', 'ii', [$id, $uid]);
}

$form = ['id' => 0, 'nombre' => '', 'monto_objetivo' => '', 'fecha_limite' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    $id = (int) post('id', '0');
    $errors = [];

    switch ($action) {
        case 'save_goal':
            $form = [
                'id'             => $id,
                'nombre'         => mb_substr(post('nombre'), 0, 100),
                'monto_objetivo' => post('monto_objetivo'),
                'fecha_limite'   => post('fecha_limite'),
            ];
            $target = parse_amount($form['monto_objetivo']);
            if ($form['nombre'] === '') $errors[] = t('msg.name_required');
            if ($target === null)       $errors[] = t('msg.amount_invalid');
            if ($form['fecha_limite'] !== '' && !valid_date($form['fecha_limite'])) $errors[] = t('msg.date_invalid');
            if ($id > 0 && !find_goal($id, $uid)) $errors[] = t('msg.not_found');

            if (!$errors) {
                $deadline = $form['fecha_limite'] !== '' ? $form['fecha_limite'] : null;
                if ($id > 0) {
                    db_exec('UPDATE metas_ahorro SET nombre = ?, monto_objetivo = ?, fecha_limite = ?
                              WHERE id_meta = ? AND id_usuario = ?', 'sdsii',
                        [$form['nombre'], $target, $deadline, $id, $uid]);
                    flash('success', t('msg.updated'));
                } else {
                    db_exec('INSERT INTO metas_ahorro (id_usuario, nombre, monto_objetivo, fecha_limite) VALUES (?, ?, ?, ?)',
                        'isds', [$uid, $form['nombre'], $target, $deadline]);
                    flash('success', t('msg.saved'));
                }
                header('Location: ' . $self);
                exit;
            }
            break;

        case 'delete_goal':
            $ok = db_exec('DELETE FROM metas_ahorro WHERE id_meta = ? AND id_usuario = ?', 'ii', [$id, $uid]);
            flash($ok ? 'success' : 'error', $ok ? t('msg.deleted') : t('msg.not_found'));
            header('Location: ' . $self);
            exit;

        case 'contribute':
            $amount = parse_amount(post('monto'));
            $date   = post('fecha');
            $note   = mb_substr(post('nota'), 0, 255);
            if ($amount === null)  $errors[] = t('msg.amount_invalid');
            if (!valid_date($date)) $errors[] = t('msg.date_invalid');
            if (!$errors) {
                $res = db_query('CALL sp_registrar_aportacion(?, ?, ?, ?, ?)', 'iidss',
                    [$uid, $id, $amount, $date, $note !== '' ? $note : null]);
                $ok = (int) ($res[0]['filas'] ?? 0) > 0;
                flash($ok ? 'success' : 'error', $ok ? t('sav.contribution_saved') : t('msg.not_found'));
                header('Location: ' . $self . '#goal-' . $id);
                exit;
            }
            break;

        case 'delete_contribution':
            // Solo se borra si la meta de la aportación es del usuario
            $ok = db_exec('DELETE a FROM aportaciones_ahorro a
                             JOIN metas_ahorro m ON m.id_meta = a.id_meta
                            WHERE a.id_aportacion = ? AND m.id_usuario = ?', 'ii', [$id, $uid]);
            flash($ok ? 'success' : 'error', $ok ? t('msg.deleted') : t('msg.not_found'));
            header('Location: ' . $self);
            exit;
    }
    foreach ($errors as $err) {
        flash('error', $err);
    }
}

$editId = (int) get_param('edit', '0');
if ($editId > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($g = find_goal($editId, $uid)) {
        $form = [
            'id'             => (int) $g['id_meta'],
            'nombre'         => $g['nombre'],
            'monto_objetivo' => $g['monto_objetivo'],
            'fecha_limite'   => (string) $g['fecha_limite'],
        ];
    } else {
        flash('error', t('msg.not_found'));
    }
}
$editing = $form['id'] > 0;

// Metas con su total ahorrado
$goals = db_query(
    'SELECT m.id_meta, m.nombre, m.monto_objetivo, m.fecha_limite,
            COALESCE(SUM(a.monto), 0) AS ahorrado, COUNT(a.id_aportacion) AS num_aportes
       FROM metas_ahorro m
       LEFT JOIN aportaciones_ahorro a ON a.id_meta = m.id_meta
      WHERE m.id_usuario = ?
      GROUP BY m.id_meta, m.nombre, m.monto_objetivo, m.fecha_limite
      ORDER BY (COALESCE(SUM(a.monto), 0) >= m.monto_objetivo), m.creado_en DESC',
    'i',
    [$uid]
);

// Historial de aportaciones agrupado por meta
$history = [];
foreach (db_query(
    'SELECT a.id_aportacion, a.id_meta, a.monto, a.fecha, a.nota
       FROM aportaciones_ahorro a
       JOIN metas_ahorro m ON m.id_meta = a.id_meta
      WHERE m.id_usuario = ?
      ORDER BY a.fecha DESC, a.id_aportacion DESC',
    'i',
    [$uid]
) as $a) {
    $history[$a['id_meta']][] = $a;
}

$totalSaved  = array_sum(array_column($goals, 'ahorrado'));
$totalTarget = array_sum(array_column($goals, 'monto_objetivo'));
$doneCount   = count(array_filter($goals, fn($g) => $g['ahorrado'] >= $g['monto_objetivo']));

$pageTitle  = t('sav.title');
$activePage = 'ahorros';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= e(t('sav.title')) ?></h1>
        <p class="muted"><?= e(t('sav.subtitle')) ?></p>
    </div>
</div>

<section class="stats-row">
    <article class="stat stat-savings">
        <span class="stat-icon"><?= icon('savings') ?></span>
        <div><small><?= e(t('sav.total_saved')) ?></small><strong><?= money($totalSaved) ?></strong><em><?= e(t('sav.balance_note')) ?></em></div>
    </article>
    <article class="stat">
        <span class="stat-icon"><?= icon('flag') ?></span>
        <div><small><?= e(t('sav.total_target')) ?></small><strong><?= money($totalTarget) ?></strong><em><?= $totalTarget > 0 ? round($totalSaved * 100 / $totalTarget) : 0 ?>%</em></div>
    </article>
    <article class="stat stat-income">
        <span class="stat-icon"><?= icon('check-circle') ?></span>
        <div><small><?= e(t('sav.goals_done')) ?></small><strong><?= $doneCount ?> / <?= count($goals) ?></strong><em>&nbsp;</em></div>
    </article>
</section>

<div class="layout-split">
    <section class="card form-card <?= $editing ? 'is-editing' : '' ?>" id="form">
        <header class="card-head">
            <h3><?= icon($editing ? 'edit' : 'plus', 'icon-sm') ?><?= e(t($editing ? 'sav.edit' : 'sav.new')) ?></h3>
        </header>
        <form method="post" class="form" action="<?= $self ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_goal">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
            <label class="field">
                <span><?= e(t('sav.goal_name')) ?></span>
                <input type="text" name="nombre" value="<?= e($form['nombre']) ?>" maxlength="100" placeholder="<?= e(t('sav.goal_placeholder')) ?>" required>
            </label>
            <div class="grid-2">
                <label class="field">
                    <span><?= e(t('sav.target')) ?></span>
                    <div class="input-prefix"><b><?= CURRENCY ?></b>
                        <input type="number" name="monto_objetivo" value="<?= e($form['monto_objetivo']) ?>" min="0.01" step="0.01" placeholder="0.00" required>
                    </div>
                </label>
                <label class="field">
                    <span><?= e(t('sav.deadline')) ?> <em class="muted">(<?= e(t('common.optional')) ?>)</em></span>
                    <input type="date" name="fecha_limite" value="<?= e($form['fecha_limite']) ?>">
                </label>
            </div>
            <div class="form-actions">
                <?php if ($editing): ?>
                    <a class="btn btn-ghost" href="<?= $self ?>"><?= e(t('common.cancel')) ?></a>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary"><?= icon('check', 'icon-sm') ?><?= e(t($editing ? 'common.save_changes' : 'common.save')) ?></button>
            </div>
        </form>
    </section>

    <section>
        <?php if (!$goals): ?>
            <div class="card empty">
                <?= icon('savings') ?>
                <p><strong><?= e(t('sav.empty')) ?></strong></p>
                <p class="muted"><?= e(t('sav.empty_hint')) ?></p>
            </div>
        <?php else: ?>
            <div class="goal-grid">
                <?php foreach ($goals as $g):
                    $pct  = $g['monto_objetivo'] > 0 ? $g['ahorrado'] * 100 / $g['monto_objetivo'] : 0;
                    $done = $pct >= 100;
                    $left = max(0, $g['monto_objetivo'] - $g['ahorrado']);
                    if ($g['fecha_limite']) {
                        $days = (int) floor((strtotime($g['fecha_limite']) - strtotime(date('Y-m-d'))) / 86400);
                        $deadlineText = $days >= 0 ? t('sav.days_left', ['n' => $days]) : t('sav.overdue');
                    } else {
                        $days = null;
                        $deadlineText = t('sav.no_deadline');
                    }
                    $ring = min(100, $pct); ?>
                    <article class="card goal-card <?= $done ? 'goal-done' : '' ?>" id="goal-<?= (int) $g['id_meta'] ?>">
                        <header class="goal-head">
                            <div class="ring" style="--p: <?= round($ring, 1) ?>" role="img" aria-label="<?= round($pct) ?>%">
                                <span><?= round($pct) ?>%</span>
                            </div>
                            <div class="goal-title">
                                <h4 class="truncate"><?= e($g['nombre']) ?></h4>
                                <span class="status <?= $done ? 'status-ok' : 'status-neutral' ?>">
                                    <?= icon($done ? 'check-circle' : 'history', 'icon-sm') ?><?= e(t($done ? 'sav.completed' : 'sav.in_progress')) ?>
                                </span>
                            </div>
                            <div class="card-actions">
                                <a class="icon-btn" href="?edit=<?= (int) $g['id_meta'] ?>#form" title="<?= e(t('common.edit')) ?>" aria-label="<?= e(t('common.edit')) ?>"><?= icon('edit') ?></a>
                                <form method="post" action="<?= $self ?>" data-confirm="<?= e(t('sav.confirm', ['name' => $g['nombre']])) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_goal">
                                    <input type="hidden" name="id" value="<?= (int) $g['id_meta'] ?>">
                                    <button type="submit" class="icon-btn icon-btn-danger" title="<?= e(t('common.delete')) ?>" aria-label="<?= e(t('common.delete')) ?>"><?= icon('trash') ?></button>
                                </form>
                            </div>
                        </header>

                        <dl class="goal-figures">
                            <div><dt><?= e(t('sav.saved')) ?></dt><dd><?= money($g['ahorrado']) ?></dd></div>
                            <div><dt><?= e(t('sav.target')) ?></dt><dd><?= money($g['monto_objetivo']) ?></dd></div>
                            <div><dt><?= e(t('sav.remaining')) ?></dt><dd><?= money($left) ?></dd></div>
                        </dl>
                        <div class="progress progress-savings"><span style="width: <?= $ring ?>%"></span></div>
                        <p class="goal-deadline small <?= $days !== null && $days < 0 && !$done ? 'negative' : 'muted' ?>">
                            <?= icon('calendar', 'icon-sm') ?>
                            <?= $g['fecha_limite'] ? e(format_date($g['fecha_limite'])) . ' · ' : '' ?><?= e($deadlineText) ?>
                        </p>

                        <form method="post" action="<?= $self ?>" class="contrib-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="contribute">
                            <input type="hidden" name="id" value="<?= (int) $g['id_meta'] ?>">
                            <div class="input-prefix"><b><?= CURRENCY ?></b>
                                <input type="number" name="monto" min="0.01" step="0.01" placeholder="0.00" required aria-label="<?= e(t('common.amount')) ?>">
                            </div>
                            <input type="date" name="fecha" value="<?= date('Y-m-d') ?>" required aria-label="<?= e(t('common.date')) ?>">
                            <input type="text" name="nota" maxlength="255" placeholder="<?= e(t('sav.note')) ?> (<?= e(t('common.optional')) ?>)" aria-label="<?= e(t('sav.note')) ?>">
                            <button type="submit" class="btn btn-savings btn-sm"><?= icon('plus', 'icon-sm') ?><?= e(t('sav.contribute')) ?></button>
                        </form>

                        <details class="history">
                            <summary><?= icon('history', 'icon-sm') ?><?= e(t('sav.history')) ?> (<?= (int) $g['num_aportes'] ?>)</summary>
                            <?php if (empty($history[$g['id_meta']])): ?>
                                <p class="muted small"><?= e(t('sav.no_history')) ?></p>
                            <?php else: ?>
                                <ul>
                                    <?php foreach ($history[$g['id_meta']] as $a): ?>
                                        <li>
                                            <span class="muted nowrap"><?= e(format_date($a['fecha'])) ?></span>
                                            <span class="truncate"><?= e($a['nota'] ?? '') ?></span>
                                            <b><?= money($a['monto']) ?></b>
                                            <form method="post" action="<?= $self ?>" data-confirm="<?= e(t('sav.confirm_contrib', ['amount' => money($a['monto'])])) ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_contribution">
                                                <input type="hidden" name="id" value="<?= (int) $a['id_aportacion'] ?>">
                                                <button type="submit" class="icon-btn icon-btn-danger icon-btn-sm" aria-label="<?= e(t('common.delete')) ?>"><?= icon('x', 'icon-sm') ?></button>
                                            </form>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </details>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
