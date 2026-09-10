<?php include('includes.php');
require_once __DIR__ . '/inc/arca_tipo_factura.php';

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
$idVenta = (int)$venta['idVenta'];
$codVenta = (string)($venta['codVenta'] ?? '');
$metaBalmanz = getVentaBalmanzMetaByCod($codVenta);
$vendedoresMapa = obtenerMapaVendedoresBalmanz();
$atencion = resolverVendedorCajeroDisplay($venta, $metaBalmanz, $vendedoresMapa);
$numeroTicket = (int)($metaBalmanz['numero_venta'] ?? 0);
$esVentaBalmanz = !empty($metaBalmanz['es_balmanz']);
$origenVisual = ventaOrigenVisual((string)($venta['origen'] ?? ''), $metaBalmanz, $codVenta);
$esPedidoPrep = ($origenVisual['key'] === 'pedido');
$origenVentaTexto = $origenVisual['label'];
$codPedidoMostrar = trim((string)($origenVisual['ref'] ?? ''));
$fechaRaw = $venta['fecha'] ?? $venta['fechaAlta'] ?? $venta['fecha_venta'] ?? $venta['fechaVenta'] ?? $venta['created_at'] ?? null;
$fechaMostrar = ventaFormatearFechaHora($fechaRaw) ?: 'Sin fecha';
$usuarioVentaArr = isset($venta['idUsuario']) && is_numeric($venta['idUsuario']) ? getUsuario($venta['idUsuario']) : [];
$usuarioVenta = (is_array($usuarioVentaArr) && count($usuarioVentaArr) > 0) ? $usuarioVentaArr[0] : null;

$idClienteVenta = (int)($venta['idCliente'] ?? ($metaBalmanz['id_cliente'] ?? 0));
$clienteRow = null;
if ($idClienteVenta > 0) {
  $cliArr = get('clientes', $idClienteVenta, 'idCliente');
  if (!empty($cliArr[0]) && is_array($cliArr[0])) {
    $clienteRow = $cliArr[0];
  }
}

$condicionIvaId = 0;
if ($clienteRow && !empty($clienteRow['idCondicionIvaCliente'])) {
  $condicionIvaId = (int)$clienteRow['idCondicionIvaCliente'];
} elseif ($usuarioVenta && isset($usuarioVenta['idCondicionIva'])) {
  $condicionIvaId = (int)$usuarioVenta['idCondicionIva'];
}
$condicionIvaArr = $condicionIvaId > 0 ? getCondicionIva($condicionIvaId) : [];
$condicionIva = (is_array($condicionIvaArr) && count($condicionIvaArr) > 0) ? $condicionIvaArr[0] : null;

$localidadArr = isset($venta['idLocalidad']) ? getLocalidad($venta['idLocalidad']) : [];
$provinciaArr = isset($venta['idProvincia']) ? getProvincia($venta['idProvincia']) : [];
$nombreLocalidad = (is_array($localidadArr) && count($localidadArr) > 0 && isset($localidadArr[0]['nombre'])) ? $localidadArr[0]['nombre'] : 'SIN LOCALIDAD';
$nombreProvincia = (is_array($provinciaArr) && count($provinciaArr) > 0 && isset($provinciaArr[0]['nombre'])) ? $provinciaArr[0]['nombre'] : 'SIN PROVINCIA';

