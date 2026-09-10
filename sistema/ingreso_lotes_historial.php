<?php include('includes.php'); ?>

<?php
require_once $_GLOBALS['path'] . '/sistema/clases/stockUbicaciones.php';
asegurarEstructuraStockUbicaciones();

$proveedoresList = consultarNodata("SELECT idProveedor, nombre FROM proveedores WHERE activo = 1 ORDER BY nombre ASC") ?: [];
$ubicacionesList = consultarNodata("SELECT idUbicacion, nombre FROM stock_ubicaciones WHERE activo = 1 ORDER BY nombre ASC") ?: [];
$rolUsuarioActual = (int)($_SESSION['login']['rol'] ?? 5);
$esAdmin = $rolUsuarioActual !== 5;

$filtroEstado = strtolower(trim($_GET['estado'] ?? 'todos'));
if (!in_array($filtroEstado, ['todos', 'procesado', 'cerrado', 'abierto'], true)) {
    $filtroEstado = 'todos';
}

$lotes = [];
$errorCarga = '';
try {
  $lotes = getLotesHistorialIngreso(500, $filtroEstado);
  if (!is_array($lotes)) {
    $lotes = [];
  }
} catch (Throwable $e) {
  $lotes = [];
  $errorCarga = 'No se pudo cargar el historial de lotes de ingreso.';
}

$totalLotes = count($lotes);
$totalProcesados = 0;
$totalPendientes = 0;
$totalAbiertos = 0;
$totalConCorreccion = 0;
$totalKgBalanza = 0.0;
$totalKgStock = 0.0;

