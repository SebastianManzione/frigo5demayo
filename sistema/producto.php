<?php  include('includes.php');

asegurarColumnasPreciosProducto();

if ($_SERVER['REQUEST_METHOD'] == 'GET'){
  $idProducto=$_GET['idProducto'];
  $producto=getProducto($idProducto);
  if (empty($producto)) {
    alertar("el producto no existe", "error");
    redireccionarLento('productos');
  }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['borraProducto'])){

$idProducto=$_POST['borraProducto'];
//$producto=getProducto($idProducto);

//$variaciones=getVariacionesProducto($producto['codProd']);
if(0){//count($variaciones)>0
alertarNew('Error','El producto tiene subproductos, debe eliminarlos antes de poder eliminar el producto', 'error');
}else{
$fotos=getFotosProductoNoDefault($idProducto);

foreach ($fotos as $key => $value) {

   $ds          = DIRECTORY_SEPARATOR;  //1
   $targetPath = dirname( __FILE__ ,2);
   $targetPath =  $targetPath.$ds.'producto_foto'.$ds.$value['nombre'];
   //print_r($targetPath);
   unlink($targetPath);
   $idProductoFoto=$value['idProductoFoto'];
   $data=['idProductoFoto'=>$idProductoFoto];
$consulta="DELETE FROM producto_foto WHERE idProductoFoto=:idProductoFoto";
}
$data=['idProducto'=>$idProducto];
$consulta="DELETE FROM producto_categoria WHERE idProducto=:idProducto";
$resul=consultar($data,$consulta);
$consulta="DELETE FROM productos WHERE idProducto=:idProducto";
$resul=consultar($data,$consulta);

alertarNew('Producto eliminado', 'Producto eliminado con éxito', 'success');
redireccionarLento('productos');
exit();

}





}






if (isset($_GET['idCategoria']) && is_numeric($_GET['idCategoria'])&& is_numeric($_GET['idProducto'])) {
  $idCategoria=$_GET['idCategoria'];
  $idProducto=$_GET['idProducto'];
$data=['idProducto'=>$idProducto, 'idCategoria'=>$idCategoria];
$existe=consultar($data, 'SELECT * FROM producto_categoria WHERE idProducto=:idProducto AND idCategoria=:idCategoria');

if (count($existe)==0) {
 $consul=insertarOActualizar($data, 'producto_categoria'); // code...
}

}

if (isset($_GET['idFraccionamiento']) && is_numeric($_GET['idFraccionamiento'])&& is_numeric($_GET['idProducto'])) {
  $idFraccionamiento=$_GET['idFraccionamiento'];
  $idProducto=$_GET['idProducto'];
$data=['idProducto'=>$idProducto, 'idFraccionamiento'=>$idFraccionamiento];
$existe=consultar($data, 'SELECT * FROM producto_fraccionamiento WHERE idProducto=:idProducto AND idFraccionamiento=:idFraccionamiento');

if (count($existe)==0) {
 $consul=insertarOActualizar($data, 'producto_fraccionamiento'); // code...
}

}


if (isset($_GET['quitarCategoria']) && is_numeric($_GET['quitarCategoria'])) {
  $idProductoCategoria=$_GET['quitarCategoria'];
$data=[ 'idProductoCategoria'=>$idProductoCategoria];
$consul=consultar($data, 'delete from producto_categoria where idProductoCategoria=:idProductoCategoria');
}

