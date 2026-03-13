<?php 
$web=1;
include('sistema/includes.php');
// Inyectar variables CSS de color (dorado) para unificar estilo con carrito/producto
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
    if (preg_match('/^#([0-9a-fA-F]{6})$/',$hex,$m)) { $rgb=$m[1]; $r=hexdec(substr($rgb,0,2)); $g=hexdec(substr($rgb,2,2)); $b=hexdec(substr($rgb,4,2)); }
    $lum = 0.299*$r + 0.587*$g + 0.114*$b; $contrast = ($lum > 186) ? '#111111' : '#ffffff';
    echo '<style>:root{--sm-primary:'.htmlspecialchars($hex).';--sm-primary-700:'.htmlspecialchars($hex).';--sm-primary-contrast:'.htmlspecialchars($contrast).';}</style>';
} catch (Exception $e) {}
// Flag para activar vista moderna incremental
$store_modern = true;
if($store_modern){
    include 'includes/component_producto_card.php';
}
?>
<style>
/* Estilos responsive para tienda */
@media (max-width: 767px) {
    .sidebar.filterbar {
        position: fixed;
        left: -100%;
        top: 0;
        height: 100vh;
        z-index: 9999;
        transition: left 0.3s ease;
        overflow-y: auto;
        width: 80%;
        max-width: 300px;
    }
    
    .sidebar.filterbar.active {
        left: 0;
    }
    
    .closeFilter {
        cursor: pointer;
        padding: 15px;
        text-align: right;
        font-size: 24px;
    }
    
    .closeFilter:before {
        content: '×';
        font-size: 32px;
        font-weight: bold;
    }
    
    /* Remover espacio en blanco del sidebar en móvil */
    .col-12.col-sm-12.col-md-3.sidebar {
        margin-bottom: 0;
        padding: 0;
    }
}
</style>
<?php
if (isset($_GET['ordenar'])) {
    if ($_GET['ordenar']==0) {
        $_SESSION['ordenar']=0;
    } if ($_GET['ordenar']==1) {
        $_SESSION['ordenar']=1;
    } //   if ($_GET['ordenar']==0) { 
     if ($_GET['ordenar']==2) {
        $_SESSION['ordenar']=2;
    } //   if ($_GET['ordenar']==0) {
} //if (isset($_GET['ordenar'])) {


 ?>
    <!--Body Content-->
    


    <div id="page-content" class="page-tienda">
        <!--Home slider-->
        <?php 
$home_slider=0; // Deshabilitado en tienda
        if ($home_slider) {
            ?>




        <div class="slideshow slideshow-wrapper pb-section">
            <div class="home-slideshow">

                         <?php 
         

$banners=getBanners();
foreach ($banners as $key => $banner) {

?>

<div class="slide">
                    <div class="blur-up lazyload">
                        <img class="blur-up lazyload" data-src="./banners/<?=$banner['nombre']?>"src="./banners/<?=$banner['nombre']?>" />
                        <div class="slideshow__text-wrap slideshow__overlay classic middle">
                            <div class="slideshow__text-content middle">
                                <div class="container">
                                    <div class="wrap-caption right">
                                    
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
<?php
}
?>
    
   
     
            </div>
        </div>
             <?php
        } ?>
        <!--End Home slider-->
        
        <div class="container">
            <div class="row">
                <!--Sidebar-->
                <div class="col-12 col-sm-12 col-md-3 col-lg-3 sidebar filterbar" style="background-color: <?=$config['colorFondo']?>;">
                    <div class="closeFilter d-block d-md-none d-lg-none"></div>

                    <div  class=" widget-content d-block d-md-none d-lg-none">






                    <ul class="sidebar_categories">


<?php 
$idCategoriaSel="";
if (isset($_GET['idCategoria'])) {
    $idCategoriaSel=$_GET['idCategoria'];
}
$subCategoriaSel="";
if (isset($_GET['subCategoria'])) {
    $subCategoriaSel=$_GET['subCategoria'];
}

 $categorias=(getCategorias());

