<?php  include('includes.php');

if(isset($_GET['idProducto']) && is_numeric(($_GET['idProducto']))) {
  $idProducto=$_GET['idProducto'];
  $producto = getProducto($idProducto);
  if(!$producto) {
    alertarNew('Error', 'No se ha encontrado el producto', 'error');
    redireccionarLento('productos');
    exit();
  }
} else {
 alertarNew('Error', 'No se ha seleccionado un producto', 'error');
 redireccionarLento('prodcutos');
 exit();
}




if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['peso']) &&is_numeric($_POST['peso']) && is_numeric($idProducto) ){

  

  $peso=$_POST['peso'];
if($producto['idUnidad']==2){
  $peso=$_POST['peso'];
$peso=($peso/1000);
}

$data=['idProducto'=>$idProducto,
       'detalle'=>$_POST['detalle'],
       'unidades'=>$peso
      ];


$resu1=insertarOActualizar($data, 'producto_stock');
$data=['idProducto'=>$idProducto,
       'idProductoStock'=> $resu1,
       'unidades'=>$peso
      ];
$resu3=insertarOActualizar($data, 'producto_stock_impresion');

// Incrementar stock general en productos
consultar([':peso' => (float)$peso, ':id' => (int)$idProducto], "UPDATE productos SET stock = COALESCE(stock, 0) + :peso WHERE idProducto = :id");

  alertar("Stock del Producto guardado correctamente con el nro: ".$resu1. 
  '<br>Detalle: '.$peso.'-'.$producto['nombre'], "success");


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
              <li class="breadcrumb-item active">Productos</li>
              <li class="breadcrumb-item active"><?=$producto['nombre']?></li>
              <li class="breadcrumb-item active">Stock</li>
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
                <h3 class="card-title">Stock de <?=$producto['nombre']?></h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form method="post" class="dropzone">
                <div class="card-body">
                  <div class="form-group">
                    <label for="exampleInputEmail1">¿Detalle?</label>
                    <input type="text" class="form-control"  placeholder="detalle" name="detalle">
                  </div>
              
             
               
           
                  <div class="form-group">
                    <label >Peso</label>
                    <input type="number" step=0.01 class="form-control"  placeholder="" name="peso">
                  </div>
            
            
             
                </div>
                <!-- /.card-body -->



                <div class="card-footer">
              <a class="btn btn-warning" href="producto?idProducto=<?=$producto['idProducto']?>"><i class="fas fa-arrow-alt-circle-left"></i> Volver</a> 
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
