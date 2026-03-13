<?php  include('./includes.php');



if (isset($_POST['leerExcel'])&& isset($_FILES)) {
	
	$dir_subida = './excel/subidas/';
$fichero_subido = $dir_subida . basename($_FILES['archivoExcel']['name']);


if (move_uploaded_file($_FILES['archivoExcel']['tmp_name'], $fichero_subido)) {
  

//print_r($marca);
$_SESSION['tmpExcel']=$fichero_subido;

$_SESSION['nroHoja']=  $_POST['nroHoja'];

alertarNew($_FILES['archivoExcel']['name'].' abierto correctamente','Redireccionando espere por favor...','success');
redireccionarLento('importaExcelP2');
exit();


} else {
   alertar("Error al subir el archivo","danger") ;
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
   <!--     <div class="row">
       
            

       
        </div>-->

<div class="card">
    <div class="progress">
  <div class="progress-bar progress-bar-green" role="progressbar" style="max-width: 25%;" aria-valuenow="1" aria-valuemin="0" aria-valuemax="4">1/4</div>
</div>
</div>
<div class="row">

              <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Importar Excel productos</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method="post" enctype="multipart/form-data">
                <div class="card-body">
            <div class="form-group">
                    <label for="exampleInputFile">Ingrese el excel a importar</label>
                    <div class="input-group">
                      <div class="custom-file">
                        <input type="file" class="custom-file-input" name="archivoExcel" accept=".xls" required>
                        <label class="custom-file-label" for="exampleInputFile">Elegir archivo</label>
                      </div>
                 
                    </div>
                  </div>
                  <div class="form-group">
                     <label>Por favor selecciona el nro de hoja dentro del excel que contiene la marca:</label>
                    <input type="number" class="form-control" name="nroHoja" placeholder="1" step="1" max="4" min="1" required>
                  </div>


         
                 
                </div>
                <!-- /.card-body -->

                <div class="card-footer">
                    <button class="btn btn-info" name="leerExcel"> Subir Archivo</button>
                </div>
              </form>
            </div>
</div>




        
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
 <?php  include('inc/footer.php');
?>