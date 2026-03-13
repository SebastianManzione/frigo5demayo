    <!--Mobile Menu-->
    <div class="mobile-nav-wrapper" role="navigation" style=" background-color: <?=$config['colorFondo']?>;">
		<div class="closemobileMenu" style=" background-color: <?=$config['colorFondo']?>;"></div>

        <ul id="MobileNav" class="mobile-nav" > 
              <div class="row" >
                     

              
                       <div class="col">
                          <?php 
                            // Usar logo fijo del sitio
                            $logoPath = 'assets/images/logo.png';
                            if (!is_file($logoPath)) {
                              $altLogo = isset($config['logoPath']) ? $config['logoPath'] : '';
                              $logoPath = ($altLogo && is_file($altLogo)) ? $altLogo : 'assets/images/favicon.png';
                            }
                          ?>
                          <a href="index" class="brand-link">
                            <img src="<?=$logoPath?>" alt="<?=$config['nombre_empresa']?>" class="brand-logo" />
                          </a>
                      </div>
                  </div>



  <ul class="sidebar_categories">
                        
                           
                             
                                </ul>        

    <li class="lvl1"><a href="index" style=" color: <?=$config['colorTexto']?>;">Inicio </a></li>  
            <li class="lvl1"><a href="tienda" style=" color: <?=$config['colorTexto']?>;">Tienda </a></li>   
               <li class="lvl1"><a href="quienes_somos" style=" color: <?=$config['colorTexto']?>;">¿Quienes Somos? </a></li>  
                <li class="lvl1"><a href="como_comprar" style=" color: <?=$config['colorTexto']?>;">¿Como Comprar? </a></li>
                        <li class="lvl1"><a href="contacto" style=" color: <?=$config['colorTexto']?>;">Contacto </a></li>
  <!-- Enlaces reparto internos eliminados para vista móvil pública -->
          
        </li>
        	
        	
        	
        	
        	
      </ul>
	</div>
	<!--End Mobile Menu-->
    