<?php
/**
 * DASHBOARD: resumen financiero del usuario autenticado.
 * Usa los procedimientos sp_resumen_financiero y sp_estado_presupuestos.
 */
require_once __DIR__ . '/../includes/auth.php';   // protege la página

$uid   = (int) $USER['id_usuario'];
$year  = (int) date('Y');
$month = (int) date('n');

// --- Totales (procedimiento almacenado) ---
$sum = db_row('CALL sp_resumen_financiero(?, ?, ?)', 'iii', [$uid, $year, $month]);
$monthNet  = $sum['ingresos_mes'] - $sum['gastos_mes'];
$savingRate = $sum['ingresos_mes'] > 0
    ? max(0, round(($sum['ingresos_mes'] - $sum['gastos_mes']) * 100 / $sum['ingresos_mes']))
    : 0;

// --- Tendencia: ingresos vs gastos de los últimos 6 meses ---
$start = date('Y-m-01', strtotime('first day of -5 months'));
$trendRaw = db_query(
    "SELECT 'i' AS t, DATE_FORMAT(fecha, '%Y-%m') AS ym, SUM(monto) AS total
       FROM ingresos WHERE id_usuario = ? AND fecha >= ? GROUP BY ym
     UNION ALL
     SELECT 'g', DATE_FORMAT(fecha, '%Y-%m'), SUM(monto)
       FROM gastos WHERE id_usuario = ? AND fecha >= ? GROUP BY DATE_FORMAT(fecha, '%Y-%m')",
    'isis',
    [$uid, $start, $uid, $start]
);
$trend = ['labels' => [], 'income' => [], 'expense' => []];
$index = [];
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime("first day of -$i months");
    $ym = date('Y-m', $ts);
    $index[$ym] = count($trend['labels']);
    $trend['labels'][]  = t('months_short')[(int) date('n', $ts) - 1] . ' ' . date('y', $ts);
    $trend['income'][]  = 0;
    $trend['expense'][] = 0;
}
foreach ($trendRaw as $r) {
    if (isset($index[$r['ym']])) {
        $trend[$r['t'] === 'i' ? 'income' : 'expense'][$index[$r['ym']]] = (float) $r['total'];
    }
}
$trend['series'] = [t('chart.income'), t('chart.expense')];

// --- Gastos del mes por categoría (máx. 7 porciones; el resto se agrupa en "Otras") ---
$catRows = db_query(
    'SELECT c.clave, c.nombre, c.color, g.id_categoria, SUM(g.monto) AS total
       FROM gastos g
       LEFT JOIN categorias c ON c.id_categoria = g.id_categoria
      WHERE g.id_usuario = ? AND YEAR(g.fecha) = ? AND MONTH(g.fecha) = ?
      GROUP BY g.id_categoria, c.clave, c.nombre, c.color
      ORDER BY total DESC',
    'iii',
    [$uid, $year, $month]
);
$donut = [];
foreach ($catRows as $i => $r) {
    if ($i < 6 || count($catRows) === 7) {
        $donut[] = [
            'label' => $r['id_categoria'] ? category_name($r) : t('common.uncategorized'),
            'value' => (float) $r['total'],
            'color' => $r['color'] ?: '#8a94a6',
        ];
    } else {
        if (!isset($other)) {
            $other = ['label' => t('cat.others'), 'value' => 0, 'color' => '#8a94a6'];
        }
        $other['value'] += (float) $r['total'];
    }
}
if (isset($other)) {
    $donut[] = $other;
}

// --- Últimas transacciones (ingresos + gastos) ---
$latest = db_query(
    "SELECT * FROM (
        SELECT 'ingreso' AS tipo, i.descripcion, i.monto, i.fecha, i.creado_en, i.id_categoria, c.clave, c.nombre, c.color
          FROM ingresos i LEFT JOIN categorias c ON c.id_categoria = i.id_categoria
         WHERE i.id_usuario = ?
        UNION ALL
        SELECT 'gasto', g.descripcion, g.monto, g.fecha, g.creado_en, g.id_categoria, c.clave, c.nombre, c.color
          FROM gastos g LEFT JOIN categorias c ON c.id_categoria = g.id_categoria
         WHERE g.id_usuario = ?
     ) t
     ORDER BY fecha DESC, creado_en DESC
     LIMIT 7",
    'ii',
    [$uid, $uid]
);

