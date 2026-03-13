<?php 


  function altaFotos($fotos, $id, $tabla, $fkey=null){ ///altaFotos($_FILES, $idProducto,'producto_foto', 'idProducto');

	require("conexion.php");

    $cantArchivos= count($fotos['file']['name']);
    $ds          = DIRECTORY_SEPARATOR;  //1
    $storeFolder = $tabla;   //2

     if (!empty($_FILES)) {

                for ($i=0; $i < $cantArchivos ; $i++) { 
                  
               $tempFile = $fotos['file']['tmp_name'][$i];          //3        
                $targetPath = dirname( __FILE__ ,3) . $ds. $storeFolder . $ds;  //4
                $microtime=round(microtime(true) * 1000);
                 $filename=$id.$microtime."_img". $fotos['file']['name'][$i];
                $targetFile =  $targetPath.$id.$microtime."_img". $i.".png";  //5
                 move_uploaded_file($tempFile,$targetFile); //6

                  $targetFileBDD=$id.$microtime."_img". $i.".png";
$idNew=1;
            if ($cantArchivos>0) {
                   $data=["id"=> $id, "nombre"=>$targetFileBDD];
        $consulta = "INSERT INTO ".$tabla." (".$fkey.", nombre) VALUES (:id, :nombre) ";
        echo "consul".$consulta;
        $comando = $pdo->prepare($consulta);
        $comando->execute($data);
        $idNew = $pdo->lastInsertId(); 
        $cuenta_col = $comando->columnCount();
        $cuenta_row = $comando->rowCount();
        $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);

            }

   

                 

                } //fin del for archivo
    

} //fin !empty($_FILES)
 return $idNew;
     }

  function altaBanners($fotos, $id, $tabla, $fkey=null){ ///altaFotos($_FILES, $idProducto,'producto_foto', 'idProducto');

    require("conexion.php");

    $cantArchivos= count($fotos['file']['name']);
    $ds          = DIRECTORY_SEPARATOR;  //1
    $storeFolder = $tabla;   //2

     if (!empty($_FILES)) {

                for ($i=0; $i < $cantArchivos ; $i++) { 
                  
               $tempFile = $fotos['file']['tmp_name'][$i];          //3        
                $targetPath = dirname( __FILE__ ,3) . $ds. $storeFolder . $ds;  //4
                $microtime=round(microtime(true) * 1000);
                 $filename=$id.$microtime."_img". $fotos['file']['name'][$i];
                $targetFile =  $targetPath.$id.$microtime."_img". $i.".png";  //5
                 move_uploaded_file($tempFile,$targetFile); //6

                  $targetFileBDD=$id.$microtime."_img". $i.".png";
$idNew=1;
            if ($cantArchivos>0) {
                   $data=["nombre"=>$targetFileBDD];
        $consulta = "INSERT INTO ".$tabla." ( nombre) VALUES (:nombre) ";
    
        $comando = $pdo->prepare($consulta);
        $comando->execute($data);
        $idNew = $pdo->lastInsertId(); 
        $cuenta_col = $comando->columnCount();
        $cuenta_row = $comando->rowCount();
        $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);

            }

   

                 

                } //fin del for archivo
    

} //fin !empty($_FILES)
 return $idNew;
     }




function borraFoto($tabla, $id, $nombreId){
 $ds          = DIRECTORY_SEPARATOR;  //1
//consulta para borrar desde la ruta
  require("conexion.php");
    $data=["id"=>$id];
    $consulta = "select * from ".$tabla." WHERE ".$nombreId."=:id";
  $comando = $pdo->prepare($consulta);
    $comando->execute($data);
    $cuenta_col = $comando->columnCount();
    $resultado1 = $comando->fetchAll(PDO::FETCH_ASSOC);
    // fin de consulta para borrar desde la ruta




    $data=["id"=> $id];
    $consulta = "DELETE FROM ".$tabla." WHERE ".$nombreId."=:id ";
    $comando = $pdo->prepare($consulta);
    $comando->execute($data);
    $cuenta_col = $comando->columnCount();
    $cuenta_row = $comando->rowCount();
    $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  

    unlink(realpath('./../'.$tabla).$ds.$resultado1[0]["nombre"]);

    

        return $cuenta_row;

    }

    

 ?>