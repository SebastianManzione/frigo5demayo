# 🔄 FLUJO COMPLETO - Sistema de Comprobantes con AFIP y MercadoPago

## Diagrama de Flujos

```
┌─────────────────────────────────────────────────────────────────────────┐
│                     SISTEMA DE COMPROBANTES UNIFICADO                   │
│                  (Transferencia, MercadoPago, Efectivo)                 │
└─────────────────────────────────────────────────────────────────────────┘

┌──────────────────────┐
│  FLUJO 1: MERCADOPAGO│
│   (100% Automático)  │
└──────────────────────┘

Cliente realiza pedido
        ↓
Selecciona MercadoPago
        ↓
Sistema crea preferencia MP
external_reference = codVenta
        ↓
Cliente paga en MercadoPago
        ↓
╔════════════════════════════════════════╗
║    WEBHOOK (webhook_comprobantes.php)  ║
╚════════════════════════════════════════╝
        ↓
Recibe notificación de MP
payment.updated / payment.created
        ↓
Guarda en mercadopago_webhooks
        ↓
Busca venta por external_reference
        ↓
┌─────────────────────────────────────┐
│ Crea comprobante automáticamente:   │
│ - idOrigenComprobante = 2 (MP)      │
│ - estado = 'aprobado'               │
│ - referenciaPago = payment_id       │
│ - monto = transaction_amount        │
│ - datosMercadoPago = JSON completo  │
└─────────────────────────────────────┘
        ↓
Marca venta como pagada
idEstadoVenta = 2
        ↓
✅ FIN - Cliente ve pago en pedido.php


┌──────────────────────────────────┐
│  FLUJO 2: TRANSFERENCIA BANCARIA │
│       (Manual)                   │
└──────────────────────────────────┘

Cliente realiza pedido
        ↓
Selecciona Transferencia
        ↓
Cliente hace transferencia bancaria
        ↓
Cliente accede a:
subir_comprobante.php?codigo=XXXX
        ↓
Sube imagen/PDF del comprobante
        ↓
┌─────────────────────────────────────┐
│ Sistema guarda comprobante:         │
│ - idOrigenComprobante = 0 (Transf.) │
│ - estado = 'pendiente'              │
│ - archivo = imagen/PDF              │
│ - monto = total de venta            │
└─────────────────────────────────────┘
        ↓
Operador ve en:
sistema/comprobantes.php
Pestaña "Pendientes"
        ↓
┌────────────┐         ┌──────────────┐
│  ¿Aprobar? │────NO───│  Rechazar    │
└────────────┘         └──────────────┘
     │ SÍ                      │
     ↓                         ↓
Marca estado =          Marca estado =
'aprobado'              'rechazado'
     │                         │
     ↓                         ↓
Marca venta pagada      Cliente puede subir
idEstadoVenta = 2       nuevo comprobante
     │
     ↓
✅ FIN - Cliente ve pago en pedido.php


┌──────────────────────────────────┐
│  FLUJO 3: EMISIÓN FACTURA AFIP   │
│  (Opcional - Desde comprobante)  │
└──────────────────────────────────┘

Operador entra a:
sistema/comprobantes.php
Pestaña "Aprobados"
        ↓
Ve comprobantes SIN factura AFIP
        ↓
Click: "Emitir Factura AFIP"
        ↓
╔════════════════════════════════════════════╗
║  comprobantes_afip_integration.php         ║
║  emitirFacturaDesdeComprobante()           ║
╚════════════════════════════════════════════╝
        ↓
Lee datos de venta y cliente
        ↓
┌─────────────────────────────────────┐
│ Detecta tipo de factura:            │
│ - Responsable Inscripto → FC A (1)  │
│ - Consumidor Final → FC C (11)      │
│ - Monotributista → FC B (6)         │
└─────────────────────────────────────┘
        ↓
Consulta último nro comprobante
en AFIP (WSFE)
        ↓
┌─────────────────────────────────────┐
│ Autoriza comprobante en AFIP:       │
│ - Tipo comprobante                  │
│ - Punto de venta                    │
│ - Número siguiente                  │
│ - Datos del cliente                 │
│ - Importes (neto + IVA)             │
└─────────────────────────────────────┘
        ↓
AFIP retorna CAE
        ↓
┌─────────────────────────────────────┐
│ Guarda en facturas_arca:            │
│ - idVenta                           │
│ - idTipoFactura (1/6/11)            │
│ - cae (de AFIP)                     │
│ - caeFchVto                         │
│ - tipoDoc, nroDoc                   │
│ - importeTotal, importeNeto, IVA    │
└─────────────────────────────────────┘
        ↓
Actualiza comprobantes_pago:
idFacturaArca = [id creado]
        ↓
✅ FIN - Factura visible en comprobantes
         y en pedido.php (historial)


┌──────────────────────────────────┐
│  VISTA DEL CLIENTE (pedido.php)  │
└──────────────────────────────────┘

Cliente accede a:
pedido.php?codigo=XXXX
        ↓
┌─────────────────────────────────────────────┐
│        HISTORIAL DE PAGOS                   │
│─────────────────────────────────────────────│
│ 🟢 APROBADO | MercadoPago | $5,000.00      │
│    Ref: 1234567890                          │
│    Fecha: 24/11/2025 14:30                  │
│    ✅ Factura AFIP: CAE 74123456789012      │
│─────────────────────────────────────────────│
│ 🟡 PENDIENTE | Transferencia | $2,500.00   │
│    Subido: 24/11/2025 10:15                 │
│    [Ver comprobante]                        │
└─────────────────────────────────────────────┘
```

