<?php include('includes.php');
require_once dirname(__DIR__) . '/config_db_runtime.php';
require_once __DIR__ . '/inc/caja_turno_totales.php';

function fmtMoneySimple($value)
{
  return '$' . number_format((float)$value, 2, ',', '.');
}

function buildQuery(array $base, array $extra = [])
{
  return http_build_query(array_merge($base, $extra));
}

try {
  $pdoCaja = frigoDbRuntimePdo();
} catch (Exception $e) {
  $pdoCaja = null;
}

$desde = isset($_GET['desde']) && $_GET['desde'] !== '' ? (string)$_GET['desde'] : date('Y-m-01');
$hasta = isset($_GET['hasta']) && $_GET['hasta'] !== '' ? (string)$_GET['hasta'] : date('Y-m-d');
$fechaDiario = isset($_GET['fecha_diario']) && $_GET['fecha_diario'] !== '' ? (string)$_GET['fecha_diario'] : date('Y-m-d');
$estado = isset($_GET['estado']) ? strtolower(trim((string)$_GET['estado'])) : 'todos';
$tipoTurnoFiltro = isset($_GET['tipo_turno']) ? strtolower(trim((string)$_GET['tipo_turno'])) : 'cajero';
if (!in_array($tipoTurnoFiltro, ['cajero', 'admin', 'todos'], true)) {
  $tipoTurnoFiltro = 'cajero';
}
$idCajeroFiltro = (int)($_GET['id_cajero'] ?? 0);
$codigoMetodoFiltro = strtolower(trim((string)($_GET['codigo_metodo'] ?? '')));
$idTurnoDetalle = (int)($_GET['id_turno'] ?? 0);
$rolActual = (int)($_SESSION['login']['rol'] ?? 0);
$idUsuarioActual = (int)($_SESSION['login']['idUsuario'] ?? 0);
$puedeVerTodosCajeros = ($rolActual === 22);
if (!$puedeVerTodosCajeros) {
  $tipoTurnoFiltro = 'cajero';
  $idCajeroFiltro = $idUsuarioActual;
}

$errores = [];
$turnoDetalle = null;
$detallePagosMetodo = [];
$detalleVentas = [];
$detalleMovimientos = [];
$detalleIngresosMercaderia = [];
$resumenMovimientos = [
  'ingresos_confirmados' => 0.0,
  'egresos_confirmados' => 0.0,
  'tiradas_confirmadas' => 0.0,
  'pendientes' => 0.0,
];

$filtrosBase = [
  'desde' => $desde,
  'hasta' => $hasta,
  'fecha_diario' => $fechaDiario,
  'estado' => $estado,
  'tipo_turno' => $tipoTurnoFiltro,
  'id_cajero' => $idCajeroFiltro,
  'codigo_metodo' => $codigoMetodoFiltro,
];

if ($idTurnoDetalle <= 0) {
  $errores[] = 'Debe indicar un turno para ver el detalle.';
}

