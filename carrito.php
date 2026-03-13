<?php 
$web=1;
include('sistema/includes.php');

// Inyectar variables de color desde config para alinear la UI con la tabla someliermeats.config
try {
    // Preferir explícitamente el dorado configurado en colorTexto
    $primaryColor = (isset($config['colorTexto']) && $config['colorTexto']) ? $config['colorTexto'] : (
        (isset($config['colorPrimario']) && $config['colorPrimario']) ? $config['colorPrimario'] : (
            (isset($config['colorPrincipal']) && $config['colorPrincipal']) ? $config['colorPrincipal'] : (
                (isset($config['colorDorado']) && $config['colorDorado']) ? $config['colorDorado'] : ((isset($config['colorTextoSecundario']) && $config['colorTextoSecundario']) ? $config['colorTextoSecundario'] : '#4b5563')
            )
        )
    );
    // Si seguimos con el slate por defecto, forzamos un dorado visible
    if (!$primaryColor || strtolower($primaryColor) === '#4b5563') {
        $primaryColor = '#d4af37'; // dorado fallback
    }
    // Normalizar y calcular contraste legible (blanco o casi negro) para textos sobre el primario
    $hex = trim($primaryColor);
    if ($hex && $hex[0] !== '#') { $hex = '#'.$hex; }
    if (strlen($hex) === 4) { // #abc -> #aabbcc
        $hex = '#'.str_repeat($hex[1],2).str_repeat($hex[2],2).str_repeat($hex[3],2);
    }
    $r = 75; $g = 85; $b = 99; // fallback slate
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

// --- Actualizar cantidad de un producto del carrito (solo productos normales, no piezas) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_qty'])) {
    $key = isset($_POST['key']) ? intval($_POST['key']) : -1;
    $nuevaCantidad = isset($_POST['cantidad']) ? intval($_POST['cantidad']) : 0;
    $cantidadFinal = $nuevaCantidad;
    $subtotalLinea = 0;
    $totalCarritoAjax = 0;
    $totalItemsNormalesAjax = 0;
    if ($key >= 0 && isset($_SESSION['carrito'][$key]) && $nuevaCantidad > 0) {
        $item = &$_SESSION['carrito'][$key];
        // Evitar editar productos por pieza
        if (!isset($item['idProductoStock'])) {
            // Validar contra stock disponible real del producto
            $productoTmp = getProducto($item['idProducto']);
            if ($productoTmp) {
                $stockDisponible = (int)$productoTmp['stock'];
                if ($nuevaCantidad > $stockDisponible) {
                    $nuevaCantidad = $stockDisponible; // clamp
                    alertarNew('Stock ajustado', 'Se ajustó la cantidad al stock disponible (' . $stockDisponible . ').', 'warning');
                } else {
                    alertarNew('Cantidad actualizada', 'La cantidad fue actualizada correctamente.', 'success');
                }
                $_SESSION['carrito'][$key]['cantidad'] = $nuevaCantidad;
                $cantidadFinal = $nuevaCantidad;
                // precio unitario como en la tabla
                $precioUnitarioTmp = $productoTmp['precio'];
                if ($productoTmp['precioUsdMayorista'] > 0) {
                    $precioUnitarioTmp = ($productoTmp['precioUsdMayorista'] * $config['cambioUsd']);
                }
                $subtotalLinea = $precioUnitarioTmp * $cantidadFinal;
            }
        } else {
            alertarNew('No permitido', 'Las piezas individuales no pueden modificar su cantidad.', 'warning');
        }
    }
    $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    if ($isAjax) {
        // Recalcular total del carrito y totales de resumen con la misma lógica de la tabla
        $totalCarritoAjax = 0;
        $totalItemsNormalesAjax = 0;
        if (!empty($_SESSION['carrito'])) {
            foreach ($_SESSION['carrito'] as $k => $cItem) {
                $productoIt = get('productos', $cItem['idProducto'], 'idProducto')[0];
                $precioUnit = $productoIt['precio'];
                if ($productoIt['precioUsdMayorista'] > 0) {
                    $precioUnit = ($productoIt['precioUsdMayorista'] * $config['cambioUsd']);
                }
                if (isset($cItem['idProductoStock'])) {
                    $stk = getProductoStock($cItem['idProductoStock']);
                    $cantIt = $stk[0]['unidades'];
                    $totalCarritoAjax += ($precioUnit * $cantIt);
                } else {
                    $cantIt = (int)$cItem['cantidad'];
                    $totalCarritoAjax += ($precioUnit * $cantIt);
                    $totalItemsNormalesAjax += $cantIt;
                }
            }
        }
        header('Content-Type: application/json');
        echo json_encode([
            'ok' => true,
            'key' => $key,
            'cantidad' => $cantidadFinal,
            'subtotalLinea' => round($subtotalLinea, 2),
            'totalCarrito' => round($totalCarritoAjax, 2),
            'totalItemsNormales' => $totalItemsNormalesAjax
        ]);
        exit();
    } else {
        header('Location: carrito');
        exit();
    }
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idProducto']) && is_numeric($_POST['idProducto'])){

$idProducto = $_POST['idProducto'];
$producto = getProducto($idProducto);

// Verificar que el producto exista
if(!$producto){
    alertarNew("Error", "El producto no existe", "danger");
    redireccionarLento('tienda');
    exit();
}

// Verificar stock disponible
if(!tieneStockDisponible($idProducto)){
    alertarNew("Sin stock", "Este producto no tiene stock disponible", "warning");
    redireccionarLento('producto?producto=' . $idProducto);
    exit();
}

$unidad=getUnidad($producto['idUnidad']);
$simbolo_unidad=$unidad[0]['simbolo'];

if (isset($_POST['idProductoStock'])) {
    $idProductoStock=explode(",", $_POST['idProductoStock'])[0];
    $stock=getProductoStock($idProductoStock);
    
    // Verificar que la pieza exista
    if(empty($stock)){
        alertarNew("Error", "La pieza seleccionada no existe", "danger");
        redireccionarLento('producto?producto=' . $idProducto);
        exit();
    }
    
    // Verificar que la pieza no esté vendida
    if ($stock[0]['vendido']>0) {
        alertarNew("Error", "La pieza ya no está disponible","danger");
        redireccionarLento('producto?producto=' . $idProducto);
        exit();
    }
    
    $idProductoStock=$stock[0]['idProductoStock'];
    $cantidad=$stock[0]['unidades'];
} else {
    // Para productos con stock normal, validar cantidad
    $cantidad = isset($_POST['cantidad']) ? intval($_POST['cantidad']) : 1;
    
    if($cantidad < 1){
        alertarNew("Error", "La cantidad debe ser al menos 1", "danger");
        redireccionarLento('producto?producto=' . $idProducto);
        exit();
    }
    
    if($cantidad > $producto['stock']){
        alertarNew("Stock insuficiente", "Solo hay " . $producto['stock'] . " unidades disponibles", "warning");
        redireccionarLento('producto?producto=' . $idProducto);
        exit();
    }
}


$estaEnElCarrito=0; 
// Evitar warnings cuando no llega idFraccionamiento en el POST
$idFraccionamientoPost = isset($_POST['idFraccionamiento']) ? intval($_POST['idFraccionamiento']) : 0;
if(isset($_POST['idProductoStock'])){ // si es un producto con stock por pieza
    
    $compruebaCarrito=array_search($idProductoStock, array_column($_SESSION['carrito'], 'idProductoStock'));   
     if($compruebaCarrito!== false){
    alertarNew("Error", "La pieza ya existe en su carrito","danger");
} else{
    array_push($_SESSION['carrito'], ['idProducto'=>$_POST['idProducto'], 'idFraccionamiento'=>$idFraccionamientoPost,  'idProductoStock'=>$idProductoStock, 'cantidad'=>$stock[0]['unidades']]); 
}




}else{ // si es un producto normal sin stock por pieza

     $compruebaCarrito=array_search($_POST['idProducto'], array_column($_SESSION['carrito'], 'idProducto')); 
     if($compruebaCarrito!== false){
        $_SESSION['carrito'][$compruebaCarrito]['cantidad']+= $_POST['cantidad'];
     }else{
         array_push($_SESSION['carrito'], ['idProducto'=>$_POST['idProducto'], 'idFraccionamiento'=>$idFraccionamientoPost, 'cantidad'=>$_POST['cantidad']]); 
     }

     
}



} ///if ($_SERVER['REQUEST_METHOD'] == 'POST' && isse


