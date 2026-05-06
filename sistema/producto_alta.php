<?php  include('includes.php');



if ($_SERVER['REQUEST_METHOD'] == 'POST'){

$nombre=$_POST['nombre'];
$descripcion=" ";
$descripcionCorta=" ";

$precio=0;
$stock=$_POST['stock'];
$idMarca=22;
$activo=0;
$resu1=altaProducto(1, $nombre, $descripcionCorta, $descripcion, $activo, $precio, $stock); //a altaProducto en el primer campo le pasamos 1 para insert o 0 para update
echo "detalle".$_POST['detalle'];
$data=['precioMayorista'=>$_POST['precioMayorista'],'detalle'=>$_POST['detalle'], 'idUnidad'=>$_POST['idUnidad'], 'precioUsdMayorista'=>$_POST['precioUsdMayorista'], 'precioCosto'=>$_POST['precioCosto'], 'idProducto'=>$resu1];

$consulta='UPDATE productos SET precioMayorista=:precioMayorista, detalle=:detalle, precioUsdMayorista=:precioUsdMayorista, precioCosto=:precioCosto, idUnidad=:idUnidad WHERE idProducto=:idProducto';
consultar($data,$consulta);
if($resu1){
  alertar("Producto guardado correctamente con el nro: ".$resu1, "success");
redireccionarLento('producto?idProducto='.$resu1);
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
                <h3 class="card-title">Alta de producto</h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method="post" class="dropzone">
                <div class="card-body">
                  <div class="form-group">
                    <label for="exampleInputEmail1">Nombre</label>
                    <input type="text" class="form-control"  placeholder="Nombre" name="nombre">
                  </div>
                     <div class="form-group">
                    <label >Detalle</label>
                    <input type="text" class="form-control"  placeholder="" name="detalle">
                  </div>
                  <div class="form-group">
                    <label for="exampleInputEmail1">Precio Mayorista</label>
                    <input type="number" step="0.01" class="form-control"   name="precioMayorista">
                  </div> 
                     <div class="form-group">
                    <label for="exampleInputEmail1">Precio U$D Mayorista</label>
                    <input type="number" step="0.01" class="form-control"   name="precioUsdMayorista">
                  </div>
                    <div class="form-group">
                      <label for="exampleInputEmail1">Precio Costo (Base)</label>
                      <input type="number" step="0.01" class="form-control" name="precioCosto" value="0">
                    </div>
               
           
                  <div class="form-group">
                    <label >Stock</label>
                    <input type="number" step=1 class="form-control"  placeholder="" name="stock">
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
