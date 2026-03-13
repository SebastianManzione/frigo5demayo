# Guía Rápida de Despliegue

## Paso 1: Conectar al servidor
```bash
ssh -p 65002 u985794923@145.79.216.156
```

## Paso 2: Ir a la carpeta del sitio
```bash
cd /home/u985794923/domains/premiumsommeliermeats.com.ar/public_html
```

## Paso 3: Backup (IMPORTANTE)
```bash
# Backup de archivos
tar -czf ~/backup_web_$(date +%Y%m%d_%H%M%S).tar.gz *

# Backup de base de datos
mysqldump -u u985794923_someliermeats -pNueva\$312 u985794923_someliermeats > ~/backup_db_$(date +%Y%m%d_%H%M%S).sql
```

## Paso 4: Clonar repositorio
```bash
# Si la carpeta está vacía
git clone https://github.com/SebastianManzione/Premium-Sommelier-Meats.git .

# Si ya existe contenido, mover archivos primero
mkdir ~/temp_backup
mv * ~/temp_backup/
git clone https://github.com/SebastianManzione/Premium-Sommelier-Meats.git .
```

## Paso 5: Configurar conexión a base de datos
```bash
cp conexion.example.php conexion.php
nano conexion.php
```

**Editar con estos valores:**
```php
$host = "localhost";
$user = "u985794923_someliermeats";
$pass = "Nueva$312";
$db = "u985794923_someliermeats";
```

## Paso 6: Configurar sistema
```bash
cp sistema/config.example.php sistema/config.php
nano sistema/config.php
```

## Paso 7: Ejecutar migraciones
```bash
mysql -u u985794923_someliermeats -pNueva\$312 u985794923_someliermeats < migrations.sql
```

## Paso 8: Permisos
```bash
chmod 755 producto_foto marca_foto categoria_foto banners sistema/tmpXls sistema/ticket/tmp
find . -type f -name "*.php" -exec chmod 644 {} \;
```

## Paso 9: Verificar
Visitar: https://www.premiumsommeliermeats.com.ar

## En caso de problemas
```bash
# Ver logs
tail -f ~/logs/error.log

# Restaurar backup
cd /home/u985794923/domains/premiumsommeliermeats.com.ar/public_html
rm -rf *
tar -xzf ~/backup_web_FECHA.tar.gz
```
