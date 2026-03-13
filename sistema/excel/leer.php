<?php 

require 'vendor/autoload.php';
require '../clases/sql.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
$reader->setReadDataOnly(true);
$documento = $reader->load("promedio.xlsx");
$hojaActual = $documento ->getSheet(0)->toArray();

?>

<table class="table table-bordered table-inverse table-hover">

		
	
<?php

foreach ($hojaActual as $key => $fila) {
	//print_r($value);// code...
	
if ($key==0) {
?>

	<thead>
		<tr>
			<?php foreach ($fila as $key2 => $columna) {
				
			?>	

<th><?=$columna?></th>
			<?php
			} ?>
			
		</tr>
	</thead>
	<tbody>

<?php
} else{

	if ($key>2){

		if (strlen($fila[0])>1) {
$data=['nombre'=>$fila[0], 'kg'=>$fila[1], 'precioMinorista'=>$fila[2], 'precioMayorista'=>$fila[4]];
$consulta="INSERT INTO cortes (nombre, kg, precioMinorista, precioMayorista)VALUES (:nombre, :kg, :precioMinorista, :precioMayorista)";
	$resul=consultar($data,$consulta);
echo "fila: ".$fila[0]." ".$fila[1];
echo "<br>";
		}
		?>
		
				<tr>
<td><?php ?></td>

</tr>
		<?php
	}
	?>





	<?php
}
}


 ?>
</tbody>
</table>