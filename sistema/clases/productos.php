<?php 

function asegurarColumnaPagoMerma() {
  static $asegurada = false;
  if ($asegurada) return;
  require __DIR__ . "/conexion.php";
  try {
    $pdo->query("SELECT pago_merma_peso FROM productos LIMIT 1");
    $asegurada = true;
  } catch (Throwable $e) {
    try {
      $pdo->query("ALTER TABLE productos ADD COLUMN pago_merma_peso TINYINT(1) NOT NULL DEFAULT 0 AFTER precioCosto");
      $pdo->query("UPDATE productos SET pago_merma_peso = 1 WHERE UPPER(nombre) LIKE '%TERNER%'");
      $asegurada = true;
    } catch (Throwable $e2) {}
  }
}

function getProductos(){

  require __DIR__ . "/conexion.php";
  
  $consulta = "select * from productos WHERE codSubProd=1";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute();
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }

function getAllProductos(){

  require __DIR__ . "/conexion.php";
  
  $consulta = "select * from productos ";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute();
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  return $resultado;
  
  
  }


  function getProductosSinSubprod(){

$data=["tienda"=>1];
$datos=consultar($data,"SELECT * FROM productos WHERE tienda=:tienda ");
return ($datos);
  
  }

function getProducto($idProducto){

  $productoArr = get('productos',$idProducto,'idProducto');
  if (is_array($productoArr) && count($productoArr) > 0) {
    return $productoArr[0];
  } else {
    return null;
  }
   
  
  }
function getProductoCodProd($idProducto){

$producto=get('productos',$idProducto,'codProd')[0];
return $producto;
   
  
  }

  function getStockProducto($idProducto){
$data=["idProducto"=>$idProducto];
$consulta="SELECT * FROM producto_stock WHERE idProducto=:idProducto AND vendido=0 ORDER BY idProductoStock ASC";

$producto=consultar($data, $consulta);
return $producto;
   
  
  }

    function getStockGeneral(){
//$data=["vendido"=>$idProducto];
$consulta="SELECT * FROM producto_stock ps INNER JOIN productos prod ON ps.idProducto=prod.idProducto WHERE vendido=0 ORDER BY idProductoStock ASC";

$producto=consultarNoData($consulta);

return $producto;
   
  
  }

  /**
   * Devuelve el stock por pieza incluyendo disponibles y vendidos
   * (sin filtrar por 'vendido'). Útil para vistas generales con estado.
   */
  function getStockGeneralAll(){
    $consulta = "SELECT * FROM producto_stock ps INNER JOIN productos prod ON ps.idProducto=prod.idProducto ORDER BY idProductoStock ASC";
    $producto = consultarNoData($consulta);
    return $producto;
  }


function getProductoStock($idProductoStock){
$producto=get('producto_stock',$idProductoStock,'idProductoStock');
return $producto;
}

/**
 * Verifica si un producto tiene stock disponible
 * @param int $idProducto
 * @return bool
 */
function tieneStockDisponible($idProducto){
    $producto = getProducto($idProducto);
    
    // Si usa stock por pieza
    if ($producto['stockPieza']) {
        $stockPiezas = getStockProducto($idProducto);
        return count($stockPiezas) > 0;
    }
    
    // Si usa stock normal
    return $producto['stock'] > 0;
}

/**
 * Obtiene la cantidad de stock disponible
 * @param int $idProducto
 * @return int|float
 */
function getCantidadStockDisponible($idProducto){
    $producto = getProducto($idProducto);
    
    // Si usa stock por pieza
    if ($producto['stockPieza']) {
        $stockPiezas = getStockProducto($idProducto);
        return count($stockPiezas);
    }
    
    // Si usa stock normal
    return $producto['stock'];
}

/**
 * Verifica si hay suficiente stock para la cantidad solicitada
 * @param int $idProducto
 * @param float $cantidad
 * @param int $idProductoStock (opcional, para stock por pieza)
 * @return bool
 */
function verificarStockSuficiente($idProducto, $cantidad, $idProductoStock = null){
    $producto = getProducto($idProducto);
    
    // Si usa stock por pieza
    if ($producto['stockPieza'] && $idProductoStock) {
        $pieza = getProductoStock($idProductoStock);
        return count($pieza) > 0 && $pieza[0]['vendido'] == 0;
    }
    
    // Si usa stock normal
    return $producto['stock'] >= $cantidad;
}

/**
 * Verifica si un producto debería aparecer en la tienda
 * Chequea todas las condiciones necesarias
 * @param int $idProducto
 * @return array ['mostrar' => bool, 'problemas' => array]
 */
