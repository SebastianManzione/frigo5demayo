[CmdletBinding()]
param(
    [string]$BaseUrl = "http://localhost/balmanz",
    [string]$CajaPath = "caja.php",
    [string]$DisplayPath = "display_cliente.php",
    [switch]$CerrarChrome,
    [switch]$SoloDaemons,
    [int]$DelayMs = 1200,
    [int]$CajaPantallaIndex = 0,
    [int]$DisplayPantallaIndex = 1
)

$ErrorActionPreference = 'Stop'

function Get-BalanzaAppPathConfig {
    param([object]$Config)

    if ($null -eq $Config) {
        return 'caja.php'
    }

    try {
        $modo = [string]$Config.modo_venta_predeterminado
        $modo = $modo.Trim().ToLowerInvariant()
        if ($modo -in @('preparacion_pedidos', 'preparacion', 'cocina')) {
            return 'cocina.php'
        }
    } catch {
    }

    return 'caja.php'
}

function Get-BalanzaConfig {
    param([string]$ScriptDir)

    $configPath = Join-Path $ScriptDir "config_servidor.local.json"
    if (-not (Test-Path $configPath)) {
        return $null
    }

    try {
        return Get-Content -Path $configPath -Raw -Encoding UTF8 | ConvertFrom-Json
    } catch {
        Write-Warning "No se pudo leer config_servidor.local.json: $($_.Exception.Message)"
        return $null
    }
}

function Get-BalanzaNumeroConfig {
    param([object]$Config)

    try {
        $numero = [int]$Config.balanza_numero
        if ($numero -ge 1 -and $numero -le 99) {
            return $numero
        }
    } catch {
    }

    return 1
}

function Get-BalanzaPuertoConfig {
    param([object]$Config)

    try {
        $puerto = [string]$Config.balanza_puerto
        if (-not [string]::IsNullOrWhiteSpace($puerto)) {
            return $puerto.Trim().ToUpperInvariant()
        }
    } catch {
    }

    return "COM3"
}

