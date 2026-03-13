<?php 

function getSucursales(){
	$marcas=get('puntos_de_venta');
	return ($marcas);
	}

	function getSucursal($idSucursal){
		$marcas=get('sucursales', $idSucursal, 'idSucursal');
		return ($marcas);

	}




 ?>
