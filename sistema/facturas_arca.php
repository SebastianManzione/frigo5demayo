<?php  

declare(strict_types=1);

$qrLegacyPath = __DIR__ . '/clases/phpqrcode/phpqrcode.php';
$vendorAutoloadPath = __DIR__ . '/clases/vendor/autoload.php';

if (is_file($qrLegacyPath)) {
  require_once $qrLegacyPath;
} elseif (is_file($vendorAutoloadPath)) {
  require_once $vendorAutoloadPath;
}

function qr_library_available(): bool {
  return class_exists('QRcode') && defined('QR_ECLEVEL_L');
}

function qr_png_fallback_placeholder(): string {
  // PNG 1x1 transparente para evitar errores fatales si falta librería QR.
  return (string)base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO5gY7cAAAAASUVORK5CYII=');
}

function render_qr_afip_inline(string $afipUrl, int $size = 6): void {
  // Cabeceras para devolver PNG
  header('Content-Type: image/png');
  if (!qr_library_available()) {
    echo qr_png_fallback_placeholder();
    return;
  }
  QRcode::png($afipUrl, null, QR_ECLEVEL_L, $size);
  // (si querés guardarlo en archivo, pasá ruta en lugar de null)
}

function qr_png_binary(string $data, int $size = 5): string {
  if (!qr_library_available()) {
    return qr_png_fallback_placeholder();
  }
  // Inicia buffer de salida
  ob_start();
  // Genera PNG en buffer (no se pasa ruta)
  QRcode::png($data, null, QR_ECLEVEL_L, $size);
  // Captura y limpia buffer
  $png = ob_get_clean();
  if ($png === false) return '';
  return $png; // contenido binario del PNG
}
include('includes.php');
require_once __DIR__ . '/inc/arca_tipo_factura.php';

function obtenerComprobanteFacturaArcaCompat($idComprobante, $totalFallback = 0.0): array {
  $idComp = (int)$idComprobante;
  $fallback = ['total' => (float)$totalFallback];
  if ($idComp <= 0) {
    return $fallback;
  }

  // Esquema nuevo
  try {
    $rows = consultar(['idComprobante' => $idComp], "SELECT c.*, COALESCE(c.monto, c.total, 0) AS total FROM comprobantes_pago c WHERE c.idComprobante = :idComprobante LIMIT 1");
    if (!empty($rows) && is_array($rows[0])) {
      $row = $rows[0];
      $row['total'] = (float)($row['total'] ?? 0);
      return $row;
    }
  } catch (Throwable $e) {
    // Continuar con esquema legacy.
  }

  // Esquema legacy
  try {
    $rows = get('comprobantes', $idComp, 'idComprobante');
    if (!empty($rows) && is_array($rows[0])) {
      $row = $rows[0];
      $row['total'] = (float)($row['total'] ?? $totalFallback);
      return $row;
    }
  } catch (Throwable $e) {
    // Sin tabla legacy.
  }

  return $fallback;
}

