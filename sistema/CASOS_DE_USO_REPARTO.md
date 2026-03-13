# 📚 CASOS DE USO - SISTEMA DE REPARTO

## CASO 1: Cargar Stock Normal a Vehículo

### Escenario:
Juan (empleado) necesita cargar 10kg de asado y 5kg de vacío a la camioneta ABC-123.

### Pasos:
1. **Acceder:** `/sistema/vehiculo_stock_alta.php`
2. **Seleccionar productos:**
   - Buscar "Asado" → Agregar cantidad: 10
   - Buscar "Vacío" → Agregar cantidad: 5
3. **Continuar:** Click en "Seleccionar Vehículo y Cargar"
4. **Seleccionar vehículo:** ABC-123
5. **Confirmar:** Click en "Confirmar Carga"

### Resultado:
```
✅ Se cargaron 2 productos al vehículo correctamente

Stock Central:
- Asado: 50kg → 40kg (se descontaron 10kg)
- Vacío: 30kg → 25kg (se descontaron 5kg)

Stock en ABC-123:
+ Asado: 10kg
+ Vacío: 5kg

Movimientos registrados:
- Carga de Asado (10kg) por Juan el 16/11/2025 10:30
- Carga de Vacío (5kg) por Juan el 16/11/2025 10:30
```

---

## CASO 2: Devolver Stock No Vendido

### Escenario:
Al final del día, ABC-123 no vendió 3kg de asado. Necesita devolverlo al depósito.

### Pasos:
1. **Acceder:** `/sistema/vehiculo_stock.php?idVehiculo=1`
2. **Localizar producto:** Asado (10kg)
3. **Click en "Devolver"**
4. **Agregar nota (opcional):** "No se vendió, devuelvo al depósito"
5. **Confirmar devolución**

### Resultado:
```
✅ Stock devuelto exitosamente al depósito

Stock Central:
- Asado: 40kg → 50kg (se devolvieron 10kg)

Stock en ABC-123:
- Asado: 10kg → 0kg

Movimientos registrados:
- Devolución de Asado (10kg) por Juan el 16/11/2025 18:00
  Nota: "No se vendió, devuelvo al depósito"
```

---

## CASO 3: Cargar Pieza Individual (Peso Variable)

### Escenario:
Necesito cargar la pieza #456 (Bife de Chorizo de 2.350kg) al vehículo DEF-789.

### Pasos:
1. **Acceder:** `/sistema/vehiculo_stock_piezas.php`
2. **Buscar pieza:** #456 en la tabla
3. **Click en "Cargar"**
4. **Seleccionar vehículo:** DEF-789
5. **Confirmar**

### Resultado:
```
✅ Stock cargado exitosamente al vehículo

Pieza #456:
- Producto: Bife de Chorizo
- Peso: 2.350kg
- Estado: VENDIDO (asignado a vehículo)

Stock en DEF-789:
+ Bife de Chorizo (Pieza #456): 2.350kg

Movimientos registrados:
- Carga de Bife de Chorizo (2.350kg) - Pieza #456
  por María el 16/11/2025 11:00
```

---

## CASO 4: Consultar Historial de Movimientos

### Escenario:
Necesito ver todos los movimientos de ABC-123 durante noviembre.

### Pasos:
1. **Acceder:** `/sistema/vehiculo_movimientos.php?idVehiculo=1`
2. **Filtrar:**
   - Desde: 01/11/2025
   - Hasta: 30/11/2025
3. **Click en "Buscar"**

### Resultado:
```
Mostrando 15 registros

┌──────────────┬────────────┬──────────────┬──────────┬─────────┐
│ Fecha        │ Tipo       │ Producto     │ Cantidad │ Usuario │
├──────────────┼────────────┼──────────────┼──────────┼─────────┤
│ 16/11 18:00  │ Devolución │ Asado        │ 10kg     │ Juan    │
│ 16/11 14:30  │ Venta      │ Vacío        │ 2.5kg    │ Pedro   │
│ 16/11 10:30  │ Carga      │ Vacío        │ 5kg      │ Juan    │
│ 16/11 10:30  │ Carga      │ Asado        │ 10kg     │ Juan    │
│ ...          │ ...        │ ...          │ ...      │ ...     │
└──────────────┴────────────┴──────────────┴──────────┴─────────┘
```

---

## CASO 5: Error - Stock Insuficiente

### Escenario:
Intentar cargar 50kg de asado cuando solo hay 40kg disponibles.

### Pasos:
1. Acceder a vehiculo_stock_alta.php
2. Seleccionar Asado → Cantidad: 50
3. Agregar al carrito
4. Seleccionar vehículo y confirmar

### Resultado:
```
❌ Error

No se pudo cargar ningún producto:
- Asado: Stock insuficiente. Disponible: 40

Acción sugerida:
→ Modificar cantidad a 40kg o menos
→ Verificar stock central en /sistema/stock_general.php
```

