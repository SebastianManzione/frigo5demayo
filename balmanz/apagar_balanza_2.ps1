[CmdletBinding()]
param()

$ErrorActionPreference = 'Stop'
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$numero = 2

$targets = Get-CimInstance Win32_Process -ErrorAction SilentlyContinue |
    Where-Object {
        (
            ($_.Name -eq 'powershell.exe' -or $_.Name -eq 'pwsh.exe') -and
            ($_.CommandLine -like '*balanza_daemon_b2.ps1*' -or $_.CommandLine -like '*iniciar_balanza_2.ps1*')
        ) -or (
            $_.Name -eq 'balanza_daemon_b2.exe' -and
            $_.CommandLine -match ('(^|\s)' + [regex]::Escape([string]$numero) + '(\s|$)')
        ) -or (
            $_.Name -eq 'python.exe' -and
            $_.CommandLine -like '*balanza_daemon.py*' -and
            $_.CommandLine -match '(^|\s)2(\s|$)'
        )
    }

if ($targets -and $targets.Count -gt 0) {
    foreach ($p in $targets) {
        try {
            Stop-Process -Id $p.ProcessId -Force -ErrorAction SilentlyContinue
            Write-Host ('STOP PID=' + $p.ProcessId + ' NAME=' + $p.Name)
        } catch {
        }
    }
    Write-Host ('Procesos B2 detenidos: ' + $targets.Count) -ForegroundColor Green
} else {
    Write-Host 'No habia procesos activos de Balanza 2.' -ForegroundColor Yellow
}

$launcherLog = Join-Path $scriptDir 'tmp_balanza_launcher_b2.log'
if (Test-Path $launcherLog) {
    Add-Content -Path $launcherLog -Value ('[' + (Get-Date -Format 'yyyy-MM-dd HH:mm:ss') + '] STOP_MANUAL_B2') -Encoding UTF8
}
