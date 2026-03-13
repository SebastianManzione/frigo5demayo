
    <!--Footer-->
    <footer id="footer" class="footer-3">
        <div class="">
        	<div class="container">
     			<!--Footer Links-->
                        
                 
          
            	<div class="footer-top">
<div class="row">
    <div class="col-12 text-center"><p class="text-center"></p><?=$config['nombre_empresa']?></div>
</div>
<hr>
                	<div class="row">

                    	<div class="col-12 col-sm-12 col-md-3 col-lg-3 ">
                        	<h4 class="h4">Contacto</h4>
                            <ul class="">
                            	<li><i class="icon anm anm-map-marker-al"></i><p><?=$config['direccion']?></p></li>
                                <li class="phone"><i class="icon anm anm-phone-s"></i><p><?=$config['telefono']?></p></li>
                                <li class="email"><i class="icon anm anm-envelope-l"></i> <?=$config['email']?></li>
                            </ul>
                            <div class="footer-social" hidden>
                            	<h4 class="h4">Seguinos!!!</h4>
                                <ul class="list--inline site-footer__social-icons social-icons">
                                    <li><a class="social-icons__link" href="<?=$marcaSel['facebook']; ?>" target="_blank" ><i class="icon icon-facebook"></i></a></li>
                                    
                                  
                                    <li><a class="social-icons__link" href="<?=$marcaSel['instagram']; ?>" target="_blank" ><i class="icon icon-instagram"></i> <span class="icon__fallback-text">Instagram</span></a></li>
                                    <li><a class="social-icons__link"  href="<?=$marcaSel['tiktok']?>" target="_blank" ><i class="icon fab fa-tiktok"></i><span class="icon__fallback-text">Tik tok</span></a></li>
                                    <li><a class="social-icons__link" href="<?=$marcaSel['youtube']?>" target="_blank" ><i class="icon icon-youtube"></i> <span class="icon__fallback-text">YouTube</span></a></li>
                                    <?php
                                    // Generar link correcto de WhatsApp para redes sociales
                                    $whatsappNumber = $config['whatsapp'] ?? '';
                                    $whatsappClean = preg_replace('/[^0-9]/', '', $whatsappNumber);
                                    if (!empty($whatsappClean)) {
                                        $whatsappLink = "https://wa.me/" . $whatsappClean;
                                        echo '<li><a class="social-icons__link" href="'.$whatsappLink.'" target="_blank" ><i class="icon fab fa-whatsapp-square"></i><span class="icon__fallback-text">WhatsApp</span></a></li>';
                                    }
                                    ?>
                                </ul>
                            </div>
                        </div>
                
                        <div class="col-12 col-sm-12 col-md-3 col-lg-3 ">
                        	<h4 class="h4">Mapa del site</h4>
                            <ul>
                            	<li><a href="tienda">Tienda</a></li>
                                <li><a href="quienes_somos">¿Quienes Somos?</a></li>
                                   
                                
                                <li><a href="como_comprar">¿Como Comprar?</a></li>
                                <li><a href="contacto">Contacto</a></li>
                                 <li><a href="registro">Regístrate</a></li>
                                 <li><a href="login">Login</a></li>
                                
                            </ul>
                        </div>
                        <div class="col-12 col-sm-12 col-md-3 col-lg-3">
                 
                        </div>
                    </div>
                </div>
                <!--End Footer Links-->
                <hr>
    
        <?php
        // Generar link correcto de WhatsApp
        $whatsappNumber = $config['whatsapp'] ?? '';
        
        // Si tiene contenido, procesarlo
        if (!empty($whatsappNumber)) {
            // Limpiar el número (quitar espacios, guiones, paréntesis, +)
            $whatsappClean = preg_replace('/[^0-9]/', '', $whatsappNumber);
            
            // Si después de limpiar aún tiene dígitos, generar link
            if (!empty($whatsappClean)) {
                $whatsappLink = "https://wa.me/" . $whatsappClean;
            } else {
                // Si no tiene números, usar el valor original (por si es ya un link)
                $whatsappLink = $whatsappNumber;
            }
        } else {
            $whatsappLink = "#";
        }
        ?>
        <a href="<?=$whatsappLink?>" target="_blank" class="whatsapp-btn" <?=empty($whatsappNumber) ? 'style="display:none;"' : ''?>>
  <i class="fab fa-whatsapp"></i>
