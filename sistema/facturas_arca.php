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
$ptoVta = (isset($config['afip_pto_vta']) && (int)$config['afip_pto_vta']>0) ? (int)$config['afip_pto_vta'] : 10; // Punto de Venta dinámico (default 10)
$hasta='2025-'.date('m-d'); //le restamos un mes a la fecha actual
               $timestamp_original = strtotime($hasta);
// Restar un mes a la fecha
$nueva_fecha_timestamp = strtotime('-1 month', $timestamp_original);
// Formatear la nueva fecha en el formato deseado (YYYY-MM-DD)
$desde = date('Y-m-d', $nueva_fecha_timestamp);
if(isset($_POST['desde'])){
  $desde=$_POST['desde'];
    $hasta=$_POST['hasta'];
}


// 1) Cargar la librería

    
  // Asegurar existencia de columna idFacturaReferencia (solo una vez)
  try {
    consultar([], "ALTER TABLE facturas_arca ADD COLUMN IF NOT EXISTS idFacturaReferencia INT NULL");
  } catch (Throwable $e) {
    // Silenciar si versión de MySQL no soporta IF NOT EXISTS en ADD COLUMN
    // Intentar detección manual de columna
  }
require_once __DIR__.'/afip/afip_ws.php';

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
    $cfg = [
        'production' => false,
        'service'    => 'wsfe',
        'cuit'       => 20333982987,
        'cert'       => __DIR__.'/afip/keys/certificado.crt',
        'key'        => __DIR__.'/afip/keys/MiClavePrivada.key',
        'key_pass'   => '',
        'cache_dir'  => __DIR__.'/afip/afip_cache_shared',
    ];
    
    // Obtener datos de la venta
    $venta = getVenta($facturaOrig['idVenta']);
    $venta = $venta[0];
    $usuario = getUsuario($venta['idUsuario']);
    $usuario = $usuario[0];
    
    // Determinar tipo de NC según tipo de factura original
    // Factura A (1) -> NC A (3) | Factura B (6) -> NC B (8) | Factura C (11) -> NC C (13)
    $tipoFacturaOrig = (int)$facturaOrig['idTipoFactura'];
    $tipoNC = match($tipoFacturaOrig) {
        6  => 8,   // NC B
        11 => 13,  // NC C
        default => 3, // NC A
    };
    
    $impNeto = (float)$facturaOrig['ImpNeto'];
    $impIVA = (float)$facturaOrig['ImpIva'];
    $impTotal = (float)$facturaOrig['ImpTotal'];
    $ptoVtaNC = !empty($facturaOrig['PtoVta']) && $facturaOrig['PtoVta'] > 0 ? (int)$facturaOrig['PtoVta'] : $ptoVta;
    
    // Armar comprobante de NC
    $compNC = [
        'PtoVta'     => $ptoVtaNC,
        'CbteTipo'   => $tipoNC,
        'Concepto'   => 1,
        'DocTipo'    => (int)$facturaOrig['DocTipo'],
        'DocNro'     => (int)$facturaOrig['DocNro'],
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
                'rSocial'           => $usuario['txtCondicionIva2'],
                'ImpTotal'          => $compNC['ImpTotal'],
                'ImpNeto'           => $compNC['ImpNeto'],
                'ImpIva'            => $compNC['ImpIVA'],
                'moneda'            => 'PES',
                'DocNro'            => $compNC['DocNro'],
                'DocTipo'           => $compNC['DocTipo'],
                'PtoVta'            => $compNC['PtoVta'],
                'CbteTipo'          => $compNC['CbteTipo'],
                'idVenta'           => $venta['idVenta'],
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
        $cfg = [
  'production' => false,                                   // true=Producción; false=Homologación
  'service'    => 'wsfe',
  'cuit'       => 20333982987,                             // TU CUIT
  'cert'       => __DIR__.'/afip/keys/certificado.crt',
  'key'        => __DIR__.'/afip/keys/MiClavePrivada.key',
  'key_pass'   => '',                                      // si tu key tiene pass, ponela acá
  'cache_dir'  => __DIR__.'/afip/afip_cache_shared',            // carpeta para cachear el TA
];
                    $venta=getVenta($facturaArca['idVenta']);
                    $venta=$venta[0];
                    $usuario=getUsuario($venta['idUsuario']);
                    $usuario=$usuario[0];
                    $comprobanteTmp = obtenerComprobanteFacturaArcaCompat((int)($facturaArca['idComprobante'] ?? 0), (float)($facturaArca['ImpTotal'] ?? ($facturaArca['importeTotal'] ?? 0)));
                    
                    // Si obtenerComprobanteFacturaArcaCompat devolvió total=0 pero tenemos ImpTotal o importeTotal, usamos ese valor
                    $totalFactura = (float)($facturaArca['ImpTotal'] ?? ($facturaArca['importeTotal'] ?? 0));
                    if ((float)($comprobanteTmp['total'] ?? 0) === 0.0 && $totalFactura > 0) {
                        $comprobanteTmp['total'] = $totalFactura;
                    }
              
$precioIVAIncluido = floatval($comprobanteTmp['total']);
$iva = 0.21;

// Neto (base imponible)
$neto = round($precioIVAIncluido / (1 + $iva), 2);

// IVA calculado
$impIVA = round($neto * $iva, 2);

// Total
$impTotal = round($neto + $impIVA, 2);



                    if($usuario['idCondicionIva']==5 || strlen((string)($usuario['txtCondicionIva1'] ?? ''))!=11){



// 3) Armar el comprobante (Factura B = CbteTipo 6)
//    - IVA discriminado: pasamos Iva[] con las alícuotas (Id 5 = 21%)
$comp = [
  'PtoVta'     => $ptoVta,
  'CbteTipo'   => 6,            // 6 = Factura B
  'Concepto'   => 1,            // 1=Productos, 2=Servicios, 3=Ambos
  'DocTipo'    => 96,           // 80 = CUIT (o 96=DNI si corresponde)
  'DocNro'     => 12345678,  // CUIT/DNI del receptor
    'ImpTrib'    => 0.00,         // <-- agregar SIEMPRE, aunque sea 0
  'ImpTotConc' => 0.00,
  'ImpOpEx'    => 0.00,
  'MonId'      => 'PES',
  'MonCotiz'   => 1.00,

  // Totales + IVA discriminado (ejemplo: $100 neto a 21%)
  'ImpNeto'    => $neto,
  'ImpIVA'     => $impIVA,
  'ImpTotal'   => $impTotal,

  'Iva'        => [
    ['Id'=>5, 'BaseImp'=>$neto, 'Importe'=>$impIVA], // 21% = Id 5
  ],
    'CondicionIVAReceptorId' => 5,

  // (Opcional) Forzar Condición IVA del receptor (RG 5616). Si lo dejás vacío, la clase auto-setea:
  // 'CondicionIVAReceptorId' => 1, // por ej. Responsable Inscripto
];

// 4) (Opcional) Si facturás SERVICIOS (Concepto 2/3), agregá fechas:
// $comp['Concepto']     = 2; // Servicios
// $comp['FchServDesde'] = (int)date('Ymd', strtotime('-29 days'));
// $comp['FchServHasta'] = (int)date('Ymd');
// $comp['FchVtoPago']   = (int)date('Ymd', strtotime('+10 days'));

// 5) Emitir
//header('Content-Type: text/html; charset=UTF-8');




                    } else{



// 3) Armar el comprobante (Factura a = CbteTipo 1)
//    - IVA discriminado: pasamos Iva[] con las alícuotas (Id 5 = 21%)
$comp = [
  'PtoVta'     => $ptoVta,
  'CbteTipo'   => 1,            // 6 = Factura B | 1=Factura A
  'Concepto'   => 1,            // 1=Productos, 2=Servicios, 3=Ambos
  'DocTipo'    => 80,           // 80 = CUIT (o 96=DNI si corresponde)
  'DocNro'     => 30715370367 ,  // CUIT/DNI del receptor
    'ImpTrib'    => 0.00,         // <-- agregar SIEMPRE, aunque sea 0
  'ImpTotConc' => 0.00,
  'ImpOpEx'    => 0.00,
  'MonId'      => 'PES',
  'MonCotiz'   => 1.00,

  // Totales + IVA discriminado (ejemplo: $100 neto a 21%)
   'ImpNeto'    => $neto,
  'ImpIVA'     => $impIVA,
  'ImpTotal'   => $impTotal,

   'Iva'        => [
    ['Id'=>5, 'BaseImp'=>$neto, 'Importe'=>$impIVA], // 21% = Id 5
  ],
    'CondicionIVAReceptorId' => 1,

  // (Opcional) Forzar Condición IVA del receptor (RG 5616). Si lo dejás vacío, la clase auto-setea:
  // 'CondicionIVAReceptorId' => 1, // por ej. Responsable Inscripto
];


                    }

                    try {
  $res = facturar_afip($cfg, $comp); // autoincrementa CbteDesde/CbteHasta si no los pasás



  if (!empty($res->Observaciones->Obs)) {
    $obsArr = is_array($res->Observaciones->Obs) ? $res->Observaciones->Obs : [$res->Observaciones->Obs];
    foreach ($obsArr as $o) {
      echo "Obs {$o->Code}: {$o->Msg}\n";
    }
  }
  echo "</pre>";

  // 6) QR AFIP (mostrarlo en la página)
  $qrData = [
    'ver'        => 1,
    'fecha'      => date('Y-m-d'),                  // o derivar de CbteFch
    'cuit'       => $cfg['cuit'],
    'ptoVta'     => (int)$comp['PtoVta'],
    'tipoCmp'    => (int)$comp['CbteTipo'],
    'nroCmp'     => (int)$res->CbteDesde,
    'importe'    => (float)$comp['ImpTotal'],
    'moneda'     => (string)$comp['MonId'],
    'ctz'        => (float)$comp['MonCotiz'],
    'tipoDocRec' => (int)$comp['DocTipo'],
    'nroDocRec'  => (int)$comp['DocNro'],
    'tipoCodAut' => 'E',                            // E = CAE
    'codAut'     => (string)($res->CAE ?? ''),
  ];

  $qrUrl = afip_qr_url($qrData);
  $qrImg = afip_qr_img_src($qrUrl, 180);


  $datos=[
    'rSocial'=>$usuario['txtCondicionIva2'],
    'ImpTotal'=>$comp['ImpTotal'],
    'ImpNeto'=>$comp['ImpNeto'],
    'ImpIVA'=>$comp['ImpIVA'],
    'moneda'=>$comp['MonId'],
    'DocNro'=>$comp['DocNro'],
    'DocTipo'=>$comp['DocTipo'],
    'qrData'=>json_encode($qrData),
    'qrUrl'=>$qrUrl,
    'qrImg'=>$qrImg,
    'idTipoFactura'=>$comp['CbteTipo'],
    'cae'=>$res->CAE,
    'vtoCae'=>$res->CAEFchVto,
    'idComprobanteAfip'=>$res->CbteDesde,
    'fecha'=>date("Y-m-d H:i:s"),
    'observacion'=>json_encode($res->Observaciones)
  ];
  insertarOActualizar($datos, 'facturas_arca','idFacturaArca',$idFacturaArca);
alertarNew('Éxito', 'Factura procesada correctamente', 'success');
redireccionarLento('facturas_arca');
exit();
} catch (Throwable $e) {
  echo '<p style="color:#c00"><b>❌ Error:</b> '.htmlspecialchars($e->getMessage(), ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').'</p>';
}

}

?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Ventas</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
                  <li class="breadcrumb-item"><a href="ventas">Ventas</a></li>
              <li class="breadcrumb-item active">Facturas Arca</li>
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
              <h3 class="card-title">Listado de facturas Arca</h3>
              
                      <?php
if (isset($_POST['desde'])){
     $data=['desde'=>$_POST['desde'].' 00:00:00' , 'hasta'=>$_POST['hasta'].' 23:59:59' ];
    $consulta="SELECT * FROM facturas_arca WHERE fecha BETWEEN :desde AND :hasta";
    $facturas=consultar($data,$consulta);
   
} else{
  $data=['idFacturaArca'=> 0];
    $consulta="SELECT * FROM facturas_arca WHERE idFacturaArca>:idFacturaArca";
    $facturas=consultar($data,$consulta);
}

  

        ?>
          <div class="float-right" class="border border-black">
        <p >Filtrar por Fecha</p>
          <form method="post" name="formIdVendedor" id="formIdVendedor">
      
  
  <p>

  <input type="date" name="desde" value="<?=$desde?>">
<input type="date" name="hasta" value="<?=$hasta?>">
</p>
  <button class="btn btn-xs btn-warning">Filtrar</button>
  <a class="btn btn-xs btn-danger no-print" href="#" onclick="exportPrintable('.printable'); return false;">
  <i class="fas fa-file-pdf"></i> Exportar PDF
</a>
      </form>



  </div>
            </div>
            <!-- /.card-header -->
            <div class="card-body printable">
              <table id="example3" class="table table-sm table-striped table-hover">
                <thead class="thead-dark">
                <tr>
                  <th>N° Factura Arca</th>
               <th>Tipo</th>
                    <th>Cae</th>
                    <th>IdComprobante</th>
                    <th>ID Afip</th>
                  
                   <th>Fecha</th>
                     <th>Total</th>
                 <th>Accion</th>
                   <th>QR</th>
                </tr>
                </thead>
                <tbody>
                  <?php 

                  $totalVentas=0;
              
                  foreach ($facturas as $key => $value) {
                   $idFacturaArca=$value['idFacturaArca'];
                
                // Manejar facturas importadas (sin venta/comprobante local)
                $esImportada = ((int)$value['idVenta'] === 0 || (int)$value['idComprobante'] === 0);
                
                if ($esImportada) {
                    // Factura importada desde AFIP: usar datos de la propia tabla
                    $totalFactura = (float)($value['ImpTotal'] ?? ($value['importeTotal'] ?? 0));
                    $comprobanteTmp = ['total' => $totalFactura];
                    $venta = null;
                    $usuario = ['idCondicionIva' => 5]; // Asumir CF por defecto
                } else {
                    // Factura local: obtener datos normalmente
                    $comprobanteTmp = obtenerComprobanteFacturaArcaCompat((int)($value['idComprobante'] ?? 0), (float)($value['ImpTotal'] ?? ($value['importeTotal'] ?? 0)));
                    
                    // Si obtenerComprobanteFacturaArcaCompat devolvió total=0 pero tenemos ImpTotal o importeTotal, usamos ese valor
                    $totalFactura = (float)($value['ImpTotal'] ?? ($value['importeTotal'] ?? 0));
                    if ((float)($comprobanteTmp['total'] ?? 0) === 0.0 && $totalFactura > 0) {
                        $comprobanteTmp['total'] = $totalFactura;
                    }
                    
                    $venta = getVenta($value['idVenta']);
                    $venta = !empty($venta) ? $venta[0] : null;
                    
                    if ($venta) {
                        $usuario = getUsuario($venta['idUsuario']);
                        $usuario = !empty($usuario) ? $usuario[0] : ['idCondicionIva' => 5];
                    } else {
                        $usuario = ['idCondicionIva' => 5];
                    }
                }
                
                    if($usuario['idCondicionIva']!=5){
                      $claseTr="table-danger";
                    } else {
                        $claseTr="table-success";
                    } 
                    if($value['cae']==''){
                              $claseTr="table-danger";
                    } else{
                        $claseTr="table-success";
                    }
                    
                    // Si es NC, usar color amarillo en lugar de verde
                    $esNC = in_array((int)$value['idTipoFactura'], [3, 8, 13]);
                    if($esNC && $value['cae']!=''){
                        $claseTr="table-warning";
                    }

                    $tipoFactura=get('tipos_factura', $value['idTipoFactura'], 'idTipoFactura');
                    if(empty($tipoFactura)){
                        $tipoFactura=[['nombre'=>'Desconocido']];
                    }
                $tipoFactura=$tipoFactura[0]['nombre'];
                
                // Determinar color según tipo de comprobante
                $esNC = in_array((int)$value['idTipoFactura'], [3, 8, 13]); // NC A, B, C
                $esND = in_array((int)$value['idTipoFactura'], [2, 7, 12]); // ND A, B, C
                
                // Clase de color para el tipo
                $claseTipoFactura = '';
                $iconoTipo = '';
                if($esNC) {
                    $claseTipoFactura = 'badge badge-warning';
                    $iconoTipo = '<i class="fas fa-undo mr-1"></i>';
                } elseif($esND) {
                    $claseTipoFactura = 'badge badge-danger';
                    $iconoTipo = '<i class="fas fa-plus-circle mr-1"></i>';
                } else {
                    $claseTipoFactura = 'badge badge-primary';
                    $iconoTipo = '<i class="fas fa-file-invoice mr-1"></i>';
                }

                    /* tema qr */
                    $afipUrl = '';
                    $base64  = '';
                    if (!empty($value['qrData'])) {
                        $payload = json_decode($value['qrData'], true);
                        if (is_array($payload)) {
                            $b64 = rtrim(strtr(base64_encode(json_encode($payload, JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
                            $afipUrl   = "https://www.afip.gob.ar/fe/qr/?p=".$b64;
                            $pngBinary = qr_png_binary($afipUrl, 5);
                            $base64    = base64_encode($pngBinary);
                        }
                    }
$linkVer='factura_arca?idFactura='.$value['idFacturaArca'];
$linkProcesar='facturas_arca.php?idFactura='.$value['idFacturaArca'];

// Determinar si es Factura (no NC/ND) para mostrar botón de NC
$esFactura = in_array((int)$value['idTipoFactura'], [1, 6, 11]); // 1=Fact A, 6=Fact B, 11=Fact C
$btnNC = '';
if($esFactura && !empty($value['cae']) && strlen((string)$value['cae']) > 2){
    // Verificar si ya existe una NC para este comprobante
    // Buscar NC asociada priorizando referencia directa
    $existeNC = [];
    try {
      $existeNC = consultar(['idFacturaReferencia' => $value['idFacturaArca']], "SELECT idFacturaArca FROM facturas_arca WHERE idFacturaReferencia = :idFacturaReferencia AND idTipoFactura IN (3, 8, 13) AND cae != '' LIMIT 1");
    } catch (Throwable $e) { /* columna puede no existir aún */ }
    if (empty($existeNC)) {
      $consultaNC = "SELECT idFacturaArca FROM facturas_arca WHERE idComprobante = :idComprobante AND idTipoFactura IN (3, 8, 13) AND cae != '' LIMIT 1";
      $existeNC = consultar(['idComprobante' => ($value['idComprobante'] ?? 0)], $consultaNC);
    }
    if (empty($existeNC)) {
      $consultaNC = "SELECT idFacturaArca FROM facturas_arca WHERE idComprobanteAfip = :idComprobanteAfip AND idTipoFactura IN (3, 8, 13) AND cae != '' LIMIT 1";
      $existeNC = consultar(['idComprobanteAfip' => ($value['idComprobanteAfip'] ?? 0)], $consultaNC);
    }
    
    if(empty($existeNC)){
        $btnNC = '<button class="btn btn-sm btn-warning ml-1" onclick="confirmarNC('.$value['idFacturaArca'].')" title="Generar Nota de Crédito"><i class="fas fa-undo"></i> NC</button>';
    } else {
        $idNC = $existeNC[0]['idFacturaArca'];
  // Tooltip enriquecido con número AFIP original
  $btnNC = '<a href="factura_arca?idFactura='.$idNC.'" class="btn btn-sm btn-secondary ml-1" title="Ver Nota de Crédito #'.$idNC.' asociada al comprobante AFIP '.($value['idComprobanteAfip'] ?? '').'"><i class="fas fa-check-circle"></i> NC #'.$idNC.'</a>';
    }
}

$lineaLink=!empty($value['cae']) && strlen((string)$value['cae']) >2 ? '<a class="btn btn-sm btn-info" href="'.$linkVer.'">'.getIcono('ojo').' Ver</a> '.$btnNC :'<a class="btn btn-sm btn-primary" href="'.$linkProcesar.'">Procesar</a> ';
$totalVentas+=$comprobanteTmp['total'];
                    /* fin tema qr */
                   ?>
                <tr class="<?=$claseTr;?>">
                <td> <?=$value['idFacturaArca'];?></td>
                  <td><span class="<?=$claseTipoFactura?>"><?=$iconoTipo?><?=$tipoFactura?></span></td>
                <td > <?=$value['cae'];?></td>
                <td > <?=$value['idComprobante'];?></td>
                <td> <?=$value['idVenta'];?></td>
                 
                <td data-order="<?=!empty($value['fecha']) ? strtotime($value['fecha']) : 0?>"> <?=!empty($value['fecha']) ? date('d/m/Y | H:i', strtotime($value['fecha'])) : '-';?> </td>
                   <td >$<?=number_format((float)($comprobanteTmp['total'] ?? 0), 2, ',', '.');?></td>     
                <td ><?= $lineaLink ?></td>  
                 <td><?php if (!empty($afipUrl) && strlen((string)$afipUrl)>2){ ?>  <img src="data:image/png;base64,<?= $base64 ?>" width="80" alt="QR AFIP"><?php } ?></td>
                </tr>
                   <?php
                  } ?>
           
               </tbody>
             <tfoot>
                  <tr>
                    <td colspan="5"></td>    
      
                    <td>Total comprobantes Arca </td>
                   
                    <td>$<?=number_format((float)$totalVentas, 2, ',', '.');?></td>
               
                  </tr>
                  </tfoot>
              </table>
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

<script>
$(document).ready(function() {



    $('#example3').DataTable( {
       stateSave: true,  "pageLength": 50,
       order: [[1, 'desc']]
    
      
    } );
} );
</script>
<script type="text/javascript">
  function subirIdVendedor(){
 
$('form#formIdVendedor').submit();

  }
  
  function confirmarNC(idFactura){
    Swal.fire({
      title: '¿Generar Nota de Crédito?',
      text: "Se generará una NC en AFIP para anular esta factura. Esta acción no se puede deshacer.",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#3085d6',
      confirmButtonText: 'Sí, generar NC',
      cancelButtonText: 'Cancelar'
    }).then((result) => {
      if (result.isConfirmed) {
        // Crear formulario y enviarlo
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = 'facturas_arca.php';
        
        var input1 = document.createElement('input');
        input1.type = 'hidden';
        input1.name = 'generar_nc';
        input1.value = '1';
        form.appendChild(input1);
        
        var input2 = document.createElement('input');
        input2.type = 'hidden';
        input2.name = 'idFacturaOriginal';
        input2.value = idFactura;
        form.appendChild(input2);
        
        document.body.appendChild(form);
        form.submit();
      }
    });
  }
</script>