// --- Presupuestos del mes (procedimiento almacenado) ---
$budgets = db_query('CALL sp_estado_presupuestos(?, ?, ?)', 'iii', [$uid, $year, $month]);
$overCount = count(array_filter($budgets, fn($b) => (float) $b['porcentaje'] > 100));

// --- Primeros pasos: guía para cuentas nuevas (se oculta cuando todo está hecho) ---
$counts = db_row(
    'SELECT (SELECT COUNT(*) FROM ingresos     WHERE id_usuario = ?) AS ingresos,
            (SELECT COUNT(*) FROM gastos       WHERE id_usuario = ?) AS gastos,
            (SELECT COUNT(*) FROM metas_ahorro WHERE id_usuario = ?) AS metas',
    'iii',
    [$uid, $uid, $uid]
);
$steps = [
    ['start.income',  $counts['ingresos'] > 0, 'vistas/ingresos.php#form',     'income'],
    ['start.expense', $counts['gastos'] > 0,   'vistas/gastos.php#form',       'expense'],
    ['start.budget',  count($budgets) > 0,     'vistas/presupuestos.php',      'budget'],
    ['start.goal',    $counts['metas'] > 0,    'vistas/ahorros.php',           'savings'],
];
$stepsDone = count(array_filter(array_column($steps, 1)));

$pageTitle  = t('nav.dashboard');
$activePage = 'dashboard';
$useCharts  = true;
require __DIR__ . '/../includes/header.php';

$firstName = explode(' ', trim($USER['nombre']))[0];
?>
<div class="page-head">
    <div>
        <h1><?= e(t('dash.greeting', ['name' => $firstName])) ?></h1>
        <p class="muted"><?= e(t('dash.subtitle', ['date' => format_date(date('Y-m-d'))])) ?></p>
    </div>
    <div class="head-actions">
        <a class="btn btn-ghost" href="<?= url('vistas/ingresos.php') ?>#form"><?= icon('plus', 'icon-sm') ?><?= e(t('dash.add_income')) ?></a>
        <a class="btn btn-primary" href="<?= url('vistas/gastos.php') ?>#form"><?= icon('plus', 'icon-sm') ?><?= e(t('dash.add_expense')) ?></a>
    </div>
</div>

<?php if ($stepsDone < count($steps)): ?>
    <!-- Primeros pasos -->
    <section class="card onboarding">
        <header class="card-head">
            <div>
                <h3><?= e(t('start.title')) ?></h3>
                <p class="muted small"><?= e(t('start.subtitle')) ?></p>
            </div>
            <span class="onboarding-count"><?= e(t('start.progress', ['done' => $stepsDone, 'total' => count($steps)])) ?></span>
        </header>
        <div class="progress"><span style="width: <?= $stepsDone * 100 / count($steps) ?>%"></span></div>
        <ol class="steps">
            <?php foreach ($steps as $n => [$label, $done, $href, $ico]): ?>
                <li class="<?= $done ? 'done' : '' ?>">
                    <span class="step-num"><?= $done ? icon('check', 'icon-sm') : $n + 1 ?></span>
                    <span class="step-text"><?= icon($ico, 'icon-sm') ?><?= e(t($label)) ?></span>
                    <?php if ($done): ?>
                        <span class="status status-ok"><?= e(t('start.done')) ?></span>
                    <?php else: ?>
                        <a class="btn btn-ghost btn-sm" href="<?= url($href) ?>"><?= e(t('start.go')) ?> →</a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>
<?php endif; ?>

<?php if ($overCount > 0): ?>
    <div class="alert alert-danger">
        <?= icon('alert') ?>
        <p><?= e(t('dash.budget_alert', ['n' => $overCount])) ?></p>
        <a href="<?= url('vistas/presupuestos.php') ?>"><?= e(t('common.view_all')) ?> →</a>
    </div>
<?php endif; ?>

