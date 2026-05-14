# ============================================================
# RESTAURAR BACKUP SQL SERVER (.bak)
# Ejecutar como ADMINISTRADOR en PowerShell
# ============================================================

# ===== CONFIGURAR ACÁ =====
$archivoBak   = "C:\bk.bak"           # <-- ruta completa al .bak
$nombreBase   = "sistema_viejo"        # <-- nombre que tendrá la base restaurada
$instancia    = "localhost\SQLEXPRESS" # <-- o "localhost" si es instancia default
# ==========================

Write-Host "`n=== DIAGNÓSTICO Y RESTAURACIÓN SQL SERVER ===" -ForegroundColor Cyan

# ---- 1. Verificar que el archivo existe ----
if (-not (Test-Path $archivoBak)) {
    Write-Host "`n❌ Archivo no encontrado: $archivoBak" -ForegroundColor Red
    Write-Host "Rutas comunes donde poner el .bak para que SQL Server lo vea:" -ForegroundColor Yellow
    Write-Host "  C:\bk.bak" -ForegroundColor White
    Write-Host "  C:\Users\Public\bk.bak" -ForegroundColor White
    $dataDir = "C:\Program Files\Microsoft SQL Server"
    if (Test-Path $dataDir) {
        $mssqlDir = Get-ChildItem $dataDir -Directory | Where-Object { $_.Name -like "MSSQL*" } | Select-Object -First 1
        if ($mssqlDir) {
            Write-Host "  $($mssqlDir.FullName)\MSSQL\Backup\bk.bak" -ForegroundColor White
        }
    }
    exit 1
}

Write-Host "`n✔ Archivo encontrado: $archivoBak" -ForegroundColor Green
$fileInfo = Get-Item $archivoBak
Write-Host "  Tamaño: $([math]::Round($fileInfo.Length / 1MB, 2)) MB" -ForegroundColor Gray

# ---- 2. Copiar a carpeta que SQL Server siempre puede leer ----
$sqlBackupDir = $null
$dataRoot = "C:\Program Files\Microsoft SQL Server"
if (Test-Path $dataRoot) {
    $mssqlDir = Get-ChildItem $dataRoot -Directory | Where-Object { $_.Name -like "MSSQL*" } | Select-Object -First 1
    if ($mssqlDir) {
        $sqlBackupDir = Join-Path $mssqlDir.FullName "MSSQL\Backup"
    }
}

if ($sqlBackupDir -and (Test-Path $sqlBackupDir)) {
    $bakCopied = Join-Path $sqlBackupDir "bk_import.bak"
    Copy-Item $archivoBak $bakCopied -Force
    Write-Host "✔ Backup copiado a carpeta segura: $bakCopied" -ForegroundColor Green
    $archivoBakSQL = $bakCopied
} else {
    $archivoBakSQL = $archivoBak
    Write-Host "⚠ No se encontró carpeta Backup de SQL Server, usando ruta original" -ForegroundColor Yellow
}

# ---- 3. Importar módulo SQLPS / sqlcmd ----
$sqlcmd = $null
@(
    "C:\Program Files\Microsoft SQL Server\Client SDK\ODBC\170\Tools\Binn\sqlcmd.exe",
    "C:\Program Files\Microsoft SQL Server\110\Tools\Binn\sqlcmd.exe",
    "C:\Program Files\Microsoft SQL Server\120\Tools\Binn\sqlcmd.exe",
    "C:\Program Files\Microsoft SQL Server\130\Tools\Binn\sqlcmd.exe",
    "C:\Program Files\Microsoft SQL Server\140\Tools\Binn\sqlcmd.exe",
    "C:\Program Files\Microsoft SQL Server\150\Tools\Binn\sqlcmd.exe",
    "C:\Program Files\Microsoft SQL Server\160\Tools\Binn\sqlcmd.exe"
) | ForEach-Object { if (Test-Path $_) { $sqlcmd = $_ } }

if (-not $sqlcmd) {
    $sqlcmd = (Get-Command sqlcmd -ErrorAction SilentlyContinue)?.Source
}

if (-not $sqlcmd) {
    Write-Host "❌ sqlcmd no encontrado. Instalar SQL Server Management Studio incluye sqlcmd." -ForegroundColor Red
    exit 1
}

Write-Host "✔ sqlcmd encontrado: $sqlcmd" -ForegroundColor Green

function EjecutarSQL {
    param([string]$query, [string]$titulo = "")
    if ($titulo) { Write-Host "`n--- $titulo ---" -ForegroundColor Yellow }
    $result = & $sqlcmd -S $instancia -E -Q $query -W -h-1 2>&1
    return $result
}

# ---- 4. Leer encabezado del backup (versión y nombre original) ----
Write-Host "`n[1/4] Leyendo encabezado del backup..." -ForegroundColor Cyan
$headerSQL = "RESTORE HEADERONLY FROM DISK = N'$archivoBakSQL'"
$header = EjecutarSQL $headerSQL "RESTORE HEADERONLY"
Write-Host ($header | Out-String).Trim()

# ---- 5. Leer lista de archivos del backup ----
Write-Host "`n[2/4] Leyendo archivos lógicos del backup..." -ForegroundColor Cyan
$filelistSQL = "RESTORE FILELISTONLY FROM DISK = N'$archivoBakSQL'"
$filelist = EjecutarSQL $filelistSQL "RESTORE FILELISTONLY"
$filelistStr = ($filelist | Out-String).Trim()
Write-Host $filelistStr

