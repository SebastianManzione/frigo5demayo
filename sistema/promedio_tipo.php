<?php include('includes.php');

// ── Cargar productos activos para el selector ─────────────────────────────
$productos = consultar([], "SELECT idProducto, nombre, stock, precio, precioMayorista FROM productos WHERE activo=1 ORDER BY nombre ASC");
$productos = is_array($productos) ? $productos : [];

// ── Determinar modo: editar tipo existente o crear nuevo ──────────────────
$idTipoPromedio = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$tipoActual = null;
$itemsActuales = [];

if ($idTipoPromedio > 0) {
    $r = consultar(['id' => $idTipoPromedio], "SELECT * FROM tipo_promedio WHERE idTipoPromedio=:id");
    $tipoActual = ($r && isset($r[0])) ? $r[0] : null;
    if ($tipoActual) {
        $itemsActuales = consultar(['id' => $idTipoPromedio],
            "SELECT ptp.idPTP, ptp.idProducto, ptp.porcentajeMedia, ptp.precioMinorista, ptp.precioMayorista,
                    p.nombre AS nombreProducto, p.stock AS stockActual, p.precio AS precioActualProd, p.precioMayorista AS precioActualMay
             FROM producto_tipo_promedio ptp
             JOIN productos p ON p.idProducto = ptp.idProducto
             WHERE ptp.idTipoPromedio = :id
             ORDER BY p.nombre ASC");
        $itemsActuales = is_array($itemsActuales) ? $itemsActuales : [];
    }
}

$modoEdicion = ($tipoActual !== null);
$titulo = $modoEdicion ? 'Editar: ' . htmlspecialchars($tipoActual['nombre']) : 'Nuevo Tipo de Promedio';

// ── Manejo del formulario ─────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nombre_tipo'])) {
    $nombre       = trim($_POST['nombre_tipo']);
    $idProdOrigen = isset($_POST['idProductoOrigen']) && (int)$_POST['idProductoOrigen'] > 0 ? (int)$_POST['idProductoOrigen'] : null;
    $idsPost      = isset($_POST['idProducto'])    ? (array)$_POST['idProducto']    : [];
    $porcsPost    = isset($_POST['porcentaje'])    ? (array)$_POST['porcentaje']    : [];
    $pminPost     = isset($_POST['precioMin'])     ? (array)$_POST['precioMin']     : [];
    $pmayPost     = isset($_POST['precioMay'])     ? (array)$_POST['precioMay']     : [];

    $errores = [];
    if ($nombre === '') $errores[] = 'El nombre del tipo es obligatorio.';

    // Filtrar y validar filas de productos válidos
    $filasValidas = [];
    $idsValidos = [];
    foreach ($idsPost as $idx => $idProd) {
        $idProd = (int)$idProd;
        if ($idProd <= 0) continue; // Ignorar filas vacías sin producto seleccionado

        if (in_array($idProd, $idsValidos, true)) {
            $errores[] = 'Hay productos duplicados en la lista de cortes.';
            break;
        }
        $idsValidos[] = $idProd;

        $porc = isset($porcsPost[$idx]) ? (float)$porcsPost[$idx] : 0.0;
        $pm   = isset($pminPost[$idx])  ? (float)$pminPost[$idx]  : 0.0;
        $pM   = isset($pmayPost[$idx])  ? (float)$pmayPost[$idx]  : 0.0;

        $filasValidas[] = [
            'idProducto' => $idProd,
            'porcentaje' => $porc,
            'precioMin'  => $pm,
            'precioMay'  => $pM,
        ];
    }

    if (count($filasValidas) === 0 && empty($errores)) {
        $errores[] = 'Debe seleccionar al menos un producto para la plantilla.';
    }

    if (empty($errores)) {
        try {
            // Crear o actualizar tipo_promedio
            if ($modoEdicion) {
                consultar(['nombre' => $nombre, 'idOrigen' => $idProdOrigen, 'id' => $idTipoPromedio],
                    "UPDATE tipo_promedio SET nombre=:nombre, idProductoOrigen=:idOrigen WHERE idTipoPromedio=:id");
            } else {
                consultar(['nombre' => $nombre, 'idOrigen' => $idProdOrigen],
                    "INSERT INTO tipo_promedio (nombre, idProductoOrigen, activo) VALUES (:nombre, :idOrigen, 1)");
                $res = consultar([], "SELECT LAST_INSERT_ID() AS id");
                $idTipoPromedio = (int)($res[0]['id'] ?? 0);
            }

            if ($idTipoPromedio > 0) {
                // Sincronizar productos: obtener existentes
                $idsPtpExistentes = [];
                $existing = consultar(['tipo' => $idTipoPromedio],
                    "SELECT idPTP, idProducto FROM producto_tipo_promedio WHERE idTipoPromedio=:tipo");
                if (is_array($existing)) {
                    foreach ($existing as $e) { $idsPtpExistentes[(int)$e['idProducto']] = (int)$e['idPTP']; }
                }

                $idsEnviados = $idsValidos;

                // Borrar los que se quitaron
                foreach ($idsPtpExistentes as $idProdExistente => $idPTP) {
                    if (!in_array($idProdExistente, $idsEnviados, true)) {
                        consultar(['id' => $idPTP], "DELETE FROM producto_tipo_promedio WHERE idPTP=:id");
                    }
                }

                // Insertar o actualizar los enviados
                foreach ($filasValidas as $f) {
                    $idProd = $f['idProducto'];
                    $porc   = $f['porcentaje'];
                    $pm     = $f['precioMin'];
                    $pM     = $f['precioMay'];

                    if (isset($idsPtpExistentes[$idProd])) {
                        consultar(['pm' => $pm, 'pM' => $pM, 'prc' => $porc, 'id' => $idsPtpExistentes[$idProd]],
                            "UPDATE producto_tipo_promedio SET porcentajeMedia=:prc, precioMinorista=:pm, precioMayorista=:pM WHERE idPTP=:id");
                    } else {
                        consultar(['idProducto' => $idProd, 'idTipo' => $idTipoPromedio, 'prc' => $porc, 'pm' => $pm, 'pM' => $pM],
                            "INSERT INTO producto_tipo_promedio (idProducto, idTipoPromedio, porcentajeMedia, precioMinorista, precioMayorista)
                             VALUES (:idProducto, :idTipo, :prc, :pm, :pM)");
                    }
                }

                alertarNew('Guardado', ($modoEdicion ? 'Tipo de promedio actualizado correctamente.' : 'Tipo de promedio creado correctamente.'), 'success');
                redireccionarLento2("promedio.php?tipo={$idTipoPromedio}");
                exit;
            } else {
                alertarNew('Error', 'No se pudo obtener el identificador del tipo de promedio.', 'danger');
            }
        } catch (Exception $ex) {
            alertarNew('Error al guardar', $ex->getMessage(), 'danger');
        }
    } else {
        foreach ($errores as $e) alertarNew('Error', $e, 'danger');
    }
}
?>
<link rel="stylesheet" href="plugins/select2/css/select2.min.css">
<link rel="stylesheet" href="plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css">
<style>
  .select2-container--bootstrap4 .select2-selection--single {
    height: 32px !important;
    font-size: .875rem !important;
    padding: .2rem .5rem !important;
    border-color: #cbd5e1 !important;
    border-radius: 4px !important;
  }
  .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered {
    line-height: 28px !important;
    font-weight: 600 !important;
    color: #1e293b !important;
  }
  .card-header-styled {
    background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
    color: #fff;
  }
  .kpi-box {
    border-radius: 8px;
    transition: all 0.2s ease;
  }
  .kpi-box:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(0,0,0,0.06);
  }
  
  /* ── Tabla de Cortes Compacta y Legible ── */
  .tabla-cortes-container {
    max-width: 1360px;
    margin: 0 auto;
  }
  #tablaProductos {
    table-layout: fixed;
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
  }
  #tablaProductos thead th {
    position: sticky;
    top: 0;
    z-index: 2;
    background: #1e293b;
    color: #f8fafc;
    font-size: 0.82rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: .45rem .5rem;
    border-bottom: 2px solid #0f172a;
  }
  #tablaProductos tbody tr.fila-corte-tr {
    transition: background-color 0.15s ease, border-left-color 0.15s ease;
    border-left: 3px solid transparent;
  }
  #tablaProductos tbody tr.fila-corte-tr:nth-child(even) {
    background-color: #f8fafc;
  }
  #tablaProductos tbody tr.fila-corte-tr:hover {
    background-color: #eff6ff !important;
    border-left: 3px solid #2563eb !important;
  }
  #tablaProductos td {
    padding: .35rem .45rem;
    vertical-align: middle;
    border-top: 1px solid #e2e8f0;
  }
  .col-td-kg {
    background-color: rgba(37, 99, 235, 0.025);
  }
  .col-td-porc {
    background-color: rgba(16, 185, 129, 0.025);
  }
  .table-input-compact {
    height: 32px !important;
    padding: .2rem .45rem !important;
    font-size: .875rem !important;
    border-color: #cbd5e1 !important;
    border-radius: 4px !important;
    font-variant-numeric: tabular-nums;
  }
  .table-input-compact:focus {
    border-color: #3b82f6 !important;
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15) !important;
  }
  .row-num-badge {
    display: inline-block;
    width: 22px;
    height: 22px;
    line-height: 22px;
    text-align: center;
    border-radius: 50%;
    background: #e2e8f0;
    color: #475569;
    font-size: 0.72rem;
    font-weight: 700;
  }
