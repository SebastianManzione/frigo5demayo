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
$estado = isset($_GET['estado']) ? strtolower(trim((string)$_GET['estado'])) : 'todos';
if (!in_array($estado, ['cerrado', 'abierto', 'todos'], true)) {
  $estado = 'todos';
}
$idCajeroFiltro = (int)($_GET['id_cajero'] ?? 0);
$idTurnoDetalle = (int)($_GET['id_turno'] ?? 0);

$desdeSql = $desde . ' 00:00:00';
$hastaSql = $hasta . ' 23:59:59';

$rolActual = (int)($_SESSION['login']['rol'] ?? 0);
$idUsuarioActual = (int)($_SESSION['login']['idUsuario'] ?? 0);

$errores = [];
$cajerosFiltro = [];
$turnos = [];
$turnoDetalle = null;
$detallePagosMetodo = [];
$detalleVentas = [];
$detalleMovimientos = [];

$totales = [
  'turnos' => 0,
  'ventas' => 0,
  'cobrado' => 0.0,
  'efectivo' => 0.0,
  'no_efectivo' => 0.0,
  'cuenta_corriente' => 0.0,
  'diferencia' => 0.0,
];

$filtrosBase = [
  'desde' => $desde,
  'hasta' => $hasta,
  'estado' => $estado,
  'id_cajero' => $idCajeroFiltro,
];

