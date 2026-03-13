# Consulta de Ventas de Choferes

Sistema de reportes para visualizar las ventas realizadas por choferes desde el stock de los vehículos.

## 📋 Archivos creados

### Principal
- **sistema/consulta_ventas_conductor.php** - Página principal de consulta

### Migraciones
- **sistema/agregar_consulta_ventas_menu.php** - Script PHP para agregar al menú
- **sistema/migrations/add_consulta_ventas_menu.sql** - SQL alternativo para agregar al menú

## 🚀 Instalación

### Opción 1: Ejecutar script PHP
1. Navegar a: `http://localhost/someliermeats/sistema/agregar_consulta_ventas_menu.php`
2. Verificar el mensaje de éxito
3. Recargar el sidebar del sistema

### Opción 2: Ejecutar SQL manualmente
1. Abrir phpMyAdmin
2. Seleccionar la base de datos
3. Ejecutar el contenido de `migrations/add_consulta_ventas_menu.sql`

## ✨ Características

### Filtros de búsqueda
- **Rango de fechas**: Desde/Hasta (por defecto: mes actual)
- **Vehículo**: Filtrar por vehículo específico
- **Chofer**: Filtrar por chofer específico

### Estadísticas
- 📊 Cantidad de ventas en el período
- 💰 Monto total facturado

### Tabla de ventas
- Listado con DataTable (búsqueda, ordenamiento, paginación)
- Columnas: #, Fecha, Vehículo, Chofer, Cliente, Total, Nota
- **Detalle**: Botón para ver productos vendidos en modal

### Exportación
- 📋 Copiar
- 📄 CSV
- 📊 Excel
- 🖨️ Imprimir

## 🗄️ Estructura de datos

### Tablas utilizadas
```sql
ventas_chofer
- idVentaConductor
- idVehiculo
- idUsuarioChofer
- cliente
- total
- nota
- fecha

detalle_venta_chofer
- idDetalle
- idVentaConductor
- idStockVehiculo
- idProducto
- cantidad
- precio
- subtotal

vehiculos
- idVehiculo
- patente
- descripcion

usuarios (choferes)
- idUsuario
- nombre
- apellido
```

## 🎯 Funcionalidades principales

1. **Filtrado flexible**: Combinar filtros de fecha, vehículo y chofer
2. **Vista resumen**: Estadísticas del período seleccionado
3. **Detalle completo**: Modal con todos los productos de cada venta
4. **Exportación**: Datos exportables en múltiples formatos
5. **Responsive**: Compatible con dispositivos móviles

## 📝 Notas técnicas

- Usa la función `consultar()` del sistema existente
- Queries parametrizados para prevenir SQL injection
- Validación de datos con `htmlspecialchars()`
- DataTable con i18n en español
- Modales de Bootstrap 4 para el detalle
- Formato de números con separador de miles

## 🔧 Mantenimiento

### Agregar nuevas columnas
Editar la query principal en línea 34-48 y agregar la columna en la tabla HTML.

### Modificar filtros
Ajustar el formulario en líneas 123-169 y actualizar la construcción del WHERE en líneas 8-30.

### Personalizar estadísticas
Editar la query `$sqlStats` en líneas 51-56 y actualizar los small-boxes en líneas 86-111.

---

**Fecha de creación**: <?= date('Y-m-d') ?>  
**Sistema**: Somelier Meats - Administración
