<?php
/**
 * pedidos_entrega.php — Vista tablet: cola de entregas de mostrador.
 * URL con login:  sistema/pedidos_entrega
 * URL permanente (sin login): sistema/pedidos_entrega?k=TOKEN
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/clases/conexion.php';
require_once __DIR__ . '/clases/pedidosPreparacion.php';

$config = [];
try {
    pedidosPrepAsegurarEntregaConfig($pdo);
    $cfgRow = $pdo->query("SELECT nombre_empresa, COALESCE(entrega_tablet_token,'') AS entrega_tablet_token FROM config WHERE idConfig = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    if ($cfgRow) {
        $config = $cfgRow;
    }
} catch (Exception $e) {
}

$tokenEsperado = trim((string)($config['entrega_tablet_token'] ?? ''));
if ($tokenEsperado === '') {
    $tokenEsperado = entregaLocalTabletToken($pdo);
}
$tokenUrl = trim((string)($_GET['k'] ?? $_GET['tablet_token'] ?? ''));
$modoTablet = ($tokenUrl !== '' && $tokenEsperado !== '' && hash_equals($tokenEsperado, $tokenUrl));
$logueado = !empty($_SESSION['login']['idUsuario']);

if (!$logueado && !$modoTablet) {
    header('Location: login');
    exit;
}

$idUsuario = $logueado ? (int)$_SESSION['login']['idUsuario'] : 0;
$nombreUsuario = $logueado
    ? trim((string)($_SESSION['login']['nombre'] ?? $_SESSION['login']['usuario'] ?? 'Operador'))
    : '';
$nombreEmpresa = htmlspecialchars($config['nombre_empresa'] ?? 'Entregas', ENT_QUOTES, 'UTF-8');
$tabletTokenJs = $modoTablet ? htmlspecialchars($tokenUrl, ENT_QUOTES, 'UTF-8') : '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>Entregas · <?= $nombreEmpresa ?></title>
  <link rel="icon" href="data:,">
  <style>
    :root {
      --bg: #0f172a;
      --card: #1e293b;
      --line: #334155;
      --text: #f1f5f9;
      --muted: #94a3b8;
      --ok: #22c55e;
    }
    * { box-sizing: border-box; }
    html, body {
      margin: 0; padding: 0; min-height: 100%;
      background: var(--bg); color: var(--text);
      font-family: "Segoe UI", system-ui, sans-serif;
      -webkit-tap-highlight-color: transparent;
    }
    .pe-wrap { min-height: 100vh; display: flex; flex-direction: column; }
    .pe-top {
      display: flex; flex-wrap: wrap; align-items: center; gap: 10px 14px;
      padding: 14px 16px; border-bottom: 1px solid var(--line);
      background: #111827; position: sticky; top: 0; z-index: 5;
    }
    .pe-top h1 { margin: 0; font-size: 1.35rem; font-weight: 800; letter-spacing: .02em; }
    .pe-sub { color: var(--muted); font-size: .9rem; }
    .pe-kpi {
      margin-left: auto; display: flex; gap: 10px; align-items: center; flex-wrap: wrap;
    }
    .pe-badge {
      background: #0ea5e9; color: #082f49; font-weight: 800;
      border-radius: 999px; padding: 8px 14px; font-size: 1rem;
      min-height: 44px; display: inline-flex; align-items: center;
    }
    .pe-btn {
      border: 1px solid var(--line); background: #1f2937; color: var(--text);
      border-radius: 10px; padding: 10px 14px; font-size: .95rem; font-weight: 700;
      text-decoration: none; cursor: pointer; min-height: 48px;
      display: inline-flex; align-items: center; gap: 6px;
    }
    .pe-btn:active { transform: scale(.98); }
    .pe-op {
      min-height: 48px; border-radius: 10px; border: 1px solid #475569;
      background: #0f172a; color: #f8fafc; font-size: 1rem; font-weight: 700;
      padding: 8px 12px; min-width: 160px;
    }
    .pe-main { padding: 14px 16px 28px; flex: 1; }
    .pe-grid { display: grid; grid-template-columns: 1fr; gap: 14px; }
    @media (min-width: 900px) {
      .pe-grid { grid-template-columns: 1fr 1fr; }
    }
    .pe-card {
      background: var(--card); border: 1px solid var(--line);
      border-radius: 16px; padding: 16px; display: flex; flex-direction: column; gap: 10px;
    }
    .pe-card-head {
      display: flex; justify-content: space-between; gap: 10px; align-items: flex-start;
    }
    .pe-code { font-size: 1.45rem; font-weight: 800; letter-spacing: .03em; color: #7dd3fc; }
    .pe-espera {
      background: #422006; color: #fde68a; border: 1px solid #a16207;
      border-radius: 10px; padding: 8px 12px; font-weight: 800; font-size: 1rem;
      white-space: nowrap;
    }
    .pe-espera.hot { background: #7f1d1d; color: #fecaca; border-color: #dc2626; }
    .pe-cliente { font-size: 1.2rem; font-weight: 700; }
    .pe-meta { color: var(--muted); font-size: .95rem; line-height: 1.45; }
    .pe-items {
      background: #0f172a; border-radius: 10px; padding: 10px 12px;
      font-size: .95rem; color: #cbd5e1; max-height: 120px; overflow: auto;
    }
    .pe-items div { padding: 3px 0; border-bottom: 1px solid #1e293b; }
    .pe-items div:last-child { border-bottom: 0; }
    .pe-foot {
      display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 4px;
    }
    .pe-total { font-size: 1.35rem; font-weight: 800; color: #facc15; }
    .pe-entregar {
      background: var(--ok); color: #052e16; border: 0; border-radius: 12px;
      padding: 14px 22px; font-size: 1.15rem; font-weight: 900; cursor: pointer;
      min-height: 56px; min-width: 140px;
    }
    .pe-entregar:disabled { opacity: .55; cursor: wait; }
    .pe-empty {
      text-align: center; color: var(--muted); padding: 48px 16px; font-size: 1.15rem;
    }
    .pe-toast {
      position: fixed; bottom: 18px; left: 50%; transform: translateX(-50%);
      background: #166534; color: #dcfce7; padding: 12px 18px; border-radius: 12px;
      font-weight: 700; display: none; z-index: 20; box-shadow: 0 8px 24px rgba(0,0,0,.35);
    }
    .pe-warn {
      background: #7c2d12; color: #ffedd5; padding: 10px 14px; font-weight: 700;
      text-align: center; border-bottom: 1px solid #c2410c;
    }
  </style>
</head>
<body>
<div class="pe-wrap">
  <?php if ($modoTablet && $nombreUsuario === ''): ?>
  <div class="pe-warn" id="pe-warn-op">Elegí el operador que entrega (queda guardado en esta tablet)</div>
  <?php endif; ?>
  <header class="pe-top">
    <div>
      <h1>Entregas</h1>
      <div class="pe-sub"><?= $nombreEmpresa ?><?= $modoTablet ? ' · Tablet' : '' ?></div>
    </div>
    <div class="pe-kpi">
      <?php if ($modoTablet): ?>
      <label class="pe-sub" for="pe-operador">Quién entrega</label>
      <input type="text" id="pe-operador" class="pe-op" placeholder="Tu nombre" maxlength="80"
             value="<?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?>" autocomplete="name" />
      <?php else: ?>
      <span class="pe-sub"><?= htmlspecialchars($nombreUsuario, ENT_QUOTES, 'UTF-8') ?></span>
      <?php endif; ?>
      <span class="pe-badge" id="pe-count">0 pendientes</span>
      <span class="pe-sub" id="pe-refresh">—</span>
      <?php if (!$modoTablet): ?>
      <a class="pe-btn" href="pedidos_entrega_historial">Historial</a>
      <?php endif; ?>
      <button type="button" class="pe-btn" id="pe-btn-fs">Pantalla completa</button>
      <button type="button" class="pe-btn" id="pe-btn-reload">Actualizar</button>
    </div>
  </header>
  <main class="pe-main">
    <div class="pe-grid" id="pe-grid"></div>
    <div class="pe-empty" id="pe-empty" style="display:none;">No hay pedidos listos para entregar</div>
  </main>
</div>
<div class="pe-toast" id="pe-toast"></div>

<script>
(function () {
  const API = 'ctrl/ctrl_pedidos_preparacion.php';
  const TABLET_TOKEN = <?= json_encode($modoTablet ? $tokenUrl : '', JSON_UNESCAPED_UNICODE) ?>;
  const MODO_TABLET = <?= $modoTablet ? 'true' : 'false' ?>;
  const LS_KEY = 'entrega_tablet_operador';
  const grid = document.getElementById('pe-grid');
  const empty = document.getElementById('pe-empty');
  const countEl = document.getElementById('pe-count');
  const refreshEl = document.getElementById('pe-refresh');
  const toast = document.getElementById('pe-toast');
  const opInput = document.getElementById('pe-operador');
  const warnOp = document.getElementById('pe-warn-op');
  let loading = false;
  let delivering = false;

  if (MODO_TABLET && opInput) {
    const saved = localStorage.getItem(LS_KEY) || '';
    if (saved && !opInput.value) opInput.value = saved;
    opInput.addEventListener('change', function () {
      const n = String(opInput.value || '').trim();
      if (n) localStorage.setItem(LS_KEY, n);
      if (warnOp) warnOp.style.display = n ? 'none' : '';
    });
    opInput.addEventListener('input', function () {
      if (warnOp) warnOp.style.display = String(opInput.value || '').trim() ? 'none' : '';
    });
    if (warnOp && String(opInput.value || '').trim()) warnOp.style.display = 'none';
  }

  function nombreOperador() {
    if (MODO_TABLET && opInput) return String(opInput.value || '').trim();
    return <?= json_encode($nombreUsuario, JSON_UNESCAPED_UNICODE) ?>;
  }

  function fmtMoney(n) {
    const v = Number(n) || 0;
    return '$' + v.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function fmtHora(s) {
    if (!s) return '—';
    const d = new Date(String(s).replace(' ', 'T'));
    if (isNaN(d.getTime())) return String(s).slice(11, 16) || String(s);
    return d.toLocaleTimeString('es-AR', { hour: '2-digit', minute: '2-digit' });
  }
  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }
  function showToast(msg) {
    toast.textContent = msg;
    toast.style.display = 'block';
    setTimeout(function () { toast.style.display = 'none'; }, 1800);
  }

  function renderItems(items) {
    if (!items.length) {
      grid.innerHTML = '';
      empty.style.display = '';
      countEl.textContent = '0 pendientes';
      return;
    }
    empty.style.display = 'none';
    countEl.textContent = items.length + (items.length === 1 ? ' pendiente' : ' pendientes');
    grid.innerHTML = items.map(function (it) {
      const idPrep = parseInt(it.idPedidoPrep || 0, 10) || 0;
      const ventaId = String(it.venta_id || '');
      const espera = parseInt(it.espera_min || 0, 10) || 0;
      const hot = espera >= 15 ? ' hot' : '';
      const detalle = Array.isArray(it.detalle) ? it.detalle : [];
      const itemsHtml = detalle.length
        ? detalle.slice(0, 8).map(function (d) {
            const cant = Number(d.cantidad || 0);
            return '<div>' + esc(d.nombre || 'Producto') + ' · ' + cant.toFixed(3).replace(/\.?0+$/, '') + '</div>';
          }).join('') + (detalle.length > 8 ? '<div>… +' + (detalle.length - 8) + ' más</div>' : '')
        : '<div>Sin detalle</div>';
      return '<article class="pe-card">' +
        '<div class="pe-card-head">' +
          '<div class="pe-code">' + esc(it.codPedido || ('#' + (it.numero_venta || ''))) + '</div>' +
          '<div class="pe-espera' + hot + '">' + esc(it.espera_txt || (espera + ' min')) + '</div>' +
        '</div>' +
        '<div class="pe-cliente">' + esc(it.nombreCliente || 'Cliente') + '</div>' +
        '<div class="pe-meta">Cobrado por <strong>' + esc(it.cobrado_por || '-') + '</strong> · ' + fmtHora(it.cobrado_at) + '</div>' +
        '<div class="pe-items">' + itemsHtml + '</div>' +
        '<div class="pe-foot">' +
          '<div class="pe-total">' + fmtMoney(it.total_pagado || it.total || 0) + '</div>' +
          '<button type="button" class="pe-entregar" data-id-prep="' + idPrep + '" data-venta-id="' + esc(ventaId) + '">Entregar</button>' +
        '</div>' +
      '</article>';
    }).join('');

    grid.querySelectorAll('.pe-entregar').forEach(function (btn) {
      btn.addEventListener('click', function () { entregar(btn); });
    });
  }

  async function api(action, body) {
    const fd = new FormData();
    fd.append('action', action);
    if (TABLET_TOKEN) fd.append('tablet_token', TABLET_TOKEN);
    if (body) {
      Object.keys(body).forEach(function (k) {
        if (body[k] != null) fd.append(k, body[k]);
      });
    }
    const res = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
    return res.json();
  }

  async function cargar() {
    if (loading || delivering) return;
    loading = true;
    try {
      const res = await api('obtener_listos_entregar', { limite: 100 });
      if (!res || !res.success) {
        refreshEl.textContent = 'Error al cargar';
        return;
      }
      const items = Array.isArray(res.data?.items) ? res.data.items : [];
      renderItems(items);
      refreshEl.textContent = 'Actualizado ' + new Date().toLocaleTimeString('es-AR', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    } catch (e) {
      refreshEl.textContent = 'Sin conexión';
    } finally {
      loading = false;
    }
  }

  async function entregar(btn) {
    if (delivering) return;
    const op = nombreOperador();
    if (!op) {
      window.alert('Escribí el nombre de quién entrega');
      if (opInput) opInput.focus();
      return;
    }
    if (MODO_TABLET) localStorage.setItem(LS_KEY, op);

    const idPrep = parseInt(btn.getAttribute('data-id-prep') || '0', 10) || 0;
    const ventaId = String(btn.getAttribute('data-venta-id') || '');
    const card = btn.closest('.pe-card');
    const codigo = card ? card.querySelector('.pe-code')?.textContent : '';
    if (!window.confirm('¿Confirmar entrega de ' + (codigo || 'este pedido') + '?\nEntrega: ' + op)) return;

    delivering = true;
    btn.disabled = true;
    btn.textContent = '…';
    try {
      const res = await api('marcar_entregado', {
        idPedidoPrep: idPrep,
        venta_id: ventaId,
        entregado_por_nombre: op,
      });
      if (!res || !res.success) {
        window.alert(res?.error || 'No se pudo marcar entregado');
        btn.disabled = false;
        btn.textContent = 'Entregar';
        return;
      }
      const mins = res.data?.minutos_txt || '';
      showToast('Entregado por ' + op + (mins && mins !== '-' ? ' · ' + mins : ''));
      if (card) card.remove();
      const rest = grid.querySelectorAll('.pe-card').length;
      countEl.textContent = rest + (rest === 1 ? ' pendiente' : ' pendientes');
      if (!rest) empty.style.display = '';
    } catch (e) {
      window.alert('Error de red');
      btn.disabled = false;
      btn.textContent = 'Entregar';
    } finally {
      delivering = false;
    }
  }

  document.getElementById('pe-btn-reload').addEventListener('click', cargar);
  document.getElementById('pe-btn-fs').addEventListener('click', function () {
    if (!document.fullscreenElement) document.documentElement.requestFullscreen?.();
    else document.exitFullscreen?.();
  });

  cargar();
  setInterval(cargar, 5000);
})();
</script>
</body>
</html>