function Get-BalanzaInstanciasConfig {
    param([object]$Config)

    $instancias = @()

    $puertoPrimario = ''
    try { $puertoPrimario = [string]$Config.balanza_puerto } catch {}
    $puertoPrimario = $puertoPrimario.Trim().ToUpperInvariant()
    if ([string]::IsNullOrWhiteSpace($puertoPrimario)) {
        $puertoPrimario = 'COM3'
    }

    $baudPrimario = 115200
    try { $baudPrimario = [int]$Config.balanza_baudrate } catch {}
    if ($baudPrimario -le 0) { $baudPrimario = 115200 }

    $tipoPrimario = ''
    try { $tipoPrimario = [string]$Config.balanza_tipo } catch {}
    $tipoPrimario = $tipoPrimario.Trim().ToLowerInvariant()

    $protocoloPrimario = ''
    try { $protocoloPrimario = [string]$Config.balanza_protocolo } catch {}
    $protocoloPrimario = $protocoloPrimario.Trim().ToUpperInvariant()

    $esSystelPrimaria = ($tipoPrimario -in @('systel_chroma', 'systel_nexa') -or $protocoloPrimario -in @('SYSTEL_CHROMA', 'SYSTEL_NEXA'))
    if ($esSystelPrimaria -and $baudPrimario -le 0) {
        $baudPrimario = 9600
    }
    if ($esSystelPrimaria -and $baudPrimario -eq 115200) {
        $baudPrimario = 9600
    }

    $protocoloSystelPrimario = 'SYSTEL_CHROMA'
    if ($tipoPrimario -eq 'systel_nexa' -or $protocoloPrimario -eq 'SYSTEL_NEXA') {
        $protocoloSystelPrimario = 'SYSTEL_NEXA'
    }

    $b2Habilitada = $true
    try {
        if ($Config.PSObject.Properties.Name -contains 'balanza_2_habilitada') {
            $vB2 = [string]$Config.balanza_2_habilitada
            $b2Habilitada = $vB2 -in @('1', 'true', 'on', 'si', 'yes', 'True', 'TRUE')
        }
    } catch {}

    # Terminal única: usar balanza_numero de config (ej. 3).
    # Dual B1+B2: la primaria sigue siendo #1 y la secundaria #2.
    $numeroPrimario = if ($b2Habilitada) { 1 } else { Get-BalanzaNumeroConfig -Config $Config }

    $instancias += [pscustomobject]@{
        Numero = $numeroPrimario
        Puerto = $puertoPrimario
        Baudrate = $baudPrimario
        DataBits = 8
        Parity = 'none'
        StopBits = '1'
        PesoDivisor = $(if ($protocoloSystelPrimario -eq 'SYSTEL_NEXA') { '10' } elseif ($esSystelPrimaria) { '1000' } else { '1000' })
        Protocol = $(if ($esSystelPrimaria) { $protocoloSystelPrimario } else { $protocoloPrimario })
        PreferPython = $esSystelPrimaria
        ForzarPSDaemon = $esSystelPrimaria
        Nombre = ('B' + [string]$numeroPrimario)
    }

    if (-not $b2Habilitada) {
        return $instancias
    }

    $puertoSecundario = ''
    try { $puertoSecundario = [string]$Config.balanza_puerto_secundario } catch {}
    $puertoSecundario = $puertoSecundario.Trim().ToUpperInvariant()
    if (-not [string]::IsNullOrWhiteSpace($puertoSecundario) -and $puertoSecundario -ne $puertoPrimario) {
        $baudSecundario = 9600
        try {
            if ($Config.PSObject.Properties.Name -contains 'balanza_baudrate_secundario') {
                $baudSecundario = [int]$Config.balanza_baudrate_secundario
            }
        } catch {}
        if ($baudSecundario -le 0) { $baudSecundario = 9600 }

        $dataBitsSecundario = 8
        try {
            if ($Config.PSObject.Properties.Name -contains 'balanza_data_bits_b2') {
                $dataBitsSecundario = [int]$Config.balanza_data_bits_b2
            } elseif ($Config.PSObject.Properties.Name -contains 'balanza_data_bits') {
                $dataBitsSecundario = [int]$Config.balanza_data_bits
            }
        } catch {}
        if ($dataBitsSecundario -ne 7 -and $dataBitsSecundario -ne 8) { $dataBitsSecundario = 8 }

        $paritySecundario = 'none'
        try {
            if ($Config.PSObject.Properties.Name -contains 'balanza_parity_b2') {
                $paritySecundario = [string]$Config.balanza_parity_b2
            } elseif ($Config.PSObject.Properties.Name -contains 'balanza_parity') {
                $paritySecundario = [string]$Config.balanza_parity
            }
        } catch {}
        if ([string]::IsNullOrWhiteSpace($paritySecundario)) { $paritySecundario = 'none' }

        $stopBitsSecundario = '1'
        try {
            if ($Config.PSObject.Properties.Name -contains 'balanza_stop_bits_b2') {
                $stopBitsSecundario = [string]$Config.balanza_stop_bits_b2
            } elseif ($Config.PSObject.Properties.Name -contains 'balanza_stop_bits') {
                $stopBitsSecundario = [string]$Config.balanza_stop_bits
            }
        } catch {}
        if ([string]::IsNullOrWhiteSpace($stopBitsSecundario)) { $stopBitsSecundario = '1' }

        $protocoloSecundario = ''
        try {
            if ($Config.PSObject.Properties.Name -contains 'balanza_protocolo_b2') {
                $protocoloSecundario = [string]$Config.balanza_protocolo_b2
            } elseif ($Config.PSObject.Properties.Name -contains 'balanza_protocolo') {
                $protocoloSecundario = [string]$Config.balanza_protocolo
            }
        } catch {}
        $protocoloSecundario = $protocoloSecundario.Trim().ToUpperInvariant()

        $pesoDivisorSecundario = ''
        try {
            if ($Config.PSObject.Properties.Name -contains 'balanza_peso_divisor_b2') {
                $pesoDivisorSecundario = [string]$Config.balanza_peso_divisor_b2
            } elseif ($Config.PSObject.Properties.Name -contains 'balanza_peso_divisor_secundario') {
                $pesoDivisorSecundario = [string]$Config.balanza_peso_divisor_secundario
            }
        } catch {}
        if ([string]::IsNullOrWhiteSpace($pesoDivisorSecundario)) {
            if ($protocoloSecundario -eq 'SYSTEL_CHROMA') {
                $pesoDivisorSecundario = '1000'
            } elseif ($protocoloSecundario -eq 'SYSTEL_NEXA') {
                $pesoDivisorSecundario = '10'
            } else {
                $pesoDivisorSecundario = '10'
            }
        }

        $instancias += [pscustomobject]@{
            Numero = 2
            Puerto = $puertoSecundario
            Baudrate = $baudSecundario
            DataBits = $dataBitsSecundario
            Parity = $paritySecundario.Trim().ToLowerInvariant()
            StopBits = $stopBitsSecundario.Trim()
            PesoDivisor = $pesoDivisorSecundario.Trim()
            Protocol = $protocoloSecundario
            PreferPython = $true
            ForzarPSDaemon = $true
            Nombre = 'B2'
        }
    }

    return $instancias
}

