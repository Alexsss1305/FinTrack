<?php
/**
 * Registro de nuevos usuarios (rol 'usuario').
 * La contraseña se guarda con password_hash() y el alta se hace con el
 * procedimiento almacenado sp_registrar_usuario.
 */
require_once __DIR__ . '/../includes/session.php';

if (current_user() !== null) {
    redirect('vistas/dashboard.php');
}

$data = ['username' => '', 'nombre' => '', 'email' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'username' => post('username'),
        'nombre'   => post('nombre'),
        'email'    => mb_strtolower(post('email')),
    ];
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['password_confirm'] ?? '');

    if ($data['username'] === '' || $data['nombre'] === '' || $data['email'] === '' || $password === '') {
        $errors[] = t('msg.required');
    }
    if ($data['username'] !== '' && !preg_match('/^[A-Za-z0-9_.]{3,30}$/', $data['username'])) {
        $errors[] = t('msg.username_invalid');
    }
    if ($data['email'] !== '' && (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($data['email']) > 120)) {
        $errors[] = t('msg.email_invalid');
    }
    if (mb_strlen($data['nombre']) > 100) {
        $data['nombre'] = mb_substr($data['nombre'], 0, 100);
    }
    if ($password !== '' && (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password))) {
        $errors[] = t('msg.password_weak');
    }
    if ($password !== $confirm) {
        $errors[] = t('msg.password_mismatch');
    }

    if (!$errors) {
        if (db_row('SELECT 1 FROM usuarios WHERE username = ?', 's', [$data['username']])) {
            $errors[] = t('msg.username_taken');
        }
        if (db_row('SELECT 1 FROM usuarios WHERE email = ?', 's', [$data['email']])) {
            $errors[] = t('msg.email_taken');
        }
    }

    if (!$errors) {
        try {
            db_query('CALL sp_registrar_usuario(?, ?, ?, ?, ?)', 'sssss', [
                $data['username'],
                $data['nombre'],
                $data['email'],
                password_hash($password, PASSWORD_DEFAULT),
                current_lang(),
            ]);
            flash('success', t('msg.registered'));
            redirect('vistas/login.php');
        } catch (mysqli_sql_exception $ex) {
            // 1062 = clave duplicada (registro simultáneo con el mismo usuario/correo)
            $errors[] = $ex->getCode() === 1062 ? t('msg.username_taken') : t('msg.error');
        }
    }

    foreach ($errors as $err) {
        flash('error', $err);
    }
}

$pageTitle = t('auth.register_title');
require __DIR__ . '/../includes/guest_header.php';
?>
<h1><?= e(t('auth.register_title')) ?></h1>
<p class="muted"><?= e(t('auth.register_subtitle')) ?></p>

<form method="post" class="form" novalidate>
    <?= csrf_field() ?>
    <label class="field">
        <span><?= e(t('auth.full_name')) ?></span>
        <div class="input-icon"><?= icon('user') ?>
            <input type="text" name="nombre" value="<?= e($data['nombre']) ?>" maxlength="100" autocomplete="name" required autofocus>
        </div>
    </label>
    <label class="field">
        <span><?= e(t('auth.username')) ?></span>
        <div class="input-icon"><?= icon('shield') ?>
            <input type="text" name="username" value="<?= e($data['username']) ?>" maxlength="30" pattern="[A-Za-z0-9_.]{3,30}" autocomplete="username" required>
        </div>
        <small class="hint"><?= e(t('auth.username_hint')) ?></small>
    </label>
    <label class="field">
        <span><?= e(t('auth.email')) ?></span>
        <div class="input-icon"><?= icon('mail') ?>
            <input type="email" name="email" value="<?= e($data['email']) ?>" maxlength="120" autocomplete="email" required>
        </div>
    </label>
    <div class="grid-2">
        <label class="field">
            <span><?= e(t('auth.password')) ?></span>
            <div class="input-icon"><?= icon('lock') ?>
                <input type="password" name="password" minlength="8" autocomplete="new-password" required>
            </div>
        </label>
        <label class="field">
            <span><?= e(t('auth.password_confirm')) ?></span>
            <div class="input-icon"><?= icon('lock') ?>
                <input type="password" name="password_confirm" minlength="8" autocomplete="new-password" required>
            </div>
        </label>
    </div>
    <small class="hint hint-block"><?= e(t('auth.password_hint')) ?></small>
    <button type="submit" class="btn btn-primary btn-block"><?= e(t('auth.register_btn')) ?></button>
</form>

<p class="auth-switch"><?= e(t('auth.have_account')) ?> <a href="<?= url('vistas/login.php') ?>"><?= e(t('auth.login_link')) ?></a></p>
<?php require __DIR__ . '/../includes/guest_footer.php'; ?>
