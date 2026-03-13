<?php  include('includes.php');

// Calcular estadísticas de tienda online
$totalProductos = count(getAllProductos());
$totalCategorias = count(getCategorias());
$totalUsuarios = count(getUsuarios());
$totalVentas = count(getVentas());

// Productos con/sin stock
$productosConStock = 0;
$productosSinStock = 0;
$productosActivos = 0;
$productosInactivos = 0;
$productosSinStockDetalle = [];

foreach (getAllProductos() as $prod) {
    if (tieneStockDisponible($prod['idProducto'])) {
        $productosConStock++;
    } else {
        $productosSinStock++;
        if ($prod['activo'] == 1) {
            $productosSinStockDetalle[] = $prod;
        }
    }
    
    if ($prod['activo'] == 1) {
        $productosActivos++;
    } else {
        $productosInactivos++;
    }
}

// Calcular porcentajes
$porcentajeConStock = $totalProductos > 0 ? round(($productosConStock / $totalProductos) * 100) : 0;
$porcentajeActivos = $totalProductos > 0 ? round(($productosActivos / $totalProductos) * 100) : 0;

// Ventas recientes (últimos 7 días)
$ventasRecientes = [];
try {
    $sql = "SELECT v.idVenta, v.codVenta, v.fecha, v.total, u.usuario as clienteNombre 
            FROM ventas v 
            LEFT JOIN usuarios u ON v.idUsuario = u.idUsuario 
            ORDER BY v.fecha DESC 
            LIMIT 10";
    $ventasRecientes = consultar([], $sql);
} catch (Exception $e) {}

// Productos más vendidos
$productosMasVendidos = [];
try {
    $sql = "SELECT p.nombre, p.idProducto, SUM(vd.unidades) as totalUnidades, COUNT(vd.idVentaDetalle) as cantVentas
            FROM venta_detalle vd
            INNER JOIN productos p ON vd.idProducto = p.idProducto
            GROUP BY vd.idProducto
            ORDER BY totalUnidades DESC
            LIMIT 5";
    $productosMasVendidos = consultar([], $sql);
} catch (Exception $e) {}

// Total stock en piezas
$totalStockPiezas = 0;
try {
    $sqlStock = "SELECT COUNT(*) as total FROM producto_stock WHERE vendido = 0";
    $resStock = consultar([], $sqlStock);
    $totalStockPiezas = $resStock ? intval($resStock[0]['total']) : 0;
} catch (Exception $e) {}

// Etiquetas pendientes de impresión
$etiquetasPendientes = 0;
try {
    $sqlEtiq = "SELECT COUNT(*) as total FROM producto_stock_impresion WHERE impreso IS NULL";
    $resEtiq = consultar([], $sqlEtiq);
    $etiquetasPendientes = $resEtiq ? intval($resEtiq[0]['total']) : 0;
} catch (Exception $e) {}

