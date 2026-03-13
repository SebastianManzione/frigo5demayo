# Integración AFIP y MercadoPago - Someliermeats

## Fecha: 24 de noviembre de 2025

## 📋 Resumen
Se ha copiado la integración completa de AFIP (ARCA) y MercadoPago desde `optimo_dev` a `someliermeats`.

---

## ✅ Archivos Copiados

### 1. **Carpeta AFIP** (`sistema/afip/`)
```
✅ afip_config_prod.php       - Configuración principal AFIP
✅ afip_ws.php                 - Web Service AFIP
✅ api_condiciones_iva.php     - API condiciones IVA
✅ consultar_facturas_afip.php - Consulta facturas desde AFIP
✅ consultar_puntos_venta.php  - Consulta puntos de venta
✅ importar_factura_afip.php   - Importar facturas de AFIP
✅ openssl_panel.php           - Panel OpenSSL para certificados
✅ openssl_tools.php           - Herramientas OpenSSL
✅ index.php                   - Panel principal AFIP
✅ keys/                       - Certificados de testing
✅ keys_prod/                  - Certificados de producción
✅ wsdl/                       - WSDL files para webservices
✅ afip_cache_shared/          - Cache de tokens AFIP
```

### 2. **Archivo de Facturas ARCA**
```
✅ sistema/facturas_arca.php   - Emisión de facturas A/B/C y Notas de Crédito
```

### 3. **SDK MercadoPago** (`sistema/mercadopago/`)
```
✅ vendor/mercadopago/dx-php/  - SDK completo v3.6.0
✅ composer.json               - Dependencias MercadoPago
```

---

## 🔧 Configuración Necesaria

### 1. **Base de Datos - Tabla `config`**

Debes agregar las siguientes columnas a la tabla `config`:

```sql
-- Ejecutar en la BD de someliermeats
ALTER TABLE config 
ADD COLUMN IF NOT EXISTS afip_cuit VARCHAR(11) DEFAULT NULL COMMENT 'CUIT del emisor',
ADD COLUMN IF NOT EXISTS afip_production TINYINT(1) DEFAULT 1 COMMENT '1=Producción, 0=Testing',
ADD COLUMN IF NOT EXISTS afip_pto_vta INT(4) DEFAULT NULL COMMENT 'Punto de Venta AFIP',
ADD COLUMN IF NOT EXISTS accessTokenMP TEXT DEFAULT NULL COMMENT 'Access Token MercadoPago Producción',
ADD COLUMN IF NOT EXISTS accessTokenMPTest TEXT DEFAULT NULL COMMENT 'Access Token MercadoPago Testing',
ADD COLUMN IF NOT EXISTS productionModeMP TINYINT(1) DEFAULT 0 COMMENT '1=Producción MP, 0=Testing MP';
```

### 2. **Configurar valores AFIP**

```sql
-- Configurar CUIT de Premium Sommelier Meats
UPDATE config SET 
  afip_cuit = '30XXXXXXXXX',  -- REEMPLAZAR con CUIT real
  afip_production = 1,
  afip_pto_vta = 1  -- Verificar punto de venta asignado por AFIP
WHERE idConfig = 1;
```

### 3. **Configurar MercadoPago**

```sql
-- Configurar credenciales de MercadoPago
UPDATE config SET 
  accessTokenMP = 'APP_USR-XXXXXXXXXXXXXXXXXXXXXX',        -- Access Token Producción
  accessTokenMPTest = 'TEST-XXXXXXXXXXXXXXXXXXXXXX',      -- Access Token Testing
  productionModeMP = 0  -- Iniciar en modo testing, luego cambiar a 1
WHERE idConfig = 1;
```

---

## 🔐 Certificados AFIP

### Ubicación de certificados:
- **Testing:** `sistema/afip/keys/`
- **Producción:** `sistema/afip/keys_prod/`

### ⚠️ IMPORTANTE - Certificados de Producción
Los certificados copiados son de **Optimo Bio**, debes generar certificados nuevos para **Premium Sommelier Meats**:

#### Pasos para generar certificados:

1. **Generar clave privada:**
```bash
openssl genrsa -out MiClavePrivada.key 2048
```

2. **Generar CSR (Certificate Signing Request):**
```bash
openssl req -new -key MiClavePrivada.key -subj "/C=AR/O=Premium Sommelier Meats/CN=PremiumSommelierMeats/serialNumber=CUIT 30XXXXXXXXX" -out solicitud.csr
```

