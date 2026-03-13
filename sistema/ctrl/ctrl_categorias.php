<?php 

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['idCategoria']) &&is_numeric($_POST['idCategoria'])) {
  require("../clases/sql.php");


  require("../clases/categorias.php");


$retorno="";
foreach (getSubCategorias($_POST['idCategoria']) as $key => $categoria) {
  $retorno=$retorno.'<option value="'.$categoria['idCategoria'].'">'.$categoria['nombre'].'</option> ';
}

   echo $retorno;

}



 ?>