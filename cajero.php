<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Cajero – Frigo 5 de Mayo</title>
<script src="sistema/js/sweetalert2.all.min.js"></script>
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

.main { display: grid; grid-template-columns: 1fr; gap: 0; overflow: hidden; }

/* VENTAS PENDIENTES */
.panel-ventas { overflow-y: auto; padding: 12px; display: flex; flex-direction: column; gap: 8px; }
.panel-ventas .panel-title { font-size: 12px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px; display: flex; align-items: center; gap: 8px; }
.panel-ventas .panel-title button { background: none; border: none; color: var(--accent); cursor: pointer; font-size: 11px; }
.scan-ticket-row { display: flex; gap: 8px; margin-bottom: 10px; }
.scan-ticket-row input { flex: 1; background: var(--surface2); border: 1px solid var(--border); color: var(--text); border-radius: 8px; padding: 8px 10px; font-size: 13px; outline: none; }
.scan-ticket-row input:focus { border-color: var(--accent); }
.scan-ticket-row button { background: var(--surface2); border: 1px solid var(--border); color: var(--text); border-radius: 8px; padding: 0 12px; cursor: pointer; font-size: 12px; }
.scan-ticket-row button:hover { border-color: var(--accent); color: var(--accent); }

.swal2-popup.scan-swal-lg { width: min(92vw, 760px) !important; border: 1px solid #2e3347; }
.swal2-popup.scan-swal-lg .swal2-title { font-size: clamp(22px, 3.2vw, 34px); line-height: 1.15; }
.swal2-popup.scan-swal-lg .swal2-html-container,
.swal2-popup.scan-swal-lg .swal2-content { font-size: clamp(16px, 2vw, 20px); }
.swal2-popup.scan-swal-lg .swal2-icon { transform: scale(1.2); }
.swal2-popup.scan-swal-lg .swal2-confirm { font-size: 16px; padding: 10px 18px; }

.prep-panel-title { font-size: 11px; color: var(--muted); text-transform: uppercase; letter-spacing: 1px; margin: 6px 0 6px; display: flex; align-items: center; gap: 8px; }
.prep-card { border-left: 4px solid #16a34a; margin-bottom: 8px; }
.prep-chip { font-size: 11px; background: #14532d; color: #86efac; border-radius: 6px; padding: 3px 8px; display: inline-block; margin-top: 8px; }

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
.panel-cobro { background: var(--surface); border-left: 1px solid var(--border); display: none; flex-direction: column; overflow: hidden; }
#cobro-modal-backdrop { display: none; position: fixed; inset: 0; z-index: 997; background: rgba(0,0,0,.6); }
#cobro-modal-backdrop.open { display: block; }
.panel-cobro.en-modal {
  display: flex;
  position: fixed;
  top: 58px;
  left: 50%;
  transform: translateX(-50%);
  width: min(860px, 96vw);
  height: calc(100vh - 76px);
  border: 1px solid var(--border);
  border-radius: 14px;
  box-shadow: 0 28px 70px rgba(2, 6, 23, .62);
  z-index: 998;
}

@media (max-height: 760px) {
  .panel-cobro.en-modal {
    top: 52px;
    height: calc(100vh - 64px);
  }
}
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
        <button type="button" onclick="borrarTodosPedidosCancelados()" style="background:#7f1d1d;border:1px solid #dc2626;color:#fecaca;border-radius:6px;padding:3px 8px;font-size:11px;font-weight:700;cursor:pointer;" title="Borrar y purgar todos los pedidos cancelados">&#128465; Borrar cancelados</button>
      </div>
      <div class="scan-ticket-row">
        <input id="scan-ticket" type="text" placeholder="Escanear ticket venta o lote" onkeydown="onScanTicketKeydown(event)" />
        <button onclick="buscarPorTicketInput()">Buscar</button>
      </div>

      <div class="prep-panel-title">
        <span>Preparados (últimos antes de cobro)</span>
        <span id="badge-preparados" class="badge-count" style="display:none;background:#16a34a;"></span>
      </div>
      <div id="lista-preparados"></div>

      <div id="banner-lotes-root" style="display:none;background:linear-gradient(90deg,#065f46 0%,#047857 100%);color:#fff;padding:10px 14px;border-radius:8px;margin:8px 0 10px;border:1px solid #10b981;box-shadow:0 2px 8px rgba(16,185,129,0.25);">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
          <div style="display:flex;align-items:center;gap:8px;">
            <span style="font-size:20px;">📦</span>
            <div>
              <strong style="font-size:13px;display:block;" id="banner-lotes-root-titulo">Hay 1 lote de ingreso pendiente</strong>
              <small style="color:#a7f3d0;font-size:11px;" id="banner-lotes-root-sub">Listo para procesar en cajero completo</small>
            </div>
          </div>
          <button type="button" onclick="location.href='sistema/cajero.php'" style="background:#fff;color:#065f46;font-weight:800;border:none;padding:6px 14px;border-radius:6px;cursor:pointer;font-size:12px;white-space:nowrap;">Procesar en Cajero &rarr;</button>
        </div>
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
    <div id="cobro-modal-backdrop" onclick="cerrarCobro()"></div>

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
const API = 'api_servidor.php';
let turnoActual = null;
let ventaSeleccionada = null;
let metodosPago = [];
let montosPago = {};
let ventasPendientes = [];
let lotesIngresoPendientes = [];
let pedidosPreparadosCajero = [];
let pedidoPrepActivoId = null;

// Reloj
const clock = document.getElementById('clock');
setInterval(() => { clock.textContent = new Date().toLocaleTimeString('es-AR'); }, 1000);

// ========================
// INICIALIZACIÓN
// ========================
async function init() {
    const habilitar = () => {
      if (!scanAudioHabilitado) habilitarAudioEscaneo();
    };
    document.addEventListener('keydown', habilitar, { passive: true });
    document.addEventListener('mousedown', habilitar, { passive: true });
    document.addEventListener('touchstart', habilitar, { passive: true });

    await Promise.all([cargarMetodosPago(), cargarEstadoTurno(), cargarVentas(), cargarPedidosPreparados(), cargarLotesIngresoPendientesRoot()]);
    setInterval(() => {
      cargarVentas();
      cargarPedidosPreparados();
      cargarLotesIngresoPendientesRoot();
    }, 8000);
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

async function cargarLotesIngresoPendientesRoot() {
  try {
    const res = await api('ingreso_lotes_pendientes');
    if (!res || !res.success) {
      lotesIngresoPendientes = [];
      renderBannerLotesRoot();
      return;
    }
    const data = res.data;
    if (Array.isArray(data)) {
      lotesIngresoPendientes = data;
    } else if (data && Array.isArray(data.lotes)) {
      lotesIngresoPendientes = data.lotes;
    } else {
      lotesIngresoPendientes = [];
    }
    renderBannerLotesRoot();
  } catch (e) {
    lotesIngresoPendientes = [];
    renderBannerLotesRoot();
  }
}

function renderBannerLotesRoot() {
  const banner = document.getElementById('banner-lotes-root');
  if (!banner) return;
  const count = Array.isArray(lotesIngresoPendientes) ? lotesIngresoPendientes.length : 0;
  if (count <= 0) {
    banner.style.display = 'none';
    return;
  }
  banner.style.display = 'block';

  const cardsHtml = lotesIngresoPendientes.map(l => {
    const idLote = l.idLote || l.id_lote || 0;
    const prov = l.nombreProveedor || (l.idProveedor ? ('Prov #' + l.idProveedor) : 'Sin proveedor asignado');
    const kg = fmtCant(l.cantidadTotal || l.cantidad_total || 0);
    const cantItems = l.cantItems || l.cant_items || 0;
    const pc = l.pc_id || 'balanza';
    const esAbierto = String(l.estado || '').toLowerCase() === 'abierto';
    const badgeEstado = esAbierto
      ? `<span style="background:rgba(245,158,11,0.25);color:#facc15;border:1px solid #f59e0b;font-weight:700;padding:1px 6px;border-radius:4px;font-size:10px;text-transform:uppercase;margin-left:6px;">⚖️ Abierto</span>`
      : `<span style="background:rgba(16,185,129,0.25);color:#34d399;border:1px solid #10b981;font-weight:700;padding:1px 6px;border-radius:4px;font-size:10px;text-transform:uppercase;margin-left:6px;">📦 Cerrado</span>`;
    return `
      <div style="background:#1e293b;border:1px solid #334155;border-radius:8px;padding:10px 12px;margin-top:8px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
        <div>
          <div style="font-weight:800;font-size:14px;color:#e2e8f0;">Lote #${idLote}${badgeEstado} · <span style="color:#a7f3d0;">${kg} kg</span> <small style="color:#94a3b8;">(${cantItems} ítems · PC: ${escapeHtml(pc)})</small></div>
          <div style="font-size:12px;color:#94a3b8;margin-top:2px;">Prestador / Proveedor: <strong style="color:#f8fafc;">${escapeHtml(prov)}</strong></div>
        </div>
        <div style="display:flex;gap:8px;">
          <button type="button" onclick="location.href='sistema/cajero.php?sec=ingresos&lote=${idLote}&modo=editar'" style="background:#334155;color:#e2e8f0;border:1px solid #475569;font-weight:700;padding:6px 12px;border-radius:6px;cursor:pointer;font-size:12px;">✏️ Editar Lote #${idLote}</button>
          <button type="button" onclick="location.href='sistema/cajero.php?sec=ingresos&lote=${idLote}'" style="background:#16a34a;color:#fff;border:none;font-weight:800;padding:6px 14px;border-radius:6px;cursor:pointer;font-size:12px;">⚡ ${esAbierto ? 'Cerrar y Procesar' : 'Procesar'} Lote #${idLote}</button>
        </div>
      </div>
    `;
  }).join('');

  banner.innerHTML = `
    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;border-bottom:1px solid rgba(255,255,255,0.15);padding-bottom:6px;">
      <div style="display:flex;align-items:center;gap:8px;">
        <span style="font-size:20px;">📦</span>
        <div>
          <strong style="font-size:13px;display:block;color:#fff;">${count === 1 ? 'Hay 1 lote de ingreso pendiente' : `Hay ${count} lotes de ingreso pendientes`}</strong>
          <small style="color:#a7f3d0;font-size:11px;">Podés editar el prestador / kg o procesarlo en el stock del cajero</small>
        </div>
      </div>
      <button type="button" onclick="location.href='sistema/cajero.php?sec=ingresos'" style="background:#fff;color:#065f46;font-weight:800;border:none;padding:5px 12px;border-radius:6px;cursor:pointer;font-size:11px;white-space:nowrap;">Abrir sección ingresos &rarr;</button>
    </div>
    ${cardsHtml}
  `;
}

async function cargarPedidosPreparados() {
  try {
    const res = await fetch('sistema/ctrl/ctrl_pedidos_preparacion.php?action=obtener_pedidos', { cache: 'no-store' });
    const data = await res.json();
    if (!data || !data.success) return;
    pedidosPreparadosCajero = (data.data || []).filter(p => String(p.estado || '').toLowerCase() === 'preparado');
    renderPedidosPreparados();
  } catch (e) {
    // noop
  }
}

function renderPedidosPreparados() {
  const el = document.getElementById('lista-preparados');
  const badge = document.getElementById('badge-preparados');
  if (!el || !badge) return;

  const count = Array.isArray(pedidosPreparadosCajero) ? pedidosPreparadosCajero.length : 0;
  badge.textContent = count > 0 ? String(count) : '';
  badge.style.display = count > 0 ? '' : 'none';

  if (!count) {
    el.innerHTML = '<div class="empty-list" style="padding:10px 0 12px;">Sin pedidos preparados</div>';
    return;
  }

  el.innerHTML = pedidosPreparadosCajero.map(p => {
    const items = (p.detalle || []).slice(0, 3).map(i =>
      `<div style="font-size:12px;color:var(--muted);padding:2px 0;">• ${escapeHtml(String(i.nombre || 'Producto'))}: <strong>${fmtCant(i.cantidad || 0)}</strong></div>`
    ).join('');
    const restante = Math.max(0, (p.detalle || []).length - 3);
    return `<div class="venta-card prep-card" onclick="cargarPedidoEnCajero(${parseInt(p.idPedidoPrep || 0, 10) || 0})">
      <div class="vc-top">
        <span class="vc-id">${escapeHtml(String(p.codPedido || 'PEDIDO'))}</span>
        <span class="vc-hora">Preparado ✓</span>
      </div>
      <div class="vc-vendedor">${escapeHtml(String(p.nombreCliente || 'Cliente'))}</div>
      ${items}
      ${restante > 0 ? `<div style="font-size:11px;color:var(--muted);">+${restante} producto(s)</div>` : ''}
      <div class="vc-total"><span class="lbl">Total estimado</span><span class="val">$${fmt(p.total)}</span></div>
      <span class="prep-chip">Tocá para transformar en venta</span>
      <button type="button" onclick="event.stopPropagation();cancelarPedidoPendiente(${parseInt(p.idPedidoPrep || 0, 10)})" style="margin-top:6px;width:100%;background:#3f1d1d;border:1px solid #7f1d1d;color:#fecaca;border-radius:6px;padding:4px 8px;font-size:11px;cursor:pointer;">&#10005; Cancelar pedido</button>
    </div>`;
  }).join('');
}

async function cargarPedidoEnCajero(idPedidoPrep) {
  idPedidoPrep = parseInt(idPedidoPrep, 10) || 0;
  if (idPedidoPrep <= 0) return;

  try {
    const fd = new FormData();
    fd.append('action', 'crear_balmanz_venta');
    fd.append('idPedidoPrep', String(idPedidoPrep));

    const res = await fetch('sistema/ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fd });
    const data = await res.json();

    if (!data || !data.success || !data.data || !data.data.venta_id) {
      await Swal.fire({ icon: 'error', title: data?.error || 'No se pudo transformar el pedido', background: '#1a1d27', color: '#e2e8f0' });
      return;
    }

    pedidoPrepActivoId = idPedidoPrep;
    await cargarVentas();
    await cargarPedidosPreparados();
    await seleccionarVenta(String(data.data.venta_id), { desdePedidoPrep: true });
  } catch (e) {
    await Swal.fire({ icon: 'error', title: 'Error de red', text: 'No se pudo conectar con el servidor', background: '#1a1d27', color: '#e2e8f0' });
  }
}

function normalizarTicketCodigo(raw) {
  return String(raw || '').trim().toUpperCase();
}

let scanAudioCtx = null;
let scanAudioHabilitado = false;
let scanAudioFallback = { ok: null, error: null };

function crearAudioBeepFallback(tipo = 'ok') {
  const sampleRate = 22050;
  const frecuencia = tipo === 'error' ? 260 : 1080;
  const durMs = tipo === 'error' ? 220 : 160;
  const totalMuestras = Math.max(1, Math.floor(sampleRate * durMs / 1000));
  const dataSize = totalMuestras * 2;
  const buffer = new ArrayBuffer(44 + dataSize);
  const view = new DataView(buffer);

  const escribir = (offset, str) => {
    for (let i = 0; i < str.length; i += 1) {
      view.setUint8(offset + i, str.charCodeAt(i));
    }
  };

  escribir(0, 'RIFF');
  view.setUint32(4, 36 + dataSize, true);
  escribir(8, 'WAVE');
  escribir(12, 'fmt ');
  view.setUint32(16, 16, true);
  view.setUint16(20, 1, true);
  view.setUint16(22, 1, true);
  view.setUint32(24, sampleRate, true);
  view.setUint32(28, sampleRate * 2, true);
  view.setUint16(32, 2, true);
  view.setUint16(34, 16, true);
  escribir(36, 'data');
  view.setUint32(40, dataSize, true);

  for (let i = 0; i < totalMuestras; i += 1) {
    const t = i / sampleRate;
    const env = Math.min(1, i / (sampleRate * 0.01)) * (1 - (i / totalMuestras));
    const sample = Math.sin(2 * Math.PI * frecuencia * t) * env * 0.95;
    view.setInt16(44 + (i * 2), Math.max(-1, Math.min(1, sample)) * 32767, true);
  }

  const blob = new Blob([buffer], { type: 'audio/wav' });
  const audio = new Audio(URL.createObjectURL(blob));
  audio.preload = 'auto';
  audio.volume = 1;
  return audio;
}

function reproducirFallbackEscaneo(tipo = 'ok') {
  try {
    if (!scanAudioFallback[tipo]) {
      scanAudioFallback[tipo] = crearAudioBeepFallback(tipo);
    }
    const a = scanAudioFallback[tipo];
    a.currentTime = 0;
    const p = a.play();
    if (p && typeof p.catch === 'function') p.catch(() => {});
  } catch (e) {
    // Silencioso si no soporta reproduccion programatica.
  }
}

function habilitarAudioEscaneo() {
  try {
    const Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) return;
    if (!scanAudioCtx) scanAudioCtx = new Ctx();
    if (scanAudioCtx.state === 'suspended' || scanAudioCtx.state === 'interrupted') {
      scanAudioCtx.resume().catch(() => {});
    }
    if (!scanAudioFallback.ok) scanAudioFallback.ok = crearAudioBeepFallback('ok');
    if (!scanAudioFallback.error) scanAudioFallback.error = crearAudioBeepFallback('error');
    scanAudioHabilitado = true;
  } catch (e) {
    // No cortar flujo si WebAudio no esta disponible.
  }
}

function emitirBeepEscaneo(ctx, tipo = 'ok') {
  const inicio = ctx.currentTime + 0.02;
  const notas = tipo === 'error' ? [240, 180] : [980, 1320];
  notas.forEach((freq, idx) => {
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    const t0 = inicio + (idx * 0.16);
    const t1 = t0 + 0.2;
    osc.type = 'square';
    osc.frequency.setValueAtTime(freq, t0);
    gain.gain.setValueAtTime(0.0001, t0);
    gain.gain.exponentialRampToValueAtTime(0.45, t0 + 0.02);
    gain.gain.exponentialRampToValueAtTime(0.0001, t1);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start(t0);
    osc.stop(t1 + 0.04);
  });
}

function reproducirAvisoEscaneo(tipo = 'ok') {
  try {
    habilitarAudioEscaneo();
    if (!scanAudioCtx) {
      reproducirFallbackEscaneo(tipo);
      return;
    }
    const ctx = scanAudioCtx;
    if (ctx.state === 'running') {
      emitirBeepEscaneo(ctx, tipo);
      return;
    }
    reproducirFallbackEscaneo(tipo);
    ctx.resume().then(() => emitirBeepEscaneo(ctx, tipo)).catch(() => {});
  } catch (e) {
    // Si el navegador bloquea audio automático, seguimos sin cortar flujo.
    reproducirFallbackEscaneo(tipo);
  }
}

function alertaEscaneo(opts) {
  return Swal.fire(Object.assign({
    background: '#1a1d27',
    color: '#e2e8f0',
    customClass: { popup: 'scan-swal-lg' }
  }, opts || {}));
}

function extraerIdLoteDesdeCodigo(raw) {
  const codigo = normalizarTicketCodigo(raw);
  const match = codigo.match(/^LOTE[-\s]?(\d+)$/i);
  if (match) return parseInt(match[1], 10) || 0;
  if (/^\d+$/.test(codigo)) return parseInt(codigo, 10) || 0;
  return 0;
}

async function buscarLoteIngresoPorCodigo(codigoRaw) {
  const idLote = extraerIdLoteDesdeCodigo(codigoRaw);
  if (!idLote) return false;

  const res = await api('ingreso_lote_detalle', { idLote: idLote });
  const data = res && res.data ? res.data : null;
  const lote = data && data.lote ? data.lote : null;
  const items = data && Array.isArray(data.items) ? data.items : [];
  const totales = data && data.totales ? data.totales : {};

  if (!res.success || !lote) {
    reproducirAvisoEscaneo('error');
    await alertaEscaneo({
      icon: 'warning',
      title: 'Lote no encontrado',
      text: 'No hay un lote pendiente para ese código.'
    });
    return true;
  }

  const preview = items.slice(0, 8).map(i => {
    const nombre = escapeHtml(String(i.nombreProducto || i.nombre || 'Producto'));
    const codigo = escapeHtml(String(i.codigoProducto || i.codigo || ''));
    const cantidad = fmtCant(i.cantidad || 0);
    const esMan = parseInt(i.es_manual || (i.origen_peso === 'manual' ? 1 : 0), 10) === 1;
    const badgeModo = esMan
      ? ' <span style="font-size:10px;background:rgba(245,158,11,0.2);color:#fbbf24;padding:1px 4px;border-radius:4px;border:1px solid rgba(245,158,11,0.4);">⌨️ Manual</span>'
      : ' <span style="font-size:10px;background:rgba(34,197,94,0.15);color:#86efac;padding:1px 4px;border-radius:4px;border:1px solid rgba(34,197,94,0.3);">⚖️ Balanza</span>';
    return `<div style="display:flex;justify-content:space-between;gap:10px;padding:4px 0;border-bottom:1px solid #2e3347;">
      <div><strong>${nombre}</strong>${badgeModo}${codigo ? `<div style="font-size:11px;color:var(--muted)">${codigo}</div>` : ''}</div>
      <div style="white-space:nowrap">${cantidad}</div>
    </div>`;
  }).join('');

  const extra = items.length > 8 ? `<div style="margin-top:8px;font-size:11px;color:var(--muted)">+${items.length - 8} item(s) más</div>` : '';
  reproducirAvisoEscaneo('ok');
  const modalLote = await alertaEscaneo({
    icon: 'info',
    title: `Lote #${idLote}`,
    html: `
      <div style="text-align:left;font-size:13px;display:flex;flex-direction:column;gap:8px;">
        <div><strong>Origen:</strong> ${escapeHtml(String(lote.fuente_sistema || 'manual'))}${lote.pc_id ? (' · PC: <strong>' + escapeHtml(String(lote.pc_id)) + '</strong>') : ''}</div>
        <div><strong>Proveedor:</strong> ${escapeHtml(String(lote.nombreProveedor || lote.idProveedor || 'Sin proveedor asignado'))}</div>
        <div><strong>Estado:</strong> ${escapeHtml(String(lote.estado || 'pendiente'))}</div>
        <div><strong>Items:</strong> ${items.length} | <strong>KG:</strong> ${fmtCant(totales.cantidadTotal || 0)}</div>
        <div style="margin-top:4px;padding-top:6px;border-top:1px solid #2e3347;max-height:280px;overflow:auto;">${preview || '<div style="color:var(--muted)">Sin items</div>'}${extra}</div>
      </div>`,
    showCancelButton: true,
    confirmButtonText: '👉 Procesar en Cajero',
    cancelButtonText: 'Cerrar',
    confirmButtonColor: '#16a34a'
  });

  if (modalLote.isConfirmed) {
    location.href = 'sistema/cajero.php';
  }

  return true;
}

async function buscarVentaPorTicket(codigoRaw) {
  const codigo = normalizarTicketCodigo(codigoRaw);
  if (!codigo) return;

  if (!Array.isArray(ventasPendientes) || ventasPendientes.length === 0) {
    await cargarVentas();
  }

  let venta = ventasPendientes.find(v => String(v.venta_id || '') === codigo || String(v.numero_venta || '') === codigo);
  if (!venta) {
    await cargarVentas();
    venta = ventasPendientes.find(v => String(v.venta_id || '') === codigo || String(v.numero_venta || '') === codigo);
  }

  if (!venta) {
    if (await buscarLoteIngresoPorCodigo(codigo)) {
      return;
    }
    reproducirAvisoEscaneo('error');
    await alertaEscaneo({ icon: 'warning', title: 'Ticket no encontrado', text: 'No hay venta pendiente para ese código.' });
    return;
  }

  await seleccionarVenta(String(venta.venta_id || ''));
  reproducirAvisoEscaneo('ok');
  await alertaEscaneo({
    icon: 'success',
    title: 'Ticket encontrado',
    html: `<div>Venta <strong>${escapeHtml(String(venta.venta_id || ''))}</strong> seleccionada.</div>`,
    timer: 1000,
    showConfirmButton: false,
    allowEscapeKey: true,
    allowOutsideClick: true
  });
}

function onScanTicketKeydown(ev) {
  if (!ev || ev.key !== 'Enter') return;
  ev.preventDefault();
  habilitarAudioEscaneo();
  reproducirAvisoEscaneo('ok');
  buscarPorTicketInput();
}

async function buscarPorTicketInput() {
  const inp = document.getElementById('scan-ticket');
  if (!inp) return;
  habilitarAudioEscaneo();
  const codigo = inp.value;
  inp.value = '';
  await buscarVentaPorTicket(codigo);
  inp.focus();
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
          <button type="button" onclick="event.stopPropagation();cancelarVentaPendiente('${v.venta_id}')" style="margin-top:6px;width:100%;background:#3f1d1d;border:1px solid #7f1d1d;color:#fecaca;border-radius:6px;padding:4px 8px;font-size:11px;cursor:pointer;">&#10005; Cancelar venta</button>
        </div>`;
    }).join('');
}

// ========================
// PANEL DE COBRO
// ========================
function abrirPanelCobroComoModal() {
  const panel = document.getElementById('panel-cobro');
  const backdrop = document.getElementById('cobro-modal-backdrop');
  if (panel) panel.classList.add('en-modal');
  if (backdrop) backdrop.classList.add('open');
}

function cerrarPanelCobroComoModal() {
  const panel = document.getElementById('panel-cobro');
  const backdrop = document.getElementById('cobro-modal-backdrop');
  if (panel) panel.classList.remove('en-modal');
  if (backdrop) backdrop.classList.remove('open');
}

async function seleccionarVenta(ventaId, opciones = {}) {
    const venta = ventasPendientes.find(v => v.venta_id === ventaId);
    if (!venta) return;

    if (!opciones || opciones.desdePedidoPrep !== true) {
      pedidoPrepActivoId = null;
    }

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
  cerrarPanelCobroComoModal();
    renderVentas();
}

function renderCobro() {
    if (!ventaSeleccionada) return;
  abrirPanelCobroComoModal();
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
            ? `<input class="pir-ref" type="text" placeholder="Referencia" value="${ref}" data-ref="${m.id_metodo_pago}" oninput="guardarRef(this)" onclick="event.stopPropagation()" />`
            : '';
        inputsHtml += `<div class="pago-input-row" onclick="autocompletarMetodoPago(${m.id_metodo_pago}, event)">
          <span class="pir-color" style="background:${m.color_hex||'#667EEA'}"></span>
          <span class="pir-nombre">${m.nombre}</span>
          ${refInput}
          <input type="number" min="0" step="0.01" placeholder="$0.00" value="${val}" data-metodo="${m.id_metodo_pago}" oninput="actualizarPago(this)" onclick="autocompletarMetodoPagoDesdeInput(${m.id_metodo_pago}, event)" onfocus="autocompletarMetodoPagoDesdeInput(${m.id_metodo_pago}, event)" />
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

function autocompletarMetodoPagoDesdeInput(idMetodo, ev) {
  if (ev && typeof ev.stopPropagation === 'function') ev.stopPropagation();
  autocompletarMetodoPago(idMetodo);
}

function autocompletarMetodoPago(idMetodo, ev) {
  if (!ventaSeleccionada) return;

  const saldo = parseFloat(ventaSeleccionada.estado_cobro === 'parcial' ? ventaSeleccionada.saldo_pendiente : ventaSeleccionada.total) || 0;
  let sumaOtros = 0;
  Object.entries(montosPago).forEach(([k, v]) => {
    const id = parseInt(k);
    if (!isNaN(id) && id > 0 && id !== idMetodo) {
      sumaOtros += parseFloat(v) || 0;
    }
  });

  const restante = Math.max(0, Math.round((saldo - sumaOtros) * 100) / 100);
  if (restante > 0) montosPago[idMetodo] = restante;
  else delete montosPago[idMetodo];

  renderCobro();

  const inp = document.querySelector(`#pago-inputs input[data-metodo="${idMetodo}"]`);
  if (inp) {
    inp.focus();
    inp.select();
  }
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

        if (pedidoPrepActivoId) {
          try {
            const idPedido = pedidoPrepActivoId;
            pedidoPrepActivoId = null;
            const fdVinc = new FormData();
            fdVinc.append('action', 'vincular_venta');
            fdVinc.append('idPedidoPrep', String(idPedido));
            fdVinc.append('idVenta', String(res.data?.numero_venta || 0));
            fetch('sistema/ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fdVinc }).catch(() => {});
          } catch (e) {
            // noop
          }
        }

        await Swal.fire({ title: '¡Cobrado!', html: msg, icon: 'success', background: '#1a1d27', color: '#e2e8f0', timer: 3000, showConfirmButton: false });
        ventaSeleccionada = null;
        montosPago = {};
        document.getElementById('cobro-empty').style.display = '';
        document.getElementById('cobro-content').style.display = 'none';
        cerrarPanelCobroComoModal();
        cargarVentas();
        cargarPedidosPreparados();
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

function fmtCant(n) {
  return parseFloat(n || 0).toLocaleString('es-AR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
}

function escapeHtml(str) {
  return String(str || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

// ========================
// CANCELACIÓN Y BORRADO
// ========================
async function cancelarVentaPendiente(ventaId) {
  const conf = await Swal.fire({
    title: 'Cancelar venta',
    html: `¿Cancelás la venta pendiente <strong>${escapeHtml(String(ventaId))}</strong>?<br><small style="color:#94a3b8;">Esta acción no se puede deshacer.</small>`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Sí, cancelar',
    cancelButtonText: 'No',
    confirmButtonColor: '#dc2626',
    background: '#1a1d27',
    color: '#e2e8f0'
  });
  if (!conf.isConfirmed) return;

  const fd = new FormData();
  fd.append('action', 'cancelar_venta');
  fd.append('venta_id', ventaId);
  const res = await fetch('sistema/ctrl/ctrl_cancelar_pendiente.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .catch(() => ({ success: false, error: 'Error de red' }));

  if (!res.success) {
    Swal.fire({ icon: 'error', title: 'Error', text: res.error || 'No se pudo cancelar la venta', background: '#1a1d27', color: '#e2e8f0' });
    return;
  }
  if (ventaSeleccionada?.venta_id === ventaId) {
    cerrarCobro();
  }
  await cargarVentas();
}

async function cancelarPedidoPendiente(idPedidoPrep) {
  const conf = await Swal.fire({
    title: 'Cancelar pedido',
    html: `¿Cancelás el pedido <strong>#${idPedidoPrep}</strong>?<br><small style="color:#94a3b8;">Desaparece de cocina y caja.</small>`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Sí, cancelar',
    cancelButtonText: 'No',
    confirmButtonColor: '#dc2626',
    background: '#1a1d27',
    color: '#e2e8f0'
  });
  if (!conf.isConfirmed) return;

  const fd = new FormData();
  fd.append('action', 'cancelar_pedido');
  fd.append('idPedidoPrep', idPedidoPrep);
  const res = await fetch('sistema/ctrl/ctrl_cancelar_pendiente.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .catch(() => ({ success: false, error: 'Error de red' }));

  if (!res.success) {
    Swal.fire({ icon: 'error', title: 'Error', text: res.error || 'No se pudo cancelar el pedido', background: '#1a1d27', color: '#e2e8f0' });
    return;
  }
  await cargarPedidosPreparados();
  await cargarVentas();
}

async function borrarTodosPedidosCancelados() {
  const conf = await Swal.fire({
    title: 'Borrar pedidos cancelados',
    html: `¿Deseas borrar definitivamente todos los pedidos y ventas cancelados?<br><small style="color:#94a3b8;">Se eliminarán permanentemente de la base de datos.</small>`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Sí, borrar todos',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#dc2626',
    background: '#1a1d27',
    color: '#e2e8f0'
  });
  if (!conf.isConfirmed) return;

  const fd = new FormData();
  fd.append('action', 'borrar_cancelados');
  const res = await fetch('sistema/ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .catch(() => ({ success: false, error: 'Error de red' }));

  if (!res.success) {
    Swal.fire({ icon: 'error', title: 'Error', text: res.error || 'No se pudieron borrar los cancelados', background: '#1a1d27', color: '#e2e8f0' });
    return;
  }
  await Swal.fire({
    icon: 'success',
    title: 'Cancelados eliminados',
    text: res.data?.message || 'Se borraron los pedidos y ventas canceladas correctamente.',
    timer: 2000,
    showConfirmButton: false,
    background: '#1a1d27',
    color: '#e2e8f0'
  });
  await cargarPedidosPreparados();
  await cargarVentas();
}

// ========================
// ARRANQUE
// ========================
init();
setTimeout(function() {
  const inp = document.getElementById('scan-ticket');
  if (inp) inp.focus();
}, 120);
</script>
</body>
</html>
