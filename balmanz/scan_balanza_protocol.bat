@echo off
setlocal
set "SCRIPT_DIR=%~dp0"

powershell -NoProfile -ExecutionPolicy Bypass -File "%SCRIPT_DIR%scan_balanza_protocol.ps1" %*
if errorlevel 1 (
    echo.
    echo Escaneo finalizado con advertencias o sin puertos detectados.
)