if (isset($_GET['quitarFraccionamiento']) && is_numeric($_GET['quitarFraccionamiento'])) {
  $idProductoFraccionamiento=$_GET['quitarFraccionamiento'];
$data=[ 'idProductoFraccionamiento'=>$idProductoFraccionamiento];
$consul=consultar($data, 'delete from producto_fraccionamiento where idProductoFraccionamiento=:idProductoFraccionamiento');
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['nombre'])&& isset($_POST['precio'])){
    if (function_exists('asegurarColumnaPagoMerma')) {
      asegurarColumnaPagoMerma();
    }
    $idProducto=$_POST['idProducto'];
    $producto=getProducto($idProducto);
    if (($producto)== null) {
      alertar("el producto no existe", "error");
      redireccionarLento('productos');
    }
    $nombre=$_POST['nombre'];
    $descripcion=" ";
    if (isset($_POST['descripcion'])) {
      $descripcion=$_POST['descripcion'];
    }

    $descripcionCorta=$_POST['descripcionCorta'];

    $precio=$_POST['precio'];
   
    $stock = 0.0;
    if (isset($_POST['stock']) && $_POST['stock'] !== '') {
      $stock = round((float)$_POST['stock'], 3);
    }
    $destacado=0;
if (isset($_POST['destacado'])) {
  $destacado=$_POST['destacado'];
}
   $prodActivo=0;
if (isset($_POST['prodActivo'])) {
  $prodActivo=$_POST['prodActivo'];
}
   $tienda=0;
if (isset($_POST['tienda'])) {
  $tienda=$_POST['tienda'];
}
$stockPieza=0;
if (isset($_POST['stockPieza'])) {
  $stockPieza=$_POST['stockPieza'];
}   
$precio=0;
if (isset($_POST['precio'])) {
  $precio=$_POST['precio'];
}   
$precioMayorista=0;
if (isset($_POST['precioMayorista'])) {
  $precioMayorista=$_POST['precioMayorista'];
}   
$precioCosto=0;
if (isset($_POST['precioCosto'])) {
  $precioCosto=$_POST['precioCosto'];
}
$unidadesMayorista1=0;
if (isset($_POST['unidadesMayorista1'])) {
  $unidadesMayorista1=$_POST['unidadesMayorista1'];
}
$precioMayorista1=0;
if (isset($_POST['precioMayorista1'])) {
  $precioMayorista1=$_POST['precioMayorista1'];
}
$unidadesMayorista2=0;
if (isset($_POST['unidadesMayorista2'])) {
  $unidadesMayorista2=$_POST['unidadesMayorista2'];
}
$precioMayorista2=0;
if (isset($_POST['precioMayorista2'])) {
  $precioMayorista2=$_POST['precioMayorista2'];
}
$unidadesMayorista3=0;
if (isset($_POST['unidadesMayorista3'])) {
  $unidadesMayorista3=$_POST['unidadesMayorista3'];
}
$precioMayorista3=0;
if (isset($_POST['precioMayorista3'])) {
  $precioMayorista3=$_POST['precioMayorista3'];
}

$precioOferta=0;
if (isset($_POST['precioOferta'])) {
  $precioOferta=$_POST['precioOferta'];
}
$alicuota_iva = 10.50;
if (isset($_POST['alicuota_iva'])) {
  $alicuota_iva = (float)$_POST['alicuota_iva'];
  if ($alicuota_iva != 10.5 && $alicuota_iva != 21) {
    $alicuota_iva = 10.50;
  }
}
    $activo=0;

$cb = isset($_POST['cb']) ? trim((string)$_POST['cb']) : '';
$pesoPorUnidad = isset($_POST['peso_por_unidad']) ? round(max(0, (float)$_POST['peso_por_unidad']), 3) : 0.0;

if (function_exists('registrarCambioPrecio')) {
  registrarCambioPrecio($idProducto, [
    'precio'          => $precio,
    'precioMayorista' => $precioMayorista,
    'precioCosto'     => $precioCosto,
    'precioOferta'    => $precioOferta,
  ], 'Ficha de Producto (Formulario)');
}

$pagoMermaPeso = 0;
if (isset($_POST['pago_merma_peso'])) {
  $pagoMermaPeso = (int)$_POST['pago_merma_peso'];
}

$data=['nombre'=>$nombre, 'descripcionCorta'=>$descripcionCorta, 'descripcion'=>$descripcion, 'activo'=>$activo, 'precio'=>$precio, 'stock'=>$stock, 'stockPieza'=>$stockPieza, 'pago_merma_peso'=>$pagoMermaPeso, 'detalle'=>$_POST['detalle'], 'codProd'=>$_POST['codProd'], 'cb'=>$cb, 'peso_por_unidad'=>$pesoPorUnidad, 'activo'=>$prodActivo,'idUnidad'=>$_POST['idUnidad'],'tienda'=>$tienda,'stockPieza'=>$stockPieza,'precio'=>$precio, 'precioAnterior'=>$_POST['precioAnterior'], 'precioMayorista'=>$precioMayorista, 'precioCosto'=>$precioCosto, 'diasConsumirPreferentemente'=>$_POST['diasConsumirPreferentemente'], 'diasVencimiento'=>$_POST['diasVencimiento'], 'unidadesMayorista1'=>$unidadesMayorista1, 'precioMayorista1'=>$precioMayorista1, 'unidadesMayorista2'=>$unidadesMayorista2, 'precioMayorista2'=>$precioMayorista2, 'unidadesMayorista3'=>$unidadesMayorista3, 'precioMayorista3'=>$precioMayorista3, 'precioOferta'=>$precioOferta, 'alicuota_iva'=>$alicuota_iva];
$resu=insertarOActualizar($data, 'productos', 'idProducto', $idProducto);


    if ($resu !== false) {
        alertar("Producto actualizado con exito", "success");
    }
    $producto=getProducto($idProducto);
  }








