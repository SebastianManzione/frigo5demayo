[CmdletBinding()]
param(
    [string]$Puerto = 'COM5',
    [int]$Numero = 2,
    [int]$Baudrate = 9600,
    [int]$DataBits = 8,
    [string]$Parity = 'none',
    [string]$StopBits = '1',
    [string]$PesoDivisor = '10'
)

$ErrorActionPreference = 'Stop'
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $scriptDir

function Write-Step([string]$msg) {
    Write-Host "`n==> $msg" -ForegroundColor Cyan
}

function Stop-BalanzaProcesses {
    Write-Step 'Cerrando procesos viejos de balanza'

    $targets = Get-CimInstance Win32_Process -ErrorAction SilentlyContinue |
        Where-Object {
            ($_.CommandLine -match 'balanza_daemon|iniciar_balanza_2') -or
            ($_.Name -in @('balanza_daemon_b2.exe', 'balanza_daemon.exe', 'balanza_daemon_v2.exe', 'balanza_daemon_v3.exe'))
        }

    foreach ($p in $targets) {
        try {
            Stop-Process -Id $p.ProcessId -Force -ErrorAction SilentlyContinue
            Write-Host ("STOP PID=" + $p.ProcessId + " NAME=" + $p.Name)
        } catch {}
    }

    $pythonTargets = Get-CimInstance Win32_Process -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -eq 'python.exe' -and $_.CommandLine -like '*balanza_daemon.py*' }

    foreach ($p in $pythonTargets) {
        try {
            Stop-Process -Id $p.ProcessId -Force -ErrorAction SilentlyContinue
            Write-Host ("STOP PID=" + $p.ProcessId + " NAME=python.exe")
        } catch {}
    }
}

function Remove-B2StateFiles {
    Write-Step 'Limpiando logs/cache B2 de sesiones anteriores'
    Remove-Item .\tmp_balanza_daemon_b2.log, .\tmp_balanza_launcher_b2.log, .\tmp_peso_cache_b2.json -Force -ErrorAction SilentlyContinue
}

function Start-B2 {
    Write-Step 'Iniciando B2 (launcher)'
    & powershell.exe -NoProfile -ExecutionPolicy Bypass -File .\iniciar_balanza_2.ps1 -Puerto $Puerto -Numero $Numero -Baudrate $Baudrate -DataBits $DataBits -Parity $Parity -StopBits $StopBits -PesoDivisor $PesoDivisor
}

function Show-Summary {
    Write-Step 'Resumen launcher B2'
    if (Test-Path .\tmp_balanza_launcher_b2.log) {
        Get-Content .\tmp_balanza_launcher_b2.log -Tail 25
    } else {
        Write-Warning 'No existe tmp_balanza_launcher_b2.log'
    }

    Write-Step 'Resumen daemon B2'
    if (Test-Path .\tmp_balanza_daemon_b2.log) {
        Get-Content .\tmp_balanza_daemon_b2.log -Tail 40
    } else {
        Write-Warning 'No existe tmp_balanza_daemon_b2.log'
    }

    Write-Step 'Estado cache B2'
    if (Test-Path .\tmp_peso_cache_b2.json) {
        Get-Item .\tmp_peso_cache_b2.json | Select-Object LastWriteTime, Length | Format-List
        Get-Content .\tmp_peso_cache_b2.json
    } else {
        Write-Warning 'No existe tmp_peso_cache_b2.json'
    }

    Write-Step 'Prueba API local B2 (sin fallback remoto)'
    try {
        $r = Invoke-RestMethod 'http://localhost/sistemaxpollo/balmanz/api_caja.php?action=peso&balanza=2&no_remote_fallback=1'
        $r | Format-List
    } catch {
        Write-Warning ("Error consultando API B2: " + $_.Exception.Message)
    }
}

try {
    Write-Host '--- FIX BALANZA 2 ---' -ForegroundColor Yellow
    Write-Host ("Ruta: " + $scriptDir)
    Write-Host ("Configuracion: Puerto=" + $Puerto + " Numero=" + $Numero + " Baud=" + $Baudrate + " Frame=" + $DataBits + $Parity + $StopBits + " Divisor=" + $PesoDivisor)

    Stop-BalanzaProcesses
    Start-Sleep -Milliseconds 700

    Remove-B2StateFiles
    Start-B2

    Start-Sleep -Milliseconds 1800
    Show-Summary

    Write-Host "`nListo. Si en API dice success=True, B2 quedo operativa." -ForegroundColor Green
} catch {
    Write-Error ("Fallo fix_balanza2.ps1: " + $_.Exception.Message)
    exit 1
}
