<?php include('includes.php');

$rolActual = (int)($_SESSION['login']['rol'] ?? 0);
$idAdminActual = (int)($_SESSION['login']['idUsuario'] ?? 0);

if ($rolActual === 5) {
  alertar('Esta sección es solo para administración', 'warning');
  redireccionarLento('cajero');
  exit();
}

$desde = isset($_GET['desde']) && $_GET['desde'] !== '' ? (string)$_GET['desde'] : date('Y-m-01');
$hasta = isset($_GET['hasta']) && $_GET['hasta'] !== '' ? (string)$_GET['hasta'] : date('Y-m-d');
$desdeSql = $desde . ' 00:00:00';
$hastaSql = $hasta . ' 23:59:59';

$errores = [];
$cajasCerradas = [];
$movimientosDetalle = [];

function fmtMoneyBuzon($v)
{
  return '$' . number_format((float)$v, 2, ',', '.');
}

try {
  $pdoCaja = new PDO('mysql:host=localhost;dbname=frigo5demayo;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
} catch (Exception $e) {
  $pdoCaja = null;
  $errores[] = 'No se pudo conectar a la base de caja.';
}

if ($pdoCaja) {
  try {
    // Obtener cajas cerradas en el rango
    $stmtCajasCerradas = $pdoCaja->prepare("SELECT
                                      t.id_turno_caja,
                                      t.opened_at,
                                      t.closed_at,
                                      COALESCE(u.nombre, CONCAT('Admin #', t.id_cajero)) AS admin_nombre,
                                      t.efectivo_sistema,
                                      t.efectivo_contado,
                                      t.diferencia_efectivo,
                                      t.observaciones_apertura,
                                      t.observaciones_cierre,
                                      COUNT(DISTINCT CASE WHEN m.estado='confirmado' THEN m.id_movimiento END) AS confirmadas,
                                      COUNT(DISTINCT CASE WHEN m.estado='rechazado' THEN m.id_movimiento END) AS rechazadas,
                                      COALESCE(SUM(CASE WHEN m.estado='confirmado' THEN m.monto ELSE 0 END), 0) AS total_confirmado,
                                      COALESCE(SUM(CASE WHEN m.estado='rechazado' THEN m.monto ELSE 0 END), 0) AS total_rechazado
                                   FROM balmanz_caja_turnos t
                                   LEFT JOIN usuario u ON u.idUsuario = t.id_cajero
                                   LEFT JOIN balmanz_movimientos_caja m ON m.id_turno_admin_control = t.id_turno_caja
                                   WHERE t.estado='cerrado'
                                     AND COALESCE(t.tipo_turno,'cajero')='admin_buzon'
                                     AND t.closed_at BETWEEN :desde AND :hasta
                                   GROUP BY t.id_turno_caja
                                   ORDER BY t.closed_at DESC
                                   LIMIT 100");
    $stmtCajasCerradas->execute([':desde' => $desdeSql, ':hasta' => $hastaSql]);
    $cajasCerradas = $stmtCajasCerradas->fetchAll() ?: [];

    // Obtener todas las tiradas controladas en el rango (de cualquier caja)
    $stmtMovDetalle = $pdoCaja->prepare("SELECT 
                                      m.id_movimiento,
                                      m.id_turno_caja,
                                      m.id_turno_admin_control,
                                      m.numero_sobre,
                                      m.monto,
                                      m.estado,
                                      m.observacion_control,
                                      m.created_at,
                                      m.controlado_at,
                                      COALESCE(t.nombre_cajero, 'Cajero') AS nombre_cajero,
                                      COALESCE(u.nombre, CONCAT('Admin #', m.id_admin_control)) AS admin_nombre
                                   FROM balmanz_movimientos_caja m
                                   LEFT JOIN balmanz_caja_turnos t ON t.id_turno_caja = m.id_turno_caja
                                   LEFT JOIN usuario u ON u.idUsuario = m.id_admin_control
                                   WHERE m.tipo='tirada_buzon'
                                     AND m.estado IN ('confirmado','rechazado')
                                     AND COALESCE(m.controlado_at, m.created_at) BETWEEN :desde AND :hasta
                                   ORDER BY COALESCE(m.controlado_at, m.created_at) DESC
                                   LIMIT 500");
    $stmtMovDetalle->execute([':desde' => $desdeSql, ':hasta' => $hastaSql]);
    $movimientosDetalle = $stmtMovDetalle->fetchAll() ?: [];

  } catch (Exception $e) {
    $errores[] = $e->getMessage();
  }
}
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6"><h1 class="m-0">Histórico de Cajas de Buzón</h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="buzon_admin">Control Buzón Admin</a></li>
            <li class="breadcrumb-item active">Histórico</li>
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

      <div class="card card-outline card-warning">
        <div class="card-header">
          <h3 class="card-title">Cajas Cerradas</h3>
        </div>
        <div class="card-body">
          <form method="get" class="row align-items-end mb-3">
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
              <a class="btn btn-secondary" href="buzon_admin_historico">Este mes</a>
            </div>
          </form>
          <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
              <thead>
                <tr>
                  <th>Cierre</th><th>Apertura</th><th>Admin</th><th>Confirmadas</th><th>Rechazadas</th><th>Total Confirmado</th><th>Total Rechazado</th><th>Efectivo Sistema</th><th>Efectivo Contado</th><th>Diferencia</th><th>Obs Cierre</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($cajasCerradas)): ?>
                  <tr><td colspan="11" class="text-center text-muted">Sin cajas cerradas en el rango</td></tr>
                <?php else: foreach ($cajasCerradas as $cc): ?>
                  <tr>
                    <td><small><?= htmlspecialchars((string)($cc['closed_at'] ?? '-')) ?></small></td>
                    <td><small><?= htmlspecialchars((string)($cc['opened_at'] ?? '-')) ?></small></td>
                    <td><?= htmlspecialchars((string)($cc['admin_nombre'] ?? 'Sin admin')) ?></td>
                    <td><span class="badge badge-success"><?= (int)($cc['confirmadas'] ?? 0) ?></span></td>
                    <td><span class="badge badge-danger"><?= (int)($cc['rechazadas'] ?? 0) ?></span></td>
                    <td><strong><?= fmtMoneyBuzon($cc['total_confirmado'] ?? 0) ?></strong></td>
                    <td><strong><?= fmtMoneyBuzon($cc['total_rechazado'] ?? 0) ?></strong></td>
                    <td><strong><?= fmtMoneyBuzon($cc['efectivo_sistema'] ?? 0) ?></strong></td>
                    <td><strong><?= fmtMoneyBuzon($cc['efectivo_contado'] ?? 0) ?></strong></td>
                    <td><?php $dif = (float)($cc['diferencia_efectivo'] ?? 0); ?>
                      <span class="<?= $dif == 0 ? 'badge badge-success' : ($dif > 0 ? 'badge badge-info' : 'badge badge-warning') ?>">
                        <?= fmtMoneyBuzon($dif) ?>
                      </span>
                    </td>
                    <td><small><?= htmlspecialchars((string)($cc['observaciones_cierre'] ?? '-')) ?></small></td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card card-outline card-info">
        <div class="card-header">
          <h3 class="card-title">Detalle de Todas las Tiradas Controladas</h3>
          <div class="card-tools">
            <small class="text-muted">Rango: <?= htmlspecialchars($desde) ?> a <?= htmlspecialchars($hasta) ?></small>
          </div>
        </div>
        <div class="card-body">
          <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
              <thead>
                <tr>
                  <th>Controlado</th><th>Admin</th><th>Estado</th><th>Turno Caja</th><th>Turno Admin</th><th>Cajero</th><th>Sobre</th><th>Monto</th><th>Obs Control</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($movimientosDetalle)): ?>
                  <tr><td colspan="9" class="text-center text-muted">Sin movimientos controlados en el rango</td></tr>
                <?php else: foreach ($movimientosDetalle as $md): ?>
                  <?php $st = (string)($md['estado'] ?? ''); ?>
                  <tr>
                    <td><small><?= htmlspecialchars((string)($md['controlado_at'] ?? $md['created_at'] ?? '-')) ?></small></td>
                    <td><?= htmlspecialchars((string)($md['admin_nombre'] ?? 'Sin admin')) ?></td>
                    <td>
                      <?php if ($st === 'confirmado'): ?>
                        <span class="badge badge-success">confirmado</span>
                      <?php elseif ($st === 'rechazado'): ?>
                        <span class="badge badge-danger">rechazado</span>
                      <?php else: ?>
                        <span class="badge badge-secondary"><?= htmlspecialchars($st) ?></span>
                      <?php endif; ?>
                    </td>
                    <td>#<?= (int)($md['id_turno_caja'] ?? 0) ?></td>
                    <td><?= (int)($md['id_turno_admin_control'] ?? 0) > 0 ? ('#' . (int)$md['id_turno_admin_control']) : '-' ?></td>
                    <td><?= htmlspecialchars((string)($md['nombre_cajero'] ?? '-')) ?></td>
                    <td><?= (int)($md['numero_sobre'] ?? 0) > 0 ? ('#' . (int)$md['numero_sobre']) : '-' ?></td>
                    <td><strong><?= fmtMoneyBuzon($md['monto'] ?? 0) ?></strong></td>
                    <td><small><?= htmlspecialchars((string)($md['observacion_control'] ?? '-')) ?></small></td>
                  </tr>
                <?php endforeach; endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="text-center mt-3">
        <a href="buzon_admin" class="btn btn-primary"><i class="fas fa-arrow-left"></i> Volver a Control de Buzón</a>
      </div>

    </div>
  </section>
</div>

<?php include('inc/footer.php'); ?>