foreach ($lotes as $lote) {
  $est = (string)($lote['estado'] ?? '');
  if ($est === 'procesado') $totalProcesados++;
  elseif ($est === 'cerrado') $totalPendientes++;
  elseif ($est === 'abierto') $totalAbiertos++;

  $kgBal = (float)($lote['cantidadBalanza'] ?? 0);
  $kgStock = (float)($lote['cantidadStock'] ?? $kgBal);
  $itemsCorr = (int)($lote['itemsConCorreccion'] ?? 0);
  $totalKgBalanza += $kgBal;
  $totalKgStock += $kgStock;
  if ($itemsCorr > 0 || abs($kgStock - $kgBal) >= 0.001) {
    $totalConCorreccion++;
  }
}
$mermaTotal = $totalKgBalanza - $totalKgStock;
?>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-boxes text-success mr-2"></i> Lotes de ingreso de stock</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="cajero">Cajero</a></li>
            <li class="breadcrumb-item active">Lotes de ingreso</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <?php if ($errorCarga !== ''): ?>
      <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        <?= htmlspecialchars($errorCarga, ENT_QUOTES, 'UTF-8') ?>
      </div>
      <?php endif; ?>

      <div class="alert alert-light border d-flex flex-wrap align-items-center justify-content-between">
        <div>
          Visualizá y gestioná todos los lotes de ingreso pesados desde la <strong>Tablet</strong> o cargados en <strong>Caja / Admin</strong>, con su estado de procesamiento y ajuste de kg.
        </div>
        <div class="mt-2 mt-md-0">
          <?php if ($esAdmin): ?>
            <button type="button" class="btn btn-sm btn-outline-danger font-weight-bold mr-2" onclick="limpiarLotesVaciosHistorial()" title="Descartar lotes abiertos que no tienen pesadas (solo Admin)"><i class="fas fa-broom mr-1"></i> Descartar vacíos</button>
          <?php endif; ?>
          <a href="cajero" class="btn btn-sm btn-outline-success font-weight-bold mr-2"><i class="fas fa-cash-register mr-1"></i> Ir al Cajero</a>
          <a href="ingreso_stock_historial" class="btn btn-sm btn-outline-info font-weight-bold"><i class="fas fa-list mr-1"></i> Historial por Producto</a>
        </div>
      </div>

      <div class="row">
        <div class="col-lg-3 col-6">
          <div class="small-box bg-dark">
            <div class="inner">
              <h3 style="color:#fff;"><?= (int)$totalLotes ?></h3>
              <p style="color:#cbd5e1;">Total lotes <?= $filtroEstado !== 'todos' ? "($filtroEstado)" : '' ?></p>
            </div>
            <div class="icon"><i class="fas fa-boxes"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-success">
            <div class="inner">
              <h3 style="color:#fff;"><?= (int)$totalProcesados ?></h3>
              <p style="color:#fff;">Procesados en stock</p>
            </div>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-warning">
            <div class="inner">
              <h3 style="color:#fff;"><?= (int)$totalPendientes ?></h3>
              <p style="color:#fff;">Pendientes (Cerrados)</p>
            </div>
            <div class="icon"><i class="fas fa-clock"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-6">
          <div class="small-box bg-info">
            <div class="inner">
              <h3 style="color:#fff;"><?= number_format($totalKgStock, 2) ?> kg</h3>
              <p style="color:#fff;">Kg ingresados al stock</p>
            </div>
            <div class="icon"><i class="fas fa-weight-hanging"></i></div>
          </div>
        </div>
      </div>

      <div class="card card-outline card-success">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
          <div class="btn-group btn-group-sm my-1" role="group" aria-label="Filtro por estado">
            <a href="ingreso_lotes_historial?estado=todos" class="btn <?= $filtroEstado === 'todos' ? 'btn-primary font-weight-bold' : 'btn-outline-secondary' ?>">
              <i class="fas fa-layer-group mr-1"></i> Todos
            </a>
            <a href="ingreso_lotes_historial?estado=procesado" class="btn <?= $filtroEstado === 'procesado' ? 'btn-success font-weight-bold' : 'btn-outline-secondary' ?>">
              <i class="fas fa-check-circle mr-1"></i> Procesados
            </a>
            <a href="ingreso_lotes_historial?estado=cerrado" class="btn <?= $filtroEstado === 'cerrado' ? 'btn-warning font-weight-bold text-dark' : 'btn-outline-secondary' ?>">
              <i class="fas fa-clock mr-1"></i> Pendientes (Cerrados)
            </a>
            <a href="ingreso_lotes_historial?estado=abierto" class="btn <?= $filtroEstado === 'abierto' ? 'btn-info font-weight-bold' : 'btn-outline-secondary' ?>">
              <i class="fas fa-spinner mr-1"></i> Abiertos
            </a>
          </div>
          <div class="card-tools my-1">
            <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">
              <i class="fas fa-print"></i> Imprimir
            </button>
          </div>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table id="tablaLotesProc" class="table table-sm table-bordered table-hover table-striped mb-0">
              <thead class="bg-dark text-white">
                <tr>
                  <th style="width:75px;" class="text-center">Lote</th>
                  <th style="width:140px;">Fecha</th>
                  <th style="width:110px;" class="text-center">Estado Lote</th>
                  <th>Proveedor</th>
                  <th>Depósito</th>
                  <th style="width:115px;" class="text-center">Origen / PC</th>
                  <th style="width:65px;" class="text-right">Ítems</th>
                  <th style="width:95px;" class="text-right">Balanza</th>
                  <th style="width:95px;" class="text-right">Kg Stock</th>
                  <th style="width:90px;" class="text-right">Dif.</th>
                  <th style="width:105px;" class="text-center">Ajuste kg</th>
                  <th style="width:150px;" class="text-center">Acciones</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($lotes)): ?>
                  <tr>
                    <td colspan="12" class="text-center text-muted py-4">No se encontraron lotes con el filtro seleccionado.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($lotes as $lote): ?>
                    <?php
                      $idLote = (int)($lote['idLote'] ?? 0);
                      $estadoRaw = (string)($lote['estado'] ?? 'abierto');
                      $fecha = (string)($lote['fechaProcesado'] ?? $lote['fechaCierre'] ?? $lote['fechaAlta'] ?? '');
                      $tsFecha = !empty($fecha) ? strtotime($fecha) : 0;
                      $fechaFmt = $tsFecha > 0 ? date('d/m/Y H:i', $tsFecha) : '—';
                      $labelFecha = !empty($lote['fechaProcesado']) ? 'Procesado' : (!empty($lote['fechaCierre']) ? 'Cerrado' : 'Creado');

                      if ($estadoRaw === 'procesado') {
                        $estadoBadge = '<span class="badge badge-success" style="font-size:11px;"><i class="fas fa-check-circle mr-1"></i>Procesado</span>';
                      } elseif ($estadoRaw === 'cerrado') {
                        $estadoBadge = '<span class="badge badge-warning" style="font-size:11px;color:#78350f;background:#fde68a;border:1px solid #f59e0b;"><i class="fas fa-clock mr-1"></i>Pendiente</span>';
                      } else {
                        $estadoBadge = '<span class="badge badge-info" style="font-size:11px;"><i class="fas fa-spinner mr-1"></i>Abierto</span>';
                      }

                      $esCliente = ($lote['tipo_entidad'] ?? '') === 'cliente' || (!empty($lote['idCliente']) && (int)$lote['idCliente'] > 0);
                      if ($esCliente) {
                        $nomCli = trim((string)($lote['nombreCliente'] ?? ''));
                        if ($nomCli === '') $nomCli = 'Cliente #' . (int)$lote['idCliente'];
                        $entidadHtml = '<span class="badge badge-danger mr-1" style="background:#dc2626;color:#fff;"><i class="fas fa-undo mr-1"></i>Dev.</span> ' . htmlspecialchars($nomCli, ENT_QUOTES, 'UTF-8');
                      } else {
                        $proveedor = trim((string)($lote['nombreProveedor'] ?? ''));
                        if ($proveedor === '') {
                          $proveedor = !empty($lote['idProveedor']) ? ('Prov #' . (int)$lote['idProveedor']) : '—';
                        }
                        $entidadHtml = htmlspecialchars($proveedor, ENT_QUOTES, 'UTF-8');
                      }
                      $deposito = trim((string)($lote['nombreUbicacion'] ?? ''));
                      if ($deposito === '') {
                        $deposito = !empty($lote['idUbicacion']) ? ('Dep #' . (int)$lote['idUbicacion']) : '—';
                      }
                      $fuenteRaw = strtolower(trim((string)($lote['fuente_sistema'] ?? '')));
                      $pcIdRaw = strtolower(trim((string)($lote['pc_id'] ?? '')));
                      $pcIdNombre = trim((string)($lote['pc_id'] ?? ''));

                      if ($fuenteRaw === 'cocina' || strpos($pcIdRaw, 'cocina') !== false) {
                        $fuenteBadge = '<span class="badge badge-warning" style="background:#f59e0b;color:#fff;"><i class="fas fa-utensils mr-1"></i>Cocina</span>';
                        $fuente = 'Cocina';
                      } elseif ($fuenteRaw === 'tablet' || $fuenteRaw === 'balmanz_tablet' || strpos($pcIdRaw, 'tablet') !== false) {
                        $fuenteBadge = '<span class="badge badge-info" style="background:#0284c7;color:#fff;"><i class="fas fa-tablet-alt mr-1"></i>Tablet</span>';
                        $fuente = 'Tablet';
                      } elseif ($fuenteRaw === 'mayorista') {
                        $fuenteBadge = '<span class="badge badge-primary"><i class="fas fa-store mr-1"></i>Mayorista</span>';
                        $fuente = 'Mayorista';
                      } elseif ($fuenteRaw === 'minorista') {
                        $fuenteBadge = '<span class="badge badge-secondary"><i class="fas fa-shopping-basket mr-1"></i>Minorista</span>';
                        $fuente = 'Minorista';
                      } else {
                        $fuenteBadge = '<span class="badge badge-light border"><i class="fas fa-keyboard mr-1"></i>Manual</span>';
                        $fuente = 'Manual';
                      }
                      $cantItems = (int)($lote['cantItems'] ?? 0);
                      $kgBal = (float)($lote['cantidadBalanza'] ?? 0);
                      $kgStock = (float)($lote['cantidadStock'] ?? $kgBal);
                      $dif = $kgBal - $kgStock;
                      $itemsCorr = (int)($lote['itemsConCorreccion'] ?? 0);
                      $hayCorr = $itemsCorr > 0 || abs($dif) >= 0.001;
                    ?>
                    <tr class="<?= $hayCorr ? 'table-warning' : ($estadoRaw === 'cerrado' ? 'table-light' : '') ?>">
                      <td class="text-center" data-order="<?= $idLote ?>">
                        <span class="badge badge-secondary" style="font-size:12px;font-weight:700;">#<?= $idLote ?></span>
                      </td>
                      <td data-order="<?= $tsFecha ?>">
                        <span style="font-weight:600;"><?= htmlspecialchars($fechaFmt, ENT_QUOTES, 'UTF-8') ?></span>
                        <br><small class="text-muted"><?= htmlspecialchars($labelFecha, ENT_QUOTES, 'UTF-8') ?></small>
                      </td>
                      <td class="text-center" data-order="<?= htmlspecialchars($estadoRaw, ENT_QUOTES, 'UTF-8') ?>">
                        <?= $estadoBadge ?>
                      </td>
                      <td><?= $entidadHtml ?></td>
                      <td><?= htmlspecialchars($deposito, ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="text-center" data-order="<?= htmlspecialchars($fuente . ' ' . $pcIdNombre, ENT_QUOTES, 'UTF-8') ?>">
                        <?= $fuenteBadge ?>
                        <?php if ($pcIdNombre !== '' && strcasecmp($pcIdNombre, $fuente) !== 0): ?>
                          <div class="text-muted mt-1 font-weight-bold" style="font-size:11px;line-height:1.1;" title="PC / Terminal: <?= htmlspecialchars($pcIdNombre, ENT_QUOTES, 'UTF-8') ?>">
                            <i class="fas fa-desktop text-secondary mr-1" style="font-size:10px;"></i><?= htmlspecialchars($pcIdNombre, ENT_QUOTES, 'UTF-8') ?>
                          </div>
                        <?php endif; ?>
                      </td>
                      <td class="text-right" data-order="<?= $cantItems ?>">
                        <?= $cantItems ?>
                      </td>
                      <td class="text-right" data-order="<?= $kgBal ?>">
                        <?= number_format($kgBal, 3, ',', '.') ?> kg
                      </td>
                      <td class="text-right" data-order="<?= $kgStock ?>">
                        <strong><?= number_format($kgStock, 3, ',', '.') ?> kg</strong>
                      </td>
                      <td class="text-right <?= abs($dif) >= 0.001 ? 'text-warning font-weight-bold' : 'text-muted' ?>" data-order="<?= abs($dif) ?>">
                        <?= abs($dif) >= 0.001 ? number_format($dif, 3, ',', '.') . ' kg' : '—' ?>
                      </td>
                      <td class="text-center" data-order="<?= $hayCorr ? 1 : 0 ?>">
                        <?php if ($hayCorr): ?>
                          <span class="badge badge-warning">Corregido</span>
                        <?php else: ?>
                          <span class="badge badge-success">Sin ajuste</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-center" style="white-space:nowrap;">
                        <button type="button" class="btn btn-xs btn-outline-primary" onclick="verDetalleLoteProc(<?= $idLote ?>)" title="Ver detalle">
                          <i class="fas fa-eye"></i> Detalle
                        </button>
                        <?php if ($estadoRaw === 'abierto'): ?>
                          <?php if ($cantItems > 0): ?>
                            <button type="button" class="btn btn-xs btn-success font-weight-bold ml-1" onclick="cerrarLoteHistorial(<?= $idLote ?>)" title="Cerrar lote para enviarlo a caja"><i class="fas fa-check-circle mr-1"></i> Cerrar lote</button>
                            <a href="cajero?sec=ingresos&lote=<?= $idLote ?>" class="btn btn-xs btn-primary font-weight-bold ml-1" title="Procesar este lote en el cajero"><i class="fas fa-cash-register mr-1"></i> Procesar en Caja</a>
                          <?php elseif ($esAdmin): ?>
                            <button type="button" class="btn btn-xs btn-outline-danger ml-1" onclick="eliminarLoteHistorial(<?= $idLote ?>)" title="Descartar lote vacío sin pesadas (solo Admin)"><i class="fas fa-trash-alt mr-1"></i> Descartar vacío</button>
                          <?php endif; ?>
                        <?php elseif ($estadoRaw === 'cerrado'): ?>
                        <a href="cajero?sec=ingresos&lote=<?= $idLote ?>&modo=editar" class="btn btn-xs btn-warning font-weight-bold ml-1" title="Mandar este lote al cajero para corregir artículos o prestador"><i class="fas fa-edit mr-1"></i> Mandar a corregir</a>
                        <a href="cajero?sec=ingresos&lote=<?= $idLote ?>" class="btn btn-xs btn-success font-weight-bold ml-1" title="Procesar este lote en el cajero"><i class="fas fa-cash-register mr-1"></i> Procesar</a>
                        <?php elseif ($estadoRaw === 'procesado'): ?>
                        <a href="cajero?sec=ingresos&lote=<?= $idLote ?>&modo=editar" class="btn btn-xs btn-outline-warning ml-1" title="Mandar este lote procesado al cajero para corregir"><i class="fas fa-edit mr-1"></i> Mandar a corregir</a>
                        <?php endif; ?>
                        <?php if ($esAdmin && $estadoRaw !== 'procesado' && !($estadoRaw === 'abierto' && $cantItems === 0)): ?>
                        <button type="button" class="btn btn-xs btn-outline-danger ml-1" onclick="eliminarLoteHistorial(<?= $idLote ?>)" title="Eliminar lote no procesado (solo Admin)">
                          <i class="fas fa-trash-alt"></i>
                        </button>
                        <?php endif; ?>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
  </section>
</div>

<!-- MODAL: Editar Lote (Admin) -->
<div class="modal fade" id="modalEditarLoteAdmin" tabindex="-1" role="dialog" aria-labelledby="modalEditarLoteAdminLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header bg-warning">
        <h5 class="modal-title font-weight-bold" id="modalEditarLoteAdminLabel">
          <i class="fas fa-edit"></i> Editar Lote <span id="edLoteNumero">#...</span>
        </h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body p-3">
        <input type="hidden" id="edIdLote" value="0">
        <div class="row">
          <div class="col-md-4 mb-2">
            <label class="font-weight-bold mb-1" style="font-size:13px;">Proveedor asignado</label>
            <select id="edLoteProveedor" class="form-control form-control-sm">
              <option value="0">-- Sin proveedor asignado --</option>
              <?php foreach ($proveedoresList as $pv): ?>
                <option value="<?= (int)$pv['idProveedor'] ?>"><?= htmlspecialchars($pv['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4 mb-2">
            <label class="font-weight-bold mb-1" style="font-size:13px;">Depósito / Ubicación</label>
            <select id="edLoteUbicacion" class="form-control form-control-sm">
              <option value="0">-- Sin ubicación --</option>
              <?php foreach ($ubicacionesList as $ub): ?>
                <option value="<?= (int)$ub['idUbicacion'] ?>"><?= htmlspecialchars($ub['nombre'], ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-4 mb-2">
            <label class="font-weight-bold mb-1" style="font-size:13px;">Observación / Remito</label>
            <input type="text" id="edLoteObservacion" class="form-control form-control-sm" placeholder="Ej: Lote #123 / Remito..." maxlength="255">
          </div>
        </div>

        <div class="card card-light card-outline my-2">
          <div class="card-header py-1 px-3 d-flex align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold" style="font-size:14px;"><i class="fas fa-plus-circle text-success mr-1"></i> Agregar artículo al lote</h6>
          </div>
          <div class="card-body p-2 bg-light">
            <div class="row align-items-center">
              <div class="col-md-4 mb-1" style="position:relative;">
                <input type="text" id="edNuevoProdBuscar" class="form-control form-control-sm" placeholder="🔍 Buscar producto..." autocomplete="off">
                <div id="edNuevoProdDropdown" style="display:none;position:absolute;top:calc(100% + 2px);left:15px;right:15px;z-index:1050;background:#fff;border:1px solid #94a3b8;border-radius:6px;max-height:220px;overflow-y:auto;box-shadow:0 6px 18px rgba(0,0,0,.15);"></div>
              </div>
              <div class="col-md-2 mb-1">
                <input type="number" id="edNuevoKgBalanza" class="form-control form-control-sm" placeholder="Kg Balanza" step="0.001" min="0.001">
              </div>
              <div class="col-md-2 mb-1">
                <input type="number" id="edNuevoKgStock" class="form-control form-control-sm" placeholder="Kg Stock/Pago" step="0.001" min="0.001">
              </div>
              <div class="col-md-3 mb-1">
                <input type="number" id="edNuevoPrecioCosto" class="form-control form-control-sm" placeholder="$ Costo u." step="0.01" min="0">
              </div>
              <div class="col-md-1 mb-1">
                <button type="button" class="btn btn-success btn-sm btn-block" onclick="_edAgregarItemFila()" title="Agregar al lote"><i class="fas fa-plus"></i></button>
              </div>
            </div>
          </div>
        </div>

        <!-- Tabla de ítems editables -->
        <div class="table-responsive" style="max-height:360px;overflow-y:auto;">
          <table class="table table-sm table-bordered table-hover mb-0" id="tablaEdItems">
            <thead class="bg-secondary text-white" style="position:sticky;top:0;z-index:2;">
              <tr>
                <th style="min-width:180px;">Artículo</th>
                <th style="width:120px;" class="text-right">Kg Balanza</th>
                <th style="width:120px;" class="text-right">Kg Stock/Pago</th>
                <th style="width:130px;" class="text-right">$ Costo unitario</th>
                <th style="width:130px;" class="text-right">Subtotal $</th>
                <th style="width:50px;" class="text-center"></th>
              </tr>
            </thead>
            <tbody id="edItemsTbody">
            </tbody>
          </table>
        </div>

        <!-- Resumen de totales -->
        <div class="row mt-3 pt-2 border-top">
          <div class="col-md-4 text-center">
            <span class="text-muted d-block" style="font-size:12px;">Total Balanza</span>
            <strong id="edTotalBalanza" style="font-size:16px;">0,000 kg</strong>
          </div>
          <div class="col-md-4 text-center">
            <span class="text-muted d-block" style="font-size:12px;">Total Stock / Pago</span>
            <strong id="edTotalStock" class="text-primary" style="font-size:16px;">0,000 kg</strong>
          </div>
          <div class="col-md-4 text-center">
            <span class="text-muted d-block" style="font-size:12px;">Total Costo Lote</span>
            <strong id="edTotalCosto" class="text-success" style="font-size:18px;">$ 0,00</strong>
          </div>
        </div>
      </div>
      <div class="modal-footer bg-light d-flex justify-content-between">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
        <button type="button" class="btn btn-warning font-weight-bold" id="btnGuardarEdLote" onclick="guardarEdicionLoteAdmin()">
          <i class="fas fa-save"></i> Guardar cambios del lote
        </button>
      </div>
    </div>
  </div>
</div>

<?php include('inc/footer.php'); ?>

<script>
const LOTES_API = '<?= $GLOBALS['pathJS'] ?>/api_servidor.php';
const ES_ADMIN = <?= $esAdmin ? 'true' : 'false' ?>;
const ID_USUARIO_ACTUAL = <?= (int)($_SESSION['login']['idUsuario'] ?? 0) ?>;

async function eliminarLoteHistorial(idLote) {
  if (!idLote || !ES_ADMIN) return;

  const conf = await Swal.fire({
    icon: 'warning',
    title: `¿Eliminar lote #${idLote}?`,
    html: `<div style="font-size:13px;color:#dc2626;">Esta acción es <strong>irreversible</strong>.<br>Se eliminarán los registros de pesaje no procesados de este lote.</div>`,
    showCancelButton: true,
    confirmButtonText: 'Sí, eliminar',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#dc2626',
  });
  if (!conf.isConfirmed) return;

  try {
    const res = await fetch(LOTES_API + '?action=ingreso_lote_eliminar', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({
        idLote: idLote,
        idUsuario: ID_USUARIO_ACTUAL
      })
    });
    const json = await res.json();
    if (json && json.success) {
      await Swal.fire({
        icon: 'success',
        title: 'Lote eliminado',
        text: json.data?.mensaje || `Lote #${idLote} eliminado correctamente.`,
        timer: 1500,
        showConfirmButton: false
      });
      window.location.reload();
    } else {
      Swal.fire({
        icon: 'error',
        title: 'No se pudo eliminar',
        text: json?.error || 'Ocurrió un error al intentar eliminar el lote.'
      });
    }
  } catch (e) {
    Swal.fire({ icon: 'error', title: 'Error de comunicación', text: String(e && e.message ? e.message : e) });
  }
}

async function cerrarLoteHistorial(idLote) {
  const conf = await Swal.fire({
    title: `¿Cerrar lote #${idLote}?`,
    text: 'El lote quedará cerrado y disponible inmediatamente en el cajero para ser procesado.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Sí, cerrar lote',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#16a34a',
  });
  if (!conf.isConfirmed) return;

  try {
    const res = await fetch(LOTES_API + '?action=ingreso_lote_cerrar', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ idLote: idLote })
    });
    const json = await res.json();
    if (json && json.success) {
      await Swal.fire({
        icon: 'success',
        title: 'Lote cerrado',
        text: `Lote #${idLote} cerrado correctamente. Ya está disponible en Caja.`,
        timer: 1500,
        showConfirmButton: false
      });
      window.location.reload();
    } else {
      Swal.fire({
        icon: 'error',
        title: 'No se pudo cerrar',
        text: json?.error || json?.mensaje || 'Error al cerrar el lote'
      });
    }
  } catch (e) {
    Swal.fire({ icon: 'error', title: 'Error de comunicación', text: String(e && e.message ? e.message : e) });
  }
}