function verificarProductoParaTienda($idProducto){
    $producto = getProducto($idProducto);
    $problemas = [];
    
    // Verificar que existe
    if (!$producto) {
        return ['mostrar' => false, 'problemas' => ['Producto no existe']];
    }
    
    // Verificar tienda habilitada
    if ($producto['tienda'] != 1) {
        $problemas[] = 'Tienda no habilitada (tienda=0)';
    }
    
    // Verificar producto activo
    if ($producto['activo'] != 1) {
        $problemas[] = 'Producto inactivo (activo=0)';
    }
    
    // Verificar categorías asignadas
    $categorias = getCategoriasProducto($idProducto);
    if (count($categorias) == 0) {
        $problemas[] = 'Sin categorías asignadas en producto_categoria';
    }
    
    // Verificar precio
    if ($producto['precioMayorista'] <= 0 && $producto['precioUsdMayorista'] <= 0) {
        $problemas[] = 'Sin precio configurado';
    }
    
    return [
        'mostrar' => count($problemas) == 0,
        'problemas' => $problemas
    ];
}

  function getProductosIdMarca($idMarca){
$data=["idMarca"=>$idMarca];
$datos=consultar($data,"SELECT * FROM productos WHERE tienda=1 AND idMarca=:idMarca");
return ($datos);

   
  
  }  

  function getProductosAndSubIdMarca($idMarca){
$data=["idMarca"=>$idMarca];
$datos=get("productos");
return ($datos);

   
  
  }

function getProductoCodebar($cb){

$producto=get('productos',$cb,'cb');
 if (count($producto)==1) {
  return $producto[0];
 }

   
  
  }


function getProductosDestacados(){
$data=["activo"=>1];
$consulta='SELECT * FROM productos pr WHERE pr.destacado > 0 AND pr.activo = :activo';

$datos=consultar($data,$consulta); //  
return ($datos);
}


function getAllVariacionesProducto($codProd){
$data=["codProd"=>$codProd];
$consulta="SELECT * FROM productos WHERE codProd=:codProd ORDER BY codSubProd ASC";

return consultar($data, $consulta);
   
  
  }

  function getVariacionesProducto($codProd){
$data=["codProd"=>$codProd];
$consulta="SELECT * FROM productos WHERE codProd=:codProd AND (precioMayorista>0 or precioUsdMayorista>0) AND stock>0 and activo >0 ORDER BY codSubProd ASC";

return consultar($data, $consulta);
   
  
  }


function getProductoByCodProdAndCodSubProd($codProd, $codSubProd){
  $data=["codProd"=>$codProd, "codSubProd"=>$codSubProd];

 

 $consulta = 'SELECT * FROM productos WHERE codProd=:codProd AND codSubProd=:codSubProd';

  
  return  consultar($data, $consulta);

}

function getProductoByCodProdAndCodSubProdAndidMarca($codProd, $codSubProd, $idMarca){
  $data=["codProd"=>$codProd, "codSubProd"=>$codSubProd, "idMarca"=>$idMarca];

 


 $consulta = 'SELECT * FROM productos WHERE codProd=:codProd AND codSubProd=:codSubProd AND idMarca=:idMarca';

  
  return  consultar($data, $consulta);

}



function altaProducto($tipoOp, $nombre, $descripcionCorta, $descripcion, $activo, $precio, $stock, $idProducto=null, $cb='', $codProd=0, $idUnidad=1, $pesoPorUnidad=0.0, $pagoMermaPeso=0){ 
  /* el tipo de operacion es 1 para realizar un insert, y un 0 para realizar un update */
  require __DIR__ . "/conexion.php";
  $data=[
    "descripcion"=> $descripcion,
    "nombre"=> $nombre,
    "descripcionCorta"=>$descripcionCorta,
    "activo"=>$activo,
    "precio"=>$precio,
    "stock"=>$stock,
    "idUnidad"=>(int)$idUnidad > 0 ? (int)$idUnidad : 1,
    "peso_por_unidad"=>round(max(0, (float)$pesoPorUnidad), 3),
    "pago_merma_peso"=>(int)$pagoMermaPeso
  ];
  if ($cb !== '') {
    $data['cb'] = trim((string)$cb);
  }
  if ($codProd > 0) {
    $data['codProd'] = (int)$codProd;
  }
  if($tipoOp){
    $consulta=insertarOActualizar($data,'productos'); //esto inserta
  }
  else{
    $consulta=insertarOActualizar($data,'productos', "idProducto", $idProducto); //esto actualiza
  }

  return $consulta;
}


function updatePrecioMinoristaProducto($idProducto, $precio){
  $idProducto = (int)$idProducto;
  $precio = round((float)$precio, 2);
  if ($idProducto <= 0) {
    return 0;
  }
  if (function_exists('registrarCambioPrecio')) {
    registrarCambioPrecio($idProducto, ['precio' => $precio], 'Edición rápida (Tabla Productos)');
  }
  $data = ['precio' => $precio];
  $resul = insertarOActualizar($data, 'productos', 'idProducto', $idProducto);
  $producto = getProducto($idProducto);
  if (empty($producto) || empty($producto['codProd'])) {
    return $resul;
  }
  $variaciones = getAllVariacionesProducto($producto['codProd']);
  foreach ($variaciones as $value) {
    $idVar = (int)($value['idProducto'] ?? 0);
    if ($idVar <= 0 || $idVar === $idProducto) {
      continue;
    }
    if (function_exists('registrarCambioPrecio')) {
      registrarCambioPrecio($idVar, ['precio' => $precio], 'Variación producto (Tabla Productos)');
    }
    insertarOActualizar(['precio' => $precio], 'productos', 'idProducto', $idVar);
  }
  return $resul;
}

