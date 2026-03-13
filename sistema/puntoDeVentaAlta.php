<?php  include('includes.php');



if (isset($_POST['altaPuntoVenta'])){


$nombre=$_POST['nombre'];
$data=['nombre'=>$_POST['nombre'],'direccion'=>$_POST['direccion'],'lat'=>$_POST['lat'],'lng'=>$_POST['lng'],'info'=>$_POST['info']];

$resu1=insertarOActualizar($data, 'puntos_de_venta');



if($resu1){
  alertar("Punto de venta guardado correctamente con el nro: ".$resu1, "success");
  redireccionarLento('puntosDeVenta');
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
        <div class="row">
      
       <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Alta de punto de venta</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method="post" class="dropzone">
                <div class="card-body">
                  <div class="form-group">
                    <label for="exampleInputEmail1">Nombre</label>
                    <input type="text" class="form-control"  placeholder="Nombre" name="nombre">
                  </div>   <div class="form-group">
                    <label for="exampleInputEmail1">Direccion</label>
                    <input type="text" class="form-control"  placeholder="Direccion" name="direccion">
                  </div>   <div class="form-group">
                    <label for="exampleInputEmail1">lat</label>
                    <input type="text"  class="form-control"  placeholder="lat" name="lat">
                  </div>  <div class="form-group">
                    <label for="exampleInputEmail1">lng</label>
                    <input type="text"   class="form-control"  placeholder="lng" name="lng">
                  </div>
                          <div class="form-group">
                    <label for="exampleInputEmail1">Info</label>
                    <input type="text" class="form-control"  placeholder="Info" name="info">
                  </div>
                          
      
                
                </div>
                <!-- /.card-body -->



                <div class="card-footer">
              <a class="btn btn-warning" href="productos"><i class="fas fa-arrow-alt-circle-left"></i> Volver</a> 
                  <button type="submit" name="altaPuntoVenta" class="btn btn-primary">Guardar</button>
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
