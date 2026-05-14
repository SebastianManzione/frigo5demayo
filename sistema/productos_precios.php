<?php include('includes.php');

$_rolActualPP = (int)($_SESSION['login']['rol'] ?? 0);
$ocultarCosto = ($_rolActualPP === 10);

function normalizarPrecioMasivo($valor) {
  $valor = trim((string)$valor);
  if ($valor === '') {
    return 0.0;
  }
  $valor = str_replace([' ', ','], ['', '.'], $valor);
  return round((float)$valor, 2);
}

$filtroActivo = isset($_GET['activo']) ? trim((string)$_GET['activo']) : '';
$filtroTienda = isset($_GET['tienda']) ? trim((string)$_GET['tienda']) : '';
$filtroCategoria = (int)($_GET['idCategoria'] ?? 0);

$cantidadActualizados = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_precios_masivos'])) {
  $ids = [];
  $_camposPrecio = $ocultarCosto
    ? ['precio', 'precioAnterior', 'precioMayorista']
    : ['precio', 'precioAnterior', 'precioMayorista', 'precioCosto'];
  foreach ($_camposPrecio as $campoPrecio) {
    if (!empty($_POST[$campoPrecio]) && is_array($_POST[$campoPrecio])) {
      $ids = array_merge($ids, array_keys($_POST[$campoPrecio]));
    }
  }
  $ids = array_unique(array_map('intval', $ids));

  foreach ($ids as $idProducto) {
    if ($idProducto <= 0) {
      continue;
    }

    $productoActual = getProducto($idProducto);
    if (!$productoActual) {
      continue;
    }

    $data = [
      'precio' => normalizarPrecioMasivo($_POST['precio'][$idProducto] ?? $productoActual['precio'] ?? 0),
      'precioAnterior' => normalizarPrecioMasivo($_POST['precioAnterior'][$idProducto] ?? $productoActual['precioAnterior'] ?? 0),
      'precioMayorista' => normalizarPrecioMasivo($_POST['precioMayorista'][$idProducto] ?? $productoActual['precioMayorista'] ?? 0),
      'precioCosto' => $ocultarCosto
        ? round((float)($productoActual['precioCosto'] ?? 0), 2)
        : normalizarPrecioMasivo($_POST['precioCosto'][$idProducto] ?? $productoActual['precioCosto'] ?? 0),
    ];

    $cambios = false;
    foreach ($data as $campo => $valorNuevo) {
      $valorActual = round((float)($productoActual[$campo] ?? 0), 2);
      if (abs($valorActual - $valorNuevo) > 0.0001) {
        $cambios = true;
        break;
      }
    }

    // Precio anterior no puede ser menor que el precio actual
    if ($data['precioAnterior'] > 0 && $data['precioAnterior'] < $data['precio']) {
      $data['precioAnterior'] = $data['precio'];
    }

    if (!$cambios) {
      continue;
    }

    $res = insertarOActualizar($data, 'productos', 'idProducto', $idProducto);
    if ($res) {
      $cantidadActualizados++;
    }
  }

  if ($cantidadActualizados > 0) {
    alertar($cantidadActualizados . ' producto(s) actualizado(s) correctamente', 'success');
  } else {
    alertar('No se detectaron cambios para guardar', 'info');
  }
}

$categoriasFiltro = function_exists('getCategorias') ? getCategorias() : [];
$where = [];
$params = [];

if ($filtroActivo === '1' || $filtroActivo === '0') {
  $where[] = 'p.activo = :activo';
  $params[':activo'] = (int)$filtroActivo;
}

if ($filtroTienda === '1' || $filtroTienda === '0') {
  $where[] = 'p.tienda = :tienda';
  $params[':tienda'] = (int)$filtroTienda;
}

if ($filtroCategoria > 0) {
  $where[] = 'EXISTS (SELECT 1 FROM producto_categoria pc WHERE pc.idProducto = p.idProducto AND pc.idCategoria = :idCategoria)';
  $params[':idCategoria'] = $filtroCategoria;
}

$whereSql = '';
if (!empty($where)) {
  $whereSql = ' WHERE ' . implode(' AND ', $where);
}

