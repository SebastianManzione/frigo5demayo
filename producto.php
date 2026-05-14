<?php 
$web=1;
include('sistema/includes.php');
// Inyectar variables de color desde config para alinear UI con carrito (dorado y contraste)
try {
    $primaryColor = (isset($config['colorTexto']) && $config['colorTexto']) ? $config['colorTexto'] : (
        (isset($config['colorPrimario']) && $config['colorPrimario']) ? $config['colorPrimario'] : (
            (isset($config['colorPrincipal']) && $config['colorPrincipal']) ? $config['colorPrincipal'] : '#4b5563'
        )
    );
    $hex = trim($primaryColor);
    if ($hex && $hex[0] !== '#') { $hex = '#'.$hex; }
    if (strlen($hex) === 4) { $hex = '#'.str_repeat($hex[1],2).str_repeat($hex[2],2).str_repeat($hex[3],2); }
    $r=75;$g=85;$b=99;
    if (preg_match('/^#([0-9a-fA-F]{6})$/',$hex,$m)) {
        $rgb=$m[1]; $r=hexdec(substr($rgb,0,2)); $g=hexdec(substr($rgb,2,2)); $b=hexdec(substr($rgb,4,2));
    }
    $lum = 0.299*$r + 0.587*$g + 0.114*$b; $contrast = ($lum > 186) ? '#111111' : '#ffffff';
    echo '<style>:root{--sm-primary:'.htmlspecialchars($hex).';--sm-primary-700:'.htmlspecialchars($hex).';--sm-primary-contrast:'.htmlspecialchars($contrast).';}</style>';
} catch (Exception $e) {}
if ($_SERVER['REQUEST_METHOD'] == 'GET' && is_numeric($_GET['producto'])){
$idProducto=$_GET['producto'];
$producto=getProducto($idProducto);

if (empty($producto) || count($producto)<1) {
    alertarNew('Error', "El producto no existe", "error");
    redireccionarLento('tienda');
    exit();
}

$categoria=getCategoriasProducto($producto['idProducto']);
$unidad=getUnidad($producto['idUnidad'])[0];

if (!isset( $categoria[0]['nombre'])) {
   $nombreCat="Sin Categoría";
   $idCat;

}else{
       $nombreCat= $categoria[0]['nombre'];
       $idCat=$categoria[0]['idCategoria'];
}
$categoriaPadre=getCategoria($producto['idCategoriaPadre']);
 //print_r($categoria);
$variaciones=getVariacionesProducto($producto['codProd']);

$fotos=array();        

/*************************/

foreach ($variaciones as $key => $variacion) {
    $fotosVariacion=getFotosProducto($variacion['idProducto']);
    if($fotosVariacion[0]['nombre'] != 'default.png'){
        array_push($fotos,$fotosVariacion[0]);
    }
}

/*************************/

// Calcular precio para SEO y display
// Prioridad: USD -> precioMayorista -> precio
$precioProducto = 0;

if (isset($producto['precioUsdMayorista']) && (float)$producto['precioUsdMayorista'] > 0) {
    $precioProducto = (float)$producto['precioUsdMayorista'] * (float)$config['cambioUsd'];
} elseif (isset($producto['precioMayorista']) && (float)$producto['precioMayorista'] > 0) {
    $precioProducto = (float)$producto['precioMayorista'];
} elseif (isset($producto['precio']) && (float)$producto['precio'] > 0) {
    $precioProducto = (float)$producto['precio'];
}

// SEO Meta Tags
$pageTitle = $producto['nombre'] . ' - Somelier Meats';
$pageDescription = mb_substr(strip_tags($producto['descripcion']), 0, 155) . '...';
$precioProductoMeta = number_format($precioProducto, 2);

} else{

    redireccionarLento('tienda');
    exit();
}

 ?>
    <link rel="stylesheet" href="sistema/js/ckeditor.css">
    
    <!-- Schema.org Product Markup -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org/",
      "@type": "Product",
      "name": "<?=htmlspecialchars($producto['nombre'], ENT_QUOTES)?>",
      "description": "<?=htmlspecialchars(strip_tags($producto['descripcion']), ENT_QUOTES)?>",
      "image": "<?='http'.((isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']=='on')?'s':'').'://'.$_SERVER['HTTP_HOST'].'/producto_foto/'.$foto1?>",
      "sku": "<?=$producto['codProd']?>",
      "offers": {
        "@type": "Offer",
        "price": "<?=$precioProductoMeta?>",
        "priceCurrency": "ARS",
        "availability": "<?=$tieneStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock'?>"
      }
    }
    </script>
    
    <!--Body Content-->
         <!--Body Content-->
        <div id="page-content">
            <!--MainContent-->
            <div id="MainContent" class="main-content" role="main">  
                   <!--Breadcrumb-->
                <div class="tesggg">
                    <div class="container breadcrumbs">
                        <a href="index" title="Volver al inicio">Inicio</a>
                        <span aria-hidden="true">›</span>
                        <span><a href="tienda">Tienda</a></span>
                        <span aria-hidden="true">›</span>
                        <span><a href="tienda?idCategoria=<?=$idCat?>"><?=$nombreCat?></a></span>
                    </div>
                </div>

      
                <div id="ProductSection-product-template" class="product-template__container prstyle1 container product-page-dark">
                    <!--product-single-->
                    <div class="product-single">


