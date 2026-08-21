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

$turnoActualAbierto = null;
$idCajeroCajaActual = $idCajeroFiltro > 0 ? $idCajeroFiltro : 0;
if (!$puedeVerTodosCajeros) {
  $idCajeroCajaActual = $idUsuarioActual;
}

$errores = [];
$cajerosFiltro = [];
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
                                           m.tipo,
                                           m.estado,
                                           m.monto,
                                           m.numero_sobre,
                                           m.referencia,
                                           m.descripcion,
                                           m.created_at,
                                           m.controlado_at,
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
                                           m.tipo,
                                           m.estado,
                                           m.monto,
                                           m.numero_sobre,
                                           m.referencia,
                                           m.descripcion,
                                           m.created_at,
                                           m.controlado_at,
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
                                            vp.monto,
                                            COALESCE(vp.referencia, '') AS referencia,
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
        'metodo_nombre' => (string)($cobroRow['metodo_nombre'] ?? 'Sin metodo'),
        'admin_control_nombre' => '',
        'origen' => 'Cobro de venta',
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
      } elseif ($refMov === 'nota_credito') {
        $origenMov = 'Nota de crédito';
      } elseif ($tipoMov === 'ingreso') {
        $origenMov = 'Ingreso';
      } elseif ($tipoMov === 'egreso') {
        $origenMov = 'Egreso';
      }
      $movRow['descripcion'] = $descMov;
      $movRow['origen'] = $origenMov;
      $cajaActualActividad[] = $movRow;
    }

    usort($cajaActualActividad, static function ($a, $b) {
      return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
    });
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
                      <tr>
                        <td>
                          <?= htmlspecialchars((string)($pmActual['metodo'] ?? '-')) ?>
                          <?php if ((float)($pmActual['notas_credito'] ?? 0) > 0.001): ?>
                            <small class="text-warning">(-NC <?= fmtMoneySimple($pmActual['notas_credito']) ?>)</small>
                          <?php endif; ?>
                        </td>
                        <td><strong><?= fmtMoneySimple($pmActual['total'] ?? 0) ?></strong></td>
                        <td>
                          <a class="btn btn-xs btn-outline-primary" href="caja_reporte_metodo?<?= htmlspecialchars(buildQuery($filtrosBase, ['codigo_metodo' => (string)($pmActual['codigo'] ?? '')])) ?>">Ver detalle</a>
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
            'confirmados' => 0,
          ];
          foreach ($cajaActualMovimientos as $movRes) {
            $montoRes = (float)($movRes['monto'] ?? 0);
            $tipoRes = (string)($movRes['tipo'] ?? '');
            $estadoRes = (string)($movRes['estado'] ?? '');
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
            <small class="text-muted"><?= count($cajaActualActividad) ?> en el turno abierto</small>
          </div>
          <div class="card-body">
            <div class="row mb-3">
              <div class="col-lg-2 col-md-4 mb-3"><div class="caja-diaria-kpi"><small>Cobros de ventas</small><strong><?= (int)$cajaActualCobrosTotales['cantidad'] ?> / <?= fmtMoneySimple($cajaActualCobrosTotales['monto']) ?></strong></div></div>
              <div class="col-lg-2 col-md-4 mb-3"><div class="caja-diaria-kpi"><small>Ingresos</small><strong class="text-success"><?= fmtMoneySimple($resumenMovCaja['ingresos']) ?></strong></div></div>
              <div class="col-lg-2 col-md-4 mb-3"><div class="caja-diaria-kpi"><small>Egresos</small><strong class="text-danger"><?= fmtMoneySimple($resumenMovCaja['egresos']) ?></strong></div></div>
              <div class="col-lg-3 col-md-4 mb-3"><div class="caja-diaria-kpi"><small>Tiradas</small><strong class="text-info"><?= fmtMoneySimple($resumenMovCaja['tiradas']) ?></strong></div></div>
              <div class="col-lg-3 col-md-4 mb-3"><div class="caja-diaria-kpi"><small>Pendientes</small><strong><?= (int)$resumenMovCaja['pendientes_cantidad'] ?> / <?= fmtMoneySimple($resumenMovCaja['pendientes']) ?></strong></div></div>
            </div>
            <?php if (empty($cajaActualActividad)): ?>
              <div class="caja-diaria-empty">
                <h6 class="mb-1">Sin movimientos de caja</h6>
                <div class="text-muted">No hay cobros de ventas, ingresos, egresos, tiradas ni notas de crédito en este turno abierto.</div>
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
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($cajaActualActividad as $movDia): ?>
                      <?php
                        $tipoMovDia = (string)($movDia['tipo'] ?? '');
                        $estadoMovDia = (string)($movDia['estado'] ?? '');
                        $refMovDia = trim((string)($movDia['referencia'] ?? ''));
                        $descMovDia = trim((string)($movDia['descripcion'] ?? ''));
                        $metodoMovDia = trim((string)($movDia['metodo_nombre'] ?? ''));
                        $adminMovDia = trim((string)($movDia['admin_control_nombre'] ?? ''));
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
                        $badgeEstadoMovDia = $estadoMovDia === 'confirmado' || $estadoMovDia === 'aplicado' ? 'badge-success' : ($estadoMovDia === 'pendiente' ? 'badge-warning' : 'badge-secondary');
                        $refMostrada = ($movDia['numero_sobre'] ?? 0) ? ('#' . (int)$movDia['numero_sobre']) : ($refMovDia !== '' ? $refMovDia : '-');
                      ?>
                      <tr>
                        <td class="text-nowrap"><?= htmlspecialchars((string)($movDia['created_at'] ?? '-')) ?></td>
                        <td><span class="badge <?= $badgeTipoMovDia ?>"><?= htmlspecialchars(str_replace('_', ' ', $tipoMovDia)) ?></span></td>
                        <td><small><?= htmlspecialchars($origenMovDia) ?></small></td>
                        <td>
                          <span class="badge <?= $badgeEstadoMovDia ?>"><?= htmlspecialchars($estadoMovDia) ?></span>
                          <?php if ($adminMovDia !== '' && $estadoMovDia === 'confirmado'): ?>
                            <div><small class="text-muted">Aprobó <?= htmlspecialchars($adminMovDia) ?></small></div>
                          <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($metodoMovDia !== '' ? $metodoMovDia : '-') ?></td>
                        <td><strong><?= fmtMoneySimple($movDia['monto'] ?? 0) ?></strong></td>
                        <td><small><?= htmlspecialchars($refMostrada) ?></small></td>
                        <td><small><?= htmlspecialchars($descMovDia !== '' ? $descMovDia : '-') ?></small></td>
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

<?php include('inc/footer.php');
