<?php  include('includes.php');



if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['idCarrito']) && is_numeric($_GET['idCarrito'])){

$idCarrito=$_GET['idCarrito'];
$carrito=getCarritoIdCarrito($idCarrito);

$usuarioCarrito=getUsuario($carrito[0]['idUsuario']);
    $condicionIva=getCondicionIva($usuarioCarrito[0]['idCondicionIva']);
} else{
  alertarNew('Error', 'El carrito no existe', 'danger');
  redireccionarLento('carritos');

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
              <li class="breadcrumb-item active">Carritos Abandonados</li>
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
              <h3 class="card-title">Carrito Abandonado</h3>
              <div class="float-right">
  
 
</div>

            </div>


            <div class="row invoice-info">
                <div class="col-sm-4 invoice-col">
                 
              
                  <address>
                    <?=date("d-m-Y", strtotime($carrito[0]['fecha']));?> <br>
                   Nombre: <strong><?=$usuarioCarrito[0]['nombre']?></strong><br>
                  Email:  <?=$usuarioCarrito[0]['email']?><br>
                  Tel: <?=$usuarioCarrito[0]['celular']?><br>
                  Condicion IVA: <?=$condicionIva[0]['nombre']?><br>
                 <?=$condicionIva[0]['dato']?>:<?=$usuarioCarrito[0]['txtCondicionIva1']?>
                   
                  </address>
                </div>
                <!-- /.col -->
               
                <!-- /.col -->
              </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table  class="table table-bordered table-hover">
                <thead>
                <tr>
                <th>Producto</th>
              <th>Detalle</th>
              <th>Precio</th>
              <th>Cantidad</th>
              <th>Subtotal</th>
            
           
                </tr>
                </thead>
                <tbody>
                  <?php 
                $totalCarrito=0;
                  
                  foreach (getDetalleCarritoUsuario($idCarrito) as $key => $value) {
                     $subtotalLinea=0;
                                 
   $producto=get('productos',$value['idProducto'],'idProducto')[0];
   $idProducto=$producto['idProducto'];
                  $fotos=getFotosProducto($idProducto);
               
                $foto1="../producto_foto/".$fotos[0]['nombre'];
  $precioUnitario=$producto['precioMayorista'];
     if ($producto['precioUsdMayorista']>0) {
         $precioUnitario=($producto['precioUsdMayorista']*$config['cambioUsd']);
    }
                                  $cantidad=$value['cantidad'];
                                    $precio=$precioUnitario*$cantidad;
                                     $totalCarrito+= $precio;
                                    $subtotalLinea+=$precio;



         ?>        
         <td><?=$producto['nombre'];?></td>

         <td> <?=$producto['detalle'];?></td>
         <td>$ <?=$precioUnitario?></td>
         <td> <?=$value['cantidad']?></td>
         <td>$<?=$subtotalLinea?></td>
           
              
     
                </tr>
                 
                   <?php
                  } ?>
           
               </tbody>
             </table>
               <tfoot>
             
                <br>
                 <a href="carritos" class="btn-sm btn-success "><i class="fas fa-arrow-left"></i> Volver</a>  


                        <div class="float-right">
                         <label>Total carrito $<?=$totalCarrito;?></label>
                       </div>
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