<?php
function nuevaVisita($ip){
	$data=['ip'=>$ip];
	insertarOActualizar($data, 'visitas');
}
?>