<div class="row " >
   <div class="col-lg-6 col-md-6 col-sm-12 col-12 " >
                                <div class="product-details-img" >
                                    
                                    <div class="product-zoom-right pl-20 ">
                                        <div class="">
                            <?php 

                             $fotos=getFotosProducto($idProducto);
                             $bulto=$producto['bulto'];
                             $oldPrice='';
                             
                             if ($producto['precioAnterior']>0) {
                                 $oldPrice='<s class="precio-anterior"><span class="money">$'.$producto['precioAnterior'].'</span></s>';
                             }
                             
                             $foto1=$fotos[0]['nombre'];
                             $altText = htmlspecialchars($producto['nombre']);
                             ?>
                                            <img class="blur-up lazyload zoompro" alt="<?=$altText?>" id="fotoProd" src="./producto_foto/<?=$foto1?>" />
                                        </div>
                                                                    
                                    </div>
                   
        
                                </div>
                            </div>
                            <div class="col-lg-6 col-md-6 col-sm-12 col-12">
                                    <div class="product-single__meta">
                                        <h1 class="product-single__title"><?=$producto['nombre']?></h1>
                                    
                                      
                                        <div class="product-single__price product-single__price-product-template">
                               

                                      
                                            
                                            <span class="product-price__price product-price__price-product-template product-price__sale product-price__sale--single">
                                                <span id="ProductPrice-product-template">$<span class="money"><?=number_format($precioProducto,2)?></span>/<?=$unidad['simbolo']?></span>
                                                <?php if($oldPrice){ echo ' '.$oldPrice; } ?>
                                            </span> 

                                            
                                        </div>
                                        
                                        <div class="ck-content producto-descripcion">
                                            <?=$producto['descripcion']?>
                                        </div>
                                        
                                        </div> 
                                    <div class="product-single__description rte" >
                                    
                 <form method="post" id="form1" action="carrito" >
<input type="hidden" name="idProducto" value="<?=$idProducto?>">

   <?php
   $stock=getStockProducto($idProducto);
   $tieneStock = tieneStockDisponible($idProducto);
   
