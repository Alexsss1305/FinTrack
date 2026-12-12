<?php
/**
 * PERFIL DE USUARIO
 *
 * Campos editables: nombre, correo, idioma preferido y contraseña.
 * La LLAVE PRIMARIA (id_usuario) y el nombre de usuario NO se pueden modificar:
 *   - en el formulario se muestran deshabilitados (solo lectura), y
 *   - en el backend el UPDATE nunca incluye esas columnas; el id se toma
 *     de la sesión, jamás de los datos enviados por el formulario.
 */
require_once __DIR__ . '/../includes/auth.php';   // protege la página

$uid  = (int) $USER['id_usuario'];
$self = url('vistas/perfil.php');
$data = ['nombre' => $USER['nombre'], 'email' => $USER['email'], 'idioma' => $USER['idioma']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    $errors = [];

    if ($action === 'profile') {
        $data = [
            'nombre' => mb_substr(post('nombre'), 0, 100),
            'email'  => mb_strtolower(post('email')),
            'idioma' => in_array(post('idioma'), AVAILABLE_LANGS, true) ? post('idioma') : DEFAULT_LANG,
        ];
        if ($data['nombre'] === '' || $data['email'] === '') $errors[] = t('msg.required');
        if ($data['email'] !== '' && (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($data['email']) > 120)) {
            $errors[] = t('msg.email_invalid');
        }
        if (!$errors && db_row('SELECT 1 FROM usuarios WHERE email = ? AND id_usuario <> ?', 'si', [$data['email'], $uid])) {
            $errors[] = t('msg.email_taken');
        }
        if (!$errors) {
            db_exec('UPDATE usuarios SET nombre = ?, email = ?, idioma = ? WHERE id_usuario = ?',
                'sssi', [$data['nombre'], $data['email'], $data['idioma'], $uid]);
            $_SESSION['lang'] = $data['idioma'];
            flash('success', t('msg.profile_saved'));
            header('Location: ' . $self);
            exit;
        }
    }

    if ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $hash = db_row('SELECT password_hash FROM usuarios WHERE id_usuario = ?', 'i', [$uid])['password_hash'];

        if ($current === '' || $new === '')            $errors[] = t('msg.required');
        elseif (!password_verify($current, $hash))      $errors[] = t('msg.password_wrong');
        elseif (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new)) $errors[] = t('msg.password_weak');
        elseif ($new !== $confirm)                      $errors[] = t('msg.password_mismatch');

        if (!$errors) {
            db_exec('UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?', 'si',
                [password_hash($new, PASSWORD_DEFAULT), $uid]);
            session_regenerate_id(true);
            flash('success', t('msg.password_changed'));
            header('Location: ' . $self);
            exit;
        }
    }

    foreach ($errors as $err) {
        flash('error', $err);
    }
}

$stats = db_row(
    'SELECT (SELECT COUNT(*) FROM ingresos WHERE id_usuario = ?) AS ingresos,
            (SELECT COUNT(*) FROM gastos WHERE id_usuario = ?) AS gastos,
            (SELECT COUNT(*) FROM metas_ahorro WHERE id_usuario = ?) AS metas',
    'iii', [$uid, $uid, $uid]
);

$pageTitle  = t('prof.title');
$activePage = 'perfil';
require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><?= e(t('prof.title')) ?></h1>
        <p class="muted"><?= e(t('prof.subtitle')) ?></p>
    </div>
</div>