function updatePrecioProducto($idProducto, $precioMayorista){
  $idProducto = (int)$idProducto;
  $precioMayorista = round((float)$precioMayorista, 2);
  if (function_exists('registrarCambioPrecio')) {
    registrarCambioPrecio($idProducto, ['precioMayorista' => $precioMayorista], 'Edición rápida precio mayorista');
  }
  $data=['precioMayorista'=>$precioMayorista];
  $resul=insertarOActualizar($data, 'productos', 'idProducto', $idProducto);
  //actualizamos las variaciones
  $producto=getProducto($idProducto);
  if (empty($producto) || empty($producto['codProd'])) {
    return $resul;
  }
  $variaciones=getAllVariacionesProducto($producto['codProd']);

  foreach ($variaciones as $key => $value) {
    $idVar = (int)($value['idProducto'] ?? 0);
    if ($idVar <= 0 || $idVar === $idProducto) {
      continue;
    }
    if (function_exists('registrarCambioPrecio')) {
      registrarCambioPrecio($idVar, ['precioMayorista' => $precioMayorista], 'Variación precio mayorista');
    }
    $data=['precioMayorista'=>$precioMayorista];
    $resul2=insertarOActualizar($data, 'productos', 'idProducto', $idVar);
  }
  return($resul);
}

function updatePrecioProductoUsd($idProducto, $precioUsdMayorista){

  $data=['precioUsdMayorista'=>$precioUsdMayorista];
$resul=insertarOActualizar($data, 'productos', 'idProducto', $idProducto);
//actualizamos las variaciones
$producto=getProducto($idProducto);


$variaciones=getAllVariacionesProducto($producto['codProd']);

foreach ($variaciones as $key => $value) {
 
 $data=['precioUsdMayorista'=>$_POST['precioUsdMayorista']];
$resul2=insertarOActualizar($data, 'productos', 'idProducto', $value['idProducto']);
}
return($resul);
}//function updatePrecioProductoUsd($idProducto, $precioUsdMayorista){

function updateBultoProducto($idProducto, $bulto){

  $data=['bulto'=>$bulto, 'idProducto'=>$idProducto];
$resul=insertarOActualizar($data, 'productos', 'idProducto', $idProducto);
//actualizamos las variaciones
$producto=getProducto($idProducto);


$variaciones=getAllVariacionesProducto($producto['codProd']);

foreach ($variaciones as $key => $value) {
 
 $data=['bulto'=>$bulto];
$resul2=insertarOActualizar($data, 'productos', 'idProducto', $value['idProducto']);
}
return($resul);
}

function getFotosProducto($idProducto){

  require __DIR__ . "/conexion.php";
  $data=["idProducto"=>$idProducto];
  $consulta = "select * from producto_foto WHERE idProducto=:idProducto";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  if (count($resultado)>0) {
    return $resultado;
  }
  else{
    return array( ["nombre"=>"default.png"]);
  }
  
  
  
  }


  function getFotosProductoNoDefault($idProducto){

  require __DIR__ . "/conexion.php";
  $data=["idProducto"=>$idProducto];
  $consulta = "select * from producto_foto WHERE idProducto=:idProducto";
  
  $comando = $pdo->prepare($consulta);
  
  $comando->execute($data);
  $cuenta_col = $comando->columnCount();
  
  $resultado = $comando->fetchAll(PDO::FETCH_ASSOC);
  // Imprimir en pantalla
  
    return $resultado;
  
  
  
  
  
  }

  function setProductoActivo($activo, $idProducto){
    $data=["activo"=>$activo];
    insertarOActualizar($data,'productos', "idProducto", $idProducto);
  }


  function setProductoDestacado($destacado, $idProducto){
    $data=["destacado"=>$destacado];
    insertarOActualizar($data,'productos', "idProducto", $idProducto);
  }

  function asegurarColumnaProductoTv(){
    require __DIR__ . "/conexion.php";

    $stmt = $pdo->query("SHOW COLUMNS FROM productos LIKE 'en_tv'");
    $existe = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$existe) {
      $pdo->exec("ALTER TABLE productos ADD COLUMN en_tv TINYINT(1) NOT NULL DEFAULT 0 AFTER destacado");
    }
  }

  function asegurarColumnaAlicuotaIva(){
    asegurarColumnasPreciosProducto();
  }

  function asegurarColumnasPreciosProducto(){
    static $asegurado = false;
    if ($asegurado) {
      return;
    }

    require __DIR__ . "/conexion.php";

    $columnas = [
      'diasVencimiento' => 'INT(11) NOT NULL DEFAULT 0',
      'diasConsumirPreferentemente' => 'INT(11) NOT NULL DEFAULT 0',
      'unidadesMayorista1' => 'DECIMAL(12,3) NOT NULL DEFAULT 0',
      'precioMayorista1' => 'DECIMAL(12,2) NOT NULL DEFAULT 0',
      'unidadesMayorista2' => 'DECIMAL(12,3) NOT NULL DEFAULT 0',
      'precioMayorista2' => 'DECIMAL(12,2) NOT NULL DEFAULT 0',
      'unidadesMayorista3' => 'DECIMAL(12,3) NOT NULL DEFAULT 0',
      'precioMayorista3' => 'DECIMAL(12,2) NOT NULL DEFAULT 0',
      'precioOferta' => 'DECIMAL(12,2) NOT NULL DEFAULT 0',
      'alicuota_iva' => 'DECIMAL(5,2) NOT NULL DEFAULT 10.50',
    ];

    foreach ($columnas as $columna => $definicion) {
      $stmt = $pdo->query("SHOW COLUMNS FROM productos LIKE " . $pdo->quote($columna));
      $existe = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : false;
      if (!$existe) {
        $pdo->exec("ALTER TABLE productos ADD COLUMN `$columna` $definicion");
      }
    }

    $asegurado = true;
  }

  function setProductoEnTv($enTv, $idProducto){
    asegurarColumnaProductoTv();
    $data=["en_tv" => ((int)$enTv > 0 ? 1 : 0)];
    insertarOActualizar($data,'productos', "idProducto", $idProducto);
  }

