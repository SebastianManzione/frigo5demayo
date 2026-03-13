<?php 

$GLOBALS['nombreTabla']='categorias';


function altaCategoria($nombre, $descripcion=null){

$data=["nombre"=>$nombre, "descripcion"=>$descripcion];
$consulta=insertarOActualizar($data,$GLOBALS['nombreTabla']);



}
function updateCategoria($nombre,  $idCategoria,$descripcion=null){

$data=["nombre"=>$nombre, "descripcion"=>$descripcion];

 $consulta=insertarOActualizar($data,$GLOBALS['nombreTabla'],"idCategoria",$idCategoria); //esto actualiza


}

function getCategoria($idCategoria){
	return (get('categorias',$idCategoria, 'idCategoria'));
}


function getCategorias(){
$data=['idCategoriaPadre'=>0];
$categorias=consultar($data,'SELECT * FROM categorias WHERE idCategoriaPadre=:idCategoriaPadre');
return($categorias);
}

function getCategoriaByText($text){
$data=['text'=>$text];
$categorias=consultar($data,'SELECT * FROM categorias WHERE nombre =:text AND idCategoriaPadre < 1');
return($categorias);
}

function getCategoriaByTextAndMarca($text,$idMarca){
$data=['text'=>$text, 'idMarca'=>$idMarca];
$categorias=consultar($data,'SELECT * FROM categorias WHERE nombre LIKE :text AND idMarca=:idMarca AND idCategoriaPadre=0');
return($categorias);
}

function getCategoriaSubByTextAndMarca($text,$idMarca){
$data=['text'=>$text, 'idMarca'=>$idMarca];
$categorias=consultar($data,'SELECT * FROM categorias WHERE nombre LIKE :text AND idMarca=:idMarca AND idCategoriaPadre>0');
return($categorias);
}

function getCategoriaSubByTextAndMarcaAndIdCategoriaPadre($text,$idMarca, $idCategoriaPadre){
$data=['text'=>$text, 'idMarca'=>$idMarca, 'idCategoriaPadre'=>$idCategoriaPadre];
$categorias=consultar($data,'SELECT * FROM categorias WHERE nombre LIKE :text AND idMarca=:idMarca AND idCategoriaPadre =:idCategoriaPadre');
return($categorias);
}



function getCategoriasByMarca($idMarca){


$data=['idMarca'=>$idMarca, 'idCategoriaPadre'=>0];
$categorias=consultar($data,'SELECT * FROM categorias WHERE idMarca=:idMarca AND idCategoriaPadre=:idCategoriaPadre');
return($categorias);
}

function getCategoriasDestacadasByMarca($idMarca){


$data=['idMarca'=>$idMarca, 'idCategoriaPadre'=>0 ];
$categorias=consultar($data,'SELECT * FROM categorias WHERE idMarca=:idMarca AND idCategoriaPadre=:idCategoriaPadre AND destacar=1');
return($categorias);
}



function getSubCategorias($idCategoriaPadre){


$data2=[ 'idCategoriaPadre'=>$idCategoriaPadre];
$consulta='SELECT * FROM categorias WHERE  idCategoriaPadre=:idCategoriaPadre AND idCategoria>1';
  $subCategorias=consultar($data2, $consulta);

return ($subCategorias);

}




function getCategoriasProducto($idProducto){

	 $categoriasProducto=get('producto_categoria',$idProducto, 'idProducto');

$retorno=array();
foreach ($categoriasProducto as $key => $value) {

	 $categoria=getCategoria($value['idCategoria'])[0];
	 array_push($retorno,$categoria);
	 
}
	return($retorno);
}


function getCategoriasProductoIdMarca($idProducto, $idMarca){

     //$categoriasProducto=get('producto_categoria',$idProducto, 'idProducto');
$data=['idProducto'=>$idProducto, 'idMarca'=>$idMarca];
$consulta="SELECT * FROM producto_categoria pc INNER JOIN categorias cat ON pc.idCategoria=cat.idCategoria WHERE pc.idProducto=:idProducto AND cat.idMarca=:idMarca";
$categoriasProducto=consultar($data,$consulta);

$retorno=array();
foreach ($categoriasProducto as $key => $value) {

     $categoria=getCategoria($value['idCategoria'])[0];
     array_push($retorno,$categoria);
     
}
    return($retorno);
}



function agregarCategoriaProducto($idCategoria, $idProducto){

$data=["idCategoria"=>$idCategoria, "idProducto"=>$idProducto];

 $consulta=insertarOActualizar($data,'producto_categorias');


}

function insertaCategoria($nombre, $idMarca){

$data=["nombre"=>$nombre, "idMarca"=>$idMarca];

 $consulta=insertarOActualizar($data,'categorias');

return ($consulta);
}

function insertaSubCategoria($nombre, $idMarca, $idCategoriaPadre){

$data=["nombre"=>$nombre, "idMarca"=>$idMarca, "idCategoriaPadre"=>$idCategoriaPadre];

 $consulta=insertarOActualizar($data,'categorias');

return ($consulta);
}


function quitarCategoriaProducto($idCategoria, $idProducto){
	$data=["idCategoria"=>$idCategoria, "idProducto"=>$idProducto];

 

 $consulta = 'DELETE FROM producto_categorias WHERE idProducto=:idProducto AND idCategoria=:idCategoria';

  
  return  consultar($data, $consulta);

}


function vaciarCategorias(){
  $data=["www"=>1];

 

 $consulta = 'DELETE FROM categorias WHERE :www';

  
  return  consultar($data, $consulta);

}

function destacarCategoria($idCategoria){

$data=[ "destacar"=>1];

 $consulta=insertarOActualizar($data,$GLOBALS['nombreTabla'],"idCategoria",$idCategoria); //esto actualiza


}
function quitarDestacadoCategoria($idCategoria){

$data=[ "destacar"=> 0];

 $consulta=insertarOActualizar($data,$GLOBALS['nombreTabla'],"idCategoria",$idCategoria); //esto actualiza


}






          function updateFotoCategoria($foto, $idCategoria){

   
       $ds          = DIRECTORY_SEPARATOR;  //1
        $storeFolder = '../../categoria_foto';   //2
      

            if (!empty($foto)) {

                  

                $tempFile = $foto['file']['tmp_name'];          //3             

                  

                $targetPath = dirname( __FILE__ ) . $ds. $storeFolder . $ds;  //4



                 $filename=$idCategoria."".$foto['file']['name'];
               

                $targetFile =  $targetPath.$idCategoria."".".png";  //5
          
                move_uploaded_file($tempFile,$targetFile); //6

             //  $query_insert= mysqli_query($conection,"INSERT INTO img_servicio (idImg,  ruta) VALUES ('$idServicio','$targetFileBDD')");
//echo "REsu".$resultado;
               
}
        return 1;
        }








 ?>