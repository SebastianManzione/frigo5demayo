<?php include('includes.php');
require_once dirname(__DIR__) . '/config_db_runtime.php';
require_once __DIR__ . '/clases/transferencias_email.php';

$rolActual = (int)($_SESSION['login']['rol'] ?? 0);
if ($rolActual === 5) {
  alertar('Esta sección es solo para administración', 'warning');
  redireccionarLento('cajero');
  exit();
}

$errores = [];
$mensajes = [];
$resumenImportacion = null;
$filtroEstado = trim((string)($_GET['estado'] ?? ''));
$filtroFuente = trim((string)($_GET['fuente'] ?? ''));
$soloPendientes = $filtroEstado === '' ? 1 : 0;

try {
  $pdo = frigoDbRuntimePdo();
  transferenciasEmailEnsureTable($pdo);
  transferenciasPendientesEnsureObjects($pdo);
  transferenciasEmailEnsureSidebar($pdo);
} catch (Exception $e) {
  $pdo = null;
  $errores[] = $e->getMessage();
}

$cfgImap = transferenciasEmailConfig();
$cfgErrors = transferenciasEmailConfigErrors($cfgImap);

if ($pdo && $_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    $accion = trim((string)($_POST['accion_transferencias_email'] ?? ''));

    if ($accion === 'importar') {
      $limit = max(1, min(200, (int)($_POST['limit'] ?? ($cfgImap['default_limit'] ?? 30))));
      $soloNoLeidos = isset($_POST['solo_no_leidos']) ? 1 : 0;
      $resumenImportacion = transferenciasEmailImport($pdo, $cfgImap, $limit, $soloNoLeidos === 1, false);
      $mensajes[] = 'Importación completada. Emails leídos: ' . (int)$resumenImportacion['read'] . '. Registros guardados/actualizados: ' . (int)$resumenImportacion['saved'] . '.';
    }

    if ($accion === 'registrar_manual') {
      transferenciasEmailInsertManual($pdo, $_POST);
      $mensajes[] = 'Transferencia registrada manualmente.';
    }

    if ($accion === 'actualizar_estado') {
      $idPendiente = (int)($_POST['id_transferencia_pendiente'] ?? 0);
      if ($idPendiente <= 0) {
        throw new RuntimeException('ID de transferencia pendiente inválido.');
      }
      $estadoNuevo = (string)($_POST['estado'] ?? 'pendiente');
      $obsNueva = (string)($_POST['observaciones'] ?? '');

      transferenciasPendientesUpdateState($pdo, $idPendiente, $estadoNuevo, $obsNueva);

      $idEmailLegacy = (int)($_POST['id_transferencia_email_legacy'] ?? 0);
      if ($idEmailLegacy > 0) {
        transferenciasEmailUpdateState($pdo, $idEmailLegacy, $estadoNuevo, $obsNueva);
      }

      $mensajes[] = 'Estado actualizado.';
    }
  } catch (Exception $e) {
    $errores[] = $e->getMessage();
  }
}

$stats = ['pendiente' => 0, 'confirmada' => 0, 'descartada' => 0, 'conciliada' => 0, 'monto_pendiente' => 0.0];
$rows = [];

if ($pdo) {
  $statsStmt = $pdo->query("SELECT
      SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) AS pendiente,
      SUM(CASE WHEN estado = 'confirmada' THEN 1 ELSE 0 END) AS confirmada,
      SUM(CASE WHEN estado = 'descartada' THEN 1 ELSE 0 END) AS descartada,
      SUM(CASE WHEN estado = 'conciliada' THEN 1 ELSE 0 END) AS conciliada,
      COALESCE(SUM(CASE WHEN estado = 'pendiente' THEN monto ELSE 0 END), 0) AS monto_pendiente
    FROM transferencias_pendientes");
  $stats = $statsStmt ? ($statsStmt->fetch() ?: $stats) : $stats;

  $sql = "SELECT * FROM transferencias_pendientes";
  $params = [];
  $where = [];
  if ($filtroEstado !== '' && in_array($filtroEstado, ['pendiente', 'confirmada', 'descartada', 'conciliada'], true)) {
    $where[] = 'estado = :estado';
    $params[':estado'] = $filtroEstado;
  }
  if ($filtroFuente !== '' && in_array($filtroFuente, ['email', 'mercadopago', 'cuenta_dni', 'manual', 'otro'], true)) {
    $where[] = 'fuente = :fuente';
    $params[':fuente'] = $filtroFuente;
  }
  if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
  }
  $sql .= ' ORDER BY COALESCE(fecha_notificacion, created_at) DESC, id_transferencia_pendiente DESC LIMIT 300';
  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  $rows = $stmt->fetchAll() ?: [];
}

