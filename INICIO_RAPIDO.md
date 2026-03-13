# 🚀 Sistema de Comprobantes + AFIP/ARCA + MercadoPago
## Premium Sommelier Meats - Implementación Completa

---

## ✅ IMPLEMENTACIÓN COMPLETADA

### 1. **Panel de Configuración** (`sistema/config.php`)

**Nuevas Pestañas:**
- ✅ **AFIP/ARCA**: CUIT, Razón Social, Punto Venta, Condición IVA, Modo Producción, links a Panel AFIP
- ✅ **MercadoPago**: Access Tokens, Public Keys, Modo Producción, URL Webhook, links a Panel MP
- ✅ **Credenciales de prueba incluidas** en la interfaz (CUIT: 20333982987, PtoVta: 10)

### 2. **Comprobantes Manuales** (`sistema/comprobantes_manuales.php`)

**Funcionalidad nueva:**
- ✅ Crear comprobantes para pagos en EFECTIVO o CHEQUE
- ✅ Selector de ventas con auto-completado de monto
- ✅ Aprobación automática opcional
- ✅ Marca venta como pagada al aprobar
- ✅ Tabla con ventas pendientes de los últimos 30 días

### 3. **Integración Completa**

**Base de Datos:**
```
13 nuevas columnas en tabla `config`:
- afip_cuit, afip_production, afip_pto_vta
- afip_razon_social, afip_inicio_actividades
- afip_condicion_iva, afip_ingresos_brutos
- accessTokenMP, accessTokenMPTest, productionModeMP
- mp_public_key, mp_public_key_test
```

**Archivos:**
```
someliermeats/
├── sistema/
│   ├── config.php                          ← ⭐ MODIFICADO (pestañas AFIP + MP)
│   ├── comprobantes.php                    ← ⭐ MODIFICADO (botón manual)
│   ├── comprobantes_manuales.php           ← ⭐ NUEVO
│   ├── comprobantes_afip_integration.php   ← ✅ Emisión facturas AFIP
│   ├── mercadopago/
│   │   └── webhook_comprobantes.php        ← ✅ Webhook automático
│   └── afip/                               ← ✅ Carpeta completa AFIP
├── migracion_afip_mp_comprobantes.sql      ← ⭐ ACTUALIZADO (13 columnas)
├── verificar_integracion_afip_mp.php       ← ⭐ ACTUALIZADO
└── Documentación completa (4 archivos MD)
```
```

**Archivos a subir:**
- `migracion_afip_mp_comprobantes.sql`
- `sistema/config.php`
- `sistema/comprobantes.php`
- `sistema/comprobantes_manuales.php`
- `verificar_integracion_afip_mp.php`

### 3️⃣ Configurar desde el Panel Web (5 min)
```
https://premiumsommeliermeats.com.ar/sistema/config.php
```

**Pestaña AFIP/ARCA:**
- CUIT: `20333982987` (testing) o CUIT real
- Punto de Venta: `10` (testing) o punto real
- Razón Social: "Premium Sommelier Meats SRL"
- Condición IVA: Responsable Inscripto
- Desmarcar "Modo Producción" para testing

**Pestaña MercadoPago:**
- Access Token de Testing (obtener de panel MP)
- Public Key de Testing
- Desmarcar "Modo Producción MP"

### 4️⃣ Probar Comprobantes Manuales (10 min)
```
https://premiumsommeliermeats.com.ar/sistema/comprobantes_manuales
```

**Test:**
1. Seleccionar una venta pendiente
2. Tipo de pago: "Efectivo"
3. Monto se auto-completa con el total de la venta
4. Marcar "Aprobar automáticamente"
5. Crear comprobante
6. ✅ Verificar que venta se marcó como pagada

### 5️⃣ Configurar Webhook MercadoPago (5 min)
```
https://www.mercadopago.com.ar/developers/panel/webhooks
```

- URL: `https://premiumsommeliermeats.com.ar/sistema/mercadopago/webhook_comprobantes.php`
- Eventos: `payment.created`, `payment.updated`

---

## 💡 CASOS DE USO

### 📌 Cliente paga en efectivo en el local
```
1. Ir a sistema/comprobantes_manuales
2. Buscar pedido del cliente (Select2 o tabla)
3. Tipo: "Efectivo"
4. Monto auto-completado
5. Marcar "Aprobar automáticamente"
6. Crear comprobante
✅ Venta marcada como pagada
✅ Opcional: Emitir factura AFIP
```

### 📌 Cliente paga con cheque
```
1. Ir a comprobantes_manuales
2. Seleccionar venta
3. Tipo: "Transferencia" o crear origen "Cheque"
4. Referencia: "Cheque Nº 12345 - Banco XX"
5. Crear y aprobar
✅ Comprobante registrado
```

### 📌 Cliente paga con MercadoPago
```
1. Cliente paga online
2. AUTOMÁTICO: Webhook crea comprobante aprobado
3. AUTOMÁTICO: Venta marcada como pagada
4. Cliente ve historial de pagos
5. Operador puede emitir factura AFIP
```

### 📌 Emitir factura AFIP
```
1. Ir a sistema/comprobantes.php
2. Buscar comprobante aprobado
3. Click "Emitir Factura AFIP"
4. Sistema detecta tipo (A/B/C según cliente)
5. Autoriza en AFIP
✅ CAE generado y guardado
✅ Visible en columna CAE
```

---

## 🔐 CREDENCIALES DE PRUEBA

