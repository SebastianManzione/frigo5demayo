<?php

if (!function_exists('fmtMoneySimple')) {
  function fmtMoneySimple($value)
  {
    return '$' . number_format((float)$value, 2, ',', '.');
  }
}

if (!function_exists('buildQuery')) {
  function buildQuery(array $base, array $extra = [])
  {
    return http_build_query(array_merge($base, $extra));
  }
}

if (!function_exists('sqlCondicionTipoTurno')) {
  function sqlCondicionTipoTurno($alias, $tipoFiltro)
  {
    $a = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$alias);
    if ($a === '') {
      $a = 't';
    }
    if ($tipoFiltro === 'admin') {
      return "COALESCE($a.tipo_turno,'cajero') = 'admin_buzon'";
    }
    if ($tipoFiltro === 'todos') {
      return "COALESCE($a.tipo_turno,'cajero') IN ('cajero','admin_buzon')";
    }
    return "COALESCE($a.tipo_turno,'cajero') = 'cajero'";
  }
}

if (!function_exists('fmtDateLabel')) {
  function fmtDateLabel($value)
  {
    if (!$value) {
      return '-';
    }

    $ts = strtotime((string)$value);
    if ($ts === false) {
      return (string)$value;
    }

    return date('d/m/Y', $ts);
  }
}

function cajaReportesNavTabs(string $activa, array $queryActual = [], array $queryHistorica = [])
{
  $qsActual = $queryActual !== [] ? ('?' . http_build_query($queryActual)) : '';
  $qsHistorica = $queryHistorica !== [] ? ('?' . http_build_query($queryHistorica)) : '';
  $clsActual = $activa === 'actual' ? 'btn-success' : 'btn-outline-success';
  $clsHistorica = $activa === 'historica' ? 'btn-primary' : 'btn-outline-primary';
  ?>
  <div class="mb-3">
    <div class="btn-group" role="group" aria-label="Tipo de reporte de caja">
      <a class="btn <?= $clsActual ?>" href="caja_actual<?= htmlspecialchars($qsActual) ?>">
        <i class="fas fa-cash-register"></i> Caja actual
      </a>
      <a class="btn <?= $clsHistorica ?>" href="caja_historica<?= htmlspecialchars($qsHistorica) ?>">
        <i class="fas fa-history"></i> Caja histórica
      </a>
    </div>
  </div>
  <?php
}

function cajaReportesEstilos()
{
  ?>
  <style>
    .caja-diaria-hero {
      border-radius: 12px;
      background: linear-gradient(135deg, #f7fbff 0%, #eef7f1 100%);
      border: 1px solid #d6e9dd;
      padding: 1rem 1.25rem;
      margin-bottom: 1rem;
    }
    .caja-diaria-kpi {
      border: 1px solid #e6eaef;
      border-radius: 12px;
      padding: .85rem 1rem;
      background: #fff;
      height: 100%;
      box-shadow: 0 1px 2px rgba(0,0,0,.04);
    }
    .caja-diaria-kpi small {
      display: block;
      color: #6c757d;
      text-transform: uppercase;
      letter-spacing: .04em;
      font-size: .72rem;
    }
    .caja-diaria-kpi strong {
      display: block;
      font-size: 1.35rem;
      line-height: 1.2;
      color: #1f2d3d;
      margin-top: .2rem;
    }
    .caja-diaria-metodo-nav {
      display: flex;
      flex-wrap: wrap;
      gap: .5rem;
      margin-bottom: 1rem;
    }
    .caja-diaria-metodo-nav a {
      border-radius: 999px;
    }
    .small-box h3 {
      font-size: 1.15rem;
      line-height: 1.2;
      word-break: break-word;
    }
    .caja-actual-card {
      border-radius: 12px;
      border: 2px solid #28a745;
      background: #f4fff7;
      margin-bottom: 1rem;
    }
    .caja-actual-card .caja-diaria-kpi strong {
      font-size: 1.55rem;
    }
    .caja-diaria-empty {
      border: 1px dashed #c7d4df;
      border-radius: 12px;
      padding: 1rem;
      background: #fbfcfd;
    }
    .reporte-filtro-form .reporte-filtro-item {
      display: flex;
      flex-direction: column;
      height: 100%;
      margin-bottom: 1rem;
    }
    .reporte-filtro-form .reporte-filtro-item label {
      margin-bottom: .35rem;
    }
    .reporte-filtro-form .reporte-filtro-help {
      display: block;
      min-height: 1rem;
      margin-top: .35rem;
      line-height: 1.1;
    }
    .reporte-filtro-form .reporte-filtro-actions {
      display: flex;
      align-items: flex-start;
      gap: .35rem;
      padding-top: 1.95rem;
      margin-bottom: 1rem;
    }
  </style>
  <?php
}
