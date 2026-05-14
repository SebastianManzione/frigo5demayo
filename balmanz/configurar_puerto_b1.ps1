param(
    [string]$Puerto = $null
)

$ErrorActionPreference = 'Continue'
$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$ConfigFile = Join-Path $ScriptDir "config_servidor.local.json"

Write-Host ""
Write-Host "=== CONFIGURADOR DE PUERTO COM - BALANZA B1 ===" -ForegroundColor Cyan
Write-Host ""

# Validar archivo de config
if (-not (Test-Path $ConfigFile)) {
    Write-Host "ERROR: config_servidor.local.json no encontrado" -ForegroundColor Red
    exit 1
}

# Leer configuracion actual
try {
    $config = Get-Content -Path $ConfigFile -Raw -Encoding UTF8 | ConvertFrom-Json
} catch {
    Write-Host "ERROR al leer config: $($_.Exception.Message)" -ForegroundColor Red
    exit 1
}

$puertoActual = $config.balanza_puerto
$baudActual = $config.balanza_baudrate

Write-Host "Configuración Actual:" -ForegroundColor Yellow
Write-Host "  Puerto:       $puertoActual" -ForegroundColor White
Write-Host "  Baud Rate:    $baudActual" -ForegroundColor White
Write-Host "  Tipo:         $($config.balanza_tipo)" -ForegroundColor White
Write-Host ""

# Listar puertos disponibles
Write-Host "Puertos COM disponibles en el sistema:" -ForegroundColor Yellow
$puertosDisponibles = [System.IO.Ports.SerialPort]::GetPortNames() |
    Where-Object { $_ -match '^COM\d+$' } |
    Sort-Object { [int]($_ -replace '^COM', '') }

if ($puertosDisponibles.Count -eq 0) {
    Write-Host "  (ninguno detectado)" -ForegroundColor Red
} else {
    $puertosDisponibles | ForEach-Object {
        if ($_ -eq $puertoActual) {
            Write-Host "  ✓ $_  <-- ACTUAL" -ForegroundColor Green
        } else {
            Write-Host "  • $_" -ForegroundColor White
        }
    }
}

Write-Host ""

# Si se paso parametro, aplicar directamente
if ($Puerto) {
    $Puerto = $Puerto.ToUpperInvariant()
    
    if ($Puerto -notmatch '^COM\d+$') {
        Write-Host "ERROR: Formato inválido '$Puerto' (debe ser COM#, ej: COM3)" -ForegroundColor Red
        exit 1
    }
    
    Write-Host "Aplicando cambio: $puertoActual -> $Puerto" -ForegroundColor Cyan
} else {
    # Modo interactivo
    do {
        Write-Host "Ingresa el nuevo puerto COM (ej: COM3, COM4, COM5) o presiona Enter para cancelar:" -ForegroundColor Cyan
        $entrada = Read-Host
        
        if ([string]::IsNullOrWhiteSpace($entrada)) {
            Write-Host "Cancelado." -ForegroundColor Yellow
            exit 0
        }
        
        $Puerto = $entrada.ToUpperInvariant()
        
        if ($Puerto -notmatch '^COM\d+$') {
            Write-Host "ERROR: Formato inválido (debe ser COM#, ej: COM3)" -ForegroundColor Red
            Write-Host ""
            continue
        }
        
        break
    } while ($true)
}

# Confirmar cambio
if ($Puerto -ne $puertoActual) {
    Write-Host ""
    Write-Host "¿Actualizar puerto de $puertoActual a $Puerto? (s/n)" -ForegroundColor Yellow
    
    if (-not $PSBoundParameters.ContainsKey('Puerto')) {
        $confirmacion = Read-Host
    } else {
        $confirmacion = 's'
        Write-Host "s (automático)"
    }
    
    if ($confirmacion -ne 's' -and $confirmacion -ne 'S') {
        Write-Host "Cancelado." -ForegroundColor Yellow
        exit 0
    }
} else {
    Write-Host "El puerto ya es $Puerto - no hay cambios." -ForegroundColor Yellow
    exit 0
}

# Aplicar cambio
Write-Host ""
Write-Host "Actualizando config_servidor.local.json..." -ForegroundColor Cyan

$config.balanza_puerto = $Puerto

try {
    $jsonStr = $config | ConvertTo-Json -Depth 10
    [System.IO.File]::WriteAllText($ConfigFile, $jsonStr, [System.Text.UTF8Encoding]::new($false))
    
    Write-Host "✓ Config actualizada exitosamente" -ForegroundColor Green
    Write-Host ""
    Write-Host "Cambios aplicados:" -ForegroundColor White
    Write-Host "  Puerto: $puertoActual -> $Puerto" -ForegroundColor Green
    Write-Host ""
    Write-Host "Para aplicar cambios:" -ForegroundColor Yellow
    Write-Host "  1. Cierra el kiosco actual" -ForegroundColor White
    Write-Host "  2. Ejecuta: p:\balmanz\iniciar_balmanz_kiosco.ps1" -ForegroundColor White
    Write-Host ""
    
} catch {
    Write-Host "✗ ERROR al actualizar config: $($_.Exception.Message)" -ForegroundColor Red
    exit 1
}
