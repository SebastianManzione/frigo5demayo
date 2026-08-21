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
  flex-wrap: wrap;
  gap: 6px 8px;
  padding: 6px 10px;
  min-height: 48px;
  height: auto;
  flex-shrink: 0;
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
  overflow-x: auto;
}
.cj-topbar-id,
.cj-topbar-actions {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 6px 8px;
  min-width: 0;
}
.cj-topbar-id { flex: 1 1 auto; }
.cj-topbar-actions {
  flex: 1 1 auto;
  justify-content: flex-end;
  margin-left: auto;
}
.cj-topbar h1 { font-size: 15px; font-weight: 600; letter-spacing: .5px; margin: 0; color: var(--cj-text); white-space: nowrap; }
.cj-sidebar-toggle {
  width: 34px;
  height: 32px;
  padding: 0 !important;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.cj-caja-owner {
  font-size: 12px;
  font-weight: 700;
  color: var(--cj-muted);
  background: #eef3ff;
  border: 1px solid var(--cj-border);
  border-radius: 999px;
  padding: 4px 10px;
  white-space: nowrap;
  max-width: 220px;
  overflow: hidden;
  text-overflow: ellipsis;
}
.turno-badge {
  font-size: 12px; padding: 4px 10px; border-radius: 20px;
  background: var(--cj-success); color: #fff; font-weight: 600; cursor: pointer;
  white-space: nowrap;
}
.turno-badge.cerrado { background: #dbe4f5; color: #334155; }
.cj-topbar button {
  background: var(--cj-surface2); border: 1px solid var(--cj-border);
  color: var(--cj-text); padding: 5px 10px; border-radius: 6px; cursor: pointer; font-size: 12px;
  white-space: nowrap;
  flex-shrink: 0;
}
.cj-topbar button:hover { border-color: var(--cj-accent); color: var(--cj-accent); }
.cj-topbar .btn-oscuro.active,
.cj-topbar .btn-contraste.active {
  border-color: var(--cj-accent);
  color: var(--cj-accent);
  background: rgba(37,99,235,.1);
}
@media (max-width: 1400px) {
  .cj-topbar .cj-hide-lg { display: none !important; }
}
@media (max-width: 1180px) {
  .cj-topbar .cj-hide-md { display: none !important; }
  .cj-topbar h1 { font-size: 14px; }
  .cj-caja-owner { max-width: 160px; }
}
@media (max-width: 900px) {
  .cj-topbar-actions { justify-content: flex-start; }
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
  overflow-y: auto;
  padding-right: 2px;
  padding-bottom: 96px;
  min-height: 0;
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
  background: var(--cj-surface); border: 2px solid var(--cj-border);
  border-radius: var(--cj-radius); padding: 12px 14px; cursor: pointer;
  transition: border-color .15s, background .15s;
}
.venta-card:hover          { border-color: var(--cj-accent); background: #eef4ff; }
.venta-card.selected       { border-color: var(--cj-accent); background: #e8f0ff; box-shadow: 0 0 0 1px rgba(37,99,235,.25); }
.venta-card.parcial        { border-left: 4px solid var(--cj-warn); }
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
.venta-card .vc-top        { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
.venta-card .vc-id         { font-weight: 700; font-size: 13px; }
.venta-card .vc-id-tech    { font-size: 10px; color: var(--cj-muted); }
.venta-card .vc-hora       { font-size: 11px; color: var(--cj-muted); }
.venta-card .vc-vendedor   { font-size: 12px; color: var(--cj-muted); margin-top: 3px; display: flex; align-items: center; gap: 6px; }
.dot { width: 8px; height: 8px; border-radius: 50%; display: inline-block; flex-shrink: 0; }
.venta-card .vc-total      { margin-top: 6px; display: flex; justify-content: space-between; align-items: baseline; }
.venta-card .vc-total .lbl { font-size: 11px; color: var(--cj-muted); }
.venta-card .vc-total .val { font-size: 17px; font-weight: 800; color: var(--cj-text); }
.venta-card .vc-saldo      { font-size: 11px; color: var(--cj-warn); font-weight: 600; }
.venta-card .vc-estado     { font-size: 10px; padding: 2px 6px; border-radius: 10px; background: #374151; color: var(--cj-muted); }
.venta-card .vc-estado.parcial { background: #78350f; color: #fbbf24; }
.reserva-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 10px;
  font-weight: 800;
  border-radius: 999px;
  padding: 3px 8px;
  margin-top: 8px;
}
.reserva-badge.otro { background: #7f1d1d; color: #fecaca; }
.reserva-badge.propia { background: #14532d; color: #86efac; }
.badge-count { background: var(--cj-danger); color: #fff; font-size: 11px; font-weight: 700; border-radius: 10px; padding: 1px 6px; }
.empty-list { color: var(--cj-muted); text-align: center; padding: 40px 0; font-size: 13px; }

#seccion-ingresos,
#seccion-ventas,
#seccion-pedidos {
  min-height: 0;
}

@media (max-height: 820px) {
  .turno-live-box { padding: 6px 8px; }
  .mov-list { max-height: 72px; }
  .scan-ticket-hint { display: none; }
}

.ingreso-lote-card {
  background: var(--cj-surface);
  border: 2px solid #334155;
  border-radius: var(--cj-radius);
  padding: 10px 12px;
  margin-bottom: 8px;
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
.cj-modal-box {
  background: var(--cj-surface); border: 1px solid var(--cj-border);
  border-radius: 14px; padding: 24px; width: min(480px, 95vw); max-height: 90vh; overflow-y: auto;
}
.cj-modal-box.modal-cobro-resumen-box { width: min(620px, 95vw); }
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
  margin-top: 10px;
  padding: 10px 12px;
  border: 1px solid var(--cj-border);
  border-radius: 8px;
  background: var(--cj-surface2);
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
  z-index: 40;
  max-height: 180px;
  overflow-y: auto;
  background: var(--cj-surface, #1e293b);
  border: 1px solid var(--cj-border);
  border-radius: 8px;
  box-shadow: 0 10px 24px rgba(0,0,0,.28);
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
      <button class="cj-hide-md" onclick="location.href='ingreso_lotes_historial'" style="background:#0f766e;border:2px solid #0f766e;color:#fff;font-weight:700;" title="Historial de lotes procesados con correcciones">Lotes</button>
<?php if (((int)($_SESSION['login']['rol'] ?? 0)) !== 5): ?>
      <button class="cj-hide-md" onclick="location.href='buzon_admin'">Buzón</button>
<?php endif; ?>
      <button id="btn-venta-directa" onclick="abrirVentaDirecta()" style="background:#16a34a;border:2px solid #16a34a;color:#fff;font-weight:800;font-size:13px;padding:5px 12px;" title="Nueva Venta Directa">Venta Directa</button>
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
          <button id="sec-ventas" class="sec-btn active" onclick="setSeccionPendientes('ventas')">Ventas <span id="sec-count-ventas" class="sec-count">0</span></button>
          <button id="sec-pedidos" class="sec-btn" onclick="setSeccionPendientes('pedidos')">
            &#127859; Pedidos
            <span id="badge-pedidos-prep" class="sec-count">0</span>
          </button>
        </span>
        <span style="font-size:10px;color:var(--cj-muted);">Auto 8s</span>
        <button onclick="cargarPendientes()">&#8635; Actualizar</button>
      </div>
      <div class="scan-ticket-row">
        <input id="scan-ticket" type="text" placeholder="Escanear lote / ticket" onkeydown="onScanTicketKeydown(event)" autocomplete="off" />
        <button type="button" onclick="buscarPorScanInput()">Buscar</button>
        <button type="button" onclick="reimprimirDesdeScanInput()"><i class="fas fa-print"></i> Reimprimir</button>
          <button type="button" onclick="abrirUltimasVentasCobradas()">Ultimas cobradas</button>
      </div>
        <div class="scan-ticket-hint">Lector USB: escaneá el código y Enter. Para lotes acepta LOTE-123 o 123. Para pedidos de cocina escaneá el código de barras del ticket (ej: PABCD1234). Para ventas podés usar el código del ticket o el número de venta.</div>
      <button onclick="abrirVentaDirecta()" style="width:100%;margin:8px 0 4px;background:#16a34a;border:2px solid #16a34a;color:#fff;font-size:15px;font-weight:800;padding:11px;border-radius:8px;cursor:pointer;">&#9889; Nueva Venta Directa</button>
      <button onclick="abrirModalPedidoPreparacion()" style="width:100%;margin:0 0 4px;background:#ea580c;border:2px solid #ea580c;color:#fff;font-size:14px;font-weight:800;padding:10px;border-radius:8px;cursor:pointer;">&#127859; Pedido a Preparaci&oacute;n</button>
      <div class="ventas-list-wrap">
        <div id="seccion-ingresos" style="display:none;">
          <div class="panel-title" style="margin-top:4px;margin-bottom:6px;display:flex;align-items:center;justify-content:space-between;">
            <span>Lotes de ingreso pendientes</span>
            <button class="btn-nuevo-lote-manual" onclick="abrirModalNuevoLoteCajero()">+ Nuevo manual</button>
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
        <div id="seccion-ventas">
          <div class="panel-title" style="margin-top:4px;margin-bottom:6px;">
            <span>Ventas pendientes</span>
          </div>
          <div id="lista-ventas"></div>
        </div>
        <div id="seccion-pedidos" style="display:none;">
          <div class="panel-title" style="margin-top:4px;margin-bottom:6px;">
            <span>Pedidos a preparación</span>
            <button type="button" class="btn-nuevo-lote-manual" onclick="abrirModalPedidoPreparacion()" style="margin-left:8px;">+ Nuevo pedido</button>
          </div>
          <div id="lista-pedidos-prep"></div>
          <div class="panel-title" style="margin-top:14px;margin-bottom:6px;">
            <span>Pedidos cancelados</span>
            <span id="badge-pedidos-cancelados" class="sec-count" style="background:#7f1d1d;">0</span>
          </div>
          <div id="lista-pedidos-cancelados"></div>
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
        <option value="cobro_cta_cte">Cobro cuenta corriente</option>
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

    <div class="cj-form-row">
      <label>Monto ($)</label>
      <input type="number" id="inp-mov-monto" min="0.01" step="0.01" placeholder="0.00" />
      <div id="div-mov-recomendado" style="display:none;margin-top:6px;font-size:12px;color:#666;">
        <small>💡 Sugerencia: <strong id="monto-recomendado">$0</strong> <a href="#" onclick="copiarMontoRecomendado(event)" style="color:#0066cc;text-decoration:none;cursor:pointer;">usar</a></small>
      </div>
    </div>
    <div class="cj-form-row">
      <label>Método de pago</label>
      <select id="inp-mov-metodo"></select>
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
let timerBusquedaCtaCte = null;
let lotesIngresoPendientes = [];
let seccionPendientesActiva = 'ventas';
let clientesBusquedaAsignador = [];
let clienteAsignadorSeleccionado = null;
let timerBusquedaClienteVenta = null;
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
  if (countIngresos) countIngresos.textContent = String(ingresos);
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
  configurarModalResumenCobro();
  cargarTemaVisual();
    await Promise.all([cargarMetodosPago(), cargarEstadoTurno(), cargarPendientes()]);
    setSeccionPendientes('ventas');
    instalarFocoScanner();
    setInterval(cargarPendientes, INTERVALO_PENDIENTES_MS);
  setInterval(cargarEstadoTurno, 10000);
}

function obtenerInputScanner() {
  return document.getElementById('scan-ticket');
}

function puedeTomarFocoScanner() {
  const active = document.activeElement;
  if (document.querySelector('.swal2-container.swal2-shown')) return false;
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
    if (target.closest('.swal2-container')) return;
    if (target.closest('input, textarea, select')) return;
    programarFocoScanner(80, true);
  });
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) programarFocoScanner(120, true);
  });
}

function setSeccionPendientes(seccion) {
  const validos = ['ingresos', 'ventas', 'pedidos'];
  seccionPendientesActiva = validos.includes(seccion) ? seccion : 'ventas';
  const secIng = document.getElementById('seccion-ingresos');
  const secVen = document.getElementById('seccion-ventas');
  const secPed = document.getElementById('seccion-pedidos');
  const btnIng = document.getElementById('sec-ingresos');
  const btnVen = document.getElementById('sec-ventas');
  const btnPed = document.getElementById('sec-pedidos');
  if (secIng) secIng.style.display = seccionPendientesActiva === 'ingresos' ? '' : 'none';
  if (secVen) secVen.style.display = seccionPendientesActiva === 'ventas'   ? '' : 'none';
  if (secPed) secPed.style.display = seccionPendientesActiva === 'pedidos'  ? '' : 'none';
  if (btnIng) btnIng.classList.toggle('active', seccionPendientesActiva === 'ingresos');
  if (btnVen) btnVen.classList.toggle('active', seccionPendientesActiva === 'ventas');
  if (btnPed) btnPed.classList.toggle('active', seccionPendientesActiva === 'pedidos');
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
  if (!el) return;

  const count = pedidosCanceladosCajero.length;
  if (badge) badge.textContent = String(count);

  if (count === 0) {
    el.innerHTML = '<div class="empty-list" style="opacity:.75;"><i class="fas fa-ban"></i><br>Sin pedidos cancelados recientes</div>';
    return;
  }

  el.innerHTML = pedidosCanceladosCajero.map(p => {
    const items = (p.detalle || []).slice(0, 2).map(i =>
      `<div style="font-size:12px;color:#94a3b8;padding:2px 0;">• ${escapeHtmlTicket(i.nombre)}</div>`
    ).join('');
    return `<div class="venta-card" style="border-left:4px solid #7f1d1d;margin-bottom:8px;opacity:.9;">
      <div class="vc-top">
        <span class="vc-id" style="color:#fecaca;">${escapeHtmlTicket(p.codPedido)}</span>
        <span class="vc-hora" style="font-size:11px;color:#fca5a5;">Cancelado</span>
      </div>
      <div style="font-size:12px;color:#94a3b8;margin-top:3px;">${escapeHtmlTicket(p.nombreCliente)}</div>
      ${items}
      <div class="vc-total" style="margin-top:6px;">
        <span class="lbl">Total</span>
        <span class="val">$${fmt(p.total)}</span>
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
    const tipoPrecio = String(p.tipoPrecio || 'minorista').toLowerCase() === 'mayorista' ? 'Mayorista' : 'Minorista';
    const tipoColor  = tipoPrecio === 'Mayorista' ? '#fdba74' : '#cbd5e1';
    const items = (p.detalle || []).map(i =>
      `<div style="font-size:12px;color:#94a3b8;padding:2px 0;">• ${escapeHtmlTicket(i.nombre)}: <strong>${fmtCantStock(i.cantidad)} ${_ppEtiquetaUnidadItem(i)}</strong></div>`
    ).join('');
    const obs = p.observaciones
      ? `<div style="font-size:11px;color:#64748b;font-style:italic;margin-top:4px;">${escapeHtmlTicket(p.observaciones)}</div>`
      : '';
    const clickAttr = (!cobrable || bloqueado) ? '' : ` onclick="cargarPedidoEnCajero(${p.idPedidoPrep})"`;
    const cursorStyle = cobrable && !bloqueado ? 'cursor:pointer;' : 'cursor:default;opacity:.92;';
    const avisoEstado = !cobrable
      ? `<div style="font-size:11px;color:${metaEstado.borde};margin-top:6px;"><i class="fas fa-hourglass-half" style="margin-right:4px;"></i>En cocina — todavía no está listo para cobrar</div>`
      : '';
    const diaLbl = _ppEtiquetaDiaPedido(p);
    const diaColor = parseInt(p.es_programado || 0, 10) === 1 ? '#fbbf24' : '#94a3b8';
    return `<div class="venta-card${bloqueado ? ' bloqueado' : ''}" style="border-left:4px solid ${metaEstado.borde};margin-bottom:8px;${cursorStyle}"${clickAttr}>
      <div class="vc-top">
        <span class="vc-id">🥩 ${escapeHtmlTicket(p.codPedido)}</span>
        <span class="vc-hora" style="font-size:11px;color:${metaEstado.borde};">${escapeHtmlTicket(metaEstado.etiqueta)}</span>
      </div>
      <div style="font-size:12px;color:#94a3b8;margin-top:3px;">
        <i class="fas fa-user" style="margin-right:4px;"></i>${escapeHtmlTicket(p.nombreCliente)}
      </div>
      <div style="font-size:11px;color:${diaColor};margin-top:2px;font-weight:700;">
        <i class="fas fa-calendar-day" style="margin-right:4px;"></i>${escapeHtmlTicket(diaLbl)}
      </div>
      ${(() => {
        const partes = [];
        const horaTs = (ts) => {
          const s = String(ts || '');
          return s.length >= 16 ? s.substring(11, 16) : '';
        };
        if (p.fechaInicioPrep) {
          const h = horaTs(p.fechaInicioPrep);
          if (h) partes.push('Inicio ' + h);
        }
        if (p.fechaPreparado) {
          const h = horaTs(p.fechaPreparado);
          if (h) partes.push('Listo ' + h);
        }
        if (!partes.length) return '';
        return `<div style="font-size:11px;color:#94a3b8;margin-top:2px;"><i class="fas fa-clock" style="margin-right:4px;"></i>${escapeHtmlTicket(partes.join(' · '))}</div>`;
      })()}
      <div style="font-size:11px;color:${tipoColor};margin-top:2px;">
        <i class="fas fa-tags" style="margin-right:4px;"></i>${tipoPrecio}
      </div>
      ${items}
      ${obs}
      <div class="vc-total" style="margin-top:6px;">
        <span class="lbl">${escapeHtmlTicket(metaEstado.totalLbl)}</span>
        <span class="val">$${fmt(p.total)}</span>
      </div>
      ${avisoEstado}
      ${cobrable ? renderReservaBadge(p, bloqueado ? '' : 'Listo para pasar a caja') : ''}
      ${cobrable && reservaTomadaPorMi(p) ? `<button onclick="event.stopPropagation();liberarPedido(${p.idPedidoPrep})" style="margin-top:5px;width:100%;background:#1e3a5f;border:1px solid #2563eb;color:#93c5fd;border-radius:6px;padding:4px 8px;font-size:11px;cursor:pointer;">&#8617; Liberar reserva (tomado por vos)</button>` : ''}
      ${esPedidoPrepEditable(p) ? `<button onclick="event.stopPropagation();editarPedidoPreparacion(${p.idPedidoPrep})" style="margin-top:7px;width:100%;background:#1e3a5f;border:1px solid #2563eb;color:#bfdbfe;border-radius:6px;padding:4px 8px;font-size:11px;cursor:pointer;">&#9998; Editar pedido</button>` : ''}
      ${CAJERO_ACTUAL.rol !== 5 ? `<button onclick="event.stopPropagation();cancelarPedidoPendiente(${p.idPedidoPrep})" style="margin-top:7px;width:100%;background:#3f1d1d;border:1px solid #7f1d1d;color:#fecaca;border-radius:6px;padding:4px 8px;font-size:11px;cursor:pointer;">&#10005; Cancelar pedido</button>` : ''}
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
    return `<div class="mov-item">
      <div class="mi-left">${sobre}${tipo}<span class="mov-badge ${estado}">${estado}</span>${controlTxt}</div>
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
  clienteCtaCteSeleccionado = null;
  document.getElementById('inp-ctacte-buscar').value = '';
  document.getElementById('ctacte-lista-clientes').style.display = 'none';
  document.getElementById('ctacte-cliente-seleccionado').style.display = 'none';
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
  const divRecomendado = document.getElementById('div-mov-recomendado');
  const seccionCtaCte = document.getElementById('div-cta-cte-seccion');
  const divRefRow = document.getElementById('div-mov-referencia-row');
  const efectivo = metodosPago.find(m => String(m.codigo || '').toLowerCase() === 'efectivo');

  // Ocultar / mostrar sección cta cte
  seccionCtaCte.style.display = tipo === 'cobro_cta_cte' ? 'block' : 'none';
  divRefRow.style.display = tipo === 'cobro_cta_cte' ? 'none' : 'block';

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
  } else if (tipo === 'cobro_cta_cte') {
    selMetodo.disabled = false;
    divRecomendado.style.display = 'none';
    ref.placeholder = '';
  } else {
    selMetodo.disabled = false;
    ref.placeholder = 'Referencia opcional';
    divRecomendado.style.display = 'none';
  }
}

function copiarMontoRecomendado(e) {
  e.preventDefault();
  const montoText = document.getElementById('monto-recomendado').textContent || '$0';
  const montoValue = parseFloat(montoText.replace('$', '').replace(',', '.')) || 0;
  document.getElementById('inp-mov-monto').value = montoValue.toFixed(2);
}

async function registrarMovimientoCaja() {
  if (!turnoActual) return;
  const tipo = document.getElementById('inp-mov-tipo').value;
  const tipoApi = tipo === 'gasto' ? 'egreso' : tipo;
  const monto = parseFloat(document.getElementById('inp-mov-monto').value) || 0;
  const idMetodo = parseInt(document.getElementById('inp-mov-metodo').value) || 0;
  const referencia = document.getElementById('inp-mov-referencia').value.trim();
  const descripcion = document.getElementById('inp-mov-descripcion').value.trim();

  // ── Cobro cuenta corriente ──────────────────────────────
  if (tipo === 'cobro_cta_cte') {
    await registrarCobroCtaCte(monto, idMetodo, descripcion);
    return;
  }

  if (monto <= 0) {
    swalCj({ icon: 'warning', title: 'Ingresá un monto válido' });
    return;
  }
  const res = await api('movimiento_caja_crear', {
    id_turno_caja: turnoActual.id_turno_caja,
    id_cajero: CAJERO_ACTUAL.id,
    tipo: tipoApi,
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
  lista.style.display = 'none';
  // Fetch fresh data
  api('buscar_clientes', { query: String(idCliente), limit: 1 }).then(res => {
    const clientes = (res.success && Array.isArray(res.data)) ? res.data : [];
    const c = clientes.find(x => parseInt(x.idCliente) === parseInt(idCliente));
    if (!c) return;
    clienteCtaCteSeleccionado = c;
    const saldo = parseFloat(c.saldoCtaCte || 0);
    const saldoColor = saldo > 0 ? '#f87171' : 'var(--cj-success)';
    const saldoTxt = saldo > 0 ? `Debe $${fmt(saldo)}` : `A favor $${fmt(Math.abs(saldo))}`;
    const box = document.getElementById('ctacte-cliente-seleccionado');
    box.style.display = 'block';
    box.innerHTML = `
      <div style="display:flex;justify-content:space-between;align-items:center;">
        <div>
          <strong>${escapeHtmlTicket(String(c.nombre || 'Cliente'))}</strong>
          <span style="font-size:11px;color:var(--cj-muted);margin-left:6px;">ID #${idCliente}</span>
        </div>
        <div style="color:${saldoColor};font-weight:700;">${saldoTxt}</div>
      </div>`;
    document.getElementById('inp-ctacte-buscar').value = String(c.nombre || '');
    if (saldo > 0) {
      document.getElementById('inp-mov-monto').value = saldo.toFixed(2);
    }
  });
}

async function registrarCobroCtaCte(monto, idMetodo, descripcion) {
  if (!clienteCtaCteSeleccionado) {
    swalCj({ icon: 'warning', title: 'Seleccioná un cliente con cuenta corriente' });
    return;
  }
  if (monto <= 0) {
    swalCj({ icon: 'warning', title: 'Ingresá un monto válido' });
    return;
  }
  const res = await api('cobro_cta_cte_cajero', {
    id_turno_caja: turnoActual.id_turno_caja,
    id_cajero: CAJERO_ACTUAL.id,
    id_cliente: parseInt(clienteCtaCteSeleccionado.idCliente),
    id_metodo_pago: idMetodo,
    monto,
    descripcion
  }, 'POST');
  if (!res.success) {
    swalCj({ icon: 'error', title: res.error || 'No se pudo registrar el cobro' });
    return;
  }
  cerrarModalMovimiento();
  const d = res.data || {};
  const imprimir = await swalCj({
    icon: 'success',
    title: 'Cobro registrado',
    text: `$${fmt(d.monto || monto)} cobrado. Saldo anterior: $${fmt(d.saldo_anterior || 0)} → Nuevo: $${fmt(d.saldo_nuevo || 0)}`,
    showCancelButton: true,
    confirmButtonText: 'Imprimir ticket 80mm',
    cancelButtonText: 'Cerrar'
  });
  await cargarEstadoTurno();
  if (imprimir.isConfirmed) {
    imprimirTicketPagoCtaCte(d);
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
   NUEVO LOTE MANUAL — cajero
   ═══════════════════════════════════════════════════════ */
let _nlFilas = [];
let _nlProductoSeleccionado = null;  // { idProducto, nombre, precioCosto }

function abrirModalNuevoLoteCajero() {
  _nlFilas = [];
  _nlProductoSeleccionado = null;
  _nlRenderFilas();
  const titulo = document.getElementById('nlTitulo');
  const subtitulo = document.getElementById('nlSubtitulo');
  const boton = document.getElementById('nlBtnCrear');
  if (titulo) titulo.textContent = '➕ Nuevo lote manual';
  if (subtitulo) subtitulo.textContent = 'Buscá un producto o escribí el nombre libre. El lote quedará pendiente para procesar al depósito.';
  if (boton) boton.textContent = 'Crear lote';
  document.getElementById('nlBuscarProd').value = '';
  document.getElementById('nlDropdown').style.display = 'none';
  document.getElementById('nlPeso').value    = '';
  document.getElementById('nlPrecio').value  = '';
  document.getElementById('modalNuevoLote').classList.add('open');
  setTimeout(() => document.getElementById('nlBuscarProd').focus(), 80);
}

async function cerrarModalNuevoLoteCajero() {
  document.getElementById('modalNuevoLote').classList.remove('open');
  document.getElementById('nlDropdown').style.display = 'none';
}

async function editarLoteIngreso(idLote) {
  idLote = parseInt(idLote || 0, 10) || 0;
  if (!idLote) return;

  const loteCard = lotesIngresoPendientes.find(function (item) {
    return (parseInt(item.idLote || item.id_lote || 0, 10) || 0) === idLote;
  }) || null;
  if (loteCard && reservaTomadaPorOtro(loteCard)) {
    await swalCj({ icon: 'warning', title: 'Lote tomado', text: `Ese lote ya lo está procesando ${loteCard.reservado_por_cajero_nombre || 'otro cajero'}.` });
    await cargarLotesIngresoPendientes();
    return;
  }

  const detalleData = await obtenerDetalleLoteIngreso(idLote);
  if (!detalleData || !detalleData.lote) {
    await swalCj({ icon: 'error', title: 'No se pudo cargar el lote' });
    return;
  }

  const modal = await swalCj({
    title: `Editar lote #${idLote}`,
    html: `
      <div style="text-align:left;display:flex;flex-direction:column;gap:8px;">
        <div style="font-size:12px;color:#93c5fd;line-height:1.45;">
          Corregí <strong>Kg stock</strong> (agua / merma) sin cambiar el peso de balanza. Eliminá duplicados con ✕.
          Al guardar queda pendiente para procesar.
        </div>
        <div id="swal-edit-lote-preview"></div>
      </div>
    `,
    showCancelButton: true,
    confirmButtonText: 'Guardar correcciones',
    cancelButtonText: 'Cancelar',
    focusConfirm: false,
    width: Math.min(920, window.innerWidth - 24),
    didOpen: () => {
      const preview = document.getElementById('swal-edit-lote-preview');

      function recalcularTotalesCorreccion() {
        let cantTotal = 0;
        let costoTotal = 0;
        document.querySelectorAll('.swal-corr-kg').forEach(function (input) {
          const kg = parseFloat(String(input.value || '0').replace(',', '.')) || 0;
          const precio = parseFloat(input.getAttribute('data-precio-costo') || 0) || 0;
          const subtotal = kg * precio;
          cantTotal += kg;
          costoTotal += subtotal;
          const fila = input.closest('tr');
          const celdaSub = fila ? fila.querySelector('.swal-corr-subtotal') : null;
          if (celdaSub) celdaSub.textContent = '$' + fmt(subtotal);
          const orig = parseFloat(input.getAttribute('data-cantidad-orig') || 0) || 0;
          input.style.borderColor = Math.abs(kg - orig) >= 0.001 ? '#f59e0b' : '#475569';
        });
        const elCant = document.getElementById('swal-lote-cant-total');
        const elCosto = document.getElementById('swal-lote-total-costo');
        if (elCant) elCant.textContent = fmtCantStock(cantTotal);
        if (elCosto) elCosto.textContent = '$' + fmt(costoTotal);
      }

      async function refrescarPreview() {
        if (!preview) return;
        preview.innerHTML = '<div style="font-size:12px;color:#94a3b8;">Cargando lote...</div>';
        const detalleActual = await obtenerDetalleLoteIngreso(idLote);
        const detalleFinal = detalleActual || detalleData || {};
        preview.innerHTML = construirDetalleLoteIngresoHtml(detalleFinal, { mostrarOrigen: true, editableCorreccion: true });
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
            const filasRestantes = document.querySelectorAll('#swal-edit-lote-preview tr[data-id-item]').length;
            if (filasRestantes <= 1) {
              btn.title = 'No se puede dejar el lote sin ítems';
              btn.style.opacity = '0.45';
              return;
            }
            const fila = btn.closest('tr');
            const nombre = fila ? String(fila.children[1]?.textContent || 'línea').trim() : 'línea';
            if (!window.confirm('¿Eliminar la línea "' + nombre + '" del lote?\n(Sirve para sacar duplicados)')) {
              return;
            }
            btn.disabled = true;
            const quitar = await api('ingreso_lote_quitar_item', { idLote, idItem }, 'POST');
            if (!quitar || !quitar.success) {
              btn.disabled = false;
              window.alert(quitar?.error || quitar?.data?.mensaje || 'No se pudo eliminar la línea');
              return;
            }
            await refrescarPreview();
            await cargarLotesIngresoPendientes();
          });
        });
        recalcularTotalesCorreccion();
      }

      refrescarPreview();
    },
    preConfirm: () => {
      const correcciones = [];
      const inputsCorr = document.querySelectorAll('.swal-corr-kg');
      if (!inputsCorr.length) {
        Swal.showValidationMessage('El lote no tiene ítems.');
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
        Swal.showValidationMessage('No hay ítems para guardar');
        return false;
      }
      return { correcciones };
    }
  });

  if (!modal.isConfirmed || !modal.value) {
    programarFocoScanner(120, true);
    return;
  }

  const res = await api('ingreso_lote_guardar_correcciones', {
    idLote,
    correcciones: modal.value.correcciones || [],
  }, 'POST');

  if (!res.success) {
    await swalCj({ icon: 'error', title: res.error || 'No se pudieron guardar las correcciones' });
    return;
  }

  await swalCj({
    icon: 'success',
    title: 'Correcciones guardadas',
    text: 'El peso de balanza se mantiene. Al procesar entrará el kg stock corregido.',
    timer: 1800,
    showConfirmButton: false,
  });
  await cargarLotesIngresoPendientes();
  programarFocoScanner(120, true);
}

