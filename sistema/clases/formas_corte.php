<?php 




function getTipoFraccionamiento(){

	$marcas=consultarNoData("SELECT * FROM fraccionamiento");

		return ($marcas);

	}

function getFraccionamiento($idFraccionamiento){
	return (get('fraccionamiento',$idFraccionamiento, 'idFraccionamiento'));
}

 ?>
