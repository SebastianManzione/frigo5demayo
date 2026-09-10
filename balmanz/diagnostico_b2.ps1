# Diagnostico Exhaustivo de Balanza 2 y Puertos Seriales
[CmdletBinding()]
param(
    [string]$PuertoDefecto = "COM5"
)

$ErrorActionPreference = 'Continue'
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8

Write-Host "=========================================================" -ForegroundColor Cyan
Write-Host "     DIAGNOSTICO EXHAUSTIVO DE BALANZA 2 - BALMANZ       " -ForegroundColor Yellow
Write-Host "=========================================================" -ForegroundColor Cyan
Write-Host ""

# 1. Listar puertos COM detectados en Windows
$ports = [System.IO.Ports.SerialPort]::GetPortNames() | Sort-Object
Write-Host "Puertos COM detectados en este Windows: " -NoNewline -ForegroundColor White
if ($ports -and $ports.Count -gt 0) {
    Write-Host (($ports -join ", ")) -ForegroundColor Green
} else {
    Write-Host "NINGUNO DETECTADO" -ForegroundColor Red
    Write-Host "ADVERTENCIA: No hay puertos COM serie o adaptadores USB-Serie conectados." -ForegroundColor Yellow
}
Write-Host ""

# 2. Verificar archivo de configuracion local
$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
if (-not $scriptDir) { $scriptDir = (Get-Location).Path }
$configPath = Join-Path $scriptDir "config_servidor.local.json"

$cfgPuertoB1 = "COM6"
$cfgPuertoB2 = $PuertoDefecto
$cfgProtocoloB2 = "SYSTEL_NEXA"
$cfgBaudB2 = 9600
$cfgDivisorB2 = 10

if (Test-Path $configPath) {
    try {
        $cfg = Get-Content $configPath -Raw -Encoding UTF8 | ConvertFrom-Json
        $cfgPuertoB1 = if ($cfg.balanza_puerto) { [string]$cfg.balanza_puerto } else { "COM6" }
        $cfgPuertoB2 = if ($cfg.balanza_puerto_secundario) { [string]$cfg.balanza_puerto_secundario } else { $PuertoDefecto }
        $cfgProtocoloB2 = if ($cfg.balanza_protocolo_b2) { [string]$cfg.balanza_protocolo_b2 } else { "SYSTEL_NEXA" }
        $cfgBaudB2 = if ($cfg.balanza_baudrate_secundario) { [int]$cfg.balanza_baudrate_secundario } else { 9600 }
        $cfgDivisorB2 = if ($cfg.balanza_peso_divisor_b2) { [double]$cfg.balanza_peso_divisor_b2 } else { 10 }
        Write-Host "Configuracion actual detectada:" -ForegroundColor Gray
        Write-Host "  - Balanza 1 (Principal) : $cfgPuertoB1 ($($cfg.balanza_baudrate) baud, $($cfg.balanza_protocolo))" -ForegroundColor Gray
        Write-Host "  - Balanza 2 (Secundaria): $cfgPuertoB2 ($cfgBaudB2 baud, $cfgProtocoloB2, Divisor: $cfgDivisorB2)" -ForegroundColor Yellow
    } catch {}
}

Write-Host ""
Write-Host "Verificando si hay daemons en background bloqueando el puerto..." -ForegroundColor White
$daemons = Get-CimInstance Win32_Process -ErrorAction SilentlyContinue |
    Where-Object { $_.Name -in @('balanza_daemon.exe', 'balanza_daemon_b2.exe', 'balanza_daemon_v2.exe', 'balanza_daemon_v3.exe') -or ($_.Name -eq 'powershell.exe' -and $_.CommandLine -like '*balanza_daemon*') }

if ($daemons) {
    Write-Host "Se encontraron procesos daemon activos. Pausando temporalmente para liberar el puerto..." -ForegroundColor Yellow
    foreach ($d in $daemons) {
        try { Stop-Process -Id $d.ProcessId -Force -ErrorAction SilentlyContinue } catch {}
    }
    Start-Sleep -Milliseconds 800
} else {
    Write-Host "Puertos libres para prueba." -ForegroundColor Green
}

$puertosATestear = @($cfgPuertoB2)
foreach ($p in $ports) {
    if (-not ($puertosATestear -contains $p) -and $p -ne $cfgPuertoB1) {
        $puertosATestear += $p
    }
}

