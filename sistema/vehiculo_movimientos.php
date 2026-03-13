<?php include('includes.php');

if (isset($_GET['idVehiculo'])) {
    $idVehiculo = $_GET['idVehiculo'];
} else {
    alertarNew('Error', 'Debe seleccionar un vehículo', 'danger');
    redireccionarLento('vehiculos');
    exit();
}

$vehiculo = get('vehiculos', $idVehiculo, 'idVehiculo');

if (count($vehiculo) != 1) {
    alertarNew('Error', 'Vehículo no encontrado', 'danger');
    redireccionarLento('vehiculos');
    exit();
}

$vehiculo = $vehiculo[0];

// Obtener filtros
$fechaDesde = $_GET['fechaDesde'] ?? date('Y-m-01'); // Primer día del mes
$fechaHasta = $_GET['fechaHasta'] ?? date('Y-m-d'); // Hoy

// Obtener movimientos
$movimientos = getMovimientosVehiculo($idVehiculo, $fechaDesde . ' 00:00:00', $fechaHasta . ' 23:59:59');
?>

<!-- Content Wrapper -->
<div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-history"></i> Historial de Movimientos
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index">Inicio</a></li>
                        <li class="breadcrumb-item"><a href="vehiculos">Vehículos</a></li>
                        <li class="breadcrumb-item active">Movimientos</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">

            <!-- Filtros -->
            <div class="row">
                <div class="col-12">
                    <div class="card card-info card-outline collapsed-card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-filter"></i> Filtros de Búsqueda</h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-tool" data-card-widget="collapse">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <form method="get" class="form-inline">
                                <input type="hidden" name="idVehiculo" value="<?= $idVehiculo ?>">
                                
                                <div class="form-group mr-3">
                                    <label class="mr-2">Desde:</label>
                                    <input type="date" 
                                           name="fechaDesde" 
                                           class="form-control" 
                                           value="<?= $fechaDesde ?>">
                                </div>
                                
                                <div class="form-group mr-3">
                                    <label class="mr-2">Hasta:</label>
                                    <input type="date" 
                                           name="fechaHasta" 
                                           class="form-control" 
                                           value="<?= $fechaHasta ?>">
                                </div>
                                
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Buscar
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabla de Movimientos -->
            <div class="row">
                <div class="col-12">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-truck"></i> Movimientos de <?= $vehiculo['patente'] ?>
                            </h3>
                            <div class="card-tools">
                                <span class="badge badge-info">
                                    <?= count($movimientos) ?> registros
                                </span>
                            </div>
                        </div>

                        <div class="card-body">
                            <?php if (empty($movimientos)) { ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-info-circle"></i>
                                    No hay movimientos en el rango de fechas seleccionado.
                                </div>
                            <?php } else { ?>
                                <table id="tablaMovimientos" class="table table-sm table-striped table-hover">
                                    <thead class="thead-dark">
                                        <tr>
                                            <th>Fecha</th>
                                            <th>Tipo</th>
                                            <th>Producto</th>
                                            <th>Cantidad</th>
                                            <th>Precio</th>
                                            <th>Total</th>
                                            <th>Usuario</th>
                                            <th>Nota</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        foreach ($movimientos as $mov) {
                                            $fecha = date('d/m/Y H:i', strtotime($mov['fecha']));
                                            $total = $mov['cantidad'] * $mov['precio'];
                                            
                                            // Colores por tipo
                                            $tipoBadge = '';
                                            $tipoIcono = '';
                                            switch ($mov['tipo']) {
                                                case 'carga':
                                                    $tipoBadge = 'badge-success';
                                                    $tipoIcono = 'fa-arrow-down';
                                                    break;
                                                case 'devolucion':
                                                    $tipoBadge = 'badge-warning';
                                                    $tipoIcono = 'fa-undo';
                                                    break;
                                                case 'venta':
                                                    $tipoBadge = 'badge-info';
                                                    $tipoIcono = 'fa-shopping-cart';
                                                    break;
                                            }
                                        ?>
                                            <tr>
                                                <td><?= $fecha ?></td>
                                                <td>
                                                    <span class="badge <?= $tipoBadge ?>">
                                                        <i class="fas <?= $tipoIcono ?>"></i>
                                                        <?= ucfirst($mov['tipo']) ?>
                                                    </span>
                                                </td>
                                                <td><?= $mov['nombreProducto'] ?></td>
                                                <td><?= number_format($mov['cantidad'], 3) ?> kg</td>
                                                <td>$<?= number_format($mov['precio'], 2) ?></td>
                                                <td>$<?= number_format($total, 2) ?></td>
                                                <td>
                                                    <small><?= $mov['nombreUsuario'] ?? 'N/A' ?></small>
                                                </td>
                                                <td>
                                                    <small><?= $mov['nota'] ?? '-' ?></small>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                </table>
                            <?php } ?>
                        </div>

                        <div class="card-footer">
                            <a href="vehiculo_stock?idVehiculo=<?= $idVehiculo ?>" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Volver
                            </a>
                            <button onclick="window.print()" class="btn btn-info">
                                <i class="fas fa-print"></i> Imprimir
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>

<?php include('inc/footer.php'); ?>

<script>
    $(document).ready(function() {
        $('#tablaMovimientos').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json"
            },
            "pageLength": 50,
            "order": [[0, 'desc']] // Ordenar por fecha descendente
        });
    });
</script>
