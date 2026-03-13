<?php 



 if (1) {



   ?> 

<?php     // Usar logo fijo del sitio
                                                                            $logoPath = 'assets/images/logo.png';
                                                                            if (!is_file($logoPath)) {
                                                                                // fallback extremo por si falta el archivo
                                                                                $altLogo = isset($config['logoPath']) ? $config['logoPath'] : '';
                                                                                $logoPath = ($altLogo && is_file($altLogo)) ? $altLogo : 'assets/images/favicon.png';
                                                                            }
                                                                             ?>
<body class="template-index home8-jewellery belle" >
    <?php 
$archivos_sin_preloader=['registro.php','login.php', 'contacto.php', 'mi_cuenta.php', 'checkout.php', 'pedido.php', 'registro_mayorista.php', 'recuperar_contrasena.php', 'reestablecer_clave.php', 'carrito.php'];
/*
    if (!isset($_SESSION['login']) && $archivo_actual!= 'login.php') {
  alertarNew('Error', 'Debe loguearse para poder acceder', 'warning');
  redireccionarLento('login');
  exit();
}*/

    if(!in_array($archivo_actual, $archivos_sin_preloader)){

?>
<div id="pre-loader">
    <img src="assets/images/loader.gif" alt="Cargando..." />
</div>
<?php
    } ?>

<div class="pageWrapper" >
	<!--Search Form Drawer-->

    <!--End Search Form Drawer-->
    <!--Top Header-->
 <!-- <div class="top-header home8-jewellery-top">
        <div class="container-fluid">
            <div class="row">
            	<div class="col-10 col-sm-8 col-md-5 col-lg-4">
                
                    <p class="phone-no"><i class="anm anm-phone-s"></i><?=$config['telefono']?></p>
                </div>
                <div class="col-sm-4 col-md-4 col-lg-4 d-none d-lg-none d-md-block d-lg-block">
                	<div class="text-center"><p class="top-header_middle-text"><h1 class="text-white">
                        <?=$config['nombre_empresa']?>
                    </h1></p></div>
                </div>
                <div class="col-2 col-sm-4 col-md-3 col-lg-4 text-right">
                	<span class="user-menu d-block d-lg-none"><i class="anm anm-user-al" aria-hidden="true"></i></span>
                    <ul class="customer-links list-inline">
                    <?php if (!isset($_SESSION['login'])) {
                        ?>
<li><a href="registro">Regístrate</a></li>
                        <?php
                    } ?>
                        
                        <li>
                                  
                        <?php if (isset($_SESSION['login'])) {
                        ?>
<div >
    <a data-toggle="dropdown" aria-expanded="false" style="color: black;">
<?= $_SESSION['login']['nombre']; ?>
                            <i class="anm anm-user-al" aria-hidden="true"></i>
                        </a>
 
  <div class="dropdown-menu">
    <a href="mi_cuenta" class="dropdown-item text-dark" type="button"><i class="fas fa-user"></i> Mi cuenta</a>
  <form method="post" action="login.php">
      <button class="dropdown-item" type="submit" name="cerrarSesion"><i class="fas fa-sign-out-alt"></i> Cerrar Sesion</button>
  </form>
    
  </div>
</div>
   
                        <?php    
                        }else{ //if (isset($_SESSION['login'])) {
?>

    <a href="login" >

                            <i class="anm anm-user-al" aria-hidden="true"></i> Login
                        </a>
<?php

                        } ?>
                 
               
                   
                     

                        </li>
<li>
                     <a href="carrito"  class="search-trigger">
                        <i class="icon anm anm-bag-l"></i>
                              <span id="cart_menu_num" data-action="cart-can" class="badge rounded-circle">cantidadCarrito</span>
                    </a>
</li>

                       <li> 
<a href="tienda" class=""><i class="icon anm anm-search-l"></i></a>
                    </li>
                    </ul>
                </div>
            </div>
        </div>
    </div> -->
    <!--End Top Header-->
    <!--Header-->
  <div class="header-wrap animated d-flex site-header-dark" style="background-color: <?=$config['colorFondo']?>;">
        <div class="container-fluid">        
            <div class="row align-items-center">
                <!--Desktop Logo-->
     <div class="logo col-md-2 col-lg-2 d-none d-lg-block">
                    <a href="index" class="brand-link" aria-label="Ir al inicio">
                        <img src="<?=$logoPath?>" alt="<?=$config['nombre_empresa']?>" class="brand-logo">
                    </a>
                </div>
           
                <!--End Desktop Logo-->
                <div class="col-12 col-md-9 col-lg-7 col-xl-7">
                    <div class="d-block d-lg-none">
                        <button type="button" class="btn--link site-header__menu js-mobile-nav-toggle mobile-nav--open" style="color:white;">
                            <i class="icon anm anm-times-l"  style="color:white;"></i>
                            <i class="anm anm-bars-r"  style="color:white;"></i>
                        </button>
                    </div>
                    <style type="text/css">
                   .footer-top{
color: <?=$config['colorTexto']?>;
                   } 

body{
    background-color: <?=$config['colorFondo']?>;
color: <?=$config['colorTexto']?>;
}

footer{
    background-color: <?=$config['colorFondo']?>;
color: <?=$config['colorTexto']?>;
}
.lbl{
 
color: <?=$config['colorTexto']?>;
}


.site-nav{
    background-color: <?=$config['colorFondo']?>;
color: <?=$config['colorTexto']?>;
}.dropdown-menu{
    background-color: <?=$config['colorFondo']?>;
color: <?=$config['colorTexto']?>;
}

.widget-content{
    background-color: <?=$config['colorFondo']?>;
color: <?=$config['colorTexto']?>;
}
.level2{
    background-color: <?=$config['colorFondo']?>;
color: <?=$config['colorTexto']?>;
}

.mobile-nav-wrapper .mobile-nav .closemobileMenu{
    background-color: <?=$config['colorFondo']?>;
color: <?=$config['colorTexto']?>;
}
.closemobileMenu{
    background-color: <?=$config['colorFondo']?>;
color: <?=$config['colorTexto']?>;
}


ul li a {

    color: <?=$config['colorTexto']?>;

}

ul li a:hover {

    color: <?=$config['colorTextoHover']?>;

}
h2{
        color: <?=$config['colorTextoHover']?>;
    }

h1.product-single__title{
        color: <?=$config['colorTexto']?>;
}
.product-price .old-price{
     color: <?=$config['colorTexto']?>;
}
span{
        color: <?=$config['colorTexto']?>;
}
footer a {
    color: <?=$config['colorTexto']?>;

} 

.grid-products .item .product-name a {
    color: <?=$config['colorTexto']?>;

}

.product-price .price  {
    color: <?=$config['colorTexto']?>;

}
.bredcrumbWrap{
     background-color: <?=$config['colorFondo']?>;
     color: <?=$config['colorTexto']?>;
}
.tesggg a{

     color: <?=$config['colorTexto']?>;
}

.tesggg span{

     color: <?=$config['colorTexto']?>;
}
.tesggg span a{

     color: <?=$config['colorTexto']?>;
}

              
                    </style>




                    <!--Desktop Menu-->
                    <nav class="grid__item" id="AccessibleNav" ><!-- for mobile -->
                        <ul id="siteNav" class="site-nav medium center hidearrow">
                   
               
                            <li class="lvl1" ><a href="index"><b><i class="fas fa-home"></i></b> <i class="anm anm-angle-down-l"></i></a></li>  
                                     
                        <li class="lvl1"><a  href="tienda"><b>Productos</b> <i class="anm anm-angle-down-l"></i></a></li>   

                            
                           <li class="lvl1"><a href="quienes_somos"><b>¿Quienes Somos?</b> <i class="anm anm-angle-down-l"></i></a></li>  
                
                        <li class="lvl1"><a href="como_comprar"><b>¿Como Comprar?</b> <i class="anm anm-angle-down-l"></i></a></li>
                        <li class="lvl1"><a href="contacto"><b>Contacto</b> <i class="anm anm-angle-down-l"></i></a></li>
                                                    <!-- Enlaces internos de reparto removidos de la tienda pública -->
                      </ul>
                    </nav>
                    <!--End Desktop Menu-->
                </div>
                <!--Right actions: carrito + usuario -->
                <div class="col-12 col-md-3 col-lg-3 col-xl-3 d-none d-md-flex justify-content-end align-items-center header-actions">
                    <?php 
                        // Calcular items en carrito (cantidad total de productos normales + piezas)
                        $cartCount = 0; 
                        if (!empty($_SESSION['carrito'])) {
                            foreach($_SESSION['carrito'] as $it){
                                if (isset($it['idProductoStock'])) { $cartCount += 1; }
                                else { $cartCount += (int)($it['cantidad'] ?? 0); }
                            }
                        }
                    ?>
                    <a href="tienda" class="btn btn-sm header-btn" title="Ver productos" aria-label="Ver productos">
                        <i class="anm anm-search-l"></i>
                    </a>
                    <a href="carrito" class="btn btn-sm header-btn btn-cart" title="Ver carrito" aria-label="Ver carrito">
                        <?=getIcono('carrito')?>
                        <span class="cart-badge" aria-label="<?=$cartCount?> en carrito"><?=$cartCount?></span>
                    </a>
                    <?php if (isset($_SESSION['login'])) { ?>
                        <div class="dropdown header-user">
                            <a class="btn btn-sm header-btn" href="#" data-toggle="dropdown" aria-expanded="false" aria-label="Menú de usuario">
                                <i class="anm anm-user-al"></i>
                                <span class="d-none d-xl-inline"><?=htmlspecialchars($_SESSION['login']['nombre'])?></span>
                            </a>
                            <div class="dropdown-menu dropdown-menu-right" style="background:#111; border-radius:10px; box-shadow:0 2px 12px rgba(0,0,0,.45); border:1px solid var(--sm-primary,#d4af37); min-width:180px; padding:.5rem 0;">
                                <a href="mi_cuenta" class="dropdown-item" style="color:var(--sm-primary,#d4af37); font-weight:600; padding:.75rem 1.5rem; display:flex; align-items:center; gap:.5rem;">
                                    <i class="fas fa-user"></i> Mi cuenta
                                </a>
                                <form method="post" action="login.php" style="margin:0;">
                                    <button class="dropdown-item" type="submit" name="cerrarSesion" style="color:var(--sm-primary,#d4af37); font-weight:600; padding:.75rem 1.5rem; display:flex; align-items:center; gap:.5rem; background:none; border:none; width:100%; text-align:left;">
                                        <i class="fas fa-sign-out-alt"></i> Cerrar sesión
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php } else { ?>
                        <a href="login" class="btn btn-sm header-btn" aria-label="Iniciar sesión"><i class="anm anm-user-al"></i></a>
                    <?php } ?>
                </div>
                <!--End Right actions-->
            </div>
        </div>
    </div>
    <!--End Desktop Menu-->
    <!--End Header-->

   <?php
 } else{  // if (1) {
    ?>



    <?php
 }


  ?>


