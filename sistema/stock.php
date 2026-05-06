<?php include('includes.php');

asegurarEstructuraStockUbicaciones();

$ubicaciones = getUbicacionesStock();
$resumenUbicaciones = getResumenIngresadoPorUbicacion();
$ingresosRecientes = getIngresosMercaderiaRecientes(8);
$stockGeneral = getStockGeneralAll();

$cantidadUbicaciones = is_array($ubicaciones) ? count($ubicaciones) : 0;
$cantidadDepositos = 0;
$cantidadSucursales = 0;
foreach ($ubicaciones as $ubicacion) {
    if (($ubicacion['tipo'] ?? '') === 'deposito') {
        $cantidadDepositos++;
    }
    if (($ubicacion['tipo'] ?? '') === 'sucursal') {
        $cantidadSucursales++;
    }
}

$totalPiezas = is_array($stockGeneral) ? count($stockGeneral) : 0;
$piezasDisponibles = 0;
$piezasVendidas = 0;
$pesoDisponible = 0;
foreach ($stockGeneral as $pieza) {
    $vendido = isset($pieza['vendido']) ? (int)$pieza['vendido'] : 0;
    if ($vendido === 1) {
        $piezasVendidas++;
        continue;
    }
    $piezasDisponibles++;
    $pesoDisponible += (float)($pieza['unidades'] ?? 0);
}

$topUbicacion = null;
if (!empty($resumenUbicaciones)) {
    $topUbicacion = $resumenUbicaciones[0];
    foreach ($resumenUbicaciones as $fila) {
        if ((float)($fila['cantidadTotal'] ?? 0) > (float)($topUbicacion['cantidadTotal'] ?? 0)) {
            $topUbicacion = $fila;
        }
    }
}
?>

<style>
.stock-kpi-card .inner h3 {
  font-size: 2rem;
}
.stock-quick-card {
  border-radius: 12px;
  overflow: hidden;
}
.stock-quick-card .small-box-footer {
  font-weight: 600;
}
.stock-chip {
  display: inline-flex;
  align-items: center;
  padding: .35rem .65rem;
  border-radius: 999px;
  background: #f4f6f9;
  color: #495057;
  font-size: .85rem;
  font-weight: 600;
  margin-right: .5rem;
  margin-bottom: .5rem;
}
.stock-list-clean {
  list-style: none;
  padding-left: 0;
  margin-bottom: 0;
}
.stock-list-clean li {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: .65rem 0;
  border-bottom: 1px solid rgba(0,0,0,.08);
}
.stock-list-clean li:last-child {
  border-bottom: 0;
}
.stock-muted {
  color: #6c757d;
}
</style>

