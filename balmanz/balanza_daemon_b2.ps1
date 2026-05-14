[CmdletBinding()]
param(
    [string]$Puerto = "COM5",
    [int]$Numero = 2,
    [int]$Baudrate = 9600,
    [int]$DataBits = 8,
    [string]$Parity = "none",
    [string]$StopBits = "1",
    [string]$Protocol = "",
    [double]$PesoDivisor = 10,
    [int]$IntervalMs = 80
)

$ErrorActionPreference = 'Stop'
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$cacheFile = Join-Path $scriptDir ("tmp_peso_cache_b{0}.json" -f $Numero)
$logFile = Join-Path $scriptDir ("tmp_balanza_daemon_b{0}.log" -f $Numero)
$mutex = $null
$mutexAcquired = $false

function Write-Log([string]$msg) {
    $ts = Get-Date -Format 'yyyy-MM-dd HH:mm:ss'
    $line = "[$ts] $msg"
    try { Add-Content -Path $logFile -Value $line -Encoding UTF8 } catch {}
}

function Build-Frame([byte]$func) {
    $crc = 0 -bxor 0 -bxor $func
    return [byte[]](0, $func, $crc)
}

function Resolve-Protocol([string]$currentProtocol, [int]$numero, [string]$scriptDir) {
    if (-not [string]::IsNullOrWhiteSpace($currentProtocol)) {
        return $currentProtocol.Trim().ToUpperInvariant()
    }

    $configPath = Join-Path $scriptDir 'config_servidor.local.json'
    if (-not (Test-Path $configPath)) {
        return 'CUORA_MAX'
    }

    try {
        $cfg = Get-Content -Path $configPath -Raw -Encoding UTF8 | ConvertFrom-Json
        if ($numero -eq 2 -and $cfg.PSObject.Properties.Name -contains 'balanza_protocolo_b2') {
            $p = [string]$cfg.balanza_protocolo_b2
            if (-not [string]::IsNullOrWhiteSpace($p)) {
                return $p.Trim().ToUpperInvariant()
            }
        }
        if ($cfg.PSObject.Properties.Name -contains 'balanza_protocolo') {
            $p2 = [string]$cfg.balanza_protocolo
            if (-not [string]::IsNullOrWhiteSpace($p2)) {
                return $p2.Trim().ToUpperInvariant()
            }
        }
    } catch {
    }

    return 'CUORA_MAX'
}

function Get-RequestFrames([string]$protocol) {
    $p = ([string]$protocol).Trim().ToUpperInvariant()
    switch ($p) {
        'SYSTEL_NEXA' {
            return @(
                [byte[]](0x05)
            )
        }
        default {
            return @(
                (Build-Frame 1)
            )
        }
    }
}

function Get-ParityEnum([string]$p) {
    switch ($p.Trim().ToLowerInvariant()) {
        'none' { return [System.IO.Ports.Parity]::None }
        'n' { return [System.IO.Ports.Parity]::None }
        'even' { return [System.IO.Ports.Parity]::Even }
        'e' { return [System.IO.Ports.Parity]::Even }
        'odd' { return [System.IO.Ports.Parity]::Odd }
        'o' { return [System.IO.Ports.Parity]::Odd }
        default { return [System.IO.Ports.Parity]::None }
    }
}

function Get-StopBitsEnum([string]$s) {
    switch ($s.Trim()) {
        '1' { return [System.IO.Ports.StopBits]::One }
        '1.5' { return [System.IO.Ports.StopBits]::OnePointFive }
        '2' { return [System.IO.Ports.StopBits]::Two }
        default { return [System.IO.Ports.StopBits]::One }
    }
}

function Is-LikelyXorTriplet([byte[]]$bytes) {
    if (-not $bytes -or $bytes.Length -ne 3) { return $false }
    $b0 = [int]$bytes[0]
    $b1 = [int]$bytes[1]
    $b2 = [int]$bytes[2]
    $lhs = (($b0 -band 0x7F) -bxor $b1)
    return ($lhs -eq $b2)
}