if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['eliminar']) && is_numeric($_GET['eliminar'])){
    //unset($_SESSION['carrito']);
    //echo $_GET['eliminar'];
    //echo $_SESSION['carrito'][$_GET['eliminar']]['idProducto'];
    //echo $_SESSION['idCarrito'];
//borrarDelCarritoUsuario($_SESSION['carrito'][$_GET['eliminar']]['idProducto'], $_SESSION['idCarrito']);
unset($_SESSION['carrito'][$_GET['eliminar']]);


   
}


if ($_SERVER['REQUEST_METHOD'] == 'GET' && (isset($_GET['limpiar']) || isset($_GET['vaciar']))){
    unset($_SESSION['carrito']);
    alertarNew('Carrito vacío', 'Se eliminaron todos los productos del carrito.', 'info');
    header('Location: carrito');
    exit();
}

// --- Eliminar ítem del carrito (AJAX) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['remove_item'])) {
    $key = isset($_POST['key']) ? intval($_POST['key']) : -1;
    if ($key >= 0 && isset($_SESSION['carrito'][$key])) {
        unset($_SESSION['carrito'][$key]);
    }
    $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    if ($isAjax) {
        // Recalcular totales
        $totalCarritoAjax = 0;
        $totalItemsNormalesAjax = 0;
        $totalPiezasAjax = 0;
        $totalPesoPiezasAjax = 0.0;
        if (!empty($_SESSION['carrito'])) {
            foreach ($_SESSION['carrito'] as $k => $cItem) {
                $productoIt = get('productos', $cItem['idProducto'], 'idProducto')[0];
                $precioUnit = $productoIt['precio'];
                if ($productoIt['precioUsdMayorista'] > 0) {
                    $precioUnit = ($productoIt['precioUsdMayorista'] * $config['cambioUsd']);
                }
                if (isset($cItem['idProductoStock'])) {
                    $stk = getProductoStock($cItem['idProductoStock']);
                    $cantIt = $stk[0]['unidades'];
                    $totalCarritoAjax += ($precioUnit * $cantIt);
                    $totalPiezasAjax += 1;
                    $totalPesoPiezasAjax += (float)$cantIt;
                } else {
                    $cantIt = (int)$cItem['cantidad'];
                    $totalCarritoAjax += ($precioUnit * $cantIt);
                    $totalItemsNormalesAjax += $cantIt;
                }
            }
        }
        header('Content-Type: application/json');
        echo json_encode([
            'ok' => true,
            'totalCarrito' => round($totalCarritoAjax, 2),
            'totalItemsNormales' => $totalItemsNormalesAjax,
            'totalPiezas' => $totalPiezasAjax,
            'totalPesoPiezas' => round($totalPesoPiezasAjax, 3),
            'distintos' => isset($_SESSION['carrito']) ? count($_SESSION['carrito']) : 0
        ]);
        exit();
    } else {
        header('Location: carrito');
        exit();
    }
}