function fmtTransferMoney($v)
{
  return '$' . number_format((float)$v, 2, ',', '.');
}
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6"><h1 class="m-0">Transferencias Pendientes</h1></div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item active">Transferencias Pendientes</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <?php foreach ($errores as $error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars((string)$error) ?></div>
      <?php endforeach; ?>

      <?php foreach ($mensajes as $mensaje): ?>
        <div class="alert alert-success"><?= htmlspecialchars((string)$mensaje) ?></div>
      <?php endforeach; ?>

      <div class="mb-3">
        <a href="transferencias_email_automatico" class="btn btn-outline-primary">
          <i class="fas fa-broadcast-tower"></i> Modo automatico con voz
        </a>
      </div>

      <div class="row">
        <div class="col-lg-3 col-6">
          <div class="small-box bg-warning">
            <div class="inner">
              <h3><?= (int)($stats['pendiente'] ?? 0) ?></h3>
              <p>Pendientes</p>
            </div>
            <div class="icon"><i class="fas fa-inbox"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-success">
            <div class="inner">
              <h3><?= (int)($stats['confirmada'] ?? 0) ?></h3>
              <p>Confirmadas</p>
            </div>
            <div class="icon"><i class="fas fa-check"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-secondary">
            <div class="inner">
              <h3><?= (int)($stats['descartada'] ?? 0) ?></h3>
              <p>Descartadas</p>
            </div>
            <div class="icon"><i class="fas fa-times"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-info">
            <div class="inner">
              <h3><?= htmlspecialchars(fmtTransferMoney($stats['monto_pendiente'] ?? 0)) ?></h3>
              <p>Monto pendiente</p>
            </div>
            <div class="icon"><i class="fas fa-dollar-sign"></i></div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-lg-7">
          <div class="card card-outline card-primary">
            <div class="card-header">
              <h3 class="card-title">Importar Casilla</h3>
            </div>
            <div class="card-body">
              <?php if (!empty($cfgErrors)): ?>
                <div class="alert alert-warning mb-3">
                  <strong>Falta configurar la casilla IMAP.</strong><br>
                  Variables requeridas: FRIGO_MAIL_IMAP_HOST, FRIGO_MAIL_IMAP_PORT, FRIGO_MAIL_IMAP_ENCRYPTION, FRIGO_MAIL_IMAP_USER, FRIGO_MAIL_IMAP_PASS, FRIGO_MAIL_IMAP_FOLDER.
                </div>
              <?php else: ?>
                <div class="alert alert-light border mb-3">
                  Casilla configurada: <strong><?= htmlspecialchars((string)$cfgImap['username']) ?></strong><br>
                  Host: <?= htmlspecialchars((string)$cfgImap['host']) ?>:<?= (int)$cfgImap['port'] ?> | Carpeta: <?= htmlspecialchars((string)$cfgImap['folder']) ?>
                </div>
              <?php endif; ?>
              <form method="post" class="row align-items-end">
                <input type="hidden" name="accion_transferencias_email" value="importar">
                <div class="col-md-3">
                  <label>Límite</label>
                  <input type="number" min="1" max="200" class="form-control" name="limit" value="<?= (int)($cfgImap['default_limit'] ?? 30) ?>">
                </div>
                <div class="col-md-3">
                  <div class="form-check mt-4">
                    <input class="form-check-input" type="checkbox" name="solo_no_leidos" id="solo_no_leidos" checked>
                    <label class="form-check-label" for="solo_no_leidos">Solo no leídos</label>
                  </div>
                </div>
                <div class="col-md-6 text-md-right mt-3 mt-md-0">
                  <button class="btn btn-primary" type="submit" <?= !empty($cfgErrors) ? 'disabled' : '' ?>><i class="fas fa-sync"></i> Importar emails</button>
                </div>
              </form>
              <?php if (is_array($resumenImportacion)): ?>
                <hr>
                <div><strong>Última importación</strong>: leídos <?= (int)$resumenImportacion['read'] ?>, guardados <?= (int)$resumenImportacion['saved'] ?>.</div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="card card-outline card-success">
            <div class="card-header">
              <h3 class="card-title">Registrar Manualmente</h3>
            </div>
            <div class="card-body">
              <form method="post">
                <input type="hidden" name="accion_transferencias_email" value="registrar_manual">
                <div class="form-group">
                  <label>Fecha y hora</label>
                  <input type="datetime-local" class="form-control" name="fecha_email" value="<?= htmlspecialchars(date('Y-m-d\TH:i')) ?>">
                </div>
                <div class="form-group">
                  <label>Ordenante / remitente</label>
                  <input type="text" class="form-control" name="remitente_nombre" placeholder="Nombre o razón social">
                </div>
                <div class="form-row">
                  <div class="form-group col-md-6">
                    <label>Monto</label>
                    <input type="number" step="0.01" class="form-control" name="monto" required>
                  </div>
                  <div class="form-group col-md-6">
                    <label>Referencia</label>
                    <input type="text" class="form-control" name="referencia" placeholder="Nro operación">
                  </div>
                </div>
                <div class="form-group">
                  <label>Observaciones</label>
                  <textarea class="form-control" rows="3" name="observaciones" placeholder="Notas internas"></textarea>
                </div>
                <button type="submit" class="btn btn-success"><i class="fas fa-plus"></i> Registrar</button>
              </form>
            </div>
          </div>
        </div>
      </div>

      <div class="card card-outline card-info">
        <div class="card-header">
          <h3 class="card-title">Vista Unificada de Transferencias</h3>
          <div class="card-tools">
            <form method="get" class="form-inline">
              <label class="mr-2">Estado</label>
              <select name="estado" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                <option value="" <?= $filtroEstado === '' ? 'selected' : '' ?>>Todos</option>
                <option value="pendiente" <?= $filtroEstado === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                <option value="confirmada" <?= $filtroEstado === 'confirmada' ? 'selected' : '' ?>>Confirmada</option>
                <option value="descartada" <?= $filtroEstado === 'descartada' ? 'selected' : '' ?>>Descartada</option>
                <option value="conciliada" <?= $filtroEstado === 'conciliada' ? 'selected' : '' ?>>Conciliada</option>
              </select>
              <label class="mr-2">Fuente</label>
              <select name="fuente" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                <option value="" <?= $filtroFuente === '' ? 'selected' : '' ?>>Todas</option>
                <option value="email" <?= $filtroFuente === 'email' ? 'selected' : '' ?>>Email</option>
                <option value="mercadopago" <?= $filtroFuente === 'mercadopago' ? 'selected' : '' ?>>MercadoPago</option>
                <option value="cuenta_dni" <?= $filtroFuente === 'cuenta_dni' ? 'selected' : '' ?>>Cuenta DNI</option>
                <option value="manual" <?= $filtroFuente === 'manual' ? 'selected' : '' ?>>Manual</option>
                <option value="otro" <?= $filtroFuente === 'otro' ? 'selected' : '' ?>>Otro</option>
              </select>
              <?php if ($soloPendientes): ?>
                <span class="badge badge-warning">Vista por defecto: pendientes</span>
              <?php endif; ?>
            </form>
          </div>
        </div>
        <div class="card-body border-bottom py-2">
          <small class="text-muted">Esta pantalla usa la tabla <code>transferencias_pendientes</code> y la vista SQL <code>vw_transferencias_pendientes</code> (solo estado pendiente).</small>
        </div>
        <div class="card-body table-responsive p-0">
          <table class="table table-sm table-hover mb-0">
            <thead>
              <tr>
                <th>Fecha</th>
                <th>Fuente</th>
                <th>Origen</th>
                <th>Asunto</th>
                <th>Monto</th>
                <th>Referencia</th>
                <th>Estado</th>
                <th>Resumen</th>
                <th>Acción</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($rows)): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No hay transferencias registradas.</td></tr>
              <?php else: foreach ($rows as $row): ?>
                <tr>
                  <td><small><?= htmlspecialchars((string)($row['fecha_notificacion'] ?? $row['created_at'] ?? '-')) ?></small></td>
                  <td>
                    <?php $fuente = (string)($row['fuente'] ?? 'email'); ?>
                    <span class="badge badge-light"><?= htmlspecialchars(str_replace('_', ' ', ucfirst($fuente))) ?></span>
                    <?php if (!empty($row['subfuente'])): ?><br><small class="text-muted"><?= htmlspecialchars((string)$row['subfuente']) ?></small><?php endif; ?>
                  </td>
                  <td>
                    <strong><?= htmlspecialchars((string)($row['ordenante_nombre'] ?: 'Sin nombre')) ?></strong><br>
                    <small class="text-muted"><?= htmlspecialchars((string)($row['ordenante_email'] ?: $row['mailbox_name'] ?: '-')) ?></small>
                  </td>
                  <td>
                    <?= htmlspecialchars((string)($row['asunto'] ?: 'Sin asunto')) ?><br>
                    <small class="text-muted">Origen: <?= htmlspecialchars((string)($row['origen_notificacion'] ?? '-')) ?> / UID: <?= htmlspecialchars((string)($row['uid_mailbox'] ?: '-')) ?></small>
                  </td>
                  <td><strong><?= $row['monto'] !== null ? htmlspecialchars(fmtTransferMoney($row['monto'])) : '-' ?></strong></td>
                  <td>
                    <?= htmlspecialchars((string)($row['referencia'] ?: '-')) ?>
                    <?php if (!empty($row['external_id'])): ?><br><small class="text-muted">External ID: <?= htmlspecialchars((string)$row['external_id']) ?></small><?php endif; ?>
                  </td>
                  <td>
                    <?php $estado = (string)($row['estado'] ?? 'pendiente'); ?>
                    <span class="badge <?= $estado === 'confirmada' ? 'badge-success' : ($estado === 'descartada' ? 'badge-secondary' : ($estado === 'conciliada' ? 'badge-primary' : 'badge-warning')) ?>">
                      <?= htmlspecialchars(ucfirst($estado)) ?>
                    </span>
                  </td>
                  <td style="min-width:260px; max-width:360px; white-space:normal;">
                    <small><?= nl2br(htmlspecialchars((string)($row['detalle'] ?: '-'))) ?></small>
                    <?php if (!empty($row['observaciones'])): ?><hr class="my-1"><small><strong>Obs:</strong> <?= nl2br(htmlspecialchars((string)$row['observaciones'])) ?></small><?php endif; ?>
                  </td>
                  <td style="min-width:250px;">
                    <form method="post">
                      <input type="hidden" name="accion_transferencias_email" value="actualizar_estado">
                      <input type="hidden" name="id_transferencia_pendiente" value="<?= (int)$row['id_transferencia_pendiente'] ?>">
                      <input type="hidden" name="id_transferencia_email_legacy" value="<?= (int)($row['id_transferencia_email'] ?? 0) ?>">
                      <div class="form-group mb-1">
                        <select class="form-control form-control-sm" name="estado">
                          <option value="pendiente" <?= $estado === 'pendiente' ? 'selected' : '' ?>>Pendiente</option>
                          <option value="confirmada" <?= $estado === 'confirmada' ? 'selected' : '' ?>>Confirmada</option>
                          <option value="descartada" <?= $estado === 'descartada' ? 'selected' : '' ?>>Descartada</option>
                          <option value="conciliada" <?= $estado === 'conciliada' ? 'selected' : '' ?>>Conciliada</option>
                        </select>
                      </div>
                      <div class="form-group mb-1">
                        <textarea class="form-control form-control-sm" rows="2" name="observaciones" placeholder="Observaciones internas"><?= htmlspecialchars((string)($row['observaciones'] ?? '')) ?></textarea>
                      </div>
                      <button type="submit" class="btn btn-sm btn-outline-primary">Guardar</button>
                    </form>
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

<?php require($_GLOBALS['path']."/sistema/inc/footer.php"); ?>