</a>
    
            </div>
        </div>
    </footer>
    <!--End Footer-->
    <!--Scoll Top-->
    <span id="site-scroll colorDecimo"><i class="icon anm anm-angle-up-r"></i></span>
    <!--End Scoll Top-->
    
    <!--Quick View popup-->

    <!--End Quick View popup-->
    
    <!-- Newsletter Popup -->
	
	<!-- End Newsletter Popup -->
    
     <!-- Including Jquery -->
     <script src="assets/js/vendor/jquery-3.3.1.min.js"></script>
     <script src="assets/js/vendor/modernizr-3.6.0.min.js"></script>
     <script src="assets/js/vendor/jquery.cookie.js"></script>
     <script src="assets/js/vendor/wow.min.js"></script>
     <script src="assets/js/vendor/instagram-feed.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.1/umd/popper.min.js" integrity="sha512-ubuT8Z88WxezgSqf3RLuNi5lmjstiJcyezx34yIU2gAHonIi27Na7atqzUZCOoY4CExaoFumzOsFQ2Ch+I/HCw==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
     <!-- Including Javascript -->
     <script src="assets/js/bootstrap.min.js"></script>
     <script src="assets/js/plugins.js"></script>

     <script src="assets/js/lazysizes.js"></script>
     <script src="assets/js/main.js?id=<?=microtime(true)?>"></script>
     <!--Instagram Js-->
     <script>
		var userFeed = new Instafeed({
			get: 'user',
			userId: '8983165779',
			accessToken: '8983165779.1677ed0.f3242e4ff60b428a81c25d118e02f44f',
			resolution: 'low_resolution',
			sortBy: 'most-recent',
			limit: 8,
			template: '<div class="insta-img"><a href="{{link}}" target="_blank"><img src="{{image}}" /></a></div>',
		});
		userFeed.run();
	 </script>
     <!--End Instagram Js-->
     <!--For Newsletter Popup-->
     <script>
		jQuery(document).ready(function(){  
		  jQuery('.closepopup').on('click', function () {
			  jQuery('#popup-container').fadeOut();
			  jQuery('#modalOverly').fadeOut();
		  });
		  
		  var visits = jQuery.cookie('visits') || 0;
		  visits++;
		  jQuery.cookie('visits', visits, { expires: 1, path: '/' });
		  console.debug(jQuery.cookie('visits')); 
		  if ( jQuery.cookie('visits') > 1 ) {
			jQuery('#modalOverly').hide();
			jQuery('#popup-container').hide();
		  } else {
			  var pageHeight = jQuery(document).height();
			/*  jQuery('<div id="modalOverly"></div>').insertBefore('body');
			  jQuery('#modalOverly').css("height", pageHeight);
			  jQuery('#popup-container').show(); */
		  }
		  if (jQuery.cookie('noShowWelcome')) { jQuery('#popup-container').hide(); jQuery('#active-popup').hide(); }
		}); 
		
	/*	jQuery(document).mouseup(function(e){
		  var container = jQuery('#popup-container');
		  if( !container.is(e.target)&& container.has(e.target).length === 0)
		  {
			container.fadeOut();
			jQuery('#modalOverly').fadeIn(200);
			jQuery('#modalOverly').hide();
		  }
		}); */
		
		/*--------------------------------------
			Promotion / Notification Cookie Bar 
		  -------------------------------------- */
		  if(Cookies.get('promotion') != 'true') {   
			 $(".notification-bar").show();         
		  }
		  $(".close-announcement").on('click',function() {
			$(".notification-bar").slideUp();  
			Cookies.set('promotion', 'true', { expires: 1});  
			return false;
		  });
	</script>
    <!--End For Newsletter Popup-->
</div>
</body>


</html>