<!-- Tarjetas principales -->
<section class="kpi-grid">
    <article class="kpi kpi-balance">
        <div class="kpi-top"><span><?= e(t('dash.balance')) ?></span><span class="kpi-icon"><?= icon('wallet') ?></span></div>
        <strong class="<?= $sum['saldo'] < 0 ? 'negative' : '' ?>" data-count="<?= (float) $sum['saldo'] ?>"><?= money($sum['saldo']) ?></strong>
        <small><?= e(t('dash.balance_hint')) ?></small>
    </article>
    <article class="kpi kpi-income">
        <div class="kpi-top"><span><?= e(t('dash.total_income')) ?></span><span class="kpi-icon"><?= icon('income') ?></span></div>
        <strong data-count="<?= (float) $sum['total_ingresos'] ?>"><?= money($sum['total_ingresos']) ?></strong>
        <small><?= e(t('dash.this_month', ['amount' => money($sum['ingresos_mes'], true)])) ?></small>
    </article>
    <article class="kpi kpi-expense">
        <div class="kpi-top"><span><?= e(t('dash.total_expense')) ?></span><span class="kpi-icon"><?= icon('expense') ?></span></div>
        <strong data-count="<?= (float) $sum['total_gastos'] ?>"><?= money($sum['total_gastos']) ?></strong>
        <small><?= e(t('dash.this_month', ['amount' => money($sum['gastos_mes']) ])) ?></small>
    </article>
    <article class="kpi kpi-savings">
        <div class="kpi-top"><span><?= e(t('dash.total_savings')) ?></span><span class="kpi-icon"><?= icon('savings') ?></span></div>
        <strong data-count="<?= (float) $sum['total_ahorros'] ?>"><?= money($sum['total_ahorros']) ?></strong>
        <small><?= e(t('dash.this_month', ['amount' => money($sum['ahorros_mes'], true)])) ?></small>
    </article>
</section>

