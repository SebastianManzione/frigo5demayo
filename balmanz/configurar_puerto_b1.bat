@echo off
REM Configurador de Puerto COM para Balanza B1
REM Uso: configurar_puerto_b1.bat [PUERTO]
REM Ejemplo: configurar_puerto_b1.bat COM3

setlocal enabledelayedexpansion

if "%1"=="" (
    REM Modo interactivo
    cls
    echo.
    echo === CONFIGURADOR DE PUERTO COM - BALANZA B1 ===
    echo.
    echo Puertos COM disponibles en el sistema:
    
    powershell -NoProfile -ExecutionPolicy Bypass -Command ^
        "[System.IO.Ports.SerialPort]::GetPortNames() | Where-Object {$_ -match '^COM\d+$'} | Sort-Object {[int]($_ -replace '^COM', '')} | ForEach-Object {Write-Host '  - $_'}"
    
    echo.
    set /p PUERTO="Ingresa el puerto COM (ej: COM3, COM5): "
) else (
    set "PUERTO=%1"
)

if "!PUERTO!"=="" (
    echo.
    echo Cancelado.
    exit /b 0
)

REM Convertir a mayusculas
for %%A in (A B C D E F G H I J K L M N O P Q R S T U V W X Y Z) do set "PUERTO=!PUERTO:%%a=%%A!"

REM Validar formato COM#
echo.!PUERTO!| findstr /R "^COM[0-9][0-9]*$" >nul
if errorlevel 1 (
    echo ERROR: Formato invalido '!PUERTO!' (debe ser COM#, ej: COM3)
    exit /b 1
)

REM Aplicar cambio via PowerShell
echo.
echo Actualizando config_servidor.local.json...
echo.

powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0configurar_puerto_b1.ps1" -Puerto "!PUERTO!"

exit /b %errorlevel%