</style>

<div class="content-wrapper">
  <!-- Content Header -->
  <div class="content-header pb-1">
    <div class="container-fluid">
      <div class="row mb-2 align-items-center">
        <div class="col-sm-6 d-flex align-items-center flex-wrap">
          <h1 class="m-0 mr-3 font-weight-bold text-dark"><i class="fas fa-sliders-h text-primary mr-2"></i><?=$titulo?></h1>
          <span class="badge badge-<?=$modoEdicion?'primary':'success'?> p-2 shadow-sm">
            <i class="fas fa-<?=$modoEdicion?'pencil-alt':'plus'?> mr-1"></i><?=$modoEdicion?'Modo Edición':'Nuevo Registro'?>
          </span>
        </div>
        <div class="col-sm-6">
          <div class="float-sm-right d-flex align-items-center">
            <?php if ($modoEdicion): ?>
              <a href="promedio.php?tipo=<?=(int)$idTipoPromedio?>" class="btn btn-sm btn-outline-primary mr-1" title="Abrir calculadora con este tipo">
                <i class="fas fa-calculator mr-1"></i>Abrir desposte
              </a>
            <?php endif; ?>
            <a href="promedio.php" class="btn btn-sm btn-outline-secondary">
              <i class="fas fa-arrow-left mr-1"></i>Volver a tipos
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Main content -->
  <section class="content">
    <div class="container-fluid">
      <form method="post" id="formTipo" novalidate>
        
        <!-- Ficha de Datos Generales -->
        <div class="card shadow-sm border-top border-primary mb-3">
          <div class="card-body py-3">
            <div class="row align-items-center">
              <div class="col-md-5 mb-2 mb-md-0">
                <label class="font-weight-bold text-dark small mb-1">
                  <i class="fas fa-tag text-primary mr-1"></i>Nombre del Tipo de Promedio / Despiece <span class="text-danger">*</span>
                </label>
                <input type="text" name="nombre_tipo" class="form-control form-control-sm font-weight-bold"
                  value="<?=$modoEdicion ? htmlspecialchars($tipoActual['nombre']) : ''?>"
                  placeholder="Ej: Deposte Parrillero / Media Res Novillo" required>
                <small class="text-muted">Nombre descriptivo para identificar esta plantilla de cortes.</small>
              </div>

              <div class="col-md-5 mb-2 mb-md-0">
                <label class="font-weight-bold text-dark small mb-1">
                  <i class="fas fa-cut text-warning mr-1"></i>Materia Prima / Producto de Origen Asociado
                </label>
                <select name="idProductoOrigen" id="selectProdOrigen" class="form-control form-control-sm select2">
                  <option value="">-- Ninguno (elegir al momento de depostar) --</option>
                  <?php foreach ($productos as $p): ?>
                  <option value="<?=(int)$p['idProducto']?>"
                    <?=($modoEdicion && isset($tipoActual['idProductoOrigen']) && (int)$tipoActual['idProductoOrigen']===(int)$p['idProducto'] ? 'selected' : '')?>
                  >
                    <?=htmlspecialchars($p['nombre'])?> (Stock: <?=number_format((float)$p['stock'], 2, ',', '.')?> kg)
                  </option>
                  <?php endforeach; ?>
                </select>
                <small class="text-muted">Pieza base que se descontará de stock en cada desposte.</small>
              </div>

              <div class="col-md-2 text-md-right pt-md-3">
                <button type="submit" class="btn btn-primary btn-sm btn-block shadow-sm font-weight-bold">
                  <i class="fas fa-save mr-1"></i>Guardar Tipo
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Panel de Parámetros y Modo de Carga -->
        <div class="card shadow-sm border mb-3">
          <div class="card-header bg-light py-2">
            <div class="row align-items-center">
              <div class="col-md-5 mb-2 mb-md-0">
                <span class="font-weight-bold text-dark small d-block mb-1">
                  <i class="fas fa-toggle-on text-primary mr-1"></i>Modo de Trabajo y Entrada de Datos:
                </span>
                <div class="btn-group btn-group-toggle w-100" data-toggle="buttons">
                  <label class="btn btn-outline-primary active btn-sm font-weight-bold" id="lblModoKg">
                    <input type="radio" name="modo_carga_opt" id="modoKg" value="kg" checked autocomplete="off">
                    <i class="fas fa-weight-hanging mr-1"></i> Por Peso Real (Kg)
                  </label>
                  <label class="btn btn-outline-primary btn-sm font-weight-bold" id="lblModoPorc">
                    <input type="radio" name="modo_carga_opt" id="modoPorc" value="porc" autocomplete="off">
                    <i class="fas fa-percentage mr-1"></i> Por Porcentaje (%)
                  </label>
                </div>
              </div>

              <div class="col-md-4 mb-2 mb-md-0">
                <label class="font-weight-bold text-dark small mb-1" for="pesoTotalBase">
                  <i class="fas fa-balance-scale text-secondary mr-1"></i>Peso Total de Referencia:
                </label>
                <div class="input-group input-group-sm">
                  <input type="number" id="pesoTotalBase" class="form-control font-weight-bold text-right text-primary" step="0.01" min="0.001" value="100.00">
                  <div class="input-group-append"><span class="input-group-text font-weight-bold bg-white">kg</span></div>
                </div>
                <div class="custom-control custom-checkbox mt-1">
                  <input type="checkbox" class="custom-control-input" id="chkAutoPesoTotal" checked>
                  <label class="custom-control-label small cursor-pointer" for="chkAutoPesoTotal">
                    Suma automática de los cortes ingresados
                  </label>
                </div>
              </div>

              <div class="col-md-3 text-md-right">
                <label class="font-weight-bold text-dark small mb-1 d-block">Acciones de Plantilla:</label>
                <button type="button" id="btnAjustar100" class="btn btn-outline-success btn-sm btn-block shadow-sm font-weight-bold" title="Ajusta proporcionalmente los porcentajes para que sumen exactamente 100%">
                  <i class="fas fa-check-double mr-1"></i>Ajustar a 100%
                </button>
              </div>
            </div>
          </div>

          <!-- Barra de Rendimiento y Balance en Vivo -->
          <div class="card-body py-2 bg-white border-top">
            <div class="d-flex justify-content-between align-items-center mb-1">
              <span class="small font-weight-bold text-dark" id="txtBalanceDetalle">
                <i class="fas fa-chart-pie text-info mr-1"></i>Rendimiento acumulado de la plantilla:
              </span>
              <span id="badgePorc" class="badge badge-success font-weight-bold px-2 py-1" style="font-size:0.85rem">100.00%</span>
            </div>
            <div class="progress" style="height: 10px; border-radius: 5px;">
              <div id="progressBarRendimiento" class="progress-bar bg-success progress-bar-striped progress-bar-animated" role="progressbar" style="width: 100%"></div>
            </div>
          </div>
        </div>

        <!-- 4 Tarjetas KPI Resumen -->
        <div class="row mb-3">
          <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="card shadow-sm bg-white border-left border-dark kpi-box h-100 mb-0">
              <div class="card-body py-2 px-3">
                <span class="text-uppercase text-muted font-weight-bold small">Cortes Asociados</span>
                <h4 class="font-weight-bold text-dark mb-0" id="kpiCantCortes"><?=count($itemsActuales)?></h4>
              </div>
            </div>
          </div>

          <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="card shadow-sm bg-white border-left border-primary kpi-box h-100 mb-0">
              <div class="card-body py-2 px-3">
                <span class="text-uppercase text-primary font-weight-bold small">Peso Total Despiece</span>
                <h4 class="font-weight-bold text-primary mb-0"><span id="kpiPesoTotal">100.00</span> <small>kg</small></h4>
              </div>
            </div>
          </div>

          <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="card shadow-sm bg-white border-left border-success kpi-box h-100 mb-0">
              <div class="card-body py-2 px-3">
                <span class="text-uppercase text-success font-weight-bold small">Rendimiento Total</span>
                <h4 class="font-weight-bold text-success mb-0" id="kpiPorcTotal">100.00%</h4>
              </div>
            </div>
          </div>

          <div class="col-6 col-md-3 mb-2 mb-md-0">
            <div class="card shadow-sm bg-white border-left border-warning kpi-box h-100 mb-0">
              <div class="card-body py-2 px-3">
                <span class="text-uppercase text-muted font-weight-bold small">Estado del Balance</span>
                <div id="kpiEstadoBalance" class="font-weight-bold text-success small mt-1">
                  <i class="fas fa-check-circle mr-1"></i>100% Equilibrado
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Tabla de Cortes / Productos -->
        <div class="card card-outline card-primary shadow-sm mb-3">
          <div class="card-header bg-white py-2 d-flex justify-content-between align-items-center flex-wrap">
            <div class="d-flex align-items-center mb-1 mb-md-0">
              <h5 class="card-title font-weight-bold text-dark mb-0 mr-3">
                <i class="fas fa-boxes text-primary mr-1"></i>Cortes y Precios de la Plantilla
              </h5>
              <input type="text" id="filtroTablaCortes" class="form-control form-control-sm d-inline-block" placeholder="Filtrar corte..." style="width:170px">
            </div>
            <div>
              <button type="button" id="btnAbrirModalMulti" class="btn btn-sm btn-outline-info mr-1 shadow-sm font-weight-bold" title="Seleccionar varios cortes del catálogo a la vez">
                <i class="fas fa-tasks mr-1"></i>Selección Múltiple
              </button>
              <button type="button" id="btnAgregarFila" class="btn btn-sm btn-success shadow-sm font-weight-bold">
                <i class="fas fa-plus mr-1"></i>Agregar Corte
              </button>
            </div>
          </div>

          <div class="card-body p-0">
            <div class="table-responsive" style="max-height: 560px; overflow-y: auto;">
              <table class="table table-sm table-bordered table-hover align-middle mb-0" id="tablaProductos">
                <thead class="thead-dark">
                  <tr>
                    <th style="width:44px" class="text-center">#</th>
                    <th style="width:36%">Producto / Corte (Buscador)</th>
                    <th style="width:14%" class="col-th-kg text-primary text-center"><i class="fas fa-weight-hanging mr-1"></i>Peso (Kg)</th>
                    <th style="width:14%" class="col-th-porc text-success text-center"><i class="fas fa-percentage mr-1"></i>% Media</th>
                    <th style="width:16%" class="text-center">Precio Minorista ($)</th>
                    <th style="width:16%" class="text-center">Precio Mayorista ($)</th>
                    <th style="width:44px" class="text-center"></th>
                  </tr>
                </thead>
                <tbody id="tbodyProductos">
                  <?php if (!empty($itemsActuales)): ?>
                    <?php foreach ($itemsActuales as $idx => $item): ?>
                    <tr class="fila-corte-tr">
                      <td class="text-center align-middle">
                        <span class="row-num-badge"><?=($idx+1)?></span>
                      </td>
                      <td>
                        <select name="idProducto[]" class="form-control form-control-sm select-prod select2-prod">
                          <option value="">-- buscar producto --</option>
                          <?php foreach ($productos as $p): ?>
                          <option value="<?=(int)$p['idProducto']?>"
                            <?=((int)$p['idProducto']===(int)$item['idProducto']?'selected':'')?>
                          >
                            <?=htmlspecialchars($p['nombre'])?> (Stock: <?=number_format((float)$p['stock'], 2, ',', '.')?> kg)
                          </option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                      <td class="col-td-kg">
                        <div class="input-group input-group-sm">
                          <input type="number" name="pesoKg[]" step="any" min="0" value="0"
                            class="form-control table-input-compact input-kg font-weight-bold text-right text-primary" placeholder="0.000">
                          <div class="input-group-append"><span class="input-group-text small px-1 bg-light">kg</span></div>
                        </div>
                      </td>
                      <td class="col-td-porc">
                        <div class="input-group input-group-sm">
                          <input type="number" name="porcentaje[]" step="any" min="0" max="100"
                            value="<?=(float)$item['porcentajeMedia']?>"
                            class="form-control table-input-compact input-porc font-weight-bold text-right text-success" placeholder="0.0000">
                          <div class="input-group-append"><span class="input-group-text small px-1 bg-light">%</span></div>
                        </div>
                      </td>
                      <td>
                        <div class="input-group input-group-sm">
                          <div class="input-group-prepend"><span class="input-group-text px-1">$</span></div>
                          <input type="number" name="precioMin[]" step="any" min="0"
                            value="<?=(float)$item['precioMinorista']?>"
                            class="form-control table-input-compact text-right font-weight-bold input-pmin">
                        </div>
                      </td>
                      <td>
                        <div class="input-group input-group-sm">
                          <div class="input-group-prepend"><span class="input-group-text px-1">$</span></div>
                          <input type="number" name="precioMay[]" step="any" min="0"
                            value="<?=(float)$item['precioMayorista']?>"
                            class="form-control table-input-compact text-right font-weight-bold input-pmay">
                        </div>
                      </td>
                      <td class="text-center align-middle">
                        <button type="button" class="btn btn-xs btn-outline-danger btn-quitar" title="Eliminar corte"><i class="fas fa-trash-alt"></i></button>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  <?php else: ?>
                    <!-- Fila inicial por defecto -->
                    <tr class="fila-corte-tr">
                      <td class="text-center align-middle">
                        <span class="row-num-badge">1</span>
                      </td>
                      <td>
                        <select name="idProducto[]" class="form-control form-control-sm select-prod select2-prod">
                          <option value="">-- buscar producto --</option>
                          <?php foreach ($productos as $p): ?>
                          <option value="<?=(int)$p['idProducto']?>">
                            <?=htmlspecialchars($p['nombre'])?> (Stock: <?=number_format((float)$p['stock'], 2, ',', '.')?> kg)
                          </option>
                          <?php endforeach; ?>
                        </select>
                      </td>
                      <td class="col-td-kg">
                        <div class="input-group input-group-sm">
                          <input type="number" name="pesoKg[]" step="any" min="0" value="0"
                            class="form-control table-input-compact input-kg font-weight-bold text-right text-primary" placeholder="0.000">
                          <div class="input-group-append"><span class="input-group-text small px-1 bg-light">kg</span></div>
                        </div>
                      </td>
                      <td class="col-td-porc">
                        <div class="input-group input-group-sm">
                          <input type="number" name="porcentaje[]" step="any" min="0" max="100" value="0"
                            class="form-control table-input-compact input-porc font-weight-bold text-right text-success" placeholder="0.0000">
                          <div class="input-group-append"><span class="input-group-text small px-1 bg-light">%</span></div>
                        </div>
                      </td>
                      <td>
                        <div class="input-group input-group-sm">
                          <div class="input-group-prepend"><span class="input-group-text px-1">$</span></div>
                          <input type="number" name="precioMin[]" step="any" min="0" value="0" class="form-control table-input-compact text-right font-weight-bold input-pmin">
                        </div>
                      </td>
                      <td>
                        <div class="input-group input-group-sm">
                          <div class="input-group-prepend"><span class="input-group-text px-1">$</span></div>
                          <input type="number" name="precioMay[]" step="any" min="0" value="0" class="form-control table-input-compact text-right font-weight-bold input-pmay">
                        </div>
                      </td>
                      <td class="text-center align-middle">
                        <button type="button" class="btn btn-xs btn-outline-danger btn-quitar" title="Eliminar corte"><i class="fas fa-trash-alt"></i></button>
                      </td>
                    </tr>
                  <?php endif; ?>
                </tbody>
                <tfoot>
                  <tr class="table-light font-weight-bold">
                    <td colspan="2" class="text-right align-middle">TOTALES ACUMULADOS:</td>
                    <td class="text-right align-middle text-primary">
                      <span id="sumaKg">0.000</span> <small>kg</small>
                    </td>
                    <td class="text-right align-middle text-success">
                      <span id="sumaPorc">0.0000%</span>
                    </td>
                    <td colspan="3" class="align-middle">
                      <span id="msgBalance" class="small text-muted"><i class="fas fa-info-circle mr-1"></i>Complete los pesos o porcentajes</span>
                    </td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>

          <div class="card-footer bg-white d-flex justify-content-between align-items-center py-2">
            <a href="promedio.php" class="btn btn-secondary shadow-sm">
              <i class="fas fa-times mr-1"></i>Cancelar
            </a>
            <button type="submit" class="btn btn-primary shadow-sm font-weight-bold px-4">
              <i class="fas fa-save mr-1"></i>Guardar Tipo de Promedio
            </button>
          </div>
        </div>

      </form>
    </div>
  </section>
