@echo off
REM Instalar Panel Cocina en sidebar (produccion O:\)
REM Ejecutar este archivo en el servidor donde esta O:\

set "ROOT=O:\"
if not exist "%ROOT%sistema\instalar_panel_cocina.php" (
  echo No se encontro %ROOT%sistema\instalar_panel_cocina.php
  echo Copie primero el archivo desde el proyecto de desarrollo.
  pause
  exit /b 1
)

echo.
echo ========================================
echo  Panel Cocina - instalador sidebar
echo ========================================
echo.
echo 1) Abri en el navegador del servidor:
echo    http://localhost/sistema/instalar_panel_cocina
echo    (o la URL de tu servidor + /sistema/instalar_panel_cocina)
echo.
echo 2) Verifica que diga "Instalacion completada"
echo.
echo 3) Borra el archivo instalar_panel_cocina.php cuando termines
echo.
pause
