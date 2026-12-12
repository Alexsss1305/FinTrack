/**
 * FinTrack · Animaciones de la página de inicio (JavaScript nativo, sin librerías).
 *
 * Cada escena (<section data-scene>) es más alta que la ventana y su contenido
 * queda fijo con position: sticky. Mientras se recorre, se calcula su progreso
 *     p = 0 (la escena empieza)  →  p = 1 (la escena termina)
 * y cada mecánica usa ese valor para dibujarse.
 *
 *   1. Letra-objeto ........ el punto de la "i" de FinTrack es una moneda
 *   2. Objeto guía ......... esa moneda baja con el scroll y se balancea: sin(t · 1.25) · 0.014
 *   3. Pantalla dividida ... arriba la moneda avanza; abajo las tarjetas van en horizontal
 *   4. Giro realista ....... ángulo = distancia / radio
 *   5. Portal .............. la cámara entra en la alcancía; la escena cambia a oscuras
 *   6. Construcción ........ las monedas se apilan según p; los detalles van 3 capas detrás
 *   7. Contador ............ valor = round(1 + p · (N − 1)), con hitos en 3, 6, 9 y 12
 *   8. Selector ............ al pasar el ratón se ilumina; al hacer clic abre un cajón
 *
 * Si el usuario activó "reducir movimiento", <html> no tiene la clase .anim:
 * solo funciona el selector (8) y todo lo demás se muestra en su estado final.
 */