foreach ($categorias as $key => $categoria) {
    $idCategoriaPadre=$categoria['idCategoria'];
$active="";
$style="";
$bold="";
if ($idCategoriaSel==$idCategoriaPadre) {
    $active=" active ";
    $style=" display: block; ";
    $bold="font-weight-bold";
}



    ?>
    <div class="dropdown">
        <a  style=" width: 100%;" class=" dropdown btn "  type="button" data-toggle="dropdown" aria-expanded="false"><?=$categoria['nombre']?>


            <a class="  " href="?idCategoria=<?=$idCategoriaPadre?>" class="<?=$bold?> site-nav "></a>
                                        <div class="dropdown-menu">


                                            <?php 
$subCategorias=getSubCategorias($idCategoriaPadre);
                                            foreach ($subCategorias as $key => $subCategoria) {
                                                $idSubCategoria=$subCategoria['idCategoria'];
$active2="";
$style2="";
$bold2="";
if ($subCategoriaSel==$idSubCategoria) {
    $active2=" active ";
    $style2=" display: block; ";
    $bold2="font-weight-bold";
}
  ?>           <li class="level2"><a href="?idCategoria=<?=$idCategoriaPadre?>&subCategoria=<?=$idSubCategoria?>" class="site-nav <?=$bold2?>" ><?=$subCategoria['nombre']?></a></li>

                                                <?php
                                            }
                                             ?>              
                                        </div>
                                    </a>
                                </div>
    <?php
 }               ?>            
                                </ul>

                    </div>
                    <div class="sidebar_tags">

      <hr>
                               <div class="priceRow">
                                <form>
                                    <div class="product-price form-inline">
                                               
                                                <input type="text" name="buscar" class="form-control">
                                                <button class="btn btn-success">Buscar</button>
                                            </div>
                                </form>
                                            
                                         </div>
                                         <hr>
                        <!--Categories-->
                        <div class="sidebar_widget categories filter-widget">
                           
                            <div class="widget-title"><h2>Categorías</h2></div>
                            <div class="widget-content">
                                <ul class="sidebar_categories">


<?php 
$idCategoriaSel="";
if (isset($_GET['idCategoria'])) {
    $idCategoriaSel=$_GET['idCategoria'];
}
$subCategoriaSel="";
if (isset($_GET['subCategoria'])) {
    $subCategoriaSel=$_GET['subCategoria'];
}

 $categorias=(getCategorias());

foreach ($categorias as $key2 => $categoria) {
    $idCategoriaPadre=$categoria['idCategoria'];
$active="";
$style="";
$bold="";
if ($idCategoriaSel==$idCategoriaPadre) {
    $active=" active ";
    $style=" display: block; ";
    $bold="font-weight-bold";
}



    ?>
        <li class="level1 sub-level ">
            <a href="?idCategoria=<?=$idCategoriaPadre?>" class="<?=$bold?> site-nav <?=$active?>"><?=$categoria['nombre']?><span class="cat-caret" aria-hidden="true"></span></a>
                                        <ul class="sublinks <?=$active?>" style="<?=$style?>">
                                            <?php 
$subCategorias=getSubCategorias($idCategoriaPadre);
                                            foreach ($subCategorias as $key => $subCategoria) {
                                                $idSubCategoria=$subCategoria['idCategoria'];
$active2="";
$style2="";
$bold2="";
if ($subCategoriaSel==$idSubCategoria) {
    $active2=" active ";
    $style2=" display: block; ";
    $bold2="font-weight-bold";
}
  ?>           <li class="level2"><a href="?idCategoria=<?=$idCategoriaPadre?>&subCategoria=<?=$idSubCategoria?>" class="site-nav <?=$bold2?>"><?=$subCategoria['nombre']?></a></li>

                                                <?php
                                            }
                                             ?>              
                                        </ul>
                                    </li>
    <?php
 }               ?>            
                                </ul>
                            </div>
                        </div>
                        <!--Categories-->
                        <!--Price Filter-->
                  
                        <!--End Price Filter-->
                        <!--Size Swatches-->
               
                        <!--End Size Swatches-->
                        <!--Color Swatches-->
                      
                        <!--End Color Swatches-->
                        <!--Brand-->
               
                        <!--End Brand-->
                        <!--Popular Products-->
                        
                        <!--End Popular Products-->
                        <!--Banner-->
                    
                        <!--Banner-->
                        <!--Information-->
                    
                        <!--end Information-->
                        <!--Product Tags-->
                     
                        <!--end Product Tags-->
                    </div>
                </div>
                <!--End Sidebar-->
                <!--Main Content-->
                <div class="col-12 col-sm-12 col-md-9 col-lg-9 main-col">


             <div class="row">
                                    <div class="col-12 col-md-4 col-lg-4 filters-toolbar__item collection-view-as d-flex justify-content-start align-items-center">
                                        <!-- Filtro de Stock -->
                                        <form id="filtroStock" method="get" style="margin-right: 10px;">
                                            <?php if (isset($_GET['idCategoria'])) { ?>
                                                <input type="hidden" name="idCategoria" value="<?=$_GET['idCategoria']?>">
                                            <?php } ?>
                                            <?php if (isset($_GET['subCategoria'])) { ?>
                                                <input type="hidden" name="subCategoria" value="<?=$_GET['subCategoria']?>">
                                            <?php } ?>
                                            <?php if (isset($_GET['buscar'])) { ?>
                                                <input type="hidden" name="buscar" value="<?=$_GET['buscar']?>">
                                            <?php } ?>
                                            <?php if (isset($_GET['ordenar'])) { ?>
                                                <input type="hidden" name="ordenar" value="<?=$_GET['ordenar']?>">
                                            <?php } ?>
                                            
                                            <select name="stock" class="form-control-sm" onchange="this.form.submit()">
                                                <option value="">Stock: Todos</option>
                                                <option value="disponible" <?=(isset($_GET['stock']) && $_GET['stock']=='disponible') ? 'selected' : ''?>>Con stock</option>
                                                <option value="agotado" <?=(isset($_GET['stock']) && $_GET['stock']=='agotado') ? 'selected' : ''?>>Sin stock</option>
                                            </select>
                                        </form>
                                    </div>
                                    <div class="col-12 col-md-4 col-lg-4 text-center filters-toolbar__item filters-toolbar__item--count d-flex justify-content-center align-items-center">
                                      <span id="productCount"></span>
                                    </div>




                                    <div class="col-12 col-md-4 col-lg-4 text-right">
                                        <div class="filters-toolbar__item">
                                            <label for="SortBy" class="hidden">Ordenar</label>
                                            <form id="ordena">
                                                <input type="hidden" name="idCategoria" value="<?=$idCategoriaSel?>">
