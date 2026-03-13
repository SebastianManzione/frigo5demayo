# Integración AFIP/ARCA y MercadoPago con Sistema de Comprobantes
## Premium Sommelier Meats - 24/11/2025

---

## 📋 Resumen de la Integración

Se ha integrado completamente el sistema de comprobantes de pago con:
- **AFIP/ARCA**: Emisión automática de facturas electrónicas
- **MercadoPago**: Registro automático de pagos mediante webhook
- **Sistema unificado**: Todos los pagos (Transferencia, MercadoPago, Efectivo) en una sola tabla

---

## 🗂️ Archivos Creados/Modificados

### Nuevos Archivos

1. **`migracion_afip_mp_comprobantes.sql`**
   - Migración completa de base de datos
   - Agrega columnas de configuración AFIP/MP a `config`
   - Crea tabla `facturas_arca` para facturas AFIP
   - Crea tabla `mercadopago_webhooks` para log de notificaciones
   - Agrega columnas a `comprobantes_pago` para integración

2. **`sistema/mercadopago/webhook_comprobantes.php`**
   - Webhook público para recibir notificaciones de MercadoPago
   - Registra automáticamente pagos aprobados en `comprobantes_pago`
   - Marca ventas como pagadas automáticamente
   - Log completo en `webhook_log.txt`

3. **`sistema/comprobantes_afip_integration.php`**
   - Funciones para emitir facturas AFIP desde comprobantes
   - `emitirFacturaDesdeComprobante($idComprobante)` - Emite factura AFIP
   - `emitirNotaCreditoFactura($idFacturaArca)` - Emite NC
   - Detección automática de tipo de factura (A/B/C) según cliente

### Archivos Modificados

4. **`sistema/comprobantes.php`**
   - Integración con AFIP: botón "Emitir Factura AFIP" en aprobados
   - Muestra CAE de facturas emitidas
   - Columna "Factura AFIP" en pestaña Aprobados
   - Soporte para pagos MercadoPago sin archivo físico

---

## 🗄️ Estructura de Base de Datos

### Tabla `config` - Nuevas Columnas

```sql
afip_cuit VARCHAR(11)              -- CUIT del emisor
afip_production TINYINT(1)         -- 1=Producción, 0=Testing
afip_pto_vta INT(4)                -- Punto de venta AFIP
accessTokenMP TEXT                 -- Access Token MP Producción
accessTokenMPTest TEXT             -- Access Token MP Testing
productionModeMP TINYINT(1)        -- 1=Producción MP, 0=Testing
```

### Tabla `comprobantes_pago` - Nuevas Columnas

```sql
idFacturaArca INT(11)              -- FK a facturas_arca
datosMercadoPago TEXT              -- JSON con datos de MP
```

### Tabla `facturas_arca` (Nueva)

```sql
idFacturaArca INT(11) PK
idVenta INT(11)                    -- FK a ventas
idComprobante INT(11)              -- Nro interno
idComprobanteAfip INT(11)          -- Nro asignado por AFIP
idTipoFactura INT(2)               -- 1=FA, 6=FB, 11=FC, 3=NCA, 8=NCB, 13=NCC
ptoVenta INT(4)                    -- Punto de venta
cae VARCHAR(20)                    -- CAE de AFIP
caeFchVto DATE                     -- Vencimiento CAE
tipoDoc INT(3)                     -- 80=CUIT, 96=DNI
nroDoc BIGINT(11)                  -- Documento del cliente
importeTotal DECIMAL(10,2)
importeNeto DECIMAL(10,2)
importeIVA DECIMAL(10,2)
fechaEmision DATETIME
concepto INT(1)                    -- 1=Productos
idFacturaReferencia INT(11)        -- Para NC
observaciones TEXT
```

### Tabla `mercadopago_webhooks` (Nueva)

```sql
idWebhook INT(11) PK
action VARCHAR(100)                -- payment.created, payment.updated
payment_id BIGINT(20)              -- ID del pago en MP
data TEXT                          -- JSON completo
status VARCHAR(50)                 -- approved, pending, rejected
fechaRecepcion DATETIME
procesado TINYINT(1)               -- 0=pendiente, 1=procesado
idVenta INT(11)                    -- Venta asociada
idComprobante INT(11)              -- Comprobante creado
```

