# ✅ CHECKLIST - Integración AFIP + MercadoPago con Comprobantes

## 📦 Archivos Creados

- [x] `migracion_afip_mp_comprobantes.sql` - Migración completa de BD
- [x] `sistema/mercadopago/webhook_comprobantes.php` - Webhook para pagos automáticos
- [x] `sistema/comprobantes_afip_integration.php` - Emisión de facturas AFIP
- [x] `sistema/comprobantes.php` - Actualizado con botón "Emitir Factura AFIP"
- [x] `GUIA_INTEGRACION_AFIP_MP_COMPROBANTES.md` - Guía completa
- [x] `deploy_integracion_afip_mp.ps1` - Script de deploy automático

---

## 🚀 PASOS PARA IMPLEMENTAR

### PASO 1: Deploy de Archivos ⏱️ 2 minutos

```powershell
# Ejecutar script de deploy
.\deploy_integracion_afip_mp.ps1
```

**O manualmente:**

```powershell
scp -P 65002 "sistema\mercadopago\webhook_comprobantes.php" u985794923@145.79.216.156:/home/u985794923/domains/premiumsommeliermeats.com.ar/public_html/sistema/mercadopago/

scp -P 65002 "sistema\comprobantes_afip_integration.php" u985794923@145.79.216.156:/home/u985794923/domains/premiumsommeliermeats.com.ar/public_html/sistema/

scp -P 65002 "sistema\comprobantes.php" u985794923@145.79.216.156:/home/u985794923/domains/premiumsommeliermeats.com.ar/public_html/sistema/

scp -P 65002 "migracion_afip_mp_comprobantes.sql" u985794923@145.79.216.156:/home/u985794923/domains/premiumsommeliermeats.com.ar/public_html/
```

---

### PASO 2: Ejecutar Migración de BD ⏱️ 1 minuto

**Conectar por SSH:**

```bash
ssh -p 65002 u985794923@145.79.216.156
```

**Ejecutar migración:**

```bash
cd /home/u985794923/domains/premiumsommeliermeats.com.ar/public_html
mysql -u u985794923_root -p u985794923_someliermeats < migracion_afip_mp_comprobantes.sql
```

---

### PASO 3: Configurar Valores en BD ⏱️ 3 minutos

**Conectar a MySQL:**

```bash
mysql -u u985794923_root -p u985794923_someliermeats
```

**Ejecutar configuración:**

```sql
-- REEMPLAZAR XXXXXX CON VALORES REALES

UPDATE config SET 
  afip_cuit = '30XXXXXXXXX',           -- CUIT de Premium Sommelier Meats
  afip_production = 0,                 -- INICIAR EN TESTING (0), luego cambiar a 1
  afip_pto_vta = 1,                    -- Punto de venta asignado por AFIP
  accessTokenMP = 'APP_USR-XXXXXX',    -- Access Token MercadoPago Producción
  accessTokenMPTest = 'TEST-XXXXXX',   -- Access Token MercadoPago Testing
  productionModeMP = 0                 -- INICIAR EN TESTING (0)
WHERE idConfig = 1;

-- Verificar
SELECT afip_cuit, afip_production, afip_pto_vta, productionModeMP FROM config;
```

---

### PASO 4: Certificados AFIP ⏱️ 10 minutos (si se generan nuevos)

**OPCIÓN A: Usar certificados de testing (para probar)**

Ya están en `sistema/afip/keys/` - No hacer nada.

**OPCIÓN B: Generar certificados de producción**

```bash
cd sistema/afip/keys_prod/

# 1. Generar clave privada
openssl genrsa -out MiClavePrivada.key 2048

# 2. Generar CSR
openssl req -new -key MiClavePrivada.key \
  -subj "/C=AR/O=Premium Sommelier Meats/CN=PremiumSommelierMeats/serialNumber=CUIT 30XXXXXXXXX" \
  -out solicitud.csr

# 3. Subir solicitud.csr a AFIP
# URL: https://www.afip.gob.ar/ws/WSASS/

# 4. Descargar certificado.crt y copiarlo a keys_prod/

# 5. Cambiar permisos
chmod 600 MiClavePrivada.key
chmod 644 certificado.crt
```

---

### PASO 5: Configurar Webhook MercadoPago ⏱️ 2 minutos

1. Ir a: https://www.mercadopago.com.ar/developers/panel/webhooks
2. Crear nuevo webhook
3. **URL:** `https://premiumsommeliermeats.com.ar/sistema/mercadopago/webhook_comprobantes.php`
4. **Eventos:** Seleccionar:
   - `payment.created`
   - `payment.updated`
5. Guardar

