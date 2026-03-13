<?php  include('includes.php');

if ($_SERVER['REQUEST_METHOD'] == 'GET'){
$idProductoPadre=$_GET['idProducto'];
$producto=getProducto($idProductoPadre);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST'){
  print_r($_POST);
$idProductoPadre=$_POST['idProducto'];
$producto=getProducto($idProductoPadre);
$data=['nombre'=>$_POST['nombre'], 'codProd'=>$producto['codProd'], 'idMarca'=>$producto['idMarca']];
$resu1=insertarOActualizar($data, 'productos');
if($resu1){
  alertar("Producto guardado correctamente con el nro: ".$resu1, "success");
  redireccionarLento('producto?idProducto='.$resu1);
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
                <h3 class="card-title">Alta de variacion</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method="post" class="dropzone">
                <input type="hidden" name="idProducto" value="<?=$idProductoPadre?>">
                <div class="card-body">
                  <div class="form-group">
                    <label for="exampleInputEmail1">Nombre</label>
                    <input type="text" class="form-control"  placeholder="Nombre" name="nombre">
                  </div>
                
                </div>
                <!-- /.card-body -->



                <div class="card-footer">
              <a class="btn btn-warning" href="productos"><i class="fas fa-arrow-alt-circle-left"></i> Volver</a> 
                  <button type="submit" class="btn btn-primary">Guardar</button>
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
