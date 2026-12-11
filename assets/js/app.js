/**
 * FinTrack · Interacciones generales (JavaScript nativo, sin librerías).
 *  - Menú lateral en móviles
 *  - Notificaciones (toasts) que se cierran solas
 *  - Modal de confirmación para formularios con data-confirm
 *  - Filtros que se envían automáticamente (data-autosubmit)
 */
(function () {
    'use strict';

    // --- Menú lateral (móvil / tablet) ---
    document.querySelectorAll('[data-menu-toggle]').forEach(function (el) {
        el.addEventListener('click', function () {
            document.body.classList.toggle('menu-open');
        });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') document.body.classList.remove('menu-open');
    });

    // --- Notificaciones ---
    function closeToast(toast) {
        toast.classList.add('hide');
        setTimeout(function () { toast.remove(); }, 300);
    }
    document.querySelectorAll('.toast').forEach(function (toast, i) {
        var isError = toast.classList.contains('toast-error');
        toast.querySelector('.toast-close').addEventListener('click', function () { closeToast(toast); });
        setTimeout(function () { closeToast(toast); }, (isError ? 7000 : 4500) + i * 400);
    });

    // --- Confirmación de acciones destructivas ---
    var modal = document.getElementById('confirm-modal');
    var pendingForm = null;

    function openModal(form) {
        pendingForm = form;
        document.getElementById('confirm-text').textContent = form.getAttribute('data-confirm');
        modal.hidden = false;
        modal.querySelector('[data-confirm-ok]').focus();
    }
    function closeModal() {
        modal.hidden = true;
        pendingForm = null;
    }

    if (modal) {
        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                if (form.dataset.confirmed === '1') return;
                e.preventDefault();
                openModal(form);
            });
        });
        modal.querySelector('[data-confirm-cancel]').addEventListener('click', closeModal);
        modal.querySelector('[data-confirm-ok]').addEventListener('click', function () {
            if (!pendingForm) return;
            pendingForm.dataset.confirmed = '1';
            pendingForm.submit();
        });
        modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !modal.hidden) closeModal();
        });
    }

    // --- Filtros automáticos ---
    document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () {
            if (el.value !== '' || el.tagName === 'SELECT') el.form.submit();
        });
    });
})();
