<?php 
include('includes.php');

// Filtros
$fechaDesde = isset($_GET['desde']) ? trim((string)$_GET['desde']) : '';
$fechaHasta = isset($_GET['hasta']) ? trim((string)$_GET['hasta']) : '';
$idVehiculoFiltro = isset($_GET['idVehiculo']) ? intval($_GET['idVehiculo']) : 0;
$idConductorFiltro = isset($_GET['idConductor']) ? intval($_GET['idConductor']) : 0;

// Construir query base
$where = [];
$params = [];

if ($fechaDesde) {
    $where[] = "vc.fecha >= :fechaDesde";
    $params['fechaDesde'] = $fechaDesde . ' 00:00:00';
}
if ($fechaHasta) {
    $where[] = "vc.fecha <= :fechaHasta";
    $params['fechaHasta'] = $fechaHasta . ' 23:59:59';
}
if ($idVehiculoFiltro > 0) {
    $where[] = "vc.idVehiculo = :idVehiculo";
    $params['idVehiculo'] = $idVehiculoFiltro;
}
if ($idConductorFiltro > 0) {
    $where[] = "vc.idUsuarioChofer = :idConductor";
    $params['idConductor'] = $idConductorFiltro;
}

$whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

// Obtener ventas
$sql = "
    SELECT 
        vc.idVentaConductor,
        vc.fecha,
        vc.cliente,
        vc.total,
        vc.nota,
      vc.origen,
      vc.venta_id_balmanz,
      vc.numero_venta_balmanz,
      v.patente,
      v.descripcion as vehiculoDesc,
      u.nombre as conductorNombre
    FROM ventas_chofer vc
    LEFT JOIN vehiculos v ON v.idVehiculo = vc.idVehiculo
    LEFT JOIN usuario u ON u.idUsuario = vc.idUsuarioChofer
    {$whereClause}
    ORDER BY vc.fecha DESC
";

$ventas = consultar($params, $sql);

