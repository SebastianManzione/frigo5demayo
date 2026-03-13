<?php  include('includes.php');
$idCategoria=0;
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['idCategoria']) && is_numeric($_GET['idCategoria'])){
$idCategoria=$_GET['idCategoria'];
$categoria=getCategoria($idCategoria);
if(count($categoria)!=1){
alertarNew("La categoria no existe", "La categoria no existe por favor intente nuevamente", "warning");
redireccionarLento("categorias");
exit();
}

}
$categoriasSub=(getSubCategorias($idCategoria));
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
              <li class="breadcrumb-item active">Categorías</li>
              <li class="breadcrumb-item active">Sub Categorías</li>
              <li class="breadcrumb-item active"><?=$categoria[0]['nombre'];?></li>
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
              <h3 class="card-title">Sub Categorías <?=$categoria[0]['nombre'];?></h3>
              <div class="float-right">
    


<a class="btn btn-sm btn-success" type="submit" name="clonar" href="categoriaSubAlta?idCategoria=<?=$idCategoria?>"> <i class="nav-icon fas fa-tags"></i> Nuevo</a>

 
</div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="example2" class="table table-bordered table-hover">
                <thead>
                <tr>
                  <th>IdCategoria</th>
                  <th>Nombre</th>
       
                  <th>Acción</th>
                </tr>
                </thead>
                <tbody>
                  <?php 
             
               
                  foreach ($categoriasSub as $key => $value) {
                                      $idCategoriaSub=$value['idCategoria'];
                                     
                                      
                   ?>
                <tr>
                  <td><?=$idCategoriaSub;?></td>
                  <td><?=$value['nombre'];?>  </td> 
                  
                  <td><a class="btn btn-sm btn-info" href="categoria?idCategoria=<?=$idCategoriaSub?>">Editar</a></td>
                 
              
                 
                </tr>
                   <?php
                  } ?>
           
               </tbody>
               <tfoot>
                </tfoot>
              </table>
              <a href="categorias" class="btn btn-warning"><i class="fas fa-arrow-left"></i> Volver</a>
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