$productosPrecios = consultar($params, "SELECT p.idProducto, p.codProd, p.codSubProd, p.nombre, p.detalle, p.precio, p.precioAnterior, p.precioMayorista, COALESCE(p.precioCosto, 0) AS precioCosto, p.activo, p.tienda
  FROM productos p
  $whereSql
  ORDER BY p.nombre ASC, p.codProd ASC, p.codSubProd ASC");
$totalProductos = consultarNodata("SELECT COUNT(*) AS total FROM productos");
$totalProductos = (int)($totalProductos[0]['total'] ?? 0);
?>
<style>
  .precios-toolbar {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
  }

  .precios-resumen {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
  }

  .precios-badge {
    display: inline-flex;
    align-items: center;
    padding: 6px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    background: #eef2ff;
    color: #3730a3;
  }

  .precios-badge.cambios {
    background: #fff7ed;
    color: #c2410c;
  }

  #tabla-precios td,
  #tabla-precios th {
    vertical-align: middle;
  }

  #tabla-precios .precio-cell {
    min-width: 130px;
  }

  #tabla-precios .precio-input {
    min-width: 110px;
    text-align: right;
    font-weight: 700;
  }

  #tabla-precios tbody tr.row-modificada {
    background: #fff8e1;
  }

  #tabla-precios_wrapper .dataTables_filter {
    margin-bottom: 12px;
  }

  .sticky-savebar {
    position: sticky;
    top: 0;
    z-index: 10;
    background: #fff;
    padding-bottom: 12px;
  }

  .precios-filtros {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    align-items: end;
    margin-bottom: 16px;
  }

  .precios-filtros .form-group {
    margin-bottom: 0;
    min-width: 180px;
  }
