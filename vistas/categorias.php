<?php
/**
 * CATEGORÍAS: las predefinidas (id_usuario NULL) son de solo lectura;
 * el usuario puede crear, editar y eliminar las suyas.
 */
require_once __DIR__ . '/../includes/auth.php';   // protege la página

$uid  = (int) $USER['id_usuario'];
$self = url('vistas/categorias.php');
$palette = ['#17a597', '#e76624', '#338ced', '#d28e05', '#e24d8b', '#0aac23', '#9887ef', '#eb6263']; // validada para el tema grafito

function find_own_category(int $id, int $uid): ?array
{
    return db_row('SELECT * FROM categorias WHERE id_categoria = ? AND id_usuario = ?', 'ii', [$id, $uid]);
}

$form = ['id' => 0, 'nombre' => '', 'tipo' => get_param('tipo') === 'ingreso' ? 'ingreso' : 'gasto', 'color' => $palette[0]];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    $id = (int) post('id', '0');

    if ($action === 'delete') {
        $cat = find_own_category($id, $uid);
        if (!$cat) {
            flash('error', t('msg.not_found'));
        } else {
            $uses = db_row(
                'SELECT (SELECT COUNT(*) FROM ingresos WHERE id_categoria = ?)
                      + (SELECT COUNT(*) FROM gastos WHERE id_categoria = ?)
                      + (SELECT COUNT(*) FROM presupuestos WHERE id_categoria = ?) AS n',
                'iii', [$id, $id, $id]
            )['n'];
            if ($uses > 0) {
                flash('error', t('msg.category_in_use', ['n' => $uses]));
            } else {
                db_exec('DELETE FROM categorias WHERE id_categoria = ? AND id_usuario = ?', 'ii', [$id, $uid]);
                flash('success', t('msg.deleted'));
            }
        }
        header('Location: ' . $self);
        exit;
    }

    if ($action === 'save') {
        $form = [
            'id'     => $id,
            'nombre' => mb_substr(post('nombre'), 0, 50),
            'tipo'   => post('tipo') === 'ingreso' ? 'ingreso' : 'gasto',
            'color'  => preg_match('/^#[0-9a-fA-F]{6}$/', post('color')) ? strtolower(post('color')) : $palette[0],
        ];
        $errors = [];
        $existing = $id > 0 ? find_own_category($id, $uid) : null;
        if ($form['nombre'] === '') $errors[] = t('msg.name_required');
        if ($id > 0 && !$existing)  $errors[] = t('msg.not_found');

        if (!$errors) {
            try {
                if ($existing) {
                    // El tipo no se cambia: evitaría que un gasto quede con categoría de ingreso
                    db_exec('UPDATE categorias SET nombre = ?, color = ? WHERE id_categoria = ? AND id_usuario = ?',
                        'ssii', [$form['nombre'], $form['color'], $id, $uid]);
                    flash('success', t('msg.updated'));
                } else {
                    db_exec('INSERT INTO categorias (id_usuario, nombre, tipo, color) VALUES (?, ?, ?, ?)',
                        'isss', [$uid, $form['nombre'], $form['tipo'], $form['color']]);
                    flash('success', t('msg.saved'));
                }
                header('Location: ' . $self);
                exit;
            } catch (mysqli_sql_exception $ex) {
                $errors[] = $ex->getCode() === 1062 ? t('msg.category_exists') : t('msg.error');
            }
        }
        foreach ($errors as $err) {
            flash('error', $err);
        }
    }
}

$editId = (int) get_param('edit', '0');
if ($editId > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($c = find_own_category($editId, $uid)) {
        $form = ['id' => (int) $c['id_categoria'], 'nombre' => $c['nombre'], 'tipo' => $c['tipo'], 'color' => $c['color']];
    } else {
        flash('error', t('msg.not_found'));
    }
}
$editing = $form['id'] > 0;

// Número de movimientos por categoría (solo del usuario actual)
$usage = [];
foreach (db_query(
    'SELECT id_categoria, COUNT(*) AS n FROM (
        SELECT id_categoria FROM ingresos WHERE id_usuario = ?
        UNION ALL
        SELECT id_categoria FROM gastos WHERE id_usuario = ?
     ) t GROUP BY id_categoria',
    'ii', [$uid, $uid]
) as $u) {
    $usage[$u['id_categoria']] = (int) $u['n'];
}