async function _nlBuscarProductos(q) {
  const dd = document.getElementById('nlDropdown');
  dd.innerHTML = '<div style="padding:8px 12px;font-size:12px;color:#94a3b8;">Buscando...</div>';
  dd.style.display = 'block';
  try {
    const res = await api('buscar_productos', { query: q, limit: 30 });
    const lista = res.success ? (Array.isArray(res.data) ? res.data : []) : [];
    if (!lista.length) {
      // Permitir nombre libre
      dd.innerHTML = '<div style="padding:8px 12px;font-size:12px;color:#475569;cursor:pointer;border-bottom:1px solid #f1f5f9;" onclick="_nlUsarNombreLibre()" id="nlOpcionLibre">' +
        '✏️ Usar "<strong>' + q.replace(/</g,'&lt;') + '</strong>" como nombre libre</div>';
      return;
    }
    dd.innerHTML = '<div style="padding:8px 12px;font-size:12px;color:#475569;cursor:pointer;border-bottom:1px solid #f1f5f9;" onclick="_nlUsarNombreLibre()" id="nlOpcionLibre">' +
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
  } catch(e) {
    dd.innerHTML = '<div style="padding:8px 12px;font-size:12px;color:#ef4444;">Error al buscar productos</div>';
  }
}

function _nlSeleccionarProducto(idProducto, nombre, precioCosto) {
  _nlProductoSeleccionado = { idProducto, nombre, precioCosto };
  document.getElementById('nlBuscarProd').value = nombre;
  document.getElementById('nlDropdown').style.display = 'none';
  if (precioCosto > 0) document.getElementById('nlPrecio').value = precioCosto.toFixed(2);
  document.getElementById('nlPeso').focus();
}

