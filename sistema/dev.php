<?php  include('includes.php');

echo "s**************************************tring";
 
?>

<div style="width: 50%;">

</div>	
<?php 

$productos=getProductos();
$idProducto=1;
$FALTANTES=getCategoriasFaltantes($idProducto, 3);
print_r($FALTANTES);
 ?>
	