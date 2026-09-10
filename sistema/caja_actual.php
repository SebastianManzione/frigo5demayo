<?php include('includes.php');
require_once dirname(__DIR__) . '/config_db_runtime.php';
require_once __DIR__ . '/inc/caja_turno_totales.php';
require_once __DIR__ . '/inc/caja_reportes_common.php';

try {
  $pdoCaja = frigoDbRuntimePdo();
} catch (Exception $e) {
  $pdoCaja = null;
}

$rolActual = (int)($_SESSION['login']['rol'] ?? 0);
$idUsuarioActual = (int)($_SESSION['login']['idUsuario'] ?? 0);
$puedeVerTodosCajeros = ($rolActual === 22);
$idCajeroEnQuery = array_key_exists('id_cajero', $_GET);
$idCajeroFiltro = $idCajeroEnQuery ? (int)$_GET['id_cajero'] : $idUsuarioActual;
if (!$puedeVerTodosCajeros) {
  $idCajeroFiltro = $idUsuarioActual;
}
$codigoMetodoFiltro = strtolower(trim((string)($_GET['codigo_metodo'] ?? '')));

$turnoActualAbierto = null;
$idCajeroCajaActual = $idCajeroFiltro > 0 ? $idCajeroFiltro : 0;
if (!$puedeVerTodosCajeros) {
  $idCajeroCajaActual = $idUsuarioActual;
}

$errores = [];
$cajerosFiltro = [];
$metodosPagoFiltro = [];
$cajaActualTotales = null;
$cajaActualPagosMetodo = [];
$cajaActualMovimientos = [];
$cajaActualActividad = [];
$cajaActualCobrosTotales = [
  'cantidad' => 0,
  'monto' => 0.0,
];

if ($pdoCaja && $idCajeroCajaActual > 0) {
  try {
    $turnoActualAbierto = cajaTurnoAbiertoDeCajeroPdo($pdoCaja, $idCajeroCajaActual);
  } catch (Exception $e) {
    $turnoActualAbierto = null;
  }
}