function Try-DecodeBcdByte([int]$byteVal) {
    $hi = ($byteVal -shr 4) -band 0x0F
    $lo = $byteVal -band 0x0F
    if ($hi -gt 9 -or $lo -gt 9) { return $null }
    return ($hi * 10 + $lo)
}

function Try-ParseTriplet([byte[]]$triplet, [double]$divisor, [int]$numero) {
    if (-not $triplet -or $triplet.Length -ne 3) { return $null }

    # ACK fijo observado al consultar una Systel con trama Cuora.
    # No representa peso y genera un falso 5.667 si se lo interpreta como BCD.
    if ([int]$triplet[0] -eq 0x45 -and [int]$triplet[1] -eq 0x34 -and [int]$triplet[2] -eq 0x71) {
        return $null
    }

    # ACK fijo de Systel Nexa: E1t. No representa peso.
    if ([int]$triplet[0] -eq 0x45 -and [int]$triplet[1] -eq 0x31 -and [int]$triplet[2] -eq 0x74) {
        return $null
    }

    # Variante A: status + BCD + XOR (observada en B2)
    if (Is-LikelyXorTriplet -bytes $triplet) {
        $bcdB = [int]$triplet[1]
        $hiN = ($bcdB -shr 4) -band 0x0F
        $loN = $bcdB -band 0x0F
        if ($hiN -le 9 -and $loN -le 9) {
            $bcdVal = [double]($hiN * 10 + $loN)
            $divBcd = if ($divisor -gt 0) { $divisor } else { 10.0 }
            $kgBcd = [math]::Round($bcdVal / $divBcd, 3)
            if ($kgBcd -ge 0 -and $kgBcd -le 60) {
                $estBcd = (([int]$triplet[0] -band 0x80) -eq 0)
                return [ordered]@{
                    peso_kg = $kgBcd
                    peso_neto_kg = $kgBcd
                    estable = $estBcd
                    balanza_numero = $numero
                }
            }
        }
    }

    # Variante B: terminador FF y BCD en byte medio
    if ([int]$triplet[2] -eq 0xFF) {
        $bcdValMid = Try-DecodeBcdByte -byteVal ([int]$triplet[1])
        if ($null -ne $bcdValMid) {
            $divFf = if ($divisor -gt 0) { $divisor } else { 10.0 }
            $kgFf = [math]::Round(([double]$bcdValMid) / $divFf, 3)
            if ($kgFf -ge 0 -and $kgFf -le 60) {
                $estFf = (([int]$triplet[0] -band 0x80) -eq 0)
                return [ordered]@{
                    peso_kg = $kgFf
                    peso_neto_kg = $kgFf
                    estable = $estFf
                    balanza_numero = $numero
                }
            }
        }
    }

    return $null
}

function Try-ParseSystelNexaFrame([byte[]]$bytes, [double]$divisor, [int]$numero) {
    if (-not $bytes -or $bytes.Length -lt 9) { return $null }

    for ($i = 0; $i -le ($bytes.Length - 9); $i++) {
        if ([int]$bytes[$i] -ne 0x02) { continue }
        if ([int]$bytes[$i + 7] -ne 0x03) { continue }

        $allDigits = $true
        $chars = @()
        for ($j = 1; $j -le 6; $j++) {
            $b = [int]$bytes[$i + $j]
            if ($b -lt 48 -or $b -gt 57) {
                $allDigits = $false
                break
            }
            $chars += [char]$b
        }

        if (-not $allDigits) { continue }

        $pesoStr = -join $chars
        $pesoRaw = 0
        if (-not [int]::TryParse($pesoStr, [ref]$pesoRaw)) { continue }

        $divSystel = if ($divisor -gt 0) { $divisor } else { 10.0 }
        $pesoKg = [math]::Round($pesoRaw / $divSystel, 3)
        if ($pesoKg -lt 0 -or $pesoKg -gt 60) { continue }

        return [ordered]@{
            peso_kg = $pesoKg
            peso_neto_kg = $pesoKg
            estable = $true
            balanza_numero = $numero
        }
    }

    return $null
}

