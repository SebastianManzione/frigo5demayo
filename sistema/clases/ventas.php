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

function ventaBalmanzMetaVacia($codVenta = ''){

  $codVenta = trim((string)$codVenta);
  $esPedidoCodigo = (bool)preg_match('/^PED[-_]/i', $codVenta);
  return [
    'venta_id' => $codVenta,
    'numero_venta' => 0,
    'es_balmanz' => (bool)preg_match('/^V\d{14,}$/', $codVenta) || $esPedidoCodigo || (bool)preg_match('/^VD/i', $codVenta),
    'modo_venta' => '',
    'nombre_cliente' => '',
    'id_cliente' => 0,
    'id_pedido_prep' => 0,
    'cod_pedido' => '',
    'es_pedido' => $esPedidoCodigo,
    'vendedor_cierre' => '',
    'nombre_cajero_cobro' => '',
  ];

}

function ventaEsPedidoPrep($metaBalmanz, $codVenta = ''){

  if ((int)($metaBalmanz['id_pedido_prep'] ?? 0) > 0) {
    return true;
  }
  if (!empty($metaBalmanz['es_pedido'])) {
    return true;
  }
  if (trim((string)($metaBalmanz['cod_pedido'] ?? '')) !== '') {
    return true;
  }
  return (bool)preg_match('/^PED[-_]/i', trim((string)$codVenta));

}

function ventaOrigenVisual($origenVenta, $metaBalmanz = [], $codVenta = ''){

  $origV = strtolower(trim((string)$origenVenta));
  $cod = trim((string)$codVenta);
  if ($origV === 'web') {
    return ['key' => 'web', 'label' => 'Web', 'badge' => 'badge-primary', 'icon' => 'fa-globe', 'ref' => $cod];
  }
  if ($origV === 'reparto' || $origV === 'chofer') {
    return ['key' => 'reparto', 'label' => 'Reparto', 'badge' => 'badge-warning', 'icon' => 'fa-truck', 'ref' => $cod];
  }
  if (ventaEsPedidoPrep($metaBalmanz, $cod)) {
    $ref = trim((string)($metaBalmanz['cod_pedido'] ?? ''));
    if ($ref === '') {
      $ref = $cod;
    }
    return ['key' => 'pedido', 'label' => 'Pedido', 'badge' => 'badge-primary', 'icon' => 'fa-clipboard-list', 'ref' => $ref];
  }
  if (!empty($metaBalmanz['es_balmanz']) || $origV === 'vendedor') {
    if (preg_match('/^VD/i', $cod)) {
      return ['key' => 'venta_directa', 'label' => 'Venta directa', 'badge' => 'badge-info', 'icon' => 'fa-cash-register', 'ref' => $cod];
    }
    return ['key' => 'caja', 'label' => 'Caja', 'badge' => 'badge-success', 'icon' => 'fa-store', 'ref' => $cod];
  }
  if ($origV !== '') {
    return ['key' => $origV, 'label' => ucfirst($origV), 'badge' => 'badge-secondary', 'icon' => 'fa-question', 'ref' => $cod];
  }
  return ['key' => '', 'label' => '-', 'badge' => 'badge-light', 'icon' => 'fa-minus', 'ref' => $cod];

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

  $selectCols = ['bv.venta_id', 'bv.id AS numero_venta', 'bv.id_cliente', 'bv.nombre_cliente'];
  if (existeColumnaSistemaVentas($pdo, 'balmanz_ventas', 'modo_venta')) {
    $selectCols[] = 'bv.modo_venta';
  }
  if (existeColumnaSistemaVentas($pdo, 'balmanz_ventas', 'codigo_vendedor_cierre')) {
    $selectCols[] = 'bv.codigo_vendedor_cierre';
  }
  if (existeColumnaSistemaVentas($pdo, 'balmanz_ventas', 'id_vendedor_cierre')) {
    $selectCols[] = 'bv.id_vendedor_cierre';
  }
  if (existeColumnaSistemaVentas($pdo, 'balmanz_ventas', 'vendedor_cierre')) {
    $selectCols[] = 'bv.vendedor_cierre';
  }
  if (existeColumnaSistemaVentas($pdo, 'balmanz_ventas', 'nombre_cajero_cobro')) {
    $selectCols[] = 'bv.nombre_cajero_cobro';
  }
  if (existeColumnaSistemaVentas($pdo, 'balmanz_ventas', 'id_pedido_prep')) {
    $selectCols[] = 'COALESCE(bv.id_pedido_prep, 0) AS id_pedido_prep';
  } else {
    $selectCols[] = '0 AS id_pedido_prep';
  }

  $joinPed = '';
  if (
    existeColumnaSistemaVentas($pdo, 'balmanz_ventas', 'id_pedido_prep')
    && existeTablaSistemaVentas($pdo, 'pedidos_preparacion')
  ) {
    $selectCols[] = "COALESCE(pp.codPedido, '') AS cod_pedido";
    $joinPed = ' LEFT JOIN pedidos_preparacion pp ON pp.idPedidoPrep = bv.id_pedido_prep';
  } else {
    $selectCols[] = "'' AS cod_pedido";
  }

  $consulta = 'SELECT ' . implode(', ', $selectCols)
    . ' FROM balmanz_ventas bv'
    . $joinPed
    . ' WHERE bv.venta_id IN (' . implode(', ', $placeholders) . ')';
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
    $idPedidoPrep = (int)($row['id_pedido_prep'] ?? 0);
    $codPedido = trim((string)($row['cod_pedido'] ?? ''));
    $salida[$ventaId] = [
      'venta_id' => $ventaId,
      'numero_venta' => (int)($row['numero_venta'] ?? 0),
      'es_balmanz' => true,
      'modo_venta' => $modoVenta,
      'nombre_cliente' => $row['nombre_cliente'] ?? '',
      'id_cliente' => (int)($row['id_cliente'] ?? 0),
      'id_pedido_prep' => $idPedidoPrep,
      'cod_pedido' => $codPedido,
      'es_pedido' => $idPedidoPrep > 0 || $codPedido !== '' || (bool)preg_match('/^PED[-_]/i', $ventaId),
      'codigo_vendedor_cierre' => (string)($row['codigo_vendedor_cierre'] ?? ''),
      'id_vendedor_cierre' => (int)($row['id_vendedor_cierre'] ?? 0),
      'vendedor_cierre' => (string)($row['vendedor_cierre'] ?? ''),
      'nombre_cajero_cobro' => (string)($row['nombre_cajero_cobro'] ?? ''),
    ];
  }

  return $salida;

}

