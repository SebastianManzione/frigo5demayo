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
} else{
	alertar('Primero debe cargar el excel en la parte 1', 'warning');
	redireccionarLento('importaExcelP1');
	exit();
}

if (isset($_POST['agregarCategorias'])) {


foreach ($_SESSION['categoriasFaltantes'] as $key => $value) {
	$resul=insertaCategoria($value, $idMarca);


}
alertarNew('Importacion de Sub Categorias','Sub Categorias importadas correctamente','success');
redireccionarLento('importaExcelP4');
unset($_SESSION['categoriasFaltantes']);
	exit();




}

?>


<?php
$i=0; //i limitadora
$limite=0;
foreach ($hojaActual as $key => $fila) {

if ($key==1) {

} else if ($key>2){ //arrancamos de fila 3
//tema marca
			$errMarca="bg-danger";
			$marcaTmp=getMarcaByName($fila[1]);

		

// tema categoria padre		
	$errCategoria="bg-danger";
	$categoriaTmp=getCategoriaByTextAndMarca($fila[2], $idMarca);
  //print_r($categoriaTmp);
	if (count($categoriaTmp)==1) {
    $idCategoriaPadre=$categoriaTmp[0]['idCategoria'];
		$categoriaTmp[0]['idCategoria'];	
		$errCategoria="bg-success";
	$categoriaSubTmp=getCategoriaSubByTextAndMarcaAndIdCategoriaPadre($fila[3], $idMarca, $idCategoriaPadre);
	//print_r($categoriaSubTmp);
	if (!in_array($fila[3], $categoriasFaltantesSub) && empty($categoriaSubTmp) && !empty($fila[3])) {
  insertaSubCategoria($fila[3], $idMarca, $categoriaTmp[0]['idCategoria']);
    array_push($categoriasFaltantesSub, $fila[3]);
		}




	} 


// fin tema categoria padre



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
              <form method="post" >

<div class="card-body">
	 <div class="progress">
  <div class="progress-bar progress-bar-green" role="progressbar" style="max-width: 75%;" aria-valuenow="3" aria-valuemin="0" aria-valuemax="4">3/4</div>
</div>
</div>
 

                <div class="card-body">
          





<?php 
if (count($categoriasFaltantesSub) > 0) {
?>

<div class="card" id="faltantesSub">
		<div class="card-header">
            <h3 class="card-title">
              <i class="fas fa-tag"></i>
             Faltan las siguientes Sub Categorias:
            </h3>
          </div>
	
<div class="card-body">

		
<?php
foreach ($categoriasFaltantesSub as $key => $value):
$embellecedor='list-group-item-danger';
if ($key % 2 == 0) {

$embellecedor='list-group-item-primary';
}

 ?>

  <li class="badge <?=$embellecedor?>"><?=$value?></li>
<?php endforeach 
?>





</div>
		<b class="alert alert-warning alert-dismissible">Seran agregadas al realizar la importacion de los productos</b>
</div>
<?php
}
?>



                </div>
                <!-- /.card-body -->

                <div class="card-footer">

	<button class="btn btn-success" name="agregarCategorias">Agregar Sub Categorias & continuar <i class="fas fa-arrow-right"></i></button>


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