$lists = [
    'ingreso' => user_categories($uid, 'ingreso'),
    'gasto'   => user_categories($uid, 'gasto'),
];

$pageTitle  = t('cat.title');
$activePage = 'categorias';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= e(t('cat.title')) ?></h1>
        <p class="muted"><?= e(t('cat.subtitle')) ?></p>
    </div>
</div>

<div class="layout-split">
    <section class="card form-card <?= $editing ? 'is-editing' : '' ?>" id="form">
        <header class="card-head">
            <h3><?= icon($editing ? 'edit' : 'plus', 'icon-sm') ?><?= e(t($editing ? 'cat.edit' : 'cat.new')) ?></h3>
        </header>
        <form method="post" class="form" action="<?= $self ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
            <label class="field">
                <span><?= e(t('common.name')) ?></span>
                <input type="text" name="nombre" value="<?= e($form['nombre']) ?>" maxlength="50" required>
            </label>
            <fieldset class="field">
                <legend><?= e(t('common.type')) ?></legend>
                <div class="segmented">
                    <label><input type="radio" name="tipo" value="ingreso" <?= $form['tipo'] === 'ingreso' ? 'checked' : '' ?> <?= $editing ? 'disabled' : '' ?>><span><?= icon('income', 'icon-sm') ?><?= e(t('cat.type_income')) ?></span></label>
                    <label><input type="radio" name="tipo" value="gasto" <?= $form['tipo'] === 'gasto' ? 'checked' : '' ?> <?= $editing ? 'disabled' : '' ?>><span><?= icon('expense', 'icon-sm') ?><?= e(t('cat.type_expense')) ?></span></label>
                </div>
                <?php if ($editing): ?><small class="hint"><?= e(t('cat.type_locked')) ?></small><?php endif; ?>
            </fieldset>
            <fieldset class="field">
                <legend><?= e(t('common.color')) ?></legend>
                <div class="color-options">
                    <?php foreach ($palette as $hex): ?>
                        <label class="color-option" style="--c: <?= $hex ?>">
                            <input type="radio" name="color" value="<?= $hex ?>" <?= strtolower($form['color']) === $hex ? 'checked' : '' ?>>
                            <span aria-label="<?= $hex ?>"></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <div class="form-actions">
                <?php if ($editing): ?>
                    <a class="btn btn-ghost" href="<?= $self ?>"><?= e(t('common.cancel')) ?></a>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary"><?= icon('check', 'icon-sm') ?><?= e(t($editing ? 'common.save_changes' : 'common.save')) ?></button>
            </div>
        </form>
    </section>

    <div class="cat-columns">
        <?php foreach ($lists as $tipo => $cats): ?>
            <section class="card">
                <header class="card-head">
                    <h3><?= icon($tipo === 'ingreso' ? 'income' : 'expense', 'icon-sm') ?><?= e(t($tipo === 'ingreso' ? 'cat.income_list' : 'cat.expense_list')) ?></h3>
                    <span class="badge"><?= count($cats) ?></span>
                </header>
                <ul class="cat-list">
                    <?php foreach ($cats as $c): $own = $c['id_usuario'] !== null; ?>
                        <li>
                            <span class="cat-dot" style="background: <?= e($c['color']) ?>"></span>
                            <span class="truncate"><?= e($c['label']) ?></span>
                            <span class="tag <?= $own ? 'tag-custom' : '' ?>"><?= e(t($own ? 'cat.custom' : 'cat.predefined')) ?></span>
                            <small class="muted"><?= $usage[$c['id_categoria']] ?? 0 ?></small>
                            <?php if ($own): ?>
                                <span class="cat-actions">
                                    <a class="icon-btn icon-btn-sm" href="?edit=<?= (int) $c['id_categoria'] ?>#form" aria-label="<?= e(t('common.edit')) ?>" title="<?= e(t('common.edit')) ?>"><?= icon('edit', 'icon-sm') ?></a>
                                    <form method="post" action="<?= $self ?>" data-confirm="<?= e(t('cat.confirm', ['name' => $c['label']])) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $c['id_categoria'] ?>">
                                        <button type="submit" class="icon-btn icon-btn-sm icon-btn-danger" aria-label="<?= e(t('common.delete')) ?>" title="<?= e(t('common.delete')) ?>"><?= icon('trash', 'icon-sm') ?></button>
                                    </form>
                                </span>
                            <?php else: ?>
                                <span class="cat-actions"><?= icon('lock', 'icon-sm muted') ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endforeach; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
