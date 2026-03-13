<?php include('includes.php'); ?>

<style>
/* ======================================================
   Cajero – variables y layout dentro de AdminLTE
   ====================================================== */
:root {
  --cj-bg:      #0f1117;
  --cj-surface: #1a1d27;
  --cj-surface2:#22263a;
  --cj-border:  #2e3347;
  --cj-accent:  #6366f1;
  --cj-accent2: #4f46e5;
  --cj-success: #16a34a;
  --cj-warn:    #d97706;
  --cj-danger:  #dc2626;
  --cj-text:    #e2e8f0;
  --cj-muted:   #8b95a8;
  --cj-radius:  10px;
}

/* Ocupar todo el espacio disponible dentro de content-wrapper */
.cajero-wrap {
  display: flex;
  flex-direction: column;
  height: calc(100vh - 57px); /* descontar navbar */
  background: var(--cj-bg);
  overflow: hidden;
  color: var(--cj-text);
  font-family: 'Segoe UI', system-ui, sans-serif;
  font-size: 14px;
}

/* ---- Barra superior interna del cajero ---- */
.cj-topbar {
  background: var(--cj-surface);
  border-bottom: 1px solid var(--cj-border);
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 0 16px;
  height: 48px;
  flex-shrink: 0;
}
.cj-topbar h1 { font-size: 15px; font-weight: 600; letter-spacing: .5px; margin: 0; color: var(--cj-text); }
.cj-caja-owner {
  font-size: 12px;
  font-weight: 700;
  color: var(--cj-muted);
  background: rgba(255,255,255,.06);
  border: 1px solid var(--cj-border);
  border-radius: 999px;
  padding: 4px 10px;
}
.cj-topbar .sep { flex: 1; }
.turno-badge {
  font-size: 12px; padding: 4px 10px; border-radius: 20px;
  background: var(--cj-success); color: #fff; font-weight: 600; cursor: pointer;
}
.turno-badge.cerrado { background: #374151; color: var(--cj-muted); }
.cj-topbar button {
  background: var(--cj-surface2); border: 1px solid var(--cj-border);
  color: var(--cj-text); padding: 5px 12px; border-radius: 6px; cursor: pointer; font-size: 13px;
}
.cj-topbar button:hover { border-color: var(--cj-accent); color: var(--cj-accent); }

/* ---- Layout dos columnas ---- */
.cj-main {
  display: grid;
  grid-template-columns: 1fr 420px;
  flex: 1;
  overflow: hidden;
}

/* ---- Panel ventas pendientes ---- */
.panel-ventas {
  overflow: hidden;
  padding: 12px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.ventas-toolbar {
  display: flex;
  align-items: center;
  gap: 8px;
}
.ventas-list-wrap {
  flex: 1;
  overflow-y: auto;
  padding-right: 2px;
}
.panel-ventas .panel-title {
  font-size: 12px; color: var(--cj-muted); text-transform: uppercase;
  letter-spacing: 1px; margin-bottom: 4px; display: flex; align-items: center; gap: 8px;
}
.panel-ventas .panel-title button {
  background: none; border: none; color: var(--cj-accent); cursor: pointer; font-size: 11px;
}

.turno-live-box {
  background: var(--cj-surface);
  border: 1px solid var(--cj-border);
  border-radius: 10px;
  padding: 10px;
  margin-bottom: 2px;
  flex-shrink: 0;
}
.turno-live-title {
  font-size: 11px;
  color: var(--cj-muted);
  text-transform: uppercase;
  letter-spacing: 1px;
  margin-bottom: 8px;
}
.turno-live-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 12px;
  padding: 3px 0;
  border-bottom: 1px solid rgba(255,255,255,.05);
}
.turno-live-row:last-child { border-bottom: none; }
.turno-live-row.total {
  font-weight: 800;
  color: #fff;
  margin-top: 4px;
  padding-top: 8px;
  border-top: 1px solid var(--cj-border);
}
.turno-live-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  display: inline-block;
  margin-right: 6px;
}
.turno-live-meta {
  margin-top: 8px;
  font-size: 11px;
  color: var(--cj-muted);
  border-top: 1px solid rgba(255,255,255,.05);
  padding-top: 6px;
}

