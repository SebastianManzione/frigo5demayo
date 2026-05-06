# REFERENCIAS DE CÓDIGO - FACTURAS ARCA

## 🔍 UBICACIONES ESPECÍFICAS

### 1. DECISION DE TIPO DE FACTURA EN COBRANZA

**Archivo:** [api_servidor.php](api_servidor.php)  
**Función:** `prepararComprobanteArcaPendiente()`  
**Líneas:** 1462-1550

**Código HARDCODED actual:**
```php
// LÍNEA 1518: Tipo de factura SIEMPRE 11 (Factura C)
$addArca('idTipoFactura', '11');

// LÍNEA 1519: Tipo de documento SIEMPRE 99 (Consumidor Final)
$addArca('tipoDoc', '99');

// LÍNEA 1520: Número de documento SIEMPRE 0
$addArca('nroDoc', '0');
```

**Lo que falta:**
- Función `decidirTipoFacturaArcaAutomatico($idCliente, $modoVenta, $conn)`
- Consulta a tabla `clientes` por `condicion_iva_id`
- Validación del tipo de documento del cliente

---

### 2. DONDE SE LLAMA FONción registrar FACTURA

**Archivo:** [api_servidor.php](api_servidor.php)  
**Endpoint:** `case 'cobrar_venta'`  
**Líneas:** 3258-3600

**Flujo:**
1. **Línea 3275-3300:** Se obtiene cliente de la venta
2. **Línea 3529:** Se itera sobre pagos validados
3. **Línea 3529:** Llama `registrarComprobanteDesdePagoBalmanz($conn, $idVentaLegacy, $ventaId, $pv, $idCajero)`

**Función wrapper:** `registrarComprobanteDesdePagoBalmanz()`
- **Linea:** 1394-1460
- `Línea 1462:** Verifica si es método NO efectivo
- `Línea 1462:** Llama `prepararComprobanteArcaPendiente()`

---

### 3. LOGICA DE VALIDACION A/B/C EN AFIP_WS.PHP

**Archivo:** [sistema/afip/afip_ws.php](sistema/afip/afip_ws.php)  
**Función:** Parte de `solicitar()` en clase `AfipWsfe`  
**Líneas:** 380-415

**Matriz de validación establecida:**
```php
// LÍNEA 389: Factura A + RI
if ($c['CbteTipo']===1 && $c['DocTipo']===80) $det['CondicionIVAReceptorId']=1;

// LÍNEA 390: Factura B + RI
elseif ($c['CbteTipo']===6 && $c['DocTipo']===80) $det['CondicionIVAReceptorId']=1;

// LÍNEA 391: Factura B + Exento
elseif ($c['CbteTipo']===6 && $c['DocTipo']===96) $det['CondicionIVAReceptorId']=4;

// LÍNEA 392: Factura B + CF
elseif ($c['CbteTipo']===6 && $c['DocTipo']===99) $det['CondicionIVAReceptorId']=5;

// LÍNEA 393: Factura C + Monotributista
elseif ($c['CbteTipo']===11 && $c['DocTipo']===80) $det['CondicionIVAReceptorId']=6;

// LÍNEA 394: Factura C + CF
elseif ($c['CbteTipo']===11 && $c['DocTipo']===99) $det['CondicionIVAReceptorId']=5;

// LÍNEA 406: VALIDACION: Factura B rechaza Monotributistas
if ($c['CbteTipo']===6 && ... $det['CondicionIVAReceptorId']===6)
    $validationErrors[] = "Factura B no puede emitirse a Monotributistas";

// LÍNEA 409: VALIDACION: Factura A solo para RI
if ($c['CbteTipo']===1 && ... $det['CondicionIVAReceptorId']!==1)
    $validationErrors[] = "Factura A solo puede emitirse a RI";
```

---

### 4. TABLA FACTURAS_ARCA - ESTRUCTURA

**Archivo:** [sistema/facturas_arca.php](sistema/facturas_arca.php)  
**Línea:** 150+ (inicio del archivo con `consultar()` queries)

**Donde se inserta:**
- [api_servidor.php](api_servidor.php) línea 1526: `INSERT INTO facturas_arca(...)`

