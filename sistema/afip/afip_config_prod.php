<?php
// afip_config_prod.php
// Config AFIP centralizada desde tabla config (CUIT, pto vta, testing/producción).

$cfgDB = null;
$configFile = __DIR__ . '/../clases/config.php';
if (is_file($configFile)) {
    require_once $configFile;
    if (function_exists('getConfig')) {
        $cfgDB = getConfig();
    }
}

$cuit = preg_replace('/\D/', '', (string)($cfgDB['afip_cuit'] ?? ''));
$production = !empty($cfgDB['afip_production']);
$ptoVta = isset($cfgDB['afip_pto_vta']) && (int)$cfgDB['afip_pto_vta'] > 0
    ? (int)$cfgDB['afip_pto_vta']
    : null;

$keysDir = $production ? (__DIR__ . '/keys_prod') : (__DIR__ . '/keys');
$certFile = null;
$keyFile = null;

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

if (!$certFile) {
    $certFile = $keysDir . '/certificado.crt';
}
if (!$keyFile) {
    $keyFile = $keysDir . '/MiClavePrivada.key';
}

return [
  'production' => $production,
  'service'    => 'wsfe',
  'cuit'       => $cuit,
  'cert'       => $certFile,
  'key'        => $keyFile,
  'cache_dir'  => __DIR__ . '/afip_cache_shared',
  'pto_vta_default' => $ptoVta,
];
