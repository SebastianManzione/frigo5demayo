[CmdletBinding()]
param(
    [string]$Puerto = "COM5",
    [int]$Numero = 2,
    [int]$Baudrate = 9600,
    [int]$DataBits = 8,
    [string]$Parity = "none",
    [string]$StopBits = "1",
    [string]$Protocol = "",
    [string]$PesoDivisor = "",
    [switch]$PreferExe
)

$ErrorActionPreference = 'Stop'
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$psDaemon = Join-Path $scriptDir 'balanza_daemon_b2.ps1'
$exeDaemonB2 = Join-Path $scriptDir 'balanza_daemon_b2.exe'
$launcherLog = Join-Path $scriptDir ('tmp_balanza_launcher_b{0}.log' -f $Numero)
$cacheFile = Join-Path $scriptDir ('tmp_peso_cache_b{0}.json' -f $Numero)

function Read-LocalConfig {
    $configPath = Join-Path $scriptDir 'config_servidor.local.json'
    if (-not (Test-Path $configPath)) {
        return $null
    }

    try {
        return Get-Content -Path $configPath -Raw -Encoding UTF8 | ConvertFrom-Json
    } catch {
        return $null
    }
}

function Write-LauncherLog([string]$msg) {
    $ts = Get-Date -Format 'yyyy-MM-dd HH:mm:ss'
    Add-Content -Path $launcherLog -Value ("[$ts] " + $msg) -Encoding UTF8
}

function Stop-B2Processes {
    $targets = Get-CimInstance Win32_Process -ErrorAction SilentlyContinue |
        Where-Object {
            (
                ($_.Name -eq 'powershell.exe' -or $_.Name -eq 'pwsh.exe') -and
                $_.CommandLine -like '*balanza_daemon_b2.ps1*'
            ) -or (
                $_.Name -eq 'balanza_daemon_b2.exe' -and
                $_.CommandLine -match ('(^|\s)' + [regex]::Escape([string]$Numero) + '(\s|$)')
            ) -or (
                $_.Name -eq 'python.exe' -and
                $_.CommandLine -like '*balanza_daemon.py*' -and
                $_.CommandLine -match '(^|\s)2(\s|$)'
            )
        }

    foreach ($proc in $targets) {
        try {
            Stop-Process -Id $proc.ProcessId -Force -ErrorAction SilentlyContinue
            Write-LauncherLog ("STOP_OLD_PID=" + $proc.ProcessId)
        } catch {
        }
    }
}

$config = Read-LocalConfig
if ($null -ne $config) {
    try {
        if ($config.PSObject.Properties.Name -contains 'balanza_2_habilitada') {
            $cfgB2Enabled = [string]$config.balanza_2_habilitada
            $b2Enabled = $cfgB2Enabled -in @('1', 'true', 'on', 'si', 'yes', 'True', 'TRUE')
            if (-not $b2Enabled) {
                Write-LauncherLog 'B2 deshabilitada en config_servidor.local.json (balanza_2_habilitada=0). No se inicia daemon.'
                exit 0
            }
        }
    } catch {}

    try {
        $cfgPuerto = [string]$config.balanza_puerto_secundario
        if (-not [string]::IsNullOrWhiteSpace($cfgPuerto)) {
            $Puerto = $cfgPuerto.Trim().ToUpperInvariant()
        }
    } catch {}

    try {
        if ($config.PSObject.Properties.Name -contains 'balanza_baudrate_secundario') {
            $cfgBaud = [int]$config.balanza_baudrate_secundario
            if ($cfgBaud -gt 0) { $Baudrate = $cfgBaud }
        }
    } catch {}

    try {
        if ($config.PSObject.Properties.Name -contains 'balanza_data_bits_b2') {
            $cfgBits = [int]$config.balanza_data_bits_b2
            if ($cfgBits -eq 7 -or $cfgBits -eq 8) { $DataBits = $cfgBits }
        }
    } catch {}

    try {
        if ($config.PSObject.Properties.Name -contains 'balanza_parity_b2') {
            $cfgParity = [string]$config.balanza_parity_b2
            if (-not [string]::IsNullOrWhiteSpace($cfgParity)) { $Parity = $cfgParity.Trim().ToLowerInvariant() }
        }
    } catch {}

    try {
        if ($config.PSObject.Properties.Name -contains 'balanza_stop_bits_b2') {
            $cfgStop = [string]$config.balanza_stop_bits_b2
            if (-not [string]::IsNullOrWhiteSpace($cfgStop)) { $StopBits = $cfgStop.Trim() }
        }
    } catch {}

    try {
        if ($config.PSObject.Properties.Name -contains 'balanza_protocolo_b2') {
            $cfgProto = [string]$config.balanza_protocolo_b2
            if (-not [string]::IsNullOrWhiteSpace($cfgProto)) { $Protocol = $cfgProto.Trim().ToUpperInvariant() }
        }
    } catch {}

    try {
        if ($config.PSObject.Properties.Name -contains 'balanza_peso_divisor_b2') {
            $cfgDiv = [string]$config.balanza_peso_divisor_b2
            if (-not [string]::IsNullOrWhiteSpace($cfgDiv)) { $PesoDivisor = $cfgDiv.Trim() }
        }
    } catch {}
}