### AFIP (Testing/Homologación)
```
CUIT: 20333982987
Punto de Venta: 10
Modo: Testing
Certificados: Ya incluidos en sistema/afip/keys/
```

### MercadoPago (Tarjetas de Prueba)
```
✅ VISA Aprobada:
   Número: 4509 9535 6623 3704
   CVV: 123
   Vencimiento: 11/25
   Titular: APRO
   DNI: 12345678

❌ Mastercard Rechazada:
   Número: 5031 7557 3453 0604
   CVV: 123
   Vencimiento: 11/25
   Titular: OTHE
   DNI: 12345678
```

Más tarjetas: https://www.mercadopago.com.ar/developers/es/docs/checkout-pro/additional-content/test-cards

---

## 🆘 TROUBLESHOOTING

### ❌ No puedo crear comprobante manual
**Solución:**
- Verificar que haya ventas con estado != pagado (últimos 30 días)
- Verificar tabla `origenes_comprobantes` tiene registros
- Query en phpMyAdmin: `SELECT * FROM origenes_comprobantes`

### ❌ Config AFIP/MP no se guarda
**Solución:**
- Ejecutar `migracion_afip_mp_comprobantes.sql`
- Verificar columnas: `SHOW COLUMNS FROM config LIKE 'afip%'`
- Abrir: `verificar_integracion_afip_mp.php`

### ❌ Webhook MercadoPago no funciona
**Solución:**
- Verificar URL configurada en panel MP
- Ver log: `sistema/mercadopago/webhook_log.txt`
- Ver tabla: `SELECT * FROM mercadopago_webhooks ORDER BY fecha DESC LIMIT 10`

### ❌ Error al emitir factura AFIP
**Solución:**
- Verificar certificados en `sistema/afip/keys/` (testing) o `keys_prod/` (producción)
- Ver log: `sistema/afip/import_debug.log`
- Verificar config: `SELECT afip_cuit, afip_production, afip_pto_vta FROM config`

---

## ✅ CHECKLIST PRODUCCIÓN

### Base de Datos
- [ ] Ejecutar `migracion_afip_mp_comprobantes.sql` en local
- [ ] Ejecutar migración en producción
- [ ] Verificar 13 columnas nuevas en `config`
- [ ] Verificar tabla `facturas_arca` existe
- [ ] Verificar tabla `mercadopago_webhooks` existe

### Archivos
- [ ] Subir `config.php` modificado
- [ ] Subir `comprobantes.php` modificado
- [ ] Subir `comprobantes_manuales.php` nuevo
- [ ] Subir `verificar_integracion_afip_mp.php`

### Configuración Testing
- [ ] Configurar CUIT testing (20333982987) en panel
- [ ] Configurar Punto Venta 10
- [ ] Access Token MP testing
- [ ] Public Key MP testing
- [ ] Webhook configurado en panel MP

### Testing
- [ ] Crear comprobante manual para efectivo ✅
- [ ] Aprobar comprobante de transferencia ✅
- [ ] Pago con tarjeta MP testing (APRO) ✅
- [ ] Webhook recibe notificación ✅
- [ ] Emitir factura AFIP de prueba ✅

### Producción (después de testing exitoso)
- [ ] Generar certificados AFIP reales
- [ ] Subir certificados a `keys_prod/`
- [ ] Configurar CUIT real
- [ ] Access Token MP producción
- [ ] Public Key MP producción
- [ ] Activar Modo Producción AFIP
- [ ] Activar Modo Producción MP
- [ ] Emitir factura real monto bajo ($100)
- [ ] Monitorear logs 48hs

---

## 📞 SOPORTE Y LOGS

**Verificación rápida:**
```
https://premiumsommeliermeats.com.ar/verificar_integracion_afip_mp.php
```

**Logs importantes:**
- `sistema/mercadopago/webhook_log.txt` - Notificaciones MP
- `sistema/afip/import_debug.log` - Llamadas AFIP
- Tabla `mercadopago_webhooks` - Registro de webhooks

**Documentación oficial:**
- AFIP: https://www.afip.gob.ar/ws/documentacion/
- MercadoPago: https://www.mercadopago.com.ar/developers/

---

## 📚 DOCUMENTACIÓN ADICIONAL

- `CHECKLIST_INTEGRACION_AFIP_MP.md` - Checklist paso a paso (25-30 min)
- `GUIA_INTEGRACION_AFIP_MP_COMPROBANTES.md` - Guía completa (367 líneas)
- `FLUJO_COMPROBANTES_AFIP_MP.md` - Diagramas de flujo
- `deploy_integracion_afip_mp.ps1` - Script de deploy automático

---

**Última actualización:** 24/11/2025  
**Versión:** 2.0 - Panel Config + Comprobantes Manuales

## ⚠️ IMPORTANTE

1. **NO subir a producción sin probar en local primero**
2. **Generar certificados NUEVOS para Sommelier Meats** (no usar los de Optimo)
3. **Iniciar en modo testing** y cambiar a producción solo después de probar
4. **Emitir factura de prueba real** antes de uso masivo

## 🆘 Si algo falla

1. Revisar logs: `sistema/afip/import_debug.log`
2. Verificar config: `SELECT * FROM config WHERE idConfig=1;`
3. Verificar certificados: `ls -la sistema/afip/keys_prod/`
4. Consultar AFIP: https://www.afip.gob.ar/ws/WSASS/

---

**Listo para comenzar!** 🎉
