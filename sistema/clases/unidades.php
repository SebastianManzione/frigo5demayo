<?php 




function getUnidades(){

	$marcas=consultarNoData("SELECT * FROM unidades");

		return ($marcas);

	}

function getUnidad($idUnidad){
	return (get('unidades',$idUnidad, 'idUnidad'));
}

 ?>
