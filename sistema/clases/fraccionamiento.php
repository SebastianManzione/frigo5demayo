<?php 




function getTipoFraccionamiento(){

	$marcas=consultarNoData("SELECT * FROM fraccionamiento");

		return ($marcas);

	}

function getFraccionamiento($idFraccionamiento){
	return (get('fraccionamiento',$idFraccionamiento, 'idFraccionamiento'));
}


function getFraccionamientoProducto($idProducto){

$sql="SELECT * FROM producto_fraccionamiento pf
INNER JOIN fraccionamiento ff ON pf.idFraccionamiento=ff.idFraccionamiento  WHERE pf.idProducto =:idProducto ";
$data=["idProducto"=>$idProducto];
$resul=consultar($data,$sql);
return $resul;
//return (get('producto_fraccionamiento',$idProducto, 'idProducto'));




}

function getFraccionamientosFaltantes($idProducto){



	  $data=["idProducto"=>$idProducto];

 $consulta = "SELECT * FROM fraccionamiento fr WHERE NOT EXISTS ( SELECT * FROM producto_fraccionamiento pf WHERE fr.idFraccionamiento=pf.idFraccionamiento AND pf.idProducto=:idProducto)";

  
  return  consultar($data, $consulta);

}

 ?>