foreach ($ventas as &$venta) {
    $venta['detalle'] = consultar(['idVentaConductor' => $venta['idVentaConductor']], "
      SELECT 
        vcd.cantidad,
        vcd.precio,
        vcd.subtotal,
        COALESCE(NULLIF(vcd.nombre_producto, ''), p.nombre, 'Producto') as productoNombre,
        COALESCE(
          NULLIF(vcd.codigo_producto, ''),
          CASE
            WHEN p.idProducto IS NOT NULL THEN CONCAT(LPAD(COALESCE(p.codProd, 0), 4, '0'), '-', LPAD(COALESCE(p.codSubProd, 0), 4, '0'))
            ELSE ''
          END,
          ''
        ) as productoCodigo
      FROM detalle_venta_chofer vcd
      LEFT JOIN productos p ON p.idProducto = vcd.idProducto
      WHERE vcd.idVentaConductor = :idVentaConductor
    ");
}
unset($venta);

// Estadísticas del período
$sqlStats = "
    SELECT 
        COUNT(*) as cantidadVentas,
        COALESCE(SUM(total), 0) as montoTotal
    FROM ventas_chofer vc
    {$whereClause}
";
$stats = consultar($params, $sqlStats);
$stats = $stats[0] ?? ['cantidadVentas' => 0, 'montoTotal' => 0];

// Obtener vehículos y conductores para filtros
$vehiculos = get('vehiculos');
$conductores = consultar([], "SELECT DISTINCT u.idUsuario, u.nombre FROM ventas_chofer vc LEFT JOIN usuario u ON u.idUsuario = vc.idUsuarioChofer WHERE vc.idUsuarioChofer IS NOT NULL ORDER BY u.nombre");

?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
      <div class="col-sm-6">
        <h1 class="m-0"><i class="fas fa-shopping-cart"></i> Consulta de Ventas de Choferes</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index.php">Inicio</a></li>
              <li class="breadcrumb-item active">Ventas Choferes</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Estadísticas -->
        <div class="row">
          <div class="col-lg-6 col-6">
            <div class="small-box bg-info">
              <div class="inner">
                <h3><?=$stats['cantidadVentas']?></h3>
                <p>Ventas en el período</p>
              </div>
              <div class="icon">
                <i class="fas fa-receipt"></i>
              </div>
            </div>
          </div>
          <div class="col-lg-6 col-6">
            <div class="small-box bg-success">
              <div class="inner">
                <h3>$<?=number_format($stats['montoTotal'], 0, '.', ',')?></h3>
                <p>Total facturado</p>
              </div>
              <div class="icon">
                <i class="fas fa-dollar-sign"></i>
              </div>
            </div>
          </div>
        </div>

        <!-- Filtros -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-filter"></i> Filtros de búsqueda</h3>
          </div>
          <div class="card-body">
            <form method="GET" action="">
              <div class="alert alert-light border">
                <i class="fas fa-info-circle"></i> Si no cargás fechas, la consulta muestra todo el histórico de ventas de reparto.
              </div>
              <div class="row">
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="desde">Desde:</label>
                    <input type="date" class="form-control" id="desde" name="desde" value="<?=$fechaDesde?>">
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="hasta">Hasta:</label>
                    <input type="date" class="form-control" id="hasta" name="hasta" value="<?=$fechaHasta?>">
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="idVehiculo">Vehículo:</label>
                    <select class="form-control" id="idVehiculo" name="idVehiculo">
                      <option value="0">Todos</option>
                      <?php foreach ($vehiculos as $v): ?>
                        <option value="<?=$v['idVehiculo']?>" <?=$idVehiculoFiltro == $v['idVehiculo'] ? 'selected' : ''?>>
                          <?=$v['patente']?> - <?=$v['descripcion']?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="idConductor">Chofer:</label>
                    <select class="form-control" id="idConductor" name="idConductor">
                      <option value="0">Todos</option>
                      <?php foreach ($conductores as $c): ?>
                        <option value="<?=$c['idUsuario']?>" <?=$idConductorFiltro == $c['idUsuario'] ? 'selected' : ''?>>
                          <?=htmlspecialchars($c['nombre'])?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
              </div>
              <div class="row">
                <div class="col-12">
                  <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
                  <a href="?" class="btn btn-secondary"><i class="fas fa-eraser"></i> Limpiar</a>
                </div>
              </div>
            </form>
          </div>
        </div>

        <!-- Tabla de ventas -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title"><i class="fas fa-list"></i> Listado de Ventas</h3>
            <div class="card-tools">
              <span class="badge badge-info"><?=count($ventas)?> registros</span>
            </div>
          </div>
          <div class="card-body">
            <?php if (count($ventas) > 0): ?>
            <table id="tablaVentas" class="table table-bordered table-hover table-striped">
              <thead>
                <tr>
                  <th style="width:5%;">#</th>
                  <th style="width:12%;">Fecha</th>
                  <th style="width:15%;">Vehículo</th>
                  <th style="width:15%;">Chofer</th>
                  <th style="width:20%;">Cliente</th>
                  <th style="width:10%;">Total</th>
                  <th style="width:18%;">Nota</th>
                  <th style="width:5%;">Detalle</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($ventas as $venta): 
                  $idVenta = $venta['idVentaConductor'];
                  $fecha = date('d/m/Y H:i', strtotime($venta['fecha']));
                  $vehiculoTexto = trim((string)($venta['patente'] ?? ''));
                  $vehiculoDesc = trim((string)($venta['vehiculoDesc'] ?? ''));
                  $vehiculo = htmlspecialchars(trim($vehiculoTexto . ($vehiculoDesc !== '' ? ' - ' . $vehiculoDesc : '')) ?: 'Vehículo sin referencia');
                  $conductor = htmlspecialchars($venta['conductorNombre'] ?? 'Sin asignar');
                  $cliente = htmlspecialchars($venta['cliente'] ?? 'Cliente directo');
                  $total = number_format($venta['total'], 2, '.', ',');
                  $nota = htmlspecialchars($venta['nota'] ?? '');
                  $origen = trim((string)($venta['origen'] ?? 'manual'));
                  $ventaBalmanz = intval($venta['numero_venta_balmanz'] ?? 0) > 0
                    ? 'Balmanz #' . intval($venta['numero_venta_balmanz'])
                    : trim((string)($venta['venta_id_balmanz'] ?? ''));
                ?>
                <tr>
                  <td class="text-center"><strong><?=$idVenta?></strong></td>
                  <td><?=$fecha?></td>
                  <td><?=$vehiculo?></td>
                  <td><?=$conductor?></td>
                  <td><?=$cliente?></td>
                  <td class="text-right"><strong>$<?=$total?></strong></td>
                  <td><small><?=$nota ?: ($ventaBalmanz !== '' ? htmlspecialchars($ventaBalmanz . ' · ' . $origen) : htmlspecialchars($origen))?></small></td>
                  <td class="text-center">
                    <button type="button" class="btn btn-sm btn-info" data-toggle="modal" data-target="#detalleModal<?=$idVenta?>">
                      <i class="fas fa-eye"></i>
                    </button>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr>
                  <th>#</th>
                  <th>Fecha</th>
                  <th>Vehículo</th>
                  <th>Chofer</th>
                  <th>Cliente</th>
                  <th>Total</th>
                  <th>Nota</th>
                  <th>Detalle</th>
                </tr>
              </tfoot>
            </table>
            <?php foreach ($ventas as $venta): 
              $idVenta = $venta['idVentaConductor'];
              $fecha = date('d/m/Y H:i', strtotime($venta['fecha']));
              $vehiculoTexto = trim((string)($venta['patente'] ?? ''));
              $vehiculoDesc = trim((string)($venta['vehiculoDesc'] ?? ''));
              $vehiculo = htmlspecialchars(trim($vehiculoTexto . ($vehiculoDesc !== '' ? ' - ' . $vehiculoDesc : '')) ?: 'Vehículo sin referencia');
              $conductor = htmlspecialchars($venta['conductorNombre'] ?? 'Sin asignar');
              $cliente = htmlspecialchars($venta['cliente'] ?? 'Cliente directo');
              $total = number_format($venta['total'], 2, '.', ',');
              $nota = htmlspecialchars($venta['nota'] ?? '');
              $detalle = $venta['detalle'] ?? [];
            ?>
            <div class="modal fade" id="detalleModal<?=$idVenta?>" tabindex="-1" role="dialog">
              <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-shopping-bag"></i> Detalle de Venta #<?=$idVenta?></h5>
                    <button type="button" class="close" data-dismiss="modal">
                      <span>&times;</span>
                    </button>
                  </div>
                  <div class="modal-body">
                    <div class="mb-3">
                      <strong>Vehículo:</strong> <?=$vehiculo?><br>
                      <strong>Chofer:</strong> <?=$conductor?><br>
                      <strong>Cliente:</strong> <?=$cliente?><br>
                      <strong>Fecha:</strong> <?=$fecha?>
                    </div>
                    <table class="table table-sm table-bordered">
                      <thead>
                        <tr class="bg-light">
                          <th>Código</th>
                          <th>Producto</th>
                          <th>Cantidad</th>
                          <th>Precio Unit.</th>
                          <th>Subtotal</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($detalle as $item): ?>
                        <tr>
                          <td><?=htmlspecialchars($item['productoCodigo'] ?? '')?></td>
                          <td><?=htmlspecialchars($item['productoNombre'] ?? '')?></td>
                          <td><?=number_format($item['cantidad'], 2)?></td>
                          <td>$<?=number_format($item['precio'], 2, '.', ',')?></td>
                          <td class="text-right"><strong>$<?=number_format($item['subtotal'], 2, '.', ',')?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                      </tbody>
                      <tfoot>
                        <tr class="bg-light">
                          <td colspan="4" class="text-right"><strong>TOTAL:</strong></td>
                          <td class="text-right"><strong>$<?=$total?></strong></td>
                        </tr>
                      </tfoot>
                    </table>
                    <?php if ($nota): ?>
                    <div class="alert alert-info">
                      <strong>Nota:</strong> <?=$nota?>
                    </div>
                    <?php endif; ?>
                  </div>
                  <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
                  </div>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div class="alert alert-warning">
              <i class="fas fa-info-circle"></i> No se encontraron ventas en el período seleccionado
            </div>
            <?php endif; ?>
          </div>
        </div>

      </div>
    </section>
  </div>

  <script>
    $(function () {
      // Inicializar DataTable
      $("#tablaVentas").DataTable({
        "responsive": true,
        "lengthChange": true,
        "autoWidth": false,
        "pageLength": 25,
        "order": [[0, "desc"]],
        "language": {
          "url": "//cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json"
        },
        "buttons": [
          {
            extend: 'copy',
            text: '<i class="fas fa-copy"></i> Copiar',
            className: 'btn btn-sm btn-secondary'
          },
          {
            extend: 'csv',
            text: '<i class="fas fa-file-csv"></i> CSV',
            className: 'btn btn-sm btn-info'
          },
          {
            extend: 'excel',
            text: '<i class="fas fa-file-excel"></i> Excel',
            className: 'btn btn-sm btn-success'
          },
          {
            extend: 'print',
            text: '<i class="fas fa-print"></i> Imprimir',
            className: 'btn btn-sm btn-primary'
          }
        ]
      }).buttons().container().appendTo('#tablaVentas_wrapper .col-md-6:eq(0)');
    });
  </script>

 <?php include('inc/footer.php'); ?>
