@echo off
setlocal
set "SCRIPT_DIR=%~dp0"

powershell -NoProfile -ExecutionPolicy Bypass -File "%SCRIPT_DIR%iniciar_balmanz_kiosco.ps1" -CerrarChrome -CajaPantallaIndex 0 -DisplayPantallaIndex 1
if errorlevel 1 (
    echo.
    echo Error al iniciar Balmanz en modo kiosco.
    pause
)
