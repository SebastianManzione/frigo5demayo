<?php
include('includes.php');

// Obtener idVenta
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['idVenta']) && is_numeric($_GET['idVenta'])) {
  $idVenta = (int) $_GET['idVenta'];
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['idVenta']) && is_numeric($_POST['idVenta'])) {
  $idVenta = (int) $_POST['idVenta'];
} else {
  alertarNew('Error', 'ID de venta inválido', 'error');
  redireccionarLento('ventas');
  exit();
}

$venta = getVenta($idVenta);
if (empty($venta)) {
  alertarNew('Error', 'La venta no existe', 'error');
  redireccionarLento('ventas');
  exit();
}
$venta = $venta[0];
$codVenta = $venta['codVenta'] ?? '';
$metaBalmanz = getVentaBalmanzMetaByCod($codVenta);
$numeroTicket = (int)($metaBalmanz['numero_venta'] ?? 0);

// Fallback de fecha (varios posibles nombres):
$fechaRaw = $venta['fecha'] ?? $venta['fechaAlta'] ?? $venta['fecha_venta'] ?? $venta['fechaVenta'] ?? $venta['created_at'] ?? null;
$timestamp = null;
if ($fechaRaw !== null) {
  if (is_numeric($fechaRaw) && (int)$fechaRaw > 1000000000) {
    $timestamp = (int)$fechaRaw;
  } else {
    $tmp = @strtotime($fechaRaw);
    if ($tmp !== false) { $timestamp = $tmp; }
  }
}
$fechaMostrar = $timestamp ? date('d/m/Y H:i', $timestamp) : 'Sin fecha';
$usuarioVentaArr = isset($venta['idUsuario']) ? getUsuario($venta['idUsuario']) : [];
$usuarioVenta = (is_array($usuarioVentaArr) && count($usuarioVentaArr)>0) ? $usuarioVentaArr[0] : null;
$condicionIvaArr = ($usuarioVenta && isset($usuarioVenta['idCondicionIva'])) ? getCondicionIva($usuarioVenta['idCondicionIva']) : [];
$condicionIva = (is_array($condicionIvaArr) && count($condicionIvaArr)>0) ? $condicionIvaArr[0] : null;
$localidadArr = isset($venta['idLocalidad']) ? getLocalidad($venta['idLocalidad']) : [];
$provinciaArr = isset($venta['idProvincia']) ? getProvincia($venta['idProvincia']) : [];
$nombreLocalidad = (is_array($localidadArr) && count($localidadArr) > 0 && isset($localidadArr[0]['nombre'])) ? $localidadArr[0]['nombre'] : 'SIN LOCALIDAD';
$nombreProvincia = (is_array($provinciaArr) && count($provinciaArr) > 0 && isset($provinciaArr[0]['nombre'])) ? $provinciaArr[0]['nombre'] : 'SIN PROVINCIA';

// Valores seguros
$razonSocial = $usuarioVenta['txtCondicionIva2'] ?? ($venta['nombre'] ?? 'Consumidor Final');
$condIvaNombre = $condicionIva['nombre'] ?? 'Consumidor Final';
$condIvaDatoClave = $condicionIva['dato'] ?? 'Documento';
$condIvaDatoValor = $usuarioVenta['txtCondicionIva1'] ?? '-';
$direccionMostrar = $venta['direccion'] ?? '-';
$emailMostrar = $usuarioVenta['email'] ?? ($venta['email'] ?? '');
$celularMostrar = $venta['celular'] ?? ($usuarioVenta['celular'] ?? '');

// Estados y clases
$estadoVenta = getEstadoVenta($venta['idEstadoVenta']);
$estadoVentaNombre = (is_array($estadoVenta) && count($estadoVenta) > 0 && isset($estadoVenta[0]['nombre_estado'])) ? $estadoVenta[0]['nombre_estado'] : '';
$claseEstado='';
switch ($venta['idEstadoVenta']) {
  case 4: $claseEstado='bg-danger'; break;
  case 2: $claseEstado='bg-success'; break;
  case 1: $claseEstado='bg-warning'; break;
  case 0: $claseEstado='bg-primary'; break;
}

