<?php include('includes.php');

// Procesar devolución de stock
if (isset($_POST['devolverStock']) && isset($_POST['idStockVehiculo'])) {
    $idStockVehiculo = $_POST['idStockVehiculo'];
    $idUsuario = $_SESSION['login']['idUsuario'];
    $nota = $_POST['notaDevolucion'] ?? '';
    
    $resultado = devolverStockVehiculo($idStockVehiculo, $idUsuario, $nota);
    
    if ($resultado['exito']) {
        alertarNew('Éxito', $resultado['mensaje'], 'success');
    } else {
        alertarNew('Error', $resultado['mensaje'], 'error');
    }
    
    redireccionarLento('vehiculo_stock?idVehiculo=' . $_GET['idVehiculo']);
    exit();
}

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

// Obtener estadísticas del vehículo
$estadisticas = getEstadisticasVehiculo($idVehiculo);
$stockDisponible = getStockDisponibleVehiculo($idVehiculo);
?>

<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-truck"></i> Vehículo: <?= $vehiculo['patente'] ?>
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index">Inicio</a></li>
                        <li class="breadcrumb-item"><a href="vehiculos">Vehículos</a></li>
                        <li class="breadcrumb-item active"><?= $vehiculo['patente'] ?></li>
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
                <div class="col-lg-3 col-6">
                    <div class="small-box bg-info">
                        <div class="inner">
                            <h3><?= $estadisticas['stock']['productosUnicos'] ?? 0 ?></h3>
                            <p>Productos en Stock</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-box"></i>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-6">
                    <div class="small-box bg-success">
                        <div class="inner">
                            <h3><?= number_format($estadisticas['stock']['totalKg'] ?? 0, 2) ?></h3>
                            <p>Kg Totales</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-weight"></i>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-6">
                    <div class="small-box bg-warning">
                        <div class="inner">
                            <h3 style="color: white;">$<?= number_format($estadisticas['stock']['valorStock'] ?? 0, 2) ?></h3>
                            <p style="color: white;">Valor Stock</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-dollar-sign"></i>
                        </div>
                    </div>
                </div>

                <div class="col-lg-3 col-6">
                    <div class="small-box bg-danger">
                        <div class="inner">
                            <h3><?= $estadisticas['ventasHoy']['ventasHoy'] ?? 0 ?></h3>
                            <p>Ventas Hoy</p>
                        </div>
                        <div class="icon">
                            <i class="fas fa-shopping-cart"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stock del Vehículo -->
            <div class="row">
                <div class="col-12">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-boxes"></i> Stock Cargado en <?= $vehiculo['patente'] ?>
                            </h3>
                            <div class="card-tools">
                                <a href="vehiculo_stock_alta" class="btn btn-success btn-sm">
                                    <i class="fas fa-plus"></i> Cargar Más Stock
                                </a>
                                <a href="vehiculo_movimientos?idVehiculo=<?= $idVehiculo ?>" class="btn btn-info btn-sm">
                                    <i class="fas fa-history"></i> Ver Historial
                                </a>
                            </div>
                        </div>

                        <div class="card-body">
                            <?php if (empty($stockDisponible)) { ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    <strong>Sin stock:</strong> Este vehículo no tiene stock cargado actualmente.
                                    <a href="vehiculo_stock_alta" class="btn btn-sm btn-success ml-3">
                                        <i class="fas fa-plus"></i> Cargar Stock Ahora
                                    </a>
                                </div>
                            <?php } else { ?>
                                <table class="table table-sm table-striped table-hover">
                                    <thead class="thead-dark">
                                        <tr>
                                            <th>Producto</th>
                                            <th>Precio Unit.</th>
                                            <th>Cantidad</th>
                                            <th>Subtotal</th>
                                            <th>Fecha Carga</th>
                                            <th>Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        $totalStock = 0;
                                        foreach ($stockDisponible as $key => $value) {
                                            $producto = get('productos', $value['idProducto'], 'idProducto')[0];
                                            $unidad = getUnidad($producto['idUnidad']);
                                            $simbolo_unidad = $unidad[0]['simbolo'];
                                            $totalLinea = $value['unidades'] * $value['precio'];
                                            $totalStock += $totalLinea;
                                            
                                            $fechaCarga = date('d/m/Y H:i', strtotime($value['fechaAlta']));
                                        ?>
                                            <tr>
                                                <td width="35%">
                                                    <strong><?= $producto['nombre'] ?></strong>
                                                </td>
                                                <td width="12%">$<?= number_format($value['precio'], 2) ?></td>
                                                <td width="12%">
                                                    <span class="badge badge-info">
                                                        <?= $value['unidades'] ?> <?= $simbolo_unidad ?>
                                                    </span>
                                                </td>
                                                <td width="12%">$<?= number_format($totalLinea, 2) ?></td>
                                                <td width="15%">
                                                    <small>
                                                        <i class="far fa-calendar-alt"></i> <?= $fechaCarga ?>
                                                    </small>
                                                </td>
                                                <td width="14%">
                                                    <button type="button" 
                                                            class="btn btn-sm btn-warning"
                                                            data-toggle="modal"
                                                            data-target="#modalDevolver<?= $value['idStockVehiculo'] ?>">
                                                        <i class="fas fa-undo"></i> Devolver
                                                    </button>

                                                    <!-- Modal de devolución -->
                                                    <div class="modal fade" id="modalDevolver<?= $value['idStockVehiculo'] ?>">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header bg-warning">
                                                                    <h5 class="modal-title">
                                                                        <i class="fas fa-undo"></i> Devolver Stock
                                                                    </h5>
                                                                    <button type="button" class="close" data-dismiss="modal">
                                                                        <span>&times;</span>
                                                                    </button>
                                                                </div>
                                                                <form method="post">
                                                                    <div class="modal-body">
                                                                        <p>¿Está seguro que desea devolver este producto al depósito central?</p>
                                                                        <div class="alert alert-info">
                                                                            <strong>Producto:</strong> <?= $producto['nombre'] ?><br>
                                                                            <strong>Cantidad:</strong> <?= $value['unidades'] ?> <?= $simbolo_unidad ?>
                                                                        </div>
                                                                        <div class="form-group">
                                                                            <label>Nota (opcional):</label>
                                                                            <textarea class="form-control" 
                                                                                      name="notaDevolucion" 
                                                                                      rows="2" 
                                                                                      placeholder="Motivo de la devolución..."></textarea>
                                                                        </div>
                                                                        <input type="hidden" 
                                                                               name="idStockVehiculo" 
                                                                               value="<?= $value['idStockVehiculo'] ?>">
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" 
                                                                                class="btn btn-secondary" 
                                                                                data-dismiss="modal">
                                                                            <i class="fas fa-times"></i> Cancelar
                                                                        </button>
                                                                        <button type="submit" 
                                                                                name="devolverStock" 
                                                                                value="1" 
                                                                                class="btn btn-warning">
                                                                            <i class="fas fa-check"></i> Confirmar Devolución
                                                                        </button>
                                                                    </div>
                                                                </form>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="3" class="text-right">Total valor en vehículo:</th>
                                            <th colspan="3">$<?= number_format($totalStock, 2) ?></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            <?php } ?>
                        </div>

                        <div class="card-footer">
                            <a href="vehiculos" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Volver a Vehículos
                            </a>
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
        $('.table').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json"
            },
            "pageLength": 25,
            "order": [[4, 'desc']] // Ordenar por fecha de carga
        });
    });
</script>