if ($producto['stockPieza'] && count($stock) > 0) { //si el producto usa stock por pieza
  
    // Usar el precio ya calculado arriba
    $precioBase = $precioProducto;
    $tramosMayoristas = [
        ['desde' => (float)($producto['unidadesMayorista1'] ?? 0), 'precio' => (float)($producto['precioMayorista1'] ?? 0)],
        ['desde' => (float)($producto['unidadesMayorista2'] ?? 0), 'precio' => (float)($producto['precioMayorista2'] ?? 0)],
        ['desde' => (float)($producto['unidadesMayorista3'] ?? 0), 'precio' => (float)($producto['precioMayorista3'] ?? 0)]
    ];
?>
<div class="form-group">
    <label class="lbl">Elegí tu pieza</label>
    <input type="hidden" name="idProductoStock" id="idProductoStock" value="">
    <table class="tabla-piezas">
        <thead>
            <tr>
                <th style="width:48px;"></th>
                <th>Peso</th>
                <th>Estimado</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (getStockProducto($idProducto) as $key => $value) { 
                $idPS = $value['idProductoStock'];
                $un = (float)$value['unidades'];
                $estimado = $un * $precioBase;
            ?>
            <tr>
                <td>
                    <input type="radio" name="pieza_sel" value="<?=$idPS?>,<?=$un?>" onclick="calculaPrecio(this.value)" aria-label="Seleccionar pieza de <?=number_format($un,3)?> <?=$unidad['simbolo']?>">
                </td>
                <td class="peso"><?= number_format($un,3) ?> <?=$unidad['simbolo']?></td>
                <td>$<?= number_format($estimado,2) ?></td>
            </tr>
            <?php } ?>
        </tbody>
    </table>
    <small class="form-text text-muted">Hay piezas disponibles</small>
</div>

<script type="text/javascript">
    var precio = <?=json_encode($precioBase)?>;
    precio = parseFloat(precio);
    var tramosMayoristas = <?=json_encode($tramosMayoristas)?>;

    function precioUnitarioPorCantidad(cantidad) {
        var cantidadNum = parseFloat(cantidad);
        if (isNaN(cantidadNum) || cantidadNum <= 0) {
            cantidadNum = 1;
        }

        var precioUnitario = parseFloat(precio) || 0;
        var tramosOrdenados = (tramosMayoristas || []).slice().sort(function(a, b) {
            return parseFloat(b.desde || 0) - parseFloat(a.desde || 0);
        });

        for (var i = 0; i < tramosOrdenados.length; i++) {
            var tramo = tramosOrdenados[i] || {desde: 0, precio: 0};
            if (parseFloat(tramo.desde || 0) > 0 && parseFloat(tramo.precio || 0) > 0 && cantidadNum >= parseFloat(tramo.desde)) {
                return parseFloat(tramo.precio);
            }
        }

        return precioUnitario;
    }

    function calculaPrecio(idProductoPrecio){
        if (!idProductoPrecio || idProductoPrecio === "") {
            $('#precio').text('0.00');
            $('#idProductoStock').val('');
            $('#btnAgregarCarrito').prop('disabled', true);
            return;
        }
        $('#idProductoStock').val(idProductoPrecio);
        var tempp = idProductoPrecio.split(',');
        var unidades = parseFloat(tempp[1]);
        var precioUnitario = precioUnitarioPorCantidad(unidades);
        var total = unidades * precioUnitario;
        $('#precio').text(total.toFixed(2));
        $('#btnAgregarCarrito').prop('disabled', false);
    }

    // Deshabilitar botón inicialmente hasta que se elija una pieza
    $(document).ready(function(){
        $('#btnAgregarCarrito').prop('disabled', true);
    });
</script>
<?php
} else if (!$producto['stockPieza'] && $producto['stock'] > 0) { //si el producto no usa stock por pieza y TIENE stock
    $precioUnit = obtenerPrecioBaseMayoristaProducto($producto);
    $tramosMayoristas = [
            ['desde' => (float)($producto['unidadesMayorista1'] ?? 0), 'precio' => (float)($producto['precioMayorista1'] ?? 0)],
            ['desde' => (float)($producto['unidadesMayorista2'] ?? 0), 'precio' => (float)($producto['precioMayorista2'] ?? 0)],
            ['desde' => (float)($producto['unidadesMayorista3'] ?? 0), 'precio' => (float)($producto['precioMayorista3'] ?? 0)]
    ];
 ?>
 <div class="form-group">
    <label for="cantidad">Cantidad</label>
    <input type="number" name="cantidad" id="cantidad" value="1" min="1" max="<?=$producto['stock']?>" class="form-control-sm" placeholder="Cantidad" onchange="calculaPrecioUn(this.value)"  required>
    <small class="form-text text-muted">Disponible</small>
 </div>
 <script type="text/javascript">
   var precio=<?=json_encode($precioUnit);?>;
   var tramosMayoristas=<?=json_encode($tramosMayoristas);?>;
   var stockDisponible = <?=$producto['stock']?>;

function precioUnitarioPorCantidad(cantidad) {
    var cantidadNum = parseFloat(cantidad);
    if (isNaN(cantidadNum) || cantidadNum <= 0) {
        cantidadNum = 1;
    }

    var precioUnitario = parseFloat(precio) || 0;
    var tramosOrdenados = (tramosMayoristas || []).slice().sort(function(a, b) {
        return parseFloat(b.desde || 0) - parseFloat(a.desde || 0);
    });

    for (var i = 0; i < tramosOrdenados.length; i++) {
        var tramo = tramosOrdenados[i] || {desde: 0, precio: 0};
        if (parseFloat(tramo.desde || 0) > 0 && parseFloat(tramo.precio || 0) > 0 && cantidadNum >= parseFloat(tramo.desde)) {
            return parseFloat(tramo.precio);
        }
    }

    return precioUnitario;
}
   
window.onload = function() {
    calculaPrecioUn(1);
}

function calculaPrecioUn(cantidad){
    cantidad = parseInt(cantidad);
    
    if (cantidad > stockDisponible) {
        alert('La cantidad solicitada supera el stock disponible (' + stockDisponible + ' unidades)');
        $('#cantidad').val(stockDisponible);
        cantidad = stockDisponible;
    }
    
    if (cantidad < 1) {
        $('#cantidad').val(1);
        cantidad = 1;
    }
    
    var precioUnitario = precioUnitarioPorCantidad(cantidad);
    var total = cantidad * precioUnitario;
    $('#precio').text(total.toFixed(2));
}


</script>

 <?php  
    } else { // SIN STOCK
?>
<div class="alert-warning-dark" role="alert">
    <div style="display: flex; align-items: center; gap: 10px;">
        <span class="icon"><?=getIcono('lista')?></span>
        <div>
            <strong>Sin stock disponible</strong>
            <p style="margin: 5px 0 0 0;">Este producto no tiene stock en este momento. Por favor, consultá por disponibilidad.</p>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function(){
        $('#btnAgregarCarrito').prop('disabled', true);
        $('#btnAgregarCarrito').html('<i class="fas fa-ban"></i> Sin stock');
        $('#btnAgregarCarrito').css('opacity', '0.5');
        $('#precio').text('0.00');
    });