3. **Subir CSR a AFIP:**
   - Ir a: https://www.afip.gob.ar/ws/WSASS/
   - Ingresar con CUIT y clave fiscal
   - Subir el archivo `solicitud.csr`
   - Descargar el certificado generado como `certificado.crt`

4. **Copiar archivos a producción:**
```bash
# Copiar certificado y clave a keys_prod/
cp MiClavePrivada.key sistema/afip/keys_prod/
cp certificado.crt sistema/afip/keys_prod/
```

---

## 🌐 Integración en el Flujo Web

### 1. **En `pedido.php` (o archivo de checkout)**

Agregar al inicio del archivo:

```php
<?php
require_once __DIR__ . '/sistema/mercadopago/vendor/autoload.php';

use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Resources\Preference\Item;
use MercadoPago\Exceptions\MPApiException;

// ... resto del código include('sistema/includes.php') etc ...

// Configurar MercadoPago
if($config['productionModeMP']) {
  MercadoPagoConfig::setAccessToken($config['accessTokenMP']);  
} else {
  MercadoPagoConfig::setAccessToken($config['accessTokenMPTest']); 
}

$client = new PreferenceClient();
```

### 2. **Crear preferencia de pago MercadoPago**

```php
// Ejemplo de creación de preferencia
try {
    $preference = $client->create([
        "items" => [
            [
                "title" => "Producto de prueba",
                "quantity" => 1,
                "unit_price" => 1000.00
            ]
        ],
        "back_urls" => [
            "success" => "https://premiumsommeliermeats.com.ar/pedido_exitoso.php",
            "failure" => "https://premiumsommeliermeats.com.ar/pedido_error.php",
            "pending" => "https://premiumsommeliermeats.com.ar/pedido_pendiente.php"
        ],
        "auto_return" => "approved"
    ]);
    
    $mpUrl = $preference->init_point;
} catch (MPApiException $e) {
    echo "Error: " . $e->getMessage();
}
```

---

## 📄 Emisión de Facturas AFIP

### Archivo: `sistema/facturas_arca.php`

Este archivo ya está copiado y contiene funciones para:

- ✅ Emitir Factura A (Responsable Inscripto)
- ✅ Emitir Factura B (Consumidor Final con IVA discriminado)
- ✅ Emitir Factura C (Consumidor Final precio final)
- ✅ Emitir Notas de Crédito (NC A, NC B, NC C)
- ✅ Generar QR AFIP
- ✅ Consultar último comprobante emitido

### Ejemplo de uso:

```php
require_once __DIR__ . '/sistema/facturas_arca.php';

// Emitir factura B para consumidor final
$resultado = emitirFacturaB(
    idVenta: 123,
    tipoDoc: 96,      // 96 = DNI
    nroDoc: 12345678,
    concepto: 1,      // 1 = Productos
    importeTotal: 5000.00,
    importeIVA: 1050.00
);

if ($resultado['success']) {
    echo "CAE: " . $resultado['CAE'];
    echo "Vto CAE: " . $resultado['CAEFchVto'];
} else {
    echo "Error: " . $resultado['error'];
}
```

---

## 🚀 Deploy a Producción

### Archivo SQL para migración
Ubicación: `sistema/afip/sql_add_afip_config_fields.sql`

```sql
-- Ejecutar este script en producción
ALTER TABLE config 
ADD COLUMN IF NOT EXISTS afip_cuit VARCHAR(11) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS afip_production TINYINT(1) DEFAULT 1,
ADD COLUMN IF NOT EXISTS afip_pto_vta INT(4) DEFAULT NULL,
ADD COLUMN IF NOT EXISTS accessTokenMP TEXT DEFAULT NULL,
ADD COLUMN IF NOT EXISTS accessTokenMPTest TEXT DEFAULT NULL,
ADD COLUMN IF NOT EXISTS productionModeMP TINYINT(1) DEFAULT 0;

-- Configurar valores iniciales (ACTUALIZAR CON DATOS REALES)
UPDATE config SET 
  afip_cuit = '30XXXXXXXXX',
  afip_production = 1,
  afip_pto_vta = 1,
  accessTokenMP = 'APP_USR-XXXXXXXXXXXXXXXXXXXXXX',
  accessTokenMPTest = 'TEST-XXXXXXXXXXXXXXXXXXXXXX',
  productionModeMP = 0
WHERE idConfig = 1;
```

### Script de Deploy

Crear archivo `deploy_afip_mp.sh`:

