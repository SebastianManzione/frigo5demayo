# 📊 ANÁLISIS COMPLETO - USO DE PRECIOS EN EL SISTEMA

## 🎯 OBJETIVO
Separar correctamente:
- **`precio`** → Precio MINORISTA (tienda online)
- **`precioAnterior`** → Precio anterior MINORISTA (descuentos en tienda)
- **`precioMayorista`** → Precio MAYORISTA (reparto/choferes)

---

## 📁 ARCHIVOS CLASIFICADOS POR CATEGORÍA

### ✅ **CATEGORÍA 1: TIENDA ONLINE (Usa precio MINORISTA - NO TOCAR)**
Estos archivos están correctos usando `precio` (minorista):

1. **carrito.php** (líneas 62, 80, 240, 355)
   - ✅ Correcto: Carrito de tienda online usa precio minorista
   
2. **checkout.php** (línea 238)
   - ✅ Correcto: Checkout de tienda online usa precio minorista
   
3. **index.php** (raíz, líneas 173-174)
   - ✅ Correcto: Página principal muestra precio minorista
   
4. **producto.php** (raíz, líneas 67-68)
   - ✅ Correcto: Detalle de producto usa precio minorista
   
5. **includes/component_producto_card.php** (línea 24)
   - ✅ Correcto: Tarjetas de producto usan precio minorista
   
6. **pedido.php** (línea 229)
   - ✅ Correcto: Pedidos de tienda usan precio minorista
   
7. **consultaVenta.php** (línea 118)
   - ✅ Correcto: Consulta de ventas online usa precio minorista

---

### 🔧 **CATEGORÍA 2: SISTEMA ADMIN - EDICIÓN DE PRODUCTOS (DEBE MODIFICARSE)**
Estos archivos necesitan mostrar AMBOS precios (minorista Y mayorista):

8. **sistema/producto.php** ⚠️ **CRÍTICO - MODIFICAR**
   - Líneas 95, 112, 135-136, 306
   - ❌ Problema: Solo muestra campo para `precio` (minorista)
   - ✅ Solución: Agregar campo para `precioMayorista`
   - **Acción**: Agregar input para precio mayorista en el formulario

9. **sistema/productos.php** ⚠️ **VERIFICAR**
   - Línea 676: `$precio = $producto['precio'] ?? 0;`
   - 🔍 Revisar contexto: ¿Lista de productos del admin?
   - Si es edición rápida, debería usar `precioMayorista`

---

### 🚚 **CATEGORÍA 3: GESTIÓN DE STOCK VEHÍCULOS (DEBE USAR PRECIO MAYORISTA)**
Archivos que cargan/muestran stock en vehículos - DEBEN usar `precioMayorista`:

10. **sistema/vehiculo_stock_alta.php** ⚠️ **MODIFICAR**
    - Líneas 147, 206, 212
    - ❌ Problema: Muestra `precio` (minorista) al cargar stock a vehículo
    - ✅ Solución: Cambiar a `precioMayorista`
    - **Impacto**: Al cargar stock, debe usar precio mayorista

11. **sistema/vehiculo_stock.php** ⚠️ **MODIFICAR**
    - Líneas 167, 176
    - ❌ Problema: Muestra `precio` del stock del vehículo
    - ✅ Solución: Ya debería tener `precioMayorista` si se carga correctamente
    - **Nota**: Depende de cómo se guarda en `stock_vehiculo`

12. **sistema/vehiculo_movimientos.php** ℹ️ **REVISAR**
    - Líneas 135, 165
    - 🔍 Revisar: ¿Qué tipo de movimiento es?
    - Si es carga/descarga de vehículo → usar `precioMayorista`

13. **sistema/clases/productos.php** ⚠️ **CRÍTICO - MODIFICAR**
    - Línea 676: `$precio = $producto['precio'] ?? 0;`
    - Línea 763: `$precio = $stockVehiculo['precio'];`
    - ❌ Problema: Función `cargarStockVehiculo()` probablemente usa precio minorista
    - ✅ Solución: Modificar para usar `precioMayorista`
    - **IMPORTANTE**: Esta es la función que carga stock a vehículos

---

### ✅ **CATEGORÍA 4: VENTAS DE CHOFERES (YA USA PRECIO DEL STOCK - CORRECTO)**
Estos archivos usan el precio del stock del vehículo (que debería ser mayorista):

14. **sistema/conductor_ventas.php** (líneas 39, 108, 120, 253, 264-265)
    - ✅ Correcto: Usa `$item['precio']` del stock del vehículo
    - ✅ OK: Si el stock se carga con precio mayorista, esto funciona

15. **sistema/conductor_ventas_mobile.php** (líneas 37, 81, 484, 497)
    - ✅ Correcto: Usa precio del stock del vehículo
    - ✅ OK: Si el stock se carga con precio mayorista, esto funciona

16. **sistema/consulta_ventas_conductor.php** (línea 270)
    - ✅ Correcto: Muestra precio de venta del chofer (del stock)

---

