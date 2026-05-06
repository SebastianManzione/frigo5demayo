# RESUMEN BÚSQUEDA: GENERACIÓN DE FACTURAS ARCA

**Fecha:** 28 de marzo de 2026  
**Scope:** Frigo5DeMayo - Sistema de facturación ARCA

---

## 📁 ARCHIVOS ENCONTRADOS

### 🔴 Archivos CRÍTICOS (infraestructura ARCA)

| Archivo | Ubicación | Descripción |
|---------|-----------|-------------|
| **afip_ws.php** | `sistema/afip/afip_ws.php` | Comunicación SOAP con AFIP (WSAA + WSFEv1 + WS_SR_CONSTANCIA) |
| **facturas_arca.php** | `sistema/facturas_arca.php` | Gestión UI de facturas, generación de NC (Notas de Crédito) |
| **importar_factura_afip.php** | `sistema/afip/importar_factura_afip.php` | Importar facturas desde AFIP a BD local |
| **api_servidor.php** | `api_servidor.php` | Endpoint `cobrar_venta` que genera facturas automáticamente |
| **config.php** | `sistema/config.php` | Configuración AFIP (CUIT, punto de venta, modo producción) |

### 🟡 Carpeta AFIP (soporte)
```
sistema/afip/
├── afip_ws.php                  # Lógica de facturación
├── afip_config_prod.php         # Config producción (CRÍTICO)
├── afip_cache_shared/           # Cache de TA (tokens de autenticación)
├── keys/                        # Certificados (certificado.crt, MiClavePrivada.key)
├── consultar_facturas_afip.php  # UI para consultar facturas
└── consultar_puntos_venta.php   # UI para gestión de puntos de venta
```

---

## 🔄 FLUJO DE GENERACIÓN DE FACTURAS

```
1. COBRAR VENTA (cajero.php → api_servidor.php)
   │
   ├─> Endpoint: POST /api_servidor.php?action=cobrar_venta
   │   └─> Línea 3258 en api_servidor.php
   │
   ├─> Valida y registra pagos
   │   └─> Tabla: balmanz_venta_pagos
   │
   ├─> Llamar: registrarComprobanteDesdePagoBalmanz()  [Línea 1394]
   │   │
   │   ├─> Si método = NO EFECTIVO
   │   │   └─> Llamar: prepararComprobanteArcaPendiente()  [Línea 1462]
   │   │       ├─> INSERT en tabla facturas_arca
   │   │       ├─> Tipo factura: HARDCODED = 11 (Factura C)  ⚠️ PROBLEMA
   │   │       ├─> Tipo documento: HARDCODED = 99 (CF)  ⚠️ PROBLEMA
   │   │       ├─> DocNro: HARDCODED = 0  ⚠️ PROBLEMA
   │   │       └─> Status: "Pendiente ARCA"
   │   │
   │   └─> Si método = EFECTIVO
   │       └─> NO genera factura ARCA
   │
   └─> ✅ Venta cobrada registrada
```

---

## ⚙️ LÓGICA ACTUAL DE DECISIÓN DE TIPO FACTURA

### En `afip_ws.php` (Líneas 389-394)

**Matriz de validación de Tipo + Condición IVA:**

| CbteTipo | DocTipo | CondicionIVAReceptor | Descripción |
|----------|---------|---------------------|-------------|
| **1** | 80 | 1 | ✅ Factura A → Responsable Inscripto |
| **6** | 80 | 1 | ✅ Factura B → Responsable Inscripto (default) |
| **6** | 96 | 4 | ✅ Factura B → Exento |
| **6** | 99 | 5 | ✅ Factura B → Consumidor Final |
| **11** | 80 | 6 | ✅ Factura C → Monotributista |
| **11** | 99 | 5 | ✅ Factura C → Consumidor Final |

**Validaciones implementadas:**
- ❌ Factura B NO puede ir a Monotributistas (error)
- ❌ Factura A SOLO para RI (error)

### En `prepararComprobanteArcaPendiente()` (Líneas 1462-1550)

