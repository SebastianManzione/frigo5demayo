# 🚚 SISTEMA DE REPARTO - GUÍA DE INSTALACIÓN Y USO

## 📋 INSTALACIÓN

### 1. Ejecutar Script SQL
Ejecuta el archivo `sql_movimientos_vehiculo.sql` en tu base de datos:

```sql
-- Opción 1: Desde phpMyAdmin
1. Abre phpMyAdmin
2. Selecciona tu base de datos
3. Ve a la pestaña "SQL"
4. Copia y pega el contenido de sql_movimientos_vehiculo.sql
5. Haz clic en "Continuar"

-- Opción 2: Desde línea de comandos
mysql -u usuario -p nombre_base_datos < sistema/sql_movimientos_vehiculo.sql
```

### 2. Verificar Archivos Creados/Modificados

✅ **Nuevos Archivos:**
- `sistema/sql_movimientos_vehiculo.sql` - Script de base de datos
- `sistema/vehiculo_movimientos.php` - Historial de movimientos
- `sistema/vehiculo_stock_piezas.php` - Carga de piezas individuales

✅ **Archivos Modificados:**
- `sistema/clases/productos.php` - Nuevas funciones de control
- `sistema/vehiculo_stock_alta.php` - Control de stock mejorado
- `sistema/vehiculo_stock.php` - Vista mejorada con devoluciones
- `sistema/vehiculos.php` - Listado con estadísticas

---

## 🎯 FUNCIONALIDADES PRINCIPALES

### 1. CONTROL DE STOCK BIDIRECCIONAL

#### ✅ Al Cargar Stock al Vehículo:
- **SE DESCUENTA** automáticamente del stock central
- **SE REGISTRA** en la tabla `stock_vehiculo`
- **SE CREA** un movimiento tipo "carga" en `movimientos_vehiculo`
- **SE GUARDA** quién y cuándo cargó el stock

#### ✅ Al Devolver Stock al Depósito:
- **SE INCREMENTA** el stock central
- **SE ELIMINA** de `stock_vehiculo`
- **SE REGISTRA** el movimiento tipo "devolución"
- Opción de agregar nota explicativa

---

### 2. FLUJO DE TRABAJO

```
┌─────────────────────────────────────────────────────────┐
│  1. CARGAR STOCK AL VEHÍCULO                           │
│     /sistema/vehiculo_stock_alta.php                   │
│                                                         │
│  - Selecciona productos del stock central              │
│  - Agrega al carrito                                   │
│  - Selecciona vehículo                                 │
│  - Confirma carga                                      │
│  ✓ Stock se descuenta automáticamente                 │
└─────────────────────────────────────────────────────────┘
                        ↓
┌─────────────────────────────────────────────────────────┐
│  2. VER STOCK DEL VEHÍCULO                             │
│     /sistema/vehiculo_stock.php?idVehiculo=X           │
│                                                         │
│  - Muestra KPIs (productos, kg, valor, ventas)        │
│  - Lista completa del stock cargado                    │
│  - Botón "Devolver" por cada producto                  │
└─────────────────────────────────────────────────────────┘
                        ↓
┌─────────────────────────────────────────────────────────┐
│  3. DEVOLVER STOCK (si no se vendió)                   │
│                                                         │
│  - Click en "Devolver"                                 │
│  - Opcional: agregar nota                              │
│  - Confirmar devolución                                │
│  ✓ Stock vuelve automáticamente al depósito           │
└─────────────────────────────────────────────────────────┘
                        ↓
┌─────────────────────────────────────────────────────────┐
│  4. VER HISTORIAL                                      │
│     /sistema/vehiculo_movimientos.php?idVehiculo=X     │
│                                                         │
│  - Filtrar por fechas                                  │
│  - Ver todas las cargas, devoluciones y ventas        │
│  - Exportar/Imprimir reportes                          │
└─────────────────────────────────────────────────────────┘
```

---

### 3. CARGAR PIEZAS INDIVIDUALES

Para productos con **stock por pieza** (peso variable):

```
📍 Acceso: /sistema/vehiculo_stock_piezas.php

- Muestra todas las piezas individuales disponibles
- Cada pieza tiene código único (#123, #124, etc.)
- Asigna piezas específicas a vehículos
- Trazabilidad completa de cada pieza
```

---

## 🔧 FUNCIONES NUEVAS EN `clases/productos.php`

### `cargarStockVehiculo($idVehiculo, $idProducto, $cantidad, $idUsuario, $idProductoStock = null)`
Carga stock al vehículo con control automático.

**Parámetros:**
- `$idVehiculo`: ID del vehículo
- `$idProducto`: ID del producto
- `$cantidad`: Cantidad a cargar
- `$idUsuario`: Usuario que realiza la carga
- `$idProductoStock`: (Opcional) ID de pieza específica