if ([string]::IsNullOrWhiteSpace($PesoDivisor)) {
    if (([string]$Protocol).Trim().ToUpperInvariant() -eq 'SYSTEL_CHROMA') {
        $PesoDivisor = '1000'
    } else {
        $PesoDivisor = '10'
    }
}

Write-LauncherLog "Inicio B$Numero | Puerto=$Puerto | Baud=$Baudrate | Frame=${DataBits}${Parity}${StopBits} | Protocolo=$Protocol | Divisor=$PesoDivisor"
Write-LauncherLog ("SESSION=" + ([DateTimeOffset]::Now.ToUnixTimeMilliseconds()))
Stop-B2Processes
Start-Sleep -Milliseconds 300

$puertos = [System.IO.Ports.SerialPort]::GetPortNames()
if (-not ($puertos -contains $Puerto)) {
    $listaPuertos = if ($puertos -and $puertos.Count -gt 0) { ($puertos | Sort-Object) -join ',' } else { '(ninguno)' }
    Write-LauncherLog ("WARN: puerto no detectado '$Puerto' | disponibles=$listaPuertos | continuo arranque por override operativo")
}

if ($PreferExe -and (Test-Path $exeDaemonB2)) {
    $argsB2 = @(
        [string]$Puerto,
        [string]$Numero,
        [string]$Baudrate,
        [string]$DataBits,
        [string]$Parity,
        [string]$StopBits,
        [string]$PesoDivisor
    )
    $proc = Start-Process -FilePath $exeDaemonB2 -ArgumentList $argsB2 -WorkingDirectory $scriptDir -WindowStyle Hidden -PassThru
    Write-LauncherLog 'MODE=EXE_B2'
} else {
    $daemonParams = @(
        '-NoProfile',
        '-ExecutionPolicy', 'Bypass',
        '-File', $psDaemon,
        '-Puerto', [string]$Puerto,
        '-Numero', [string]$Numero,
        '-Baudrate', [string]$Baudrate,
        '-DataBits', [string]$DataBits,
        '-Parity', [string]$Parity,
        '-StopBits', [string]$StopBits,
        '-Protocol', [string]$Protocol,
        '-PesoDivisor', [string]$PesoDivisor
    )
    $proc = Start-Process -FilePath 'powershell.exe' -ArgumentList $daemonParams -WorkingDirectory $scriptDir -WindowStyle Hidden -PassThru
    Write-LauncherLog 'MODE=PS_B2'
}

Write-LauncherLog ("PID=" + $proc.Id)

Start-Sleep -Milliseconds 1200
try {
    $alive = Get-Process -Id $proc.Id -ErrorAction SilentlyContinue
    if ($alive) {
        Write-LauncherLog ("PID_ALIVE=" + $proc.Id)
    } else {
        Write-LauncherLog ("PID_EXIT_EARLY=" + $proc.Id)
    }
} catch {
    Write-LauncherLog ("PID_CHECK_ERROR=" + $_.Exception.Message)
}

Start-Sleep -Milliseconds 2500
if (Test-Path $cacheFile) {
    $item = Get-Item $cacheFile
    Write-LauncherLog ("CACHE_OK " + $item.LastWriteTime.ToString('yyyy-MM-dd HH:mm:ss'))
} else {
    Start-Sleep -Milliseconds 4500
    if (Test-Path $cacheFile) {
        $item = Get-Item $cacheFile
        Write-LauncherLog ("CACHE_OK_LATE " + $item.LastWriteTime.ToString('yyyy-MM-dd HH:mm:ss'))
    } else {
        Write-LauncherLog 'CACHE_MISSING'
    }
}