if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['quitarCategoria'])){
  
   $idProducto=$_POST['idProducto'];
   $idCategoria=$_POST['quitarCategoria'];
      $producto=getProducto($idProducto);
       $resu=quitarCategoriaProducto($idCategoria, $idProducto);
      
}if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['agregarCategoria'])){
  
   $idProducto=$_POST['idProducto'];
      $idCategoria=$_POST['agregarCategoria'];
      $producto=getProducto($idProducto);
      $resu=agregarCategoriaProducto($idCategoria, $idProducto);
      
}



if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['idProducto'])){
   $idProducto=$_POST['idProducto'];
      $producto=getProducto($idProducto);

}
    $prodActivo='<button class="btn btn-success" name="prodActivo" value=1>Activar</button>';
                    if($producto['activo']){
      $prodActivo='<button class="btn btn-danger" name="prodActivo" value=0>Desactivar</button>';
                    }
?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><?=$config['nombre_empresa']?></h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Inicio</a></li>
              <li class="breadcrumb-item "><a href="productos">Productos</a></li>
              
              <li class="breadcrumb-item active"><?=$producto['nombre']?></li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content" >
      <div class="container-fluid">
        <!-- Small boxes (Stat box) -->
      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title"></h3>
                          <div class="float-right">
                          #<?=$producto['nombre']?>
</div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
          <div class="row">
            <div class="col-12 col-sm-6">
              <h3 class="d-inline-block d-sm-none"><?=$producto['nombre'];?></h3>
              <div class="col-12">
                <?php $fotos=getFotosProducto($idProducto);
               
                $foto1="../producto_foto/".$fotos[0]['nombre'];
                ?>
                <img src="<?=$foto1;?>" class="product-image" alt="<?=$producto['nombre']?>">
              </div>
              <div class="col-12 product-image-thumbs">
                <?php foreach ($fotos as $key => $value) {
                      $foto="../producto_foto/".$value['nombre'];
                  ?>
                  <div class="product-image-thumb" ><img src="<?=$foto;?>" alt="<?=$producto['nombre']?>"></div>
                  <?php
                } ?>
               
              </div>
              <div class="col-6">
              <a class="btn btn-sm btn-info" href="fotos_alta?idProducto=<?=$idProducto?>"><?=getIcono('foto')?> Editar fotos</a>
               <a class="btn btn-sm btn-success" href="producto_stock?idProducto=<?=$idProducto?>"><?=getIcono('producto')?> Stock</a>
            </div>
  
            </div>
           

            <div class="col-6" >
            <form method="post" action="#categorias-tab">      
            <label for="">Nombre producto </label>        
              <input class="form-control" type="text" name="nombre" value="<?=$producto['nombre'];?>">
            
             <label for="">Detalle </label>
                <p> <input class="form-control" type="text" value="<?=$producto['detalle']?>" name="detalle"></p>

             <p> <input class="form-control" type="hidden" value="<?=$producto['descripcionCorta']?>" name="descripcionCorta"></p> 

           
                   <p>
           <?php 
   $checked="";
             if ($producto['destacado']==1) {
        $checked="checked";
             } ?>
                <label for="">Destacado</label>
             <input class="" type="checkbox" value="1" name="destacado" <?=$checked?>>

     
  <input type="hidden" name="idProducto" value="<?=$producto['idProducto']?>">

           <?php 
   $checked="";
             if ($producto['activo']==1) {
        $checked="checked";
             } ?>
             <label for="">Activo</label>
