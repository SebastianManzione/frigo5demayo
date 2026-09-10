<#
==============================================================================
 DAEMON DE BALANZA REMOTA - FRIGORIFICO 5 DE MAYO
 Algoritmo de Estabilidad Robusto (Nexa Stability Filter) + Timing Óptimo
==============================================================================
#>

[CmdletBinding()]
param(
    [string]$ConfigFile = ""
)

$Host.UI.RawUI.WindowTitle = "DAEMON BALANZA REMOTA (ESTABLE) - FRIGO 5 DE MAYO"
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
if (-not $ConfigFile) {
    $ConfigFile = Join-Path $scriptDir "config_balanza_remota.json"
}

# Optimizaciones de Red .NET
[System.Net.ServicePointManager]::DefaultConnectionLimit = 50
[System.Net.ServicePointManager]::Expect100Continue = $false
[System.Net.ServicePointManager]::UseNagleAlgorithm = $false

# Configuración
$config = @{
    servidor_url = "http://192.168.0.99/frigo5demayo/balmanz_tablet/peso_remoto.php"
    id_balanza = "99"
    nombre_balanza = "Balanza Recepción Plataforma"
    puerto_com = "COM3"
    baudrate = 9600
    protocolo = "SYSTEL_NEXA"
    data_bits = 8
    parity = "None"
    stop_bits = "One"
    peso_divisor = 10.0
    intervalo_envio_ms = 80
}

if (Test-Path $ConfigFile) {
    try {
        $jsonCfg = Get-Content -Path $ConfigFile -Raw -Encoding UTF8 | ConvertFrom-Json
        foreach ($prop in $jsonCfg.PSObject.Properties) {
            $config[$prop.Name] = $prop.Value
        }
    } catch {
        Write-Warning "Error leyendo $ConfigFile. Usando valores predeterminados."
    }
}

$servidorUrl = [string]$config["servidor_url"]
if ($servidorUrl -match 'api_servidor\.php') {
    $servidorUrl = $servidorUrl -replace 'api_servidor\.php', 'balmanz_tablet/peso_remoto.php'
}

$idBalanza   = [string]$config["id_balanza"]
$puerto      = ([string]$config["puerto_com"]).Trim().ToUpper()
$baudrate    = [int]$config["baudrate"]
$protocolo   = ([string]$config["protocolo"]).Trim().ToUpper()
$dataBits    = [int]$config["data_bits"]
$loopIntervalMs = [int]$config["intervalo_envio_ms"]
if ($loopIntervalMs -lt 60) { $loopIntervalMs = 80 }

# Para Systel Nexa en plataforma: divisor = 10.0
$pesoDivisor = [double]$config["peso_divisor"]
if ($pesoDivisor -eq 1000.0 -or $pesoDivisor -le 0) {
    $pesoDivisor = 10.0
}

# Mapear Paridad
$parityEnum = [System.IO.Ports.Parity]::None
switch (([string]$config["parity"]).ToLower()) {
    "even" { $parityEnum = [System.IO.Ports.Parity]::Even }
    "odd"  { $parityEnum = [System.IO.Ports.Parity]::Odd }
    "mark" { $parityEnum = [System.IO.Ports.Parity]::Mark }
    "space"{ $parityEnum = [System.IO.Ports.Parity]::Space }
}

# Mapear StopBits
$stopBitsEnum = [System.IO.Ports.StopBits]::One
switch (([string]$config["stop_bits"]).ToLower()) {
    "2"   { $stopBitsEnum = [System.IO.Ports.StopBits]::Two }
    "1.5" { $stopBitsEnum = [System.IO.Ports.StopBits]::OnePointFive }
}

Clear-Host
Write-Host "==================================================================" -ForegroundColor Cyan
Write-Host "  BALMANZ - DAEMON DE TRANSMISION (MODO ESTABLE SIN FLUCTUACION)" -ForegroundColor Yellow
Write-Host "  Frigorífico 5 de Mayo" -ForegroundColor Cyan
Write-Host "==================================================================" -ForegroundColor Cyan
Write-Host " Destino      : $servidorUrl" -ForegroundColor White
Write-Host " ID Balanza   : $idBalanza ($($config['nombre_balanza']))" -ForegroundColor White
Write-Host " Puerto COM   : $puerto ($baudrate bps, Divisor: $pesoDivisor, Loop: ${loopIntervalMs}ms)" -ForegroundColor White
Write-Host "==================================================================" -ForegroundColor Cyan
Write-Host ""