// --- Vaciar carrito (AJAX) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['clear_cart'])) {
    unset($_SESSION['carrito']);
    $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode([
            'ok' => true,
            'totalCarrito' => 0,
            'totalItemsNormales' => 0,
            'totalPiezas' => 0,
            'totalPesoPiezas' => 0,
            'distintos' => 0
        ]);
        exit();
    } else {
        header('Location: carrito');
        exit();
    }
}


 ?>
    <!--Body Content-->
         <!--Body Content-->
        <div id="page-content">
            <!--MainContent-->

           <div class="tesggg">
                    <div class="container breadcrumbs">
                        <a href="index" title="Volver al inicio">Inicio</a>
                        <span aria-hidden="true">›</span>
                        <span><a href="tienda">Carrito</a></span>
                        
                        
                    </div>
                </div>
        </div>
         <div class="container">
            <div class="row">
                <div class="col-12 col-sm-12 col-md-8 col-lg-8 main-col">
                    <form action="checkout" method="post" id="form1" class="cart style2">
                        <input type="hidden" name="carrito">
                        <table>
                            <thead class="cart__row cart__header" >
                                <tr>
                                    <th class="text-center"></th>
                                    <th class="text-center"><?=getIcono('producto')?> Producto</th>
                                    <th class="text-center"><?=getIcono('caja')?> Fraccionamiento</th>
                                    <th class="text-center"><?=getIcono('moneda')?> Precio</th>
                                    <th class="text-center"><?=getIcono('lista')?> Cantidad</th>
                                    <th class="text-right"><?=getIcono('moneda')?> Subtotal</th>
                                    <th class="action text-center" title="Quitar"><?=getIcono('basura')?></th>
                                </tr>
                            </thead>
                            <tbody id="cart-body">

        <?php 
                                $totalCarrito=0;
                                $totalItemsNormales=0; // cantidad acumulada productos normales
                                $totalPiezas=0;         // cantidad de piezas (cada pieza cuenta como 1)
                                $totalPesoPiezas=0;     // suma de peso/unidades de piezas
                                
                                foreach ($_SESSION['carrito'] as $key => $carrito) {
                              $subtotalLinea=0;
                              $tipoFraccionamiento='';    
                               
 if (isset($carrito['idFraccionamiento'])) {
    $fraccionamiento = getFraccionamiento($carrito['idFraccionamiento']);
    if (is_array($fraccionamiento) && count($fraccionamiento) > 0 && isset($fraccionamiento[0]['nombre'])) {
        $tipoFraccionamiento = $fraccionamiento[0]['nombre'];
    } else {
        $tipoFraccionamiento = '';
    }
    if (is_array($fraccionamiento) && count($fraccionamiento) == 1) {
        // ...existing code...
    }
 }
                             
                         
                           
                                    $producto=get('productos',$carrito['idProducto'],'idProducto')[0];
                                    $unidad=getUnidad($producto['idUnidad']);
                                    $simbolo_unidad=$unidad[0]['simbolo'];
                                    
                                    $precioUnitario=$producto['precio'];
                                    if ($producto['precioUsdMayorista']>0) {
                                        $precioUnitario=($producto['precioUsdMayorista']*$config['cambioUsd']);
                                    }
                                    
                                    $idProducto=$producto['idProducto'];
                                    $fotos=getFotosProducto($idProducto);
               
                                    $foto1=$fotos[0]['nombre'];
                                    
                                    // Determinar si es stock por pieza
                                    $esPorPieza = false;
                                    if (isset($carrito['idProductoStock'])) {
                                        $esPorPieza = true;
                                        $stock=getProductoStock($carrito['idProductoStock']);
                                        $cantidad=$stock[0]['unidades'];
                                        $totalPiezas += 1;
                                        $totalPesoPiezas += (float)$cantidad; // asumimos unidades=kg o medida base
                                    } else {
                                        $cantidad=$carrito['cantidad'];
                                        $totalItemsNormales += (int)$cantidad;
                                    }

                                 
                                    $precio=$precioUnitario*$cantidad;
                                    $totalCarrito+= $precio;
                                    $subtotalLinea+=$precio;
                                ?>

    <tr class="cart__row border-bottom line1 cart-flex border-top" data-key="<?=$key?>" data-tipo="<?=$esPorPieza ? 'pieza' : 'normal'?>" data-unit-price="<?=number_format($precioUnitario,2,'.','')?>">
                                    <td class="cart__image-wrapper cart-flex-item">
                                        <a href="producto?producto=<?=$idProducto?>"><img class="cart__image" src="./producto_foto/<?=$foto1?>" alt="<?=htmlspecialchars($producto['nombre'])?>" style="height: 50px; width: 50px;"></a>
                                    </td>
                                    <td class="cart__meta small--text-left cart-flex-item">
                                        <div class="list-view-item__title">
                                            <a href="producto?producto=<?=$idProducto?>"><?=$producto['nombre'];?></a>
                                            <?php if($esPorPieza){ ?>
                                                <span class="badge badge-sm badge-stock-piece" style="font-size:.7rem; margin-left:.5rem;">Por pieza</span>
                                            <?php } ?>
                                        </div>
                                        
                                        <div class="cart__meta-text">
                                            <?=$producto['detalle'];?>
                                        </div>
                                    </td>
                                    <td class="cart__price-wrapper cart-flex-item">
                                        <span class="money"><?=$tipoFraccionamiento?></span>
                                    </td>
                                    <td class="cart__price-wrapper cart-flex-item">
                                        <span class="money">$<?=number_format($precioUnitario,2);?></span>
                                    </td>    

                                
                                    <td class="cart__update-wrapper cart-flex-item text-right">
                                        <div class="cart__qty text-center">
                                            <div class="qtyField">
                                                <?php if($esPorPieza){ ?>
                                                    <strong><?=number_format($cantidad,3)?></strong> <?=$simbolo_unidad?>
                                                    <small class="d-block text-muted" style="font-size:.75rem;">(Pieza específica)</small>
                                                <?php } else { ?>
                                                    <div class="qty-group d-inline-flex justify-content-center align-items-center">
                                                        <button type="button" class="btn btn-sm btn-light btn-qty-dec" data-key="<?=$key?>" aria-label="Restar cantidad">-</button>
                                                        <input id="qty-input-<?=$key?>" aria-label="Cantidad" type="number" min="1" step="1" max="<?=$producto['stock']?>" value="<?=$cantidad?>" class="form-control form-control-sm qty-input" data-key="<?=$key?>" />
                                                        <button type="button" class="btn btn-sm btn-light btn-qty-inc" data-key="<?=$key?>" aria-label="Sumar cantidad">+</button>
                                                    </div>
                                                <?php } ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-right small--hide cart-price">
                                        <div><span id="subtotal-<?=$key?>" class="money">$<?=number_format($subtotalLinea,2)?></span></div>
                                    </td>

                                    <td class="text-center">
                                        <a href="?eliminar=<?=$key?>" class="btn btn--primary cart__remove" title="Eliminar del carrito" aria-label="Eliminar <?=$producto['nombre']?>" data-action="remove" data-key="<?=$key?>"><i class="icon icon anm anm-times-l"></i></a>
                                    </td>
                                </tr>

                            <?php } ?>

                            </tbody>
                        <!--   <tfoot>
                                <tr>
                                    <td colspan="3" class="text-left"></td>
                                   
                                </tr>
                            </tfoot>-->
                    </table>
                    <div class="cart-clear-under-items">
                        <a href="?vaciar=1" id="btnVaciarCarrito" class="btn btn-sm btn-danger" aria-label="Vaciar carrito"><?=getIcono('basura')?> Vaciar</a>
                    </div>
                </div>
                <div class="col-12 col-sm-12 col-md-4 col-lg-4 cart__footer">
                  <!--  <div class="cart-note"  style="background-color:#fff; color:<?=$config['colorTexto']?>">
                        <div class="solid-border">
                       <?=$config['notaCarrito']?>
                        </div>
                    </div> -->
                                        <div class="solid-border">
                                            <div class="row">
                                                <div id="cart-summary" class="col-12" role="status" aria-live="polite">
                                                    <strong>Resumen:</strong>
                                                    <ul style="list-style: none; padding-left:0; margin:0;">
                                                        <li><?=getIcono('producto')?> Productos normales: <span id="summary-normales"><?=$totalItemsNormales?></span></li>
                                                        <li><?=getIcono('pieza')?> Piezas individuales: <span id="summary-piezas"><?=$totalPiezas?></span> (<?=getIcono('peso')?> peso total <span id="summary-peso-piezas"><?=number_format($totalPesoPiezas,3)?></span> <?=$simbolo_unidad?>)</li>
                                                        <li><?=getIcono('lista')?> Ítems distintos: <span id="summary-distintos"><?=count($_SESSION['carrito'])?></span></li>
                                                    </ul>
                                                </div>
                                                                        <div class="col-12 cart__total-block mt-2">
                                                                              <div class="cart__total-inline text-center"><?php echo getIcono('moneda'); ?> <strong>Total:</strong> <span id="grand-total" class="money">$<?=number_format($totalCarrito,2);?></span></div>
                                                                        </div>
                                            </div>
                      <?php if (count($_SESSION['carrito'])>0) {
                          ?>

<div id="cart-actions-row" class="row">
    <div class="cart-actions-right">
        <a href="tienda"  class=" btn-lg "><?=getIcono('volver')?> Continuar comprando</a>
        <a onclick="envia()" class=" btn-lg "> Finalizar pedido <?=getIcono('flechaDerecha')?></a>
    </div>
</div>
                          <?php
                      } //if (isset($_SESSION['login'])) {