function Try-ParsePayload([byte[]]$bytes, [double]$divisor, [int]$numero, [string]$protocol = '') {
    if (-not $bytes -or $bytes.Length -lt 3) { return $null }

    $protocolNorm = ([string]$protocol).Trim().ToUpperInvariant()
    if ($protocolNorm -eq 'SYSTEL_NEXA') {
        $parsedSystel = Try-ParseSystelNexaFrame -bytes $bytes -divisor $divisor -numero $numero
        if ($null -ne $parsedSystel) {
            return $parsedSystel
        }
    }

    # Caso frecuente en B2: llegan varias tripletas concatenadas (ej: E4qE4q).
    # Buscar por ventanas de 3 bytes y devolver la primera decodificación válida.
    if ($bytes.Length -gt 3) {
        for ($i = 0; $i -le ($bytes.Length - 3); $i++) {
            $cand = [byte[]]@($bytes[$i], $bytes[$i + 1], $bytes[$i + 2])
            $parsedTriplet = Try-ParseTriplet -triplet $cand -divisor $divisor -numero $numero
            if ($null -ne $parsedTriplet) {
                return $parsedTriplet
            }
        }
    }

    # Fallback 1: algunas balanzas devuelven peso como 3-6 digitos ASCII sin estado/tara.
    if ($bytes.Length -ge 3 -and $bytes.Length -le 8) {
        $asciiOnly = $true
        foreach ($b in $bytes) {
            if ($b -lt 48 -or $b -gt 57) {
                $asciiOnly = $false
                break
            }
        }

        if ($asciiOnly) {
            $pesoStrSimple = -join ($bytes | ForEach-Object { [char]$_ })
            $pesoSimple = 0
            if ([int]::TryParse($pesoStrSimple, [ref]$pesoSimple)) {
                if ($divisor -le 0) { $divisor = 1000 }
                $kgSimple = [math]::Round($pesoSimple / $divisor, 3)
                if ($kgSimple -ge 0 -and $kgSimple -le 60) {
                    return [ordered]@{
                        peso_kg = $kgSimple
                        peso_neto_kg = $kgSimple
                        estable = $true
                        balanza_numero = $numero
                    }
                }
            }
        }
    }

    # Fallback 2: trama binaria corta de 3 bytes (status + valor 16-bit).
    if ($bytes.Length -eq 3) {
        $raw16be = ([int]$bytes[1] * 256) + [int]$bytes[2]
        $raw16le = ([int]$bytes[2] * 256) + [int]$bytes[1]
        if ($divisor -le 0) { $divisor = 1000 }

        $candBe = [math]::Round($raw16be / $divisor, 3)
        $candLe = [math]::Round($raw16le / $divisor, 3)

        $pesoCand = $null
        if ($candBe -ge 0 -and $candBe -le 60) { $pesoCand = $candBe }
        if (($null -eq $pesoCand) -and ($candLe -ge 0 -and $candLe -le 60)) { $pesoCand = $candLe }

        if ($null -ne $pesoCand) {
            $stableByte = [int]$bytes[0]
            $estable = -not ($stableByte -in @(1,3,5,7,9))
            return [ordered]@{
                peso_kg = $pesoCand
                peso_neto_kg = $pesoCand
                estable = $estable
                balanza_numero = $numero
            }
        }
    }

    # Fallback 2b: XOR triplet con peso BCD (protocolo balanza 3 bytes con checksum XOR).
    # Trama: [status_byte, bcd_peso, xor] donde (status_byte & 0x7F) XOR bcd_peso = xor.
    # Estabilidad: bit 7 de status_byte (0=estable, 1=inestable).
    # Peso: cada nibble del byte bcd_peso es un dígito decimal → bcdVal / divisor = kg.
    # Ej: status=0x45, bcd=0x34 → BCD "34" / 10 = 3.4 kg, estable.
    if ($bytes.Length -eq 3) {
        $parsedTriplet = Try-ParseTriplet -triplet $bytes -divisor $divisor -numero $numero
        if ($null -ne $parsedTriplet) {
            return $parsedTriplet
        }
    }

    # Fallback 2c: algunas B2 envian 3 bytes con terminador FF y BCD en byte medio
    # (ej: 51 53 FF, 9E 53 FF). A veces la verificacion XOR no aplica,
    # pero el valor de peso en BCD sigue siendo valido.
    if ($bytes.Length -eq 3) {
        $parsedTriplet2 = Try-ParseTriplet -triplet $bytes -divisor $divisor -numero $numero
        if ($null -ne $parsedTriplet2) {
            return $parsedTriplet2
        }
    }

    # Fallback 3: payload mixto (letras + numeros), por ejemplo respuestas de 21 bytes.
    $ascii = (($bytes | ForEach-Object {
        if ($_ -ge 32 -and $_ -le 126) { [char]$_ } else { ' ' }
    }) -join '')

    if (-not [string]::IsNullOrWhiteSpace($ascii)) {
        $mDec = [regex]::Match($ascii, '([0-9]{1,2}[\.,][0-9]{1,3})')
        if ($mDec.Success) {
            $numTxt = $mDec.Groups[1].Value.Replace(',', '.')
            $val = 0.0
            if ([double]::TryParse($numTxt, [System.Globalization.NumberStyles]::Float, [System.Globalization.CultureInfo]::InvariantCulture, [ref]$val)) {
                if ($val -ge 0 -and $val -le 60) {
                    return [ordered]@{
                        peso_kg = [math]::Round($val, 3)
                        peso_neto_kg = [math]::Round($val, 3)
                        estable = $true
                        balanza_numero = $numero
                    }
                }
            }
        }

        $mInt = [regex]::Match($ascii, '([0-9]{4,6})')
        if ($mInt.Success) {
            $raw = 0
            if ([int]::TryParse($mInt.Groups[1].Value, [ref]$raw)) {
                $candidatos = @()
                if ($divisor -gt 0) { $candidatos += [math]::Round($raw / $divisor, 3) }
                $candidatos += [math]::Round($raw / 1000.0, 3)
                $candidatos += [math]::Round($raw / 100.0, 3)
                $candidatos += [math]::Round($raw / 10.0, 3)
                foreach ($c in $candidatos) {
                    if ($c -ge 0 -and $c -le 60) {
                        return [ordered]@{
                            peso_kg = $c
                            peso_neto_kg = $c
                            estable = $true
                            balanza_numero = $numero
                        }
                    }
                }
            }
        }
    }

    if ($bytes.Length -lt 8) { return $null }

    $idx = -1
    for ($i = 0; $i -le $bytes.Length - 6; $i++) {
        $ok = $true
        for ($j = 0; $j -lt 6; $j++) {
            if ($bytes[$i + $j] -lt 48 -or $bytes[$i + $j] -gt 57) {
                $ok = $false
                break
            }
        }
        if ($ok) { $idx = $i; break }
    }
    if ($idx -lt 0) { return $null }

    $pesoChars = @()
    for ($k = 0; $k -lt 6; $k++) {
        $pesoChars += [char]$bytes[$idx + $k]
    }
    $pesoStr = -join $pesoChars
    $pesoGr = 0
    if (-not [int]::TryParse($pesoStr, [ref]$pesoGr)) { return $null }

    $stableIdx = $idx + 6
    if ($stableIdx -ge $bytes.Length) { return $null }
    $stableRaw = $bytes[$stableIdx]
    if ($stableRaw -eq 10 -or $stableRaw -eq 13) {
        $stableIdx++
        if ($stableIdx -ge $bytes.Length) { return $null }
        $stableRaw = $bytes[$stableIdx]
    }

    $stableChar = [char]$stableRaw
    $estable = $true
    if ($stableChar -in @('i','I','m','M','1')) { $estable = $false }
    elseif ($stableChar -in @('e','E','o','O','0',' ')) { $estable = $true }
    else { $estable = ($pesoGr -gt 0) }

    $taraGr = 0
    $taraIdx = $stableIdx + 1
    if ($taraIdx + 5 -lt $bytes.Length) {
        $taraChars = @()
        for ($t = 0; $t -lt 6; $t++) {
            $b = $bytes[$taraIdx + $t]
            if ($b -ge 48 -and $b -le 57) { $taraChars += [char]$b } else { $taraChars += '0' }
        }
        [void][int]::TryParse((-join $taraChars), [ref]$taraGr)
    }

    if ($divisor -le 0) { $divisor = 1000 }
    $pesoKg = [math]::Round($pesoGr / $divisor, 3)
    $taraKg = [math]::Round($taraGr / $divisor, 3)
    $neto = [math]::Round($pesoKg - $taraKg, 3)

    if ($pesoKg -lt 0 -or $neto -lt 0 -or $pesoKg -gt 60 -or $neto -gt 60) { return $null }

    return [ordered]@{
        peso_kg = $pesoKg
        peso_neto_kg = $neto
        estable = $estable
        balanza_numero = $numero
    }
}

