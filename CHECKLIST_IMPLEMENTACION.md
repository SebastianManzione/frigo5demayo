# ✅ Checklist de Implementación AFIP + MercadoPago

## 📋 Desarrollo/Testing

### Paso 1: Configurar Base de Datos
- [ ] Ejecutar `sistema/afip/migration_add_afip_mp_config.sql`
- [ ] Verificar que se crearon las 6 columnas nuevas en tabla `config`

### Paso 2: Obtener Credenciales de Testing

#### AFIP Homologación
- [ ] Ir a https://www.afip.gob.ar/ws/WSASS/
- [ ] Ingresar con CUIT de testing (ejemplo: 20123456789)
- [ ] Generar certificado de homologación
- [ ] Guardar en `sistema/afip/keys/`

#### MercadoPago Sandbox
- [ ] Ir a https://www.mercadopago.com.ar/developers/panel/credentials
- [ ] Copiar "Access Token" de **Testing**
- [ ] Guardar en tabla config

### Paso 3: Configurar en Base de Datos
```sql
UPDATE config SET 
  afip_cuit = '20123456789',                    -- CUIT de testing
  afip_production = 0,                           -- Modo homologación
  afip_pto_vta = 1,                             -- Punto de venta testing
  accessTokenMPTest = 'TEST-xxxxxxxxxxxx',       -- Token sandbox
  productionModeMP = 0                           -- Modo testing
WHERE idConfig = 1;
```

### Paso 4: Probar Localmente
- [ ] Acceder a `http://localhost/someliermeats/sistema/afip/`
- [ ] Verificar conexión con AFIP homologación
- [ ] Emitir factura de prueba
- [ ] Verificar que se genera CAE correctamente
- [ ] Probar pago con MercadoPago sandbox
- [ ] Verificar webhook de MercadoPago

---

## 🚀 Producción

### Paso 1: Generar Certificados AFIP de Producción

⚠️ **IMPORTANTE:** NO usar los certificados de optimo_dev, generar nuevos para Premium Sommelier Meats

```bash
cd c:\xampp\htdocs\someliermeats\sistema\afip\keys_prod

# 1. Generar clave privada (GUARDAR EN LUGAR SEGURO)
openssl genrsa -out MiClavePrivada.key 2048

# 2. Generar CSR con datos de Premium Sommelier Meats
openssl req -new -key MiClavePrivada.key \
  -subj "/C=AR/O=Premium Sommelier Meats/CN=PremiumSommelierMeats/serialNumber=CUIT 30XXXXXXXXX" \
  -out solicitud.csr
```

- [ ] Generar clave privada
- [ ] Generar CSR
- [ ] Subir CSR a AFIP: https://www.afip.gob.ar/ws/WSASS/
- [ ] Descargar `certificado.crt`
- [ ] Guardar ambos archivos en `sistema/afip/keys_prod/`

### Paso 2: Obtener Credenciales MercadoPago Producción
- [ ] Ir a https://www.mercadopago.com.ar/developers/panel/credentials
- [ ] Copiar "Access Token" de **Producción**
- [ ] Anotar en lugar seguro (NO commitear al repositorio)

### Paso 3: Verificar Punto de Venta AFIP
- [ ] Ingresar a AFIP con CUIT de Premium Sommelier Meats
- [ ] Ir a "Comprobantes en Línea" → "Administración"
- [ ] Verificar qué punto de venta está asignado (normalmente 1)
- [ ] Anotar el número de punto de venta

### Paso 4: Deploy a Servidor
```powershell
# Ejecutar desde PowerShell
cd c:\xampp\htdocs\someliermeats
.\deploy_afip_mp.ps1
```

- [ ] Ejecutar script de deploy
- [ ] Verificar que se subieron todos los archivos
- [ ] Verificar permisos de carpetas (775 para carpetas, 664 para archivos)