function arca_h($s): string {
  return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function arca_fmt_fecha(?string $dt, string $fmt = 'd/m/Y H:i'): string {
  if ($dt === null || $dt === '' || str_starts_with($dt, '0000-00-00')) {
    return '';
  }
  $ts = strtotime($dt);
  if ($ts === false || $ts <= 0) {
    return '';
  }
  return date($fmt, $ts);
}

function arca_es_pendiente_cae(array $fa): bool {
  return strlen(trim((string)($fa['cae'] ?? ''))) <= 2;
}

function arca_parsear_metodo_pago_listado(array $row): string {
  $obs = (string)($row['observaciones'] ?? '');
  if ($obs === '') {
    $obs = (string)($row['observacion'] ?? '');
  }
  if (preg_match('/m[ée]todo:\s*([^\[\n]+)/iu', $obs, $m)) {
    $nom = trim($m[1]);
    if ($nom !== '') {
      return $nom;
    }
  }
  $json = (string)($row['datosMercadoPago'] ?? '');
  if ($json !== '') {
    $d = json_decode($json, true);
    if (is_array($d)) {
      $nom = trim((string)($d['metodo_nombre'] ?? ''));
      if ($nom !== '') {
        return $nom;
      }
    }
  }
  return trim((string)($row['ventaMetodoPago'] ?? ''));
}

function arca_resolver_origen_listado(array $row): array {
  $idVenta = (int)($row['idVenta'] ?? 0);
  $idComp = (int)($row['idComprobante'] ?? 0);
  $cod = trim((string)($row['codVenta'] ?? ($row['balmanzVentaId'] ?? '')));
  $origV = strtolower(trim((string)($row['ventaOrigen'] ?? '')));

  if ($idVenta <= 0 && $idComp <= 0) {
    return ['key' => 'importada', 'label' => 'Importada AFIP', 'badge' => 'badge-secondary', 'icon' => 'fa-cloud-download-alt'];
  }
  if ($origV === 'reparto' || $origV === 'chofer') {
    return ['key' => 'chofer', 'label' => 'Reparto / chofer', 'badge' => 'badge-warning', 'icon' => 'fa-truck'];
  }
  if ($origV === 'web') {
    return ['key' => 'web', 'label' => 'Web', 'badge' => 'badge-primary', 'icon' => 'fa-globe'];
  }
  $jsonMp = (string)($row['datosMercadoPago'] ?? '');
  $obsArca = (string)($row['observaciones'] ?? ($row['observacion'] ?? ''));
  $fuenteMp = '';
  if ($jsonMp !== '') {
    $datosMp = json_decode($jsonMp, true);
    $fuenteMp = is_array($datosMp) ? (string)($datosMp['fuente'] ?? '') : '';
  }
  if ($fuenteMp === 'cobro_cta_cte' || stripos($obsArca, 'cobro cuenta corriente') !== false) {
    return ['key' => 'cobro_cta_cte', 'label' => 'Cobro cta. cte.', 'badge' => 'badge-dark', 'icon' => 'fa-file-invoice-dollar'];
  }
  if (str_starts_with(strtoupper($cod), 'VD')) {
    return ['key' => 'venta_directa', 'label' => 'Caja (venta directa)', 'badge' => 'badge-info', 'icon' => 'fa-cash-register'];
  }
  if (str_starts_with(strtoupper($cod), 'PED')) {
    return ['key' => 'pedido', 'label' => 'Pedido', 'badge' => 'badge-primary', 'icon' => 'fa-clipboard-list'];
  }
  return ['key' => 'caja', 'label' => 'Caja', 'badge' => 'badge-success', 'icon' => 'fa-store'];
}

function arca_nombre_cliente_listado(array $row): string {
  foreach (['rSocial', 'razonSocialCliente', 'clienteNombre', 'balmanzNombreCliente', 'ventaNombre'] as $k) {
    $v = trim((string)($row[$k] ?? ''));
    if ($v !== '') {
      return $v;
    }
  }
  return 'Consumidor Final';
}

function arca_doc_cliente_listado(array $row): string {
  $doc = preg_replace('/\D/', '', (string)($row['DocNro'] ?? ($row['nroDoc'] ?? '')));
  if ($doc === '' || $doc === '0') {
    $doc = preg_replace('/\D/', '', (string)($row['cuitCliente'] ?? ($row['nroDocCliente'] ?? '')));
  }
  if ($doc === '' || $doc === '0') {
    return '';
  }
  $tipo = (int)($row['DocTipo'] ?? ($row['tipoDoc'] ?? 0));
  $pref = match ($tipo) {
    80 => 'CUIT',
    86 => 'CUIL',
    96 => 'DNI',
    default => 'Doc',
  };
  return $pref . ' ' . $doc;
}

$ptoVta = (isset($config['afip_pto_vta']) && (int)$config['afip_pto_vta']>0) ? (int)$config['afip_pto_vta'] : 1;
$hasta = date('Y-m-d');
$desde = date('Y-m-d', strtotime('-6 months'));
if (!empty($_GET['desde'])) {
  $desde = (string)$_GET['desde'];
}
if (!empty($_GET['hasta'])) {
  $hasta = (string)$_GET['hasta'];
}
if (!empty($_POST['desde'])) {
  $desde = (string)$_POST['desde'];
}
if (!empty($_POST['hasta'])) {
  $hasta = (string)$_POST['hasta'];
}
$filtroEstado = (string)($_GET['estado'] ?? 'todos');
if (!in_array($filtroEstado, ['todos', 'pendiente', 'facturada', 'nc'], true)) {
  $filtroEstado = 'todos';
}
$filtroOrigen = (string)($_GET['origen'] ?? '');
$filtroQ = trim((string)($_GET['q'] ?? ''));
$incluirPendientesSiempre = !isset($_GET['desde']) || isset($_GET['incluir_pendientes']);


// 1) Cargar la librería

    
  // Asegurar existencia de columna idFacturaReferencia (solo una vez)
  try {
    consultar([], "ALTER TABLE facturas_arca ADD COLUMN IF NOT EXISTS idFacturaReferencia INT NULL");
  } catch (Throwable $e) {
    // Silenciar si versión de MySQL no soporta IF NOT EXISTS en ADD COLUMN
    // Intentar detección manual de columna
  }
require_once __DIR__.'/afip/afip_ws.php';

$_afipCfgRaw = require __DIR__.'/afip/afip_config_prod.php';
$afipCfg = is_array($_afipCfgRaw) ? $_afipCfgRaw : [
  'production' => !empty($config['afip_production']),
  'service'    => 'wsfe',
  'cuit'       => ($config['afip_cuit'] ?? ''),
  'cert'       => __DIR__.'/afip/keys_prod/certificado.crt',
  'key'        => __DIR__.'/afip/keys_prod/MiClavePrivada.key',
  'key_pass'   => '',
  'cache_dir'  => __DIR__.'/afip/afip_cache_shared',
];
if (!empty($afipCfg['pto_vta_default']) && (int)$afipCfg['pto_vta_default'] > 0) {
  $ptoVta = (int)$afipCfg['pto_vta_default'];
}

// ================== PROCESAR NOTA DE CRÉDITO ==================
if(isset($_POST['generar_nc']) && isset($_POST['idFacturaOriginal']) && is_numeric($_POST['idFacturaOriginal'])){
    $idFacturaOriginal = (int)$_POST['idFacturaOriginal'];

    // Buscar factura original PRIMERO (necesaria para los fallbacks)
    $facturaOriginal = get('facturas_arca', $idFacturaOriginal, 'idFacturaArca');
    if(empty($facturaOriginal)){
        alertarNew('Error', 'Factura original no encontrada', 'danger');
        redireccionarLento('facturas_arca');
        exit();
    }
    $facturaOrig = $facturaOriginal[0];

    // Verificar si ya existe una NC para esta factura (3 niveles de búsqueda)
    $ncExistente = [];
    // Prioridad 1: por idFacturaReferencia
    try {
        $ncExistente = consultar(['idFacturaReferencia' => $idFacturaOriginal], "SELECT * FROM facturas_arca WHERE idFacturaReferencia = :idFacturaReferencia AND idTipoFactura IN (3,8,13) AND cae != '' LIMIT 1");
    } catch (Throwable $e) {}
    // Prioridad 2: por idComprobante interno
    if (empty($ncExistente) && !empty($facturaOrig['idComprobante'])) {
        $ncExistente = consultar(['idComprobante' => $facturaOrig['idComprobante']], "SELECT * FROM facturas_arca WHERE idComprobante = :idComprobante AND idTipoFactura IN (3, 8, 13) AND cae != '' LIMIT 1");
    }
    // Prioridad 3: por número AFIP
    if (empty($ncExistente) && !empty($facturaOrig['idComprobanteAfip'])) {
        $ncExistente = consultar(['idComprobanteAfip' => $facturaOrig['idComprobanteAfip']], "SELECT * FROM facturas_arca WHERE idComprobanteAfip = :idComprobanteAfip AND idTipoFactura IN (3, 8, 13) AND cae != '' LIMIT 1");
    }

    if(!empty($ncExistente)){
        alertarNew('Advertencia', 'Ya existe una Nota de Crédito para esta factura (ID: '.$ncExistente[0]['idFacturaArca'].'). No se puede generar otra.', 'warning');
        redireccionarLento('facturas_arca');
        exit();
    }
    
    // Configuración AFIP
    $cfg = $afipCfg;
    
    $clienteNc = arca_resolver_cliente_desde_factura($facturaOrig);
    $rSocialNc = (string)($facturaOrig['rSocial'] ?? '');
    if ($rSocialNc === '' && $clienteNc) {
        $rSocialNc = (string)($clienteNc['razonSocialCliente'] ?: ($clienteNc['nombre'] ?? 'Consumidor Final'));
    }
    if ($rSocialNc === '') {
        $rSocialNc = 'Consumidor Final';
    }
    
    // Determinar tipo de NC según tipo de factura original
    // Factura A (1) -> NC A (3) | Factura B (6) -> NC B (8) | Factura C (11) -> NC C (13)
    $tipoFacturaOrig = (int)$facturaOrig['idTipoFactura'];
    $tipoNC = match($tipoFacturaOrig) {
        6  => 8,   // NC B
        11 => 13,  // NC C
        default => 3, // NC A
    };
    
    $impTotal = arca_monto_desde_factura($facturaOrig);
    $impNeto = (float)($facturaOrig['ImpNeto'] ?? ($facturaOrig['importeNeto'] ?? 0));
    $impIVA = (float)($facturaOrig['ImpIva'] ?? ($facturaOrig['importeIVA'] ?? 0));
    if ($impTotal > 0 && ($impNeto <= 0 || $impIVA <= 0)) {
        $impsNc = arca_calcular_importes_iva($impTotal);
        $impNeto = $impsNc['neto'];
        $impIVA = $impsNc['iva'];
        $impTotal = $impsNc['total'];
    }
    $ptoVtaNC = !empty($facturaOrig['PtoVta']) && (int)$facturaOrig['PtoVta'] > 0
        ? (int)$facturaOrig['PtoVta']
        : (!empty($facturaOrig['ptoVenta']) ? (int)$facturaOrig['ptoVenta'] : $ptoVta);
    $docTipoNc = (int)($facturaOrig['DocTipo'] ?? ($facturaOrig['tipoDoc'] ?? 99));
    $docNroNc = (string)($facturaOrig['DocNro'] ?? ($facturaOrig['nroDoc'] ?? '0'));
    
    // Armar comprobante de NC
    $compNC = [
        'PtoVta'     => $ptoVtaNC,
        'CbteTipo'   => $tipoNC,
        'Concepto'   => 1,
        'DocTipo'    => $docTipoNc,
        'DocNro'     => $docNroNc,
        'ImpTrib'    => 0.00,
        'ImpTotConc' => 0.00,
        'ImpOpEx'    => 0.00,
        'MonId'      => 'PES',
        'MonCotiz'   => 1.00,
        'ImpNeto'    => $impNeto,
        'ImpIVA'     => $impIVA,
        'ImpTotal'   => $impTotal,
        'Iva'        => [
            ['Id'=>5, 'BaseImp'=>$impNeto, 'Importe'=>$impIVA],
        ],
        'CondicionIVAReceptorId' => ($tipoNC == 8) ? 5 : 1,
    ];
    
    // Comprobante asociado (OBLIGATORIO para NC)
    $cbteAsoc = [
        [
            'Tipo'   => $tipoFacturaOrig,
            'PtoVta' => $ptoVtaNC,
            'Nro'    => (int)$facturaOrig['idComprobanteAfip']
        ]
    ];
    
    try {
        // Emitir NC
        $res = afip_nota_credito($cfg, $compNC, $cbteAsoc);
        
        if (($res->Resultado ?? '') !== 'A' && empty($res->CAE)) {
            throw new RuntimeException('AFIP no autorizó la NC (Resultado='.($res->Resultado ?? '?').')');
        }

        if(!empty($res->CAE)){
            // Generar QR
            $qrData = [
                'ver'        => 1,
                'fecha'      => date('Y-m-d'),
                'cuit'       => $cfg['cuit'],
                'ptoVta'     => (int)$compNC['PtoVta'],
                'tipoCmp'    => (int)$compNC['CbteTipo'],
                'nroCmp'     => (int)$res->CbteDesde,
                'importe'    => (float)$compNC['ImpTotal'],
                'moneda'     => 'PES',
                'ctz'        => 1.0,
                'tipoDocRec' => (int)$compNC['DocTipo'],
                'nroDocRec'  => (int)$compNC['DocNro'],
                'tipoCodAut' => 'E',
                'codAut'     => (string)$res->CAE,
            ];
            
            $qrUrl = afip_qr_url($qrData);
            
            // Guardar en BD
            $datosNC = [
                'rSocial'           => $rSocialNc,
                'ImpTotal'          => $compNC['ImpTotal'],
                'ImpNeto'           => $compNC['ImpNeto'],
                'ImpIva'            => $compNC['ImpIVA'],
                'importeTotal'      => $compNC['ImpTotal'],
                'importeNeto'       => $compNC['ImpNeto'],
                'importeIVA'        => $compNC['ImpIVA'],
                'moneda'            => 'PES',
                'DocNro'            => $compNC['DocNro'],
                'DocTipo'           => $compNC['DocTipo'],
                'nroDoc'            => $compNC['DocNro'],
                'tipoDoc'           => $compNC['DocTipo'],
                'PtoVta'            => $compNC['PtoVta'],
                'ptoVenta'          => $compNC['PtoVta'],
                'CbteTipo'          => $compNC['CbteTipo'],
                'idVenta'           => (int)($facturaOrig['idVenta'] ?? 0),
                'idComprobante'     => $facturaOrig['idComprobante'],
                'idTipoFactura'     => $tipoNC,
                'cae'               => $res->CAE,
                'vtoCae'            => date('Y-m-d', strtotime($res->CAEFchVto)),
                'idComprobanteAfip' => $res->CbteDesde,
                'qrUrl'             => $qrUrl,
                'qrData'            => json_encode($qrData),
                'observacion'       => json_encode($res->Observaciones ?? []),
                'fecha'             => date('Y-m-d H:i:s'),
                'idFacturaReferencia' => $idFacturaOriginal,
            ];
            
            insertarOActualizar($datosNC, 'facturas_arca');
            
            alertarNew('Éxito', 'Nota de Crédito generada correctamente. CAE: ' . $res->CAE, 'success');
        } else {
            // Mostrar respuesta completa para debug
            $errMsg = 'No se pudo generar la NC. ';
            
            // Verificar si hay errores
            if(!empty($res->Errors)){
                $errors = is_array($res->Errors->Err) ? $res->Errors->Err : [$res->Errors->Err];
                $errMsgs = [];
                foreach($errors as $err){
                    $errMsgs[] = "Error {$err->Code}: {$err->Msg}";
                }
                $errMsg .= implode(' | ', $errMsgs);
            }
            // Verificar observaciones
            elseif(!empty($res->Observaciones)){
                $obs = is_array($res->Observaciones->Obs) ? $res->Observaciones->Obs : [$res->Observaciones->Obs];
                $obsMsgs = [];
                foreach($obs as $o){
                    $obsMsgs[] = "Obs {$o->Code}: {$o->Msg}";
                }
                $errMsg .= implode(' | ', $obsMsgs);
            }
            else {
                $errMsg .= 'Respuesta completa: ' . json_encode($res);
            }
            
            alertarNew('Error', $errMsg, 'danger');
        }
    } catch (Exception $e) {
        alertarNew('Error', 'Error al generar NC: ' . $e->getMessage(), 'danger');
    }
    
    redireccionarLento('facturas_arca');
    exit();
}

if(isset($_GET['idFactura']) && is_numeric($_GET['idFactura'])){

    $idFacturaArca=$_GET['idFactura'];

    $facturaArca=get('facturas_arca',  $idFacturaArca,'idFacturaArca');
         if(!empty($facturaArca)){
            $facturaArca=$facturaArca[0];}
            else{
                alertarNew('Error', 'Factura no encontrada', 'danger');
                redireccionarLento('facturas_arca');
                exit();
            }

    if (!empty($facturaArca['cae']) && strlen((string)$facturaArca['cae']) > 2) {
        alertarNew('Info', 'Esta factura ya tiene CAE.', 'info');
        redireccionarLento('facturas_arca');
        exit();
            }

    $cfg = $afipCfg;
    if (preg_replace('/\D/', '', (string)($cfg['cuit'] ?? '')) === '') {
        alertarNew('Error', 'Falta el CUIT AFIP en Configuración → AFIP/ARCA.', 'danger');
        redireccionarLento('facturas_arca');
        exit();
    }
    if (empty($cfg['cert']) || !is_file((string)$cfg['cert']) || empty($cfg['key']) || !is_file((string)$cfg['key'])) {
        alertarNew('Error', 'No se encontraron los certificados AFIP (.crt / .key) en sistema/afip/keys o keys_prod.', 'danger');
        redireccionarLento('facturas_arca');
        exit();
    }
    $clienteProc = arca_resolver_cliente_desde_factura($facturaArca);
    $tipoAuto = arca_decidir_tipo_factura($clienteProc, (string)($config['afip_condicion_iva'] ?? 'Responsable Inscripto'));

    $comprobanteTmp = obtenerComprobanteFacturaArcaCompat(
        (int)($facturaArca['idComprobante'] ?? 0),
        arca_monto_desde_factura($facturaArca)
    );
    $precioIVAIncluido = arca_monto_desde_factura($facturaArca);
    if ($precioIVAIncluido <= 0) {
        $precioIVAIncluido = round((float)($comprobanteTmp['total'] ?? 0), 2);
    }
    if ($precioIVAIncluido <= 0) {
        alertarNew('Error', 'No hay un monto válido para facturar en este comprobante.', 'danger');
        redireccionarLento('facturas_arca');
        exit();
    }

    $imps = arca_calcular_importes_iva($precioIVAIncluido);
    $neto = $imps['neto'];
    $impIVA = $imps['iva'];
    $impTotal = $imps['total'];
    $ptoVtaProc = (int)($facturaArca['PtoVta'] ?? ($facturaArca['ptoVenta'] ?? $ptoVta));
    if ($ptoVtaProc <= 0) {
        $ptoVtaProc = $ptoVta;
    }

    $idTipoGuardado = (int)($facturaArca['idTipoFactura'] ?? 0);
    $cbteTipo = in_array($idTipoGuardado, [1, 6, 11], true)
        ? $idTipoGuardado
        : (int)$tipoAuto['idTipoFactura'];

    $comp = [
      'PtoVta'     => $ptoVtaProc,
      'CbteTipo'   => $cbteTipo,
      'Concepto'   => 1,
      'DocTipo'    => (int)$tipoAuto['tipoDoc'],
      'DocNro'     => (string)$tipoAuto['nroDoc'],
      'ImpTrib'    => 0.00,
      'ImpTotConc' => 0.00,
      'ImpOpEx'    => 0.00,
      'MonId'      => 'PES',
      'MonCotiz'   => 1.00,
      'ImpNeto'    => $neto,
      'ImpIVA'     => $impIVA,
      'ImpTotal'   => $impTotal,
      'Iva'        => [
        ['Id'=>5, 'BaseImp'=>$neto, 'Importe'=>$impIVA],
      ],
      'CondicionIVAReceptorId' => (int)$tipoAuto['CondicionIVAReceptorId'],
    ];

                    try {
  $res = facturar_afip($cfg, $comp);

  if (($res->Resultado ?? '') !== 'A') {
    $errLines = [];
    if (!empty($res->Errors->Err)) {
      $errs = is_array($res->Errors->Err) ? $res->Errors->Err : [$res->Errors->Err];
      foreach ($errs as $e2) $errLines[] = "Error {$e2->Code}: {$e2->Msg}";
    }
    if (!empty($res->Observaciones->Obs)) {
      $obsErr = is_array($res->Observaciones->Obs) ? $res->Observaciones->Obs : [$res->Observaciones->Obs];
      foreach ($obsErr as $o2) $errLines[] = "Obs {$o2->Code}: {$o2->Msg}";
    }
    throw new RuntimeException(
      "AFIP rechazó la factura (Resultado=".($res->Resultado ?? '?')."). ".implode(' ', $errLines)
    );
  }

  $qrData = [
    'ver'        => 1,
    'fecha'      => date('Y-m-d'),
    'cuit'       => $cfg['cuit'],
    'ptoVta'     => (int)$comp['PtoVta'],
    'tipoCmp'    => (int)$comp['CbteTipo'],
    'nroCmp'     => (int)$res->CbteDesde,
    'importe'    => (float)$comp['ImpTotal'],
    'moneda'     => (string)$comp['MonId'],
    'ctz'        => (float)$comp['MonCotiz'],
    'tipoDocRec' => (int)$comp['DocTipo'],
    'nroDocRec'  => (int)$comp['DocNro'],
    'tipoCodAut' => 'E',
    'codAut'     => (string)($res->CAE ?? ''),
  ];

  $qrUrl = afip_qr_url($qrData);
  $qrImg = afip_qr_img_src($qrUrl, 180);

  $datos=[
    'rSocial'           => $tipoAuto['rSocial'],
    'ImpTotal'          => $comp['ImpTotal'],
    'ImpNeto'           => $comp['ImpNeto'],
    'ImpIva'            => $comp['ImpIVA'],
    'importeTotal'      => $comp['ImpTotal'],
    'importeNeto'       => $comp['ImpNeto'],
    'importeIVA'        => $comp['ImpIVA'],
    'moneda'            => $comp['MonId'],
    'DocNro'            => $comp['DocNro'],
    'DocTipo'           => $comp['DocTipo'],
    'nroDoc'            => $comp['DocNro'],
    'tipoDoc'           => $comp['DocTipo'],
    'PtoVta'            => $comp['PtoVta'],
    'ptoVenta'          => $comp['PtoVta'],
    'CbteTipo'          => $comp['CbteTipo'],
    'qrData'            => json_encode($qrData),
    'qrUrl'             => $qrUrl,
    'qrImg'             => $qrImg,
    'idTipoFactura'     => $comp['CbteTipo'],
    'cae'               => $res->CAE,
    'vtoCae'            => $res->CAEFchVto,
    'caeFchVto'         => $res->CAEFchVto,
    'idComprobanteAfip' => $res->CbteDesde,
    'fecha'             => date("Y-m-d H:i:s"),
    'fechaEmision'      => date("Y-m-d H:i:s"),
    'observacion'       => json_encode($res->Observaciones ?? null),
  ];
  insertarOActualizar($datos, 'facturas_arca','idFacturaArca',$idFacturaArca);
alertarNew('Éxito', 'Factura procesada correctamente', 'success');
redireccionarLento('facturas_arca');
exit();
} catch (Throwable $e) {
  echo '<p style="color:#c00"><b>Error AFIP:</b> '.htmlspecialchars($e->getMessage(), ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</p>';
}

}

require __DIR__ . '/inc/facturas_arca_listado.php';