### Tabla `origenes_comprobantes`

```sql
0 = Transferencia Bancaria
1 = Efectivo
2 = MercadoPago
```

---

## 🚀 Pasos de Implementación

### 1. Ejecutar Migración de Base de Datos

**En LOCAL (desarrollo):**

```sql
-- Ejecutar migracion_afip_mp_comprobantes.sql
SOURCE migracion_afip_mp_comprobantes.sql;

-- Configurar valores de testing
UPDATE config SET 
  afip_cuit = '20333982987',           -- CUIT de testing (reemplazar)
  afip_production = 0,                 -- Testing
  afip_pto_vta = 10,                   -- Punto de venta testing
  accessTokenMPTest = 'TEST-XXXXXX',   -- Access Token MP Testing
  productionModeMP = 0                 -- Modo testing
WHERE idConfig = 1;
```

**En PRODUCCIÓN:**

```bash
# Conectar por SSH
ssh -p 65002 u985794923@145.79.216.156

# Entrar a MySQL
mysql -u u985794923_root -p u985794923_someliermeats

# Ejecutar migración
SOURCE migracion_afip_mp_comprobantes.sql;

# Configurar valores reales (COMPLETAR CON DATOS REALES)
UPDATE config SET 
  afip_cuit = '30XXXXXXXXX',           -- CUIT de Premium Sommelier Meats
  afip_production = 1,                 -- Producción
  afip_pto_vta = 1,                    -- Punto de venta asignado por AFIP
  accessTokenMP = 'APP_USR-XXXXXX',    -- Access Token MP Producción
  productionModeMP = 1                 -- Modo producción
WHERE idConfig = 1;
```

---

### 2. Configurar Certificados AFIP

#### Testing (Homologación)

Los certificados de testing ya están en `sistema/afip/keys/`

#### Producción

**Generar certificados nuevos para Premium Sommelier Meats:**

```bash
# 1. Generar clave privada
cd sistema/afip/keys_prod/
openssl genrsa -out MiClavePrivada.key 2048

# 2. Generar CSR
openssl req -new -key MiClavePrivada.key \
  -subj "/C=AR/O=Premium Sommelier Meats/CN=PremiumSommelierMeats/serialNumber=CUIT 30XXXXXXXXX" \
  -out solicitud.csr

# 3. Subir solicitud.csr a AFIP
# URL: https://www.afip.gob.ar/ws/WSASS/
# Descargar certificado.crt y copiarlo a keys_prod/
```

---

### 3. Configurar Webhook de MercadoPago

#### En el Panel de MercadoPago

1. Ir a: https://www.mercadopago.com.ar/developers/panel/webhooks
2. Crear nuevo webhook con URL: `https://premiumsommeliermeats.com.ar/sistema/mercadopago/webhook_comprobantes.php`
3. Seleccionar eventos:
   - `payment.created`
   - `payment.updated`
4. Guardar

#### Probar Webhook

```bash
# Ver log de webhooks
tail -f sistema/mercadopago/webhook_log.txt

# Verificar que lleguen las notificaciones de MP
```

---

### 4. Subir Archivos a Producción

```powershell
# Subir webhook de MercadoPago
scp -P 65002 "sistema/mercadopago/webhook_comprobantes.php" u985794923@145.79.216.156:/home/u985794923/domains/premiumsommeliermeats.com.ar/public_html/sistema/mercadopago/

# Subir integración AFIP
scp -P 65002 "sistema/comprobantes_afip_integration.php" u985794923@145.79.216.156:/home/u985794923/domains/premiumsommeliermeats.com.ar/public_html/sistema/

# Subir comprobantes.php actualizado
scp -P 65002 "sistema/comprobantes.php" u985794923@145.79.216.156:/home/u985794923/domains/premiumsommeliermeats.com.ar/public_html/sistema/
```

---

## 📝 Flujos de Funcionamiento

### Flujo 1: Pago con MercadoPago