function obtenerMapaVendedoresBalmanz(PDO $pdo = null){

  static $mapa = null;
  if ($mapa !== null) {
    return $mapa;
  }

  if ($pdo === null) {
    require __DIR__ . "/conexion.php";
  }

  $mapa = [];
  if (!existeTablaSistemaVentas($pdo, 'balmanz_vendedores')) {
    return $mapa;
  }

  try {
    $stmt = $pdo->query("SELECT id_vendedor, codigo, nombre, color_hex FROM balmanz_vendedores");
    while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
      $cod = trim((string)$r['codigo']);
      $id  = (string)$r['id_vendedor'];
      $info = [
        'nombre' => trim((string)$r['nombre']),
        'color' => (string)($r['color_hex'] ?? '#2563EB'),
      ];
      if ($cod !== '') $mapa[$cod] = $info;
      if ($id !== '') $mapa['ID_' . $id] = $info;
    }
  } catch (Throwable $e) {}

  return $mapa;

}

function resolverVendedorCajeroDisplay(array $ventaRow, array $metaBalmanz = [], array $vendedoresMap = []){

  $codVend = trim((string)($metaBalmanz['codigo_vendedor_cierre'] ?? ''));
  $idVend = (int)($metaBalmanz['id_vendedor_cierre'] ?? 0);
  $nombreVendedor = '';
  $nombreCajero = trim((string)($metaBalmanz['nombre_cajero_cobro'] ?? ''));

  if ($codVend !== '' && isset($vendedoresMap[$codVend])) {
    $nombreVendedor = $vendedoresMap[$codVend]['nombre'];
  } elseif ($idVend > 0 && isset($vendedoresMap['ID_' . $idVend])) {
    $nombreVendedor = $vendedoresMap['ID_' . $idVend]['nombre'];
  } elseif (!empty($metaBalmanz['vendedor_cierre']) && $metaBalmanz['vendedor_cierre'] !== 'Mostrador Balmanz') {
    $nombreVendedor = trim((string)$metaBalmanz['vendedor_cierre']);
  } elseif (!empty($ventaRow['nombre_vendedor']) && $ventaRow['nombre_vendedor'] !== '-') {
    $nombreVendedor = trim((string)$ventaRow['nombre_vendedor']);
  }

  return [
    'vendedor' => $nombreVendedor,
    'cajero'   => $nombreCajero,
    'display'  => ($nombreVendedor !== '' && $nombreCajero !== '' && strtolower($nombreVendedor) !== strtolower($nombreCajero))
      ? ($nombreVendedor . ' (Caja: ' . $nombreCajero . ')')
      : ($nombreVendedor ?: ($nombreCajero ? ('Caja: ' . $nombreCajero) : 'Mostrador')),
  ];

}

