<?php 

function getFormulas(){

  require("conexion.php");
  
  $consulta = "select * from materias_primas";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute();
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }

function getFormulaIdProducto($idProducto){

  require("conexion.php");
  $data=["idProducto"=>$idProducto];
  $consulta = "select * from productos_formula WHERE idProducto=:idProducto";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }
function setFormula($idMateriaPrima, $idProducto, $cantidad){

require("conexion.php");
$data=["idMateriaPrima"=> $idMateriaPrima, "idProducto"=>$idProducto, "cantidad"=>$cantidad];
$consulta = "INSERT INTO productos_formula (idMateriaPrima, idProducto, cantidad) VALUES (:idMateriaPrima, :idProducto, :cantidad) ";

$comando = $pdo->prepare($consulta);

$comando->execute($data);
$cuenta_col = $comando->columnCount();
$cuenta_row = $comando->rowCount();
$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);

  $lastInsertId = $pdo->lastInsertId();


return $lastInsertId;


}

function borraFormulaIdProducto($idProductoFormula){

  require("conexion.php");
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





 ?>