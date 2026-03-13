<?php 
$web=1;
include('sistema/includes.php');

// Inyectar variables de color (igual que carrito.php)
try {
    $primaryColor = (isset($config['colorTexto']) && $config['colorTexto']) ? $config['colorTexto'] : (
        (isset($config['colorPrimario']) && $config['colorPrimario']) ? $config['colorPrimario'] : (
            (isset($config['colorPrincipal']) && $config['colorPrincipal']) ? $config['colorPrincipal'] : (
                (isset($config['colorDorado']) && $config['colorDorado']) ? $config['colorDorado'] : ((isset($config['colorTextoSecundario']) && $config['colorTextoSecundario']) ? $config['colorTextoSecundario'] : '#4b5563')
            )
        )
    );
    if (!$primaryColor || strtolower($primaryColor) === '#4b5563') {
        $primaryColor = '#d4af37'; // dorado fallback
    }
    $hex = trim($primaryColor);
    if ($hex && $hex[0] !== '#') { $hex = '#'.$hex; }
    if (strlen($hex) === 4) {
        $hex = '#'.str_repeat($hex[1],2).str_repeat($hex[2],2).str_repeat($hex[3],2);
    }
    $r = 75; $g = 85; $b = 99;
    if (preg_match('/^#([0-9a-fA-F]{6})$/',$hex,$m)) {
        $rgb = $m[1];
        $r = hexdec(substr($rgb,0,2));
        $g = hexdec(substr($rgb,2,2));
        $b = hexdec(substr($rgb,4,2));
    }
    $luminance = 0.299*$r + 0.587*$g + 0.114*$b;
    $contrast = ($luminance > 186) ? '#111111' : '#ffffff';
    echo '<style>:root{--sm-primary:'.htmlspecialchars($hex).';--sm-primary-700:'.htmlspecialchars($hex).';--sm-primary-contrast:'.htmlspecialchars($contrast).';}</style>';
} catch (Exception $e) {}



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
$notas=isset($_POST['notas']) ? $_POST['notas'] : '';
$metodoElegido=isset($_POST['metodo_pago']) ? intval($_POST['metodo_pago']) : null;

if ($metodoElegido === null || $metodoElegido === 0) {
    alertarNew('Error', 'Debe seleccionar un método de pago', 'error');
    redireccionarLento('checkout');
    exit();
}

$idUsuario=1;
//$idUsuario=$_SESSION['login']['idUsuario'];
 //$email=($_SESSION['login']['email']);
 $total=0;
;
$resul=altaVenta($total, $nombre, $idUsuario,  $notas, $cp, $idLocalidad, $idProvincia, $celular, $metodoElegido);
$idVenta= getVentaByCod($resul)[0]['idVenta'];


$data=["direccion"=>$_POST['direccion']];
insertarOActualizar($data,'ventas','idVenta',$idVenta);


