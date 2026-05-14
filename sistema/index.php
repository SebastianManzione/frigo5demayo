<?php  include('includes.php');

// Solo admin (rol=22) puede acceder al panel principal
$_rolIndex = (int)($_SESSION['login']['rol'] ?? 0);
if ($_rolIndex !== 22) {
    alertar('Esta sección es solo para administración', 'warning');
    redireccionarLento('cajero');
    exit();
}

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

$porcentajeConStock = $totalProductos > 0 ? round(($productosConStock / $totalProductos) * 100) : 0;
$porcentajeActivos  = $totalProductos > 0 ? round(($productosActivos / $totalProductos) * 100) : 0;

// Ventas recientes
$ventasRecientes = [];
$ventasHoy       = 0;
$montoHoy        = 0;
$ventasSemana    = 0;
$montoSemana     = 0;
try {
    require __DIR__ . "/clases/conexion.php";
    $stmt = $pdo->query("SELECT v.idVenta, v.codVenta, v.fechaAlta as fecha, v.total, v.nombre as clienteNombre 
                         FROM ventas v ORDER BY v.fechaAlta DESC LIMIT 10");
    $ventasRecientes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmtHoy = $pdo->query("SELECT COUNT(*) as c, COALESCE(SUM(total),0) as m FROM ventas WHERE DATE(fechaAlta)=CURDATE()");
    $rowHoy  = $stmtHoy->fetch(PDO::FETCH_ASSOC);
    $ventasHoy  = (int)$rowHoy['c'];
    $montoHoy   = (float)$rowHoy['m'];

    $stmtSem = $pdo->query("SELECT COUNT(*) as c, COALESCE(SUM(total),0) as m FROM ventas WHERE fechaAlta >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
    $rowSem  = $stmtSem->fetch(PDO::FETCH_ASSOC);
    $ventasSemana = (int)$rowSem['c'];
    $montoSemana  = (float)$rowSem['m'];
} catch (Exception $e) {}

// Productos más vendidos
$productosMasVendidos = [];
try {
    $sql = "SELECT p.nombre, p.idProducto, p.idUnidad,
                COUNT(DISTINCT vd.idVenta) as cantVentas,
                CASE WHEN p.idUnidad = 2 THEN ROUND(SUM(vd.cantidad),2) ELSE SUM(vd.cantidad) END as totalUnidades
            FROM venta_detalle vd
            INNER JOIN productos p ON vd.idProducto = p.idProducto
            GROUP BY vd.idProducto
            ORDER BY cantVentas DESC, totalUnidades DESC
            LIMIT 5";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $productosMasVendidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {}

// Total stock en piezas
$totalStockPiezas = 0;
try {
    $res = consultar([], "SELECT COUNT(*) as total FROM producto_stock WHERE vendido = 0");
    $totalStockPiezas = $res ? intval($res[0]['total']) : 0;
} catch (Exception $e) {}

// Saludo por hora
$hora = (int)date('H');
if ($hora >= 6 && $hora < 12)       $saludo = 'Buenos días';
elseif ($hora >= 12 && $hora < 19)  $saludo = 'Buenas tardes';
else                                 $saludo = 'Buenas noches';
$nombreUsuario = $_SESSION['login']['nombre'] ?? '';

?>
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2 align-items-center">
          <div class="col-sm-7">
            <h1 class="m-0">
              <i class="fas fa-tachometer-alt mr-2 text-primary"></i>
              <?=$saludo?><?=$nombreUsuario ? ', '.htmlspecialchars($nombreUsuario) : ''?>
            </h1>
            <small class="text-muted"><?=date('l j \d\e F \d\e Y')?> &mdash; <?=$config['nombre_empresa']?></small>
          </div>
          <div class="col-sm-5">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item active">Dashboard</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        <!-- ── Accesos rápidos ───────────────────────────── -->
        <div class="row mb-1">
          <div class="col-12">
            <div class="card card-outline card-primary">
              <div class="card-header py-2">
                <h3 class="card-title"><i class="fas fa-bolt mr-1"></i> Accesos rápidos</h3>
              </div>
              <div class="card-body py-2">
                <div class="row text-center">
                  <?php
                  $accesos = [
                    ['url'=>'cajero',           'icon'=>'fas fa-cash-register', 'label'=>'Cajero',           'color'=>'success'],
                    ['url'=>'panel_central',    'icon'=>'fas fa-th-large',      'label'=>'Panel Central',    'color'=>'primary'],
                    ['url'=>'ventas',           'icon'=>'fas fa-shopping-cart', 'label'=>'Ventas',           'color'=>'danger'],
                    ['url'=>'clientes',         'icon'=>'fas fa-users',         'label'=>'Clientes',         'color'=>'info'],
                    ['url'=>'productos',        'icon'=>'fas fa-box',           'label'=>'Productos',        'color'=>'warning'],
                    ['url'=>'stock_general',    'icon'=>'fas fa-warehouse',     'label'=>'Stock',            'color'=>'secondary'],
                    ['url'=>'estadisticas_clientes','icon'=>'fas fa-chart-bar', 'label'=>'Estadísticas',     'color'=>'teal'],
                    ['url'=>'config',           'icon'=>'fas fa-cog',           'label'=>'Configuración',    'color'=>'dark'],
                  ];
                  foreach ($accesos as $ac): ?>
                  <div class="col-6 col-sm-3 col-md-3 col-lg mb-2">
                    <a href="<?=$ac['url']?>" class="btn btn-outline-<?=$ac['color']?> btn-block py-2">
                      <i class="<?=$ac['icon']?> fa-lg d-block mb-1"></i>
                      <small><?=$ac['label']?></small>
                    </a>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- ── KPIs hoy / semana ────────────────────────── -->
        <div class="row">
          <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
              <div class="inner">
                <h3><?=$ventasHoy?></h3>
                <p>Ventas de Hoy</p>
                <small>$<?=number_format($montoHoy, 2, ',', '.')?> facturado</small>
              </div>
              <div class="icon"><i class="fas fa-calendar-day"></i></div>
              <a href="ventas" class="small-box-footer">Ver ventas <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>

          <div class="col-lg-3 col-6">
            <div class="small-box bg-primary">
              <div class="inner">
                <h3><?=$ventasSemana?></h3>
                <p>Ventas Últimos 7 días</p>
                <small>$<?=number_format($montoSemana, 2, ',', '.')?> facturado</small>
              </div>
              <div class="icon"><i class="fas fa-calendar-week"></i></div>
              <a href="ventas" class="small-box-footer">Ver ventas <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>

          <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
              <div class="inner">
                <h3><?=$totalProductos?></h3>
                <p>Productos</p>
                <small><?=$productosActivos?> activos &mdash; <?=$porcentajeConStock?>% con stock</small>
              </div>
              <div class="icon"><i class="fas fa-shopping-bag"></i></div>
              <a href="productos" class="small-box-footer">Ver productos <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>

          <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
              <div class="inner">
                <h3 style="color:white"><?=$totalStockPiezas?></h3>
                <p style="color:white">Piezas en Stock</p>
                <small style="color:white"><?=$productosConStock?> productos disponibles</small>
              </div>
              <div class="icon"><i class="fas fa-cubes"></i></div>
              <a href="stock_general" class="small-box-footer" style="color:white">Ver stock <i class="fas fa-arrow-circle-right"></i></a>
            </div>
          </div>
        </div>

        <!-- ── Productos sin stock + Ventas recientes ───── -->
        <div class="row">
          <?php if (!empty($productosSinStockDetalle)): ?>
          <div class="col-md-5">
            <div class="card card-warning card-outline" id="productosSinStock">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-exclamation-triangle mr-1"></i> Sin Stock (<?=count($productosSinStockDetalle)?>)</h3>
              </div>
              <div class="card-body p-0">
                <table class="table table-sm table-striped mb-0">
                  <thead class="thead-light">
                    <tr><th>Producto</th><th class="text-center">Reponer</th></tr>
                  </thead>
                  <tbody>
                  <?php $cnt=0; foreach ($productosSinStockDetalle as $p) { if ($cnt++>=10) break; ?>
                    <tr>
                      <td><strong><?=htmlspecialchars($p['nombre'])?></strong></td>
                      <td class="text-center">
                        <a href="producto_stock_alta?idProducto=<?=$p['idProducto']?>" class="btn btn-xs btn-success" title="Agregar stock"><i class="fas fa-plus"></i></a>
                      </td>
                    </tr>
                  <?php } ?>
                  </tbody>
                </table>
                <?php if (count($productosSinStockDetalle) > 10): ?>
                  <div class="card-footer text-center text-muted py-1">
                    <small>Mostrando 10 de <?=count($productosSinStockDetalle)?></small>
                  </div>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php endif; ?>

          <div class="<?= !empty($productosSinStockDetalle) ? 'col-md-7' : 'col-md-12' ?>">
            <div class="card card-primary card-outline">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-shopping-cart mr-1"></i> Últimas Ventas</h3>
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
                      <tr><th>Cód.</th><th>Cliente</th><th>Fecha</th><th class="text-right">Total</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($ventasRecientes as $v): ?>
                      <tr>
                        <td><span class="badge badge-info">#<?=$v['codVenta']?></span></td>
                        <td><?=htmlspecialchars($v['clienteNombre'] ?? 'Sin registrar')?></td>
                        <td><small><?=date('d/m H:i', strtotime($v['fecha']))?></small></td>
                        <td class="text-right"><strong>$<?=number_format($v['total'], 2, ',', '.')?></strong></td>
                        <td class="text-center">
                          <a href="venta?idVenta=<?=$v['idVenta']?>" class="btn btn-xs btn-primary"><i class="fas fa-eye"></i></a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                    </tbody>
                  </table>
                <?php endif; ?>
              </div>
              <div class="card-footer">
                <a href="ventas" class="btn btn-sm btn-primary"><i class="fas fa-list mr-1"></i> Ver todas las ventas</a>
              </div>
            </div>
          </div>
        </div>

        <!-- ── Top 5 productos más vendidos ────────────── -->
        <?php if (!empty($productosMasVendidos)): ?>
        <div class="row">
          <div class="col-12">
            <div class="card card-success card-outline">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-trophy mr-1"></i> Top 5 Productos Más Vendidos</h3>
              </div>
              <div class="card-body">
                <div class="row">
                  <?php
                  $maxVentas = max(array_column($productosMasVendidos, 'cantVentas'));
                  $colores   = ['bg-warning','bg-info','bg-primary','bg-secondary','bg-dark'];
                  foreach ($productosMasVendidos as $idx => $pv):
                    $pct         = $maxVentas > 0 ? round(($pv['cantVentas'] / $maxVentas) * 100) : 0;
                    $colorClass  = $colores[$idx] ?? 'bg-secondary';
                    $unidadTexto = ($pv['idUnidad'] == 2) ? 'kg' : 'uds';
                    $valorMostrar = ($pv['idUnidad'] == 2)
                      ? number_format($pv['totalUnidades'], 2, ',', '.')
                      : number_format($pv['totalUnidades'], 0, ',', '.');
                  ?>
                  <div class="col-md-6 col-lg mb-3">
                    <div class="card shadow-sm h-100 mb-0">
                      <div class="card-body py-2 px-3">
                        <div class="d-flex align-items-center mb-2">
                          <span class="badge <?=$colorClass?> mr-2" style="font-size:1rem;">#<?=$idx+1?></span>
                          <span class="font-weight-bold" style="font-size:.9rem;"><?=htmlspecialchars($pv['nombre'])?></span>
                        </div>
                        <div class="progress mb-1" style="height:16px;">
                          <div class="progress-bar <?=$colorClass?>" style="width:<?=$pct?>%"><?=$pv['cantVentas']?> ventas</div>
                        </div>
                        <small class="text-muted"><i class="fas fa-cubes mr-1"></i><?=$valorMostrar?> <?=$unidadTexto?></small>
                      </div>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
        <?php endif; ?>

      </div>
    </section>
  </div>
<?php include('inc/footer.php'); ?>

