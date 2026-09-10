@echo off
title DAEMON BALANZA REMOTA - FRIGORIFICO 5 DE MAYO
color 0A
cd /d "%~dp0"

:INICIO
cls
echo ==============================================================================
echo     INICIANDO DAEMON DE BALANZA REMOTA (FRIGO 5 DE MAYO)
echo ==============================================================================
echo.

:: 1. Ejecutar con PowerShell nativo de Windows (el mas confiable para puertos serie)
echo [OK] Iniciando daemon nativo en PowerShell...
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0daemon_balanza_remota.ps1"

:FIN
echo.
echo El daemon se ha detenido. Reiniciando en 3 segundos...
timeout /t 3 /nobreak >nul
goto INICIO