function _nlUsarNombreLibre() {
  const q = document.getElementById('nlBuscarProd').value.trim();
  if (!q) return;
  _nlProductoSeleccionado = { idProducto: 0, nombre: q, precioCosto: 0 };
  document.getElementById('nlDropdown').style.display = 'none';
  document.getElementById('nlPeso').focus();
}

function _nlAgregar() {
  const nombre = (_nlProductoSeleccionado?.nombre || document.getElementById('nlBuscarProd').value).trim();
  const idProducto = _nlProductoSeleccionado?.idProducto || 0;
  const peso   = parseFloat(document.getElementById('nlPeso').value) || 0;
  const precio = parseFloat(document.getElementById('nlPrecio').value) || 0;
  if (!nombre) { swalCj({ icon:'warning', title:'Buscá o escribí un artículo', timer:1400, showConfirmButton:false }); return; }
  if (peso <= 0) { swalCj({ icon:'warning', title:'Ingresá un peso / cantidad mayor a 0', timer:1400, showConfirmButton:false }); return; }
  _nlFilas.push({ idProducto, nombre, peso, precio });
  _nlRenderFilas();
  _nlProductoSeleccionado = null;
  document.getElementById('nlBuscarProd').value = '';
  document.getElementById('nlDropdown').style.display = 'none';
  document.getElementById('nlPeso').value    = '';
  document.getElementById('nlPrecio').value  = '';
  document.getElementById('nlBuscarProd').focus();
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
        return '<div class="nl-item-row">' +
          '<input type="text" value="' + f.nombre.replace(/"/g,'&quot;') + '" oninput="_nlFilas['+i+'].nombre=this.value" style="font-size:13px;" />' +
          '<input type="number" value="' + f.peso + '" step="0.001" min="0.001" oninput="_nlFilas['+i+'].peso=parseFloat(this.value)||0;_nlRenderTotal()" style="font-size:13px;" />' +
          '<input type="number" value="' + (f.precio||'') + '" step="0.01" min="0" placeholder="$" oninput="_nlFilas['+i+'].precio=parseFloat(this.value)||0;_nlRenderTotal()" style="font-size:13px;" />' +
          '<button class="nl-item-del" onclick="_nlEliminar('+i+')" title="Eliminar">✕</button>' +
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
  lbl.textContent = _nlFilas.length
    ? _nlFilas.length + ' artículo(s) · ' + totalKg.toFixed(3).replace('.',',') + ' KG · Costo $' + totalCosto.toFixed(2).replace('.',',')
    : '';
  document.getElementById('nlBtnCrear').disabled = _nlFilas.length === 0;
}

async function _nlCrearLote() {
  if (!_nlFilas.length) return;
  document.getElementById('nlBtnCrear').disabled = true;

  try {
    const dAbrir = await api('ingreso_lote_abrir', {
      pc_id:          String(CAJERO_ACTUAL.nombre || 'cajero'),
      fuente_sistema: 'manual',
      idUsuario:      CAJERO_ACTUAL.id || 1,
    }, 'POST');
    if (!dAbrir || !dAbrir.success) {
      await swalCj({ icon:'error', title: 'No se pudo crear el lote', text: dAbrir?.error || '' });
      document.getElementById('nlBtnCrear').disabled = false;
      return;
    }
    const idLote = parseInt(dAbrir.data?.lote?.idLote || dAbrir.data?.idLote || dAbrir.data?.id_lote || 0) || 0;
    if (!idLote) {
      await swalCj({ icon:'error', title: 'Error al crear lote', text: 'No se obtuvo un ID válido. Respuesta: ' + JSON.stringify(dAbrir.data).slice(0,120) });
      document.getElementById('nlBtnCrear').disabled = false;
      return;
    }

    for (const fila of _nlFilas) {
      await api('ingreso_lote_agregar_item', {
        idLote,
        idProducto:     fila.idProducto || 0,
        nombreProducto: fila.nombre,
        codigoProducto: '',
        cantidad:       parseFloat(fila.peso),
        precioCosto:    parseFloat(fila.precio) || 0,
      }, 'POST');
    }

    const dCerrar = await api('ingreso_lote_cerrar', { idLote }, 'POST');
    if (!dCerrar || !dCerrar.success) {
      await swalCj({ icon:'warning', title: 'Lote creado pero no se pudo cerrar', text: 'Intentá cerrarlo y procesarlo manualmente.' });
      cerrarModalNuevoLoteCajero();
      await cargarLotesIngresoPendientes();
      return;
    }

    // Lote creado y cerrado → pasar directo al modal de procesamiento
    cerrarModalNuevoLoteCajero();
    await procesarLoteIngreso(idLote);
  } catch(e) {
    await swalCj({ icon:'error', title: 'Error: ' + e.message });
    document.getElementById('nlBtnCrear').disabled = false;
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
    const cantItems = parseInt(lote.cantItems || lote.cant_items || 0, 10) || 0;
    const kgBalanza = parseFloat(lote.cantidadBalanza || lote.cantidad_balanza || lote.cantidadTotal || 0) || 0;
    const kgStock = parseFloat(lote.cantidadStock || lote.cantidad_stock || kgBalanza) || 0;
    const itemsCorr = parseInt(lote.itemsConCorreccion || lote.items_con_correccion || 0, 10) || 0;
    const hayCorr = itemsCorr > 0 || Math.abs(kgStock - kgBalanza) >= 0.001;
    const proveedor = String(lote.nombreProveedor || lote.nombre_proveedor || '').trim() || ('Prov #' + (lote.idProveedor || '-'));
    const deposito = String(lote.nombreUbicacion || lote.nombre_ubicacion || '').trim() || ('Dep #' + (lote.idUbicacion || '-'));
    const fuente = String(lote.fuente_sistema || 'manual');
    const fecha = String(lote.fechaProcesado || lote.fecha_procesado || lote.fechaCierre || '').trim();
    const fechaTxt = fecha.length >= 16 ? fecha.substring(0, 16).replace('T', ' ') : (fecha || '--');
    const mermaTxt = hayCorr
      ? `<div class="il-row"><span>Corrección</span><strong style="color:#fbbf24;">${itemsCorr} ítem${itemsCorr === 1 ? '' : 's'} · bal ${fmtCantStock(kgBalanza)} → stock ${fmtCantStock(kgStock)}</strong></div>`
      : `<div class="il-row"><span>Kg stock</span><strong>${fmtCantStock(kgStock)}</strong></div>`;

    return `<div class="ingreso-lote-card" style="${hayCorr ? 'border-color:#b45309;' : 'opacity:.92;'}">
      <div class="il-top">
        <div class="il-id">Lote #${idLote}${hayCorr ? ' <span style="font-size:10px;color:#fbbf24;font-weight:700;">CORREGIDO</span>' : ''}</div>
        <div class="il-meta">${escapeHtmlTicket(fechaTxt)}</div>
      </div>
      <div class="il-row"><span>Proveedor</span><strong>${escapeHtmlTicket(proveedor)}</strong></div>
      <div class="il-row"><span>Depósito</span><strong>${escapeHtmlTicket(deposito)}</strong></div>
      <div class="il-row"><span>Fuente / ítems</span><strong>${escapeHtmlTicket(fuente)} · ${cantItems}</strong></div>
      ${mermaTxt}
      <div class="ingreso-lote-actions">
        <button class="il-btn detalle" onclick="verDetalleLoteIngresoHistorial(${idLote})">Ver detalle / correcciones</button>
      </div>
    </div>`;
  }).join('');
}

async function verDetalleLoteIngresoHistorial(idLote) {
  if (!idLote) return;
  let detalle = await obtenerDetalleLoteIngreso(idLote);
  if (!detalle) {
    await swalCj({ icon: 'error', title: 'No se pudo cargar el detalle del lote' });
    return;
  }
  const idProvLote = parseInt((detalle.lote && detalle.lote.idProveedor) || 0, 10) || 0;
  if (idProvLote > 0) {
    const detalleConCosto = await obtenerDetalleLoteIngreso(idLote, idProvLote);
    if (detalleConCosto) detalle = detalleConCosto;
  }

  const lote = detalle.lote || {};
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
  const proveedorNombre = String((histCard && (histCard.nombreProveedor || histCard.nombre_proveedor)) || '').trim();
  const depositoNombre = String((histCard && (histCard.nombreUbicacion || histCard.nombre_ubicacion)) || '').trim();

  const extra = `
    <div style="text-align:left;font-size:12px;color:#94a3b8;margin-bottom:8px;line-height:1.45;">
      Estado: <strong style="color:#86efac;">procesado</strong>
      ${lote.fechaProcesado ? ` · ${escapeHtmlTicket(String(lote.fechaProcesado))}` : ''}
      ${proveedorNombre ? `<br>Proveedor: <strong style="color:#e2e8f0;">${escapeHtmlTicket(proveedorNombre)}</strong>` : (lote.idProveedor ? ` · Prov #${parseInt(lote.idProveedor, 10) || 0}` : '')}
      ${depositoNombre ? `<br>Depósito: <strong style="color:#e2e8f0;">${escapeHtmlTicket(depositoNombre)}</strong>` : (lote.idUbicacion ? ` · Dep #${parseInt(lote.idUbicacion, 10) || 0}` : '')}
      ${hayCorr ? '<br><strong style="color:#fbbf24;">Incluye corrección de kg (balanza → stock)</strong>' : ''}
      ${lote.observacion ? `<br>Obs: ${escapeHtmlTicket(lote.observacion)}` : ''}
    </div>
  `;

  await swalCj({
    title: `Historial lote #${idLote}`,
    html: extra + construirDetalleLoteIngresoHtml(detalle, { mostrarOrigen: true }),
    width: 980,
    confirmButtonText: 'Cerrar'
  });
  programarFocoScanner(120, true);
}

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
    const cantItems = parseInt(lote.cantItems || lote.cant_items || 0) || 0;
    const cantidadTotal = parseFloat(lote.cantidadTotal || lote.cantidad_total || 0) || 0;
    const fuente = String(lote.fuente_sistema || 'manual');
    const pc = String(lote.pc_id || '-');
    const fecha = String(lote.fechaCierre || lote.fecha_cierre || '').trim();
    const hora = fecha.length >= 16 ? fecha.substring(11, 16) : '--:--';

    return `<div class="ingreso-lote-card${bloqueado ? ' bloqueado' : ''}">
      <div class="il-top">
        <div class="il-id">Lote #${idLote}</div>
        <div class="il-meta">${hora}</div>
      </div>
      <div class="il-row"><span>PC / fuente</span><strong>${pc} · ${fuente}</strong></div>
      <div class="il-row"><span>Items</span><strong>${cantItems}</strong></div>
      <div class="il-row"><span>Cantidad total</span><strong>${fmtCantStock(cantidadTotal)}</strong></div>
      ${renderReservaBadge(lote)}
      <div class="ingreso-lote-actions">
        <button class="il-btn detalle" onclick="verDetalleLoteIngreso(${idLote})">Ver detalle</button>
        <button class="il-btn detalle" onclick="editarLoteIngreso(${idLote})" ${bloqueado ? 'disabled' : ''}>Editar lote</button>
        <button class="il-btn" onclick="procesarLoteIngreso(${idLote})" ${bloqueado ? 'disabled' : ''}>Procesar lote</button>
        ${CAJERO_ACTUAL.rol !== 5 ? `<button class="il-btn il-btn-elim" title="Eliminar lote huérfano" onclick="eliminarLoteHuerfano(${idLote})">✕</button>` : ''}
      </div>
    </div>`;
  }).join('');
  actualizarResumenPendientes();
}

