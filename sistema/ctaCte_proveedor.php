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
$rolUsuarioActual = (int)($_SESSION['login']['rol'] ?? 5);
$puedeReenviarIngreso = $rolUsuarioActual !== 5;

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

foreach ($movimientos as &$mov) {
  $debeMov = (float)($mov['debe'] ?? 0);
  $haberMov = (float)($mov['haber'] ?? 0);
  $conceptoMov = trim((string)($mov['concepto'] ?? ''));
  $origenMov = strtolower(trim((string)($mov['origen'] ?? '')));
  $referenciaMov = trim((string)($mov['referencia'] ?? ''));
  $tipoMov = 'Ajuste';
  if ($origenMov === 'cierre_ctacte') {
    $tipoMov = 'Cierre de saldo';
  } elseif ($origenMov === 'saldo_inicial') {
    $tipoMov = 'Saldo inicial';
  } elseif ($debeMov > 0 && $haberMov <= 0) {
    $tipoMov = ((int)($mov['id_lote'] ?? 0) > 0 || stripos($conceptoMov, 'lote #') !== false)
      ? 'Ingreso mercadería'
      : 'Cargo proveedor';
  } elseif ($haberMov > 0 && $debeMov <= 0) {
    $tipoMov = 'Pago proveedor';
  } elseif ($debeMov > 0 && $haberMov > 0) {
    $tipoMov = 'Ingreso y pago';
  }
  $mov['tipo_label'] = $tipoMov;
  $mov['detalle_tipo'] = '';
  $mov['detalle_id'] = 0;
  $mov['detalle_label'] = '';

  $idLoteMov = (int)($mov['id_lote'] ?? 0);
  if ($idLoteMov > 0 || $origenMov === 'ingreso_lote') {
    $mov['detalle_tipo'] = 'lote';
    $mov['detalle_id'] = $idLoteMov > 0 ? $idLoteMov : (int)$referenciaMov;
    $mov['detalle_label'] = 'Ver ingreso';
  } elseif (in_array($origenMov, ['venta', 'venta_cajero', 'reparto'], true) && ctype_digit($referenciaMov)) {
    $mov['detalle_tipo'] = 'venta';
    $mov['detalle_id'] = (int)$referenciaMov;
    $mov['detalle_label'] = 'Ver venta';
  }
}
unset($mov);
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
                            <span class="info-box-text">Total ingresos</span>
                            <span class="info-box-number">$<?= number_format($totalDebe,2,',','.') ?></span>
                          </div>
                        </div>
                      </div>
                      <div class="col-6">
                        <div class="info-box bg-success mb-2">
                          <span class="info-box-icon"><i class="fas fa-arrow-up"></i></span>
                          <div class="info-box-content">
                            <span class="info-box-text">Total pagos</span>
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
            <div class="alert <?= $saldoActual < 0 ? 'alert-danger' : ($saldoActual > 0 ? 'alert-success' : 'alert-secondary') ?> alert-dismissible">
              <h5>
                <i class="icon fas <?= $saldoActual < 0 ? 'fa-exclamation-triangle' : 'fa-check' ?>"></i>
                Saldo con el proveedor
              </h5>
              <h3>
                <?php if ($saldoActual < 0): ?>
                  Le debemos: <strong class="text-danger"><?= fmtSaldoProveedorPantalla($saldoActual) ?></strong>
                <?php elseif ($saldoActual > 0): ?>
                  Nos deben: <strong class="text-success"><?= fmtSaldoProveedorPantalla($saldoActual) ?></strong>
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
                      <option value="debe">Ingreso / Cargo al proveedor</option>
                      <option value="haber">Pago al proveedor</option>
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
                      <th>Tipo</th>
                      <th class="text-danger">Ingresos</th>
                      <th class="text-success">Pagos</th>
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
                      <td>
                        <?php
                          $tipoLabel = (string)($mov['tipo_label'] ?? 'Ajuste');
                          $badgeTipo = $tipoLabel === 'Ingreso mercadería'
                            ? 'badge-danger'
                            : ($tipoLabel === 'Pago proveedor'
                              ? 'badge-success'
                              : ($tipoLabel === 'Ingreso y pago' ? 'badge-warning' : 'badge-secondary'));
                        ?>
                        <span class="badge <?= $badgeTipo ?>"><?= htmlspecialchars($tipoLabel) ?></span>
                      </td>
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
                      <td>
                        <?php
                          $conceptoMostrar = trim((string)($mov['concepto'] ?? ''));
                          if ($conceptoMostrar === '' && (int)($mov['id_lote'] ?? 0) > 0) {
                              $conceptoMostrar = 'Ingreso de mercadería';
                          }
                        ?>
                        <?= htmlspecialchars($conceptoMostrar !== '' ? $conceptoMostrar : '—') ?>
                      </td>
                      <td>
                        <?php if (($mov['detalle_tipo'] ?? '') === 'lote' && (int)($mov['detalle_id'] ?? 0) > 0): ?>
                          <button type="button"
                                  class="btn btn-xs btn-outline-primary btn-ver-lote-proveedor"
                                  data-id-proveedor="<?= (int)$idProveedor ?>"
                                  data-id-lote="<?= (int)$mov['detalle_id'] ?>"
                                  onclick="abrirDetalleLoteProveedor(<?= (int)$idProveedor ?>, <?= (int)$mov['detalle_id'] ?>); return false;"
                                  title="Ver ingreso"
                                  aria-label="Ver ingreso"
                                  >
                            <i class="fas fa-search"></i> Ver ingreso
                          </button>
                          <?php if ($puedeReenviarIngreso): ?>
                            <button type="button"
                                    class="btn btn-xs btn-outline-dark ml-1 btn-reenviar-lote-cajero"
                                    data-id-lote="<?= (int)$mov['detalle_id'] ?>"
                                    data-id-proveedor="<?= (int)$idProveedor ?>"
                                    onclick="reenviarIngresoAlCajero(<?= (int)$mov['detalle_id'] ?>); return false;"
                                    title="Reenviar a cajero">
                              <i class="fas fa-undo"></i> Reenviar a cajero
                            </button>
                          <?php endif; ?>
                          <div><small class="text-muted">Lote #<?= (int)$mov['detalle_id'] ?></small></div>
                        <?php elseif (($mov['detalle_tipo'] ?? '') === 'venta' && (int)($mov['detalle_id'] ?? 0) > 0): ?>
                          <a href="venta?idVenta=<?= (int)$mov['detalle_id'] ?>" class="btn btn-xs btn-outline-info"><i class="fas fa-search"></i> Ver venta</a>
                          <div><small class="text-muted">Venta #<?= (int)$mov['detalle_id'] ?></small></div>
                        <?php else: ?>
                          <?= $mov['id_lote'] ? ('Lote #' . (int)$mov['id_lote']) : '—' ?>
                        <?php endif; ?>
                      </td>
                      <td class="text-right">
                        <strong class="<?= $saldoParcial < 0 ? 'text-danger' : ($saldoParcial > 0 ? 'text-success' : '') ?>">
                          <?= fmtSaldoProveedorPantalla($saldoParcial) ?>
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