async function limpiarLotesVaciosHistorial() {
  const conf = await Swal.fire({
    title: '¿Descartar lotes vacíos?',
    text: 'Se eliminarán todos los lotes abiertos que no contengan pesadas ni artículos.',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: 'Sí, limpiar vacíos',
    cancelButtonText: 'Cancelar',
    confirmButtonColor: '#dc2626',
  });
  if (!conf.isConfirmed) return;

  try {
    const res = await fetch(LOTES_API + '?action=ingreso_lotes_limpiar_vacios', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ idUsuario: ID_USUARIO_ACTUAL })
    });
    const json = await res.json();
    if (json && json.success) {
      await Swal.fire({
        icon: 'success',
        title: 'Lotes vacíos limpiados',
        text: json.data?.mensaje || 'Se descartaron los lotes vacíos.',
        timer: 1500,
        showConfirmButton: false
      });
      window.location.reload();
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: json?.error || 'No se pudo completar la limpieza'
      });
    }
  } catch (e) {
    Swal.fire({ icon: 'error', title: 'Error de red', text: String(e && e.message ? e.message : e) });
  }
}

function resolverFuenteLabelModal(fuente, pcId) {
  const f = String(fuente || '').trim().toLowerCase();
  const pc = String(pcId || '').trim().toLowerCase();
  if (f === 'cocina' || pc.includes('cocina')) return '🍳 Cocina';
  if (f === 'tablet' || f === 'balmanz_tablet' || pc.includes('tablet')) return '📱 Tablet';
  if (f === 'mayorista') return '🏪 Mayorista';
  if (f === 'minorista') return '🛒 Minorista';
  if (f === 'manual') return '⌨️ Manual';
  return f ? (f.charAt(0).toUpperCase() + f.slice(1)) : '⌨️ Manual';
}

