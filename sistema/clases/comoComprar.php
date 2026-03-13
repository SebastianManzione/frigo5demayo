<?php 


function getComoComprar(){
$quienesSomos=get('secciones_web',3,'idSeccion')[0];
return($quienesSomos);
  
  
  }


function updateComoComprar($contenido){

        $data=["contenido"=>$contenido];
        $consulta=insertarOActualizar($data,'secciones_web', "idSeccion", 3); //esto actualiza
        
        
        return $consulta;
}




 ?>