</script>

<?php
}
?> 
            



<?php
// Fraccionamiento: mostrar si tiene fraccionamientos asignados
$fraccionamiento=getFraccionamientoProducto($idProducto);

// Solo mostrar si hay fraccionamientos asignados
if (count($fraccionamiento) > 0) {
?>
<div class="form-group">
    <label class="lbl">Elegí la forma de corte</label>
<select name="idFraccionamiento" class="form-control-sm">
<?php
 foreach ($fraccionamiento as $key => $value) {
?>
<option value="<?=$value['idFraccionamiento']?>"><?= $value['nombre'] ?> </option>
<?php
 } ?>
</select>
</div>
<?php
}
?>

                 </form>                        
                         </div>
                                       
                        </div>

                    </div> 


                    <div class="d-flex flex-row-reverse align-items-center prod-actions" style="gap:1rem;">


  <div>

 <a class="btn btn-secondary btn-back" href="tienda" aria-label="Volver a la tienda"><?=getIcono('volver')?> <span>Volver</span></a>
     <a class="btn btn-primary btn-add" id="btnAgregarCarrito" onclick="envia()" title="Agregar al carrito" aria-label="Agregar al carrito"><?=getIcono('carrito')?> <span>Agregar al carrito</span></a>


  </div>
    <div class="total-box">
                        <span class="label">Total:</span> <span class="value">$<span class="money" id="precio">0</span></span>
  </div>