if ($pdoCaja && $turnoActualAbierto) {
  try {
    $idTurnoActual = (int)$turnoActualAbierto['id_turno_caja'];
    $cajaActualTotales = cajaTotalesComoCajeroPdo($pdoCaja, $turnoActualAbierto);
    $cajaActualPagosMetodo = cajaPagosMetodoNetoPdo($pdoCaja, $idTurnoActual);

    try {
      $stmtMov = $pdoCaja->prepare("SELECT m.id_movimiento,
                                           m.id_turno_caja,
                                           m.id_cajero,
                                           m.tipo,
                                           m.estado,
                                           m.monto,
                                           m.numero_sobre,
                                           m.referencia,
                                           m.descripcion,
                                           m.created_at,
                                           m.controlado_at,
                                           m.anulado_at,
                                           m.anulado_por,
                                           m.anulado_por_nombre,
                                           m.motivo_anulacion,
                                           COALESCE(mp.codigo, '') AS metodo_codigo,
                                           COALESCE(mp.nombre, 'Sin metodo') AS metodo_nombre,
                                           COALESCE(u.nombre, '') AS admin_control_nombre
                                    FROM balmanz_movimientos_caja m
                                    LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
                                    LEFT JOIN usuario u ON u.idUsuario = m.id_admin_control
                                    WHERE m.id_turno_caja = :idTurno
                                    ORDER BY m.created_at DESC, m.id_movimiento DESC");
      $stmtMov->execute([':idTurno' => $idTurnoActual]);
      $cajaActualMovimientos = $stmtMov->fetchAll();
    } catch (Exception $eMovJoin) {
      $stmtMov = $pdoCaja->prepare("SELECT m.id_movimiento,
                                           m.id_turno_caja,
                                           m.id_cajero,
                                           m.tipo,
                                           m.estado,
                                           m.monto,
                                           m.numero_sobre,
                                           m.referencia,
                                           m.descripcion,
                                           m.created_at,
                                           m.controlado_at,
                                           m.anulado_at,
                                           m.anulado_por,
                                           m.anulado_por_nombre,
                                           m.motivo_anulacion,
                                           COALESCE(mp.codigo, '') AS metodo_codigo,
                                           COALESCE(mp.nombre, 'Sin metodo') AS metodo_nombre,
                                           '' AS admin_control_nombre
                                    FROM balmanz_movimientos_caja m
                                    LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
                                    WHERE m.id_turno_caja = :idTurno
                                    ORDER BY m.created_at DESC, m.id_movimiento DESC");
      $stmtMov->execute([':idTurno' => $idTurnoActual]);
      $cajaActualMovimientos = $stmtMov->fetchAll();
    }

    $stmtCobros = $pdoCaja->prepare("SELECT vp.created_at,
                                            vp.venta_id,
                                            COALESCE(v.id, 0) AS numero_venta,
                                            vp.monto,
                                            COALESCE(vp.referencia, '') AS referencia,
                                            COALESCE(mp.codigo, '') AS metodo_codigo,
                                           COALESCE(mp.nombre, 'Sin metodo') AS metodo_nombre,
                                            COALESCE(v.nombre_cliente, '') AS cliente_nombre
                                     FROM balmanz_venta_pagos vp
                                     LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                                     LEFT JOIN balmanz_ventas v ON v.venta_id = vp.venta_id
                                     WHERE vp.id_turno_caja = :idTurno
                                       AND vp.estado = 'aplicado'
                                     ORDER BY vp.created_at DESC, vp.venta_id DESC
                                     LIMIT 800");
    $stmtCobros->execute([':idTurno' => $idTurnoActual]);
    $cobrosTurno = $stmtCobros->fetchAll();

    foreach ($cobrosTurno as $cobroRow) {
      $montoCobro = (float)($cobroRow['monto'] ?? 0);
      $cajaActualCobrosTotales['cantidad'] += 1;
      $cajaActualCobrosTotales['monto'] += $montoCobro;
      $clienteCobro = trim((string)($cobroRow['cliente_nombre'] ?? ''));
      $cajaActualActividad[] = [
        'created_at' => (string)($cobroRow['created_at'] ?? ''),
        'tipo' => 'cobro',
        'estado' => 'aplicado',
        'monto' => $montoCobro,
        'numero_sobre' => 0,
        'referencia' => 'Venta #' . (string)($cobroRow['venta_id'] ?? ''),
        'descripcion' => $clienteCobro !== '' ? $clienteCobro : 'Cobro de venta',
        'metodo_codigo' => strtolower(trim((string)($cobroRow['metodo_codigo'] ?? ''))) ?: 'sin_metodo',
        'metodo_nombre' => (string)($cobroRow['metodo_nombre'] ?? 'Sin metodo'),
        'admin_control_nombre' => '',
        'origen' => 'Cobro de venta',
        'venta_id' => (string)($cobroRow['venta_id'] ?? ''),
        'numero_venta' => (int)($cobroRow['numero_venta'] ?? 0),
        'ticket_tipo' => 'venta',
      ];
    }

    foreach ($cajaActualMovimientos as $movRow) {
      $tipoMov = (string)($movRow['tipo'] ?? '');
      $refMov = trim((string)($movRow['referencia'] ?? ''));
      $descMov = trim((string)($movRow['descripcion'] ?? ''));
      $origenMov = 'Movimiento de caja';
      if ($tipoMov === 'tirada_buzon') {
        $origenMov = 'Tirada al buzón';
        if ($descMov === '') {
          $descMov = 'Tirada al buzón';
        }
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
      $movRow = cajaNormalizarMetodoMovimiento($movRow);
      $movRow['descripcion'] = $descMov;
      $movRow['origen'] = $origenMov;
      $movRow['ticket_tipo'] = 'movimiento';
      $movRow['venta_id'] = '';
      $cajaActualActividad[] = $movRow;
    }

    usort($cajaActualActividad, static function ($a, $b) {
      return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
    });

    if ($codigoMetodoFiltro !== '') {
      $cajaActualActividad = array_values(array_filter($cajaActualActividad, static function ($row) use ($codigoMetodoFiltro) {
        $esMovimiento = ((string)($row['tipo'] ?? '')) !== 'cobro';
        return cajaFilaCoincideCodigoMetodo(
          (string)($row['metodo_codigo'] ?? ''),
          (string)($row['metodo_nombre'] ?? ''),
          $codigoMetodoFiltro,
          '',
          $esMovimiento
        );
      }));
      $cajaActualMovimientos = array_values(array_filter($cajaActualMovimientos, static function ($row) use ($codigoMetodoFiltro) {
        $row = cajaNormalizarMetodoMovimiento($row);
        return cajaFilaCoincideCodigoMetodo(
          (string)($row['metodo_codigo'] ?? ''),
          (string)($row['metodo_nombre'] ?? ''),
          $codigoMetodoFiltro,
          '',
          true
        );
      }));
      $cajaActualCobrosTotales = ['cantidad' => 0, 'monto' => 0.0];
      foreach ($cajaActualActividad as $rowFiltro) {
        if ((string)($rowFiltro['tipo'] ?? '') !== 'cobro') {
          continue;
        }
        $cajaActualCobrosTotales['cantidad'] += 1;
        $cajaActualCobrosTotales['monto'] += (float)($rowFiltro['monto'] ?? 0);
      }
    }
  } catch (Exception $eActual) {
    $cajaActualTotales = null;
    $cajaActualPagosMetodo = [];
    $cajaActualMovimientos = [];
    $cajaActualActividad = [];
    $errores[] = $eActual->getMessage();
  }
}

if ($pdoCaja) {
  try {
    $metodosPagoFiltro = $pdoCaja->query("SELECT codigo, nombre
                                          FROM balmanz_metodos_pago
                                          WHERE activo = 1
                                          ORDER BY orden_visual ASC, nombre ASC")->fetchAll() ?: [];
    if ($puedeVerTodosCajeros) {
      $cajerosFiltro = $pdoCaja->query("SELECT t.id_cajero, t.nombre_cajero
                                        FROM balmanz_caja_turnos t
                                        INNER JOIN (
                                          SELECT t2.id_cajero, MAX(t2.id_turno_caja) AS max_turno
                                          FROM balmanz_caja_turnos t2
                                          WHERE COALESCE(t2.tipo_turno,'cajero') = 'cajero'
                                          GROUP BY t2.id_cajero
                                        ) latest ON t.id_cajero = latest.id_cajero AND t.id_turno_caja = latest.max_turno
                                        ORDER BY t.nombre_cajero ASC")->fetchAll();
    }
  } catch (Exception $e) {
    $errores[] = $e->getMessage();
  }
} else {
  $errores[] = 'No se pudo conectar a la base local de caja.';
}

$filtrosBase = [
  'id_cajero' => $idCajeroFiltro,
  'vista' => 'actual',
  'codigo_metodo' => $codigoMetodoFiltro,
];
$queryHistorica = [];
if ($puedeVerTodosCajeros && $idCajeroFiltro > 0) {
  $queryHistorica['id_cajero'] = $idCajeroFiltro;
}
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6"><h1 class="m-0">Caja actual</h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="cajero">Cajero</a></li>
            <li class="breadcrumb-item active">Caja actual</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <?php cajaReportesEstilos(); ?>
      <?php cajaReportesNavTabs('actual', $puedeVerTodosCajeros ? ['id_cajero' => $idCajeroFiltro] : [], $queryHistorica); ?>

      <?php if (!empty($errores)): ?>
        <div class="alert alert-danger mb-3">
          <?php foreach ($errores as $err): ?>
            <div><?= htmlspecialchars((string)$err) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ($puedeVerTodosCajeros): ?>
        <div class="card card-outline card-success mb-3">
          <div class="card-body">
            <form method="get" class="form-inline">
              <label class="mr-2 mb-2">Cajero</label>
              <select class="form-control mr-2 mb-2" name="id_cajero">
                <option value="0" <?= $idCajeroFiltro <= 0 ? 'selected' : '' ?>>Elegí un cajero</option>
                <?php foreach ($cajerosFiltro as $cj): ?>
                  <option value="<?= (int)$cj['id_cajero'] ?>" <?= $idCajeroFiltro === (int)$cj['id_cajero'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars((string)($cj['nombre_cajero'] ?? ('Cajero #' . (int)$cj['id_cajero']))) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <label class="mr-2 mb-2">Método</label>
              <select class="form-control mr-2 mb-2" name="codigo_metodo">
                <option value="">Todos</option>
                <?php foreach ($metodosPagoFiltro as $metodoFiltro): ?>
                  <?php $codigoOpt = strtolower((string)($metodoFiltro['codigo'] ?? '')); ?>
                  <option value="<?= htmlspecialchars($codigoOpt) ?>" <?= $codigoMetodoFiltro === $codigoOpt ? 'selected' : '' ?>>
                    <?= htmlspecialchars((string)($metodoFiltro['nombre'] ?? $codigoOpt)) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-success mb-2" type="submit">Ver caja abierta</button>
            </form>
            <small class="text-muted d-block mt-2">Esta pantalla muestra solo el turno abierto, con los mismos totales que cajero.php. El recorte por fechas está en Caja histórica.</small>
          </div>
        </div>
      <?php endif; ?>

      <?php if ($turnoActualAbierto && $cajaActualTotales): ?>
        <?php $ajusteActual = $cajaActualTotales['ajuste'] ?? []; ?>
        <div class="card caja-actual-card">
          <div class="card-header bg-success d-flex justify-content-between align-items-center">
            <h3 class="card-title text-white mb-0">
              Caja actual — turno #<?= (int)$turnoActualAbierto['id_turno_caja'] ?>
              — <?= htmlspecialchars((string)($turnoActualAbierto['nombre_cajero'] ?? '')) ?>
            </h3>
            <div>
              <a class="btn btn-sm btn-light" href="cajero">Ir al cajero</a>
              <a class="btn btn-sm btn-outline-light" href="caja_reporte_turno?<?= htmlspecialchars(buildQuery($filtrosBase, ['id_turno' => (int)$turnoActualAbierto['id_turno_caja']])) ?>">Ver detalle</a>
            </div>
          </div>
          <div class="card-body">
            <div class="row mb-3">
              <div class="col-lg-3 col-md-6 mb-3"><div class="caja-diaria-kpi"><small>Fondo inicial</small><strong><?= fmtMoneySimple($cajaActualTotales['fondo_inicial'] ?? 0) ?></strong></div></div>
              <div class="col-lg-3 col-md-6 mb-3"><div class="caja-diaria-kpi"><small>Total cobrado</small><strong><?= fmtMoneySimple($cajaActualTotales['cobrado'] ?? 0) ?></strong></div></div>
              <div class="col-lg-3 col-md-6 mb-3"><div class="caja-diaria-kpi"><small>Efectivo esperado</small><strong><?= fmtMoneySimple($cajaActualTotales['efectivo_esperado'] ?? 0) ?></strong></div></div>
              <div class="col-lg-3 col-md-6 mb-3"><div class="caja-diaria-kpi"><small>Ventas cobradas</small><strong><?= (int)($cajaActualTotales['ventas'] ?? 0) ?></strong></div></div>
            </div>
            <div class="row mb-3">
              <div class="col-lg-3 col-md-6 mb-3"><div class="caja-diaria-kpi"><small>Efectivo cobrado</small><strong><?= fmtMoneySimple($cajaActualTotales['efectivo_cobrado'] ?? 0) ?></strong></div></div>
              <div class="col-lg-3 col-md-6 mb-3"><div class="caja-diaria-kpi"><small>Ingresos</small><strong class="text-success"><?= fmtMoneySimple($ajusteActual['ingresos_efectivo'] ?? 0) ?></strong></div></div>
              <div class="col-lg-3 col-md-6 mb-3"><div class="caja-diaria-kpi"><small>Egresos / tiradas</small><strong class="text-danger"><?= fmtMoneySimple(((float)($ajusteActual['egresos_efectivo'] ?? 0)) + ((float)($ajusteActual['tiradas_efectivo'] ?? 0))) ?></strong></div></div>
              <div class="col-lg-3 col-md-6 mb-3"><div class="caja-diaria-kpi"><small>No efectivo</small><strong><?= fmtMoneySimple($cajaActualTotales['no_efectivo'] ?? 0) ?></strong></div></div>
            </div>
            <?php if (!empty($cajaActualPagosMetodo)): ?>
              <h6 class="mb-2">Cobros de esta caja por método</h6>
              <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                  <thead><tr><th>Método</th><th>Total</th><th></th></tr></thead>
                  <tbody>
                    <?php foreach ($cajaActualPagosMetodo as $pmActual): ?>
                      <?php $codigoPm = strtolower((string)($pmActual['codigo'] ?? '')); ?>
                      <tr class="<?= $codigoMetodoFiltro !== '' && $codigoMetodoFiltro === $codigoPm ? 'table-primary' : '' ?>">
                        <td>
                          <?= htmlspecialchars((string)($pmActual['metodo'] ?? '-')) ?>
                          <?php if ((float)($pmActual['notas_credito'] ?? 0) > 0.001): ?>
                            <small class="text-warning">(-NC <?= fmtMoneySimple($pmActual['notas_credito']) ?>)</small>
                          <?php endif; ?>
                        </td>
                        <td><strong><?= fmtMoneySimple($pmActual['total'] ?? 0) ?></strong></td>
                        <td>
                          <a class="btn btn-xs <?= $codigoMetodoFiltro === $codigoPm ? 'btn-primary' : 'btn-outline-secondary' ?>" href="caja_actual?<?= htmlspecialchars(buildQuery($filtrosBase, ['codigo_metodo' => $codigoPm])) ?>">Filtrar</a>
                          <a class="btn btn-xs btn-outline-primary" href="caja_reporte_metodo?<?= htmlspecialchars(buildQuery($filtrosBase, ['codigo_metodo' => $codigoPm])) ?>">Ver detalle</a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                    <tr class="table-success">
                      <th>Total cobrado</th>
                      <th><?= fmtMoneySimple($cajaActualTotales['cobrado'] ?? 0) ?></th>
                      <th></th>
                    </tr>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <?php
          $resumenMovCaja = [
            'ingresos' => 0.0,
            'egresos' => 0.0,
            'tiradas' => 0.0,
            'pendientes' => 0.0,
            'pendientes_cantidad' => 0,
            'anulados' => 0.0,
            'anulados_cantidad' => 0,
            'confirmados' => 0,
          ];
          foreach ($cajaActualMovimientos as $movRes) {
            $montoRes = (float)($movRes['monto'] ?? 0);
            $tipoRes = (string)($movRes['tipo'] ?? '');
            $estadoRes = (string)($movRes['estado'] ?? '');
            if ($estadoRes === 'anulado') {
              $resumenMovCaja['anulados'] += $montoRes;
              $resumenMovCaja['anulados_cantidad'] += 1;
              continue;
            }
            if ($estadoRes === 'pendiente') {
              $resumenMovCaja['pendientes'] += $montoRes;
              $resumenMovCaja['pendientes_cantidad'] += 1;
            }
            if ($estadoRes !== 'confirmado') {
              continue;
            }
            $resumenMovCaja['confirmados'] += 1;
            if ($tipoRes === 'ingreso') {
              $resumenMovCaja['ingresos'] += $montoRes;
            } elseif ($tipoRes === 'egreso') {
              $resumenMovCaja['egresos'] += $montoRes;
            } elseif ($tipoRes === 'tirada_buzon') {
              $resumenMovCaja['tiradas'] += $montoRes;
            }
          }
        ?>
        <div class="card card-outline card-warning">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">Movimientos de esta caja</h3>
            <small class="text-muted"><?= count($cajaActualActividad) ?> en el turno abierto<?= $codigoMetodoFiltro !== '' ? ' (filtrados)' : '' ?></small>
          </div>
          <div class="card-body">
            <form method="get" class="form-inline mb-3">
              <?php if ($puedeVerTodosCajeros): ?>
                <input type="hidden" name="id_cajero" value="<?= (int)$idCajeroFiltro ?>">
              <?php endif; ?>
              <label class="mr-2 mb-2">Método de pago</label>
              <select class="form-control mr-2 mb-2" name="codigo_metodo" onchange="this.form.submit()">
                <option value="">Todos</option>
                <?php foreach ($metodosPagoFiltro as $metodoFiltro): ?>
                  <?php $codigoOpt = strtolower((string)($metodoFiltro['codigo'] ?? '')); ?>
                  <option value="<?= htmlspecialchars($codigoOpt) ?>" <?= $codigoMetodoFiltro === $codigoOpt ? 'selected' : '' ?>>
                    <?= htmlspecialchars((string)($metodoFiltro['nombre'] ?? $codigoOpt)) ?>
                  </option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-outline-primary mb-2" type="submit">Filtrar</button>
              <?php if ($codigoMetodoFiltro !== ''): ?>
                <a class="btn btn-outline-secondary mb-2 ml-1" href="caja_actual?<?= htmlspecialchars(buildQuery($filtrosBase, ['codigo_metodo' => ''])) ?>">Quitar filtro</a>
              <?php endif; ?>
            </form>
            <div class="row mb-3">
              <div class="col-lg-2 col-md-4 mb-3"><div class="caja-diaria-kpi"><small>Cobros de ventas</small><strong><?= (int)$cajaActualCobrosTotales['cantidad'] ?> / <?= fmtMoneySimple($cajaActualCobrosTotales['monto']) ?></strong></div></div>
              <div class="col-lg-2 col-md-4 mb-3"><div class="caja-diaria-kpi"><small>Ingresos</small><strong class="text-success"><?= fmtMoneySimple($resumenMovCaja['ingresos']) ?></strong></div></div>
              <div class="col-lg-2 col-md-4 mb-3"><div class="caja-diaria-kpi"><small>Egresos</small><strong class="text-danger"><?= fmtMoneySimple($resumenMovCaja['egresos']) ?></strong></div></div>
              <div class="col-lg-2 col-md-4 mb-3"><div class="caja-diaria-kpi"><small>Tiradas</small><strong class="text-info"><?= fmtMoneySimple($resumenMovCaja['tiradas']) ?></strong></div></div>
              <div class="col-lg-2 col-md-4 mb-3"><div class="caja-diaria-kpi"><small>Pendientes</small><strong><?= (int)$resumenMovCaja['pendientes_cantidad'] ?> / <?= fmtMoneySimple($resumenMovCaja['pendientes']) ?></strong></div></div>
              <?php if ($resumenMovCaja['anulados_cantidad'] > 0): ?>
                <div class="col-lg-2 col-md-4 mb-3"><div class="caja-diaria-kpi"><small>Anulados</small><strong class="text-secondary" style="text-decoration:line-through;"><?= (int)$resumenMovCaja['anulados_cantidad'] ?> / <?= fmtMoneySimple($resumenMovCaja['anulados']) ?></strong></div></div>
              <?php endif; ?>
            </div>
            <?php if (empty($cajaActualActividad)): ?>
              <div class="caja-diaria-empty">
                <h6 class="mb-1"><?= $codigoMetodoFiltro !== '' ? 'Sin movimientos de este método' : 'Sin movimientos de caja' ?></h6>
                <div class="text-muted"><?= $codigoMetodoFiltro !== '' ? 'No hay cobros ni movimientos con el método seleccionado en este turno abierto.' : 'No hay cobros de ventas, ingresos, egresos, tiradas ni notas de crédito en este turno abierto.' ?></div>
              </div>
            <?php else: ?>
              <div class="table-responsive">
                <table class="table table-sm table-hover table-bordered mb-0">
                  <thead>
                    <tr>
                      <th>Fecha</th>
                      <th>Tipo</th>
                      <th>Origen</th>
                      <th>Estado</th>
                      <th>Método</th>
                      <th>Monto</th>
                      <th>Referencia</th>
                      <th>Descripcion</th>
                      <th>Ticket / Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($cajaActualActividad as $movDia): ?>
                      <?php
                        $tipoMovDia = (string)($movDia['tipo'] ?? '');
                        $estadoMovDia = strtolower(trim((string)($movDia['estado'] ?? '')));
                        $refMovDia = trim((string)($movDia['referencia'] ?? ''));
                        $descMovDia = trim((string)($movDia['descripcion'] ?? ''));
                        $metodoMovDia = trim((string)($movDia['metodo_nombre'] ?? ''));
                        $adminMovDia = trim((string)($movDia['admin_control_nombre'] ?? ''));
                        $anuladoPorNom = trim((string)($movDia['anulado_por_nombre'] ?? ''));
                        $motivoAnul = trim((string)($movDia['motivo_anulacion'] ?? ''));
                        $origenMovDia = trim((string)($movDia['origen'] ?? 'Movimiento de caja'));
                        if ($tipoMovDia === 'cobro') {
                          $badgeTipoMovDia = 'badge-primary';
                        } elseif ($tipoMovDia === 'ingreso') {
                          $badgeTipoMovDia = 'badge-success';
                        } elseif ($tipoMovDia === 'egreso') {
                          $badgeTipoMovDia = 'badge-danger';
                        } else {
                          $badgeTipoMovDia = 'badge-info';
                        }
                        if ($estadoMovDia === 'anulado') {
                          $badgeEstadoMovDia = 'badge-danger';
                        } elseif ($estadoMovDia === 'confirmado' || $estadoMovDia === 'aplicado') {
                          $badgeEstadoMovDia = 'badge-success';
                        } elseif ($estadoMovDia === 'pendiente') {
                          $badgeEstadoMovDia = 'badge-warning';
                        } else {
                          $badgeEstadoMovDia = 'badge-secondary';
                        }
                        $refMostrada = ($movDia['numero_sobre'] ?? 0) ? ('#' . (int)$movDia['numero_sobre']) : ($refMovDia !== '' ? $refMovDia : '-');
                        $ventaIdTicket = trim((string)($movDia['venta_id'] ?? ''));
                        $ticketTipo = (string)($movDia['ticket_tipo'] ?? ($tipoMovDia === 'cobro' ? 'venta' : 'movimiento'));
                        $idMovItem = (int)($movDia['id_movimiento'] ?? 0);
                      ?>
                      <tr class="<?= $estadoMovDia === 'anulado' ? 'table-danger' : '' ?>" style="<?= $estadoMovDia === 'anulado' ? 'opacity:0.75;background-color:rgba(239,68,68,0.06);' : '' ?>">
                        <td class="text-nowrap"><?= htmlspecialchars((string)($movDia['created_at'] ?? '-')) ?></td>
                        <td><span class="badge <?= $badgeTipoMovDia ?>"><?= htmlspecialchars(str_replace('_', ' ', $tipoMovDia)) ?></span></td>
                        <td><small><?= htmlspecialchars($origenMovDia) ?></small></td>
                        <td>
                          <span class="badge <?= $badgeEstadoMovDia ?>"><?= htmlspecialchars($estadoMovDia) ?></span>
                          <?php if ($estadoMovDia === 'anulado'): ?>
                            <div class="small text-danger font-italic" style="font-size:11px;margin-top:2px;">
                              Anuló: <?= htmlspecialchars($anuladoPorNom !== '' ? $anuladoPorNom : 'Cajero') ?>
                              <?= $motivoAnul !== '' ? ('<br><em>"' . htmlspecialchars($motivoAnul) . '"</em>') : '' ?>
                            </div>
                          <?php elseif ($adminMovDia !== '' && $estadoMovDia === 'confirmado'): ?>
                            <div><small class="text-muted">Aprobó <?= htmlspecialchars($adminMovDia) ?></small></div>
                          <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($metodoMovDia !== '' ? $metodoMovDia : '-') ?></td>
                        <td><strong style="<?= $estadoMovDia === 'anulado' ? 'text-decoration:line-through;color:#94a3b8;' : '' ?>"><?= fmtMoneySimple($movDia['monto'] ?? 0) ?></strong></td>
                        <td><small><?= htmlspecialchars($refMostrada) ?></small></td>
                        <td><small><?= htmlspecialchars($descMovDia !== '' ? $descMovDia : '-') ?></small></td>
                        <td class="text-nowrap">
                          <?php if ($ticketTipo === 'venta' && $ventaIdTicket !== ''): ?>
                            <button type="button"
                                    class="btn btn-xs btn-outline-secondary btn-reimprimir-ticket"
                                    data-ticket-tipo="venta"
                                    data-venta-id="<?= htmlspecialchars($ventaIdTicket) ?>"
                                    title="Ver ticket de venta">
                              <i class="fas fa-receipt"></i> Ver ticket
                            </button>
                          <?php else: ?>
                            <button type="button"
                                    class="btn btn-xs btn-outline-secondary btn-reimprimir-ticket"
                                    data-ticket-tipo="movimiento"
                                    data-tipo="<?= htmlspecialchars(str_replace('_', ' ', $tipoMovDia)) ?>"
                                    data-origen="<?= htmlspecialchars($origenMovDia) ?>"
                                    data-metodo="<?= htmlspecialchars($metodoMovDia !== '' ? $metodoMovDia : '-') ?>"
                                    data-referencia="<?= htmlspecialchars($refMostrada) ?>"
                                    data-ref-raw="<?= htmlspecialchars($refMovDia) ?>"
                                    data-id-movimiento="<?= $idMovItem ?>"
                                    data-id-cliente="<?= (int)((preg_match('/cliente\s*#(\d+)/i', $descMovDia, $mCliTicket) ? $mCliTicket[1] : 0)) ?>"
                                    data-descripcion="<?= htmlspecialchars($descMovDia) ?>"
                                    data-fecha="<?= htmlspecialchars((string)($movDia['created_at'] ?? '')) ?>"
                                    data-monto="<?= htmlspecialchars(number_format((float)($movDia['monto'] ?? 0), 2, '.', '')) ?>"
                                    title="Ver copia del movimiento">
                              <i class="fas fa-receipt"></i> Ver
                            </button>
                            <?php if ($idMovItem > 0 && $estadoMovDia !== 'anulado'): ?>
                              <button type="button"
                                      class="btn btn-xs btn-outline-danger ml-1"
                                      onclick="anularMovimientoCajaActual(<?= $idMovItem ?>, '<?= htmlspecialchars(addslashes(str_replace('_', ' ', $tipoMovDia)), ENT_QUOTES) ?>', '<?= htmlspecialchars(addslashes($origenMovDia), ENT_QUOTES) ?>', <?= (float)($movDia['monto'] ?? 0) ?>)"
                                      title="Anular movimiento por error de carga">
                                <i class="fas fa-ban"></i> Anular
                              </button>
                            <?php elseif ($estadoMovDia === 'anulado'): ?>
                              <span class="badge badge-danger ml-1" title="<?= htmlspecialchars($motivoAnul) ?>"><i class="fas fa-ban"></i> Anulado</span>
                            <?php endif; ?>
                          <?php endif; ?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php else: ?>
        <div class="alert alert-warning border mb-3">
          <?php if ($puedeVerTodosCajeros && $idCajeroFiltro <= 0): ?>
            <strong>Elegí un cajero</strong> para ver su caja abierta con los mismos totales que cajero.php.
          <?php else: ?>
            <strong>Sin caja actual.</strong> Este cajero no tiene un turno abierto.
          <?php endif; ?>
          <div class="mt-2">
            <a class="btn btn-sm btn-outline-primary" href="caja_historica<?= $queryHistorica !== [] ? ('?' . htmlspecialchars(http_build_query($queryHistorica))) : '' ?>">Ver caja histórica</a>
            <a class="btn btn-sm btn-outline-secondary" href="cajero">Ir al cajero</a>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>

<script>
window.CAJA_TICKET_API = '<?= $GLOBALS['pathJS'] ?>/api_servidor.php';

async function anularMovimientoCajaActual(idMovimiento, tipo, origen, monto) {
  if (!idMovimiento) return;
  const montoFmt = Number(monto || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  const { value: motivo } = await Swal.fire({
    title: '¿Anular movimiento #' + idMovimiento + '?',
    html: `<div style="text-align:left;font-size:13px;color:#334155;margin-bottom:8px;">
      <div><strong>Tipo / Origen:</strong> ${origen || tipo}</div>
      <div><strong>Monto:</strong> $${montoFmt}</div>
      <div class="mt-2 text-danger" style="font-size:12px;font-weight:600;"><i class="fas fa-exclamation-triangle"></i> El movimiento quedará anotado como <strong>ANULADO</strong> en la caja y no se contabilizará en el total.</div>
    </div>`,
    input: 'text',
    inputLabel: 'Motivo de anulación (obligatorio):',
    inputPlaceholder: 'Ej: Ingreso por error de monto, se cargó duplicado, etc.',
    inputValidator: (value) => {
      if (!value || !value.trim()) {
        return 'Debés escribir el motivo de la anulación.';
      }
    },
    showCancelButton: true,
    confirmButtonColor: '#dc2626',
    cancelButtonColor: '#64748b',
    confirmButtonText: '<i class="fas fa-ban"></i> Sí, anular movimiento',
    cancelButtonText: 'Cancelar'
  });

  if (!motivo) return;

  Swal.fire({
    title: 'Anulando movimiento...',
    allowOutsideClick: false,
    didOpen: () => { Swal.showLoading(); }
  });

  try {
    const res = await fetch(window.CAJA_TICKET_API + '?action=anular_movimiento_caja', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        id_movimiento: idMovimiento,
        motivo_anulacion: motivo.trim(),
        id_usuario: <?= (int)$idUsuarioActual ?>,
        nombre_usuario: <?= json_encode($_SESSION['login']['nombre'] ?? 'Cajero') ?>
      })
    });
    const data = await res.json();
    if (!data || !data.success) {
      throw new Error((data && data.error) ? data.error : 'No se pudo anular el movimiento');
    }

    await Swal.fire({
      icon: 'success',
      title: 'Movimiento anulado',
      text: data.data?.mensaje || 'El movimiento fue anulado y quedó registrado con su motivo.',
      timer: 2000,
      showConfirmButton: false
    });
    location.reload();
  } catch (err) {
    Swal.fire({
      icon: 'error',
      title: 'Error al anular',
      text: err.message || 'Ocurrió un error inesperado al comunicarse con el servidor.'
    });
  }
}
</script>
<script src="js/caja_reimprimir_ticket.js"></script>
<?php include('inc/footer.php');