<div class="modal fade" id="modal-lote-proveedor" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header bg-primary">
        <h5 class="modal-title"><i class="fas fa-box-open"></i> Detalle de ingreso <span id="mlp-titulo-lote"></span></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div id="mlp-resumen" class="mb-3 text-muted">Seleccione un lote para ver el detalle.</div>
        <div id="mlp-msg" class="small mb-2"></div>
        <div class="table-responsive">
          <table class="table table-sm table-bordered table-striped mb-0">
            <thead class="thead-dark">
              <tr>
                <th>Producto</th>
                <th>Código</th>
                <th class="text-right">Balanza</th>
                <th class="text-right">Kg Pago (Remito)</th>
                <th class="text-right">Costo</th>
                <th class="text-right">Subtotal</th>
                <th>Fecha / Hora</th>
                <th>Ubicación</th>
              </tr>
            </thead>
            <tbody id="mlp-tbody">
              <tr><td colspan="8" class="text-center text-muted">Sin detalle cargado</td></tr>
            </tbody>
          </table>
        </div>
      <div class="modal-footer d-flex justify-content-between">
        <div>
          <a id="mlp-btn-editar" href="ingreso_lotes_historial" class="btn btn-warning"><i class="fas fa-pencil-alt"></i> Editar lote en Historial</a>
        </div>
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<?php include('inc/footer.php'); ?>

