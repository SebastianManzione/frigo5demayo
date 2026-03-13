<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cajero – Frigo 5 de Mayo</title>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
    --bg: #0f1117;
    --surface: #1a1d27;
    --surface2: #22263a;
    --border: #2e3347;
    --accent: #6366f1;
    --accent2: #4f46e5;
    --success: #16a34a;
    --warn: #d97706;
    --danger: #dc2626;
    --text: #e2e8f0;
    --muted: #8b95a8;
    --radius: 10px;
}
html, body { height: 100%; background: var(--bg); color: var(--text); font-family: 'Segoe UI', sans-serif; font-size: 14px; }

/* LAYOUT */
.app { display: grid; grid-template-rows: 52px 1fr; height: 100dvh; overflow: hidden; }
.header { background: var(--surface); border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 12px; padding: 0 16px; }
.header h1 { font-size: 15px; font-weight: 600; letter-spacing: .5px; }
.header .sep { flex: 1; }
.header .turno-badge { font-size: 12px; padding: 4px 10px; border-radius: 20px; background: var(--success); color: #fff; font-weight: 600; cursor: pointer; }
.header .turno-badge.cerrado { background: #374151; color: var(--muted); }
.header button { background: var(--surface2); border: 1px solid var(--border); color: var(--text); padding: 5px 12px; border-radius: 6px; cursor: pointer; font-size: 13px; }
.header button:hover { border-color: var(--accent); color: var(--accent); }

.main { display: grid; grid-template-columns: 1fr 420px; gap: 0; overflow: hidden; }

/* VENTAS PENDIENTES */
.panel-ventas { overflow-y: auto; padding: 12px; display: flex; flex-direction: column; gap: 8px; }
.panel-ventas .panel-title { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px; display: flex; align-items: center; gap: 8px; }
.panel-ventas .panel-title button { background: none; border: none; color: var(--accent); cursor: pointer; font-size: 11px; }

.venta-card { background: var(--surface); border: 2px solid var(--border); border-radius: var(--radius); padding: 12px 14px; cursor: pointer; transition: border-color .15s, background .15s; }
.venta-card:hover { border-color: var(--accent); background: #1e2236; }
.venta-card.selected { border-color: var(--accent); background: #1e2236; box-shadow: 0 0 0 1px var(--accent)40; }
.venta-card.parcial { border-left: 4px solid var(--warn); }
.venta-card .vc-top { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
.venta-card .vc-id { font-weight: 700; font-size: 13px; }
.venta-card .vc-hora { font-size: 11px; color: var(--muted); }
.venta-card .vc-vendedor { font-size: 12px; color: var(--muted); margin-top: 3px; display: flex; align-items: center; gap: 6px; }
.dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; flex-shrink: 0; }
.venta-card .vc-total { margin-top: 6px; display: flex; justify-content: space-between; align-items: baseline; }
.venta-card .vc-total .lbl { font-size: 11px; color: var(--muted); }
.venta-card .vc-total .val { font-size: 17px; font-weight: 800; color: #fff; }
.venta-card .vc-saldo { font-size: 11px; color: var(--warn); font-weight: 600; }
.venta-card .vc-estado { font-size: 10px; padding: 2px 6px; border-radius: 10px; background: #374151; color: var(--muted); }
.venta-card .vc-estado.parcial { background: #78350f; color: #fbbf24; }

/* PANEL COBRO */
.panel-cobro { background: var(--surface); border-left: 1px solid var(--border); display: flex; flex-direction: column; overflow: hidden; }
.cobro-empty { flex: 1; display: flex; align-items: center; justify-content: center; flex-direction: column; gap: 10px; color: var(--muted); font-size: 14px; }
.cobro-empty svg { opacity: .3; }
.cobro-header { padding: 12px 16px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 8px; }
.cobro-header .ch-id { font-weight: 700; font-size: 14px; }
.cobro-header .ch-vend { font-size: 12px; color: var(--muted); }
.cobro-header .ch-close { margin-left: auto; background: none; border: none; color: var(--muted); cursor: pointer; font-size: 18px; }
.cobro-body { flex: 1; overflow-y: auto; padding: 12px; }
.cobro-items { margin-bottom: 12px; }
.cobro-items table { width: 100%; border-collapse: collapse; font-size: 12px; }
.cobro-items thead th { color: var(--muted); font-weight: 600; text-align: left; padding: 4px 6px; border-bottom: 1px solid var(--border); }
.cobro-items tbody td { padding: 5px 6px; border-bottom: 1px solid #1e2236; }
.cobro-items tfoot td { padding: 6px; font-weight: 700; border-top: 2px solid var(--border); }
.cobro-items .text-right { text-align: right; }
.cobro-total-box { background: var(--surface2); border-radius: var(--radius); padding: 10px 14px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center; }
.cobro-total-box .ctb-lbl { font-size: 12px; color: var(--muted); }
.cobro-total-box .ctb-val { font-size: 22px; font-weight: 900; color: #fff; }
.cobro-total-box .ctb-saldo { font-size: 13px; color: var(--warn); font-weight: 700; }

.metodos-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 12px; }
.metodo-btn { border: 2px solid var(--border); background: var(--surface2); border-radius: var(--radius); padding: 10px 8px; cursor: pointer; text-align: center; transition: border-color .15s, background .15s; display: flex; flex-direction: column; align-items: center; gap: 4px; }
.metodo-btn:hover { border-color: var(--accent); }
.metodo-btn.active { border-color: var(--accent); background: #2227 3c; }
.metodo-btn .mb-nombre { font-size: 12px; font-weight: 600; }
.metodo-btn .mb-monto { font-size: 15px; font-weight: 800; color: #fff; }
.metodo-btn .mb-monto.zero { color: var(--muted); }

.pago-inputs { display: flex; flex-direction: column; gap: 8px; margin-bottom: 12px; }
.pago-input-row { display: flex; align-items: center; gap: 8px; background: var(--surface2); border: 1px solid var(--border); border-radius: 8px; padding: 8px 10px; }
.pago-input-row .pir-color { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
.pago-input-row .pir-nombre { font-size: 12px; font-weight: 600; min-width: 80px; }
.pago-input-row input { flex: 1; background: transparent; border: none; border-bottom: 1px solid var(--border); color: var(--text); font-size: 15px; font-weight: 700; text-align: right; padding: 2px 4px; outline: none; width: 90px; }
.pago-input-row input:focus { border-color: var(--accent); }
.pago-input-row .pir-ref { flex: 1.2; background: transparent; border: none; border-bottom: 1px solid var(--border); color: var(--muted); font-size: 12px; text-align: left; padding: 2px 4px; outline: none; }
.pago-input-row .pir-ref:focus { border-color: var(--accent); }

.cobro-summary { background: var(--surface2); border-radius: var(--radius); padding: 10px 14px; margin-bottom: 14px; font-size: 13px; display: flex; flex-direction: column; gap: 4px; }
.cobro-summary .cs-row { display: flex; justify-content: space-between; }
.cobro-summary .cs-row.highlight { color: #fff; font-weight: 700; }
.cobro-summary .cs-row.warn { color: var(--warn); }
.cobro-summary .cs-row.vuelto { color: #4ade80; font-size: 15px; font-weight: 800; }

.cobro-footer { padding: 12px 16px; border-top: 1px solid var(--border); display: flex; gap: 8px; }
.cobro-footer button { flex: 1; padding: 10px; border-radius: 8px; font-size: 14px; font-weight: 700; cursor: pointer; border: none; }
.btn-cobrar { background: var(--success); color: #fff; }
.btn-cobrar:hover { filter: brightness(1.1); }
.btn-cobrar:disabled { background: #374151; color: var(--muted); cursor: not-allowed; }
.btn-cancelar-cobro { background: var(--surface2); border: 1px solid var(--border) !important; color: var(--text); }

/* MODAL ARQUEO */
.modal-overlay { position: fixed; inset: 0; background: #00000088; display: flex; align-items: center; justify-content: center; z-index: 999; }
.modal-overlay.hidden { display: none; }
.modal-box { background: var(--surface); border: 1px solid var(--border); border-radius: 14px; padding: 24px; width: min(480px, 95vw); max-height: 90vh; overflow-y: auto; }
.modal-box h2 { font-size: 16px; font-weight: 700; margin-bottom: 16px; }
.form-row { margin-bottom: 14px; display: flex; flex-direction: column; gap: 4px; }
.form-row label { font-size: 12px; color: var(--muted); }
.form-row input, .form-row textarea, .form-row select { background: var(--surface2); border: 1px solid var(--border); color: var(--text); border-radius: 6px; padding: 8px 10px; font-size: 14px; width: 100%; outline: none; }
.form-row input:focus, .form-row textarea:focus { border-color: var(--accent); }
.modal-actions { display: flex; gap: 8px; margin-top: 18px; }
.modal-actions button { flex: 1; padding: 10px; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; border: none; }
.btn-primary { background: var(--accent); color: #fff; }
.btn-primary:hover { background: var(--accent2); }
.btn-secondary { background: var(--surface2); border: 1px solid var(--border); color: var(--text); }

/* ARQUEO RESUMEN */
.arqueo-metodo { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid var(--border); font-size: 13px; }
.arqueo-metodo .am-color { width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 6px; }
.arqueo-total { display: flex; justify-content: space-between; padding: 10px 0 0; font-size: 15px; font-weight: 700; }
.diferencia-pos { color: #4ade80; }
.diferencia-neg { color: #f87171; }
.diferencia-zero { color: var(--muted); }

/* Scrollbar */
::-webkit-scrollbar { width: 4px; }
::-webkit-scrollbar-track { background: transparent; }
::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

.badge-count { background: var(--danger); color: #fff; font-size: 11px; font-weight: 700; border-radius: 10px; padding: 1px 6px; }

/* EMPTY STATE */
.empty-list { color: var(--muted); text-align: center; padding: 40px 0; font-size: 13px; }
</style>
</head>
<body>
<div class="app">

  <!-- HEADER -->
  <header class="header">
    <h1>🏦 Cajero</h1>
    <span id="turno-badge" class="turno-badge cerrado" onclick="abrirModalTurno()">Sin turno</span>
    <span class="sep"></span>
    <div id="clock" style="font-size:13px;color:var(--muted);"></div>
    &nbsp;
    <button onclick="location.href='sistema/panel_central'">Panel</button>
    <button onclick="abrirModalCierre()" id="btn-cerrar-turno" style="display:none;">Cerrar Turno</button>
  </header>

  <div class="main">

    <!-- COLUMNA IZQUIERDA: ventas pendientes -->
    <div class="panel-ventas">
      <div class="panel-title">
        Ventas por cobrar <span id="badge-count" class="badge-count" style="display:none"></span>
        <span class="sep" style="flex:1"></span>
        <button onclick="cargarVentas()">↺ Actualizar</button>
      </div>
      <div id="lista-ventas"></div>
    </div>

    <!-- COLUMNA DERECHA: panel de cobro -->
    <div class="panel-cobro" id="panel-cobro">
      <div class="cobro-empty" id="cobro-empty">
        <svg width="48" height="48" fill="none" viewBox="0 0 24 24"><rect x="2" y="6" width="20" height="14" rx="2" stroke="currentColor" stroke-width="1.5"/><path d="M2 10h20" stroke="currentColor" stroke-width="1.5"/><path d="M6 15h4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
        <span>Seleccioná una venta para cobrar</span>
      </div>
      <div id="cobro-content" style="display:none;flex:1;display:none;flex-direction:column;overflow:hidden;">
        <div class="cobro-header">
          <div>
            <div class="ch-id" id="cobro-id"></div>
            <div class="ch-vend" id="cobro-vend"></div>
          </div>
          <button class="ch-close" onclick="cerrarCobro()">✕</button>
        </div>
        <div class="cobro-body">
          <div class="cobro-items" id="cobro-items-table"></div>
          <div class="cobro-total-box">
            <div>
              <div class="ctb-lbl">Total</div>
              <div class="ctb-val" id="cobro-total-val">$0.00</div>
            </div>
            <div style="text-align:right">
              <div class="ctb-lbl">Saldo</div>
              <div class="ctb-saldo" id="cobro-saldo-val">$0.00</div>
            </div>
          </div>

          <!-- Inputs por método -->
          <div class="pago-inputs" id="pago-inputs"></div>

          <!-- Resumen -->
          <div class="cobro-summary" id="cobro-summary" style="display:none">
            <div class="cs-row"><span>Subtotal a cobrar</span><span id="cs-saldo"></span></div>
            <div class="cs-row"><span>Ingresado</span><span id="cs-ingresado"></span></div>
            <div class="cs-row vuelto" id="cs-vuelto-row" style="display:none"><span>🎯 Vuelto</span><span id="cs-vuelto"></span></div>
            <div class="cs-row warn" id="cs-faltante-row" style="display:none"><span>Faltante</span><span id="cs-faltante"></span></div>
          </div>
        </div>
        <div class="cobro-footer">
          <button class="btn-cancelar-cobro" onclick="cerrarCobro()">Cancelar</button>
          <button class="btn-cobrar" id="btn-cobrar" onclick="confirmarCobro()" disabled>Cobrar</button>
        </div>
      </div>
    </div>

  </div><!-- /main -->
</div><!-- /app -->

<!-- MODAL ABRIR TURNO -->
<div class="modal-overlay hidden" id="modal-turno">
  <div class="modal-box">
    <h2>Abrir Turno de Caja</h2>
    <div class="form-row">
      <label>Nombre del cajero</label>
      <input type="text" id="inp-cajero" placeholder="Ej: María" />
    </div>
    <div class="form-row">
      <label>Fondo inicial ($)</label>
      <input type="number" id="inp-fondo" value="0" min="0" step="0.01" />
    </div>
    <div class="form-row">
      <label>Observaciones (opcional)</label>
      <textarea id="inp-obs-apertura" rows="2" placeholder=""></textarea>
    </div>
    <div class="modal-actions">
      <button class="btn-secondary" onclick="cerrarModalTurno()">Cancelar</button>
      <button class="btn-primary" onclick="abrirTurno()">Abrir Turno</button>
    </div>
  </div>
</div>

<!-- MODAL CERRAR TURNO / ARQUEO -->
<div class="modal-overlay hidden" id="modal-cierre">
  <div class="modal-box">
    <h2>Cierre de Turno</h2>
    <div id="arqueo-resumen"></div>
    <div class="form-row" style="margin-top:14px;">
      <label>Efectivo contado ($)</label>
      <input type="number" id="inp-efectivo-contado" value="0" min="0" step="0.01" oninput="actualizarDiferencia()" />
    </div>
    <div id="diferencia-box" style="font-size:14px;font-weight:700;padding:6px 0;"></div>
    <div class="form-row">
      <label>Observaciones (opcional)</label>
      <textarea id="inp-obs-cierre" rows="2"></textarea>
    </div>
    <div class="modal-actions">
      <button class="btn-secondary" onclick="cerrarModalCierre()">Cancelar</button>
      <button class="btn-primary" onclick="cerrarTurno()">Confirmar Cierre</button>
    </div>
  </div>
</div>

<script>
const API = 'http://localhost/frigo5demayo/api_servidor.php';
let turnoActual = null;
let ventaSeleccionada = null;
let metodosPago = [];
let montosPago = {};
let ventasPendientes = [];

// Reloj
const clock = document.getElementById('clock');
setInterval(() => { clock.textContent = new Date().toLocaleTimeString('es-AR'); }, 1000);

// ========================
// INICIALIZACIÓN
// ========================
async function init() {
    await Promise.all([cargarMetodosPago(), cargarEstadoTurno(), cargarVentas()]);
    setInterval(cargarVentas, 8000);
}

async function api(action, params = {}, method = 'GET') {
    const url = API + '?action=' + action;
    const opts = { headers: { 'Content-Type': 'application/json' } };
    if (method === 'POST') {
        opts.method = 'POST';
        opts.body = JSON.stringify(params);
    } else {
        const qs = Object.entries(params).map(([k, v]) => `${k}=${encodeURIComponent(v)}`).join('&');
        return fetch(url + (qs ? '&' + qs : '')).then(r => r.json());
    }
    return fetch(url, opts).then(r => r.json());
}

// ========================
// MÉTODOS DE PAGO
// ========================
async function cargarMetodosPago() {
    const res = await api('metodos_pago');
    if (res.success) metodosPago = res.data;
}

// ========================
// TURNO
// ========================
async function cargarEstadoTurno() {
    const res = await api('estado_turno');
    turnoActual = res.success ? res.data : null;
    renderTurno();
}

function renderTurno() {
    const badge = document.getElementById('turno-badge');
    const btnCerrar = document.getElementById('btn-cerrar-turno');
    if (turnoActual) {
        badge.className = 'turno-badge';
        badge.textContent = '✓ Turno: ' + turnoActual.nombre_cajero;
        btnCerrar.style.display = '';
    } else {
        badge.className = 'turno-badge cerrado';
        badge.textContent = 'Sin turno – click para abrir';
        btnCerrar.style.display = 'none';
    }
}

function abrirModalTurno() {
    if (turnoActual) return;
    document.getElementById('modal-turno').classList.remove('hidden');
    document.getElementById('inp-cajero').focus();
}
function cerrarModalTurno() {
    document.getElementById('modal-turno').classList.add('hidden');
}

async function abrirTurno() {
    const nombre = document.getElementById('inp-cajero').value.trim();
    const fondo  = parseFloat(document.getElementById('inp-fondo').value) || 0;
    const obs    = document.getElementById('inp-obs-apertura').value.trim();
    if (!nombre) { Swal.fire({ icon: 'warning', title: 'Ingresá el nombre del cajero', background: '#1a1d27', color: '#e2e8f0' }); return; }
    const res = await api('abrir_turno', { nombre_cajero: nombre, fondo_inicial: fondo, observaciones_apertura: obs }, 'POST');
    if (res.success) {
        turnoActual = res.data;
        renderTurno();
        cerrarModalTurno();
        Swal.fire({ icon: 'success', title: 'Turno abierto', timer: 1500, showConfirmButton: false, background: '#1a1d27', color: '#e2e8f0' });
    } else {
        Swal.fire({ icon: 'error', title: res.error || 'Error', background: '#1a1d27', color: '#e2e8f0' });
    }
}

// ========================
// CIERRE
// ========================
let datosArqueo = null;

async function abrirModalCierre() {
    if (!turnoActual) return;
    const res = await api('estado_turno');
    if (!res.success || !res.data) return;
    const t = res.data;
    datosArqueo = t;

    const efSistema = (t.totales_por_metodo || []).find(m => m.codigo === 'efectivo')?.total ?? 0;
    const efSistemaConFondo = efSistema + parseFloat(t.fondo_inicial ?? 0);

    document.getElementById('inp-efectivo-contado').value = efSistemaConFondo.toFixed(2);

    let html = '<div style="margin-bottom:10px"><div style="font-size:11px;color:var(--muted);margin-bottom:8px;text-transform:uppercase;letter-spacing:1px;">Totales del turno</div>';
    (t.totales_por_metodo || []).forEach(m => {
        html += `<div class="arqueo-metodo"><span><span class="am-color" style="background:${m.color_hex||'#667EEA'}"></span>${m.nombre}</span><span>$${fmt(m.total)}</span></div>`;
    });
    html += `<div class="arqueo-total"><span>Total cobrado</span><span>$${fmt(t.gran_total)}</span></div>`;
    html += `<div style="font-size:11px;color:var(--muted);margin-top:8px;">Fondo inicial: $${fmt(t.fondo_inicial)} | Ventas: ${t.ventas_cobradas}</div></div>`;
    html += `<div style="font-size:11px;color:var(--muted);margin-bottom:6px;">Efectivo esperado (sistema + fondo): <strong>$${fmt(efSistemaConFondo)}</strong></div>`;
    document.getElementById('arqueo-resumen').innerHTML = html;
    actualizarDiferencia();
    document.getElementById('modal-cierre').classList.remove('hidden');
}
function cerrarModalCierre() { document.getElementById('modal-cierre').classList.add('hidden'); }

function actualizarDiferencia() {
    if (!datosArqueo) return;
    const efSistema = ((datosArqueo.totales_por_metodo || []).find(m => m.codigo === 'efectivo')?.total ?? 0) + parseFloat(datosArqueo.fondo_inicial ?? 0);
    const contado = parseFloat(document.getElementById('inp-efectivo-contado').value) || 0;
    const dif = contado - efSistema;
    const box = document.getElementById('diferencia-box');
    const cls = dif > 0 ? 'diferencia-pos' : dif < 0 ? 'diferencia-neg' : 'diferencia-zero';
    box.innerHTML = `Diferencia: <span class="${cls}">${dif >= 0 ? '+' : ''}$${fmt(dif)}</span>`;
}

async function cerrarTurno() {
    if (!turnoActual) return;
    const efectivo = parseFloat(document.getElementById('inp-efectivo-contado').value) || 0;
    const obs = document.getElementById('inp-obs-cierre').value.trim();
    const res = await api('cerrar_turno', { id_turno_caja: turnoActual.id_turno_caja, efectivo_contado: efectivo, observaciones_cierre: obs }, 'POST');
    if (res.success) {
        const d = res.data;
        cerrarModalCierre();
        turnoActual = null;
        renderTurno();
        cargarVentas();
        const difClass = d.diferencia > 0 ? 'diferencia-pos' : d.diferencia < 0 ? 'diferencia-neg' : 'diferencia-zero';
        let metHtml = (d.totales_por_metodo || []).map(m => `<tr><td>${m.nombre}</td><td style="text-align:right;font-weight:700">$${fmt(m.total)}</td></tr>`).join('');
        await Swal.fire({
            title: 'Turno cerrado',
            icon: 'success',
            background: '#1a1d27',
            color: '#e2e8f0',
            html: `<table style="width:100%;font-size:13px;margin-bottom:10px">${metHtml}
                       <tr style="border-top:2px solid #2e3347"><td><strong>Total</strong></td><td style="text-align:right;font-weight:800">$${fmt(d.gran_total)}</td></tr>
                   </table>
                   <div style="font-size:13px">Diferencia: <strong class="${difClass}">${d.diferencia>=0?'+':''}$${fmt(d.diferencia)}</strong></div>`,
          confirmButtonText: 'OK',
        });
    } else {
        Swal.fire({ icon: 'error', title: res.error || 'Error', background: '#1a1d27', color: '#e2e8f0' });
    }
}

// ========================
// LISTA DE VENTAS
// ========================
async function cargarVentas() {
    const res = await api('ventas_pendientes', { solo_hoy: 0 });
    if (!res.success) return;
    ventasPendientes = res.data;
    renderVentas();
}

function renderVentas() {
    const el = document.getElementById('lista-ventas');
    const badge = document.getElementById('badge-count');
    if (!ventasPendientes.length) {
        el.innerHTML = '<div class="empty-list">No hay ventas pendientes de cobro</div>';
        badge.style.display = 'none';
        return;
    }
    badge.style.display = '';
    badge.textContent = ventasPendientes.length;

    el.innerHTML = ventasPendientes.map(v => {
        const hora = v.created_at ? v.created_at.substring(11, 16) : '';
        const esParcial = v.estado_cobro === 'parcial';
        const sel = ventaSeleccionada?.venta_id === v.venta_id ? ' selected' : '';
        return `<div class="venta-card${esParcial ? ' parcial' : ''}${sel}" onclick="seleccionarVenta('${v.venta_id}')">
          <div class="vc-top">
            <span class="vc-id">${v.venta_id}</span>
            <span class="vc-hora">${hora}</span>
            <span class="vc-estado${esParcial ? ' parcial' : ''}">${esParcial ? 'Parcial' : 'Pendiente'}</span>
          </div>
          <div class="vc-vendedor"><span class="dot" style="background:${v.color_hex||'#667EEA'}"></span>${v.vendedor_cierre} · ${v.items_count} ítem${v.items_count !== 1 ? 's' : ''}</div>
          <div class="vc-total">
            <span class="lbl">Total</span>
            <span class="val">$${fmt(v.total)}</span>
          </div>
          ${esParcial ? `<div class="vc-saldo">Saldo: $${fmt(v.saldo_pendiente)}</div>` : ''}
        </div>`;
    }).join('');
}

// ========================
// PANEL DE COBRO
// ========================
async function seleccionarVenta(ventaId) {
    const venta = ventasPendientes.find(v => v.venta_id === ventaId);
    if (!venta) return;

    const det = await api('venta_detalle', { venta_id: ventaId });
    if (!det.success) return;

    ventaSeleccionada = { ...venta, ...det.data };
    montosPago = {};
    renderCobro();
    renderVentas(); // re-pintar selección
}

function cerrarCobro() {
    ventaSeleccionada = null;
    document.getElementById('cobro-empty').style.display = '';
    const cc = document.getElementById('cobro-content');
    cc.style.display = 'none';
    renderVentas();
}

function renderCobro() {
    if (!ventaSeleccionada) return;
    const v = ventaSeleccionada;
    document.getElementById('cobro-empty').style.display = 'none';
    const cc = document.getElementById('cobro-content');
    cc.style.cssText = 'display:flex;flex:1;flex-direction:column;overflow:hidden;';

    document.getElementById('cobro-id').textContent = v.venta_id;
    document.getElementById('cobro-vend').textContent = v.vendedor_cierre;

    const saldo = v.estado_cobro === 'parcial' ? v.saldo_pendiente : v.total;

    document.getElementById('cobro-total-val').textContent = '$' + fmt(v.total);
    document.getElementById('cobro-saldo-val').textContent = '$' + fmt(saldo);

    // Tabla items
    const activos = v.activos || [];
    let tableHtml = '<table><thead><tr><th>Producto</th><th class="text-right">Cant</th><th class="text-right">$</th></tr></thead><tbody>';
    activos.forEach(i => {
        tableHtml += `<tr><td>${i.nombre}</td><td class="text-right">${parseFloat(i.cantidad).toFixed(3)}</td><td class="text-right">$${fmt(i.subtotal)}</td></tr>`;
    });
    tableHtml += `</tbody><tfoot><tr><td colspan="2" class="text-right">Total</td><td class="text-right">$${fmt(v.total)}</td></tr></tfoot></table>`;
    document.getElementById('cobro-items-table').innerHTML = tableHtml;

    // Inputs pago
    let inputsHtml = '<div style="font-size:11px;color:var(--muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:6px;">Forma de pago</div>';
    metodosPago.forEach(m => {
        const val = montosPago[m.id_metodo_pago] ?? '';
        const ref = (montosPago['ref_' + m.id_metodo_pago] ?? '');
        const refInput = m.requiere_referencia
            ? `<input class="pir-ref" type="text" placeholder="Referencia" value="${ref}" data-ref="${m.id_metodo_pago}" oninput="guardarRef(this)" />`
            : '';
        inputsHtml += `<div class="pago-input-row">
          <span class="pir-color" style="background:${m.color_hex||'#667EEA'}"></span>
          <span class="pir-nombre">${m.nombre}</span>
          ${refInput}
          <input type="number" min="0" step="0.01" placeholder="$0.00" value="${val}" data-metodo="${m.id_metodo_pago}" oninput="actualizarPago(this)" />
        </div>`;
    });
    document.getElementById('pago-inputs').innerHTML = inputsHtml;
    actualizarResumen();
}

function guardarRef(el) {
    montosPago['ref_' + el.dataset.ref] = el.value;
}

function actualizarPago(el) {
    const id = parseInt(el.dataset.metodo);
    const val = parseFloat(el.value) || 0;
    if (val > 0) montosPago[id] = val; else delete montosPago[id];
    actualizarResumen();
}

function actualizarResumen() {
    if (!ventaSeleccionada) return;
    const saldo = ventaSeleccionada.estado_cobro === 'parcial' ? ventaSeleccionada.saldo_pendiente : ventaSeleccionada.total;
    let total = 0;
    Object.entries(montosPago).forEach(([k, v]) => { if (!isNaN(parseInt(k))) total += parseFloat(v) || 0; });
    total = Math.round(total * 100) / 100;
    const vuelto = Math.max(0, Math.round((total - saldo) * 100) / 100);
    const faltante = Math.max(0, Math.round((saldo - total) * 100) / 100);

    const summary = document.getElementById('cobro-summary');
    summary.style.display = total > 0 ? '' : 'none';
    document.getElementById('cs-saldo').textContent = '$' + fmt(saldo);
    document.getElementById('cs-ingresado').textContent = '$' + fmt(total);

    const rowVuelto = document.getElementById('cs-vuelto-row');
    const rowFaltante = document.getElementById('cs-faltante-row');
    rowVuelto.style.display = vuelto > 0 ? '' : 'none';
    rowFaltante.style.display = faltante > 0 ? '' : 'none';
    document.getElementById('cs-vuelto').textContent = '$' + fmt(vuelto);
    document.getElementById('cs-faltante').textContent = '$' + fmt(faltante);

    const btn = document.getElementById('btn-cobrar');
    btn.disabled = total <= 0;
    btn.textContent = vuelto > 0 ? `Cobrar · vuelto $${fmt(vuelto)}` : 'Cobrar';
}

async function confirmarCobro() {
    if (!ventaSeleccionada || !turnoActual) {
        if (!turnoActual) {
            Swal.fire({ icon: 'warning', title: 'Abrí un turno antes de cobrar', background: '#1a1d27', color: '#e2e8f0' });
            return;
        }
    }
    const saldo = ventaSeleccionada.estado_cobro === 'parcial' ? ventaSeleccionada.saldo_pendiente : ventaSeleccionada.total;
    const pagosArr = [];
    let total = 0;
    Object.entries(montosPago).forEach(([k, v]) => {
        const idM = parseInt(k);
        if (!isNaN(idM) && idM > 0) {
            const monto = parseFloat(v) || 0;
            if (monto > 0) {
                const ref = montosPago['ref_' + k] || '';
                pagosArr.push({ id_metodo_pago: idM, monto: monto, referencia: ref });
                total += monto;
            }
        }
    });
    if (pagosArr.length === 0) return;
    const vuelto = Math.max(0, Math.round((total - saldo) * 100) / 100);
    const faltante = Math.max(0, Math.round((saldo - total) * 100) / 100);

    const confirm = await Swal.fire({
        title: '¿Confirmar cobro?',
        html: `Total: <strong>$${fmt(saldo)}</strong><br>Ingresado: <strong>$${fmt(total)}</strong>` + (vuelto > 0 ? `<br>Vuelto: <strong style="color:#4ade80">$${fmt(vuelto)}</strong>` : '') + (faltante > 0 ? `<br><span style="color:#d97706">Pago parcial: saldo $${fmt(faltante)}</span>` : ''),
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Cobrar',
        cancelButtonText: 'Revisar',
        background: '#1a1d27',
        color: '#e2e8f0',
    });
    if (!confirm.isConfirmed) return;

    const res = await api('cobrar_venta', {
        venta_id: ventaSeleccionada.venta_id,
        id_turno_caja: turnoActual ? turnoActual.id_turno_caja : 0,
        nombre_cajero: turnoActual ? turnoActual.nombre_cajero : '',
        pagos: pagosArr,
    }, 'POST');

    if (res.success) {
        let msg = `Estado: <strong style="color:#4ade80">${res.data.estado_cobro === 'pagado' ? 'Pagado' : 'Parcial'}</strong>`;
        if (vuelto > 0) msg += `<br><strong style="color:#4ade80;font-size:18px">Vuelto: $${fmt(vuelto)}</strong>`;
        await Swal.fire({ title: '¡Cobrado!', html: msg, icon: 'success', background: '#1a1d27', color: '#e2e8f0', timer: 3000, showConfirmButton: false });
        ventaSeleccionada = null;
        montosPago = {};
        document.getElementById('cobro-empty').style.display = '';
        document.getElementById('cobro-content').style.display = 'none';
        cargarVentas();
        cargarEstadoTurno();
    } else {
        Swal.fire({ icon: 'error', title: res.error || 'Error al cobrar', background: '#1a1d27', color: '#e2e8f0' });
    }
}

// ========================
// UTILS
// ========================
function fmt(n) {
    return parseFloat(n || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// ========================
// ARRANQUE
// ========================
init();
</script>
</body>
</html>
