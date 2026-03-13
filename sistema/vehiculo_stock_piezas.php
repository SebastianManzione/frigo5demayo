<?php include('includes.php');

// Procesar carga de pieza individual
if (isset($_POST['cargarPieza']) && isset($_POST['idProductoStock']) && isset($_POST['idVehiculo'])) {
    $idProductoStock = $_POST['idProductoStock'];
    $idVehiculo = $_POST['idVehiculo'];
    $idUsuario = $_SESSION['login']['idUsuario'];
    
    // Obtener info de la pieza
    $pieza = get('producto_stock', $idProductoStock, 'idProductoStock');
    if (!empty($pieza)) {
        $pieza = $pieza[0];
        $idProducto = $pieza['idProducto'];
        
        // Usar la función de carga con pieza específica
        $resultado = cargarStockVehiculo($idVehiculo, $idProducto, 0, $idUsuario, $idProductoStock);
        
        if ($resultado['exito']) {
            alertarNew('Éxito', $resultado['mensaje'], 'success');
        } else {
            alertarNew('Error', $resultado['mensaje'], 'error');
        }
    }
    
    redireccionarLento('vehiculo_stock_piezas');
    exit();
}

// Obtener todas las piezas disponibles (no vendidas)
$piezasDisponibles = getStockGeneral(); // Reutilizamos la función existente
?>

<!-- Content Wrapper -->
<div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">
                        <i class="fas fa-box-open"></i> Cargar Piezas Individuales a Vehículo
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index">Inicio</a></li>
                        <li class="breadcrumb-item"><a href="vehiculos">Vehículos</a></li>
                        <li class="breadcrumb-item active">Cargar Piezas</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">

            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i>
                <strong>Importante:</strong> Aquí puedes asignar piezas individuales (con peso específico) a un vehículo. 
                Cada pieza se identificará por su código único.
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card card-primary card-outline">
                        <div class="card-header">
                            <h3 class="card-title">
                                <i class="fas fa-cube"></i> Piezas Disponibles en Depósito
                            </h3>
                        </div>

                        <div class="card-body">
                            <?php if (empty($piezasDisponibles)) { ?>
                                <div class="alert alert-warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                    No hay piezas disponibles en el depósito central.
                                </div>
                            <?php } else { ?>
                                <table id="tablaPiezas" class="table table-sm table-striped table-hover">
                                    <thead class="thead-dark">
                                        <tr>
                                            <th>Código</th>
                                            <th>Producto</th>
                                            <th>Peso (Kg)</th>
                                            <th>Precio x Kg</th>
                                            <th>Precio Total</th>
                                            <th>Fecha Ingreso</th>
                                            <th>Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php
                                        foreach ($piezasDisponibles as $pieza) {
                                            $producto = get('productos', $pieza['idProducto'], 'idProducto')[0];
                                            
                                            // Calcular precio
                                            $precio = $producto['precioMayorista'] ?? 0;
                                            if (isset($producto['precioUsdMayorista']) && $producto['precioUsdMayorista'] > 0) {
                                                $precio = $producto['precioUsdMayorista'] * $config['cambioUsd'];
                                            }
                                            
                                            $precioTotal = $pieza['unidades'] * $precio;
                                            $fechaIngreso = date('d/m/Y', strtotime($pieza['fechaIngreso']));
                                        ?>
                                            <tr>
                                                <td>
                                                    <span class="badge badge-secondary">
                                                        #<?= $pieza['idProductoStock'] ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <strong><?= $producto['nombre'] ?></strong>
                                                </td>
                                                <td>
                                                    <span class="badge badge-info">
                                                        <?= number_format($pieza['unidades'], 3) ?> kg
                                                    </span>
                                                </td>
                                                <td>$<?= number_format($precio, 2) ?></td>
                                                <td>
                                                    <strong>$<?= number_format($precioTotal, 2) ?></strong>
                                                </td>
                                                <td>
                                                    <small><?= $fechaIngreso ?></small>
                                                </td>
                                                <td>
                                                    <button type="button"
                                                            class="btn btn-sm btn-success"
                                                            data-toggle="modal"
                                                            data-target="#modalCargar<?= $pieza['idProductoStock'] ?>">
                                                        <i class="fas fa-truck-loading"></i> Cargar
                                                    </button>

                                                    <!-- Modal -->
                                                    <div class="modal fade" id="modalCargar<?= $pieza['idProductoStock'] ?>">
                                                        <div class="modal-dialog">
                                                            <div class="modal-content">
                                                                <div class="modal-header bg-success">
                                                                    <h5 class="modal-title">
                                                                        <i class="fas fa-truck"></i> Asignar a Vehículo
                                                                    </h5>
                                                                    <button type="button" class="close" data-dismiss="modal">
                                                                        <span>&times;</span>
                                                                    </button>
                                                                </div>
                                                                <form method="post">
                                                                    <div class="modal-body">
                                                                        <div class="alert alert-info">
                                                                            <strong>Pieza:</strong> #<?= $pieza['idProductoStock'] ?><br>
                                                                            <strong>Producto:</strong> <?= $producto['nombre'] ?><br>
                                                                            <strong>Peso:</strong> <?= number_format($pieza['unidades'], 3) ?> kg<br>
                                                                            <strong>Valor:</strong> $<?= number_format($precioTotal, 2) ?>
                                                                        </div>
                                                                        
                                                                        <div class="form-group">
                                                                            <label>Seleccione el vehículo:</label>
                                                                            <select class="form-control" name="idVehiculo" required>
                                                                                <option value="">-- Seleccione --</option>
                                                                                <?php
                                                                                $vehiculos = get('vehiculos');
                                                                                foreach ($vehiculos as $veh) {
                                                                                ?>
                                                                                    <option value="<?= $veh['idVehiculo'] ?>">
                                                                                        <?= $veh['patente'] ?> - <?= $veh['descripcion'] ?>
                                                                                    </option>
                                                                                <?php } ?>
                                                                            </select>
                                                                        </div>
                                                                        
                                                                        <input type="hidden" 
                                                                               name="idProductoStock" 
                                                                               value="<?= $pieza['idProductoStock'] ?>">
                                                                    </div>
                                                                    <div class="modal-footer">
                                                                        <button type="button" 
                                                                                class="btn btn-secondary" 
                                                                                data-dismiss="modal">
                                                                            Cancelar
                                                                        </button>
                                                                        <button type="submit" 
                                                                                name="cargarPieza" 
                                                                                value="1" 
                                                                                class="btn btn-success">
                                                                            <i class="fas fa-check"></i> Confirmar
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
                                </table>
                            <?php } ?>
                        </div>

                        <div class="card-footer">
                            <a href="vehiculos" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Volver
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
        $('#tablaPiezas').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json"
            },
            "pageLength": 25,
            "order": [[5, 'desc']] // Ordenar por fecha
        });
    });
</script>
