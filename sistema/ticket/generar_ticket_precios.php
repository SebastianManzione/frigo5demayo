
<?php
$medidaTicket = 180;

?>
<!DOCTYPE html>
<html>

<head>

    <style>
        * {
            font-size: 12px;
            font-family: 'DejaVu Sans', serif;
        }
        ul {
    list-style: none;
}

        h1 {
            font-size: 20px;
        }
  h2 {
            font-size: 15x;
        }
  h3 {
            font-size: 10px;
        }

        .ticket {
            margin: 2px;
        }

       

        td.precio {
            text-align: right;
            font-size: 10px;
        }

        td.cantidad {
            font-size: 10px;
        }

        td.producto {
            text-align: center;
        }

        th {
            text-align: center;
        }


        .centrado {
            text-align: center;
            align-content: center;
        } 
         

         .left {
            text-align: left;
            align-content: left;
        } 

        .right {
            text-align: right;
            align-content: right;
        }

        .ticket {
            width: <?php echo $medidaTicket ?>px;
            max-width: <?php echo $medidaTicket ?>px;
        }

        img {
            max-width: inherit;
            width: inherit;
        }

        * {
            margin: 0;
            padding: 0;
        }

        .ticket {
            margin: 0;
            padding: 0;
        }   
        .texto1 {
            font-size: 18px;
        } 
        .texto2 {
            font-size: 17px;
        }

        body {
            
        }
    </style>
</head>
<?php 
 ?>
<body>
    <div class="ticket">

<ul>
                <?php
                $total = 0;
                foreach ($detalleVenta as $producto) {
                     $producto["precio"];
                    $codebar=$producto['codebar'];
                    $nombreImagen ='ticket/tmp/12345.png';
$imagenBase64 = "data:image/png;base64," . base64_encode(file_get_contents($nombreImagen));

                ?>
              
  <div>


               <h1 class="centrado"> <?= substr($producto["nombre"], 0,20);?></h1>
               <b class="float-left"><?= substr($producto["descripcion"], 0,12);?></b>
  <h1 style="float: right; font-size: 40px;">$<?=$producto["precio"];?></h1></div>


    
                     
                    <?php if ($conCodebar) {
                     ?>
   <img src="<?=$imagenBase64?>"/>
                     <?php
                    } ?>
                         
       
                            
                    
                        
                 
                <?php } ?>
      
    </ul>    
          
   

    </div>
</body>

</html>