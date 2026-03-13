<?php 

$nombre_tabla="posts";
$nombre_auto_incremental="idPost";

function getPosts(){

  require("conexion.php");
  global $nombre_tabla;
  global $nombre_auto_incremental;
  $consulta = "select * from posts ORDER BY orden DESC";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute();
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }

function getPost($idPost){
global $nombre_tabla;
  global $nombre_auto_incremental;
  require("conexion.php");
  $data=["idPost"=>$idPost];
  $consulta = "select * from posts WHERE idPost=:idPost ORDER BY orden DESC";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado[0];
  
  
  }
  function getPostsIdRubro($idRubro){
global $nombre_tabla;
  global $nombre_auto_incremental;
  require("conexion.php");
  $data=["idRubro"=>$idRubro];
  $consulta = "select * from posts WHERE idRubro=:idRubro ORDER BY orden DESC";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }  


  function getPostsPaginaPrincipal(){

global $nombre_tabla;
  global $nombre_auto_incremental;
 
  require("conexion.php");
  
  $consulta = "select * from posts WHERE pagina_principal=1 ORDER BY orden DESC";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute();
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }


function updatePost($titulo, $contenido,$link,$whatsapp,$facebook, $web, $instagram, $idPost){

        require("conexion.php");
        $data=[ "titulo"=>$titulo, "contenido"=>$contenido,"link"=>$link, "whatsapp"=>$whatsapp, "facebook"=>$facebook, "web"=>$web, "instagram"=>$instagram, "idPost"=>$idPost];
        $consulta = "UPDATE posts SET titulo=:titulo, contenido=:contenido, link=:link, whatsapp=:whatsapp, facebook=:facebook, web=:web, instagram=:instagram WHERE idPost=:idPost ";
        $comando = $pdo->prepare($consulta);
      
        $comando->execute($data);
        $id = $pdo->lastInsertId(); 
        $cuenta_col = $comando->columnCount();
        $cuenta_row = $comando->rowCount();
        $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
        
        return $cuenta_row;
}
function updateOrdenPost($orden, $idPost){

        require("conexion.php");
        $data=[  "orden"=>$orden, "idPost"=>$idPost];
        $consulta = "UPDATE posts SET orden=:orden WHERE idPost=:idPost ";
        $comando = $pdo->prepare($consulta);
      
        $comando->execute($data);
        $id = $pdo->lastInsertId(); 
        $cuenta_col = $comando->columnCount();
        $cuenta_row = $comando->rowCount();
        $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
        
        return $cuenta_row;
}

 function altaPost($titulo, $contenido, $link, $idRubro,$whatsapp,$facebook, $web, $instagram){

        require("conexion.php");
        $data=["titulo"=> $titulo, "contenido"=>$contenido,"link"=>$link, "idRubro"=>$idRubro, "whatsapp"=>$whatsapp, "facebook"=>$facebook, "web"=>$web, "instagram"=>$instagram];
        $consulta = "INSERT INTO posts (titulo, contenido,link, idRubro, whatsapp, facebook, web, instagram) VALUES (:titulo, :contenido,:link, :idRubro, :whatsapp, :facebook,:web,:instagram) ";
        $comando = $pdo->prepare($consulta);
        $comando->execute($data);
        $id = $pdo->lastInsertId(); 
        $cuenta_col = $comando->columnCount();
        $cuenta_row = $comando->rowCount();
        $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
        return $id;
        }

        function destacarPost($idPost){

        require("conexion.php");
        $data=["idPost"=>$idPost];
        $consulta = "UPDATE posts SET pagina_principal=1 WHERE idPost=:idPost ";
        $comando = $pdo->prepare($consulta);
      
        $comando->execute($data);
        $id = $pdo->lastInsertId(); 
        $cuenta_col = $comando->columnCount();
        $cuenta_row = $comando->rowCount();
        $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  
        return $cuenta_row;
}
        function quitarDestacadoPost($idPost){

        require("conexion.php");
        $data=["idPost"=>$idPost];
        $consulta = "UPDATE posts SET pagina_principal=0 WHERE idPost=:idPost ";
        $comando = $pdo->prepare($consulta);
      
        $comando->execute($data);
        $id = $pdo->lastInsertId(); 
        $cuenta_col = $comando->columnCount();
        $cuenta_row = $comando->rowCount();
        $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  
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