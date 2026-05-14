<?php
/**
 * ctaCte_proveedor.php
 * Cuenta corriente de proveedor — vista en el panel de administración.
 */
include('includes.php');

// ─── Asegurar columnas y tabla ────────────────────────────────────────────────
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS ctacte_proveedores (
        idMovimiento   INT(11) NOT NULL AUTO_INCREMENT,
        idProveedor    INT(11) NOT NULL,
        debe           DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        haber          DECIMAL(14,2) NOT NULL DEFAULT 0.00,
        concepto       VARCHAR(500) DEFAULT NULL,
        id_lote        INT(11) DEFAULT NULL,
        id_usuario     INT(11) DEFAULT NULL,
        fecha          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (idMovimiento),
        INDEX idx_proveedor (idProveedor),
        INDEX idx_fecha (fecha)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

    foreach (['ctaCte TINYINT(1) NOT NULL DEFAULT 0', 'saldoCtaCte DECIMAL(14,2) NOT NULL DEFAULT 0.00', 'limiteSaldoAcreedor DECIMAL(14,2) NOT NULL DEFAULT 0.00'] as $colDef) {
        $colName = explode(' ', $colDef)[0];
        $chkCol = $pdo->query("SHOW COLUMNS FROM proveedores LIKE '$colName'")->fetchColumn();
        if (!$chkCol) {
            $pdo->exec("ALTER TABLE proveedores ADD COLUMN $colDef");
        }
    }
} catch (Exception $e) {
    // Silencioso — puede que ya existan
}

// ─── Cargar proveedor ─────────────────────────────────────────────────────────
if (!isset($_GET['idProveedor']) || !is_numeric($_GET['idProveedor'])) {
    alertarNew('Error', 'Debe especificar un proveedor', 'danger');
    redireccionarLento('proveedores');
    exit();
}

$idProveedor = (int)$_GET['idProveedor'];

try {
    $stmtProv = $pdo->prepare("SELECT idProveedor, nombre, telefono, email, ctaCte, COALESCE(saldoCtaCte,0) AS saldoCtaCte, COALESCE(limiteSaldoAcreedor,0) AS limiteSaldoAcreedor FROM proveedores WHERE idProveedor = :id LIMIT 1");
    $stmtProv->execute([':id' => $idProveedor]);
    $prov = $stmtProv->fetch(PDO::FETCH_ASSOC);
    if (!$prov) {
        alertarNew('Error', 'Proveedor no encontrado', 'danger');
        redireccionarLento('proveedores');
        exit();
    }
} catch (Exception $e) {
    alertarNew('Error', 'Error al cargar proveedor: ' . $e->getMessage(), 'danger');
    redireccionarLento('proveedores');
    exit();
}

// Habilitar / deshabilitar cuenta corriente
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    $accion = $_POST['accion'];

    if ($accion === 'toggle_ctacte') {
        $nuevoFlag = (int)$prov['ctaCte'] === 1 ? 0 : 1;
        $pdo->prepare("UPDATE proveedores SET ctaCte = :f WHERE idProveedor = :id")->execute([':f' => $nuevoFlag, ':id' => $idProveedor]);
        redireccionarLento('ctaCte_proveedor?idProveedor=' . $idProveedor);
        exit();
    }

    if ($accion === 'nuevo_movimiento') {
        $tipo     = in_array($_POST['tipo'] ?? '', ['debe','haber'], true) ? $_POST['tipo'] : null;
        $monto    = round((float)($_POST['monto'] ?? 0), 2);
        $concepto = trim($_POST['concepto'] ?? '');
        if ($tipo && $monto > 0) {
            $debe  = $tipo === 'debe'  ? $monto : 0;
            $haber = $tipo === 'haber' ? $monto : 0;
            $pdo->prepare("INSERT INTO ctacte_proveedores (idProveedor, debe, haber, concepto) VALUES (:id,:d,:h,:c)")
                ->execute([':id' => $idProveedor, ':d' => $debe, ':h' => $haber, ':c' => $concepto ?: 'Movimiento manual']);
            if ($tipo === 'debe') {
                $pdo->prepare("UPDATE proveedores SET saldoCtaCte = ROUND(saldoCtaCte - :m, 2) WHERE idProveedor = :id")->execute([':m' => $monto, ':id' => $idProveedor]);
            } else {
                $pdo->prepare("UPDATE proveedores SET saldoCtaCte = ROUND(saldoCtaCte + :m, 2) WHERE idProveedor = :id")->execute([':m' => $monto, ':id' => $idProveedor]);
            }
            alertarNew('OK', 'Movimiento registrado', 'success');
            redireccionarLento('ctaCte_proveedor?idProveedor=' . $idProveedor);
            exit();
        }
    }
}

