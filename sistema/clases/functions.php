<?php

function alertar($mensaje, $tipo){
    ?>

  <script>
   swal.fire('<?=$mensaje?>','','<?=$tipo?>');
  </script>

    <?php
  }

  function alertarNew($titulo, $mensaje, $tipo){
    ?>

  <script>
   swal.fire('<?=$titulo?>','<?=$mensaje?>','<?=$tipo?>');
  </script>

    <?php
  }


  function redireccionar($url){
  echo ("<script>
      location.href='$url'</script>");
  }
  
  function redireccionarNewWindow($url){

$html= 


<<<HTML

<a id="anchorID" href="$url" target="_blank"></a>
<script>
  document.getElementById("anchorID").click();
</script>
HTML;

echo $html;

  }

  

  function redireccionarLento($url){
  echo ('<script>
  setTimeout(function(){location.href="'.$url.'";} , 2500);   
      </script>');
  }
  function redireccionarLento2($url){
  echo ('<script>
  setTimeout(function(){location.href="'.$url.'";} , 250);   
      </script>');
  }  function redireccionarLento3($url){
  echo ('<script>
  setTimeout(function(){location.href="'.$url.'";} , 10500);   
      </script>');
  }



//archivo actual :  pasamos el filename y $archivo_actual y devuelve archivoActual()['filename'], archivoActual['active']
function archivoActual($filename,$archivo_actual){
           
            $active="";
            if ($filename.".php"==$archivo_actual) {
             
             $active = "active"; 

               } return [ 'active'=>$active, 'filename'=>$filename];
           
             
}  

function convierteFecha($datetime, $formato){
$fecha=date($formato, strtotime($datetime));
return $fecha;
}


function rellenarConCeros($numero, $cantCeros){

       
$numeroConCeros = str_pad($numero, $cantCeros, "0", STR_PAD_LEFT);

return $numeroConCeros;


}