if ($pdoCaja && empty($errores)) {
  try {
    $sqlDetalle = "SELECT t.*,
                          COALESCE(p.ventas, 0) AS ventas,
                          COALESCE(p.cobrado, 0) AS cobrado
                   FROM balmanz_caja_turnos t
                   LEFT JOIN (
                     SELECT id_turno_caja, COUNT(DISTINCT venta_id) AS ventas, COALESCE(SUM(monto),0) AS cobrado
                     FROM balmanz_venta_pagos
                     WHERE estado='aplicado'
                     GROUP BY id_turno_caja
                   ) p ON p.id_turno_caja = t.id_turno_caja
                   WHERE t.id_turno_caja = :idTurno";
    $paramsDetalle = [':idTurno' => $idTurnoDetalle];
    if (!$puedeVerTodosCajeros) {
      $sqlDetalle .= " AND t.id_cajero = :idSesion";
      $paramsDetalle[':idSesion'] = max(0, $idUsuarioActual);
    }
    $sqlDetalle .= " LIMIT 1";
    $stmtDetalle = $pdoCaja->prepare($sqlDetalle);
    $stmtDetalle->execute($paramsDetalle);
    $turnoDetalle = $stmtDetalle->fetch();

    if ($turnoDetalle) {
      $totalesComoCajero = cajaTotalesComoCajeroPdo($pdoCaja, $turnoDetalle);
      $turnoDetalle['ventas'] = $totalesComoCajero['ventas'];
      $turnoDetalle['cobrado'] = $totalesComoCajero['cobrado'];
      $turnoDetalle['cobrado_bruto'] = $totalesComoCajero['cobrado_bruto'];
      $turnoDetalle['efectivo_esperado'] = $totalesComoCajero['efectivo_esperado'];
      $turnoDetalle['notas_credito'] = $totalesComoCajero['notas_credito'];
      $resumenMovimientos['ingresos_confirmados'] = (float)$totalesComoCajero['ajuste']['ingresos_efectivo'];
      $resumenMovimientos['egresos_confirmados'] = (float)$totalesComoCajero['ajuste']['egresos_efectivo'];
      $resumenMovimientos['tiradas_confirmadas'] = (float)$totalesComoCajero['ajuste']['tiradas_efectivo'];

      $detallePagosMetodo = cajaPagosMetodoNetoPdo($pdoCaja, $idTurnoDetalle);

      $stmtVentas = $pdoCaja->prepare("SELECT vp.venta_id,
                                              COALESCE(SUM(vp.monto), 0) AS total,
                                              COALESCE(SUM(CASE WHEN mp.codigo = 'cuenta_corriente' THEN vp.monto ELSE 0 END), 0) AS monto_cta_corriente,
                                              MAX(COALESCE(v.nombre_cliente, '')) AS cliente_nombre,
                                              MAX(COALESCE(v.vendedor_cierre, '')) AS vendedor_nombre,
                                              MAX(v.id_cliente) AS id_cliente,
                                              MAX(COALESCE(c.saldoCtaCte, 0)) AS saldo_cta_cte_cliente,
                                              MAX(COALESCE(c.ctaCte, 0)) AS cliente_tiene_cta_cte,
                                              GROUP_CONCAT(DISTINCT COALESCE(mp.codigo, 'sin_metodo') ORDER BY mp.codigo SEPARATOR ', ') AS metodos_codigos,
                                              GROUP_CONCAT(DISTINCT COALESCE(mp.nombre, 'Sin metodo') ORDER BY mp.nombre SEPARATOR ', ') AS metodos_nombres,
                                              MAX(vp.created_at) AS ultimo_pago_at
                                       FROM balmanz_venta_pagos vp
                                       LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                                       LEFT JOIN balmanz_ventas v ON v.venta_id = vp.venta_id
                                       LEFT JOIN clientes c ON c.idCliente = v.id_cliente
                                       WHERE vp.id_turno_caja = :idTurno AND vp.estado='aplicado'
                                       GROUP BY vp.venta_id
                                       ORDER BY ultimo_pago_at DESC
                                       LIMIT 400");
      $stmtVentas->execute([':idTurno' => $idTurnoDetalle]);
      $detalleVentas = $stmtVentas->fetchAll();

      $stmtMov = $pdoCaja->prepare("SELECT m.id_movimiento,
                                           m.tipo,
                                           m.estado,
                                           m.monto,
                                           m.numero_sobre,
                                           m.referencia,
                                           m.descripcion,
                                           m.created_at,
                                           COALESCE(mp.nombre, 'Sin metodo') AS metodo_nombre
                                    FROM balmanz_movimientos_caja m
                                    LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
                                    WHERE m.id_turno_caja = :idTurno
                                    ORDER BY m.created_at DESC, m.id_movimiento DESC");
      $stmtMov->execute([':idTurno' => $idTurnoDetalle]);
      $detalleMovimientos = $stmtMov->fetchAll();
      foreach ($detalleMovimientos as $movimientoTmp) {
        $estadoTmp = (string)($movimientoTmp['estado'] ?? '');
        $montoTmp = (float)($movimientoTmp['monto'] ?? 0);
        if ($estadoTmp === 'pendiente') {
          $resumenMovimientos['pendientes'] += $montoTmp;
        }
      }

      $desdeTurnoIngreso = (string)($turnoDetalle['opened_at'] ?? '');
      $hastaTurnoIngreso = (string)($turnoDetalle['closed_at'] ?? '');
      if ($desdeTurnoIngreso !== '') {
        if ($hastaTurnoIngreso === '' || $hastaTurnoIngreso === '0000-00-00 00:00:00') {
          $hastaTurnoIngreso = date('Y-m-d H:i:s');
        }
        $stmtIngresosMercaderia = $pdoCaja->prepare("SELECT sim.idIngresoStock,
                                                            sim.idProducto,
                                                            sim.cantidad,
                                                            sim.detalle,
                                                            sim.precioCosto,
                                                            sim.fechaAlta,
                                                            sim.fuente_sistema,
                                                            COALESCE(prod.nombre, CONCAT('Producto #', sim.idProducto)) AS producto_nombre,
                                                            COALESCE(prov.nombre, '') AS proveedor_nombre,
                                                            COALESCE(su.nombre, '') AS ubicacion_nombre
                                                     FROM stock_ingresos_mercaderia sim
                                                     LEFT JOIN productos prod ON prod.idProducto = sim.idProducto
                                                     LEFT JOIN proveedores prov ON prov.idProveedor = sim.idProveedor
                                                     LEFT JOIN stock_ubicaciones su ON su.idUbicacion = sim.idUbicacion
                                                     WHERE sim.idUsuario = :idUsuarioIngreso
                                                       AND sim.fechaAlta BETWEEN :desdeIngreso AND :hastaIngreso
                                                     ORDER BY sim.fechaAlta DESC, sim.idIngresoStock DESC
                                                     LIMIT 250");
        $stmtIngresosMercaderia->execute([
          ':idUsuarioIngreso' => (int)($turnoDetalle['id_cajero'] ?? 0),
          ':desdeIngreso' => $desdeTurnoIngreso,
          ':hastaIngreso' => $hastaTurnoIngreso,
        ]);
        $detalleIngresosMercaderia = $stmtIngresosMercaderia->fetchAll();
      }
    } else {
      $errores[] = 'No se encontro el turno solicitado o no tenes permiso para verlo.';
    }
  } catch (Exception $e) {
    $errores[] = $e->getMessage();
  }
} elseif (!$pdoCaja) {
  $errores[] = 'No se pudo conectar a la base local de caja.';
}

$esTurnoAbierto = is_array($turnoDetalle) && (string)($turnoDetalle['estado'] ?? '') === 'abierto';
$urlVolverBase = $esTurnoAbierto ? 'caja_actual' : 'caja_historica';
$urlVolver = $urlVolverBase . '?' . buildQuery($filtrosBase, ['id_turno' => $idTurnoDetalle]);
$labelVolver = $esTurnoAbierto ? 'Caja actual' : 'Caja histórica';
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6"><h1 class="m-0">Detalle de turno</h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="cajero">Cajero</a></li>
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($urlVolver) ?>"><?= htmlspecialchars($labelVolver) ?></a></li>
            <li class="breadcrumb-item active">Turno</li>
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

      <?php if ($turnoDetalle): ?>
        <div class="card card-outline card-dark">
          <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title">Turno #<?= (int)$turnoDetalle['id_turno_caja'] ?> - <?= htmlspecialchars((string)($turnoDetalle['nombre_cajero'] ?? '-')) ?></h3>
            <div>
              <a class="btn btn-sm btn-outline-secondary" href="<?= htmlspecialchars($urlVolver) ?>">Volver al resumen</a>
              <button type="button" class="btn btn-sm btn-dark ml-1" onclick="window.print()">Imprimir</button>
            </div>
          </div>
          <div class="card-body">
            <div class="row mb-3">
              <div class="col-md-3"><strong>Estado:</strong> <?= htmlspecialchars((string)$turnoDetalle['estado']) ?></div>
              <div class="col-md-3"><strong>Apertura:</strong> <?= htmlspecialchars((string)($turnoDetalle['opened_at'] ?? '-')) ?></div>
              <div class="col-md-3"><strong>Cierre:</strong> <?= htmlspecialchars((string)($turnoDetalle['closed_at'] ?? '-')) ?></div>
              <div class="col-md-3"><strong>Fondo inicial:</strong> <?= fmtMoneySimple($turnoDetalle['fondo_inicial'] ?? 0) ?></div>
            </div>

            <?php if (strcasecmp((string)($turnoDetalle['tipo_turno'] ?? 'cajero'), 'cajero') === 0): ?>
              <div class="alert alert-light border mb-3">
                Este detalle corresponde a una caja de cajero. Acá pueden aparecer ingresos generados desde cajero común, por ejemplo rendición de chofer, cobro de cuenta corriente o movimiento manual. Si un movimiento no muestra proveedor es porque ese dato no queda guardado en la tabla de movimientos de caja de este turno.
              </div>
            <?php endif; ?>

            <div class="row">
              <div class="col-md-4">
                <h5 class="mb-2">Cobros por metodo</h5>
                <table class="table table-sm table-bordered">
                  <thead><tr><th>Metodo</th><th>Total</th></tr></thead>
                  <tbody>
                    <?php if (empty($detallePagosMetodo)): ?>
                      <tr><td colspan="2" class="text-center text-muted">Sin cobros aplicados</td></tr>
                    <?php else: foreach ($detallePagosMetodo as $pm): ?>
                      <tr>
                        <td>
                          <a href="<?= htmlspecialchars('caja_reporte_metodo?' . buildQuery($filtrosBase, ['codigo_metodo' => (string)($pm['codigo'] ?? '')])) ?>">
                            <?= htmlspecialchars((string)$pm['metodo']) ?>
                          </a>
                          <?php if ((float)($pm['notas_credito'] ?? 0) > 0.001): ?>
                            <small class="text-warning">(-NC <?= fmtMoneySimple($pm['notas_credito']) ?>)</small>
                          <?php endif; ?>
                        </td>
                        <td><strong><?= fmtMoneySimple($pm['total'] ?? 0) ?></strong></td>
                      </tr>
                    <?php endforeach; endif; ?>
                    <tr class="table-primary">
                      <th>Total</th>
                      <th><?= fmtMoneySimple($turnoDetalle['cobrado'] ?? 0) ?></th>
                    </tr>
                  </tbody>
                </table>
              </div>

              <div class="col-md-4">
                <h5 class="mb-2">Arqueo del turno</h5>
                <?php $difDet = (float)($turnoDetalle['diferencia_efectivo'] ?? 0); ?>
                <table class="table table-sm table-bordered">
                  <tbody>
                    <tr><th>Ventas cobradas</th><td><?= (int)($turnoDetalle['ventas'] ?? 0) ?></td></tr>
                    <tr><th>Cobrado</th><td><?= fmtMoneySimple($turnoDetalle['cobrado'] ?? 0) ?></td></tr>
                    <?php if ((float)($turnoDetalle['notas_credito'] ?? 0) > 0.001): ?>
                    <tr><th>Notas de crédito</th><td class="text-warning">-<?= fmtMoneySimple($turnoDetalle['notas_credito'] ?? 0) ?></td></tr>
                    <?php endif; ?>
                    <tr><th>Ingresos confirmados</th><td class="text-success"><?= fmtMoneySimple($resumenMovimientos['ingresos_confirmados']) ?></td></tr>
                    <tr><th>Egresos confirmados</th><td class="text-danger"><?= fmtMoneySimple($resumenMovimientos['egresos_confirmados']) ?></td></tr>
                    <tr><th>Tiradas confirmadas</th><td class="text-info"><?= fmtMoneySimple($resumenMovimientos['tiradas_confirmadas']) ?></td></tr>
                    <tr><th>Movimientos pendientes</th><td><?= fmtMoneySimple($resumenMovimientos['pendientes']) ?></td></tr>
                    <tr><th>Efectivo esperado</th><td><strong><?= fmtMoneySimple($turnoDetalle['efectivo_esperado'] ?? 0) ?></strong></td></tr>
                    <?php if ((string)($turnoDetalle['estado'] ?? '') === 'cerrado'): ?>
                    <tr><th>Efectivo sistema</th><td><?= fmtMoneySimple($turnoDetalle['efectivo_sistema'] ?? 0) ?></td></tr>
                    <tr><th>Efectivo contado</th><td><?= fmtMoneySimple($turnoDetalle['efectivo_contado'] ?? 0) ?></td></tr>
                    <?php endif; ?>
                    <tr>
                      <th>Diferencia</th>
                      <td><span class="badge <?= $difDet == 0 ? 'badge-secondary' : ($difDet > 0 ? 'badge-warning' : 'badge-danger') ?>"><?= fmtMoneySimple($difDet) ?></span></td>
                    </tr>
                  </tbody>
                </table>
              </div>

              <div class="col-md-4">
                <h5 class="mb-2">Movimientos de caja</h5>
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                  <table class="table table-sm table-bordered mb-0">
                    <thead style="position: sticky; top: 0; background: #f8f9fa;"><tr><th>Tipo</th><th>Origen</th><th>Estado</th><th>Monto</th><th>Metodo</th><th>Referencia</th><th>Descripcion</th></tr></thead>
                    <tbody>
                      <?php
                        $sumaPendiente = 0.0;
                        $sumaConfirmado = 0.0;
                        if (empty($detalleMovimientos)):
                      ?>
                        <tr><td colspan="7" class="text-center text-muted">Sin movimientos</td></tr>
                      <?php else:
                        foreach ($detalleMovimientos as $mv):
                          $tipoRaw = (string)($mv['tipo'] ?? '');
                          $tipo = str_replace('_', ' ', $tipoRaw);
                          $estadoMov = (string)$mv['estado'];
                          $monto = (float)($mv['monto'] ?? 0);
                          $badgeTipo = $tipoRaw === 'ingreso' ? 'badge-success' : ($tipoRaw === 'egreso' ? 'badge-danger' : 'badge-info');
                          $badgeEstado = $estadoMov === 'confirmado' ? 'badge-success' : ($estadoMov === 'pendiente' ? 'badge-warning' : 'badge-danger');
                          $refRaw = trim((string)($mv['referencia'] ?? ''));
                          $ref = $mv['numero_sobre'] ? '#' . (int)$mv['numero_sobre'] : ($refRaw !== '' ? $refRaw : '-');
                          $descripcionMov = trim((string)($mv['descripcion'] ?? ''));
                          $metodoMov = trim((string)($mv['metodo_nombre'] ?? ''));
                          $origenMov = 'Movimiento de caja';
                          if ($tipoRaw === 'tirada_buzon') {
                            $origenMov = 'Tirada al buzón';
                          } elseif ($refRaw === 'rendicion_chofer') {
                            $origenMov = 'Rendición de chofer';
                          } elseif ($refRaw === 'cobro_cta_cte') {
                            $origenMov = 'Cobro cuenta corriente';
                          } elseif ($refRaw === 'pago_proveedor') {
                            $origenMov = 'Pago a proveedor';
                          } elseif ($tipoRaw === 'ingreso') {
                            $origenMov = 'Ingreso manual';
                          } elseif ($tipoRaw === 'egreso') {
                            $origenMov = 'Egreso manual';
                          }
                          if ($estadoMov === 'confirmado') {
                            $sumaConfirmado += $monto;
                          }
                          if ($estadoMov === 'pendiente') {
                            $sumaPendiente += $monto;
                          }
                      ?>
                        <tr>
                          <td><span class="badge <?= $badgeTipo ?>"><?= htmlspecialchars($tipo) ?></span></td>
                          <td><small><?= htmlspecialchars($origenMov) ?></small></td>
                          <td><span class="badge <?= $badgeEstado ?>" title="<?= htmlspecialchars((string)$mv['created_at']) ?>"><?= htmlspecialchars($estadoMov) ?></span></td>
                          <td><small><strong><?= fmtMoneySimple($monto) ?></strong></small></td>
                          <td><small><?= htmlspecialchars($metodoMov !== '' ? $metodoMov : '-') ?></small></td>
                          <td><small><?= htmlspecialchars((string)$ref) ?></small></td>
                          <td><small><?= htmlspecialchars($descripcionMov !== '' ? $descripcionMov : '-') ?></small></td>
                        </tr>
                      <?php endforeach; endif; ?>
                    </tbody>
                  </table>
                </div>
                <?php if ($sumaPendiente > 0 || $sumaConfirmado > 0): ?>
                  <div class="mt-2 pt-2 border-top" style="font-size: 12px;">
                    <?php if ($sumaConfirmado > 0): ?>
                      <div><strong>Confirmado:</strong> <span class="badge badge-success"><?= fmtMoneySimple($sumaConfirmado) ?></span></div>
                    <?php endif; ?>
                    <?php if ($sumaPendiente > 0): ?>
                      <div><strong>Pendiente:</strong> <span class="badge badge-warning"><?= fmtMoneySimple($sumaPendiente) ?></span></div>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>

            <h5 class="mt-3 mb-2">Ventas del turno</h5>
            <div class="table-responsive">
              <table class="table table-sm table-hover table-bordered mb-0">
                <thead>
                  <tr>
                    <th>Venta ID</th>
                    <th>Cliente</th>
                    <th>Vendedor</th>
                    <th>Cta cte</th>
                    <th>Metodos</th>
                    <th>Codigos</th>
                    <th>Total</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($detalleVentas)): ?>
                    <tr><td colspan="7" class="text-center text-muted">Sin ventas aplicadas en este turno</td></tr>
                  <?php else: foreach ($detalleVentas as $v): ?>
                    <?php
                      $montoCta = (float)($v['monto_cta_corriente'] ?? 0);
                      $saldoCta = (float)($v['saldo_cta_cte_cliente'] ?? 0);
                      $tieneCta = (int)($v['cliente_tiene_cta_cte'] ?? 0) === 1;
                      $usoCtaEnVenta = $montoCta > 0;
                      $txtCta = '-';
                      if ($usoCtaEnVenta) {
                        $txtCta = 'Pago cta: ' . fmtMoneySimple($montoCta) . ' | Saldo: ' . fmtMoneySimple($saldoCta);
                      } elseif ($tieneCta) {
                        $txtCta = 'Cliente con cta | Saldo: ' . fmtMoneySimple($saldoCta);
                      }
                    ?>
                    <tr>
                      <td><?= htmlspecialchars((string)($v['venta_id'] ?? '-')) ?></td>
                      <td><?= htmlspecialchars((string)($v['cliente_nombre'] !== '' ? $v['cliente_nombre'] : '-')) ?></td>
                      <td><?= htmlspecialchars((string)($v['vendedor_nombre'] !== '' ? $v['vendedor_nombre'] : '-')) ?></td>
                      <td><?= htmlspecialchars($txtCta) ?></td>
                      <td><?= htmlspecialchars((string)($v['metodos_nombres'] ?? '-')) ?></td>
                      <td><?= htmlspecialchars((string)($v['metodos_codigos'] ?? '-')) ?></td>
                      <td><strong><?= fmtMoneySimple($v['total'] ?? 0) ?></strong></td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>

            <h5 class="mt-3 mb-2">Ingresos de mercadería del turno</h5>
            <div class="table-responsive">
              <table class="table table-sm table-hover table-bordered mb-0">
                <thead>
                  <tr>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th>Cantidad</th>
                    <th>Proveedor</th>
                    <th>Ubicación</th>
                    <th>Detalle</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($detalleIngresosMercaderia)): ?>
                    <tr><td colspan="6" class="text-center text-muted">Sin ingresos de mercadería en este turno</td></tr>
                  <?php else: foreach ($detalleIngresosMercaderia as $ing): ?>
                    <tr>
                      <td class="text-nowrap"><?= htmlspecialchars((string)($ing['fechaAlta'] ?? '-')) ?></td>
                      <td><?= htmlspecialchars((string)($ing['producto_nombre'] ?? '-')) ?></td>
                      <td><?= htmlspecialchars((string)number_format((float)($ing['cantidad'] ?? 0), 3, ',', '.')) ?></td>
                      <td><?= htmlspecialchars((string)(trim((string)($ing['proveedor_nombre'] ?? '')) !== '' ? $ing['proveedor_nombre'] : 'Sin proveedor')) ?></td>
                      <td><?= htmlspecialchars((string)(trim((string)($ing['ubicacion_nombre'] ?? '')) !== '' ? $ing['ubicacion_nombre'] : '-')) ?></td>
                      <td><?= htmlspecialchars((string)(trim((string)($ing['detalle'] ?? '')) !== '' ? $ing['detalle'] : '-')) ?></td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>

<?php include('inc/footer.php');