function Probar-Balanza([string]$puerto, [int]$baud, [int]$dataBits, [string]$parity, [string]$stopBits, [string]$nombrePrueba, [byte[]]$txBytes, [int]$waitMs = 150) {
    $pEnum = [System.IO.Ports.Parity]::$parity
    $sEnum = [System.IO.Ports.StopBits]::$stopBits

    $sp = $null
    try {
        $sp = New-Object System.IO.Ports.SerialPort $puerto, $baud, $pEnum, $dataBits, $sEnum
        $sp.ReadTimeout = 300
        $sp.WriteTimeout = 300
        $sp.Open()
        try { $sp.DiscardInBuffer() } catch {}
        try { $sp.DiscardOutBuffer() } catch {}

        if ($txBytes -and $txBytes.Length -gt 0) {
            $sp.Write($txBytes, 0, $txBytes.Length)
        }

        Start-Sleep -Milliseconds $waitMs

        $bytesRecibidos = @()
        $deadline = (Get-Date).AddMilliseconds(250)
        do {
            while ($sp.BytesToRead -gt 0) {
                $bytesRecibidos += $sp.ReadByte()
            }
            if ($bytesRecibidos.Count -gt 0) { Start-Sleep -Milliseconds 10 }
        } while ((Get-Date) -lt $deadline -and $bytesRecibidos.Count -lt 64)

        $count = $bytesRecibidos.Count
        if ($count -gt 0) {
            $hex = (($bytesRecibidos | ForEach-Object { "{0:X2}" -f $_ }) -join " ")
            $ascii = (($bytesRecibidos | ForEach-Object { if ($_ -ge 32 -and $_ -le 126) { [char]$_ } else { '.' } }) -join "")
            Write-Host "  [EXITO] $nombrePrueba ($baud $dataBits$($parity.Substring(0,1))$($stopBits.Substring(0,1))):" -ForegroundColor Green
            Write-Host "          Bytes ($count): $hex" -ForegroundColor Cyan
            Write-Host "          ASCII: '$ascii'" -ForegroundColor Yellow
            return @{
                Exito = $true
                Puerto = $puerto
                Baud = $baud
                DataBits = $dataBits
                Parity = $parity
                StopBits = $stopBits
                Hex = $hex
                Ascii = $ascii
                Bytes = $bytesRecibidos
            }
        } else {
            Write-Host "  [Sin respuesta] $nombrePrueba ($baud $dataBits$($parity.Substring(0,1))$($stopBits.Substring(0,1)))" -ForegroundColor DarkGray
        }
    } catch {
        Write-Host "  [Error al abrir $puerto] $($_.Exception.Message)" -ForegroundColor Red
    } finally {
        if ($sp) {
            try { if ($sp.IsOpen) { $sp.Close() } } catch {}
            try { $sp.Dispose() } catch {}
        }
    }
    return @{ Exito = $false }
}

$respuestasExitosas = @()

