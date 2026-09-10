<?php  include('includes.php');



if (isset($_POST['lector']) && is_numeric($_POST['lector']) && strlen($_POST['lector'])>6) {

$codProd=substr($_POST['lector'], 3, 4);

$peso=substr($_POST['lector'], 7,5);
$producto = getProductoCodProd($codProd);



if(!$producto) {
    alertarNew('Error', 'No se ha encontrado el producto con el codigo: '.$codProd, 'error');
    redireccionarLento2('producto_stock_alta?idProducto='.$idProducto);
    exit();
  }
  $idProducto=$producto['idProducto'];
$peso=0;
$resu1=0;
if($producto['idUnidad']==1){
   $peso=substr($_POST['lector'], 7,5);
$data=['idProducto'=>$idProducto,
       'unidades'=>$peso
      ];
$consulta="UPDATE productos SET stock = COALESCE(stock, 0) + :unidades WHERE idProducto=:idProducto";
$resu1=consultar($data, $consulta);
echo "Producto: ".$producto['nombre']."<br>";
echo "Unidades: ".$peso."<br>";
echo "Stock Anterior: ".$producto['stock']."<br>";
}


$idProductoStock=0;
if($producto['idUnidad']==2){
  $peso=substr($_POST['lector'], 7,5);
$peso=($peso/1000);
$data=['idProducto'=>$idProducto,
       'unidades'=>$peso,
       'detalle'=>'Ingreso por lector'
      ];

$idProductoStock=insertarOActualizar($data, 'producto_stock');
consultar([':unidades' => (float)$peso, ':idProducto' => (int)$idProducto], "UPDATE productos SET stock = COALESCE(stock, 0) + :unidades WHERE idProducto = :idProducto");
echo "Producto: ".$producto['nombre']."<br>";
echo "Peso: ".$peso."<br>";
}



$data=['idProducto'=>$idProducto,
       'idProductoStock'=> $idProductoStock,
       'unidades'=>$peso
      ];
$resu3=insertarOActualizar($data, 'producto_stock_impresion');

if($resu3){
  alertar("Producto guardado correctamente con el nro: ".$idProductoStock. 
  '<br>Detalle: '.$peso.'-'.$producto['nombre'], "success");
redireccionarLento2('producto_stock_lector?idProducto='.$idProducto);
  //exit();
}
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['peso']) &&is_numeric($_POST['peso']) && is_numeric($idProducto) ){

$data=['idProducto'=>$idProducto,
       'detalle'=>$_POST['detalle'],
       'unidades'=>$_POST['peso']
      ];


$resu1=insertarOActualizar($data, 'producto_stock');
$data=['idProducto'=>$idProducto,
       'detalle'=>$_POST['detalle'],
       'unidades'=>$_POST['peso']
      ];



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
             <li class="breadcrumb-item active">Stock X Lector</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content" >
      <div class="container-fluid">
        <div class="row justify-content-center">
          <div class="col-md-8 col-lg-6">
            <div class="card card-primary shadow">
              <div class="card-header text-center">
                <h3 class="card-title">
                  <i class="fas fa-barcode mr-2"></i>
                  Ingreso de Stock por Lector
                </h3>
              </div>
              <!-- /.card-header -->
              <!-- form start -->
              <form action="" method="post">
                <div class="card-body">
                  <div class="form-group">
                    <label for="lector">
                      <i class="fas fa-barcode mr-1"></i>
                      Escanear Código de Barras
                    </label>
                    <input type="text" 
                           class="form-control form-control-lg" 
                           name="lector" 
                           id="lector"
                           placeholder="Apunte el lector aquí y escanee..." 
                           autofocus
                           autocomplete="off"
                           style="font-size: 1.5rem; text-align: center; letter-spacing: 2px; font-family: monospace;">
                  </div>
                  
                  <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-2"></i>
                    <strong>Instrucciones:</strong> Posicione el cursor en el campo y escanee el código de barras de la pieza de carne.
                  </div>
                </div>
                
                <div class="card-footer text-center">
                  <button type="submit" class="btn btn-primary btn-lg">
                    <i class="fas fa-check mr-2"></i>
                    Registrar
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
 <?php  include('inc/footer.php');
?>
