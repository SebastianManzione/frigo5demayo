<?php 


function updateFotoRubro($fotos, $idRubro){

require("conexion.php");


        $ds=DIRECTORY_SEPARATOR;  //1

        $storeFolder = 'imgRubros';   //2

    if (!empty($_FILES)) {

             
                $tempFile = $fotos['foto']['tmp_name'];          //3             
                         $type = '.jpg';          //3     
                $targetPath = dirname( __FILE__ ) . $ds. $storeFolder . $ds;  //4
                 $filename=$idRubro. $fotos['foto']['name'];
                $targetFile =  $targetPath.$idRubro.$type;  //5
                  $targetFileBDD=$idRubro.$type;
                move_uploaded_file($tempFile,$targetFile); //6
   }
        }



        function updateFotoPost($fotos, $idPost){

require("conexion.php");


        $ds=DIRECTORY_SEPARATOR;  //1

        $storeFolder = 'imgPosts';   //2

    if (!empty($_FILES['foto'] && strlen($_FILES['foto']['name'])>0) ) {

          
                $tempFile = $fotos['foto']['tmp_name'];          //3             
                         $type = '.jpg';          //3     
                $targetPath = dirname( __FILE__ ) . $ds. $storeFolder . $ds;  //4
                 $filename=$idPost.$fotos['foto']['name'];
                $targetFile =  $targetPath.$idPost.$type;  //5
                  $targetFileBDD=$idPost.$type;
                move_uploaded_file($tempFile,$targetFile); //6
      

                 require("conexion.php");
 $data=["idPost"=>$idPost, "targetFileBDD"=>$targetFileBDD];
$consulta = "UPDATE posts SET foto=:targetFileBDD WHERE idPost = :idPost ";
$comando = $pdo->prepare($consulta);
$comando->execute($data);
$rowCount = $comando->rowCount();
$resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
return $rowCount;

               



     

}

        }















 ?>