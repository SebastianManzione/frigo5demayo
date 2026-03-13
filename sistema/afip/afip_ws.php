<?php
/**
 * AFIP – WSAA + WSFEv1 + WS_SR_CONSTANCIA_INSCRIPCION
 * Modo C: WSFE en HOMO (según $cfg), Padrón/Constancia siempre en PROD
 *
 * PHP 7.4+ | Ext: SOAP, OpenSSL
 */

declare(strict_types=1);
date_default_timezone_set('America/Argentina/Buenos_Aires');
@ini_set('default_socket_timeout', '15');

/** Localiza un bundle de certificados CA en Windows/XAMPP o por ini/env */
function afip_locate_cafile(): ?string {
  $cands = [];
  $env = getenv('SSL_CERT_FILE'); if ($env) $cands[] = $env;
  $ini1 = ini_get('openssl.cafile'); if ($ini1) $cands[] = $ini1;
  $ini2 = ini_get('curl.cainfo'); if ($ini2) $cands[] = $ini2;
  // Rutas comunes en XAMPP/Windows
  $cands[] = 'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt';
  $cands[] = 'C:\\xampp\\php\\extras\\ssl\\cacert.pem';
  // Posibles bundles dentro del proyecto (si se agregan)
  $cands[] = __DIR__.DIRECTORY_SEPARATOR.'keys'.DIRECTORY_SEPARATOR.'cacert.pem';
  foreach ($cands as $p) { if ($p && @is_file($p)) return $p; }
  return null;
}

/** Opciones comunes para SoapClient con timeouts y TLS 1.2 */
function afip_soap_options(): array {
  // CRÍTICO: OpenSSL 3.0+ rechaza DH keys < 2048 bits, pero AFIP usa 1024
  // Solución: Bajar nivel de seguridad de SSL a 1 (permite DH de 1024 bits)
  $ssl = [
    'verify_peer'       => false,
    'verify_peer_name'  => false,
    'allow_self_signed' => true,
    'ciphers'           => 'DEFAULT@SECLEVEL=1',  // ← CLAVE para OpenSSL 3.0+
  ];
  if ($caf = afip_locate_cafile()) { $ssl['cafile'] = $caf; }
  if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
    $ssl['crypto_method'] = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
  }
  $ctx = stream_context_create([
    'http' => [
      'timeout'    => 30,
      'user_agent' => 'OptimoAFIP/1.0 PHPSoap',
    ],
    'ssl'  => $ssl,
  ]);
  return [
    'trace'               => 1,
    'exceptions'          => 1,
    'cache_wsdl'          => WSDL_CACHE_DISK,
    'connection_timeout'  => 30,
    'stream_context'      => $ctx,
    'compression'         => SOAP_COMPRESSION_ACCEPT | (defined('SOAP_COMPRESSION_GZIP') ? SOAP_COMPRESSION_GZIP : 0),
    'keep_alive'          => false,
    'soap_version'        => SOAP_1_1,
  ];
}

/** Crea SoapClient con fallback: normal -> SSL relajado -> WSDL alternativo (opcional) */
function afip_new_soap_client(string $wsdl, array $opts, ?string $altWsdl=null): SoapClient {
  // Intento 1: estricto
  try {
    return new SoapClient($wsdl, $opts);
  } catch (Throwable $e1) {
    // Intento 2: SSL relajado
    try {
      $ctxArr = stream_context_get_options($opts['stream_context'] ?? stream_context_create());
      $ctxArr['ssl']['verify_peer'] = false;
      $ctxArr['ssl']['verify_peer_name'] = false;
      $ctx = stream_context_create($ctxArr);
      $opts2 = $opts; $opts2['stream_context'] = $ctx;
      return new SoapClient($wsdl, $opts2);
    } catch (Throwable $e2) {
      // Intento 3/4: WSDL alternativo si está disponible
      if ($altWsdl) {
        try { return new SoapClient($altWsdl, $opts); } catch (Throwable $_) {}
        try {
          $ctxArr = stream_context_get_options($opts['stream_context'] ?? stream_context_create());
          $ctxArr['ssl']['verify_peer'] = false; $ctxArr['ssl']['verify_peer_name'] = false;
          $ctx = stream_context_create($ctxArr);
          $opts2 = $opts; $opts2['stream_context'] = $ctx;
          return new SoapClient($altWsdl, $opts2);
        } catch (Throwable $e4) {
          // cae a throw abajo
        }
      }
      // Re-throw con el primer error (más representativo)
      throw $e1;
    }
  }
}

