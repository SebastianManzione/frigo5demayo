<?php
include('includes.php');

$rolActual      = (int)($_SESSION['login']['rol'] ?? 0);
$idUsuarioActual = (int)($_SESSION['login']['idUsuario'] ?? 0);
$nombreUsuario  = trim((string)($_SESSION['login']['nombre'] ?? 'Administrativo'));

if ($rolActual === 5) {
    alertar('Esta sección es solo para el rol Administrativo', 'warning');
    redireccionarLento('cajero');
    exit();
}

$msgOk  = '';
$msgErr = '';

// ─── Asegurar tabla de pagos y columnas de proveedores ───────────────────────
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS pagos_proveedores (
        idPago        INT(11) NOT NULL AUTO_INCREMENT,
        idProveedor   INT(11) NOT NULL,
        monto         DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        concepto      VARCHAR(500) DEFAULT NULL,
        metodo_pago   VARCHAR(100) DEFAULT 'Efectivo',
        id_usuario    INT(11) DEFAULT NULL,
        nombre_usuario VARCHAR(150) DEFAULT NULL,
        fecha         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idPago),
        INDEX idx_proveedor (idProveedor),
        INDEX idx_fecha (fecha)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
} catch (Exception $e) { /* silencioso */ }

// Asegurar columnas opcionales en proveedores y tabla de subtransferencias de pagos
foreach (['ctaCte TINYINT(1) NOT NULL DEFAULT 0', 'saldoCtaCte DECIMAL(14,2) NOT NULL DEFAULT 0.00'] as $colDef) {
    try {
        $colName = explode(' ', $colDef)[0];
        if (!$pdo->query("SHOW COLUMNS FROM proveedores LIKE '$colName'")->fetchColumn()) {
            $pdo->exec("ALTER TABLE proveedores ADD COLUMN $colDef");
        }
    } catch (Exception $e) { /* silencioso */ }
}
try {
    if (!$pdo->query("SHOW COLUMNS FROM pagos_proveedores LIKE 'subtransferencias_json'")->fetchColumn()) {
        $pdo->exec("ALTER TABLE pagos_proveedores ADD COLUMN subtransferencias_json TEXT NULL DEFAULT NULL");
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS pagos_proveedores_subtransferencias (
        idSubtransferencia INT(11) NOT NULL AUTO_INCREMENT,
        idPago             INT(11) NOT NULL,
        monto              DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        nro_comprobante    VARCHAR(150) DEFAULT NULL,
        banco_origen       VARCHAR(150) DEFAULT NULL,
        observacion        VARCHAR(500) DEFAULT NULL,
        fecha              TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idSubtransferencia),
        INDEX idx_pago (idPago)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
} catch (Exception $e) { /* silencioso */ }

// ─── Procesar pago ────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    $accion = trim((string)($_POST['accion'] ?? ''));

    if ($accion === 'registrar_pago') {
        $idProv   = (int)($_POST['idProveedor'] ?? 0);
        $monto    = round((float)str_replace(',', '.', $_POST['monto'] ?? '0'), 2);
        $concepto = trim((string)($_POST['concepto'] ?? ''));
        $metodo   = trim((string)($_POST['metodo_pago'] ?? 'Efectivo'));

        // Procesar sub-transferencias desglosadas
        $subMontosPag = $_POST['pag_sub_monto'] ?? [];
        $subCompsPag  = $_POST['pag_sub_comprobante'] ?? [];
        $subBancsPag  = $_POST['pag_sub_banco'] ?? [];

        $listSubPag = [];
        if (is_array($subMontosPag)) {
          foreach ($subMontosPag as $idxSub => $valSubMonto) {
            $mSub = round((float)str_replace(',', '.', $valSubMonto), 2);
            if ($mSub > 0) {
              $listSubPag[] = [
                'monto' => $mSub,
                'nro_comprobante' => trim((string)($subCompsPag[$idxSub] ?? '')),
                'banco_origen' => trim((string)($subBancsPag[$idxSub] ?? ''))
              ];
            }
          }
        }

        if (!empty($listSubPag)) {
          $sumSubPag = array_sum(array_column($listSubPag, 'monto'));
          if ($monto <= 0 || abs($monto - $sumSubPag) > 0.01) {
            $monto = round($sumSubPag, 2);
          }
        }

        if ($idProv <= 0) {
            $msgErr = 'Seleccioná un proveedor.';
        } elseif ($monto <= 0) {
            $msgErr = 'El monto del pago debe ser mayor a cero.';
        } else {
            if ($concepto === '') {
              $concepto = !empty($listSubPag)
                ? ('Pago desglosado (' . count($listSubPag) . ' sub-transferencias)')
                : 'Pago a proveedor';
            }
            try {
                // Registrar en tabla de pagos
                $stmtIns = $pdo->prepare("INSERT INTO pagos_proveedores (idProveedor, monto, concepto, metodo_pago, id_usuario, nombre_usuario)
                                          VALUES (:idProv, :monto, :concepto, :metodo, :idUsr, :nomUsr)");
                $stmtIns->execute([
                    ':idProv'  => $idProv,
                    ':monto'   => $monto,
                    ':concepto'=> $concepto,
                    ':metodo'  => $metodo,
                    ':idUsr'   => $idUsuarioActual,
                    ':nomUsr'  => $nombreUsuario,
                ]);

                $idPago = (int)$pdo->lastInsertId();

                if (!empty($listSubPag)) {
                  $jsonSubPag = json_encode($listSubPag, JSON_UNESCAPED_UNICODE);
                  $pdo->prepare("UPDATE pagos_proveedores SET subtransferencias_json = :json WHERE idPago = :id")
                      ->execute([':json' => $jsonSubPag, ':id' => $idPago]);

                  $stInsSubP = $pdo->prepare("INSERT INTO pagos_proveedores_subtransferencias (idPago, monto, nro_comprobante, banco_origen) VALUES (:idPago, :m, :comp, :banc)");
                  foreach ($listSubPag as $subItem) {
                    $stInsSubP->execute([
                      ':idPago' => $idPago,
                      ':m' => $subItem['monto'],
                      ':comp' => $subItem['nro_comprobante'],
                      ':banc' => $subItem['banco_origen']
                    ]);
                  }
                }

                // Registrar en ctaCte_proveedores como haber
                $pdo->prepare("INSERT INTO ctacte_proveedores (idProveedor, debe, haber, concepto, id_usuario)
                               VALUES (:idProv, 0, :haber, :concepto, :idUsr)")
                    ->execute([
                        ':idProv'   => $idProv,
                        ':haber'    => $monto,
                        ':concepto' => $concepto . ' [' . $metodo . ']',
                        ':idUsr'    => $idUsuarioActual,
                    ]);

                // Actualizar saldo del proveedor
                $pdo->prepare("UPDATE proveedores SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) + :monto, 2) WHERE idProveedor = :id")
                    ->execute([':monto' => $monto, ':id' => $idProv]);

                $msgOk = 'Pago registrado correctamente.';
            } catch (Exception $e) {
                $msgErr = 'Error al registrar el pago: ' . htmlspecialchars($e->getMessage());
            }
        }
    }

    if ($accion === 'eliminar_pago') {
        $idPagoDel = (int)($_POST['id_pago'] ?? 0);
        if ($idPagoDel <= 0) {
            $msgErr = 'ID de pago inválido.';
        } else {
            $stPagCheck = $pdo->prepare("SELECT * FROM pagos_proveedores WHERE idPago = :id LIMIT 1");
            $stPagCheck->execute([':id' => $idPagoDel]);
            $pagoDelRow = $stPagCheck->fetch(PDO::FETCH_ASSOC);

            if (!$pagoDelRow) {
                $msgErr = 'El pago a proveedor no fue encontrado o ya fue eliminado.';
            } else {
                $montoDel = round((float)($pagoDelRow['monto'] ?? 0), 2);
                $idProvDel = (int)($pagoDelRow['idProveedor'] ?? 0);
                $conceptoDel = (string)($pagoDelRow['concepto'] ?? 'Pago a proveedor');
                $metodoDel = (string)($pagoDelRow['metodo_pago'] ?? 'Efectivo');

                $pdo->beginTransaction();
                try {
                    $pdo->prepare("DELETE FROM pagos_proveedores WHERE idPago = :id")->execute([':id' => $idPagoDel]);

                    $pdo->prepare("INSERT INTO ctacte_proveedores (idProveedor, debe, haber, concepto, id_usuario) VALUES (:p, :m, 0, :c, :u)")
                        ->execute([
                            ':p' => $idProvDel,
                            ':m' => $montoDel,
                            ':c' => 'Anulación/Eliminación Pago #' . $idPagoDel . ': ' . $conceptoDel . ' [' . $metodoDel . ']',
                            ':u' => $idUsuarioActual
                        ]);

                    if ($idProvDel > 0 && $montoDel > 0) {
                        $pdo->prepare("UPDATE proveedores SET saldoCtaCte = ROUND(COALESCE(saldoCtaCte,0) - :m, 2) WHERE idProveedor = :p")
                            ->execute([':m' => $montoDel, ':p' => $idProvDel]);
                    }

                    $pdo->commit();
                    $msgOk = 'Pago a proveedor #' . $idPagoDel . ' por $' . number_format($montoDel, 2, ',', '.') . ' eliminado correctamente.';
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $msgErr = 'Error al eliminar pago a proveedor: ' . htmlspecialchars($e->getMessage());
                }
            }
        }
    }
}

// ─── Cargar proveedores activos ───────────────────────────────────────────────
try {
    $stmtProvs = $pdo->query("SELECT idProveedor, nombre, COALESCE(saldoCtaCte,0) AS saldo, ctaCte
                               FROM proveedores WHERE activo = 1 ORDER BY nombre ASC");
    $proveedores = $stmtProvs->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $proveedores = [];
    $msgErr = $msgErr ?: 'Error al cargar proveedores: ' . htmlspecialchars($e->getMessage());
}

// ─── Cargar pagos recientes ───────────────────────────────────────────────────
try {
    $stmtPagos = $pdo->query("SELECT pp.idPago, pp.monto, pp.concepto, pp.metodo_pago, pp.nombre_usuario,
                                      pp.fecha, p.nombre AS nombre_proveedor
                               FROM pagos_proveedores pp
                               LEFT JOIN proveedores p ON p.idProveedor = pp.idProveedor
                               ORDER BY pp.fecha DESC, pp.idPago DESC
                               LIMIT 100");
    $pagosRecientes = $stmtPagos->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $pagosRecientes = [];
}

function fmtM($v) { return '$' . number_format((float)$v, 2, ',', '.'); }
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-money-bill-wave text-success"></i> Pago a Proveedores</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item active">Pago a Proveedores</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <?php if ($msgOk): ?>
        <div class="alert alert-success alert-dismissible">
          <button type="button" class="close" data-dismiss="alert">&times;</button>
          <i class="fas fa-check-circle"></i> <?= htmlspecialchars($msgOk) ?>
        </div>
      <?php endif; ?>
      <?php if ($msgErr): ?>
        <div class="alert alert-danger alert-dismissible">
          <button type="button" class="close" data-dismiss="alert">&times;</button>
          <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($msgErr) ?>
        </div>
      <?php endif; ?>

      <div class="row">
        <!-- Formulario de pago -->
        <div class="col-lg-5">
          <div class="card card-success card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-plus-circle"></i> Registrar Pago</h3>
            </div>
            <form method="POST" action="" id="formPago">
              <input type="hidden" name="accion" value="registrar_pago">
              <div class="card-body">

                <div class="form-group">
                  <label for="idProveedor"><i class="fas fa-truck"></i> Proveedor <span class="text-danger">*</span></label>
                  <select name="idProveedor" id="idProveedor" class="form-control select2" required style="width:100%;">
                    <option value="">— Seleccioná un proveedor —</option>
                    <?php foreach ($proveedores as $pv): ?>
                      <option value="<?= (int)$pv['idProveedor'] ?>"
                        data-saldo="<?= htmlspecialchars((string)$pv['saldo']) ?>"
                        <?= (isset($_POST['idProveedor']) && (int)$_POST['idProveedor'] === (int)$pv['idProveedor']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($pv['nombre']) ?>
                        <?php if ((float)$pv['saldo'] != 0): ?>
                          — Saldo: <?= fmtM($pv['saldo']) ?>
                        <?php endif; ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="form-group" id="rowSaldoProveedor" style="display:none;">
                  <div class="callout callout-info p-2" id="infoSaldoProveedor"></div>
                </div>

                <div class="form-group">
                  <label for="monto"><i class="fas fa-dollar-sign"></i> Monto <span class="text-danger">*</span></label>
                  <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text">$</span></div>
                    <input type="number" name="monto" id="monto" class="form-control" step="0.01" min="0.01"
                           placeholder="0.00" value="<?= htmlspecialchars($_POST['monto'] ?? '') ?>" required>
                  </div>
                </div>

                <div class="form-group">
                  <label for="metodo_pago"><i class="fas fa-credit-card"></i> Método de Pago</label>
                  <select name="metodo_pago" id="metodo_pago" class="form-control">
                    <?php foreach (['Efectivo','Transferencia','Cheque','Otro'] as $mp): ?>
                      <option value="<?= $mp ?>" <?= (($_POST['metodo_pago'] ?? 'Efectivo') === $mp) ? 'selected' : '' ?>><?= $mp ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="form-group">
                  <label for="concepto"><i class="fas fa-comment"></i> Concepto / Comprobante</label>
                  <input type="text" name="concepto" id="concepto" class="form-control" maxlength="500"
                         placeholder="Ej: Factura #1234, pago parcial..."
                         value="<?= htmlspecialchars($_POST['concepto'] ?? '') ?>">
                </div>

              </div>
              <div class="card-footer">
                <button type="submit" class="btn btn-success btn-block" id="btnRegistrar">
                  <i class="fas fa-save"></i> Registrar Pago
                </button>
              </div>
            </form>
          </div>

          <!-- Proveedores con saldo pendiente -->
          <?php
            $conSaldo = array_filter($proveedores, fn($p) => (float)$p['saldo'] < 0);
            if (count($conSaldo) > 0):
          ?>
          <div class="card card-warning card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-exclamation-triangle"></i> Saldos Pendientes</h3>
            </div>
            <div class="card-body p-0">
              <table class="table table-sm table-hover mb-0">
                <thead class="thead-light">
                  <tr>
                    <th>Proveedor</th>
                    <th class="text-right">Saldo</th>
                    <th></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($conSaldo as $pv): ?>
                    <tr>
                      <td><?= htmlspecialchars($pv['nombre']) ?></td>
                      <td class="text-right text-danger font-weight-bold"><?= fmtSaldoProveedorPantalla($pv['saldo']) ?></td>
                      <td>
                        <button type="button" class="btn btn-xs btn-outline-success"
                                onclick="seleccionarProveedor(<?= (int)$pv['idProveedor'] ?>, <?= abs((float)$pv['saldo']) ?>)">
                          Pagar
                        </button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
          <?php endif; ?>
        </div>

        <!-- Historial de pagos -->
        <div class="col-lg-7">
          <div class="card card-primary card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-history"></i> Pagos Registrados</h3>
              <div class="card-tools">
                <span class="badge badge-primary"><?= count($pagosRecientes) ?> últimos pagos</span>
              </div>
            </div>
            <div class="card-body p-0">
              <?php if (empty($pagosRecientes)): ?>
                <div class="p-3 text-muted text-center"><i class="fas fa-info-circle"></i> No hay pagos registrados aún.</div>
              <?php else: ?>
                <div class="table-responsive">
                  <table class="table table-sm table-hover mb-0" id="tablaPagos">
                    <thead class="thead-light">
                      <tr>
                        <th>Fecha</th>
                        <th>Proveedor</th>
                        <th class="text-right">Monto</th>
                        <th>Método</th>
                        <th>Concepto</th>
                        <th>Usuario</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($pagosRecientes as $pg): ?>
                        <tr>
                          <td class="text-nowrap"><?= date('d/m/Y H:i', strtotime($pg['fecha'])) ?></td>
                          <td><?= htmlspecialchars($pg['nombre_proveedor'] ?? '—') ?></td>
                          <td class="text-right text-success font-weight-bold"><?= fmtM($pg['monto']) ?></td>
                          <td><span class="badge badge-secondary"><?= htmlspecialchars($pg['metodo_pago'] ?? '') ?></span></td>
                          <td class="text-muted small"><?= htmlspecialchars($pg['concepto'] ?? '') ?></td>
                          <td class="text-muted small"><?= htmlspecialchars($pg['nombre_usuario'] ?? '') ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div><!-- /.row -->

    </div><!-- /.container-fluid -->
  </section>
</div><!-- /.content-wrapper -->

<script>
document.addEventListener('DOMContentLoaded', function () {
  var selProv = document.getElementById('idProveedor');
  var rowSaldo = document.getElementById('rowSaldoProveedor');
  var infoSaldo = document.getElementById('infoSaldoProveedor');

  function fmtSaldo(n) {
    return '$' + n.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function actualizarSaldo() {
    var opt = selProv.options[selProv.selectedIndex];
    var saldo = parseFloat(opt.getAttribute('data-saldo') || '0');
    if (!opt.value) { rowSaldo.style.display = 'none'; return; }
    rowSaldo.style.display = '';
    if (saldo < 0) {
      infoSaldo.innerHTML = '<i class="fas fa-exclamation-circle text-danger"></i> <strong>Le debemos:</strong> -'
        + fmtSaldo(Math.abs(saldo));
    } else if (saldo > 0) {
      infoSaldo.innerHTML = '<i class="fas fa-check-circle text-success"></i> <strong>Nos deben:</strong> '
        + fmtSaldo(saldo);
    } else {
      infoSaldo.innerHTML = '<i class="fas fa-circle text-secondary"></i> Saldo en cero';
    }
  }

  selProv.addEventListener('change', actualizarSaldo);
  actualizarSaldo();
});

function seleccionarProveedor(idProv, montoPendiente) {
  var sel = document.getElementById('idProveedor');
  sel.value = idProv;
  // Disparar evento change para actualizar saldo
  sel.dispatchEvent(new Event('change'));
  // Completar monto sugerido
  document.getElementById('monto').value = montoPendiente.toFixed(2);
  // Scroll al formulario
  document.getElementById('formPago').scrollIntoView({ behavior: 'smooth' });
}
</script>
