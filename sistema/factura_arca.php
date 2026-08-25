<?php
declare(strict_types=1);

// === QR helpers (genera PNG en binario, sin enviar headers) ===
$qrLegacyPath = __DIR__ . '/clases/phpqrcode/phpqrcode.php';
if (is_file($qrLegacyPath)) {
  require_once $qrLegacyPath;
}
if (!function_exists('h')) {
  function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
}
if (!function_exists('qr_png_binary')) {
  function qr_png_binary(string $data, int $size = 5): string {
    if (!class_exists('QRcode')) {
      return '';
    }
    ob_start();
    QRcode::png($data, null, QR_ECLEVEL_L, $size);
    $png = ob_get_clean();
    return ($png === false) ? '' : $png;
  }
}

include('includes.php');
require_once __DIR__ . '/inc/arca_tipo_factura.php';

if (!function_exists('qr_library_available')) {
  function qr_library_available(): bool {
    return class_exists('QRcode') && defined('QR_ECLEVEL_L');
  }
}

// ================== Validaciones ==================
if (!isset($_GET['idFactura']) || !is_numeric($_GET['idFactura'])) {
  alertarNew('Error', 'Parámetro inválido', 'danger');
  redireccionarLento('facturas_arca');
  exit();
}
$idFacturaArca = (int)$_GET['idFactura'];

// ================== Buscar factura ==================
$factura = get('facturas_arca', $idFacturaArca, 'idFacturaArca');
if (empty($factura)) {
  alertarNew('Error', 'Factura no encontrada', 'danger');
  redireccionarLento('facturas_arca');
  exit();
}
$fx = $factura[0];

// Relacionados
$venta = null;
if (!empty($fx['idVenta'])) {
  $ventaRows = getVenta((int)$fx['idVenta']);
  $venta = !empty($ventaRows[0]) ? $ventaRows[0] : null;
}
$clienteFx = arca_resolver_cliente_desde_factura($fx);

$comp = null;
try {
  $compRows = consultar(
    ['idComprobante' => (int)($fx['idComprobante'] ?? 0)],
    'SELECT * FROM comprobantes_pago WHERE idComprobante = :idComprobante LIMIT 1'
  );
  $comp = !empty($compRows[0]) ? $compRows[0] : null;
} catch (Throwable $e) {
  $comp = null;
}
if (!$comp && !empty($fx['idComprobante'])) {
  try {
    $compRows = get('comprobantes', (int)$fx['idComprobante'], 'idComprobante');
    $comp = !empty($compRows[0]) ? $compRows[0] : null;
  } catch (Throwable $e) {
    $comp = null;
  }
}

// ================== Mapeos y datos ==================
$tipoMap = [
  1  => 'Factura A',  2  => 'Nota de Débito A',  3  => 'Nota de Crédito A',
  6  => 'Factura B',  7  => 'Nota de Débito B',  8  => 'Nota de Crédito B',
  11 => 'Factura C', 12 => 'Nota de Débito C', 13 => 'Nota de Crédito C',
];
$tipoDesc = $tipoMap[(int)$fx['idTipoFactura']] ?? ('Tipo '.$fx['idTipoFactura']);

// Importes (nombres según tu tabla)
$impNeto  = (float)($fx['ImpNeto'] ?? ($fx['importeNeto'] ?? 0));
$impIva   = (float)($fx['ImpIva'] ?? ($fx['importeIVA'] ?? 0));
$impTotal = arca_monto_desde_factura($fx);
$moneda   = (string)($fx['moneda']  ?? 'PES');

// Identificación AFIP — leer de qrData como fuente de verdad si la columna es 0
$qrPayload = [];
if (!empty($fx['qrData'])) {
  $qrPayload = json_decode($fx['qrData'], true) ?: [];
}
$ptoVta   = ((int)($fx['PtoVta']  ?? 0)) ?: ((int)($fx['ptoVenta'] ?? 0) ?: (int)($qrPayload['ptoVta']  ?? 0));
$cbteTipo = ((int)($fx['CbteTipo'] ?? 0)) ?: (int)($qrPayload['tipoCmp'] ?? (int)($fx['idTipoFactura'] ?? 0));
$docTipo  = (int)($fx['DocTipo'] ?? ($fx['tipoDoc'] ?? 0));
$docNro   = (string)($fx['DocNro'] ?? ($fx['nroDoc'] ?? ''));

// CAE / Vencimiento / Nro AFIP
$cae     = (string)($fx['cae'] ?? '');
$vtoCae  = (string)($fx['vtoCae'] ?? ($fx['caeFchVto'] ?? ''));
$nroAfip = (string)($fx['idComprobanteAfip'] ?? '');
$fechaEmi= (string)($fx['fecha'] ?? ($fx['fechaEmision'] ?? ''));

$rSocial = (string)($fx['rSocial'] ?: ($clienteFx['razonSocialCliente'] ?? '') ?: ($clienteFx['nombre'] ?? ''));

