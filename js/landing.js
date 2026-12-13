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
 * Para que sea fluido, las medidas (alturas, anchos, posiciones) se toman una sola
 * vez al cargar y al cambiar el tamaño de la ventana. En cada cuadro solo se lee
 * window.scrollY y se escriben estilos, así el navegador no recalcula el diseño.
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
            if (animar) medir();   // la página cambió de alto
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
     * Elementos de cada escena
     * ===================================================================== */
    var moneda = document.querySelector('.guide-coin');
    var ancla = document.querySelector('[data-coin-anchor]');     // el punto de la "i"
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
    var N = parseInt(contador.dataset.months, 10);                  // 12 meses
    var aporte = parseFloat(contador.dataset.step);                 // $250 por mes
    var formatoMonto = new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' });

    /* =====================================================================
     * Medidas (solo al cargar y al cambiar el tamaño de la ventana)
     * ===================================================================== */
    var m = {};

    function medirEscena(escena) {
        var r = escena.getBoundingClientRect();
        var top = r.top + window.scrollY;
        return { top: top, alto: escena.offsetHeight, recorrido: escena.offsetHeight - window.innerHeight };
    }

    function medir() {
        m.vw = window.innerWidth;
        m.vh = window.innerHeight;

        // La moneda guía tiene un tamaño fijo y se escala: así en cada cuadro solo cambia transform
        var tamano = (m.vw < 600 ? 32 : 44) + 'px';
        moneda.style.width = moneda.style.height = moneda.style.fontSize = tamano;
        m.alturaPagina = document.documentElement.scrollHeight - m.vh;

        var r = ancla.getBoundingClientRect();                      // el punto mantiene su lugar aunque esté oculto
        m.ancla = { x: r.left + window.scrollX, y: r.top + window.scrollY, d: r.width };

        m.split = medirEscena(escenaSplit);
        m.portal = medirEscena(escenaPortal);
        m.meta = medirEscena(escenaMeta);
        m.ocultan = Array.prototype.map.call(escenasOcultan, medirEscena);

        m.diametro = moneda3d.offsetWidth;
        m.anchoPista = pista.clientWidth;
        m.sobranteFranja = Math.max(0, franja.scrollWidth - contenedorFranja.clientWidth);
        ultimoScroll = -1;                                          // obliga a redibujar
    }

    /** Progreso 0..1 de una escena con el scroll actual (sin tocar el DOM). */
    function progreso(esc, s) {
        return esc.recorrido > 0 ? limitar((s - esc.top) / esc.recorrido, 0, 1) : 0;
    }

    /* =====================================================================
     * 1 y 2. LETRA-OBJETO + OBJETO GUÍA
     * ===================================================================== */
    var guiaOculta = null;

    function dibujarGuia(t, s) {
        var pPagina = m.alturaPagina > 0 ? limitar(s / m.alturaPagina, 0, 1) : 0;

        // Tamaño y posición final: en el riel derecho, bajando con el scroll
        var dFinal = m.vw < 600 ? 32 : 44;
        var rielX = m.vw - dFinal - (m.vw < 600 ? 10 : 26);
        var rielY = m.vh * (0.16 + 0.68 * pPagina);

        // Al empezar a bajar, la moneda se despega del logo (primeros 60 % de la ventana)
        var despegue = suave(limitar(s / (m.vh * 0.6), 0, 1));
        var escala = mezclar(m.ancla.d, dFinal, despegue) / dFinal;
        var x = mezclar(m.ancla.x, rielX, despegue);
        var y = mezclar(m.ancla.y - s, rielY, despegue);            // pegada al logo mientras no se despega

        // Balanceo: sin(t · 1.25) · 0.014 (fracción del ancho de la ventana)
        var balanceo = Math.sin(t * 1.25) * 0.014;
        x += balanceo * m.vw * despegue;
        var giro = balanceo * 360 * despegue;                       // leve inclinación al balancearse

        // Solo transform (se mueve en la GPU, sin recalcular el diseño)
        moneda.style.transform = 'translate3d(' + x + 'px,' + y + 'px,0) scale(' + escala + ') rotate(' + giro + 'deg)';

        // Se oculta dentro de las escenas que ya tienen su propia moneda o pantalla completa
        var centro = s + m.vh * 0.5;
        var oculta = m.ocultan.some(function (esc) { return centro > esc.top && centro < esc.top + esc.alto; });
        if (oculta !== guiaOculta) {
            moneda.classList.toggle('is-hidden', oculta);
            guiaOculta = oculta;
        }
    }

    /* =====================================================================
     * 3 y 4. PANTALLA DIVIDIDA + GIRO REALISTA
     * ===================================================================== */
    function dibujarSplit(s) {
        var p = progreso(m.split, s);

        // Arriba: la moneda avanza por la pista
        var radio = m.diametro / 2;
        var distancia = p * (m.anchoPista - m.diametro);
        // Giro realista: el ángulo (en radianes) es la distancia recorrida entre el radio
        var grados = (distancia / radio) * 180 / Math.PI;
        moneda3d.style.transform = 'translateX(' + distancia + 'px) rotateY(-28deg) rotateZ(' + grados + 'deg)';

        // Abajo: las tarjetas se desplazan en horizontal
        franja.style.transform = 'translateX(' + (-p * m.sobranteFranja) + 'px)';
    }

    /* =====================================================================
     * 5. PORTAL: la cámara entra por la ranura de la alcancía
     * ===================================================================== */
    var estabaDentro = null;

    function dibujarPortal(s) {
        var p = progreso(m.portal, s);

        // 0 → 0.15: la moneda cae en la ranura y el texto se desvanece
        var caida = suave(tramo(p, 0, 0.15));
        monedaCerdito.style.transform = 'translateY(' + (caida * 30) + 'px)';
        monedaCerdito.style.opacity = 1 - tramo(p, 0.12, 0.17);
        textoAfuera.style.opacity = 1 - tramo(p, 0.03, 0.15);

        // 0.12 → 0.48: la cámara se acerca a la ranura (zoom con aceleración, hasta 14×)
        var zoom = Math.pow(tramo(p, 0.12, 0.48), 2.2);
        cerdito.style.transform = 'scale(' + (1 + zoom * 13) + ')';

        // Oscuridad: sube de 0.30 a 0.46, se mantiene y baja de 0.50 a 0.62.
        // El cambio de escena ocurre en 0.48, con la pantalla totalmente negra.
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
            // Llegada: el dashboard se acerca y sus barras crecen
            adentro.style.transform = 'scale(' + mezclar(0.9, 1, suave(tramo(p, 0.48, 0.72))) + ')';
            miniDash.style.setProperty('--g', suave(tramo(p, 0.55, 0.85)).toFixed(3));
        }
    }

    /* =====================================================================
     * 6 y 7. CONSTRUCCIÓN PROGRESIVA + CONTADOR
     * ===================================================================== */
    var ultimoValor = -1, ultimosDetalles = -1;

    function dibujarMeta(s) {
        var p = progreso(m.meta, s);

        // La pila se construye en el 80 % de la escena; el resto deja que los detalles alcancen
        var pConstruccion = tramo(p, 0, 0.8);

        // 7. Contador: valor = round(1 + p · (N − 1))
        var valor = Math.round(1 + pConstruccion * (N - 1));

        // 6. Construcción: hay tantas capas (monedas) como meses;
        //    los detalles van 3 capas detrás y en el último 20 % se ponen al día
        var capas = valor;
        var detalles = capas - 3 + Math.round(tramo(p, 0.8, 1) * 3);

        if (detalles !== ultimosDetalles) {
            monedasPila.forEach(function (monedaPila, i) {
                monedaPila.classList.toggle('detailed', i < detalles);
            });
            ultimosDetalles = detalles;
        }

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
    var ultimoScroll = -1;

    function cuadro(ms) {
        var s = window.scrollY;                  // la única lectura por cuadro
        dibujarGuia(ms / 1000, s);               // el balanceo depende del tiempo: siempre se dibuja
        if (s !== ultimoScroll) {                // las escenas solo cambian si hubo scroll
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

    // Se espera a que cargue la fuente para medir bien la posición del punto de la "i"
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(iniciar);
    } else {
        window.addEventListener('load', iniciar);
    }
})();