<input class="" type="checkbox" value="1" name="prodActivo" <?=$checked?>>
         
         
  <input type="hidden" name="idProducto" value="<?=$producto['idProducto']?>">

            <?php 
              $checkedTienda = ($producto['tienda']==1) ? "checked" : "";
              $checkedPieza = ($producto['stockPieza']==1) ? "checked" : "";
              $checkedMerma = (!empty($producto['pago_merma_peso']) && (int)$producto['pago_merma_peso']==1) ? "checked" : "";
            ?>
              <label for="">Tienda</label>
              <input class="" type="checkbox" value="1" name="tienda" <?=$checkedTienda?>>
           
              <label for="" class="ml-3">Stock X Pieza</label>
              <input class="" type="checkbox" value="1" name="stockPieza" <?=$checkedPieza?>>
              </p>

              <!-- Modo de pago por merma de peso y almacenamiento de stock -->
              <div class="card card-outline card-danger mb-3 shadow-sm">
                <div class="card-body p-3 bg-light d-flex align-items-center justify-content-between">
                  <div>
                    <h6 class="font-weight-bold text-dark mb-1">
                      <i class="fas fa-balance-scale text-danger"></i> Modo de pago por merma de peso y almacenamiento de stock
                    </h6>
                    <small class="text-muted d-block">
                      Al procesar lotes de ingreso en cajero: almacena en stock los <strong>Kg de Balanza</strong> (físicos reales) y liquida al proveedor los <strong>Kg Pago / Remito</strong> reconociendo la merma pactada.
                    </small>
                  </div>
                  <div class="custom-control custom-switch ml-3" style="font-size:16px;">
                    <input type="checkbox" class="custom-control-input" id="switchPagoMerma" name="pago_merma_peso" value="1" <?=$checkedMerma?>>
                    <label class="custom-control-label font-weight-bold text-danger" for="switchPagoMerma">Activar</label>
                  </div>
                </div>
              </div>

             <!-- Identificación y Unidad de Medida -->
             <div class="card card-outline card-primary mb-3 shadow-sm">
               <div class="card-header py-2 bg-light">
                 <h6 class="card-title font-weight-bold m-0 text-dark"><i class="fas fa-barcode text-primary"></i> Identificación y Unidad de Medida</h6>
               </div>
               <div class="card-body p-3" style="background:#fdfdfd;">
                 <div class="row">
                   <div class="col-md-6 mb-3">
                     <label for="cb"><i class="fas fa-barcode"></i> / <i class="fas fa-qrcode"></i> Código de Barras / QR</label>
                     <div class="input-group">
                       <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-barcode"></i></span></div>
                       <input type="text" name="cb" id="cb" class="form-control font-weight-bold" placeholder="Escanear o escribir CB/QR" value="<?= htmlspecialchars((string)($producto['cb'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
                     </div>
                     <small class="form-text text-muted">Para lectores de código de barras o QR.</small>
                   </div>
                   <div class="col-md-6 mb-3">
                     <label for="codProd"><i class="fas fa-hashtag"></i> Código Balanza / PLU</label>
                     <input type="number" name="codProd" id="codProd" class="form-control font-weight-bold" placeholder="Código de balanza" value="<?=$producto['codProd']?>">
                     <small class="form-text text-muted">Código numérico para balanzas y puestos.</small>
                   </div>
                 </div>
                 <div class="row">
                   <div class="col-md-6 mb-2">
                     <label for="idUnidad"><i class="fas fa-balance-scale"></i> Unidad de medida principal</label>
                     <select name="idUnidad" id="idUnidad" class="form-control font-weight-bold">
                       <?php 
                       $unidades=get('unidades');
                       foreach ($unidades as $key => $value) {
                         $selected = ($value['idUnidad'] == $producto['idUnidad']) ? "selected" : "";
                         echo '<option value="'.$value['idUnidad'].'" '.$selected.'>'.$value['nombre'].' ('.$value['simbolo'].')</option>';
                       } ?>
                     </select>
                     <small class="form-text text-muted">Unidad de venta principal (Unidad o Kilogramo).</small>
                   </div>
                   <div class="col-md-6 mb-2">
                     <label for="peso_por_unidad"><i class="fas fa-weight-hanging text-success"></i> Peso aprox. por unidad (KG)</label>
                     <div class="input-group">
                       <input type="number" step="0.001" min="0" name="peso_por_unidad" id="peso_por_unidad" class="form-control font-weight-bold text-success" value="<?= number_format((float)($producto['peso_por_unidad'] ?? 0), 3, '.', '') ?>" placeholder="0.000">
                       <div class="input-group-append"><span class="input-group-text font-weight-bold bg-success text-white">KG / UN</span></div>
                     </div>
                     <small class="form-text text-muted">Si va por unidad: cuántos kg pesa 1 unidad (ej: 1 pollo = 2.2 kg, 1 caja = 20 kg).</small>
                   </div>
                 </div>
               </div>
             </div>>


             <div class="border rounded p-3 mb-3" style="background:#fcfcfc;">
               <h5 class="mb-3">Precios y tramos mayoristas</h5>

               <label for="">Precio Minorista (Tienda Online)</label>
               <div class="input-group mb-2">
                 <div class="input-group-prepend"><span class="input-group-text">$</span></div>
                 <input class="form-control" type="number" name="precio" value="<?=$producto['precio']?>" step="0.01" min="0" placeholder="0.00">
               </div>

               <label for="">Precio Anterior (Tienda)</label>
               <div class="input-group mb-2">
                 <div class="input-group-prepend"><span class="input-group-text">$</span></div>
                 <input class="form-control" type="number" name="precioAnterior" value="<?=$producto['precioAnterior']?>" step="0.01" min="0" placeholder="0.00">
               </div>

               <label for=""><strong>Precio Oferta (Pisa todos los demás)</strong></label>
               <div class="input-group mb-1">
                 <div class="input-group-prepend"><span class="input-group-text">$</span></div>
                 <input class="form-control" type="number" name="precioOferta" value="<?=isset($producto['precioOferta']) ? $producto['precioOferta'] : 0?>" step="0.01" min="0" placeholder="0.00">
               </div>
               <small class="form-text text-muted mb-2">Si tiene valor, este precio se usa en lugar de minorista, mayorista o tramos.</small>

               <input type="hidden" name="precioMayorista" value="<?=$producto['precioMayorista']?>">

               <div class="border rounded p-2 mb-2">
                 <strong class="d-block mb-2">Tramo 1</strong>
                 <label for="">Unidades mayorista</label>
                 <div class="input-group mb-2">
                   <input class="form-control" type="number" name="unidadesMayorista1" value="<?=isset($producto['unidadesMayorista1']) ? $producto['unidadesMayorista1'] : 0?>" step="0.001" min="0" placeholder="Desde cantidad">
                   <div class="input-group-append"><span class="input-group-text">KG/UN</span></div>
                 </div>

                 <label for="">Precio unitario mayorista</label>
                 <div class="input-group mb-1">
                   <div class="input-group-prepend"><span class="input-group-text">$</span></div>
                   <input class="form-control" type="number" name="precioMayorista1" value="<?=isset($producto['precioMayorista1']) ? $producto['precioMayorista1'] : 0?>" step="0.01" min="0" placeholder="Precio por unidad">
                 </div>
               </div>

               <div class="border rounded p-2 mb-2">
                 <strong class="d-block mb-2">Tramo 2</strong>
                 <label for="">Unidades mayorista</label>
                 <div class="input-group mb-2">
                   <input class="form-control" type="number" name="unidadesMayorista2" value="<?=isset($producto['unidadesMayorista2']) ? $producto['unidadesMayorista2'] : 0?>" step="0.001" min="0" placeholder="Desde cantidad">
                   <div class="input-group-append"><span class="input-group-text">KG/UN</span></div>
                 </div>

                 <label for="">Precio unitario mayorista</label>
                 <div class="input-group mb-1">
                   <div class="input-group-prepend"><span class="input-group-text">$</span></div>
                   <input class="form-control" type="number" name="precioMayorista2" value="<?=isset($producto['precioMayorista2']) ? $producto['precioMayorista2'] : 0?>" step="0.01" min="0" placeholder="Precio por unidad">
                 </div>
               </div>

               <div class="border rounded p-2 mb-2">
                 <strong class="d-block mb-2">Tramo 3</strong>
                 <label for="">Unidades mayorista</label>
                 <div class="input-group mb-2">
                   <input class="form-control" type="number" name="unidadesMayorista3" value="<?=isset($producto['unidadesMayorista3']) ? $producto['unidadesMayorista3'] : 0?>" step="0.001" min="0" placeholder="Desde cantidad">
                   <div class="input-group-append"><span class="input-group-text">KG/UN</span></div>
                 </div>

                 <label for="">Precio unitario mayorista</label>
                 <div class="input-group mb-1">
                   <div class="input-group-prepend"><span class="input-group-text">$</span></div>
                   <input class="form-control" type="number" name="precioMayorista3" value="<?=isset($producto['precioMayorista3']) ? $producto['precioMayorista3'] : 0?>" step="0.01" min="0" placeholder="Precio por unidad">
                 </div>
               </div>

               <small class="form-text text-muted mb-2">Importante: los precios de tramo son por unidad (no total de la linea). Ejemplo: tramo 2 desde 6 KG/UN con precio unitario de $ 4583.33.</small>

               <label for="">Precio Costo (Base)</label>
               <div class="input-group mb-2">
                 <div class="input-group-prepend"><span class="input-group-text">$</span></div>
                 <input class="form-control" type="number" name="precioCosto" value="<?= isset($producto['precioCosto']) ? $producto['precioCosto'] : 0 ?>" step="0.01" min="0" placeholder="0.00">
               </div>

               <?php
               $alicuotaActual = isset($producto['alicuota_iva']) ? (float)$producto['alicuota_iva'] : 10.5;
               ?>
               <label for="alicuota_iva">Alícuota IVA</label>
               <select class="form-control mb-1" name="alicuota_iva" id="alicuota_iva">
                 <option value="10.5" <?= abs($alicuotaActual - 10.5) < 0.01 ? 'selected' : '' ?>>10,5%</option>
                 <option value="21" <?= abs($alicuotaActual - 21) < 0.01 ? 'selected' : '' ?>>21%</option>
               </select>
               <small class="form-text text-muted mb-2">Se guarda en el producto para facturación y cambios futuros. Por ahora no afecta el cálculo de precios.</small>
              </div>
             