function Stop-BalanzaDaemonProcesses {
    $processNames = @(
        'balanza_daemon.exe',
        'balanza_daemon_v2.exe',
        'balanza_daemon_v3.exe',
        'balanza_daemon_b2.exe'
    )

    foreach ($processName in $processNames) {
        Get-CimInstance Win32_Process -Filter "Name='$processName'" -ErrorAction SilentlyContinue |
            ForEach-Object {
                Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue
            }
    }

    Get-CimInstance Win32_Process -Filter "Name='python.exe'" -ErrorAction SilentlyContinue |
        Where-Object { $_.CommandLine -like '*balanza_daemon.py*' } |
        ForEach-Object {
            Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue
        }
}

function Get-RealPythonExecutable {
    $pythonCmd = Get-Command python -ErrorAction SilentlyContinue
    if ($pythonCmd -and $pythonCmd.Source -and ($pythonCmd.Source -notmatch 'WindowsApps\\python(?:3)?\.exe$')) {
        return $pythonCmd.Source
    }

    $pyCmd = Get-Command py -ErrorAction SilentlyContinue
    if ($pyCmd -and $pyCmd.Source) {
        try {
            $resolved = & $pyCmd.Source -3 -c "import sys; print(sys.executable)" 2>$null
            if ($resolved) {
                $resolved = ($resolved | Select-Object -First 1).ToString().Trim()
                if ($resolved -and (Test-Path $resolved)) {
                    return $resolved
                }
            }
        } catch {
        }
    }

    return $null
}

function Stop-BalanzaDaemonProcessesByNumero {
    param([int]$BalanzaNumero)

    if ($BalanzaNumero -lt 1) {
        return
    }

    $targets = Get-CimInstance Win32_Process -ErrorAction SilentlyContinue |
        Where-Object {
            (
                $_.Name -in @('balanza_daemon.exe', 'balanza_daemon_v2.exe', 'balanza_daemon_v3.exe', 'balanza_daemon_b2.exe', 'python.exe')
            ) -and ($_.CommandLine -match ('(^|\s)' + [regex]::Escape([string]$BalanzaNumero) + '(\s|$)'))
        }

    foreach ($proc in $targets) {
        Stop-Process -Id $proc.ProcessId -Force -ErrorAction SilentlyContinue
    }
}

