<?php  include('includes.php');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['patente'])){
  $patente = strtoupper(trim($_POST['patente']));
  $descripcion = trim($_POST['descripcion']);

  if ($patente === '') {
    alertarNew('Error','La patente es obligatoria','error');
  } else {
    // Evitar duplicados por patente
    $dup = consultar(['patente'=>$patente], 'SELECT idVehiculo FROM vehiculos WHERE patente = :patente');
    if (!empty($dup)) {
      alertarNew('Atención','Ya existe un vehículo con esa patente','warning');
    } else {
      $data=['patente'=>$patente , 'descripcion'=>$descripcion ];
      $idVehiculo=insertarOActualizar($data, 'vehiculos');
      if($idVehiculo){
        alertarNew('Vehículo guardado', 'Vehículo guardado correctamente', 'success');
        redireccionarLento('vehiculo?idVehiculo='.$idVehiculo);
        exit();
      } else {
        alertarNew('Error','No se pudo guardar el vehículo','error');
      }
    }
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
            <h1 class="m-0"><i class="fas fa-truck"></i> Nuevo Vehículo</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Inicio</a></li>
              <li class="breadcrumb-item active">Nuevo Vehiculo</li>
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
        <div class="row">
      
       <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Nuevo Vehículo</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method="post" id="formu1">
                <div class="card-body">
                  <div class="form-group">
                    <label for="exampleInputEmail1">Patente</label>
                    <input type="text" class="form-control"  placeholder="Patente" name="patente" required style="text-transform:uppercase">
                  </div>
                  <div class="form-group">
                    <label for="exampleInputEmail1">Descripción</label>
                    <input type="text" class="form-control"  placeholder="Descripción" name="descripcion" >
                  </div>   
         

       


                </div>
                <!-- /.card-body -->



                <div class="card-footer">
                  <a class="btn btn-warning" href="vehiculos"><i class="fas fa-arrow-alt-circle-left"></i> Volver</a> 
                  <button  class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button>
                </div>
              </form>
            </div>
         
     
          <!-- ./col -->
        </div>
        <!-- /.row -->
        <!-- Main row -->
       
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
 <?php  include('inc/footer.php');
?>

 