function fmtCant(n) {
  const v = parseFloat(n || 0) || 0;
  return v.toLocaleString('es-AR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
}
function esc(t) {
  return String(t || '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

async function verDetalleLoteProc(idLote) {
  if (!idLote) return;
  try {
    let url = LOTES_API + '?action=ingreso_lote_detalle&idLote=' + encodeURIComponent(idLote);
    const res = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
    const json = await res.json();
    if (!json || !json.success || !json.data) {
      Swal.fire({ icon: 'error', title: 'No se pudo cargar el detalle' });
      return;
    }
    const lote = json.data.lote || {};
    const items = Array.isArray(json.data.items) ? json.data.items : [];
    const idProv = parseInt(lote.idProveedor || 0, 10) || 0;
    let itemsFinal = items;
    if (idProv > 0) {
      const res2 = await fetch(url + '&idProveedor=' + idProv, { credentials: 'same-origin', cache: 'no-store' });
      const json2 = await res2.json();
      if (json2 && json2.success && json2.data && Array.isArray(json2.data.items)) {
        itemsFinal = json2.data.items;
      }
    }

    const rows = itemsFinal.map(function (i) {
      const orig = parseFloat(i.cantidadBalanza != null ? i.cantidadBalanza : (i.cantidad || 0)) || 0;
      const stock = parseFloat(i.cantidadStock != null ? i.cantidadStock : (i.cantidadCorreccion != null && i.cantidadCorreccion !== '' ? i.cantidadCorreccion : orig)) || 0;
      const pago = parseFloat(i.cantidadPago != null ? i.cantidadPago : (i.cantidadCorreccion != null && i.cantidadCorreccion !== '' ? i.cantidadCorreccion : orig)) || 0;
      const dif = orig - pago;
      const hay = Math.abs(dif) >= 0.001;
      const esMerma = Boolean(i.esPagoMerma || i.esTernero || (Math.abs(orig - pago) >= 0.001 && Math.abs(stock - orig) < 0.001));
      const badge = esMerma ? ' <span class="badge badge-warning" style="font-size:10px;">Merma / Stock Balanza</span>' : '';
      const esMan = parseInt(i.es_manual || (i.origen_peso === 'manual' ? 1 : 0), 10) === 1;
      const badgeModo = esMan
        ? ' <span class="badge badge-secondary" style="font-size:10px;background:#fef3c7;color:#b45309;border:1px solid #fde68a;" title="Peso cargado manualmente">⌨️ Manual</span>'
        : ' <span class="badge badge-success" style="font-size:10px;background:#dcfce7;color:#15803d;border:1px solid #bbf7d0;" title="Pesaje de balanza">⚖️ Balanza</span>';
      const costoU = parseFloat(i.precioCostoResuelto || i.precioCosto || 0) || 0;
      return `<tr class="${hay ? 'table-warning' : ''}">
        <td>${esc(i.codigoProducto || '-')}</td>
        <td>${esc(i.nombreProducto || 'Producto')}${badge}${badgeModo}</td>
        <td class="text-right">${fmtCant(orig)} kg</td>
        <td class="text-right">${fmtCant(stock)} kg</td>
        <td class="text-right font-weight-bold text-primary">${fmtCant(pago)} kg</td>
        <td class="text-right text-success">$ ${costoU.toFixed(2)}</td>
        <td class="text-right ${hay ? 'text-warning font-weight-bold' : 'text-muted'}">${hay ? fmtCant(dif) + ' kg' : '—'}</td>
      </tr>`;
    }).join('') || '<tr><td colspan="7" class="text-muted text-center">Sin ítems</td></tr>';

    const estadoLote = String(lote.estado || 'abierto').toLowerCase();
    const estadoModalHtml = estadoLote === 'procesado'
      ? '<span class="badge badge-success px-2 py-1" style="font-size:11px;"><i class="fas fa-check-circle mr-1"></i>Procesado en Stock</span>'
      : (estadoLote === 'cerrado'
        ? '<span class="badge badge-warning px-2 py-1" style="font-size:11px;color:#78350f;background:#fde68a;border:1px solid #f59e0b;"><i class="fas fa-clock mr-1"></i>Pendiente de procesar (Cerrado)</span>'
        : '<span class="badge badge-info px-2 py-1" style="font-size:11px;"><i class="fas fa-spinner mr-1"></i>Abierto / En pesaje</span>');

    const fechaModal = lote.fechaProcesado ? ('Procesado: <strong>' + esc(lote.fechaProcesado) + '</strong>') : (lote.fechaCierre ? ('Cerrado: <strong>' + esc(lote.fechaCierre) + '</strong>') : ('Creado: <strong>' + esc(lote.fechaAlta) + '</strong>'));

    Swal.fire({
      title: 'Lote #' + idLote,
      width: 900,
      html: `
        <div style="text-align:left;font-size:13px;margin-bottom:10px;color:#64748b;line-height:1.6;background:#f8fafc;padding:10px;border-radius:8px;border:1px solid #e2e8f0;">
          <div class="d-flex justify-content-between align-items-center mb-1">
            <div>${lote.pc_id ? ('PC: <strong style="color:#1e293b;"><i class="fas fa-desktop mr-1 text-secondary"></i>' + esc(lote.pc_id) + '</strong> &nbsp;·&nbsp; ') : ''}Fuente: <strong style="color:#1e293b;">${resolverFuenteLabelModal(lote.fuente_sistema, lote.pc_id)}</strong></div>
            <div>${estadoModalHtml}</div>
          </div>
          <div>${fechaModal}</div>
          ${(lote.tipo_entidad === 'cliente' || lote.idCliente > 0) ? ('<div>Devolución Sucursal/Cliente: <strong style="color:#dc2626;"><i class="fas fa-undo mr-1"></i>' + esc(lote.nombreCliente || ('Cliente #' + lote.idCliente)) + '</strong></div>') : (lote.nombreProveedor ? ('<div>Proveedor: <strong style="color:#1e293b;">' + esc(lote.nombreProveedor) + '</strong></div>') : '')}
          ${lote.nombreUbicacion ? ('<div>Depósito: <strong style="color:#1e293b;">' + esc(lote.nombreUbicacion) + '</strong></div>') : ''}
          ${lote.observacion ? ('<div style="margin-top:2px;">Obs/Remito: <strong style="color:#1e293b;">' + esc(lote.observacion) + '</strong></div>') : ''}
        </div>
        <div class="table-responsive">
          <table class="table table-sm table-bordered mb-0">
            <thead>
              <tr>
                <th>Código</th>
                <th>Artículo</th>
                <th class="text-right">Balanza</th>
                <th class="text-right">Kg Stock</th>
                <th class="text-right">Kg Pago (Remito)</th>
                <th class="text-right">Costo u.</th>
                <th class="text-right">Dif.</th>
              </tr>
            </thead>
            <tbody>${rows}</tbody>
          </table>
        </div>
      `,
      showCancelButton: true,
      cancelButtonText: '<i class="fas fa-edit mr-1"></i> Mandar a corregir al Cajero',
      cancelButtonColor: '#d97706',
      confirmButtonText: 'Cerrar'
    }).then(function(result) {
      if (result.dismiss === Swal.DismissReason.cancel) {
        window.location.href = 'cajero?sec=ingresos&lote=' + idLote + '&modo=editar';
      }
    });
  } catch (e) {
    Swal.fire({ icon: 'error', title: 'Error al cargar detalle', text: String(e && e.message ? e.message : e) });
  }
}

// ─── EDITOR DE LOTES ADMIN ──────────────────────────────────────────────────
let _edItems = [];
let _edProdSeleccionado = null;

function _edRecalcularTotales() {
  let totBalanza = 0;
  let totStock = 0;
  let totCosto = 0;

  _edItems.forEach(function(item, idx) {
    const rowEl = document.querySelector(`#tablaEdItems tr[data-idx="${idx}"]`);
    if (!rowEl) return;
    const isAnulado = item.anulado === 1;
    const inpBal = rowEl.querySelector('.ed-item-balanza');
    const inpStock = rowEl.querySelector('.ed-item-stock');
    const inpPrecio = rowEl.querySelector('.ed-item-costo');
    const subEl = rowEl.querySelector('.ed-item-subtotal');

    const bal = parseFloat(inpBal ? String(inpBal.value).replace(',', '.') : item.cantidad) || 0;
    const stock = parseFloat(inpStock ? String(inpStock.value).replace(',', '.') : (item.cantidadCorreccion != null ? item.cantidadCorreccion : item.cantidad)) || 0;
    const precio = parseFloat(inpPrecio ? String(inpPrecio.value).replace(',', '.') : item.precioCosto) || 0;
    const sub = stock * precio;

    item.cantidad = bal;
    item.cantidadCorreccion = stock;
    item.precioCosto = precio;

    if (subEl) {
      subEl.textContent = '$ ' + sub.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    if (!isAnulado) {
      totBalanza += bal;
      totStock += stock;
      totCosto += sub;
    }
  });

  const elTotBal = document.getElementById('edTotalBalanza');
  const elTotStk = document.getElementById('edTotalStock');
  const elTotCos = document.getElementById('edTotalCosto');
  if (elTotBal) elTotBal.textContent = totBalanza.toLocaleString('es-AR', { minimumFractionDigits: 3, maximumFractionDigits: 3 }) + ' kg';
  if (elTotStk) elTotStk.textContent = totStock.toLocaleString('es-AR', { minimumFractionDigits: 3, maximumFractionDigits: 3 }) + ' kg';
  if (elTotCos) elTotCos.textContent = '$ ' + totCosto.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function _edRenderItems() {
  const tbody = document.getElementById('edItemsTbody');
  if (!tbody) return;
  if (!_edItems.length) {
    tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">No hay artículos en este lote.</td></tr>';
    _edRecalcularTotales();
    return;
  }

  tbody.innerHTML = _edItems.map(function(item, idx) {
    const isAnulado = item.anulado === 1;
    const bal = parseFloat(item.cantidad || 0) || 0;
    const stock = parseFloat(item.cantidadCorreccion != null && item.cantidadCorreccion !== '' ? item.cantidadCorreccion : item.cantidad) || 0;
    const precio = parseFloat(item.precioCosto || 0) || 0;
    const sub = stock * precio;
    const subFmt = '$ ' + sub.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const esMan = parseInt(item.es_manual || (item.origen_peso === 'manual' ? 1 : 0), 10) === 1;
    const badgeModo = esMan
      ? ' <span class="badge" style="font-size:9px;background:#fef3c7;color:#b45309;border:1px solid #fde68a;">⌨️ Manual</span>'
      : ' <span class="badge" style="font-size:9px;background:#dcfce7;color:#15803d;border:1px solid #bbf7d0;">⚖️ Balanza</span>';

    return `<tr data-idx="${idx}" class="${isAnulado ? 'table-danger' : ''}" style="${isAnulado ? 'text-decoration:line-through;opacity:0.6;' : ''}">
      <td>
        <input type="text" class="form-control form-control-sm ed-item-nombre" value="${esc(item.nombreProducto || 'Artículo')}" ${isAnulado ? 'disabled' : ''} oninput="_edItems[${idx}].nombreProducto=this.value">
        <div class="d-flex align-items-center justify-content-between mt-1">
          <small class="text-muted">${esc(item.codigoProducto || '')}</small>
          ${badgeModo}
        </div>
      </td>
      <td>
        <input type="number" step="0.001" min="0" class="form-control form-control-sm text-right ed-item-balanza" value="${bal}" ${isAnulado ? 'disabled' : ''} oninput="_edRecalcularTotales()">
      </td>
      <td>
        <input type="number" step="0.001" min="0" class="form-control form-control-sm text-right ed-item-stock font-weight-bold text-primary" value="${stock}" ${isAnulado ? 'disabled' : ''} oninput="_edRecalcularTotales()">
      </td>
      <td>
        <input type="number" step="0.01" min="0" class="form-control form-control-sm text-right ed-item-costo text-success font-weight-bold" value="${precio.toFixed(2)}" ${isAnulado ? 'disabled' : ''} oninput="_edRecalcularTotales()">
      </td>
      <td class="text-right font-weight-bold ed-item-subtotal align-middle">
        ${subFmt}
      </td>
      <td class="text-center align-middle">
        ${isAnulado ? `
          <button type="button" class="btn btn-xs btn-outline-secondary" onclick="_edRestaurarItem(${idx})" title="Restaurar ítem"><i class="fas fa-undo"></i></button>
        ` : `
          <button type="button" class="btn btn-xs btn-outline-danger" onclick="_edEliminarItem(${idx})" title="Eliminar ítem"><i class="fas fa-trash"></i></button>
        `}
      </td>
    </tr>`;
  }).join('');

  _edRecalcularTotales();
}

function _edEliminarItem(idx) {
  if (_edItems[idx]) {
    _edItems[idx].anulado = 1;
    _edRenderItems();
  }
}

function _edRestaurarItem(idx) {
  if (_edItems[idx]) {
    _edItems[idx].anulado = 0;
    _edRenderItems();
  }
}

async function abrirModalEditarLoteAdmin(idLote) {
  if (!idLote) return;
  try {
    Swal.fire({ title: 'Cargando lote...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
    let url = LOTES_API + '?action=ingreso_lote_detalle&idLote=' + encodeURIComponent(idLote);
    const res = await fetch(url, { credentials: 'same-origin', cache: 'no-store' });
    const json = await res.json();
    Swal.close();

    if (!json || !json.success || !json.data) {
      Swal.fire({ icon: 'error', title: 'No se pudo cargar el lote' });
      return;
    }

    const lote = json.data.lote || {};
    const items = Array.isArray(json.data.items) ? json.data.items : [];

    document.getElementById('edIdLote').value = idLote;
    document.getElementById('edLoteNumero').textContent = '#' + idLote;
    document.getElementById('edLoteProveedor').value = parseInt(lote.idProveedor || 0, 10) || 0;
    document.getElementById('edLoteUbicacion').value = parseInt(lote.idUbicacion || 0, 10) || 0;
    document.getElementById('edLoteObservacion').value = lote.observacion || '';

    // Resetear fila de nuevo producto
    document.getElementById('edNuevoProdBuscar').value = '';
    document.getElementById('edNuevoKgBalanza').value = '';
    document.getElementById('edNuevoKgStock').value = '';
    document.getElementById('edNuevoPrecioCosto').value = '';
    _edProdSeleccionado = null;

    _edItems = items.map(function(it) {
      const orig = parseFloat(it.cantidadBalanza != null ? it.cantidadBalanza : (it.cantidad || 0)) || 0;
      const stock = parseFloat(it.cantidadCorreccion != null && it.cantidadCorreccion !== '' ? it.cantidadCorreccion : (it.cantidadStock != null ? it.cantidadStock : orig)) || 0;
      const precio = parseFloat(it.precioCostoResuelto != null ? it.precioCostoResuelto : (it.precioCosto || 0)) || 0;
      return {
        idItem: parseInt(it.idItem || 0, 10) || 0,
        idProducto: parseInt(it.idProducto || 0, 10) || 0,
        nombreProducto: it.nombreProducto || 'Artículo',
        codigoProducto: it.codigoProducto || '',
        cantidad: orig,
        cantidadCorreccion: stock,
        precioCosto: precio,
        anulado: parseInt(it.anulado || 0, 10) || 0,
        es_manual: parseInt(it.es_manual || (it.origen_peso === 'manual' ? 1 : 0), 10) || 0,
        origen_peso: it.origen_peso || 'balanza'
      };
    });

    _edRenderItems();
    $('#modalEditarLoteAdmin').modal('show');
  } catch (e) {
    Swal.fire({ icon: 'error', title: 'Error al abrir editor', text: String(e && e.message ? e.message : e) });
  }
}

function _edAgregarItemFila() {
  const nombre = (_edProdSeleccionado?.nombre || document.getElementById('edNuevoProdBuscar').value).trim();
  const idProducto = _edProdSeleccionado?.idProducto || 0;
  const codigoProducto = _edProdSeleccionado?.codigo || '';
  const kgBal = parseFloat(document.getElementById('edNuevoKgBalanza').value) || 0;
  let kgStock = parseFloat(document.getElementById('edNuevoKgStock').value) || 0;
  if (kgStock <= 0 && kgBal > 0) kgStock = kgBal;
  const precio = parseFloat(document.getElementById('edNuevoPrecioCosto').value) || (_edProdSeleccionado?.precioCosto || 0);

  if (!nombre) {
    Swal.fire({ icon: 'warning', title: 'Buscá o escribí un artículo', timer: 1400, showConfirmButton: false });
    return;
  }
  if (kgBal <= 0 && kgStock <= 0) {
    Swal.fire({ icon: 'warning', title: 'Ingresá un peso/cantidad mayor a 0', timer: 1400, showConfirmButton: false });
    return;
  }

  _edItems.push({
    idItem: 0,
    idProducto: idProducto,
    nombreProducto: nombre,
    codigoProducto: codigoProducto,
    cantidad: kgBal > 0 ? kgBal : kgStock,
    cantidadCorreccion: kgStock > 0 ? kgStock : kgBal,
    precioCosto: precio,
    anulado: 0,
    es_manual: 1,
    origen_peso: 'manual'
  });

  document.getElementById('edNuevoProdBuscar').value = '';
  document.getElementById('edNuevoKgBalanza').value = '';
  document.getElementById('edNuevoKgStock').value = '';
  document.getElementById('edNuevoPrecioCosto').value = '';
  _edProdSeleccionado = null;

  _edRenderItems();
}

async function guardarEdicionLoteAdmin() {
  const idLote = parseInt(document.getElementById('edIdLote').value || 0, 10) || 0;
  if (!idLote) return;

  _edRecalcularTotales();

  const idProveedor = parseInt(document.getElementById('edLoteProveedor').value || 0, 10) || 0;
  const idUbicacion = parseInt(document.getElementById('edLoteUbicacion').value || 0, 10) || 0;
  const observacion = document.getElementById('edLoteObservacion').value.trim();

  const itemsPayload = _edItems.map(function(it) {
    return {
      idItem: it.idItem || 0,
      idProducto: it.idProducto || 0,
      nombreProducto: it.nombreProducto || '',
      codigoProducto: it.codigoProducto || '',
      cantidad: parseFloat(it.cantidad || 0) || 0,
      cantidadCorreccion: parseFloat(it.cantidadCorreccion != null ? it.cantidadCorreccion : it.cantidad) || 0,
      precioCosto: parseFloat(it.precioCosto || 0) || 0,
      anulado: it.anulado ? 1 : 0,
      es_manual: parseInt(it.es_manual || (it.origen_peso === 'manual' ? 1 : 0), 10) || 0,
      origen_peso: it.origen_peso || (it.es_manual ? 'manual' : 'balanza')
    };
  });

  const confirm = await Swal.fire({
    title: '¿Guardar cambios del Lote #' + idLote + '?',
    text: 'Se actualizarán los costos, cantidades y se ajustará la cuenta corriente del proveedor si corresponde.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Sí, guardar',
    cancelButtonText: 'Cancelar'
  });

  if (!confirm.isConfirmed) return;

  try {
    const btn = document.getElementById('btnGuardarEdLote');
    if (btn) btn.disabled = true;

    const res = await fetch(LOTES_API + '?action=ingreso_lote_editar_admin', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({
        idLote: idLote,
        idProveedor: idProveedor,
        idUbicacion: idUbicacion,
        observacion: observacion,
        items: itemsPayload
      })
    });

    const json = await res.json();
    if (btn) btn.disabled = false;

    if (json && json.success) {
      $('#modalEditarLoteAdmin').modal('hide');
      await Swal.fire({
        icon: 'success',
        title: 'Lote actualizado',
        text: json.data?.mensaje || 'El lote fue actualizado exitosamente.',
        timer: 1600,
        showConfirmButton: false
      });
      window.location.reload();
    } else {
      Swal.fire({
        icon: 'error',
        title: 'Error al guardar',
        text: json?.error || json?.data?.mensaje || 'No se pudieron guardar los cambios.'
      });
    }
  } catch (e) {
    const btn = document.getElementById('btnGuardarEdLote');
    if (btn) btn.disabled = false;
    Swal.fire({ icon: 'error', title: 'Error de comunicación', text: String(e && e.message ? e.message : e) });
  }
}

$(function () {
  if ($('#tablaLotesProc tbody tr').length && !$('#tablaLotesProc tbody td[colspan]').length) {
    $('#tablaLotesProc').DataTable({
      order: [[0, 'desc']],
      pageLength: 25,
      language: { url: 'plugins/datatables-i18n/es-AR.json' },
      columnDefs: [
        { targets: [0, 1, 6, 7, 8, 9], type: 'num' },
        { targets: [11], orderable: false, searchable: false }
      ]
    });
  }

  // Buscador de productos para agregar en modal admin
  let _edSearchTimer = null;
  $('#edNuevoProdBuscar').on('input', function() {
    clearTimeout(_edSearchTimer);
    const q = $(this).val().trim();
    const dd = $('#edNuevoProdDropdown');
    if (q.length < 2) {
      dd.hide().empty();
      return;
    }
    _edSearchTimer = setTimeout(async function() {
      try {
        const res = await fetch(LOTES_API + '?action=buscar_productos&query=' + encodeURIComponent(q) + '&limit=15');
        const json = await res.json();
        const prods = json?.data?.productos || [];
        if (!prods.length) {
          dd.html('<div class="p-2 text-muted text-center" style="font-size:12px;">Sin coincidencias</div>').show();
          return;
        }
        dd.html(prods.map(p => {
          const cost = parseFloat(p.precioCosto || p.precioMayorista || 0) || 0;
          return `<div class="p-2 border-bottom ed-dd-item" style="cursor:pointer;font-size:13px;" data-id="${p.idProducto}" data-nombre="${esc(p.nombre)}" data-codigo="${esc(p.codigo||p.codProd||'')}" data-costo="${cost}">
            <strong>${esc(p.nombre)}</strong> <span class="badge badge-light border">${esc(p.codigo||p.codProd||'')}</span>
            <span class="text-success float-right font-weight-bold">$ ${cost.toFixed(2)}</span>
          </div>`;
        }).join('')).show();
      } catch (e) {
        dd.hide();
      }
    }, 220);
  });

  $(document).on('click', '.ed-dd-item', function() {
    const idP = parseInt($(this).data('id'), 10) || 0;
    const nom = $(this).data('nombre');
    const cod = $(this).data('codigo');
    const cost = parseFloat($(this).data('costo')) || 0;

    _edProdSeleccionado = { idProducto: idP, nombre: nom, codigo: cod, precioCosto: cost };
    $('#edNuevoProdBuscar').val(nom);
    if (cost > 0) $('#edNuevoPrecioCosto').val(cost.toFixed(2));
    $('#edNuevoProdDropdown').hide();
    $('#edNuevoKgBalanza').focus();
  });

  // Actualizar costos de los ítems al cambiar de proveedor en el modal de edición admin
  $('#edLoteProveedor').on('change', async function() {
    const idProv = parseInt($(this).val() || 0, 10) || 0;
    const idLote = parseInt($('#edIdLote').val() || 0, 10) || 0;
    if (!idLote || !idProv) return;
    try {
      const res = await fetch(LOTES_API + '?action=ingreso_lote_detalle&idLote=' + encodeURIComponent(idLote) + '&idProveedor=' + encodeURIComponent(idProv), { credentials: 'same-origin', cache: 'no-store' });
      const json = await res.json();
      if (json && json.success && json.data && Array.isArray(json.data.items)) {
        const mapPrecios = {};
        json.data.items.forEach(function(it) {
          const idIt = parseInt(it.idItem || 0, 10);
          const precio = parseFloat(it.precioCostoResuelto != null ? it.precioCostoResuelto : (it.precioCosto || 0)) || 0;
          if (idIt > 0) mapPrecios[idIt] = precio;
        });
        _edItems.forEach(function(it) {
          if (it.idItem && mapPrecios[it.idItem] !== undefined && mapPrecios[it.idItem] > 0) {
            it.precioCosto = mapPrecios[it.idItem];
          }
        });
        _edRenderItems();
      }
    } catch(e) {
      console.error('Error al actualizar precios de proveedor:', e);
    }
  });

  // Auto-abrir modal de edición si viene por URL (?idLote=... o ?editar=...)
  const urlParams = new URLSearchParams(window.location.search);
  const loteUrl = parseInt(urlParams.get('idLote') || urlParams.get('editar') || 0, 10);
  if (loteUrl > 0 && ES_ADMIN) {
    setTimeout(function() {
      abrirModalEditarLoteAdmin(loteUrl);
    }, 300);
  }
});
</script>