async function verDetalleLoteIngreso(idLote) {
  if (!idLote) return;
  const detalle = await obtenerDetalleLoteIngreso(idLote);
  if (!detalle) {
    await swalCj({ icon: 'error', title: 'No se pudo cargar el detalle del lote' });
    return;
  }

  await swalCj({
    title: `Detalle lote #${idLote}`,
    html: construirDetalleLoteIngresoHtml(detalle),
    width: 980,
    confirmButtonText: 'Cerrar'
  });
  programarFocoScanner(120, true);
}

async function eliminarLoteHuerfano(idLote) {
  if (!idLote || CAJERO_ACTUAL.rol === 5) return;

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

function extraerIdLoteDesdeScan(raw) {
  const codigo = normalizarCodigoScan(raw);
  const match = codigo.match(/^LOTE[-\s]?(\d+)$/i);
  if (match) return parseInt(match[1], 10) || 0;
  if (/^\d+$/.test(codigo)) return parseInt(codigo, 10) || 0;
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
  const codigo = normalizarCodigoVentaScan(raw).replace(/[^A-Z0-9]/g, '');
  if (!codigo) return '';
  const desdeVenta = codigo.match(/^PED([A-Z]{4}\d{4})/);
  if (desdeVenta) return 'P' + desdeVenta[1];
  if (/^P[A-Z]{4}\d{4}$/.test(codigo)) return codigo;
  return codigo;
}

async function buscarPedidoPrepPorScan(codigoRaw) {
  const codigo = normalizarCodigoPedidoPrepScan(codigoRaw);
  if (!codigo) return false;

  const fd = new FormData();
  fd.append('action', 'buscar_por_codigo');
  fd.append('codigo', codigo);
  const res = await fetch('ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fd })
    .then(function (r) { return r.json(); })
    .catch(function () { return null; });

  if (!res || !res.success || !res.data) return false;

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

async function buscarVentaPorScan(codigoRaw) {
  const codigo = normalizarCodigoVentaScan(codigoRaw);
  if (!codigo) return false;

  // Detectar EAN variable-weight → abrir carrito y agregar directo
  if (vdParsearEAN(codigo)) {
    document.getElementById('modal-venta-directa').classList.remove('hidden');
    setTimeout(() => { const i = document.getElementById('vd-scan-input'); if (i) i.focus(); }, 50);
    await _vdAgregarCodigo(codigo);
    return true;
  }

  if (await buscarLotePorScan(codigo, { silencioso: true })) {
    return true;
  }

  if (await buscarPedidoPrepPorScan(codigo)) {
    return true;
  }

  if (!Array.isArray(ventasPendientes) || ventasPendientes.length === 0) {
    await cargarVentas();
  }

  const codigoPedido = normalizarCodigoPedidoPrepScan(codigo);
  let venta = ventasPendientes.find(function (v) {
    const vid = String(v.venta_id || '').toUpperCase();
    return vid === codigo
      || String(v.numero_venta || '') === codigo
      || (codigoPedido && vid.includes('PED-' + codigoPedido + '-'));
  });
  if (!venta) {
    await cargarVentas();
    venta = ventasPendientes.find(function (v) {
      const vid = String(v.venta_id || '').toUpperCase();
      return vid === codigo
        || String(v.numero_venta || '') === codigo
        || (codigoPedido && vid.includes('PED-' + codigoPedido + '-'));
    });
  }

  if (!venta) {
    const reimpreso = await reimprimirTicketPorCodigo(codigo, { silencioso: true });
    if (reimpreso) {
      return true;
    }
    await swalCj({ icon: 'warning', title: 'Código no encontrado', text: 'No hay venta pendiente, ticket histórico ni lote pendiente para ese código.' });
    return false;
  }

  setSeccionPendientes('ventas');
  await seleccionarVenta(String(venta.venta_id || ''));
  return true;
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
  const codigo = String(codigoRaw || '').trim();
  if (!codigo) {
    if (!opciones.silencioso) {
      await swalCj({ icon: 'warning', title: 'Código requerido', text: 'Ingresá un código de ticket o número de venta.' });
    }
    return false;
  }

  const res = await api('venta_detalle', { venta_id: codigo });
  if (!res.success || !res.data) {
    if (!opciones.silencioso) {
      await swalCj({ icon: 'warning', title: 'Ticket no encontrado', text: res.error || 'No se encontró una venta para ese código.' });
    }
    return false;
  }

  await mostrarTicketVentaCobrada(res.data);
  return true;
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

    return `<div style="display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;align-items:center;padding:10px 12px;border:1px solid #334155;border-radius:10px;background:#0f172a;margin-bottom:8px;">
      <div style="min-width:0;">
        <div style="font-size:13px;font-weight:700;color:#f8fafc;">${escapeHtmlTicket(etiqueta)} <span style="font-size:10px;font-weight:700;color:#cbd5e1;background:#1e293b;border:1px solid #334155;border-radius:999px;padding:1px 8px;margin-left:6px;">${escapeHtmlTicket(tipoTxt)}</span></div>
        <div style="font-size:11px;color:#cbd5e1;margin-top:2px;">${escapeHtmlTicket(fecha)} · ${escapeHtmlTicket(vendedor)}${cobrador ? ` · Cobró ${escapeHtmlTicket(cobrador)}` : ''}</div>
        <div style="font-size:11px;color:#facc15;margin-top:4px;">Total $${escapeHtmlTicket(total)}${codigo ? ` · Código ${escapeHtmlTicket(codigo)}` : ''}${asocTxt}</div>
        ${pagosTxt ? `<div style="font-size:11px;color:#86efac;margin-top:3px;">Cobró: ${escapeHtmlTicket(pagosTxt)}</div>` : ''}
      </div>
      <div style="display:flex;flex-direction:column;gap:6px;">
        <button type="button" data-reimprimir-codigo="${escapeHtmlTicket(codigo || String(numero || ''))}" style="background:#6d28d9;border:1px solid #5b21b6;color:#ede9fe;border-radius:8px;padding:8px 12px;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;">Reimprimir</button>
        <button type="button" data-nc-codigo="${escapeHtmlTicket(codigo || String(numero || ''))}" style="background:#9a3412;border:1px solid #c2410c;color:#ffedd5;border-radius:8px;padding:8px 12px;font-size:12px;font-weight:700;cursor:pointer;white-space:nowrap;">Nota de crédito</button>
      </div>
    </div>`;
  }).join('');
}

async function abrirUltimasVentasCobradas() {
  const res = await api('ventas_historial', { limit: 40, solo_cobradas: 1 });
  if (!res.success) {
    await swalCj({ icon: 'error', title: 'No se pudo cargar historial', text: res.error || 'Intentá de nuevo en unos segundos.' });
    return;
  }

  const rows = Array.isArray(res?.data?.rows) ? res.data.rows : (Array.isArray(res.data) ? res.data : []);
  const ventas = rows.filter(function (venta) {
    return String(venta.venta_id || '').trim() !== '' || (parseInt(venta.numero_venta || 0, 10) || 0) > 0;
  });

  if (!ventas.length) {
    await swalCj({ icon: 'info', title: 'Sin ventas cobradas', text: 'Todavía no hay ventas recientes para reimprimir.' });
    return;
  }

  await swalCj({
    title: 'Ultimas ventas cobradas',
    width: 920,
    showConfirmButton: false,
    showCloseButton: true,
    html: `<div style="max-height:70vh;overflow:auto;padding-right:4px;text-align:left;">${construirHtmlUltimasVentasCobradas(ventas)}</div>`,
    didOpen: function (popup) {
      popup.querySelectorAll('[data-reimprimir-codigo]').forEach(function (btn) {
        btn.addEventListener('click', async function () {
          const codigo = String(btn.getAttribute('data-reimprimir-codigo') || '').trim();
          if (!codigo) return;
          await reimprimirTicketPorCodigo(codigo);
        });
      });
      popup.querySelectorAll('[data-nc-codigo]').forEach(function (btn) {
        btn.addEventListener('click', async function () {
          const codigo = String(btn.getAttribute('data-nc-codigo') || '').trim();
          if (!codigo) return;
          Swal.close();
          await abrirNotaCreditoVenta(codigo);
        });
      });
    }
  });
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

  const rows = itemsNc.map(function (it) {
    const max = parseFloat(it.cantidad_disponible || 0) || 0;
    const unidad = String(it.unidad || '').trim();
    return `<tr>
      <td style="padding:6px;border-bottom:1px solid #1f2937;color:#93c5fd;">${escapeHtmlTicket(it.codigo_producto || '')}</td>
      <td style="padding:6px;border-bottom:1px solid #1f2937;color:#e2e8f0;">${escapeHtmlTicket(it.nombre || 'Producto')}</td>
      <td style="padding:6px;border-bottom:1px solid #1f2937;color:#94a3b8;text-align:right;">${fmtCantStock(it.cantidad_vendida || 0)}${unidad ? ' ' + escapeHtmlTicket(unidad) : ''}</td>
      <td style="padding:6px;border-bottom:1px solid #1f2937;text-align:right;">
        <input type="number" class="nc-cant" data-codigo="${escapeHtmlTicket(it.codigo_producto || '')}" data-max="${max}" data-precio="${parseFloat(it.precio || 0) || 0}"
          value="${max}" min="0" max="${max}" step="0.001"
          style="width:88px;text-align:right;padding:4px 6px;border-radius:6px;border:1px solid #475569;background:#0f172a;color:#f8fafc;font-weight:700;" />
      </td>
      <td style="padding:6px;border-bottom:1px solid #1f2937;color:#facc15;text-align:right;">$${fmt(it.precio || 0)}</td>
    </tr>`;
  }).join('');

  const html = `
    <div style="text-align:left;">
      <div style="font-size:12px;color:#94a3b8;margin-bottom:8px;">
        ${escapeHtmlTicket(etiqueta)} · ${escapeHtmlTicket(ticket.nombre_cliente || 'Mostrador')}
      </div>
      ${htmlPagosOriginalesNotaCredito(ticket)}
      ${prevHtml}
      <div style="max-height:280px;overflow:auto;border:1px solid #334155;border-radius:8px;margin-bottom:10px;">
        <table style="width:100%;border-collapse:collapse;font-size:12px;">
          <thead>
            <tr style="background:#1f2937;color:#cbd5e1;">
              <th style="text-align:left;padding:7px 6px;">Cod</th>
              <th style="text-align:left;padding:7px 6px;">Artículo</th>
              <th style="text-align:right;padding:7px 6px;">Vendido</th>
              <th style="text-align:right;padding:7px 6px;">Devolver</th>
              <th style="text-align:right;padding:7px 6px;">Precio</th>
            </tr>
          </thead>
          <tbody>${rows}</tbody>
        </table>
      </div>
      <div style="display:flex;gap:8px;margin-bottom:10px;">
        <button type="button" id="nc-todo" style="background:#334155;border:1px solid #475569;color:#e2e8f0;border-radius:6px;padding:5px 10px;font-size:12px;cursor:pointer;">Devolver todo</button>
        <button type="button" id="nc-cero" style="background:#334155;border:1px solid #475569;color:#e2e8f0;border-radius:6px;padding:5px 10px;font-size:12px;cursor:pointer;">Vaciar</button>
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
    width: 920,
    showCancelButton: true,
    confirmButtonText: 'Confirmar nota de crédito',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#c2410c',
    didOpen: function (popup) {
      const bind = function () { actualizarResumenNotaCreditoFormulario(popup, ticket, { forzar: true }); };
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
    await mostrarTicketVentaCobrada(resTicketNc.data);
  }
}

async function obtenerDetalleLoteIngreso(idLote, idProveedor = 0) {
  const params = { idLote };
  if ((parseInt(idProveedor || 0, 10) || 0) > 0) {
    params.idProveedor = parseInt(idProveedor || 0, 10) || 0;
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
    const orig = parseFloat(i.cantidad || 0) || 0;
    const corr = i.cantidadCorreccion != null && i.cantidadCorreccion !== ''
      ? parseFloat(i.cantidadCorreccion)
      : orig;
    return Math.abs(corr - orig) >= 0.001;
  });
  const mostrarBalanza = editableCorreccion || hayCorreccionGuardada;

  const encabezado = `
    <div style="text-align:left; font-size:12px; color:#94a3b8; margin-bottom:10px; line-height:1.5;">
      PC: <strong style="color:#e2e8f0;">${String(lote.pc_id || '-')}</strong>
      &nbsp;·&nbsp; Fuente: <strong style="color:#e2e8f0;">${String(lote.fuente_sistema || 'manual')}</strong>
      &nbsp;·&nbsp; Ítems: <strong style="color:#e2e8f0;">${parseInt(totales.cantidadItems || items.length || 0, 10)}</strong>
      &nbsp;·&nbsp; Cantidad: <strong style="color:#e2e8f0;" id="swal-lote-cant-total">${fmtCantStock(totales.cantidadTotal || 0)}</strong>
      &nbsp;·&nbsp; Total lote: <strong style="color:#facc15;" id="swal-lote-total-costo">$${fmt(totales.totalCosto || 0)}</strong>
    </div>
    ${editableCorreccion ? '<div style="text-align:left;font-size:11px;color:#93c5fd;margin:-4px 0 8px;">Corregí kg (agua / merma) o eliminá líneas duplicadas con ✕. El kg stock es el que entra al depósito.</div>' : ''}
  `;

  const cuerpo = items.length
    ? `<div style="max-height:320px; overflow:auto; border:1px solid #334155; border-radius:8px;">
        <table style="width:100%; border-collapse:collapse; font-size:12px;">
          <thead>
            <tr style="background:#1f2937; color:#cbd5e1;">
              <th style="text-align:left; padding:8px; border-bottom:1px solid #334155;">Código</th>
              <th style="text-align:left; padding:8px; border-bottom:1px solid #334155;">Artículo</th>
              ${mostrarBalanza ? '<th style="text-align:right; padding:8px; border-bottom:1px solid #334155;">Balanza</th>' : ''}
              <th style="text-align:right; padding:8px; border-bottom:1px solid #334155;">${editableCorreccion || hayCorreccionGuardada ? 'Kg stock' : 'Cantidad'}</th>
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
              const cantidadOrig = parseFloat(i.cantidad || 0) || 0;
              const corrRaw = i.cantidadCorreccion != null && i.cantidadCorreccion !== ''
                ? parseFloat(i.cantidadCorreccion)
                : (i.cantidadStock != null ? parseFloat(i.cantidadStock) : cantidadOrig);
              const cantidadStock = (corrRaw > 0 ? corrRaw : cantidadOrig);
              const precioMayorista = parseFloat(i.precioMayorista || 0) || 0;
              const precioCosto = parseFloat(i.precioCostoResuelto || i.precioCosto || i.precio_costo || 0) || 0;
              const subtotal = parseFloat(i.subtotalCosto || (cantidadStock * precioCosto) || 0) || 0;
              const origenCosto = String(i.origenCosto || 'sin_costo');
              const ayudaCosto = mostrarOrigen ? `<div style="font-size:10px;color:#94a3b8;">${escapeHtmlTicket(origenCosto)}</div>` : '';
              const celdaBalanza = mostrarBalanza
                ? `<td style="padding:7px 8px; border-bottom:1px solid #1f2937; color:#94a3b8; text-align:right;">${fmtCantStock(cantidadOrig)}</td>`
                : '';
              const celdaCantidad = editableCorreccion
                ? `<td style="padding:5px 6px; border-bottom:1px solid #1f2937; text-align:right;">
                    <input type="number" class="swal-corr-kg" data-id-item="${idItem}" data-precio-costo="${precioCosto}" data-cantidad-orig="${cantidadOrig}"
                      value="${cantidadStock}" step="0.001" min="0.001"
                      style="width:88px;text-align:right;padding:4px 6px;border-radius:6px;border:1px solid #475569;background:#0f172a;color:#f8fafc;font-weight:700;" />
                  </td>`
                : `<td style="padding:7px 8px; border-bottom:1px solid #1f2937; color:#f8fafc; text-align:right; font-weight:700;">${fmtCantStock(cantidadStock)}</td>`;
              const celdaEliminar = editableCorreccion
                ? `<td style="padding:5px 6px; border-bottom:1px solid #1f2937; text-align:center;">
                    <button type="button" class="swal-corr-del" data-id-item="${idItem}" title="Eliminar línea duplicada"
                      style="background:#7f1d1d;border:1px solid #b91c1c;color:#fecaca;border-radius:6px;width:28px;height:28px;cursor:pointer;font-weight:800;line-height:1;">✕</button>
                  </td>`
                : '';
              return `<tr data-id-item="${idItem}">
                <td style="padding:7px 8px; border-bottom:1px solid #1f2937; color:#93c5fd;">${escapeHtmlTicket(codigo)}</td>
                <td style="padding:7px 8px; border-bottom:1px solid #1f2937; color:#e2e8f0;">${escapeHtmlTicket(nombre)}</td>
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

async function procesarLoteIngreso(idLote) {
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

  const [provResLegacy, provResBuscar, ubiRes] = await Promise.all([
    api('proveedores'),
    api('buscar_proveedores', { query: '', limit: 500 }),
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

  const ubicaciones = extraerListaDesdeRespuesta(ubiRes, ['ubicaciones']);

  if (!proveedoresUnicos.length || !ubicaciones.length) {
    await swalCj({ icon: 'error', title: 'Faltan datos para procesar', text: 'Revisá proveedores y depósitos en el sistema.' });
    return;
  }

  try {
    const detalleData = await obtenerDetalleLoteIngreso(idLote);
    const loteDetalle = detalleData.lote || {};
    const itemsDetalle = Array.isArray(detalleData.items) ? detalleData.items : [];
    let itemsDetalleResueltos = itemsDetalle.slice();

    const proveedoresOptions = proveedoresUnicos.map(function (p) {
    const id = parseInt(p.idProveedor || p.id || 0) || 0;
    const nombre = String(p.nombre || p.razonSocial || p.razon_social || ('Proveedor #' + id));
    return `<option value="${id}">${nombre}</option>`;
    }).join('');

    const ubicacionesOptions = ubicaciones.map(function (u) {
    const id = parseInt(u.idUbicacion || u.id || 0) || 0;
    const nombre = String(u.nombre || u.descripcion || ('Depósito #' + id));
    return `<option value="${id}">${nombre}</option>`;
    }).join('');

    const modal = await swalCj({
    title: `Procesar lote #${idLote}`,
    html: `
      <div style="text-align:left;display:flex;flex-direction:column;gap:10px;">
        <label style="font-size:12px;color:#94a3b8;">Proveedor / Prestador</label>
        <select id="swal-prov" class="swal2-input" style="margin:0;">${proveedoresOptions}</select>
        <label style="font-size:12px;color:#94a3b8;">Depósito destino</label>
        <select id="swal-ubi" class="swal2-input" style="margin:0;">${ubicacionesOptions}</select>
        <div style="font-size:12px;color:#94a3b8;">Pago al proveedor: <strong style="color:#93c5fd;">📒 Cuenta Corriente</strong></div>
        <label style="font-size:12px;color:#94a3b8;">Observación (opcional)</label>
        <textarea id="swal-obs" class="swal2-textarea" style="margin:0;" placeholder="Lote procesado por cajero"></textarea>
        <div id="swal-lote-preview" style="margin-top:4px;"></div>
      </div>
    `,
    showCancelButton: true,
    confirmButtonText: 'Procesar',
    cancelButtonText: 'Cancelar',
    focusConfirm: false,
    width: Math.min(920, window.innerWidth - 24),
    didOpen: () => {
      const selectProveedor = document.getElementById('swal-prov');
      const preview = document.getElementById('swal-lote-preview');

      function recalcularTotalesCorreccion() {
        let cantTotal = 0;
        let costoTotal = 0;
        document.querySelectorAll('.swal-corr-kg').forEach(function (input) {
          const kg = parseFloat(String(input.value || '0').replace(',', '.')) || 0;
          const precio = parseFloat(input.getAttribute('data-precio-costo') || 0) || 0;
          const subtotal = kg * precio;
          cantTotal += kg;
          costoTotal += subtotal;
          const fila = input.closest('tr');
          const celdaSub = fila ? fila.querySelector('.swal-corr-subtotal') : null;
          if (celdaSub) celdaSub.textContent = '$' + fmt(subtotal);
          const orig = parseFloat(input.getAttribute('data-cantidad-orig') || 0) || 0;
          input.style.borderColor = Math.abs(kg - orig) >= 0.001 ? '#f59e0b' : '#475569';
        });
        const elCant = document.getElementById('swal-lote-cant-total');
        const elCosto = document.getElementById('swal-lote-total-costo');
        if (elCant) elCant.textContent = fmtCantStock(cantTotal);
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
            if (filasRestantes <= 1) {
              btn.title = 'No se puede dejar el lote sin ítems';
              btn.style.opacity = '0.45';
              return;
            }
            const fila = btn.closest('tr');
            const nombre = fila ? String(fila.children[1]?.textContent || 'línea').trim() : 'línea';
            // confirm nativo: un segundo SweetAlert cerraría el modal de procesar
            if (!window.confirm('¿Eliminar la línea "' + nombre + '" del lote?\n(Sirve para sacar duplicados)')) {
              return;
            }
            btn.disabled = true;
            const quitar = await api('ingreso_lote_quitar_item', { idLote, idItem }, 'POST');
            if (!quitar || !quitar.success) {
              btn.disabled = false;
              window.alert(quitar?.error || quitar?.data?.mensaje || 'No se pudo eliminar la línea');
              return;
            }
            await refrescarPreview();
            await cargarLotesIngresoPendientes();
          });
        });
        recalcularTotalesCorreccion();
      }

      async function refrescarPreview() {
        if (!preview || !selectProveedor) return;
        preview.innerHTML = '<div style="font-size:12px;color:#94a3b8;">Cargando precios del lote...</div>';
        const idProveedorActual = parseInt(selectProveedor.value || 0, 10) || 0;
        const detalleActual = await obtenerDetalleLoteIngreso(idLote, idProveedorActual);
        const detalleFinal = detalleActual || detalleData || {};
        itemsDetalleResueltos = Array.isArray(detalleFinal.items) ? detalleFinal.items : [];
        preview.innerHTML = construirDetalleLoteIngresoHtml(detalleFinal, { mostrarOrigen: true, editableCorreccion: true });
        bindInputsCorreccion();
      }

      if (selectProveedor) {
        selectProveedor.addEventListener('change', refrescarPreview);
      }
      refrescarPreview();
    },
    preConfirm: () => {
      const idProveedor = parseInt(document.getElementById('swal-prov')?.value || 0) || 0;
      const idUbicacion = parseInt(document.getElementById('swal-ubi')?.value || 0) || 0;
      const observacion = String(document.getElementById('swal-obs')?.value || '').trim();
      const metodoPago = 'ctacte';
      if (!idProveedor || !idUbicacion) {
        Swal.showValidationMessage('Seleccioná proveedor y depósito');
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
      return { idProveedor, idUbicacion, observacion, metodoPago, correcciones };
    }
  });

    if (!modal.isConfirmed || !modal.value) return;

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
      const cantidadOrig = parseFloat(it.cantidad || 0) || 0;
      const cantidadStock = mapaCorr[idItem] != null ? mapaCorr[idItem] : cantidadOrig;
      const precioCosto = parseFloat(it.precioCostoResuelto || it.precioCosto || 0) || 0;
      return Object.assign({}, it, {
        cantidadCorreccion: cantidadStock,
        cantidadStock: cantidadStock,
        subtotalCosto: parseFloat((cantidadStock * precioCosto).toFixed(2)),
      });
    });

    const res = await api('ingreso_lote_procesar', {
    idLote,
    idProveedor:            modal.value.idProveedor,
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

    // Obtener saldo actualizado del proveedor si se usó ctacte o efectivo
    let saldoProveedorInfo = null;
    if (modal.value.metodoPago && modal.value.idProveedor > 0) {
      try {
        const saldoRes = await api('ctacte_proveedor_info', { idProveedor: modal.value.idProveedor });
        if (saldoRes.success) saldoProveedorInfo = saldoRes.data;
      } catch(e) {}
    }

    const totalCostoProc = parseFloat(res.data?.total_costo_proveedor || res.data?.totalCosto || 0) || 0;
    const metodoPagoLabel = modal.value.metodoPago === 'ctacte' ? 'Cuenta corriente' : (modal.value.metodoPago === 'efectivo' ? 'Efectivo' : 'Sin registrar');

    const ticketPayload = {
    idLote,
    fecha: new Date(),
    proveedorNombre: String((proveedorSeleccionado && (proveedorSeleccionado.nombre || proveedorSeleccionado.razonSocial || proveedorSeleccionado.razon_social)) || ('Proveedor #' + modal.value.idProveedor)),
    ubicacionNombre: String((ubicacionSeleccionada && (ubicacionSeleccionada.nombre || ubicacionSeleccionada.descripcion)) || ('Depósito #' + modal.value.idUbicacion)),
    observacion: String(modal.value.observacion || '').trim(),
    fuenteSistema: String(loteDetalle.fuente_sistema || 'manual'),
    pcId: String(loteDetalle.pc_id || '-'),
    items: itemsDetalleResueltos.length ? itemsDetalleResueltos : itemsDetalle,
    metodoPago: modal.value.metodoPago || '',
    metodoPagoLabel,
    totalCostoProc,
    saldoProveedorInfo,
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
    const cantidad = parseFloat(it.cantidad || 0) || 0;
    const cantidadStock = parseFloat(
      it.cantidadStock != null ? it.cantidadStock
        : (it.cantidadCorreccion != null && it.cantidadCorreccion !== '' ? it.cantidadCorreccion : cantidad)
    ) || cantidad;
    const precioMayorista = parseFloat(it.precioMayorista || 0) || 0;
    const precioCosto = parseFloat(it.precioCostoResuelto || it.precioCosto || it.precio_costo || 0) || 0;
    const subtotal = parseFloat(it.subtotalCosto || 0) || (cantidadStock * precioCosto);
    return {
      codigo,
      nombre,
      cantidad,
      cantidadStock,
      precioMayorista,
      precioCosto,
      subtotal,
    };
  });
}

