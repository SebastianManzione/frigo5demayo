# Diagnostico de puertos COM disponibles y deteccion de balanza B1 en P:\
# Este script identifica puertos disponibles y prueba la comunicacion con la balanza

$ErrorActionPreference = 'Continue'

Write-Host "=== DIAGNOSTICO B1 - ESCANEO DE PUERTOS ===" -ForegroundColor Cyan
Write-Host ""

# 1. Listar puertos disponibles
Write-Host "1. Puertos COM disponibles en el sistema:" -ForegroundColor Yellow
$puertosTotales = [System.IO.Ports.SerialPort]::GetPortNames() |
    Where-Object { $_ -match '^COM\d+$' } |
    Sort-Object { [int]($_ -replace '^COM', '') }

if ($puertosTotales.Count -eq 0) {
    Write-Host "   ERROR: No hay puertos COM detectados" -ForegroundColor Red
    Write-Host "   Posible causa: Drivers USB no instalados o balanza no conectada" -ForegroundColor Red
    exit 1
}

foreach ($p in $puertosTotales) {
    Write-Host "   - $p" -ForegroundColor Green
}

Write-Host ""
Write-Host "2. Intentando detectar la balanza Cuora Max V6.2..." -ForegroundColor Yellow
Write-Host ""

# 2. Configuracion de la balanza
$baud = 115200
$dataBits = 8
$parity = [System.IO.Ports.Parity]::None
$stopBits = [System.IO.Ports.StopBits]::One
$framePeso = [byte[]](0x00, 0x01, 0x01)

$exitoEncontrado = $false

foreach ($puerto in $puertosTotales) {
    Write-Host "Probando $puerto @ $baud baud..." -ForegroundColor Cyan
    
    $port = $null
    try {
        $port = New-Object System.IO.Ports.SerialPort $puerto, $baud
        $port.DataBits = $dataBits
        $port.Parity   = $parity
        $port.StopBits = $stopBits
        $port.ReadTimeout  = 800
        $port.WriteTimeout = 500
        $port.Open()
        
        Write-Host "  -> Puerto abierto OK" -ForegroundColor Green
        
        # Limpiar buffer
        try { $port.DiscardInBuffer() } catch {}
        Start-Sleep -Milliseconds 100
        
        # Enviar frame de lectura de peso
        $port.Write($framePeso, 0, $framePeso.Length)
        Write-Host "  -> Frame enviado, esperando respuesta..." -ForegroundColor Gray
        
        Start-Sleep -Milliseconds 150
        
        # Leer respuesta
        $bytesDisponibles = $port.BytesToRead
        if ($bytesDisponibles -gt 0) {
            $buffer = New-Object byte[] $bytesDisponibles
            $port.Read($buffer, 0, $bytesDisponibles) | Out-Null
            $hex = ($buffer | ForEach-Object { "{0:X2}" -f $_ }) -join " "
            
            Write-Host "  -> RESPUESTA: $bytesDisponibles bytes recibidos" -ForegroundColor Green
            Write-Host "     Hex: $hex" -ForegroundColor Green
            
            # Intentar parsear como Cuora Max (buscar 14 bytes tipicos)
            if ($bytesDisponibles -ge 10) {
                Write-Host "     ** EXITO: Parece ser la balanza B1 en $puerto **" -ForegroundColor Green
                $exitoEncontrado = $true
            }
        } else {
            Write-Host "  -> Sin respuesta (timeout o balanza no conectada)" -ForegroundColor Yellow
        }
        
    } catch {
        Write-Host "  -> ERROR al abrir puerto: $($_.Exception.Message)" -ForegroundColor Red
    } finally {
        if ($port) { 
            try { 
                if ($port.IsOpen) { $port.Close() } 
            } catch {} 
        }
    }
    
    Start-Sleep -Milliseconds 200
}

Write-Host ""
Write-Host "=== RESULTADOS Y RECOMENDACIONES ===" -ForegroundColor Cyan
Write-Host ""

if ($exitoEncontrado) {
    Write-Host "✓ Se detectó respuesta de balanza" -ForegroundColor Green
    Write-Host "  Próximo paso: Actualizar 'config_servidor.local.json' con el puerto encontrado" -ForegroundColor White
} else {
    Write-Host "✗ No se detectó respuesta de balanza" -ForegroundColor Red
    Write-Host "  Verificar:" -ForegroundColor Yellow
    Write-Host "    - Conexion fisica de la balanza" -ForegroundColor Yellow
    Write-Host "    - Cable USB/serial conectado" -ForegroundColor Yellow
    Write-Host "    - Drivers de puerto COM instalados" -ForegroundColor Yellow
    Write-Host "    - Alimentacion de la balanza" -ForegroundColor Yellow
}

Write-Host ""
Write-Host "=== FIN ===" -ForegroundColor Cyan
