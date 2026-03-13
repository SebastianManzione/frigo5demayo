<?php  include('includes.php');


$error="";
$classError="";


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['codebar'])){
  $codebar=$_POST["codebar"];
  $codebar = explode("*", $codebar);

if (strlen($codebar[0]) < 3) {
  $cantidad=$codebar[0];
  $producto=getProductoCodebar($codebar[1]);
}else{
    $cantidad=1;
    $producto=getProductoCodebar($codebar[0]);
}
  //$cantidad=$_POST["cantidad"];



if (is_array($producto) && count($producto) > 0) {
   $agregar=["idProducto"=>$producto['idProducto'], "cantidad"=>$cantidad];
     if (isset($_SESSION['carrito'])) {

  }
  else{
         $_SESSION['carrito']=array();
  }
        array_push($_SESSION['carrito'], $agregar);
}//if (is_countable($producto) && count($producto) == 1) {
  else{
    $error="ERROR EL PRODUCTO NO EXISTE!!!";
    $classError=" bg-danger card-danger ";
  }
} //if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['codebar'])){






if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregar'])){
  $idProducto=$_POST["idProducto"];
  $cantidad=$_POST["cantidad"];
  $agregar=["idProducto"=>$idProducto, "cantidad"=>$cantidad];
  if (isset($_SESSION['carrito'])) {

  }
  else{
         $_SESSION['carrito']=array();
  }
        array_push($_SESSION['carrito'], $agregar);
}








if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['borrar'])){
  $borrar=($_POST['borrar']);

 unset($_SESSION['carrito'][$borrar]);
}



if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['alta_venta'])){

  if (isset($_SESSION['carrito'])) {

    $carrito=$_SESSION['carrito'];

$efectivo=0;
if ($_POST['efectivo']>0) {
  $efectivo=$_POST['efectivo'];
}
$idVenta=altaVenta($carrito, $efectivo);
ventaImprime($idVenta);
/*

unset($_SESSION['carrito']);
alertar("Venta Guardada con Exito", "success");
redireccionarLento("ventas");*/
  }
 
}


?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->

    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content" >
      <div class="container-fluid">
        <!-- Small boxes (Stat box) -->
      <div class="row">
        <div class="col-12">
          <div class="card" >
            <div class="card-header <?=$classError?>" >
              <h3 class="card-title">Venta</h3>
                
                          <div class="float-right">
    
 <h2> <?=$error;?> </h2>


</div>
            </div>  
          
            <!-- /.card-header -->

            <!-- /.card-header -->
            <div class="card-body">


              <div class="form-group">
                   <form method="post" >
   <label for="codebar">Codigo de barras:</label>
    <input type="text" id="codebar" name="codebar"> 
    </form>
              </div>
 


               <table id="example" class="table table-sm table-bordered table-hover">
                <thead>
                <tr>
               
                  <th>Nombre</th> 
                  <th>Descripcion</th>
                  <th>Cantidad</th>
                  <th>Precio</th>
                  <th>Accion</th>
               
                </tr>
                </thead>
        
                <tbody>
         
                 <?php 
if (1) {
  $productos=getProductos();


                 foreach ($productos as $key => $value) {
                  $idProducto=$value["idProducto"];
 ?>

                <tr>
                  <form method="post">
                  <input type="hidden" name="idProducto" value="<?=$idProducto?>">
                  <td><?=$value['nombre'];?>  </td>
                   <td><?=$value['descripcion'];?>  </td>
                  
                  <td><input type="number" step="1" name="cantidad" value="1" ></td>
                   <td><?=$value['precio'];?>  </td>
                  <td><button type="submit" class="btn btn-info" name="agregar" value="<?=$idProducto?>">Agregar</button> </td>
                
              </form>
</tr>

 <?php
} }?>
           
               </tbody>
              </table>
          
            </div>  
            <!-- /.card-body -->


<style type="text/css">
  .dataTables_length{
    display: none;
  }
  .dataTables_paginate{
     display: none;
  }
