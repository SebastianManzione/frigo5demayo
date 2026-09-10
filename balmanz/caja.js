    let vendedores = [];
    let estadoVendedoresEspera = 'cargando';
    let vendedorActivo = null;
    let vendedorCodigoActivo = null;
    let vendedorIdActivo = null;
    let vendedorColorActivo = '#667EEA';
    let carrito = [];  // Carrito compartido del servidor
    let inModoConfirmacion = false;  // Controla si estamos esperando confirmación
    let codigoEnConfirmacion = null; // Código en espera de confirmación
    let articuloEnConfirmacion = null;
    let intervaloCarrito = 1500;
    let timerCarrito = null;
    let ultimoPesoLeido = null;
    let ultimoPesoTimestamp = 0;
    let ultimoPesoEstableLeido = null;
    let ultimoPesoEstableTimestamp = 0;
    let primerIntentoPesoTimestamp = 0;
    let buscandoVendedor = false;
    let modoAnulacion = false;
    let modoCantidadUnidad = false;
    let articuloUnidadPendiente = null;
    let reemplazarCantidadEnProximoNumero = false;
    let actualizandoPeso = false;
    let buscandoArticulo = false;
    let confirmandoArticulo = false;
    let carritoSnapshot = '';
    let vendedoresEstado = {};
    let timerVendedoresEspera = null;
    const COMANDO_FINALIZAR = '9999';
    const COMANDO_CANCELAR = '9998';
    const COMANDO_REIMPRIMIR = '9997';
    const COMANDO_INGRESO_MERCADERIA = '8001';
    const BALMANZ_LOW_RESOURCE_MODE = true;
    const USE_REMOTE_DISPLAY_SYNC = true;
    const USE_STORAGE_DISPLAY_SYNC = false;
    const BALANZA_ERROR_TIMEOUT_MS = 2500;
    const BALANZA_POLL_INTERVAL_MS = 100;
    const DISPLAY_PESO_EMIT_MIN_MS = 1200;
    const claveSupervisorIngreso = String((window.BALMANZ_BOOT && window.BALMANZ_BOOT.claveSupervisorIngreso) || '');
    const supervisorUnlockDurationMs = 60 * 1000;

    function normalizarPesoManualModo(modo) {
        const valor = String(modo || '').toLowerCase();
        if (valor === 'deshabilitado' || valor === 'con_clave' || valor === 'siempre') {
            return valor;
        }
        if (window.BALMANZ_BOOT && Number(window.BALMANZ_BOOT.pesoManualDefault) === 1) {
            return 'siempre';
        }
        return 'con_clave';
    }

    const pesoManualModo = normalizarPesoManualModo(
        window.BALMANZ_BOOT && window.BALMANZ_BOOT.pesoManualModo
    );
    const ULTIMO_TICKET_STORAGE_KEY = 'balmanz_ultimo_ticket_cobro';
    let ultimoTicketCobro = null;

    function guardarUltimoTicketCobro(data) {
        if (!data || typeof data !== 'object') return;
        ultimoTicketCobro = data;
        try {
            localStorage.setItem(ULTIMO_TICKET_STORAGE_KEY, JSON.stringify(data));
        } catch (e) {}
    }

    function cargarUltimoTicketCobro() {
        if (ultimoTicketCobro && typeof ultimoTicketCobro === 'object') return ultimoTicketCobro;
        try {
            const raw = localStorage.getItem(ULTIMO_TICKET_STORAGE_KEY);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            if (!parsed || typeof parsed !== 'object') return null;
            ultimoTicketCobro = parsed;
            return parsed;
        } catch (e) {
            return null;
        }
    }

    // Canal BroadcastChannel para la pantalla secundaria del cliente (display_cliente.php)
    const _displayCh = (function() {
        try { return new BroadcastChannel('balmanz_display'); } catch (e) { return null; }
    })();
    let _displayRemoteKey = '';
    let _displayRemoteTs = 0;
    let _displayCierreBloqueadoHasta = 0;
    function _emitirDisplayRemoto(payload) {
        if (!payload || typeof payload !== 'object') return;
        const type = String(payload.type || '');
        if (!type || type === 'peso') return;
        // No sobreescribir venta_cerrada en el servidor con standby antes de que el display la lea
        if (type === 'standby' && Date.now() < _displayCierreBloqueadoHasta) return;
        if (type === 'venta_cerrada') {
            _displayCierreBloqueadoHasta = Date.now() + 7500;
        }
        const now = Date.now();
        const key = JSON.stringify(payload);
        if (key === _displayRemoteKey && (now - _displayRemoteTs) < 600) return;
        _displayRemoteKey = key;
        _displayRemoteTs = now;

        try {
            fetch('api_caja.php?action=set_display_estado', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ payload: payload })
            }).catch(function() {});
        } catch (e) {}
    }
    function _emitirDisplay(payload) {
        const type = String((payload && payload.type) || '');
        if (type === 'venta_cerrada') {
            _displayCierreBloqueadoHasta = Date.now() + 7500;
        }
        if ((type === 'vendedor' || type === 'carrito' || type === 'standby') && Date.now() < _displayCierreBloqueadoHasta) {
            return;
        }
        if (payload && typeof payload === 'object' && payload.type && payload.type !== 'peso' && !payload.modo_venta) {
            payload = Object.assign({}, payload, { modo_venta: normalizarModoVenta(modoVenta) });
        }
        if (_displayCh) { try { _displayCh.postMessage(payload); } catch (e) {} }
        if (USE_STORAGE_DISPLAY_SYNC) {
            try {
                localStorage.setItem('balmanz_display_state', JSON.stringify({ payload: payload, ts: Date.now() }));
            } catch (e) {}
        }
        if (USE_REMOTE_DISPLAY_SYNC) {
            _emitirDisplayRemoto(payload);
        }
    }
    let _displayPesoKey = '';
    let _displayPesoTs = 0;
    function _obtenerPesoParaDisplay(data) {
        if (!data || typeof data !== 'object') return 0;
        const neto = Number(data.peso_neto_kg);
        const bruto = Number(data.peso_kg);
        if (Number.isFinite(neto) && neto > 0) return neto;
        if (Number.isFinite(bruto) && bruto > 0) return bruto;
        if (Number.isFinite(neto) && neto >= 0) return neto;
        if (Number.isFinite(bruto) && bruto >= 0) return bruto;
        return 0;
    }
    function _emitirPesoDisplay(force) {
        const ahora = Date.now();
        const data = ultimoPesoLeido || null;
        const visible = !!(data && (ahora - ultimoPesoTimestamp) < BALANZA_ERROR_TIMEOUT_MS);
        const payload = {
            type: 'peso',
            visible: visible,
            peso: visible ? _obtenerPesoParaDisplay(data) : 0,
            estable: !!(visible && data.estable)
        };
        const key = [payload.visible ? 1 : 0, payload.peso.toFixed(3), payload.estable ? 1 : 0].join('|');
        if (!force && key === _displayPesoKey && (ahora - _displayPesoTs) < DISPLAY_PESO_EMIT_MIN_MS) return;
        _displayPesoKey = key;
        _displayPesoTs = ahora;
        _emitirDisplay(payload);
    }
    function _emitirEstadoActualDisplay() {
        if (vendedorActivo) {
            if (Array.isArray(carrito) && carrito.length > 0) {
                mostrarCarrito(carrito);
            } else {
                _emitirDisplay({ type: 'vendedor', nombre: vendedorActivo, codigo: vendedorCodigoActivo || '' });
            }
        } else {
            _emitirDisplay({ type: 'standby' });
        }
        _emitirPesoDisplay(true);
    }
    if (_displayCh) {
        const _onDisplayMessage = function(ev) {
            const msg = ev && ev.data;
            if (!msg || msg.type !== 'solicitar_estado') return;
            _emitirEstadoActualDisplay();
        };
        if (typeof _displayCh.addEventListener === 'function') {
            _displayCh.addEventListener('message', _onDisplayMessage);
        } else {
            _displayCh.onmessage = _onDisplayMessage;
        }
    }
    const COMBO_SUPERVISOR = ['+', '+', '*'];
    const COMBO_TIMEOUT_MS = 1800;
    const pesoManualShared = window.BalmanzPesoManualShared || null;
    const comboTracker = (pesoManualShared && typeof pesoManualShared.createComboTracker === 'function')
        ? pesoManualShared.createComboTracker(COMBO_TIMEOUT_MS, COMBO_SUPERVISOR)
        : null;
    const manualAuth = (pesoManualShared && typeof pesoManualShared.createManualAuthManager === 'function')
        ? pesoManualShared.createManualAuthManager({
            defaultAllowed: pesoManualModo === 'siempre',
            oneShot: true,
            durationMs: supervisorUnlockDurationMs
        })
        : null;
    let modoVenta = (() => {
        if (window.BALMANZ_BOOT && window.BALMANZ_BOOT.modoVenta) {
            return window.BALMANZ_BOOT.modoVenta === 'mayorista' ? 'mayorista' : 'minorista';
        }
        try {
            const guardado = localStorage.getItem('balmanz_modo_venta') || 'minorista';
            return guardado === 'mayorista' ? 'mayorista' : 'minorista';
        } catch (e) {
            return 'minorista';
        }
    })();
    let clienteVenta = { id_cliente: 0, nombre: '', direccion: '', telefono: '', cta_cte: 0 };
    let productosTouch = [];
    let productosTouchVisible = false;
    let timerBusquedaProductoTouch = null;
    let productoTouchUltimoQuery = '';
    let productosAccesoDirecto = [];
    let cambiandoModoVenta = false;
    let configAtajosSeleccionados = new Set();
    let configAtajosTodosProductos = [];
    let configAtajosModo = 'minorista';
    const MAX_CONFIG_ATAJOS = 40;
    let configAtajoDragCodigo = '';
    let configAtajoDropCodigo = '';
    let modoInterfaz = (() => {
        if (window.BALMANZ_BOOT && window.BALMANZ_BOOT.modoInterfaz) {
            return window.BALMANZ_BOOT.modoInterfaz === 'neo' ? 'neo' : 'teclado';
        }
        try {
            const guardado = localStorage.getItem('balmanz_modo_interfaz') || 'teclado';
            return guardado === 'neo' ? 'neo' : 'teclado';
        } catch (e) {
            return 'teclado';
        }
    })();
    let neoPanelActivo = 'productos';
    let neoModalTipo = '';
    let productoModalCursor = -1;
    let timerBusquedaNeoProducto = null;
    let productosAjaxController = null;
    let permitePesoManualTemporal = false;
    let supervisorUnlockUntil = 0;
    let comboNumericoBuffer = [];
    let comboNumericoLastTs = 0;
    let modoIngresoPesoManual = false;
    let modoIngresoGarron = false;
    let pesoManualPendienteKg = null;
    let loteGarronPendiente = '';
    const balanzasDisponibles = (window.BALMANZ_BOOT && Array.isArray(window.BALMANZ_BOOT.balanzasDisponibles))
        ? window.BALMANZ_BOOT.balanzasDisponibles
            .map((n) => Number(n))
            .filter((n) => Number.isInteger(n) && n > 0)
        : [];
    if (!balanzasDisponibles.length) {
        balanzasDisponibles.push(1);
    }

    let balanzaNumero = (window.BALMANZ_BOOT && Number(window.BALMANZ_BOOT.balanzaNumero) > 0)
        ? Number(window.BALMANZ_BOOT.balanzaNumero)
        : 1;
    const COLOR_BALANZA_1 = '#7ee6ff';
    const COLOR_BALANZA_2 = '#93c5fd';
    const ultimosPesosPorBalanza = {};
    const ultimosPesosTsPorBalanza = {};

    if (!balanzasDisponibles.includes(balanzaNumero)) {
        balanzaNumero = balanzasDisponibles[0];
    }

    function renderBalanzaNumero() {
        const label = document.getElementById('weightLabel') || document.querySelector('.weight-label');
        if (!label) return;
        label.textContent = `BALANZA #${balanzaNumero}`;

        const pesoDisplay = document.getElementById('pesoDisplay');
        if (pesoDisplay) {
            pesoDisplay.style.color = balanzaNumero === 1 ? COLOR_BALANZA_1 : COLOR_BALANZA_2;
            pesoDisplay.style.textShadow = '0 2px 2px rgba(0,0,0,.75), 0 0 14px rgba(0,0,0,.35)';
        }

        balanzasDisponibles.forEach((n) => {
            const btn = document.getElementById('btnSelBalanza' + n);
            if (btn) btn.classList.toggle('activa', balanzaNumero === n);
        });
    }

    function asegurarSelectorBalanzas() {
        if (balanzasDisponibles.length < 2) return;
        if (document.querySelector('.weight-balanza-selector')) return;

        const panel = document.querySelector('.weight-panel');
        const label = document.getElementById('weightLabel') || (panel ? panel.querySelector('.weight-label') : null);
        if (!panel || !label) return;

        const wrap = document.createElement('div');
        wrap.className = 'weight-balanza-selector';
        wrap.style.display = 'flex';
        wrap.style.gap = '8px';
        wrap.style.justifyContent = 'center';
        wrap.style.margin = '6px 0 8px';
        wrap.innerHTML = balanzasDisponibles.map((n) => (
            `<button type="button" id="btnSelBalanza${n}" class="producto-touch-quick-btn" style="min-width:120px;" data-balanza="${n}">` +
            `B${n} <span id="miniPesoB${n}">0,000</span></button>`
        )).join('');

        if (label.nextSibling) {
            label.parentNode.insertBefore(wrap, label.nextSibling);
        } else {
            label.parentNode.appendChild(wrap);
        }
    }

    function asegurarPanelPesosDual() {
        // Panel dual solo para hardware B1+B2 real
        const esDualB1B2 = balanzasDisponibles.length === 2
            && balanzasDisponibles.includes(1)
            && balanzasDisponibles.includes(2);
        if (!esDualB1B2) {
            const viejo = document.getElementById('panelPesosDual');
            if (viejo) viejo.remove();
            return;
        }
        if (document.getElementById('panelPesosDual')) return;

        const panel = document.querySelector('.weight-panel');
        if (!panel) return;

        const dual = document.createElement('div');
        dual.id = 'panelPesosDual';
        dual.style.display = 'grid';
        dual.style.gridTemplateColumns = 'repeat(2,minmax(0,1fr))';
        dual.style.gap = '8px';
        dual.style.margin = '8px 0 10px';
        dual.innerHTML = '' +
            '<div id="dualCardB1" style="position:relative;border:1px solid rgba(20,184,166,.45);background:rgba(15,118,110,.12);border-radius:10px;padding:8px 8px 6px;text-align:center;">' +
            '  <div id="dualActB1" style="position:absolute;top:6px;right:8px;font-size:10px;font-weight:900;letter-spacing:.5px;padding:2px 6px;border-radius:999px;background:rgba(20,184,166,.2);color:#99f6e4;border:1px solid rgba(45,212,191,.35);display:none;">ACTIVA</div>' +
            '  <div style="font-size:11px;font-weight:800;opacity:.95;color:#d9fffa;">BALANZA 1</div>' +
            '  <div id="dualPesoB1" style="font-size:20px;font-weight:900;line-height:1.15;color:#f8fafc;text-shadow:0 1px 1px rgba(0,0,0,.55);">0,000</div>' +
            '  <div id="dualEstB1" style="font-size:11px;font-weight:700;opacity:.85;">--</div>' +
            '</div>' +
            '<div id="dualCardB2" style="position:relative;border:1px solid rgba(59,130,246,.45);background:rgba(30,58,138,.12);border-radius:10px;padding:8px 8px 6px;text-align:center;">' +
            '  <div id="dualActB2" style="position:absolute;top:6px;right:8px;font-size:10px;font-weight:900;letter-spacing:.5px;padding:2px 6px;border-radius:999px;background:rgba(59,130,246,.2);color:#bfdbfe;border:1px solid rgba(147,197,253,.35);display:none;">ACTIVA</div>' +
            '  <div style="font-size:11px;font-weight:800;opacity:.95;color:#dbeafe;">BALANZA 2</div>' +
            '  <div id="dualPesoB2" style="font-size:20px;font-weight:900;line-height:1.15;color:#f8fafc;text-shadow:0 1px 1px rgba(0,0,0,.55);">0,000</div>' +
            '  <div id="dualEstB2" style="font-size:11px;font-weight:700;opacity:.85;">--</div>' +
            '</div>';

        const btnManual = document.getElementById('btnPesoManualVisible');
        if (btnManual && btnManual.parentNode === panel) {
            panel.insertBefore(dual, btnManual);
        } else {
            panel.appendChild(dual);
        }
    }

    function setBalanzaActiva(numero) {
        const n = Number(numero);
        if (!balanzasDisponibles.includes(n)) return;
        balanzaNumero = n;
        renderBalanzaNumero();
        if (typeof refrescarUltimoTurnero === 'function') {
            refrescarUltimoTurnero();
        }
    }

    function enlazarControlesBalanzas() {
        balanzasDisponibles.forEach((n) => {
            const btn = document.getElementById('btnSelBalanza' + n);
            if (btn && !btn.dataset.boundBalanza) {
                btn.dataset.boundBalanza = '1';
                btn.addEventListener('click', () => setBalanzaActiva(n));
            }
            const dualCard = document.getElementById('dualCardB' + n);
            if (dualCard && !dualCard.dataset.boundBalanza) {
                dualCard.dataset.boundBalanza = '1';
                dualCard.style.cursor = 'pointer';
                dualCard.title = 'Seleccionar balanza ' + n;
                dualCard.addEventListener('click', () => setBalanzaActiva(n));
            }
        });
    }

    function actualizarMiniPesos(pesosPorBalanza) {
        const miniB1 = document.getElementById('miniPesoB1');
        const miniB2 = document.getElementById('miniPesoB2');
        const dualPesoB1 = document.getElementById('dualPesoB1');
        const dualPesoB2 = document.getElementById('dualPesoB2');
        const dualEstB1 = document.getElementById('dualEstB1');
        const dualEstB2 = document.getElementById('dualEstB2');
        const dualActB1 = document.getElementById('dualActB1');
        const dualActB2 = document.getElementById('dualActB2');
        const dualCardB1 = document.getElementById('dualCardB1');
        const dualCardB2 = document.getElementById('dualCardB2');

        const dataB1 = pesosPorBalanza[1] || null;
        const dataB2 = pesosPorBalanza[2] || null;

        if (miniB1) {
            const pesoB1 = Number((dataB1 && dataB1.peso_neto_kg) || 0);
            miniB1.textContent = formatearPeso(pesoB1);
            miniB1.style.color = COLOR_BALANZA_1;
            miniB1.style.textShadow = '0 1px 1px rgba(0,0,0,.65)';
        }
        if (miniB2) {
            const pesoB2 = Number((dataB2 && dataB2.peso_neto_kg) || 0);
            miniB2.textContent = formatearPeso(pesoB2);
            miniB2.style.color = COLOR_BALANZA_2;
            miniB2.style.textShadow = '0 1px 1px rgba(0,0,0,.65)';
        }

        if (dualPesoB1) {
            const v = Number((dataB1 && dataB1.peso_neto_kg) || 0);
            dualPesoB1.textContent = formatearPeso(v);
            dualPesoB1.style.color = COLOR_BALANZA_1;
            dualPesoB1.style.textShadow = '0 1px 1px rgba(0,0,0,.65)';
        }
        if (dualPesoB2) {
            const v = Number((dataB2 && dataB2.peso_neto_kg) || 0);
            dualPesoB2.textContent = formatearPeso(v);
            dualPesoB2.style.color = COLOR_BALANZA_2;
            dualPesoB2.style.textShadow = '0 1px 1px rgba(0,0,0,.65)';
        }

        if (dualEstB1) {
            const p = Number((dataB1 && (dataB1.peso_neto_kg ?? dataB1.peso_kg)) || 0);
            const enCero = !!dataB1 && p <= 0.0005;
            dualEstB1.textContent = dataB1 ? (enCero ? 'EN CERO' : (dataB1.estable ? 'ESTABLE' : 'INESTABLE')) : '--';
            dualEstB1.style.color = dataB1 ? (enCero ? '#64748b' : (dataB1.estable ? '#16a34a' : '#d97706')) : '#6b7280';
        }
        if (dualEstB2) {
            const p = Number((dataB2 && (dataB2.peso_neto_kg ?? dataB2.peso_kg)) || 0);
            const enCero = !!dataB2 && p <= 0.0005;
            dualEstB2.textContent = dataB2 ? (enCero ? 'EN CERO' : (dataB2.estable ? 'ESTABLE' : 'INESTABLE')) : '--';
            dualEstB2.style.color = dataB2 ? (enCero ? '#64748b' : (dataB2.estable ? '#16a34a' : '#d97706')) : '#6b7280';
        }

        if (dualCardB1) {
            dualCardB1.style.outline = (balanzaNumero === 1) ? '2px solid #14b8a6' : 'none';
        }
        if (dualCardB2) {
            dualCardB2.style.outline = (balanzaNumero === 2) ? '2px solid #3b82f6' : 'none';
        }
        if (dualActB1) {
            dualActB1.style.display = (balanzaNumero === 1) ? 'inline-flex' : 'none';
        }
        if (dualActB2) {
            dualActB2.style.display = (balanzaNumero === 2) ? 'inline-flex' : 'none';
        }

        // Reforzar enlace cuando el DOM se recompone en modo Neo.
        enlazarControlesBalanzas();
    }

    function normalizarTextoGarron(valor = '') {
        let limpio = String(valor || '').trim();
        if (limpio === '') return '';
        limpio = limpio.replace(/[^A-Za-z0-9\-\._\/ ]+/g, '').trim();
        if (limpio.length > 40) {
            limpio = limpio.slice(0, 40);
        }
        return limpio;
    }

    function resetFlujoManualSecuencial() {
        modoIngresoPesoManual = false;
        modoIngresoGarron = false;
        pesoManualPendienteKg = null;
        loteGarronPendiente = '';
    }

    function pesoManualDisponible() {
        return pesoManualModo !== 'deshabilitado';
    }

    function pesoManualHabilitado() {
        if (pesoManualModo === 'deshabilitado') {
            permitePesoManualTemporal = false;
            return false;
        }
        if (pesoManualModo === 'siempre') {
            permitePesoManualTemporal = true;
            return true;
        }
        if (manualAuth) {
            permitePesoManualTemporal = manualAuth.isEnabled();
            return permitePesoManualTemporal;
        }
        permitePesoManualTemporal = Date.now() < supervisorUnlockUntil;
        return permitePesoManualTemporal;
    }

    function actualizarVisibilidadPesoManual() {
        const ocultar = !pesoManualDisponible();
        ['btnPesoManualVisible'].forEach(function (id) {
            const el = document.getElementById(id);
            if (el) el.style.display = ocultar ? 'none' : '';
        });
        document.querySelectorAll('[onclick*="peso_manual"]').forEach(function (btn) {
            btn.style.display = ocultar ? 'none' : '';
        });
    }

    function articuloPesoEnConfirmacion() {
        return Boolean(inModoConfirmacion && articuloEnConfirmacion && !esProductoUnidad(articuloEnConfirmacion));
    }

    function normalizarTeclaCombo(e) {
        if (pesoManualShared && typeof pesoManualShared.normalizarTeclaCombo === 'function') {
            return pesoManualShared.normalizarTeclaCombo(e);
        }
        const key = String(e.key || '');
        const code = String(e.code || '');
        if (key === '+' || code === 'NumpadAdd') return '+';
        if (key === '*' || key.toLowerCase() === 'multiply' || code === 'NumpadMultiply') return '*';
        return '';
    }

    function registrarComboNumerico(e) {
        if (comboTracker && typeof comboTracker.register === 'function') {
            return comboTracker.register(e);
        }

        const tecla = normalizarTeclaCombo(e);
        if (!tecla) {
            if (e.key !== 'Shift') {
                comboNumericoBuffer = [];
            }
            return false;
        }

        const ahora = Date.now();
        if ((ahora - comboNumericoLastTs) > COMBO_TIMEOUT_MS) {
            comboNumericoBuffer = [];
        }
        comboNumericoLastTs = ahora;

        comboNumericoBuffer.push(tecla);
        if (comboNumericoBuffer.length > COMBO_SUPERVISOR.length) {
            comboNumericoBuffer = comboNumericoBuffer.slice(-COMBO_SUPERVISOR.length);
        }

        if (comboNumericoBuffer.length === COMBO_SUPERVISOR.length
            && comboNumericoBuffer.every((k, i) => k === COMBO_SUPERVISOR[i])) {
            comboNumericoBuffer = [];
            return true;
        }
        return false;
    }

    async function confirmarIngresoPesoManual(valor) {
        const numero = Number(String(valor || '').replace(',', '.'));
        if (!Number.isFinite(numero) || numero <= 0) {
            await swalError('Ingresá un peso válido en kg (ej: 1.250)');
            return;
        }

        pesoManualPendienteKg = numero;
        modoIngresoPesoManual = false;

        if (modoVenta === 'mayorista' && Number(clienteVenta.id_cliente || 0) > 0) {
            modoIngresoGarron = true;
            const input = document.getElementById('codigoInput');
            if (input) {
                input.value = '';
            }
            const info = document.getElementById('articuloInfo');
            if (info) {
                info.className = 'articulo-info articulo-success';
                info.innerHTML = 'Paso 4/4: ingresá número de garrón (opcional) y ENTER. Si no aplica, presioná ENTER vacío.';
            }
            actualizarModoEntrada();
            return;
        }

        await agregarAlCarrito(codigoEnConfirmacion, vendedorActivo, pesoManualPendienteKg, '', true, {
            nombreProducto: articuloEnConfirmacion && articuloEnConfirmacion.nombre ? articuloEnConfirmacion.nombre : ''
        });
    }

    async function confirmarIngresoGarron(valor) {
        const garron = normalizarTextoGarron(valor);
        loteGarronPendiente = garron;
        modoIngresoGarron = false;
        await agregarAlCarrito(codigoEnConfirmacion, vendedorActivo, Number(pesoManualPendienteKg || 0), loteGarronPendiente, true, {
            nombreProducto: articuloEnConfirmacion && articuloEnConfirmacion.nombre ? articuloEnConfirmacion.nombre : ''
        });
    }

    async function fetchJsonConTimeout(url, options = {}, timeoutMs = 4500) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), timeoutMs);
        try {
            const response = await fetch(url, {
                ...options,
                signal: controller.signal,
            });
            return await response.json();
        } finally {
            clearTimeout(timer);
        }
    }

    function swalNotify(icon, title, text = '') {
        if (window.Swal) {
            Swal.fire({
                icon,
                title,
                text,
                toast: true,
                position: 'top-end',
                timer: 1100,
                timerProgressBar: true,
                showConfirmButton: false,
                showClass: { popup: '' },
                hideClass: { popup: '' },
                customClass: { container: 'swal-topmost' },
            });
            return Promise.resolve();
        }
        if (text) {
            mostrarNotificacion(`${title} - ${text}`);
        } else {
            mostrarNotificacion(title);
        }
        return Promise.resolve();
    }

    function swalVentaFinalizada(titulo, texto) {
        if (window.Swal) {
            return Swal.fire({
                icon: 'success',
                title: titulo,
                html: texto ? `<div style="font-size:16px;font-weight:700;color:#1e3a5f;margin-top:6px;">${texto}</div>` : '',
                timer: 1600,
                timerProgressBar: true,
                showConfirmButton: false,
                allowOutsideClick: false,
                showClass: { popup: 'swal2-zoom-in' },
                hideClass: { popup: '' },
                customClass: { popup: 'swal-venta-ok', container: 'swal-topmost' },
            });
        }
        mostrarNotificacion(`${titulo} ${texto}`);
        return Promise.resolve();
    }

    function imprimirTicketCobroCliente(data) {
        const ticketCodigo = String(data && data.ticket_codigo ? data.ticket_codigo : '').trim();
        if (!ticketCodigo) return Promise.resolve({ success: false, reason: 'ticket_codigo_vacio' });
        guardarUltimoTicketCobro(data);

        const numeroVenta = Number(data && data.numero_venta ? data.numero_venta : 0);
        const total       = Number(data && data.total ? data.total : 0);
        const modo        = String(data && data.modo_venta ? data.modo_venta : '').trim() || 'MINORISTA';
        const vendedor    = String(data && data.vendedor_cierre ? data.vendedor_cierre : '').trim();
        const itemsTicket = itemsRaw.map(function (item) {
            let un = String(item && (item.unidad || item.simbolo || item.unidad_simbolo || '') || '').trim().toUpperCase();
            const idU = Number(item && (item.idUnidad || item.id_unidad || 0));
            if (idU === 1 || un === 'UN' || un === 'U' || un === 'UND' || un === 'UNIDAD' || un === 'UNIDADES') {
                un = 'UN';
            } else if (idU === 2 || un === 'KG' || un === 'KGS' || un === 'KILO' || un === 'KILOS') {
                un = 'KG';
            }
            return {
                codigo: String(item && (item.codigo || item.codigo_producto || '') || ''),
                idProducto: Number(item && (item.idProducto || item.id_producto || 0)),
                nombre: String(item && (item.nombre || item.descripcion || '') || ''),
                cantidad: numeroSeguro(item && item.cantidad),
                unidad: un,
                precio_unitario: numeroSeguro(item && (item.precio || item.precio_unitario || 0)),
                subtotal: numeroSeguro(item && item.subtotal),
            };
        });
        const now         = new Date();
        const fechaHora   = now.toLocaleString('es-AR');

        return fetch('api_caja.php?action=imprimir_ticket', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                ticket_codigo:   ticketCodigo,
                numero_venta:    numeroVenta,
                total:           total,
                modo_venta:      modo,
                vendedor_cierre: vendedor,
                items:           itemsTicket,
                fecha:           fechaHora,
            }),
        }).then(r => r.json()).then(json => {
            if (!json || !json.success) {
                const msg = (json && json.error) ? json.error : 'Sin respuesta del servidor';
                swalError('Error al imprimir ticket: ' + msg);
                return { success: false, reason: 'api_error', message: msg };
            }

            const impreso = !!(json && json.data && json.data.impreso);
            if (!impreso) {
                const motivo = String((json && json.data && json.data.motivo) ? json.data.motivo : 'ticket no impreso').trim();
                swalNotify('info', 'Ticket no impreso', motivo.replace('printer_ticket_nombre', 'impresora'));
                return { success: false, reason: 'not_printed', message: motivo };
            }
            return { success: true };
        }).catch(err => {
            swalError('Error al imprimir ticket: ' + (err && err.message ? err.message : String(err)));
            return { success: false, reason: 'network_error', message: err && err.message ? err.message : String(err) };
        });
    }

    async function solicitarClaveAdminIngresoStock(opciones = {}) {
        const claveEsperada = String(claveSupervisorIngreso || '1234');
        const titulo = String(opciones.titulo || 'Abrir ingreso de stock');
        const placeholder = String(opciones.placeholder || 'Clave administrador');
        const confirmButtonText = String(opciones.confirmButtonText || 'Validar');
        const mensajePrompt = String(opciones.mensajePrompt || 'Contraseña de administrador:');
        const mensajeError = String(opciones.mensajeError || 'Contraseña incorrecta');
        const retornarClave = !!opciones.retornarClave;

        if (esModoTouch() && pesoManualShared && typeof pesoManualShared.solicitarClaveSupervisorTouch === 'function') {
            const resultadoTouch = await pesoManualShared.solicitarClaveSupervisorTouch({
                titulo,
                subtitulo: placeholder,
                claveEsperada,
                validarClave: !retornarClave,
                retornarValor: retornarClave,
                onError: swalError,
            });
            if (retornarClave) {
                return resultadoTouch ? String(resultadoTouch) : false;
            }
            return !!resultadoTouch;
        }

        if (!window.Swal) {
            if (pesoManualShared && typeof pesoManualShared.solicitarClaveSupervisorTouch === 'function') {
                const resultadoTouch = await pesoManualShared.solicitarClaveSupervisorTouch({
                    titulo,
                    subtitulo: placeholder,
                    claveEsperada,
                    validarClave: !retornarClave,
                    retornarValor: retornarClave,
                    onError: swalError,
                });
                if (retornarClave) {
                    return resultadoTouch ? String(resultadoTouch) : false;
                }
                return !!resultadoTouch;
            }
            const clave = window.prompt(mensajePrompt);
            if (clave === null) return false;
            // Si retornarClave, el servidor valida — solo verificar localmente cuando usamos clave local
            if (!retornarClave && String(clave) !== claveEsperada) {
                swalError(mensajeError);
                return false;
            }
            return retornarClave ? String(clave) : true;
        }

        let resultado;
        try {
            resultado = await Swal.fire({
            title: titulo,
            html: '<input id="swalClaveIngresoStock" type="text" class="swal2-input" placeholder="' + escapeHtml(placeholder) + '" '
                + 'autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" '
                + 'name="balmanz-admin-code" aria-autocomplete="none" inputmode="numeric" readonly '
                + 'data-lpignore="true" data-1p-ignore="true" data-bwignore="true" '
                + 'data-form-type="other" style="margin-bottom:8px;-webkit-text-security:disc;text-security:disc;">'
                + '<div id="swalClavePad" style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;max-width:260px;margin:0 auto;">'
                + '  <button type="button" data-k="1" class="swal-clave-btn">1</button>'
                + '  <button type="button" data-k="2" class="swal-clave-btn">2</button>'
                + '  <button type="button" data-k="3" class="swal-clave-btn">3</button>'
                + '  <button type="button" data-k="4" class="swal-clave-btn">4</button>'
                + '  <button type="button" data-k="5" class="swal-clave-btn">5</button>'
                + '  <button type="button" data-k="6" class="swal-clave-btn">6</button>'
                + '  <button type="button" data-k="7" class="swal-clave-btn">7</button>'
                + '  <button type="button" data-k="8" class="swal-clave-btn">8</button>'
                + '  <button type="button" data-k="9" class="swal-clave-btn">9</button>'
                + '  <button type="button" data-k="back" class="swal-clave-btn">⌫</button>'
                + '  <button type="button" data-k="0" class="swal-clave-btn">0</button>'
                + '  <button type="button" data-k="clear" class="swal-clave-btn">C</button>'
                + '</div>',
            showCancelButton: true,
                confirmButtonText: confirmButtonText,
            cancelButtonText: 'Cancelar',
            background: '#121212',
            color: '#f0f0f0',
            allowEnterKey: true,
            focusConfirm: false,
            didOpen: () => {
                const input = document.getElementById('swalClaveIngresoStock');
                if (!input) {
                    console.error('[caja] solicitarClaveAdminIngresoStock: input no encontrado');
                    return;
                }
                input.removeAttribute('readonly');
                input.setAttribute('autocomplete', 'off');
                input.setAttribute('name', 'balmanz-admin-code');
                input.setAttribute('data-form-type', 'other');
                input.focus();
                input.addEventListener('keydown', (ev) => {
                    if (ev.key === 'Enter') {
                        ev.preventDefault();
                        Swal.clickConfirm();
                    }
                });
                const buttons = document.querySelectorAll('#swalClavePad .swal-clave-btn');
                if (!buttons.length) {
                    console.error('[caja] solicitarClaveAdminIngresoStock: pad numerico no encontrado');
                    return;
                }
                buttons.forEach((btn) => {
                    btn.style.border = '1px solid rgba(201,162,39,.35)';
                    btn.style.background = 'linear-gradient(180deg,#2a2a2a 0%,#191919 100%)';
                    btn.style.color = '#f6edd1';
                    btn.style.borderRadius = '8px';
                    btn.style.minHeight = '40px';
                    btn.style.fontWeight = '800';
                    btn.addEventListener('click', () => {
                        if (!input) return;
                        const key = String(btn.getAttribute('data-k') || '');
                        if (key === 'back') {
                            input.value = String(input.value || '').slice(0, -1);
                            input.focus();
                            return;
                        }
                        if (key === 'clear') {
                            input.value = '';
                            input.focus();
                            return;
                        }
                        if (/^\d$/.test(key)) {
                            input.value = String(input.value || '') + key;
                            input.focus();
                        }
                    });
                });
            },
            preConfirm: () => {
                const input = document.getElementById('swalClaveIngresoStock');
                const value = input ? String(input.value || '').trim() : '';
                if (!value) {
                    Swal.showValidationMessage('Ingresá la clave');
                    return false;
                }
                return value;
            }
            });
        } catch (e) {
            console.error('[caja] solicitarClaveAdminIngresoStock error:', e);
            throw e;
        }

        if (!resultado.isConfirmed) return false;

        // Si retornarClave, la validación la hace el servidor — no verificar localmente
        if (!retornarClave && String(resultado.value || '') !== claveEsperada) {
            swalError(mensajeError);
            return false;
        }

        return retornarClave ? String(resultado.value || '') : true;
    }

    async function solicitarClaveSupervisorParaPesoManual() {
        const claveEsperada = String(claveSupervisorIngreso || '1234');

        if (pesoManualShared && typeof pesoManualShared.solicitarClaveSupervisorPrompt === 'function') {
            const ok = await pesoManualShared.solicitarClaveSupervisorPrompt({
                titulo: 'Habilitar peso manual',
                placeholder: 'Clave numérica de supervisor',
                claveEsperada,
                preferTouch: esModoTouch(),
                onError: swalError,
                Swal: window.Swal,
            });
            if (!ok) return false;
        } else if (pesoManualShared && typeof pesoManualShared.solicitarClaveSupervisorTouch === 'function') {
            const ok = await pesoManualShared.solicitarClaveSupervisorTouch({
                titulo: 'Habilitar peso manual',
                subtitulo: 'Clave numérica de supervisor',
                claveEsperada,
                onError: swalError,
            });
            if (!ok) return false;
        } else if (!window.Swal) {
            return false;
        } else {
            const resultado = await Swal.fire({
                title: 'Habilitar peso manual',
                html: '<input id="swalClavePesoManual" type="tel" class="swal2-input" placeholder="Clave supervisor" '
                    + 'autocomplete="new-password" autocapitalize="off" autocorrect="off" spellcheck="false" '
                    + 'name="one-time-code" inputmode="numeric" readonly '
                    + 'data-lpignore="true" data-1p-ignore="true" data-bwignore="true" '
                    + 'style="-webkit-text-security: disc; text-security: disc; margin-bottom:8px;">'
                    + '<div id="swalClavePesoPad" style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;max-width:260px;margin:0 auto;">'
                    + '  <button type="button" data-k="1" class="swal-clave-btn">1</button>'
                    + '  <button type="button" data-k="2" class="swal-clave-btn">2</button>'
                    + '  <button type="button" data-k="3" class="swal-clave-btn">3</button>'
                    + '  <button type="button" data-k="4" class="swal-clave-btn">4</button>'
                    + '  <button type="button" data-k="5" class="swal-clave-btn">5</button>'
                    + '  <button type="button" data-k="6" class="swal-clave-btn">6</button>'
                    + '  <button type="button" data-k="7" class="swal-clave-btn">7</button>'
                    + '  <button type="button" data-k="8" class="swal-clave-btn">8</button>'
                    + '  <button type="button" data-k="9" class="swal-clave-btn">9</button>'
                    + '  <button type="button" data-k="back" class="swal-clave-btn">⌫</button>'
                    + '  <button type="button" data-k="0" class="swal-clave-btn">0</button>'
                    + '  <button type="button" data-k="clear" class="swal-clave-btn">C</button>'
                    + '</div>',
                showCancelButton: true,
                confirmButtonText: 'Validar',
                cancelButtonText: 'Cancelar',
                background: '#121212',
                color: '#f0f0f0',
                allowEnterKey: true,
                focusConfirm: false,
                didOpen: () => {
                    const input = document.getElementById('swalClavePesoManual');
                    if (input) {
                        input.removeAttribute('readonly');
                        input.focus();
                        input.addEventListener('keydown', (ev) => {
                            if (ev.key === 'Enter') {
                                ev.preventDefault();
                                Swal.clickConfirm();
                            }
                        });
                    }
                    const buttons = document.querySelectorAll('#swalClavePesoPad .swal-clave-btn');
                    buttons.forEach((btn) => {
                        btn.style.border = '1px solid rgba(201,162,39,.35)';
                        btn.style.background = 'linear-gradient(180deg,#2a2a2a 0%,#191919 100%)';
                        btn.style.color = '#f6edd1';
                        btn.style.borderRadius = '8px';
                        btn.style.minHeight = '40px';
                        btn.style.fontWeight = '800';
                        btn.addEventListener('click', () => {
                            if (!input) return;
                            const key = String(btn.getAttribute('data-k') || '');
                            if (key === 'back') {
                                input.value = String(input.value || '').slice(0, -1);
                                input.focus();
                                return;
                            }
                            if (key === 'clear') {
                                input.value = '';
                                input.focus();
                                return;
                            }
                            if (/^\d$/.test(key)) {
                                input.value = String(input.value || '') + key;
                                input.focus();
                            }
                        });
                    });
                },
                preConfirm: () => {
                    const input = document.getElementById('swalClavePesoManual');
                    const value = input ? String(input.value || '').trim() : '';
                    if (!value) {
                        Swal.showValidationMessage('Ingresá la clave');
                        return false;
                    }
                    return value;
                }
            });

            if (!resultado.isConfirmed) return false;
            if (String(resultado.value || '') !== claveEsperada) {
                swalError('Clave incorrecta');
                return false;
            }
        }

        supervisorUnlockUntil = Date.now() + supervisorUnlockDurationMs;
        permitePesoManualTemporal = true;
        if (manualAuth) {
            manualAuth.grant({ uses: 1 });
        }

        if (inModoConfirmacion && articuloEnConfirmacion && !esProductoUnidad(articuloEnConfirmacion)) {
            modoIngresoPesoManual = true;
            modoIngresoGarron = false;
            pesoManualPendienteKg = null;
            inModoConfirmacion = false;
            const inputCodigo = document.getElementById('codigoInput');
            if (inputCodigo) {
                inputCodigo.value = '';
                inputCodigo.style.borderColor = '#f59e0b';
                inputCodigo.focus();
            }
            const infoDiv = document.getElementById('articuloInfo');
            if (infoDiv) {
                infoDiv.innerHTML += '<div style="margin-top:8px;font-size:12px;color:#16a34a;font-weight:800;">Peso manual habilitado para 1 carga: ingresá peso (kg) y ENTER.</div>';
            }
            renderBotonConfirmarPesoTouch();
            actualizarModoEntrada();
        }

        swalSuccess('Peso manual habilitado (1 carga)');
        return true;
    }

    async function activarPesoManualDesdeUI() {
        if (!pesoManualDisponible()) {
            await swalError('Peso manual deshabilitado en Config Balmanz');
            return false;
        }
        if (!vendedorActivo) {
            await swalError('Primero abrí vendedor');
            return false;
        }
        if (!articuloPesoEnConfirmacion()) {
            await swalError('Primero buscá un artículo por KG y dejalo en confirmación');
            return false;
        }
        if (pesoManualHabilitado()) {
            await swalSuccess('Peso manual ya está habilitado');
            return true;
        }
        return solicitarClaveSupervisorParaPesoManual();
    }

    function swalError(mensaje) {
        return swalNotify('error', 'Atención', mensaje);
    }

    function swalSuccess(mensaje) {
        return swalNotify('success', mensaje);
    }

    function escapeHtml(texto) {
        return String(texto || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function normalizarModoVenta(modo) {
        return String(modo || '').toLowerCase() === 'mayorista' ? 'mayorista' : 'minorista';
    }

    function normalizarModoInterfaz(modo) {
        const valor = String(modo || '').toLowerCase();
        if (valor === 'touch') {
            return 'neo';
        }
        return valor === 'neo' ? 'neo' : 'teclado';
    }

    function esModoTouch() {
        return modoInterfaz === 'neo';
    }

    function textoModoVenta(modo = modoVenta) {
        return normalizarModoVenta(modo) === 'mayorista' ? 'MAYORISTA' : 'MINORISTA';
    }

    function renderModoVentaBadge() {
        const badge = document.getElementById('modoVentaBadge');
        if (!badge) return;
        const esMayorista = modoVenta === 'mayorista';
        badge.textContent = `${esMayorista ? '🔓' : '🔒'} Modo: ${textoModoVenta()}`;
        badge.title = 'Cambiar modo de venta (requiere clave admin)';
        badge.setAttribute('aria-label', badge.title);
        badge.classList.toggle('modo-venta-mayorista', modoVenta === 'mayorista');
        badge.classList.toggle('modo-venta-minorista', modoVenta !== 'mayorista');
        badge.style.background = esMayorista
            ? 'rgba(16, 185, 129, 0.25)'
            : 'rgba(15, 23, 42, 0.25)';

        const app = document.querySelector('.app');
        if (app) {
            app.classList.toggle('modo-mayorista', modoVenta === 'mayorista');
            app.classList.toggle('modo-minorista', modoVenta !== 'mayorista');
        }

        try {
            localStorage.setItem('balmanz_modo_venta', modoVenta);
        } catch (e) {
            // noop
        }
    }

    async function reimprimirUltimoTicketCobro() {
        const ultimo = cargarUltimoTicketCobro();
        if (!ultimo || !ultimo.ticket_codigo) {
            await swalError('No hay ticket previo para reimprimir');
            return;
        }
        imprimirTicketCobroCliente(ultimo);
        await swalNotify('info', 'Ticket', 'Reimprimiendo último ticket');
    }

    function renderClienteVentaBadge() {
        const badge = document.getElementById('clienteVentaBadge');
        if (!badge) return;

        badge.textContent = 'Cliente: mostrador';
        badge.title = badge.textContent;
        badge.style.display = 'inline-flex';
    }

    function renderContextoCarritoNeo() {
        const elVendedor = document.getElementById('neoCtxVendedor');
        const elCliente = document.getElementById('neoCtxCliente');
        if (!elVendedor || !elCliente) return;

        if (vendedorActivo) {
            const codigo = vendedorCodigoActivo ? ` (#${vendedorCodigoActivo})` : '';
            elVendedor.textContent = `${vendedorActivo}${codigo}`;
        } else {
            elVendedor.textContent = 'Sin vendedor';
        }

        elCliente.textContent = 'Mostrador';
    }

    function requiereClienteMayorista() {
        return false;
    }

    async function guiarSeleccionClienteMayorista(mensaje = 'Seleccioná cliente antes de cargar productos en mayorista.') {
        await swalNotify('info', 'Cliente', 'La selección de cliente se realiza en frigo5demayo/cajero.');
    }

    function renderBotonVolverVendedor() {
        const boton = document.getElementById('btnVolverVendedor');
        if (!boton) return;
        boton.style.display = vendedorActivo ? 'inline-flex' : 'none';
    }

    function renderBotonBuscarCliente() {
        const botones = [
            document.getElementById('btnBuscarClienteTouch'),
            document.getElementById('btnBuscarClienteTouchLeft'),
            document.getElementById('btnBuscarClienteTouchRight'),
        ];
        botones.forEach((boton) => {
            if (!boton) return;
            boton.style.display = 'none';
        });
    }

    function actualizarTituloCarrito() {
        const carritoHeader = document.getElementById('carritoHeaderTitulo');
        if (!carritoHeader) return;

        if (!vendedorActivo) {
            carritoHeader.textContent = 'Vendedores disponibles';
            carritoHeader.title = 'Vendedores disponibles';
            return;
        }

        let clienteTexto = 'Cliente: mostrador';

        const titulo = `Vendedor: ${vendedorActivo} · ${clienteTexto}`;
        carritoHeader.textContent = titulo;
        carritoHeader.title = titulo;
    }

    function renderResumenCompactoCarrito(items, cantidadKg, cantidadUnidades, totalPrecio) {
        const elItems = document.getElementById('miniCantArticulos');
        const elKg = document.getElementById('miniCantKg');
        const elUnidades = document.getElementById('miniCantUnidades');
        const elTotal = document.getElementById('miniTotalPrecio');
        if (!elItems || !elKg || !elUnidades || !elTotal) return;

        elItems.textContent = formatearEntero((items || []).length);
        elKg.textContent = formatearPeso(cantidadKg || 0);
        elUnidades.textContent = formatearEntero(cantidadUnidades || 0);
        elTotal.textContent = formatearMoneda(totalPrecio || 0);
    }

    function renderBotonVerCarritoModal() {
        const boton = document.getElementById('btnVerCarritoModal');
        const botonReimprimir = document.getElementById('btnReimprimirTicketTop');
        const visible = esModoTouch() && !!vendedorActivo;
        if (boton) {
            boton.style.display = visible ? 'inline-flex' : 'none';
        }
        if (botonReimprimir) {
            botonReimprimir.style.display = visible ? 'inline-flex' : 'none';
        }
    }

    function abrirModalCarrito() {
        if (!esModoTouch() || !vendedorActivo) {
            return;
        }
        abrirNeoModal('carrito');
        renderCarritoNeoModal(carrito || []);
    }

    function renderCarritoNeoModal(items = []) {
        const vacio = document.getElementById('neoModalCarritoVacio');
        const lista = document.getElementById('neoModalCarritoList');
        const resumen = document.getElementById('neoModalCarritoResumen');
        const elItems = document.getElementById('neoModalCarritoCantArticulos');
        const elKg = document.getElementById('neoModalCarritoCantKg');
        const elUnidades = document.getElementById('neoModalCarritoCantUnidades');
        const elTotal = document.getElementById('neoModalCarritoTotal');
        if (!vacio || !lista || !resumen || !elItems || !elKg || !elUnidades || !elTotal) return;

        const listaItems = Array.isArray(items) ? items : [];
        if (!listaItems.length) {
            vacio.style.display = 'flex';
            lista.style.display = 'none';
            resumen.style.display = 'none';
            lista.innerHTML = '';
            elItems.textContent = '0';
            elKg.textContent = '0,000';
            elUnidades.textContent = '0';
            elTotal.textContent = '0,00';
            return;
        }

        vacio.style.display = 'none';
        lista.style.display = 'grid';
        resumen.style.display = 'grid';

        let cantidadTotalKg = 0;
        let cantidadTotalUnidades = 0;
        let totalPrecio = 0;

        lista.innerHTML = listaItems.map((item, idx) => {
            const unidad = String(item.unidad || 'KG').toUpperCase();
            const esUnidad = unidad === 'UN' || unidad === 'U' || unidad === 'UND' || unidad === 'UNIDAD';
            const cantidad = numeroSeguro(item.cantidad);
            const subtotal = numeroSeguro(item.subtotal);
            const cantidadTexto = esUnidad ? `${formatearEntero(cantidad)} ${unidad}` : `${formatearPeso(cantidad)} ${unidad}`;
            if (esUnidad) {
                cantidadTotalUnidades += Math.round(cantidad);
            } else {
                cantidadTotalKg += cantidad;
            }
            totalPrecio += subtotal;

            return `
                <div class="neo-carrito-modal-item">
                    <div class="neo-carrito-modal-item-main">
                        <div class="neo-carrito-modal-item-nombre">${item.nombre || 'Producto'}</div>
                        <div class="neo-carrito-modal-item-meta">${cantidadTexto} · $${formatearMoneda(subtotal)}</div>
                    </div>
                    <button type="button" class="neo-carrito-modal-item-remove" onclick="removerDelCarrito(${idx}); setTimeout(() => renderCarritoNeoModal(carrito), 120);">×</button>
                </div>
            `;
        }).join('');

        elItems.textContent = formatearEntero(listaItems.length);
        elKg.textContent = formatearPeso(cantidadTotalKg);
        elUnidades.textContent = formatearEntero(cantidadTotalUnidades);
        elTotal.textContent = formatearMoneda(totalPrecio);
    }

    function renderBotonBuscarProducto() {
        const boton = document.getElementById('btnBuscarProductoTouch');
        if (!boton) return;
        boton.style.display = 'none';
    }

    function renderBotonConfirmarPesoTouch() {
        const visible = esModoTouch() && vendedorActivo && inModoConfirmacion && !modoCantidadUnidad;
        const botones = [
            document.getElementById('btnConfirmarPesoTouch'),
            document.getElementById('btnConfirmarPesoTouchRight'),
        ];
        botones.forEach((boton) => {
            if (!boton) return;
            boton.style.display = visible ? 'inline-flex' : 'none';
        });
    }

    function setEstadoBalanza(clase, texto) {
        const estDiv = document.getElementById('estabilidadDisplay');
        if (!estDiv) return;
        estDiv.className = `stability-indicator ${clase}`;
        estDiv.textContent = texto;
    }

    function actualizarEstadoBalanzaSinDatos() {
        const ahora = Date.now();
        if (!primerIntentoPesoTimestamp) {
            primerIntentoPesoTimestamp = ahora;
        }

        const referencia = ultimoPesoTimestamp || primerIntentoPesoTimestamp;
        if ((ahora - referencia) >= BALANZA_ERROR_TIMEOUT_MS) {
            setEstadoBalanza('error', '⚠️ ERROR BALANZA');
            return;
        }

        setEstadoBalanza('leyendo', '⏳ LEYENDO...');
    }

    function actualizarLayoutNeoExpandido() {
        const app = document.querySelector('.app');
        if (!app) return;

        const expandir = esModoTouch() && !vendedorActivo;
        app.classList.toggle('neo-expand-entrada', expandir);
    }

    function renderModoInterfaz() {
        const atajos = document.getElementById('atajosPanel');
        const atajosRight = document.getElementById('atajosPanelRight');
        const acciones = document.getElementById('accionesTouchPanel');
        const accionesRight = document.getElementById('accionesTouchPanelRight');
        const neoAtajosEspera = document.getElementById('neoAtajosEspera');
        const neoAtajosCarrito = document.getElementById('neoAtajosCarrito');
        const app = document.querySelector('.app');

        renderBotonVerCarritoModal();

        if (app) {
            app.classList.toggle('neo-mode', esModoTouch());
            app.classList.remove('carrito-expandido');
            app.classList.remove('carrito-compacto');
        }

        if (atajos) {
            atajos.style.display = esModoTouch() ? 'none' : 'grid';
        }

        if (atajosRight) {
            atajosRight.style.display = esModoTouch() ? 'none' : 'grid';
        }

        if (acciones) {
            acciones.style.display = esModoTouch() && vendedorActivo ? 'grid' : 'none';
        }

        if (accionesRight) {
            accionesRight.style.display = 'none';
        }

        if (neoAtajosEspera && !esModoTouch()) {
            neoAtajosEspera.style.display = 'none';
        }

        if (neoAtajosCarrito && !esModoTouch()) {
            neoAtajosCarrito.style.display = 'none';
        }

        if (!esModoTouch()) {
            productosTouchVisible = false;
            cerrarNeoModal(true);
        }

        actualizarLayoutNeoExpandido();
    }

    function setNeoPanelActivo(panel) {
        neoPanelActivo = 'productos';
        productosTouchVisible = true;
        actualizarModoEntrada();
    }

    function renderTabsNeo() {
        neoPanelActivo = 'productos';
    }

    function renderLayoutNeo() {
        const banner = document.getElementById('bannerEsperando');
        const neoLeft = document.getElementById('neoEsperaVendedoresLeft');
        const neoBrandStage = document.getElementById('neoBrandStage');
        const neoAtajosEspera = document.getElementById('neoAtajosEspera');
        const neoAtajosCarrito = document.getElementById('neoAtajosCarrito');
        const codigoSection = document.querySelector('.codigo-section');
        const selectorProductos = document.getElementById('selectorProductosTouch');
        const esperaVendedores = document.getElementById('esperaVendedores');

        if (!esModoTouch()) {
            return;
        }

        if (!vendedorActivo) {
            if (banner) banner.classList.remove('activo');
            if (neoLeft) neoLeft.style.display = 'flex';
            if (neoBrandStage) neoBrandStage.style.display = 'none';
            if (neoAtajosEspera) neoAtajosEspera.style.display = 'none';
            if (neoAtajosCarrito) neoAtajosCarrito.style.display = 'none';
            // codigoSection y neoNumpad se muestran via CSS en .app.neo-mode.sin-vendedor
            if (codigoSection) codigoSection.style.removeProperty('display');
            if (selectorProductos) selectorProductos.style.display = 'none';
            if (esperaVendedores) esperaVendedores.style.display = 'none';
            renderVendedoresEspera();
            return;
        }

        if (neoLeft) neoLeft.style.display = 'none';
        if (neoBrandStage) neoBrandStage.style.display = 'none';
        if (neoAtajosEspera) neoAtajosEspera.style.display = 'none';
        if (neoAtajosCarrito) neoAtajosCarrito.style.display = 'flex';
        if (codigoSection) codigoSection.style.display = 'block';

        neoPanelActivo = 'productos';
        productosTouchVisible = true;

        renderTabsNeo();
        if (selectorProductos) {
            selectorProductos.style.display = 'flex';
        }
    }

    async function ejecutarAccionTouch(accion) {
        switch (accion) {
            case 'volver_vendedores':
                limpiarVendedorActivo();
                return;
            case 'cambiar_vendedor':
                limpiarVendedorActivo();
                return;
            case 'llamar_cliente':
                await llamarClienteTurnero();
                return;
            case 'repetir_cliente':
                await repetirClienteTurnero();
                return;
            case 'buscar_producto':
                await abrirModalProductos();
                return;
            case 'confirmar_peso':
                await confirmarArticulo();
                return;
            case 'peso_manual':
                await activarPesoManualDesdeUI();
                return;
            case 'anular':
                if (!vendedorActivo) {
                    await swalError('Primero abrí vendedor');
                    return;
                }
                activarModoAnulacion();
                return;
            case 'finalizar':
                await finalizarVenta();
                return;
            case 'reimprimir':
                await reimprimirUltimoTicketCobro();
                return;
            default:
                return;
        }
    }

    let turneroLlamando = false;
    let turneroUltimoLocal = null;

    function actualizarUltimoTurneroUI(numero) {
        turneroUltimoLocal = (numero === null || numero === undefined || numero === '')
            ? null
            : Number(numero);
        const texto = turneroUltimoLocal != null && !Number.isNaN(turneroUltimoLocal)
            ? ('Último: ' + turneroUltimoLocal)
            : 'Último: —';
        const ids = [
            'btnLlamarClienteUltimo',
            'btnLlamarClienteUltimoNeo',
            'btnLlamarClienteUltimoClassic',
        ];
        ids.forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.textContent = texto;
        });
        const headerBtn = document.getElementById('btnLlamarClienteHeader');
        if (headerBtn) {
            headerBtn.title = turneroUltimoLocal != null
                ? ('Último llamado en esta balanza: ' + turneroUltimoLocal)
                : 'Llama el próximo número del rollo en esta balanza';
        }
    }

    function extraerTurnoDeEstaBalanza(data) {
        const balanza = Number(balanzaNumero) > 0 ? Number(balanzaNumero) : 1;
        if (!data) return null;
        if (data.numero_llamado != null && Number(data.ventanilla_llamada || balanza) === balanza) {
            return Number(data.numero_llamado);
        }
        const ventanillas = Array.isArray(data.ventanillas) ? data.ventanillas : [];
        const mia = ventanillas.find((v) => Number(v.ventanilla) === balanza);
        if (mia && mia.turno_actual != null) return Number(mia.turno_actual);
        return null;
    }

    async function refrescarUltimoTurnero() {
        try {
            const data = await fetchJsonConTimeout('api_caja.php?action=turnero_estado', {}, 4500);
            if (!data || !data.success || !data.data) return;
            const num = extraerTurnoDeEstaBalanza(data.data);
            actualizarUltimoTurneroUI(num);
        } catch (e) {
            // silencioso
        }
    }

    async function llamarClienteTurnero() {
        if (turneroLlamando) return;
        turneroLlamando = true;
        const btns = [
            document.getElementById('btnLlamarClienteHeader'),
            document.getElementById('btnLlamarClienteNeo'),
            document.getElementById('btnLlamarCliente'),
        ];
        btns.forEach((b) => { if (b) b.disabled = true; });
        const balanza = Number(balanzaNumero) > 0 ? Number(balanzaNumero) : 1;
        try {
            const data = await fetchJsonConTimeout('api_caja.php?action=turnero_siguiente', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ balanza: balanza, balanza_numero: balanza }),
            }, 5000);

            if (!data || !data.success) {
                throw new Error((data && data.error) ? data.error : 'No se pudo llamar al cliente');
            }

            const numero = data.data && data.data.numero_llamado != null
                ? data.data.numero_llamado
                : extraerTurnoDeEstaBalanza(data.data);
            actualizarUltimoTurneroUI(numero);

            const msg = numero != null
                ? `Turno ${numero} → Balanza ${balanza}`
                : `Cliente llamado en Balanza ${balanza}`;

            mostrarNotificacion(msg);
            reproducirSonido();

            if (window.Swal) {
                Swal.fire({
                    icon: 'success',
                    title: 'Llamando cliente',
                    html: `<div style="font-size:3rem;font-weight:900;color:#0f766e;">${numero != null ? numero : '—'}</div>
                           <div style="margin-top:.4rem;font-weight:700;">Balanza ${balanza}</div>`,
                    timer: 1800,
                    showConfirmButton: false,
                });
            }
        } catch (e) {
            swalError(e.message || 'Error al llamar cliente');
        } finally {
            turneroLlamando = false;
            btns.forEach((b) => { if (b) b.disabled = false; });
        }
    }

    async function repetirClienteTurnero() {
        if (turneroLlamando) return;
        turneroLlamando = true;
        const balanza = Number(balanzaNumero) > 0 ? Number(balanzaNumero) : 1;
        try {
            const data = await fetchJsonConTimeout('api_caja.php?action=turnero_repetir', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ balanza: balanza, balanza_numero: balanza }),
            }, 5000);

            if (!data || !data.success) {
                throw new Error((data && data.error) ? data.error : 'No hay turno para repetir');
            }

            const numero = data.data && data.data.numero_llamado != null
                ? data.data.numero_llamado
                : extraerTurnoDeEstaBalanza(data.data);
            actualizarUltimoTurneroUI(numero);
            mostrarNotificacion(numero != null ? `Repitiendo turno ${numero}` : 'Llamado repetido');
            reproducirSonido();
        } catch (e) {
            swalError(e.message || 'Error al repetir llamado');
        } finally {
            turneroLlamando = false;
        }
    }

    window.llamarClienteTurnero = llamarClienteTurnero;
    window.repetirClienteTurnero = repetirClienteTurnero;
    window.refrescarUltimoTurnero = refrescarUltimoTurnero;

    // Cargar y mantener sincronizado el último llamado de ESTA balanza
    actualizarUltimoTurneroUI(null);
    refrescarUltimoTurnero();
    setInterval(() => {
        if (document.visibilityState === 'visible') refrescarUltimoTurnero();
    }, 8000);

    function hayPanelAbierto() {
        const overlay = document.getElementById('neoModalOverlay');
        if (overlay && overlay.style.display !== 'none' && overlay.style.display !== '') return true;
        const selProd = document.getElementById('selectorProductosTouch');
        if (selProd && selProd.style.display !== 'none' && selProd.style.display !== '') return true;
        return false;
    }

    function cerrarPanelAbierto() {
        const overlay = document.getElementById('neoModalOverlay');
        if (overlay && overlay.style.display !== 'none' && overlay.style.display !== '') {
            cerrarNeoModal();
            return;
        }
        cerrarBuscadorProductoTouch();
        actualizarModoEntrada();
    }

    function actualizarBotonesNumpad() {
        const btn = document.getElementById('neoNumpadPuntoCerrar');
        if (!btn) return;
        if (hayPanelAbierto()) {
            btn.textContent = '✕ Cerrar';
            btn.classList.add('cerrar-panel');
            btn.onclick = () => presionarTeclaNeo('esc');
        } else {
            btn.textContent = '·';
            btn.classList.remove('cerrar-panel');
            btn.onclick = () => presionarTeclaNeo('.');
        }
    }

    function presionarTeclaNeo(tecla) {
        const input = document.getElementById('codigoInput');
        if (!input) return;

        // Navegación en modales con 2/4/6/8
        if (neoModalTipo === 'productos' && (tecla === '8' || tecla === '2' || tecla === '4' || tecla === '6')) {
            if (tecla === '2') { moverCursorProductosModal(1); return; }
            if (tecla === '8') { moverCursorProductosModal(-1); return; }
            if (tecla === '6') { moverCursorProductosModal(4); return; }
            if (tecla === '4') { moverCursorProductosModal(-4); return; }
        }
        if (tecla === 'esc') {
            cerrarPanelAbierto();
            actualizarBotonesNumpad();
            return;
        }

        if (tecla === 'enter') {
            manejarEnterPrincipal();
            return;
        }

        if (tecla === 'backspace') {
            input.value = input.value.slice(0, -1);
            input.focus();
            return;
        }

        if (tecla === 'clear') {
            input.value = '';
            input.focus();
            return;
        }

        const permitidoDecimal = tecla === '.' && !input.value.includes('.');
        const esDigito = /^\d+$/.test(tecla);
        if (!esDigito && !permitidoDecimal) return;

        if (modoCantidadUnidad && esDigito && reemplazarCantidadEnProximoNumero) {
            input.value = tecla;
            reemplazarCantidadEnProximoNumero = false;
            input.focus();
            return;
        }

        if (input.maxLength > 0 && (input.value.length + tecla.length) > input.maxLength) {
            input.value = (input.value + tecla).slice(0, input.maxLength);
        } else {
            input.value += tecla;
        }
        input.focus();
    }

    function mostrarCuerpoNeoModal(tipo) {
        const productos = document.getElementById('neoModalProductosBody');
        const carritoBody = document.getElementById('neoModalCarritoBody');
        const configAtajos = document.getElementById('neoModalAtajosConfigBody');
        const titulo = document.getElementById('neoModalTitle');
        if (!productos || !carritoBody || !configAtajos || !titulo) return;

        productos.classList.remove('visible');
        carritoBody.classList.remove('visible');
        configAtajos.classList.remove('visible');

        if (tipo === 'productos') {
            productos.classList.add('visible');
            titulo.textContent = 'Seleccionar producto';
        } else if (tipo === 'carrito') {
            carritoBody.classList.add('visible');
            titulo.textContent = 'Carrito actual';
        } else if (tipo === 'config_atajos') {
            configAtajos.classList.add('visible');
            titulo.textContent = 'Configurar atajos';
        } else {
            productos.classList.add('visible');
            titulo.textContent = 'Seleccionar producto';
        }
    }

    async function abrirPanelProductosNeo() {
        if (!esModoTouch()) return;
        if (requiereClienteMayorista()) {
            await guiarSeleccionClienteMayorista('Modo mayorista: primero seleccioná cliente y luego buscá productos.');
            return;
        }

        neoPanelActivo = 'productos';
        productosTouchVisible = true;
        renderLayoutNeo();
        await cargarProductosAccesoDirecto();
        actualizarPanelProductosTouch();
        const input = document.getElementById('productoTouchInput');
        if (input) {
            input.focus();
            input.select();
            await cargarProductosTouch(input.value || '');
        } else {
            await cargarProductosTouch(productoTouchUltimoQuery || '');
        }
    }

    function abrirNeoModal(tipo) {
        if (!esModoTouch()) return;
        const overlay = document.getElementById('neoModalOverlay');
        if (!overlay) return;

        neoModalTipo = tipo;
        productoModalCursor = -1;
        mostrarCuerpoNeoModal(tipo);
        overlay.style.display = 'flex';
        actualizarBotonesNumpad();
        // Mantener foco en el input principal para capturar teclas de navegación
        const codigoInput = document.getElementById('codigoInput');
        if (codigoInput) setTimeout(() => codigoInput.focus(), 50);
    }

    function cerrarNeoModal(silencioso = false) {
        const overlay = document.getElementById('neoModalOverlay');
        if (!overlay) return;

        overlay.style.display = 'none';
        neoModalTipo = '';
        productoModalCursor = -1;
        actualizarBotonesNumpad();
        if (!silencioso) {
            actualizarModoEntrada();
        }
    }

    function renderAtajosNeoModal() {
        const contenedor = document.getElementById('neoModalAtajosGrid');
        if (!contenedor) return;

        if (!Array.isArray(productosAccesoDirecto) || productosAccesoDirecto.length === 0) {
            contenedor.innerHTML = '<div class="neo-modal-empty">Sin accesos directos configurados en Config Balmanz.</div>';
            return;
        }

        contenedor.innerHTML = productosAccesoDirecto.map((producto) => {
            const codigo = String(producto.codigo || '').replace(/'/g, "\\'");
            return `
                <button type="button" class="producto-atajo-card" onclick="seleccionarProductoDesdeModal('${codigo}')">
                    <div class="producto-atajo-codigo">${producto.codigo || ''}</div>
                    <div class="producto-atajo-nombre">${producto.nombre || 'Producto'}</div>
                </button>
            `;
        }).join('');
    }

    function renderProductosNeoModal(lista = [], mensaje = '') {
        const contenedor = document.getElementById('neoModalProductosGrid');
        if (!contenedor) return;

        if (!Array.isArray(lista) || lista.length === 0) {
            contenedor.innerHTML = `<div class="neo-modal-empty">${mensaje || 'Sin productos para mostrar.'}</div>`;
            return;
        }

        contenedor.innerHTML = lista.map((producto, i) => {
            const esCursor = (i === productoModalCursor);
            const unidad = String(producto.unidad || 'KG').toUpperCase();
            const stockTexto = unidad === 'UN' ? formatearEntero(producto.stock || 0) : formatearPeso(producto.stock || 0);
            return `
                <button type="button" class="producto-touch-card ${esCursor ? 'cursor-nav' : ''}" id="productoModalCard_${i}" onclick="seleccionarProductoDesdeModal('${String(producto.codigo || '').replace(/'/g, "\\'")}')">
                    <div class="producto-touch-nombre"><span style="color:#facc15;font-weight:700;margin-right:6px;">${i + 1}</span>${producto.nombre}</div>
                    <div class="producto-touch-meta">Código: ${producto.codigo}</div>
                    <div class="producto-touch-meta">Precio: $${formatearMoneda(producto.precio || 0)} / ${unidad}</div>
                    <div class="producto-touch-meta">Stock: ${stockTexto} ${unidad}</div>
                </button>
            `;
        }).join('');

        if (productoModalCursor >= 0) {
            setTimeout(() => {
                const el = document.getElementById('productoModalCard_' + productoModalCursor);
                if (el) el.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            }, 0);
        }
    }

    function moverCursorProductosModal(delta) {
        const total = Array.isArray(productosTouch) ? productosTouch.length : 0;
        if (!total) return;
        if (productoModalCursor < 0) {
            productoModalCursor = delta > 0 ? 0 : total - 1;
        } else {
            productoModalCursor = (productoModalCursor + delta + total) % total;
        }
        renderProductosNeoModal(productosTouch);
    }

    async function abrirModalProductos() {
        abrirNeoModal('productos');
        await cargarProductosTouch(productoTouchUltimoQuery || '');
        renderProductosNeoModal(productosTouch, 'No hay productos activos.');
    }

    function normalizarCodigoAtajo(codigo = '') {
        const limpio = String(codigo || '').trim();
        if (limpio === '') return '';
        if (/^\d+$/.test(limpio)) {
            return String(parseInt(limpio, 10)).padStart(3, '0');
        }
        return limpio.toUpperCase();
    }

    function normalizarCodigosAtajosDesdeTexto(texto = '') {
        return String(texto || '')
            .split(/[\s,;]+/)
            .map((item) => item.trim())
            .filter((item) => item !== '')
            .map((item) => normalizarCodigoAtajo(item))
            .slice(0, 60);
    }

    // ── NEO INLINE ATAJOS ────────────────────────────────────────
    function renderNeoInlineAtajos() {
        const contenedor = document.getElementById('neoInlineAtajos');
        const grid = document.getElementById('neoInlineAtajosGrid');
        const titulo = document.getElementById('neoInlineAtatosTitulo');
        const configBtn = document.getElementById('neoInlineConfigBtn');
        if (!contenedor || !grid) return;

        if (!esModoTouch() || !vendedorActivo) {
            contenedor.style.display = 'none';
            return;
        }

        contenedor.style.display = 'flex';

        if (titulo) titulo.textContent = 'Accesos directos de producto';
        if (configBtn) configBtn.style.display = 'block';

        if (!productosAccesoDirecto.length) {
            grid.innerHTML = '<div class="neo-inline-empty">Sin accesos directos configurados. Tocá ⚙ Configurar para agregar.</div>';
            return;
        }

        renderNeoInlineAtajosProductos();
    }

    function renderNeoInlineAtajosProductos() {
        const grid = document.getElementById('neoInlineAtajosGrid');
        if (!grid) return;
        if (!productosAccesoDirecto.length) {
            grid.innerHTML = '<div class="neo-inline-empty">Sin accesos directos configurados.</div>';
            return;
        }
        grid.innerHTML = productosAccesoDirecto.map((p) => {
            const codigo = String(p.codigo || '').replace(/'/g, "\\'");
            return `
                <button type="button" class="neo-inline-prod-btn" onclick="seleccionarProductoDesdeModal('${codigo}')">
                    <span class="neo-inline-prod-nombre">${p.nombre || p.codigo}</span>
                    <span class="neo-inline-prod-codigo">Art. ${p.codigo || '-'}</span>
                    <span class="neo-inline-prod-precio">$${formatearMoneda(p.precio || 0)}</span>
                </button>`;
        }).join('');
    }

    function aplicarProductosAccesoDirectoLocales(codigos = [], modo = modoVenta) {
        const codigosNormalizados = Array.isArray(codigos)
            ? codigos.map((codigo) => normalizarCodigoAtajo(codigo)).filter((codigo) => codigo !== '')
            : [];
        const mapa = new Map((Array.isArray(configAtajosTodosProductos) ? configAtajosTodosProductos : []).map((producto) => {
            const codigo = normalizarCodigoAtajo(producto && producto.codigo ? producto.codigo : '');
            return [codigo, producto];
        }));

        if (normalizarModoVenta(modo) !== normalizarModoVenta(modoVenta)) {
            return;
        }

        productosAccesoDirecto = codigosNormalizados
            .map((codigo) => mapa.get(codigo))
            .filter((producto) => !!producto);

        renderProductosAccesoDirecto();
        renderNeoInlineAtajos();
    }

    function obtenerCodigosConfigAtajosSeleccionados() {
        return Array.from(configAtajosSeleccionados)
            .map((codigo) => normalizarCodigoAtajo(codigo))
            .filter((codigo) => codigo !== '');
    }

    function obtenerProductoConfigAtajo(codigo) {
        const codigoNormalizado = normalizarCodigoAtajo(codigo);
        return (Array.isArray(configAtajosTodosProductos) ? configAtajosTodosProductos : []).find((producto) => {
            return normalizarCodigoAtajo(producto && producto.codigo ? producto.codigo : '') === codigoNormalizado;
        }) || null;
    }

    function actualizarSetConfigAtajosDesdeLista(codigos = []) {
        configAtajosSeleccionados = new Set(codigos);
    }

    function actualizarResumenConfigAtajos() {
        const contador = document.getElementById('neoConfigAtajosContador');
        if (contador) {
            contador.textContent = `${configAtajosSeleccionados.size}/${MAX_CONFIG_ATAJOS} seleccionados`;
        }
    }

    function limpiarEstadoDragConfigAtajos() {
        configAtajoDragCodigo = '';
        configAtajoDropCodigo = '';
    }

    function actualizarVisualDragConfigAtajos() {
        const cards = document.querySelectorAll('.neo-config-seleccionado-card');
        cards.forEach((card) => {
            const codigo = normalizarCodigoAtajo(card.getAttribute('data-codigo') || '');
            card.classList.toggle('arrastrando', !!configAtajoDragCodigo && codigo === configAtajoDragCodigo);
            card.classList.toggle('drop-target', !!configAtajoDropCodigo && codigo === configAtajoDropCodigo);
        });
    }

    function reordenarConfigAtajo(codigoOrigen, codigoDestino) {
        const origen = normalizarCodigoAtajo(codigoOrigen);
        const destino = normalizarCodigoAtajo(codigoDestino);
        const lista = obtenerCodigosConfigAtajosSeleccionados();
        const indexOrigen = lista.indexOf(origen);
        const indexDestino = lista.indexOf(destino);
        if (indexOrigen < 0 || indexDestino < 0 || indexOrigen === indexDestino) {
            limpiarEstadoDragConfigAtajos();
            renderConfigAtajosPicker();
            return;
        }

        const [movido] = lista.splice(indexOrigen, 1);
        const destinoAjustado = indexOrigen < indexDestino ? (indexDestino - 1) : indexDestino;
        lista.splice(destinoAjustado, 0, movido);
        actualizarSetConfigAtajosDesdeLista(lista);
        limpiarEstadoDragConfigAtajos();
        renderConfigAtajosPicker();
    }

    function quitarConfigAtajoSeleccionado(codigo) {
        const codigoNormalizado = normalizarCodigoAtajo(codigo);
        if (!codigoNormalizado || !configAtajosSeleccionados.has(codigoNormalizado)) {
            return;
        }
        configAtajosSeleccionados.delete(codigoNormalizado);
        renderConfigAtajosPicker();
    }

    function iniciarDragConfigAtajo(event, codigo) {
        const codigoNormalizado = normalizarCodigoAtajo(codigo);
        configAtajoDragCodigo = codigoNormalizado;
        configAtajoDropCodigo = '';
        if (event && event.dataTransfer) {
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', codigoNormalizado);
        }
        actualizarVisualDragConfigAtajos();
    }

    function sobreDragConfigAtajo(event, codigo) {
        if (event) {
            event.preventDefault();
        }
        const codigoNormalizado = normalizarCodigoAtajo(codigo);
        if (!configAtajoDragCodigo || codigoNormalizado === configAtajoDragCodigo) {
            return;
        }
        configAtajoDropCodigo = codigoNormalizado;
        actualizarVisualDragConfigAtajos();
    }

    function soltarConfigAtajo(event, codigo) {
        if (event) {
            event.preventDefault();
        }
        reordenarConfigAtajo(configAtajoDragCodigo, codigo);
    }

    function finalizarDragConfigAtajo() {
        limpiarEstadoDragConfigAtajos();
        actualizarVisualDragConfigAtajos();
    }

    function iniciarTouchConfigAtajo(event, codigo) {
        configAtajoDragCodigo = normalizarCodigoAtajo(codigo);
        configAtajoDropCodigo = '';
        actualizarVisualDragConfigAtajos();
    }

    function moverTouchConfigAtajo(event) {
        if (!configAtajoDragCodigo || !event || !event.touches || !event.touches[0]) {
            return;
        }
        const touch = event.touches[0];
        const target = document.elementFromPoint(touch.clientX, touch.clientY);
        const card = target ? target.closest('.neo-config-seleccionado-card') : null;
        const codigo = card ? normalizarCodigoAtajo(card.getAttribute('data-codigo') || '') : '';
        if (codigo && codigo !== configAtajoDragCodigo) {
            configAtajoDropCodigo = codigo;
        } else {
            configAtajoDropCodigo = '';
        }
        actualizarVisualDragConfigAtajos();
        event.preventDefault();
    }

    function finalizarTouchConfigAtajo(event) {
        if (!configAtajoDragCodigo) {
            return;
        }
        if (configAtajoDropCodigo) {
            reordenarConfigAtajo(configAtajoDragCodigo, configAtajoDropCodigo);
            return;
        }
        limpiarEstadoDragConfigAtajos();
        actualizarVisualDragConfigAtajos();
    }

    function renderConfigAtajosSeleccionados() {
        const contenedor = document.getElementById('neoConfigSeleccionadosList');
        if (!contenedor) return;

        const codigos = obtenerCodigosConfigAtajosSeleccionados();
        if (!codigos.length) {
            contenedor.innerHTML = '<div class="neo-config-seleccionados-empty">Todavía no hay productos seleccionados.</div>';
            return;
        }

        contenedor.innerHTML = codigos.map((codigo, index) => {
            const producto = obtenerProductoConfigAtajo(codigo);
            const nombre = producto && producto.nombre ? producto.nombre : `Producto ${codigo}`;
            const codigoAttr = String(codigo).replace(/"/g, '&quot;');
            const arrastrando = codigo === configAtajoDragCodigo ? ' arrastrando' : '';
            const dropTarget = codigo === configAtajoDropCodigo ? ' drop-target' : '';
            return `
                <div class="neo-config-seleccionado-card${arrastrando}${dropTarget}" data-codigo="${codigoAttr}" draggable="true"
                    ondragstart="iniciarDragConfigAtajo(event, '${codigo}')"
                    ondragover="sobreDragConfigAtajo(event, '${codigo}')"
                    ondrop="soltarConfigAtajo(event, '${codigo}')"
                    ondragend="finalizarDragConfigAtajo()"
                    ontouchstart="iniciarTouchConfigAtajo(event, '${codigo}')"
                    ontouchmove="moverTouchConfigAtajo(event)"
                    ontouchend="finalizarTouchConfigAtajo(event)">
                    <button type="button" class="neo-config-seleccionado-remove" onclick="event.stopPropagation(); quitarConfigAtajoSeleccionado('${codigo}')">×</button>
                    <div class="neo-config-seleccionado-orden">Posición ${index + 1}</div>
                    <div class="neo-config-seleccionado-nombre">${nombre}</div>
                    <div class="neo-config-seleccionado-codigo">Código: ${codigo}</div>
                </div>`;
        }).join('');
    }

    // ── CONFIG ATAJOS PICKER ─────────────────────────────────────
    async function abrirModalConfigAtajos() {
        abrirNeoModal('config_atajos');
        const grid = document.getElementById('neoConfigAtajosGrid');
        if (grid) grid.innerHTML = '<div class="neo-modal-empty">Cargando productos...</div>';

        configAtajosModo = normalizarModoVenta(modoVenta);

        try {
            const [resProductos, resConfig] = await Promise.all([
                fetch('api_caja.php?action=buscar_productos_config_atajos&query=&limit=2000&modo=' + encodeURIComponent(configAtajosModo), { cache: 'no-store' }),
                fetch('api_caja.php?action=obtener_productos_acceso_directo_config', { cache: 'no-store' })
            ]);
            const [dataProductos, dataConfig] = await Promise.all([resProductos.json(), resConfig.json()]);

            configAtajosTodosProductos = (dataProductos.success && Array.isArray(dataProductos.data))
                ? dataProductos.data
                : [];

            const codigosGuardados = obtenerCodigosConfigAtajosPorModo(dataConfig.data, configAtajosModo);
            configAtajosSeleccionados = new Set(codigosGuardados);
        } catch (e) {
            configAtajosTodosProductos = [];
            configAtajosSeleccionados = new Set();
        }

        actualizarUiModoConfigAtajos();
        renderConfigAtajosPicker();
    }

    function obtenerCodigosConfigAtajosPorModo(data, modo) {
        if (Array.isArray(data)) {
            return data.map((item) => normalizarCodigoAtajo(item)).filter((item) => item !== '');
        }
        if (!data || typeof data !== 'object') {
            return [];
        }

        const modoNormalizado = normalizarModoVenta(modo);
        const lista = modoNormalizado === 'mayorista' ? data.mayorista : data.minorista;
        return Array.isArray(lista)
            ? lista.map((item) => normalizarCodigoAtajo(item)).filter((item) => item !== '')
            : [];
    }

    function actualizarUiModoConfigAtajos() {
        const btnMinorista = document.getElementById('neoConfigModoMinorista');
        const btnMayorista = document.getElementById('neoConfigModoMayorista');
        if (btnMinorista) btnMinorista.classList.toggle('activo', configAtajosModo !== 'mayorista');
        if (btnMayorista) btnMayorista.classList.toggle('activo', configAtajosModo === 'mayorista');
    }

    async function setConfigAtajosModo(modo) {
        const nuevoModo = normalizarModoVenta(modo);
        if (configAtajosModo === nuevoModo) {
            actualizarUiModoConfigAtajos();
            return;
        }

        configAtajosModo = nuevoModo;
        actualizarUiModoConfigAtajos();

        try {
            const response = await fetch('api_caja.php?action=obtener_productos_acceso_directo_config', { cache: 'no-store' });
            const data = await response.json();
            const codigosGuardados = data.success
                ? obtenerCodigosConfigAtajosPorModo(data.data, configAtajosModo)
                : [];
            configAtajosSeleccionados = new Set(codigosGuardados);
        } catch (e) {
            configAtajosSeleccionados = new Set();
        }

        renderConfigAtajosPicker();
    }

    function filtrarConfigAtajosPicker() {
        renderConfigAtajosPicker();
    }

    function renderConfigAtajosPicker() {
        const grid = document.getElementById('neoConfigAtajosGrid');
        if (!grid) return;

        const lista = (Array.isArray(configAtajosTodosProductos) ? configAtajosTodosProductos : []).filter((producto) => {
            const codigo = normalizarCodigoAtajo(producto && producto.codigo ? producto.codigo : '');
            return codigo && !configAtajosSeleccionados.has(codigo);
        });

        if (!lista.length) {
            grid.innerHTML = '<div class="neo-modal-empty">No hay más productos para agregar.</div>';
            actualizarResumenConfigAtajos();
            renderConfigAtajosSeleccionados();
            return;
        }

        grid.innerHTML = lista.map((p) => {
            const codigoNormalizado = normalizarCodigoAtajo(p.codigo || '');
            const sel = configAtajosSeleccionados.has(codigoNormalizado);
            const codigo = String(codigoNormalizado || '').replace(/'/g, "\\'");
            return `
                <button type="button" class="neo-config-atajo-card ${sel ? 'seleccionado' : ''}" onclick="toggleConfigAtajoProducto('${codigo}')">
                    <span class="neo-config-atajo-nombre">${p.nombre || p.codigo}</span>
                    <span class="neo-config-atajo-codigo">Código: ${p.codigo}</span>
                </button>`;
        }).join('');

        actualizarResumenConfigAtajos();
        renderConfigAtajosSeleccionados();
    }

    function toggleConfigAtajoProducto(codigo) {
        const c = normalizarCodigoAtajo(codigo);
        if (!c) {
            return;
        }
        if (configAtajosSeleccionados.has(c)) {
            configAtajosSeleccionados.delete(c);
        } else {
            if (configAtajosSeleccionados.size >= MAX_CONFIG_ATAJOS) {
                swalError(`Máximo ${MAX_CONFIG_ATAJOS} accesos directos en ${textoModoVenta(configAtajosModo)}. Quitá uno antes de agregar otro.`);
                return;
            }
            configAtajosSeleccionados.add(c);
        }
        renderConfigAtajosPicker();
    }

    async function guardarConfigAtajosNeoModal() {
        const codigos = Array.from(configAtajosSeleccionados)
            .map((codigo) => normalizarCodigoAtajo(codigo))
            .filter((codigo) => codigo !== '');
        if (codigos.length > MAX_CONFIG_ATAJOS) {
            await swalError(`Solo se pueden guardar ${MAX_CONFIG_ATAJOS} accesos directos.`);
            return;
        }
        try {
            const query = new URLSearchParams({
                modo: configAtajosModo,
                codigos: codigos.join(',')
            });
            const response = await fetch('api_caja.php?action=guardar_productos_acceso_directo&' + query.toString(), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ codigos, modo: configAtajosModo })
            });
            const data = await response.json();
            if (!data.success) {
                await swalError(data.error || 'No se pudieron guardar los atajos.');
                return;
            }

            const codigosPersistidos = obtenerCodigosConfigAtajosPorModo(data.data || {}, configAtajosModo);

            configAtajosSeleccionados = new Set(codigosPersistidos);
            aplicarProductosAccesoDirectoLocales(codigosPersistidos, configAtajosModo);

            await swalSuccess(`Atajos ${textoModoVenta(configAtajosModo)} guardados`);
            cerrarNeoModal();
        } catch (e) {
            await swalError('No se pudieron guardar los atajos.');
        }
    }

    async function buscarProductosNeoModal() {
        const input = document.getElementById('neoModalProductoInput');
        const termino = input ? input.value : '';
        await cargarProductosTouch(termino);
        renderProductosNeoModal(productosTouch, termino ? 'No hay coincidencias.' : 'No hay productos activos.');
    }

    function programarBusquedaNeoProductos() {
        if (timerBusquedaNeoProducto) {
            clearTimeout(timerBusquedaNeoProducto);
        }

        timerBusquedaNeoProducto = setTimeout(() => {
            buscarProductosNeoModal();
        }, 220);
    }

    async function seleccionarProductoDesdeModal(codigo) {
        if (!codigo) return;
        cerrarNeoModal();
        await seleccionarProductoTouch(codigo);
    }

    function actualizarPanelClientesTouch() {
        return;
    }

    function renderProductosTouch(lista = [], mensaje = '') {
        const contenedor = document.getElementById('productoTouchResultados');
        if (!contenedor) return;

        if (!Array.isArray(lista) || lista.length === 0) {
            contenedor.innerHTML = `<div class="producto-touch-vacio">${mensaje || 'Sin productos para mostrar.'}</div>`;
            return;
        }

        contenedor.innerHTML = lista.map((producto) => {
            const unidad = String(producto.unidad || 'KG').toUpperCase();
            const stockTexto = unidad === 'UN' ? formatearEntero(producto.stock || 0) : formatearPeso(producto.stock || 0);
            return `
                <button type="button" class="producto-touch-card" onclick="seleccionarProductoTouch('${String(producto.codigo || '').replace(/'/g, "\\'")}')">
                    <div class="producto-touch-nombre">${producto.nombre}</div>
                    <div class="producto-touch-meta">Código: ${producto.codigo}</div>
                    <div class="producto-touch-meta">Precio: $${formatearMoneda(producto.precio || 0)} / ${unidad}</div>
                    <div class="producto-touch-meta">Stock: ${stockTexto} ${unidad}</div>
                </button>
            `;
        }).join('');
    }

    function renderProductosAccesoDirecto() {
        const contenedor = document.getElementById('productoTouchAtajos');
        if (!contenedor) return;

        if (!Array.isArray(productosAccesoDirecto) || productosAccesoDirecto.length === 0) {
            contenedor.innerHTML = '<div class="producto-atajo-vacio">Sin accesos directos configurados. Podés definirlos en Config Balmanz.</div>';
            return;
        }

        contenedor.innerHTML = productosAccesoDirecto.map((producto) => {
            const codigo = String(producto.codigo || '').replace(/'/g, "\\'");
            return `
                <button type="button" class="producto-atajo-card" onclick="seleccionarProductoTouch('${codigo}')">
                    <div class="producto-atajo-codigo">${producto.codigo || ''}</div>
                    <div class="producto-atajo-nombre">${producto.nombre || 'Producto'}</div>
                </button>
            `;
        }).join('');
    }

    async function cargarProductosAccesoDirecto() {
        try {
            const response = await fetch('api_caja.php?action=productos_acceso_directo&modo=' + encodeURIComponent(modoVenta), { cache: 'no-store' });
            const data = await response.json();
            if (data.success && Array.isArray(data.data)) {
                productosAccesoDirecto = data.data;
            } else {
                productosAccesoDirecto = [];
            }
        } catch (e) {
            productosAccesoDirecto = [];
        }

        renderProductosAccesoDirecto();
        if (neoModalTipo === 'productos') {
            renderAtajosNeoModal();
        }
        renderNeoInlineAtajosProductos();
    }

    async function cargarProductosTouch(query = '') {
        const termino = String(query || '').trim();
        productoTouchUltimoQuery = termino;
        const limit = termino ? 120 : 220;

        if (productosAjaxController) {
            productosAjaxController.abort();
        }
        productosAjaxController = new AbortController();

        try {
            const response = await fetch('api_caja.php?action=buscar_productos&query=' + encodeURIComponent(termino) + '&limit=' + limit, {
                signal: productosAjaxController.signal,
            });
            const data = await response.json();
            if (!data.success || !Array.isArray(data.data)) {
                productosTouch = [];
                renderProductosTouch([], data.error || 'No se pudieron cargar productos.');
                if (neoModalTipo === 'productos') {
                    renderProductosNeoModal([], data.error || 'No se pudieron cargar productos.');
                }
                return;
            }

            productosTouch = data.data;
            renderProductosTouch(productosTouch, termino ? 'No hay coincidencias.' : 'No hay productos activos.');
            if (neoModalTipo === 'productos') {
                renderProductosNeoModal(productosTouch, termino ? 'No hay coincidencias.' : 'No hay productos activos.');
            }
        } catch (e) {
            if (e && e.name === 'AbortError') {
                return;
            }
            productosTouch = [];
            renderProductosTouch([], 'Error cargando productos.');
            if (neoModalTipo === 'productos') {
                renderProductosNeoModal([], 'Error cargando productos.');
            }
        }
    }

    function actualizarPanelProductosTouch() {
        const panel = document.getElementById('selectorProductosTouch');
        if (!panel) return;

        if (!vendedorActivo) {
            panel.style.display = 'none';
            return;
        }

        if (requiereClienteMayorista()) {
            panel.style.display = 'none';
            return;
        }

        if (esModoTouch()) {
            productosTouchVisible = true;
        } else if (!productosTouchVisible) {
            panel.style.display = 'none';
            return;
        }

        panel.style.display = 'flex';
        renderProductosAccesoDirecto();
        if (!productosTouch.length) {
            cargarProductosTouch(productoTouchUltimoQuery || '');
        } else {
            renderProductosTouch(productosTouch);
        }
    }

    async function abrirBuscadorProductoTouch() {
        if (!esModoTouch()) {
            await swalNotify('info', 'Modo teclado', 'Activá modo Neo en Config Balmanz para usar este panel.');
            return;
        }

        if (!vendedorActivo) {
            await swalError('Primero abrí vendedor');
            return;
        }

        if (requiereClienteMayorista()) {
            await guiarSeleccionClienteMayorista('Modo mayorista: primero seleccioná cliente y luego buscá productos.');
            return;
        }

        productosTouchVisible = true;
        await abrirModalProductos();
    }

    function cerrarBuscadorProductoTouch() {
        productosTouchVisible = false;
        actualizarPanelProductosTouch();
        actualizarBotonesNumpad();
    }

    function buscarProductosTouchManual() {
        const input = document.getElementById('productoTouchInput');
        if (!input) return;
        cargarProductosTouch(input.value || '');
    }

    function programarBusquedaProductoTouch() {
        const input = document.getElementById('productoTouchInput');
        if (!input) return;

        if (timerBusquedaProductoTouch) {
            clearTimeout(timerBusquedaProductoTouch);
        }

        timerBusquedaProductoTouch = setTimeout(() => {
            cargarProductosTouch(input.value || '');
        }, 280);
    }

    async function seleccionarProductoTouch(codigo) {
        if (!codigo) return;
        if (requiereClienteMayorista()) {
            await guiarSeleccionClienteMayorista();
            return;
        }
        const input = document.getElementById('codigoInput');
        if (!input) return;

        input.value = codigo;
        await buscarArticulo();
        input.focus();
    }

    async function cargarModoVentaActual() {
        try {
            const response = await fetch('api_caja.php?action=get_modo_venta');
            const data = await response.json();
            if (data.success && data.data) {
                modoVenta = normalizarModoVenta(data.data.modo_venta);
            }
        } catch (e) {
            modoVenta = 'minorista';
        }
        renderModoVentaBadge();
    }

    async function limpiarClienteVentaSeleccionado(opciones = {}) {
        const notificar = !(opciones && opciones.notificar === false);

        try {
            const data = await fetchJsonConTimeout('api_caja.php?action=clear_cliente_venta', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    codigo_vendedor: vendedorCodigoActivo || ''
                })
            }, 4200);
            if (data.success && data.data) {
                clienteVenta = data.data;
                resetFlujoManualSecuencial();
                renderClienteVentaBadge();
                actualizarModoEntrada();
                limpiarCodigo();
                if (data.carrito && Array.isArray(data.carrito.items)) {
                    carrito = data.carrito.items;
                    mostrarCarrito(carrito);
                }
                if (productosTouchVisible) {
                    await cargarProductosAccesoDirecto();
                }
                if (notificar) {
                    await swalSuccess('Cliente limpiado');
                }
                return true;
            }
        } catch (e) {
            swalError('No se pudo limpiar el cliente');
        }
        return false;
    }

    async function cambiarModoVentaPorCodigo(codigo) {
        const codigoLimpio = String(codigo || '').trim();
        if (!codigoLimpio) return false;

        let claveAdminPayload = '';

        const necesitaClave = codigoLimpio === '9091' || codigoLimpio === '9090';

        if (necesitaClave) {
            const esMayorista = codigoLimpio === '9091';
            const claveIngresada = await solicitarClaveAdminIngresoStock({
                titulo: esMayorista ? 'Activar modo mayorista' : 'Volver a modo minorista',
                placeholder: 'Clave administrador',
                confirmButtonText: esMayorista ? 'Activar' : 'Confirmar',
                mensajePrompt: 'Contraseña de administrador:',
                mensajeError: 'Contraseña incorrecta',
                retornarClave: true
            });
            if (!claveIngresada) return false;
            claveAdminPayload = String(claveIngresada);
        }

        let data = null;
        try {
            const response = await fetch('api_caja.php?action=set_modo_venta', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ codigo: codigoLimpio, clave_admin: claveAdminPayload })
            });
            const rawText = await response.text();
            try {
                data = JSON.parse(rawText);
            } catch (parseErr) {
                console.error('[caja] set_modo_venta: respuesta no-JSON:', rawText.slice(0, 400));
                throw new Error('Respuesta no-JSON del servidor');
            }
            if (!data.success || !data.data) {
                if (data && data.error) {
                    await swalError(data.error);
                } else {
                    console.error('[caja] set_modo_venta: error sin mensaje, respuesta:', data);
                }
                return false;
            }
        } catch (e) {
            console.error('[caja] cambiarModoVentaPorCodigo error:', e);
            swalError('No se pudo cambiar modo de venta');
            return false;
        }

        // Éxito confirmado — actualizar estado local fuera del try para no enmascarar errores de red
        modoVenta = normalizarModoVenta(data.data.modo_venta);
        renderModoVentaBadge();
        await cargarProductosAccesoDirecto();
        actualizarModoEntrada();
        limpiarCodigo();
        await swalSuccess(`Modo ${textoModoVenta()} activado`);
        return true;
    }

    function resumenStockDescontadoTexto(stockRows) {
        if (!Array.isArray(stockRows) || !stockRows.length) return '';
        const vista = stockRows.slice(0, 3).map((item) => {
            const codigo = parseInt(item.codigo_producto || 0) > 0 ? `[${item.codigo_producto}] ` : '';
            const nombre = String(item.nombre || 'Producto');
            const cantidad = formatearPeso(item.cantidad || 0);
            return `${codigo}${nombre}: ${cantidad}`;
        }).join(' · ');
        const restantes = stockRows.length - 3;
        return restantes > 0 ? `${vista} · +${restantes} más` : vista;
    }

    function normalizarCodigoVendedor(codigo) {
        const limpio = String(codigo || '').trim();
        if (!limpio) return '';

        if (/^\d+$/.test(limpio)) {
            return String(parseInt(limpio, 10));
        }

        return limpio;
    }

    function hexToRgb(hex) {
        const match = String(hex || '').trim().match(/^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i);
        if (!match) return { r: 102, g: 126, b: 234 };
        return {
            r: parseInt(match[1], 16),
            g: parseInt(match[2], 16),
            b: parseInt(match[3], 16)
        };
    }

    function aclararColor(hex, factor = 0.45) {
        const { r, g, b } = hexToRgb(hex);
        const mix = (c) => Math.round(c + (255 - c) * factor);
        return `rgb(${mix(r)}, ${mix(g)}, ${mix(b)})`;
    }

    function aplicarColorVendedor(colorHex) {
        const color = /^#[0-9A-Fa-f]{6}$/.test(String(colorHex || '')) ? colorHex : '#667EEA';
        const { r, g, b } = hexToRgb(color);
        document.documentElement.style.setProperty('--vendor-color', color);
        document.documentElement.style.setProperty('--vendor-color-rgb', `${r}, ${g}, ${b}`);
        document.documentElement.style.setProperty('--brand-start', color);
        document.documentElement.style.setProperty('--brand-end', aclararColor(color, 0.55));
    }

    const formatters = {
        peso: new Intl.NumberFormat('es-AR', { minimumFractionDigits: 3, maximumFractionDigits: 3 }),
        moneda: new Intl.NumberFormat('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }),
        entero: new Intl.NumberFormat('es-AR', { maximumFractionDigits: 0 })
    };

    function numeroSeguro(valor) {
        const numero = Number(valor);
        return Number.isFinite(numero) ? numero : 0;
    }

    function formatearPeso(valor) {
        return formatters.peso.format(numeroSeguro(valor));
    }

    function formatearMoneda(valor) {
        return formatters.moneda.format(numeroSeguro(valor));
    }

    function formatearEntero(valor) {
        return formatters.entero.format(Math.round(numeroSeguro(valor)));
    }

    function colorTextoContraste(hex) {
        const { r, g, b } = hexToRgb(hex);
        const luminancia = (0.299 * r) + (0.587 * g) + (0.114 * b);
        return luminancia > 160 ? '#0f172a' : '#ffffff';
    }

    function parsearFechaPosible(valor) {
        if (valor === null || valor === undefined || valor === '') return null;
        if (typeof valor === 'number' && Number.isFinite(valor)) {
            const ms = valor > 1e12 ? valor : valor * 1000;
            const fechaNum = new Date(ms);
            return Number.isNaN(fechaNum.getTime()) ? null : fechaNum;
        }
        if (typeof valor === 'string') {
            const fechaStr = new Date(valor);
            if (!Number.isNaN(fechaStr.getTime())) return fechaStr;
            const asNum = Number(valor);
            if (Number.isFinite(asNum)) {
                const ms = asNum > 1e12 ? asNum : asNum * 1000;
                const fechaNumStr = new Date(ms);
                return Number.isNaN(fechaNumStr.getTime()) ? null : fechaNumStr;
            }
        }
        return null;
    }

    function extraerFechaActividad(data = {}) {
        const claves = [
            'ultima_actualizacion',
            'updated_at',
            'last_activity',
            'ultima_actividad',
            'timestamp',
            'created_at',
            'fecha'
        ];
        for (const clave of claves) {
            const fecha = parsearFechaPosible(data[clave]);
            if (fecha) return fecha;
        }
        return null;
    }

    function formatearTiempoRelativo(fecha) {
        if (!(fecha instanceof Date) || Number.isNaN(fecha.getTime())) return 'Sin actividad reciente';
        const diffMs = Date.now() - fecha.getTime();
        if (diffMs < 0) return 'Recién actualizado';
        const minutos = Math.floor(diffMs / 60000);
        if (minutos <= 0) return 'Recién actualizado';
        if (minutos < 60) return `Hace ${minutos} min`;
        const horas = Math.floor(minutos / 60);
        if (horas < 24) return `Hace ${horas} h`;
        const dias = Math.floor(horas / 24);
        return `Hace ${dias} d`;
    }

    function mensajeVendedoresEspera() {
        if (estadoVendedoresEspera === 'sin-conexion') {
            return 'Sin conexion al servidor. Revisa la conexion y recarga la pantalla.';
        }
        if (estadoVendedoresEspera === 'cargando') {
            return 'Cargando vendedores...';
        }
        return 'No hay vendedores disponibles para mostrar.';
    }

    function renderVendedoresEsperaEn(gridId, compacto = false) {
        const grid = document.getElementById(gridId);
        if (!grid) return;

        if (!Array.isArray(vendedores) || vendedores.length === 0) {
            grid.innerHTML = `<div class="espera-vendedores-vacio">${mensajeVendedoresEspera()}</div>`;
            return;
        }

        grid.innerHTML = vendedores.map((vendedor) => {
            const color = /^#[0-9A-Fa-f]{6}$/.test(String(vendedor.color_hex || '')) ? vendedor.color_hex : '#005BA8';
            const { r, g, b } = hexToRgb(color);
            const codigo = normalizarCodigoVendedor(vendedor.codigo);
            const codigoAttr = String(codigo || '').replace(/"/g, '&quot;');
            const nombre = vendedor.nombre || 'Vendedor';
            const textoContraste = colorTextoContraste(color);
            const estado = vendedoresEstado[codigo] || {};
            const itemsActivos = Number.isFinite(estado.itemsActivos) ? estado.itemsActivos : 0;
            const estaActivo = itemsActivos > 0;
            const etiquetaEstado = estaActivo ? 'Activo' : 'Libre';
            const ultimoUso = estado.ultimoUsoTexto || 'Sin actividad reciente';
            const tipoV = String(vendedor.tipo || 'ambos').trim();
            const tipoBadge = tipoV === 'mayorista'
                ? '<span style="font-size:0.7em;font-weight:700;background:#1e3a8a;color:#fff;border-radius:4px;padding:1px 5px;margin-left:4px;">MAY</span>'
                : tipoV === 'minorista'
                    ? '<span style="font-size:0.7em;font-weight:700;background:#166534;color:#fff;border-radius:4px;padding:1px 5px;margin-left:4px;">MIN</span>'
                    : '';

            return `
                <div class="espera-vendedor-card ${compacto ? 'compacto' : ''}" data-codigo-vendedor="${codigoAttr}" style="--vendor-card-color:${color}; --vendor-card-rgb:${r}, ${g}, ${b};">
                    <div class="espera-vendedor-top">
                        <div class="espera-vendedor-chip" style="color:${textoContraste};">#${codigo}</div>
                        <div class="espera-vendedor-dot"></div>
                    </div>
                    <div class="espera-vendedor-estado ${estaActivo ? 'activo' : 'libre'}">${etiquetaEstado}</div>
                    <div class="espera-vendedor-nombre">${nombre}${tipoBadge}</div>
                    <div class="espera-vendedor-detalle">Color asignado para identificar rápidamente su caja.</div>
                    <div class="espera-vendedor-metricas">
                        <span class="espera-vendedor-meta-chip">🧺 ${formatearEntero(itemsActivos)} items</span>
                        <span class="espera-vendedor-meta-chip">🕒 ${ultimoUso}</span>
                    </div>
                    <button class="espera-vendedor-accion" type="button" data-codigo-vendedor="${codigoAttr}">${compacto ? 'Abrir' : 'Abrir vendedor'}</button>
                </div>
            `;
        }).join('');
    }

    function renderVendedoresEspera() {
        renderVendedoresEsperaEn('esperaVendedoresGrid', false);
        renderVendedoresEsperaEn('neoEsperaVendedoresGrid', true);
    }

    async function cargarVendedoresEspera() {
        try {
            estadoVendedoresEspera = 'cargando';
            renderVendedoresEspera();

            const response = await fetch('api_caja.php?action=vendedores');
            const vendedoresData = await response.json();
            if (!vendedoresData.success || !Array.isArray(vendedoresData.data)) {
                vendedores = [];
                estadoVendedoresEspera = 'sin-conexion';
                renderVendedoresEspera();
                return;
            }

            vendedores = vendedoresData.data;
            estadoVendedoresEspera = vendedores.length > 0 ? 'ok' : 'sin-datos';
            renderVendedoresEspera();
            await actualizarEstadoVendedoresEspera();
        } catch (error) {
            vendedores = [];
            estadoVendedoresEspera = 'sin-conexion';
            renderVendedoresEspera();
            console.error('No se pudieron cargar los vendedores', error);
        }
    }

    async function abrirVendedorDesdePanel(codigo) {
        const input = document.getElementById('codigoInput');
        if (!input) return;
        input.value = codigo;
        input.focus();
        await seleccionarVendedorPorCodigo();
    }

    function enlazarClickVendedoresEspera(gridId) {
        const grid = document.getElementById(gridId);
        if (!grid) return;

        grid.addEventListener('click', (event) => {
            const boton = event.target.closest('.espera-vendedor-accion');
            if (boton) {
                event.preventDefault();
                const codigoBtn = (boton.getAttribute('data-codigo-vendedor') || '').trim();
                if (codigoBtn !== '') {
                    abrirVendedorDesdePanel(codigoBtn);
                }
                return;
            }

            const card = event.target.closest('.espera-vendedor-card.compacto');
            if (!card || !grid.contains(card)) {
                return;
            }

            const codigoCard = (card.getAttribute('data-codigo-vendedor') || '').trim();
            if (codigoCard !== '') {
                abrirVendedorDesdePanel(codigoCard);
            }
        });
    }

    async function actualizarEstadoVendedoresEspera() {
        if (!Array.isArray(vendedores) || vendedores.length === 0) {
            vendedoresEstado = {};
            renderVendedoresEspera();
            return;
        }

        const resultados = await Promise.all(vendedores.map(async (vendedor) => {
            const codigo = normalizarCodigoVendedor(vendedor.codigo);
            if (!codigo) return [codigo, { itemsActivos: 0, ultimoUsoTexto: 'Sin actividad reciente' }];

            try {
                const response = await fetch('api_caja.php?action=obtener_carrito&codigo_vendedor=' + encodeURIComponent(codigo));
                const data = await response.json();
                const items = Array.isArray(data?.data?.items) ? data.data.items : [];
                const itemsActivos = items.length;
                const fechaApi = extraerFechaActividad(data?.data || {});
                const previo = vendedoresEstado[codigo] || {};
                const ultimaFecha = fechaApi || (itemsActivos > 0 ? new Date() : (previo.ultimaFecha || null));

                return [codigo, {
                    itemsActivos,
                    ultimaFecha,
                    ultimoUsoTexto: formatearTiempoRelativo(ultimaFecha)
                }];
            } catch (error) {
                const previo = vendedoresEstado[codigo] || {};
                return [codigo, {
                    itemsActivos: Number.isFinite(previo.itemsActivos) ? previo.itemsActivos : 0,
                    ultimaFecha: previo.ultimaFecha || null,
                    ultimoUsoTexto: previo.ultimoUsoTexto || 'Sin actividad reciente'
                }];
            }
        }));

        vendedoresEstado = Object.fromEntries(resultados);
        renderVendedoresEspera();
    }

    function iniciarSyncEstadoVendedores() {
        if (timerVendedoresEspera) return;
        timerVendedoresEspera = setInterval(() => {
            if (!vendedorActivo) {
                actualizarEstadoVendedoresEspera();
            }
        }, BALMANZ_LOW_RESOURCE_MODE ? 15000 : 7000);
    }

    function detenerSyncEstadoVendedores() {
        if (!timerVendedoresEspera) return;
        clearInterval(timerVendedoresEspera);
        timerVendedoresEspera = null;
    }

    function construirSnapshotCarrito(items) {
        if (!Array.isArray(items) || !items.length) return '';
        return JSON.stringify(items.map((item) => ({
            codigo: item.codigo_producto || item.codigo || '',
            nombre: item.nombre || '',
            cantidad: numeroSeguro(item.cantidad),
            subtotal: numeroSeguro(item.subtotal),
            unidad: String(item.unidad || '').toUpperCase()
        })));
    }

    async function swalConfirmarCancelar() {
        if (window.Swal) {
            const result = await Swal.fire({
                icon: 'warning',
                title: '¿Cancelar venta actual?',
                text: 'Se anularán los items activos de este vendedor.',
                showCancelButton: true,
                confirmButtonText: 'Sí, cancelar',
                cancelButtonText: 'No'
            });
            return !!result.isConfirmed;
        }
        return window.confirm('¿Cancelar venta actual?');
    }

    function iniciarRelojHeader() {
        const clock = document.getElementById('headerClock');
        if (!clock) return;

        const formatear = () => {
            const ahora = new Date();
            const fecha = ahora.toLocaleDateString('es-AR', {
                day: '2-digit',
                month: '2-digit',
                year: 'numeric'
            });
            const hora = ahora.toLocaleTimeString('es-AR', {
                hour12: false,
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            clock.textContent = `${fecha} ${hora}`;
        };

        formatear();
        setInterval(formatear, 1000);
    }
    
    // ============== INICIALIZACIÓN ==============
    window.addEventListener('DOMContentLoaded', async () => {
        enlazarClickVendedoresEspera('esperaVendedoresGrid');
        enlazarClickVendedoresEspera('neoEsperaVendedoresGrid');
        asegurarSelectorBalanzas();
        asegurarPanelPesosDual();
        enlazarControlesBalanzas();
        const modoVentaBadge = document.getElementById('modoVentaBadge');
        if (modoVentaBadge) {
            modoVentaBadge.addEventListener('click', async (ev) => {
                ev.preventDefault();
                ev.stopPropagation();
                if (cambiandoModoVenta) return;
                try {
                    await toggleModoVentaDesdeNavbar();
                } catch (e) {
                    console.error('[caja] click modo venta error:', e);
                    swalError('No se pudo abrir el cambio de modo');
                }
            });
        }
        renderBalanzaNumero();
        actualizarVisibilidadPesoManual();
        iniciarRelojHeader();
        actualizarPeso();
        setInterval(actualizarPeso, BALANZA_POLL_INTERVAL_MS);
        try {
            actualizarModoEntrada();
            await cargarModoVentaActual();
            await cargarVendedoresEspera();
            await cargarConfiguracionCentral();
            actualizarCarrito();
            iniciarSincronizacionCarrito();
            displayCliente.bienvenida();
            _emitirDisplay({ type: 'standby' });
        } catch (error) {
            console.error('Error inicializando caja', error);
        }

        document.getElementById('codigoInput').addEventListener('keydown', (e) => {
            if (registrarComboNumerico(e)) {
                if (pesoManualDisponible() && !pesoManualHabilitado() && articuloPesoEnConfirmacion()) {
                    e.preventDefault();
                    activarPesoManualDesdeUI();
                }
                return;
            }

            if (e.key === 'F6') {
                if (pesoManualDisponible() && !pesoManualHabilitado() && vendedorActivo && articuloPesoEnConfirmacion()) {
                    e.preventDefault();
                    activarPesoManualDesdeUI();
                }
                return;
            }

            // Interceptar nav de modales con máxima prioridad
            if (neoModalTipo === 'productos') {
                const navAbajo   = e.key === '2' || e.key === 'ArrowDown';
                const navArriba  = e.key === '8' || e.key === 'ArrowUp';
                const navDerecha = e.key === '6' || e.key === 'ArrowRight';
                const navIzq     = e.key === '4' || e.key === 'ArrowLeft';
                if (navAbajo || navArriba || navDerecha || navIzq || e.key === 'Enter' || e.key === 'Backspace') {
                    e.preventDefault();
                    e.stopPropagation();
                    if (navAbajo)   moverCursorProductosModal(1);
                    else if (navArriba)  moverCursorProductosModal(-1);
                    else if (navDerecha) moverCursorProductosModal(4);
                    else if (navIzq)     moverCursorProductosModal(-4);
                    else if (e.key === 'Enter' && !e.repeat) {
                        if (productoModalCursor >= 0 && productosTouch[productoModalCursor]) {
                            const p = productosTouch[productoModalCursor];
                            productoModalCursor = -1;
                            seleccionarProductoDesdeModal(p.codigo);
                        }
                    } else if (e.key === 'Backspace') {
                        cerrarNeoModal();
                    }
                    return;
                }
            }

            if (e.key === 'Enter') {
                e.preventDefault();
                if (!e.repeat) {
                    manejarEnterPrincipal();
                }
                return;
            }

            if (modoCantidadUnidad && reemplazarCantidadEnProximoNumero && /^\d$/.test(e.key)) {
                const input = document.getElementById('codigoInput');
                input.value = '';
                reemplazarCantidadEnProximoNumero = false;
            }

            if (e.key === 'Escape') {
                e.preventDefault();
                limpiarVendedorActivo();
            }
        });
        
        document.getElementById('codigoInput').addEventListener('input', (e) => {
            if (modoCantidadUnidad || modoIngresoPesoManual || modoIngresoGarron) {
                document.getElementById('codigoInput').style.borderColor = '#ff9800';
                return;
            }
            inModoConfirmacion = false;  // Resetear confirmación al escribir
            articuloEnConfirmacion = null;
            document.getElementById('codigoInput').style.borderColor = modoAnulacion ? '#f44336' : '#667eea';
        });

        const productoTouchInput = document.getElementById('productoTouchInput');
        if (productoTouchInput) {
            productoTouchInput.addEventListener('input', programarBusquedaProductoTouch);
            productoTouchInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    buscarProductosTouchManual();
                }
            });
        }

        const neoModalProductoInput = document.getElementById('neoModalProductoInput');
        if (neoModalProductoInput) {
            neoModalProductoInput.addEventListener('input', programarBusquedaNeoProductos);
            neoModalProductoInput.addEventListener('keydown', (e) => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    buscarProductosNeoModal();
                }
            });
        }

        const neoModalOverlay = document.getElementById('neoModalOverlay');
        if (neoModalOverlay) {
            neoModalOverlay.addEventListener('click', (e) => {
                if (e.target === neoModalOverlay) {
                    cerrarNeoModal();
                }
            });
        }

        document.addEventListener('keydown', (e) => {
            // Navegación en modal de productos a nivel documento
            if (neoModalTipo === 'productos') {
                if (e.key === 'ArrowDown' || e.key === '2') {
                    e.preventDefault();
                    moverCursorProductosModal(1);
                    return;
                }
                if (e.key === 'ArrowUp' || e.key === '8') {
                    e.preventDefault();
                    moverCursorProductosModal(-1);
                    return;
                }
                if (e.key === 'ArrowRight' || e.key === '6') {
                    e.preventDefault();
                    moverCursorProductosModal(4);
                    return;
                }
                if (e.key === 'ArrowLeft' || e.key === '4') {
                    e.preventDefault();
                    moverCursorProductosModal(-4);
                    return;
                }
                if (e.key === 'Enter') {
                    e.preventDefault();
                    if (!e.repeat && productoModalCursor >= 0 && productosTouch[productoModalCursor]) {
                        const p = productosTouch[productoModalCursor];
                        productoModalCursor = -1;
                        seleccionarProductoDesdeModal(p.codigo);
                    }
                    return;
                }
                if (e.key === 'Backspace') {
                    e.preventDefault();
                    cerrarNeoModal();
                    return;
                }
                return;
            }

            // Navegación en modal de proveedores a nivel documento
            if (e.key !== 'Escape') return;
            const overlay = document.getElementById('neoModalOverlay');
            if (overlay && overlay.style.display === 'flex') {
                e.preventDefault();
                cerrarNeoModal();
                return;
            }
            // Escape sin modal abierto → volver a selección de vendedor
            e.preventDefault();
            limpiarVendedorActivo();
        });

        actualizarPanelClientesTouch();
        actualizarPanelProductosTouch();
    });

    async function cargarConfiguracionCentral() {
        try {
            const configResponse = await fetch('api_caja.php?action=configuracion');
            const data = await configResponse.json();
            if (data.success && data.data) {
                intervaloCarrito = parseInt(data.data.caja_refresh_ms || intervaloCarrito, 10);
                if (BALMANZ_LOW_RESOURCE_MODE) {
                    intervaloCarrito = Math.max(intervaloCarrito, 1500);
                }
                modoInterfaz = normalizarModoInterfaz(data.data.modo_interfaz || modoInterfaz);
                if (Number(data.data.balanza_numero) > 0) {
                    setBalanzaActiva(Number(data.data.balanza_numero));
                }
                try {
                    localStorage.setItem('balmanz_modo_interfaz', modoInterfaz);
                } catch (e) {
                    // noop
                }
                document.title = `${data.data.nombre_sistema || 'Balmanz Caja'} | ${data.data.nombre_negocio || 'Frigo 5 de Mayo'}`;
            }
            actualizarModoEntrada();
            actualizarPanelClientesTouch();
        } catch (e) {
            actualizarModoEntrada();
            console.error('No se pudo cargar la configuración central', e);
        }
    }

    function actualizarModoEntrada() {
        renderModoInterfaz();
        renderModoVentaBadge();
        renderClienteVentaBadge();
        renderContextoCarritoNeo();
        renderBotonBuscarCliente();
        renderBotonBuscarProducto();
        renderBotonConfirmarPesoTouch();
        renderBotonVolverVendedor();
        renderNeoInlineAtajos();
        const label = document.getElementById('codigoLabel');
        const input = document.getElementById('codigoInput');
        const codigoSection = document.querySelector('.codigo-section');
        const vendedorInfo = document.getElementById('vendedorActualInfo');
        const carritoHeader = document.getElementById('carritoHeaderTitulo');
        const carritoHeaderIcon = document.getElementById('carritoHeaderIcon');
        const header = document.querySelector('.header');
        const banner = document.getElementById('bannerEsperando');
        const neoLeft = document.getElementById('neoEsperaVendedoresLeft');
        const app = document.querySelector('.app');
        const neoModalOverlay = document.getElementById('neoModalOverlay');
        const esperaVendedores = document.getElementById('esperaVendedores');
        const carritoVacio = document.getElementById('carritoVacio');
        const carritoContenido = document.getElementById('carritoContenido');

        if (neoModalOverlay && neoModalTipo === '' && neoModalOverlay.style.display === 'flex') {
            neoModalOverlay.style.display = 'none';
        }
        
        if (!vendedorActivo && header) {
            header.classList.add('sin-vendedor');
        } else if (header) {
            header.classList.remove('sin-vendedor');
        }

        if (!vendedorActivo && app) {
            app.classList.add('sin-vendedor');
        } else if (app) {
            app.classList.remove('sin-vendedor');
        }

        if (app) {
            app.classList.toggle('neo-vendedor-activo', esModoTouch() && !!vendedorActivo);
        }

        // Sin vendedor: saltear todos los modos activos e ir directo a selección de vendedor
        if (!vendedorActivo) {
            label.textContent = 'Código Vendedor:';
            input.placeholder = '1';
            vendedorInfo.textContent = 'Esperando vendedor';
            input.style.borderColor = '#005BA8';
            actualizarTituloCarrito();
            if (carritoHeaderIcon) carritoHeaderIcon.textContent = '👥';
            aplicarColorVendedor('#005BA8');
            if (banner) {
                if (esModoTouch()) {
                    banner.classList.remove('activo');
                } else {
                    banner.classList.add('activo');
                }
            }
            if (neoLeft) {
                neoLeft.style.display = esModoTouch() ? 'flex' : 'none';
            }
            if (codigoSection) {
                codigoSection.style.display = esModoTouch() ? '' : 'block';
            }
            if (esperaVendedores) esperaVendedores.style.display = esModoTouch() ? 'none' : 'flex';
            if (carritoVacio) carritoVacio.style.display = 'none';
            if (carritoContenido) carritoContenido.style.display = 'none';
            renderVendedoresEspera();
            iniciarSyncEstadoVendedores();
            actualizarPanelClientesTouch();
            productosTouchVisible = false;
            actualizarPanelProductosTouch();
            renderLayoutNeo();
            return;
        }

        if (modoAnulacion) {
            label.textContent = 'N° item a anular:';
            input.placeholder = '1';
            vendedorInfo.textContent = `Modo anulación · ${vendedorActivo} (#${vendedorCodigoActivo}) · Escribí número + ENTER`;
            input.style.borderColor = '#f44336';
            actualizarTituloCarrito();
            if (banner) banner.classList.remove('activo');
            return;
        }

        if (modoCantidadUnidad && articuloUnidadPendiente) {
            label.textContent = 'Cantidad (UN):';
            input.placeholder = '1';
            vendedorInfo.textContent = `Producto por unidad · ${articuloUnidadPendiente.nombre} · Ingresá cantidad y ENTER`;
            input.style.borderColor = '#ff9800';
            actualizarTituloCarrito();
            if (banner) banner.classList.remove('activo');
            return;
        }

        if (modoIngresoPesoManual) {
            label.textContent = 'Peso (KG):';
            input.placeholder = '1.250';
            vendedorInfo.textContent = `Peso manual activo · ${articuloEnConfirmacion?.nombre || 'Producto'} · Ingresá peso y ENTER`;
            input.style.borderColor = '#f59e0b';
            actualizarTituloCarrito();
            if (banner) banner.classList.remove('activo');
            return;
        }

        if (modoIngresoGarron) {
            label.textContent = 'N° Garrón (opcional):';
            input.placeholder = 'Ej: 12';
            vendedorInfo.textContent = `Paso final mayorista · Ingresá garrón y ENTER (vacío para omitir)`;
            input.style.borderColor = '#14b8a6';
            actualizarTituloCarrito();
            if (banner) banner.classList.remove('activo');
            return;
        }

        if (requiereClienteMayorista()) {
            label.textContent = 'Código Cliente:';
            input.placeholder = 'ID cliente';
            input.style.borderColor = '#14b8a6';
        } else {
            label.textContent = 'Código Artículo:';
            input.placeholder = '1';
        }
        if (codigoSection) {
            codigoSection.style.display = 'block';
        }
        if (neoLeft) {
            neoLeft.style.display = 'none';
        }
        const clienteTxt = '';
        vendedorInfo.textContent = esModoTouch()
            ? `Caja abierta por ${vendedorActivo} (#${vendedorCodigoActivo}) · Modo ${textoModoVenta()}${clienteTxt} · Usá botones táctiles para operar`
            : `Caja abierta por ${vendedorActivo} (#${vendedorCodigoActivo}) · Modo ${textoModoVenta()}${clienteTxt} · // cambia vendedor · -- anula por número · ${COMANDO_FINALIZAR}+ENTER finaliza`;
        actualizarTituloCarrito();
        if (carritoHeaderIcon) carritoHeaderIcon.textContent = '🛒';
        aplicarColorVendedor(vendedorColorActivo);
        if (banner) banner.classList.remove('activo');
        if (esperaVendedores) esperaVendedores.style.display = 'none';
        detenerSyncEstadoVendedores();
        actualizarPanelClientesTouch();
        actualizarPanelProductosTouch();
        renderLayoutNeo();
    }

    function manejarEnterPrincipal() {
        const valorActual = document.getElementById('codigoInput').value.trim();

        // // siempre va a pantalla de vendedor, desde cualquier modo
        if (valorActual === '//') {
            modoAnulacion = false;
            limpiarVendedorActivo();
            return;
        }

        if (valorActual === COMANDO_INGRESO_MERCADERIA) {
            solicitarClaveAdminIngresoStock().then((ok) => {
                if (ok) {
                    window.location.href = 'ingreso_stock.php';
                }
            });
            return;
        }

        if (valorActual === '9091' || valorActual === '9090') {
            cambiarModoVentaPorCodigo(valorActual);
            return;
        }

        if (valorActual === COMANDO_REIMPRIMIR) {
            reimprimirUltimoTicketCobro();
            return;
        }

        if (valorActual === '//') {
            modoAnulacion = false;
            limpiarVendedorActivo();
            return;
        }

        if (valorActual === '--') {
            if (!vendedorActivo) {
                swalError('Primero abrí vendedor');
                return;
            }
            activarModoAnulacion();
            return;
        }

        if (modoIngresoPesoManual) {
            confirmarIngresoPesoManual(valorActual);
            return;
        }

        if (modoIngresoGarron) {
            confirmarIngresoGarron(valorActual);
            return;
        }

        if (modoAnulacion) {
            confirmarAnulacionPorNumero(valorActual);
            return;
        }

        if (modoCantidadUnidad) {
            confirmarCantidadUnidad(valorActual);
            return;
        }

        if (vendedorActivo && !inModoConfirmacion) {
            if (valorActual === COMANDO_FINALIZAR) {
                finalizarVenta();
                return;
            }
            if (valorActual === COMANDO_CANCELAR) {
                cancelarVenta();
                return;
            }
        }

        if (!vendedorActivo) {
            seleccionarVendedorPorCodigo();
            return;
        }

        if (!inModoConfirmacion && valorActual === '') {
            if (vendedorActivo) {
                esModoTouch() ? abrirBuscadorProductoTouch() : abrirModalProductos();
            } else {
                limpiarVendedorActivo();
            }
            return;
        }

        if (inModoConfirmacion) {
            confirmarArticulo();
        } else {
            buscarArticulo();
        }
    }

    async function toggleModoVentaDesdeNavbar() {
        if (cambiandoModoVenta) return false;
        cambiandoModoVenta = true;
        try {
            await cargarModoVentaActual();
            const codigoObjetivo = modoVenta === 'mayorista' ? '9090' : '9091';
            return await cambiarModoVentaPorCodigo(codigoObjetivo);
        } finally {
            cambiandoModoVenta = false;
        }
    }

    window.toggleModoVentaDesdeNavbar = toggleModoVentaDesdeNavbar;

    async function irAIngresoStockDesdeNavbar() {
        const ok = await solicitarClaveAdminIngresoStock();
        if (ok) {
            window.location.href = 'ingreso_stock.php';
        }
    }

    window.irAIngresoStockDesdeNavbar = irAIngresoStockDesdeNavbar;

    async function solicitarApagadoPc() {
        if (vendedorActivo) {
            await swalError('Primero cerrá caja (modo espera) para apagar la PC.');
            return;
        }

        const claveAdmin = await solicitarClaveAdminIngresoStock({
            titulo: 'Apagar PC',
            placeholder: 'Clave administrador',
            confirmButtonText: 'Validar',
            mensajePrompt: 'Ingresá la clave de administrador para apagar la PC:',
            mensajeError: 'Clave incorrecta',
            retornarClave: true,
        });

        if (!claveAdmin) return;

        const confirmar = await Swal.fire({
            title: '¿Apagar esta PC?',
            html: 'Se enviará comando de apagado en <strong>10 segundos</strong>.<br>Usar solo en modo espera.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, apagar',
            cancelButtonText: 'Cancelar',
            background: '#121212',
            color: '#f0f0f0'
        });

        if (!confirmar.isConfirmed) return;

        try {
            const data = await fetchJsonConTimeout('api_caja.php?action=apagar_pc', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ clave_admin: String(claveAdmin || '') })
            }, 5000);

            if (data && data.success) {
                await swalSuccess('Apagado programado.');
                return;
            }

            await swalError((data && data.error) ? data.error : 'No se pudo programar el apagado');
        } catch (e) {
            await swalError('Error al solicitar apagado: ' + (e && e.message ? e.message : String(e)));
        }
    }

    window.solicitarApagadoPc = solicitarApagadoPc;

    async function seleccionarVendedorPorCodigo() {
        if (buscandoVendedor) return;

        const input = document.getElementById('codigoInput');
        const codigo = normalizarCodigoVendedor(input.value);
        if (!codigo) {
            swalError('Ingresá código de vendedor');
            return;
        }

        input.value = codigo;

        buscandoVendedor = true;
        try {
            const data = await fetchJsonConTimeout('api_caja.php?action=buscar_vendedor&codigo=' + encodeURIComponent(codigo), {}, 4200);
            if (!data.success || !data.data) {
                swalError('Vendedor no encontrado');
                return;
            }

            vendedorActivo = data.data.nombre;
            vendedorCodigoActivo = normalizarCodigoVendedor(data.data.codigo);
            vendedorIdActivo = data.data.id_vendedor;
            vendedorColorActivo = data.data.color_hex || '#667EEA';
            modoAnulacion = false;

            // Auto-switch de modo de venta si el vendedor tiene tipo fijo (mayorista/minorista)
            const tipoVendedor = String(data.data.tipo || 'ambos').trim();
            if (tipoVendedor === 'mayorista' || tipoVendedor === 'minorista') {
                try {
                    const modoResp = await fetch('api_caja.php?action=set_modo_desde_vendedor', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ codigo_vendedor: vendedorCodigoActivo })
                    });
                    const modoData = await modoResp.json();
                    if (modoData.success && modoData.data && modoData.data.modo_venta) {
                        modoVenta = normalizarModoVenta(modoData.data.modo_venta);
                        renderModoVentaBadge();
                        await cargarProductosAccesoDirecto();
                    }
                } catch (e) {
                    console.warn('[caja] No se pudo aplicar modo desde vendedor:', e);
                }
            }

            actualizarModoEntrada();
            limpiarCodigo();
            avisarVendedorAbierto(vendedorActivo, vendedorCodigoActivo);
            _emitirDisplay({ type: 'vendedor', nombre: vendedorActivo, codigo: vendedorCodigoActivo });
            actualizarCarrito();

            await limpiarClienteVentaSeleccionado({ forzar: true, notificar: false });

            if (esModoTouch()) {
                await cargarProductosAccesoDirecto();
            }

            document.getElementById('codigoInput').focus();
        } catch (e) {
            swalError('Error buscando vendedor');
        } finally {
            buscandoVendedor = false;
        }
    }

    function avisarVendedorAbierto(nombre, codigo) {
        if (window.Swal) {
            Swal.fire({
                title: `Vendedor ${codigo} abierto`,
                text: nombre,
                icon: 'success',
                toast: true,
                position: 'top-end',
                timer: 1800,
                timerProgressBar: true,
                showConfirmButton: false
            });
            return;
        }
        mostrarNotificacion(`✓ Vendedor ${codigo}: ${nombre}`);
    }

    function limpiarVendedorActivo() {
        vendedorActivo = null;
        vendedorCodigoActivo = null;
        vendedorIdActivo = null;
        vendedorColorActivo = '#667EEA';
        clienteVenta = { id_cliente: 0, nombre: '', direccion: '', telefono: '', cta_cte: 0 };
        renderClienteVentaBadge();
        resetFlujoManualSecuencial();
        modoAnulacion = false;
        inModoConfirmacion = false;
        articuloEnConfirmacion = null;
        limpiarCodigo();
        actualizarModoEntrada();
        document.getElementById('codigoInput').focus();
        displayCliente.bienvenida();
        _emitirDisplay({ type: 'standby' });
    }

    function activarModoAnulacion() {
        modoAnulacion = true;
        modoCantidadUnidad = false;
        articuloUnidadPendiente = null;
        inModoConfirmacion = false;
        codigoEnConfirmacion = null;
        articuloEnConfirmacion = null;
        const info = document.getElementById('articuloInfo');
        info.className = 'articulo-info articulo-error';
        info.innerHTML = 'Modo anulación activo. Escribí el número del item (1,2,3...) y ENTER.';
        document.getElementById('codigoInput').value = '';
        actualizarModoEntrada();
    }

    async function confirmarAnulacionPorNumero(valor) {
        const numero = parseInt(valor, 10);
        if (!numero || numero < 1) {
            swalError('Ingresá un número válido de item');
            return;
        }

        if (!carrito.length) {
            swalError('No hay items para anular');
            modoAnulacion = false;
            limpiarCodigo();
            actualizarModoEntrada();
            return;
        }

        const index = numero - 1;
        if (index >= carrito.length) {
            swalError(`Solo hay ${carrito.length} items en el carrito`);
            return;
        }

        const anulado = await removerDelCarrito(index);
        if (anulado) {
            const input = document.getElementById('codigoInput');
            input.value = '';
            input.focus();
            actualizarModoEntrada();
            const info = document.getElementById('articuloInfo');
            info.className = 'articulo-info articulo-error';
            info.innerHTML = 'Item anulado. Ingresá otro número para anular o escribí // para salir.';
        }
    }

    function esProductoUnidad(producto) {
        const unidad = String(producto?.unidad || producto?.simbolo || producto?.unidad_simbolo || '').trim().toUpperCase();
        const idUnidad = Number(producto?.idUnidad || producto?.id_unidad || 0);
        return idUnidad === 1 || unidad === 'UN' || unidad === 'U' || unidad === 'UND' || unidad === 'UNIDAD' || unidad === 'UNIDADES';
    }

    async function confirmarCantidadUnidad(valor) {
        if (!articuloUnidadPendiente || !vendedorActivo) {
            modoCantidadUnidad = false;
            articuloUnidadPendiente = null;
            actualizarModoEntrada();
            return;
        }

        const cantidad = parseInt(valor, 10);
        if (!Number.isFinite(cantidad) || cantidad <= 0) {
            swalError('Ingresá una cantidad válida en unidades');
            return;
        }

        await agregarAlCarrito(articuloUnidadPendiente.codigo, vendedorActivo, cantidad, '', false, {
            nombreProducto: articuloUnidadPendiente && articuloUnidadPendiente.nombre ? articuloUnidadPendiente.nombre : ''
        });
        modoCantidadUnidad = false;
        articuloUnidadPendiente = null;
        reemplazarCantidadEnProximoNumero = false;
        renderBotonConfirmarPesoTouch();
        actualizarModoEntrada();
    }

    // ============== PESO ==============
    async function actualizarPeso() {
        if (actualizandoPeso) return;
        actualizandoPeso = true;
        if (!primerIntentoPesoTimestamp) {
            primerIntentoPesoTimestamp = Date.now();
        }

        try {
            const balanzasAConsultar = Array.from(new Set(
                balanzasDisponibles.length
                    ? balanzasDisponibles
                    : [Number.isInteger(Number(balanzaNumero)) ? Number(balanzaNumero) : 1]
            ));

            const consultas = balanzasAConsultar.map(async (n) => {
                try {
                    const response = await fetch(`api_caja.php?action=peso&balanza=${n}&no_remote_fallback=1&_=${Date.now()}`, { cache: 'no-store' });
                    const data = await response.json();
                    if (data && data.success && data.data) {
                        return { balanza: n, data: data.data };
                    }
                } catch (e) {
                    // noop
                }
                return { balanza: n, data: null };
            });

            const resultados = await Promise.all(consultas);
            const pesosPorBalanza = {};
            const ahora = Date.now();
            resultados.forEach((r) => {
                if (r.data) {
                    ultimosPesosPorBalanza[r.balanza] = r.data;
                    ultimosPesosTsPorBalanza[r.balanza] = ahora;
                }

                if (r.data) {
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
            actualizarMiniPesos(pesosPorBalanza);

            const dataActiva = pesosPorBalanza[balanzaNumero] || null;

            if (dataActiva) {
                const peso = dataActiva.peso_neto_kg;
                ultimoPesoLeido = dataActiva;
                ultimoPesoTimestamp = Date.now();
                document.getElementById('pesoDisplay').textContent = formatearPeso(peso);
                _emitirPesoDisplay();

                const estable = dataActiva.estable;
                const pesoNetoAct = Number(dataActiva.peso_neto_kg ?? dataActiva.peso_kg ?? 0);
                const enCero = Number.isFinite(pesoNetoAct) && pesoNetoAct <= 0.0005;

                if (estable || enCero) {
                    ultimoPesoEstableLeido = dataActiva;
                    ultimoPesoEstableTimestamp = ultimoPesoTimestamp;
                    setEstadoBalanza('estable', enCero ? '○ EN CERO' : '✓ ESTABLE');
                    if (vendedorActivo) {
                        displayCliente.peso(peso);
                    } else {
                        displayCliente.modoEspera();
                    }
                } else {
                    setEstadoBalanza('inestable', '⏳ INESTABLE');
                    if (!vendedorActivo) {
                        displayCliente.modoEspera();
                    }
                }
            } else {
                actualizarEstadoBalanzaSinDatos();
                _emitirPesoDisplay(true);
            }
        } catch (e) {
            actualizarEstadoBalanzaSinDatos();
            _emitirPesoDisplay(true);
        } finally {
            actualizandoPeso = false;
        }
    }
    
    function limpiarCodigo() {
        const input = document.getElementById('codigoInput');
        input.value = '';
        input.style.borderColor = '#667eea';
        input.focus();  // Auto-focus para siguiente código
        const textoVendedorActivo = esModoTouch()
            ? (requiereClienteMayorista()
                ? 'Modo mayorista: seleccioná cliente primero. Luego tocá Buscar producto.'
                : (pesoManualHabilitado()
                    ? 'Modo manual activo: ingresá código de artículo + ENTER, luego peso + ENTER y garrón opcional + ENTER.'
                    : 'Modo Neo táctil: podés escribir código/cantidad con teclado numérico (Enter) o tocar Buscar producto.'))
            : (requiereClienteMayorista()
                ? 'Modo mayorista: seleccioná cliente primero. Luego cargá producto.'
                : (pesoManualHabilitado()
                    ? `Modo manual activo: código artículo + ENTER, peso + ENTER, garrón opcional + ENTER. Comandos: // cambiar vendedor, -- anular por número, ${COMANDO_FINALIZAR}+ENTER finalizar, ${COMANDO_CANCELAR}+ENTER cancelar, ${COMANDO_REIMPRIMIR}+ENTER reimprimir ticket, ${COMANDO_INGRESO_MERCADERIA}+ENTER abrir ingreso_stock.`
                    : `Ingresá código de artículo y ENTER. Si es por peso: ENTER confirma balanza. Si es por unidad: cantidad + ENTER. Comandos: // cambiar vendedor, -- anular por número, ${COMANDO_FINALIZAR}+ENTER finalizar, ${COMANDO_CANCELAR}+ENTER cancelar, ${COMANDO_REIMPRIMIR}+ENTER reimprimir ticket, ${COMANDO_INGRESO_MERCADERIA}+ENTER abrir ingreso_stock.`));
        document.getElementById('articuloInfo').innerHTML = vendedorActivo
            ? textoVendedorActivo
            : (esModoTouch()
                ? 'Seleccioná vendedor desde las tarjetas para abrir caja.'
                : 'Ingresá código de vendedor y presioná ENTER. El modo se define en Config Balmanz.');
        document.getElementById('articuloInfo').className = 'articulo-info';
        modoCantidadUnidad = false;
        articuloUnidadPendiente = null;
        resetFlujoManualSecuencial();
        inModoConfirmacion = false;
        codigoEnConfirmacion = null;
        articuloEnConfirmacion = null;
        renderBotonConfirmarPesoTouch();
        actualizarModoEntrada();
    }
    
    // ============== BÚSQUEDA ==============
    async function buscarArticulo() {
        if (buscandoArticulo) {
            return;
        }

        if (!vendedorActivo) {
            swalError('Ingresá código de vendedor primero');
            document.getElementById('codigoInput').value = '';
            return;
        }

        if (requiereClienteMayorista()) {
            await guiarSeleccionClienteMayorista('Necesitás cliente seleccionado para calcular precios mayoristas.');
            document.getElementById('codigoInput').value = '';
            return;
        }
        
        const codigo = document.getElementById('codigoInput').value.trim();
        if (!codigo) return;
        
        const infoDiv = document.getElementById('articuloInfo');
        buscandoArticulo = true;
        
        try {
            const idClienteActual = Number(clienteVenta && clienteVenta.id_cliente || 0) || 0;
            const data = await fetchJsonConTimeout('api_caja.php?action=buscar&codigo=' + encodeURIComponent(codigo) + '&id_cliente=' + idClienteActual, {}, 4200);
            
            if (data.success && data.data) {
                const esUnidad = esProductoUnidad(data.data);
                const esNeo = esModoTouch();
                infoDiv.className = esNeo ? 'articulo-info articulo-success compacto-neo' : 'articulo-info articulo-success';
                if (esNeo) {
                    infoDiv.innerHTML = `
                        <div style="width:100%;text-align:left;display:grid;gap:4px;">
                            <div class="nombre" style="font-size:20px;line-height:1.12;">${data.data.nombre}</div>
                            <div style="font-size:12px;opacity:.92;">Art. ${data.data.codigo} · ${data.data.unidad || 'KG'} · $${formatearMoneda(data.data.precio)}</div>
                            <div style="font-size:12px;color:#94a3b8;">Stock: ${esProductoUnidad(data.data) ? formatearEntero(data.data.stock) : formatearPeso(data.data.stock)} ${data.data.unidad}</div>
                            <div style="font-size:12px;font-weight:800;color:#f8d36f;">${esUnidad ? 'Ingresá cantidad + ENTER' : `Balanza activa B${balanzaNumero}. ENTER para confirmar`}</div>
                        </div>
                    `;
                } else {
                    infoDiv.innerHTML = `
                        <div style="width: 100%;">
                            <div class="nombre">${data.data.nombre}</div>
                            <div class="details">
                                <div>Código: ${data.data.codigo}</div>
                                <div style="margin-top: 5px;">Precio: <strong>$${formatearMoneda(data.data.precio)}</strong> / ${data.data.unidad || 'KG'} · Modo ${textoModoVenta(data.data.modo_venta || modoVenta)}</div>
                                ${modoVenta === 'mayorista' ? `<div style="font-size: 11px; color: #0f766e; margin-top: 5px;">Cliente aplicado: ${idClienteActual > 0 ? escapeHtml(clienteVenta.nombre || ('ID ' + idClienteActual)) : 'Mayorista general'}</div>` : ''}
                                <div style="font-size: 11px; color: #999; margin-top: 5px;">Stock: ${esProductoUnidad(data.data) ? formatearEntero(data.data.stock) : formatearPeso(data.data.stock)} ${data.data.unidad}</div>
                                <div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #ccc;">
                                    <strong>➜ ${esUnidad ? 'Ingresá cantidad y presioná ENTER' : 'Presioná ENTER para confirmar con balanza'}</strong>
                                </div>
                            </div>
                        </div>
                    `;
                }
                if (esUnidad) {
                    modoCantidadUnidad = true;
                    articuloUnidadPendiente = data.data;
                    reemplazarCantidadEnProximoNumero = true;
                    inModoConfirmacion = false;
                    codigoEnConfirmacion = null;
                    articuloEnConfirmacion = null;
                    document.getElementById('codigoInput').value = '';
                    document.getElementById('codigoInput').style.borderColor = '#ff9800';
                    actualizarModoEntrada();
                } else {
                    modoCantidadUnidad = false;
                    articuloUnidadPendiente = null;
                    codigoEnConfirmacion = codigo;
                    articuloEnConfirmacion = data.data;
                    if (pesoManualHabilitado()) {
                        modoIngresoPesoManual = true;
                        modoIngresoGarron = false;
                        pesoManualPendienteKg = null;
                        inModoConfirmacion = false;
                        const inputCodigo = document.getElementById('codigoInput');
                        if (inputCodigo) {
                            inputCodigo.value = '';
                            inputCodigo.style.borderColor = '#f59e0b';
                        }
                        infoDiv.innerHTML += esModoTouch()
                            ? '<div style="margin-top:4px;font-size:12px;color:#b45309;font-weight:800;">Peso manual activo: ingresá kg y ENTER.</div>'
                            : '<div style="margin-top:8px;font-size:12px;color:#b45309;font-weight:800;">Modo manual activo: ingresá peso (kg) y presioná ENTER.</div>';
                    } else {
                        inModoConfirmacion = true;
                        const inputCodigo = document.getElementById('codigoInput');
                        if (inputCodigo) {
                            inputCodigo.value = '';
                        }
                        document.getElementById('codigoInput').style.borderColor = '#ff9800';
                        if (esModoTouch()) {
                            infoDiv.innerHTML += '<div style="margin-top:4px;font-size:12px;color:#0f766e;font-weight:800;">Tocá "Agregar con balanza" cuando esté estable. Manual: botón "Peso manual".</div>';
                        } else {
                            infoDiv.innerHTML += '<div style="margin-top:6px;font-size:12px;color:#b45309;font-weight:800;">Para peso manual: presioná F6 (o ++*) y validá clave admin.</div>';
                        }
                    }
                    renderBotonConfirmarPesoTouch();
                    actualizarModoEntrada();
                }
            } else {
                infoDiv.className = 'articulo-info articulo-error';
                infoDiv.innerHTML = '❌ Código no encontrado';
                modoCantidadUnidad = false;
                articuloUnidadPendiente = null;
                inModoConfirmacion = false;
                articuloEnConfirmacion = null;
                renderBotonConfirmarPesoTouch();
            }
        } catch (e) {
            infoDiv.className = 'articulo-info articulo-error';
            infoDiv.innerHTML = '⚠️ Error de conexión';
            modoCantidadUnidad = false;
            articuloUnidadPendiente = null;
            inModoConfirmacion = false;
            articuloEnConfirmacion = null;
            renderBotonConfirmarPesoTouch();
        } finally {
            buscandoArticulo = false;
        }
    }
    
    // ============== CONFIRMACIÓN ==============
    async function confirmarArticulo() {
        if (confirmandoArticulo) {
            return;
        }

        // Si no estamos en confirmación, no hacer nada
        if (!inModoConfirmacion || !codigoEnConfirmacion) {
            return;
        }
        
        if (!vendedorActivo) {
            swalError('Ingresá código de vendedor');
            return;
        }

        confirmandoArticulo = true;
        try {
            let data = null;
            const ahora = Date.now();

            if (ultimoPesoEstableLeido && (ahora - ultimoPesoEstableTimestamp) < 10000) {
                data = { success: true, data: ultimoPesoEstableLeido };
            } else if (ultimoPesoLeido && (ahora - ultimoPesoTimestamp) < 5000) {
                data = { success: true, data: ultimoPesoLeido };
            } else {
                data = await fetchJsonConTimeout(`api_caja.php?action=peso&balanza=${balanzaNumero}&no_remote_fallback=1`, {}, 1200);
            }
            
            if (!data || !data.success || !data.data) {
                swalError('Error al leer balanza');
                return;
            }
            
            if (!data.data.estable) {
                swalError('La balanza debe estar ESTABLE');
                return;
            }

            ultimoPesoEstableLeido = data.data;
            ultimoPesoEstableTimestamp = Date.now();
            
            if (data.data.peso_neto_kg <= 0) {
                swalError('Colocá artículo en la balanza');
                return;
            }
            
            await agregarAlCarrito(codigoEnConfirmacion, vendedorActivo, data.data.peso_neto_kg, '', false, {
                nombreProducto: articuloEnConfirmacion && articuloEnConfirmacion.nombre ? articuloEnConfirmacion.nombre : ''
            });
            
            // Resetear confirmación y caché de peso anterior para evitar arrastre
            inModoConfirmacion = false;
            codigoEnConfirmacion = null;
            articuloEnConfirmacion = null;
            ultimoPesoEstableLeido = null;
            ultimoPesoEstableTimestamp = 0;
            ultimoPesoLeido = null;
            ultimoPesoTimestamp = 0;
            renderBotonConfirmarPesoTouch();
        } catch (e) {
            swalError('Error al leer balanza');
        } finally {
            confirmandoArticulo = false;
        }
    }
    
    async function agregarAlCarrito(codigo, vendedor, peso, loteGarron = '', consumoAutorizacionManual = false, opciones = {}) {
        try {
            const loteLimpio = normalizarTextoGarron(loteGarron);
            const nombreProductoDisplay = String(opciones && opciones.nombreProducto ? opciones.nombreProducto : '').trim();
            const data = await fetchJsonConTimeout('api_caja.php?action=agregar_carrito', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    codigo,
                    vendedor,
                    codigo_vendedor: vendedorCodigoActivo,
                    peso,
                    lote_garron: loteLimpio,
                    id_cliente: Number(clienteVenta && clienteVenta.id_cliente || 0) || 0,
                    nombre_cliente: String(clienteVenta && clienteVenta.nombre || '')
                })
            }, 5200);
            
            if (data.success) {
                // Mostrar notificación visual con sonido
                swalSuccess('Producto agregado');
                reproducirSonido();
                displayCliente.productoAgregado(nombreProductoDisplay);

                if (consumoAutorizacionManual) {
                    if (manualAuth) {
                        manualAuth.consumeOne();
                    }
                    permitePesoManualTemporal = false;
                    supervisorUnlockUntil = 0;
                }

                // Limpiar input y resetear flujo inmediatamente para evitar delay percibido
                resetFlujoManualSecuencial();
                limpiarCodigo();

                if (data.data && data.data.carrito) {
                    carrito = data.data.carrito.items || [];
                    mostrarCarrito(carrito);
                } else {
                    await actualizarCarrito();
                }
            } else {
                swalError(data.error || 'Error al agregar');
            }
        } catch (e) {
            swalError('Error de conexión');
        }
    }
    
    function mostrarNotificacion(mensaje) {
        // Crear contenedor si no existe
        let container = document.getElementById('toastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toastContainer';
            document.body.appendChild(container);
        }
        
        // Crear toast
        const toast = document.createElement('div');
        toast.className = 'toast-notification';
        toast.textContent = mensaje;
        container.appendChild(toast);
        
        // Eliminar después de 3 segundos
        setTimeout(() => {
            toast.remove();
        }, 3000);
    }
    
    function reproducirSonido() {
        // Crear sonido simple con Web Audio API (beep)
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const now = audioContext.currentTime;
            
            // Nota: DO (261.63 Hz)
            const osc = audioContext.createOscillator();
            const gain = audioContext.createGain();
            
            osc.connect(gain);
            gain.connect(audioContext.destination);
            
            osc.frequency.value = 800;  // Frecuencia aguda
            osc.type = 'sine';
            
            gain.gain.setValueAtTime(0.3, now);
            gain.gain.exponentialRampToValueAtTime(0.01, now + 0.1);
            
            osc.start(now);
            osc.stop(now + 0.1);
        } catch (e) {
            console.log('Audio no disponible');
        }
    }
    // ============== CARRITO ==============
    // Mostrar carrito localmente
    function mostrarCarrito(items) {
        const vacio = document.getElementById('carritoVacio');
        const contenido = document.getElementById('carritoContenido');
        carritoSnapshot = construirSnapshotCarrito(items);
        carrito = Array.isArray(items) ? items : [];
        actualizarLayoutNeoExpandido();

        if (vendedorCodigoActivo) {
            vendedoresEstado[vendedorCodigoActivo] = {
                itemsActivos: Array.isArray(items) ? items.length : 0,
                ultimaFecha: new Date(),
                ultimoUsoTexto: 'Recién actualizado'
            };
        }
        
        if (!items || items.length === 0) {
            renderResumenCompactoCarrito([], 0, 0, 0);
            renderCarritoNeoModal([]);
            vacio.style.display = 'flex';
            contenido.style.display = 'none';
            if (vendedorActivo) _emitirDisplay({ type: 'vendedor', nombre: vendedorActivo, codigo: vendedorCodigoActivo || '' });
            return;
        }
        
        vacio.style.display = 'none';
        contenido.style.display = 'flex';
        
        const itemsDiv = document.getElementById('carritoItems');
        itemsDiv.innerHTML = '';
        
        let cantidadTotalKg = 0;
        let cantidadTotalUnidades = 0;
        let totalPrecio = 0;
        
        items.forEach((item, idx) => {
            const div = document.createElement('div');
            div.className = 'carrito-item';
            
            const unidad = String(item.unidad || 'KG').toUpperCase();
            const esUnidad = unidad === 'UN' || unidad === 'U' || unidad === 'UND' || unidad === 'UNIDAD';
            const cantidad = numeroSeguro(item.cantidad);
            const precioUnitario = numeroSeguro(item.precio || item.precio_unitario || 0);
            const subtotal = numeroSeguro(item.subtotal);
            const cantidadTexto = esUnidad ? `${formatearEntero(cantidad)} ${unidad}` : `${formatearPeso(cantidad)} ${unidad}`;
            const iconoItem = esUnidad ? '◫' : '⚖';
            const tipoLabel = esUnidad ? 'Por unidad' : 'Por peso';
            
            div.innerHTML = `
                <div class="item-icono">${iconoItem}</div>
                <div class="item-detalles">
                    <div class="item-codigo">#${idx + 1} · ${item.codigo_producto || item.codigo}</div>
                    <div class="item-nombre">${item.nombre}</div>
                    <div class="item-cantidad">${cantidadTexto}</div>
                    <div class="item-meta">
                        <span class="item-chip">${tipoLabel}</span>
                        <span class="item-chip">$${formatearMoneda(precioUnitario)} / ${unidad}</span>
                    </div>
                </div>
                <div class="item-valores">
                    <div class="item-precio">$${formatearMoneda(subtotal)}</div>
                    <div class="item-subtexto">subtotal</div>
                </div>
                <button class="item-remove" onclick="removerDelCarrito(${idx}); event.stopPropagation();" title="Eliminar item">×</button>
            `;
            itemsDiv.appendChild(div);
            
            if (esUnidad) {
                cantidadTotalUnidades += Math.round(cantidad);
            } else {
                cantidadTotalKg += cantidad;
            }
            totalPrecio += subtotal;
        });
        
        document.getElementById('cantArticulos').textContent = formatearEntero(items.length);
        document.getElementById('cantKg').textContent = formatearPeso(cantidadTotalKg);
        document.getElementById('cantUnidades').textContent = formatearEntero(cantidadTotalUnidades);
        document.getElementById('totalPrecio').textContent = formatearMoneda(totalPrecio);
        _emitirDisplay({
            type: 'carrito',
            vendedor: vendedorActivo || '',
            items: items.map(function(it) {
                return {
                    nombre: it.nombre || '',
                    cantidad: it.cantidad || 0,
                    unidad: it.unidad || 'KG',
                    precio: it.precio || it.precio_unitario || 0,
                    subtotal: it.subtotal || 0
                };
            }),
            total: totalPrecio,
            kg: cantidadTotalKg,
            unidades: cantidadTotalUnidades,
            articulos: items.length
        });
        renderCarritoNeoModal(items);
        renderResumenCompactoCarrito(items, cantidadTotalKg, cantidadTotalUnidades, totalPrecio);
        displayCliente.total(totalPrecio);
    }
    
    // Obtener carrito del servidor
    async function actualizarCarrito() {
        if (!vendedorCodigoActivo) {
            carrito = [];
            mostrarCarrito(carrito);
            return;
        }

        try {
            const response = await fetch('api_caja.php?action=obtener_carrito&codigo_vendedor=' + encodeURIComponent(vendedorCodigoActivo));
            const data = await response.json();
            
            if (data.success && data.data) {
                const items = data.data.items || [];
                const nuevoSnapshot = construirSnapshotCarrito(items);
                if (nuevoSnapshot === carritoSnapshot) {
                    return;
                }
                carrito = items;
                carritoSnapshot = nuevoSnapshot;
                mostrarCarrito(carrito);
            }
        } catch (e) {
            console.error('Error actualizando carrito:', e);
        }
    }
    
    // Actualizar carrito cada 1 segundo (para sincronizar con otros vendors)
    async function iniciarSincronizacionCarrito() {
        if (timerCarrito) {
            clearInterval(timerCarrito);
        }
        timerCarrito = setInterval(() => {
            actualizarCarrito();
        }, intervaloCarrito);
    }
    
    // Legacy: para compatibilidad
    async function actualizarCarritoAsync() {
        await actualizarCarrito();
    }
    
    // ============== REMOVER DEL CARRITO ==============
    async function removerDelCarrito(index) {
        try {
            const response = await fetch('api_caja.php?action=remover_carrito&index=' + index + '&codigo_vendedor=' + encodeURIComponent(vendedorCodigoActivo || ''), {
                method: 'GET'
            });
            
            const data = await response.json();
            if (data.success) {
                swalSuccess('Item anulado');
                await actualizarCarrito();
                return true;
            } else {
                swalError(data.error || 'Error al anular');
                return false;
            }
        } catch (e) {
            swalError('Error de conexión');
            return false;
        }
    }
    
    async function finalizarVenta() {
        if (carrito.length === 0) {
            swalError('Carrito vacío');
            return;
        }
        
        if (!vendedorActivo) {
            swalError('Ingresá código de vendedor primero');
            return;
        }
        
        try {
            const itemsTicketCierre = (Array.isArray(carrito) ? carrito : []).map(function (item) {
                return {
                    codigo: item && (item.codigo_producto || item.codigo || ''),
                    nombre: item && (item.nombre || ''),
                    cantidad: numeroSeguro(item && item.cantidad),
                    unidad: String(item && item.unidad ? item.unidad : 'KG').toUpperCase(),
                    subtotal: numeroSeguro(item && item.subtotal),
                };
            });
            const totalCarritoCierre = (Array.isArray(carrito) ? carrito : []).reduce((acc, item) => acc + numeroSeguro(item && item.subtotal), 0);
            const resumenCierre = (Array.isArray(carrito) ? carrito : []).reduce((acc, item) => {
                const unidad = String((item && item.unidad) || 'KG').toUpperCase();
                const esUnidad = unidad === 'UN' || unidad === 'U' || unidad === 'UND' || unidad === 'UNIDAD';
                const cantidad = numeroSeguro(item && item.cantidad);
                acc.articulos += 1;
                if (esUnidad) {
                    acc.unidades += Math.round(cantidad);
                } else {
                    acc.kg += cantidad;
                }
                return acc;
            }, { articulos: 0, kg: 0, unidades: 0 });
            const response = await fetch('api_caja.php?action=finalizar_venta', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ vendedor: vendedorActivo, codigo_vendedor: vendedorCodigoActivo })
            });
            
            const data = await response.json();
            
            if (data.success) {
                const numeroVenta = (data.data && data.data.numero_venta) ? Number(data.data.numero_venta) : 0;
                const ventaId = (data.data && data.data.venta_id) ? data.data.venta_id : (data.venta_id || '-');
                const etiquetaVenta = numeroVenta > 0 ? `N° ${numeroVenta}` : ventaId;
                const stockTexto = resumenStockDescontadoTexto(data?.data?.stock_descontado || []);
                const ticketCodigo = String((data && data.data && data.data.ticket_codigo) ? data.data.ticket_codigo : ventaId);
                const textoBase = stockTexto ? `${etiquetaVenta} | ${stockTexto}` : etiquetaVenta;
                const textoFinal = `${textoBase}<br>Ticket: <strong>${ticketCodigo}</strong>`;
                _emitirDisplay({
                    type: 'venta_cerrada',
                    total: totalCarritoCierre,
                    vendedor: vendedorActivo || '',
                    numeroCompra: numeroVenta > 0 ? numeroVenta : ventaId,
                    articulos: resumenCierre.articulos,
                    kg: resumenCierre.kg,
                    unidades: resumenCierre.unidades,
                });
                displayCliente.ventaCerrada(totalCarritoCierre);
                imprimirTicketCobroCliente({
                    ticket_codigo: ticketCodigo,
                    ticket_barcode_url: (data && data.data && data.data.ticket_barcode_url) ? data.data.ticket_barcode_url : '',
                    numero_venta: numeroVenta,
                    total: totalCarritoCierre,
                    modo_venta: (data && data.data && data.data.modo_venta) ? data.data.modo_venta : modoVenta,
                    vendedor_cierre: vendedorActivo || '',
                    items: itemsTicketCierre
                });
                try {
                    const bridgePayload = {
                        type: 'balmanz:venta_finalizada',
                        payload: {
                            venta_id: ventaId,
                            numero_venta: numeroVenta,
                            ticket_codigo: ticketCodigo,
                            total: totalCarritoCierre,
                            vendedor: vendedorActivo || '',
                            codigo_vendedor: vendedorCodigoActivo || '',
                            modo_venta: (data && data.data && data.data.modo_venta) ? data.data.modo_venta : modoVenta,
                        }
                    };
                    if (window.parent && window.parent !== window) {
                        window.parent.postMessage(bridgePayload, '*');
                    }
                    if (window.opener && !window.opener.closed) {
                        window.opener.postMessage(bridgePayload, '*');
                    }
                } catch (bridgeError) {
                }
                await swalVentaFinalizada('✓ Venta cerrada', textoFinal);
                await limpiarClienteVentaSeleccionado({ forzar: true, notificar: false });
                carrito = [];
                actualizarCarrito();
                limpiarVendedorActivo();
            } else {
                swalError(data.error || 'Error al finalizar');
            }
        } catch (e) {
            swalError('Error de conexión');
        }
    }
    
    async function cancelarVenta() {
        if (!vendedorActivo) {
            swalError('Ingresá código de vendedor primero');
            return;
        }
        
        if (await swalConfirmarCancelar()) {
            try {
                const response = await fetch('api_caja.php?action=cancelar_venta', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ vendedor: vendedorActivo, codigo_vendedor: vendedorCodigoActivo })
                });
                const data = await response.json();
                if (!data.success) {
                    swalError(data.error || 'No se pudo cancelar carrito');
                    return;
                }

                await limpiarClienteVentaSeleccionado({ forzar: true, notificar: false });
                carrito = [];
                await actualizarCarrito();
                limpiarCodigo();
                displayCliente.cancelada();
                _emitirDisplay({ type: 'cancelada', vendedor: vendedorActivo || '' });
                swalSuccess('Carrito cancelado');
            } catch (e) {
                swalError('Error de conexión');
            }
        }
    }

    // ============================================================
    // DISPLAY CLIENTE - envío al display de 8 dígitos LED8
    // ============================================================
    const displayCliente = (function () {
        const PUERTO = (window.BALMANZ_BOOT && window.BALMANZ_BOOT.displayPuerto) || 'COM1';
        const BAUD   = (window.BALMANZ_BOOT && window.BALMANZ_BOOT.displayBaud)   || 2400;
        const ANCHO  = 8;
        const CFG_IN = (window.BALMANZ_BOOT && window.BALMANZ_BOOT.displayConfig) || {};
        const CFG = {
            habilitado: !BALMANZ_LOW_RESOURCE_MODE && Number(CFG_IN.habilitado) !== 0,
            mostrarPesoEstable: Number(CFG_IN.mostrarPesoEstable) !== 0,
            mostrarTotalCarrito: Number(CFG_IN.mostrarTotalCarrito) !== 0,
            mostrarProductoAgregado: Number(CFG_IN.mostrarProductoAgregado) !== 0,
            mostrarTotalCierre: Number(CFG_IN.mostrarTotalCierre) !== 0,
            textoBienvenida: String(CFG_IN.textoBienvenida || 'BALMANZ'),
            textoGracias: String(CFG_IN.textoGracias || 'GRACIAS'),
            textoCancelado: String(CFG_IN.textoCancelado || 'CANCELA'),
            msProducto: Math.max(200, Number(CFG_IN.msProducto) || 1400),
            msCierre: Math.max(300, Number(CFG_IN.msCierre) || 2800)
        };

        let holdUntil = 0;
        let timerSecuencia = null;

        function _toHex(str) {
            const out = [];
            for (let i = 0; i < str.length; i++) {
                out.push(str.charCodeAt(i).toString(16).padStart(2, '0').toUpperCase());
            }
            return out.join(' ');
        }

        function _normalizar8(str) {
            // Sustitucion para display 7 segmentos: caracteres sin representacion fisica
            // M y W son imposibles (necesitan 5-6 trazos verticales)
            // K, X no tienen analog en 7-seg; Z se convierte en 2 (estandar)
            const SEG7 = {
                'M': 'n',  // mejor aproximacion de 1 char para M en 7-seg
                'N': 'n',  // n minuscula se reconoce mejor
                'W': 'U',  // V/W → U es lo mas cercano
                'V': 'U',
                'Z': '2',  // Z en 7-seg = 2 (es el estandar)
                'K': ' ',  // K necesita diagonales, no existe en 7-seg
                'X': ' ',  // igual
                'T': 't',  // t minuscula se ve mejor en muchos displays
                // R se deja como R mayuscula — r minuscula en este display sale como Y
            };
            str = String(str || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toUpperCase();
            str = str.replace(/[^A-Z0-9 .\-,$\/_]/g, ' ');
            str = Array.from(str).map(function(c) { return SEG7[c] !== undefined ? SEG7[c] : c; }).join('');
            if (str.length > ANCHO) str = str.slice(0, ANCHO);
            else str = str.padEnd(ANCHO, ' ');
            return str;
        }

        function _textoMoneda(precio) {
            const n = Number(precio) || 0;
            let s = '$' + n.toFixed(2);
            if (s.length > ANCHO) s = '$' + Math.round(n).toString();
            if (s.length > ANCHO) s = s.slice(s.length - ANCHO);
            return s;
        }

        function _enviar(hex) {
            if (!CFG.habilitado) return;
            fetch('api_caja.php?action=debug_puerto', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    puerto: PUERTO,
                    baudrate: BAUD,
                    timeout_ms: 90,
                    data_bits: 8,
                    parity: 'none',
                    stop_bits: '1',
                    handshake: 'none',
                    dtr_enable: false,
                    rts_enable: false,
                    pre_send_delay_ms: 0,
                    inter_byte_delay_ms: 0,
                    repeat_count: 1,
                    repeat_delay_ms: 0,
                    send_hex: hex
                })
            }).catch(function () { /* silencioso, no rompe la caja */ });
        }

        function texto(str) {
            if (!CFG.habilitado) return;
            _enviar(_toHex(_normalizar8(str)));
        }

        function _bloquear(ms) {
            holdUntil = Date.now() + Math.max(0, Number(ms) || 0);
        }

        function _estaBloqueado() {
            return Date.now() < holdUntil;
        }

        function _cancelarSecuencia() {
            if (timerSecuencia) {
                clearTimeout(timerSecuencia);
                timerSecuencia = null;
            }
        }

        function _secuencia(pasos, lockMs) {
            if (!CFG.habilitado) return;
            _cancelarSecuencia();
            _bloquear(lockMs);

            const lista = Array.isArray(pasos) ? pasos.filter((p) => p && p.texto) : [];
            if (!lista.length) return;

            let idx = 0;
            const avanzar = function () {
                const paso = lista[idx];
                if (!paso) return;
                texto(paso.texto);
                idx += 1;
                if (idx >= lista.length) return;
                const espera = Math.max(150, Number(paso.ms) || 300);
                timerSecuencia = setTimeout(avanzar, espera);
            };

            avanzar();
        }

        function total(precio) {
            if (!CFG.mostrarTotalCarrito || _estaBloqueado()) return;
            texto(_textoMoneda(precio));
        }

        const _BIENVENIDA_INTERVALO_MS = 5000;

        function bienvenida() {
            _secuencia([{ texto: CFG.textoBienvenida, ms: _BIENVENIDA_INTERVALO_MS }], _BIENVENIDA_INTERVALO_MS);
        }

        function modoEspera() {
            // Solo envía si no hay otra secuencia en curso para no saturar el COM
            if (_estaBloqueado()) return;
            _secuencia([{ texto: CFG.textoBienvenida, ms: _BIENVENIDA_INTERVALO_MS }], _BIENVENIDA_INTERVALO_MS);
        }

        function gracias() {
            _secuencia([{ texto: CFG.textoGracias, ms: CFG.msCierre }], CFG.msCierre);
        }

        function cancelada() {
            const pasos = [
                { texto: CFG.textoCancelado, ms: CFG.msCierre },
                { texto: CFG.textoBienvenida, ms: 300 }
            ];
            _secuencia(pasos, CFG.msCierre + 300);
        }

        function productoAgregado(nombreProducto) {
            if (!CFG.mostrarProductoAgregado) return;
            const nombre = String(nombreProducto || '').trim();
            if (!nombre) return;
            _secuencia([{ texto: nombre, ms: CFG.msProducto }], CFG.msProducto);
        }

        function ventaCerrada(totalVenta) {
            const pasos = [{ texto: CFG.textoGracias, ms: CFG.msCierre }];
            if (CFG.mostrarTotalCierre) {
                pasos.push({ texto: _textoMoneda(totalVenta), ms: Math.max(450, Math.round(CFG.msCierre * 0.75)) });
            }
            pasos.push({ texto: CFG.textoBienvenida, ms: 300 });
            const bloqueo = pasos.reduce((acc, p) => acc + Math.max(150, Number(p.ms) || 300), 0);
            _secuencia(pasos, bloqueo);
        }

        function peso(kg) {
            if (!CFG.mostrarPesoEstable || _estaBloqueado()) return;
            const n = Number(kg) || 0;
            let s = n.toFixed(3) + 'KG';
            if (s.length > ANCHO) s = n.toFixed(2) + 'K';
            if (s.length > ANCHO) s = n.toFixed(1) + 'K';
            texto(s);
        }

        return { texto, total, bienvenida, modoEspera, gracias, cancelada, productoAgregado, ventaCerrada, peso };
    })();
