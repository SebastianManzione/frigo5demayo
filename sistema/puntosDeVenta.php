<?php  include('includes.php');
 
 if (isset($_GET['borrar']) && is_numeric($_GET['borrar'])) {
  $idSucursal=$_GET['borrar'];
   consultarNodata('delete from puntos_de_venta where idSucursal='.$idSucursal);
 }


?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Ventas</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Inicio</a></li>
              <li class="breadcrumb-item active">Home</li>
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
              <h3 class="card-title">Puntos de venta</h3>
              <a href="puntoDeVentaAlta" class="btn btn-primary">Nuevo</a>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="example2" class="table table-bordered table-hover">
                <thead>
                <tr>
                  <th>Nombre</th>
                  <th>Direccion</th>
                  <th>Lat</th>
                  <th>Lng</th>
                  <th>Accion</th>
                
                </tr>
                </thead>
                <tbody>
                  <?php 
                  $totalVentas=0;
                  $PuntosDeVenta=getPuntosDeVenta();
                  foreach ($PuntosDeVenta as $key => $punto) {
           
                   ?>
                <tr>
                  <td><?=$punto['nombre'];?></td>
                  <td><?=$punto['direccion'];?></td>
                  <td><?=$punto['lat'];?></td>
                  <td><?=$punto['lng'];?></td>
                   
            <td><a class="btn btn-sm btn-primary" href="puntosDeVenta?borrar=<?=$punto['idSucursal']?>">Borrar</a></td>
                 
                </tr>
                   <?php
                  } ?>
           
               </tbody>
             <tfoot>
          
                  </tfoot>
              </table>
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

</script>