<?php
/**
 * pedidos_preparacion_historial.php
 * Historial de pedidos de preparación (listos / cobrados / cancelados).
 */
include('includes.php');

$hoy = date('Y-m-d');
$desdeDefault = date('Y-m-d', strtotime('-7 days'));
?>

<style>
.pph-badge {
  display: inline-block;
  font-size: 11px;
  font-weight: 700;
  border-radius: 999px;
  padding: 3px 9px;
  line-height: 1.2;
}
.pph-badge-vendido { background: #dcfce7; color: #166534; }
.pph-badge-listo_para_entregar { background: #ffedd5; color: #9a3412; }
.pph-badge-entregado { background: #bbf7d0; color: #14532d; }
.pph-badge-cancelado { background: #fee2e2; color: #991b1b; }
.pph-badge-preparado { background: #dbeafe; color: #1e40af; }
.pph-badge-en_preparacion { background: #ffedd5; color: #9a3412; }
.pph-badge-pendiente { background: #fef9c3; color: #854d0e; }
.pph-items { font-size: 12px; color: #64748b; max-width: 280px; }
.pph-hora { white-space: nowrap; font-variant-numeric: tabular-nums; }
.pph-kpi .inner h3 { font-size: 1.6rem; }
</style>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-history"></i> Historial de preparación</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="pedidos_preparacion">Preparación</a></li>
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
              <label for="pph-desde">Desde</label>
              <input type="date" id="pph-desde" class="form-control" value="<?= htmlspecialchars($desdeDefault, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group col-md-2">
              <label for="pph-hasta">Hasta</label>
              <input type="date" id="pph-hasta" class="form-control" value="<?= htmlspecialchars($hoy, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="form-group col-md-2">
              <label for="pph-estado">Estado</label>
              <select id="pph-estado" class="form-control">
                <option value="todos">Listos / cobrados / cancelados</option>
                <option value="vendido">Cobrados</option>
                <option value="preparado">Listos (sin cobrar)</option>
                <option value="cancelado">Cancelados</option>
              </select>
            </div>
            <div class="form-group col-md-3">
              <label for="pph-q">Buscar</label>
              <input type="text" id="pph-q" class="form-control" placeholder="Código o cliente">
            </div>
            <div class="form-group col-md-3">
              <button type="button" id="pph-btn-buscar" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
              <a href="pedidos_preparacion_cocina" class="btn btn-outline-secondary ml-1"><i class="fas fa-utensils"></i> Cocina</a>
              <a href="pedidos_preparacion_panel" class="btn btn-outline-secondary ml-1"><i class="fas fa-th-large"></i> Panel</a>
            </div>
          </div>
          <p class="mb-0 text-muted small">
            Se filtra por fecha de <strong>listo</strong> (o ingreso si aún no tiene). Acá ves <strong>Inicio</strong> y <strong>Listo</strong> de armado en cocina.
          </p>
        </div>
      </div>

      <div class="row pph-kpi">
        <div class="col-lg-3 col-6">
          <div class="small-box bg-info">
            <div class="inner">
              <h3 id="kpi-total">0</h3>
              <p>Pedidos</p>
            </div>
            <div class="icon"><i class="fas fa-receipt"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-success">
            <div class="inner">
              <h3 id="kpi-vendidos">0</h3>
              <p>Cobrados · <span id="kpi-monto-vendidos">$0,00</span></p>
            </div>
            <div class="icon"><i class="fas fa-check"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-primary">
            <div class="inner">
              <h3 id="kpi-preparados">0</h3>
              <p>Listos sin cobrar</p>
            </div>
            <div class="icon"><i class="fas fa-clock"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-danger">
            <div class="inner">
              <h3 id="kpi-cancelados">0</h3>
              <p>Cancelados</p>
            </div>
            <div class="icon"><i class="fas fa-ban"></i></div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-list"></i> Pedidos</h3>
          <div class="card-tools">
            <span id="pph-contador" class="badge badge-secondary">0</span>
          </div>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
              <thead>
                <tr>
                  <th>Código</th>
                  <th>Cliente</th>
                  <th>Estado</th>
                  <th>Día</th>
                  <th class="pph-hora">Ingreso</th>
                  <th class="pph-hora">Inicio</th>
                  <th class="pph-hora">Listo</th>
                  <th>Duración</th>
                  <th>Ítems</th>
                  <th class="text-right">Total</th>
                  <th>Cajero</th>
                </tr>
              </thead>
              <tbody id="pph-tbody">
                <tr><td colspan="11" class="text-center text-muted py-4">Cargando...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
  </section>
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
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  function fmtHora(ts) {
    var s = String(ts || '');
    if (s.length >= 16) return s.substring(11, 16);
    return '—';
  }

  function fmtFechaCorta(fecha) {
    var s = String(fecha || '').slice(0, 10);
    var parts = s.split('-');
    if (parts.length !== 3) return s || '—';
    return parts[2] + '/' + parts[1] + '/' + parts[0];
  }

  function labelEstado(est) {
    var map = {
      vendido: 'Cobrado',
      listo_para_entregar: 'Listo p/ entregar',
      entregado: 'Entregado',
      cancelado: 'Cancelado',
      preparado: 'Listo',
      en_preparacion: 'En prep.',
      pendiente: 'Pendiente'
    };
    return map[est] || est || '—';
  }

  function fmtDuracion(min) {
    if (min == null || min === '') return '—';
    var m = parseInt(min, 10);
    if (!Number.isFinite(m) || m < 0) return '—';
    if (m < 60) return m + ' min';
    var h = Math.floor(m / 60);
    var r = m % 60;
    return h + 'h ' + r + 'm';
  }

  function qty(n, idUnidad) {
    var v = Number(n) || 0;
    if (parseInt(idUnidad, 10) === 2) {
      return v.toLocaleString('es-AR', { minimumFractionDigits: 0, maximumFractionDigits: 3 }) + ' kg';
    }
    var entero = Math.abs(v - Math.round(v)) < 0.001;
    return (entero ? String(Math.round(v)) : v.toLocaleString('es-AR', { maximumFractionDigits: 2 })) + ' u.';
  }

  function renderItems(p) {
    var det = Array.isArray(p.detalle) ? p.detalle : [];
    if (!det.length) return '<span class="text-muted">Sin ítems</span>';
    var max = 3;
    var lines = det.slice(0, max).map(function (it) {
      return esc(it.nombre || 'Ítem') + ' · ' + qty(it.cantidad, it.idUnidad);
    });
    if (det.length > max) lines.push('+' + (det.length - max) + ' más');
    return '<div class="pph-items">' + lines.join('<br>') + '</div>';
  }

  function setKpis(resumen) {
    resumen = resumen || {};
    document.getElementById('kpi-total').textContent = String(resumen.total || 0);
    document.getElementById('kpi-vendidos').textContent = String(resumen.vendidos || 0);
    document.getElementById('kpi-preparados').textContent = String(resumen.preparados || 0);
    document.getElementById('kpi-cancelados').textContent = String(resumen.cancelados || 0);
    document.getElementById('kpi-monto-vendidos').textContent = money(resumen.monto_vendidos || 0);
    document.getElementById('pph-contador').textContent = String(resumen.total || 0);
  }

  function renderPedidos(lista) {
    var tbody = document.getElementById('pph-tbody');
    if (!lista || !lista.length) {
      tbody.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-4">Sin pedidos en el rango</td></tr>';
      return;
    }
    tbody.innerHTML = lista.map(function (p) {
      var est = String(p.estado || '').toLowerCase();
      var cajero = '';
      if (est === 'vendido') {
        cajero = esc(p.nombre_cajero_cobro || '—');
        if (p.cobrado_at) cajero += '<div class="text-muted small">' + esc(fmtHora(p.cobrado_at)) + '</div>';
      } else {
        cajero = '<span class="text-muted">—</span>';
      }
      return '<tr>'
        + '<td><strong>' + esc(p.codPedido || '#' + p.idPedidoPrep) + '</strong></td>'
        + '<td>' + esc(p.nombreCliente || 'Cliente') + '</td>'
        + '<td><span class="pph-badge pph-badge-' + esc(est) + '">' + esc(labelEstado(est)) + '</span></td>'
        + '<td>' + esc(fmtFechaCorta(p.fechaProgramada || p.fechaAlta)) + '</td>'
        + '<td class="pph-hora">' + esc(fmtHora(p.fechaAlta)) + '</td>'
        + '<td class="pph-hora">' + esc(fmtHora(p.fechaInicioPrep)) + '</td>'
        + '<td class="pph-hora">' + esc(fmtHora(p.fechaPreparado)) + '</td>'
        + '<td>' + esc(fmtDuracion(p.duracion_min)) + '</td>'
        + '<td>' + renderItems(p) + '</td>'
        + '<td class="text-right"><strong>' + money(p.total) + '</strong></td>'
        + '<td>' + cajero + '</td>'
        + '</tr>';
    }).join('');
  }

  async function cargarHistorial() {
    var tbody = document.getElementById('pph-tbody');
    tbody.innerHTML = '<tr><td colspan="11" class="text-center text-muted py-4">Cargando...</td></tr>';

    var params = new URLSearchParams({
      action: 'obtener_historial',
      desde: document.getElementById('pph-desde').value || '',
      hasta: document.getElementById('pph-hasta').value || '',
      estado: document.getElementById('pph-estado').value || 'todos',
      q: document.getElementById('pph-q').value || '',
      limite: '300'
    });

    try {
      var res = await fetch('ctrl/ctrl_pedidos_preparacion.php?' + params.toString(), {
        credentials: 'same-origin'
      });
      var json = await res.json();
      if (!json || !json.success) {
        throw new Error((json && json.error) || 'No se pudo cargar el historial');
      }
      var data = json.data || {};
      setKpis(data.resumen || {});
      renderPedidos(data.pedidos || []);
    } catch (e) {
      setKpis({ total: 0, vendidos: 0, preparados: 0, cancelados: 0, monto_vendidos: 0 });
      tbody.innerHTML = '<tr><td colspan="11" class="text-center text-danger py-4">'
        + esc(e.message || 'Error al cargar') + '</td></tr>';
    }
  }

  document.getElementById('pph-btn-buscar').addEventListener('click', cargarHistorial);
  document.getElementById('pph-q').addEventListener('keydown', function (ev) {
    if (ev.key === 'Enter') {
      ev.preventDefault();
      cargarHistorial();
    }
  });

  cargarHistorial();
})();
</script>