function Start-BalanzaDaemonInstancia {
    param(
        [string]$ScriptDir,
        [pscustomobject]$Instancia,
        [int]$MaxAttempts = 3
    )

    $exeDaemonV3    = Join-Path $ScriptDir "balanza_daemon_v3.exe"
    $exeDaemonV2    = Join-Path $ScriptDir "balanza_daemon_v2.exe"
    $exeDaemon      = Join-Path $ScriptDir "balanza_daemon.exe"
    $exeDaemonB2    = Join-Path $ScriptDir "balanza_daemon_b2.exe"
    $exeDaemonDist  = Join-Path $ScriptDir "dist\balanza_daemon.exe"
    $pyScript       = Join-Path $ScriptDir "balanza_daemon.py"
    $cacheFile      = Join-Path $ScriptDir ("tmp_peso_cache_b{0}.json" -f $Instancia.Numero)
    $logFile        = Join-Path $ScriptDir ("tmp_balanza_daemon_b{0}.log" -f $Instancia.Numero)

    if (Wait-SerialPortReady -PortName $Instancia.Puerto -TimeoutMs 15000) {
        Write-Host "$($Instancia.Nombre): puerto $($Instancia.Puerto) detectado." -ForegroundColor DarkGray
    } else {
        Write-Warning "$($Instancia.Nombre): puerto $($Instancia.Puerto) no apareció dentro de 15s. Igual se intentará iniciar el daemon."
    }

    for ($attempt = 1; $attempt -le $MaxAttempts; $attempt++) {
        if (-not $Instancia.PreferPython) {
            Remove-Item -Path $cacheFile -Force -ErrorAction SilentlyContinue
        }
        if ($attempt -eq 1) {
            Remove-Item -Path $logFile -Force -ErrorAction SilentlyContinue
        }

        $startTimestampMs = [DateTimeOffset]::Now.ToUnixTimeMilliseconds()
        $startedB2WithExe = $false

        if ($Instancia.PreferPython -and -not $Instancia.ForzarPSDaemon -and (Test-Path $exeDaemonB2)) {
            $argsB2 = @(
                $Instancia.Puerto,
                [string]$Instancia.Numero,
                [string]$Instancia.Baudrate,
                [string]$Instancia.DataBits,
                [string]$Instancia.Parity,
                [string]$Instancia.StopBits,
                [string]$Instancia.PesoDivisor
            )
            Start-Process -FilePath $exeDaemonB2 -ArgumentList $argsB2 -WorkingDirectory $ScriptDir -WindowStyle Hidden -ErrorAction Stop
            Write-Host "$($Instancia.Nombre): daemon iniciado (EXE B2, intento $attempt/$MaxAttempts)" -ForegroundColor Cyan
            $startedB2WithExe = $true
        } elseif ($Instancia.PreferPython -and (Test-Path (Join-Path $ScriptDir 'balanza_daemon_b2.ps1'))) {
            $psDaemon = Join-Path $ScriptDir 'balanza_daemon_b2.ps1'
            $psArgs = @(
                '-NoProfile',
                '-ExecutionPolicy', 'Bypass',
                '-File', $psDaemon,
                '-Puerto', [string]$Instancia.Puerto,
                '-Numero', [string]$Instancia.Numero,
                '-Baudrate', [string]$Instancia.Baudrate,
                '-DataBits', [string]$Instancia.DataBits,
                '-Parity', [string]$Instancia.Parity,
                '-StopBits', [string]$Instancia.StopBits,
                '-Protocol', [string]$Instancia.Protocol,
                '-PesoDivisor', [string]$Instancia.PesoDivisor
            )
            Start-Process -FilePath 'powershell.exe' -ArgumentList $psArgs -WorkingDirectory $ScriptDir -WindowStyle Hidden -ErrorAction Stop
            Write-Host "$($Instancia.Nombre): daemon iniciado (PowerShell nativo, intento $attempt/$MaxAttempts)" -ForegroundColor Yellow
        } elseif (-not $Instancia.PreferPython -and (Test-Path $exeDaemonV3)) {
            Start-Process -FilePath $exeDaemonV3 -ArgumentList @($Instancia.Puerto, $Instancia.Numero) -WorkingDirectory $ScriptDir -WindowStyle Hidden -ErrorAction Stop
            Write-Host "$($Instancia.Nombre): daemon iniciado (EXE v3, intento $attempt/$MaxAttempts)" -ForegroundColor Cyan
        } elseif (-not $Instancia.PreferPython -and (Test-Path $exeDaemonV2)) {
            Start-Process -FilePath $exeDaemonV2 -ArgumentList @($Instancia.Puerto, $Instancia.Numero) -WorkingDirectory $ScriptDir -WindowStyle Hidden -ErrorAction Stop
            Write-Host "$($Instancia.Nombre): daemon iniciado (EXE v2, intento $attempt/$MaxAttempts)" -ForegroundColor Cyan
        } elseif (-not $Instancia.PreferPython -and (Test-Path $exeDaemon)) {
            Start-Process -FilePath $exeDaemon -ArgumentList @($Instancia.Puerto, $Instancia.Numero) -WorkingDirectory $ScriptDir -WindowStyle Hidden -ErrorAction Stop
            Write-Host "$($Instancia.Nombre): daemon iniciado (EXE local, intento $attempt/$MaxAttempts)" -ForegroundColor Cyan
        } elseif (-not $Instancia.PreferPython -and (Test-Path $exeDaemonDist)) {
            Start-Process -FilePath $exeDaemonDist -ArgumentList @($Instancia.Puerto, $Instancia.Numero) -WorkingDirectory $ScriptDir -WindowStyle Hidden -ErrorAction Stop
            Write-Host "$($Instancia.Nombre): daemon iniciado (EXE dist, intento $attempt/$MaxAttempts)" -ForegroundColor Cyan
        } elseif (Test-Path $pyScript) {
            $pythonExe = Get-RealPythonExecutable
            if (-not $pythonExe) {
                Write-Warning "$($Instancia.Nombre): no se encontró Python para fallback"
                return $false
            }
            $stdoutLog = Join-Path $ScriptDir ("tmp_balanza_python_b{0}.stdout.log" -f $Instancia.Numero)
            $stderrLog = Join-Path $ScriptDir ("tmp_balanza_python_b{0}.stderr.log" -f $Instancia.Numero)
            Remove-Item -Path $stdoutLog, $stderrLog -Force -ErrorAction SilentlyContinue
            $pythonArgs = @(
                $pyScript,
                $Instancia.Puerto,
                [string]$Instancia.Numero,
                [string]$Instancia.Baudrate,
                [string]$Instancia.DataBits,
                [string]$Instancia.Parity,
                [string]$Instancia.StopBits,
                [string]$Instancia.PesoDivisor
            )
            Start-Process -FilePath $pythonExe -ArgumentList $pythonArgs -WorkingDirectory $ScriptDir -WindowStyle Hidden -RedirectStandardOutput $stdoutLog -RedirectStandardError $stderrLog -ErrorAction Stop
            Write-Host "$($Instancia.Nombre): daemon iniciado (Python, intento $attempt/$MaxAttempts)" -ForegroundColor Yellow
        } else {
            Write-Warning "$($Instancia.Nombre): no se encontró balanza_daemon.exe ni balanza_daemon.py"
            return $false
        }

        $waitMs = if ($Instancia.PreferPython) { 15000 } else { 9000 }
        $acceptRecentMs = if ($Instancia.PreferPython) { 25000 } else { 0 }
        $freshCache = Wait-BalanzaFreshCache -CacheFile $cacheFile -MinTimestampMs $startTimestampMs -TimeoutMs $waitMs -AcceptExistingRecentMs $acceptRecentMs
        if ($null -ne $freshCache) {
            $peso = 0
            try { $peso = [double]$freshCache.payload.peso_neto_kg } catch {}
            Write-Host "  -> $($Instancia.Nombre) lectura fresca OK (${peso}kg)" -ForegroundColor Green
            return $true
        }

        if ($Instancia.PreferPython -and $startedB2WithExe -and (Test-Path (Join-Path $ScriptDir 'balanza_daemon_b2.ps1'))) {
            Write-Warning "  -> $($Instancia.Nombre) EXE B2 sin lectura fresca. Fallback automático a PowerShell nativo."
            Stop-BalanzaDaemonProcessesByNumero -BalanzaNumero $Instancia.Numero
            Start-Sleep -Milliseconds 700

            $psDaemon = Join-Path $ScriptDir 'balanza_daemon_b2.ps1'
            $psArgs = @(
                '-NoProfile',
                '-ExecutionPolicy', 'Bypass',
                '-File', $psDaemon,
                '-Puerto', [string]$Instancia.Puerto,
                '-Numero', [string]$Instancia.Numero,
                '-Baudrate', [string]$Instancia.Baudrate,
                '-DataBits', [string]$Instancia.DataBits,
                '-Parity', [string]$Instancia.Parity,
                '-StopBits', [string]$Instancia.StopBits,
                '-Protocol', [string]$Instancia.Protocol,
                '-PesoDivisor', [string]$Instancia.PesoDivisor
            )
            Start-Process -FilePath 'powershell.exe' -ArgumentList $psArgs -WorkingDirectory $ScriptDir -WindowStyle Hidden -ErrorAction Stop

            $fallbackStartMs = [DateTimeOffset]::Now.ToUnixTimeMilliseconds()
            $freshCacheFallback = Wait-BalanzaFreshCache -CacheFile $cacheFile -MinTimestampMs $fallbackStartMs -TimeoutMs 12000 -AcceptExistingRecentMs 25000
            if ($null -ne $freshCacheFallback) {
                $pesoFb = 0
                try { $pesoFb = [double]$freshCacheFallback.payload.peso_neto_kg } catch {}
                Write-Host "  -> $($Instancia.Nombre) lectura OK tras fallback PS (${pesoFb}kg)" -ForegroundColor Green
                return $true
            }
        }

        if ($Instancia.PreferPython) {
            $daemonAlive = Get-CimInstance Win32_Process -ErrorAction SilentlyContinue |
                Where-Object {
                    (
                        $_.Name -eq 'balanza_daemon_b2.exe' -or
                        (
                            ($_.Name -eq 'powershell.exe' -or $_.Name -eq 'pwsh.exe') -and
                            $_.CommandLine -like '*balanza_daemon_b2.ps1*'
                        )
                    ) -and
                    $_.CommandLine -match ('(^|\s)' + [regex]::Escape([string]$Instancia.Numero) + '(\s|$)')
                } |
                Select-Object -First 1

            if ($daemonAlive) {
                $daemonTipo = if ($daemonAlive.Name -eq 'balanza_daemon_b2.exe') { 'EXE' } else { 'PowerShell' }
                Write-Warning "  -> $($Instancia.Nombre) aún sin lectura fresca, pero el daemon $daemonTipo quedó vivo (PID=$($daemonAlive.ProcessId)). Revisa tmp_balanza_daemon_b$($Instancia.Numero).log para el error del puerto/protocolo."
                return $true
            }
        }

        Write-Warning "  -> $($Instancia.Nombre) no generó lectura fresca en el intento $attempt/$MaxAttempts. Se reiniciará."
        Stop-BalanzaDaemonProcessesByNumero -BalanzaNumero $Instancia.Numero
        Start-Sleep -Milliseconds 1200
    }

    Write-Warning "  -> $($Instancia.Nombre) no obtuvo lectura fresca tras $MaxAttempts intentos."
    return $false
}

