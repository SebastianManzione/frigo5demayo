<?php include('includes.php');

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
  foreach (['precio', 'precioAnterior', 'precioMayorista', 'precioUsdMayorista', 'precioCosto'] as $campoPrecio) {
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
      'precioUsdMayorista' => normalizarPrecioMasivo($_POST['precioUsdMayorista'][$idProducto] ?? $productoActual['precioUsdMayorista'] ?? 0),
      'precioCosto' => normalizarPrecioMasivo($_POST['precioCosto'][$idProducto] ?? $productoActual['precioCosto'] ?? 0),
    ];

    $cambios = false;
    foreach ($data as $campo => $valorNuevo) {
      $valorActual = round((float)($productoActual[$campo] ?? 0), 2);
      if (abs($valorActual - $valorNuevo) > 0.0001) {
        $cambios = true;
        break;
      }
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

$productosPrecios = consultar($params, "SELECT p.idProducto, p.codProd, p.codSubProd, p.nombre, p.detalle, p.precio, p.precioAnterior, p.precioMayorista, p.precioUsdMayorista, COALESCE(p.precioCosto, 0) AS precioCosto, p.activo, p.tienda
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
                <button type="submit" name="guardar_precios_masivos" value="1" class="btn btn-success" id="btn-guardar-precios">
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
                    <th style="width:80px;">ID</th>
                    <th style="width:110px;">Codigo</th>
                    <th>Nombre</th>
                    <th>Detalle</th>
                    <th class="precio-cell">Precio</th>
                    <th class="precio-cell">Precio ant.</th>
                    <th class="precio-cell">Mayorista $</th>
                    <th class="precio-cell">Mayorista USD</th>
                    <th class="precio-cell">Costo</th>
                    <th style="width:90px;">Estado</th>
                    <th style="width:120px;">Accion</th>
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
                      <td><strong>#<?= $idProducto ?></strong></td>
                      <td><?= htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8') ?></td>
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
                      <td>
                        <input type="number" step="0.01" min="0" class="form-control form-control-sm precio-input js-precio-input" name="precioUsdMayorista[<?= $idProducto ?>]" value="<?= htmlspecialchars((string)((float)$producto['precioUsdMayorista']), ENT_QUOTES, 'UTF-8') ?>" data-original="<?= htmlspecialchars((string)((float)$producto['precioUsdMayorista']), ENT_QUOTES, 'UTF-8') ?>">
                      </td>
                      <td>
                        <input type="number" step="0.01" min="0" class="form-control form-control-sm precio-input js-precio-input" name="precioCosto[<?= $idProducto ?>]" value="<?= htmlspecialchars((string)((float)$producto['precioCosto']), ENT_QUOTES, 'UTF-8') ?>" data-original="<?= htmlspecialchars((string)((float)$producto['precioCosto']), ENT_QUOTES, 'UTF-8') ?>">
                      </td>
                      <td class="text-center">
                        <?php if ((int)$producto['activo'] === 1): ?>
                          <span class="badge badge-success">Activo</span>
                        <?php else: ?>
                          <span class="badge badge-secondary">Inactivo</span>
                        <?php endif; ?>
                      </td>
                      <td class="text-center">
                        <a class="btn btn-sm btn-info" href="producto?idProducto=<?= $idProducto ?>&volver=productos_precios" title="Editar producto"><i class="fas fa-edit"></i></a>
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
    order: [[2, 'asc']],
    responsive: true,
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

  jQuery('#form-precios-masivos').on('submit', function () {
    var $btn = jQuery('#btn-guardar-precios');
    $btn.prop('disabled', true);
    $btn.html('<i class="fas fa-spinner fa-spin"></i> Guardando...');
  });

  actualizarCambiosPendientes();
});
</script>