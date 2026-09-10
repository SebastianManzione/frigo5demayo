<?php include('includes.php');
require_once dirname(__DIR__) . '/config_db_runtime.php';
require_once __DIR__ . '/inc/caja_turno_totales.php';
require_once __DIR__ . '/inc/caja_reportes_common.php';

try {
  $pdoCaja = frigoDbRuntimePdo();
} catch (Exception $e) {
  $pdoCaja = null;
}

$desde = isset($_GET['desde']) && $_GET['desde'] !== '' ? (string)$_GET['desde'] : date('Y-m-01');
$hasta = isset($_GET['hasta']) && $_GET['hasta'] !== '' ? (string)$_GET['hasta'] : date('Y-m-d');
$fechaDiario = isset($_GET['fecha_diario']) && $_GET['fecha_diario'] !== '' ? (string)$_GET['fecha_diario'] : date('Y-m-d');
$estado = isset($_GET['estado']) ? strtolower(trim((string)$_GET['estado'])) : 'todos';
$codigoMetodoFiltro = strtolower(trim((string)($_GET['codigo_metodo'] ?? '')));
$vistaReporte = strtolower(trim((string)($_GET['vista'] ?? 'historica')));
if (!in_array($vistaReporte, ['actual', 'historica'], true)) {
  $vistaReporte = 'historica';
}
$tipoTurnoFiltro = isset($_GET['tipo_turno']) ? strtolower(trim((string)$_GET['tipo_turno'])) : 'cajero';
if (!in_array($tipoTurnoFiltro, ['cajero', 'admin', 'todos'], true)) {
  $tipoTurnoFiltro = 'cajero';
}

$fechaDiarioDesdeSql = $fechaDiario . ' 00:00:00';
$fechaDiarioHastaSql = $fechaDiario . ' 23:59:59';
$rolActual = (int)($_SESSION['login']['rol'] ?? 0);
$idUsuarioActual = (int)($_SESSION['login']['idUsuario'] ?? 0);
$puedeVerTodosCajeros = ($rolActual === 22);
$idCajeroEnQuery = array_key_exists('id_cajero', $_GET);
$idCajeroFiltro = $idCajeroEnQuery ? (int)$_GET['id_cajero'] : $idUsuarioActual;
if (!$puedeVerTodosCajeros) {
  $idCajeroFiltro = $idUsuarioActual;
  $tipoTurnoFiltro = 'cajero';
}

$errores = [];
$metodoInfo = null;
$operaciones = [];
$movimientosMetodo = [];
$metodosPagoFiltro = [];
$resumenTurnos = [];
$detalleEsCajaActual = false;
$totales = [
  'operaciones' => 0,
  'monto' => 0.0,
  'monto_nc' => 0.0,
  'monto_neto' => 0.0,
  'turnos' => 0,
  'cajeros' => 0,
];

$filtrosBase = [
  'desde' => $desde,
  'hasta' => $hasta,
  'fecha_diario' => $fechaDiario,
  'estado' => $estado,
  'id_cajero' => $idCajeroFiltro,
  'codigo_metodo' => $codigoMetodoFiltro,
  'vista' => $vistaReporte,
  'tipo_turno' => $tipoTurnoFiltro,
];

if ($codigoMetodoFiltro === '') {
  $errores[] = 'Debe indicar un metodo para ver el detalle.';
}