**Retorna:**
```php
[
    'exito' => true/false,
    'mensaje' => 'Descripción del resultado',
    'idStockVehiculo' => 123
]
```

---

### `devolverStockVehiculo($idStockVehiculo, $idUsuario, $nota = '')`
Devuelve stock del vehículo al depósito.

**Parámetros:**
- `$idStockVehiculo`: ID del registro en stock_vehiculo
- `$idUsuario`: Usuario que realiza la devolución
- `$nota`: Nota opcional

**Retorna:**
```php
[
    'exito' => true/false,
    'mensaje' => 'Descripción del resultado'
]
```

---

### `getStockDisponibleVehiculo($idVehiculo)`
Obtiene todo el stock disponible de un vehículo.

**Retorna:** Array con productos y cantidades

---

### `validarStockVehiculo($idVehiculo, $idProducto, $cantidad)`
Valida si hay stock suficiente antes de vender.

**Retorna:**
```php
[
    'disponible' => true/false,
    'stockActual' => 12.5
]
```

---

### `getMovimientosVehiculo($idVehiculo, $fechaDesde, $fechaHasta)`
Obtiene historial de movimientos.

**Retorna:** Array con todos los movimientos (carga/devolución/venta)

---

### `getEstadisticasVehiculo($idVehiculo)`
Obtiene estadísticas completas del vehículo.

**Retorna:**
```php
[
    'stock' => [
        'productosUnicos' => 5,
        'totalKg' => 50.5,
        'valorStock' => 25000.00
    ],
    'ventasHoy' => [
        'ventasHoy' => 3,
        'totalHoy' => 5000.00
    ],
    'ventasMes' => [
        'ventasMes' => 20,
        'totalMes' => 45000.00
    ]
]
```

---

## 📊 ESTRUCTURA DE BASE DE DATOS

### Tabla: `movimientos_vehiculo`
```sql
idMovimiento     INT AUTO_INCREMENT
idVehiculo       INT
idProducto       INT
idProductoStock  INT (NULL si es stock normal)
tipo             ENUM('carga', 'devolucion', 'venta')
cantidad         DECIMAL(10,3)
precio           DECIMAL(10,2)
idUsuario        INT
idVenta          INT (NULL si no es venta)
fecha            DATETIME
nota             TEXT
```

### Modificaciones a `stock_vehiculo`:
```sql
fechaCarga       DATETIME
idUsuarioCarga   INT
vendido          TINYINT(1) -- 0=disponible, 1=vendido
```

### Modificaciones a `ventas`:
```sql
idVehiculo       INT
tipoVenta        ENUM('online', 'vehiculo', 'mostrador')
```

---

## 🎨 NAVEGACIÓN MEJORADA

### Menú Principal de Vehículos
`/sistema/vehiculos.php`
- Listado con estadísticas en tiempo real
- Stock actual por vehículo
- Valor total del stock
- Accesos rápidos: Stock | Editar | Historial

### Acciones Disponibles por Vehículo:
1. **📦 Stock** → Ver y gestionar stock cargado
2. **✏️ Editar** → Modificar datos del vehículo
3. **📜 Historial** → Ver todos los movimientos

---

## ⚠️ VALIDACIONES IMPLEMENTADAS

✅ **No se puede cargar más stock del disponible**
- Verifica stock central antes de cargar
- Muestra error específico si no hay suficiente

✅ **No se puede devolver stock ya vendido**
- Valida el campo `vendido` antes de devolver
- Solo permite devolver stock disponible

✅ **Trazabilidad completa**
- Cada movimiento registra: quién, cuándo, qué, cuánto
- Historial inmutable para auditoría

✅ **Control de piezas individuales**
- Evita asignar piezas ya vendidas
- Marca automáticamente como "vendida" al cargar

---

## 🚀 PRÓXIMAS MEJORAS SUGERIDAS

1. **Venta directa desde vehículo**
   - Interfaz móvil para chofer
   - Registro de ventas en ruta
   
2. **Alertas y notificaciones**
   - Stock bajo en vehículo
   - Productos próximos a vencer
   
3. **Reportes avanzados**
   - Rendimiento por vehículo
   - Productos más vendidos por ruta
   - Análisis de devoluciones

4. **Geolocalización**
   - Rutas en mapa
   - Optimización de recorridos

---

## 📞 SOPORTE

Para dudas o problemas, revisar:
1. Logs de errores PHP
2. Consola del navegador (F12)
3. Tabla `movimientos_vehiculo` para trazabilidad

**Desarrollado con ❤️ para Somelier Meats**
