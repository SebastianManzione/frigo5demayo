<?php  include('includes.php');
/*

if(isset($_GET['idProducto']) && is_numeric(($_GET['idProducto']))) {
  $idProducto=$_GET['idProducto'];
  $producto = getProducto($idProducto);
  if(!$producto) {
    alertarNew('Error', 'No se ha encontrado el producto', 'error');
    redireccionarLento('productos');
    exit();
  }
} else {
 alertarNew('Error', 'No se ha seleccionado un producto', 'error');
 redireccionarLento('prodcutos');
  exit();
  
}*/


?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-warehouse"></i> Stock por Pieza - General</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item active">Stock General</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content" >
      <div class="container-fluid">
        <!-- Stats -->
        <?php
        // Incluir todas las piezas (disponibles y vendidas) para poder mostrar el estado
        $stockGeneral = getStockGeneralAll();
        $totalPiezas = count($stockGeneral);
        $pesoTotal = 0;
        $cantDisponibles = 0;
        $cantVendidas = 0;
        $pesoDisponibles = 0;
        $pesoVendidas = 0;
        foreach ($stockGeneral as $pieza) {
            $pesoTotal += $pieza['unidades'];
            $esVendida = isset($pieza['vendido']) ? (int)$pieza['vendido'] === 1 : 0;
            if ($esVendida) {
              $cantVendidas++;
              $pesoVendidas += $pieza['unidades'];
            } else {
              $cantDisponibles++;
              $pesoDisponibles += $pieza['unidades'];
            }
        }
        ?>
        
        <div class="row">
          <div class="col-lg-4 col-6">
            <div class="small-box bg-info">
              <div class="inner">
                <h3><?=$totalPiezas?></h3>
                <p>Piezas en Stock</p>
              </div>
              <div class="icon">
                <i class="fas fa-boxes"></i>
              </div>
            </div>
          </div>
          
          <div class="col-lg-4 col-6">
            <div class="small-box bg-success">
              <div class="inner">
                <h3><?=number_format($pesoTotal, 2)?></h3>
                <p>Kg Totales</p>
              </div>
              <div class="icon">
                <i class="fas fa-weight"></i>
              </div>
            </div>
          </div>
          
          <div class="col-lg-4 col-6">
            <div class="small-box bg-warning">
              <div class="inner">
                <h3 style="color: white;"><?=count(array_unique(array_column($stockGeneral, 'idProducto')))?></h3>
                <p style="color: white;">Productos con Stock</p>
              </div>
              <div class="icon">
                <i class="fas fa-cubes"></i>
              </div>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-lg-6 col-6">
            <div class="small-box bg-primary">
              <div class="inner">
                <h3><?=$cantDisponibles?> <small style="font-size:55%;color:#e6f0ff;">(<?=number_format($pesoDisponibles,2)?> kg)</small></h3>
                <p>Piezas Disponibles</p>
              </div>
              <div class="icon">
                <i class="fas fa-check-circle"></i>
              </div>
            </div>
          </div>
          <div class="col-lg-6 col-6">
            <div class="small-box bg-secondary">
              <div class="inner">
                <h3><?=$cantVendidas?> <small style="font-size:55%;color:#f2f2f2;">(<?=number_format($pesoVendidas,2)?> kg)</small></h3>
                <p>Piezas Vendidas</p>
              </div>
              <div class="icon">
                <i class="fas fa-times-circle"></i>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Small boxes (Stat box) -->
      <div class="row">
        <div class="col-12">
          <div class="card card-primary card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-list"></i> Listado General de Piezas</h3>
              <div class="card-tools">
                <button type="button" class="btn btn-success btn-sm" onclick="window.print()">
                  <i class="fas fa-print"></i> Imprimir
                </button>
              </div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <div class="row mb-2">
                <div class="col-12 col-md-4">
                  <label class="mb-1">Filtrar por estado:</label>
                  <select id="filtroEstado" class="form-control form-control-sm">
                    <option value="">Todos</option>
                    <option value="Disponible">Disponibles</option>
                    <option value="Vendida">Vendidas</option>
                  </select>
                </div>
              </div>
              <table id="example" class="table table-sm table-bordered table-hover table-striped">
                <thead class="bg-dark">
                <tr>
                  <th style="width: 80px;">Nro Pieza</th>
                  <th>Producto</th>
                  <th style="width: 120px;">Peso/Unidad</th>
                  <th style="width: 120px;">Precio Unitario</th>
                  <th style="width: 100px;">Total</th>
                  <th style="width: 110px;">Estado</th>
                  <th style="width: 100px;">Acciones</th>
                </tr>
                </thead>
                <tbody>
                  <?php 
                  foreach ($stockGeneral as $key => $value) {
                  ?>
   
                 
                <?php $vendido = isset($value['vendido']) ? (int)$value['vendido'] : 0; $rowClass = ($vendido===1)?'table-secondary':''; ?>
                <tr class="<?=$rowClass?>">
                  <td class="text-center"><span class="badge badge-primary"><?=$value['idProductoStock'];?></span></td>
                  <td><strong><?=$value['nombre'];?></strong></td> 
                  <td class="text-center"><?=number_format($value['unidades'], 3);?> kg</td>
                  <td class="text-right">
                    <?php 
                    $precio = $value['precioMayorista'] ?? 0;
                    if ($value['precioUsdMayorista'] > 0) {
                        $precio = $value['precioUsdMayorista'] * ($config['cambioUsd'] ?? 1);
                    }
                    ?>
                    $<?=number_format($precio, 2);?>
                  </td>
                  <td class="text-right"><strong>$<?=number_format($value['unidades'] * $precio, 2);?></strong></td>
                  <td class="text-center">
                    <?php if ($vendido === 1): ?>
                      <span class="badge badge-danger">Vendida</span>
                    <?php else: ?>
                      <span class="badge badge-success">Disponible</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-center">
                    <?php if ($vendido === 0): ?>
                      <a class="btn btn-sm btn-success" href="ctrl/ctrl_impresion_stock?marcarNoImpreso=<?=$value['idProductoStock']?>" target="_blank" title="Imprimir etiqueta">
                        <i class="fas fa-print"></i>
                      </a>
                    <?php else: ?>
                      <span class="text-muted">—</span>
                    <?php endif; ?>
                  </td>
                </tr>
                   <?php
                  } ?>
           
               </tbody>
               <tfoot>
                </tfoot>
              </table>
              <a href="productos" class="btn btn-sm btn-warning"><?=getIcono('volver')?> Volver</a>
            </div>
            <!-- /.card-body -->
          </div>
          <!-- /.card -->

          <!-- /.card -->
        </div>
        <!-- /.col -->
      </div>
        <!-- /.row -->
        <!-- Main row -->
       
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
 <?php  include('inc/footer.php');
