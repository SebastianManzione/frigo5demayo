<?php  include('includes.php');
/* Change to the correct path if you copy this example! */
require __DIR__ . '\ticket\autoload.php';
use Mike42\Escpos\Printer;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\CapabilityProfiles\SimpleCapabilityProfile;

if ($_SERVER['REQUEST_METHOD'] == 'GET'){
  $idVenta=$_GET['id'];
}
/**
 * Install the printer using USB printing support, and the "Generic / Text Only" driver,
 * then share it.
 *
 * Use a WindowsPrintConnector with the share name to print. This works on either
 * Windows or Linux.
 *
 * Troubleshooting: Fire up a command prompt/terminal, and ensure that (if your printer is
 * shared as "Receipt Printer"), the following commands work.
 *
 * Windows: (use an appropriate "net use" command if you need authentication)
 *  echo "Hello World" > testfile
 *  ## If you need authentication, use "net use" to hook up the printer:
 *  # net use "\\computername\Receipt Printer" /user:Guest
 *  # net use "\\computername\Receipt Printer" /user:Bob secret
 *  # net use "\\computername\Receipt Printer" /user:workgroup\Bob secret
 *  copy testfile "\\computername\Receipt Printer"
 *  del testfile
 *
 * GNU/Linux:
 *  # No authentication
 *  echo "Hello World" | smbclient "//computername/Receipt Printer" -c "print -" -N
 *  # Guest login
 *  echo "Hello World" | smbclient "//computername/Receipt Printer" -U Guest -c "print -" -N
 *  # Basic username/password
 *  echo "Hello World" | smbclient "//computername/Receipt Printer" secret -U "Bob" -c "print -"
 *  # Including domain name
 *  echo "Hello World" | smbclient "//computername/Receipt Printer" secret -U "workgroup\\Bob" -c "print -"
 */
try {
    // Enter the share name for your printer here, as a smb:// url format
    //$connector = new WindowsPrintConnector("smb://almacen/POS-58");
   //$connector = new WindowsPrintConnector("smb://red@almacen/POS-58");
   //$connector = new WindowsPrintConnector("smb://red:red@almacen/workgroup/Receipt Printer");
    $connector = new WindowsPrintConnector("smb://red:red@almacen/POS-58");
    
    /* Print a "Hello world" receipt" */
    $printer = new Printer($connector);
$profile = SimpleCapabilityProfile::getInstance();

      $printer->setJustification(Printer::JUSTIFY_RIGHT);
  $printer -> setFont(2);
$printer -> text(date('d-m-Y')."\n");
$printer -> text("ticket:".$idVenta."\n");
   $printer->setJustification(Printer::JUSTIFY_CENTER);
$printer -> selectPrintMode(Printer::MODE_DOUBLE_HEIGHT);
 $printer -> setFont(1);
$printer -> text($config['nombre_empresa']."\n");
 $printer->setJustification(Printer::JUSTIFY_RIGHT);
$printer -> selectPrintMode();
 $printer -> setTextSize(1,1);
 $printer -> setFont(1);
$printer -> text($config['direccion']."\n");
$printer -> feed();
$printer -> setFont(2);
 $printer->setJustification(Printer::JUSTIFY_LEFT);
/* Title of receipt */

$printer -> text("Cant  Producto    Subtotal Total\n");


/* Items */
$printer -> feed(1);

 $venta=getVenta($idVenta);
                   $ventaDetalle=getVentaDetalle($idVenta);
                  foreach ($ventaDetalle as $key => $value) {
                    $producto=getProducto($value["idProducto"]);
                    $subTotal=$value['totalLinea'];
                    $printer->setJustification(Printer::JUSTIFY_LEFT);

  $printer->text($value['cantidad']."x ".substr($producto["nombre"], 0,13).'   $'.number_format($producto["precio"], 2).'  $'.number_format($subTotal,2)."\n");   

                 
                  }
   $printer -> feed(2);
$printer -> setEmphasis(true);
   $printer->setJustification(Printer::JUSTIFY_LEFT);
   $printer->text("TOTAL: ");   
      $printer->setJustification(Printer::JUSTIFY_RIGHT);
$printer->text("$".$venta[0]['total']);   
$printer -> setEmphasis(false);
$printer -> feed();


/* Footer */
$printer -> feed(2);
$printer -> setJustification(Printer::JUSTIFY_CENTER);
$printer -> text("GRACIAS POR SU COMPRA\n");
$printer -> feed(4); 
$printer->close();
} catch (Exception $e) {
    echo "Couldn't print to this printer: " . $e -> getMessage() . "\n";
}




?>
 <?php  include('inc/footer.php');
?>