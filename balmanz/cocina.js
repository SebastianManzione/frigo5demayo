(function () {
    'use strict';

    const BOOT = window.COCINA_BOOT || {};
    const balanzasDisponibles = Array.isArray(BOOT.balanzasDisponibles) && BOOT.balanzasDisponibles.length
        ? BOOT.balanzasDisponibles.map(Number)
        : [Number(BOOT.balanzaNumero || 1)];
    let balanzaNumero = Number(BOOT.balanzaNumero || balanzasDisponibles[0] || 1);
    const claveSupervisorIngreso = String(BOOT.claveSupervisorIngreso || '');
    const pesoManualShared = window.BalmanzPesoManualShared || null;

    function normalizarPesoManualModo(modo) {
        const valor = String(modo || '').toLowerCase();
        if (valor === 'deshabilitado' || valor === 'con_clave' || valor === 'siempre') {
            return valor;
        }
        return Number(BOOT.pesoManualDefault) === 1 ? 'siempre' : 'con_clave';
    }

    const pesoManualModo = normalizarPesoManualModo(BOOT.pesoManualModo);

    let pedidosActuales = {};
    let primeraCarga = true;
    let touchCantidadCtx = null;
    let pesoModalCtx = null;
    let pesoModalValor = 0;
    let pesoModalEstable = false;
    let actualizandoPeso = false;
    let ultimosPesosPorBalanza = {};
    let ultimosPesosTsPorBalanza = {};
    let audioCtxShared = null;
    let audioDesbloqueado = false;
    let ultimaActividadTs = Date.now();
    let ultimoAvisoPendienteTs = 0;
    const AVISO_PENDIENTE_MS = 30000;

    const LABEL_ESTADO = {
        pendiente: 'Pendiente',
        en_preparacion: 'En preparación',
        preparado: 'Preparado',
        cancelado: 'Cancelado'
    };

    function escHtml(s) {
        return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function fmtHora(ts) {
        if (!ts) return '';
        const d = new Date(String(ts).replace(' ', 'T'));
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
        if (!fp) return fmtHora(p.fechaAlta);
        if (fp === hoyISO()) return 'Hoy · ' + fmtHora(p.fechaAlta);
        return 'PROGRAMADO · ' + fmtFechaCorta(fp);
    }

    function etiquetaHorariosPrep(p) {
        const partes = [];
        if (p && p.fechaInicioPrep) partes.push('Inicio ' + fmtHora(p.fechaInicioPrep));
        if (p && p.fechaPreparado) partes.push('Listo ' + fmtHora(p.fechaPreparado));
        return partes.join(' · ');
    }

    function badgeProgramadoHtml(p) {
        const fp = String(p.fechaProgramada || '').slice(0, 10);
        if (!fp || fp === hoyISO()) return '';
        const parts = fp.split('-');
        let diaSemana = '';
        try {
            const d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
            diaSemana = d.toLocaleDateString('es-AR', { weekday: 'long' });
            diaSemana = diaSemana.charAt(0).toUpperCase() + diaSemana.slice(1);
        } catch (e) {}
        const fechaTxt = fmtFechaCorta(fp);
        const label = diaSemana ? (diaSemana + ' ' + fechaTxt) : fechaTxt;
        return '<div class="ck-badge-programado">📅 PROGRAMADO PARA ' + escHtml(label) + '</div>';
    }

    function fmtCant(n) {
        return parseFloat(n || 0).toLocaleString('es-AR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
    }

    function fmtPeso(n) {
        return parseFloat(n || 0).toLocaleString('es-AR', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
    }

    function fmtMoneda(n) {
        return parseFloat(n || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    /** Interpreta números al estilo AR: coma decimal, punto miles. También acepta punto decimal. */
    function parseNumeroEs(txt) {
        let s = String(txt || '').trim().replace(/\s/g, '');
        if (!s) return NaN;
        const tieneComa = s.indexOf(',') >= 0;
        const tienePunto = s.indexOf('.') >= 0;
        if (tieneComa && tienePunto) {
            // 1.234,560 → miles con punto, decimal con coma
            s = s.replace(/\./g, '').replace(',', '.');
        } else if (tieneComa) {
            s = s.replace(',', '.');
        }
        // Solo punto: se toma como decimal (2.350 → 2.35)
        const n = parseFloat(s);
        return Number.isFinite(n) ? n : NaN;
    }

    /** Valor editable del teclado táctil (kg con coma decimal, sin separador de miles). */
    function formatoValorTouch(cantidad, unidad) {
        const n = parseFloat(cantidad) || 0;
        if (unidad === 'kg') {
            let s = n.toFixed(3).replace('.', ',');
            s = s.replace(/0+$/, '').replace(/,$/, '');
            return s || '0';
        }
        return String(Math.round(n) || 0);
    }

    function esItemKg(it) {
        const idU = parseInt(it && it.idUnidad ? it.idUnidad : 0, 10);
        if (idU === 2) return true;
        if (idU === 1) return false;
        const sim = String(it && it.unidad_simbolo ? it.unidad_simbolo : '').trim().toUpperCase();
        return sim === 'KG' || sim === 'KGS';
    }

    function etiquetaUnidadItem(it) {
        return esItemKg(it) ? 'kg' : 'u.';
    }

    function labelTipoPrecio(tipo) {
        return tipo === 'mayorista' ? 'Mayorista' : 'Minorista';
    }

    async function fetchJson(url, opts, timeoutMs) {
        const controller = new AbortController();
        const timer = setTimeout(function () { controller.abort(); }, timeoutMs || 8000);
        try {
            const response = await fetch(url, Object.assign({ cache: 'no-store', signal: controller.signal }, opts || {}));
            return await response.json();
        } finally {
            clearTimeout(timer);
        }
    }

    function obtenerAudioCtx() {
        try {
            const Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return null;
            if (!audioCtxShared) audioCtxShared = new Ctx();
            return audioCtxShared;
        } catch (e) {
            return null;
        }
    }

    function actualizarBotonSonido() {
        const btn = document.getElementById('btn-activar-sonido');
        if (!btn) return;
        if (audioDesbloqueado) {
            btn.classList.add('ok');
            btn.textContent = '🔊 Sonido ON';
            btn.title = 'Alertas de sonido activadas';
        } else {
            btn.classList.remove('ok');
            btn.textContent = '🔇 Activar sonido';
            btn.title = 'Tocá para habilitar alertas de pedidos';
        }
    }

    function flashAvisoSonido() {
        try {
            document.body.classList.add('ck-alerta-sonido');
            setTimeout(function () {
                document.body.classList.remove('ck-alerta-sonido');
            }, 700);
        } catch (e) { /* noop */ }
        const badge = document.getElementById('badge-new');
        if (!badge) return;
        const prev = badge.textContent;
        const prevDisplay = badge.style.display;
        badge.textContent = '🔔 ALERTA';
        badge.style.display = 'inline-block';
        setTimeout(function () {
            if (String(badge.textContent || '').indexOf('ALERTA') >= 0) {
                badge.textContent = prev || '';
                badge.style.display = prevDisplay || 'none';
            }
        }, 1200);
    }

    function asegurarCtxRunning() {
        const ctx = obtenerAudioCtx();
        if (!ctx) return Promise.reject(new Error('sin audio'));
        if (ctx.state === 'running') return Promise.resolve(ctx);
        return ctx.resume().then(function () { return ctx; });
    }

    /** Beep por Windows (PHP/PowerShell): no depende de Chrome. */
    function reproducirAlertaSistema(tipo) {
        const t = String(tipo || 'aviso');
        return fetch('api_caja.php?action=alerta_sonido&tipo=' + encodeURIComponent(t) + '&_=' + Date.now(), {
            cache: 'no-store',
            method: 'GET'
        }).then(function (r) { return r.json(); }).then(function (res) {
            if (res && res.success) {
                audioDesbloqueado = true;
                actualizarBotonSonido();
                return true;
            }
            return false;
        }).catch(function () { return false; });
    }

    /** Secuencia de tonos (Web Audio), complemento al beep de Windows. */
    function reproducirTonos(tonos) {
        return asegurarCtxRunning().then(function (ctx) {
            let t = ctx.currentTime + 0.02;
            (tonos || []).forEach(function (tono) {
                const freq = Number(tono.freq) || 880;
                const dur = Number(tono.dur) || 0.2;
                const vol = Number(tono.vol) || 0.7;
                const osc = ctx.createOscillator();
                const gan = ctx.createGain();
                osc.type = 'square';
                osc.frequency.setValueAtTime(freq, t);
                gan.gain.setValueAtTime(0.0001, t);
                gan.gain.linearRampToValueAtTime(vol, t + 0.015);
                gan.gain.linearRampToValueAtTime(0.0001, t + dur);
                osc.connect(gan);
                gan.connect(ctx.destination);
                osc.start(t);
                osc.stop(t + dur + 0.03);
                t += dur + 0.07;
            });
            return true;
        }).catch(function () {
            return reproducirAudioTagFallback(tonos && tonos.length > 1 ? 3 : 1);
        });
    }

    function reproducirAudioTagFallback(veces) {
        return new Promise(function (resolve) {
            const el = document.getElementById('ck-beep-audio');
            if (!el) {
                resolve(false);
                return;
            }
            let i = 0;
            const reps = Math.max(1, Number(veces) || 1);
            function next() {
                if (i >= reps) {
                    resolve(true);
                    return;
                }
                i += 1;
                try {
                    el.pause();
                    el.currentTime = 0;
                    el.volume = 1;
                    const p = el.play();
                    if (p && typeof p.then === 'function') {
                        p.then(function () {
                            setTimeout(next, 320);
                        }).catch(function () {
                            resolve(false);
                        });
                    } else {
                        setTimeout(next, 320);
                    }
                } catch (e) {
                    resolve(false);
                }
            }
            next();
        });
    }

    function desbloquearAudio() {
        return reproducirAlertaSistema('test').then(function (ok) {
            if (ok) {
                audioDesbloqueado = true;
                actualizarBotonSonido();
            }
            // También intenta desbloquear Web Audio por si Chrome lo permite
            reproducirTonos([{ freq: 660, dur: 0.05, vol: 0.2 }]).catch(function () {});
            return !!ok;
        });
    }

    function reproducirBeep() {
        flashAvisoSonido();
        reproducirAlertaSistema('corto');
        return reproducirTonos([
            { freq: 880, dur: 0.28, vol: 0.75 }
        ]).catch(function () { return false; });
    }

    function reproducirAvisoPendientes() {
        flashAvisoSonido();
        reproducirAlertaSistema('aviso');
        return reproducirTonos([
            { freq: 740, dur: 0.18, vol: 0.8 },
            { freq: 990, dur: 0.22, vol: 0.85 },
            { freq: 740, dur: 0.28, vol: 0.8 }
        ]).catch(function () { return false; });
    }

    function esPedidoDeHoy(p) {
        const hoy = hoyISO();
        const prog = String((p && p.fechaProgramada) || '').slice(0, 10);
        if (/^\d{4}-\d{2}-\d{2}$/.test(prog)) return prog === hoy;
        const alta = String((p && p.fechaAlta) || '').slice(0, 10);
        return alta === hoy;
    }

    function hayPendientesHoy() {
        return Object.keys(pedidosActuales).some(function (id) {
            const p = pedidosActuales[id];
            return p && p.estado === 'pendiente' && esPedidoDeHoy(p);
        });
    }

    function hayPedidoEnPreparacion() {
        return Object.keys(pedidosActuales).some(function (id) {
            const p = pedidosActuales[id];
            return p && p.estado === 'en_preparacion';
        });
    }

    function registrarActividad() {
        ultimaActividadTs = Date.now();
    }

    /** Aviso periódico: pendientes de hoy, nadie en preparación, terminal idle 30s. */
    function revisarAvisoPendientesInactivos() {
        if (!hayPendientesHoy()) return;
        if (hayPedidoEnPreparacion()) return;
        // Modales abiertos = trabajando
        if (pesoModalCtx || touchCantidadCtx) return;

        const ahora = Date.now();
        if ((ahora - ultimaActividadTs) < AVISO_PENDIENTE_MS) return;
        if ((ahora - ultimoAvisoPendienteTs) < AVISO_PENDIENTE_MS) return;
        ultimoAvisoPendienteTs = ahora;
        reproducirAvisoPendientes();
    }

    function seleccionarBalanza(n) {
        const num = Number(n);
        if (!balanzasDisponibles.includes(num)) return;
        balanzaNumero = num;
        const numEl = document.getElementById('visor-balanza-num');
        if (numEl) numEl.textContent = 'B' + num;
        document.querySelectorAll('.ck-chip-balanza').forEach(function (btn) {
            btn.classList.toggle('activa', Number(btn.getAttribute('data-balanza')) === num);
        });
        const data = ultimosPesosPorBalanza[num];
        if (data) aplicarPesoAlVisor(data);
    }

    function setEstadoVisorSidebar(estado, texto) {
        const panel = document.getElementById('balanza-panel');
        const estEl = document.getElementById('visor-peso-estado');
        if (!estEl) return;
        estEl.textContent = texto;
        estEl.className = 'ck-balanza-estado ' + estado;
        if (panel) {
            panel.classList.toggle('estable', estado === 'estable');
        }
    }

    function aplicarPesoAlVisor(data) {
        const peso = parseFloat(data.peso_neto_kg ?? data.peso_kg ?? 0) || 0;
        const estable = !!data.estable;
        const enCero = peso <= 0.0005;

        const valorEl = document.getElementById('visor-peso-valor');
        if (valorEl) valorEl.textContent = fmtPeso(peso);

        if (estable || enCero) {
            setEstadoVisorSidebar('estable', enCero ? '○ EN CERO' : '✓ ESTABLE');
        } else if (peso > 0) {
            setEstadoVisorSidebar('inestable', '⏳ INESTABLE');
        } else {
            setEstadoVisorSidebar('cero', '○ EN CERO');
        }

        if (pesoModalCtx) {
            pesoModalValor = peso;
            pesoModalEstable = estable;
            actualizarUiPesoModal();
        }
    }

    function aplicarVisorSinDatos() {
        const valorEl = document.getElementById('visor-peso-valor');
        if (valorEl) valorEl.textContent = '0,000';
        setEstadoVisorSidebar('error', '⚠ Sin señal de balanza');
    }

    async function actualizarVisorBalanza() {
        if (actualizandoPeso) return;
        actualizandoPeso = true;
        try {
            const consultas = balanzasDisponibles.map(async function (n) {
                try {
                    const res = await fetchJson('api_caja.php?action=peso&balanza=' + n + '&_=' + Date.now(), {}, 1500);
                    if (res && res.success && res.data) return { balanza: n, data: res.data };
                } catch (e) { /* noop */ }
                return { balanza: n, data: null };
            });
            const resultados = await Promise.all(consultas);
            const pesosPorBalanza = {};
            const ahora = Date.now();

            resultados.forEach(function (r) {
                if (r.data) {
                    ultimosPesosPorBalanza[r.balanza] = r.data;
                    ultimosPesosTsPorBalanza[r.balanza] = ahora;
                    pesosPorBalanza[r.balanza] = r.data;
                } else {
                    const ts = Number(ultimosPesosTsPorBalanza[r.balanza] || 0);
                    if (ts > 0 && (ahora - ts) < 12000 && ultimosPesosPorBalanza[r.balanza]) {
                        pesosPorBalanza[r.balanza] = ultimosPesosPorBalanza[r.balanza];
                    } else {
                        pesosPorBalanza[r.balanza] = null;
                    }
                }
            });

            const dataActiva = pesosPorBalanza[balanzaNumero]
                || resultados.find(function (r) { return r.data && r.data.estable; })?.data
                || resultados.find(function (r) { return r.data; })?.data
                || null;

            if (dataActiva) {
                aplicarPesoAlVisor(dataActiva);
            } else {
                aplicarVisorSinDatos();
            }
        } catch (e) {
            aplicarVisorSinDatos();
        } finally {
            actualizandoPeso = false;
        }
    }

    function actualizarStats(pedidos) {
        const pendientes = pedidos.filter(function (p) { return p.estado === 'pendiente'; }).length;
        const enPrep = pedidos.filter(function (p) { return p.estado === 'en_preparacion'; }).length;
        const preparados = pedidos.filter(function (p) { return p.estado === 'preparado'; }).length;
        const activos = pendientes + enPrep;

        const elPend = document.getElementById('stat-pendientes');
        const elPrep = document.getElementById('stat-en-prep');
        const elDone = document.getElementById('stat-preparados');
        const elCountActivos = document.getElementById('count-activos');
        const elCountPrep = document.getElementById('count-preparados');

        if (elPend) elPend.textContent = pendientes + ' pend.';
        if (elPrep) elPrep.textContent = enPrep + ' prep.';
        if (elDone) elDone.textContent = preparados + ' listos';
        if (elCountActivos) elCountActivos.textContent = String(activos);
        if (elCountPrep) elCountPrep.textContent = String(preparados);
    }

    function estadoItemCocina(it) {
        const e = String((it && it.estadoItem) || 'pendiente').toLowerCase();
        if (e === 'confirmado' || e === 'sin_stock') return e;
        return 'pendiente';
    }

    function pedidoListoParaCajero(p) {
        const det = (p && p.detalle) || [];
        if (!det.length) return false;
        let confirmados = 0;
        for (let i = 0; i < det.length; i += 1) {
            const est = estadoItemCocina(det[i]);
            if (est === 'pendiente') return false;
            if (est === 'confirmado') confirmados += 1;
        }
        return confirmados > 0;
    }

    function renderCard(p, esNuevo) {
        const itemsHtml = (p.detalle || []).map(function (it) {
            const unidad = etiquetaUnidadItem(it);
            const idDetalle = parseInt(it.idDetalle || 0, 10) || 0;
            const cantidadActual = parseFloat(it.cantidad || 0) || 0;
            const estadoItem = estadoItemCocina(it);
            const badge = estadoItem === 'confirmado'
                ? '<span class="ck-item-badge ok">✓ Listo</span>'
                : (estadoItem === 'sin_stock'
                    ? '<span class="ck-item-badge sin">Sin stock</span>'
                    : '<span class="ck-item-badge pend">Pendiente</span>');

            let btnEditar = '';
            if (idDetalle > 0 && p.estado !== 'preparado') {
                if (estadoItem === 'sin_stock') {
                    btnEditar = '<button type="button" class="ck-item-edit" data-action="editar" data-pedido="' + p.idPedidoPrep + '" data-detalle="' + idDetalle + '" data-unidad="' + unidad + '" data-cantidad="' + cantidadActual + '" data-nombre="' + escHtml(it.nombre) + '">Restaurar / pesar</button>';
                } else {
                    btnEditar = (unidad === 'kg'
                        ? '<button type="button" class="ck-item-edit" data-action="editar" data-pedido="' + p.idPedidoPrep + '" data-detalle="' + idDetalle + '" data-unidad="' + unidad + '" data-cantidad="' + cantidadActual + '" data-nombre="' + escHtml(it.nombre) + '">Pesar</button>'
                        : '<button type="button" class="ck-item-edit" data-action="editar" data-pedido="' + p.idPedidoPrep + '" data-detalle="' + idDetalle + '" data-unidad="' + unidad + '" data-cantidad="' + cantidadActual + '" data-nombre="' + escHtml(it.nombre) + '">Editar u.</button>'
                          + '<button type="button" class="ck-item-edit ck-item-pesar" data-action="pesar-kg" data-pedido="' + p.idPedidoPrep + '" data-detalle="' + idDetalle + '" data-cantidad="' + cantidadActual + '" data-nombre="' + escHtml(it.nombre) + '">Pesar kg</button>')
                        + '<button type="button" class="ck-item-edit ck-item-sin-stock" data-action="sin-stock" data-pedido="' + p.idPedidoPrep + '" data-detalle="' + idDetalle + '" data-nombre="' + escHtml(it.nombre) + '">Sin stock</button>';
                }
            }

            const cantTxt = estadoItem === 'sin_stock'
                ? '—'
                : (fmtCant(it.cantidad) + ' ' + unidad);

            return '<div class="ck-item-row estado-' + estadoItem + '">'
                + '<div class="ck-item-main">'
                + '<span class="ck-item-nombre">' + escHtml(it.nombre) + '</span>'
                + badge
                + '</div>'
                + '<span class="ck-item-cant">' + cantTxt + '</span>'
                + '<div class="ck-item-actions">' + btnEditar + '</div>'
                + '</div>';
        }).join('');

        const obsHtml = p.observaciones
            ? '<div class="ck-card-obs">📝 ' + escHtml(p.observaciones) + '</div>'
            : '';

        const pendientesItems = ((p.detalle || []).filter(function (it) {
            return estadoItemCocina(it) === 'pendiente';
        })).length;
        const hintPrep = (p.estado === 'en_preparacion' && pendientesItems > 0)
            ? '<div class="ck-card-hint">Pesá o marcá sin stock cada artículo (' + pendientesItems + ' pendiente' + (pendientesItems === 1 ? '' : 's') + ')</div>'
            : '';

        let btnsHtml = '';
        if (p.estado === 'pendiente') {
            btnsHtml = '<button type="button" class="ck-btn btn-en-prep" data-action="estado" data-pedido="' + p.idPedidoPrep + '" data-estado="en_preparacion">🔥 Empezar preparación</button>';
        } else if (p.estado === 'en_preparacion') {
            const puedeListo = pedidoListoParaCajero(p);
            btnsHtml = '<button type="button" class="ck-btn btn-preparado" data-action="estado" data-pedido="' + p.idPedidoPrep + '" data-estado="preparado"' + (puedeListo ? '' : ' disabled title="Completá todos los artículos"') + '>✓ Listo para cajero</button>'
                + '<button type="button" class="ck-btn btn-cancelar" data-action="estado" data-pedido="' + p.idPedidoPrep + '" data-estado="pendiente">Volver a pendiente</button>';
        }
        btnsHtml += '<button type="button" class="ck-btn btn-cancelar-pedido" data-action="cancelar" data-pedido="' + p.idPedidoPrep + '">✕ Cancelar pedido</button>';

        return '<div class="ck-card ' + p.estado + (esNuevo ? ' nuevo' : '') + (parseInt(p.es_programado || 0, 10) === 1 ? ' programado' : '') + '" id="card-' + p.idPedidoPrep + '">'
            + '<div class="ck-card-header"><div style="flex:1;min-width:0;">'
            + '<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">'
            + '<span class="ck-card-cod">' + escHtml(p.codPedido) + '</span>'
            + '<span class="ck-estado-badge estado-' + p.estado + '">' + escHtml(LABEL_ESTADO[p.estado] || p.estado) + '</span>'
            + '</div>'
            + '<div class="ck-card-cliente">👤 ' + escHtml(p.nombreCliente) + '</div>'
            + '<div class="ck-card-meta">'
            + '<span class="ck-card-tipo ' + (p.tipoPrecio === 'mayorista' ? 'mayorista' : 'minorista') + '">' + labelTipoPrecio(p.tipoPrecio) + '</span>'
            + '<span class="ck-card-total">$ ' + fmtMoneda(p.total) + '</span>'
            + '</div>'
            + '</div><span class="ck-card-hora" style="' + (parseInt(p.es_programado || 0, 10) === 1 ? 'color:#fbbf24;font-weight:800;' : '') + '">📅 ' + escHtml(etiquetaDiaPedido(p)) + '</span></div>'
            + (etiquetaHorariosPrep(p) ? '<div class="ck-card-meta" style="margin-top:4px;font-size:12px;color:#94a3b8;">⏱ ' + escHtml(etiquetaHorariosPrep(p)) + '</div>' : '')
            + badgeProgramadoHtml(p)
            + '<div class="ck-card-body">' + itemsHtml + '</div>'
            + hintPrep
            + obsHtml
            + '<div class="ck-card-footer">' + btnsHtml + '</div>'
            + '</div>';
    }

    function pedidoBloqueadoEnCaja(p) {
        if (!p) return '';
        if (parseInt(p.bloqueado_cocina || 0, 10) === 1) {
            const ec = String(p.estado_cobro_venta || '').toLowerCase();
            return ec === 'pagado' ? 'cobrado' : 'caja';
        }
        if (p.venta_id) {
            const ec = String(p.estado_cobro_venta || '').toLowerCase();
            if (ec === 'pagado') return 'cobrado';
            if (ec && ec !== 'cancelado') return 'caja';
        }
        return '';
    }

    function renderItemPreparado(p) {
        const cantItems = (p.detalle || []).length;
        const resumen = (p.detalle || []).slice(0, 2).map(function (it) {
            return fmtCant(it.cantidad) + ' ' + etiquetaUnidadItem(it) + ' ' + escHtml(it.nombre);
        }).join(' · ');
        const mas = cantItems > 2 ? ' +' + (cantItems - 2) + ' más' : '';
        const bloqueo = pedidoBloqueadoEnCaja(p);
        const avisoCaja = bloqueo === 'cobrado'
            ? '<div class="ck-prep-lock">✓ Cobrado en caja</div>'
            : (bloqueo === 'caja' ? '<div class="ck-prep-lock">En caja — no se puede volver a preparación</div>' : '');
        const undoBtn = bloqueo
            ? ''
            : '<button type="button" class="ck-prep-undo" data-action="estado" data-pedido="' + p.idPedidoPrep + '" data-estado="en_preparacion" title="Volver a preparación">↩</button>';
        const cancelBtn = bloqueo
            ? ''
            : '<button type="button" class="ck-prep-cancel" data-action="cancelar" data-pedido="' + p.idPedidoPrep + '" title="Cancelar pedido">✕</button>';

        return '<div class="ck-prep-item' + (bloqueo ? ' bloqueado-caja' : '') + (parseInt(p.es_programado || 0, 10) === 1 ? ' programado' : '') + '" id="prep-' + p.idPedidoPrep + '">'
            + '<div class="ck-prep-cod">' + escHtml(p.codPedido) + '</div>'
            + '<div class="ck-prep-hora" style="' + (parseInt(p.es_programado || 0, 10) === 1 ? 'color:#fbbf24;font-weight:800;' : '') + '">' + escHtml(etiquetaDiaPedido(p)) + '</div>'
            + '<div class="ck-prep-cliente">👤 ' + escHtml(p.nombreCliente) + '</div>'
            + (etiquetaHorariosPrep(p) ? '<div class="ck-prep-meta" style="color:#94a3b8;">⏱ ' + escHtml(etiquetaHorariosPrep(p)) + '</div>' : '')
            + badgeProgramadoHtml(p)
            + avisoCaja
            + '<div class="ck-prep-actions">'
            + undoBtn
            + cancelBtn
            + '</div>'
            + '<div class="ck-prep-meta">'
            + '<span>' + resumen + mas + '</span>'
            + '<span>$ ' + fmtMoneda(p.total) + '</span>'
            + '</div>'
            + '</div>';
    }

    function renderListaPreparados(preparados) {
        const lista = document.getElementById('ck-list-preparados');
        if (!lista) return;
        if (!preparados.length) {
            lista.innerHTML = '<div class="ck-prep-empty">Sin pedidos preparados</div>';
            return;
        }
        lista.innerHTML = preparados.map(renderItemPreparado).join('');
    }

    function renderItemCancelado(p) {
        const cantItems = (p.detalle || []).length;
        const resumen = (p.detalle || []).slice(0, 2).map(function (it) {
            return fmtCant(it.cantidad) + ' ' + etiquetaUnidadItem(it) + ' ' + escHtml(it.nombre);
        }).join(' · ');
        const mas = cantItems > 2 ? ' +' + (cantItems - 2) + ' más' : '';

        return '<div class="ck-prep-item cancelado" id="cancel-' + p.idPedidoPrep + '">'
            + '<div class="ck-prep-cod ck-prep-cod-cancelado">' + escHtml(p.codPedido) + '</div>'
            + '<div class="ck-prep-hora">' + fmtHora(p.fechaAlta) + '</div>'
            + '<div class="ck-prep-cliente">👤 ' + escHtml(p.nombreCliente) + '</div>'
            + '<div class="ck-prep-meta">'
            + '<span>' + resumen + mas + '</span>'
            + '<span>$ ' + fmtMoneda(p.total) + '</span>'
            + '</div>'
            + '</div>';
    }

    function renderListaCancelados(cancelados) {
        const lista = document.getElementById('ck-list-cancelados');
        const countEl = document.getElementById('count-cancelados');
        if (!lista) return;
        if (countEl) countEl.textContent = String(cancelados.length);
        if (!cancelados.length) {
            lista.innerHTML = '<div class="ck-prep-empty">Sin pedidos cancelados</div>';
            return;
        }
        lista.innerHTML = cancelados.map(renderItemCancelado).join('');
    }

    function renderGrillas(pedidos) {
        const activos = pedidos.filter(function (p) { return p.estado !== 'preparado'; });
        const preparados = pedidos.filter(function (p) { return p.estado === 'preparado'; });
        const grid = document.getElementById('ck-grid');

        if (activos.length === 0) {
            grid.innerHTML = '<div class="ck-empty">✓ Sin pedidos pendientes — esperando nuevos pedidos</div>';
        } else {
            grid.innerHTML = activos.map(function (p) {
                return renderCard(p, !pedidosActuales[p.idPedidoPrep]);
            }).join('');
        }

        renderListaPreparados(preparados);
        actualizarStats(pedidos);
    }

    async function cargarPedidosCancelados() {
        try {
            const res = await fetchJson('api_caja.php?action=prep_pedidos_obtener_cancelados&_=' + Date.now());
            if (!res || !res.success) return;
            const cancelados = Array.isArray(res.data) ? res.data : [];
            renderListaCancelados(cancelados);
        } catch (e) { /* noop */ }
    }

    async function cancelarPedido(idPedidoPrep) {
        if (!window.confirm('¿Cancelar este pedido?')) return;

        const res = await fetchJson('api_caja.php?action=prep_pedidos_cancelar', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ idPedidoPrep: idPedidoPrep })
        });
        if (!res || !res.success) {
            window.alert((res && res.error) || 'No se pudo cancelar el pedido');
            return;
        }
        await cargarPedidos();
        await cargarPedidosCancelados();
    }

    async function cargarPedidos() {
        try {
            const res = await fetchJson('api_caja.php?action=prep_pedidos_obtener&_=' + Date.now());
            if (!res || !res.success) {
                document.getElementById('meta-refresh').textContent = 'Error: ' + ((res && res.error) || 'sin respuesta');
                return;
            }
            const pedidos = Array.isArray(res.data) ? res.data : [];
            let hayNuevos = false;
            pedidos.forEach(function (p) {
                if (!pedidosActuales[p.idPedidoPrep] && !primeraCarga) {
                    hayNuevos = true;
                }
            });
            const nuevoMapa = {};
            pedidos.forEach(function (p) { nuevoMapa[p.idPedidoPrep] = p; });
            pedidosActuales = nuevoMapa;
            renderGrillas(pedidos);

            if (hayNuevos) {
                // Sonido al entrar un pedido nuevo
                ultimoAvisoPendienteTs = Date.now();
                reproducirAvisoPendientes();
                const badge = document.getElementById('badge-new');
                badge.textContent = '¡Nuevo pedido!';
                badge.style.display = 'inline-block';
                setTimeout(function () { badge.style.display = 'none'; }, 4000);
            }
            primeraCarga = false;
            document.getElementById('meta-refresh').textContent = 'Última actualización: ' + new Date().toLocaleTimeString('es-AR');
        } catch (e) {
            document.getElementById('meta-refresh').textContent = 'Sin conexión con el servidor';
        }
    }

    async function actualizarCantidad(idPedidoPrep, idDetalle, cantidad, idUnidad) {
        const payload = {
            idPedidoPrep: idPedidoPrep,
            idDetalle: idDetalle,
            cantidad: Number(cantidad).toFixed(3)
        };
        if (idUnidad !== undefined && idUnidad !== null) {
            payload.idUnidad = parseInt(idUnidad, 10) === 2 ? 2 : 1;
        }
        const res = await fetchJson('api_caja.php?action=prep_pedidos_actualizar_cantidad', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        if (!res || !res.success) {
            window.alert((res && res.error) || 'No se pudo actualizar la cantidad');
            return false;
        }
        await cargarPedidos();
        return true;
    }

    async function imprimirTicketPreparacion(pedido) {
        if (!pedido) return;
        const items = (pedido.detalle || []).filter(function (it) {
            return estadoItemCocina(it) !== 'sin_stock' && (parseFloat(it.cantidad || 0) || 0) > 0;
        }).map(function (it) {
            const idUnidad = parseInt(it.idUnidad || 0, 10) === 2 ? 2 : 1;
            const unidadLbl = etiquetaUnidadItem(it);
            return {
                nombre: it.nombre,
                cantidad: parseFloat(it.cantidad || 0),
                precio: parseFloat(it.precio || 0),
                subtotal: parseFloat(it.subtotal || 0),
                idUnidad: idUnidad,
                unidad: unidadLbl === 'kg' ? 'KG' : 'UN',
                unidad_simbolo: unidadLbl === 'kg' ? 'KG' : 'UN'
            };
        });
        try {
            const res = await fetchJson('api_caja.php?action=imprimir_ticket_preparacion', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    cod_pedido: pedido.codPedido,
                    nombre_cliente: pedido.nombreCliente,
                    tipo_precio: pedido.tipoPrecio,
                    total: parseFloat(pedido.total || 0),
                    observaciones: pedido.observaciones || '',
                    items: items,
                    fecha: new Date().toLocaleString('es-AR')
                })
            });
            if (!res || !res.success) {
                window.alert('Pedido marcado preparado, pero no se pudo imprimir: ' + ((res && res.error) || 'error desconocido'));
            }
        } catch (e) {
            window.alert('Pedido marcado preparado, pero falló la impresión del ticket.');
        }
    }

    async function cambiarEstado(idPedidoPrep, nuevoEstado) {
        const card = document.getElementById('card-' + idPedidoPrep);
        const prepItem = document.getElementById('prep-' + idPedidoPrep);
        const contenedor = card || prepItem;
        if (contenedor) {
            contenedor.querySelectorAll('.ck-btn, .ck-prep-undo').forEach(function (b) { b.disabled = true; });
        }

        const pedidoAntes = pedidosActuales[idPedidoPrep] ? JSON.parse(JSON.stringify(pedidosActuales[idPedidoPrep])) : null;
        if (nuevoEstado === 'preparado' && pedidoAntes && !pedidoListoParaCajero(pedidoAntes)) {
            window.alert('Tenés que pesar o marcar sin stock todos los artículos antes de enviar al cajero.');
            if (contenedor) contenedor.querySelectorAll('.ck-btn, .ck-prep-undo').forEach(function (b) { b.disabled = false; });
            return;
        }

        try {
            const res = await fetchJson('api_caja.php?action=prep_pedidos_cambiar_estado', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ idPedidoPrep: idPedidoPrep, estado: nuevoEstado })
            });
            if (!res || !res.success) {
                window.alert((res && res.error) || 'No se pudo cambiar el estado');
                if (contenedor) contenedor.querySelectorAll('.ck-btn, .ck-prep-undo').forEach(function (b) { b.disabled = false; });
                return;
            }

            if (nuevoEstado === 'preparado') {
                await cargarPedidos();
                const pedidoPrint = pedidosActuales[idPedidoPrep];
                if (pedidoPrint) {
                    await imprimirTicketPreparacion(pedidoPrint);
                } else {
                    window.alert('Pedido preparado, pero no se encontró para imprimir el ticket. Recargá la pantalla.');
                }
            } else {
                await cargarPedidos();
            }
        } catch (e) {
            window.alert('Error de red al cambiar estado');
            if (contenedor) contenedor.querySelectorAll('.ck-btn, .ck-prep-undo').forEach(function (b) { b.disabled = false; });
        }
    }

    async function marcarSinStock(idPedidoPrep, idDetalle, nombre) {
        const ok = window.confirm('¿Marcar "' + (nombre || 'artículo') + '" como SIN STOCK?\nNo se cobrará ni irá al ticket del cajero.');
        if (!ok) return;
        const res = await fetchJson('api_caja.php?action=prep_pedidos_marcar_sin_stock', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ idPedidoPrep: idPedidoPrep, idDetalle: idDetalle })
        });
        if (!res || !res.success) {
            window.alert((res && res.error) || 'No se pudo marcar sin stock');
            return;
        }
        await cargarPedidos();
    }

    function abrirModalTouch(titulo, subtitulo, unidad, cantidadActual, onConfirm) {
        touchCantidadCtx = {
            unidad: unidad,
            valor: formatoValorTouch(cantidadActual, unidad),
            reemplazarAlEscribir: true,
            onConfirm: onConfirm
        };
        document.getElementById('ck-touch-title').textContent = titulo;
        document.getElementById('ck-touch-sub').textContent = subtitulo;
        actualizarDisplayTouch();
        document.getElementById('ck-touch-overlay').classList.add('show');
    }

    function cerrarModalTouch() {
        document.getElementById('ck-touch-overlay').classList.remove('show');
        touchCantidadCtx = null;
    }

    function actualizarDisplayTouch() {
        const display = document.getElementById('ck-touch-display');
        let v = touchCantidadCtx && touchCantidadCtx.valor ? touchCantidadCtx.valor : '0';
        if (!v) v = '0';
        display.textContent = v;
    }

    function tieneSeparadorDecimal(v) {
        return String(v || '').indexOf(',') >= 0 || String(v || '').indexOf('.') >= 0;
    }

    function teclaTouch(tecla) {
        if (!touchCantidadCtx) return;
        let v = String(touchCantidadCtx.valor || '');
        const reemplazar = !!touchCantidadCtx.reemplazarAlEscribir;
        const esKg = touchCantidadCtx.unidad === 'kg';

        if (tecla === 'del') {
            touchCantidadCtx.valor = reemplazar ? '0' : (v.length > 1 ? v.slice(0, -1) : '0');
            touchCantidadCtx.reemplazarAlEscribir = false;
            actualizarDisplayTouch();
            return;
        }
        // Coma o punto → siempre coma decimal (formato AR, igual que el visor)
        if (tecla === '.' || tecla === ',') {
            if (!esKg) return;
            if (reemplazar) {
                touchCantidadCtx.valor = '0,';
            } else if (!tieneSeparadorDecimal(v)) {
                touchCantidadCtx.valor = (v === '' ? '0' : v) + ',';
            }
            touchCantidadCtx.reemplazarAlEscribir = false;
            actualizarDisplayTouch();
            return;
        }
        if (/^\d$/.test(tecla)) {
            if (reemplazar) {
                touchCantidadCtx.valor = tecla;
            } else {
                // Máximo 3 decimales en kg
                if (esKg && tieneSeparadorDecimal(v)) {
                    const sep = v.indexOf(',') >= 0 ? ',' : '.';
                    const frac = v.split(sep)[1] || '';
                    if (frac.length >= 3) return;
                }
                touchCantidadCtx.valor = (v === '0') ? tecla : (v + tecla);
            }
            touchCantidadCtx.reemplazarAlEscribir = false;
            actualizarDisplayTouch();
        }
    }

    async function confirmarTouch() {
        if (!touchCantidadCtx) return;
        let cantidad = parseNumeroEs(touchCantidadCtx.valor);
        if (!isFinite(cantidad) || cantidad <= 0) {
            window.alert('Cantidad inválida');
            return;
        }
        if (touchCantidadCtx.unidad === 'kg') {
            cantidad = Math.round(cantidad * 1000) / 1000;
            if (cantidad <= 0) {
                window.alert('Peso inválido');
                return;
            }
        } else {
            cantidad = Math.round(cantidad);
            if (cantidad <= 0) {
                window.alert('Las unidades deben ser mayores a cero');
                return;
            }
        }
        const cb = touchCantidadCtx.onConfirm;
        cerrarModalTouch();
        if (typeof cb === 'function') {
            await cb(cantidad);
        }
    }

    function pesoManualDisponible() {
        return pesoManualModo !== 'deshabilitado';
    }

    function pesoManualPermitidoSinClave() {
        return pesoManualModo === 'siempre';
    }

    function actualizarVisibilidadPesoManual() {
        const btn = document.getElementById('btn-peso-manual');
        if (btn) {
            btn.style.display = pesoManualDisponible() ? '' : 'none';
        }
    }

    async function solicitarClaveSupervisorPesoManual() {
        const claveEsperada = String(claveSupervisorIngreso || '1234');
        if (pesoManualShared && typeof pesoManualShared.solicitarClaveSupervisorPrompt === 'function') {
            return pesoManualShared.solicitarClaveSupervisorPrompt({
                titulo: 'Ingresar peso manual',
                placeholder: 'Clave numérica de supervisor',
                claveEsperada: claveEsperada,
                preferTouch: true,
                onError: function (msg) { window.alert(msg || 'Clave incorrecta'); }
            });
        }
        if (pesoManualShared && typeof pesoManualShared.solicitarClaveSupervisorTouch === 'function') {
            return pesoManualShared.solicitarClaveSupervisorTouch({
                titulo: 'Ingresar peso manual',
                subtitulo: 'Clave numérica de supervisor',
                claveEsperada: claveEsperada,
                onError: function (msg) { window.alert(msg || 'Clave incorrecta'); }
            });
        }
        return false;
    }

    async function abrirTecladoPesoManual(valorActual, onConfirm) {
        if (!pesoManualDisponible()) {
            window.alert('Peso manual deshabilitado en Config Balmanz');
            return;
        }
        if (!pesoManualPermitidoSinClave()) {
            const ok = await solicitarClaveSupervisorPesoManual();
            if (!ok) return;
        }
        abrirModalTouch('Ingresar peso (kg)', 'Ejemplo: 2,350 kg (coma = decimal)', 'kg', valorActual || 0, onConfirm);
    }

    function cerrarModalPeso() {
        document.getElementById('modal-peso-overlay').classList.remove('show');
        pesoModalCtx = null;
        pesoModalValor = 0;
        pesoModalEstable = false;
    }

    function actualizarUiPesoModal() {
        const overlay = document.getElementById('modal-peso-overlay');
        if (!overlay || !overlay.classList.contains('show')) return;

        document.getElementById('modal-peso-valor').textContent = fmtPeso(pesoModalValor);
        const estEl = document.getElementById('modal-peso-estado');
        const btnOk = document.getElementById('btn-peso-confirmar');
        if (pesoModalEstable && pesoModalValor > 0) {
            estEl.textContent = '✓ ESTABLE';
            estEl.className = 'ck-peso-estado estable';
            btnOk.disabled = false;
        } else if (pesoModalValor <= 0) {
            estEl.textContent = '○ EN CERO';
            estEl.className = 'ck-peso-estado inestable';
            btnOk.disabled = true;
        } else {
            estEl.textContent = '⏳ INESTABLE';
            estEl.className = 'ck-peso-estado inestable';
            btnOk.disabled = true;
        }
    }

    function abrirModalPeso(ctx) {
        pesoModalCtx = ctx;
        const data = ultimosPesosPorBalanza[balanzaNumero];
        pesoModalValor = data ? (parseFloat(data.peso_neto_kg ?? data.peso_kg ?? 0) || 0) : 0;
        pesoModalEstable = data ? !!data.estable : false;
        document.getElementById('modal-peso-titulo').textContent = 'Pesar con balanza';
        document.getElementById('modal-peso-item').textContent = ctx.nombre || '';
        document.getElementById('modal-peso-overlay').classList.add('show');
        actualizarUiPesoModal();
    }

    function pesarItemEnKg(idPedidoPrep, idDetalle, nombre) {
        abrirModalPeso({
            idPedidoPrep: idPedidoPrep,
            idDetalle: idDetalle,
            nombre: nombre,
            onConfirm: async function (cantidad) {
                await actualizarCantidad(idPedidoPrep, idDetalle, cantidad, 2);
            }
        });
    }

    function editarCantidadItem(idPedidoPrep, idDetalle, unidad, cantidadActual, nombre) {
        const esKg = String(unidad).toLowerCase() === 'kg';
        const onConfirm = async function (cantidad) {
            await actualizarCantidad(idPedidoPrep, idDetalle, cantidad);
        };

        if (esKg) {
            abrirModalPeso({
                idPedidoPrep: idPedidoPrep,
                idDetalle: idDetalle,
                nombre: nombre,
                onConfirm: onConfirm
            });
            return;
        }

        abrirModalTouch(
            'Ingresar unidades',
            'Solo números enteros',
            'u.',
            cantidadActual,
            onConfirm
        );
    }

    document.addEventListener('click', function (ev) {
        const chip = ev.target.closest('.ck-chip-balanza');
        if (chip) {
            seleccionarBalanza(chip.getAttribute('data-balanza'));
            return;
        }

        const btn = ev.target.closest('[data-action]');
        if (!btn) return;
        const action = btn.getAttribute('data-action');
        if (action === 'estado') {
            cambiarEstado(parseInt(btn.getAttribute('data-pedido'), 10), btn.getAttribute('data-estado'));
        } else if (action === 'cancelar') {
            cancelarPedido(parseInt(btn.getAttribute('data-pedido'), 10));
        } else if (action === 'editar') {
            editarCantidadItem(
                parseInt(btn.getAttribute('data-pedido'), 10),
                parseInt(btn.getAttribute('data-detalle'), 10),
                btn.getAttribute('data-unidad'),
                parseFloat(btn.getAttribute('data-cantidad')),
                btn.getAttribute('data-nombre')
            );
        } else if (action === 'pesar-kg') {
            pesarItemEnKg(
                parseInt(btn.getAttribute('data-pedido'), 10),
                parseInt(btn.getAttribute('data-detalle'), 10),
                btn.getAttribute('data-nombre')
            );
        } else if (action === 'sin-stock') {
            marcarSinStock(
                parseInt(btn.getAttribute('data-pedido'), 10),
                parseInt(btn.getAttribute('data-detalle'), 10),
                btn.getAttribute('data-nombre')
            );
        }
    });

    document.querySelectorAll('.ck-touch-key').forEach(function (btn) {
        btn.addEventListener('click', function () {
            teclaTouch(btn.getAttribute('data-key'));
        });
    });
    document.getElementById('btn-touch-cancelar').addEventListener('click', cerrarModalTouch);
    document.getElementById('btn-touch-ok').addEventListener('click', confirmarTouch);
    document.getElementById('ck-touch-overlay').addEventListener('click', function (ev) {
        if (ev.target.id === 'ck-touch-overlay') cerrarModalTouch();
    });

    document.getElementById('btn-peso-cancelar').addEventListener('click', cerrarModalPeso);
    document.getElementById('btn-peso-confirmar').addEventListener('click', async function () {
        if (!pesoModalCtx || !pesoModalEstable || pesoModalValor <= 0) return;
        const ctx = pesoModalCtx;
        const cantidad = pesoModalValor;
        cerrarModalPeso();
        await ctx.onConfirm(cantidad);
    });
    document.getElementById('btn-peso-manual').addEventListener('click', async function () {
        if (!pesoModalCtx) return;
        const ctx = pesoModalCtx;
        const valorActual = pesoModalValor;
        cerrarModalPeso();
        await abrirTecladoPesoManual(valorActual, ctx.onConfirm);
    });
    document.getElementById('modal-peso-overlay').addEventListener('click', function (ev) {
        if (ev.target.id === 'modal-peso-overlay') cerrarModalPeso();
    });

    async function solicitarApagadoPc() {
        let claveAdmin = '';
        if (pesoManualShared && typeof pesoManualShared.solicitarClaveSupervisorTouch === 'function') {
            claveAdmin = await pesoManualShared.solicitarClaveSupervisorTouch({
                titulo: 'Apagar PC',
                subtitulo: 'Clave de administrador',
                claveEsperada: String(claveSupervisorIngreso || '1234'),
                validarClave: false,
                retornarValor: true,
                onError: function (msg) { window.alert(msg || 'Clave incorrecta'); }
            });
        } else {
            claveAdmin = window.prompt('Clave de administrador para apagar la PC:') || '';
        }
        if (!claveAdmin) return;

        if (!window.confirm('¿Apagar esta PC? Se apagará en 10 segundos.')) return;

        try {
            const res = await fetchJson('api_caja.php?action=apagar_pc', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ clave_admin: String(claveAdmin) })
            }, 5000);
            if (res && res.success) {
                window.alert('Apagado programado en 10 segundos.');
                return;
            }
            window.alert((res && res.error) || 'No se pudo programar el apagado');
        } catch (e) {
            window.alert('Error al solicitar apagado: ' + (e && e.message ? e.message : String(e)));
        }
    }

    document.getElementById('btn-fullscreen').addEventListener('click', function () {
        if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen().catch(function () {});
        } else {
            document.exitFullscreen();
        }
    });

    document.getElementById('btn-apagar-pc').addEventListener('click', function () {
        solicitarApagadoPc();
    });

    document.getElementById('btn-ingreso-stock').addEventListener('click', function () {
        window.location.href = 'ingreso_stock.php';
    });

    let pesoPollTimer = null;
    function programarVisorBalanza() {
        if (pesoPollTimer) {
            clearTimeout(pesoPollTimer);
        }
        const delayMs = pesoModalCtx ? 60 : 100;
        pesoPollTimer = setTimeout(async function () {
            await actualizarVisorBalanza();
            programarVisorBalanza();
        }, delayMs);
    }

    cargarPedidos();
    cargarPedidosCancelados();
    setInterval(cargarPedidos, 5000);
    setInterval(cargarPedidosCancelados, 5000);
    setInterval(revisarAvisoPendientesInactivos, 2000);
    actualizarVisorBalanza();
    programarVisorBalanza();
    actualizarVisibilidadPesoManual();

    ['pointerdown', 'touchstart', 'keydown', 'click'].forEach(function (evName) {
        document.addEventListener(evName, function () {
            registrarActividad();
            if (!audioDesbloqueado) desbloquearAudio();
        }, { passive: true });
    });

    const btnSonido = document.getElementById('btn-activar-sonido');
    if (btnSonido) {
        btnSonido.addEventListener('click', function (ev) {
            ev.preventDefault();
            ev.stopPropagation();
            reproducirAvisoPendientes();
        });
        actualizarBotonSonido();
    }

    // Intento temprano (sirve si Chrome arrancó con autoplay-policy=no-user-gesture-required)
    setTimeout(function () {
        if (!audioDesbloqueado) {
            desbloquearAudio().catch(function () {});
        }
    }, 800);

    registrarActividad();
})();