<?php 
if ($producto['stockPieza']!=1) {
  $stockPieza=1;
  ?>
  
 <div class="mb-3">
  <label for="stock"><i class="fas fa-cubes"></i> Stock actual</label>
  <div class="input-group">
    <input class="form-control font-weight-bold" type="number" step="0.001" name="stock" id="stock" value="<?= number_format((float)($producto['stock'] ?? 0), 3, '.', '') ?>" placeholder="0.000">
    <div class="input-group-append"><span class="input-group-text font-weight-bold">KG / UN</span></div>
  </div>
  <small class="form-text text-muted">Stock actual disponible. Admite números decimales para productos por KG y números negativos si se vende sin stock.</small>
</div> 
  <?php
}

?>

  
<div>
  <label for="">Dias Vencimiento desde envasado</label>
  <input type="number" name="diasVencimiento" class="form-control" value="<?=$producto['diasVencimiento']?>">
</div>
     
<div>
  <label for="">Dias de consumir preferentemente</label>
  <input type="number" name="diasConsumirPreferentemente" class="form-control" value="<?=$producto['diasConsumirPreferentemente']?>">
</div>
           
        
            </div>

  

<?php if ($producto['tienda']==1) {
  $showActiveDescripcion="";
$showActiveCategoria="";
 $ariaSelectedCategorias="false";
 $ariaSelectedDescripcion="false";
 $activeCategorias="";
$activeDescripcion="";

if (isset($_GET['idCategoria']) || isset($_GET['quitarCategoria'])) {

  $showActiveCategoria=" show active";
  $ariaSelectedCategorias="true";
$activeCategorias="active";
  
}
else{
$showActiveDescripcion=" show active";
$ariaSelectedDescripcion="true";
$activeDescripcion="active";
}


if (isset($_GET['quitarFraccionamiento']) || isset($_GET['idProductoFraccionamiento'])|| isset($_GET['idFraccionamiento'])) {

  $activeFraccionamiento=" show active";
  $ariaSelectedFraccionamiento="true";
   $showActiveDescripcion="";
$showActiveCategoria="";
 $ariaSelectedCategorias="false";
 $ariaSelectedDescripcion="false";
 $activeCategorias="";
$activeDescripcion="";
  
}
?>

<div class="col-12 card-body">
  <ul class="nav nav-tabs" id="myTab" role="tablist" disabled>
  <li class="nav-item" role="presentation">
    <button class="nav-link <?=$activeDescripcion?>" id="descripcion-tab" data-toggle="tab" data-target="#descripcion" type="button" role="tab" aria-controls="descripcion" aria-selected="<?=$ariaSelectedDescripcion?>">Descripción</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link <?=$activeCategorias?>" id="categorias-tab" data-toggle="tab" data-target="#categorias" type="button" role="tab" aria-controls="categorias" aria-selected="<?=$ariaSelectedCategorias?>">Categorias</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link <?=$activeFraccionamiento?>" id="fraccionamiento-tab" data-toggle="tab" data-target="#fraccionamiento" type="button" role="tab" aria-controls="contact" aria-selected="<?=$ariaSelectedFraccionamiento?>">Tipos de fraccionamiento</button>
  </li>
</ul>
<?php 



 ?>
<div class="tab-content" id="myTabContent">
  <div class="tab-pane fade <?=$showActiveDescripcion?>" id="descripcion" role="tabpanel" aria-labelledby="descripcion-tab">

    <style type="text/css">
      .ck-editor__editable_inline {
    min-height: 500px;
}
    </style>
<textarea id="editor" name="descripcion"><?=$producto['descripcion'];?></textarea>

  </div>












  <div class="tab-pane fade <?=$showActiveCategoria?>" id="categorias" name="categorias" role="tabpanel" aria-labelledby="categorias-tab">

<div class="row">
  
  <div class="col">  <h3>Categorías habilitadas</h3>
  <div class="card-body border border-success">
    <?php foreach (getCategoriasQueTiene($idProducto) as $key => $value) {
      $nombreCategoria=$value['nombre'];
          
            if ($value['idCategoriaPadre']>0) {
              $categoriaPadre=getCategoria($value['idCategoriaPadre']);
            $nombreCategoria=$categoriaPadre[0]['nombre'].' - '.$nombreCategoria;
            }
           // print_r($value);
?>
  
<a class="btn btn-xs bg-success" href="producto?idProducto=<?=$idProducto?>&quitarCategoria=<?=$value['idProductoCategoria']?>#categorias"><?=$nombreCategoria?>  <span class="badge bg-danger"><i class="fas fa-minus"></i></span></a>




<?php
    } ?>
  </div>
</div>
  <div class="col"> <h3>Categorías deshabilitadas</h3>
    <div class="card-body border border-success">
 
  <div class="card-body">
    <?php foreach (getCategoriasFaltantes($idProducto, 2) as $key => $value) {
           $nombreCategoria=$value['nombre'];
     
        if ($value['idCategoriaPadre']>0) {
              $categoriaPadre=getCategoria($value['idCategoriaPadre']);
            $nombreCategoria=$categoriaPadre[0]['nombre'].' - '.$nombreCategoria;
            }
?>
  
<a class="btn btn-xs bg-warning" href="producto?idProducto=<?=$idProducto?>&idCategoria=<?=$value['idCategoria']?>#categorias"><?=$nombreCategoria?> <span class="badge bg-success"><i class="fas fa-plus"></i></span> </a>




<?php
    } ?>
  </div>
</div>
</div>
</div>

  </div>










  <div class="tab-pane fade <?=$activeFraccionamiento?>" id="fraccionamiento" role="tabpanel" aria-labelledby="fraccionamiento-tab" name="fraccionamiento">




<div class="row ">

  

  <div class="col">  <h3>Fraccionamientos habilitados</h3>
  <div class="card-body border border-success">
<?php foreach (getFraccionamientoProducto($idProducto) as $key => $value) {
      $nombreFraccionamiento=$value['nombre'];
          
        
           // print_r($value);
?>
  
<a class="btn btn-xs bg-primary" href="producto?idProducto=<?=$idProducto?>&quitarFraccionamiento=<?=$value['idProductoFraccionamiento']?>#fraccionamiento"><?=$nombreFraccionamiento?>  <span class="badge bg-danger"><i class="fas fa-minus"></i></span></a>




<?php
    } ?>
  </div>
</div>




  <div class="col"> 
    <h3>Fraccionamientos deshabilitados</h3>
    <div class=" border border-danger" >

  <?php 
  
   ?>
  <div class="card-body">
    <?php foreach (getFraccionamientosFaltantes($idProducto) as $key => $value) {
           $nombreFaccionamiento=$value['nombre'];
     
     
?>
  
<a class="btn btn-xs bg-warning" href="producto?idProducto=<?=$idProducto?>&idFraccionamiento=<?=$value['idFraccionamiento']?>#fraccionamiento"><?=$nombreFaccionamiento?> <span class="badge bg-success"><i class="fas fa-plus"></i></span></a>




<?php
    } ?>
  </div>
</div>
</div>
</div>




  </div>
</div>
</div>

<?php
} ?>








          <script src="js/ckeditor.js"></script>
      <script src="js/ckeditor/lang/es.js"></script>

          <script   src="js/ckeditorMain.js" ></script>


          
                <div class="col-12 col-sm-6">
           <hr>
           <a class="btn btn-primary" href="productos"><i class="fas fa-arrow-left"></i> Volver</a>
             <button class="btn btn-success" name="idProducto" value="<?=$idProducto?>"><i class="fas fa-save"></i> Guardar</button>   
