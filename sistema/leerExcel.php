<?php  include('includes.php');
require 'excel/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;

$reader = new \PhpOffice\PhpSpreadsheet\Reader\Xls();
$reader->setReadDataOnly(true);



if (isset($_POST['leerExcel'])&& isset($_FILES)) {
	
	$dir_subida = './excel/subidas/';
$fichero_subido = $dir_subida . basename($_FILES['archivoExcel']['name']);


if (move_uploaded_file($_FILES['archivoExcel']['tmp_name'], $fichero_subido)) {
  
$documento = $reader->load( $dir_subida . basename($_FILES['archivoExcel']['name']));
$hojaActual = $documento ->getSheet(0)->toArray();


$idMarca=2;
echo "ANALIZANDO: ".$fichero_subido;


} else {
    echo "Error al subir el archivo consulte al programador\n";
}



}
	$categoriasFaltantes=array();
	$categoriasFaltantesSub=array();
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
         <form method="post" enctype="multipart/form-data">
    <div class="col">

	<div class="form-group">
		<a href="#faltantes">Ir a faltantes</a>
		<select name="idMarca">
		<?php foreach (getMarcas() as $key => $marca): ?>
			<option value="<?=$marca['idMarca']?>"> <?=$marca['nombre']?> </option>
		<?php endforeach ?>

			
		</select>
	</div>


    </div>
<div class="col">
	<input type="file" name="archivoExcel" accept=".xls" >
	<button class="btn btn-info" name="leerExcel"> subir</button>

</div>
</form>	
<div class="col-12">
	




<table class="table-sm table-bordered table-inverse table-hover">

		
	
<?php
$i=0; //i limitadora
$limite=0;
foreach ($hojaActual as $key => $fila) {

if ($key==1) {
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
} else if ($key>2){
	
//$fila[0]; // columna orden
//$fila[1]; // marca
//$fila[2]; // familia
//$fila[3]; // sub familia
//$fila[0]; // columna orden
//$fila[0]; // columna orden
//$fila[0]; // columna orden

	?>



			<?php 
// tema categoria padre		
	$errCategoria="bg-danger";
	$categoriaTmp=getCategoriaByText($fila[2]);
	if (count($categoriaTmp)==1) {
		$categoriaTmp[0]['idCategoria'];	
		$errCategoria="bg-success";
	
	} else{

		if (!in_array($fila[2], $categoriasFaltantes)) {
  array_push($categoriasFaltantes, $fila[2]);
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



/*
$idCategoria=1;

	$data3=['nombre'=>$fila[2]];			
$consul3=consultar($data3,'SELECT * FROM categorias WHERE nombre = :nombre AND idCategoriaPadre>0'); //consultamos el id categoria
$idCategoriaPadre=1;
if (count($consul3)>0) {
	$idCategoriaPadre=$consul3[0]['idCategoria'];
}



			$data=["orden"=>$fila[0],"idCategoria"=>$idCategoria,"idCategoriaPadre"=>$idCategoriaPadre, "codProd"=>$fila[3], "codSubProd"=>$fila[4],  "nombre"=>$fila[5], "detalle"=>$fila[6],  "cb"=>$fila[7], "precio"=>$fila[13],"idMarca"=>$idMarca ];


	$consulta=insertarOActualizar($data,'productos'); //esto inserta
	*/

/*if (count($consul2)>0) {
	if ($fila[1]==$consul2[0]['nombre']) {
						$errCategoria="bg-success";
				}
}			
			
				


*/	
/*if (count($consul3)>0) {
		if ($fila[2]==$consul3[0]['nombre']) {
					$errCategoriaSub="bg-success";
				}
}





<tr>
<td><?=$fila[0] //orden ?></td>
<td > <?=$fila[1] //marca?> </td>
<td class="<?=$errCategoria;?>"> <?=$fila[2] //categoria?>  </td>
<td class="<?=$errCategoriaSub;?>"><?=$fila[3] //subcategoria?></td> 
<td><?=$fila[4]?></td>
<td><?=$fila[5]?></td>
<td><?=$fila[6]?></td>
<td><?=$fila[7]?></td>
<td><?=$fila[8]?></td>
<td><?=$fila[9]?></td>
<td><?=$fila[10]?></td>
<td><?=$fila[11]?></td>
<td><?=$fila[12]?></td>
<td><?=$fila[13]?></td></tr>
		*/		
			
				
				?>

			
		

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


 ?>
</tbody>
</table>

</div>
<div class="col-12">
	
<div class="card" id="faltantes">
	Faltan las siguientes categorias:
		<ul class="list-group list-group-horizontal-xl">
<?php foreach ($categoriasFaltantes as $key => $value): ?>

  <li class="list-group-item"><?=$value?></li>
<?php endforeach ?>
</ul>
</div>


<div class="card" id="faltantesSub">
	Faltan las siguientes subCategorias:
		<ul class="list-group list-group-horizontal-xl">
<?php foreach ($categoriasFaltantesSub as $key => $value): ?>

  <li class="list-group-item"><?=$value?></li>
<?php endforeach ?>
</ul>
</div>

</div>




       </div>
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
 <?php  include('inc/footer.php');
?>