🔴 **CRÍTICO:** Genera facturas HARDCODED:
```php
$addArca('idTipoFactura', '11');        // SIEMPRE Factura C
$addArca('tipoDoc', '99');              // SIEMPRE Consumidor Final
$addArca('nroDoc', '0');                // SIEMPRE sin documento específico
```

---

## ✅ VALIDACIÓN DE DATOS FISCALES

### Datos capturados al cobrar:

```php
// En cobrar_venta (api_servidor.php, línea 3275):
$idClienteVentaCobro    // ID cliente (si existe)
$nombreClienteVentaCobro  // Nombre cliente
$modoVentaClienteCobro    // 'mayorista' vs 'minorista'
```

### PERO NO SE USAN para decidir tipo factura:

📍 **Falta lógica** en `prepararComprobanteArcaPendiente()`:
- No valida si cliente es mayorista/minorista
- No consulta tabla clientes por CUIT/DNI
- No verifica condición IVA del cliente
- No aplica lógica automática de tipo A/B/C

---

## 🔧 CONFIGURACIÓN ARCA DISPONIBLE

### En `sistema/config.php` (Tab "AFIP/ARCA")

**Campos configurables:**
- ✅ `afip_cuit` — CUIT del emisor (solo números)
- ✅ `afip_pto_vta` — Punto de venta (asignado por AFIP)
- ✅ `afip_razon_social` — Nombre empresa
- ✅ `afip_production` — Checkbox: modo producción vs testing
- ✅ `afip_condicion_iva` — Condición IVA del emisor
- ✅ `afip_inicio_actividades` — Fecha inicio actividades
- ✅ `afip_ingresos_brutos` — IIBB número

**Guardado:** Tabla `config` (BD frigo5demayo)

### 🔴 FALTA:
- ❌ Opción para habilitar/deshabilitar factura por efectivo
- ❌ Opción para seleccionar tipo de factura por defecto (A/B/C)
- ❌ Validación de cliente vs consumidor final automática
- ❌ Mapeo de clientes a condición IVA (RI/Monotributista/CF/Exento)

---

## 📊 TABLA `facturas_arca` - ESTRUCTURA

```sql
-- Campos relevantes encontrados:
idFacturaArca (INT PRIMARY KEY AUTO_INCREMENT)
idVenta (INT)
idComprobante (INT)
idTipoFactura (INT)          -- 1=FacA, 6=FacB, 11=FacC, 3=NCA, 8=NCB, 13=NCC
PtoVta (INT)
CbteTipo (INT)               -- Mismo que idTipoFactura
DocTipo (INT)                -- 80=DNI, 96=Exento, 99=Consumidor Final
DocNro (INT)
idComprobanteAfip (INT)      -- Número de factura asignado por AFIP
cae (VARCHAR)                -- Código de Autorización Electrónica
caeVencimiento (DATE)
ImpNeto (DECIMAL)
ImpIva (DECIMAL)
ImpTotal (DECIMAL)
rSocial (VARCHAR)            -- Razón social cliente
fechaEmision (DATETIME)
concepto (INT)
observaciones (TEXT)
idFacturaReferencia (INT)    -- Para Notas de Crédito
estado (VARCHAR)
```

---

## 🚨 PROBLEMAS IDENTIFICADOS

### 1️⃣ Tipo de Factura HARDCODED

**Línea 1518** en `api_servidor.php`:
```php
$addArca('idTipoFactura', '11');  // SIEMPRE Factura C (INCORRECTO)
```

**Impacto:**
- ❌ Todas las facturas son tipo C (Consumidor Final / Monotributista)
- ❌ No se emite Factura A para responsables inscriptos
- ❌ No se emite Factura B para mayoristas normales

---

### 2️⃣ Tipo de Documento HARDCODED

**Línea 1519** en `api_servidor.php`:
```php
$addArca('tipoDoc', '99');  // SIEMPRE Consumidor Final (INCORRECTO)
```

**Impacto:**
- ❌ No se captura CUIT/DNI del cliente
- ❌ Imposible validar condición IVA en AFIP
- ❌ No cumple requisito RG 5616 (Condición IVA obligatoria desde 15/04/2025)

---

### 3️⃣ Número de Documento = 0

**Línea 1520** en `api_servidor.php`:
```php
$addArca('nroDoc', '0');  // INCORRECTO
```

