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
                $precio=$producto['precio'];
                 $totalLinea=$precio*$cantidad;
                $totalVenta+=$totalLinea;

              }
return $totalVenta;
            }
  
  
  }


 ?>