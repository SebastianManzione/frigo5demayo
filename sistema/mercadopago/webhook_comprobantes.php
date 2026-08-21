<?php
/**
 * Webhook MercadoPago - Integración con sistema de comprobantes
 * Recibe notificaciones de pagos aprobados y los registra en comprobantes_pago
 * URL pública: https://premiumsommeliermeats.com.ar/sistema/mercadopago/webhook_comprobantes.php
 */

declare(strict_types=1);

// Log de todas las peticiones para debugging
$logFile = __DIR__ . '/webhook_log.txt';
$rawInput = file_get_contents('php://input');
$logEntry = "\n=== " . date('Y-m-d H:i:s') . " ===\n";
$logEntry .= "Headers: " . json_encode(getallheaders()) . "\n";
$logEntry .= "Body: " . $rawInput . "\n";
file_put_contents($logFile, $logEntry, FILE_APPEND);

// Cargar dependencias
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/../clases/sql.php';
require_once __DIR__ . '/../clases/conexion.php';
require_once __DIR__ . '/../clases/transferencias_email.php';

use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exceptions\MPApiException;

// Obtener configuración
try {
    $configData = consultar([], "SELECT * FROM config WHERE idConfig = 1 LIMIT 1");
    if (empty($configData)) {
        http_response_code(500);
        echo json_encode(['error' => 'Config not found']);
        exit;
    }
    $config = $configData[0];
    
    // Configurar MercadoPago según modo
    if ($config['productionModeMP']) {
        MercadoPagoConfig::setAccessToken($config['accessTokenMP']);
    } else {
        MercadoPagoConfig::setAccessToken($config['accessTokenMPTest']);
    }
} catch (Throwable $e) {
    file_put_contents($logFile, "ERROR Config: " . $e->getMessage() . "\n", FILE_APPEND);
    http_response_code(500);
    echo json_encode(['error' => 'Config error']);
    exit;
}

// Parsear notificación
$data = json_decode($rawInput, true);

// MercadoPago envía el tipo de notificación
$action = $data['action'] ?? $_GET['topic'] ?? null;
$paymentId = $data['data']['id'] ?? $_GET['id'] ?? null;

if (!$paymentId) {
    file_put_contents($logFile, "ERROR: No payment ID\n", FILE_APPEND);
    http_response_code(400);
    echo json_encode(['error' => 'No payment ID']);
    exit;
}

// Registrar webhook en la BD
try {
    $webhookData = [
        'action' => $action,
        'payment_id' => $paymentId,
        'data' => $rawInput,
        'fechaRecepcion' => date('Y-m-d H:i:s')
    ];
    insertar('mercadopago_webhooks', $webhookData);
} catch (Throwable $e) {
    file_put_contents($logFile, "ERROR inserting webhook: " . $e->getMessage() . "\n", FILE_APPEND);
}

// Solo procesar pagos aprobados
if ($action !== 'payment.updated' && $action !== 'payment.created') {
    file_put_contents($logFile, "INFO: Ignorando action: $action\n", FILE_APPEND);
    http_response_code(200);
    echo json_encode(['status' => 'ignored']);
    exit;
}