**Impacto:**
- ❌ Rechazo AFIP si DocTipo ≠ 99
- ❌ Imposible identificar cliente

---

### 4️⃣ NO SE VALIDA CLIENTE FISCAL

**Falta:** Lógica que valide:
- ¿Cliente es mayorista o minorista?
- ¿Cliente tiene CUIT registrado?
- ¿Cuál es su condición IVA (RI/Monotributista/CF)?
- ¿Es venta a consumidor final (sin cliente)?

---

### 5️⃣ NO EXISTE OPCIÓN DE FACTURA POR EFECTIVO

**Problema:** 
- En `prepararComprobanteArcaPendiente()` línea 1462
- Solo genera factura si método ≠ efectivo
- Pero **NO hay configuración para habilitar factura con efectivo**
- **NO hay lógica para elegir A/B/C basado en cliente**

---

### 6️⃣ FALTA CONFIGURACIÓN EN UI

**En `sistema/config.php`:** Tab AFIP no tiene:
- ❌ Checkbox "Generar factura con efectivo"
- ❌ Dropdown "Tipo de factura por defecto (A/B/C)"
- ❌ Sección "Mapeo de clientes a Condición IVA"

---

### 7️⃣ FALTA VALIDACIÓN RG 5616

**Regulación:** Desde 15/04/2025, ARCA rechazará facturas sin `CondicionIVAReceptorId`

**Estado actual:**
- ✅ En `afip_ws.php` hay auto-asignación (línea 389-402)
- ❌ Pero no es usada en `prepararComprobanteArcaPendiente()`
- ❌ Falta envío a AFIP en estructura `solicitar()`

---

### 8️⃣ COBRAR TICKET NO GENERA FACTURA

**Comportamiento actual:**
- Pago efectivo = NO genera factura ARCA
- Pago NO efectivo (débito, etc) = SI genera factura ARCA (Factura C de CF)

**¿Es correcto?** DEPENDE:
- Si el negocio quiere facturar TODO = ❌ Problema
- Si el negocio quiere facturar solo pagos de tarjeta = ✅ OK

---

## 💡 QUÉ FALTA IMPLEMENTAR

### PRIORIDAD ALTA

1. **Función `decidirTipoFacturaArcaAutomatico()`**
   - Input: `id_cliente`, `modo_venta`
   - Output: `(CbteTipo, DocTipo, DocNro, CondicionIVAReceptorId)`
   - Lógica:
     - Si cliente existe → consultar su condición IVA
     - Si cliente mayorista sin condición definida → Factura B (RI)
     - Si cliente minorista → Factura C (CF) O Factura B (CF)
     - Si sin cliente → Factura C (CF)

2. **Reemplazar HARDCODED en `prepararComprobanteArcaPendiente()`**
   ```php
   $resultado = decidirTipoFacturaArcaAutomatico(
       $idClienteVenta,
       $modoVentaClienteCobro
   );
   $addArca('idTipoFactura', (string)$resultado['CbteTipo']);
   $addArca('tipoDoc', (string)$resultado['DocTipo']);
   $addArca('nroDoc', (string)$resultado['DocNro']);
   ```

3. **Tabla `clientes` - Agregar columnas**
   - `condicion_iva_id` (1=RI, 6=Monotributista, 5=CF, etc)
   - `cuit_cliente` (para validación AFIP)
   - `tipo_documento` (80=DNI, 86=CUIT, etc)
   - `numero_documento`

4. **UI en `sistema/config.php`**
   - Agregar campo "Generar factura en efectivo" (checkbox)
   - Agregar dropdown "Tipo de factura default" (si admin no quiere inteligencia)

5. **Validación antes de cobrar**
   - Si cliente no tiene condición IVA → mostrar warning
   - Si cliente mayorista sin CUIT → mostrar warning

### PRIORIDAD MEDIA

6. **Función `validarClienteFiscalArcaAFIP()`**
   - Consultar constancia de inscripción en AFIP (WS_SR_CONSTANCIA)
   - Verificar CUIT válido
   - Obtener condición IVA real