### Paso 5: Configurar Base de Datos en Producción
```bash
# Conectar por SSH
ssh -p 65002 u525162582@31.97.89.219

# Ir al directorio
cd domains/premiumsommeliermeats.com.ar/public_html

# Ejecutar migración
mysql -u usuario -p nombre_bd < sistema/afip/migration_add_afip_mp_config.sql
```

- [ ] Conectar por SSH
- [ ] Ejecutar script SQL
- [ ] Verificar que se crearon las columnas

### Paso 6: Configurar Credenciales en Producción

**Opción A: Desde panel web** (recomendado)
- [ ] Ir a https://premiumsommeliermeats.com.ar/sistema/config.php
- [ ] Configurar CUIT, punto de venta, tokens MP

**Opción B: Directamente en BD**
```sql
UPDATE config SET 
  afip_cuit = '30XXXXXXXXX',                     -- CUIT REAL
  afip_production = 1,                            -- PRODUCCIÓN
  afip_pto_vta = 1,                              -- Verificado con AFIP
  accessTokenMP = 'APP_USR-xxxxxxxxxxxx',        -- Token REAL
  productionModeMP = 1                            -- PRODUCCIÓN
WHERE idConfig = 1;
```

- [ ] Actualizar CUIT real
- [ ] Actualizar punto de venta
- [ ] Actualizar token MercadoPago producción
- [ ] Activar modo producción

### Paso 7: Probar en Producción (CRÍTICO)
- [ ] Emitir factura de MONTO BAJO (ej: $100 - $500)
- [ ] Verificar que se genera CAE
- [ ] Verificar que aparece en AFIP
- [ ] Descargar PDF de factura
- [ ] Probar pago real con MercadoPago (monto bajo)
- [ ] Verificar que webhook funciona
- [ ] Verificar que factura se emite después de pago

### Paso 8: Monitoreo Post-Deploy
- [ ] Revisar logs: `sistema/afip/import_debug.log`
- [ ] Verificar primeras 5-10 facturas emitidas
- [ ] Monitorear por 48 horas
- [ ] Verificar emails a clientes
- [ ] Probar devolución/nota de crédito

---

## 📞 Contactos Importantes

### AFIP
- **Web:** https://www.afip.gob.ar
- **Webservices:** https://www.afip.gob.ar/ws/WSASS/
- **Soporte:** 0800-999-2347

### MercadoPago
- **Soporte:** https://www.mercadopago.com.ar/ayuda
- **Developers:** https://www.mercadopago.com.ar/developers/

---

## ⚠️ Errores Comunes

### "CUIT no válido"
✅ Verificar que el CUIT en config coincide con el del certificado

### "Certificado inválido"
✅ Regenerar certificado siguiendo los pasos exactos
✅ Verificar que el CN y serialNumber del CSR son correctos

### "Punto de venta no autorizado"
✅ Verificar en AFIP qué PV está asignado
✅ Actualizar `afip_pto_vta` en config

### "Invalid access token" (MercadoPago)
✅ Verificar que estás usando el token correcto (prod vs test)
✅ Verificar que `productionModeMP` coincide con el token usado

### "Error al generar CAE"
✅ Revisar `sistema/afip/import_debug.log`
✅ Verificar que AFIP no está en mantenimiento
✅ Probar en homologación primero

---

## 📚 Documentación Relacionada

- `INTEGRACION_AFIP_MP.md` - Documentación completa
- `INICIO_RAPIDO.md` - Guía rápida de inicio
- `ejemplo_checkout_integration.php` - Ejemplos de código
- `deploy_afip_mp.ps1` - Script de deploy

---

## ✨ ¡Listo!

Una vez completado todo el checklist, la integración AFIP + MercadoPago estará funcionando.

**Último recordatorio:**
- Siempre probar en testing primero
- Generar certificados NUEVOS (no reutilizar los de Optimo)
- Emitir factura de prueba real antes de uso masivo
- Monitorear logs por 48hs después del deploy

🎉 **¡Éxito con la integración!**
