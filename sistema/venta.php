<?php include('includes.php');

if ($_SERVER['REQUEST_METHOD'] == 'GET' && is_numeric($_GET['idVenta'])){
  $idVenta = $_GET['idVenta'];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && is_numeric($_POST['idVenta'])){
  $idVenta = $_POST['idVenta'];
  $data = ['idEstadoVenta' => $_POST['idEstadoVenta']];
  $venta = getVenta($idVenta);
  $usuarioVentaArr = (is_array($venta) && count($venta) > 0 && isset($venta[0]['idUsuario'])) ? getUsuario($venta[0]['idUsuario']) : [];
  $usuarioVenta = (is_array($usuarioVentaArr) && count($usuarioVentaArr) > 0) ? $usuarioVentaArr[0] : null;
  $estadoVenta = getEstadoVenta($_POST['idEstadoVenta']);
  insertarOActualizar($data, 'ventas', 'idVenta', $idVenta);
  $tablaEmail = generaTablaEmail($idVenta);

  require_once($GLOBALS['path'].'/sistema/email/mensajeEmail.php');
  $cuerpo = $tablaEmail;
  $href = $config['urlWeb']."/pedido?codigo=".($venta[0]['codVenta'] ?? '');
  $textoBoton = "Ver mi pedido";
  $cuerpo = getCuerpoEmail1($cuerpo, $href, $textoBoton);   
  if ($usuarioVenta && !empty($usuarioVenta['email'])) {
    $codVentaTmp = $venta[0]['codVenta'] ?? '';
    $estadoNombre = (is_array($estadoVenta) && count($estadoVenta) > 0 && isset($estadoVenta[0]['nombre_estado'])) ? $estadoVenta[0]['nombre_estado'] : '';
    $re3sul = enviaMail($usuarioVenta['email'], "El pedido con el código ".$codVentaTmp." cambio de estado a: ".$estadoNombre, $cuerpo);
  }
  alertarNew('Actualizado con exito', 'Venta actualizada correctamente, el usuario fue avisado por email', 'success');
}

$venta = getVenta($idVenta);
if (empty($venta)) {
  alertarNew('Error', 'La venta no existe', 'error');
  redireccionarLento('ventas');
  exit();
}

$venta = $venta[0];
$metaBalmanz = getVentaBalmanzMetaByCod((string)($venta['codVenta'] ?? ''));
$esVentaBalmanz = !empty($metaBalmanz['es_balmanz']);
$modoVentaBalmanz = strtolower((string)($metaBalmanz['modo_venta'] ?? ''));
$modoVentaBalmanzTexto = $modoVentaBalmanz === 'mayorista' ? 'Mayorista' : ($modoVentaBalmanz === 'minorista' ? 'Minorista' : 'Sin dato');
$modoVentaBalmanzClase = $modoVentaBalmanz === 'mayorista' ? 'badge-warning' : ($modoVentaBalmanz === 'minorista' ? 'badge-success' : 'badge-secondary');
$origenVentaTexto = trim((string)($venta['origen'] ?? ''));
$origenVentaTexto = $esVentaBalmanz ? 'Balmanz' : ($origenVentaTexto !== '' ? ucfirst($origenVentaTexto) : '-');
$fechaRaw = $venta['fecha'] ?? $venta['fechaAlta'] ?? $venta['fecha_venta'] ?? $venta['fechaVenta'] ?? $venta['created_at'] ?? null;
$timestamp = null;
if ($fechaRaw !== null) {
  if (is_numeric($fechaRaw) && (int)$fechaRaw > 1000000000) {
    $timestamp = (int)$fechaRaw;
  } else {
    $ts = @strtotime($fechaRaw);
    if ($ts !== false) { $timestamp = $ts; }
  }
}
$fechaMostrar = $timestamp ? date('d/m/Y', $timestamp) : 'Sin fecha';
$usuarioVentaArr = isset($venta['idUsuario']) && is_numeric($venta['idUsuario']) ? getUsuario($venta['idUsuario']) : [];
$usuarioVenta = (is_array($usuarioVentaArr) && count($usuarioVentaArr) > 0) ? $usuarioVentaArr[0] : null;

$condicionIvaArr = ($usuarioVenta && isset($usuarioVenta['idCondicionIva'])) ? getCondicionIva($usuarioVenta['idCondicionIva']) : [];
$condicionIva = (is_array($condicionIvaArr) && count($condicionIvaArr) > 0) ? $condicionIvaArr[0] : null;

$localidadArr = isset($venta['idLocalidad']) ? getLocalidad($venta['idLocalidad']) : [];
$provinciaArr = isset($venta['idProvincia']) ? getProvincia($venta['idProvincia']) : [];
$nombreLocalidad = (is_array($localidadArr) && count($localidadArr) > 0 && isset($localidadArr[0]['nombre'])) ? $localidadArr[0]['nombre'] : 'SIN LOCALIDAD';
$nombreProvincia = (is_array($provinciaArr) && count($provinciaArr) > 0 && isset($provinciaArr[0]['nombre'])) ? $provinciaArr[0]['nombre'] : 'SIN PROVINCIA';

