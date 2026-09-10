@echo off
title DIAGNOSTICO DE BALANZA - FRIGORIFICO 5 DE MAYO
color 0E
cd /d "%~dp0"

echo ==============================================================================
echo       DIAGNOSTICO DE COMUNICACION CON LA BALANZA (FRIGO 5 DE MAYO)
echo ==============================================================================
echo.

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0diagnostico_balanza.ps1"

echo.
pause
