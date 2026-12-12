/**
 * FinTrack · Gráficos en SVG con JavaScript nativo (sin librerías externas).
 *
 * Uso en HTML:
 *   <div class="chart" data-chart="bars"  data-source="id-del-json"></div>
 *   <div class="chart" data-chart="donut" data-source="id-del-json"></div>
 *   <script type="application/json" id="id-del-json">{...}</script>
 *
 * Los datos los genera PHP (json_encode) a partir de la base de datos del usuario.
 */
(function () {
    'use strict';

    var SVG = 'http://www.w3.org/2000/svg';
    var css = getComputedStyle(document.documentElement);
    var COLORS = {
        income: css.getPropertyValue('--income').trim() || '#17a597',
        expense: css.getPropertyValue('--expense').trim() || '#e76624',
        surface: css.getPropertyValue('--surface').trim() || '#ffffff'
    };

    function el(name, attrs, parent) {
        var node = document.createElementNS(SVG, name);
        Object.keys(attrs || {}).forEach(function (k) { node.setAttribute(k, attrs[k]); });
        if (parent) parent.appendChild(node);
        return node;
    }

    function money(value, currency) {
        return currency + Number(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function shortMoney(value, currency) {
        if (value >= 1e6) return currency + (value / 1e6).toFixed(1).replace(/\.0$/, '') + 'M';
        if (value >= 1e3) return currency + (value / 1e3).toFixed(1).replace(/\.0$/, '') + 'k';
        return currency + Math.round(value);
    }

    /** Escala "bonita": máximo redondeado y 4 divisiones. */
    function niceScale(max) {
        if (max <= 0) return { max: 100, step: 25 };
        var rawStep = max / 4;
        var mag = Math.pow(10, Math.floor(Math.log10(rawStep)));
        var norm = rawStep / mag;
        var step = (norm <= 1 ? 1 : norm <= 2 ? 2 : norm <= 2.5 ? 2.5 : norm <= 5 ? 5 : 10) * mag;
        return { max: step * 4, step: step };
    }

    /** Barra con esquinas superiores redondeadas (4px) apoyada en la línea base. */
    function barPath(x, y, w, h) {
        if (h <= 0) return '';
        var r = Math.min(4, w / 2, h);
        return 'M' + x + ',' + (y + h) +
            'V' + (y + r) + 'Q' + x + ',' + y + ' ' + (x + r) + ',' + y +
            'H' + (x + w - r) + 'Q' + (x + w) + ',' + y + ' ' + (x + w) + ',' + (y + r) +
            'V' + (y + h) + 'Z';
    }

    function tooltip(container) {
        var tip = document.createElement('div');
        tip.className = 'chart-tip';
        container.appendChild(tip);
        return {
            show: function (html, x, y) {
                tip.innerHTML = html;
                tip.classList.add('show');
                var maxX = container.clientWidth - tip.offsetWidth - 4;
                tip.style.left = Math.max(4, Math.min(maxX, x - tip.offsetWidth / 2)) + 'px';
                tip.style.top = Math.max(0, y - tip.offsetHeight - 10) + 'px';
            },
            hide: function () { tip.classList.remove('show'); }
        };
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    /* ------------------- Barras agrupadas: ingresos vs gastos ------------------- */
    function renderBars(container, data) {
        container.innerHTML = '';
        var W = container.clientWidth, H = container.clientHeight;
        var pad = { top: 12, right: 6, bottom: 30, left: 54 };
        var plotW = W - pad.left - pad.right, plotH = H - pad.top - pad.bottom;
        var series = [
            { name: data.series[0], values: data.income, color: COLORS.income },
            { name: data.series[1], values: data.expense, color: COLORS.expense }
        ];
        var max = Math.max.apply(null, data.income.concat(data.expense));
        var scale = niceScale(max);
        var svg = el('svg', { viewBox: '0 0 ' + W + ' ' + H, 'aria-hidden': 'true' }, container);
        var tip = tooltip(container);

        // Líneas de cuadrícula y eje Y
        for (var v = 0; v <= scale.max + 1e-9; v += scale.step) {
            var y = pad.top + plotH - (v / scale.max) * plotH;
            el('line', { x1: pad.left, x2: W - pad.right, y1: y, y2: y, class: 'grid-line' }, svg);
            var t = el('text', { x: pad.left - 10, y: y + 4, 'text-anchor': 'end', class: 'axis-label' }, svg);
            t.textContent = shortMoney(v, data.currency);
        }

        var n = data.labels.length;
        var groupW = plotW / n;
        var barW = Math.max(6, Math.min(26, (groupW * 0.62 - 2) / 2));

        data.labels.forEach(function (label, i) {
            var gx = pad.left + i * groupW;
            var startX = gx + (groupW - (barW * 2 + 2)) / 2;

            var hit = el('rect', { x: gx, y: pad.top, width: groupW, height: plotH, class: 'hit' }, svg);

            series.forEach(function (s, si) {
                var h = (s.values[i] / scale.max) * plotH;
                var x = startX + si * (barW + 2);   // 2px de separación entre barras
                var d = barPath(x, pad.top + plotH - h, barW, h);
                if (d) el('path', { d: d, fill: s.color, 'pointer-events': 'none' }, svg);
            });

            var tx = el('text', { x: gx + groupW / 2, y: H - 8, 'text-anchor': 'middle', class: 'axis-label' }, svg);
            tx.textContent = label;

            function show() {
                svg.querySelectorAll('.hit.on').forEach(function (h) { h.classList.remove('on'); });
                hit.classList.add('on');
                var html = '<b>' + escapeHtml(label) + '</b>' + series.map(function (s) {
                    return '<div><span><i style="background:' + s.color + '"></i>' + escapeHtml(s.name) + '</span>' + money(s.values[i], data.currency) + '</div>';
                }).join('');
                var top = pad.top + plotH - (Math.max(series[0].values[i], series[1].values[i]) / scale.max) * plotH;
                tip.show(html, gx + groupW / 2, top);
            }
            hit.addEventListener('mouseenter', show);
            hit.addEventListener('click', show);
            hit.addEventListener('mouseleave', function () { hit.classList.remove('on'); tip.hide(); });
        });
    }

    /* ------------------------ Dona: gastos por categoría ------------------------ */
    function renderDonut(container, data) {
        container.innerHTML = '';
        var size = Math.min(container.clientWidth, container.clientHeight);
        var cx = size / 2, cy = size / 2;
        var R = size / 2 - 2, r = R * 0.64;
        var total = data.items.reduce(function (a, it) { return a + it.value; }, 0);
        var svg = el('svg', { viewBox: '0 0 ' + size + ' ' + size, width: size, height: size, 'aria-hidden': 'true' }, container);
        var tip = tooltip(container);

        var angle = -Math.PI / 2;
        data.items.forEach(function (it) {
            var slice = (it.value / total) * Math.PI * 2;
            var path;
            if (data.items.length === 1) {
                // Círculo completo
                path = el('circle', { cx: cx, cy: cy, r: (R + r) / 2, fill: 'none', stroke: it.color, 'stroke-width': R - r }, svg);
            } else {
                var a0 = angle, a1 = angle + slice;
                var large = slice > Math.PI ? 1 : 0;
                var p = function (rad, a) { return (cx + rad * Math.cos(a)) + ',' + (cy + rad * Math.sin(a)); };
                var d = 'M' + p(R, a0) + 'A' + R + ',' + R + ' 0 ' + large + ' 1 ' + p(R, a1) +
                        'L' + p(r, a1) + 'A' + r + ',' + r + ' 0 ' + large + ' 0 ' + p(r, a0) + 'Z';
                // Borde del color de la superficie = separación de 2px entre porciones
                path = el('path', { d: d, fill: it.color, stroke: COLORS.surface, 'stroke-width': 2, 'stroke-linejoin': 'round' }, svg);
            }
            path.style.cursor = 'pointer';
            path.style.transition = 'opacity .15s';
            var mid = angle + slice / 2;
            path.addEventListener('mouseenter', function () {
                svg.querySelectorAll('path,circle').forEach(function (n) { if (n !== path) n.style.opacity = '.35'; });
                var pct = Math.round(it.value * 100 / total);
                tip.show('<b>' + escapeHtml(it.label) + '</b><div><span>' + pct + '%</span>' + money(it.value, data.currency) + '</div>',
                    cx + (R * 0.82) * Math.cos(mid), cy + (R * 0.82) * Math.sin(mid));
            });
            path.addEventListener('mouseleave', function () {
                svg.querySelectorAll('path,circle').forEach(function (n) { n.style.opacity = ''; });
                tip.hide();
            });
            angle += slice;
        });

        var value = el('text', { x: cx, y: cy + 2, 'text-anchor': 'middle', class: 'donut-center-value' }, svg);
        value.textContent = shortMoney(total, data.currency);
        var lab = el('text', { x: cx, y: cy + 18, 'text-anchor': 'middle', class: 'donut-center-label' }, svg);
        lab.textContent = data.totalLabel;
    }

    /* --------------------------------- Inicio --------------------------------- */
    var renderers = { bars: renderBars, donut: renderDonut };
    var charts = [];

    document.querySelectorAll('[data-chart]').forEach(function (container) {
        var source = document.getElementById(container.getAttribute('data-source'));
        var render = renderers[container.getAttribute('data-chart')];
        if (!source || !render) return;
        var data = JSON.parse(source.textContent);
        charts.push(function () { render(container, data); });
    });

    function drawAll() { charts.forEach(function (draw) { draw(); }); }
    drawAll();

    var timer;
    window.addEventListener('resize', function () {
        clearTimeout(timer);
        timer = setTimeout(drawAll, 150);
    });
})();