<div class="profile-grid">
    <div class="profile-side">
    <!-- Tarjeta de identidad -->
    <section class="card profile-card">
        <span class="avatar avatar-xl"><?= e(initials($USER['nombre'])) ?></span>
        <h3><?= e($USER['nombre']) ?></h3>
        <p class="muted">@<?= e($USER['username']) ?></p>
        <span class="tag <?= $USER['rol'] === 'admin' ? 'tag-admin' : '' ?>"><?= icon($USER['rol'] === 'admin' ? 'shield' : 'user', 'icon-sm') ?><?= e(t('role.' . $USER['rol'])) ?></span>
        <dl class="profile-meta">
            <div><dt><?= e(t('prof.member_since')) ?></dt><dd><?= e(format_date($USER['fecha_registro'])) ?></dd></div>
            <div><dt><?= e(t('auth.email')) ?></dt><dd class="truncate"><?= e($USER['email']) ?></dd></div>
        </dl>
        <h4 class="profile-stats-title"><?= e(t('prof.stats')) ?></h4>
        <ul class="profile-stats">
            <li><b><?= (int) $stats['ingresos'] ?></b><small><?= e(t('prof.stat_incomes')) ?></small></li>
            <li><b><?= (int) $stats['gastos'] ?></b><small><?= e(t('prof.stat_expenses')) ?></small></li>
            <li><b><?= (int) $stats['metas'] ?></b><small><?= e(t('prof.stat_goals')) ?></small></li>
        </ul>
    </section>

    <!-- Cerrar sesión (POST + CSRF, igual que en el menú lateral) -->
    <section class="card session-card">
        <header class="card-head"><h3><?= icon('logout', 'icon-sm') ?><?= e(t('prof.session')) ?></h3></header>
        <p class="muted small"><?= e(t('prof.session_text')) ?></p>
        <form method="post" action="<?= url('vistas/salir.php') ?>">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-danger-ghost"><?= icon('logout', 'icon-sm') ?><?= e(t('nav.logout')) ?></button>
        </form>
    </section>
    </div>

    <div class="stack">
        <!-- Datos personales -->
        <section class="card">
            <header class="card-head"><h3><?= icon('user', 'icon-sm') ?><?= e(t('prof.personal')) ?></h3></header>
            <form method="post" class="form" action="<?= $self ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile">

                <div class="readonly-box">
                    <p class="small muted"><?= icon('lock', 'icon-sm') ?><?= e(t('prof.readonly')) ?></p>
                    <div class="grid-2">
                        <label class="field">
                            <span><?= e(t('prof.user_id')) ?></span>
                            <input type="text" value="<?= (int) $USER['id_usuario'] ?>" disabled>
                        </label>
                        <label class="field">
                            <span><?= e(t('auth.username')) ?></span>
                            <input type="text" value="<?= e($USER['username']) ?>" disabled>
                        </label>
                    </div>
                </div>

                <div class="grid-2">
                    <label class="field">
                        <span><?= e(t('auth.full_name')) ?></span>
                        <input type="text" name="nombre" value="<?= e($data['nombre']) ?>" maxlength="100" required>
                    </label>
                    <label class="field">
                        <span><?= e(t('auth.email')) ?></span>
                        <input type="email" name="email" value="<?= e($data['email']) ?>" maxlength="120" required>
                    </label>
                </div>
                <label class="field">
                    <span><?= e(t('prof.language')) ?></span>
                    <select name="idioma">
                        <option value="es" <?= $data['idioma'] === 'es' ? 'selected' : '' ?>>Español</option>
                        <option value="en" <?= $data['idioma'] === 'en' ? 'selected' : '' ?>>English</option>
                    </select>
                </label>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= icon('check', 'icon-sm') ?><?= e(t('common.save_changes')) ?></button>
                </div>
            </form>
        </section>

        <!-- Contraseña -->
        <section class="card">
            <header class="card-head"><h3><?= icon('lock', 'icon-sm') ?><?= e(t('prof.change_password')) ?></h3></header>
            <form method="post" class="form" action="<?= $self ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <label class="field">
                    <span><?= e(t('prof.current_password')) ?></span>
                    <input type="password" name="current_password" autocomplete="current-password" required>
                </label>
                <div class="grid-2">
                    <label class="field">
                        <span><?= e(t('prof.new_password')) ?></span>
                        <input type="password" name="new_password" minlength="8" autocomplete="new-password" required>
                    </label>
                    <label class="field">
                        <span><?= e(t('auth.password_confirm')) ?></span>
                        <input type="password" name="confirm_password" minlength="8" autocomplete="new-password" required>
                    </label>
                </div>
                <small class="hint hint-block"><?= e(t('auth.password_hint')) ?></small>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= icon('check', 'icon-sm') ?><?= e(t('prof.change_password')) ?></button>
                </div>
            </form>
        </section>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
