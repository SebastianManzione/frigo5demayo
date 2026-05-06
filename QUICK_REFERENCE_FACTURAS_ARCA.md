# QUICK REFERENCE - FACTURAS ARCA

## 🎯 Respuesta Rápida

### ¿Dónde se procesan los pagos (cobrar_venta)?
- **Archivo:** `api_servidor.php`
- **Endpoint:** POST `?action=cobrar_venta` (línea 3258)
- **Flujo:** Valida pagos → Registra comprobante → Genera factura ARCA (si no-efectivo)

### ¿Dónde se genera factura ARCA?
- **Ubicación:** `api_servidor.php` línea 1462
- **Función:** `prepararComprobanteArcaPendiente()`
- **Condición:** Sólo si método de pago ≠ efectivo
- **Problema:** Tipo factura está HARDCODED (siempre Factura C)

### ¿Cómo decide tipo de factura (A/B/C)?
- **Actualmente:** NO decide. ALWAYS TYPE 11 (Factura C)
- **Código:** `api_servidor.php` línea 1518
- **El problema:** 
  ```php
  $addArca('idTipoFactura', '11');  // ← AQUÍ ESTÁ HARDCODED
  ```

### ¿Se validan datos fiscales del cliente?
- ❌ NO. Siempre usa tipo documento 99 (Consumidor Final)
- ❌ Nunca consulta tabla clientes
- ❌ Nunca captura CUIT/DNI
- **Impacto:** Incumple RG 5616 (obligatorio desde abril 2025)

### ¿Cliente vs Consumidor Final?
- Se captura si existe cliente (línea 3275 en api_servidor.php)
- Pero NO se usa para decidir tipo factura AÚN
- Falta: Mapeo cliente fiscalidad → tipo factura

### ¿Botón/checkbox efectivo?
- ❌ NO existe en config.php
- ❌ Actualmente: Efectivo = NO genera factura
- ❌ No-efectivo = SI genera factura (siempre C)

---

## 📊 TABLA DECISIÓN TIPO FACTURA

| Si Cliente | Condición IVA | Tipo Factura | Tipo Doc | DocNro | Estado |
|-----------|--------|----------|---------|--------|--------|
| ∅ (ninguno) | — | 11 (C) | 99 (CF) | 0 | ✅ OK |
| ✓ RI | 1 | 1 (A) | 80 | CUIT | ⚠️ NO IMPL |
| ✓ Monotributista | 6 | 11 (C) | 80 | CUIT | ⚠️ NO IMPL |
| ✓ CF sin datos | 5 | 11 (C) | 99 | 0 | ⚠️ NO IMPL |
| ✓ Exento | 4 | 6 (B) | 96 | 0 | ⚠️ NO IMPL |

**Estado actual:** TODOS usan fila 1 (siempre 11/99/0)

---

## 📁 ARCHIVOS CLAVE

```
frigo5demayo/
├── api_servidor.php              ← MODIFICAR línea 1462-1550
├── sistema/
│   ├── config.php                ← Agregar opciones UI para ARCA
│   ├── facturas_arca.php         ← Gestión de facturas (lectura)
│   └── afip/
│       ├── afip_ws.php           ← Comunicación AFIP (OK)
│       ├── afip_config_prod.php  ← Credenciales
│       └── keys/
│           ├── certificado.crt
│           └── MiClavePrivada.key
└── clientes.php                  ← Modificar tabla para condicion_iva_id
```

---

## ⚙️ CAMBIOS NECESARIOS

### PRIORIDAD 1: Fix Hardcoded

**En:** `api_servidor.php` línea 1462  
**Función:** `prepararComprobanteArcaPendiente()`  
**Cambio:**

```diff
- $addArca('idTipoFactura', '11');
- $addArca('tipoDoc', '99');
- $addArca('nroDoc', '0');

+ $tipoAuto = decidirTipoFacturaArcaAutomatico(
+     $idClienteVentaLegacy, $modoVenta, $conn
+ );
+ $addArca('idTipoFactura', (string)$tipoAuto['CbteTipo']);
+ $addArca('tipoDoc', (string)$tipoAuto['DocTipo']);
+ $addArca('nroDoc', (string)$tipoAuto['DocNro']);
```

### PRIORIDAD 2: Agregar tabla `clientes`

**Nuevas columnas:**
```sql
ALTER TABLE clientes ADD COLUMN IF NOT EXISTS condicion_iva_id INT DEFAULT 5;
ALTER TABLE clientes ADD COLUMN IF NOT EXISTS numero_documento VARCHAR(20);
ALTER TABLE clientes ADD COLUMN IF NOT EXISTS tipo_documento INT DEFAULT 80;
```

### PRIORIDAD 3: Config UI

**En:** `sistema/config.php` línea 620-700  
**Agregar campos:**
```html
<input type="checkbox" name="arca_facturar_efectivo"> Facturar con efectivo
<select name="arca_tipo_factura_default">
  <option value="6">Factura B (Mayorista default)</option>
  <option value="11" selected>Factura C (Consumidor Final)</option>
</select>
```

---

## 🔗 CADENA DE EJECUCIÓN

