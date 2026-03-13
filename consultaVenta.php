
	<?php 
  exit();
$web=1;
include 'sistema/includes.php';

if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['codVenta']) ){
$codVenta=$_GET['codVenta'];
}

$venta=getVentaByCod($codVenta)[0];

$detalleVenta=getVentaDetalle($venta['idVenta']);

	
          
           

                  $fecha=date("d-m-Y H:i", strtotime($venta['fechaAlta']));

/*
require_once($GLOBALS['path'].'/sistema/email/mensajeEmail.php');
$cuerpo="Su pedido se realizo con exito con el codigo; ".$codVenta;
$href=$config['urlWeb']."/consultaVenta?codVenta=".$codVenta;
$textoBoton="Ver y pagar mi pedido";
               $cuerpo=getCuerpoEmail1($cuerpo, $href, $textoBoton);   
           $resul=       enviaMail('elcheby@gmail.com', 'Gracias por su compra ', $cuerpo);
         */
							?>
	<!-- breadcrumb-section -->
	<div class="breadcrumb-section breadcrumb-bg">
		<div class="container">
			<div class="row">
				<div class="col-lg-8 offset-lg-2 text-center">
					<div class="breadcrumb-text">
						<p>Pedido <?=$codVenta?></p>
						
					</div>
				</div>
			</div>
		</div>
	</div>
	<!-- end breadcrumb section -->

	<!-- single product -->
	<div class="single-product mt-150 mb-150">
		<div class="container">
			<div class="row">
	<div class="col-12">
		
          <!-- Main content -->
            <div class="invoice p-3 mb-3">
              <!-- title row -->
              <div class="row">
                <div class="col-12">
                  <h4>
                  <?=$config['nombre_empresa'];?>
              
                  </h4>
                </div>
                <!-- /.col -->
              </div>
              <!-- info row -->
              <div class="row invoice-info">
                <div class="col-sm-4 invoice-col">
          
                  <address>
               
                    Tel: <?=$config['telefono'];?><br>
                    Email:  <?=$config['email'];?>
                  </address>
                </div>
                <!-- /.col -->
         
                <!-- /.col -->
                <div class="col-sm-4 invoice-col">
                	   <b>Fecha:</b> <?=$fecha?><br>
                  <b>Pedido </b><?=$codVenta?><br>
                </div>
                <!-- /.col -->
              </div>
              <!-- /.row -->

              <!-- Table row -->
              <div class="row">
                <div class="col-12 table-responsive">
                  <table class="table table-striped">
                    <thead>
                    <tr>
                      
                      <th>Producto</th>
                      
                      <th>Descripción</th>
                      <th>Precio Unitario</th>
                      <th>Cantidad</th>
                      <th>Subtotal</th>

                    </tr>
                    </thead>
                    <tbody>
                    
<?php

$totalVenta=0;
 foreach ($detalleVenta as $key => $value) {
  $producto=getProducto($value['idProducto']);

  ?>


 <tr>
                      
                      <td><?=$value['nombre']?></td>
                      <td><?=$producto[0]['descripcion']?></td>
                      <td><?=$value['cantidad']?></td>
                      
                      <td><?=$producto['descripcionCorta']?></td>
                      <td>$<?=$value['precio']?></td>
                    </tr>

  <?php
} ?>
                   
                  
                    </tbody>
                  </table>
                </div>
                <!-- /.col -->
              </div>
              <!-- /.row -->

              <div class="row">
                <!-- accepted payments column -->
                <div class="col-6">
              
                </div>
                <!-- /.col -->
                <div class="col-6">
                  

                  <div class="table-responsive">
                    <table class="table">
                    
                      <tr>
                        <th>Total:</th>
                        <td>$<?=$venta['total']?></td>
                      </tr>
                    </table>
                  </div>
                </div>
                <!-- /.col -->
              </div>
              <!-- /.row -->

              <!-- this row will not appear when printing -->
        
            </div>
            <!-- /.invoice -->


	</div>






  




			</div>
		</div>
	</div>
	<!-- end single product -->

<?php 
	
    include('includes/footer.php'); ?>

	

	


	