**Campos principales capturados:**
```php
// LÍNEA 1510-1531
'idVenta'           // De venta legacy
'idComprobante'     // De comprobantes_pago
'idTipoFactura'     // 1/6/11 (A/B/C) → ACTUALMENTE HARDCODED 11
'ptoVenta'          // Desde config
'tipoDoc'           // 80/99 → ACTUALMENTE HARDCODED 99
'nroDoc'            // CUIT/DNI → ACTUALMENTE HARDCODED 0
'importeTotal'      // Calculado de monto
'importeNeto'       // Importeotal / 1.21
'importeIVA'        // ImporteTotal - ImporteNeto
'fechaEmision'      // NOW()
'concepto'          // 1 (default)
'observaciones'     // Auto-generado con nombre del método
```

---

### 5. CONFIGURACION AFIP EN UI

**Archivo:** [sistema/config.php](sistema/config.php)  
**Tab:** "AFIP/ARCA"  
**Líneas:** 620-720

**Campos guardados en tabla `config`:**
```php
// LÍNEA 48-55: Campos POST procesados
'afip_cuit'              // Línea 49
'afip_production'        // Línea 50: checkbox (1/0)
'afip_pto_vta'           // Línea 51: punto de venta
'afip_razon_social'      // Línea 52
'afip_inicio_actividades' // Línea 53
'afip_condicion_iva'     // Línea 54
'afip_ingresos_brutos'   // Línea 55
```

**UI Form:**
```html
<!-- LÍNEA 655: Input punto de venta -->
<input type="number" name="afip_pto_vta" value="<?=...?>" min="1" max="9999">

<!-- LÍNEA 663: Condición IVA del EMISOR (no del cliente) -->
<select name="afip_condicion_iva">
  <option>Responsable Inscripto</option>
  <option>Responsable Monotributo</option>
  <option>Exento</option>
</select>

<!-- LÍNEA 667: Checkbox producción -->
<input type="checkbox" name="afip_production" value="1" checked?>
```

**🔴 FALTA:**
- ❌ Checkbox para facturar con efectivo
- ❌ Option para tipo de factura por defecto
- ❌ Settings para validación cliente fiscal

---

### 6. FLUJO LEGACYCOMPROBANTES PAGO

**Archivo:** [api_servidor.php](api_servidor.php)  
**Función:** `registrarComprobanteDesdePagoBalmanz()`  
**Líneas:** 1394-1460

```php
// LÍNEA 1407: Mapea método a origen
$origen = mapearOrigenComprobantePorMetodo($codigoMetodo);

// LÍNEA 1423-1430: Llena estructura INSERT
$addC('idVenta', (string)$idVentaLegacy);
$addC('archivo', "''");
$addC('estado', "'aprobado'");
$addC('idOrigenComprobante', (string)$origen);
$addC('referenciaPago', "'{$ref}'");
$addC('monto', number_format($monto, 2, '.', ''));

// LÍNEA 1435: INSERT en comprobantes_pago
$sqlComp = "INSERT INTO comprobantes_pago (...) VALUES (...)";

// LÍNEA 1440: Si es NO efectivo → LLAMA A PREPARACIÓN DE ARCA
if (esMetodoNoEfectivoBalmanz($codigoMetodo)) {
    prepararComprobanteArcaPendiente($conn, $idVentaLegacy, $idComprobante, ...);
}
```

**Función helper:**
```php
// LÍNEA 1453: Determina si es no-efectivo
function esMetodoNoEfectivoBalmanz(string $codigoMetodo): bool {
    $codigo = strtolower(trim($codigoMetodo));
    return !in_array($codigo, ['efectivo', 'cash', 'efvo'], true);
}
```

---

### 7. VALIDACION DE CLIENTE EN COBRANZA

**Archivo:** [api_servidor.php](api_servidor.php)  
**Ubicación:** Dentro de `case 'cobrar_venta'`  
**Líneas:** 3275-3360