(function () {
    'use strict';

    var animar = document.documentElement.classList.contains('anim');

    /* ---------- Utilidades ---------- */
    function limitar(v, min, max) { return Math.min(max, Math.max(min, v)); }
    function mezclar(a, b, f) { return a + (b - a) * f; }            // interpolación lineal
    function suave(f) { return f * f * (3 - 2 * f); }                // aceleración suave (smoothstep)
    function tramo(p, desde, hasta) { return limitar((p - desde) / (hasta - desde), 0, 1); }

    /** Progreso 0..1 de una escena según cuánto se ha recorrido de ella. */
    function progreso(escena) {
        var r = escena.getBoundingClientRect();
        var recorrido = escena.offsetHeight - window.innerHeight;
        return recorrido > 0 ? limitar(-r.top / recorrido, 0, 1) : 0;
    }

    /* =====================================================================
     * 8. SELECTOR DE CATEGORÍAS (funciona siempre, con o sin animaciones)
     * ===================================================================== */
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
        // Cuando termina de abrirse, se desplaza la página para que el cajón quede a la vista
        setTimeout(function () {
            var r = cajon.getBoundingClientRect();
            if (r.bottom > window.innerHeight) {
                window.scrollBy({ top: r.bottom - window.innerHeight + 24, behavior: 'smooth' });
            }
        }, 420);
    }

    function cerrarCajon() {
        cajon.classList.remove('open');
        cajon.inert = true;
        bloques.forEach(function (b) { b.setAttribute('aria-expanded', 'false'); });
        if (bloqueAbierto) bloqueAbierto.focus();
        bloqueAbierto = null;
    }

    if (cajon) {
        cajon.hidden = false;       // sin JavaScript el cajón queda oculto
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

    if (!animar) return;   // movimiento reducido: no se animan las escenas

    /* =====================================================================
     * 1 y 2. LETRA-OBJETO + OBJETO GUÍA
     * ===================================================================== */
    var moneda = document.querySelector('.guide-coin');
    var ancla = document.querySelector('[data-coin-anchor]');     // el punto de la "i"
    var escenasOcultan = document.querySelectorAll('[data-hide-guide]');
    var inicioAncla = { x: 0, y: 0, d: 20 };                       // posición del punto en la página

    function medirAncla() {
        var r = ancla.getBoundingClientRect();
        inicioAncla = { x: r.left + window.scrollX, y: r.top + window.scrollY, d: r.width };
    }

    function dibujarGuia(t) {
        var vw = window.innerWidth, vh = window.innerHeight;
        var s = window.scrollY;
        var alturaPagina = document.documentElement.scrollHeight - vh;
        var pPagina = alturaPagina > 0 ? limitar(s / alturaPagina, 0, 1) : 0;

        // Tamaño y posición final: en el riel derecho, bajando con el scroll
        var dFinal = vw < 600 ? 32 : 44;
        var rielX = vw - dFinal - (vw < 600 ? 10 : 26);
        var rielY = vh * (0.16 + 0.68 * pPagina);

        // Al empezar a bajar, la moneda se despega del logo (primeros 60 % de la ventana)
        var despegue = suave(limitar(s / (vh * 0.6), 0, 1));
        var d = mezclar(inicioAncla.d, dFinal, despegue);
        var x = mezclar(inicioAncla.x, rielX, despegue);
        var y = mezclar(inicioAncla.y - s, rielY, despegue);       // pegada al logo mientras no se despega

        // Balanceo: sin(t · 1.25) · 0.014 (fracción del ancho de la ventana)
        var balanceo = Math.sin(t * 1.25) * 0.014;
        x += balanceo * vw * despegue;
        var giro = balanceo * 360 * despegue;                       // leve inclinación al balancearse

        moneda.style.width = moneda.style.height = d + 'px';
        moneda.style.fontSize = d + 'px';
        moneda.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0) rotate(' + giro + 'deg)';

        // Se oculta dentro de las escenas que ya tienen su propia moneda o pantalla completa
        var oculta = false;
        escenasOcultan.forEach(function (esc) {
            var r = esc.getBoundingClientRect();
            if (r.top < vh * 0.5 && r.bottom > vh * 0.5) oculta = true;
        });
        moneda.classList.toggle('is-hidden', oculta);
    }

    /* =====================================================================
     * 3 y 4. PANTALLA DIVIDIDA + GIRO REALISTA
     * ===================================================================== */
    var escenaSplit = document.querySelector('[data-scene="split"]');
    var pista = escenaSplit.querySelector('.track');
    var moneda3d = escenaSplit.querySelector('.coin3d');
    var franja = escenaSplit.querySelector('.strip');
    var contenedorFranja = escenaSplit.querySelector('.split-bottom');
    var txtDistancia = escenaSplit.querySelector('[data-distance]');
    var txtAngulo = escenaSplit.querySelector('[data-angle]');

    function dibujarSplit() {
        var p = progreso(escenaSplit);

        // Arriba: la moneda avanza por la pista
        var diametro = moneda3d.offsetWidth;
        var radio = diametro / 2;
        var distancia = p * (pista.clientWidth - diametro);
        // Giro realista: el ángulo (en radianes) es la distancia recorrida entre el radio
        var angulo = distancia / radio;
        var grados = angulo * 180 / Math.PI;
        moneda3d.style.transform = 'translateX(' + distancia + 'px) rotateY(-28deg) rotateZ(' + grados + 'deg)';
        txtDistancia.textContent = (distancia / 37.8).toFixed(1);  // 1 cm ≈ 37.8 px en pantalla
        txtAngulo.textContent = Math.round(grados);

        // Abajo: las tarjetas se desplazan en horizontal
        var sobrante = franja.scrollWidth - contenedorFranja.clientWidth;
        franja.style.transform = 'translateX(' + (-p * Math.max(0, sobrante)) + 'px)';
    }

    /* =====================================================================
     * 5. PORTAL: la cámara entra por la ranura de la alcancía
     * ===================================================================== */
    var escenaPortal = document.querySelector('[data-scene="portal"]');
    var afuera = escenaPortal.querySelector('.portal-outside');
    var textoAfuera = afuera.querySelector('.scene-copy');
    var cerdito = afuera.querySelector('.piggy');
    var monedaCerdito = afuera.querySelector('.piggy-coin');
    var adentro = escenaPortal.querySelector('.portal-inside');
    var oscuro = escenaPortal.querySelector('.portal-dark');

    function dibujarPortal() {
        var p = progreso(escenaPortal);

        // 0 → 0.18: la moneda cae en la ranura y el texto se desvanece
        var caida = suave(tramo(p, 0, 0.18));
        monedaCerdito.setAttribute('transform', 'translate(0 ' + (caida * 30) + ')');
        monedaCerdito.style.opacity = 1 - tramo(p, 0.14, 0.2);
        textoAfuera.style.opacity = 1 - tramo(p, 0.05, 0.2);

        // 0.18 → 0.5: la cámara se acerca a la ranura (zoom con aceleración)
        var zoom = tramo(p, 0.18, 0.5);
        cerdito.style.transform = 'scale(' + (1 + Math.pow(zoom, 3) * 34) + ')';

        // Oscuridad: sube hasta 0.5 y baja hasta 0.66. El cambio de escena ocurre a oscuras.
        var negro = p < 0.5 ? tramo(p, 0.36, 0.5) : 1 - tramo(p, 0.5, 0.66);
        oscuro.style.opacity = negro;

        var dentro = p >= 0.5;
        afuera.style.visibility = dentro ? 'hidden' : 'visible';
        adentro.style.visibility = dentro ? 'visible' : 'hidden';
        adentro.setAttribute('aria-hidden', dentro ? 'false' : 'true');
        var llegada = suave(tramo(p, 0.5, 0.8));
        adentro.style.opacity = dentro ? 1 : 0;
        adentro.style.transform = 'scale(' + mezclar(0.86, 1, llegada) + ')';
    }

    /* =====================================================================
     * 6 y 7. CONSTRUCCIÓN PROGRESIVA + CONTADOR
     * ===================================================================== */
    var escenaMeta = document.querySelector('[data-scene="goal"]');
    var monedasPila = escenaMeta.querySelectorAll('.stack-coin');
    var contador = escenaMeta.querySelector('.counter');
    var txtContador = escenaMeta.querySelector('[data-counter]');
    var txtMonto = escenaMeta.querySelector('[data-amount]');
    var barraMeta = escenaMeta.querySelector('[data-goal-bar]');
    var hitos = escenaMeta.querySelectorAll('[data-milestone]');
    var N = parseInt(contador.dataset.months, 10);                  // 12 meses
    var aporte = parseFloat(contador.dataset.step);                 // $250 por mes
    var ultimoValor = -1;
    var formatoMonto = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });

    function dibujarMeta() {
        var p = progreso(escenaMeta);

        // La pila se construye en el 80 % de la escena; el resto deja que los detalles alcancen
        var pConstruccion = tramo(p, 0, 0.8);

        // 7. Contador: valor = round(1 + p · (N − 1))
        var valor = Math.round(1 + pConstruccion * (N - 1));

        // 6. Construcción: hay tantas capas (monedas) como meses
        var capas = valor;

        // Los detalles van 3 capas detrás; en el último 20 % de la escena se ponen al día
        var detalles = capas - 3 + Math.round(tramo(p, 0.8, 1) * 3);
        monedasPila.forEach(function (monedaPila, i) {
            monedaPila.classList.toggle('detailed', i < detalles);
        });

        if (valor === ultimoValor) return;                          // el contador no cambió

        monedasPila.forEach(function (monedaPila, i) {
            monedaPila.classList.toggle('built', i < capas);
        });

        txtContador.textContent = valor;
        txtMonto.textContent = formatoMonto.format(valor * aporte);
        barraMeta.style.width = (valor / N * 100) + '%';

        // Hitos: se marcan al alcanzar ciertos valores
        hitos.forEach(function (hito) {
            var mes = parseInt(hito.dataset.milestone, 10);
            var alcanzado = valor >= mes;
            hito.classList.toggle('just-reached', alcanzado && valor === mes);
            hito.classList.toggle('reached', alcanzado);
        });
        ultimoValor = valor;
    }

    /* =====================================================================
     * Bucle principal: un solo requestAnimationFrame para todo
     * ===================================================================== */
    function cuadro(ms) {
        var t = ms / 1000;                       // segundos (para el balanceo)
        dibujarGuia(t);
        dibujarSplit();
        dibujarPortal();
        dibujarMeta();
        requestAnimationFrame(cuadro);
    }

    function iniciar() {
        medirAncla();
        document.documentElement.classList.add('guide-ready');
        requestAnimationFrame(cuadro);
    }

    window.addEventListener('resize', function () {
        // el punto se mide con la página arriba para conocer su posición original
        var s = window.scrollY;
        document.documentElement.classList.remove('guide-ready');
        var r = ancla.getBoundingClientRect();
        inicioAncla = { x: r.left + window.scrollX, y: r.top + s, d: r.width };
        document.documentElement.classList.add('guide-ready');
    });

    // Se espera a que cargue la fuente para medir bien la posición del punto de la "i"
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(iniciar);
    } else {
        window.addEventListener('load', iniciar);
    }
})();
