<?php 
$web=1;
include('sistema/includes.php');



if (isset($_POST['note'])) {
    $_SESSION['nota']=$_POST['note'];
}
    $totalCarrito=getTotalCarrito();
if ($totalCarrito< $config['compraMinimaMayorista']) {
    alertarNew('Minimo de compra!', 'El minimo de compra mayorista es de $'.$config['compraMinimaMayorista'],'warning');
    redireccionarLento('carrito');
exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !isset($_POST['carrito'])){



$nombre=$_POST['nombre_fantasia'];
$cp=$_POST['cp'];
$idLocalidad=$_POST['idLocalidad'];
$idProvincia=$_POST['idProvincia'];
$celular=$_POST['celular'];
$notas=$_POST['notas'];
$metodoElegido=$_POST['metodo_pago'];
$idUsuario=$_SESSION['login']['idUsuario'];
 $email=($_SESSION['login']['email']);
 $total=0;
;
$resul=altaVenta($total, $nombre, $idUsuario,  $notas, $cp, $idLocalidad, $idProvincia, $celular, $metodoElegido);
$idVenta= getVentaByCod($resul)[0]['idVenta'];


$data=["direccion"=>$_POST['direccion']];
insertarOActualizar($data,'ventas','idVenta',$idVenta);


$codVenta=$resul;
if (strlen($resul)>3) {
//print_r($config['direccion_email_automatizados']);
if (1) {
    $emailDestinatario=$email;
        require_once($GLOBALS['path'].'/sistema/email/mensajeEmail.php');
        $encabezado="Gracias por su pedido en ".$config['nombre_empresa'];
            $cuerpo="Gracias por su pedido en ".$config['nombre_empresa'].'<br>'.$_SESSION['emailVenta'];
            $href=$config['urlWeb']."/pedido?codigo=".$codVenta;
            $textoBoton="Ver y pagar mi pedido";


               $cuerpo=getCuerpoEmail1($cuerpo, $href, $textoBoton);   
               $re3sul=       enviaMail($emailDestinatario, $encabezado, $cuerpo);




                  $cuerpo="Nuevo pedido en la web! ".$codVenta."<br>".$_SESSION['emailVenta'];//este viene desde la clase ventas
            $href=$config['urlWeb']."/pedido?codigo=".$codVenta;
            $textoBoton="Ver pedido";


               $cuerpo=getCuerpoEmail1($cuerpo, $href, $textoBoton);   
               $re3sul=       enviaMail($config['direccion_email_automatizados'], 'Nuevo pedido en la web! ', $cuerpo);
}




    alertarNew('Gracias por su pedido', 'Su pedido fue guardado con el codigo '.$resul.' <br> en instantes sera redireccionado', 'success');
   // unset($_SESSION['carrito']);
   // redireccionarLento('pedido?codigo='.$resul);
    echo '<a href="pedido?codigo='.$resul.'>ir</a>';
    exit();
}



}




 ?>
    <!--Body Content-->
         <!--Body Content-->
        <div id="page-content">
            <!--MainContent-->

            <div class="page section-header breadcrumbs">
            <div class="page-title">
                 <a href="index" title="Volver al inicio">Inicio</a><span aria-hidden="true">›</span><span>Carrito</span>
            </div>
        </div>
          
       


   <div class="container">
          

            <div class="row billing-fields">
                <div class="col-12">
                           <div class="ck-content">
                     <?php 
                   $contenido=get('secciones_web',4,'idSeccion')[0]['contenido'];
                      ?>

                      <?=$contenido;?>
                </div>
                </div>
                <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12 sm-margin-30px-bottom">
                    <div class="create-ac-content bg-light-gray padding-20px-all">

                        <form method="post" id="formu1">
                            <fieldset>
                                <h2 class="login-title mb-3">Datos del pedido</h2>
                                <div class="row">
                                    <div class="form-group col-md-12 col-lg-12 col-xl-12 required">
                                        <label for="input-firstname" class="label" >Nombre de fantasia <span class="required-f">*</span></label>
                                        <input name="nombre_fantasia" id="input-firstname" type="text" class="form-control" required>
                                    </div>
                            
                               
                                </div>
                         
                            </fieldset>

                            <fieldset>
                        
                                   <div class="row">
                                    <div class="form-group col-md-12 col-lg-12 col-xl-12 required">
                                        <label for="input-firstname" class="label" >Direccion <span class="required-f">*</span></label>
                                        <input name="direccion" id="txtdireccion" type="text" class="form-control" required>
                                    </div>
                            
                               
                                </div> 
                                <div class="row">
                                   
                                    <div class="form-group col-md-6 col-lg-6 col-xl-6 required">
                                        <label for="input-country">Provincia <span class="required-f">*</span></label>
                                 <select name="idProvincia" id="idProvincia" class="form-control" onchange="llenaLocalidades(this.value)"  required>
    <option>Seleccione una Provincia</option>
     <?php foreach (getProvincias() as $key => $provincia) {
       ?>
<option value="<?=$provincia['idProvincia']?>"><?=$provincia['nombre']?></option>
       <?php
     } ?>
   </select>
                                    </div>
                                            <div class="form-group col-md-6 col-lg-6 col-xl-6 required">
                                        <label for="input-zone">Localidad <span class="required-f">*</span></label>
                                      <select name="idLocalidad" id="idLocalidad" class="form-control" onchange="getCodigoPostal(this.value)" required>
 
