[CmdletBinding()]
param(
    [int]$WaitSeconds = 40,
    [int]$Numero = 2,
    [int]$TailLauncher = 40,
    [int]$TailDaemon = 160
)

$ErrorActionPreference = 'Stop'
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path

$launcher = Join-Path $scriptDir 'iniciar_balanza_2.ps1'
$launcherLog = Join-Path $scriptDir ("tmp_balanza_launcher_b{0}.log" -f $Numero)
$daemonLog = Join-Path $scriptDir ("tmp_balanza_daemon_b{0}.log" -f $Numero)
$cacheFile = Join-Path $scriptDir ("tmp_peso_cache_b{0}.json" -f $Numero)

function Get-TailSafe([string]$path, [int]$tail) {
    if (Test-Path $path) {
        try { return (Get-Content $path -Tail $tail -ErrorAction Stop) } catch { return @("<error leyendo {0}: {1}>" -f $path, $_.Exception.Message) }
    }
    return @("<no existe: $path>")
}

Write-Host "=== Diagnostico B$Numero ===" -ForegroundColor Cyan
Write-Host "Carpeta: $scriptDir"
Write-Host "Espera: ${WaitSeconds}s"

Remove-Item $launcherLog -ErrorAction SilentlyContinue
Remove-Item $daemonLog -ErrorAction SilentlyContinue
Remove-Item $cacheFile -ErrorAction SilentlyContinue

if (-not (Test-Path $launcher)) {
    throw "No existe launcher: $launcher"
}

$runId = [DateTimeOffset]::Now.ToUnixTimeMilliseconds()
Write-Host "RunId: $runId"

& powershell -NoProfile -ExecutionPolicy Bypass -File $launcher -Numero $Numero | Out-Null

for ($i = $WaitSeconds; $i -gt 0; $i--) {
    if ($i % 10 -eq 0 -or $i -le 5) {
        Write-Host "Esperando... $i s"
    }
    Start-Sleep -Seconds 1
}

$procInfo = Get-CimInstance Win32_Process -ErrorAction SilentlyContinue |
    Where-Object {
        $_.Name -eq 'powershell.exe' -and $_.CommandLine -like '*balanza_daemon_b2.ps1*'
    } |
    Select-Object ProcessId, CommandLine

$ports = [System.IO.Ports.SerialPort]::GetPortNames() | Sort-Object

$launcherTail = Get-TailSafe -path $launcherLog -tail $TailLauncher
$daemonTail = Get-TailSafe -path $daemonLog -tail $TailDaemon

$cacheExists = Test-Path $cacheFile
$cacheLine = if ($cacheExists) { Get-Content $cacheFile -TotalCount 1 } else { '<cache no generado>' }

$report = New-Object System.Collections.Generic.List[string]
$report.Add("=== RESUMEN B$Numero ===")
$report.Add("RunId=$runId")
$report.Add("Ports=" + ($(if ($ports) { $ports -join ',' } else { '(ninguno)' })))
$report.Add("CacheExists=$cacheExists")
$report.Add("CacheFile=$cacheFile")
$report.Add('')
$report.Add('--- Launcher tail ---')
$report.AddRange([string[]]$launcherTail)
$report.Add('')
$report.Add('--- Daemon tail ---')
$report.AddRange([string[]]$daemonTail)
$report.Add('')
$report.Add('--- Cache line ---')
$report.Add([string]$cacheLine)
$report.Add('')
$report.Add('--- Proceso daemon B2 ---')
if ($procInfo) {
    foreach ($p in $procInfo) {
        $report.Add(("PID={0} CMD={1}" -f $p.ProcessId, $p.CommandLine))
    }
} else {
    $report.Add('<sin proceso daemon activo>')
}

$reportPath = Join-Path $scriptDir ("tmp_diagnostico_b{0}_{1}.log" -f $Numero, $runId)
$report | Set-Content -Path $reportPath -Encoding UTF8

$report | ForEach-Object { Write-Host $_ }
Write-Host ""
Write-Host "Reporte guardado en: $reportPath" -ForegroundColor Green
