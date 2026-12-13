(function () {
    'use strict';

    var animar = document.documentElement.classList.contains('anim');

    function limitar(v, min, max) { return Math.min(max, Math.max(min, v)); }
    function mezclar(a, b, f) { return a + (b - a) * f; }
    function suave(f) { return f * f * (3 - 2 * f); }
    function tramo(p, desde, hasta) { return limitar((p - desde) / (hasta - desde), 0, 1); }

    var cajon = document.getElementById('drawer');
    var bloques = document.querySelectorAll('.block');
    var bloqueAbierto = null;

    function abrirCajon(bloque) {
        ['name', 'desc', 'type', 'pct', 'tip'].forEach(function (campo) {
            cajon.querySelector('[data-field="' + campo + '"]').textContent = bloque.dataset[campo];
        });
        cajon.style.setProperty('--c', bloque.style.getPropertyValue('--c'));
        bloques.forEach(function (b) { b.setAttribute('aria-expanded', b === bloque ? 'true' : 'false'); });
        cajon.inert = false;
        cajon.classList.add('open');
        bloqueAbierto = bloque;
        setTimeout(function () {
            var r = cajon.getBoundingClientRect();
            if (r.bottom > window.innerHeight) {
                window.scrollBy({ top: r.bottom - window.innerHeight + 24, behavior: 'smooth' });
            }
            if (animar) medir();
        }, 420);
    }

    function cerrarCajon() {
        cajon.classList.remove('open');
        cajon.inert = true;
        bloques.forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
        if (bloqueAbierto) bloqueAbierto.focus();
        bloqueAbierto = null;
        if (animar) setTimeout(medir, 420);
    }

    if (cajon) {
        cajon.hidden = false;
        cajon.inert = true;
        bloques.forEach(function (bloque) {
            bloque.addEventListener('click', function () {
                if (bloqueAbierto === bloque) cerrarCajon(); else abrirCajon(bloque);
            });
        });
        cajon.querySelector('[data-drawer-close]').addEventListener('click', cerrarCajon);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && bloqueAbierto) cerrarCajon();
        });
    }

    if (!animar) return;

    var moneda = document.querySelector('.guide-coin');
    var ancla = document.querySelector('[data-coin-anchor]');
    var escenasOcultan = document.querySelectorAll('[data-hide-guide]');

    var escenaSplit = document.querySelector('[data-scene="split"]');
    var pista = escenaSplit.querySelector('.track');
    var moneda3d = escenaSplit.querySelector('.coin3d');
    var franja = escenaSplit.querySelector('.strip');
    var contenedorFranja = escenaSplit.querySelector('.split-bottom');

    var escenaPortal = document.querySelector('[data-scene="portal"]');
    var afuera = escenaPortal.querySelector('.portal-outside');
    var textoAfuera = afuera.querySelector('.scene-copy');
    var cerdito = afuera.querySelector('.piggy');
    var monedaCerdito = afuera.querySelector('.piggy-coin');
    var adentro = escenaPortal.querySelector('.portal-inside');
    var miniDash = adentro.querySelector('.mini-dash');
    var oscuro = escenaPortal.querySelector('.portal-dark');

    var escenaMeta = document.querySelector('[data-scene="goal"]');
    var monedasPila = escenaMeta.querySelectorAll('.stack-coin');
    var contador = escenaMeta.querySelector('.counter');
    var txtContador = escenaMeta.querySelector('[data-counter]');
    var txtMonto = escenaMeta.querySelector('[data-amount]');
    var barraMeta = escenaMeta.querySelector('[data-goal-bar]');
    var hitos = escenaMeta.querySelectorAll('[data-milestone]');
    var N = parseInt(contador.dataset.months, 10);
    var aporte = parseFloat(contador.dataset.step);
    var formatoMonto = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });

    var m = {};

    function medirEscena(escena) {
        var r = escena.getBoundingClientRect();
        var top = r.top + window.scrollY;
        return { top: top, alto: escena.offsetHeight, recorrido: escena.offsetHeight - window.innerHeight };
    }

    function medir() {
        m.vw = window.innerWidth;
        m.vh = window.innerHeight;

        var tamano = (m.vw < 600 ? 32 : 44) + 'px';
        moneda.style.width = moneda.style.height = moneda.style.fontSize = tamano;
        m.alturaPagina = document.documentElement.scrollHeight - m.vh;

        var r = ancla.getBoundingClientRect();
        m.ancla = { x: r.left + window.scrollX, y: r.top + window.scrollY, d: r.width };

        m.split = medirEscena(escenaSplit);
        m.portal = medirEscena(escenaPortal);
        m.meta = medirEscena(escenaMeta);
        m.ocultan = Array.prototype.map.call(escenasOcultan, medirEscena);

        m.diametro = moneda3d.offsetWidth;
        m.anchoPista = pista.clientWidth;
        m.sobranteFranja = Math.max(0, franja.scrollWidth - contenedorFranja.clientWidth);
        ultimoScroll = -1;
    }

    function progreso(esc, s) {
        return esc.recorrido > 0 ? limitar((s - esc.top) / esc.recorrido, 0, 1) : 0;
    }

    var guiaOculta = null;

    function dibujarGuia(t, s) {
        var pPagina = m.alturaPagina > 0 ? limitar(s / m.alturaPagina, 0, 1) : 0;

        var dFinal = m.vw < 600 ? 32 : 44;
        var rielX = m.vw - dFinal - (m.vw < 600 ? 10 : 26);
        var rielY = m.vh * (0.16 + 0.68 * pPagina);

        var despegue = suave(limitar(s / (m.vh * 0.6), 0, 1));
        var escala = mezclar(m.ancla.d, dFinal, despegue) / dFinal;
        var x = mezclar(m.ancla.x, rielX, despegue);
        var y = mezclar(m.ancla.y - s, rielY, despegue);

        var balanceo = Math.sin(t * 1.25) * 0.014;
        x += balanceo * m.vw * despegue;
        var giro = balanceo * 360 * despegue;

        moneda.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0) scale(' + escala + ') rotate(' + giro + 'deg)';

        var centro = s + m.vh * 0.5;
        var oculta = m.ocultan.some(function (esc) { return centro > esc.top && centro < esc.top + esc.alto; });
        if (oculta !== guiaOculta) {
            moneda.classList.toggle('is-hidden', oculta);
            guiaOculta = oculta;
        }
    }

    function dibujarSplit(s) {
        var p = progreso(m.split, s);

        var radio = m.diametro / 2;
        var distancia = p * (m.anchoPista - m.diametro);
        var grados = (distancia / radio) * 180 / Math.PI;
        moneda3d.style.transform = 'translateX(' + distancia + 'px) rotateY(-28deg) rotateZ(' + grados + 'deg)';

        franja.style.transform = 'translateX(' + (-p * m.sobranteFranja) + 'px)';
    }

    var estabaDentro = null;

    function dibujarPortal(s) {
        var p = progreso(m.portal, s);

        var caida = suave(tramo(p, 0, 0.15));
        monedaCerdito.style.transform = 'translateY(' + (caida * 30) + 'px)';
        monedaCerdito.style.opacity = 1 - tramo(p, 0.12, 0.17);
        textoAfuera.style.opacity = 1 - tramo(p, 0.03, 0.15);

        var zoom = Math.pow(tramo(p, 0.12, 0.48), 2.2);
        cerdito.style.transform = 'scale(' + (1 + zoom * 13) + ')';

        var negro = p < 0.48 ? tramo(p, 0.30, 0.46) : 1 - tramo(p, 0.50, 0.62);
        oscuro.style.opacity = negro;

        var dentro = p >= 0.48;
        if (dentro !== estabaDentro) {
            afuera.style.visibility = dentro ? 'hidden' : 'visible';
            adentro.style.visibility = dentro ? 'visible' : 'hidden';
            adentro.style.opacity = dentro ? 1 : 0;
            adentro.setAttribute('aria-hidden', dentro ? 'false' : 'true');
            estabaDentro = dentro;
        }
        if (dentro) {
            adentro.style.transform = 'scale(' + mezclar(0.9, 1, suave(tramo(p, 0.48, 0.72))) + ')';
            miniDash.style.setProperty('--g', suave(tramo(p, 0.55, 0.85)).toFixed(3));
        }
    }

    var ultimoValor = -1, ultimosDetalles = -1;

    function dibujarMeta(s) {
        var p = progreso(m.meta, s);

        var pConstruccion = tramo(p, 0, 0.8);

        var valor = Math.round(1 + pConstruccion * (N - 1));

        var capas = valor;
        var detalles = capas - 3 + Math.round(tramo(p, 0.8, 1) * 3);

        if (detalles !== ultimosDetalles) {
            monedasPila.forEach(function (monedaPila, i) {
                monedaPila.classList.toggle('detailed', i < detalles);
            });
            ultimosDetalles = detalles;
        }

        if (valor === ultimoValor) return;

        monedasPila.forEach(function (monedaPila, i) {
            monedaPila.classList.toggle('built', i < capas);
        });
        txtContador.textContent = valor;
        txtMonto.textContent = formatoMonto.format(valor * aporte);
        barraMeta.style.width = (valor / N * 100) + '%';

        hitos.forEach(function (hito) {
            var mes = parseInt(hito.dataset.milestone, 10);
            var alcanzado = valor >= mes;
            hito.classList.toggle('just-reached', alcanzado && valor === mes);
            hito.classList.toggle('reached', alcanzado);
        });
        ultimoValor = valor;
    }

    var ultimoScroll = -1;

    function cuadro(ms) {
        var s = window.scrollY;
        dibujarGuia(ms / 1000, s);
        if (s !== ultimoScroll) {
            dibujarSplit(s);
            dibujarPortal(s);
            dibujarMeta(s);
            ultimoScroll = s;
        }
        requestAnimationFrame(cuadro);
    }

    var esperaResize;
    window.addEventListener('resize', function () {
        clearTimeout(esperaResize);
        esperaResize = setTimeout(medir, 120);
    });

    function iniciar() {
        medir();
        document.documentElement.classList.add('guide-ready');
        requestAnimationFrame(cuadro);
    }

    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(iniciar);
    } else {
        window.addEventListener('load', iniciar);
    }
})();
