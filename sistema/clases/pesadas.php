<?php 

function getPesadas(){

  require("conexion.php");
  
  $consulta = "select * from pesadas";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute();
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }

function getPesada($idPresada){

  require("conexion.php");
  $data=["idPresada"=>$idPresada];
  $consulta = "select * from rubros WHERE idPresada=:idPresada";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }
function guardaPesada($nombre, $dominio, $idMateriaPrima, $pIngreso, $pEgreso, $litrosProducto){

  require("conexion.php");
  $data=["nombre"=>$nombre,"dominio"=> $dominio, "idMateriaPrima"=>$idMateriaPrima,"pIngreso"=> $pIngreso,"pEgreso"=> $pEgreso,"litrosProducto"=> $litrosProducto];
  
  $consulta = "INSERT INTO pesadas (nombre, dominio, idMateriaPrima, pIngreso, pEgreso, litrosProducto) VALUES (:nombre, :dominio, :idMateriaPrima, :pIngreso, :pEgreso, :litrosProducto) ";
  $comando = $pdo->prepare($consulta);
  
  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  $cuenta_row = $comando->rowCount();
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $cuenta_row;
  
  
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