function getVentaBalmanzMetaByCod($codVenta){

  $codVenta = trim((string)$codVenta);
  if ($codVenta === '') {
    return ventaBalmanzMetaVacia('');
  }

  $map = getBalmanzVentasMetaByCodigos([$codVenta]);
  if (isset($map[$codVenta])) {
    return $map[$codVenta];
  }

  return ventaBalmanzMetaVacia($codVenta);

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

function ventaFormatearFechaHora($fechaRaw, $conHora = true)
{
  if ($fechaRaw === null || $fechaRaw === '' || $fechaRaw === '0000-00-00' || $fechaRaw === '0000-00-00 00:00:00') {
    return '';
  }
  $timestamp = null;
  if (is_numeric($fechaRaw) && (int)$fechaRaw > 1000000000) {
    $timestamp = (int)$fechaRaw;
  } else {
    $ts = @strtotime((string)$fechaRaw);
    if ($ts !== false) {
      $timestamp = $ts;
    }
  }
  if (!$timestamp) {
    return '';
  }
  return $conHora ? date('d/m/Y H:i', $timestamp) : date('d/m/Y', $timestamp);
}

function getVentaCobroYArca($idVenta, $codVenta = '')
{
  require __DIR__ . '/conexion.php';

  $idVenta = (int)$idVenta;
  $codVenta = trim((string)$codVenta);
  $out = [
    'cajero' => '',
    'id_cajero' => 0,
    'vendedor' => '',
    'cobrado_at' => '',
    'cobrado_at_raw' => '',
    'estado_cobro' => '',
    'total_pagado' => 0.0,
    'saldo_pendiente' => 0.0,
    'pagos' => [],
    'comprobantes' => [],
    'facturas' => [],
    'origenes' => [],
  ];

  if ($idVenta <= 0) {
    return $out;
  }

  $origenes = [];
  if (existeTablaSistemaVentas($pdo, 'origenes_comprobantes')) {
    foreach ($pdo->query('SELECT idOrigenComprobante, nombre FROM origenes_comprobantes') as $row) {
      $origenes[(int)$row['idOrigenComprobante']] = (string)$row['nombre'];
    }
  }
  $out['origenes'] = $origenes;

  $bal = null;
  if ($codVenta !== '' && existeTablaSistemaVentas($pdo, 'balmanz_ventas')) {
    $st = $pdo->prepare('SELECT * FROM balmanz_ventas WHERE venta_id = :c LIMIT 1');
    $st->execute([':c' => $codVenta]);
    $bal = $st->fetch(PDO::FETCH_ASSOC) ?: null;
  }

  if (is_array($bal)) {
    $out['cajero'] = trim((string)($bal['nombre_cajero_cobro'] ?? ''));
    $out['id_cajero'] = (int)($bal['id_cajero_cobro'] ?? 0);
    $out['vendedor'] = trim((string)($bal['vendedor_cierre'] ?? ''));
    $out['cobrado_at_raw'] = (string)($bal['cobrado_at'] ?? '');
    $out['cobrado_at'] = ventaFormatearFechaHora($bal['cobrado_at'] ?? '');
    $out['estado_cobro'] = strtolower(trim((string)($bal['estado_cobro'] ?? '')));
    $out['total_pagado'] = round((float)($bal['total_pagado'] ?? 0), 2);
    $out['saldo_pendiente'] = round((float)($bal['saldo_pendiente'] ?? 0), 2);
  }

  $comprobantes = [];
  if (existeTablaSistemaVentas($pdo, 'comprobantes_pago')) {
    $st = $pdo->prepare('SELECT * FROM comprobantes_pago WHERE idVenta = :id ORDER BY COALESCE(fechaAprobacion, fechaSubida) ASC, idComprobante ASC');
    $st->execute([':id' => $idVenta]);
    $comprobantes = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
  }

  $idsUsuarios = [];
  foreach ($comprobantes as $comp) {
    $idU = (int)($comp['idUsuarioAprobador'] ?? 0);
    if ($idU > 0) {
      $idsUsuarios[$idU] = $idU;
    }
  }
  $nombresUsuario = [];
  if (!empty($idsUsuarios) && existeTablaSistemaVentas($pdo, 'usuario')) {
    $in = implode(',', array_map('intval', $idsUsuarios));
    foreach ($pdo->query("SELECT idUsuario, nombre FROM usuario WHERE idUsuario IN ($in)") as $u) {
      $nombresUsuario[(int)$u['idUsuario']] = trim((string)$u['nombre']);
    }
  }

  foreach ($comprobantes as &$comp) {
    $idOrigen = (int)($comp['idOrigenComprobante'] ?? -1);
    $datosMp = [];
    $rawMp = trim((string)($comp['datosMercadoPago'] ?? ''));
    if ($rawMp !== '') {
      $decoded = json_decode($rawMp, true);
      if (is_array($decoded)) {
        $datosMp = $decoded;
      }
    }
    $nombreMetodo = trim((string)($datosMp['metodo_nombre'] ?? ''));
    if ($nombreMetodo === '' && isset($origenes[$idOrigen])) {
      $nombreMetodo = $origenes[$idOrigen];
    }
    if ($nombreMetodo === '') {
      $nombreMetodo = 'Pago';
    }
    $idAprob = (int)($comp['idUsuarioAprobador'] ?? 0);
    $comp['_metodo'] = $nombreMetodo;
    $comp['_codigo'] = strtolower(trim((string)($datosMp['metodo_codigo'] ?? '')));
    $comp['_cajero'] = $nombresUsuario[$idAprob] ?? '';
    $comp['_hora'] = ventaFormatearFechaHora($comp['fechaAprobacion'] ?? ($comp['fechaSubida'] ?? ''));
  }
  unset($comp);
  $out['comprobantes'] = $comprobantes;

  if ($out['cajero'] === '') {
    foreach ($comprobantes as $comp) {
      if (($comp['_cajero'] ?? '') !== '') {
        $out['cajero'] = $comp['_cajero'];
        break;
      }
    }
  }
  if ($out['cobrado_at'] === '') {
    foreach ($comprobantes as $comp) {
      if (($comp['_hora'] ?? '') !== '') {
        $out['cobrado_at'] = $comp['_hora'];
        $out['cobrado_at_raw'] = (string)($comp['fechaAprobacion'] ?? ($comp['fechaSubida'] ?? ''));
        break;
      }
    }
  }

  $pagos = [];
  if ($codVenta !== '' && existeTablaSistemaVentas($pdo, 'balmanz_venta_pagos')) {
    $sqlPagos = 'SELECT vp.*';
    if (existeTablaSistemaVentas($pdo, 'balmanz_metodos_pago')) {
      $sqlPagos .= ', mp.nombre AS nombre_metodo, mp.codigo AS codigo_metodo, mp.color_hex AS color_metodo
        FROM balmanz_venta_pagos vp
        LEFT JOIN balmanz_metodos_pago mp ON mp.id_metodo_pago = vp.id_metodo_pago';
    } else {
      $sqlPagos .= ' FROM balmanz_venta_pagos vp';
    }
    $sqlPagos .= ' WHERE vp.venta_id = :c ORDER BY vp.created_at ASC, vp.id_venta_pago ASC';
    $st = $pdo->prepare($sqlPagos);
    $st->execute([':c' => $codVenta]);
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $pago) {
      $pagos[] = [
        'nombre' => (string)($pago['nombre_metodo'] ?? 'Pago'),
        'codigo' => strtolower(trim((string)($pago['codigo_metodo'] ?? ''))),
        'color' => (string)($pago['color_metodo'] ?? ''),
        'monto' => round((float)($pago['monto'] ?? 0), 2),
        'referencia' => trim((string)($pago['referencia'] ?? '')),
        'detalle' => trim((string)($pago['detalle_otro'] ?? '')),
        'estado' => strtolower(trim((string)($pago['estado'] ?? ''))),
        'hora' => ventaFormatearFechaHora($pago['created_at'] ?? ''),
        'hora_raw' => (string)($pago['created_at'] ?? ''),
        'anulado' => !empty($pago['anulado_at']),
        'anulado_por' => trim((string)($pago['anulado_por'] ?? '')),
        'id_comprobante' => (int)($pago['id_comprobante_pago'] ?? 0),
        'id_factura' => 0,
      ];
    }
  }

  if (empty($pagos) && !empty($comprobantes)) {
    foreach ($comprobantes as $comp) {
      $pagos[] = [
        'nombre' => (string)($comp['_metodo'] ?? 'Pago'),
        'codigo' => (string)($comp['_codigo'] ?? ''),
        'color' => '',
        'monto' => round((float)($comp['monto'] ?? 0), 2),
        'referencia' => trim((string)($comp['referenciaPago'] ?? '')),
        'detalle' => trim((string)($comp['observaciones'] ?? '')),
        'estado' => strtolower(trim((string)($comp['estado'] ?? ''))),
        'hora' => (string)($comp['_hora'] ?? ''),
        'hora_raw' => (string)($comp['fechaAprobacion'] ?? ($comp['fechaSubida'] ?? '')),
        'anulado' => strtolower((string)($comp['estado'] ?? '')) === 'rechazado',
        'anulado_por' => '',
        'id_comprobante' => (int)($comp['idComprobante'] ?? 0),
        'id_factura' => (int)($comp['idFacturaArca'] ?? 0),
      ];
    }
  }

  $facturas = [];
  if (existeTablaSistemaVentas($pdo, 'facturas_arca')) {
    $idsComp = array_values(array_filter(array_map(static function ($c) {
      return (int)($c['idComprobante'] ?? 0);
    }, $comprobantes)));
    $sqlFa = 'SELECT * FROM facturas_arca WHERE idVenta = :id';
    $params = [':id' => $idVenta];
    if (!empty($idsComp)) {
      $ph = [];
      foreach ($idsComp as $i => $idc) {
        $key = ':c' . $i;
        $ph[] = $key;
        $params[$key] = $idc;
      }
      $sqlFa .= ' OR idComprobante IN (' . implode(',', $ph) . ')';
    }
    $sqlFa .= ' ORDER BY COALESCE(fechaEmision, fecha) ASC, idFacturaArca ASC';
    $st = $pdo->prepare($sqlFa);
    $st->execute($params);
    $seenFa = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $fa) {
      $idFa = (int)($fa['idFacturaArca'] ?? 0);
      if ($idFa > 0 && isset($seenFa[$idFa])) {
        continue;
      }
      $seenFa[$idFa] = true;
      $facturas[] = $fa;
    }
  }
  $out['facturas'] = $facturas;

  $faByComp = [];
  $faById = [];
  foreach ($facturas as $fa) {
    $idFa = (int)($fa['idFacturaArca'] ?? 0);
    if ($idFa > 0) {
      $faById[$idFa] = $fa;
    }
    $idComp = (int)($fa['idComprobante'] ?? 0);
    if ($idComp > 0) {
      $faByComp[$idComp] = $fa;
    }
  }
  foreach ($comprobantes as $comp) {
    $idFa = (int)($comp['idFacturaArca'] ?? 0);
    $idComp = (int)($comp['idComprobante'] ?? 0);
    $fa = $faById[$idFa] ?? ($faByComp[$idComp] ?? null);
    if (!$fa) {
      continue;
    }
    foreach ($pagos as &$pago) {
      if (!empty($pago['id_factura'])) {
        continue;
      }
      $mismoComp = (int)$pago['id_comprobante'] === $idComp && $idComp > 0;
      $mismoMonto = abs((float)$pago['monto'] - (float)($comp['monto'] ?? 0)) < 0.02;
      if ($mismoComp || ($pago['id_comprobante'] <= 0 && $mismoMonto)) {
        $pago['id_factura'] = (int)$fa['idFacturaArca'];
        $pago['id_comprobante'] = $pago['id_comprobante'] > 0 ? $pago['id_comprobante'] : $idComp;
      }
    }
    unset($pago);
  }

  $out['pagos'] = $pagos;

  if ($out['total_pagado'] <= 0 && !empty($pagos)) {
    $sum = 0.0;
    foreach ($pagos as $pago) {
      if (empty($pago['anulado'])) {
        $sum += (float)$pago['monto'];
      }
    }
    $out['total_pagado'] = round($sum, 2);
  }

  if ($out['estado_cobro'] === '' && $out['total_pagado'] > 0) {
    $out['estado_cobro'] = 'pagado';
  }

  return $out;
}


 ?>