// Datos seguros para impresión
$razonSocial = $usuarioVenta['txtCondicionIva2'] ?? ($venta['nombre'] ?? 'Consumidor Final');
$condicionIvaNombre = $condicionIva['nombre'] ?? 'Consumidor Final';
$condicionIvaDatoClave = $condicionIva['dato'] ?? 'Documento';
$condicionIvaDatoValor = $usuarioVenta['txtCondicionIva1'] ?? '-';
$direccionMostrar = $venta['direccion'] ?? '-';
$emailMostrar = $usuarioVenta['email'] ?? ($venta['email'] ?? '');
$celularMostrar = $venta['celular'] ?? ($usuarioVenta['celular'] ?? '');
$estadoVenta = getEstadoVenta($venta['idEstadoVenta']);
$estadoVentaNombre = (is_array($estadoVenta) && count($estadoVenta) > 0 && isset($estadoVenta[0]['nombre_estado'])) ? $estadoVenta[0]['nombre_estado'] : '';
$claseEstado = '';
switch ($venta['idEstadoVenta']) {
  case 4: $claseEstado = 'bg-danger'; break;    
  case 2: $claseEstado = 'bg-success'; break;
  case 1: $claseEstado = 'bg-warning'; break;  
  case 0: $claseEstado = 'bg-primary'; break;
}
?>
<style>
@media print {
  .content-wrapper {
    margin: 0 !important;
    padding: 0 !important;
  }
  .no-print, .main-sidebar, .main-header, .breadcrumb, .btn, button, select {
    display: none !important;
  }
  .d-print-inline {
    display: inline !important;
  }
  .card {
    border: none !important;
    box-shadow: none !important;
  }
  .card-header {
    background: white !important;
    border-bottom: 2px solid #000 !important;
  }
  body {
    background: white !important;
  }
}
.d-print-inline {
  display: none;
}
</style>
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0">Detalle de Venta</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="ventas">Ventas</a></li>
            <li class="breadcrumb-item active">Venta #<?=$venta['codVenta']?></li>
          </ol>
        </div>
      </div>
    </div>
  </div>
  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-12">
          <div class="card" id="venta-print-area">
            <div class="card-header">
              <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:12px;">
                <div class="d-flex align-items-center" style="gap:12px;">
                  <img src="img/logo.png" alt="Logo" style="height:48px;width:auto;object-fit:contain;">
                  <div>
                    <h3 class="card-title mb-1" style="font-weight:600;">Venta #<?=$venta['codVenta']?> <span class="badge <?=$claseEstado?>"><?=$estadoVentaNombre?></span><?php if($esVentaBalmanz){ ?> <span class="badge badge-info">Balmanz</span> <span class="badge <?=$modoVentaBalmanzClase?>"><?=$modoVentaBalmanzTexto?></span><?php } ?></h3>
                    <small style="color:#666;">Fecha: <?=$fechaMostrar?></small>
                  </div>
                </div>
                <div class="text-right no-print">
                  <button type="button" class="btn btn-sm btn-primary" onclick="printJS('venta-print-area')"><i class="fas fa-print"></i> Imprimir</button>
                  <a class="btn btn-sm btn-secondary" href="ventas"><i class="fas fa-arrow-left"></i> Volver</a>
                </div>
              </div>
            </div>
            <form id="form1" method="post">
              <input type="hidden" name="idVenta" value="<?=$idVenta?>">
              <div class="card-body">
                <div class="row invoice-info mb-4">
                  <div class="col-md-4 col-sm-6 mb-3">
                    <address style="line-height:1.4;">
                      <strong>Razón Social:</strong> <?=htmlspecialchars($razonSocial)?>
                      <br>
                      <strong>Condición IVA:</strong> <?=htmlspecialchars($condicionIvaNombre)?>
                      <br>
                      <strong><?=htmlspecialchars($condicionIvaDatoClave)?>:</strong> <?=htmlspecialchars($condicionIvaDatoValor)?>
                      <br>
                      <strong>Dirección:</strong> <?=htmlspecialchars($direccionMostrar)?>
                      <br>
                      <strong>Localidad:</strong> <?=htmlspecialchars($nombreLocalidad)?> (<?=htmlspecialchars($nombreProvincia)?>)
                      <br>
                    </address>
                  </div>
                  <div class="col-md-4 col-sm-6 mb-3">
                    <p style="line-height:1.4;">
                      <strong>Email:</strong> <?=htmlspecialchars($emailMostrar)?><br>
                      <strong>Celular:</strong> <?=htmlspecialchars($celularMostrar)?><br>
                      <strong>Estado:</strong>
                      <select name="idEstadoVenta" onchange="envia()" class="form-control form-control-sm mt-1 <?=$claseEstado?>" style="width:auto;display:inline-block;">
                        <?php foreach (getEstadosVenta() as $value) { 
                          $selected = ($value['idEstadoVenta']==$venta['idEstadoVenta'])? 'selected' : ''; ?>
                          <option value="<?=$value['idEstadoVenta']?>" <?=$selected?>><?=$value['nombre_estado']?></option>
                        <?php } ?>
                      </select>
                      <span class="d-print-inline"><span class="badge <?=$claseEstado?>"><?=$estadoVentaNombre?></span></span>
                    </p>
                  </div>
                  <div class="col-md-4 mb-3">
                    <div class="border rounded p-2" style="background:#f8f9fa;">
                      <strong>Código Venta:</strong> <?=$venta['codVenta']?><br>
                      <strong>ID Interno:</strong> <?=$venta['idVenta']?><br>
                      <strong>Origen:</strong> <?=htmlspecialchars($origenVentaTexto)?><br>
                      <?php if($esVentaBalmanz){ ?>
                        <strong>Modo Balmanz:</strong> <span class="badge <?=$modoVentaBalmanzClase?>"><?=$modoVentaBalmanzTexto?></span><br>
                      <?php } ?>
                    </div>
                  </div>
                </div>
                <div class="table-responsive mb-4">
                  <table class="table table-bordered table-hover">
                    <thead class="thead-light">
                      <tr>
                        <th>Cod Prod</th>
                        <th>Nombre</th>
                        <th>Fraccionamiento</th>
                        <th>Cantidad</th>
                        <th>P.Unitario</th>
                        <th>Total</th>
                        <th>Pieza P#</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php 
                        $ventaDetalle = getVentaDetalle($idVenta);
                        $totalVenta = 0;
                        foreach ($ventaDetalle as $value) {
                          $producto = getProducto($value['idProducto']);
                          $totalVenta += $value['totalLinea'];
                          $codProd = rellenarConCeros($value['codProd'], 4);
                          $codSubProd = rellenarConCeros($value['codSubProd'], 4);
                          $unidad = (is_array($producto) && isset($producto['idUnidad'])) ? getUnidad($producto['idUnidad']) : null;
                          $simbolo_unidad = (is_array($unidad) && count($unidad) > 0 && isset($unidad[0]['simbolo'])) ? $unidad[0]['simbolo'] : '';
                          if (isset($value['idProductoStock']) && is_numeric($value['idProductoStock']) && $value['idProductoStock'] > 0) {
                            $stock = getProductoStock($value['idProductoStock']);
                            $cantidad = (is_array($stock) && count($stock) > 0 && isset($stock[0]['unidades'])) ? $stock[0]['unidades'] : 0;
                          } else {
                            $cantidad = $value['cantidad'];
                          }
                          
                          // Obtener tipo de fraccionamiento
                          $tipoFraccionamiento = '';
                          if (isset($value['idFraccionamiento']) && $value['idFraccionamiento'] > 0) {
                            $fraccionamiento = getFraccionamiento($value['idFraccionamiento']);
                            if (is_array($fraccionamiento) && count($fraccionamiento) > 0 && isset($fraccionamiento[0]['nombre'])) {
                              $tipoFraccionamiento = $fraccionamiento[0]['nombre'];
                            }
                          }
                      ?>
                        <tr>
                          <td><?=$codProd?>-<?=$codSubProd?></td>
                          <td><?=$value['nombre']?> - <?=$value['detalle']?></td>
                          <td><?=$tipoFraccionamiento ?: '-'?></td>
                          <td><?=$cantidad?> <?=$simbolo_unidad?></td>
                          <td>$<?=number_format($value['precio'],2)?></td>
                          <td>$<?=number_format($value['totalLinea'],2)?></td>
                          <td>
                            <?php if(isset($value['idProductoStock']) && $value['idProductoStock']>0){
                              $productoStock = getProductoStock($value['idProductoStock']);
                              if (is_array($productoStock) && count($productoStock) > 0 && isset($productoStock[0]['idProductoStock'])) {
                                echo '<span class="badge badge-warning">P#'.$productoStock[0]['idProductoStock'].'</span>';
                              }
                            } ?>
                          </td>
                        </tr>
                      <?php } ?>
                    </tbody>
                  </table>
                </div>
                <div class="row">
                  <div class="col-md-8 mb-3">
                    <h5 class="mb-2" style="font-weight:600;">Notas</h5>
                    <div class="p-2 border rounded" style="background:#f8f9fa; min-height:60px; white-space:pre-line;">
                      <?=$venta['nota'] ?: '<span style="color:#999;">(Sin notas)</span>'?>
                    </div>
                  </div>
                  <div class="col-md-4 mb-3 d-flex flex-column justify-content-start align-items-end">
                    <div class="border rounded p-3 mb-2" style="background:#fff3cd; border-color:#ffe08a; width:100%;">
                      <h4 style="margin:0; font-weight:700;" class="text-right">Total: $<?=number_format($totalVenta,2)?></h4>
                    </div>
                    <a class="btn btn-warning no-print" href="ventas"><i class="fas fa-arrow-alt-circle-left"></i> Volver</a>
                  </div>
                </div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>
<?php include('inc/footer.php'); ?>
<link rel="stylesheet" href="https://printjs-4de6.kxcdn.com/print.min.css">
<script src="https://printjs-4de6.kxcdn.com/print.min.js"></script>
<script>
function envia(){
  document.getElementById('form1').submit();
}

function printJS(elementId){
  window.print();
}
</script>