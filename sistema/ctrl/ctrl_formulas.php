<?php 
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  require("../clases/formulas.php");
	
$resu=borraFormulaIdProducto($_POST["idProductoFormula"]);
echo $resu;

}
 ?>