</style>

            <div class="card-body">
    


               <table id="example2" class="table table-sm table-bordered table-hover">
                <thead>
                <tr>
                  <th>Producto</th>
                  <th>P.Un</th>
                  <th>Cantidad</th>
                  <th>Total</th>
                  <th>acc</th>
                </tr>
                </thead>
                <tbody>
         
                 <?php 
                 $totalVenta=0;
if (isset($_SESSION["carrito"])) {
  $carrito=$_SESSION["carrito"];


                 foreach ($carrito as $key => $value) {
         
                  $idProducto=$value["idProducto"];
                  $producto=getProducto($idProducto);
                //  $formula=getFormulaIdProducto($idProducto);

                  $precio=$producto['precio'];
                 $cantidad= $value['cantidad'];
                 $totalLinea=$precio*$cantidad;
                $totalVenta+=$totalLinea;
 ?>

                <tr>
                  <td><?= $producto['nombre'];?></td>
                    <td>$<?=$producto['precio'];?>  </td>
                  <td><?=$value['cantidad'];?>  </td>
             <td>$<?=$totalLinea;?>  </td>
             <form method="post">
                <td><button type="submit" class="btn btn-danger" name="borrar" value="<?=$key?>">Borrar</button> </td>
                </form>
              
</tr>

 <?php
} }?>
 
                
             
           
               </tbody>
                 <tfoot>
                  <tr>
                    <th></th>
                    <th></th>

                    <th></th>
                    <th colspan="2"><h2> Total $<?=$totalVenta;?></h2></th>
                   
                  </tr>
                  <tr>
                 
                  </tr>
                  </tfoot>
                            
              </table>
            </div>      




          </div>
          <!-- /.card -->
          <div class="col-6 float-right">
         <div class="card ">
  <div class="float-right">

   <form method="post" id="formulario" class="form-group" >
   




<div class="form-group">
  <label> Efectivo</label>
  <input type="number" class="form-control-sm" step="0.01" id="efectivo" name="efectivo" onkeyup="calcular()">
</div>

<div class="form-group">
  <label class="label"> Vuelto</label>
   <label class="label" id="vuelto"></label>
</div>
    

 Total $<?=$totalVenta;?>


    <input type="hidden" name="alta_venta">
                <button class="btn btn-warning" id="boton-submit" >Finalizar Venta</button>
              </form>
  </div>
   
</div>   
          </div>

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
<script src="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script type="text/javascript">
  function calcular(){

   var efectivo = $("#efectivo").val();
      var totalVenta =<?=$totalVenta?>;
      var total=efectivo-totalVenta;

      $("#vuelto").empty();
      $("#vuelto").append("$"+total.toFixed(2));
  }
</script>

<script>
  $(function () {
    $("#example").DataTable({
    
     "pagingType": "numbers",
      "paging": true,
      "searching": true,
      "ordering": true,
      "info": false,
      
        "lengthMenu": [[1, 5, 10, -1], [1, 5, 10,  "All"]],
        language: {
        info: '',
        infoEmpty: 'No records available',
        infoFiltered: '(filtered from _MAX_ total records)',
        lengthMenu: 'Ver _MENU_ productos',
        zeroRecords: 'Nothing found - sorry',
        search: 'Buscar por nombre: '
    }
    });

  });




       
      $('#boton-submit').on('click',function(e){
                    e.preventDefault();
                    var form = $('#formulario');
             



                    Swal.fire({
  title: "TOTAL VENTA $<?=$totalVenta?>",
  text: "Desea cerrar?",
  icon: "success",
  showCancelButton: true,
  confirmButtonColor: "#3085d6",
  cancelButtonColor: "#d33",
  confirmButtonText: "SI!"
}).then((result) => {
  if (result.isConfirmed) {
      $('#formulario').submit();
    Swal.fire({

      title: "VENTA CERRADA!",
      text: "TOTAL VENTA $<?=$totalVenta?>",
      icon: "success"
    });
  }
});
                }); 
        
      




$( document ).ready(function() {
  $("#codebar").focus();

});

</script>



