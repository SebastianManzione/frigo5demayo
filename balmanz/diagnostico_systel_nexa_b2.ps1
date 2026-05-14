param(
    [string]$Puerto = 'COM5',
    [int]$Baudrate = 9600,
    [int]$DataBits = 8,
    [string]$Parity = 'none',
    [string]$StopBits = '1'
)

$ErrorActionPreference = 'Continue'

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

function Read-Bytes([System.IO.Ports.SerialPort]$port, [int]$waitMs = 120) {
    Start-Sleep -Milliseconds $waitMs
    $acc = New-Object System.Collections.Generic.List[byte]
    for ($i = 0; $i -lt 4; $i++) {
        $toRead = 0
        try { $toRead = $port.BytesToRead } catch { $toRead = 0 }
        if ($toRead -gt 0) {
            $buf = New-Object byte[] $toRead
            $read = $port.Read($buf, 0, $toRead)
            if ($read -gt 0) {
                for ($j = 0; $j -lt $read; $j++) {
                    $acc.Add([byte]$buf[$j])
                }
            }
            Start-Sleep -Milliseconds 10
        }
    }
    return ,$acc.ToArray()
}

$frames = @(
    @{ Name = 'ENQ'; Bytes = [byte[]](0x05) },
    @{ Name = 'CR'; Bytes = [byte[]](0x0D) },
    @{ Name = 'LF'; Bytes = [byte[]](0x0A) },
    @{ Name = 'P+CR'; Bytes = [byte[]](0x50, 0x0D) },
    @{ Name = 'W+CR'; Bytes = [byte[]](0x57, 0x0D) },
    @{ Name = 'PW+CR'; Bytes = [byte[]](0x50, 0x57, 0x0D) },
    @{ Name = 'STX'; Bytes = [byte[]](0x02) },
    @{ Name = 'EOT'; Bytes = [byte[]](0x04) }
)

Write-Host "=== DIAGNOSTICO SYSTEL NEXA B2 ===" -ForegroundColor Cyan
Write-Host "Puerto=$Puerto Baud=$Baudrate Frame=${DataBits}${Parity}${StopBits}" -ForegroundColor Yellow
Write-Host ""

$port = $null
try {
    $port = New-Object System.IO.Ports.SerialPort $Puerto, $Baudrate
    $port.DataBits = $DataBits
    $port.Parity = Get-ParityEnum $Parity
    $port.StopBits = Get-StopBitsEnum $StopBits
    $port.ReadTimeout = 400
    $port.WriteTimeout = 400
    $port.Open()

    foreach ($frame in $frames) {
        try { $port.DiscardInBuffer() } catch {}
        Start-Sleep -Milliseconds 30
        $port.Write($frame.Bytes, 0, $frame.Bytes.Length)
        $rx = Read-Bytes -port $port -waitMs 180

        $hex = ''
        $ascii = ''
        if ($rx.Length -gt 0) {
            $hex = ($rx | ForEach-Object { '{0:X2}' -f $_ }) -join ' '
            $ascii = ($rx | ForEach-Object { if ($_ -ge 32 -and $_ -le 126) { [char]$_ } else { '.' } }) -join ''
        }

        if ($rx.Length -gt 0) {
            Write-Host ("[{0}] bytes={1} hex='{2}' ascii='{3}'" -f $frame.Name, $rx.Length, $hex, $ascii) -ForegroundColor Green
        } else {
            Write-Host ("[{0}] sin respuesta" -f $frame.Name) -ForegroundColor DarkGray
        }
    }

    Write-Host ""
    Write-Host 'Escucha pasiva 2s:' -ForegroundColor Cyan
    try { $port.DiscardInBuffer() } catch {}
    $passive = Read-Bytes -port $port -waitMs 2000
    if ($passive.Length -gt 0) {
        $hexPassive = ($passive | ForEach-Object { '{0:X2}' -f $_ }) -join ' '
        $asciiPassive = ($passive | ForEach-Object { if ($_ -ge 32 -and $_ -le 126) { [char]$_ } else { '.' } }) -join ''
        Write-Host ("pasivo bytes={0} hex='{1}' ascii='{2}'" -f $passive.Length, $hexPassive, $asciiPassive) -ForegroundColor Green
    } else {
        Write-Host 'pasivo sin respuesta' -ForegroundColor Yellow
    }
} catch {
    Write-Host ("ERROR: " + $_.Exception.Message) -ForegroundColor Red
} finally {
    if ($port) {
        try { if ($port.IsOpen) { $port.Close() } } catch {}
        try { $port.Dispose() } catch {}
    }
}

Write-Host ""
Write-Host '=== FIN ===' -ForegroundColor Cyan
