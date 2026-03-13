<?php



function getUsuarios(){


    require("conexion.php");
    $consulta = "select * from usuario";
    $comando = $pdo->prepare($consulta);
    $comando->execute();
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    // Imprimir en pantalla
    return $resultado;

    }







    function getUsuario($idUsuario){


    require("conexion.php");
    $data=["idUsuario"=>$idUsuario];
    $consulta = "select * from usuario WHERE idUsuario=:idUsuario";
    $comando = $pdo->prepare($consulta);
    $comando->execute($data);
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    return $resultado;



    }



    function getUsuariosVendedores(){
    require("conexion.php");

    

    $consulta = "select * from usuario WHERE idVendedor>0";
   $comando = $pdo->prepare($consulta);
    $comando->execute();
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    return $resultado;

    }




    function getUsuariosCobradores(){
    require("conexion.php");
    $consulta = "select * from usuario WHERE idCobrador>0";
   $comando = $pdo->prepare($consulta);
    $comando->execute();
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    return $resultado;

    }

    function getUsuariosPrestadores(){

require("conexion.php");
    $consulta = "select * from usuario WHERE idPrestador>0";
   $comando = $pdo->prepare($consulta);
    $comando->execute();
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    return $resultado;

    }





    function getUsuarioEmail($email){

    require("conexion.php");
    $data=["email"=>$email];
    $consulta = "select * from usuario WHERE email=:email";
    $comando = $pdo->prepare($consulta);
    $comando->execute($data);
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    return $resultado;

    }

    function getUsuarioEmailYCodRecuperacion($email, $codigoRecuperacion){

    require("conexion.php");
    $data=["email"=>$email, "codigoRecuperacion"=>$codigoRecuperacion];
    $consulta = 'SELECT * from usuario   WHERE (email=:email AND codigoRecuperacion=:codigoRecuperacion) AND codigoRecuperacion != ""';
    $comando = $pdo->prepare($consulta);
    $comando->execute($data);
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    return $resultado;

    }



function login($email, $clave){

    require("conexion.php");
    $data=["email"=>$email, "clave"=>$clave];
    $consulta = "select * from usuario WHERE `email` LIKE :email AND clave LIKE :clave";
    $comando = $pdo->prepare($consulta);
    $comando->execute($data);
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);

    if (count($resultado)==1) {
if (!isset($_SESSION)) {
    session_start();
}

    $_SESSION["login"]['active']=true;
    $_SESSION["login"]['idUsuario']= $resultado[0]['idUsuario'];
    $_SESSION["login"]['nombre']=$resultado[0]['nombre'];
    $_SESSION["login"]['rol']=$resultado[0]['rol'];
        $_SESSION["login"]['email']=$resultado[0]['email'];
        $_SESSION["login"]['mayorista']=$resultado[0]['mayorista'];





            return true;

    }

            return false;



}









    function loginUsuario($idUsuario){



    require("conexion.php");
    $data=["idUsuario"=>$idUsuario];
    $consulta = "select * from usuario WHERE idUsuario=:idUsuario WHERE status=1";
    $comando = $pdo->prepare($consulta);
    $comando->execute($data);
    $cuenta_col = $comando->columnCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
    return $resultado;

    }


function habilitarUsuario($idUsuario, $habilitado){

require("conexion.php");
 $data=[
"idUsuario"=>$idUsuario, "habilitado"=>$habilitado];

$consulta = "UPDATE usuario SET status=:habilitado WHERE idUsuario = :idUsuario ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();

$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);


return $rowCount;

}

function habilitarUsuarioMayorista($idUsuario){

require("conexion.php");
 $data=[
"idUsuario"=>$idUsuario];

$consulta = "UPDATE usuario SET mayorista=1 WHERE idUsuario = :idUsuario ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();

$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);


return $rowCount;

}

function revocarUsuarioMayorista($idUsuario){

require("conexion.php");
 $data=[
"idUsuario"=>$idUsuario];

$consulta = "UPDATE usuario SET mayorista=0 WHERE idUsuario = :idUsuario ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();

$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);


return $rowCount;

}


function habilitarCobrador($idUsuario, $idCobrador){

require("conexion.php");
 $data=[
"idUsuario"=>$idUsuario, "idCobrador"=>$idCobrador];
$consulta = "UPDATE usuario SET idCobrador=:idCobrador WHERE idUsuario = :idUsuario ";

$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();
$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);

