# 🎯 Flujo de Integración AFIP + MercadoPago

## 📊 Arquitectura General

```
┌─────────────────────────────────────────────────────────────────┐
│                    FRONTEND (Tienda Web)                        │
│  - producto.php, carrito.php, checkout.php                      │
└────────────┬────────────────────────────────────────────────────┘
             │
             ▼
┌─────────────────────────────────────────────────────────────────┐
│              BACKEND (Sistema someliermeats)                     │
│                                                                  │
│  ┌───────────────────┐           ┌──────────────────┐          │
│  │  MercadoPago SDK  │           │  AFIP Integration│          │
│  │  ▪ Preferences    │           │  ▪ Facturas A/B/C│          │
│  │  ▪ Payments       │           │  ▪ Notas Crédito │          │
│  │  ▪ Webhooks       │           │  ▪ QR AFIP       │          │
│  └───────┬───────────┘           └────────┬─────────┘          │
│          │                                │                     │
│          │                                │                     │
└──────────┼────────────────────────────────┼─────────────────────┘
           │                                │
           ▼                                ▼
┌──────────────────┐              ┌──────────────────┐
│   MercadoPago    │              │   AFIP/ARCA      │
│   API            │              │   Web Services   │
└──────────────────┘              └──────────────────┘
```

---

## 🔄 Flujo de Compra Completo

### 1️⃣ Cliente Agrega Productos al Carrito
```
FRONTEND (tienda.php, producto.php)
  ↓
  Agregar al carrito (SESSION)
  ↓
  Ver carrito (carrito.php)
```

### 2️⃣ Cliente Procede al Checkout
```
FRONTEND (checkout.php)
  ↓
  Ingresar datos de envío
  ↓
  Seleccionar método de pago
```

### 3️⃣ Se Crea la Venta en BD
```php
// En checkout.php o procesar_venta.php
$idVenta = crearVenta([
    'idUsuario' => $_SESSION['idUsuario'],
    'total' => $total,
    'estado' => 'pendiente_pago'
]);

foreach ($carrito as $item) {
    insertarDetalleVenta([
        'idVenta' => $idVenta,
        'idProducto' => $item['idProducto'],
        'cantidad' => $item['cantidad'],
        'precio' => $item['precio']
    ]);
}
```

### 4️⃣ Se Genera Preferencia de MercadoPago
```php
// Incluir SDK
require_once __DIR__ . '/sistema/mercadopago/vendor/autoload.php';

use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Preference\PreferenceClient;

// Configurar
MercadoPagoConfig::setAccessToken($config['accessTokenMP']);
$client = new PreferenceClient();

// Crear preferencia
$preference = $client->create([
    "items" => $items,
    "back_urls" => [
        "success" => "https://premiumsommeliermeats.com.ar/pago_exitoso.php?venta={$idVenta}",
        "failure" => "https://premiumsommeliermeats.com.ar/pago_error.php?venta={$idVenta}",
        "pending" => "https://premiumsommeliermeats.com.ar/pago_pendiente.php?venta={$idVenta}"
    ],
    "external_reference" => strval($idVenta),
    "notification_url" => "https://premiumsommeliermeats.com.ar/webhook_mp.php"
]);

// Redirigir al checkout de MercadoPago
header("Location: " . $preference->init_point);
```

### 5️⃣ Cliente Paga en MercadoPago
```
Cliente → MercadoPago Checkout
  ↓
  Ingresa tarjeta / selecciona método
  ↓
  Procesa pago
  ↓
  Pago Aprobado ✓
```

