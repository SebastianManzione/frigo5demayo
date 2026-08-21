<?php
/**
 * pedidos_entrega_historial.php
 * Historial de entregas de mostrador: quién cobró, quién entregó, horarios.
 */
include('includes.php');

$hoy = date('Y-m-d');
$desdeDefault = date('Y-m-d', strtotime('-7 days'));
?>

<style>
.peh-badge {
  display: inline-block; font-size: 11px; font-weight: 700;
  border-radius: 999px; padding: 3px 9px; line-height: 1.2;
}
.peh-badge-listo { background: #ffedd5; color: #9a3412; }
.peh-badge-entregado { background: #dcfce7; color: #166534; }
.peh-hora { white-space: nowrap; font-variant-numeric: tabular-nums; }
.peh-kpi .inner h3 { font-size: 1.55rem; }
.peh-actor { font-size: 13px; line-height: 1.35; }
.peh-actor strong { display: block; color: #1e293b; }
.peh-actor span { color: #64748b; font-size: 12px; }
.peh-row { cursor: pointer; }
.peh-row:hover { background: #f1f5f9 !important; }
.peh-tl { list-style: none; margin: 0; padding: 0; }
.peh-tl li {
  position: relative; padding: 0 0 14px 22px; border-left: 2px solid #e2e8f0; margin-left: 7px;
}
.peh-tl li:last-child { border-left-color: transparent; padding-bottom: 0; }
.peh-tl li::before {
  content: ''; position: absolute; left: -6px; top: 4px; width: 10px; height: 10px;
  border-radius: 50%; background: #cbd5e1; border: 2px solid #fff; box-shadow: 0 0 0 1px #cbd5e1;
}
.peh-tl li.ok::before { background: #16a34a; box-shadow: 0 0 0 1px #16a34a; }
.peh-tl li.pending::before { background: #f59e0b; box-shadow: 0 0 0 1px #f59e0b; }
.peh-tl .peh-tl-label { font-weight: 600; color: #0f172a; }
.peh-tl .peh-tl-at { font-variant-numeric: tabular-nums; color: #334155; }
.peh-tl .peh-tl-extra { display: block; font-size: 12px; color: #64748b; }
.peh-det-table td, .peh-det-table th { font-size: 13px; vertical-align: middle !important; }
.peh-metric {
  border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; background: #f8fafc; height: 100%;
}
.peh-metric .lbl { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .03em; color: #64748b; }
.peh-metric .val { display: block; font-size: 1.25rem; font-weight: 700; color: #0f172a; margin-top: 2px; }
</style>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-hand-holding"></i> Historial de entregas</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="pedidos_entrega">Entregas</a></li>
            <li class="breadcrumb-item active">Historial</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <div class="card card-outline card-secondary">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-filter"></i> Filtros</h3>
        </div>
        <div class="card-body">
          <div class="form-row align-items-end">
            <div class="form-group col-md-2">
              <label for="peh-desde">Desde</label>
              <input type="date" id="peh-desde" class="form-control" value="<?= htmlspecialchars($desdeDefault, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group col-md-2">
              <label for="peh-hasta">Hasta</label>
              <input type="date" id="peh-hasta" class="form-control" value="<?= htmlspecialchars($hoy, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group col-md-2">
              <label for="peh-estado">Estado</label>
              <select id="peh-estado" class="form-control">
                <option value="todos">Listos + entregados</option>
                <option value="entregado">Entregados</option>
                <option value="listo_para_entregar">Pendientes de entrega</option>
              </select>
            </div>
            <div class="form-group col-md-3">
              <label for="peh-q">Buscar</label>
              <input type="text" id="peh-q" class="form-control" placeholder="Código o cliente">
            </div>
            <div class="form-group col-md-3">
              <button type="button" id="peh-btn-buscar" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
              <a href="pedidos_entrega" class="btn btn-success ml-1"><i class="fas fa-tablet-alt"></i> Tablet</a>
            </div>
          </div>
          <p class="mb-0 text-muted small">
            Muestra quién <strong>cobró</strong>, quién <strong>entregó</strong>, el tiempo en <strong>cocina</strong>
            (inicio prep → preparado) y cobro → entrega. Clic en una fila para ver el detalle.
          </p>
        </div>
      </div>

      <div class="row peh-kpi">
        <div class="col-lg-2 col-6">
          <div class="small-box bg-info">
            <div class="inner">
              <h3 id="kpi-total">0</h3>
              <p>Registros</p>
            </div>
            <div class="icon"><i class="fas fa-list"></i></div>
          </div>
        </div>
        <div class="col-lg-2 col-6">
          <div class="small-box bg-warning">
            <div class="inner">
              <h3 id="kpi-listos">0</h3>
              <p>Pendientes · <span id="kpi-monto-listos">$0,00</span></p>
            </div>
            <div class="icon"><i class="fas fa-clock"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-success">
            <div class="inner">
              <h3 id="kpi-entregados">0</h3>
              <p>Entregados · <span id="kpi-monto-entregados">$0,00</span></p>
            </div>
            <div class="icon"><i class="fas fa-check"></i></div>
          </div>
        </div>
        <div class="col-lg-2 col-6">
          <div class="small-box bg-primary">
            <div class="inner">
              <h3 id="kpi-promedio-cocina">—</h3>
              <p>Prom. cocina</p>
            </div>
            <div class="icon"><i class="fas fa-fire"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-secondary">
            <div class="inner">
              <h3 id="kpi-promedio">—</h3>
              <p>Prom. cobro→entrega</p>
            </div>
            <div class="icon"><i class="fas fa-stopwatch"></i></div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-truck"></i> Entregas</h3>
          <div class="card-tools">
            <span id="peh-contador" class="badge badge-secondary">0</span>
          </div>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
              <thead>
                <tr>
                  <th>Pedido</th>
                  <th>Cliente</th>
                  <th>Estado</th>
                  <th>Cobrado por</th>
                  <th class="peh-hora">Hora cobro</th>
                  <th>Entregado por</th>
                  <th class="peh-hora">Hora entrega</th>
                  <th title="Inicio preparación → preparado">Cocina</th>
                  <th title="Cobro → entrega">Cobro→ent.</th>
                  <th class="text-right">Total</th>
                  <th></th>
                </tr>
              </thead>
              <tbody id="peh-tbody">
                <tr><td colspan="11" class="text-center text-muted py-4">Cargando...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
  </section>
</div>

<div class="modal fade" id="peh-modal-detalle" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-scrollable" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="peh-modal-title">Detalle de operación</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body" id="peh-modal-body">
        <div class="text-center text-muted py-4">Cargando...</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';

  function money(n) {
    var v = Number(n) || 0;
    return '$' + v.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function esc(s) {
    return String(s == null ? '' : s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }
  function fmtHora(ts) {
    var s = String(ts || '');
    if (s.length >= 16) return s.substring(11, 16);
    return '—';
  }
  function fmtFecha(ts) {
    var s = String(ts || '').slice(0, 10);
    var p = s.split('-');
    if (p.length !== 3) return '';
    return p[2] + '/' + p[1];
  }
  function fmtFechaHora(ts) {
    var s = String(ts || '');
    if (!s) return '—';
    var f = fmtFecha(s);
    var h = fmtHora(s);
    if (f && h !== '—') return f + ' ' + h;
    if (h !== '—') return h;
    return s;
  }
  function badgeEstado(est) {
    if (est === 'entregado') return '<span class="peh-badge peh-badge-entregado">Entregado</span>';
    return '<span class="peh-badge peh-badge-listo">Listo p/ entregar</span>';
  }
  function cantTxt(n, unidad) {
    var v = Number(n) || 0;
    var s = v.toLocaleString('es-AR', { maximumFractionDigits: 3 });
    unidad = String(unidad || '').trim();
    return unidad ? (s + ' ' + unidad) : s;
  }

  function renderDetalle(it) {
    var timeline = Array.isArray(it.timeline) ? it.timeline : [];
    var detalle = Array.isArray(it.detalle) ? it.detalle : [];
    var tlHtml = timeline.map(function (ev) {
      var ok = !!ev.ok;
      var cls = ok ? 'ok' : 'pending';
      return '<li class="' + cls + '">' +
        '<div class="peh-tl-label">' + esc(ev.label || '') + '</div>' +
        '<div class="peh-tl-at">' + (ok ? esc(fmtFechaHora(ev.at)) : 'Pendiente') + '</div>' +
        (ev.extra ? '<span class="peh-tl-extra">' + esc(ev.extra) + '</span>' : '') +
      '</li>';
    }).join('');

    var detRows = detalle.length
      ? detalle.map(function (d) {
          return '<tr>' +
            '<td>' + esc(d.nombre || 'Producto') + '</td>' +
            '<td class="text-right">' + esc(cantTxt(d.cantidad, d.unidad_simbolo)) + '</td>' +
            '<td class="text-right">' + money(d.precio) + '</td>' +
            '<td class="text-right">' + money(d.subtotal) + '</td>' +
          '</tr>';
        }).join('')
      : '<tr><td colspan="4" class="text-muted text-center">Sin ítems de detalle</td></tr>';

    return '' +
      '<div class="d-flex flex-wrap align-items-center mb-3" style="gap:8px">' +
        '<strong style="font-size:1.15rem">' + esc(it.codPedido || '') + '</strong>' +
        badgeEstado(it.estado) +
        (it.venta_id ? '<span class="badge badge-light border">Venta ' + esc(it.venta_id) + '</span>' : '') +
        (it.tipoPrecio ? '<span class="badge badge-light border">' + esc(it.tipoPrecio) + '</span>' : '') +
      '</div>' +
      '<p class="mb-3"><strong>Cliente:</strong> ' + esc(it.nombreCliente || '—') +
        (it.observaciones ? '<br><span class="text-muted">' + esc(it.observaciones) + '</span>' : '') +
      '</p>' +
      '<div class="row mb-3">' +
        '<div class="col-md-3 col-6 mb-2"><div class="peh-metric"><span class="lbl">Cocina</span><span class="val">' + esc(it.cocina_txt || '—') + '</span></div></div>' +
        '<div class="col-md-3 col-6 mb-2"><div class="peh-metric"><span class="lbl">Cobro→entrega</span><span class="val">' + esc(it.tiempo_txt || '—') + '</span></div></div>' +
        '<div class="col-md-3 col-6 mb-2"><div class="peh-metric"><span class="lbl">Cobró</span><span class="val" style="font-size:1rem">' + esc(it.cobrado_por || '—') + '</span></div></div>' +
        '<div class="col-md-3 col-6 mb-2"><div class="peh-metric"><span class="lbl">Entregó</span><span class="val" style="font-size:1rem">' + esc(it.entregado_por || '—') + '</span></div></div>' +
      '</div>' +
      '<div class="row">' +
        '<div class="col-md-5 mb-3">' +
          '<h6 class="text-muted mb-2"><i class="fas fa-stream"></i> Línea de tiempo</h6>' +
          '<ul class="peh-tl">' + tlHtml + '</ul>' +
        '</div>' +
        '<div class="col-md-7 mb-3">' +
          '<h6 class="text-muted mb-2"><i class="fas fa-box-open"></i> Productos</h6>' +
          '<div class="table-responsive">' +
            '<table class="table table-sm table-striped peh-det-table mb-2">' +
              '<thead><tr><th>Producto</th><th class="text-right">Cant.</th><th class="text-right">Precio</th><th class="text-right">Subtotal</th></tr></thead>' +
              '<tbody>' + detRows + '</tbody>' +
              '<tfoot><tr><th colspan="3" class="text-right">Total</th><th class="text-right">' + money(it.total_pagado || it.total || 0) + '</th></tr></tfoot>' +
            '</table>' +
          '</div>' +
        '</div>' +
      '</div>';
  }

  function mostrarModalEl(modal) {
    if (!modal) return;
    modal.style.display = 'block';
    modal.classList.add('show');
    modal.setAttribute('aria-modal', 'true');
    modal.removeAttribute('aria-hidden');
    document.body.classList.add('modal-open');
    if (!document.getElementById('peh-modal-backdrop')) {
      var bd = document.createElement('div');
      bd.id = 'peh-modal-backdrop';
      bd.className = 'modal-backdrop fade show';
      document.body.appendChild(bd);
    }
  }
  function ocultarModalEl(modal) {
    if (!modal) return;
    modal.classList.remove('show');
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
    modal.removeAttribute('aria-modal');
    document.body.classList.remove('modal-open');
    var bd = document.getElementById('peh-modal-backdrop');
    if (bd && bd.parentNode) bd.parentNode.removeChild(bd);
  }

  // Cerrar modal (botón X / Cerrar / backdrop / Escape)
  document.addEventListener('click', function (ev) {
    var modal = document.getElementById('peh-modal-detalle');
    if (!modal || !modal.classList.contains('show')) return;
    if (ev.target.closest('[data-dismiss="modal"]')) {
      ocultarModalEl(modal);
      return;
    }
    if (ev.target === modal) {
      ocultarModalEl(modal);
    }
  });
  document.addEventListener('keydown', function (ev) {
    if (ev.key !== 'Escape') return;
    var modal = document.getElementById('peh-modal-detalle');
    if (modal && modal.classList.contains('show')) ocultarModalEl(modal);
  });

  function abrirDetalle(idPrep, ventaId, codHint) {
    var modal = document.getElementById('peh-modal-detalle');
    document.getElementById('peh-modal-title').textContent = 'Detalle · ' + (codHint || 'operación');
    document.getElementById('peh-modal-body').innerHTML = '<div class="text-center text-muted py-4"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>';
    mostrarModalEl(modal);

    var fd = new FormData();
    fd.append('action', 'obtener_detalle_entrega');
    if (idPrep) fd.append('idPedidoPrep', String(idPrep));
    if (ventaId) fd.append('venta_id', String(ventaId));

    fetch('ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || !res.success || !res.data) {
          document.getElementById('peh-modal-body').innerHTML =
            '<div class="alert alert-danger mb-0">' + esc(res && res.error ? res.error : 'No se pudo cargar el detalle') + '</div>';
          return;
        }
        var it = res.data;
        document.getElementById('peh-modal-title').textContent = 'Detalle · ' + (it.codPedido || codHint || 'operación');
        document.getElementById('peh-modal-body').innerHTML = renderDetalle(it);
      })
      .catch(function () {
        document.getElementById('peh-modal-body').innerHTML =
          '<div class="alert alert-danger mb-0">Error de red al cargar el detalle</div>';
      });
  }

  function cargar() {
    var desde = document.getElementById('peh-desde').value;
    var hasta = document.getElementById('peh-hasta').value;
    var estado = document.getElementById('peh-estado').value;
    var q = document.getElementById('peh-q').value.trim();
    var tbody = document.getElementById('peh-tbody');
    tbody.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-4">Cargando...</td></tr>';

    var fd = new FormData();
    fd.append('action', 'obtener_historial_entregas');
    fd.append('desde', desde);
    fd.append('hasta', hasta);
    fd.append('estado', estado);
    fd.append('q', q);
    fd.append('limite', '300');

    fetch('ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        if (!res || !res.success) {
          tbody.innerHTML = '<tr><td colspan="11" class="text-center text-danger py-4">' + esc(res?.error || 'Error') + '</td></tr>';
          return;
        }
        var data = res.data || {};
        var items = Array.isArray(data.items) ? data.items : [];
        var resumen = data.resumen || {};

        document.getElementById('kpi-total').textContent = resumen.total || 0;
        document.getElementById('kpi-listos').textContent = resumen.listos || 0;
        document.getElementById('kpi-entregados').textContent = resumen.entregados || 0;
        document.getElementById('kpi-monto-listos').textContent = money(resumen.monto_listos || 0);
        document.getElementById('kpi-monto-entregados').textContent = money(resumen.monto_entregados || 0);
        document.getElementById('kpi-promedio').textContent = resumen.promedio_txt || '—';
        document.getElementById('kpi-promedio-cocina').textContent = resumen.promedio_cocina_txt || '—';
        document.getElementById('peh-contador').textContent = items.length;

        if (!items.length) {
          tbody.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-4">Sin resultados</td></tr>';
          return;
        }

        tbody.innerHTML = items.map(function (it, idx) {
          var cobroDia = fmtFecha(it.cobrado_at);
          var entDia = fmtFecha(it.entregado_at);
          var idPrep = parseInt(it.idPedidoPrep || 0, 10) || 0;
          var ventaId = String(it.venta_id || '');
          return '<tr class="peh-row" data-idx="' + idx + '" data-id-prep="' + idPrep + '" data-venta-id="' + esc(ventaId) + '" data-cod="' + esc(it.codPedido || '') + '">' +
            '<td><strong>' + esc(it.codPedido || '') + '</strong></td>' +
            '<td>' + esc(it.nombreCliente || '') + '</td>' +
            '<td>' + badgeEstado(it.estado) + '</td>' +
            '<td class="peh-actor"><strong>' + esc(it.cobrado_por || '-') + '</strong></td>' +
            '<td class="peh-hora">' + (cobroDia ? '<span class="text-muted">' + cobroDia + '</span> ' : '') + fmtHora(it.cobrado_at) + '</td>' +
            '<td class="peh-actor"><strong>' + esc(it.entregado_por || '—') + '</strong></td>' +
            '<td class="peh-hora">' + (it.entregado_at ? ((entDia ? '<span class="text-muted">' + entDia + '</span> ' : '') + fmtHora(it.entregado_at)) : '—') + '</td>' +
            '<td><strong>' + esc(it.cocina_txt || '—') + '</strong></td>' +
            '<td><strong>' + esc(it.tiempo_txt || '—') + '</strong></td>' +
            '<td class="text-right">' + money(it.total_pagado || it.total || 0) + '</td>' +
            '<td class="text-right"><button type="button" class="btn btn-xs btn-outline-primary peh-btn-ver"><i class="fas fa-search"></i></button></td>' +
          '</tr>';
        }).join('');

        tbody.querySelectorAll('.peh-row').forEach(function (tr) {
          tr.addEventListener('click', function (e) {
            if (e.target.closest('button') && !e.target.closest('.peh-btn-ver')) return;
            abrirDetalle(
              parseInt(tr.getAttribute('data-id-prep') || '0', 10) || 0,
              tr.getAttribute('data-venta-id') || '',
              tr.getAttribute('data-cod') || ''
            );
          });
        });
      })
      .catch(function () {
        tbody.innerHTML = '<tr><td colspan="11" class="text-center text-danger py-4">Error de red</td></tr>';
      });
  }

  document.getElementById('peh-btn-buscar').addEventListener('click', cargar);
  document.getElementById('peh-q').addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); cargar(); }
  });
  cargar();
})();
</script>

<?php include('inc/footer.php'); ?>
