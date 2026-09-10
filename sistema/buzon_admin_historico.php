<?php
// ── Handler AJAX (ANTES de includes.php para evitar salida HTML) ──────────
if (isset($_GET['action']) && $_GET['action'] === 'detalle_caja') {
  session_start();
  require_once dirname(__DIR__) . '/config_db_runtime.php';
  $rolAjax = (int)($_SESSION['login']['rol'] ?? 0);
  if ($rolAjax === 0) { header('HTTP/1.1 403 Forbidden'); echo json_encode(['error' => 'Sin sesión']); exit(); }
  if ($rolAjax === 5) { header('HTTP/1.1 403 Forbidden'); echo json_encode(['error' => 'Sin permisos']); exit(); }

  header('Content-Type: application/json; charset=utf-8');
  $idCaja = (int)($_GET['id'] ?? 0);
  if ($idCaja <= 0) { echo json_encode(['error' => 'ID inválido']); exit(); }

  try {
    $pdoD = frigoDbRuntimePdo();
  } catch (Exception $e) { echo json_encode(['error' => 'Sin conexión']); exit(); }

  try {
    // Cualquier admin con acceso a esta pantalla puede ver el detalle
    $sqlTurnoAjax = "SELECT t.*, COALESCE(u.nombre, CONCAT('Admin #', t.id_cajero)) AS admin_nombre
      FROM balmanz_caja_turnos t LEFT JOIN usuario u ON u.idUsuario = t.id_cajero
      WHERE t.id_turno_caja = :id
        AND COALESCE(t.tipo_turno,'cajero') = 'admin_buzon'
      LIMIT 1";
    $stT = $pdoD->prepare($sqlTurnoAjax);
    $stT->execute([':id' => $idCaja]);
    $turnoD = $stT->fetch(PDO::FETCH_ASSOC);
    if (!$turnoD) { echo json_encode(['error' => 'Caja admin no encontrada']); exit(); }

    $stTir = $pdoD->prepare("SELECT
        m.id_movimiento, m.id_turno_caja, m.numero_sobre, m.monto, m.estado,
        m.referencia, m.descripcion, m.observacion_control, m.created_at, m.controlado_at,
        COALESCE(tc.nombre_cajero, CONCAT('Cajero #', m.id_cajero)) AS nombre_cajero,
        COALESCE(tc.codigo_vendedor, '') AS codigo_cajero
      FROM balmanz_movimientos_caja m
      LEFT JOIN balmanz_caja_turnos tc ON tc.id_turno_caja = m.id_turno_caja
      WHERE m.tipo = 'tirada_buzon' AND m.id_turno_admin_control = :id
      ORDER BY COALESCE(m.controlado_at, m.created_at) ASC");
    $stTir->execute([':id' => $idCaja]);
    $tiradas = $stTir->fetchAll(PDO::FETCH_ASSOC) ?: [];

    // Tiradas pendientes (aun no asociadas al turno admin) utiles si la caja esta abierta
    $pendientes = [];
    if ((string)($turnoD['estado'] ?? '') === 'abierto') {
      $stPend = $pdoD->prepare("SELECT
          m.id_movimiento, m.id_turno_caja, m.numero_sobre, m.monto, m.estado,
          m.referencia, m.descripcion, m.observacion_control, m.created_at, m.controlado_at,
          COALESCE(tc.nombre_cajero, CONCAT('Cajero #', m.id_cajero)) AS nombre_cajero,
          COALESCE(tc.codigo_vendedor, '') AS codigo_cajero
        FROM balmanz_movimientos_caja m
        LEFT JOIN balmanz_caja_turnos tc ON tc.id_turno_caja = m.id_turno_caja
        WHERE m.tipo = 'tirada_buzon' AND m.estado = 'pendiente'
        ORDER BY m.created_at ASC
        LIMIT 200");
      $stPend->execute();
      $pendientes = $stPend->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    $stMov = $pdoD->prepare("SELECT m.id_movimiento, m.tipo, m.monto, m.descripcion, m.referencia, m.created_at,
        COALESCE(mp.nombre, mp2.nombre, '') AS metodo_pago
      FROM balmanz_movimientos_caja m
      LEFT JOIN metodos_pago mp ON mp.idMetodoPago = m.id_metodo_pago
      LEFT JOIN balmanz_metodos_pago mp2 ON mp2.id_metodo_pago = m.id_metodo_pago
      WHERE m.id_turno_caja = :id AND m.tipo IN ('ingreso','egreso')
      ORDER BY m.created_at ASC");
    $stMov->execute([':id' => $idCaja]);
    $movsDir = $stMov->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $pagosProv = [];
    $cobrosCli = [];

    // Asegurar columnas de anulacion si faltan (por si no abrieron caja_admin aún)
    try {
      $colsCob = $pdoD->query("SHOW COLUMNS FROM cobros_clientes")->fetchAll(PDO::FETCH_ASSOC);
      $mapCob = array_column($colsCob, 'Field');
      if (!in_array('estado', $mapCob, true)) {
        $pdoD->exec("ALTER TABLE cobros_clientes ADD COLUMN estado VARCHAR(20) NOT NULL DEFAULT 'activo'");
      }
      if (!in_array('anulado_at', $mapCob, true)) {
        $pdoD->exec("ALTER TABLE cobros_clientes ADD COLUMN anulado_at DATETIME NULL DEFAULT NULL");
      }
      if (!in_array('anulado_por', $mapCob, true)) {
        $pdoD->exec("ALTER TABLE cobros_clientes ADD COLUMN anulado_por INT(11) NULL DEFAULT NULL");
      }
      if (!in_array('anulado_por_nombre', $mapCob, true)) {
        $pdoD->exec("ALTER TABLE cobros_clientes ADD COLUMN anulado_por_nombre VARCHAR(150) NULL DEFAULT NULL");
      }
      if (!in_array('motivo_anulacion', $mapCob, true)) {
        $pdoD->exec("ALTER TABLE cobros_clientes ADD COLUMN motivo_anulacion VARCHAR(500) NULL DEFAULT NULL");
      }
    } catch (Exception $eEns) {}

    try {
      $stPag = $pdoD->prepare("SELECT pp.idPago AS id, pp.monto, pp.concepto, pp.metodo_pago, pp.fecha, pp.nombre_usuario,
          COALESCE(p.nombre, CONCAT('Proveedor #', pp.idProveedor)) AS proveedor_nombre
        FROM pagos_proveedores pp
        LEFT JOIN proveedores p ON p.idProveedor = pp.idProveedor
        WHERE pp.id_turno_admin = :id
        ORDER BY pp.fecha ASC");
      $stPag->execute([':id' => $idCaja]);
      $pagosProv = $stPag->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $ePag) { $pagosProv = []; }

    try {
      $stCob = $pdoD->prepare("SELECT cc.idCobro AS id, cc.monto, cc.concepto, cc.metodo_pago, cc.fecha, cc.nombre_usuario,
          COALESCE(cc.estado,'activo') AS estado, cc.motivo_anulacion, cc.anulado_at, cc.anulado_por_nombre,
          COALESCE(c.nombre, CONCAT('Cliente #', cc.idCliente)) AS cliente_nombre
        FROM cobros_clientes cc
        LEFT JOIN clientes c ON c.idCliente = cc.idCliente
        WHERE cc.id_turno_admin = :id
        ORDER BY cc.fecha ASC");
      $stCob->execute([':id' => $idCaja]);
      $cobrosCli = $stCob->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $eCob) { $cobrosCli = []; }

    echo json_encode([
      'turno' => $turnoD,
      'tiradas' => $tiradas,
      'pendientes' => $pendientes,
      'movimientos' => $movsDir,
      'pagos_proveedores' => $pagosProv,
      'cobros_clientes' => $cobrosCli,
    ], JSON_UNESCAPED_UNICODE);
  } catch (Exception $e) {
    echo json_encode(['error' => 'Error al cargar detalle: ' . $e->getMessage()]);
  }
  exit();
}

include('includes.php');
require_once dirname(__DIR__) . '/config_db_runtime.php';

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
$cajasAbiertas = [];
$cajasCerradas = [];
$movimientosDetalle = [];

function fmtMoneyBuzon($v)
{
  return '$' . number_format((float)$v, 2, ',', '.');
}

try {
  $pdoCaja = frigoDbRuntimePdo();
} catch (Exception $e) {
  $pdoCaja = null;
  $errores[] = 'No se pudo conectar a la base de caja.';
}

if ($pdoCaja) {
  try {
    // Obtener cajas admin abiertas (actuales)
    $soloPropiaCaja = ($rolActual !== 22);
    $sqlAbiertas = "SELECT
                                      t.id_turno_caja,
                                      t.opened_at,
                                      t.id_cajero,
                                      COALESCE(u.nombre, CONCAT('Admin #', t.id_cajero)) AS admin_nombre,
                                      t.observaciones_apertura,
                                      COUNT(DISTINCT CASE WHEN m.estado='confirmado' THEN m.id_movimiento END) AS confirmadas,
                                      COUNT(DISTINCT CASE WHEN m.estado='pendiente' THEN m.id_movimiento END) AS pendientes,
                                      COALESCE(SUM(CASE WHEN m.estado='confirmado' THEN m.monto ELSE 0 END), 0) AS total_confirmado
                                   FROM balmanz_caja_turnos t
                                   LEFT JOIN usuario u ON u.idUsuario = t.id_cajero
                                   LEFT JOIN balmanz_movimientos_caja m ON m.id_turno_admin_control = t.id_turno_caja
                                   WHERE t.estado='abierto'
                                     AND COALESCE(t.tipo_turno,'cajero')='admin_buzon'";
    // Las abiertas se muestran a todos los admins con acceso a esta pantalla
    $sqlAbiertas .= ' GROUP BY t.id_turno_caja ORDER BY t.opened_at DESC LIMIT 50';
    $paramsAbiertas = [];
    $stmtAbiertas = $pdoCaja->prepare($sqlAbiertas);
    $stmtAbiertas->execute($paramsAbiertas);
    $cajasAbiertas = $stmtAbiertas->fetchAll() ?: [];

    // Obtener cajas cerradas en el rango
    $sqlCajas = "SELECT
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
                                     AND t.closed_at BETWEEN :desde AND :hasta";
    if ($soloPropiaCaja) { $sqlCajas .= ' AND t.id_cajero = :idAdmin'; }
    $sqlCajas .= ' GROUP BY t.id_turno_caja ORDER BY t.closed_at DESC LIMIT 100';
    $paramsCajas = [':desde' => $desdeSql, ':hasta' => $hastaSql];
    if ($soloPropiaCaja) { $paramsCajas[':idAdmin'] = $idAdminActual; }
    $stmtCajasCerradas = $pdoCaja->prepare($sqlCajas);
    $stmtCajasCerradas->execute($paramsCajas);
    $cajasCerradas = $stmtCajasCerradas->fetchAll() ?: [];

    // Obtener todas las tiradas controladas en el rango (de cualquier caja)
    $sqlMovDet = "SELECT 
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
                                   LEFT JOIN balmanz_caja_turnos ta ON ta.id_turno_caja = m.id_turno_admin_control
                                   LEFT JOIN balmanz_caja_turnos t  ON t.id_turno_caja  = m.id_turno_caja
                                   LEFT JOIN usuario u ON u.idUsuario = m.id_admin_control
                                   WHERE m.tipo='tirada_buzon'
                                     AND m.estado IN ('confirmado','rechazado')
                                     AND COALESCE(m.controlado_at, m.created_at) BETWEEN :desde AND :hasta";
    if ($soloPropiaCaja) { $sqlMovDet .= ' AND ta.id_cajero = :idAdmin'; }
    $sqlMovDet .= ' ORDER BY COALESCE(m.controlado_at, m.created_at) DESC LIMIT 500';
    $paramsMovDet = [':desde' => $desdeSql, ':hasta' => $hastaSql];
    if ($soloPropiaCaja) { $paramsMovDet[':idAdmin'] = $idAdminActual; }
    $stmtMovDetalle = $pdoCaja->prepare($sqlMovDet);
    $stmtMovDetalle->execute($paramsMovDet);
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

      <div class="card card-outline card-success">
        <div class="card-header">
          <h3 class="card-title">Cajas Admin Abiertas</h3>
          <div class="card-tools">
            <a href="buzon_admin" class="btn btn-sm btn-dark"><i class="fas fa-lock-open"></i> Ir a Control Buzón</a>
            <a href="caja_admin" class="btn btn-sm btn-outline-dark"><i class="fas fa-briefcase"></i> Caja Admin</a>
          </div>
        </div>
        <div class="card-body table-responsive p-0">
          <table class="table table-sm table-hover mb-0">
            <thead>
              <tr>
                <th></th><th>Turno</th><th>Admin</th><th>Apertura</th><th>Confirmadas</th><th>Pendientes</th><th>Total Confirmado</th><th>Obs Apertura</th><th></th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($cajasAbiertas)): ?>
                <tr><td colspan="9" class="text-center text-muted py-3">No hay cajas admin de buzón abiertas ahora.</td></tr>
              <?php else: foreach ($cajasAbiertas as $ca): ?>
                <tr>
                  <td>
                    <button type="button" class="btn btn-xs btn-info btn-ver-caja"
                      data-id="<?= (int)$ca['id_turno_caja'] ?>"
                      title="Ver movimientos detallados">
                      <i class="fas fa-eye"></i> Ver
                    </button>
                  </td>
                  <td><strong>#<?= (int)$ca['id_turno_caja'] ?></strong> <span class="badge badge-success">abierto</span></td>
                  <td><?= htmlspecialchars((string)($ca['admin_nombre'] ?? 'Sin admin')) ?></td>
                  <td><small><?= htmlspecialchars((string)($ca['opened_at'] ?? '-')) ?></small></td>
                  <td><span class="badge badge-success"><?= (int)($ca['confirmadas'] ?? 0) ?></span></td>
                  <td><span class="badge badge-warning"><?= (int)($ca['pendientes'] ?? 0) ?></span></td>
                  <td><strong><?= fmtMoneyBuzon($ca['total_confirmado'] ?? 0) ?></strong></td>
                  <td><small><?= htmlspecialchars((string)($ca['observaciones_apertura'] ?? '-')) ?></small></td>
                  <td><a class="btn btn-xs btn-dark" href="buzon_admin">Gestionar</a></td>
                </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>
      </div>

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
                  <th></th><th>Cierre</th><th>Apertura</th><th>Admin</th><th>Confirmadas</th><th>Rechazadas</th><th>Total Confirmado</th><th>Total Rechazado</th><th>Efectivo Sistema</th><th>Efectivo Contado</th><th>Diferencia</th><th>Obs Cierre</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($cajasCerradas)): ?>
                  <tr><td colspan="12" class="text-center text-muted">Sin cajas cerradas en el rango de fechas. Probá ampliar Desde/Hasta.</td></tr>
                <?php else: foreach ($cajasCerradas as $cc): ?>
                  <tr>
                    <td>
                      <button type="button" class="btn btn-xs btn-info btn-ver-caja"
                        data-id="<?= (int)$cc['id_turno_caja'] ?>"
                        title="Ver movimientos detallados">
                        <i class="fas fa-eye"></i> Ver
                      </button>
                      <form method="POST" action="caja_admin" class="d-inline ml-1">
                        <input type="hidden" name="accion" value="reabrir_turno">
                        <input type="hidden" name="id_turno" value="<?= (int)$cc['id_turno_caja'] ?>">
                        <button type="submit" class="btn btn-xs btn-warning" onclick="return confirm('¿Reabrir la caja #<?= (int)$cc['id_turno_caja'] ?> para modificar sus movimientos?')" title="Reabrir caja para editar o corregir movimientos">
                          <i class="fas fa-unlock"></i> Reabrir
                        </button>
                      </form>
                    </td>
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

<!-- Modal detalle de caja individual -->
<div class="modal fade" id="modalDetalleCaja" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header bg-info">
        <h5 class="modal-title text-white"><i class="fas fa-cash-register mr-2"></i>Detalle de Caja</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body" id="modalDetalleCajaBody">
        <div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<?php include('inc/footer.php'); ?>

<script>
(function () {
  function fmt(v) {
    return '$' + parseFloat(v || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }
  function esc(s) {
    if (!s) return '-';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }
  function badgeEstado(est) {
    if (est === 'confirmado') return '<span class="badge badge-success">confirmado</span>';
    if (est === 'rechazado')  return '<span class="badge badge-danger">rechazado</span>';
    if (est === 'pendiente')  return '<span class="badge badge-warning">pendiente</span>';
    return '<span class="badge badge-secondary">' + esc(est) + '</span>';
  }

  $(document).on('click', '.btn-ver-caja', function () {
    var id = $(this).data('id');
    $('#modalDetalleCajaBody').html('<div class="text-center py-4"><i class="fas fa-spinner fa-spin fa-2x"></i></div>');
    $('#modalDetalleCaja').modal('show');

    $.getJSON('buzon_admin_historico?action=detalle_caja&id=' + id, function (d) {
      if (d.error) {
        $('#modalDetalleCajaBody').html('<div class="alert alert-danger">' + esc(d.error) + '</div>');
        return;
      }
      var t = d.turno;
      var dif = parseFloat(t.diferencia_efectivo || 0);
      var difCls = dif === 0 ? 'success' : (dif > 0 ? 'info' : 'warning');

      // ── Encabezado ──────────────────────────────────────────────────────
      var html = '<div class="row mb-3">';
      html += '<div class="col-md-4"><div class="info-box bg-info"><span class="info-box-icon"><i class="fas fa-user"></i></span>';
      html += '<div class="info-box-content"><span class="info-box-text">Admin</span><span class="info-box-number">' + esc(t.admin_nombre) + '</span>';
      html += '<span class="progress-description">Turno #' + t.id_turno_caja + ' &mdash; Fondo inicial: ' + fmt(t.fondo_inicial) + '</span></div></div></div>';
      html += '<div class="col-md-4"><div class="info-box bg-secondary"><span class="info-box-icon"><i class="fas fa-clock"></i></span>';
      html += '<div class="info-box-content"><span class="info-box-text">Apertura</span><span class="info-box-number" style="font-size:1rem">' + esc(t.opened_at) + '</span>';
      html += '<span class="progress-description">Cierre: ' + esc(t.closed_at) + '</span></div></div></div>';
      html += '<div class="col-md-4"><div class="info-box bg-' + difCls + '"><span class="info-box-icon"><i class="fas fa-balance-scale"></i></span>';
      html += '<div class="info-box-content"><span class="info-box-text">Diferencia</span><span class="info-box-number">' + fmt(dif) + '</span>';
      html += '<span class="progress-description">Sistema: ' + fmt(t.efectivo_sistema) + ' / Contado: ' + fmt(t.efectivo_contado) + '</span></div></div></div>';
      html += '</div>';

      // ── Fila resumen pagos / cobros ──────────────────────────────────────
      var pagProv = parseFloat(t.total_pagos_proveedores || 0);
      var cobCli  = parseFloat(t.total_cobros_clientes  || 0);
      html += '<div class="row mb-3">';
      html += '<div class="col-md-4"><div class="info-box bg-danger"><span class="info-box-icon"><i class="fas fa-truck"></i></span>';
      html += '<div class="info-box-content"><span class="info-box-text">Pagos Proveedores</span><span class="info-box-number">' + fmt(pagProv) + '</span>';
      html += '<span class="progress-description">Egresos a proveedores en este turno</span></div></div></div>';
      html += '<div class="col-md-4"><div class="info-box bg-success"><span class="info-box-icon"><i class="fas fa-hand-holding-usd"></i></span>';
      html += '<div class="info-box-content"><span class="info-box-text">Cobros Clientes</span><span class="info-box-number">' + fmt(cobCli) + '</span>';
      html += '<span class="progress-description">Cobros cta.cte. en este turno</span></div></div></div>';
      html += '<div class="col-md-4"></div>';
      html += '</div>';

      if (t.observaciones_apertura || t.observaciones_cierre) {
        html += '<div class="row mb-2">';
        if (t.observaciones_apertura) html += '<div class="col-md-6"><div class="callout callout-info"><h6>Obs. Apertura</h6><p>' + esc(t.observaciones_apertura) + '</p></div></div>';
        if (t.observaciones_cierre)   html += '<div class="col-md-6"><div class="callout callout-warning"><h6>Obs. Cierre</h6><p>' + esc(t.observaciones_cierre) + '</p></div></div>';
        html += '</div>';
      }

      // ── Tiradas buzón ────────────────────────────────────────────────────
      var tiradas = d.tiradas || [];
      var totConf = 0, totRech = 0;
      tiradas.forEach(function(m) {
        if (m.estado === 'confirmado') totConf += parseFloat(m.monto || 0);
        if (m.estado === 'rechazado')  totRech += parseFloat(m.monto || 0);
      });

      html += '<div class="card card-outline card-success mb-3">';
      html += '<div class="card-header"><h3 class="card-title"><i class="fas fa-inbox mr-1"></i>Tiradas de Buzón (' + tiradas.length + ')';
      html += ' &nbsp;<span class="badge badge-success">Confirmado: ' + fmt(totConf) + '</span>';
      html += ' <span class="badge badge-danger">Rechazado: ' + fmt(totRech) + '</span></h3>';
      html += '<div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div></div>';
      html += '<div class="card-body p-0"><div class="table-responsive"><table class="table table-sm table-hover table-striped mb-0">';
      html += '<thead class="thead-dark"><tr><th>#Mov</th><th>Cajero</th><th>Turno Cajero</th><th>Sobre</th><th>Monto</th><th>Estado</th><th>Creado</th><th>Controlado</th><th>Obs Control</th><th>Ref/Desc</th></tr></thead><tbody>';
      if (tiradas.length === 0) {
        html += '<tr><td colspan="10" class="text-center text-muted">Sin tiradas en esta caja</td></tr>';
      } else {
        tiradas.forEach(function (m) {
          html += '<tr>';
          html += '<td><small>#' + m.id_movimiento + '</small></td>';
          html += '<td>' + esc(m.nombre_cajero) + (m.codigo_cajero ? '<br><small class="text-muted">' + esc(m.codigo_cajero) + '</small>' : '') + '</td>';
          html += '<td><small>#' + m.id_turno_caja + '</small></td>';
          html += '<td>' + (m.numero_sobre ? '#' + m.numero_sobre : '-') + '</td>';
          html += '<td><strong>' + fmt(m.monto) + '</strong></td>';
          html += '<td>' + badgeEstado(m.estado) + '</td>';
          html += '<td><small>' + esc(m.created_at) + '</small></td>';
          html += '<td><small>' + esc(m.controlado_at) + '</small></td>';
          html += '<td><small>' + esc(m.observacion_control) + '</small></td>';
          html += '<td><small>' + esc(m.referencia || m.descripcion) + '</small></td>';
          html += '</tr>';
        });
      }
      html += '</tbody></table></div></div></div>';

      // ── Pendientes (solo caja abierta) ───────────────────────────────────
      var pendientes = d.pendientes || [];
      if (pendientes.length > 0 || String(t.estado || '') === 'abierto') {
        html += '<div class="card card-outline card-warning mb-3">';
        html += '<div class="card-header"><h3 class="card-title"><i class="fas fa-hourglass-half mr-1"></i>Tiradas pendientes de aprobación (' + pendientes.length + ')</h3>';
        html += '<div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div></div>';
        html += '<div class="card-body p-0"><div class="table-responsive"><table class="table table-sm table-hover mb-0">';
        html += '<thead class="thead-dark"><tr><th>#Mov</th><th>Cajero</th><th>Turno</th><th>Sobre</th><th>Monto</th><th>Estado</th><th>Creado</th><th>Ref/Desc</th></tr></thead><tbody>';
        if (pendientes.length === 0) {
          html += '<tr><td colspan="8" class="text-center text-muted">Sin tiradas pendientes</td></tr>';
        } else {
          pendientes.forEach(function (m) {
            html += '<tr>';
            html += '<td><small>#' + m.id_movimiento + '</small></td>';
            html += '<td>' + esc(m.nombre_cajero) + '</td>';
            html += '<td><small>#' + m.id_turno_caja + '</small></td>';
            html += '<td>' + (m.numero_sobre ? '#' + m.numero_sobre : '-') + '</td>';
            html += '<td><strong>' + fmt(m.monto) + '</strong></td>';
            html += '<td>' + badgeEstado(m.estado) + '</td>';
            html += '<td><small>' + esc(m.created_at) + '</small></td>';
            html += '<td><small>' + esc(m.referencia || m.descripcion) + '</small></td>';
            html += '</tr>';
          });
        }
        html += '</tbody></table></div></div></div>';
      }

      // ── Ingresos / Egresos directos ──────────────────────────────────────
      var movs = d.movimientos || [];
      html += '<div class="card card-outline card-secondary mb-3">';
      html += '<div class="card-header"><h3 class="card-title"><i class="fas fa-exchange-alt mr-1"></i>Ingresos/Egresos directos (' + movs.length + ')</h3>';
      html += '<div class="card-tools"><button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button></div></div>';
      html += '<div class="card-body p-0"><div class="table-responsive"><table class="table table-sm table-hover mb-0">';
      html += '<thead class="thead-dark"><tr><th>Tipo</th><th>Subtipo</th><th>Monto</th><th>Método</th><th>Descripción</th><th>Fecha</th></tr></thead><tbody>';
      if (movs.length === 0) {
        html += '<tr><td colspan="6" class="text-center text-muted">Sin movimientos directos</td></tr>';
      } else {
        movs.forEach(function (m) {
          var cls = m.tipo === 'ingreso' ? 'success' : 'danger';
          var subtipoBadge = '';
          if (m.referencia === 'cobro_cta_cte') subtipoBadge = '<span class="badge badge-primary">Cobro cliente</span>';
          else if (m.referencia === 'pago_proveedor') subtipoBadge = '<span class="badge badge-warning">Pago proveedor</span>';
          else if (m.referencia) subtipoBadge = '<span class="badge badge-secondary">' + esc(m.referencia) + '</span>';
          html += '<tr class="table-' + cls + '">';
          html += '<td><span class="badge badge-' + cls + '">' + esc(m.tipo) + '</span></td>';
          html += '<td>' + subtipoBadge + '</td>';
          html += '<td><strong>' + fmt(m.monto) + '</strong></td>';
          html += '<td>' + esc(m.metodo_pago) + '</td>';
          html += '<td>' + esc(m.descripcion) + '</td>';
          html += '<td><small>' + esc(m.created_at) + '</small></td>';
          html += '</tr>';
        });
      }
      html += '</tbody></table></div></div></div>';

      // ── Pagos proveedores / Cobros clientes ──────────────────────────────
      var pagos = d.pagos_proveedores || [];
      var cobros = d.cobros_clientes || [];
      html += '<div class="row mb-2">';
      html += '<div class="col-md-6"><div class="card card-outline card-danger mb-2">';
      html += '<div class="card-header"><h3 class="card-title">Pagos proveedores (' + pagos.length + ')</h3></div>';
      html += '<div class="card-body p-0"><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Proveedor</th><th>Monto</th><th>Método</th><th>Fecha</th></tr></thead><tbody>';
      if (pagos.length === 0) html += '<tr><td colspan="4" class="text-center text-muted">Sin pagos</td></tr>';
      else pagos.forEach(function(pp){
        html += '<tr><td>' + esc(pp.proveedor_nombre) + '<br><small>' + esc(pp.concepto) + '</small></td><td><strong>' + fmt(pp.monto) + '</strong></td><td>' + esc(pp.metodo_pago) + '</td><td><small>' + esc(pp.fecha) + '</small></td></tr>';
      });
      html += '</tbody></table></div></div></div></div>';
      var cobrosActivos = cobros.filter(function(cc){ return String(cc.estado || 'activo') !== 'anulado'; });
      var totCobrosActivos = 0;
      cobrosActivos.forEach(function(cc){ totCobrosActivos += parseFloat(cc.monto || 0); });
      html += '<div class="col-md-6"><div class="card card-outline card-success mb-2">';
      html += '<div class="card-header"><h3 class="card-title">Cobros clientes (' + cobros.length + ')';
      html += ' <span class="badge badge-success">Activos: ' + fmt(totCobrosActivos) + '</span></h3></div>';
      html += '<div class="card-body p-0"><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Cliente</th><th>Monto</th><th>Método</th><th>Estado</th><th>Fecha</th></tr></thead><tbody>';
      if (cobros.length === 0) html += '<tr><td colspan="5" class="text-center text-muted">Sin cobros</td></tr>';
      else cobros.forEach(function(cc){
        var anulado = String(cc.estado || 'activo') === 'anulado';
        html += '<tr class="' + (anulado ? 'table-secondary text-muted' : '') + '">';
        html += '<td>' + esc(cc.cliente_nombre) + '<br><small>' + esc(cc.concepto) + '</small>';
        if (anulado && cc.motivo_anulacion) html += '<br><small class="text-danger">Motivo: ' + esc(cc.motivo_anulacion) + '</small>';
        html += '</td>';
        html += '<td><strong' + (anulado ? ' style="text-decoration:line-through"' : '') + '>' + fmt(cc.monto) + '</strong></td>';
        html += '<td>' + esc(cc.metodo_pago) + '</td>';
        html += '<td>' + (anulado ? '<span class="badge badge-danger">Anulado</span>' : '<span class="badge badge-success">Activo</span>') + '</td>';
        html += '<td><small>' + esc(cc.fecha) + '</small></td></tr>';
      });
      html += '</tbody></table></div></div></div></div>';
      html += '</div>';

      $('#modalDetalleCajaBody').html(html);
      // Activar card-widget de AdminLTE en el nuevo contenido
      if ($.fn.CardWidget) {
        $('#modalDetalleCajaBody [data-card-widget="collapse"]').CardWidget();
      }
    }).fail(function (xhr) {
      var msg = 'Error al cargar el detalle. Intente de nuevo.';
      try {
        var parsed = JSON.parse(xhr.responseText || '{}');
        if (parsed && parsed.error) msg = parsed.error;
      } catch (e) {}
      if (xhr.status === 403) msg = 'Sin permisos para ver esta caja.';
      $('#modalDetalleCajaBody').html('<div class="alert alert-danger">' + esc(msg) + '</div>');
    });
  });
}());
</script>