</style>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-tags"></i> Productos - Precios</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="productos">Productos</a></li>
            <li class="breadcrumb-item active">Precios</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <form method="get" class="precios-filtros" id="form-filtros-precios">
        <div class="form-group">
          <label for="filtro-activo">Estado</label>
          <select class="form-control form-control-sm" name="activo" id="filtro-activo">
            <option value="" <?= $filtroActivo === '' ? 'selected' : '' ?>>Todos</option>
            <option value="1" <?= $filtroActivo === '1' ? 'selected' : '' ?>>Activos</option>
            <option value="0" <?= $filtroActivo === '0' ? 'selected' : '' ?>>Inactivos</option>
          </select>
        </div>
        <div class="form-group">
          <label for="filtro-tienda">Tienda</label>
          <select class="form-control form-control-sm" name="tienda" id="filtro-tienda">
            <option value="" <?= $filtroTienda === '' ? 'selected' : '' ?>>Todos</option>
            <option value="1" <?= $filtroTienda === '1' ? 'selected' : '' ?>>En tienda</option>
            <option value="0" <?= $filtroTienda === '0' ? 'selected' : '' ?>>Fuera de tienda</option>
          </select>
        </div>
        <div class="form-group">
          <label for="filtro-categoria">Categoria</label>
          <select class="form-control form-control-sm" name="idCategoria" id="filtro-categoria">
            <option value="0">Todas</option>
            <?php foreach ($categoriasFiltro as $categoria): ?>
              <option value="<?= (int)$categoria['idCategoria'] ?>" <?= $filtroCategoria === (int)$categoria['idCategoria'] ? 'selected' : '' ?>>
                <?= htmlspecialchars((string)$categoria['nombre'], ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filtrar</button>
          <a href="productos_precios" class="btn btn-outline-secondary btn-sm">Limpiar</a>
        </div>
      </form>

      <form method="post" id="form-precios-masivos" action="<?= htmlspecialchars((string)($_SERVER['REQUEST_URI'] ?? 'productos_precios'), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="guardar_precios_masivos" value="1">
        <div class="card card-primary card-outline">
          <div class="card-header sticky-savebar">
            <div class="precios-toolbar">
              <div>
                <h3 class="card-title"><i class="fas fa-list"></i> Actualizacion masiva de precios</h3>
              </div>
              <div class="precios-resumen">
                <span class="precios-badge"><?= count($productosPrecios) ?> productos filtrados</span>
                <span class="precios-badge"><?= $totalProductos ?> totales</span>
                <span class="precios-badge cambios" id="badge-cambios">0 cambios pendientes</span>
                <a class="btn btn-secondary" href="productos"><i class="fas fa-arrow-left"></i> Volver a productos</a>
                <a class="btn btn-primary" href="producto_alta"><i class="fas fa-plus"></i> Nuevo producto</a>
                <button type="submit" class="btn btn-success" id="btn-guardar-precios">
                  <i class="fas fa-save"></i> Guardar todos los precios
                </button>
              </div>
            </div>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table id="tabla-precios" class="table table-sm table-bordered table-hover table-striped">
                <thead class="bg-dark">
                  <tr>
                    <th style="width:110px;">Codigo</th>
                    <th>Nombre</th>
                    <th>Detalle</th>
                    <th class="precio-cell">Precio</th>
                    <th class="precio-cell">Precio ant.</th>
                    <th class="precio-cell">Mayorista $</th>
                    <?php if (!$ocultarCosto): ?><th class="precio-cell">Costo</th><?php endif; ?>
                    <th style="width:90px;">Estado</th>
                    <th style="width:155px;">Accion</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($productosPrecios as $producto): ?>
                    <?php
                      $idProducto = (int)$producto['idProducto'];
                      $codigo = trim((string)$producto['codProd']) !== '' ? (string)$producto['codProd'] : '-';
                      $subCodigo = trim((string)($producto['codSubProd'] ?? ''));
                      if ($subCodigo !== '' && $subCodigo !== '0' && $subCodigo !== '1') {
                        $codigo .= '-' . $subCodigo;
                      }
                    ?>
                    <tr data-id="<?= $idProducto ?>">
                      <td data-order="<?= htmlspecialchars((string)$producto['codProd'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8') ?></td>
                      <td><strong><?= htmlspecialchars((string)$producto['nombre'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                      <td><small class="text-muted"><?= htmlspecialchars((string)$producto['detalle'], ENT_QUOTES, 'UTF-8') ?></small></td>
                      <td>
                        <input type="number" step="0.01" min="0" class="form-control form-control-sm precio-input js-precio-input" name="precio[<?= $idProducto ?>]" value="<?= htmlspecialchars((string)((float)$producto['precio']), ENT_QUOTES, 'UTF-8') ?>" data-original="<?= htmlspecialchars((string)((float)$producto['precio']), ENT_QUOTES, 'UTF-8') ?>">
                      </td>
                      <td>
                        <input type="number" step="0.01" min="0" class="form-control form-control-sm precio-input js-precio-input" name="precioAnterior[<?= $idProducto ?>]" value="<?= htmlspecialchars((string)((float)$producto['precioAnterior']), ENT_QUOTES, 'UTF-8') ?>" data-original="<?= htmlspecialchars((string)((float)$producto['precioAnterior']), ENT_QUOTES, 'UTF-8') ?>">
                      </td>
                      <td>
                        <input type="number" step="0.01" min="0" class="form-control form-control-sm precio-input js-precio-input" name="precioMayorista[<?= $idProducto ?>]" value="<?= htmlspecialchars((string)((float)$producto['precioMayorista']), ENT_QUOTES, 'UTF-8') ?>" data-original="<?= htmlspecialchars((string)((float)$producto['precioMayorista']), ENT_QUOTES, 'UTF-8') ?>">
                      </td>
                      <?php if (!$ocultarCosto): ?>
                      <td>
                        <input type="number" step="0.01" min="0" class="form-control form-control-sm precio-input js-precio-input" name="precioCosto[<?= $idProducto ?>]" value="<?= htmlspecialchars((string)((float)$producto['precioCosto']), ENT_QUOTES, 'UTF-8') ?>" data-original="<?= htmlspecialchars((string)((float)$producto['precioCosto']), ENT_QUOTES, 'UTF-8') ?>">
                      </td>
                      <?php endif; ?>
                      <td class="text-center">
                        <?php if ((int)$producto['activo'] === 1): ?>
                          <span class="badge badge-success">Activo</span>
                        <?php else: ?>
                          <span class="badge badge-secondary">Inactivo</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-center">
                        <a class="btn btn-sm btn-info" href="producto?idProducto=<?= $idProducto ?>&volver=productos_precios" title="Editar producto"><i class="fas fa-edit"></i></a>
                        <button type="button" class="btn btn-sm btn-warning btn-precio-cliente" data-id="<?= $idProducto ?>" data-nombre="<?= htmlspecialchars((string)$producto['nombre'], ENT_QUOTES, 'UTF-8') ?>" title="Precios por cliente"><i class="fas fa-user-tag"></i></button>
                        <button type="button" class="btn btn-sm btn-secondary btn-precio-proveedor" data-id="<?= $idProducto ?>" data-nombre="<?= htmlspecialchars((string)$producto['nombre'], ENT_QUOTES, 'UTF-8') ?>" title="Precios por proveedor"><i class="fas fa-truck"></i></button>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </form>
    </div>
  </section>
</div>

<?php include('inc/footer.php'); ?>

<!-- Modal precios por proveedor -->
<div class="modal fade" id="modal-precio-proveedor" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header bg-secondary text-white">
        <h5 class="modal-title"><i class="fas fa-truck"></i> Precios por proveedor: <span id="mpp-nombre-producto"></span></h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <!-- Precios base referencia -->
        <div class="alert alert-light border mb-3" id="mpp-referencia" style="font-size:13px;"></div>

        <!-- Tabla precios asignados -->
        <h6 class="font-weight-bold mb-2">Precios de costo asignados</h6>
        <div id="mpp-tabla-wrap">
          <table class="table table-sm table-bordered" id="mpp-tabla">
            <thead class="thead-light">
              <tr>
                <th>Proveedor</th>
                <th style="width:130px;">Precio $</th>
                <th style="width:120px;">Precio USD</th>
                <th>Notas</th>
                <th style="width:100px;">Modificado</th>
                <th style="width:60px;"></th>
              </tr>
            </thead>
            <tbody id="mpp-tbody">
              <tr><td colspan="6" class="text-center text-muted">Cargando...</td></tr>
            </tbody>
          </table>
        </div>

        <hr>

        <!-- Formulario nuevo precio -->
        <h6 class="font-weight-bold mb-2">Agregar / editar precio para un proveedor</h6>
        <div class="form-row align-items-end">
          <div class="col-md-4 form-group mb-2">
            <label class="small mb-1">Proveedor</label>
            <input type="text" class="form-control form-control-sm mb-1" id="mpp-buscar-proveedor" placeholder="Buscar proveedor..." autocomplete="off">
            <select class="form-control form-control-sm" id="mpp-select-proveedor" size="4" style="height:auto;">
              <option value="">Seleccionar...</option>
            </select>
          </div>
          <div class="col-md-2 form-group mb-2">
            <label class="small mb-1">Precio $ <small class="text-danger">*</small></label>
            <input type="number" class="form-control form-control-sm" id="mpp-precio" min="0" step="0.01" placeholder="0.00">
          </div>
          <div class="col-md-2 form-group mb-2">
            <label class="small mb-1">Precio USD <small class="text-muted">(opcional)</small></label>
            <input type="number" class="form-control form-control-sm" id="mpp-precio-usd" min="0" step="0.01" placeholder="0.00">
          </div>
          <div class="col-md-3 form-group mb-2">
            <label class="small mb-1">Notas</label>
            <input type="text" class="form-control form-control-sm" id="mpp-notas" maxlength="200" placeholder="Opcional">
          </div>
          <div class="col-md-1 form-group mb-2">
            <button class="btn btn-success btn-sm btn-block" id="mpp-btn-guardar" title="Guardar"><i class="fas fa-save"></i></button>
          </div>
        </div>
        <div class="alert alert-info py-1 px-2 mb-0" style="font-size:12px;">
          <i class="fas fa-info-circle"></i> Al guardar, el <strong>Precio Costo</strong> del producto se actualiza con el precio ingresado.
        </div>
        <div id="mpp-msg" class="mt-1" style="min-height:22px;font-size:13px;"></div>
      </div>
    </div>
  </div>
</div>

<!-- Modal precios por cliente -->
<div class="modal fade" id="modal-precio-cliente" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header bg-warning">
        <h5 class="modal-title"><i class="fas fa-user-tag"></i> Precios por cliente: <span id="mpc-nombre-producto"></span></h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <!-- Precios base referencia -->
        <div class="alert alert-light border mb-3" id="mpc-referencia" style="font-size:13px;"></div>

        <!-- Tabla de precios asignados -->
        <h6 class="font-weight-bold mb-2">Precios especiales asignados</h6>
        <div id="mpc-tabla-wrap">
          <table class="table table-sm table-bordered" id="mpc-tabla">
            <thead class="thead-light">
              <tr>
                <th>Cliente</th>
                <th style="width:130px;">Precio fijo</th>
                <th style="width:110px;">Descuento %</th>
                <th>Notas</th>
                <th style="width:60px;"></th>
              </tr>
            </thead>
            <tbody id="mpc-tbody">
              <tr><td colspan="5" class="text-center text-muted">Cargando...</td></tr>
            </tbody>
          </table>
        </div>

        <hr>

        <!-- Formulario nuevo precio -->
        <h6 class="font-weight-bold mb-2">Agregar / editar precio para un cliente</h6>
        <div class="form-row align-items-end">
          <div class="col-md-4 form-group mb-2">
            <label class="small mb-1">Cliente</label>
            <input type="text" class="form-control form-control-sm mb-1" id="mpc-buscar-cliente" placeholder="Buscar cliente..." autocomplete="off">
            <select class="form-control form-control-sm" id="mpc-select-cliente" size="4" style="height:auto;">
              <option value="">Seleccionar cliente...</option>
            </select>
          </div>
          <div class="col-md-2 form-group mb-2">
            <label class="small mb-1">Precio fijo <small class="text-muted">(vacío = no aplica)</small></label>
            <input type="number" class="form-control form-control-sm" id="mpc-precio" min="0" step="0.01" placeholder="0.00">
          </div>
          <div class="col-md-2 form-group mb-2">
            <label class="small mb-1">Descuento %</label>
            <input type="number" class="form-control form-control-sm" id="mpc-descuento" min="0" max="100" step="0.01" value="0">
          </div>
          <div class="col-md-3 form-group mb-2">
            <label class="small mb-1">Notas</label>
            <input type="text" class="form-control form-control-sm" id="mpc-notas" maxlength="200" placeholder="Opcional">
          </div>
          <div class="col-md-1 form-group mb-2">
            <button class="btn btn-success btn-sm btn-block" id="mpc-btn-guardar" title="Guardar"><i class="fas fa-save"></i></button>
          </div>
        </div>
        <div id="mpc-msg" class="mt-1" style="min-height:22px;font-size:13px;"></div>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  var mpcIdProducto = 0;

  function mpcMsg(txt, tipo) {
    var $m = jQuery('#mpc-msg');
    $m.html('<span class="text-' + (tipo || 'success') + '">' + txt + '</span>');
    if (tipo !== 'danger') setTimeout(function () { $m.html(''); }, 3000);
  }

  function mpcCargar(idProducto, nombreProducto) {
    mpcIdProducto = idProducto;
    jQuery('#mpc-nombre-producto').text(nombreProducto);
    jQuery('#mpc-tbody').html('<tr><td colspan="5" class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</td></tr>');
    jQuery('#mpc-referencia').html('');
    jQuery('#mpc-select-cliente').html('<option value="">Seleccionar cliente...</option>');
    jQuery('#mpc-msg').html('');

    jQuery.get('ajax_precios_cliente.php', { accion: 'cargar_producto', idProducto: idProducto }, function (data) {
      if (!data.ok) { mpcMsg('Error: ' + (data.msg || 'Error desconocido'), 'danger'); return; }

      // Referencia
      if (data.producto) {
        jQuery('#mpc-referencia').html(
          '<strong>Precio minorista:</strong> $' + parseFloat(data.producto.precio || 0).toFixed(2) +
          ' &nbsp;|&nbsp; <strong>Mayorista:</strong> $' + parseFloat(data.producto.precioMayorista || 0).toFixed(2)
        );
      }

      // Clientes select
      mpcClientesCache = data.clientes || [];
      var opts = '';
      jQuery.each(mpcClientesCache, function (_, c) {
        opts += '<option value="' + c.idCliente + '">' + mpcEsc(c.nombre) + '</option>';
      });
      jQuery('#mpc-select-cliente').html(opts);
      jQuery('#mpc-buscar-cliente').val('');

      // Tabla
      mpcRenderTabla(data.precios || []);
    }, 'json').fail(function () { mpcMsg('Error de red', 'danger'); });
  }

  function mpcRenderTabla(precios) {
    if (!precios.length) {
      jQuery('#mpc-tbody').html('<tr><td colspan="5" class="text-center text-muted">Sin precios especiales asignados</td></tr>');
      return;
    }
    var html = '';
    jQuery.each(precios, function (_, p) {
      html += '<tr data-id="' + p.idPrecioCliente + '">'
        + '<td>' + mpcEsc(p.nombreCliente) + '</td>'
        + '<td>' + (p.precio !== null && p.precio !== '' ? '$' + parseFloat(p.precio).toFixed(2) : '<span class="text-muted">—</span>') + '</td>'
        + '<td>' + (parseFloat(p.descuentoPct || 0) > 0 ? parseFloat(p.descuentoPct).toFixed(2) + '%' : '—') + '</td>'
        + '<td><small>' + mpcEsc(p.notas || '') + '</small></td>'
        + '<td class="text-center">'
        + '<button class="btn btn-xs btn-outline-primary mr-1 mpc-btn-editar" data-cliente="' + p.idCliente + '" data-precio="' + (p.precio || '') + '" data-descuento="' + (p.descuentoPct || 0) + '" data-notas="' + mpcEsc(p.notas || '') + '" title="Editar"><i class="fas fa-pen"></i></button>'
        + '<button class="btn btn-xs btn-outline-danger mpc-btn-borrar" data-precio-id="' + p.idPrecioCliente + '" title="Borrar"><i class="fas fa-trash"></i></button>'
        + '</td></tr>';
    });
    jQuery('#mpc-tbody').html(html);
  }

  function mpcEsc(str) {
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }

  // Buscador de clientes en select
  var mpcClientesCache = [];
  jQuery('#mpc-buscar-cliente').on('input', function () {
    var q = jQuery(this).val().toLowerCase().trim();
    var $sel = jQuery('#mpc-select-cliente');
    $sel.empty();
    var lista = q === '' ? mpcClientesCache : mpcClientesCache.filter(function (c) {
      return c.nombre.toLowerCase().indexOf(q) !== -1;
    });
    if (!lista.length) {
      $sel.append('<option value="">Sin resultados</option>');
      return;
    }
    jQuery.each(lista, function (_, c) {
      $sel.append('<option value="' + c.idCliente + '">' + mpcEsc(c.nombre) + '</option>');
    });
  });

  // Abrir modal
  jQuery(document).on('click', '.btn-precio-cliente', function () {
    var id = jQuery(this).data('id');
    var nombre = jQuery(this).data('nombre');
    jQuery('#modal-precio-cliente').modal('show');
    mpcCargar(id, nombre);
  });

  // Guardar
  jQuery('#mpc-btn-guardar').on('click', function () {
    var idCliente = jQuery('#mpc-select-cliente').val();
    if (!idCliente) { mpcMsg('Seleccioná un cliente', 'warning'); return; }
    var precio = jQuery('#mpc-precio').val();
    var descuento = jQuery('#mpc-descuento').val() || 0;
    var notas = jQuery('#mpc-notas').val();

    jQuery('#mpc-btn-guardar').prop('disabled', true);
    jQuery.post('ajax_precios_cliente.php', {
      accion: 'guardar',
      idProducto: mpcIdProducto,
      idCliente: idCliente,
      precio: precio,
      descuentoPct: descuento,
      notas: notas
    }, function (data) {
      jQuery('#mpc-btn-guardar').prop('disabled', false);
      if (!data.ok) { mpcMsg('Error: ' + (data.msg || '?'), 'danger'); return; }
      mpcMsg('Guardado correctamente');
      jQuery('#mpc-select-cliente').val('');
      jQuery('#mpc-precio').val('');
      jQuery('#mpc-descuento').val('0');
      jQuery('#mpc-notas').val('');
      mpcCargar(mpcIdProducto, jQuery('#mpc-nombre-producto').text());
    }, 'json').fail(function () { jQuery('#mpc-btn-guardar').prop('disabled', false); mpcMsg('Error de red', 'danger'); });
  });

  // Editar (rellena el form)
  jQuery(document).on('click', '.mpc-btn-editar', function () {
    jQuery('#mpc-select-cliente').val(jQuery(this).data('cliente'));
    jQuery('#mpc-precio').val(jQuery(this).data('precio'));
    jQuery('#mpc-descuento').val(jQuery(this).data('descuento'));
    jQuery('#mpc-notas').val(jQuery(this).data('notas'));
  });

  // Borrar
  jQuery(document).on('click', '.mpc-btn-borrar', function () {
    var idPrecioCliente = jQuery(this).data('precio-id');
    if (!confirm('¿Eliminar este precio especial?')) return;
    jQuery.post('ajax_precios_cliente.php', { accion: 'borrar', idPrecioCliente: idPrecioCliente }, function (data) {
      if (!data.ok) { mpcMsg('Error al borrar', 'danger'); return; }
      mpcMsg('Eliminado');
      mpcCargar(mpcIdProducto, jQuery('#mpc-nombre-producto').text());
    }, 'json');
  });
})();
</script>

<script>
(function () {
  var mppIdProducto = 0;
  var mppProveedoresCache = [];

  function mppMsg(txt, tipo) {
    var $m = jQuery('#mpp-msg');
    $m.html('<span class="text-' + (tipo || 'success') + '">' + txt + '</span>');
    if (tipo !== 'danger') setTimeout(function () { $m.html(''); }, 3000);
  }

  function mppEsc(str) {
    return String(str || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }

  function mppCargar(idProducto, nombreProducto) {
    mppIdProducto = idProducto;
    jQuery('#mpp-nombre-producto').text(nombreProducto);
    jQuery('#mpp-tbody').html('<tr><td colspan="6" class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</td></tr>');
    jQuery('#mpp-referencia').html('');
    jQuery('#mpp-select-proveedor').html('<option value="">Seleccionar...</option>');
    jQuery('#mpp-msg').html('');

    jQuery.get('ajax_precios_proveedor.php', { accion: 'cargar_producto', idProducto: idProducto }, function (data) {
      if (!data.ok) { mppMsg('Error: ' + (data.msg || 'Error desconocido'), 'danger'); return; }

      // Referencia
      if (data.producto) {
        jQuery('#mpp-referencia').html(
          '<strong>Precio minorista:</strong> $' + parseFloat(data.producto.precio || 0).toFixed(2) +
          ' &nbsp;|&nbsp; <strong>Mayorista:</strong> $' + parseFloat(data.producto.precioMayorista || 0).toFixed(2) +
          ' &nbsp;|&nbsp; <strong>Costo actual:</strong> $' + parseFloat(data.producto.precioCosto || 0).toFixed(2)
        );
      }

      // Proveedores
      mppProveedoresCache = data.proveedores || [];
      mppRenderSelect('');

      // Tabla
      mppRenderTabla(data.precios || []);
    }, 'json').fail(function () { mppMsg('Error de red', 'danger'); });
  }

  function mppRenderSelect(q) {
    var $sel = jQuery('#mpp-select-proveedor');
    $sel.empty();
    var lista = q === '' ? mppProveedoresCache : mppProveedoresCache.filter(function (p) {
      return p.nombre.toLowerCase().indexOf(q) !== -1;
    });
    if (!lista.length) { $sel.append('<option value="">Sin resultados</option>'); return; }
    jQuery.each(lista, function (_, p) {
      $sel.append('<option value="' + p.idProveedor + '">' + mppEsc(p.nombre) + '</option>');
    });
  }

  function mppRenderTabla(precios) {
    if (!precios.length) {
      jQuery('#mpp-tbody').html('<tr><td colspan="6" class="text-center text-muted">Sin precios de costo asignados</td></tr>');
      return;
    }
    var html = '';
    jQuery.each(precios, function (_, p) {
      html += '<tr data-id="' + p.idPrecioProveedor + '">'
        + '<td>' + mppEsc(p.nombreProveedor) + '</td>'
        + '<td><strong>$' + parseFloat(p.precio || 0).toFixed(2) + '</strong></td>'
        + '<td>' + (p.precioUsd !== null && p.precioUsd !== '' ? 'USD ' + parseFloat(p.precioUsd).toFixed(2) : '<span class="text-muted">—</span>') + '</td>'
        + '<td><small>' + mppEsc(p.notas) + '</small></td>'
        + '<td><small>' + mppEsc(p.fechaModificacion || '') + '</small></td>'
        + '<td class="text-center">'
        + '<button class="btn btn-xs btn-outline-primary mr-1 mpp-btn-editar"'
        +   ' data-proveedor="' + p.idProveedor + '"'
        +   ' data-precio="' + (p.precio || '') + '"'
        +   ' data-precio-usd="' + (p.precioUsd || '') + '"'
        +   ' data-notas="' + mppEsc(p.notas || '') + '"'
        +   ' title="Editar"><i class="fas fa-pen"></i></button>'
        + '<button class="btn btn-xs btn-outline-danger mpp-btn-borrar" data-precio-id="' + p.idPrecioProveedor + '" title="Borrar"><i class="fas fa-trash"></i></button>'
        + '</td></tr>';
    });
    jQuery('#mpp-tbody').html(html);
  }

  // Buscador
  jQuery('#mpp-buscar-proveedor').on('input', function () {
    mppRenderSelect(jQuery(this).val().toLowerCase().trim());
  });

  // Abrir modal
  jQuery(document).on('click', '.btn-precio-proveedor', function () {
    var id = jQuery(this).data('id');
    var nombre = jQuery(this).data('nombre');
    jQuery('#mpp-precio').val('');
    jQuery('#mpp-precio-usd').val('');
    jQuery('#mpp-notas').val('');
    jQuery('#modal-precio-proveedor').modal('show');
    mppCargar(id, nombre);
  });

  // Guardar
  jQuery('#mpp-btn-guardar').on('click', function () {
    var idProveedor = jQuery('#mpp-select-proveedor').val();
    if (!idProveedor) { mppMsg('Seleccioná un proveedor', 'warning'); return; }
    var precio = jQuery('#mpp-precio').val();
    if (!precio || parseFloat(precio) <= 0) { mppMsg('El precio $ es obligatorio', 'warning'); return; }
    var precioUsd = jQuery('#mpp-precio-usd').val();
    var notas = jQuery('#mpp-notas').val();

    jQuery('#mpp-btn-guardar').prop('disabled', true);
    jQuery.post('ajax_precios_proveedor.php', {
      accion:      'guardar_costo',
      idProducto:  mppIdProducto,
      idProveedor: idProveedor,
      precio:      precio,
      precioUsd:   precioUsd,
      notas:       notas
    }, function (data) {
      jQuery('#mpp-btn-guardar').prop('disabled', false);
      if (!data.ok) { mppMsg('Error: ' + (data.msg || '?'), 'danger'); return; }
      mppMsg('Guardado. Precio costo del producto actualizado.');
      jQuery('#mpp-select-proveedor').val('');
      jQuery('#mpp-precio').val('');
      jQuery('#mpp-precio-usd').val('');
      jQuery('#mpp-notas').val('');
      mppCargar(mppIdProducto, jQuery('#mpp-nombre-producto').text());
    }, 'json').fail(function () { jQuery('#mpp-btn-guardar').prop('disabled', false); mppMsg('Error de red', 'danger'); });
  });

  // Editar (rellena el form)
  jQuery(document).on('click', '.mpp-btn-editar', function () {
    jQuery('#mpp-select-proveedor').val(jQuery(this).data('proveedor'));
    jQuery('#mpp-precio').val(jQuery(this).data('precio'));
    jQuery('#mpp-precio-usd').val(jQuery(this).data('precio-usd'));
    jQuery('#mpp-notas').val(jQuery(this).data('notas'));
  });

  // Borrar
  jQuery(document).on('click', '.mpp-btn-borrar', function () {
    var idPrecioProveedor = jQuery(this).data('precio-id');
    if (!confirm('¿Eliminar este precio de costo?')) return;
    jQuery.post('ajax_precios_proveedor.php', { accion: 'borrar_costo', idPrecioProveedor: idPrecioProveedor }, function (data) {
      if (!data.ok) { mppMsg('Error al borrar', 'danger'); return; }
      mppMsg('Eliminado');
      mppCargar(mppIdProducto, jQuery('#mpp-nombre-producto').text());
    }, 'json');
  });
})();
</script>
<script>
jQuery.fn.DataTable.ext.type.search.string = function (data) {
  return !data ? '' : typeof data === 'string'
    ? data
      .replace(/\n/g, ' ')
      .replace(/[áÁ]/g, 'a')
      .replace(/[éÉ]/g, 'e')
      .replace(/[íÍ]/g, 'i')
      .replace(/[óÓ]/g, 'o')
      .replace(/[úÚ]/g, 'u')
      .replace(/[üÜ]/g, 'u')
      .replace(/[ñÑ]/g, 'n')
    : data;
};

jQuery(function () {
  var table = jQuery('#tabla-precios').DataTable({
    paging: false,
    info: false,
    order: [[1, 'asc']],
    stateSave: true,
    responsive: true,
    columnDefs: [
      { type: 'num', targets: [0] }
    ],
    language: {
      search: 'Buscar:',
      zeroRecords: 'No se encontraron productos',
      emptyTable: 'No hay productos cargados'
    }
  });

  jQuery('#tabla-precios_filter input').on('keyup', function () {
    table.search(jQuery.fn.DataTable.ext.type.search.string(this.value)).draw();
  });

  function normalizarValor(valor) {
    var nro = parseFloat(valor);
    if (isNaN(nro)) {
      return 0;
    }
    return nro.toFixed(2);
  }

  function actualizarCambiosPendientes() {
    var cambios = 0;
    jQuery('#tabla-precios tbody tr').each(function () {
      var $row = jQuery(this);
      var modificada = false;
      $row.find('.js-precio-input').each(function () {
        var actual = normalizarValor(jQuery(this).val());
        var original = normalizarValor(jQuery(this).data('original'));
        if (actual !== original) {
          modificada = true;
          return false;
        }
      });
      $row.toggleClass('row-modificada', modificada);
      if (modificada) {
        cambios++;
      }
    });

    jQuery('#badge-cambios').text(cambios + ' cambios pendientes');
  }

  jQuery(document).on('input change', '.js-precio-input', actualizarCambiosPendientes);

  jQuery('#form-precios-masivos').on('submit', function (e) {
    var errores = [];
    jQuery('#tabla-precios tbody tr').each(function () {
      var $row = jQuery(this);
      var precio = parseFloat($row.find('input[name^="precio["]').val()) || 0;
      var precioAnterior = parseFloat($row.find('input[name^="precioAnterior["]').val()) || 0;
      if (precioAnterior > 0 && precioAnterior < precio) {
        var nombre = $row.find('td:nth-child(3)').text().trim();
        errores.push(nombre);
        $row.find('input[name^="precioAnterior["]').addClass('is-invalid');
      } else {
        $row.find('input[name^="precioAnterior["]').removeClass('is-invalid');
      }
    });
    if (errores.length > 0) {
      e.preventDefault();
      alert('El precio anterior no puede ser menor que el precio en:\n' + errores.join('\n'));
      return false;
    }
    var $btn = jQuery('#btn-guardar-precios');
    setTimeout(function () {
      $btn.prop('disabled', true);
      $btn.html('<i class="fas fa-spinner fa-spin"></i> Guardando...');
    }, 0);
  });

  actualizarCambiosPendientes();
});
</script>