$resolvedProtocol = Resolve-Protocol -currentProtocol $Protocol -numero $Numero -scriptDir $scriptDir
$requestFrames = Get-RequestFrames -protocol $resolvedProtocol
$bits = if ($DataBits -eq 7) { 7 } else { 8 }

$profiles = New-Object System.Collections.ArrayList

function Add-Profile([int]$bitsP, [string]$parityP, [string]$stopP) {
    $k = "${bitsP}|$parityP|$stopP"
    foreach ($it in $profiles) {
        if ($it.key -eq $k) { return }
    }
    [void]$profiles.Add([PSCustomObject]@{
        key = $k
        bits = $bitsP
        parity = $parityP
        stop = $stopP
    })
}

# Perfil configurado primero, luego fallbacks comunes de balanzas serie.
Add-Profile -bitsP $bits -parityP $Parity -stopP $StopBits
Add-Profile -bitsP 7 -parityP 'even' -stopP '1'
Add-Profile -bitsP 7 -parityP 'odd' -stopP '1'
Add-Profile -bitsP 8 -parityP 'none' -stopP '1'
Add-Profile -bitsP 8 -parityP 'even' -stopP '1'

$profileIndex = 0

function Read-AvailableBytes([System.IO.Ports.SerialPort]$port) {
    $acc = @()
    $loops = 0
    while ($loops -lt 3) {
        $loops++
        $toRead = 0
        try { $toRead = $port.BytesToRead } catch { $toRead = 0 }
        if ($toRead -gt 0) {
            $buf = New-Object byte[] $toRead
            $read = $port.Read($buf, 0, $toRead)
            if ($read -gt 0) {
                $acc += $buf[0..($read - 1)]
            }
            Start-Sleep -Milliseconds 5
        } else {
            break
        }
    }
    return ,$acc
}