?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-store"></i> Dashboard - <?=$config['nombre_empresa']?></h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item active">Inicio</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- KPIs principales -->
        <div class="row">
          <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
              <div class="inner">
                <h3><?=$totalProductos?></h3>
                <p>Productos Totales</p>
                <small><?=$productosActivos?> activos | <?=$productosInactivos?> inactivos</small>
              </div>
              <div class="icon">
                <i class="fas fa-shopping-bag"></i>
              </div>
              <a href="productos" class="small-box-footer">Ver productos <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>
          
          <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
              <div class="inner">
                <h3><?=$productosConStock?></h3>
                <p>Con Stock Disponible</p>
                <small><?=$porcentajeConStock?>% del total</small>
              </div>
              <div class="icon">
                <i class="fas fa-check-circle"></i>
              </div>
              <a href="stock_general" class="small-box-footer">Ver stock <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>
          
          <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
              <div class="inner">
                <h3 style="color: white;"><?=$productosSinStock?></h3>
                <p style="color: white;">Sin Stock</p>
                <small style="color: white;">Requieren reposición</small>
              </div>
              <div class="icon">
                <i class="fas fa-exclamation-triangle"></i>
              </div>
              <a href="#productosSinStock" class="small-box-footer" style="color: white;" onclick="$('html,body').animate({scrollTop: $('#productosSinStock').offset().top - 100}, 500);">Ver detalle <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>
          
          <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
              <div class="inner">
                <h3><?=$totalVentas?></h3>
                <p>Ventas Registradas</p>
                <small><?=$totalUsuarios?> clientes</small>
              </div>
              <div class="icon">
                <i class="fas fa-shopping-cart"></i>
              </div>
              <a href="ventas" class="small-box-footer">Ver ventas <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>
        </div>
        
        <!-- Info boxes secundarios -->
        <div class="row">
          <div class="col-12 col-sm-6 col-md-3">
            <div class="info-box">
              <span class="info-box-icon bg-info elevation-1"><i class="fas fa-tags"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Categorías</span>
                <span class="info-box-number"><?=$totalCategorias?></span>
              </div>
            </div>
          </div>
          
          <div class="col-12 col-sm-6 col-md-3">
            <div class="info-box">
              <span class="info-box-icon bg-purple elevation-1"><i class="fas fa-cubes"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Piezas en Stock</span>
                <span class="info-box-number"><?=$totalStockPiezas?></span>
              </div>
            </div>
          </div>
          
          <div class="col-12 col-sm-6 col-md-3">
            <div class="info-box">
              <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-print"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Etiquetas Pendientes</span>
                <span class="info-box-number"><?=$etiquetasPendientes?></span>
                <a href="etiquetas_pendientes" class="small text-muted">Ver</a>
              </div>
            </div>
          </div>
          
          <div class="col-12 col-sm-6 col-md-3">
            <div class="info-box">
              <span class="info-box-icon bg-success elevation-1"><i class="fas fa-percentage"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Disponibilidad</span>
                <span class="info-box-number"><?=$porcentajeConStock?>%</span>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Contenido principal en dos columnas -->
        <div class="row">
          <!-- Columna izquierda: Productos sin stock -->
          <div class="col-md-6">
            <div class="card card-warning card-outline" id="productosSinStock">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-exclamation-triangle mr-2"></i>
                  Productos Sin Stock (<?=count($productosSinStockDetalle)?>)
                </h3>
              </div>
              <div class="card-body p-0">
                <?php if (empty($productosSinStockDetalle)): ?>
                  <div class="p-3 text-center text-success">
                    <i class="fas fa-check-circle fa-3x mb-2"></i>
                    <p class="mb-0"><strong>¡Excelente!</strong> Todos los productos activos tienen stock.</p>
                  </div>
                <?php else: ?>
                  <table class="table table-sm table-striped mb-0">
                    <thead class="thead-light">
                      <tr>
                        <th>Producto</th>
                        <th>Categoría</th>
                        <th class="text-center">Acción</th>
                      </tr>
                    </thead>
                    <tbody>
                    <?php 
                      $maxMostrar = 10;
                      $contador = 0;
                      foreach ($productosSinStockDetalle as $p) { 
                        if ($contador++ >= $maxMostrar) break;
                        $cat = getCategoria($p['idCategoria']);
                        $nombreCat = $cat ? $cat['nombre'] : '-';
                    ?>
                      <tr>
                        <td>
                          <strong><?=htmlspecialchars($p['nombre'])?></strong><br>
                          <small class="text-muted"><?=htmlspecialchars($p['descripcionCorta'])?></small>
                        </td>
                        <td><span class="badge badge-secondary"><?=htmlspecialchars($nombreCat)?></span></td>
                        <td class="text-center">
                          <a href="producto_stock_alta?idProducto=<?=$p['idProducto']?>" class="btn btn-sm btn-success" title="Agregar stock">
                            <i class="fas fa-plus"></i>
                          </a>
                        </td>
                      </tr>
                    <?php } ?>
                    </tbody>
                  </table>
                  <?php if (count($productosSinStockDetalle) > $maxMostrar): ?>
                    <div class="card-footer text-center">
                      <small class="text-muted">Mostrando <?=$maxMostrar?> de <?=count($productosSinStockDetalle)?> productos sin stock</small>
                    </div>
                  <?php endif; ?>
                <?php endif; ?>
              </div>
            </div>
          </div>
          
          <!-- Columna derecha: Ventas recientes -->
          <div class="col-md-6">
            <div class="card card-primary card-outline">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-shopping-cart mr-2"></i>
                  Últimas Ventas
                </h3>
              </div>
              <div class="card-body p-0">
                <?php if (empty($ventasRecientes)): ?>
                  <div class="p-3 text-center text-muted">
                    <i class="fas fa-inbox fa-3x mb-2"></i>
                    <p class="mb-0">No hay ventas registradas aún</p>
                  </div>
                <?php else: ?>
                  <table class="table table-sm table-striped mb-0">
                    <thead class="thead-light">
                      <tr>
                        <th>Código</th>
                        <th>Cliente</th>
                        <th>Fecha</th>
                        <th class="text-right">Total</th>
                        <th></th>
                      </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($ventasRecientes as $v) { ?>
                      <tr>
                        <td><span class="badge badge-info">#<?=$v['codVenta']?></span></td>
                        <td><?=htmlspecialchars($v['clienteNombre'] ?? 'Sin registrar')?></td>
                        <td><small><?=date('d/m/Y H:i', strtotime($v['fecha']))?></small></td>
                        <td class="text-right"><strong>$<?=number_format($v['total'], 2, ',', '.')?></strong></td>
                        <td class="text-center">
                          <a href="venta?idVenta=<?=$v['idVenta']?>" class="btn btn-xs btn-primary" title="Ver detalle">
                            <i class="fas fa-eye"></i>
                          </a>
                        </td>
                      </tr>
                    <?php } ?>
                    </tbody>
                  </table>
                <?php endif; ?>
              </div>
              <div class="card-footer">
                <a href="ventas" class="btn btn-sm btn-primary">
                  <i class="fas fa-list mr-1"></i> Ver todas las ventas
                </a>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Productos más vendidos -->
        <div class="row">
          <div class="col-12">
            <div class="card card-success card-outline">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-trophy mr-2"></i>
                  Top 5 Productos Más Vendidos
                </h3>
              </div>
              <div class="card-body">
                <?php if (empty($productosMasVendidos)): ?>
                  <div class="text-center text-muted py-3">
                    <i class="fas fa-chart-bar fa-3x mb-2"></i>
                    <p class="mb-0">No hay datos de ventas para mostrar</p>
                  </div>
                <?php else: ?>
                  <div class="row">
                    <?php 
                      $maxUnidades = max(array_column($productosMasVendidos, 'totalUnidades'));
                      foreach ($productosMasVendidos as $idx => $pv) { 
                        $porcentaje = $maxUnidades > 0 ? round(($pv['totalUnidades'] / $maxUnidades) * 100) : 0;
                        $colorClass = ['bg-warning', 'bg-info', 'bg-primary', 'bg-secondary', 'bg-dark'][$idx] ?? 'bg-secondary';
                    ?>
                      <div class="col-md-6 col-lg-4">
                        <div class="card shadow-sm mb-3">
                          <div class="card-body">
                            <div class="d-flex align-items-center mb-2">
                              <span class="badge <?=$colorClass?> mr-2" style="font-size: 1.2rem;">#<?=$idx+1?></span>
                              <h5 class="mb-0"><?=htmlspecialchars($pv['nombre'])?></h5>
                            </div>
                            <div class="progress mb-2" style="height: 20px;">
                              <div class="progress-bar <?=$colorClass?>" role="progressbar" style="width: <?=$porcentaje?>%" aria-valuenow="<?=$porcentaje?>" aria-valuemin="0" aria-valuemax="100">
                                <?=$pv['totalUnidades']?> unidades
                              </div>
                            </div>
                            <small class="text-muted">
                              <i class="fas fa-shopping-bag mr-1"></i><?=$pv['cantVentas']?> ventas
                            </small>
                          </div>
                        </div>
                      </div>
                    <?php } ?>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>
        
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->

        <!-- Reparto: Vehículos destacados -->
        <div class="row">
          <div class="col-12">
            <div class="card card-teal card-outline">
              <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                  <h3 class="card-title mb-0"><i class="fas fa-truck"></i> Vehículos (estado rápido)</h3><br>
                  <span class="badge badge-light border"><i class="far fa-calendar"></i> <?=date('d/m', strtotime($fdesde))?> - <?=date('d/m', strtotime($fhasta))?></span>
                  <span class="badge badge-light border"><i class="fas fa-truck"></i> <?= $idVehiculoFiltro>0 ? 'Filtrado' : 'Todos' ?></span>
                  <span class="badge badge-light border"><i class="fas fa-sort"></i> <?=ucfirst($ordenVehiculos)?></span>
                </div>
                <a href="vehiculos" class="btn btn-sm btn-teal" style="background:#20c997;color:#fff"><i class="fas fa-list"></i> Ver todos</a>
              </div>
              <div class="card-body">
                <div class="row">
                  <?php 
                  $maxVehiculos = 8;
                  $c = 0;
                  foreach ($vehiculosVM as $v) { 
                    if ($c++ >= $maxVehiculos) break; 
                    $idV = $v['idVehiculo'];
                    $disp = $v['disp'];
                    $ventasV = $v['ventas'];
                    $montoV = $v['monto'];
                    $tokenV = $v['tokenExp'];
                    $badgeClass = $disp > 20 ? 'badge-success' : ($disp > 0 ? 'badge-warning' : 'badge-secondary');
                  ?>
                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <div class="card shadow-sm" style="border-top: 3px solid <?= $disp>20?'#28a745':($disp>0?'#ffc107':'#6c757d') ?>">
                      <div class="card-body">
                        <div class="d-flex align-items-center mb-2">
                          <i class="fas fa-truck fa-2x mr-2 text-teal"></i>
                          <div>
                            <div class="h5 mb-0"><?=htmlspecialchars($v['patente'])?></div>
                            <small class="text-muted"><?=htmlspecialchars($v['descripcion'])?></small>
                          </div>
                        </div>
                        <div class="mb-2">
                          <span class="badge <?=$badgeClass?>">Disponibles: <?=$disp?></span>
                          <span class="badge badge-info">Ventas: <?=$ventasV?></span>
                          <span class="badge badge-success">$<?=number_format($montoV,0,'.',',')?></span>
                        </div>
                        <?php if ($tokenV) { ?>
                          <div class="mb-2">
                            <span class="badge badge-primary"><i class="fas fa-link"></i> Link activo hasta <?=date('d/m H:i', strtotime($tokenV))?></span>
                          </div>
                        <?php } else { ?>
                          <div class="mb-2">
                            <span class="badge badge-light"><i class="fas fa-unlink"></i> Sin link activo</span>
                          </div>
                        <?php } ?>
                        <div class="btn-group btn-group-sm d-flex" role="group">
                          <a class="btn btn-outline-secondary" href="vehiculo_stock.php?idVehiculo=<?=$idV?>" title="Stock"><i class="fas fa-box"></i></a>
                          <a class="btn btn-outline-info" href="vehiculo_generar_link.php?idVehiculo=<?=$idV?>" title="Link"><i class="fas fa-link"></i></a>
                          <a class="btn btn-outline-success" href="vehiculo_clientes.php?idVehiculo=<?=$idV?>" title="Clientes"><i class="fas fa-user-friends"></i></a>
                        </div>
                      </div>
                    </div>
                  </div>
                  <?php } ?>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Info boxes -->
        <div class="row">
          <div class="col-12 col-sm-6 col-md-3">
            <div class="info-box">
              <span class="info-box-icon bg-info elevation-1"><i class="fas fa-tags"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Categorías</span>
                <span class="info-box-number"><?=$totalCategorias?></span>
              </div>
            </div>
          </div>
          
          <div class="col-12 col-sm-6 col-md-3">
            <div class="info-box mb-3">
              <span class="info-box-icon bg-success elevation-1"><i class="fas fa-users"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Usuarios</span>
                <span class="info-box-number"><?=$totalUsuarios?></span>
              </div>
            </div>
          </div>
          
          <div class="col-12 col-sm-6 col-md-3">
            <div class="info-box mb-3">
              <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-boxes"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Stock por Pieza</span>
                <span class="info-box-number"><?=count(getStockGeneral())?></span>
              </div>
            </div>
          </div>
          
          <div class="col-12 col-sm-6 col-md-3">
            <div class="info-box mb-3">
              <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-percentage"></i></span>
              <div class="info-box-content">
                <span class="info-box-text">Disponibilidad</span>
                <span class="info-box-number"><?=$porcentajeConStock?>%</span>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Main row -->
        <div class="row">
          <!-- Left col -->
 <section class="col-12">
      <!-- Movimientos recientes del reparto -->
      <div class="row">
        <div class="col-12 col-lg-6">
          <div class="card card-outline card-secondary">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-exchange-alt"></i> Últimos movimientos de vehículos</h3>
            </div>
            <div class="card-body p-0">
              <table class="table table-sm table-striped mb-0">
                <thead class="thead-light">
                  <tr>
                    <th>Fecha</th>
                    <th>Vehículo</th>
                    <th>Tipo</th>
                    <th>Cantidad</th>
                    <th>Precio</th>
                  </tr>
                </thead>
                <tbody>
                <?php 
                  $sqlMov = "SELECT mv.fecha, mv.tipo, mv.cantidad, mv.precio, v.patente FROM movimientos_vehiculo mv INNER JOIN vehiculos v ON v.idVehiculo=mv.idVehiculo WHERE mv.fecha BETWEEN '$desdeDT' AND '$hastaDT'";
                  if ($idVehiculoFiltro>0) { $sqlMov .= " AND mv.idVehiculo=".(int)$idVehiculoFiltro; }
                  $sqlMov .= " ORDER BY mv.fecha DESC LIMIT 10";
                  $movs = consultar([], $sqlMov);
                  if (empty($movs)) { echo '<tr><td colspan=5 class="text-center text-muted">Sin movimientos recientes</td></tr>'; }
                  foreach($movs as $m){
                    $badge = $m['tipo']=='venta'?'badge-success':($m['tipo']=='carga'?'badge-info':'badge-warning');
                ?>
                  <tr>
                    <td><?=date('d/m H:i', strtotime($m['fecha']))?></td>
                    <td><?=htmlspecialchars($m['patente'])?></td>
                    <td><span class="badge <?=$badge?>"><?=htmlspecialchars($m['tipo'])?></span></td>
                    <td><?=intval($m['cantidad'])?></td>
                    <td>$<?=number_format($m['precio'],0,'.',',')?></td>
                  </tr>
                <?php } ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        <div class="col-12 col-lg-6">
          <div class="card card-outline card-success">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h3 class="card-title"><i class="fas fa-calendar-day"></i> Ventas de conductores (rango)</h3>
              <span class="badge badge-success">$<?=number_format($ventasRangoConductor['monto'],0,'.',',')?> | <?=date('d/m', strtotime($fdesde))?> - <?=date('d/m', strtotime($fhasta))?></span>
            </div>
            <div class="card-body p-0">
              <table class="table table-sm table-hover mb-0">
                <thead class="thead-light">
                  <tr>
                    <th>Hora</th>
                    <th>Vehículo</th>
                    <th>Cliente</th>
                    <th>Total</th>
                  </tr>
                </thead>
                <tbody>
                <?php 
                  $sqlVH = "SELECT vc.fecha, vc.total, vc.cliente, v.patente FROM ventas_chofer vc INNER JOIN vehiculos v ON v.idVehiculo = vc.idVehiculo WHERE vc.fecha BETWEEN '$desdeDT' AND '$hastaDT'";
                  if ($idVehiculoFiltro>0) { $sqlVH .= " AND vc.idVehiculo=".(int)$idVehiculoFiltro; }
                  $sqlVH .= " ORDER BY vc.fecha DESC LIMIT 10";
                  $vhoy = consultar([], $sqlVH);
                  if (empty($vhoy)) { echo '<tr><td colspan=4 class="text-center text-muted">Sin ventas hoy</td></tr>'; }
                  foreach($vhoy as $vh){ ?>
                  <tr>
                    <td><?=date('H:i', strtotime($vh['fecha']))?></td>
                    <td><?=htmlspecialchars($vh['patente'])?></td>
                    <td><?=htmlspecialchars($vh['cliente'])?></td>
                    <td><strong>$<?=number_format($vh['total'],0,'.',',')?></strong></td>
                  </tr>
                <?php } ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-receipt"></i> Últimas 10 Ventas</h3>
              <div class="card-tools">
                <a href="ventas" class="btn btn-sm btn-primary">
                  <i class="fas fa-list"></i> Ver todas
                </a>
              </div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="example3" class="table table-sm table-bordered table-hover table-striped">
                <thead class="bg-dark">
                <tr>
                  <th>N° Venta</th>
                  <th>Fecha</th>
                  <th>Cliente</th>
                  <th>Estado</th>
                  <th>Total</th>
                  <th style="width: 150px;">Acciones</th>
                </tr>
                </thead>
                <tbody>
                  <?php 
                  $totalVentasUltimas=0;
                  $ventas=getUlt10Ventas();
                  foreach ($ventas as $key => $value) {
                   $idVenta=$value['idVenta'];
                $total=getTotalVenta($idVenta);
                 $totalVentasUltimas+=$total;
            $usuarioVenta=getUsuario($value['idUsuario']);
  
  $estadoVenta= getEstadoVenta($value['idEstadoVenta']);
    $claseEstado='';
        $claseTr='';
    switch ($value['idEstadoVenta']) {
      case 4: 
      $claseTr='text-muted';
       $claseEstado='badge badge-danger';
        break;    
         case 2:
      $claseTr='';
       $claseEstado='badge badge-success';
        break;
   case 3:
      $claseTr='';
       $claseEstado='badge badge-secondary';
        break;
          case 1:
      $claseTr='';
       $claseEstado='badge badge-warning';
        break;  
         case 0:
      $claseTr='';
       $claseEstado='badge badge-primary';
        break;
      
      default:
        break;
    }
                   ?>
       <tr class="<?=$claseTr;?>">
                  <td><strong>#<?=$value['codVenta'];?></strong></td>
                  <td><i class="far fa-calendar-alt"></i> <?=date("d/m/Y", strtotime($value['fechaAlta']));?><br><small class="text-muted"><?=date("H:i", strtotime($value['fechaAlta']));?></small></td>
                  <td><?=$value['nombre'];?><br><small class="text-muted"><?=$usuarioVenta[0]['txtCondicionIva2']?></small></td>
                  <td><span class="<?=$claseEstado?>"><?=$estadoVenta[0]['nombre_estado'];?></span></td>
                  <td><strong>$<?=number_format($total, 2)?></strong></td>
                  <td>
                    <div class="btn-group btn-group-sm">
                      <a class="btn btn-info" href="venta?idVenta=<?=$idVenta?>" title="Ver">
                        <i class="fas fa-eye"></i>
                      </a>
                      <a class="btn btn-success" href="ventaExportaExcel?idVenta=<?=$idVenta?>" title="Exportar">
                        <i class="far fa-file-excel"></i>
                      </a>
                    </div>
                  </td>
                </tr>
                   <?php
                  } ?>
               </tbody>
               <tfoot class="bg-light">
                 <tr>
                   <th colspan="4" class="text-right">Total de últimas 10 ventas:</th>
                   <th colspan="2"><strong>$<?=number_format($totalVentasUltimas, 2)?></strong></th>
                 </tr>
               </tfoot>
              </table>
            </div>
            <!-- /.card-body -->
          </div>
          <!-- /.card -->

          <!-- /.card -->
        </div>
        <!-- /.col -->
      </div>
 </section>
          <!-- /.Left col -->
          <!-- right col (We are only adding the ID to make the widgets sortable)-->

          <!-- right col -->
        </div>
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
 <?php  include('inc/footer.php');