<?php if (isset($_GET['buscar'])) {
    ?>
     <input type="hidden" name="buscar" value="<?=$_GET['buscar']?>">
    <?php
} ?>
<?php if (isset($_GET['stock'])) { ?>
     <input type="hidden" name="stock" value="<?=$_GET['stock']?>">
<?php } ?>

                                                <select name="ordenar" id="ordenar" class="form-control-sm" onchange="ordenarPor(this.value)">
                                                    <?php 

$ordenar=[0=>'Ordenar', 1=>'Menor Precio', 2=> 'Mayor Precio'];

foreach ($ordenar as $key => $value) {
    $selected="";
    if (isset( $_SESSION['ordenar']) ) {
        if ($_SESSION['ordenar']==$key) {
            $selected="selected";
        }
    }
    ?>
 <option value="<?=$key?>" <?=$selected?> ><?=$value?></option>
    <?php
}

                                                ?>
                                            
                                                </select>    
                                            </form>
                                        

                                                <script type="text/javascript">
                                                  function ordenarPor($valor){
                                                    
                                                        $('#ordena').submit()
                                                  }
                                                </script>
                                            <input class="collection-header__default-sort" type="hidden" value="manual">
                                        </div>
                                    </div>
<form method="get">
    <input type="hidden" name="orderBy">
</form>
                                </div>

                    <div class="productList">
                        <!--Toolbar-->
                        <button type="button" class="btn btn-lg btn-filter d-block d-md-none d-lg-none" aria-label="Abrir categorías"><?php echo getIcono('lista'); ?> Categorías</button>
                        <div class="toolbar">
                            <div class="filters-toolbar-wrapper">
                   
                            </div>
                        </div>
                        <!--End Toolbar-->
                        <?php if($store_modern){ echo '<div class="product-grid-modern">'; } else { echo '<div class="grid-products grid--view-items"><div class="row">'; } ?>


<?php          