$frameEnq = [byte[]](0x05)

# ── ESTADO DE ESTABILIDAD POR SOFTWARE (FILTRO ADAPTATIVO FRIGORÍFICO) ──
$script:nexaHistory = New-Object System.Collections.Generic.List[double]
$script:nexaStableLock = $false
$script:nexaLastStableKg = $null
$script:nexaOutlierCount = 0

function Filter-NexaStability([double]$kg, [bool]$hwEstable) {
    [void]$script:nexaHistory.Add($kg)
    while ($script:nexaHistory.Count -gt 6) {
        $script:nexaHistory.RemoveAt(0)
    }

    $zeroTol = 0.030 # Hasta 30g se considera cero / bandeja vacía

    # Tolerancia adaptativa según el rango de peso para cortes cárnicos, ganchos y plataformas
    $tolKg = 0.050 # Menor a 10 kg: 50g
    if ($kg -gt 30.0) {
        $tolKg = 0.120 # Piezas pesadas (>30kg ej medias reses, cuartos): 120g
    } elseif ($kg -gt 10.0) {
        $tolKg = 0.080 # Piezas medianas (10-30kg): 80g
    }

    $softwareStable = $false
    $displayKg = [Math]::Round($kg, 3)

    if ($kg -le $zeroTol) {
        $softwareStable = $true
        $displayKg = 0.0
        $script:nexaStableLock = $false
        $script:nexaLastStableKg = $null
        $script:nexaOutlierCount = 0
    } elseif ($hwEstable) {
        # Si el indicador de la balanza reporta hardware estable, aceptar
        $softwareStable = $true
        $displayKg = [Math]::Round($kg, 3)
    } elseif ($script:nexaHistory.Count -ge 3) {
        # Evaluar las últimas 3 muestras (aprox 200ms)
        $startIdx = $script:nexaHistory.Count - 3
        $min = [double]::MaxValue
        $max = [double]::MinValue
        $sum = 0.0
        for ($hi = $startIdx; $hi -lt $script:nexaHistory.Count; $hi++) {
            $sample = [double]$script:nexaHistory[$hi]
            if ($sample -lt $min) { $min = $sample }
            if ($sample -gt $max) { $max = $sample }
            $sum += $sample
        }
        $spread = $max - $min
        if ($spread -le $tolKg) {
            $softwareStable = $true
            $displayKg = [Math]::Round($sum / 3.0, 3)
        }
    }

    # Bloqueo y sostenimiento de lectura estable (Hysteresis robusta)
    $holdingLock = $false
    if ($script:nexaStableLock -and $null -ne $script:nexaLastStableKg -and $kg -gt $zeroTol) {
        $deltaLock = [Math]::Abs($kg - [double]$script:nexaLastStableKg)
        if ($deltaLock -le ($tolKg * 2.2)) {
            $softwareStable = $true
            $displayKg = [double]$script:nexaLastStableKg
            $script:nexaOutlierCount = 0
            $holdingLock = $true
        } else {
            $script:nexaOutlierCount++
            if ($script:nexaOutlierCount -ge 3) {
                $script:nexaStableLock = $false
                $script:nexaLastStableKg = $null
                $script:nexaOutlierCount = 0
            } else {
                $softwareStable = $true
                $displayKg = [double]$script:nexaLastStableKg
                $holdingLock = $true
            }
        }
    }

    if ($softwareStable -and $displayKg -gt $zeroTol -and -not $holdingLock) {
        $script:nexaStableLock = $true
        $script:nexaLastStableKg = $displayKg
        $script:nexaOutlierCount = 0
    }

    return @{
        peso_kg = $displayKg
        estable = $softwareStable
    }
}

