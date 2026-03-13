Param(
  [string]$RemoteUser = "u985794923",
  [string]$RemoteHost = "145.79.216.156",
  [int]$RemotePort = 65002,
  [string]$RemoteRoot = "/home/u985794923/domains/premiumsommeliermeats.com.ar/public_html",
  [string]$LocalSistema = "$PSScriptRoot\sistema"
)

$ErrorActionPreference = 'Stop'

function Invoke-SSH($cmd) {
  & ssh -p $RemotePort ("{0}@{1}" -f $RemoteUser,$RemoteHost) $cmd
}

function Invoke-SCPDir($localDir, $remoteDir) {
  & scp -P $RemotePort -r $localDir ("{0}@{1}:{2}" -f $RemoteUser,$RemoteHost,$remoteDir)
}

Write-Host "=== Despliegue Premium Sommelier Meats (PowerShell) ===" -ForegroundColor Cyan

if (!(Test-Path $LocalSistema)) {
  throw "No se encontró la carpeta local: $LocalSistema"
}

$timestamp = Get-Date -Format yyyyMMdd_HHmmss

Write-Host "1) Test conexión SSH..." -ForegroundColor Yellow
Invoke-SSH "echo 'OK'" | Out-Null

Write-Host "2) Backup remoto de 'sistema' y resguardo de config.php..." -ForegroundColor Yellow
Invoke-SSH "cd $RemoteRoot; \
  if [ -f sistema/config.php ]; then cp sistema/config.php sistema/config.php.bak.$timestamp; fi; \
  tar -czf sistema_backup_$timestamp.tar.gz sistema 2>/dev/null || true"

Write-Host "3) Subiendo carpeta 'sistema' completa (puede tardar)..." -ForegroundColor Yellow
Invoke-SCPDir $LocalSistema $RemoteRoot/

Write-Host "4) Restaurando config.php si existía..." -ForegroundColor Yellow
Invoke-SSH "cd $RemoteRoot; \
  if [ -f sistema/config.php.bak.$timestamp ]; then mv -f sistema/config.php.bak.$timestamp sistema/config.php; fi"

Write-Host "5) Ajustando permisos..." -ForegroundColor Yellow
Invoke-SSH "cd $RemoteRoot; \
  chmod 755 sistema/tmpXls sistema/ticket/tmp 2>/dev/null || true; \
  find sistema -type f -name '*.php' -exec chmod 644 {} \;"

Write-Host "=== Despliegue completado correctamente ($timestamp) ===" -ForegroundColor Green