async function mostrarTicketIngresoProcesado(ticket) {
  const items = prepararItemsTicketIngreso(ticket.items);
  const totalConCosto = items.reduce(function (acc, it) { return acc + (it.subtotal || 0); }, 0);
  const hayCostos = items.some(function (it) { return it.precioCosto > 0; });
  const hayCorreccion = items.some(function (it) {
    return Math.abs((it.cantidadStock || 0) - (it.cantidad || 0)) >= 0.001;
  });

  const rowsHtml = items.length
    ? items.map(function (it) {
        const cantTxt = hayCorreccion && Math.abs(it.cantidadStock - it.cantidad) >= 0.001
          ? `${fmtCantStock(it.cantidadStock)} <span style="color:#94a3b8;font-weight:400;">(bal ${fmtCantStock(it.cantidad)})</span>`
          : fmtCantStock(it.cantidadStock || it.cantidad);
        const mayoristaTxt = it.precioMayorista > 0 ? `$${fmt(it.precioMayorista)}` : '-';
        const costoTxt = it.precioCosto > 0 ? `$${fmt(it.precioCosto)}` : '-';
        return `<tr>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#93c5fd;">${escapeHtmlTicket(it.codigo)}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#e2e8f0;">${escapeHtmlTicket(it.nombre)}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#f8fafc;text-align:right;">${cantTxt}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#f8fafc;text-align:right;">${mayoristaTxt}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#f8fafc;text-align:right;">${costoTxt}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#facc15;text-align:right;font-weight:700;">$${fmt(it.subtotal)}</td>
        </tr>`;
      }).join('')
    : '<tr><td colspan="6" style="padding:8px;color:#94a3b8;">Sin ítems</td></tr>';

  const html = `
    <div style="text-align:left;display:flex;flex-direction:column;gap:8px;">
      <div style="font-size:12px;color:#94a3b8;">Ticket de pago a proveedor</div>
      <div style="font-size:12px;color:#e2e8f0;">
        <strong>Lote #${ticket.idLote}</strong> · ${new Date(ticket.fecha).toLocaleString('es-AR')}<br>
        Proveedor: <strong>${escapeHtmlTicket(ticket.proveedorNombre)}</strong><br>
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
              <th style="text-align:right;padding:7px 6px;">Costo</th>
              <th style="text-align:right;padding:7px 6px;">Subtotal</th>
            </tr>
          </thead>
          <tbody>${rowsHtml}</tbody>
        </table>
      </div>
      <div style="font-size:12px;color:#cbd5e1;">
        Ítems: <strong>${items.length}</strong>
        ${hayCostos ? ` · Total estimado: <strong>$${fmt(totalConCosto)}</strong>` : ' · (Sin costos cargados en ítems)'}
      </div>
      ${ticket.metodoPagoLabel ? `<div style="font-size:12px;color:#cbd5e1;">Pago al proveedor: <strong>${escapeHtmlTicket(ticket.metodoPagoLabel)}</strong>${ticket.totalCostoProc > 0 ? ' · $' + fmt(ticket.totalCostoProc) : ''}</div>` : ''}
      ${ticket.saldoProveedorInfo ? (function(s){
        const saldo = parseFloat(s.saldo ?? s.saldoCtaCte ?? 0);
        const label = saldo < -0.01 ? `<span style="color:#f87171;">Debemos $${fmt(Math.abs(saldo))}</span>` : (saldo > 0.01 ? `<span style="color:#86efac;">Nos deben $${fmt(saldo)}</span>` : '<span>Saldado</span>');
        return `<div style="font-size:12px;color:#cbd5e1;border-top:1px solid #334155;padding-top:6px;margin-top:2px;">Estado cuenta ${escapeHtmlTicket(ticket.proveedorNombre)}: ${label}</div>`;
      })(ticket.saldoProveedorInfo) : ''}
      ${ticket.observacion ? `<div style="font-size:12px;color:#94a3b8;">Obs: ${escapeHtmlTicket(ticket.observacion)}</div>` : ''}
    </div>
  `;

  const r = await swalCj({
    title: `Ticket lote #${ticket.idLote}`,
    html,
    width: 860,
    showCancelButton: true,
    confirmButtonText: 'Imprimir 80mm',
    cancelButtonText: 'Cerrar'
  });

  if (r.isConfirmed) {
    imprimirTicketIngreso80mm(ticket, items, totalConCosto, hayCostos);
  }
}

