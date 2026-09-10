@echo off
title PROBADOR DE PUERTOS COM Y BALANZA
color 0E
cd /d "%~dp0"

echo ==============================================================================
echo           DETECCION Y DIAGNOSTICO DE PUERTOS COM (BALANZA)
echo ==============================================================================
echo.

powershell.exe -NoProfile -ExecutionPolicy Bypass -Command "Get-CimInstance Win32_PnPEntity | Where-Object { $_.Name -match 'COM\d+' } | Select-Object Name, DeviceID, Status | Format-Table -AutoSize"

echo.
echo Presiona cualquier tecla para escanear y probar lectura directa...
pause >nul

where python >nul 2>nul
if %errorlevel% equ 0 (
    python -c "import serial.tools.list_ports; ports = list(serial.tools.list_ports.comports()); print('\nPuertos disponibles:'); [print(f' - {p.device}: {p.description}') for p in ports]"
)

echo.
pause
