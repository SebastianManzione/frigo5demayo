<?php
/**
 * Lectora serial para balanzas Systel Chroma.
 *
 * Consulta el peso con ENQ (0x05) y acepta las variantes de respuesta
 * ASCII/STX observadas en modelos Systel.
 */

class BalanzaSystelChroma
{
    private const BAUDRATE_DEFAULT = 9600;
    private const RX_TIMEOUT_MS = 90;
    private const MAX_INTENTOS = 2;
    private const STX_ASCII_DIVISOR_DEFAULT = 1000.0;
    /** Tope de peso aceptado (antes 60 kg). Ajustar si la balanza tiene otra capacidad. */
    private const PESO_MAX_KG = 300.0;

    private string $puerto;
    private int $baudrate;
    private float $stxAsciiDivisor;
    private string $lastError = '';
    private bool $debug = false;

    public function __construct(string $puerto = 'COM6', bool $debug = false, int $baudrate = 0, float $stxAsciiDivisor = 0)
    {
        $this->puerto = strtoupper(trim($puerto)) ?: 'COM6';
        $this->debug = $debug;
        if ($baudrate <= 0 && defined('BALMANZ_BAUDRATE')) {
            $baudrate = (int)BALMANZ_BAUDRATE;
        }
        $this->baudrate = $baudrate > 0 ? $baudrate : self::BAUDRATE_DEFAULT;
        $this->stxAsciiDivisor = $stxAsciiDivisor > 0 ? $stxAsciiDivisor : self::STX_ASCII_DIVISOR_DEFAULT;
    }

    public function leerPeso(): ?array
    {
        $frame = [0x05];

        for ($intento = 1; $intento <= self::MAX_INTENTOS; $intento++) {
            $resp = $this->txrx($frame);
            if ($resp === null || $resp === []) {
                $this->lastError = 'Intento ' . $intento . ': sin respuesta de la balanza';
                $this->debugLog('[RX] EMPTY');
                continue;
            }

            $resultado = $this->parsePesoResponse($resp);
            if ($resultado !== null) {
                return $resultado;
            }

            if ($this->lastError === '') {
                $this->lastError = 'Intento ' . $intento . ': respuesta no reconocida';
            }
        }

        return null;
    }

    public function ping(): bool
    {
        return $this->leerPeso() !== null;
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }

    private function txrx(array $frame): ?array
    {
        $hexList = implode(',', array_map(static fn($byte) => sprintf('0x%02X', $byte), $frame));
        $txHex = implode(' ', array_map(static fn($byte) => sprintf('%02X', $byte), $frame));
        $safePuerto = str_replace('"', '`"', $this->puerto);
        $this->debugLog('[TX] ' . $txHex . ' @ ' . $this->baudrate . ' baud');

        $tmpDir = rtrim(sys_get_temp_dir(), '\\/');
        @mkdir($tmpDir, 0777, true);
        $uid = getmypid() . '_' . uniqid('', true);
        $psFile = $tmpDir . DIRECTORY_SEPARATOR . 'balmanz_systel_tx_' . $uid . '.ps1';
        $rxFile = $tmpDir . DIRECTORY_SEPARATOR . 'balmanz_systel_rx_' . $uid . '.hex';
        $rxPathQ = "'" . str_replace("'", "''", $rxFile) . "'";
        $timeoutMs = self::RX_TIMEOUT_MS;

        $ps = <<<PS
\$port = New-Object System.IO.Ports.SerialPort "$safePuerto", $this->baudrate
\$port.DataBits = 8
\$port.StopBits = [System.IO.Ports.StopBits]::One
\$port.Parity = [System.IO.Ports.Parity]::None
\$port.ReadTimeout = $timeoutMs
try {
  \$port.Open()
  \$port.DiscardInBuffer()
  \$port.DiscardOutBuffer()
  \$tx = @($hexList)
  \$port.Write(\$tx, 0, \$tx.Length)
  Start-Sleep -Milliseconds 35
  \$rx = @()
  \$deadline = (Get-Date).AddMilliseconds($timeoutMs)
  do {
    while (\$port.BytesToRead -gt 0) { \$rx += \$port.ReadByte() }
    if (\$rx.Count -gt 0) { Start-Sleep -Milliseconds 10 }
  } while ((Get-Date) -lt \$deadline)
  \$port.Close()
} catch {
  try { if (\$port.IsOpen) { \$port.Close() } } catch {}
  \$rx = @('ERROR:' + \$_.Exception.Message)
}

\$fw = [System.IO.StreamWriter]::new($rxPathQ, \$false, [System.Text.Encoding]::ASCII)
if (\$rx.Count -eq 0) {
  \$fw.WriteLine('EMPTY')
} else {
  foreach (\$item in \$rx) {
    if (\$item -is [int]) {
      \$fw.WriteLine([string]::Format('{0:X2}', \$item))
    } else {
      \$fw.WriteLine([string]\$item)
    }
  }
}
\$fw.Close()
PS;

        file_put_contents($psFile, $ps);
        shell_exec('powershell -NoProfile -ExecutionPolicy Bypass -File ' . escapeshellarg($psFile) . ' 2>&1');
        @unlink($psFile);

        $output = trim((string)(@file_get_contents($rxFile) ?? ''));
        @unlink($rxFile);

        if ($output === '' || $output === 'EMPTY') {
            return null;
        }

        if (str_starts_with($output, 'ERROR:')) {
            $this->lastError = trim(substr($output, 6));
            $this->debugLog('[RX] ERROR ' . $this->lastError);
            return null;
        }

        $hexValues = array_values(array_filter(
            preg_split('/\s+/', $output),
            static fn($token) => strlen($token) === 2 && ctype_xdigit($token)
        ));

        if ($hexValues === []) {
            $this->lastError = 'La respuesta no contiene bytes hex validos';
            $this->debugLog('[RX] INVALID ' . substr($output, 0, 120));
            return null;
        }

        $this->debugLog('[RX] ' . implode(' ', $hexValues) . ' (' . count($hexValues) . ' bytes)');
        return array_map('hexdec', $hexValues);
    }

