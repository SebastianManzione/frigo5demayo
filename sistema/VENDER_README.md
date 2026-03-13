# Módulo de Punto de Venta (POS) - Somelier Meats

## Descripción General

Sistema completo de punto de venta con gestión de caja diaria y soporte para lector de código de barras.

## Características Principales

### 1. **Gestión de Caja Diaria**
- Apertura de caja con monto inicial
- Registro automático de ventas asociadas a la caja
- Cierre de caja con conciliación de montos
- Cálculo automático de diferencias
- Control de múltiples cajas por usuario

### 2. **Sistema de Ventas**
- Carrito de compras dinámico
- Búsqueda de productos en tiempo real
- Soporte para lector de código de barras
- Selección de cliente (opcional)
- Múltiples métodos de pago
- Cálculo automático de totales

### 3. **Interfaz de Usuario**
- Diseño moderno y responsive
- Auto-focus en campo de código de barras
- Búsqueda por nombre o descripción
- Vista previa de productos con fotos
- Carrito interactivo con control de cantidades
- Estadísticas en tiempo real

## Estructura de Base de Datos

### Tabla: `caja_diaria`
```sql
- idCajaDiaria (PK)
- idUsuario (FK)
- montoInicial
- montoCierre
- totalVentas
- diferencia
- fechaApertura
- fechaCierre
- estado ('abierta' | 'cerrada')
- observaciones
```

### Tabla: `ventas` (actualizada)
```sql
- idVenta (PK)
- idUsuario (FK)
- idCajaDiaria (FK) -- NUEVO
- idCliente (FK, nullable)
- idMetodoPago (FK)
- total
- estado -- NUEVO
- fechaAlta
```

### Tabla: `venta_detalle`
```sql
- idVentaDetalle (PK)
- idVenta (FK)
- idProducto (FK)
- cantidad
- precio
- totalLinea
- idProductoStock (FK, nullable)
```

## Uso del Sistema

### 1. Abrir Caja
1. Al ingresar a `/sistema/vender.php` se verifica si hay caja abierta
2. Si no hay caja, se muestra formulario de apertura
3. Ingresar monto inicial en efectivo
4. Click en "Abrir Caja"

### 2. Realizar Ventas
1. **Opción A - Lector de Barras:**
   - Escanear el ticket del producto
   - El sistema detecta automáticamente el producto
   - Se agrega al carrito

2. **Opción B - Búsqueda Manual:**
   - Escribir nombre del producto en el buscador
   - Presionar ENTER o click en el producto
   - Se agrega al carrito

3. **Gestionar Carrito:**
   - Modificar cantidades con botones +/-
   - Eliminar items con botón X
   - Ver subtotal por producto y total general

4. **Finalizar Venta:**
   - Seleccionar cliente (opcional)
   - Seleccionar método de pago
   - Click en "Finalizar Venta"
   - Confirmar operación

### 3. Cerrar Caja
1. Click en "Cerrar Caja"
2. Ingresar monto real en caja
3. El sistema calcula:
   - Total ventas del día
   - Monto esperado (inicial + ventas)
   - Diferencia (si existe)
4. Confirmar cierre

## Funcionalidad del Lector de Código de Barras

### Formato de Código Esperado
El sistema está preparado para detectar códigos de barras en formato estándar:
- EAN-13
- Code 128
- Códigos personalizados del sistema

### Comportamiento
1. El campo de búsqueda siempre está en foco
2. Al escanear, el código se ingresa automáticamente
3. Al presionar ENTER:
   - Busca el producto por código
   - Si encuentra coincidencia, agrega al carrito
   - Limpia el campo para siguiente escaneo
   - Mantiene el foco para escaneos continuos

### Búsqueda Inteligente
- Filtra productos mientras se escribe
- Busca en nombre y descripción
- Muestra solo productos activos y disponibles en tienda
- Primer resultado se selecciona con ENTER

## Estadísticas y Reportes

### Dashboard de Caja
- Número de caja activa
- Hora de apertura
- Monto inicial
- Cantidad de ventas realizadas
- Total vendido en el día

### Información en Tiempo Real
- Total del carrito actual
- Estado de la caja (abierta/cerrada)
- Productos disponibles
- Stock por pieza (si aplica)

## Seguridad y Validaciones

### Control de Acceso
- Solo usuarios autenticados pueden acceder
- Cada usuario tiene su propia caja
- No se permite vender sin caja abierta

### Validaciones
- Monto inicial > 0
- Carrito no puede estar vacío
- Método de pago obligatorio
- Confirmación antes de finalizar venta
- Confirmación antes de cerrar caja

## Archivos del Módulo

```
sistema/
├── vender.php              # Archivo principal del POS
├── sql_caja_diaria.sql     # Script de creación de tablas
└── VENDER_README.md        # Este archivo
```

## Instalación

1. Ejecutar el script SQL:
```bash
mysql -u root someliermeats < sql_caja_diaria.sql
```

2. Verificar permisos de usuario en el sistema

3. Acceder a: `http://localhost/someliermeats/sistema/vender.php`

## Próximas Mejoras

- [ ] Impresión de tickets de venta
- [ ] Reportes de cierre de caja en PDF
- [ ] Historial de ventas del día
- [ ] Devoluciones y cancelaciones
- [ ] Integración con inventario en tiempo real
- [ ] Soporte para múltiples formas de pago en una venta
- [ ] Cálculo de vuelto automático
- [ ] Atajos de teclado para funciones comunes
- [ ] Modo offline con sincronización

## Notas Técnicas

### Tecnologías Utilizadas
- PHP 7.4+
- MySQL/MariaDB
- JavaScript (Vanilla)
- Bootstrap 3 / AdminLTE
- SweetAlert2

### Compatibilidad
- Lectores USB HID (simulan teclado)
- Lectores Bluetooth
- Códigos de barras estándar

### Performance
- Búsqueda optimizada con índices
- Carga de productos paginada
- Validación en cliente y servidor
- Transacciones atómicas para ventas

## Soporte

Para reportar problemas o sugerir mejoras, contactar al administrador del sistema.

---

**Versión:** 1.0  
**Fecha:** Noviembre 2025  
**Autor:** Sistema Somelier Meats