```php
// LÍNEA 3275: ID cliente original de venta
$idClienteOriginalVenta = (int)($venta['id_cliente'] ?? 0);
$idClienteVentaCobro = $idClienteOriginalVenta;

// LÍNEA 3278: Si no hay cliente → busca en pedidos de preparación
if ($idClienteVentaCobro <= 0) {
    $resCliPedido = $conn->query("
        SELECT p.idCliente, p.nombreCliente, p.tipoPrecio
        FROM balmanz_ventas v
        LEFT JOIN pedidos_preparacion p ON p.idPedidoPrep = v.id_pedido_prep
        WHERE v.venta_id = '$ventaId'
        LIMIT 1
    ");
    if ($resCliPedido && $resCliPedido->num_rows > 0) {
        $rowCliPedido = $resCliPedido->fetch_assoc();
        $idClientePedido = (int)($rowCliPedido['idCliente'] ?? 0);
        if ($idClientePedido > 0) {
            $idClienteVentaCobro = $idClientePedido;
            // LINEA 3282: Se detecta modo de venta
            $modoVentaClienteCobro = $tipoPrecioPedido === 'mayorista' ? 'mayorista' : 'minorista';
        }
    }
}

// LÍNEA 3285: Se usa para validar cuenta corriente
if ($montoCuentaCorriente > 0) {
    if ($idClienteVentaCobro <= 0) {
        $response['error'] = 'No se puede cobrar a CC sin cliente';
    }
}
```

**🔴 FALTA:**
- Aquí se TIENE el `$idClienteVentaCobro` y `$modoVentaClienteCobro`
- Pero NO se pasa a `prepararComprobanteArcaPendiente()`
- Debería pasar estos valores para decidir tipo factura

---

### 8. GENERACION DE NC (NOTAS DE CREDITO)

**Archivo:** [sistema/facturas_arca.php](sistema/facturas_arca.php)  
**Líneas:** 190-250

```php
// LÍNEA 170: Se detecta tipo de NC según factura original
$tipoFacturaOrig = (int)$facturaOrig['idTipoFactura'];
$tipoNC = match($tipoFacturaOrig) {
    6  => 8,   // NC B (si factura original es B)
    11 => 13,  // NC C (si factura original es C)
    default => 3, // NC A
};

// LÍNEA 230+: Se arma comprobante de NC
$compNC = [
    'PtoVta'     => $ptoVtaNC,
    'CbteTipo'   => $tipoNC,        // Aquí SÍ usa lógica correcta
    'Concepto'   => 1,
    'DocTipo'    => (int)$facturaOrig['DocTipo'],
    'DocNro'     => (int)$facturaOrig['DocNro'],
    ...
];

// LÍNEA 250+: Se envía a AFIP con factura referenciada
$cbteAsoc = [[
    'Tipo'   => $tipoFacturaOrig,   // Tipo original
    'PtoVta' => $ptoVtaNC,
    'Nro'    => (int)$facturaOrig['idComprobanteAfip']
]];
```

**Nota:** Las NC sí tienen lógica decente, pero las facturas iniciales NO.

---

## 📌 COMO NAVEGAR EL CÓDIGO

### Para entender decisión de tipo:
1. Ver `afip_ws.php` línea 389-415 (matriz válida)
2. Comparar con `api_servidor.php` línea 1518-1520 (actual hardcoded)
3. Proponer nueva lógica en `decidirTipoFacturaArcaAutomatico()`

### Para entender flujo de cobro:
1. `cajero.php` línea 3014 → `api('cobrar_venta')`
2. `api_servidor.php` línea 3258 → `case 'cobrar_venta'`
3. `api_servidor.php` línea 3529 → `registrarComprobanteDesdePagoBalmanz()`
4. `api_servidor.php` línea 1462 → `prepararComprobanteArcaPendiente()`
5. `api_servidor.php` línea 1526 → INSERT en `facturas_arca`

### Para modificar configuración:
1. `sistema/config.php` línea 48-55 → POST processing
2. `sistema/config.php` línea 620-700 → UI form HTML
3. Tabla `config` en BD frigo5demayo

### Para testear AFIP:
1. `sistema/afip/afip_ws.php` → clases principales
2. `sistema/afip/afip_config_prod.php` → credenciales
3. `sistema/afip/` → carpeta keys con certificados

---

## 🎯 TEMPLATE PARA IMPLEMENTACIÓN

**Paso 1:** Crear función en `api_servidor.php`