$and=" AND pr.activo = 1 ";//AND pr.stock > 0

 if (isset($_GET['subCategoria']) && is_numeric($_GET['subCategoria'])) {
    $subCategoria=$_GET['subCategoria'];
    $data=['subCategoria'=>$subCategoria, 'idMarca'=>$_SESSION['marca']];


     $consulta="SELECT * FROM `productos` pr WHERE EXISTS (select * from producto_categoria pc INNER JOIN categorias cat ON pc.idCategoria=cat.idCategoria WHERE cat.idMarca=:idMarca and pc.idProducto=pr.idProducto AND cat.idCategoria=:subCategoria) and pr.tienda=1".$and;
    
}

            
else if (isset($_GET['idCategoria']) && is_numeric($_GET['idCategoria'])) {
    $idCategoria=$_GET['idCategoria'];


    $data=['idCategoria'=>$idCategoria];

    //$consulta='SELECT * FROM productos WHERE idMarca=:idMarca AND idCategoria=:idCategoria AND tienda=1 '.$and;
$consulta="SELECT * FROM `productos` pr WHERE EXISTS (select * from producto_categoria pc INNER JOIN categorias cat ON pc.idCategoria=cat.idCategoria WHERE pc.idProducto=pr.idProducto AND cat.idCategoria=:idCategoria) and pr.tienda=1".$and;

   
}

else{
 
    $data=['tienda'=>1];
    
    $consulta="SELECT * FROM `productos` pr WHERE EXISTS (select * from producto_categoria pc INNER JOIN categorias cat ON pc.idCategoria=cat.idCategoria WHERE pc.idProducto=pr.idProducto) and pr.tienda=:tienda".$and;

    //print_r($consulta);
}


if (isset($_GET['buscar']) ) {
    $buscar=$_GET['buscar'];
 $data=['buscar'=>$_GET['buscar']];
  $consulta='SELECT * FROM productos pr WHERE 1 '.$and;
$consulta=$consulta." AND nombre LIKE concat ('%', :buscar, '%') AND tienda=1 OR detalle LIKE concat ('%', :buscar, '%') ".$and;


}

$ordenaSql="";

if (isset($_SESSION['ordenar'])) {
      if ($_SESSION['ordenar']==0) {
        $ordenaSql='';
    }
    if ($_SESSION['ordenar']==1) {
        $ordenaSql='ORDER BY precioMayorista ASC';
    } //   if ($_GET['ordenar']==0) { 
    else if ($_SESSION['ordenar']==2) {
        $ordenaSql='ORDER BY precioMayorista DESC';
    } else{
       $ordenaSql='ORDER BY ORDEN ASC';  
    }


    //   if ($_GET['ordenar']==0) {
} //if (isset($_GET['ordenar'])) {

    $consulta=$consulta.' '.$ordenaSql;

//echo "consulta".$consulta;

$productos= consultar($data, $consulta);

