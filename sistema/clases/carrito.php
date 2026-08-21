<?php 



function getCarritosAbandonados(){
  return (consultarNoData('SELECT * FROM `carrito` as car WHERE (select idCarrito from carrito_detalle as cd WHERE car.idCarrito = cd.idCarrito LIMIT 1)'));
  //return ( get('carrito') );


}
function getCarritoIdCarrito($idCarrito){
$resul=get('carrito', $idCarrito,'idCarrito');
return $resul;
}
function getCarritoUsuario($idUsuario){
$resul=get('carrito', $idUsuario,'idUsuario');
return $resul;
}

function getDetalleCarritoUsuario($idCarrito){
$resul=get('carrito_detalle', $idCarrito,'idCarrito');
return $resul;
}


function crearCarritoUsuario($idUsuario){
  $data=['idUsuario'=>$idUsuario];
$resul=insertarOActualizar($data, 'carrito');
return $resul;
}


function borrarDelCarritoUsuario($idProducto, $idCarrito){
$data=['idProducto'=>$idProducto, 'idCarrito'=>$idCarrito];
$consulta="DELETE FROM carrito_detalle WHERE idProducto=:idProducto AND idCarrito=:idCarrito";
$resul=consultar($data,$consulta);
}

function borrarCarrito( $idCarrito){
$data=[ 'idCarrito'=>$idCarrito];
$consulta="DELETE FROM carrito_detalle WHERE idCarrito=:idCarrito";
$resul=consultar($data,$consulta);
$data=[ 'idCarrito'=>$idCarrito];
$consulta="DELETE FROM carrito WHERE idCarrito=:idCarrito";
$resul=consultar($data,$consulta);
}


function insertarEnCarritoUsuario($idCarrito, $idProducto, $cantidad){
  $data=['idCarrito'=>$idCarrito, "idProducto"=> $idProducto, 'cantidad'=>$cantidad];
  insertarOActualizar($data, 'carrito_detalle');

}

function obtenerPrecioBaseMayoristaProducto($producto){
  $precioOferta = (float)($producto['precioOferta'] ?? 0);
  if ($precioOferta > 0) {
    return $precioOferta;
  }

  global $config;

  $precioBase = (float)($producto['precioMayorista'] ?? 0);
  if ($precioBase <= 0) {
    $precioBase = (float)($producto['precio'] ?? 0);
  }

  $precioUsdMayorista = (float)($producto['precioUsdMayorista'] ?? 0);
  $cambioUsd = (float)($config['cambioUsd'] ?? 0);
  if ($precioUsdMayorista > 0 && $cambioUsd > 0) {
    $precioBase = $precioUsdMayorista * $cambioUsd;
  }

  return (float)$precioBase;
}

function obtenerPrecioUnitarioMayoristaPorCantidad($producto, $cantidad){
  $precioOferta = (float)($producto['precioOferta'] ?? 0);
  if ($precioOferta > 0) {
    return $precioOferta;
  }

  $cantidad = (float)$cantidad;
  if ($cantidad <= 0) {
    $cantidad = 1;
  }

  $precioBase = obtenerPrecioBaseMayoristaProducto($producto);

  $tramos = [
    ['desde' => (float)($producto['unidadesMayorista1'] ?? 0), 'precio' => (float)($producto['precioMayorista1'] ?? 0)],
    ['desde' => (float)($producto['unidadesMayorista2'] ?? 0), 'precio' => (float)($producto['precioMayorista2'] ?? 0)],
    ['desde' => (float)($producto['unidadesMayorista3'] ?? 0), 'precio' => (float)($producto['precioMayorista3'] ?? 0)],
  ];

  usort($tramos, function($a, $b) {
    return ($b['desde'] <=> $a['desde']);
  });

  foreach ($tramos as $tramo) {
    if ((float)$tramo['desde'] > 0 && (float)$tramo['precio'] > 0 && $cantidad >= (float)$tramo['desde']) {
      return (float)$tramo['precio'];
    }
  }

  return $precioBase;
}

function getTotalCarrito(){
 $totalVenta=0;
if (isset($_SESSION["carrito"])) {



                 foreach ($_SESSION['carrito'] as $key => $carrito) {
                  $idProducto=$carrito["idProducto"];
                  $producto=getProducto($idProducto);
                  if (isset($carrito['idProductoStock'])) {
                    $stock=getProductoStock($carrito['idProductoStock']);
                 
                    $cantidad=$stock[0]['unidades'];
                }else{
                    $cantidad=$carrito['cantidad'];
                }
                $precio=obtenerPrecioUnitarioMayoristaPorCantidad($producto, $cantidad);
                 $totalLinea=$precio*$cantidad;
                $totalVenta+=$totalLinea;

              }
return $totalVenta;
            }
  
  
  }


 ?>