```
1. cajero.php (línea 3014)
   ↓
   api('cobrar_venta', {...})
   ↓
2. api_servidor.php (línea 3258)
   case 'cobrar_venta':
   ├─ Valida pagos
   ├─ Registra en balmanz_venta_pagos
   ├─ Llama for each pago:
   │  └─ registrarComprobanteDesdePagoBalmanz()
   │
3. api_servidor.php (línea 1394)
   function registrarComprobanteDesdePagoBalmanz()
   ├─ INSERT en comprobantes_pago
   ├─ Verifica si es NO-efectivo
   └─ if (esMetodoNoEfectivoBalmanz(...))
      └─
4. api_servidor.php (línea 1462)
   function prepararComprobanteArcaPendiente()
   ├─ INSERT en facturas_arca
   │  con: idTipoFactura='11'  ← PROBLEMA
   │       tipoDoc='99'        ← PROBLEMA
   │       nroDoc='0'          ← PROBLEMA
   └─
5. Factura en estado "Pendiente ARCA"
   Debe ser emitida luego manualmente
```

---

## ❌ Problemas Encontrados

| # | Problema | Línea | Archivo | Severidad |
|---|----------|-------|---------|-----------|
| 1 | Tipo factura hardcoded a 11 (C) | 1518 | api_servidor.php | 🔴 CRÍTICO |
| 2 | Tipo documento hardcoded a 99 (CF) | 1519 | api_servidor.php | 🔴 CRÍTICO |
| 3 | No captura CUIT/DNI cliente | 1520 | api_servidor.php | 🔴 CRÍTICO |
| 4 | No consulta condición IVA del cliente | — | api_servidor.php | 🟠 ALTO |
| 5 | No hay config para facturar efectivo | — | config.php | 🟠 ALTO |
| 6 | No hay select tipo factura en config | — | config.php | 🟡 MEDIO |
| 7 | No valida cliente fiscal pre-cobro | — | sistema/ | 🟡 MEDIO |
| 8 | RG 5616 no implementada (CondicionIVA) | — | api_servidor.php | 🟡 MEDIO |

---

## ✅ Lo que funciona

- ✅ Comunicación SOAP con AFIP (afip_ws.php OK)
- ✅ Tabla facturas_arca existe
- ✅ Generación de facturas al cobrar (sólo no-efectivo)
- ✅ Notas de Crédito funcionan bien
- ✅ Config básica AFIP en UI

---

## 🚀 Quick Win

Si tienes 2 horas → Fix los 8 problemas así:

### Paso 1 (15 min)
```php
// Crear función en api_servidor.php antes de cobrar_venta
function decidirTipoFacturaArcaAutomatico($idCliente, $conn) {
    if ($idCliente <= 0) return ['CbteTipo'=>11, 'DocTipo'=>99, 'DocNro'=>0];
    $res = $conn->query("SELECT condicion_iva_id FROM clientes WHERE idCliente=$idCliente");
    $cliente = $res ? $res->fetch_assoc() : null;
    $iv = (int)($cliente['condicion_iva_id'] ?? 5);
    if ($iv === 1) return ['CbteTipo'=>1, 'DocTipo'=>80, 'DocNro'=>$cliente['numero_documento']];
    if ($iv === 6) return ['CbteTipo'=>11, 'DocTipo'=>80, 'DocNro'=>$cliente['numero_documento']];
    if ($iv === 4) return ['CbteTipo'=>6, 'DocTipo'=>96, 'DocNro'=>0];
    return ['CbteTipo'=>11, 'DocTipo'=>99, 'DocNro'=>0];
}
```

### Paso 2 (10 min)
Reemplazar líneas 1518-1520 con:
```php
$tipoArc = decidirTipoFacturaArcaAutomatico($idClienteVentaLegacy, $conn);
$addArca('idTipoFactura', (string)$tipoArc['CbteTipo']);
$addArca('tipoDoc', (string)$tipoArc['DocTipo']);
$addArca('nroDoc', (string)$tipoArc['DocNro']);
```

### Paso 3 (15 min)
Agregar columnas a clientes:
```sql
ALTER TABLE clientes 
  ADD COLUMN condicion_iva_id INT DEFAULT 5,
  ADD COLUMN numero_documento VARCHAR(20),
  ADD COLUMN tipo_documento INT DEFAULT 80;
```

### Paso 4 (20 min)
UI en config.php (pestaña AFIP):
```html
<div class="form-group">
  <label>
    <input type="checkbox" name="arca_facturar_efectivo">
    Facturar también pagos en efectivo
  </label>
</div>
```

---

## 📋 Checklist Implementación

- [ ] Crear función `decidirTipoFacturaArcaAutomatico()`
- [ ] Reemplazar valores hardcoded línea 1518-1520
- [ ] Agregar parámetros a función `prepararComprobanteArcaPendiente()`
- [ ] ALTER TABLE clientes (agregar condicion_iva_id, etc)
- [ ] Agregar UI en config.php (checkbox efectivo + select tipo)
- [ ] Guardar opciones en tabla config
- [ ] Testear cobro de venta sin cliente
- [ ] Testear cobro de venta con cliente RI/Mono/CF
- [ ] Testear efectivo vs no-efectivo
- [ ] Validar facturas en HOMO AFIP

---

Documentos creados:
1. `RESUMEN_BUSQUEDA_FACTURAS_ARCA.md` — Análisis completo
2. `REFERENCIAS_DE_CODIGO_FACTURAS_ARCA.md` — Dónde modificar
3. `QUICK_REFERENCE_FACTURAS_ARCA.md` — Este archivo
