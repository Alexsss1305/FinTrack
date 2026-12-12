<?php
/**
 * Inicio de sesión. Acepta nombre de usuario o correo y valida con password_verify().
 */
require_once __DIR__ . '/../includes/session.php';

if (current_user() !== null) {
    redirect('vistas/dashboard.php');
}

$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = post('identifier');
    $password   = $_POST['password'] ?? '';

    if ($identifier === '' || !is_string($password) || $password === '') {
        flash('error', t('msg.required'));
    } else {
        $user = db_row(
            'SELECT id_usuario, username, nombre, password_hash, idioma
               FROM usuarios WHERE username = ? OR email = ? LIMIT 1',
            'ss',
            [$identifier, $identifier]
        );

        if ($user && password_verify($password, $user['password_hash'])) {
            // Si el algoritmo de hash por defecto cambió, se actualiza el hash guardado
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                db_exec('UPDATE usuarios SET password_hash = ? WHERE id_usuario = ?', 'si',
                    [password_hash($password, PASSWORD_DEFAULT), $user['id_usuario']]);
            }
            login_user($user);
            flash('success', t('msg.welcome', ['name' => $user['nombre']]));
            redirect('vistas/dashboard.php');
        }

        usleep(300000); // pequeña pausa ante credenciales incorrectas (frena ataques de fuerza bruta)
        flash('error', t('msg.login_failed'));
    }
}

$pageTitle = t('auth.login_title');
require __DIR__ . '/../includes/guest_header.php';
?>
<h1><?= e(t('auth.login_title')) ?></h1>
<p class="muted"><?= e(t('auth.login_subtitle')) ?></p>

<form method="post" class="form" novalidate>
    <?= csrf_field() ?>
    <label class="field">
        <span><?= e(t('auth.user_or_email')) ?></span>
        <div class="input-icon">
            <?= icon('user') ?>
            <input type="text" name="identifier" value="<?= e($identifier) ?>" autocomplete="username" required autofocus>
        </div>
    </label>
    <label class="field">
        <span><?= e(t('auth.password')) ?></span>
        <div class="input-icon">
            <?= icon('lock') ?>
            <input type="password" name="password" autocomplete="current-password" required>
        </div>
    </label>
    <button type="submit" class="btn btn-primary btn-block"><?= e(t('auth.login_btn')) ?></button>
</form>

<p class="auth-switch"><?= e(t('auth.no_account')) ?> <a href="<?= url('vistas/registro.php') ?>"><?= e(t('auth.register_link')) ?></a></p>
<?php require __DIR__ . '/../includes/guest_footer.php'; ?>
