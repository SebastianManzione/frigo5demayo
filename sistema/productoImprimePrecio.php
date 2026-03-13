<?php 

 include('includes.php');

 

  $config=getConfig();



if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['idProducto']) ){
$idProducto=$_GET['idProducto'];
$producto=getProducto($idProducto);



include 'inc/barcode.php';
$conCodebar=0;   //si queremos imprimir el precio con el codigo de barras
if (isset($_GET['codebar']) && $_GET['codebar'] == 1) {
$conCodebar=1;   //si queremos imprimir el precio con el codigo de barras
}


barcode( $filepath="ticket/tmp/12345.png", $text="asdf1234", $size="20", $orientation="horizontal", $code_type="code128", $print=false, $SizeFactor=1 );

$detalleVenta=[['nombre'=>$producto['nombre'], 'descripcion'=>$producto['descripcion'],'precio'=>$producto['precio'],'codebar'=>"asdf1234"] ];
 ob_start();
//include 'ticket/generar_ticket_precios.php';
include 'ticket/generar_ticket_precios.php';

$html = ob_get_contents();
//$html = ob_get_clean();

$nombreDelDocumento= "ticket/tmp/precios.pdf";
crearPDF($html,$nombreDelDocumento);

 
if (isset($_GET['imprimir'])) {
$resu= exec('C:\\foxitPDF\\FOXITPDFREADER.EXE /p "C:\\xampp\\htdocs\\sistemercado\\sistema\\ticket\\tmp\\precios.pdf"');
 print_r('resil'.$resu);
}
}

exit();
?>
 