function Wait-SerialPortReady {
    param(
        [Parameter(Mandatory = $true)][string]$PortName,
        [int]$TimeoutMs = 15000
    )

    $deadline = (Get-Date).AddMilliseconds($TimeoutMs)
    do {
        $ports = [System.IO.Ports.SerialPort]::GetPortNames()
        if ($ports -contains $PortName) {
            return $true
        }

        Start-Sleep -Milliseconds 500
    } while ((Get-Date) -lt $deadline)

    return $false
}

function Wait-BalanzaFreshCache {
    param(
        [Parameter(Mandatory = $true)][string]$CacheFile,
        [Parameter(Mandatory = $true)][long]$MinTimestampMs,
        [int]$TimeoutMs = 8000,
        [int]$AcceptExistingRecentMs = 0
    )

    $deadline = (Get-Date).AddMilliseconds($TimeoutMs)
    do {
        if (Test-Path $CacheFile) {
            try {
                $raw = Get-Content -Path $CacheFile -Raw -Encoding UTF8
                if (-not [string]::IsNullOrWhiteSpace($raw)) {
                    $parsed = $raw | ConvertFrom-Json
                    $timestampMs = [long]$parsed.timestamp_ms
                    $nowMs = [DateTimeOffset]::Now.ToUnixTimeMilliseconds()
                    $isRecentExisting = ($AcceptExistingRecentMs -gt 0) -and (($nowMs - $timestampMs) -le $AcceptExistingRecentMs)
                    if ($timestampMs -ge $MinTimestampMs -or $isRecentExisting) {
                        return $parsed
                    }
                }
            } catch {
            }
        }

        Start-Sleep -Milliseconds 150
    } while ((Get-Date) -lt $deadline)

    return $null
}

