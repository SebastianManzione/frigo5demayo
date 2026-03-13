<?php  include('includes.php');
require 'excel/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;

$reader = new \PhpOffice\PhpSpreadsheet\Reader\Xls();
$reader->setReadDataOnly(true);


if (isset($_SESSION['tmpExcel'])) {
	$idMarca=$_SESSION['tmpMarca'];
	$documento = $reader->load( $_SESSION['tmpExcel']);
$hojaActual = $documento ->getSheet(0)->toArray();

	$categoriasFaltantes=array();
	$categoriasFaltantesSub=array();
}
else{
	alertar('Primero debe cargar el excel en la parte 1', 'warning');
	redireccionarLento('importaExcelP1');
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
              <li class="breadcrumb-item active">Home</li>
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
	


       <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Actualizacion de productos</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
            

	 <div class="progress">
  <div class="progress-bar progress-bar-green" role="progressbar" style="max-width: 75%;" aria-valuenow="2" aria-valuemin="0" aria-valuemax="4">3/4</div>
</div>





            </div>









<table class="table-sm table-bordered table-striped" id="example1">

		


	
<?php
$i=0; //i limitadora
$limite=0;
foreach ($hojaActual as $key => $fila) {

if ($key==1) {
?>

	<thead>
		
			<?php 
		/*foreach ($fila as $key2 => $columna) {*/
			?>	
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


			<?php
			// } ?>
			
	
	</thead>
	<tbody>


<?php
} else if ($key>2){
	


	?>



			<?php 

//tema producto

$codProd=$fila[7];
$codSubProd=$fila[8];
$producto=getProductoByCodProdAndCodSubProd($codProd, $codSubProd);
	$errTr="bg-danger";
if (count($producto)>1) {
//print_r($producto);
$errTr="bg-success";
//echo "<br>";
}
			//fin tema producto


//tema marca
			$errMarca="bg-danger";
			$marcaTmp=getMarcaByName($fila[1]);

			if (count($marcaTmp)==1) {
				$errMarca="bg-success";
			}

// tema categoria padre		
	$errCategoria="bg-danger";
	$categoriaTmp=getCategoriaByTextAndMarca($fila[2], $idMarca);
	if (count($categoriaTmp)==1) {
		$categoriaTmp[0]['idCategoria'];	
		$errCategoria="bg-success";
	

$categoriaSubTmp=getCategoriaByTextAndMarca($fila[3], $idMarca);
$subCategoriasInsertadas=0;
if (count($categoriaSubTmp) == 1) {
		$categoriaSubTmp[0]['idCategoria'];	
	
	
	}
	else{
		if(empty($fila[3])){
			$fila[3]=$categoriaTmp[0]['nombre'];
		}
		insertaSubCategoria($fila[3], $idMarca, $categoriaTmp[0]['idCategoria']);
$subCategoriasInsertadas++;
	}

	} 


// fin tema categoria padre

//categoria sub
$errCategoriaSub="bg-danger";
$categoriaTmp=getCategoriaByTextAndMarca($fila[3], $idMarca);
	if (count($categoriaTmp)==1) {
		$categoriaTmp[0]['idCategoria'];	
		$errCategoriaSub="bg-success";
	
	} else{

		if (!in_array($fila[3], $categoriasFaltantesSub)) {
  array_push($categoriasFaltantesSub, $fila[3]);
		} 
		
	}




 // fin categoria sub	


?>
<tr class="<?=$errTr?>">
<td><?=$fila[0] //orden ?></td>
<td class="<?=$errMarca;?>"> <?=$fila[1] //marca?> </td>
<td class="<?=$errCategoria;?>"> <?=$fila[2] //categoria?>  </td>
<td class="<?=$errCategoriaSub;?>"><?=$fila[3] //subcategoria?></td> 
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
</tr>	
<?php
			
			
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

alertar("Sub Categorias Insertadas ".$subCategoriasInsertadas.'<br> redireccionando...','success');
//redireccionarLento('importaExcelP4');
 ?>
</tbody>
</table>
</div>





       </div>
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
 <?php  include('inc/footer.php');
?>

<script>
  $(function () {
    $("#example1").DataTable();
    $('#example2').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": false,
      "ordering": true,
      "info": true,
      "autoWidth": false,
    });
  });
</script>