function Parse-ScalePayload([byte[]]$bytes, [double]$divisor) {
    if ($null -eq $bytes -or $bytes.Count -lt 2) { return $null }

    # 1. Buscar de atrás hacia adelante para tomar el paquete MÁS RECIENTE (STX 0x02 ... ETX/CR/LF)
    for ($st = $bytes.Count - 2; $st -ge 0; $st--) {
        if ($bytes[$st] -eq 0x02) { # STX
            for ($et = $st + 1; $et -lt [Math]::Min($bytes.Count, $st + 28); $et++) {
                if ($bytes[$et] -eq 0x03 -or $bytes[$et] -eq 0x0D -or $bytes[$et] -eq 0x0A) { # ETX, CR, LF
                    $segLen = $et - ($st + 1)
                    if ($segLen -ge 1) {
                        $segBytes = New-Object byte[] $segLen
                        [Array]::Copy($bytes, ($st + 1), $segBytes, 0, $segLen)
                        $segStr = [System.Text.Encoding]::GetEncoding("ISO-8859-1").GetString($segBytes)

                        # Buscar número
                        if ($segStr -match '([+-]?\s*\d+\.?\d*)') {
                            $rawNum = $matches[1] -replace '\s+', ''
                            if ($rawNum -ne '' -and $rawNum -ne '+' -and $rawNum -ne '-') {
                                $val = [double]$rawNum
                                if ($rawNum -notmatch '\.') {
                                    $val = $val / $divisor
                                }
                                if ($val -lt 0 -and $val -ge -0.050) { $val = 0.0 }
                                $isEstable = ($segStr -notmatch '[?MU]')
                                return @{
                                    peso_kg = [Math]::Round($val, 3)
                                    estable = $isEstable
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    # 2. Formato de línea continua ASCII
    $txt = [System.Text.Encoding]::GetEncoding("ISO-8859-1").GetString($bytes)
    if ($txt -match '([+-]?\s*\d+\.?\d*)\s*(?:kg|KG)?') {
        $rawNum = $matches[1] -replace '\s+', ''
        if ($rawNum -ne '' -and $rawNum -ne '+' -and $rawNum -ne '-') {
            $val = [double]$rawNum
            if ($rawNum -notmatch '\.' -and [Math]::Abs($val) -gt 999) {
                $val = $val / $divisor
            }
            if ($val -lt 0 -and $val -ge -0.050) { $val = 0.0 }
            $isEstable = ($txt -notmatch 'US|M|\?')
            return @{
                peso_kg = [Math]::Round($val, 3)
                estable = $isEstable
            }
        }
    }

    # 3. Triplet XOR / BCD clásico de Systel
    if ($bytes.Count -ge 3) {
        for ($st = $bytes.Count - 3; $st -ge 0; $st--) {
            $t0 = $bytes[$st]
            $t1 = $bytes[$st+1]
            $t2 = $bytes[$st+2]

            if ((($t0 -band 0x7F) -bxor $t1) -eq $t2 -or $t2 -eq 0xFF) {
                $hi = ($t1 -shr 4) -band 0x0F
                $lo = $t1 -band 0x0F
                if ($hi -le 9 -and $lo -le 9) {
                    $rawVal = [double](($hi * 10) + $lo)
                    $pesoKg = [Math]::Round(($rawVal / ($divisor / 10.0)), 3)
                    if ($pesoKg -lt 0 -and $pesoKg -ge -0.050) { $pesoKg = 0.0 }
                    $isEstable = (($t0 -band 0x80) -eq 0)
                    return @{
                        peso_kg = $pesoKg
                        estable = $isEstable
                    }
                }
            }
        }
    }

    return $null
}

$serial = $null
$conteoEnvios = 0
$erroresServidor = 0
$ultimoDatoRecibido = Get-Date
$ultimoPesoValidoKg = 0.0
$ultimoEnvioHttp = Get-Date

function Cerrar-Puerto {
    param($s)
    if ($s -ne $null) {
        try {
            if ($s.IsOpen) { $s.Close() }
            $s.Dispose()
        } catch {}
    }
}

while ($true) {
    # 1. Conexión Serial
    if ($serial -eq $null -or -not $serial.IsOpen) {
        Cerrar-Puerto $serial
        try {
            $serial = New-Object System.IO.Ports.SerialPort($puerto, $baudrate, $parityEnum, $dataBits, $stopBitsEnum)
            $serial.ReadTimeout = 100
            $serial.WriteTimeout = 150
            $serial.DtrEnable = $true
            $serial.RtsEnable = $true
            $serial.Open()
            $serial.DiscardInBuffer()
            $serial.DiscardOutBuffer()
            Write-Host "`n[OK] Puerto $puerto abierto y sincronizado...`n" -ForegroundColor Green
        } catch {
            $msg = $_.Exception.Message
            Write-Host -NoNewline "`r[$([DateTime]::Now.ToString('HH:mm:ss'))] Esperando balanza en $puerto... ($msg)              " -ForegroundColor Red
            Start-Sleep -Milliseconds 500
            continue
        }
    }

    $loopStart = Get-Date
    $pesoRawKg = $null
    $hwEstable = $false
    $rxBytes = @()

    # 2. Leer bytes disponibles
    try {
        if ($serial.BytesToRead -eq 0) {
            $serial.Write($frameEnq, 0, 1)
        }

        $readDeadline = (Get-Date).AddMilliseconds(60)
        while ((Get-Date) -lt $readDeadline) {
            $toRead = $serial.BytesToRead
            if ($toRead -gt 0) {
                $buf = New-Object byte[] $toRead
                $bytesRead = $serial.Read($buf, 0, $toRead)
                if ($bytesRead -gt 0) {
                    $rxBytes += $buf[0..($bytesRead - 1)]
                }
            }
            if ($rxBytes.Count -ge 40) { break }
            Start-Sleep -Milliseconds 4
        }

        if ($rxBytes.Count -gt 0) {
            $parsed = Parse-ScalePayload $rxBytes $pesoDivisor
            if ($null -ne $parsed) {
                $pesoRawKg = [double]$parsed.peso_kg
                $hwEstable = [bool]$parsed.estable
                $ultimoPesoValidoKg = $pesoRawKg
                $ultimoDatoRecibido = Get-Date
            }
        }
    } catch {
        if ($_.Exception -match 'IOException|UnauthorizedAccess|ObjectDisposed') {
            Write-Host "`n[AVISO] Balanza desconectada en $puerto. Reconectando..." -ForegroundColor Yellow
            Cerrar-Puerto $serial
            $serial = $null
            Start-Sleep -Seconds 1
            continue
        }
    }

    # 3. Transmisión continua (NUNCA silenciar el stream durante movimiento)
    $pesoFinalKg = $ultimoPesoValidoKg
    $esEstableFinal = $false

    if ($pesoRawKg -ne $null) {
        $filtered = Filter-NexaStability $pesoRawKg $hwEstable
        $pesoFinalKg = [double]$filtered.peso_kg
        $esEstableFinal = [bool]$filtered.estable
    } else {
        # Si en esta ventana milimétrica no hubo frame completo, transmitir último peso conocido en movimiento
        $pesoFinalKg = $ultimoPesoValidoKg
        $esEstableFinal = $false
    }

    $nowMs = [int64](([DateTimeOffset]::UtcNow).ToUnixTimeMilliseconds())
    $bodyObj = @{
        id_balanza    = $idBalanza
        peso_kg       = $pesoFinalKg
        peso_neto_kg  = $pesoFinalKg
        estable       = $esEstableFinal
        tara          = 0.0
        pc_origen     = $env:COMPUTERNAME
        protocolo     = $protocolo
        puerto        = $puerto
        timestamp_ms  = $nowMs
    }
    $jsonBody = $bodyObj | ConvertTo-Json -Compress

    try {
        $req = [System.Net.HttpWebRequest]::Create($servidorUrl)
        $req.Method = "POST"
        $req.ContentType = "application/json; charset=utf-8"
        $req.Timeout = 600
        $req.ReadWriteTimeout = 600
        $req.Proxy = $null
        $req.KeepAlive = $true

        $bytes = [System.Text.Encoding]::UTF8.GetBytes($jsonBody)
        $req.ContentLength = $bytes.Length
        $stream = $req.GetRequestStream()
        $stream.Write($bytes, 0, $bytes.Length)
        $stream.Close()

        $resp = $req.GetResponse()
        $resp.Close()

        $conteoEnvios++
        $erroresServidor = 0
        $ultimoEnvioHttp = Get-Date
        $statusEst = if ($esEstableFinal) { "ESTABLE" } else { "MOVIMIENTO" }
        $pesoFmt = "{0:000.000}" -f $pesoFinalKg

        Write-Host -NoNewline "`r[$([DateTime]::Now.ToString('HH:mm:ss'))] PESO: $pesoFmt kg | $statusEst | Envios: $conteoEnvios -> OK   " -ForegroundColor $(if ($esEstableFinal -and $pesoFinalKg -gt 0) { "Green" } elseif ($pesoFinalKg -gt 0) { "Yellow" } else { "Cyan" })
    } catch {
        $erroresServidor++
        Write-Host -NoNewline "`r[$([DateTime]::Now.ToString('HH:mm:ss'))] PESO: $('{0:000.000}' -f $pesoFinalKg) kg | Error HTTP [x$erroresServidor]   " -ForegroundColor Red
    }

    $elapsed = ((Get-Date) - $loopStart).TotalMilliseconds
    $sleepTime = [Math]::Max(10, ($loopIntervalMs - [int]$elapsed))
    Start-Sleep -Milliseconds $sleepTime
}