?>
<script>
$(document).ready(function() {



    $('#example2').DataTable( {
       stateSave: true,  "pageLength": 50,
    
      
    } );
  // Filtro de fechas con daterangepicker
  if ($('#fechaRango').length){
    var start = moment('<?=$fdesde?>','YYYY-MM-DD');
    var end = moment('<?=$fhasta?>','YYYY-MM-DD');
    function cb(s, e){
      $('#fechaRango').val(s.format('DD/MM/YYYY')+' - '+e.format('DD/MM/YYYY'));
      $('#fdesde').val(s.format('YYYY-MM-DD'));
      $('#fhasta').val(e.format('YYYY-MM-DD'));
    }
    $('#fechaRango').daterangepicker({
      startDate: start,
      endDate: end,
      locale: { format: 'DD/MM/YYYY', applyLabel: 'Aplicar', cancelLabel: 'Cancelar' },
      ranges: {
        'Hoy': [moment(), moment()],
        'Ayer': [moment().subtract(1,'days'), moment().subtract(1,'days')],
        'Últimos 7 días': [moment().subtract(6,'days'), moment()],
        'Últimos 30 días': [moment().subtract(29,'days'), moment()],
        'Este mes': [moment().startOf('month'), moment().endOf('month')],
        'Mes pasado': [moment().subtract(1,'month').startOf('month'), moment().subtract(1,'month').endOf('month')]
      }
    }, cb);
    cb(start, end);
    $('#fechaRango').on('apply.daterangepicker', function(ev, picker){
      $('#fdesde').val(picker.startDate.format('YYYY-MM-DD'));
      $('#fhasta').val(picker.endDate.format('YYYY-MM-DD'));
      $('#formFiltros').submit();
    });
    $('#idVehiculo').on('change', function(){ $('#formFiltros').submit(); });
    $('#orden').on('change', function(){ $('#formFiltros').submit(); });
  }

} );
</script>