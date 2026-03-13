<?php 

$nombre_auto_incremental="idPost";

function getQuienesSomos(){
$quienesSomos=get('secciones_web',2,'idSeccion');
return($quienesSomos[0]);
  
  
  }


function updateQuienesSomos($contenido){

        $data=["contenido"=>$contenido];
        $consulta=insertarOActualizar($data,'secciones_web', "idSeccion", 2); //esto actualiza
        
        
        return $consulta;
}


 
     
/*
function borraFormulaIdProducto($idProductoFormula){

  require($GLOBALS["path"]."/includes/conexion.php");
  $data=["idProductoFormula"=>$idProductoFormula];
  $consulta = "DELETE from productos_formula WHERE idProductoFormula=:idProductoFormula";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  $cuenta_row = $comando->rowCount();
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $cuenta_row;
  
  
  }


*/


 ?>