function setProductoTienda($tienda, $idProducto){
    $data=["tienda"=>$tienda];
    insertarOActualizar($data,'productos', "idProducto", $idProducto);
  }



function borraProducto($idProducto){

$fotos=getFotosProducto($idProducto);

foreach ($fotos as $key => $value) {

 borraFoto('producto_foto',  $value['idProductoFoto'], 'idProductoFoto');
}

$data=['idProducto'=>$idProducto];
$consulta=consultar($data, 'delete from productos where idProducto=:idProducto');
return $consulta;
//return(borrar($_POST['idProducto'], 'productos','idProducto'));


}

function insertaProductosDesdeExcel($hojaActual, $idMarca){
  $idMarca=$_SESSION['tmpMarca'];
$i=0;
$limite=0;
$existentes=0;
$agregados=0;
$actualizados=0;
$agregadosArr=[];
$actualizadosArr=[];
$ignoradosArr=[];
foreach ($hojaActual as $key => $fila) {

if ($key==1) {

} else if ($key>2){
  

$existente='';
//tema producto

$codProd=$fila[7];
$codSubProd=$fila[8];
$producto=getProductoByCodProdAndCodSubProdAndidMarca($codProd, $codSubProd, $idMarca);
  $errTr="bg-danger";
   $existente='Inexistente';


if (count($producto)==1) {


$idProducto=$producto[0]['idProducto'];

$categoriaTmp=getCategoriaByTextAndMarca($fila[2], $idMarca);
$categoriaSubTmp= getCategoriaSubByTextAndMarca($fila[3], $idMarca);


$idCategoria=0;
$idCategoriaSub=0;
if (!empty($fila[7]) && is_numeric($fila[7]) ) {

$idCategoria=$categoriaTmp[0]['idCategoria'];
if (empty($categoriaSubTmp)) {
  $idCategoriaSub=$idCategoria;
}else{
  $idCategoriaSub=$categoriaSubTmp[0]['idCategoria'];
}
}


 $data=['orden'=>$fila[0], 'idMarca'=>$idMarca,'nombre'=>$fila[5],'detalle'=>$fila[6],'idCategoria'=>$idCategoria, 'idCategoriaPadre'=>$idCategoriaSub, 'codProd'=>$fila[7], 'codSubProd'=>$fila[8], 'cb'=>$fila[9], 'destacado'=>$fila[10] , 'precioMayorista'=>$fila[11], 'precio'=>$fila[12], 'precioUsdMayorista'=>$fila[14], 'precioUsdMinorista'=>$fila[15], 'bulto'=>$fila[17] ];
$resul=insertarOActualizar($data, 'productos','idProducto', $idProducto);

if ($resul>0) {
array_push($actualizadosArr, ['NombreProducto'=>$fila[5],'descripcion'=>$fila[6]] );
}




//print_r($producto);
  $existentes++;
  $existente='Existente';
$errTr="bg-success";
//echo "<br>";
}
else{ //si el producto no existe...


$categoriaTmp=getCategoriaByTextAndMarca($fila[2], $idMarca);
$categoriaSubTmp= getCategoriaSubByTextAndMarca($fila[3], $idMarca);





if (!empty($fila[7]) && is_numeric($fila[7]) ) {
$codProd=$fila[7];
$codSubProd=$fila[8];
$idCategoria=$categoriaTmp[0]['idCategoria'];
if (empty($categoriaSubTmp)) {
  $idCategoriaSub=$idCategoria;
}else{
  $idCategoriaSub=$categoriaSubTmp[0]['idCategoria'];
}
;
  $data=['orden'=>$fila[0], 'idMarca'=>$idMarca,'nombre'=>$fila[5],'detalle'=>$fila[6],'idCategoria'=>$idCategoria, 'idCategoriaPadre'=>$idCategoriaSub, 'codProd'=>$fila[7], 'codSubProd'=>$fila[8], 'cb'=>$fila[9], 'destacado'=>$fila[10] , 'precioMayorista'=>$fila[11], 'precio'=>$fila[12], 'precioUsdMayorista'=>$fila[14], 'precioUsdMinorista'=>$fila[15] ];
insertarOActualizar($data, 'productos');
array_push($agregadosArr, ['NombreProducto'=>$fila[5],'descripcion'=>$fila[6]] );

$agregados++;


}
else{
  //array_push($ignoradosArr, $fila );
 
}


}
      //fin tema producto





      
      
}


$i++;
/*LIMITADOR*/
$if=$i>$limite;
if ($limite==0) {
  $if= 0;
}

if ($if) {
  break;
}
/*FIN LIMITADOR*/
} // foreach ($hojaActual as $key => $fila) {


return (["agregados"=>$agregadosArr, "ignorados"=>$ignoradosArr, "actualizados"=>$actualizadosArr]);


} 