1. Cliente completa pedido y selecciona MercadoPago
2. Sistema crea preferencia de MP con `external_reference = codVenta`
3. Cliente paga en MercadoPago
4. MercadoPago envía notificación a webhook
5. **Webhook automáticamente:**
   - Crea registro en `mercadopago_webhooks`
   - Busca la venta por `external_reference`
   - Crea comprobante en `comprobantes_pago` con:
     - `idOrigenComprobante = 2` (MercadoPago)
     - `estado = 'aprobado'`
     - `referenciaPago = payment_id`
     - `monto = transaction_amount`
   - Marca venta como pagada (`idEstadoVenta = 2`)
6. Cliente ve en `pedido.php` el historial con pago aprobado
7. **OPCIONAL:** Operador puede emitir factura AFIP desde `comprobantes.php`

### Flujo 2: Pago con Transferencia Bancaria

1. Cliente completa pedido y selecciona Transferencia
2. Cliente accede a `subir_comprobante.php?codigo=XXXX`
3. Cliente sube imagen/PDF del comprobante
4. Sistema guarda en `comprobantes/` y crea registro con `estado = 'pendiente'`
5. Operador ve comprobante en pestaña "Pendientes" de `comprobantes.php`
6. Operador aprueba o rechaza:
   - **Si aprueba:** Marca venta como pagada
   - **Si rechaza:** Cliente puede subir nuevo comprobante
7. **OPCIONAL:** Operador emite factura AFIP con botón "Emitir Factura AFIP"

### Flujo 3: Emisión de Factura AFIP

1. Operador entra a `sistema/comprobantes.php`
2. En pestaña "Aprobados", ve comprobantes sin factura
3. Hace clic en "Emitir Factura AFIP"
4. Sistema:
   - Lee datos de venta y cliente
   - Determina tipo de factura (A/B/C) según condición IVA
   - Consulta último número de comprobante en AFIP
   - Autoriza comprobante mediante WSFE
   - Guarda factura en `facturas_arca` con CAE
   - Actualiza `comprobantes_pago.idFacturaArca`
5. Operador ve CAE en columna "Factura AFIP"
6. Cliente puede ver factura en `pedido.php` (historial de pagos)

---

## 🔧 Configuración de Checkout para MercadoPago

Para que el webhook funcione correctamente, el checkout debe incluir `external_reference`:

```php
// En checkout.php o donde se crea la preferencia de MP
require_once __DIR__ . '/sistema/mercadopago/vendor/autoload.php';

use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Preference\PreferenceClient;

// Configurar Access Token
$config = getConfig();
if($config['productionModeMP']) {
    MercadoPagoConfig::setAccessToken($config['accessTokenMP']);
} else {
    MercadoPagoConfig::setAccessToken($config['accessTokenMPTest']);
}

$client = new PreferenceClient();

// Crear preferencia
$preference = $client->create([
    "items" => $items,
    "external_reference" => $codVenta,  // ← IMPORTANTE: Código de venta
    "back_urls" => [
        "success" => "https://premiumsommeliermeats.com.ar/pedido?codigo=" . $codVenta,
        "failure" => "https://premiumsommeliermeats.com.ar/checkout?error=1",
        "pending" => "https://premiumsommeliermeats.com.ar/pedido?codigo=" . $codVenta
    ],
    "auto_return" => "approved"
]);

// Redirigir a MP
header("Location: " . $preference->init_point);
```

---

## 🧪 Testing

### Probar Webhook de MercadoPago (Local)

```bash
# Usar ngrok para exponer local a internet
ngrok http 80

# Configurar webhook en MP con URL de ngrok:
# https://XXXX.ngrok.io/sistema/mercadopago/webhook_comprobantes.php

# Hacer pago de prueba y ver log
tail -f sistema/mercadopago/webhook_log.txt
```

### Probar Emisión de Factura AFIP (Testing)

1. Configurar `afip_production = 0` en config
2. Aprobar un comprobante manualmente
3. Hacer clic en "Emitir Factura AFIP"
4. Verificar que se cree en `facturas_arca` con CAE

---

## 📊 Panel de Administración

### Ver Comprobantes

