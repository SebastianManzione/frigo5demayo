

<!DOCTYPE html>
<html>


<?php 
 ?>
<body>

<div class="container">




<style>
b{
     border: 2px solid #9da3a1;
     font-size: 30px;
}
</style>


                <?php
                $total = 0;
                foreach ($detalleVenta as $producto) {
                     $producto["precio"];
                    $codebar=$producto['codebar'];
                    $nombreImagen = $_GLOBALS['urlWEB'].'sistema/ticket/tmp/12345.png';
$imagenBase64 = "data:image/png;base64," . base64_encode(file_get_contents($nombreImagen));

                ?>
              
  <b > <?= substr($producto["nombre"], 0,20);?> $<?=$producto["precio"];?></b>

  
   


      
          

                             
                    <?php if ($conCodebar==1) {
                     ?>
 <li class="centrado"><img src="<?=$imagenBase64?>"/></li>   
                     <?php
                    } ?>





       
            
                         
       
                            
                    
                        
                 
                <?php } ?>
      
      
          
   </div>

</body>

</html>