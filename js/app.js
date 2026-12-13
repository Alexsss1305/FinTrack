(function () {
    'use strict';

    document.querySelectorAll('[data-menu-toggle]').forEach(function (el) {
        el.addEventListener('click', function () {
            document.body.classList.toggle('menu-open');
        });
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') document.body.classList.remove('menu-open');
    });

    var sidebarToggle = document.querySelector('[data-sidebar-toggle]');
    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function () {
            var collapsed = document.body.classList.toggle('sidebar-collapsed');
            var label = sidebarToggle.getAttribute(collapsed ? 'data-label-expand' : 'data-label-collapse');
            sidebarToggle.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
            sidebarToggle.setAttribute('aria-label', label);
            sidebarToggle.setAttribute('title', label);
            document.cookie = 'ft_sidebar=' + (collapsed ? 'collapsed' : 'expanded') +
                '; path=/; max-age=31536000; SameSite=Lax';
        });
    }

    function closeToast(toast) {
        toast.classList.add('hide');
        setTimeout(function () { toast.remove(); }, 300);
    }
    document.querySelectorAll('.toast').forEach(function (toast, i) {
        var isError = toast.classList.contains('toast-error');
        toast.querySelector('.toast-close').addEventListener('click', function () { closeToast(toast); });
        setTimeout(function () { closeToast(toast); }, (isError ? 7000 : 4500) + i * 400);
    });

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

    document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
        el.addEventListener('change', function () {
            if (el.value !== '' || el.tagName === 'SELECT') el.form.submit();
        });
    });

    document.querySelectorAll('[data-pass-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function (ev) {
            ev.preventDefault();
            var input = btn.parentNode.querySelector('input');
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            var label = btn.getAttribute(show ? 'data-label-hide' : 'data-label-show');
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', label);
            btn.setAttribute('title', label);
            input.focus();
        });
    });

    document.querySelectorAll('[data-demo-user]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = document.querySelector('form.form');
            form.querySelector('[name="identifier"]').value = btn.getAttribute('data-demo-user');
            form.querySelector('[name="password"]').value = btn.getAttribute('data-demo-pass');
            form.querySelector('[type="submit"]').focus();
        });
    });

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    var moneda = new Intl.NumberFormat('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    function formatear(valor) {
        return (valor < 0 ? '-$' : '$') + moneda.format(Math.abs(valor));
    }
    document.querySelectorAll('[data-count]').forEach(function (el) {
        var final = parseFloat(el.getAttribute('data-count')) || 0;
        var inicio = null;
        function paso(ms) {
            if (inicio === null) inicio = ms;
            var p = Math.min(1, (ms - inicio) / 900);
            var suave = 1 - Math.pow(1 - p, 3);
            el.textContent = formatear(final * suave);
            if (p < 1) requestAnimationFrame(paso);
        }
        requestAnimationFrame(paso);
    });

    var barras = document.querySelectorAll('.progress > span');
    barras.forEach(function (barra) {
        barra.dataset.width = barra.style.width;
        barra.style.width = '0';
    });
    requestAnimationFrame(function () {
        requestAnimationFrame(function () {
            barras.forEach(function (barra, i) {
                barra.style.transition = 'width .8s cubic-bezier(.2, .8, .2, 1) ' + (i * 0.05) + 's';
                barra.style.width = barra.dataset.width;
            });
        });
    });
})();