function getCategoriasFaltantes($idProducto, $idMarca){






  $data=["idProducto"=>$idProducto];
//$consulta ="SELECT * from categorias WHERE not exists ( SELECT * from producto_categoria WHERE categorias.idCategoria=producto_categoria.idCategoria AND producto_categoria.idProducto='$idProducto')";
 $consulta = "SELECT * FROM categorias cat WHERE NOT EXISTS ( SELECT * FROM producto_categoria pc WHERE cat.idCategoria=pc.idCategoria AND pc.idProducto=:idProducto) ORDER BY cat.idMarca";

  
  return  consultar($data, $consulta);


}

function getCategoriasQueTiene($idProducto){






  $data=["idProducto"=>$idProducto];
//$consulta ="SELECT * from categorias WHERE not exists ( SELECT * from producto_categoria WHERE categorias.idCategoria=producto_categoria.idCategoria AND producto_categoria.idProducto='$idProducto')";
 $consulta = "SELECT * FROM producto_categoria pc INNER JOIN categorias cat ON pc.idCategoria=cat.idCategoria WHERE pc.idProducto=:idProducto ";

  
  return  consultar($data, $consulta);


}


//function insertaProductosDesdeExcel($hojaActual){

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

/**
 * ========================================
 * FUNCIONES PARA SISTEMA DE REPARTO
 * ========================================
 */

/**
 * Cargar stock a un vehículo
 * Descuenta del stock central y registra en stock_vehiculo
 * 
 * @param int $idVehiculo ID del vehículo
 * @param int $idProducto ID del producto
 * @param float $cantidad Cantidad a cargar
 * @param int $idUsuario Usuario que realiza la carga
 * @param int $idProductoStock (Opcional) ID de pieza específica si es stock por pieza
 * @return array ['exito' => bool, 'mensaje' => string, 'idStockVehiculo' => int]
 */
