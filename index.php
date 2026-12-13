<?php
/**
 * PÁGINA DE INICIO (pública).
 *
 * Landing animada con el scroll. Las animaciones están en js/landing.js y los
 * estilos en css/landing.css. Sin JavaScript (o con "reducir movimiento" activado
 * en el sistema) el contenido se muestra completo y sin animaciones.
 *
 * Secciones:
 *   #inicio      Letra-objeto + objeto guía (la moneda del punto de la "i")
 *   #movimiento  Pantalla dividida + giro realista de la moneda
 *   #alcancia    Portal: la cámara entra en la alcancía
 *   #meta        Construcción progresiva + contador de meses
 *   #categorias  Selector de categorías con cajón de detalle
 */
require_once __DIR__ . '/includes/session.php';

$user = current_user();

// Módulos de la aplicación (franja horizontal de la sección #movimiento)
$modulos = [
    ['income',    'nav.incomes',    'land.mod_income'],
    ['expense',   'nav.expenses',   'land.mod_expense'],
    ['budget',    'nav.budgets',    'land.mod_budget'],
    ['savings',   'nav.savings',    'land.mod_savings'],
    ['tag',       'nav.categories', 'land.mod_categories'],
    ['dashboard', 'nav.dashboard',  'land.mod_dashboard'],
];

// Categorías de gasto (sección #categorias): clave, color, tipo y % sugerido
$categorias = [
    ['food',          '#e76624', 'need',  15],
    ['housing',       '#338ced', 'need',  30],
    ['transport',     '#17a597', 'need',  10],
    ['utilities',     '#d28e05', 'need',   7],
    ['health',        '#eb6263', 'need',   5],
    ['education',     '#9887ef', 'mixed',  5],
    ['entertainment', '#e24d8b', 'want',   6],
    ['shopping',      '#0aac23', 'want',   7],
    ['other_expense', '#8a94a6', 'mixed',  5],
];
$tipos = ['need' => 'land.cat_need', 'want' => 'land.cat_want', 'mixed' => 'land.cat_mixed'];

// Meta de la sección #meta: 12 meses ahorrando $250
$mesesMeta  = 12;
$aporteMes  = 250;
$hitos      = [3, 6, 9, 12];
?>
<!DOCTYPE html>
<html lang="<?= e(current_lang()) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e(t('land.hero_text')) ?>">
    <meta name="author" content="<?= e(INTEGRANTES) ?>">
    <title><?= APP_NAME ?> · <?= e(t('land.title')) ?></title>
    <link rel="icon" href="<?= url('img/favicon.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= asset('css/estilos.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/landing.css') ?>">
    <!-- Activa las animaciones solo si hay JavaScript y el usuario no pidió reducir el movimiento -->
    <script>
        if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            document.documentElement.classList.add('anim');
        }
    </script>
</head>
<body class="landing">

<a class="skip-link" href="#contenido"><?= e(t('land.skip')) ?></a>

<!-- Objeto guía: la moneda que sale del logo y baja con el scroll (mecánicas 1 y 2) -->
<div class="guide-coin" aria-hidden="true"><span class="coin-face">$</span></div>

<header class="land-header">
    <a class="brand" href="<?= url('index.php') ?>">
        <span class="brand-mark"><?= icon('logo') ?></span>
        <span class="brand-name">Fin<b>Track</b></span>
    </a>
    <nav class="land-nav" aria-label="<?= e(t('land.title')) ?>">
        <a href="#movimiento"><?= e(t('land.nav_how')) ?></a>
        <a href="#meta"><?= e(t('land.nav_goal')) ?></a>
        <a href="#categorias"><?= e(t('land.nav_categories')) ?></a>
    </nav>
    <div class="land-actions">
        <div class="lang-switch" role="group" aria-label="<?= e(t('lang.switch')) ?>">
            <?= icon('globe', 'icon-sm') ?>
            <?php foreach (AVAILABLE_LANGS as $code): ?>
                <a href="<?= e(current_url_with(['lang' => $code])) ?>" class="<?= current_lang() === $code ? 'active' : '' ?>" hreflang="<?= $code ?>"><?= strtoupper($code) ?></a>
            <?php endforeach; ?>
        </div>
        <?php if ($user): ?>
            <a class="btn btn-primary btn-sm" href="<?= url('vistas/dashboard.php') ?>"><?= e(t('land.go_dashboard')) ?></a>
        <?php else: ?>
            <a class="btn btn-ghost btn-sm" href="<?= url('vistas/login.php') ?>"><?= e(t('land.login')) ?></a>
        <?php endif; ?>
    </div>
