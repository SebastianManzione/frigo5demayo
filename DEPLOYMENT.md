# Despliegue a Producción - Premium Sommelier Meats

## Información del Servidor
- **Host**: 145.79.216.156
- **Puerto SSH**: 65002
- **Usuario**: u985794923
- **Dominio**: www.premiumsommeliermeats.com.ar
- **Ruta**: /home/u985794923/domains/premiumsommeliermeats.com.ar/public_html
- **Conexión**: `ssh -p 65002 u985794923@145.79.216.156`

## Base de Datos Producción
- **Usuario**: u985794923_someliermeats
- **Nombre DB**: u985794923_someliermeats
- **Password**: Nueva$312

## Checklist de Despliegue

### 1. Pre-Despliegue (Local)
- [x] Código versionado en Git
- [x] Repositorio en GitHub
- [x] Scripts de migración creados
- [ ] Backup de base de datos local exportado (opcional)

### 2. Backup en Producción
```bash
ssh -p 65002 u985794923@145.79.216.156
cd /home/u985794923/domains/premiumsommeliermeats.com.ar/public_html
tar -czf backup_$(date +%Y%m%d_%H%M%S).tar.gz *
```

### 3. Backup de Base de Datos
```bash
# Conectar al servidor
ssh -p 65002 u985794923@145.79.216.156

# Exportar base de datos
mysqldump -u u985794923_someliermeats -p u985794923_someliermeats > backup_db_$(date +%Y%m%d_%H%M%S).sql
```

### 4. Subir Archivos (Opción A: Git)
```bash
# En el servidor
cd /home/u985794923/domains/premiumsommeliermeats.com.ar/public_html
git clone https://github.com/SebastianManzione/Premium-Sommelier-Meats.git .
```

### 5. Subir Archivos (Opción B: SFTP/rsync)
```bash
# Desde Windows con Git Bash
cd C:\xampp\htdocs\someliermeats
bash deploy.sh
```

### 6. Configurar Archivos Sensibles
```bash
# En el servidor
cd /home/u985794923/domains/premiumsommeliermeats.com.ar/public_html

# Copiar y editar conexion.php
cp conexion.example.php conexion.php
nano conexion.php
# Configurar:
# - host: localhost
# - usuario: u985794923_someliermeats
# - password: Nueva$312
# - database: u985794923_someliermeats

# Copiar y editar config.php
cp sistema/config.example.php sistema/config.php
nano sistema/config.php
# Configurar rutas y configuraciones de producción
```

### 7. Ejecutar Migraciones de Base de Datos
```bash
# Opción 1: Desde línea de comandos
mysql -u u985794923_someliermeats -p u985794923_someliermeats < migrations.sql

# Opción 2: Desde phpMyAdmin
# - Subir migrations.sql
# - Ejecutar en la pestaña SQL
```

### 8. Configurar Permisos
```bash
# Permisos de carpetas de upload
chmod 755 producto_foto
chmod 755 marca_foto
chmod 755 categoria_foto
chmod 755 banners
chmod 755 marca_banners
chmod 755 sistema/tmpXls
chmod 755 sistema/ticket/tmp

# Permisos de archivos PHP
find . -type f -name "*.php" -exec chmod 644 {} \;
```

### 9. Verificaciones Post-Despliegue

#### Base de Datos
```sql
-- Verificar que las columnas existen
DESCRIBE venta_detalle;
DESCRIBE ventas;

-- Verificar índices
SHOW INDEX FROM venta_detalle;
SHOW INDEX FROM ventas;
```

#### Aplicación Web
- [ ] Login funciona
- [ ] Dashboard carga correctamente
- [ ] Productos se visualizan
- [ ] Selector de fraccionamiento aparece
- [ ] Carrito funciona
- [ ] Checkout completa órdenes
- [ ] Emails se envían correctamente
- [ ] Impresión de tickets funciona
- [ ] POS (cajero.php) funcional

#### Archivos de Configuración
- [ ] `conexion.php` existe y tiene credenciales correctas
- [ ] `sistema/config.php` existe y configurado
- [ ] No hay archivos `.example.php` en uso

### 10. Monitoreo
```bash
# Ver logs de errores de PHP
tail -f /home/u985794923/domains/tudominio.com/logs/error.log

# Ver logs de acceso
tail -f /home/u985794923/domains/tudominio.com/logs/access.log
```

## Comandos Útiles

### Conectar por SSH
```bash
ssh -p 65002 u985794923@145.79.216.156
```

### Transferir archivo específico
```bash
scp -P 65002 archivo.php u985794923@145.79.216.156:/ruta/destino/
```

### Sincronizar carpeta
```bash
rsync -avz -e "ssh -p 65002" carpeta/ u985794923@145.79.216.156:/ruta/destino/
```

### Descargar backup
```bash
scp -P 65002 u985794923@145.79.216.156:/ruta/backup.tar.gz ./
```

## Rollback (En caso de problemas)

### Restaurar Archivos
```bash
# En el servidor
cd /home/u985794923/domains/premiumsommeliermeats.com.ar/public_html
rm -rf *
tar -xzf backup_YYYYMMDD_HHMMSS.tar.gz
```

### Restaurar Base de Datos
```bash
mysql -u u985794923_someliermeats -p u985794923_someliermeats < backup_db_YYYYMMDD_HHMMSS.sql
```

## Notas Importantes

1. **Siempre hacer backup antes de cualquier cambio**
2. Las migraciones SQL son compatibles con datos existentes (permiten NULL)
3. Los archivos de configuración NO están en Git por seguridad
4. Las carpetas de uploads deben tener permisos de escritura (755)
5. Verificar logs después del despliegue
6. Probar funcionalidad crítica inmediatamente

## Soporte

Si encuentras problemas:
1. Revisar logs de error de PHP
2. Verificar conexión a base de datos
3. Comprobar permisos de archivos
4. Verificar que migraciones se ejecutaron correctamente