if ($pdoCaja) {
  try {
    if ($rolActual !== 5) {
      // Obtener nombre más reciente de cada cajero
      $cajerosFiltro = $pdoCaja->query("SELECT t.id_cajero, t.nombre_cajero
                                        FROM balmanz_caja_turnos t
                                        INNER JOIN (
                                          SELECT id_cajero, MAX(id_turno_caja) AS max_turno
                                          FROM balmanz_caja_turnos
                                          WHERE COALESCE(tipo_turno,'cajero')='cajero'
                                          GROUP BY id_cajero
                                        ) latest ON t.id_cajero = latest.id_cajero AND t.id_turno_caja = latest.max_turno
                                        ORDER BY t.nombre_cajero ASC")->fetchAll();
    }

    $condiciones = [];
    $params = [':desde' => $desdeSql, ':hasta' => $hastaSql];

    // Solo turnos de cajero (excluir admin_buzon)
    $condiciones[] = "COALESCE(t.tipo_turno,'cajero') = 'cajero'";

    if ($estado === 'cerrado') {
      $condiciones[] = "COALESCE(t.closed_at, t.opened_at) BETWEEN :desde AND :hasta";
      $condiciones[] = "t.estado='cerrado'";
    } elseif ($estado === 'abierto') {
      $condiciones[] = "t.opened_at BETWEEN :desde AND :hasta";
      $condiciones[] = "t.estado='abierto'";
    } else {
      $condiciones[] = "(t.opened_at BETWEEN :desde AND :hasta OR COALESCE(t.closed_at, t.opened_at) BETWEEN :desde AND :hasta)";
    }

    if ($rolActual === 5 && $idUsuarioActual > 0) {
      $condiciones[] = "t.id_cajero = :idSesion";
      $params[':idSesion'] = $idUsuarioActual;
    } elseif ($idCajeroFiltro > 0) {
      $condiciones[] = "t.id_cajero = :idCajero";
      $params[':idCajero'] = $idCajeroFiltro;
    }

    $whereTurnos = implode(' AND ', $condiciones);

    $sqlTurnos = "SELECT
                    t.id_turno_caja,
                    t.id_cajero,
                    t.nombre_cajero,
                    t.estado,
                    t.opened_at,
                    t.closed_at,
                    t.fondo_inicial,
                    t.efectivo_sistema,
                    t.efectivo_contado,
                    t.diferencia_efectivo,
                    COALESCE(p.ventas, 0) AS ventas,
                    COALESCE(p.cobrado, 0) AS cobrado,
                    COALESCE(p.efectivo, 0) AS efectivo,
                    COALESCE(p.no_efectivo, 0) AS no_efectivo,
                    COALESCE(p.cuenta_corriente, 0) AS cuenta_corriente
                  FROM balmanz_caja_turnos t
                  LEFT JOIN (
                    SELECT
                      vp.id_turno_caja,
                      COUNT(DISTINCT vp.venta_id) AS ventas,
                      COALESCE(SUM(vp.monto), 0) AS cobrado,
                      COALESCE(SUM(CASE WHEN mp.codigo='efectivo' THEN vp.monto ELSE 0 END), 0) AS efectivo,
                      COALESCE(SUM(CASE WHEN mp.codigo <> 'efectivo' THEN vp.monto ELSE 0 END), 0) AS no_efectivo,
                      COALESCE(SUM(CASE WHEN mp.codigo='cuenta_corriente' THEN vp.monto ELSE 0 END), 0) AS cuenta_corriente
                    FROM balmanz_venta_pagos vp
                    LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                    WHERE vp.estado='aplicado'
                    GROUP BY vp.id_turno_caja
                  ) p ON p.id_turno_caja = t.id_turno_caja
                  WHERE $whereTurnos
                  ORDER BY COALESCE(t.closed_at, t.opened_at) DESC
                  LIMIT 300";

    $stmtTurnos = $pdoCaja->prepare($sqlTurnos);
    $stmtTurnos->execute($params);
    $turnos = $stmtTurnos->fetchAll();

    foreach ($turnos as $t) {
      $totales['turnos'] += 1;
      $totales['ventas'] += (int)($t['ventas'] ?? 0);
      $totales['cobrado'] += (float)($t['cobrado'] ?? 0);
      $totales['efectivo'] += (float)($t['efectivo'] ?? 0);
      $totales['no_efectivo'] += (float)($t['no_efectivo'] ?? 0);
      $totales['cuenta_corriente'] += (float)($t['cuenta_corriente'] ?? 0);
      $totales['diferencia'] += (float)($t['diferencia_efectivo'] ?? 0);
    }

    if ($idTurnoDetalle <= 0 && !empty($turnos)) {
      $idTurnoDetalle = (int)$turnos[0]['id_turno_caja'];
    }

    if ($idTurnoDetalle > 0) {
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

         $stmtVentas = $pdoCaja->prepare("SELECT
                        vp.venta_id,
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
                      LIMIT 250");
        $stmtVentas->execute([':idTurno' => $idTurnoDetalle]);
        $detalleVentas = $stmtVentas->fetchAll();

        $stmtMov = $pdoCaja->prepare("SELECT id_movimiento, tipo, estado, monto, numero_sobre, referencia, descripcion, created_at
                                      FROM balmanz_movimientos_caja
                                      WHERE id_turno_caja = :idTurno
                                      ORDER BY created_at DESC, id_movimiento DESC");
        $stmtMov->execute([':idTurno' => $idTurnoDetalle]);
        $detalleMovimientos = $stmtMov->fetchAll();
      }
    }
  } catch (Exception $e) {
    $errores[] = $e->getMessage();
  }
} else {
  $errores[] = 'No se pudo conectar a la base local de caja.';
}
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6"><h1 class="m-0">Reportes de Caja</h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="cajero">Cajero</a></li>
            <li class="breadcrumb-item active">Reportes</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <?php if (!empty($errores)): ?>
        <div class="alert alert-danger mb-3">
          <?php foreach ($errores as $err): ?>
            <div><?= htmlspecialchars((string)$err) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div class="card card-outline card-primary">
        <div class="card-body">
          <form method="get" class="row align-items-end">
            <div class="col-md-3">
              <label>Desde</label>
              <input type="date" class="form-control" name="desde" value="<?= htmlspecialchars($desde) ?>">
            </div>
            <div class="col-md-3">
              <label>Hasta</label>
              <input type="date" class="form-control" name="hasta" value="<?= htmlspecialchars($hasta) ?>">
            </div>
            <div class="col-md-2">
              <label>Estado</label>
              <select class="form-control" name="estado">
                <option value="cerrado" <?= $estado === 'cerrado' ? 'selected' : '' ?>>Cerrados</option>
                <option value="abierto" <?= $estado === 'abierto' ? 'selected' : '' ?>>Abiertos</option>
                <option value="todos" <?= $estado === 'todos' ? 'selected' : '' ?>>Todos</option>
              </select>
            </div>
            <?php if ($rolActual !== 5): ?>
            <div class="col-md-2">
              <label>Cajero</label>
              <select class="form-control" name="id_cajero">
                <option value="0">Todos</option>
                <?php foreach ($cajerosFiltro as $cj): ?>
                  <option value="<?= (int)$cj['id_cajero'] ?>" <?= $idCajeroFiltro === (int)$cj['id_cajero'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars((string)($cj['nombre_cajero'] ?? ('Cajero #' . (int)$cj['id_cajero']))) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php endif; ?>
            <div class="col-md-2">
              <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Filtrar</button>
              <a class="btn btn-secondary" href="caja_reportes">Limpiar</a>
            </div>
          </form>
        </div>
      </div>

      <div class="row">
        <div class="col-md-2 col-6"><div class="small-box bg-info"><div class="inner"><h3><?= (int)$totales['turnos'] ?></h3><p>Turnos</p></div><div class="icon"><i class="fas fa-calendar"></i></div></div></div>
        <div class="col-md-2 col-6"><div class="small-box bg-success"><div class="inner"><h3><?= (int)$totales['ventas'] ?></h3><p>Ventas</p></div><div class="icon"><i class="fas fa-shopping-cart"></i></div></div></div>
        <div class="col-md-3 col-6"><div class="small-box bg-primary"><div class="inner"><h3><?= fmtMoneySimple($totales['cobrado']) ?></h3><p>Total cobrado</p></div><div class="icon"><i class="fas fa-dollar-sign"></i></div></div></div>
        <div class="col-md-2 col-6"><div class="small-box bg-dark"><div class="inner"><h3><?= fmtMoneySimple($totales['efectivo']) ?></h3><p>Efectivo</p></div><div class="icon"><i class="fas fa-money-bill-wave"></i></div></div></div>
        <div class="col-md-1 col-6"><div class="small-box bg-indigo"><div class="inner"><h3><?= fmtMoneySimple($totales['no_efectivo']) ?></h3><p>No efectivo</p></div><div class="icon"><i class="fas fa-credit-card"></i></div></div></div>
        <div class="col-md-2 col-6"><div class="small-box bg-teal"><div class="inner"><h3><?= fmtMoneySimple($totales['cuenta_corriente']) ?></h3><p>Cta cte</p></div><div class="icon"><i class="fas fa-file-invoice-dollar"></i></div></div></div>
        <div class="col-md-2 col-12"><?php $classDif = $totales['diferencia'] == 0 ? 'bg-secondary' : ($totales['diferencia'] > 0 ? 'bg-warning' : 'bg-danger'); ?><div class="small-box <?= $classDif ?>"><div class="inner"><h3><?= fmtMoneySimple($totales['diferencia']) ?></h3><p>Diferencia acumulada</p></div><div class="icon"><i class="fas fa-balance-scale"></i></div></div></div>
      </div>

      <div class="card card-outline card-info">
        <div class="card-header"><h3 class="card-title">Turnos</h3></div>
        <div class="card-body table-responsive p-0">
          <table class="table table-sm table-hover text-nowrap mb-0">
            <thead>
              <tr>
                <th>Detalle</th>
                <th>Turno</th>
                <th>Cajero</th>
                <th>Estado</th>
                <th>Apertura</th>
                <th>Cierre</th>
                <th>Ventas</th>
                <th>Cobrado</th>
                <th>Efectivo</th>
                <th>No efectivo</th>
                <th>Cta cte</th>
                <th>Diferencia</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($turnos)): ?>
                <tr><td colspan="12" class="text-center text-muted py-3">Sin resultados para el filtro seleccionado.</td></tr>
              <?php else: foreach ($turnos as $t): ?>
                <?php $dif = (float)($t['diferencia_efectivo'] ?? 0); ?>
                <?php $isSelected = (int)$t['id_turno_caja'] === (int)$idTurnoDetalle; ?>
                <tr class="<?= $isSelected ? 'table-primary' : '' ?>">
                  <td>
                    <a class="btn btn-xs btn-outline-primary" href="caja_reportes?<?= htmlspecialchars(buildQuery($filtrosBase, ['id_turno' => (int)$t['id_turno_caja']])) ?>">
                      Ver detalle
                    </a>
                  </td>
                  <td>#<?= (int)$t['id_turno_caja'] ?></td>
                  <td><?= htmlspecialchars((string)($t['nombre_cajero'] ?? ('Cajero #' . (int)$t['id_cajero']))) ?></td>
                  <td>
                    <?php if ((string)$t['estado'] === 'cerrado'): ?>
                      <span class="badge badge-secondary">cerrado</span>
                    <?php else: ?>
                      <span class="badge badge-success">abierto</span>
                    <?php endif; ?>
                  </td>
                  <td><?= htmlspecialchars((string)($t['opened_at'] ?? '-')) ?></td>
                  <td><?= htmlspecialchars((string)($t['closed_at'] ?? '-')) ?></td>
                  <td><?= (int)($t['ventas'] ?? 0) ?></td>
                  <td><strong><?= fmtMoneySimple($t['cobrado'] ?? 0) ?></strong></td>
                  <td><?= fmtMoneySimple($t['efectivo'] ?? 0) ?></td>
                  <td><?= fmtMoneySimple($t['no_efectivo'] ?? 0) ?></td>
                  <td><?= fmtMoneySimple($t['cuenta_corriente'] ?? 0) ?></td>
                  <td><span class="badge <?= $dif == 0 ? 'badge-secondary' : ($dif > 0 ? 'badge-warning' : 'badge-danger') ?>"><?= fmtMoneySimple($dif) ?></span></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <?php if ($turnoDetalle): ?>
      <div class="card card-outline card-dark">
        <div class="card-header">
          <h3 class="card-title">Detalle de turno #<?= (int)$turnoDetalle['id_turno_caja'] ?> - <?= htmlspecialchars((string)($turnoDetalle['nombre_cajero'] ?? '-')) ?></h3>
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
                      <td><?= htmlspecialchars((string)$pm['metodo']) ?></td>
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
                <table class="table table-sm table-bordered">
                  <thead style="position: sticky; top: 0; background: #f8f9fa;"><tr><th>Tipo</th><th>Estado</th><th>Monto</th><th>Ref</th></tr></thead>
                  <tbody>
                    <?php 
                      $sumaPendiente = 0;
                      $sumaConfirmado = 0;
                      if (empty($detalleMovimientos)): 
                    ?>
                      <tr><td colspan="4" class="text-center text-muted">Sin movimientos</td></tr>
                    <?php else: 
                      foreach ($detalleMovimientos as $mv): 
                        $tipo = str_replace('_', ' ', (string)$mv['tipo']);
                        $estado = (string)$mv['estado'];
                        $monto = (float)($mv['monto'] ?? 0);
                        $badgeEstado = $estado === 'confirmado' ? 'badge-success' : ($estado === 'pendiente' ? 'badge-warning' : 'badge-danger');
                        $ref = $mv['numero_sobre'] ? '#' . (int)$mv['numero_sobre'] : ($mv['referencia'] ?? '-');
                        
                        if ($estado === 'confirmado') $sumaConfirmado += $monto;
                        if ($estado === 'pendiente') $sumaPendiente += $monto;
                    ?>
                      <tr>
                        <td><small><?= htmlspecialchars($tipo) ?></small></td>
                        <td><span class="badge <?= $badgeEstado ?>" title="<?= htmlspecialchars((string)$mv['created_at']) ?>"><?= htmlspecialchars($estado) ?></span></td>
                        <td><small><strong><?= fmtMoneySimple($monto) ?></strong></small></td>
                        <td><small><?= htmlspecialchars($ref) ?></small></td>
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

