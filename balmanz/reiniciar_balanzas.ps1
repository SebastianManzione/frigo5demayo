[CmdletBinding()]
param(
    [string]$PuertoB1 = 'COM4',
    [int]$NumeroB1 = 1,
    [int]$BaudB1 = 115200,
    [string]$PuertoB2 = 'COM5',
    [int]$NumeroB2 = 2,
    [int]$BaudB2 = 9600
)

$ErrorActionPreference = 'Stop'
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $scriptDir

function Step([string]$m) { Write-Host "`n==> $m" -ForegroundColor Cyan }

Step 'Cerrar procesos previos de balanzas'
Get-CimInstance Win32_Process -ErrorAction SilentlyContinue |
Where-Object {
    ($_.Name -in @('powershell.exe','pwsh.exe','python.exe','balanza_daemon.exe','balanza_daemon_v2.exe','balanza_daemon_v3.exe','balanza_daemon_b2.exe')) -and
    ($_.CommandLine -match 'balanza_daemon|iniciar_balanza_2|iniciar_balmanz_kiosco')
} |
ForEach-Object {
    try { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue } catch {}
}

Start-Sleep -Milliseconds 600

Step 'Limpiar cache/logs temporales'
Remove-Item .\tmp_peso_cache_b1.json, .\tmp_peso_cache_b2.json, .\tmp_balanza_daemon_b1.log, .\tmp_balanza_daemon_b2.log, .\tmp_balanza_launcher_b2.log -Force -ErrorAction SilentlyContinue

Step 'Arrancar B1 desde C:'
$exeB1 = Join-Path $scriptDir 'balanza_daemon_v3.exe'
$pyB1 = Join-Path $scriptDir 'balanza_daemon.py'
if (Test-Path $exeB1) {
    Start-Process -FilePath $exeB1 -ArgumentList @($PuertoB1, [string]$NumeroB1) -WorkingDirectory $scriptDir -WindowStyle Hidden
    Write-Host "B1 iniciado con EXE v3"
} elseif (Test-Path $pyB1) {
    Start-Process -FilePath 'python.exe' -ArgumentList @($pyB1, $PuertoB1, [string]$NumeroB1, [string]$BaudB1, '8', 'none', '1', '1000') -WorkingDirectory $scriptDir -WindowStyle Hidden
    Write-Host "B1 iniciado con Python"
} else {
    throw 'No se encontro daemon para B1 (ni EXE ni Python).'
}

Step 'Arrancar B2 desde C:'
& powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\iniciar_balanza_2.ps1 -Puerto $PuertoB2 -Numero $NumeroB2 -Baudrate $BaudB2 -DataBits 8 -Parity none -StopBits 1 -PesoDivisor 10

Start-Sleep -Seconds 2

Step 'Probar API local B1/B2'
$r1 = Invoke-RestMethod 'http://localhost/balmanz/api_caja.php?action=peso&balanza=1&no_remote_fallback=1'
$r2 = Invoke-RestMethod 'http://localhost/balmanz/api_caja.php?action=peso&balanza=2&no_remote_fallback=1'

$r1 | Format-List
$r2 | Format-List

Step 'Resumen de procesos activos'
Get-CimInstance Win32_Process -ErrorAction SilentlyContinue |
Where-Object {
    ($_.Name -in @('powershell.exe','pwsh.exe','python.exe','balanza_daemon.exe','balanza_daemon_v2.exe','balanza_daemon_v3.exe','balanza_daemon_b2.exe')) -and
    ($_.CommandLine -match 'balanza_daemon|iniciar_balanza_2')
} |
Select-Object Name, ProcessId, CommandLine |
Format-Table -AutoSize

Write-Host "`nListo. Si ambos success=True, quedaron operativas B1 y B2." -ForegroundColor Green