else if (count($_SESSION['carrito'])==0){
    ?>
<a href="tienda" class="cart-continue "><i class="icon icon-arrow-circle-left"></i> Continuar comprando</a>
    <?php
}
           ?>

                   
                      
                    </div>

                </div></form> 
            </div>
        </div>
            <script type="text/javascript">
                      function envia(){
                        console.log('sub')
                        $('#form1').submit()
                      }
                      // Confirmaciones para eliminar y vaciar
                      document.querySelectorAll('a.cart__remove[data-action="remove"]').forEach(function(el){
                          el.addEventListener('click', function(ev){
                              ev.preventDefault();
                              var a = this;
                              var key = a.getAttribute('data-key');
                              var row = a.closest('tr');
                              var doRemove = function(){
                                  var params = new URLSearchParams();
                                  params.append('remove_item', '1');
                                  params.append('key', key);
                                  fetch('carrito', {
                                      method: 'POST',
                                      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                                      body: params.toString()
                                                                    }).then(function(r){ return r.ok ? r.json() : Promise.reject(); })
                                                                        .then(function(data){
                                        if (!data || !data.ok) { throw new Error('bad'); }
                                        // quitar fila
                                                                                if (row && row.parentNode) {
                                                                                        row.classList.add('cart-row-removing');
                                                                                        setTimeout(function(){ if (row && row.parentNode) row.parentNode.removeChild(row); }, 260);
                                                                                }
                                        // actualizar totales y resumen
                                        var grand = document.getElementById('grand-total');
                                        if (grand) grand.textContent = formatMoney(data.totalCarrito);
                                        var resN = document.getElementById('summary-normales');
                                        if (resN) resN.textContent = data.totalItemsNormales;
                                        var resP = document.getElementById('summary-piezas');
                                        if (resP) resP.textContent = data.totalPiezas;
                                        var resPP = document.getElementById('summary-peso-piezas');
                                        if (resPP) resPP.textContent = (Number(data.totalPesoPiezas)).toFixed(3);
                                        var resD = document.getElementById('summary-distintos');
                                        if (resD) resD.textContent = data.distintos;
                                        // si quedó vacío
                                        if (data.distintos === 0) {
                                            var tbody = document.getElementById('cart-body');
                                            if (tbody) {
                                                var tr = document.createElement('tr');
                                                var td = document.createElement('td');
                                                td.colSpan = 7;
                                                td.className = 'text-center py-3';
                                                td.innerHTML = 'El carrito está vacío. <a href="tienda">Continuar comprando</a>';
                                                tr.appendChild(td);
                                                tbody.innerHTML = '';
                                                tbody.appendChild(tr);
                                            }
                                            var actions = document.getElementById('cart-actions-row');
                                            if (actions) actions.style.display = 'none';
                                        }
                                        try { if (window.Swal) Swal.fire({toast:true, position:'top-end', timer:1200, showConfirmButton:false, icon:'success', title:'Producto eliminado'}); } catch(e){}
                                    })
                                    .catch(function(){ window.location.reload(); });
                              };
                              if (window.Swal) {
                                  Swal.fire({
                                      title: 'Eliminar producto',
                                      text: '¿Confirma que desea eliminar este producto del carrito?',
                                      icon: 'warning',
                                      showCancelButton: true,
                                      confirmButtonText: 'Sí, eliminar',
                                      cancelButtonText: 'Cancelar'
                                  }).then(function(r){ if(r.isConfirmed){ doRemove(); }});
                              } else {
                                  if (confirm('¿Eliminar producto del carrito?')) { doRemove(); }
                              }
                          });
                      });
                      var btnVaciar = document.getElementById('btnVaciarCarrito');
                      if (btnVaciar) {
                          btnVaciar.addEventListener('click', function(ev){
                              ev.preventDefault();
                              var doClear = function(){
                                  var params = new URLSearchParams();
                                  params.append('clear_cart', '1');
                                  fetch('carrito', {
                                      method: 'POST',
                                      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                                      body: params.toString()
                                  }).then(function(r){ return r.ok ? r.json() : Promise.reject(); })
                                    .then(function(data){
                                        if (!data || !data.ok) { throw new Error('bad'); }
                                        // animar salida de todas las filas y luego limpiar tabla
                                        var tbody = document.getElementById('cart-body');
                                        if (tbody) {
                                            var rows = tbody.querySelectorAll('tr');
                                            rows.forEach(function(r){ r.classList.add('cart-row-removing'); });
                                            setTimeout(function(){
                                                var tr = document.createElement('tr');
                                                var td = document.createElement('td');
                                                td.colSpan = 7;
                                                td.className = 'text-center py-3';
                                                td.innerHTML = 'El carrito está vacío. <a href="tienda">Continuar comprando</a>';
                                                tr.appendChild(td);
                                                tbody.innerHTML = '';
                                                tbody.appendChild(tr);
                                            }, 260);
                                        }
                                        // actualizar totales/resumen
                                        var grand = document.getElementById('grand-total');
                                        if (grand) grand.textContent = formatMoney(0);
                                        var resN = document.getElementById('summary-normales');
                                        if (resN) resN.textContent = '0';
                                        var resP = document.getElementById('summary-piezas');
                                        if (resP) resP.textContent = '0';
                                        var resPP = document.getElementById('summary-peso-piezas');
                                        if (resPP) resPP.textContent = '0.000';
                                        var resD = document.getElementById('summary-distintos');
                                        if (resD) resD.textContent = '0';
                                        var actions = document.getElementById('cart-actions-row');
                                        if (actions) actions.style.display = 'none';
                                        try { if (window.Swal) Swal.fire({toast:true, position:'top-end', timer:1200, showConfirmButton:false, icon:'success', title:'Carrito vaciado'}); } catch(e){}
                                    })
                                    .catch(function(){ window.location.reload(); });
                              };
                              if (window.Swal) {
                                  Swal.fire({
                                      title: 'Vaciar carrito',
                                      text: '¿Eliminar todos los productos?',
                                      icon: 'warning',
                                      showCancelButton: true,
                                      confirmButtonText: 'Sí, vaciar',
                                      cancelButtonText: 'Cancelar'
                                  }).then(function(r){ if(r.isConfirmed){ doClear(); }});
                              } else {
                                  if (confirm('¿Vaciar todo el carrito?')) { doClear(); }
                              }
                          });
                      }
                      // Formateador de moneda (es-AR)
                      function formatMoney(n){
                          try { return '$' + (new Intl.NumberFormat('es-AR',{minimumFractionDigits:2, maximumFractionDigits:2}).format(n)); }
                          catch(e){ return '$' + (Number(n).toFixed(2)); }
                      }
                      // Función común para actualizar cantidad vía AJAX
                      function postUpdateQty(key, val){
                          var input = document.getElementById('qty-input-' + key);
                          var params = new URLSearchParams();
                          params.append('update_qty', '1');
                          params.append('key', key);
                          params.append('cantidad', String(val));
                          fetch('carrito', {
                              method: 'POST',
                              headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
                              body: params.toString()
                          }).then(function(r){ return r.ok ? r.json() : Promise.reject(); })
                            .then(function(data){
                                if (!data || !data.ok) { throw new Error('bad'); }
                                if (input) input.value = data.cantidad; // clamp
                                var subEl = document.getElementById('subtotal-' + key);
                                if (subEl) subEl.textContent = formatMoney(data.subtotalLinea);
                                var grand = document.getElementById('grand-total');
                                if (grand) grand.textContent = formatMoney(data.totalCarrito);
                                var resN = document.getElementById('summary-normales');
                                if (resN) resN.textContent = data.totalItemsNormales;
                                try { if (window.Swal) Swal.fire({toast:true, position:'top-end', timer:900, showConfirmButton:false, icon:'success', title:'Cantidad actualizada'}); } catch(e){}
                            })
                            .catch(function(){ window.location.reload(); });
                      }
                      // Botones + y −
                      document.querySelectorAll('.btn-qty-inc, .btn-qty-dec').forEach(function(btn){
                          btn.addEventListener('click', function(){
                              var key = this.getAttribute('data-key');
                              var input = document.getElementById('qty-input-' + key);
                              if (!input) return;
                              var max = parseInt(input.getAttribute('max') || '9999', 10);
                              var val = parseInt(input.value || '1', 10);
                              if (this.classList.contains('btn-qty-inc')) { val = val + 1; }
                              if (this.classList.contains('btn-qty-dec')) { val = val - 1; }
                              if (isNaN(val) || val < 1) val = 1;
                              if (val > max) val = max;
                              input.value = val;
                              postUpdateQty(key, val);
                          });
                      });
                      // Update automático al cambiar el input manualmente
                      document.querySelectorAll('.qty-input').forEach(function(inp){
                          var handler = function(){
                              var key = inp.getAttribute('data-key');
                              var max = parseInt(inp.getAttribute('max') || '9999', 10);
                              var val = parseInt(inp.value || '1', 10);
                              if (isNaN(val) || val < 1) val = 1;
                              if (val > max) val = max;
                              inp.value = val;
                              postUpdateQty(key, val);
                          };
                          inp.addEventListener('change', handler);
                          inp.addEventListener('blur', handler);
                          inp.addEventListener('keydown', function(e){ if (e.key === 'Enter') { e.preventDefault(); handler(); }});
                      });
                       function calcula(key, operacion){
                    console.log (key)
                    console.log ('asd')
                         var cant= $('#cantidad'+key).val();
                cant=parseFloat(cant);
                       var precio= parseFloat($('#precio'+key).text());
                   
                       var totalActual=parseFloat($('#precio').text());
     
                       if (operacion == 'suma') {
                      
                        totalActual=totalActual+precio;
                      
                          cant=cant+1;
                   

                       }
                       if (operacion== 'resta') {
                    
                        totalActual=totalActual-precio;
                      
                             cant=cant-1;
                            
                       }
totalActual=totalActual.toFixed(2)
                         $('#precio').text(totalActual);
                     $('#cantidad'+key).val(cant)

                    
                        //console.log(cant)
                       }
                   </script>
    </div> <!-- end page content -->
    <!--End Body Content-->
    <?php  include('includes/footer.php'); ?>