$codVenta=$resul;
if (strlen($resul)>3) {
//print_r($config['direccion_email_automatizados']);
if (0) {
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
               $re3sul=       enviaMailVenta($config['direccion_email_automatizados'], 'Nuevo pedido en la web! ', $cuerpo);
}




    alertarNew('Gracias por su pedido', 'Su pedido fue guardado con el codigo '.$resul.' <br> en instantes sera redireccionado', 'success');
    unset($_SESSION['carrito']);
      //borrarCarrito($_SESSION['idCarrito']);
    redireccionarLento('pedido?codigo='.$resul);
    echo '<a href="pedido?codigo='.$resul.'>ir</a>';
    exit();
}



}




 ?>
    <!--Body Content-->
    <div id="page-content">
        <!--Breadcrumbs-->
        <div class="tesggg">
            <div class="container breadcrumbs">
                <a href="index" title="Volver al inicio">Inicio</a>
                <span aria-hidden="true">›</span>
                <span>Finalizar Compra</span>
            </div>
        </div>
        <!--End Breadcrumbs-->
        
        <div class="container mt-4 mb-5">
            <!-- Instrucciones de checkout desde BD -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="ck-content" style="padding:1.25rem; border-radius:8px; background:rgba(255,248,220,0.5); border:1px solid rgba(240,230,140,0.6);">
                        <div style="color:#1a1a1a; font-weight:500;">
                        <?php 
                        $contenido=get('secciones_web',4,'idSeccion')[0]['contenido'];
                        echo $contenido;
                        ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row billing-fields">
                <div class="col-xl-6 col-lg-6 col-md-12 col-sm-12 mb-4">
                    <div class="card h-100" style="border-radius:8px; box-shadow:0 2px 8px rgba(0,0,0,.1); border:1px solid rgba(255,255,255,.1); background:transparent;">
                        <div class="card-header text-white" style="background:var(--sm-primary); border-radius:8px 8px 0 0; padding:1rem 1.25rem;">
                            <h5 class="mb-0" style="font-weight:700;"><i class="fas fa-user-circle mr-2"></i>Datos del Pedido</h5>
                        </div>
                        <div class="card-body" style="padding:1.5rem; background:transparent;">
                            <form method="post" id="formu1">
                                <fieldset>
                                    <div class="form-group">
                                        <label for="input-firstname" style="font-weight:600;">Nombre de fantasía <span class="text-danger">*</span></label>
                                        <input name="nombre_fantasia" id="input-firstname" type="text" class="form-control" required placeholder="Ej: Mi Negocio S.A." style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15);">
                                    </div>
                                </fieldset>

                                <fieldset>
                                    <div class="form-group">
                                        <label for="txtdireccion" style="font-weight:600;">Dirección <span class="text-danger">*</span></label>
                                        <input name="direccion" id="txtdireccion" type="text" class="form-control" required placeholder="Calle, número, piso, depto" style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15);">
                                    </div>
                                    <div class="row">
                                        <div class="form-group col-md-6">
                                            <label for="idProvincia" style="font-weight:600;">Provincia <span class="text-danger">*</span></label>
                                            <select name="idProvincia" id="idProvincia" class="form-control" onchange="llenaLocalidades(this.value)" required style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15);">
                                                <option value="">Seleccione una Provincia</option>
                                                <?php foreach (getProvincias() as $key => $provincia) { ?>
                                                <option value="<?=$provincia['idProvincia']?>"><?=$provincia['nombre']?></option>
                                                <?php } ?>
                                            </select>
                                        </div>
                                        <div class="form-group col-md-6">
                                            <label for="idLocalidad" style="font-weight:600;">Localidad <span class="text-danger">*</span></label>
                                            <select name="idLocalidad" id="idLocalidad" class="form-control" onchange="getCodigoPostal(this.value)" required style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15);">
                                                <option value="">Seleccione localidad...</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="form-group col-md-6">
                                            <label for="celular" style="font-weight:600;">Celular de Contacto <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="celular" id="celular" placeholder="Ej: 3515123456" required style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15);">
                                        </div>
                                        <div class="form-group col-md-6">
                                            <label for="cp" style="font-weight:600;">Código Postal <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="cp" id="cp" placeholder="Código Postal" readonly style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.05); border:1px solid rgba(255,255,255,.1);">
                                        </div>
                                    </div>
                                </fieldset>

                                <fieldset>
                                    <div class="form-group">
                                        <label for="notas" style="font-weight:600;">Notas sobre el Pedido</label>
                                        <textarea class="form-control" rows="3" name="notas" placeholder="Información adicional para su pedido (opcional)" style="border-radius:6px; padding:.6rem .75rem; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.15);"></textarea>
                                    </div>
                                </fieldset>
                        </div>
                    </div>
                </div>

                <div class="col-xl-6 col-lg-6 col-md-12 col-sm-12 mb-4">
                    <div class="card h-100" style="background:transparent; border-radius:8px; box-shadow:0 2px 12px rgba(0,0,0,.3); border:1px solid rgba(255,255,255,.1);">
                        <div class="card-header" style="background:#000; color:var(--sm-primary); border-radius:8px 8px 0 0; padding:1rem 1.25rem; border-bottom:1px solid rgba(255,255,255,.1);">
                            <h5 class="mb-0" style="font-weight:700; color:var(--sm-primary);"><i class="fas fa-shopping-cart mr-2"></i>Resumen de su Pedido</h5>
                        </div>
                        <div class="card-body" style="padding:1.5rem; background:transparent;">
                            <div class="table-responsive order-table"> 
                                <table class="table table-sm" style="margin-bottom:1rem; color:#fff;">
                                    <thead style="background:#000 !important; border-bottom:2px solid rgba(255,255,255,.2);">
                                        <tr style="background:#000 !important;">
                                            <th colspan="2" style="padding:.75rem .65rem; font-weight:600; color:var(--sm-primary) !important; background:#000 !important;">Producto</th>
                                            <th class="text-center" style="padding:.75rem .65rem; font-weight:600; color:var(--sm-primary) !important; background:#000 !important;">Precio</th>
                                            <th class="text-center" style="padding:.75rem .65rem; font-weight:600; color:var(--sm-primary) !important; background:#000 !important;">Cant.</th>
                                            <th class="text-right" style="padding:.75rem .65rem; font-weight:600; color:var(--sm-primary) !important; background:#000 !important;">Subtotal</th>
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

                                    $precioUnitario=$producto['precio'];
                                    $unidad=getUnidad($producto['idUnidad']);
                                    $simbolo_unidad=$unidad[0]['simbolo'];
                                    if (isset($carrito['idProductoStock'])) {
                                        $stock=getProductoStock($carrito['idProductoStock']);
                                     
                                        $cantidad=$stock[0]['unidades'];
                                    }else{
                                        $cantidad=$carrito['cantidad'];
                                    }
                                $precio=$precioUnitario*$cantidad;
                                         if ($producto['precioUsdMayorista']>0) {
         $precioUnitario=($producto['precioUsdMayorista']*$config['cambioUsd']);
            $precio=($producto['precioUsdMayorista']*$config['cambioUsd'])*$cantidad;
    }
                                   

                                     $totalCarrito+= $precio;
                                    $subtotalLinea+=$precio;
                                ?>

       <tr style="border-bottom:1px solid rgba(255,255,255,.08);">
                                            <td class="text-center align-middle" style="width:60px; padding:.6rem;">
                                                <img class="rounded" style="width: 50px; height:50px; object-fit:cover; border-radius:6px;" src="./producto_foto/<?=$foto1?>" alt="<?=$producto['nombre'];?>">
                                            </td>
                                            <td class="align-middle" style="padding:.6rem;">
                                                <div style="font-weight:600; line-height:1.3;"><?=$producto['nombre'];?></div>
                                                <small style="font-size:.85rem; opacity:.8;"><?=$producto['detalle'];?></small>
                                            </td>
                                            <td class="text-center align-middle" style="padding:.6rem;">$<?=number_format($precioUnitario,2,'.',',')?></td>
                                            <td class="text-center align-middle" style="padding:.6rem;"><?=$cantidad?> <?=$simbolo_unidad?></td>
                                            <td class="text-right align-middle" style="padding:.6rem; font-weight:700;">$<?=number_format($subtotalLinea,2,'.',',')?></td>
                                        </tr>

                            <?php } ?>
                                    </tbody>
                                    <tfoot style="background:rgba(255,255,255,.08); border-top:2px solid rgba(255,255,255,.2);">
                                        <tr>
                                            <td colspan="4" class="text-right align-middle" style="padding:.75rem 1rem; font-size:1.1rem; font-weight:700; color:#fff !important;">
                                                Total del Pedido:
                                            </td>
                                            <td class="text-right align-middle" style="padding:.75rem 1rem; font-size:1.25rem; font-weight:700; color:var(--sm-primary) !important;">
                                                $<?=number_format($totalCarrito,2,'.',',')?>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        
                        <hr style="margin:0; border-color:rgba(255,255,255,.1);" />

                        <div class="your-payment" style="padding:1.5rem;">
                            <h2 class="payment-title mb-3" style="font-size:1.2rem; font-weight:700;">Método de pago</h2>
                            <div class="payment-method" id="payment-method">
                                <div class="payment-accordion">
                                    <div id="accordion" class="payment-section">
                                        <div class="card mb-2" style="background:transparent; border-radius:6px; overflow:hidden; border:1px solid rgba(255,255,255,.15);">
                                            <div class="card-header" style="background:rgba(255,255,255,.05); padding:.75rem 1rem; border-bottom:1px solid rgba(255,255,255,.1);">
                                                <a class="card-link d-flex align-items-center justify-content-between" data-toggle="collapse" href="#collapseOne" style="text-decoration:none; font-weight:600;">
                                                    <span><i class="fas fa-university mr-2"></i>Transferencia Bancaria Directa</span>
                                                    <i class="fas fa-chevron-down"></i>
                                                </a>
                                            </div>
                                            <div id="collapseOne" class="collapse" data-parent="#accordion">
                                                <div class="card-body" style="padding:1rem; background:rgba(255,255,255,.03);">
                                                    <p class="no-margin" style="font-size:.95rem; opacity:.85; margin-bottom:.75rem;">Al finalizar el pedido se mostrarán los datos del alias y CBU para realizar la transferencia bancaria.</p>
                                                    <label class="d-flex align-items-center" style="cursor:pointer; user-select:none;">
                                                        <input type="radio" name="metodo_pago" id="transferencia" value="1" onchange="nose(this.checked)" class="mr-2" style="width:18px; height:18px;">
                                                        <span style="font-weight:600;">Seleccionar Transferencia</span>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card mb-2" style="background:transparent; border-radius:6px; overflow:hidden; border:1px solid rgba(255,255,255,.15);">
                                            <div class="card-header" style="background:rgba(255,255,255,.05); padding:.75rem 1rem; border-bottom:1px solid rgba(255,255,255,.1);">
                                                <a class="collapsed card-link d-flex align-items-center justify-content-between" data-toggle="collapse" href="#collapseTwo" style="text-decoration:none; font-weight:600;">
                                                    <span><i class="fab fa-cc-mastercard mr-2"></i>MercadoPago</span>
                                                    <i class="fas fa-chevron-down"></i>
                                                </a>
                                            </div>
                                            <div id="collapseTwo" class="collapse" data-parent="#accordion">
                                                <div class="card-body" style="padding:1rem; background:rgba(255,255,255,.03);">
                                                    <p class="no-margin" style="font-size:.95rem; opacity:.85; margin-bottom:.75rem;">Si selecciona esta opción se creará su pedido y se abrirá la ventana de MercadoPago para poder realizar el pago.</p>
                                                    <label class="d-flex align-items-center" style="cursor:pointer; user-select:none;">
                                                        <input type="radio" name="metodo_pago" id="mercadopago" value="2" onchange="nose2(this.checked)" class="mr-2" style="width:18px; height:18px;">
                                                        <span style="font-weight:600;">Seleccionar MercadoPago</span>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="order-button-payment mt-4">
                                    <button onclick="envia()" type="button" class="btn btn-lg btn-block" style="background:var(--sm-primary); color:#fff; border:none; border-radius:8px; padding:1rem; font-weight:700; font-size:1.1rem; box-shadow:0 3px 10px rgba(0,0,0,.3); transition:.2s;">
                                        <i class="fas fa-check-circle mr-2"></i>Finalizar mi pedido
                                    </button>
                                </div>
