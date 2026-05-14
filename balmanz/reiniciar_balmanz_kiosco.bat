@echo off
setlocal

echo Reiniciando Balmanz kiosco...

call "%~dp0cerrar_balmanz_kiosco.bat"
timeout /t 2 /nobreak >nul

if exist "%~dp0iniciar_balmanz_kiosco_1_monitor.ps1" (
  powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0iniciar_balmanz_kiosco_1_monitor.ps1"
) else (
  powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0iniciar_balmanz_kiosco.ps1"
)

exit /b %errorlevel%
