<?php 

function getIconos(){
	$iconos=get('iconos');
	return ($iconos);
}

function getIcono($nombre){
	$icono=get('iconos', $nombre, 'nombre');
	if ($icono !== NULL && is_array($icono) && count($icono) > 0 && isset($icono[0]['icono'])) {
		return $icono[0]['icono'];
	}
	// Mapas por defecto para claves comunes si no están en BD
	$defaults = [
		'basura' => '<i class="fas fa-trash-alt"></i>',
		'volver' => '<i class="fas fa-arrow-left"></i>',
		'flechaDerecha' => '<i class="fas fa-arrow-right"></i>',
		'foto' => '<i class="fas fa-camera"></i>',
		'producto' => '<i class="fas fa-box"></i>',
		'pieza' => '<i class="fas fa-cut"></i>',
		'lista' => '<i class="fas fa-list-ul"></i>',
		'moneda' => '<i class="fas fa-coins"></i>',
		'carrito' => '<i class="fas fa-shopping-cart"></i>',
		'peso' => '<i class="fas fa-balance-scale"></i>',
		'caja' => '<i class="fas fa-box-open"></i>',
	];
	if (isset($defaults[$nombre])){
		return $defaults[$nombre];
	}
	// Retornar un ícono genérico si no existe
	return '<i class="fas fa-question-circle"></i>';
}



 ?>