### 6️⃣ MercadoPago Envía Notificación (Webhook)
```php
// webhook_mp.php
$data = json_decode(file_get_contents('php://input'), true);

if ($data['type'] === 'payment') {
    $paymentId = $data['data']['id'];
    
    $client = new PaymentClient();
    $payment = $client->get($paymentId);
    
    if ($payment->status === 'approved') {
        $idVenta = $payment->external_reference;
        
        // ✅ Pago aprobado
        actualizarEstadoVenta($idVenta, 'aprobado', $paymentId);
        
        // 🧾 Emitir factura AFIP
        $facturaResult = emitirFacturaAfip($idVenta);
        
        if ($facturaResult['success']) {
            // 📧 Enviar email con factura
            enviarEmailConFactura($idVenta);
        }
    }
}
```

### 7️⃣ Se Emite Factura AFIP
```php
// Determinar tipo de cliente
if ($usuario['cuit']) {
    // Responsable Inscripto → Factura A
    $resultado = emitirFacturaA(
        idVenta: $idVenta,
        cuitReceptor: $usuario['cuit'],
        concepto: 1,
        importeNeto: $subtotal,
        importeIVA: $iva,
        importeTotal: $total
    );
} else {
    // Consumidor Final → Factura B
    $resultado = emitirFacturaB(
        idVenta: $idVenta,
        tipoDoc: 96, // DNI
        nroDoc: $usuario['dni'],
        concepto: 1,
        importeTotal: $total,
        importeIVA: $iva
    );
}

// Guardar datos de factura
if ($resultado['success']) {
    update('ventas', [
        'idVenta' => $idVenta,
        'cae' => $resultado['CAE'],
        'cae_vencimiento' => $resultado['CAEFchVto'],
        'nro_factura' => $resultado['CbteDesde'],
        'tipo_comprobante' => $resultado['tipoComprobante'],
        'facturado' => 1
    ]);
}
```

### 8️⃣ Cliente Recibe Confirmación
```
Cliente es redirigido a pago_exitoso.php
  ↓
  Muestra:
  - ✓ Pago aprobado
  - 📄 Número de pedido
  - 🧾 CAE de factura
  - 📦 Estado del envío
  - 📧 "Te enviamos un email con la factura"
```

---

## 📁 Archivos Principales

### Frontend (Cliente)
```
tienda.php          → Listado de productos
producto.php        → Detalle de producto
carrito.php         → Carrito de compras
checkout.php        → Formulario de checkout
pago_exitoso.php    → Confirmación de pago exitoso
pago_error.php      → Error en pago
pago_pendiente.php  → Pago pendiente
mis_pedidos.php     → Historial de pedidos
```

### Backend (Sistema)
```
sistema/
  ├── mercadopago/
  │   └── vendor/         → SDK MercadoPago
  ├── afip/
  │   ├── afip_ws.php                    → Web Service AFIP
  │   ├── afip_config_prod.php           → Configuración AFIP
  │   ├── consultar_facturas_afip.php    → Consultar facturas
  │   ├── importar_factura_afip.php      → Importar facturas
  │   ├── keys_prod/                     → Certificados producción
  │   └── wsdl/                          → WSDL files
  ├── facturas_arca.php   → Funciones emisión facturas
  ├── includes.php        → Funciones generales
  └── config.php          → Configuración
```

### Webhooks y Callbacks
```
webhook_mp.php          → Recibe notificaciones de MercadoPago
procesar_venta.php      → Procesa la venta y crea preferencia MP
enviar_email_factura.php → Envía factura por email al cliente
```

---

## 🔑 Variables de Configuración (Tabla `config`)

```sql
┌─────────────────────┬──────────────────────────────────────────┐
│ Campo               │ Descripción                              │
├─────────────────────┼──────────────────────────────────────────┤
│ afip_cuit           │ CUIT del emisor (Premium Sommelier)     │
│ afip_production     │ 1=Producción, 0=Homologación            │
│ afip_pto_vta        │ Punto de venta AFIP (ej: 1, 10)         │
│ accessTokenMP       │ Access Token MercadoPago PRODUCCIÓN     │
│ accessTokenMPTest   │ Access Token MercadoPago TESTING        │
│ productionModeMP    │ 1=Producción MP, 0=Testing MP           │
└─────────────────────┴──────────────────────────────────────────┘
```