foreach ($pto in $puertosATestear) {
    Write-Host ""
    Write-Host "=========================================================" -ForegroundColor Magenta
    Write-Host "  INICIANDO ESCANEO EN PUERTO: $pto" -ForegroundColor White
    Write-Host "=========================================================" -ForegroundColor Magenta

    # Prueba 1: SYSTEL NEXA / CROMA (0x05 ENQ a 9600 8N1 y 7E1)
    Write-Host "--- 1. Probando protocolo SYSTEL (ENQ = 0x05) ---" -ForegroundColor White
    $r = Probar-Balanza -puerto $pto -baud 9600 -dataBits 8 -parity "None" -stopBits "One" -nombrePrueba "Systel (0x05) 9600 8N1" -txBytes ([byte[]]@(0x05)) -waitMs 120
    if ($r.Exito) { $respuestasExitosas += $r }
    $r = Probar-Balanza -puerto $pto -baud 9600 -dataBits 7 -parity "Even" -stopBits "One" -nombrePrueba "Systel (0x05) 9600 7E1" -txBytes ([byte[]]@(0x05)) -waitMs 120
    if ($r.Exito) { $respuestasExitosas += $r }
    $r = Probar-Balanza -puerto $pto -baud 4800 -dataBits 8 -parity "None" -stopBits "One" -nombrePrueba "Systel (0x05) 4800 8N1" -txBytes ([byte[]]@(0x05)) -waitMs 120
    if ($r.Exito) { $respuestasExitosas += $r }
    $r = Probar-Balanza -puerto $pto -baud 2400 -dataBits 8 -parity "None" -stopBits "One" -nombrePrueba "Systel (0x05) 2400 8N1" -txBytes ([byte[]]@(0x05)) -waitMs 120
    if ($r.Exito) { $respuestasExitosas += $r }

    # Prueba 2: CUORA MAX (0x00, 0x01, 0x01 a 115200 8N1 y 9600)
    Write-Host "--- 2. Probando protocolo CUORA MAX (FUNC_PESO) ---" -ForegroundColor White
    $frameCuora = [byte[]]@(0x00, 0x01, 0x01)
    $r = Probar-Balanza -puerto $pto -baud 115200 -dataBits 8 -parity "None" -stopBits "One" -nombrePrueba "Cuora Max (115200 8N1)" -txBytes $frameCuora -waitMs 60
    if ($r.Exito) { $respuestasExitosas += $r }
    $r = Probar-Balanza -puerto $pto -baud 9600 -dataBits 8 -parity "None" -stopBits "One" -nombrePrueba "Cuora Max (9600 8N1)" -txBytes $frameCuora -waitMs 100
    if ($r.Exito) { $respuestasExitosas += $r }

    # Prueba 3: KRETZ / REPORT / HOOK / TOLEDO (Comandos 'P', 0x0D, 'W', 'Q')
    Write-Host "--- 3. Probando comandos ASCII ('P', CR/LF, 'W') ---" -ForegroundColor White
    $r = Probar-Balanza -puerto $pto -baud 9600 -dataBits 8 -parity "None" -stopBits "One" -nombrePrueba "ASCII 'P' (9600 8N1)" -txBytes ([System.Text.Encoding]::ASCII.GetBytes("P`r`n")) -waitMs 120
    if ($r.Exito) { $respuestasExitosas += $r }
    $r = Probar-Balanza -puerto $pto -baud 9600 -dataBits 8 -parity "None" -stopBits "One" -nombrePrueba "ASCII CR/LF (9600 8N1)" -txBytes ([byte[]]@(0x0D, 0x0A)) -waitMs 120
    if ($r.Exito) { $respuestasExitosas += $r }

    # Prueba 4: Transmision continua / streaming (escucha pura 2 segundos)
    Write-Host "--- 4. Probando modo continuo / streaming (escucha 2 segundos) ---" -ForegroundColor White
    $r = Probar-Balanza -puerto $pto -baud 9600 -dataBits 8 -parity "None" -stopBits "One" -nombrePrueba "Streaming continuo (9600 8N1)" -txBytes @() -waitMs 2000
    if ($r.Exito) { $respuestasExitosas += $r }
    $r = Probar-Balanza -puerto $pto -baud 2400 -dataBits 8 -parity "None" -stopBits "One" -nombrePrueba "Streaming continuo (2400 8N1)" -txBytes @() -waitMs 2000
    if ($r.Exito) { $respuestasExitosas += $r }
}

Write-Host ""
Write-Host "=========================================================" -ForegroundColor Cyan
Write-Host "               RESULTADOS DEL DIAGNOSTICO                " -ForegroundColor Yellow
Write-Host "=========================================================" -ForegroundColor Cyan

if ($respuestasExitosas.Count -gt 0) {
    Write-Host "SE DETECTARON RESPUESTAS DE BALANZA!" -ForegroundColor Green
    Write-Host ""
    foreach ($resp in $respuestasExitosas) {
        Write-Host "-> Puerto: $($resp.Puerto) | Baud: $($resp.Baud) | Frame: $($resp.DataBits)$($resp.Parity.Substring(0,1))$($resp.StopBits.Substring(0,1))" -ForegroundColor Green
        Write-Host "   Bytes Hex: $($resp.Hex)" -ForegroundColor Cyan
        Write-Host "   Texto ASCII: '$($resp.Ascii)'" -ForegroundColor Yellow
        Write-Host ""
    }
} else {
    Write-Host "NO SE RECIBIERON BYTES DE RESPUESTA EN NINGUN PUERTO." -ForegroundColor Red
    Write-Host ""
    Write-Host "Posibles causas fisicas a verificar:" -ForegroundColor Yellow
    Write-Host "1. La balanza secundaria esta APAGADA o desenchufada." -ForegroundColor White
    Write-Host "2. El cable USB / Serie no esta bien conectado a la PC o a la balanza." -ForegroundColor White
    Write-Host "3. El numero de COM asignado en Administrador de Dispositivos de Windows cambio (ej: paso a ser COM3 o COM4)." -ForegroundColor White
    Write-Host "4. La balanza en su menu de configuracion interna tiene la salida serie (RS-232 / USB) desactivada." -ForegroundColor White
}

Write-Host ""
Write-Host "Reiniciando daemons en background..." -ForegroundColor Gray
$iniciarDaemonBat = Join-Path $scriptDir "iniciar_balanza_2.bat"
if (Test-Path $iniciarDaemonBat) {
    try { Start-Process -FilePath "cmd.exe" -ArgumentList "/c `"$iniciarDaemonBat`"" -WindowStyle Hidden } catch {}
}

Write-Host "Presiona cualquier tecla para cerrar esta ventana..." -ForegroundColor DarkGray
[void][System.Console]::ReadKey($true)