// Obtener detalles del pago desde MercadoPago
try {
    $client = new PaymentClient();
    $payment = $client->get($paymentId);
    
    file_put_contents($logFile, "Payment details: " . json_encode($payment) . "\n", FILE_APPEND);
    
    // Solo procesar si está aprobado
    if ($payment->status !== 'approved') {
        file_put_contents($logFile, "INFO: Pago no aprobado. Status: {$payment->status}\n", FILE_APPEND);
        
        // Actualizar webhook como procesado
        consultar(
            ['payment_id' => $paymentId, 'status' => $payment->status],
            "UPDATE mercadopago_webhooks SET procesado = 1, status = :status WHERE payment_id = :payment_id"
        );
        
        http_response_code(200);
        echo json_encode(['status' => 'pending']);
        exit;
    }

    // Registrar el aviso exitoso en la cola unificada de transferencias pendientes
    try {
        $pdoRuntime = frigoDbRuntimePdo();
        $payerEmail = isset($payment->payer->email) ? (string)$payment->payer->email : '';
        $fechaAprobado = !empty($payment->date_approved)
            ? date('Y-m-d H:i:s', strtotime((string)$payment->date_approved))
            : null;

        transferenciasPendientesRegistrarMercadoPago($pdoRuntime, [
            'payment_id' => (string)$payment->id,
            'monto' => isset($payment->transaction_amount) ? (float)$payment->transaction_amount : null,
            'moneda' => 'ARS',
            'referencia' => !empty($payment->external_reference) ? (string)$payment->external_reference : null,
            'ordenante_email' => $payerEmail !== '' ? $payerEmail : null,
            'asunto' => 'Pago exitoso MercadoPago',
            'detalle' => 'Notificación webhook MercadoPago aprobada',
            'fecha_notificacion' => date('Y-m-d H:i:s'),
            'fecha_acreditacion' => $fechaAprobado,
            'subfuente' => 'webhook_mp',
            'origen_notificacion' => 'webhook',
            'estado' => 'pendiente',
            'payload_json' => json_encode([
                'payment_id' => $payment->id ?? null,
                'status' => $payment->status ?? null,
                'status_detail' => $payment->status_detail ?? null,
                'external_reference' => $payment->external_reference ?? null,
                'date_approved' => $payment->date_approved ?? null,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    } catch (Throwable $e) {
        file_put_contents($logFile, "WARNING transferencias_pendientes: " . $e->getMessage() . "\n", FILE_APPEND);
    }
    
    // Buscar la venta asociada usando external_reference
    $externalRef = $payment->external_reference ?? null;
    $idVenta = null;
    
    if ($externalRef) {
        // El external_reference podría ser el código de venta (ej: ABCD1234) o el idVenta
        // Buscar por código de venta
        $ventaData = consultar(
            ['codVenta' => $externalRef],
            "SELECT idVenta FROM ventas WHERE codVenta = :codVenta LIMIT 1"
        );
        
        if (!empty($ventaData)) {
            $idVenta = $ventaData[0]['idVenta'];
        } else {
            // Intentar como idVenta directo
            if (is_numeric($externalRef)) {
                $idVenta = (int)$externalRef;
            }
        }
    }
    
    if (!$idVenta) {
        file_put_contents($logFile, "WARNING: No se pudo asociar pago con venta. External ref: $externalRef\n", FILE_APPEND);
        http_response_code(200);
        echo json_encode(['status' => 'no_sale_found']);
        exit;
    }
    
    // Verificar si ya existe un comprobante para este pago
    $existente = consultar(
        ['referenciaPago' => (string)$paymentId],
        "SELECT idComprobante FROM comprobantes_pago WHERE referenciaPago = :referenciaPago AND idOrigenComprobante = 2 LIMIT 1"
    );
    
    if (!empty($existente)) {
        file_put_contents($logFile, "INFO: Comprobante ya existe para payment_id: $paymentId\n", FILE_APPEND);
        http_response_code(200);
        echo json_encode(['status' => 'already_exists']);
        exit;
    }
    
    // Crear comprobante de pago MercadoPago
    $comprobanteData = [
        'idVenta' => $idVenta,
        'idOrigenComprobante' => 2, // MercadoPago
        'archivo' => null, // MP no tiene archivo físico
        'referenciaPago' => (string)$paymentId,
        'monto' => $payment->transaction_amount,
        'datosMercadoPago' => json_encode([
            'payment_id' => $payment->id,
            'status' => $payment->status,
            'status_detail' => $payment->status_detail,
            'payment_type_id' => $payment->payment_type_id,
            'payment_method_id' => $payment->payment_method_id,
            'date_approved' => $payment->date_approved,
            'collector_id' => $payment->collector_id,
        ]),
        'fechaSubida' => date('Y-m-d H:i:s'),
        'estado' => 'aprobado', // MercadoPago ya lo aprobó
        'fechaAprobacion' => date('Y-m-d H:i:s'),
        'observaciones' => "Pago automático de MercadoPago. Payment ID: $paymentId"
    ];
    
    $idComprobante = insertar('comprobantes_pago', $comprobanteData);
    
    // Marcar la venta como pagada
    consultar(
        ['idVenta' => $idVenta],
        "UPDATE ventas SET idEstadoVenta = 2, metodoPago = 'mercadopago' WHERE idVenta = :idVenta"
    );
    
    // Actualizar webhook como procesado
    consultar(
        ['payment_id' => $paymentId, 'idVenta' => $idVenta, 'idComprobante' => $idComprobante],
        "UPDATE mercadopago_webhooks SET procesado = 1, status = 'approved', idVenta = :idVenta, idComprobante = :idComprobante WHERE payment_id = :payment_id"
    );
    
    file_put_contents($logFile, "SUCCESS: Comprobante creado. ID: $idComprobante para venta: $idVenta\n", FILE_APPEND);
    
    // TODO: Enviar email al cliente confirmando pago
    // TODO: Si está configurado, emitir factura AFIP automáticamente
    
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'idComprobante' => $idComprobante,
        'idVenta' => $idVenta
    ]);
    
} catch (MPApiException $e) {
    file_put_contents($logFile, "ERROR MP API: " . $e->getMessage() . "\n", FILE_APPEND);
    http_response_code(500);
    echo json_encode(['error' => 'MP API error']);
} catch (Throwable $e) {
    file_put_contents($logFile, "ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