function imprimirTicketPagoCtaCte(d) {
  const cliente = escapeHtmlTicket(String(d.nombre_cliente || 'Cliente'));
  const metodo = escapeHtmlTicket(String(d.metodo_nombre || 'Efectivo'));
  const monto = parseFloat(d.monto || 0);
  const saldoAnt = parseFloat(d.saldo_anterior || 0);
  const saldoNuevo = parseFloat(d.saldo_nuevo || 0);
  const fecha = new Date().toLocaleString('es-AR');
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

function imprimirTicketIngreso80mm(ticket, items, totalConCosto, hayCostos) {
  const lineas = (Array.isArray(items) ? items : []).map(function (it) {
    const kgStock = parseFloat(it.cantidadStock != null ? it.cantidadStock : it.cantidad) || 0;
    const kgBalanza = parseFloat(it.cantidad || 0) || 0;
    const cantTxt = Math.abs(kgStock - kgBalanza) >= 0.001
      ? `${fmtCantStock(kgStock)} (bal ${fmtCantStock(kgBalanza)})`
      : fmtCantStock(kgStock);
    const mayoristaTxt = it.precioMayorista > 0 ? `$${fmt(it.precioMayorista)}` : '-';
    const costoTxt = it.precioCosto > 0 ? `$${fmt(it.precioCosto)}` : '-';
    return `
      <div class="row item-top"><span>${escapeHtmlTicket(it.codigo)}</span><span>${cantTxt}</span></div>
      <div class="item-name">${escapeHtmlTicket(it.nombre)}</div>
      <div class="row item-meta"><span>Mayorista</span><span>${mayoristaTxt}</span></div>
      <div class="row item-meta"><span>Costo</span><span>${costoTxt}</span></div>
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
    <div class="center title">TICKET INGRESO</div>
    <div class="center">Lote #${ticket.idLote}</div>
    <div class="center muted">${new Date(ticket.fecha).toLocaleString('es-AR')}</div>
    <div class="sep"></div>
    <div><strong>Proveedor:</strong> ${escapeHtmlTicket(ticket.proveedorNombre)}</div>
    <div><strong>Depósito:</strong> ${escapeHtmlTicket(ticket.ubicacionNombre)}</div>
    <div><strong>PC/Fuente:</strong> ${escapeHtmlTicket(ticket.pcId)} / ${escapeHtmlTicket(ticket.fuenteSistema)}</div>
    <div class="sep"></div>
    ${lineas || '<div>Sin ítems</div><div class="sep"></div>'}
    <div class="row"><span>Ítems:</span><strong>${items.length}</strong></div>
    <div class="row total"><span>Total estimado:</span><span>${hayCostos ? '$' + fmt(totalConCosto) : 's/costo'}</span></div>
    ${ticket.metodoPagoLabel ? `<div class="sep"></div><div class="row"><span>Pago proveedor:</span><strong>${escapeHtmlTicket(ticket.metodoPagoLabel)}</strong></div>${ticket.totalCostoProc > 0 ? `<div class="row"><span>Importe:</span><span>$${fmt(ticket.totalCostoProc)}</span></div>` : ''}` : ''}
    ${ticket.saldoProveedorInfo ? (function(s){
        const saldo = parseFloat(s.saldo ?? s.saldoCtaCte ?? 0);
        const saldoTxt = saldo < -0.01 ? 'Debemos $' + fmt(Math.abs(saldo)) : (saldo > 0.01 ? 'Nos deben $' + fmt(saldo) : 'Saldado');
        return `<div class="sep"></div><div class="center" style="font-weight:800;font-size:14px;">--- CTA CTE PROVEEDOR ---</div><div class="row"><span>Saldo actual:</span><strong>${saldoTxt}</strong></div>`;
    })(ticket.saldoProveedorInfo) : ''}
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

function prepararItemsTicketVenta(items) {
  return (Array.isArray(items) ? items : []).map(function (it) {
    const codigo = String(it.codigo_producto || it.codigo || it.codProd || '-');
    const nombre = String(it.nombre || it.producto || 'Producto');
    const cantidad = parseFloat(it.cantidad || 0) || 0;
    const precio = parseFloat(it.precio || it.precio_unitario || 0) || 0;
    const subtotal = parseFloat(it.subtotal || it.totalLinea || (cantidad * precio) || 0) || 0;
    const cantOrig = parseFloat(it.cantidad_original || 0) || 0;
    const cantNc = parseFloat(it.cantidad_acreditada || 0) || 0;
    return { codigo, nombre, cantidad, precio, subtotal, cantidad_original: cantOrig, cantidad_acreditada: cantNc };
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
  const clienteEstado = ticket.cliente_estado_cuenta || null;
  const montoCtaCte = parseFloat(ticket.monto_cuenta_corriente || 0) || 0;
  const saldoCtaCteAnterior = ticket.saldo_cta_cte_anterior !== null && ticket.saldo_cta_cte_anterior !== undefined
    ? (parseFloat(ticket.saldo_cta_cte_anterior) || 0)
    : (parseFloat(clienteEstado?.saldoCtaCte || 0) || 0);
  const saldoCtaCteNuevo = ticket.saldo_cta_cte_nuevo !== null && ticket.saldo_cta_cte_nuevo !== undefined
    ? (parseFloat(ticket.saldo_cta_cte_nuevo) || 0)
    : (parseFloat(clienteEstado?.saldoCtaCte || 0) || 0);
  const totalOriginal = parseFloat(ticket.total_original != null ? ticket.total_original : ticket.total || 0) || 0;
  const totalNc = parseFloat(ticket.total_notas_credito || 0) || 0;
  const totalNeto = ticket.total_neto != null ? (parseFloat(ticket.total_neto) || 0) : Math.max(0, Math.round((totalOriginal - totalNc) * 100) / 100);
  const totalPagos = pagos.reduce(function (acc, p) { return acc + (parseFloat(p.monto || 0) || 0); }, 0);
  const rowsHtml = items.length
    ? items.map(function (it) {
        const ncHint = (parseFloat(it.cantidad_acreditada || 0) || 0) > 0
          ? ` <span style="color:#fdba74;font-size:10px;">(orig. ${fmtCantStock(it.cantidad_original || 0)})</span>`
          : '';
        return `<tr>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#93c5fd;">${escapeHtmlTicket(it.codigo)}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#e2e8f0;">${escapeHtmlTicket(it.nombre)}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#f8fafc;text-align:right;">${fmtCantStock(it.cantidad)}${ncHint}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#f8fafc;text-align:right;">$${fmt(it.precio)}</td>
          <td style="padding:6px 6px;border-bottom:1px solid #1f2937;color:#facc15;text-align:right;font-weight:700;">$${fmt(it.subtotal)}</td>
        </tr>`;
      }).join('')
    : `<tr><td colspan="5" style="padding:8px;color:#94a3b8;">${hayNc ? 'Sin ítems pendientes (todo acreditado)' : 'Sin ítems'}</td></tr>`;

  const pagosHtml = ticketReparto
    ? `<div style="font-size:12px;color:#cbd5e1;border:1px solid #334155;border-radius:8px;padding:8px;display:grid;gap:4px;">
        <div><strong>Chofer:</strong> ${escapeHtmlTicket(ticketReparto.chofer_nombre || 'Chofer')}</div>
        ${ticketReparto.vehiculo_patente ? `<div><strong>Vehículo:</strong> ${escapeHtmlTicket(ticketReparto.vehiculo_patente)}</div>` : ''}
        <div><strong>Cobro:</strong> ${ticketReparto.forma_cobro === 'cuenta_corriente' ? 'Cuenta corriente' : 'Efectivo al entregar'}</div>
        ${ticketReparto.forma_cobro === 'efectivo' ? `<div><strong>A cobrar al entregar:</strong> $${fmt(ticketReparto.monto_cobrar || ticket.saldo_pendiente || ticket.total || 0)}</div>` : ''}
        ${ticketReparto.forma_cobro === 'cuenta_corriente' && ticketReparto.saldo_cta_cte_anterior !== null && ticketReparto.saldo_cta_cte_anterior !== undefined ? `<div><strong>Saldo actual cta. cte.:</strong> $${fmt(ticketReparto.saldo_cta_cte_anterior || 0)}</div><div><strong>Nuevo saldo:</strong> $${fmt(ticketReparto.saldo_cta_cte_nuevo || 0)}</div>` : ''}
        ${ticketReparto.nota ? `<div><strong>Nota:</strong> ${escapeHtmlTicket(ticketReparto.nota)}</div>` : ''}
      </div>`
    : (hayNc
      ? (htmlPagosTicketPantalla(pagosOrig, 'Pagos originales') + htmlPagosTicketPantalla(ticket.devoluciones || [], 'Devoluciones') + htmlPagosTicketPantalla(pagosNetos, 'Pagos netos'))
      : (pagosOrig.length ? htmlPagosTicketPantalla(pagosOrig, '') : '<div style="font-size:12px;color:#94a3b8;">Sin pagos registrados</div>'));
  const comprobantesHtml = armarResumenComprobantesHtml(comprobantes, 8);
  const transferenciasHtml = armarResumenTransferenciasHtml(ticket.transferencias_asociadas || [], 8);
  const notasCreditoHtml = htmlNotasCreditoTicketPantalla(ticket);
  const ncInfoTicket = ticket.nota_credito || {};
  const puedeNcTicket = !ticketReparto && (ncInfoTicket.puede === true || (String(ticket.estado_cobro || '') === 'pagado' && ncInfoTicket.puede !== false));

  const estadoCobroLabel = ticketReparto
    ? (ticketReparto.forma_cobro === 'cuenta_corriente' ? 'Entrega por cuenta corriente' : 'A cobrar por chofer')
    : (hayNc && totalNeto <= 0.001 ? 'Acreditada' : String(ticket.estado_cobro || 'pagado'));

  const resumenTotalesHtml = ticketReparto
    ? `Total venta: <strong>$${fmt(ticket.total || 0)}</strong>${parseFloat(ticket.saldo_pendiente || 0) > 0 ? ` · Cobro al entregar: <strong>$${fmt(ticketReparto.monto_cobrar || ticket.saldo_pendiente || 0)}</strong>` : ''}`
    : (hayNc
      ? `Total original: <strong>$${fmt(totalOriginal)}</strong> · Notas de crédito: <strong>$${fmt(totalNc)}</strong> · Total neto: <strong>$${fmt(totalNeto)}</strong>`
      : `Total venta: <strong>$${fmt(ticket.total || 0)}</strong> · Pagado ahora: <strong>$${fmt(totalPagos)}</strong>
        ${parseFloat(ticket.vuelto || 0) > 0 ? ` · Vuelto: <strong>$${fmt(ticket.vuelto || 0)}</strong>` : ''}
        ${parseFloat(ticket.saldo_pendiente || 0) > 0 ? ` · Saldo pendiente: <strong>$${fmt(ticket.saldo_pendiente || 0)}</strong>` : ''}`);

  const html = `
    <div style="text-align:left;display:flex;flex-direction:column;gap:8px;">
      <div style="font-size:12px;color:#94a3b8;">${ticketReparto ? 'Ticket de venta para reparto' : `Ticket de venta ${esMayorista ? 'mayorista' : 'minorista'}`}</div>
      <div style="font-size:12px;color:#e2e8f0;">
        <strong>Venta ${ticket.numero_venta ? 'N° ' + ticket.numero_venta : ticket.venta_id}</strong> · ${new Date(ticket.created_at || Date.now()).toLocaleString('es-AR')}<br>
        Vendedor: <strong>${escapeHtmlTicket(ticket.vendedor_cierre || '')}</strong><br>
        ${esMayorista ? `Cliente: <strong>${escapeHtmlTicket(ticket.nombre_cliente || 'Cliente mayorista')}</strong><br>` : 'Cliente: <strong>Mostrador</strong><br>'}
        Estado de cobro: <strong>${escapeHtmlTicket(estadoCobroLabel)}</strong>
      </div>
      ${esMayorista && clienteEstado ? `<div style="font-size:12px;color:#cbd5e1;border:1px solid #334155;border-radius:8px;padding:8px;">
        <div><strong>${escapeHtmlTicket(normalizarTextoVisible(clienteEstado.estadoTexto || 'Cuenta corriente'))}</strong></div>
        <div>Saldo actual: <strong>$${fmt(saldoCtaCteAnterior)}</strong></div>
        ${montoCtaCte > 0 ? `<div>Nuevo saldo: <strong>$${fmt(saldoCtaCteNuevo)}</strong></div>` : ''}
      </div>` : ''}
      <div style="max-height:280px;overflow:auto;border:1px solid #334155;border-radius:8px;">
        <table style="width:100%;border-collapse:collapse;font-size:12px;">
          <thead>
            <tr style="background:#1f2937;color:#cbd5e1;">
              <th style="text-align:left;padding:7px 6px;">Cod</th>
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
    imprimirTicketVenta80mm(ticket, items, pagos, esMayorista, clienteEstado, montoCtaCte, saldoCtaCteAnterior, saldoCtaCteNuevo);
  }
}

function imprimirTicketVenta80mm(ticket, items, pagos, esMayorista, clienteEstado, montoCtaCte, saldoCtaCteAnterior, saldoCtaCteNuevo) {
  const ticketReparto = ticket && ticket.ticket_contexto === 'reparto' ? (ticket.ticket_reparto || {}) : null;
  const hayNc = Array.isArray(ticket && ticket.notas_credito) && ticket.notas_credito.length > 0;
  const totalOriginal = parseFloat(ticket.total_original != null ? ticket.total_original : ticket.total || 0) || 0;
  const totalNc = parseFloat(ticket.total_notas_credito || 0) || 0;
  const totalNeto = ticket.total_neto != null ? (parseFloat(ticket.total_neto) || 0) : Math.max(0, Math.round((totalOriginal - totalNc) * 100) / 100);
  const lineas = (Array.isArray(items) ? items : []).map(function (it) {
    return `
      <div class="row item-top"><span>${escapeHtmlTicket(it.codigo)}</span><span>${fmtCantStock(it.cantidad)}</span></div>
      <div class="item-name">${escapeHtmlTicket(it.nombre)}</div>
      <div class="row item-meta"><span>$${fmt(it.precio)}</span><span>$${fmt(it.subtotal)}</span></div>
      <div class="sep"></div>
    `;
  }).join('');

  const pagosHtml = (Array.isArray(pagos) ? pagos : []).map(function (p) {
    const ref = String(p.referencia || '').trim();
    return `<div class="row"><span>${escapeHtmlTicket(etiquetaPagoTicket(p))}</span><span>$${fmt(p.monto)}</span></div>${ref ? `<div class="item-meta">Ref: ${escapeHtmlTicket(ref)}</div>` : ''}`;
  }).join('');

  const pagosOrigHtml = hayNc
    ? (Array.isArray(ticket.pagos) ? ticket.pagos : []).map(function (p) {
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
    <div><strong>Cliente:</strong> ${escapeHtmlTicket(esMayorista ? (ticket.nombre_cliente || 'Cliente mayorista') : 'Mostrador')}</div>
    ${esMayorista && clienteEstado ? `<div><strong>${escapeHtmlTicket(normalizarTextoVisible(clienteEstado.estadoTexto || 'Cuenta corriente'))}</strong></div><div><strong>Saldo actual:</strong> $${fmt(saldoCtaCteAnterior)}</div>${montoCtaCte > 0 ? `<div><strong>Nuevo saldo:</strong> $${fmt(saldoCtaCteNuevo)}</div>` : ''}` : ''}
    <div class="sep"></div>
    ${bloqueRepartoHtml}
    ${lineas || '<div>Sin ítems</div><div class="sep"></div>'}
    ${hayNc ? `<div class="row"><span>Total orig.</span><span>$${fmt(totalOriginal)}</span></div>${notasHtml}<div class="row"><strong>Total neto</strong><strong>$${fmt(totalNeto)}</strong></div>` : `<div class="row"><strong>Total</strong><strong>$${fmt(ticket.total || 0)}</strong></div>`}
    ${(pagosOrigHtml || pagosHtml) ? `<div class="sep"></div>${hayNc ? pagosOrigHtml + devolucionesHtml + (pagosHtml ? `<div class="item-meta">Pagos netos</div>${pagosHtml}` : '') : pagosHtml}` : ''}
    ${parseFloat(ticket.vuelto || 0) > 0 ? `<div class="row"><strong>Vuelto</strong><strong>$${fmt(ticket.vuelto || 0)}</strong></div>` : ''}
    ${parseFloat(ticket.saldo_pendiente || 0) > 0 && !hayNc ? `<div class="row"><strong>Saldo pend.</strong><strong>$${fmt(ticket.saldo_pendiente || 0)}</strong></div>` : ''}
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
    return `<div class="venta-card${esParcial ? ' parcial' : ''}${sel}${bloqueado ? ' bloqueado' : ''}"${bloqueado ? '' : ` onclick="seleccionarVenta('${v.venta_id}')"`}>
          <div class="vc-top">
            <span class="vc-id">${numeroAmigable}<br><span class="vc-id-tech">${v.venta_id}</span></span>
            <span class="vc-hora">${hora}</span>
            <span class="vc-estado${esParcial ? ' parcial' : ''}">${esParcial ? 'Parcial' : 'Pendiente'}</span>
          </div>
          <div class="vc-vendedor">
            <span class="dot" style="background:${v.color_hex||'#667EEA'}"></span>
            ${v.vendedor_cierre} &middot; ${items} &iacute;tem${items !== 1 ? 's' : ''}
          </div>
          <div class="vc-vendedor" style="font-size:11px;color:#cbd5e1;">
            ${esMayorista ? 'Mayorista' : 'Minorista'}${esMayorista && nombreCliente ? ' · ' + escapeHtmlTicket(nombreCliente) : ''}
          </div>
          <div class="vc-total">
            <span class="lbl">Total</span>
            <span class="val">$${fmt(v.total)}</span>
          </div>
          ${esMayorista && estadoCuenta ? `<div class="vc-saldo">Estado cta.: ${escapeHtmlTicket(normalizarTextoVisible(estadoCuenta.estadoTexto || 'Cliente'))} · Saldo $${fmt(saldoCuenta)}</div>` : ''}
          ${esParcial ? `<div class="vc-saldo">Saldo: $${fmt(v.saldo_pendiente)}</div>` : ''}
          ${renderReservaBadge(v)}
          ${CAJERO_ACTUAL.rol !== 5 ? `<button onclick="event.stopPropagation();cancelarVentaPendiente('${v.venta_id}')" style="margin-top:7px;width:100%;background:#3f1d1d;border:1px solid #7f1d1d;color:#fecaca;border-radius:6px;padding:4px 8px;font-size:11px;cursor:pointer;">&#10005; Cancelar venta</button>` : ''}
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
      if (btnQuitarCliente) {
        btnQuitarCliente.style.display = idClienteActual > 0 ? '' : 'none';
      }
      if (btnEnviarReparto) {
        btnEnviarReparto.style.display = idClienteActual > 0 ? '' : 'none';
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
    id_cajero: CAJERO_ACTUAL.id,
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
  try {
    const cot = await api('buscar', { codigo: codigoProducto, modo_venta: 'minorista', cantidad: cantidad });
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
  if (subtitle) subtitle.textContent = esVentaDirecta
    ? 'Buscá por código, nombre o escaneá el producto, elegí cantidad y sumalo al carrito de Venta Directa.'
    : 'Buscá por código, nombre o escaneá el producto y elegí la cantidad.';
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

function _aiRenderResultados(lista, q) {
  const cont = document.getElementById('aiResultados');
  if (!cont) return;
  if (!Array.isArray(lista) || !lista.length) {
    cont.innerHTML = '<div class="ai-empty-state">No hay resultados para “' + escapeHtmlTicket(q || '') + '”. Probá con parte del nombre o escaneá el código.</div>';
    return;
  }

  const encabezado = '<div style="font-size:12px;color:#64748b;margin:0 0 8px;">Mostrando <strong>' + lista.length + '</strong> producto' + (lista.length === 1 ? '' : 's') + (q ? (' para “' + escapeHtmlTicket(q) + '”') : '') + '</div>';

  cont.innerHTML = encabezado + lista.map(function(prod, idx) {
    const codigo = String(prod.codigo || '');
    const nombre = String(prod.nombre || '');
    const unidad = String(prod.unidad || 'KG').toUpperCase();
    const stock = parseFloat(prod.stock || 0) || 0;
    const precio = parseFloat(prod.precio || 0) || 0;
    return '<div class="ai-result' + (idx === 0 ? ' active' : '') + '" onclick="_aiSeleccionarProducto(' + idx + ')" data-ai-index="' + idx + '">' +
      '<div class="ai-result-main">' +
        '<div class="ai-result-name">' + escapeHtmlTicket(nombre) + '</div>' +
        '<div class="ai-result-meta"><span>Código ' + escapeHtmlTicket(codigo) + '</span><span>' + escapeHtmlTicket(unidad) + '</span><span>Stock ' + fmtCantStock(stock) + '</span></div>' +
      '</div>' +
      '<div class="ai-result-price">Precio sugerido<strong>$' + fmt(precio) + '</strong></div>' +
    '</div>';
  }).join('');

  if (lista.length === 1) {
    _aiSeleccionarProducto(0);
  }
}

function _aiSeleccionarProducto(indice) {
  const cont = document.getElementById('aiResultados');
  const items = cont ? cont.querySelectorAll('.ai-result') : [];
  const filas = window._aiUltimosResultados || [];
  const prod = filas[indice];
  if (!prod) return;
  _aiProductoSeleccionado = prod;
  if (items && items.length) {
    items.forEach(function(el) { el.classList.remove('active'); });
    if (items[indice]) items[indice].classList.add('active');
  }
  _aiRenderProductoSeleccionado(prod);
}

async function _aiBuscarProductos(q, opciones = {}) {
  const query = String(q || '').trim();
  const unidadFiltro = String(opciones.unidad || '').trim().toUpperCase();
  const cont = document.getElementById('aiResultados');
  if (cont) cont.innerHTML = '<div class="ai-empty-state">Buscando productos...</div>';
  try {
    const params = {
      query: query,
      // Catálogo completo (antes 24 y por eso “faltaban” productos en venta directa).
      limit: 1000,
      modo_venta: ventaSeleccionada ? (ventaSeleccionada.modo_venta || 'minorista') : 'minorista',
      id_cliente: ventaSeleccionada ? (parseInt(ventaSeleccionada.id_cliente || 0, 10) || 0) : 0
    };
    if (unidadFiltro === 'KG' || unidadFiltro === 'UN') {
      params.unidad = unidadFiltro;
    }
    // En venta directa, si hay cliente elegido en el modal, cotizar con ese contexto.
    if (_aiContexto === 'venta_directa' && vdClienteSeleccionado) {
      const idCliVd = parseInt(vdClienteSeleccionado.idCliente || 0, 10) || 0;
      if (idCliVd > 0) params.id_cliente = idCliVd;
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
    let precioFinal = parseFloat(prod.precio || 0) || 0;
    try {
      const cot = await api('buscar', { codigo: codigoProducto, modo_venta: 'minorista', cantidad: cantidad });
      if (cot && cot.success) {
        const p = parseFloat(cot.data && cot.data.precio ? cot.data.precio : 0) || 0;
        if (p > 0) precioFinal = p;
      }
    } catch (_) {}

    const subtotal = Math.round(precioFinal * cantidad * 100) / 100;
    vdItems.push({
      codigo: codigoProducto,
      nombre: String(prod.nombre || 'Producto'),
      precio: precioFinal,
      cantidad: cantidad,
      unidad: unidad,
      subtotal: subtotal,
      cancelado: false
    });
    _vdRenderCart();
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

function renderPagoInputs() {
  let html = '<div style="font-size:11px;color:var(--cj-muted);text-transform:uppercase;letter-spacing:1px;margin-bottom:6px;">Forma de pago</div>';
  const ajusteActivo = obtenerAjusteCobroTemporal();
  pagosFilas.forEach(function(fila) {
    const val = montosPago[fila.rowId] ?? '';
    const ref = montosPago['ref_' + fila.rowId] ?? '';
    const txId = parseInt(montosPago['tx_' + fila.rowId] || 0, 10) || 0;
    const ajusteFila = ajusteActivo && ajusteActivo.rowId === fila.rowId ? ajusteActivo : null;
    const refInput = fila.requiereRef
      ? `<input class="pir-ref" type="text" placeholder="Referencia / ID transf." value="${ref}" data-rowid="${fila.rowId}" oninput="guardarRef(this)" onkeydown="manejarKeydownPago(event)" />`
      : '';
    const btnTransfer = metodoPermiteAsociarTransferencia(fila.idMetodo)
      ? `<button type="button" class="pir-auto" onclick="asociarTransferenciaFila('${fila.rowId}')" title="Asociar transferencia pendiente">${txId > 0 ? `Tx #${txId}` : 'Asociar transf.'}</button>`
      : '';
    const delBtn = pagosFilas.length > 1 ? `<button type="button" class="pir-del" title="Quitar" onclick="eliminarFilaPago('${fila.rowId}')">×</button>` : '';
    html += `<div class="pago-input-row">
      <span class="pir-color" style="background:${fila.color}"></span>
      <span class="pir-nombre">${fila.nombre}</span>
      ${refInput}
      <input type="number" min="0" step="0.01" placeholder="$0.00" value="${val}"
             data-rowid="${fila.rowId}" oninput="actualizarPago(this)" onkeydown="manejarKeydownPago(event)" />
      <button type="button" class="pir-auto" onclick="asignarSaldoFilaMetodo('${fila.rowId}')">Saldo</button>
      ${btnTransfer}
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
      let color = '#60a5fa';
      let estado = 'Cta. Cte.';
      if (limiteCta > 0) {
        if (saldoCta > (limiteCta + 0.001)) {
          color = '#fca5a5';
          estado = 'Excedido';
        } else if (saldoCta >= (limiteCta * 0.85)) {
          color = '#fdba74';
          estado = 'Alto';
        } else {
          color = '#86efac';
          estado = 'Disponible';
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

  // Venta directa mantiene precios de mostrador; el resto pasa a mayorista al asignar cliente.
  const esVentaDirecta = String(ventaSeleccionada.venta_id || '').toUpperCase().startsWith('VD');
  const modoAsignar = esVentaDirecta
    ? normalizarModoVentaTicket(ventaSeleccionada.modo_venta || 'minorista', 0)
    : 'mayorista';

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
    const refHtml = referencia
      ? `<div style="font-size:11px;color:#8b95a8;margin-top:2px;">Ref: ${escapeHtmlTicket(referencia)}</div>`
      : '';
    const txHtml = idTransfer > 0
      ? `<div style="font-size:11px;color:#93c5fd;margin-top:2px;">Transferencia: #${idTransfer}</div>`
      : '';
    const detalleHtml = detalle
      ? `<div style="font-size:11px;color:#fbbf24;margin-top:2px;">${escapeHtmlTicket(detalle)}</div>`
      : '';
    return `<div style="display:flex;justify-content:space-between;gap:10px;padding:6px 0;border-bottom:1px solid rgba(148,163,184,.25);">
      <div style="text-align:left;">${nombre}${refHtml}${txHtml}${detalleHtml}</div>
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
  const txt = String(modo || '').toLowerCase().trim();
  if (txt === 'mayorista' || txt === 'minorista') return txt;
  return (parseInt(idCliente || 0, 10) || 0) > 0 ? 'mayorista' : 'minorista';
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
    html: `¿Cancelás el pedido <strong>#${idPedidoPrep}</strong>?<br><small style="color:#94a3b8;">Desaparece de cocina y caja.</small>`,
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
}

// ══ Venta Directa — Modo Legacy ══════════════════════════════
let vdItems = [];                 // array of { codigo, nombre, precio, cantidad, unidad, subtotal, cancelado }
let vdPendienteProducto = null;   // (reservado)
let vdClienteSeleccionado = null;
let vdClientesBusqueda = [];
let timerBusquedaVdCliente = null;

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

function onVdClienteKeydown(ev) {
  if (!ev) return;
  if (ev.key === 'Escape') {
    const lista = document.getElementById('vd-cliente-lista');
    if (lista) lista.style.display = 'none';
    return;
  }
  if (ev.key === 'Enter') {
    ev.preventDefault();
    if (vdClientesBusqueda.length === 1) {
      seleccionarClienteVd(vdClientesBusqueda[0].idCliente);
    }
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
    return `<div onclick="seleccionarClienteVd(${id})"
      style="padding:8px 10px;cursor:pointer;border-bottom:1px solid var(--cj-border);display:flex;justify-content:space-between;gap:8px;align-items:center;"
      onmouseover="this.style.background='rgba(148,163,184,.12)'" onmouseout="this.style.background=''">
      <div>
        <div style="font-weight:600;font-size:13px;">${nombre}</div>
        <div style="font-size:11px;color:var(--cj-muted);">ID #${id}</div>
      </div>
      <div>${badge}</div>
    </div>`;
  }).join('');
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
}

// Agrega un código directo al carrito sin confirmación (EAN-13 o PLU)
async function _vdAgregarCodigo(raw) {
  const code = raw.trim();
  if (!code) return;
  const ean  = vdParsearEAN(code);
  const searchCodigo = ean ? ean.plu : code;
  const peso         = ean ? ean.peso : null;
  const cantidadConsulta = peso !== null && peso > 0 ? peso : 1;

  const res = await api('buscar', { codigo: searchCodigo, modo_venta: 'minorista', cantidad: cantidadConsulta });
  if (!res.success) {
    // Si vino de EAN, reintentar por código de barras (cb) sin mezclar con codProd tipeado.
    if (ean) {
      const resCb = await api('buscar', {
        codigo: ean.plu,
        modo_venta: 'minorista',
        cantidad: cantidadConsulta,
        incluir_cb: 1
      });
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
  const unidad   = String(prod.unidad || 'KG').toUpperCase();
  const cantidad = peso !== null ? peso : 1;
  const subtotal = Math.round(prod.precio * cantidad * 100) / 100;

  vdItems.push({ codigo: prod.codigo, nombre: prod.nombre, precio: prod.precio, cantidad, unidad, subtotal, cancelado: false });
  _vdRenderCart();

  // Flash verde en el último ítem
  const listEl = document.getElementById('vd-cart-list');
  if (listEl && listEl.lastElementChild) {
    const row = listEl.lastElementChild;
    row.style.transition = 'background .25s';
    row.style.background = 'rgba(22,163,74,.28)';
    setTimeout(() => { row.style.background = ''; }, 500);
  }
  const inp = document.getElementById('vd-scan-input');
  if (inp) inp.focus();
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
  // Abrir buscador de productos de una, sin pedir el click en "Buscar".
  setTimeout(function () {
    abrirModalAgregarItemVenta('venta_directa');
  }, 40);
}

function cerrarVentaDirecta() {
  document.getElementById('modal-venta-directa').classList.add('hidden');
  // Devolver foco al scanner principal
  programarFocoScanner(80, true);
}

function onVdScanKeydown(ev) {
  if (!ev || ev.key !== 'Enter') return;
  ev.preventDefault();
  procesarCodigoVd();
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
    // Pre-rellenar si el EAN contenía el peso
    qtyInp.value   = pesoPreRelleno !== null ? pesoPreRelleno.toFixed(3) : '';
  }

  document.getElementById('modal-vd-cantidad').classList.remove('hidden');
  setTimeout(() => { if (qtyInp) { qtyInp.focus(); qtyInp.select(); } }, 80);
}

function onVdQtyKeydown(ev) {
  if (!ev || ev.key !== 'Enter') return;
  ev.preventDefault();
  confirmarVdCantidad();
}

function cancelarVdCantidad() {
  document.getElementById('modal-vd-cantidad').classList.add('hidden');
  vdPendienteProducto = null;
  setTimeout(() => {
    const inp = document.getElementById('vd-scan-input');
    if (inp) inp.focus();
  }, 80);
}

function confirmarVdCantidad() {
  if (!vdPendienteProducto) return;
  const qtyInp = document.getElementById('vd-qty-input');
  const qty    = parseFloat(qtyInp ? qtyInp.value : '0') || 0;

  if (qty <= 0) {
    if (qtyInp) { qtyInp.style.borderColor = 'var(--cj-danger)'; qtyInp.focus(); }
    setTimeout(() => { if (qtyInp) qtyInp.style.borderColor = ''; }, 1000);
    return;
  }

  const prod = vdPendienteProducto;
  const subtotal = Math.round(prod.precio * qty * 100) / 100;

  vdItems.push({
    codigo:    prod.codigo,
    nombre:    prod.nombre,
    precio:    prod.precio,
    cantidad:  qty,
    unidad:    String(prod.unidad || 'KG').toUpperCase(),
    subtotal,
    cancelado: false
  });

  document.getElementById('modal-vd-cantidad').classList.add('hidden');
  vdPendienteProducto = null;
  _vdRenderCart();

  setTimeout(() => {
    const inp = document.getElementById('vd-scan-input');
    if (inp) inp.focus();
  }, 80);
}

function vdCancelarItem(idx) {
  if (idx >= 0 && idx < vdItems.length) {
    vdItems[idx].cancelado = !vdItems[idx].cancelado;
    _vdRenderCart();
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
    if (!q) { document.getElementById('nlDropdown').style.display = 'none'; return; }
    _nlSearchTimer = setTimeout(function() { _nlBuscarProductos(q); }, 280);
  });
  document.getElementById('nlBuscarProd').addEventListener('keydown', function(e) {
    if (e.key === 'Escape') { document.getElementById('nlDropdown').style.display = 'none'; }
    if (e.key === 'Enter') { e.preventDefault(); document.getElementById('nlPeso').focus(); }
  });
  document.getElementById('nlPeso').addEventListener('keydown',   function(e) { if (e.key === 'Enter') { e.preventDefault(); document.getElementById('nlPrecio').focus(); } });
  document.getElementById('nlPrecio').addEventListener('keydown', function(e) { if (e.key === 'Enter') { e.preventDefault(); _nlAgregar(); } });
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
});
</script>

<!-- ══ MODAL: Venta Directa (Modo Legacy) ══ -->
<div class="cj-modal-overlay hidden" id="modal-venta-directa">
  <div class="cj-modal-box vd-modal-box">
    <h2 style="margin-bottom:12px;">&#9889; Venta Directa &mdash; Escaneo</h2>
    <div style="font-size:11px;color:var(--cj-muted);margin-bottom:8px;">
      Escaneá o ingresá PLU y Enter. Cada código agrega el ítem directo al carrito.
    </div>
    <div class="vd-scan-wrap">
      <input id="vd-scan-input" type="text" placeholder="&#128269; Escanear código / PLU + Enter"
             autocomplete="off" onkeydown="onVdScanKeydown(event)" />
      <button type="button" onclick="procesarCodigoVd()" style="padding:10px 14px;border-radius:8px;border:1px solid var(--cj-border);background:var(--cj-surface2);color:var(--cj-text);cursor:pointer;font-size:13px;">Agregar</button>
      <button type="button" onclick="abrirModalAgregarItemVenta('venta_directa')" style="padding:10px 14px;border-radius:8px;border:1px solid #0f766e;background:linear-gradient(135deg,#0f766e 0%,#0d9488 100%);color:#fff;cursor:pointer;font-size:13px;font-weight:700;">Buscar</button>
    </div>

    <div class="vd-cliente-wrap">
      <label>Cliente (opcional &mdash; para cuenta corriente)</label>
      <div class="vd-cliente-search">
        <input id="vd-cliente-buscar" type="text" placeholder="Buscar cliente por nombre, ID o teléfono..."
               autocomplete="off" oninput="onVdBuscarCliente(this.value)" onkeydown="onVdClienteKeydown(event)" />
        <div id="vd-cliente-lista" class="vd-cliente-lista"></div>
      </div>
      <div id="vd-cliente-sel" class="vd-cliente-sel"></div>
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
             onkeydown="onVdQtyKeydown(event)" />
    </div>
    <div class="cj-modal-actions">
      <button class="cj-btn-secondary" onclick="cancelarVdCantidad()">Cancelar</button>
      <button class="cj-btn-primary"   onclick="confirmarVdCantidad()">Agregar al carrito</button>
    </div>
  </div>
</div>

<!-- MODAL: Nuevo lote manual (cajero) -->
<div class="cj-modal-bg" id="modalNuevoLote">
  <div class="cj-modal">
    <div class="cj-modal-header" style="padding:16px 22px;font-size:16px;">
      <div>
        <div id="nlTitulo">➕ Nuevo lote manual</div>
        <div id="nlSubtitulo" style="font-size:13px;color:#64748b;margin-top:4px;">Buscá un producto o escribí el nombre libre. El lote quedará pendiente para procesar al depósito.</div>
      </div>
      <button class="cj-modal-close" onclick="cerrarModalNuevoLoteCajero()">✕</button>
    </div>
    <div class="cj-modal-body">
      <!-- Fila agregar -->
      <div>
        <div style="font-size:12px;color:#94a3b8;margin-bottom:6px;font-weight:600;text-transform:uppercase;letter-spacing:.04em;">Agregar artículo</div>
        <div class="nl-add-row">
          <div style="position:relative;">
            <input type="text" id="nlBuscarProd" placeholder="🔍 Buscar producto o escribir nombre libre..." maxlength="200" autocomplete="off" style="font-size:14px;padding:9px 12px;" />
            <div id="nlDropdown" style="display:none;position:absolute;top:calc(100% + 2px);left:0;right:0;z-index:10001;background:#fff;border:1px solid #94a3b8;border-radius:8px;max-height:280px;overflow-y:auto;box-shadow:0 8px 24px rgba(0,0,0,.18);"></div>
          </div>
          <input type="number" id="nlPeso"   placeholder="KG / UN"  step="0.001" min="0.001" style="font-size:14px;padding:9px 10px;" />
          <input type="number" id="nlPrecio" placeholder="$ Costo"   step="0.01"  min="0"     style="font-size:14px;padding:9px 10px;" />
          <button onclick="_nlAgregar()" style="font-size:14px;padding:9px 16px;">+ Agregar</button>
        </div>
      </div>

      <!-- Header columnas -->
      <div style="display:grid;grid-template-columns:1fr 110px 120px 32px;gap:8px;font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;padding:0 10px;letter-spacing:.04em;">
        <span>Artículo</span><span>KG / UN</span><span>$ Costo u.</span><span></span>
      </div>

      <!-- Lista de ítems con scroll -->
      <div class="nl-items-wrap" style="flex:1;min-height:180px;">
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
          <input type="text" id="aiQuery" placeholder="🔍 Código, nombre o escaneo..." autocomplete="off" oninput="_aiFiltrarRapido(this.value)" onkeydown="if (event.key === 'Enter') { event.preventDefault(); _aiFiltrarRapido(this.value); }" />
          <div class="ai-quick-hint">Tip: si escaneás un código, aparece el producto al instante.</div>
        </div>
        <div class="ai-add-side">
          <label for="aiCantidad" id="aiCantidadLabel" style="display:block;font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#64748b;margin-bottom:6px;">Cantidad (kg)</label>
          <input type="number" id="aiCantidad" min="0.001" step="0.001" value="1.000" oninput="_aiOnCantidadInput()" />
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