<?php if (!empty($movimientos)): ?>
<script>
$(function(){
    if ($.fn.DataTable) {
        $('#tblMovProv').DataTable({
            order: [[0,'desc']],
            language: { url: '../plugins/datatables/es_es.json' },
            pageLength: 25,
          columnDefs: [{ orderable: false, targets: [2, 6] }],
        });
    }

    function mlpEsc(valor) {
      return String(valor == null ? '' : valor)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function mlpFmtMoney(valor) {
      var numero = Number(valor || 0);
      return '$' + numero.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function mlpFmtCantidad(valor) {
      var numero = Number(valor || 0);
      return numero.toLocaleString('es-AR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
    }

    function mlpFmtFecha(valor) {
      if (!valor) return '—';
      var fecha = new Date(String(valor).replace(' ', 'T'));
      if (isNaN(fecha.getTime())) return mlpEsc(valor);
      return fecha.toLocaleString('es-AR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
      });
    }

    function mlpMsg(texto, tipo) {
      var $msg = jQuery('#mlp-msg');
      $msg.html(texto ? '<span class="text-' + (tipo || 'danger') + '">' + mlpEsc(texto) + '</span>' : '');
    }

    function mlpRenderDetalle(data) {
      var items = Array.isArray(data.items) ? data.items : [];

      if (!items.length) {
        jQuery('#mlp-tbody').html('<tr><td colspan="8" class="text-center text-muted">El lote no tiene items registrados.</td></tr>');
        return;
      }

      var html = '';
      items.forEach(function (fila) {
        var producto = fila.nombreProducto || '—';
        var codigo = fila.codigoProducto || '—';
        var cantBalanza = Number(fila.cantidadBalanza || fila.cantidad || 0);
        var cantPago = Number(fila.cantidadPago || fila.cantidad || 0);
        var costo = Number(fila.precioCosto || 0);
        var subtotal = Number(fila.subtotalCosto || (cantPago * costo));
        var fecha = fila.fecha || data.lote.fechaProcesado || data.lote.fechaCierre || data.lote.fechaAlta || '—';

        var badgeMerma = '';
        if (fila.esPagoMerma || Math.abs(cantBalanza - cantPago) > 0.001) {
          badgeMerma = ' <span class="badge badge-warning ml-1" title="Merma de peso: Se liquidan los Kg del Remito y se stockea lo de Balanza">Merma</span>';
        }

        var esMan = fila.es_manual == 1 || String(fila.origen_peso || '').toLowerCase() === 'manual';
        var badgeModo = esMan
          ? ' <span class="badge badge-secondary ml-1" style="background:#fef3c7;color:#b45309;border:1px solid #fde68a;font-size:10px;" title="Peso ingresado manualmente">⌨️ Manual</span>'
          : ' <span class="badge badge-success ml-1" style="background:#dcfce7;color:#15803d;border:1px solid #bbf7d0;font-size:10px;" title="Pesaje de balanza">⚖️ Balanza</span>';

        html += '<tr>'
          + '<td><strong>' + mlpEsc(producto) + '</strong>' + badgeMerma + badgeModo + '</td>'
          + '<td>' + mlpEsc(codigo) + '</td>'
          + '<td class="text-right text-muted">' + mlpFmtCantidad(cantBalanza) + ' kg</td>'
          + '<td class="text-right font-weight-bold text-primary">' + mlpFmtCantidad(cantPago) + ' kg</td>'
          + '<td class="text-right">' + ((costo > 0) ? mlpFmtMoney(costo) : '<span class="text-muted">—</span>') + '</td>'
          + '<td class="text-right font-weight-bold text-success">' + ((subtotal > 0) ? mlpFmtMoney(subtotal) : '<span class="text-muted">—</span>') + '</td>'
          + '<td>' + mlpFmtFecha(fecha) + '</td>'
          + '<td>' + mlpEsc((data.lote && data.lote.ubicacion) || '—') + '</td>'
          + '</tr>';
      });

      jQuery('#mlp-tbody').html(html);
    }

    window.cargarDetalleLoteProveedor = function (idProveedor, idLote) {
      jQuery('#mlp-titulo-lote').text('#' + Number(idLote || 0));
      jQuery('#mlp-resumen').html('<i class="fas fa-spinner fa-spin"></i> Cargando detalle del lote...');
      jQuery('#mlp-tbody').html('<tr><td colspan="8" class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</td></tr>');
      mlpMsg('');

      jQuery.get('ajax_proveedor_lote_detalle.php', { idProveedor: idProveedor, idLote: idLote }, function (data) {
        if (!data || !data.ok) {
          jQuery('#mlp-resumen').html('No se pudo cargar el detalle del ingreso.');
          jQuery('#mlp-tbody').html('<tr><td colspan="8" class="text-center text-danger">Error al cargar el lote</td></tr>');
          mlpMsg((data && data.msg) ? data.msg : 'Error desconocido', 'danger');
          return;
        }

        var cantPagoTot = Number((data.totales && (data.totales.cantidadPagoTotal || data.totales.cantidadTotal)) || 0);
        var cantBalTot = Number((data.totales && data.totales.cantidadBalanzaTotal) || 0);

        var resumen = '<strong>Proveedor:</strong> ' + mlpEsc((data.proveedor && data.proveedor.nombre) || '—');
        resumen += ' &nbsp;|&nbsp; <strong>Estado:</strong> ' + mlpEsc((data.lote && data.lote.estado) || '—');
        if (data.lote && (data.lote.pc_id || data.lote.fuente_sistema)) {
          var f = String(data.lote.fuente_sistema || '').toLowerCase();
          var pc = String(data.lote.pc_id || '').toLowerCase();
          var fLabel = (f === 'cocina' || pc.indexOf('cocina') !== -1) ? '🍳 Cocina'
            : ((f === 'tablet' || pc.indexOf('tablet') !== -1) ? '📱 Tablet' : (data.lote.fuente_sistema || 'Manual'));
          resumen += ' &nbsp;|&nbsp; <strong>Origen:</strong> ' + fLabel;
          if (data.lote.pc_id) {
            resumen += ' <small class="text-muted">(PC: ' + mlpEsc(data.lote.pc_id) + ')</small>';
          }
        }
        resumen += ' &nbsp;|&nbsp; <strong>Items:</strong> ' + Number((data.totales && data.totales.cantidadItems) || 0);
        resumen += ' &nbsp;|&nbsp; <strong>Kg Pago:</strong> <span class="text-primary font-weight-bold">' + mlpFmtCantidad(cantPagoTot) + ' kg</span>';
        if (cantBalTot > 0 && Math.abs(cantBalTot - cantPagoTot) > 0.001) {
          resumen += ' <small class="text-muted">(Balanza: ' + mlpFmtCantidad(cantBalTot) + ' kg)</small>';
        }
        resumen += ' &nbsp;|&nbsp; <strong>Total a Pagar:</strong> <span class="text-success font-weight-bold">' + mlpFmtMoney((data.totales && data.totales.totalCosto) || 0) + '</span>';
        if (data.lote && data.lote.ubicacion) {
          resumen += ' &nbsp;|&nbsp; <strong>Ubicación:</strong> ' + mlpEsc(data.lote.ubicacion);
        }
        jQuery('#mlp-resumen').html(resumen);
        mlpRenderDetalle(data);
      }, 'json').fail(function () {
        jQuery('#mlp-resumen').html('No se pudo cargar el detalle del ingreso.');
        jQuery('#mlp-tbody').html('<tr><td colspan="8" class="text-center text-danger">Error de red</td></tr>');
        mlpMsg('Error de red', 'danger');
      });
    };

    window.abrirDetalleLoteProveedor = function (idProveedor, idLote) {
      var proveedor = Number(idProveedor || 0);
      var lote = Number(idLote || 0);
      if (!proveedor || !lote) return false;
      jQuery('#modal-lote-proveedor').modal('show');
      window.cargarDetalleLoteProveedor(proveedor, lote);
      return false;
    };

    window.reenviarIngresoAlCajero = function (idLote) {
      var lote = Number(idLote || 0);
      if (!lote) return false;

      var mensaje = 'Esto va a deshacer el ingreso procesado, quitarlo de la cuenta corriente del proveedor y devolver el lote a pendientes del cajero. ¿Continuar?';
      if (!window.confirm(mensaje)) {
        return false;
      }

      var $botones = jQuery('.btn-reenviar-lote-cajero[data-id-lote="' + lote + '"]');
      $botones.prop('disabled', true);

      jQuery.ajax({
        url: '../api_servidor.php?action=ingreso_lote_reenviar_cajero',
        method: 'POST',
        data: JSON.stringify({
          idLote: lote,
          idUsuario: <?= (int)($_SESSION['login']['idUsuario'] ?? 0) ?>
        }),
        contentType: 'application/json; charset=utf-8',
        dataType: 'json'
      }).done(function (res) {
        if (!res || !res.success) {
          window.alert((res && res.error) ? res.error : 'No se pudo reenviar el ingreso al cajero.');
          $botones.prop('disabled', false);
          return;
        }
        window.alert((res.data && res.data.mensaje) ? res.data.mensaje : 'Ingreso reenviado al cajero.');
        window.location.reload();
      }).fail(function (xhr) {
        var mensajeError = 'No se pudo reenviar el ingreso al cajero.';
        if (xhr && xhr.responseJSON && xhr.responseJSON.error) {
          mensajeError = xhr.responseJSON.error;
        }
        window.alert(mensajeError);
        $botones.prop('disabled', false);
      });

      return false;
    };

    jQuery(document).on('click', '.btn-ver-lote-proveedor', function () {
      var idProveedor = Number(jQuery(this).data('id-proveedor') || 0);
      var idLote = Number(jQuery(this).data('id-lote') || 0);
      if (!idProveedor || !idLote) return;
      window.abrirDetalleLoteProveedor(idProveedor, idLote);
    });

    jQuery(document).on('click', '.btn-reenviar-lote-cajero', function () {
      var idLote = Number(jQuery(this).data('id-lote') || 0);
      if (!idLote) return;
      window.reenviarIngresoAlCajero(idLote);
    });
});
</script>
<?php endif; ?>
