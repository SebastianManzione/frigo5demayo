[CmdletBinding()]
param(
    [string[]]$Ports = @(),
    [int[]]$BaudRates = @(2400, 4800, 9600, 19200, 38400, 115200),
    [int]$TimeoutMs = 700,
    [switch]$Json,
    [int]$Top = 10
)

$ErrorActionPreference = 'Stop'

function Get-TargetPorts {
    param([string[]]$Requested)

    $available = [System.IO.Ports.SerialPort]::GetPortNames() |
        Where-Object { $_ -match '^COM\d+$' } |
        Sort-Object { [int]($_ -replace '^COM', '') }

    if ($Requested -and $Requested.Count -gt 0) {
        $wanted = @()
        foreach ($p in $Requested) {
            $name = ([string]$p).Trim().ToUpperInvariant()
            if ($name -match '^COM\d+$') {
                $wanted += $name
            }
        }
        return ,($wanted | Select-Object -Unique)
    }

    return ,$available
}

function Convert-HexToBytes {
    param([string]$Hex)

    $parts = ([string]$Hex).Trim().Split(' ') | Where-Object { $_ -and $_.Trim() -ne '' }
    $out = New-Object System.Collections.Generic.List[byte]
    foreach ($p in $parts) {
        try {
            $out.Add([byte]([Convert]::ToInt32($p, 16)))
        } catch {
        }
    }
    return ,$out.ToArray()
}

function Get-AsciiPrintableRatio {
    param([byte[]]$Bytes)

    if (-not $Bytes -or $Bytes.Length -eq 0) {
        return 0.0
    }

    $printables = 0
    foreach ($b in $Bytes) {
        if (($b -ge 32 -and $b -le 126) -or $b -eq 9 -or $b -eq 10 -or $b -eq 13) {
            $printables++
        }
    }

    return [math]::Round(($printables / [double]$Bytes.Length), 3)
}

function Parse-CuoraFrame {
    param([byte[]]$Bytes)

    if (-not $Bytes -or $Bytes.Length -lt 14) {
        return $null
    }

    $pesoOffset = $null
    $candidateOffsets = @(2)
    for ($off = 1; $off -lt ($Bytes.Length - 6); $off++) {
        if ($off -ne 2) { $candidateOffsets += $off }
    }

    foreach ($off in $candidateOffsets) {
        if (($off + 5) -ge $Bytes.Length) { continue }
        $allDigits = $true
        for ($i = 0; $i -lt 6; $i++) {
            $b = $Bytes[$off + $i]
            if ($b -lt 48 -or $b -gt 57) {
                $allDigits = $false
                break
            }
        }
        if ($allDigits) {
            $pesoOffset = $off
            break
        }
    }

    if ($null -eq $pesoOffset) {
        return $null
    }

    $pesoStr = -join ($Bytes[$pesoOffset..($pesoOffset + 5)] | ForEach-Object { [char]$_ })
    $pesoGr = 0
    [void][int]::TryParse($pesoStr, [ref]$pesoGr)

    $stableIdx = $pesoOffset + 6
    if ($stableIdx -ge $Bytes.Length) {
        return $null
    }

    $stableByte = $Bytes[$stableIdx]
    if (($stableByte -eq 10 -or $stableByte -eq 13) -and ($stableIdx + 1) -lt $Bytes.Length) {
        $stableIdx++
        $stableByte = $Bytes[$stableIdx]
    }

    $stableChar = [char]$stableByte
    $estable = $false
    if ($stableChar -in @('e','E','o','O','0',' ')) {
        $estable = $true
    } elseif ($stableChar -in @('i','I','m','M','1')) {
        $estable = $false
    } else {
        $estable = $pesoGr -gt 0
    }

    return [PSCustomObject]@{
        peso_kg = [math]::Round(($pesoGr / 1000.0), 3)
        estable = $estable
        peso_ascii = $pesoStr
    }
}

