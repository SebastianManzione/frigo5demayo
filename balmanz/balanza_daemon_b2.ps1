[CmdletBinding()]
param(
    [string]$Puerto = "COM5",
    [int]$Numero = 2,
    [int]$Baudrate = 9600,
    [int]$DataBits = 8,
    [string]$Parity = "none",
    [string]$StopBits = "1",
    [string]$Protocol = "",
    [double]$PesoDivisor = 0,
    [int]$IntervalMs = 50
)

$ErrorActionPreference = 'Stop'
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$cacheFile = Join-Path $scriptDir ("tmp_peso_cache_b{0}.json" -f $Numero)
$logFile = Join-Path $scriptDir ("tmp_balanza_daemon_b{0}.log" -f $Numero)
$mutex = $null
$mutexAcquired = $false
# Tope de peso aceptado (antes 60 kg). Ajustar si la balanza tiene otra capacidad.
$script:MaxPesoKg = 300.0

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

function Resolve-PesoDivisor([double]$currentDivisor, [string]$protocol) {
    if ($currentDivisor -gt 0) {
        return $currentDivisor
    }

    $p = ([string]$protocol).Trim().ToUpperInvariant()
    if ($p -eq 'SYSTEL_CHROMA') {
        return 1000.0
    }

    if ($p -eq 'SYSTEL_NEXA') {
        return 10.0
    }

    return 10.0
}

