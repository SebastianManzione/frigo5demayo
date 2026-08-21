<?php
/**
 * pedidos_preparacion_cocina.php — Vista de Cocina (sin login)
 * Pantalla dedicada para carniceros: ver pedidos, cambiar estados.
 * URL directa: sistema/pedidos_preparacion_cocina
 */
// Cargamos la conexión directamente (sin includes.php = sin sesión requerida)
require_once __DIR__ . '/clases/conexion.php';

// Obtener config para colores de marca (opcional, con fallback)
$config = [];
try {
    $cfgRow = $pdo->query("SELECT nombre_empresa, colorFondo, colorTexto FROM config LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($cfgRow) $config = $cfgRow;
} catch (Exception $e) {}

$nombreEmpresa = htmlspecialchars($config['nombre_empresa'] ?? 'Cocina');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
  <title>Cocina – <?= $nombreEmpresa ?></title>

  <!-- AdminLTE (incluye Bootstrap 4) -->
  <link rel="stylesheet" href="dist/css/adminlte.min.css">
  <!-- FontAwesome -->
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">

  <style>
    /*  ─── Variables ────────────────────────────────── */
    :root {
      --ck-bg:       #0d1117;
      --ck-surface:  #161b22;
      --ck-border:   #30363d;
      --ck-text:     #e6edf3;
      --ck-muted:    #7d8590;
      --ck-radius:   10px;
      --ck-pending:  #9a6700;
      --ck-prep:     #1f6feb;
      --ck-done:     #1a7f37;
    }

    * { box-sizing: border-box; }
    body {
      background: var(--ck-bg);
      color: var(--ck-text);
      font-family: 'Segoe UI', system-ui, sans-serif;
      margin: 0;
      min-height: 100vh;
    }

    /* ─── Topbar ──────────────────────────────────────── */
    .ck-topbar {
      position: sticky; top: 0; z-index: 100;
      background: var(--ck-surface);
      border-bottom: 1px solid var(--ck-border);
      padding: 0 20px;
      height: 56px;
      display: flex;
      align-items: center;
      gap: 16px;
    }
    .ck-topbar h1 {
      font-size: 18px; font-weight: 700; margin: 0;
      color: var(--ck-text);
    }
    .ck-topbar .sep   { flex: 1; }
    .ck-topbar .meta  { font-size: 12px; color: var(--ck-muted); }
    .ck-topbar .btn-fs {
      background: var(--ck-border); border: none; color: var(--ck-muted);
      border-radius: 6px; padding: 6px 12px; cursor: pointer; font-size: 13px;
    }
    .ck-topbar .btn-fs:hover { color: var(--ck-text); }

    /* Badge de nuevos pedidos (pulsa) */
    .badge-new {
      display: none;
      background: #da3633; color: #fff;
      font-size: 12px; font-weight: 700;
      border-radius: 12px; padding: 3px 10px;
      animation: pulsar 1s ease-in-out infinite;
    }
    @keyframes pulsar {
      0%,100% { opacity: 1; transform: scale(1); }
      50%      { opacity: .7; transform: scale(1.08); }
    }

    /* ─── Área principal ──────────────────────────────── */
    .ck-main {
      padding: 20px;
      max-width: 1600px;
      margin: 0 auto;
    }

    /* ─── Cards de pedido ─────────────────────────────── */
    .ck-card {
      background: var(--ck-surface);
      border: 2px solid var(--ck-border);
      border-radius: var(--ck-radius);
      display: flex;
      flex-direction: column;
      margin-bottom: 20px;
      overflow: hidden;
      transition: border-color .2s;
    }
    /* Colores por estado */
    .ck-card.pendiente      { border-left: 5px solid #e3b341; }
    .ck-card.en_preparacion { border-left: 5px solid #388bfd; }
    .ck-card.preparado      { border-left: 5px solid #3fb950; }

    .ck-card-header {
      padding: 12px 16px;
      display: flex;
      align-items: flex-start;
      gap: 10px;
    }
    .ck-card.pendiente      .ck-card-header { background: rgba(227,179,65,.08); }
    .ck-card.en_preparacion .ck-card-header { background: rgba(56,139,253,.08); }
    .ck-card.preparado      .ck-card-header { background: rgba(63,185,80,.08); }

    .ck-card-cod {
      font-size: 17px; font-weight: 800; letter-spacing: .5px;
    }
    .ck-card-cliente {
      font-size: 14px; color: var(--ck-muted); margin-top: 2px;
    }
    .ck-card-tipo {
      display: inline-block;
      margin-top: 6px;
      font-size: 11px;
      font-weight: 700;
      border-radius: 999px;
      padding: 2px 8px;
      letter-spacing: .3px;
    }
    .ck-card-tipo.minorista { background: #1f2937; color: #cbd5e1; }
    .ck-card-tipo.mayorista { background: #422006; color: #fdba74; }
    .ck-card-hora {
      font-size: 11px; color: var(--ck-muted); margin-left: auto; white-space: nowrap;
    }

    .ck-estado-badge {
      font-size: 11px; font-weight: 700; border-radius: 8px; padding: 3px 9px; white-space: nowrap;
    }
    .estado-pendiente      { background: #3d2b00; color: #e3b341; }
    .estado-en_preparacion { background: #0c2d6b; color: #79c0ff; }
    .estado-preparado      { background: #03340a; color: #56d364; }

    .ck-card-body {
      padding: 10px 16px;
      flex: 1;
    }
    .ck-item-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 6px 0;
      border-bottom: 1px solid rgba(255,255,255,.05);
      font-size: 15px;
      gap: 12px;
    }
    .ck-item-row:last-child { border-bottom: none; }
    .ck-item-nombre  { font-weight: 600; }
    .ck-item-cant    { color: #e3b341; font-weight: 700; font-size: 16px; }
    .ck-item-cant-wrap {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      margin-left: auto;
      flex-shrink: 0;
    }
    .ck-item-edit {
      border: 1px solid var(--ck-border);
      background: #21262d;
      color: #c9d1d9;
      border-radius: 6px;
      padding: 3px 7px;
      font-size: 11px;
      font-weight: 700;
      cursor: pointer;
    }
    .ck-item-edit:hover {
      color: #fff;
      border-color: #58a6ff;
    }

    /* ─── Modal táctil para peso/cantidad ───────────────── */
    .ck-touch-overlay {
      position: fixed;
      inset: 0;
      z-index: 9999;
      background: rgba(0,0,0,.65);
      display: none;
      align-items: center;
      justify-content: center;
      padding: 14px;
    }
    .ck-touch-overlay.show { display: flex; }
    .ck-touch-modal {
      width: min(460px, 100%);
      background: #0f141b;
      border: 1px solid var(--ck-border);
      border-radius: 14px;
      padding: 14px;
      box-shadow: 0 20px 60px rgba(0,0,0,.45);
    }
    .ck-touch-title {
      font-size: 16px;
      font-weight: 800;
      color: #e6edf3;
      margin-bottom: 4px;
    }
    .ck-touch-sub {
      font-size: 12px;
      color: var(--ck-muted);
      margin-bottom: 10px;
    }
    .ck-touch-display {
      width: 100%;
      border: 1px solid var(--ck-border);
      border-radius: 10px;
      background: #161b22;
      color: #fff;
      font-size: 30px;
      font-weight: 800;
      text-align: right;
      padding: 10px 12px;
      margin-bottom: 10px;
      letter-spacing: .5px;
    }
    .ck-touch-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 8px;
      margin-bottom: 10px;
    }
    .ck-touch-key {
      border: 1px solid var(--ck-border);
      background: #1b2430;
      color: #e6edf3;
      border-radius: 10px;
      min-height: 58px;
      font-size: 24px;
      font-weight: 800;
      cursor: pointer;
      user-select: none;
      -webkit-user-select: none;
      touch-action: manipulation;
    }
    .ck-touch-key:active { transform: scale(.98); }
    .ck-touch-key.alt { background: #243142; font-size: 18px; }
    .ck-touch-key.danger { background: #3a1e1e; color: #ffb4b4; }
    .ck-touch-actions {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
    }
    .ck-touch-btn {
      border: none;
      border-radius: 10px;
      min-height: 48px;
      font-size: 17px;
      font-weight: 800;
      cursor: pointer;
      touch-action: manipulation;
    }
    .ck-touch-btn.cancel {
      background: #2b3139;
      color: #c9d1d9;
      border: 1px solid var(--ck-border);
    }
    .ck-touch-btn.ok {
      background: #1f6feb;
      color: #fff;
    }

    .ck-card-obs {
      font-size: 13px; color: var(--ck-muted); font-style: italic;
      padding: 8px 16px;
      border-top: 1px solid var(--ck-border);
    }

    .ck-card-footer {
      padding: 10px 16px;
      border-top: 1px solid var(--ck-border);
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
    }
    .ck-btn {
      border: none; border-radius: 8px; padding: 8px 16px;
      font-size: 13px; font-weight: 700; cursor: pointer;
      display: flex; align-items: center; gap: 6px; transition: filter .15s;
    }
    .ck-btn:hover     { filter: brightness(1.15); }
    .ck-btn:disabled  { opacity: .4; cursor: not-allowed; }

    .btn-en-prep   { background: #1f6feb; color: #fff; }
    .btn-preparado { background: #1a7f37; color: #fff; }
    .btn-cancelar  { background: #21262d; color: var(--ck-muted); border: 1px solid var(--ck-border); }

    /* ─── Animación entrada ───────────────────────────── */
    @keyframes fadeInDown {
      from { opacity: 0; transform: translateY(-14px); }
      to   { opacity: 1; transform: translateY(0); }
    }
    .ck-card.nuevo { animation: fadeInDown .4s ease; }

    /* ─── Estado vacío ────────────────────────────────── */
    .ck-empty {
      text-align: center; color: var(--ck-muted); padding: 80px 20px; font-size: 16px;
    }
    .ck-empty i { font-size: 56px; opacity: .2; display: block; margin-bottom: 16px; }

    /* ─── Columnas responsive ─────────────────────────── */
    .ck-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
      gap: 20px;
      align-items: start;
    }

    /* ─── Sección de historial de preparados ─────────── */
    .ck-preparados-section { margin-top: 30px; }
    .ck-preparados-title {
      font-size: 13px; color: var(--ck-muted); text-transform: uppercase;
      letter-spacing: 1px; margin-bottom: 12px;
    }
  </style>
</head>
<body>

<!-- Topbar -->
<div class="ck-topbar">
  <h1><i class="fas fa-utensils" style="color:#e3b341;margin-right:8px;"></i><?= $nombreEmpresa ?> — Cocina</h1>
  <span class="badge-new" id="badge-new"></span>
  <span class="sep"></span>
  <span class="meta" id="meta-refresh">Actualizando...</span>
  <a href="pedidos_preparacion_panel" class="btn-fs" title="Vista general" style="text-decoration:none;display:inline-flex;align-items:center;">📊 Panel</a>
  <button class="btn-fs" onclick="toggleFullscreen()" title="Pantalla completa">
    <i class="fas fa-expand" id="ico-fs"></i>
  </button>
</div>

<!-- Contenido principal -->
<div class="ck-main">

  <!-- Pedidos activos -->
  <div id="ck-grid" class="ck-grid">
    <div class="ck-empty">
      <i class="fas fa-clock"></i>
      Cargando pedidos...
    </div>
  </div>

  <!-- Preparados recientes (fila inferior) -->
  <div class="ck-preparados-section" id="seccion-preparados" style="display:none;">
    <div class="ck-preparados-title">
      <i class="fas fa-check-circle" style="color:#3fb950;"></i> Preparados (últimos antes de cobro)
    </div>
    <div id="ck-grid-preparados" class="ck-grid"></div>
  </div>

</div>

<!-- Modal táctil: editar peso/cantidad -->
<div class="ck-touch-overlay" id="ck-touch-overlay" onclick="cerrarModalTouchCantidad(event)">
  <div class="ck-touch-modal" onclick="event.stopPropagation()">
    <div class="ck-touch-title" id="ck-touch-title">Editar cantidad</div>
    <div class="ck-touch-sub" id="ck-touch-sub">Ingresá el valor y confirmá</div>
    <div class="ck-touch-display" id="ck-touch-display">0</div>
    <div class="ck-touch-grid">
      <button type="button" class="ck-touch-key" onclick="teclaTouchCantidad('7')">7</button>
      <button type="button" class="ck-touch-key" onclick="teclaTouchCantidad('8')">8</button>
      <button type="button" class="ck-touch-key" onclick="teclaTouchCantidad('9')">9</button>
      <button type="button" class="ck-touch-key" onclick="teclaTouchCantidad('4')">4</button>
      <button type="button" class="ck-touch-key" onclick="teclaTouchCantidad('5')">5</button>
      <button type="button" class="ck-touch-key" onclick="teclaTouchCantidad('6')">6</button>
      <button type="button" class="ck-touch-key" onclick="teclaTouchCantidad('1')">1</button>
      <button type="button" class="ck-touch-key" onclick="teclaTouchCantidad('2')">2</button>
      <button type="button" class="ck-touch-key" onclick="teclaTouchCantidad('3')">3</button>
      <button type="button" class="ck-touch-key alt" onclick="teclaTouchCantidad('0')">0</button>
      <button type="button" class="ck-touch-key alt" onclick="teclaTouchCantidad('.')">.</button>
      <button type="button" class="ck-touch-key danger" onclick="teclaTouchCantidad('del')">⌫</button>
    </div>
    <div class="ck-touch-actions">
      <button type="button" class="ck-touch-btn cancel" onclick="cerrarModalTouchCantidad()">Cancelar</button>
      <button type="button" class="ck-touch-btn ok" onclick="confirmarTouchCantidad()">Guardar</button>
    </div>
  </div>
</div>

<!-- Audio: beep generado en base64 (tono 880Hz, 0.15s) -->
<audio id="ck-beep" preload="auto">
  <source src="data:audio/wav;base64,UklGRlQFAABXQVZFZm10IBAAAAABAAEARKwAAIhYAQACABAAZGF0YTAFAAAAALUA..." type="audio/wav">
</audio>

<!-- jQuery + Bootstrap JS -->
<script src="plugins/jquery/jquery.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>

<script>
/* ── Estado ─────────────────────────────────────────────────────────── */
var pedidosActuales = {};          // { idPedidoPrep: {...} }
var primeraCarga    = true;
var touchCantidadCtx = null;

/* ── Beep programático (Web Audio API) ──────────────────────────────── */
function reproducirBeep() {
  try {
    var ctx = new (window.AudioContext || window.webkitAudioContext)();
    var osc = ctx.createOscillator();
    var gan = ctx.createGain();
    osc.connect(gan);
    gan.connect(ctx.destination);
    osc.type     = 'sine';
    osc.frequency.setValueAtTime(880, ctx.currentTime);
    gan.gain.setValueAtTime(0.6, ctx.currentTime);
    gan.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.4);
    osc.start(ctx.currentTime);
    osc.stop(ctx.currentTime + 0.4);
  } catch (e) {}
}

/* ── Formateo ────────────────────────────────────────────────────────── */
function fmtHora(ts) {
  if (!ts) return '';
  var d = new Date(ts.replace(' ', 'T'));
  return d.toLocaleTimeString('es-AR', { hour: '2-digit', minute: '2-digit' });
}
function fmtFechaCorta(fecha) {
  var s = String(fecha || '').slice(0, 10);
  var parts = s.split('-');
  if (parts.length !== 3) return s;
  return parts[2] + '/' + parts[1] + '/' + parts[0];
}
function hoyISO() {
  var d = new Date();
  return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
}
function etiquetaDiaPedido(p) {
  var fp = String(p.fechaProgramada || p.fechaAlta || '').slice(0, 10);
  if (!fp) return fmtHora(p.fechaAlta);
  if (fp === hoyISO()) return 'Hoy · ' + fmtHora(p.fechaAlta);
  return 'PROGRAMADO · ' + fmtFechaCorta(fp);
}
function etiquetaHorariosPrep(p) {
  var partes = [];
  if (p && p.fechaInicioPrep) partes.push('Inicio ' + fmtHora(p.fechaInicioPrep));
  if (p && p.fechaPreparado) partes.push('Listo ' + fmtHora(p.fechaPreparado));
  return partes.join(' · ');
}
function badgeProgramadoHtml(p) {
  var fp = String(p.fechaProgramada || '').slice(0, 10);
  if (!fp || fp === hoyISO()) return '';
  var parts = fp.split('-');
  var diaSemana = '';
  try {
    var d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
    diaSemana = d.toLocaleDateString('es-AR', { weekday: 'long' });
    diaSemana = diaSemana.charAt(0).toUpperCase() + diaSemana.slice(1);
  } catch (e) {}
  var fechaTxt = fmtFechaCorta(fp);
  var label = diaSemana ? (diaSemana + ' ' + fechaTxt) : fechaTxt;
  return '<div class="ck-badge-programado" style="margin:0 0 10px;padding:10px 14px;border-radius:10px;background:linear-gradient(135deg,#9a3412,#c2410c);color:#fff7ed;font-size:15px;font-weight:900;text-align:center;border:1px solid #fb923c;">📅 PROGRAMADO PARA ' + escHtml(label) + '</div>';
}
function fmtCant(n) {
  return parseFloat(n || 0).toLocaleString('es-AR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
}
function esItemKg(it) {
  var sim = String(it && it.unidad_simbolo ? it.unidad_simbolo : '').trim().toUpperCase();
  if (sim === 'KG' || sim === 'KGS') return true;
  return parseInt(it && it.idUnidad ? it.idUnidad : 0, 10) === 2;
}
function etiquetaUnidadItem(it) {
  return esItemKg(it) ? 'kg' : 'u.';
}
function escHtml(s) {
  return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

/* ── Etiquetas de estado ─────────────────────────────────────────────── */
var LABEL_ESTADO = {
  pendiente:      'Pendiente',
  en_preparacion: 'En preparación',
  preparado:      'Preparado',
};

function labelTipoPrecio(tipo) {
  return tipo === 'mayorista' ? 'Mayorista' : 'Minorista';
}

function pedidoBloqueadoEnCaja(p) {
  if (!p) return '';
  if (parseInt(p.bloqueado_cocina || 0, 10) === 1) {
    var ec = String(p.estado_cobro_venta || '').toLowerCase();
    return ec === 'pagado' ? 'cobrado' : 'caja';
  }
  if (p.venta_id) {
    var ec2 = String(p.estado_cobro_venta || '').toLowerCase();
    if (ec2 === 'pagado') return 'cobrado';
    if (ec2 && ec2 !== 'cancelado') return 'caja';
  }
  return '';
}

/* ── Renderizar una card ─────────────────────────────────────────────── */
function renderCard(p, esNuevo) {
  var itemsHtml = (p.detalle || []).map(function (it) {
    var unidad = etiquetaUnidadItem(it);
    var idDetalle = parseInt(it.idDetalle || 0, 10) || 0;
    var cantidadActual = parseFloat(it.cantidad || 0) || 0;
    var btnEditar = idDetalle > 0
      ? '<button class="ck-item-edit" onclick="editarCantidadItem(' + p.idPedidoPrep + ',' + idDetalle + ',\'' + unidad + '\',' + cantidadActual + ')">' + (unidad === 'kg' ? 'Pesar' : 'Editar') + '</button>'
      : '';
    return '<div class="ck-item-row">'
      + '<span class="ck-item-nombre">' + escHtml(it.nombre) + '</span>'
      + '<span class="ck-item-cant-wrap">'
      +   '<span class="ck-item-cant">' + fmtCant(it.cantidad) + ' ' + unidad + '</span>'
      +   btnEditar
      + '</span>'
      + '</div>';
  }).join('');

  var obsHtml = p.observaciones
    ? '<div class="ck-card-obs"><i class="fas fa-comment-alt" style="margin-right:5px;"></i>' + escHtml(p.observaciones) + '</div>'
    : '';

  // Botones según estado
  var btnsHtml = '';
  if (p.estado === 'pendiente') {
    btnsHtml = '<button class="ck-btn btn-en-prep" onclick="cambiarEstado(' + p.idPedidoPrep + ',\'en_preparacion\')">'
      + '<i class="fas fa-fire"></i> Empezar preparación'
      + '</button>';
  } else if (p.estado === 'en_preparacion') {
    btnsHtml = '<button class="ck-btn btn-preparado" onclick="cambiarEstado(' + p.idPedidoPrep + ',\'preparado\')">'
      + '<i class="fas fa-check"></i> Listo para cajero'
      + '</button>'
      + '<button class="ck-btn btn-cancelar" onclick="cambiarEstado(' + p.idPedidoPrep + ',\'pendiente\')">'
      + 'Volver a pendiente'
      + '</button>';
  } else if (p.estado === 'preparado') {
    var bloqueoCaja = pedidoBloqueadoEnCaja(p);
    if (bloqueoCaja === 'cobrado') {
      btnsHtml = '<div class="ck-card-obs" style="margin:0;color:#56d364;">✓ Cobrado en caja</div>';
    } else if (bloqueoCaja === 'caja') {
      btnsHtml = '<div class="ck-card-obs" style="margin:0;color:#79c0ff;">En caja — no se puede volver a preparación</div>';
    } else {
      btnsHtml = '<button class="ck-btn btn-cancelar" onclick="cambiarEstado(' + p.idPedidoPrep + ',\'en_preparacion\')">'
        + '<i class="fas fa-undo"></i> Volver a preparación'
        + '</button>';
    }
  }

  return '<div class="ck-card ' + p.estado + (esNuevo ? ' nuevo' : '') + (parseInt(p.es_programado || 0, 10) === 1 ? ' programado' : '') + '" id="card-' + p.idPedidoPrep + '">'
    + '<div class="ck-card-header">'
    +   '<div>'
    +     '<div class="d-flex align-items-center gap-2" style="gap:8px;">'
    +       '<span class="ck-card-cod">' + escHtml(p.codPedido) + '</span>'
    +       '<span class="ck-estado-badge estado-' + p.estado + '">' + escHtml(LABEL_ESTADO[p.estado] || p.estado) + '</span>'
    +     '</div>'
    +     '<div class="ck-card-cliente"><i class="fas fa-user" style="margin-right:4px;"></i>' + escHtml(p.nombreCliente) + '</div>'
    +     '<div class="ck-card-tipo ' + (p.tipoPrecio === 'mayorista' ? 'mayorista' : 'minorista') + '"><i class="fas fa-tags" style="margin-right:4px;"></i>' + labelTipoPrecio(p.tipoPrecio) + '</div>'
    +   '</div>'
    +   '<span class="ck-card-hora" style="' + (parseInt(p.es_programado || 0, 10) === 1 ? 'color:#fbbf24;font-weight:800;' : '') + '"><i class="fas fa-calendar-day" style="margin-right:4px;"></i>' + escHtml(etiquetaDiaPedido(p)) + '</span>'
    + '</div>'
    + (etiquetaHorariosPrep(p) ? '<div style="font-size:12px;color:#94a3b8;margin:2px 0 4px;"><i class="fas fa-clock" style="margin-right:4px;"></i>' + escHtml(etiquetaHorariosPrep(p)) + '</div>' : '')
    + badgeProgramadoHtml(p)
    + '<div class="ck-card-body">' + itemsHtml + '</div>'
    + obsHtml
    + '<div class="ck-card-footer">' + btnsHtml + '</div>'
    + '</div>';
}

/* ── Render de grillas ───────────────────────────────────────────────── */
function renderGrillas(pedidos) {
  var activos    = pedidos.filter(function (p) { return p.estado !== 'preparado'; });
  var preparados = pedidos.filter(function (p) { return p.estado === 'preparado'; });

  var grid = document.getElementById('ck-grid');
  if (activos.length === 0) {
    grid.innerHTML = '<div class="ck-empty" style="grid-column:1/-1;">'
      + '<i class="fas fa-check-double"></i>Sin pedidos pendientes</div>';
  } else {
    grid.innerHTML = activos.map(function (p) {
      var esNuevo = !pedidosActuales[p.idPedidoPrep];
      return renderCard(p, esNuevo);
    }).join('');
  }

  var secPrep  = document.getElementById('seccion-preparados');
  var gridPrep = document.getElementById('ck-grid-preparados');
  if (preparados.length > 0) {
    gridPrep.innerHTML = preparados.map(function (p) { return renderCard(p, false); }).join('');
    secPrep.style.display = '';
  } else {
    secPrep.style.display = 'none';
    gridPrep.innerHTML = '';
  }
}

/* ── Polling principal ───────────────────────────────────────────────── */
function cargarPedidos() {
  fetch('ctrl/ctrl_pedidos_preparacion.php?action=obtener_pedidos')
    .then(function (r) { return r.json(); })
    .then(function (res) {
      if (!res.success) return;
      var pedidos = res.data || [];

      // Detectar pedidos nuevos
      var hayNuevos = false;
      pedidos.forEach(function (p) {
        if (!pedidosActuales[p.idPedidoPrep]) {
          if (!primeraCarga) hayNuevos = true;
        }
      });

      // Reconstruir mapa
      var nuevoMapa = {};
      pedidos.forEach(function (p) { nuevoMapa[p.idPedidoPrep] = p; });
      pedidosActuales = nuevoMapa;

      renderGrillas(pedidos);

      if (hayNuevos) {
        reproducirBeep();
        var badge = document.getElementById('badge-new');
        badge.textContent  = '¡Nuevo pedido!';
        badge.style.display = 'inline-block';
        setTimeout(function () { badge.style.display = 'none'; }, 4000);
      }

      primeraCarga = false;

      // Timestamp
      var ahora = new Date().toLocaleTimeString('es-AR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
      document.getElementById('meta-refresh').textContent = 'Última actualización: ' + ahora;
    })
    .catch(function () {
      document.getElementById('meta-refresh').textContent = 'Sin conexión con el servidor';
    });
}

/* ── Cambiar estado ──────────────────────────────────────────────────── */
function cambiarEstado(idPedidoPrep, nuevoEstado) {
  var card = document.getElementById('card-' + idPedidoPrep);
  if (card) {
    var btns = card.querySelectorAll('.ck-btn');
    btns.forEach(function (b) { b.disabled = true; });
  }

  var fd = new FormData();
  fd.append('action',       'cambiar_estado');
  fd.append('idPedidoPrep', idPedidoPrep);
  fd.append('estado',       nuevoEstado);

  fetch('ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fd })
    .then(function (r) { return r.json(); })
    .then(function (res) {
      if (res.success) {
        // Actualizar en el mapa local y re-render
        if (pedidosActuales[idPedidoPrep]) {
          pedidosActuales[idPedidoPrep].estado = nuevoEstado;
          if (nuevoEstado === 'en_preparacion') {
            if (!pedidosActuales[idPedidoPrep].fechaInicioPrep) {
              pedidosActuales[idPedidoPrep].fechaInicioPrep = new Date().toISOString().replace('T', ' ').slice(0, 19);
            }
            pedidosActuales[idPedidoPrep].fechaPreparado = null;
          } else if (nuevoEstado === 'preparado') {
            pedidosActuales[idPedidoPrep].fechaPreparado = new Date().toISOString().replace('T', ' ').slice(0, 19);
          } else if (nuevoEstado === 'pendiente') {
            pedidosActuales[idPedidoPrep].fechaInicioPrep = null;
            pedidosActuales[idPedidoPrep].fechaPreparado = null;
          }
        }
        renderGrillas(Object.values(pedidosActuales));
      }
    })
    .catch(function () {
      // Re-habilitar botones si falla
      if (card) {
        var btns = card.querySelectorAll('.ck-btn');
        btns.forEach(function (b) { b.disabled = false; });
      }
    });
}

/* ── Editar cantidad/peso por ítem ───────────────────────────────────── */
function editarCantidadItem(idPedidoPrep, idDetalle, unidad, cantidadActual) {
  var esKg = String(unidad || '').toLowerCase() === 'kg';
  var titulo = esKg ? 'Ingresar peso (kg)' : 'Ingresar unidades';
  var subtitulo = esKg ? 'Tip: usá punto decimal para gramos (ej: 2.350)' : 'Solo números enteros';
  var valorInicial = String(parseFloat(cantidadActual || 0) || 0).replace(',', '.');

  touchCantidadCtx = {
    idPedidoPrep: parseInt(idPedidoPrep || 0, 10) || 0,
    idDetalle: parseInt(idDetalle || 0, 10) || 0,
    unidad: esKg ? 'kg' : 'u.',
    valor: valorInicial,
    reemplazarAlEscribir: true,
  };

  var titleEl = document.getElementById('ck-touch-title');
  var subEl = document.getElementById('ck-touch-sub');
  if (titleEl) titleEl.textContent = titulo;
  if (subEl) subEl.textContent = subtitulo;
  actualizarDisplayTouchCantidad();
  var overlay = document.getElementById('ck-touch-overlay');
  if (overlay) overlay.classList.add('show');
}

function actualizarDisplayTouchCantidad() {
  var display = document.getElementById('ck-touch-display');
  if (!display) return;
  var v = touchCantidadCtx && typeof touchCantidadCtx.valor === 'string' ? touchCantidadCtx.valor : '';
  if (!v) v = '0';
  display.textContent = v;
}

function teclaTouchCantidad(tecla) {
  if (!touchCantidadCtx) return;
  var v = String(touchCantidadCtx.valor || '');
  var reemplazar = !!touchCantidadCtx.reemplazarAlEscribir;

  if (tecla === 'del') {
    if (reemplazar) {
      touchCantidadCtx.valor = '0';
      touchCantidadCtx.reemplazarAlEscribir = false;
      actualizarDisplayTouchCantidad();
      return;
    }
    touchCantidadCtx.valor = v.length > 1 ? v.slice(0, -1) : '0';
    actualizarDisplayTouchCantidad();
    return;
  }

  if (tecla === '.') {
    if (touchCantidadCtx.unidad !== 'kg') {
      return;
    }
    if (!reemplazar && v.indexOf('.') !== -1) {
      return;
    }
    touchCantidadCtx.valor = reemplazar ? '0.' : ((v === '' ? '0' : v) + '.');
    touchCantidadCtx.reemplazarAlEscribir = false;
    actualizarDisplayTouchCantidad();
    return;
  }

  if (/^\d$/.test(tecla)) {
    if (reemplazar) {
      touchCantidadCtx.valor = tecla;
      touchCantidadCtx.reemplazarAlEscribir = false;
      actualizarDisplayTouchCantidad();
      return;
    }
    if (v === '0') v = '';
    touchCantidadCtx.valor = v + tecla;
    actualizarDisplayTouchCantidad();
  }
}

function cerrarModalTouchCantidad(ev) {
  if (ev && ev.target && ev.target.id !== 'ck-touch-overlay') {
    return;
  }
  var overlay = document.getElementById('ck-touch-overlay');
  if (overlay) overlay.classList.remove('show');
  touchCantidadCtx = null;
}

function confirmarTouchCantidad() {
  if (!touchCantidadCtx) return;

  var txt = String(touchCantidadCtx.valor || '').trim().replace(',', '.');
  var cantidad = parseFloat(txt);
  if (!isFinite(cantidad) || cantidad <= 0) {
    window.alert('Cantidad inválida');
    return;
  }
  if (touchCantidadCtx.unidad !== 'kg') {
    cantidad = Math.round(cantidad);
    if (cantidad <= 0) {
      window.alert('Las unidades deben ser mayores a cero');
      return;
    }
  }

  var idPedidoPrep = touchCantidadCtx.idPedidoPrep;
  var idDetalle = touchCantidadCtx.idDetalle;
  cerrarModalTouchCantidad();

  var fd = new FormData();
  fd.append('action', 'actualizar_item_cantidad');
  fd.append('idPedidoPrep', idPedidoPrep);
  fd.append('idDetalle', idDetalle);
  fd.append('cantidad', cantidad.toFixed(3));

  fetch('ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fd })
    .then(function (r) { return r.json(); })
    .then(function (res) {
      if (!res.success) {
        window.alert(res.error || 'No se pudo actualizar la cantidad');
        return;
      }
      cargarPedidos();
    })
    .catch(function () {
      window.alert('Error de red al actualizar la cantidad');
    });
}

/* ── Pantalla completa ───────────────────────────────────────────────── */
function toggleFullscreen() {
  if (!document.fullscreenElement) {
    document.documentElement.requestFullscreen().catch(function () {});
    document.getElementById('ico-fs').className = 'fas fa-compress';
  } else {
    document.exitFullscreen();
    document.getElementById('ico-fs').className = 'fas fa-expand';
  }
}

/* ── Iniciar ─────────────────────────────────────────────────────────── */
cargarPedidos();
setInterval(cargarPedidos, 5000);
</script>
</body>
</html>
