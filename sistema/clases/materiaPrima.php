<?php 

function getMateriasPrimas(){

  require("conexion.php");
  
  $consulta = "select * from materias_primas";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute();
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }

function getMateriaPrima($idMateriaPrima){

  require("conexion.php");
  $data=["idMateriaPrima"=>$idMateriaPrima];
  $consulta = "select * from materias_primas WHERE idMateriaPrima=:idMateriaPrima";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }

function updateStockMateriaPrimaLiquida($idMateriaPrima, $litrosProducto){

 require("conexion.php");
  $data=["idMateriaPrima"=>$idMateriaPrima, "stock"=>$litrosProducto];
$consulta = "UPDATE materias_primas SET stock=stock+:stock WHERE idMateriaPrima=:idMateriaPrima ";

$comando = $pdo->prepare($consulta);

$comando->execute($data) or die(print_r($pdo->errorInfo(), true));
$cuenta_col = $comando->columnCount();
$cuenta_row = $comando->rowCount();
$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);

  $lastInsertId = $pdo->lastInsertId();
return $lastInsertId;



}
function getMateriasPrimasQueNoTiene($idProducto){

  require("conexion.php");
  $data=["idProducto"=>$idProducto];

    $consulta = "SELECT idMateriaPrima,nombre  
FROM materias_primas
WHERE NOT EXISTS
(SELECT *  
   FROM  productos_formula
   WHERE materias_primas.idMateriaPrima = productos_formula.idMateriaPrima AND productos_formula.idProducto=:idProducto)";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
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