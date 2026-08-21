@echo off
setlocal
set "SCRIPT_DIR=%~dp0"
set "PS_SCRIPT=%SCRIPT_DIR%scan_balanza_protocol.ps1"

if /I "%~1"=="/h" goto :help
if /I "%~1"=="-h" goto :help
if /I "%~1"=="/?" goto :help

if not exist "%PS_SCRIPT%" (
    echo ERROR: No se encontro el script de escaneo en:
    echo %PS_SCRIPT%
    exit /b 1
)

set "LOG_DIR=%SCRIPT_DIR%logs"
if not exist "%LOG_DIR%" mkdir "%LOG_DIR%"

for /f %%I in ('powershell -NoProfile -Command "Get-Date -Format yyyyMMdd_HHmmss"') do set "TS=%%I"
set "LOG_JSON=%LOG_DIR%\scan_balanza_protocol_%TS%.json"

echo.
echo === ESCANEO PROTOCOLO BALANZA ===
if "%~1"=="" (
    echo Modo: escaneo automatico en todos los puertos COM detectados.
) else (
    echo Parametros: %*
)
echo Nota: puede tardar varios minutos segun cantidad de puertos y baudios.
echo.

powershell -NoProfile -ExecutionPolicy Bypass -File "%PS_SCRIPT%" -ShowProgress -OutJsonFile "%LOG_JSON%" %*
set "SCAN_EXIT=%ERRORLEVEL%"

if exist "%LOG_JSON%" (
    echo Log JSON: %LOG_JSON%
 ) else (
    echo Aviso: no se pudo generar el log JSON.
)

if not "%SCAN_EXIT%"=="0" (
    echo.
    echo Escaneo finalizado con advertencias o sin puertos detectados.
)

exit /b %SCAN_EXIT%

:help
echo.
echo Uso:
echo   scan_balanza_protocol.bat
echo   scan_balanza_protocol.bat COM3
echo   scan_balanza_protocol.bat -Ports COM3,COM5 -TimeoutMs 1000 -Top 15
echo.
echo Nota: los parametros se envian al script scan_balanza_protocol.ps1
exit /b 0
