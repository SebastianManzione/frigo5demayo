
<?php  include('includes.php');
require 'excel/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$reader = new \PhpOffice\PhpSpreadsheet\Reader\Xlsx();
$reader->setReadDataOnly(true);
$documento = $reader->load("cp.xlsx");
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
} else if ($key<10000){
	?>



			<?php foreach ($fila as $nroFila => $valFila) {
				$entra="";
		
				?><tr>
<td><?=$fila[0].$entra ?></td>
<td><?=$fila[1]?></td>
<td><?=$fila[2]?></td>
</tr>

				<?php
			}

					if ($fila[1]==='Capital Federal') {
					$cp=$fila[0];
					$idProvincia=1;
					$nombre=$fila[2];
			$data=['idProvincia'=>$idProvincia, 'nombre'=>$nombre, 'cp'=>$cp];

			
		insertarOActualizar($data, 'localidad');

				} ?>
		

	<?php
}
}


 ?>
</tbody>
</table>

 <?php  include('inc/footer.php');
?>