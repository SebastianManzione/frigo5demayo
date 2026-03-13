<?php 



$archivo = $_FILES['file'];
$tmplocation= $archivo['tmp_name'];
$name= $archivos['name'];

if ($tmplocation) {
	die('no se ha seleccionado ningun archivo');
}
	if (move_uploaded_file($tmplocation, 'uploads/$name')) {
	echo "archivo guardado ok";
	}else {
		echo "error al guardar";
	}


 ?>