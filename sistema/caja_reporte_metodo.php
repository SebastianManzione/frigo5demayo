<?php include('includes.php');

function fmtMoneySimple($value)
{
  return '$' . number_format((float)$value, 2, ',', '.');
}

function buildQuery(array $base, array $extra = [])
{
  return http_build_query(array_merge($base, $extra));
}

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

$fechaDiarioDesdeSql = $fechaDiario . ' 00:00:00';
$fechaDiarioHastaSql = $fechaDiario . ' 23:59:59';
$rolActual = (int)($_SESSION['login']['rol'] ?? 0);
$idUsuarioActual = (int)($_SESSION['login']['idUsuario'] ?? 0);

$errores = [];
$metodoInfo = null;
$operaciones = [];
$resumenTurnos = [];
$totales = [
  'operaciones' => 0,
  'monto' => 0.0,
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
];

if ($codigoMetodoFiltro === '') {
  $errores[] = 'Debe indicar un metodo para ver el detalle.';
}

if ($pdoCaja && empty($errores)) {
  try {
    $stmtMetodo = $pdoCaja->prepare("SELECT codigo, nombre
                                     FROM balmanz_metodos_pago
                                     WHERE codigo = :codigo
                                     LIMIT 1");
    $stmtMetodo->execute([':codigo' => $codigoMetodoFiltro]);
    $metodoInfo = $stmtMetodo->fetch();

    $sqlOperaciones = "SELECT vp.created_at AS fecha_hora,
                              vp.venta_id,
                              vp.monto,
                              COALESCE(vp.referencia, '') AS referencia,
                              COALESCE(vp.detalle_otro, '') AS detalle_extra,
                              COALESCE(v.nombre_cliente, '') AS cliente_nombre,
                              COALESCE(v.vendedor_cierre, '') AS vendedor_nombre,
                              t.id_turno_caja,
                              t.id_cajero,
                              COALESCE(t.nombre_cajero, CONCAT('Cajero #', t.id_cajero)) AS nombre_cajero
                       FROM balmanz_venta_pagos vp
                       INNER JOIN balmanz_caja_turnos t ON t.id_turno_caja = vp.id_turno_caja
                       LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                       LEFT JOIN balmanz_ventas v ON v.venta_id = vp.venta_id
                       WHERE vp.estado = 'aplicado'
                         AND COALESCE(t.tipo_turno,'cajero') = 'cajero'
                         AND COALESCE(mp.codigo, 'sin_metodo') = :codigoMetodo
                         AND vp.created_at BETWEEN :desde AND :hasta";
    $paramsOperaciones = [
      ':codigoMetodo' => $codigoMetodoFiltro,
      ':desde' => $fechaDiarioDesdeSql,
      ':hasta' => $fechaDiarioHastaSql,
    ];
    if ($rolActual === 5 && $idUsuarioActual > 0) {
      $sqlOperaciones .= " AND t.id_cajero = :idSesion";
      $paramsOperaciones[':idSesion'] = $idUsuarioActual;
    } elseif ($idCajeroFiltro > 0) {
      $sqlOperaciones .= " AND t.id_cajero = :idCajero";
      $paramsOperaciones[':idCajero'] = $idCajeroFiltro;
    }
    $sqlOperaciones .= " ORDER BY vp.created_at DESC, vp.venta_id DESC LIMIT 2000";
    $stmtOperaciones = $pdoCaja->prepare($sqlOperaciones);
    $stmtOperaciones->execute($paramsOperaciones);
    $operaciones = $stmtOperaciones->fetchAll();

    $cajeros = [];
    $turnos = [];
    foreach ($operaciones as $op) {
      $totales['operaciones'] += 1;
      $totales['monto'] += (float)($op['monto'] ?? 0);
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
      $resumenTurnos[$keyTurno]['total'] += (float)($op['monto'] ?? 0);
    }
    $totales['cajeros'] = count($cajeros);
    $totales['turnos'] = count($turnos);

    uasort($resumenTurnos, static function ($a, $b) {
      return (int)($b['id_turno_caja'] ?? 0) <=> (int)($a['id_turno_caja'] ?? 0);
    });
  } catch (Exception $e) {
    $errores[] = $e->getMessage();
  }
} elseif (!$pdoCaja) {
  $errores[] = 'No se pudo conectar a la base local de caja.';
}

$urlVolver = 'caja_reportes?' . buildQuery($filtrosBase, ['codigo_metodo' => $codigoMetodoFiltro]);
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
            <li class="breadcrumb-item"><a href="<?= htmlspecialchars($urlVolver) ?>">Reportes</a></li>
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
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center">
          <div>
            <div class="text-muted small">Fecha operativa</div>
            <h3 class="mb-1"><?= htmlspecialchars(fmtDateLabel($fechaDiario)) ?></h3>
            <div class="text-muted">
              <?= htmlspecialchars((string)($metodoInfo['nombre'] ?? strtoupper($codigoMetodoFiltro))) ?>
              <span class="badge badge-light border ml-1"><?= htmlspecialchars($codigoMetodoFiltro) ?></span>
            </div>
          </div>
          <div>
            <a class="btn btn-outline-secondary" href="<?= htmlspecialchars($urlVolver) ?>">Volver al resumen</a>
            <button type="button" class="btn btn-dark ml-1" onclick="window.print()">Imprimir</button>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-lg-3 col-md-6 mb-3"><div class="small-box bg-primary mb-0"><div class="inner"><h3><?= (int)$totales['operaciones'] ?></h3><p>Operaciones</p></div><div class="icon"><i class="fas fa-list"></i></div></div></div>
        <div class="col-lg-3 col-md-6 mb-3"><div class="small-box bg-success mb-0"><div class="inner"><h3><?= fmtMoneySimple($totales['monto']) ?></h3><p>Total</p></div><div class="icon"><i class="fas fa-dollar-sign"></i></div></div></div>
        <div class="col-lg-3 col-md-6 mb-3"><div class="small-box bg-info mb-0"><div class="inner"><h3><?= (int)$totales['turnos'] ?></h3><p>Turnos</p></div><div class="icon"><i class="fas fa-cash-register"></i></div></div></div>
        <div class="col-lg-3 col-md-6 mb-3"><div class="small-box bg-secondary mb-0"><div class="inner"><h3><?= (int)$totales['cajeros'] ?></h3><p>Cajeros</p></div><div class="icon"><i class="fas fa-user"></i></div></div></div>
      </div>

      <div class="row">
        <div class="col-lg-4">
          <div class="card card-outline card-info">
            <div class="card-header"><h3 class="card-title">Resumen por turno</h3></div>
            <div class="card-body table-responsive p-0">
              <table class="table table-sm table-hover mb-0">
                <thead>
                  <tr><th>Turno</th><th>Cajero</th><th>Ops</th><th>Total</th></tr>
                </thead>
                <tbody>
                  <?php if (empty($resumenTurnos)): ?>
                    <tr><td colspan="4" class="text-center text-muted py-3">Sin operaciones</td></tr>
                  <?php else: foreach ($resumenTurnos as $turno): ?>
                    <tr>
                      <td>
                        <a href="<?= htmlspecialchars('caja_reporte_turno?' . buildQuery($filtrosBase, ['id_turno' => (int)$turno['id_turno_caja']])) ?>">#<?= (int)$turno['id_turno_caja'] ?></a>
                      </td>
                      <td><?= htmlspecialchars((string)$turno['nombre_cajero']) ?></td>
                      <td><?= (int)$turno['operaciones'] ?></td>
                      <td><strong><?= fmtMoneySimple($turno['total']) ?></strong></td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="col-lg-8">
          <div class="card card-outline card-success">
            <div class="card-header"><h3 class="card-title">Operaciones del metodo</h3></div>
            <div class="card-body table-responsive p-0">
              <table class="table table-sm table-hover mb-0">
                <thead>
                  <tr>
                    <th>Hora</th>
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
                    <tr><td colspan="9" class="text-center text-muted py-4">No hay operaciones para este metodo en la fecha elegida.</td></tr>
                  <?php else: foreach ($operaciones as $op): ?>
                    <tr>
                      <td><?= htmlspecialchars((string)date('H:i:s', strtotime((string)$op['fecha_hora']))) ?></td>
                      <td><a href="<?= htmlspecialchars('caja_reporte_turno?' . buildQuery($filtrosBase, ['id_turno' => (int)$op['id_turno_caja']])) ?>">#<?= (int)$op['id_turno_caja'] ?></a></td>
                      <td>#<?= htmlspecialchars((string)($op['venta_id'] ?? '-')) ?></td>
                      <td><?= htmlspecialchars((string)($op['nombre_cajero'] ?? '-')) ?></td>
                      <td><?= htmlspecialchars((string)($op['cliente_nombre'] !== '' ? $op['cliente_nombre'] : '-')) ?></td>
                      <td><?= htmlspecialchars((string)($op['vendedor_nombre'] !== '' ? $op['vendedor_nombre'] : '-')) ?></td>
                      <td><?= htmlspecialchars((string)($op['referencia'] !== '' ? $op['referencia'] : '-')) ?></td>
                      <td><?= htmlspecialchars((string)($op['detalle_extra'] !== '' ? $op['detalle_extra'] : '-')) ?></td>
                      <td><strong><?= fmtMoneySimple($op['monto'] ?? 0) ?></strong></td>
                    </tr>
                  <?php endforeach; endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<?php include('inc/footer.php');