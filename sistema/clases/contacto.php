<?php 

$nombre_auto_incremental="idContacto";

function getContactos(){
global $nombre_tabla;
  global $nombre_auto_incremental;
  require("conexion.php");

  $consulta = "select * from contacto ORDER BY idContacto DESC";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute();
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }

function marcarContactoComoLeido($idContacto){
  $data = ["leido" => 1];
  $consulta = insertarOActualizar($data, 'contacto', 'idContacto', $idContacto);
  return $consulta;
}

function marcarContactoComoNoLeido($idContacto){
  $data = ["leido" => 0];
  $consulta = insertarOActualizar($data, 'contacto', 'idContacto', $idContacto);
  return $consulta;
}

function getContactoWeb(){
  $quienesSomos=get('secciones_web',1,'idSeccion');
  return $quienesSomos[0];
}

function updateContactoWeb($contenido){

        $data=["contenido"=>$contenido];
        $consulta=insertarOActualizar($data,'secciones_web', "idSeccion", 1); //esto actualiza
        
        
        return $consulta;
}
function altaContacto($nombre,$email,$mensaje){

  require("conexion.php");


  
  $data=["nombre"=>$nombre, "email"=>$email, "mensaje"=>$mensaje];
  
  $consulta = "INSERT INTO contacto (nombre,email,mensaje) VALUES (:nombre,:email,:mensaje) ";
  $comando = $pdo->prepare($consulta);
  
  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  $cuenta_row = $comando->rowCount();
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  $id = $pdo->lastInsertId();

  return $id;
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