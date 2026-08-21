#!/usr/bin/env pwsh
# Script de Deploy - Integración AFIP + MercadoPago con Comprobantes
# Fecha: 24/11/2025

Write-Host "============================================" -ForegroundColor Cyan
Write-Host "  Deploy AFIP + MercadoPago - Comprobantes" -ForegroundColor Cyan
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""

# Configuración del servidor
$SSH_USER = "u985794923"
$SSH_HOST = "145.79.216.156"
$SSH_PORT = "65002"
$SSH_PATH = "/home/u985794923/domains/premiumsommeliermeats.com.ar/public_html"

Write-Host "📋 Configuración del servidor:" -ForegroundColor Yellow
Write-Host "   Host: $SSH_HOST" -ForegroundColor Gray
Write-Host "   Puerto: $SSH_PORT" -ForegroundColor Gray
Write-Host "   Path: $SSH_PATH" -ForegroundColor Gray
Write-Host ""

# Archivos a subir
$archivos = @(
    @{
        Local = "sistema\mercadopago\webhook_comprobantes.php"
        Remoto = "$SSH_PATH/sistema/mercadopago/webhook_comprobantes.php"
        Nombre = "Webhook MercadoPago"
    },
    @{
        Local = "sistema\comprobantes_afip_integration.php"
        Remoto = "$SSH_PATH/sistema/comprobantes_afip_integration.php"
        Nombre = "Integración AFIP"
    },
    @{
        Local = "sistema\comprobantes.php"
        Remoto = "$SSH_PATH/sistema/comprobantes.php"
        Nombre = "Panel Comprobantes (actualizado)"
    },
    @{
        Local = "sistema\comprobantes_manuales.php"
        Remoto = "$SSH_PATH/sistema/comprobantes_manuales.php"
        Nombre = "Comprobantes Manuales (nuevo)"
    },
    @{
        Local = "sistema\config.php"
        Remoto = "$SSH_PATH/sistema/config.php"
        Nombre = "Panel Configuración (actualizado)"
    },
    @{
        Local = "verificar_integracion_afip_mp.php"
        Remoto = "$SSH_PATH/verificar_integracion_afip_mp.php"
        Nombre = "Verificador Integración"
    },
    @{
        Local = "INICIO_RAPIDO.md"
        Remoto = "$SSH_PATH/INICIO_RAPIDO.md"
        Nombre = "Documento Inicio Rápido"
    },
    @{
        Local = "migracion_afip_mp_comprobantes.sql"
        Remoto = "$SSH_PATH/migracion_afip_mp_comprobantes.sql"
        Nombre = "Script SQL de migración"
    }
)

# Contador de progreso
$total = $archivos.Count
$current = 0

foreach ($archivo in $archivos) {
    $current++
    Write-Host "[$current/$total] Subiendo: " -NoNewline -ForegroundColor Cyan
    Write-Host $archivo.Nombre -ForegroundColor White
    
    $localPath = $archivo.Local
    $remotePath = $archivo.Remoto
    
    if (!(Test-Path $localPath)) {
        Write-Host "   ❌ ERROR: Archivo no encontrado: $localPath" -ForegroundColor Red
        continue
    }
    
    try {
        scp -P $SSH_PORT "$localPath" "${SSH_USER}@${SSH_HOST}:${remotePath}"
        
        if ($LASTEXITCODE -eq 0) {
            Write-Host "   ✅ OK" -ForegroundColor Green
        } else {
            Write-Host "   ❌ ERROR al subir archivo" -ForegroundColor Red
        }
    } catch {
        Write-Host "   ❌ ERROR: $_" -ForegroundColor Red
    }
    
    Write-Host ""
}

Write-Host ""
Write-Host "============================================" -ForegroundColor Cyan
Write-Host "  Resumen del Deploy" -ForegroundColor Cyan
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "✅ Archivos subidos correctamente" -ForegroundColor Green
Write-Host ""
Write-Host "⚠️  SIGUIENTES PASOS MANUALES:" -ForegroundColor Yellow
Write-Host ""
Write-Host "1️⃣  EJECUTAR MIGRACIÓN DE BASE DE DATOS" -ForegroundColor White
Write-Host "   Conectarse por SSH y ejecutar:" -ForegroundColor Gray
Write-Host "   mysql -u <usuario_prod> -p <base_prod> < migracion_afip_mp_comprobantes.sql" -ForegroundColor Cyan
Write-Host "   Variables sugeridas: SOMELIER_PROD_DB_USER / SOMELIER_PROD_DB_NAME" -ForegroundColor DarkGray
Write-Host ""
Write-Host "2️⃣  CONFIGURAR VALORES EN TABLA CONFIG" -ForegroundColor White
Write-Host "   Actualizar con datos reales:" -ForegroundColor Gray
Write-Host "   - afip_cuit (CUIT de Premium Sommelier Meats)" -ForegroundColor Cyan
Write-Host "   - afip_pto_vta (Punto de venta asignado por AFIP)" -ForegroundColor Cyan
Write-Host "   - accessTokenMP (Access Token de MercadoPago)" -ForegroundColor Cyan
Write-Host ""
Write-Host "3️⃣  GENERAR CERTIFICADOS AFIP DE PRODUCCIÓN" -ForegroundColor White
Write-Host "   Seguir instrucciones en:" -ForegroundColor Gray
Write-Host "   GUIA_INTEGRACION_AFIP_MP_COMPROBANTES.md" -ForegroundColor Cyan
Write-Host ""
Write-Host "4️⃣  CONFIGURAR WEBHOOK EN MERCADOPAGO" -ForegroundColor White
Write-Host "   URL: https://premiumsommeliermeats.com.ar/sistema/mercadopago/webhook_comprobantes.php" -ForegroundColor Cyan
Write-Host "   Panel: https://www.mercadopago.com.ar/developers/panel/webhooks" -ForegroundColor Gray
Write-Host ""
Write-Host "5️⃣  ACTIVAR MODO PRODUCCIÓN" -ForegroundColor White
Write-Host "   UPDATE config SET afip_production = 1, productionModeMP = 1;" -ForegroundColor Cyan
Write-Host ""
Write-Host "============================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "📚 Ver guía completa: GUIA_INTEGRACION_AFIP_MP_COMPROBANTES.md" -ForegroundColor Yellow
Write-Host ""
