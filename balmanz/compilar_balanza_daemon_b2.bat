@echo off
setlocal
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0compilar_balanza_daemon_b2.ps1"
if errorlevel 1 (
  echo.
  echo ERROR compilando balanza_daemon_b2.exe
  exit /b 1
)
echo.
echo Compilacion OK.
exit /b 0
