<?php
require_once __DIR__ . '/vendor/autoload.php';

use MercadoPago\MercadoPagoConfig;
use MercadoPago\Exceptions\MPApiException;

// ✅ TUS INCLUDES
require_once '../clases/sql.php';
require_once '../clases/conexion.php';
// require_once '../clases/pagos.php';
require_once '../clases/ventas.php';
require_once '../clases/config.php';
require_once '../clases/email.php';
require_once '../clases/functions.php';

$config = getConfig();
$access_token = $config['accessTokenMP'];

// 🔁 Consultar últimos movimientos con cURL (ya que el SDK no expone esta ruta)
$curl = curl_init();

$curl = curl_init();
curl_setopt_array($curl, [
    CURLOPT_URL => "https://api.mercadopago.com/v1/account/movements?...",
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
        "Authorization: Bearer APP_USR-xxxxxxxxxxxxx"
    ]
]);
$response = curl_exec($curl);

$response = curl_exec($curl);
$http_status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
curl_close($curl);

if ($http_status !== 200) {
    echo "❌ Error al consultar movimientos. Código HTTP: {$http_status}";
    exit;
}

$movimientos = json_decode($response, true);

// 📂 Archivos locales
$logFile = __DIR__ . '/transferencias_polling_log.txt';
$procesadosFile = __DIR__ . '/ids_procesados.txt';
$procesados = file_exists($procesadosFile) ? file($procesadosFile, FILE_IGNORE_NEW_LINES) : [];

foreach ($movimientos as $mov) {
    $id = $mov['id'];
    $tipo = $mov['type'] ?? '';
    $origen = $mov['extra_info']['origin_type'] ?? '';
    $monto = $mov['amount'];

    // 💰 Transferencia bancaria detectada
    if ($tipo === 'credit' && $origen === 'bank_transfer' && !in_array($id, $procesados)) {
        $monto_fmt = number_format($monto, 2, ',', '.');

        $log = "=== " . date('Y-m-d H:i:s') . " ===\n";
        $log .= "TRANSFERENCIA DETECTADA: \${$monto_fmt} | ID: {$id}\n\n";

        // Guardar en logs
        file_put_contents($logFile, $log, FILE_APPEND);
        file_put_contents($procesadosFile, $id . "\n", FILE_APPEND);

        // 👉 Acá podés insertar en tu base, mandar notificación, etc.
        // insertarTransferencia($id, $monto, date('Y-m-d H:i:s'));
    }
}
