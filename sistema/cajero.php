<?php include('includes.php'); ?>
<script>
(function () {
  function achicarMenuCajero() {
    if (!document.body) return;
    document.body.classList.add('sidebar-collapse', 'cajero-compact');
    document.body.classList.remove('sidebar-open', 'sidebar-is-opening');
    var sb = document.getElementById('main-sidebar');
    if (sb) sb.classList.add('sidebar-no-expand');
  }
  achicarMenuCajero();
  document.addEventListener('DOMContentLoaded', achicarMenuCajero);
  window.addEventListener('load', function () {
    achicarMenuCajero();
    setTimeout(achicarMenuCajero, 60);
  });
})();
</script>

<style>
/* ======================================================
   Cajero – variables y layout dentro de AdminLTE
   ====================================================== */
:root {
  --cj-bg:      #eef3fb;
  --cj-surface: #ffffff;
  --cj-surface2:#f4f7fd;
  --cj-border:  #c9d6ea;
  --cj-accent:  #2563eb;
  --cj-accent2: #1d4ed8;
  --cj-success: #16a34a;
  --cj-warn:    #d97706;
  --cj-danger:  #dc2626;
  --cj-text:    #0f172a;
  --cj-muted:   #526079;
  --cj-radius:  10px;
}

/* Ocupar todo el espacio disponible dentro de content-wrapper */
.cajero-wrap {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background: var(--cj-bg);
  overflow: hidden;
  color: var(--cj-text);
  font-family: 'Segoe UI', system-ui, sans-serif;
  font-size: 14px;
}

/* Modo compacto: esconder navbar superior y dejar el menú lateral en iconos */
body.cajero-compact .main-header,
body.cajero-compact .main-footer {
  display: none !important;
}
body.cajero-compact .content-wrapper {
  margin-top: 0 !important;
  overflow: hidden !important;
}
body.cajero-compact .wrapper {
  overflow-x: hidden;
}
body.cajero-compact.sidebar-mini.sidebar-collapse .content-wrapper,
body.cajero-compact.sidebar-mini.sidebar-collapse .main-footer {
  margin-left: 4.6rem !important;
}
body.cajero-compact.sidebar-mini.sidebar-collapse .main-sidebar,
body.cajero-compact.sidebar-mini.sidebar-collapse .main-sidebar::before {
  margin-left: 0 !important;
  width: 4.6rem !important;
  overflow-x: hidden !important;
}
body.cajero-compact.sidebar-mini.sidebar-collapse .sidebar .nav-sidebar .nav-link p,
body.cajero-compact.sidebar-mini.sidebar-collapse .brand-text,
body.cajero-compact.sidebar-mini.sidebar-collapse .user-panel > .info {
  width: 0 !important;
  margin-left: -10px !important;
  visibility: hidden !important;
  overflow: hidden !important;
}
body.cajero-compact.sidebar-mini.sidebar-collapse .nav-sidebar .nav-header {
  display: none !important;
}
body.cajero-compact.sidebar-mini:not(.sidebar-collapse) .main-sidebar,
body.cajero-compact.sidebar-mini:not(.sidebar-collapse) .main-sidebar::before,
body.cajero-compact.sidebar-mini.sidebar-open .main-sidebar,
body.cajero-compact.sidebar-mini.sidebar-open .main-sidebar::before {
  width: 250px !important;
}
body.cajero-compact.sidebar-mini:not(.sidebar-collapse) .content-wrapper,
body.cajero-compact.sidebar-mini.sidebar-open .content-wrapper {
  margin-left: 250px !important;
}
body.cajero-compact.sidebar-mini:not(.sidebar-collapse) .sidebar .nav-sidebar .nav-link p,
body.cajero-compact.sidebar-mini:not(.sidebar-collapse) .brand-text,
body.cajero-compact.sidebar-mini:not(.sidebar-collapse) .user-panel > .info,
body.cajero-compact.sidebar-mini.sidebar-open .sidebar .nav-sidebar .nav-link p,
body.cajero-compact.sidebar-mini.sidebar-open .brand-text,
body.cajero-compact.sidebar-mini.sidebar-open .user-panel > .info {
  width: auto !important;
  margin-left: 0 !important;
  visibility: visible !important;
}

/* Modo oscuro opcional */
.cajero-wrap.modo-oscuro {
  --cj-bg: #0f1117;
  --cj-surface: #1a1d27;
  --cj-surface2: #22263a;
  --cj-border: #2e3347;
  --cj-accent: #6366f1;
  --cj-accent2: #4f46e5;
  --cj-text: #e2e8f0;
  --cj-muted: #8b95a8;
}

/* Modo diurno de alto contraste para reducir fatiga visual */
.cajero-wrap.modo-contraste {
  --cj-bg: #ffffff;
  --cj-surface: #ffffff;
  --cj-surface2: #f8fafc;
  --cj-border: #94a3b8;
  --cj-accent: #1d4ed8;
  --cj-accent2: #1e40af;
  --cj-text: #0b1220;
  --cj-muted: #334155;
}

/* ---- Barra superior interna del cajero ---- */
.cj-topbar {
  background: var(--cj-surface);
  border-bottom: 1px solid var(--cj-border);
  display: flex;
  align-items: center;
  flex-wrap: nowrap;
  gap: 8px;
  padding: 4px 8px;
  height: 44px;
  min-height: 44px;
  flex-shrink: 0;
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
  overflow: hidden;
}
.cj-topbar-id,
.cj-topbar-actions {
  display: flex;
  align-items: center;
  flex-wrap: nowrap;
  gap: 6px;
  min-width: 0;
}
.cj-topbar-id {
  flex: 0 0 auto;
}
.cj-topbar-actions {
  flex: 1 1 auto;
  justify-content: flex-end;
  overflow-x: auto;
  overflow-y: hidden;
  scrollbar-width: thin;
}
.cj-topbar h1 { font-size: 15px; font-weight: 600; letter-spacing: .5px; margin: 0; color: var(--cj-text); white-space: nowrap; }
.cj-sidebar-toggle {
  width: 32px;
  height: 30px;
  padding: 0 !important;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.cj-caja-owner {
  font-size: 11px;
  font-weight: 700;
  color: var(--cj-muted);
  background: #eef3ff;
  border: 1px solid var(--cj-border);
  border-radius: 999px;
  padding: 3px 8px;
  white-space: nowrap;
  max-width: 180px;
  overflow: hidden;
  text-overflow: ellipsis;
}
.turno-badge {
  font-size: 11px; padding: 3px 8px; border-radius: 20px;
  background: var(--cj-success); color: #fff; font-weight: 600; cursor: pointer;
  white-space: nowrap;
}
.turno-badge.cerrado { background: #dbe4f5; color: #334155; }
.cj-topbar button {
  background: var(--cj-surface2); border: 1px solid var(--cj-border);
  color: var(--cj-text); padding: 4px 8px; border-radius: 6px; cursor: pointer; font-size: 12px;
  white-space: nowrap;
  flex-shrink: 0;
  line-height: 1.2;
}
.cj-topbar button:hover { border-color: var(--cj-accent); color: var(--cj-accent); }
.cj-topbar .btn-oscuro.active,
.cj-topbar .btn-contraste.active {
  border-color: var(--cj-accent);
  color: var(--cj-accent);
  background: rgba(37,99,235,.1);
}
@media (max-width: 1480px) {
  .cj-topbar .cj-hide-lg { display: none !important; }
}
@media (max-width: 1280px) {
  .cj-topbar .cj-hide-md { display: none !important; }
  .cj-topbar h1 { font-size: 14px; }
  .cj-caja-owner { max-width: 140px; }
}
@media (max-width: 1100px) {
  .cj-topbar-id h1 { display: none; }
}

/* ---- Layout dos columnas ---- */
.cj-main {
  display: grid;
  grid-template-columns: 1fr;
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
  min-height: 0;
}
.ventas-toolbar {
  display: flex;
  align-items: center;
  gap: 8px;
}
.ventas-list-wrap {
  flex: 1;
  overflow: hidden;
  padding-right: 2px;
  min-height: 0;
  display: flex;
  flex-direction: column;
}
.panel-ventas .panel-title {
  font-size: 12px; color: var(--cj-muted); text-transform: uppercase;
  letter-spacing: 1px; margin-bottom: 4px; display: flex; align-items: center; gap: 8px;
}
.panel-ventas .panel-title button {
  background: none; border: none; color: var(--cj-accent); cursor: pointer; font-size: 11px;
}
.pend-secciones {
  display: inline-flex;
  gap: 6px;
}
.pend-secciones .sec-btn {
  border: 1px solid var(--cj-border);
  background: var(--cj-surface2);
  color: var(--cj-muted);
  border-radius: 999px;
  padding: 3px 10px;
  font-size: 11px;
  font-weight: 800;
  cursor: pointer;
}
.pend-secciones .sec-btn .sec-count {
  margin-left: 4px;
  font-weight: 900;
}
.pend-secciones .sec-btn.active {
  border-color: #2563eb;
  background: rgba(37, 99, 235, 0.12);
  color: #1e40af;
}

.scan-ticket-row {
  display: flex;
  gap: 8px;
  margin: 2px 0 6px;
  flex-shrink: 0;
  flex-wrap: wrap;
}
.scan-ticket-row input {
  flex: 1;
  background: var(--cj-surface2);
  border: 1px solid var(--cj-border);
  color: var(--cj-text);
  border-radius: 8px;
  padding: 8px 10px;
  font-size: 13px;
  outline: none;
  box-shadow: inset 0 0 0 1px transparent;
}
.scan-ticket-row input:focus {
  border-color: var(--cj-accent);
  box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.14);
}
.scan-ticket-row button {
  background: var(--cj-surface2);
  border: 1px solid var(--cj-border);
  color: var(--cj-text);
  border-radius: 8px;
  padding: 0 14px;
  cursor: pointer;
  font-size: 12px;
  font-weight: 700;
}
.scan-ticket-row button:hover {
  border-color: var(--cj-accent);
  color: #1e40af;
}
.scan-ticket-row button.btn-scan-vd {
  background: #16a34a;
  border-color: #16a34a;
  color: #fff;
}
.scan-ticket-row button.btn-scan-vd:hover {
  filter: brightness(1.08);
  color: #fff;
  border-color: #15803d;
}
.scan-ticket-row button.btn-scan-pp {
  background: #ea580c;
  border-color: #ea580c;
  color: #fff;
}
.scan-ticket-row button.btn-scan-pp:hover {
  filter: brightness(1.08);
  color: #fff;
  border-color: #c2410c;
}
.scan-ticket-hint {
  font-size: 10px;
  color: var(--cj-muted);
  margin-top: -4px;
  margin-bottom: 4px;
}

.turno-live-box {
  background: var(--cj-surface);
  border: 1px solid var(--cj-border);
  border-radius: 10px;
  padding: 6px 8px;
  margin-bottom: 0;
  flex-shrink: 0;
}
.turno-live-title {
  font-size: 10px;
  color: var(--cj-muted);
  text-transform: uppercase;
  letter-spacing: 1px;
  margin-bottom: 3px;
}
.turno-live-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 11px;
  padding: 2px 0;
  border-bottom: 1px solid rgba(255,255,255,.05);
}
.turno-live-row:last-child { border-bottom: none; }
.turno-live-row.total {
  font-weight: 800;
  color: var(--cj-text);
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
  margin-top: 5px;
  font-size: 10px;
  color: var(--cj-muted);
  border-top: 1px solid rgba(255,255,255,.05);
  padding-top: 4px;
}

.turno-live-detalles {
  margin-top: 6px;
  border-top: 1px solid rgba(255,255,255,.06);
  padding-top: 6px;
}
.turno-live-detalles summary {
  font-size: 11px;
  color: var(--cj-accent);
  cursor: pointer;
  user-select: none;
  font-weight: 700;
}
.turno-live-detalles summary:focus {
  outline: none;
}
.turno-live-detalles .turno-live-row {
  font-size: 11px;
  padding: 2px 0;
}

.mov-list {
  margin-top: 4px;
  max-height: 44px;
  overflow-y: auto;
  border-top: 1px solid rgba(255,255,255,.06);
  padding-top: 3px;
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
.mov-item .mi-right { font-weight: 700; color: var(--cj-text); }
.mov-item .mi-meta { font-size: 10px; color: #94a3b8; margin-top: 2px; }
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
  background: var(--cj-surface); border: 1px solid var(--cj-border);
  border-radius: 8px; padding: 6px 8px; cursor: pointer;
  transition: border-color .15s, background .15s;
}
.venta-card:hover          { border-color: var(--cj-accent); background: #eef4ff; }
.venta-card.selected       { border-color: var(--cj-accent); background: #e8f0ff; box-shadow: 0 0 0 1px rgba(37,99,235,.25); }
.venta-card.parcial        { border-left: 3px solid var(--cj-warn); }
.venta-card.bloqueado,
.pedido-prep-card.bloqueado,
.ingreso-lote-card.bloqueado {
  opacity: .72;
  cursor: not-allowed;
}
.venta-card.bloqueado:hover,
.pedido-prep-card.bloqueado:hover,
.ingreso-lote-card.bloqueado:hover {
  border-color: var(--cj-border);
  background: var(--cj-surface);
}
.venta-card .vc-top        { display: flex; justify-content: space-between; align-items: center; gap: 6px; }
.venta-card .vc-id         { font-weight: 800; font-size: 12px; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.venta-card .vc-id-tech    { font-size: 9px; color: var(--cj-muted); }
.venta-card .vc-hora       { font-size: 10px; color: var(--cj-muted); flex-shrink: 0; }
.venta-card .vc-vendedor   { font-size: 11px; color: var(--cj-muted); margin-top: 2px; display: flex; align-items: center; gap: 5px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.venta-card .vc-items      { font-size: 10px; color: var(--cj-muted); margin-top: 2px; line-height: 1.3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.dot { width: 7px; height: 7px; border-radius: 50%; display: inline-block; flex-shrink: 0; }
.venta-card .vc-total      { margin-top: 3px; display: flex; justify-content: space-between; align-items: baseline; }
.venta-card .vc-total .lbl { font-size: 10px; color: var(--cj-muted); }
.venta-card .vc-total .val { font-size: 13px; font-weight: 800; color: var(--cj-text); }
.venta-card .vc-saldo      { font-size: 10px; color: var(--cj-warn); font-weight: 600; }
.venta-card .vc-estado     { font-size: 9px; padding: 1px 6px; border-radius: 8px; background: #e2e8f0; color: #475569; flex-shrink: 0; font-weight: 700; }
.venta-card .vc-estado.parcial { background: #78350f; color: #fbbf24; }
.venta-card .vc-actions {
  display: flex;
  gap: 4px;
  margin-top: 4px;
}
.venta-card .vc-actions button {
  flex: 1;
  margin-top: 0 !important;
  width: auto !important;
  background: var(--cj-surface2);
  border: 1px solid var(--cj-border);
  color: var(--cj-muted);
  border-radius: 5px;
  padding: 2px 6px;
  font-size: 10px;
  font-weight: 700;
  cursor: pointer;
  line-height: 1.3;
}
.venta-card .vc-actions button.danger {
  background: #fef2f2;
  border-color: #fecaca;
  color: #b91c1c;
}
.venta-card .vc-actions button.primary {
  background: #eff6ff;
  border-color: #bfdbfe;
  color: #1d4ed8;
}
.reserva-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 9px;
  font-weight: 800;
  border-radius: 999px;
  padding: 1px 6px;
  margin-top: 3px;
}
.reserva-badge.otro { background: #7f1d1d; color: #fecaca; }
.reserva-badge.propia { background: #14532d; color: #86efac; }
.badge-count { background: var(--cj-danger); color: #fff; font-size: 11px; font-weight: 700; border-radius: 10px; padding: 1px 6px; }
.empty-list { color: var(--cj-muted); text-align: center; padding: 18px 6px; font-size: 12px; }

#seccion-ingresos {
  min-height: 0;
  flex: 1;
  overflow-y: auto;
}
.pend-grid-vp {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
  flex: 1;
  min-height: 0;
}
.pend-col {
  display: flex;
  flex-direction: column;
  min-height: 0;
  min-width: 0;
  background: var(--cj-surface2);
  border: 1px solid var(--cj-border);
  border-radius: 10px;
  padding: 6px;
}
.pend-col-head {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 11px;
  font-weight: 800;
  text-transform: uppercase;
  letter-spacing: .5px;
  color: var(--cj-muted);
  padding: 2px 4px 6px;
  flex-shrink: 0;
}
.pend-col-head .sec-count {
  background: #e2e8f0;
  color: #1e293b;
  border-radius: 999px;
  padding: 1px 7px;
  font-size: 11px;
  font-weight: 900;
}
.pend-col-head .btn-nuevo-lote-manual {
  margin-left: auto;
  text-transform: none;
  letter-spacing: 0;
}
.pend-col-head-sub {
  padding-top: 10px;
}
.pend-col-list,
.pend-col-scroll,
#lista-pedidos-prep,
#lista-pedidos-cancelados {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.pend-col-list,
.pend-col-scroll {
  flex: 1;
  overflow-y: auto;
  min-height: 0;
}
@media (max-width: 980px) {
  .pend-grid-vp { grid-template-columns: 1fr; }
}
.cajero-wrap.modo-oscuro .venta-card .vc-estado {
  background: #334155;
  color: #cbd5e1;
}
.cajero-wrap.modo-oscuro .venta-card .vc-actions button {
  background: #1e2937;
  border-color: #334155;
  color: #94a3b8;
}
.cajero-wrap.modo-oscuro .venta-card .vc-actions button.danger {
  background: #3f1d1d;
  border-color: #7f1d1d;
  color: #fecaca;
}
.cajero-wrap.modo-oscuro .venta-card .vc-actions button.primary {
  background: #1e3a5f;
  border-color: #2563eb;
  color: #bfdbfe;
}
.cajero-wrap.modo-oscuro .pend-col-head .sec-count {
  background: #334155;
  color: #e2e8f0;
}

@media (max-height: 820px) {
  .turno-live-box { padding: 6px 8px; }
  .mov-list { max-height: 72px; }
  .scan-ticket-hint { display: none; }
}

@keyframes pulseHighlightLote {
  0% {
    box-shadow: 0 0 0 0 rgba(2, 132, 199, 0.7);
    border-color: #0284c7;
  }
  50% {
    box-shadow: 0 0 15px 4px rgba(2, 132, 199, 0.45);
    border-color: #38bdf8;
  }
  100% {
    box-shadow: 0 0 0 0 rgba(2, 132, 199, 0);
    border-color: #0284c7;
  }
}

.ingreso-lote-card {
  background: var(--cj-surface);
  border: 2px solid #334155;
  border-radius: var(--cj-radius);
  padding: 10px 12px;
  margin-bottom: 8px;
  transition: all 0.25s ease-in-out;
}
.ingreso-lote-card.lote-highlighted {
  border: 2px solid #0284c7 !important;
  background: rgba(2, 132, 199, 0.08) !important;
  animation: pulseHighlightLote 2s infinite ease-in-out;
}
.ingreso-lote-card .il-top {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 8px;
  margin-bottom: 4px;
}
.ingreso-lote-card .il-id { font-size: 13px; font-weight: 800; color: var(--cj-text); }
.ingreso-lote-card .il-meta { font-size: 11px; color: var(--cj-muted); }
.ingreso-lote-card .il-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  font-size: 12px;
  color: var(--cj-text);
  margin-top: 2px;
}
.ingreso-lote-card .il-btn {
  margin-top: 8px;
  border: 1px solid var(--cj-accent);
  background: rgba(37, 99, 235, 0.12);
  color: var(--cj-accent2);
  border-radius: 8px;
  padding: 7px 10px;
  font-size: 12px;
  font-weight: 800;
  cursor: pointer;
}
.ingreso-lote-card .il-btn:hover {
  background: rgba(37, 99, 235, 0.18);
  color: var(--cj-accent2);
}
.ingreso-lote-actions {
  display: flex;
  flex-wrap: nowrap;
  gap: 8px;
  margin-top: 8px;
}
.ingreso-lote-actions .il-btn { margin-top: 0; flex: 1; }
.ingreso-lote-actions .il-btn.detalle {
  border-color: #64748b;
  background: rgba(100, 116, 139, 0.1);
  color: #334155;
}
.ingreso-lote-actions .il-btn.detalle:hover {
  background: rgba(100, 116, 139, 0.3);
}
.ingreso-lote-actions .il-btn[disabled] {
  opacity: .55;
  cursor: not-allowed;
}
.ingreso-lote-actions .il-btn-elim {
  margin-top: 0;
  flex: none;
  width: 34px;
  padding: 0;
  background: rgba(127,29,29,0.35);
  border-color: #ef4444;
  color: #fca5a5;
  font-size: 15px;
  line-height: 1;
}
.ingreso-lote-actions .il-btn-elim:hover {
  background: rgba(220,38,38,0.55);
  color: #fff;
}

/* ---- Botón Nuevo Lote Manual ---- */
.btn-nuevo-lote-manual {
  font-size: 11px;
  font-weight: 700;
  padding: 4px 10px;
  border-radius: 6px;
  border: 1px solid #16a34a;
  background: rgba(22,163,74,.12);
  color: #15803d;
  cursor: pointer;
  white-space: nowrap;
}
.btn-nuevo-lote-manual:hover { background: rgba(22,163,74,.22); }

/* ---- Modal Nuevo Lote Manual ---- */
.cj-modal-bg {
  display: none;
  position: fixed;
  inset: 0;
  z-index: 9999;
  background: rgba(0,0,0,.55);
  align-items: center;
  justify-content: center;
}
.cj-modal-bg.open { display: flex; }
.cj-modal {
  background: #fff;
  border-radius: 10px;
  box-shadow: 0 8px 32px rgba(0,0,0,.28);
  width: min(820px, 96vw);
  height: min(680px, 92vh);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}
.cj-modal-header {
  padding: 14px 18px;
  font-weight: 700;
  font-size: 15px;
  border-bottom: 1px solid #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.cj-modal-close {
  background: none;
  border: none;
  font-size: 18px;
  cursor: pointer;
  color: #64748b;
  line-height: 1;
}
.cj-modal-body {
  padding: 16px 20px;
  overflow-y: auto;
  overflow-x: hidden;
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-height: 0;
}
.cj-modal-footer {
  padding: 12px 18px;
  border-top: 1px solid #e2e8f0;
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}
.cj-modal-footer button {
  padding: 7px 18px;
  border-radius: 6px;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  border: 1px solid #cbd5e1;
  background: #f8fafc;
  color: #334155;
}
.cj-modal-footer button.primary {
  background: #16a34a;
  border-color: #15803d;
  color: #fff;
}
.cj-modal-footer button.primary:disabled { opacity: .5; cursor: not-allowed; }
.nl-add-row {
  display: grid;
  grid-template-columns: 1fr 110px 120px auto;
  gap: 8px;
  align-items: center;
}
.nl-add-row input {
  padding: 8px 10px;
  border-radius: 7px;
  border: 1px solid #cbd5e1;
  font-size: 14px;
  width: 100%;
  box-sizing: border-box;
}
.nl-add-row input:focus { outline: none; border-color: #3b82f6; box-shadow: 0 0 0 2px rgba(59,130,246,.15); }
.nl-add-row button {
  padding: 8px 14px;
  border-radius: 7px;
  border: 1px solid #16a34a;
  background: rgba(22,163,74,.1);
  color: #15803d;
  font-weight: 700;
  font-size: 14px;
  cursor: pointer;
  white-space: nowrap;
}
.nl-add-row button:hover { background: rgba(22,163,74,.22); }

.ai-search-grid {
  display: grid;
  grid-template-columns: 1.15fr .65fr .35fr;
  gap: 10px;
  align-items: end;
}
.ai-search-box {
  position: relative;
}
.ai-search-box input,
.ai-add-side input,
.ai-add-side select {
  width: 100%;
  padding: 10px 12px;
  border-radius: 9px;
  border: 1px solid #cbd5e1;
  background: #fff;
  font-size: 14px;
  box-sizing: border-box;
}
.ai-search-box input:focus,
.ai-add-side input:focus,
.ai-add-side select:focus {
  outline: none;
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37,99,235,.12);
}
.ai-results {
  border: 1px solid #dbe3ef;
  border-radius: 10px;
  overflow: hidden;
  background: #fff;
  max-height: 330px;
  overflow-y: auto;
}
.ai-result {
  display: flex;
  justify-content: space-between;
  gap: 14px;
  padding: 10px 12px;
  border-bottom: 1px solid #eef2f7;
  cursor: pointer;
}
.ai-result:last-child { border-bottom: 0; }
.ai-result:hover,
.ai-result.active {
  background: #eff6ff;
}
.ai-result-main {
  min-width: 0;
}
.ai-result-name {
  font-size: 14px;
  font-weight: 700;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.ai-result-meta {
  margin-top: 3px;
  font-size: 11px;
  color: #64748b;
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
.ai-result-price {
  text-align: right;
  white-space: nowrap;
  font-size: 12px;
  color: #334155;
}
.ai-result-price strong {
  display: block;
  font-size: 14px;
  color: #166534;
}
.ai-selected-card {
  border: 1px solid #dbe3ef;
  border-radius: 12px;
  background: linear-gradient(180deg, #f8fbff 0%, #fff 100%);
  padding: 12px 14px;
}
.ai-selected-top {
  display: flex;
  justify-content: space-between;
  gap: 12px;
  align-items: flex-start;
}
.ai-selected-name {
  font-size: 16px;
  font-weight: 800;
  color: #0f172a;
}
.ai-selected-sub {
  margin-top: 4px;
  font-size: 12px;
  color: #64748b;
}
.ai-selected-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  margin-top: 8px;
  padding: 5px 10px;
  border-radius: 999px;
  background: #e0f2fe;
  color: #075985;
  font-size: 11px;
  font-weight: 700;
}
.ai-empty-state {
  padding: 18px 14px;
  text-align: center;
  color: #64748b;
  font-size: 13px;
}
.ai-quick-hint {
  color: #64748b;
  font-size: 12px;
  margin-top: 4px;
}
.ai-filters {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-top: 6px;
}
.ai-filter {
  border: 1px solid #dbe3ef;
  background: #f8fafc;
  color: #334155;
  border-radius: 999px;
  padding: 6px 10px;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
}
.ai-filter:hover { background: #eff6ff; border-color: #bfdbfe; }
.nl-items-wrap {
  flex: 1;
  min-height: 0;
  overflow-y: auto;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #f8fafc;
}
.nl-items-list { display: flex; flex-direction: column; gap: 0; }
.nl-item-row {
  display: grid;
  grid-template-columns: 1fr 110px 120px 32px;
  gap: 8px;
  align-items: center;
  padding: 6px 10px;
  border-bottom: 1px solid #e2e8f0;
}
.nl-item-row:last-child { border-bottom: none; }
.nl-item-row input {
  padding: 3px 6px;
  border-radius: 5px;
  border: 1px solid #e2e8f0;
  font-size: 12px;
  width: 100%;
  box-sizing: border-box;
}
.nl-item-del {
  background: none;
  border: none;
  color: #ef4444;
  cursor: pointer;
  font-size: 14px;
  padding: 2px;
}

/* ---- Pedidos de Preparación ---- */
.pedido-prep-card {
  background: var(--cj-surface);
  border: 2px solid #16a34a;
  border-radius: var(--cj-radius);
  padding: 10px 14px;
  margin-bottom: 8px;
  cursor: pointer;
  transition: border-color .15s, background .15s;
}
.pedido-prep-card:hover { background: #ecfdf3; border-color: #22c55e; }

/* ---- Panel de cobro ---- */
.panel-cobro {
  background: var(--cj-surface); border-left: 1px solid var(--cj-border);
  display: none;
  flex-direction: column;
  overflow: hidden;
}
#cobro-modal-backdrop {
  display: none;
  position: fixed;
  inset: 0;
  z-index: 1058;
  background: rgba(0,0,0,.55);
}
#cobro-modal-backdrop.open {
  display: block;
}
.panel-cobro.en-modal {
  display: flex;
  position: fixed;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: min(780px, 96vw);
  height: min(92vh, 920px);
  border: 1px solid var(--cj-border);
  border-radius: 14px;
  box-shadow: 0 28px 70px rgba(2, 6, 23, 0.62);
  z-index: 1059;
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
.cobro-total-box .ctb-val { font-size: 22px; font-weight: 900; color: var(--cj-text); }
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
.pago-input-row .pir-dup {
  background: transparent; border: 1px solid #4ade80; color: #4ade80;
  border-radius: 5px; width: 26px; height: 26px; padding: 0;
  cursor: pointer; font-size: 17px; font-weight: 700; line-height: 1; flex-shrink: 0;
}
.pago-input-row .pir-dup:hover { background: rgba(74,222,128,.15); }
.pago-input-row .pir-del {
  background: transparent; border: 1px solid #ef4444; color: #ef4444;
  border-radius: 5px; width: 26px; height: 26px; padding: 0;
  cursor: pointer; font-size: 17px; font-weight: 700; line-height: 1; flex-shrink: 0;
}
.pago-input-row .pir-del:hover { background: rgba(239,68,68,.15); }
.pago-input-row .pir-ajuste-pct {
  width: 54px; background: transparent; border: none;
  border-bottom: 1px solid var(--cj-border); color: var(--cj-muted);
  font-size: 12px; text-align: right; padding: 2px 2px; outline: none;
}
.pago-input-row .pir-ajuste-pct:focus { border-color: var(--cj-accent); }
.pago-input-row .pir-ajuste-sentido {
  background: transparent; border: 1px solid var(--cj-border); color: var(--cj-muted);
  border-radius: 5px; font-size: 11px; padding: 3px 4px; cursor: pointer; flex-shrink: 0;
}
.pago-input-row .pir-ajuste-sentido:focus { outline: none; border-color: var(--cj-accent); }
.pago-input-row .pir-aplicar {
  background: transparent; border: 1px solid #6366f1; color: #6366f1;
  border-radius: 5px; padding: 3px 7px; font-size: 11px; font-weight: 700;
  cursor: pointer; flex-shrink: 0;
}
.pago-input-row .pir-aplicar:hover { background: rgba(99,102,241,.18); }

.cobro-summary {
  background: var(--cj-surface2); border-radius: var(--cj-radius); padding: 10px 14px;
  font-size: 13px; display: none; flex-direction: column; gap: 4px;
}
.cobro-summary .cs-row          { display: flex; justify-content: space-between; }
.cobro-summary .cs-row.highlight { color: var(--cj-text); font-weight: 700; }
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
#modal-vd-cantidad  { z-index: 1080; }
#modal-consulta-ctacte { z-index: 1085; }
.swal2-container { z-index: 20000 !important; }
.cj-modal-box {
  background: var(--cj-surface); border: 1px solid var(--cj-border);
  border-radius: 14px; padding: 24px; width: min(480px, 95vw); max-height: 90vh; overflow-y: auto;
}
.cj-modal-box.modal-cobro-resumen-box { width: min(620px, 95vw); }
#modal-movimiento .cj-modal-box { width: min(600px, 96vw); }
.resumen-cobro-body {
  display: flex;
  flex-direction: column;
  gap: 10px;
  font-size: 13px;
  color: var(--cj-text);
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

.cliente-picker-box {
  width: min(760px, 96vw);
}
.cta-consulta-box { width: min(920px, 96vw); }
.cta-consulta-fechas {
  display: flex;
  flex-wrap: wrap;
  align-items: flex-end;
  gap: 8px;
  margin: 4px 0 8px;
}
.cta-consulta-fechas label {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: 11px;
  color: var(--cj-muted);
  font-weight: 600;
}
.cta-consulta-fechas input[type="date"] {
  background: var(--cj-surface2);
  border: 1px solid var(--cj-border);
  color: var(--cj-text);
  border-radius: 6px;
  padding: 6px 8px;
  font-size: 13px;
  outline: none;
  min-width: 138px;
}
.cta-consulta-fechas input[type="date"]:focus { border-color: var(--cj-accent); }
.cta-fecha-btn {
  background: #1e3a5f;
  border: 1px solid #1d4ed8;
  color: #bfdbfe;
  border-radius: 6px;
  padding: 7px 12px;
  font-size: 12px;
  font-weight: 700;
  cursor: pointer;
  height: 32px;
}
.cta-fecha-btn:hover { filter: brightness(1.08); }
.cta-fecha-btn-print {
  background: var(--cj-accent);
  border-color: var(--cj-accent);
  color: #fff;
}
.cta-fecha-btn-print:disabled {
  background: #374151;
  border-color: var(--cj-border);
  color: var(--cj-muted);
  cursor: not-allowed;
  filter: none;
}
.cta-consulta-tabs {
  display: flex;
  gap: 6px;
  margin-bottom: 10px;
}
.cta-tab {
  flex: 1;
  background: var(--cj-surface2);
  border: 1px solid var(--cj-border);
  color: var(--cj-muted);
  border-radius: 8px;
  padding: 8px 10px;
  font-size: 13px;
  font-weight: 700;
  cursor: pointer;
}
.cta-tab.active {
  background: #1e3a5f;
  border-color: #1d4ed8;
  color: #bfdbfe;
}
.cta-consulta-resumen {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  gap: 8px;
  margin: 8px 0 10px;
}
.cta-consulta-kpi {
  background: var(--cj-surface2);
  border: 1px solid var(--cj-border);
  border-radius: 8px;
  padding: 8px 10px;
  font-size: 12px;
  color: var(--cj-muted);
}
.cta-consulta-kpi strong {
  display: block;
  color: var(--cj-text);
  font-size: 15px;
  margin-top: 2px;
}
.cta-consulta-kpi .cta-saldo-pos,
.cta-consulta-tabla .cta-saldo-pos { color: #fca5a5; }
.cta-consulta-kpi .cta-saldo-neg,
.cta-consulta-tabla .cta-saldo-neg { color: #86efac; }
.cta-consulta-tabla-wrap {
  max-height: 46vh;
  overflow: auto;
  border: 1px solid var(--cj-border);
  border-radius: 8px;
}
.cta-consulta-tabla {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
}
.cta-consulta-tabla th {
  position: sticky;
  top: 0;
  background: #1f2937;
  color: #cbd5e1;
  text-align: left;
  padding: 7px 6px;
  font-weight: 700;
}
.cta-consulta-tabla td {
  padding: 6px;
  border-bottom: 1px solid var(--cj-border);
  color: var(--cj-text);
  vertical-align: top;
}
.cta-consulta-tabla .cta-debe { color: #fca5a5; font-weight: 700; text-align: right; }
.cta-consulta-tabla .cta-haber { color: #86efac; font-weight: 700; text-align: right; }
.cta-consulta-tabla .cta-saldo { text-align: right; font-weight: 700; }
.cta-consulta-tabla .cta-fila-saldo-ant td { background: rgba(30, 58, 95, 0.35); font-style: italic; }
.cta-btn-ticket {
  display: inline-block;
  margin-top: 5px;
  background: #16a34a;
  border: 1px solid #15803d;
  color: #fff;
  border-radius: 6px;
  padding: 4px 8px;
  font-size: 11px;
  font-weight: 800;
  cursor: pointer;
  line-height: 1.2;
  white-space: nowrap;
}
.cta-btn-ticket:hover { filter: brightness(1.08); }
.cliente-picker-search {
  position: sticky;
  top: 0;
  background: var(--cj-surface);
  z-index: 2;
  padding-bottom: 8px;
}
.cliente-picker-search input {
  width: 100%;
  background: var(--cj-surface2);
  border: 1px solid var(--cj-border);
  color: var(--cj-text);
  border-radius: 10px;
  padding: 10px 12px;
  font-size: 14px;
  outline: none;
}
.cliente-picker-search input:focus {
  border-color: var(--cj-accent);
}
.cliente-picker-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
  max-height: 46vh;
  overflow-y: auto;
  padding-right: 4px;
  margin-top: 6px;
}
.cliente-picker-item {
  border: 1px solid var(--cj-border);
  background: var(--cj-surface2);
  border-radius: 10px;
  padding: 10px 12px;
  cursor: pointer;
  transition: border-color .12s, transform .12s, background .12s;
}
.cliente-picker-item:hover {
  border-color: var(--cj-accent);
  transform: translateY(-1px);
}
.cliente-picker-item.active {
  border-color: #2563eb;
  background: rgba(37, 99, 235, 0.1);
}
.cliente-picker-item .cp-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 4px;
}
.cliente-picker-item .cp-nombre {
  font-size: 14px;
  font-weight: 700;
  color: var(--cj-text);
}
.cliente-picker-item .cp-id {
  font-size: 11px;
  color: var(--cj-muted);
}
.cliente-picker-item .cp-meta {
  font-size: 12px;
  color: var(--cj-muted);
  line-height: 1.35;
}
.cliente-picker-item .cp-badge {
  font-size: 10px;
  font-weight: 800;
  border-radius: 999px;
  padding: 3px 8px;
  border: 1px solid #14532d;
  color: #86efac;
  background: rgba(20, 83, 45, 0.25);
}
.cliente-picker-empty {
  font-size: 13px;
  color: var(--cj-muted);
  text-align: center;
  border: 1px dashed var(--cj-border);
  border-radius: 10px;
  padding: 22px 10px;
}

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

/* ── Venta Directa (Modo Legacy) ── */
.vd-modal-box {
  width: min(680px, 96vw);
  max-height: 92vh;
  display: flex;
  flex-direction: column;
  overflow: visible;
}
.vd-scan-wrap {
  display: flex;
  gap: 8px;
  align-items: center;
}
.vd-scan-wrap input {
  flex: 1;
  background: var(--cj-surface2);
  border: 2px solid var(--cj-accent);
  color: var(--cj-text);
  border-radius: 8px;
  padding: 10px 14px;
  font-size: 16px;
  font-weight: 600;
  outline: none;
  letter-spacing: .5px;
}
.vd-scan-wrap input:focus { box-shadow: 0 0 0 3px rgba(37,99,235,.2); }
.vd-cliente-wrap {
  margin: 0 0 10px;
  padding: 10px 12px;
  border: 1px solid var(--cj-border);
  border-radius: 8px;
  background: var(--cj-surface2);
  position: relative;
  z-index: 6;
}
.vd-cliente-wrap label {
  display: block;
  font-size: 11px;
  font-weight: 700;
  color: var(--cj-muted);
  text-transform: uppercase;
  letter-spacing: .04em;
  margin-bottom: 6px;
}
.vd-cliente-search {
  position: relative;
}
.vd-cliente-search input {
  width: 100%;
  background: var(--cj-bg, #0f172a);
  border: 1px solid var(--cj-border);
  color: var(--cj-text);
  border-radius: 7px;
  padding: 8px 10px;
  font-size: 13px;
  outline: none;
  box-sizing: border-box;
}
.vd-cliente-search input:focus { border-color: #0f766e; box-shadow: 0 0 0 2px rgba(15,118,110,.25); }
.vd-cliente-lista {
  display: none;
  position: absolute;
  top: calc(100% + 4px);
  left: 0;
  right: 0;
  z-index: 80;
  max-height: 180px;
  overflow-y: auto;
  background: var(--cj-surface, #1e293b);
  border: 1px solid var(--cj-border);
  border-radius: 8px;
  box-shadow: 0 10px 24px rgba(0,0,0,.28);
}
.vd-cliente-dd-item {
  padding: 8px 10px;
  cursor: pointer;
  border-bottom: 1px solid var(--cj-border);
  display: flex;
  justify-content: space-between;
  gap: 8px;
  align-items: center;
  transition: background-color 0.1s ease;
}
.vd-cliente-dd-item:hover,
.vd-cliente-dd-item.active {
  background: rgba(37, 99, 235, 0.22) !important;
}
.vd-cliente-sel {
  display: none;
  margin-top: 8px;
  padding: 8px 10px;
  border-radius: 7px;
  border: 1px solid #115e59;
  background: rgba(15,118,110,.18);
  font-size: 13px;
  color: var(--cj-text);
}
.vd-cliente-sel .vd-cli-actions {
  margin-top: 6px;
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}
.vd-cart-wrap {
  flex: 1;
  overflow-y: auto;
  min-height: 120px;
  max-height: 370px;
  border: 1px solid var(--cj-border);
  border-radius: 8px;
  background: var(--cj-surface2);
  margin: 10px 0 0;
}
.vd-item-row {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  padding: 9px 12px;
  border-bottom: 1px solid var(--cj-border);
  font-size: 13px;
}
.vd-item-row:last-child { border-bottom: none; }
.vd-item-row.cancelado { opacity: .45; }
.vdi-info { flex: 1; }
.vdi-codigo { font-weight: 700; color: var(--cj-text); }
.vdi-detalle { font-size: 12px; color: var(--cj-muted); margin-top: 2px; }
.vdi-cancelado {
  font-size: 11px; font-weight: 800; color: var(--cj-danger);
  letter-spacing: .08em; margin-top: 2px;
}
.vdi-cancel-btn {
  background: transparent; border: 1px solid var(--cj-border);
  color: var(--cj-muted); width: 28px; height: 28px;
  border-radius: 6px; cursor: pointer; font-size: 14px;
  padding: 0; flex-shrink: 0; line-height: 1;
}
.vdi-cancel-btn:hover { border-color: var(--cj-danger); color: var(--cj-danger); }
.vd-totales-bar {
  display: flex; justify-content: space-between; align-items: center;
  padding: 10px 4px 4px;
  font-size: 13px; color: var(--cj-muted);
}
.vd-totales-bar .vd-grand-total {
  font-size: 22px; font-weight: 900; color: var(--cj-text);
}
.btn-vd-cobrar {
  background: var(--cj-success); color: #fff; border: none;
  border-radius: 8px; padding: 11px 24px; font-size: 15px;
  font-weight: 700; cursor: pointer; flex: 1;
}
.btn-vd-cobrar:hover { filter: brightness(1.1); }
.btn-vd-cobrar:disabled { background: #374151; color: var(--cj-muted); cursor: not-allowed; }
/* Cantidad sub-modal */
.vd-qty-modal { width: min(340px, 96vw); }
.vd-qty-modal .vd-prod-nombre {
  font-size: 17px; font-weight: 700; color: var(--cj-text); margin-bottom: 6px;
}
.vd-qty-modal .vd-prod-precio {
  font-size: 13px; color: var(--cj-muted); margin-bottom: 14px;
}
.vd-qty-big-input {
  width: 100%; background: var(--cj-surface2); border: 2px solid var(--cj-accent);
  color: var(--cj-text); border-radius: 8px; padding: 12px 14px;
  font-size: 22px; font-weight: 700; text-align: center; outline: none;
}
.vd-qty-big-input:focus { box-shadow: 0 0 0 3px rgba(37,99,235,.2); }
</style>

<!-- Content Wrapper -->
<div class="content-wrapper" style="padding:0; overflow:hidden;">

<div class="cajero-wrap">

  <!-- Barra superior interna -->
  <div class="cj-topbar">
    <div class="cj-topbar-id">
      <button type="button" class="cj-sidebar-toggle" data-widget="pushmenu" title="Menú"><i class="fas fa-bars"></i></button>
      <h1>&#128970; Cajero</h1>
      <span class="cj-caja-owner" id="cj-caja-owner"></span>
      <span id="turno-badge" class="turno-badge cerrado" onclick="abrirModalTurno()">Sin turno</span>
    </div>
    <div class="cj-topbar-actions">
      <div id="cj-clock" class="cj-hide-lg" style="font-size:13px;color:var(--cj-muted);"></div>
      <button id="btn-oscuro" class="btn-oscuro" onclick="toggleModoOscuro()">Oscuro</button>
      <button id="btn-contraste" class="btn-contraste cj-hide-lg" onclick="toggleModoContraste()">Contraste</button>
      <button onclick="location.href='caja_actual'">Caja actual</button>
      <button onclick="location.href='caja_historica'">Histórica</button>
      <button onclick="abrirConsultaCtaCte()" style="background:#1e3a5f;border:1px solid #1d4ed8;color:#bfdbfe;font-weight:700;" title="Consultar cuenta corriente de clientes y proveedores">Cta. Cte.</button>
      <button class="cj-hide-md" onclick="location.href='ingreso_lotes_historial'" style="background:#0f766e;border:2px solid #0f766e;color:#fff;font-weight:700;" title="Historial de lotes procesados con correcciones">Lotes</button>
<?php if (((int)($_SESSION['login']['rol'] ?? 0)) !== 5): ?>
      <button class="cj-hide-md" onclick="location.href='buzon_admin'">Buzón</button>
<?php endif; ?>
      <button id="btn-rendir-chofer" style="display:none;background:#0f766e;border:2px solid #0f766e;color:#fff;font-weight:800;" onclick="location.href='rendicion_chofer'">Rendir chofer</button>
      <button id="btn-movimiento" style="display:none;" onclick="abrirModalMovimiento()">Movimiento</button>
      <button id="btn-cerrar-turno" style="display:none;" onclick="abrirModalCierre()">Cerrar Turno</button>
    </div>
  </div>

  <div class="cj-main">

    <!-- Columna izquierda: ventas pendientes -->
    <div class="panel-ventas">
      <div class="turno-live-box" id="turno-live-box">
        <div class="turno-live-title">Caja actual</div>
        <div id="turno-live-detalle" class="text-muted" style="font-size:12px;">Sin turno abierto</div>
        <div class="mov-list" id="movimientos-turno-list"></div>
      </div>
      <div class="panel-title ventas-toolbar">
        <span>Pendientes</span>
        <span id="badge-total-pendientes" class="badge-count" style="display:none;background:#475569;margin-left:6px;"></span>
        <span style="flex:1"></span>
        <span class="pend-secciones">
          <button id="sec-ingresos" class="sec-btn" onclick="setSeccionPendientes('ingresos')">Ingresos <span id="sec-count-ingresos" class="sec-count">0</span></button>
          <button id="sec-vp" class="sec-btn active" onclick="setSeccionPendientes('ventas')">Ventas / Pedidos</button>
        </span>
        <span style="font-size:10px;color:var(--cj-muted);">Auto 8s</span>
        <button onclick="cargarPendientes()">&#8635; Actualizar</button>
        <button type="button" class="btn-borrar-cancelados" onclick="borrarTodosPedidosCancelados()" style="background:#7f1d1d;border:1px solid #dc2626;color:#fecaca;border-radius:6px;padding:3px 8px;font-size:11px;font-weight:700;cursor:pointer;" title="Borrar y purgar todos los pedidos cancelados">&#128465; Borrar cancelados</button>
      </div>
      <div class="scan-ticket-row">
        <input id="scan-ticket" type="text" placeholder="Escanear lote / ticket" onkeydown="onScanTicketKeydown(event)" autocomplete="off" />
        <button type="button" onclick="buscarPorScanInput()">Buscar</button>
        <button type="button" onclick="reimprimirDesdeScanInput()"><i class="fas fa-print"></i> Reimprimir</button>
        <button type="button" onclick="abrirUltimasVentasCobradas()">Ultimas cobradas</button>
        <button type="button" onclick="abrirUltimosLotesProcesados()">Últimos lotes procesados</button>
        <button type="button" class="btn-scan-vd" onclick="abrirVentaDirecta()">Nueva Venta Directa</button>
        <button type="button" class="btn-scan-pp" onclick="abrirModalPedidoPreparacion()">Pedido a Preparaci&oacute;n</button>
      </div>
        <div class="scan-ticket-hint">Lector USB: escaneá el código y Enter. Para lotes acepta LOTE-123 o 123. Para pedidos de cocina escaneá el código de barras del ticket (ej: PABCD1234). Para ventas podés usar el código del ticket o el número de venta.</div>
      <div id="banner-lotes-pendientes" style="display:none;background:linear-gradient(90deg,#065f46 0%,#047857 100%);color:#fff;padding:8px 14px;border-radius:8px;margin:2px 0 8px;font-size:13px;align-items:center;justify-content:space-between;border:1px solid #10b981;box-shadow:0 2px 8px rgba(16,185,129,0.25);">
        <div style="display:flex;align-items:center;gap:8px;">
          <span style="font-size:16px;">📦</span>
          <span class="banner-lotes-txt" style="font-weight:700;">Hay lotes de ingreso pendientes</span>
        </div>
        <button type="button" onclick="setSeccionPendientes('ingresos')" style="background:#fff;color:#065f46;font-weight:800;border:none;padding:5px 12px;border-radius:6px;cursor:pointer;font-size:12px;">Ver y procesar ingresos &rarr;</button>
      </div>
      <div class="ventas-list-wrap">
        <div id="seccion-ingresos" style="display:none;">
          <div class="panel-title" style="margin-top:4px;margin-bottom:6px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:6px;">
            <span>Lotes de ingreso pendientes</span>
            <div style="display:flex;gap:6px;">
              <button type="button" class="btn-nuevo-lote-manual" style="border-color:#059669;color:#a7f3d0;background:rgba(5,150,105,.2);" onclick="abrirConsultaCtaCte('proveedores')"><i class="fas fa-truck"></i> Cta. Proveedores</button>
              <button class="btn-nuevo-lote-manual" onclick="abrirModalNuevoLoteCajero()">+ Nuevo manual</button>
            </div>
          </div>
          <div id="lista-ingresos" style="margin-bottom:12px;"></div>
          <div class="panel-title" style="margin-top:10px;margin-bottom:6px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
            <span>Historial procesados</span>
            <div style="display:flex;gap:6px;">
              <button type="button" class="btn-nuevo-lote-manual" style="border-color:#0f766e;color:#99f6e4;background:rgba(15,118,110,.18);" onclick="location.href='ingreso_lotes_historial'">Ver en menú</button>
              <button type="button" class="btn-nuevo-lote-manual" style="border-color:#64748b;color:#cbd5e1;background:rgba(100,116,139,.15);" onclick="cargarHistorialLotesIngreso()">↻ Actualizar</button>
            </div>
          </div>
          <div id="lista-ingresos-historial" style="margin-bottom:8px;"></div>
        </div>
        <div id="seccion-ventas-pedidos" class="pend-grid-vp">
          <div id="seccion-ventas" class="pend-col">
            <div class="pend-col-head">
              <span>Ventas</span>
              <span id="sec-count-ventas" class="sec-count">0</span>
            </div>
            <div id="lista-ventas" class="pend-col-list"></div>
          </div>
          <div id="seccion-pedidos" class="pend-col">
            <div class="pend-col-head">
              <span>Pedidos</span>
              <span id="badge-pedidos-prep" class="sec-count">0</span>
              <button type="button" class="btn-nuevo-lote-manual" onclick="abrirModalPedidoPreparacion()">+ Nuevo</button>
            </div>
            <div class="pend-col-scroll">
              <div id="lista-pedidos-prep"></div>
              <div id="bloque-pedidos-cancelados" style="display:none;">
                <div class="pend-col-head pend-col-head-sub" style="display:flex;align-items:center;justify-content:space-between;">
                  <div>
                    <span>Cancelados</span>
                    <span id="badge-pedidos-cancelados" class="sec-count" style="background:#7f1d1d;color:#fecaca;">0</span>
                  </div>
                  <button type="button" onclick="borrarTodosPedidosCancelados()" style="background:#7f1d1d;border:1px solid #dc2626;color:#fecaca;border-radius:4px;padding:2px 6px;font-size:10px;font-weight:700;cursor:pointer;" title="Borrar todos los pedidos cancelados">&#128465; Borrar todos</button>
                </div>
                <div id="lista-pedidos-cancelados"></div>
              </div>
            </div>
          </div>
        </div>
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
            <div id="cobro-cliente" style="font-size:12px;color:var(--cj-muted);margin-top:4px;"></div>
            <div id="cobro-cliente-actions" style="margin-top:8px;display:flex;gap:8px;flex-wrap:wrap;">
              <button type="button" data-action="asignar-cliente" onclick="abrirAsignadorClienteVenta()" style="background:#1f2937;border:1px solid #334155;color:#e2e8f0;border-radius:6px;padding:5px 10px;font-size:12px;cursor:pointer;">Asignar cliente</button>
              <button type="button" data-action="ver-ctacte" onclick="abrirConsultaCtaCteCliente()" style="background:#1e3a5f;border:1px solid #1d4ed8;color:#bfdbfe;border-radius:6px;padding:5px 10px;font-size:12px;cursor:pointer;display:none;">Ver cta. cte.</button>
              <button type="button" data-action="quitar-cliente" onclick="quitarClienteVenta()" style="background:#3f1d1d;border:1px solid #7f1d1d;color:#fecaca;border-radius:6px;padding:5px 10px;font-size:12px;cursor:pointer;">Quitar cliente</button>
              <button type="button" data-action="enviar-reparto" onclick="abrirAsignacionRepartoVenta()" style="background:#0f766e;border:1px solid #115e59;color:#ccfbf1;border-radius:6px;padding:5px 10px;font-size:12px;cursor:pointer;display:none;">Enviar a reparto</button>
            </div>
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
            <button type="button" class="btn-cancelar-cobro" onclick="cerrarCobro()">Cancelar</button>
            <button type="button" class="btn-cobrar" id="btn-cobrar" onclick="confirmarCobro()" disabled>Cobrar</button>
          </div>
        </div>
      </div>
    </div>
    <div id="cobro-modal-backdrop" onclick="cerrarCobro()"></div>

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
      <button class="cj-btn-warning" onclick="imprimirCierre()" title="Imprimir recibo 80mm"><i class="fas fa-print"></i> Imprimir</button>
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
        <option value="gasto">Gasto</option>
        <option value="tirada_buzon">Tirada al buzón</option>
        <option value="cobro_cta_cte">Cobro cuenta corriente cliente</option>
        <option value="pago_proveedor">Pago a proveedor</option>
      </select>
    </div>

    <!-- Sección solo visible para cobro_cta_cte -->
    <div id="div-cta-cte-seccion" style="display:none;">
      <div class="cj-form-row">
        <label>Buscar cliente</label>
        <input type="text" id="inp-ctacte-buscar" placeholder="Nombre, ID o teléfono..." autocomplete="off"
               oninput="onBuscarClienteCtaCte(this.value)" />
      </div>
      <div id="ctacte-lista-clientes" style="max-height:160px;overflow-y:auto;border:1px solid var(--cj-border);border-radius:6px;margin-bottom:8px;display:none;"></div>
      <div id="ctacte-cliente-seleccionado" style="display:none;background:var(--cj-surface2);border:1px solid var(--cj-border);border-radius:6px;padding:8px 10px;margin-bottom:8px;font-size:13px;"></div>
    </div>

    <!-- Sección solo visible para pago_proveedor -->
    <div id="div-cta-prov-seccion" style="display:none;">
      <div class="cj-form-row">
        <label>Buscar proveedor</label>
        <input type="text" id="inp-ctaprov-buscar" placeholder="Nombre, ID o teléfono..." autocomplete="off"
               oninput="onBuscarProveedorCtaCte(this.value)" />
      </div>
      <div id="ctaprov-lista" style="max-height:160px;overflow-y:auto;border:1px solid var(--cj-border);border-radius:6px;margin-bottom:8px;display:none;"></div>
      <div id="ctaprov-seleccionado" style="display:none;background:var(--cj-surface2);border:1px solid var(--cj-border);border-radius:6px;padding:8px 10px;margin-bottom:8px;font-size:13px;"></div>
      <div style="margin-bottom:10px;">
        <button type="button" id="btn-ver-ctaprov-mov" onclick="abrirConsultaCtaCteProveedorDesdeMov()"
          style="display:none;background:#1e3a5f;border:1px solid #1d4ed8;color:#bfdbfe;border-radius:6px;padding:6px 10px;font-size:12px;cursor:pointer;">Ver cuenta corriente</button>
      </div>
    </div>

    <!-- Sección de pago simple (ingreso/egreso manual, gasto, buzón) -->
    <div id="div-mov-single-pago">
      <div class="cj-form-row">
        <label>Monto ($)</label>
        <input type="number" id="inp-mov-monto" min="0.01" step="0.01" placeholder="0.00" />
        <div id="div-mov-recomendado" style="display:none;margin-top:6px;font-size:12px;color:#666;">
          <small>💡 Sugerencia: <strong id="monto-recomendado">$0</strong> <a href="#" onclick="copiarMontoRecomendado(event)" style="color:#0066cc;text-decoration:none;cursor:pointer;">usar</a></small>
        </div>
      </div>
      <div class="cj-form-row">
        <label>Método de pago</label>
        <select id="inp-mov-metodo" onchange="onMetodoMovimientoChange()"></select>
      </div>

      <!-- Sección Sub-transferencias desglosadas (modo simple) -->
      <div id="div-desglose-subtransf" style="display:none;margin-bottom:12px;background:var(--cj-surface2);border:1px solid var(--cj-border);border-radius:8px;padding:10px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
          <span style="font-size:12px;font-weight:700;color:var(--cj-accent);display:flex;align-items:center;gap:6px;">
            <i class="fas fa-layer-group"></i> Desglose en Sub-transferencias
          </span>
          <button type="button" class="cj-btn-secondary" style="font-size:12px;padding:3px 8px;cursor:pointer;" onclick="agregarFilaSubtransferenciaMov()">+ Añadir fila</button>
        </div>
        <div id="contenedorSubtransferenciasMov"></div>
        <div style="font-size:11px;color:var(--cj-muted);margin-top:4px;">
          Si cargás múltiples sub-transferencias, el monto total se auto-calculará sumando cada fila.
        </div>
      </div>
    </div>

    <!-- Sección de pagos múltiples (cobro_cta_cte y pago_proveedor) -->
    <div id="div-mov-multipago" style="display:none;margin-bottom:14px;">
      <div style="font-size:11px;color:var(--cj-muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:8px;display:flex;justify-content:space-between;align-items:center;">
        <span>Métodos de Pago</span>
        <span id="mov-multipago-hint" style="text-transform:none;font-size:11px;color:var(--cj-accent);font-weight:600;">Podés combinar varios medios</span>
      </div>
      <div id="mov-pago-inputs" class="pago-inputs" style="margin-bottom:8px;"></div>
      
      <!-- Resumen de cobranza / pago -->
      <div id="mov-multipago-resumen" style="background:var(--cj-surface2);border:1px solid var(--cj-border);border-radius:8px;padding:8px 12px;margin-bottom:8px;font-size:12px;">
        <div style="display:flex;justify-content:space-between;margin-bottom:3px;">
          <span style="color:var(--cj-muted);">Deuda / Saldo actual:</span>
          <strong id="mov-resumen-deuda" style="font-size:13px;color:var(--cj-text);">$0.00</strong>
        </div>
        <div style="display:flex;justify-content:space-between;margin-bottom:3px;">
          <span style="color:var(--cj-muted);">Total a registrar:</span>
          <strong id="mov-resumen-total" style="font-size:14px;color:#86efac;">$0.00</strong>
        </div>
        <div style="display:flex;justify-content:space-between;border-top:1px solid var(--cj-border);padding-top:4px;">
          <span style="color:var(--cj-muted);">Resta cubrir:</span>
          <strong id="mov-resumen-resta" style="font-size:13px;color:#f87171;">$0.00</strong>
        </div>
      </div>

      <!-- Acciones rápidas -->
      <div style="display:flex;gap:6px;margin-bottom:4px;">
        <button type="button" class="cj-btn-secondary" style="flex:1;font-size:11px;padding:5px 8px;cursor:pointer;" onclick="saldarTotalEnEfectivoMov()">
          <i class="fas fa-money-bill-wave"></i> Cubrir todo en Efectivo
        </button>
        <button type="button" class="cj-btn-secondary" style="flex:1;font-size:11px;padding:5px 8px;cursor:pointer;" onclick="limpiarMontosMov()">
          <i class="fas fa-eraser"></i> Limpiar montos
        </button>
      </div>
    </div>
    <div id="div-mov-referencia-row" class="cj-form-row">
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

<!-- ====== MODAL: Asignar cliente a venta ====== -->
<div class="cj-modal-overlay hidden" id="modal-cliente-venta">
  <div class="cj-modal-box cliente-picker-box">
    <h2>Asignar cliente a venta</h2>
    <div class="cliente-picker-search">
      <input type="text" id="inp-cliente-venta-buscar" placeholder="Buscar por nombre, ID, teléfono o dirección..." autocomplete="off" />
    </div>
    <div id="cliente-venta-lista" class="cliente-picker-list">
      <div class="cliente-picker-empty">Escribí para buscar clientes.</div>
    </div>
    <div class="cj-modal-actions">
      <button class="cj-btn-secondary" onclick="cerrarAsignadorClienteVenta()">Cancelar</button>
      <button class="cj-btn-primary" id="btn-asignar-cliente-venta" onclick="confirmarAsignacionClienteVenta()" disabled>Asignar cliente</button>
    </div>
  </div>
</div>

<!-- ====== MODAL: Consulta cuenta corriente cliente / proveedor ====== -->
<div class="cj-modal-overlay hidden" id="modal-consulta-ctacte">
  <div class="cj-modal-box cta-consulta-box">
    <h2 id="consulta-ctacte-titulo">Cuenta corriente</h2>
    <div class="cta-consulta-tabs">
      <button type="button" class="cta-tab active" id="tab-cta-clientes" onclick="setTabConsultaCta('clientes')">Clientes</button>
      <button type="button" class="cta-tab" id="tab-cta-proveedores" onclick="setTabConsultaCta('proveedores')">Proveedores</button>
    </div>
    <div class="cliente-picker-search">
      <input type="text" id="inp-consulta-ctacte-buscar" placeholder="Buscar cliente por nombre, ID o teléfono..." autocomplete="off" />
    </div>
    <div id="consulta-ctacte-lista" class="cliente-picker-list" style="max-height:22vh;margin-bottom:8px;">
      <div class="cliente-picker-empty">Escribí para buscar un cliente.</div>
    </div>
    <div class="cta-consulta-fechas">
      <label>Desde
        <input type="date" id="inp-consulta-ctacte-desde" onchange="onChangeFechaConsultaCta()" />
      </label>
      <label>Hasta
        <input type="date" id="inp-consulta-ctacte-hasta" onchange="onChangeFechaConsultaCta()" />
      </label>
      <button type="button" class="cta-fecha-btn" onclick="verConsultaCtaCtePeriodo()">Ver</button>
      <button type="button" class="cta-fecha-btn cta-fecha-btn-print" id="btn-consulta-ctacte-imprimir" onclick="imprimirConsultaCtaCte()">Imprimir</button>
    </div>
    <div id="consulta-ctacte-cliente" style="display:none;font-size:13px;color:var(--cj-text);margin-bottom:4px;"></div>
    <div id="consulta-ctacte-resumen" class="cta-consulta-resumen" style="display:none;"></div>
    <div id="consulta-ctacte-tabla" class="cta-consulta-tabla-wrap">
      <div class="cliente-picker-empty">Seleccioná un cliente para ver los movimientos.</div>
    </div>
    <div class="cj-modal-actions">
      <button class="cj-btn-secondary" onclick="cerrarConsultaCtaCte()">Cerrar</button>
      <button class="cj-btn-primary" type="button" id="btn-consulta-ctacte-imprimir-pie" onclick="imprimirConsultaCtaCte()">Imprimir</button>
    </div>
  </div>
</div>

<!-- ====== MODAL: Resumen de cobro ====== -->
<div class="cj-modal-overlay hidden" id="modal-resumen-cobro">
  <div class="cj-modal-box modal-cobro-resumen-box">
    <h2>Confirmar cobro</h2>
    <div id="resumen-cobro-body" class="resumen-cobro-body"></div>
    <div class="cj-modal-actions">
      <button class="cj-btn-secondary" type="button" onclick="cerrarModalResumenCobro(false)">Revisar</button>
      <button class="cj-btn-primary" type="button" onclick="cerrarModalResumenCobro(true)">Cobrar</button>
    </div>
  </div>
</div>

<!-- ====== MODAL: Ver Sub-transferencias ====== -->
<div class="cj-modal-overlay hidden" id="modal-ver-subtransferencias">
  <div class="cj-modal-box" style="max-width:560px;">
    <h2 id="modal-subtransf-title"><i class="fas fa-layer-group"></i> Desglose de Sub-transferencias</h2>
    <div id="modal-subtransf-subtitle" style="font-size:12px;color:var(--cj-muted);margin-bottom:10px;"></div>
    <div style="overflow-x:auto;max-height:300px;background:var(--cj-surface2);border:1px solid var(--cj-border);border-radius:6px;padding:4px;">
      <table style="width:100%;border-collapse:collapse;font-size:13px;">
        <thead>
          <tr style="border-bottom:1px solid var(--cj-border);text-align:left;color:var(--cj-muted);font-size:11px;text-transform:uppercase;">
            <th style="padding:6px 8px;">#</th>
            <th style="padding:6px 8px;text-align:right;">Monto ($)</th>
            <th style="padding:6px 8px;">N° Comprobante / Ref</th>
            <th style="padding:6px 8px;">Banco / Obs</th>
          </tr>
        </thead>
        <tbody id="bodyModalSubtransferenciasCj"></tbody>
        <tfoot>
          <tr style="border-top:2px solid var(--cj-border);font-weight:bold;">
            <td style="padding:8px;">Total Desglosado</td>
            <td style="padding:8px;text-align:right;color:#86efac;" id="footTotalSubtransfCj">$0.00</td>
            <td colspan="2"></td>
          </tr>
        </tfoot>
      </table>
    </div>
    <div class="cj-modal-actions" style="margin-top:12px;">
      <button class="cj-btn-secondary" onclick="cerrarModalSubtransferenciasCj()">Cerrar</button>
    </div>
  </div>
</div>

<!-- ====== MODAL: Desglose Sub-transferencias Cobro de Venta ====== -->
<div class="cj-modal-overlay hidden" id="modal-desglose-pago-venta" style="z-index:99999;">
  <div class="cj-modal-box" style="max-width:560px;">
    <h2 id="titleModalDesglosePagoVenta"><i class="fas fa-layer-group"></i> Desglose de Sub-transferencias</h2>
    <div id="subTitleModalDesglosePagoVenta" style="font-size:12px;color:var(--cj-muted);margin-bottom:10px;">
      Cargá las transferencias individuales. El monto total de este medio de pago se actualizará automáticamente.
    </div>
    <div style="display:flex;justify-content:flex-end;margin-bottom:8px;">
      <button type="button" class="cj-btn-secondary" style="font-size:12px;padding:4px 10px;cursor:pointer;" onclick="agregarFilaSubtransferenciaPagoVenta()">+ Añadir sub-transferencia</button>
    </div>
    <div id="contenedorSubtransferenciasPagoVenta" style="max-height:260px;overflow-y:auto;background:var(--cj-surface2);border:1px solid var(--cj-border);border-radius:6px;padding:8px;"></div>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px;padding:8px;background:var(--cj-surface);border-radius:6px;font-weight:bold;">
      <span>Total Desglosado:</span>
      <span id="footTotalSubtransfPagoVenta" style="color:#86efac;font-size:16px;">$0.00</span>
    </div>
    <div class="cj-modal-actions" style="margin-top:12px;">
      <button class="cj-btn-secondary" type="button" onclick="cerrarModalDesglosePagoVenta(false)">Cancelar</button>
      <button class="cj-btn-primary" type="button" onclick="guardarDesglosePagoVenta()">Guardar y Aplicar</button>
    </div>
  </div>
</div>

<!-- ====== MODAL: Desglose Sub-transferencias Movimiento (Cobro Cta Cte / Pago Proveedor) ====== -->
<div class="cj-modal-overlay hidden" id="modal-desglose-pago-mov" style="z-index:99999;">
  <div class="cj-modal-box" style="max-width:560px;">
    <h2 id="titleModalDesglosePagoMov"><i class="fas fa-layer-group"></i> Desglose de Sub-transferencias</h2>
    <div id="subTitleModalDesglosePagoMov" style="font-size:12px;color:var(--cj-muted);margin-bottom:10px;">
      Cargá las transferencias individuales. El monto de este medio de pago se actualizará automáticamente.
    </div>
    <div style="display:flex;justify-content:flex-end;margin-bottom:8px;">
      <button type="button" class="cj-btn-secondary" style="font-size:12px;padding:4px 10px;cursor:pointer;" onclick="agregarFilaSubtransferenciaPagoMov()">+ Añadir sub-transferencia</button>
    </div>
    <div id="contenedorSubtransferenciasPagoMov" style="max-height:260px;overflow-y:auto;background:var(--cj-surface2);border:1px solid var(--cj-border);border-radius:6px;padding:8px;"></div>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px;padding:8px;background:var(--cj-surface);border-radius:6px;font-weight:bold;">
      <span>Total Desglosado:</span>
      <span id="footTotalSubtransfPagoMov" style="color:#86efac;font-size:16px;">$0.00</span>
    </div>
    <div class="cj-modal-actions" style="margin-top:12px;">
      <button class="cj-btn-secondary" type="button" onclick="cerrarModalDesglosePagoMov(false)">Cancelar</button>
      <button class="cj-btn-primary" type="button" onclick="guardarDesglosePagoMov()">Guardar y Aplicar</button>
    </div>
  </div>
</div>

<!-- SweetAlert2 (si no viene incluido globalmente) -->
<script>
if (typeof Swal === 'undefined') {
  const s = document.createElement('script');
  s.src = 'plugins/sweetalert2/sweetalert2.all.min.js';
  document.head.appendChild(s);
}
</script>

<script>
const API = '<?= $GLOBALS["pathJS"] ?>/api_servidor.php';
const CAJERO_ACTUAL = {
  id: <?= (int)($_SESSION['login']['idUsuario'] ?? 0) ?>,
  nombre: <?= json_encode($_SESSION['login']['nombre'] ?? 'Cajero', JSON_UNESCAPED_UNICODE) ?>,
  rol: <?= (int)($_SESSION['login']['rol'] ?? 5) ?>
};

const cajaOwnerEl = document.getElementById('cj-caja-owner');
const cajeroWrapEl = document.querySelector('.cajero-wrap');
const btnOscuro = document.getElementById('btn-oscuro');
const btnContraste = document.getElementById('btn-contraste');
const STORAGE_TEMA = 'cajero_tema_visual_v1';
const STORAGE_CONTRASTE_LEGACY = 'cajero_alto_contraste_v1';
if (cajaOwnerEl) {
  cajaOwnerEl.textContent = `Caja de: ${CAJERO_ACTUAL.nombre || 'Cajero'} (#${CAJERO_ACTUAL.id || 0})`;
}

function aplicarTemaVisual(modo) {
  if (!cajeroWrapEl) return;
  const tema = ['claro', 'oscuro', 'contraste'].includes(modo) ? modo : 'claro';
  cajeroWrapEl.classList.remove('modo-oscuro', 'modo-contraste');
  if (tema === 'oscuro') {
    cajeroWrapEl.classList.add('modo-oscuro');
  } else if (tema === 'contraste') {
    cajeroWrapEl.classList.add('modo-contraste');
  }
  cajeroWrapEl.dataset.temaVisual = tema;

  if (btnOscuro) {
    const oscuroActivo = tema === 'oscuro';
    btnOscuro.classList.toggle('active', oscuroActivo);
    btnOscuro.textContent = oscuroActivo ? 'Oscuro ON' : 'Oscuro';
    btnOscuro.setAttribute('aria-pressed', oscuroActivo ? 'true' : 'false');
    btnOscuro.title = oscuroActivo ? 'Desactivar modo oscuro' : 'Activar modo oscuro';
  }

  if (btnContraste) {
    const contrasteActivo = tema === 'contraste';
    btnContraste.classList.toggle('active', contrasteActivo);
    btnContraste.textContent = contrasteActivo ? 'Contraste ON' : 'Contraste';
    btnContraste.setAttribute('aria-pressed', contrasteActivo ? 'true' : 'false');
    btnContraste.title = contrasteActivo ? 'Desactivar alto contraste' : 'Activar alto contraste';
  }
}

function temaVisualActual() {
  if (!cajeroWrapEl) return 'claro';
  return String(cajeroWrapEl.dataset.temaVisual || 'claro');
}

function guardarTemaVisual(modo) {
  try {
    localStorage.setItem(STORAGE_TEMA, modo);
  } catch (_) {}
}

function cargarTemaVisual() {
  let tema = 'oscuro'; // por defecto arranca en modo oscuro
  try {
    const guardado = String(localStorage.getItem(STORAGE_TEMA) || '').trim();
    if (guardado) {
      tema = guardado;
    } else if (localStorage.getItem(STORAGE_CONTRASTE_LEGACY) === '1') {
      tema = 'contraste';
    }
  } catch (_) {}
  aplicarTemaVisual(tema);
}

function toggleModoOscuro() {
  const prox = temaVisualActual() === 'oscuro' ? 'claro' : 'oscuro';
  aplicarTemaVisual(prox);
  guardarTemaVisual(prox);
}

function toggleModoContraste() {
  const prox = temaVisualActual() === 'contraste' ? 'claro' : 'contraste';
  aplicarTemaVisual(prox);
  guardarTemaVisual(prox);
}

let turnoActual        = null;
let ventaSeleccionada  = null;
let metodosPago        = [];
let montosPago         = {};
let pagosFilas         = [];
let _pagoRowCounter    = 0;
let ventasPendientes   = [];
let clienteCtaCteSeleccionado = null;
let proveedorCtaCteSeleccionado = null;
let timerBusquedaCtaProv = null;
let consultaCtaModo = 'clientes';
let consultaCtaClienteId = 0;
let consultaCtaProveedorId = 0;
let consultaCtaUltimosDatos = null;
let timerBusquedaCtaCte = null;
let lotesIngresoPendientes = [];
let seccionPendientesActiva = 'ventas';
let clientesBusquedaAsignador = [];
let clienteAsignadorSeleccionado = null;
let timerBusquedaClienteVenta = null;
let timerBusquedaConsultaCta = null;
let clientesBusquedaConsultaCta = [];
let proveedoresBusquedaConsultaCta = [];
let repartoCatalogosCache = null;
let scanFocusTimer = null;
let loteIngresoReservadoId = 0;
let resolverModalResumenCobro = null;
const INTERVALO_PENDIENTES_MS = 8000;

function redondearImporte(valor) {
  return Math.round((parseFloat(valor || 0) || 0) * 100) / 100;
}

function obtenerSaldoBaseCobro(venta = null) {
  const v = venta || ventaSeleccionada;
  if (!v) return 0;
  return v.estado_cobro === 'parcial'
    ? parseFloat(v.saldo_pendiente)
    : parseFloat(v.total);
}

function obtenerAjusteCobroTemporal(venta = null) {
  const v = venta || ventaSeleccionada;
  if (!v || !v.ajuste_cobro_temporal || typeof v.ajuste_cobro_temporal !== 'object') return null;
  const ajuste = v.ajuste_cobro_temporal;
  const porcentaje = parseFloat(ajuste.porcentaje || 0) || 0;
  const monto = redondearImporte(ajuste.monto || 0);
  const baseMonto = redondearImporte(ajuste.base_monto || 0);
  if (!(porcentaje > 0) || !(monto > 0)) return null;
  return {
    rowId: String(ajuste.rowId || ''),
    idMetodo: parseInt(ajuste.idMetodo || 0, 10) || 0,
    metodo: String(ajuste.metodo || '').trim(),
    porcentaje,
    monto,
    base_monto: baseMonto,
    sentido: 'aumento'
  };
}

function calcularSaldoCobroConAjuste(venta = null) {
  const saldoBase = redondearImporte(obtenerSaldoBaseCobro(venta));
  const ajuste = obtenerAjusteCobroTemporal(venta);
  return {
    saldoBase,
    ajuste,
    saldoFinal: redondearImporte(saldoBase + (ajuste ? ajuste.monto : 0))
  };
}

function limpiarAjusteCobroTemporal() {
  if (ventaSeleccionada && ventaSeleccionada.ajuste_cobro_temporal) {
    delete ventaSeleccionada.ajuste_cobro_temporal;
  }
}

function nombreCajeroReserva() {
  return String((turnoActual && turnoActual.nombre_cajero) || CAJERO_ACTUAL.nombre || 'Cajero').trim();
}

function tieneReservaActiva(item) {
  return (parseInt(item?.reservado_por_cajero_id || 0, 10) || 0) > 0 && String(item?.reservado_at || '').trim() !== '';
}

function reservaTomadaPorOtro(item) {
  const idCajeroReserva = parseInt(item?.reservado_por_cajero_id || 0, 10) || 0;
  return tieneReservaActiva(item) && idCajeroReserva > 0 && idCajeroReserva !== (CAJERO_ACTUAL.id || 0);
}

function reservaTomadaPorMi(item) {
  return tieneReservaActiva(item) && (parseInt(item?.reservado_por_cajero_id || 0, 10) || 0) === (CAJERO_ACTUAL.id || 0);
}

function renderReservaBadge(item, textoLibre = '') {
  if (reservaTomadaPorOtro(item)) {
    return `<div class="reserva-badge otro">Tomado por ${escapeHtmlTicket(item.reservado_por_cajero_nombre || 'otro cajero')}</div>`;
  }
  if (reservaTomadaPorMi(item)) {
    return '<div class="reserva-badge propia">Tomado por vos</div>';
  }
  return textoLibre ? `<div class="reserva-badge propia">${escapeHtmlTicket(textoLibre)}</div>` : '';
}

function actualizarResumenPendientes() {
  const ventas = Array.isArray(ventasPendientes) ? ventasPendientes.length : 0;
  const ingresos = Array.isArray(lotesIngresoPendientes) ? lotesIngresoPendientes.length : 0;
  const pedidos = Array.isArray(pedidosPreparadosCajero) ? pedidosPreparadosCajero.length : 0;
  const totalPendientes = ventas + ingresos + pedidos;

  const ventasTomadas = Array.isArray(ventasPendientes) ? ventasPendientes.filter(reservaTomadaPorOtro).length : 0;
  const ingresosTomados = Array.isArray(lotesIngresoPendientes) ? lotesIngresoPendientes.filter(reservaTomadaPorOtro).length : 0;
  const pedidosTomados = Array.isArray(pedidosPreparadosCajero) ? pedidosPreparadosCajero.filter(reservaTomadaPorOtro).length : 0;

  const kpiVentas = document.getElementById('kpi-ventas-pendientes');
  const kpiIngresos = document.getElementById('kpi-ingresos-pendientes');
  const kpiPedidos = document.getElementById('kpi-pedidos-pendientes');
  const metaVentas = document.getElementById('kpi-ventas-meta');
  const metaIngresos = document.getElementById('kpi-ingresos-meta');
  const metaPedidos = document.getElementById('kpi-pedidos-meta');
  const badgeTotal = document.getElementById('badge-total-pendientes');
  const countVentas = document.getElementById('sec-count-ventas');
  const countIngresos = document.getElementById('sec-count-ingresos');
  const countPedidos = document.getElementById('badge-pedidos-prep');

  if (kpiVentas) kpiVentas.textContent = String(ventas);
  if (kpiIngresos) kpiIngresos.textContent = String(ingresos);
  if (kpiPedidos) kpiPedidos.textContent = String(pedidos);
  if (badgeTotal) {
    badgeTotal.style.display = totalPendientes > 0 ? '' : 'none';
    badgeTotal.textContent = `Total ${totalPendientes}`;
    badgeTotal.title = `Pendientes: ${totalPendientes}`;
  }
  if (countVentas) countVentas.textContent = String(ventas);
  if (countIngresos) {
    countIngresos.textContent = String(ingresos);
    const btnSecIngresos = document.getElementById('sec-ingresos');
    if (btnSecIngresos) {
      if (ingresos > 0) {
        btnSecIngresos.style.background = '#047857';
        btnSecIngresos.style.color = '#ffffff';
        btnSecIngresos.style.fontWeight = '800';
        btnSecIngresos.style.borderColor = '#10b981';
        btnSecIngresos.style.boxShadow = '0 0 10px rgba(16, 185, 129, 0.45)';
      } else {
        btnSecIngresos.style.background = '';
        btnSecIngresos.style.color = '';
        btnSecIngresos.style.fontWeight = '';
        btnSecIngresos.style.borderColor = '';
        btnSecIngresos.style.boxShadow = '';
      }
    }
    const bannerLotes = document.getElementById('banner-lotes-pendientes');
    if (bannerLotes) {
      if (ingresos > 0 && typeof seccionPendientesActiva !== 'undefined' && seccionPendientesActiva !== 'ingresos') {
        bannerLotes.style.display = 'flex';
        const primerLote = Array.isArray(lotesIngresoPendientes) && lotesIngresoPendientes[0] ? lotesIngresoPendientes[0] : null;
        const idPrimerLote = primerLote ? (primerLote.idLote || primerLote.id_lote || 0) : 0;
        const provPrimer = primerLote ? (primerLote.nombreProveedor || (primerLote.idProveedor ? ('Prov #' + primerLote.idProveedor) : 'Sin prestador')) : '';
        const kgPrimer = primerLote ? fmtCantStock(primerLote.cantidadTotal || primerLote.cantidad_total || 0) : '0';

        if (ingresos === 1 && idPrimerLote > 0) {
          bannerLotes.innerHTML = `
            <div style="display:flex;align-items:center;gap:10px;">
              <span style="font-size:20px;">📦</span>
              <div>
                <strong style="font-size:13px;display:block;color:#fff;">Lote #${idPrimerLote} pendiente (${kgPrimer} kg)</strong>
                <small style="color:#a7f3d0;font-size:11px;">Prestador: <strong style="color:#fff;">${escapeHtmlTicket(provPrimer)}</strong></small>
              </div>
            </div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
              <button type="button" onclick="_loteHighlightId=${idPrimerLote};setSeccionPendientes('ingresos');editarLoteIngreso(${idPrimerLote})" style="background:#1e293b;color:#e2e8f0;font-weight:700;border:1px solid #475569;padding:5px 12px;border-radius:6px;cursor:pointer;font-size:12px;">✏️ Editar prestador / kg</button>
              <button type="button" onclick="_loteHighlightId=${idPrimerLote};setSeccionPendientes('ingresos');procesarLoteIngreso(${idPrimerLote})" style="background:#fff;color:#065f46;font-weight:800;border:none;padding:5px 14px;border-radius:6px;cursor:pointer;font-size:12px;">⚡ Procesar Lote #${idPrimerLote}</button>
            </div>
          `;
        } else {
          bannerLotes.innerHTML = `
            <div style="display:flex;align-items:center;gap:8px;">
              <span style="font-size:18px;">📦</span>
              <span style="font-weight:700;">Hay ${ingresos} lotes de ingreso pendientes</span>
            </div>
            <button type="button" onclick="_loteHighlightId=${idPrimerLote};setSeccionPendientes('ingresos')" style="background:#fff;color:#065f46;font-weight:800;border:none;padding:5px 12px;border-radius:6px;cursor:pointer;font-size:12px;">Ver y procesar ingresos &rarr;</button>
          `;
        }
      } else {
        bannerLotes.style.display = 'none';
      }
    }
  }
  if (countPedidos) countPedidos.textContent = String(pedidos);

  if (metaVentas) metaVentas.textContent = ventasTomadas > 0 ? `${ventasTomadas} tomadas por otra caja` : (ventas > 0 ? 'Listas para cobrar' : 'Sin ventas en espera');
  if (metaIngresos) metaIngresos.textContent = ingresosTomados > 0 ? `${ingresosTomados} en proceso por otra caja` : (ingresos > 0 ? 'Listos para ingresar' : 'Sin lotes para procesar');
  if (metaPedidos) {
    const listos = pedidosPreparadosCajero.filter(p => String(p.estado || '').toLowerCase() === 'preparado').length;
    const enCocina = pedidosPreparadosCajero.filter(p => String(p.estado || '').toLowerCase() === 'en_preparacion').length;
    const enCola = pedidosPreparadosCajero.filter(p => String(p.estado || '').toLowerCase() === 'pendiente').length;
    if (pedidosTomados > 0) {
      metaPedidos.textContent = `${pedidosTomados} tomados por otra caja`;
    } else if (pedidos > 0) {
      const partes = [];
      if (listos > 0) partes.push(`${listos} listo${listos > 1 ? 's' : ''}`);
      if (enCocina > 0) partes.push(`${enCocina} en cocina`);
      if (enCola > 0) partes.push(`${enCola} en cola`);
      metaPedidos.textContent = partes.join(' · ');
    } else {
      metaPedidos.textContent = 'Sin pedidos activos';
    }
  }
}

async function reservarVenta(ventaId) {
  return api('reserve_venta', {
    venta_id: ventaId,
    id_cajero: CAJERO_ACTUAL.id,
    nombre_cajero: nombreCajeroReserva()
  }, 'POST');
}

async function liberarVenta(ventaId) {
  if (!ventaId || !CAJERO_ACTUAL.id) return;
  await api('release_venta', {
    venta_id: ventaId,
    id_cajero: CAJERO_ACTUAL.id
  }, 'POST');
}

async function reservarLoteIngreso(idLote) {
  return api('reserve_ingreso_lote', {
    idLote,
    id_cajero: CAJERO_ACTUAL.id,
    nombre_cajero: nombreCajeroReserva()
  }, 'POST');
}

async function liberarLoteIngreso(idLote) {
  if (!idLote || !CAJERO_ACTUAL.id) return;
  await api('release_ingreso_lote', {
    idLote,
    id_cajero: CAJERO_ACTUAL.id
  }, 'POST');
}

async function liberarPedido(idPedidoPrep) {
  const fd = new FormData();
  fd.append('action', 'liberar_pedido');
  fd.append('idPedidoPrep', idPedidoPrep);
  fd.append('idCajero', CAJERO_ACTUAL.id);
  await fetch('ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fd }).catch(() => {});
  await cargarPedidosPreparados();
}

// Reloj
const cjClock = document.getElementById('cj-clock');
setInterval(() => { cjClock.textContent = new Date().toLocaleTimeString('es-AR'); }, 1000);

// ── Inicialización ────────────────────────────────────────────
async function init() {
    configurarModalClienteVenta();
    configurarConsultaCtaCteCliente();
  configurarModalResumenCobro();
  cargarTemaVisual();
    await Promise.all([cargarMetodosPago(), cargarEstadoTurno(), cargarPendientes()]);

    const urlParams = new URLSearchParams(window.location.search);
    const secParam = (urlParams.get('sec') || urlParams.get('seccion') || '').toLowerCase();
    const loteParam = parseInt(urlParams.get('lote') || urlParams.get('idLote') || 0, 10);
    const modoParam = (urlParams.get('modo') || urlParams.get('action') || '').toLowerCase();

    if (secParam === 'ingresos' || loteParam > 0) {
      if (loteParam > 0) {
        _loteHighlightId = loteParam;
        if (modoParam === 'editar' || modoParam === 'edit' || !modoParam) {
          _lotesHabilitadosParaEditar.add(loteParam);
        }
      }
      setSeccionPendientes('ingresos');
      if (loteParam > 0) {
        setTimeout(() => {
          const elCard = document.getElementById(`lote-card-${loteParam}`) || document.getElementById(`lote-hist-card-${loteParam}`);
          if (elCard) {
            elCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
          }
          if (modoParam === 'editar' || modoParam === 'edit' || !modoParam) {
            editarLoteIngreso(loteParam);
          } else {
            procesarLoteIngreso(loteParam);
          }
        }, 350);
      }
    } else {
      setSeccionPendientes('ventas');
    }

    instalarFocoScanner();
    setInterval(cargarPendientes, INTERVALO_PENDIENTES_MS);
  setInterval(cargarEstadoTurno, 10000);
}

function obtenerInputScanner() {
  return document.getElementById('scan-ticket');
}

function puedeTomarFocoScanner() {
  const active = document.activeElement;
  if (document.querySelector('.swal2-container.swal2-shown, .cj-modal-bg.open, .cj-modal-overlay:not(.hidden)')) return false;
  if (!active) return true;
  const tag = String(active.tagName || '').toUpperCase();
  if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') {
    return active.id === 'scan-ticket';
  }
  return true;
}

function enfocarScanner(force = false) {
  const inp = obtenerInputScanner();
  if (!inp) return;
  if (document.querySelector('.swal2-container.swal2-shown, .cj-modal-bg.open, .cj-modal-overlay:not(.hidden)')) return;
  if (!force && !puedeTomarFocoScanner()) return;
  try {
    inp.focus({ preventScroll: true });
  } catch (_) {
    inp.focus();
  }
}

function programarFocoScanner(delay = 120, force = false) {
  if (scanFocusTimer) clearTimeout(scanFocusTimer);
  scanFocusTimer = setTimeout(function () {
    enfocarScanner(force);
  }, delay);
}

function instalarFocoScanner() {
  programarFocoScanner(120, true);
  document.addEventListener('click', function (ev) {
    const target = ev && ev.target ? ev.target : null;
    if (!target) return;
    if (document.querySelector('.swal2-container.swal2-shown, .cj-modal-bg.open, .cj-modal-overlay:not(.hidden)')) return;
    if (target.closest('.swal2-container, .cj-modal-bg, .cj-modal-overlay, .cj-modal, .cj-modal-box')) return;
    if (target.closest('input, textarea, select, button')) return;
    programarFocoScanner(80, true);
  });
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) programarFocoScanner(120, true);
  });
}

function setSeccionPendientes(seccion) {
  seccionPendientesActiva = seccion === 'ingresos' ? 'ingresos' : 'ventas';
  const secIng = document.getElementById('seccion-ingresos');
  const secVP = document.getElementById('seccion-ventas-pedidos');
  const btnIng = document.getElementById('sec-ingresos');
  const btnVP = document.getElementById('sec-vp');
  if (secIng) secIng.style.display = seccionPendientesActiva === 'ingresos' ? '' : 'none';
  if (secVP) secVP.style.display = seccionPendientesActiva === 'ingresos' ? 'none' : '';
  if (btnIng) btnIng.classList.toggle('active', seccionPendientesActiva === 'ingresos');
  if (btnVP) btnVP.classList.toggle('active', seccionPendientesActiva !== 'ingresos');
  const bannerLotes = document.getElementById('banner-lotes-pendientes');
  if (bannerLotes) {
    bannerLotes.style.display = (seccionPendientesActiva !== 'ingresos' && Array.isArray(lotesIngresoPendientes) && lotesIngresoPendientes.length > 0) ? 'flex' : 'none';
  }
  if (seccionPendientesActiva === 'ingresos') {
    if (_loteHighlightId <= 0 && Array.isArray(lotesIngresoPendientes) && lotesIngresoPendientes.length === 1) {
      const pLote = lotesIngresoPendientes[0];
      _loteHighlightId = parseInt(pLote.idLote || pLote.id_lote || 0, 10) || 0;
    }
    renderLotesIngreso();
    renderHistorialLotesIngreso();
    if (_loteHighlightId > 0) {
      setTimeout(() => {
        const elCard = document.getElementById(`lote-card-${_loteHighlightId}`) || document.getElementById(`lote-hist-card-${_loteHighlightId}`);
        if (elCard) elCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }, 60);
    }
  }
}

async function cargarPendientes() {
  await Promise.all([cargarVentas(), cargarLotesIngresoPendientes(), cargarPedidosPreparados(), cargarHistorialLotesIngreso()]);
}

// ── Pedidos de Preparación ────────────────────────────────────
let pedidosPreparadosCajero = [];
let pedidosCanceladosCajero = [];
let pedidoPrepActivoId = null;  // ID del pedido que se está cobrando

const ESTADOS_PEDIDO_PREP_CAJERO = {
  pendiente: { borde: '#f59e0b', etiqueta: 'Cola de espera', totalLbl: 'Total estimado' },
  en_preparacion: { borde: '#3b82f6', etiqueta: 'En preparación', totalLbl: 'Total estimado' },
  preparado: { borde: '#16a34a', etiqueta: 'Preparado ✓', totalLbl: 'Total' },
};

function esPedidoPrepCobrable(p) {
  return String(p?.estado || '').toLowerCase() === 'preparado';
}

function esPedidoPrepEditable(p) {
  const estado = String(p?.estado || '').toLowerCase();
  if (['vendido', 'cancelado'].includes(estado)) return false;
  if (parseInt(p?.bloqueado_cocina || 0, 10) === 1) return false;
  const ec = String(p?.estado_cobro_venta || '').toLowerCase();
  if (p?.venta_id && ec && ec !== 'cancelado') return false;
  return true;
}

function _ppIdUnidadDesdeTexto(unidad) {
  const u = String(unidad || '').toUpperCase().trim();
  if (u === 'KG' || u === 'KGS' || u === 'KILO' || u === 'KILOS') return 2;
  return 1;
}

function _ppEtiquetaUnidad(idUnidad) {
  return parseInt(idUnidad || 0, 10) === 2 ? 'kg' : 'u.';
}

function _ppEtiquetaUnidadItem(it) {
  return _ppEtiquetaUnidad(it?.idUnidad);
}

function ordenarPedidosPrepCajero(lista) {
  const orden = { preparado: 0, en_preparacion: 1, pendiente: 2 };
  return [...lista].sort((a, b) => {
    const ea = orden[String(a.estado || '').toLowerCase()] ?? 9;
    const eb = orden[String(b.estado || '').toLowerCase()] ?? 9;
    if (ea !== eb) return ea - eb;
    return new Date(a.fechaProgramada || a.fechaAlta || 0) - new Date(b.fechaProgramada || b.fechaAlta || 0);
  });
}

async function cargarPedidosPreparados() {
  try {
    const [resPrep, resCancel] = await Promise.all([
      fetch('ctrl/ctrl_pedidos_preparacion.php?action=obtener_pedidos'),
      fetch('ctrl/ctrl_pedidos_preparacion.php?action=obtener_pedidos_cancelados'),
    ]);
    const data = await resPrep.json();
    const dataCancel = await resCancel.json();
    if (data.success) {
      const estadosVisibles = ['pendiente', 'en_preparacion', 'preparado'];
      pedidosPreparadosCajero = ordenarPedidosPrepCajero(
        (data.data || []).filter(p => estadosVisibles.includes(String(p.estado || '').toLowerCase()))
      );
      renderPedidosPreparados();
    }
    if (dataCancel.success) {
      pedidosCanceladosCajero = Array.isArray(dataCancel.data) ? dataCancel.data : [];
      renderPedidosCancelados();
    }
  } catch (e) {}
}

function renderPedidosCancelados() {
  const el = document.getElementById('lista-pedidos-cancelados');
  const badge = document.getElementById('badge-pedidos-cancelados');
  const bloque = document.getElementById('bloque-pedidos-cancelados');
  if (!el) return;

  const count = pedidosCanceladosCajero.length;
  if (badge) badge.textContent = String(count);
  if (bloque) bloque.style.display = count > 0 ? '' : 'none';

  if (count === 0) {
    el.innerHTML = '';
    return;
  }

  el.innerHTML = pedidosCanceladosCajero.map(p => {
    const det = p.detalle || [];
    const preview = det.slice(0, 2).map(i => escapeHtmlTicket(i.nombre)).join(' · ');
    const extra = det.length > 2 ? ` +${det.length - 2}` : '';
    return `<div class="venta-card" style="border-left:3px solid #7f1d1d;opacity:.9;">
      <div class="vc-top">
        <span class="vc-id" style="color:#b91c1c;">${escapeHtmlTicket(p.codPedido)}</span>
        <span class="vc-estado" style="background:#7f1d1d;color:#fecaca;">Cancelado</span>
      </div>
      <div class="vc-vendedor">${escapeHtmlTicket(p.nombreCliente || '')}</div>
      ${preview ? `<div class="vc-items">${preview}${extra}</div>` : ''}
      <div class="vc-total">
        <span class="lbl">Total</span>
        <span class="val">$${fmt(p.total)}</span>
      </div>
      <div style="margin-top:6px;display:flex;gap:4px;">
        <button type="button" onclick="event.stopPropagation();eliminarPedidoCancelado(${p.idPedidoPrep})" style="width:100%;background:#3f1d1d;border:1px solid #7f1d1d;color:#fecaca;border-radius:4px;padding:3px 6px;font-size:11px;cursor:pointer;" title="Borrar este pedido definitivamente">&#128465; Borrar pedido</button>
      </div>
    </div>`;
  }).join('');
}

function renderPedidosPreparados() {
  const el     = document.getElementById('lista-pedidos-prep');
  const badge  = document.getElementById('badge-pedidos-prep');
  if (!el) return;

  const count = pedidosPreparadosCajero.length;
  if (badge) {
    badge.textContent = String(count);
  }

  if (count === 0) {
    el.innerHTML = '<div class="empty-list"><i class="fas fa-utensils"></i><br>Sin pedidos en preparación</div>';
    actualizarResumenPendientes();
    return;
  }

  el.innerHTML = pedidosPreparadosCajero.map(p => {
    const estado = String(p.estado || '').toLowerCase();
    const metaEstado = ESTADOS_PEDIDO_PREP_CAJERO[estado] || ESTADOS_PEDIDO_PREP_CAJERO.pendiente;
    const cobrable = esPedidoPrepCobrable(p);
    const bloqueado = cobrable && reservaTomadaPorOtro(p);
    const tipoPrecio = String(p.tipoPrecio || 'minorista').toLowerCase() === 'mayorista' ? 'May.' : 'Min.';
    const det = p.detalle || [];
    const preview = det.slice(0, 2).map(i =>
      `${escapeHtmlTicket(i.nombre)} ${fmtCantStock(i.cantidad)}${_ppEtiquetaUnidadItem(i)}`
    ).join(' · ');
    const extra = det.length > 2 ? ` +${det.length - 2}` : '';
    const obs = p.observaciones
      ? `<div class="vc-items" style="font-style:italic;">${escapeHtmlTicket(p.observaciones)}</div>`
      : '';
    const clickAttr = (!cobrable || bloqueado) ? '' : ` onclick="cargarPedidoEnCajero(${p.idPedidoPrep})"`;
    const cursorStyle = cobrable && !bloqueado ? 'cursor:pointer;' : 'cursor:default;opacity:.92;';
    const diaLbl = _ppEtiquetaDiaPedido(p);
    const horaTs = (ts) => {
      const s = String(ts || '');
      return s.length >= 16 ? s.substring(11, 16) : '';
    };
    const horas = [];
    if (p.fechaInicioPrep) {
      const h = horaTs(p.fechaInicioPrep);
      if (h) horas.push('Ini ' + h);
    }
    if (p.fechaPreparado) {
      const h = horaTs(p.fechaPreparado);
      if (h) horas.push('Listo ' + h);
    }
    const metaLinea = [p.nombreCliente, diaLbl, tipoPrecio, horas.join(' · ')].filter(Boolean).join(' · ');
    const acciones = [];
    if (cobrable && reservaTomadaPorMi(p)) {
      acciones.push(`<button type="button" class="primary" onclick="event.stopPropagation();liberarPedido(${p.idPedidoPrep})">Liberar</button>`);
    }
    if (esPedidoPrepEditable(p)) {
      acciones.push(`<button type="button" class="primary" onclick="event.stopPropagation();editarPedidoPreparacion(${p.idPedidoPrep})">Editar</button>`);
    }
    acciones.push(`<button type="button" class="danger" onclick="event.stopPropagation();cancelarPedidoPendiente(${p.idPedidoPrep})">Cancelar</button>`);
    return `<div class="venta-card${bloqueado ? ' bloqueado' : ''}" style="border-left:3px solid ${metaEstado.borde};${cursorStyle}"${clickAttr}>
      <div class="vc-top">
        <span class="vc-id">🥩 ${escapeHtmlTicket(p.codPedido)}</span>
        <span class="vc-estado" style="background:${metaEstado.borde};color:#fff;">${escapeHtmlTicket(metaEstado.etiqueta)}</span>
      </div>
      <div class="vc-vendedor">${escapeHtmlTicket(metaLinea)}</div>
      ${preview ? `<div class="vc-items">${preview}${extra}</div>` : ''}
      ${obs}
      <div class="vc-total">
        <span class="lbl">${escapeHtmlTicket(metaEstado.totalLbl)}</span>
        <span class="val">$${fmt(p.total)}</span>
      </div>
      ${cobrable ? renderReservaBadge(p, bloqueado ? '' : 'Listo para cobrar') : ''}
      ${acciones.length ? `<div class="vc-actions">${acciones.join('')}</div>` : ''}
    </div>`;
  }).join('');
  actualizarResumenPendientes();
}

async function cargarPedidoEnCajero(idPedidoPrep) {
  const pedido = pedidosPreparadosCajero.find(p => parseInt(p.idPedidoPrep || 0, 10) === parseInt(idPedidoPrep || 0, 10));
  if (pedido && !esPedidoPrepCobrable(pedido)) {
    await swalCj({ icon: 'info', title: 'Pedido en cocina', text: 'Este pedido todavía no está preparado. Cuando cocina lo termine, vas a poder cobrarlo.' });
    return;
  }
  if (pedido && reservaTomadaPorOtro(pedido)) {
    await swalCj({ icon: 'warning', title: 'Pedido tomado', text: `Ese pedido ya lo está atendiendo ${pedido.reservado_por_cajero_nombre || 'otro cajero'}.` });
    await cargarPedidosPreparados();
    return;
  }

  try {
    const fd = new FormData();
    fd.append('action', 'crear_balmanz_venta');
    fd.append('idPedidoPrep', idPedidoPrep);

    const res = await fetch('ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fd });
    const data = await res.json();

    if (!data.success) {
      swalCj({ icon: 'error', title: 'Error', text: data.error || 'No se pudo cargar el pedido' });
      await cargarPedidosPreparados();
      await cargarVentas();
      return;
    }

    const ventaId = String(data.data.venta_id || '').trim();
    if (!ventaId) {
      await swalCj({ icon: 'error', title: 'Error', text: 'No se recibió el ID de la venta para cobrar.' });
      return;
    }

    pedidoPrepActivoId = idPedidoPrep;

    await cargarVentas();
    const ok = await seleccionarVenta(ventaId, { yaReservada: true });
    if (!ok) {
      pedidoPrepActivoId = null;
      await cargarPedidosPreparados();
      await cargarVentas();
    }

  } catch (e) {
    pedidoPrepActivoId = null;
    swalCj({ icon: 'error', title: 'Error de red', text: 'No se pudo conectar con el servidor' });
  }
}

// ── Ingreso de pedido a preparación (desde cajero) ─────────────
let _ppCarrito = [];
let _ppTipoPrecio = 'minorista';
let _ppIdCliente = 0;
let _ppClienteNombre = '';
let _ppProductoSeleccionado = null;
let _ppTimerRecalculo = null;
let _ppIdPedidoEdit = 0;
let _ppCodPedidoEdit = '';

function _ppConfigurarModalPedidoPrep(modo) {
  const titulo = document.getElementById('ppModalTitle');
  const subtitulo = document.getElementById('ppModalSubtitle');
  const btn = document.getElementById('ppBtnEnviar');
  if (modo === 'editar') {
    if (titulo) titulo.innerHTML = '&#9998; Editar pedido ' + escapeHtmlTicket(_ppCodPedidoEdit || '');
    if (subtitulo) subtitulo.textContent = 'Modificá productos, cantidades o unidades (u./kg). Si ya estaba listo, vuelve a cocina para prepararse de nuevo.';
    if (btn) btn.textContent = 'Guardar cambios';
  } else {
    if (titulo) titulo.innerHTML = '&#127859; Nuevo pedido a preparaci&oacute;n';
    if (subtitulo) subtitulo.textContent = 'Buscá productos, completá el pedido y enviálo a cocina. Los carniceros lo verán en pantalla.';
    if (btn) btn.textContent = 'Enviar a preparación';
  }
}

function _ppHoyISO() {
  const d = new Date();
  return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
}

function _ppFmtFechaCorta(fecha) {
  const s = String(fecha || '').slice(0, 10);
  const parts = s.split('-');
  if (parts.length !== 3) return s;
  return parts[2] + '/' + parts[1] + '/' + parts[0];
}

function _ppEtiquetaDiaPedido(p) {
  const fp = String(p.fechaProgramada || p.fechaAlta || '').slice(0, 10);
  if (!fp) return '';
  if (fp === _ppHoyISO()) return 'Hoy';
  return 'Para ' + _ppFmtFechaCorta(fp);
}

function abrirModalPedidoPreparacion() {
  _ppIdPedidoEdit = 0;
  _ppCodPedidoEdit = '';
  _ppCarrito = [];
  _ppTipoPrecio = 'minorista';
  _ppIdCliente = 0;
  _ppClienteNombre = '';
  _ppProductoSeleccionado = null;
  const tipoEl = document.getElementById('ppTipoPrecio');
  const obsEl = document.getElementById('ppObservaciones');
  const fechaEl = document.getElementById('ppFechaProgramada');
  const buscarEl = document.getElementById('ppBuscarProd');
  const cantEl = document.getElementById('ppCantidad');
  const unidadEl = document.getElementById('ppUnidadAgregar');
  const clienteEl = document.getElementById('ppBuscarCliente');
  if (tipoEl) tipoEl.value = 'minorista';
  if (obsEl) obsEl.value = '';
  if (fechaEl) {
    const hoy = _ppHoyISO();
    fechaEl.value = hoy;
    fechaEl.min = hoy;
  }
  if (buscarEl) buscarEl.value = '';
  if (cantEl) cantEl.value = '1';
  if (unidadEl) unidadEl.value = '1';
  if (clienteEl) clienteEl.value = '';
  const dd = document.getElementById('ppDropdown');
  const ddCli = document.getElementById('ppDropdownCliente');
  if (dd) dd.style.display = 'none';
  if (ddCli) ddCli.style.display = 'none';
  _ppConfigurarModalPedidoPrep('nuevo');
  _ppRenderCarrito();
  document.getElementById('modalPedidoPrep').classList.add('open');
  setTimeout(function () { if (buscarEl) buscarEl.focus(); }, 80);
}

async function editarPedidoPreparacion(idPedidoPrep) {
  try {
    const res = await fetch('ctrl/ctrl_pedidos_preparacion.php?action=obtener_pedido&idPedidoPrep=' + encodeURIComponent(idPedidoPrep))
      .then(function (r) { return r.json(); });
    if (!res || !res.success || !res.data) {
      await swalCj({ icon: 'error', title: 'Error', text: (res && res.error) || 'No se pudo cargar el pedido.' });
      return;
    }
    const p = res.data;
    if (!esPedidoPrepEditable(p)) {
      await swalCj({ icon: 'warning', title: 'No editable', text: 'Este pedido ya está en caja o no puede modificarse.' });
      return;
    }

    _ppIdPedidoEdit = parseInt(p.idPedidoPrep || 0, 10) || 0;
    _ppCodPedidoEdit = String(p.codPedido || '');
    _ppTipoPrecio = String(p.tipoPrecio || 'minorista').toLowerCase() === 'mayorista' ? 'mayorista' : 'minorista';
    _ppIdCliente = parseInt(p.idCliente || 0, 10) || 0;
    _ppClienteNombre = String(p.nombreCliente || '').trim();
    _ppProductoSeleccionado = null;
    _ppCarrito = (Array.isArray(p.detalle) ? p.detalle : []).map(function (it) {
      return {
        idProducto: parseInt(it.idProducto || 0, 10) || 0,
        nombre: String(it.nombre || ''),
        cantidad: parseFloat(it.cantidad || 0) || 0,
        precio: parseFloat(it.precio || 0) || 0,
        subtotal: parseFloat(it.subtotal || 0) || 0,
        idUnidad: parseInt(it.idUnidad || 0, 10) || _ppIdUnidadDesdeTexto(it.unidad_simbolo),
      };
    }).filter(function (it) { return it.idProducto > 0 && it.cantidad > 0; });

    const tipoEl = document.getElementById('ppTipoPrecio');
    const obsEl = document.getElementById('ppObservaciones');
    const fechaEl = document.getElementById('ppFechaProgramada');
    const buscarEl = document.getElementById('ppBuscarProd');
    const cantEl = document.getElementById('ppCantidad');
    const unidadEl = document.getElementById('ppUnidadAgregar');
    const clienteEl = document.getElementById('ppBuscarCliente');
    if (tipoEl) tipoEl.value = _ppTipoPrecio;
    if (obsEl) obsEl.value = String(p.observaciones || '');
    if (fechaEl) {
      const hoy = _ppHoyISO();
      const fp = String(p.fechaProgramada || hoy).slice(0, 10) || hoy;
      fechaEl.min = fp < hoy ? fp : hoy;
      fechaEl.value = fp;
    }
    if (buscarEl) buscarEl.value = '';
    if (cantEl) cantEl.value = '1';
    if (unidadEl) unidadEl.value = '1';
    if (clienteEl) clienteEl.value = _ppIdCliente > 0 ? _ppClienteNombre : '';
    const dd = document.getElementById('ppDropdown');
    const ddCli = document.getElementById('ppDropdownCliente');
    if (dd) dd.style.display = 'none';
    if (ddCli) ddCli.style.display = 'none';
    _ppConfigurarModalPedidoPrep('editar');
    _ppRenderCarrito();
    document.getElementById('modalPedidoPrep').classList.add('open');
  } catch (e) {
    await swalCj({ icon: 'error', title: 'Error de red', text: 'No se pudo cargar el pedido.' });
  }
}

function cerrarModalPedidoPreparacion() {
  document.getElementById('modalPedidoPrep').classList.remove('open');
  _ppIdPedidoEdit = 0;
  _ppCodPedidoEdit = '';
  const dd = document.getElementById('ppDropdown');
  const ddCli = document.getElementById('ppDropdownCliente');
  if (dd) dd.style.display = 'none';
  if (ddCli) ddCli.style.display = 'none';
}

async function _ppBuscarProductos(q) {
  const dd = document.getElementById('ppDropdown');
  if (!dd) return;
  dd.innerHTML = '<div style="padding:8px 12px;font-size:12px;color:#94a3b8;">Buscando...</div>';
  dd.style.display = 'block';
  try {
    const res = await api('buscar_productos', { query: q, limit: 30, modo_venta: _ppTipoPrecio, id_cliente: _ppIdCliente });
    const lista = res.success ? (Array.isArray(res.data) ? res.data : []) : [];
    if (!lista.length) {
      dd.innerHTML = '<div style="padding:8px 12px;font-size:12px;color:#94a3b8;">Sin resultados</div>';
      return;
    }
    dd.innerHTML = lista.map(function (p) {
      const nombre = String(p.nombre || '');
      const codigo = String(p.codigo || '');
      const precio = parseFloat(p.precio || 0) || 0;
      const unidad = String(p.unidad || 'KG').toUpperCase();
      return '<div class="nl-dd-item" style="padding:7px 12px;cursor:pointer;font-size:13px;border-bottom:1px solid #f1f5f9;" ' +
        'onmousedown="event.preventDefault();" ' +
        'onclick="_ppSeleccionarProducto(' + parseInt(p.idProducto || 0, 10) + ',\'' + nombre.replace(/'/g, "\\'") + '\',' + precio + ',\'' + unidad.replace(/'/g, "\\'") + '\')">' +
        '<span style="font-weight:600;">' + escapeHtmlTicket(nombre) + '</span>' +
        '<span style="font-size:11px;color:#94a3b8;margin-left:6px;">[' + escapeHtmlTicket(codigo) + '] ' + escapeHtmlTicket(unidad) + '</span>' +
        '<span style="font-size:11px;color:#16a34a;margin-left:6px;">$' + fmt(precio) + '</span>' +
      '</div>';
    }).join('');
  } catch (e) {
    dd.innerHTML = '<div style="padding:8px 12px;font-size:12px;color:#ef4444;">Error al buscar productos</div>';
  }
}

function _ppSeleccionarProducto(idProducto, nombre, precio, unidad) {
  const idUnidad = _ppIdUnidadDesdeTexto(unidad);
  _ppProductoSeleccionado = { idProducto: parseInt(idProducto || 0, 10) || 0, nombre: nombre, precio: parseFloat(precio || 0) || 0, unidad: unidad || 'KG', idUnidad: idUnidad };
  document.getElementById('ppBuscarProd').value = nombre;
  document.getElementById('ppDropdown').style.display = 'none';
  const unidadEl = document.getElementById('ppUnidadAgregar');
  if (unidadEl) unidadEl.value = String(idUnidad);
  const cantEl = document.getElementById('ppCantidad');
  if (cantEl) cantEl.focus();
}

function _ppAgregar() {
  const nombre = (_ppProductoSeleccionado?.nombre || document.getElementById('ppBuscarProd').value || '').trim();
  const idProducto = _ppProductoSeleccionado?.idProducto || 0;
  const cantidad = parseFloat(String(document.getElementById('ppCantidad').value || '0').replace(',', '.')) || 0;
  const idUnidad = parseInt(document.getElementById('ppUnidadAgregar')?.value || _ppProductoSeleccionado?.idUnidad || 1, 10) || 1;
  if (!nombre || !idProducto) {
    swalCj({ icon: 'warning', title: 'Seleccioná un producto', timer: 1400, showConfirmButton: false });
    return;
  }
  if (!(cantidad > 0)) {
    swalCj({ icon: 'warning', title: 'Ingresá una cantidad válida', timer: 1400, showConfirmButton: false });
    return;
  }
  const precio = parseFloat(_ppProductoSeleccionado?.precio || 0) || 0;
  // Siempre agregar línea nueva: mismo artículo puede ir con distintos pesos/unidades
  // (ej. 1 nalga entera + 1 feteada).
  _ppCarrito.push({
    idProducto: idProducto,
    nombre: nombre,
    cantidad: parseFloat(cantidad.toFixed(3)),
    precio: precio,
    subtotal: parseFloat((cantidad * precio).toFixed(2)),
    idUnidad: idUnidad === 2 ? 2 : 1,
  });
  _ppProgramarRecalculo();
  _ppRenderCarrito();
  _ppProductoSeleccionado = null;
  document.getElementById('ppBuscarProd').value = '';
  document.getElementById('ppCantidad').value = '1';
  document.getElementById('ppBuscarProd').focus();
}

function _ppEliminarItem(idx) {
  _ppCarrito.splice(idx, 1);
  _ppProgramarRecalculo();
  _ppRenderCarrito();
}

function _ppCambiarCantidad(idx, val) {
  const nueva = parseFloat(String(val || '0').replace(',', '.'));
  if (!(nueva > 0)) { _ppEliminarItem(idx); return; }
  _ppCarrito[idx].cantidad = parseFloat(nueva.toFixed(3));
  _ppCarrito[idx].subtotal = parseFloat((_ppCarrito[idx].cantidad * _ppCarrito[idx].precio).toFixed(2));
  _ppProgramarRecalculo();
  _ppRenderCarrito();
}

function _ppCambiarTipoPrecio(valor) {
  _ppTipoPrecio = (valor === 'mayorista') ? 'mayorista' : 'minorista';
  _ppProgramarRecalculo();
}

function _ppCambiarUnidad(idx, val) {
  const idUnidad = parseInt(val || 1, 10) === 2 ? 2 : 1;
  _ppCarrito[idx].idUnidad = idUnidad;
  _ppProgramarRecalculo();
  _ppRenderCarrito();
}

function _ppProgramarRecalculo() {
  if (_ppTimerRecalculo) clearTimeout(_ppTimerRecalculo);
  _ppTimerRecalculo = setTimeout(_ppRecalcularCarrito, 180);
}

function _ppRecalcularCarrito() {
  if (!_ppCarrito.length) return;
  const fd = new FormData();
  fd.append('action', 'obtener_precios_carrito');
  fd.append('tipoPrecio', _ppTipoPrecio);
  fd.append('idCliente', String(_ppIdCliente));
  fd.append('carritoData', JSON.stringify(_ppCarrito));
  fetch('ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fd })
    .then(function (r) { return r.json(); })
    .then(function (res) {
      if (!res || !res.success || !res.data || !Array.isArray(res.data.items)) return;
      _ppCarrito = res.data.items.map(function (it, idx) {
        const idProd = parseInt(it.idProducto || 0, 10) || 0;
        const prev = _ppCarrito[idx] || null;
        const idUnidad = parseInt((prev && prev.idUnidad) || it.idUnidad || 1, 10) === 2 ? 2 : 1;
        return {
          idProducto: idProd,
          nombre: String(it.nombre || ''),
          cantidad: parseFloat(it.cantidad || 0) || 0,
          precio: parseFloat(it.precio || 0) || 0,
          subtotal: parseFloat(it.subtotal || 0) || 0,
          idUnidad: idUnidad,
        };
      });
      _ppRenderCarrito();
    })
    .catch(function () {});
}

function _ppRenderCarrito() {
  const cont = document.getElementById('ppItemsList');
  const totalEl = document.getElementById('ppTotalLabel');
  const btn = document.getElementById('ppBtnEnviar');
  if (!cont) return;
  if (!_ppCarrito.length) {
    cont.innerHTML = '<div style="color:#94a3b8;font-size:13px;padding:20px;text-align:center;">Sin productos. Buscá y agregá artículos al pedido.</div>';
    if (totalEl) totalEl.textContent = '';
    if (btn) btn.disabled = true;
    return;
  }
  cont.innerHTML = '<div class="nl-items-list">' + _ppCarrito.map(function (item, i) {
    const idUnidad = parseInt(item.idUnidad || 1, 10) === 2 ? 2 : 1;
    return '<div class="nl-item-row" style="grid-template-columns:1fr 90px 72px 100px 32px;">' +
      '<input type="text" value="' + escapeHtmlTicket(item.nombre).replace(/"/g, '&quot;') + '" readonly style="font-size:13px;background:#f8fafc;" />' +
      '<input type="number" value="' + item.cantidad + '" step="0.001" min="0.001" onchange="_ppCambiarCantidad(' + i + ', this.value)" style="font-size:13px;" title="Cantidad" />' +
      '<select onchange="_ppCambiarUnidad(' + i + ', this.value)" style="font-size:13px;padding:6px 4px;">' +
        '<option value="1"' + (idUnidad === 1 ? ' selected' : '') + '>u.</option>' +
        '<option value="2"' + (idUnidad === 2 ? ' selected' : '') + '>kg</option>' +
      '</select>' +
      '<input type="text" value="$' + fmt(item.subtotal) + '" readonly style="font-size:13px;background:#f8fafc;text-align:right;" />' +
      '<button type="button" onclick="_ppEliminarItem(' + i + ')" style="background:none;border:none;color:#dc2626;cursor:pointer;font-size:18px;">&times;</button>' +
    '</div>';
  }).join('') + '</div>';
  const total = _ppCarrito.reduce(function (s, i) { return s + (parseFloat(i.subtotal || 0) || 0); }, 0);
  if (totalEl) totalEl.textContent = 'Total estimado: $' + fmt(total);
  if (btn) btn.disabled = false;
}

async function _ppBuscarClientes(q) {
  const dd = document.getElementById('ppDropdownCliente');
  if (!dd) return;
  const query = String(q || '').trim();
  if (!query) {
    dd.style.display = 'none';
    return;
  }
  dd.innerHTML = '<div style="padding:8px 12px;font-size:12px;color:#94a3b8;">Buscando...</div>';
  dd.style.display = 'block';
  try {
    const res = await api('buscar_clientes', { query: query, limit: 20 });
    const lista = res.success ? (Array.isArray(res.data) ? res.data : []) : [];
    const opciones = '<div style="padding:7px 12px;cursor:pointer;font-size:12px;border-bottom:1px solid #f1f5f9;color:#64748b;" onclick="_ppSeleccionarCliente(0,\'\')">Mostrador / Sin cliente</div>' +
      lista.map(function (c) {
        const id = parseInt(c.idCliente || 0, 10) || 0;
        const nombre = String(c.nombre || '');
        return '<div style="padding:7px 12px;cursor:pointer;font-size:13px;border-bottom:1px solid #f1f5f9;" onclick="_ppSeleccionarCliente(' + id + ',\'' + nombre.replace(/'/g, "\\'") + '\')">' +
          escapeHtmlTicket(nombre) + ' <span style="font-size:11px;color:#94a3b8;">(ID ' + id + ')</span></div>';
      }).join('');
    dd.innerHTML = opciones || '<div style="padding:8px 12px;font-size:12px;color:#94a3b8;">Sin clientes</div>';
  } catch (e) {
    dd.innerHTML = '<div style="padding:8px 12px;font-size:12px;color:#ef4444;">Error al buscar clientes</div>';
  }
}

function _ppSeleccionarCliente(idCliente, nombre) {
  _ppIdCliente = parseInt(idCliente || 0, 10) || 0;
  _ppClienteNombre = String(nombre || '').trim();
  const inp = document.getElementById('ppBuscarCliente');
  if (inp) inp.value = _ppIdCliente > 0 ? _ppClienteNombre : '';
  const dd = document.getElementById('ppDropdownCliente');
  if (dd) dd.style.display = 'none';
  _ppProgramarRecalculo();
}

async function _ppEnviarPedido() {
  if (!_ppCarrito.length) {
    await swalCj({ icon: 'warning', title: 'Carrito vacío', text: 'Agregá al menos un producto.' });
    return;
  }
  const observaciones = String(document.getElementById('ppObservaciones')?.value || '').trim();
  const fechaProgramada = String(document.getElementById('ppFechaProgramada')?.value || _ppHoyISO()).slice(0, 10);
  const nombreCliente = _ppIdCliente > 0 ? (_ppClienteNombre || 'Cliente') : 'Cliente';
  const totalPedido = _ppCarrito.reduce(function (s, i) { return s + (parseFloat(i.subtotal || 0) || 0); }, 0);
  const btn = document.getElementById('ppBtnEnviar');
  if (btn) { btn.disabled = true; btn.textContent = 'Enviando...'; }

  const fd = new FormData();
  const esEdicion = _ppIdPedidoEdit > 0;
  fd.append('action', esEdicion ? 'actualizar_pedido' : 'crear_pedido');
  if (esEdicion) fd.append('idPedidoPrep', String(_ppIdPedidoEdit));
  fd.append('nombreCliente', nombreCliente);
  fd.append('idCliente', _ppIdCliente > 0 ? String(_ppIdCliente) : '0');
  fd.append('tipoPrecio', _ppTipoPrecio);
  fd.append('observaciones', observaciones);
  fd.append('fechaProgramada', fechaProgramada);
  fd.append('carritoData', JSON.stringify(_ppCarrito));
  fd.append('totalPedido', totalPedido.toFixed(2));

  try {
    const res = await fetch('ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fd }).then(function (r) { return r.json(); });
    if (!res.success) {
      await swalCj({ icon: 'error', title: 'Error', text: res.error || 'No se pudo guardar el pedido.' });
      return;
    }
    cerrarModalPedidoPreparacion();
    const fechaOk = String((res.data && res.data.fechaProgramada) || fechaProgramada).slice(0, 10);
    const diaTxt = fechaOk === _ppHoyISO()
      ? 'para hoy'
      : ('programado para el <strong>' + escapeHtmlTicket(_ppFmtFechaCorta(fechaOk)) + '</strong>');
    if (esEdicion) {
      await swalCj({
        icon: 'success',
        title: 'Pedido actualizado',
        html: 'Código: <strong>' + escapeHtmlTicket(res.data.codPedido || _ppCodPedidoEdit) + '</strong><br>Pedido ' + diaTxt + '.',
        timer: 2800,
        showConfirmButton: true
      });
    } else {
      await swalCj({
        icon: 'success',
        title: 'Pedido enviado',
        html: 'Código: <strong>' + escapeHtmlTicket(res.data.codPedido) + '</strong><br>Pedido ' + diaTxt + '. Cocina ya puede verlo.',
        timer: 2800,
        showConfirmButton: true
      });
    }
    await cargarPedidosPreparados();
  } catch (e) {
    await swalCj({ icon: 'error', title: 'Error de red', text: 'No se pudo conectar con el servidor.' });
  } finally {
    if (btn) {
      btn.disabled = !_ppCarrito.length;
      btn.textContent = esEdicion ? 'Guardar cambios' : 'Enviar a preparación';
    }
  }
}

// ── Helper API ────────────────────────────────────────────────
async function api(action, params = {}, method = 'GET') {
  const urlBase = API + '?action=' + encodeURIComponent(action);
  const parseJsonSeguro = async (response) => {
    const raw = await response.text();
    try {
      return JSON.parse(raw);
    } catch (_) {
      const ini = raw.indexOf('{');
      const fin = raw.lastIndexOf('}');
      if (ini !== -1 && fin > ini) {
        try {
          return JSON.parse(raw.slice(ini, fin + 1));
        } catch (__e) {
          // continúa a error normal
        }
      }
      return {
        success: false,
        action,
        error: `Respuesta inválida del servidor (${action})`,
        rawSnippet: String(raw || '').slice(0, 240)
      };
    }
  };

  try {
    if (method === 'POST') {
      const r = await fetch(urlBase, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json; charset=utf-8' },
        body: JSON.stringify(params)
      });
      return await parseJsonSeguro(r);
    }

    const qs = Object.entries(params).map(([k, v]) => `${encodeURIComponent(k)}=${encodeURIComponent(v)}`).join('&');
    const r = await fetch(urlBase + (qs ? '&' + qs : ''));
    return await parseJsonSeguro(r);
  } catch (e) {
    return {
      success: false,
      action,
      error: `Error de red (${action}): ${e?.message || e}`
    };
  }
}

// ── m&eacute;todos de pago ─────────────────────────────────────────────
async function cargarMetodosPago() {
    const res = await api('metodos_pago');
    if (res.success) metodosPago = res.data;
}

// ── Turno ─────────────────────────────────────────────────────
async function cargarEstadoTurno() {
  const res = await api('estado_turno', { id_cajero: CAJERO_ACTUAL.id });
  if (res && res.success) {
    turnoActual = res.data || null;
    const live = document.getElementById('turno-live-detalle');
    if (live && live.querySelector('.turno-live-detalles') && live.querySelector('.turno-live-detalles').open) {
      cajaDesgloseAbierto = true;
    }
    renderTurno();
    return;
  }
  if (turnoActual) {
    return;
  }
  const live = document.getElementById('turno-live-detalle');
  if (live) {
    live.innerHTML = '<span class="text-muted">No se pudo leer el turno. Recargá la página; no abras uno nuevo.</span>';
  }
}

function renderTurno() {
    const badge    = document.getElementById('turno-badge');
    const btnCerrar = document.getElementById('btn-cerrar-turno');
  const btnRendirChofer = document.getElementById('btn-rendir-chofer');
  const btnMov = document.getElementById('btn-movimiento');
  const live = document.getElementById('turno-live-detalle');
    if (turnoActual) {
        badge.className   = 'turno-badge';
        badge.textContent = '\u2713 Turno: ' + turnoActual.nombre_cajero;
        btnCerrar.style.display = '';
    btnRendirChofer.style.display = '';
    btnMov.style.display = '';
    renderCajaActual(turnoActual, live);
    } else {
        badge.className   = 'turno-badge cerrado';
        badge.textContent = 'Sin turno \u2013 click para abrir';
        btnCerrar.style.display = 'none';
    btnRendirChofer.style.display = 'none';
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

let cajaDesgloseAbierto = false;

function esFamiliaQrMetodo(metodo) {
  const codigo = String(metodo && metodo.codigo ? metodo.codigo : '').toLowerCase().trim();
  const nombre = String(metodo && (metodo.nombre || metodo.metodo) ? (metodo.nombre || metodo.metodo) : '').toLowerCase();
  return ['qr', 'mercadopago', 'mercado_pago', 'mp', 'qr_mp'].includes(codigo)
    || nombre.indexOf('qr') !== -1
    || nombre.indexOf('mercadopago') !== -1
    || nombre.indexOf('mercado pago') !== -1;
}

function totalesDesgloseCaja(totales, ncTotal) {
  const rows = Array.isArray(totales) ? totales.map(function (m) {
    const bruto = parseFloat(m.total_bruto || m.total || 0) || 0;
    const neto = parseFloat(m.total || 0) || 0;
    const nc = Math.max(parseFloat(m.notas_credito || 0) || 0, bruto > neto + 0.001 ? Math.round((bruto - neto) * 100) / 100 : 0);
    return {
      codigo: String(m.codigo || '').toLowerCase().trim(),
      nombre: String(m.nombre || m.metodo || 'Pago'),
      color_hex: m.color_hex || '#667EEA',
      total: neto,
      total_bruto: bruto,
      notas_credito: nc
    };
  }) : [];
  const visibles = [];
  rows.forEach(function (m) {
    if (m.codigo === 'nota_credito' || String(m.nombre).toLowerCase().indexOf('nc sin medio') !== -1) {
      return;
    }
    visibles.push(m);
  });
  const ncTurno = parseFloat(ncTotal || 0) || 0;
  const ncEnOtros = visibles.reduce(function (suma, m) {
    if (esFamiliaQrMetodo(m)) return suma;
    return suma + (parseFloat(m.notas_credito || 0) || 0);
  }, 0);
  const ncParaQr = Math.max(0, ncTurno - ncEnOtros);
  const qr = visibles.find(esFamiliaQrMetodo);
  if (qr && ncParaQr > 0.001) {
    qr.notas_credito = ncParaQr;
    qr.total = Math.max(0, (qr.total_bruto || qr.total) - qr.notas_credito);
  }
  return visibles;
}

function renderCajaActual(turno, container) {
  if (!container || !turno) return;
  const totales = totalesDesgloseCaja(turno.totales_por_metodo, turno.notas_credito_turno);
  const ncDeMetodos = (totales || []).reduce(function (suma, m) {
    return suma + (parseFloat(m.notas_credito || 0) || 0);
  }, 0);
  const ncTotal = Math.max(parseFloat(turno.notas_credito_turno || 0) || 0, ncDeMetodos);
  const abiertoAhora = !!(container.querySelector('.turno-live-detalles') && container.querySelector('.turno-live-detalles').open);
  if (abiertoAhora) {
    cajaDesgloseAbierto = true;
  }
  let html = '';
  html += `<div class="turno-live-row"><span>Turno #${turno.id_turno_caja}</span><strong>${turno.ventas_cobradas || 0} ventas</strong></div>`;
  html += `<div class="turno-live-row total"><span>Total cobrado</span><span>$${fmt(turno.gran_total || 0)}</span></div>`;
  if (ncTotal > 0.001) {
    html += `<div class="turno-live-row"><span>Notas de crédito</span><strong style="color:#fdba74;">-$${fmt(ncTotal)}</strong></div>`;
  }
  html += `<div class="turno-live-row"><span>Efectivo esperado</span><strong>$${fmt(turno.efectivo_esperado || 0)}</strong></div>`;
  const ncDbg = turno.nc_debug || {};
  if (ncTotal <= 0.001) {
    const notasDbg = parseInt(ncDbg.notas || 0, 10) || 0;
    const errDbg = String(ncDbg.error || '').trim();
    html += `<div class="turno-live-row" style="opacity:.75;font-size:11px;"><span>NC turno ${turno.id_turno_caja}</span><span>${notasDbg} nota(s)${errDbg ? ' · ' + errDbg : ''}</span></div>`;
  }
  if (totales.length) {
    const metodosTxt = totales.length === 1 ? '1 metodo' : `${totales.length} metodos`;
    html += `<details class="turno-live-detalles"${cajaDesgloseAbierto ? ' open' : ''}>`;
    html += `<summary>Ver desglose por medio (${metodosTxt})</summary>`;
    totales.forEach(m => {
      const ncMet = parseFloat(m.notas_credito || 0) || 0;
      const ncHint = ncMet > 0.001 ? ` <span style="color:#fdba74;font-size:10px;">(-$${fmt(ncMet)} NC)</span>` : '';
      html += `<div class="turno-live-row"><span><span class="turno-live-dot" style="background:${m.color_hex || '#667EEA'}"></span>${m.nombre}${ncHint}</span><strong>$${fmt(m.total || 0)}</strong></div>`;
    });
    html += `</details>`;
  }
  container.innerHTML = html;
  const det = container.querySelector('.turno-live-detalles');
  if (det) {
    det.addEventListener('toggle', function () {
      cajaDesgloseAbierto = !!det.open;
    });
  }
  renderMovimientosTurno(turno.movimientos_turno || []);
}

function renderMovimientosTurno(movs) {
  const el = document.getElementById('movimientos-turno-list');
  if (!el) return;
  if (!Array.isArray(movs) || !movs.length) {
    el.innerHTML = '<div class="text-muted" style="font-size:11px;">Sin movimientos de caja</div>';
    return;
  }
  const maxMovs = window.innerHeight <= 820 ? 1 : 2;
  el.innerHTML = movs.slice(0, maxMovs).map(m => {
    const tipo = String(m.tipo || '').replace('_', ' ');
    const estado = String(m.estado || 'pendiente');
    const sobre = parseInt(m.numero_sobre || 0) > 0 ? `Sobre #${m.numero_sobre} · ` : '';
    const adminControl = String(m.admin_control_nombre || '').trim();
    let controlTxt = '';
    if (adminControl && estado === 'confirmado') {
      controlTxt = `<div class="mi-meta">Aprobado por ${escapeHtmlTicket(adminControl)}</div>`;
    } else if (adminControl && estado === 'rechazado') {
      controlTxt = `<div class="mi-meta">Rechazado por ${escapeHtmlTicket(adminControl)}</div>`;
    }

    let subBtn = '';
    const rawSub = String(m.subtransferencias_json || '').trim();
    if (rawSub && rawSub !== '[]' && rawSub !== 'null') {
      subBtn = ` <button type="button" class="btn-subtransf-tag" onclick="verModalSubtransferenciasRaw('${encodeURIComponent(rawSub)}', '${escapeHtmlTicket(m.descripcion || m.referencia || tipo)}', ${parseFloat(m.monto || 0)})" style="font-size:10px;background:#0284c7;color:#fff;border:none;border-radius:4px;padding:1px 5px;cursor:pointer;margin-left:4px;" title="Ver desglose de sub-transferencias"><i class="fas fa-layer-group"></i> Sub-transf.</button>`;
    }

    const esAnulado = estado === 'anulado';
    const badgeHtml = esAnulado
      ? `<span class="mov-badge anulado" style="background:#7f1d1d;color:#fecaca;" title="${escapeHtmlTicket(m.motivo_anulacion || 'Anulado')}">anulado</span>`
      : `<span class="mov-badge ${estado}">${estado}</span>`;
    const montoHtml = esAnulado
      ? `<span style="text-decoration:line-through;color:#94a3b8;">$${fmt(m.monto || 0)}</span>`
      : `$${fmt(m.monto || 0)}`;

    return `<div class="mov-item" style="${esAnulado ? 'opacity:0.65;' : ''}">
      <div class="mi-left">${sobre}${tipo}${badgeHtml}${subBtn}${controlTxt}</div>
      <div class="mi-right">${montoHtml}</div>
    </div>`;
  }).join('');
}

function agregarFilaSubtransferenciaMov(montoVal = '', compVal = '', bancoVal = '') {
  const container = document.getElementById('contenedorSubtransferenciasMov');
  if (!container) return;

  const row = document.createElement('div');
  row.className = 'fila-subtransferencia-mov';
  row.style.cssText = 'display:grid;grid-template-columns:110px 1fr 1fr 32px;gap:6px;align-items:center;margin-bottom:6px;';
  row.innerHTML = `
    <input type="number" step="0.01" min="0.01" class="sub-monto-mov" placeholder="Monto ($)" value="${montoVal || ''}" oninput="recalcularTotalSubtransferenciasMov()" style="font-size:13px;padding:6px 8px;border:1px solid var(--cj-border);border-radius:6px;background:var(--cj-surface);color:var(--cj-text);" required>
    <input type="text" class="sub-comp-mov" placeholder="N° Comprobante / Ref" value="${escapeHtmlTicket(compVal || '')}" style="font-size:13px;padding:6px 8px;border:1px solid var(--cj-border);border-radius:6px;background:var(--cj-surface);color:var(--cj-text);">
    <input type="text" class="sub-banco-mov" placeholder="Banco / Obs" value="${escapeHtmlTicket(bancoVal || '')}" style="font-size:13px;padding:6px 8px;border:1px solid var(--cj-border);border-radius:6px;background:var(--cj-surface);color:var(--cj-text);">
    <button type="button" onclick="eliminarFilaSubtransferenciaMov(this)" title="Quitar fila" style="background:#fee2e2;border:1px solid #fca5a5;color:#dc2626;border-radius:6px;cursor:pointer;padding:4px 0;text-align:center;font-weight:bold;height:32px;">✕</button>
  `;
  container.appendChild(row);
  recalcularTotalSubtransferenciasMov();
}

function eliminarFilaSubtransferenciaMov(btn) {
  const row = btn.closest('.fila-subtransferencia-mov');
  if (row) {
    row.remove();
    recalcularTotalSubtransferenciasMov();
  }
}

function recalcularTotalSubtransferenciasMov() {
  const inputs = document.querySelectorAll('.sub-monto-mov');
  let total = 0;
  let count = 0;
  inputs.forEach(function (input) {
    const val = parseFloat(input.value) || 0;
    if (val > 0) {
      total += val;
      count++;
    }
  });
  const montoInput = document.getElementById('inp-mov-monto');
  if (count > 0 && montoInput) {
    montoInput.value = total.toFixed(2);
    montoInput.readOnly = true;
    montoInput.style.opacity = '0.9';
  } else if (montoInput) {
    montoInput.readOnly = false;
    montoInput.style.opacity = '1';
  }
}

function obtenerSubtransferenciasMovArray() {
  const rows = document.querySelectorAll('.fila-subtransferencia-mov');
  const list = [];
  rows.forEach(function (r) {
    const mInput = r.querySelector('.sub-monto-mov');
    const cInput = r.querySelector('.sub-comp-mov');
    const bInput = r.querySelector('.sub-banco-mov');
    const m = parseFloat(mInput ? mInput.value : 0) || 0;
    if (m > 0) {
      list.push({
        monto: m,
        nro_comprobante: cInput ? cInput.value.trim() : '',
        banco_origen: bInput ? bInput.value.trim() : ''
      });
    }
  });
  return list;
}

function onMetodoMovimientoChange() {
  toggleDesgloseSubtransfMov(true);
}

function toggleDesgloseSubtransfMov(forzarLimpieza = false) {
  const card = document.getElementById('div-desglose-subtransf');
  if (!card) return;
  const selMetodo = document.getElementById('inp-mov-metodo');
  const idMetodo = parseInt(selMetodo ? selMetodo.value : 0, 10) || 0;
  const metodo = (metodosPago || []).find(m => parseInt(m.id_metodo_pago, 10) === idMetodo);
  const cod = metodo ? String(metodo.codigo || '').toLowerCase().trim() : '';
  const esDigital = (cod !== 'efectivo' && cod !== 'cash' && cod !== 'efvo' && cod !== 'cuenta_corriente' && cod !== 'cta_cte' && cod !== '');
  const tipo = document.getElementById('inp-mov-tipo') ? document.getElementById('inp-mov-tipo').value : '';

  const container = document.getElementById('contenedorSubtransferenciasMov');
  const montoInput = document.getElementById('inp-mov-monto');

  if (forzarLimpieza && container) {
    container.innerHTML = '';
    const foot = document.getElementById('footTotalSubtransfMov');
    if (foot) foot.textContent = '$0.00';
    if (montoInput) {
      montoInput.value = '';
      montoInput.readOnly = false;
      montoInput.style.opacity = '1';
    }
  }

  if (esDigital && tipo !== 'tirada_buzon') {
    card.style.display = 'block';
    if (container && !container.children.length) {
      agregarFilaSubtransferenciaMov('', '', '');
    }
  } else {
    card.style.display = 'none';
    if (container) container.innerHTML = '';
    if (montoInput) {
      montoInput.readOnly = false;
      montoInput.style.opacity = '1';
    }
  }
}

function verModalSubtransferenciasRaw(raw, titulo, montoTotal) {
  let parsed = [];
  try {
    const decoded = decodeURIComponent(raw);
    parsed = JSON.parse(decoded);
  } catch (e) {
    try {
      parsed = JSON.parse(raw);
    } catch (_) {}
  }
  verModalSubtransferenciasCj(parsed, titulo, montoTotal);
}

function verModalSubtransferenciasCj(items, titulo, montoTotal) {
  const modal = document.getElementById('modal-ver-subtransferencias');
  const body = document.getElementById('bodyModalSubtransferenciasCj');
  const subTitle = document.getElementById('modal-subtransf-subtitle');
  const foot = document.getElementById('footTotalSubtransfCj');
  if (!modal || !body) return;

  const list = Array.isArray(items) ? items : [];
  subTitle.textContent = `${titulo || 'Movimiento'} · Total: $${fmt(montoTotal || 0)}`;

  let sum = 0;
  body.innerHTML = list.map((item, idx) => {
    const m = parseFloat(item.monto || 0) || 0;
    sum += m;
    return `<tr style="border-bottom:1px solid var(--cj-border);">
      <td style="padding:6px 8px;color:var(--cj-muted);">${idx + 1}</td>
      <td style="padding:6px 8px;text-align:right;font-weight:700;color:#86efac;">$${fmt(m)}</td>
      <td style="padding:6px 8px;">${escapeHtmlTicket(item.nro_comprobante || '—')}</td>
      <td style="padding:6px 8px;">${escapeHtmlTicket(item.banco_origen || '—')}</td>
    </tr>`;
  }).join('');

  if (foot) foot.textContent = '$' + fmt(sum || montoTotal || 0);
  modal.classList.remove('hidden');
}

function cerrarModalSubtransferenciasCj() {
  const modal = document.getElementById('modal-ver-subtransferencias');
  if (modal) modal.classList.add('hidden');
}

// ============================================================================
// GESTIÓN DE PAGOS MÚLTIPLES EN MOVIMIENTOS (COBRO CTA CTE Y PAGO PROVEEDOR)
// ============================================================================
let movPagosFilas = [];
let movMontosPago = {};
let _movPagoRowCounter = 0;
let activeDesgloseMovRowId = null;

function _crearFilaMov(metodo) {
  _movPagoRowCounter++;
  return {
    rowId: 'mpr' + _movPagoRowCounter,
    idMetodo: parseInt(metodo.id_metodo_pago, 10),
    nombre: metodo.nombre,
    codigo: String(metodo.codigo || '').toLowerCase().trim(),
    color: metodo.color_hex || '#667EEA',
    requiereRef: !!metodo.requiere_referencia
  };
}

function initMovPagosFilas() {
  const metodosValidos = (metodosPago || []).filter(function(m) {
    const c = String(m.codigo || '').toLowerCase().trim();
    return c !== 'cuenta_corriente' && c !== 'cta_cte' && c !== 'cuentacorriente';
  });

  _movPagoRowCounter = 0;
  movPagosFilas = metodosValidos.map(m => _crearFilaMov(m));
  movMontosPago = {};
  renderMovPagoInputs();
  actualizarMovPagoResumen();
}

function renderMovPagoInputs() {
  const container = document.getElementById('mov-pago-inputs');
  if (!container) return;
  let html = '';
  movPagosFilas.forEach(function(fila) {
    const val = movMontosPago[fila.rowId] ?? '';
    const ref = movMontosPago['ref_' + fila.rowId] ?? '';
    const subCount = (Array.isArray(movMontosPago['sub_' + fila.rowId])) ? movMontosPago['sub_' + fila.rowId].length : 0;
    const refInput = fila.requiereRef || metodoPermiteAsociarTransferencia(fila.idMetodo)
      ? `<input class="pir-ref" type="text" placeholder="N° comp. / Ref" value="${escapeHtmlTicket(ref)}" data-rowid="${fila.rowId}" oninput="guardarRefMov(this)" onkeydown="manejarKeydownPago(event)" />`
      : '';
    const btnSubtransf = metodoPermiteAsociarTransferencia(fila.idMetodo)
      ? `<button type="button" class="pir-auto${subCount > 0 ? ' active-sub' : ''}" style="${subCount > 0 ? 'background:#0284c7;color:#fff;border-color:#0284c7;font-weight:700;' : ''}" onclick="abrirModalDesglosePagoMov('${fila.rowId}')" title="Desglosar en sub-transferencias">${subCount > 0 ? `<i class="fas fa-layer-group"></i> Sub (${subCount})` : 'Sub-transf.'}</button>`
      : '';
    const delBtn = movPagosFilas.length > 1 ? `<button type="button" class="pir-del" title="Quitar" onclick="eliminarFilaPagoMov('${fila.rowId}')">×</button>` : '';

    html += `<div class="pago-input-row" style="margin-bottom:6px;">
      <span class="pir-color" style="background:${fila.color}"></span>
      <span class="pir-nombre" style="min-width:75px;">${fila.nombre}</span>
      ${refInput}
      <input type="number" min="0" step="0.01" placeholder="$0.00" value="${val}"
             data-rowid="${fila.rowId}" oninput="actualizarMovPago(this)" onkeydown="manejarKeydownPago(event)" ${subCount > 0 ? 'readonly style="opacity:0.9;"' : ''} />
      <button type="button" class="pir-auto" onclick="asignarSaldoFilaMov('${fila.rowId}')">Saldo</button>
      ${btnSubtransf}
      <button type="button" class="pir-dup" title="Agregar otro ${fila.nombre}" onclick="agregarFilaPagoMov(${fila.idMetodo},'${fila.rowId}')">+</button>
      ${delBtn}
    </div>`;
  });
  container.innerHTML = html;
}

function actualizarMovPago(input) {
  const rowId = input.dataset.rowid;
  const val = parseFloat(input.value) || 0;
  if (val > 0) {
    movMontosPago[rowId] = val;
  } else {
    delete movMontosPago[rowId];
  }
  delete movMontosPago['sub_' + rowId];
  actualizarMovPagoResumen();
}

function guardarRefMov(input) {
  const rowId = input.dataset.rowid;
  movMontosPago['ref_' + rowId] = input.value.trim();
}

function obtenerDeudaObjetivoMov() {
  const tipo = document.getElementById('inp-mov-tipo') ? document.getElementById('inp-mov-tipo').value : '';
  if (tipo === 'cobro_cta_cte' && clienteCtaCteSeleccionado) {
    const s = parseFloat(clienteCtaCteSeleccionado.saldoCtaCte || 0) || 0;
    return s > 0 ? s : 0;
  }
  if (tipo === 'pago_proveedor' && proveedorCtaCteSeleccionado) {
    const s = parseFloat(proveedorCtaCteSeleccionado.saldoCtaCte || 0) || 0;
    return s < -0.009 ? Math.abs(s) : 0;
  }
  return 0;
}

function actualizarMovPagoResumen() {
  const deuda = obtenerDeudaObjetivoMov();
  let totalIngresado = 0;
  movPagosFilas.forEach(f => {
    const m = parseFloat(movMontosPago[f.rowId] || 0) || 0;
    if (m > 0) totalIngresado += m;
  });
  totalIngresado = Math.round(totalIngresado * 100) / 100;
  const restante = Math.round(Math.max(0, deuda - totalIngresado) * 100) / 100;

  const elDeuda = document.getElementById('mov-resumen-deuda');
  const elTotal = document.getElementById('mov-resumen-total');
  const elResta = document.getElementById('mov-resumen-resta');

  if (elDeuda) elDeuda.textContent = '$' + fmt(deuda);
  if (elTotal) elTotal.textContent = '$' + fmt(totalIngresado);
  if (elResta) {
    elResta.textContent = '$' + fmt(restante);
    elResta.style.color = restante <= 0.009 ? '#86efac' : '#f87171';
  }
}

function asignarSaldoFilaMov(rowId) {
  const deuda = obtenerDeudaObjetivoMov();
  let otrosMontos = 0;
  movPagosFilas.forEach(f => {
    if (f.rowId !== rowId) {
      const m = parseFloat(movMontosPago[f.rowId] || 0) || 0;
      if (m > 0) otrosMontos += m;
    }
  });
  const saldoRestante = Math.round(Math.max(0, deuda - otrosMontos) * 100) / 100;
  if (saldoRestante > 0) {
    movMontosPago[rowId] = saldoRestante;
  } else if (deuda === 0) {
    // Si no hay deuda seleccionada, no modifica
  } else {
    delete movMontosPago[rowId];
  }
  delete movMontosPago['sub_' + rowId];
  renderMovPagoInputs();
  actualizarMovPagoResumen();
}

function agregarFilaPagoMov(idMetodo, afterRowId) {
  const m = (metodosPago || []).find(x => parseInt(x.id_metodo_pago, 10) === parseInt(idMetodo, 10));
  if (!m) return;
  const newFila = _crearFilaMov(m);
  const idx = movPagosFilas.findIndex(f => f.rowId === afterRowId);
  if (idx >= 0) movPagosFilas.splice(idx + 1, 0, newFila); else movPagosFilas.push(newFila);
  renderMovPagoInputs();
  actualizarMovPagoResumen();
}

function eliminarFilaPagoMov(rowId) {
  if (movPagosFilas.length <= 1) return;
  movPagosFilas = movPagosFilas.filter(f => f.rowId !== rowId);
  delete movMontosPago[rowId];
  delete movMontosPago['ref_' + rowId];
  delete movMontosPago['sub_' + rowId];
  renderMovPagoInputs();
  actualizarMovPagoResumen();
}

function saldarTotalEnEfectivoMov() {
  const deuda = obtenerDeudaObjetivoMov();
  movMontosPago = {};
  if (deuda > 0) {
    const filaEf = movPagosFilas.find(f => f.codigo === 'efectivo') || movPagosFilas[0];
    if (filaEf) {
      movMontosPago[filaEf.rowId] = deuda;
    }
  }
  renderMovPagoInputs();
  actualizarMovPagoResumen();
}

function limpiarMontosMov() {
  movMontosPago = {};
  renderMovPagoInputs();
  actualizarMovPagoResumen();
}

function obtenerPagosMovArray() {
  const res = [];
  movPagosFilas.forEach(fila => {
    const m = parseFloat(movMontosPago[fila.rowId] || 0) || 0;
    if (m > 0) {
      const ref = String(movMontosPago['ref_' + fila.rowId] || '').trim();
      const subs = Array.isArray(movMontosPago['sub_' + fila.rowId]) ? movMontosPago['sub_' + fila.rowId] : [];
      res.push({
        id_metodo_pago: fila.idMetodo,
        monto: m,
        referencia: ref,
        subtransferencias: subs
      });
    }
  });
  return res;
}

// Subtransferencias desglosadas para movimientos (Cobro Cta Cte / Pago Proveedor)
function abrirModalDesglosePagoMov(rowId) {
  const fila = (movPagosFilas || []).find(f => f.rowId === rowId);
  if (!fila) return;
  activeDesgloseMovRowId = rowId;

  const titleEl = document.getElementById('titleModalDesglosePagoMov');
  if (titleEl) {
    titleEl.innerHTML = `<i class="fas fa-layer-group"></i> Desglose en Sub-transferencias — <span style="color:var(--cj-accent);">${escapeHtmlTicket(fila.nombre)}</span>`;
  }

  const container = document.getElementById('contenedorSubtransferenciasPagoMov');
  if (container) {
    container.innerHTML = '';
    const currentSubs = Array.isArray(movMontosPago['sub_' + rowId]) ? movMontosPago['sub_' + rowId] : [];
    if (currentSubs.length > 0) {
      currentSubs.forEach(s => {
        agregarFilaSubtransferenciaPagoMov(s.monto, s.nro_comprobante, s.banco_origen);
      });
    } else {
      const montoAct = parseFloat(movMontosPago[rowId] || 0) || '';
      const refAct = movMontosPago['ref_' + rowId] || '';
      agregarFilaSubtransferenciaPagoMov(montoAct, refAct, '');
    }
  }
  recalcularTotalSubtransferenciasPagoMov();
  document.getElementById('modal-desglose-pago-mov').classList.remove('hidden');
}

function cerrarModalDesglosePagoMov(guardar = false) {
  const m = document.getElementById('modal-desglose-pago-mov');
  if (m) m.classList.add('hidden');
  activeDesgloseMovRowId = null;
}

function agregarFilaSubtransferenciaPagoMov(montoVal = '', compVal = '', bancoVal = '') {
  const container = document.getElementById('contenedorSubtransferenciasPagoMov');
  if (!container) return;
  const row = document.createElement('div');
  row.className = 'fila-subtransferencia-pago-mov';
  row.style.cssText = 'display:grid;grid-template-columns:110px 1fr 1fr 32px;gap:6px;align-items:center;margin-bottom:6px;';
  row.innerHTML = `
    <input type="number" step="0.01" min="0.01" class="sub-monto-mov-item" placeholder="Monto ($)" value="${montoVal || ''}" oninput="recalcularTotalSubtransferenciasPagoMov()" style="font-size:13px;padding:6px 8px;border:1px solid var(--cj-border);border-radius:6px;background:var(--cj-surface);color:var(--cj-text);" required>
    <input type="text" class="sub-comp-mov-item" placeholder="N° Comprobante / Ref" value="${escapeHtmlTicket(compVal || '')}" style="font-size:13px;padding:6px 8px;border:1px solid var(--cj-border);border-radius:6px;background:var(--cj-surface);color:var(--cj-text);">
    <input type="text" class="sub-banco-mov-item" placeholder="Banco / Obs" value="${escapeHtmlTicket(bancoVal || '')}" style="font-size:13px;padding:6px 8px;border:1px solid var(--cj-border);border-radius:6px;background:var(--cj-surface);color:var(--cj-text);">
    <button type="button" onclick="eliminarFilaSubtransferenciaPagoMov(this)" title="Quitar fila" style="background:#fee2e2;border:1px solid #fca5a5;color:#dc2626;border-radius:6px;cursor:pointer;padding:4px 0;text-align:center;font-weight:bold;height:32px;">✕</button>
  `;
  container.appendChild(row);
  recalcularTotalSubtransferenciasPagoMov();
}

function eliminarFilaSubtransferenciaPagoMov(btn) {
  const row = btn.closest('.fila-subtransferencia-pago-mov');
  if (row) {
    row.remove();
    recalcularTotalSubtransferenciasPagoMov();
  }
}

function recalcularTotalSubtransferenciasPagoMov() {
  const inputs = document.querySelectorAll('.sub-monto-mov-item');
  let total = 0;
  inputs.forEach(function (input) {
    const val = parseFloat(input.value) || 0;
    if (val > 0) total += val;
  });
  const foot = document.getElementById('footTotalSubtransfPagoMov');
  if (foot) foot.textContent = '$' + fmt(total);
}

function guardarDesglosePagoMov() {
  if (!activeDesgloseMovRowId) return;
  const rows = document.querySelectorAll('.fila-subtransferencia-pago-mov');
  const list = [];
  let total = 0;
  rows.forEach(function (r) {
    const mInput = r.querySelector('.sub-monto-mov-item');
    const cInput = r.querySelector('.sub-comp-mov-item');
    const bInput = r.querySelector('.sub-banco-mov-item');
    const m = parseFloat(mInput ? mInput.value : 0) || 0;
    if (m > 0) {
      list.push({
        monto: m,
        nro_comprobante: cInput ? cInput.value.trim() : '',
        banco_origen: bInput ? bInput.value.trim() : ''
      });
      total += m;
    }
  });

  if (list.length > 0) {
    movMontosPago['sub_' + activeDesgloseMovRowId] = list;
    movMontosPago[activeDesgloseMovRowId] = Math.round(total * 100) / 100;
    if (!movMontosPago['ref_' + activeDesgloseMovRowId] && list[0].nro_comprobante) {
      movMontosPago['ref_' + activeDesgloseMovRowId] = list[0].nro_comprobante;
    }
  } else {
    delete movMontosPago['sub_' + activeDesgloseMovRowId];
  }

  cerrarModalDesglosePagoMov();
  renderMovPagoInputs();
  actualizarMovPagoResumen();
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
  document.getElementById('inp-mov-monto').readOnly = false;
  document.getElementById('inp-mov-monto').style.opacity = '1';
  document.getElementById('inp-mov-referencia').value = '';
  document.getElementById('inp-mov-descripcion').value = '';
  clienteCtaCteSeleccionado = null;
  proveedorCtaCteSeleccionado = null;
  document.getElementById('inp-ctacte-buscar').value = '';
  document.getElementById('ctacte-lista-clientes').style.display = 'none';
  document.getElementById('ctacte-cliente-seleccionado').style.display = 'none';
  const inpProv = document.getElementById('inp-ctaprov-buscar');
  const listaProv = document.getElementById('ctaprov-lista');
  const boxProv = document.getElementById('ctaprov-seleccionado');
  const btnProv = document.getElementById('btn-ver-ctaprov-mov');
  if (inpProv) inpProv.value = '';
  if (listaProv) listaProv.style.display = 'none';
  if (boxProv) boxProv.style.display = 'none';
  if (btnProv) btnProv.style.display = 'none';

  const containerSub = document.getElementById('contenedorSubtransferenciasMov');
  if (containerSub) containerSub.innerHTML = '';
  const cardSub = document.getElementById('div-desglose-subtransf');
  if (cardSub) cardSub.style.display = 'none';

  onTipoMovimientoChange();
  document.getElementById('modal-movimiento').classList.remove('hidden');
}

function cerrarModalMovimiento() {
  document.getElementById('modal-movimiento').classList.add('hidden');
}

let clientesCtaCteCache = {};

function onTipoMovimientoChange() {
  const tipo = document.getElementById('inp-mov-tipo').value;
  const selMetodo = document.getElementById('inp-mov-metodo');
  const ref = document.getElementById('inp-mov-referencia');
  const divRecomendado = document.getElementById('div-mov-recomendado');
  const seccionCtaCte = document.getElementById('div-cta-cte-seccion');
  const seccionCtaProv = document.getElementById('div-cta-prov-seccion');
  const divRefRow = document.getElementById('div-mov-referencia-row');
  const divSinglePago = document.getElementById('div-mov-single-pago');
  const divMultiPago = document.getElementById('div-mov-multipago');
  const efectivo = metodosPago.find(m => String(m.codigo || '').toLowerCase() === 'efectivo');
  const esCtaEspecial = tipo === 'cobro_cta_cte' || tipo === 'pago_proveedor';

  if (seccionCtaCte) seccionCtaCte.style.display = tipo === 'cobro_cta_cte' ? 'block' : 'none';
  if (seccionCtaProv) seccionCtaProv.style.display = tipo === 'pago_proveedor' ? 'block' : 'none';
  if (divRefRow) divRefRow.style.display = esCtaEspecial ? 'none' : 'block';
  if (divSinglePago) divSinglePago.style.display = esCtaEspecial ? 'none' : 'block';
  if (divMultiPago) divMultiPago.style.display = esCtaEspecial ? 'block' : 'none';

  // Excluir 'cuenta_corriente' de movimientos manuales de caja (solo se usa en ventas)
  const metodosVisibles = metodosPago.filter(m => !['cuenta_corriente', 'cta_cte', 'cuentacorriente'].includes(String(m.codigo || '').toLowerCase()));
  if (selMetodo) {
    const valorAntes = selMetodo.value;
    selMetodo.innerHTML = '';
    metodosVisibles.forEach(m => {
      const op = document.createElement('option');
      op.value = String(m.id_metodo_pago);
      op.textContent = m.nombre;
      selMetodo.appendChild(op);
    });
    if (valorAntes && metodosVisibles.some(m => String(m.id_metodo_pago) === String(valorAntes))) {
      selMetodo.value = valorAntes;
    }
  }

  if (tipo === 'tirada_buzon') {
    if (efectivo) selMetodo.value = String(efectivo.id_metodo_pago);
    selMetodo.disabled = true;
    ref.placeholder = 'El sistema asigna número de sobre correlativo';
    if (turnoActual) {
      const montoRecomendado = parseFloat(turnoActual.efectivo_esperado || 0);
      document.getElementById('monto-recomendado').textContent = '$' + fmt(montoRecomendado);
      divRecomendado.style.display = 'block';
    } else {
      divRecomendado.style.display = 'none';
    }
  } else if (esCtaEspecial) {
    selMetodo.disabled = false;
    divRecomendado.style.display = 'none';
    ref.placeholder = '';
    if (efectivo && !selMetodo.value) {
      selMetodo.value = String(efectivo.id_metodo_pago);
    }
    initMovPagosFilas();
    // Si ya había cliente o proveedor seleccionado, precargar saldo en Efectivo si está vacío
    if (tipo === 'cobro_cta_cte' && clienteCtaCteSeleccionado) {
      const s = parseFloat(clienteCtaCteSeleccionado.saldoCtaCte || 0) || 0;
      if (s > 0) {
        const filaEf = movPagosFilas.find(f => f.codigo === 'efectivo') || movPagosFilas[0];
        if (filaEf) movMontosPago[filaEf.rowId] = s;
        renderMovPagoInputs();
      }
    } else if (tipo === 'pago_proveedor' && proveedorCtaCteSeleccionado) {
      const s = parseFloat(proveedorCtaCteSeleccionado.saldoCtaCte || 0) || 0;
      if (s < -0.009) {
        const filaEf = movPagosFilas.find(f => f.codigo === 'efectivo') || movPagosFilas[0];
        if (filaEf) movMontosPago[filaEf.rowId] = Math.abs(s);
        renderMovPagoInputs();
      }
    }
    actualizarMovPagoResumen();
  } else {
    selMetodo.disabled = false;
    ref.placeholder = 'Referencia opcional';
    divRecomendado.style.display = 'none';
  }

  toggleDesgloseSubtransfMov();
}

function copiarMontoRecomendado(e) {
  e.preventDefault();
  const montoText = document.getElementById('monto-recomendado').textContent || '$0';
  const montoValue = parseFloat(montoText.replace('$', '').replace(',', '.')) || 0;
  document.getElementById('inp-mov-monto').value = montoValue.toFixed(2);
}

let guardandoMovimientoCaja = false;

async function registrarMovimientoCaja() {
  if (guardandoMovimientoCaja) return;
  if (!turnoActual) return;

  const btnGuardar = document.querySelector('#modal-movimiento .cj-btn-primary');
  try {
    guardandoMovimientoCaja = true;
    if (btnGuardar) {
      btnGuardar.disabled = true;
      btnGuardar.dataset.oldText = btnGuardar.textContent;
      btnGuardar.textContent = 'Guardando...';
    }

    const tipo = document.getElementById('inp-mov-tipo').value;
    const tipoApi = tipo === 'gasto' ? 'egreso' : tipo;
    const monto = parseFloat(document.getElementById('inp-mov-monto').value) || 0;
    const idMetodo = parseInt(document.getElementById('inp-mov-metodo').value) || 0;
    const referencia = document.getElementById('inp-mov-referencia').value.trim();
    const descripcion = document.getElementById('inp-mov-descripcion').value.trim();
    const subtransferencias = obtenerSubtransferenciasMovArray();

    // ── Cobro cuenta corriente cliente ──────────────────────────
    if (tipo === 'cobro_cta_cte') {
      const pagos = obtenerPagosMovArray();
      if (!pagos.length) {
        swalCj({ icon: 'warning', title: 'Ingresá al menos un monto en los medios de pago' });
        return;
      }
      await registrarCobroCtaCte(pagos, descripcion);
      return;
    }

    // ── Pago a proveedor ────────────────────────────────────────
    if (tipo === 'pago_proveedor') {
      const pagos = obtenerPagosMovArray();
      if (!pagos.length) {
        swalCj({ icon: 'warning', title: 'Ingresá al menos un monto en los medios de pago' });
        return;
      }
      await registrarPagoProveedorCaja(pagos, descripcion);
      return;
    }

    if (monto <= 0) {
      swalCj({ icon: 'warning', title: 'Ingresá un monto válido' });
      return;
    }

    if (tipo === 'tirada_buzon') {
      const efEsperado = parseFloat(turnoActual.efectivo_esperado || 0);
      if (efEsperado <= 0) {
        swalCj({
          icon: 'warning',
          title: 'Sin efectivo disponible',
          html: `No podés realizar una tirada al buzón porque el efectivo esperado en caja es de <strong>$${fmt(efEsperado)}</strong>.`
        });
        return;
      }
      if (monto > efEsperado + 0.001) {
        swalCj({
          icon: 'warning',
          title: 'Monto supera el efectivo esperado',
          html: `No podés tirar <strong>$${fmt(monto)}</strong> porque el efectivo esperado en caja es de <strong>$${fmt(efEsperado)}</strong>.`
        });
        return;
      }
    }
    const res = await api('movimiento_caja_crear', {
      id_turno_caja: turnoActual.id_turno_caja,
      id_cajero: CAJERO_ACTUAL.id,
      tipo: tipoApi,
      id_metodo_pago: idMetodo,
      monto,
      referencia,
      descripcion,
      subtransferencias
    }, 'POST');
    if (!res.success) {
      swalCj({ icon: 'error', title: res.error || 'No se pudo registrar el movimiento' });
      return;
    }
    cerrarModalMovimiento();
    await swalCj({ icon: 'success', title: 'Movimiento guardado', text: res?.data?.mensaje || 'Registrado correctamente', timer: 2200, showConfirmButton: false });
    await cargarEstadoTurno();
  } finally {
    guardandoMovimientoCaja = false;
    if (btnGuardar) {
      btnGuardar.disabled = false;
      if (btnGuardar.dataset.oldText) {
        btnGuardar.textContent = btnGuardar.dataset.oldText;
      }
    }
  }
}

// ── Funciones cobro cuenta corriente ───────────────────────────────────────

function onBuscarClienteCtaCte(query) {
  if (timerBusquedaCtaCte) clearTimeout(timerBusquedaCtaCte);
  const lista = document.getElementById('ctacte-lista-clientes');
  if (!String(query || '').trim()) {
    lista.style.display = 'none';
    return;
  }
  timerBusquedaCtaCte = setTimeout(() => buscarClientesCtaCte(query), 300);
}

async function buscarClientesCtaCte(query) {
  const lista = document.getElementById('ctacte-lista-clientes');
  const q = String(query || '').trim();
  if (q.length < 2) { lista.style.display = 'none'; return; }
  lista.style.display = 'block';
  lista.innerHTML = '<div style="padding:8px;font-size:12px;color:var(--cj-muted);">Buscando...</div>';
  const res = await api('buscar_clientes', { query: q, limit: 40 });
  const clientes = (res.success && Array.isArray(res.data))
    ? res.data.filter(c => parseInt(c.ctaCte || 0) === 1)
    : [];
  if (!clientes.length) {
    lista.innerHTML = '<div style="padding:8px;font-size:12px;color:var(--cj-muted);">Sin clientes con cta. cte. activa.</div>';
    return;
  }
  clientesCtaCteCache = {};
  clientes.forEach(c => {
    clientesCtaCteCache[c.idCliente] = c;
  });
  lista.innerHTML = clientes.map(c => {
    const id = parseInt(c.idCliente || 0);
    const nombre = escapeHtmlTicket(String(c.nombre || 'Cliente'));
    const saldo = parseFloat(c.saldoCtaCte || 0);
    const saldoColor = saldo > 0 ? '#f87171' : '#86efac';
    const saldoTxt = saldo > 0 ? `-$${fmt(saldo)}` : `+$${fmt(Math.abs(saldo))}`;
    return `<div onclick="seleccionarClienteCtaCte(${id})"
      style="padding:8px 10px;cursor:pointer;border-bottom:1px solid var(--cj-border);display:flex;justify-content:space-between;align-items:center;"
      onmouseover="this.style.background='var(--cj-surface2)'" onmouseout="this.style.background=''">
      <div>
        <div style="font-weight:600;font-size:13px;">${nombre}</div>
        <div style="font-size:11px;color:var(--cj-muted);">ID #${id}</div>
      </div>
      <div style="font-size:13px;font-weight:700;color:${saldoColor};">Saldo: ${saldoTxt}</div>
    </div>`;
  }).join('');
}

function seleccionarClienteCtaCte(idCliente) {
  const lista = document.getElementById('ctacte-lista-clientes');
  if (lista) lista.style.display = 'none';
  const cached = clientesCtaCteCache[idCliente];
  const aplicarCliente = (c) => {
    if (!c) return;
    clienteCtaCteSeleccionado = c;
    const saldo = parseFloat(c.saldoCtaCte || 0);
    const saldoColor = saldo > 0 ? '#f87171' : 'var(--cj-success)';
    const saldoTxt = saldo > 0 ? `Debe $${fmt(saldo)}` : `A favor $${fmt(Math.abs(saldo))}`;
    const box = document.getElementById('ctacte-cliente-seleccionado');
    if (box) {
      box.style.display = 'block';
      box.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <div>
            <strong>${escapeHtmlTicket(String(c.nombre || 'Cliente'))}</strong>
            <span style="font-size:11px;color:var(--cj-muted);margin-left:6px;">ID #${idCliente}</span>
          </div>
          <div style="color:${saldoColor};font-weight:700;">${saldoTxt}</div>
        </div>`;
    }
    const inpBuscar = document.getElementById('inp-ctacte-buscar');
    if (inpBuscar) inpBuscar.value = String(c.nombre || '');
    if (saldo > 0) {
      const inpMonto = document.getElementById('inp-mov-monto');
      if (inpMonto && !inpMonto.value) {
        inpMonto.value = saldo.toFixed(2);
      }
      let tieneMontos = false;
      Object.keys(movMontosPago || {}).forEach(k => {
        if (!k.startsWith('ref_') && !k.startsWith('sub_') && parseFloat(movMontosPago[k] || 0) > 0) tieneMontos = true;
      });
      if (!tieneMontos && movPagosFilas.length > 0) {
        const filaEf = movPagosFilas.find(f => f.codigo === 'efectivo') || movPagosFilas[0];
        if (filaEf) {
          movMontosPago[filaEf.rowId] = saldo;
          renderMovPagoInputs();
        }
      }
    }
    actualizarMovPagoResumen();
  };

  if (cached) {
    aplicarCliente(cached);
  }
  // Refrescar en background por si hubo cambios recientes
  api('buscar_clientes', { query: String(idCliente), limit: 20 }).then(res => {
    const clientes = (res.success && Array.isArray(res.data)) ? res.data : [];
    const c = clientes.find(x => parseInt(x.idCliente) === parseInt(idCliente));
    if (c) {
      aplicarCliente(c);
    }
  });
}

async function registrarCobroCtaCte(pagos, descripcion) {
  if (!clienteCtaCteSeleccionado) {
    swalCj({ icon: 'warning', title: 'Seleccioná un cliente con cuenta corriente' });
    return;
  }
  let payloadPagos = [];
  let montoTotalCobro = 0;
  if (Array.isArray(pagos)) {
    payloadPagos = pagos;
    montoTotalCobro = pagos.reduce((sum, p) => sum + (parseFloat(p.monto) || 0), 0);
  } else {
    const monto = parseFloat(arguments[0]) || 0;
    const idMetodo = parseInt(arguments[1]) || 0;
    const desc = arguments[2] || '';
    const subtransferencias = arguments[3] || [];
    descripcion = desc;
    montoTotalCobro = monto;
    payloadPagos = [{
      id_metodo_pago: idMetodo,
      monto: monto,
      referencia: '',
      subtransferencias: subtransferencias
    }];
  }

  if (montoTotalCobro <= 0) {
    swalCj({ icon: 'warning', title: 'Ingresá un monto válido' });
    return;
  }

  const res = await api('cobro_cta_cte_cajero', {
    id_turno_caja: turnoActual.id_turno_caja,
    id_cajero: CAJERO_ACTUAL.id,
    id_cliente: parseInt(clienteCtaCteSeleccionado.idCliente),
    descripcion,
    pagos: payloadPagos
  }, 'POST');
  if (!res.success) {
    swalCj({ icon: 'error', title: res.error || 'No se pudo registrar el cobro' });
    return;
  }
  cerrarModalMovimiento();
  const d = res.data || {};
  if (!d.pagos && payloadPagos.length) {
    d.pagos = payloadPagos;
  }
  const cantMetodos = (d.pagos && d.pagos.length) ? d.pagos.length : 1;
  const metodosHint = cantMetodos > 1 ? ` (${cantMetodos} medios de pago)` : '';
  const imprimir = await swalCj({
    icon: 'success',
    title: 'Cobro registrado' + metodosHint,
    text: `$${fmt(d.monto || montoTotalCobro)} cobrado. Saldo anterior: $${fmt(d.saldo_anterior || 0)} → Nuevo: $${fmt(d.saldo_nuevo || 0)}`,
    showCancelButton: true,
    confirmButtonText: 'Imprimir ticket 80mm',
    cancelButtonText: 'Cerrar'
  });
  await cargarEstadoTurno();
  if (imprimir.isConfirmed) {
    imprimirTicketPagoCtaCte(d);
  }
}

function textoSaldoProveedor(saldo) {
  const n = parseFloat(saldo || 0) || 0;
  if (n < -0.009) return { txt: `-$${fmt(Math.abs(n))}`, color: '#f87171' };
  if (n > 0.009) return { txt: `$${fmt(n)}`, color: '#86efac' };
  return { txt: '$0.00', color: '#cbd5e1' };
}

function onBuscarProveedorCtaCte(query) {
  if (timerBusquedaCtaProv) clearTimeout(timerBusquedaCtaProv);
  const lista = document.getElementById('ctaprov-lista');
  if (!String(query || '').trim()) {
    if (lista) lista.style.display = 'none';
    return;
  }
  timerBusquedaCtaProv = setTimeout(() => buscarProveedoresCtaCte(query), 300);
}

async function buscarProveedoresCtaCte(query) {
  const lista = document.getElementById('ctaprov-lista');
  if (!lista) return;
  const q = String(query || '').trim();
  if (q.length < 2) { lista.style.display = 'none'; return; }
  lista.style.display = 'block';
  lista.innerHTML = '<div style="padding:8px;font-size:12px;color:var(--cj-muted);">Buscando...</div>';
  const res = await api('buscar_proveedores', { query: q, limit: 40 });
  const proveedores = (res.success && Array.isArray(res.data)) ? res.data : [];
  if (!proveedores.length) {
    lista.innerHTML = '<div style="padding:8px;font-size:12px;color:var(--cj-muted);">Sin proveedores.</div>';
    return;
  }
  lista.innerHTML = proveedores.map(p => {
    const id = parseInt(p.idProveedor || 0, 10) || 0;
    const nombre = escapeHtmlTicket(String(p.nombre || 'Proveedor'));
    const saldoInfo = textoSaldoProveedor(p.saldoCtaCte);
    const ctaTxt = parseInt(p.ctaCte || 0, 10) === 1 ? 'Cta. cte.' : 'Sin cta. cte.';
    return `<div onclick="seleccionarProveedorCtaCte(${id})"
      style="padding:8px 10px;cursor:pointer;border-bottom:1px solid var(--cj-border);display:flex;justify-content:space-between;align-items:center;"
      onmouseover="this.style.background='var(--cj-surface2)'" onmouseout="this.style.background=''">
      <div>
        <div style="font-weight:600;font-size:13px;">${nombre}</div>
        <div style="font-size:11px;color:var(--cj-muted);">ID #${id} · ${ctaTxt}</div>
      </div>
      <div style="font-size:13px;font-weight:700;color:${saldoInfo.color};">${saldoInfo.txt}</div>
    </div>`;
  }).join('');
}

function seleccionarProveedorCtaCte(idProveedor) {
  const idSel = parseInt(idProveedor || 0, 10) || 0;
  const lista = document.getElementById('ctaprov-lista');
  if (lista) lista.style.display = 'none';
  if (!idSel) return;
  api('ctacte_proveedor_info', { idProveedor: idSel }).then(res => {
    const p = (res.success && res.data) ? res.data : null;
    if (!p) {
      api('buscar_proveedores', { query: String(idSel), limit: 8 }).then(resBus => {
        const listaP = (resBus.success && Array.isArray(resBus.data)) ? resBus.data : [];
        const found = listaP.find(x => parseInt(x.idProveedor, 10) === idSel);
        if (found) aplicarProveedorCtaCteSeleccionado(found);
      });
      return;
    }
    aplicarProveedorCtaCteSeleccionado({
      idProveedor: parseInt(p.idProveedor || idSel, 10) || idSel,
      nombre: p.nombre,
      ctaCte: p.ctaCte,
      saldoCtaCte: p.saldo != null ? p.saldo : p.saldoCtaCte
    });
  });
}

function aplicarProveedorCtaCteSeleccionado(p) {
  proveedorCtaCteSeleccionado = p;
  const id = parseInt(p.idProveedor || 0, 10) || 0;
  const saldoInfo = textoSaldoProveedor(p.saldoCtaCte);
  const box = document.getElementById('ctaprov-seleccionado');
  const btnVer = document.getElementById('btn-ver-ctaprov-mov');
  if (box) {
    box.style.display = 'block';
    box.innerHTML = `
      <div style="display:flex;justify-content:space-between;align-items:center;">
        <div>
          <strong>${escapeHtmlTicket(String(p.nombre || 'Proveedor'))}</strong>
          <span style="font-size:11px;color:var(--cj-muted);margin-left:6px;">ID #${id}</span>
        </div>
        <div style="color:${saldoInfo.color};font-weight:700;">${saldoInfo.txt}</div>
      </div>`;
  }
  const inp = document.getElementById('inp-ctaprov-buscar');
  if (inp) inp.value = String(p.nombre || '');
  if (btnVer) btnVer.style.display = '';
  const saldo = parseFloat(p.saldoCtaCte || 0) || 0;
  if (saldo < -0.009) {
    const saldoPos = Math.abs(saldo);
    document.getElementById('inp-mov-monto').value = saldoPos.toFixed(2);
    let tieneMontos = false;
    Object.keys(movMontosPago || {}).forEach(k => {
      if (!k.startsWith('ref_') && !k.startsWith('sub_') && parseFloat(movMontosPago[k] || 0) > 0) tieneMontos = true;
    });
    if (!tieneMontos && movPagosFilas.length > 0) {
      const filaEf = movPagosFilas.find(f => f.codigo === 'efectivo') || movPagosFilas[0];
      if (filaEf) {
        movMontosPago[filaEf.rowId] = saldoPos;
        renderMovPagoInputs();
      }
    }
  }
  actualizarMovPagoResumen();
}

function abrirConsultaCtaCteProveedorDesdeMov() {
  const id = proveedorCtaCteSeleccionado ? (parseInt(proveedorCtaCteSeleccionado.idProveedor || 0, 10) || 0) : 0;
  abrirConsultaCtaCte('proveedores', id);
}

async function registrarPagoProveedorCaja(pagos, descripcion) {
  if (!proveedorCtaCteSeleccionado) {
    swalCj({ icon: 'warning', title: 'Seleccioná un proveedor' });
    return;
  }
  let payloadPagos = [];
  let montoTotalPago = 0;
  if (Array.isArray(pagos)) {
    payloadPagos = pagos;
    montoTotalPago = pagos.reduce((sum, p) => sum + (parseFloat(p.monto) || 0), 0);
  } else {
    const monto = parseFloat(arguments[0]) || 0;
    const idMetodo = parseInt(arguments[1]) || 0;
    const desc = arguments[2] || '';
    const subtransferencias = arguments[3] || [];
    descripcion = desc;
    montoTotalPago = monto;
    payloadPagos = [{
      id_metodo_pago: idMetodo,
      monto: monto,
      referencia: '',
      subtransferencias: subtransferencias
    }];
  }

  if (montoTotalPago <= 0) {
    swalCj({ icon: 'warning', title: 'Ingresá un monto válido' });
    return;
  }

  const res = await api('pago_proveedor_cajero', {
    id_turno_caja: turnoActual.id_turno_caja,
    id_cajero: CAJERO_ACTUAL.id,
    nombre_cajero: CAJERO_ACTUAL.nombre || '',
    id_proveedor: parseInt(proveedorCtaCteSeleccionado.idProveedor, 10) || 0,
    descripcion,
    pagos: payloadPagos
  }, 'POST');
  if (!res.success) {
    swalCj({ icon: 'error', title: res.error || 'No se pudo registrar el pago' });
    return;
  }
  cerrarModalMovimiento();
  const d = res.data || {};
  if (!d.pagos && payloadPagos.length) {
    d.pagos = payloadPagos;
  }
  const cantMetodos = (d.pagos && d.pagos.length) ? d.pagos.length : 1;
  const metodosHint = cantMetodos > 1 ? ` (${cantMetodos} medios de pago)` : '';
  const imprimir = await swalCj({
    icon: 'success',
    title: 'Pago a proveedor registrado' + metodosHint,
    html: `$${fmt(d.monto || montoTotalPago)} pagado a <strong>${escapeHtmlTicket(d.nombre_proveedor || 'proveedor')}</strong>.<br>Saldo anterior: $${fmt(d.saldo_anterior || 0)} → Nuevo: $${fmt(d.saldo_nuevo || 0)}`,
    showCancelButton: true,
    confirmButtonText: 'Imprimir ticket 80mm',
    cancelButtonText: 'Cerrar'
  });
  await cargarEstadoTurno();
  if (imprimir.isConfirmed) {
    imprimirTicketPagoProveedor(d);
  }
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

    // Usar efectivo_esperado que ya descuenta tiradas confirmadas
    const efConFondo = parseFloat(t.efectivo_esperado ?? 0);
    document.getElementById('inp-efectivo-contado').value = efConFondo.toFixed(2);

    let html = '<div style="margin-bottom:10px">';
    html += '<div style="font-size:11px;color:var(--cj-muted);margin-bottom:8px;text-transform:uppercase;letter-spacing:1px;">Totales del turno</div>';
    (totalesDesgloseCaja(t.totales_por_metodo, t.notas_credito_turno) || []).forEach(m => {
        const ncMet = parseFloat(m.notas_credito || 0) || 0;
        html += `<div class="arqueo-metodo">
                   <span><span class="am-color" style="background:${m.color_hex||'#667EEA'}"></span>${m.nombre}${ncMet > 0.001 ? ' (-NC $' + fmt(ncMet) + ')' : ''}</span>
                   <span>$${fmt(m.total)}</span>
                 </div>`;
    });
    const ncTurno = parseFloat(t.notas_credito_turno || 0) || 0;
    if (ncTurno > 0.001) {
      html += `<div class="arqueo-metodo"><span>Notas de crédito</span><strong>-$${fmt(ncTurno)}</strong></div>`;
    }
    const ajuste = t.ajuste_efectivo_movimientos || {};
    html += '<div style="font-size:11px;color:var(--cj-muted);margin-top:8px;margin-bottom:4px;text-transform:uppercase;letter-spacing:1px;">Movimientos efectivo confirmados</div>';
    html += `<div class="arqueo-metodo"><span>Ingresos manuales</span><span>+$${fmt(ajuste.ingresos_efectivo || 0)}</span></div>`;
    html += `<div class="arqueo-metodo"><span>Egresos manuales</span><span>-$${fmt(ajuste.egresos_efectivo || 0)}</span></div>`;
    html += `<div class="arqueo-metodo"><span>Tiradas buzón</span><span>-$${fmt(ajuste.tiradas_efectivo || 0)}</span></div>`;
    html += `<div class="arqueo-metodo"><span>Ajuste neto</span><strong>${(parseFloat(ajuste.neto || 0) >= 0 ? '+' : '')}$${fmt(ajuste.neto || 0)}</strong></div>`;

    const porVendedor = Array.isArray(t.totales_por_vendedor) ? t.totales_por_vendedor : [];
    html += '<div style="font-size:11px;color:var(--cj-muted);margin-top:10px;margin-bottom:6px;text-transform:uppercase;letter-spacing:1px;">Arqueo por vendedor</div>';
    if (porVendedor.length) {
      html += '<div style="max-height:180px;overflow:auto;border:1px solid var(--cj-border);border-radius:8px;padding:6px 8px;">';
      porVendedor.forEach(v => {
        const cod = String(v.codigo_vendedor || '').trim();
        const nom = String(v.vendedor || 'Sin vendedor');
        const ventas = parseInt(v.ventas || 0) || 0;
        html += `<div class="arqueo-metodo" style="padding:4px 0;">
          <span>${cod ? '[' + cod + '] ' : ''}${nom} · ${ventas} venta(s)</span>
          <strong>$${fmt(v.total || 0)}</strong>
        </div>`;
      });
      html += '</div>';
    } else {
      html += '<div style="font-size:12px;color:var(--cj-muted);margin-bottom:6px;">Sin ventas cobradas para agrupar por vendedor.</div>';
    }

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
    const efSistema  = parseFloat(datosArqueo.efectivo_esperado ?? 0);
    const contado    = parseFloat(document.getElementById('inp-efectivo-contado').value) || 0;
    const dif        = contado - efSistema;
    const box        = document.getElementById('diferencia-box');
    const cls        = dif > 0 ? 'diferencia-pos' : dif < 0 ? 'diferencia-neg' : 'diferencia-zero';
    box.innerHTML    = `Diferencia: <span class="${cls}">${dif >= 0 ? '+' : ''}$${fmt(dif)}</span>`;
}

function imprimirTicketCierre80mm(d) {
    // Genera el ticket de cierre a partir de los datos del API (response de cerrar_turno)
    const efSistema  = parseFloat(d.efectivo_sistema ?? 0);
    const efContado  = parseFloat(d.efectivo_contado ?? 0);
    const dif        = parseFloat(d.diferencia ?? 0);
    const aj         = d.ajuste_efectivo_movimientos || {};
    const now        = new Date();
    const fechaHora  = now.toLocaleString('es-AR');

    const aperturaFmt = d.opened_at
        ? new Date(d.opened_at.replace(' ', 'T')).toLocaleString('es-AR')
        : '-';
    const cierreFmt = d.closed_at
        ? new Date(d.closed_at.replace(' ', 'T')).toLocaleString('es-AR')
        : fechaHora;

    const totalesMetodoHtml = (d.totales_por_metodo || []).map(function (m) {
        const ncMet = parseFloat(m.notas_credito || 0) || 0;
        return `<div class="row"><span>${escapeHtmlTicket(String(m.nombre || ''))}${ncMet > 0.001 ? ' (-NC)' : ''}</span><span>$${fmt(m.total || 0)}</span></div>`;
    }).join('') || '<div class="muted">Sin cobros</div>';
    const ncTurnoTxt = (parseFloat(d.notas_credito_turno || 0) || 0) > 0.001
      ? `<div class="row"><span>Notas de crédito</span><span>-$${fmt(d.notas_credito_turno)}</span></div>`
      : '';

    const vendedoresHtml = (d.totales_por_vendedor || []).map(function (v) {
        const cod = String(v.codigo_vendedor || '').trim();
        const nom = escapeHtmlTicket(String(v.vendedor || 'Sin vendedor'));
        const ventas = parseInt(v.ventas || 0) || 0;
        return `<div class="row"><span>${cod ? '[' + cod + '] ' : ''}${nom} (${ventas})</span><span>$${fmt(v.total || 0)}</span></div>`;
    }).join('') || '';

    const movHtml = (() => {
        let h = '';
        if (parseFloat(aj.ingresos_efectivo || 0) > 0) h += `<div class="row"><span>Ingresos manual</span><span>+$${fmt(aj.ingresos_efectivo)}</span></div>`;
        if (parseFloat(aj.egresos_efectivo || 0) > 0)  h += `<div class="row"><span>Egresos manual</span><span>-$${fmt(aj.egresos_efectivo)}</span></div>`;
        if (parseFloat(aj.tiradas_efectivo || 0) > 0)  h += `<div class="row"><span>Tiradas buzón</span><span>-$${fmt(aj.tiradas_efectivo)}</span></div>`;
        return h || '<div class="muted">Sin movimientos</div>';
    })();

    const difSign = dif >= 0 ? '+' : '';
    const html = `<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <title>Cierre de Turno #${d.id_turno_caja}</title>
  <style>
    @page { size: 80mm auto; margin: 0; }
    html,body { margin:0;padding:0;width:80mm;font-family:'Courier New',monospace;font-size:13px;line-height:1.3;background:#fff; }
    * { color:#000!important; }
    .wrap { width:78mm;padding:1mm; }
    .center { text-align:center; }
    .bold { font-weight:700; }
    .section { font-weight:700;font-size:13px;margin:2mm 0 1mm;text-transform:uppercase;letter-spacing:.5px; }
    .row { display:flex;justify-content:space-between;align-items:flex-start;gap:4px;margin:.5mm 0; }
    .row > span:first-child { max-width:52mm;word-break:break-word; }
    .row > span:last-child { text-align:right;white-space:nowrap; }
    .sep { border-top:1px dashed #000;margin:1.5mm 0; }
    .muted { font-size:12px;margin:.5mm 0; }
    .big { font-size:15px;font-weight:800; }
    .footer { text-align:center;font-size:11px;margin-top:2mm; }
  </style>
</head>
<body>
<div class="wrap">
  <div class="center big">CIERRE DE TURNO</div>
  <div class="sep"></div>
  <div class="row"><span>Cajero</span><span>${escapeHtmlTicket(String(d.nombre_cajero || CAJERO_ACTUAL.nombre || ''))}</span></div>
  <div class="row"><span>Turno #</span><span>${d.id_turno_caja}</span></div>
  <div class="row"><span>Apertura</span><span>${aperturaFmt}</span></div>
  <div class="row"><span>Cierre</span><span>${cierreFmt}</span></div>
  <div class="sep"></div>
  <div class="section">Ventas por método</div>
  ${totalesMetodoHtml}
  ${ncTurnoTxt}
  <div class="row bold"><span>Total cobrado</span><span>$${fmt(d.gran_total || 0)}</span></div>
  ${vendedoresHtml ? `<div class="sep"></div><div class="section">Por vendedor</div>${vendedoresHtml}` : ''}
  <div class="sep"></div>
  <div class="section">Efectivo</div>
  <div class="row"><span>Fondo inicial</span><span>$${fmt(d.fondo_inicial || 0)}</span></div>
  ${movHtml}
  <div class="row"><span>Ajuste neto</span><span>${parseFloat(aj.neto || 0) >= 0 ? '+' : ''}$${fmt(aj.neto || 0)}</span></div>
  <div class="sep"></div>
  <div class="row bold"><span>Esperado en caja</span><span>$${fmt(efSistema)}</span></div>
  <div class="row bold"><span>Contado físico</span><span>$${fmt(efContado)}</span></div>
  <div class="row big"><span>Diferencia</span><span>${difSign}$${fmt(dif)}</span></div>
  <div class="sep"></div>
  <div class="footer">Generado: ${fechaHora}</div>
</div>
</body>
</html>`;

    const w = window.open('', '_blank', 'width=420,height=760');
    if (!w) {
        swalCj({ icon: 'warning', title: 'No se pudo abrir impresión', text: 'Habilitá popups para imprimir el cierre.' });
        return;
    }
    w.document.open();
    w.document.write(html);
    w.document.close();
    setTimeout(function () {
        try { w.focus(); w.print(); } catch (e) {}
    }, 200);
}

function imprimirCierre() {
    if (!datosArqueo) {
        alert('No hay datos para imprimir');
        return;
    }

    const t = datosArqueo;
    const efConFondo = parseFloat(t.efectivo_esperado ?? 0);
    const contado = parseFloat(document.getElementById('inp-efectivo-contado').value) || 0;
    const dif = contado - efConFondo;
    const now = new Date();
    const fechaHora = now.toLocaleDateString('es-AR') + ' ' + now.toLocaleTimeString('es-AR');

    const totalesMetodoHtml = (t.totales_por_metodo || []).map(function (m) {
      const ncMet = parseFloat(m.notas_credito || 0) || 0;
      return `<div class="row"><span>${String(m.nombre || '').slice(0, 20)}${ncMet > 0.001 ? ' (-NC)' : ''}</span><span>$${fmt(m.total || 0)}</span></div>`;
    }).join('');

    const movimientosHtml = (() => {
      const aj = t.ajuste_efectivo_movimientos || {};
      let html = '';
      if (parseFloat(aj.ingresos_efectivo || 0) > 0) html += `<div class="row"><span>Ingresos</span><span>+$${fmt(aj.ingresos_efectivo || 0)}</span></div>`;
      if (parseFloat(aj.egresos_efectivo || 0) > 0) html += `<div class="row"><span>Egresos</span><span>-$${fmt(aj.egresos_efectivo || 0)}</span></div>`;
      if (parseFloat(aj.tiradas_efectivo || 0) > 0) html += `<div class="row"><span>Tiradas</span><span>-$${fmt(aj.tiradas_efectivo || 0)}</span></div>`;
      if (html) return html;
      return '<div class="muted">Sin movimientos</div>';
    })();

    // Construir contenido del recibo 80mm en formato compacto
    const ticketHtml = `
    <div id="ticket-cierre">
      <div class="center strong">CIERRE DE TURNO</div>
      <div class="line"></div>
      <div class="row"><span>Cajero</span><span>${CAJERO_ACTUAL.nombre || 'Cajero'}</span></div>
      <div class="row"><span>Turno</span><span>#${t.id_turno_caja}</span></div>
      <div class="row"><span>Fecha</span><span>${fechaHora}</span></div>

      <div class="line"></div>
      <div class="section">VENTAS POR METODO</div>
      ${totalesMetodoHtml || '<div class="muted">Sin cobros</div>'}
      ${(parseFloat(t.notas_credito_turno || 0) || 0) > 0.001 ? `<div class="row"><span>Notas de crédito</span><span>-$${fmt(t.notas_credito_turno)}</span></div>` : ''}

      <div class="line"></div>
      <div class="section">MOVIMIENTOS EFECTIVO</div>
      ${movimientosHtml}

      <div class="line"></div>
      <div class="section">RESUMEN</div>
      <div class="row"><span>Fondo inicial</span><span>$${fmt(t.fondo_inicial || 0)}</span></div>
      <div class="row"><span>Total cobrado</span><span>$${fmt(t.gran_total || 0)}</span></div>
      <div class="row"><span>Ajuste neto</span><span>${parseFloat(t.ajuste_efectivo_movimientos?.neto || 0) >= 0 ? '+' : ''}$${fmt(t.ajuste_efectivo_movimientos?.neto || 0)}</span></div>
      <div class="row strong"><span>Efectivo esperado</span><span>$${fmt(efConFondo)}</span></div>
      <div class="row strong"><span>Efectivo contado</span><span>$${fmt(contado)}</span></div>
      <div class="row strong"><span>Diferencia</span><span>${dif >= 0 ? '+' : ''}$${fmt(dif)}</span></div>

      <div class="line"></div>
      <div class="footer">Copia de cierre electronico</div>
      <div class="footer">${now.toLocaleString('es-AR')}</div>
    </div>
    `;

    // Imprimir
    const printWindow = window.open('', '_blank');
      if (!printWindow) {
        swalCj({ icon: 'warning', title: 'No se pudo abrir impresión', text: 'Habilitá popups para imprimir el cierre.' });
        return;
      }

    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Cierre de Turno</title>
            <style>
              @page { size: 80mm auto; margin: 0; }
                @media print {
                body { margin: 0; padding: 0; }
                    * { margin: 0; padding: 0; }
                }
                body {
                    width: 80mm;
                    margin: 0;
                padding: 1mm;
                    font-family: 'Courier New', monospace;
                font-size: 13px;
                line-height: 1.3;
                    background: #fff;
                }
              #ticket-cierre { width: 78mm; color: #000; }
              .center { text-align: center; }
              .strong { font-weight: 700; }
              .section { font-weight: 700; margin: 1.6mm 0 1mm; font-size: 14px; }
              .row {
                display: flex;
                justify-content: space-between;
                align-items: flex-start;
                gap: 6px;
                margin: 0.7mm 0;
              }
              .row > span:first-child { max-width: 50mm; }
              .row > span:last-child { text-align: right; white-space: nowrap; }
              .line { border-top: 1px dashed #000; margin: 1.4mm 0; }
              .muted { color: #333; margin: 0.8mm 0; }
              .footer { text-align: center; font-size: 11px; color: #333; margin-top: 1mm; }
            </style>
        </head>
        <body>
              ${ticketHtml}
        </body>
        </html>
    `);
    printWindow.document.close();
    
    // Esperar a que cargue y luego imprimir
    setTimeout(() => {
      printWindow.focus();
        printWindow.print();
        // Cerrar después de imprimir (opcional)
        setTimeout(() => printWindow.close(), 500);
    }, 250);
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
        let metHtml = (d.totales_por_metodo || []).map(m => {
            const ncMet = parseFloat(m.notas_credito || 0) || 0;
            return `<tr><td>${m.nombre}${ncMet > 0.001 ? ' (-NC $' + fmt(ncMet) + ')' : ''}</td><td style="text-align:right;font-weight:700">$${fmt(m.total)}</td></tr>`;
        }).join('');
        const vendHtml = (d.totales_por_vendedor || []).map(v => {
          const cod = String(v.codigo_vendedor || '').trim();
          const nom = String(v.vendedor || 'Sin vendedor');
          const ventas = parseInt(v.ventas || 0) || 0;
          return `<tr><td>${cod ? '[' + cod + '] ' : ''}${nom} (${ventas})</td><td style="text-align:right;font-weight:700">$${fmt(v.total || 0)}</td></tr>`;
        }).join('');
        const aj = d.ajuste_efectivo_movimientos || {};
        const resultado = await swalCj({
            title: 'Turno cerrado',
            icon: 'success',
            html: `<table style="width:100%;font-size:13px;margin-bottom:10px">${metHtml}
                     <tr style="border-top:2px solid #2e3347"><td><strong>Total</strong></td><td style="text-align:right;font-weight:800">$${fmt(d.gran_total)}</td></tr>
                   </table>
               <div style="font-size:11px;color:#8b95a8;margin:8px 0 4px;text-transform:uppercase;letter-spacing:1px;">Arqueo por vendedor</div>
               <table style="width:100%;font-size:12px;margin-bottom:10px">${vendHtml || '<tr><td colspan="2" style="color:#8b95a8;">Sin datos por vendedor</td></tr>'}</table>
               <div style="font-size:12px;color:#cbd5e1;margin-bottom:6px;">Ajuste efectivo: +$${fmt(aj.ingresos_efectivo || 0)} - $${fmt(aj.egresos_efectivo || 0)} - $${fmt(aj.tiradas_efectivo || 0)} = <strong>${(parseFloat(aj.neto || 0) >= 0 ? '+' : '')}$${fmt(aj.neto || 0)}</strong></div>
                   <div style="font-size:13px">Diferencia: <strong class="${difClass}">${d.diferencia >= 0 ? '+' : ''}$${fmt(d.diferencia)}</strong></div>`,
            showCancelButton: true,
            confirmButtonText: '<i class="fas fa-print"></i> Imprimir ticket 80mm',
            cancelButtonText: 'Cerrar',
        });
        if (resultado.isConfirmed) {
            imprimirTicketCierre80mm(d);
        }
    } else {
        swalCj({ icon: 'error', title: res.error || 'Error al cerrar turno' });
    }
}

// ── Ventas pendientes ─────────────────────────────────────────
async function cargarVentas() {
    const res = await api('ventas_pendientes', { solo_hoy: 0 });
    if (!res.success) return;
    ventasPendientes = res.data;
    if (ventaSeleccionada && ventaSeleccionada.venta_id) {
      const snapshotActualizado = ventasPendientes.find(function (venta) {
        return String(venta && venta.venta_id ? venta.venta_id : '') === String(ventaSeleccionada.venta_id || '');
      });
      if (snapshotActualizado) {
        ventaSeleccionada = { ...ventaSeleccionada, ...snapshotActualizado };
        renderCobro();
      }
    }
    renderVentas();
}

/* ═══════════════════════════════════════════════════════
   NUEVO LOTE MANUAL / EDITAR LOTE — cajero
   ═══════════════════════════════════════════════════════ */
let _nlFilas = [];
let _nlProductoSeleccionado = null;  // { idProducto, nombre, precioCosto }
let _nlEditLoteId = 0;

function extraerListaDesdeRespuesta(res, claves = []) {
  if (!res || !res.success) return [];
  if (Array.isArray(res.data)) return res.data;
  if (res.data && typeof res.data === 'object') {
    for (const clave of claves) {
      if (Array.isArray(res.data[clave])) return res.data[clave];
    }
    const values = Object.values(res.data);
    for (const v of values) {
      if (Array.isArray(v) && v.length && typeof v[0] === 'object') return v;
    }
  }
  return [];
}

async function _nlCargarProveedores(idSeleccionar = 0) {
  const sel = document.getElementById('nlProveedor');
  if (!sel) return;
  if (!sel.dataset.listenerInstalled) {
    sel.dataset.listenerInstalled = '1';
    sel.addEventListener('change', async function () {
      const idNuevoProv = parseInt(sel.value || 0, 10) || 0;
      if (_nlEditLoteId > 0 && idNuevoProv > 0) {
        try {
          const detProv = await obtenerDetalleLoteIngreso(_nlEditLoteId, idNuevoProv);
          if (detProv && Array.isArray(detProv.items)) {
            const mapPrecios = {};
            detProv.items.forEach(function (it) {
              const idIt = parseInt(it.idItem || 0, 10);
              const precio = parseFloat(it.precioCostoResuelto || it.precioCosto || 0) || 0;
              if (idIt > 0) mapPrecios[idIt] = precio;
            });
            _nlFilas.forEach(function (f) {
              if (f.idItem && mapPrecios[f.idItem] !== undefined) {
                f.precio = mapPrecios[f.idItem];
              }
            });
            _nlRenderFilas();
          }
        } catch (e) {
          console.error('Error al actualizar precios de prestador en modal:', e);
        }
      }
    });
  }
  try {
    const [provResLegacy, provResBuscar] = await Promise.all([
      api('proveedores'),
      api('buscar_proveedores', { query: '', limit: 500 })
    ]);
    const lista = [
      ...extraerListaDesdeRespuesta(provResLegacy, ['proveedores']),
      ...extraerListaDesdeRespuesta(provResBuscar, ['proveedores']),
    ];
    const vistos = new Set();
    const unicos = [];
    lista.forEach(p => {
      const id = parseInt(p.idProveedor || p.id || 0, 10) || 0;
      if (!id || vistos.has(id)) return;
      vistos.add(id);
      unicos.push(p);
    });
    unicos.sort((a, b) => String(a.nombre || a.razonSocial || '').localeCompare(String(b.nombre || b.razonSocial || '')));
    
    sel.innerHTML = '<option value="0">-- Sin prestador asignado --</option>' + unicos.map(p => {
      const id = parseInt(p.idProveedor || p.id || 0, 10);
      const nom = String(p.nombre || p.razonSocial || p.razon_social || ('Proveedor #' + id));
      const isSel = (id === parseInt(idSeleccionar || 0, 10)) ? 'selected' : '';
      return `<option value="${id}" ${isSel}>${escapeHtmlTicket(nom)}</option>`;
    }).join('');
  } catch (e) {
    console.error('Error cargando proveedores para modal lote:', e);
  }
}

async function abrirModalNuevoLoteCajero() {
  _nlEditLoteId = 0;
  _nlFilas = [];
  _nlProductoSeleccionado = null;
  _nlRenderFilas();
  const titulo = document.getElementById('nlTitulo');
  const subtitulo = document.getElementById('nlSubtitulo');
  const boton = document.getElementById('nlBtnCrear');
  const wrapReabrir = document.getElementById('nlBtnReabrirWrap');
  if (titulo) titulo.innerHTML = '➕ Nuevo lote manual';
  if (subtitulo) subtitulo.textContent = '1. Seleccioná Artículo (Enter) → 2. Ingresá KG/UN (Enter) → 3. Botón + Agregar (Enter) · Volver con flechas ← / ↑ · (Ctrl+Enter para Crear)';
  if (boton) boton.textContent = 'Crear lote';
  if (wrapReabrir) wrapReabrir.style.display = 'none';
  document.getElementById('nlBuscarProd').value = '';
  document.getElementById('nlDropdown').style.display = 'none';
  document.getElementById('nlPeso').value = '';
  const costoInfo = document.getElementById('nlCostoInfo');
  if (costoInfo) costoInfo.textContent = 'Costo: $—';
  await _nlCargarProveedores(0);
  document.getElementById('modalNuevoLote').classList.add('open');
  setTimeout(() => document.getElementById('nlBuscarProd').focus(), 80);
}

async function cerrarModalNuevoLoteCajero() {
  document.getElementById('modalNuevoLote').classList.remove('open');
  document.getElementById('nlDropdown').style.display = 'none';
  _nlEditLoteId = 0;
}

async function editarLoteIngreso(idLote) {
  try {
    idLote = parseInt(idLote || 0, 10) || 0;
    if (!idLote) return;

    const loteCard = Array.isArray(lotesIngresoPendientes) ? lotesIngresoPendientes.find(function (item) {
      return (parseInt(item.idLote || item.id_lote || 0, 10) || 0) === idLote;
    }) : null;
    if (loteCard && reservaTomadaPorOtro(loteCard)) {
      await swalCj({ icon: 'warning', title: 'Lote tomado', text: `Ese lote ya lo está procesando ${loteCard.reservado_por_cajero_nombre || 'otro cajero'}.` });
      await cargarLotesIngresoPendientes();
      return;
    }

    const idProvLoteCard = parseInt((loteCard && (loteCard.idProveedor || loteCard.id_proveedor)) || 0, 10) || 0;
    const detalleData = await obtenerDetalleLoteIngreso(idLote, idProvLoteCard);
    if (!detalleData || !detalleData.lote) {
      await swalCj({ icon: 'error', title: 'No se pudo cargar el lote' });
      return;
    }

    _nlEditLoteId = idLote;
    _loteHighlightId = idLote;
    renderLotesIngreso();
    renderHistorialLotesIngreso();
    _nlProductoSeleccionado = null;
    const idProvActual = parseInt((detalleData.lote && detalleData.lote.idProveedor) || idProvLoteCard || 0, 10) || 0;
    await _nlCargarProveedores(idProvActual);
    const selProv = document.getElementById('nlProveedor');
    if (selProv) selProv.value = String(idProvActual);

    _nlFilas = (detalleData.items || []).map(function(it) {
      const pesoKg = parseFloat(it.peso_kg || it.pesoKg || 0) || 0;
      const cantBalanza = parseFloat(it.cantidad || 0) || 0;
      const cantCorr = it.cantidadCorreccion != null && it.cantidadCorreccion !== ''
        ? parseFloat(it.cantidadCorreccion)
        : (pesoKg > 0 ? pesoKg : cantBalanza);
      const precio = parseFloat(it.precioCostoResuelto || it.precioCosto || it.precio_costo || 0) || 0;
      return {
        idItem: parseInt(it.idItem || it.id_item || 0, 10) || 0,
        idProducto: parseInt(it.idProducto || it.id_producto || 0, 10) || 0,
        nombre: String(it.nombreProducto || it.nombre_producto || ''),
        codigo: String(it.codigoProducto || it.codigo_producto || ''),
        peso: cantCorr > 0 ? cantCorr : (pesoKg > 0 ? pesoKg : cantBalanza),
        pesoBalanza: pesoKg > 0 ? pesoKg : cantBalanza,
        precio: precio,
        es_manual: parseInt(it.es_manual || (it.origen_peso === 'manual' ? 1 : 0), 10) === 1 ? 1 : 0,
        origen_peso: String(it.origen_peso || (it.es_manual ? 'manual' : 'balanza'))
      };
    });

    const titulo = document.getElementById('nlTitulo');
    const subtitulo = document.getElementById('nlSubtitulo');
    const boton = document.getElementById('nlBtnCrear');
    const wrapReabrir = document.getElementById('nlBtnReabrirWrap');
    if (titulo) titulo.innerHTML = `✏️ Editar Lote <span style="color:#0284c7;">#${idLote}</span>`;
    if (subtitulo) subtitulo.textContent = 'Modificá artículos, corregí KG/UN, agregá (+) o eliminá (✕) líneas y seleccioná el Prestador.';
    if (boton) boton.textContent = '💾 Guardar cambios';
    if (wrapReabrir) wrapReabrir.style.display = 'block';

    const buscarInput = document.getElementById('nlBuscarProd');
    if (buscarInput) buscarInput.value = '';
    const dropDown = document.getElementById('nlDropdown');
    if (dropDown) dropDown.style.display = 'none';
    const pesoInput = document.getElementById('nlPeso');
    if (pesoInput) pesoInput.value = '';
    const costoInfo = document.getElementById('nlCostoInfo');
    if (costoInfo) costoInfo.textContent = 'Costo: $—';

    _nlRenderFilas();
    const modalEl = document.getElementById('modalNuevoLote');
    if (modalEl) modalEl.classList.add('open');
    setTimeout(() => document.getElementById('nlBuscarProd')?.focus(), 80);
  } catch (err) {
    console.error('Error en editarLoteIngreso:', err);
    await swalCj({ icon: 'error', title: 'Error al abrir edición de lote', text: err?.message || String(err) });
  }
}

async function _nlReabrirLoteParaBalanza() {
  if (!_nlEditLoteId) return;
  const idLote = _nlEditLoteId;
  const conf = await swalCj({
    title: `¿Reabrir Lote #${idLote}?`,
    html: `<div style="font-size:13px;color:#fca5a5;">El lote volverá a estado <strong>abierto</strong> para poder seguir pesando o modificando artículos desde la balanza / tablet / cocina.<br><br>Desaparecerá de pendientes del cajero hasta que lo vuelvan a cerrar.</div>`,
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Sí, reabrir lote',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#d97706'
  });
  if (!conf.isConfirmed) return;
  const resR = await api('ingreso_lote_reabrir', { idLote }, 'POST');
  if (!resR || !resR.success) {
    await swalCj({ icon: 'error', title: resR?.error || 'No se pudo reabrir el lote' });
    return;
  }
  cerrarModalNuevoLoteCajero();
  await swalCj({ icon: 'success', title: `Lote #${idLote} reabierto`, text: 'Ahora está disponible en la balanza/tablet para seguir pesando.', timer: 2000, showConfirmButton: false });
  await cargarLotesIngresoPendientes();
}

let _nlSelectedIndex = 0;

function _nlHighlightDropdownItem(index) {
  const dd = document.getElementById('nlDropdown');
  if (!dd || dd.style.display === 'none') return;
  const items = dd.querySelectorAll('.nl-dd-item, #nlOpcionLibre');
  if (!items.length) return;

  if (index < 0) index = 0;
  if (index >= items.length) index = items.length - 1;
  _nlSelectedIndex = index;

  items.forEach((item, i) => {
    if (i === _nlSelectedIndex) {
      item.classList.add('active');
      item.style.backgroundColor = '#dbeafe';
      item.style.color = '#1e40af';
      item.scrollIntoView({ block: 'nearest' });
    } else {
      item.classList.remove('active');
      item.style.backgroundColor = '';
      item.style.color = '';
    }
  });
}

async function _nlBuscarProductos(q) {
  const dd = document.getElementById('nlDropdown');
  dd.innerHTML = '<div style="padding:8px 12px;font-size:12px;color:#94a3b8;">Buscando...</div>';
  dd.style.display = 'block';
  try {
    const idProvModal = parseInt(document.getElementById('nlProveedor')?.value || 0, 10) || 0;
    const pParams = { query: q, limit: 30 };
    if (idProvModal > 0) pParams.id_proveedor = idProvModal;
    const res = await api('buscar_productos', pParams);
    const lista = res.success ? (Array.isArray(res.data) ? res.data : []) : [];
    if (!lista.length) {
      // Permitir nombre libre
      dd.innerHTML = '<div class="nl-dd-item active" style="padding:8px 12px;font-size:12px;color:#475569;cursor:pointer;border-bottom:1px solid #f1f5f9;" onclick="_nlUsarNombreLibre()" id="nlOpcionLibre">' +
        '✏️ Usar "<strong>' + q.replace(/</g,'&lt;') + '</strong>" como nombre libre</div>';
      _nlSelectedIndex = 0;
      _nlHighlightDropdownItem(0);
      return;
    }
    dd.innerHTML = '<div class="nl-dd-item" style="padding:8px 12px;font-size:12px;color:#475569;cursor:pointer;border-bottom:1px solid #f1f5f9;" onclick="_nlUsarNombreLibre()" id="nlOpcionLibre">' +
        '✏️ Usar "<strong>' + q.replace(/</g,'&lt;') + '</strong>" como nombre libre</div>' +
      lista.map(function(p) {
        const nombre  = String(p.nombre || '');
        const codigo  = String(p.codigo || '');
        const costo   = parseFloat(p.precioCosto || 0);
        const unidad  = String(p.unidad || 'KG');
        const stock   = parseFloat(p.stock || 0);
        return '<div class="nl-dd-item" style="padding:7px 12px;cursor:pointer;font-size:13px;border-bottom:1px solid #f1f5f9;" ' +
          'onmousedown="event.preventDefault();" ' +
          'onclick="_nlSeleccionarProducto(' + p.idProducto + ',\'' + nombre.replace(/'/g,"\\'") + '\',' + costo + ')">' +
          '<span style="font-weight:600;">' + nombre + '</span>' +
          '<span style="font-size:11px;color:#94a3b8;margin-left:6px;">[' + codigo + '] ' + unidad + '</span>' +
          (costo > 0 ? '<span style="font-size:11px;color:#16a34a;margin-left:6px;">Costo $' + costo.toFixed(2) + '</span>' : '') +
          '<span style="font-size:11px;color:#64748b;margin-left:6px;">Stock: ' + stock.toFixed(3) + '</span>' +
        '</div>';
      }).join('');
    _nlSelectedIndex = 1;
    _nlHighlightDropdownItem(1);
  } catch(e) {
    dd.innerHTML = '<div style="padding:8px 12px;font-size:12px;color:#ef4444;">Error al buscar productos</div>';
  }
}

let _nlJustSelectedProduct = false;

function _nlEnfocarBuscador(seleccionarTodo = true) {
  const b = document.getElementById('nlBuscarProd');
  if (!b) return;
  try {
    b.focus({ preventScroll: true });
    if (seleccionarTodo && typeof b.select === 'function') b.select();
  } catch (_) {
    b.focus();
  }
  setTimeout(function () {
    if (document.getElementById('modalNuevoLote')?.classList.contains('open')) {
      const b2 = document.getElementById('nlBuscarProd');
      if (b2) {
        try { b2.focus({ preventScroll: true }); } catch (_) { b2.focus(); }
        if (seleccionarTodo && typeof b2.select === 'function') b2.select();
      }
    }
  }, 40);
  setTimeout(function () {
    if (document.getElementById('modalNuevoLote')?.classList.contains('open')) {
      const b3 = document.getElementById('nlBuscarProd');
      if (b3) {
        try { b3.focus({ preventScroll: true }); } catch (_) { b3.focus(); }
        if (seleccionarTodo && typeof b3.select === 'function') b3.select();
      }
    }
  }, 120);
}

function _nlSeleccionarProducto(idProducto, nombre, precioCosto) {
  const pCostoNum = parseFloat(precioCosto || 0) || 0;
  _nlProductoSeleccionado = { idProducto, nombre, precioCosto: pCostoNum };
  _nlJustSelectedProduct = true;
  document.getElementById('nlBuscarProd').value = nombre;
  document.getElementById('nlDropdown').style.display = 'none';
  const costoInfo = document.getElementById('nlCostoInfo');
  if (costoInfo) {
    costoInfo.textContent = 'Costo: $' + (pCostoNum > 0 ? pCostoNum.toFixed(2) : '0.00');
  }
  setTimeout(function () {
    const pesoEl = document.getElementById('nlPeso');
    if (pesoEl) {
      pesoEl.focus();
      if (typeof pesoEl.select === 'function') pesoEl.select();
    }
  }, 50);
  setTimeout(function () { _nlJustSelectedProduct = false; }, 250);
}

function _nlUsarNombreLibre() {
  const q = document.getElementById('nlBuscarProd').value.trim();
  if (!q) return;
  _nlProductoSeleccionado = { idProducto: 0, nombre: q, precioCosto: 0 };
  _nlJustSelectedProduct = true;
  document.getElementById('nlDropdown').style.display = 'none';
  const costoInfo = document.getElementById('nlCostoInfo');
  if (costoInfo) costoInfo.textContent = 'Costo: $0.00';
  setTimeout(function () {
    const pesoEl = document.getElementById('nlPeso');
    if (pesoEl) {
      pesoEl.focus();
      if (typeof pesoEl.select === 'function') pesoEl.select();
    }
  }, 50);
  setTimeout(function () { _nlJustSelectedProduct = false; }, 250);
}

function _nlAgregar() {
  const nombre = (_nlProductoSeleccionado?.nombre || document.getElementById('nlBuscarProd').value).trim();
  const idProducto = _nlProductoSeleccionado?.idProducto || 0;
  const peso = parseFloat(document.getElementById('nlPeso').value) || 0;
  const precio = parseFloat(_nlProductoSeleccionado?.precioCosto || 0) || 0;
  if (!nombre) {
    _nlEnfocarBuscador(true);
    swalCj({ icon:'warning', title:'Buscá o escribí un artículo', timer:1400, showConfirmButton:false });
    return;
  }
  if (peso <= 0) {
    setTimeout(function() {
      const pesoEl = document.getElementById('nlPeso');
      if (pesoEl) {
        pesoEl.focus();
        if (typeof pesoEl.select === 'function') pesoEl.select();
      }
    }, 50);
    swalCj({ icon:'warning', title:'Ingresá un peso / cantidad mayor a 0', timer:1400, showConfirmButton:false });
    return;
  }
  _nlFilas.push({
    idItem: 0,
    idProducto,
    nombre,
    codigo: '',
    peso,
    pesoBalanza: peso,
    precio,
    es_manual: 1,
    origen_peso: 'manual'
  });
  _nlRenderFilas();

  // Recordar el producto anterior para pesajes sucesivos
  _nlProductoSeleccionado = { idProducto, nombre, precioCosto: precio };
  _nlJustSelectedProduct = false;

  const prodInp = document.getElementById('nlBuscarProd');
  if (prodInp) prodInp.value = nombre;
  const dd = document.getElementById('nlDropdown');
  if (dd) dd.style.display = 'none';
  const pesoInp = document.getElementById('nlPeso');
  if (pesoInp) pesoInp.value = '';
  const costoInfo = document.getElementById('nlCostoInfo');
  if (costoInfo) costoInfo.textContent = 'Costo: $' + (precio > 0 ? Number(precio).toFixed(2) : '0.00');

  _nlEnfocarBuscador(true);
}

function _nlEliminar(idx) {
  _nlFilas.splice(idx, 1);
  _nlRenderFilas();
}

function _nlRenderFilas() {
  const cont = document.getElementById('nlItemsList');
  if (!_nlFilas.length) {
    cont.innerHTML = '<div style="color:#94a3b8;font-size:13px;padding:20px;text-align:center;">Sin artículos. Buscá o escribí un producto y hacé clic en <strong>+ Agregar</strong>.</div>';
  } else {
    cont.innerHTML = '<div class="nl-items-list">' +
      _nlFilas.map(function(f, i) {
        const pCostoUnit = parseFloat(f.precio || 0) || 0;
        const pesoVal = (f.peso != null && f.peso !== '') ? f.peso : '';
        return '<div class="nl-item-row" style="display:grid;grid-template-columns:1fr 110px 120px 32px;gap:8px;align-items:center;padding:4px 0;">' +
          '<input type="text" value="' + (f.nombre || '').replace(/"/g,'&quot;') + '" oninput="_nlFilas['+i+'].nombre=this.value" style="font-size:13px;padding:7px 10px;border-radius:6px;border:1px solid #cbd5e1;" title="' + (f.es_manual ? 'Modo: Manual' : 'Modo: Balanza') + '" />' +
          '<input type="number" value="' + pesoVal + '" step="0.001" min="0.001" oninput="_nlFilas['+i+'].peso=parseFloat(this.value)||0;_nlRenderTotal()" style="font-size:13px;text-align:right;padding:7px 8px;border-radius:6px;border:1px solid #cbd5e1;font-weight:700;" />' +
          '<div style="font-size:13px;font-weight:700;color:#0f172a;padding:7px 10px;text-align:right;background:#f8fafc;border:1px solid #cbd5e1;border-radius:6px;" title="Costo unitario oficial del producto">$' + pCostoUnit.toFixed(2) + '</div>' +
          '<button type="button" class="nl-item-del" onclick="_nlEliminar('+i+')" title="Eliminar artículo" style="background:#ef4444;color:#fff;border:none;border-radius:6px;width:30px;height:30px;cursor:pointer;font-weight:800;display:flex;align-items:center;justify-content:center;">✕</button>' +
        '</div>';
      }).join('') +
      '</div>';
  }
  _nlRenderTotal();
}

function _nlRenderTotal() {
  const totalKg = _nlFilas.reduce((s, f) => s + (parseFloat(f.peso)||0), 0);
  const totalCosto = _nlFilas.reduce((s, f) => s + ((parseFloat(f.peso)||0) * (parseFloat(f.precio)||0)), 0);
  const lbl = document.getElementById('nlTotalLabel');
  if (lbl) {
    lbl.textContent = _nlFilas.length
      ? _nlFilas.length + ' artículo(s) · ' + totalKg.toFixed(3).replace('.',',') + ' KG · Costo $' + totalCosto.toFixed(2).replace('.',',')
      : '';
  }
  const btn = document.getElementById('nlBtnCrear');
  if (btn) btn.disabled = _nlFilas.length === 0;
}

async function _nlCrearLote() {
  if (!_nlFilas.length) return;
  const btnCrear = document.getElementById('nlBtnCrear');
  if (btnCrear) btnCrear.disabled = true;

  const idProveedor = parseInt(document.getElementById('nlProveedor')?.value || 0, 10) || 0;

  try {
    if (_nlEditLoteId > 0) {
      const idLote = _nlEditLoteId;
      const itemsPayload = _nlFilas.map(function(f, idx) {
        const pesoNum = parseFloat(f.peso || 0) || 0;
        return {
          idItem: parseInt(f.idItem || 0, 10) || 0,
          idProducto: parseInt(f.idProducto || 0, 10) || 0,
          nombreProducto: String(f.nombre || '').trim(),
          codigoProducto: String(f.codigo || '').trim(),
          cantidad: f.pesoBalanza ? parseFloat(f.pesoBalanza) : pesoNum,
          cantidadCorreccion: pesoNum,
          precioCosto: parseFloat(f.precio || 0) || 0,
          anulado: 0,
          orden: idx + 1,
          es_manual: f.es_manual ? 1 : 0,
          origen_peso: f.origen_peso || (f.es_manual ? 'manual' : 'balanza')
        };
      });

      const res = await api('ingreso_lote_editar_admin', {
        idLote,
        idProveedor: idProveedor > 0 ? idProveedor : null,
        items: itemsPayload
      }, 'POST');

      if (!res || !res.success) {
        await swalCj({ icon: 'error', title: res?.error || 'No se pudieron guardar los cambios del lote' });
        if (btnCrear) btnCrear.disabled = false;
        return;
      }

      cerrarModalNuevoLoteCajero();
      await swalCj({
        icon: 'success',
        title: `Lote #${idLote} actualizado`,
        text: 'Prestador y artículos guardados.',
        timer: 1500,
        showConfirmButton: false
      });
      await cargarLotesIngresoPendientes();
      programarFocoScanner(120, true);
      return;
    }

    // Modo NUEVO LOTE
    const dAbrir = await api('ingreso_lote_abrir', {
      pc_id:          String(CAJERO_ACTUAL.nombre || 'cajero'),
      fuente_sistema: 'manual',
      idUsuario:      CAJERO_ACTUAL.id || 1,
      forzar_nuevo:   true,
    }, 'POST');
    if (!dAbrir || !dAbrir.success) {
      await swalCj({ icon:'error', title: 'No se pudo crear el lote', text: dAbrir?.error || '' });
      if (btnCrear) btnCrear.disabled = false;
      return;
    }
    const idLote = parseInt(dAbrir.data?.lote?.idLote || dAbrir.data?.idLote || dAbrir.data?.id_lote || 0) || 0;
    if (!idLote) {
      await swalCj({ icon:'error', title: 'Error al crear lote', text: 'No se obtuvo un ID válido.' });
      if (btnCrear) btnCrear.disabled = false;
      return;
    }

    for (const fila of _nlFilas) {
      await api('ingreso_lote_agregar_item', {
        idLote,
        idProducto:     fila.idProducto || 0,
        nombreProducto: fila.nombre,
        codigoProducto: fila.codigo || '',
        cantidad:       parseFloat(fila.peso),
        peso_kg:        parseFloat(fila.peso),
        precioCosto:    parseFloat(fila.precio) || 0,
        es_manual:      1,
        origen_peso:    'manual',
      }, 'POST');
    }

    if (idProveedor > 0) {
      await api('ingreso_lote_guardar_correcciones', { idLote, idProveedor }, 'POST');
    }

    const dCerrar = await api('ingreso_lote_cerrar', { idLote }, 'POST');
    if (!dCerrar || !dCerrar.success) {
      await swalCj({ icon:'warning', title: 'Lote creado pero no se pudo cerrar', text: 'Intentá cerrarlo y procesarlo manualmente.' });
      cerrarModalNuevoLoteCajero();
      await cargarLotesIngresoPendientes();
      return;
    }

    // Lote creado y cerrado → pasar directo al modal de procesamiento con proveedor preseleccionado
    cerrarModalNuevoLoteCajero();
    await procesarLoteIngreso(idLote, idProveedor);
  } catch(e) {
    await swalCj({ icon:'error', title: 'Error: ' + e.message });
    if (btnCrear) btnCrear.disabled = false;
  }
}
/* ─────────────────────────────────────────────────────── */

async function cargarLotesIngresoPendientes() {
  const res = await api('ingreso_lotes_pendientes');
  if (!res.success) {
    lotesIngresoPendientes = [];
    renderLotesIngreso();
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
  renderLotesIngreso();
}

let lotesIngresoHistorial = [];

async function cargarHistorialLotesIngreso() {
  const el = document.getElementById('lista-ingresos-historial');
  try {
    const res = await api('ingreso_lotes_historial', { limit: 40 });
    if (!res.success) {
      lotesIngresoHistorial = [];
      renderHistorialLotesIngreso(res.error || 'No se pudo cargar el historial');
      return;
    }
    const data = res.data;
    if (Array.isArray(data)) {
      lotesIngresoHistorial = data;
    } else if (data && Array.isArray(data.lotes)) {
      lotesIngresoHistorial = data.lotes;
    } else {
      lotesIngresoHistorial = [];
    }
    renderHistorialLotesIngreso();
  } catch (e) {
    lotesIngresoHistorial = [];
    if (el) el.innerHTML = '<div class="empty-list" style="padding:8px 0;">Error al cargar historial</div>';
  }
}

function formatearFuenteLote(fuente, pcId) {
  const f = String(fuente || '').trim().toLowerCase();
  const pc = String(pcId || '').trim().toLowerCase();
  if (f === 'cocina' || pc.includes('cocina')) {
    return 'Cocina';
  }
  if (f === 'tablet' || f === 'balmanz_tablet' || pc.includes('tablet')) {
    return 'Tablet';
  }
  if (f === 'mayorista') return 'Mayorista';
  if (f === 'minorista') return 'Minorista';
  if (f === 'manual') return 'Manual';
  return f ? (f.charAt(0).toUpperCase() + f.slice(1)) : 'Manual';
}

function renderHistorialLotesIngreso(msgError) {
  const el = document.getElementById('lista-ingresos-historial');
  if (!el) return;

  if (msgError) {
    el.innerHTML = `<div class="empty-list" style="padding:8px 0;color:#fca5a5;">${escapeHtmlTicket(msgError)}</div>`;
    return;
  }

  if (!Array.isArray(lotesIngresoHistorial) || !lotesIngresoHistorial.length) {
    el.innerHTML = '<div class="empty-list" style="padding:8px 0 12px;">Todavía no hay lotes procesados</div>';
    return;
  }

  el.innerHTML = lotesIngresoHistorial.map(function (lote) {
    const idLote = parseInt(lote.idLote || lote.id_lote || 0, 10) || 0;
    const isCerrado = String(lote.estado || '').toLowerCase() === 'cerrado';
    const isHighlighted = (_loteHighlightId > 0 && idLote === _loteHighlightId);
    const cantItems = parseInt(lote.cantItems || lote.cant_items || 0, 10) || 0;
    const kgBalanza = parseFloat(lote.cantidadBalanza || lote.cantidad_balanza || lote.cantidadTotal || 0) || 0;
    const kgStock = parseFloat(lote.cantidadStock || lote.cantidad_stock || kgBalanza) || 0;
    const itemsCorr = parseInt(lote.itemsConCorreccion || lote.items_con_correccion || 0, 10) || 0;
    const hayCorr = itemsCorr > 0 || Math.abs(kgStock - kgBalanza) >= 0.001;

    const esCliente = (String(lote.tipo_entidad || lote.tipoEntidad || '').toLowerCase() === 'cliente') || ((parseInt(lote.idCliente || 0, 10) || 0) > 0);
    const entidadTxt = esCliente
      ? (String(lote.nombreCliente || lote.nombre_cliente || '').trim() || (lote.idCliente ? ('Cliente #' + lote.idCliente) : 'Devolución Quiroga/Sucursal'))
      : (String(lote.nombreProveedor || lote.nombre_proveedor || '').trim() || (lote.idProveedor ? ('Prov #' + lote.idProveedor) : 'Sin prestador'));
    const etiquetaEntidad = esCliente ? '🔄 Devolución' : 'Proveedor';

    const deposito = String(lote.nombreUbicacion || lote.nombre_ubicacion || '').trim() || ('Dep #' + (lote.idUbicacion || '-'));
    const fuente = formatearFuenteLote(lote.fuente_sistema, lote.pc_id);
    const esTablet = (fuente === 'Tablet');
    const esCocina = (fuente === 'Cocina');
    const badgeFuente = esCocina
      ? '<span class="badge badge-warning" style="background:#f59e0b;color:#fff;font-size:11px;padding:2px 6px;border-radius:4px;"><i class="fas fa-utensils mr-1"></i>Cocina</span>'
      : (esTablet
        ? '<span class="badge badge-info" style="background:#0284c7;color:#fff;font-size:11px;padding:2px 6px;border-radius:4px;"><i class="fas fa-tablet-alt mr-1"></i>Tablet</span>'
        : escapeHtmlTicket(fuente));
    const pcLabel = (lote.pc_id && String(lote.pc_id).toLowerCase() !== fuente.toLowerCase())
      ? ` · <span style="color:#94a3b8;font-size:11px;"><i class="fas fa-desktop mr-1"></i>${escapeHtmlTicket(lote.pc_id)}</span>`
      : '';
    const fecha = String(lote.fechaProcesado || lote.fecha_procesado || lote.fechaCierre || '').trim();
    const fechaTxt = fecha.length >= 16 ? fecha.substring(0, 16).replace('T', ' ') : (fecha || '--');
    const totalHist = parseFloat(lote.totalCosto || lote.total_costo || 0) || 0;
    const mermaTxt = hayCorr
      ? `<div class="il-row"><span>Corrección</span><strong style="color:#fbbf24;">${itemsCorr} ítem${itemsCorr === 1 ? '' : 's'} · bal ${fmtCantStock(kgBalanza)} → stock ${fmtCantStock(kgStock)}</strong></div>`
      : `<div class="il-row"><span>Kg stock</span><strong>${fmtCantStock(kgStock)}</strong></div>`;

    const esAdmin = (CAJERO_ACTUAL.rol !== 5);
    const paraCorregir = _lotesHabilitadosParaEditar.has(idLote);
    const puedeEditar = esAdmin || paraCorregir;

    return `<div id="lote-hist-card-${idLote}" class="ingreso-lote-card${isHighlighted ? ' lote-highlighted' : ''}" style="${isCerrado ? 'border-color:#10b981;' : (hayCorr ? 'border-color:#b45309;' : (esCliente ? 'border-color:#a855f7;' : 'opacity:.92;'))}">
      <div class="il-top">
        <div class="il-id" style="display:flex;align-items:center;gap:6px;">
          <span>Lote #${idLote}</span>
          ${esCliente ? '<span style="background:rgba(168,85,247,0.25);color:#d8b4fe;border:1px solid #a855f7;font-weight:800;padding:1px 6px;border-radius:4px;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;">🔄 Devolución</span>' : ''}
          ${paraCorregir ? '<span style="background:rgba(245,158,11,0.35);color:#facc15;border:1px solid #f59e0b;font-weight:800;padding:1px 6px;border-radius:4px;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;"><i class="fas fa-edit mr-1"></i>Para corregir</span>' : ''}
          ${isCerrado ? '<span style="background:rgba(16,185,129,0.25);color:#34d399;border:1px solid #10b981;font-weight:700;padding:1px 6px;border-radius:4px;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;">📦 Pendiente</span>' : ''}
          ${hayCorr ? '<span style="background:rgba(245,158,11,0.25);color:#facc15;border:1px solid #f59e0b;font-weight:700;padding:1px 6px;border-radius:4px;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;">✏️ Corregido</span>' : ''}
          ${isHighlighted ? '<span style="background:#0284c7;color:#fff;font-weight:800;padding:1px 6px;border-radius:4px;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;"><i class="fas fa-bullseye mr-1"></i>Seleccionado</span>' : ''}
        </div>
        <div class="il-meta">${escapeHtmlTicket(fechaTxt)}</div>
      </div>
      <div class="il-row"><span>${etiquetaEntidad}</span><strong style="${(parseInt(lote.idProveedor, 10) > 0 || parseInt(lote.idCliente, 10) > 0 || lote.nombreProveedor || lote.nombreCliente) ? (esCliente ? 'color:#d8b4fe;' : 'color:#86efac;') : 'color:#fca5a5;'}">${escapeHtmlTicket(entidadTxt)}</strong></div>
      <div class="il-row"><span>Depósito</span><strong>${escapeHtmlTicket(deposito)}</strong></div>
      <div class="il-row"><span>Fuente / PC</span><strong>${badgeFuente}${pcLabel} · ${cantItems} ítems</strong></div>
      <div class="il-row"><span>Total</span><strong style="color:#facc15;">${totalHist > 0 ? '$' + fmt(totalHist) : 'Sin costo'}</strong></div>
      ${mermaTxt}
      <div class="ingreso-lote-actions">
        ${isCerrado ? `
          <button class="il-btn detalle" onclick="verDetalleLoteIngreso(${idLote})">Ver detalle</button>
          ${puedeEditar ? `<button class="il-btn detalle" style="background:#f59e0b;color:#1e293b;font-weight:700;" onclick="editarLoteIngreso(${idLote})">✏️ Editar lote</button>` : ''}
          <button class="il-btn" onclick="procesarLoteIngreso(${idLote})">Procesar lote</button>
          <button class="il-btn" onclick="verTicketLoteIngreso(${idLote})">Ver ticket</button>
        ` : `
          <button class="il-btn detalle" onclick="verDetalleLoteIngresoHistorial(${idLote})">Ver detalle / correcciones</button>
          ${puedeEditar ? `<button class="il-btn detalle" style="background:#f59e0b;color:#1e293b;font-weight:700;" onclick="editarLoteIngreso(${idLote})">✏️ Editar lote</button>` : ''}
          <button class="il-btn" onclick="verTicketLoteIngreso(${idLote})">Ver ticket</button>
        `}
      </div>
    </div>`;
  }).join('');
}

async function verDetalleLoteIngresoHistorial(idLote) {
  try {
    if (!idLote) return;
    let detalle = await obtenerDetalleLoteIngreso(idLote);
    if (!detalle) {
      await swalCj({ icon: 'error', title: 'No se pudo cargar el detalle del lote' });
      return;
    }
    const idProvLote = parseInt((detalle.lote && detalle.lote.idProveedor) || 0, 10) || 0;
    const idCliLote = parseInt((detalle.lote && detalle.lote.idCliente) || 0, 10) || 0;
    if (idCliLote > 0) {
      const detalleConCli = await obtenerDetalleLoteIngreso(idLote, 0, idCliLote);
      if (detalleConCli) detalle = detalleConCli;
    } else if (idProvLote > 0) {
      const detalleConCosto = await obtenerDetalleLoteIngreso(idLote, idProvLote, 0);
      if (detalleConCosto) detalle = detalleConCosto;
    }

    const lote = detalle.lote || {};
    const estadoLote = String(lote.estado || '').toLowerCase();
    if (estadoLote === 'cerrado') {
      await verDetalleLoteIngreso(idLote);
      return;
    }

    const items = Array.isArray(detalle.items) ? detalle.items : [];
    const hayCorr = items.some(function (i) {
      const orig = parseFloat(i.cantidad || 0) || 0;
      const corr = i.cantidadCorreccion != null && i.cantidadCorreccion !== ''
        ? parseFloat(i.cantidadCorreccion)
        : orig;
      return Math.abs(corr - orig) >= 0.001;
    });

    const histCard = Array.isArray(lotesIngresoHistorial)
      ? lotesIngresoHistorial.find(function (l) {
          return (parseInt(l.idLote || l.id_lote || 0, 10) || 0) === idLote;
        })
      : null;
    const esCliente = (String(lote.tipo_entidad || (histCard && histCard.tipo_entidad) || '').toLowerCase() === 'cliente') || ((parseInt(lote.idCliente || (histCard && histCard.idCliente) || 0, 10) || 0) > 0);
    const proveedorNombre = String((histCard && (histCard.nombreProveedor || histCard.nombre_proveedor)) || lote.nombreProveedor || lote.nombre_proveedor || '').trim();
    const clienteNombre = String((histCard && (histCard.nombreCliente || histCard.nombre_cliente)) || lote.nombreCliente || lote.nombre_cliente || '').trim();
    const depositoNombre = String((histCard && (histCard.nombreUbicacion || histCard.nombre_ubicacion)) || lote.nombreUbicacion || lote.nombre_ubicacion || '').trim();

    const extra = `
      <div style="text-align:left;font-size:12px;color:#94a3b8;margin-bottom:8px;line-height:1.45;">
        Estado: <strong style="color:#86efac;">procesado</strong>
        ${lote.fechaProcesado ? ` · ${escapeHtmlTicket(String(lote.fechaProcesado))}` : ''}
        ${esCliente ? (clienteNombre ? `<br>Devolución Cliente: <strong style="color:#d8b4fe;">${escapeHtmlTicket(clienteNombre)}</strong>` : (lote.idCliente ? ` · Cliente #${parseInt(lote.idCliente, 10) || 0}` : '')) : (proveedorNombre ? `<br>Proveedor: <strong style="color:#e2e8f0;">${escapeHtmlTicket(proveedorNombre)}</strong>` : (lote.idProveedor ? ` · Prov #${parseInt(lote.idProveedor, 10) || 0}` : ''))}
        ${depositoNombre ? `<br>Depósito: <strong style="color:#e2e8f0;">${escapeHtmlTicket(depositoNombre)}</strong>` : (lote.idUbicacion ? ` · Dep #${parseInt(lote.idUbicacion, 10) || 0}` : '')}
        ${hayCorr ? '<br><strong style="color:#fbbf24;">Incluye corrección de kg (balanza → stock)</strong>' : ''}
        ${lote.observacion ? `<br>Obs: ${escapeHtmlTicket(lote.observacion)}` : ''}
      </div>
    `;

    const resModal = await swalCj({
      title: `Historial lote #${idLote}`,
      html: extra + construirDetalleLoteIngresoHtml(detalle, { mostrarOrigen: true }),
      width: 980,
      showCancelButton: true,
      cancelButtonText: '🧾 Ver ticket',
      confirmButtonText: 'Cerrar'
    });
    if (resModal.isDismissed && resModal.dismiss === Swal.DismissReason.cancel) {
      await verTicketLoteIngreso(idLote);
    }
    programarFocoScanner(120, true);
  } catch (err) {
    console.error('Error en verDetalleLoteIngresoHistorial:', err);
    await swalCj({ icon: 'error', title: 'Error al abrir historial de lote', text: err?.message || String(err) });
  }
}

let _loteHighlightId = 0;
let _lotesHabilitadosParaEditar = new Set();

function renderLotesIngreso() {
  const el = document.getElementById('lista-ingresos');
  if (!el) return;

  if (!Array.isArray(lotesIngresoPendientes) || !lotesIngresoPendientes.length) {
    el.innerHTML = '<div class="empty-list" style="padding:12px 0 16px;">No hay lotes de ingreso pendientes</div>';
    actualizarResumenPendientes();
    return;
  }

  el.innerHTML = lotesIngresoPendientes.map(function (lote) {
    const bloqueado = reservaTomadaPorOtro(lote);
    const idLote = parseInt(lote.idLote || lote.id_lote || 0) || 0;
    const isHighlighted = (_loteHighlightId > 0 && idLote === _loteHighlightId);
    const esAdmin = (CAJERO_ACTUAL.rol !== 5);
    const paraCorregir = _lotesHabilitadosParaEditar.has(idLote);
    const puedeEditar = esAdmin || paraCorregir;
    const cantItems = parseInt(lote.cantItems || lote.cant_items || 0) || 0;
    const cantidadTotal = parseFloat(lote.cantidadTotal || lote.cantidad_total || 0) || 0;
    const fuente = formatearFuenteLote(lote.fuente_sistema, lote.pc_id);
    const esTablet = (fuente === 'Tablet');
    const esCocina = (fuente === 'Cocina');
    const badgeFuente = esCocina
      ? '<span class="badge badge-warning" style="background:#f59e0b;color:#fff;font-size:11px;padding:2px 6px;border-radius:4px;"><i class="fas fa-utensils mr-1"></i>Cocina</span>'
      : (esTablet
        ? '<span class="badge badge-info" style="background:#0284c7;color:#fff;font-size:11px;padding:2px 6px;border-radius:4px;"><i class="fas fa-tablet-alt mr-1"></i>Tablet</span>'
        : escapeHtmlTicket(fuente));
    const pc = String(lote.pc_id || '-');
    const fecha = String(lote.fechaCierre || lote.fecha_cierre || lote.fechaAlta || lote.fecha_alta || '').trim();
    const hora = fecha.length >= 16 ? fecha.substring(11, 16) : '--:--';
    const tieneCorreccion = parseInt(lote.itemsConCorreccion || lote.items_con_correccion || 0, 10) > 0;

    const esCliente = (String(lote.tipo_entidad || lote.tipoEntidad || '').toLowerCase() === 'cliente') || ((parseInt(lote.idCliente || 0, 10) || 0) > 0);
    const provTxt = esCliente
      ? (String(lote.nombreCliente || lote.nombre_cliente || '').trim() || (lote.idCliente ? ('Cliente #' + lote.idCliente) : 'Devolución Quiroga/Sucursal'))
      : (String(lote.nombreProveedor || lote.nombre_proveedor || '').trim() || (lote.idProveedor ? ('Prov #' + lote.idProveedor) : 'Sin prestador'));
    const etiquetaPrestador = esCliente ? '🔄 Devolución' : 'Prestador';

    const isAbierto = String(lote.estado || '').toLowerCase() === 'abierto';
    const isCerrado = String(lote.estado || '').toLowerCase() === 'cerrado';
    const puedeEliminar = esAdmin;

    return `<div id="lote-card-${idLote}" class="ingreso-lote-card${bloqueado ? ' bloqueado' : ''}${isHighlighted ? ' lote-highlighted' : ''}">
      <div class="il-top">
        <div class="il-id" style="display:flex;align-items:center;gap:6px;">
          <span>Lote #${idLote}</span>
          ${esCliente ? '<span style="background:rgba(168,85,247,0.25);color:#d8b4fe;border:1px solid #a855f7;font-weight:800;padding:1px 6px;border-radius:4px;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;">🔄 Devolución</span>' : ''}
          ${isAbierto ? '<span style="background:rgba(245,158,11,0.3);color:#fbbf24;border:1px solid #f59e0b;font-weight:800;padding:1px 6px;border-radius:4px;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;">⚖️ Abierto</span>' : ''}
          ${isCerrado ? '<span style="background:rgba(16,185,129,0.25);color:#34d399;border:1px solid #10b981;font-weight:700;padding:1px 6px;border-radius:4px;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;">📦 Cerrado</span>' : ''}
          ${paraCorregir ? '<span style="background:rgba(245,158,11,0.35);color:#facc15;border:1px solid #f59e0b;font-weight:800;padding:1px 6px;border-radius:4px;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;"><i class="fas fa-edit mr-1"></i>Para corregir</span>' : (tieneCorreccion ? '<span style="background:rgba(245,158,11,0.25);color:#facc15;border:1px solid #f59e0b;font-weight:700;padding:1px 6px;border-radius:4px;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;">✏️ Corregido</span>' : '')}
          ${isHighlighted ? '<span style="background:#0284c7;color:#fff;font-weight:800;padding:1px 6px;border-radius:4px;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;"><i class="fas fa-bullseye mr-1"></i>Seleccionado</span>' : ''}
        </div>
        <div class="il-meta">${hora}</div>
      </div>
      <div class="il-row"><span>${etiquetaPrestador}</span><strong style="${(parseInt(lote.idProveedor, 10) > 0 || parseInt(lote.idCliente, 10) > 0 || lote.nombreProveedor || lote.nombreCliente) ? (esCliente ? 'color:#d8b4fe;' : 'color:#86efac;') : 'color:#fca5a5;'}">${escapeHtmlTicket(provTxt)}</strong></div>
      <div class="il-row"><span>PC / fuente</span><strong>${escapeHtmlTicket(pc)} · ${badgeFuente}</strong></div>
      <div class="il-row"><span>Items</span><strong>${cantItems}</strong></div>
      <div class="il-row"><span>Cantidad total</span><strong>${fmtCantStock(cantidadTotal)}</strong></div>
      ${renderReservaBadge(lote)}
      <div class="ingreso-lote-actions">
        <button class="il-btn detalle" onclick="verDetalleLoteIngreso(${idLote})">Ver detalle</button>
        ${puedeEditar ? `<button class="il-btn detalle" style="background:#f59e0b;color:#1e293b;font-weight:700;" onclick="editarLoteIngreso(${idLote})" ${bloqueado ? 'disabled' : ''}>✏️ Editar lote</button>` : ''}
        <button class="il-btn" onclick="procesarLoteIngreso(${idLote})" ${bloqueado ? 'disabled' : ''}>${isAbierto ? '⚡ Cerrar y procesar' : 'Procesar lote'}</button>
        ${puedeEliminar ? `<button class="il-btn il-btn-elim" title="Eliminar lote huérfano (solo Admin)" onclick="eliminarLoteHuerfano(${idLote})">✕</button>` : ''}
      </div>
    </div>`;
  }).join('');
  actualizarResumenPendientes();
}

async function verDetalleLoteIngreso(idLote) {
  try {
    if (!idLote) return;
    const detalle = await obtenerDetalleLoteIngreso(idLote);
    if (!detalle) {
      await swalCj({ icon: 'error', title: 'No se pudo cargar el detalle del lote' });
      return;
    }

    const esAdmin = (CAJERO_ACTUAL.rol !== 5);
    const puedeEditar = esAdmin || _lotesHabilitadosParaEditar.has(idLote);
    const resModal = await swalCj({
      title: `Detalle lote #${idLote}`,
      html: construirDetalleLoteIngresoHtml(detalle),
      width: 980,
      showDenyButton: puedeEditar,
      denyButtonText: '✏️ Editar prestador / kg',
      showCancelButton: true,
      cancelButtonText: '⚡ Procesar lote',
      confirmButtonText: 'Cerrar'
    });
    if (resModal.isDenied) {
      await editarLoteIngreso(idLote);
    } else if (resModal.isDismissed && resModal.dismiss === Swal.DismissReason.cancel) {
      await procesarLoteIngreso(idLote);
    }
    programarFocoScanner(120, true);
  } catch (err) {
    console.error('Error en verDetalleLoteIngreso:', err);
    await swalCj({ icon: 'error', title: 'Error al abrir detalle de lote', text: err?.message || String(err) });
  }
}

async function eliminarLoteHuerfano(idLote) {
  if (!idLote) return;
  if (CAJERO_ACTUAL.rol === 5) {
    await swalCj({ icon: 'error', title: 'Permiso denegado', text: 'Solo un administrador puede eliminar o descartar lotes.' });
    return;
  }

  const conf1 = await swalCj({
    icon: 'warning',
    title: `¿Eliminar lote #${idLote}?`,
    html: `<div style="font-size:13px;color:#fca5a5;">Esta acción es <strong>irreversible</strong>.<br>Solo eliminá lotes huérfanos que no se van a procesar.</div>`,
    showCancelButton: true,
    confirmButtonText: 'Sí, eliminar',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#dc2626',
  });
  if (!conf1.isConfirmed) return;

  const res = await api('ingreso_lote_eliminar', {
    idLote,
    idUsuario: CAJERO_ACTUAL.id,
    nombre_admin: CAJERO_ACTUAL.nombre,
  }, 'POST');

  if (!res.success) {
    await swalCj({ icon: 'error', title: res.error || 'No se pudo eliminar el lote' });
    return;
  }
  await swalCj({ icon: 'success', title: `Lote #${idLote} eliminado`, timer: 1200, showConfirmButton: false });
  await cargarLotesIngresoPendientes();
}

function normalizarCodigoScan(raw) {
  return String(raw || '').trim().toUpperCase();
}

function extraerCandidatosCodigosScan(raw) {
  const norm = String(raw || '').trim().toUpperCase();
  if (!norm) return [];
  const set = new Set();
  set.add(norm);

  // Si termina con letras/sufijos tras números (ej: 655g -> 655, 655G -> 655)
  const mEnd = norm.match(/^(\d+)[A-Z]?$/i);
  if (mEnd && mEnd[1]) set.add(mEnd[1]);

  // Si tiene prefijo de lote o venta (ej: LOTE-655 -> 655, L655 -> 655, V655 -> 655, #655 -> 655)
  const mPref = norm.match(/^(?:LOTE|VENTA|PED|TICKET|TKT|L|V|N|#)[-\s_]?(\d+)[A-Z]?$/i);
  if (mPref && mPref[1]) set.add(mPref[1]);

  // Solo dígitos si existen
  const soloNum = norm.replace(/\D/g, '');
  if (soloNum) set.add(soloNum);

  return Array.from(set);
}

function extraerIdLoteDesdeScan(raw) {
  const codigo = normalizarCodigoScan(raw);
  const match = codigo.match(/^(?:LOTE[-\s_]?)?(\d+)[A-Z]?$/i);
  if (match) return parseInt(match[1], 10) || 0;
  const soloNum = codigo.replace(/\D/g, '');
  if (soloNum.length > 0) return parseInt(soloNum, 10) || 0;
  return 0;
}

async function buscarLotePorScan(codigoRaw, opciones = {}) {
  const idLote = extraerIdLoteDesdeScan(codigoRaw);
  const silencioso = !!opciones.silencioso;
  if (!idLote) {
    if (!silencioso) {
      await swalCj({ icon: 'warning', title: 'Código inválido', text: 'Escaneá un lote válido, por ejemplo LOTE-123 o 123.' });
    }
    return false;
  }

  let lote = Array.isArray(lotesIngresoPendientes)
    ? lotesIngresoPendientes.find(function (item) {
        return (parseInt(item.idLote || item.id_lote || 0, 10) || 0) === idLote;
      })
    : null;

  if (!lote) {
    await cargarLotesIngresoPendientes();
    lote = Array.isArray(lotesIngresoPendientes)
      ? lotesIngresoPendientes.find(function (item) {
          return (parseInt(item.idLote || item.id_lote || 0, 10) || 0) === idLote;
        })
      : null;
  }

  if (!lote) {
    if (!silencioso) {
      await swalCj({ icon: 'warning', title: 'Lote no encontrado', text: 'No hay un lote pendiente para ese código.' });
    }
    return false;
  }

  if (reservaTomadaPorOtro(lote)) {
    await swalCj({ icon: 'warning', title: 'Lote tomado', text: `Ese lote ya lo está procesando ${lote.reservado_por_cajero_nombre || 'otro cajero'}.` });
    return true;
  }

  setSeccionPendientes('ingresos');
  await procesarLoteIngreso(idLote);
  return true;
}

function normalizarCodigoVentaScan(raw) {
  return String(raw || '').trim().toUpperCase();
}

function normalizarCodigoPedidoPrepScan(raw) {
  const norm = normalizarCodigoVentaScan(raw);
  const codigo = norm.replace(/[^A-Z0-9]/g, '');
  if (!codigo) return '';
  const desdeVenta = codigo.match(/^PED([A-Z]{4}\d{4})/);
  if (desdeVenta) return 'P' + desdeVenta[1];
  if (/^P[A-Z]{4}\d{4}$/.test(codigo)) return codigo;
  const matchId = norm.match(/^(?:PED|P|#)?[-\s_]?(\d+)[A-Z]?$/i);
  if (matchId && matchId[1]) return matchId[1];
  return codigo;
}

async function buscarPedidoPrepPorScan(codigoRaw) {
  const candidatos = extraerCandidatosCodigosScan(codigoRaw);
  for (const cand of candidatos) {
    const codigo = normalizarCodigoPedidoPrepScan(cand);
    if (!codigo) continue;

    const fd = new FormData();
    fd.append('action', 'buscar_por_codigo');
    fd.append('codigo', codigo);
    const res = await fetch('ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fd })
      .then(function (r) { return r.json(); })
      .catch(function () { return null; });

    if (!res || !res.success || !res.data) continue;

    const pedido = res.data;
    const estado = String(pedido.estado || '').toLowerCase();
    const codPedido = String(pedido.codPedido || codigo);

    if (estado === 'vendido' || estado === 'listo_para_entregar' || estado === 'entregado') {
      await swalCj({ icon: 'info', title: 'Pedido ya cobrado', text: 'El pedido ' + codPedido + ' ya fue cobrado' + (estado === 'entregado' ? ' y entregado.' : '.') });
      return true;
    }
    if (estado === 'cancelado') {
      await swalCj({ icon: 'warning', title: 'Pedido cancelado', text: 'El pedido ' + codPedido + ' está cancelado.' });
      return true;
    }
    if (estado !== 'preparado') {
      await swalCj({ icon: 'info', title: 'Pedido en cocina', text: 'El pedido ' + codPedido + ' todavía no está listo para cobrar.' });
      return true;
    }

    if (pedido.venta_id) {
      await cargarVentas();
      const ok = await seleccionarVenta(String(pedido.venta_id), { yaReservada: true });
      if (ok) {
        pedidoPrepActivoId = parseInt(pedido.idPedidoPrep || 0, 10) || null;
        return true;
      }
    }

    setSeccionPendientes('pedidos');
    await cargarPedidoEnCajero(parseInt(pedido.idPedidoPrep || 0, 10));
    return true;
  }
  return false;
}

async function buscarVentaPorScan(codigoRaw) {
  const candidatos = extraerCandidatosCodigosScan(codigoRaw);
  if (!candidatos.length) return false;

  // 1. Detectar EAN variable-weight → abrir carrito y agregar directo
  for (const cand of candidatos) {
    if (vdParsearEAN(cand)) {
      document.getElementById('modal-venta-directa').classList.remove('hidden');
      setTimeout(() => { const i = document.getElementById('vd-scan-input'); if (i) i.focus(); }, 50);
      await _vdAgregarCodigo(cand);
      return true;
    }
  }

  // 2. Buscar si es un lote de ingreso pendiente
  for (const cand of candidatos) {
    if (await buscarLotePorScan(cand, { silencioso: true })) {
      return true;
    }
  }

  // 3. Buscar si es un pedido de preparación
  for (const cand of candidatos) {
    if (await buscarPedidoPrepPorScan(cand)) {
      return true;
    }
  }

  // 4. Buscar en ventas pendientes
  if (!Array.isArray(ventasPendientes) || ventasPendientes.length === 0) {
    await cargarVentas();
  }

  function encontrarVenta(lista) {
    if (!Array.isArray(lista)) return null;
    for (const cand of candidatos) {
      const codigoPedido = normalizarCodigoPedidoPrepScan(cand);
      const candNum = parseInt(cand, 10) || 0;
      const match = lista.find(function (v) {
        const vid = String(v.venta_id || '').toUpperCase();
        const numVenta = parseInt(v.numero_venta || v.id || 0, 10) || 0;
        return vid === cand
          || String(v.numero_venta || '') === cand
          || String(v.id || '') === cand
          || (candNum > 0 && numVenta === candNum)
          || (codigoPedido && vid.includes('PED-' + codigoPedido + '-'));
      });
      if (match) return match;
    }
    return null;
  }

  let venta = encontrarVenta(ventasPendientes);
  if (!venta) {
    await cargarVentas();
    venta = encontrarVenta(ventasPendientes);
  }

  if (venta) {
    setSeccionPendientes('ventas');
    await seleccionarVenta(String(venta.venta_id || ''));
    return true;
  }

  // 5. Buscar en tickets históricos / detalle de venta para reimprimir o ver
  for (const cand of candidatos) {
    const reimpreso = await reimprimirTicketPorCodigo(cand, { silencioso: true });
    if (reimpreso) {
      return true;
    }
  }

  await swalCj({ icon: 'warning', title: 'Código no encontrado', text: 'No hay venta pendiente, ticket histórico ni lote pendiente para ese código (' + escapeHtmlTicket(codigoRaw) + ').' });
  return false;
}

function onScanTicketKeydown(ev) {
  if (!ev || ev.key !== 'Enter') return;
  ev.preventDefault();
  buscarPorScanInput();
}

async function buscarPorScanInput() {
  const inp = obtenerInputScanner();
  if (!inp) return;
  const codigo = inp.value;
  inp.value = '';
  await buscarVentaPorScan(codigo);
  programarFocoScanner(80, true);
}

async function reimprimirTicketPorCodigo(codigoRaw, opciones = {}) {
  const candidatos = extraerCandidatosCodigosScan(codigoRaw);
  if (!candidatos.length) {
    if (!opciones.silencioso) {
      await swalCj({ icon: 'warning', title: 'Código requerido', text: 'Ingresá un código de ticket o número de venta.' });
    }
    return false;
  }

  for (const cand of candidatos) {
    const res = await api('venta_detalle', { venta_id: cand });
    if (res && res.success && res.data) {
      if (opciones.silencioso && /^\d+$/.test(String(cand || '').trim())) {
        const fechaVenta = String(res.data.created_at || '').slice(0, 10);
        const hoy = new Date().toISOString().slice(0, 10);
        if (fechaVenta && fechaVenta !== hoy) {
          continue;
        }
      }
      await mostrarTicketVentaCobrada(res.data);
      return true;
    }
  }

  if (!opciones.silencioso) {
    await swalCj({ icon: 'warning', title: 'Ticket no encontrado', text: 'No se encontró una venta para ese código (' + escapeHtmlTicket(codigoRaw) + ').' });
  }
  return false;
}

async function reimprimirDesdeScanInput() {
  const inp = obtenerInputScanner();
  if (!inp) return;
  const codigo = inp.value;
  inp.value = '';
  await reimprimirTicketPorCodigo(codigo);
  programarFocoScanner(80, true);
}

function resumenPagosOriginalesTexto(pagos) {
  const list = Array.isArray(pagos) ? pagos : [];
  if (!list.length) return '';
  return list.map(function (p) {
    const nombre = String((p && (p.nombre_metodo || p.metodo || p.codigo_metodo)) || 'Pago').trim() || 'Pago';
    const ref = String(p.referencia || '').trim();
    const det = String(p.detalle_otro || '').trim();
    return nombre + ' $' + fmt(p.monto) + (ref ? ' (' + ref + ')' : '') + (det ? ' · ' + det : '');
  }).join(' · ');
}

function htmlPagosOriginalesNotaCredito(ticket) {
  const pagos = Array.isArray(ticket && ticket.pagos) ? ticket.pagos : [];
  if (!pagos.length) {
    return `<div style="font-size:12px;color:#fde68a;border:1px solid #854d0e;background:#1c1917;border-radius:8px;padding:8px;margin-bottom:10px;">
      <div style="font-weight:700;color:#facc15;margin-bottom:2px;">Cómo se cobró</div>
      <div>No hay pagos registrados en esta venta.</div>
    </div>`;
  }
  const filas = pagos.map(function (p) {
    const ref = String(p.referencia || '').trim();
    const det = String(p.detalle_otro || '').trim();
    return `<div style="display:flex;justify-content:space-between;gap:8px;">
      <span>${escapeHtmlTicket(etiquetaPagoTicket(p))}${ref ? ` <span style="color:#94a3b8;">· ${escapeHtmlTicket(ref)}</span>` : ''}${det ? ` <span style="color:#fde68a;">· ${escapeHtmlTicket(det)}</span>` : ''}</span>
      <strong style="color:#facc15;">$${fmt(p.monto)}</strong>
    </div>`;
  }).join('');
  const totalPagos = pagos.reduce(function (acc, p) { return acc + (parseFloat(p.monto || 0) || 0); }, 0);
  const aj = obtenerAjusteCobroTicket(ticket);
  const ajusteHtml = aj ? `<div style="margin-top:6px;color:#fde68a;">${escapeHtmlTicket(textoAjusteCobroNc(aj))}</div>` : '';
  return `<div style="font-size:12px;color:#e2e8f0;border:1px solid #854d0e;background:#1c1917;border-radius:8px;padding:8px;margin-bottom:10px;">
    <div style="font-weight:700;color:#facc15;margin-bottom:6px;">Cómo se cobró originalmente</div>
    <div style="display:grid;gap:3px;">${filas}</div>
    <div style="display:flex;justify-content:space-between;gap:8px;margin-top:6px;border-top:1px solid #713f12;padding-top:6px;">
      <span>Total cobrado</span><strong style="color:#facc15;">$${fmt(totalPagos)}</strong>
    </div>
    ${ajusteHtml}
  </div>`;
}

function construirHtmlUltimasVentasCobradas(ventas) {
  return ventas.map(function (venta) {
    const codigo = String(venta.venta_id || '');
    const numero = parseInt(venta.numero_venta || 0, 10) || 0;
    const etiqueta = numero > 0 ? `Venta N° ${numero}` : (codigo || 'Venta');
    const vendedor = String(venta.vendedor_cierre || venta.codigo_vendedor_cierre || 'Sin vendedor');
    const cobrador = String(venta.nombre_cajero_cobro || '');
    const cliente = String(venta.nombre_cliente || '').trim();
    const tipo = String(venta.tipo_venta || '');
    let tipoTxt = 'Venta';
    if (tipo === 'pedido') tipoTxt = 'Pedido';
    else if (tipo === 'directa') tipoTxt = 'Venta directa';
    const fechaCobro = venta.cobrado_at || venta.created_at;
    const fecha = fechaCobro ? new Date(String(fechaCobro).replace(' ', 'T')).toLocaleString('es-AR') : '-';
    const total = fmt(parseFloat(venta.total || 0) || 0);
    const compCount = parseInt(venta.comprobantes_asociados_count || 0, 10) || 0;
    const txCount = parseInt(venta.transferencias_asociadas_count || 0, 10) || 0;
    const asocTxt = (compCount > 0 || txCount > 0)
      ? ` · Comprobantes ${compCount} · Transf. ${txCount}`
      : '';
    const pagosTxt = resumenPagosOriginalesTexto(venta.pagos);
    const codigoAttr = escapeHtmlTicket(codigo || String(numero || ''));

    return `<div data-ver-ticket-codigo="${codigoAttr}" style="display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;align-items:center;padding:10px 12px;border:1px solid #334155;border-radius:10px;background:#0f172a;margin-bottom:8px;cursor:pointer;">
      <div style="min-width:0;">
        <div style="font-size:13px;font-weight:700;color:#f8fafc;">${escapeHtmlTicket(etiqueta)} <span style="font-size:10px;font-weight:700;color:#cbd5e1;background:#1e293b;border:1px solid #334155;border-radius:999px;padding:1px 8px;margin-left:6px;">${escapeHtmlTicket(tipoTxt)}</span></div>
        <div style="font-size:12px;color:#e2e8f0;margin-top:3px;"><span style="color:#94a3b8;">Cliente</span> · <strong>${escapeHtmlTicket(cliente || 'Mostrador')}</strong></div>
        <div style="font-size:11px;color:#cbd5e1;margin-top:2px;">${escapeHtmlTicket(fecha)} · ${escapeHtmlTicket(vendedor)}${cobrador ? ` · Cobró ${escapeHtmlTicket(cobrador)}` : ''}</div>
        <div style="font-size:11px;color:#facc15;margin-top:4px;">Total $${escapeHtmlTicket(total)}${codigo ? ` · Código ${escapeHtmlTicket(codigo)}` : ''}${asocTxt}</div>
        ${pagosTxt ? `<div style="font-size:11px;color:#86efac;margin-top:3px;">Cobró: ${escapeHtmlTicket(pagosTxt)}</div>` : ''}
      </div>
      <div style="display:flex;flex-direction:column;gap:6px;">
        <button type="button" style="background:#6d28d9;border:1px solid #5b21b6;color:#ede9fe;border-radius:8px;padding:8px 12px;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;">Ver ticket</button>
        <button type="button" data-nc-codigo="${codigoAttr}" style="background:#9a3412;border:1px solid #c2410c;color:#ffedd5;border-radius:8px;padding:8px 12px;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;">Nota de crédito</button>
      </div>
    </div>`;
  }).join('');
}

let _uvcCacheVentas = [];
let _uvcTimerBusqueda = null;

async function abrirUltimasVentasCobradas() {
  const res = await api('ventas_historial', { limit: 50, solo_cobradas: 1 });
  if (!res.success) {
    await swalCj({ icon: 'error', title: 'No se pudo cargar historial', text: res.error || 'Intentá de nuevo en unos segundos.' });
    return;
  }

  const rows = Array.isArray(res?.data?.rows) ? res.data.rows : (Array.isArray(res.data) ? res.data : []);
  const ventas = rows.filter(function (venta) {
    return String(venta.venta_id || '').trim() !== '' || (parseInt(venta.numero_venta || 0, 10) || 0) > 0;
  });
  _uvcCacheVentas = ventas;

  if (!ventas.length) {
    await swalCj({ icon: 'info', title: 'Sin ventas cobradas', text: 'Todavía no hay ventas recientes para ver en pantalla.' });
    return;
  }

  await swalCj({
    title: 'Últimas ventas cobradas',
    width: 940,
    showConfirmButton: false,
    showCloseButton: true,
    html: `
      <div style="text-align:left;margin-bottom:12px;">
        <div style="display:flex;gap:8px;align-items:center;">
          <div style="position:relative;flex:1;">
            <input type="text" id="uvc-buscador" placeholder="🔍 Buscar por N° venta, cliente, código, vendedor o monto..." autocomplete="off"
              style="width:100%;padding:9px 12px;padding-left:32px;border-radius:8px;border:1px solid #475569;background:#0f172a;color:#f8fafc;font-size:13px;" />
            <i class="fas fa-search" style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#64748b;font-size:13px;pointer-events:none;"></i>
          </div>
          <button type="button" id="uvc-btn-limpiar" style="padding:9px 12px;border-radius:8px;border:1px solid #475569;background:#1e293b;color:#cbd5e1;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;">Limpiar</button>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;">
          <div id="uvc-conteo" style="font-size:12px;color:#94a3b8;">Mostrando <strong>${ventas.length}</strong> ventas cobradas recientes</div>
          <div style="font-size:11px;color:#64748b;">Enter para abrir el primer resultado</div>
        </div>
      </div>
      <div id="uvc-lista" style="max-height:65vh;overflow:auto;padding-right:4px;text-align:left;">
        ${construirHtmlUltimasVentasCobradas(ventas)}
      </div>`,
    didOpen: function (popup) {
      const listaEl = popup.querySelector('#uvc-lista');
      const inputEl = popup.querySelector('#uvc-buscador');
      const btnLimpiar = popup.querySelector('#uvc-btn-limpiar');
      const conteoEl = popup.querySelector('#uvc-conteo');

      function bindEventosFilas() {
        if (!listaEl) return;
        listaEl.querySelectorAll('[data-ver-ticket-codigo]').forEach(function (fila) {
          fila.addEventListener('click', async function (ev) {
            if (ev.target && ev.target.closest && ev.target.closest('[data-nc-codigo]')) return;
            const codigo = String(fila.getAttribute('data-ver-ticket-codigo') || '').trim();
            if (!codigo) return;
            await reimprimirTicketPorCodigo(codigo);
            await abrirUltimasVentasCobradas();
          });
        });
        listaEl.querySelectorAll('[data-nc-codigo]').forEach(function (btn) {
          btn.addEventListener('click', async function (ev) {
            if (ev && ev.stopPropagation) ev.stopPropagation();
            const codigo = String(btn.getAttribute('data-nc-codigo') || '').trim();
            if (!codigo) return;
            Swal.close();
            await abrirNotaCreditoVenta(codigo);
          });
        });
      }

      function filtrarVentasLocal(q) {
        q = String(q || '').trim().toLowerCase();
        if (!q) return _uvcCacheVentas;
        return _uvcCacheVentas.filter(function (v) {
          const num = String(v.numero_venta || '');
          const id = String(v.venta_id || '').toLowerCase();
          const cli = String(v.nombre_cliente || '').toLowerCase();
          const vend = String(v.vendedor_cierre || v.codigo_vendedor_cierre || '').toLowerCase();
          const cobr = String(v.nombre_cajero_cobro || '').toLowerCase();
          const tot = String(v.total || '');
          const pagos = String(resumenPagosOriginalesTexto(v.pagos) || '').toLowerCase();
          return num.includes(q) || id.includes(q) || cli.includes(q) || vend.includes(q) || cobr.includes(q) || tot.includes(q) || pagos.includes(q);
        });
      }

      async function ejecutarBusqueda(q) {
        q = String(q || '').trim();
        const filtradas = filtrarVentasLocal(q);
        if (filtradas.length > 0 || !q) {
          if (listaEl) listaEl.innerHTML = construirHtmlUltimasVentasCobradas(filtradas);
          if (conteoEl) conteoEl.innerHTML = `Mostrando <strong>${filtradas.length}</strong> ventas` + (q ? ` para “${escapeHtmlTicket(q)}”` : ' recientes');
          bindEventosFilas();
          return;
        }

        // Si no hay coincidencias locales y se escribió algo, buscar en el servidor
        if (listaEl) listaEl.innerHTML = '<div style="text-align:center;padding:24px;color:#94a3b8;font-size:13px;">Buscando en historial del servidor...</div>';
        try {
          const resRemoto = await api('ventas_historial', { query: q, limit: 60, solo_cobradas: 1 });
          const rowsRem = Array.isArray(resRemoto?.data?.rows) ? resRemoto.data.rows : (Array.isArray(resRemoto.data) ? resRemoto.data : []);
          if (rowsRem.length > 0) {
            if (listaEl) listaEl.innerHTML = construirHtmlUltimasVentasCobradas(rowsRem);
            if (conteoEl) conteoEl.innerHTML = `Encontradas <strong>${rowsRem.length}</strong> ventas en el servidor para “${escapeHtmlTicket(q)}”`;
            bindEventosFilas();
          } else {
            if (listaEl) listaEl.innerHTML = `<div style="text-align:center;padding:32px;color:#94a3b8;font-size:13px;">No se encontraron ventas para “${escapeHtmlTicket(q)}”.</div>`;
            if (conteoEl) conteoEl.innerHTML = `Sin resultados para “${escapeHtmlTicket(q)}”`;
          }
        } catch (_) {
          if (listaEl) listaEl.innerHTML = `<div style="text-align:center;padding:32px;color:#ef4444;font-size:13px;">Error al buscar ventas.</div>`;
        }
      }

      if (inputEl) {
        setTimeout(function () { inputEl.focus(); }, 60);
        inputEl.addEventListener('input', function () {
          clearTimeout(_uvcTimerBusqueda);
          const q = this.value;
          _uvcTimerBusqueda = setTimeout(function () {
            ejecutarBusqueda(q);
          }, 180);
        });
        inputEl.addEventListener('keydown', function (e) {
          if (e.key === 'Enter') {
            e.preventDefault();
            const primerFila = listaEl ? listaEl.querySelector('[data-ver-ticket-codigo]') : null;
            if (primerFila) {
              primerFila.click();
            } else {
              ejecutarBusqueda(this.value);
            }
          } else if (e.key === 'Escape') {
            if (this.value) {
              e.preventDefault();
              this.value = '';
              ejecutarBusqueda('');
            }
          }
        });
      }

      if (btnLimpiar) {
        btnLimpiar.addEventListener('click', function () {
          if (inputEl) {
            inputEl.value = '';
            inputEl.focus();
          }
          ejecutarBusqueda('');
        });
      }

      bindEventosFilas();
    }
  });
}

let lotesProcesadosCache = [];

function metaLoteProcesadoDesdeCache(idLote) {
  const id = parseInt(idLote || 0, 10) || 0;
  const lists = [lotesProcesadosCache, lotesIngresoHistorial];
  for (let i = 0; i < lists.length; i++) {
    const list = lists[i];
    if (!Array.isArray(list)) continue;
    const found = list.find(function (l) {
      return (parseInt(l.idLote || l.id_lote || 0, 10) || 0) === id;
    });
    if (found) return found;
  }
  return null;
}

function construirHtmlUltimosLotesProcesados(lotes) {
  return lotes.map(function (lote) {
    const idLote = parseInt(lote.idLote || lote.id_lote || 0, 10) || 0;
    const esCliente = (String(lote.tipo_entidad || lote.tipoEntidad || '').toLowerCase() === 'cliente') || ((parseInt(lote.idCliente || 0, 10) || 0) > 0);
    const nombreEntidad = esCliente
      ? (String(lote.nombreCliente || lote.nombre_cliente || '').trim() || ('Cliente #' + (lote.idCliente || '-')))
      : (String(lote.nombreProveedor || lote.nombre_proveedor || '').trim() || ('Prov #' + (lote.idProveedor || '-')));
    const etiquetaEntidad = esCliente ? 'Cliente / Sucursal' : 'Proveedor';

    const deposito = String(lote.nombreUbicacion || lote.nombre_ubicacion || '').trim() || ('Dep #' + (lote.idUbicacion || '-'));
    const fechaRaw = String(lote.fechaProcesado || lote.fecha_procesado || lote.fechaCierre || '').trim();
    const fechaTxt = fechaRaw
      ? (function () {
          const d = new Date(String(fechaRaw).replace(' ', 'T'));
          return isNaN(d.getTime()) ? fechaRaw.substring(0, 16).replace('T', ' ') : d.toLocaleString('es-AR');
        })()
      : '-';
    const total = parseFloat(lote.totalCosto || lote.total_costo || 0) || 0;
    const metodoLabel = String(lote.metodoPagoLabel || lote.metodo_pago_label || '').trim();
    const metodo = String(lote.metodoPago || lote.metodo_pago_proveedor || '').trim();
    const pagoTxt = esCliente ? 'Cta Cte Cliente (Crédito)' : (metodoLabel || (metodo === 'ctacte' ? 'Cuenta corriente' : (metodo === 'efectivo' ? 'Efectivo' : '')));
    const cantItems = parseInt(lote.cantItems || lote.cant_items || 0, 10) || 0;
    const tieneCorreccion = parseInt(lote.itemsConCorreccion || lote.items_con_correccion || 0, 10) > 0;

    return `<div data-ver-lote="${idLote}" style="display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;align-items:center;padding:12px 14px;border:1px solid #334155;border-radius:10px;background:#0f172a;margin-bottom:8px;cursor:pointer;">
      <div style="min-width:0;">
        <div style="display:flex;align-items:center;gap:8px;">
          <div style="font-size:16px;font-weight:800;color:#f8fafc;">Lote #${idLote}</div>
          ${esCliente ? '<span style="background:rgba(168,85,247,0.25);color:#d8b4fe;border:1px solid #a855f7;font-weight:800;padding:1px 6px;border-radius:4px;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;">🔄 Devolución</span>' : ''}
          ${tieneCorreccion ? '<span style="background:rgba(245,158,11,0.25);color:#facc15;border:1px solid #f59e0b;font-weight:700;padding:1px 6px;border-radius:4px;font-size:10px;text-transform:uppercase;letter-spacing:0.5px;">✏️ Corregido</span>' : ''}
        </div>
        <div style="font-size:13px;color:#e2e8f0;margin-top:6px;"><span style="color:#94a3b8;">${etiquetaEntidad}</span> · <strong>${escapeHtmlTicket(nombreEntidad)}</strong></div>
        <div style="font-size:13px;color:#e2e8f0;margin-top:2px;"><span style="color:#94a3b8;">Fecha</span> · ${escapeHtmlTicket(fechaTxt)}</div>
        <div style="font-size:14px;color:#facc15;margin-top:6px;font-weight:800;">Total ${total > 0 ? '$' + escapeHtmlTicket(fmt(total)) : 'sin costo'}</div>
        <div style="font-size:12px;color:#cbd5e1;margin-top:3px;">${escapeHtmlTicket(deposito)}${cantItems ? ' · ' + cantItems + ' ítem' + (cantItems === 1 ? '' : 's') : ''}${pagoTxt ? ' · ' + escapeHtmlTicket(pagoTxt) : ''}</div>
      </div>
      <div style="display:flex;flex-direction:column;gap:6px;">
        <button type="button" style="background:#6d28d9;border:1px solid #5b21b6;color:#ede9fe;border-radius:8px;padding:10px 12px;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;">Ver ticket</button>
      </div>
    </div>`;
  }).join('');
}

async function abrirUltimosLotesProcesados() {
  const res = await api('ingreso_lotes_procesados', { limit: 40 });
  if (!res.success) {
    await swalCj({ icon: 'error', title: 'No se pudo cargar historial', text: res.error || 'Intentá de nuevo en unos segundos.' });
    return;
  }

  const data = res.data;
  const lotes = Array.isArray(data) ? data : (Array.isArray(data && data.lotes) ? data.lotes : []);
  lotesProcesadosCache = lotes;

  if (!lotes.length) {
    await swalCj({ icon: 'info', title: 'Sin lotes procesados', text: 'Todavía no hay lotes recientes para ver en pantalla.' });
    return;
  }

  await swalCj({
    title: 'Últimos lotes procesados',
    width: 920,
    showConfirmButton: false,
    showCloseButton: true,
    html: `<div style="text-align:left;font-size:12px;color:#94a3b8;margin:-4px 0 10px;">Hacé clic en un lote para ver el ticket en pantalla. Después podés imprimir 80mm.</div>
      <div style="max-height:70vh;overflow:auto;padding-right:4px;text-align:left;">${construirHtmlUltimosLotesProcesados(lotes)}</div>`,
    didOpen: function (popup) {
      popup.querySelectorAll('[data-ver-lote]').forEach(function (fila) {
        fila.addEventListener('click', async function () {
          const idLote = parseInt(fila.getAttribute('data-ver-lote') || 0, 10) || 0;
          if (!idLote) return;
          await verTicketLoteIngreso(idLote, { volverAlListado: true });
        });
      });
    }
  });
}

async function verTicketLoteIngreso(idLote, opciones = {}) {
  idLote = parseInt(idLote || 0, 10) || 0;
  if (!idLote) return;

  const meta = metaLoteProcesadoDesdeCache(idLote) || {};
  let detalle = await obtenerDetalleLoteIngreso(idLote);
  if (!detalle || !detalle.lote) {
    await swalCj({ icon: 'error', title: 'No se pudo cargar el lote', text: 'No hay detalle para mostrar el ticket de ingreso.' });
    return;
  }

  const lote = detalle.lote || {};
  const esCliente = (String(lote.tipo_entidad || meta.tipo_entidad || '').toLowerCase() === 'cliente') || ((parseInt(lote.idCliente || meta.idCliente || 0, 10) || 0) > 0);
  const idProv = parseInt(lote.idProveedor || meta.idProveedor || 0, 10) || 0;
  const idCli = parseInt(lote.idCliente || meta.idCliente || 0, 10) || 0;

  if (esCliente && idCli > 0) {
    const detalleConCli = await obtenerDetalleLoteIngreso(idLote, 0, idCli);
    if (detalleConCli) detalle = detalleConCli;
  } else if (idProv > 0) {
    const detalleConCosto = await obtenerDetalleLoteIngreso(idLote, idProv, 0);
    if (detalleConCosto) detalle = detalleConCosto;
  }

  const items = Array.isArray(detalle.items) ? detalle.items : [];
  const totales = detalle.totales || {};
  const ctaLote = detalle.cta_cte_proveedor || {};
  const ctaCliLote = detalle.cta_cte_cliente || {};

  let metodoPago = String(meta.metodoPago || meta.metodo_pago_proveedor || ctaLote.metodo || '').trim();
  let metodoPagoLabel = String(meta.metodoPagoLabel || '').trim();
  if (esCliente) {
    metodoPago = 'ctacte_cliente';
    metodoPagoLabel = 'Cta. Cte. Cliente (Crédito)';
  } else if (!metodoPagoLabel) {
    metodoPagoLabel = (metodoPago === 'ctacte' ? 'Cuenta corriente' : (metodoPago === 'efectivo' ? 'Efectivo' : ''));
  }

  const fechaRaw = lote.fechaProcesado || lote.fecha_procesado || lote.fechaCierre || meta.fechaProcesado || '';
  const fecha = fechaRaw ? new Date(String(fechaRaw).replace(' ', 'T')) : new Date();

  const proveedorNombre = String(
    meta.nombreProveedor || meta.nombre_proveedor || lote.nombreProveedor || lote.nombre_proveedor || ''
  ).trim() || ('Proveedor #' + (lote.idProveedor || '-'));
  const clienteNombre = String(
    meta.nombreCliente || meta.nombre_cliente || lote.nombreCliente || lote.nombre_cliente || (ctaCliLote && ctaCliLote.nombre) || ''
  ).trim() || ('Cliente #' + (lote.idCliente || '-'));

  const ubicacionNombre = String(
    meta.nombreUbicacion || meta.nombre_ubicacion || lote.nombreUbicacion || lote.nombre_ubicacion || ''
  ).trim() || ('Depósito #' + (lote.idUbicacion || '-'));
  const totalCostoProc = parseFloat(totales.totalCosto || meta.totalCosto || ctaLote.cargo || 0) || 0;

  let saldoProveedorAntes = null;
  let saldoProveedorInfo = null;
  let saldoClienteAntes = null;
  let saldoClienteInfo = null;

  if (esCliente && idCli > 0) {
    try {
      const saldoCliRes = await api('ctacte_cliente_info', { idCliente: idCli });
      if (saldoCliRes.success && saldoCliRes.data) {
        saldoClienteInfo = saldoCliRes.data;
        const sActualCli = parseFloat(saldoCliRes.data.saldo ?? saldoCliRes.data.saldoCtaCte ?? 0) || 0;
        saldoClienteAntes = {
          saldo: sActualCli + totalCostoProc
        };
      }
    } catch (e) {}
  } else if (ctaLote && (ctaLote.saldo_anterior != null || ctaLote.saldo_nuevo != null)) {
    saldoProveedorAntes = { saldo: ctaLote.saldo_anterior };
    saldoProveedorInfo = { saldo: ctaLote.saldo_nuevo };
    if (!metodoPago && ctaLote.metodo) metodoPago = String(ctaLote.metodo);
  } else if (idProv > 0) {
    try {
      const saldoRes = await api('ctacte_proveedor_info', { idProveedor: idProv });
      if (saldoRes.success && saldoRes.data) {
        saldoProveedorInfo = saldoRes.data;
        const sNuevo = parseFloat(saldoRes.data.saldo ?? saldoRes.data.saldoCtaCte ?? 0) || 0;
        saldoProveedorAntes = {
          saldo: metodoPago === 'ctacte' ? (sNuevo + totalCostoProc) : sNuevo
        };
      }
    } catch (e) {}
  }

  await mostrarTicketIngresoProcesado({
    idLote,
    fecha: isNaN(fecha.getTime()) ? new Date() : fecha,
    tipoEntidad: esCliente ? 'cliente' : 'proveedor',
    proveedorNombre,
    clienteNombre,
    ubicacionNombre,
    observacion: String(lote.observacion || '').trim(),
    fuenteSistema: String(lote.fuente_sistema || 'manual'),
    pcId: String(lote.pc_id || '-'),
    items,
    metodoPago,
    metodoPagoLabel,
    totalCostoProc,
    saldoProveedorAntes,
    saldoProveedorInfo,
    saldoClienteAntes,
    saldoClienteInfo,
  });
  if (opciones.volverAlListado) {
    await abrirUltimosLotesProcesados();
  }
}

function leerCantidadesNotaCreditoFormulario(popup) {
  const items = [];
  if (!popup) return items;
  popup.querySelectorAll('.nc-cant').forEach(function (inp) {
    const codigo = String(inp.getAttribute('data-codigo') || '').trim();
    const max = parseFloat(inp.getAttribute('data-max') || 0) || 0;
    const precio = parseFloat(inp.getAttribute('data-precio') || 0) || 0;
    let cant = parseFloat(inp.value || 0) || 0;
    if (cant < 0) cant = 0;
    if (cant > max) cant = max;
    items.push({ codigo_producto: codigo, cantidad: cant, precio: precio, max: max });
  });
  return items;
}

function metodosDisponiblesDevolucionTicket(ticket) {
  const nc = ticket && ticket.nota_credito ? ticket.nota_credito : {};
  if (Array.isArray(ticket && ticket.pagos_disponibles_devolucion) && ticket.pagos_disponibles_devolucion.length) {
    return ticket.pagos_disponibles_devolucion;
  }
  if (Array.isArray(nc.pagos_disponibles_devolucion)) {
    return nc.pagos_disponibles_devolucion;
  }
  return [];
}

function esMetodoCtaCteNc(m) {
  if (!m) return false;
  if (m.es_cta_cte) return true;
  const c = String(m.codigo_metodo || '').toLowerCase().trim();
  return c === 'cuenta_corriente' || c === 'cta_cte' || c === 'cuentacorriente';
}

function esMetodoEfectivoNc(m) {
  if (!m) return false;
  if (m.es_efectivo || m.permite_extra_efectivo) return true;
  return String(m.codigo_metodo || '').toLowerCase().trim() === 'efectivo';
}

function sugerirDevolucionesNc(total, disponibles) {
  let rest = Math.round((parseFloat(total) || 0) * 100) / 100;
  const alloc = [];
  const apply = function (m, max) {
    if (rest <= 0.001 || max <= 0.001) return;
    const tomar = Math.round(Math.min(rest, max) * 100) / 100;
    if (tomar <= 0) return;
    alloc.push({
      id_metodo_pago: parseInt(m.id_metodo_pago || 0, 10) || 0,
      codigo_metodo: String(m.codigo_metodo || ''),
      nombre_metodo: String(m.nombre_metodo || 'Pago'),
      monto: tomar
    });
    rest = Math.round((rest - tomar) * 100) / 100;
  };
  (disponibles || []).forEach(function (m) {
    if (esMetodoCtaCteNc(m)) apply(m, parseFloat(m.monto_disponible || 0) || 0);
  });
  (disponibles || []).forEach(function (m) {
    if (esMetodoCtaCteNc(m) || esMetodoEfectivoNc(m)) return;
    apply(m, parseFloat(m.monto_disponible || 0) || 0);
  });
  (disponibles || []).forEach(function (m) {
    if (!esMetodoEfectivoNc(m)) return;
    let maxEf = parseFloat(m.monto_disponible || 0) || 0;
    maxEf = Math.max(maxEf, rest);
    apply(m, maxEf);
  });
  if (rest > 0.001) {
    (disponibles || []).some(function (m) {
      if (esMetodoCtaCteNc(m)) return false;
      apply(m, rest);
      return rest <= 0.001;
    });
  }
  return alloc;
}

function leerDevolucionesNotaCreditoFormulario(popup) {
  const out = [];
  if (!popup) return out;
  popup.querySelectorAll('.nc-dev-monto').forEach(function (inp) {
    const monto = Math.round((parseFloat(inp.value || 0) || 0) * 100) / 100;
    if (monto <= 0) return;
    out.push({
      id_metodo_pago: parseInt(inp.getAttribute('data-id-metodo') || 0, 10) || 0,
      codigo_metodo: String(inp.getAttribute('data-codigo') || ''),
      nombre_metodo: String(inp.getAttribute('data-nombre') || 'Pago'),
      monto: monto
    });
  });
  return out;
}

function obtenerAjusteCobroTicket(ticket) {
  const nc = ticket && ticket.nota_credito ? ticket.nota_credito : {};
  const aj = (nc && nc.ajuste_cobro) || (ticket && ticket.ajuste_cobro) || null;
  if (!aj || typeof aj !== 'object') return null;
  if (!aj.aplica && Math.abs(parseFloat(aj.monto || 0) || 0) < 0.01) return null;
  return aj;
}

function totalNotaCreditoConAjuste(ticket, totalItems) {
  totalItems = Math.round((parseFloat(totalItems) || 0) * 100) / 100;
  const nc = ticket && ticket.nota_credito ? ticket.nota_credito : {};
  const aj = obtenerAjusteCobroTicket(ticket);
  if (!aj) return totalItems;
  const itemsMax = parseFloat(nc.items_subtotal_disponible || 0) || 0;
  const totalDisp = parseFloat(nc.total_disponible || 0) || 0;
  if (itemsMax > 0 && Math.abs(totalItems - itemsMax) <= 0.02 && totalDisp > 0) {
    return Math.round(totalDisp * 100) / 100;
  }
  const factor = parseFloat(aj.factor || 1) || 1;
  return Math.round(totalItems * factor * 100) / 100;
}

function textoAjusteCobroNc(aj) {
  if (!aj) return '';
  const pct = parseFloat(aj.porcentaje || 0) || 0;
  const monto = parseFloat(aj.monto || 0) || 0;
  const metodo = String(aj.metodo || '').trim();
  const esDesc = String(aj.sentido || '') === 'descuento' || monto < -0.009;
  const etiqueta = esDesc ? 'Descuento' : 'Recargo';
  const pctTxt = pct > 0 ? (' ' + fmt(pct) + '%') : '';
  const metTxt = metodo ? (' por ' + metodo) : ' por método de pago';
  const signo = monto < 0 ? '-' : '+';
  return etiqueta + pctTxt + metTxt + ' (' + signo + '$' + fmt(Math.abs(monto)) + ')';
}

function actualizarResumenNotaCreditoFormulario(popup, ticket, opciones) {
  if (!popup) return;
  const forzar = !opciones || opciones.forzar !== false;
  const items = leerCantidadesNotaCreditoFormulario(popup);
  let totalItems = 0;
  items.forEach(function (it) {
    totalItems += (parseFloat(it.cantidad) || 0) * (parseFloat(it.precio) || 0);
  });
  totalItems = Math.round(totalItems * 100) / 100;
  const total = totalNotaCreditoConAjuste(ticket, totalItems);
  const metodos = metodosDisponiblesDevolucionTicket(ticket);
  if (forzar) {
    const sugerido = sugerirDevolucionesNc(total, metodos);
    const porClave = {};
    sugerido.forEach(function (d) {
      const id = parseInt(d.id_metodo_pago || 0, 10) || 0;
      porClave[id > 0 ? ('id:' + id) : ('cod:' + String(d.codigo_metodo || ''))] = d.monto;
    });
    popup.querySelectorAll('.nc-dev-monto').forEach(function (inp) {
      const id = parseInt(inp.getAttribute('data-id-metodo') || 0, 10) || 0;
      const cod = String(inp.getAttribute('data-codigo') || '');
      const clave = id > 0 ? ('id:' + id) : ('cod:' + cod);
      const monto = porClave[clave] || 0;
      inp.value = monto > 0 ? String(monto) : '0';
    });
  }

  // Actualizar estado visual de cada fila de producto
  popup.querySelectorAll('tr[data-nc-row]').forEach(function (tr) {
    const inp = tr.querySelector('.nc-cant');
    const btn = tr.querySelector('.nc-btn-toggle');
    const subEl = tr.querySelector('.nc-item-subtotal');
    if (!inp) return;
    const precio = parseFloat(inp.getAttribute('data-precio') || 0) || 0;
    const cant = parseFloat(inp.value || 0) || 0;
    const itemSub = Math.round(cant * precio * 100) / 100;
    if (subEl) subEl.textContent = '$' + fmt(itemSub);

    if (cant > 0.0001) {
      tr.style.background = 'rgba(34, 197, 94, 0.12)';
      tr.style.borderLeft = '4px solid #22c55e';
      if (btn) {
        btn.innerHTML = '<i class="fas fa-check" style="margin-right:3px;"></i> Devolviendo';
        btn.style.background = '#15803d';
        btn.style.borderColor = '#22c55e';
        btn.style.color = '#ffffff';
        btn.setAttribute('title', 'Hacé clic para NO devolver este producto');
      }
    } else {
      tr.style.background = '';
      tr.style.borderLeft = '4px solid transparent';
      if (btn) {
        btn.innerHTML = '<i class="fas fa-plus" style="margin-right:3px;"></i> Devolver';
        btn.style.background = '#334155';
        btn.style.borderColor = '#475569';
        btn.style.color = '#cbd5e1';
        btn.setAttribute('title', 'Hacé clic para devolver este producto completo');
      }
    }
  });

  const devoluciones = leerDevolucionesNotaCreditoFormulario(popup);
  let montoCta = 0;
  let montoCaja = 0;
  let sumaDev = 0;
  devoluciones.forEach(function (d) {
    sumaDev += parseFloat(d.monto) || 0;
    const met = metodos.find(function (m) {
      const idM = parseInt(m.id_metodo_pago || 0, 10) || 0;
      return (idM > 0 && idM === d.id_metodo_pago) || (String(m.codigo_metodo || '') === String(d.codigo_metodo || ''));
    });
    if (esMetodoCtaCteNc(met || d)) montoCta += parseFloat(d.monto) || 0;
    else montoCaja += parseFloat(d.monto) || 0;
  });
  sumaDev = Math.round(sumaDev * 100) / 100;
  montoCta = Math.round(montoCta * 100) / 100;
  montoCaja = Math.round(montoCaja * 100) / 100;

  const elTotal = popup.querySelector('#nc-total');
  const elCta = popup.querySelector('#nc-cta');
  const elCaja = popup.querySelector('#nc-caja');
  const elSuma = popup.querySelector('#nc-dev-suma');
  const elAjuste = popup.querySelector('#nc-ajuste');
  const elItems = popup.querySelector('#nc-items');
  if (elTotal) elTotal.textContent = '$' + fmt(total);
  if (elItems) elItems.textContent = '$' + fmt(totalItems);
  if (elAjuste) {
    const aj = obtenerAjusteCobroTicket(ticket);
    const montoAj = Math.round((total - totalItems) * 100) / 100;
    if (aj && Math.abs(montoAj) >= 0.01) {
      const esDesc = montoAj < 0;
      elAjuste.style.display = '';
      elAjuste.innerHTML = (esDesc ? 'Descuento método de pago: ' : 'Recargo método de pago: ')
        + '<strong>' + (montoAj < 0 ? '-' : '+') + '$' + fmt(Math.abs(montoAj)) + '</strong>'
        + (aj.porcentaje ? ' <span style="color:#94a3b8;">(' + fmt(aj.porcentaje) + '%)</span>' : '');
    } else {
      elAjuste.style.display = 'none';
    }
  }
  if (elCta) elCta.textContent = '$' + fmt(montoCta);
  if (elCaja) elCaja.textContent = '$' + fmt(montoCaja);
  if (elSuma) {
    const ok = Math.abs(sumaDev - total) <= 0.05;
    elSuma.textContent = '$' + fmt(sumaDev);
    elSuma.style.color = ok ? '#86efac' : '#fca5a5';
  }
}

async function abrirNotaCreditoVenta(codigoRaw, ticketPrecargado) {
  if (!turnoActual || !turnoActual.id_turno_caja) {
    await swalCj({ icon: 'warning', title: 'Abrí un turno', text: 'Necesitás un turno abierto para emitir una nota de crédito.' });
    return;
  }

  const codigo = String(codigoRaw || '').trim();
  let ticket = ticketPrecargado && typeof ticketPrecargado === 'object' ? ticketPrecargado : null;
  if (!ticket || !ticket.nota_credito) {
    const res = await api('venta_detalle', { venta_id: codigo || (ticket && ticket.venta_id) || '' });
    if (!res.success || !res.data) {
      await swalCj({ icon: 'error', title: 'Venta no encontrada', text: res.error || 'No se pudo cargar la venta.' });
      return;
    }
    ticket = res.data;
  }

  const ncInfo = ticket.nota_credito || {};
  if (!ncInfo.puede) {
    await swalCj({
      icon: 'info',
      title: 'No se puede emitir nota de crédito',
      text: ncInfo.bloqueo || 'Esta venta no tiene mercadería pendiente de devolver.'
    });
    return;
  }

  const itemsNc = Array.isArray(ncInfo.items) ? ncInfo.items.filter(function (it) {
    return (parseFloat(it.cantidad_disponible || 0) || 0) > 0;
  }) : [];
  if (!itemsNc.length) {
    await swalCj({ icon: 'info', title: 'Sin ítems', text: 'No queda mercadería para devolver en esta venta.' });
    return;
  }

  const numero = parseInt(ticket.numero_venta || 0, 10) || 0;
  const etiqueta = numero > 0 ? ('Venta N° ' + numero) : String(ticket.venta_id || codigo);
  const ctaDisp = parseFloat(ticket.monto_cta_cte_disponible || 0) || 0;
  const notasPrevias = Array.isArray(ticket.notas_credito) ? ticket.notas_credito : [];
  const prevHtml = notasPrevias.length
    ? `<div style="font-size:11px;color:#fdba74;margin-bottom:8px;">Ya hay ${notasPrevias.length} nota${notasPrevias.length === 1 ? '' : 's'} de crédito. Se acredita solo lo que todavía no se devolvió.</div>`
    : '';
  const metodosDev = metodosDisponiblesDevolucionTicket(ticket);
  const metodosDevHtml = metodosDev.length
    ? metodosDev.map(function (m) {
        const id = parseInt(m.id_metodo_pago || 0, 10) || 0;
        const maxOrig = parseFloat(m.monto_disponible || 0) || 0;
        const extraEf = !!m.permite_extra_efectivo || esMetodoEfectivoNc(m);
        const hint = esMetodoCtaCteNc(m)
          ? `máx. $${fmt(maxOrig)} (baja el saldo)`
          : (extraEf ? `podés devolver en efectivo aunque se haya cobrado por otro medio` : `máx. cobrado $${fmt(maxOrig)}`);
        return `<div style="display:flex;gap:8px;align-items:center;justify-content:space-between;">
          <div style="min-width:0;">
            <div style="font-weight:700;color:#e2e8f0;">${escapeHtmlTicket(m.nombre_metodo || 'Pago')}</div>
            <div style="font-size:11px;color:#94a3b8;">${escapeHtmlTicket(hint)}</div>
          </div>
          <input type="number" class="nc-dev-monto" min="0" step="0.01" value="0"
            data-id-metodo="${id}" data-codigo="${escapeHtmlTicket(m.codigo_metodo || '')}"
            data-nombre="${escapeHtmlTicket(m.nombre_metodo || 'Pago')}"
            data-max="${maxOrig}" data-extra-efectivo="${extraEf ? '1' : '0'}" data-cta="${esMetodoCtaCteNc(m) ? '1' : '0'}"
            style="width:110px;text-align:right;padding:4px 6px;border-radius:6px;border:1px solid #475569;background:#0f172a;color:#f8fafc;font-weight:700;" />
        </div>`;
      }).join('')
    : '<div style="font-size:12px;color:#94a3b8;">No hay medios de pago para devolver.</div>';

  const unSoloItem = itemsNc.length === 1;
  const rows = itemsNc.map(function (it, idx) {
    const max = parseFloat(it.cantidad_disponible || 0) || 0;
    const unidad = String(it.unidad || '').trim();
    const precio = parseFloat(it.precio || 0) || 0;
    // Si la venta tiene un único producto, pre-marcarlo; si tiene varios, iniciar en 0 para evitar confusiones
    const cantInicial = unSoloItem ? max : 0;
    const subInicial = Math.round(cantInicial * precio * 100) / 100;
    return `<tr data-nc-row="${idx}" style="border-bottom:1px solid #1f2937;transition:background 0.15s ease;">
      <td style="padding:6px;text-align:center;">
        <button type="button" class="nc-btn-toggle" data-idx="${idx}"
          style="padding:5px 10px;font-size:11px;font-weight:800;border-radius:6px;cursor:pointer;border:1px solid #475569;background:#334155;color:#cbd5e1;white-space:nowrap;">
          ${cantInicial > 0 ? '<i class="fas fa-check" style="margin-right:3px;"></i> Devolviendo' : '<i class="fas fa-plus" style="margin-right:3px;"></i> Devolver'}
        </button>
      </td>
      <td style="padding:6px;color:#93c5fd;font-weight:600;">${escapeHtmlTicket(it.codigo_producto || '')}</td>
      <td style="padding:6px;color:#e2e8f0;font-weight:600;">${escapeHtmlTicket(it.nombre || 'Producto')}</td>
      <td style="padding:6px;color:#94a3b8;text-align:right;">${fmtCantStock(it.cantidad_vendida || 0)}${unidad ? ' ' + escapeHtmlTicket(unidad) : ''}</td>
      <td style="padding:6px;color:#facc15;text-align:right;">$${fmt(precio)}</td>
      <td style="padding:6px;text-align:right;">
        <input type="number" class="nc-cant" data-codigo="${escapeHtmlTicket(it.codigo_producto || '')}" data-max="${max}" data-precio="${precio}"
          value="${cantInicial}" min="0" max="${max}" step="0.001"
          style="width:88px;text-align:right;padding:4px 6px;border-radius:6px;border:1px solid #475569;background:#0f172a;color:#f8fafc;font-weight:700;" />
      </td>
      <td style="padding:6px;color:#86efac;text-align:right;font-weight:700;" class="nc-item-subtotal">$${fmt(subInicial)}</td>
    </tr>`;
  }).join('');

  const html = `
    <div style="text-align:left;">
      <div style="font-size:12px;color:#94a3b8;margin-bottom:8px;">
        ${escapeHtmlTicket(etiqueta)} · ${escapeHtmlTicket(ticket.nombre_cliente || 'Mostrador')}
      </div>
      ${htmlPagosOriginalesNotaCredito(ticket)}
      ${prevHtml}
      <div style="display:flex;gap:8px;margin-bottom:8px;align-items:center;flex-wrap:wrap;">
        <button type="button" id="nc-todo" style="background:#1e3a8a;border:1px solid #3b82f6;color:#bfdbfe;border-radius:6px;padding:6px 12px;font-size:12px;font-weight:700;cursor:pointer;">
          <i class="fas fa-check-double" style="margin-right:4px;"></i> Devolver todo el ticket
        </button>
        <button type="button" id="nc-cero" style="background:#334155;border:1px solid #475569;color:#e2e8f0;border-radius:6px;padding:6px 12px;font-size:12px;cursor:pointer;">
          <i class="fas fa-undo" style="margin-right:4px;"></i> Desmarcar todos (0)
        </button>
        <div style="font-size:11px;color:#94a3b8;margin-left:auto;">
          Tocá el botón <strong>+ Devolver</strong> en el ítem o ingresá la cantidad.
        </div>
      </div>
      <div style="max-height:280px;overflow:auto;border:1px solid #334155;border-radius:8px;margin-bottom:10px;">
        <table style="width:100%;border-collapse:collapse;font-size:12px;">
          <thead>
            <tr style="background:#1f2937;color:#cbd5e1;">
              <th style="text-align:center;padding:7px 6px;width:115px;">Selección</th>
              <th style="text-align:left;padding:7px 6px;">Cod</th>
              <th style="text-align:left;padding:7px 6px;">Artículo</th>
              <th style="text-align:right;padding:7px 6px;">Vendido</th>
              <th style="text-align:right;padding:7px 6px;">Precio</th>
              <th style="text-align:right;padding:7px 6px;width:105px;">Cant. Devolver</th>
              <th style="text-align:right;padding:7px 6px;width:95px;">Subtotal</th>
            </tr>
          </thead>
          <tbody>${rows}</tbody>
        </table>
      </div>
      <div style="font-size:12px;color:#cbd5e1;border:1px solid #334155;border-radius:8px;padding:8px;margin-bottom:10px;display:grid;gap:4px;">
        <div>Subtotal ítems: <strong id="nc-items">$0,00</strong></div>
        <div id="nc-ajuste" style="display:none;color:#fde68a;"></div>
        <div>Total a acreditar: <strong id="nc-total" style="color:#facc15;">$0,00</strong></div>
        <div>Baja cuenta corriente: <strong id="nc-cta">$0,00</strong>${ctaDisp > 0 ? ` <span style="color:#94a3b8;">(máx. $${fmt(ctaDisp)})</span>` : ' <span style="color:#94a3b8;">(esta venta no fue a cta. cte.)</span>'}</div>
        <div>Devolución en caja / otros medios: <strong id="nc-caja">$0,00</strong></div>
      </div>
      <div style="font-size:12px;color:#cbd5e1;border:1px solid #334155;border-radius:8px;padding:8px;margin-bottom:10px;">
        <div style="font-weight:700;color:#e2e8f0;margin-bottom:6px;">¿Cómo se devuelve?</div>
        <div style="font-size:11px;color:#94a3b8;margin-bottom:8px;">Se completa solo según cómo se cobró (cta. cte. primero, después los otros medios). Podés pasar el resto a efectivo.</div>
        <div style="display:grid;gap:8px;">${metodosDevHtml}</div>
        <div style="margin-top:8px;">Suma asignada: <strong id="nc-dev-suma">$0,00</strong> <span style="color:#94a3b8;">(tiene que coincidir con el total)</span></div>
      </div>
      <label style="font-size:12px;color:#94a3b8;">Motivo</label>
      <input id="nc-motivo" type="text" maxlength="500" placeholder="Ej: mercadería en mal estado / error de carga"
        style="width:100%;margin-top:4px;padding:8px;border-radius:8px;border:1px solid #475569;background:#0f172a;color:#f8fafc;" />
    </div>
  `;

  const conf = await swalCj({
    title: 'Nota de crédito',
    html,
    width: 940,
    showCancelButton: true,
    confirmButtonText: 'Confirmar nota de crédito',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#c2410c',
    didOpen: function (popup) {
      const bind = function () { actualizarResumenNotaCreditoFormulario(popup, ticket, { forzar: true }); };

      // Botón individual de devolución por fila
      popup.querySelectorAll('.nc-btn-toggle').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const tr = btn.closest('tr');
          if (!tr) return;
          const inp = tr.querySelector('.nc-cant');
          if (!inp) return;
          const max = parseFloat(inp.getAttribute('data-max') || 0) || 0;
          const cur = parseFloat(inp.value || 0) || 0;
          if (cur > 0.0001) {
            inp.value = '0';
          } else {
            inp.value = String(max);
          }
          bind();
        });
      });

      popup.querySelectorAll('.nc-cant').forEach(function (inp) {
        inp.addEventListener('input', bind);
        inp.addEventListener('change', function () {
          const max = parseFloat(inp.getAttribute('data-max') || 0) || 0;
          let v = parseFloat(inp.value || 0) || 0;
          if (v < 0) v = 0;
          if (v > max) v = max;
          inp.value = v;
          bind();
        });
      });
      popup.querySelectorAll('.nc-dev-monto').forEach(function (inp) {
        inp.addEventListener('input', function () {
          actualizarResumenNotaCreditoFormulario(popup, ticket, { forzar: false });
        });
        inp.addEventListener('change', function () {
          let v = parseFloat(inp.value || 0) || 0;
          if (v < 0) v = 0;
          const extra = inp.getAttribute('data-extra-efectivo') === '1';
          const esCta = inp.getAttribute('data-cta') === '1';
          const max = parseFloat(inp.getAttribute('data-max') || 0) || 0;
          if (!extra && max >= 0 && v > max + 0.001) v = max;
          inp.value = Math.round(v * 100) / 100;
          actualizarResumenNotaCreditoFormulario(popup, ticket, { forzar: false });
        });
      });
      const btnTodo = popup.querySelector('#nc-todo');
      const btnCero = popup.querySelector('#nc-cero');
      if (btnTodo) {
        btnTodo.addEventListener('click', function () {
          popup.querySelectorAll('.nc-cant').forEach(function (inp) {
            inp.value = inp.getAttribute('data-max') || '0';
          });
          bind();
        });
      }
      if (btnCero) {
        btnCero.addEventListener('click', function () {
          popup.querySelectorAll('.nc-cant').forEach(function (inp) { inp.value = '0'; });
          bind();
        });
      }
      bind();
    },
    preConfirm: function () {
      const popup = Swal.getPopup();
      const motivo = String((popup.querySelector('#nc-motivo') || {}).value || '').trim();
      if (!motivo) {
        Swal.showValidationMessage('Indicá un motivo');
        return false;
      }
      const items = leerCantidadesNotaCreditoFormulario(popup).filter(function (it) {
        return (parseFloat(it.cantidad) || 0) > 0;
      });
      if (!items.length) {
        Swal.showValidationMessage('Indicá al menos una cantidad a devolver');
        return false;
      }
      let total = 0;
      items.forEach(function (it) {
        total += (parseFloat(it.cantidad) || 0) * (parseFloat(it.precio) || 0);
      });
      total = totalNotaCreditoConAjuste(ticket, Math.round(total * 100) / 100);
      const devoluciones = leerDevolucionesNotaCreditoFormulario(popup);
      let sumaDev = 0;
      devoluciones.forEach(function (d) { sumaDev += parseFloat(d.monto) || 0; });
      sumaDev = Math.round(sumaDev * 100) / 100;
      if (Math.abs(sumaDev - total) > 0.05) {
        Swal.showValidationMessage('La suma de los medios de devolución tiene que coincidir con el total a acreditar');
        return false;
      }
      return { motivo: motivo, items: items, devoluciones: devoluciones };
    }
  });

  if (!conf.isConfirmed || !conf.value) return;

  const payloadItems = conf.value.items.map(function (it) {
    return { codigo_producto: it.codigo_producto, cantidad: it.cantidad };
  });
  const resNc = await api('nota_credito_venta', {
    venta_id: ticket.venta_id || codigo,
    id_turno_caja: turnoActual.id_turno_caja,
    id_cajero: CAJERO_ACTUAL.id,
    nombre_cajero: turnoActual.nombre_cajero || CAJERO_ACTUAL.nombre,
    motivo: conf.value.motivo,
    items: payloadItems,
    devoluciones: (conf.value.devoluciones || []).map(function (d) {
      return { id_metodo_pago: d.id_metodo_pago, codigo_metodo: d.codigo_metodo, monto: d.monto };
    })
  }, 'POST');

  if (!resNc.success) {
    await swalCj({ icon: 'error', title: 'No se pudo emitir', text: resNc.error || 'Intentá de nuevo.' });
    return;
  }

  const dataNc = resNc.data || {};
  const stockHtml = armarResumenStockHtml(dataNc.stock_restaurado || []);
  const devsNc = Array.isArray(dataNc.devoluciones) ? dataNc.devoluciones : [];
  let msg = `Nota de crédito #${parseInt(dataNc.id_nota_credito || 0, 10) || '-'} por <strong>$${fmt(dataNc.total || 0)}</strong>.`;
  if (devsNc.length) {
    msg += '<br>' + devsNc.map(function (d) {
      const nombre = escapeHtmlTicket(d.nombre_metodo || (d.es_cta_cte ? 'Cuenta corriente' : 'Caja'));
      return `Devolución ${nombre}: <strong>$${fmt(d.monto || 0)}</strong>`;
    }).join('<br>');
  } else {
    if ((parseFloat(dataNc.monto_cta_cte || 0) || 0) > 0) {
      msg += `<br>Cuenta corriente: se bajó <strong>$${fmt(dataNc.monto_cta_cte || 0)}</strong>`;
      if (dataNc.saldo_cta_cte_nuevo !== null && dataNc.saldo_cta_cte_nuevo !== undefined) {
        msg += ` · Nuevo saldo <strong>$${fmt(dataNc.saldo_cta_cte_nuevo)}</strong>`;
      }
      msg += '.';
    }
    if ((parseFloat(dataNc.monto_caja || 0) || 0) > 0) {
      msg += `<br>Devolución en caja: <strong>$${fmt(dataNc.monto_caja || 0)}</strong> (egreso del turno).`;
    }
  }
  if (devsNc.length && dataNc.saldo_cta_cte_nuevo !== null && dataNc.saldo_cta_cte_nuevo !== undefined && (parseFloat(dataNc.monto_cta_cte || 0) || 0) > 0) {
    msg += `<br>Nuevo saldo cta. cte.: <strong>$${fmt(dataNc.saldo_cta_cte_nuevo)}</strong>.`;
  }
  if (stockHtml) {
    msg += `<br><div style="margin-top:8px;text-align:left"><div style="font-size:11px;color:#8b95a8;margin-bottom:4px;">Stock devuelto:</div>${stockHtml}</div>`;
  }

  await swalCj({ icon: 'success', title: 'Nota de crédito emitida', html: msg, confirmButtonText: 'Ver ticket actualizado' });
  cargarEstadoTurno();
  const resTicketNc = await api('venta_detalle', { venta_id: dataNc.venta_id || ticket.venta_id || codigo });
  if (resTicketNc.success && resTicketNc.data) {
    const ticketNc = resTicketNc.data;
    if (tieneValorNumericoTicket(dataNc.saldo_cta_cte_anterior)) {
      ticketNc.saldo_cta_cte_anterior = dataNc.saldo_cta_cte_anterior;
    }
    if (tieneValorNumericoTicket(dataNc.saldo_cta_cte_nuevo)) {
      ticketNc.saldo_cta_cte_nuevo = dataNc.saldo_cta_cte_nuevo;
    }
    if (tieneValorNumericoTicket(dataNc.monto_cta_cte)) {
      ticketNc.monto_cta_cte_nc = dataNc.monto_cta_cte;
    }
    await mostrarTicketVentaCobrada(ticketNc);
  }
}

async function obtenerDetalleLoteIngreso(idLote, idProveedor = 0, idCliente = 0) {
  const params = { idLote };
  if ((parseInt(idProveedor || 0, 10) || 0) > 0) {
    params.idProveedor = parseInt(idProveedor || 0, 10) || 0;
  }
  if ((parseInt(idCliente || 0, 10) || 0) > 0) {
    params.idCliente = parseInt(idCliente || 0, 10) || 0;
  }
  const res = await api('ingreso_lote_detalle', params);
  if (!res.success) return null;
  return res.data || {};
}

function construirDetalleLoteIngresoHtml(detalle, opciones = {}) {
  const data = detalle || {};
  const lote = data.lote || {};
  const items = Array.isArray(data.items) ? data.items : [];
  const totales = data.totales || {};
  const mostrarOrigen = !!opciones.mostrarOrigen;
  const editableCorreccion = !!opciones.editableCorreccion;
  const hayCorreccionGuardada = !editableCorreccion && items.some(function (i) {
    const pesoKg = parseFloat(i.peso_kg || i.pesoKg || 0) || 0;
    const orig = pesoKg > 0 ? pesoKg : (parseFloat(i.cantidad || 0) || 0);
    const corr = i.cantidadCorreccion != null && i.cantidadCorreccion !== ''
      ? parseFloat(i.cantidadCorreccion)
      : orig;
    return Math.abs(corr - orig) >= 0.001;
  });
  const mostrarBalanza = editableCorreccion || hayCorreccionGuardada;

  const textoCantTot = (totales.totalUn > 0 && totales.totalKg > 0)
    ? `${fmtCantStock(totales.totalKg || 0)} kg <span style="font-size:11px;color:#94a3b8;">(${fmtCantStock(totales.totalUn)} bultos)</span>`
    : fmtCantStock(totales.cantidadTotal || 0);

  const fuenteNombre = formatearFuenteLote(lote.fuente_sistema, lote.pc_id);
  const encabezado = `
    <div style="text-align:left; font-size:12px; color:#94a3b8; margin-bottom:10px; line-height:1.5;">
      PC: <strong style="color:#e2e8f0;">${String(lote.pc_id || '-')}</strong>
      &nbsp;·&nbsp; Fuente: <strong style="${fuenteNombre === 'Tablet' ? 'color:#38bdf8;' : (fuenteNombre === 'Cocina' ? 'color:#fbbf24;' : 'color:#e2e8f0;')}">${fuenteNombre === 'Tablet' ? '📱 Tablet' : (fuenteNombre === 'Cocina' ? '🍳 Cocina' : escapeHtmlTicket(fuenteNombre))}</strong>
      &nbsp;·&nbsp; Ítems: <strong style="color:#e2e8f0;">${parseInt(totales.cantidadItems || items.length || 0, 10)}</strong>
      &nbsp;·&nbsp; Cantidad: <strong style="color:#e2e8f0;" id="swal-lote-cant-total">${textoCantTot}</strong>
      &nbsp;·&nbsp; Total lote: <strong style="color:#facc15;" id="swal-lote-total-costo">$${fmt(totales.totalCosto || 0)}</strong>
    </div>
    ${editableCorreccion ? '<div style="text-align:left;font-size:11px;color:#93c5fd;margin:-4px 0 8px;">En <strong>Ternero</strong> ingresa a stock lo de <strong>Balanza</strong> y se liquidan los <strong>Kg Pago (Remito)</strong> al proveedor con la merma reconocida.</div>' : ''}
  `;

  const cuerpo = items.length
    ? `<div style="max-height:320px; overflow:auto; border:1px solid #334155; border-radius:8px;">
        <table style="width:100%; border-collapse:collapse; font-size:12px;">
          <thead>
            <tr style="background:#1f2937; color:#cbd5e1;">
              <th style="text-align:left; padding:8px; border-bottom:1px solid #334155;">Código</th>
              <th style="text-align:left; padding:8px; border-bottom:1px solid #334155;">Artículo</th>
              ${mostrarBalanza ? '<th style="text-align:right; padding:8px; border-bottom:1px solid #334155;">Balanza</th>' : ''}
              <th style="text-align:right; padding:8px; border-bottom:1px solid #334155;">${editableCorreccion || hayCorreccionGuardada ? 'Kg Pago (Remito)' : 'Cantidad'}</th>
              <th style="text-align:right; padding:8px; border-bottom:1px solid #334155;">Mayorista</th>
              <th style="text-align:right; padding:8px; border-bottom:1px solid #334155;">Costo</th>
              <th style="text-align:right; padding:8px; border-bottom:1px solid #334155;">Subtotal</th>
              ${editableCorreccion ? '<th style="width:40px; padding:8px; border-bottom:1px solid #334155;"></th>' : ''}
            </tr>
          </thead>
          <tbody>
            ${items.map(function (i) {
              const idItem = parseInt(i.idItem || i.id_item || 0, 10) || 0;
              const codigo = String(i.codigoProducto || i.codigo_producto || '-');
              const nombre = String(i.nombreProducto || i.nombre_producto || 'Producto');
              const esPagoMerma = (parseInt(i.pago_merma_peso || i.pagoMermaPeso || 0, 10) === 1) || !!i.esPagoMerma || nombre.toUpperCase().includes('TERNER');
              const unidad = String(i.unidad || 'KG').toUpperCase();
              const unidades = parseFloat(i.unidades || 0) || 0;
              const pesoKg = parseFloat(i.peso_kg || i.pesoKg || 0) || 0;
              const cantidadOrig = parseFloat(i.cantidad || 0) || 0;
              const corrRaw = i.cantidadCorreccion != null && i.cantidadCorreccion !== ''
                ? parseFloat(i.cantidadCorreccion)
                : (i.cantidadPago != null ? parseFloat(i.cantidadPago) : (i.cantidadStock != null ? parseFloat(i.cantidadStock) : (pesoKg > 0 ? pesoKg : cantidadOrig)));
              const cantidadPago = (corrRaw > 0 ? corrRaw : (pesoKg > 0 ? pesoKg : cantidadOrig));
              const cantidadStock = esPagoMerma ? (pesoKg > 0 ? pesoKg : cantidadOrig) : cantidadPago;
              const origBaselineKg = pesoKg > 0 ? pesoKg : (cantidadOrig > 0 ? cantidadOrig : cantidadStock);
              const precioMayorista = parseFloat(i.precioMayorista || 0) || 0;
              const precioCosto = parseFloat(i.precioCostoResuelto || i.precioCosto || i.precio_costo || 0) || 0;
              const subtotal = parseFloat(i.subtotalCosto || (cantidadPago * precioCosto) || 0) || 0;
              const origenCosto = String(i.origenCosto || 'sin_costo');
              const ayudaCosto = mostrarOrigen ? `<div style="font-size:10px;color:#94a3b8;">${escapeHtmlTicket(origenCosto)}</div>` : '';

              let txtBalanza = '';
              if (unidad === 'CJ') {
                txtBalanza = `${fmtCantStock(unidades > 0 ? unidades : 1)} <span style="font-size:10px;font-weight:700;color:#93c5fd;">CJ</span>`;
              } else if (unidades > 0) {
                txtBalanza = `${fmtCantStock(unidades)} <span style="font-size:10px;">un</span>`;
              } else if (pesoKg > 0) {
                txtBalanza = `${fmtCantStock(pesoKg)} <span style="font-size:10px;">kg</span>`;
              } else {
                txtBalanza = `${fmtCantStock(cantidadOrig)} <span style="font-size:10px;">${escapeHtmlTicket(unidad.toLowerCase())}</span>`;
              }

              const badgeMerma = esPagoMerma
                ? `<span style="font-size:9px;font-weight:800;background:rgba(239,68,68,0.25);color:#fca5a5;padding:2px 5px;border-radius:4px;border:1px solid rgba(239,68,68,0.5);margin-left:4px;white-space:nowrap;" title="Pago por merma: Stock = Balanza (${origBaselineKg}kg) | Pago = Remito">🥩 MERMA / STOCK BALANZA</span>`
                : '';

              const esManual = parseInt(i.es_manual || (i.origen_peso === 'manual' ? 1 : 0), 10) === 1;
              const badgeModoPeso = esManual
                ? `<span style="font-size:9px;font-weight:700;background:rgba(245,158,11,0.2);color:#fbbf24;padding:2px 5px;border-radius:4px;border:1px solid rgba(245,158,11,0.4);margin-left:4px;white-space:nowrap;" title="Peso ingresado manualmente (teclado/numpad)">⌨️ Manual</span>`
                : `<span style="font-size:9px;font-weight:700;background:rgba(34,197,94,0.15);color:#86efac;padding:2px 5px;border-radius:4px;border:1px solid rgba(34,197,94,0.3);margin-left:4px;white-space:nowrap;" title="Peso capturado desde balanza digital">⚖️ Balanza</span>`;

              const celdaBalanza = mostrarBalanza
                ? `<td style="padding:7px 8px; border-bottom:1px solid #1f2937; color:#94a3b8; text-align:right;">${txtBalanza}</td>`
                : '';
              const cantidadTxt = (unidad === 'CJ')
                ? `${fmtCantStock(cantidadPago)} kg <span style="font-size:10px;color:#94a3b8;">(${fmtCantStock(unidades > 0 ? unidades : 1)} CJ)</span>`
                : (unidad === 'UN' && pesoKg > 0.005
                  ? `${fmtCantStock(cantidadPago)} UN <span style="font-size:10px;color:#94a3b8;">(${fmtCantStock(pesoKg)} kg)</span>`
                  : `${fmtCantStock(cantidadPago)} <span style="font-size:10px;color:#94a3b8;">${escapeHtmlTicket(unidad.toLowerCase())}</span>`);
              const celdaCantidad = editableCorreccion
                ? `<td style="padding:5px 6px; border-bottom:1px solid #1f2937; text-align:right;">
                    <input type="number" class="swal-corr-kg" data-id-item="${idItem}" data-es-merma="${esPagoMerma ? '1' : '0'}" data-es-ternero="${esPagoMerma ? '1' : '0'}" data-precio-costo="${precioCosto}" data-cantidad-orig="${origBaselineKg}"
                      value="${cantidadPago}" step="0.001" min="0.001"
                      title="${esPagoMerma ? 'Kg a pagar al proveedor (al stock entra lo de balanza: ' + origBaselineKg + ' kg)' : 'Kg stock y liquidación'}"
                      style="width:88px;text-align:right;padding:4px 6px;border-radius:6px;border:1px solid ${esPagoMerma ? '#f59e0b' : '#475569'};background:#0f172a;color:#f8fafc;font-weight:700;" />
                  </td>`
                : `<td style="padding:7px 8px; border-bottom:1px solid #1f2937; color:#f8fafc; text-align:right; font-weight:700;">${cantidadTxt}</td>`;
              const celdaEliminar = editableCorreccion
                ? `<td style="padding:5px 6px; border-bottom:1px solid #1f2937; text-align:center;">
                    <button type="button" class="swal-corr-del" data-id-item="${idItem}" title="Eliminar línea duplicada"
                      style="background:#7f1d1d;border:1px solid #b91c1c;color:#fecaca;border-radius:6px;width:28px;height:28px;cursor:pointer;font-weight:800;line-height:1;">✕</button>
                  </td>`
                : '';
              return `<tr data-id-item="${idItem}">
                <td style="padding:7px 8px; border-bottom:1px solid #1f2937; color:#93c5fd;">${escapeHtmlTicket(codigo)}</td>
                <td style="padding:7px 8px; border-bottom:1px solid #1f2937; color:#e2e8f0;">${escapeHtmlTicket(nombre)}${badgeMerma}${badgeModoPeso}</td>
                ${celdaBalanza}
                ${celdaCantidad}
                <td style="padding:7px 8px; border-bottom:1px solid #1f2937; color:#cbd5e1; text-align:right;">${precioMayorista > 0 ? '$' + fmt(precioMayorista) : '-'}</td>
                <td style="padding:7px 8px; border-bottom:1px solid #1f2937; color:#f8fafc; text-align:right; font-weight:700;">${precioCosto > 0 ? '$' + fmt(precioCosto) : '-'}${ayudaCosto}</td>
                <td class="swal-corr-subtotal" style="padding:7px 8px; border-bottom:1px solid #1f2937; color:#facc15; text-align:right; font-weight:700;">$${fmt(subtotal)}</td>
                ${celdaEliminar}
              </tr>`;
            }).join('')}
          </tbody>
        </table>
      </div>`
    : '<div style="color:#94a3b8; font-size:13px;">El lote no tiene ítems activos.</div>';

  return encabezado + cuerpo;
}

async function procesarLoteIngreso(idLote, idProveedorSugerido = 0, idClienteSugerido = 0) {
  if (!idLote) return;
  if (!turnoActual) {
    await swalCj({ icon: 'warning', title: 'Abrí un turno para procesar lotes de ingreso' });
    return;
  }

  const lote = lotesIngresoPendientes.find(function (item) {
    return (parseInt(item.idLote || item.id_lote || 0, 10) || 0) === (parseInt(idLote || 0, 10) || 0);
  }) || null;
  if (lote && reservaTomadaPorOtro(lote)) {
    await swalCj({ icon: 'warning', title: 'Lote tomado', text: `Ese lote ya lo está procesando ${lote.reservado_por_cajero_nombre || 'otro cajero'}.` });
    await cargarLotesIngresoPendientes();
    return;
  }

  const reserva = await reservarLoteIngreso(idLote);
  if (!reserva.success) {
    await swalCj({ icon: 'warning', title: 'Lote tomado', text: reserva.error || 'Ese lote ya está reservado por otro cajero.' });
    await cargarLotesIngresoPendientes();
    return;
  }
  loteIngresoReservadoId = idLote;

  let loteProcesado = false;

  const [provResLegacy, provResBuscar, cliResLegacy, cliResBuscar, ubiRes] = await Promise.all([
    api('proveedores'),
    api('buscar_proveedores', { query: '', limit: 500 }),
    api('clientes'),
    api('buscar_clientes', { query: '', limit: 500 }),
    api('ubicaciones_stock')
  ]);

  const proveedores = [
    ...extraerListaDesdeRespuesta(provResLegacy, ['proveedores']),
    ...extraerListaDesdeRespuesta(provResBuscar, ['proveedores']),
  ];
  const proveedoresUnicos = [];
  const seenProv = new Set();
  proveedores.forEach(function (p) {
    const id = parseInt(p.idProveedor || p.id || 0) || 0;
    if (!id || seenProv.has(id)) return;
    seenProv.add(id);
    proveedoresUnicos.push(p);
  });

  const clientes = [
    ...extraerListaDesdeRespuesta(cliResLegacy, ['clientes']),
    ...extraerListaDesdeRespuesta(cliResBuscar, ['clientes']),
  ];
  const clientesUnicos = [];
  const seenCli = new Set();
  clientes.forEach(function (c) {
    const id = parseInt(c.idCliente || c.id || 0) || 0;
    if (!id || seenCli.has(id)) return;
    seenCli.add(id);
    clientesUnicos.push(c);
  });

  const ubicaciones = extraerListaDesdeRespuesta(ubiRes, ['ubicaciones']);

  if ((!proveedoresUnicos.length && !clientesUnicos.length) || !ubicaciones.length) {
    await swalCj({ icon: 'error', title: 'Faltan datos para procesar', text: 'Revisá proveedores, sucursales y depósitos en el sistema.' });
    return;
  }

  try {
    let detalleData = await obtenerDetalleLoteIngreso(idLote);
    if (!detalleData || !detalleData.lote) {
      await swalCj({ icon: 'error', title: 'No se pudo cargar el lote' });
      return;
    }
    const loteDetalle = detalleData.lote || {};
    let tipoEntidadActual = String(loteDetalle.tipo_entidad || ((loteDetalle.idCliente > 0 || idClienteSugerido > 0) ? 'cliente' : 'proveedor'));
    let idProvInicial = parseInt(loteDetalle.idProveedor || 0, 10) || 0;
    let idCliInicial = parseInt(loteDetalle.idCliente || 0, 10) || 0;

    if (idProvInicial <= 0 && idProveedorSugerido > 0) {
      idProvInicial = parseInt(idProveedorSugerido, 10) || 0;
    }
    if (idCliInicial <= 0 && idClienteSugerido > 0) {
      idCliInicial = parseInt(idClienteSugerido, 10) || 0;
      tipoEntidadActual = 'cliente';
    }

    if (tipoEntidadActual === 'cliente' && idCliInicial > 0) {
      const detalleConCli = await obtenerDetalleLoteIngreso(idLote, 0, idCliInicial);
      if (detalleConCli && detalleConCli.items) {
        detalleData = detalleConCli;
      }
    } else if (idProvInicial > 0) {
      const detalleConProv = await obtenerDetalleLoteIngreso(idLote, idProvInicial, 0);
      if (detalleConProv && detalleConProv.items) {
        detalleData = detalleConProv;
      }
    }

    const itemsDetalle = Array.isArray(detalleData.items) ? detalleData.items : [];
    let itemsDetalleResueltos = itemsDetalle.slice();

    const optPlaceholderProv = `<option value="0" ${idProvInicial === 0 ? 'selected' : ''}>-- Seleccioná un prestador / proveedor --</option>`;
    const proveedoresOptions = optPlaceholderProv + proveedoresUnicos.map(function (p) {
      const id = parseInt(p.idProveedor || p.id || 0) || 0;
      const nombre = String(p.nombre || p.razonSocial || p.razon_social || ('Proveedor #' + id));
      const isSel = (id === idProvInicial) ? 'selected' : '';
      return `<option value="${id}" ${isSel}>${escapeHtmlTicket(nombre)}</option>`;
    }).join('');

    const optPlaceholderCli = `<option value="0" ${idCliInicial === 0 ? 'selected' : ''}>-- Seleccioná sucursal o cliente --</option>`;
    const clientesOptions = optPlaceholderCli + clientesUnicos.map(function (c) {
      const id = parseInt(c.idCliente || c.id || 0) || 0;
      const nombre = String(c.nombre || c.razonSocial || c.razon_social || ('Cliente #' + id));
      const isSel = (id === idCliInicial) ? 'selected' : '';
      return `<option value="${id}" ${isSel}>${escapeHtmlTicket(nombre)}</option>`;
    }).join('');

    const ubicacionesOptions = ubicaciones.map(function (u) {
      const id = parseInt(u.idUbicacion || u.id || 0) || 0;
      const nombre = String(u.nombre || u.descripcion || ('Depósito #' + id));
      return `<option value="${id}">${escapeHtmlTicket(nombre)}</option>`;
    }).join('');

    const quirogaClients = clientesUnicos.filter(function (c) {
      const id = parseInt(c.idCliente || c.id || 0) || 0;
      const nom = String(c.nombre || c.razonSocial || '').toUpperCase();
      return id === 25 || id === 67 || id === 453 || nom.includes('QUIROGA');
    });

    const modal = await swalCj({
      title: `<div style="display:flex;align-items:center;justify-content:center;gap:8px;font-size:20px;font-weight:800;color:#f8fafc;">
        <span>📦</span> Procesar Lote <span style="color:#60a5fa;">#${idLote}</span>
      </div>`,
      html: `
      <div style="text-align:left;display:flex;flex-direction:column;gap:12px;">
        <!-- Selector Tipo Operación: Compra Proveedor vs Devolución Sucursal -->
        <div style="display:flex;gap:8px;background:#0f172a;padding:4px;border-radius:8px;border:1px solid #334155;">
          <button type="button" id="swal-tab-prov" style="flex:1;padding:8px 12px;border-radius:6px;font-size:13px;font-weight:700;cursor:pointer;transition:all 0.2s;border:none;">
            🏢 Compra a Proveedor
          </button>
          <button type="button" id="swal-tab-cli" style="flex:1;padding:8px 12px;border-radius:6px;font-size:13px;font-weight:700;cursor:pointer;transition:all 0.2s;border:none;">
            🔄 Devolución Sucursal / Quiroga
          </button>
        </div>

        <!-- Fila de Selección: Entidad y Depósito -->
        <div style="display:grid;grid-template-columns:1.15fr 0.85fr;gap:12px;">
          <!-- Tarjeta Proveedor -->
          <div id="swal-card-prov" style="background:linear-gradient(135deg, rgba(30,58,138,0.3) 0%, rgba(15,23,42,0.7) 100%);border:1px solid #3b82f6;border-radius:10px;padding:12px;display:flex;flex-direction:column;gap:8px;">
            <div style="display:flex;align-items:center;justify-content:space-between;">
              <label style="font-size:12px;font-weight:700;color:#93c5fd;display:flex;align-items:center;gap:6px;">
                <span>🏢</span> Proveedor / Prestador
              </label>
              <div style="display:flex;align-items:center;gap:6px;">
                <span id="swal-prov-count" style="font-size:10px;color:#93c5fd;background:rgba(59,130,246,0.25);padding:2px 6px;border-radius:4px;font-weight:600;">
                  ${proveedoresUnicos.length} disp.
                </span>
              </div>
            </div>
            
            <div style="position:relative;">
              <input type="text" id="swal-prov-search" placeholder="🔍 Buscar proveedor por nombre o ID..." autocomplete="off"
                style="width:100%;box-sizing:border-box;padding:6px 10px 6px 28px;font-size:12px;border-radius:6px;border:1px solid #3b82f6;background:#090d16;color:#f8fafc;outline:none;" />
              <span style="position:absolute;left:8px;top:50%;transform:translateY(-50%);font-size:12px;color:#60a5fa;pointer-events:none;">🔍</span>
            </div>

            <select id="swal-prov" class="swal2-input" style="margin:0;width:100%;box-sizing:border-box;background:#090d16;color:#f8fafc;border:1px solid #2563eb;border-radius:6px;padding:6px 8px;font-size:12px;font-weight:600;">
              ${proveedoresOptions}
            </select>
          </div>

          <!-- Tarjeta Sucursal / Cliente (Devolución) -->
          <div id="swal-card-cli" style="display:none;background:linear-gradient(135deg, rgba(127,29,29,0.3) 0%, rgba(15,23,42,0.7) 100%);border:1px solid #ef4444;border-radius:10px;padding:12px;display:flex;flex-direction:column;gap:8px;">
            <div style="display:flex;align-items:center;justify-content:space-between;">
              <label style="font-size:12px;font-weight:700;color:#fca5a5;display:flex;align-items:center;gap:6px;">
                <span>🔄</span> Sucursal que devuelve (Quiroga)
              </label>
              <div style="display:flex;align-items:center;gap:6px;">
                <button type="button" id="swal-btn-ver-cta-cli" style="background:#450a0a;border:1px solid #ef4444;color:#fecaca;border-radius:4px;padding:2px 6px;font-size:10px;font-weight:700;cursor:pointer;" title="Consultar cuenta corriente de esta sucursal">
                  Ver Cta. Cte.
                </button>
                <span id="swal-cli-count" style="font-size:10px;color:#fca5a5;background:rgba(239,68,68,0.25);padding:2px 6px;border-radius:4px;font-weight:600;">
                  ${clientesUnicos.length} disp.
                </span>
              </div>
            </div>

            ${quirogaClients.length ? `
            <div style="display:flex;flex-wrap:wrap;gap:4px;align-items:center;">
              <span style="font-size:10px;font-weight:700;color:#fca5a5;">Quiroga:</span>
              ${quirogaClients.map(function(c) {
                const id = parseInt(c.idCliente || c.id || 0);
                const nom = String(c.nombre || c.razonSocial || 'Quiroga').trim();
                return `<button type="button" class="swal-quiroga-chip" data-id-cli="${id}" style="background:#7f1d1d;border:1px solid #ef4444;color:#fee2e2;border-radius:4px;padding:2px 7px;font-size:10px;font-weight:700;cursor:pointer;line-height:1.2;">🥩 ${escapeHtmlTicket(nom)}</button>`;
              }).join('')}
            </div>` : ''}
            
            <div style="position:relative;">
              <input type="text" id="swal-cli-search" placeholder="🔍 Buscar sucursal o cliente..." autocomplete="off"
                style="width:100%;box-sizing:border-box;padding:6px 10px 6px 28px;font-size:12px;border-radius:6px;border:1px solid #ef4444;background:#090d16;color:#f8fafc;outline:none;" />
              <span style="position:absolute;left:8px;top:50%;transform:translateY(-50%);font-size:12px;color:#f87171;pointer-events:none;">🔍</span>
            </div>

            <select id="swal-cli" class="swal2-input" style="margin:0;width:100%;box-sizing:border-box;background:#090d16;color:#f8fafc;border:1px solid #dc2626;border-radius:6px;padding:6px 8px;font-size:12px;font-weight:600;">
              ${clientesOptions}
            </select>
          </div>

          <!-- Tarjeta Depósito y Efecto -->
          <div style="background:linear-gradient(135deg, rgba(6,78,59,0.3) 0%, rgba(15,23,42,0.7) 100%);border:1px solid #10b981;border-radius:10px;padding:12px;display:flex;flex-direction:column;gap:8px;">
            <label style="font-size:12px;font-weight:700;color:#6ee7b7;display:flex;align-items:center;gap:6px;">
              <span>🏬</span> Depósito destino (+Stock)
            </label>
            <select id="swal-ubi" class="swal2-input" style="margin:0;width:100%;box-sizing:border-box;background:#090d16;color:#f8fafc;border:1px solid #059669;border-radius:6px;padding:6px 8px;font-size:12px;font-weight:600;">
              ${ubicacionesOptions}
            </select>

            <div id="swal-info-efecto" style="margin-top:auto;display:flex;align-items:center;justify-content:space-between;padding:5px 8px;background:rgba(15,23,42,0.6);border:1px solid #065f46;border-radius:6px;">
              <span style="font-size:11px;color:#a7f3d0;">Cta. Cte:</span>
              <strong id="swal-label-efecto" style="font-size:11px;color:#38bdf8;">📒 Cuenta Corriente Proveedor</strong>
            </div>
          </div>
        </div>

        <!-- Observación compacta -->
        <div style="background:#0f172a;border:1px solid #334155;border-radius:8px;padding:8px 10px;display:flex;align-items:center;gap:8px;">
          <label style="font-size:11px;color:#94a3b8;white-space:nowrap;">Observación:</label>
          <input type="text" id="swal-obs" placeholder="Lote procesado por cajero (opcional)" style="width:100%;box-sizing:border-box;padding:4px 8px;font-size:12px;background:#1e293b;border:1px solid #475569;border-radius:4px;color:#f8fafc;outline:none;" />
        </div>

        <!-- Vista previa del lote con tabla de ítems -->
        <div id="swal-lote-preview" style="margin-top:2px;"></div>

        <!-- Guardar correcciones y proveedor/sucursal sin procesar -->
        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:6px;padding-top:6px;border-top:1px solid #334155;">
          <small style="color:#94a3b8;font-size:11px;">Podés guardar los kg corregidos y la sucursal/proveedor sin procesar todavía el lote:</small>
          <button type="button" id="swal-btn-guardar-corr" style="background:#0284c7;color:#fff;border:none;border-radius:6px;padding:5px 12px;font-size:12px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:5px;">
            <span>💾</span> Guardar correcciones
          </button>
        </div>
      </div>
    `,
    showCancelButton: true,
    confirmButtonText: '✓ Procesar ingreso',
    cancelButtonText: 'Cancelar',
    focusConfirm: false,
    width: Math.min(940, window.innerWidth - 24),
    didOpen: () => {
      const tabProv = document.getElementById('swal-tab-prov');
      const tabCli = document.getElementById('swal-tab-cli');
      const cardProv = document.getElementById('swal-card-prov');
      const cardCli = document.getElementById('swal-card-cli');
      const labelEfecto = document.getElementById('swal-label-efecto');

      const selectProveedor = document.getElementById('swal-prov');
      const searchProv = document.getElementById('swal-prov-search');
      const countBadgeProv = document.getElementById('swal-prov-count');

      const selectCliente = document.getElementById('swal-cli');
      const searchCli = document.getElementById('swal-cli-search');
      const countBadgeCli = document.getElementById('swal-cli-count');
      const btnVerCtaCli = document.getElementById('swal-btn-ver-cta-cli');

      const preview = document.getElementById('swal-lote-preview');
      const btnGuardarCorr = document.getElementById('swal-btn-guardar-corr');

      if (selectProveedor) {
        selectProveedor.value = (idProvInicial > 0) ? String(idProvInicial) : '0';
      }
      if (selectCliente) {
        selectCliente.value = (idCliInicial > 0) ? String(idCliInicial) : '0';
      }

      function setModo(modo) {
        tipoEntidadActual = modo;
        if (modo === 'cliente') {
          if (tabCli) { tabCli.style.background = '#991b1b'; tabCli.style.color = '#fff'; }
          if (tabProv) { tabProv.style.background = 'transparent'; tabProv.style.color = '#94a3b8'; }
          if (cardProv) cardProv.style.display = 'none';
          if (cardCli) cardCli.style.display = 'flex';
          if (labelEfecto) {
            labelEfecto.innerHTML = '<span style="color:#86efac;">💳 Descuenta Deuda Sucursal</span>';
          }
        } else {
          if (tabProv) { tabProv.style.background = '#1e3a8a'; tabProv.style.color = '#fff'; }
          if (tabCli) { tabCli.style.background = 'transparent'; tabCli.style.color = '#94a3b8'; }
          if (cardCli) cardCli.style.display = 'none';
          if (cardProv) cardProv.style.display = 'flex';
          if (labelEfecto) {
            labelEfecto.innerHTML = '<span style="color:#38bdf8;">📒 Cuenta Corriente Proveedor</span>';
          }
        }
        refrescarPreview();
      }

      if (tabProv) tabProv.addEventListener('click', () => setModo('proveedor'));
      if (tabCli) tabCli.addEventListener('click', () => setModo('cliente'));
      setModo(tipoEntidadActual);

      // Quiroga chips
      document.querySelectorAll('.swal-quiroga-chip').forEach(function(btn) {
        btn.addEventListener('click', function() {
          const idCli = btn.getAttribute('data-id-cli');
          if (selectCliente && idCli) {
            selectCliente.value = idCli;
            refrescarPreview();
          }
        });
      });

      // Ver Cta Cte Cliente
      if (btnVerCtaCli) {
        btnVerCtaCli.addEventListener('click', function() {
          const idCliSel = parseInt(selectCliente ? selectCliente.value : 0, 10) || 0;
          if (idCliSel > 0 && typeof abrirConsultaCtaCteCliente === 'function') {
            abrirConsultaCtaCteCliente(idCliSel);
          } else {
            swalCj({ icon: 'info', title: 'Seleccioná una sucursal o cliente primero' });
          }
        });
      }

      // Render inicial inmediato con los datos ya cargados
      if (preview) {
        preview.innerHTML = construirDetalleLoteIngresoHtml(detalleData, { mostrarOrigen: true, editableCorreccion: true });
        bindInputsCorreccion();
      }

      // Handler para guardar correcciones sin procesar
      if (btnGuardarCorr) {
        btnGuardarCorr.addEventListener('click', async function () {
          const idProvSel = parseInt(selectProveedor ? selectProveedor.value : 0, 10) || 0;
          const idCliSel = parseInt(selectCliente ? selectCliente.value : 0, 10) || 0;
          const corrs = [];
          document.querySelectorAll('.swal-corr-kg').forEach(function (inp) {
            const idItem = parseInt(inp.getAttribute('data-id-item') || 0, 10) || 0;
            const val = parseFloat(String(inp.value || '0').replace(',', '.')) || 0;
            if (idItem > 0 && val > 0) {
              corrs.push({ idItem: idItem, cantidadCorreccion: parseFloat(val.toFixed(3)) });
            }
          });
          btnGuardarCorr.disabled = true;
          btnGuardarCorr.textContent = 'Guardando...';
          try {
            const resSave = await api('ingreso_lote_guardar_correcciones', {
              idLote: idLote,
              tipo_entidad: tipoEntidadActual,
              idProveedor: (tipoEntidadActual === 'proveedor' && idProvSel > 0) ? idProvSel : null,
              idCliente: (tipoEntidadActual === 'cliente' && idCliSel > 0) ? idCliSel : null,
              correcciones: corrs
            }, 'POST');
            if (resSave && resSave.success) {
              await swalCj({
                icon: 'success',
                title: 'Correcciones guardadas',
                text: `Se guardaron las correcciones y la entidad para el Lote #${idLote}.`,
                timer: 1500,
                showConfirmButton: false
              });
              await cargarLotesIngresoPendientes();
              await refrescarPreview();
            } else {
              await swalCj({ icon: 'error', title: resSave?.error || 'No se pudieron guardar las correcciones' });
            }
          } catch (err) {
            await swalCj({ icon: 'error', title: 'Error al guardar', text: err?.message || String(err) });
          } finally {
            btnGuardarCorr.disabled = false;
            btnGuardarCorr.innerHTML = '<span>💾</span> Guardar correcciones';
          }
        });
      }

      // Buscador en tiempo real de proveedores
      if (searchProv && selectProveedor) {
        searchProv.addEventListener('input', function () {
          const term = String(searchProv.value || '').toLowerCase().trim();
          let visibleCount = 0;
          let firstVisible = null;

          Array.from(selectProveedor.options).forEach(function (opt) {
            const txt = (opt.textContent || '').toLowerCase();
            const match = !term || txt.includes(term);
            opt.hidden = !match;
            opt.style.display = match ? '' : 'none';
            if (match) {
              visibleCount++;
              if (!firstVisible) firstVisible = opt;
            }
          });

          if (countBadgeProv) {
            countBadgeProv.textContent = `${visibleCount} disp.`;
          }

          if (selectProveedor.selectedOptions.length && selectProveedor.selectedOptions[0].hidden && firstVisible) {
            selectProveedor.value = firstVisible.value;
            refrescarPreview();
          }
        });

        searchProv.addEventListener('keydown', function (ev) {
          if (ev.key === 'Enter') {
            ev.preventDefault();
            const firstVisible = Array.from(selectProveedor.options).find(opt => !opt.hidden);
            if (firstVisible) {
              selectProveedor.value = firstVisible.value;
              refrescarPreview();
              selectProveedor.focus();
            }
          }
        });
      }

      // Buscador en tiempo real de clientes / sucursales
      if (searchCli && selectCliente) {
        searchCli.addEventListener('input', function () {
          const term = String(searchCli.value || '').toLowerCase().trim();
          let visibleCount = 0;
          let firstVisible = null;

          Array.from(selectCliente.options).forEach(function (opt) {
            const txt = (opt.textContent || '').toLowerCase();
            const match = !term || txt.includes(term);
            opt.hidden = !match;
            opt.style.display = match ? '' : 'none';
            if (match) {
              visibleCount++;
              if (!firstVisible) firstVisible = opt;
            }
          });

          if (countBadgeCli) {
            countBadgeCli.textContent = `${visibleCount} disp.`;
          }

          if (selectCliente.selectedOptions.length && selectCliente.selectedOptions[0].hidden && firstVisible) {
            selectCliente.value = firstVisible.value;
            refrescarPreview();
          }
        });

        searchCli.addEventListener('keydown', function (ev) {
          if (ev.key === 'Enter') {
            ev.preventDefault();
            const firstVisible = Array.from(selectCliente.options).find(opt => !opt.hidden);
            if (firstVisible) {
              selectCliente.value = firstVisible.value;
              refrescarPreview();
              selectCliente.focus();
            }
          }
        });
      }

      function recalcularTotalesCorreccion() {
        let cantTotalStock = 0;
        let cantTotalPago = 0;
        let costoTotal = 0;
        let hayTernero = false;

        document.querySelectorAll('.swal-corr-kg').forEach(function (input) {
          const esTernero = input.getAttribute('data-es-ternero') === '1';
          if (esTernero) hayTernero = true;
          const kgPago = parseFloat(String(input.value || '0').replace(',', '.')) || 0;
          const orig = parseFloat(input.getAttribute('data-cantidad-orig') || 0) || 0;
          const precio = parseFloat(input.getAttribute('data-precio-costo') || 0) || 0;
          const subtotal = kgPago * precio;

          const kgStock = esTernero ? orig : kgPago;
          cantTotalStock += kgStock;
          cantTotalPago += kgPago;
          costoTotal += subtotal;

          const fila = input.closest('tr');
          const celdaSub = fila ? fila.querySelector('.swal-corr-subtotal') : null;
          if (celdaSub) celdaSub.textContent = '$' + fmt(subtotal);
          input.style.borderColor = Math.abs(kgPago - orig) >= 0.001 ? '#f59e0b' : (esTernero ? '#f59e0b' : '#475569');
        });

        const elCant = document.getElementById('swal-lote-cant-total');
        const elCosto = document.getElementById('swal-lote-total-costo');
        if (elCant) {
          if (hayTernero) {
            elCant.innerHTML = `${fmtCantStock(cantTotalStock)} kg <span style="font-size:10px;color:#94a3b8;">(Stock Balanza)</span> · <span style="color:#fca5a5;">${fmtCantStock(cantTotalPago)} kg</span> <span style="font-size:10px;color:#fca5a5;">(Pago Prov)</span>`;
          } else {
            elCant.textContent = fmtCantStock(cantTotalStock);
          }
        }
        if (elCosto) elCosto.textContent = '$' + fmt(costoTotal);
      }

      function bindInputsCorreccion() {
        document.querySelectorAll('.swal-corr-kg').forEach(function (input) {
          input.addEventListener('input', recalcularTotalesCorreccion);
          input.addEventListener('change', recalcularTotalesCorreccion);
        });
        document.querySelectorAll('.swal-corr-del').forEach(function (btn) {
          btn.addEventListener('click', async function (ev) {
            ev.preventDefault();
            ev.stopPropagation();
            const idItem = parseInt(btn.getAttribute('data-id-item') || 0, 10) || 0;
            if (!idItem) return;
            const filasRestantes = document.querySelectorAll('#swal-lote-preview tr[data-id-item]').length;
            const fila = btn.closest('tr');
            const nombre = fila ? String(fila.children[1]?.textContent || 'línea').trim() : 'línea';
            const esUltimo = (filasRestantes <= 1);
            const msgConfirm = esUltimo
              ? '¿Eliminar la última línea "' + nombre + '" del lote?\nAl no quedar ítems, el lote se descartará.'
              : '¿Eliminar la línea "' + nombre + '" del lote?\n(Sirve para sacar duplicados)';
            if (!window.confirm(msgConfirm)) {
              return;
            }
            btn.disabled = true;
            const quitar = await api('ingreso_lote_quitar_item', { idLote, idItem }, 'POST');
            if (!quitar || !quitar.success) {
              btn.disabled = false;
              window.alert(quitar?.error || quitar?.data?.mensaje || 'No se pudo eliminar la línea');
              return;
            }
            if (quitar?.data?.loteEliminado || esUltimo) {
              Swal.close();
              await swalCj({ icon: 'info', title: `Lote #${idLote} descartado`, text: 'Se eliminaron todos los ítems del lote.', timer: 1600, showConfirmButton: false });
              await cargarLotesIngresoPendientes();
              return;
            }
            await refrescarPreview();
            await cargarLotesIngresoPendientes();
          });
        });
        recalcularTotalesCorreccion();
      }

      async function refrescarPreview() {
        if (!preview) return;
        try {
          const idProveedorActual = (tipoEntidadActual === 'proveedor') ? (parseInt(selectProveedor ? selectProveedor.value : 0, 10) || 0) : 0;
          const idClienteActual = (tipoEntidadActual === 'cliente') ? (parseInt(selectCliente ? selectCliente.value : 0, 10) || 0) : 0;
          const typedMap = {};
          document.querySelectorAll('.swal-corr-kg').forEach(function (inp) {
            const idIt = inp.getAttribute('data-id-item');
            if (idIt) typedMap[idIt] = inp.value;
          });

          let detalleActual = null;
          try {
            detalleActual = await obtenerDetalleLoteIngreso(idLote, idProveedorActual, idClienteActual);
          } catch (err) {
            console.error('Error cargando detalle lote:', err);
          }
          const detalleFinal = (detalleActual && detalleActual.items) ? detalleActual : (detalleData || {});
          itemsDetalleResueltos = Array.isArray(detalleFinal.items) ? detalleFinal.items : [];
          preview.innerHTML = construirDetalleLoteIngresoHtml(detalleFinal, { mostrarOrigen: true, editableCorreccion: true });

          if (Object.keys(typedMap).length > 0) {
            document.querySelectorAll('.swal-corr-kg').forEach(function (inp) {
              const idIt = inp.getAttribute('data-id-item');
              if (idIt && typedMap[idIt] !== undefined) {
                inp.value = typedMap[idIt];
              }
            });
          }

          bindInputsCorreccion();
        } catch (e) {
          console.error('Error renderizando preview:', e);
          preview.innerHTML = construirDetalleLoteIngresoHtml(detalleData, { mostrarOrigen: true, editableCorreccion: true });
          bindInputsCorreccion();
        }
      }

      if (selectProveedor) {
        selectProveedor.addEventListener('change', refrescarPreview);
      }
      if (selectCliente) {
        selectCliente.addEventListener('change', refrescarPreview);
      }
    },
    preConfirm: () => {
      const tipoEntidad = tipoEntidadActual === 'cliente' ? 'cliente' : 'proveedor';
      const idProveedor = tipoEntidad === 'proveedor' ? (parseInt(document.getElementById('swal-prov')?.value || 0) || 0) : 0;
      const idCliente = tipoEntidad === 'cliente' ? (parseInt(document.getElementById('swal-cli')?.value || 0) || 0) : 0;
      const idUbicacion = parseInt(document.getElementById('swal-ubi')?.value || 0) || 0;
      const observacion = String(document.getElementById('swal-obs')?.value || '').trim();
      const metodoPago = 'ctacte';

      if (tipoEntidad === 'proveedor' && !idProveedor) {
        Swal.showValidationMessage('Seleccioná un proveedor');
        return false;
      }
      if (tipoEntidad === 'cliente' && !idCliente) {
        Swal.showValidationMessage('Seleccioná la sucursal o cliente que devuelve la mercadería');
        return false;
      }
      if (!idUbicacion) {
        Swal.showValidationMessage('Seleccioná el depósito destino');
        return false;
      }
      const correcciones = [];
      const inputsCorr = document.querySelectorAll('.swal-corr-kg');
      if (!inputsCorr.length) {
        Swal.showValidationMessage('El lote no tiene ítems. Eliminá el lote o agregá artículos con Editar lote.');
        return false;
      }
      for (const input of inputsCorr) {
        const idItem = parseInt(input.getAttribute('data-id-item') || 0, 10) || 0;
        const cantidadCorreccion = parseFloat(String(input.value || '0').replace(',', '.')) || 0;
        if (idItem <= 0) continue;
        if (!(cantidadCorreccion > 0)) {
          Swal.showValidationMessage('La cantidad de corrección (kg stock) debe ser mayor a 0 en todos los ítems');
          return false;
        }
        correcciones.push({ idItem, cantidadCorreccion: parseFloat(cantidadCorreccion.toFixed(3)) });
      }
      if (!correcciones.length) {
        Swal.showValidationMessage('El lote no tiene ítems para procesar');
        return false;
      }
      return { tipoEntidad, idProveedor, idCliente, idUbicacion, observacion, metodoPago, correcciones };
    }
  });

  if (!modal.isConfirmed || !modal.value) return;

  let saldoClienteAntes = null;
  let saldoProveedorAntes = null;

  if (modal.value.tipoEntidad === 'cliente' && modal.value.idCliente > 0) {
    try {
      const saldoCliRes = await api('ctacte_cliente_info', { idCliente: modal.value.idCliente });
      if (saldoCliRes.success && saldoCliRes.data) {
        saldoClienteAntes = saldoCliRes.data;
      }
    } catch (e) {}
  } else if (modal.value.metodoPago && modal.value.idProveedor > 0) {
    try {
      const saldoAntesRes = await api('ctacte_proveedor_info', { idProveedor: modal.value.idProveedor });
      if (saldoAntesRes.success) saldoProveedorAntes = saldoAntesRes.data;
    } catch (e) {}
  }

  const clienteSeleccionado = clientesUnicos.find(function (c) {
    const id = parseInt(c.idCliente || c.id || 0) || 0;
    return id === modal.value.idCliente;
  }) || null;
  const proveedorSeleccionado = proveedoresUnicos.find(function (p) {
    const id = parseInt(p.idProveedor || p.id || 0) || 0;
    return id === modal.value.idProveedor;
  }) || null;
  const ubicacionSeleccionada = ubicaciones.find(function (u) {
    const id = parseInt(u.idUbicacion || u.id || 0) || 0;
    return id === modal.value.idUbicacion;
  }) || null;

  const mapaCorr = {};
  (modal.value.correcciones || []).forEach(function (c) {
    mapaCorr[parseInt(c.idItem, 10)] = parseFloat(c.cantidadCorreccion) || 0;
  });
  itemsDetalleResueltos = (itemsDetalleResueltos || []).map(function (it) {
    const idItem = parseInt(it.idItem || it.id_item || 0, 10) || 0;
    const nombre = String(it.nombreProducto || it.nombre_producto || '');
    const esTernero = nombre.toUpperCase().includes('TERNER');
    const cantidadOrig = parseFloat(it.cantidad || 0) || 0;
    const cantidadPago = mapaCorr[idItem] != null ? mapaCorr[idItem] : cantidadOrig;
    const cantidadStock = esTernero ? cantidadOrig : cantidadPago;
    const precioCosto = parseFloat(it.precioCostoResuelto || it.precioCosto || 0) || 0;
    return Object.assign({}, it, {
      esTernero: esTernero,
      cantidadBalanza: cantidadOrig,
      cantidadPago: cantidadPago,
      cantidadCorreccion: cantidadPago,
      cantidadStock: cantidadStock,
      subtotalCosto: parseFloat((cantidadPago * precioCosto).toFixed(2)),
    });
  });

  const res = await api('ingreso_lote_procesar', {
    idLote,
    tipo_entidad:           modal.value.tipoEntidad,
    idProveedor:            modal.value.idProveedor || 0,
    idCliente:              modal.value.idCliente || 0,
    idUbicacion:            modal.value.idUbicacion,
    idUsuario:              CAJERO_ACTUAL.id || 1,
    nombre_cajero:          nombreCajeroReserva(),
    observacion:            modal.value.observacion || '',
    metodo_pago_proveedor:  modal.value.metodoPago || '',
    correcciones:           modal.value.correcciones || [],
  }, 'POST');

  if (!res.success) {
    await swalCj({ icon: 'error', title: res.error || 'No se pudo procesar el lote' });
    return;
  }
  loteProcesado = true;

  let saldoClienteInfo = null;
  let saldoProveedorInfo = null;

  if (modal.value.tipoEntidad === 'cliente' && modal.value.idCliente > 0) {
    try {
      const saldoRes = await api('ctacte_cliente_info', { idCliente: modal.value.idCliente });
      if (saldoRes.success) saldoClienteInfo = saldoRes.data;
    } catch (e) {}
  } else if (modal.value.metodoPago && modal.value.idProveedor > 0) {
    try {
      const saldoRes = await api('ctacte_proveedor_info', { idProveedor: modal.value.idProveedor });
      if (saldoRes.success) saldoProveedorInfo = saldoRes.data;
    } catch(e) {}
  }

  const totalCostoProc = parseFloat(res.data?.total_costo || res.data?.total_costo_proveedor || res.data?.totalCosto || 0) || 0;
  const metodoPagoLabel = modal.value.tipoEntidad === 'cliente'
    ? 'Descuento Cta Cte Cliente'
    : (modal.value.metodoPago === 'ctacte' ? 'Cuenta corriente' : (modal.value.metodoPago === 'efectivo' ? 'Efectivo' : 'Sin registrar'));

  const esDevolucionCli = (String(modal.value.tipoEntidad || '').toLowerCase() === 'cliente') || ((parseInt(modal.value.idCliente || 0, 10) || 0) > 0);
  const ticketPayload = {
    idLote,
    fecha: new Date(),
    tipoEntidad: esDevolucionCli ? 'cliente' : 'proveedor',
    idProveedor: esDevolucionCli ? 0 : (modal.value.idProveedor || 0),
    idCliente: esDevolucionCli ? (modal.value.idCliente || 0) : 0,
    proveedorNombre: esDevolucionCli ? '' : String((proveedorSeleccionado && (proveedorSeleccionado.nombre || proveedorSeleccionado.razonSocial || proveedorSeleccionado.razon_social)) || ('Proveedor #' + (modal.value.idProveedor || '-'))),
    clienteNombre: esDevolucionCli ? String((clienteSeleccionado && (clienteSeleccionado.nombre || clienteSeleccionado.razonSocial || clienteSeleccionado.razon_social)) || ('Cliente #' + (modal.value.idCliente || '-'))) : '',
    ubicacionNombre: String((ubicacionSeleccionada && (ubicacionSeleccionada.nombre || ubicacionSeleccionada.descripcion)) || ('Depósito #' + modal.value.idUbicacion)),
    observacion: String(modal.value.observacion || '').trim(),
    fuenteSistema: String(loteDetalle.fuente_sistema || 'manual'),
    pcId: String(loteDetalle.pc_id || '-'),
    items: itemsDetalleResueltos.length ? itemsDetalleResueltos : itemsDetalle,
    metodoPago: modal.value.metodoPago || '',
    metodoPagoLabel,
    totalCostoProc,
    saldoProveedorAntes,
    saldoProveedorInfo,
    saldoClienteAntes,
    saldoClienteInfo,
  };

  await mostrarTicketIngresoProcesado(ticketPayload);
  await cargarPendientes();
} finally {
  if (!loteProcesado) {
    await liberarLoteIngreso(idLote);
  }
  loteIngresoReservadoId = 0;
}
}

function escapeHtmlTicket(txt) {
  return String(txt || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function normalizarTextoVisible(txt) {
  return String(txt || '')
    .replace(/Ã‚Â·/g, '·')
    .replace(/ÃƒÂ­/g, 'í')
    .replace(/ÃƒÂ¡/g, 'á')
    .replace(/ÃƒÂ©/g, 'é')
    .replace(/ÃƒÂ³/g, 'ó')
    .replace(/ÃƒÂº/g, 'ú')
    .replace(/lÃƒÂ­mite/gi, 'límite')
    .replace(/LÃƒÂ­mite/g, 'Límite');
}

function prepararItemsTicketIngreso(items) {
  return (Array.isArray(items) ? items : []).map(function (it) {
    const codigo = String(it.codigoProducto || it.codigo_producto || '-');
    const nombre = String(it.nombreProducto || it.nombre_producto || 'Producto');
    const cantidadBalanza = parseFloat(it.cantidadBalanza != null ? it.cantidadBalanza : (it.cantidad || 0)) || 0;
    const cantidadPago = parseFloat(
      it.cantidadPago != null ? it.cantidadPago
        : (it.cantidadCorreccion != null && it.cantidadCorreccion !== '' ? it.cantidadCorreccion : (it.cantidadStock != null ? it.cantidadStock : cantidadBalanza))
    ) || cantidadBalanza;
    const cantidadStock = parseFloat(it.cantidadStock != null ? it.cantidadStock : cantidadBalanza) || cantidadBalanza;
    const precioMayorista = parseFloat(it.precioMayorista || 0) || 0;
    const precioCosto = parseFloat(it.precioCostoResuelto || it.precioCosto || it.precio_costo || 0) || 0;
    const subtotal = parseFloat(it.subtotalCosto || 0) || (cantidadPago * precioCosto);
    const esPagoMerma = Boolean(it.esPagoMerma || it.esTernero || it.pago_merma_peso);
    const esManual = parseInt(it.es_manual || (it.origen_peso === 'manual' ? 1 : 0), 10) === 1;
    const origenPeso = it.origen_peso || (esManual ? 'manual' : 'balanza');
    return {
      codigo,
      nombre,
      cantidad: cantidadBalanza,
      cantidadBalanza,
      cantidadPago,
      cantidadStock,
      precioMayorista,
      precioCosto,
      subtotal,
      esPagoMerma,
      esManual,
      origenPeso,
    };
  });
}

async function mostrarTicketIngresoProcesado(ticket) {
  const items = prepararItemsTicketIngreso(ticket.items);
  const totalConCosto = items.reduce(function (acc, it) { return acc + (it.subtotal || 0); }, 0);
  const hayCostos = items.some(function (it) { return it.precioCosto > 0; });
  const hayCorreccion = items.some(function (it) {
    return Math.abs((it.cantidadPago || 0) - (it.cantidadBalanza || 0)) >= 0.001;
  });
  const esCliente = (String(ticket.tipoEntidad || '').toLowerCase() === 'cliente') || ((parseInt(ticket.idCliente || 0, 10) || 0) > 0);
  const nombreEntidad = esCliente ? (ticket.clienteNombre || 'Cliente / Sucursal') : (ticket.proveedorNombre || 'Proveedor');
  const etiquetaEntidad = esCliente ? 'Devolución Sucursal/Cliente' : 'Proveedor';

  const rowsHtml = items.length
    ? items.map(function (it) {
        const cantTxt = (hayCorreccion && Math.abs(it.cantidadPago - it.cantidadBalanza) >= 0.001)
          ? `${fmtCantStock(it.cantidadPago)} <span style="color:#94a3b8;font-weight:400;">(bal ${fmtCantStock(it.cantidadBalanza)})</span>`
          : fmtCantStock(it.cantidadPago);
        const mayoristaTxt = it.precioMayorista > 0 ? `$${fmt(it.precioMayorista)}` : '-';
        const costoTxt = it.precioCosto > 0 ? `$${fmt(it.precioCosto)}` : '-';
        const badgeModo = it.esManual
          ? `<span style="font-size:9px;font-weight:700;background:rgba(245,158,11,0.2);color:#fbbf24;padding:1px 4px;border-radius:3px;margin-left:4px;" title="Manual">⌨️ MAN</span>`
          : `<span style="font-size:9px;font-weight:700;background:rgba(34,197,94,0.15);color:#86efac;padding:1px 4px;border-radius:3px;margin-left:4px;" title="Balanza">⚖️ BAL</span>`;
        return `<tr>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#93c5fd;">${escapeHtmlTicket(it.codigo)}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#e2e8f0;">${escapeHtmlTicket(it.nombre)}${badgeModo}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#f8fafc;text-align:right;">${cantTxt}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#f8fafc;text-align:right;">${mayoristaTxt}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#f8fafc;text-align:right;">${costoTxt}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#facc15;text-align:right;font-weight:700;">$${fmt(it.subtotal)}</td>
        </tr>`;
      }).join('')
    : '<tr><td colspan="6" style="padding:8px;color:#94a3b8;">Sin ítems</td></tr>';

  const html = `
    <div style="text-align:left;display:flex;flex-direction:column;gap:8px;">
      <div style="font-size:12px;color:#94a3b8;">Vista en pantalla · ${esCliente ? '🔄 Devolución de mercadería sucursal' : 'Ticket de ingreso de mercadería'}</div>
      <div style="font-size:12px;color:#e2e8f0;">
        <strong>Lote #${ticket.idLote}</strong> · ${new Date(ticket.fecha).toLocaleString('es-AR')}<br>
        ${etiquetaEntidad}: <strong>${escapeHtmlTicket(nombreEntidad)}</strong><br>
        Depósito: <strong>${escapeHtmlTicket(ticket.ubicacionNombre)}</strong><br>
        PC/Fuente: <strong>${escapeHtmlTicket(ticket.pcId)} · ${escapeHtmlTicket(ticket.fuenteSistema)}</strong>
      </div>
      <div style="max-height:280px;overflow:auto;border:1px solid #334155;border-radius:8px;">
        <table style="width:100%;border-collapse:collapse;font-size:12px;">
          <thead>
            <tr style="background:#1f2937;color:#cbd5e1;">
              <th style="text-align:left;padding:7px 6px;">Cod</th>
              <th style="text-align:left;padding:7px 6px;">Artículo</th>
              <th style="text-align:right;padding:7px 6px;">${hayCorreccion ? 'Kg stock' : 'Cant'}</th>
              <th style="text-align:right;padding:7px 6px;">Mayorista</th>
              <th style="text-align:right;padding:7px 6px;">${esCliente ? 'Precio Dev.' : 'Costo'}</th>
              <th style="text-align:right;padding:7px 6px;">Subtotal</th>
            </tr>
          </thead>
          <tbody>${rowsHtml}</tbody>
        </table>
      </div>
      <div style="display:flex;justify-content:space-between;align-items:center;padding:4px 2px;">
        <span style="font-size:12px;color:#94a3b8;">Total ítems: <strong>${items.length}</strong></span>
        <span style="font-size:14px;font-weight:800;color:#38bdf8;">Total: ${hayCostos ? '$' + fmt(totalConCosto) : 'Sin costo'}</span>
      </div>
      ${ticket.metodoPagoLabel ? `<div style="font-size:12px;color:#cbd5e1;">${esCliente ? 'Movimiento' : 'Pago proveedor'}: <strong>${escapeHtmlTicket(ticket.metodoPagoLabel)}</strong></div>` : ''}
      ${esCliente && (ticket.saldoClienteAntes || ticket.saldoClienteInfo) ? (function(){
          const sAntes = ticket.saldoClienteAntes || null;
          const sNuevo = ticket.saldoClienteInfo || null;
          const saldoAntesN = sAntes ? parseFloat(sAntes.saldo ?? sAntes.saldoCtaCte ?? 0) : null;
          const saldoNuevoN = sNuevo ? parseFloat(sNuevo.saldo ?? sNuevo.saldoCtaCte ?? 0) : null;
          const txtCli = function (n) {
            if (n === null || !isFinite(n)) return '-';
            if (n > 0.01) return 'Deuda: $' + fmt(n);
            if (n < -0.01) return 'A favor: $' + fmt(Math.abs(n));
            return '$0.00';
          };
          return `
          <div style="background:#1e1b4b;border:1px solid #6366f1;border-radius:8px;padding:8px 10px;font-size:12px;display:flex;flex-direction:column;gap:3px;">
            <div style="color:#c7d2fe;font-weight:700;">--- CTA CTE SUCURSAL/CLIENTE ---</div>
            ${saldoAntesN !== null ? `<div>Deuda anterior: <strong style="color:#f8fafc;">${txtCli(saldoAntesN)}</strong></div>` : ''}
            ${ticket.totalCostoProc > 0 ? `<div>Crédito por devolución: <strong style="color:#86efac;">-$${fmt(ticket.totalCostoProc)}</strong></div>` : ''}
            ${saldoNuevoN !== null ? `<div>Deuda actualizada: <strong style="color:#86efac;">${txtCli(saldoNuevoN)}</strong></div>` : ''}
          </div>`;
      })() : ''}
      ${!esCliente && (ticket.saldoProveedorAntes || ticket.saldoProveedorInfo) ? (function(){
          const sAntes = ticket.saldoProveedorAntes || null;
          const sNuevo = ticket.saldoProveedorInfo || null;
          const saldoAntesN = sAntes ? parseFloat(sAntes.saldo ?? sAntes.saldoCtaCte ?? 0) : null;
          const saldoNuevoN = sNuevo ? parseFloat(sNuevo.saldo ?? sNuevo.saldoCtaCte ?? 0) : null;
          const txtProv = function (n) {
            if (n === null || !isFinite(n)) return '-';
            if (n < -0.01) return '-$' + fmt(Math.abs(n));
            if (n > 0.01) return '$' + fmt(n);
            return '$0.00';
          };
          return `
          <div style="background:#0f172a;border:1px solid #334155;border-radius:8px;padding:8px 10px;font-size:12px;display:flex;flex-direction:column;gap:3px;">
            <div style="color:#94a3b8;font-weight:700;">--- CTA CTE PROVEEDOR ---</div>
            ${saldoAntesN !== null ? `<div>Saldo anterior: <strong style="color:#f8fafc;">${txtProv(saldoAntesN)}</strong></div>` : ''}
            ${ticket.totalCostoProc > 0 ? `<div>Cargo registrado: <strong style="color:#38bdf8;">$${fmt(ticket.totalCostoProc)}</strong></div>` : ''}
            ${saldoNuevoN !== null ? `<div>Saldo nuevo: <strong style="color:#38bdf8;">${txtProv(saldoNuevoN)}</strong></div>` : ''}
          </div>`;
      })() : ''}
      ${ticket.observacion ? `<div style="font-size:12px;color:#94a3b8;">Obs: <strong>${escapeHtmlTicket(ticket.observacion)}</strong></div>` : ''}
    </div>
  `;

  const resModal = await swalCj({
    title: `${esCliente ? 'Devolución' : 'Ticket'} lote #${ticket.idLote}`,
    html,
    width: 780,
    showCancelButton: true,
    cancelButtonText: '🧾 Imprimir ticket',
    confirmButtonText: 'Listo',
    didOpen: () => {
      programarFocoScanner(120, true);
    }
  });

  if (resModal.isDismissed && resModal.dismiss === Swal.DismissReason.cancel) {
    imprimirTicketIngreso80mm(ticket, items, totalConCosto, hayCostos);
  }
}


function imprimirTicketPagoCtaCte(d) {
  const cliente = escapeHtmlTicket(String(d.nombre_cliente || 'Cliente'));
  let metodo = escapeHtmlTicket(String(d.metodo_nombre || 'Efectivo'));
  const monto = parseFloat(d.monto || 0);
  const saldoAnt = parseFloat(d.saldo_anterior || 0);
  const saldoNuevo = parseFloat(d.saldo_nuevo || 0);
  let fecha = String(d.fecha || '').trim();
  if (fecha) {
    const ts = Date.parse(fecha.replace(' ', 'T'));
    if (!isNaN(ts)) fecha = new Date(ts).toLocaleString('es-AR');
  } else {
    fecha = new Date().toLocaleString('es-AR');
  }
  fecha = escapeHtmlTicket(fecha);

  let subs = [];
  try {
    subs = Array.isArray(d.subtransferencias) ? d.subtransferencias : (d.subtransferencias_json ? JSON.parse(d.subtransferencias_json) : []);
  } catch (_) {}

  let subsHtml = '';
  if (Array.isArray(subs) && subs.length > 1) {
    subsHtml = '<div class="sep"></div><div class="muted" style="font-size:11px;margin-bottom:3px;">DESGLOSE EN SUB-TRANSFERENCIAS:</div>' +
      subs.map((s, idx) => {
        const refTxt = [s.nro_comprobante, s.banco_origen].filter(Boolean).join(' - ') || 'Transf.';
        return `<div class="row" style="font-size:11px;"><span>#${idx+1} ${escapeHtmlTicket(refTxt)}</span><span>$${fmt(s.monto)}</span></div>`;
      }).join('');
  }

  let pagosHtml = '';
  const arrPagos = Array.isArray(d.pagos) ? d.pagos : [];
  if (arrPagos.length > 1) {
    metodo = 'Varios métodos';
    pagosHtml = '<div class="sep"></div><div class="muted" style="font-size:11px;margin-bottom:3px;">DESGLOSE DE MEDIOS DE PAGO:</div>' +
      arrPagos.map((p, idx) => {
        const mNom = escapeHtmlTicket(p.metodo_nombre || p.nombre || ('Método #' + (p.id_metodo_pago || idx+1)));
        const rTxt = p.referencia ? ` <span style="font-size:10px;">(${escapeHtmlTicket(p.referencia)})</span>` : '';
        let subTxt = '';
        if (Array.isArray(p.subtransferencias) && p.subtransferencias.length > 1) {
          subTxt = p.subtransferencias.map((s) => {
            const sRef = [s.nro_comprobante, s.banco_origen].filter(Boolean).join(' - ') || 'Sub';
            return `<div class="row" style="font-size:10px;padding-left:8px;"><span>• ${escapeHtmlTicket(sRef)}</span><span>$${fmt(s.monto)}</span></div>`;
          }).join('');
        }
        return `<div class="row" style="font-size:12px;"><span>${mNom}${rTxt}</span><span>$${fmt(p.monto)}</span></div>${subTxt}`;
      }).join('');
  } else if (arrPagos.length === 1 && (!d.metodo_nombre || d.metodo_nombre === 'Varios métodos')) {
    metodo = escapeHtmlTicket(arrPagos[0].metodo_nombre || arrPagos[0].nombre || 'Efectivo');
  }

  const html = `<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <title>Recibo cta. cte.</title>
  <style>
    @page { size: 80mm auto; margin: 1mm; }
    html,body { margin:0;padding:0;width:80mm;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.3;color:#000;font-weight:600; }
    * { color:#000!important; }
    .wrap { width:76mm;padding:1mm; }
    .center { text-align:center; }
    .title { font-size:17px;font-weight:800; }
    .sep { border-top:1px solid #000;margin:5px 0; }
    .row { display:flex;justify-content:space-between;gap:4px; }
    .muted { font-size:12px;font-weight:700; }
    .big { font-size:16px;font-weight:800; }
  </style>
</head>
<body>
<div class="wrap">
  <div class="center title">RECIBO CUENTA CORRIENTE</div>
  <div class="center muted">${fecha}</div>
  <div class="sep"></div>
  <div class="row"><span>Cliente:</span><span>${cliente}</span></div>
  <div class="sep"></div>
  <div class="row"><span>Saldo anterior:</span><span>$${fmt(saldoAnt)}</span></div>
  <div class="row"><span>Pago recibido:</span><span class="big">$${fmt(monto)}</span></div>
  <div class="row"><span>Método:</span><span>${metodo}</span></div>
  ${subsHtml}
  ${pagosHtml}
  <div class="sep"></div>
  <div class="row"><span><strong>Saldo nuevo:</strong></span><span class="big">$${fmt(saldoNuevo)}</span></div>
  <div class="sep"></div>
  <div class="center muted">¡Gracias por su pago!</div>
</div>
</body>
</html>`;

  const w = window.open('', '_blank', 'width=420,height=520');
  if (!w) {
    swalCj({ icon: 'warning', title: 'No se pudo abrir impresión', text: 'Habilitá popups para imprimir el ticket.' });
    return;
  }
  w.document.open();
  w.document.write(html);
  w.document.close();
  setTimeout(function () {
    try { w.focus(); w.print(); } catch (e) {}
  }, 120);
}

function imprimirTicketPagoProveedor(d) {
  const proveedor = escapeHtmlTicket(String(d.nombre_proveedor || 'Proveedor'));
  let metodo = escapeHtmlTicket(String(d.metodo_nombre || 'Efectivo'));
  const monto = parseFloat(d.monto || 0);
  const saldoAnt = parseFloat(d.saldo_anterior || 0);
  const saldoNuevo = parseFloat(d.saldo_nuevo || 0);
  const fecha = new Date().toLocaleString('es-AR');

  let subs = [];
  try {
    subs = Array.isArray(d.subtransferencias) ? d.subtransferencias : (d.subtransferencias_json ? JSON.parse(d.subtransferencias_json) : []);
  } catch (_) {}

  let subsHtml = '';
  if (Array.isArray(subs) && subs.length > 1) {
    subsHtml = '<div class="sep"></div><div class="muted" style="font-size:11px;margin-bottom:3px;">DESGLOSE EN SUB-TRANSFERENCIAS:</div>' +
      subs.map((s, idx) => {
        const refTxt = [s.nro_comprobante, s.banco_origen].filter(Boolean).join(' - ') || 'Transf.';
        return `<div class="row" style="font-size:11px;"><span>#${idx+1} ${escapeHtmlTicket(refTxt)}</span><span>$${fmt(s.monto)}</span></div>`;
      }).join('');
  }

  let pagosHtml = '';
  const arrPagosProv = Array.isArray(d.pagos) ? d.pagos : [];
  if (arrPagosProv.length > 1) {
    metodo = 'Varios métodos';
    pagosHtml = '<div class="sep"></div><div class="muted" style="font-size:11px;margin-bottom:3px;">DESGLOSE DE MEDIOS DE PAGO:</div>' +
      arrPagosProv.map((p, idx) => {
        const mNom = escapeHtmlTicket(p.metodo_nombre || p.nombre || ('Método #' + (p.id_metodo_pago || idx+1)));
        const rTxt = p.referencia ? ` <span style="font-size:10px;">(${escapeHtmlTicket(p.referencia)})</span>` : '';
        let subTxt = '';
        if (Array.isArray(p.subtransferencias) && p.subtransferencias.length > 1) {
          subTxt = p.subtransferencias.map((s) => {
            const sRef = [s.nro_comprobante, s.banco_origen].filter(Boolean).join(' - ') || 'Sub';
            return `<div class="row" style="font-size:10px;padding-left:8px;"><span>• ${escapeHtmlTicket(sRef)}</span><span>$${fmt(s.monto)}</span></div>`;
          }).join('');
        }
        return `<div class="row" style="font-size:12px;"><span>${mNom}${rTxt}</span><span>$${fmt(p.monto)}</span></div>${subTxt}`;
      }).join('');
  } else if (arrPagosProv.length === 1 && (!d.metodo_nombre || d.metodo_nombre === 'Varios métodos')) {
    metodo = escapeHtmlTicket(arrPagosProv[0].metodo_nombre || arrPagosProv[0].nombre || 'Efectivo');
  }

  const html = `<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <title>Pago proveedor</title>
  <style>
    @page { size: 80mm auto; margin: 1mm; }
    html,body { margin:0;padding:0;width:80mm;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.3;color:#000;font-weight:600; }
    * { color:#000!important; }
    .wrap { width:76mm;padding:1mm; }
    .center { text-align:center; }
    .title { font-size:17px;font-weight:800; }
    .sep { border-top:1px solid #000;margin:5px 0; }
    .row { display:flex;justify-content:space-between;gap:4px; }
    .muted { font-size:12px;font-weight:700; }
    .big { font-size:16px;font-weight:800; }
  </style>
</head>
<body>
<div class="wrap">
  <div class="center title">PAGO A PROVEEDOR</div>
  <div class="center muted">${fecha}</div>
  <div class="sep"></div>
  <div class="row"><span>Proveedor:</span><span>${proveedor}</span></div>
  <div class="sep"></div>
  <div class="row"><span>Saldo anterior:</span><span>$${fmt(saldoAnt)}</span></div>
  <div class="row"><span>Pago realizado:</span><span class="big">$${fmt(monto)}</span></div>
  <div class="row"><span>Método:</span><span>${metodo}</span></div>
  ${subsHtml}
  ${pagosHtml}
  <div class="sep"></div>
  <div class="row"><span><strong>Saldo nuevo:</strong></span><span class="big">$${fmt(saldoNuevo)}</span></div>
  <div class="sep"></div>
  <div class="center muted">Comprobante de pago</div>
</div>
</body>
</html>`;

  const w = window.open('', '_blank', 'width=420,height=520');
  if (!w) {
    swalCj({ icon: 'warning', title: 'No se pudo abrir impresión', text: 'Habilitá popups para imprimir el ticket.' });
    return;
  }
  w.document.open();
  w.document.write(html);
  w.document.close();
  setTimeout(function () {
    try { w.focus(); w.print(); } catch (e) {}
  }, 120);
}

function imprimirTicketIngreso80mm(ticket, items, totalConCosto, hayCostos) {
  const esCliente = (String(ticket.tipoEntidad || '').toLowerCase() === 'cliente') || ((parseInt(ticket.idCliente || 0, 10) || 0) > 0);
  const nombreEntidad = esCliente ? (ticket.clienteNombre || 'Cliente / Sucursal') : (ticket.proveedorNombre || 'Proveedor');
  const tituloTicket = esCliente ? 'DEVOLUCIÓN DE MERCADERÍA' : 'TICKET INGRESO';
  const etiquetaEntidad = esCliente ? 'Sucursal/Cliente' : 'Proveedor';

  const lineas = (Array.isArray(items) ? items : []).map(function (it) {
    const kgPago = parseFloat(it.cantidadPago != null ? it.cantidadPago : (it.cantidadCorreccion != null && it.cantidadCorreccion !== '' ? it.cantidadCorreccion : (it.cantidadStock != null ? it.cantidadStock : it.cantidad))) || 0;
    const kgBalanza = parseFloat(it.cantidadBalanza != null ? it.cantidadBalanza : (it.cantidad || 0)) || 0;
    const cantTxt = Math.abs(kgPago - kgBalanza) >= 0.001
      ? `${fmtCantStock(kgPago)} (bal ${fmtCantStock(kgBalanza)})`
      : fmtCantStock(kgPago);
    const mayoristaTxt = it.precioMayorista > 0 ? `$${fmt(it.precioMayorista)}` : '-';
    const costoTxt = it.precioCosto > 0 ? `$${fmt(it.precioCosto)}` : '-';
    const esMan = parseInt(it.es_manual || (it.origen_peso === 'manual' || it.esManual ? 1 : 0), 10) === 1;
    const tagMan = esMan ? ' [MANUAL]' : '';
    return `
      <div class="row item-top"><span>${escapeHtmlTicket(it.codigo)}</span><span>${cantTxt}</span></div>
      <div class="item-name">${escapeHtmlTicket(it.nombre)}${tagMan}</div>
      <div class="row item-meta"><span>Mayorista</span><span>${mayoristaTxt}</span></div>
      <div class="row item-meta"><span>${esCliente ? 'Precio Dev.' : 'Costo'}</span><span>${costoTxt}</span></div>
      <div class="row item-meta"><span>Subtotal</span><span>$${fmt(it.subtotal)}</span></div>
      <div class="sep"></div>
    `;
  }).join('');

  const html = `
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <title>Ticket lote #${ticket.idLote}</title>
  <style>
    @page { size: 80mm auto; margin: 1mm; }
    html, body {
      margin:0;
      padding:0;
      width:80mm;
      font-family: Arial, Helvetica, sans-serif;
      font-size:14px;
      line-height:1.28;
      color:#000;
      font-weight:600;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
      -webkit-font-smoothing: none;
      font-smooth: never;
      text-shadow: none;
    }
    * { color:#000 !important; text-shadow:none !important; }
    .wrap { width:76.5mm; padding:0.9mm; }
    .center { text-align:center; }
    .title { font-size:18px; font-weight:800; }
    .muted { color:#000; font-weight:700; }
    .sep { border-top:1px solid #000; margin:6px 0; }
    .row { display:flex; justify-content:space-between; gap:8px; }
    .row > span:first-child { max-width: 49mm; word-break: break-word; }
    .row > span:last-child { text-align:right; white-space:nowrap; }
    .item-name { margin:3px 0 2px; font-weight:800; font-size:15px; word-break: break-word; }
    .item-meta { font-size:13px; font-weight:700; }
    .total { font-size:15px; font-weight:800; }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="center title">${escapeHtmlTicket(tituloTicket)}</div>
    <div class="center">Lote #${ticket.idLote}</div>
    <div class="center muted">${new Date(ticket.fecha).toLocaleString('es-AR')}</div>
    <div class="sep"></div>
    <div><strong>${escapeHtmlTicket(etiquetaEntidad)}:</strong> ${escapeHtmlTicket(nombreEntidad)}</div>
    <div><strong>Depósito:</strong> ${escapeHtmlTicket(ticket.ubicacionNombre)}</div>
    <div><strong>PC/Fuente:</strong> ${escapeHtmlTicket(ticket.pcId)} / ${escapeHtmlTicket(ticket.fuenteSistema)}</div>
    <div class="sep"></div>
    ${lineas || '<div>Sin ítems</div><div class="sep"></div>'}
    <div class="row"><span>Ítems:</span><strong>${items.length}</strong></div>
    <div class="row total"><span>Total:</span><span>${hayCostos ? '$' + fmt(totalConCosto) : 's/costo'}</span></div>
    ${ticket.metodoPagoLabel ? `<div class="sep"></div><div class="row"><span>${esCliente ? 'Efecto:' : 'Pago proveedor:'}</span><strong>${escapeHtmlTicket(ticket.metodoPagoLabel)}</strong></div>${ticket.totalCostoProc > 0 ? `<div class="row"><span>Importe:</span><span>$${fmt(ticket.totalCostoProc)}</span></div>` : ''}` : ''}
    ${esCliente && (ticket.saldoClienteAntes || ticket.saldoClienteInfo) ? (function(){
        const sAntes = ticket.saldoClienteAntes || null;
        const sNuevo = ticket.saldoClienteInfo || null;
        const saldoAntesN = sAntes ? parseFloat(sAntes.saldo ?? sAntes.saldoCtaCte ?? 0) : null;
        const saldoNuevoN = sNuevo ? parseFloat(sNuevo.saldo ?? sNuevo.saldoCtaCte ?? 0) : null;
        const txtCli = function (n) {
          if (n === null || !isFinite(n)) return '-';
          if (n > 0.01) return 'Deuda: $' + fmt(n);
          if (n < -0.01) return 'A favor: $' + fmt(Math.abs(n));
          return '$0.00';
        };
        return `<div class="sep"></div><div class="center" style="font-weight:800;font-size:14px;">--- CTA CTE SUCURSAL/CLIENTE ---</div>${saldoAntesN !== null ? `<div class="row"><span>Deuda anterior:</span><strong>${txtCli(saldoAntesN)}</strong></div>` : ''}${ticket.totalCostoProc > 0 ? `<div class="row"><span>Crédito devolución:</span><strong>-$${fmt(ticket.totalCostoProc)}</strong></div>` : ''}${saldoNuevoN !== null ? `<div class="row"><span>Deuda actualizada:</span><strong>${txtCli(saldoNuevoN)}</strong></div>` : ''}`;
    })() : ''}
    ${!esCliente && (ticket.saldoProveedorAntes || ticket.saldoProveedorInfo) ? (function(){
        const sAntes = ticket.saldoProveedorAntes || null;
        const sNuevo = ticket.saldoProveedorInfo || null;
        const saldoAntesN = sAntes ? parseFloat(sAntes.saldo ?? sAntes.saldoCtaCte ?? 0) : null;
        const saldoNuevoN = sNuevo ? parseFloat(sNuevo.saldo ?? sNuevo.saldoCtaCte ?? 0) : null;
        const txtProv = function (n) {
          if (n === null || !isFinite(n)) return '-';
          if (n < -0.01) return '-$' + fmt(Math.abs(n));
          if (n > 0.01) return '$' + fmt(n);
          return '$0.00';
        };
        return `<div class="sep"></div><div class="center" style="font-weight:800;font-size:14px;">--- CTA CTE PROVEEDOR ---</div>${saldoAntesN !== null ? `<div class="row"><span>Saldo anterior:</span><strong>${txtProv(saldoAntesN)}</strong></div>` : ''}${ticket.totalCostoProc > 0 ? `<div class="row"><span>Cargo:</span><span>$${fmt(ticket.totalCostoProc)}</span></div>` : ''}${saldoNuevoN !== null ? `<div class="row"><span>Saldo nuevo:</span><strong>${txtProv(saldoNuevoN)}</strong></div>` : ''}`;
    })() : ''}
    ${ticket.observacion ? `<div class="sep"></div><div><strong>Obs:</strong> ${escapeHtmlTicket(ticket.observacion)}</div>` : ''}
  </div>
</body>
</html>`;

  const w = window.open('', '_blank', 'width=420,height=720');
  if (!w) {
    swalCj({ icon: 'warning', title: 'No se pudo abrir impresión', text: 'Habilitá popups para imprimir el ticket.' });
    return;
  }
  w.document.open();
  w.document.write(html);
  w.document.close();
  setTimeout(function () {
    try {
      w.focus();
      w.print();
    } catch (e) {
      console.error('No se pudo imprimir ticket', e);
    }
  }, 120);
}

function formatearCantidadConUnidadTicket(cantidad, unidadRaw) {
  const cantNum = parseFloat(cantidad || 0) || 0;
  const u = String(unidadRaw || '').toUpperCase().trim();
  let sufijo = 'KG';
  if (u === 'UN' || u === 'U' || u === 'UND' || u === 'UNIDAD' || u === 'UNIDADES' || u === 'PZA' || u === 'PZAS' || u === 'PIEZA' || u === 'PIEZAS') {
    sufijo = 'UN';
  } else if (u === 'KG' || u === 'KGS' || u === 'KILO' || u === 'KILOS' || u === 'GR' || u === 'GRS' || u === 'GRAMO' || u === 'GRAMOS') {
    sufijo = 'KG';
  } else if (u) {
    sufijo = u;
  } else {
    sufijo = (Number.isInteger(cantNum) && cantNum > 0 && cantNum <= 20 && u === 'UN') ? 'UN' : 'KG';
  }
  return `${fmtCantStock(cantNum)} ${sufijo}`;
}

function prepararItemsTicketVenta(items) {
  return (Array.isArray(items) ? items : []).map(function (it) {
    const codigo = String(it.codigo_producto || it.codigo || it.codProd || '-');
    const nombre = String(it.nombre || it.producto || 'Producto');
    const cantidad = parseFloat(it.cantidad || 0) || 0;
    const precio = parseFloat(it.precio || it.precio_unitario || 0) || 0;
    const subtotal = parseFloat(it.subtotal || it.totalLinea || (cantidad * precio) || 0) || 0;
    const cantOrig = parseFloat(it.cantidad_original || 0) || 0;
    const cantNc = parseFloat(it.cantidad_acreditada || 0) || 0;
    const unidad = String(it.unidad || it.unidad_medida || it.simbolo || '').toUpperCase().trim();
    return { codigo, nombre, cantidad, precio, subtotal, cantidad_original: cantOrig, cantidad_acreditada: cantNc, unidad };
  });
}

function itemsParaTicketVenta(ticket) {
  if (Array.isArray(ticket && ticket.activos_netos)) {
    return prepararItemsTicketVenta(ticket.activos_netos);
  }
  return prepararItemsTicketVenta(ticket && ticket.activos ? ticket.activos : []);
}

function etiquetaPagoTicket(p) {
  const nombre = String((p && (p.nombre_metodo || p.metodo || p.codigo_metodo)) || '').trim();
  return nombre !== '' && nombre !== '-' ? nombre : 'Pago';
}

function htmlPagosTicketPantalla(pagos, titulo) {
  const list = Array.isArray(pagos) ? pagos : [];
  if (!list.length) return '';
  return `<div>
    ${titulo ? `<div style="font-size:11px;color:#8b95a8;margin-bottom:4px;">${titulo}</div>` : ''}
    ${list.map(function (p) {
      const ref = String(p.referencia || '').trim();
      const compId = parseInt(p.id_comprobante_pago || 0, 10) || 0;
      const compTxt = compId > 0 ? ` · Comp #${compId}` : '';
      return `<div style="font-size:12px;color:#cbd5e1;">${escapeHtmlTicket(etiquetaPagoTicket(p))}: <strong>$${fmt(p.monto)}</strong>${ref ? ` · Ref: ${escapeHtmlTicket(ref)}` : ''}${compTxt}</div>`;
    }).join('')}
  </div>`;
}

function htmlNotasCreditoTicketPantalla(ticket) {
  const notas = Array.isArray(ticket && ticket.notas_credito) ? ticket.notas_credito : [];
  if (!notas.length) return '';
  return `<div style="font-size:12px;color:#fdba74;border:1px solid #9a3412;border-radius:8px;padding:8px;">
    ${notas.map(function (nc) {
      const itemsNc = Array.isArray(nc.items) ? nc.items : [];
      const itemsTxt = itemsNc.length
        ? itemsNc.map(function (it) {
            return `${escapeHtmlTicket(it.nombre || it.codigo_producto || 'Ítem')} × ${fmtCantStock(it.cantidad || 0)}`;
          }).join(' · ')
        : '';
      const devs = Array.isArray(nc.devoluciones) ? nc.devoluciones : [];
      const devTxt = devs.length
        ? '<br>' + devs.map(function (d) {
            return `Dev. ${escapeHtmlTicket(d.nombre_metodo || 'Pago')}: $${fmt(d.monto || 0)}`;
          }).join(' · ')
        : '';
      const ajusteNc = parseFloat(nc.monto_ajuste || 0) || 0;
      const ajusteTxt = Math.abs(ajusteNc) >= 0.01
        ? `<br>${ajusteNc < 0 ? 'Descuento' : 'Recargo'} método de pago: ${ajusteNc < 0 ? '-' : '+'}$${fmt(Math.abs(ajusteNc))}`
        : '';
      return `NC #${parseInt(nc.id_nota_credito || 0, 10) || '-'} · $${fmt(nc.total || 0)}${nc.motivo ? ' · ' + escapeHtmlTicket(nc.motivo) : ''}${itemsTxt ? '<br>' + itemsTxt : ''}${ajusteTxt}${devTxt}`;
    }).join('<div style="height:6px;"></div>')}
  </div>`;
}

function tieneValorNumericoTicket(v) {
  return v !== null && v !== undefined && v !== '';
}

function round2Ticket(n) {
  return Math.round((parseFloat(n) || 0) * 100) / 100;
}

function pickSaldoCtaTicket(obj, key) {
  if (!obj || !tieneValorNumericoTicket(obj[key])) return null;
  return parseFloat(obj[key]) || 0;
}

function esPagoCuentaCorrienteTicket(p) {
  if (!p) return false;
  if (p.es_cta_cte === true || p.es_cta_cte === 1 || p.es_cta_cte === '1') return true;
  const blob = String(
    p.codigo_metodo || p.codigo || p.metodo || p.nombre_metodo || p.nombre || p.tipo || p.forma_pago || p.forma_cobro || ''
  ).toLowerCase();
  return blob.indexOf('cuenta_corriente') !== -1
    || blob.indexOf('cta_cte') !== -1
    || blob.indexOf('cuentacorriente') !== -1
    || blob.indexOf('cuenta corriente') !== -1
    || blob.indexOf('cta. cte') !== -1
    || blob.indexOf('cta cte') !== -1
    || blob === 'ctacte'
    || blob === 'cta cte';
}

function saldoPendienteDuplicaCtaTicket(ticket, cta) {
  if (!cta || !cta.mostrarCta) return false;
  const pend = parseFloat((ticket && ticket.saldo_pendiente) || 0) || 0;
  if (pend <= 0.001) return false;
  const cargo = parseFloat(cta.montoCargo || 0) || 0;
  const total = parseFloat((ticket && ticket.total) || 0) || 0;
  return (cargo > 0.001 && Math.abs(pend - cargo) < 0.02)
    || (total > 0.001 && Math.abs(pend - total) < 0.02);
}

function pagosSinCuentaCorrienteTicket(pagos) {
  return (Array.isArray(pagos) ? pagos : []).filter(function (p) {
    return !esPagoCuentaCorrienteTicket(p);
  });
}

function ticketTieneMovimientoCtaCte(ticket) {
  const t = ticket || {};
  const listas = [t.pagos, t.pagos_netos, t.devoluciones];
  for (let i = 0; i < listas.length; i++) {
    const list = listas[i];
    if (!Array.isArray(list)) continue;
    for (let j = 0; j < list.length; j++) {
      if (esPagoCuentaCorrienteTicket(list[j])) return true;
    }
  }
  return false;
}

function datosCtaCteClienteTicket(ticket) {
  const t = ticket || {};
  const tr = t.ticket_reparto || {};
  const idCliente = parseInt(t.id_cliente || 0, 10) || 0;
  const nombre = String(t.nombre_cliente || '').trim();
  const estado = t.cliente_estado_cuenta || null;
  const tieneCliente = idCliente > 0 || nombre !== '';
  const montoCargo = parseFloat(t.monto_cuenta_corriente || 0) || 0;
  const montoBaja = parseFloat(
    t.monto_cta_cte_nc != null && t.monto_cta_cte_nc !== ''
      ? t.monto_cta_cte_nc
      : (t.monto_cta_cte_revertido || 0)
  ) || 0;
  let anterior = pickSaldoCtaTicket(t, 'saldo_cta_cte_anterior');
  if (anterior === null) anterior = pickSaldoCtaTicket(tr, 'saldo_cta_cte_anterior');
  let nuevo = pickSaldoCtaTicket(t, 'saldo_cta_cte_nuevo');
  if (nuevo === null) nuevo = pickSaldoCtaTicket(tr, 'saldo_cta_cte_nuevo');
  const haySaldosTicket = anterior !== null || nuevo !== null;
  const ctaActiva = !!(estado && parseInt(estado.ctaCte || 0, 10) === 1)
    || parseInt(t.cta_cte_cliente || 0, 10) === 1
    || parseInt(tr.cta_cte_cliente || 0, 10) === 1;
  const hayMovimiento = montoCargo > 0.001 || montoBaja > 0.001 || ticketTieneMovimientoCtaCte(t)
    || String(tr.forma_cobro || '').toLowerCase() === 'cuenta_corriente';
  const mostrarCta = haySaldosTicket || hayMovimiento || (tieneCliente && ctaActiva);
  if (mostrarCta) {
    if (nuevo === null && estado && tieneValorNumericoTicket(estado.saldoCtaCte)) {
      nuevo = parseFloat(estado.saldoCtaCte) || 0;
    }
    if (nuevo === null && anterior !== null) {
      nuevo = round2Ticket(anterior + montoCargo - montoBaja);
    } else if (anterior === null && nuevo !== null) {
      anterior = round2Ticket(nuevo - montoCargo + montoBaja);
    } else if (anterior === null && nuevo === null) {
      anterior = 0;
      nuevo = round2Ticket(montoCargo - montoBaja);
    }
  }
  return {
    tieneCliente: tieneCliente,
    idCliente: idCliente,
    nombre: nombre || (idCliente > 0 ? ('Cliente #' + idCliente) : ''),
    estado: estado,
    montoCargo: montoCargo,
    montoBaja: montoBaja,
    saldoAnterior: anterior,
    saldoNuevo: nuevo,
    mostrarCta: mostrarCta
  };
}

function htmlBloqueCtaCteClientePantalla(datos) {
  if (!datos || !datos.mostrarCta) return '';
  const anterior = datos.saldoAnterior;
  const nuevo = datos.saldoNuevo;
  return `
    <div style="font-size:12px;color:#93c5fd;border:1px solid #1e3a8a;border-radius:8px;padding:8px;display:grid;gap:4px;">
      <div style="font-weight:700;color:#bfdbfe;">Estado de cuenta corriente (${escapeHtmlTicket(datos.nombre)})</div>
      <div>Saldo anterior: <strong>$${fmt(anterior)}</strong></div>
      ${datos.montoCargo > 0.001 ? `<div>Cargo cta. cte. venta: <strong style="color:#fdba74;">+$${fmt(datos.montoCargo)}</strong></div>` : ''}
      ${datos.montoBaja > 0.001 ? `<div>Acreditación por NC: <strong style="color:#86efac;">-$${fmt(datos.montoBaja)}</strong></div>` : ''}
      <div><strong>Saldo nuevo: $${fmt(nuevo)}</strong></div>
    </div>
  `;
}

function htmlBloqueCtaCteCliente80mm(datos) {
  if (!datos || !datos.mostrarCta) return '';
  const anterior = datos.saldoAnterior;
  const nuevo = datos.saldoNuevo;
  return `
    <div class="sep"></div>
    <div class="title" style="font-size:14px;">Cuenta corriente (${escapeHtmlTicket(datos.nombre)})</div>
    <div class="row"><span>Saldo anterior:</span><span>$${fmt(anterior)}</span></div>
    ${datos.montoCargo > 0.001 ? `<div class="row"><span>Cargo cta. cte.:</span><span>$${fmt(datos.montoCargo)}</span></div>` : ''}
    ${datos.montoBaja > 0.001 ? `<div class="row"><span>Baja cta. cte.:</span><span>$${fmt(datos.montoBaja)}</span></div>` : ''}
    <div class="row"><span><strong>Saldo nuevo:</strong></span><span>$${fmt(nuevo)}</span></div>`;
}

function htmlBloqueCtaCteClienteTicket(datos) {
  return htmlBloqueCtaCteCliente80mm(datos);
}

async function mostrarTicketVentaCobrada(ticket) {
  const hayNc = Array.isArray(ticket.notas_credito) && ticket.notas_credito.length > 0;
  const items = itemsParaTicketVenta(ticket);
  const pagosOrig = Array.isArray(ticket.pagos) ? ticket.pagos : [];
  const pagosNetos = Array.isArray(ticket.pagos_netos) ? ticket.pagos_netos : pagosOrig;
  const pagos = hayNc ? pagosNetos : pagosOrig;
  const comprobantes = Array.isArray(ticket.comprobantes_asociados) ? ticket.comprobantes_asociados : [];
  const modoVenta = normalizarModoVentaTicket(ticket.modo_venta, ticket.id_cliente);
  const esMayorista = modoVenta === 'mayorista';
  const ticketReparto = ticket && ticket.ticket_contexto === 'reparto' ? (ticket.ticket_reparto || {}) : null;
  const totalOriginal = parseFloat(ticket.total_original != null ? ticket.total_original : ticket.total || 0) || 0;
  const totalNc = parseFloat(ticket.total_notas_credito || 0) || 0;
  const totalNeto = ticket.total_neto != null ? (parseFloat(ticket.total_neto) || 0) : Math.max(0, Math.round((totalOriginal - totalNc) * 100) / 100);
  const ajCobro = ticket && (ticket.ajuste_cobro || ticket.ajuste);
  const ajCobroMonto = ajCobro ? (parseFloat(ajCobro.monto || 0) || 0) : 0;
  const ajCobroRow = (Math.abs(ajCobroMonto) >= 0.01)
    ? `<tr>
        <td colspan="3" style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#fbbf24;font-weight:700;">${escapeHtmlTicket(ajCobro.metodo ? 'Aumento ' + ajCobro.metodo : 'Aumento')} (+${fmt(ajCobro.porcentaje || 0)}%)</td>
        <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#fbbf24;text-align:right;font-weight:700;">+$${fmt(ajCobroMonto)}</td>
      </tr>`
    : '';
  const rowsHtml = items.length
    ? items.map(function (it) {
        const ncHint = (parseFloat(it.cantidad_acreditada || 0) || 0) > 0
          ? ` <span style="color:#fdba74;font-size:10px;">(orig. ${formatearCantidadConUnidadTicket(it.cantidad_original || 0, it.unidad)})</span>`
          : '';
        return `<tr>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#e2e8f0;">${escapeHtmlTicket(it.nombre)}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#f8fafc;text-align:right;">${formatearCantidadConUnidadTicket(it.cantidad, it.unidad)}${ncHint}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#f8fafc;text-align:right;">$${fmt(it.precio)}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#facc15;text-align:right;font-weight:700;">$${fmt(it.subtotal)}</td>
        </tr>`;
      }).join('') + ajCobroRow
    : `<tr><td colspan="4" style="padding:8px;color:#94a3b8;">${hayNc ? 'Sin ítems pendientes (todo acreditado)' : 'Sin ítems'}</td></tr>`;

  const ctaTicket = datosCtaCteClienteTicket(ticket);
  const pagosListar = ctaTicket.mostrarCta ? pagosSinCuentaCorrienteTicket(pagosOrig) : pagosOrig;
  const pagosNetosListar = ctaTicket.mostrarCta ? pagosSinCuentaCorrienteTicket(pagosNetos) : pagosNetos;
  const ocultarSaldoPendCta = saldoPendienteDuplicaCtaTicket(ticket, ctaTicket);
  const totalPagosMostrar = (ctaTicket.mostrarCta ? pagosSinCuentaCorrienteTicket(pagos) : pagos)
    .reduce(function (acc, p) { return acc + (parseFloat(p.monto || 0) || 0); }, 0);
  const pagosHtml = ticketReparto
    ? `<div style="font-size:12px;color:#cbd5e1;border:1px solid #334155;border-radius:8px;padding:8px;display:grid;gap:4px;">
        <div><strong>Chofer:</strong> ${escapeHtmlTicket(ticketReparto.chofer_nombre || 'Chofer')}</div>
        ${ticketReparto.vehiculo_patente ? `<div><strong>Vehículo:</strong> ${escapeHtmlTicket(ticketReparto.vehiculo_patente)}</div>` : ''}
        <div><strong>Cobro:</strong> ${ticketReparto.forma_cobro === 'cuenta_corriente' ? 'Cuenta corriente' : 'Efectivo al entregar'}</div>
        ${ticketReparto.forma_cobro === 'efectivo' ? `<div><strong>A cobrar al entregar:</strong> $${fmt(ticketReparto.monto_cobrar || ticket.saldo_pendiente || ticket.total || 0)}</div>` : ''}
        ${ticketReparto.nota ? `<div><strong>Nota:</strong> ${escapeHtmlTicket(ticketReparto.nota)}</div>` : ''}
      </div>`
    : (hayNc
      ? (htmlPagosTicketPantalla(pagosListar, 'Pagos originales') + htmlPagosTicketPantalla(ticket.devoluciones || [], 'Devoluciones') + htmlPagosTicketPantalla(pagosNetosListar, 'Pagos netos'))
      : (pagosListar.length ? htmlPagosTicketPantalla(pagosListar, '') : ''));
  const comprobantesHtml = armarResumenComprobantesHtml(comprobantes, 8);
  const transferenciasHtml = armarResumenTransferenciasHtml(ticket.transferencias_asociadas || [], 8);
  const notasCreditoHtml = htmlNotasCreditoTicketPantalla(ticket);
  const ncInfoTicket = ticket.nota_credito || {};
  const puedeNcTicket = !ticketReparto && (ncInfoTicket.puede === true || (String(ticket.estado_cobro || '') === 'pagado' && ncInfoTicket.puede !== false));

  const estadoCobroLabel = ticketReparto
    ? (ticketReparto.forma_cobro === 'cuenta_corriente' ? 'Entrega por cuenta corriente' : 'A cobrar por chofer')
    : (hayNc && totalNeto <= 0.001 ? 'Acreditada' : String(ticket.estado_cobro || 'pagado'));

  const nombreClienteTicket = ctaTicket.tieneCliente
    ? ctaTicket.nombre
    : (esMayorista ? 'Cliente mayorista' : 'Mostrador');

  const resumenTotalesHtml = ticketReparto
    ? `Total venta: <strong>$${fmt(ticket.total || 0)}</strong>${parseFloat(ticket.saldo_pendiente || 0) > 0 && !ocultarSaldoPendCta ? ` · Cobro al entregar: <strong>$${fmt(ticketReparto.monto_cobrar || ticket.saldo_pendiente || 0)}</strong>` : ''}`
    : (hayNc
      ? `Total original: <strong>$${fmt(totalOriginal)}</strong> · Notas de crédito: <strong>$${fmt(totalNc)}</strong> · Total neto: <strong>$${fmt(totalNeto)}</strong>`
      : `Total venta: <strong>$${fmt(ticket.total || 0)}</strong>${totalPagosMostrar > 0.001 ? ` · Pagado ahora: <strong>$${fmt(totalPagosMostrar)}</strong>` : ''}
        ${parseFloat(ticket.vuelto || 0) > 0 ? ` · Vuelto: <strong>$${fmt(ticket.vuelto || 0)}</strong>` : ''}
        ${parseFloat(ticket.saldo_pendiente || 0) > 0 && !ocultarSaldoPendCta ? ` · Saldo pendiente: <strong>$${fmt(ticket.saldo_pendiente || 0)}</strong>` : ''}`);

  const html = `
    <div style="text-align:left;display:flex;flex-direction:column;gap:8px;">
      <div style="font-size:12px;color:#94a3b8;">Vista en pantalla · ${ticketReparto ? 'ticket de venta para reparto' : `ticket de venta ${esMayorista ? 'mayorista' : 'minorista'}`}</div>
      <div style="font-size:12px;color:#e2e8f0;">
        <strong>Venta ${ticket.numero_venta ? 'N° ' + ticket.numero_venta : ticket.venta_id}</strong> · ${new Date(ticket.created_at || Date.now()).toLocaleString('es-AR')}<br>
        Vendedor: <strong>${escapeHtmlTicket(ticket.vendedor_cierre || '')}</strong><br>
        ${ctaTicket.tieneCliente || esMayorista ? `Cliente: <strong>${escapeHtmlTicket(nombreClienteTicket)}</strong><br>` : 'Cliente: <strong>Mostrador</strong><br>'}
        Estado de cobro: <strong>${escapeHtmlTicket(estadoCobroLabel)}</strong>
      </div>
      <div style="max-height:280px;overflow:auto;border:1px solid #334155;border-radius:8px;">
        <table style="width:100%;border-collapse:collapse;font-size:12px;">
          <thead>
            <tr style="background:#1f2937;color:#cbd5e1;">
              <th style="text-align:left;padding:7px 6px;">Artículo</th>
              <th style="text-align:right;padding:7px 6px;">Cant</th>
              <th style="text-align:right;padding:7px 6px;">Precio</th>
              <th style="text-align:right;padding:7px 6px;">Subtotal</th>
            </tr>
          </thead>
          <tbody>${rowsHtml}</tbody>
        </table>
      </div>
      <div style="font-size:12px;color:#cbd5e1;">${resumenTotalesHtml}</div>
      <div>${pagosHtml}</div>
      ${htmlBloqueCtaCteClientePantalla(ctaTicket)}
      ${comprobantesHtml ? `<div><div style="font-size:11px;color:#8b95a8;margin-bottom:4px;">Comprobantes asociados:</div>${comprobantesHtml}</div>` : ''}
      ${transferenciasHtml ? `<div><div style="font-size:11px;color:#8b95a8;margin-bottom:4px;">Transferencias asociadas:</div>${transferenciasHtml}</div>` : ''}
      ${notasCreditoHtml}
    </div>
  `;

  const r = await swalCj({
    title: `Ticket venta ${ticket.numero_venta ? 'N° ' + ticket.numero_venta : ticket.venta_id}`,
    html,
    width: 920,
    showCancelButton: true,
    showDenyButton: puedeNcTicket,
    confirmButtonText: 'Imprimir 80mm',
    denyButtonText: 'Nota de crédito',
    denyButtonColor: '#c2410c',
    cancelButtonText: 'Cerrar'
  });

  if (r.isDenied) {
    await abrirNotaCreditoVenta(ticket.venta_id || ticket.numero_venta, ticket);
    return;
  }

  if (r.isConfirmed) {
    imprimirTicketVenta80mm(ticket, items, pagos, esMayorista);
  }
}

function imprimirTicketVenta80mm(ticket, items, pagos, esMayorista) {
  const ticketReparto = ticket && ticket.ticket_contexto === 'reparto' ? (ticket.ticket_reparto || {}) : null;
  const hayNc = Array.isArray(ticket && ticket.notas_credito) && ticket.notas_credito.length > 0;
  const ctaTicket = datosCtaCteClienteTicket(ticket);
  const nombreClienteTicket = ctaTicket.tieneCliente
    ? ctaTicket.nombre
    : (esMayorista ? 'Cliente mayorista' : 'Mostrador');
  const totalOriginal = parseFloat(ticket.total_original != null ? ticket.total_original : ticket.total || 0) || 0;
  const totalNc = parseFloat(ticket.total_notas_credito || 0) || 0;
  const totalNeto = ticket.total_neto != null ? (parseFloat(ticket.total_neto) || 0) : Math.max(0, Math.round((totalOriginal - totalNc) * 100) / 100);
  const lineas = (Array.isArray(items) ? items : []).map(function (it) {
    const cantTxt = formatearCantidadConUnidadTicket(it.cantidad, it.unidad);
    return `
      <div class="row item-top"><span class="item-name">${escapeHtmlTicket(it.nombre)}</span><span>${cantTxt}</span></div>
      <div class="row item-meta"><span>$${fmt(it.precio)}</span><span>$${fmt(it.subtotal)}</span></div>
      <div class="sep"></div>
    `;
  }).join('');

  const pagosParaTicket = ctaTicket.mostrarCta ? pagosSinCuentaCorrienteTicket(pagos) : (Array.isArray(pagos) ? pagos : []);
  const pagosHtml = pagosParaTicket.map(function (p) {
    const ref = String(p.referencia || '').trim();
    let subHtml = '';
    let subs = [];
    try {
      subs = Array.isArray(p.subtransferencias) ? p.subtransferencias : (p.subtransferencias_json ? JSON.parse(p.subtransferencias_json) : []);
    } catch (_) {}
    if (Array.isArray(subs) && subs.length > 1) {
      subHtml = subs.map((s, idx) => {
        const refSub = [s.nro_comprobante, s.banco_origen].filter(Boolean).join(' - ');
        return `<div class="row item-meta" style="font-size:12px;padding-left:6px;"><span>↳ #${idx+1} ${escapeHtmlTicket(refSub || 'Sub-transf.')}</span><span>$${fmt(s.monto)}</span></div>`;
      }).join('');
    }
    return `<div class="row"><span>${escapeHtmlTicket(etiquetaPagoTicket(p))}</span><span>$${fmt(p.monto)}</span></div>${ref ? `<div class="item-meta">Ref: ${escapeHtmlTicket(ref)}</div>` : ''}${subHtml}`;
  }).join('');

  const pagosOrigFuente = Array.isArray(ticket.pagos) ? ticket.pagos : [];
  const pagosOrigHtml = hayNc
    ? (ctaTicket.mostrarCta ? pagosSinCuentaCorrienteTicket(pagosOrigFuente) : pagosOrigFuente).map(function (p) {
        return `<div class="row"><span>${escapeHtmlTicket(etiquetaPagoTicket(p))}</span><span>$${fmt(p.monto)}</span></div>`;
      }).join('')
    : '';
  const devolucionesHtml = hayNc
    ? (Array.isArray(ticket.devoluciones) ? ticket.devoluciones : []).map(function (d) {
        return `<div class="row"><span>Dev. ${escapeHtmlTicket(d.nombre_metodo || etiquetaPagoTicket(d))}</span><span>-$${fmt(d.monto)}</span></div>`;
      }).join('')
    : '';
  const notasHtml = hayNc
    ? ticket.notas_credito.map(function (nc) {
        const itemsNc = Array.isArray(nc.items) ? nc.items : [];
        const itemsTxt = itemsNc.map(function (it) {
          return `<div class="item-meta">${escapeHtmlTicket(it.nombre || it.codigo_producto || 'Ítem')} x ${fmtCantStock(it.cantidad || 0)}</div>`;
        }).join('');
        const ajusteNc = parseFloat(nc.monto_ajuste || 0) || 0;
        const ajusteTxt = Math.abs(ajusteNc) >= 0.01
          ? `<div class="item-meta">${ajusteNc < 0 ? 'Desc.' : 'Recargo'} ${ajusteNc < 0 ? '-' : '+'}$${fmt(Math.abs(ajusteNc))}</div>`
          : '';
        return `<div class="row"><span>NC #${parseInt(nc.id_nota_credito || 0, 10) || '-'}</span><span>-$${fmt(nc.total || 0)}</span></div>${nc.motivo ? `<div class="item-meta">${escapeHtmlTicket(nc.motivo)}</div>` : ''}${itemsTxt}${ajusteTxt}`;
      }).join('')
    : '';

  const bloqueRepartoHtml = ticketReparto ? `
    <div><strong>Chofer:</strong> ${escapeHtmlTicket(ticketReparto.chofer_nombre || 'Chofer')}</div>
    ${ticketReparto.vehiculo_patente ? `<div><strong>Vehículo:</strong> ${escapeHtmlTicket(ticketReparto.vehiculo_patente)}</div>` : ''}
    <div><strong>Cobro:</strong> ${ticketReparto.forma_cobro === 'cuenta_corriente' ? 'Cuenta corriente' : 'Efectivo al entregar'}</div>
    ${ticketReparto.forma_cobro === 'efectivo' ? `<div><strong>A cobrar:</strong> $${fmt(ticketReparto.monto_cobrar || ticket.saldo_pendiente || ticket.total || 0)}</div>` : ''}
    ${ticketReparto.nota ? `<div><strong>Nota:</strong> ${escapeHtmlTicket(ticketReparto.nota)}</div>` : ''}
    <div class="sep"></div>
  ` : '';

  const html = `
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <title>Ticket venta ${ticket.numero_venta ? 'N° ' + ticket.numero_venta : ticket.venta_id}</title>
  <style>
    @page { size: 80mm auto; margin: 1mm; }
    html, body {
      margin:0;
      padding:0;
      width:80mm;
      font-family: Arial, Helvetica, sans-serif;
      font-size:14px;
      line-height:1.28;
      color:#000;
      font-weight:600;
      -webkit-print-color-adjust: exact;
      print-color-adjust: exact;
      -webkit-font-smoothing: none;
      font-smooth: never;
      text-shadow: none;
    }
    * { color:#000 !important; text-shadow:none !important; }
    .wrap { width:76.5mm; padding:0.9mm; }
    .center { text-align:center; }
    .title { font-size:18px; font-weight:800; }
    .muted { color:#000; font-weight:700; }
    .sep { border-top:1px solid #000; margin:5px 0; }
    .row { display:flex; justify-content:space-between; gap:6px; }
    .row > span:first-child { max-width: 48mm; word-break: break-word; }
    .row > span:last-child { text-align:right; white-space:nowrap; }
    .item-name { margin:3px 0 2px; font-weight:800; font-size:15px; word-break: break-word; }
    .item-meta { font-size:13px; font-weight:700; }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="center title">${ticketReparto ? 'TICKET REPARTO' : (hayNc && totalNeto <= 0.001 ? 'TICKET NC' : `TICKET ${esMayorista ? 'MAYORISTA' : 'MINORISTA'}`)}</div>
    <div class="center">Venta ${ticket.numero_venta ? 'N° ' + ticket.numero_venta : ticket.venta_id}</div>
    <div class="center muted">${new Date(ticket.created_at || Date.now()).toLocaleString('es-AR')}</div>
    <div class="sep"></div>
    <div><strong>Vendedor:</strong> ${escapeHtmlTicket(ticket.vendedor_cierre || '')}</div>
    <div><strong>Cliente:</strong> ${escapeHtmlTicket(nombreClienteTicket)}</div>
    <div class="sep"></div>
    ${bloqueRepartoHtml}
    ${lineas || '<div>Sin ítems</div><div class="sep"></div>'}
    ${(function() {
      const aj = ticket && (ticket.ajuste_cobro || ticket.ajuste);
      if (aj && Math.abs(parseFloat(aj.monto || 0)) >= 0.01) {
        const nomAj = aj.metodo ? `Aumento ${escapeHtmlTicket(aj.metodo)}` : 'Aumento';
        const pctAj = parseFloat(aj.porcentaje || 0);
        const pctTxt = pctAj > 0 ? ` (+${fmt(pctAj)}%)` : '';
        return `<div class="row item-meta"><span>${nomAj}${pctTxt}</span><span>+$${fmt(aj.monto)}</span></div><div class="sep"></div>`;
      }
      return '';
    })()}
    ${hayNc ? `<div class="row"><span>Total orig.</span><span>$${fmt(totalOriginal)}</span></div>${notasHtml}<div class="row"><strong>Total neto</strong><strong>$${fmt(totalNeto)}</strong></div>` : `<div class="row"><strong>Total</strong><strong>$${fmt(ticket.total || 0)}</strong></div>`}
    ${(pagosOrigHtml || pagosHtml) ? `<div class="sep"></div>${hayNc ? pagosOrigHtml + devolucionesHtml + (pagosHtml ? `<div class="item-meta">Pagos netos</div>${pagosHtml}` : '') : pagosHtml}` : ''}
    ${parseFloat(ticket.vuelto || 0) > 0 ? `<div class="row"><strong>Vuelto</strong><strong>$${fmt(ticket.vuelto || 0)}</strong></div>` : ''}
    ${parseFloat(ticket.saldo_pendiente || 0) > 0 && !hayNc && !saldoPendienteDuplicaCtaTicket(ticket, ctaTicket) ? `<div class="row"><strong>Saldo pend.</strong><strong>$${fmt(ticket.saldo_pendiente || 0)}</strong></div>` : ''}
    ${htmlBloqueCtaCteCliente80mm(ctaTicket)}
  </div>
</body>
</html>`;

  const w = window.open('', '_blank', 'width=420,height=720');
  if (!w) {
    swalCj({ icon: 'warning', title: 'No se pudo abrir impresión', text: 'Habilitá popups para imprimir el ticket.' });
    return;
  }
  w.document.open();
  w.document.write(html);
  w.document.close();
  setTimeout(function () {
    try {
      w.focus();
      w.print();
    } catch (e) {
      console.error('No se pudo imprimir ticket de venta', e);
    }
  }, 120);
}

function renderVentas() {
    const el    = document.getElementById('lista-ventas');
    if (!ventasPendientes.length) {
        el.innerHTML = '<div class="empty-list">No hay ventas pendientes de cobro</div>';
    actualizarResumenPendientes();
        return;
    }
    el.innerHTML = ventasPendientes.map(v => {
        const hora     = v.created_at ? v.created_at.substring(11, 16) : '';
        const esParcial = v.estado_cobro === 'parcial';
    const bloqueado = reservaTomadaPorOtro(v);
        const sel      = ventaSeleccionada?.venta_id === v.venta_id ? ' selected' : '';
        const items    = parseInt(v.items_count) || 0;
        const numeroAmigable = (parseInt(v.numero_venta) > 0) ? `N° ${v.numero_venta}` : v.venta_id;
        const modoVenta = normalizarModoVentaTicket(v.modo_venta, v.id_cliente);
        const esMayorista = modoVenta === 'mayorista';
        const nombreCliente = String(v.nombre_cliente || '').trim();
        const estadoCuenta = v.cliente_estado_cuenta || null;
        const saldoCuenta = estadoCuenta ? parseFloat(estadoCuenta.saldoCtaCte || 0) || 0 : 0;
        const tipoLbl = esMayorista ? 'May.' : 'Min.';
        const metaVenta = [v.vendedor_cierre, items + ' ítem' + (items !== 1 ? 's' : ''), tipoLbl, (esMayorista && nombreCliente) ? escapeHtmlTicket(nombreCliente) : '']
          .filter(Boolean).join(' · ');
    return `<div class="venta-card${esParcial ? ' parcial' : ''}${sel}${bloqueado ? ' bloqueado' : ''}" title="${escapeHtmlTicket(v.venta_id || '')}"${bloqueado ? '' : ` onclick="seleccionarVenta('${v.venta_id}')"`}>
          <div class="vc-top">
            <span class="vc-id">${numeroAmigable}</span>
            <span class="vc-hora">${hora}</span>
            <span class="vc-estado${esParcial ? ' parcial' : ''}">${esParcial ? 'Parcial' : 'Pendiente'}</span>
          </div>
          <div class="vc-vendedor">
            <span class="dot" style="background:${v.color_hex||'#667EEA'}"></span>
            ${metaVenta}
          </div>
          <div class="vc-total">
            <span class="lbl">Total</span>
            <span class="val">$${fmt(v.total)}</span>
          </div>
          ${esMayorista && estadoCuenta ? `<div class="vc-saldo">Cta.: ${escapeHtmlTicket(normalizarTextoVisible(estadoCuenta.estadoTexto || 'Cliente'))} · $${fmt(saldoCuenta)}</div>` : ''}
          ${esParcial ? `<div class="vc-saldo">Saldo: $${fmt(v.saldo_pendiente)}</div>` : ''}
          ${renderReservaBadge(v)}
          <div class="vc-actions"><button type="button" class="danger" onclick="event.stopPropagation();cancelarVentaPendiente('${v.venta_id}')">Cancelar</button></div>
        </div>`;
    }).join('');
    actualizarResumenPendientes();
}

// ── Panel de cobro ────────────────────────────────────────────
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
    ventaId = String(ventaId || '').trim();
    if (!ventaId) return false;

    let venta = ventasPendientes.find(v => String(v.venta_id || '') === ventaId);
    if (!venta) {
      await cargarVentas();
      venta = ventasPendientes.find(v => String(v.venta_id || '') === ventaId);
    }

    if (venta && reservaTomadaPorOtro(venta)) {
      await swalCj({ icon: 'warning', title: 'Venta tomada', text: `Esa venta ya la está atendiendo ${venta.reservado_por_cajero_nombre || 'otro cajero'}.` });
      await cargarVentas();
      return false;
    }
    if (ventaSeleccionada && String(ventaSeleccionada.venta_id || '') !== ventaId) {
      await liberarVenta(ventaSeleccionada.venta_id);
    }
    if (!opciones.yaReservada) {
      const reserva = await reservarVenta(ventaId);
      if (!reserva.success) {
        await swalCj({ icon: 'warning', title: 'Venta tomada', text: reserva.error || 'La venta ya está siendo atendida por otro cajero.' });
        await cargarVentas();
        return false;
      }
    }
    const det = await api('venta_detalle', { venta_id: ventaId });
    if (!det.success) {
      if (!opciones.yaReservada) await liberarVenta(ventaId);
      await swalCj({ icon: 'error', title: 'No se pudo abrir la venta', text: det.error || 'Error al cargar el detalle de la venta.' });
      return false;
    }
    const estadoCobro = String(det.data?.estado_cobro || venta?.estado_cobro || 'pendiente').toLowerCase();
    if (!['pendiente', 'parcial'].includes(estadoCobro)) {
      if (!opciones.yaReservada) await liberarVenta(ventaId);
      await swalCj({ icon: 'warning', title: 'Venta no cobrable', text: 'Esta venta ya no está pendiente de cobro.' });
      return false;
    }
    await cargarMetodosPago();
    ventaSeleccionada = { ...(venta || {}), ...det.data };
    // Regenerar métodos (p.ej. cuenta corriente al asignar cliente) sin arrastrar filas viejas.
    montosPago = {};
    pagosFilas = [];
    limpiarAjusteCobroTemporal();
    renderCobro();
    renderVentas();
    return true;
}

async function cerrarCobro() {
    const ventaId = ventaSeleccionada?.venta_id || '';
    limpiarAjusteCobroTemporal();
    montosPago = {};
    pagosFilas = [];
    ventaSeleccionada = null;
    document.getElementById('cobro-empty').style.display   = '';
    document.getElementById('cobro-content').style.display = 'none';
  cerrarPanelCobroComoModal();
    if (ventaId) {
      await liberarVenta(ventaId);
      await cargarVentas();
    }
    renderVentas();
}

function renderCobro() {
    if (!ventaSeleccionada) return;
  abrirPanelCobroComoModal();
    const v = ventaSeleccionada;
    document.getElementById('cobro-empty').style.display = 'none';
    const cc = document.getElementById('cobro-content');
    cc.style.cssText = 'display:flex;flex:1;flex-direction:column;overflow:hidden;';

    document.getElementById('cobro-id').textContent   = (parseInt(v.numero_venta) > 0) ? `Venta N° ${v.numero_venta}` : v.venta_id;
    const modoVenta = normalizarModoVentaTicket(v.modo_venta, v.id_cliente);
    const esMayorista = modoVenta === 'mayorista';
    document.getElementById('cobro-vend').textContent = `${v.vendedor_cierre} · ${esMayorista ? 'Mayorista' : 'Minorista'}`;
    const clienteInfo = document.getElementById('cobro-cliente');
    const idClienteActual = parseInt(v.id_cliente || 0, 10) || 0;
    const accionesCliente = document.getElementById('cobro-cliente-actions');
    if (accionesCliente) {
      const btnQuitarCliente = accionesCliente.querySelector('[data-action="quitar-cliente"]');
      const btnEnviarReparto = accionesCliente.querySelector('[data-action="enviar-reparto"]');
      const btnVerCtaCte = accionesCliente.querySelector('[data-action="ver-ctacte"]');
      if (btnQuitarCliente) {
        btnQuitarCliente.style.display = idClienteActual > 0 ? '' : 'none';
      }
      if (btnEnviarReparto) {
        btnEnviarReparto.style.display = idClienteActual > 0 ? '' : 'none';
      }
      if (btnVerCtaCte) {
        btnVerCtaCte.style.display = idClienteActual > 0 ? '' : 'none';
      }
    }
    const clienteEstado = v.cliente_estado_cuenta || null;
    const clienteConCuentaCorriente = clientePuedeCobrarCuentaCorriente(clienteEstado);
    if (idClienteActual > 0) {
      const nombreCliente = String(v.nombre_cliente || (esMayorista ? 'Cliente mayorista' : 'Cliente')).trim();
      const saldoCuenta = clienteEstado ? parseFloat(clienteEstado.saldoCtaCte || 0) || 0 : 0;
      const estadoTxt = clienteEstado ? normalizarTextoVisible(clienteEstado.estadoTexto || '') : '';
      const limiteCuenta = clienteEstado ? Math.max(0, parseFloat(clienteEstado.limiteSaldoDeudor || 0) || 0) : 0;
      let colorSaldo = '#cbd5e1';
      if (limiteCuenta > 0) {
        if (saldoCuenta > (limiteCuenta + 0.001)) {
          colorSaldo = '#fca5a5';
        } else if (saldoCuenta >= (limiteCuenta * 0.85)) {
          colorSaldo = '#fdba74';
        } else {
          colorSaldo = '#86efac';
        }
      }
      const limiteTxt = limiteCuenta > 0 ? ` · Límite $${fmt(limiteCuenta)}` : ' · Sin límite';
      clienteInfo.innerHTML = `<strong>${escapeHtmlTicket(nombreCliente)}</strong>${estadoTxt ? ` · ${escapeHtmlTicket(estadoTxt)}` : ''}` +
        `${clienteEstado ? ` · <span style="color:${colorSaldo};">Saldo actual $${fmt(saldoCuenta)}</span>${limiteTxt}` : ''}` +
        `<div id="cobro-limite-alert" style="display:none;margin-top:4px;font-size:12px;"></div>`;
    } else {
      clienteInfo.textContent = 'Venta de mostrador';
    }

    const resumenCobro = calcularSaldoCobroConAjuste(v);
    document.getElementById('cobro-total-val').textContent = '$' + fmt(v.total);
    document.getElementById('cobro-saldo-val').textContent = '$' + fmt(resumenCobro.saldoFinal);

    const metodosCobro = (Array.isArray(metodosPago) ? metodosPago : []).filter(function (m) {
      const codigo = String(m && m.codigo ? m.codigo : '').toLowerCase().trim();
      const esCuentaCorriente = codigo === 'cuenta_corriente' || codigo === 'cta_cte' || codigo === 'cuentacorriente';
      if (!esCuentaCorriente) return true;
      return clienteConCuentaCorriente;
    });

    if (clienteConCuentaCorriente) {
      const metodoCta = metodosCobro.find(function (m) {
        const codigo = String(m && m.codigo ? m.codigo : '').toLowerCase().trim();
        return codigo === 'cuenta_corriente' || codigo === 'cta_cte' || codigo === 'cuentacorriente';
      });

      const filasInicializadas = _sincronizarFilasPago(metodosCobro);

      const hayMontos = pagosFilas.some(function(f) { return (montosPago[f.rowId] || 0) > 0; });
      if (filasInicializadas && metodoCta && !hayMontos && resumenCobro.saldoFinal > 0) {
        const filaCtaCte = pagosFilas.find(function(f) { return f.idMetodo === parseInt(metodoCta.id_metodo_pago, 10); });
        if (filaCtaCte) {
          montosPago = {};
          montosPago[filaCtaCte.rowId] = Math.round(resumenCobro.saldoFinal * 100) / 100;
        }
      }
    } else {
      const filasInicializadas = _sincronizarFilasPago(metodosCobro);
      if (filasInicializadas) {
        montosPago = {};
      }
    }

    // Tabla de items
    const activos = v.activos || [];
    let tableHtml = '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;">'
      + '<div style="font-size:11px;color:var(--cj-muted);text-transform:uppercase;letter-spacing:1px;">Ítems de la venta</div>'
      + '<button type="button" onclick="abrirModalAgregarItemVenta()" style="background:linear-gradient(135deg,#16a34a 0%,#0f766e 100%);border:1px solid #0f766e;color:#fff;font-size:12px;font-weight:800;padding:6px 10px;border-radius:7px;cursor:pointer;box-shadow:0 6px 16px rgba(22,163,74,.18);">+ Agregar ítem</button>'
      + '</div>'
      + '<table><thead><tr><th>Producto</th><th class="text-right">Cant</th><th class="text-right">P.Unit</th><th class="text-right">$</th><th class="text-right">Acciones</th></tr></thead><tbody>';
    activos.forEach((i, idxItem) => {
        const precioUnit = parseFloat(i.precio || i.precio_unitario || 0) || 0;
        tableHtml += `<tr>
          <td>${i.nombre}</td>
          <td class="text-right">${parseFloat(i.cantidad).toFixed(3)}</td>
          <td class="text-right">$${fmt(precioUnit)}</td>
          <td class="text-right">$${fmt(i.subtotal)}</td>
          <td class="text-right" style="white-space:nowrap;">
            <button type="button" onclick="editarItemVentaSeleccionada(${idxItem})" style="background:#1d4ed8;border:1px solid #1d4ed8;color:#fff;font-size:11px;font-weight:800;padding:4px 8px;border-radius:6px;cursor:pointer;margin-right:4px;">Editar</button>
            <button type="button" onclick="quitarItemVentaSeleccionada(${idxItem})" style="background:#7f1d1d;border:1px solid #991b1b;color:#fecaca;font-size:11px;font-weight:800;padding:4px 8px;border-radius:6px;cursor:pointer;">Quitar</button>
          </td>
        </tr>`;
    });
    tableHtml += `</tbody><tfoot><tr>
      <td colspan="3" class="text-right">Total</td>
      <td class="text-right">$${fmt(v.total)}</td>
      <td></td>
    </tr></tfoot></table>`;
    document.getElementById('cobro-items-table').innerHTML = tableHtml;

    // Inputs por método
    renderPagoInputs();
    actualizarResumen();
}

async function refrescarVentaSeleccionadaActual() {
  if (!ventaSeleccionada || !ventaSeleccionada.venta_id) return;
  const ventaIdActual = ventaSeleccionada.venta_id;
  await cargarVentas();
  await seleccionarVenta(ventaIdActual, { yaReservada: true });
}

async function editarItemVentaSeleccionada(indice) {
  if (!ventaSeleccionada) return;
  const item = Array.isArray(ventaSeleccionada.activos) ? ventaSeleccionada.activos[indice] : null;
  if (!item) {
    await swalCj({ icon: 'warning', title: 'Ítem no encontrado' });
    return;
  }

  const unidad = String(item.unidad || '').toUpperCase();
  const esUnidad = unidad === 'UN' || unidad === 'U' || unidad === 'UND' || unidad === 'UNIDAD';
  const result = await swalCj({
    title: 'Editar cantidad',
    html: `<div style="text-align:left;font-size:13px;line-height:1.35;margin-bottom:8px;">${escapeHtmlTicket(item.nombre || 'Producto')}<br><span style="color:#94a3b8;">Cantidad actual: ${fmtCantStock(item.cantidad)} ${escapeHtmlTicket(unidad || 'KG')}</span></div>`,
    input: 'number',
    inputValue: String(item.cantidad || 0),
    inputAttributes: { step: esUnidad ? '1' : '0.001', min: esUnidad ? '1' : '0.001', inputmode: esUnidad ? 'numeric' : 'decimal' },
    showCancelButton: true,
    confirmButtonText: 'Guardar',
    cancelButtonText: 'Cancelar',
    preConfirm: (value) => {
      const cantidad = parseFloat(String(value).replace(',', '.')) || 0;
      if (!(cantidad > 0)) {
        Swal.showValidationMessage('La cantidad debe ser mayor a cero');
        return false;
      }
      if (esUnidad && Math.round(cantidad) !== cantidad) {
        Swal.showValidationMessage('La cantidad debe ser entera');
        return false;
      }
      return cantidad;
    }
  });

  if (!result.isConfirmed) return;

  const res = await api('editar_venta_pendiente', {
    venta_id: ventaSeleccionada.venta_id,
    id_cajero: CAJERO_ACTUAL.id,
    nombre_cajero: nombreCajeroReserva(),
    operacion: 'editar',
    indice: indice,
    cantidad: result.value,
    motivo: 'Edición antes del cobro'
  }, 'POST');

  if (!res.success) {
    await swalCj({ icon: 'error', title: res.error || 'No se pudo editar el ítem' });
    return;
  }

  await swalCj({ icon: 'success', title: 'Ítem actualizado', timer: 1200, showConfirmButton: false });
  await refrescarVentaSeleccionadaActual();
}

async function aplicarAjusteMetodo(rowId, nombreMetodo) {
  if (!ventaSeleccionada) return;
  const ajusteActual = obtenerAjusteCobroTemporal();
  if (ajusteActual && ajusteActual.rowId === rowId) {
    const baseRestaurar = redondearImporte(ajusteActual.base_monto || 0);
    if (baseRestaurar > 0) {
      montosPago[rowId] = baseRestaurar;
    } else if (ajusteActual.monto > 0) {
      const montoActualFila = redondearImporte(montosPago[rowId] || 0);
      const restaurado = redondearImporte(Math.max(0, montoActualFila - ajusteActual.monto));
      if (restaurado > 0) montosPago[rowId] = restaurado; else delete montosPago[rowId];
    }
    limpiarAjusteCobroTemporal();
    renderPagoInputs();
    actualizarResumen();
    await swalCj({ icon: 'success', title: 'Aumento quitado', timer: 900, showConfirmButton: false });
    return;
  }
  // Si había un aumento en otra fila, restaurar su monto base antes de aplicar el nuevo.
  if (ajusteActual && ajusteActual.rowId && ajusteActual.rowId !== rowId) {
    const basePrev = redondearImporte(ajusteActual.base_monto || 0);
    if (basePrev > 0) {
      montosPago[ajusteActual.rowId] = basePrev;
    } else if (ajusteActual.monto > 0) {
      const montoPrev = redondearImporte(montosPago[ajusteActual.rowId] || 0);
      const restauradoPrev = redondearImporte(Math.max(0, montoPrev - ajusteActual.monto));
      if (restauradoPrev > 0) montosPago[ajusteActual.rowId] = restauradoPrev;
      else delete montosPago[ajusteActual.rowId];
    }
    limpiarAjusteCobroTemporal();
  }
  const pctEl = document.getElementById('ajuste-pct-' + rowId);
  if (!pctEl) return;
  const valor = parseFloat(String(pctEl.value || '0').replace(',', '.')) || 0;
  if (!(valor > 0)) {
    await swalCj({ icon: 'warning', title: 'Ingresá un porcentaje mayor a cero' });
    pctEl.focus();
    return;
  }

  const fila = pagosFilas.find(function (f) { return f.rowId === rowId; }) || null;
  const nombreMetodoFinal = String(nombreMetodo || (fila && fila.nombre) || 'Método de pago').trim();
  const montoMetodo = redondearImporte(montosPago[rowId] || 0);
  if (!(montoMetodo > 0)) {
    await swalCj({
      icon: 'warning',
      title: 'Ingresá el monto del método',
      text: 'El aumento se calcula sobre el monto de este método de pago, no sobre el total de la venta.'
    });
    return;
  }
  const resumenCobro = calcularSaldoCobroConAjuste();
  const saldoBase = resumenCobro.saldoBase;
  const ajusteMonto = redondearImporte(montoMetodo * (valor / 100));
  if (!(ajusteMonto > 0)) {
    await swalCj({ icon: 'warning', title: 'El aumento calculado no es válido' });
    return;
  }
  const conf = await swalCj({
    icon: 'question',
    title: `Aplicar aumento ${valor}% — ${escapeHtmlTicket(nombreMetodoFinal)}`,
    html: `Monto del método: <strong>$${fmt(montoMetodo)}</strong><br>Aumento: <strong>$${fmt(ajusteMonto)}</strong><br>Nuevo total a cobrar: <strong>$${fmt(Math.max(0, saldoBase + ajusteMonto))}</strong>`,
    showCancelButton: true,
    confirmButtonText: 'Confirmar',
    cancelButtonText: 'Cancelar'
  });
  if (!conf.isConfirmed) return;

  montosPago[rowId] = redondearImporte(montoMetodo + ajusteMonto);
  ventaSeleccionada.ajuste_cobro_temporal = {
    rowId,
    idMetodo: fila ? fila.idMetodo : 0,
    metodo: nombreMetodoFinal,
    porcentaje: valor,
    monto: ajusteMonto,
    base_monto: montoMetodo,
    sentido: 'aumento'
  };
  if (pctEl) pctEl.value = '';
  renderPagoInputs();
  actualizarResumen();
  await swalCj({ icon: 'success', title: 'Aumento aplicado', timer: 1100, showConfirmButton: false });
}

async function quitarItemVentaSeleccionada(indice) {
  if (!ventaSeleccionada) return;
  const item = Array.isArray(ventaSeleccionada.activos) ? ventaSeleccionada.activos[indice] : null;
  if (!item) {
    await swalCj({ icon: 'warning', title: 'Ítem no encontrado' });
    return;
  }

  const conf = await swalCj({
    icon: 'warning',
    title: 'Quitar ítem',
    text: `Se quitará ${String(item.nombre || 'el ítem')} de la venta.`,
    showCancelButton: true,
    confirmButtonText: 'Quitar',
    cancelButtonText: 'Cancelar'
  });
  if (!conf.isConfirmed) return;

  const res = await api('editar_venta_pendiente', {
    venta_id: ventaSeleccionada.venta_id,
    id_cajero: CAJERO_ACTUAL.id || 1,
    nombre_cajero: nombreCajeroReserva(),
    operacion: 'quitar',
    indice: indice,
    motivo: 'Ítem quitado antes del cobro'
  }, 'POST');

  if (!res.success) {
    await swalCj({ icon: 'error', title: res.error || 'No se pudo quitar el ítem' });
    return;
  }

  await swalCj({ icon: 'success', title: 'Ítem quitado', timer: 1200, showConfirmButton: false });
  await refrescarVentaSeleccionadaActual();
}

async function agregarItemAventaSeleccionada() {
  abrirModalAgregarItemVenta();
}

let _aiTimerBusqueda = null;
let _aiProductoSeleccionado = null;
let _aiContexto = 'venta_pendiente';
let _aiTimerRecotizacionVd = null;

function _aiActualizarPillPrecio(precio, recotizado = false) {
  const pill = document.getElementById('aiPrecioPill');
  if (!pill) return;
  const esVentaDirecta = _aiContexto === 'venta_directa';
  if (esVentaDirecta) {
    pill.textContent = (recotizado ? 'Precio final $' : 'Precio estimado $') + fmt(precio || 0);
    return;
  }
  pill.textContent = 'Precio sugerido $' + fmt(precio || 0);
}

function _aiOnCantidadInput() {
  if (_aiContexto !== 'venta_directa') return;
  _aiProgramarRecotizacionVentaDirecta();
}

function _aiProgramarRecotizacionVentaDirecta() {
  if (_aiContexto !== 'venta_directa' || !_aiProductoSeleccionado) return;
  clearTimeout(_aiTimerRecotizacionVd);
  _aiTimerRecotizacionVd = setTimeout(function() {
    _aiRecotizarPrecioVentaDirecta();
  }, 220);
}

async function _aiRecotizarPrecioVentaDirecta() {
  if (_aiContexto !== 'venta_directa' || !_aiProductoSeleccionado) return;
  const codigoProducto = String(_aiProductoSeleccionado.codigo || '').trim();
  const cantidadInput = document.getElementById('aiCantidad');
  const cantidad = parseFloat(String(cantidadInput ? cantidadInput.value : '0').replace(',', '.')) || 0;
  if (!codigoProducto || !(cantidad > 0)) return;
  let acumulado = 0;
  if (Array.isArray(vdItems)) {
    vdItems.filter(i => !i.cancelado && String(i.codigo || '').trim() === codigoProducto).forEach(i => {
      acumulado += (parseFloat(i.cantidad) || 0);
    });
  }
  const cantTotal = cantidad + acumulado;
  try {
    const ctxVd = _vdContextoPrecio();
    const cot = await api('buscar', {
      codigo: codigoProducto,
      modo_venta: ctxVd.modo_venta,
      id_cliente: ctxVd.id_cliente,
      cantidad: cantTotal
    });
    if (cot && cot.success) {
      const precioCotizado = parseFloat(cot.data && cot.data.precio ? cot.data.precio : 0) || 0;
      if (precioCotizado > 0) {
        _aiProductoSeleccionado.precio = precioCotizado;
        _aiActualizarPillPrecio(precioCotizado, true);
      }
    }
  } catch (_) {}
}

function _aiSetAgregarEnabled(enabled) {
  const buttonTop = document.getElementById('aiBtnAgregar');
  const buttonFooter = document.getElementById('aiBtnAgregarFooter');
  if (buttonTop) buttonTop.disabled = !enabled;
  if (buttonFooter) buttonFooter.disabled = !enabled;
}

function _aiAplicarContextoVisual() {
  const title = document.getElementById('aiTitle');
  const subtitle = document.getElementById('aiSubtitle');
  const btnTop = document.getElementById('aiBtnAgregar');
  const btnFooter = document.getElementById('aiBtnAgregarFooter');
  const esVentaDirecta = _aiContexto === 'venta_directa';
  if (title) title.textContent = esVentaDirecta ? 'Agregar producto a Venta Directa' : 'Agregar ítem';
  if (subtitle) {
    if (esVentaDirecta) {
      const ctx = (typeof _vdContextoPrecio === 'function') ? _vdContextoPrecio() : { id_cliente: 0 };
      const nombreCli = vdClienteSeleccionado ? String(vdClienteSeleccionado.nombre || 'Cliente').trim() : '';
      subtitle.textContent = ctx.id_cliente > 0
        ? ('Cliente: ' + nombreCli + '. Se usa el precio por cliente de cada producto.')
        : 'Sin cliente: precio de mostrador. Elegí el cliente en Venta Directa para precios especiales.';
    } else {
      subtitle.textContent = 'Buscá por código, nombre o escaneá el producto y elegí la cantidad.';
    }
  }
  if (btnTop) btnTop.textContent = esVentaDirecta ? 'Agregar al carrito' : 'Agregar';
  if (btnFooter) btnFooter.textContent = esVentaDirecta ? 'Agregar al carrito' : 'Agregar ítem';
}

function abrirModalAgregarItemVenta(contexto = 'venta_pendiente') {
  const esVentaDirecta = contexto === 'venta_directa';
  if (!esVentaDirecta && !ventaSeleccionada) return;
  _aiContexto = esVentaDirecta ? 'venta_directa' : 'venta_pendiente';
  clearTimeout(_aiTimerRecotizacionVd);
  _aiProductoSeleccionado = null;
  _aiAplicarContextoVisual();
  const query = document.getElementById('aiQuery');
  if (query) query.value = '';
  const results = document.getElementById('aiResultados');
  if (results) results.innerHTML = '<div class="ai-empty-state">Escribí un código, parte del nombre o escaneá un producto para buscarlo.</div>';
  const selection = document.getElementById('aiSeleccion');
  if (selection) selection.innerHTML = '<div class="ai-empty-state">Todavía no seleccionaste ningún producto.</div>';
  const qty = document.getElementById('aiCantidad');
  if (qty) qty.value = '1';
  _aiSetAgregarEnabled(false);
  const modal = document.getElementById('aiModal');
  if (modal) modal.classList.add('open');
  setTimeout(function() {
    const focusQuery = document.getElementById('aiQuery');
    if (focusQuery) focusQuery.focus();
    _aiBuscarProductos('');
  }, 90);
}

function cerrarModalAgregarItemVenta() {
  const modal = document.getElementById('aiModal');
  if (modal) modal.classList.remove('open');
  clearTimeout(_aiTimerRecotizacionVd);
  // Si la venta directa sigue abierta, volver el foco al escaneo / carrito.
  const vdModal = document.getElementById('modal-venta-directa');
  if (vdModal && !vdModal.classList.contains('hidden')) {
    setTimeout(function () {
      const inp = document.getElementById('vd-scan-input');
      if (inp) inp.focus();
    }, 60);
  }
}

function _aiRenderProductoSeleccionado(prod) {
  const unidad = String(prod.unidad || 'KG').toUpperCase();
  const stock = parseFloat(prod.stock || 0) || 0;
  const precio = parseFloat(prod.precio || 0) || 0;
  const codigo = String(prod.codigo || '');
  const selection = document.getElementById('aiSeleccion');
  if (!selection) return;
  selection.innerHTML =
    '<div class="ai-selected-card">' +
      '<div class="ai-selected-top">' +
        '<div style="min-width:0;">' +
          '<div class="ai-selected-name">' + escapeHtmlTicket(prod.nombre || 'Producto') + '</div>' +
          '<div class="ai-selected-sub">Código ' + escapeHtmlTicket(codigo) + ' · Stock ' + fmtCantStock(stock) + ' ' + escapeHtmlTicket(unidad) + '</div>' +
          '<div class="ai-selected-pill" id="aiPrecioPill">Precio sugerido $' + fmt(precio) + '</div>' +
        '</div>' +
        '<button type="button" onclick="_aiDeseleccionarProducto()" style="border:0;background:#e2e8f0;color:#0f172a;font-weight:800;padding:8px 10px;border-radius:8px;cursor:pointer;">Cambiar</button>' +
      '</div>' +
    '</div>';

  const cantidad = document.getElementById('aiCantidad');
  const cantidadLabel = document.getElementById('aiCantidadLabel');
  const esUnidad = unidad === 'UN' || unidad === 'U' || unidad === 'UND' || unidad === 'UNIDAD';
  if (cantidad) {
    cantidad.step = esUnidad ? '1' : '0.001';
    cantidad.min = esUnidad ? '1' : '0.001';
    cantidad.dataset.codigoProducto = codigo;
  }
  if (cantidadLabel) {
    cantidadLabel.textContent = esUnidad ? 'Cantidad (unidad)' : 'Cantidad (kg)';
  }
  _aiActualizarPillPrecio(precio, false);
  if (_aiContexto === 'venta_directa') {
    _aiProgramarRecotizacionVentaDirecta();
  }
  _aiSetAgregarEnabled(true);
}

let _aiSelectedIndex = -1;

function _aiHighlightResult(index) {
  const cont = document.getElementById('aiResultados');
  if (!cont) return;
  const items = cont.querySelectorAll('.ai-result');
  const filas = window._aiUltimosResultados || [];
  if (!items.length || !filas.length) return;

  if (index < 0) index = 0;
  if (index >= items.length) index = items.length - 1;
  _aiSelectedIndex = index;

  items.forEach(function(el, i) {
    if (i === _aiSelectedIndex) {
      el.classList.add('active');
      el.scrollIntoView({ block: 'nearest' });
    } else {
      el.classList.remove('active');
    }
  });

  const prod = filas[_aiSelectedIndex];
  if (prod) {
    _aiProductoSeleccionado = prod;
    _aiRenderProductoSeleccionado(prod);
  }
}

function _aiOnQueryKeydown(e) {
  const cont = document.getElementById('aiResultados');
  const items = cont ? cont.querySelectorAll('.ai-result') : [];

  if (e.key === 'ArrowDown') {
    e.preventDefault();
    if (items.length > 0) {
      _aiHighlightResult(_aiSelectedIndex + 1);
    } else {
      const cantEl = document.getElementById('aiCantidad');
      if (cantEl) {
        cantEl.focus();
        if (typeof cantEl.select === 'function') cantEl.select();
      }
    }
    return;
  }

  if (e.key === 'ArrowUp') {
    e.preventDefault();
    if (items.length > 0) {
      _aiHighlightResult(_aiSelectedIndex - 1);
    }
    return;
  }

  if (e.key === 'ArrowRight') {
    const qInp = e.target;
    if (qInp && qInp.selectionStart === qInp.value.length) {
      e.preventDefault();
      const cantEl = document.getElementById('aiCantidad');
      if (cantEl) {
        cantEl.focus();
        if (typeof cantEl.select === 'function') cantEl.select();
      }
      return;
    }
  }

  if (e.key === 'Enter') {
    e.preventDefault();
    if (_aiProductoSeleccionado) {
      const cantEl = document.getElementById('aiCantidad');
      if (cantEl) {
        cantEl.focus();
        if (typeof cantEl.select === 'function') cantEl.select();
      }
    } else if (items.length > 0) {
      _aiHighlightResult(0);
      const cantEl = document.getElementById('aiCantidad');
      if (cantEl) {
        cantEl.focus();
        if (typeof cantEl.select === 'function') cantEl.select();
      }
    }
    return;
  }

  if (e.key === 'Escape') {
    e.preventDefault();
    cerrarModalAgregarItemVenta();
    return;
  }

  if (e.key === 'F2' || e.key === 'F4' || e.key === 'F9') {
    if (_aiContexto === 'venta_directa') {
      e.preventDefault();
      cerrarModalAgregarItemVenta();
      setTimeout(crearVentaDirecta, 60);
    }
    return;
  }
}

function _aiOnCantidadKeydown(e) {
  if (e.key === 'Enter') {
    e.preventDefault();
    _aiAgregarSeleccionado();
    return;
  }

  if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
    const cantInp = e.target;
    if (e.key === 'ArrowUp' || (cantInp && cantInp.selectionStart === 0)) {
      e.preventDefault();
      const qEl = document.getElementById('aiQuery');
      if (qEl) {
        qEl.focus();
        if (typeof qEl.select === 'function') qEl.select();
      }
      return;
    }
  }

  if (e.key === 'Escape') {
    e.preventDefault();
    cerrarModalAgregarItemVenta();
    return;
  }

  if (e.key === 'F2' || e.key === 'F4' || e.key === 'F9') {
    if (_aiContexto === 'venta_directa') {
      e.preventDefault();
      cerrarModalAgregarItemVenta();
      setTimeout(crearVentaDirecta, 60);
    }
    return;
  }
}

function _aiRenderResultados(lista, q) {
  const cont = document.getElementById('aiResultados');
  if (!cont) return;
  if (!Array.isArray(lista) || !lista.length) {
    cont.innerHTML = '<div class="ai-empty-state">No hay resultados para “' + escapeHtmlTicket(q || '') + '”. Probá con parte del nombre o escaneá el código.</div>';
    _aiSelectedIndex = -1;
    return;
  }

  const encabezado = '<div style="font-size:12px;color:#64748b;margin:0 0 8px;">Mostrando <strong>' + lista.length + '</strong> producto' + (lista.length === 1 ? '' : 's') + (q ? (' para “' + escapeHtmlTicket(q) + '”') : '') + '</div>';

  cont.innerHTML = encabezado + lista.map(function(prod, idx) {
    const codigo = String(prod.codigo || '');
    const nombre = String(prod.nombre || '');
    const unidad = String(prod.unidad || 'KG').toUpperCase();
    const stock = parseFloat(prod.stock || 0) || 0;
    const precio = parseFloat(prod.precio || 0) || 0;
    return '<div class="ai-result' + (idx === 0 ? ' active' : '') + '" onclick="_aiHighlightResult(' + idx + ')" data-ai-index="' + idx + '">' +
      '<div class="ai-result-main">' +
        '<div class="ai-result-name">' + escapeHtmlTicket(nombre) + '</div>' +
        '<div class="ai-result-meta"><span>Código ' + escapeHtmlTicket(codigo) + '</span><span>' + escapeHtmlTicket(unidad) + '</span><span>Stock ' + fmtCantStock(stock) + '</span></div>' +
      '</div>' +
      '<div class="ai-result-price">Precio sugerido<strong>$' + fmt(precio) + '</strong></div>' +
    '</div>';
  }).join('');

  _aiSelectedIndex = 0;
  _aiHighlightResult(0);
}

function _aiSeleccionarProducto(indice) {
  _aiHighlightResult(indice);
}

async function _aiBuscarProductos(q, opciones = {}) {
  const query = String(q || '').trim();
  const unidadFiltro = String(opciones.unidad || '').trim().toUpperCase();
  const cont = document.getElementById('aiResultados');
  if (cont) cont.innerHTML = '<div class="ai-empty-state">Buscando productos...</div>';
  try {
    let modoVentaBuscar = ventaSeleccionada ? (ventaSeleccionada.modo_venta || 'minorista') : 'minorista';
    let idClienteBuscar = ventaSeleccionada ? (parseInt(ventaSeleccionada.id_cliente || 0, 10) || 0) : 0;
    if (_aiContexto === 'venta_directa') {
      const ctxVd = _vdContextoPrecio();
      modoVentaBuscar = ctxVd.modo_venta;
      idClienteBuscar = ctxVd.id_cliente;
    }
    const params = {
      query: query,
      // Catálogo completo (antes 24 y por eso “faltaban” productos en venta directa).
      limit: 1000,
      modo_venta: modoVentaBuscar,
      id_cliente: idClienteBuscar
    };
    if (unidadFiltro === 'KG' || unidadFiltro === 'UN') {
      params.unidad = unidadFiltro;
    }
    const res = await api('buscar_productos', params);
    const lista = res && res.success && Array.isArray(res.data) ? res.data : [];
    window._aiUltimosResultados = lista;
    _aiRenderResultados(lista, query);
  } catch (e) {
    if (cont) cont.innerHTML = '<div class="ai-empty-state">Error al buscar productos.</div>';
  }
}

function _aiFiltrarRapido(valor) {
  const q = String(valor || '').trim();
  clearTimeout(_aiTimerBusqueda);
  _aiTimerBusqueda = setTimeout(function() {
    _aiBuscarProductos(q);
  }, 180);
}

async function _aiAgregarSeleccionado() {
  if (!_aiProductoSeleccionado) return;
  if (_aiContexto !== 'venta_directa' && !ventaSeleccionada) return;
  const prod = _aiProductoSeleccionado;
  const codigoProducto = String(prod.codigo || '').trim();
  const cantidadInput = document.getElementById('aiCantidad');
  const cantidad = parseFloat(String(cantidadInput ? cantidadInput.value : '0').replace(',', '.')) || 0;
  const unidad = String(prod.unidad || 'KG').toUpperCase();
  const esUnidad = unidad === 'UN' || unidad === 'U' || unidad === 'UND' || unidad === 'UNIDAD';
  if (!(cantidad > 0)) {
    await swalCj({ icon: 'warning', title: 'Ingresá una cantidad válida' });
    return;
  }
  if (!codigoProducto) {
    await swalCj({ icon: 'warning', title: 'El producto seleccionado no tiene código válido' });
    return;
  }
  if (esUnidad && Math.round(cantidad) !== cantidad) {
    await swalCj({ icon: 'warning', title: 'La cantidad debe ser entera' });
    return;
  }

  if (_aiContexto === 'venta_directa') {
    await _vdAgregarItemAlCarrito({
      codigo: codigoProducto,
      nombre: String(prod.nombre || 'Producto'),
      precio: parseFloat(prod.precio || 0) || 0,
      unidad: unidad
    }, cantidad);
    // Mantener el buscador abierto para seguir cargando ítems.
    _aiProductoSeleccionado = null;
    const query = document.getElementById('aiQuery');
    if (query) query.value = '';
    const selection = document.getElementById('aiSeleccion');
    if (selection) selection.innerHTML = '<div class="ai-empty-state">Producto agregado. Buscá el siguiente.</div>';
    const qty = document.getElementById('aiCantidad');
    if (qty) qty.value = '1';
    _aiSetAgregarEnabled(false);
    _aiBuscarProductos('');
    setTimeout(function () {
      const focusQuery = document.getElementById('aiQuery');
      if (focusQuery) {
        focusQuery.focus();
        focusQuery.select();
      }
    }, 40);
    return;
  }

  const res = await api('editar_venta_pendiente', {
    venta_id: ventaSeleccionada.venta_id,
    id_cajero: CAJERO_ACTUAL.id,
    nombre_cajero: nombreCajeroReserva(),
    operacion: 'agregar',
    codigo_producto: codigoProducto,
    cantidad: cantidad,
    motivo: 'Ítem agregado desde buscador antes del cobro'
  }, 'POST');

  if (!res.success) {
    await swalCj({ icon: 'error', title: res.error || 'No se pudo agregar el ítem' });
    return;
  }

  cerrarModalAgregarItemVenta();
  await swalCj({ icon: 'success', title: 'Ítem agregado', timer: 1100, showConfirmButton: false });
  await refrescarVentaSeleccionadaActual();
}

function _aiDeseleccionarProducto() {
  _aiProductoSeleccionado = null;
  const selection = document.getElementById('aiSeleccion');
  if (selection) selection.innerHTML = '<div class="ai-empty-state">Todavía no seleccionaste ningún producto.</div>';
  const cantidad = document.getElementById('aiCantidad');
  if (cantidad) {
    delete cantidad.dataset.codigoProducto;
  }
  _aiSetAgregarEnabled(false);
  const query = document.getElementById('aiQuery');
  if (query) query.focus();
}

function _crearFila(m) {
  const rowId = 'pr' + (++_pagoRowCounter);
  return { rowId, idMetodo: parseInt(m.id_metodo_pago, 10), nombre: m.nombre, color: m.color_hex || '#667EEA', requiereRef: !!m.requiere_referencia };
}

function _sincronizarFilasPago(metodosCobro) {
  const metodosValidos = Array.isArray(metodosCobro) ? metodosCobro : [];
  const metodosPorId = new Map(metodosValidos.map(function (m) {
    return [parseInt(m.id_metodo_pago || 0, 10) || 0, m];
  }));

  let maxRowId = 0;
  const filasExistentes = Array.isArray(pagosFilas) ? pagosFilas : [];
  const filasSincronizadas = filasExistentes.map(function (fila) {
    const metodo = metodosPorId.get(parseInt(fila && fila.idMetodo ? fila.idMetodo : 0, 10) || 0);
    if (!metodo) return null;
    const rowId = String(fila.rowId || '');
    const match = /^pr(\d+)$/.exec(rowId);
    if (match) {
      maxRowId = Math.max(maxRowId, parseInt(match[1], 10) || 0);
    }
    return {
      rowId: rowId || ('pr' + (++maxRowId)),
      idMetodo: parseInt(metodo.id_metodo_pago, 10),
      nombre: metodo.nombre,
      color: metodo.color_hex || '#667EEA',
      requiereRef: !!metodo.requiere_referencia
    };
  }).filter(Boolean);

  if (filasSincronizadas.length) {
    _pagoRowCounter = Math.max(_pagoRowCounter, maxRowId);
    const idsPresentes = new Set(filasSincronizadas.map(function (fila) { return fila.idMetodo; }));
    let agregoMetodos = false;
    metodosValidos.forEach(function (m) {
      const idMetodo = parseInt(m.id_metodo_pago || 0, 10) || 0;
      if (!idMetodo || idsPresentes.has(idMetodo)) return;
      filasSincronizadas.push(_crearFila(m));
      idsPresentes.add(idMetodo);
      agregoMetodos = true;
    });
    const rowIds = new Set(filasSincronizadas.map(function (fila) { return fila.rowId; }));
    Object.keys(montosPago || {}).forEach(function (key) {
      const rowId = key.indexOf('ref_') === 0 ? key.substring(4) : key;
      if (!rowIds.has(rowId)) delete montosPago[key];
    });
    pagosFilas = filasSincronizadas;
    // true si se agregaron métodos nuevos (p.ej. cuenta corriente al asignar cliente)
    return agregoMetodos;
  }

  _pagoRowCounter = 0;
  pagosFilas = metodosValidos.map(function (m) { return _crearFila(m); });
  return true;
}

function manejarKeydownPago(ev) {
  if (!ev || ev.key !== 'Enter') return;
  ev.preventDefault();
  ev.stopPropagation();
}

let activeDesgloseRowId = null;

function abrirModalDesglosePagoVenta(rowId) {
  const fila = (pagosFilas || []).find(f => f.rowId === rowId);
  if (!fila) return;
  activeDesgloseRowId = rowId;

  const titleEl = document.getElementById('titleModalDesglosePagoVenta');
  if (titleEl) {
    titleEl.innerHTML = `<i class="fas fa-layer-group"></i> Desglose en Sub-transferencias — <span style="color:var(--cj-accent);">${escapeHtmlTicket(fila.nombre)}</span>`;
  }

  const container = document.getElementById('contenedorSubtransferenciasPagoVenta');
  if (container) {
    container.innerHTML = '';
    const currentSubs = Array.isArray(montosPago['sub_' + rowId]) ? montosPago['sub_' + rowId] : [];
    if (currentSubs.length > 0) {
      currentSubs.forEach(s => {
        agregarFilaSubtransferenciaPagoVenta(s.monto, s.nro_comprobante, s.banco_origen);
      });
    } else {
      const montoAct = parseFloat(montosPago[rowId] || 0) || '';
      const refAct = montosPago['ref_' + rowId] || '';
      agregarFilaSubtransferenciaPagoVenta(montoAct, refAct, '');
    }
  }
  recalcularTotalSubtransferenciasPagoVenta();
  document.getElementById('modal-desglose-pago-venta').classList.remove('hidden');
}

function cerrarModalDesglosePagoVenta(guardar = false) {
  const m = document.getElementById('modal-desglose-pago-venta');
  if (m) m.classList.add('hidden');
  activeDesgloseRowId = null;
}

function agregarFilaSubtransferenciaPagoVenta(montoVal = '', compVal = '', bancoVal = '') {
  const container = document.getElementById('contenedorSubtransferenciasPagoVenta');
  if (!container) return;
  const row = document.createElement('div');
  row.className = 'fila-subtransferencia-venta';
  row.style.cssText = 'display:grid;grid-template-columns:110px 1fr 1fr 32px;gap:6px;align-items:center;margin-bottom:6px;';
  row.innerHTML = `
    <input type="number" step="0.01" min="0.01" class="sub-monto-venta" placeholder="Monto ($)" value="${montoVal || ''}" oninput="recalcularTotalSubtransferenciasPagoVenta()" style="font-size:13px;padding:6px 8px;border:1px solid var(--cj-border);border-radius:6px;background:var(--cj-surface);color:var(--cj-text);" required>
    <input type="text" class="sub-comp-venta" placeholder="N° Comprobante / Ref" value="${escapeHtmlTicket(compVal || '')}" style="font-size:13px;padding:6px 8px;border:1px solid var(--cj-border);border-radius:6px;background:var(--cj-surface);color:var(--cj-text);">
    <input type="text" class="sub-banco-venta" placeholder="Banco / Obs" value="${escapeHtmlTicket(bancoVal || '')}" style="font-size:13px;padding:6px 8px;border:1px solid var(--cj-border);border-radius:6px;background:var(--cj-surface);color:var(--cj-text);">
    <button type="button" onclick="eliminarFilaSubtransferenciaPagoVenta(this)" title="Quitar fila" style="background:#fee2e2;border:1px solid #fca5a5;color:#dc2626;border-radius:6px;cursor:pointer;padding:4px 0;text-align:center;font-weight:bold;height:32px;">✕</button>
  `;
  container.appendChild(row);
  recalcularTotalSubtransferenciasPagoVenta();
}

function eliminarFilaSubtransferenciaPagoVenta(btn) {
  const row = btn.closest('.fila-subtransferencia-venta');
  if (row) {
    row.remove();
    recalcularTotalSubtransferenciasPagoVenta();
  }
}

function recalcularTotalSubtransferenciasPagoVenta() {
  const inputs = document.querySelectorAll('.sub-monto-venta');
  let total = 0;
  inputs.forEach(function (input) {
    const val = parseFloat(input.value) || 0;
    if (val > 0) total += val;
  });
  const foot = document.getElementById('footTotalSubtransfPagoVenta');
  if (foot) foot.textContent = '$' + fmt(total);
}

function guardarDesglosePagoVenta() {
  if (!activeDesgloseRowId) return;
  const rows = document.querySelectorAll('.fila-subtransferencia-venta');
  const list = [];
  let total = 0;
  rows.forEach(function (r) {
    const mInput = r.querySelector('.sub-monto-venta');
    const cInput = r.querySelector('.sub-comp-venta');
    const bInput = r.querySelector('.sub-banco-venta');
    const m = parseFloat(mInput ? mInput.value : 0) || 0;
    if (m > 0) {
      list.push({
        monto: m,
        nro_comprobante: cInput ? cInput.value.trim() : '',
        banco_origen: bInput ? bInput.value.trim() : ''
      });
      total += m;
    }
  });

  if (list.length > 0) {
    montosPago['sub_' + activeDesgloseRowId] = list;
    montosPago[activeDesgloseRowId] = Math.round(total * 100) / 100;
    if (!montosPago['ref_' + activeDesgloseRowId] && list[0].nro_comprobante) {
      montosPago['ref_' + activeDesgloseRowId] = list[0].nro_comprobante;
    }
  } else {
    delete montosPago['sub_' + activeDesgloseRowId];
  }

  cerrarModalDesglosePagoVenta();
  renderPagoInputs();
  actualizarResumen();
}

function renderPagoInputs() {
  let html = '<div style="font-size:11px;color:var(--cj-muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:6px;">Forma de pago</div>';
  const ajusteActivo = obtenerAjusteCobroTemporal();
  pagosFilas.forEach(function(fila) {
    const val = montosPago[fila.rowId] ?? '';
    const ref = montosPago['ref_' + fila.rowId] ?? '';
    const txId = parseInt(montosPago['tx_' + fila.rowId] || 0, 10) || 0;
    const ajusteFila = ajusteActivo && ajusteActivo.rowId === fila.rowId ? ajusteActivo : null;
    const subCount = (Array.isArray(montosPago['sub_' + fila.rowId])) ? montosPago['sub_' + fila.rowId].length : 0;
    const refInput = fila.requiereRef
      ? `<input class="pir-ref" type="text" placeholder="Referencia / ID transf." value="${ref}" data-rowid="${fila.rowId}" oninput="guardarRef(this)" onkeydown="manejarKeydownPago(event)" />`
      : '';
    const btnTransfer = metodoPermiteAsociarTransferencia(fila.idMetodo)
      ? `<button type="button" class="pir-auto" onclick="asociarTransferenciaFila('${fila.rowId}')" title="Asociar transferencia pendiente">${txId > 0 ? `Tx #${txId}` : 'Asociar transf.'}</button>`
      : '';
    const btnSubtransf = metodoPermiteAsociarTransferencia(fila.idMetodo)
      ? `<button type="button" class="pir-auto${subCount > 0 ? ' active-sub' : ''}" style="${subCount > 0 ? 'background:#0284c7;color:#fff;border-color:#0284c7;font-weight:700;' : ''}" onclick="abrirModalDesglosePagoVenta('${fila.rowId}')" title="Desglosar en sub-transferencias">${subCount > 0 ? `<i class="fas fa-layer-group"></i> Sub (${subCount})` : 'Sub-transf.'}</button>`
      : '';
    const delBtn = pagosFilas.length > 1 ? `<button type="button" class="pir-del" title="Quitar" onclick="eliminarFilaPago('${fila.rowId}')">×</button>` : '';
    html += `<div class="pago-input-row">
      <span class="pir-color" style="background:${fila.color}"></span>
      <span class="pir-nombre">${fila.nombre}</span>
      ${refInput}
      <input type="number" min="0" step="0.01" placeholder="$0.00" value="${val}"
             data-rowid="${fila.rowId}" oninput="actualizarPago(this)" onkeydown="manejarKeydownPago(event)" ${subCount > 0 ? 'readonly style="opacity:0.9;"' : ''} />
      <button type="button" class="pir-auto" onclick="asignarSaldoFilaMetodo('${fila.rowId}')">Saldo</button>
      ${btnTransfer}
      ${btnSubtransf}
      <input class="pir-ajuste-pct" type="number" min="0.01" max="100" step="0.01" placeholder="%" id="ajuste-pct-${fila.rowId}" title="Porcentaje a aplicar" value="${ajusteFila ? ajusteFila.porcentaje : ''}" onkeydown="manejarKeydownPago(event)" />
            <button type="button" class="pir-aplicar" onclick="aplicarAjusteMetodo('${fila.rowId}')">${ajusteFila ? 'Quitar' : 'Aplicar'}</button>
      ${ajusteFila ? `<span style="font-size:11px;color:#fbbf24;font-weight:800;white-space:nowrap;">+$${fmt(ajusteFila.monto)}</span>` : ''}
      <button type="button" class="pir-dup" title="Agregar otro ${fila.nombre}" onclick="agregarFilaPago(${fila.idMetodo},'${fila.rowId}')">+</button>
      ${delBtn}
    </div>`;
  });
  document.getElementById('pago-inputs').innerHTML = html;
}

function agregarFilaPago(idMetodo, afterRowId) {
  const m = (metodosPago || []).find(function(x) { return parseInt(x.id_metodo_pago, 10) === parseInt(idMetodo, 10); });
  if (!m) return;
  const newFila = _crearFila(m);
  const idx = pagosFilas.findIndex(function(f) { return f.rowId === afterRowId; });
  if (idx >= 0) pagosFilas.splice(idx + 1, 0, newFila); else pagosFilas.push(newFila);
  renderPagoInputs();
  actualizarResumen();
}

function eliminarFilaPago(rowId) {
  if (pagosFilas.length <= 1) return;
  const ajusteActivo = obtenerAjusteCobroTemporal();
  if (ajusteActivo && ajusteActivo.rowId === rowId) {
    limpiarAjusteCobroTemporal();
  }
  pagosFilas = pagosFilas.filter(function(f) { return f.rowId !== rowId; });
  delete montosPago[rowId];
  delete montosPago['ref_' + rowId];
  delete montosPago['tx_' + rowId];
  delete montosPago['sub_' + rowId];
  renderPagoInputs();
  actualizarResumen();
}

function metodoPermiteAsociarTransferencia(idMetodoPago) {
  const id = parseInt(idMetodoPago || 0, 10) || 0;
  if (!id) return false;
  const metodo = (metodosPago || []).find(function (m) {
    return (parseInt(m.id_metodo_pago || 0, 10) || 0) === id;
  });
  if (!metodo) return false;
  const codigo = String(metodo.codigo || '').toLowerCase().trim();
  if (codigo === 'efectivo' || codigo === 'cash' || codigo === 'efvo') return false;
  if (codigo === 'cuenta_corriente' || codigo === 'cta_cte' || codigo === 'cuentacorriente') return false;
  return true;
}

function obtenerCodigoMetodoPago(idMetodoPago) {
  const id = parseInt(idMetodoPago || 0, 10) || 0;
  if (!id) return '';
  const metodo = (metodosPago || []).find(function (m) {
    return (parseInt(m.id_metodo_pago || 0, 10) || 0) === id;
  });
  return metodo ? String(metodo.codigo || '').toLowerCase().trim() : '';
}

async function buscarTransferenciasPendientesParaFila(rowId) {
  const fila = (pagosFilas || []).find(function (f) { return f.rowId === rowId; }) || null;
  if (!fila) return [];

  const monto = parseFloat(montosPago[rowId] || 0) || 0;
  const referencia = String(montosPago['ref_' + rowId] || '').trim();
  const codigoMetodo = obtenerCodigoMetodoPago(fila.idMetodo);

  // Trae sugerencias por contexto de fila y además las últimas 20 pendientes generales.
  const [resSugeridas, resUltimas] = await Promise.all([
    api('transferencias_pendientes_buscar', {
      monto: monto > 0 ? monto.toFixed(2) : '0',
      referencia,
      codigo_metodo: codigoMetodo,
      limit: 60,
      incluir_recientes: 1,
    }),
    api('transferencias_pendientes_buscar', {
      limit: 200,
      codigo_metodo: codigoMetodo,
      incluir_recientes: 1,
    })
  ]);

  const sugeridas = (resSugeridas.success && Array.isArray(resSugeridas.data)) ? resSugeridas.data : [];
  const ultimas = (resUltimas.success && Array.isArray(resUltimas.data)) ? resUltimas.data : [];

  const seen = new Set();
  const merged = [];
  sugeridas.concat(ultimas).forEach(function (t) {
    const id = parseInt(t.id_transferencia_pendiente || 0, 10) || 0;
    if (id <= 0 || seen.has(id)) return;
    seen.add(id);
    merged.push(t);
  });

  merged.sort(function (a, b) {
    const idA = parseInt(a.id_transferencia_pendiente || 0, 10) || 0;
    const idB = parseInt(b.id_transferencia_pendiente || 0, 10) || 0;

    const tsA = Date.parse(String(a.fecha_notificacion || '').replace(' ', 'T')) || 0;
    const tsB = Date.parse(String(b.fecha_notificacion || '').replace(' ', 'T')) || 0;

    if (tsA !== tsB) return tsB - tsA;
    return idB - idA;
  });

  return merged;
}

function formatearOpcionTransferencia(t) {
  const id = parseInt(t.id_transferencia_pendiente || 0, 10) || 0;
  const fuente = String(t.fuente || '').trim() || 'transferencia';
  const monto = parseFloat(t.monto || 0) || 0;
  const moneda = String(t.moneda || 'ARS').trim() || 'ARS';
  const referencia = String(t.referencia || t.external_id || '').trim();
  const ordenante = String(t.ordenante_nombre || t.ordenante_email || '').trim();
  const fecha = String(t.fecha_notificacion || '').trim();
  const partes = [
    '#' + id,
    fuente,
    moneda + ' $' + fmt(monto),
  ];
  if (referencia) partes.push('Ref: ' + referencia);
  if (ordenante) partes.push(ordenante);
  if (fecha) partes.push(fecha);
  return partes.join(' · ');
}

async function asociarTransferenciaFila(rowId) {
  const fila = (pagosFilas || []).find(function (f) { return f.rowId === rowId; }) || null;
  if (!fila || !metodoPermiteAsociarTransferencia(fila.idMetodo)) return;

  const actual = parseInt(montosPago['tx_' + rowId] || 0, 10) || 0;
  const sugeridas = await buscarTransferenciasPendientesParaFila(rowId);
  const sugeridasMap = new Map();
  sugeridas.forEach(function (t) {
    const id = parseInt(t.id_transferencia_pendiente || 0, 10) || 0;
    if (id > 0) sugeridasMap.set(id, t);
  });
  const tarjetas = sugeridas.map(function (t) {
    const id = parseInt(t.id_transferencia_pendiente || 0, 10) || 0;
    const fuente = escapeHtmlTicket(String(t.fuente || 'transferencia'));
    const subfuente = escapeHtmlTicket(String(t.subfuente || '').trim() || '-');
    const referencia = escapeHtmlTicket(String(t.referencia || t.external_id || '').trim() || '-');
    const ordenante = escapeHtmlTicket(String(t.ordenante_nombre || t.ordenante_email || '').trim() || '-');
    const fecha = escapeHtmlTicket(String(t.fecha_notificacion || '').trim() || '-');
    const asunto = escapeHtmlTicket(String(t.asunto || '').trim() || '-');
    const monto = parseFloat(t.monto || 0) || 0;
    const moneda = escapeHtmlTicket(String(t.moneda || 'ARS'));
    return `<button type="button" class="tx-opt-item" data-id="${id}" data-search="${escapeHtmlTicket((String(t.fuente || '') + ' ' + String(t.subfuente || '') + ' ' + String(t.referencia || t.external_id || '') + ' ' + String(t.ordenante_nombre || t.ordenante_email || '') + ' ' + String(t.asunto || '') + ' ' + String(t.detalle || '')).toLowerCase())}" style="text-align:left;border:1px solid #334155;background:#0f172a;color:#e2e8f0;border-radius:8px;padding:8px 10px;display:grid;gap:3px;cursor:pointer;">
      <div style="display:flex;justify-content:space-between;gap:8px;align-items:center;">
        <strong style="color:#93c5fd;">#${id}</strong>
        <span style="color:#facc15;font-weight:700;">${moneda} $${fmt(monto)}</span>
      </div>
      <div style="font-size:12px;color:#cbd5e1;">Fuente: <strong style="color:#a7f3d0;">${fuente}</strong> · <span style="color:#93c5fd;">${subfuente}</span></div>
      <div style="font-size:11px;color:#cbd5e1;line-height:1.3;">${asunto}</div>
      <div style="font-size:12px;color:#cbd5e1;">Ref: ${referencia}</div>
      <div style="font-size:11px;color:#94a3b8;">${ordenante} · ${fecha}</div>
    </button>`;
  }).join('');

  const r = await swalCj({
    title: 'Asociar transferencia',
    html: `<div style="display:grid;gap:8px;text-align:left;">
      <div style="font-size:12px;color:#cbd5e1;line-height:1.4;">Elegí una transferencia pendiente de la lista o cargá un ID manual.</div>
      <label style="display:grid;gap:4px;">
        <span style="font-size:11px;color:#94a3b8;">Sugeridas</span>
        <input id="swal-tx-filter" class="swal2-input" type="text" placeholder="Filtrar por fuente, ref, nombre..." style="margin:0;width:100%;background:#0f172a;color:#e2e8f0;border:1px solid #334155;" />
        <input id="swal-tx-picked" type="hidden" value="${actual > 0 ? String(actual) : ''}" />
        <div id="swal-tx-list" style="max-height:260px;overflow:auto;display:grid;gap:6px;padding:2px;">
          ${tarjetas || '<div style="border:1px dashed #475569;background:#0f172a;color:#94a3b8;border-radius:8px;padding:10px;font-size:12px;">No hay sugerencias para este monto/referencia. Podés ingresar el ID manual.</div>'}
        </div>
      </label>
      <label style="display:grid;gap:4px;">
        <span style="font-size:11px;color:#94a3b8;">ID manual (opcional)</span>
        <input id="swal-tx-id" class="swal2-input" type="number" min="1" step="1" placeholder="Ej: 1234" value="${actual > 0 ? String(actual) : ''}" style="margin:0;width:100%;background:#0f172a;color:#e2e8f0;border:1px solid #334155;" />
      </label>
    </div>`,
    showCancelButton: true,
    showDenyButton: actual > 0,
    denyButtonText: 'Quitar',
    confirmButtonText: 'Asociar',
    cancelButtonText: 'Cancelar',
    didOpen: function () {
      const picked = document.getElementById('swal-tx-picked');
      const manual = document.getElementById('swal-tx-id');
      const filtro = document.getElementById('swal-tx-filter');
      const items = Array.from(document.querySelectorAll('.tx-opt-item'));

      function repaint() {
        const sel = parseInt(String((picked || {}).value || '').trim(), 10) || 0;
        items.forEach(function (el) {
          const id = parseInt(el.getAttribute('data-id') || '0', 10) || 0;
          if (id > 0 && id === sel) {
            el.style.border = '1px solid #22d3ee';
            el.style.background = '#082f49';
          } else {
            el.style.border = '1px solid #334155';
            el.style.background = '#0f172a';
          }
        });
      }

      function aplicarFiltro() {
        const txt = String((filtro || {}).value || '').toLowerCase().trim();
        items.forEach(function (el) {
          const data = String(el.getAttribute('data-search') || '').toLowerCase();
          const show = txt === '' || data.indexOf(txt) !== -1 || String(el.getAttribute('data-id') || '').indexOf(txt) !== -1;
          el.style.display = show ? '' : 'none';
        });
      }

      items.forEach(function (el) {
        el.addEventListener('click', function () {
          const id = parseInt(el.getAttribute('data-id') || '0', 10) || 0;
          if (picked) picked.value = id > 0 ? String(id) : '';
          if (manual) manual.value = id > 0 ? String(id) : '';
          repaint();
        });
      });

      if (filtro) {
        filtro.addEventListener('input', aplicarFiltro);
      }

      aplicarFiltro();
      repaint();
    },
    preConfirm: function () {
      const idManual = parseInt(String((document.getElementById('swal-tx-id') || {}).value || '').trim(), 10) || 0;
      const idLista = parseInt(String((document.getElementById('swal-tx-picked') || {}).value || '').trim(), 10) || 0;
      const idFinal = idManual > 0 ? idManual : idLista;
      if (idFinal <= 0) {
        Swal.showValidationMessage('Seleccioná una transferencia o ingresá un ID válido.');
        return false;
      }
      return { idTransferencia: idFinal };
    }
  });

  if (r.isDenied) {
    delete montosPago['tx_' + rowId];
    renderPagoInputs();
    actualizarResumen();
    return;
  }
  if (!r.isConfirmed) return;

  const idTx = parseInt(String(r.value && r.value.idTransferencia ? r.value.idTransferencia : '').trim(), 10) || 0;
  if (idTx <= 0) {
    await swalCj({ icon: 'warning', title: 'ID inválido', text: 'Ingresá un ID de transferencia válido.' });
    return;
  }

  let txData = sugeridasMap.get(idTx) || null;
  if (!txData) {
    const resTx = await api('transferencias_pendientes_buscar', {
      id_transferencia_pendiente: idTx,
      limit: 5,
    });
    if (resTx.success && Array.isArray(resTx.data) && resTx.data.length > 0) {
      txData = resTx.data[0] || null;
    }
  }

  if (txData) {
    const montoTx = parseFloat(txData.monto || 0) || 0;
    if (montoTx > 0) {
      const saldoTotal = Math.round(obtenerSaldoActualCobro() * 100) / 100;
      let sumaOtros = 0;
      pagosFilas.forEach(function (f) {
        if (f.rowId !== rowId) sumaOtros += parseFloat(montosPago[f.rowId] || 0);
      });
      const restante = Math.max(0, Math.round((saldoTotal - sumaOtros) * 100) / 100);
      const montoFila = restante > 0 ? Math.min(montoTx, restante) : montoTx;
      if (montoFila > 0) {
        montosPago[rowId] = Math.round(montoFila * 100) / 100;
      }
    }

    const refTx = String(txData.referencia || txData.external_id || '').trim();
    if (refTx !== '' && !String(montosPago['ref_' + rowId] || '').trim()) {
      montosPago['ref_' + rowId] = refTx;
    }
  }

  montosPago['tx_' + rowId] = idTx;
  renderPagoInputs();
  actualizarResumen();
}

function asignarSaldoFilaMetodo(rowId) {
  const saldoTotal = Math.round(obtenerSaldoActualCobro() * 100) / 100;
  if (!saldoTotal || saldoTotal <= 0) return;
  let sumaOtros = 0;
  pagosFilas.forEach(function(f) { if (f.rowId !== rowId) sumaOtros += parseFloat(montosPago[f.rowId] || 0); });
  const restante = Math.max(0, Math.round((saldoTotal - sumaOtros) * 100) / 100);
  if (restante > 0) montosPago[rowId] = restante; else delete montosPago[rowId];
  renderPagoInputs();
  actualizarResumen();
}

function guardarRef(el) {
  montosPago['ref_' + el.dataset.rowid] = el.value;
}

function actualizarPago(el) {
  const rowId = el.dataset.rowid;
  const val = parseFloat(el.value) || 0;
  if (val > 0) montosPago[rowId] = val; else delete montosPago[rowId];
  actualizarResumen();
}

function esMetodoCuentaCorriente(idMetodoPago) {
  const id = parseInt(idMetodoPago || 0, 10) || 0;
  if (!id) return false;
  const metodo = (metodosPago || []).find(function (m) {
    return (parseInt(m.id_metodo_pago || 0, 10) || 0) === id;
  });
  if (!metodo) return false;
  const codigo = String(metodo.codigo || '').toLowerCase().trim();
  return codigo === 'cuenta_corriente' || codigo === 'cta_cte' || codigo === 'cuentacorriente';
}

/** Cuenta corriente usable en cobro: activa y con margen (sin límite o disponible > 0). */
function clientePuedeCobrarCuentaCorriente(clienteEstado) {
  if (!clienteEstado || (parseInt(clienteEstado.ctaCte || 0, 10) !== 1)) return false;
  const limite = Math.max(0, parseFloat(clienteEstado.limiteSaldoDeudor || 0) || 0);
  if (limite <= 0) return true;
  const disponible = clienteEstado.disponibleSaldoDeudor != null
    ? parseFloat(clienteEstado.disponibleSaldoDeudor)
    : (limite - (parseFloat(clienteEstado.saldoCtaCte || 0) || 0));
  return (parseFloat(disponible) || 0) > 0.001;
}

function obtenerMontoCuentaCorrienteSeleccionado() {
  let total = 0;
  pagosFilas.forEach(function(f) {
    if (esMetodoCuentaCorriente(f.idMetodo)) total += parseFloat(montosPago[f.rowId] || 0);
  });
  return Math.round(total * 100) / 100;
}

function obtenerEstadoLimiteCuentaCorriente(venta) {
  const v = venta || ventaSeleccionada;
  if (!v) return null;
  const clienteEstado = v.cliente_estado_cuenta || null;
  if (!clienteEstado || (parseInt(clienteEstado.ctaCte || 0, 10) !== 1)) return null;

  const limite = Math.max(0, parseFloat(clienteEstado.limiteSaldoDeudor || 0) || 0);
  const saldoActual = parseFloat(clienteEstado.saldoCtaCte || 0) || 0;
  const montoCta = obtenerMontoCuentaCorrienteSeleccionado();
  const saldoProyectado = Math.round((saldoActual + montoCta) * 100) / 100;
  const excede = limite > 0 && saldoProyectado > (limite + 0.001);
  const disponible = limite > 0 ? Math.round((limite - saldoActual) * 100) / 100 : null;

  return {
    limite,
    saldoActual,
    montoCta,
    saldoProyectado,
    excede,
    disponible,
    sinLimite: limite <= 0,
  };
}

function actualizarResumen() {
    if (!ventaSeleccionada) return;
  const resumenCobro = calcularSaldoCobroConAjuste();
  const saldo = resumenCobro.saldoFinal;
    let total = 0;
    pagosFilas.forEach(function(f) { total += parseFloat(montosPago[f.rowId] || 0); });
    total    = Math.round(total * 100) / 100;
    const vuelto    = Math.max(0, Math.round((total - saldo)  * 100) / 100);
    const faltante  = Math.max(0, Math.round((saldo  - total) * 100) / 100);

    const summary = document.getElementById('cobro-summary');
    if (summary) summary.style.display = 'none';
    const csSaldo = document.getElementById('cs-saldo');
    const csIngresado = document.getElementById('cs-ingresado');
    const csVueltoRow = document.getElementById('cs-vuelto-row');
    const csFaltanteRow = document.getElementById('cs-faltante-row');
    const csVuelto = document.getElementById('cs-vuelto');
    const csFaltante = document.getElementById('cs-faltante');
    const cobroSaldoVal = document.getElementById('cobro-saldo-val');
    if (csSaldo) csSaldo.textContent = '$' + fmt(saldo);
    if (csIngresado) csIngresado.textContent = '$' + fmt(total);
    if (csVueltoRow) csVueltoRow.style.display = vuelto > 0 ? '' : 'none';
    if (csFaltanteRow) csFaltanteRow.style.display = faltante > 0 ? '' : 'none';
    if (csVuelto) csVuelto.textContent = '$' + fmt(vuelto);
    if (csFaltante) csFaltante.textContent = '$' + fmt(faltante);
    if (cobroSaldoVal) {
      cobroSaldoVal.textContent = '$' + fmt(saldo);
      cobroSaldoVal.title = resumenCobro.ajuste
        ? `Incluye aumento de $${fmt(resumenCobro.ajuste.monto)} por ${resumenCobro.ajuste.metodo || 'método de pago'}`
        : '';
    }

    const estadoLimite = obtenerEstadoLimiteCuentaCorriente(ventaSeleccionada);
    const alertaLimite = document.getElementById('cobro-limite-alert');
    if (alertaLimite) {
      if (!estadoLimite || estadoLimite.montoCta <= 0 || estadoLimite.sinLimite) {
        alertaLimite.style.display = 'none';
        alertaLimite.textContent = '';
      } else if (estadoLimite.excede) {
        alertaLimite.style.display = '';
        alertaLimite.style.color = '#fca5a5';
        alertaLimite.textContent = `Límite excedido: proyectado $${fmt(estadoLimite.saldoProyectado)} sobre $${fmt(estadoLimite.limite)}`;
      } else {
        alertaLimite.style.display = '';
        alertaLimite.style.color = '#86efac';
        alertaLimite.textContent = `Disponible en cta cte: $${fmt(Math.max(0, estadoLimite.disponible || 0))}`;
      }
    }

    const btn = document.getElementById('btn-cobrar');
    const bloquearPorLimite = Boolean(estadoLimite && estadoLimite.excede && estadoLimite.montoCta > 0);
    btn.disabled = total <= 0 || bloquearPorLimite;
    if (bloquearPorLimite) {
      btn.textContent = 'Excede límite cta cte';
    } else {
      btn.textContent = vuelto > 0 ? `Cobrar \u00b7 vuelto $${fmt(vuelto)}` : 'Cobrar';
    }
}

function obtenerSaldoActualCobro() {
  return calcularSaldoCobroConAjuste().saldoFinal;
}

function asignarSaldoMetodo(idMetodoPago, modo = 'restante') {
  const saldoTotal = Math.round(obtenerSaldoActualCobro() * 100) / 100;
  if (!saldoTotal || saldoTotal <= 0) return;

  if (modo === 'total') {
    const m = (metodosPago || []).find(function(x) { return parseInt(x.id_metodo_pago,10) === parseInt(idMetodoPago,10); });
    if (!m) return;
    pagosFilas = [_crearFila(m)];
    montosPago = {};
    montosPago[pagosFilas[0].rowId] = saldoTotal;
    renderPagoInputs();
    actualizarResumen();
    return;
  }

  const fila = pagosFilas.find(function(f) { return f.idMetodo === parseInt(idMetodoPago, 10); });
  if (fila) asignarSaldoFilaMetodo(fila.rowId);
}

function autoCobroEfectivo() {
  const efectivo = metodosPago.find(m => String(m.codigo || '').toLowerCase() === 'efectivo');
  if (!efectivo) {
    swalCj({ icon: 'warning', title: 'No existe método efectivo configurado' });
    return;
  }
  asignarSaldoMetodo(parseInt(efectivo.id_metodo_pago), 'total');
}

function limpiarMontosCobro() {
  montosPago = {};
  renderPagoInputs();
  actualizarResumen();
}

function configurarModalClienteVenta() {
  const input = document.getElementById('inp-cliente-venta-buscar');
  const overlay = document.getElementById('modal-cliente-venta');
  if (!input || !overlay) return;

  input.addEventListener('input', function () {
    const query = String(input.value || '').trim();
    if (timerBusquedaClienteVenta) {
      clearTimeout(timerBusquedaClienteVenta);
      timerBusquedaClienteVenta = null;
    }
    timerBusquedaClienteVenta = setTimeout(function () {
      buscarClientesAsignador(query);
    }, 220);
  });

  input.addEventListener('keydown', function (e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      if (!clienteAsignadorSeleccionado && clientesBusquedaAsignador.length) {
        const primero = clientesBusquedaAsignador[0];
        seleccionarClienteAsignador(parseInt(primero.idCliente || 0, 10) || 0);
      } else if (clienteAsignadorSeleccionado) {
        confirmarAsignacionClienteVenta();
      }
      return;
    }
    if (e.key === 'Escape') {
      cerrarAsignadorClienteVenta();
    }
  });

  overlay.addEventListener('click', function (e) {
    if (e.target === overlay) {
      cerrarAsignadorClienteVenta();
    }
  });
}

function configurarConsultaCtaCteCliente() {
  const input = document.getElementById('inp-consulta-ctacte-buscar');
  const overlay = document.getElementById('modal-consulta-ctacte');
  if (!input || !overlay) return;

  input.addEventListener('input', function () {
    const query = String(input.value || '').trim();
    if (timerBusquedaConsultaCta) {
      clearTimeout(timerBusquedaConsultaCta);
      timerBusquedaConsultaCta = null;
    }
    timerBusquedaConsultaCta = setTimeout(function () {
      buscarConsultaCtaActual(query);
    }, 220);
  });

  input.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      cerrarConsultaCtaCte();
      return;
    }
    if (e.key === 'Enter') {
      e.preventDefault();
      if (consultaCtaModo === 'proveedores') {
        if (proveedoresBusquedaConsultaCta.length) {
          seleccionarProveedorConsultaCta(parseInt(proveedoresBusquedaConsultaCta[0].idProveedor || 0, 10) || 0);
        }
      } else if (clientesBusquedaConsultaCta.length) {
        seleccionarClienteConsultaCtaCte(parseInt(clientesBusquedaConsultaCta[0].idCliente || 0, 10) || 0);
      }
    }
  });

  overlay.addEventListener('click', function (e) {
    if (e.target === overlay) {
      cerrarConsultaCtaCte();
    }
  });

  const tabla = document.getElementById('consulta-ctacte-tabla');
  if (tabla && !tabla.dataset.ticketBound) {
    tabla.dataset.ticketBound = '1';
    tabla.addEventListener('click', function (e) {
      const btn = e.target && e.target.closest ? e.target.closest('.cta-btn-ticket, .cta-btn-lote') : null;
      if (!btn || !tabla.contains(btn)) return;
      e.preventDefault();
      e.stopPropagation();
      if (btn.classList.contains('cta-btn-lote') || btn.hasAttribute('data-lote-id')) {
        const idLote = parseInt(btn.getAttribute('data-lote-id'), 10) || 0;
        if (idLote > 0) abrirDetalleLoteIngresoDesdeCtaCte(idLote);
        return;
      }
      if ((btn.getAttribute('data-ticket-tipo') || '') === 'cobro') {
        reimprimirTicketCobroDesdeCtaCte(btn);
        return;
      }
      const ventaId = btn.getAttribute('data-venta-id');
      if (ventaId) {
        reimprimirTicketDesdeCtaCte(ventaId);
      }
    });
  }
}

function setTabConsultaCta(modo) {
  consultaCtaModo = modo === 'proveedores' ? 'proveedores' : 'clientes';
  const tabCli = document.getElementById('tab-cta-clientes');
  const tabProv = document.getElementById('tab-cta-proveedores');
  const titulo = document.getElementById('consulta-ctacte-titulo');
  const input = document.getElementById('inp-consulta-ctacte-buscar');
  if (tabCli) tabCli.classList.toggle('active', consultaCtaModo === 'clientes');
  if (tabProv) tabProv.classList.toggle('active', consultaCtaModo === 'proveedores');
  if (titulo) titulo.textContent = consultaCtaModo === 'proveedores' ? 'Cuenta corriente de proveedores' : 'Cuenta corriente de clientes';
  if (input) {
    input.placeholder = consultaCtaModo === 'proveedores'
      ? 'Buscar proveedor por nombre, ID o teléfono...'
      : 'Buscar cliente por nombre, ID o teléfono...';
    input.value = '';
    setTimeout(function () { input.focus(); }, 20);
  }
  resetPanelConsultaCta();
}

function resetPanelConsultaCta() {
  const lista = document.getElementById('consulta-ctacte-lista');
  const boxCli = document.getElementById('consulta-ctacte-cliente');
  const resumen = document.getElementById('consulta-ctacte-resumen');
  const tabla = document.getElementById('consulta-ctacte-tabla');
  const esProv = consultaCtaModo === 'proveedores';
  clientesBusquedaConsultaCta = [];
  proveedoresBusquedaConsultaCta = [];
  consultaCtaClienteId = 0;
  consultaCtaProveedorId = 0;
  consultaCtaUltimosDatos = null;
  setBtnImprimirConsultaCta(false);
  if (lista) lista.innerHTML = `<div class="cliente-picker-empty">Escribí para buscar un ${esProv ? 'proveedor' : 'cliente'}.</div>`;
  if (boxCli) { boxCli.style.display = 'none'; boxCli.innerHTML = ''; }
  if (resumen) { resumen.style.display = 'none'; resumen.innerHTML = ''; }
  if (tabla) tabla.innerHTML = `<div class="cliente-picker-empty">Seleccioná un ${esProv ? 'proveedor' : 'cliente'} para ver los movimientos.</div>`;
}

function buscarConsultaCtaActual(query) {
  if (consultaCtaModo === 'proveedores') {
    buscarProveedoresConsultaCta(query);
  } else {
    buscarClientesConsultaCtaCte(query);
  }
}

function abrirConsultaCtaCte(modo, idPref) {
  const overlay = document.getElementById('modal-consulta-ctacte');
  const input = document.getElementById('inp-consulta-ctacte-buscar');
  if (!overlay) return;

  const modoPedido = modo === 'proveedores' ? 'proveedores' : 'clientes';
  consultaCtaModo = modoPedido;
  const tabCli = document.getElementById('tab-cta-clientes');
  const tabProv = document.getElementById('tab-cta-proveedores');
  const titulo = document.getElementById('consulta-ctacte-titulo');
  if (tabCli) tabCli.classList.toggle('active', consultaCtaModo === 'clientes');
  if (tabProv) tabProv.classList.toggle('active', consultaCtaModo === 'proveedores');
  if (titulo) titulo.textContent = consultaCtaModo === 'proveedores' ? 'Cuenta corriente de proveedores' : 'Cuenta corriente de clientes';
  if (input) {
    input.placeholder = consultaCtaModo === 'proveedores'
      ? 'Buscar proveedor por nombre, ID o teléfono...'
      : 'Buscar cliente por nombre, ID o teléfono...';
  }

  overlay.classList.remove('hidden');
  initFechasConsultaCtaCte();
  resetPanelConsultaCta();

  const id = parseInt(idPref || 0, 10) || 0;
  if (consultaCtaModo === 'proveedores') {
    if (input) {
      input.value = id > 0 && proveedorCtaCteSeleccionado ? String(proveedorCtaCteSeleccionado.nombre || '') : '';
      setTimeout(function () { input.focus(); input.select(); }, 30);
    }
    if (id > 0) cargarMovimientosCtaCteProveedor(id);
  } else {
    const idCli = id || (ventaSeleccionada ? (parseInt(ventaSeleccionada.id_cliente || 0, 10) || 0) : 0);
    if (input) {
      input.value = idCli > 0 && ventaSeleccionada ? String(ventaSeleccionada.nombre_cliente || '') : '';
      setTimeout(function () { input.focus(); input.select(); }, 30);
    }
    if (idCli > 0) cargarMovimientosCtaCteCliente(idCli);
  }
}

function abrirConsultaCtaCteCliente(idClientePref) {
  abrirConsultaCtaCte('clientes', idClientePref);
}

function cerrarConsultaCtaCte() {
  const overlay = document.getElementById('modal-consulta-ctacte');
  if (overlay) overlay.classList.add('hidden');
}

function cerrarConsultaCtaCteCliente() {
  cerrarConsultaCtaCte();
}

async function buscarClientesConsultaCtaCte(query) {
  const lista = document.getElementById('consulta-ctacte-lista');
  if (!lista) return;
  const q = String(query || '').trim();
  if (q.length < 2) {
    clientesBusquedaConsultaCta = [];
    lista.innerHTML = '<div class="cliente-picker-empty">Escribí al menos 2 letras o un ID.</div>';
    return;
  }
  lista.innerHTML = '<div class="cliente-picker-empty">Buscando clientes...</div>';
  const res = await api('buscar_clientes', { query: q, limit: 40 });
  clientesBusquedaConsultaCta = (res.success && Array.isArray(res.data)) ? res.data : [];
  if (!clientesBusquedaConsultaCta.length) {
    lista.innerHTML = '<div class="cliente-picker-empty">Sin resultados.</div>';
    return;
  }
  lista.innerHTML = clientesBusquedaConsultaCta.map(function (c) {
    const id = parseInt(c.idCliente || 0, 10) || 0;
    const nombre = escapeHtmlTicket(String(c.nombre || 'Cliente'));
    const ctaActiva = parseInt(c.ctaCte || 0, 10) === 1;
    const saldo = parseFloat(c.saldoCtaCte || 0) || 0;
    const badge = ctaActiva
      ? `<span style="font-size:11px;color:#86efac;font-weight:700;">Saldo $${fmt(saldo)}</span>`
      : '<span style="font-size:11px;color:#94a3b8;">Sin cta. cte.</span>';
    return `<div class="cliente-picker-item" onclick="seleccionarClienteConsultaCtaCte(${id})">
      <div class="cp-top">
        <div class="cp-nombre">${nombre}</div>
        <div>${badge}</div>
      </div>
      <div class="cp-id">ID #${id}</div>
    </div>`;
  }).join('');
}

async function buscarProveedoresConsultaCta(query) {
  const lista = document.getElementById('consulta-ctacte-lista');
  if (!lista) return;
  const q = String(query || '').trim();
  if (q.length < 2) {
    proveedoresBusquedaConsultaCta = [];
    lista.innerHTML = '<div class="cliente-picker-empty">Escribí al menos 2 letras o un ID.</div>';
    return;
  }
  lista.innerHTML = '<div class="cliente-picker-empty">Buscando proveedores...</div>';
  const res = await api('buscar_proveedores', { query: q, limit: 40 });
  proveedoresBusquedaConsultaCta = (res.success && Array.isArray(res.data)) ? res.data : [];
  if (!proveedoresBusquedaConsultaCta.length) {
    lista.innerHTML = '<div class="cliente-picker-empty">Sin resultados.</div>';
    return;
  }
  lista.innerHTML = proveedoresBusquedaConsultaCta.map(function (p) {
    const id = parseInt(p.idProveedor || 0, 10) || 0;
    const nombre = escapeHtmlTicket(String(p.nombre || 'Proveedor'));
    const saldoInfo = textoSaldoProveedor(p.saldoCtaCte);
    const ctaActiva = parseInt(p.ctaCte || 0, 10) === 1;
    const badge = `<span style="font-size:11px;font-weight:700;color:${saldoInfo.color};">${ctaActiva ? saldoInfo.txt : 'Sin cta. cte.'}</span>`;
    return `<div class="cliente-picker-item" onclick="seleccionarProveedorConsultaCta(${id})">
      <div class="cp-top">
        <div class="cp-nombre">${nombre}</div>
        <div>${badge}</div>
      </div>
      <div class="cp-id">ID #${id}</div>
    </div>`;
  }).join('');
}

function seleccionarClienteConsultaCtaCte(idCliente) {
  const idSel = parseInt(idCliente || 0, 10) || 0;
  if (!idSel) return;
  const lista = document.getElementById('consulta-ctacte-lista');
  if (lista) lista.innerHTML = '';
  cargarMovimientosCtaCteCliente(idSel);
}

function seleccionarProveedorConsultaCta(idProveedor) {
  const idSel = parseInt(idProveedor || 0, 10) || 0;
  if (!idSel) return;
  const lista = document.getElementById('consulta-ctacte-lista');
  if (lista) lista.innerHTML = '';
  cargarMovimientosCtaCteProveedor(idSel);
}

function fechaLocalYmd(d) {
  const dt = d instanceof Date ? d : new Date();
  const y = dt.getFullYear();
  const m = String(dt.getMonth() + 1).padStart(2, '0');
  const day = String(dt.getDate()).padStart(2, '0');
  return y + '-' + m + '-' + day;
}

function fechasConsultaCtaCteDefault() {
  const hoy = new Date();
  const desde = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
  return { desde: fechaLocalYmd(desde), hasta: fechaLocalYmd(hoy) };
}

function initFechasConsultaCtaCte() {
  const inpD = document.getElementById('inp-consulta-ctacte-desde');
  const inpH = document.getElementById('inp-consulta-ctacte-hasta');
  const def = fechasConsultaCtaCteDefault();
  if (inpD && !String(inpD.value || '').trim()) inpD.value = def.desde;
  if (inpH && !String(inpH.value || '').trim()) inpH.value = def.hasta;
}

function leerFechasConsultaCtaCte() {
  const inpD = document.getElementById('inp-consulta-ctacte-desde');
  const inpH = document.getElementById('inp-consulta-ctacte-hasta');
  let desde = String(inpD && inpD.value || '').trim();
  let hasta = String(inpH && inpH.value || '').trim();
  if (!/^\d{4}-\d{2}-\d{2}$/.test(desde)) desde = '';
  if (!/^\d{4}-\d{2}-\d{2}$/.test(hasta)) hasta = '';
  if (desde && hasta && desde > hasta) {
    const tmp = desde;
    desde = hasta;
    hasta = tmp;
    if (inpD) inpD.value = desde;
    if (inpH) inpH.value = hasta;
  }
  return { desde: desde, hasta: hasta };
}

function fmtSaldoClientePantalla(n) {
  const v = Math.round((parseFloat(n || 0) || 0) * 100) / 100;
  if (v < -0.009) return '-$' + fmt(Math.abs(v));
  return '$' + fmt(Math.abs(v));
}

function claseSaldoClientePantalla(n) {
  const v = parseFloat(n || 0) || 0;
  if (v > 0.009) return 'cta-saldo-pos';
  if (v < -0.009) return 'cta-saldo-neg';
  return '';
}

function setBtnImprimirConsultaCta() {
  ['btn-consulta-ctacte-imprimir', 'btn-consulta-ctacte-imprimir-pie'].forEach(function (id) {
    const btn = document.getElementById(id);
    if (btn) btn.disabled = false;
  });
}

function verConsultaCtaCtePeriodo() {
  if (consultaCtaModo === 'proveedores') {
    if (consultaCtaProveedorId > 0) cargarMovimientosCtaCteProveedor(consultaCtaProveedorId);
    return;
  }
  if (consultaCtaClienteId > 0) cargarMovimientosCtaCteCliente(consultaCtaClienteId);
}

function onChangeFechaConsultaCta() {
  if (consultaCtaModo === 'proveedores' && consultaCtaProveedorId > 0) {
    cargarMovimientosCtaCteProveedor(consultaCtaProveedorId);
    return;
  }
  if (consultaCtaClienteId > 0) cargarMovimientosCtaCteCliente(consultaCtaClienteId);
}

function fmtFechaDdMm(raw) {
  const s = String(raw || '');
  const m = s.match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (m) return m[3] + '/' + m[2];
  const ts = Date.parse(s.replace(' ', 'T'));
  if (!isNaN(ts)) {
    const d = new Date(ts);
    return String(d.getDate()).padStart(2, '0') + '/' + String(d.getMonth() + 1).padStart(2, '0');
  }
  return s;
}

function fmtFechaDdMmYyyy(ymd) {
  const m = String(ymd || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
  if (!m) return ymd || '';
  return m[3] + '/' + m[2] + '/' + m[1];
}

function truncarTxtCta(s, max) {
  const t = String(s || '');
  const n = Math.max(4, parseInt(max, 10) || 28);
  if (t.length <= n) return t;
  return t.slice(0, n - 1) + '…';
}

function esNotaCreditoMovCta(m) {
  const origen = String((m && m.origen) || '').toLowerCase();
  const tipo = String((m && m.tipo) || '').toLowerCase();
  const concepto = String((m && m.concepto) || '').toLowerCase();
  return origen === 'nota_credito_cajero'
    || tipo.indexOf('nota de cr') === 0
    || concepto.indexOf('nota de cr') !== -1;
}

function esCobroMovCta(m) {
  const origen = String((m && m.origen) || '').toLowerCase();
  const tipo = String((m && m.tipo) || '').toLowerCase();
  const concepto = String((m && m.concepto) || '').toLowerCase();
  const haber = parseFloat((m && m.haber) || 0) || 0;
  if (haber <= 0.001) return false;
  return origen === 'cobro_cajero'
    || origen === 'cobro_admin'
    || origen === 'cobro_chofer'
    || tipo === 'cobro'
    || tipo === 'cobro chofer'
    || concepto.indexOf('cobro cuenta corriente') === 0
    || concepto.indexOf('cobro cta') === 0;
}

function metodoCobroDesdeConceptoCta(concepto) {
  const m = String(concepto || '').match(/\[([^\]]+)\]\s*$/);
  const nombre = m ? String(m[1] || '').trim() : '';
  return nombre || 'Efectivo';
}

function datosTicketCobroDesdeMovCta(m) {
  const haber = parseFloat((m && m.haber) || 0) || 0;
  const debe = parseFloat((m && m.debe) || 0) || 0;
  const saldoNuevo = parseFloat((m && m.saldo_parcial) || 0) || 0;
  const cache = consultaCtaUltimosDatos || {};
  const cli = (cache.data && cache.data.cliente) || {};
  return {
    nombre_cliente: String(cache.nombre || cli.nombre || 'Cliente'),
    monto: haber,
    metodo_nombre: metodoCobroDesdeConceptoCta(m && m.concepto),
    saldo_nuevo: saldoNuevo,
    saldo_anterior: Math.round((saldoNuevo - debe + haber) * 100) / 100,
    fecha: String((m && m.fecha) || '')
  };
}

function ventaIdReimprimibleMovCta(m) {
  const origen = String((m && m.origen) || '').toLowerCase().trim();
  const tipo = String((m && m.tipo) || '').toLowerCase();
  const ref = String((m && m.referencia) || '').trim();
  const concepto = String((m && m.concepto) || '');

  if (ref && /^V\d{10,}/i.test(ref)) return ref;
  const refNum = ref.match(/^(?:RET-|REP-)?(\d+)$/i);
  const concNum = concepto.match(/venta\s*#\s*(\d+)/i);
  const numeroVenta = (refNum && refNum[1]) || (concNum && concNum[1]) || '';

  const esVentaONc = (
    origen === 'venta_cajero' ||
    origen === 'reparto' ||
    origen === 'nota_credito_cajero' ||
    origen === 'reparto_retorno_caja' ||
    origen === 'reparto_cancelacion' ||
    tipo === 'venta' ||
    tipo === 'reparto' ||
    tipo.indexOf('nota de cr') === 0 ||
    /venta caja|a cuenta corriente|nota de cr/i.test(concepto)
  );
  if (!esVentaONc) return '';
  if (ref && !/^MCJ-/i.test(ref) && !/^cobro/i.test(ref) && !/^(RET|REP)-/i.test(ref)) return ref;
  return numeroVenta;
}

function htmlTablaMovimientosCta(movs, vacioTxt, opts) {
  opts = opts || {};
  const fmtSaldoFn = typeof opts.fmtSaldo === 'function'
    ? opts.fmtSaldo
    : function (n) { return '$' + fmt(n); };
  const claseSaldoFn = typeof opts.claseSaldo === 'function'
    ? opts.claseSaldo
    : function () { return ''; };
  const conTicket = !!opts.imprimirTicket;
  const tieneAnt = opts.saldoAnterior !== null && opts.saldoAnterior !== undefined;
  if (!movs.length && !tieneAnt) {
    return `<div class="cliente-picker-empty">${vacioTxt}</div>`;
  }
  const filaAnt = tieneAnt
    ? `<tr class="cta-fila-saldo-ant">
        <td colspan="3">Saldo anterior</td>
        <td class="cta-debe">-</td>
        <td class="cta-haber">-</td>
        <td class="cta-saldo ${claseSaldoFn(opts.saldoAnterior)}">${fmtSaldoFn(opts.saldoAnterior)}</td>
      </tr>`
    : '';
  return `<table class="cta-consulta-tabla">
    <thead>
      <tr>
        <th>Fecha</th>
        <th>Tipo</th>
        <th>Detalle</th>
        <th style="text-align:right;">Debe</th>
        <th style="text-align:right;">Haber</th>
        <th style="text-align:right;">Saldo</th>
      </tr>
    </thead>
    <tbody>
      ${filaAnt}
      ${movs.map(function (m) {
        const fechaRaw = String(m.fecha || '');
        let fechaTxt = fechaRaw;
        const ts = Date.parse(fechaRaw.replace(' ', 'T'));
        if (!isNaN(ts)) {
          fechaTxt = new Date(ts).toLocaleString('es-AR');
        }
        const debe = parseFloat(m.debe || 0) || 0;
        const haber = parseFloat(m.haber || 0) || 0;
        const saldoParcial = parseFloat(m.saldo_parcial || 0) || 0;
        const ref = String(m.referencia || m.id_lote || '').trim();
        const refTxt = m.id_lote ? ('Lote #' + m.id_lote) : ref;
        const detalle = escapeHtmlTicket(String(m.concepto || '')) + (refTxt ? `<div style="font-size:11px;color:var(--cj-muted);">${escapeHtmlTicket(String(refTxt))}</div>` : '');
        const ventaIdTicket = conTicket ? ventaIdReimprimibleMovCta(m) : '';
        const esNc = esNotaCreditoMovCta(m);
        const esCobro = conTicket && !ventaIdTicket && esCobroMovCta(m);
        const loteId = parseInt(m.id_lote || 0, 10) || 0;
        let btnTicket = '';
        if (ventaIdTicket) {
          btnTicket = `<div><button type="button" class="cta-btn-ticket" data-ticket-tipo="${esNc ? 'nc' : 'venta'}" data-venta-id="${escapeHtmlTicket(ventaIdTicket)}" title="${esNc ? 'Reimprimir nota de crédito' : 'Reimprimir venta'}">${esNc ? 'Imprimir NC' : 'Imprimir ticket'}</button></div>`;
        } else if (esCobro) {
          const cobro = datosTicketCobroDesdeMovCta(m);
          btnTicket = `<div><button type="button" class="cta-btn-ticket" data-ticket-tipo="cobro" data-monto="${escapeHtmlTicket(String(cobro.monto))}" data-saldo-anterior="${escapeHtmlTicket(String(cobro.saldo_anterior))}" data-saldo-nuevo="${escapeHtmlTicket(String(cobro.saldo_nuevo))}" data-metodo="${escapeHtmlTicket(cobro.metodo_nombre)}" data-fecha="${escapeHtmlTicket(cobro.fecha)}" data-cliente="${escapeHtmlTicket(cobro.nombre_cliente)}" title="Reimprimir recibo de cobro">Imprimir cobro</button></div>`;
        } else if (loteId > 0) {
          btnTicket = `<div><button type="button" class="cta-btn-lote" data-lote-id="${loteId}" style="background:#0f766e;border:1px solid #14b8a6;color:#ccfbf1;margin-top:3px;font-size:11px;padding:2px 6px;border-radius:4px;cursor:pointer;" title="Ver detalle del lote #${loteId}">📦 Ver Lote #${loteId}</button></div>`;
        }
        return `<tr>
          <td style="white-space:nowrap;color:#94a3b8;">${escapeHtmlTicket(fechaTxt)}</td>
          <td>${escapeHtmlTicket(m.tipo || '')}${btnTicket}</td>
          <td>${detalle}</td>
          <td class="cta-debe">${debe > 0.001 ? '$' + fmt(debe) : '-'}</td>
          <td class="cta-haber">${haber > 0.001 ? '$' + fmt(haber) : '-'}</td>
          <td class="cta-saldo ${claseSaldoFn(saldoParcial)}">${fmtSaldoFn(saldoParcial)}</td>
        </tr>`;
      }).join('')}
    </tbody>
  </table>`;
}

async function reimprimirTicketDesdeCtaCte(ventaId) {
  const codigo = String(ventaId || '').trim();
  if (!codigo) {
    swalCj({ icon: 'warning', title: 'Sin venta', text: 'Este movimiento no tiene una venta asociada para reimprimir.' });
    return;
  }
  const overlay = document.getElementById('modal-consulta-ctacte');
  const estabaAbierto = !!(overlay && !overlay.classList.contains('hidden'));
  if (estabaAbierto) overlay.classList.add('hidden');
  try {
    await reimprimirTicketPorCodigo(codigo);
  } finally {
    if (estabaAbierto && overlay) overlay.classList.remove('hidden');
  }
}

async function reimprimirTicketCobroDesdeCtaCte(btn) {
  const d = {
    nombre_cliente: (btn && btn.getAttribute('data-cliente')) || ((consultaCtaUltimosDatos && consultaCtaUltimosDatos.nombre) || 'Cliente'),
    monto: parseFloat((btn && btn.getAttribute('data-monto')) || 0) || 0,
    metodo_nombre: (btn && btn.getAttribute('data-metodo')) || 'Efectivo',
    saldo_anterior: parseFloat((btn && btn.getAttribute('data-saldo-anterior')) || 0) || 0,
    saldo_nuevo: parseFloat((btn && btn.getAttribute('data-saldo-nuevo')) || 0) || 0,
    fecha: (btn && btn.getAttribute('data-fecha')) || ''
  };
  if (d.monto <= 0.001) {
    swalCj({ icon: 'warning', title: 'Sin cobro', text: 'No hay un monto de cobro para reimprimir.' });
    return;
  }
  const overlay = document.getElementById('modal-consulta-ctacte');
  const estabaAbierto = !!(overlay && !overlay.classList.contains('hidden'));
  if (estabaAbierto) overlay.classList.add('hidden');
  try {
    const r = await swalCj({
      title: 'Recibo de cobro',
      html: `<div style="text-align:left;font-size:13px;color:#e2e8f0;display:grid;gap:6px;">
        <div>Cliente: <strong>${escapeHtmlTicket(d.nombre_cliente)}</strong></div>
        <div>Pago recibido: <strong>$${fmt(d.monto)}</strong></div>
        <div>Método: <strong>${escapeHtmlTicket(d.metodo_nombre)}</strong></div>
        <div>Saldo anterior: <strong>${fmtSaldoClientePantalla(d.saldo_anterior)}</strong></div>
        <div>Saldo nuevo: <strong>${fmtSaldoClientePantalla(d.saldo_nuevo)}</strong></div>
      </div>`,
      showCancelButton: true,
      confirmButtonText: 'Imprimir 80mm',
      cancelButtonText: 'Cerrar'
    });
    if (r.isConfirmed) {
      imprimirTicketPagoCtaCte(d);
    }
  } finally {
    if (estabaAbierto && overlay) overlay.classList.remove('hidden');
  }
}

async function cargarMovimientosCtaCteCliente(idCliente) {
  const idSel = parseInt(idCliente || 0, 10) || 0;
  const boxCli = document.getElementById('consulta-ctacte-cliente');
  const resumen = document.getElementById('consulta-ctacte-resumen');
  const tabla = document.getElementById('consulta-ctacte-tabla');
  if (!idSel || !tabla) return;

  consultaCtaClienteId = idSel;
  consultaCtaProveedorId = 0;
  setBtnImprimirConsultaCta(false);
  tabla.innerHTML = '<div class="cliente-picker-empty">Cargando movimientos...</div>';
  const fechas = leerFechasConsultaCtaCte();
  const hayFechas = !!(fechas.desde || fechas.hasta);
  const params = { id_cliente: idSel, limit: hayFechas ? 1000 : 300 };
  if (fechas.desde) params.desde = fechas.desde;
  if (fechas.hasta) params.hasta = fechas.hasta;
  const res = await api('ctacte_cliente_movimientos', params);
  if (!res.success || !res.data) {
    consultaCtaUltimosDatos = null;
    tabla.innerHTML = `<div class="cliente-picker-empty">${escapeHtmlTicket(res.error || 'No se pudieron cargar los movimientos.')}</div>`;
    return;
  }

  const data = res.data;
  const cli = data.cliente || {};
  const nombre = String(cli.nombre || 'Cliente');
  const ctaActiva = parseInt(cli.ctaCte || 0, 10) === 1;
  const saldo = parseFloat(data.saldo_actual != null ? data.saldo_actual : (cli.saldoCtaCte || 0)) || 0;
  const limite = Math.max(0, parseFloat(cli.limiteSaldoDeudor || 0) || 0);
  const estadoTxt = normalizarTextoVisible(cli.estadoTexto || (ctaActiva ? 'Cuenta corriente activa' : 'Sin cuenta corriente'));
  const saldoAnt = parseFloat(data.saldo_anterior != null ? data.saldo_anterior : 0) || 0;
  const saldoCorte = parseFloat(data.saldo_final_periodo != null ? data.saldo_final_periodo : saldoAnt) || 0;

  consultaCtaUltimosDatos = {
    tipo: 'cliente',
    id: idSel,
    nombre: nombre,
    data: data,
    desde: fechas.desde || data.desde || '',
    hasta: fechas.hasta || data.hasta || ''
  };
  setBtnImprimirConsultaCta(true);

  if (boxCli) {
    boxCli.style.display = '';
    boxCli.innerHTML = `<strong>${escapeHtmlTicket(nombre)}</strong> · ID #${idSel} · ${escapeHtmlTicket(estadoTxt)}`;
  }
  if (resumen) {
    resumen.style.display = 'grid';
    let kpis = '';
    if (hayFechas) {
      kpis += `<div class="cta-consulta-kpi">Saldo anterior<strong class="${claseSaldoClientePantalla(saldoAnt)}">${fmtSaldoClientePantalla(saldoAnt)}</strong></div>`;
    }
    kpis += `
      <div class="cta-consulta-kpi">Total debe<strong style="color:#fca5a5;">$${fmt(data.total_debe || 0)}</strong></div>
      <div class="cta-consulta-kpi">Total haber<strong style="color:#86efac;">$${fmt(data.total_haber || 0)}</strong></div>`;
    if (hayFechas) {
      kpis += `<div class="cta-consulta-kpi">Saldo al corte<strong class="${claseSaldoClientePantalla(saldoCorte)}">${fmtSaldoClientePantalla(saldoCorte)}</strong></div>`;
    }
    kpis += `<div class="cta-consulta-kpi">Saldo actual (deuda)<strong class="${claseSaldoClientePantalla(saldo)}">${fmtSaldoClientePantalla(saldo)}</strong></div>`;
    resumen.innerHTML = kpis;
    if (limite > 0) {
      resumen.innerHTML += `<div class="cta-consulta-kpi" style="grid-column:1 / -1;">Límite deudor<strong>$${fmt(limite)}</strong></div>`;
    }
  }

  tabla.innerHTML = htmlTablaMovimientosCta(
    Array.isArray(data.movimientos) ? data.movimientos : [],
    'Este cliente no tiene movimientos de cuenta corriente.',
    {
      saldoAnterior: hayFechas ? saldoAnt : null,
      fmtSaldo: fmtSaldoClientePantalla,
      claseSaldo: claseSaldoClientePantalla,
      imprimirTicket: true
    }
  );
}

async function cargarMovimientosCtaCteProveedor(idProveedor) {
  const idSel = parseInt(idProveedor || 0, 10) || 0;
  const boxCli = document.getElementById('consulta-ctacte-cliente');
  const resumen = document.getElementById('consulta-ctacte-resumen');
  const tabla = document.getElementById('consulta-ctacte-tabla');
  if (!idSel || !tabla) return;

  consultaCtaProveedorId = idSel;
  consultaCtaClienteId = 0;
  setBtnImprimirConsultaCta(false);
  tabla.innerHTML = '<div class="cliente-picker-empty">Cargando movimientos...</div>';
  const fechas = leerFechasConsultaCtaCte();
  const hayFechas = !!(fechas.desde || fechas.hasta);
  const params = { idProveedor: idSel, limit: hayFechas ? 1000 : 300 };
  if (fechas.desde) params.desde = fechas.desde;
  if (fechas.hasta) params.hasta = fechas.hasta;
  const res = await api('ctacte_proveedor_movimientos', params);
  if (!res.success || !res.data) {
    consultaCtaUltimosDatos = null;
    tabla.innerHTML = `<div class="cliente-picker-empty">${escapeHtmlTicket(res.error || 'No se pudieron cargar los movimientos.')}</div>`;
    return;
  }

  const data = res.data;
  const prov = data.proveedor || {};
  const nombre = String(prov.nombre || 'Proveedor');
  const ctaActiva = parseInt(prov.ctaCte || 0, 10) === 1;
  const saldo = parseFloat(data.saldo_actual != null ? data.saldo_actual : (data.saldo != null ? data.saldo : (prov.saldoCtaCte || 0))) || 0;
  const limite = Math.max(0, parseFloat(prov.limiteSaldoAcreedor || 0) || 0);
  const estadoTxt = normalizarTextoVisible(prov.estadoTexto || (ctaActiva ? 'Cuenta corriente activa' : 'Sin cuenta corriente'));
  const saldoInfo = textoSaldoProveedor(saldo);
  const saldoAnt = parseFloat(data.saldo_anterior != null ? data.saldo_anterior : 0) || 0;
  const saldoCorte = parseFloat(data.saldo_final_periodo != null ? data.saldo_final_periodo : saldoAnt) || 0;
  const antInfo = textoSaldoProveedor(saldoAnt);
  const corteInfo = textoSaldoProveedor(saldoCorte);

  consultaCtaUltimosDatos = {
    tipo: 'proveedor',
    id: idSel,
    nombre: nombre,
    data: data,
    desde: fechas.desde || data.desde || '',
    hasta: fechas.hasta || data.hasta || ''
  };
  setBtnImprimirConsultaCta(true);

  if (boxCli) {
    boxCli.style.display = '';
    boxCli.innerHTML = `<strong>${escapeHtmlTicket(nombre)}</strong> · ID #${idSel} · ${escapeHtmlTicket(estadoTxt)}`;
  }
  if (resumen) {
    resumen.style.display = 'grid';
    let kpis = '';
    if (hayFechas) {
      kpis += `<div class="cta-consulta-kpi">Saldo anterior<strong style="color:${antInfo.color};">${antInfo.txt}</strong></div>`;
    }
    kpis += `
      <div class="cta-consulta-kpi">Total debe<strong style="color:#fca5a5;">$${fmt(data.total_debe || 0)}</strong></div>
      <div class="cta-consulta-kpi">Total haber<strong style="color:#86efac;">$${fmt(data.total_haber || 0)}</strong></div>`;
    if (hayFechas) {
      kpis += `<div class="cta-consulta-kpi">Saldo al corte<strong style="color:${corteInfo.color};">${corteInfo.txt}</strong></div>`;
    }
    kpis += `<div class="cta-consulta-kpi">Saldo actual<strong style="color:${saldoInfo.color};">${saldoInfo.txt}</strong></div>`;
    resumen.innerHTML = kpis;
    if (limite > 0) {
      resumen.innerHTML += `<div class="cta-consulta-kpi" style="grid-column:1 / -1;">Límite acreedor<strong>$${fmt(limite)}</strong></div>`;
    }
  }

  tabla.innerHTML = htmlTablaMovimientosCta(
    Array.isArray(data.movimientos) ? data.movimientos : [],
    'Este proveedor no tiene movimientos de cuenta corriente.',
    {
      saldoAnterior: hayFechas ? saldoAnt : null,
      fmtSaldo: function (n) { return textoSaldoProveedor(n).txt; },
      claseSaldo: function () { return ''; }
    }
  );
}

function imprimirConsultaCtaCte() {
  if (consultaCtaModo === 'proveedores') {
    imprimirConsultaCtaCteProveedor();
  } else {
    imprimirConsultaCtaCteCliente();
  }
}

function imprimirConsultaCtaCteCliente() {
  const cache = consultaCtaUltimosDatos;
  if (!cache || cache.tipo !== 'cliente' || !(parseInt(cache.id || 0, 10) > 0) || !cache.data) {
    swalCj({
      icon: 'warning',
      title: 'Seleccioná un cliente',
      text: 'Buscá y seleccioná un cliente para imprimir el estado de cuenta.'
    });
    return;
  }

  const data = cache.data;
  const cli = data.cliente || {};
  const desde = String(cache.desde || data.desde || '').trim();
  const hasta = String(cache.hasta || data.hasta || '').trim();
  const movsUi = Array.isArray(data.movimientos) ? data.movimientos : [];
  const saldoAnt = parseFloat(data.saldo_anterior != null ? data.saldo_anterior : 0) || 0;
  imprimirTicketConsultaCtaCte80mm({
    nombre: String(cache.nombre || cli.nombre || 'Cliente'),
    id: parseInt(cache.id, 10) || 0,
    desde: desde,
    hasta: hasta,
    periodoTxt: (desde || hasta)
      ? (fmtFechaDdMmYyyy(desde || '') || '…') + ' – ' + (fmtFechaDdMmYyyy(hasta || '') || '…')
      : 'Todo el historial',
    movsAsc: movsUi.slice().reverse(),
    saldoAnt: saldoAnt,
    saldoCorte: parseFloat(data.saldo_final_periodo != null ? data.saldo_final_periodo : saldoAnt) || 0,
    saldoActual: parseFloat(data.saldo_actual != null ? data.saldo_actual : (cli.saldoCtaCte || 0)) || 0,
    totalDebe: parseFloat(data.total_debe || 0) || 0,
    totalHaber: parseFloat(data.total_haber || 0) || 0
  });
}

function imprimirConsultaCtaCteProveedor() {
  const cache = consultaCtaUltimosDatos;
  if (!cache || cache.tipo !== 'proveedor' || !(parseInt(cache.id || 0, 10) > 0) || !cache.data) {
    swalCj({
      icon: 'warning',
      title: 'Seleccioná un proveedor',
      text: 'Buscá y seleccioná un proveedor para imprimir el estado de cuenta.'
    });
    return;
  }

  const data = cache.data;
  const prov = data.proveedor || {};
  const desde = String(cache.desde || data.desde || '').trim();
  const hasta = String(cache.hasta || data.hasta || '').trim();
  const movsUi = Array.isArray(data.movimientos) ? data.movimientos : [];
  const saldoAnt = parseFloat(data.saldo_anterior != null ? data.saldo_anterior : 0) || 0;
  imprimirTicketConsultaCtaCteProveedor80mm({
    nombre: String(cache.nombre || prov.nombre || 'Proveedor'),
    id: parseInt(cache.id, 10) || 0,
    desde: desde,
    hasta: hasta,
    periodoTxt: (desde || hasta)
      ? (fmtFechaDdMmYyyy(desde || '') || '…') + ' – ' + (fmtFechaDdMmYyyy(hasta || '') || '…')
      : 'Todo el historial',
    movsAsc: movsUi.slice().reverse(),
    saldoAnt: saldoAnt,
    saldoCorte: parseFloat(data.saldo_final_periodo != null ? data.saldo_final_periodo : saldoAnt) || 0,
    saldoActual: parseFloat(data.saldo_actual != null ? data.saldo_actual : (prov.saldoCtaCte || 0)) || 0,
    totalDebe: parseFloat(data.total_debe || 0) || 0,
    totalHaber: parseFloat(data.total_haber || 0) || 0
  });
}

function imprimirTicketConsultaCtaCteProveedor80mm(d) {
  const proveedor = escapeHtmlTicket(String(d.nombre || 'Proveedor'));
  const id = parseInt(d.id || 0, 10) || 0;
  const fechaImp = escapeHtmlTicket(new Date().toLocaleString('es-AR'));
  const periodo = escapeHtmlTicket(String(d.periodoTxt || ''));
  const movs = Array.isArray(d.movsAsc) ? d.movsAsc : [];
  const lineas = movs.map(function (m) {
    const debe = parseFloat(m.debe || 0) || 0;
    const haber = parseFloat(m.haber || 0) || 0;
    const saldoP = parseFloat(m.saldo_parcial || 0) || 0;
    const tipo = String(m.tipo || '');
    const conc = String(m.concepto || '');
    let det = tipo;
    if (conc && conc.toLowerCase() !== tipo.toLowerCase()) {
      det = tipo ? (tipo + ' · ' + conc) : conc;
    }
    const debeTxt = debe > 0.001 ? '$' + fmt(debe) : '-';
    const haberTxt = haber > 0.001 ? '$' + fmt(haber) : '-';
    return `<div class="row muted"><span>${escapeHtmlTicket(fmtFechaDdMm(m.fecha))}</span><span>${escapeHtmlTicket(truncarTxtCta(det, 24))}</span></div>
    <div class="row"><span>${debeTxt}</span><span>${haberTxt}</span><span>${textoSaldoProveedor(saldoP).txt}</span></div>`;
  }).join('');

  const html = `<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <title>Cuenta corriente proveedor</title>
  <style>
    @page { size: 80mm auto; margin: 1mm; }
    html,body { margin:0;padding:0;width:80mm;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.3;color:#000;font-weight:600; }
    * { color:#000!important; }
    .wrap { width:76mm;padding:1mm; }
    .center { text-align:center; }
    .title { font-size:17px;font-weight:800; }
    .sep { border-top:1px solid #000;margin:5px 0; }
    .row { display:flex;justify-content:space-between;gap:4px; }
    .muted { font-size:12px;font-weight:700; }
    .big { font-size:16px;font-weight:800; }
    .tiny { font-size:11px;font-weight:700; }
  </style>
</head>
<body>
<div class="wrap">
  <div class="center title">CTA. CTE. PROVEEDOR</div>
  <div class="center muted">ESTADO DE CUENTA</div>
  <div class="center tiny">${fechaImp}</div>
  <div class="sep"></div>
  <div class="row"><span>Proveedor:</span><span>${proveedor}</span></div>
  <div class="row"><span>ID:</span><span>#${id}</span></div>
  <div class="row"><span>Período:</span><span>${periodo}</span></div>
  <div class="sep"></div>
  <div class="row"><span>Saldo anterior:</span><span>${textoSaldoProveedor(d.saldoAnt).txt}</span></div>
  <div class="sep"></div>
  <div class="row tiny"><span>Debe (Merc)</span><span>Haber (Pagos)</span><span>Saldo</span></div>
  ${lineas || '<div class="center muted">Sin movimientos</div>'}
  <div class="sep"></div>
  <div class="row"><span>Total ingresos:</span><span>$${fmt(d.totalDebe)}</span></div>
  <div class="row"><span>Total pagos:</span><span>$${fmt(d.totalHaber)}</span></div>
  <div class="sep"></div>
  <div class="row big"><span>Saldo actual:</span><span>${textoSaldoProveedor(d.saldoActual).txt}</span></div>
  <div class="sep"></div>
  <div class="center tiny">Frigorífico 5 de Mayo</div>
</div>
<script>
  window.addEventListener('load', function() {
    window.print();
    setTimeout(function() { window.close(); }, 500);
  });
<\/script>
</body>
</html>`;

  const win = window.open('', '_blank', 'width=380,height=600');
  if (win) {
    win.document.open();
    win.document.write(html);
    win.document.close();
  }
}

async function abrirDetalleLoteIngresoDesdeCtaCte(idLote) {
  if (!idLote) return;
  const overlay = document.getElementById('modal-consulta-ctacte');
  const estabaAbierto = !!(overlay && !overlay.classList.contains('hidden'));
  
  try {
    const res = await api('ingreso_lote_detalle', { idLote: idLote });
    if (!res.success || !res.data) {
      swalCj({ icon: 'error', title: 'No se pudo cargar el lote', text: res.error || 'Error al obtener detalle del lote.' });
      return;
    }
    const lote = res.data.lote || {};
    const items = Array.isArray(res.data.items) ? res.data.items : [];
    const provNom = lote.nombreProveedor || (res.data.proveedor && res.data.proveedor.nombre) || 'Proveedor';
    
    let totalBal = 0;
    let totalPago = 0;
    let totalCosto = 0;
    
    const rows = items.map(function (it) {
      const nom = it.nombreProducto || 'Producto';
      const cod = it.codigoProducto || '-';
      const bal = parseFloat(it.cantidadBalanza != null ? it.cantidadBalanza : (it.cantidad || 0)) || 0;
      const pago = parseFloat(it.cantidadPago != null ? it.cantidadPago : (it.cantidadCorreccion != null && it.cantidadCorreccion !== '' ? it.cantidadCorreccion : it.cantidad)) || 0;
      const costo = parseFloat(it.precioCostoResuelto != null ? it.precioCostoResuelto : (it.precioCosto || 0)) || 0;
      const sub = parseFloat(it.subtotalCosto != null ? it.subtotalCosto : (pago * costo)) || 0;
      
      totalBal += bal;
      totalPago += pago;
      totalCosto += sub;
      
      const badgeMerma = (it.esPagoMerma || it.esTernero || Math.abs(bal - pago) > 0.001)
        ? '<span style="background:#f59e0b;color:#000;padding:1px 4px;border-radius:3px;font-size:10px;font-weight:700;margin-left:4px;">Merma</span>'
        : '';
        
      return `<tr>
        <td style="text-align:left;"><strong>${escapeHtmlTicket(nom)}</strong>${badgeMerma}</td>
        <td style="text-align:center;">${escapeHtmlTicket(cod)}</td>
        <td style="text-align:right;color:#94a3b8;">${fmt(bal)} kg</td>
        <td style="text-align:right;font-weight:700;color:#60a5fa;">${fmt(pago)} kg</td>
        <td style="text-align:right;">${costo > 0 ? '$' + fmt(costo) : '—'}</td>
        <td style="text-align:right;font-weight:700;color:#4ade80;">${sub > 0 ? '$' + fmt(sub) : '—'}</td>
      </tr>`;
    }).join('') || '<tr><td colspan="6" style="text-align:center;color:#94a3b8;">Sin ítems</td></tr>';
    
    if (estabaAbierto && overlay) overlay.classList.add('hidden');
    
    await swalCj({
      title: `<div style="display:flex;align-items:center;justify-content:center;gap:8px;font-size:18px;color:#f8fafc;">
        <span>📦</span> Detalle de Ingreso <span style="color:#60a5fa;">Lote #${idLote}</span>
      </div>`,
      width: 820,
      html: `
        <div style="text-align:left;font-size:12px;color:#94a3b8;margin-bottom:10px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px;background:#0f172a;padding:8px 12px;border-radius:8px;border:1px solid #334155;">
          <div>Proveedor: <strong style="color:#f8fafc;">${escapeHtmlTicket(provNom)}</strong></div>
          <div>Estado: <strong style="color:#38bdf8;">${escapeHtmlTicket(lote.estado || 'procesado')}</strong></div>
          <div>Fecha: <strong style="color:#f8fafc;">${escapeHtmlTicket(lote.fechaProcesado || lote.fechaCierre || lote.fechaAlta || '—')}</strong></div>
        </div>
        <div style="max-height:50vh;overflow-y:auto;border:1px solid #334155;border-radius:8px;">
          <table class="table table-sm table-bordered mb-0" style="width:100%;font-size:12px;color:#f8fafc;">
            <thead style="background:#1e293b;color:#94a3b8;position:sticky;top:0;">
              <tr>
                <th style="text-align:left;">Producto</th>
                <th style="text-align:center;">Código</th>
                <th style="text-align:right;">Balanza</th>
                <th style="text-align:right;">Kg Pago</th>
                <th style="text-align:right;">Costo</th>
                <th style="text-align:right;">Subtotal</th>
              </tr>
            </thead>
            <tbody>${rows}</tbody>
            <tfoot style="background:#1e293b;font-weight:700;">
              <tr>
                <td colspan="2" style="text-align:left;">TOTALES</td>
                <td style="text-align:right;color:#94a3b8;">${fmt(totalBal)} kg</td>
                <td style="text-align:right;color:#60a5fa;">${fmt(totalPago)} kg</td>
                <td></td>
                <td style="text-align:right;color:#4ade80;">$${fmt(totalCosto)}</td>
              </tr>
            </tfoot>
          </table>
        </div>
      `,
      confirmButtonText: 'Cerrar'
    });
  } finally {
    if (estabaAbierto && overlay) overlay.classList.remove('hidden');
  }
}

window.abrirCtaProvDesdeLoteModal = function() {
  const sel = document.getElementById('swal-prov');
  const idProv = sel ? parseInt(sel.value, 10) : 0;
  abrirConsultaCtaCte('proveedores', idProv);
};

function imprimirTicketConsultaCtaCte80mm(d) {
  const cliente = escapeHtmlTicket(String(d.nombre || 'Cliente'));
  const id = parseInt(d.id || 0, 10) || 0;
  const fechaImp = escapeHtmlTicket(new Date().toLocaleString('es-AR'));
  const periodo = escapeHtmlTicket(String(d.periodoTxt || ''));
  const movs = Array.isArray(d.movsAsc) ? d.movsAsc : [];
  const lineas = movs.map(function (m) {
    const debe = parseFloat(m.debe || 0) || 0;
    const haber = parseFloat(m.haber || 0) || 0;
    const saldoP = parseFloat(m.saldo_parcial || 0) || 0;
    const tipo = String(m.tipo || '');
    const conc = String(m.concepto || '');
    let det = tipo;
    if (conc && conc.toLowerCase() !== tipo.toLowerCase()) {
      det = tipo ? (tipo + ' · ' + conc) : conc;
    }
    const debeTxt = debe > 0.001 ? '$' + fmt(debe) : '-';
    const haberTxt = haber > 0.001 ? '$' + fmt(haber) : '-';
    return `<div class="row muted"><span>${escapeHtmlTicket(fmtFechaDdMm(m.fecha))}</span><span>${escapeHtmlTicket(truncarTxtCta(det, 24))}</span></div>
    <div class="row"><span>${debeTxt}</span><span>${haberTxt}</span><span>${fmtSaldoClientePantalla(saldoP)}</span></div>`;
  }).join('');

  const html = `<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <title>Cuenta corriente</title>
  <style>
    @page { size: 80mm auto; margin: 1mm; }
    html,body { margin:0;padding:0;width:80mm;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.3;color:#000;font-weight:600; }
    * { color:#000!important; }
    .wrap { width:76mm;padding:1mm; }
    .center { text-align:center; }
    .title { font-size:17px;font-weight:800; }
    .sep { border-top:1px solid #000;margin:5px 0; }
    .row { display:flex;justify-content:space-between;gap:4px; }
    .muted { font-size:12px;font-weight:700; }
    .big { font-size:16px;font-weight:800; }
    .tiny { font-size:11px;font-weight:700; }
  </style>
</head>
<body>
<div class="wrap">
  <div class="center title">CUENTA CORRIENTE</div>
  <div class="center muted">ESTADO DE CUENTA</div>
  <div class="center tiny">${fechaImp}</div>
  <div class="sep"></div>
  <div class="row"><span>Cliente:</span><span>${cliente}</span></div>
  <div class="row"><span>ID:</span><span>#${id}</span></div>
  <div class="row"><span>Período:</span><span>${periodo}</span></div>
  <div class="sep"></div>
  <div class="row"><span>Saldo anterior:</span><span>${fmtSaldoClientePantalla(d.saldoAnt)}</span></div>
  <div class="sep"></div>
  <div class="row tiny"><span>Debe</span><span>Haber</span><span>Saldo</span></div>
  ${lineas || '<div class="center muted">Sin movimientos</div>'}
  <div class="sep"></div>
  <div class="row"><span>Total debe:</span><span>$${fmt(d.totalDebe)}</span></div>
  <div class="row"><span>Total haber:</span><span>$${fmt(d.totalHaber)}</span></div>
  <div class="row"><span>Saldo anterior:</span><span>${fmtSaldoClientePantalla(d.saldoAnt)}</span></div>
  <div class="row"><span><strong>Saldo al corte:</strong></span><span class="big">${fmtSaldoClientePantalla(d.saldoCorte)}</span></div>
  <div class="sep"></div>
  <div class="row"><span>Saldo actual:</span><span>${fmtSaldoClientePantalla(d.saldoActual)}</span></div>
</div>
</body>
</html>`;

  const w = window.open('', '_blank', 'width=420,height=520');
  if (w) {
    w.document.open();
    w.document.write(html);
    w.document.close();
    setTimeout(function () {
      try { w.focus(); w.print(); } catch (e) {}
    }, 120);
    return;
  }
  let iframe = document.getElementById('iframe-print-cta-cte');
  if (!iframe) {
    iframe = document.createElement('iframe');
    iframe.id = 'iframe-print-cta-cte';
    iframe.setAttribute('aria-hidden', 'true');
    iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
    document.body.appendChild(iframe);
  }
  const doc = iframe.contentWindow && iframe.contentWindow.document;
  if (!doc) {
    swalCj({ icon: 'warning', title: 'No se pudo abrir impresión', text: 'Habilitá popups para imprimir el ticket.' });
    return;
  }
  doc.open();
  doc.write(html);
  doc.close();
  setTimeout(function () {
    try { iframe.contentWindow.focus(); iframe.contentWindow.print(); } catch (e) {}
  }, 200);
}

function abrirAsignadorClienteVenta() {
  if (!ventaSeleccionada) return;
  const overlay = document.getElementById('modal-cliente-venta');
  const input = document.getElementById('inp-cliente-venta-buscar');
  if (!overlay || !input) return;

  const nombreActual = String(ventaSeleccionada.nombre_cliente || '').trim();
  clientesBusquedaAsignador = [];
  clienteAsignadorSeleccionado = null;
  input.value = nombreActual;
  renderListaClientesAsignador([]);
  actualizarBotonAsignarClienteVenta();

  overlay.classList.remove('hidden');
  setTimeout(function () {
    input.focus();
    input.select();
  }, 30);

  if (nombreActual.length >= 2) {
    buscarClientesAsignador(nombreActual);
  }
}

function cerrarAsignadorClienteVenta() {
  const overlay = document.getElementById('modal-cliente-venta');
  if (!overlay) return;
  overlay.classList.add('hidden');
}

function actualizarBotonAsignarClienteVenta() {
  const btn = document.getElementById('btn-asignar-cliente-venta');
  if (!btn) return;
  btn.disabled = !clienteAsignadorSeleccionado;
}

async function buscarClientesAsignador(query) {
  const lista = document.getElementById('cliente-venta-lista');
  if (!lista) return;

  const q = String(query || '').trim();
  if (q.length < 2) {
    clientesBusquedaAsignador = [];
    clienteAsignadorSeleccionado = null;
    actualizarBotonAsignarClienteVenta();
    renderListaClientesAsignador([]);
    return;
  }

  lista.innerHTML = '<div class="cliente-picker-empty">Buscando clientes...</div>';
  const res = await api('buscar_clientes', { query: q, limit: 120 });
  clientesBusquedaAsignador = (res.success && Array.isArray(res.data)) ? res.data : [];
  clienteAsignadorSeleccionado = null;
  actualizarBotonAsignarClienteVenta();
  renderListaClientesAsignador(clientesBusquedaAsignador);
}

function renderListaClientesAsignador(clientes) {
  const lista = document.getElementById('cliente-venta-lista');
  if (!lista) return;
  if (!Array.isArray(clientes) || !clientes.length) {
    lista.innerHTML = '<div class="cliente-picker-empty">No hay clientes para mostrar.</div>';
    return;
  }

  const idSel = clienteAsignadorSeleccionado ? (parseInt(clienteAsignadorSeleccionado.idCliente || 0, 10) || 0) : 0;
  lista.innerHTML = clientes.map(function (c) {
    const id = parseInt(c.idCliente || 0, 10) || 0;
    const nombre = escapeHtmlTicket(String(c.nombre || 'Cliente'));
    const tel = escapeHtmlTicket(String(c.telefono || '').trim() || 'Sin teléfono');
    const dir = escapeHtmlTicket(String(c.direccion || '').trim() || 'Sin dirección');
    const saldoCta = parseFloat(c.saldoCtaCte || 0) || 0;
    const limiteCta = Math.max(0, parseFloat(c.limiteSaldoDeudor || 0) || 0);
    let badge = '';
    if (parseInt(c.ctaCte || 0, 10) === 1) {
      const tipoCta = String(c.tipoCtaCte || 'normal').toLowerCase() === 'reparto' ? 'reparto' : 'normal';
      const labelTipo = tipoCta === 'reparto' ? 'Cta. Cte. Reparto' : 'Cta. Cte. Normal';
      let color = tipoCta === 'reparto' ? '#fbbf24' : '#60a5fa';
      let estado = labelTipo;
      if (limiteCta > 0) {
        if (saldoCta > (limiteCta + 0.001)) {
          color = '#fca5a5';
          estado = labelTipo + ' · Excedido';
        } else if (saldoCta >= (limiteCta * 0.85)) {
          color = '#fdba74';
          estado = labelTipo + ' · Alto';
        } else {
          color = tipoCta === 'reparto' ? '#fbbf24' : '#86efac';
          estado = labelTipo + ' · Disponible';
        }
      }
      const detalleLimite = limiteCta > 0 ? ` · Límite $${fmt(limiteCta)}` : ' · Sin límite';
      badge = `<span class="cp-badge" style="background:${color};color:#0f172a;">${estado}</span>`;
      badge += `<div style="font-size:11px;color:${color};margin-top:2px;">Saldo $${fmt(saldoCta)}${detalleLimite}</div>`;
    }
    const active = idSel > 0 && idSel === id ? ' active' : '';
    return `<div class="cliente-picker-item${active}" onclick="seleccionarClienteAsignador(${id})">
      <div class="cp-top">
        <div class="cp-nombre">${nombre}</div>
        <div>${badge}</div>
      </div>
      <div class="cp-id">ID #${id}</div>
      <div class="cp-meta">Teléfono: ${tel}<br>Dirección: ${dir}</div>
    </div>`;
  }).join('');
}

function seleccionarClienteAsignador(idCliente) {
  const idSel = parseInt(idCliente || 0, 10) || 0;
  if (!idSel) return;
  const encontrado = clientesBusquedaAsignador.find(function (c) {
    return (parseInt(c.idCliente || 0, 10) || 0) === idSel;
  });
  if (!encontrado) return;

  clienteAsignadorSeleccionado = encontrado;
  actualizarBotonAsignarClienteVenta();
  renderListaClientesAsignador(clientesBusquedaAsignador);
}

async function confirmarAsignacionClienteVenta() {
  if (!ventaSeleccionada || !clienteAsignadorSeleccionado) return;
  const idClienteSel = parseInt(clienteAsignadorSeleccionado.idCliente || 0, 10) || 0;
  if (!idClienteSel) return;

  // Con cliente se recotiza: precio por cliente, tramo por cantidad o minorista. Ya no se usa mayorista.
  const modoAsignar = 'minorista';

  const asignar = await api('asignar_cliente_venta_pendiente', {
    venta_id: ventaSeleccionada.venta_id,
    id_cliente: idClienteSel,
    modo_venta: modoAsignar
  }, 'POST');

  if (!asignar.success) {
    await swalCj({ icon: 'error', title: asignar.error || 'No se pudo asignar el cliente' });
    return;
  }

  cerrarAsignadorClienteVenta();
  await swalCj({ icon: 'success', title: 'Cliente asignado', timer: 1200, showConfirmButton: false });
  // Forzar rebuild de métodos de pago (cuenta corriente) sin perder la reserva.
  montosPago = {};
  pagosFilas = [];
  await refrescarVentaSeleccionadaActual();
}

async function quitarClienteVenta() {
  if (!ventaSeleccionada) return;
  const idClienteActual = parseInt(ventaSeleccionada.id_cliente || 0, 10) || 0;
  if (idClienteActual <= 0) return;

  const conf = await swalCj({
    icon: 'warning',
    title: 'Quitar cliente de la venta',
    text: 'La venta quedará como minorista.',
    showCancelButton: true,
    confirmButtonText: 'Quitar',
    cancelButtonText: 'Cancelar'
  });
  if (!conf.isConfirmed) return;

  const quitar = await api('asignar_cliente_venta_pendiente', {
    venta_id: ventaSeleccionada.venta_id,
    id_cliente: 0,
    modo_venta: 'minorista'
  }, 'POST');

  if (!quitar.success) {
    await swalCj({ icon: 'error', title: quitar.error || 'No se pudo quitar el cliente' });
    return;
  }

  await swalCj({ icon: 'success', title: 'Cliente quitado', timer: 1200, showConfirmButton: false });
  montosPago = {};
  pagosFilas = [];
  await refrescarVentaSeleccionadaActual();
}

function obtenerSaldoVentaReparto(venta) {
  if (!venta) return 0;
  const saldoPendiente = parseFloat(venta.saldo_pendiente || 0) || 0;
  const total = parseFloat(venta.total || 0) || 0;
  const pagado = parseFloat(venta.total_pagado || 0) || 0;
  if (saldoPendiente > 0.001) return saldoPendiente;
  return Math.max(0, total - pagado);
}

async function obtenerCatalogosReparto() {
  if (repartoCatalogosCache) {
    return repartoCatalogosCache;
  }
  const res = await api('reparto_catalogos');
  if (!res.success || !res.data) {
    throw new Error(res.error || 'No se pudieron cargar los datos de reparto');
  }
  repartoCatalogosCache = res.data;
  return repartoCatalogosCache;
}

function construirOpcionesSelect(items, idKey, labelFn) {
  return (Array.isArray(items) ? items : []).map(function (item, index) {
    const id = parseInt(item && item[idKey] ? item[idKey] : 0, 10) || 0;
    if (!id) return '';
    const selected = index === 0 ? ' selected' : '';
    return `<option value="${id}"${selected}>${escapeHtmlTicket(labelFn(item))}</option>`;
  }).join('');
}

function labelRendicionChofer(item) {
  const chofer = String(item && item.nombre_chofer ? item.nombre_chofer : 'Chofer').trim() || 'Chofer';
  const patente = String(item && item.patente ? item.patente : '').trim();
  const descripcion = String(item && item.descripcion ? item.descripcion : '').trim();
  const vehiculo = patente || descripcion || `Vehículo #${parseInt(item && item.id_vehiculo ? item.id_vehiculo : 0, 10) || 0}`;
  const cobros = parseInt(item && item.cantidad_cobros ? item.cantidad_cobros : 0, 10) || 0;
  const total = parseFloat(item && item.total_pendiente ? item.total_pendiente : 0) || 0;
  return `${chofer} · ${vehiculo} · $${fmt(total)} · ${cobros} cobro${cobros === 1 ? '' : 's'}`;
}

function renderResumenRendicionChofer(items, index) {
  const resumen = document.getElementById('swal-rendir-reparto-resumen');
  if (!resumen) return;
  const item = Array.isArray(items) ? items[index] : null;
  if (!item) {
    resumen.innerHTML = '';
    return;
  }
  const chofer = String(item.nombre_chofer || 'Chofer').trim() || 'Chofer';
  const patente = String(item.patente || '').trim();
  const descripcion = String(item.descripcion || '').trim();
  const vehiculo = patente || descripcion || `Vehículo #${parseInt(item.id_vehiculo || 0, 10) || 0}`;
  const cobros = parseInt(item.cantidad_cobros || 0, 10) || 0;
  const total = parseFloat(item.total_pendiente || 0) || 0;
  const ultimoCobro = String(item.ultimo_cobro_at || '').trim();
  resumen.innerHTML = `
    <div style="background:#0f172a;border:1px solid #334155;border-radius:10px;padding:12px;color:#e2e8f0;text-align:left;line-height:1.45;">
      <div><strong>${escapeHtmlTicket(chofer)}</strong></div>
      <div style="color:#94a3b8;">${escapeHtmlTicket(vehiculo)}</div>
      <div style="margin-top:8px;">Total a rendir: <strong>$${fmt(total)}</strong></div>
      <div>Cobros pendientes: <strong>${cobros}</strong></div>
      ${ultimoCobro ? `<div style="color:#94a3b8;">Último cobro: ${escapeHtmlTicket(ultimoCobro)}</div>` : ''}
    </div>`;
}

async function abrirModalRendicionChofer() {
  if (!turnoActual) {
    await swalCj({ icon: 'warning', title: 'Abrí un turno antes de recibir una rendición' });
    return;
  }

  const resPendientes = await api('reparto_rendiciones_pendientes');
  const rendiciones = Array.isArray(resPendientes && resPendientes.data && resPendientes.data.rendiciones)
    ? resPendientes.data.rendiciones
    : [];

  if (!resPendientes.success) {
    await swalCj({ icon: 'error', title: resPendientes.error || 'No se pudieron cargar las rendiciones pendientes' });
    return;
  }

  if (!rendiciones.length) {
    await swalCj({ icon: 'info', title: 'No hay rendiciones pendientes', text: 'Todavía no hay cobros de reparto para ingresar a esta caja.' });
    return;
  }

  const totalPendiente = parseFloat(resPendientes.data && resPendientes.data.total_pendiente ? resPendientes.data.total_pendiente : 0) || 0;
  const optionsHtml = rendiciones.map(function (item, index) {
    return `<option value="${index}"${index === 0 ? ' selected' : ''}>${escapeHtmlTicket(labelRendicionChofer(item))}</option>`;
  }).join('');

  const modal = await swalCj({
    title: 'Recibir rendición de chofer',
    width: 680,
    showCancelButton: true,
    confirmButtonText: 'Ingresar a caja',
    cancelButtonText: 'Cancelar',
    focusConfirm: false,
    html: `
      <div style="text-align:left;display:grid;gap:12px;">
        <div style="font-size:13px;color:#cbd5e1;line-height:1.45;">
          Hay <strong>${rendiciones.length}</strong> rendición${rendiciones.length === 1 ? '' : 'es'} pendiente${rendiciones.length === 1 ? '' : 's'} por <strong>$${fmt(totalPendiente)}</strong>.
        </div>
        <label style="display:grid;gap:6px;">
          <span style="font-size:12px;color:#94a3b8;">Chofer / vehículo</span>
          <select id="swal-rendir-reparto-select" class="swal2-input" style="margin:0;width:100%;">${optionsHtml}</select>
        </label>
        <div id="swal-rendir-reparto-resumen"></div>
        <label style="display:grid;gap:6px;">
          <span style="font-size:12px;color:#94a3b8;">Observación</span>
          <textarea id="swal-rendir-reparto-obs" class="swal2-textarea" style="margin:0;width:100%;min-height:88px;" placeholder="Opcional: contado por caja, entrega completa, diferencias, etc."></textarea>
        </label>
      </div>`,
    didOpen: function () {
      const select = document.getElementById('swal-rendir-reparto-select');
      renderResumenRendicionChofer(rendiciones, 0);
      if (select) {
        select.addEventListener('change', function () {
          const idx = parseInt(select.value || 0, 10) || 0;
          renderResumenRendicionChofer(rendiciones, idx);
        });
      }
    },
    preConfirm: function () {
      const select = document.getElementById('swal-rendir-reparto-select');
      const observacion = String((document.getElementById('swal-rendir-reparto-obs') || {}).value || '').trim();
      const idx = parseInt((select || {}).value || '-1', 10);
      const item = Number.isInteger(idx) && idx >= 0 ? rendiciones[idx] : null;
      if (!item) {
        Swal.showValidationMessage('Seleccioná una rendición');
        return false;
      }
      return { item, observacion };
    }
  });

  if (!modal.isConfirmed || !modal.value || !modal.value.item) return;

  const item = modal.value.item;
  const res = await api('rendir_reparto_caja', {
    id_turno_caja: turnoActual.id_turno_caja,
    id_cajero: CAJERO_ACTUAL.id,
    id_chofer: item.id_chofer,
    id_vehiculo: item.id_vehiculo,
    observacion: modal.value.observacion || ''
  }, 'POST');

  if (!res.success) {
    await swalCj({ icon: 'error', title: res.error || 'No se pudo registrar la rendición' });
    return;
  }

  const data = res.data || {};
  const chofer = String(data.chofer && data.chofer.nombre ? data.chofer.nombre : item.nombre_chofer || 'Chofer').trim() || 'Chofer';
  const patente = String(data.vehiculo && data.vehiculo.patente ? data.vehiculo.patente : item.patente || '').trim();
  const monto = parseFloat(data.monto || item.total_pendiente || 0) || 0;
  const cobros = parseInt(data.cantidad_cobros || item.cantidad_cobros || 0, 10) || 0;

  await swalCj({
    icon: 'success',
    title: 'Rendición ingresada a caja',
    html: `<div style="font-size:13px;line-height:1.5;">Chofer: <strong>${escapeHtmlTicket(chofer)}</strong>${patente ? ` · Vehículo <strong>${escapeHtmlTicket(patente)}</strong>` : ''}<br>Ingreso confirmado por <strong>$${fmt(monto)}</strong> · ${cobros} cobro${cobros === 1 ? '' : 's'} marcado${cobros === 1 ? '' : 's'} como rendido${cobros === 1 ? '' : 's'}.</div>`
  });

  await cargarEstadoTurno();
}

async function abrirAsignacionRepartoVenta() {
  if (!ventaSeleccionada) return;
  if (abrirAsignacionRepartoVenta._enCurso) return;
  abrirAsignacionRepartoVenta._enCurso = true;
  try {
  const idCliente = parseInt(ventaSeleccionada.id_cliente || 0, 10) || 0;
  if (idCliente <= 0) {
    await swalCj({ icon: 'warning', title: 'Asigná un cliente antes de mandar la venta a reparto' });
    return;
  }

  let catalogos;
  try {
    catalogos = await obtenerCatalogosReparto();
  } catch (error) {
    await swalCj({ icon: 'error', title: error.message || 'No se pudo cargar reparto' });
    return;
  }

  const choferes = Array.isArray(catalogos.choferes) ? catalogos.choferes : [];
  if (!choferes.length) {
    await swalCj({ icon: 'warning', title: 'No hay usuarios activos con rol Reparto configurados' });
    return;
  }
  const choferesAsignados = choferes.filter(function (item) {
    return parseInt(item && item.idVehiculo ? item.idVehiculo : 0, 10) > 0;
  });
  if (!choferesAsignados.length) {
    await swalCj({ icon: 'warning', title: 'No hay choferes con vehículo asignado para reparto' });
    return;
  }

  const clienteEstado = ventaSeleccionada.cliente_estado_cuenta || null;
  const clienteTieneCtaCte = parseInt(clienteEstado && clienteEstado.ctaCte ? clienteEstado.ctaCte : 0, 10) === 1;
  const saldoActual = obtenerSaldoVentaReparto(ventaSeleccionada);
  if (!(saldoActual > 0.001) && clienteTieneCtaCte) {
    // igual se puede enviar como efectivo ya cobrado, pero avisar
  }
  if (!(saldoActual > 0.001)) {
    const seguir = await swalCj({
      icon: 'warning',
      title: 'Sin saldo pendiente',
      text: 'Esta venta figura sin monto a cobrar. Si la enviás, el chofer no verá cobro en efectivo ni se cargará cuenta corriente.',
      showCancelButton: true,
      confirmButtonText: 'Enviar igual',
      cancelButtonText: 'Cancelar'
    });
    if (!seguir.isConfirmed) return;
  }
  const formaCobroInicial = (clienteTieneCtaCte && saldoActual > 0.001) ? 'cuenta_corriente' : 'efectivo';
  const nombreCliente = String(ventaSeleccionada.nombre_cliente || 'Cliente').trim() || 'Cliente';
  const direccionCliente = String((clienteEstado && clienteEstado.direccion) || ventaSeleccionada.cliente_direccion || '').trim();
  const opcionesFormaCobro = clienteTieneCtaCte
    ? `
          <option value="efectivo"${formaCobroInicial === 'efectivo' ? ' selected' : ''}>Efectivo al entregar</option>
          <option value="cuenta_corriente"${formaCobroInicial === 'cuenta_corriente' ? ' selected' : ''}${!(saldoActual > 0.001) ? ' disabled' : ''}>Cuenta corriente</option>`
    : `
          <option value="efectivo" selected>Efectivo al entregar</option>`;
  const ayudaFormaCobro = clienteTieneCtaCte
    ? `Si elegís efectivo, el chofer verá que debe cobrar $${fmt(saldoActual)} al entregar. Si elegís cuenta corriente, se anota el debe ahora y sólo hará la entrega.`
    : `Este cliente no tiene cuenta corriente habilitada, por lo que el reparto se enviará con cobro en efectivo por $${fmt(saldoActual)}.`;

  const choferPorId = {};
  choferesAsignados.forEach(function (item) {
    const id = parseInt(item && item.idUsuario ? item.idUsuario : 0, 10) || 0;
    if (id > 0) {
      choferPorId[id] = item;
    }
  });

  function labelVehiculoAsignado(item) {
    const patente = String(item && item.patente ? item.patente : '').trim();
    const descripcion = String(item && item.descripcion_vehiculo ? item.descripcion_vehiculo : '').trim();
    if (patente && descripcion) return `${patente} · ${descripcion}`;
    if (patente) return patente;
    if (descripcion) return descripcion;
    const idVehiculo = parseInt(item && item.idVehiculo ? item.idVehiculo : 0, 10) || 0;
    return idVehiculo > 0 ? `Vehículo #${idVehiculo}` : 'Sin vehículo asignado';
  }

  const html = `
    <div style="text-align:left;display:grid;gap:12px;">
      <div style="font-size:13px;color:#cbd5e1;line-height:1.45;">
        <strong>${escapeHtmlTicket(nombreCliente)}</strong><br>
        Venta ${escapeHtmlTicket(String(ventaSeleccionada.venta_id || ''))} · Total $${fmt(ventaSeleccionada.total || 0)} · Pendiente $${fmt(saldoActual)}
        ${direccionCliente ? `<br><span style="color:#94a3b8;">${escapeHtmlTicket(direccionCliente)}</span>` : ''}
      </div>
      <label style="display:grid;gap:6px;">
        <span style="font-size:12px;color:#94a3b8;">Chofer</span>
        <select id="swal-reparto-chofer" class="swal2-input" style="margin:0;width:100%;">
          ${construirOpcionesSelect(choferesAsignados, 'idUsuario', function (item) {
            const celular = String(item.celular || '').trim();
            const vehiculo = labelVehiculoAsignado(item);
            const base = celular ? `${item.nombre} · ${celular}` : String(item.nombre || 'Chofer');
            return `${base} · ${vehiculo}`;
          })}
        </select>
      </label>
      <div style="display:grid;gap:6px;">
        <span style="font-size:12px;color:#94a3b8;">Vehículo asignado</span>
        <div id="swal-reparto-vehiculo-info" style="background:#0f172a;border:1px solid #334155;border-radius:8px;padding:10px 12px;font-size:13px;color:#e2e8f0;">${escapeHtmlTicket(labelVehiculoAsignado(choferesAsignados[0]))}</div>
      </div>
      <label style="display:grid;gap:6px;">
        <span style="font-size:12px;color:#94a3b8;">Forma de cobro para el chofer</span>
        <select id="swal-reparto-cobro" class="swal2-input" style="margin:0;width:100%;">
          ${opcionesFormaCobro}
        </select>
      </label>
      <label style="display:grid;gap:6px;">
        <span style="font-size:12px;color:#94a3b8;">Nota para reparto</span>
        <textarea id="swal-reparto-nota" class="swal2-textarea" style="margin:0;width:100%;min-height:88px;" placeholder="Ej.: llamar antes de llegar, dejar en portería, etc."></textarea>
      </label>
      <div style="font-size:12px;color:#94a3b8;line-height:1.4;">
        ${ayudaFormaCobro}
      </div>
    </div>`;

  const modal = await swalCj({
    title: 'Enviar venta a reparto',
    html,
    width: 620,
    showCancelButton: true,
    confirmButtonText: 'Enviar',
    cancelButtonText: 'Cancelar',
    focusConfirm: false,
    didOpen: function () {
      const selectChofer = document.getElementById('swal-reparto-chofer');
      const vehiculoInfo = document.getElementById('swal-reparto-vehiculo-info');
      if (!selectChofer || !vehiculoInfo) {
        return;
      }
      selectChofer.addEventListener('change', function () {
        const item = choferPorId[parseInt(selectChofer.value || 0, 10) || 0] || null;
        vehiculoInfo.textContent = item ? labelVehiculoAsignado(item) : 'Sin vehículo asignado';
      });
    },
    preConfirm: function () {
      const idChofer = parseInt((document.getElementById('swal-reparto-chofer') || {}).value || 0, 10) || 0;
      const choferSeleccionado = choferPorId[idChofer] || null;
      const formaCobro = String((document.getElementById('swal-reparto-cobro') || {}).value || 'efectivo').trim();
      const nota = String((document.getElementById('swal-reparto-nota') || {}).value || '').trim();
      if (!idChofer) {
        Swal.showValidationMessage('Seleccioná un chofer');
        return false;
      }
      if (!choferSeleccionado || !(parseInt(choferSeleccionado.idVehiculo || 0, 10) > 0)) {
        Swal.showValidationMessage('El chofer no tiene vehículo asignado');
        return false;
      }
      if (formaCobro === 'cuenta_corriente' && !clienteTieneCtaCte) {
        Swal.showValidationMessage('El cliente no tiene cuenta corriente habilitada');
        return false;
      }
      if (formaCobro === 'cuenta_corriente' && !(saldoActual > 0.001)) {
        Swal.showValidationMessage('No hay saldo pendiente para cargar en cuenta corriente');
        return false;
      }
      return { idChofer, formaCobro, nota };
    }
  });

  if (!modal.isConfirmed || !modal.value) return;

  const payloadReparto = {
    venta_id: ventaSeleccionada.venta_id,
    id_chofer: modal.value.idChofer,
    forma_cobro: modal.value.formaCobro,
    nota: modal.value.nota,
    forzar_duplicado: 0
  };

  let res = await api('enviar_venta_reparto', payloadReparto, 'POST');

  if (!res.success && res.error_code === 'duplicado_reparto') {
    const forzar = await swalCj({
      icon: 'warning',
      title: 'Posible venta duplicada',
      html: '<div style="font-size:13px;line-height:1.45;text-align:left;">'
        + escapeHtmlTicket(res.error || 'Ya hay un reparto parecido de este cliente.')
        + '<br><br>Si <strong>es otra entrega distinta</strong>, podés forzar el envío. Si es la misma, cancelá y no mandes esta venta.</div>',
      showCancelButton: true,
      confirmButtonText: 'Sí, es otra entrega',
      cancelButtonText: 'Cancelar'
    });
    if (!forzar.isConfirmed) return;
    payloadReparto.forzar_duplicado = 1;
    res = await api('enviar_venta_reparto', payloadReparto, 'POST');
  }

  if (!res.success) {
    await swalCj({ icon: 'error', title: res.error || 'No se pudo enviar la venta a reparto' });
    return;
  }

  const data = res.data || {};
  const choferNombre = String(data.chofer && data.chofer.nombre ? data.chofer.nombre : 'Chofer').trim();
  const vehiculoPatente = String(data.vehiculo && data.vehiculo.patente ? data.vehiculo.patente : '').trim();
  const montoCobrar = parseFloat(data.monto_cobrar || 0) || 0;
  const saldoCtaAnterior = data.saldo_cta_cte_anterior !== null && data.saldo_cta_cte_anterior !== undefined
    ? (parseFloat(data.saldo_cta_cte_anterior) || 0)
    : null;
  const saldoCtaNuevo = data.saldo_cta_cte_nuevo !== null && data.saldo_cta_cte_nuevo !== undefined
    ? (parseFloat(data.saldo_cta_cte_nuevo) || 0)
    : null;
  const detalleCobro = data.forma_cobro === 'cuenta_corriente'
    ? `La venta quedó cargada en cuenta corriente.${saldoCtaAnterior !== null && saldoCtaNuevo !== null ? ` Saldo: $${fmt(saldoCtaAnterior)} -> $${fmt(saldoCtaNuevo)}.` : ''}`
    : `El chofer verá que debe cobrar $${fmt(montoCobrar)}.`;

  const imprimir = await swalCj({
    icon: 'success',
    title: 'Venta enviada a reparto',
    html: `<div style="font-size:13px;line-height:1.5;">Chofer: <strong>${escapeHtmlTicket(choferNombre)}</strong>${vehiculoPatente ? ` · Vehículo <strong>${escapeHtmlTicket(vehiculoPatente)}</strong>` : ''}<br>${escapeHtmlTicket(detalleCobro)}</div>`,
    showCancelButton: true,
    confirmButtonText: 'Imprimir ticket 80mm',
    cancelButtonText: 'Cerrar'
  });

  if (imprimir.isConfirmed) {
    await mostrarTicketVentaCobrada(data);
  }

  const ventaIdActual = ventaSeleccionada ? ventaSeleccionada.venta_id : '';
  ventaSeleccionada = null;
  montosPago = {};
  pagosFilas = [];
  document.getElementById('cobro-empty').style.display = '';
  document.getElementById('cobro-content').style.display = 'none';
  cerrarPanelCobroComoModal();
  await cargarVentas();
  if (ventaIdActual) {
    renderVentas();
  }
  } finally {
    abrirAsignacionRepartoVenta._enCurso = false;
  }
}

async function confirmarCobro() {
    if (!ventaSeleccionada) return;
    if (!turnoActual) {
        swalCj({ icon: 'warning', title: 'Abr\u00ed un turno antes de cobrar' });
        return;
    }
    const resumenCobro = calcularSaldoCobroConAjuste();
    const saldo = resumenCobro.saldoFinal;
    const ajusteCobro = resumenCobro.ajuste;
    const pagosArr = [];
    let total = 0;
    pagosFilas.forEach(function(f) {
      const monto = parseFloat(montosPago[f.rowId] || 0);
      if (monto > 0) {
        const pago = { id_metodo_pago: f.idMetodo, monto, referencia: montosPago['ref_' + f.rowId] || '' };
        const idTx = parseInt(montosPago['tx_' + f.rowId] || 0, 10) || 0;
        if (idTx > 0) {
          pago.id_transferencia_pendiente = idTx;
        }
        const subList = Array.isArray(montosPago['sub_' + f.rowId]) ? montosPago['sub_' + f.rowId] : [];
        if (subList.length > 0) {
          pago.subtransferencias = subList;
        }
        if (ajusteCobro && ajusteCobro.rowId === f.rowId) {
          pago.detalle_otro = `Aumento ${fmt(ajusteCobro.porcentaje)}% (+$${fmt(ajusteCobro.monto)})`;
        }
        pagosArr.push(pago);
        total += monto;
      }
    });
    if (pagosArr.length === 0) return;

    const limiteCuenta = obtenerEstadoLimiteCuentaCorriente(ventaSeleccionada);
    if (limiteCuenta && limiteCuenta.excede && limiteCuenta.montoCta > 0) {
      await swalCj({
        icon: 'error',
        title: 'Límite de cuenta corriente excedido',
        html: `Saldo actual: <strong>$${fmt(limiteCuenta.saldoActual)}</strong><br>` +
              `Monto a cuenta corriente: <strong>$${fmt(limiteCuenta.montoCta)}</strong><br>` +
              `Saldo proyectado: <strong style="color:#fca5a5;">$${fmt(limiteCuenta.saldoProyectado)}</strong><br>` +
              `Límite permitido: <strong>$${fmt(limiteCuenta.limite)}</strong>`
      });
      return;
    }

    total = Math.round(total * 100) / 100;
    const vuelto   = Math.max(0, Math.round((total - saldo) * 100) / 100);
    const faltante = Math.max(0, Math.round((saldo - total) * 100) / 100);

    const resumenHtml = construirResumenCobroHtmlModal({
      venta: ventaSeleccionada,
      saldo,
      total,
      vuelto,
      faltante,
      pagos: pagosArr,
      ajuste_cobro: ajusteCobro
    });

    const confirm = await abrirModalResumenCobro(resumenHtml);
    if (!confirm) return;

    const res = await api('cobrar_venta', {
        venta_id:       ventaSeleccionada.venta_id,
        id_turno_caja:  turnoActual.id_turno_caja,
      id_cajero:      CAJERO_ACTUAL.id,
        nombre_cajero:  turnoActual.nombre_cajero,
        pagos:          pagosArr,
        ajuste_cobro:   ajusteCobro,
    }, 'POST');

    if (res.success) {
        const pagado = res.data.estado_cobro === 'pagado';
        let msg = `Estado: <strong style="color:#4ade80">${pagado ? 'Pagado' : 'Parcial'}</strong>`;
        if (vuelto > 0) msg += `<br><strong style="color:#4ade80;font-size:18px">Vuelto: $${fmt(vuelto)}</strong>`;
      const stockCobroHtml = armarResumenStockHtml(res?.data?.stock_descontado || []);
      if (stockCobroHtml) {
        msg += `<br><div style="margin-top:8px;text-align:left"><div style="font-size:11px;color:#8b95a8;margin-bottom:4px;">Stock descontado al cerrar:</div>${stockCobroHtml}</div>`;
      }
      const transferenciasCobroHtml = armarResumenTransferenciasHtml(res?.data?.transferencias_asociadas || [], 5);
      if (transferenciasCobroHtml) {
        msg += `<br><div style="margin-top:8px;text-align:left"><div style="font-size:11px;color:#8b95a8;margin-bottom:4px;">Transferencias asociadas:</div>${transferenciasCobroHtml}</div>`;
      }
        await swalCj({ title: '\u00a1Cobrado!', html: msg, icon: 'success', timer: 3000, showConfirmButton: false });
        await mostrarTicketVentaCobrada(res.data);

        // Vincular pedido de preparación si está activo
        if (pedidoPrepActivoId) {
          try {
            const idPedAct = pedidoPrepActivoId;
            pedidoPrepActivoId = null;
            const fdVinc = new FormData();
            fdVinc.append('action',       'vincular_venta');
            fdVinc.append('idPedidoPrep', idPedAct);
            fdVinc.append('idVenta',      res.data?.numero_venta || 0);
            fetch('ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fdVinc }).catch(() => {});
          } catch (e) {}
        }

        ventaSeleccionada = null;
        montosPago = {}; pagosFilas = [];
        document.getElementById('cobro-empty').style.display   = '';
        document.getElementById('cobro-content').style.display = 'none';
        cerrarPanelCobroComoModal();
        await cargarVentas();
        await cargarEstadoTurno();
        await cargarPedidosPreparados();
        await cargarLotesIngresoPendientes();
    } else {
        await cargarVentas();
        swalCj({ icon: 'error', title: res.error || 'Error al cobrar' });
    }
}

function construirResumenCobroHtmlModal(ctx) {
  const saldo = parseFloat(ctx?.saldo || 0) || 0;
  const total = parseFloat(ctx?.total || 0) || 0;
  const vuelto = parseFloat(ctx?.vuelto || 0) || 0;
  const faltante = parseFloat(ctx?.faltante || 0) || 0;
  const venta = ctx?.venta || null;
  const pagos = Array.isArray(ctx?.pagos) ? ctx.pagos : [];
  const ajusteCobro = ctx?.ajuste_cobro || null;
  const metodoPorId = new Map((metodosPago || []).map(function (m) {
    return [parseInt(m.id_metodo_pago || 0, 10) || 0, m];
  }));

  const lineasPagos = pagos.map(function (p) {
    const id = parseInt(p.id_metodo_pago || 0, 10) || 0;
    const metodo = metodoPorId.get(id);
    const nombre = escapeHtmlTicket(String(metodo?.nombre || ('Metodo #' + id)));
    const referencia = String(p.referencia || '').trim();
    const detalle = String(p.detalle_otro || '').trim();
    const idTransfer = parseInt(p.id_transferencia_pendiente || 0, 10) || 0;
    const subs = Array.isArray(p.subtransferencias) ? p.subtransferencias : [];
    const refHtml = referencia
      ? `<div style="font-size:11px;color:#8b95a8;margin-top:2px;">Ref: ${escapeHtmlTicket(referencia)}</div>`
      : '';
    const txHtml = idTransfer > 0
      ? `<div style="font-size:11px;color:#93c5fd;margin-top:2px;">Transferencia: #${idTransfer}</div>`
      : '';
    const detalleHtml = detalle
      ? `<div style="font-size:11px;color:#fbbf24;margin-top:2px;">${escapeHtmlTicket(detalle)}</div>`
      : '';
    const subHtml = subs.length > 1
      ? `<div style="font-size:11px;color:#38bdf8;margin-top:2px;"><i class="fas fa-layer-group"></i> ${subs.length} sub-transferencias desglosadas</div>`
      : '';
    return `<div style="display:flex;justify-content:space-between;gap:10px;padding:6px 0;border-bottom:1px solid rgba(148,163,184,.25);">
      <div style="text-align:left;">${nombre}${refHtml}${txHtml}${detalleHtml}${subHtml}</div>
      <strong>$${fmt(p.monto || 0)}</strong>
    </div>`;
  }).join('');

  const idVenta = escapeHtmlTicket(String(venta?.numero_venta || venta?.venta_id || '-'));
  const cliente = escapeHtmlTicket(String(venta?.nombre_cliente || 'Consumidor final'));

  return `
    <div style="text-align:left;display:flex;flex-direction:column;gap:10px;">
      <div style="font-size:12px;color:#8b95a8;">Venta #${idVenta} · ${cliente}</div>
      <div style="display:grid;grid-template-columns:1fr auto;gap:6px;font-size:14px;">
        ${ajusteCobro ? `<span>Aumento ${fmt(ajusteCobro.porcentaje || 0)}%</span><strong>+$${fmt(ajusteCobro.monto || 0)}</strong>` : ''}
        <span>Total a cobrar</span><strong>$${fmt(saldo)}</strong>
        <span>Total ingresado</span><strong>$${fmt(total)}</strong>
        ${vuelto > 0 ? `<span style="color:#86efac;">Vuelto</span><strong style="color:#86efac;">$${fmt(vuelto)}</strong>` : ''}
        ${faltante > 0 ? `<span style="color:#fbbf24;">Saldo pendiente</span><strong style="color:#fbbf24;">$${fmt(faltante)}</strong>` : ''}
      </div>
      <div style="margin-top:4px;">
        <div style="font-size:11px;color:#8b95a8;margin-bottom:4px;">Desglose de cobro</div>
        <div style="border:1px solid rgba(148,163,184,.3);border-radius:8px;padding:6px 10px;max-height:210px;overflow:auto;">${lineasPagos}</div>
      </div>
      ${faltante > 0 ? `<div style="font-size:12px;color:#fbbf24;">Se registrará como pago parcial.</div>` : ''}
    </div>
  `;
}

function abrirModalResumenCobro(html) {
  return new Promise(function(resolve) {
    const modal = document.getElementById('modal-resumen-cobro');
    const body = document.getElementById('resumen-cobro-body');
    if (!modal || !body) {
      resolve(false);
      return;
    }
    resolverModalResumenCobro = resolve;
    body.innerHTML = html;
    modal.classList.remove('hidden');
  });
}

function cerrarModalResumenCobro(confirmado) {
  const modal = document.getElementById('modal-resumen-cobro');
  if (modal) modal.classList.add('hidden');
  const resolve = resolverModalResumenCobro;
  resolverModalResumenCobro = null;
  if (typeof resolve === 'function') {
    resolve(Boolean(confirmado));
  }
}

function configurarModalResumenCobro() {
  const overlay = document.getElementById('modal-resumen-cobro');
  if (!overlay) return;
  overlay.addEventListener('click', function (e) {
    if (e.target === overlay) {
      cerrarModalResumenCobro(false);
    }
  });
}

// ── Utilidades ────────────────────────────────────────────────
function fmt(n) {
    return parseFloat(n || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function fmtCantStock(n) {
  return parseFloat(n || 0).toLocaleString('es-AR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
}

function normalizarModoVentaTicket(modo, idCliente) {
  return String(modo || '').toLowerCase().trim() === 'mayorista' ? 'mayorista' : 'minorista';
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

function armarResumenTransferenciasHtml(rows, maxRows = 6) {
  if (!Array.isArray(rows) || rows.length === 0) return '';
  const limite = Math.max(1, parseInt(maxRows, 10) || 6);
  const primeros = rows.slice(0, limite).map(function (t) {
    const id = parseInt(t.id_transferencia_pendiente || 0, 10) || 0;
    const fuente = String(t.fuente || '').trim() || 'transferencia';
    const comp = parseInt(t.idComprobante || 0, 10) || 0;
    const sufijoComp = comp > 0 ? ` · comp #${comp}` : '';
    return `<div style="font-size:12px;line-height:1.25;color:#cbd5e1;">• #${id} <strong style="color:#93c5fd;">${escapeHtmlTicket(fuente)}</strong>${sufijoComp}</div>`;
  }).join('');
  const restantes = rows.length - limite;
  const extra = restantes > 0 ? `<div style="font-size:11px;color:#8b95a8;">+${restantes} transferencia(s) más</div>` : '';
  return `${primeros}${extra}`;
}

function armarResumenComprobantesHtml(rows, maxRows = 6) {
  if (!Array.isArray(rows) || rows.length === 0) return '';
  const limite = Math.max(1, parseInt(maxRows, 10) || 6);
  const primeros = rows.slice(0, limite).map(function (c) {
    const id = parseInt(c.idComprobante || 0, 10) || 0;
    const monto = parseFloat(c.monto || 0) || 0;
    const ref = String(c.referenciaPago || c.referencia || '').trim();
    const idTx = parseInt(c.id_transferencia_pendiente || 0, 10) || 0;
    const refTxt = ref ? ` · Ref ${escapeHtmlTicket(ref)}` : '';
    const txTxt = idTx > 0 ? ` · Tx #${idTx}` : '';
    return `<div style="font-size:12px;line-height:1.25;color:#cbd5e1;">• Comp #${id} <strong style="color:#facc15;">$${fmt(monto)}</strong>${refTxt}${txTxt}</div>`;
  }).join('');
  const restantes = rows.length - limite;
  const extra = restantes > 0 ? `<div style="font-size:11px;color:#8b95a8;">+${restantes} comprobante(s) más</div>` : '';
  return `${primeros}${extra}`;
}

function swalCj(opts) {
    return Swal.fire(Object.assign({ background: '#1a1d27', color: '#e2e8f0' }, opts));
}

// ══ Cancelar venta / pedido pendiente (solo admin) ══════════════
async function cancelarVentaPendiente(ventaId) {
  const conf = await swalCj({
    icon: 'warning',
    title: 'Cancelar venta',
    html: `¿Cancelás la venta pendiente <strong>${escapeHtmlTicket(String(ventaId))}</strong>?<br><small style="color:#94a3b8;">Esta acción no se puede deshacer.</small>`,
    showCancelButton: true,
    confirmButtonText: 'Sí, cancelar',
    cancelButtonText: 'No',
    confirmButtonColor: '#dc2626',
  });
  if (!conf.isConfirmed) return;

  const fd = new FormData();
  fd.append('action', 'cancelar_venta');
  fd.append('venta_id', ventaId);
  const res = await fetch('ctrl/ctrl_cancelar_pendiente.php', { method: 'POST', body: fd }).then(r => r.json()).catch(() => ({ success: false, error: 'Error de red' }));

  if (!res.success) {
    swalCj({ icon: 'error', title: 'Error', text: res.error || 'No se pudo cancelar la venta' });
    return;
  }
  // Si era la venta seleccionada, cerrar el panel de cobro
  if (ventaSeleccionada?.venta_id === ventaId) {
    ventaSeleccionada = null;
    document.getElementById('cobro-empty').style.display = '';
    document.getElementById('cobro-content').style.display = 'none';
    cerrarPanelCobroComoModal();
  }
  await cargarVentas();
}

async function cancelarPedidoPendiente(idPedidoPrep) {
  const conf = await swalCj({
    icon: 'warning',
    title: 'Cancelar pedido',
    html: `¿Cancelás el pedido <strong>#${idPedidoPrep}</strong>?<br><small style="color:#94a3b8;">Desaparece de cocina y pasa a cancelados.</small>`,
    showCancelButton: true,
    confirmButtonText: 'Sí, cancelar',
    cancelButtonText: 'No',
    confirmButtonColor: '#dc2626',
  });
  if (!conf.isConfirmed) return;

  const fd = new FormData();
  fd.append('action', 'cancelar_pedido');
  fd.append('idPedidoPrep', idPedidoPrep);
  const res = await fetch('ctrl/ctrl_cancelar_pendiente.php', { method: 'POST', body: fd }).then(r => r.json()).catch(() => ({ success: false, error: 'Error de red' }));

  if (!res.success) {
    swalCj({ icon: 'error', title: 'Error', text: res.error || 'No se pudo cancelar el pedido' });
    return;
  }
  await cargarPedidosPreparados();
  await cargarVentas();
}

async function eliminarPedidoCancelado(idPedidoPrep) {
  const conf = await swalCj({
    icon: 'warning',
    title: 'Borrar pedido cancelado',
    html: `¿Eliminás definitivamente el pedido cancelado <strong>#${idPedidoPrep}</strong>?<br><small style="color:#94a3b8;">Esta acción borrará el pedido de forma permanente.</small>`,
    showCancelButton: true,
    confirmButtonText: 'Sí, borrar',
    cancelButtonText: 'No',
    confirmButtonColor: '#dc2626',
  });
  if (!conf.isConfirmed) return;

  const fd = new FormData();
  fd.append('action', 'borrar_pedido');
  fd.append('idPedidoPrep', idPedidoPrep);
  const res = await fetch('ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .catch(() => ({ success: false, error: 'Error de red' }));

  if (!res.success) {
    swalCj({ icon: 'error', title: 'Error', text: res.error || 'No se pudo borrar el pedido' });
    return;
  }
  await cargarPedidosPreparados();
  await cargarVentas();
}

async function borrarTodosPedidosCancelados() {
  const conf = await swalCj({
    icon: 'warning',
    title: 'Borrar pedidos cancelados',
    html: `¿Deseas borrar definitivamente todos los pedidos y ventas cancelados?<br><small style="color:#94a3b8;">Se eliminarán permanentemente de la base de datos.</small>`,
    showCancelButton: true,
    confirmButtonText: 'Sí, borrar todos',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#dc2626',
  });
  if (!conf.isConfirmed) return;

  const fd = new FormData();
  fd.append('action', 'borrar_cancelados');
  const res = await fetch('ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .catch(() => ({ success: false, error: 'Error de red' }));

  if (!res.success) {
    swalCj({ icon: 'error', title: 'Error', text: res.error || 'No se pudieron borrar los cancelados' });
    return;
  }
  await swalCj({
    icon: 'success',
    title: 'Cancelados eliminados',
    text: res.data?.message || 'Se borraron los pedidos y ventas canceladas correctamente.',
    timer: 2000,
    showConfirmButton: false
  });
  await cargarPedidosPreparados();
  await cargarVentas();
}

// ══ Venta Directa — Modo Legacy ══════════════════════════════
let vdItems = [];                 // array of { codigo, nombre, precio, cantidad, unidad, subtotal, cancelado }
let vdPendienteProducto = null;   // (reservado)
let vdClienteSeleccionado = null;
let vdClientesBusqueda = [];
let timerBusquedaVdCliente = null;
let _vdRecotizeGen = 0;

function _vdContextoPrecio() {
  const idCliente = vdClienteSeleccionado
    ? (parseInt(vdClienteSeleccionado.idCliente || 0, 10) || 0)
    : 0;
  return {
    id_cliente: idCliente,
    modo_venta: 'minorista'
  };
}

function _vdParamsBuscar(codigo, cantidad, extra) {
  const ctx = _vdContextoPrecio();
  const params = {
    codigo: codigo,
    modo_venta: ctx.modo_venta,
    id_cliente: ctx.id_cliente,
    cantidad: cantidad
  };
  if (extra && typeof extra === 'object') {
    Object.keys(extra).forEach(function (k) { params[k] = extra[k]; });
  }
  return params;
}

async function _vdCotizarPrecio(codigo, cantidad) {
  const cant = parseFloat(cantidad) || 0;
  if (!codigo || !(cant > 0)) return 0;
  try {
    const res = await api('buscar', _vdParamsBuscar(codigo, cant));
    if (res && res.success && res.data) {
      return parseFloat(res.data.precio || 0) || 0;
    }
  } catch (_) {}
  return 0;
}

async function _vdAgregarItemAlCarrito(prod, cantidad) {
  const codigo = String((prod && prod.codigo) || '').trim();
  const nombre = String((prod && prod.nombre) || 'Producto');
  const unidad = String((prod && prod.unidad) || 'KG').toUpperCase();
  const cantNueva = parseFloat(cantidad) || 0;
  if (!codigo || !(cantNueva > 0)) return;

  let precio = parseFloat((prod && prod.precio) || 0) || 0;
  const subtotal = Math.round(precio * cantNueva * 100) / 100;

  vdItems.push({
    codigo: codigo,
    nombre: nombre,
    precio: precio,
    cantidad: cantNueva,
    unidad: unidad,
    subtotal: subtotal,
    cancelado: false
  });
  _vdRenderCart();
  await _vdRecotizarItems();
}

async function _vdRecotizarItems() {
  const gen = ++_vdRecotizeGen;
  const pendientes = vdItems.filter(function (item) { return !item.cancelado; });
  if (!pendientes.length) {
    _vdRenderCart();
    return;
  }

  // Sumar cantidades acumuladas por código de producto antes de consultar tramos
  const totalesPorCodigo = {};
  pendientes.forEach(function (item) {
    const cod = String(item.codigo || '').trim();
    totalesPorCodigo[cod] = (totalesPorCodigo[cod] || 0) + (parseFloat(item.cantidad) || 0);
  });

  await Promise.all(pendientes.map(async function (item) {
    try {
      const cod = String(item.codigo || '').trim();
      const cantTotal = totalesPorCodigo[cod] || item.cantidad;
      const res = await api('buscar', _vdParamsBuscar(item.codigo, cantTotal));
      if (gen !== _vdRecotizeGen) return;
      if (res && res.success && res.data) {
        const p = parseFloat(res.data.precio || 0) || 0;
        if (p > 0) {
          item.precio = p;
          item.subtotal = Math.round(p * item.cantidad * 100) / 100;
        }
      }
    } catch (_) {}
  }));
  if (gen !== _vdRecotizeGen) return;
  _vdRenderCart();
  if (_aiContexto === 'venta_directa') {
    const aiModal = document.getElementById('aiModal');
    if (aiModal && aiModal.classList.contains('open')) {
      _aiAplicarContextoVisual();
      const qEl = document.getElementById('aiQuery');
      _aiBuscarProductos(qEl ? qEl.value : '');
      if (_aiProductoSeleccionado) {
        _aiProgramarRecotizacionVentaDirecta();
      }
    }
  }
}

function _vdRenderClienteSeleccionado() {
  const sel = document.getElementById('vd-cliente-sel');
  const inp = document.getElementById('vd-cliente-buscar');
  if (!sel) return;

  if (!vdClienteSeleccionado) {
    sel.style.display = 'none';
    sel.innerHTML = '';
    return;
  }

  const c = vdClienteSeleccionado;
  const id = parseInt(c.idCliente || 0, 10) || 0;
  const nombre = escapeHtmlTicket(String(c.nombre || 'Cliente'));
  const ctaActiva = parseInt(c.ctaCte || 0, 10) === 1;
  const saldo = parseFloat(c.saldoCtaCte || 0) || 0;
  const limite = Math.max(0, parseFloat(c.limiteSaldoDeudor || 0) || 0);
  const disponible = limite > 0 ? Math.round((limite - saldo) * 100) / 100 : null;
  let badge = '<span style="color:#fca5a5;font-weight:700;">Sin cuenta corriente</span>';
  if (ctaActiva) {
    if (limite <= 0) {
      badge = '<span style="color:#86efac;font-weight:700;">Cta. cte. activa · Sin límite</span>';
    } else if (disponible > 0.001) {
      badge = `<span style="color:#86efac;font-weight:700;">Cta. cte. · Disponible $${fmt(disponible)}</span>`;
    } else {
      badge = '<span style="color:#fdba74;font-weight:700;">Cta. cte. · Sin saldo disponible</span>';
    }
  }

  sel.style.display = 'block';
  sel.innerHTML = `<div style="display:flex;justify-content:space-between;gap:8px;align-items:flex-start;">
      <div>
        <div style="font-weight:700;">${nombre} <span style="color:var(--cj-muted);font-weight:500;">#${id}</span></div>
        <div style="font-size:12px;margin-top:2px;">${badge}</div>
        ${ctaActiva ? `<div style="font-size:11px;color:var(--cj-muted);margin-top:2px;">Saldo actual $${fmt(saldo)}${limite > 0 ? ` · Límite $${fmt(limite)}` : ''}</div>` : ''}
        <div style="font-size:11px;color:#99f6e4;margin-top:4px;">Precios por cliente aplicados a los productos.</div>
      </div>
    </div>
    <div class="vd-cli-actions">
      <button type="button" onclick="limpiarClienteVd()" style="background:#3f1d1d;border:1px solid #7f1d1d;color:#fecaca;border-radius:6px;padding:4px 10px;font-size:12px;cursor:pointer;">Quitar cliente</button>
    </div>`;
  if (inp) inp.value = '';
}

function onVdBuscarCliente(query) {
  if (timerBusquedaVdCliente) clearTimeout(timerBusquedaVdCliente);
  const lista = document.getElementById('vd-cliente-lista');
  const q = String(query || '').trim();
  if (!lista) return;
  if (q.length < 2) {
    lista.style.display = 'none';
    lista.innerHTML = '';
    vdClientesBusqueda = [];
    return;
  }
  timerBusquedaVdCliente = setTimeout(function () { buscarClientesVd(q); }, 280);
}

let _vdClientSelectedIndex = -1;

function _vdHighlightDropdownCliente(index) {
  const dd = document.getElementById('vd-cliente-lista');
  if (!dd || dd.style.display === 'none') return;
  const items = dd.querySelectorAll('.vd-cliente-dd-item');
  if (!items.length) return;

  if (index < 0) index = 0;
  if (index >= items.length) index = items.length - 1;
  _vdClientSelectedIndex = index;

  items.forEach((item, i) => {
    if (i === _vdClientSelectedIndex) {
      item.classList.add('active');
      item.scrollIntoView({ block: 'nearest' });
    } else {
      item.classList.remove('active');
    }
  });
}

function onVdClienteKeydown(ev) {
  if (!ev) return;
  const dd = document.getElementById('vd-cliente-lista');
  const isDdOpen = dd && dd.style.display !== 'none';
  const items = isDdOpen ? dd.querySelectorAll('.vd-cliente-dd-item') : [];

  if (ev.key === 'ArrowDown') {
    if (isDdOpen && items.length > 0) {
      ev.preventDefault();
      _vdHighlightDropdownCliente(_vdClientSelectedIndex + 1);
      return;
    }
    ev.preventDefault();
    const inpScan = document.getElementById('vd-scan-input');
    if (inpScan) {
      inpScan.focus();
      if (typeof inpScan.select === 'function') inpScan.select();
    }
    return;
  }

  if (ev.key === 'ArrowUp') {
    if (isDdOpen && items.length > 0) {
      ev.preventDefault();
      _vdHighlightDropdownCliente(_vdClientSelectedIndex - 1);
      return;
    }
    return;
  }

  if (ev.key === 'ArrowRight' && !isDdOpen) {
    const inp = ev.target;
    const selStart = inp ? inp.selectionStart : 0;
    const len = inp ? inp.value.length : 0;
    if (selStart === len) {
      ev.preventDefault();
      const inpScan = document.getElementById('vd-scan-input');
      if (inpScan) {
        inpScan.focus();
        if (typeof inpScan.select === 'function') inpScan.select();
      }
      return;
    }
  }

  if (ev.key === 'Enter') {
    ev.preventDefault();
    if (isDdOpen && items.length > 0 && _vdClientSelectedIndex >= 0 && items[_vdClientSelectedIndex]) {
      items[_vdClientSelectedIndex].click();
    } else if (isDdOpen && vdClientesBusqueda.length > 0) {
      seleccionarClienteVd(vdClientesBusqueda[0].idCliente);
    } else {
      const inpScan = document.getElementById('vd-scan-input');
      if (inpScan) {
        inpScan.focus();
        if (typeof inpScan.select === 'function') inpScan.select();
      }
    }
    return;
  }

  if (ev.key === 'Escape') {
    if (isDdOpen) {
      ev.preventDefault();
      dd.style.display = 'none';
    } else {
      cerrarVentaDirecta();
    }
    return;
  }
}

async function buscarClientesVd(query) {
  const lista = document.getElementById('vd-cliente-lista');
  if (!lista) return;
  lista.style.display = 'block';
  lista.innerHTML = '<div style="padding:8px 10px;font-size:12px;color:var(--cj-muted);">Buscando...</div>';
  const res = await api('buscar_clientes', { query: query, limit: 40 });
  vdClientesBusqueda = (res.success && Array.isArray(res.data)) ? res.data : [];
  if (!vdClientesBusqueda.length) {
    lista.innerHTML = '<div style="padding:8px 10px;font-size:12px;color:var(--cj-muted);">Sin resultados.</div>';
    _vdClientSelectedIndex = -1;
    return;
  }
  lista.innerHTML = vdClientesBusqueda.map(function (c) {
    const id = parseInt(c.idCliente || 0, 10) || 0;
    const nombre = escapeHtmlTicket(String(c.nombre || 'Cliente'));
    const ctaActiva = parseInt(c.ctaCte || 0, 10) === 1;
    const saldo = parseFloat(c.saldoCtaCte || 0) || 0;
    const limite = Math.max(0, parseFloat(c.limiteSaldoDeudor || 0) || 0);
    const disponible = limite > 0 ? Math.round((limite - saldo) * 100) / 100 : null;
    let badge = '<span style="font-size:11px;color:#94a3b8;">Sin cta. cte.</span>';
    if (ctaActiva) {
      if (limite <= 0) {
        badge = '<span style="font-size:11px;color:#86efac;font-weight:700;">Cta. cte. · Sin límite</span>';
      } else if (disponible > 0.001) {
        badge = `<span style="font-size:11px;color:#86efac;font-weight:700;">Disp. $${fmt(disponible)}</span>`;
      } else {
        badge = '<span style="font-size:11px;color:#fdba74;font-weight:700;">Sin saldo</span>';
      }
    }
    return `<div class="vd-cliente-dd-item" onclick="seleccionarClienteVd(${id})">
      <div>
        <div style="font-weight:600;font-size:13px;">${nombre}</div>
        <div style="font-size:11px;color:var(--cj-muted);">ID #${id}</div>
      </div>
      <div>${badge}</div>
    </div>`;
  }).join('');
  _vdClientSelectedIndex = 0;
  _vdHighlightDropdownCliente(0);
}

function seleccionarClienteVd(idCliente) {
  const idSel = parseInt(idCliente || 0, 10) || 0;
  if (!idSel) return;
  const encontrado = vdClientesBusqueda.find(function (c) {
    return (parseInt(c.idCliente || 0, 10) || 0) === idSel;
  });
  if (!encontrado) return;
  vdClienteSeleccionado = encontrado;
  const lista = document.getElementById('vd-cliente-lista');
  if (lista) {
    lista.style.display = 'none';
    lista.innerHTML = '';
  }
  _vdRenderClienteSeleccionado();
  _vdRecotizarItems();
  setTimeout(function () {
    const inp = document.getElementById('vd-scan-input');
    if (inp) inp.focus();
  }, 60);
}

function limpiarClienteVd() {
  vdClienteSeleccionado = null;
  vdClientesBusqueda = [];
  const inp = document.getElementById('vd-cliente-buscar');
  const lista = document.getElementById('vd-cliente-lista');
  if (inp) inp.value = '';
  if (lista) {
    lista.style.display = 'none';
    lista.innerHTML = '';
  }
  _vdRenderClienteSeleccionado();
  _vdRecotizarItems();
}

// Agrega un código directo al carrito sin confirmación (EAN-13 o PLU)
async function _vdAgregarCodigo(raw) {
  const code = raw.trim();
  if (!code) return;
  const ean  = vdParsearEAN(code);
  const searchCodigo = ean ? ean.plu : code;
  const peso         = ean ? ean.peso : null;
  const cantidadConsulta = peso !== null && peso > 0 ? peso : 1;

  const res = await api('buscar', _vdParamsBuscar(searchCodigo, cantidadConsulta));
  if (!res.success) {
    // Si vino de EAN, reintentar por código de barras (cb) sin mezclar con codProd tipeado.
    if (ean) {
      const resCb = await api('buscar', _vdParamsBuscar(ean.plu, cantidadConsulta, { incluir_cb: 1 }));
      if (resCb && resCb.success) {
        Object.assign(res, resCb);
      }
    }
  }
  if (!res.success) {
    await swalCj({
      icon: 'warning',
      title: 'Producto no encontrado',
      html: `Código <strong>${escapeHtmlTicket(searchCodigo)}</strong> no encontrado.`,
      timer: 1600, showConfirmButton: false
    });
    setTimeout(() => {
      const inp = document.getElementById('vd-scan-input');
      if (inp) inp.focus();
    }, 1700);
    return;
  }

  const prod     = res.data;
  const pesoEan  = peso !== null && peso > 0 ? peso : null;

  // Con peso de balanza: entra directo. Si no, pedir cantidad para cotizar el tramo.
  if (pesoEan !== null) {
    await _vdAgregarItemAlCarrito(prod, pesoEan);
    const inpScan = document.getElementById('vd-scan-input');
    if (inpScan) inpScan.focus();
    return;
  }

  vdPendienteProducto = prod;
  _vdMostrarModalCantidad(prod, null);
}

/**
 * Parsea un código de barras EAN-13 variable-weight (formato balanzas argentinas).
 * Formato estándar: pos0='2', pos1=tipo, pos2-6=PLU(5 dígitos), pos7-11=gramos(5 dígitos), pos12=check
 * Ej: 2000042009854 → PLU=42 (Riñón), peso=0.985 kg
 * Ej: 2100133031955 → PLU=133 (Rabito), peso=3.195 kg
 * Retorna { plu: string, peso: number|null } o null si no coincide.
 */
function vdParsearEAN(raw) {
  const code = raw.replace(/\s+/g, '');
  // Solo EAN-13 (exactamente 13 dígitos) que empiecen con 2
  if (!/^\d{13}$/.test(code) || code[0] !== '2') return null;

  // pos 0: '2' (prefijo variable-weight)
  // pos 1: indicador de tipo (0, 1, …)
  // pos 2-6: PLU 5 dígitos (zero-padded)
  // pos 7-11: peso en gramos (5 dígitos)
  // pos 12: dígito de control
  const pluStr    = code.substring(2, 7);  // 5 dígitos PLU
  const weightStr = code.substring(7, 12); // 5 dígitos gramos

  if (!/^\d{5}$/.test(pluStr) || !/^\d{5}$/.test(weightStr)) return null;

  const plu   = String(parseInt(pluStr, 10));    // "00042" → "42"
  const pesoG = parseInt(weightStr, 10);         // gramos
  const peso  = pesoG > 0 ? pesoG / 1000 : null; // → kg exacto

  return { plu, peso };
}

function abrirVentaDirecta() {
  vdItems = [];
  vdPendienteProducto = null;
  vdClienteSeleccionado = null;
  vdClientesBusqueda = [];
  _vdRenderCart();
  _vdRenderClienteSeleccionado();
  const inpCli = document.getElementById('vd-cliente-buscar');
  if (inpCli) inpCli.value = '';
  const listaCli = document.getElementById('vd-cliente-lista');
  if (listaCli) {
    listaCli.style.display = 'none';
    listaCli.innerHTML = '';
  }
  const inp = document.getElementById('vd-scan-input');
  if (inp) inp.value = '';
  document.getElementById('modal-venta-directa').classList.remove('hidden');
  setTimeout(function () {
    const inpScan = document.getElementById('vd-scan-input');
    if (inpScan) inpScan.focus();
  }, 40);
}

function cerrarVentaDirecta() {
  document.getElementById('modal-venta-directa').classList.add('hidden');
  // Devolver foco al scanner principal
  programarFocoScanner(80, true);
}

function onVdScanKeydown(ev) {
  if (!ev) return;

  if (ev.key === 'Enter') {
    ev.preventDefault();
    const inp = document.getElementById('vd-scan-input');
    const val = inp ? inp.value.trim() : '';
    if (val) {
      procesarCodigoVd();
    } else {
      // Si está vacío y hay ítems en carrito, proceder a cobrar
      const activos = vdItems.filter(i => !i.cancelado);
      if (activos.length > 0) {
        crearVentaDirecta();
      }
    }
    return;
  }

  if (ev.key === 'ArrowUp') {
    ev.preventDefault();
    const inpCli = document.getElementById('vd-cliente-buscar');
    if (inpCli) {
      inpCli.focus();
      if (typeof inpCli.select === 'function') inpCli.select();
    }
    return;
  }

  if (ev.key === 'ArrowLeft') {
    const inp = ev.target;
    if (inp && (inp.selectionStart === 0 || inp.value === '')) {
      ev.preventDefault();
      const inpCli = document.getElementById('vd-cliente-buscar');
      if (inpCli) {
        inpCli.focus();
        if (typeof inpCli.select === 'function') inpCli.select();
      }
    }
    return;
  }

  if (ev.key === 'ArrowDown') {
    ev.preventDefault();
    const btnCrear = document.getElementById('vd-btn-crear');
    if (btnCrear && !btnCrear.disabled) {
      btnCrear.focus();
    }
    return;
  }

  if (ev.key === 'Delete' || ev.key === 'Backspace') {
    const inp = ev.target;
    if (inp && inp.value === '') {
      // Cancelar / restaurar último ítem
      for (let i = vdItems.length - 1; i >= 0; i--) {
        if (!vdItems[i].cancelado) {
          ev.preventDefault();
          vdCancelarItem(i);
          break;
        }
      }
    }
    return;
  }

  if (ev.key === 'F2' || ev.key === 'F4' || ev.key === 'F9') {
    ev.preventDefault();
    crearVentaDirecta();
    return;
  }

  if (ev.key === 'F3' || (ev.ctrlKey && (ev.key === 'b' || ev.key === 'B'))) {
    ev.preventDefault();
    abrirModalAgregarItemVenta('venta_directa');
    return;
  }

  if (ev.key === 'Escape') {
    ev.preventDefault();
    cerrarVentaDirecta();
    return;
  }
}

async function procesarCodigoVd() {
  const inp = document.getElementById('vd-scan-input');
  if (!inp) return;
  const raw = inp.value.trim();
  inp.value = '';
  if (!raw) return;
  await _vdAgregarCodigo(raw);
}

function _vdMostrarModalCantidad(prod, pesoPreRelleno) {
  const unidad = String(prod.unidad || 'KG').toUpperCase();
  const esKg   = unidad !== 'UN';

  const nombreEl  = document.getElementById('vd-qty-nombre');
  const precioEl  = document.getElementById('vd-qty-precio');
  const unidadEl  = document.getElementById('vd-qty-unidad');
  const labelEl   = document.getElementById('vd-qty-label');
  const qtyInp    = document.getElementById('vd-qty-input');

  if (nombreEl) nombreEl.textContent = prod.nombre;
  if (precioEl) precioEl.textContent = fmt(prod.precio);
  if (unidadEl) unidadEl.textContent = esKg ? 'kg' : 'un';
  if (labelEl)  labelEl.textContent  = esKg ? 'Peso (kg)' : 'Cantidad (unidades)';

  if (qtyInp) {
    qtyInp.step    = esKg ? '0.001' : '1';
    qtyInp.min     = esKg ? '0.001' : '1';
    qtyInp.value   = pesoPreRelleno !== null ? pesoPreRelleno.toFixed(3) : '';
  }

  document.getElementById('modal-vd-cantidad').classList.remove('hidden');
  setTimeout(() => { if (qtyInp) { qtyInp.focus(); qtyInp.select(); } }, 80);
  if (pesoPreRelleno !== null) {
    _vdProgramarRecotizacionCantidadModal();
  }
}

let _vdQtyRecotizeTimer = null;
function _vdProgramarRecotizacionCantidadModal() {
  clearTimeout(_vdQtyRecotizeTimer);
  _vdQtyRecotizeTimer = setTimeout(function () {
    _vdRecotizarPrecioCantidadModal();
  }, 180);
}

async function _vdRecotizarPrecioCantidadModal() {
  if (!vdPendienteProducto) return;
  const qtyInp = document.getElementById('vd-qty-input');
  const precioEl = document.getElementById('vd-qty-precio');
  const qty = parseFloat(String(qtyInp ? qtyInp.value : '0').replace(',', '.')) || 0;
  if (!(qty > 0)) return;
  const cod = String(vdPendienteProducto.codigo || '').trim();
  let acumulado = 0;
  if (Array.isArray(vdItems)) {
    vdItems.filter(i => !i.cancelado && String(i.codigo || '').trim() === cod).forEach(i => {
      acumulado += (parseFloat(i.cantidad) || 0);
    });
  }
  const cantTotal = qty + acumulado;
  const precio = await _vdCotizarPrecio(vdPendienteProducto.codigo, cantTotal);
  if (precio > 0) {
    vdPendienteProducto.precio = precio;
    if (precioEl) precioEl.textContent = fmt(precio);
  }
}

function onVdQtyKeydown(ev) {
  if (!ev) return;
  if (ev.key === 'Enter') {
    ev.preventDefault();
    confirmarVdCantidad();
    return;
  }
  if (ev.key === 'Escape') {
    ev.preventDefault();
    cancelarVdCantidad();
    return;
  }
}

function cancelarVdCantidad() {
  document.getElementById('modal-vd-cantidad').classList.add('hidden');
  vdPendienteProducto = null;
  setTimeout(() => {
    const inp = document.getElementById('vd-scan-input');
    if (inp) inp.focus();
  }, 80);
}

async function confirmarVdCantidad() {
  if (!vdPendienteProducto) return;
  const qtyInp = document.getElementById('vd-qty-input');
  const qty    = parseFloat(String(qtyInp ? qtyInp.value : '0').replace(',', '.')) || 0;

  if (qty <= 0) {
    if (qtyInp) { qtyInp.style.borderColor = 'var(--cj-danger)'; qtyInp.focus(); }
    setTimeout(() => { if (qtyInp) qtyInp.style.borderColor = ''; }, 1000);
    return;
  }

  const prod = vdPendienteProducto;
  document.getElementById('modal-vd-cantidad').classList.add('hidden');
  vdPendienteProducto = null;
  await _vdAgregarItemAlCarrito(prod, qty);

  setTimeout(() => {
    const inp = document.getElementById('vd-scan-input');
    if (inp) inp.focus();
  }, 80);
}

function vdCancelarItem(idx) {
  if (idx >= 0 && idx < vdItems.length) {
    vdItems[idx].cancelado = !vdItems[idx].cancelado;
    _vdRenderCart();
    _vdRecotizarItems();
  }
}

function _vdRenderCart() {
  const listEl   = document.getElementById('vd-cart-list');
  const totalEl  = document.getElementById('vd-total');
  const totalBtn = document.getElementById('vd-total-btn');
  const countEl  = document.getElementById('vd-count');
  const btnCrear = document.getElementById('vd-btn-crear');

  if (!listEl) return;

  let totalActivo = 0;
  let countActivo = 0;

  if (!vdItems.length) {
    listEl.innerHTML = '<div style="text-align:center;color:var(--cj-muted);padding:32px 0;font-size:13px;">Sin ítems. Escaneá el primer producto.</div>';
  } else {
    listEl.innerHTML = vdItems.map((item, i) => {
      const esKg    = item.unidad !== 'UN';
      const cantStr = esKg
        ? item.cantidad.toLocaleString('es-AR', { minimumFractionDigits: 3, maximumFractionDigits: 3 }) + ' kg'
        : item.cantidad + ' un';
      const detalle = `${cantStr} &times; $${fmt(item.precio)}/${esKg ? 'kg' : 'un'} = <strong>$${fmt(item.subtotal)}</strong>`;

      if (!item.cancelado) { totalActivo += item.subtotal; countActivo++; }

      return `<div class="vd-item-row${item.cancelado ? ' cancelado' : ''}">
        <div class="vdi-info">
          <div class="vdi-codigo">( ${escapeHtmlTicket(item.codigo)} ) &mdash; ${escapeHtmlTicket(item.nombre)}</div>
          ${item.cancelado
            ? '<div class="vdi-cancelado">&#8212;&#8212;&#8212; ÍTEM CANCELADO &#8212;&#8212;&#8212;</div>'
            : `<div class="vdi-detalle">${detalle}</div>`
          }
        </div>
        <button class="vdi-cancel-btn" onclick="vdCancelarItem(${i})" title="${item.cancelado ? 'Restaurar ítem' : 'Cancelar ítem'}">
          ${item.cancelado ? '&#8629;' : '&#10005;'}
        </button>
      </div>`;
    }).join('');
    // Scroll al último ítem
    listEl.scrollTop = listEl.scrollHeight;
  }

  if (totalEl)  totalEl.textContent  = fmt(totalActivo);
  if (totalBtn) totalBtn.textContent = fmt(totalActivo);
  if (countEl)  countEl.textContent  = String(countActivo);
  if (btnCrear) btnCrear.disabled    = countActivo === 0 || totalActivo <= 0;
}

async function crearVentaDirecta() {
  const activos = vdItems.filter(i => !i.cancelado);
  if (!activos.length) return;

  const vendedorNombre = (turnoActual && turnoActual.nombre_cajero)
    ? turnoActual.nombre_cajero
    : (CAJERO_ACTUAL.nombre || 'Cajero');

  const idClienteVd = vdClienteSeleccionado
    ? (parseInt(vdClienteSeleccionado.idCliente || 0, 10) || 0)
    : 0;

  const payloadVd = {
    items: activos.map(i => ({
      codigo_producto: i.codigo,
      nombre:          i.nombre,
      precio:          i.precio,
      cantidad:        i.cantidad,
      subtotal:        i.subtotal,
      unidad:          i.unidad
    })),
    vendedor_nombre: vendedorNombre,
    id_cajero:       CAJERO_ACTUAL.id
  };
  if (idClienteVd > 0) {
    payloadVd.id_cliente = idClienteVd;
  }

  const res = await api('crear_venta_directa', payloadVd, 'POST');

  if (!res.success) {
    swalCj({ icon: 'error', title: 'Error al crear venta', text: res.error || 'Error desconocido' });
    return;
  }

  const ventaId = res.data.venta_id;
  cerrarVentaDirecta();
  await cargarVentas();
  await seleccionarVenta(ventaId, { yaReservada: false });
}
// ══ Fin Venta Directa ═════════════════════════════════════════

// ── Arranque ──────────────────────────────────────────────────
init();
document.body.classList.add('sidebar-collapse', 'cajero-compact');
var _sbCajero = document.getElementById('main-sidebar');
if (_sbCajero) _sbCajero.classList.add('sidebar-no-expand');

// ── Modal nuevo lote manual: Enter navigation + producto search ────────────
document.addEventListener('DOMContentLoaded', function () {
  // Búsqueda de producto con debounce
  let _nlSearchTimer = null;
  document.getElementById('nlBuscarProd').addEventListener('input', function() {
    clearTimeout(_nlSearchTimer);
    const q = this.value.trim();
    if (!q) {
      _nlProductoSeleccionado = null;
      document.getElementById('nlDropdown').style.display = 'none';
      return;
    }
    if (_nlProductoSeleccionado && String(_nlProductoSeleccionado.nombre || '').trim() !== q) {
      _nlProductoSeleccionado = null;
    }
    _nlSearchTimer = setTimeout(function() { _nlBuscarProductos(q); }, 280);
  });
  document.getElementById('nlBuscarProd').addEventListener('keydown', function(e) {
    const dd = document.getElementById('nlDropdown');
    const isDdOpen = dd && dd.style.display !== 'none';
    const items = isDdOpen ? dd.querySelectorAll('.nl-dd-item, #nlOpcionLibre') : [];

    if (e.key === 'ArrowDown') {
      if (isDdOpen && items.length > 0) {
        e.preventDefault();
        _nlHighlightDropdownItem(_nlSelectedIndex + 1);
        return;
      }
      e.preventDefault();
      const pesoEl = document.getElementById('nlPeso');
      if (pesoEl) {
        pesoEl.focus();
        if (typeof pesoEl.select === 'function') pesoEl.select();
      }
      return;
    }

    if (e.key === 'ArrowUp') {
      if (isDdOpen && items.length > 0) {
        e.preventDefault();
        _nlHighlightDropdownItem(_nlSelectedIndex - 1);
        return;
      }
      return;
    }

    if (e.key === 'ArrowRight' && !isDdOpen) {
      const selStart = this.selectionStart;
      const selEnd = this.selectionEnd;
      const len = this.value.length;
      if ((selStart === 0 && selEnd === len) || selStart === len) {
        e.preventDefault();
        const pesoEl = document.getElementById('nlPeso');
        if (pesoEl) {
          pesoEl.focus();
          if (typeof pesoEl.select === 'function') pesoEl.select();
        }
        return;
      }
    }

    if (e.key === 'Enter') {
      e.preventDefault();
      if (isDdOpen && items.length > 0 && _nlSelectedIndex >= 0 && items[_nlSelectedIndex]) {
        items[_nlSelectedIndex].click();
      } else {
        const q = this.value.trim();
        if (_nlProductoSeleccionado && String(_nlProductoSeleccionado.nombre || '').trim() === q) {
          _nlJustSelectedProduct = true;
          const pesoEl = document.getElementById('nlPeso');
          if (pesoEl) {
            pesoEl.focus();
            if (typeof pesoEl.select === 'function') pesoEl.select();
          }
          setTimeout(function() { _nlJustSelectedProduct = false; }, 250);
        } else if (q) {
          _nlUsarNombreLibre();
        } else {
          const pesoEl = document.getElementById('nlPeso');
          if (pesoEl) {
            pesoEl.focus();
            if (typeof pesoEl.select === 'function') pesoEl.select();
          }
        }
      }
      return;
    }

    if (e.key === 'Escape') {
      if (isDdOpen) {
        e.preventDefault();
        dd.style.display = 'none';
      } else {
        cerrarModalNuevoLoteCajero();
      }
      return;
    }
  });

  document.getElementById('nlPeso').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      e.stopPropagation();
      if (_nlJustSelectedProduct) {
        _nlJustSelectedProduct = false;
        return false;
      }
      const btn = document.getElementById('btnNlAgregar');
      if (btn) btn.focus();
      return false;
    } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
      e.preventDefault();
      e.stopPropagation();
      _nlEnfocarBuscador(true);
      return false;
    } else if (e.key === 'ArrowRight' || e.key === 'ArrowDown') {
      e.preventDefault();
      e.stopPropagation();
      const btn = document.getElementById('btnNlAgregar');
      if (btn) btn.focus();
      return false;
    } else if (e.key === 'Escape') {
      cerrarModalNuevoLoteCajero();
    }
  });

  const btnNlAgregarEl = document.getElementById('btnNlAgregar');
  if (btnNlAgregarEl) {
    btnNlAgregarEl.addEventListener('keydown', function(e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        e.stopPropagation();
        _nlAgregar();
      } else if (e.key === 'ArrowLeft' || e.key === 'ArrowUp') {
        e.preventDefault();
        e.stopPropagation();
        const precioEl = document.getElementById('nlPrecio');
        if (precioEl) {
          precioEl.focus();
          if (typeof precioEl.select === 'function') precioEl.select();
        }
      }
    });
  }

  document.getElementById('modalNuevoLote').addEventListener('keydown', function(e) {
    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
      e.preventDefault();
      if (_nlFilas.length > 0 && !document.getElementById('nlBtnCrear').disabled) {
        _nlCrearLote();
      }
    }
  });

  document.getElementById('modalNuevoLote').addEventListener('click', function(e) { if (e.target === this) cerrarModalNuevoLoteCajero(); });
  document.addEventListener('click', function(e) {
    if (!document.getElementById('nlBuscarProd').contains(e.target)) {
      document.getElementById('nlDropdown').style.display = 'none';
    }
  });

  // Pedido a preparación: búsqueda de productos y clientes
  let _ppSearchTimer = null;
  let _ppClienteTimer = null;
  const ppBuscar = document.getElementById('ppBuscarProd');
  const ppCliente = document.getElementById('ppBuscarCliente');
  const ppCant = document.getElementById('ppCantidad');
  const modalPedidoPrep = document.getElementById('modalPedidoPrep');
  if (ppBuscar) {
    ppBuscar.addEventListener('input', function () {
      clearTimeout(_ppSearchTimer);
      const q = this.value.trim();
      if (!q) { document.getElementById('ppDropdown').style.display = 'none'; return; }
      _ppSearchTimer = setTimeout(function () { _ppBuscarProductos(q); }, 280);
    });
    ppBuscar.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') document.getElementById('ppDropdown').style.display = 'none';
      if (e.key === 'Enter') { e.preventDefault(); if (ppCant) ppCant.focus(); }
    });
  }
  if (ppCant) {
    ppCant.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') { e.preventDefault(); _ppAgregar(); }
    });
  }
  if (ppCliente) {
    ppCliente.addEventListener('input', function () {
      clearTimeout(_ppClienteTimer);
      const q = this.value.trim();
      if (!q) {
        _ppIdCliente = 0;
        _ppClienteNombre = '';
        document.getElementById('ppDropdownCliente').style.display = 'none';
        _ppProgramarRecalculo();
        return;
      }
      _ppClienteTimer = setTimeout(function () { _ppBuscarClientes(q); }, 280);
    });
    ppCliente.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') document.getElementById('ppDropdownCliente').style.display = 'none';
    });
  }
  if (modalPedidoPrep) {
    modalPedidoPrep.addEventListener('click', function (e) {
      if (e.target === modalPedidoPrep) cerrarModalPedidoPreparacion();
    });
  }
  document.addEventListener('click', function (e) {
    const dd = document.getElementById('ppDropdown');
    const ddCli = document.getElementById('ppDropdownCliente');
    if (ppBuscar && dd && !ppBuscar.contains(e.target) && !dd.contains(e.target)) dd.style.display = 'none';
    if (ppCliente && ddCli && !ppCliente.contains(e.target) && !ddCli.contains(e.target)) ddCli.style.display = 'none';

    const vdBuscar = document.getElementById('vd-cliente-buscar');
    const vdLista = document.getElementById('vd-cliente-lista');
    if (vdBuscar && vdLista && !vdBuscar.contains(e.target) && !vdLista.contains(e.target)) {
      vdLista.style.display = 'none';
    }
  });

  // ── Venta Directa: Navegación por teclado global y botón Cobrar ──
  const btnVdCrearEl = document.getElementById('vd-btn-crear');
  if (btnVdCrearEl) {
    btnVdCrearEl.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowUp' || e.key === 'ArrowLeft') {
        e.preventDefault();
        const inpScan = document.getElementById('vd-scan-input');
        if (inpScan) {
          inpScan.focus();
          if (typeof inpScan.select === 'function') inpScan.select();
        }
      } else if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        crearVentaDirecta();
      }
    });
  }

  const modalVdEl = document.getElementById('modal-venta-directa');
  if (modalVdEl) {
    modalVdEl.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        e.preventDefault();
        crearVentaDirecta();
      } else if (e.key === 'F2' || e.key === 'F4' || e.key === 'F9') {
        e.preventDefault();
        crearVentaDirecta();
      } else if (e.key === 'F3') {
        e.preventDefault();
        abrirModalAgregarItemVenta('venta_directa');
      } else if (e.key === 'Escape') {
        const modalCant = document.getElementById('modal-vd-cantidad');
        if (modalCant && !modalCant.classList.contains('hidden')) {
          e.preventDefault();
          cancelarVdCantidad();
        } else {
          const dd = document.getElementById('vd-cliente-lista');
          if (dd && dd.style.display !== 'none') {
            e.preventDefault();
            dd.style.display = 'none';
          } else {
            cerrarVentaDirecta();
          }
        }
      }
    });
  }

  const modalVdCantEl = document.getElementById('modal-vd-cantidad');
  if (modalVdCantEl) {
    modalVdCantEl.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        e.preventDefault();
        cancelarVdCantidad();
      }
    });
  }

  const aiModalEl = document.getElementById('aiModal');
  if (aiModalEl) {
    aiModalEl.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        e.preventDefault();
        cerrarModalAgregarItemVenta();
      } else if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        if (_aiContexto === 'venta_directa') {
          e.preventDefault();
          cerrarModalAgregarItemVenta();
          setTimeout(crearVentaDirecta, 60);
        }
      } else if (e.key === 'F2' || e.key === 'F4' || e.key === 'F9') {
        if (_aiContexto === 'venta_directa') {
          e.preventDefault();
          cerrarModalAgregarItemVenta();
          setTimeout(crearVentaDirecta, 60);
        }
      }
    });
  }
});
</script>

<!-- ══ MODAL: Venta Directa (Modo Legacy) ══ -->
<div class="cj-modal-overlay hidden" id="modal-venta-directa">
  <div class="cj-modal-box vd-modal-box">
    <h2 style="margin-bottom:12px;">&#9889; Venta Directa &mdash; Escaneo</h2>
    <div class="vd-cliente-wrap">
      <label>Cliente (opcional &mdash; precios por cliente y cuenta corriente)</label>
      <div class="vd-cliente-search">
        <input id="vd-cliente-buscar" type="text" placeholder="Buscar cliente por nombre, ID o teléfono..."
               autocomplete="off" oninput="onVdBuscarCliente(this.value)" onkeydown="onVdClienteKeydown(event)" />
        <div id="vd-cliente-lista" class="vd-cliente-lista"></div>
      </div>
      <div id="vd-cliente-sel" class="vd-cliente-sel"></div>
    </div>
    <div style="font-size:11px;color:var(--cj-muted);margin-bottom:8px;line-height:1.4;">
      <strong>Atajos de teclado:</strong> Enter para escanear/agregar &middot; Enter sin código o <strong>F2/F4</strong> para Cobrar &middot; Flechas &uarr;/&darr;/&larr; para navegar &middot; <strong>F3</strong> Buscar &middot; <strong>Supr</strong> cancelar ítem &middot; <strong>Esc</strong> salir
    </div>
    <div class="vd-scan-wrap">
      <input id="vd-scan-input" type="text" placeholder="&#128269; Escanear código / PLU + Enter"
             autocomplete="off" onkeydown="onVdScanKeydown(event)" />
      <button type="button" onclick="procesarCodigoVd()" style="padding:10px 14px;border-radius:8px;border:1px solid var(--cj-border);background:var(--cj-surface2);color:var(--cj-text);cursor:pointer;font-size:13px;">Agregar</button>
      <button type="button" onclick="abrirModalAgregarItemVenta('venta_directa')" style="padding:10px 14px;border-radius:8px;border:1px solid #0f766e;background:linear-gradient(135deg,#0f766e 0%,#0d9488 100%);color:#fff;cursor:pointer;font-size:13px;font-weight:700;">Buscar</button>
    </div>

    <div class="vd-cart-wrap" id="vd-cart-list">
      <div style="text-align:center;color:var(--cj-muted);padding:32px 0;font-size:13px;">
        Sin ítems. Escaneá el primer producto.
      </div>
    </div>

    <div class="vd-totales-bar">
      <span><strong id="vd-count">0</strong> artículo(s)</span>
      <span>TOTAL: <span class="vd-grand-total">$<span id="vd-total">0,00</span></span></span>
    </div>

    <div class="cj-modal-actions" style="margin-top:8px;">
      <button class="cj-btn-secondary" onclick="cerrarVentaDirecta()">Cancelar</button>
      <button class="btn-vd-cobrar" id="vd-btn-crear" onclick="crearVentaDirecta()" disabled>
        &#10003; Cobrar &mdash; $<span id="vd-total-btn">0,00</span>
      </button>
    </div>
  </div>
</div>

<!-- Sub-modal: ingresar cantidad/peso -->
<div class="cj-modal-overlay hidden" id="modal-vd-cantidad">
  <div class="cj-modal-box vd-qty-modal">
    <div class="vd-prod-nombre" id="vd-qty-nombre"></div>
    <div class="vd-prod-precio">Precio: $<span id="vd-qty-precio">0,00</span> / <span id="vd-qty-unidad">kg</span></div>
    <div class="cj-form-row">
      <label id="vd-qty-label" style="font-size:13px;font-weight:600;color:var(--cj-text);">Peso (kg)</label>
      <input type="number" id="vd-qty-input" class="vd-qty-big-input"
             step="0.001" min="0.001" placeholder="0,000"
             onkeydown="onVdQtyKeydown(event)" oninput="_vdProgramarRecotizacionCantidadModal()" />
    </div>
    <div class="cj-modal-actions">
      <button class="cj-btn-secondary" onclick="cancelarVdCantidad()">Cancelar</button>
      <button class="cj-btn-primary"   onclick="confirmarVdCantidad()">Agregar al carrito</button>
    </div>
  </div>
</div>

<!-- MODAL: Nuevo lote manual / Editar lote (cajero) -->
<div class="cj-modal-bg" id="modalNuevoLote">
  <div class="cj-modal" style="width:min(940px,96vw);max-height:min(860px,94vh);display:flex;flex-direction:column;">
    <div class="cj-modal-header" style="padding:16px 22px;font-size:16px;">
      <div>
        <div id="nlTitulo" style="font-size:18px;font-weight:800;">➕ Nuevo lote manual</div>
        <div id="nlSubtitulo" style="font-size:13px;color:#64748b;margin-top:4px;">1. Seleccioná Artículo (Enter) → 2. Ingresá KG/UN (Enter) → 3. Botón + Agregar (Enter) · Volver con flechas ← / ↑ · (Ctrl+Enter para Crear)</div>
      </div>
      <button class="cj-modal-close" onclick="cerrarModalNuevoLoteCajero()">✕</button>
    </div>
    <div class="cj-modal-body" style="display:flex;flex-direction:column;gap:12px;overflow-y:auto;">
      
      <!-- Fila Prestador / Proveedor + Reabrir -->
      <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 14px;display:flex;gap:12px;align-items:center;justify-content:space-between;flex-wrap:wrap;">
        <div style="display:flex;align-items:center;gap:10px;flex:1;min-width:280px;">
          <label style="font-size:12px;color:#475569;font-weight:700;text-transform:uppercase;letter-spacing:.04em;margin:0;white-space:nowrap;">
            🏢 Prestador:
          </label>
          <div style="position:relative;flex:1;">
            <select id="nlProveedor" style="width:100%;font-size:13px;font-weight:600;padding:7px 10px;border-radius:6px;border:1px solid #cbd5e1;background:#fff;color:#1e293b;outline:none;">
              <option value="0">-- Sin prestador asignado --</option>
            </select>
          </div>
        </div>
        <div id="nlBtnReabrirWrap" style="display:none;">
          <button type="button" onclick="_nlReabrirLoteParaBalanza()" style="background:#78350f;border:1px solid #d97706;color:#fef3c7;border-radius:6px;padding:6px 12px;font-size:11px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:4px;" title="Devuelve el lote a estado abierto para seguir pesando desde la tablet o balanza">
            🔓 Reabrir para Balanza
          </button>
        </div>
      </div>

      <!-- Fila agregar -->
      <div>
        <div style="font-size:12px;color:#94a3b8;margin-bottom:6px;font-weight:600;text-transform:uppercase;letter-spacing:.04em;">Agregar artículo</div>
        <div class="nl-add-row" style="display:grid;grid-template-columns:1fr 120px 140px auto;gap:8px;align-items:center;">
          <div style="position:relative;">
            <input type="text" id="nlBuscarProd" placeholder="🔍 Buscar producto o escribir nombre libre..." maxlength="200" autocomplete="off" style="font-size:14px;padding:9px 12px;" />
            <div id="nlDropdown" style="display:none;position:absolute;top:calc(100% + 2px);left:0;right:0;z-index:10001;background:#fff;border:1px solid #94a3b8;border-radius:8px;max-height:280px;overflow-y:auto;box-shadow:0 8px 24px rgba(0,0,0,.18);"></div>
          </div>
          <input type="number" id="nlPeso" placeholder="KG / UN" step="0.001" min="0.001" style="font-size:14px;padding:9px 10px;" />
          <div id="nlCostoInfo" style="font-size:13px;padding:9px 12px;background:#f1f5f9;border:1px solid #cbd5e1;border-radius:7px;color:#334155;font-weight:700;display:flex;align-items:center;white-space:nowrap;justify-content:center;" title="Costo unitario oficial del producto">Costo: $—</div>
          <button type="button" id="btnNlAgregar" onclick="_nlAgregar()" style="font-size:14px;padding:9px 16px;">+ Agregar</button>
        </div>
      </div>

      <!-- Header columnas -->
      <div style="display:grid;grid-template-columns:1fr 110px 120px 32px;gap:8px;font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;padding:0 10px;letter-spacing:.04em;">
        <span>Artículo</span><span>KG / UN</span><span style="text-align:right;">$ Costo u.</span><span></span>
      </div>

      <!-- Lista de ítems con scroll -->
      <div class="nl-items-wrap" style="flex:1;min-height:180px;max-height:300px;overflow-y:auto;">
        <div id="nlItemsList"></div>
      </div>

      <div id="nlTotalLabel" style="font-size:13px;color:#334155;font-weight:600;text-align:right;padding:4px 0;"></div>
    </div>
    <div class="cj-modal-footer">
      <button onclick="cerrarModalNuevoLoteCajero()">Cancelar</button>
      <button class="primary" id="nlBtnCrear" onclick="_nlCrearLote()" disabled>Crear lote</button>
    </div>
  </div>
</div>

<!-- MODAL: Nuevo pedido a preparación (cajero) -->
<div class="cj-modal-bg" id="modalPedidoPrep">
  <div class="cj-modal" style="width:min(900px,96vw);height:min(720px,94vh);">
    <div class="cj-modal-header" style="padding:16px 22px;font-size:16px;">
      <div>
        <div id="ppModalTitle">&#127859; Nuevo pedido a preparaci&oacute;n</div>
        <div id="ppModalSubtitle" style="font-size:13px;color:#64748b;margin-top:4px;">Busc&aacute; productos, complet&aacute; el pedido y envi&aacute;lo a cocina. Los carniceros lo ver&aacute;n en pantalla.</div>
      </div>
      <button class="cj-modal-close" onclick="cerrarModalPedidoPreparacion()">&#10005;</button>
    </div>
    <div class="cj-modal-body">
      <div>
        <div style="font-size:12px;color:#94a3b8;margin-bottom:6px;font-weight:600;text-transform:uppercase;letter-spacing:.04em;">Agregar producto</div>
        <div class="nl-add-row" style="grid-template-columns:1fr 90px 72px auto;">
          <div style="position:relative;">
            <input type="text" id="ppBuscarProd" placeholder="&#128269; Buscar producto..." maxlength="200" autocomplete="off" style="font-size:14px;padding:9px 12px;" />
            <div id="ppDropdown" style="display:none;position:absolute;top:calc(100% + 2px);left:0;right:0;z-index:10001;background:#fff;border:1px solid #94a3b8;border-radius:8px;max-height:240px;overflow-y:auto;box-shadow:0 8px 24px rgba(0,0,0,.18);"></div>
          </div>
          <input type="number" id="ppCantidad" placeholder="Cant." step="0.001" min="0.001" value="1" style="font-size:14px;padding:9px 10px;" title="Cantidad" />
          <select id="ppUnidadAgregar" style="font-size:14px;padding:9px 6px;border-radius:7px;border:1px solid #cbd5e1;" title="Unidad del pedido">
            <option value="1">u.</option>
            <option value="2">kg</option>
          </select>
          <button type="button" onclick="_ppAgregar()" style="font-size:14px;padding:9px 16px;">+ Agregar</button>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
        <div>
          <label style="display:block;font-size:12px;font-weight:700;color:#64748b;margin-bottom:4px;">Tipo de precio</label>
          <select id="ppTipoPrecio" onchange="_ppCambiarTipoPrecio(this.value)" style="width:100%;padding:9px 10px;border-radius:7px;border:1px solid #cbd5e1;font-size:14px;">
            <option value="minorista" selected>Minorista</option>
            <option value="mayorista">Mayorista</option>
          </select>
        </div>
        <div style="position:relative;">
          <label style="display:block;font-size:12px;font-weight:700;color:#64748b;margin-bottom:4px;">Cliente <span style="font-weight:400;">(opcional)</span></label>
          <input type="text" id="ppBuscarCliente" placeholder="Buscar cliente..." autocomplete="off" style="width:100%;padding:9px 10px;border-radius:7px;border:1px solid #cbd5e1;font-size:14px;box-sizing:border-box;" />
          <div id="ppDropdownCliente" style="display:none;position:absolute;top:calc(100% + 2px);left:0;right:0;z-index:10001;background:#fff;border:1px solid #94a3b8;border-radius:8px;max-height:180px;overflow-y:auto;box-shadow:0 8px 24px rgba(0,0,0,.18);"></div>
        </div>
      </div>

      <div>
        <label style="display:block;font-size:12px;font-weight:700;color:#64748b;margin-bottom:4px;">Observaciones <span style="font-weight:400;">(opcional)</span></label>
        <textarea id="ppObservaciones" rows="2" maxlength="1000" placeholder="Ej: Sin sal, bien cocido, pesar al kilo..." style="width:100%;padding:9px 10px;border-radius:7px;border:1px solid #cbd5e1;font-size:14px;box-sizing:border-box;resize:vertical;"></textarea>
      </div>

      <div style="display:grid;grid-template-columns:1fr 90px 72px 100px 32px;gap:8px;font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;padding:0 10px;letter-spacing:.04em;">
        <span>Producto</span><span>Cant.</span><span>Unidad</span><span>Subtotal</span><span></span>
      </div>

      <div class="nl-items-wrap" style="flex:1;min-height:160px;">
        <div id="ppItemsList"></div>
      </div>

      <div id="ppTotalLabel" style="font-size:14px;color:#334155;font-weight:700;text-align:right;padding:4px 0;"></div>
    </div>
    <div class="cj-modal-footer" style="justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
      <div style="display:flex;align-items:center;gap:10px;flex:1;min-width:220px;">
        <label for="ppFechaProgramada" style="font-size:12px;font-weight:800;color:#9a3412;white-space:nowrap;">&#128197; Para el d&iacute;a</label>
        <input type="date" id="ppFechaProgramada" style="padding:8px 10px;border-radius:7px;border:2px solid #fb923c;font-size:14px;font-weight:700;color:#9a3412;background:#fff7ed;max-width:180px;" />
      </div>
      <div style="display:flex;gap:8px;">
        <button type="button" onclick="cerrarModalPedidoPreparacion()">Cancelar</button>
        <button type="button" class="primary" id="ppBtnEnviar" onclick="_ppEnviarPedido()" disabled>Enviar a preparaci&oacute;n</button>
      </div>
    </div>
  </div>
</div>

<!-- MODAL: Agregar ítem a venta pendiente -->
<div class="cj-modal-bg" id="aiModal">
  <div class="cj-modal" style="width:min(980px,96vw);height:min(760px,94vh);">
    <div class="cj-modal-header" style="padding:16px 20px;font-size:16px;gap:12px;align-items:flex-start;">
      <div>
        <div id="aiTitle" style="font-size:17px;font-weight:900;line-height:1.1;">Agregar ítem</div>
        <div id="aiSubtitle" style="font-size:12px;font-weight:600;color:#64748b;margin-top:4px;">Buscá por código, nombre o escaneá el producto y elegí la cantidad.</div>
      </div>
      <button class="cj-modal-close" onclick="cerrarModalAgregarItemVenta()">✕</button>
    </div>
    <div class="cj-modal-body" style="gap:14px;">
      <div class="ai-search-grid">
        <div class="ai-search-box">
          <label for="aiQuery" style="display:block;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#64748b;margin-bottom:6px;">Buscar producto</label>
          <input type="text" id="aiQuery" placeholder="🔍 Código, nombre o escaneo..." autocomplete="off" oninput="_aiFiltrarRapido(this.value)" onkeydown="_aiOnQueryKeydown(event)" />
          <div class="ai-quick-hint">Tip: si escaneás un código, aparece el producto al instante. Flechas ↑ / ↓ para navegar, Enter para pasar a cantidad.</div>
        </div>
        <div class="ai-add-side">
          <label for="aiCantidad" id="aiCantidadLabel" style="display:block;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#64748b;margin-bottom:6px;">Cantidad (kg)</label>
          <input type="number" id="aiCantidad" min="0.001" step="0.001" value="1.000" oninput="_aiOnCantidadInput()" onkeydown="_aiOnCantidadKeydown(event)" />
        </div>
        <div class="ai-add-side" style="display:flex;flex-direction:column;justify-content:flex-end;">
          <button type="button" id="aiBtnAgregar" onclick="_aiAgregarSeleccionado()" style="padding:11px 14px;border:1px solid #16a34a;background:linear-gradient(135deg,#16a34a 0%,#0f766e 100%);color:#fff;font-weight:900;border-radius:10px;cursor:pointer;box-shadow:0 8px 18px rgba(22,163,74,.18);" disabled>Agregar</button>
        </div>
      </div>

      <div class="ai-filters">
        <button type="button" class="ai-filter" onclick="document.getElementById('aiQuery').value=''; _aiBuscarProductos('');">Todos</button>
        <button type="button" class="ai-filter" onclick="document.getElementById('aiQuery').value=''; _aiBuscarProductos('', { unidad: 'KG' });">KG</button>
        <button type="button" class="ai-filter" onclick="document.getElementById('aiQuery').value=''; _aiBuscarProductos('', { unidad: 'UN' });">Unidad</button>
        <button type="button" class="ai-filter" onclick="document.getElementById('aiQuery').focus();">Foco búsqueda</button>
      </div>

      <div class="ai-selected-card" id="aiSeleccion">
        <div class="ai-empty-state">Todavía no seleccionaste ningún producto.</div>
      </div>

      <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;">
        <div style="font-size:12px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:.05em;">Resultados</div>
        <div style="font-size:12px;color:#94a3b8;">Hacé clic en un producto para verlo arriba</div>
      </div>

      <div class="ai-results" id="aiResultados">
        <div class="ai-empty-state">Escribí un código, parte del nombre o escaneá un producto para buscarlo.</div>
      </div>
    </div>
    <div class="cj-modal-footer">
      <button type="button" onclick="cerrarModalAgregarItemVenta()">Cancelar</button>
      <button type="button" class="primary" onclick="_aiAgregarSeleccionado()" id="aiBtnAgregarFooter" disabled>Agregar ítem</button>
    </div>
  </div>
</div>

<?php include('inc/footer.php'); ?>
