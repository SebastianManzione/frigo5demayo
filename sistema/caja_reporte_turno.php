<?php include('includes.php');

function fmtMoneySimple($value)
{
  return '$' . number_format((float)$value, 2, ',', '.');
}

function buildQuery(array $base, array $extra = [])
{
  return http_build_query(array_merge($base, $extra));
}

try {
  $pdoCaja = new PDO('mysql:host=localhost;dbname=frigo5demayo;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
} catch (Exception $e) {
  $pdoCaja = null;
}

$desde = isset($_GET['desde']) && $_GET['desde'] !== '' ? (string)$_GET['desde'] : date('Y-m-01');
$hasta = isset($_GET['hasta']) && $_GET['hasta'] !== '' ? (string)$_GET['hasta'] : date('Y-m-d');
$fechaDiario = isset($_GET['fecha_diario']) && $_GET['fecha_diario'] !== '' ? (string)$_GET['fecha_diario'] : date('Y-m-d');
$estado = isset($_GET['estado']) ? strtolower(trim((string)$_GET['estado'])) : 'todos';
$idCajeroFiltro = (int)($_GET['id_cajero'] ?? 0);
$codigoMetodoFiltro = strtolower(trim((string)($_GET['codigo_metodo'] ?? '')));
$idTurnoDetalle = (int)($_GET['id_turno'] ?? 0);
$rolActual = (int)($_SESSION['login']['rol'] ?? 0);
$idUsuarioActual = (int)($_SESSION['login']['idUsuario'] ?? 0);

$errores = [];
$turnoDetalle = null;
$detallePagosMetodo = [];
$detalleVentas = [];
$detalleMovimientos = [];

$filtrosBase = [
  'desde' => $desde,
  'hasta' => $hasta,
  'fecha_diario' => $fechaDiario,
  'estado' => $estado,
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
    if ($rolActual === 5 && $idUsuarioActual > 0) {
      $sqlDetalle .= " AND t.id_cajero = :idSesion";
      $paramsDetalle[':idSesion'] = $idUsuarioActual;
    }
    $sqlDetalle .= " LIMIT 1";
    $stmtDetalle = $pdoCaja->prepare($sqlDetalle);
    $stmtDetalle->execute($paramsDetalle);
    $turnoDetalle = $stmtDetalle->fetch();

    if ($turnoDetalle) {
      $stmtPagos = $pdoCaja->prepare("SELECT COALESCE(mp.nombre, 'Sin metodo') AS metodo,
                                             COALESCE(mp.codigo, 'sin_metodo') AS codigo,
                                             COALESCE(SUM(vp.monto), 0) AS total
                                      FROM balmanz_venta_pagos vp
                                      LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                                      WHERE vp.id_turno_caja = :idTurno AND vp.estado='aplicado'
                                      GROUP BY mp.id_metodo_pago, mp.nombre, mp.codigo
                                      ORDER BY total DESC");
      $stmtPagos->execute([':idTurno' => $idTurnoDetalle]);
      $detallePagosMetodo = $stmtPagos->fetchAll();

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
    } else {
      $errores[] = 'No se encontro el turno solicitado o no tenes permiso para verlo.';
    }
  } catch (Exception $e) {
    $errores[] = $e->getMessage();
  }
} elseif (!$pdoCaja) {
  $errores[] = 'No se pudo conectar a la base local de caja.';
}

$urlVolver = 'caja_reportes?' . buildQuery($filtrosBase, ['id_turno' => $idTurnoDetalle]);
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6"><h1 class="m-0">Detalle de turno</h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="cajero">Cajero</a></li>
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($urlVolver) ?>">Reportes</a></li>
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
                    <tr><th>Efectivo sistema</th><td><?= fmtMoneySimple($turnoDetalle['efectivo_sistema'] ?? 0) ?></td></tr>
                    <tr><th>Efectivo contado</th><td><?= fmtMoneySimple($turnoDetalle['efectivo_contado'] ?? 0) ?></td></tr>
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
                    <thead style="position: sticky; top: 0; background: #f8f9fa;"><tr><th>Tipo</th><th>Estado</th><th>Monto</th><th>Ref</th></tr></thead>
                    <tbody>
                      <?php
                        $sumaPendiente = 0.0;
                        $sumaConfirmado = 0.0;
                        if (empty($detalleMovimientos)):
                      ?>
                        <tr><td colspan="4" class="text-center text-muted">Sin movimientos</td></tr>
                      <?php else:
                        foreach ($detalleMovimientos as $mv):
                          $tipo = str_replace('_', ' ', (string)$mv['tipo']);
                          $estadoMov = (string)$mv['estado'];
                          $monto = (float)($mv['monto'] ?? 0);
                          $badgeEstado = $estadoMov === 'confirmado' ? 'badge-success' : ($estadoMov === 'pendiente' ? 'badge-warning' : 'badge-danger');
                          $ref = $mv['numero_sobre'] ? '#' . (int)$mv['numero_sobre'] : ($mv['referencia'] ?? '-');
                          if ($estadoMov === 'confirmado') {
                            $sumaConfirmado += $monto;
                          }
                          if ($estadoMov === 'pendiente') {
                            $sumaPendiente += $monto;
                          }
                      ?>
                        <tr>
                          <td><small><?= htmlspecialchars($tipo) ?></small></td>
                          <td><span class="badge <?= $badgeEstado ?>" title="<?= htmlspecialchars((string)$mv['created_at']) ?>"><?= htmlspecialchars($estadoMov) ?></span></td>
                          <td><small><strong><?= fmtMoneySimple($monto) ?></strong></small></td>
                          <td><small><?= htmlspecialchars((string)$ref) ?></small></td>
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
          </div>
        </div>
      <?php endif; ?>
    </div>
  </section>
</div>

<?php include('inc/footer.php');