---

## CASO 6: Estadísticas en Tiempo Real

### Escenario:
Ver rendimiento del vehículo ABC-123 hoy.

### Pasos:
1. **Acceder:** `/sistema/vehiculo_stock.php?idVehiculo=1`

### Resultado (Dashboard):
```
┌─────────────────────────────────────────────────────┐
│  📦 Productos en Stock      🔢 5                    │
│  ⚖️  Kg Totales              🔢 45.5                │
│  💰 Valor Stock             🔢 $22,750.00           │
│  🛒 Ventas Hoy              🔢 12 ($15,000)         │
└─────────────────────────────────────────────────────┘

Stock Actual:
- Asado: 10kg ($5,000)
- Vacío: 5kg ($2,500)
- Bife de Chorizo (Pieza #456): 2.35kg ($1,175)
- ...
```

---

## CASO 7: Devolución con Nota

### Escenario:
Devolver producto por mala calidad.

### Pasos:
1. Acceder a vehiculo_stock.php
2. Click en "Devolver" del producto afectado
3. **Agregar nota:** "Producto con cambio de color, no apto para venta"
4. Confirmar

### Resultado:
```
✅ Stock devuelto exitosamente al depósito

Movimiento registrado:
- Tipo: Devolución
- Producto: Asado (5kg)
- Usuario: Juan
- Fecha: 16/11/2025 17:30
- Nota: "Producto con cambio de color, no apto para venta"

Acción recomendada:
→ Verificar calidad del producto devuelto
→ Marcar como descarte si corresponde
```

---

## CASO 8: Carga Parcial (Con Errores)

### Escenario:
Cargar 3 productos, pero uno no tiene stock suficiente.

### Pasos:
1. Agregar al carrito:
   - Asado: 10kg ✅
   - Vacío: 100kg ❌ (solo hay 30kg)
   - Chorizo: 5kg ✅
2. Confirmar carga

### Resultado:
```
⚠️ Carga parcial

Se cargaron 2 productos, pero hubo errores:
✅ Asado: 10kg
❌ Vacío: Stock insuficiente. Disponible: 30
✅ Chorizo: 5kg

Stock cargado al vehículo:
- Asado: 10kg
- Chorizo: 5kg

Producto NO cargado:
- Vacío (solicitado: 100kg, disponible: 30kg)
```

---

## CASO 9: Verificar Stock Antes de Vender

### Escenario:
Un cliente quiere comprar 8kg de asado desde el vehículo que solo tiene 5kg.

### Código de validación:
```php
$validacion = validarStockVehiculo(
    $idVehiculo = 1, 
    $idProducto = 5, 
    $cantidad = 8
);

if (!$validacion['disponible']) {
    echo "Stock insuficiente en vehículo.";
    echo "Disponible: " . $validacion['stockActual'] . "kg";
    echo "Solicitado: 8kg";
}
```

### Resultado:
```
❌ Stock insuficiente en vehículo
Disponible: 5kg
Solicitado: 8kg

Opciones:
1. Vender solo 5kg
2. Cargar más stock al vehículo desde depósito central
3. Coordinar entrega desde depósito central
```

---

## CASO 10: Auditoría Completa

### Escenario:
Revisar TODOS los movimientos de un vehículo para auditoría contable.

### Consulta SQL:
```sql
SELECT 
    mv.fecha,
    mv.tipo,
    p.nombre as producto,
    mv.cantidad,
    mv.precio,
    (mv.cantidad * mv.precio) as total,
    u.nombre as usuario,
    mv.nota
FROM movimientos_vehiculo mv
INNER JOIN productos p ON mv.idProducto = p.idProducto
LEFT JOIN usuarios u ON mv.idUsuario = u.idUsuario
WHERE mv.idVehiculo = 1
ORDER BY mv.fecha DESC;
```

### O desde interfaz:
1. Acceder a `/sistema/vehiculo_movimientos.php?idVehiculo=1`
2. Seleccionar rango completo (todo el año)
3. Exportar a Excel o Imprimir

---

## 🎯 BENEFICIOS DEL SISTEMA

✅ **Evita venta duplicada:** No se puede vender lo mismo en tienda y en vehículo  
✅ **Trazabilidad total:** Sabes exactamente quién cargó/devolvió/vendió cada producto  
✅ **Control financiero:** Valor exacto del stock en cada vehículo  
✅ **Auditoría fácil:** Historial completo e inmutable  
✅ **Gestión eficiente:** Devoluciones simples sin pérdida de stock  
✅ **Reportes en tiempo real:** KPIs actualizados instantáneamente  

---

**Desarrollado para Somelier Meats - Sistema de Reparto v1.0**