?>
<script type="text/javascript">

function calcula(){
calculaDiff();
}

function calculaDiff(){
      var pIngreso = $('#pIngreso').val();
    var pEgreso = $('#pEgreso').val();
    var diferencia= pIngreso - pEgreso;
    var litrosProducto= (diferencia*1)/0.91
         $('#diferencia').val(diferencia.toFixed(2));
         $('#litrosProducto').val(litrosProducto.toFixed(2));
}

  $(function () {
    var table = $("#example").DataTable({
      "pagingType": "numbers",
      "paging": true,
      "searching": true,
      "ordering": true,
      "info": true,
      "stateSave": true,
      "lengthMenu": [[ 50, 100, -1], [50, 100, "Todos"]],
      "pageLength": 50,
      "order": [[ 0, "desc" ]],
      language: {
        info: 'Mostrando _START_ a _END_ de _TOTAL_ piezas',
        infoEmpty: 'No hay piezas disponibles',
        infoFiltered: '(filtrado de _MAX_ total)',
        lengthMenu: 'Mostrar _MENU_ piezas por página',
        zeroRecords: 'No se encontraron resultados',
        search: 'Buscar: ',
        paginate: {
          first: 'Primero',
          last: 'Último',
          next: 'Siguiente',
          previous: 'Anterior'
        }
      }
    });

    $('#filtroEstado').on('change', function(){
      var val = $(this).val();
      if (!val) {
        table.column(5).search('');
      } else {
        table.column(5).search(val);
      }
      table.draw();
    });
  });
</script>
<script src="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>