</div>

<!-- Modal Selección Múltiple de Productos -->
<div class="modal fade" id="modalMultiProductos" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content shadow-lg">
      <div class="modal-header bg-info text-white">
        <h5 class="modal-title font-weight-bold"><i class="fas fa-tasks mr-2"></i>Agregar Varios Cortes a la Plantilla</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <input type="text" id="filtroMultiModal" class="form-control form-control-sm" placeholder="Buscar productos por nombre..." style="max-width:300px">
          <div>
            <button type="button" class="btn btn-xs btn-outline-secondary mr-1" id="btnSelectTodosMulti">Seleccionar visibles</button>
            <button type="button" class="btn btn-xs btn-outline-secondary" id="btnDeselectTodosMulti">Deseleccionar</button>
          </div>
        </div>
        <div class="table-responsive" style="max-height: 380px; overflow-y: auto;">
          <table class="table table-sm table-striped table-hover mb-0" id="tablaMultiModal">
            <thead class="thead-dark sticky-top">
              <tr>
                <th style="width:40px" class="text-center">#</th>
                <th>Producto / Corte</th>
                <th class="text-right">Precio Min. ($)</th>
                <th class="text-right">Precio May. ($)</th>
                <th class="text-right">Stock Actual</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($productos as $p): ?>
              <tr class="fila-multi-modal" data-nombre="<?=strtolower(htmlspecialchars($p['nombre']))?>">
                <td class="text-center align-middle">
                  <input type="checkbox" class="chk-multi-prod" 
                    value="<?=(int)$p['idProducto']?>" 
                    data-nombre="<?=htmlspecialchars($p['nombre'])?>"
                    data-pmin="<?=(float)$p['precio']?>"
                    data-pmay="<?=(float)$p['precioMayorista']?>"
                    data-stock="<?=(float)$p['stock']?>">
                </td>
                <td class="align-middle font-weight-bold"><?=htmlspecialchars($p['nombre'])?></td>
                <td class="text-right align-middle">$ <?=number_format((float)$p['precio'], 2, ',', '.')?></td>
                <td class="text-right align-middle">$ <?=number_format((float)$p['precioMayorista'], 2, ',', '.')?></td>
                <td class="text-right align-middle"><?=number_format((float)$p['stock'], 2, ',', '.')?> kg</td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer bg-light d-flex justify-content-between">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
        <button type="button" id="btnConfirmarMultiAdd" class="btn btn-info font-weight-bold shadow-sm">
          <i class="fas fa-plus-circle mr-1"></i>Agregar Cortes Seleccionados
        </button>
      </div>
    </div>
  </div>
