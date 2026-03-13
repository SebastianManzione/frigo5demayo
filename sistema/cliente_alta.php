<?php  include('includes.php');



if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['nombre'])){


$data=['nombre'=>$_POST['nombre'] ];
$idCliente=insertarOActualizar($data, 'clientes');
if($idCliente){
  alertar("Cliente Guardado correctamente", "success");
  redireccionarLento('cliente?idCliente='.$idCliente);
  exit();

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
              <li class="breadcrumb-item active">Nuevo Cliente</li>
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
                <h3 class="card-title">Nuevo Cliente</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method="post" id="formu1">
                <div class="card-body">
                  <div class="form-group">
                    <label for="exampleInputEmail1">Nombre</label>
                    <input type="text" class="form-control"  placeholder="nombre" name="nombre" >
                  </div>
               
                   
                

       


                </div>
                <!-- /.card-body -->



                <div class="card-footer">
                  <a class="btn btn-warning" href="Clientes"><i class="fas fa-arrow-alt-circle-left"></i> Volver</a> 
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

 