<option value="">Por favor seleccione una localidad...</option>
 
   </select>
                                    </div>
                                </div>
                                <div class="row">
                            

                                        <div class="form-group col-md-6 col-lg-6 col-xl-6 required">
                                        <label for="input-postcode">Celular Contacto <span class="required-f">*</span></label>
                                        <input type="text" class="form-control"  name="celular" id="celular" placeholder="Celular" >
                                    </div>
                                     <div class="form-group col-md-6 col-lg-6 col-xl-6 required">
                                        <label for="input-postcode">Codigo Postal <span class="required-f">*</span></label>
                                        <input type="text" class="form-control"  name="cp" id="cp" placeholder="Codigo Postal" readonly>
                                    </div>
                                </div>
                            </fieldset>

                            <fieldset>
                                <div class="row">
                                    <div class="form-group form-check col-md-12 col-lg-12 col-xl-12">
                                        <label class="form-check-label padding-15px-left">
                                       
                                        </label>
                                    </div>
                                </div>
                            </fieldset>

                            <fieldset>
                                <div class="row">
                                    <div class="form-group col-md-12 col-lg-12 col-xl-12">
                                        <label for="input-company">Notas sobre el pedido <span class="required-f">*</span></label>
                                        <textarea class="form-control resize-both" rows="3" name="notas"></textarea>
                                    </div>
                                </div>
                            </fieldset>
                        
                    </div>
                </div>

                <div class="col-xl-6 col-lg-6 col-md-6 col-sm-12">
                    <div class="your-order-payment">
                        <div class="your-order">
                            <h2 class="order-title mb-4">Su pedido</h2>

                            <div class="table-responsive-sm order-table"> 
                               <table>
                            <thead class="cart__row cart__header">
                                <tr>
                                    <th colspan="2" class="text-center">Producto</th>
                                    <th class="text-center">Precio</th>
                                    <th class="text-center">Cantidad</th>
                                    <th class="text-right">Subtotal</th>
                                    <th class="action">&nbsp;</th>
                                </tr>
                            </thead>
                            <tbody>

        <?php 
                                $totalCarrito=0;
                                //print_r($_SESSION['carrito']);
                                foreach ($_SESSION['carrito'] as $key => $carrito) {
                              $subtotalLinea=0;
                                    $producto=get('productos',$carrito['idProducto'],'idProducto')[0];
                                    $idProducto=$producto['idProducto'];
                                     $fotos=getFotosProducto($idProducto);
               
                $foto1="../producto_foto/".$fotos[0]['nombre'];

                                    $precioUnitario=$producto['precioMayorista'];
                                     $precio=$producto['precioMayorista']*$carrito['cantidad'];
                                         if ($producto['precioUsdMayorista']>0) {
         $precioUnitario=($producto['precioUsdMayorista']*$config['cambioUsd']);
            $precio=($producto['precioUsdMayorista']*$config['cambioUsd'])*$carrito['cantidad'];
    }
                                   

                                     $totalCarrito+= $precio;
                                    $subtotalLinea+=$precio;
                                ?>

       <tr class="cart__row border-bottom line1 cart-flex border-top">
                                    <td class="cart__image-wrapper cart-flex-item">
                                        <a href="#"><img class="" style="width: 50px; height:50px;" src="./producto_foto/<?=$foto1?>" alt=""></a>
                                    </td>
                                    <td class="cart__meta small--text-left cart-flex-item">
                                        <div class="list-view-item__title">
                                            <a href="#"><?=$producto['nombre'];?> </a>
                                        </div>
                                        
                                        <div class="cart__meta-text">
                                            <?=$producto['detalle'];?>
                                        </div>
                                    </td>
                                    <td class="cart__price-wrapper cart-flex-item">
                                        <span class="money">$<?=$precioUnitario;?></span>
                                    </td>
                                    <td class="cart__update-wrapper cart-flex-item text-right">
                                        <div class="cart__qty text-center">
                                            <div class="qtyField">
                                             
                                                <input class="cart__qty-input disabled" type="text" name="updates[]" id="qty" value="<?=$carrito['cantidad']?>" pattern="[0-9]*" disabled>
                                             
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-right small--hide cart-price">
                                        <div><span class="money">$<?=$subtotalLinea?></span></div>
                                    </td>

                                    
                                </tr>

                            <?php } ?>







                         
                            
                            
                            </tbody>
                            <tfoot>
                                <tr>
                              
                       
                                </tr>
                            </tfoot>
                    </table>
                            </div>
                        </div>
                        
                        <hr />

                        <div class="your-payment">
                            <h2 class="payment-title mb-3">Metodo de pago</h2>
                            <div class="payment-method">
                                <div class="payment-accordion">
                                    <div id="accordion" class="payment-section">
                                        <div class="card mb-2">
                                            <div class="card-header">
                                                <a class="card-link" data-toggle="collapse" href="#collapseOne">Transferencia Bancaria Directa </a>
                                            </div>
                                            <div id="collapseOne" class="collapse" data-parent="#accordion">
                                                <div class="card-body">
                                                    <p class="no-margin font-15">Al finalizar el pedido se mostraran los datos del alias y cbu para realizar la transferencia bancaria.</p>
                                                    <input type="checkbox" name="metodo_pago" id="transferencia"value="1" onchange="nose(this.checked)">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card mb-2">
                                            <div class="card-header">
                                                <a class="collapsed card-link" data-toggle="collapse" href="#collapseTwo">MercadoPago</a>
                                            </div>
                                            <div id="collapseTwo" class="collapse" data-parent="#accordion">
                                                <div class="card-body">
                                                    <p class="no-margin font-15">Si selecciona esta opcion se creara su pedido y se abrira la ventana de mercadopago para poder realizar el pago.</p>
                                                        <input type="checkbox" name="metodo_pago" id="mercadopago" value="2" onchange="nose2(this.checked)">
                                                </div>
                                            </div>
                                        </div>
                                   
                                        
                                    </div>
                                </div>