/** Descarga y cachea un WSDL en disco desde una lista de URLs (primer hit gana) */
function afip_fetch_and_cache_wsdl(array $urls, string $destPath): bool {
  $dir = dirname($destPath);
  if (!is_dir($dir)) @mkdir($dir, 0777, true);
  $opts = afip_soap_options();
  $ctx = $opts['stream_context'] ?? stream_context_create([
    'http' => ['timeout'=>12,'user_agent'=>'OptimoAFIP/1.0'],
  ]);
  foreach ($urls as $u) {
    try {
      $data = @file_get_contents($u, false, $ctx);
      if ($data && stripos($data, '<definitions') !== false) {
        @file_put_contents($destPath, $data);
        return true;
      }
    } catch (Throwable $e) {
      // continúa con la siguiente URL
    }
  }
  return false;
}

 

/*------------------------------------------------------------
| Helpers
------------------------------------------------------------*/

/** Normaliza CUIT/Doc: deja solo dígitos y lo devuelve como STRING */
function afip_cuit_digits($x): string {
  return preg_replace('/\D+/', '', (string)$x);
}

/** Serializa mensajes/objetos para logs sin romper */
function afip_msg_str($m): string {
  if ($m === null) return '';
  if (is_string($m) || is_numeric($m)) return (string)$m;
  if (is_array($m)) {
    $parts = array_map(static fn($x)=>afip_msg_str($x), $m);
    $parts = array_filter($parts, fn($s)=>$s!=='');
    return implode(' | ', $parts);
  }
  if (is_object($m)) {
    foreach (['Msg','message','error'] as $k) if (isset($m->{$k})) return afip_msg_str($m->{$k});
    return @json_encode($m, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) ?: '[obj]';
  }
  return '';
}

