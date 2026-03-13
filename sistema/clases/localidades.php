<?php 


function getLocalidades(){
	return (get('localidad'));
}

function getLocalidadesIdProvincia($idProvincia){
	return (get('localidad',$idProvincia,'idProvincia'));
}
function getLocalidad($idLocalidad){
	return (get('localidad',$idLocalidad,'idLocalidad'));
}
function getProvincia($idProvincia){
	return (get('provincia',$idProvincia,'idProvincia'));
}

function getProvincias(){

$datos=consultarNoData("SELECT * FROM provincia ");
return ($datos);

}


 ?>