@echo off
setlocal

echo Cerrando Balmanz kiosco...

REM Cerrar Chrome (caja + display)
taskkill /F /IM chrome.exe >nul 2>&1

REM Cerrar daemons EXE (B1/B2)
taskkill /F /IM balanza_daemon.exe >nul 2>&1
taskkill /F /IM balanza_daemon_v2.exe >nul 2>&1
taskkill /F /IM balanza_daemon_v3.exe >nul 2>&1
taskkill /F /IM balanza_daemon_b2.exe >nul 2>&1

REM Cerrar daemons Python fallback (si existen)
powershell -NoProfile -ExecutionPolicy Bypass -Command "Get-CimInstance Win32_Process -ErrorAction SilentlyContinue | Where-Object { $_.Name -eq 'python.exe' -and $_.CommandLine -like '*balanza_daemon.py*' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }" >nul 2>&1

REM Cerrar daemons PowerShell/pwsh de B2 (si existen)
powershell -NoProfile -ExecutionPolicy Bypass -Command "Get-CimInstance Win32_Process -ErrorAction SilentlyContinue | Where-Object { ($_.Name -eq 'powershell.exe' -or $_.Name -eq 'pwsh.exe') -and ($_.CommandLine -like '*balanza_daemon_b2.ps1*' -or $_.CommandLine -like '*iniciar_balanza_2.ps1*') } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }" >nul 2>&1

echo Listo. Chrome y todos los daemons de balanza fueron detenidos.
