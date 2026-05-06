# Somelier Meats - Sistema de Gestión

Sistema completo de e-commerce y gestión para carnicería con funcionalidades de:
- Tienda online con carrito de compras
- Gestión de productos con stock por pieza
- Sistema de fraccionamiento de productos
- Punto de venta (POS) con lector de código de barras
- Gestión de ventas y pedidos
- Sistema de reparto con vehículos
- Gestión de clientes mayoristas y minoristas
- Reportes y estadísticas

## Requisitos

- PHP 7.4 o superior
- MySQL 5.7 o superior
- Servidor web (Apache/Nginx)
- Extensiones PHP: PDO, PDO_MySQL, mbstring, GD

## Instalación

1. **Clonar el repositorio**
   ```bash
   git clone https://github.com/TU_USUARIO/someliermeats.git
   cd someliermeats
   ```

2. **Configurar base de datos**
   - Crear base de datos MySQL llamada `someliermeats`
   - Importar el archivo SQL de estructura (si existe)

3. **Configurar conexión**
   ```bash
   cp sistema/clases/conexion.example.php sistema/clases/conexion.php
   cp sistema/clases/config.example.php sistema/clases/config.php
   ```
   - Editar `sistema/clases/conexion.php` con tus credenciales de BD
   - Editar `sistema/clases/config.php` con la configuración de tu empresa

4. **Ejecutar migraciones**
   - Visitar `agregar_columna_fraccionamiento.php` en el navegador para crear columna de fraccionamiento
   - O ejecutar SQL manualmente:
   ```sql
   ALTER TABLE venta_detalle ADD COLUMN idFraccionamiento INT NULL AFTER idProductoStock;
   ```

5. **Configurar permisos**
   ```bash
   chmod 755 producto_foto marca_foto categoria_foto banners marca_banners
   ```

## Características Principales

### Sistema de Productos
- Gestión completa de productos con variaciones
- Stock por pieza individual con código de barras
- Stock normal por cantidad
- Tipos de fraccionamiento personalizables
- Múltiples categorías por producto
- Precios en pesos y dólares

### E-commerce
- Carrito de compras con selección de piezas
- Selección de tipo de fraccionamiento
- Checkout con múltiples métodos de pago
- Seguimiento de pedidos
- Notificaciones por email

### Punto de Venta (POS)
- Venta directa con código de barras
- Gestión de caja diaria
- Impresión de tickets
- Vista mobile optimizada

### Sistema de Reparto
- Carga de stock a vehículos
- Registro de ventas por conductor
- Tracking de mercadería
- Vista mobile para conductores

## Estructura del Proyecto

```
someliermeats/
├── sistema/               # Panel de administración
│   ├── clases/           # Clases y funciones PHP
│   ├── inc/              # Includes (header, footer, sidebar)
│   ├── js/               # JavaScript del sistema
│   └── cajero.php        # Punto de venta actual
├── includes/             # Includes del front-end
├── assets/               # Recursos estáticos
├── producto_foto/        # Fotos de productos
└── index.php             # Página principal
```

## Tecnologías Utilizadas

- **Backend**: PHP 7.4+
- **Base de datos**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3, Bootstrap 4, jQuery
- **Admin**: AdminLTE 3
- **Impresión**: PrintJS
- **Alertas**: SweetAlert2
- **Tablas**: DataTables

## Seguridad

- Archivos de configuración excluidos de git
- Validación de sesiones
- Prepared statements para prevenir SQL injection
- Sanitización de inputs

## Licencia

Propietario - Todos los derechos reservados

## Soporte

Para consultas contactar a: info@someliermeats.com
