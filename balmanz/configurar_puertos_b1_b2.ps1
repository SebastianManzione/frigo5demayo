param(
    [string]$PuertoB1 = $null,
    [string]$PuertoB2 = $null
)

$ErrorActionPreference = 'Continue'
$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$ConfigFile = Join-Path $ScriptDir "config_servidor.local.json"

Write-Host ""
Write-Host "=== CONFIGURADOR DE PUERTOS - B1 Y B2 ===" -ForegroundColor Cyan
Write-Host ""

if (-not (Test-Path $ConfigFile)) {
    Write-Host "ERROR: config_servidor.local.json no encontrado" -ForegroundColor Red
    exit 1
}

$config = Get-Content -Path $ConfigFile -Raw -Encoding UTF8 | ConvertFrom-Json

Write-Host "Puertos COM disponibles en el sistema:" -ForegroundColor Yellow
$puertosDisponibles = [System.IO.Ports.SerialPort]::GetPortNames() | 
    Where-Object { $_ -match '^COM\d+$' } | 
    Sort-Object { [int]($_ -replace '^COM', '') }

if ($puertosDisponibles.Count -eq 0) {
    Write-Host "  (ninguno detectado)" -ForegroundColor Red
    exit 1
}

foreach ($p in $puertosDisponibles) {
    Write-Host "  • $p" -ForegroundColor White
}

Write-Host ""
Write-Host "Configuracion Actual:" -ForegroundColor Yellow
Write-Host "  B1 (Balanza 1): $($config.balanza_puerto)" -ForegroundColor White
Write-Host "  B2 (Balanza 2): $($config.balanza_puerto_secundario)" -ForegroundColor White
Write-Host ""

# Función para validar puerto
function Validate-Puerto {
    param([string]$Puerto)
    
    if ([string]::IsNullOrWhiteSpace($Puerto)) {
        return $false
    }
    
    $Puerto = $Puerto.ToUpperInvariant()
    if ($Puerto -notmatch '^COM\d+$') {
        return $false
    }
    
    return $true
}

# Obtener puertos
if (-not $PuertoB1) {
    do {
        Write-Host "¿Cual es el puerto de la BALANZA 1 (B1)? Ingresa puerto COM (ej: COM3):" -ForegroundColor Cyan
        $PuertoB1 = Read-Host
        
        if (-not (Validate-Puerto $PuertoB1)) {
            Write-Host "ERROR: Formato invalido '$PuertoB1'" -ForegroundColor Red
            $PuertoB1 = $null
            continue
        }
        
        break
    } while ($true)
} else {
    if (-not (Validate-Puerto $PuertoB1)) {
        Write-Host "ERROR: Formato invalido '$PuertoB1'" -ForegroundColor Red
        exit 1
    }
}

if (-not $PuertoB2) {
    do {
        Write-Host "¿Cual es el puerto de la BALANZA 2 (B2)? Ingresa puerto COM (ej: COM5) o Enter para omitir:" -ForegroundColor Cyan
        $PuertoB2 = Read-Host
        
        if ([string]::IsNullOrWhiteSpace($PuertoB2)) {
            $PuertoB2 = ""
            break
        }
        
        if (-not (Validate-Puerto $PuertoB2)) {
            Write-Host "ERROR: Formato invalido '$PuertoB2'" -ForegroundColor Red
            continue
        }
        
        if ($PuertoB2 -eq $PuertoB1) {
            Write-Host "ERROR: B2 no puede ser el mismo puerto que B1" -ForegroundColor Red
            continue
        }
        
        break
    } while ($true)
}

$PuertoB1 = $PuertoB1.ToUpperInvariant()

# Confirmación
Write-Host ""
Write-Host "Cambios a realizar:" -ForegroundColor Yellow
Write-Host "  B1 (Balanza 1): $($config.balanza_puerto) -> $PuertoB1" -ForegroundColor White

if ([string]::IsNullOrWhiteSpace($PuertoB2)) {
    Write-Host "  B2 (Balanza 2): [sin cambios]" -ForegroundColor Gray
} else {
    $PuertoB2 = $PuertoB2.ToUpperInvariant()
    Write-Host "  B2 (Balanza 2): $($config.balanza_puerto_secundario) -> $PuertoB2" -ForegroundColor White
}

Write-Host ""
Write-Host "¿Confirmar cambios? (s/n)" -ForegroundColor Cyan
$confirmacion = Read-Host

if ($confirmacion -ne 's' -and $confirmacion -ne 'S') {
    Write-Host "Cancelado." -ForegroundColor Yellow
    exit 0
}

# Aplicar cambios
Write-Host ""
Write-Host "Actualizando config_servidor.local.json..." -ForegroundColor Cyan

$config.balanza_puerto = $PuertoB1

if (-not [string]::IsNullOrWhiteSpace($PuertoB2)) {
    $config.balanza_puerto_secundario = $PuertoB2
}

try {
    $jsonStr = $config | ConvertTo-Json -Depth 10
    [System.IO.File]::WriteAllText($ConfigFile, $jsonStr, [System.Text.UTF8Encoding]::new($false))
    
    Write-Host "✓ Config actualizada exitosamente" -ForegroundColor Green
    Write-Host ""
    Write-Host "Nueva configuracion:" -ForegroundColor White
    Write-Host "  B1 (Balanza 1): $PuertoB1" -ForegroundColor Green
    if (-not [string]::IsNullOrWhiteSpace($PuertoB2)) {
        Write-Host "  B2 (Balanza 2): $PuertoB2" -ForegroundColor Green
    }
    Write-Host ""
    Write-Host "Para aplicar cambios:" -ForegroundColor Yellow
    Write-Host "  1. Cierra el kiosco actual" -ForegroundColor White
    Write-Host "  2. Reinicia el sistema" -ForegroundColor White
    Write-Host ""
    
} catch {
    Write-Host "✗ ERROR al actualizar config: $($_.Exception.Message)" -ForegroundColor Red
    exit 1
}