# Intentar parsear nombres lógicos de archivos
$logicalNames = @()
$filelist | ForEach-Object {
    if ($_ -match '^\s*(\S+)\s+\S+\s+(D|L)\s+') {
        $logicalNames += [PSCustomObject]@{ Nombre = $Matches[1]; Tipo = if ($Matches[2] -eq 'D') {'DATA'} else {'LOG'} }
    }
}

# ---- 6. Determinar rutas de destino de archivos MDF/LDF ----
$mdfDest = $null
$ldfDest = $null
if (Test-Path $dataRoot) {
    $mssqlDir = Get-ChildItem $dataRoot -Directory | Where-Object { $_.Name -like "MSSQL*" } | Select-Object -First 1
    if ($mssqlDir) {
        $mdfDest = Join-Path $mssqlDir.FullName "MSSQL\DATA\${nombreBase}.mdf"
        $ldfDest = Join-Path $mssqlDir.FullName "MSSQL\DATA\${nombreBase}_log.ldf"
    }
}

if (-not $mdfDest) {
    $mdfDest = "C:\${nombreBase}.mdf"
    $ldfDest = "C:\${nombreBase}_log.ldf"
}

Write-Host "`n✔ Archivos de destino:" -ForegroundColor Green
Write-Host "  MDF (datos): $mdfDest"
Write-Host "  LDF (log):   $ldfDest"

# ---- 7. Ejecutar RESTORE ----
Write-Host "`n[3/4] Ejecutando RESTORE DATABASE..." -ForegroundColor Cyan

# Construir cláusulas MOVE según archivos detectados
$moveClause = ""
if ($logicalNames.Count -ge 2) {
    $dataFile = $logicalNames | Where-Object { $_.Tipo -eq 'DATA' } | Select-Object -First 1
    $logFile  = $logicalNames | Where-Object { $_.Tipo -eq 'LOG'  } | Select-Object -First 1
    if ($dataFile -and $logFile) {
        $moveClause = "MOVE N'$($dataFile.Nombre)' TO N'$mdfDest', MOVE N'$($logFile.Nombre)' TO N'$ldfDest',"
        Write-Host "✔ Archivos lógicos detectados: DATA=$($dataFile.Nombre), LOG=$($logFile.Nombre)" -ForegroundColor Green
    }
}

if (-not $moveClause) {
    # Fallback: usar nombre genérico
    $moveClause = "MOVE N'${nombreBase}' TO N'$mdfDest', MOVE N'${nombreBase}_log' TO N'$ldfDest',"
    Write-Host "⚠ No se pudieron detectar nombres lógicos, usando nombres genéricos" -ForegroundColor Yellow
}

$restoreSQL = @"
RESTORE DATABASE [$nombreBase]
FROM DISK = N'$archivoBakSQL'
WITH $moveClause
    REPLACE,
    STATS = 10
"@

Write-Host "SQL a ejecutar:`n$restoreSQL" -ForegroundColor Gray
$restoreResult = EjecutarSQL $restoreSQL "RESTORE DATABASE"
$restoreOutput = ($restoreResult | Out-String).Trim()
Write-Host $restoreOutput

# ---- 8. Verificar resultado ----
Write-Host "`n[4/4] Verificando..." -ForegroundColor Cyan

if ($restoreOutput -match 'error|Error|ERROR|failed|Failed' -and $restoreOutput -notmatch 'RESTORE DATABASE successfully') {
    Write-Host "`n❌ RESTORE falló. Output:" -ForegroundColor Red
    Write-Host $restoreOutput -ForegroundColor Red

    Write-Host "`n🔍 Diagnóstico:" -ForegroundColor Yellow
    if ($restoreOutput -match '3241|version|version number') {
        Write-Host "  → El backup fue creado con una versión MÁS NUEVA de SQL Server que la instalada." -ForegroundColor Yellow
        Write-Host "  → Soluciones:" -ForegroundColor White
        Write-Host "    1. Instalar SQL Server Express de la misma versión o más nueva" -ForegroundColor White
        Write-Host "    2. Usar SSMS de la PC original para exportar a CSV y evitar restaurar el .bak" -ForegroundColor White
        Write-Host "    3. Pegar el .bak en una instancia nueva usando Azure SQL o SQL Server Developer Edition (gratis)" -ForegroundColor White
    }
    if ($restoreOutput -match 'access|denied|permission|Permiso') {
        Write-Host "  → Problema de permisos. El servicio SQL Server no puede leer el archivo." -ForegroundColor Yellow
        Write-Host "  → Copiar el .bak a C:\Users\Public\ y ejecutar nuevamente" -ForegroundColor White
    }
    if ($restoreOutput -match 'already.*exists|ya existe') {
        Write-Host "  → Ya existe una base '$nombreBase'. Cambiá `$nombreBase en el script o usá REPLACE (ya incluido)." -ForegroundColor Yellow
    }
} else {
    Write-Host "`n✅ RESTORE EXITOSO: base '$nombreBase' disponible en SQL Server" -ForegroundColor Green

    # Mostrar tablas disponibles
    Write-Host "`nTablas en la base restaurada:" -ForegroundColor Cyan
    $tablas = EjecutarSQL "USE [$nombreBase]; SELECT TABLE_SCHEMA + '.' + TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME"
    Write-Host ($tablas | Out-String).Trim() -ForegroundColor White

    Write-Host "`nAhora podés usar: http://localhost/sistemaxpollo/balmanz/extraer_sql_server.php" -ForegroundColor Green
    Write-Host "Cambiá 'base' => '$nombreBase' en ese archivo." -ForegroundColor Yellow
}
