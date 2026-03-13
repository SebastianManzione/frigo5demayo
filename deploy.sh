#!/bin/bash
# Script de despliegue para Premium Sommelier Meats
# Servidor: 145.79.216.156:65002

echo "=== Despliegue Premium Sommelier Meats ==="
echo ""

# Variables
REMOTE_USER="u985794923"
REMOTE_HOST="145.79.216.156"
REMOTE_PORT="65002"
REMOTE_PATH="/home/u985794923/domains/premiumsommeliermeats.com.ar/public_html"
LOCAL_PATH="."

echo "1. Conectando al servidor..."
echo "   SSH: $REMOTE_USER@$REMOTE_HOST:$REMOTE_PORT"
echo ""

# Verificar conexión
ssh -p $REMOTE_PORT $REMOTE_USER@$REMOTE_HOST "echo 'Conexión exitosa'"

if [ $? -eq 0 ]; then
    echo ""
    echo "2. Creando backup de archivos actuales..."
    ssh -p $REMOTE_PORT $REMOTE_USER@$REMOTE_HOST "cd $REMOTE_PATH && tar -czf backup_$(date +%Y%m%d_%H%M%S).tar.gz * 2>/dev/null || true"
    
    echo ""
    echo "3. Subiendo archivos al servidor..."
    rsync -avz --progress \
        -e "ssh -p $REMOTE_PORT" \
        --exclude '.git' \
        --exclude '.gitignore' \
        --exclude 'conexion.php' \
        --exclude 'sistema/config.php' \
        --exclude 'producto_foto/*' \
        --exclude 'marca_foto/*' \
        --exclude 'categoria_foto/*' \
        --exclude 'banners/*' \
        --exclude 'sistema/tmpXls/*' \
        --exclude 'sistema/ticket/tmp/*' \
        --exclude '*.sql' \
        --exclude 'deploy.sh' \
        --exclude 'migrations.sql' \
        $LOCAL_PATH/ $REMOTE_USER@$REMOTE_HOST:$REMOTE_PATH/
    
    echo ""
    echo "4. Configurando permisos..."
    ssh -p $REMOTE_PORT $REMOTE_USER@$REMOTE_HOST "cd $REMOTE_PATH && \
        chmod 755 producto_foto marca_foto categoria_foto banners sistema/tmpXls sistema/ticket/tmp 2>/dev/null || true && \
        find . -type f -name '*.php' -exec chmod 644 {} \;"
    
    echo ""
    echo "=== Despliegue completado ==="
    echo ""
    echo "IMPORTANTE: Pendientes manuales:"
    echo "1. Copiar conexion.example.php -> conexion.php (con credenciales de producción)"
    echo "2. Copiar sistema/config.example.php -> sistema/config.php"
    echo "3. Ejecutar migrations.sql en la base de datos"
    echo "4. Verificar que las carpetas de uploads tengan permisos de escritura"
    echo ""
else
    echo "ERROR: No se pudo conectar al servidor"
    exit 1
fi
