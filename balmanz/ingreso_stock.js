/**
 * ingreso_stock.js
 * UI original de ingreso_stock con flujo carrito/lote.
 */
'use strict';

(function () {
    let loteActual = null;
    let itemsLote = [];
    let productoPendiente = null;
    let estado = 'escaneo';
    let actualizandoPeso = false;
    let pesoActual = 0;
    let ultimosPesosPorBalanza = {};
    let ultimosPesosTsPorBalanza = {};
    let ultimoPesoTimestamp = 0;
    let primerIntentoPesoTimestamp = 0;
    /** Tras cargar un KG: hay que llevar la balanza a cero antes de pesar de nuevo. */
    let esperandoCeroBalanza = false;
    let ultimoPesoCargadoKg = null;
    const BALANZA_CERO_TOL_KG = 0.0005;
    const BALANZA_MISMO_PESO_TOL_KG = 0.001;
    const BALANZA_ERROR_TIMEOUT_MS = 2500;
    let comboNumericoBuffer = [];
    let comboNumericoLastTs = 0;
    let neoModalTipo = '';
    let productosModalIngreso = [];
    let productoModalIngresoCursor = -1;
    let timerBusquedaProductosModal = null;
    let productosModalAjaxController = null;
    let agregandoItem = false;
    let productosAccesoDirecto = [];
    const unidadProductoPorCodigo = new Map();
    const unidadProductoPorId = new Map();
    let configAtajosTodosProductos = [];
    let configAtajosSeleccionados = new Set();

    const BOOT = window.INGRESO_STOCK_BOOT || {};
    const balanzasDisponibles = Array.isArray(BOOT.balanzasDisponibles)
        ? BOOT.balanzasDisponibles
            .map((n) => Number(n))
            .filter((n) => Number.isInteger(n) && n > 0)
        : [];
    if (!balanzasDisponibles.length) {
        balanzasDisponibles.push(1);
    }
    let balanzaNumero = Number(BOOT.balanzaNumero) > 0 ? Number(BOOT.balanzaNumero) : 1;
    if (!balanzasDisponibles.includes(balanzaNumero)) {
        balanzaNumero = balanzasDisponibles[0];
    }
    const modoVentaBoot = BOOT.modoVenta === 'mayorista' ? 'mayorista' : 'minorista';
    const modoVentaAlternativo = modoVentaBoot === 'mayorista' ? 'minorista' : 'mayorista';
    const pcIdBoot = String(BOOT.pcId || '');
    const idUsuarioBoot = Number(BOOT.idUsuario) || 1;
    const claveSupervisorIngreso = String(BOOT.claveSupervisorIngreso || '');
    const supervisorUnlockDurationMs = 60 * 1000;
    const COMBO_SUPERVISOR = ['+', '+', '*'];
    const COMBO_TIMEOUT_MS = 1800;
    const ULTIMO_TICKET_LOTE_STORAGE_KEY = 'balmanz_ultimo_ticket_lote';
    const pesoManualShared = window.BalmanzPesoManualShared || null;
    const comboTracker = (pesoManualShared && typeof pesoManualShared.createComboTracker === 'function')
        ? pesoManualShared.createComboTracker(COMBO_TIMEOUT_MS, COMBO_SUPERVISOR)
        : null;
    const manualAuth = (pesoManualShared && typeof pesoManualShared.createManualAuthManager === 'function')
        ? pesoManualShared.createManualAuthManager({ defaultAllowed: false, oneShot: true, durationMs: supervisorUnlockDurationMs })
        : null;

    function renderBalanzaNumero() {
        const label = document.getElementById('weightLabel') || document.querySelector('.weight-label');
        if (label) {
            label.textContent = `BALANZA #${balanzaNumero}`;
        }

        balanzasDisponibles.forEach((n) => {
            const btn = document.getElementById('btnSelBalanza' + n);
            if (btn) btn.classList.toggle('activa', balanzaNumero === n);
        });
    }

    function setBalanzaActiva(numero) {
        const n = Number(numero);
        if (!balanzasDisponibles.includes(n)) return;
        balanzaNumero = n;
        renderBalanzaNumero();
    }

    function actualizarMiniPesos(pesosPorBalanza) {
        const miniB1 = document.getElementById('miniPesoB1');
        const miniB2 = document.getElementById('miniPesoB2');

        if (miniB1) {
            const pesoB1 = Number((pesosPorBalanza[1] && pesosPorBalanza[1].peso_neto_kg) || 0);
            miniB1.textContent = formatearPeso(pesoB1);
        }
        if (miniB2) {
            const pesoB2 = Number((pesosPorBalanza[2] && pesosPorBalanza[2].peso_neto_kg) || 0);
            miniB2.textContent = formatearPeso(pesoB2);
        }
    }

    function obtenerIdLote(lote) {
        if (!lote || typeof lote !== 'object') return 0;
        return Number(lote.idLote || lote.id_lote || lote.id || 0) || 0;
    }

    function guardarUltimoTicketLote(data) {
        try {
            localStorage.setItem(ULTIMO_TICKET_LOTE_STORAGE_KEY, JSON.stringify(data));
        } catch (_) {
            // Ignorar storage no disponible.
        }
    }

    function cargarUltimoTicketLote() {
        try {
            const raw = localStorage.getItem(ULTIMO_TICKET_LOTE_STORAGE_KEY);
            if (!raw) return null;
            const parsed = JSON.parse(raw);
            return parsed && typeof parsed === 'object' ? parsed : null;
        } catch (_) {
            return null;
        }
    }

    function normalizarItemsRespuesta(payload) {
        const data = payload && payload.data ? payload.data : payload;
        const candidatos = [
            data && data.items,
            data && data.detalle,
            payload && payload.items,
            payload && payload.detalle,
        ];

        for (let i = 0; i < candidatos.length; i += 1) {
            if (Array.isArray(candidatos[i])) {
                return candidatos[i].filter(function (item) {
                    return Number(item && item.anulado || 0) !== 1;
                });
            }
        }
        return [];
    }

    function formatearPeso(valor) {
        const num = parseFloat(valor) || 0;
        return num.toLocaleString('es-AR', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
    }

    function formatearMonedaIS(valor) {
        const n = parseFloat(valor) || 0;
        return n.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function formatearEntero(valor) {
        return Math.round(parseFloat(valor) || 0).toLocaleString('es-AR');
    }

    /** Interpreta números AR: coma decimal (y punto miles). También acepta punto decimal. */
    function parseNumeroEs(txt) {
        let s = String(txt || '').trim().replace(/\s/g, '');
        if (!s) return NaN;
        const tieneComa = s.indexOf(',') >= 0;
        const tienePunto = s.indexOf('.') >= 0;
        if (tieneComa && tienePunto) {
            s = s.replace(/\./g, '').replace(',', '.');
        } else if (tieneComa) {
            s = s.replace(',', '.');
        }
        const n = parseFloat(s);
        return Number.isFinite(n) ? n : NaN;
    }

    /** Valor editable de peso en el input (coma decimal, 3 decimales). */
    function formatoPesoInput(valor) {
        const n = parseFloat(valor) || 0;
        return n.toFixed(3).replace('.', ',');
    }

    function swalNotify(icon, title, text = '') {
        if (!window.Swal) return;
        Swal.fire({
            icon,
            title,
            text,
            toast: true,
            position: 'top-end',
            timer: 1300,
            timerProgressBar: true,
            showConfirmButton: false,
            showClass: { popup: '' },
            hideClass: { popup: '' },
        });
    }

    function swalError(msg) { swalNotify('error', 'Atención', msg); }
    function swalSuccess(msg) { swalNotify('success', msg); }

    async function solicitarClaveSupervisorPrompt(opts = {}) {
        if (!opts.forzarLocal && pesoManualShared && typeof pesoManualShared.solicitarClaveSupervisorPrompt === 'function') {
            return pesoManualShared.solicitarClaveSupervisorPrompt({
                titulo: String(opts.titulo || 'Validación de supervisor'),
                placeholder: String(opts.placeholder || 'Clave'),
                claveEsperada: String(claveSupervisorIngreso || '1234'),
                onError: swalError,
                Swal: window.Swal,
            });
        }

        const titulo = String(opts.titulo || 'Validación de supervisor');
        const placeholder = String(opts.placeholder || 'Clave');
        const claveEsperada = String(claveSupervisorIngreso || '1234');

        if (!window.Swal) {
            const clave = window.prompt('Contraseña de administrador:');
            if (clave === null) return false;
            if (String(clave) !== claveEsperada) {
                swalError('Clave incorrecta');
                return false;
            }
            return true;
        }

        const resultado = await Swal.fire({
            title: titulo,
            html: '<input id="swalClaveSupervisor" type="text" class="swal2-input" placeholder="' + escapeHtml(placeholder) + '" '
                + 'autocomplete="off" autocapitalize="off" autocorrect="off" spellcheck="false" '
                + 'name="balmanz-admin-code" aria-autocomplete="none" inputmode="numeric" readonly '
                + 'data-lpignore="true" data-1p-ignore="true" data-bwignore="true" '
                + 'data-form-type="other" '
                + 'style="-webkit-text-security: disc; text-security: disc; margin-bottom:8px;">'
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
            confirmButtonText: 'Validar',
            cancelButtonText: 'Cancelar',
            background: '#121212',
            color: '#f0f0f0',
            allowEnterKey: true,
            focusConfirm: false,
            didOpen: () => {
                const input = document.getElementById('swalClaveSupervisor');
                if (input) {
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
                }
                const buttons = document.querySelectorAll('#swalClavePad .swal-clave-btn');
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
                const input = document.getElementById('swalClaveSupervisor');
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
        return true;
    }

    async function fetchJsonConTimeout(url, options = {}, timeoutMs = 7000) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), timeoutMs);
        try {
            const response = await fetch(url, { ...options, signal: controller.signal });
            return await response.json();
        } finally {
            clearTimeout(timer);
        }
    }

    function actualizarReloj() {
        const el = document.getElementById('headerClock');
        if (!el) return;
        const ahora = new Date();
        const fecha = ahora.toLocaleDateString('es-AR', { day: '2-digit', month: '2-digit', year: 'numeric' });
        const hora = ahora.toLocaleTimeString('es-AR');
        el.textContent = `${fecha} ${hora}`;
    }

    function esUnidadKg(producto) {
        const unidad = String(producto && producto.unidad ? producto.unidad : '').toUpperCase().trim();
        return unidad === 'KG' || unidad === '';
    }

    function normalizarUnidad(unidadRaw) {
        const unidad = String(unidadRaw || '').toUpperCase().trim();
        if (!unidad) return '';
        if (unidad === 'UN' || unidad.startsWith('UN')) return 'UN';
        if (unidad === 'KG' || unidad.startsWith('KG') || unidad === 'KGS') return 'KG';
        return unidad;
    }

    function registrarUnidadProducto(producto) {
        if (!producto || typeof producto !== 'object') return;
        const unidad = normalizarUnidad(
            producto.unidad
            || producto.unidadProducto
            || producto.unidad_producto
            || producto.unidadMedida
            || producto.unidad_medida
            || producto.um
            || ''
        );
        if (!unidad) return;

        const codigo = String(
            producto.codigo
            || producto.codigoProducto
            || producto.codigo_producto
            || ''
        ).trim();
        if (codigo) unidadProductoPorCodigo.set(codigo, unidad);

        const idProducto = Number(
            producto.idProducto
            || producto.id_producto
            || producto.id
            || 0
        ) || 0;
        if (idProducto > 0) unidadProductoPorId.set(idProducto, unidad);
    }

    function puedeEditarPesoActual() {
        if (!productoPendiente || !esUnidadKg(productoPendiente)) return true;
        if (manualAuth) return manualAuth.isEnabled();
        return false;
    }

    function obtenerUnidadItemLote(item) {
        const codigo = String(item && (item.codigoProducto || item.codigo_producto || item.codigo) || '').trim();
        if (codigo && unidadProductoPorCodigo.has(codigo)) {
            return unidadProductoPorCodigo.get(codigo) || 'KG';
        }

        const idProducto = Number(item && (item.idProducto || item.id_producto || item.id) || 0) || 0;
        if (idProducto > 0 && unidadProductoPorId.has(idProducto)) {
            return unidadProductoPorId.get(idProducto) || 'KG';
        }

        const candidatos = [
            item && item.unidad,
            item && item.unidadProducto,
            item && item.unidad_producto,
            item && item.unidadMedida,
            item && item.unidad_medida,
            item && item.tipoUnidad,
            item && item.tipo_unidad,
            item && item.um,
        ];

        for (let i = 0; i < candidatos.length; i += 1) {
            const unidad = normalizarUnidad(candidatos[i]);
            if (!unidad) continue;
            if (unidad === 'UN') return 'UN';
            if (unidad === 'KG') return 'KG';
        }

        const cantidad = parseFloat(item && item.cantidad || 0);
        if (Number.isFinite(cantidad) && Math.abs(cantidad % 1) > 0) {
            return 'KG';
        }
        return 'KG';
    }

    function balanzaEnCero(peso) {
        return (parseFloat(peso) || 0) <= BALANZA_CERO_TOL_KG;
    }

    function marcarEsperaCeroTrasCarga(pesoKg) {
        esperandoCeroBalanza = true;
        ultimoPesoCargadoKg = Math.round((parseFloat(pesoKg) || 0) * 1000) / 1000;
        actualizarHintEsperaCero();
    }

    function liberarEsperaCeroBalanza() {
        if (!esperandoCeroBalanza && ultimoPesoCargadoKg == null) return;
        esperandoCeroBalanza = false;
        ultimoPesoCargadoKg = null;
        actualizarHintEsperaCero();
    }

    function actualizarHintEsperaCero() {
        const hint = document.getElementById('hintEsperaCeroBalanza');
        if (hint) {
            hint.style.display = esperandoCeroBalanza ? '' : 'none';
        }
    }

    /**
     * Bloquea confirmar KG hasta que, tras una carga, la balanza pase por cero.
     */
    function puedeConfirmarPesoBalanza(cantidadKg) {
        const cant = Math.round((parseFloat(cantidadKg) || 0) * 1000) / 1000;
        if (cant <= 0) {
            return { ok: false, msg: 'Peso inválido' };
        }
        if (esperandoCeroBalanza) {
            return {
                ok: false,
                msg: 'Sacá la mercadería de la balanza (debe volver a CERO) antes de pesar de nuevo'
            };
        }
        if (ultimoPesoCargadoKg != null && Math.abs(cant - ultimoPesoCargadoKg) < BALANZA_MISMO_PESO_TOL_KG) {
            return {
                ok: false,
                msg: 'Mismo peso que la carga anterior. Sacá la mercadería y pesá de nuevo'
            };
        }
        return { ok: true, msg: '' };
    }

    function setEstadoBalanza(clase, texto) {
        const estDiv = document.getElementById('estabilidadDisplay');
        if (!estDiv) return;
        estDiv.className = 'stability-indicator ' + clase;
        estDiv.textContent = texto;
    }

    function actualizarEstadoBalanzaSinDatos() {
        const ahora = Date.now();
        if (!primerIntentoPesoTimestamp) {
            primerIntentoPesoTimestamp = ahora;
        }

        const referencia = ultimoPesoTimestamp || primerIntentoPesoTimestamp;
        if ((ahora - referencia) >= BALANZA_ERROR_TIMEOUT_MS) {
            setEstadoBalanza('error', '⚠ ERROR BALANZA');
            return;
        }

        setEstadoBalanza('leyendo', '⏳ Leyendo...');
    }

    function aplicarPesoAlVisor(data) {
        pesoActual = parseFloat(data.peso_neto_kg ?? data.peso_kg) || 0;
        ultimoPesoTimestamp = Date.now();

        const pesoDisplay = document.getElementById('pesoDisplay');
        if (pesoDisplay) pesoDisplay.textContent = formatearPeso(pesoActual);

        const enCero = balanzaEnCero(pesoActual);
        if (enCero) {
            liberarEsperaCeroBalanza();
        }

        if (esperandoCeroBalanza && !enCero) {
            setEstadoBalanza('inestable', '⬇ SACÁ MERCADERÍA (cero)');
        } else if (data.estable || enCero) {
            setEstadoBalanza('estable', enCero ? '○ EN CERO' : '✓ ESTABLE');
        } else {
            setEstadoBalanza('inestable', '⏳ INESTABLE');
        }

        if (estado === 'confirmacion' && productoPendiente) {
            const kg = esUnidadKg(productoPendiente);
            const input = document.getElementById('codigoInput');
            const info = document.getElementById('articuloInfo');
            if (kg && !puedeEditarPesoActual()) {
                if (input) input.value = formatoPesoInput(pesoActual);
            } else if (!kg && info) {
                let extra = '';
                if (pesoActual > 0.005) {
                    const cantUn = parseFloat(input ? input.value : 1) || 1;
                    extra = `<br><span style="color:#38bdf8;font-weight:700;">⚖️ Balanza: ${formatearPeso(pesoActual)} KG (Se registrará ${cantUn} UN con ${formatearPeso(pesoActual)} KG).</span>`;
                } else {
                    extra = '<br><span style="color:#94a3b8;">Apoyá la unidad en la balanza para registrar su peso en KG.</span>';
                }
                const cbTxt = (productoPendiente.cb && String(productoPendiente.cb).trim() !== '') ? ` | CB/QR: ${escapeHtml(productoPendiente.cb)}` : '';
                info.innerHTML = `<strong>${escapeHtml(productoPendiente.nombre || 'Producto')}</strong><br>`
                    + `Código: ${escapeHtml(productoPendiente.codigo || '-')}${cbTxt} | Unidad: UN<br>`
                    + `ENTER confirma · ESC cancela${extra}`;
            }
        }
    }

    async function actualizarPeso() {
        if (actualizandoPeso) return;
        actualizandoPeso = true;
        if (!primerIntentoPesoTimestamp) {
            primerIntentoPesoTimestamp = Date.now();
        }

        try {
            const consultas = balanzasDisponibles.map(async (n) => {
                try {
                    const response = await fetch(`api_caja.php?action=peso&balanza=${n}&_=${Date.now()}`, { cache: 'no-store' });
                    const data = await response.json();
                    if (data && data.success && data.data) {
                        return { balanza: n, data: data.data };
                    }
                } catch (_) {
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

            const dataActiva = pesosPorBalanza[balanzaNumero]
                || (resultados.find((r) => r.data && r.data.estable)?.data)
                || (resultados.find((r) => r.data)?.data)
                || null;

            if (dataActiva) {
                aplicarPesoAlVisor(dataActiva);
            } else {
                actualizarEstadoBalanzaSinDatos();
            }
        } catch (_) {
            actualizarEstadoBalanzaSinDatos();
        } finally {
            actualizandoPeso = false;
        }
    }

    function setEstadoEscaneo() {
        estado = 'escaneo';
        productoPendiente = null;

        const input = document.getElementById('codigoInput');
        const label = document.getElementById('codigoLabel');
        const info = document.getElementById('articuloInfo');

        if (label) label.textContent = 'Código / Escanear CB / QR:';
        if (input) {
            input.type = 'text';
            input.placeholder = 'Código o Escanear CB/QR';
            input.value = '';
            input.inputMode = 'text';
            input.readOnly = false;
            input.focus();
        }

        if (info) {
            info.innerHTML = '';
        }
        renderAccesosProductosDirectos();
    }

    function setEstadoConfirmacion(producto) {
        estado = 'confirmacion';
        productoPendiente = producto;
        registrarUnidadProducto(producto);

        const input = document.getElementById('codigoInput');
        const label = document.getElementById('codigoLabel');
        const info = document.getElementById('articuloInfo');

        const kg = esUnidadKg(producto);
        const editable = kg ? puedeEditarPesoActual() : true;

        if (label) label.textContent = kg ? 'Peso (KG):' : 'Cantidad (UN):';

        if (input) {
            input.type = 'text';
            input.removeAttribute('step');
            input.inputMode = kg ? 'decimal' : 'numeric';
            input.placeholder = kg ? '0,000' : '1';
            input.value = kg ? formatoPesoInput(pesoActual) : '1';
            input.readOnly = kg ? !editable : false;
            input.focus();
            input.select();
        }

        if (info) {
            let extra = '';
            if (kg && !editable) {
                extra = '<br><span style="color:#fbbf24;font-weight:700;">Peso manual bloqueado. Usá botón Peso manual, F6 o ++* con clave admin.</span>';
            } else if (!kg) {
                if (pesoActual > 0.005) {
                    extra = `<br><span style="color:#38bdf8;font-weight:700;">⚖️ Balanza detectada: ${formatearPeso(pesoActual)} KG (Se registrará 1 UN con ${formatearPeso(pesoActual)} KG).</span>`;
                } else {
                    extra = '<br><span style="color:#94a3b8;">Apoyá la unidad en la balanza para registrar sus kilos exactos.</span>';
                }
            }
            const cbTxt = (producto.cb && String(producto.cb).trim() !== '') ? ` | CB/QR: ${escapeHtml(producto.cb)}` : '';
            info.innerHTML = `<strong>${escapeHtml(producto.nombre || 'Producto')}</strong><br>`
                + `Código: ${escapeHtml(producto.codigo || '-')}${cbTxt} | Unidad: ${kg ? 'KG' : 'UN'}<br>`
                + `ENTER confirma · ESC cancela${extra}`;
        }
    }

    async function solicitarClaveSupervisorParaPesoManual() {
        const ok = await solicitarClaveSupervisorPrompt({
            titulo: 'Habilitar peso manual',
            placeholder: 'Clave supervisor'
        });
        if (!ok) {
            return false;
        }

        if (manualAuth) {
            manualAuth.grant({ uses: 1 });
        }
        const input = document.getElementById('codigoInput');
        if (input) {
            input.type = 'text';
            input.inputMode = 'decimal';
            input.placeholder = '0,000';
            input.readOnly = false;
            input.value = '';
            input.focus();
            input.select();
        }

        const info = document.getElementById('articuloInfo');
        if (info) {
            info.innerHTML += '<br><span style="color:#4ade80;font-weight:700;">Peso manual habilitado para 1 carga.</span>';
        }

        swalSuccess('Peso manual habilitado (1 carga)');
        return true;
    }

    async function initLote() {
        try {
            const data = await fetchJsonConTimeout('api_caja.php?action=ingreso_lote_abrir', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    pc_id: pcIdBoot,
                    fuente_sistema: modoVentaBoot,
                    idUsuario: idUsuarioBoot,
                })
            }, 12000);

            const lote = (data && data.data && data.data.lote) || (data && data.lote) || null;
            if (!data || !data.success || !lote || !obtenerIdLote(lote)) {
                swalError('No se pudo abrir lote');
                return;
            }

            loteActual = lote;
            await recargarItemsLote();
            renderLoteHeader();
            setEstadoEscaneo();
        } catch (_) {
            swalError('Error inicializando lote');
        }
    }

    function renderLoteHeader() {
        if (!loteActual) return;
        const idLote = obtenerIdLote(loteActual);
        const totales = itemsLote.reduce(function (acc, item) {
            const cantidad = parseFloat(item && item.cantidad || 0);
            const pesoKg = parseFloat(item && (item.peso_kg || item.pesoKg) || 0);
            if (!Number.isFinite(cantidad)) return acc;
            const unidad = obtenerUnidadItemLote(item);
            if (unidad === 'KG') {
                acc.kg += cantidad;
            } else {
                acc.un += Math.round(cantidad);
                if (pesoKg > 0.005) acc.kg += pesoKg;
            }
            return acc;
        }, { kg: 0, un: 0 });
        const badgeLote = document.getElementById('badgeLoteIngreso');
        const badgeItems = document.getElementById('badgeItemsIngreso');
        const vendedorInfo = document.getElementById('vendedorActualInfo');
        const titulo = document.getElementById('carritoHeaderTitulo');

        const badgeLoteModal = document.getElementById('badgeItemsLoteModal');
        if (badgeLote) badgeLote.textContent = `Lote #${idLote}`;
        if (badgeItems) badgeItems.textContent = `${itemsLote.length} item(s) · ${formatearPeso(totales.kg)} kg · ${formatearEntero(totales.un)} un`;
        if (badgeLoteModal) badgeLoteModal.textContent = String(itemsLote.length);
        if (vendedorInfo) vendedorInfo.textContent = `Lote #${idLote} · ${itemsLote.length} item(s) · ${formatearPeso(totales.kg)} kg · ${formatearEntero(totales.un)} un · fuente ${loteActual.fuente_sistema || 'manual'}`;
        if (titulo) titulo.textContent = `Ingresos del lote #${idLote}`;
    }

    async function recargarItemsLote() {
        if (!loteActual) return;
        try {
            const idLote = obtenerIdLote(loteActual);
            const data = await fetchJsonConTimeout(`api_caja.php?action=ingreso_lote_detalle&idLote=${encodeURIComponent(idLote)}`, {}, 12000);
            if (data && data.success) {
                const nuevosItems = normalizarItemsRespuesta(data);
                if (Array.isArray(nuevosItems)) {
                    itemsLote = nuevosItems;
                }
                if (data.data && data.data.lote && obtenerIdLote(data.data.lote)) {
                    loteActual = data.data.lote;
                }
            }
        } catch (_) {
            // Mantener la vista previa actual para no "vaciar" el carrito por cortes transitorios.
        }
        renderCarrito();
    }

    function renderCarrito() {
        const vacio = document.getElementById('carritoVacio');
        const cont = document.getElementById('carritoContenido');
        const itemsEl = document.getElementById('carritoItems');
        const cantEl = document.getElementById('resumenCantidad');
        const kgEl = document.getElementById('resumenKg');
        const unEl = document.getElementById('resumenUN');

        if (!itemsEl || !vacio || !cont) return;

        if (!itemsLote.length) {
            vacio.style.display = 'flex';
            cont.style.display = 'none';
            renderLoteHeader();
            return;
        }

        vacio.style.display = 'none';
        cont.style.display = 'flex';

        // Más recientes arriba
        const itemsVista = itemsLote.slice().reverse();
        const totalItems = itemsLote.length;
        let totalKg = 0;
        let totalUn = 0;
        itemsLote.forEach(function (item) {
            const cantidad = parseFloat(item.cantidad || 0);
            const pesoKg = parseFloat(item.peso_kg || item.pesoKg || 0);
            const esKg = obtenerUnidadItemLote(item) === 'KG';
            if (esKg) {
                totalKg += cantidad;
            } else {
                totalUn += Math.round(cantidad);
                if (pesoKg > 0.005) totalKg += pesoKg;
            }
        });

        itemsEl.innerHTML = itemsVista.map(function (item, idxRev) {
            const cantidad = parseFloat(item.cantidad || 0);
            const pesoKg = parseFloat(item.peso_kg || item.pesoKg || 0);
            const esKg = obtenerUnidadItemLote(item) === 'KG';
            let cantidadTxt = '';
            if (esKg) {
                cantidadTxt = `${formatearPeso(cantidad)} KG`;
            } else if (pesoKg > 0.005) {
                cantidadTxt = `${formatearEntero(cantidad)} UN (${formatearPeso(pesoKg)} KG)`;
            } else {
                cantidadTxt = `${formatearEntero(cantidad)} UN`;
            }
            const iconoItem = esKg ? '⚖' : '◫';
            const nro = totalItems - idxRev;

            return `<div class="carrito-item">
                <button class="item-remove" title="Quitar" onclick="IS.quitarItem(${Number(item.idItem)}, ${Number(item.idLote)})">×</button>
                <div class="item-icono">${iconoItem}</div>
                <div class="item-detalles">
                    <div class="item-codigo">#${nro} · ${escapeHtml(item.codigoProducto || '-')}</div>
                    <div class="item-nombre">${escapeHtml(item.nombreProducto || '')}</div>
                    <div class="item-cantidad">${cantidadTxt}</div>
                </div>
                <div class="item-valores">
                    <div class="item-precio">${cantidadTxt}</div>
                </div>
            </div>`;
        }).join('');

        if (cantEl) cantEl.textContent = formatearEntero(itemsLote.length);
        if (kgEl) kgEl.textContent = formatearPeso(totalKg);
        if (unEl) unEl.textContent = formatearEntero(totalUn);

        renderLoteHeader();
    }

    function escapeHtml(texto) {
        return String(texto || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function construirTicketLoteData(lote, items) {
        const loteId = obtenerIdLote(lote);
        const lista = Array.isArray(items) ? items.slice() : [];
        const totales = lista.reduce(function (acc, item) {
            const cantidad = parseFloat(item && item.cantidad || 0);
            const pesoKg = parseFloat(item && (item.peso_kg || item.pesoKg) || 0);
            if (!Number.isFinite(cantidad)) return acc;
            if (obtenerUnidadItemLote(item) === 'KG') {
                acc.kg += cantidad;
            } else {
                acc.un += Math.round(cantidad);
                if (pesoKg > 0.005) acc.kg += pesoKg;
            }
            return acc;
        }, { kg: 0, un: 0 });

        return {
            ticket_codigo: 'LOTE-' + loteId + '-' + Date.now(),
            id_lote: loteId,
            fuente_sistema: String((lote && lote.fuente_sistema) || modoVentaBoot || 'manual'),
            fecha: new Date().toLocaleString('es-AR'),
            cantidad_items: lista.length,
            total_kg: totales.kg,
            total_un: totales.un,
            items: lista.map(function (item) {
                const cantidad = parseFloat(item && item.cantidad || 0) || 0;
                const pesoKg = parseFloat(item && (item.peso_kg || item.pesoKg) || 0);
                const esKg = obtenerUnidadItemLote(item) === 'KG';
                return {
                    codigo: String(item && (item.codigoProducto || item.codigo || '') || ''),
                    nombre: String(item && (item.nombreProducto || item.nombre || '') || ''),
                    cantidad: cantidad,
                    peso_kg: pesoKg,
                    unidad: esKg ? 'KG' : 'UN',
                };
            }),
        };
    }

    function imprimirTicketLote(data) {
        const payload = data && typeof data === 'object' ? data : null;
        if (!payload || !payload.ticket_codigo) return;
        guardarUltimoTicketLote(payload);

        fetch('api_caja.php?action=imprimir_ticket_lote', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload),
        }).then(r => r.json()).then(json => {
            if (!json || !json.success) {
                const msg = (json && json.error) ? json.error : 'Sin respuesta del servidor';
                swalError('Error al imprimir ticket de lote: ' + msg);
            }
        }).catch(err => {
            swalError('Error al imprimir ticket de lote: ' + (err && err.message ? err.message : String(err)));
        });
    }

    function reimprimirUltimoTicketLote() {
        const data = cargarUltimoTicketLote();
        if (!data) {
            swalError('No hay ticket de lote para reimprimir');
            return;
        }
        imprimirTicketLote(data);
        swalSuccess('Reimprimiendo ticket de lote');
    }

    function renderAccesosProductosDirectos() {
        const contenedor = document.getElementById('accesosProductosDirectos');
        if (!contenedor) return;

        if (!Array.isArray(productosAccesoDirecto) || !productosAccesoDirecto.length) {
            contenedor.innerHTML = '<div class="neo-inline-empty">Sin atajos configurados. Tocá ⚙ Configurar para agregar.</div>';
            return;
        }

        contenedor.innerHTML = productosAccesoDirecto.map(function (p) {
            const codigoRaw = String((p && p.codigo) ? p.codigo : '');
            const codigo = codigoRaw.replace(/'/g, "\\'");
            const nombre = escapeHtml(String((p && p.nombre) ? p.nombre : (codigoRaw || 'Producto')));
            const codigoTxt = escapeHtml(codigoRaw || '-');
            const precio = (p && p.precio) ? formatearMonedaIS(p.precio) : '0,00';
            return `
                <button type="button" class="neo-inline-prod-btn" onclick="IS.seleccionarProductoDirecto('${codigo}')">
                    <span class="neo-inline-prod-nombre">${nombre}</span>
                    <span class="neo-inline-prod-codigo">Art. ${codigoTxt}</span>
                    <span class="neo-inline-prod-precio">$${precio}</span>
                </button>`;
        }).join('');
    }

    async function cargarProductosAccesoDirecto() {
        try {
            const response = await fetch('api_caja.php?action=productos_acceso_directo&modo=' + encodeURIComponent(modoVentaBoot));
            const data = await response.json();
            productosAccesoDirecto = (data && data.success && Array.isArray(data.data)) ? data.data : [];
            productosAccesoDirecto.forEach(registrarUnidadProducto);

            if (!productosAccesoDirecto.length) {
                const responseAlt = await fetch('api_caja.php?action=productos_acceso_directo&modo=' + encodeURIComponent(modoVentaAlternativo));
                const dataAlt = await responseAlt.json();
                productosAccesoDirecto = (dataAlt && dataAlt.success && Array.isArray(dataAlt.data)) ? dataAlt.data : [];
                productosAccesoDirecto.forEach(registrarUnidadProducto);
            }
        } catch (_) {
            productosAccesoDirecto = [];
        }
        renderAccesosProductosDirectos();
    }

    async function seleccionarProductoDirecto(codigo) {
        const codigoLimpio = String(codigo || '').trim();
        if (!codigoLimpio) return;
        const input = document.getElementById('codigoInput');
        if (input) input.value = codigoLimpio;
        await buscarProductoPorCodigo(codigoLimpio);
    }

    async function abrirConfigAtajosIngreso() {
        configAtajosTodosProductos = [];
        configAtajosSeleccionados = new Set();

        try {
            const [resProductos, resConfig] = await Promise.all([
                fetch('api_caja.php?action=buscar_productos_config_atajos&query=&limit=2000&modo=' + encodeURIComponent(modoVentaBoot)),
                fetch('api_caja.php?action=obtener_productos_acceso_directo_config')
            ]);
            const [dataProductos, dataConfig] = await Promise.all([resProductos.json(), resConfig.json()]);

            configAtajosTodosProductos = (dataProductos.success && Array.isArray(dataProductos.data)) ? dataProductos.data : [];

            let codigosGuardados = [];
            if (dataConfig.success) {
                const d = dataConfig.data;
                if (Array.isArray(d)) {
                    codigosGuardados = d;
                } else if (d && typeof d === 'object') {
                    const listaMinorista = Array.isArray(d.minorista) ? d.minorista : [];
                    const listaMayorista = Array.isArray(d.mayorista) ? d.mayorista : [];
                    codigosGuardados = Array.from(new Set([].concat(listaMinorista, listaMayorista)));
                }
            }
            configAtajosSeleccionados = new Set(codigosGuardados);
        } catch (_) {}

        await Swal.fire({
            title: null,
            html: `
                <div class="neo-config-atajos-header" style="text-align:left;">
                    <div class="neo-config-atajos-titulo">Elegí los productos de acceso directo</div>
                    <input type="text" id="isConfigAtajosInput" class="neo-modal-input"
                        placeholder="Buscar producto por nombre o código..."
                        inputmode="search" style="margin-top:8px;"
                        oninput="IS._filtrarConfigAtajosIngreso()" />
                </div>
                <div class="neo-modal-grid neo-config-atajos-grid" id="isConfigAtajosGrid"
                    style="max-height:55vh;overflow-y:auto;margin:10px 0;">
                </div>
                <div class="neo-config-atajos-footer">
                    <span class="neo-config-atajos-contador" id="isConfigAtajosContador">0 seleccionados</span>
                    <button type="button" class="neo-modal-btn" onclick="IS._guardarConfigAtajosIngreso()">Guardar</button>
                    <button type="button" class="neo-modal-btn secundario" onclick="Swal.close()">Cancelar</button>
                </div>`,
            showConfirmButton: false,
            showCancelButton: false,
            width: 'min(90vw, 860px)',
            padding: '16px',
            background: '#fff',
            didOpen: () => {
                _renderConfigAtajosPickerIngreso();
            }
        });
    }

    function _filtrarConfigAtajosIngreso() {
        _renderConfigAtajosPickerIngreso();
    }

    function _renderConfigAtajosPickerIngreso() {
        const grid = document.getElementById('isConfigAtajosGrid');
        const contador = document.getElementById('isConfigAtajosContador');
        if (!grid) return;

        const filtro = String((document.getElementById('isConfigAtajosInput') || {}).value || '').toLowerCase().trim();
        const lista = filtro
            ? configAtajosTodosProductos.filter(p =>
                String(p.nombre || '').toLowerCase().includes(filtro) ||
                String(p.codigo || '').toLowerCase().includes(filtro))
            : configAtajosTodosProductos;

        if (!lista.length) {
            grid.innerHTML = '<div class="neo-modal-empty">No se encontraron productos.</div>';
            if (contador) contador.textContent = `${configAtajosSeleccionados.size} seleccionados`;
            return;
        }

        grid.innerHTML = lista.map(function (p) {
            const sel = configAtajosSeleccionados.has(String(p.codigo || ''));
            const codigo = String(p.codigo || '').replace(/'/g, "\\'");
            return `
                <button type="button" class="neo-config-atajo-card ${sel ? 'seleccionado' : ''}"
                    onclick="IS._toggleConfigAtajoIngreso('${codigo}')">
                    <span class="neo-config-atajo-nombre">${p.nombre || p.codigo}</span>
                    <span class="neo-config-atajo-codigo">Código: ${p.codigo}</span>
                </button>`;
        }).join('');

        if (contador) contador.textContent = `${configAtajosSeleccionados.size} seleccionados`;
    }

    function _toggleConfigAtajoIngreso(codigo) {
        const c = String(codigo || '');
        if (configAtajosSeleccionados.has(c)) {
            configAtajosSeleccionados.delete(c);
        } else {
            configAtajosSeleccionados.add(c);
        }
        _renderConfigAtajosPickerIngreso();
    }

    async function _guardarConfigAtajosIngreso() {
        const codigos = Array.from(configAtajosSeleccionados);
        try {
            const [resMinorista, resMayorista] = await Promise.all([
                fetch('api_caja.php?action=guardar_productos_acceso_directo', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ codigos, modo: 'minorista' })
                }),
                fetch('api_caja.php?action=guardar_productos_acceso_directo', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ codigos, modo: 'mayorista' })
                })
            ]);

            const [dataMinorista, dataMayorista] = await Promise.all([resMinorista.json(), resMayorista.json()]);

            if (!dataMinorista.success || !dataMayorista.success) {
                await swalError(dataMinorista.error || dataMayorista.error || 'No se pudieron guardar los atajos.');
                return;
            }
            Swal.close();
            await cargarProductosAccesoDirecto();
        } catch (_) {
            await swalError('No se pudieron guardar los atajos.');
        }
    }

    async function buscarProductoPorCodigo(codigo) {
        const c = String(codigo || '').trim();
        if (!c) return;

        // Comandos especiales
        if (c === '9999') {
            await cerrarLote();
            return;
        }

        if (c === '9998') {
            await limpiarCarritoComando();
            return;
        }

        if (c === '8001') {
            await cambiarModoCajaTactil();
            return;
        }

        if (c === '++*') {
            if (estado === 'confirmacion' && productoPendiente && esUnidadKg(productoPendiente) && !puedeEditarPesoActual()) {
                await solicitarClaveSupervisorParaPesoManual();
            } else {
                swalError('Primero seleccioná un producto por KG en confirmación');
            }
            return;
        }

        try {
            const data = await fetchJsonConTimeout(`api_caja.php?action=buscar&codigo=${encodeURIComponent(c)}&modo=${encodeURIComponent(modoVentaBoot)}&incluir_cb=1`, {}, 7000);
            if (!data || !data.success || !data.data) {
                swalError('Producto no encontrado');
                return;
            }
            registrarUnidadProducto(data.data);
            setEstadoConfirmacion(data.data);
        } catch (_) {
            swalError('Error buscando producto');
        }
    }

    async function limpiarCarritoComando() {
        if (!itemsLote.length) {
            swalError('El lote está vacío');
            return;
        }

        const conf = await Swal.fire({
            title: 'Limpiar lote',
            text: `Se eliminarán todos los ${itemsLote.length} ingresos. ¿Continuar?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, limpiar',
            cancelButtonText: 'Cancelar',
            background: '#121212',
            color: '#f0f0f0',
        });

        if (!conf.isConfirmed) return;

        try {
            itemsLote = [];
            renderCarrito();
            swalSuccess('Lote limpiado');
            setEstadoEscaneo();
        } catch (_) {
            swalError('Error limpiando lote');
        }
    }

    async function confirmarItemDesdeInput() {
        if (agregandoItem) return;
        if (!productoPendiente || !loteActual) return;
        const idLoteActual = obtenerIdLote(loteActual);
        if (!idLoteActual) {
            swalError('Lote inválido');
            return;
        }

        const input = document.getElementById('codigoInput');
        const val = input ? String(input.value || '') : '';
        let cantidad = parseNumeroEs(val);
        if (!Number.isFinite(cantidad) || cantidad <= 0) {
            swalError('Cantidad/Peso inválido');
            return;
        }

        // Siempre conservar 3 decimales para permitir pesaje de productos por unidad en KG
        cantidad = Math.round(cantidad * 1000) / 1000;
        if (productoPendiente && esUnidadKg(productoPendiente)) {
            const gate = puedeConfirmarPesoBalanza(cantidad);
            if (!gate.ok) {
                swalError(gate.msg);
                return;
            }
        }
        if (!Number.isFinite(cantidad) || cantidad <= 0) {
            swalError('Cantidad/Peso inválido');
            return;
        }

        const esKg = esUnidadKg(productoPendiente);
        let unidades = 0;
        let pesoKg = 0;
        let pesoPorUnidad = 0;

        if (esKg) {
            unidades = 0;
            pesoKg = cantidad;
            pesoPorUnidad = 0;
        } else {
            unidades = cantidad;
            pesoKg = (pesoActual > 0.005) ? (Math.round(pesoActual * 1000) / 1000) : 0;
            pesoPorUnidad = (pesoKg > 0 && unidades > 0) ? (Math.round((pesoKg / unidades) * 1000) / 1000) : parseFloat(productoPendiente.peso_por_unidad || 0);
        }

        const consumeAuthOneShot = Boolean(esKg && input && !input.readOnly && manualAuth && manualAuth.isEnabled());
        agregandoItem = true;

        try {
            const data = await fetchJsonConTimeout('api_caja.php?action=ingreso_lote_agregar_item', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    idLote: idLoteActual,
                    idProducto: Number(productoPendiente.idProducto || productoPendiente.id || 0),
                    nombreProducto: String(productoPendiente.nombre || ''),
                    codigoProducto: String(productoPendiente.codigo || ''),
                    cantidad,
                    unidades,
                    peso_kg: pesoKg,
                    peso_por_unidad: pesoPorUnidad,
                    precioCosto: Number(productoPendiente.precio_costo_ingreso || productoPendiente.precioCosto || 0) || 0,
                })
            }, 7000);

            if (!data || !data.success) {
                swalError((data && data.data && data.data.mensaje) || 'No se pudo agregar item');
                return;
            }

            if (consumeAuthOneShot && manualAuth) {
                manualAuth.consumeOne();
            }

            const itemOptimista = {
                idItem: (data && data.data && data.data.item && data.data.item.idItem) ? data.data.item.idItem : Date.now(),
                idLote: idLoteActual,
                idProducto: Number(productoPendiente.idProducto || productoPendiente.id || 0),
                nombreProducto: String(productoPendiente.nombre || ''),
                codigoProducto: String(productoPendiente.codigo || ''),
                unidad: esKg ? 'KG' : 'UN',
                cantidad: cantidad,
                unidades: unidades,
                peso_kg: pesoKg,
                peso_por_unidad: pesoPorUnidad,
                precioCosto: Number(productoPendiente.precio_costo_ingreso || productoPendiente.precioCosto || 0) || 0,
            };
            itemsLote.push(itemOptimista);
            renderCarrito();

            if (esKg || pesoKg > 0.005) {
                marcarEsperaCeroTrasCarga(pesoKg > 0.005 ? pesoKg : cantidad);
            }

            swalSuccess((esKg || pesoKg > 0.005)
                ? 'Item agregado · Sacá la mercadería (cero) para pesar de nuevo'
                : 'Item agregado al lote');
            recargarItemsLote();
            setEstadoEscaneo();
        } catch (_) {
            swalError('Error agregando item');
        } finally {
            agregandoItem = false;
        }
    }

    async function quitarItem(idItem, idLote) {
        try {
            const data = await fetchJsonConTimeout('api_caja.php?action=ingreso_lote_quitar_item', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ idItem, idLote })
            }, 7000);

            if (!data || !data.success) {
                swalError('No se pudo quitar item');
                return;
            }
            await recargarItemsLote();
            swalSuccess('Item eliminado');
        } catch (_) {
            swalError('Error quitando item');
        }
    }

    async function cerrarLote() {
        if (!loteActual) return;
        const idLoteActual = obtenerIdLote(loteActual);
        if (!idLoteActual) {
            swalError('Lote inválido');
            return;
        }
        if (!itemsLote.length) {
            swalError('El lote está vacío');
            return;
        }

        const conf = await Swal.fire({
            title: `Cerrar lote #${idLoteActual}`,
            text: 'Se enviará a revisión del cajero para asignar proveedor y depósito.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, cerrar',
            cancelButtonText: 'Cancelar',
            background: '#121212',
            color: '#f0f0f0',
        });
        if (!conf.isConfirmed) return;

        const ticketLoteData = construirTicketLoteData(loteActual, itemsLote);

        try {
            const data = await fetchJsonConTimeout('api_caja.php?action=ingreso_lote_cerrar', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ idLote: idLoteActual })
            }, 7000);

            if (!data || !data.success) {
                swalError((data && data.data && data.data.mensaje) || 'No se pudo cerrar lote');
                return;
            }

            imprimirTicketLote(ticketLoteData);
            swalSuccess(`Lote #${idLoteActual} enviado al cajero`);
            loteActual = null;
            itemsLote = [];
            renderCarrito();
            await initLote();
        } catch (_) {
            swalError('Error cerrando lote');
        }
    }

    function setNeoModalBodies(activoId) {
        const ids = ['neoModalDepositosBody', 'neoModalProveedoresBody', 'neoModalProductosBody', 'neoModalLoteBody'];
        ids.forEach(function (id) {
            const el = document.getElementById(id);
            if (!el) return;
            const activo = id === activoId;
            el.classList.toggle('visible', activo);
            el.style.display = activo ? 'flex' : 'none';
        });
    }

    function abrirSelectorDeposito() {
        const overlay = document.getElementById('neoModalOverlay');
        const title = document.getElementById('neoModalTitle');
        neoModalTipo = 'deposito';
        if (title) title.textContent = 'Depósito';
        setNeoModalBodies('neoModalDepositosBody');
        if (overlay) overlay.style.display = 'flex';
    }

    function abrirSelectorProveedor() {
        const overlay = document.getElementById('neoModalOverlay');
        const title = document.getElementById('neoModalTitle');
        neoModalTipo = 'proveedor';
        if (title) title.textContent = 'Proveedor';
        setNeoModalBodies('neoModalProveedoresBody');
        if (overlay) overlay.style.display = 'flex';
    }

    async function abrirModalLoteIngreso() {
        if (loteActual && obtenerIdLote(loteActual)) {
            await recargarItemsLote();
        }

        const overlay = document.getElementById('neoModalOverlay');
        const title = document.getElementById('neoModalTitle');
        const loteBody = document.getElementById('neoModalLoteBody');
        const vacio = document.getElementById('neoModalLoteVacio');
        const list = document.getElementById('neoModalLoteList');
        const resumen = document.getElementById('neoModalLoteResumen');
        const cantEl = document.getElementById('neoModalLoteCantidad');
        const kgEl = document.getElementById('neoModalLoteKg');
        const unEl = document.getElementById('neoModalLoteUN');

        if (!overlay || !loteBody || !vacio || !list || !resumen) {
            swalError('No se pudo abrir el detalle del lote');
            return;
        }

        if (!loteActual && !itemsLote.length) {
            swalError('No hay lote activo');
            return;
        }

        if (title) title.textContent = 'Lote de ingreso #' + (obtenerIdLote(loteActual) || '');
        neoModalTipo = 'lote';

        // Renderizar items (más recientes arriba)
        const sinItems = !Array.isArray(itemsLote) || !itemsLote.length;
        if (vacio) vacio.style.display = sinItems ? 'flex' : 'none';
        if (list) {
            list.style.display = sinItems ? 'none' : 'grid';
            if (!sinItems) {
                const itemsVista = itemsLote.slice().reverse();
                const totalItems = itemsLote.length;
                list.innerHTML = itemsVista.map(function (item, idxRev) {
                    const nombre = escapeHtml(String((item && (item.nombreProducto || item.nombre_producto || item.nombre)) || 'Producto'));
                    const codigo = escapeHtml(String((item && (item.codigoProducto || item.codigo || '')) || ''));
                    const unidad = String(obtenerUnidadItemLote(item)).toUpperCase();
                    const cant = parseFloat(item && item.cantidad || 0);
                    const pesoKg = parseFloat(item && (item.peso_kg || item.pesoKg) || 0);
                    let cantTxt = '';
                    if (unidad === 'KG') {
                        cantTxt = formatearPeso(cant) + ' kg';
                    } else if (pesoKg > 0.005) {
                        cantTxt = formatearEntero(cant) + ' un (' + formatearPeso(pesoKg) + ' kg)';
                    } else {
                        cantTxt = formatearEntero(cant) + ' un';
                    }
                    const nro = totalItems - idxRev;
                    const idItem = Number(item && item.idItem || 0);
                    const idLote = Number(item && item.idLote || 0);
                    return `<div class="neo-carrito-modal-item">
                        <div class="neo-carrito-modal-item-main">
                            <div class="neo-carrito-modal-item-nombre">#${nro} · ${codigo ? codigo + ' · ' : ''}${nombre}</div>
                            <div class="neo-carrito-modal-item-meta">${cantTxt}</div>
                        </div>
                        <button type="button" class="neo-carrito-modal-item-remove" title="Quitar" onclick="IS.quitarItem(${idItem}, ${idLote}); setTimeout(function(){ IS.abrirModalLoteIngreso(); }, 120);">×</button>
                    </div>`;
                }).join('');
            }
        }
        if (!sinItems) {
            const totales = itemsLote.reduce(function (acc, item) {
                const c = parseFloat(item && item.cantidad || 0);
                const pesoKg = parseFloat(item && (item.peso_kg || item.pesoKg) || 0);
                if (obtenerUnidadItemLote(item) === 'KG') {
                    acc.kg += c;
                } else {
                    acc.un += Math.round(c);
                    if (pesoKg > 0.005) acc.kg += pesoKg;
                }
                return acc;
            }, { kg: 0, un: 0 });
            if (cantEl) cantEl.textContent = String(itemsLote.length);
            if (kgEl) kgEl.textContent = formatearPeso(totales.kg);
            if (unEl) unEl.textContent = formatearEntero(totales.un);
            if (resumen) resumen.style.display = 'flex';
        } else {
            if (resumen) resumen.style.display = 'none';
        }

        setNeoModalBodies('neoModalLoteBody');
        if (overlay) overlay.style.display = 'flex';
    }

    function cerrarModal() {
        const overlay = document.getElementById('neoModalOverlay');
        neoModalTipo = '';
        if (overlay) overlay.style.display = 'none';
        setNeoModalBodies('');

        const input = document.getElementById('codigoInput');
        if (input) input.focus();
    }

    function renderProductosModalIngreso(lista = [], mensaje = '') {
        const contenedor = document.getElementById('neoModalProductosGrid');
        if (!contenedor) return;

        if (!Array.isArray(lista) || lista.length === 0) {
            contenedor.innerHTML = `<div class="neo-modal-empty">${mensaje || 'Sin productos para mostrar.'}</div>`;
            return;
        }

        contenedor.innerHTML = lista.map(function (producto, i) {
            const esCursor = i === productoModalIngresoCursor;
            const unidad = String(producto && producto.unidad ? producto.unidad : 'KG').toUpperCase();
            const stockNum = Number(producto && producto.stock || 0);
            const stockTexto = unidad === 'UN' ? formatearEntero(stockNum) : formatearPeso(stockNum);
            const codigo = String(producto && producto.codigo ? producto.codigo : '').replace(/'/g, "\\'");

            return `
                <button type="button" class="producto-touch-card ${esCursor ? 'cursor-nav' : ''}" id="ingresoProductoModalCard_${i}" onclick="IS.seleccionarProductoModalIngreso('${codigo}')">
                    <div class="producto-touch-nombre"><span style="color:#facc15;font-weight:700;margin-right:6px;">${i + 1}</span>${escapeHtml(producto && producto.nombre ? producto.nombre : 'Producto')}</div>
                    <div class="producto-touch-meta">Código: ${escapeHtml(codigo || '-')}</div>
                    <div class="producto-touch-meta">Stock: ${stockTexto} ${unidad}</div>
                </button>
            `;
        }).join('');

        if (productoModalIngresoCursor >= 0) {
            setTimeout(function () {
                const el = document.getElementById(`ingresoProductoModalCard_${productoModalIngresoCursor}`);
                if (el) el.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            }, 0);
        }
    }

    async function cargarProductosModalIngreso(query = '') {
        const termino = String(query || '').trim();
        const limit = termino ? 120 : 200;

        if (productosModalAjaxController) {
            productosModalAjaxController.abort();
        }
        productosModalAjaxController = new AbortController();

        try {
            const urlBuscar = `api_caja.php?action=buscar_productos&query=${encodeURIComponent(termino)}&limit=${limit}&modo=${encodeURIComponent(modoVentaBoot)}`;
            const response = await fetch(urlBuscar, {
                signal: productosModalAjaxController.signal,
            });
            const data = await response.json();
            if (!data || !data.success || !Array.isArray(data.data)) {
                productosModalIngreso = [];
                productoModalIngresoCursor = -1;
                const errorMsg = (data && data.error) ? String(data.error) : (data && data.message) ? String(data.message) : 'No se pudieron cargar productos.';
                renderProductosModalIngreso([], errorMsg);
                return;
            }

            productosModalIngreso = data.data;
            productosModalIngreso.forEach(registrarUnidadProducto);
            productoModalIngresoCursor = productosModalIngreso.length ? 0 : -1;
            renderProductosModalIngreso(productosModalIngreso, termino ? 'No hay coincidencias.' : 'No hay productos activos.');
        } catch (e) {
            if (e && e.name === 'AbortError') return;
            productosModalIngreso = [];
            productoModalIngresoCursor = -1;
            console.error('Error cargando productos:', e);
            renderProductosModalIngreso([], 'Error cargando productos del servidor.');
        }
    }

    async function abrirModalProductosIngreso() {
        const overlay = document.getElementById('neoModalOverlay');
        const title = document.getElementById('neoModalTitle');
        const input = document.getElementById('neoModalProductoInput');

        neoModalTipo = 'productos';
        if (title) title.textContent = 'Productos';
        setNeoModalBodies('neoModalProductosBody');
        if (overlay) overlay.style.display = 'flex';

        if (input) {
            input.value = '';
            input.focus();
            input.select();
        }

        await cargarProductosModalIngreso('');
    }

    function moverCursorProductosModalIngreso(delta) {
        const total = Array.isArray(productosModalIngreso) ? productosModalIngreso.length : 0;
        if (!total) return;

        if (productoModalIngresoCursor < 0) {
            productoModalIngresoCursor = delta > 0 ? 0 : total - 1;
        } else {
            productoModalIngresoCursor = (productoModalIngresoCursor + delta + total) % total;
        }
        renderProductosModalIngreso(productosModalIngreso);
    }

    async function seleccionarProductoModalIngreso(codigo) {
        const codigoLimpio = String(codigo || '').trim();
        if (!codigoLimpio) return;

        const input = document.getElementById('codigoInput');
        if (input) input.value = codigoLimpio;
        cerrarModal();
        await buscarProductoPorCodigo(codigoLimpio);
    }

    function buscarProductosModalIngresoManual() {
        const input = document.getElementById('neoModalProductoInput');
        cargarProductosModalIngreso(input ? input.value : '');
    }

    function programarBusquedaProductosModalIngreso() {
        const input = document.getElementById('neoModalProductoInput');
        if (!input) return;

        if (timerBusquedaProductosModal) {
            clearTimeout(timerBusquedaProductosModal);
        }

        timerBusquedaProductosModal = setTimeout(function () {
            cargarProductosModalIngreso(input.value || '');
        }, 280);
    }

    function ejecutarEnterActual() {
        const input = document.getElementById('codigoInput');
        const valor = input ? input.value : '';

        if (estado === 'escaneo') {
            if (!String(valor || '').trim()) {
                abrirModalProductosIngreso();
                return;
            }
            buscarProductoPorCodigo(valor);
        } else if (estado === 'confirmacion') {
            if (agregandoItem) return;
            confirmarItemDesdeInput();
        }
    }

    function presionarTeclaIngresoTouch(tecla) {
        const input = document.getElementById('codigoInput');
        if (!input) return;

        const valorActual = String(input.value || '');
        const editable = !input.readOnly;
        const enPesoKg = estado === 'confirmacion' && productoPendiente && esUnidadKg(productoPendiente);

        switch (tecla) {
            case 'enter':
                ejecutarEnterActual();
                return;
            case 'backspace':
                if (editable) input.value = valorActual.slice(0, -1);
                break;
            case 'clear':
                if (editable) input.value = '';
                break;
            case 'esc':
                if (estado === 'confirmacion') {
                    setEstadoEscaneo();
                } else {
                    cerrarModal();
                }
                return;
            case 'f4':
                cerrarLote();
                return;
            case '.':
            case ',':
                if (!editable || !enPesoKg) return;
                if (valorActual.indexOf(',') === -1 && valorActual.indexOf('.') === -1) {
                    input.value = (valorActual === '' ? '0' : valorActual) + ',';
                }
                break;
            default: {
                if (!editable) return;
                const digitos = String(tecla);
                if (!/^\d+$/.test(digitos)) break;

                if (enPesoKg) {
                    const sepIdx = Math.max(valorActual.indexOf(','), valorActual.indexOf('.'));
                    if (sepIdx >= 0) {
                        const frac = valorActual.slice(sepIdx + 1);
                        const room = 3 - frac.length;
                        if (room <= 0) break;
                        input.value = valorActual + digitos.slice(0, room);
                        break;
                    }
                }
                input.value = `${valorActual}${digitos}`;
                break;
            }
        }

        input.focus();
    }

    async function ejecutarAccionIngresoTouch(accion) {
        const proveedorSelect = document.getElementById('proveedorSelect');
        const depositoSelect = document.getElementById('depositoSelect');

        switch (accion) {
            case 'buscar_producto':
                ejecutarEnterActual();
                break;
            case 'cancelar':
                if (estado === 'confirmacion') {
                    setEstadoEscaneo();
                } else {
                    cerrarModal();
                }
                break;
            case 'peso_manual':
                if (estado === 'confirmacion' && productoPendiente && esUnidadKg(productoPendiente) && !puedeEditarPesoActual()) {
                    await solicitarClaveSupervisorParaPesoManual();
                } else if (estado === 'confirmacion' && productoPendiente && esUnidadKg(productoPendiente) && puedeEditarPesoActual()) {
                    swalSuccess('Peso manual ya está habilitado');
                } else {
                    swalError('Primero buscá un producto por KG y dejalo en confirmación');
                }
                break;
            case 'cerrar_lote':
                cerrarLote();
                break;
            case 'proveedor':
                swalNotify('info', 'Proveedor', proveedorSelect && proveedorSelect.selectedOptions[0] ? proveedorSelect.selectedOptions[0].text : '-');
                break;
            case 'deposito':
                swalNotify('info', 'Depósito', depositoSelect && depositoSelect.selectedOptions[0] ? depositoSelect.selectedOptions[0].text : '-');
                break;
            case 'modo_caja':
                window.location.href = 'caja.php';
                break;
            default:
                break;
        }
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
            && comboNumericoBuffer.every(function (k, i) { return k === COMBO_SUPERVISOR[i]; })) {
            comboNumericoBuffer = [];
            return true;
        }
        return false;
    }

    async function handleKeydown(e) {
        if (window.Swal && typeof Swal.isVisible === 'function' && Swal.isVisible()) {
            return;
        }

        if (neoModalTipo === 'productos') {
            const navAbajo = e.key === '2' || e.key === 'ArrowDown';
            const navArriba = e.key === '8' || e.key === 'ArrowUp';
            const navDerecha = e.key === '6' || e.key === 'ArrowRight';
            const navIzquierda = e.key === '4' || e.key === 'ArrowLeft';

            if (navAbajo || navArriba || navDerecha || navIzquierda || e.key === 'Enter' || e.key === 'Backspace' || e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation();

                if (navAbajo) moverCursorProductosModalIngreso(1);
                else if (navArriba) moverCursorProductosModalIngreso(-1);
                else if (navDerecha) moverCursorProductosModalIngreso(4);
                else if (navIzquierda) moverCursorProductosModalIngreso(-4);
                else if (e.key === 'Enter' && !e.repeat) {
                    if (productoModalIngresoCursor >= 0 && productosModalIngreso[productoModalIngresoCursor]) {
                        const p = productosModalIngreso[productoModalIngresoCursor];
                        productoModalIngresoCursor = -1;
                        seleccionarProductoModalIngreso(p.codigo);
                    }
                } else if (e.key === 'Backspace' || e.key === 'Escape') {
                    cerrarModal();
                }
                return;
            }
        }

        if (registrarComboNumerico(e)) {
            if (estado === 'confirmacion' && productoPendiente && esUnidadKg(productoPendiente) && !puedeEditarPesoActual()) {
                e.preventDefault();
                await solicitarClaveSupervisorParaPesoManual();
            }
            return;
        }

        if (e.key === 'Escape') {
            if (estado === 'confirmacion') {
                setEstadoEscaneo();
                e.preventDefault();
                return;
            }
            cerrarModal();
            return;
        }

        if (e.key === 'F4') {
            e.preventDefault();
            cerrarLote();
            return;
        }

        if (e.key === 'F6') {
            if (estado === 'confirmacion' && productoPendiente && esUnidadKg(productoPendiente) && !puedeEditarPesoActual()) {
                e.preventDefault();
                await solicitarClaveSupervisorParaPesoManual();
            }
            return;
        }

        const input = document.getElementById('codigoInput');
        if (input && document.activeElement !== input && !e.ctrlKey && !e.altKey && !e.metaKey && e.key && e.key.length === 1 && neoModalTipo !== 'productos') {
            input.focus();
        }

        if (e.key !== 'Enter' && e.key !== 'Tab') return;

        e.preventDefault();
        if (!input) return;
        ejecutarEnterActual();
    }

    document.addEventListener('keydown', function (e) {
        handleKeydown(e);
    });

    renderBalanzaNumero();
    balanzasDisponibles.forEach((n) => {
        const btn = document.getElementById('btnSelBalanza' + n);
        if (btn) {
            btn.addEventListener('click', function () { setBalanzaActiva(n); });
        }
    });

    setInterval(actualizarPeso, 100);
    setInterval(actualizarReloj, 1000);
    setInterval(function () {
        if (!loteActual) return;
        recargarItemsLote();
    }, 2000);
    actualizarReloj();
    actualizarPeso();
    initLote();
    cargarProductosAccesoDirecto();

    function cerrarLoteTactil() {
        cerrarLote();
    }

    async function cambiarModoCajaTactil() {
        const ok = await solicitarClaveSupervisorPrompt({
            titulo: 'Cambiar a Modo Caja',
            placeholder: 'Clave administrador'
        });
        if (!ok) return;

        window.location.href = 'caja.php';
    }

    async function borrarUltimoIngresoTactil() {
        if (!itemsLote.length) {
            swalError('No hay ingresos para borrar');
            return;
        }

        const ultimoItem = itemsLote[itemsLote.length - 1];
        const conf = await Swal.fire({
            title: 'Borrar último ingreso',
            text: `¿Eliminar: ${ultimoItem.nombreProducto || 'Producto'}?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, borrar',
            cancelButtonText: 'Cancelar',
            background: '#121212',
            color: '#f0f0f0',
        });

        if (!conf.isConfirmed) return;

        try {
            const data = await fetchJsonConTimeout('api_caja.php?action=ingreso_lote_quitar_item', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ 
                    idItem: ultimoItem.idItem, 
                    idLote: ultimoItem.idLote 
                })
            }, 7000);

            if (!data || !data.success) {
                swalError('No se pudo borrar ingreso');
                return;
            }

            itemsLote.pop();
            renderCarrito();
            swalSuccess('Ingreso eliminado');
        } catch (_) {
            swalError('Error borrando ingreso');
        }
    }

    async function limpiarCarrito() {
        if (!itemsLote.length) {
            swalError('El carrito está vacío');
            return;
        }

        const conf = await Swal.fire({
            title: 'Limpiar lote',
            text: `Se eliminarán todos los ${itemsLote.length} ingresos. ¿Continuar?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Sí, limpiar',
            cancelButtonText: 'Cancelar',
            background: '#121212',
            color: '#f0f0f0',
        });

        if (!conf.isConfirmed) return;

        try {
            itemsLote = [];
            renderCarrito();
            swalSuccess('Lote limpiado');
        } catch (_) {
            swalError('Error limpiando lote');
        }
    }

    async function irACajaDesdeIngresoStock() {
        const boot = window.INGRESO_STOCK_BOOT || {};
        const volverUrl = boot.volverUrl || 'caja.php';
        const volverTitulo = boot.volverTitulo || 'Volver a Caja';

        if (boot.volverSinClave) {
            window.location.href = volverUrl;
            return;
        }

        const ok = await solicitarClaveSupervisorPrompt({
            titulo: volverTitulo,
            placeholder: 'Clave administrador',
            forzarLocal: true
        });
        if (ok) {
            window.location.href = volverUrl;
        }
    }

    window.IS = {
        abrirSelectorDeposito,
        abrirSelectorProveedor,
        cerrarModal,
        reimprimirUltimoTicketLote,
        quitarItem,
        cerrarLote,
        presionarTeclaIngresoTouch,
        ejecutarAccionIngresoTouch,
        abrirModalProductosIngreso,
        seleccionarProductoDirecto,
        abrirConfigAtajosIngreso,
        abrirModalLoteIngreso,
        _filtrarConfigAtajosIngreso,
        _renderConfigAtajosPickerIngreso,
        _toggleConfigAtajoIngreso,
        _guardarConfigAtajosIngreso,
        buscarProductosModalIngresoManual,
        programarBusquedaProductosModalIngreso,
        seleccionarProductoModalIngreso,
        cerrarLoteTactil,
        cambiarModoCajaTactil,
        borrarUltimoIngresoTactil,
        limpiarCarrito,
        irACajaDesdeIngresoStock,
    };
    window.presionarTeclaIngresoTouch = presionarTeclaIngresoTouch;
    window.ejecutarAccionIngresoTouch = ejecutarAccionIngresoTouch;
})();
