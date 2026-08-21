@echo off
setlocal

if /I "%~1"=="/?" goto :help
if /I "%~1"=="-h" goto :help
if /I "%~1"=="/h" goto :help

echo.
echo === DETENER SOLO DAEMONS DE BALANZA ===
echo Este script NO cierra Chrome, caja ni display.
echo.

REM Cerrar daemons EXE (B1/B2)
taskkill /F /IM balanza_daemon.exe >nul 2>&1
taskkill /F /IM balanza_daemon_v2.exe >nul 2>&1
taskkill /F /IM balanza_daemon_v3.exe >nul 2>&1
taskkill /F /IM balanza_daemon_b2.exe >nul 2>&1

REM Cerrar daemons Python fallback (si existen)
powershell -NoProfile -ExecutionPolicy Bypass -Command "Get-CimInstance Win32_Process -ErrorAction SilentlyContinue | Where-Object { $_.Name -eq 'python.exe' -and $_.CommandLine -like '*balanza_daemon.py*' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }" >nul 2>&1

REM Cerrar daemons PowerShell/pwsh de balanza (si existen)
powershell -NoProfile -ExecutionPolicy Bypass -Command "Get-CimInstance Win32_Process -ErrorAction SilentlyContinue | Where-Object { ($_.Name -eq 'powershell.exe' -or $_.Name -eq 'pwsh.exe') -and ($_.CommandLine -like '*balanza_daemon_b2.ps1*' -or $_.CommandLine -like '*iniciar_balanza_2.ps1*') } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }" >nul 2>&1

echo Listo. Los daemons de balanza fueron detenidos.
exit /b 0

:help
echo.
echo Uso:
echo   detener_solo_daemons_balanzas.bat
echo.
echo Detiene unicamente los daemons de balanza.
echo No cierra Chrome, ni caja, ni display.
exit /b 0