<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-warehouse mr-2"></i>Panel de Stock</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item active">Stock</li>
          </ol>
        </div>
      </div>
      <div class="d-flex flex-wrap align-items-center justify-content-between">
        <div class="mb-2">
          <span class="stock-chip"><i class="fas fa-map-marker-alt mr-2"></i><?=$cantidadUbicaciones?> ubicaciones activas</span>
          <span class="stock-chip"><i class="fas fa-boxes mr-2"></i><?=$piezasDisponibles?> piezas disponibles</span>
          <span class="stock-chip"><i class="fas fa-weight mr-2"></i><?=number_format($pesoDisponible, 2, ',', '.')?> kg disponibles</span>
        </div>
        <div class="mb-2">
          <a href="pasaje_stock_sucursales" class="btn btn-success mr-2"><i class="fas fa-exchange-alt mr-1"></i> Transferir</a>
          <a href="stock_general" class="btn btn-warning mr-2"><i class="fas fa-boxes mr-1"></i> Historico por pieza</a>
          <a href="stock_movimientos_reporte" class="btn btn-info"><i class="fas fa-balance-scale mr-1"></i> Entradas/Salidas</a>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-lg-3 col-md-6">
          <div class="small-box bg-primary stock-kpi-card">
            <div class="inner">
              <h3><?=$cantidadDepositos?></h3>
              <p>Depósitos activos</p>
            </div>
            <div class="icon"><i class="fas fa-warehouse"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-md-6">
          <div class="small-box bg-info stock-kpi-card">
            <div class="inner">
              <h3><?=$cantidadSucursales?></h3>
              <p>Sucursales sincronizadas</p>
            </div>
            <div class="icon"><i class="fas fa-store"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-md-6">
          <div class="small-box bg-success stock-kpi-card">
            <div class="inner">
              <h3><?=$piezasDisponibles?></h3>
              <p>Piezas disponibles</p>
            </div>
            <div class="icon"><i class="fas fa-check-circle"></i></div>
          </div>
        </div>
        <div class="col-lg-3 col-md-6">
          <div class="small-box bg-warning stock-kpi-card">
            <div class="inner">
              <h3><?=$piezasVendidas?></h3>
              <p>Piezas vendidas</p>
            </div>
            <div class="icon"><i class="fas fa-receipt"></i></div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-xl-8">
          <div class="row">
            <div class="col-lg-6 col-md-6">
              <div class="small-box bg-success stock-quick-card">
                <div class="inner">
                  <h4>Pasaje entre ubicaciones</h4>
                  <p>Mover stock entre sucursales y depósitos con trazabilidad.</p>
                </div>
                <div class="icon"><i class="fas fa-exchange-alt"></i></div>
                <a href="pasaje_stock_sucursales" class="small-box-footer">Ir al módulo <i class="fas fa-arrow-circle-right"></i></a>
              </div>
            </div>
            <div class="col-lg-6 col-md-6">
              <div class="small-box bg-warning stock-quick-card">
                <div class="inner">
                  <h4>Stock general</h4>
                  <p>Auditar piezas con costo, ultima ubicacion y salida asociada.</p>
                </div>
                <div class="icon"><i class="fas fa-boxes"></i></div>
                <a href="stock_general" class="small-box-footer">Ir al módulo <i class="fas fa-arrow-circle-right"></i></a>
              </div>
            </div>
            <div class="col-lg-6 col-md-6">
              <div class="small-box bg-info stock-quick-card">
                <div class="inner">
                  <h4>Entradas y salidas</h4>
                  <p>Reporte unificado con costo, venta y margen bruto.</p>
                </div>
                <div class="icon"><i class="fas fa-balance-scale"></i></div>
                <a href="stock_movimientos_reporte" class="small-box-footer">Ir al módulo <i class="fas fa-arrow-circle-right"></i></a>
              </div>
            </div>
          </div>
        </div>

        <div class="col-xl-4">
          <div class="card card-outline card-primary">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-sitemap mr-2"></i>Resumen operativo</h3>
            </div>
            <div class="card-body">
              <?php if ($topUbicacion): ?>
                <div class="mb-3">
                  <div class="text-muted text-uppercase small">Ubicación con mayor volumen</div>
                  <div class="h5 mb-1"><?=ucfirst($topUbicacion['tipo'])?> - <?=$topUbicacion['nombre']?></div>
                  <div class="stock-muted"><?=number_format((float)($topUbicacion['cantidadTotal'] ?? 0), 3, ',', '.')?> unidades registradas</div>
                </div>
              <?php endif; ?>
              <ul class="stock-list-clean">
                <li><span>Total de ubicaciones</span><strong><?=$cantidadUbicaciones?></strong></li>
                <li><span>Total de piezas históricas</span><strong><?=$totalPiezas?></strong></li>
                <li><span>Disponibles</span><strong><?=$piezasDisponibles?></strong></li>
                <li><span>Vendidas</span><strong><?=$piezasVendidas?></strong></li>
              </ul>
            </div>
          </div>

          <div class="card card-outline card-secondary">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-truck-loading mr-2"></i>Otras vistas</h3>
            </div>
            <div class="card-body p-0">
              <div class="list-group list-group-flush">
                <a href="vehiculo_stock" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                  <span><i class="fas fa-truck mr-2 text-secondary"></i>Stock por vehículo</span>
                  <i class="fas fa-angle-right"></i>
                </a>
                <a href="producto_stock_alta" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                  <span><i class="fas fa-tag mr-2 text-primary"></i>Alta de pieza</span>
                  <i class="fas fa-angle-right"></i>
                </a>
                <a href="vehiculo_stock_alta" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                  <span><i class="fas fa-dolly mr-2 text-success"></i>Asignar a vehículo</span>
                  <i class="fas fa-angle-right"></i>
                </a>
                <a href="stock_movimientos_reporte" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                  <span><i class="fas fa-balance-scale mr-2 text-info"></i>Reporte Entradas/Salidas</span>
                  <i class="fas fa-angle-right"></i>
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-lg-5">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-map-marker-alt mr-2"></i>Stock por ubicación</h3>
            </div>
            <div class="card-body table-responsive p-0">
              <table class="table table-hover mb-0">
                <thead>
                  <tr>
                    <th>Tipo</th>
                    <th>Nombre</th>
                    <th>Productos</th>
                    <th>Cantidad</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($resumenUbicaciones)): ?>
                    <tr><td colspan="4" class="text-center text-muted">No hay ubicaciones cargadas.</td></tr>
                  <?php else: ?>
                    <?php foreach ($resumenUbicaciones as $fila): ?>
                      <tr>
                        <td><?=ucfirst($fila['tipo'])?></td>
                        <td><?=$fila['nombre']?></td>
                        <td><?=intval($fila['productos'] ?? 0)?></td>
                        <td><?=number_format((float)($fila['cantidadTotal'] ?? 0), 3, ',', '.')?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <div class="col-lg-7">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-history mr-2"></i>Últimos ingresos</h3>
            </div>
            <div class="card-body table-responsive p-0">
              <table class="table table-striped table-hover mb-0">
                <thead>
                  <tr>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th>Ubicación</th>
                    <th>Tipo</th>
                    <th>Cantidad</th>
                    <th>Usuario</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($ingresosRecientes)): ?>
                    <tr><td colspan="6" class="text-center text-muted">Todavía no se registraron ingresos.</td></tr>
                  <?php else: ?>
                    <?php foreach ($ingresosRecientes as $ingreso): ?>
                      <tr>
                        <td><?=date('d/m/Y H:i', strtotime($ingreso['fechaAlta']))?></td>
                        <td><?=$ingreso['producto']?></td>
                        <td><?=ucfirst($ingreso['tipoUbicacion'])?> - <?=$ingreso['ubicacion']?></td>
                        <td><?=ucfirst($ingreso['tipoStock'])?></td>
                        <td><?=number_format((float)$ingreso['cantidad'], 3, ',', '.')?></td>
                        <td><?=$ingreso['usuarioNombre']?></td>
                      </tr>
                      <?php if (!empty($ingreso['detalle'])): ?>
                        <tr>
                          <td colspan="6" class="text-muted small py-1 px-3"><?=$ingreso['detalle']?></td>
                        </tr>
                      <?php endif; ?>
                    <?php endforeach; ?>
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

<?php include('inc/footer.php'); ?>