// ─── Cargar movimientos ───────────────────────────────────────────────────────
$stmtMov = $pdo->prepare("SELECT * FROM ctacte_proveedores WHERE idProveedor = :id ORDER BY fecha DESC, idMovimiento DESC LIMIT 500");
$stmtMov->execute([':id' => $idProveedor]);
$movimientos = $stmtMov->fetchAll(PDO::FETCH_ASSOC);

$totalDebe  = 0;
$totalHaber = 0;
foreach ($movimientos as $m) {
    $totalDebe  += (float)$m['debe'];
    $totalHaber += (float)$m['haber'];
}
// Saldo desde BD (más preciso que acumular movimientos por LIMIT)
$saldoActual = (float)$prov['saldoCtaCte'];  // negativo = le debemos nosotros

?>
  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-file-invoice-dollar"></i> Cuenta Corriente Proveedor</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item"><a href="proveedores">Proveedores</a></li>
              <li class="breadcrumb-item"><a href="proveedor?idProveedor=<?= $idProveedor ?>"><?= htmlspecialchars($prov['nombre']) ?></a></li>
              <li class="breadcrumb-item active">Cuenta Corriente</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        <!-- Info del proveedor -->
        <div class="row mb-3">
          <div class="col-12">
            <div class="card card-warning card-outline">
              <div class="card-body">
                <div class="row align-items-center">
                  <div class="col-md-5">
                    <h4><i class="fas fa-truck"></i> <?= htmlspecialchars($prov['nombre']) ?></h4>
                    <?php if (!empty($prov['telefono'])): ?>
                      <p class="text-muted mb-1"><i class="fas fa-phone"></i> <?= htmlspecialchars($prov['telefono']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($prov['email'])): ?>
                      <p class="text-muted mb-0"><i class="fas fa-envelope"></i> <?= htmlspecialchars($prov['email']) ?></p>
                    <?php endif; ?>
                  </div>
                  <div class="col-md-4">
                    <div class="row">
                      <div class="col-6">
                        <div class="info-box bg-danger mb-2">
                          <span class="info-box-icon"><i class="fas fa-arrow-down"></i></span>
                          <div class="info-box-content">
                            <span class="info-box-text">Total Debe</span>
                            <span class="info-box-number">$<?= number_format($totalDebe,2,',','.') ?></span>
                          </div>
                        </div>
                      </div>
                      <div class="col-6">
                        <div class="info-box bg-success mb-2">
                          <span class="info-box-icon"><i class="fas fa-arrow-up"></i></span>
                          <div class="info-box-content">
                            <span class="info-box-text">Total Haber</span>
                            <span class="info-box-number">$<?= number_format($totalHaber,2,',','.') ?></span>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                  <div class="col-md-3 text-right">
                    <form method="post" style="display:inline;">
                      <input type="hidden" name="accion" value="toggle_ctacte">
                      <?php if ((int)$prov['ctaCte'] === 1): ?>
                        <button class="btn btn-sm btn-outline-warning" type="submit"><i class="fas fa-toggle-on"></i> CTA CTE activa</button>
                      <?php else: ?>
                        <button class="btn btn-sm btn-outline-secondary" type="submit"><i class="fas fa-toggle-off"></i> CTA CTE inactiva</button>
                      <?php endif; ?>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Saldo actual -->
        <div class="row mb-3">
          <div class="col-12">
            <div class="alert <?= $saldoActual < 0 ? 'alert-danger' : ($saldoActual > 0 ? 'alert-info' : 'alert-success') ?> alert-dismissible">
              <h5>
                <i class="icon fas <?= $saldoActual < 0 ? 'fa-exclamation-triangle' : 'fa-check' ?>"></i>
                Saldo con el proveedor
              </h5>
              <h3>
                <?php if ($saldoActual < 0): ?>
                  Le debemos: <strong>$<?= number_format(abs($saldoActual),2,',','.') ?></strong>
                <?php elseif ($saldoActual > 0): ?>
                  Nos debe / Adelanto: <strong>$<?= number_format($saldoActual,2,',','.') ?></strong>
                <?php else: ?>
                  Saldado: <strong>$0,00</strong>
                <?php endif; ?>
              </h3>
            </div>
          </div>
        </div>

        <!-- Nuevo movimiento manual -->
        <div class="row mb-3">
          <div class="col-12">
            <div class="card card-secondary card-outline">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-plus"></i> Registrar movimiento manual</h3>
                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse"><i class="fas fa-minus"></i></button>
                </div>
              </div>
              <div class="card-body">
                <form method="post" class="form-inline gap-2 flex-wrap">
                  <input type="hidden" name="accion" value="nuevo_movimiento">
                  <div class="form-group mr-2 mb-2">
                    <label class="mr-1">Tipo:</label>
                    <select name="tipo" class="form-control form-control-sm" required>
                      <option value="debe">Debe (recibimos mercadería / cargo)</option>
                      <option value="haber">Haber (pagamos al proveedor)</option>
                    </select>
                  </div>
                  <div class="form-group mr-2 mb-2">
                    <label class="mr-1">Monto $:</label>
                    <input type="number" name="monto" class="form-control form-control-sm" step="0.01" min="0.01" required style="width:120px;">
                  </div>
                  <div class="form-group mr-2 mb-2">
                    <label class="mr-1">Concepto:</label>
                    <input type="text" name="concepto" class="form-control form-control-sm" placeholder="Opcional" maxlength="400" style="width:240px;">
                  </div>
                  <button type="submit" class="btn btn-sm btn-warning mb-2"><i class="fas fa-save"></i> Guardar</button>
                </form>
              </div>
            </div>
          </div>
        </div>

        <!-- Tabla de movimientos -->
        <div class="row">
          <div class="col-12">
            <div class="card card-warning card-outline">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-list-alt"></i> Historial de Movimientos</h3>
                <div class="card-tools">
                  <span class="badge badge-secondary"><?= count($movimientos) ?> movimientos</span>
                </div>
              </div>
              <div class="card-body p-0">
                <table id="tblMovProv" class="table table-sm table-bordered table-hover table-striped mb-0">
                  <thead class="thead-dark">
                    <tr>
                      <th>#</th>
                      <th>Fecha</th>
                      <th class="text-danger">Debe (recibimos)</th>
                      <th class="text-success">Haber (pagamos)</th>
                      <th>Concepto</th>
                      <th>Lote</th>
                      <th>Saldo parcial</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $saldoParcial = 0;
                    // Recorremos en orden cronológico para saldo parcial acumulado
                    $movsOrdenados = array_reverse($movimientos);
                    foreach ($movsOrdenados as $mov):
                        $debe   = (float)$mov['debe'];
                        $haber  = (float)$mov['haber'];
                        $saldoParcial += ($haber - $debe);
                        $rowClass = $debe > $haber ? 'table-danger' : ($haber > $debe ? 'table-success' : '');
                    ?>
                    <tr class="<?= $rowClass ?>">
                      <td><strong>#<?= (int)$mov['idMovimiento'] ?></strong></td>
                      <td><?= date('d/m/Y H:i', strtotime($mov['fecha'])) ?></td>
                      <td class="text-right">
                        <?php if ($debe > 0): ?>
                          <span class="badge badge-danger">$<?= number_format($debe,2,',','.') ?></span>
                        <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                      </td>
                      <td class="text-right">
                        <?php if ($haber > 0): ?>
                          <span class="badge badge-success">$<?= number_format($haber,2,',','.') ?></span>
                        <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                      </td>
                      <td><?= htmlspecialchars($mov['concepto'] ?? '') ?></td>
                      <td><?= $mov['id_lote'] ? '<a href="#">Lote #' . (int)$mov['id_lote'] . '</a>' : '—' ?></td>
                      <td class="text-right">
                        <strong class="<?= $saldoParcial < 0 ? 'text-danger' : 'text-success' ?>">
                          $<?= number_format($saldoParcial,2,',','.') ?>
                        </strong>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($movimientos)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-3">Sin movimientos</td></tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

      </div>
    </section>
  </div>

<?php if (!empty($movimientos)): ?>
<script>
$(function(){
    if ($.fn.DataTable) {
        $('#tblMovProv').DataTable({
            order: [[0,'desc']],
            language: { url: '../plugins/datatables/es_es.json' },
            pageLength: 25,
        });
    }
});
</script>
<?php endif; ?>
