# Empaqueta el módulo Turnero para instalar en otra PC (Balmanz / Frigo 5 de Mayo)
# Uso: powershell -ExecutionPolicy Bypass -File deploy\empaquetar_turnero.ps1

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path)
$balmanzRoot = Join-Path (Split-Path -Parent $root) 'balmanz'
if (-not (Test-Path $balmanzRoot)) {
    $balmanzRoot = Join-Path $root 'balmanz'
}
$deployDir = Join-Path $root 'deploy'
$outDir = Join-Path $deployDir 'turnero_paquete'
$zipPath = Join-Path $deployDir ("turnero_update_" + (Get-Date -Format 'yyyyMMdd_HHmmss') + '.zip')

$archivos = @(
    'migracion_turnero.sql',
    'turnero_funciones.php',
    'api_servidor.php',
    'config_balmanz.php',
    'sistema\turnero_pantalla.php',
    'sistema\turnero_operador.php',
    'sistema\lista_precios_tv.php',
    'sistema\tvs_admin.php',
    'sistema\config.php',
    'sistema\includes.php',
    'sistema\clases\usuario.php',
    'balmanz\caja.php',
    'balmanz\caja.js',
    'balmanz\caja.css',
    'balmanz\api_caja.php',
    'deploy\LEEME_TURNERO.txt'
)

if (Test-Path $outDir) { Remove-Item $outDir -Recurse -Force }
New-Item -ItemType Directory -Path $outDir | Out-Null

foreach ($rel in $archivos) {
    if ($rel -like 'balmanz\*') {
        $src = Join-Path $balmanzRoot ($rel.Substring(8))
    } else {
        $src = Join-Path $root $rel
    }
    if (-not (Test-Path $src)) {
        Write-Warning "No encontrado: $rel"
        continue
    }
    $dest = Join-Path $outDir $rel
    $destParent = Split-Path $dest -Parent
    if (-not (Test-Path $destParent)) {
        New-Item -ItemType Directory -Path $destParent -Force | Out-Null
    }
    Copy-Item $src $dest -Force
}

if (Test-Path $zipPath) { Remove-Item $zipPath -Force }
Compress-Archive -Path (Join-Path $outDir '*') -DestinationPath $zipPath -Force

Write-Host ""
Write-Host "Paquete listo:" -ForegroundColor Green
Write-Host "  Carpeta: $outDir"
Write-Host "  ZIP:     $zipPath"
Write-Host ""
Write-Host "Copiá el ZIP a la otra PC, descomprimí sobre la raíz del proyecto (ej. C:\xampp\htdocs\frigo5demayo\)"
Write-Host "y seguí deploy\LEEME_TURNERO.txt"
