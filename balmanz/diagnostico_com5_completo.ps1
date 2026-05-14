$ErrorActionPreference = 'Continue'

Write-Host "=== DIAGNOSTICO COMUNICACION COM5 - BALANZA B1 ===" -ForegroundColor Cyan
Write-Host ""

$puerto = 'COM5'
$tiempoEspera = 3000

Write-Host "Puerto: $puerto" -ForegroundColor Yellow
Write-Host "Tiempo de escucha: ${tiempoEspera}ms" -ForegroundColor Yellow
Write-Host ""

# Configuraciones a probar
$configs = @(
    @{baud=115200; bits=8; parity='None';  stop='One';  label='115200 8N1'},
    @{baud=9600;   bits=8; parity='None';  stop='One';  label='9600 8N1'},
    @{baud=19200;  bits=8; parity='None';  stop='One';  label='19200 8N1'},
    @{baud=38400;  bits=8; parity='None';  stop='One';  label='38400 8N1'},
    @{baud=115200; bits=7; parity='Even';  stop='One';  label='115200 7E1'},
    @{baud=115200; bits=8; parity='Even';  stop='One';  label='115200 8E1'},
    @{baud=9600;   bits=7; parity='None';  stop='One';  label='9600 7N1'}
)

$framePeso = [byte[]](0x00, 0x01, 0x01)

Write-Host "Probando configuraciones. Cada una intenta:" -ForegroundColor White
Write-Host "  1) Enviar frame de lectura de peso: 00 01 01" -ForegroundColor Gray
Write-Host "  2) Esperar respuesta ${tiempoEspera}ms" -ForegroundColor Gray
Write-Host "  3) Mostrar bytes recibidos" -ForegroundColor Gray
Write-Host ""
Write-Host "Presiona Ctrl+C si necesitas detener en cualquier momento" -ForegroundColor Yellow
Write-Host ""

foreach ($cfg in $configs) {
    $label = $cfg.label
    Write-Host "[$label]" -ForegroundColor Cyan
    
    $port = $null
    try {
        $port = New-Object System.IO.Ports.SerialPort $puerto, $cfg.baud
        $port.DataBits = $cfg.bits
        $port.Parity = [System.IO.Ports.Parity]::($cfg.parity)
        $port.StopBits = [System.IO.Ports.StopBits]::($cfg.stop)
        $port.ReadTimeout = 500
        $port.WriteTimeout = 500
        $port.Open()
        
        # Limpiar buffer
        try { $port.DiscardInBuffer() } catch { }
        Start-Sleep -Milliseconds 50
        
        # Enviar frame
        $port.Write($framePeso, 0, $framePeso.Length)
        Write-Host "  -> Frame enviado" -ForegroundColor Gray
        
        Start-Sleep -Milliseconds 200
        
        # Leer respuesta
        $bytesDisponibles = $port.BytesToRead
        if ($bytesDisponibles -gt 0) {
            $buffer = New-Object byte[] $bytesDisponibles
            $port.Read($buffer, 0, $bytesDisponibles) | Out-Null
            $hex = ($buffer | ForEach-Object { "{0:X2}" -f $_ }) -join " "
            
            Write-Host "  RESPUESTA: $bytesDisponibles bytes" -ForegroundColor Green
            Write-Host "    Hex: $hex" -ForegroundColor Green
            
            # Intentar mostrar como ASCII
            $ascii = ""
            foreach ($byte in $buffer) {
                if ($byte -ge 32 -and $byte -le 126) {
                    $ascii += [char]$byte
                }
                else {
                    $ascii += "."
                }
            }
            Write-Host "    ASCII: $ascii" -ForegroundColor Gray
        }
        else {
            Write-Host "  -> Sin respuesta (0 bytes)" -ForegroundColor Yellow
        }
    }
    catch {
        Write-Host "  ERROR: $($_.Exception.Message)" -ForegroundColor Red
    }
    finally {
        if ($port) {
            try { if ($port.IsOpen) { $port.Close() } } catch { }
        }
    }
    
    Write-Host ""
    Start-Sleep -Milliseconds 300
}

Write-Host "=== RESULTADO ===" -ForegroundColor Cyan
Write-Host ""
Write-Host "Si viste RESPUESTA en alguna configuracion, usa esa combinacion en:" -ForegroundColor Yellow
Write-Host "  config_servidor.local.json" -ForegroundColor White
Write-Host ""
Write-Host "Si NO viste respuesta en ninguna, probables causas:" -ForegroundColor Yellow
Write-Host "  1. Balanza NO esta conectada a COM5" -ForegroundColor White
Write-Host "  2. Balanza esta apagada" -ForegroundColor White
Write-Host "  3. Balanza esta daniada o desconfigurada" -ForegroundColor White
Write-Host "  4. Puerto COM5 es incorrecto" -ForegroundColor White