return $rowCount;

}







function habilitarVendedor($idUsuario, $idVendedor){

require("conexion.php");
 $data=["idUsuario"=>$idUsuario, "idVendedor"=>$idVendedor];
$consulta = "UPDATE usuario SET idVendedor=:idVendedor WHERE idUsuario = :idUsuario ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();
$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);


return $rowCount;

}







function updatePrestadorUsuario($idUsuario, $idPrestador){

require("conexion.php");
 $data=["idUsuario"=>$idUsuario, "idPrestador"=>$idPrestador];
$consulta = "UPDATE usuario SET idPrestador=:idPrestador WHERE idUsuario = :idUsuario ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();
$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);

return $rowCount;


}

  function altaUsuario($nombre, $email, $contrasena, $rol = 5){
      $data=["nombre"=>$nombre, "email"=>$email, "clave"=>md5($contrasena), "rol"=>$rol];
        $consulta=insertarOActualizar($data,'usuario'); //esto inserta
return $consulta;
        }

  function updateFotoUsuario($fotos, $idUsuario){


        $cantArchivos= count($fotos['file']['name']);
        $ds          = DIRECTORY_SEPARATOR;  //1
        $storeFolder = 'imgUsuario';   //2



            if (!empty($fotos)) {

                for ($i=0; $i < $cantArchivos ; $i++) { 
                $tempFile = $fotos['file']['tmp_name'][$i];          //3             
                $targetPath = dirname( __FILE__ ) . $ds. $storeFolder . $ds;  //4
                 $filename=$idUsuario."_img". $fotos['file']['name'][$i];
                $targetFile =  $targetPath.$idUsuario."_img". $i.".jpg";  //5
                  $targetFileBDD=$idUsuario."_img". $i.".jpg";
                move_uploaded_file($tempFile,$targetFile); //6



require("conexion.php");
        $data=["idUsuario"=> $idUsuario, "ruta"=>$targetFileBDD];
        $consulta = "UPDATE usuario SET fotoUsuario=:ruta WHERE idUsuario=:idUsuario";
        $comando = $pdo->prepare($consulta);
        $comando->execute($data);
        $id = $pdo->lastInsertId(); 
        $cuenta_col = $comando->columnCount();
        $cuenta_row = $comando->rowCount();
        $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);

                }
}

        return $id;

        }











function setCodigoRecuperacion($idUsuario, $codigoRecuperacion){

require("conexion.php");
 $data=[
"idUsuario"=>$idUsuario, "codigoRecuperacion"=>$codigoRecuperacion];
$consulta = "UPDATE usuario SET codigoRecuperacion=:codigoRecuperacion WHERE idUsuario = :idUsuario ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();
$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);

return $rowCount;

}

function setActivo($idUsuario, $codigoRecuperacion){
 $data=[
 "activo"=>1, "codigoRecuperacion"=>0];
 
 $consulta=insertarOActualizar($data,'usuario', "idUsuario", $idUsuario); //esto actualiza

return $consulta;

}



function setPassword($idUsuario, $clave){
require("conexion.php");
 $data=[
"idUsuario"=>$idUsuario, "clave"=>$clave];

$consulta = "UPDATE usuario SET clave=:clave WHERE idUsuario = :idUsuario ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();
$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);


return $rowCount;






}

function limpiarCodigoRecuperacionUsuario($idUsuario){
require("conexion.php");
 $data=[
"idUsuario"=>$idUsuario, "codigoRecuperacion"=>""];

$consulta = "UPDATE usuario SET codigoRecuperacion=:codigoRecuperacion WHERE idUsuario = :idUsuario "; 
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();
$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);


return $rowCount;






}

function updateUsuario($idUsuario, $nombre, $email, $clave){


$data=[ "nombre"=>$nombre, "email"=>$email,]; 
if (strlen($clave)>=3) {
   $data=[ "nombre"=>$nombre, "email"=>$email, "clave"=>md5($clave)]; 
}
   
 
 $consulta=insertarOActualizar($data,'usuario', "idUsuario", $idUsuario); //esto actualiza

return $consulta;  
}



function getUsuariosMayoristaSolicitudes(){
    $datos=get('usuario_mayorista_solicitud');
    return $datos;

}
function getUsuarioMayoristaSolicitudId($idUsuario){
    $datos=get('usuario_mayorista_solicitud', $idUsuario, 'idUsuario');
    return $datos;

}
?>