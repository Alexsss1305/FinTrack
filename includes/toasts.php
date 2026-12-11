<?php
/** Notificaciones visuales (éxito / error / aviso) a partir de los mensajes flash. */
$toastIcons = ['success' => 'check-circle', 'error' => 'x-circle', 'warning' => 'alert', 'info' => 'info'];
?>
<div class="toasts" aria-live="polite">
    <?php foreach (take_flashes() as $f): ?>
        <div class="toast toast-<?= e($f['type']) ?>" role="status">
            <?= icon($toastIcons[$f['type']] ?? 'info') ?>
            <p><?= e($f['message']) ?></p>
            <button type="button" class="toast-close" aria-label="<?= e(t('common.close')) ?>"><?= icon('x', 'icon-sm') ?></button>
        </div>
    <?php endforeach; ?>
</div>
