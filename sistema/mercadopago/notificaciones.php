<?php

date_default_timezone_set('America/Buenos_Aires');

require_once __DIR__ . '/vendor/autoload.php';

use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exceptions\MPApiException;
 require_once '../clases/sql.php';
 require_once '../clases/conexion.php';
 // require_once '../clases/pagos.php';
    require_once '../clases/ventas.php';
    require_once '../clases/config.php';
    require_once '../clases/email.php';
    require_once '../clases/functions.php';
// CONFIGURAR ACCESS TOKEN
$config=getConfig();
if($config['productionModeMP']) {
  MercadoPagoConfig::setAccessToken($config['accessTokenMP']);  

  }else{
    MercadoPagoConfig::setAccessToken($config['accessTokenMPTest']); 
 
  }
// CAPTURAR JSON DEL WEBHOOK
$input = file_get_contents('php://input');
//$input='{"action":"payment.updated","api_version":"v1","data":{"id":"126671768977"},"date_created":"2021-11-01T02:02:02Z","id":"123456","live_mode":false,"type":"payment","user_id":2134006026}';

$data = json_decode($input, true);

// LOG INICIAL
$logFile = __DIR__ . '/webhook_log.txt';
$log = "=== " . date('Y-m-d H:i:s') . " ===\n";
$log .= "RAW: " . $input . "\n";
print_r($data);
try {
    if (isset($data['type']) && $data['type'] === 'payment' && isset($data['data']['id'])) {
        $paymentId = $data['data']['id'];

        // CONSULTAR OPERACIÓN POR ID
        $client = new PaymentClient();
        $payment = $client->get($paymentId);

        // LOG DETALLADO DEL PAGO
        $log .= "✅ Consulta de pago:\n";
        $log .= print_r([
            'id' => $payment->id,
            'status' => $payment->status,
            'status_detail' => $payment->status_detail,
            'payer_email' => $payment->payer->email,
            'amount' => $payment->transaction_amount,
            'order_id' => $payment->order ? $payment->order->id : null,
        ], true);

if($payment->status == 'approved' && $payment->status_detail == 'accredited') {
$comprobanteExistente=get('comprobantes', $payment->id, 'nroComprobante');

if(count($comprobanteExistente)>0){
echo "El comprobante ya existe";
}else{
$venta=getVentaByCod($payment->external_reference);
$data=['idVenta'=>$venta[0]['idVenta'], 'total'=>$payment->transaction_amount, 'idUsuario'=>0, 'idMetodoPago'=>2, 'nroComprobante'=>$payment->id ];
$comprobanteExistente=get('comprobantes', $payment->id, 'nroComprobante');

$resul=insertarOActualizar( $data,'comprobantes');

$dataVenta=['idVenta'=>$venta[0]['idVenta'], 'idComprobante'=>$resul];
$resulVenta=insertarOActualizar( $dataVenta,'facturas_arca');


}

  



}

    } else {
        $log .= "⚠️ No se encontró un ID de pago válido.\n";
    }
} catch (MPApiException $e) {
    $log .= "❌ Error consultando el pago: " . $e->getMessage() . "\n";
    $log .= print_r($e->getApiResponse()->getContent(), true);
}

// GUARDAR EN ARCHIVO
file_put_contents($logFile, $log . "\n\n", FILE_APPEND);

// RESPONDER A MERCADO PAGO
http_response_code(200);
echo "OK";
?>