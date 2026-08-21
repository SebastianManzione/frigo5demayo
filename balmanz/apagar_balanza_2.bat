@echo off
setlocal
set "SCRIPT_DIR=%~dp0"
set "PS_SCRIPT=%SCRIPT_DIR%apagar_balanza_2.ps1"

echo.
echo === APAGAR BALANZA 2 ===
echo Cerrando solo procesos de Balanza 2...
echo.

if not exist "%PS_SCRIPT%" (
    echo ERROR: No se encontro:
    echo %PS_SCRIPT%
    exit /b 1
)

powershell -NoProfile -ExecutionPolicy Bypass -File "%PS_SCRIPT%"

if errorlevel 1 (
    echo.
    echo Error al intentar detener Balanza 2.
    exit /b 1
)

echo.
echo Listo. Balanza 2 quedo apagada.
exit /b 0