function Probe-PortProfile {
    param(
        [Parameter(Mandatory = $true)][string]$Port,
        [Parameter(Mandatory = $true)][int]$Baud,
        [Parameter(Mandatory = $true)][int]$Timeout,
        [Parameter(Mandatory = $true)][int]$DataBits,
        [Parameter(Mandatory = $true)][string]$Parity,
        [Parameter(Mandatory = $true)][string]$StopBits,
        [Parameter(Mandatory = $true)][array]$Payloads
    )

    $serial = $null

    try {
        $serial = New-Object System.IO.Ports.SerialPort $Port, $Baud
        $serial.DataBits = $DataBits
        $serial.Parity = [System.IO.Ports.Parity]::$Parity
        $serial.StopBits = [System.IO.Ports.StopBits]::$StopBits
        $serial.Handshake = [System.IO.Ports.Handshake]::None
        $serial.ReadTimeout = $Timeout
        $serial.WriteTimeout = $Timeout

        $serial.Open()
        $serial.DiscardInBuffer()
        $serial.DiscardOutBuffer()

        $rx = New-Object System.Collections.Generic.List[byte]

        foreach ($p in $Payloads) {
            $txBytes = Convert-HexToBytes -Hex $p.hex
            if ($txBytes.Length -gt 0) {
                $serial.DiscardInBuffer()
                $serial.Write($txBytes, 0, $txBytes.Length)
                Start-Sleep -Milliseconds 120
            }

            $deadline = (Get-Date).AddMilliseconds($Timeout)
            do {
                while ($serial.BytesToRead -gt 0) {
                    $rx.Add([byte]$serial.ReadByte())
                }
                if ($rx.Count -gt 0) {
                    Start-Sleep -Milliseconds 8
                }
            } while ((Get-Date) -lt $deadline)
        }

        $bytes = $rx.ToArray()
        $hex = ($bytes | ForEach-Object { '{0:X2}' -f $_ }) -join ' '
        $ascii = ($bytes | ForEach-Object {
            if ($_ -ge 32 -and $_ -le 126) { [char]$_ } else { '.' }
        }) -join ''

        $parsed = Parse-CuoraFrame -Bytes $bytes
        $protocol = if ($parsed) { 'CUORA_MAX_V6.2 (probable)' } elseif ($bytes.Length -gt 0) { 'RESPUESTA_SERIAL_DESCONOCIDA' } else { 'SIN_RESPUESTA' }

        $printRatio = Get-AsciiPrintableRatio -Bytes $bytes
        $score = [double]0
        if ($parsed) {
            $score += 1000
        }
        $score += [double]$bytes.Length
        $score += ($printRatio * 120.0)

        $frameDesc = '{0}{1}{2}' -f $DataBits, (([string]$Parity).Substring(0,1).ToUpperInvariant()), $(if ($StopBits -eq 'One') { '1' } elseif ($StopBits -eq 'Two') { '2' } else { '1.5' })

        return [PSCustomObject]@{
            port = $Port
            baudrate = $Baud
            frame = $frameDesc
            ok = [bool]$parsed
            protocol_guess = $protocol
            bytes_count = $bytes.Length
            ascii_ratio = $printRatio
            score = [math]::Round($score, 2)
            peso_kg = if ($parsed) { $parsed.peso_kg } else { $null }
            estable = if ($parsed) { $parsed.estable } else { $null }
            payload_hex = $hex
            payload_ascii = $ascii
            error = $null
        }
    } catch {
        return [PSCustomObject]@{
            port = $Port
            baudrate = $Baud
            frame = '{0}{1}{2}' -f $DataBits, (([string]$Parity).Substring(0,1).ToUpperInvariant()), $(if ($StopBits -eq 'One') { '1' } elseif ($StopBits -eq 'Two') { '2' } else { '1.5' })
            ok = $false
            protocol_guess = 'ERROR'
            bytes_count = 0
            ascii_ratio = 0
            score = 0
            peso_kg = $null
            estable = $null
            payload_hex = ''
            payload_ascii = ''
            error = $_.Exception.Message
        }
    } finally {
        if ($serial -and $serial.IsOpen) {
            $serial.Close()
        }
        if ($serial) {
            $serial.Dispose()
        }
    }
}

$targetPorts = Get-TargetPorts -Requested $Ports
if (-not $targetPorts -or $targetPorts.Count -eq 0) {
    Write-Host 'No se detectaron puertos COM para escanear.' -ForegroundColor Yellow
    exit 1
}

