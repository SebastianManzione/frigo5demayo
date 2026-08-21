## Reporte de base de datos para portar mejoras a sistemaxpollo

Este reporte resume diferencias de esquema detectadas por código entre frigo5demayo y sistemaxpollo.

## Validacion real contra las bases locales

Se ejecuto el comparador real de esquema entre las bases locales `frigo5demayo` y `sistemaxpollo`.

Resultado resumido:

- tablas solo en origen: 3
- tablas solo en destino: 0
- tablas con diferencias de columnas: 13

## Estado posterior a la migracion base ejecutada

Se aplico la migracion `migracion_bd_sistemaxpollo_desde_frigo_20260521.sql` sobre la base `sistemaxpollo`.

Resultado posterior:

- tablas solo en origen: 0
- tablas solo en destino: 0
- tablas con diferencias de columnas: 4

Diferencias que siguen pendientes despues de la migracion base:

- `productos`: sobra `precioOferta` en sistemaxpollo
- `producto_tipo_promedio`: diferencias de tipos y sobra `activo`
- `promedio_cabecera`: `idTipoPromedio` permite `NULL` en sistemaxpollo y en frigo no
- `tipo_promedio`: `nombre` tiene longitud distinta y sobra `fechaAlta`

Conclusión operativa:

La migracion base resolvio los faltantes estructurales importantes. Lo que queda ya no son tablas o columnas faltantes críticas, sino diferencias de modelado o compatibilidad fina.

### Tablas que existen en frigo5demayo y no en sistemaxpollo

- `balmanz_carrito_cambios`
- `balmanz_venta_cambios`
- `transferencias_email`

### Tablas con diferencias reales de columnas detectadas

- `balmanz_vendedores`
- `balmanz_ventas_detalles`
- `config`
- `cortes`
- `ctacte`
- `detalle_venta_chofer`
- `productos`
- `producto_tipo_promedio`
- `promedio_cabecera`
- `stock_ingresos_mercaderia`
- `tipo_promedio`
- `vehiculos`
- `ventas_chofer`

### Faltantes reales mas importantes en sistemaxpollo

- `balmanz_vendedores.tipo`
- tabla `balmanz_carrito_cambios`
- tabla `balmanz_venta_cambios`
- `balmanz_ventas_detalles.estado_item`
- `balmanz_ventas_detalles.anulado_at`
- `balmanz_ventas_detalles.anulado_por_codigo`
- `balmanz_ventas_detalles.anulado_por_nombre`
- `balmanz_ventas_detalles.pc_origen`
- `balmanz_ventas_detalles.added_at`
- `balmanz_ventas_detalles.unidad`
- `balmanz_ventas_detalles.precio_manual`
- `ctacte.concepto`
- `ctacte.origen`
- `ctacte.referencia`
- `detalle_venta_chofer.codigo_producto`
- `detalle_venta_chofer.nombre_producto`
- `detalle_venta_chofer.unidad`
- `ventas_chofer.venta_id_balmanz`
- `ventas_chofer.numero_venta_balmanz`
- `ventas_chofer.id_cliente`
- `ventas_chofer.telefono_cliente`
- `ventas_chofer.direccion_entrega`
- `ventas_chofer.forma_cobro`
- `ventas_chofer.monto_cobrar`
- `ventas_chofer.estado_entrega`
- `ventas_chofer.origen`
- `ventas_chofer.entregado_at`
- `ventas_chofer.cobrado_at`
- `ventas_chofer.monto_cobrado`
- `ventas_chofer.rendido_at`
- `ventas_chofer.devuelto_at`
- `ventas_chofer.motivo_no_entrega`
- `ventas_chofer.ctacte_registrada_at`
- `vehiculos.idUsuarioChoferAsignado`
- tabla `transferencias_email`

### Otros faltantes reales detectados

- `config.imap_host`
- `config.imap_port`
- `config.imap_encryption`
- `config.imap_user`
- `config.imap_pass`
- `config.imap_folder`
- `config.imap_validate_cert`
- `config.imap_default_limit`
- `cortes.idTipoPromedio`
- `cortes.idProducto`
- `productos.tv_precio_modo`
- `stock_ingresos_mercaderia.idPromedioCabecera`
- `tipo_promedio.descripcion`

Tambien hay diferencias de tipo o nullabilidad en:

- `producto_tipo_promedio`
- `promedio_cabecera`
- `tipo_promedio`