function cargarStockVehiculo($idVehiculo, $idProducto, $cantidad, $idUsuario, $idProductoStock = null) {
    require($GLOBALS["path"]."/sistema/clases/conexion.php");
    
    try {
        $pdo->beginTransaction();
        
        // 1. Validar que el producto exista y tenga stock
        $producto = get('productos', $idProducto, 'idProducto');
        if (empty($producto)) {
            return ['exito' => false, 'mensaje' => 'Producto no encontrado'];
        }
        $producto = $producto[0];
        
        // 2. Si es stock por pieza (idProductoStock existe)
        if ($idProductoStock !== null) {
            $pieza = get('producto_stock', $idProductoStock, 'idProductoStock');
            if (empty($pieza)) {
                return ['exito' => false, 'mensaje' => 'Pieza no encontrada'];
            }
            $pieza = $pieza[0];
            
            // Validar que la pieza no esté vendida
            if ($pieza['vendido'] == 1) {
                return ['exito' => false, 'mensaje' => 'Esta pieza ya fue vendida'];
            }
            
            $cantidad = $pieza['unidades']; // La cantidad es el peso de la pieza
            $precio = $producto['precioMayorista'] ?? 0;
            
            // Marcar la pieza como vendida (asignada a vehículo)
            $updatePieza = $pdo->prepare("UPDATE producto_stock SET vendido = 1 WHERE idProductoStock = :id");
            $updatePieza->execute(['id' => $idProductoStock]);
            
        } else {
            // Stock normal (no por pieza)
            if ($producto['stock'] < $cantidad) {
                return ['exito' => false, 'mensaje' => 'Stock insuficiente. Disponible: ' . $producto['stock']];
            }
            
            $precio = $producto['precioMayorista'] ?? 0;
            
            // Descontar del stock central
            $updateStock = $pdo->prepare("UPDATE productos SET stock = stock - :cantidad WHERE idProducto = :id");
            $updateStock->execute(['cantidad' => $cantidad, 'id' => $idProducto]);
        }
        
        // 3. Insertar en stock_vehiculo
    $insertStock = $pdo->prepare("
      INSERT INTO stock_vehiculo 
      (idVehiculo, idProducto, idProductoStock, unidades, precio, vendido, detalle) 
      VALUES 
      (:idVehiculo, :idProducto, :idProductoStock, :unidades, :precio, 0, '')
    ");
        
        $insertStock->execute([
            'idVehiculo' => $idVehiculo,
            'idProducto' => $idProducto,
            'idProductoStock' => $idProductoStock,
            'unidades' => $cantidad,
      'precio' => $precio
        ]);
        
        $idStockVehiculo = $pdo->lastInsertId();
        
        // 4. Registrar movimiento en tabla de trazabilidad
        $insertMovimiento = $pdo->prepare("
            INSERT INTO movimientos_vehiculo 
            (idVehiculo, idProducto, idProductoStock, tipo, cantidad, precio, idUsuario, fecha) 
            VALUES 
            (:idVehiculo, :idProducto, :idProductoStock, 'carga', :cantidad, :precio, :idUsuario, NOW())
        ");
        
        $insertMovimiento->execute([
            'idVehiculo' => $idVehiculo,
            'idProducto' => $idProducto,
            'idProductoStock' => $idProductoStock,
            'cantidad' => $cantidad,
            'precio' => $precio,
            'idUsuario' => $idUsuario
        ]);
        
        $pdo->commit();
        
        return [
            'exito' => true, 
            'mensaje' => 'Stock cargado exitosamente al vehículo',
            'idStockVehiculo' => $idStockVehiculo
        ];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['exito' => false, 'mensaje' => 'Error al cargar stock: ' . $e->getMessage()];
    }
}

/**
 * Devolver stock de un vehículo al depósito central
 * Incrementa el stock central y elimina de stock_vehiculo
 * 
 * @param int $idStockVehiculo ID del registro en stock_vehiculo
 * @param int $idUsuario Usuario que realiza la devolución
 * @param string $nota Nota opcional sobre la devolución
 * @return array ['exito' => bool, 'mensaje' => string]
 */
function devolverStockVehiculo($idStockVehiculo, $idUsuario, $nota = '') {
    require($GLOBALS["path"]."/sistema/clases/conexion.php");
    
    try {
        $pdo->beginTransaction();
        
        // 1. Obtener datos del stock en vehículo
        $stockVehiculo = get('stock_vehiculo', $idStockVehiculo, 'idStockVehiculo');
        if (empty($stockVehiculo)) {
            return ['exito' => false, 'mensaje' => 'Stock de vehículo no encontrado'];
        }
        $stockVehiculo = $stockVehiculo[0];
        
        // 2. Validar que no esté vendido
        if ($stockVehiculo['vendido'] == 1) {
            return ['exito' => false, 'mensaje' => 'Este stock ya fue vendido, no se puede devolver'];
        }
        
        $idVehiculo = $stockVehiculo['idVehiculo'];
        $idProducto = $stockVehiculo['idProducto'];
        $idProductoStock = $stockVehiculo['idProductoStock'];
        $cantidad = $stockVehiculo['unidades'];
        $precio = $stockVehiculo['precio'];
        
        // 3. Si es stock por pieza, marcar como no vendida
        if ($idProductoStock !== null) {
            $updatePieza = $pdo->prepare("UPDATE producto_stock SET vendido = 0 WHERE idProductoStock = :id");
            $updatePieza->execute(['id' => $idProductoStock]);
        } else {
            // Stock normal: devolver al stock central
            $updateStock = $pdo->prepare("UPDATE productos SET stock = stock + :cantidad WHERE idProducto = :id");
            $updateStock->execute(['cantidad' => $cantidad, 'id' => $idProducto]);
        }
        
        // 4. Eliminar de stock_vehiculo
        $deleteStock = $pdo->prepare("DELETE FROM stock_vehiculo WHERE idStockVehiculo = :id");
        $deleteStock->execute(['id' => $idStockVehiculo]);
        
        // 5. Registrar movimiento de devolución
        $insertMovimiento = $pdo->prepare("
            INSERT INTO movimientos_vehiculo 
            (idVehiculo, idProducto, idProductoStock, tipo, cantidad, precio, idUsuario, fecha, nota) 
            VALUES 
            (:idVehiculo, :idProducto, :idProductoStock, 'devolucion', :cantidad, :precio, :idUsuario, NOW(), :nota)
        ");
        
        $insertMovimiento->execute([
            'idVehiculo' => $idVehiculo,
            'idProducto' => $idProducto,
            'idProductoStock' => $idProductoStock,
            'cantidad' => $cantidad,
            'precio' => $precio,
            'idUsuario' => $idUsuario,
            'nota' => $nota
        ]);
        
        $pdo->commit();
        
        return ['exito' => true, 'mensaje' => 'Stock devuelto exitosamente al depósito'];
        
    } catch (Exception $e) {
        $pdo->rollBack();
        return ['exito' => false, 'mensaje' => 'Error al devolver stock: ' . $e->getMessage()];
    }
}

/**
 * Obtener stock disponible de un vehículo
 * 
 * @param int $idVehiculo ID del vehículo
 * @return array Lista de productos con stock disponible
 */
function getStockDisponibleVehiculo($idVehiculo) {
    require($GLOBALS["path"]."/sistema/clases/conexion.php");
    
    $query = $pdo->prepare("
        SELECT sv.*, p.nombre, p.descripcion, p.precio as precioActual
        FROM stock_vehiculo sv
        INNER JOIN productos p ON sv.idProducto = p.idProducto
        WHERE sv.idVehiculo = :idVehiculo 
        AND sv.vendido = 0
        ORDER BY sv.idStockVehiculo DESC
    ");
    
    $query->execute(['idVehiculo' => $idVehiculo]);
    return $query->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Validar si hay stock suficiente en el vehículo para vender
 * 
 * @param int $idVehiculo ID del vehículo
 * @param int $idProducto ID del producto
 * @param float $cantidad Cantidad a vender
 * @return array ['disponible' => bool, 'stockActual' => float]
 */
function validarStockVehiculo($idVehiculo, $idProducto, $cantidad) {
    require($GLOBALS["path"]."/sistema/clases/conexion.php");
    
    $query = $pdo->prepare("
        SELECT SUM(unidades) as total 
        FROM stock_vehiculo 
        WHERE idVehiculo = :idVehiculo 
        AND idProducto = :idProducto 
        AND vendido = 0
    ");
    
    $query->execute([
        'idVehiculo' => $idVehiculo,
        'idProducto' => $idProducto
    ]);
    
    $result = $query->fetch(PDO::FETCH_ASSOC);
    $stockActual = $result['total'] ?? 0;
    
    return [
        'disponible' => ($stockActual >= $cantidad),
        'stockActual' => $stockActual
    ];
}

/**
 * Obtener movimientos (historial) de un vehículo
 * 
 * @param int $idVehiculo ID del vehículo
 * @param string $fechaDesde Fecha desde (opcional)
 * @param string $fechaHasta Fecha hasta (opcional)
 * @return array Lista de movimientos
 */
function getMovimientosVehiculo($idVehiculo, $fechaDesde = null, $fechaHasta = null) {
    require($GLOBALS["path"]."/sistema/clases/conexion.php");

  $params = ['idVehiculo' => $idVehiculo];

  $condicionesMovimientos = ["mv.idVehiculo = :idVehiculo"];
  $condicionesVentas = ["vc.idVehiculo = :idVehiculo"];

  if ($fechaDesde) {
    $condicionesMovimientos[] = "mv.fecha >= :fechaDesde";
    $condicionesVentas[] = "vc.fecha >= :fechaDesde";
    $params['fechaDesde'] = $fechaDesde;
  }

  if ($fechaHasta) {
    $condicionesMovimientos[] = "mv.fecha <= :fechaHasta";
    $condicionesVentas[] = "vc.fecha <= :fechaHasta";
    $params['fechaHasta'] = $fechaHasta;
  }

  $sql = "
    SELECT *
    FROM (
      SELECT 
        mv.fecha,
        CONVERT(COALESCE(mv.tipo, '') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS tipo,
        CONVERT(COALESCE(p.nombre, 'Producto') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS nombreProducto,
        CONVERT('' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS codigoProducto,
        COALESCE(mv.cantidad, 0) AS cantidad,
        COALESCE(mv.precio, 0) AS precio,
        COALESCE(mv.cantidad, 0) * COALESCE(mv.precio, 0) AS subtotal,
        CONVERT(COALESCE(u.nombre, '') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS nombreUsuario,
        CONVERT(COALESCE(mv.nota, '') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS nota,
        0 AS idVentaConductor,
        CONVERT('' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS cliente,
        0 AS totalVenta,
        CONVERT('' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS formaCobro,
        0 AS montoCobrar,
        0 AS montoCobrado,
        CONVERT('' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS estadoEntrega,
        CONVERT('' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS entregadoAt,
        CONVERT('' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS cobradoAt,
        CONVERT('' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS rendidoAt,
        0 AS numeroVentaBalmanz,
        CONVERT('' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ventaIdBalmanz,
        CONVERT('' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS origen,
        0 AS detalleVentaId,
        CONVERT(CONCAT('mov-', mv.idMovimiento) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ordenMovimiento
      FROM movimientos_vehiculo mv
      LEFT JOIN productos p ON mv.idProducto = p.idProducto
      LEFT JOIN usuario u ON mv.idUsuario = u.idUsuario
      WHERE " . implode(' AND ', $condicionesMovimientos) . "

      UNION ALL

      SELECT
        vc.fecha,
        CONVERT('venta' USING utf8mb4) COLLATE utf8mb4_unicode_ci AS tipo,
        CONVERT(COALESCE(NULLIF(dvc.nombre_producto, ''), p.nombre, 'Pedido') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS nombreProducto,
        CONVERT(COALESCE(dvc.codigo_producto, '') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS codigoProducto,
        COALESCE(dvc.cantidad, 0) AS cantidad,
        COALESCE(dvc.precio, 0) AS precio,
        COALESCE(dvc.subtotal, COALESCE(dvc.cantidad, 0) * COALESCE(dvc.precio, 0)) AS subtotal,
        CONVERT(COALESCE(u.nombre, '') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS nombreUsuario,
        CONVERT(COALESCE(NULLIF(vc.nota, ''), CONCAT('Pedido #', vc.idVentaConductor)) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS nota,
        COALESCE(vc.idVentaConductor, 0) AS idVentaConductor,
        CONVERT(COALESCE(NULLIF(vc.cliente, ''), 'Cliente directo') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS cliente,
        COALESCE(vc.total, 0) AS totalVenta,
        CONVERT(COALESCE(vc.forma_cobro, '') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS formaCobro,
        COALESCE(vc.monto_cobrar, 0) AS montoCobrar,
        COALESCE(vc.monto_cobrado, 0) AS montoCobrado,
        CONVERT(COALESCE(vc.estado_entrega, '') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS estadoEntrega,
        CONVERT(COALESCE(DATE_FORMAT(vc.entregado_at, '%Y-%m-%d %H:%i:%s'), '') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS entregadoAt,
        CONVERT(COALESCE(DATE_FORMAT(vc.cobrado_at, '%Y-%m-%d %H:%i:%s'), '') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS cobradoAt,
        CONVERT(COALESCE(DATE_FORMAT(vc.rendido_at, '%Y-%m-%d %H:%i:%s'), '') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS rendidoAt,
        COALESCE(vc.numero_venta_balmanz, 0) AS numeroVentaBalmanz,
        CONVERT(COALESCE(vc.venta_id_balmanz, '') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ventaIdBalmanz,
        CONVERT(COALESCE(vc.origen, '') USING utf8mb4) COLLATE utf8mb4_unicode_ci AS origen,
        COALESCE(dvc.idDetalleVentaConductor, 0) AS detalleVentaId,
        CONVERT(CONCAT('venta-', vc.idVentaConductor, '-', dvc.idDetalleVentaConductor) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ordenMovimiento
      FROM ventas_chofer vc
      INNER JOIN detalle_venta_chofer dvc ON dvc.idVentaConductor = vc.idVentaConductor
      LEFT JOIN productos p ON p.idProducto = dvc.idProducto
      LEFT JOIN usuario u ON u.idUsuario = vc.idUsuarioChofer
      WHERE " . implode(' AND ', $condicionesVentas) . "
    ) historial
    ORDER BY fecha DESC, ordenMovimiento DESC";

  $query = $pdo->prepare($sql);
  $query->execute($params);

  return $query->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Obtener estadísticas de un vehículo
 * 
 * @param int $idVehiculo ID del vehículo
 * @return array Estadísticas completas
 */
function getEstadisticasVehiculo($idVehiculo) {
    require($GLOBALS["path"]."/sistema/clases/conexion.php");
    
    // Stock actual
    $queryStock = $pdo->prepare("
        SELECT 
            COUNT(DISTINCT idProducto) as productosUnicos,
            SUM(unidades) as totalKg,
            SUM(unidades * precio) as valorStock
        FROM stock_vehiculo 
        WHERE idVehiculo = :idVehiculo AND vendido = 0
    ");
    $queryStock->execute(['idVehiculo' => $idVehiculo]);
    $stock = $queryStock->fetch(PDO::FETCH_ASSOC);
    
  // Ventas del chofer (desde ventas_conductor)
    $queryVentasHoy = $pdo->prepare("
        SELECT COUNT(*) as ventasHoy, SUM(total) as totalHoy
  FROM ventas_chofer 
        WHERE idVehiculo = :idVehiculo 
        AND DATE(fecha) = CURDATE()
    ");
    $queryVentasHoy->execute(['idVehiculo' => $idVehiculo]);
    $ventasHoy = $queryVentasHoy->fetch(PDO::FETCH_ASSOC);
    
    // Ventas del mes
    $queryVentasMes = $pdo->prepare("
        SELECT COUNT(*) as ventasMes, SUM(total) as totalMes
  FROM ventas_chofer 
        WHERE idVehiculo = :idVehiculo 
        AND MONTH(fecha) = MONTH(CURDATE())
        AND YEAR(fecha) = YEAR(CURDATE())
    ");
    $queryVentasMes->execute(['idVehiculo' => $idVehiculo]);
    $ventasMes = $queryVentasMes->fetch(PDO::FETCH_ASSOC);

    $queryPedidos = $pdo->prepare("SELECT COUNT(*) as cantidad FROM ventas_chofer WHERE idVehiculo = :idVehiculo");
    $queryPedidos->execute(['idVehiculo' => $idVehiculo]);
    $pedidos = $queryPedidos->fetch(PDO::FETCH_ASSOC);
    
    return [
        'stock' => $stock,
        'ventasHoy' => $ventasHoy,
      'ventasMes' => $ventasMes,
      'pedidos' => $pedidos
    ];
}


 ?>
