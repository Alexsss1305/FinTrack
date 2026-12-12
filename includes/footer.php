<?php
/** Cierre de las páginas privadas: notificaciones, modal de confirmación y scripts. */
?>
    </main>
    <footer class="app-footer">
        <span>© <?= date('Y') ?> <?= APP_NAME ?> · <?= e(t('app.tagline')) ?></span>
    </footer>
</div>

<?php require __DIR__ . '/toasts.php'; ?>

<!-- Modal de confirmación para acciones destructivas (usado por formularios con data-confirm) -->
<div class="modal" id="confirm-modal" hidden>
    <div class="modal-card" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-text">
        <span class="modal-icon"><?= icon('alert') ?></span>
        <h3 id="confirm-title"><?= e(t('common.confirm_title')) ?></h3>
        <p id="confirm-text"></p>
        <div class="modal-actions">
            <button type="button" class="btn btn-ghost" data-confirm-cancel><?= e(t('common.cancel')) ?></button>
            <button type="button" class="btn btn-danger" data-confirm-ok><?= icon('trash', 'icon-sm') ?><?= e(t('common.confirm_yes')) ?></button>
        </div>
    </div>
</div>

<script src="<?= asset('assets/js/app.js') ?>"></script>
<?php if (!empty($useCharts)): ?>
<script src="<?= asset('assets/js/charts.js') ?>"></script>
<?php endif; ?>
</body>
</html>