$razonSocial = trim((string)($clienteRow['razonSocialCliente'] ?? ''));
if ($razonSocial === '') {
  $razonSocial = trim((string)($clienteRow['nombre'] ?? ''));
}
if ($razonSocial === '') {
  $razonSocial = $usuarioVenta['txtCondicionIva2'] ?? ($venta['nombre'] ?? ($metaBalmanz['nombre_cliente'] ?? 'Consumidor Final'));
}
$condicionIvaNombre = $condicionIva['nombre'] ?? 'Consumidor Final';
$condicionIvaDatoClave = $condicionIva['dato'] ?? 'Documento';
$condicionIvaDatoValor = trim((string)($clienteRow['cuitCliente'] ?? ''));
if ($condicionIvaDatoValor === '') {
  $condicionIvaDatoValor = trim((string)($clienteRow['nroDocCliente'] ?? ''));
}
if ($condicionIvaDatoValor === '') {
  $condicionIvaDatoValor = $usuarioVenta['txtCondicionIva1'] ?? '-';
}
$direccionMostrar = $clienteRow['direccion'] ?? ($venta['direccion'] ?? '-');
$emailMostrar = $usuarioVenta['email'] ?? ($venta['email'] ?? '');
$celularMostrar = $venta['celular'] ?? ($clienteRow['telefono'] ?? ($usuarioVenta['celular'] ?? ''));
$estadoVenta = getEstadoVenta($venta['idEstadoVenta']);
$estadoVentaNombre = (is_array($estadoVenta) && count($estadoVenta) > 0 && isset($estadoVenta[0]['nombre_estado'])) ? $estadoVenta[0]['nombre_estado'] : '';
$claseEstado = '';
switch ($venta['idEstadoVenta']) {
  case 4: $claseEstado = 'bg-danger'; break;    
  case 2: $claseEstado = 'bg-success'; break;
  case 1: $claseEstado = 'bg-warning'; break;  
  case 0: $claseEstado = 'bg-primary'; break;
}

$cobro = getVentaCobroYArca($idVenta, $codVenta);
$estadoCobro = strtolower((string)($cobro['estado_cobro'] ?? ''));
$claseCobro = 'badge-secondary';
$textoCobro = $estadoCobro !== '' ? ucfirst($estadoCobro) : 'Sin cobro';
if ($estadoCobro === 'pagado') { $claseCobro = 'badge-success'; $textoCobro = 'Pagada'; }
elseif ($estadoCobro === 'parcial') { $claseCobro = 'badge-warning'; $textoCobro = 'Pago parcial'; }
elseif ($estadoCobro === 'pendiente') { $claseCobro = 'badge-danger'; $textoCobro = 'Pendiente de cobro'; }
elseif ($estadoCobro === 'cancelado') { $claseCobro = 'badge-secondary'; $textoCobro = 'Cancelada'; }

$facturasPorId = [];
foreach ($cobro['facturas'] as $faRow) {
  $facturasPorId[(int)$faRow['idFacturaArca']] = $faRow;
}

if (empty($cobro['pagos']) && trim((string)($venta['metodoPago'] ?? '')) !== '') {
  $cobro['pagos'][] = [
    'nombre' => (string)$venta['metodoPago'],
    'codigo' => '',
    'color' => '',
    'monto' => round((float)($venta['total'] ?? 0), 2),
    'referencia' => '',
    'detalle' => '',
    'estado' => $estadoCobro !== '' ? $estadoCobro : 'informado',
    'hora' => $cobro['cobrado_at'] ?: $fechaMostrar,
    'hora_raw' => '',
    'anulado' => false,
    'anulado_por' => '',
    'id_comprobante' => 0,
    'id_factura' => 0,
  ];
}

