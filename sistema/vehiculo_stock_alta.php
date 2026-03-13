<?php include('includes.php');

// Agregar producto al carrito
if (isset($_POST['idProducto']) && is_numeric($_POST['idProducto'])) {
    array_push($_SESSION['carrito'], [
        'idProducto' => $_POST['idProducto'],
        'cantidad' => $_POST['cantidad']
    ]);
}

// Quitar producto del carrito
if (isset($_POST['quitar']) && is_numeric($_POST['quitar'])) {
    $index = (int)$_POST['quitar'];
    if (isset($_SESSION['carrito'][$index])) {
        unset($_SESSION['carrito'][$index]);
        $_SESSION['carrito'] = array_values($_SESSION['carrito']);
    }
}

// Procesar carga de stock al vehículo
if (isset($_POST['idVehiculo']) && isset($_POST['cargarStock'])) {
    try {
        if (empty($_SESSION['carrito'])) {
            alertarNew("Error", "No puede cargar sin productos en el carrito", "error");
            redireccionarLento('vehiculo_stock_alta');
            exit;
        }

        $idVehiculo = intval($_POST['idVehiculo']);
        
        if ($idVehiculo < 1) {
            alertarNew("Error", "Debe seleccionar un vehículo válido", "error");
            redireccionarLento('vehiculo_stock_alta');
            exit;
        }

        $idUsuario = $_SESSION['login']['idUsuario'];
        $errores = [];
        $cargados = 0;

        foreach ($_SESSION['carrito'] as $key => $value) {
            $idProducto = $value['idProducto'];
            $cantidad = $value['cantidad'];
            
            // Usar la función nueva de control de stock
            $resultado = cargarStockVehiculo($idVehiculo, $idProducto, $cantidad, $idUsuario);
            
            if ($resultado['exito']) {
                $cargados++;
            } else {
                $producto = get('productos', $idProducto, 'idProducto')[0];
                $errores[] = $producto['nombre'] . ': ' . $resultado['mensaje'];
            }
        }

        // Limpiar carrito
        $_SESSION['carrito'] = [];
        $_SESSION['cantCarrito'] = 0;

        if ($cargados > 0 && empty($errores)) {
            alertarNew("Carga exitosa", "Se cargaron {$cargados} productos al vehículo correctamente", "success");
            redireccionarLento('vehiculo_stock?idVehiculo=' . $idVehiculo);
            exit;
        } elseif ($cargados > 0 && !empty($errores)) {
            $mensajeErrores = implode('<br>', $errores);
            alertarNew("Carga parcial", "Se cargaron {$cargados} productos, pero hubo errores:<br>{$mensajeErrores}", "warning");
            redireccionarLento('vehiculo_stock?idVehiculo=' . $idVehiculo);
            exit;
        } else {
            $mensajeErrores = implode('<br>', $errores);
            alertarNew("Error", "No se pudo cargar ningún producto:<br>{$mensajeErrores}", "error");
            redireccionarLento('vehiculo_stock_alta');
            exit;
        }
    } catch (Exception $e) {
        alertarNew("Error", "Error al procesar la carga: " . $e->getMessage(), "error");
        redireccionarLento('vehiculo_stock_alta');
        exit;
    }
}


