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
$tipoFiltro = strtolower(trim((string)($_GET['tipo'] ?? 'todos')));
if (!in_array($tipoFiltro, ['todos', 'venta', 'carga', 'devolucion'], true)) {
    $tipoFiltro = 'todos';
}

// Obtener movimientos
$movimientosTodos = getMovimientosVehiculo($idVehiculo, $fechaDesde . ' 00:00:00', $fechaHasta . ' 23:59:59');
$resumenTipos = [
    'venta' => 0,
    'carga' => 0,
    'devolucion' => 0,
];

foreach ($movimientosTodos as $movimientoResumen) {
    $tipoResumen = strtolower((string)($movimientoResumen['tipo'] ?? ''));
    if (isset($resumenTipos[$tipoResumen])) {
        $resumenTipos[$tipoResumen]++;
    }
}

$movimientos = $movimientosTodos;
if ($tipoFiltro !== 'todos') {
    $movimientos = array_values(array_filter($movimientosTodos, function ($movimiento) use ($tipoFiltro) {
        return strtolower((string)($movimiento['tipo'] ?? '')) === $tipoFiltro;
    }));
}
?>

<!-- Content Wrapper -->
<div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-history"></i> Pedidos y Movimientos
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index">Inicio</a></li>
                        <li class="breadcrumb-item"><a href="vehiculos">Vehículos</a></li>
                        <li class="breadcrumb-item active">Pedidos y Movimientos</li>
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

                                <div class="form-group mr-3">
                                    <label class="mr-2">Tipo:</label>
                                    <select name="tipo" class="form-control">
                                        <option value="todos" <?= $tipoFiltro === 'todos' ? 'selected' : '' ?>>Todos</option>
                                        <option value="venta" <?= $tipoFiltro === 'venta' ? 'selected' : '' ?>>Pedidos / Ventas</option>
                                        <option value="carga" <?= $tipoFiltro === 'carga' ? 'selected' : '' ?>>Cargas</option>
                                        <option value="devolucion" <?= $tipoFiltro === 'devolucion' ? 'selected' : '' ?>>Devoluciones</option>
                                    </select>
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
                <div class="col-md-4 col-12">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?= $resumenTipos['venta'] ?></h3>
                            <p>Pedidos / ventas</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-12">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3><?= $resumenTipos['carga'] ?></h3>
                            <p>Cargas</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-arrow-down"></i>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-12">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3><?= $resumenTipos['devolucion'] ?></h3>
                            <p>Devoluciones</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-undo"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-truck"></i> Pedidos y movimientos de <?= $vehiculo['patente'] ?>
                            </h3>
                            <div class="card-tools">
                                <span class="badge badge-info mr-1">
                                    <?= count($movimientos) ?> visibles
                                </span>
                                <span class="badge badge-secondary">
                                    <?= count($movimientosTodos) ?> en rango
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
                                            $rowClass = '';
                                            
                                            // Colores por tipo
                                            $tipoBadge = '';
                                            $tipoIcono = '';
                                            switch ($mov['tipo']) {
                                                case 'carga':
                                                    $tipoBadge = 'badge-success';
                                                    $tipoIcono = 'fa-arrow-down';
                                                    $rowClass = 'table-success';
                                                    break;
                                                case 'devolucion':
                                                    $tipoBadge = 'badge-warning';
                                                    $tipoIcono = 'fa-undo';
                                                    $rowClass = 'table-warning';
                                                    break;
                                                case 'venta':
                                                    $tipoBadge = 'badge-info';
                                                    $tipoIcono = 'fa-shopping-cart';
                                                    $rowClass = 'table-info';
                                                    break;
                                            }
                                        ?>
                                            <tr class="<?= $rowClass ?>">
                                                <td><?= $fecha ?></td>
                                                <td>
                                                    <span class="badge <?= $tipoBadge ?>">
                                                        <i class="fas <?= $tipoIcono ?>"></i>
                                                        <?= $mov['tipo'] === 'venta' ? 'Pedido / venta' : ucfirst($mov['tipo']) ?>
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