</form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>





<script type="text/javascript">
function nose(transferencia){
   // Radio buttons se desmarcán automáticamente entre sí
}
function nose2(mercadopago){
   // Radio buttons se desmarcán automáticamente entre sí
}



</script>




     
    </div> <!-- end page content -->
    <!--End Body Content-->
    <?php include('includes/footer.php'); ?>


                   <script type="text/javascript">
                      function envia(){
                        if ($('#input-firstname').val().length === 0) {
                             swal.fire('error','El nombre no puede estar vacio', 'error')
                           $('#input-firstname').addClass("border border-danger");
                        }else if ( $("#transferencia").is(':not(:checked)') && $("#mercadopago").is(':not(:checked)')) {
                              $('#payment-method').addClass("border border-danger");
                              swal.fire('error','Debe seleccionar un Metodo de Pago para poder finalizar su pedido', 'error')
                        }else if ( $('#celular').val().length === 0) {
                               $('#celular').addClass("border border-danger");
                              swal.fire('error','El numero de telefono no puede estar vacio!!!', 'error')
                        }else if ( $('#cp').val().length === 0) {
                              swal.fire('error','Debe completar la direccion, provincia y localidad para poder continuar!!!', 'error')
                              $('#txtdireccion').addClass("border border-danger");
                              $('#idProvincia').addClass("border border-danger");
                              $('#idLocalidad').addClass("border border-danger");
                        }

                        else{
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