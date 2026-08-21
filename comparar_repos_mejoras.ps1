param(
    [Parameter(Mandatory = $true)]
    [string]$SourcePath,

    [Parameter(Mandatory = $true)]
    [string]$TargetPath,

    [string]$OutputPath = ''
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

function Resolve-NormalizedPath {
    param([string]$Path)

    if (-not (Test-Path -LiteralPath $Path)) {
        throw "No existe la ruta: $Path"
    }

    return (Resolve-Path -LiteralPath $Path).Path
}

function Get-RelativeFileMap {
    param([string]$BasePath)

    $map = @{}
    $files = Get-ChildItem -LiteralPath $BasePath -Recurse -File |
        Where-Object {
            $_.FullName -notmatch '\\.git(\\|$)' -and
            $_.FullName -notmatch '\\node_modules(\\|$)' -and
            $_.FullName -notmatch '\\vendor(\\|$)' -and
            $_.FullName -notmatch '\\backups?(\\|$)' -and
            $_.FullName -notmatch '\\tmp(\\|$)'
        }

    foreach ($file in $files) {
        $relative = $file.FullName.Substring($BasePath.Length).TrimStart('\\') -replace '\\', '/'
        $hash = (Get-FileHash -LiteralPath $file.FullName -Algorithm SHA256).Hash
        $map[$relative] = [pscustomobject]@{
            RelativePath = $relative
            FullPath     = $file.FullName
            Hash         = $hash
            Length       = $file.Length
        }
    }

    return $map
}

function Test-MigrationCandidate {
    param([string]$RelativePath)

    $name = $RelativePath.ToLowerInvariant()
    return (
        $name -match 'migracion' -or
        $name -match 'migration' -or
        $name -match 'deploy' -or
        $name -match 'config' -or
        $name -match 'checkout' -or
        $name -match 'carrito' -or
        $name -match 'cajero' -or
        $name -match 'afip' -or
        $name -match 'arca' -or
        $name -match 'mercadopago' -or
        $name -match 'comprobante' -or
        $name -match 'ctacte' -or
        $name -match 'proveedor' -or
        $name -match 'conductor' -or
        $name -match 'chofer' -or
        $name -match 'vehiculo' -or
        $name -match 'stock' -or
        $name -match 'sidebar' -or
        $name -match 'balmanz'
    )
}

function Get-MigrationBucket {
    param([string]$RelativePath)

    $name = $RelativePath.ToLowerInvariant()

    if ($name -match 'afip|arca|mercadopago|comprobante') { return 'AFIP_MP_COMPROBANTES' }
    if ($name -match 'ctacte|proveedor') { return 'CTACTE_PROVEEDORES' }
    if ($name -match 'conductor|chofer|vehiculo|reparto') { return 'REPARTO_CHOFERES' }
    if ($name -match 'stock|lote|mercaderia') { return 'STOCK_MERCADERIA' }
    if ($name -match 'carrito|cajero|checkout|balmanz') { return 'BALMANZ_CAJA_CARRITO' }
    if ($name -match 'config|conexion|runtime') { return 'INFRA_CONFIG' }
    if ($name -match 'sidebar|menu') { return 'MENU_SIDEBAR' }

    return 'OTROS'
}

$source = Resolve-NormalizedPath -Path $SourcePath
$target = Resolve-NormalizedPath -Path $TargetPath

if ([string]::IsNullOrWhiteSpace($OutputPath)) {
    $timestamp = Get-Date -Format 'yyyyMMdd_HHmmss'
    $OutputPath = Join-Path $source "reporte_portabilidad_${timestamp}.md"
}

$sourceMap = Get-RelativeFileMap -BasePath $source
$targetMap = Get-RelativeFileMap -BasePath $target

$sourceFiles = @($sourceMap.Keys | Sort-Object)
$targetFiles = @($targetMap.Keys | Sort-Object)

$onlyInSource = @($sourceFiles | Where-Object { -not $targetMap.ContainsKey($_) })
$onlyInTarget = @($targetFiles | Where-Object { -not $sourceMap.ContainsKey($_) })
$sharedFiles = @($sourceFiles | Where-Object { $targetMap.ContainsKey($_) })
$differentFiles = @($sharedFiles | Where-Object { $sourceMap[$_].Hash -ne $targetMap[$_].Hash })

$candidateFiles = @(($onlyInSource + $differentFiles) | Sort-Object -Unique | Where-Object { Test-MigrationCandidate -RelativePath $_ })
$candidatesByBucket = $candidateFiles | Group-Object { Get-MigrationBucket -RelativePath $_ } | Sort-Object Name

$lines = New-Object System.Collections.Generic.List[string]
$null = $lines.Add('# Reporte de portabilidad entre clientes')
$null = $lines.Add('')
$null = $lines.Add("- Fecha: $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')")
$null = $lines.Add("- Origen: $source")
$null = $lines.Add("- Destino: $target")
$null = $lines.Add('')
$null = $lines.Add('## Resumen')
$null = $lines.Add('')
$null = $lines.Add("- Archivos solo en origen: $($onlyInSource.Count)")
$null = $lines.Add("- Archivos solo en destino: $($onlyInTarget.Count)")
$null = $lines.Add("- Archivos compartidos con diferencias: $($differentFiles.Count)")
$null = $lines.Add("- Candidatos de migración: $($candidateFiles.Count)")
$null = $lines.Add('')

foreach ($bucket in $candidatesByBucket) {
    $null = $lines.Add("## Bloque $($bucket.Name)")
    $null = $lines.Add('')
    foreach ($item in ($bucket.Group | Sort-Object)) {
        $originState = if ($sourceMap.ContainsKey($item)) { 'si' } else { 'no' }
        $targetState = if ($targetMap.ContainsKey($item)) { 'si' } else { 'no' }
        $status = if ($sourceMap.ContainsKey($item) -and $targetMap.ContainsKey($item)) { 'distinto' } else { 'solo_origen' }
        $null = $lines.Add("- $item | origen=$originState | destino=$targetState | estado=$status")
    }
    $null = $lines.Add('')
}

$null = $lines.Add('## Solo en origen')
$null = $lines.Add('')
foreach ($item in $onlyInSource) {
    $null = $lines.Add("- $item")
}
$null = $lines.Add('')

$null = $lines.Add('## Diferentes entre origen y destino')
$null = $lines.Add('')
foreach ($item in $differentFiles) {
    $null = $lines.Add("- $item")
}
$null = $lines.Add('')

$null = $lines.Add('## Solo en destino')
$null = $lines.Add('')
foreach ($item in $onlyInTarget) {
    $null = $lines.Add("- $item")
}
$null = $lines.Add('')

[System.IO.File]::WriteAllLines($OutputPath, $lines, [System.Text.UTF8Encoding]::new($false))
Write-Host "Reporte generado: $OutputPath"