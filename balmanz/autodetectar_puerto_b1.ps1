$ErrorActionPreference = 'Stop'

$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$ConfigFile = Join-Path $ScriptDir "config_servidor.local.json"

Write-Host "=== AUTODETECCION PUERTO B1 ===" -ForegroundColor Cyan

if (-not (Test-Path $ConfigFile)) {
    Write-Host "ERROR: config_servidor.local.json no encontrado" -ForegroundColor Red
    exit 1
}

$config = Get-Content -Path $ConfigFile -Raw -Encoding UTF8 | ConvertFrom-Json
$puertoActual = $config.balanza_puerto
Write-Host "Puerto actual: $puertoActual" -ForegroundColor Yellow

$puertosDisponibles = [System.IO.Ports.SerialPort]::GetPortNames() | Where-Object { $_ -match '^COM\d+$' } | Sort-Object { [int]($_ -replace '^COM', '') }

if ($puertosDisponibles.Count -eq 0) {
    Write-Host "ERROR: No hay puertos COM disponibles" -ForegroundColor Red
    exit 1
}

Write-Host "Puertos disponibles: $($puertosDisponibles -join ', ')" -ForegroundColor Green
Write-Host ""

$baud = 115200
$framePeso = [byte[]](0x00, 0x01, 0x01)
$puertoEncontrado = $null

foreach ($puerto in $puertosDisponibles) {
    if ($puerto -eq $puertoActual) {
        Write-Host "Saltando $puerto (actual que falla)" -ForegroundColor Gray
        continue
    }

    Write-Host "Probando $puerto..." -ForegroundColor Cyan
    
    $port = $null
    try {
        $port = New-Object System.IO.Ports.SerialPort $puerto, $baud
        $port.DataBits = 8
        $port.Parity = [System.IO.Ports.Parity]::None
        $port.StopBits = [System.IO.Ports.StopBits]::One
        $port.ReadTimeout = 800
        $port.WriteTimeout = 500
        $port.Open()
        
        try { $port.DiscardInBuffer() } catch { }
        Start-Sleep -Milliseconds 100
        
        $port.Write($framePeso, 0, $framePeso.Length)
        Start-Sleep -Milliseconds 200
        
        $bytesDisponibles = $port.BytesToRead
        if ($bytesDisponibles -ge 10) {
            Write-Host "  ENCONTRADO: Respuesta en $puerto" -ForegroundColor Green
            $puertoEncontrado = $puerto
            break
        }
        else {
            Write-Host "  Sin respuesta" -ForegroundColor Gray
        }
    }
    catch {
        Write-Host "  Error: $($_.Exception.Message)" -ForegroundColor Red
    }
    finally {
        if ($port -and $port.IsOpen) {
            try { $port.Close() } catch { }
        }
    }
    
    Start-Sleep -Milliseconds 150
}

Write-Host ""

if ($puertoEncontrado) {
    Write-Host "Actualizando config..." -ForegroundColor Yellow
    $config.balanza_puerto = $puertoEncontrado
    
    $jsonStr = $config | ConvertTo-Json -Depth 10
    [System.IO.File]::WriteAllText($ConfigFile, $jsonStr, [System.Text.UTF8Encoding]::new($false))
    
    Write-Host "Actualizado: $puertoActual -> $puertoEncontrado" -ForegroundColor Green
    Write-Host "Reinicia el kiosco para aplicar cambios" -ForegroundColor Cyan
}
else {
    Write-Host "No se detecto balanza en ningun puerto" -ForegroundColor Red
    Write-Host ""
    Write-Host "Verificar:" -ForegroundColor Yellow
    Write-Host "  - Conexion fisica de la balanza" -ForegroundColor White
    Write-Host "  - Drivers USB/COM" -ForegroundColor White
    Write-Host "  - Alimentacion de la balanza" -ForegroundColor White
}
