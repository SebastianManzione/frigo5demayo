## Portar mejoras de frigo5demayo a sistemaxpollo

La forma segura de llevar mejoras entre clientes en este sistema es separar el trabajo en 4 capas:

1. Base de datos
2. Lógica PHP
3. Pantallas y menús
4. Configuración e integraciones

No conviene copiar todo el proyecto completo porque este repo mezcla mejoras genéricas con personalizaciones del cliente.

## Bloques de mejoras detectados en este repo

### 1. Infraestructura portable

- `config_db_runtime.php`
- scripts y utilitarios que dejaron de usar credenciales hardcodeadas

Este bloque conviene migrarlo primero porque reduce riesgo y simplifica el resto.

### 2. Balmanz / cajero / carrito

- `api_servidor.php`
- `config_balmanz.php`
- `balmanz_config.json`
- `crear_bd_carrito_compartido.sql`
- `migracion_balmanz_cobros_cierres.sql`

Incluye carrito compartido, caja, pagos, cierres y varias auto-migraciones con funciones `asegurar...`.

### 3. Reparto y choferes

- `api_servidor.php`
- `crear_vista_conductor.sql`
- `sistema/conductor_ventas_mobile.php`
- `sistema/rendicion_chofer.php`
- `sistema/choferes.php`

Este bloque depende de tablas y columnas nuevas en reparto, ventas y vehículos.

### 4. Cuenta corriente y proveedores

- `api_servidor.php`
- `sistema/ctaCte.php`
- `sistema/ctaCte_proveedor.php`
- `sistema/proveedores.php`

Incluye nuevos campos en `ctacte`, límites de saldo y movimientos de proveedores.

### 5. Stock e ingreso de mercadería

- `sistema/clases/stockUbicaciones.php`
- `ingreso_stock_mercaderia.sql`
- pantallas relacionadas en `sistema/`

### 6. AFIP / ARCA / Mercado Pago / comprobantes

- `migracion_afip_mp_comprobantes.sql`
- `migrations_comprobantes.sql`
- `migracion_origenes_comprobantes.sql`
- `ejecutar_migracion_afip_mp.php`
- `ejecutar_migracion_comprobantes.php`
- documentación `INTEGRACION_AFIP_MP.md`, `GUIA_INTEGRACION_AFIP_MP_COMPROBANTES.md`, `FLUJO_COMPROBANTES_AFIP_MP.md`

Este bloque es el más sensible porque mezcla tablas, configuración, menús e integración externa.

## Método recomendado

### Opción A. Si ambos proyectos tienen git

La mejor alternativa es pasar mejoras por bloques de commits:

1. identificar en este repo qué commits agrupan cada mejora
2. llevar esos cambios a una rama de sistemaxpollo
3. adaptar nombres, branding y configuración
4. correr validaciones funcionales y de BD

Sirve especialmente si los commits están medianamente agrupados por tema.

### Opción B. Si sistemaxpollo no comparte historial

Usar comparación entre carpetas y migrar por bloque funcional:

1. generar reporte de diferencias
2. elegir un bloque, por ejemplo `config runtime` o `reparto`
3. copiar archivos del bloque
4. aplicar migraciones SQL del bloque
5. adaptar configuraciones del cliente destino
6. probar ese bloque antes de seguir con el siguiente

## Orden sugerido de migración

1. Infraestructura portable (`config_db_runtime.php` y conexiones)
2. Migraciones de base de datos que sean genéricas
3. Caja / movimientos / comprobantes
4. Reparto / choferes
5. Cuenta corriente / proveedores
6. Stock / ingreso de mercadería
7. Integraciones externas AFIP y Mercado Pago

## Checklist mínimo antes de copiar nada

1. Hacer backup de archivos y base de datos de sistemaxpollo
2. Comparar estructura de tablas entre ambos clientes
3. Verificar tablas críticas: `config`, `clientes`, `ventas`, `venta_detalle`, `vehiculos`, `ctacte`
4. Revisar archivos de configuración y credenciales
5. Confirmar si sistemaxpollo ya tiene customizaciones propias en los mismos archivos

## Cómo usar el comparador de repos

Ejemplo desde PowerShell:

```powershell
.\comparar_repos_mejoras.ps1 -SourcePath "C:\xampp\htdocs\frigo5demayo" -TargetPath "C:\xampp\htdocs\sistemaxpollo"
```

El script genera un reporte Markdown con:

- archivos solo presentes en origen
- archivos solo presentes en destino
- archivos con contenido distinto
- archivos candidatos de migración por nombre y tipo

## Criterio práctico

No migres archivo por archivo sin contexto. Migrá por bloque funcional y cerrá cada bloque con:

1. migración de BD
2. código PHP
3. menú o pantalla
4. prueba manual

Ese orden baja mucho el riesgo de dejar funciones “a medias”.