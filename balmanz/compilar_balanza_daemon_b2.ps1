[CmdletBinding()]
param()

$ErrorActionPreference = 'Stop'
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
Push-Location $scriptDir

try {
    $python = $null
    $pythonCmd = Get-Command python -ErrorAction SilentlyContinue
    if ($pythonCmd -and $pythonCmd.Source -and ($pythonCmd.Source -notmatch 'WindowsApps\\python(?:3)?\.exe$')) {
        $python = $pythonCmd.Source
    } else {
        $pyCmd = Get-Command py -ErrorAction SilentlyContinue
        if ($pyCmd -and $pyCmd.Source) {
            $resolved = & $pyCmd.Source -3 -c "import sys; print(sys.executable)" 2>$null
            if ($resolved) {
                $candidate = ($resolved | Select-Object -First 1).ToString().Trim()
                if ($candidate -and (Test-Path $candidate)) {
                    $python = $candidate
                }
            }
        }
    }

    if (-not $python) {
        throw 'No se encontro Python real (evitando alias de Microsoft Store).'
    }

    & $python -m pip show pyinstaller *> $null
    if ($LASTEXITCODE -ne 0) {
        Write-Host 'Instalando PyInstaller...' -ForegroundColor Yellow
        & $python -m pip install --upgrade pyinstaller
    }

    $entry = Join-Path $scriptDir 'balanza_daemon.py'
    if (-not (Test-Path $entry)) {
        throw "No existe $entry"
    }

    $distDir = Join-Path $scriptDir 'dist_b2'
    $workDir = Join-Path $scriptDir 'build_b2'
    $spec = Join-Path $scriptDir 'balanza_daemon_b2.spec'
    Remove-Item -Path $distDir,$workDir,$spec -Recurse -Force -ErrorAction SilentlyContinue

    Write-Host 'Compilando balanza_daemon_b2.exe...' -ForegroundColor Cyan
    & $python -m PyInstaller --noconfirm --onefile --name balanza_daemon_b2 --distpath $distDir --workpath $workDir --hidden-import serial.tools.list_ports $entry

    $exeOut = Join-Path $distDir 'balanza_daemon_b2.exe'
    if (-not (Test-Path $exeOut)) {
        throw 'No se genero balanza_daemon_b2.exe'
    }

    Copy-Item -Path $exeOut -Destination (Join-Path $scriptDir 'balanza_daemon_b2.exe') -Force
    $item = Get-Item (Join-Path $scriptDir 'balanza_daemon_b2.exe')
    Write-Host ("OK EXE: {0} | {1} bytes | {2}" -f $item.FullName, $item.Length, $item.LastWriteTime) -ForegroundColor Green
}
finally {
    Pop-Location
}
