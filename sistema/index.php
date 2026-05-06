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
$mostrarProductosSinStock = false;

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

// Ventas recientes
$ventasRecientes = [];
try {
    require __DIR__ . "/clases/conexion.php";
    $sql = "SELECT v.idVenta, v.codVenta, v.fechaAlta as fecha, v.total, v.nombre as clienteNombre 
            FROM ventas v 
            ORDER BY v.fechaAlta DESC 
            LIMIT 10";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $ventasRecientes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Error silencioso
}

// Productos más vendidos
$productosMasVendidos = [];
try {
    require __DIR__ . "/clases/conexion.php";
    $sql = "SELECT 
                p.nombre, 
                p.idProducto, 
                p.idUnidad,
                COUNT(DISTINCT vd.idVenta) as cantVentas,
                CASE 
                    WHEN p.idUnidad = 2 THEN ROUND(SUM(vd.cantidad), 2)
                    ELSE SUM(vd.cantidad)
                END as totalUnidades
            FROM venta_detalle vd
            INNER JOIN productos p ON vd.idProducto = p.idProducto
            GROUP BY vd.idProducto
            ORDER BY cantVentas DESC, totalUnidades DESC
            LIMIT 5";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $productosMasVendidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Error silencioso
}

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
          
          <?php if ($mostrarProductosSinStock): ?>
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
          <?php endif; ?>
          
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
          <?php if ($mostrarProductosSinStock): ?>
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
          <?php endif; ?>
          
          <!-- Columna derecha: Ventas recientes -->
          <div class="<?= $mostrarProductosSinStock ? 'col-md-6' : 'col-md-12' ?>">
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
                      $maxVentas = max(array_column($productosMasVendidos, 'cantVentas'));
                      foreach ($productosMasVendidos as $idx => $pv) { 
                        $porcentaje = $maxVentas > 0 ? round(($pv['cantVentas'] / $maxVentas) * 100) : 0;
                        $colorClass = ['bg-warning', 'bg-info', 'bg-primary', 'bg-secondary', 'bg-dark'][$idx] ?? 'bg-secondary';
                        $unidadTexto = ($pv['idUnidad'] == 2) ? 'kg' : 'unidades';
                        $valorMostrar = ($pv['idUnidad'] == 2) ? number_format($pv['totalUnidades'], 2, ',', '.') : number_format($pv['totalUnidades'], 0, ',', '.');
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
                                <?=$pv['cantVentas']?> ventas
                              </div>
                            </div>
                            <small class="text-muted">
                              <i class="fas fa-weight mr-1"></i><?=$valorMostrar?> <?=$unidadTexto?>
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
 <?php  include('inc/footer.php'); ?>
