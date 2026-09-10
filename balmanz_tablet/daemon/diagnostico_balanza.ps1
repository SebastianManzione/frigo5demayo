$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$cfgPath = Join-Path $scriptDir "config_balanza_remota.json"

$puerto = "COM3"
$baudrate = 9600
if (Test-Path $cfgPath) {
    try {
        $cfg = Get-Content -Path $cfgPath -Raw | ConvertFrom-Json
        if ($cfg.puerto_com) { $puerto = [string]$cfg.puerto_com }
        if ($cfg.baudrate) { $baudrate = [int]$cfg.baudrate }
    } catch {}
}

Write-Host "Puerto configurado : $puerto" -ForegroundColor Cyan
Write-Host "Baudrate           : $baudrate" -ForegroundColor Cyan
Write-Host "Probando comunicacion serial directa...`n" -ForegroundColor Yellow

$testBauds = @($baudrate, 9600, 115200, 4800, 2400) | Select-Object -Unique

foreach ($baud in $testBauds) {
    Write-Host "--- Probando a $baud bps en $puerto ---" -ForegroundColor White
    $port = $null
    try {
        $port = New-Object System.IO.Ports.SerialPort($puerto, $baud, [System.IO.Ports.Parity]::None, 8, [System.IO.Ports.StopBits]::One)
        $port.ReadTimeout = 300
        $port.WriteTimeout = 300
        $port.DtrEnable = $true
        $port.RtsEnable = $true
        $port.Open()

        $frames = @(
            @{ Name = "ENQ (0x05)"; Bytes = [byte[]](0x05) },
            @{ Name = "Cuora Query"; Bytes = [byte[]](0x02, 0x30, 0x31, 0x30, 0x31, 0x03, 0x04) },
            @{ Name = "CR (0x0D)"; Bytes = [byte[]](0x0D) },
            @{ Name = "P+CR (0x50, 0x0D)"; Bytes = [byte[]](0x50, 0x0D) },
            @{ Name = "Pasivo (Escucha 1s)"; Bytes = $null }
        )

        foreach ($fr in $frames) {
            $port.DiscardInBuffer()
            if ($fr.Bytes -ne $null) {
                $port.Write($fr.Bytes, 0, $fr.Bytes.Length)
                Start-Sleep -Milliseconds 40
            } else {
                Start-Sleep -Milliseconds 1000
            }

            $rx = @()
            $deadline = (Get-Date).AddMilliseconds(200)
            while ((Get-Date) -lt $deadline) {
                while ($port.BytesToRead -gt 0) { $rx += $port.ReadByte() }
                if ($rx.Count -ge 8) { break }
                Start-Sleep -Milliseconds 10
            }

            if ($rx.Count -gt 0) {
                $hex = ($rx | ForEach-Object { "{0:X2}" -f $_ }) -join " "
                $ascii = ($rx | ForEach-Object { if ($_ -ge 32 -and $_ -le 126) { [char]$_ } else { "." } }) -join ""
                Write-Host "  [OK] $($fr.Name): Respondió $($rx.Count) bytes -> HEX: [$hex] | ASCII: [$ascii]" -ForegroundColor Green
            } else {
                Write-Host "  [--] $($fr.Name): Sin respuesta" -ForegroundColor DarkGray
            }
        }
    } catch {
        Write-Host "  [ERROR] No se pudo abrir $puerto a $baud bps: $($_.Exception.Message)" -ForegroundColor Red
    } finally {
        if ($port -ne $null) {
            try { if ($port.IsOpen) { $port.Close() } } catch {}
            $port.Dispose()
        }
    }
}
