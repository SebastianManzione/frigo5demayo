# Script de Deploy: AFIP + MercadoPago a Producción
# Proyecto: Premium Sommelier Meats
# Fecha: 24/11/2025

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Deploy AFIP + MercadoPago - Producción" -ForegroundColor Cyan
Write-Host "Premium Sommelier Meats" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Configuración (ACTUALIZAR CON DATOS REALES)
$SSH_USER = "u525162582"
$SSH_HOST = "31.97.89.219"
$SSH_PORT = "65002"
$SSH_PATH = "/domains/premiumsommeliermeats.com.ar/public_html"
$LOCAL_PATH = "c:\xampp\htdocs\someliermeats"

# Verificar que SCP/SSH está disponible
try {
    $sshCheck = Get-Command ssh -ErrorAction Stop
    Write-Host "✓ SSH encontrado: $($sshCheck.Source)" -ForegroundColor Green
} catch {
    Write-Host "✗ ERROR: SSH no encontrado. Instala OpenSSH o Git Bash." -ForegroundColor Red
    exit 1
}

Write-Host ""
Write-Host "Archivos a subir:" -ForegroundColor Yellow
Write-Host "  1. sistema/afip/ (carpeta completa)" -ForegroundColor Gray
Write-Host "  2. sistema/facturas_arca.php" -ForegroundColor Gray
Write-Host "  3. sistema/mercadopago/ (carpeta completa)" -ForegroundColor Gray
Write-Host ""

$continuar = Read-Host "¿Deseas continuar? (S/N)"
if ($continuar -ne "S" -and $continuar -ne "s") {
    Write-Host "Deploy cancelado." -ForegroundColor Yellow
    exit 0
}

Write-Host ""
Write-Host "Iniciando deploy..." -ForegroundColor Cyan
Write-Host ""

# Función para ejecutar SCP
function Upload-Files {
    param (
        [string]$Source,
        [string]$Target,
        [string]$Description
    )
    
    Write-Host "Subiendo: $Description..." -ForegroundColor Yellow
    
    $scpCommand = "scp -P $SSH_PORT -r `"$Source`" ${SSH_USER}@${SSH_HOST}:${Target}"
    
    try {
        Invoke-Expression $scpCommand
        if ($LASTEXITCODE -eq 0) {
            Write-Host "  ✓ $Description subido exitosamente" -ForegroundColor Green
            return $true
        } else {
            Write-Host "  ✗ Error al subir $Description (código: $LASTEXITCODE)" -ForegroundColor Red
            return $false
        }
    } catch {
        Write-Host "  ✗ Excepción al subir $Description : $_" -ForegroundColor Red
        return $false
    }
}

# 1. Subir carpeta AFIP
$success1 = Upload-Files `
    -Source "$LOCAL_PATH\sistema\afip" `
    -Target "$SSH_PATH/sistema/" `
    -Description "Carpeta AFIP"

# 2. Subir facturas_arca.php
$success2 = Upload-Files `
    -Source "$LOCAL_PATH\sistema\facturas_arca.php" `
    -Target "$SSH_PATH/sistema/" `
    -Description "facturas_arca.php"

# 3. Subir carpeta MercadoPago
$success3 = Upload-Files `
    -Source "$LOCAL_PATH\sistema\mercadopago" `
    -Target "$SSH_PATH/sistema/" `
    -Description "SDK MercadoPago"

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Resultado del Deploy" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan

if ($success1 -and $success2 -and $success3) {
    Write-Host "✓ Todos los archivos subidos correctamente" -ForegroundColor Green
    
    Write-Host ""
    Write-Host "⚠️  PASOS MANUALES SIGUIENTES:" -ForegroundColor Yellow
    Write-Host ""
    Write-Host "1. Conectarse por SSH al servidor:" -ForegroundColor White
    Write-Host "   ssh -p $SSH_PORT ${SSH_USER}@${SSH_HOST}" -ForegroundColor Gray
    Write-Host ""
    Write-Host "2. Ejecutar el script SQL de migración:" -ForegroundColor White
    Write-Host "   cd $SSH_PATH" -ForegroundColor Gray
    Write-Host "   mysql -u usuario -p nombre_bd < sistema/afip/migration_add_afip_mp_config.sql" -ForegroundColor Gray
    Write-Host ""
    Write-Host "3. Generar certificados AFIP de producción:" -ForegroundColor White
    Write-Host "   - Generar clave privada y CSR" -ForegroundColor Gray
    Write-Host "   - Subir CSR a AFIP (https://www.afip.gob.ar/ws/WSASS/)" -ForegroundColor Gray
    Write-Host "   - Descargar certificado .crt" -ForegroundColor Gray
    Write-Host "   - Copiar a sistema/afip/keys_prod/" -ForegroundColor Gray
    Write-Host ""
    Write-Host "4. Configurar en panel web:" -ForegroundColor White
    Write-Host "   - CUIT de Premium Sommelier Meats" -ForegroundColor Gray
    Write-Host "   - Punto de venta AFIP" -ForegroundColor Gray
    Write-Host "   - Access Tokens MercadoPago" -ForegroundColor Gray
    Write-Host ""
    Write-Host "5. Probar emisión de factura con monto bajo" -ForegroundColor White
    Write-Host ""
    
} else {
    Write-Host "✗ Algunos archivos no se subieron correctamente" -ForegroundColor Red
    Write-Host "  Revisa los errores anteriores y vuelve a intentar" -ForegroundColor Red
}

Write-Host ""
Write-Host "Deploy finalizado." -ForegroundColor Cyan
Write-Host ""
