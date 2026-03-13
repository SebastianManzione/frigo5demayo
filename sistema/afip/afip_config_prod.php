
<?php
// afip_config_prod.php
// Config AFIP con valores centralizados desde tabla config

// Cargar configuración desde BD
$cfgDB = null;
$configFile = __DIR__ . '/../clases/config.php';
if (is_file($configFile)) {
    require_once $configFile;
    if (function_exists('getConfig')) {
        $cfgDB = getConfig();
    }
}

// Valores de configuración con fallbacks
$cuit = ($cfgDB['afip_cuit'] ?? '30717130193');

// IMPORTANTE: Por ahora usar siempre producción (los certificados de testing tienen problemas)
// TODO: Generar certificados de homologación válidos para localhost
$production = true; // Forzado a true por certificados

$ptoVta = isset($cfgDB['afip_pto_vta']) && $cfgDB['afip_pto_vta'] > 0 
    ? (int)$cfgDB['afip_pto_vta'] 
    : null;

// Detectar certificados - siempre usar keys_prod por ahora
$keysDir = __DIR__.'/keys_prod';
$certFile = null;
$keyFile = null;

// Buscar archivos .crt y .key en el directorio
if (is_dir($keysDir)) {
    $files = scandir($keysDir);
    foreach ($files as $file) {
        if (substr($file, -4) === '.crt' && !$certFile) {
            $certFile = $keysDir . '/' . $file;
        }
        if (substr($file, -4) === '.key' && !$keyFile) {
            $keyFile = $keysDir . '/' . $file;
        }
    }
}

// Fallback a nombres específicos si no se encontraron
if (!$certFile) $certFile = $keysDir . '/certificado.crt';
if (!$keyFile) $keyFile = $keysDir . '/MiClavePrivada.key';

return [
  'production' => $production,
  'service'    => 'wsfe',
  'cuit'       => $cuit,
  'cert'       => $certFile,
  'key'        => $keyFile,
  'cache_dir'  => __DIR__.'/afip_cache_shared',
  'pto_vta_default' => $ptoVta, // Punto de venta predeterminado (null = auto)
];