function Get-ChromeExecutable {
    $candidates = @(
        "$Env:ProgramFiles\Google\Chrome\Application\chrome.exe",
        "$Env:ProgramFiles(x86)\Google\Chrome\Application\chrome.exe",
        "$Env:LocalAppData\Google\Chrome\Application\chrome.exe"
    )

    foreach ($candidate in $candidates) {
        if ($candidate -and (Test-Path $candidate)) {
            return $candidate
        }
    }

    $command = Get-Command chrome.exe -ErrorAction SilentlyContinue
    if ($command -and $command.Source) {
        return $command.Source
    }

    throw "No se encontró Google Chrome. Instalalo o ajustá la ruta del ejecutable."
}

function Join-Url {
    param(
        [Parameter(Mandatory = $true)][string]$Root,
        [Parameter(Mandatory = $true)][string]$Leaf
    )

    return ($Root.TrimEnd('/') + '/' + $Leaf.TrimStart('/'))
}

function Get-ScreenByIndex {
    param(
        [Parameter(Mandatory = $true)]$Screens,
        [Parameter(Mandatory = $true)][int]$Index,
        [Parameter(Mandatory = $true)][string]$Role
    )

    if ($Index -lt 0 -or $Index -ge $Screens.Count) {
        throw "Índice de pantalla inválido para ${Role}: ${Index}. Pantallas detectadas: $($Screens.Count)."
    }

    return $Screens[$Index]
}

