# Plan de unificacion de esquemas y configuracion

## Hallazgos principales

1. Coexisten dominios de ventas duplicados:
- Legacy web: tabla ventas (+ venta_detalle)
- Flujo balanza/caja: balmanz_ventas (+ balmanz_ventas_detalles)
- En api_servidor hay sincronizacion bidireccional parcial y dependiente de columnas opcionales.

2. Coexisten dominios de comprobantes duplicados:
- Legacy: comprobantes
- Nuevo: comprobantes_pago
- Ya hubo fallas por codigo que seguia leyendo comprobantes.

3. JSON de negocio en columnas:
- balmanz_ventas.items_json mezcla modo_venta + activos/anulados.
- facturas_arca.qrData y comprobantes_pago.datosMercadoPago guardan payloads sin esquema versionado.

4. Configuracion y credenciales hardcodeadas:
- Conexion por hostname con credenciales embedidas en sistema/clases/conexion.php.
- Endpoints hardcodeados en frontend (ejemplo: cajero.php apunta a localhost fijo).
- Parametros AFIP y rutas de certificados embebidas en multiples archivos.

5. Migraciones no estandarizadas:
- Hay scripts sueltos de alter table / fixes con convenciones distintas y sin control de version.

## Objetivo tecnico136


Consolidar en un solo modelo canonico de ventas y comprobantes, desacoplar configuracion sensible del codigo, y normalizar uso de JSON solo donde agrega valor.

## Modelo canonico propuesto

1. Ventas canonicas
- Tabla canonica: balmanz_ventas
- Detalle canonico: balmanz_ventas_detalles
- Legacy ventas queda como vista o replica temporal de compatibilidad, no fuente de verdad.

2. Comprobantes canonicos
- Tabla canonica: comprobantes_pago
- Legacy comprobantes queda de solo lectura (vista) o descontinuada tras migracion.

3. Facturacion AFIP/ARCA
- facturas_arca referencia idComprobante de comprobantes_pago de forma consistente.
- Evitar joins directos a tablas legacy.

4. Configuracion
- Variables sensibles por entorno (archivo .env local + variables de servidor).
- Config funcional de negocio puede seguir en balmanz_config.json temporalmente, con plan para moverla a tabla config_app versionada.

## Roadmap por fases

### Fase 0: Inventario y contrato de compatibilidad
- Enumerar todos los puntos de lectura/escritura de ventas/comprobantes.
- Definir contrato de compatibilidad temporal (helpers de lectura dual).
- Acordar fecha de corte para eliminar tabla legacy.

### Fase 1: Capa de acceso a datos unica
- Crear helpers/repositorio para:
  - obtenerVentaCanonica
  - guardarVentaCanonica
  - obtenerComprobanteCanonico
- Reemplazar consultas directas repetidas en api_servidor y sistema/facturas_arca.

### Fase 2: Migracion de datos
- Migrar datos faltantes desde ventas/comprobantes hacia balmanz_ventas/comprobantes_pago.
- Generar script idempotente con auditoria de diferencias.
- Agregar columnas de trazabilidad (origen_migracion, migrated_at, schema_version).

### Fase 3: Eliminacion de hardcodes
- Conexion BD: usar variables de entorno y fallback seguro local.
- URL API en frontend: construir desde location o config central.
- AFIP: CUIT, punto de venta y paths de certificados en config por entorno.

### Fase 4: JSON y normalizacion
- Mantener JSON solo para payloads auxiliares, no para totales/estado criticos.
- En items_json:
  - conservar solo snapshot de UI si hace falta
  - usar detalle relacional como verdad
- Para JSON restantes agregar version de esquema (ejemplo: schema_version).

### Fase 5: Deuda legacy
- Convertir tablas legacy a vistas (si aplica) o removerlas gradualmente.
- Remover scripts de migracion ad-hoc y centralizar migraciones versionadas.

## Cambios concretos de alta prioridad

1. Reemplazar en todo sistema el uso de tabla comprobantes por comprobantes_pago (con fallback temporal solo en helper).
2. Encapsular sincronizacion balmanz_ventas <-> ventas para que sea un proceso explicito, no disperso.
3. Sacar credenciales hardcodeadas de sistema/clases/conexion.php.
4. Reemplazar API URL hardcodeada en cajero.php.

## Riesgos

- Reportes historicos que lean tablas legacy en forma directa.
- Diferencias de IDs entre modelos (id interno vs codVenta/venta_id).
- Integraciones externas (AFIP/MP) con supuestos previos.

## Criterios de salida

- Ninguna lectura/escritura de negocio critica apunta a tablas legacy.
- Config sensible no vive en codigo fuente.
- Migracion reproducible en staging y produccion con rollback.
- Monitoreo de divergencias en cero durante al menos 7 dias.