$profiles = @(
    @{ dataBits = 8; parity = 'None'; stopBits = 'One' },
    @{ dataBits = 7; parity = 'Even'; stopBits = 'One' },
    @{ dataBits = 7; parity = 'Odd'; stopBits = 'One' },
    @{ dataBits = 8; parity = 'Even'; stopBits = 'One' }
)

$payloads = @(
    @{ name = 'cuora_firma'; hex = '00 02 02' },
    @{ name = 'cuora_peso'; hex = '00 01 01' },
    @{ name = 'enq'; hex = '05' },
    @{ name = 'cr'; hex = '0D' },
    @{ name = 'lf'; hex = '0A' },
    @{ name = 'w_cr'; hex = '57 0D' },
    @{ name = 'p_cr'; hex = '50 0D' }
)

$results = New-Object System.Collections.Generic.List[object]
foreach ($p in $targetPorts) {
    foreach ($b in $BaudRates) {
        foreach ($cfg in $profiles) {
            $results.Add((Probe-PortProfile -Port $p -Baud $b -Timeout $TimeoutMs -DataBits $cfg.dataBits -Parity $cfg.parity -StopBits $cfg.stopBits -Payloads $payloads))
        }
    }
}

$sorted = $results | Sort-Object -Property @{Expression='score';Descending=$true}, @{Expression='bytes_count';Descending=$true}
$topResults = $sorted | Select-Object -First $Top

if ($Json) {
    [PSCustomObject]@{
        scanned_ports = $targetPorts
        baudrates = $BaudRates
        profiles = $profiles
        top = $topResults
        all = $results
    } | ConvertTo-Json -Depth 6
    exit 0
}

Write-Host ''
Write-Host '=== Escaneo de balanzas (CUORA) ===' -ForegroundColor Cyan
Write-Host ('Puertos: {0} | BaudRates: {1} | Timeout: {2}ms' -f ($targetPorts -join ', '), ($BaudRates -join ', '), $TimeoutMs) -ForegroundColor DarkGray
Write-Host ''

foreach ($r in $topResults) {
    $status = if ($r.ok) { 'OK' } elseif ($r.protocol_guess -eq 'SIN_RESPUESTA') { 'SIN RESPUESTA' } else { 'ERROR/OTRO' }
    $color = if ($r.ok) { 'Green' } elseif ($r.protocol_guess -eq 'SIN_RESPUESTA') { 'Yellow' } else { 'Red' }

    Write-Host ('[{0}] {1} @ {2} [{3}] -> {4} | score={5}' -f $status, $r.port, $r.baudrate, $r.frame, $r.protocol_guess, $r.score) -ForegroundColor $color
    if ($r.ok) {
        Write-Host ('  Peso: {0} kg | Estable: {1} | Bytes: {2}' -f $r.peso_kg, $r.estable, $r.bytes_count) -ForegroundColor Gray
    } elseif ($r.error) {
        Write-Host ('  Error: {0}' -f $r.error) -ForegroundColor DarkYellow
    } else {
        Write-Host ('  Bytes recibidos: {0} | ascii_ratio: {1}' -f $r.bytes_count, $r.ascii_ratio) -ForegroundColor DarkYellow
    }
}

$best = $topResults | Select-Object -First 1
$hasUseful = $false
foreach ($r in $topResults) {
    if (($r.ok -eq $true) -or ([int]$r.bytes_count -gt 0)) {
        $hasUseful = $true
        break
    }
}
Write-Host ''
if ($best -and $hasUseful) {
    Write-Host ('Recomendado: puerto={0} baud={1} frame={2}' -f $best.port, $best.baudrate, $best.frame) -ForegroundColor Green
    if ($best.ok) {
        Write-Host 'Protocolo probable: CUORA_MAX_V6.2' -ForegroundColor Green
    } else {
        Write-Host 'Protocolo exacto no identificado, pero esta configuración mostró mejor respuesta serial.' -ForegroundColor Yellow
    }
} else {
    Write-Host 'No se detectó respuesta útil en los puertos escaneados.' -ForegroundColor Yellow
}