</div>

<?php include('inc/footer.php'); ?>
<script src="plugins/select2/js/select2.full.min.js"></script>

<script>
var opcionesProductos = <?= json_encode(array_map(function($p){ 
    return [
        'id'    => (int)$p['idProducto'],
        'nombre'=> $p['nombre'],
        'pmin'  => (float)$p['precio'],
        'pmay'  => (float)$p['precioMayorista'],
        'stock' => (float)$p['stock']
    ]; 
}, $productos)) ?>;

function buildFilaHtml(idSel, pmin, pmay) {
    var opts = '<option value="">-- buscar producto --</option>';
    opcionesProductos.forEach(function(p) {
        var selected = (idSel && p.id === idSel) ? 'selected' : '';
        opts += '<option value="' + p.id + '" ' + selected + '>' + p.nombre.replace(/</g,'&lt;').replace(/>/g,'&gt;') + ' (Stock: ' + numFmt(p.stock, 2) + ' kg)</option>';
    });

    var valPmin = (pmin !== undefined) ? pmin : 0;
    var valPmay = (pmay !== undefined) ? pmay : 0;

    return '<tr class="fila-corte-tr">'
        + '<td class="text-center align-middle"><span class="row-num-badge"></span></td>'
        + '<td><select name="idProducto[]" class="form-control form-control-sm select-prod select2-prod">' + opts + '</select></td>'
        + '<td class="col-td-kg">'
        +   '<div class="input-group input-group-sm">'
        +     '<input type="number" name="pesoKg[]" step="any" min="0" value="0" class="form-control table-input-compact input-kg font-weight-bold text-right text-primary" placeholder="0.000">'
        +     '<div class="input-group-append"><span class="input-group-text small px-1 bg-light">kg</span></div>'
        +   '</div>'
        + '</td>'
        + '<td class="col-td-porc">'
        +   '<div class="input-group input-group-sm">'
        +     '<input type="number" name="porcentaje[]" step="any" min="0" max="100" value="0" class="form-control table-input-compact input-porc font-weight-bold text-right text-success" placeholder="0.0000">'
        +     '<div class="input-group-append"><span class="input-group-text small px-1 bg-light">%</span></div>'
        +   '</div>'
        + '</td>'
        + '<td>'
        +   '<div class="input-group input-group-sm">'
        +     '<div class="input-group-prepend"><span class="input-group-text px-1">$</span></div>'
        +     '<input type="number" name="precioMin[]" step="any" min="0" value="' + valPmin + '" class="form-control table-input-compact text-right font-weight-bold input-pmin">'
        +   '</div>'
        + '</td>'
        + '<td>'
        +   '<div class="input-group input-group-sm">'
        +     '<div class="input-group-prepend"><span class="input-group-text px-1">$</span></div>'
        +     '<input type="number" name="precioMay[]" step="any" min="0" value="' + valPmay + '" class="form-control table-input-compact text-right font-weight-bold input-pmay">'
        +   '</div>'
        + '</td>'
        + '<td class="text-center align-middle">'
        +   '<button type="button" class="btn btn-xs btn-outline-danger btn-quitar" title="Eliminar corte"><i class="fas fa-trash-alt"></i></button>'
        + '</td>'
        + '</tr>';
}

