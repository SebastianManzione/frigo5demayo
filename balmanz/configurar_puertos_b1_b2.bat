@echo off
REM Configurador de puertos para B1 y B2
REM Uso: configurar_puertos_b1_b2.bat [Puerto_B1] [Puerto_B2]
REM Ejemplo: configurar_puertos_b1_b2.bat COM3 COM5

setlocal enabledelayedexpansion

if "%1"=="" (
    REM Modo interactivo
    cls
    echo.
    echo === CONFIGURADOR DE PUERTOS - BALANZA 1 Y BALANZA 2 ===
    echo.
    echo Puertos COM disponibles:
    powershell -NoProfile -ExecutionPolicy Bypass -Command ^
        "[System.IO.Ports.SerialPort]::GetPortNames() | Where-Object {$_ -match '^COM\d+$'} | Sort-Object {[int]($_ -replace '^COM', '')} | ForEach-Object {Write-Host '  - $_'}"
    
    echo.
    set /p PUERTO_B1="Puerto de BALANZA 1 (B1) [ej: COM3]: "
    set /p PUERTO_B2="Puerto de BALANZA 2 (B2) [ej: COM5, Enter para omitir]: "
) else (
    set "PUERTO_B1=%1"
    set "PUERTO_B2=%2"
)

if "!PUERTO_B1!"=="" (
    echo.
    echo ERROR: Debes especificar puerto para B1
    exit /b 1
)

REM Ejecutar PowerShell
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0configurar_puertos_b1_b2.ps1" -PuertoB1 "!PUERTO_B1!" -PuertoB2 "!PUERTO_B2!"

exit /b %errorlevel%
