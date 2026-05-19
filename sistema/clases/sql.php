<?php
//                              array con valores, nombre tabla, nombre key tabla, id de la actualizacion
//$consulta=insertarOActualizar($data,$nombreTabla); //esto inserta
 //$consulta=insertarOActualizar($data,$nombreTabla, "idProducto", 16); //esto actualiza
function insertarOActualizar($data, $nombreTabla, $keyTabla=null, $idAUpdate=null){ 
    //arranca insertador

$error=0;
//desde aca no tocar***********************
 $camposTabla="";
  $llaves="";
  $coma=""; $coma2="";
  $dospuntos="";
  $i=0;
  $consulUpdate="";
  foreach ($data as $key => $value) {
    
    $coma=",";
      $coma2=",";
    $dospuntos=":";  
     if($i==0 || $i == (count($data))){
      $coma="";
      $coma2="";
    } 
    if($i==0 || $i == (count($data)-1)){
     
      $coma2=",";
    } 
    $camposTabla = $camposTabla.$coma.$key;
    $llaves = $llaves.$coma.$dospuntos.$key;
    $consulUpdate=$consulUpdate.$coma.$key."=".$dospuntos.$key;;
    $i++;
  }
  if($keyTabla == null || $idAUpdate == null){
    $consulta = "INSERT INTO ".$nombreTabla." (".$camposTabla.") VALUES (".$llaves.")";
  }
  else{
    $consulta="UPDATE ".$nombreTabla." SET ".$consulUpdate. " WHERE ".$keyTabla."=".$idAUpdate;
  }


  
  // fin de insertador

  // Incluir conexión PDO desde este mismo directorio para evitar colisiones con conexion.php de raíz
  require __DIR__ . "/conexion.php";
  $comando = $pdo->prepare($consulta);

  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  $cuenta_row = $comando->rowCount();
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    if ($error) {
      echo "<br>";
      echo "\nPDO::errorInfo():\n";
    print_r($comando->errorInfo());
$comando->debugDumpParams();
  }
  if($keyTabla == null || $idAUpdate == null){
    $retorno = $pdo->lastInsertId(); 
  }
  else{
    $retorno = $comando->rowCount();
  }
   

  return $retorno;

}

function get($nombre_tabla, $idTabla=null, $keyTabla=null){ //ejemplo get('config', 4, 'idSeccion');

  require __DIR__ . "/conexion.php";
$error=0;

if ($idTabla!=null || $keyTabla!= null) {
  
    $data=["id"=>$idTabla];
  
$consulta = "select * from ".$nombre_tabla." WHERE ".$keyTabla."=:id";
 $comando = $pdo->prepare($consulta);
     $comando->execute($data);
}else{
    $consulta = "select * from ".$nombre_tabla;
     $comando = $pdo->prepare($consulta);
         $comando->execute();
}
  
 
    if ($error) {
      echo "<br>";
      echo "\nPDO::errorInfo():\n";
    print_r($comando->errorInfo());
$comando->debugDumpParams();
  }
  $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
 
    return $resultado;
  

}

function asegurarColumnasDetalleCtaCte(){

  static $asegurado = false;
  if ($asegurado) {
    return;
  }

  require __DIR__ . "/conexion.php";

  $tablaExiste = $pdo->query("SHOW TABLES LIKE 'ctacte'");
  if (!$tablaExiste || !$tablaExiste->fetchColumn()) {
    $asegurado = true;
    return;
  }

  $cols = [];
  $resCols = $pdo->query("SHOW COLUMNS FROM ctacte");
  while ($resCols && ($row = $resCols->fetch(PDO::FETCH_ASSOC))) {
    $cols[] = (string)($row['Field'] ?? '');
  }

  $alter = [];
  if (!in_array('concepto', $cols, true)) {
    $alter[] = "ADD COLUMN concepto VARCHAR(500) DEFAULT NULL AFTER haber";
  }
  if (!in_array('origen', $cols, true)) {
    $alter[] = "ADD COLUMN origen VARCHAR(80) DEFAULT NULL AFTER concepto";
  }
  if (!in_array('referencia', $cols, true)) {
    $alter[] = "ADD COLUMN referencia VARCHAR(120) DEFAULT NULL AFTER origen";
  }

  if (!empty($alter)) {
    $pdo->exec("ALTER TABLE ctacte " . implode(', ', $alter));
  }

  $asegurado = true;
}

function borrar($idABorrar, $nombreTabla, $keyTabla){ 


//desde aca no tocar***********************
 $camposTabla="";
  $llaves="";
  $coma=""; $coma2="";
  $dospuntos="";
  $i=0;
  $consulUpdate="";

 
    $consulta="DELETE FROM ".$nombreTabla." WHERE ".$keyTabla."=".$idABorrar;
  
  require __DIR__ . "/conexion.php";
  $comando = $pdo->prepare($consulta);

  $comando->execute();
  $cuenta_col = $comando->columnCount();
  $cuenta_row = $comando->rowCount();
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);

    $retorno = $comando->rowCount();
/*
        echo "\nPDO::errorInfo():\n";
    print_r($comando->errorInfo());
$comando->debugDumpParams();
*/

  return $retorno;

}

function consultar($data, $consulta){

$error=0;
//desde aca no tocar***********************

  require __DIR__ . "/conexion.php";
  $comando = $pdo->prepare($consulta);

  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  $cuenta_row = $comando->rowCount();
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    $lastInsertId = $pdo->lastInsertId();
  if ($error) {
      echo "ERROR!!!!<br>";
      echo "\nPDO::errorInfo():\n";
    print_r($comando->errorInfo());
$comando->debugDumpParams();
  }
   

    return $resultado;

}


function consultarNodata($consulta){

$error=0;
//desde aca no tocar***********************

  require __DIR__ . "/conexion.php";
  $comando = $pdo->prepare($consulta);

  $comando->execute();
  $cuenta_col = $comando->columnCount();
  $cuenta_row = $comando->rowCount();
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  
  if ($error) {
      echo "\nPDO::errorInfo():\n";
    print_r($comando->errorInfo());
$comando->debugDumpParams();
  }
   

    return $resultado;

}