function Start-ChromeOnScreen {
    param(
        [Parameter(Mandatory = $true)][string]$ChromeExe,
        [Parameter(Mandatory = $true)]$Screen,
        [Parameter(Mandatory = $true)][string]$Url,
        [Parameter(Mandatory = $true)][string]$UserDataDir
    )

    $bounds = $Screen.Bounds
    $x = $bounds.X
    $y = $bounds.Y
    $w = $bounds.Width
    $h = $bounds.Height

    if (-not (Test-Path $UserDataDir)) {
        New-Item -ItemType Directory -Path $UserDataDir -Force | Out-Null
    }

    $chromeArgs = @(
        "--new-window",
        "--kiosk",
        "--kiosk-printing",
        "--app=$Url",
        "--window-position=$x,$y",
        "--window-size=$w,$h",
        "--user-data-dir=$UserDataDir",
        "--no-first-run",
        "--disable-session-crashed-bubble",
        "--disable-features=Translate",
        "--disable-print-preview",
        "--autoplay-policy=no-user-gesture-required"
    )

    Write-Host "Abriendo en $($Screen.DeviceName) -> X:$x Y:$y W:$w H:$h" -ForegroundColor Gray
    return Start-Process -FilePath $ChromeExe -ArgumentList ($chromeArgs -join " ") -PassThru
}

# WORKER DESACTIVADO - no se necesita en la PC con balanza física

# ─── Daemon de lectura de balanza (EXE preferido, Python fallback) ───────────
function Start-BalanzaDaemon {
    param([string]$ScriptDir)

    $config = Get-BalanzaConfig -ScriptDir $ScriptDir
    $instancias = Get-BalanzaInstanciasConfig -Config $config
    Stop-BalanzaDaemonProcesses
    Start-Sleep -Milliseconds 500

    foreach ($instancia in $instancias) {
        $ok = Start-BalanzaDaemonInstancia -ScriptDir $ScriptDir -Instancia $instancia -MaxAttempts 3
        if (-not $ok) {
            Write-Warning "$($instancia.Nombre): quedó sin lectura fresca."
        }
    }
}

if ($SoloDaemons) {
    Write-Host 'Modo solo daemons: no se abriran Chrome ni pantallas de kiosco.' -ForegroundColor Yellow
    Start-BalanzaDaemon -ScriptDir $PSScriptRoot
    Write-Host 'Daemons de balanza iniciados.' -ForegroundColor Green
    exit 0
}

