<?php  include('includes.php');
require 'excel/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;

$reader = new \PhpOffice\PhpSpreadsheet\Reader\Xls();
$reader->setReadDataOnly(true);


if (isset($_SESSION['tmpExcel'])) {
	//$idMarca=$_SESSION['tmpMarca'];
	$documento = $reader->load( $_SESSION['tmpExcel']);
$hojaActual = $documento ->getSheet($_SESSION['nroHoja']-1)->toArray();

	$categoriasFaltantes=array();
	$categoriasFaltantesSub=array();
} else{
	alertar('Primero debe cargar el excel en la parte 1', 'warning');
	redireccionarLento('importaExcelP1');
	exit();
}

if (isset($_POST['agregarCategorias'])) {
alertar('agregando categorias faltantes <br> espere por favor...', 'success');

foreach ($_SESSION['categoriasFaltantes'] as $key => $value) {
	$resul=insertaCategoria($value, $idMarca);


}

alertarNew('Importar Categorias','Categorias Agregadas correctamente<br>Redireccionando...', 'success');
redireccionarLento('importaExcelP3');
exit();




}

?>


<?php
$i=0; //i limitadora
$limite=0;
foreach ($hojaActual as $key => $fila) {

if ($key==1) {

} else if ($key>2){ //arrancamos de fila 3

	if ($key==3) {
		$marcaTmp=getMarcaByName($fila[1]);
	
	
			if (count($marcaTmp)==1) { // $marcaTmp[0]['idMarca']==$fila[1]
				$errMarca="bg-success";
alertarNew('Deteccion de marca ','Marca detectada en la hoja:<br>'.$marcaTmp[0]['nombre'],'success');
$_SESSION['tmpMarca']=$marcaTmp[0]['idMarca'];
$idMarca=$marcaTmp[0]['idMarca'];
			}else{
				alertarNew('Error!!!',' La Marca '.$fila[1].' no existe!!!', "error");
				redireccionarLento('importaExcelP1');
				exit();
			}

}

//tema marca

			

	





// tema categoria padre		
	$errCategoria="bg-danger";
	$categoriaTmp=getCategoriaByTextAndMarca($fila[2], $idMarca);
	
	if (count($categoriaTmp)==1) {
		$categoriaTmp[0]['idCategoria'];	
		$errCategoria="bg-success";
	
	} else{
	//print_r($categoriaTmp);
		if (!in_array($fila[2], $categoriasFaltantes)) {
			if (!empty($fila[2])) {
			  array_push($categoriasFaltantes, $fila[2]);
			}

		} 
		
	}


// fin tema categoria padre


//categoria sub
$errCategoriaSub="bg-danger";
$categoriaTmp=getCategoriaSubByTextAndMarca($fila[3], $idMarca);
	if (count($categoriaTmp)==1) {
		$categoriaTmp[0]['idCategoria'];	
		$errCategoriaSub="bg-success";
	
	} else{

		if (!in_array($fila[3], $categoriasFaltantesSub)) {
  array_push($categoriasFaltantesSub, $fila[3]);
		} 
		
	}
 // fin categoria sub	

$_SESSION['categoriasFaltantes']=$categoriasFaltantes;
$_SESSION['categoriasFaltantesSub']=$categoriasFaltantesSub;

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
//print_r($categoriasFaltantesSub);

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
              <li class="breadcrumb-item active">Importar Excel</li>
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
           <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Importar Excel</h3>
              </div>

              <!-- /.card-header -->
              <!-- form start -->
              <form method="post">

<div class="card-body">
	 <div class="progress">
  <div class="progress-bar progress-bar-green" role="progressbar" style="max-width: 50%;" aria-valuenow="2" aria-valuemin="0" aria-valuemax="4">2/4</div>
</div>
</div>
 

                <div class="card-body">
          


	
<?php if (count($categoriasFaltantes)>0): ?>
	
<div class="card" id="faltantes">
	<div class="card-header">
            <h3 class="card-title">
              <i class="fas fa-tag"></i>
              Faltan las siguientes categorias en la marca:
            </h3>
          </div>

	
<div class="card-body">
	<div class="col-12">
				<ul class="list-group list-group-horizontal-sm">
<?php foreach ($categoriasFaltantes as $key => $value):

$embellecedor='list-group-item-primary';
if ($key % 2 == 0) {
	$embellecedor='list-group-item-danger';
}



 ?>

  <li class="badge  <?=$embellecedor?>"><?=$value?></li>
<?php endforeach;
// print_r($categoriasFaltantes); ?>
</ul>

	</div>



</div>
		<b class="alert alert-warning alert-dismissible">Seran agregadas al continuar</b>
</div>


<?php endif ?>




                </div>
                <!-- /.card-body -->

                <div class="card-footer">

	<button class="btn btn-success" name="agregarCategorias">Agregar categorias & continuar <i class="fas fa-arrow-right"></i></button>


                </div>
              </form>
            </div>











       <div class="row">  




	


<div class="col-12">







</div>




       </div>
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
 <?php  include('inc/footer.php');
?>