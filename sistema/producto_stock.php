<?php  include('includes.php');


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
  
}


?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><?=$config['nombre_empresa']?></h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Inicio</a></li>
              <li class="breadcrumb-item active">Piezas Stock <?=$producto['nombre']?></li>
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
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">Piezas Stock <?=$producto['nombre']?></h3>
              <div class="float-right">
    


<a class="btn btn-sm btn-success" type="submit" href="producto_stock_alta?idProducto=<?=$producto['idProducto'];?>"> <i class="nav-icon fas fa-tags"></i> Agregar Stock</a>

 
</div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="example" class="table table-bordered table-hover">
                <thead>
                <tr>
              
                  <th>Nro Pieza</th>
                
                  <th>Peso/Unidad</th>

<th></th>
                </tr>
                </thead>
                <tbody>
                  <?php 
             
   
                  foreach (getStockProducto($idProducto) as $key => $value) {
                  
                  ?>
   
                 
                <tr>
     
                  <td><?=$value['idProductoStock'];?>      </td>
                  <td><?=$value['unidades'];?>  </td> 
                  <td><a class="btn btn-success" href="ctrl/ctrl_impresion_stock?marcarNoImpreso=<?=$value['idProductoStock']?>" target="_blank"> Etiqueta</a></td>
              
                 
              
                 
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
    $("#example").DataTable({
    
     "pagingType": "numbers",
      "paging": true,
      "searching": true,
      "ordering": true,
      "info": false,
      "savestate": true;
        "lengthMenu": [[ 50, 1, 5, 10, -1], [50 ,1, 5, 10,  "All"]],
        language: {
        info: '',
        infoEmpty: 'No records available',
        infoFiltered: '(filtered from _MAX_ total records)',
        lengthMenu: 'Ver _MENU_ categorias',
        zeroRecords: 'Nothing found - sorry',
        search: 'Buscar por nombre: '
    }
    });

  });
</script>
<script src="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>