---

## 🗄️ Estructura de Datos

```
config
├── afip_cuit (CUIT del emisor)
├── afip_production (0=Testing, 1=Producción)
├── afip_pto_vta (Punto de venta AFIP)
├── accessTokenMP (Token MP Producción)
├── accessTokenMPTest (Token MP Testing)
└── productionModeMP (0=Testing, 1=Producción)

comprobantes_pago
├── idComprobante (PK)
├── idVenta (FK a ventas)
├── idOrigenComprobante (0=Transf, 1=Efectivo, 2=MP)
├── archivo (ruta del comprobante subido)
├── referenciaPago (payment_id de MP, nro transferencia, etc)
├── monto (importe del pago)
├── datosMercadoPago (JSON con datos completos de MP)
├── fechaSubida
├── estado (pendiente/aprobado/rechazado)
├── idUsuarioAprobador (FK a usuario)
├── fechaAprobacion
├── observaciones
└── idFacturaArca (FK a facturas_arca - si se emitió)

facturas_arca
├── idFacturaArca (PK)
├── idVenta (FK a ventas)
├── idComprobante (Nro interno antes de AFIP)
├── idComprobanteAfip (Nro asignado por AFIP)
├── idTipoFactura (1=FA, 6=FB, 11=FC, 3=NCA, 8=NCB, 13=NCC)
├── ptoVenta (Punto de venta AFIP)
├── cae (CAE de AFIP)
├── caeFchVto (Vencimiento CAE)
├── tipoDoc (80=CUIT, 96=DNI, 99=CF)
├── nroDoc (Documento del cliente)
├── importeTotal
├── importeNeto
├── importeIVA
├── fechaEmision
├── concepto (1=Productos, 2=Servicios, 3=Mixto)
├── idFacturaReferencia (Para NC: ID factura original)
└── observaciones

mercadopago_webhooks (LOG)
├── idWebhook (PK)
├── action (payment.created, payment.updated)
├── payment_id (ID del pago en MP)
├── data (JSON completo del webhook)
├── status (approved, pending, rejected)
├── fechaRecepcion
├── procesado (0=pendiente, 1=procesado)
├── idVenta (Venta asociada)
└── idComprobante (Comprobante creado)

origenes_comprobantes
├── idOrigenComprobante (PK)
└── nombre
    ├── 0: Transferencia Bancaria
    ├── 1: Efectivo
    └── 2: MercadoPago
```

---

## 🔐 Seguridad y Validaciones

### Webhook MercadoPago
✅ Verifica payment_id único
✅ Solo procesa status='approved'
✅ Valida external_reference con venta
✅ Previene duplicados
✅ Log completo en webhook_log.txt

### Comprobantes de Transferencia
✅ Validación de archivos (JPG, PNG, PDF)
✅ Tamaño máximo 5MB
✅ Solo cliente puede subir su propio comprobante
✅ Previene duplicados (1 pendiente por venta)

### Facturas AFIP
✅ Verifica CAE único
✅ Valida datos contra AFIP
✅ Guarda observaciones en caso de error
✅ Previene emisión duplicada

---

## 📊 Reportes y Consultas

### Para Operadores

```sql
-- Ver pagos pendientes de aprobación
SELECT * FROM comprobantes_pago WHERE estado = 'pendiente';

-- Ver pagos aprobados sin factura AFIP
SELECT c.*, v.codVenta 
FROM comprobantes_pago c
INNER JOIN ventas v ON v.idVenta = c.idVenta
WHERE c.estado = 'aprobado' AND c.idFacturaArca IS NULL;

-- Ver facturas emitidas hoy
SELECT * FROM facturas_arca 
WHERE DATE(fechaEmision) = CURDATE();

-- Ver log de webhooks de MP no procesados
SELECT * FROM mercadopago_webhooks 
WHERE procesado = 0;
```

### Para Clientes

```sql
-- Ver historial de pagos de una venta
SELECT c.*, o.nombre as origen, fa.cae, fa.caeFchVto
FROM comprobantes_pago c
LEFT JOIN origenes_comprobantes o ON o.idOrigenComprobante = c.idOrigenComprobante
LEFT JOIN facturas_arca fa ON fa.idFacturaArca = c.idFacturaArca
WHERE c.idVenta = ?
ORDER BY c.fechaSubida DESC;
```

---

## 🆘 Troubleshooting Común

### Pago de MP no se registra automáticamente
1. Ver log: `sistema/mercadopago/webhook_log.txt`
2. Verificar tabla `mercadopago_webhooks` - debe tener registro
3. Verificar que `external_reference` coincida con `codVenta`

### Factura AFIP da error
1. Verificar certificados en `sistema/afip/keys_prod/` (o `keys/` si testing)
2. Verificar CUIT configurado en `config.afip_cuit`
3. Ver observaciones en `facturas_arca`

### Cliente no ve comprobante
1. Verificar que venta tenga comprobante: `SELECT * FROM comprobantes_pago WHERE idVenta = ?`
2. Verificar query en `pedido.php` incluya JOIN con `comprobantes_pago`

---

**Ver documentación completa:** `GUIA_INTEGRACION_AFIP_MP_COMPROBANTES.md`
