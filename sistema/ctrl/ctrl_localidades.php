<?php 
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['idProvincia']) &&is_numeric($_POST['idProvincia'])) {
  require("../clases/sql.php");
  require("../clases/localidades.php");

$localidades=(getLocalidadesIdProvincia($_POST['idProvincia']));

$retorno="<option>Por favor seleccione una localidad...</option>";
foreach ($localidades as $key => $localidad) {
	$retorno=$retorno.'<option value="'.$localidad['idLocalidad'].'">'.$localidad['nombre']." (".$localidad['cp'].')</option> ';
}

   echo $retorno;

}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['idLocalidad'])  && is_numeric($_POST['idLocalidad'])) {
  require("../clases/sql.php");
  require("../clases/localidades.php");

$localidad=(getLocalidad($_POST['idLocalidad']));


   echo ($localidad[0]['cp']);

}
 ?>