```bash
#!/bin/bash

echo "=== Deploy AFIP + MercadoPago a Producción ==="
echo ""

# Configurar conexión SSH (ACTUALIZAR CON DATOS REALES)
SSH_USER="u525162582"
SSH_HOST="31.97.89.219"
SSH_PORT="65002"
SSH_PATH="/domains/premiumsommeliermeats.com.ar/public_html"

echo "1. Subiendo carpeta AFIP..."
scp -P $SSH_PORT -r sistema/afip/ $SSH_USER@$SSH_HOST:$SSH_PATH/sistema/

echo "2. Subiendo facturas_arca.php..."
scp -P $SSH_PORT sistema/facturas_arca.php $SSH_USER@$SSH_HOST:$SSH_PATH/sistema/

echo "3. Subiendo SDK MercadoPago..."
scp -P $SSH_PORT -r sistema/mercadopago/ $SSH_USER@$SSH_HOST:$SSH_PATH/sistema/

echo ""
echo "✅ Archivos subidos!"
echo ""
echo "⚠️  SIGUIENTE PASO MANUAL:"
echo "1. Conectarse por SSH al servidor"
echo "2. Ejecutar el SQL de migración en la base de datos"
echo "3. Configurar certificados AFIP de producción"
echo "4. Actualizar access tokens de MercadoPago"
echo ""
```

---

## 📝 Checklist Pre-Producción

### Local (Desarrollo)
- [ ] Ejecutar SQL de migración en BD local
- [ ] Configurar CUIT de prueba
- [ ] Generar certificados AFIP de testing
- [ ] Obtener credenciales MercadoPago testing
- [ ] Probar emisión de factura en homologación AFIP
- [ ] Probar flujo de pago con MercadoPago sandbox

### Producción
- [ ] Generar certificados AFIP de producción para Premium Sommelier Meats
- [ ] Subir certificados a `sistema/afip/keys_prod/`
- [ ] Ejecutar SQL de migración
- [ ] Configurar CUIT real en config
- [ ] Verificar punto de venta AFIP asignado
- [ ] Obtener Access Token MercadoPago producción
- [ ] Configurar `productionModeMP = 1` y `afip_production = 1`
- [ ] Probar emisión de factura real (con comprobante de bajo monto)
- [ ] Probar flujo de pago MercadoPago real

---

## 🔗 URLs Importantes

### AFIP
- **Panel de Webservices:** https://www.afip.gob.ar/ws/WSASS/
- **Homologación (testing):** https://wswhomo.afip.gov.ar/
- **Producción:** https://servicios1.afip.gov.ar/

### MercadoPago
- **Panel desarrolladores:** https://www.mercadopago.com.ar/developers/
- **Credenciales:** https://www.mercadopago.com.ar/developers/panel/credentials
- **Testing:** https://www.mercadopago.com.ar/developers/es/docs/checkout-pro/testing

---

## ⚙️ Panel de Administración AFIP

Acceder a: `https://premiumsommeliermeats.com.ar/sistema/afip/`

Desde ahí podrás:
- Consultar facturas emitidas
- Consultar puntos de venta
- Importar facturas desde AFIP
- Gestionar certificados OpenSSL
- Ver logs de errores

---

## 🆘 Troubleshooting

### Error: "CUIT no encontrado en AFIP"
**Solución:** Verificar que el CUIT esté configurado correctamente en la tabla `config`

### Error: "Certificado inválido"
**Solución:** Regenerar certificados de producción siguiendo los pasos de este documento

### Error: "Punto de venta no autorizado"
**Solución:** Verificar en AFIP qué punto de venta está asignado y actualizar `afip_pto_vta`

### Error MercadoPago: "Invalid access token"
**Solución:** Verificar que el access token sea el correcto (producción vs testing)

---

## 📞 Soporte

Para dudas o problemas con la integración:
- Revisar logs en `sistema/afip/import_debug.log`
- Consultar `optimo_dev/RESUMEN_CAMBIOS_AFIP.md` para detalles técnicos
- Verificar configuración en tabla `config`

---

## ✨ Próximos Pasos

1. **Ejecutar SQL de migración** en desarrollo
2. **Configurar credenciales de testing** (AFIP + MercadoPago)
3. **Probar emisión de factura** en homologación
4. **Probar pago con MercadoPago** en sandbox
5. **Generar certificados de producción** específicos de Sommelier Meats
6. **Deploy a producción** cuando todo esté probado
7. **Emitir factura de prueba real** (monto bajo)
8. **Monitorear logs** por 24-48hs

---

**Autor:** Integración copiada desde optimo_dev  
**Última actualización:** 24/11/2025
