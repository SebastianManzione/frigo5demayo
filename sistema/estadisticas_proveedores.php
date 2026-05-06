<?php include('includes.php');

$fechaDesde = $_GET['fechaDesde'] ?? date('Y-m-01');
$fechaHasta = $_GET['fechaHasta'] ?? date('Y-m-d');
$soloActivos = $_GET['soloActivos'] ?? '1';
$q = trim($_GET['q'] ?? '');

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaDesde)) {
  $fechaDesde = date('Y-m-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaHasta)) {
  $fechaHasta = date('Y-m-d');
}
if ($fechaDesde > $fechaHasta) {
  $tmp = $fechaDesde;
  $fechaDesde = $fechaHasta;
  $fechaHasta = $tmp;
}

$soloActivos = $soloActivos === '0' ? '0' : '1';

$tablaPreciosProveedorExiste = (int)(consultarNodata(
  "SELECT COUNT(*) total FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'producto_precio_proveedor'"
)[0]['total'] ?? 0) > 0;

$provTotal = 0;
$provActivos = 0;
$provConCostos = 0;
$productosConCosto = 0;
$actualizacionesCostoPeriodo = 0;
$topProveedoresCosto = [];
$ultimasActualizacionesCosto = [];

if ($tablaPreciosProveedorExiste) {
  $provWhere  = ['1=1'];
  $provParams = [];

  if ($soloActivos === '1') {
    $provWhere[] = 'p.activo = 1';
  }

  if ($q !== '') {
    $provWhere[] = 'p.nombre LIKE :q';
    $provParams[':q'] = '%' . $q . '%';
  }

  $sqlProvWhere = implode(' AND ', $provWhere);

  $provTotal  = (int)(consultar($provParams, "SELECT COUNT(*) total FROM proveedores p WHERE $sqlProvWhere")[0]['total'] ?? 0);
  $provActivos = (int)(consultar([], "SELECT COUNT(*) total FROM proveedores WHERE activo = 1")[0]['total'] ?? 0);

  $provConCostos = (int)(consultar($provParams, "
    SELECT COUNT(DISTINCT p.idProveedor) total
    FROM proveedores p
    INNER JOIN producto_precio_proveedor ppp ON ppp.idProveedor = p.idProveedor
    WHERE $sqlProvWhere
  ")[0]['total'] ?? 0);

  $productosConCosto = (int)(consultar($provParams, "
    SELECT COUNT(DISTINCT ppp.idProducto) total
    FROM producto_precio_proveedor ppp
    INNER JOIN proveedores p ON p.idProveedor = ppp.idProveedor
    WHERE $sqlProvWhere
  ")[0]['total'] ?? 0);

  $provParamsPeriodo = $provParams;
  $provParamsPeriodo[':fechaDesde'] = $fechaDesde . ' 00:00:00';
  $provParamsPeriodo[':fechaHasta'] = $fechaHasta . ' 23:59:59';

  $actualizacionesCostoPeriodo = (int)(consultar($provParamsPeriodo, "
    SELECT COUNT(*) total
    FROM producto_precio_proveedor ppp
    INNER JOIN proveedores p ON p.idProveedor = ppp.idProveedor
    WHERE $sqlProvWhere
      AND ppp.fechaModificacion BETWEEN :fechaDesde AND :fechaHasta
  ")[0]['total'] ?? 0);

  $topProveedoresCosto = consultar($provParams, "
    SELECT p.idProveedor,
           p.nombre,
           COUNT(ppp.idProducto) AS cantProductos,
           COALESCE(AVG(ppp.precio), 0) AS costoPromedio,
           MAX(ppp.fechaModificacion) AS ultimaActualizacion
    FROM proveedores p
    INNER JOIN producto_precio_proveedor ppp ON ppp.idProveedor = p.idProveedor
    WHERE $sqlProvWhere
    GROUP BY p.idProveedor, p.nombre
    ORDER BY cantProductos DESC, costoPromedio DESC
    LIMIT 20
  ");

  $ultimasActualizacionesCosto = consultar($provParamsPeriodo, "
    SELECT p.nombre AS proveedor,
           pr.nombre AS producto,
           ppp.precio,
           ppp.precioUsd,
           ppp.fechaModificacion
    FROM producto_precio_proveedor ppp
    INNER JOIN proveedores p ON p.idProveedor = ppp.idProveedor
    INNER JOIN productos pr ON pr.idProducto = ppp.idProducto
    WHERE $sqlProvWhere
      AND ppp.fechaModificacion BETWEEN :fechaDesde AND :fechaHasta
    ORDER BY ppp.fechaModificacion DESC
    LIMIT 30
  ");
}
?>
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-truck"></i> Estadísticas de Proveedores</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="proveedores">Proveedores</a></li>
            <li class="breadcrumb-item active">Estadísticas</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <div class="card card-outline card-olive mb-3">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-filter"></i> Filtros</h3>
        </div>
        <form method="get">
          <div class="card-body">
            <div class="row">
              <div class="col-md-4 mb-2">
                <label>Buscar proveedor</label>
                <input type="text" class="form-control" name="q" value="<?=htmlspecialchars($q)?>" placeholder="Nombre del proveedor">
              </div>
              <div class="col-md-2 mb-2">
                <label>Mostrar</label>
                <select class="form-control" name="soloActivos">
                  <option value="1" <?=$soloActivos === '1' ? 'selected' : ''?>>Solo activos</option>
                  <option value="0" <?=$soloActivos === '0' ? 'selected' : ''?>>Todos</option>
                </select>
              </div>
              <div class="col-md-3 mb-2">
                <label>Actualizaciones desde</label>
                <input type="date" class="form-control" name="fechaDesde" value="<?=$fechaDesde?>">
              </div>
              <div class="col-md-3 mb-2">
                <label>Actualizaciones hasta</label>
                <input type="date" class="form-control" name="fechaHasta" value="<?=$fechaHasta?>">
              </div>
            </div>
          </div>
          <div class="card-footer">
            <button type="submit" class="btn btn-olive"><i class="fas fa-search"></i> Aplicar</button>
            <a href="estadisticas_proveedores" class="btn btn-default"><i class="fas fa-undo"></i> Limpiar</a>
            <span class="ml-3 text-muted">
              Período: <strong><?=date('d/m/Y', strtotime($fechaDesde))?></strong> — <strong><?=date('d/m/Y', strtotime($fechaHasta))?></strong>
            </span>
          </div>
        </form>
      </div>

      <?php if (!$tablaPreciosProveedorExiste): ?>
        <div class="alert alert-warning">
          No se encontró la tabla <strong>producto_precio_proveedor</strong>. Ejecutá la migración de <strong>precios_especiales.sql</strong> para habilitar estas estadísticas.
        </div>
      <?php else: ?>

        <div class="row mb-3">
          <div class="col-lg-3 col-6">
            <div class="small-box bg-olive">
              <div class="inner"><h3><?=$provTotal?></h3><p>Proveedores</p></div>
              <div class="icon"><i class="fas fa-truck"></i></div>
            </div>
          </div>
          <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
              <div class="inner"><h3><?=$provActivos?></h3><p>Activos (total)</p></div>
              <div class="icon"><i class="fas fa-check-circle"></i></div>
            </div>
          </div>
          <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
              <div class="inner"><h3><?=$provConCostos?></h3><p>Con costos cargados</p></div>
              <div class="icon"><i class="fas fa-tags"></i></div>
            </div>
          </div>
          <div class="col-lg-3 col-6">
            <div class="small-box bg-primary">
              <div class="inner"><h3><?=$productosConCosto?></h3><p>Productos con costo</p></div>
              <div class="icon"><i class="fas fa-boxes"></i></div>
            </div>
          </div>
        </div>

        <div class="row mb-3">
          <div class="col-md-4">
            <div class="info-box bg-light">
              <span class="info-box-icon bg-warning"><i class="fas fa-clock"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Actualizaciones de costo en el período</span>
                <span class="info-box-number"><?=number_format($actualizacionesCostoPeriodo, 0, '.', ',')?></span>
              </div>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-lg-5">
            <div class="card card-outline card-info">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-trophy"></i> Top proveedores por cantidad de productos</h3>
              </div>
              <div class="card-body table-responsive p-0" style="max-height: 520px;">
                <table class="table table-sm table-hover table-striped mb-0">
                  <thead class="thead-dark">
                    <tr>
                      <th>#</th>
                      <th>Proveedor</th>
                      <th class="text-right">Productos</th>
                      <th class="text-right">Costo prom.</th>
                      <th class="text-right">Última act.</th>
                    </tr>
                  </thead>
                  <tbody>
                  <?php if (empty($topProveedoresCosto)): ?>
                    <tr><td colspan="5" class="text-center text-muted">No hay costos cargados para la selección actual.</td></tr>
                  <?php else: ?>
                    <?php foreach ($topProveedoresCosto as $i => $prov): ?>
                      <tr>
                        <td><?=($i + 1)?></td>
                        <td><?=htmlspecialchars($prov['nombre'])?></td>
                        <td class="text-right"><?=number_format((int)$prov['cantProductos'], 0, '.', ',')?></td>
                        <td class="text-right">$<?=number_format((float)$prov['costoPromedio'], 2, '.', ',')?></td>
                        <td class="text-right text-muted" style="font-size:0.85em;">
                          <?=!empty($prov['ultimaActualizacion']) ? date('d/m/Y', strtotime($prov['ultimaActualizacion'])) : '-'?>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="col-lg-7">
            <div class="card card-outline card-secondary">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-history"></i> Últimas actualizaciones de costos en el período</h3>
              </div>
              <div class="card-body table-responsive p-0" style="max-height: 520px;">
                <table class="table table-sm table-hover table-striped mb-0">
                  <thead class="thead-dark">
                    <tr>
                      <th>Fecha</th>
                      <th>Proveedor</th>
                      <th>Producto</th>
                      <th class="text-right">Costo $</th>
                      <th class="text-right">USD</th>
                    </tr>
                  </thead>
                  <tbody>
                  <?php if (empty($ultimasActualizacionesCosto)): ?>
                    <tr><td colspan="5" class="text-center text-muted">No hay registros de costos en el período seleccionado.</td></tr>
                  <?php else: ?>
                    <?php foreach ($ultimasActualizacionesCosto as $fila): ?>
                      <tr>
                        <td><?=date('d/m/Y H:i', strtotime($fila['fechaModificacion']))?></td>
                        <td><?=htmlspecialchars($fila['proveedor'])?></td>
                        <td><?=htmlspecialchars($fila['producto'])?></td>
                        <td class="text-right">$<?=number_format((float)$fila['precio'], 2, '.', ',')?></td>
                        <td class="text-right">
                          <?=($fila['precioUsd'] !== null && $fila['precioUsd'] !== '')
                            ? '$' . number_format((float)$fila['precioUsd'], 2, '.', ',')
                            : '-'?>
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

      <?php endif; ?>
    </div>
  </section>
</div>
<?php include('inc/footer.php'); ?>
