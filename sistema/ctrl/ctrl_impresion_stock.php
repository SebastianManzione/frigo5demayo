<?php 
if (isset($_GET['imprime'])) {

  require("../clases/sql.php");
    require("../clases/productos.php");
      require("../clases/config.php");
  $config=getConfig();

  $data=['impreso'=> 1];
  $consulta="SELECT * FROM producto_stock_impresion WHERE impreso <:impreso || impreso IS NULL LIMIT 1";
  $aImprimir=consultar($data,$consulta);
if (count($aImprimir)==0) {
  echo json_encode(['error'=>'No hay productos para imprimir']);
  exit();
}
$idProductoStock=$aImprimir[0]['idProductoStock'];
$unidades=$aImprimir[0]['unidades'];
if (1) {
  $unidades=number_format($unidades,3,'.','');}
  
$idProducto=$aImprimir[0]['idProducto'];
$producto=get('productos', $idProducto,'idProducto');

$precio=$producto[0]['precio'];

$unidades3=get('unidades', $producto[0]['idUnidad'],'idUnidad');

$simbolo_unidad=$unidades3[0]['simbolo'];
$nombre=$producto[0]['nombre'];
$fecha=date("d/m/Y", strtotime($aImprimir[0]['fechaAlta'])) ;

// Fecha original

$dias_a_sumar = $producto[0]['diasVencimiento'];

// Sumar días
$timestamp_sumado = strtotime('+'.$dias_a_sumar.' day', strtotime($aImprimir[0]['fechaAlta']));
$nueva_fecha = date('d/m/Y', $timestamp_sumado);

//fehca de consumo preferente
$dias_a_sumar2 = $producto[0]['diasConsumirPreferentemente'];
$timestamp_sumado2 = strtotime('+'.$dias_a_sumar2.' day', strtotime($aImprimir[0]['fechaAlta']));
$nueva_fecha2 = date('d/m/Y', $timestamp_sumado2);



$imagedata = file_get_contents("../img/logo.png");
             // alternatively specify an URL, if PHP settings allow
$base64 = base64_encode($imagedata);


  echo json_encode([  
    'idProductoStockImpresion'=>$aImprimir[0]['idProductoStockImpresion'],
    'idProducto'=>$idProducto, 'nombre'=>$producto[0]['nombre'],
                        'idProductoStock'=>$idProductoStock,
                   'unidades'=>$unidades,
                   'precio'=>$precio,
                   'simbolo_unidad'=>$simbolo_unidad,
                   'fecha'=>$fecha,
                   'fechaVencimiento'=>$nueva_fecha,
                   'fechaConsumirPreferentemente'=>$nueva_fecha2,
                   'nombre_empresa'=>$config['nombre_empresa'],'img'=>$base64
                  ]);

}

if (isset($_GET['marcarImpreso']) && is_numeric($_GET['marcarImpreso']) && $_GET['marcarImpreso']>0) {

  require("../clases/sql.php");
    require("../clases/productos.php");
      require("../clases/config.php");

    
  $data=['idProductoStockImpresion'=>$_GET['marcarImpreso'],
        'impreso'=>1
       ];
       $consulta="UPDATE producto_stock_impresion SET impreso=:impreso WHERE idProductoStockImpresion=:idProductoStockImpresion";
  $resu=consultar($data,$consulta);

    }

    if (isset($_GET['marcarNoImpreso']) && is_numeric($_GET['marcarNoImpreso']) && $_GET['marcarNoImpreso']>0) {

      require("../clases/sql.php");
        require("../clases/productos.php");
          require("../clases/config.php");

        
      $data=['idProductoStock'=>$_GET['marcarNoImpreso'],
            'impreso'=>0
           ];
           $consulta="UPDATE producto_stock_impresion SET impreso=:impreso WHERE idProductoStock=:idProductoStock";
      $resu=consultar($data,$consulta);
    echo '
<script type="text/javascript">
window.close();

</script>

';
        }

 ?>