<?php  include('includes.php');
require 'excel/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;

$reader = new \PhpOffice\PhpSpreadsheet\Reader\Xls();
$reader->setReadDataOnly(true);


if (isset($_SESSION['tmpExcel'])) {
	$idMarca=$_SESSION['tmpMarca'];
	$documento = $reader->load( $_SESSION['tmpExcel']);
$hojaActual = $documento ->getSheet($_SESSION['nroHoja']-1)->toArray();

	$categoriasFaltantes=array();
	$categoriasFaltantesSub=array();
}
else{
	alertar('Primero debe cargar el excel en la parte 1', 'warning');
	redireccionarLento('importaExcelP1');
	exit();
}

if (isset($_POST['actualizarProductos'])) {

	$resul=insertaProductosDesdeExcel($hojaActual,$idMarca);

	//alertar('algo paso','success');
	alertarNew('Importacion Exitosa', 'Actualizados: '.count($resul['actualizados']).'<br>Agregados: '.count($resul['agregados']).'<br>Ignorados: '.count($resul['ignorados']), 'success');
	redireccionarLento('index');

	exit();
}
?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><?=$config['nombre_empresa']?></h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Inicio</a></li>
              <li class="breadcrumb-item active">Importar excel</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->



    <!-- Main content -->
    <section class="content" >
      <div class="container-fluid">
        <!-- Small boxes (Stat box) -->
     
        <!-- /.row -->
        <!-- Main row -->
       <div class="row">  
	
<div class="col-12">
	<div class="card">
    <div class="progress">
  <div class="progress-bar progress-bar-green" role="progressbar" style="max-width: 90%;" aria-valuenow="4" aria-valuemin="0" aria-valuemax="4">4/4</div>
</div>
</div>
<div class="card">
	<table>
			<th></th>
	<?php if (isset($resul)) {
if (count($resul['agregados'])) {
	foreach ($resul['agregados'] as $key => $value) {
		

	?>
<tr>
	<td><?php print_r($value); ?></td>

</tr>


	<?php

	}

}

?>

</table>

<?php
if (count($resul['ignorados'])) {


}
		foreach ($resul['ignorados'] as $key => $value) {
		

	?>
<tr>
	<td><?php print_r($value); ?></td>

</tr>


	<?php

	}
	} ?>
</div>
<div class="card">
	
	<form method="post">
		<button class="btn btn-success" id="btnOk" name="actualizarProductos" disabled>Actualizar/Agregar productos</button>
	</form>





<table class="table-sm table-bordered table-inverse table-hover" id="example1">

		



	
<?php
$i=0; //i limitadora
$limite=0;
foreach ($hojaActual as $key => $fila) {
	
if ($key==1) {
?>
Colores: 
amarillo existente y se actualiza<br>
rojo inexistente y se creara!
	<thead>
		<tr>
			
		
<th>Orden</th>
<th>Marca</th>
<th>Categoria</th>
<th>SubCategoria</th>
<th>?????</th>
<th>Producto</th>
<th>Detalle</th>
<th>CodProd</th>
<th>CodSubProd</th>
<th>Codigo de barras</th>
<th>Destacado</th>
<th>$ may</th>
<th>$ min</th>
<th>u$d may</th>
<th>u$d min</th>
<th>bulto</th>


				
		</tr>
	</thead>
	<tbody>


<?php
} else if ($key>2){
	


	?>



			<?php 
$existente='Inexistente';
//tema producto
$mostrar=0;
$codProd=$fila[7];
$codSubProd=$fila[8];
$producto=getProductoByCodProdAndCodSubProdAndidMarca($codProd, $codSubProd, $idMarca);
	$errTr="bg-danger";
if (count($producto)==1) {


	$existente='Existente';
$errTr="bg-warning";
//echo "<br>";
}
			//fin tema producto



// tema categoria padre		
	$errCategoria="bg-danger";
	$categoriaTmp=getCategoriaByTextAndMarca($fila[2], $idMarca);
	$mostrarCategoria="";
	if (count($categoriaTmp)==1) {
		$categoriaTmp[0]['idCategoria'];	
		$errCategoria="bg-success";
	$mostrarCategoria=$categoriaTmp[0]['nombre'];
 $idCategoriaPadre=$categoriaTmp[0]['idCategoria'];
	} 


// fin tema categoria padre

//categoria sub
$errCategoriaSub="bg-danger";
		$mostrarCategoriaSub="";
$categoriaTmp=getCategoriaSubByTextAndMarcaAndIdCategoriaPadre($fila[3], $idMarca, $idCategoriaPadre);
	if (count($categoriaTmp)==1) {
		$categoriaTmp[0]['idCategoria'];	
		$errCategoriaSub="bg-success";
		$mostrarCategoriaSub=$categoriaTmp[0]['nombre'].$categoriaTmp[0]['idCategoria'];
	} 


if (!empty($fila[7]) && is_numeric($fila[7])) {
	$mostrar=true;
}

 // fin categoria sub	
if ($mostrar) {
	


?>
<tr class="<?=$errTr;?>">
<td><?= $existente; ?> <?=$fila[0] //orden ?></td>
<td class="<?=$errMarca;?>"> <?=$fila[1] //marca?> </td>
<td class="<?=$errCategoria;?>"> En excel <?=$fila[2]?> en bdd:<?=$mostrarCategoria //categoria?>  </td>
<td class="<?=$errCategoriaSub;?>">En excel <?=$fila[3]?> en bdd: <?=$mostrarCategoriaSub //subcategoria?></td> 
<td ><?=$fila[4]?></td>
<td><?=$fila[5]?></td>
<td><?=$fila[6]?></td>
<td><?=$fila[7]?></td>
<td><?=$fila[8]?></td>
<td><?=$fila[9]?></td>
<td><?=$fila[10]?></td>
<td><?=$fila[11]?></td>
<td><?=$fila[12]?></td>
<td><?=$fila[14]?></td>
<td><?=$fila[15]?></td>
<td><?=$fila[17]?></td>
</tr>	
<?php
			
}			
}


$i++;
$if=$i>$limite;
if ($limite==0) {
	$if= 0;
}

if ($if) {
	break;
}

}

 ?>

</tbody>
</table>

</div>

</div>





       </div>
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
 <?php  include('inc/footer.php');
?><script>
  $(function () {
   
   
  });

  $( document ).ready(function() {
     
    console.log( "ready!" );
     $("#example1").DataTable();
     $("#btnOk").prop('disabled', false);
});


</script>