<?php include('includes.php');

try {
  $pdoCaja = new PDO('mysql:host=localhost;dbname=frigo5demayo;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
} catch (Exception $e) {
  $pdoCaja = null;
}

$desde = isset($_GET['desde']) && $_GET['desde'] !== '' ? $_GET['desde'] : date('Y-m-01');
$hasta = isset($_GET['hasta']) && $_GET['hasta'] !== '' ? $_GET['hasta'] : date('Y-m-d');

$desdeSql = $desde . ' 00:00:00';
$hastaSql = $hasta . ' 23:59:59';

$rolActual = (int)($_SESSION['login']['rol'] ?? 0);
$idUsuarioActual = (int)($_SESSION['login']['idUsuario'] ?? 0);
$whereCajero = '';
if ($rolActual === 5 && $idUsuarioActual > 0) {
  $whereCajero = " AND t.id_cajero = " . $idUsuarioActual;
}

$metodos = [];
$turnos = [];
$cajaActual = null;
$errores = [];

$totales = [
  'turnos' => 0,
  'ventas' => 0,
  'cobrado' => 0.0,
  'dif_efectivo' => 0.0,
  'efectivo' => 0.0,
  'debito' => 0.0,
  'credito' => 0.0,
  'transferencia' => 0.0,
  'qr' => 0.0,
  'otro' => 0.0,
];

function fmtMoney($v){
  return '$' . number_format((float)$v, 2, ',', '.');
}

if ($pdoCaja) {
  try {
    $metodos = $pdoCaja->query("SELECT codigo, nombre, color_hex FROM balmanz_metodos_pago WHERE activo=1 ORDER BY orden_visual ASC")->fetchAll();

    $sqlTurnos = "SELECT
                    t.*,
                    COALESCE(p.ventas_cobradas, 0) AS ventas_cobradas_calc,
                    COALESCE(p.total_cobrado, 0) AS total_cobrado_calc
                  FROM balmanz_caja_turnos t
                  LEFT JOIN (
                    SELECT id_turno_caja,
                           COUNT(DISTINCT venta_id) AS ventas_cobradas,
                           COALESCE(SUM(monto), 0) AS total_cobrado
                    FROM balmanz_venta_pagos
                    WHERE estado = 'aplicado'
                    GROUP BY id_turno_caja
                  ) p ON p.id_turno_caja = t.id_turno_caja
                  WHERE t.opened_at BETWEEN :desde AND :hasta$whereCajero
                  ORDER BY t.opened_at DESC
                  LIMIT 200";

    $stmt = $pdoCaja->prepare($sqlTurnos);
    $stmt->execute([':desde' => $desdeSql, ':hasta' => $hastaSql]);
    $turnos = $stmt->fetchAll();

    // Caja actual abierta del cajero (o global para admin)
    $sqlCajaActual = "SELECT t.*
                      FROM balmanz_caja_turnos t
                      WHERE t.estado='abierto'" . ($rolActual === 5 && $idUsuarioActual > 0 ? " AND t.id_cajero = $idUsuarioActual" : '') . "
                      ORDER BY t.opened_at DESC
                      LIMIT 1";
    $cajaActual = $pdoCaja->query($sqlCajaActual)->fetch();

    $turnoIds = array_map(function($t){ return (int)$t['id_turno_caja']; }, $turnos);
    $metodoPorTurno = [];

    if (!empty($turnoIds)) {
      $idsSql = implode(',', $turnoIds);
      $sqlMetTurno = "SELECT vp.id_turno_caja, mp.codigo, COALESCE(SUM(vp.monto),0) AS total
                      FROM balmanz_venta_pagos vp
                      JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago
                      WHERE vp.estado='aplicado' AND vp.id_turno_caja IN ($idsSql)
                      GROUP BY vp.id_turno_caja, mp.codigo";
      $rows = $pdoCaja->query($sqlMetTurno)->fetchAll();
      foreach ($rows as $r) {
        $tid = (int)$r['id_turno_caja'];
        $cod = (string)$r['codigo'];
        $metodoPorTurno[$tid][$cod] = (float)$r['total'];
      }
    }

    foreach ($turnos as &$t) {
      $idT = (int)$t['id_turno_caja'];
      $t['metodos'] = [
        'efectivo' => (float)($metodoPorTurno[$idT]['efectivo'] ?? 0),
        'debito' => (float)($metodoPorTurno[$idT]['debito'] ?? 0),
        'credito' => (float)($metodoPorTurno[$idT]['credito'] ?? 0),
        'transferencia' => (float)($metodoPorTurno[$idT]['transferencia'] ?? 0),
        'qr' => (float)($metodoPorTurno[$idT]['qr'] ?? 0),
        'otro' => (float)($metodoPorTurno[$idT]['otro'] ?? 0),
      ];

      $totales['turnos']++;
      $totales['ventas'] += (int)($t['ventas_cobradas_calc'] ?? 0);
      $totales['cobrado'] += (float)($t['total_cobrado_calc'] ?? 0);
      $totales['dif_efectivo'] += (float)($t['diferencia_efectivo'] ?? 0);
      foreach ($t['metodos'] as $cod => $monto) {
        if (isset($totales[$cod])) $totales[$cod] += (float)$monto;
      }
    }
    unset($t);

    if ($cajaActual) {
      $idActual = (int)$cajaActual['id_turno_caja'];
      $sqlActMet = "SELECT mp.codigo, mp.nombre, mp.color_hex, COALESCE(SUM(vp.monto),0) AS total
                    FROM balmanz_metodos_pago mp
                    LEFT JOIN balmanz_venta_pagos vp ON vp.id_metodo_pago = mp.id_metodo_pago AND vp.id_turno_caja = $idActual AND vp.estado='aplicado'
                    WHERE mp.activo=1
                    GROUP BY mp.id_metodo_pago
                    ORDER BY mp.orden_visual ASC";
      $cajaActual['metodos'] = $pdoCaja->query($sqlActMet)->fetchAll();
      $cajaActual['gran_total'] = 0;
      $cajaActual['ventas_calc'] = 0;
      foreach ($cajaActual['metodos'] as $m) {
        $cajaActual['gran_total'] += (float)$m['total'];
      }
      $cajaActual['ventas_calc'] = (int)$pdoCaja->query("SELECT COUNT(DISTINCT venta_id) c FROM balmanz_venta_pagos WHERE id_turno_caja=$idActual AND estado='aplicado'")->fetch()['c'];
    }

  } catch (Exception $e) {
    $errores[] = $e->getMessage();
  }
} else {
  $errores[] = 'No se pudo conectar a la base local de caja (frigo5demayo).';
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
        <div class="alert alert-danger">
          <?php foreach ($errores as $err): ?>
            <div><?= htmlspecialchars($err) ?></div>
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
            <div class="col-md-3">
              <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i> Filtrar</button>
              <a class="btn btn-secondary" href="caja_reportes">Hoy</a>
            </div>
            <div class="col-md-3 text-md-right mt-2 mt-md-0">
              <a class="btn btn-success" href="cajero"><i class="fas fa-cash-register"></i> Ir a Cajero</a>
            </div>
          </form>
        </div>
      </div>

      <?php if ($cajaActual): ?>
      <div class="card card-warning card-outline">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-store"></i> Caja actual abierta (Turno #<?= (int)$cajaActual['id_turno_caja'] ?>)</h3>
        </div>
        <div class="card-body">
          <div class="row mb-3">
            <div class="col-md-3"><strong>Cajero:</strong> <?= htmlspecialchars($cajaActual['nombre_cajero'] ?? '-') ?></div>
            <div class="col-md-3"><strong>Apertura:</strong> <?= htmlspecialchars($cajaActual['opened_at'] ?? '-') ?></div>
            <div class="col-md-3"><strong>Fondo inicial:</strong> <?= fmtMoney($cajaActual['fondo_inicial'] ?? 0) ?></div>
            <div class="col-md-3"><strong>Ventas:</strong> <?= (int)($cajaActual['ventas_calc'] ?? 0) ?></div>
          </div>
          <div class="table-responsive">
            <table class="table table-sm table-bordered">
              <thead>
                <tr>
                  <th>Método</th>
                  <th>Total</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach (($cajaActual['metodos'] ?? []) as $m): ?>
                <tr>
                  <td>
                    <span class="badge" style="background:<?= htmlspecialchars($m['color_hex'] ?: '#6b7280') ?>">&nbsp;</span>
                    <?= htmlspecialchars($m['nombre']) ?>
                  </td>
                  <td><?= fmtMoney($m['total']) ?></td>
                </tr>
                <?php endforeach; ?>
                <tr class="table-primary">
                  <th>Total caja actual</th>
                  <th><?= fmtMoney($cajaActual['gran_total'] ?? 0) ?></th>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
      <?php endif; ?>

      <div class="row">
        <div class="col-md-2 col-6">
          <div class="small-box bg-info"><div class="inner"><h3><?= (int)$totales['turnos'] ?></h3><p>Turnos</p></div><div class="icon"><i class="fas fa-calendar"></i></div></div>
        </div>
        <div class="col-md-2 col-6">
          <div class="small-box bg-success"><div class="inner"><h3><?= (int)$totales['ventas'] ?></h3><p>Ventas</p></div><div class="icon"><i class="fas fa-shopping-cart"></i></div></div>
        </div>
        <div class="col-md-2 col-6">
          <div class="small-box bg-primary"><div class="inner"><h3><?= fmtMoney($totales['cobrado']) ?></h3><p>Cobrado</p></div><div class="icon"><i class="fas fa-dollar-sign"></i></div></div>
        </div>
        <div class="col-md-2 col-6">
          <div class="small-box bg-dark"><div class="inner"><h3><?= fmtMoney($totales['efectivo']) ?></h3><p>Efectivo</p></div><div class="icon"><i class="fas fa-money-bill-wave"></i></div></div>
        </div>
        <div class="col-md-2 col-6">
          <div class="small-box bg-indigo"><div class="inner"><h3><?= fmtMoney($totales['debito'] + $totales['credito']) ?></h3><p>Tarjetas</p></div><div class="icon"><i class="fas fa-credit-card"></i></div></div>
        </div>
        <div class="col-md-2 col-6">
          <?php $clsDif = $totales['dif_efectivo'] == 0 ? 'bg-secondary' : ($totales['dif_efectivo'] > 0 ? 'bg-warning' : 'bg-danger'); ?>
          <div class="small-box <?= $clsDif ?>"><div class="inner"><h3><?= fmtMoney($totales['dif_efectivo']) ?></h3><p>Diferencia Ef.</p></div><div class="icon"><i class="fas fa-balance-scale"></i></div></div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h3 class="card-title">Detalle profesional de cierres por turno</h3></div>
        <div class="card-body table-responsive p-0">
          <table class="table table-hover table-sm text-nowrap">
            <thead>
              <tr>
                <th>ID</th>
                <th>Estado</th>
                <th>Cajero</th>
                <th>Apertura</th>
                <th>Cierre</th>
                <th>Ventas</th>
                <th>Total</th>
                <th>Efectivo</th>
                <th>Débito</th>
                <th>Crédito</th>
                <th>Transferencia</th>
                <th>QR</th>
                <th>Otro</th>
                <th>Ef. sistema</th>
                <th>Ef. contado</th>
                <th>Diferencia</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$turnos): ?>
                <tr><td colspan="16" class="text-center text-muted">Sin turnos para el rango seleccionado</td></tr>
              <?php else: foreach($turnos as $t): ?>
                <tr>
                  <td><?= (int)$t['id_turno_caja'] ?></td>
                  <td><?= htmlspecialchars($t['estado']) ?></td>
                  <td><?= htmlspecialchars($t['nombre_cajero'] ?? '-') ?></td>
                  <td><?= htmlspecialchars($t['opened_at'] ?? '-') ?></td>
                  <td><?= htmlspecialchars($t['closed_at'] ?? '-') ?></td>
                  <td><?= (int)($t['ventas_cobradas_calc'] ?? 0) ?></td>
                  <td><strong><?= fmtMoney($t['total_cobrado_calc'] ?? 0) ?></strong></td>
                  <td><?= fmtMoney($t['metodos']['efectivo'] ?? 0) ?></td>
                  <td><?= fmtMoney($t['metodos']['debito'] ?? 0) ?></td>
                  <td><?= fmtMoney($t['metodos']['credito'] ?? 0) ?></td>
                  <td><?= fmtMoney($t['metodos']['transferencia'] ?? 0) ?></td>
                  <td><?= fmtMoney($t['metodos']['qr'] ?? 0) ?></td>
                  <td><?= fmtMoney($t['metodos']['otro'] ?? 0) ?></td>
                  <td><?= fmtMoney($t['efectivo_sistema'] ?? 0) ?></td>
                  <td><?= fmtMoney($t['efectivo_contado'] ?? 0) ?></td>
                  <td>
                    <?php $d = (float)($t['diferencia_efectivo'] ?? 0); ?>
                    <span class="badge <?= $d==0 ? 'badge-secondary' : ($d>0 ? 'badge-warning' : 'badge-danger') ?>"><?= fmtMoney($d) ?></span>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>
</div>

<?php include('inc/footer.php'); ?>
