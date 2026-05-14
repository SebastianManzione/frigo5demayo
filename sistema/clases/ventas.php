<?php 

function existeTablaSistemaVentas(PDO $pdo, string $tabla){

  static $cache = [];
  if (array_key_exists($tabla, $cache)) {
    return $cache[$tabla];
  }

  $comando = $pdo->prepare('SHOW TABLES LIKE :tabla');
  $comando->execute(['tabla' => $tabla]);
  $cache[$tabla] = (bool)$comando->fetchColumn();
  return $cache[$tabla];

}

function existeColumnaSistemaVentas(PDO $pdo, string $tabla, string $columna){

  static $cache = [];
  $key = $tabla . '.' . $columna;
  if (array_key_exists($key, $cache)) {
    return $cache[$key];
  }

  if (!existeTablaSistemaVentas($pdo, $tabla)) {
    $cache[$key] = false;
    return false;
  }

  $comando = $pdo->prepare("SHOW COLUMNS FROM `$tabla` LIKE :columna");
  $comando->execute(['columna' => $columna]);
  $cache[$key] = (bool)$comando->fetch(PDO::FETCH_ASSOC);
  return $cache[$key];

}

function normalizarModoVentaBalmanz($modo, $idCliente = 0){

  $modo = strtolower(trim((string)$modo));
  if ($modo === 'mayorista' || $modo === 'minorista') {
    return $modo;
  }
  if ((int)$idCliente > 0) {
    return 'mayorista';
  }
  return '';

}

function getBalmanzVentasMetaByCodigos($codigosVenta){

  require __DIR__ . "/conexion.php";

  $codigos = [];
  foreach ((array)$codigosVenta as $codigo) {
    $codigo = trim((string)$codigo);
    if ($codigo !== '') {
      $codigos[$codigo] = $codigo;
    }
  }

  if (empty($codigos) || !existeTablaSistemaVentas($pdo, 'balmanz_ventas')) {
    return [];
  }

  $placeholders = [];
  $data = [];
  $i = 0;
  foreach ($codigos as $codigo) {
    $ph = ':cod' . $i;
    $placeholders[] = $ph;
    $data['cod' . $i] = $codigo;
    $i++;
  }

  $selectCols = ['venta_id', 'id_cliente', 'nombre_cliente'];
  if (existeColumnaSistemaVentas($pdo, 'balmanz_ventas', 'modo_venta')) {
    $selectCols[] = 'modo_venta';
  }

  $consulta = 'SELECT ' . implode(', ', $selectCols) . ' FROM balmanz_ventas WHERE venta_id IN (' . implode(', ', $placeholders) . ')';
  $comando = $pdo->prepare($consulta);
  $comando->execute($data);
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);

  $salida = [];
  foreach ($resultado as $row) {
    $ventaId = trim((string)($row['venta_id'] ?? ''));
    if ($ventaId === '') {
      continue;
    }
    $modoVenta = normalizarModoVentaBalmanz($row['modo_venta'] ?? '', (int)($row['id_cliente'] ?? 0));
    $salida[$ventaId] = [
      'venta_id' => $ventaId,
      'es_balmanz' => true,
      'modo_venta' => $modoVenta,
      'nombre_cliente' => $row['nombre_cliente'] ?? '',
      'id_cliente' => (int)($row['id_cliente'] ?? 0),
    ];
  }

  return $salida;

}

function getVentaBalmanzMetaByCod($codVenta){

  $codVenta = trim((string)$codVenta);
  if ($codVenta === '') {
    return ['venta_id' => '', 'es_balmanz' => false, 'modo_venta' => ''];
  }

  $map = getBalmanzVentasMetaByCodigos([$codVenta]);
  if (isset($map[$codVenta])) {
    return $map[$codVenta];
  }

  return [
    'venta_id' => $codVenta,
    'es_balmanz' => (bool)preg_match('/^V\d{14,}$/', $codVenta),
    'modo_venta' => '',
  ];

}

function getVentas(){

  require __DIR__ . "/conexion.php";
  
  $consulta = "select * from ventas ORDER BY idVenta DESC ";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute();
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }

  function getUlt10Ventas(){

  require __DIR__ . "/conexion.php";
  
  $consulta = "select * from ventas ORDER BY idVenta DESC LIMIT 10";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute();
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }

function getVenta($idVenta){

  require __DIR__ . "/conexion.php";
  $data=["idVenta"=>$idVenta];
  $consulta = "select * from ventas WHERE idVenta=:idVenta";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }

  function getVentaByCod($codVenta){

  require __DIR__ . "/conexion.php";
  $data=["codVenta"=>$codVenta];
  $consulta = "select * from ventas WHERE codVenta = :codVenta";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }


  function getVentaDetalle($idVenta){

  require __DIR__ . "/conexion.php";
  $data=["idVenta"=>$idVenta];
  $consulta = "select * from venta_detalle WHERE idVenta=:idVenta";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }



function getTotalVenta($idVenta){

$detalle=getVentaDetalle($idVenta);

$total=0;
foreach ($detalle as $key => $linea) {
  $total += $linea['totalLinea'];


}
return $total;

}






  function getVentasIdUsuario($idUsuario){

  require __DIR__ . "/conexion.php";
  $data=["idUsuario"=>$idUsuario];
  $consulta = "select * from ventas WHERE idUsuario = :idUsuario";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }

function altaVenta($total,$nombre, $idUsuario, $nota, $cp, $idLocalidad, $idProvincia, $celular, $metodoElegido){



do { 
 $codAleatorio=generadorAleatorio(4,4);
  $data=['total'=>$total,'nombre'=>$nombre, 'codVenta'=>$codAleatorio, 'idUsuario'=>$idUsuario, 'nota'=>$nota, 'cp'=>$cp, 'idLocalidad'=>$idLocalidad, 'idProvincia'=>$idProvincia, 'celular'=>$celular, 'metodoElegido'=>$metodoElegido, 'origen'=>'web'];
  $nombreTabla='ventas';

  $idVenta=insertarOActualizar($data,$nombreTabla); //esto inserta

} while ($idVenta<1);
$totalPedido=0;
foreach ($_SESSION['carrito'] as $key => $value) {
  
  $producto=getProducto($value['idProducto']);
  $cantidad=(float)($value['cantidad'] ?? 0);
$idProductoStock=0;
    if (isset($value['idProductoStock']) && is_numeric($value['idProductoStock']) && $value['idProductoStock']>0) {
      $idProductoStock=$value['idProductoStock'];
      $stockItem = getProductoStock($idProductoStock);
      if (is_array($stockItem) && count($stockItem) > 0) {
        $cantidad = (float)($stockItem[0]['unidades'] ?? $cantidad);
      }
    }
  $precio=obtenerPrecioUnitarioMayoristaPorCantidad($producto, $cantidad);
  
  // Obtener idFraccionamiento si existe
  $idFraccionamiento = 0;
  if (isset($value['idFraccionamiento']) && is_numeric($value['idFraccionamiento']) && $value['idFraccionamiento']>0) {
    $idFraccionamiento = $value['idFraccionamiento'];
  }
  
  $totalLinea=$precio*$cantidad;
  $detalle=['idVenta'=>$idVenta,'idProductoStock'=>$idProductoStock, 'idFraccionamiento'=>$idFraccionamiento, 'idProducto'=>$value['idProducto'], 'precio'=>$precio, 'nombre'=>$producto['nombre'],'detalle'=>$producto['detalle' ], 'cantidad'=>$cantidad, 'totalLinea'=> $totalLinea, 'codProd'=>$producto['codProd'], 'codSubProd'=>$producto['codSubProd']];
  altaVentaDetalle($detalle);
  //bloquear stock
  if ($idProductoStock>0) {
    bloquearStock($idProductoStock);
  }
  $nombreProducto=$producto['nombre'];
$codProd=rellenarConCeros($producto['codProd'],4)."-".rellenarConCeros($producto['codSubProd'],4);

$totalPedido+=$totalLinea;


}
 
if ($idVenta>0) {
     generaTablaEmail($idVenta);
 
 return $codAleatorio; //$consulta=insertarOActualizar($data,$nombreTabla, "idProducto", 16); //esto actualiza
}
return 0;

}
function bloquearStock($idProductoStock){
$data=["idProductoStock"=>$idProductoStock, "vendido"=>1];

 $consulta=insertarOActualizar($data,'producto_stock',"idProductoStock",$idProductoStock); //esto actualiza


}