    private function parsePesoResponse(array $resp): ?array
    {
        $rawHex = implode(' ', array_map(static fn($byte) => sprintf('%02X', $byte), $resp));

        $stxFrame = $this->parseStxAsciiFrame($resp, $rawHex);
        if ($stxFrame !== null) {
            return $stxFrame;
        }

        $triplet = $this->parseTriplet($resp, $rawHex);
        if ($triplet !== null) {
            return $triplet;
        }

        $simpleAscii = $this->parseAsciiOnly($resp, $rawHex);
        if ($simpleAscii !== null) {
            return $simpleAscii;
        }

        $this->lastError = 'Respuesta Systel no reconocida: ' . $rawHex;
        return null;
    }

    private function parseStxAsciiFrame(array $resp, string $rawHex): ?array
    {
        $count = count($resp);
        for ($start = 0; $start <= $count - 9; $start++) {
            if (($resp[$start] ?? null) !== 0x02 || ($resp[$start + 7] ?? null) !== 0x03) {
                continue;
            }

            $digits = '';
            for ($i = 1; $i <= 6; $i++) {
                $byte = $resp[$start + $i] ?? 0;
                if ($byte < 0x30 || $byte > 0x39) {
                    $digits = '';
                    break;
                }
                $digits .= chr($byte);
            }

            if ($digits === '') {
                continue;
            }

            return $this->buildPayload(((int)$digits) / $this->stxAsciiDivisor, true, $rawHex, 'stx-ascii');
        }

        return null;
    }

    private function parseTriplet(array $resp, string $rawHex): ?array
    {
        $count = count($resp);
        if ($count < 3) {
            return null;
        }

        for ($start = 0; $start <= $count - 3; $start++) {
            $triplet = [$resp[$start], $resp[$start + 1], $resp[$start + 2]];
            if ($triplet === [0x45, 0x34, 0x71] || $triplet === [0x45, 0x31, 0x74]) {
                continue;
            }

            if (((($triplet[0] & 0x7F) ^ $triplet[1]) === $triplet[2])) {
                $mid = $triplet[1];
                $hi = ($mid >> 4) & 0x0F;
                $lo = $mid & 0x0F;
                if ($hi <= 9 && $lo <= 9) {
                    return $this->buildPayload((($hi * 10) + $lo) / 10, (($triplet[0] & 0x80) === 0), $rawHex, 'triplet-xor');
                }
            }

            if ($triplet[2] === 0xFF) {
                $mid = $triplet[1];
                $hi = ($mid >> 4) & 0x0F;
                $lo = $mid & 0x0F;
                if ($hi <= 9 && $lo <= 9) {
                    return $this->buildPayload((($hi * 10) + $lo) / 10, (($triplet[0] & 0x80) === 0), $rawHex, 'triplet-ff');
                }
            }
        }

        return null;
    }

    private function parseAsciiOnly(array $resp, string $rawHex): ?array
    {
        if ($resp === [] || count($resp) > 8) {
            return null;
        }

        $digits = '';
        foreach ($resp as $byte) {
            if ($byte < 0x30 || $byte > 0x39) {
                return null;
            }
            $digits .= chr($byte);
        }

        if ($digits === '') {
            return null;
        }

        return $this->buildPayload(((int)$digits) / 1000, true, $rawHex, 'ascii-simple');
    }

    private function buildPayload(float $pesoKg, bool $estable, string $rawHex, string $variant): ?array
    {
        $pesoKg = round($pesoKg, 3);
        if ($pesoKg < 0 || $pesoKg > self::PESO_MAX_KG) {
            $this->lastError = 'Peso fuera de rango para Systel: ' . $pesoKg . ' kg';
            return null;
        }

        return [
            'peso_gramos' => (int)round($pesoKg * 1000),
            'peso_kg' => $pesoKg,
            'estable' => $estable,
            'tara_gramos' => 0,
            'tara_kg' => 0.0,
            'peso_neto_gramos' => (int)round($pesoKg * 1000),
            'peso_neto_kg' => $pesoKg,
            'direccion' => 0,
            'func' => 0x05,
            'crc' => 0,
            'variant' => $variant,
            'raw' => $rawHex,
        ];
    }

    private function debugLog(string $message): void
    {
        if ($this->debug) {
            echo '[DEBUG] ' . $message . "\n";
        }
    }
}