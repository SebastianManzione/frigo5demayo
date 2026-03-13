<?php  include('includes.php');



if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['activo']) ){

  setProductoActivo($_POST['activo'], $_POST['idProducto']);


}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tienda']) ){

  setProductoTienda($_POST['tienda'], $_POST['idProducto']);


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
    


<a class="btn btn-sm btn-success" type="submit" name="clonar" href="producto_alta"> <i class="nav-icon fas fa-tags"></i> Nuevo</a>

 
</div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="example1" class="table-sm table-bordered table-hover">
                <thead>
                <tr>
                  <th>Codigo</th>
     
                  <th>Nombre</th>
                  <th>Detalle</th>
                  <th>Mayorista <b class="bg-success">$</b>/<b class="bg-warning">USD</b></th>
                 
               
                  <th>Activo</th>
                  <th>Destacar</th>
           <th>Tienda</th>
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
                 
                    $activo='<button class="btn btn-sm btn-success" name="activo" value=1>Activar</a>';
                    if($value['activo']){
                      $activo='<button class="btn btn-sm btn-danger" name="activo" value=0>Desactivar</a>';
                    }   
  $tienda='<button class="btn btn-sm btn-success" name="tienda" value=1>Tienda</a>';
                    if($value['tienda']){
                      $tienda='<button class="btn btn-sm btn-danger" name="tienda" value=0>Quitar de tienda</a>';
                    }  
                    if ($value['tienda'] != 1) {
                     $destacado="";
                    }else{
                    $destacado='<button class="btn btn-sm btn-success" name="destacado" value=1>Destacar</a>';
                    if($value['destacado']){
                      $destacado='<button class="btn btn-sm btn-warning" name="destacado" value=0>Quitar de destacados</a>';
                    }
                    }

                                 $tdPrecio=
  <<<HTML
    <input type="number" name="precio[$idProducto]" value='$value[precioMayorista]' step="0.01" onchange="updatePrecioProducto($idProducto, this.value)" class="form-control-sm txtPrecio bg-success" >
  HTML;
               if ($value['precioUsdMayorista']>0) {
                              $tdPrecio=
  <<<HTML
    <input type="number" name="precio[$idProducto]" value='$value[precioUsdMayorista]' step="0.01" onchange="updatePrecioProductoUsd($idProducto, this.value)" class="form-control-sm txtPrecio bg-warning" >
  HTML;
               }
  
                   ?>
                <tr>
                  <td><?=rellenarConCeros($value['codProd'],4);?>-<?=rellenarConCeros($value['codSubProd'],4);?></td>
                  
           
                  <td><?=$value['nombre'];?>  </td>
                  <td><?=$value['detalle'];?>  </td>
                 
                  <td class="d-inline">
                    <?=$tdPrecio?>
                      </td>
                  
             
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
                  <td>
<form method="post">
  <input type="hidden" name="idProducto" value="<?=$value['idProducto']?>">
   <?=$tienda;?>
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
jQuery.fn.DataTable.ext.type.search.string = function ( data ) {
    return ! data ?
        '' :
        typeof data === 'string' ?
            data
                .replace( /έ/g, 'ε')
                .replace( /ύ/g, 'υ')
                .replace( /ό/g, 'ο')
                .replace( /ώ/g, 'ω')
                .replace( /ά/g, 'α')
                .replace( /ί/g, 'ι')
                .replace( /ή/g, 'η')
                .replace( /\n/g, ' ' )
                .replace( /[áÁ]/g, 'a' )
                .replace( /[éÉ]/g, 'e' )
                .replace( /[íÍ]/g, 'i' )
                .replace( /[óÓ]/g, 'o' )
                .replace( /[úÚ]/g, 'u' )
                .replace( /ê/g, 'e' )
                .replace( /î/g, 'i' )
                .replace( /ô/g, 'o' )
                .replace( /è/g, 'e' )
                .replace( /ï/g, 'i' )
                .replace( /ü/g, 'u' )
                .replace( /ã/g, 'a' )
                .replace( /õ/g, 'o' )
                .replace( /ç/g, 'c' )
                .replace( /ì/g, 'i' ) :
            data;
};

var tabla = jQuery('#example1').dataTable( { stateSave: true } );
          new jQuery.fn.dataTable.Responsive( tabla );

  jQuery(document).ready(function() {
      var table = jQuery('#example1').DataTable();
 
      // Remove accented character from search input as well
      jQuery('#example1_filter input').keyup( function () {
        table
          .search(
            jQuery.fn.DataTable.ext.type.search.string( this.value )
          )
          .draw();
      } );
  } );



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

 function updatePrecioProductoUsd(idProducto, precioUsdMayorista){

var parametros={"updatePrecioProducto" : idProducto, "precioUsdMayorista": precioUsdMayorista}; 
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

<script type="text/javascript">

//esto es para que al apretar tab pase desde un txtPrecio a otro
// Selecciona todos los elementos <input> dentro del formulario
const inputs = document.querySelectorAll('.txtPrecio');

// Itera sobre cada <input> para agregar el listener
inputs.forEach(input => {
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Tab') {
const inputs = document.querySelectorAll('.txtPrecio');
            e.preventDefault(); // Evita el comportamiento por defecto del Tab
            // Obtiene el siguiente <input> basado en el orden en el que aparecen en el HTML
            const nextIndex = Array.prototype.indexOf.call(inputs, input) + 1;
            console.log(nextIndex)
            if (nextIndex < inputs.length) {
              console.log(inputs[nextIndex] )
                inputs[nextIndex].focus(); // Cambia el foco al siguiente campo
            } else {
                inputs[0].focus(); // Si es el último campo, vuelve al primero
            }
        }
    });
});





</script>