function generaTablaEmail($idVenta){
$venta=getVenta($idVenta);
$ventaDetalle=getVentaDetalle($idVenta);
$estadoVenta=getEstadoVenta($venta[0]['idEstadoVenta'])[0]['nombre_estado'];
$notaPedido=$venta[0]['nota'];
$codVenta=$venta[0]['codVenta'];
$direccion=$venta[0]['direccion'];
$celular=$venta[0]['celular'];
   $usuarioVenta=getUsuario($venta[0]['idUsuario']);
   $emailUsuario=$usuarioVenta[0]['email'];
    $condicionIva=getCondicionIva($usuarioVenta[0]['idCondicionIva']);

                $localidad=getLocalidad($venta[0]['idLocalidad']);
                $provincia=getProvincia($venta[0]['idProvincia']);
                
$cuit=$usuarioVenta[0]['txtCondicionIva1'];


$condicionIvaNombre=$condicionIva[0]['nombre'];
$condicionIvaDato=$condicionIva[0]['dato'];
$razonSocial=$usuarioVenta[0]['txtCondicionIva2'];
$localidad[0]['nombre']="SIN LOCALIDAD";


    if (count($localidad)==1) {
        $localidad=$localidad[0]['nombre'];
                  
                }
                
                    $provincia[0]['nombre']="SIN PROVINCIA";
                     if (count($provincia)==1) {
                 $provincia=$provincia[0]['nombre'];
                }
$email=
       <<<HTML

            <style type="text/css">
            .tabla th,.tabla td {
                border: 0.5px solid;
                  border-collapse: collapse;

        }
        </style>

         <div style="width: 100%;">

           

              <table style=" width: 100%;">
         
                     <tr>
                       <td>Razon Social: $razonSocial</td>
                       <td></td>
                  <td>CodVenta: $codVenta</td>
                     </tr>
                      <tr>
                       <td >Condicion IVA: $condicionIvaNombre</td>
                     <td></td>
                        <td >Email: $emailUsuario</td>
                  
                     </tr>       
                     <tr>
                       <td >$condicionIvaDato: $cuit</td>
                     <td></td>
                     <td>Estado del pedido: $estadoVenta</td>
                 
                     </tr>  
                     <tr>
                       <td >Direccion: $direccion</td>
                         <td></td>
                        <td >Celular: $celular</td>
                      
                     </tr> 
                      <tr>
                       <td >Localidad: $localidad</td>
                         <td></td>
                        <td >Provincia: $provincia</td>
                      
                     </tr>
              </table>
            <table  class="tabla" style="width: 100%;">
             
                <tr>
                   <th>CodProd</th>
                   <th>Producto</th>
                   <th>Fraccionamiento</th>
                   <th>Cantidad</th>
                   <th>P.Unit</th>
                   <th>Total</th>
                   </tr>

        HTML;
$totalPedido=0;
foreach ($ventaDetalle as $key => $value) {
  
  $producto=getProducto($value['idProducto']);
  $cantidad=$value['cantidad'];
  $precio=(float)($value['precio'] ?? obtenerPrecioUnitarioMayoristaPorCantidad($producto, $cantidad));
  $totalLinea=$precio*$cantidad;
  $detalle=['idVenta'=>$idVenta, 'idProducto'=>$value['idProducto'], 'precio'=>$precio, 'nombre'=>$producto['nombre'], 'cantidad'=>$cantidad, 'totalLinea'=> $totalLinea, 'codProd'=>$producto['codProd'], 'codSubProd'=>$producto['codSubProd']];

  $nombreProducto=$producto['nombre'];
$codProd=rellenarConCeros($producto['codProd'],4)."-".rellenarConCeros($producto['codSubProd'],4);

// Obtener tipo de fraccionamiento
$tipoFraccionamiento = '-';
if (isset($value['idFraccionamiento']) && $value['idFraccionamiento'] > 0) {
  $fraccionamiento = getFraccionamiento($value['idFraccionamiento']);
  if (is_array($fraccionamiento) && count($fraccionamiento) > 0 && isset($fraccionamiento[0]['nombre'])) {
    $tipoFraccionamiento = $fraccionamiento[0]['nombre'];
  }
}

$totalPedido+=$totalLinea;

 $email= $email.
 <<<HTML

                   
                <tr>
                   <td>$codProd</td>
                   <td>$nombreProducto</td>
                   <td>$tipoFraccionamiento</td>
                   <td>$cantidad</td>
                   <td>$$precio</td>
                   <td>$$totalLinea</td>
                   </tr>
        HTML;
}

 $email= $email.


        <<<HTML

                <tr>
                   <td colspan="3"></td>
                  
                  
                   <td colspan="2">Total :$$totalPedido</td>
                   
                   </tr>
                     </div>
                           </table>
                           <span>Notas:</span>
                           <p>$notaPedido</p>  
        HTML;
 $_SESSION['emailVenta']=$email;
 return $email;
}