.mov-list {
  margin-top: 8px;
  max-height: 180px;
  overflow-y: auto;
  border-top: 1px solid rgba(255,255,255,.06);
  padding-top: 6px;
}
.mov-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
  font-size: 11px;
  padding: 5px 0;
  border-bottom: 1px solid rgba(255,255,255,.04);
}
.mov-item:last-child { border-bottom: none; }
.mov-item .mi-left { color: var(--cj-muted); }
.mov-item .mi-right { font-weight: 700; color: #fff; }
.mov-badge {
  font-size: 10px;
  border-radius: 10px;
  padding: 1px 7px;
  margin-left: 5px;
}
.mov-badge.pendiente { background: #78350f; color: #fbbf24; }
.mov-badge.confirmado { background: #14532d; color: #86efac; }
.mov-badge.rechazado { background: #7f1d1d; color: #fecaca; }

.venta-card {
  background: var(--cj-surface); border: 2px solid var(--cj-border);
  border-radius: var(--cj-radius); padding: 12px 14px; cursor: pointer;
  transition: border-color .15s, background .15s;
}
.venta-card:hover          { border-color: var(--cj-accent); background: #1e2236; }
.venta-card.selected       { border-color: var(--cj-accent); background: #1e2236; box-shadow: 0 0 0 1px rgba(99,102,241,.25); }
.venta-card.parcial        { border-left: 4px solid var(--cj-warn); }
.venta-card .vc-top        { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
.venta-card .vc-id         { font-weight: 700; font-size: 13px; }
.venta-card .vc-id-tech    { font-size: 10px; color: var(--cj-muted); }
.venta-card .vc-hora       { font-size: 11px; color: var(--cj-muted); }
.venta-card .vc-vendedor   { font-size: 12px; color: var(--cj-muted); margin-top: 3px; display: flex; align-items: center; gap: 6px; }
.dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; flex-shrink: 0; }
.venta-card .vc-total      { margin-top: 6px; display: flex; justify-content: space-between; align-items: baseline; }
.venta-card .vc-total .lbl { font-size: 11px; color: var(--cj-muted); }
.venta-card .vc-total .val { font-size: 17px; font-weight: 800; color: #fff; }
.venta-card .vc-saldo      { font-size: 11px; color: var(--cj-warn); font-weight: 600; }
.venta-card .vc-estado     { font-size: 10px; padding: 2px 6px; border-radius: 10px; background: #374151; color: var(--cj-muted); }
.venta-card .vc-estado.parcial { background: #78350f; color: #fbbf24; }
.badge-count { background: var(--cj-danger); color: #fff; font-size: 11px; font-weight: 700; border-radius: 10px; padding: 1px 6px; }
.empty-list { color: var(--cj-muted); text-align: center; padding: 40px 0; font-size: 13px; }

/* ---- Panel de cobro ---- */
.panel-cobro {
  background: var(--cj-surface); border-left: 1px solid var(--cj-border);
  display: flex; flex-direction: column; overflow: hidden;
}
.cobro-empty {
  flex: 1; display: flex; align-items: center; justify-content: center;
  flex-direction: column; gap: 10px; color: var(--cj-muted); font-size: 14px;
}
.cobro-empty svg { opacity: .3; }
.cobro-header {
  padding: 12px 16px; border-bottom: 1px solid var(--cj-border);
  display: flex; align-items: center; gap: 8px;
}
.cobro-header .ch-id    { font-weight: 700; font-size: 14px; }
.cobro-header .ch-vend  { font-size: 12px; color: var(--cj-muted); }
.cobro-header .ch-close { margin-left: auto; background: none; border: none; color: var(--cj-muted); cursor: pointer; font-size: 18px; }
.cobro-body { flex: 1; overflow-y: auto; padding: 12px; }
.cobro-items table        { width: 100%; border-collapse: collapse; font-size: 12px; }
.cobro-items thead th     { color: var(--cj-muted); font-weight: 600; text-align: left; padding: 4px 6px; border-bottom: 1px solid var(--cj-border); }
.cobro-items tbody td     { padding: 5px 6px; border-bottom: 1px solid #1e2236; }
.cobro-items tfoot td     { padding: 6px; font-weight: 700; border-top: 2px solid var(--cj-border); }
.cobro-items .text-right  { text-align: right; }
.cobro-total-box {
  background: var(--cj-surface2); border-radius: var(--cj-radius); padding: 10px 14px;
  margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center;
}
.cobro-total-box .ctb-lbl { font-size: 12px; color: var(--cj-muted); }
.cobro-total-box .ctb-val { font-size: 22px; font-weight: 900; color: #fff; }
.cobro-total-box .ctb-saldo { font-size: 13px; color: var(--cj-warn); font-weight: 700; }

.pago-inputs { display: flex; flex-direction: column; gap: 8px; margin-bottom: 12px; }
.pago-input-row {
  display: flex; align-items: center; gap: 8px;
  background: var(--cj-surface2); border: 1px solid var(--cj-border);
  border-radius: 8px; padding: 8px 10px;
}
.pago-input-row .pir-color  { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
.pago-input-row .pir-nombre { font-size: 12px; font-weight: 600; min-width: 80px; }
.pago-input-row input {
  flex: 1; background: transparent; border: none;
  border-bottom: 1px solid var(--cj-border); color: var(--cj-text);
  font-size: 15px; font-weight: 700; text-align: right; padding: 2px 4px; outline: none; width: 90px;
}
.pago-input-row input:focus { border-color: var(--cj-accent); }
.pago-input-row .pir-ref {
  flex: 1.2; background: transparent; border: none;
  border-bottom: 1px solid var(--cj-border); color: var(--cj-muted);
  font-size: 12px; text-align: left; padding: 2px 4px; outline: none;
}
.pago-input-row .pir-ref:focus { border-color: var(--cj-accent); }
.pago-input-row .pir-auto {
  background: transparent;
  border: 1px solid var(--cj-border);
  color: var(--cj-muted);
  border-radius: 6px;
  padding: 4px 8px;
  font-size: 11px;
  font-weight: 700;
  cursor: pointer;
  flex-shrink: 0;
}
.pago-input-row .pir-auto:hover {
  border-color: var(--cj-accent);
  color: var(--cj-accent);
}

.cobro-summary {
  background: var(--cj-surface2); border-radius: var(--cj-radius); padding: 10px 14px;
  font-size: 13px; display: flex; flex-direction: column; gap: 4px;
}
.cobro-summary .cs-row          { display: flex; justify-content: space-between; }
.cobro-summary .cs-row.highlight { color: #fff; font-weight: 700; }
.cobro-summary .cs-row.warn      { color: var(--cj-warn); }
.cobro-summary .cs-row.vuelto    { color: #4ade80; font-size: 15px; font-weight: 800; }

.cobro-quick-actions {
  display: flex;
  gap: 8px;
  margin-bottom: 8px;
}
.cobro-quick-actions button {
  flex: 1;
  background: transparent;
  border: 1px dashed var(--cj-border);
  color: var(--cj-muted);
  border-radius: 8px;
  padding: 6px 8px;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
}
.cobro-quick-actions button:hover {
  border-color: var(--cj-accent);
  color: var(--cj-accent);
}

.cobro-footer {
  padding: 12px 16px; border-top: 1px solid var(--cj-border);
  display: flex; flex-direction: column; gap: 10px;
}
.cobro-footer-actions { display: flex; gap: 8px; }
.cobro-footer-actions button { flex: 1; padding: 10px; border-radius: 8px; font-size: 14px; font-weight: 700; cursor: pointer; border: none; }
.btn-cobrar             { background: var(--cj-success); color: #fff; }
.btn-cobrar:hover       { filter: brightness(1.1); }
.btn-cobrar:disabled    { background: #374151; color: var(--cj-muted); cursor: not-allowed; }
.btn-cancelar-cobro     { background: var(--cj-surface2); border: 1px solid var(--cj-border) !important; color: var(--cj-text); }

/* ---- Modales ---- */
.cj-modal-overlay       { position: fixed; inset: 0; background: rgba(0,0,0,.55); display: flex; align-items: center; justify-content: center; z-index: 1060; }
.cj-modal-overlay.hidden { display: none; }
.cj-modal-box {
  background: var(--cj-surface); border: 1px solid var(--cj-border);
  border-radius: 14px; padding: 24px; width: min(480px, 95vw); max-height: 90vh; overflow-y: auto;
}
.cj-modal-box h2 { font-size: 16px; font-weight: 700; margin-bottom: 16px; color: var(--cj-text); }
.cj-form-row { margin-bottom: 14px; display: flex; flex-direction: column; gap: 4px; }
.cj-form-row label { font-size: 12px; color: var(--cj-muted); }
.cj-form-row input,
.cj-form-row textarea,
.cj-form-row select {
  background: var(--cj-surface2); border: 1px solid var(--cj-border); color: var(--cj-text);
  border-radius: 6px; padding: 8px 10px; font-size: 14px; width: 100%; outline: none;
}
.cj-form-row input:focus,
.cj-form-row textarea:focus { border-color: var(--cj-accent); }
.cj-modal-actions { display: flex; gap: 8px; margin-top: 18px; }
.cj-modal-actions button { flex: 1; padding: 10px; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; border: none; }
.cj-btn-primary   { background: var(--cj-accent); color: #fff; }
.cj-btn-primary:hover { background: var(--cj-accent2); }
.cj-btn-secondary { background: var(--cj-surface2); border: 1px solid var(--cj-border); color: var(--cj-text); }

/* Arqueo */
.arqueo-metodo { display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px solid var(--cj-border); font-size: 13px; color: var(--cj-text); }
.arqueo-metodo .am-color { width: 10px; height: 10px; border-radius: 50%; display: inline-block; margin-right: 6px; }
.arqueo-total  { display: flex; justify-content: space-between; padding: 10px 0 0; font-size: 15px; font-weight: 700; color: var(--cj-text); }
.diferencia-pos  { color: #4ade80; }
.diferencia-neg  { color: #f87171; }
.diferencia-zero { color: var(--cj-muted); }

/* Scrollbar */
.cajero-wrap ::-webkit-scrollbar       { width: 4px; }
.cajero-wrap ::-webkit-scrollbar-track { background: transparent; }
.cajero-wrap ::-webkit-scrollbar-thumb { background: var(--cj-border); border-radius: 4px; }
</style>

<!-- Content Wrapper -->
<div class="content-wrapper" style="padding:0; overflow:hidden;">

<div class="cajero-wrap">

  <!-- Barra superior interna -->
  <div class="cj-topbar">
    <h1>&#128970; Cajero</h1>
    <span class="cj-caja-owner" id="cj-caja-owner"></span>
    <span id="turno-badge" class="turno-badge cerrado" onclick="abrirModalTurno()">Sin turno</span>
    <span class="sep"></span>
    <div id="cj-clock" style="font-size:13px;color:var(--cj-muted);"></div>
    &nbsp;
    <button onclick="location.href='caja_reportes'">Reportes</button>
    <button id="btn-movimiento" style="display:none;" onclick="abrirModalMovimiento()">Movimiento</button>
    <button id="btn-cerrar-turno" style="display:none;" onclick="abrirModalCierre()">Cerrar Turno</button>
  </div>

  <!-- Layout principal -->
  <div class="cj-main">

    <!-- Columna izquierda: ventas pendientes -->
    <div class="panel-ventas">
      <div class="turno-live-box" id="turno-live-box">
        <div class="turno-live-title">Caja actual</div>
        <div id="turno-live-detalle" class="text-muted" style="font-size:12px;">Sin turno abierto</div>
        <div class="mov-list" id="movimientos-turno-list"></div>
      </div>
      <div class="panel-title ventas-toolbar">
        <span>Ventas por cobrar</span>
        <span id="badge-count" class="badge-count" style="display:none"></span>
        <span style="flex:1"></span>
        <span style="font-size:10px;color:var(--cj-muted);">Auto 8s</span>
        <button onclick="cargarVentas()">&#8635; Actualizar</button>
      </div>
      <div class="ventas-list-wrap">
        <div id="lista-ventas"></div>
      </div>
    </div>

    <!-- Columna derecha: panel de cobro -->
    <div class="panel-cobro" id="panel-cobro">
      <div class="cobro-empty" id="cobro-empty">
        <svg width="48" height="48" fill="none" viewBox="0 0 24 24">
          <rect x="2" y="6" width="20" height="14" rx="2" stroke="currentColor" stroke-width="1.5"/>
          <path d="M2 10h20" stroke="currentColor" stroke-width="1.5"/>
          <path d="M6 15h4"  stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
        </svg>
        <span>Seleccion&aacute; una venta para cobrar</span>
      </div>
      <div id="cobro-content" style="display:none;flex:1;flex-direction:column;overflow:hidden;">
        <div class="cobro-header">
          <div>
            <div class="ch-id"   id="cobro-id"></div>
            <div class="ch-vend" id="cobro-vend"></div>
          </div>
          <button class="ch-close" onclick="cerrarCobro()">&#10005;</button>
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

          <!-- Inputs por m&eacute;todo de pago -->
          <div class="cobro-quick-actions">
            <button type="button" onclick="autoCobroEfectivo()">Total exacto en efectivo</button>
            <button type="button" onclick="limpiarMontosCobro()">Limpiar montos</button>
          </div>
          <div class="pago-inputs" id="pago-inputs"></div>

        </div>
        <div class="cobro-footer">
          <div class="cobro-summary" id="cobro-summary">
            <div class="cs-row"><span>Subtotal a cobrar</span><span id="cs-saldo">$0,00</span></div>
            <div class="cs-row"><span>Ingresado</span><span id="cs-ingresado">$0,00</span></div>
            <div class="cs-row vuelto" id="cs-vuelto-row" style="display:none"><span>&#127919; Vuelto</span><span id="cs-vuelto"></span></div>
            <div class="cs-row warn" id="cs-faltante-row" style="display:none"><span>Faltante</span><span id="cs-faltante"></span></div>
          </div>
          <div class="cobro-footer-actions">
            <button class="btn-cancelar-cobro" onclick="cerrarCobro()">Cancelar</button>
            <button class="btn-cobrar" id="btn-cobrar" onclick="confirmarCobro()" disabled>Cobrar</button>
          </div>
        </div>
      </div>
    </div>

  </div><!-- /cj-main -->
</div><!-- /cajero-wrap -->

</div><!-- /content-wrapper -->

<!-- ====== MODAL: Abrir Turno ====== -->
<div class="cj-modal-overlay hidden" id="modal-turno">
  <div class="cj-modal-box">
    <h2>Abrir Turno de Caja</h2>
    <div class="cj-form-row">
      <label>Nombre del cajero</label>
      <input type="text" id="inp-cajero" placeholder="Ej: Mar&iacute;a" autocomplete="off" />
    </div>
    <div class="cj-form-row">
      <label>Fondo inicial ($)</label>
      <input type="number" id="inp-fondo" value="0" min="0" step="0.01" />
    </div>
    <div class="cj-form-row">
      <label>Observaciones (opcional)</label>
      <textarea id="inp-obs-apertura" rows="2"></textarea>
    </div>
    <div class="cj-modal-actions">
      <button class="cj-btn-secondary" onclick="cerrarModalTurno()">Cancelar</button>
      <button class="cj-btn-primary"   onclick="abrirTurno()">Abrir Turno</button>
    </div>
  </div>
</div>

<!-- ====== MODAL: Cerrar Turno / Arqueo ====== -->
<div class="cj-modal-overlay hidden" id="modal-cierre">
  <div class="cj-modal-box">
    <h2>Cierre de Turno</h2>
    <div id="arqueo-resumen"></div>
    <div class="cj-form-row" style="margin-top:14px;">
      <label>Efectivo contado ($)</label>
      <input type="number" id="inp-efectivo-contado" value="0" min="0" step="0.01" oninput="actualizarDiferencia()" />
    </div>
    <div id="diferencia-box" style="font-size:14px;font-weight:700;padding:6px 0;color:var(--cj-text)"></div>
    <div class="cj-form-row">
      <label>Observaciones (opcional)</label>
      <textarea id="inp-obs-cierre" rows="2"></textarea>
    </div>
    <div class="cj-modal-actions">
      <button class="cj-btn-secondary" onclick="cerrarModalCierre()">Cancelar</button>
      <button class="cj-btn-primary"   onclick="cerrarTurno()">Confirmar Cierre</button>
    </div>
  </div>
</div>

<!-- ====== MODAL: Movimiento Caja ====== -->
<div class="cj-modal-overlay hidden" id="modal-movimiento">
  <div class="cj-modal-box">
    <h2>Registrar Movimiento de Caja</h2>
    <div class="cj-form-row">
      <label>Tipo</label>
      <select id="inp-mov-tipo" onchange="onTipoMovimientoChange()">
        <option value="ingreso">Ingreso manual</option>
        <option value="egreso">Egreso manual</option>
        <option value="tirada_buzon">Tirada al buzón</option>
      </select>
    </div>
    <div class="cj-form-row">
      <label>Monto ($)</label>
      <input type="number" id="inp-mov-monto" min="0.01" step="0.01" placeholder="0.00" />
    </div>
    <div class="cj-form-row">
      <label>Método</label>
      <select id="inp-mov-metodo"></select>
    </div>
    <div class="cj-form-row">
      <label>Referencia</label>
      <input type="text" id="inp-mov-referencia" placeholder="Ej: retiro interno / sobre seguridad" />
    </div>
    <div class="cj-form-row">
      <label>Descripción</label>
      <textarea id="inp-mov-descripcion" rows="2" placeholder="Motivo del movimiento"></textarea>
    </div>
    <div class="cj-modal-actions">
      <button class="cj-btn-secondary" onclick="cerrarModalMovimiento()">Cancelar</button>
      <button class="cj-btn-primary" onclick="registrarMovimientoCaja()">Guardar Movimiento</button>
    </div>
  </div>
</div>

<!-- SweetAlert2 (si no viene incluido globalmente) -->
<script>
if (typeof Swal === 'undefined') {
  const s = document.createElement('script');
  s.src = 'https://cdn.jsdelivr.net/npm/sweetalert2@11';
  document.head.appendChild(s);
}
</script>

<script>
const API = '<?= $GLOBALS["pathJS"] ?>/api_servidor.php';
const CAJERO_ACTUAL = {
  id: <?= (int)($_SESSION['login']['idUsuario'] ?? 0) ?>,
  nombre: <?= json_encode($_SESSION['login']['nombre'] ?? 'Cajero', JSON_UNESCAPED_UNICODE) ?>
};

const cajaOwnerEl = document.getElementById('cj-caja-owner');
if (cajaOwnerEl) {
  cajaOwnerEl.textContent = `Caja de: ${CAJERO_ACTUAL.nombre || 'Cajero'} (#${CAJERO_ACTUAL.id || 0})`;
}

let turnoActual        = null;
let ventaSeleccionada  = null;
let metodosPago        = [];
let montosPago         = {};
let ventasPendientes   = [];

// Reloj
const cjClock = document.getElementById('cj-clock');
setInterval(() => { cjClock.textContent = new Date().toLocaleTimeString('es-AR'); }, 1000);

// ── Inicialización ────────────────────────────────────────────
async function init() {
    await Promise.all([cargarMetodosPago(), cargarEstadoTurno(), cargarVentas()]);
    setInterval(cargarVentas, 8000);
  setInterval(cargarEstadoTurno, 10000);
}

// ── Helper API ────────────────────────────────────────────────
async function api(action, params = {}, method = 'GET') {
    const url = API + '?action=' + encodeURIComponent(action);
    if (method === 'POST') {
        const r = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json; charset=utf-8' },
            body: JSON.stringify(params)
        });
        return r.json();
    }
    const qs = Object.entries(params).map(([k, v]) => `${encodeURIComponent(k)}=${encodeURIComponent(v)}`).join('&');
    return fetch(url + (qs ? '&' + qs : '')).then(r => r.json());
}

// ── m&eacute;todos de pago ─────────────────────────────────────────────
async function cargarMetodosPago() {
    const res = await api('metodos_pago');
    if (res.success) metodosPago = res.data;
}

// ── Turno ─────────────────────────────────────────────────────
async function cargarEstadoTurno() {
  const res = await api('estado_turno', { id_cajero: CAJERO_ACTUAL.id });
    turnoActual = (res.success && res.data) ? res.data : null;
    renderTurno();
}

function renderTurno() {
    const badge    = document.getElementById('turno-badge');
    const btnCerrar = document.getElementById('btn-cerrar-turno');
  const btnMov = document.getElementById('btn-movimiento');
  const live = document.getElementById('turno-live-detalle');
    if (turnoActual) {
        badge.className   = 'turno-badge';
        badge.textContent = '\u2713 Turno: ' + turnoActual.nombre_cajero;
        btnCerrar.style.display = '';
    btnMov.style.display = '';
    renderCajaActual(turnoActual, live);
    } else {
        badge.className   = 'turno-badge cerrado';
        badge.textContent = 'Sin turno \u2013 click para abrir';
        btnCerrar.style.display = 'none';
    btnMov.style.display = 'none';
    renderCajaActualVacia(live);
    }
}

function renderCajaActualVacia(container) {
  if (!container) return;
  container.innerHTML = '<span class="text-muted">Sin turno abierto</span>';
  const movList = document.getElementById('movimientos-turno-list');
  if (movList) {
    movList.innerHTML = '';
  }
}

function renderCajaActual(turno, container) {
  if (!container || !turno) return;
  const totales = Array.isArray(turno.totales_por_metodo) ? turno.totales_por_metodo : [];
  let html = '';
  html += `<div class="turno-live-row"><span>Turno #${turno.id_turno_caja}</span><strong>${turno.ventas_cobradas || 0} ventas</strong></div>`;
  html += `<div class="turno-live-row"><span>Fondo inicial</span><strong>$${fmt(turno.fondo_inicial || 0)}</strong></div>`;
  totales.forEach(m => {
    html += `<div class="turno-live-row"><span><span class="turno-live-dot" style="background:${m.color_hex || '#667EEA'}"></span>${m.nombre}</span><strong>$${fmt(m.total || 0)}</strong></div>`;
  });
  html += `<div class="turno-live-row total"><span>Total cobrado</span><span>$${fmt(turno.gran_total || 0)}</span></div>`;
  html += `<div class="turno-live-row"><span>Efectivo esperado</span><strong>$${fmt(turno.efectivo_esperado || 0)}</strong></div>`;
  html += `<div class="turno-live-row"><span>Mov. pendientes</span><strong>${parseInt(turno.movimientos_pendientes || 0)}</strong></div>`;
  html += `<div class="turno-live-meta">Actualizado: ${new Date().toLocaleTimeString('es-AR')}</div>`;
  container.innerHTML = html;
  renderMovimientosTurno(turno.movimientos_turno || []);
}

function renderMovimientosTurno(movs) {
  const el = document.getElementById('movimientos-turno-list');
  if (!el) return;
  if (!Array.isArray(movs) || !movs.length) {
    el.innerHTML = '<div class="text-muted" style="font-size:11px;">Sin movimientos de caja</div>';
    return;
  }
  el.innerHTML = movs.slice(0, 8).map(m => {
    const tipo = String(m.tipo || '').replace('_', ' ');
    const estado = String(m.estado || 'pendiente');
    const sobre = parseInt(m.numero_sobre || 0) > 0 ? `Sobre #${m.numero_sobre} · ` : '';
    return `<div class="mov-item">
      <div class="mi-left">${sobre}${tipo}<span class="mov-badge ${estado}">${estado}</span></div>
      <div class="mi-right">$${fmt(m.monto || 0)}</div>
    </div>`;
  }).join('');
}

function abrirModalMovimiento() {
  if (!turnoActual) {
    swalCj({ icon: 'warning', title: 'Abrí un turno antes de registrar movimientos' });
    return;
  }
  const sel = document.getElementById('inp-mov-metodo');
  const tipo = document.getElementById('inp-mov-tipo');
  sel.innerHTML = '';
  metodosPago.forEach(m => {
    const op = document.createElement('option');
    op.value = String(m.id_metodo_pago);
    op.textContent = m.nombre;
    sel.appendChild(op);
  });
  const efectivo = metodosPago.find(m => String(m.codigo || '').toLowerCase() === 'efectivo');
  if (efectivo) {
    sel.value = String(efectivo.id_metodo_pago);
  }
  tipo.value = 'ingreso';
  document.getElementById('inp-mov-monto').value = '';
  document.getElementById('inp-mov-referencia').value = '';
  document.getElementById('inp-mov-descripcion').value = '';
  onTipoMovimientoChange();
  document.getElementById('modal-movimiento').classList.remove('hidden');
}

function cerrarModalMovimiento() {
  document.getElementById('modal-movimiento').classList.add('hidden');
}

function onTipoMovimientoChange() {
  const tipo = document.getElementById('inp-mov-tipo').value;
  const selMetodo = document.getElementById('inp-mov-metodo');
  const ref = document.getElementById('inp-mov-referencia');
  const efectivo = metodosPago.find(m => String(m.codigo || '').toLowerCase() === 'efectivo');
  if (tipo === 'tirada_buzon') {
    if (efectivo) selMetodo.value = String(efectivo.id_metodo_pago);
    selMetodo.disabled = true;
    ref.placeholder = 'El sistema asigna número de sobre correlativo';
  } else {
    selMetodo.disabled = false;
    ref.placeholder = 'Referencia opcional';
  }
}

async function registrarMovimientoCaja() {
  if (!turnoActual) return;
  const tipo = document.getElementById('inp-mov-tipo').value;
  const monto = parseFloat(document.getElementById('inp-mov-monto').value) || 0;
  const idMetodo = parseInt(document.getElementById('inp-mov-metodo').value) || 0;
  const referencia = document.getElementById('inp-mov-referencia').value.trim();
  const descripcion = document.getElementById('inp-mov-descripcion').value.trim();
  if (monto <= 0) {
    swalCj({ icon: 'warning', title: 'Ingresá un monto válido' });
    return;
  }
  const res = await api('movimiento_caja_crear', {
    id_turno_caja: turnoActual.id_turno_caja,
    id_cajero: CAJERO_ACTUAL.id,
    tipo,
    id_metodo_pago: idMetodo,
    monto,
    referencia,
    descripcion
  }, 'POST');
  if (!res.success) {
    swalCj({ icon: 'error', title: res.error || 'No se pudo registrar el movimiento' });
    return;
  }
  cerrarModalMovimiento();
  await swalCj({ icon: 'success', title: 'Movimiento guardado', text: res?.data?.mensaje || 'Registrado correctamente', timer: 2200, showConfirmButton: false });
  await cargarEstadoTurno();
}

function abrirModalTurno()  {
    if (turnoActual) return;
    document.getElementById('modal-turno').classList.remove('hidden');
  const inp = document.getElementById('inp-cajero');
  inp.value = CAJERO_ACTUAL.nombre || 'Cajero';
  inp.readOnly = true;
  document.getElementById('inp-fondo').focus();
}
function cerrarModalTurno() { document.getElementById('modal-turno').classList.add('hidden'); }

async function abrirTurno() {
  const nombre = (CAJERO_ACTUAL.nombre || document.getElementById('inp-cajero').value || 'Cajero').trim();
    const fondo  = parseFloat(document.getElementById('inp-fondo').value) || 0;
    const obs    = document.getElementById('inp-obs-apertura').value.trim();
  if (!CAJERO_ACTUAL.id) {
    swalCj({ icon: 'warning', title: 'No se detectó usuario de cajero logueado' });
        return;
    }
  const res = await api('abrir_turno', { id_cajero: CAJERO_ACTUAL.id, nombre_cajero: nombre, fondo_inicial: fondo, observaciones_apertura: obs }, 'POST');
    if (res.success) {
        turnoActual = res.data;
        renderTurno();
        cerrarModalTurno();
        swalCj({ icon: 'success', title: 'Turno abierto', timer: 1500, showConfirmButton: false });
    } else {
        swalCj({ icon: 'error', title: res.error || 'Error al abrir turno' });
    }
}

// ── Cierre de turno ───────────────────────────────────────────
let datosArqueo = null;

async function abrirModalCierre() {
    if (!turnoActual) return;
  const res = await api('estado_turno', { id_cajero: CAJERO_ACTUAL.id });
    if (!res.success || !res.data) return;
    const t = res.data;
    datosArqueo = t;

    const efSistema = ((t.totales_por_metodo || []).find(m => m.codigo === 'efectivo')?.total ?? 0);
    const efConFondo = efSistema + parseFloat(t.fondo_inicial ?? 0);
    document.getElementById('inp-efectivo-contado').value = efConFondo.toFixed(2);

    let html = '<div style="margin-bottom:10px">';
    html += '<div style="font-size:11px;color:var(--cj-muted);margin-bottom:8px;text-transform:uppercase;letter-spacing:1px;">Totales del turno</div>';
    (t.totales_por_metodo || []).forEach(m => {
        html += `<div class="arqueo-metodo">
                   <span><span class="am-color" style="background:${m.color_hex||'#667EEA'}"></span>${m.nombre}</span>
                   <span>$${fmt(m.total)}</span>
                 </div>`;
    });
    html += `<div class="arqueo-total"><span>Total cobrado</span><span>$${fmt(t.gran_total)}</span></div>`;
    html += `<div style="font-size:11px;color:var(--cj-muted);margin-top:8px;">Fondo inicial: $${fmt(t.fondo_inicial)} &nbsp;|&nbsp; Ventas: ${t.ventas_cobradas}</div></div>`;
    html += `<div style="font-size:11px;color:var(--cj-muted);margin-bottom:6px;">Efectivo esperado (sistema + fondo): <strong>$${fmt(efConFondo)}</strong></div>`;
    document.getElementById('arqueo-resumen').innerHTML = html;
    actualizarDiferencia();
    document.getElementById('modal-cierre').classList.remove('hidden');
}
function cerrarModalCierre() { document.getElementById('modal-cierre').classList.add('hidden'); }

function actualizarDiferencia() {
    if (!datosArqueo) return;
    const efSistema  = ((datosArqueo.totales_por_metodo || []).find(m => m.codigo === 'efectivo')?.total ?? 0) + parseFloat(datosArqueo.fondo_inicial ?? 0);
    const contado    = parseFloat(document.getElementById('inp-efectivo-contado').value) || 0;
    const dif        = contado - efSistema;
    const box        = document.getElementById('diferencia-box');
    const cls        = dif > 0 ? 'diferencia-pos' : dif < 0 ? 'diferencia-neg' : 'diferencia-zero';
    box.innerHTML    = `Diferencia: <span class="${cls}">${dif >= 0 ? '+' : ''}$${fmt(dif)}</span>`;
}

async function cerrarTurno() {
    if (!turnoActual) return;
    const efectivo = parseFloat(document.getElementById('inp-efectivo-contado').value) || 0;
    const obs      = document.getElementById('inp-obs-cierre').value.trim();
    const res = await api('cerrar_turno', { id_turno_caja: turnoActual.id_turno_caja, id_cajero: CAJERO_ACTUAL.id, efectivo_contado: efectivo, observaciones_cierre: obs }, 'POST');
    if (res.success) {
        const d = res.data;
        cerrarModalCierre();
        turnoActual = null;
        renderTurno();
        cargarVentas();
        const difClass = d.diferencia > 0 ? 'diferencia-pos' : d.diferencia < 0 ? 'diferencia-neg' : 'diferencia-zero';
        let metHtml = (d.totales_por_metodo || []).map(m =>
            `<tr><td>${m.nombre}</td><td style="text-align:right;font-weight:700">$${fmt(m.total)}</td></tr>`
        ).join('');
        await swalCj({
            title: 'Turno cerrado',
            icon: 'success',
            html: `<table style="width:100%;font-size:13px;margin-bottom:10px">${metHtml}
                     <tr style="border-top:2px solid #2e3347"><td><strong>Total</strong></td><td style="text-align:right;font-weight:800">$${fmt(d.gran_total)}</td></tr>
                   </table>
                   <div style="font-size:13px">Diferencia: <strong class="${difClass}">${d.diferencia >= 0 ? '+' : ''}$${fmt(d.diferencia)}</strong></div>`,
            confirmButtonText: 'OK',
        });
    } else {
        swalCj({ icon: 'error', title: res.error || 'Error al cerrar turno' });
    }
}

// ── Ventas pendientes ─────────────────────────────────────────
async function cargarVentas() {
    const res = await api('ventas_pendientes', { solo_hoy: 0 });
    if (!res.success) return;
    ventasPendientes = res.data;
    renderVentas();
}

function renderVentas() {
    const el    = document.getElementById('lista-ventas');
    const badge = document.getElementById('badge-count');
    if (!ventasPendientes.length) {
        el.innerHTML = '<div class="empty-list">No hay ventas pendientes de cobro</div>';
        badge.style.display = 'none';
        return;
    }
    badge.style.display  = '';
    badge.textContent    = ventasPendientes.length;
    el.innerHTML = ventasPendientes.map(v => {
        const hora     = v.created_at ? v.created_at.substring(11, 16) : '';
        const esParcial = v.estado_cobro === 'parcial';
        const sel      = ventaSeleccionada?.venta_id === v.venta_id ? ' selected' : '';
        const items    = parseInt(v.items_count) || 0;
        const numeroAmigable = (parseInt(v.numero_venta) > 0) ? `N° ${v.numero_venta}` : v.venta_id;
        return `<div class="venta-card${esParcial ? ' parcial' : ''}${sel}" onclick="seleccionarVenta('${v.venta_id}')">
          <div class="vc-top">
            <span class="vc-id">${numeroAmigable}<br><span class="vc-id-tech">${v.venta_id}</span></span>
            <span class="vc-hora">${hora}</span>
            <span class="vc-estado${esParcial ? ' parcial' : ''}">${esParcial ? 'Parcial' : 'Pendiente'}</span>
          </div>
          <div class="vc-vendedor">
            <span class="dot" style="background:${v.color_hex||'#667EEA'}"></span>
            ${v.vendedor_cierre} &middot; ${items} &iacute;tem${items !== 1 ? 's' : ''}
          </div>
          <div class="vc-total">
            <span class="lbl">Total</span>
            <span class="val">$${fmt(v.total)}</span>
          </div>
          ${esParcial ? `<div class="vc-saldo">Saldo: $${fmt(v.saldo_pendiente)}</div>` : ''}
        </div>`;
    }).join('');
}

// ── Panel de cobro ────────────────────────────────────────────
async function seleccionarVenta(ventaId) {
    const venta = ventasPendientes.find(v => v.venta_id === ventaId);
    if (!venta) return;
    const det = await api('venta_detalle', { venta_id: ventaId });
    if (!det.success) return;
    ventaSeleccionada = { ...venta, ...det.data };
    montosPago = {};
    renderCobro();
    renderVentas();
}

function cerrarCobro() {
    ventaSeleccionada = null;
    document.getElementById('cobro-empty').style.display   = '';
    document.getElementById('cobro-content').style.display = 'none';
    renderVentas();
}

function renderCobro() {
    if (!ventaSeleccionada) return;
    const v = ventaSeleccionada;
    document.getElementById('cobro-empty').style.display = 'none';
    const cc = document.getElementById('cobro-content');
    cc.style.cssText = 'display:flex;flex:1;flex-direction:column;overflow:hidden;';

    document.getElementById('cobro-id').textContent   = (parseInt(v.numero_venta) > 0) ? `Venta N° ${v.numero_venta}` : v.venta_id;
    document.getElementById('cobro-vend').textContent = v.vendedor_cierre;

    const saldo = v.estado_cobro === 'parcial' ? parseFloat(v.saldo_pendiente) : parseFloat(v.total);
    document.getElementById('cobro-total-val').textContent = '$' + fmt(v.total);
    document.getElementById('cobro-saldo-val').textContent = '$' + fmt(saldo);

    // Tabla de items
    const activos = v.activos || [];
    let tableHtml = '<table><thead><tr><th>Producto</th><th class="text-right">Cant</th><th class="text-right">$</th></tr></thead><tbody>';
    activos.forEach(i => {
        tableHtml += `<tr>
          <td>${i.nombre}</td>
          <td class="text-right">${parseFloat(i.cantidad).toFixed(3)}</td>
          <td class="text-right">$${fmt(i.subtotal)}</td>
        </tr>`;
    });
    tableHtml += `</tbody><tfoot><tr>
      <td colspan="2" class="text-right">Total</td>
      <td class="text-right">$${fmt(v.total)}</td>
    </tr></tfoot></table>`;
    document.getElementById('cobro-items-table').innerHTML = tableHtml;

    // Inputs por m&eacute;todo
    let inputsHtml = '<div style="font-size:11px;color:var(--cj-muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:6px;">Forma de pago</div>';
    metodosPago.forEach(m => {
        const val = montosPago[m.id_metodo_pago] ?? '';
        const ref = montosPago['ref_' + m.id_metodo_pago] ?? '';
        const refInput = m.requiere_referencia
            ? `<input class="pir-ref" type="text" placeholder="Referencia" value="${ref}" data-ref="${m.id_metodo_pago}" oninput="guardarRef(this)" />`
            : '';
        inputsHtml += `<div class="pago-input-row">
          <span class="pir-color" style="background:${m.color_hex||'#667EEA'}"></span>
          <span class="pir-nombre">${m.nombre}</span>
          ${refInput}
          <input type="number" min="0" step="0.01" placeholder="$0.00" value="${val}"
                 data-metodo="${m.id_metodo_pago}" oninput="actualizarPago(this)" />
          <button type="button" class="pir-auto" onclick="asignarSaldoMetodo(${m.id_metodo_pago})">Saldo</button>
        </div>`;
    });
    document.getElementById('pago-inputs').innerHTML = inputsHtml;
    actualizarResumen();
}

function guardarRef(el) {
    montosPago['ref_' + el.dataset.ref] = el.value;
}

function actualizarPago(el) {
    const id  = parseInt(el.dataset.metodo);
    const val = parseFloat(el.value) || 0;
    if (val > 0) montosPago[id] = val; else delete montosPago[id];
    actualizarResumen();
}

function actualizarResumen() {
    if (!ventaSeleccionada) return;
    const saldo = ventaSeleccionada.estado_cobro === 'parcial'
        ? parseFloat(ventaSeleccionada.saldo_pendiente)
        : parseFloat(ventaSeleccionada.total);
    let total = 0;
    Object.entries(montosPago).forEach(([k, v]) => { if (!isNaN(parseInt(k))) total += parseFloat(v) || 0; });
    total    = Math.round(total * 100) / 100;
    const vuelto    = Math.max(0, Math.round((total - saldo)  * 100) / 100);
    const faltante  = Math.max(0, Math.round((saldo  - total) * 100) / 100);

    const summary = document.getElementById('cobro-summary');
    summary.style.display = '';
    document.getElementById('cs-saldo').textContent     = '$' + fmt(saldo);
    document.getElementById('cs-ingresado').textContent = '$' + fmt(total);

    document.getElementById('cs-vuelto-row').style.display   = vuelto   > 0 ? '' : 'none';
    document.getElementById('cs-faltante-row').style.display = faltante > 0 ? '' : 'none';
    document.getElementById('cs-vuelto').textContent         = '$' + fmt(vuelto);
    document.getElementById('cs-faltante').textContent       = '$' + fmt(faltante);

    const btn = document.getElementById('btn-cobrar');
    btn.disabled    = total <= 0;
    btn.textContent = vuelto > 0 ? `Cobrar \u00b7 vuelto $${fmt(vuelto)}` : 'Cobrar';
}

function obtenerSaldoActualCobro() {
  if (!ventaSeleccionada) return 0;
  return ventaSeleccionada.estado_cobro === 'parcial'
    ? parseFloat(ventaSeleccionada.saldo_pendiente)
    : parseFloat(ventaSeleccionada.total);
}

function asignarSaldoMetodo(idMetodoPago) {
  const saldo = Math.round(obtenerSaldoActualCobro() * 100) / 100;
  if (!saldo || saldo <= 0) return;
  montosPago = { [idMetodoPago]: saldo };
  renderCobro();
}

function autoCobroEfectivo() {
  const efectivo = metodosPago.find(m => String(m.codigo || '').toLowerCase() === 'efectivo');
  if (!efectivo) {
    swalCj({ icon: 'warning', title: 'No existe método efectivo configurado' });
    return;
  }
  asignarSaldoMetodo(parseInt(efectivo.id_metodo_pago));
}

function limpiarMontosCobro() {
  montosPago = {};
  renderCobro();
}

async function confirmarCobro() {
    if (!ventaSeleccionada) return;
    if (!turnoActual) {
        swalCj({ icon: 'warning', title: 'Abr\u00ed un turno antes de cobrar' });
        return;
    }
    const saldo = ventaSeleccionada.estado_cobro === 'parcial'
        ? parseFloat(ventaSeleccionada.saldo_pendiente)
        : parseFloat(ventaSeleccionada.total);
    const pagosArr = [];
    let total = 0;
    Object.entries(montosPago).forEach(([k, v]) => {
        const idM   = parseInt(k);
        const monto = parseFloat(v) || 0;
        if (!isNaN(idM) && idM > 0 && monto > 0) {
            pagosArr.push({ id_metodo_pago: idM, monto, referencia: montosPago['ref_' + k] || '' });
            total += monto;
        }
    });
    if (pagosArr.length === 0) return;
    total = Math.round(total * 100) / 100;
    const vuelto   = Math.max(0, Math.round((total - saldo) * 100) / 100);
    const faltante = Math.max(0, Math.round((saldo - total) * 100) / 100);

    const confirm = await swalCj({
        title: '\u00bfConfirmar cobro?',
        html:  `Total: <strong>$${fmt(saldo)}</strong><br>Ingresado: <strong>$${fmt(total)}</strong>` +
               (vuelto   > 0 ? `<br>Vuelto: <strong style="color:#4ade80">$${fmt(vuelto)}</strong>` : '') +
               (faltante > 0 ? `<br><span style="color:#d97706">Pago parcial &ndash; saldo $${fmt(faltante)}</span>` : ''),
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Cobrar',
        cancelButtonText:  'Revisar',
    });
    if (!confirm.isConfirmed) return;

    const res = await api('cobrar_venta', {
        venta_id:       ventaSeleccionada.venta_id,
        id_turno_caja:  turnoActual.id_turno_caja,
      id_cajero:      CAJERO_ACTUAL.id,
        nombre_cajero:  turnoActual.nombre_cajero,
        pagos:          pagosArr,
    }, 'POST');

    if (res.success) {
        const pagado = res.data.estado_cobro === 'pagado';
        let msg = `Estado: <strong style="color:#4ade80">${pagado ? 'Pagado' : 'Parcial'}</strong>`;
        if (vuelto > 0) msg += `<br><strong style="color:#4ade80;font-size:18px">Vuelto: $${fmt(vuelto)}</strong>`;
      const stockCobroHtml = armarResumenStockHtml(res?.data?.stock_descontado || []);
      if (stockCobroHtml) {
        msg += `<br><div style="margin-top:8px;text-align:left"><div style="font-size:11px;color:#8b95a8;margin-bottom:4px;">Stock descontado al cerrar:</div>${stockCobroHtml}</div>`;
      }
        await swalCj({ title: '\u00a1Cobrado!', html: msg, icon: 'success', timer: 3000, showConfirmButton: false });
        ventaSeleccionada = null;
        montosPago = {};
        document.getElementById('cobro-empty').style.display   = '';
        document.getElementById('cobro-content').style.display = 'none';
        cargarVentas();
        cargarEstadoTurno();
    } else {
        swalCj({ icon: 'error', title: res.error || 'Error al cobrar' });
    }
}

// ── Utilidades ────────────────────────────────────────────────
function fmt(n) {
    return parseFloat(n || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function fmtCantStock(n) {
  return parseFloat(n || 0).toLocaleString('es-AR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
}

function armarResumenStockHtml(stockRows) {
  if (!Array.isArray(stockRows) || !stockRows.length) return '';
  const primeros = stockRows.slice(0, 4).map(s => {
    const codigo = parseInt(s.codigo_producto || 0) > 0 ? `[${s.codigo_producto}] ` : '';
    const nombre = String(s.nombre || 'Producto');
    const cantidad = fmtCantStock(s.cantidad || 0);
    return `<div style="font-size:12px;line-height:1.25;color:#e2e8f0;">• ${codigo}${nombre}: <strong>${cantidad}</strong></div>`;
  }).join('');
  const restantes = stockRows.length - 4;
  const extra = restantes > 0 ? `<div style="font-size:11px;color:#8b95a8;">+${restantes} producto(s) más</div>` : '';
  return `${primeros}${extra}`;
}

function swalCj(opts) {
    return Swal.fire(Object.assign({ background: '#1a1d27', color: '#e2e8f0' }, opts));
}

// ── Arranque ──────────────────────────────────────────────────
init();
</script>

<?php include('inc/footer.php'); ?>