// Detalle
$ventaDetalle = getVentaDetalle($idVenta);
$totalVenta = 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8" />
<title>Ticket <?= $numeroTicket > 0 ? ('#' . $numeroTicket) : ('#' . $idVenta) ?> - <?=htmlspecialchars($config['nombre_empresa'])?></title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<link rel="stylesheet" href="../assets/css/adminlte.min.css" />
<link rel="stylesheet" href="../assets/css/all.min.css" />
<style>
  body { background:#f4f6f9; }
  .ticket-wrapper { max-width:380px; margin:18px auto; background:#fff; border:1px dashed #999; padding:14px 14px 18px; font-size:14px; line-height:1.25; position:relative; }
  .ticket-wrapper h2 { font-size:18px; margin:4px 0 2px; font-weight:600; }
  .sep { border-top:1px dashed #bbb; margin:8px 0; }
  table.ticket { width:100%; font-size:13px; }
  table.ticket th { text-align:left; font-weight:600; border-bottom:1px solid #e0e0e0; padding:4px 0; }
  table.ticket td { padding:2px 0; vertical-align:top; }
  table.ticket td.num { text-align:right; }
  .tot-line { font-weight:700; font-size:15px; }
  .nota { font-size:12px; color:#555; white-space:pre-line; }
  .logo-box { text-align:center; margin-bottom:6px; }
  .logo-box img { max-height:50px; width:auto; display:block; margin:0 auto 4px; }
  .print-btn-top { text-align:center; margin:12px 0; }
</style>
</head>
<body>
  <div class="print-btn-top">
    <!-- Ajuste: pasar selector correcto con # y agregar fallback más robusto -->
    <button class="btn btn-info btn-sm" onclick="imprimirTicket()"><i class="fas fa-print"></i> Imprimir Ticket</button>
    <a class="btn btn-secondary btn-sm" href="venta.php?idVenta=<?=$idVenta?>"><i class="fas fa-file-invoice"></i> Vista completa</a>
    <a class="btn btn-warning btn-sm" href="ventas"><i class="fas fa-arrow-left"></i> Volver</a>
  </div>
  <div id="venta-ticket-area" class="ticket-wrapper" data-width="80mm">
    <div class="logo-box">
        <img src="img/logo.png" alt="Logo">
        <h2 style="text-align:center;"><?=htmlspecialchars($config['nombre_empresa'])?></h2>
        <?php if ($numeroTicket > 0): ?>
          <div class="ticket-meta" style="font-size:16px; font-weight:800; text-align:center; margin: 4px 0; color:#111;">
            TICKET N° <?= $numeroTicket ?>
          </div>
          <div class="ticket-meta" style="font-size:11px; color:#666; text-align:center;">
            Venta #<?= $idVenta ?> | Fecha: <?= $fechaMostrar ?>
          </div>
        <?php else: ?>
          <div class="ticket-meta" style="font-size:16px; font-weight:800; text-align:center; margin: 4px 0; color:#111;">
            VENTA N° <?= $idVenta ?>
          </div>
          <div class="ticket-meta" style="font-size:11px; color:#666; text-align:center;">
            Cód: <?= htmlspecialchars($venta['codVenta']) ?> | Fecha: <?= $fechaMostrar ?>
          </div>
        <?php endif; ?>
    </div>
    <div>
      <strong>Razon Social:</strong> <?=htmlspecialchars($razonSocial ?? '')?><br>
      <strong>Cond. IVA:</strong> <?=htmlspecialchars($condIvaNombre ?? '')?><br>
      <strong><?=htmlspecialchars($condIvaDatoClave ?? 'Documento')?>:</strong> <?=htmlspecialchars($condIvaDatoValor ?? '')?><br>
      <strong>Dirección:</strong> <?=htmlspecialchars($direccionMostrar ?? '-')?><br>
      <strong>Localidad:</strong> <?=htmlspecialchars($nombreLocalidad)?> - <?=htmlspecialchars($nombreProvincia)?><br>
      <strong>Email:</strong> <?=htmlspecialchars($emailMostrar ?? '')?><br>
      <strong>Cel:</strong> <?=htmlspecialchars($celularMostrar ?? '')?><br>
      <strong>Estado:</strong> <span class="badge <?=$claseEstado?>"><?=htmlspecialchars($estadoVentaNombre)?></span>
    </div>
    <div class="sep"></div>
    <table class="ticket">
      <thead>
        <tr>
          <th style="width:20%">Cod</th>
          <th style="width:30%">Producto</th>
          <th style="width:8%">Pza</th>
          <th style="width:18%">Fracción</th>
          <th style="width:8%;text-align:right;">Cant</th>
          <th style="width:16%;text-align:right;">Total</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($ventaDetalle as $item) {
          $producto = getProducto($item['idProducto']);
          $codProd = rellenarConCeros($item['codProd'],4);
          $codSub  = rellenarConCeros($item['codSubProd'],4);
          $idUnidad = (is_array($producto) && isset($producto['idUnidad'])) ? (int)$producto['idUnidad'] : 0;
          $unidad = ($idUnidad > 0) ? getUnidad($idUnidad) : null;
          $simbolo = (is_array($unidad) && count($unidad)>0 && isset($unidad[0]['simbolo'])) ? strtoupper(trim($unidad[0]['simbolo'])) : '';
          if ($simbolo === '') {
            $simbolo = ($idUnidad === 1) ? 'UN' : 'KG';
          }
          $esUnidad = ($idUnidad === 1 || $simbolo === 'UN' || $simbolo === 'U');
          if (isset($item['idProductoStock']) && is_numeric($item['idProductoStock']) && $item['idProductoStock']>0) {
            $stock = getProductoStock($item['idProductoStock']);
            $cantidad = (is_array($stock) && count($stock)>0 && isset($stock[0]['unidades'])) ? (float)$stock[0]['unidades'] : 0;
          } else {
            $cantidad = (float)$item['cantidad'];
          }
          $cantTxt = $esUnidad ? (((int)round($cantidad) == $cantidad) ? (int)$cantidad : number_format($cantidad, 2, ',', '.')) : number_format($cantidad, 3, ',', '.');
          
          // Obtener tipo de fraccionamiento
          $tipoFraccionamiento = '';
          if (isset($item['idFraccionamiento']) && $item['idFraccionamiento'] > 0) {
            $fraccionamiento = getFraccionamiento($item['idFraccionamiento']);
            if (is_array($fraccionamiento) && count($fraccionamiento) > 0 && isset($fraccionamiento[0]['nombre'])) {
              $tipoFraccionamiento = $fraccionamiento[0]['nombre'];
            }
          }
          
          $lineaTotal = $item['totalLinea'];
          $totalVenta += $lineaTotal;
          ?>
          <?php 
            // Numero de pieza (usar idProductoStock si existe, mostrar p#<id>)
            $nroPieza = (isset($item['idProductoStock']) && $item['idProductoStock']>0) ? 'p#'.$item['idProductoStock'] : '-';
          ?>
          <tr>
            <td><?=htmlspecialchars($codProd.'-'.$codSub)?></td>
            <td><?=htmlspecialchars($item['nombre'])?> <?=htmlspecialchars($item['detalle'])?></td>
            <td><?=htmlspecialchars($nroPieza)?></td>
            <td><?=$tipoFraccionamiento ?: '-'?></td>
            <td class="num"><?=$cantTxt?> <?=$simbolo?></td>
            <td class="num">$<?=number_format($lineaTotal, 2, ',', '.')?></td>
          </tr>
        <?php } ?>
      </tbody>
    </table>
    <div class="sep"></div>
    <div class="tot-line" style="text-align:right;">TOTAL: $<?=number_format($totalVenta,2)?></div>
    <?php if ($venta['nota']) { ?>
      <div class="sep"></div>
      <div class="nota"><strong>Notas:</strong> <?=htmlspecialchars($venta['nota'])?></div>
    <?php } ?>
    <div class="sep"></div>
    <div class="ticket-footer">Gracias por su compra</div>
  </div>
<?php include('inc/footer.php'); ?>
<script>
// Impresión optimizada para impresoras térmicas (58mm / 80mm)
function imprimirTicket(ancho){
  var el = document.getElementById('venta-ticket-area');
  if(!el){ console.error('No se encuentra el área de ticket'); return; }
  var widthAttr = ancho || el.getAttribute('data-width') || '80mm';
  // Clonar contenido del ticket
  var contenido = el.outerHTML;
  var win = window.open('', 'PRINT', 'height=600,width=420');
  // CSS mínimo para formato térmico
  var css = `@page { size: ${widthAttr} auto; margin: 3mm; }
    body { margin:0; font-family: Arial, sans-serif; -webkit-print-color-adjust: exact; }
    .ticket-wrapper { width:${widthAttr}; max-width:${widthAttr}; margin:0; border:0; padding:8px 8px 10px; font-size:14px; line-height:1.35; }
    .ticket-wrapper h2 { font-size:18px; margin:2px 0 6px; font-weight:700; text-align:center; }
    .ticket-meta { text-align:center; font-size:13px; margin-bottom:6px; font-weight:600; }
    table.ticket { width:100%; border-collapse:collapse; font-size:13px; }
    table.ticket th { border-bottom:1px dashed #444; padding:4px 0; font-weight:700; }
    table.ticket td { padding:3px 0; }
    .sep { border-top:1px dashed #444; margin:6px 0; }
    .tot-line { font-size:16px; font-weight:700; }
    .nota { font-size:12px; }
    .logo-box img { max-height:55px; display:block; margin:0 auto 4px; }
    .logo-box { margin-bottom:2px; }
    .badge { padding:2px 6px; font-size:11px; }
    .ticket-footer { text-align:center; font-size:12px; color:#555; margin-top:6px; font-weight:600; }
  `;
  win.document.write('<html><head><title>'+document.title+'</title><meta charset="utf-8"><base href="'+window.location.href+'"><style>'+css+'</style></head><body>'+contenido+'</body></html>');
  win.document.close();
  win.focus();
  setTimeout(function(){
    win.print();
    win.close();
  }, 150);
}
// Enviar formularios (legacy)
function envia(){ document.getElementById('form1')?.submit(); }
</script>
</body>
</html>