<div class="grid-dash">
    <!-- Gráfico de tendencia -->
    <section class="card span-2">
        <header class="card-head">
            <div>
                <h3><?= e(t('dash.chart_trend')) ?></h3>
                <p class="muted small"><?= e(t('dash.chart_trend_sub')) ?></p>
            </div>
            <div class="legend">
                <span><i class="swatch swatch-income"></i><?= e(t('chart.income')) ?></span>
                <span><i class="swatch swatch-expense"></i><?= e(t('chart.expense')) ?></span>
            </div>
        </header>
        <div class="chart" data-chart="bars" data-source="trend-data" role="img" aria-label="<?= e(t('dash.chart_trend')) ?>"></div>
        <script type="application/json" id="trend-data"><?= json_for_html($trend + ['currency' => CURRENCY]) ?></script>
        <table class="sr-only">
            <caption><?= e(t('dash.chart_trend')) ?></caption>
            <tr><th><?= e(t('common.month')) ?></th><th><?= e(t('chart.income')) ?></th><th><?= e(t('chart.expense')) ?></th></tr>
            <?php foreach ($trend['labels'] as $i => $label): ?>
                <tr><td><?= e($label) ?></td><td><?= money($trend['income'][$i]) ?></td><td><?= money($trend['expense'][$i]) ?></td></tr>
            <?php endforeach; ?>
        </table>
    </section>

    <!-- Resumen mensual -->
    <section class="card">
        <header class="card-head"><h3><?= e(t('dash.monthly_summary', ['period' => format_period($year, $month)])) ?></h3></header>
        <ul class="summary-list">
            <li><span><i class="dot dot-income"></i><?= e(t('dash.month_income')) ?></span><b><?= money($sum['ingresos_mes']) ?></b></li>
            <li><span><i class="dot dot-expense"></i><?= e(t('dash.month_expense')) ?></span><b><?= money($sum['gastos_mes']) ?></b></li>
            <li><span><i class="dot dot-savings"></i><?= e(t('dash.month_savings')) ?></span><b><?= money($sum['ahorros_mes']) ?></b></li>
            <li class="summary-total"><span><?= e(t('dash.month_net')) ?></span><b class="<?= $monthNet < 0 ? 'negative' : 'positive' ?>"><?= money($monthNet, true) ?></b></li>
        </ul>
        <div class="meter-block">
            <div class="meter-label"><span><?= e(t('dash.savings_rate')) ?></span><b><?= $savingRate ?>%</b></div>
            <div class="progress"><span style="width: <?= min(100, $savingRate) ?>%"></span></div>
        </div>
    </section>

    <!-- Distribución por categoría -->
    <section class="card span-2-lg donut-card">
        <header class="card-head">
            <div>
                <h3><?= e(t('dash.chart_categories')) ?></h3>
                <p class="muted small"><?= e(format_period($year, $month)) ?></p>
            </div>
        </header>
        <?php if (!$donut): ?>
            <div class="empty empty-sm"><?= icon('budget') ?><p><?= e(t('dash.no_expenses')) ?></p></div>
        <?php else: ?>
            <div class="donut-wrap">
                <div class="chart chart-donut" data-chart="donut" data-source="donut-data" role="img" aria-label="<?= e(t('dash.chart_categories')) ?>"></div>
                <ul class="donut-legend">
                    <?php $donutTotal = array_sum(array_column($donut, 'value')); ?>
                    <?php foreach ($donut as $d): ?>
                        <li>
                            <i class="swatch" style="background: <?= e($d['color']) ?>"></i>
                            <span class="truncate"><?= e($d['label']) ?></span>
                            <b><?= money($d['value']) ?></b>
                            <small><?= round($d['value'] * 100 / $donutTotal) ?>%</small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <script type="application/json" id="donut-data"><?= json_for_html(['items' => $donut, 'currency' => CURRENCY, 'totalLabel' => t('chart.total')]) ?></script>
        <?php endif; ?>
    </section>

    <!-- Presupuestos -->
    <section class="card span-2-md">
        <header class="card-head">
            <h3><?= e(t('dash.budgets')) ?></h3>
            <a class="btn-link" href="<?= url('vistas/presupuestos.php') ?>"><?= e(t('common.view_all')) ?> →</a>
        </header>
        <?php if (!$budgets): ?>
            <div class="empty empty-sm">
                <?= icon('budget') ?>
                <p><?= e(t('dash.no_budgets')) ?></p>
                <a class="btn btn-ghost btn-sm" href="<?= url('vistas/presupuestos.php') ?>"><?= e(t('dash.create_budget')) ?></a>
            </div>
        <?php else: ?>
            <ul class="budget-mini">
                <?php foreach (array_slice($budgets, 0, 5) as $b):
                    [$cls, $ico, $lbl] = budget_status((float) $b['porcentaje']); ?>
                    <li>
                        <div class="budget-mini-top">
                            <span class="truncate"><?= e(category_name($b)) ?></span>
                            <span class="status status-<?= $cls ?>"><?= icon($ico, 'icon-sm') ?><?= e(t($lbl)) ?></span>
                        </div>
                        <div class="progress progress-<?= $cls ?>"><span style="width: <?= min(100, (float) $b['porcentaje']) ?>%"></span></div>
                        <div class="budget-mini-foot muted small">
                            <span><?= money($b['gastado']) ?> <?= e(t('common.of')) ?> <?= money($b['monto_limite']) ?></span>
                            <span><?= e($b['porcentaje']) ?>%</span>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <!-- Últimas transacciones -->
    <section class="card span-3">
        <header class="card-head"><h3><?= e(t('dash.latest')) ?></h3></header>
        <?php if (!$latest): ?>
            <div class="empty empty-sm"><?= icon('history') ?><p><?= e(t('dash.no_transactions')) ?></p></div>
        <?php else: ?>
            <ul class="tx-list">
                <?php foreach ($latest as $tx): $isIn = $tx['tipo'] === 'ingreso'; ?>
                    <li>
                        <span class="tx-icon <?= $isIn ? 'tx-in' : 'tx-out' ?>"><?= icon($isIn ? 'income' : 'expense') ?></span>
                        <div class="tx-main">
                            <strong class="truncate"><?= e($tx['descripcion']) ?></strong>
                            <small class="muted"><?= e($tx['id_categoria'] ? category_name($tx) : t('common.uncategorized')) ?> · <?= e(format_date($tx['fecha'])) ?></small>
                        </div>
                        <b class="<?= $isIn ? 'amount-income' : 'amount-expense' ?>"><?= money($isIn ? $tx['monto'] : -$tx['monto'], true) ?></b>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
