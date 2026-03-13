<?php 

$nombre_auto_incremental="idPost";

function getPuntosDeVenta(){
$retorno=get('puntos_de_venta');
return($retorno);
  
  
  }


function updatePuntoDeVenta($data, $idPuntoDeVenta){

        
        $consulta=insertarOActualizar($data,'puntos_de_venta', "idPuntoDeVenta", $idPuntoDeVenta); //esto actualiza
        
        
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