```php
/**
 * Decide tipo de factura ARCA basado en cliente y modo de venta
 * @param int $idCliente ID del cliente (0 si no hay cliente)
 * @param string $modoVenta 'mayorista' o 'minorista'
 * @param mysqli $conn
 * @return array ['CbteTipo' => int, 'DocTipo' => int, 'DocNro' => int, 'CondicionIVAReceptorId' => int]
 */
function decidirTipoFacturaArcaAutomatico(int $idCliente, string $modoVenta, mysqli $conn): array {
    $modoVenta = strtolower(trim($modoVenta ?? 'minorista'));
    
    // Sin cliente → CF minorista
    if ($idCliente <= 0) {
        return [
            'CbteTipo' => 6,  // o 11 si quieren C
            'DocTipo' => 99,
            'DocNro' => 0,
            'CondicionIVAReceptorId' => 5
        ];
    }
    
    // Consultar cliente
    $resClient = $conn->query("
        SELECT 
            condicion_iva_id,
            numero_documento,
            tipo_documento
        FROM clientes 
        WHERE idCliente = $idCliente 
        LIMIT 1
    ");
    
    if (!$resClient || $resClient->num_rows === 0) {
        // Cliente no existe o sin datos fiscales
        return [
            'CbteTipo' => 6,
            'DocTipo' => 99,
            'DocNro' => 0,
            'CondicionIVAReceptorId' => 5
        ];
    }
    
    $cliente = $resClient->fetch_assoc();
    $condicionIVA = (int)($cliente['condicion_iva_id'] ?? 0);
    $nroDoc = (int)($cliente['numero_documento'] ?? 0);
    
    // Si está sin condición IVA definida...
    if (!$condicionIVA) {
        // Por defecto según modo
        if ($modoVenta === 'mayorista') {
            return ['CbteTipo' => 6, 'DocTipo' => 99, 'DocNro' => 0, 'CondicionIVAReceptorId' => 5];
        } else {
            return ['CbteTipo' => 11, 'DocTipo' => 99, 'DocNro' => 0, 'CondicionIVAReceptorId' => 5];
        }
    }
    
    // Según condición IVA...
    if ($condicionIVA === 1) {  // RI
        return ['CbteTipo' => 1, 'DocTipo' => 80, 'DocNro' => $nroDoc, 'CondicionIVAReceptorId' => 1];
    }
    
    if ($condicionIVA === 6) {  // Monotributista
        return ['CbteTipo' => 11, 'DocTipo' => 80, 'DocNro' => $nroDoc, 'CondicionIVAReceptorId' => 6];
    }
    
    if ($condicionIVA === 4) {  // Exento
        return ['CbteTipo' => 6, 'DocTipo' => 96, 'DocNro' => 0, 'CondicionIVAReceptorId' => 4];
    }
    
    // Default CF
    return ['CbteTipo' => 11, 'DocTipo' => 99, 'DocNro' => 0, 'CondicionIVAReceptorId' => 5];
}
```

**Paso 2:** Reemplazar líneas 1518-1520 en `prepararComprobanteArcaPendiente()`

```php
// REEMPLAZAR ESTO:
$addArca('idTipoFactura', '11');
$addArca('tipoDoc', '99');
$addArca('nroDoc', '0');

// CON ESTO:
$tipoDecidido = decidirTipoFacturaArcaAutomatico(
    $idClienteVentaLegacy,
    'minorista',  // O pasar $modoVenta si disponible
    $conn
);
$addArca('idTipoFactura', (string)$tipoDecidido['CbteTipo']);
$addArca('tipoDoc', (string)$tipoDecidido['DocTipo']);
$addArca('nroDoc', (string)$tipoDecidido['DocNro']);
```

**Paso 3:** Agregar parámetro a función de llamada

```php
// LÍNEA 1462: Pasar $idClienteVentaCobro
prepararComprobanteArcaPendiente(
    $conn,
    $idVentaLegacy,
    $idComprobante,
    $monto,
    $codigoMetodo,
    $nombreMetodo,
    $referenciaPago,
    $idClienteVentaCobro,    // ← NUEVO
    $modoVentaClienteCobro   // ← NUEVO
);
```

---

Archivo generado: `REFERENCIAS_DE_CODIGO_FACTURAS_ARCA.md`
