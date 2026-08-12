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
            Muestra quién <strong>cobró</strong>, quién <strong>entregó</strong> y el tiempo entre cobro y entrega.
          </p>
        </div>
      </div>

      <div class="row peh-kpi">
        <div class="col-lg-3 col-6">
          <div class="small-box bg-info">
            <div class="inner">
              <h3 id="kpi-total">0</h3>
              <p>Registros</p>
            </div>
            <div class="icon"><i class="fas fa-list"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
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
        <div class="col-lg-3 col-6">
          <div class="small-box bg-secondary">
            <div class="inner">
              <h3 id="kpi-promedio">—</h3>
              <p>Tiempo promedio cobro→entrega</p>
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
                  <th>Tiempo</th>
                  <th class="text-right">Total</th>
                </tr>
              </thead>
              <tbody id="peh-tbody">
                <tr><td colspan="9" class="text-center text-muted py-4">Cargando...</td></tr>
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
  function badgeEstado(est) {
    if (est === 'entregado') return '<span class="peh-badge peh-badge-entregado">Entregado</span>';
    return '<span class="peh-badge peh-badge-listo">Listo p/ entregar</span>';
  }

  function cargar() {
    var desde = document.getElementById('peh-desde').value;
    var hasta = document.getElementById('peh-hasta').value;
    var estado = document.getElementById('peh-estado').value;
    var q = document.getElementById('peh-q').value.trim();
    var tbody = document.getElementById('peh-tbody');
    tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Cargando...</td></tr>';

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
          tbody.innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4">' + esc(res?.error || 'Error') + '</td></tr>';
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
        document.getElementById('peh-contador').textContent = items.length;

        if (!items.length) {
          tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Sin resultados</td></tr>';
          return;
        }

        tbody.innerHTML = items.map(function (it) {
          var cobroDia = fmtFecha(it.cobrado_at);
          var entDia = fmtFecha(it.entregado_at);
          return '<tr>' +
            '<td><strong>' + esc(it.codPedido || '') + '</strong></td>' +
            '<td>' + esc(it.nombreCliente || '') + '</td>' +
            '<td>' + badgeEstado(it.estado) + '</td>' +
            '<td class="peh-actor"><strong>' + esc(it.cobrado_por || '-') + '</strong></td>' +
            '<td class="peh-hora">' + (cobroDia ? '<span class="text-muted">' + cobroDia + '</span> ' : '') + fmtHora(it.cobrado_at) + '</td>' +
            '<td class="peh-actor"><strong>' + esc(it.entregado_por || '—') + '</strong></td>' +
            '<td class="peh-hora">' + (it.entregado_at ? ((entDia ? '<span class="text-muted">' + entDia + '</span> ' : '') + fmtHora(it.entregado_at)) : '—') + '</td>' +
            '<td><strong>' + esc(it.tiempo_txt || '—') + '</strong></td>' +
            '<td class="text-right">' + money(it.total_pagado || it.total || 0) + '</td>' +
          '</tr>';
        }).join('');
      })
      .catch(function () {
        tbody.innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4">Error de red</td></tr>';
      });
  }

  document.getElementById('peh-btn-buscar').addEventListener('click', cargar);
  document.getElementById('peh-q').addEventListener('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); cargar(); }
  });
  cargar();
})();
</script>
