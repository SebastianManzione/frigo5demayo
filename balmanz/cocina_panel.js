(function () {
    'use strict';

    const API_URL = window.COCINA_PANEL_API || 'api_caja.php?action=prep_pedidos_panel';
    const REFRESH_MS = 5000;
    let timer = null;

    function money(n) {
        const v = Number(n) || 0;
        return '$' + v.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function unidadLabel(idUnidad) {
        return parseInt(idUnidad, 10) === 2 ? 'kg' : 'u.';
    }

    function qty(n, idUnidad) {
        const v = Number(n) || 0;
        if (parseInt(idUnidad, 10) === 2) {
            return v.toLocaleString('es-AR', { minimumFractionDigits: 3, maximumFractionDigits: 3 }) + ' kg';
        }
        const entero = Math.abs(v - Math.round(v)) < 0.001;
        return (entero ? String(Math.round(v)) : v.toLocaleString('es-AR', { maximumFractionDigits: 2 })) + ' u.';
    }

    function fmtHora(fecha) {
        if (!fecha) return '—';
        const d = new Date(fecha);
        if (Number.isNaN(d.getTime())) return String(fecha);
        return d.toLocaleTimeString('es-AR', { hour: '2-digit', minute: '2-digit' });
    }

    function fmtFechaCorta(fecha) {
        const s = String(fecha || '').slice(0, 10);
        const parts = s.split('-');
        if (parts.length !== 3) return s;
        return parts[2] + '/' + parts[1] + '/' + parts[0];
    }

    function hoyISO() {
        const d = new Date();
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }

    function etiquetaDiaPedido(p) {
        const fp = String(p.fechaProgramada || p.fechaAlta || '').slice(0, 10);
        if (!fp) return '';
        if (fp === hoyISO()) return 'Hoy';
        return 'Programado ' + fmtFechaCorta(fp);
    }

    function fmtEspera(min) {
        const m = parseInt(min, 10);
        if (!m || m < 1) return '< 1 min';
        if (m < 60) return m + ' min';
        const h = Math.floor(m / 60);
        const r = m % 60;
        return h + 'h ' + r + 'm';
    }

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function renderItems(p) {
        const items = Array.isArray(p.items_preview) ? p.items_preview : [];
        const total = parseInt(p.items_count, 10) || items.length;
        if (!items.length) {
            return '<div class="cp-meta-line">Sin ítems</div>';
        }
        let html = '<ul class="cp-items">';
        items.forEach(function (it) {
            html += '<li>' + esc(it.nombre || 'Ítem') + ' · ' + qty(it.cantidad, it.idUnidad) + '</li>';
        });
        html += '</ul>';
        if (total > items.length) {
            html += '<div class="cp-items-more">+' + (total - items.length) + ' más</div>';
        }
        return html;
    }

    function renderPedido(p, opts) {
        opts = opts || {};
        const badges = [];
        if (opts.badgeEspera && p.espera_min != null) {
            badges.push('<span class="cp-badge cp-badge-wait">' + esc(fmtEspera(p.espera_min)) + '</span>');
        }
        if (opts.badgeCaja) {
            badges.push('<span class="cp-badge cp-badge-caja">En caja</span>');
        }
        if (opts.badgeCobrado) {
            badges.push('<span class="cp-badge cp-badge-paid">Cobrado</span>');
        }

        let meta = '';
        const diaLbl = etiquetaDiaPedido(p);
        if (opts.badgeCobrado && p.nombre_cajero_cobro) {
            meta = 'Cajero: ' + esc(p.nombre_cajero_cobro) + ' · ' + fmtHora(p.cobrado_at || p.fechaPreparado);
        } else if (p.fechaAlta || p.fechaProgramada || p.fechaInicioPrep || p.fechaPreparado) {
            meta = (diaLbl ? esc(diaLbl) + ' · ' : '') + 'Ingreso ' + fmtHora(p.fechaAlta);
            if (p.fechaInicioPrep) meta += ' · Inicio ' + fmtHora(p.fechaInicioPrep);
            if (p.fechaPreparado) meta += ' · Listo ' + fmtHora(p.fechaPreparado);
        }

        if (parseInt(p.es_programado || 0, 10) === 1) {
            badges.unshift('<span class="cp-badge" style="background:#78350f;color:#fde68a;">Programado</span>');
        }

        return ''
            + '<article class="cp-pedido">'
            + '<div class="cp-pedido-head">'
            + '<div class="cp-codigo">' + esc(p.codPedido || '#') + '</div>'
            + '<div class="cp-total">' + money(p.total) + '</div>'
            + '</div>'
            + '<div class="cp-cliente">' + esc(p.nombreCliente || 'Cliente') + '</div>'
            + '<div class="cp-meta-line">' + meta + (badges.length ? ' ' + badges.join(' ') : '') + '</div>'
            + renderItems(p)
            + '</article>';
    }

    function renderColumn(id, lista, renderOpts, emptyText) {
        const body = document.getElementById(id);
        const countEl = document.getElementById(id + '-count');
        const items = Array.isArray(lista) ? lista : [];
        if (countEl) countEl.textContent = String(items.length);
        if (!body) return;
        if (!items.length) {
            body.innerHTML = '<div class="cp-empty">' + esc(emptyText) + '</div>';
            return;
        }
        body.innerHTML = items.map(function (p) {
            return renderPedido(p, renderOpts);
        }).join('');
    }

    function renderResumen(r) {
        const map = [
            ['kpi-cola', r.cola],
            ['kpi-prep', r.preparando],
            ['kpi-listos', r.listos],
            ['kpi-caja', r.en_caja],
            ['kpi-vendidos', r.vendidos_hoy]
        ];
        map.forEach(function (pair) {
            const el = document.getElementById(pair[0]);
            if (el) el.textContent = String(pair[1] || 0);
        });

        const mListos = document.getElementById('monto-listos');
        const mCaja = document.getElementById('monto-caja');
        const mVendidos = document.getElementById('monto-vendidos');
        if (mListos) mListos.textContent = money(r.monto_listos);
        if (mCaja) mCaja.textContent = money(r.monto_en_caja);
        if (mVendidos) mVendidos.textContent = money(r.monto_vendidos_hoy);

        const activos = document.getElementById('kpi-activos');
        if (activos) activos.textContent = String(r.activos || 0);
    }

    function renderPanel(data) {
        if (!data) return;
        const resumen = data.resumen || {};
        renderResumen(resumen);

        renderColumn('col-cola-body', data.cola, { badgeEspera: true }, 'Sin pedidos en cola');
        renderColumn('col-prep-body', data.preparando, { badgeEspera: true }, 'Nadie preparando ahora');
        renderColumn('col-listos-body', data.listos, {}, 'Sin pedidos listos');
        renderColumn('col-caja-body', data.en_caja, { badgeCaja: true }, 'Ninguno en caja');
        renderColumn('col-vendidos-body', data.vendidos_hoy, { badgeCobrado: true }, 'Sin cobros hoy');
    }

    async function cargarPanel() {
        const meta = document.getElementById('meta-refresh');
        try {
            const res = await fetch(API_URL + '&_=' + Date.now());
            const json = await res.json();
            if (!json || !json.success) {
                if (meta) meta.textContent = 'Error: ' + ((json && json.error) || 'sin respuesta');
                return;
            }
            renderPanel(json.data || {});
            if (meta) meta.textContent = 'Actualizado ' + new Date().toLocaleTimeString('es-AR');
        } catch (e) {
            if (meta) meta.textContent = 'Sin conexión';
        }
    }

    function iniciar() {
        cargarPanel();
        if (timer) clearInterval(timer);
        timer = setInterval(cargarPanel, REFRESH_MS);
    }

    document.addEventListener('visibilitychange', function () {
        if (document.hidden) {
            if (timer) clearInterval(timer);
            timer = null;
        } else {
            iniciar();
        }
    });

    const btnFs = document.getElementById('btn-fullscreen');
    if (btnFs) {
        btnFs.addEventListener('click', function () {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(function () {});
            } else {
                document.exitFullscreen().catch(function () {});
            }
        });
    }

    iniciar();
})();