7. **Endpoint para generar factura ARCA manualmente**
   - Si quieren cambiar tipo post-cobro
   - O generar factura al efectivo aunque se haya cobrado así

8. **Reportes de facturas ARCA**
   - Filtrar por período, tipo, cliente
   - Ver estado (Pendiente vs Emitido vs Error)

### PRIORIDAD BAJA

9. **Sincronización bidireccional con AFIP**
   - Verificar CAE de facturas pendientes
   - Actualizar estado en BD

10. **Customizaciones por cliente**
    - Algunos clientes siempre Factura B
    - Otros siempre CF (consumidor final)

---

## 📝 LÓGICA RECOMENDADA: DECIDIR TIPO FACTURA

```python
def decidir_tipo_factura(id_cliente, modo_venta):
    """
    Determina tipo de factura A/B/C basado en cliente
    
    Returns: {
        'CbteTipo': 1|6|11,
        'DocTipo': 80|96|99|86,
        'DocNro': nro_documento,
        'CondicionIVAReceptorId': 1|4|5|6
    }
    """
    
    # Caso 1: Sin cliente → Consumidor Final
    if not id_cliente:
        return {
            'CbteTipo': 11,           # Factura C
            'DocTipo': 99,            # Consumidor Final
            'DocNro': 0,
            'CondicionIVAReceptorId': 5
        }
    
    # Caso 2: Cliente existe → consultar datos fiscales
    cliente = BD.consultar_cliente(id_cliente)
    
    if not cliente['condicion_iva_id']:
        # Warning: cliente sin datos fiscales
        # Default a Factura B - Consumidor Final
        return {
            'CbteTipo': 6,
            'DocTipo': 99,
            'DocNro': 0,
            'CondicionIVAReceptorId': 5
        }
    
    condicion_iva = cliente['condicion_iva_id']
    doc_nro = cliente.get('numero_documento', 0)
    
    if condicion_iva == 1:  # RI (Responsable Inscripto)
        return {
            'CbteTipo': 1,            # Factura A
            'DocTipo': 80,            # CUIT
            'DocNro': doc_nro,
            'CondicionIVAReceptorId': 1
        }
    
    elif condicion_iva == 6:  # Monotributista
        return {
            'CbteTipo': 11,           # Factura C
            'DocTipo': 80,            # CUIT
            'DocNro': doc_nro,
            'CondicionIVAReceptorId': 6
        }
    
    elif condicion_iva == 4:  # Exento
        return {
            'CbteTipo': 6,            # Factura B
            'DocTipo': 96,            # Exento
            'DocNro': 0,
            'CondicionIVAReceptorId': 4
        }
    
    else:  # CF u otro
        return {
            'CbteTipo': 6 if modo_venta == 'mayorista' else 11,
            'DocTipo': 99,            # CF
            'DocNro': 0,
            'CondicionIVAReceptorId': 5
        }
```

---

## 🎯 RESUMEN ACCIONABLE

| Aspecto | Estado | Acción |
|--------|--------|--------|
| **Comunicación AFIP** | ✅ Implementado | - |
| **Tabla facturas_arca** | ✅ Existe | - |
| **Generación al cobrar** | ⚠️ Parcial (solo no-efectivo) | Revisar si es correcta |
| **Tipo A/B/C automático** | ❌ NO EXISTE | IMPLEMENTAR |
| **Validación cliente fiscal** | ❌ NO EXISTE | IMPLEMENTAR |
| **Facilidad con efectivo** | ❌ NO EXISTE | AGREGAR CONFIG |
| **Condición IVA cliente** | ❌ NO SE CAPTURA | IMPLEMENTAR |
| **UI Configuración AFIP** | ⚠️ Básica | MEJORAR |

---

## 📞 PRÓXIMOS PASOS RECOMENDADOS

1. **Confirmar requisito:** ¿Facturar TODAS las ventas o solo pagos NO-efectivo?
2. **Diseñar tabla clientes:** Agregar `condicion_iva_id`, `cuit`, `tipo_doc`, `nro_doc`
3. **Implementar lógica inteligente:** Función `decidirTipoFactura()`
4. **Testear en HOMO:** Antes de producción
5. **Documentar en tickets:** Reglas de negocio para cada tipo A/B/C