---

## 🎬 Casos de Uso

### Caso 1: Venta Normal a Consumidor Final
```
1. Cliente compra productos por $5,000
2. Se crea venta en BD (estado: pendiente_pago)
3. Cliente paga con tarjeta en MercadoPago
4. Webhook recibe notificación de pago aprobado
5. Se emite Factura B por $5,000
6. Se obtiene CAE de AFIP
7. Se envía email con factura al cliente
8. Cliente descarga PDF con QR AFIP
```

### Caso 2: Venta a Empresa (Responsable Inscripto)
```
1. Empresa compra por $10,000 + IVA
2. Cliente ingresa CUIT en registro
3. Se crea venta en BD
4. Cliente paga con MercadoPago
5. Se emite Factura A (discrimina IVA)
   - Neto: $10,000
   - IVA: $2,100
   - Total: $12,100
6. Se obtiene CAE de AFIP
7. Email con factura A al cliente
```

### Caso 3: Devolución / Nota de Crédito
```
1. Cliente solicita devolución
2. Admin aprueba devolución
3. Se ejecuta emitirNotaCreditoB()
4. AFIP genera CAE de NC
5. MercadoPago procesa reembolso
6. Cliente recibe NC por email
```

---

## 📊 Estados de Venta

```
┌──────────────────┐
│ pendiente_pago   │ → Venta creada, esperando pago MP
└────────┬─────────┘
         │
         ▼
┌──────────────────┐
│ pago_aprobado    │ → Pago confirmado por MercadoPago
└────────┬─────────┘
         │
         ▼
┌──────────────────┐
│ facturado        │ → Factura emitida en AFIP con CAE
└────────┬─────────┘
         │
         ▼
┌──────────────────┐
│ enviado          │ → Pedido despachado
└────────┬─────────┘
         │
         ▼
┌──────────────────┐
│ entregado        │ → Pedido recibido por cliente
└──────────────────┘

    (Alternativas)
         │
         ├──→ ┌──────────────┐
         │    │ pago_error   │ → Error en pago MP
         │    └──────────────┘
         │
         └──→ ┌──────────────┐
              │ devuelto     │ → NC emitida
              └──────────────┘
```

---

## 🆘 Troubleshooting Visual

```
❌ Pago NO aprobado
   ├─ Verificar webhook_mp.php recibe notificaciones
   ├─ Revisar logs de MercadoPago
   └─ Verificar URL de notificación configurada

❌ Factura NO se emite
   ├─ Verificar certificados AFIP (keys_prod/)
   ├─ Revisar sistema/afip/import_debug.log
   ├─ Verificar CUIT y punto de venta en config
   └─ Probar en homologación primero

❌ Cliente NO recibe email
   ├─ Verificar función enviarEmail()
   ├─ Revisar logs de servidor SMTP
   └─ Verificar email del cliente en BD

❌ Error "CUIT inválido"
   ├─ Verificar formato: 11 dígitos sin guiones
   ├─ Confirmar que coincide con certificado
   └─ Verificar en tabla config

❌ Error "Invalid access token"
   ├─ Verificar que estás usando el token correcto
   ├─ Confirmar productionModeMP = 1 si usas token real
   └─ Regenerar token en panel de MercadoPago
```

---

## 📈 Métricas a Monitorear

```
Diariamente:
  - Ventas con pago aprobado vs facturas emitidas
  - Tasa de error en emisión de facturas
  - Tiempo promedio de facturación

Semanalmente:
  - Tipos de facturas emitidas (A vs B vs C)
  - Notas de crédito emitidas
  - Revisión de logs de errores

Mensualmente:
  - Verificación en AFIP de facturas emitidas
  - Auditoría de pagos MP vs facturas
  - Reporte de devoluciones
```

---

**💡 Tip:** Mantén este diagrama a mano durante la implementación para entender el flujo completo.