**URL:** `https://premiumsommeliermeats.com.ar/sistema/comprobantes.php`

**Pestañas:**
- **Pendientes:** Comprobantes subidos pendientes de aprobación
- **Aprobados:** Comprobantes aprobados (botón para emitir factura AFIP)
- **Rechazados:** Comprobantes rechazados con motivo

### Ver Facturas AFIP

**URL:** `https://premiumsommeliermeats.com.ar/sistema/facturas_arca.php`

**Funciones:**
- Listar todas las facturas emitidas
- Ver detalles de factura con CAE
- Emitir Notas de Crédito
- Descargar PDF de factura
- QR AFIP

---

## 🆘 Troubleshooting

### Error: "Certificados AFIP no encontrados"

**Solución:**
```bash
# Verificar que existan los archivos
ls -la sistema/afip/keys_prod/
# Debe mostrar: MiClavePrivada.key y certificado.crt

# Si no existen, generarlos según instrucciones
```

### Error: "CUIT no configurado en AFIP"

**Solución:**
```sql
-- Verificar configuración
SELECT afip_cuit, afip_production, afip_pto_vta FROM config WHERE idConfig = 1;

-- Actualizar si es NULL
UPDATE config SET afip_cuit = '30XXXXXXXXX' WHERE idConfig = 1;
```

### Webhook de MP no recibe notificaciones

**Solución:**
1. Verificar URL en panel de MP: https://www.mercadopago.com.ar/developers/panel/webhooks
2. Verificar que el archivo exista y sea accesible: `https://premiumsommeliermeats.com.ar/sistema/mercadopago/webhook_comprobantes.php`
3. Ver log: `cat sistema/mercadopago/webhook_log.txt`
4. Verificar permisos: `chmod 755 sistema/mercadopago/webhook_comprobantes.php`

### Pago de MP no asocia con venta

**Solución:**
- Verificar que el checkout esté enviando `external_reference` con el código de venta
- Ver log del webhook para identificar qué `external_reference` está llegando
- Verificar que la venta exista en BD con ese código

---

## ✅ Checklist de Producción

### Base de Datos
- [ ] Ejecutar `migracion_afip_mp_comprobantes.sql` en producción
- [ ] Configurar CUIT real en `config.afip_cuit`
- [ ] Configurar punto de venta AFIP en `config.afip_pto_vta`
- [ ] Configurar Access Token MP producción en `config.accessTokenMP`
- [ ] Activar modo producción: `afip_production = 1`, `productionModeMP = 1`

### Certificados AFIP
- [ ] Generar certificados para Premium Sommelier Meats
- [ ] Subir certificados a `sistema/afip/keys_prod/`
- [ ] Verificar permisos: `chmod 600 keys_prod/*.key`

### MercadoPago
- [ ] Configurar webhook en panel de MP
- [ ] Probar pago de prueba y verificar log
- [ ] Verificar que comprobante se cree automáticamente

### Archivos
- [ ] Subir `webhook_comprobantes.php` a producción
- [ ] Subir `comprobantes_afip_integration.php` a producción
- [ ] Subir `comprobantes.php` actualizado a producción
- [ ] Verificar permisos: `chmod 755 *.php`

### Testing Final
- [ ] Hacer compra con Transferencia → Subir comprobante → Aprobar → Emitir factura
- [ ] Hacer compra con MercadoPago → Verificar creación automática de comprobante
- [ ] Ver historial de pagos en `pedido.php`
- [ ] Verificar que facturas AFIP tengan CAE válido

---

## 📞 Soporte

**Logs importantes:**
- Webhook MP: `sistema/mercadopago/webhook_log.txt`
- AFIP: `sistema/afip/import_debug.log`
- Webhooks DB: Tabla `mercadopago_webhooks`

**Documentación de referencia:**
- AFIP WSFE: https://www.afip.gob.ar/ws/documentacion/
- MercadoPago Webhooks: https://www.mercadopago.com.ar/developers/es/docs/your-integrations/notifications/webhooks

---

**Fecha:** 24/11/2025  
**Autor:** Integración completa AFIP + MercadoPago con sistema de comprobantes