---

### PASO 6: Probar Integración ⏱️ 5 minutos

#### Test 1: Transferencia Bancaria + Factura AFIP

1. Hacer pedido de prueba (método: Transferencia)
2. Subir comprobante desde: `subir_comprobante.php?codigo=XXXX`
3. Aprobar desde: `sistema/comprobantes.php`
4. Click en "Emitir Factura AFIP"
5. Verificar que aparezca CAE

#### Test 2: MercadoPago Automático

1. Hacer pedido de prueba con MercadoPago (sandbox)
2. Pagar en MercadoPago
3. Verificar log del webhook: `sistema/mercadopago/webhook_log.txt`
4. Verificar que se cree comprobante automáticamente en `comprobantes.php`
5. Verificar venta marcada como pagada

---

### PASO 7: Activar Producción ⏱️ 1 minuto

**Solo cuando todo esté probado:**

```sql
UPDATE config SET 
  afip_production = 1,     -- Activar AFIP producción
  productionModeMP = 1     -- Activar MercadoPago producción
WHERE idConfig = 1;
```

---

## 📊 Cómo Funciona

### Pago con MercadoPago (Automático)

```
Cliente → Paga en MP → Webhook recibe notificación → Crea comprobante aprobado → Marca venta pagada
```

**El operador NO hace nada**, todo es automático.

### Pago con Transferencia (Manual)

```
Cliente → Sube comprobante → Operador aprueba → (Opcional) Emite factura AFIP
```

### Emisión de Factura AFIP

```
Operador → Entra a "Comprobantes Aprobados" → Click "Emitir Factura AFIP" → Sistema emite y guarda CAE
```

---

## 🗂️ Nuevas Tablas

| Tabla | Propósito |
|-------|-----------|
| `facturas_arca` | Facturas emitidas por AFIP con CAE |
| `mercadopago_webhooks` | Log de notificaciones de MercadoPago |

## 🔗 Nuevas Columnas

### En `config`
- `afip_cuit` - CUIT del emisor
- `afip_production` - 0=Testing, 1=Producción
- `afip_pto_vta` - Punto de venta AFIP
- `accessTokenMP` - Token MP producción
- `accessTokenMPTest` - Token MP testing
- `productionModeMP` - 0=Testing, 1=Producción

### En `comprobantes_pago`
- `idFacturaArca` - Relación con factura AFIP
- `datosMercadoPago` - JSON con datos de MP

---

## 🆘 Problemas Comunes

### "Certificados AFIP no encontrados"
```bash
ls -la sistema/afip/keys_prod/
# Debe mostrar: MiClavePrivada.key y certificado.crt
```

### "CUIT no configurado"
```sql
SELECT afip_cuit FROM config WHERE idConfig = 1;
-- Si es NULL, actualizar
```

### Webhook MP no funciona
```bash
# Ver log
cat sistema/mercadopago/webhook_log.txt

# Verificar URL en panel de MP
# Verificar que archivo sea accesible
curl https://premiumsommeliermeats.com.ar/sistema/mercadopago/webhook_comprobantes.php
```

---

## 📞 URLs Importantes

- **Panel Comprobantes:** https://premiumsommeliermeats.com.ar/sistema/comprobantes.php
- **Panel Facturas AFIP:** https://premiumsommeliermeats.com.ar/sistema/facturas_arca.php
- **Webhook MercadoPago:** https://premiumsommeliermeats.com.ar/sistema/mercadopago/webhook_comprobantes.php
- **Config Webhooks MP:** https://www.mercadopago.com.ar/developers/panel/webhooks
- **Panel AFIP:** https://www.afip.gob.ar/ws/WSASS/

---

## ✅ Checklist Final

### Testing (hacer primero)
- [ ] Migración ejecutada en BD
- [ ] Valores configurados en `config` (modo testing)
- [ ] Webhook MP configurado
- [ ] Test: Pago con Transferencia → Aprobar → Emitir Factura
- [ ] Test: Pago con MercadoPago → Verifica creación automática
- [ ] Verificar CAE válido en facturas

### Producción (después de testing exitoso)
- [ ] Generar certificados AFIP reales
- [ ] Actualizar CUIT real en config
- [ ] Actualizar Access Token MP real
- [ ] Activar modo producción: `afip_production = 1, productionModeMP = 1`
- [ ] Emitir factura de prueba real (monto bajo)
- [ ] Monitorear logs por 24-48hs

---

**Tiempo total estimado:** 25-30 minutos (sin contar generación de certificados AFIP)

**Documentación completa:** `GUIA_INTEGRACION_AFIP_MP_COMPROBANTES.md`
