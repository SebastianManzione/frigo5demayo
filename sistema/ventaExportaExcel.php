<?php  include('./includes.php');



if (isset($_GET['idVenta'])) {
  $idVenta=$_GET['idVenta'];
  $venta=getVenta($idVenta);
  if (empty($venta)) {
    alertarNew('Error', 'La venta no existe', 'error');
    redireccionarLento('ventas');
    exit();

  }
  else{
    $venta=$venta[0];
  }
  $usuario=getUsuario($venta['idUsuario']);
}
else{

     alertarNew('Error', 'Debe indicar una venta', 'error');
    redireccionarLento('ventas');
    exit();
}

require 'excel/vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;


// Crear un nuevo libro de trabajo de Excel
$spreadsheet = new Spreadsheet();

// Obtener la hoja activa
$sheet = $spreadsheet->getActiveSheet();

// Escribir datos en la hoja
$sheet->getColumnDimension('A')->setWidth(10);
$sheet->getColumnDimension('B')->setWidth(15);
$sheet->getColumnDimension('C')->setWidth(40);
$sheet->getColumnDimension('d')->setWidth(10);
$sheet->setCellValue('B7', 'Fecha:');
$sheet->setCellValue('C7', date("d/m/Y | H:i", strtotime($venta['fechaAlta'])));

$sheet->setCellValue('B8', 'Cliente:');
$sheet->setCellValue('c8', $usuario[0]['nombre']);

$sheet->setCellValue('B10', 'Localidad:');
$sheet->setCellValue('B11', 'Transporte:');
$sheet->setCellValue('B12', 'Cond.Venta:');
$sheet->setCellValue('B13', 'Comentarios:');
$sheet->setCellValue('c13', $venta['nota']);

$sheet->setCellValue('B17', 'Codigo');
$sheet->setCellValue('c17', 'Producto');
$sheet->setCellValue('d17', 'Cant xPack');
$sheet->setCellValue('e17', 'Cant 1:');
$sheet->setCellValue('f17', 'Cant 2:');
$sheet->setCellValue('g17', 'Cant Total:');
$sheet->setCellValue('h17', 'p.Unitario');
$sheet->setCellValue('i17', 'Total');
$detalleVenta=getVentaDetalle($idVenta);
$lineaQueEscribe=18;
foreach ($detalleVenta as $key => $linea) {
  $producto=getProducto($linea['idProducto']);

      $codProd=rellenarConCeros($linea["codProd"],4);
      $codSubProd=rellenarConCeros($linea["codSubProd"],4);
  $sheet->setCellValue('B'.$lineaQueEscribe, $codProd.'-'.$codSubProd);
  $sheet->setCellValue('C'.$lineaQueEscribe, $linea['nombre']);
  $sheet->setCellValue('D'.$lineaQueEscribe, $producto['bulto']);
  $sheet->setCellValue('E'.$lineaQueEscribe, $linea['cantidad']);
  //$sheet->setCellValue('f'.$lineaQueEscribe, $linea['cantidad']);
  $sheet->setCellValue('g'.$lineaQueEscribe, $linea['cantidad']*$producto['bulto']);
    $sheet->setCellValue('h'.$lineaQueEscribe, $linea['precio']);
    $sheet->setCellValue('i'.$lineaQueEscribe, $linea['totalLinea']);
  $lineaQueEscribe++;
}









// Guardar el libro de trabajo en un archivo
$writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
$writer->save('tmpXls/'.$venta['codVenta'].'.xlsx');
alertarNew('Por favor espere...','Generando excel venta '.$venta['codVenta'],'success');
redireccionarNewWindow('tmpXls/'.$venta['codVenta'].'.xlsx');
redireccionarLento('ventas');
//redireccionarLento('ventas');
echo '<a href="ventas">volver</a>';
exit();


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