<a class="btn btn-danger" onclick="confirm1('<?=$producto["codProd"]."-".$producto["codSubProd"]?>')"><i class="fas fa-times-circle"></i> Eliminar</a>
            </div>
                 </form>

                 <form method="post" id="borraProducto">
                   <input type="hidden" name="borraProducto" value="<?=$idProducto?>">
                 </form>
    <div class="row mt-4">
            
<script type="text/javascript">
  function confirm1($codProdMostrar) {



            Swal.fire({

            
  title: "Esta seguro que desea borrar el producto "+$codProdMostrar+"?, Esta acción no se puede deshacer",


  icon: "warning",
              showCancelButton: true,

              confirmButtonText: `Si, Borrar`,

              denyButtonText: `No`,

            }).then((result) => {

              /* Read more about isConfirmed, isDenied below */

              if (result.isConfirmed) {

                $("#borraProducto").submit();

              } else if (result.isDenied) {

                return false

              }

            })

            return false

          }
</script>
            
          </div>
     
          </div>
   
        </div>
            <!-- /.card-body -->
          </div>
          <!-- /.card -->

          <!-- /.card -->
        </div>
        <!-- /.col -->
      </div>
        <!-- /.row -->
        <!-- Main row -->
       
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
 <?php  include('inc/footer.php');
?>
<script type="text/javascript" src="js/js.js"></script>
<script>
  $(document).ready(function() {
    $('.product-image-thumb').on('click', function () {
      var $image_element = $(this).find('img')
      $('.product-image').prop('src', $image_element.attr('src'))
      $('.product-image-thumb.active').removeClass('active')
      $(this).addClass('active')
    })
  })




  function updateCategoriasSub(idCategoria){
   
      var url="ctrl/ctrl_categorias.php";
         $("#idCategoriaSub").html();
    $.ajax({

           url:url,
           type:"POST",
           data:{idCategoria:idCategoria}

         }).done(function(data){

var retorno='';
               $("#idCategoriaSub").html(data);
         }) 
}
</script>