function altaVentaDetalle($detalle){

$nombreTabla='venta_detalle';
  $consulta=insertarOActualizar($detalle,$nombreTabla); //esto inserta
}






function ventaImprime($idVenta)
{
/*require __DIR__ . '\ticket\autoload.php';
use Mike42\Escpos\Printer;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\CapabilityProfiles\SimpleCapabilityProfile;*/
  $venta=getVenta($idVenta);

$config=getConfig();
try {
    // Enter the share name for your printer here, as a smb:// url format
    //$connector = new WindowsPrintConnector("smb://almacen/POS-58");
   //$connector = new WindowsPrintConnector("smb://red@almacen/POS-58");
   //$connector = new WindowsPrintConnector("smb://red:red@almacen/workgroup/Receipt Printer");
    $connector = new WindowsPrintConnector("smb://red:red@almacen/POS-58");
    
    /* Print a "Hello world" receipt" */
    $printer = new Printer($connector);
$profile = SimpleCapabilityProfile::getInstance();
$printer -> setFont(2);
$printer->setJustification(Printer::JUSTIFY_LEFT);
$printer -> text(date("d-m-Y H:i:s", strtotime($venta[0]['fechaAlta']))); 
$printer->setJustification(Printer::JUSTIFY_RIGHT);
$printer -> text(" ticket:".$idVenta."\n");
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

$printer -> text("Cant    Producto        Subtotal  Total\n");

$printer -> setFont(0);
/* Items */
$printer -> feed();

 
                   $ventaDetalle=getVentaDetalle($idVenta);
                  foreach ($ventaDetalle as $key => $value) {
                    $producto=getProducto($value["idProducto"]);
                    $subTotal=$value['totalLinea'];
                    $printer->setJustification(Printer::JUSTIFY_LEFT);

  $printer->text($value['cantidad']."x  ".substr($producto["nombre"], 0,15)."\n");   
   $printer->setJustification(Printer::JUSTIFY_RIGHT);

  $printer->text('$'.number_format($producto["precio"], 2).'   $'.number_format($subTotal,2)."\n");  
                 
                  }
   $printer -> feed();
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
$printer -> text("NO TIRAR EN LA VIA PUBLICA\n");
$printer -> feed(5); 
$printer->close();
} catch (Exception $e) {
    echo "Couldn't print to this printer: " . $e -> getMessage() . "\n";
}


}

/*
function borraFormulaIdProducto($idProductoFormula){

  require($GLOBALS["path"]."/includes/conexion.php");
  $data=["idProductoFormula"=>$idProductoFormula];
  $consulta = "DELETE from productos_formula WHERE idProductoFormula=:idProductoFormula";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  $cuenta_row = $comando->rowCount();
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $cuenta_row;
  
  
  }


*/

   
function getEstadosVenta()
{
  $retorno=get('estados_venta');
  return ($retorno);
}

function getEstadoVenta($idEstadoVenta)
{
  $retorno=get('estados_venta', $idEstadoVenta, 'idEstadoVenta');
  return ($retorno);
}


 ?>