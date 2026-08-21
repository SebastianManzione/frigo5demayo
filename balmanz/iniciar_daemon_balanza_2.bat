@echo off
setlocal
set "SCRIPT_DIR=%~dp0"
set "PS_SCRIPT=%SCRIPT_DIR%iniciar_balanza_2.ps1"

if /I "%~1"=="/?" goto :help
if /I "%~1"=="-h" goto :help
if /I "%~1"=="/h" goto :help

if not exist "%PS_SCRIPT%" (
    echo ERROR: No se encontro el launcher de Balanza 2:
    echo %PS_SCRIPT%
    exit /b 1
)

echo.
echo === INICIAR SOLO DAEMON BALANZA 2 ===
echo Este script NO abre caja.php ni kiosco.
if "%~1"=="" (
    echo Usando configuracion de config_servidor.local.json
) else (
    echo Parametros: %*
)
echo.

powershell -NoProfile -ExecutionPolicy Bypass -File "%PS_SCRIPT%" %*
set "EXITCODE=%ERRORLEVEL%"

echo.
if "%EXITCODE%"=="0" (
    echo Launcher ejecutado. Revisa logs:
    echo   %SCRIPT_DIR%tmp_balanza_launcher_b2.log
    echo   %SCRIPT_DIR%tmp_balanza_daemon_b2.log
) else (
    echo El launcher devolvio error %EXITCODE%.
)

exit /b %EXITCODE%

:help
echo.
echo Uso:
echo   iniciar_daemon_balanza_2.bat
echo   iniciar_daemon_balanza_2.bat -Puerto COM6 -Baudrate 115200 -DataBits 8 -Parity none -StopBits 1 -PesoDivisor 10
echo.
echo Nota: si no pasas parametros, toma valores de config_servidor.local.json
exit /b 0