## Hallazgo principal

La base de sistemaxpollo ya contiene varias auto-migraciones de Balmanz, caja, clientes y proveedores.

El faltante no parece ser toda la estructura, sino bloques puntuales que en frigo5demayo existen en `api_servidor.php` y en sistemaxpollo no aparecen.

## Diferencias de esquema detectadas por código

### 1. Tabla `ctacte`

En frigo5demayo se agregan estas columnas en `ctacte`:

- `concepto` `VARCHAR(500)`
- `origen` `VARCHAR(80)`
- `referencia` `VARCHAR(120)`

Origen: función `asegurarColumnasDetalleCtaCteMysqli()` en `api_servidor.php`.

Impacto:

- mejora trazabilidad de movimientos de cuenta corriente
- permite saber de dónde salió cada movimiento

### 2. Tabla `balmanz_ventas_detalles`

En frigo5demayo se agregan estas columnas:

- `estado_item`
- `anulado_at`
- `anulado_por_codigo`
- `anulado_por_nombre`
- `pc_origen`
- `added_at`
- `unidad`
- `precio_manual`

Origen: función `asegurarColumnasVentasDetallesBalmanzMysqli()`.

Impacto:

- auditoría de ítems anulados
- mejor trazabilidad del origen de carga
- soporte de unidad y precio manual

### 3. Tabla `balmanz_venta_cambios`

En frigo5demayo se crea esta tabla nueva para auditar ventas pendientes:

- `balmanz_venta_cambios`

Columnas clave:

- `venta_id`
- `numero_venta`
- `id_cajero`
- `nombre_cajero`
- `codigo_vendedor`
- `tipo_cambio`
- `item_indice`
- `item_codigo`
- `item_nombre`
- `detalle_anterior`
- `detalle_nuevo`
- `motivo`
- `created_at`

Origen: función `asegurarTablaCambiosVentaPendienteMysqli()`.

Impacto:

- auditoría detallada de cambios en ventas todavía no cerradas

### 4. Tabla `balmanz_vendedores`

En frigo5demayo se agrega:

- `tipo` `VARCHAR(10)` con default `ambos`

Origen: función `asegurarColumnaTipoVendedorMysqli()`.

Impacto:

- clasificación operativa de vendedores

### 5. Tablas de reparto

En frigo5demayo se asegura estructura adicional en:

- `ventas_chofer`
- `detalle_venta_chofer`

Columnas nuevas detectadas en `ventas_chofer`:

- `venta_id_balmanz`
- `numero_venta_balmanz`
- `id_cliente`
- `telefono_cliente`
- `direccion_entrega`
- `forma_cobro`
- `monto_cobrar`
- `estado_entrega`
- `origen`
- `entregado_at`
- `cobrado_at`
- `monto_cobrado`
- `rendido_at`
- `devuelto_at`
- `motivo_no_entrega`
- `ctacte_registrada_at`

Columnas nuevas detectadas en `detalle_venta_chofer`:

- `codigo_producto`
- `nombre_producto`
- `unidad`

Origen: función `asegurarTablasRepartoAsignacionesMysqli()`.

Impacto:

- integración real entre cajero Balmanz y reparto
- rendición de chofer
- devoluciones y cobranza con trazabilidad

## Lo que sí parece estar ya en sistemaxpollo

Del lado código, sistemaxpollo ya contiene funciones para:

- límite de saldo deudor en clientes
- campos fiscales del cliente
- `ctacte_proveedores`
- movimientos de caja
- tipo de turno de caja
- `balmanz_tvs`
- `balmanz_tv_productos`
- carrito con auditoría básica

Eso reduce el riesgo de una migración total de BD, pero no elimina las diferencias finas de estructura.

## Recomendación práctica

1. Comparar la BD real con el script `comparar_esquema_bd_clientes.php`
2. Corregir primero estas 5 diferencias estructurales detectadas por código
3. Después validar módulos de reparto, ctacte y ventas pendientes
4. Recién al final migrar cambios más grandes de Balmanz y AFIP/MP

## Riesgo si no se corrige

Si se copian pantallas o lógica de frigo5demayo sin estas diferencias de BD, lo esperable es:

- errores SQL por columnas inexistentes
- pantallas de reparto incompletas
- auditoría rota en ventas pendientes
- pérdida de trazabilidad en cuenta corriente
