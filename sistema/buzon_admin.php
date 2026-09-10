<?php include('includes.php');
require_once dirname(__DIR__) . '/config_db_runtime.php';

$rolActual = (int)($_SESSION['login']['rol'] ?? 0);
$idAdminActual = (int)($_SESSION['login']['idUsuario'] ?? 0);
$nombreAdminActual = trim((string)($_SESSION['login']['nombre'] ?? 'Admin'));

if ($rolActual === 5) {
  alertar('Esta sección es solo para administración', 'warning');
  redireccionarLento('cajero');
  exit();
}

$msgOk = '';
$msgErr = '';

if (isset($_SESSION['buzon_admin_flash_ok'])) {
  $msgOk = (string)$_SESSION['buzon_admin_flash_ok'];
  unset($_SESSION['buzon_admin_flash_ok']);
}
if (isset($_SESSION['buzon_admin_flash_err'])) {
  $msgErr = (string)$_SESSION['buzon_admin_flash_err'];
  unset($_SESSION['buzon_admin_flash_err']);
}

$errores = [];

$turnoAdminActual = null;
$totalesTurnoAdmin = ['cantidad' => 0, 'total' => 0.0];
$movPendientes = [];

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
    $pdoCaja->exec("CREATE TABLE IF NOT EXISTS balmanz_movimientos_caja (
      id_movimiento INT PRIMARY KEY AUTO_INCREMENT,
      id_turno_caja INT NOT NULL,
      id_cajero INT NOT NULL,
      id_admin_control INT DEFAULT NULL,
      id_turno_admin_control INT DEFAULT NULL,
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

    $colsMov = $pdoCaja->query("SHOW COLUMNS FROM balmanz_movimientos_caja")->fetchAll();
    $mapMov = [];
    foreach ($colsMov as $cm) {
      $f = (string)($cm['Field'] ?? '');
      if ($f !== '') {
        $mapMov[$f] = true;
      }
    }
    if (!isset($mapMov['id_turno_admin_control'])) {
      $pdoCaja->exec("ALTER TABLE balmanz_movimientos_caja ADD COLUMN id_turno_admin_control INT DEFAULT NULL AFTER id_admin_control");
    }

    $colsTurnos = $pdoCaja->query("SHOW COLUMNS FROM balmanz_caja_turnos")->fetchAll();
    $mapTurnos = [];
    foreach ($colsTurnos as $ct) {
      $f = (string)($ct['Field'] ?? '');
      if ($f !== '') {
        $mapTurnos[$f] = true;
      }
    }
    if (!isset($mapTurnos['tipo_turno'])) {
      $pdoCaja->exec("ALTER TABLE balmanz_caja_turnos ADD COLUMN tipo_turno VARCHAR(20) NOT NULL DEFAULT 'cajero' AFTER estado");
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
      $accion = trim((string)($_POST['accion_buzon_admin'] ?? ''));

      if ($accion === 'abrir_turno') {
        $stOpen = $pdoCaja->prepare("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE estado='abierto' AND id_cajero=:idAdmin AND COALESCE(tipo_turno,'cajero')='admin_buzon' ORDER BY opened_at DESC LIMIT 1");
        $stOpen->execute([':idAdmin' => $idAdminActual]);
        $yaAbierto = $stOpen->fetch();
        if ($yaAbierto) {
          $msgErr = 'Ya tenés un turno admin de buzón abierto (#' . (int)$yaAbierto['id_turno_caja'] . ').';
        } else {
          $obsApertura = trim((string)($_POST['observaciones_apertura'] ?? ''));
          $stmtInsAdmin = $pdoCaja->prepare("INSERT INTO balmanz_caja_turnos (estado, tipo_turno, id_cajero, nombre_cajero, codigo_vendedor, fondo_inicial, observaciones_apertura)
                                             VALUES ('abierto', 'admin_buzon', :idAdmin, :nombreAdmin, 'ADMIN_BUZON', 0, :obs)");
          $stmtInsAdmin->execute([
            ':idAdmin' => $idAdminActual,
            ':nombreAdmin' => $nombreAdminActual !== '' ? $nombreAdminActual : ('Admin #' . $idAdminActual),
            ':obs' => $obsApertura,
          ]);
          $msgOk = 'Turno admin de buzón abierto.';
        }
      }

      if ($accion === 'cerrar_turno') {
        $idTurnoAdmin = (int)($_POST['id_turno_admin'] ?? 0);
        if ($idTurnoAdmin <= 0) {
          $msgErr = 'Turno admin inválido.';
        } else {
          $stTurnoAdmin = $pdoCaja->prepare("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE id_turno_caja=:idTurno AND estado='abierto' AND id_cajero=:idAdmin AND COALESCE(tipo_turno,'cajero')='admin_buzon' LIMIT 1");
          $stTurnoAdmin->execute([':idTurno' => $idTurnoAdmin, ':idAdmin' => $idAdminActual]);
          $turnoAdmin = $stTurnoAdmin->fetch();
          if (!$turnoAdmin) {
            $msgErr = 'No se encontró turno admin abierto para cerrar.';
          } else {
            $stTotAdmin = $pdoCaja->prepare("SELECT COALESCE(SUM(monto),0) AS total, COUNT(*) AS cantidad FROM balmanz_movimientos_caja WHERE id_turno_admin_control=:idTurnoAdmin AND estado='confirmado' AND tipo='tirada_buzon'");
            $stTotAdmin->execute([':idTurnoAdmin' => $idTurnoAdmin]);
            $totAdmin = $stTotAdmin->fetch() ?: ['total' => 0, 'cantidad' => 0];

            $totalSistemaAdmin = round((float)($totAdmin['total'] ?? 0), 2);
            $contadoAdmin = isset($_POST['efectivo_contado']) && $_POST['efectivo_contado'] !== ''
              ? round((float)$_POST['efectivo_contado'], 2)
              : $totalSistemaAdmin;
            $difAdmin = round($contadoAdmin - $totalSistemaAdmin, 2);
            $obsCierre = trim((string)($_POST['observaciones_cierre'] ?? ''));

            $stCierreAdmin = $pdoCaja->prepare("UPDATE balmanz_caja_turnos
              SET estado='cerrado',
                  closed_at=NOW(),
                  efectivo_sistema=:efSis,
                  efectivo_contado=:efCont,
                  diferencia_efectivo=:dif,
                  observaciones_cierre=:obs
              WHERE id_turno_caja=:idTurno AND estado='abierto' AND COALESCE(tipo_turno,'cajero')='admin_buzon'");
            $stCierreAdmin->execute([
              ':efSis' => $totalSistemaAdmin,
              ':efCont' => $contadoAdmin,
              ':dif' => $difAdmin,
              ':obs' => $obsCierre,
              ':idTurno' => $idTurnoAdmin,
            ]);
            $msgOk = 'Turno admin de buzón cerrado.';
          }
        }
      }

      if ($accion === 'aprobar_mov') {
        $idMov = (int)($_POST['id_movimiento'] ?? 0);
        $obs = trim((string)($_POST['observacion_control'] ?? ''));
        if ($idMov <= 0) {
          $msgErr = 'Movimiento inválido.';
        } else {
          $stmtTurnoAdmin = $pdoCaja->prepare("SELECT id_turno_caja FROM balmanz_caja_turnos WHERE estado='abierto' AND id_cajero=:idAdmin AND COALESCE(tipo_turno,'cajero')='admin_buzon' ORDER BY opened_at DESC LIMIT 1");
          $stmtTurnoAdmin->execute([':idAdmin' => $idAdminActual]);
          $turnoAdminAbierto = $stmtTurnoAdmin->fetch();
          if (!$turnoAdminAbierto) {
            $msgErr = 'Abrí un turno admin de buzón antes de aprobar.';
          } else {
            $idTurnoAdmin = (int)($turnoAdminAbierto['id_turno_caja'] ?? 0);
            $stmtA = $pdoCaja->prepare("UPDATE balmanz_movimientos_caja
                                        SET estado='confirmado',
                                            id_admin_control=:idAdmin,
                                            id_turno_admin_control=:idTurnoAdmin,
                                            observacion_control=:obs,
                                            controlado_at=NOW()
                                        WHERE id_movimiento=:idMov
                                          AND estado='pendiente'
                                          AND tipo='tirada_buzon'");
            $stmtA->execute([
              ':idAdmin' => $idAdminActual,
              ':idTurnoAdmin' => $idTurnoAdmin,
              ':obs' => $obs,
              ':idMov' => $idMov,
            ]);
            $msgOk = $stmtA->rowCount() > 0 ? 'Tirada aprobada correctamente.' : 'No se pudo aprobar (quizás ya fue controlada).';
          }
        }
      }

      if ($accion === 'rechazar_mov') {
        $idMov = (int)($_POST['id_movimiento'] ?? 0);
        $obs = trim((string)($_POST['observacion_control'] ?? ''));
        if ($idMov <= 0 || $obs === '') {
          $msgErr = 'Para rechazar, completá la observación.';
        } else {
          $stmtR = $pdoCaja->prepare("UPDATE balmanz_movimientos_caja
                                      SET estado='rechazado',
                                          id_admin_control=:idAdmin,
                                          id_turno_admin_control=NULL,
                                          observacion_control=:obs,
                                          controlado_at=NOW()
                                      WHERE id_movimiento=:idMov
                                        AND estado='pendiente'
                                        AND tipo='tirada_buzon'");
          $stmtR->execute([
            ':idAdmin' => $idAdminActual,
            ':obs' => $obs,
            ':idMov' => $idMov,
          ]);
          $msgOk = $stmtR->rowCount() > 0 ? 'Tirada rechazada correctamente.' : '';
          if ($stmtR->rowCount() <= 0) {
            $msgErr = 'No se pudo rechazar (quizás ya fue controlada).';
          }
        }
      }

      if ($msgOk !== '') {
        $_SESSION['buzon_admin_flash_ok'] = $msgOk;
      }
      if ($msgErr !== '') {
        $_SESSION['buzon_admin_flash_err'] = $msgErr;
      }

      $redirectUrl = 'buzon_admin.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
      header("Location: $redirectUrl");
      exit();
    }

    $stmtTurnoAdminActual = $pdoCaja->prepare("SELECT *
                                                FROM balmanz_caja_turnos
                                                WHERE estado='abierto'
                                                  AND id_cajero=:idAdmin
                                                  AND COALESCE(tipo_turno,'cajero')='admin_buzon'
                                                ORDER BY opened_at DESC
                                                LIMIT 1");
    $stmtTurnoAdminActual->execute([':idAdmin' => $idAdminActual]);
    $turnoAdminActual = $stmtTurnoAdminActual->fetch();

    if ($turnoAdminActual) {
      $idTurnoAdminActual = (int)($turnoAdminActual['id_turno_caja'] ?? 0);
      if ($idTurnoAdminActual > 0) {
        $stmtTotTurnoAdmin = $pdoCaja->prepare("SELECT COUNT(*) AS cantidad, COALESCE(SUM(monto),0) AS total
                                                FROM balmanz_movimientos_caja
                                                WHERE id_turno_admin_control=:idTurnoAdmin
                                                  AND estado='confirmado'
                                                  AND tipo='tirada_buzon'");
        $stmtTotTurnoAdmin->execute([':idTurnoAdmin' => $idTurnoAdminActual]);
        $totTurnoAdmin = $stmtTotTurnoAdmin->fetch() ?: ['cantidad' => 0, 'total' => 0];
        $totalesTurnoAdmin['cantidad'] = (int)($totTurnoAdmin['cantidad'] ?? 0);
        $totalesTurnoAdmin['total'] = (float)($totTurnoAdmin['total'] ?? 0);
      }
    }

    $stmtPend = $pdoCaja->query("SELECT m.id_movimiento, m.id_turno_caja, m.numero_sobre, m.monto, m.referencia, m.descripcion, m.created_at,
                                        COALESCE(t.nombre_cajero, 'Cajero') AS nombre_cajero
                                 FROM balmanz_movimientos_caja m
                                 LEFT JOIN balmanz_caja_turnos t ON t.id_turno_caja = m.id_turno_caja
                                 WHERE m.estado='pendiente'
                                   AND m.tipo='tirada_buzon'
                                 ORDER BY m.created_at DESC
                                 LIMIT 250");
    $movPendientes = $stmtPend ? $stmtPend->fetchAll() : [];

  } catch (Exception $e) {
    $errores[] = $e->getMessage();
  }
}
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6"><h1 class="m-0">Control Admin de Buzón</h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item active">Buzón Admin</li>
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

      <?php if ($msgOk !== ''): ?>
        <div class="alert alert-success"><?= htmlspecialchars($msgOk) ?></div>
      <?php endif; ?>
      <?php if ($msgErr !== ''): ?>
        <div class="alert alert-warning"><?= htmlspecialchars($msgErr) ?></div>
      <?php endif; ?>

      <div class="card card-outline card-dark">
        <div class="card-header"><h3 class="card-title">Caja Actual</h3></div>
        <div class="card-body">
          <?php if ($turnoAdminActual): ?>
            <div class="row mb-4">
              <div class="col-md-6">
                <div class="info-box bg-primary">
                  <span class="info-box-icon"><i class="fas fa-lock-open"></i></span>
                  <div class="info-box-content">
                    <span class="info-box-text">Turno Abierto</span>
                    <span class="info-box-number">#<?= (int)($turnoAdminActual['id_turno_caja'] ?? 0) ?></span>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="info-box bg-success">
                  <span class="info-box-icon"><i class="fas fa-money-bill-wave"></i></span>
                  <div class="info-box-content">
                    <span class="info-box-text">Total a Rendir</span>
                    <span class="info-box-number"><?= fmtMoneyBuzon($totalesTurnoAdmin['total'] ?? 0) ?></span>
                  </div>
                </div>
              </div>
            </div>
            <div class="row mb-3">
              <div class="col-md-3"><strong>Admin:</strong> <?= htmlspecialchars((string)($turnoAdminActual['nombre_cajero'] ?? $nombreAdminActual)) ?></div>
              <div class="col-md-3"><strong>Apertura:</strong> <?= htmlspecialchars((string)($turnoAdminActual['opened_at'] ?? '-')) ?></div>
              <div class="col-md-3"><strong>Sobres:</strong> <?= (int)($totalesTurnoAdmin['cantidad'] ?? 0) ?> aprobados</div>
              <div class="col-md-3 text-right"><strong>Observación:</strong> <?= htmlspecialchars((string)($turnoAdminActual['observaciones_apertura'] ?? '-')) ?></div>
            </div>
            <hr>
            <form method="post" class="row align-items-end">
              <input type="hidden" name="accion_buzon_admin" value="cerrar_turno">
              <input type="hidden" name="id_turno_admin" value="<?= (int)($turnoAdminActual['id_turno_caja'] ?? 0) ?>">
              <div class="col-md-4">
                <label>Monto efectivo contado</label>
                <input type="number" step="0.01" min="0" class="form-control" name="efectivo_contado" value="<?= number_format((float)($totalesTurnoAdmin['total'] ?? 0), 2, '.', '') ?>" placeholder="<?= number_format((float)($totalesTurnoAdmin['total'] ?? 0), 2, '.', '') ?>">
                <small class="text-muted">Sistema registra: <?= fmtMoneyBuzon($totalesTurnoAdmin['total'] ?? 0) ?></small>
              </div>
              <div class="col-md-5">
                <label>Observación cierre</label>
                <input type="text" class="form-control" name="observaciones_cierre" placeholder="Ej: faltaron $X, sobraron $Y, etc">
              </div>
              <div class="col-md-3">
                <button type="submit" class="btn btn-danger btn-block"><i class="fas fa-lock"></i> Cerrar Caja</button>
              </div>
            </form>
          <?php else: ?>
            <div class="alert alert-info mb-3"><i class="fas fa-info-circle"></i> No hay una caja admin de buzón abierta en este momento.</div>
            <form method="post" class="row align-items-end">
              <input type="hidden" name="accion_buzon_admin" value="abrir_turno">
              <div class="col-md-9">
                <label>Observación apertura (opcional)</label>
                <input type="text" class="form-control" name="observaciones_apertura" placeholder="Ej: Control diario, Revisión especial, etc">
              </div>
              <div class="col-md-3">
                <button type="submit" class="btn btn-dark btn-block"><i class="fas fa-lock-open"></i> Abrir Caja</button>
              </div>
            </form>
          <?php endif; ?>
        </div>
      </div>

      <div class="card card-outline card-warning">
        <div class="card-header"><h3 class="card-title">Tiradas pendientes de aprobación</h3></div>
        <div class="card-body table-responsive p-0">
          <table class="table table-sm table-hover">
            <thead>
              <tr>
                <th>ID</th><th>Fecha</th><th>Turno cajero</th><th>Cajero</th><th>Sobre</th><th>Monto</th><th>Referencia</th><th>Descripción</th><th>Control</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($movPendientes)): ?>
                <tr><td colspan="9" class="text-center text-muted">Sin tiradas pendientes</td></tr>
              <?php else: foreach ($movPendientes as $m): ?>
                <tr>
                  <td><?= (int)$m['id_movimiento'] ?></td>
                  <td><?= htmlspecialchars((string)$m['created_at']) ?></td>
                  <td>#<?= (int)$m['id_turno_caja'] ?></td>
                  <td><?= htmlspecialchars((string)($m['nombre_cajero'] ?? '-')) ?></td>
                  <td><?= (int)($m['numero_sobre'] ?? 0) > 0 ? ('#' . (int)$m['numero_sobre']) : '-' ?></td>
                  <td><strong><?= fmtMoneyBuzon($m['monto']) ?></strong></td>
                  <td><?= htmlspecialchars((string)($m['referencia'] ?? '-')) ?></td>
                  <td><?= htmlspecialchars((string)($m['descripcion'] ?? '-')) ?></td>
                  <td>
                    <form method="post" class="mb-1">
                      <input type="hidden" name="accion_buzon_admin" value="aprobar_mov">
                      <input type="hidden" name="id_movimiento" value="<?= (int)$m['id_movimiento'] ?>">
                      <input type="text" name="observacion_control" class="form-control form-control-sm" placeholder="Obs (opcional)">
                      <button type="submit" class="btn btn-success btn-xs mt-1">Aprobar</button>
                    </form>
                    <form method="post">
                      <input type="hidden" name="accion_buzon_admin" value="rechazar_mov">
                      <input type="hidden" name="id_movimiento" value="<?= (int)$m['id_movimiento'] ?>">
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

      <div class="card card-outline card-light">
        <div class="card-header">
          <h3 class="card-title">Acceso a Historial</h3>
        </div>
        <div class="card-body text-center">
          <p class="text-muted mb-3">Para consultar cajas cerradas y su historial detallado:</p>
          <a href="buzon_admin_historico" class="btn btn-info"><i class="fas fa-history"></i> Ver Historial de Cajas Cerradas</a>
        </div>
      </div>

    </div>
  </section>
</div>

<?php include('inc/footer.php'); ?>
