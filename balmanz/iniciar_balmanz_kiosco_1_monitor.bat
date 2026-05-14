@echo off
setlocal
set "SCRIPT_DIR=%~dp0"

powershell -NoProfile -ExecutionPolicy Bypass -File "%SCRIPT_DIR%iniciar_balmanz_kiosco_1_monitor.ps1" -CerrarChrome -CajaPantallaIndex 0
if errorlevel 1 (
    echo.
    echo Error al iniciar Balmanz en modo 1 monitor.
    pause
)
