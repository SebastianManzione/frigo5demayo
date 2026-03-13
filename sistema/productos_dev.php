<?php  include('includes.php');


if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['vaciar']) ){

$data=['idABorrar'];
consultarNoData("DELETE FROM productos WHERE 1");

}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['activo']) ){

  setProductoActivo($_POST['activo'], $_POST['idProducto']);


}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['destacado']) ){
  


  setProductoDestacado($_POST['destacado'], $_POST['idProducto']);

}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['eliminar']) ){


$resu=borraProducto($_POST['idProducto']);
if ($resu) {
  alertar("Producto eliminado correctamente", "success");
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
            <h1 class="m-0"><?=$config['nombre_empresa']?></h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Inicio</a></li>
              <li class="breadcrumb-item active">Productos</li>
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
              <h3 class="card-title">Productos</h3>
              <div class="float-right">
    
<form method="get" id="myForm">
  <select name="idMarca" onchange="subir()">
    <option value="1">Ver Todas...</option>
    <?php 


    $idMarcaSel=(-1);
    if(isset($_GET['idMarca']) && is_numeric($_GET['idMarca'])){
        $idMarcaSel=$_GET['idMarca'];
    }
    foreach ($marcas as $key => $value):     
      $selected="";
      if ($value['idMarca']==$idMarcaSel) {
        $selected="selected";
      }

      ?>
      <option value="<?=$value['idMarca']?>" <?=$selected;?> ><?=$value['nombre']?></option>
    <?php endforeach ?>
  </select>

</form>

<a class="btn btn-sm btn-success" type="submit" name="clonar" href="producto_alta"> <i class="nav-icon fas fa-tags"></i> Nuevo</a>

 
</div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="example1" class="table table-bordered table-hover">
                <thead>
                <tr>
                  <th>Codigo</th>
            <th>Marca</th>
                  <th>Nombre</th>
                  <th>Detalle</th>
                  <th>Precio Mayorista</th>
                 
                  <th>Precio U$D Minorista</th>
                  <th>activo</th>
                  <th>Destacar</th>
          
                   <th>Accion</th>
            
           
                </tr>
                </thead>
                <tbody>
                  <?php 
                  if (isset($_GET['idMarca']) && is_numeric($_GET['idMarca']) ) {


                    if (isset($_GET['idMarca']) && $_GET['idMarca']!=1) {
                $productos=getProductosIdMarca($_GET['idMarca']);
                
                    }
                    else{
             
                    $productos=getProductosSinSubprod();
                    }
                  }else{

                       $productos=getProductosSinSubprod();
                  } 
                
                  
                  foreach ($productos as $key => $value) {
                    $idProducto=$value['idProducto'];
                    $idMarca=$value['idMarca'];
                    $marca=getMarca($idMarca);
                    $activo='<button class="btn btn-success" name="activo" value=1>Activar</a>';
                    if($value['activo']){
                      $activo='<button class="btn btn-danger" name="activo" value=0>Desactivar</a>';
                    }   
                    if ($value['codSubProd'] != 1) {
                     $destacado="";
                    }else{
                           $destacado='<button class="btn btn-success" name="destacado" value=1>Destacar</a>';
                    if($value['destacado']){
                      $destacado='<button class="btn btn-sm btn-warning" name="destacado" value=0>Quitar de destacados</a>';
                    }
                    }
               
                   ?>
                <tr>
                  <td><?=$value['codProd'];?>-<?=$value['codSubProd'];?></td>
                  
                  <td><?=$marca[0]['nombre'];?>  </td> 
                  <td><?=$value['nombre'];?>  </td>
                  <td><?=$value['detalle'];?>  </td>
                 
                  <td>$ <input type="number" name="precio[<?=$idProducto?>]" value="<?=$value['precioMayorista'];?>" step="0.01" onchange="updatePrecioProducto(<?=$idProducto?>, this.value)">
                      </td>
                  
                  <td>U$D<?=$value['precioUsdMayorista'];?>  </td>
                  <td>
<form method="post">
  <input type="hidden" name="idProducto" value="<?=$value['idProducto']?>">
   <?=$activo;?>
</form>
                  </td> 
                  <td>
<form method="post">
  <input type="hidden" name="idProducto" value="<?=$value['idProducto']?>">
   <?=$destacado;?>
</form>
                  </td>
                 
                  <td><a class="btn btn-sm btn-info" href="producto?idProducto=<?=$idProducto;?>&volver=productos"><i class="fas fa-eye"></i> Ver</a> </td>
              
     
                </tr>
                 
                   <?php
                  } ?>
           
               </tbody>
             </table>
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
<script type="text/javascript" src="js/js.js">

</script>
<script>
  $(function () {
    $("#example1").DataTable();
   
  });


  function updatePrecioProducto(idProducto, precioMayorista){

var parametros={"updatePrecioProducto" : idProducto, "precioMayorista": precioMayorista}; 
    $.post("./ctrl/ctrl_productos.php",
 parametros,
  function(data, status){
   console.log(data)
    if (data==1) {
    
  Swal.fire('Actualizado con exito', 'Producto actualizado con exito', 'success');
      }
  });
}
</script>
<script type="text/javascript">
  function subir(){
$('form#myForm').submit();

  }
</script>