?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-truck-loading"></i> Cargar Stock a Vehículo</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item"><a href="vehiculos">Vehículos</a></li>
              <li class="breadcrumb-item active">Cargar Stock</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content" >
      <div class="container-fluid">
        <!-- Small boxes (Stat box) -->


      <div class="row">
        <div class="col-12">
          <div class="card card-primary card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-box"></i> Productos Disponibles en Stock Central</h3>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="example1" class="table table-sm table-striped table-hover">
                <thead class="thead-dark">
                <tr>
                  <th>Producto</th>
                  <th>Stock Central</th>
                  <th>Precio</th>
                  <th>Cantidad</th>
                  <th>Acción</th>
                </tr>
                </thead>
                <tbody>
                  <?php 
                  $productos=get('productos');
                  foreach ($productos as $key => $value) {
                    // Solo mostrar productos con stock
                    if ($value['stock'] <= 0) continue;
                    
                    $stockBadge = $value['stock'] > 10 
                        ? '<span class="badge badge-success">' . $value['stock'] . '</span>'
                        : '<span class="badge badge-warning">' . $value['stock'] . '</span>';
                    ?>
                <tr>
                  <form method="post">
                    <td width="60%">
                      <strong><?=$value['nombre']?></strong><br>
                      <!-- Descripción removida para evitar textos largos innecesarios -->
                    </td>  
                    <td width="10%"><?=$stockBadge?></td>
                    <td width="10%">$<?=number_format($value['precioMayorista'] ?? 0, 2)?></td>
                    <td width="10%">
                      <input type="number" 
                             value="1" 
                             name="cantidad" 
                             class="form-control form-control-sm" 
                             min="1" 
                             max="<?=$value['stock']?>" 
                             step="1">
                    </td>
                    <td width="10%">
                      <button name="idProducto" 
                              value="<?=$value['idProducto']?>" 
                              class="btn btn-sm btn-success">
                        <i class="fas fa-cart-plus"></i> Agregar
                      </button>
                    </td>
                  </form> 
                </tr>
                   <?php
                  } ?>
           
               </tbody>
           </table>
            </div>
            <!-- /.card-body -->
          </div>
        </div>
      </div>

      <!-- Carrito de carga -->
      <?php if (!empty($_SESSION['carrito'])) { ?>
      <div class="row">
        <div class="col-12">
          <div class="card card-success card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-shopping-cart"></i> Productos a Cargar al Vehículo</h3>
            </div>
            <div class="card-body">
              <table class="table table-sm table-bordered">
                <thead class="thead-light">
                <tr>
                  <th>Producto</th>
                  <th>Precio Unitario</th>
                  <th>Cantidad</th>
                  <th>Subtotal</th>
                  <th></th>
                </tr>
                </thead>
                <tbody>
                  <?php 
             $totalCarrito=0;
              $carrito=$_SESSION['carrito'];
           
                  foreach ($carrito as $key => $value) {
                    $producto=get('productos',$value['idProducto'], 'idProducto');
                   $producto=$producto[0];
                    $unidad=getUnidad($producto['idUnidad']);
                    $simbolo_unidad=$unidad[0]['simbolo'];
                   $totalLinea=$producto['precioMayorista']*$value['cantidad'];
                   $totalCarrito+=$totalLinea;
                    ?>
                <tr>
                  <form method="post">
                    <td width="60%"><?=$producto['nombre']?></td>  
                    <td width="15%">$<?=number_format($producto['precioMayorista'] ?? 0, 2)?></td> 
                    <td width="10%"><?=$value['cantidad']?> <?=$simbolo_unidad?></td>  
                    <td width="10%">$<?=number_format($totalLinea, 2)?></td>  
                    <td width="5%">
                      <button name="quitar" 
                              value="<?=$key?>" 
                              class="btn btn-sm btn-danger">
                        <i class="fas fa-minus-circle"></i>
                      </button>
                    </td>
                  </form> 
                </tr>
                   <?php
                  } ?>
           
               </tbody>
               <tfoot>
                <tr>
                    <th colspan="3" class="text-right">Total valor a cargar:</th>
                    <th>$<?=number_format($totalCarrito, 2)?></th>
                    <th></th>
                </tr>
               </tfoot>
           </table>
            </div>
            <div class="card-footer">
              <button type="button" 
                      class="btn btn-success btn-lg" 
                      data-toggle="modal" 
                      data-target="#modalCargarVehiculo">
                <i class="fas fa-truck"></i> Seleccionar Vehículo y Cargar
              </button>
            </div>
          </div>
        </div>
      </div>
      <?php } ?>

      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>

<!-- Modal Seleccionar Vehículo -->
<div class="modal fade" id="modalCargarVehiculo" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header bg-success">
        <h5 class="modal-title">
          <i class="fas fa-truck"></i> Seleccionar Vehículo
        </h5>
        <button type="button" class="close" data-dismiss="modal">
          <span>&times;</span>
        </button>
      </div>
      <form method="post">
        <div class="modal-body">
          <div class="form-group">
            <label for="selectVehiculo">Vehículo:</label>
            <select class="form-control" name="idVehiculo" id="selectVehiculo" required>
              <option value="">-- Seleccione un vehículo --</option>
              <?php
              $vehiculos = get('vehiculos');
              foreach ($vehiculos as $key => $value) {
              ?>
                <option value="<?=$value['idVehiculo']?>">
                  <?=$value['patente']?> - <?=$value['descripcion']?>
                </option>
              <?php } ?>
            </select>
          </div>
          <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> 
            <strong>Importante:</strong> Al cargar el stock al vehículo, se descontará automáticamente del stock central.
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">
            <i class="fas fa-times"></i> Cancelar
          </button>
          <button type="submit" name="cargarStock" value="1" class="btn btn-success">
            <i class="fas fa-check"></i> Confirmar Carga
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php include('inc/footer.php'); ?>

<script>
  $(function () {
    $("#example1").DataTable({
      "pagingType": "numbers",
      "searching": true,
      "ordering": true,
      "info": true,
      "language": {
        "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/Spanish.json"
      },
      "lengthMenu": [[10, 25, 50, -1], [10, 25, 50, "Todos"]]
    });
  });
</script>