Add-Type -AssemblyName System.Windows.Forms

$screens = [System.Windows.Forms.Screen]::AllScreens
if (-not $screens -or $screens.Count -lt 1) {
    throw "No se detectaron pantallas disponibles."
}

if ($CajaPantallaIndex -lt 0) {
    $CajaPantallaIndex = 0
}

if ($DisplayPantallaIndex -lt 0) {
    $DisplayPantallaIndex = 1
}

$safeCajaIndex = $CajaPantallaIndex
$safeDisplayIndex = $DisplayPantallaIndex

$cajaScreen = Get-ScreenByIndex -Screens $screens -Index $safeCajaIndex -Role "caja"

if ($screens.Count -lt 2) {
    Write-Warning "Solo hay una pantalla detectada. display_cliente se abrirá en la misma pantalla de caja."
    $safeDisplayIndex = $safeCajaIndex
    $displayScreen = $cajaScreen
} else {
    $displayScreen = Get-ScreenByIndex -Screens $screens -Index $safeDisplayIndex -Role "display"
}

if ($safeDisplayIndex -eq $safeCajaIndex) {
    Write-Warning "Caja y display quedaron con el mismo índice de pantalla. Revisá -CajaPantallaIndex y -DisplayPantallaIndex."
}

$chromeExe = Get-ChromeExecutable
$kioscoConfig = Get-BalanzaConfig -ScriptDir $PSScriptRoot
if ($CajaPath -eq 'caja.php') {
    $CajaPath = Get-BalanzaAppPathConfig -Config $kioscoConfig
}
$esModoPreparacion = ($CajaPath -eq 'cocina.php')
$cajaUrl = Join-Url -Root $BaseUrl -Leaf $CajaPath
$displayUrl = Join-Url -Root $BaseUrl -Leaf $DisplayPath

if ($CerrarChrome) {
    Get-Process chrome -ErrorAction SilentlyContinue | Stop-Process -Force
    Start-Sleep -Milliseconds 700
}

# Iniciar daemon Python de balanza antes que Chrome
Start-BalanzaDaemon -ScriptDir $PSScriptRoot

$profileRoot = Join-Path $env:ProgramData "balmanz\chrome-profiles"
$cajaProfileDir = Join-Path $profileRoot "caja"
$displayProfileDir = Join-Path $profileRoot "display"

$cajaProcess = Start-ChromeOnScreen -ChromeExe $chromeExe -Screen $cajaScreen -Url $cajaUrl -UserDataDir $cajaProfileDir
Start-Sleep -Milliseconds $DelayMs

if ($esModoPreparacion) {
    Write-Host "Balmanz kiosco iniciado (modo preparacion de pedidos)." -ForegroundColor Green
    Write-Host "Cocina: $cajaUrl" -ForegroundColor Gray
    Write-Host "Cocina en pantalla indice $safeCajaIndex ($($cajaScreen.DeviceName))" -ForegroundColor Gray
    Write-Host "PID cocina: $($cajaProcess.Id)" -ForegroundColor Gray
    Write-Host "Display cliente omitido en modo preparacion." -ForegroundColor Yellow
    exit 0
}

$displayProcess = Start-ChromeOnScreen -ChromeExe $chromeExe -Screen $displayScreen -Url $displayUrl -UserDataDir $displayProfileDir

Write-Host "Balmanz kiosco iniciado." -ForegroundColor Green
Write-Host "Caja: $cajaUrl" -ForegroundColor Gray
Write-Host "Display: $displayUrl" -ForegroundColor Gray
Write-Host "Caja en pantalla indice $safeCajaIndex ($($cajaScreen.DeviceName))" -ForegroundColor Gray
Write-Host "Display en pantalla indice $safeDisplayIndex ($($displayScreen.DeviceName))" -ForegroundColor Gray
Write-Host "PID caja: $($cajaProcess.Id) | PID display: $($displayProcess.Id)" -ForegroundColor Gray
Write-Host "Para cerrar rapido: Alt+F4 en cada ventana o ejecutar con -CerrarChrome en el proximo inicio." -ForegroundColor Yellow
