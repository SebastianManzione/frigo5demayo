<?php 
$web=1;
include('sistema/includes.php');
// Flag para activar vista moderna incremental
$store_modern = true;
if($store_modern){
    include 'includes/component_producto_card.php';
}
// Inyectar variables CSS de color (dorado) para unificar estilo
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
?>
<style>
/* Estilos responsive para banner */
.banner-wrapper {
    position: relative;
    width: 100%;
    overflow: hidden;
}

.banner-image {
    width: 100%;
    height: auto;
    display: block;
}

/* En PC: mantener altura máxima y centrar */
@media (min-width: 769px) {
    .banner-wrapper {
        height: 500px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #000;
    }
    
    .banner-image {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
}

/* En tablet: altura media */
@media (max-width: 768px) {
    .banner-wrapper {
        height: auto;
        max-height: 300px;
    }
    
    .banner-image {
        max-height: 300px;
        object-fit: contain;
    }
}

/* En móvil: altura menor */
@media (max-width: 480px) {
    .banner-wrapper {
        height: auto;
        max-height: 200px;
    }
    
    .banner-image {
        max-height: 200px;
        object-fit: contain;
    }
}
</style>
    <!--Body Content-->
    <div id="page-content" class="page-home">

        <!--Home slider-->
        <div class="slideshow slideshow-wrapper pb-section">
            <div class="home-slideshow">

                         <?php 
         

$banners=getBanners();

foreach ($banners as $key => $banner) {
    
?>

<div class="slide">
    <a href="<?=$banner['link']?>">
                    <div class="banner-wrapper">
                        <img 
                            src="banners/<?=$banner['nombre']?>" 
                            alt="Banner promocional" 
                            class="banner-image"
                            loading="eager"
                        />
                        <div class="slideshow__text-wrap slideshow__overlay classic middle">
                            <div class="slideshow__text-content middle">
                                <div class="container">
                                    <div class="wrap-caption right">
                                    
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div> 
                </a>
                </div>
<?php
}
?>
    
   
     
            </div>
        </div>
        <!--End Home slider-->
        
<?php 
$categorias=getCategoriasDestacadasByMarca($marcaSel['idMarca']);

    if (count($categorias)) {
        ?>
<!--Collection Box slider-->
        <div class="collection-box section">
            <div class="container-fluid">
                <div class="collection-grid">




<?php 

foreach ($categorias as $key => $categoria) {
    $idCategoria=$categoria['idCategoria'];
 $active="";
 if ($key==0) {
  $active='active';
  
 }
 $muestraNombre='';
if ($categoria['muestraNombre']) {
    $muestraNombre=$categoria['nombre'];
}

?>

        <div class="collection-grid-item">
                            <a href="tienda?idCategoria=<?=$idCategoria?>" class="collection-grid-item__link">
                                <img 
                                    src="categoria_foto/<?=$idCategoria?>.png" 
                                    alt="<?=$categoria['nombre']?>" 
                                    loading="lazy"
                                    style="width:100%; height:auto; display:block; object-fit:cover;"
                                />
                                <div class="collection-grid-item__title-wrapper">
                                    <h3 ><?=$muestraNombre?></h3>
                                </div>
                            </a>
                        </div>
  <?php
}
   ?>
                    
                    </div>
            </div>
        </div>
        <!--End Collection Box slider-->


        <?php
    }
 ?>





    
        
        <!--Hot picks-->
        <div class="section section-home-dark">
            <div class="container">
                <div class="row">
                    <div class="col-12 col-sm-12 col-md-12 col-lg-12">
                        <div class="section-header text-center home-section-header">
                            <h2 class="h2 heading-font">Productos Destacados</h2>
                          
                        </div>
                    </div>
                </div>





            <?php 

            $productos=getProductosDestacados($marcaSel['idMarca']);
?>

<?php if($store_modern){ echo '<div class="product-grid-modern">'; }
      else { echo '<div class="productSlider grid-products">'; }
      foreach ($productos as $key => $producto) {
          if($store_modern){
              renderProductoCard($producto,'destacado');
          } else {
              // Mantener antiguo fallback si flag desactivado
              $idProducto=$producto['idProducto'];
              $fotos=getFotosProducto($idProducto);
              $fotoNombre = isset($fotos[0]['nombre']) ? $fotos[0]['nombre'] : 'default.png';
              $foto1="./producto_foto/".$fotoNombre;
              $oldPrice='';
              // Precio fallback para modo no moderno: USD mayorista -> precioMayorista -> precio
              $precioBase = 0;
              if (!empty($producto['precioUsdMayorista']) && $producto['precioUsdMayorista'] > 0) {
                  $precioBase = (float)$producto['precioUsdMayorista'] * (float)$config['cambioUsd'];
              } elseif (!empty($producto['precioMayorista']) && $producto['precioMayorista'] > 0) {
                  $precioBase = (float)$producto['precioMayorista'];
              } elseif (!empty($producto['precio']) && $producto['precio'] > 0) {
                  $precioBase = (float)$producto['precio'];
              }
              $precioProducto = $precioBase > 0 ? '$'.number_format($precioBase,2) : 'Consultar';
              if ($producto['precioAnterior']>0) {
                  $oldPrice='<span class="old-price">$'.$producto['precioAnterior'].'</span>';
              }
              echo '<div class="col-12 item">';
              echo ' <div class="product-image">';
              echo '  <a href="producto?producto='.$idProducto.'" class="grid-view-item__link">';
              echo '    <img class="primary blur-up lazyload" data-src="'.$foto1.'" src="'.$foto1.'" alt="'.htmlspecialchars($producto['nombre']).'" title="'.htmlspecialchars($producto['nombre']).'" style="width:200px;height:200px;">';
              echo '  </a>';
              echo ' </div>';
              echo ' <div class="product-details text-center">';
              echo '   <div class="product-name"><a href="" style="color: '.$config['colorTexto'].';">'.htmlspecialchars($producto['nombre']).'</a></div>';
              echo '   <div class="product-price">'.$oldPrice.' <span class="price">'.$precioProducto.'</span></div>';
              echo ' </div>';
              echo '</div>';
          }
      }
      echo '</div>'; ?>


            



            </div>
       </div>

       <!--End Hot picks-->
       
    
        <!--Store Feature-->
     
        <!--End Store Feature-->
        
        <!--Hero Banner With Text-->
    
        <!--End Hero Banner With Text-->
        
        <!-- Instagram Section-->
     
        <!--End Instagram Section-->
        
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