</div>
                    <!--End-product-single-->
         

</div>

    </div>
    <!--End Body Content-->
    <?php include('includes/footer.php'); ?>






                   <script type="text/javascript">



function saberdata(){
    var dataId = $('.slick-current').attr("data-slick-index");    
    console.log(dataId);
}

                      function envia(){
                  var stockPieza=<?=$producto['stockPieza']?>;
                  var tieneStock=<?=$tieneStock ? 'true' : 'false'?>;
                  var continuar=true;
                  
                  // Verificar si hay stock
                  if(!tieneStock){
                      Swal.fire("Sin stock", "Este producto no tiene stock disponible", "warning");
                      return false;
                  }
                  
                  if(stockPieza==1){
                      var selectPieza = $("#idProductoStock").val();
                      
                      if(!selectPieza || selectPieza == "" || selectPieza == -5){
                          continuar=false;
                          Swal.fire("Debe seleccionar una pieza", "Por favor, elegí la pieza que deseas comprar", "warning");
                          return false;
                      }
                  } else {
                      // Validar cantidad para stock normal
                      var cantidad = parseInt($("#cantidad").val());
                      var stockDisponible = <?=$producto['stock']?>;
                      
                      if(cantidad < 1){
                          Swal.fire("Cantidad inválida", "La cantidad debe ser al menos 1", "warning");
                          return false;
                      }
                      
                      if(cantidad > stockDisponible){
                          Swal.fire("Stock insuficiente", "Solo hay " + stockDisponible + " unidades disponibles", "warning");
                          return false;
                      }
                  }

                if (continuar==true){
    
                $('#form1').submit()

    }


                  }
                       // $('#form1').submit()
                      
                    /*   function calcula(key, operacion){

                        var bulto= $('#bulto'+key).val();
                        bulto=parseFloat(bulto);

                         var cant= $('#cantidad'+key).val();
                        cant=parseFloat(cant);

                       var precio= parseFloat($('#precio'+key).text());
                   
                       var totalActual=parseFloat($('#precio').text());
  
                       if (operacion == 'suma') {
                      
                        totalActual=totalActual+(precio*bulto);
                      
                          cant=cant+bulto;
                   

                       }
                       if (operacion== 'resta') {
                    if(cant>0){

                        totalActual=totalActual-(precio*bulto);
                      
                             cant=cant-bulto;
                    }
                            
                       }

totalActual=totalActual.toFixed(2)

if (isNaN(totalActual)) {
 $('#precio').text('');
 $('#cantidad'+key).val(cant)

}else{
     $('#precio').text(totalActual);
    $('#cantidad'+key).val(cant)
}



                        

                    

                       }*/
                   </script>

          <script type="text/javascript">
           
           function vistaPreviaVariacion(img){

/*
data-image="./producto_foto/<?=$foto1?>" data-zoom-image="./producto_foto/<?=$foto1?>" class="slick-slide slick-cloned" data-slick-index="<?=$key?>"
*/
$("#fotoProd").css("opacity",'0.2');
$("#fotoProd").css("background-image",'url:('+img+')');
$("#fotoProd").attr("data-zoom-image",img);
setTimeout(() => { 
$("#fotoProd").attr("src",img);
    $("#fotoProd").css("opacity",'1');
 }, 250);
$("#fotoProd").attr("data-src",img);

           }
       </script>
                     <script type="text/javascript">
 $('.product-dec-slider-2').slick('slide', 4);
                   
                     </script>   