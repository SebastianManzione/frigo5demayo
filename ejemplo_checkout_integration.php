<?php
/**
 * Ejemplo de integración AFIP + MercadoPago en checkout
 * Archivo: ejemplo_checkout_integration.php
 * 
 * Este archivo muestra cómo integrar la emisión de facturas AFIP
 * y el procesamiento de pagos con MercadoPago en el flujo de checkout.
 * 
 * IMPORTANTE: Este es un archivo de EJEMPLO, adaptar según tu flujo real.
 */

// 1. Incluir autoload de MercadoPago
require_once __DIR__ . '/sistema/mercadopago/vendor/autoload.php';

use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Exceptions\MPApiException;

// 2. Incluir archivos del sistema
include('sistema/includes.php');
require_once __DIR__ . '/sistema/facturas_arca.php';

// 3. Configurar MercadoPago según modo (testing/producción)
if($config['productionModeMP']) {
    MercadoPagoConfig::setAccessToken($config['accessTokenMP']);  
} else {
    MercadoPagoConfig::setAccessToken($config['accessTokenMPTest']); 
}

$mpClient = new PreferenceClient();

// ========================================
// EJEMPLO 1: Procesar venta y crear preferencia MP
// ========================================

function procesarVentaConMP($idVenta) {
    global $mpClient, $config;
    
    // Obtener datos de la venta
    $venta = get('ventas', $idVenta, 'idVenta')[0];
    $detalleVenta = get('venta_detalle', $idVenta, 'idVenta');
    $usuario = getUsuario($venta['idUsuario'])[0];
    
    // Preparar items para MercadoPago
    $items = [];
    foreach ($detalleVenta as $item) {
        $producto = get('productos', $item['idProducto'], 'idProducto')[0];
        $items[] = [
            "title" => $producto['nombre'],
            "quantity" => (int)$item['cantidad'],
            "unit_price" => (float)$item['precio'],
            "currency_id" => "ARS"
        ];
    }
    
    try {
        // Crear preferencia de pago
        $preference = $mpClient->create([
            "items" => $items,
            "payer" => [
                "name" => $usuario['nombre'],
                "email" => $usuario['email']
            ],
            "back_urls" => [
                "success" => "https://premiumsommeliermeats.com.ar/pago_exitoso.php?venta=" . $idVenta,
                "failure" => "https://premiumsommeliermeats.com.ar/pago_error.php?venta=" . $idVenta,
                "pending" => "https://premiumsommeliermeats.com.ar/pago_pendiente.php?venta=" . $idVenta
            ],
            "auto_return" => "approved",
            "external_reference" => strval($idVenta),
            "notification_url" => "https://premiumsommeliermeats.com.ar/webhook_mp.php"
        ]);
        
        return [
            'success' => true,
            'init_point' => $preference->init_point,
            'preference_id' => $preference->id
        ];
        
    } catch (MPApiException $e) {
        return [
            'success' => false,
            'error' => $e->getMessage()
        ];
    }
}

// ========================================
// EJEMPLO 2: Emitir factura AFIP después de pago aprobado
// ========================================

function emitirFacturaAfipDespuesDePago($idVenta, $tipoPago = 'MercadoPago') {
    
    // Obtener datos de la venta
    $venta = get('ventas', $idVenta, 'idVenta')[0];
    $detalleVenta = get('venta_detalle', $idVenta, 'idVenta');
    $usuario = getUsuario($venta['idUsuario'])[0];
    
    // Calcular totales
    $subtotal = 0;
    foreach ($detalleVenta as $item) {
        $subtotal += $item['precio'] * $item['cantidad'];
    }
    
    // IVA 21%
    $importeIVA = $subtotal * 0.21;
    $total = $subtotal + $importeIVA;
    
    // Determinar tipo de documento y número
    $tipoDoc = 96; // 96 = DNI (default)
    $nroDoc = $usuario['dni'] ?? '0';
    
    // Si tiene CUIT, es responsable inscripto (Factura A)
    if (!empty($usuario['cuit'])) {
        $tipoDoc = 80; // 80 = CUIT
        $nroDoc = $usuario['cuit'];
        
        // Emitir Factura A
        $resultado = emitirFacturaA(
            idVenta: $idVenta,
            cuitReceptor: $nroDoc,
            concepto: 1, // 1 = Productos
            importeNeto: $subtotal,
            importeIVA: $importeIVA,
            importeTotal: $total
        );
        
    } else {
        // Consumidor Final - Emitir Factura B
        $resultado = emitirFacturaB(
            idVenta: $idVenta,
            tipoDoc: $tipoDoc,
            nroDoc: $nroDoc,
            concepto: 1, // 1 = Productos
            importeTotal: $total,
            importeIVA: $importeIVA
        );
    }
    
    if ($resultado['success']) {
        // Actualizar venta con datos de factura
        $updateData = [
            'idVenta' => $idVenta,
            'cae' => $resultado['CAE'],
            'cae_vencimiento' => $resultado['CAEFchVto'],
            'nro_factura' => $resultado['CbteDesde'],
            'tipo_comprobante' => $resultado['tipoComprobante'],
            'facturado' => 1
        ];
        
        // Guardar en BD (ajustar según tu estructura)
        update('ventas', $updateData);
        
        return $resultado;
    } else {
        return $resultado;
    }
}

// ========================================
// EJEMPLO 3: Webhook de MercadoPago (archivo separado: webhook_mp.php)
// ========================================

