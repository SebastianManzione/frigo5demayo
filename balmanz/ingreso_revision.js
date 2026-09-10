/**
 * ingreso_revision.js
 * Cajero: lista lotes cerrados, abre el detalle, asigna proveedor + depósito, procesa.
 */
'use strict';

(function () {

    const BOOT = window.INGRESO_REVISION_BOOT || {};
    const idUsuarioBoot = Number(BOOT.idUsuario) || 1;

    let loteActivo  = null;   // lote seleccionado actualmente
    let depositosCache = [];
    let proveedorIdSeleccionado = 0;
    let buscarProv_timer = null;

    // ── FORMATO ──────────────────────────────────────────────────────────────
    function fmt3(v) { return (parseFloat(v)||0).toLocaleString('es-AR',{minimumFractionDigits:3,maximumFractionDigits:3}); }
    function fmt2(v) { return (parseFloat(v)||0).toLocaleString('es-AR',{minimumFractionDigits:2,maximumFractionDigits:2}); }
    function esc(s)  { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

    // ── ALERTAS ───────────────────────────────────────────────────────────────
    function swalNotify(icon, title, text='') {
        if (window.Swal) Swal.fire({ icon, title, text,
            toast:true, position:'top-end', timer:1600,
            timerProgressBar:true, showConfirmButton:false,
            showClass:{popup:''}, hideClass:{popup:''},
        });
    }
    function swalError(msg)   { swalNotify('error','Atención',msg); }
    function swalSuccess(msg) { swalNotify('success',msg); }

    // ── FETCH ─────────────────────────────────────────────────────────────────
    async function apiPost(action, body, ms=8000) {
        const ctrl = new AbortController();
        const t = setTimeout(()=>ctrl.abort(), ms);
        try {
            const r = await fetch(`api_caja.php?action=${action}`, {
                method:'POST', headers:{'Content-Type':'application/json'},
                body: JSON.stringify(body), signal: ctrl.signal,
            });
            return await r.json();
        } finally { clearTimeout(t); }
    }

    async function apiGet(url, ms=8000) {
        const ctrl = new AbortController();
        const t = setTimeout(()=>ctrl.abort(), ms);
        try {
            const r = await fetch(url, {signal:ctrl.signal});
            return await r.json();
        } finally { clearTimeout(t); }
    }

    // ── RELOJ ─────────────────────────────────────────────────────────────────
    function actualizarReloj() {
        const el = document.getElementById('irClock');
        if (!el) return;
        const n = new Date();
        el.textContent = n.toLocaleDateString('es-AR',{day:'2-digit',month:'2-digit',year:'numeric'})
            + ' ' + n.toLocaleTimeString('es-AR');
    }

    // ── CARGAR LOTES ──────────────────────────────────────────────────────────
    async function cargarLotes() {
        const body = document.getElementById('irListaItems');
        const vacia = document.getElementById('irListaVacia');
        body.innerHTML = '<div style="padding:16px;color:var(--text-muted);font-size:.85rem;">Cargando…</div>';
        vacia.style.display = 'none';
        try {
            const d = await apiGet('api_caja.php?action=ingreso_lotes_pendientes');
            const lotes = (d && d.success && d.data && Array.isArray(d.data.lotes)) ? d.data.lotes : [];
            body.innerHTML = '';
            if (!lotes.length) {
                vacia.style.display = '';
                return;
            }
            lotes.forEach(l => {
                const card = document.createElement('div');
                card.className = 'ir-lote-card' + (loteActivo && loteActivo.idLote == l.idLote ? ' activo' : '');
                card.dataset.idLote = l.idLote;
                const cierre = l.fechaCierre ? new Date(l.fechaCierre).toLocaleTimeString('es-AR',{hour:'2-digit',minute:'2-digit'}) : '—';
                const fuente = l.fuente_sistema === 'mayorista' ? '🟣 Mayorista' : (l.fuente_sistema === 'minorista' ? '🟢 Minorista' : l.fuente_sistema);
                card.innerHTML = `<div class="ir-lote-card-top">
                    <div class="ir-lote-num">Lote #${esc(l.idLote)}</div>
                    <div class="ir-lote-pc">${esc(l.pc_id || '—')}</div>
                </div>
                <div class="ir-lote-meta">
                    <span>${esc(l.cantItems || 0)} ítem(s)</span>
                    <span>${fmt3(l.cantidadTotal || 0)} KG</span>
                    <span>${fuente}</span>
                    <span>Cierre: ${cierre}</span>
                </div>`;
                card.addEventListener('click', () => abrirLote(l.idLote));
                body.appendChild(card);
            });
        } catch(e) {
            body.innerHTML = `<div style="padding:16px;color:#f87171;font-size:.85rem;">Error: ${esc(e.message)}</div>`;
        }
    }

    // ── ABRIR LOTE ────────────────────────────────────────────────────────────
    async function abrirLote(idLote) {
        loteActivo = null;
        proveedorIdSeleccionado = 0;
        document.getElementById('irBuscaProveedor').value = '';
        document.getElementById('irProveedorId').value = '';
        document.getElementById('irProvLista').innerHTML = '';
        document.getElementById('irProvLista').classList.remove('visible');
        document.getElementById('irObservacion').value = '';
        habilitarBotonProcesar();

        try {
            const d = await apiGet(`api_caja.php?action=ingreso_lote_detalle&idLote=${idLote}`);
            if (!d || !d.success || !d.data || !d.data.lote) {
                swalError('No se pudo cargar el lote'); return;
            }
            loteActivo = d.data.lote;
            const items = d.data.items || [];

            // Marcar activo en lista
            document.querySelectorAll('.ir-lote-card').forEach(c => {
                c.classList.toggle('activo', c.dataset.idLote == idLote);
            });

            // Título
            const totalKg = items.reduce((s,i)=>s+parseFloat(i.cantidad||0),0);
            document.getElementById('irDetalleTitulo').textContent = `Lote #${loteActivo.idLote}`;
            document.getElementById('irDetalleInfo').textContent =
                `${items.length} ítem(s) · ${fmt3(totalKg)} KG · ${loteActivo.fuente_sistema}`;

            // Items
            const tbody = document.getElementById('irItemsBody');
            tbody.innerHTML = items.map((item, idx) => {
                const unidad = (item.unidad || 'KG').toUpperCase().trim();
                const esKg = (unidad === 'KG');
                const pesoKg = parseFloat(item.peso_kg || 0);
                const cls  = esKg ? 'ir-qty-kg' : 'ir-qty-un';
                let cantFmt = '';
                if (esKg) {
                    cantFmt = fmt3(item.cantidad) + ' KG';
                } else if (pesoKg > 0.005) {
                    cantFmt = fmt3(item.cantidad) + ' UN (' + fmt3(pesoKg) + ' KG)';
                } else {
                    cantFmt = fmt3(item.cantidad) + ' ' + unidad;
                }
                const precio = item.precioCosto ? '$' + fmt2(item.precioCosto) : '—';
                return `<tr>
                    <td>${idx+1}</td>
                    <td>${esc(item.nombreProducto)}</td>
                    <td>${esc(item.codigoProducto||'')}</td>
                    <td class="${cls}">${cantFmt}</td>
                    <td>${precio}</td>
                </tr>`;
            }).join('');

            // Mostrar
            document.getElementById('irPlaceholder').style.display = 'none';
            const cont = document.getElementById('irDetalleContenido');
            cont.style.display = 'flex';
            cont.style.flex = '1';
            cont.style.flexDirection = 'column';
            cont.style.overflow = 'hidden';

            // Cargar depósitos si no cargados
            await cargarDepositos();

        } catch(e) {
            swalError('Error al abrir lote: ' + e.message);
        }
    }

    // ── DEPÓSITOS ─────────────────────────────────────────────────────────────
    async function cargarDepositos() {
        if (depositosCache.length) {
            poblarSelectDeposito();
            return;
        }
        try {
            const d = await apiGet('api_caja.php?action=ubicaciones_stock&include_inactive=0');
            if (d && d.success && d.data && Array.isArray(d.data)) {
                depositosCache = d.data;
            } else if (d && d.success && d.data && Array.isArray(d.data.ubicaciones)) {
                depositosCache = d.data.ubicaciones;
            }
            poblarSelectDeposito();
        } catch(e) { /* no crítico */ }
    }

    function poblarSelectDeposito() {
        const sel = document.getElementById('irSelectDeposito');
        sel.innerHTML = '<option value="">— Seleccioná depósito —</option>';
        depositosCache.forEach(dep => {
            const opt = document.createElement('option');
            opt.value = dep.idUbicacion;
            opt.textContent = dep.nombre;
            sel.appendChild(opt);
        });
        sel.addEventListener('change', habilitarBotonProcesar);
    }

    // ── PROVEEDOR BUSQUEDA ────────────────────────────────────────────────────
    async function buscarProveedores(query) {
        clearTimeout(buscarProv_timer);
        if (!query || query.length < 2) {
            document.getElementById('irProvLista').classList.remove('visible');
            return;
        }
        buscarProv_timer = setTimeout(async () => {
            try {
                const d = await apiGet(`api_caja.php?action=buscar_proveedores&query=${encodeURIComponent(query)}&limit=20`);
                const lista = (d && d.success && d.data && Array.isArray(d.data)) ? d.data : [];
                const cont = document.getElementById('irProvLista');
                cont.innerHTML = lista.map(p =>
                    `<div class="ir-prov-item" data-id="${esc(p.idProveedor)}" data-nombre="${esc(p.nombre)}" onclick="IR._selProv(${p.idProveedor}, ${JSON.stringify(p.nombre)})">${esc(p.nombre)}</div>`
                ).join('');
                cont.classList.toggle('visible', lista.length > 0);
            } catch(e) {}
        }, 280);
    }

    function seleccionarProveedor(idProveedor, nombre) {
        proveedorIdSeleccionado = parseInt(idProveedor) || 0;
        document.getElementById('irBuscaProveedor').value = nombre;
        document.getElementById('irProveedorId').value = idProveedor;
        document.getElementById('irProvLista').classList.remove('visible');
        habilitarBotonProcesar();
    }

    // ── HABILITAR BOTÓN ───────────────────────────────────────────────────────
    function habilitarBotonProcesar() {
        const btn  = document.getElementById('irBtnProcesar');
        const dep  = document.getElementById('irSelectDeposito');
        const ok   = loteActivo && dep && parseInt(dep.value) > 0 && proveedorIdSeleccionado > 0;
        btn.disabled = !ok;
    }

    // ── MÉTODO DE PAGO PROVEEDOR ──────────────────────────────────────────────
    function obtenerMetodoPagoProveedor() {
        const radios = document.querySelectorAll('input[name="metodo_pago_proveedor"]');
        for (const r of radios) {
            if (r.checked) return r.value;
        }
        return '';
    }

    // ── PROCESAR LOTE ─────────────────────────────────────────────────────────
    async function procesarLote() {
        if (!loteActivo) return;
        const idUbicacion = parseInt(document.getElementById('irSelectDeposito').value) || 0;
        const idProveedor = proveedorIdSeleccionado;
        const observacion = document.getElementById('irObservacion').value.trim();
        const metodoPago  = obtenerMetodoPagoProveedor();

        if (!idUbicacion) { swalError('Seleccioná un depósito de destino'); return; }
        if (!idProveedor) { swalError('Seleccioná un proveedor / prestador'); return; }

        const metodoPagoLabel = metodoPago === 'ctacte' ? 'Cuenta corriente' : (metodoPago === 'efectivo' ? 'Efectivo (pagado)' : 'Sin registrar pago');
        const confirmado = await Swal.fire({
            title: `Confirmar ingreso`,
            html: `¿Registrar <strong>Lote #${loteActivo.idLote}</strong> al stock?<br><span style="font-size:.85rem;opacity:.75">Pago al proveedor: <strong>${metodoPagoLabel}</strong></span>`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sí, procesar',
            cancelButtonText: 'Cancelar',
            background: '#121212',
            color: '#f0f0f0',
        });
        if (!confirmado.isConfirmed) return;

        document.getElementById('irBtnProcesar').disabled = true;
        try {
            const d = await apiPost('ingreso_lote_procesar', {
                idLote:                 loteActivo.idLote,
                idProveedor:            idProveedor,
                idUbicacion:            idUbicacion,
                idUsuario:              idUsuarioBoot,
                observacion:            observacion,
                metodo_pago_proveedor:  metodoPago,
            });
            if (d && d.success) {
                let msg = d.data?.mensaje || 'Lote procesado';
                if (metodoPago === 'ctacte') {
                    const totalCosto = d.data?.total_costo_proveedor ?? 0;
                    msg += ` · $${totalCosto.toLocaleString('es-AR', {minimumFractionDigits:2})} sumado a cta cte`;
                } else if (metodoPago === 'efectivo') {
                    msg += ' · Pago registrado en efectivo';
                }
                swalSuccess(msg);
                loteActivo = null;
                document.getElementById('irPlaceholder').style.display = '';
                document.getElementById('irDetalleContenido').style.display = 'none';
                // Reset método de pago
                const r = document.querySelector('input[name="metodo_pago_proveedor"][value=""]');
                if (r) r.checked = true;
                await cargarLotes();
            } else {
                swalError(d?.data?.mensaje || d?.error || 'Error al procesar el lote');
                document.getElementById('irBtnProcesar').disabled = false;
            }
        } catch(e) {
            swalError('Error: ' + e.message);
            document.getElementById('irBtnProcesar').disabled = false;
        }
    }

    // ── NUEVO LOTE MANUAL ─────────────────────────────────────────────────────
    let nlFilas = [];   // [{nombre, peso, precio}]

    function abrirModalNuevoLote() {
        nlFilas = [];
        renderNlFilas();
        document.getElementById('irNlNombre').value  = '';
        document.getElementById('irNlPeso').value    = '';
        document.getElementById('irNlPrecio').value  = '';
        document.getElementById('irModalNuevoLote').classList.remove('hidden');
        document.getElementById('irNlNombre').focus();
    }

    function cerrarModalNuevoLote() {
        document.getElementById('irModalNuevoLote').classList.add('hidden');
    }

    function nlActualizarTotal() {
        const totalKg = nlFilas.reduce((s, f) => s + (parseFloat(f.peso)||0), 0);
        const totalCosto = nlFilas.reduce((s, f) => s + ((parseFloat(f.peso)||0) * (parseFloat(f.precio)||0)), 0);
        const lbl = document.getElementById('irNlTotalLabel');
        lbl.textContent = nlFilas.length > 0
            ? `${nlFilas.length} artículo(s) · ${fmt3(totalKg)} KG · Costo aprox $${fmt2(totalCosto)}`
            : '';
        document.getElementById('irNlBtnCrear').disabled = nlFilas.length === 0;
    }

    function nlAgregarFila() {
        const nombre = document.getElementById('irNlNombre').value.trim();
        const peso   = parseFloat(document.getElementById('irNlPeso').value) || 0;
        const precio = parseFloat(document.getElementById('irNlPrecio').value) || 0;
        if (!nombre) { swalError('Ingresá el nombre del artículo'); return; }
        if (peso <= 0) { swalError('Ingresá un peso/cantidad mayor a 0'); return; }
        nlFilas.push({ nombre, peso, precio });
        renderNlFilas();
        document.getElementById('irNlNombre').value  = '';
        document.getElementById('irNlPeso').value    = '';
        document.getElementById('irNlPrecio').value  = '';
        document.getElementById('irNlNombre').focus();
    }

    function nlEliminarFila(idx) {
        nlFilas.splice(idx, 1);
        renderNlFilas();
    }

    function renderNlFilas() {
        const cont = document.getElementById('irNlItems');
        const vacio = document.getElementById('irNlVacio');
        if (!nlFilas.length) {
            cont.innerHTML = '';
            cont.appendChild(vacio);
            vacio.style.display = '';
            nlActualizarTotal();
            return;
        }
        vacio.style.display = 'none';
        cont.innerHTML = nlFilas.map((f, i) => `
            <div class="ir-item-manual-row">
                <input type="text" value="${esc(f.nombre)}" oninput="IR._nlEditNombre(${i},this.value)" />
                <input type="number" value="${f.peso}" step="0.001" min="0.001" oninput="IR._nlEditPeso(${i},this.value)" />
                <input type="number" value="${f.precio||''}" step="0.01" min="0" placeholder="$ costo" oninput="IR._nlEditPrecio(${i},this.value)" />
                <button class="ir-item-del" onclick="IR._nlEliminar(${i})">✕</button>
            </div>`).join('');
        nlActualizarTotal();
    }

    async function nlCrearLote() {
        if (!nlFilas.length) return;
        document.getElementById('irNlBtnCrear').disabled = true;

        try {
            // Abrir lote
            const dAbrir = await apiPost('ingreso_lote_abrir', {
                pc_id:       (window.INGRESO_REVISION_BOOT?.pcId || 'cajero'),
                fuente_sistema: 'manual',
                idUsuario:   idUsuarioBoot,
            });
            if (!dAbrir || !dAbrir.success) {
                swalError('No se pudo crear el lote: ' + (dAbrir?.error || 'error'));
                document.getElementById('irNlBtnCrear').disabled = false;
                return;
            }
            const idLote = dAbrir.data?.idLote || dAbrir.data?.id_lote || 0;
            if (!idLote) {
                swalError('Lote creado sin id válido');
                document.getElementById('irNlBtnCrear').disabled = false;
                return;
            }

            // Agregar items
            for (const fila of nlFilas) {
                await apiPost('ingreso_lote_agregar_item', {
                    idLote:         idLote,
                    idProducto:     0,
                    nombreProducto: fila.nombre,
                    codigoProducto: '',
                    cantidad:       parseFloat(fila.peso),
                    precioCosto:    parseFloat(fila.precio) || 0,
                });
            }

            // Cerrar lote
            const dCerrar = await apiPost('ingreso_lote_cerrar', { idLote });
            if (!dCerrar || !dCerrar.success) {
                swalError('Lote creado pero no se pudo cerrar automáticamente');
            } else {
                swalSuccess(`Lote #${idLote} creado con ${nlFilas.length} artículo(s)`);
            }

            cerrarModalNuevoLote();
            await cargarLotes();
        } catch(e) {
            swalError('Error: ' + e.message);
            document.getElementById('irNlBtnCrear').disabled = false;
        }
    }

    // ── INIT ─────────────────────────────────────────────────────────────────
    setInterval(actualizarReloj, 1000);
    actualizarReloj();
    cargarLotes();

    // Cerrar modal al hacer click fuera
    document.getElementById('irModalNuevoLote').addEventListener('click', function(e) {
        if (e.target === this) cerrarModalNuevoLote();
    });

    // Enter en campo nombre del modal
    document.getElementById('irNlNombre').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') { e.preventDefault(); document.getElementById('irNlPeso').focus(); }
    });
    document.getElementById('irNlPeso').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') { e.preventDefault(); document.getElementById('irNlPrecio').focus(); }
    });
    document.getElementById('irNlPrecio').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') { e.preventDefault(); IR.nlAgregarFila(); }
    });

    // ── API PÚBLICA ───────────────────────────────────────────────────────────
    window.IR = {
        cargarLotes,
        buscarProveedores,
        procesarLote,
        abrirModalNuevoLote,
        cerrarModalNuevoLote,
        nlAgregarFila,
        nlCrearLote,
        _selProv:      seleccionarProveedor,
        _nlEliminar:   nlEliminarFila,
        _nlEditNombre: (i, v) => { nlFilas[i].nombre = v; nlActualizarTotal(); },
        _nlEditPeso:   (i, v) => { nlFilas[i].peso = parseFloat(v)||0; nlActualizarTotal(); },
        _nlEditPrecio: (i, v) => { nlFilas[i].precio = parseFloat(v)||0; nlActualizarTotal(); },
    };

})();