/*------------------------------------------------------------
| TA JSON CACHE
------------------------------------------------------------*/
final class AfipTaStore {
  private string $dir;
  public function __construct(string $dir){
    $this->dir = rtrim($dir,"/\\");
    if (!is_dir($this->dir)) @mkdir($this->dir, 0777, true);
  }
  private function path(string $finger): string { return $this->dir."/ta_{$finger}.json"; }
  public function load(string $finger): ?stdClass {
    $f = $this->path($finger); if (!is_file($f)) return null;
    $t = @file_get_contents($f); return $t ? json_decode($t) : null;
  }
  public function save(string $finger, stdClass $ta): void {
    @file_put_contents($this->path($finger), json_encode($ta, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
  }
}

/*------------------------------------------------------------
| WSAA (Login CMS)
------------------------------------------------------------*/
class AfipWsaa {
  private string $wsdl,$service,$cert,$key,$pass,$finger;
  private bool $prod;
  private AfipTaStore $store;

  /**
   * $cfg = [
   *   'service'    => 'wsfe' | 'ws_sr_constancia_inscripcion',
   *   'production' => bool,
   *   'cert'       => path .crt,
   *   'key'        => path .key,
   *   'key_pass'   => '',
   *   'cache_dir'  => dir,
   * ]
   */
  public function __construct(array $cfg){
    $this->service = $cfg['service'] ?? 'wsfe';
    $this->cert    = $cfg['cert'];
    $this->key     = $cfg['key'];
    $this->pass    = $cfg['key_pass'] ?? '';
    $this->prod    = $cfg['production'] ?? false;
    $this->store   = new AfipTaStore($cfg['cache_dir'] ?? __DIR__);

    $pem = @file_get_contents($this->cert) ?: '';
    $id  = $this->service . ($this->prod ? 'prod' : 'homo');
    $this->finger = substr(sha1($pem.$id), 0, 16);

    $this->wsdl = $this->prod
      ? 'https://wsaa.afip.gov.ar/ws/services/LoginCms?WSDL'
      : 'https://wsaahomo.afip.gov.ar/ws/services/LoginCms?WSDL';
  }

  public function getTA(): stdClass {
    // Cache vigente
    if ($c = $this->store->load($this->finger)) {
      if (strtotime($c->credentials->expirationTime) > time() + 60) return $c;
    }

    // OpenSSL (Windows/XAMPP)
    if (strtoupper(substr(PHP_OS,0,3)) === 'WIN') {
      @putenv('OPENSSL_CONF=C:\\xampp\\apache\\bin\\openssl.cnf');
    }

    // TRA
    $tra = '<?xml version="1.0" encoding="UTF-8"?>'
         . '<loginTicketRequest version="1.0"><header>'
         . '<uniqueId>'.intval(microtime(true)).'</uniqueId>'
         . '<generationTime>'.gmdate('c', time()-60).'</generationTime>'
         . '<expirationTime>'.gmdate('c', time()+400).'</expirationTime>'
         . '</header><service>'.$this->service.'</service></loginTicketRequest>';

    $f = tempnam(sys_get_temp_dir(), 'tra_'); file_put_contents($f, $tra);
    $signed = $f.'.p7m';

    $cert = openssl_x509_read(file_get_contents($this->cert));
    $key  = openssl_pkey_get_private(file_get_contents($this->key), $this->pass);
    if (!$cert || !$key) throw new RuntimeException("CERT o KEY inválidos.");

    if (!@openssl_pkcs7_sign($f, $signed, $cert, $key, [], 0)) {
      throw new RuntimeException("No se pudo firmar el TRA (PKCS#7).");
    }

    // Extraer CMS base64 del S/MIME
    $smime = file_get_contents($signed);
    $cms   = trim(explode("\n\n", $smime, 2)[1] ?? $smime);

    $cli = afip_new_soap_client($this->wsdl, afip_soap_options(),
      // Alt WSDL para WSAA (HOMO/PROD cambian por flag, no hace falta alternativo)
      null);
    $resp = $cli->loginCms(['in0'=>$cms]);

    $xml = simplexml_load_string($resp->loginCmsReturn);
    if (!$xml) throw new RuntimeException("WSAA devolvió XML inválido.");

    $ta = (object)[
      'credentials'=>(object)[
        'token'=>(string)$xml->credentials->token,
        'sign' =>(string)$xml->credentials->sign,
        'expirationTime'=>(string)$xml->header->expirationTime,
      ],
    ];
    $this->store->save($this->finger, $ta);
    return $ta;
  }
}

/*------------------------------------------------------------
| WSFEv1 (Facturación)
------------------------------------------------------------*/
class AfipWsfe {
  private SoapClient $cli; private array $auth;

  public function __construct(array $cfg, stdClass $ta){
    $wsdlRemote = $cfg['production']
      ? 'https://servicios1.afip.gov.ar/wsfev1/service.asmx?WSDL'
      : 'https://wswhomo.afip.gov.ar/wsfev1/service.asmx?WSDL';
    $wsdlAlt  = $cfg['production']
      ? 'https://servicios1.afip.gov.ar/wsfev1/service.asmx?WSDL'
      : 'https://wswhomo.afip.gov.ar/wsfev1/service.asmx?WSDL';
    $wsdlLocal = __DIR__.'/wsdl/wsfev1_'.($cfg['production']?'prod':'homo').'.wsdl';
    $soapEndpoint = $cfg['production']
      ? 'https://servicios1.afip.gov.ar/wsfev1/service.asmx'
      : 'https://wswhomo.afip.gov.ar/wsfev1/service.asmx';
    
    $opts = afip_soap_options();
    $opts['location'] = $soapEndpoint;  // Forzar endpoint

    // 1) Si existe WSDL local, usarlo primero (evita latencia/cortes)
    if (is_file($wsdlLocal)) {
      try {
        $this->cli = new SoapClient($wsdlLocal, $opts);
      } catch (Throwable $e) {
        $dirLog = rtrim(($cfg['cache_dir'] ?? __DIR__),"/\\");
        if (!is_dir($dirLog)) @mkdir($dirLog, 0777, true);
        @file_put_contents($dirLog.'/afip_last_error.log', '['.date('Y-m-d H:i:s').'] WSDL WSFE local falló: '.afip_msg_str($e->getMessage())."\n", FILE_APPEND);
        // Fallback a remotos
        $this->cli = afip_new_soap_client($wsdlRemote, $opts, $wsdlAlt);
      }
    } else {
      // 2) Intentar descargar y cachear automáticamente el WSDL
      $saved = afip_fetch_and_cache_wsdl([$wsdlRemote,$wsdlAlt], $wsdlLocal);
      if ($saved && is_file($wsdlLocal)) {
        $this->cli = new SoapClient($wsdlLocal, $opts);
      } else {
        // 3) Remoto con fallback de host y SSL relajado si hiciera falta
        $this->cli = afip_new_soap_client($wsdlRemote, $opts, $wsdlAlt);
      }
    }
    $this->auth = [
      'Token' => $ta->credentials->token,
      'Sign'  => $ta->credentials->sign,
      'Cuit'  => $cfg['cuit'],
    ];
  }

  public function getUltimo(int $pv, int $tipo): int {
    $r = $this->cli->FECompUltimoAutorizado(['Auth'=>$this->auth,'PtoVta'=>$pv,'CbteTipo'=>$tipo]);
    return (int)$r->FECompUltimoAutorizadoResult->CbteNro;
  }

  /** Obtener lista de puntos de venta autorizados */
  public function getPuntosVenta(): array {
    $r = $this->cli->FEParamGetPtosVenta(['Auth'=>$this->auth]);
    
    // Debug: guardar respuesta completa en log
    $logDir = rtrim(__DIR__, "/\\");
    @file_put_contents($logDir.'/afip_last_ptosventa.log', print_r($r, true));
    
    // Intentar diferentes rutas de acceso a los datos
    $pts = null;
    if (isset($r->FEParamGetPtosVentaResult->ResultGet->PtoVenta)) {
        $pts = $r->FEParamGetPtosVentaResult->ResultGet->PtoVenta;
    } elseif (isset($r->FEParamGetPtosVentaResult->PtoVenta)) {
        $pts = $r->FEParamGetPtosVentaResult->PtoVenta;
    } elseif (isset($r->ResultGet->PtoVenta)) {
        $pts = $r->ResultGet->PtoVenta;
    }
    
    if ($pts === null) {
        // Si no se encontraron puntos de venta, retornar array vacío
        return [];
    }
    
    if (!is_array($pts)) $pts = [$pts];
    return $pts;
  }

  /** Obtener tipos de comprobantes disponibles */
  public function getTiposComprobante(): array {
    $r = $this->cli->FEParamGetTiposCbte(['Auth'=>$this->auth]);
    $tipos = $r->FEParamGetTiposCbteResult->ResultGet->CbteTipo ?? [];
    if (!is_array($tipos)) $tipos = [$tipos];
    return $tipos;
  }

  /** Obtener condiciones IVA Receptor permitidas (RG 5616) */
  public function getCondicionesIvaReceptor(): array {
    $r = $this->cli->FEParamGetCondicionIvaReceptor(['Auth'=>$this->auth]);
    $lista = $r->FEParamGetCondicionIvaReceptorResult->ResultGet->CondicionIvaReceptor ?? [];
    if (!is_array($lista)) $lista = [$lista];
    return $lista;
  }

  public function solicitar(array $c): stdClass {
    // Fecha por defecto
    if (empty($c['CbteFch'])) $c['CbteFch'] = (int)date('Ymd');

    // SIEMPRE DocNro string de dígitos
    if (!isset($c['DocNro'])) $c['DocNro'] = '0';
    $c['DocNro'] = afip_cuit_digits($c['DocNro']);

    // Cabecera
    $cab = ['CantReg'=>1,'PtoVta'=>$c['PtoVta'],'CbteTipo'=>$c['CbteTipo']];

    // Detalle base
    $det = [
      'Concepto'   => $c['Concepto'],
      'DocTipo'    => $c['DocTipo'],
      'DocNro'     => $c['DocNro'],
      'CbteDesde'  => $c['CbteDesde'] ?? null,
      'CbteHasta'  => $c['CbteHasta'] ?? null,
      'CbteFch'    => $c['CbteFch'],
      'ImpTotal'   => $c['ImpTotal'],
      'ImpTotConc' => $c['ImpTotConc'] ?? 0.0,
      'ImpNeto'    => $c['ImpNeto'],
      'ImpOpEx'    => $c['ImpOpEx'] ?? 0.0,
      'ImpIVA'     => $c['ImpIVA'],
      'ImpTrib'    => $c['ImpTrib'] ?? 0.0,
      'MonId'      => $c['MonId'] ?? 'PES',
      'MonCotiz'   => $c['MonCotiz'] ?? 1.0,
    ];

    // Fechas servicios (Concepto 2/3)
    foreach (['FchServDesde','FchServHasta','FchVtoPago'] as $k) if (!empty($c[$k])) $det[$k] = $c[$k];

    // IVA / Tributos / Asociados
    if (!empty($c['Iva']))        $det['Iva']        = array_values($c['Iva']);
    if (!empty($c['Tributos']))   $det['Tributos']   = array_values($c['Tributos']);
    if (!empty($c['CbteAsoc']))   $det['CbtesAsoc']  = array_values($c['CbteAsoc']);

    // RG 5616 – Condición IVA Receptor (auto por defecto)
    if (empty($c['CondicionIVAReceptorId'])) {
      // Auto-asignar según tipo de comprobante y documento
      if     ($c['CbteTipo']===1  && $c['DocTipo']===80) $det['CondicionIVAReceptorId']=1; // Factura A → RI
      elseif ($c['CbteTipo']===6  && $c['DocTipo']===80) $det['CondicionIVAReceptorId']=1; // Factura B → RI (default)
      elseif ($c['CbteTipo']===6  && $c['DocTipo']===96) $det['CondicionIVAReceptorId']=4; // Factura B → Exento
      elseif ($c['CbteTipo']===6  && $c['DocTipo']===99) $det['CondicionIVAReceptorId']=5; // Factura B → CF
      elseif ($c['CbteTipo']===11 && $c['DocTipo']===80) $det['CondicionIVAReceptorId']=6; // Factura C → Monotributista
      elseif ($c['CbteTipo']===11 && $c['DocTipo']===99) $det['CondicionIVAReceptorId']=5; // Factura C → CF
      // Notas de crédito heredan la lógica del tipo
      elseif ($c['CbteTipo']===3  && $c['DocTipo']===80) $det['CondicionIVAReceptorId']=1; // NC A → RI
      elseif ($c['CbteTipo']===8  && $c['DocTipo']===80) $det['CondicionIVAReceptorId']=1; // NC B → RI
      elseif ($c['CbteTipo']===13 && $c['DocTipo']===80) $det['CondicionIVAReceptorId']=6; // NC C → Monotributista
    } else {
      $det['CondicionIVAReceptorId'] = (int)$c['CondicionIVAReceptorId'];
    }
    
    // Validar combinaciones conocidas como inválidas
    $validationErrors = [];
    if ($c['CbteTipo']===6 && isset($det['CondicionIVAReceptorId']) && $det['CondicionIVAReceptorId']===6) {
      $validationErrors[] = "Factura B no puede emitirse a Monotributistas (Condición IVA 6). Use Factura C (tipo 11) para Monotributistas.";
    }
    if ($c['CbteTipo']===1 && isset($det['CondicionIVAReceptorId']) && $det['CondicionIVAReceptorId']!==1) {
      $validationErrors[] = "Factura A solo puede emitirse a Responsables Inscriptos (Condición IVA 1).";
    }
    
    if (!empty($validationErrors)) {
      throw new RuntimeException("Combinación inválida de comprobante:\n" . implode("\n", $validationErrors));
    }

    // Completar numeración si falta
    if (empty($det['CbteDesde']) || empty($det['CbteHasta'])) {
      $n = $this->getUltimo((int)$cab['PtoVta'], (int)$cab['CbteTipo']) + 1;
      $det['CbteDesde'] = $n; $det['CbteHasta'] = $n;
    }

    $req = ['Auth'=>$this->auth,'FeCAEReq'=>[
      'FeCabReq'=>$cab,
      'FeDetReq'=>['FECAEDetRequest'=>[ $det ]],
    ]];

    $resp = $this->cli->FECAESolicitar($req);
    $d    = $resp->FECAESolicitarResult->FeDetResp->FECAEDetResponse ?? null;
    if (is_array($d)) $d = $d[0];
    if (!$d) throw new RuntimeException("Respuesta WSFE inválida.");

    // Normalizar observaciones
    if (isset($d->Observaciones) && isset($d->Observaciones->Obs)) {
      $d->Observaciones->Obs = is_array($d->Observaciones->Obs) ? $d->Observaciones->Obs : [$d->Observaciones->Obs];
    }
    
    // Normalizar errores (cuando Resultado = "R")
    if (isset($resp->FECAESolicitarResult->Errors) && isset($resp->FECAESolicitarResult->Errors->Err)) {
      $d->Errores = (object)['Err' => is_array($resp->FECAESolicitarResult->Errors->Err) 
        ? $resp->FECAESolicitarResult->Errors->Err 
        : [$resp->FECAESolicitarResult->Errors->Err]];
    }
    
    return $d;
  }

  public function consultar(int $pv, int $tipo, int $nro): ?stdClass {
    $r = $this->cli->FECompConsultar(['Auth'=>$this->auth,'FeCompConsReq'=>[
      'PtoVta'=>$pv,'CbteTipo'=>$tipo,'CbteNro'=>$nro]]);
    return $r->FECompConsultarResult->ResultGet ?? null;
  }
}

/*------------------------------------------------------------
| WS Constancia (siempre en PRODUCCIÓN en modo C)
------------------------------------------------------------*/
class AfipConstancia {
  private SoapClient $cli; private array $auth;
  public function __construct(array $cfg, stdClass $ta){
    $wsdlRemote = 'https://aws.afip.gov.ar/sr-padron/webservices/personaServiceA5?WSDL'; // PROD
    $wsdlAlt    = 'https://servicios1.afip.gov.ar/sr-padron/webservices/personaServiceA5?WSDL';
    $wsdlAlt2   = 'https://aws.afip.gov.ar/sr-padron/webservices/personaServiceA5?wsdl'; // minúscula por compatibilidad
    $wsdlAlt3   = 'https://servicios1.afip.gov.ar/sr-padron/webservices/personaServiceA5?wsdl';
    $wsdlLocal  = __DIR__.'/wsdl/personaServiceA5.wsdl';
    $opts = afip_soap_options();

    // 1) Si existe WSDL local, usarlo primero (evita latencia/cortes)
    if (is_file($wsdlLocal)) {
      try {
        $this->cli = new SoapClient($wsdlLocal, $opts);
      } catch (Throwable $e) {
        $dirLog = rtrim(($cfg['cache_dir'] ?? __DIR__),"/\\");
        if (!is_dir($dirLog)) @mkdir($dirLog, 0777, true);
        @file_put_contents($dirLog.'/afip_last_error.log', '['.date('Y-m-d H:i:s').'] WSDL local falló: '.afip_msg_str($e->getMessage())."\n", FILE_APPEND);
        // Fallback a remotos
        $this->cli = afip_new_soap_client($wsdlRemote, $opts, $wsdlAlt);
      }
    } else {
      // 2) Intentar descargar y cachear automáticamente el WSDL para futuras consultas
      $saved = afip_fetch_and_cache_wsdl([$wsdlRemote,$wsdlAlt,$wsdlAlt2,$wsdlAlt3], $wsdlLocal);
      if ($saved && is_file($wsdlLocal)) {
        $this->cli = new SoapClient($wsdlLocal, $opts);
      } else {
        // 3) Remoto con fallback de host y SSL relajado si hiciera falta
        $this->cli = afip_new_soap_client($wsdlRemote, $opts, $wsdlAlt);
      }
    }
    $this->auth = [
      'token'            => $ta->credentials->token,
      'sign'             => $ta->credentials->sign,
      'cuitRepresentada' => $cfg['cuit'],
    ];
  }

/** Log simple a archivo en cache_dir para diagnóstico */
function afip_log_error(string $cacheDir, string $msg): void {
  $dir = rtrim($cacheDir ?: __DIR__,"/\\");
  if (!is_dir($dir)) @mkdir($dir, 0777, true);
  $f = $dir.'/afip_last_error.log';
  $line = '['.date('Y-m-d H:i:s')."] ".$msg."\n";
  @file_put_contents($f, $line, FILE_APPEND);
}
  public function getPersona($cuit): ?stdClass {
    $cuitStr = afip_cuit_digits($cuit);
    $r = $this->cli->getPersona($this->auth + ['idPersona'=>$cuitStr]);
    return $r->personaReturn ?? null;
  }
}

/*------------------------------------------------------------
| Funciones públicas alto nivel
------------------------------------------------------------*/

/** Emite un comprobante (usa WSFE con el entorno indicado en $cfg) */
function facturar_afip(array $cfg, array $comp): stdClass {
  $ta = (new AfipWsaa($cfg + ['service'=>'wsfe']))->getTA();
  $fe = new AfipWsfe($cfg, $ta);
  return $fe->solicitar($comp);
}

/** Consulta un comprobante (WSFE FECompConsultar) */
function afip_consultar(array $cfg, int $ptoVta, int $cbteTipo, int $cbteNro): ?stdClass {
  // Asegurar que pedimos TA para el servicio WSFE
  $ta = (new AfipWsaa($cfg + ['service'=>'wsfe']))->getTA();
  $fe = new AfipWsfe($cfg, $ta);
  return $fe->consultar($ptoVta, $cbteTipo, $cbteNro);
}

/** Atajos para NC / ND */
function afip_nota_credito(array $cfg, array $comp, array $cbteAsoc): stdClass {
  $comp['CbteAsoc'] = $cbteAsoc; // cada item: ['Tipo','PtoVta','Nro']
  return facturar_afip($cfg, $comp);
}

function afip_nota_debito(array $cfg, array $comp, array $cbteAsoc): stdClass {
  $comp['CbteAsoc'] = $cbteAsoc;
  return facturar_afip($cfg, $comp);
}

/**
 * Consulta Constancia en PRODUCCIÓN SIEMPRE (modo C):
 * - Genera TA con service='ws_sr_constancia_inscripcion' en PROD
 * - Devuelve arreglo normalizado + data cruda
 */
function afip_constancia_produccion(array $cfg, $cuit): array {
  $cfgC = $cfg;
  $cfgC['service']    = 'ws_sr_constancia_inscripcion';
  $cfgC['production'] = true; // FORZAMOS PROD (opción C)

  $attempts = 0; $lastErr = '';
  do {
    try {
      $ta  = (new AfipWsaa($cfgC))->getTA();
      $api = new AfipConstancia($cfgC, $ta);
      $p   = $api->getPersona($cuit);
      if (!$p) return ['status'=>'error','message'=>'Constancia sin datos para CUIT '.afip_cuit_digits($cuit),'raw'=>null];

      $info = afip_constancia_extraer_campos($p);
      return ['status'=>'ok','info'=>$info,'raw'=>$p];
    } catch (Throwable $e) {
      $lastErr = afip_msg_str($e->getMessage());
      // Primer fallo: limpiar cache TA y reintentar una vez
      if ($attempts === 0) {
        $dir = rtrim($cfgC['cache_dir'] ?? __DIR__,"/\\");
        foreach (@glob($dir.'/ta_*.json') ?: [] as $f) { @unlink($f); }
        $attempts++;
        continue;
      }
      return ['status'=>'error','message'=>'Constancia error: '.$lastErr,'raw'=>null];
    }
  } while ($attempts <= 1);
  return ['status'=>'error','message'=>'Constancia error desconocido','raw'=>null];
}

/** Extrae campos útiles de personaReturn → razón, domicilio, cond IVA (Id/Desc) */
function afip_constancia_extraer_campos(stdClass $persona): array {

  //print_r($persona);
  $dg = $persona->datosGenerales ?? (object)[];
  $tipo = strtoupper((string)($dg->tipoPersona ?? ''));
  $apellido = trim((string)($dg->apellido ?? ''));
  $nombre   = trim((string)($dg->nombre ?? ''));
  $razon = ($tipo === 'FISICA')
    ? (trim($nombre.' '.$apellido) ?: ($nombre ?: $apellido))
    : (trim((string)($dg->razonSocial ?? '')) ?: trim($nombre.' '.$apellido));

  $dom = $dg->domicilioFiscal ?? ($persona->domicilioFiscal ?? (object)[]);
  $domicilio = [
    'direccion' => trim((string)($dom->direccion ?? '')) ?: null,
    'localidad' => trim((string)($dom->localidad ?? '')) ?: null,
    'provincia' => trim((string)($dom->descripcionProvincia ?? '')) ?: null,
    'cp'        => trim((string)($dom->codPostal ?? '')) ?: null,
  ];

  // Heurística condición IVA
  $condId = 5; $condDesc = 'Consumidor Final';
  if (isset($persona->datosMonotributo->impuesto)) { $condId=6; $condDesc='Monotributista'; }
  if (isset($persona->datosRegimenGeneral->impuesto)) {
    $imps = $persona->datosRegimenGeneral->impuesto;
    $imps = is_array($imps) ? $imps : [$imps];
    foreach ($imps as $imp) {
      $desc = mb_strtolower((string)($imp->descripcionImpuesto ?? $imp->descripcion ?? ''));
      if (strpos($desc,'responsable inscripto')!==false) { $condId=1; $condDesc='IVA Responsable Inscripto'; break; }
      if (strpos($desc,'exento')!==false)                { $condId=4; $condDesc='IVA Exento'; break; }
      if ($condId===5 && strpos($desc,'iva')!==false)    { $condId=1; $condDesc='IVA Responsable Inscripto'; }
    }
  }

  return [
    'tipo_persona'  => $tipo ?: null,
    'razon_social'  => $razon ?: null,
    'domicilio'     => $domicilio,
    'cond_iva_id'   => $condId,
    'cond_iva_desc' => $condDesc,
    'tipo_clave'   => $persona->datosGenerales->tipoClave
  ];
}

/** Sugerencia de tipo de comprobante (A si RI, B si no) */
function afip_sugerir_cbte_tipo_por_condicion_iva(int $condIvaId): int {
  return $condIvaId === 1 ? 1 : 6;
}

/*------------------------------------------------------------
| QR helpers (opcional)
------------------------------------------------------------*/
function afip_qr_url(array $d): string {
  $b64 = rtrim(strtr(base64_encode(json_encode($d,JSON_UNESCAPED_SLASHES)),'+/','-_'),'=');
  return "https://www.afip.gob.ar/fe/qr/?p=".$b64;
}
function afip_qr_img_src(string $url, int $sz=180): string {
  $chl = rawurlencode($url);
  return "https://chart.googleapis.com/chart?cht=qr&chs={$sz}x{$sz}&chl={$chl}";
}