/*
<?php
// webhook_mp.php
require_once __DIR__ . '/sistema/mercadopago/vendor/autoload.php';
require_once __DIR__ . '/sistema/includes.php';
require_once __DIR__ . '/sistema/facturas_arca.php';

use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Payment\PaymentClient;

// Configurar SDK
if($config['productionModeMP']) {
    MercadoPagoConfig::setAccessToken($config['accessTokenMP']);  
} else {
    MercadoPagoConfig::setAccessToken($config['accessTokenMPTest']); 
}

// Obtener datos del webhook
$data = json_decode(file_get_contents('php://input'), true);

// Log para debugging
file_put_contents(__DIR__ . '/logs/webhook_mp.log', date('Y-m-d H:i:s') . ' - ' . json_encode($data) . "\n", FILE_APPEND);

if ($data['type'] === 'payment') {
    $paymentId = $data['data']['id'];
    
    $client = new PaymentClient();
    $payment = $client->get($paymentId);
    
    if ($payment->status === 'approved') {
        $idVenta = $payment->external_reference;
        
        // Actualizar estado de venta
        update('ventas', [
            'idVenta' => $idVenta,
            'estado_pago' => 'aprobado',
            'mp_payment_id' => $paymentId,
            'mp_status' => $payment->status
        ]);
        
        // Emitir factura AFIP
        $facturaResult = emitirFacturaAfipDespuesDePago($idVenta);
        
        if ($facturaResult['success']) {
            // Enviar email con factura al cliente
            // enviarEmailConFactura($idVenta);
        }
    }
}

http_response_code(200);
echo json_encode(['status' => 'ok']);
*/

// ========================================
// EJEMPLO 4: Página de pago exitoso (pago_exitoso.php)
// ========================================

/*
<?php
include('sistema/includes.php');

$idVenta = $_GET['venta'] ?? null;
$paymentId = $_GET['payment_id'] ?? null;

if ($idVenta && $paymentId) {
    // Obtener info de la venta
    $venta = get('ventas', $idVenta, 'idVenta')[0];
    
    ?>
    <div class="container py-5">
        <div class="alert alert-success">
            <h2>¡Pago Exitoso!</h2>
            <p>Tu pedido #<?= $venta['codVenta'] ?> ha sido procesado correctamente.</p>
            <p>ID de pago: <?= $paymentId ?></p>
            
            <?php if ($venta['facturado']): ?>
                <p>Se ha emitido la factura electrónica:</p>
                <p><strong>CAE:</strong> <?= $venta['cae'] ?></p>
                <p><strong>Nro. Factura:</strong> <?= $venta['nro_factura'] ?></p>
            <?php endif; ?>
            
            <a href="mis_pedidos.php" class="btn btn-primary">Ver mis pedidos</a>
        </div>
    </div>
    <?php
}
?>
*/

// ========================================
// EJEMPLO 5: Botón de pago MercadoPago en checkout
// ========================================

/*
<!-- En tu checkout.php -->
<?php
$idVenta = 123; // ID de la venta recién creada
$mpData = procesarVentaConMP($idVenta);

if ($mpData['success']):
?>
    <a href="<?= $mpData['init_point'] ?>" class="btn btn-primary btn-lg">
        <img src="https://http2.mlstatic.com/frontend-assets/ui-navigation/5.21.0/mercadopago/logo__large.png" 
             height="30" alt="MercadoPago">
        Pagar con MercadoPago
    </a>
    
    <!-- O usar el Checkout Pro con botón embebido -->
    <script src="https://sdk.mercadopago.com/js/v2"></script>
    <script>
        const mp = new MercadoPago('TU_PUBLIC_KEY', {
            locale: 'es-AR'
        });
        
        mp.checkout({
            preference: {
                id: '<?= $mpData['preference_id'] ?>'
            },
            render: {
                container: '.mp-button-container',
                label: 'Pagar con MercadoPago'
            }
        });
    </script>
    <div class="mp-button-container"></div>
<?php
endif;
?>
*/

// ========================================
// EJEMPLO 6: Emitir Nota de Crédito
// ========================================

function emitirNotaCredito($idVentaOriginal, $motivo = 'Devolución') {
    
    // Obtener factura original
    $ventaOriginal = get('ventas', $idVentaOriginal, 'idVenta')[0];
    
    if (!$ventaOriginal['facturado']) {
        return ['success' => false, 'error' => 'La venta no tiene factura emitida'];
    }
    
    // Emitir NC del mismo tipo que la factura original
    $tipoFacturaOriginal = $ventaOriginal['tipo_comprobante'];
    
    if ($tipoFacturaOriginal == 1) {
        // NC A
        $resultado = emitirNotaCreditoA(
            idVenta: $idVentaOriginal,
            cbteTipo: $tipoFacturaOriginal,
            cbteNro: $ventaOriginal['nro_factura'],
            importeNeto: $ventaOriginal['subtotal'],
            importeIVA: $ventaOriginal['iva'],
            importeTotal: $ventaOriginal['total']
        );
    } elseif ($tipoFacturaOriginal == 6) {
        // NC B
        $resultado = emitirNotaCreditoB(
            idVenta: $idVentaOriginal,
            cbteTipo: $tipoFacturaOriginal,
            cbteNro: $ventaOriginal['nro_factura'],
            importeTotal: $ventaOriginal['total'],
            importeIVA: $ventaOriginal['iva']
        );
    }
    
    return $resultado;
}

?>
