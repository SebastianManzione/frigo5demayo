<?php  include('includes.php');



if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['patente'])){

$idVehiculo=$_POST['idVehiculo'];
$data=['patente'=>$_POST['patente'], 'descripcion'=>$_POST['descripcion']];
insertarOActualizar($data, 'vehiculos', 'idVehiculo', $idVehiculo);
if(1){
  alertarNew("Actualizacion Correcta","Vehiculo actualizado correctamente", "success");

}

}

if (isset($_GET['idVehiculo'])) {
  $idVehiculo=$_GET['idVehiculo'];

}
  $vehiculo=get('vehiculos',$idVehiculo,'idVehiculo');
  if (count($vehiculo)!=1) {
    alertarNew('Error', 'Vehiculo no encontrado', 'danger');
    redireccionarLento('vehiculos');
    exit();
  }
 // print_r($usuario);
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
              <li class="breadcrumb-item active">Editar Vehiculo</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="" >
      <div class="container-fluid">
        <!-- Small boxes (Stat box) -->
    
      
       <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Editar Vehiculo <?=$vehiculo[0]['patente']?></h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <div class="card-body">
                <form method="post" id="formu1">
                    <input type="hidden" name="idVehiculo" value="<?=$idVehiculo?>">
                <div class="card-body">
                  <div class="form-group">
                    <label for="exampleInputEmail1">Patente</label>
                    <input type="text" class="form-control"  placeholder="patente" name="patente" value="<?=$vehiculo[0]['patente']?>">
                  </div>
                  <div class="form-group">
                    <label for="exampleInputEmail1">Descripcion</label>
                    <input type="text" class="form-control"  placeholder="Descripcion" name="descripcion" value="<?=$vehiculo[0]['descripcion']?>">
                  </div>   
         

              
                
                </div>
                <!-- /.card-body -->



                <div class="card-footer">
                  <a class="btn btn-warning" href="vehiculos"><i class="fas fa-arrow-alt-circle-left"></i> Volver</a> 
                  <a onclick="valida()" class="btn btn-primary"><i class="fas fa-save"></i> Guardar</a>
                  <a class="btn btn-info" href="vehiculo_stock?idVehiculo=<?=$idVehiculo?>"><i class="fas fa-people-carry"></i> Stock</a>
                </div>
              </form>
              </div>
              
            </div>
         
     
          <!-- ./col -->
        
        <!-- /.row -->
        <!-- Main row -->
       
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
 <?php  include('inc/footer.php');
?>

    <script type="text/javascript">
   
      function valida(){


     if(1){
$('form#formu1').submit();
    }
 

}
    </script>