### 📋 **CATEGORÍA 5: REPORTES/IMPRESIÓN (USA PRECIO DE LA VENTA - NO TOCAR)**
Estos archivos imprimen/exportan datos de ventas ya realizadas:

17. **sistema/venta.php** (línea 206)
    - ✅ Correcto: Muestra precio de venta ya registrada

18. **sistema/venta_alta.php** (líneas 165, 218, 226)
    - ℹ️ Revisar: ¿Qué tipo de venta? (Probablemente admin)

19. **sistema/ventaExportaExcel.php** (línea 76)
    - ✅ Correcto: Exporta precio de venta ya registrada

20. **sistema/imprimeVenta.php** (línea 82)
    - ✅ Correcto: Imprime ticket de venta ya registrada

21. **sistema/ticket/generar_ticket.php** (líneas 118-119)
    - ✅ Correcto: Genera ticket con precio de venta

22. **sistema/ticket/generar_ticket_precios.php** (líneas 110, 122)
    - ✅ Correcto: Etiquetas de precios (probablemente minorista)

23. **sistema/ticket/generar_ticket_precios_multi.php** (líneas 27, 34)
    - ✅ Correcto: Etiquetas de precios múltiples

24. **sistema/productoImprimePrecio.php** (línea 26)
    - ✅ Correcto: Imprime precio del producto

25. **sistema/clases/ventas.php** (líneas 150, 396)
    - ✅ Correcto: Procesa ventas con precio correspondiente

26. **sistema/clases/carrito.php** (línea 71)
    - ✅ Correcto: Carrito del sistema (probablemente minorista)

---

### ❓ **CATEGORÍA 6: OTROS (REVISAR CONTEXTO)**

27. **sistema/index.php** (línea 448)
    - 🔍 Revisar: Dashboard del admin, ¿muestra qué?

28. **sistema/ctrl/ctrl_impresion_stock.php** (línea 24)
    - 🔍 Revisar: ¿Imprime etiquetas de stock?

29. **sistema/producto_variante_alta.php** (línea 15)
    - ℹ️ Posiblemente obsoleto

30. **sistema/sortable.php** (línea 49)
    - ℹ️ Posiblemente obsoleto

31. **sistema/fotos_alta.php** (línea 39)
    - ℹ️ Posiblemente obsoleto

32. **sistema/marcas_foto_alta.php** (línea 52)
    - ℹ️ Posiblemente obsoleto

33. **sistema/marcas_foto_orden.php** (línea 49)
    - ℹ️ Posiblemente obsoleto

34. **sistema/marcas_logo_alta.php** (línea 45)
    - ℹ️ Posiblemente obsoleto

35. **sistema/banners_alta.php** (línea 54)
    - ℹ️ Posiblemente obsoleto

36. **sistema/tests/test_vender_item.php** (línea 16)
    - ✅ Test: OK

---

## 🎯 RESUMEN DE CAMBIOS NECESARIOS

### ⚠️ ARCHIVOS CRÍTICOS A MODIFICAR:

1. **sistema/producto.php** 
   - Agregar campo `precioMayorista` en formulario
   - Guardar ambos precios en UPDATE

2. **sistema/clases/productos.php** (función `cargarStockVehiculo`)
   - Cambiar de `precio` a `precioMayorista` al cargar stock
   - Línea ~676: Modificar query/lógica

3. **sistema/vehiculo_stock_alta.php**
   - Mostrar `precioMayorista` en tabla de productos
   - Usar `precioMayorista` en cálculos del carrito

4. **sistema/vehiculo_stock.php**
   - Verificar que muestre el precio correcto del stock

5. **sistema/productos.php** (si tiene edición rápida)
   - Verificar contexto y ajustar si es necesario

---

## 📊 ESTADÍSTICAS

- **Total archivos analizados**: 36
- **Archivos correctos (no tocar)**: 23
- **Archivos a modificar**: 5
- **Archivos a revisar contexto**: 8

---

## ✅ PLAN DE IMPLEMENTACIÓN

### FASE 1: Modificar tabla productos
```sql
-- Ya existe precioMayorista en la BD ✅
-- Solo verificar que tenga valores
```

### FASE 2: Modificar formulario de edición
- [ ] sistema/producto.php - Agregar campo precioMayorista

### FASE 3: Modificar carga de stock a vehículos
- [ ] sistema/clases/productos.php - Función cargarStockVehiculo()
- [ ] sistema/vehiculo_stock_alta.php - Mostrar precio mayorista
- [ ] Verificar tabla stock_vehiculo tiene columna precio

### FASE 4: Pruebas
- [ ] Editar producto con ambos precios
- [ ] Cargar stock a vehículo con precio mayorista
- [ ] Vender desde chofer y verificar precio correcto
- [ ] Comprar en tienda y verificar precio minorista

---

## 🔍 VERIFICACIONES ADICIONALES NECESARIAS

1. ¿La tabla `stock_vehiculo` tiene columna `precio`?
2. ¿Cómo se inserta el precio al cargar stock?
3. ¿Los productos ya tienen `precioMayorista` cargado?
4. ¿Necesitamos migración de datos?