Write-Log "BalanzaDaemonPS iniciando | Puerto: $Puerto | Baud: $Baudrate | FrameInicial: ${bits}${Parity}${StopBits} | Protocolo: $resolvedProtocol | Divisor: $PesoDivisor"

try {
    $mutexName = "BalmanzBalanzaDaemonB$Numero"
    $created = $false
    $mutex = New-Object System.Threading.Mutex($true, $mutexName, [ref]$created)
    if (-not $created) {
        $mutexAcquired = $mutex.WaitOne(0)
    } else {
        $mutexAcquired = $true
    }
    if (-not $mutexAcquired) {
        Write-Log "Otra instancia ya está corriendo (mutex=$mutexName). Saliendo para evitar contención de puerto."
        exit 0
    }
    Write-Log "Mutex adquirido: $mutexName"
} catch {
    Write-Log ("WARN: no se pudo inicializar mutex de instancia única: " + $_.Exception.Message)
}

while ($true) {
    $port = $null
    try {
        if ($profileIndex -ge $profiles.Count) { $profileIndex = 0 }
        $activeProfile = $profiles[$profileIndex]
        $activeBits = [int]$activeProfile.bits
        $activeParity = [string]$activeProfile.parity
        $activeStop = [string]$activeProfile.stop
        $activeParityEnum = Get-ParityEnum $activeParity
        $activeStopBitsEnum = Get-StopBitsEnum $activeStop

        $port = New-Object System.IO.Ports.SerialPort $Puerto, $Baudrate
        $port.DataBits = $activeBits
        $port.Parity = $activeParityEnum
        $port.StopBits = $activeStopBitsEnum
        $port.ReadTimeout = 100
        $port.WriteTimeout = 500
        $port.Open()
        Write-Log "Puerto $Puerto abierto OK - leyendo... | Frame activo: ${activeBits}${activeParity}${activeStop}"
        $sinParseConsecutivos = 0
        $errorTriplets = 0

        while ($true) {
            $start = Get-Date

            $bytes = @()
            $payload = $null

            foreach ($requestFrame in $requestFrames) {
                if ($requestFrame -and $requestFrame.Length -gt 0) {
                    [void]$port.Write($requestFrame, 0, $requestFrame.Length)
                    Start-Sleep -Milliseconds 25
                }

                $bytes = Read-AvailableBytes -port $port
                if ($bytes.Count -gt 0) {
                    $payload = Try-ParsePayload -bytes ([byte[]]$bytes) -divisor $PesoDivisor -numero $Numero -protocol $resolvedProtocol
                    if ($null -ne $payload) {
                        break
                    }
                }
            }

            if ($null -ne $payload) {
                $sinParseConsecutivos = 0
                $wrapper = [ordered]@{
                    timestamp_ms = [int64]([DateTimeOffset]::Now.ToUnixTimeMilliseconds())
                    payload = $payload
                }
                $tmp = "$cacheFile.tmp"
                $json = $wrapper | ConvertTo-Json -Compress
                Set-Content -Path $tmp -Value $json -Encoding UTF8
                Move-Item -Path $tmp -Destination $cacheFile -Force
            } else {
                $sinParseConsecutivos++

                if ($sinParseConsecutivos -eq 5 -or ($sinParseConsecutivos % 25 -eq 0)) {
                    $bytesCount = $bytes.Count
                    $hex = ''
                    $ascii = ''
                    if ($bytesCount -gt 0) {
                        $take = [math]::Min(24, $bytesCount)
                        $hex = (($bytes | Select-Object -First $take) | ForEach-Object { '{0:X2}' -f $_ }) -join ' '
                        $ascii = (($bytes | Select-Object -First $take) | ForEach-Object {
                            if ($_ -ge 32 -and $_ -le 126) { [char]$_ } else { '.' }
                        }) -join ''
                    }
                    Write-Log ("WARN: sin parse util x$sinParseConsecutivos | bytes_recibidos=$bytesCount | e_triplets=$errorTriplets | hex='$hex' | ascii='$ascii'")
                }
            }

            $elapsed = ((Get-Date) - $start).TotalMilliseconds
            $sleepMs = [math]::Max(0, $IntervalMs - [int]$elapsed)
            if ($sleepMs -gt 0) {
                Start-Sleep -Milliseconds $sleepMs
            }
        }
    } catch {
        $msg = [string]$_.Exception.Message
        if ($msg -eq 'PROFILE_SWITCH') {
            $old = $profiles[$profileIndex]
            $profileIndex = ($profileIndex + 1) % $profiles.Count
            $new = $profiles[$profileIndex]
            Write-Log ("AutoSwitch frame: ${old.bits}${old.parity}${old.stop} -> ${new.bits}${new.parity}${new.stop} por sin-parse persistente")
            Start-Sleep -Milliseconds 500
        } else {
            Write-Log ("Error serial: " + $msg + " - reintentando en 3s")
            Start-Sleep -Seconds 3
        }
    } finally {
        if ($port) {
            try { if ($port.IsOpen) { $port.Close() } } catch {}
            try { $port.Dispose() } catch {}
        }
    }
}

if ($mutex) {
    try {
        if ($mutexAcquired) { $mutex.ReleaseMutex() }
    } catch {}
    try { $mutex.Dispose() } catch {}
}