if ($pdoCaja && empty($errores)) {
  try {
    $metodosPagoFiltro = $pdoCaja->query("SELECT codigo, nombre
                                          FROM balmanz_metodos_pago
                                          WHERE activo = 1
                                          ORDER BY orden_visual ASC, nombre ASC")->fetchAll() ?: [];

    $stmtMetodo = $pdoCaja->prepare("SELECT codigo, nombre
                                     FROM balmanz_metodos_pago
                                     WHERE LOWER(TRIM(codigo)) = :codigo
                                     LIMIT 1");
    $stmtMetodo->execute([':codigo' => $codigoMetodoFiltro]);
    $metodoInfo = $stmtMetodo->fetch();

    $codigosFiltro = cajaCodigosExactosDeFiltro($codigoMetodoFiltro, (string)($metodoInfo['nombre'] ?? ''));
    $idCajeroConsulta = $idCajeroFiltro > 0 ? $idCajeroFiltro : (!$puedeVerTodosCajeros ? $idUsuarioActual : 0);
    $turnoAbiertoMetodo = $idCajeroConsulta > 0 ? cajaTurnoAbiertoDeCajeroPdo($pdoCaja, $idCajeroConsulta) : null;
    $detalleEsCajaActual = ($vistaReporte === 'actual' && is_array($turnoAbiertoMetodo));
    $sqlTipoTurno = sqlCondicionTipoTurno('t', $detalleEsCajaActual ? 'cajero' : $tipoTurnoFiltro);
    $estadoAplicadoSql = cajaSqlEqTexto('vp.estado', "'aplicado'");
    $codigoPagoExpr = 'LOWER(TRIM(' . cajaSqlCoalesceTexto(['mp.codigo', "''"]) . '))';
    $sqlMetodoPagos = $codigosFiltro !== []
      ? (' AND ' . cajaSqlInTexto($codigoPagoExpr, $codigosFiltro))
      : '';
    $sqlMetodoMovs = $sqlMetodoPagos;
    if (cajaEsFamiliaMetodo($codigoMetodoFiltro, (string)($metodoInfo['nombre'] ?? ''), 'efectivo')) {
      $sqlMetodoMovs = ' AND (' . cajaSqlInTexto($codigoPagoExpr, $codigosFiltro)
        . ' OR (m.id_metodo_pago IS NULL AND NOT (' . cajaSqlWhereMovimientoNotaCredito('m') . ')))';
    }

    $paramsScope = [];
    $sqlScopeTurno = '';
    $sqlScopeFechaPagos = '';
    $sqlScopeFechaMovs = '';
    if ($detalleEsCajaActual) {
      $sqlScopeTurno = ' AND t.id_turno_caja = :idTurnoAbierto';
      $paramsScope[':idTurnoAbierto'] = (int)$turnoAbiertoMetodo['id_turno_caja'];
    } else {
      $sqlScopeFechaPagos = ' AND vp.created_at BETWEEN :desde AND :hasta';
      $sqlScopeFechaMovs = ' AND m.created_at BETWEEN :desde AND :hasta';
      $paramsScope[':desde'] = $fechaDiarioDesdeSql;
      $paramsScope[':hasta'] = $fechaDiarioHastaSql;
    }
    $sqlScopeCajero = '';
    if (!$puedeVerTodosCajeros) {
      $sqlScopeCajero = ' AND t.id_cajero = :idCajeroScope';
      $paramsScope[':idCajeroScope'] = max(0, $idUsuarioActual);
    } elseif ($idCajeroFiltro > 0) {
      $sqlScopeCajero = ' AND t.id_cajero = :idCajeroScope';
      $paramsScope[':idCajeroScope'] = $idCajeroFiltro;
    }

    $sqlOperaciones = "SELECT vp.created_at AS fecha_hora,
                              vp.venta_id,
                              vp.monto,
                              COALESCE(vp.referencia, '') AS referencia,
                              COALESCE(vp.detalle_otro, '') AS detalle_extra,
                              COALESCE(v.nombre_cliente, '') AS cliente_nombre,
                              COALESCE(v.vendedor_cierre, '') AS vendedor_nombre,
                              COALESCE(mp.codigo, 'sin_metodo') AS codigo_metodo,
                              COALESCE(mp.nombre, 'Sin metodo') AS metodo_nombre,
                              t.id_turno_caja,
                              t.id_cajero,
                              COALESCE(t.nombre_cajero, CONCAT('Cajero #', t.id_cajero)) AS nombre_cajero
                       FROM balmanz_venta_pagos vp
                       INNER JOIN balmanz_caja_turnos t ON t.id_turno_caja = vp.id_turno_caja
                       LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                       LEFT JOIN balmanz_ventas v ON v.venta_id = vp.venta_id
                       WHERE $estadoAplicadoSql
                         AND $sqlTipoTurno
                         $sqlScopeTurno
                         $sqlScopeFechaPagos
                         $sqlScopeCajero
                         $sqlMetodoPagos
                       ORDER BY vp.created_at DESC, vp.venta_id DESC
                       LIMIT 2000";
    $stmtOperaciones = $pdoCaja->prepare($sqlOperaciones);
    $stmtOperaciones->execute($paramsScope);
    $pagosRaw = $stmtOperaciones->fetchAll();

    $sqlMovs = "SELECT m.created_at AS fecha_hora,
                       m.id_movimiento,
                       m.tipo,
                       m.estado,
                       m.monto,
                       m.numero_sobre,
                       COALESCE(m.referencia, '') AS referencia,
                       COALESCE(m.descripcion, '') AS detalle_extra,
                       COALESCE(mp.codigo, '') AS codigo_metodo,
                       COALESCE(mp.nombre, 'Sin metodo') AS metodo_nombre,
                       t.id_turno_caja,
                       t.id_cajero,
                       COALESCE(t.nombre_cajero, CONCAT('Cajero #', t.id_cajero)) AS nombre_cajero
                FROM balmanz_movimientos_caja m
                INNER JOIN balmanz_caja_turnos t ON t.id_turno_caja = m.id_turno_caja
                LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
                WHERE $sqlTipoTurno
                  $sqlScopeTurno
                  $sqlScopeFechaMovs
                  $sqlScopeCajero
                  $sqlMetodoMovs
                ORDER BY m.created_at DESC, m.id_movimiento DESC
                LIMIT 800";
    $stmtMovs = $pdoCaja->prepare($sqlMovs);
    $stmtMovs->execute($paramsScope);
    $movsRaw = $stmtMovs->fetchAll();

    $operaciones = [];
    foreach ($pagosRaw as $pagoRow) {
      if (!cajaFilaCoincideCodigoMetodo(
        (string)($pagoRow['codigo_metodo'] ?? ''),
        (string)($pagoRow['metodo_nombre'] ?? ''),
        $codigoMetodoFiltro,
        (string)($metodoInfo['nombre'] ?? '')
      )) {
        continue;
      }
      $pagoRow['tipo_fila'] = 'cobro';
      $pagoRow['origen'] = 'Cobro de venta';
      $pagoRow['estado'] = 'aplicado';
      $operaciones[] = $pagoRow;
    }

    $movimientosMetodo = [];
    foreach ($movsRaw as $movRow) {
      $movRow = cajaNormalizarMetodoMovimiento($movRow);
      $tipoMov = (string)($movRow['tipo'] ?? '');
      $refMov = trim((string)($movRow['referencia'] ?? ''));
      $codigoMov = (string)($movRow['metodo_codigo'] ?? $movRow['codigo_metodo'] ?? '');
      $nombreMov = (string)($movRow['metodo_nombre'] ?? '');
      if (!cajaFilaCoincideCodigoMetodo(
        $codigoMov,
        $nombreMov,
        $codigoMetodoFiltro,
        (string)($metodoInfo['nombre'] ?? ''),
        true
      )) {
        continue;
      }
      $origenMov = 'Movimiento de caja';
      if ($tipoMov === 'tirada_buzon') {
        $origenMov = 'Tirada al buzón';
      } elseif ($refMov === 'rendicion_chofer') {
        $origenMov = 'Rendición de chofer';
      } elseif ($refMov === 'cobro_cta_cte') {
        $origenMov = 'Cobro cuenta corriente';
      } elseif ($refMov === 'pago_proveedor') {
        $origenMov = 'Pago a proveedor';
      } elseif ($refMov === 'nota_credito') {
        $origenMov = 'Nota de crédito';
      } elseif ($tipoMov === 'ingreso') {
        $origenMov = 'Ingreso';
      } elseif ($tipoMov === 'egreso') {
        $origenMov = 'Egreso';
      }
      $movimientosMetodo[] = [
        'fecha_hora' => (string)($movRow['fecha_hora'] ?? ''),
        'venta_id' => '',
        'monto' => (float)($movRow['monto'] ?? 0),
        'referencia' => $refMov !== '' ? $refMov : ((int)($movRow['numero_sobre'] ?? 0) > 0 ? ('#' . (int)$movRow['numero_sobre']) : ''),
        'detalle_extra' => trim((string)($movRow['detalle_extra'] ?? '')),
        'cliente_nombre' => '',
        'vendedor_nombre' => '',
        'codigo_metodo' => $codigoMov,
        'metodo_nombre' => $nombreMov,
        'id_turno_caja' => (int)($movRow['id_turno_caja'] ?? 0),
        'id_cajero' => (int)($movRow['id_cajero'] ?? 0),
        'nombre_cajero' => (string)($movRow['nombre_cajero'] ?? '-'),
        'tipo_fila' => $tipoMov !== '' ? $tipoMov : 'movimiento',
        'origen' => $origenMov,
        'estado' => (string)($movRow['estado'] ?? ''),
      ];
    }

    usort($operaciones, static function ($a, $b) {
      return strcmp((string)($b['fecha_hora'] ?? ''), (string)($a['fecha_hora'] ?? ''));
    });
    usort($movimientosMetodo, static function ($a, $b) {
      return strcmp((string)($b['fecha_hora'] ?? ''), (string)($a['fecha_hora'] ?? ''));
    });

    $cajeros = [];
    $turnos = [];
    foreach ($operaciones as $op) {
      $totales['operaciones'] += 1;
      $esCobro = ((string)($op['tipo_fila'] ?? '')) === 'cobro';
      if ($esCobro) {
        $totales['monto'] += (float)($op['monto'] ?? 0);
      }
      $cajeros[(int)($op['id_cajero'] ?? 0)] = true;
      $turnos[(int)($op['id_turno_caja'] ?? 0)] = true;

      $keyTurno = (int)($op['id_turno_caja'] ?? 0);
      if (!isset($resumenTurnos[$keyTurno])) {
        $resumenTurnos[$keyTurno] = [
          'id_turno_caja' => $keyTurno,
          'nombre_cajero' => (string)($op['nombre_cajero'] ?? '-'),
          'operaciones' => 0,
          'total' => 0.0,
        ];
      }
      $resumenTurnos[$keyTurno]['operaciones'] += 1;
      if ($esCobro) {
        $resumenTurnos[$keyTurno]['total'] += (float)($op['monto'] ?? 0);
      }
    }
    $totales['cajeros'] = count($cajeros);
    $totales['turnos'] = count($turnos);
    $totales['monto_nc'] = 0.0;
    $totales['monto_neto'] = round((float)$totales['monto'], 2);
    foreach (array_keys($resumenTurnos) as $idTurnoNc) {
      $resumenTurnos[$idTurnoNc]['neto'] = 0.0;
      foreach (cajaPagosMetodoNetoPdo($pdoCaja, (int)$idTurnoNc) as $mNeto) {
        if (!cajaFilaCoincideCodigoMetodo(
          (string)($mNeto['codigo'] ?? ''),
          (string)($mNeto['metodo'] ?? $mNeto['nombre'] ?? ''),
          $codigoMetodoFiltro,
          (string)($metodoInfo['nombre'] ?? '')
        )) {
          continue;
        }
        $totales['monto_nc'] = round($totales['monto_nc'] + (float)($mNeto['notas_credito'] ?? 0), 2);
        $resumenTurnos[$idTurnoNc]['neto'] = round((float)$resumenTurnos[$idTurnoNc]['neto'] + (float)($mNeto['total'] ?? 0), 2);
      }
    }
    $totales['monto_neto'] = round(max(0, (float)$totales['monto'] - (float)$totales['monto_nc']), 2);
    if ($detalleEsCajaActual) {
      $totales['monto_nc'] = 0.0;
      $totales['monto_neto'] = 0.0;
      foreach (cajaPagosMetodoNetoPdo($pdoCaja, (int)$turnoAbiertoMetodo['id_turno_caja']) as $mNeto) {
        if (!cajaFilaCoincideCodigoMetodo(
          (string)($mNeto['codigo'] ?? ''),
          (string)($mNeto['metodo'] ?? $mNeto['nombre'] ?? ''),
          $codigoMetodoFiltro,
          (string)($metodoInfo['nombre'] ?? '')
        )) {
          continue;
        }
        $totales['monto_nc'] = round($totales['monto_nc'] + (float)($mNeto['notas_credito'] ?? 0), 2);
        $totales['monto_neto'] = round($totales['monto_neto'] + (float)($mNeto['total'] ?? 0), 2);
      }
    }

    uasort($resumenTurnos, static function ($a, $b) {
      return (int)($b['id_turno_caja'] ?? 0) <=> (int)($a['id_turno_caja'] ?? 0);
    });
  } catch (Exception $e) {
    $errores[] = $e->getMessage();
  }
} elseif (!$pdoCaja) {
  $errores[] = 'No se pudo conectar a la base local de caja.';
}

$urlVolverBase = $vistaReporte === 'actual' ? 'caja_actual' : 'caja_historica';
$urlVolver = $urlVolverBase . '?' . buildQuery($filtrosBase, ['codigo_metodo' => $codigoMetodoFiltro]);
$labelVolver = $vistaReporte === 'actual' ? 'Caja actual' : 'Caja histórica';
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0">Detalle por metodo</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="cajero">Cajero</a></li>
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($urlVolver) ?>"><?= htmlspecialchars($labelVolver) ?></a></li>
            <li class="breadcrumb-item active">Metodo</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <?php if (!empty($errores)): ?>
        <div class="alert alert-danger">
          <?php foreach ($errores as $err): ?>
            <div><?= htmlspecialchars((string)$err) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="card card-outline card-primary">
        <div class="card-body">
          <div class="d-flex flex-wrap justify-content-between align-items-start">
            <div>
              <div class="text-muted small"><?= !empty($detalleEsCajaActual) ? 'Caja abierta del cajero' : 'Fecha operativa' ?></div>
              <h3 class="mb-1">
                <?php if (!empty($detalleEsCajaActual)): ?>
                  Turno #<?= (int)$turnoAbiertoMetodo['id_turno_caja'] ?>
                  — <?= htmlspecialchars((string)($turnoAbiertoMetodo['nombre_cajero'] ?? '')) ?>
                <?php else: ?>
                  <?= htmlspecialchars(fmtDateLabel($fechaDiario)) ?>
                <?php endif; ?>
              </h3>
              <div class="text-muted">
                <?= htmlspecialchars((string)($metodoInfo['nombre'] ?? strtoupper($codigoMetodoFiltro))) ?>
                <span class="badge badge-light border ml-1"><?= htmlspecialchars($codigoMetodoFiltro) ?></span>
                <?php if (!empty($detalleEsCajaActual)): ?>
                  <span class="badge badge-success ml-1">Turno completo</span>
                <?php endif; ?>
              </div>
            </div>
            <div>
              <a class="btn btn-outline-secondary" href="<?= htmlspecialchars($urlVolver) ?>">Volver al resumen</a>
              <button type="button" class="btn btn-dark ml-1" onclick="window.print()">Imprimir</button>
            </div>
          </div>
          <?php if (!empty($metodosPagoFiltro)): ?>
          <form method="get" class="form-inline mt-3">
            <?php if ($puedeVerTodosCajeros): ?>
              <input type="hidden" name="id_cajero" value="<?= (int)$idCajeroFiltro ?>">
            <?php endif; ?>
            <input type="hidden" name="vista" value="<?= htmlspecialchars($vistaReporte) ?>">
            <input type="hidden" name="fecha_diario" value="<?= htmlspecialchars($fechaDiario) ?>">
            <label class="mr-2 mb-2">Método</label>
            <select class="form-control mr-2 mb-2" name="codigo_metodo" onchange="this.form.submit()">
              <?php foreach ($metodosPagoFiltro as $metodoFiltro): ?>
                <?php $codigoOpt = strtolower((string)($metodoFiltro['codigo'] ?? '')); ?>
                <option value="<?= htmlspecialchars($codigoOpt) ?>" <?= $codigoMetodoFiltro === $codigoOpt ? 'selected' : '' ?>>
                  <?= htmlspecialchars((string)($metodoFiltro['nombre'] ?? $codigoOpt)) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <button class="btn btn-primary mb-2" type="submit">Filtrar</button>
          </form>
          <?php endif; ?>
        </div>
      </div>

      <div class="row">
        <div class="col-lg-3 col-md-6 mb-3"><div class="small-box bg-primary mb-0"><div class="inner"><h3><?= (int)$totales['operaciones'] ?></h3><p>Cobros de este método</p></div><div class="icon"><i class="fas fa-list"></i></div></div></div>
        <div class="col-lg-3 col-md-6 mb-3"><div class="small-box bg-success mb-0"><div class="inner"><h3><?= fmtMoneySimple($totales['monto']) ?></h3><p><?= !empty($detalleEsCajaActual) ? 'Total cobrado' : 'Total del día' ?></p></div><div class="icon"><i class="fas fa-dollar-sign"></i></div></div></div>
        <div class="col-lg-3 col-md-6 mb-3"><div class="small-box bg-warning mb-0"><div class="inner"><h3><?= fmtMoneySimple($totales['monto_nc']) ?></h3><p>Notas de crédito</p></div><div class="icon"><i class="fas fa-undo"></i></div></div></div>
        <div class="col-lg-3 col-md-6 mb-3"><div class="small-box bg-info mb-0"><div class="inner"><h3><?= fmtMoneySimple($totales['monto_neto']) ?></h3><p>Total neto</p></div><div class="icon"><i class="fas fa-balance-scale"></i></div></div></div>
      </div>

      <div class="row">
        <div class="col-lg-4">
          <div class="card card-outline card-info">
            <div class="card-header"><h3 class="card-title">Resumen por turno</h3></div>
            <div class="card-body table-responsive p-0">
              <table class="table table-sm table-hover mb-0">
                <thead>
                  <tr><th>Turno</th><th>Cajero</th><th>Ops</th><th>Día</th><th>Neto turno</th></tr>
                </thead>
                <tbody>
                  <?php if (empty($resumenTurnos)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">Sin cobros de este método</td></tr>
                  <?php else: foreach ($resumenTurnos as $turno): ?>
                    <tr>
                      <td>
                        <a href="<?= htmlspecialchars('caja_reporte_turno?' . buildQuery($filtrosBase, ['id_turno' => (int)$turno['id_turno_caja']])) ?>">#<?= (int)$turno['id_turno_caja'] ?></a>
                      </td>
                      <td><?= htmlspecialchars((string)$turno['nombre_cajero']) ?></td>
                      <td><?= (int)$turno['operaciones'] ?></td>
                      <td><?= fmtMoneySimple($turno['total']) ?></td>
                      <td><strong><?= fmtMoneySimple($turno['neto'] ?? $turno['total']) ?></strong></td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="col-lg-8">
          <div class="card card-outline card-success">
            <div class="card-header"><h3 class="card-title">Cobros de <?= htmlspecialchars((string)($metodoInfo['nombre'] ?? $codigoMetodoFiltro)) ?></h3></div>
            <div class="card-body table-responsive p-0">
              <table class="table table-sm table-hover mb-0">
                <thead>
                  <tr>
                    <th>Fecha</th>
                    <th>Método</th>
                    <th>Turno</th>
                    <th>Venta</th>
                    <th>Cajero</th>
                    <th>Cliente</th>
                    <th>Vendedor</th>
                    <th>Referencia</th>
                    <th>Detalle</th>
                    <th>Monto</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($operaciones)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-4">No hay cobros para este método.</td></tr>
                  <?php else: foreach ($operaciones as $op): ?>
                    <tr>
                      <td class="text-nowrap"><?= htmlspecialchars((string)($op['fecha_hora'] ?? '-')) ?></td>
                      <td><?= htmlspecialchars((string)($op['metodo_nombre'] ?? $codigoMetodoFiltro)) ?></td>
                      <td><a href="<?= htmlspecialchars('caja_reporte_turno?' . buildQuery($filtrosBase, ['id_turno' => (int)$op['id_turno_caja']])) ?>">#<?= (int)$op['id_turno_caja'] ?></a></td>
                      <td><?= htmlspecialchars((string)(($op['venta_id'] ?? '') !== '' && (string)$op['venta_id'] !== '0' ? ('#' . $op['venta_id']) : '-')) ?></td>
                      <td><?= htmlspecialchars((string)($op['nombre_cajero'] ?? '-')) ?></td>
                      <td><?= htmlspecialchars((string)(($op['cliente_nombre'] ?? '') !== '' ? $op['cliente_nombre'] : '-')) ?></td>
                      <td><?= htmlspecialchars((string)(($op['vendedor_nombre'] ?? '') !== '' ? $op['vendedor_nombre'] : '-')) ?></td>
                      <td><?= htmlspecialchars((string)(($op['referencia'] ?? '') !== '' ? $op['referencia'] : '-')) ?></td>
                      <td><?= htmlspecialchars((string)(($op['detalle_extra'] ?? '') !== '' ? $op['detalle_extra'] : '-')) ?></td>
                      <td><strong><?= fmtMoneySimple($op['monto'] ?? 0) ?></strong></td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <div class="card card-outline card-warning">
        <div class="card-header d-flex justify-content-between align-items-center">
          <h3 class="card-title mb-0">Movimientos de caja de este método</h3>
          <small class="text-muted"><?= count($movimientosMetodo) ?> movimientos</small>
        </div>
        <div class="card-body table-responsive p-0">
          <table class="table table-sm table-hover mb-0">
            <thead>
              <tr>
                <th>Fecha</th>
                <th>Origen</th>
                <th>Estado</th>
                <th>Método</th>
                <th>Turno</th>
                <th>Cajero</th>
                <th>Referencia</th>
                <th>Detalle</th>
                <th>Monto</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($movimientosMetodo)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No hay ingresos, egresos ni tiradas de este método.</td></tr>
              <?php else: foreach ($movimientosMetodo as $op): ?>
                <?php
                  $tipoFilaOp = (string)($op['tipo_fila'] ?? 'movimiento');
                  $origenOp = (string)($op['origen'] ?? 'Movimiento de caja');
                  $badgeOrigen = $tipoFilaOp === 'ingreso' ? 'badge-success' : ($tipoFilaOp === 'egreso' ? 'badge-danger' : 'badge-info');
                ?>
                <tr>
                  <td class="text-nowrap"><?= htmlspecialchars((string)($op['fecha_hora'] ?? '-')) ?></td>
                  <td><span class="badge <?= $badgeOrigen ?>"><?= htmlspecialchars($origenOp) ?></span></td>
                  <td><?= htmlspecialchars((string)($op['estado'] ?? '-')) ?></td>
                  <td><?= htmlspecialchars((string)($op['metodo_nombre'] ?? $codigoMetodoFiltro)) ?></td>
                  <td><a href="<?= htmlspecialchars('caja_reporte_turno?' . buildQuery($filtrosBase, ['id_turno' => (int)$op['id_turno_caja']])) ?>">#<?= (int)$op['id_turno_caja'] ?></a></td>
                  <td><?= htmlspecialchars((string)($op['nombre_cajero'] ?? '-')) ?></td>
                  <td><?= htmlspecialchars((string)(($op['referencia'] ?? '') !== '' ? $op['referencia'] : '-')) ?></td>
                  <td><?= htmlspecialchars((string)(($op['detalle_extra'] ?? '') !== '' ? $op['detalle_extra'] : '-')) ?></td>
                  <td><strong><?= fmtMoneySimple($op['monto'] ?? 0) ?></strong></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>
</div>

<?php include('inc/footer.php');