$efectivoVenta = round((float)($venta['efectivo'] ?? 0), 2);
$vueltoVenta = round((float)($venta['vuelto'] ?? 0), 2);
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
.venta-kpis {
  display: grid;
  grid-template-columns: repeat(4, minmax(140px, 1fr));
  gap: 8px;
  margin-bottom: 16px;
}
.venta-kpi {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 10px 12px;
  background: #f8fafc;
}
.venta-kpi .lbl {
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: .04em;
  color: #6b7280;
  font-weight: 700;
  margin-bottom: 2px;
}
.venta-kpi .val {
  font-size: 16px;
  font-weight: 700;
  color: #111827;
}
.venta-kpi .sub {
  font-size: 12px;
  color: #6b7280;
}
.venta-metodo-dot {
  display: inline-block;
  width: 10px;
  height: 10px;
  border-radius: 50%;
  margin-right: 6px;
  vertical-align: middle;
}
@media (max-width: 992px) {
  .venta-kpis { grid-template-columns: repeat(2, minmax(140px, 1fr)); }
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
                    <h3 class="card-title mb-1" style="font-weight:600;">
                      <?php if ($numeroTicket > 0): ?>
                        <span class="badge badge-primary font-weight-bold mr-1" style="font-size:1.1rem;"><i class="fas fa-receipt mr-1"></i>Ticket #<?= $numeroTicket ?></span>
                      <?php endif; ?>
                      Venta #<?= htmlspecialchars((string)$idVenta) ?> <small class="text-muted">(<?= htmlspecialchars($codVenta) ?>)</small>
                      <span class="badge <?= $claseEstado ?>"><?= $estadoVentaNombre ?></span>
                      <span class="badge <?= $claseCobro ?>"><?= $textoCobro ?></span>
                      <?php if($esPedidoPrep){ ?>
                        <span class="badge badge-primary"><i class="fas fa-clipboard-list"></i> Pedido</span>
                        <?php if($codPedidoMostrar !== ''){ ?>
                          <span class="badge badge-light"><?= htmlspecialchars($codPedidoMostrar) ?></span>
                        <?php } ?>
                      <?php } elseif($esVentaBalmanz){ ?>
                        <span class="badge <?= $origenVisual['badge'] ?>"><i class="fas <?= $origenVisual['icon'] ?>"></i> <?= htmlspecialchars($origenVisual['label']) ?></span>
                      <?php } ?>
                    </h3>
                    <small style="color:#666;">
                      Venta: <?= $fechaMostrar ?>
                      <?php if (!empty($atencion['vendedor'])): ?>
                        · Atendió: <strong><?= htmlspecialchars($atencion['vendedor']) ?></strong>
                      <?php endif; ?>
                      <?php if ($cobro['cobrado_at'] !== '' || !empty($atencion['cajero'])): ?>
                        · Cobro: <?= $cobro['cobrado_at'] ?: $fechaMostrar ?>
                        <?php if (!empty($atencion['cajero'])): ?>
                          por <strong><?= htmlspecialchars($atencion['cajero']) ?></strong>
                        <?php endif; ?>
                      <?php endif; ?>
                    </small>
                  </div>
                </div>
                <div class="text-right no-print">
                  <a class="btn btn-sm btn-info mr-1" href="venta_ticket.php?idVenta=<?= $idVenta ?>" target="_blank"><i class="fas fa-receipt"></i> Ticket Térmico</a>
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
                      <strong>Código Venta:</strong> <?=htmlspecialchars($codVenta)?><br>
                      <strong>ID Interno:</strong> #<?=$venta['idVenta']?><br>
                      <?php if ($numeroTicket > 0): ?>
                        <strong>N° Ticket Balmanz:</strong> <span class="badge badge-primary font-weight-bold">#<?= $numeroTicket ?></span><br>
                      <?php endif; ?>
                      <strong>Origen:</strong> <span class="badge <?=$origenVisual['badge']?>"><i class="fas <?=$origenVisual['icon']?>"></i> <?=htmlspecialchars($origenVentaTexto)?></span><br>
                      <?php if($esPedidoPrep && $codPedidoMostrar !== ''){ ?>
                        <strong>Pedido:</strong> <?=htmlspecialchars($codPedidoMostrar)?><br>
                      <?php } ?>
                      <?php if (!empty($atencion['vendedor'])) { ?>
                        <strong>Vendedor / Atendió:</strong> <?=htmlspecialchars($atencion['vendedor'])?><br>
                      <?php } ?>
                      <?php if (!empty($atencion['cajero'])) { ?>
                        <strong>Cajero / Cobro:</strong> <?=htmlspecialchars($atencion['cajero'])?><br>
                      <?php } ?>
                    </div>
                  </div>
                </div>

                <div class="venta-kpis">
                  <div class="venta-kpi">
                    <div class="lbl">Cajero</div>
                    <div class="val"><?= $cobro['cajero'] !== '' ? htmlspecialchars($cobro['cajero']) : '-' ?></div>
                    <div class="sub"><?= $cobro['cobrado_at'] !== '' ? 'Cobró el '.$cobro['cobrado_at'] : 'Sin hora de cobro' ?></div>
                  </div>
                  <div class="venta-kpi">
                    <div class="lbl">Estado de cobro</div>
                    <div class="val"><span class="badge <?=$claseCobro?>"><?=$textoCobro?></span></div>
                    <div class="sub"><?= count($cobro['pagos']) ?> método<?= count($cobro['pagos']) === 1 ? '' : 's' ?> de pago</div>
                  </div>
                  <div class="venta-kpi">
                    <div class="lbl">Total cobrado</div>
                    <div class="val">$<?=number_format((float)$cobro['total_pagado'], 2, ',', '.')?></div>
                    <div class="sub">Saldo $<?=number_format((float)$cobro['saldo_pendiente'], 2, ',', '.')?></div>
                  </div>
                  <div class="venta-kpi">
                    <div class="lbl">ARCA</div>
                    <div class="val"><?= count($cobro['facturas']) ?></div>
                    <div class="sub"><?= count($cobro['facturas']) === 1 ? 'factura asociada' : 'facturas asociadas' ?></div>
                  </div>
                </div>

                <h5 class="mb-2" style="font-weight:600;"><i class="fas fa-cash-register mr-1"></i> Cómo se cobró</h5>
                <div class="table-responsive mb-4">
                  <table class="table table-sm table-bordered table-striped mb-0">
                    <thead class="thead-light">
                      <tr>
                        <th>Método</th>
                        <th class="text-right">Monto</th>
                        <th>Hora</th>
                        <th>Cajero</th>
                        <th>Referencia</th>
                        <th>Estado</th>
                        <th>Factura ARCA</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($cobro['pagos'])) { ?>
                        <tr>
                          <td colspan="7" class="text-muted">No hay pagos registrados para esta venta.</td>
                        </tr>
                      <?php } else {
                        foreach ($cobro['pagos'] as $pago) {
                          $faPago = $facturasPorId[(int)($pago['id_factura'] ?? 0)] ?? null;
                          $colorPago = preg_match('/^#[0-9a-fA-F]{3,8}$/', (string)($pago['color'] ?? '')) ? $pago['color'] : '#6b7280';
                          $estadoPago = (string)($pago['estado'] ?? '');
                          $badgePago = 'badge-secondary';
                          if (!empty($pago['anulado']) || $estadoPago === 'rechazado') { $badgePago = 'badge-danger'; }
                          elseif (in_array($estadoPago, ['aplicado', 'aprobado', 'pagado'], true)) { $badgePago = 'badge-success'; }
                          elseif ($estadoPago === 'pendiente') { $badgePago = 'badge-warning'; }
                      ?>
                        <tr>
                          <td>
                            <span class="venta-metodo-dot" style="background:<?=htmlspecialchars($colorPago)?>"></span>
                            <?=htmlspecialchars((string)($pago['nombre'] ?: 'Pago'))?>
                          </td>
                          <td class="text-right">$<?=number_format((float)$pago['monto'], 2, ',', '.')?></td>
                          <td><?= htmlspecialchars((string)($pago['hora'] ?: $cobro['cobrado_at'] ?: '-')) ?></td>
                          <td><?= htmlspecialchars($cobro['cajero'] !== '' ? $cobro['cajero'] : '-') ?></td>
                          <td>
                            <?php
                              $refPago = (string)($pago['referencia'] ?? '');
                              echo $refPago !== '' ? htmlspecialchars($refPago) : '<span class="text-muted">-</span>';
                              if (!empty($pago['detalle']) && $pago['detalle'] !== $refPago) {
                                echo '<br><small class="text-muted">'.htmlspecialchars((string)$pago['detalle']).'</small>';
                              }
                            ?>
                          </td>
                          <td><span class="badge <?=$badgePago?>"><?= htmlspecialchars($estadoPago !== '' ? $estadoPago : '-') ?></span></td>
                          <td>
                            <?php if ($faPago) {
                              $idFaPago = (int)$faPago['idFacturaArca'];
                              $tipoFaPago = function_exists('arca_nombre_tipo_factura')
                                ? arca_nombre_tipo_factura((int)($faPago['idTipoFactura'] ?? 0))
                                : ('Tipo '.(int)($faPago['idTipoFactura'] ?? 0));
                              $caePago = trim((string)($faPago['cae'] ?? ''));
                              $pendienteFa = $caePago === '' || strlen($caePago) < 3;
                            ?>
                              <a href="<?= $pendienteFa ? 'facturas_arca.php?idFactura='.$idFaPago : 'factura_arca?idFactura='.$idFaPago ?>">
                                <?=htmlspecialchars($tipoFaPago)?> #<?=$idFaPago?>
                              </a>
                              <span class="badge <?=$pendienteFa ? 'badge-warning' : 'badge-success'?>"><?=$pendienteFa ? 'Pendiente CAE' : 'CAE'?></span>
                            <?php } else { ?>
                              <span class="text-muted">Sin factura</span>
                            <?php } ?>
                          </td>
                        </tr>
                      <?php }
                      } ?>
                    </tbody>
                  </table>
                </div>

                <h5 class="mb-2" style="font-weight:600;"><i class="fas fa-file-invoice-dollar mr-1"></i> Facturas ARCA asociadas</h5>
                <div class="table-responsive mb-4">
                  <table class="table table-sm table-bordered mb-0">
                    <thead class="thead-light">
                      <tr>
                        <th>Tipo</th>
                        <th>N° ARCA</th>
                        <th>Comprobante AFIP</th>
                        <th class="text-right">Monto</th>
                        <th>CAE</th>
                        <th>Fecha</th>
                        <th class="no-print">Acciones</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php if (empty($cobro['facturas'])) { ?>
                        <tr>
                          <td colspan="7" class="text-muted">
                            Esta venta no tiene facturas ARCA asociadas.
                            <?php if ($estadoCobro === 'pagado') { ?>
                              <br><small>Los cobros en efectivo no generan factura, salvo que esté habilitado en Configuración ARCA.</small>
                            <?php } ?>
                          </td>
                        </tr>
                      <?php } else {
                        foreach ($cobro['facturas'] as $fa) {
                          $idFa = (int)$fa['idFacturaArca'];
                          $tipoFa = function_exists('arca_nombre_tipo_factura')
                            ? arca_nombre_tipo_factura((int)($fa['idTipoFactura'] ?? 0))
                            : ('Tipo '.(int)($fa['idTipoFactura'] ?? 0));
                          $montoFa = function_exists('arca_monto_desde_factura') ? arca_monto_desde_factura($fa) : (float)($fa['importeTotal'] ?? ($fa['ImpTotal'] ?? 0));
                          $caeFa = trim((string)($fa['cae'] ?? ''));
                          $pendienteFa = $caeFa === '' || strlen($caeFa) < 3;
                          $ptoFa = (int)($fa['PtoVta'] ?? ($fa['ptoVenta'] ?? 0));
                          $nroAfip = (int)($fa['idComprobanteAfip'] ?? 0);
                          $nroAfipTxt = $nroAfip > 0 ? sprintf('%04d-%08d', $ptoFa, $nroAfip) : '-';
                          $fechaFa = ventaFormatearFechaHora($fa['fechaEmision'] ?? ($fa['fecha'] ?? ''));
                          $esNC = in_array((int)($fa['idTipoFactura'] ?? 0), [3, 8, 13], true);
                      ?>
                        <tr>
                          <td><span class="badge <?=$esNC ? 'badge-warning' : 'badge-info'?>"><?=htmlspecialchars($tipoFa)?></span></td>
                          <td>#<?=$idFa?></td>
                          <td><?=htmlspecialchars($nroAfipTxt)?></td>
                          <td class="text-right">$<?=number_format($montoFa, 2, ',', '.')?></td>
                          <td>
                            <?php if ($pendienteFa) { ?>
                              <span class="badge badge-warning">Pendiente</span>
                            <?php } else { ?>
                              <code><?=htmlspecialchars($caeFa)?></code>
                            <?php } ?>
                          </td>
                          <td><?= htmlspecialchars($fechaFa !== '' ? $fechaFa : '-') ?></td>
                          <td class="no-print">
                            <?php if ($pendienteFa) { ?>
                              <a class="btn btn-sm btn-primary" href="facturas_arca.php?idFactura=<?=$idFa?>">Procesar</a>
                            <?php } else { ?>
                              <a class="btn btn-sm btn-info" href="factura_arca?idFactura=<?=$idFa?>"><i class="fas fa-eye"></i> Ver</a>
                            <?php } ?>
                          </td>
                        </tr>
                      <?php }
                      } ?>
                    </tbody>
                  </table>
                </div>
                <h5 class="mb-2" style="font-weight:600;"><i class="fas fa-box-open mr-1"></i> Productos</h5>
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
                          $idUnidad = (is_array($producto) && isset($producto['idUnidad'])) ? (int)$producto['idUnidad'] : 0;
                          $unidad = ($idUnidad > 0) ? getUnidad($idUnidad) : null;
                          $simbolo_unidad = (is_array($unidad) && count($unidad) > 0 && isset($unidad[0]['simbolo'])) ? strtoupper(trim($unidad[0]['simbolo'])) : '';
                          if ($simbolo_unidad === '') {
                            $simbolo_unidad = ($idUnidad === 1) ? 'UN' : 'KG';
                          }
                          $esUnidad = ($idUnidad === 1 || $simbolo_unidad === 'UN' || $simbolo_unidad === 'U');
                          if (isset($value['idProductoStock']) && is_numeric($value['idProductoStock']) && $value['idProductoStock'] > 0) {
                            $stock = getProductoStock($value['idProductoStock']);
                            $cantidad = (is_array($stock) && count($stock) > 0 && isset($stock[0]['unidades'])) ? (float)$stock[0]['unidades'] : 0;
                          } else {
                            $cantidad = (float)$value['cantidad'];
                          }
                          $cantTxt = $esUnidad ? (((int)round($cantidad) == $cantidad) ? (int)$cantidad : number_format($cantidad, 2, ',', '.')) : number_format($cantidad, 3, ',', '.');
                          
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
                          <td><?=$cantTxt?> <?=$simbolo_unidad?></td>
                          <td>$<?=number_format($value['precio'], 2, ',', '.')?></td>
                          <td>$<?=number_format($value['totalLinea'], 2, ',', '.')?></td>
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
                      <h4 style="margin:0 0 8px; font-weight:700;" class="text-right">Total: $<?=number_format($totalVenta,2, ',', '.')?></h4>
                      <div class="text-right" style="font-size:14px;">
                        <div>Cobrado: $<?=number_format((float)$cobro['total_pagado'], 2, ',', '.')?></div>
                        <div>Saldo: $<?=number_format((float)$cobro['saldo_pendiente'], 2, ',', '.')?></div>
                        <?php if ($efectivoVenta > 0) { ?>
                          <div>Efectivo recibido: $<?=number_format($efectivoVenta, 2, ',', '.')?></div>
                        <?php } ?>
                        <?php if ($vueltoVenta > 0) { ?>
                          <div>Vuelto: $<?=number_format($vueltoVenta, 2, ',', '.')?></div>
                        <?php } ?>
                      </div>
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
<script>
function envia(){
  document.getElementById('form1').submit();
}

function printJS(elementId){
  window.print();
}
</script>