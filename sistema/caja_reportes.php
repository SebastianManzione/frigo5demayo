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

$msgOk = '';
$msgErr = '';

$metodos = [];
$turnos = [];
$cajaActual = null;
$movPendientes = [];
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
    $pdoCaja->exec("CREATE TABLE IF NOT EXISTS balmanz_movimientos_caja (
      id_movimiento INT PRIMARY KEY AUTO_INCREMENT,
      id_turno_caja INT NOT NULL,
      id_cajero INT NOT NULL,
      id_admin_control INT DEFAULT NULL,
      tipo ENUM('ingreso','egreso','tirada_buzon') NOT NULL,
      id_metodo_pago INT DEFAULT NULL,
      monto DECIMAL(12,2) NOT NULL,
      numero_sobre INT DEFAULT NULL,
      referencia VARCHAR(150) DEFAULT NULL,
      descripcion TEXT DEFAULT NULL,
      observacion_control TEXT DEFAULT NULL,
      estado ENUM('pendiente','confirmado','rechazado') NOT NULL DEFAULT 'pendiente',
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      controlado_at TIMESTAMP NULL DEFAULT NULL,
      INDEX idx_mov_caja_turno (id_turno_caja),
      INDEX idx_mov_caja_estado (estado),
      INDEX idx_mov_caja_tipo (tipo),
      INDEX idx_mov_caja_fecha (created_at),
      INDEX idx_mov_caja_sobre (numero_sobre)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_movimiento'])) {
      if ($rolActual === 5) {
        $msgErr = 'No tenés permisos para controlar movimientos de caja.';
      } else {
        $accionMov = trim((string)($_POST['accion_movimiento'] ?? ''));
        $idMov = (int)($_POST['id_movimiento'] ?? 0);
        $obs = trim((string)($_POST['observacion_control'] ?? ''));
        if ($idMov <= 0) {
          $msgErr = 'Movimiento inválido.';
        } else {
          if ($accionMov === 'aprobar') {
            $stmtA = $pdoCaja->prepare("UPDATE balmanz_movimientos_caja
                                        SET estado='confirmado', id_admin_control=:idAdmin, observacion_control=:obs, controlado_at=NOW()
                                        WHERE id_movimiento=:idMov AND estado='pendiente'");
            $stmtA->execute([
              ':idAdmin' => $idUsuarioActual,
              ':obs' => $obs,
              ':idMov' => $idMov,
            ]);
            if ($stmtA->rowCount() > 0) {
              $msgOk = 'Movimiento aprobado correctamente.';
            } else {
              $msgErr = 'No se pudo aprobar (quizás ya fue controlado).';
            }
          } elseif ($accionMov === 'rechazar') {
            if ($obs === '') {
              $msgErr = 'Para rechazar, ingresá una observación.';
            } else {
              $stmtR = $pdoCaja->prepare("UPDATE balmanz_movimientos_caja
                                          SET estado='rechazado', id_admin_control=:idAdmin, observacion_control=:obs, controlado_at=NOW()
                                          WHERE id_movimiento=:idMov AND estado='pendiente'");
              $stmtR->execute([
                ':idAdmin' => $idUsuarioActual,
                ':obs' => $obs,
                ':idMov' => $idMov,
              ]);
              if ($stmtR->rowCount() > 0) {
                $msgOk = 'Movimiento rechazado correctamente.';
              } else {
                $msgErr = 'No se pudo rechazar (quizás ya fue controlado).';
              }
            }
          }
        }
      }
    }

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
    $movPorTurno = [];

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

      $sqlMovTurno = "SELECT id_turno_caja, tipo, estado, COALESCE(SUM(monto),0) AS total
                      FROM balmanz_movimientos_caja
                      WHERE id_turno_caja IN ($idsSql)
                      GROUP BY id_turno_caja, tipo, estado";
      $movRows = $pdoCaja->query($sqlMovTurno)->fetchAll();
      $movPorTurno = [];
      foreach ($movRows as $mtr) {
        $tid = (int)$mtr['id_turno_caja'];
        $tipo = (string)$mtr['tipo'];
        $estado = (string)$mtr['estado'];
        $total = (float)$mtr['total'];
        $movPorTurno[$tid][$estado][$tipo] = $total;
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

      $movConf = $movPorTurno[$idT]['confirmado'] ?? [];
      $movPend = $movPorTurno[$idT]['pendiente'] ?? [];
      $t['movimientos_confirmados'] = [
        'ingreso' => (float)($movConf['ingreso'] ?? 0),
        'egreso' => (float)($movConf['egreso'] ?? 0),
        'tirada_buzon' => (float)($movConf['tirada_buzon'] ?? 0),
      ];
      $t['movimientos_pendientes_monto'] = [
        'ingreso' => (float)($movPend['ingreso'] ?? 0),
        'egreso' => (float)($movPend['egreso'] ?? 0),
        'tirada_buzon' => (float)($movPend['tirada_buzon'] ?? 0),
      ];
      $t['ajuste_efectivo_confirmado'] =
        (float)$t['movimientos_confirmados']['ingreso']
        - (float)$t['movimientos_confirmados']['egreso']
        - (float)$t['movimientos_confirmados']['tirada_buzon'];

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

    if ($rolActual !== 5) {
      $stmtPend = $pdoCaja->query("SELECT m.*, t.nombre_cajero, t.opened_at, COALESCE(mp.nombre,'Sin método') AS metodo_nombre
                                   FROM balmanz_movimientos_caja m
                                   LEFT JOIN balmanz_caja_turnos t ON t.id_turno_caja = m.id_turno_caja
                                   LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = m.id_metodo_pago
                                   WHERE m.estado='pendiente'
                                   ORDER BY m.created_at DESC
                                   LIMIT 120");
      $movPendientes = $stmtPend ? $stmtPend->fetchAll() : [];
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

      <?php if ($msgOk !== ''): ?>
        <div class="alert alert-success"><?= htmlspecialchars($msgOk) ?></div>
      <?php endif; ?>
      <?php if ($msgErr !== ''): ?>
        <div class="alert alert-warning"><?= htmlspecialchars($msgErr) ?></div>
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

      <?php if ($rolActual !== 5): ?>
      <div class="card card-outline card-warning">
        <div class="card-header"><h3 class="card-title">Control admin de movimientos / tiradas al buzón</h3></div>
        <div class="card-body table-responsive p-0">
          <table class="table table-sm table-hover">
            <thead>
              <tr>
                <th>ID</th>
                <th>Fecha</th>
                <th>Turno</th>
                <th>Cajero</th>
                <th>Tipo</th>
                <th>Método</th>
                <th>Sobre</th>
                <th>Monto</th>
                <th>Referencia</th>
                <th>Descripción</th>
                <th>Control</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($movPendientes)): ?>
                <tr><td colspan="11" class="text-center text-muted">Sin movimientos pendientes de control</td></tr>
              <?php else: foreach ($movPendientes as $m): ?>
                <tr>
                  <td><?= (int)$m['id_movimiento'] ?></td>
                  <td><?= htmlspecialchars($m['created_at']) ?></td>
                  <td>#<?= (int)$m['id_turno_caja'] ?></td>
                  <td><?= htmlspecialchars($m['nombre_cajero'] ?? '-') ?></td>
                  <td><?= htmlspecialchars(str_replace('_', ' ', (string)$m['tipo'])) ?></td>
                  <td><?= htmlspecialchars($m['metodo_nombre'] ?? '-') ?></td>
                  <td><?= (int)($m['numero_sobre'] ?? 0) > 0 ? ('#' . (int)$m['numero_sobre']) : '-' ?></td>
                  <td><strong><?= fmtMoney($m['monto']) ?></strong></td>
                  <td><?= htmlspecialchars($m['referencia'] ?? '-') ?></td>
                  <td><?= htmlspecialchars($m['descripcion'] ?? '-') ?></td>
                  <td>
                    <form method="post" class="mb-1">
                      <input type="hidden" name="id_movimiento" value="<?= (int)$m['id_movimiento'] ?>">
                      <input type="hidden" name="accion_movimiento" value="aprobar">
                      <input type="text" name="observacion_control" class="form-control form-control-sm" placeholder="Obs (opcional)">
                      <button type="submit" class="btn btn-success btn-xs mt-1">Aprobar</button>
                    </form>
                    <form method="post">
                      <input type="hidden" name="id_movimiento" value="<?= (int)$m['id_movimiento'] ?>">
                      <input type="hidden" name="accion_movimiento" value="rechazar">
                      <input type="text" name="observacion_control" class="form-control form-control-sm" placeholder="Motivo rechazo (obligatorio)">
                      <button type="submit" class="btn btn-danger btn-xs mt-1">Rechazar</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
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
                <th>Ajuste mov.</th>
                <th>Ef. sistema</th>
                <th>Ef. contado</th>
                <th>Diferencia</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!$turnos): ?>
                <tr><td colspan="17" class="text-center text-muted">Sin turnos para el rango seleccionado</td></tr>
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
                  <td><?= fmtMoney($t['ajuste_efectivo_confirmado'] ?? 0) ?></td>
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