function initSelect2(context) {
    var $targets = context ? $(context).find('.select2-prod') : $('.select2-prod');
    $targets.each(function() {
        if (!$(this).hasClass("select2-hidden-accessible")) {
            $(this).select2({
                theme: 'bootstrap4',
                width: '100%',
                placeholder: '-- buscar producto --',
                language: {
                    noResults: function() { return "No se encontraron productos"; },
                    searching: function() { return "Buscando..."; }
                }
            });
        }
    });
}

function reenumerarFilas() {
    $('#tbodyProductos tr.fila-corte-tr').each(function(idx) {
        $(this).find('.row-num-badge').text(idx + 1);
    });
    $('#kpiCantCortes').text($('#tbodyProductos tr.fila-corte-tr').length);
}

function numFmt(n, decimals) {
    var dec = (decimals !== undefined) ? decimals : 2;
    return parseFloat(n).toLocaleString('es-AR', {minimumFractionDigits: dec, maximumFractionDigits: dec});
}

$(document).ready(function() {

    $('#selectProdOrigen').select2({
        theme: 'bootstrap4',
        width: '100%',
        placeholder: '-- Ninguno (elegir al depostar) --',
        allowClear: true
    });

    initSelect2();
    reenumerarFilas();

    var recalculando = false;

    function getModoActual() {
        return $('input[name="modo_carga_opt"]:checked').val() || 'kg';
    }

    function getPesoTotalBase() {
        var p = parseFloat($('#pesoTotalBase').val());
        return (isNaN(p) || p <= 0) ? 0 : p;
    }

    // Actualizar indicador visual de totales y balance
    function actualizarSuma() {
        var sumaKg = 0;
        var sumaPorc = 0;

        $('#tbodyProductos tr.fila-corte-tr').each(function() {
            var kg = parseFloat($(this).find('.input-kg').val()) || 0;
            var porc = parseFloat($(this).find('.input-porc').val()) || 0;
            sumaKg += kg;
            sumaPorc += porc;
        });

        $('#sumaKg').text(sumaKg.toFixed(3));
        $('#sumaPorc').text(sumaPorc.toFixed(4) + '%');
        $('#kpiPesoTotal').text(numFmt(sumaKg, 2));
        $('#kpiPorcTotal').text(sumaPorc.toFixed(2) + '%');

        var $badge = $('#badgePorc');
        var $msg = $('#msgBalance');
        var $kpiEstado = $('#kpiEstadoBalance');
        var $progBar = $('#progressBarRendimiento');

        $badge.removeClass('badge-success badge-danger badge-warning badge-secondary');
        $progBar.removeClass('bg-success bg-danger bg-warning bg-secondary');

        var dif = sumaPorc - 100;
        var widthProg = Math.min(100, Math.max(0, sumaPorc));
        $progBar.css('width', widthProg + '%');

        if (Math.abs(dif) < 0.001 && sumaPorc > 0) {
            $badge.addClass('badge-success').text('100.00% Perfecto');
            $progBar.addClass('bg-success');
            $msg.html('<span class="text-success font-weight-bold"><i class="fas fa-check-circle mr-1"></i>Rendimiento 100% balanceado correctamente</span>');
            $kpiEstado.html('<span class="text-success"><i class="fas fa-check-circle mr-1"></i>100% Equilibrado</span>');
        } else if (sumaPorc > 100) {
            $badge.addClass('badge-danger').text('+' + dif.toFixed(2) + '% Exceso');
            $progBar.addClass('bg-danger');
            $msg.html('<span class="text-danger font-weight-bold"><i class="fas fa-exclamation-triangle mr-1"></i>Supera el 100% por +' + Math.abs(dif).toFixed(4) + '%</span>');
            $kpiEstado.html('<span class="text-danger"><i class="fas fa-exclamation-triangle mr-1"></i>+' + Math.abs(dif).toFixed(2) + '% Exceso</span>');
        } else if (sumaPorc > 0) {
            $badge.addClass('badge-warning').text(sumaPorc.toFixed(2) + '%');
            $progBar.addClass('bg-warning');
            $msg.html('<span class="text-warning font-weight-bold"><i class="fas fa-hourglass-half mr-1"></i>Faltan ' + Math.abs(dif).toFixed(4) + '% para completar el 100%</span>');
            $kpiEstado.html('<span class="text-warning"><i class="fas fa-hourglass-half mr-1"></i>-' + Math.abs(dif).toFixed(2) + '% Faltante</span>');
        } else {
            $badge.addClass('badge-secondary').text('0.00%');
            $progBar.addClass('bg-secondary');
            $msg.html('<span class="text-muted"><i class="fas fa-info-circle mr-1"></i>Ingrese los pesos o porcentajes de los cortes</span>');
            $kpiEstado.html('<span class="text-muted"><i class="fas fa-info-circle mr-1"></i>Sin datos</span>');
        }
    }

    // Recalcular todos los % en base a los Kg de cada corte y el Peso Total
    function recalcularPorcentajesDesdeKg() {
        if (recalculando) return;
        recalculando = true;

        var autoSum = $('#chkAutoPesoTotal').is(':checked');
        var pesoTotal = 0;

        if (autoSum) {
            var sumaKg = 0;
            $('#tbodyProductos tr.fila-corte-tr').each(function() {
                var kg = parseFloat($(this).find('.input-kg').val()) || 0;
                sumaKg += kg;
            });
            pesoTotal = sumaKg;
            if (pesoTotal > 0) {
                $('#pesoTotalBase').val(pesoTotal.toFixed(3));
            }
        } else {
            pesoTotal = getPesoTotalBase();
        }

        if (pesoTotal > 0) {
            $('#tbodyProductos tr.fila-corte-tr').each(function() {
                var kg = parseFloat($(this).find('.input-kg').val()) || 0;
                var porc = (kg / pesoTotal) * 100;
                $(this).find('.input-porc').val(porc.toFixed(4));
            });
        }

        recalculando = false;
        actualizarSuma();
    }

    // Recalcular todos los Kg en base al % de cada corte y el Peso Total
    function recalcularKgDesdePorcentajes() {
        if (recalculando) return;
        recalculando = true;

        var pesoTotal = getPesoTotalBase();
        if (pesoTotal > 0) {
            $('#tbodyProductos tr.fila-corte-tr').each(function() {
                var porc = parseFloat($(this).find('.input-porc').val()) || 0;
                var kg = (porc / 100) * pesoTotal;
                $(this).find('.input-kg').val(kg.toFixed(3));
            });
        }

        recalculando = false;
        actualizarSuma();
    }

    // Eventos de entrada en tabla
    $('#tbodyProductos').on('input', '.input-kg', function() {
        if (recalculando) return;
        if ($('#chkAutoPesoTotal').is(':checked')) {
            recalcularPorcentajesDesdeKg();
        } else {
            var pesoTotal = getPesoTotalBase();
            var $row = $(this).closest('tr');
            var kg = parseFloat($(this).val()) || 0;
            if (pesoTotal > 0) {
                var porc = (kg / pesoTotal) * 100;
                $row.find('.input-porc').val(porc.toFixed(4));
            }
            actualizarSuma();
        }
    });

    $('#tbodyProductos').on('input', '.input-porc', function() {
        if (recalculando) return;
        var pesoTotal = getPesoTotalBase();
        var $row = $(this).closest('tr');
        var porc = parseFloat($(this).val()) || 0;
        if (pesoTotal > 0) {
            var kg = (porc / 100) * pesoTotal;
            $row.find('.input-kg').val(kg.toFixed(3));
        }
        actualizarSuma();
    });

    $('#pesoTotalBase').on('input change', function() {
        if (recalculando) return;
        var modo = getModoActual();
        if (modo === 'kg') {
            if (!$('#chkAutoPesoTotal').is(':checked')) {
                recalcularPorcentajesDesdeKg();
            }
        } else {
            recalcularKgDesdePorcentajes();
        }
    });

    $('#chkAutoPesoTotal').on('change', function() {
        if ($(this).is(':checked')) {
            $('#pesoTotalBase').prop('readonly', true).addClass('bg-light');
            recalcularPorcentajesDesdeKg();
        } else {
            $('#pesoTotalBase').prop('readonly', false).removeClass('bg-light');
        }
    });

    // Ajustar proporcionalmente a 100%
    $('#btnAjustar100').on('click', function() {
        var sumaActual = 0;
        var filas = [];

        $('#tbodyProductos tr.fila-corte-tr').each(function() {
            var $porcInput = $(this).find('.input-porc');
            var val = parseFloat($porcInput.val()) || 0;
            if (val > 0) {
                filas.push({ input: $porcInput, val: val });
                sumaActual += val;
            }
        });

        if (sumaActual <= 0 || filas.length === 0) {
            alert('No hay porcentajes ingresados para ajustar.');
            return;
        }

        var factor = 100 / sumaActual;
        var nuevaSuma = 0;
        var maxIndex = 0, maxVal = 0;

        filas.forEach(function(item, idx) {
            var ajustado = Math.round((item.val * factor) * 10000) / 10000;
            item.input.val(ajustado.toFixed(4));
            nuevaSuma += ajustado;
            if (ajustado > maxVal) { maxVal = ajustado; maxIndex = idx; }
        });

        var diff = 100 - nuevaSuma;
        if (Math.abs(diff) > 0.00001 && filas[maxIndex]) {
            var corr = parseFloat(filas[maxIndex].input.val()) + diff;
            filas[maxIndex].input.val(corr.toFixed(4));
        }

        recalcularKgDesdePorcentajes();
    });

    // Agregar fila individual
    $('#btnAgregarFila').on('click', function() {
        var $nuevaFila = $(buildFilaHtml());
        $('#tbodyProductos').append($nuevaFila);
        initSelect2($nuevaFila);
        reenumerarFilas();
        actualizarSuma();
    });

    // Quitar fila
    $('#tbodyProductos').on('click', '.btn-quitar', function() {
        if ($('#tbodyProductos tr.fila-corte-tr').length <= 1) {
            alert('Debe conservar al menos un producto en la plantilla.');
            return;
        }
        $(this).closest('tr').remove();
        reenumerarFilas();
        if ($('#chkAutoPesoTotal').is(':checked')) {
            recalcularPorcentajesDesdeKg();
        } else {
            actualizarSuma();
        }
    });

    // Filtro en tiempo real de la tabla
    $('#filtroTablaCortes').on('keyup', function() {
        var val = $(this).val().toLowerCase().trim();
        $('#tbodyProductos tr.fila-corte-tr').filter(function() {
            var texto = $(this).find('select option:selected').text().toLowerCase();
            $(this).toggle(texto.indexOf(val) > -1);
        });
    });

    // ── MODAL SELECCIÓN MÚLTIPLE DE PRODUCTOS ──────────────────────────────
    $('#btnAbrirModalMulti').on('click', function() {
        // Desmarcar todos los checks
        $('.chk-multi-prod').prop('checked', false);
        // Desmarcar los que ya están en la tabla
        var yaAgregados = [];
        $('#tbodyProductos select[name="idProducto[]"]').each(function() {
            var v = parseInt($(this).val()) || 0;
            if (v > 0) yaAgregados.push(v);
        });
        $('.chk-multi-prod').each(function() {
            var v = parseInt($(this).val()) || 0;
            if (yaAgregados.indexOf(v) > -1) {
                $(this).closest('tr').addClass('table-secondary text-muted');
                $(this).prop('disabled', true);
            } else {
                $(this).closest('tr').removeClass('table-secondary text-muted');
                $(this).prop('disabled', false);
            }
        });
        $('#filtroMultiModal').val('');
        $('.fila-multi-modal').show();
        $('#modalMultiProductos').modal('show');
    });

    $('#filtroMultiModal').on('keyup', function() {
        var q = $(this).val().toLowerCase().trim();
        $('.fila-multi-modal').filter(function() {
            var nom = $(this).data('nombre') || '';
            $(this).toggle(nom.indexOf(q) > -1);
        });
    });

    $('#btnSelectTodosMulti').on('click', function() {
        $('.fila-multi-modal:visible .chk-multi-prod:not(:disabled)').prop('checked', true);
    });

    $('#btnDeselectTodosMulti').on('click', function() {
        $('.chk-multi-prod').prop('checked', false);
    });

    $('#btnConfirmarMultiAdd').on('click', function() {
        var $seleccionados = $('.chk-multi-prod:checked:not(:disabled)');
        if ($seleccionados.length === 0) {
            alert('Seleccioná al menos un producto.');
            return;
        }

        // Si la única fila existente no tiene producto seleccionado, removerla
        if ($('#tbodyProductos tr.fila-corte-tr').length === 1) {
            var primerSelect = $('#tbodyProductos select[name="idProducto[]"]').val();
            if (!primerSelect) {
                $('#tbodyProductos').empty();
            }
        }

        $seleccionados.each(function() {
            var id = parseInt($(this).val()) || 0;
            var pmin = parseFloat($(this).data('pmin')) || 0;
            var pmay = parseFloat($(this).data('pmay')) || 0;
            if (id > 0) {
                var $fila = $(buildFilaHtml(id, pmin, pmay));
                $('#tbodyProductos').append($fila);
                initSelect2($fila);
            }
        });

        reenumerarFilas();
        $('#modalMultiProductos').modal('hide');
        actualizarSuma();
    });

    // ── Validación y envío del formulario ──────────────────────────────────
    $('#formTipo').on('submit', function(e) {
        var nombre = $('input[name="nombre_tipo"]').val().trim();
        if (!nombre) {
            e.preventDefault();
            if (typeof Swal !== 'undefined' && Swal.fire) {
                Swal.fire('Atención', 'Ingrese un nombre para el tipo de promedio.', 'warning');
            } else if (typeof swal !== 'undefined' && swal.fire) {
                swal.fire('Atención', 'Ingrese un nombre para el tipo de promedio.', 'warning');
            } else {
                alert('Ingrese un nombre para el tipo de promedio.');
            }
            $('input[name="nombre_tipo"]').focus();
            return false;
        }

        var productos = [];
        var duplicados = false;
        var filasConProd = 0;

        $('#tbodyProductos tr.fila-corte-tr').each(function() {
            var id = parseInt($(this).find('select[name="idProducto[]"]').val()) || 0;
            if (id > 0) {
                if (productos.indexOf(id) > -1) {
                    duplicados = true;
                }
                productos.push(id);
                filasConProd++;
            }
        });

        if (filasConProd === 0) {
            e.preventDefault();
            if (typeof Swal !== 'undefined' && Swal.fire) {
                Swal.fire('Atención', 'Debe seleccionar al menos un producto en la lista de cortes.', 'warning');
            } else if (typeof swal !== 'undefined' && swal.fire) {
                swal.fire('Atención', 'Debe seleccionar al menos un producto en la lista de cortes.', 'warning');
            } else {
                alert('Debe seleccionar al menos un producto en la lista de cortes.');
            }
            return false;
        }

        if (duplicados) {
            e.preventDefault();
            if (typeof Swal !== 'undefined' && Swal.fire) {
                Swal.fire('Atención', 'Hay productos repetidos en la lista de cortes. Elimine los duplicados.', 'warning');
            } else if (typeof swal !== 'undefined' && swal.fire) {
                swal.fire('Atención', 'Hay productos repetidos en la lista de cortes. Elimine los duplicados.', 'warning');
            } else {
                alert('Hay productos repetidos en la lista de cortes. Elimine los duplicados.');
            }
            return false;
        }

        // Si estamos en modo Kg y auto suma, asegurar que los porcentajes estén calculados
        var modo = getModoActual();
        if (modo === 'kg') {
            recalcularPorcentajesDesdeKg();
        }

        // Indicador de guardado en el botón
        $('button[type="submit"]').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Guardando...');
        return true;
    });

    // ── Inicialización ──────────────────────────────────────────────────────
    if ($('#chkAutoPesoTotal').is(':checked')) {
        $('#pesoTotalBase').prop('readonly', true).addClass('bg-light');
    }

    var modoEdicion = <?= $modoEdicion ? 'true' : 'false' ?>;
    if (modoEdicion) {
        recalcularKgDesdePorcentajes();
    } else {
        actualizarSuma();
    }
});
</script>
