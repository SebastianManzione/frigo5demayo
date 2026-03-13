<?php  include('includes.php');
/* Change to the correct path if you copy this example! */
require __DIR__ . '\ticket\autoload.php';
use Mike42\Escpos\Printer;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;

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
    $printer->setJustification(Printer::JUSTIFY_CENTER);

$printer->setTextSize(2, 2);
$printer->text($config['nombre_empresa']);

$printer->setTextSize(2, 1);
$printer->feed();
$printer->text("Hola mundo\n\nParzibyte.me\n\nNo olvides suscribirte");
/*
Hacemos que el papel salga. Es como
dejar muchos saltos de línea sin escribir nada
 */
$printer->feed(3);

/*
Cortamos el papel. Si nuestra impresora
no tiene soporte para ello, no generará
ningún error
 */
$printer->cut();

/*
Por medio de la impresora mandamos un pulso.
Esto es útil cuando la tenemos conectada
por ejemplo a un cajón
 */
$printer->pulse();

/*
Para imprimir realmente, tenemos que "cerrar"
la conexión con la impresora. Recuerda incluir esto al final de todos los archivos
 */
$printer->close();
} catch (Exception $e) {
    echo "Couldn't print to this printer: " . $e -> getMessage() . "\n";
}
?>
 <?php  include('inc/footer.php');
?>