</header>

<main id="contenido">

    <!-- ============ 1. INICIO: letra-objeto ============ -->
    <section class="hero" id="inicio">
        <p class="kicker"><?= e(t('land.hero_kicker')) ?></p>
        <h1 class="wordmark" aria-label="FinTrack">
            <span aria-hidden="true">F<span class="i-letter"><span class="i-stem"></span><span class="i-dot" data-coin-anchor></span></span>n<b>Track</b></span>
        </h1>
        <p class="hero-title"><?= e(t('land.hero_title')) ?></p>
        <p class="hero-text"><?= e(t('land.hero_text')) ?></p>
        <div class="hero-buttons">
            <?php if ($user): ?>
                <a class="btn btn-primary" href="<?= url('vistas/dashboard.php') ?>"><?= e(t('land.go_dashboard')) ?> →</a>
            <?php else: ?>
                <a class="btn btn-primary" href="<?= url('vistas/registro.php') ?>"><?= e(t('land.register')) ?> →</a>
                <a class="btn btn-ghost" href="<?= url('vistas/login.php') ?>"><?= e(t('land.login')) ?></a>
            <?php endif; ?>
        </div>
        <a class="scroll-hint" href="#movimiento"><span></span><?= e(t('land.scroll_hint')) ?></a>
    </section>

    <!-- ============ 2. MOVIMIENTO: pantalla dividida + giro realista ============ -->
    <section class="scene scene-split" id="movimiento" data-scene="split" data-hide-guide>
        <div class="scene-sticky split">
            <div class="split-top">
                <div class="scene-copy">
                    <p class="kicker"><?= e(t('land.move_kicker')) ?></p>
                    <h2><?= e(t('land.move_title')) ?></h2>
                    <p class="muted"><?= e(t('land.move_text')) ?> <?= e(t('land.hover_hint')) ?></p>
                </div>
                <div class="track">
                    <div class="coin3d" aria-hidden="true">
                        <?php for ($i = 0; $i < 7; $i++): ?><span class="coin3d-layer"></span><?php endfor; ?>
                        <span class="coin3d-face">$</span>
                    </div>
                    <div class="track-line"></div>
                </div>
            </div>
            <div class="split-bottom">
                <!-- Al pasar el cursor (o enfocar con Tab) una tarjeta se amplía y muestra su lista de detalles -->
                <ul class="strip">
                    <?php foreach ($modulos as $n => [$ico, $titulo, $texto]): ?>
                        <li class="strip-card" tabindex="0">
                            <span class="strip-num"><?= str_pad((string) ($n + 1), 2, '0', STR_PAD_LEFT) ?></span>
                            <span class="strip-icon"><?= icon($ico) ?></span>
                            <h3><?= e(t($titulo)) ?></h3>
                            <p><?= e(t($texto)) ?></p>
                            <div class="strip-more">
                                <ul>
                                    <?php foreach (t($texto . '_list') as $punto): ?>
                                        <li><?= icon('check', 'icon-sm') ?><?= e($punto) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </section>

    <!-- ============ 3. ALCANCÍA: portal ============ -->
    <section class="scene scene-portal" id="alcancia" data-scene="portal" data-hide-guide>
        <div class="scene-sticky portal">
            <div class="portal-outside">
                <div class="scene-copy center">
                    <p class="kicker"><?= e(t('land.portal_kicker')) ?></p>
                    <h2><?= e(t('land.portal_title')) ?></h2>
                    <p class="muted"><?= e(t('land.portal_text')) ?></p>
                </div>
                <!-- La ranura de la alcancía está en x=50 %, y=24 % del dibujo: es el punto por donde entra la cámara -->
                <svg class="piggy" viewBox="0 0 320 240" role="img" aria-label="<?= e(t('land.portal_piggy')) ?>">
                    <ellipse cx="160" cy="226" rx="104" ry="10" fill="rgba(0,0,0,.35)"/>
                    <path d="M72 196 l-6 26 h26 l6 -20 M222 196 l6 26 h-26 l-6 -20" fill="#c55f87"/>
                    <path d="M48 128c0-52 50-86 112-86s114 34 114 86c0 46-36 78-90 84H124c-46-4-76-34-76-84z" fill="#e27aa3"/>
                    <path d="M248 112c18-6 30 2 30 14s-10 20-26 18" fill="#e27aa3"/>
                    <ellipse cx="274" cy="126" rx="15" ry="18" fill="#f09cbd"/>
                    <circle cx="270" cy="121" r="3" fill="#8a2d55"/><circle cx="279" cy="131" r="3" fill="#8a2d55"/>
                    <path d="M86 66 l-10 -28 l32 16z" fill="#c55f87"/>
                    <circle cx="226" cy="100" r="6" fill="#3b1626"/>
                    <path d="M34 120 c-14 -4 -20 8 -12 16" stroke="#e27aa3" stroke-width="6" fill="none" stroke-linecap="round"/>
                    <rect x="134" y="52" width="52" height="9" rx="4.5" fill="#3b1626"/>
                    <circle class="piggy-coin" cx="160" cy="34" r="17" fill="#f2c14e" stroke="#b07f12" stroke-width="3"/>
                </svg>
            </div>

            <div class="portal-inside" aria-hidden="true">
                <div class="scene-copy center">
                    <h2><?= e(t('land.portal_inside')) ?></h2>
                    <p class="muted"><?= e(t('land.portal_inside_text')) ?></p>
                </div>
                <!-- Vista previa del dashboard (datos de ejemplo). --g va de 0 a 1 y hace crecer barras y montos. -->
                <div class="mini-dash">
                    <div class="kpi kpi-balance"><span><?= e(t('dash.balance')) ?></span><strong>$2,673.95</strong></div>
                    <div class="kpi kpi-income"><span><?= e(t('dash.month_income')) ?></span><strong>$1,216.20</strong></div>
                    <div class="kpi kpi-expense"><span><?= e(t('dash.month_expense')) ?></span><strong>$870.78</strong></div>
                    <div class="kpi kpi-savings"><span><?= e(t('dash.month_savings')) ?></span><strong>$80.00</strong></div>

                    <div class="mini-card mini-chart">
                        <div class="mini-head">
                            <b><?= e(t('dash.chart_trend')) ?></b>
                            <span class="mini-legend"><i class="bar-in"></i><?= e(t('chart.income')) ?> <i class="bar-out"></i><?= e(t('chart.expense')) ?></span>
                        </div>
                        <div class="mini-bars">
                            <?php
                            $barras = [[62, 48], [70, 51], [66, 58], [74, 50], [80, 63], [58, 42]];
                            foreach ($barras as $n => [$in, $out]):
                                $mesBarra = (int) date('n', strtotime('first day of -' . (5 - $n) . ' months')); ?>
                                <span>
                                    <span class="mini-pair"><i class="bar-in" style="height: <?= $in ?>%"></i><i class="bar-out" style="height: <?= $out ?>%"></i></span>
                                    <small><?= e(t('months_short')[$mesBarra - 1]) ?></small>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mini-card mini-budgets">
                        <div class="mini-head"><b><?= e(t('dash.budgets')) ?></b></div>
                        <?php foreach ([['food', 28, 'ok'], ['utilities', 93, 'warning'], ['entertainment', 100, 'over']] as [$cat, $pct, $estado]): ?>
                            <div class="mini-budget">
                                <div class="mini-budget-top">
                                    <span><?= e(t('cat.' . $cat)) ?></span>
                                    <span class="status status-<?= $estado ?>"><?= e(t('bud.status_' . $estado)) ?></span>
                                </div>
                                <div class="progress progress-<?= $estado ?>"><span style="--w: <?= $pct ?>%"></span></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="portal-dark"></div>
        </div>
    </section>

    <!-- ============ 4. META: construcción progresiva + contador ============ -->
    <section class="scene scene-goal" id="meta" data-scene="goal">
        <div class="scene-sticky goal">
            <div class="goal-stack" role="img" aria-label="<?= e(t('land.goal_stack')) ?>">
                <?php for ($i = 1; $i <= $mesesMeta; $i++): ?>
                    <div class="stack-coin" style="--i: <?= $i ?>">
                        <span class="stack-detail"><?= e(t('land.goal_month')) ?> <?= $i ?> · <?= money($i * $aporteMes) ?></span>
                    </div>
                <?php endfor; ?>
            </div>
            <div class="goal-info">
                <p class="kicker"><?= e(t('land.goal_kicker')) ?></p>
                <h2><?= e(t('land.goal_title')) ?></h2>
                <p class="muted"><?= e(t('land.goal_text')) ?></p>

                <p class="counter" data-months="<?= $mesesMeta ?>" data-step="<?= $aporteMes ?>">
                    <span class="counter-label"><?= e(t('land.goal_month')) ?></span>
                    <span class="counter-value" data-counter><?= $mesesMeta ?></span>
                    <span class="counter-label"><?= e(t('land.goal_of')) ?> <?= $mesesMeta ?></span>
                </p>
                <p class="counter-amount"><b data-amount><?= money($mesesMeta * $aporteMes) ?></b> <?= e(t('land.goal_saved')) ?> <?= money($mesesMeta * $aporteMes) ?></p>
                <div class="progress"><span data-goal-bar style="width: 100%"></span></div>

                <ol class="milestones">
                    <?php foreach ($hitos as $h): ?>
                        <li data-milestone="<?= $h ?>" class="reached">
                            <span class="milestone-dot"><?= icon('check', 'icon-sm') ?></span>
                            <span><b><?= e(t('land.goal_month')) ?> <?= $h ?></b> · <?= e(t('land.milestone_' . $h)) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </div>
    </section>

    <!-- ============ 5. CATEGORÍAS: selector con cajón ============ -->
    <section class="selector" id="categorias">
        <div class="scene-copy center">
            <p class="kicker"><?= e(t('land.cat_kicker')) ?></p>
            <h2><?= e(t('land.cat_title')) ?></h2>
            <p class="muted"><?= e(t('land.cat_text')) ?></p>
        </div>

        <div class="blocks">
            <?php foreach ($categorias as [$clave, $color, $tipo, $pct]): ?>
                <button type="button" class="block" style="--c: <?= $color ?>"
                        aria-expanded="false" aria-controls="drawer"
                        data-key="<?= $clave ?>"
                        data-name="<?= e(t('cat.' . $clave)) ?>"
                        data-desc="<?= e(t('land.cat.' . $clave)) ?>"
                        data-type="<?= e(t($tipos[$tipo])) ?>"
                        data-pct="<?= e(t('land.cat_example_val', ['pct' => $pct])) ?>"
                        data-tip="<?= e(t('land.cat.' . $clave . '_tip')) ?>">
                    <span class="block-name"><?= e(t('cat.' . $clave)) ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Cajón de detalle: se abre al hacer clic en una categoría -->
        <div class="drawer" id="drawer" role="region" aria-live="polite" aria-labelledby="drawer-title" hidden>
            <div class="drawer-inner">
                <div class="drawer-card">
                    <button type="button" class="icon-btn drawer-close" data-drawer-close aria-label="<?= e(t('land.close_drawer')) ?>"><?= icon('x') ?></button>
                    <span class="drawer-swatch"></span>
                    <h3 id="drawer-title" data-field="name"></h3>
                    <p data-field="desc"></p>
                    <dl>
                        <div><dt><?= e(t('land.cat_type')) ?></dt><dd data-field="type"></dd></div>
                        <div><dt><?= e(t('land.cat_example')) ?></dt><dd data-field="pct"></dd></div>
                    </dl>
                    <p class="drawer-tip"><?= icon('info', 'icon-sm') ?><span><b><?= e(t('land.cat_tip')) ?>:</b> <span data-field="tip"></span></span></p>
                    <p class="muted small"><?= e(t('land.cat_rule')) ?></p>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ 6. LLAMADO A LA ACCIÓN ============ -->
    <section class="cta" id="empezar">
        <h2><?= e(t('land.cta_title')) ?></h2>
        <p class="muted"><?= e(t('land.cta_text')) ?></p>
        <div class="hero-buttons">
            <?php if ($user): ?>
                <a class="btn btn-primary" href="<?= url('vistas/dashboard.php') ?>"><?= e(t('land.go_dashboard')) ?> →</a>
            <?php else: ?>
                <a class="btn btn-primary" href="<?= url('vistas/registro.php') ?>"><?= e(t('land.register')) ?> →</a>
                <a class="btn btn-ghost" href="<?= url('vistas/login.php') ?>"><?= e(t('land.login')) ?></a>
            <?php endif; ?>
        </div>
    </section>
</main>

<footer class="land-footer">
    <p><?= APP_NAME ?> &copy; <?= date('Y') ?> · <?= e(t('land.footer_course')) ?></p>
    <p><?= e(t('land.footer_by')) ?>: <span class="integrantes"><?= e(INTEGRANTES) ?></span></p>
</footer>

<script src="<?= asset('js/landing.js') ?>"></script>
</body>
</html>