// Observaciones (JSON o texto)
$observacionesTxt = '';
if (!empty($fx['observacion'])) {
  $obs = json_decode($fx['observacion'], true);
  if (is_array($obs)) {
    $lista = [];
    if (isset($obs['Observaciones']['Obs'])) {
      $o = $obs['Observaciones']['Obs'];
      if (!is_array($o)) $o = [$o];
      foreach ($o as $item) {
        $code = $item['Code'] ?? '';
        $msg  = $item['Msg']  ?? '';
        $lista[] = trim("{$code}: {$msg}");
      }
    } else {
      $lista[] = json_encode($obs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    $observacionesTxt = implode(" | ", array_filter($lista));
  } else {
    $observacionesTxt = (string)$fx['observacion'];
  }
}

// ================== QR ==================
// Normalizar tipos AFIP (codAut y cuit deben ser enteros según RG 4291)
function afipQrNormalizar(array $p): array {
  if (isset($p['codAut'])) $p['codAut'] = (int)$p['codAut'];
  if (isset($p['cuit']))   $p['cuit']   = (int)$p['cuit'];
  if (isset($p['importe'])) $p['importe'] = round((float)$p['importe'], 2);
  return $p;
}
// URL del QR (según spec RG 4291 - para imagen QR escaneada por teléfono)
$afipUrl = '';
// URL de verificación manual en el navegador (pre-llena el formulario de constatación)
$afipVerifyUrl = '';
// Siempre reconstruir desde qrData para aplicar normalización de tipos
$qrDataRaw = $fx['qrData'] ?? '';
if (!empty($qrDataRaw)) {
  $payload = json_decode($qrDataRaw, true);
  if (is_array($payload) && !empty($payload)) {
    $payload = afipQrNormalizar($payload);
    $b64 = rtrim(strtr(base64_encode(json_encode($payload, JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
    // Usamos serviciosweb para QR y botón verificar (www.afip.gob.ar/fe/qr/ está discontinuado)
    $afipUrl       = 'https://serviciosweb.afip.gob.ar/genericos/comprobantes/cae.aspx?p='.$b64;
    $afipVerifyUrl = 'https://serviciosweb.afip.gob.ar/genericos/comprobantes/cae.aspx?p='.$b64;
  }
} elseif (!empty($fx['qrUrl'])) {
  $afipUrl = (string)$fx['qrUrl'];
  $afipVerifyUrl = $afipUrl; // fallback
}
$qrBase64 = '';
if ($afipUrl) {
  $png = qr_png_binary($afipUrl, 6);
  if ($png !== '') $qrBase64 = base64_encode($png);
}

// Formateo de fechas
$vtoCaeFmt    = '-';
$vtoCaeVencido = false;
if (!empty($vtoCae)) {
  // Puede venir como YYYYMMDD o YYYY-MM-DD
  $dt = strlen($vtoCae) === 8
    ? \DateTime::createFromFormat('Ymd', $vtoCae)
    : \DateTime::createFromFormat('Y-m-d', substr($vtoCae,0,10));
  if ($dt) {
    $vtoCaeFmt = $dt->format('d/m/Y');
    $vtoCaeVencido = $dt < new \DateTime('today');
  }
}
$fechaEmiFmt = $fechaEmi ? date('d/m/Y H:i', strtotime($fechaEmi)) : '-';

// Tipo documento receptor
$docTipoLabel = match($docTipo) {
  80 => 'CUIT', 96 => 'DNI', 86 => 'CUIL', 87 => 'CDI',
  89 => 'LE', 90 => 'LC', 91 => 'CI Extranjera', 95 => 'CI Buenos Aires',
  99 => 'Consumidor Final', default => "Doc. {$docTipo}"
};

// Número de comprobante formateado: XXXXX-XXXXXXXX
$nroAfipFmt = $nroAfip
  ? sprintf('%05d-%08d', $ptoVta, (int)$nroAfip)
  : '-';

// Colores por tipo de comprobante
$tipoBadgeColor = match($cbteTipo) {
  1,2,3   => 'danger',   // A
  6,7,8   => 'primary',  // B
  11,12,13=> 'success',  // C
  default  => 'secondary'
};

// Observaciones AFIP
$obsPretty = [];
if (!empty($fx['observacion'])) {
  $obsJson = json_decode($fx['observacion'], true);
  $obsItems = [];
  if (isset($obsJson['Observaciones']['Obs']))    $obsItems = is_array($obsJson['Observaciones']['Obs']) ? $obsJson['Observaciones']['Obs'] : [$obsJson['Observaciones']['Obs']];
  elseif (isset($obsJson['Obs']))                 $obsItems = is_array($obsJson['Obs']) ? $obsJson['Obs'] : [$obsJson['Obs']];
  foreach ($obsItems as $o) {
    if (!empty($o['Code']) || !empty($o['Msg'])) $obsPretty[] = ['code'=>$o['Code']??'','msg'=>$o['Msg']??''];
  }
}

// ================== MODO PDF ==================
if (!empty($_GET['pdf'])) {
  // — Emisor —
  $emisorNombre  = (string)($config['nombre_empresa'] ?? 'Empresa');
  $emisorCuit    = (string)($qrPayload['cuit'] ?? $config['afip_cuit'] ?? '');
  $emisorCuitFmt = preg_replace('/(\d{2})(\d{8})(\d{1})/', '$1-$2-$3', $emisorCuit);

  // — Presentación del tipo —
  $tipoBadgeCss = match($cbteTipo) { 1,2,3=>'#b71c1c', 6,7,8=>'#1565c0', 11,12,13=>'#2e7d32', default=>'#424242' };
  $letraMap     = [1=>'A',2=>'A',3=>'A', 6=>'B',7=>'B',8=>'B', 11=>'C',12=>'C',13=>'C'];
  $letra        = $letraMap[$cbteTipo] ?? '?';
  $tipoCorto    = match($cbteTipo) {
    1,6,11  => 'FACTURA',
    2,7,12  => 'NOTA DE DÉBITO',
    3,8,13  => 'NOTA DE CRÉDITO',
    default => 'COMPROBANTE',
  };

  // — Forma de pago (desde comprobante) —
  $metodoPagoNombre = 'Contado';
  if (!empty($comp['observaciones'])) {
    $obsComp = (string)$comp['observaciones'];
    if (preg_match('/Balmanz\s+(.+)$/i', $obsComp, $mPago)) {
      $metodoPagoNombre = trim($mPago[1]);
    }
  }
  if ($metodoPagoNombre === 'Contado' && !empty($comp['idOrigenComprobante'])) {
    $origenMap = [0 => 'Transferencia', 1 => 'Efectivo', 2 => 'Mercado Pago'];
    $metodoPagoNombre = $origenMap[(int)$comp['idOrigenComprobante']] ?? $metodoPagoNombre;
  }
  if (!empty($comp['idMetodoPago'])) {
    try {
      $mpRow = get('metodos_pago', (int)$comp['idMetodoPago'], 'idMetodoPago');
      if (!empty($mpRow[0]['nombre'])) {
        $metodoPagoNombre = $mpRow[0]['nombre'];
      }
    } catch (Throwable $e) {
      // sin tabla metodos_pago
    }
  }

  // — Condición IVA receptor —
  $condIvaRec = match(true) {
    in_array($cbteTipo,[1,2,3])     => 'Responsable Inscripto',
    $docTipo == 99 || (int)$docNro <= 0 => 'Consumidor Final',
    in_array($cbteTipo,[11,12,13])  => 'Monotributista',
    default                         => 'Consumidor Final',
  };

  // — Datos del receptor para mostrar —
  $esFcA = in_array($cbteTipo, [1,2,3]); // Tipo A = Responsable Inscripto

  $recDocNro = preg_replace('/\D/', '', (string)$docNro);
  if ($recDocNro === '' || $recDocNro === '0') {
    $recDocNro = preg_replace('/\D/', '', (string)($clienteFx['cuitCliente'] ?? ($clienteFx['nroDocCliente'] ?? '')));
  }
  if ($recDocNro === '0') {
    $recDocNro = '';
  }

  if ($esFcA) {
    $recNombre   = ($fx['rSocial'] ?: '') ?: (($clienteFx['razonSocialCliente'] ?? '') ?: ($clienteFx['nombre'] ?? '—'));
    $recDocLabel = 'CUIT';
    $recDomicilio= (string)($clienteFx['direccion'] ?? '');
  } else {
    $recNombre   = ($fx['rSocial'] ?: '') ?: (($clienteFx['nombre'] ?? '') ?: 'Consumidor Final');
    $recDocLabel = strlen($recDocNro) === 11 ? 'CUIT' : 'DNI';
    $recDomicilio= (string)($clienteFx['direccion'] ?? '');
  }

  // — Ítems de la venta —
  $ventaItems = !empty($fx['idVenta']) ? (getVentaDetalle((int)$fx['idVenta']) ?: []) : [];
  $descPct    = !empty($venta['descuento']) ? (float)$venta['descuento'] : 0.0;
  $factor     = max(0.0001, 1 - $descPct / 100);

  $itemsConTotal = [];
  foreach ($ventaItems as $it) {
    $cant       = (int)$it['cantidad'];
    $precio     = (float)$it['precio'];
    $ignoraDesc = (int)($it['ignoraDescuentos'] ?? 0);
    $esEnvio    = ($it['codigo'] === 'ENVIO' || (int)($it['idProducto'] ?? 0) === 0);
    $fl         = ($ignoraDesc || $esEnvio) ? 1.0 : $factor;
    $total      = round($precio * $cant * $fl, 2);
    $itemsConTotal[] = $it + ['_unit' => ($cant > 0 ? round($total/$cant,2) : $precio), '_total' => $total];
  }
  ?><!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= h($tipoCorto) ?> <?= h($letra) ?> – <?= h($nroAfipFmt) ?></title>
  <style>
    *, *::before, *::after { box-sizing:border-box; margin:0; padding:0; }
    body { font-family: Arial, Helvetica, sans-serif; font-size: 11.5px; color: #1a1a1a; background: #e0e0e0; }
    .page { width:210mm; min-height:297mm; background:#fff; margin:10px auto; padding:10mm 12mm; box-shadow:0 2px 14px rgba(0,0,0,.18); }

    /* ENCABEZADO */
    .hdr { display:flex; border:2px solid #1a1a1a; margin-bottom:5mm; }
    .hdr-l { flex:1; padding:4mm 5mm; border-right:2px solid #1a1a1a; }
    .hdr-c { width:40mm; flex:none; display:flex; flex-direction:column; align-items:center; justify-content:center;
             padding:3mm; border-right:2px solid #1a1a1a; background:#fafafa; }
    .hdr-r { flex:1; padding:4mm 5mm; }
    .letra-box { width:30mm; height:30mm; border:2.5px solid #1a1a1a; display:flex; align-items:center; justify-content:center;
                 font-size:28pt; font-weight:900; color:<?= h($tipoBadgeCss) ?>; }
    .tipo-lbl { font-size:7pt; font-weight:700; letter-spacing:.5px; text-transform:uppercase;
                color:<?= h($tipoBadgeCss) ?>; text-align:center; margin-top:1.5mm; }
    .nro-cmp  { font-size:11pt; font-weight:700; text-align:center; margin-top:1mm; }
    .copia-lbl { font-size:7pt; color:#888; text-align:center; margin-top:0.5mm; }
    .co-name  { font-size:15pt; font-weight:800; margin-bottom:2mm; }
    .co-sub   { font-size:9pt; color:#444; margin-bottom:1mm; }
    .hdr-tbl  { width:100%; border-collapse:collapse; font-size:10.5px; }
    .hdr-tbl td { padding:1.2mm 1mm; vertical-align:top; }
    .hdr-tbl td:first-child { color:#666; white-space:nowrap; width:40mm; }
    .hdr-tbl td:last-child  { font-weight:700; }

    /* SECCIONES */
    .sec      { border:1px solid #c0c0c0; margin-bottom:4mm; border-radius:2px; }
    .sec-head { padding:1.8mm 4mm; font-size:8pt; font-weight:700; text-transform:uppercase;
                letter-spacing:.8px; color:#fff; background:<?= h($tipoBadgeCss) ?>; }
    .sec-body { padding:3mm 4mm; }

    /* GRID */
    .two-col { display:flex; gap:4mm; }
    .two-col > * { flex:1; }

    /* TABLA INFO */
    .tbl-i { width:100%; border-collapse:collapse; font-size:10.5px; }
    .tbl-i td { padding:1.5mm 2mm; vertical-align:top; }
    .tbl-i td:first-child { color:#666; width:44mm; }
    .tbl-i td:last-child  { font-weight:600; }

    /* TABLA ÍTEMS */
    .tbl-items { width:100%; border-collapse:collapse; font-size:10.5px; }
    .tbl-items thead tr { background:#1a1a1a; color:#fff; }
    .tbl-items thead th { padding:2.5mm 3mm; font-size:8pt; font-weight:600; text-transform:uppercase; letter-spacing:.4px; }
    .tbl-items tbody tr { border-bottom:1px solid #ebebeb; }
    .tbl-items tbody tr:nth-child(even) { background:#fafafa; }
    .tbl-items tbody td { padding:2mm 3mm; vertical-align:top; }
    .tbl-items tfoot td { padding:2mm 3mm; font-size:10.5px; }
    .tbl-items tfoot .row-sub  td { border-top:1px solid #ccc; color:#555; }
    .tbl-items tfoot .row-desc td { color:#b71c1c; }
    .tbl-items tfoot .row-tot  td { border-top:2.5px solid #1a1a1a; font-size:13pt; font-weight:800; background:#f0f0f0; }
    .tr { text-align:right; } .tc { text-align:center; }
    .text-muted { color:#888; font-size:9px; }

    /* CAE + QR */
    .cae-qr { display:flex; gap:4mm; margin-bottom:4mm; }
    .cae-blk { flex:1; }
    .qr-blk  { width:46mm; flex:none; }
    .qr-blk .sec-body { text-align:center; padding:3mm; }
    .qr-blk img { width:40mm; height:40mm; display:block; margin:0 auto 1.5mm; }
    .qr-lbl  { font-size:7pt; color:#888; }

    /* BADGES */
    .badge     { display:inline-block; padding:.5mm 2.5mm; border-radius:2px; font-size:7.5pt; font-weight:700; }
    .badge-ok  { background:#2e7d32; color:#fff; }
    .badge-warn { background:#b71c1c; color:#fff; }

    /* PIE LEGAL */
    .footer-legal { margin-top:5mm; font-size:7pt; color:#aaa; text-align:center;
                    border-top:1px solid #e0e0e0; padding-top:2mm; line-height:1.6; }

    /* BARRA ACCIÓN */
    .noprint { position:sticky; top:0; z-index:100; background:#263238; color:#fff;
               padding:8px 16px; display:flex; align-items:center; gap:8px;
               font-family:Arial,sans-serif; font-size:13px; }
    .noprint span { flex:1; font-weight:600; }
    .btn-a { padding:6px 16px; border:none; border-radius:4px; cursor:pointer; font-size:12px; font-weight:600; }
    .btn-print  { background:#43a047; color:#fff; }
    .btn-cancel { background:#546e7a; color:#fff; }

    @media print {
      body   { background:#fff; }
      .page  { margin:0; padding:8mm 10mm; box-shadow:none; width:100%; }
      .noprint { display:none !important; }
      *, body { -webkit-print-color-adjust:exact!important; print-color-adjust:exact!important; }
    }
  </style>
</head>
<body>

<div class="noprint">
  <span>📄 <?= h($tipoCorto) ?> <?= h($letra) ?> &nbsp;·&nbsp; <?= h($nroAfipFmt) ?></span>
  <button class="btn-a btn-print"  onclick="window.print()">🖨 Imprimir / Guardar PDF</button>
  <button class="btn-a btn-cancel" onclick="window.close()">✕ Cerrar</button>
</div>

<div class="page">

  <!-- ═══ ENCABEZADO ═══ -->
  <div class="hdr">
    <div class="hdr-l">
      <div class="co-name"><?= h($emisorNombre) ?></div>
      <?php if ($emisorCuitFmt): ?>
        <div class="co-sub">CUIT: <strong><?= h($emisorCuitFmt) ?></strong></div>
      <?php endif; ?>
      <div class="co-sub">Condición IVA: <strong>Responsable Inscripto</strong></div>
    </div>
    <div class="hdr-c">
      <div class="letra-box"><?= h($letra) ?></div>
      <div class="tipo-lbl"><?= h($tipoCorto) ?></div>
      <div class="nro-cmp">N° <?= h($nroAfipFmt) ?></div>
      <div class="copia-lbl">ORIGINAL</div>
    </div>
    <div class="hdr-r">
      <table class="hdr-tbl">
        <tr><td>Fecha de emisión</td><td><?= h($fechaEmiFmt) ?></td></tr>
        <tr><td>Punto de venta</td><td><?= $ptoVta > 0 ? sprintf('%05d',$ptoVta) : '—' ?></td></tr>
        <tr><td>Forma de pago</td><td><?= h($metodoPagoNombre) ?></td></tr>
        <?php if (!empty($venta['codVenta'])): ?>
          <tr><td>Ref. interna</td><td><?= h($venta['codVenta']) ?></td></tr>
        <?php endif; ?>
      </table>
    </div>
  </div>

  <!-- ═══ RECEPTOR ═══ -->
  <div class="sec">
    <div class="sec-head">Datos del receptor</div>
    <div class="sec-body">
      <div class="two-col">
        <div>
          <table class="tbl-i">
            <tr><td><?= $esFcA ? 'Razón Social' : 'Nombre y Apellido' ?></td>
                <td><?= h($recNombre) ?></td></tr>
            <tr><td><?= h($recDocLabel) ?></td>
                <td><?= $recDocNro !== '' ? h($recDocNro) : '<span style="color:#999">Sin especificar</span>' ?></td></tr>
            <?php if ($esFcA && $recDomicilio !== ''): ?>
              <tr><td>Domicilio fiscal</td><td><?= h($recDomicilio) ?></td></tr>
            <?php endif; ?>
          </table>
        </div>
        <div>
          <table class="tbl-i">
            <tr><td>Condición IVA</td><td><?= h($condIvaRec) ?></td></tr>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- ═══ DETALLE ═══ -->
  <div class="sec" style="margin-bottom:4mm">
    <div class="sec-head">Detalle de productos / servicios</div>
    <div class="sec-body" style="padding:0">
      <table class="tbl-items">
        <thead>
          <tr>
            <th class="tc" style="width:15mm">Cód.</th>
            <th>Descripción</th>
            <th class="tc" style="width:14mm">Cant.</th>
            <th class="tr" style="width:28mm">P. Unitario</th>
            <th class="tr" style="width:30mm">Subtotal</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($itemsConTotal)): ?>
            <?php foreach ($itemsConTotal as $it): ?>
            <tr>
              <td class="tc" style="color:#999"><?= h($it['codigo'] ?? '') ?></td>
              <td>
                <strong><?= h($it['nombre'] ?? '') ?></strong>
                <?php if (!empty($it['detalle'])): ?><br><span class="text-muted"><?= h($it['detalle']) ?></span><?php endif; ?>
                <?php if (!empty($it['presentacion'])): ?><br><span class="text-muted"><?= h($it['presentacion']) ?></span><?php endif; ?>
              </td>
              <td class="tc"><?= (int)$it['cantidad'] ?></td>
              <td class="tr">$ <?= formatearNumero($it['_unit']) ?></td>
              <td class="tr">$ <?= formatearNumero($it['_total']) ?></td>
            </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5" class="tc" style="padding:4mm;color:#aaa">Sin detalle de ítems disponible</td></tr>
          <?php endif; ?>
        </tbody>
        <tfoot>
          <?php if ($descPct > 0): ?>
          <?php $bruto = array_sum(array_column($itemsConTotal,'_total')) / $factor; ?>
          <tr class="row-sub">
            <td colspan="4" class="tr">Subtotal</td>
            <td class="tr">$ <?= formatearNumero($bruto) ?></td>
          </tr>
          <tr class="row-desc">
            <td colspan="4" class="tr">Descuento (<?= (int)$descPct ?>%)</td>
            <td class="tr">- $ <?= formatearNumero($bruto - $bruto * $factor) ?></td>
          </tr>
          <?php endif; ?>
          <?php if ($impNeto > 0): ?>
          <tr class="row-sub">
            <td colspan="4" class="tr">Subtotal neto gravado</td>
            <td class="tr">$ <?= formatearNumero($impNeto) ?></td>
          </tr>
          <tr class="row-sub">
            <td colspan="4" class="tr">IVA 21%</td>
            <td class="tr">$ <?= formatearNumero($impIva) ?></td>
          </tr>
          <?php endif; ?>
          <tr class="row-tot">
            <td colspan="4" class="tr">TOTAL</td>
            <td class="tr">$ <?= formatearNumero($impTotal) ?></td>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>

  <!-- ═══ CAE + QR ═══ -->
  <div class="cae-qr">
    <div class="cae-blk sec">
      <div class="sec-head">Autorización AFIP – CAE</div>
      <div class="sec-body">
        <table class="tbl-i">
          <tr><td>CAE N°</td>
              <td><strong style="letter-spacing:.5px"><?= h($cae ?: '—') ?></strong></td></tr>
          <tr><td>Vto. CAE</td>
              <td><?= h($vtoCaeFmt) ?>
                <?php if (!empty($vtoCaeFmt) && $vtoCaeFmt !== '-'): ?>
                  &nbsp;<?php if (!empty($vtoCaeVencido)): ?>
                    <span class="badge badge-warn">VENCIDO</span>
                  <?php else: ?>
                    <span class="badge badge-ok">VIGENTE</span>
                  <?php endif; ?>
                <?php endif; ?>
              </td></tr>
          <tr><td>Moneda</td><td><?= h($moneda === 'PES' ? 'Pesos Argentinos' : $moneda) ?></td></tr>
          <tr><td>CUIT Emisor</td><td><?= h($emisorCuitFmt ?: '—') ?></td></tr>
        </table>
      </div>
    </div>
    <?php if ($qrBase64): ?>
    <div class="qr-blk sec">
      <div class="sec-head" style="text-align:center">Verificar en AFIP</div>
      <div class="sec-body">
        <img src="data:image/png;base64,<?= $qrBase64 ?>" alt="QR AFIP">
        <div class="qr-lbl">Escaneá con la cámara del celular</div>
      </div>
    </div>
    <?php endif; ?>
  </div>

  <?php if (!empty($obsPretty)): ?>
  <div class="sec">
    <div class="sec-head">Observaciones AFIP</div>
    <div class="sec-body">
      <?php foreach ($obsPretty as $o): ?>
        <div style="margin-bottom:1mm;font-size:10px">
          <?php if ($o['code']): ?><strong>#<?= h($o['code']) ?></strong> — <?php endif; ?>
          <?= h($o['msg']) ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <div class="footer-legal">
    Comprobante autorizado por ARCA &nbsp;·&nbsp;
    <?= h($tipoCorto) ?> <?= h($letra) ?> N° <?= h($nroAfipFmt) ?> &nbsp;·&nbsp;
    Emitido el <?= h(date('d/m/Y H:i', strtotime($fechaEmi ?: 'now'))) ?> &nbsp;·&nbsp;
    <?= h($emisorNombre) ?><?php if ($emisorCuitFmt): ?> &nbsp;·&nbsp; CUIT <?= h($emisorCuitFmt) ?><?php endif; ?>
  </div>

</div><!-- .page -->
<script>
  window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 700); });
</script>
</body>
</html>
<?php
  exit;
}

// ================== Presentación ==================
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
          <h1 class="m-0 h4">
            <span class="badge badge-<?= $tipoBadgeColor ?> mr-2"><?= htmlspecialchars($tipoDesc) ?></span>
            <?= htmlspecialchars($nroAfipFmt) ?>
          </h1>
          <?php if (!empty($cae)): ?>
            <small class="text-muted">CAE <b><?= htmlspecialchars($cae) ?></b>
              <?php if (!empty($vtoCaeFmt)): ?>
                · Vence <?= $vtoCaeFmt ?>
                <?php if (!empty($vtoCaeVencido)): ?>
                  <span class="badge badge-danger ml-1">Vencido</span>
                <?php else: ?>
                  <span class="badge badge-success ml-1">Vigente</span>
                <?php endif; ?>
              <?php endif; ?>
            </small>
          <?php endif; ?>
        </div>
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="index">Inicio</a></li>
          <li class="breadcrumb-item"><a href="facturas_arca">Facturas ARCA</a></li>
          <li class="breadcrumb-item active">#<?= $idFacturaArca ?></li>
        </ol>
      </div>
    </div>
  </div>


  <section class="content">
    <div class="container-fluid">

      <div class="row">

        <!-- ====== Columna principal ====== -->
        <div class="col-lg-8">

          <!-- DATOS DEL COMPROBANTE -->
          <div class="card card-outline card-<?= $tipoBadgeColor ?>">
            <div class="card-header d-flex justify-content-between align-items-center">
              <h3 class="card-title mb-0">
                <i class="fas fa-file-invoice mr-1"></i>
                Comprobante AFIP
              </h3>
              <div>
                <a class="btn btn-sm btn-outline-secondary mr-1" href="facturas_arca">
                  <i class="fas fa-arrow-left"></i> Volver
                </a>
                <a class="btn btn-sm btn-danger mr-1"
                   href="factura_arca?idFactura=<?= $idFacturaArca ?>&pdf=1"
                   target="_blank" rel="noopener">
                  <i class="fas fa-file-pdf"></i> Exportar PDF
                </a>
                <button class="btn btn-sm btn-outline-primary" onclick="window.print()">
                  <i class="fas fa-print"></i> Imprimir
                </button>
              </div>
            </div>
            <div class="card-body">

              <div class="row">
                <!-- Identificación -->
                <div class="col-md-6">
                  <h6 class="text-muted text-uppercase mb-2" style="font-size:11px;letter-spacing:1px;">Identificación</h6>
                  <table class="table table-sm table-borderless" style="font-size:14px;">
                    <tr>
                      <td class="text-muted" style="width:140px;">Tipo</td>
                      <td><span class="badge badge-<?= $tipoBadgeColor ?>"><?= htmlspecialchars($tipoDesc) ?></span></td>
                    </tr>
                    <tr>
                      <td class="text-muted">Punto de Venta</td>
                      <td><strong><?= $ptoVta > 0 ? sprintf('%05d', $ptoVta) : '<span class="text-danger">No disponible</span>' ?></strong></td>
                    </tr>
                    <tr>
                      <td class="text-muted">N° Comprobante</td>
                      <td><strong><?= htmlspecialchars($nroAfipFmt) ?></strong></td>
                    </tr>
                    <tr>
                      <td class="text-muted">Fecha Emisión</td>
                      <td><?= $fechaEmiFmt ?></td>
                    </tr>
                  </table>
                </div>
                <!-- CAE -->
                <div class="col-md-6">
                  <h6 class="text-muted text-uppercase mb-2" style="font-size:11px;letter-spacing:1px;">Autorización</h6>
                  <table class="table table-sm table-borderless" style="font-size:14px;">
                    <tr>
                      <td class="text-muted" style="width:140px;">CAE</td>
                      <td><code style="font-size:13px;"><?= htmlspecialchars($cae ?: '-') ?></code></td>
                    </tr>
                    <tr>
                      <td class="text-muted">Vencimiento CAE</td>
                      <td>
                        <?= $vtoCaeFmt ?>
                        <?php if (!empty($vtoCaeFmt) && $vtoCaeFmt !== '-'): ?>
                          <?php if (!empty($vtoCaeVencido)): ?>
                            <span class="badge badge-danger ml-1">Vencido</span>
                          <?php else: ?>
                            <span class="badge badge-success ml-1">Vigente</span>
                          <?php endif; ?>
                        <?php endif; ?>
                      </td>
                    </tr>
                    <tr>
                      <td class="text-muted">Moneda</td>
                      <td><?= htmlspecialchars($moneda) ?></td>
                    </tr>
                  </table>
                </div>
              </div>

              <hr class="my-3">

              <div class="row">
                <!-- Receptor -->
                <div class="col-md-6">
                  <h6 class="text-muted text-uppercase mb-2" style="font-size:11px;letter-spacing:1px;">Receptor</h6>
                  <table class="table table-sm table-borderless" style="font-size:14px;">
                    <tr>
                      <td class="text-muted" style="width:140px;">Razón Social</td>
                      <td><strong><?= htmlspecialchars($rSocial ?: ($clienteFx['nombre'] ?? '—')) ?></strong></td>
                    </tr>
                    <tr>
                      <td class="text-muted"><?= $docTipoLabel ?></td>
                      <td><?= $docNro > 0 ? htmlspecialchars($docNro) : '<span class="text-muted">Consumidor Final</span>' ?></td>
                    </tr>
                  </table>
                </div>
                <!-- Importes -->
                <div class="col-md-6">
                  <h6 class="text-muted text-uppercase mb-2" style="font-size:11px;letter-spacing:1px;">Importes</h6>
                  <table class="table table-sm table-borderless" style="font-size:14px;">
                    <?php if ($impNeto > 0): ?>
                    <tr>
                      <td class="text-muted" style="width:140px;">Neto</td>
                      <td>$ <?= formatearNumero($impNeto) ?></td>
                    </tr>
                    <tr>
                      <td class="text-muted">IVA 21%</td>
                      <td>$ <?= formatearNumero($impIva) ?></td>
                    </tr>
                    <tr><td colspan="2"><hr class="my-1"></td></tr>
                    <?php endif; ?>
                    <tr>
                      <td class="text-muted"><strong>Total</strong></td>
                      <td><strong style="font-size:16px;">$ <?= formatearNumero($impTotal) ?></strong></td>
                    </tr>
                  </table>
                </div>
              </div>

              <?php if (!empty($obsPretty)): ?>
              <hr class="my-3">
              <h6 class="text-muted text-uppercase mb-2" style="font-size:11px;letter-spacing:1px;">Observaciones AFIP</h6>
              <?php foreach ($obsPretty as $o): ?>
                <div class="alert alert-warning py-2 mb-1" style="font-size:13px;">
                  <?php if ($o['code']): ?><strong>#<?= h($o['code']) ?></strong> — <?php endif; ?>
                  <?= h($o['msg']) ?>
                </div>
              <?php endforeach; ?>
              <?php endif; ?>

            </div><!-- card-body -->
          </div><!-- card -->

        </div><!-- col-lg-8 -->

        <!-- ====== Columna lateral ====== -->
        <div class="col-lg-4">

          <!-- QR AFIP -->
          <div class="card card-outline card-success">
            <div class="card-header">
              <h3 class="card-title mb-0"><i class="fas fa-qrcode mr-1"></i> Validación AFIP</h3>
            </div>
            <div class="card-body text-center">
              <?php if ($qrBase64): ?>
                <img src="data:image/png;base64,<?= $qrBase64 ?>" width="200" height="200" alt="QR AFIP"
                     style="border:1px solid #dee2e6;padding:6px;border-radius:4px;">
                <p class="text-muted mt-2 mb-2" style="font-size:12px;">
                  Escaneá con la cámara del celular para verificar
                </p>
                <a href="<?= htmlspecialchars($afipVerifyUrl) ?>" target="_blank" rel="noopener"
                   class="btn btn-success btn-block">
                  <i class="fas fa-external-link-alt mr-1"></i> Verificar en AFIP
                </a>
                <p class="text-muted mt-2 mb-0" style="font-size:10px;">
                  Se abrirá el formulario de constatación con los datos pre-cargados.<br>Solo completá el CAPTCHA y hacé click en Consultar.
                </p>
              <?php else: ?>
                <div class="alert alert-warning">
                  <i class="fas fa-exclamation-triangle mr-1"></i>
                  No hay datos QR disponibles para este comprobante.
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Venta relacionada -->
          <?php if (!empty($venta)): ?>
          <div class="card">
            <div class="card-header">
              <h3 class="card-title mb-0"><i class="fas fa-shopping-cart mr-1"></i> Venta relacionada</h3>
            </div>
            <div class="card-body p-0">
              <table class="table table-sm mb-0" style="font-size:13px;">
                <tr>
                  <td class="text-muted pl-3" style="width:120px;">ID Venta</td>
                  <td><a href="venta?idVenta=<?= (int)$venta['idVenta'] ?>">#<?= (int)$venta['idVenta'] ?></a></td>
                </tr>
                <?php if (!empty($venta['codVenta'])): ?>
                <tr>
                  <td class="text-muted pl-3">Código</td>
                  <td><?= h($venta['codVenta']) ?></td>
                </tr>
                <?php endif; ?>
                <?php if (!empty($clienteFx)): ?>
                <tr>
                  <td class="text-muted pl-3">Cliente</td>
                  <td><?= h($clienteFx['nombre'] ?? '-') ?></td>
                </tr>
                <?php if (!empty($clienteFx['razonSocialCliente'])): ?>
                <tr>
                  <td class="text-muted pl-3">Razón Social</td>
                  <td><?= h($clienteFx['razonSocialCliente']) ?></td>
                </tr>
                <?php endif; ?>
                <?php endif; ?>
                <?php if (!empty($comp)): ?>
                <tr>
                  <td class="text-muted pl-3">Comprobante</td>
                  <td>#<?= (int)$comp['idComprobante'] ?></td>
                </tr>
                <?php endif; ?>
              </table>
            </div>
            <div class="card-footer text-center py-2">
              <a href="venta?idVenta=<?= (int)$venta['idVenta'] ?>" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-eye mr-1"></i> Ver venta
              </a>
            </div>
          </div>
          <?php endif; ?>

        </div><!-- col-lg-4 -->

      </div><!-- row -->

    </div><!-- container -->
  </section>
</div>

<?php include('inc/footer.php'); ?>
