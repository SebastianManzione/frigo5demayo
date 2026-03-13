<?php 


require __DIR__ . '/ticket/autoload.php';
use Mike42\Escpos\EscposImage;

use Mike42\Escpos\Printer;
use Mike42\Escpos\PrintConnectors;
use Mike42\Escpos\CapabilityProfile;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;

require_once __DIR__ . '/vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;
function imprimeComanda($comanda)
{



$config=getConfig();
try {
    // Enter the share name for your printer here, as a smb:// url format
    //$connector = new WindowsPrintConnector("smb://almacen/POS-58");
   //$connector = new WindowsPrintConnector("smb://red@almacen/POS-58");
   //$connector = new WindowsPrintConnector("smb://red:red@almacen/workgroup/Receipt Printer");
    $connector = new WindowsPrintConnector("smb://red:red@almacen/generic");
    //$profile = CapabilityProfile::load("SP2000");
    /* Print a "Hello world" receipt" */
$printer = new Printer($connector);

//$connector = new FilePrintConnector("php://stdout");
//$printer = new Printer($connector);


$printer -> setFont(2);
$printer->setJustification(Printer::JUSTIFY_CENTER);
$printer -> selectPrintMode(Printer::MODE_DOUBLE_HEIGHT);
$printer -> setFont(1);
$printer -> text($config['nombre_empresa']."\n");

include('inc/barcode.php');

$printer -> qrCode($testStr);
$printer -> text("Most simple example\n");
/* Footer */
$printer -> feed(2);
$printer -> setJustification(Printer::JUSTIFY_CENTER);
$printer -> text($config['pieTicket']."\n");
$printer -> text($config['pieTicket2']."\n");
$printer -> feed(5); 
$printer->close();
} catch (Exception $e) {
    echo "Couldn't print to this printer: " . $e -> getMessage() . "\n";
}


}


function crearPDF($html,$nombreDelDocumento){
    //Capture the output.

$options = new Options();
$options->set('isRemoteEnabled', TRUE);
$options->set('isHtml5ParserEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A7', 'portrait');
$dompdf->render();

$contenido = $dompdf->output();

$bytes = file_put_contents($nombreDelDocumento, $contenido);
//imprimeComanda('asdf');
}

function crearPDFA4($html,$nombreDelDocumento){
    //Capture the output.

$options = new Options();
$options->set('isRemoteEnabled', TRUE);
$options->set('isHtml5ParserEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$contenido = $dompdf->output();

$bytes = file_put_contents($nombreDelDocumento, $contenido);
//imprimeComanda('asdf');
}

 ?>