</form>
                                <div class="order-button-payment">
                                    <a onclick="envia()" class="btn botonDecimo" value="Place order" type="submit">Finalizar mi pedido</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>





<script type="text/javascript">
function nose(transferencia){
   if(transferencia){
$("#mercadopago").prop("checked", false)
   } 
}
function nose2(mercadopago){
   if(mercadopago){
$("#transferencia").prop("checked", false)
   } 
}



</script>




     
    </div> <!-- end page content -->
    <!--End Body Content-->
    <?php include('includes/footer.php'); ?>


                   <script type="text/javascript">
                      function envia(){
                        if ($("#transferencia").is(':not(:checked)') && $("#mercadopago").is(':not(:checked)')) {

                           swal.fire('error','Debe seleccionar un Metodo de Pago para poder finalizar su pedido', 'error')
                        }else{
                            $('#formu1').submit()
                        }
                       // 
                      }
          
                   </script>


  <script type="text/javascript">
function llenaLocalidades(idProvincia){
      var url="sistema/ctrl/ctrl_localidades.php";
         $("#idLocalidad").html();
    $.ajax({

           url:url,
           type:"POST",
           data:{idProvincia:idProvincia}

         }).done(function(data){

var retorno='';
               $("#idLocalidad").html(data);
         }) 
}


function getCodigoPostal(idLocalidad){

    var url="sistema/ctrl/ctrl_localidades.php";
     
    $.ajax({

           url:url,
           type:"POST",
           data:{idLocalidad:idLocalidad}

         }).done(function(data){

               $("#cp").val(data);
         }) 
}
  </script>