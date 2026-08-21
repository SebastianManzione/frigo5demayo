@echo off
setlocal
set "SCRIPT_DIR=%~dp0"
set "PS_SCRIPT=%SCRIPT_DIR%iniciar_balmanz_kiosco.ps1"

if /I "%~1"=="/?" goto :help
if /I "%~1"=="-h" goto :help
if /I "%~1"=="/h" goto :help

if not exist "%PS_SCRIPT%" (
    echo ERROR: No se encontro el launcher principal:
    echo %PS_SCRIPT%
    exit /b 1
)

echo.
echo === INICIAR SOLO DAEMONS DE BALANZA ===
echo Este script NO abre caja.php, display_cliente ni Chrome.
echo Toma la configuracion de config_servidor.local.json.
if not "%~1"=="" (
    echo Parametros extra: %*
)
echo.

powershell -NoProfile -ExecutionPolicy Bypass -File "%PS_SCRIPT%" -SoloDaemons %*
set "EXITCODE=%ERRORLEVEL%"

echo.
if "%EXITCODE%"=="0" (
    echo Launcher ejecutado. Revisa logs si hace falta:
    echo   %SCRIPT_DIR%tmp_balanza_daemon_b1.log
    echo   %SCRIPT_DIR%tmp_balanza_daemon_b2.log
    echo   %SCRIPT_DIR%tmp_balanza_launcher_b2.log
) else (
    echo El launcher devolvio error %EXITCODE%.
)

exit /b %EXITCODE%

:help
echo.
echo Uso:
echo   iniciar_solo_daemons_balanzas.bat
echo   iniciar_solo_daemons_balanzas.bat -CerrarChrome
echo.
echo Inicia unicamente los daemons de balanza usando config_servidor.local.json.
echo No abre kiosco, ni caja, ni display.
exit /b 0