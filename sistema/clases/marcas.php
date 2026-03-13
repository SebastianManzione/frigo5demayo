<?php 

function getMarcas(){
	$marcas=get('marcas');
	return ($marcas);
	}

	function getMarca($idMarca){
		$marcas=get('marcas', $idMarca, 'idMarca');
		return ($marcas);

	}	

function getMarcaByName($nombre){
	$nombre=$nombre;
$data=['nombre'=>$nombre]; 
$marcas=consultar($data,'SELECT * FROM marcas WHERE nombre LIKE :nombre');
return($marcas);
}



function getBannersMarca($idMarca){

	$marcas=consultarNoData("SELECT * FROM marca_banners WHERE idMarca=$idMarca AND activo = 1 ORDER BY orden");

		return ($marcas);

	}
function getAllBannersMarca($idMarca){

	$marcas=consultarNoData("SELECT * FROM marca_banners WHERE idMarca=$idMarca ORDER BY orden");

		return ($marcas);

	}


 ?>
