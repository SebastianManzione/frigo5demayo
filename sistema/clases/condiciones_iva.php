<?php 

function getCondicionesIva(){
  $marcas=get('condiciones_iva');
  return ($marcas);
  }

  function getCondicionIva($idCondicionIva){

    $marcas=get('condiciones_iva', $idCondicionIva, 'idCondicionIva');

    return ($marcas);

  }




 ?>