// Contador de productos mostrados
$totalProductosMostrados = 0;

            foreach ($productos as $key => $producto) {
                $idProducto=$producto['idProducto'];
                $fotos=getFotosProducto($idProducto);
               
                $foto1="../producto_foto/".$fotos[0]['nombre'];
                
                // Verificar stock disponible
                $tieneStock = tieneStockDisponible($idProducto);
                $cantidadStock = getCantidadStockDisponible($idProducto);
                
                // Aplicar filtro de stock
                if (isset($_GET['stock'])) {
                    if ($_GET['stock'] == 'disponible' && !$tieneStock) {
                        continue; // Saltar productos sin stock
                    }
                    if ($_GET['stock'] == 'agotado' && $tieneStock) {
                        continue; // Saltar productos con stock
                    }
                }
                
                // Incrementar contador de productos mostrados
                $totalProductosMostrados++;
                
                // Renderizado moderno vs antiguo
                if($store_modern){
                    renderProductoCard($producto, 'lista');
                } else {
                    // Mantener antiguo bloque HTML
   $oldPrice='';
           if (1) {
      $precioProducto='$'.$producto['precioMayorista'];
    if ($producto['precioUsdMayorista']>0) {
         $precioProducto='$'.($producto['precioUsdMayorista']*$config['cambioUsd']);
    }
      if ($producto['precioAnterior']>0) {
            $oldPrice='<span class="old-price">$'.$producto['precioAnterior'].'</span>';
    }
} 

               ?>



    <div class="col-6 col-sm-6 col-md-4 col-lg-3 item">
                                    <!-- start product image -->
                                    <div class="product-image">
                                        <!-- start product image -->
                                        <a href="producto?producto=<?=$idProducto?>">
                                            <!-- image -->
                                            <img class="primary blur-up lazyload" data-src="./producto_foto/<?=$foto1?>" src="./producto_foto/<?=$foto1?>" id='imgProducto<?=$producto["idProducto"]?>' style="width: 150px; height: 150px; <?=!$tieneStock ? 'opacity: 0.6; filter: grayscale(50%);' : ''?>" >
                                            <!-- End image -->
                                            <!-- Hover image -->
                                            <img class="hover blur-up lazyload" data-src="./producto_foto/<?=$foto1?>" src="./producto_foto/<?=$foto1?>" style="<?=!$tieneStock ? 'opacity: 0.6; filter: grayscale(50%);' : ''?>">
                                            <!-- End hover image -->
                                            <!-- product label -->
                                            <?php if(!$tieneStock){ ?>
                                            <div class="product-labels rectangular">
                                                <span class="lbl pr-label2" style="background-color: #dc3545; color: white; padding: 5px 10px; font-weight: bold;">SIN STOCK</span>
                                            </div>
                                            <?php } else if(($producto['stockPieza'] && $cantidadStock <= 3) || (!$producto['stockPieza'] && $producto['stock'] <= 5 && $producto['stock'] > 0)){ ?>
                                            <div class="product-labels rectangular">
                                                <span class="lbl pr-label3" style="background-color: #ffc107; color: #000; padding: 5px 10px; font-weight: bold;">¡Pocas unidades!</span>
                                            </div>
                                            <?php } ?>
                                            <!-- End product label -->
                                        </a>
                                        <!-- end product image -->
                                        
                                       
    
                                        <!-- Start product button -->
                                    
                                
                                        <!-- end product button -->
                                    </div>
                                    <!-- end product image -->
    
                                    <!--start product details -->
                                    <div class="product-details text-center">
                                        <!-- product name -->
                                        <div class="product-name">
                                            <a href="producto?producto=<?=$idProducto?>"><?=$producto['nombre']?></a>
                                        </div>
                                        <!-- End product name -->
                                        <!-- product price -->
                                        <div class="product-price">
                                     <?=$oldPrice?>     
                                          
                                            <span class="price" style="<?=!$tieneStock ? 'color: #999;' : ''?>"><?=$precioProducto?></span>
                                        </div>
                                        
                                        <!-- Stock info -->
                                        <?php if(!$tieneStock){ ?>
                                        <div style="color: #dc3545; font-weight: bold; font-size: 12px; margin-top: 5px;">
                                            <i class="fas fa-times-circle"></i> Sin stock
                                        </div>
                                        <?php } else { ?>
                                        <div style="color: #28a745; font-size: 11px; margin-top: 5px;">
                                            <i class="fas fa-check-circle"></i> Disponible
                                        </div>
                                        <?php } ?>
                                                  
                                        <!-- End product price -->
                                        
                                     
                                        <!-- Variant -->
                              
                                        <!-- End Variant -->
                                    </div>
                                    <!-- End product details -->
                                    <!-- countdown start -->
                           
                                    <!-- countdown end -->
                                </div>

<?php
                } // fin if($store_modern) else
               } // fin foreach productos ?>

<script>
    // Actualizar contador de productos
    document.getElementById('productCount').textContent = '<?=$totalProductosMostrados?> productos';
</script>

<?php if($store_modern){ echo '</div>'; } else { echo '</div></div>'; } ?>
                                
                            <div class="col-12  text-center filters-toolbar__item filters-toolbar__item--count d-flex justify-content-center align-items-center">
                                        <span class="filters-toolbar__product-count">Mostrando: <?=$totalProductosMostrados?> productos</span>
                                    </div>
                        </div>
                    </div>
           
                </div>
                <!--End Main Content-->
            </div>
        </div>
        
    </div>






    <!--End Body Content-->
    <?php include('includes/footer.php'); ?>

           <script type="text/javascript">
           
           function vistaPreviaVariacion(img, idProducto){


$("#imgProducto"+idProducto).css("opacity",'0.2');

setTimeout(() => { 
$("#imgProducto"+idProducto).attr("src",img);
    $("#imgProducto"+idProducto).css("opacity",'1');
 }, 250);
$("#imgProducto"+idProducto).attr("data-src",img);

           }
       </script>