function Get-RequestFrames([string]$protocol) {
    $p = ([string]$protocol).Trim().ToUpperInvariant()
    switch ($p) {
        'SYSTEL_NEXA' {
            return @(
                [byte[]](0x05)
            )
        }
        'SYSTEL_CHROMA' {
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

function Get-StxAsciiOccupied([byte[]]$bytes) {
    $occupied = New-Object bool[] 0
    if (-not $bytes -or $bytes.Length -lt 9) { return $occupied }

    $occupied = New-Object bool[] $bytes.Length
    for ($i = 0; $i -le ($bytes.Length - 9); $i++) {
        if ([int]$bytes[$i] -ne 0x02) { continue }
        if ([int]$bytes[$i + 7] -ne 0x03) { continue }

        $allDigits = $true
        for ($j = 1; $j -le 6; $j++) {
            $b = [int]$bytes[$i + $j]
            if ($b -lt 48 -or $b -gt 57) {
                $allDigits = $false
                break
            }
        }
        if (-not $allDigits) { continue }

        for ($k = $i; $k -le ($i + 8); $k++) {
            $occupied[$k] = $true
        }
    }

    return $occupied
}

function Test-ByteOccupied([bool[]]$occupied, [int]$index) {
    if (-not $occupied -or $occupied.Length -eq 0) { return $false }
    if ($index -lt 0 -or $index -ge $occupied.Length) { return $false }
    return [bool]$occupied[$index]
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
            if ($kgBcd -ge 0 -and $kgBcd -le $script:MaxPesoKg) {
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
            if ($kgFf -ge 0 -and $kgFf -le $script:MaxPesoKg) {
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

    $lastPayload = $null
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
        if ($pesoKg -lt 0 -or $pesoKg -gt $script:MaxPesoKg) { continue }

        $lastPayload = [ordered]@{
            peso_kg = $pesoKg
            peso_neto_kg = $pesoKg
            estable = $false
            balanza_numero = $numero
            variant = 'stx-ascii'
        }
    }

    return $lastPayload
}

function Try-ParseTriplets([byte[]]$bytes, [double]$divisor, [int]$numero, [bool[]]$occupied = $null) {
    if (-not $bytes -or $bytes.Length -lt 3) { return $null }

    $lastTripletPayload = $null
    for ($i = 0; $i -le ($bytes.Length - 3); $i++) {
        if (Test-ByteOccupied -occupied $occupied -index $i) { continue }
        if (Test-ByteOccupied -occupied $occupied -index ($i + 1)) { continue }
        if (Test-ByteOccupied -occupied $occupied -index ($i + 2)) { continue }

        $cand = [byte[]]@($bytes[$i], $bytes[$i + 1], $bytes[$i + 2])
        $parsedTriplet = Try-ParseTriplet -triplet $cand -divisor $divisor -numero $numero
        if ($null -ne $parsedTriplet) {
            $lastTripletPayload = $parsedTriplet
        }
    }

    return $lastTripletPayload
}

function Try-ParseNexaPayload([byte[]]$bytes, [double]$divisor, [int]$numero) {
    if (-not $bytes -or $bytes.Length -lt 3) { return $null }

    $occupied = Get-StxAsciiOccupied -bytes $bytes
    $parsedStx = Try-ParseSystelNexaFrame -bytes $bytes -divisor $divisor -numero $numero
    if ($null -ne $parsedStx -and [double]$parsedStx.peso_kg -gt 0.0005) {
        return $parsedStx
    }

    $parsedTriplet = Try-ParseTriplets -bytes $bytes -divisor $divisor -numero $numero -occupied $occupied
    if ($null -ne $parsedTriplet -and [double]$parsedTriplet.peso_kg -gt 0.0005) {
        return $parsedTriplet
    }

    if ($null -ne $parsedStx) {
        return $parsedStx
    }

    return $parsedTriplet
}

function New-NexaStabilityState {
    return [ordered]@{
        History = New-Object System.Collections.Generic.List[double]
        StableLock = $false
        LastStableKg = $null
        LastStableDisplay = $null
        OutlierCount = 0
    }
}

function Filter-NexaStability($parsed, $state) {
    if ($null -eq $parsed) { return $null, $state }

    if ($null -eq $state -or -not $state.History) {
        $state = New-NexaStabilityState
    }

    $kg = [double]$parsed.peso_kg
    $hwStable = [bool]$parsed.estable
    $history = $state.History
    [void]$history.Add($kg)
    while ($history.Count -gt 6) {
        $history.RemoveAt(0)
    }

    $stableSamples = 5
    $zeroSamples = 3
    $tolKg = 0.020
    $zeroTol = 0.0005

    $softwareStable = $false
    $displayKg = [math]::Round($kg, 3)

    if ($kg -le $zeroTol) {
        if ($history.Count -ge $zeroSamples) {
            $softwareStable = $true
            for ($zi = $history.Count - $zeroSamples; $zi -lt $history.Count; $zi++) {
                if ([double]$history[$zi] -gt $zeroTol) {
                    $softwareStable = $false
                    break
                }
            }
        }
        $displayKg = 0.0
        if ($softwareStable) {
            $state.StableLock = $false
            $state.LastStableKg = $null
            $state.LastStableDisplay = $null
            $state.OutlierCount = 0
        }
    } elseif ($history.Count -ge $stableSamples) {
        $startIdx = $history.Count - $stableSamples
        $min = [double]::MaxValue
        $max = [double]::MinValue
        $sum = 0.0
        for ($hi = $startIdx; $hi -lt $history.Count; $hi++) {
            $sample = [double]$history[$hi]
            if ($sample -lt $min) { $min = $sample }
            if ($sample -gt $max) { $max = $sample }
            $sum += $sample
        }
        $spread = $max - $min
        if ($spread -le $tolKg) {
            $softwareStable = $true
            $displayKg = [math]::Round($sum / $stableSamples, 3)
        } elseif ($hwStable -and $spread -le ($tolKg * 2.5)) {
            $softwareStable = $true
            $displayKg = [math]::Round($sum / $stableSamples, 3)
        }
    }

    # Si ya hay un peso estable "lockeado", solo lo sostenemos mientras el
    # peso vivo esté cerca. Si el operador agrega/quita producto (delta grande),
    # soltamos el lock y mostramos la lectura en vivo; si no, el bloque de
    # re-lock de abajo reiniciaba OutlierCount y el primer peso quedaba congelado.
    $holdingLock = $false
    if ($state.StableLock -and $null -ne $state.LastStableKg -and $kg -gt $zeroTol) {
        $deltaLock = [math]::Abs($kg - [double]$state.LastStableKg)
        if ($deltaLock -le ($tolKg * 2)) {
            $softwareStable = $true
            $displayKg = [double]$state.LastStableDisplay
            $state.OutlierCount = 0
            $holdingLock = $true
        } else {
            $state.OutlierCount = [int]$state.OutlierCount + 1
            if ($state.OutlierCount -ge 2) {
                $state.StableLock = $false
                $state.LastStableKg = $null
                $state.LastStableDisplay = $null
                $state.OutlierCount = 0
            } else {
                # Primer outlier: ya mostrar peso vivo (inestable), sin resetear el contador
                $softwareStable = $false
                $displayKg = [math]::Round($kg, 3)
                $holdingLock = $true
            }
        }
    }

    # Solo lockear cuando hay estabilidad nueva del historial vivo (no al sostener el lock anterior)
    if ($softwareStable -and $displayKg -gt $zeroTol -and -not $holdingLock) {
        $state.StableLock = $true
        $state.LastStableKg = $displayKg
        $state.LastStableDisplay = $displayKg
        $state.OutlierCount = 0
    }

    $out = [ordered]@{
        peso_kg = $displayKg
        peso_neto_kg = $displayKg
        estable = $softwareStable
        balanza_numero = $parsed.balanza_numero
    }
    if ($parsed.PSObject.Properties.Name -contains 'variant') {
        $out.variant = $parsed.variant
    }

    return $out, $state
}

function Try-ParsePayload([byte[]]$bytes, [double]$divisor, [int]$numero, [string]$protocol = '') {
    if (-not $bytes -or $bytes.Length -lt 3) { return $null }

    $protocolNorm = ([string]$protocol).Trim().ToUpperInvariant()
    if ($protocolNorm -eq 'SYSTEL_NEXA') {
        return Try-ParseNexaPayload -bytes $bytes -divisor $divisor -numero $numero
    }

    if ($protocolNorm -eq 'SYSTEL_CHROMA') {
        $parsedSystel = Try-ParseSystelNexaFrame -bytes $bytes -divisor $divisor -numero $numero
        if ($null -ne $parsedSystel) {
            return $parsedSystel
        }
    }

    $parsedTripletGeneric = Try-ParseTriplets -bytes $bytes -divisor $divisor -numero $numero
    if ($null -ne $parsedTripletGeneric) {
        return $parsedTripletGeneric
    }

    if ($protocolNorm -in @('SYSTEL_NEXA', 'SYSTEL_CHROMA')) {
        return $null
    }

    # Caso frecuente en B2: llegan varias tripletas concatenadas (ej: E4qE4q).
    # (ruta legacy para otros protocolos)
    if ($bytes.Length -gt 3) {
        $lastTripletPayload = $null
        for ($i = 0; $i -le ($bytes.Length - 3); $i++) {
            $cand = [byte[]]@($bytes[$i], $bytes[$i + 1], $bytes[$i + 2])
            $parsedTriplet = Try-ParseTriplet -triplet $cand -divisor $divisor -numero $numero
            if ($null -ne $parsedTriplet) {
                $lastTripletPayload = $parsedTriplet
            }
        }
        if ($null -ne $lastTripletPayload) {
            return $lastTripletPayload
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
                if ($kgSimple -ge 0 -and $kgSimple -le $script:MaxPesoKg) {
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
        if ($candBe -ge 0 -and $candBe -le $script:MaxPesoKg) { $pesoCand = $candBe }
        if (($null -eq $pesoCand) -and ($candLe -ge 0 -and $candLe -le $script:MaxPesoKg)) { $pesoCand = $candLe }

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
                if ($val -ge 0 -and $val -le $script:MaxPesoKg) {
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
                    if ($c -ge 0 -and $c -le $script:MaxPesoKg) {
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

    if ($pesoKg -lt 0 -or $neto -lt 0 -or $pesoKg -gt $script:MaxPesoKg -or $neto -gt $script:MaxPesoKg) { return $null }

    return [ordered]@{
        peso_kg = $pesoKg
        peso_neto_kg = $neto
        estable = $estable
        balanza_numero = $numero
    }
}

$resolvedProtocol = Resolve-Protocol -currentProtocol $Protocol -numero $Numero -scriptDir $scriptDir
$PesoDivisor = Resolve-PesoDivisor -currentDivisor $PesoDivisor -protocol $resolvedProtocol
$requestFrames = Get-RequestFrames -protocol $resolvedProtocol
$bits = if ($DataBits -eq 7) { 7 } else { 8 }
$isSystelProtocol = ($resolvedProtocol -in @('SYSTEL_NEXA', 'SYSTEL_CHROMA'))
$isSystelNexa = ($resolvedProtocol -eq 'SYSTEL_NEXA')
$loopIntervalMs = if ($isSystelNexa) { 100 } elseif ($isSystelProtocol) { 50 } else { $IntervalMs }
$readLoops = if ($isSystelNexa) { 4 } elseif ($isSystelProtocol) { 5 } else { 3 }
$readPauseMs = if ($isSystelNexa) { 8 } elseif ($isSystelProtocol) { 2 } else { 5 }
$waitAfterTxMs = if ($isSystelNexa) { 35 } elseif ($isSystelProtocol) { 8 } else { 25 }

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

function Read-AvailableBytes([System.IO.Ports.SerialPort]$port, [int]$maxLoops = 3, [int]$pauseMs = 5) {
    $acc = @()
    $loops = 0
    while ($loops -lt $maxLoops) {
        $loops++
        $toRead = 0
        try { $toRead = $port.BytesToRead } catch { $toRead = 0 }
        if ($toRead -gt 0) {
            $buf = New-Object byte[] $toRead
            $read = $port.Read($buf, 0, $toRead)
            if ($read -gt 0) {
                $acc += $buf[0..($read - 1)]
            }
            if ($pauseMs -gt 0) {
                Start-Sleep -Milliseconds $pauseMs
            }
        } else {
            break
        }
    }
    return ,$acc
}

Write-Log "BalanzaDaemonPS iniciando | Puerto: $Puerto | Baud: $Baudrate | FrameInicial: ${bits}${Parity}${StopBits} | Protocolo: $resolvedProtocol | Divisor: $PesoDivisor | LoopMs: $loopIntervalMs"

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
        $nexaState = New-NexaStabilityState

        while ($true) {
            $start = Get-Date

            $bytes = @()
            $payload = $null

            if ($isSystelNexa) {
                try { $port.DiscardInBuffer() } catch {}
                [void]$port.Write([byte[]](0x05), 0, 1)
                Start-Sleep -Milliseconds $waitAfterTxMs
                $bytes = Read-AvailableBytes -port $port -maxLoops $readLoops -pauseMs $readPauseMs
                if ($bytes.Count -gt 0) {
                    $parsed = Try-ParseNexaPayload -bytes ([byte[]]$bytes) -divisor $PesoDivisor -numero $Numero
                    $stabilized = $null
                    $stabilized, $nexaState = Filter-NexaStability -parsed $parsed -state $nexaState
                    $payload = $stabilized
                }
            } else {
                foreach ($requestFrame in $requestFrames) {
                    if ($requestFrame -and $requestFrame.Length -gt 0) {
                        [void]$port.Write($requestFrame, 0, $requestFrame.Length)
                        Start-Sleep -Milliseconds $waitAfterTxMs
                    }

                    $bytes = Read-AvailableBytes -port $port -maxLoops $readLoops -pauseMs $readPauseMs
                    if ($bytes.Count -gt 0) {
                        $parsed = Try-ParsePayload -bytes ([byte[]]$bytes) -divisor $PesoDivisor -numero $Numero -protocol $resolvedProtocol
                        if ($null -ne $parsed) {
                            $payload = $parsed
                            break
                        }
                    }
                }
            }

            if ($null -ne $payload) {
                $sinParseConsecutivos = 0
                $wrapper = [ordered]@{
                    timestamp_ms = [int64]([DateTimeOffset]::Now.ToUnixTimeMilliseconds())
                    payload = $payload
                }
                $json = $wrapper | ConvertTo-Json -Compress
                [System.IO.File]::WriteAllText($cacheFile, $json, [System.Text.UTF8Encoding]::new($false))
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
            $sleepMs = [math]::Max(0, $loopIntervalMs - [int]$elapsed)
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
