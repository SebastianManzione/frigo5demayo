<?php
/**
 * Clase BalanzaCuoraMax - Lectora de Balanza CUORA MAX
 * 
 * Protocolo: CUORA MAX V6.2
 * Conexión: USB (COM virtual) @ 115200 baud
 * Dirección: 0 (broadcast)
 * 
 * Uso:
 *   $balanza = new BalanzaCuoraMax('COM3');
 *   $datos = $balanza->leerPeso();
 *   if ($datos) {
 *       echo "Peso: " . $datos['peso_kg'] . " kg";
 *   }
 */

class BalanzaCuoraMax
{
    // Constantes del protocolo
    private const BAUDRATE = 115200;
    private const DIR_BROADCAST = 0;
    private const FUNC_FIRMA_DIGITAL = 2;
    private const FUNC_PESO = 1;
    private const FUNC_FECHA_HORA = 28;
    private const FUNC_PING = 23;
    
    // Timeout e intentos
    private const RX_TIMEOUT_MS = 30;
    private const MAX_INTENTOS = 2;
    
    private string $puerto;
    private string $lastError = '';
    private bool $debug = false;
    
    public function __construct(string $puerto = 'COM3', bool $debug = false)
    {
        $this->puerto = $puerto;
        $this->debug = $debug;
    }
    
    /**
     * Lee el peso actual de la balanza
     */
    public function leerPeso(): ?array
    {
        for ($intento = 1; $intento <= self::MAX_INTENTOS; $intento++) {
            // Paso 1: Solicitar peso directo (camino rápido)
            $frame_peso = $this->buildFrame(self::DIR_BROADCAST, self::FUNC_PESO);
            $resp_peso = $this->txrx($frame_peso);
            
            if ($resp_peso !== null && count($resp_peso) >= 16) {
                $this->debug_log("✓ Peso directo recibido (" . count($resp_peso) . " bytes)");
                $resultado = $this->parsePesoResponse($resp_peso);
                if ($resultado !== null) {
                    $this->debug_log("✓ Peso parseado: " . $resultado['peso_kg'] . " kg");
                    return $resultado;
                }
            }

            // Paso 2 (fallback): firma digital + peso
            $frame_firma = $this->buildFrame(self::DIR_BROADCAST, self::FUNC_FIRMA_DIGITAL);
            $resp_firma = $this->txrx($frame_firma);

            if ($resp_firma === null || count($resp_firma) < 10) {
                $this->lastError = "Intento $intento: No response to digital signature";
                $this->debug_log("❌ $this->lastError");
                continue;
            }

            $this->debug_log("✓ Firma digital OK (" . count($resp_firma) . " bytes)");

            $resp_peso = $this->txrx($frame_peso);

            if ($resp_peso === null || count($resp_peso) < 16) {
                $this->lastError = "Intento $intento: No response to weight request";
                $this->debug_log("❌ $this->lastError");
                continue;
            }

            $this->debug_log("✓ Peso fallback recibido (" . count($resp_peso) . " bytes)");

            $resultado = $this->parsePesoResponse($resp_peso);
            if ($resultado !== null) {
                $this->debug_log("✓ Peso parseado: " . $resultado['peso_kg'] . " kg");
                return $resultado;
            }
        }
        
        return null;
    }
    
    /**
     * Lee la fecha y hora de la balanza
     */
    public function leerFechaHora(): ?array
    {
        // Primero activar con firma digital
        $frame_firma = $this->buildFrame(self::DIR_BROADCAST, self::FUNC_FIRMA_DIGITAL);
        $resp_firma = $this->txrx($frame_firma);
        
        if ($resp_firma === null) {
            $this->lastError = 'No response to signature request';
            return null;
        }
        
        // Solicitar fecha/hora (función 28)
        $frame = $this->buildFrame(self::DIR_BROADCAST, self::FUNC_FECHA_HORA);
        $resp = $this->txrx($frame);
        
        if ($resp === null || count($resp) < 10) {
            $this->lastError = 'Invalid date/time response';
            return null;
        }
        
        // Parsear: DIR + FUNC + "HH:MM:SS DD/MM/AA" + CRC
        $fecha_str = '';
        for ($i = 2; $i < count($resp) - 1; $i++) {
            $fecha_str .= chr($resp[$i]);
        }
        
        return [
            'raw' => $fecha_str,
            'timestamp' => $this->parseDateTimeString($fecha_str)
        ];
    }
    
    /**
     * Envía un PING a la balanza para verificar que está conectada
     */
    public function ping(): bool
    {
        $frame = $this->buildFrame(self::DIR_BROADCAST, self::FUNC_PING);
        $resp = $this->txrx($frame);
        
        return $resp !== null && count($resp) >= 5;
    }
    
    /**
     * Construye una trama según protocolo CUORA MAX
     */
    private function buildFrame(int $dir, int $func, string $data = ''): array
    {
        $frame = [$dir, $func];
        
        if ($data !== '') {
            $frame = array_merge($frame, array_values(unpack('C*', $data)));
        }
        
        // Calcular CRC (XOR de todos los bytes)
        $crc = 0;
        foreach ($frame as $byte) {
            $crc ^= $byte;
        }
        $frame[] = $crc;
        
        return $frame;
    }
    
    /**
     * Transmite y recibe datos por el puerto serial
     */
    private function txrx(array $frame): ?array
    {
        $hex_list = implode(',', array_map(static fn($b) => sprintf('0x%02X', $b), $frame));
        $tx_hex = implode(' ', array_map(static fn($b) => sprintf('%02X', $b), $frame));
        
        $this->debug_log("[TX] $tx_hex");

        // Usar archivos temporales para TX/RX — evita CUALQUIER problema de
        // ancho de consola / line-wrap de PowerShell al capturar stdout
        $tmpDir = rtrim(sys_get_temp_dir(), '\\/');
        @mkdir($tmpDir, 0777, true);
        $uid    = getmypid() . '_' . uniqid('', true);
        $psFile = $tmpDir . DIRECTORY_SEPARATOR . 'balmanz_tx_' . $uid . '.ps1';
        $rxFile = $tmpDir . DIRECTORY_SEPARATOR . 'balmanz_rx_' . $uid . '.hex';
        $rxPathQ = "'" . str_replace("'", "''", $rxFile) . "'";

        $ps = <<<PS
\$port = New-Object System.IO.Ports.SerialPort "$this->puerto", 115200
\$port.DataBits = 8
\$port.StopBits = 1
\$port.Parity = [System.IO.Ports.Parity]::None
\$port.ReadTimeout = 80
\$port.Open()
\$port.DiscardInBuffer()
\$port.DiscardOutBuffer()

\$tx = @($hex_list)
\$port.Write(\$tx, 0, \$tx.Length)

Start-Sleep -Milliseconds 15

\$rx = @()
\$deadline = (Get-Date).AddMilliseconds(30)
do {
  while (\$port.BytesToRead -gt 0) { \$rx += \$port.ReadByte() }
    if (\$rx.Count -gt 0) { Start-Sleep -Milliseconds 5 }
} while ((Get-Date) -lt \$deadline)
\$port.Close()

\$fw = [System.IO.StreamWriter]::new($rxPathQ, \$false, [System.Text.Encoding]::ASCII)
if (\$rx.Count -eq 0) {
  \$fw.WriteLine('EMPTY')
} else {
  foreach (\$b in \$rx) { \$fw.WriteLine([String]::Format('{0:X2}', \$b)) }
}
\$fw.Close()
PS;

        file_put_contents($psFile, $ps);
        shell_exec('powershell -NoProfile -ExecutionPolicy Bypass -File ' . escapeshellarg($psFile) . ' 2>&1');
        @unlink($psFile);

        $output = trim((string)(@file_get_contents($rxFile) ?? ''));
        @unlink($rxFile);

        if ($output === '' || $output === 'EMPTY') {
            $this->debug_log("[RX] EMPTY");
            return null;
        }

        // Cada byte está en su propia línea — solo aceptar tokens exactamente de 2 hex dígitos
        $hex_values = array_values(array_filter(
            preg_split('/\s+/', $output),
            static fn($h) => strlen($h) === 2 && ctype_xdigit($h)
        ));

        if (empty($hex_values)) {
            $this->debug_log("[RX] no valid hex tokens: " . substr($output, 0, 80));
            return null;
        }

        $result  = array_map('hexdec', $hex_values);
        $rx_hex  = implode(' ', $hex_values);
        $this->debug_log("[RX] $rx_hex (" . count($result) . " bytes)");
        
        return $result;
    }
    
    /**
     * Parsea la respuesta de peso
     *
     * Soporta múltiples variantes de firmware CUORA MAX:
     *  - FUNC=0x01 (estándar), FUNC=0x0E (firmware alternativo)
     *  - Auto-detección del offset del campo peso buscando 6 dígitos ASCII
     */
    private function parsePesoResponse(array $resp): ?array
    {
        if (count($resp) < 14) {
            $this->lastError = 'Weight response too short (' . count($resp) . ' bytes)';
            return null;
        }

        try {
            $dir  = $resp[0];
            $func = $resp[1];

            // Buscar offset del campo PESO: 6 bytes consecutivos que sean dígitos ASCII (0x30-0x39)
            // Intentamos primero offset=2 (estándar), luego scan automático
            $pesoOffset = null;
            $candidatos = [2]; // primero el offset estándar
            for ($off = 1; $off <= count($resp) - 14; $off++) {
                if ($off !== 2) { $candidatos[] = $off; }
            }

            foreach ($candidatos as $off) {
                $ok = true;
                for ($i = $off; $i < $off + 6; $i++) {
                    if (!isset($resp[$i]) || $resp[$i] < 0x30 || $resp[$i] > 0x39) {
                        $ok = false;
                        break;
                    }
                }
                if ($ok && isset($resp[$off + 6])) {
                    $pesoOffset = $off;
                    break;
                }
            }

            if ($pesoOffset === null) {
                $this->lastError = 'No se encontraron 6 dígitos ASCII para el campo peso (FUNC=0x' . sprintf('%02X', $func) . ')';
                return null;
            }

            // Peso (6 ASCII)
            $peso_str = '';
            for ($i = $pesoOffset; $i < $pesoOffset + 6; $i++) {
                $peso_str .= chr($resp[$i]);
            }
            $peso_gramos = (int)$peso_str;

            // Byte de estabilidad
            // Algunas variantes de firmware CUORA MAX usan 0x0A (LF) como separador
            // de campo entre peso y tara — en ese caso el byte de estabilidad va DESPUÉS
            $estableIdx   = $pesoOffset + 6;
            $rawStableByte = $resp[$estableIdx] ?? 0;
            $estable_char  = chr($rawStableByte);

            // Si el byte es un separador (LF=0x0A, CR=0x0D), el estado viene en el byte siguiente
            $taraStartAdj = 0;
            if ($rawStableByte === 0x0A || $rawStableByte === 0x0D) {
                $estableIdx++;
                $rawStableByte = $resp[$estableIdx] ?? 0;
                $estable_char  = chr($rawStableByte);
                $taraStartAdj  = 1; // se corrió un byte
            }

            // Detectar estabilidad con múltiples variantes de firmware:
            //   'e'/'E'      → CUORA MAX estándar (Estable)
            //   'o'/'O'/'0'  → variante firmware (OK / cero)
            //   ' '          → algunos protocolos usan espacio para estable
            //   'i'/'I'      → Inestable (explícito)
            //   'm'/'M'      → Movimiento (explícito)
            //   '1'          → Inestable en variante binaria
            //   otro         → desconocido → asumir estable si hay peso (no bloquear)
            $estable = match(true) {
                in_array($estable_char, ['e', 'E', 'o', 'O', '0', ' '], true) => true,
                in_array($estable_char, ['i', 'I', 'm', 'M', '1'],        true) => false,
                default => $peso_gramos > 0,  // byte desconocido: aceptar si hay peso
            };

            // Tara (6 ASCII)
            $taraOffset = $estableIdx + 1;
            $tara_str = '';
            for ($i = $taraOffset; $i < $taraOffset + 6; $i++) {
                $c = $resp[$i] ?? 0x30;
                $tara_str .= ($c >= 0x30 && $c <= 0x39) ? chr($c) : '0';
            }
            $tara_gramos = (int)$tara_str;

            $crcIdx = $taraOffset + 6;
            $crc = $resp[$crcIdx] ?? 0;

            $this->debug_log("[PARSE] FUNC=0x" . sprintf('%02X', $func) . " pesoOffset=$pesoOffset peso_str='$peso_str' estable_char=0x" . sprintf('%02X', $rawStableByte) . " estable=" . ($estable ? 'SI' : 'NO'));

            return [
                'peso_gramos'       => $peso_gramos,
                'peso_kg'           => $peso_gramos / 1000.0,
                'estable'           => $estable,
                'tara_gramos'       => $tara_gramos,
                'tara_kg'           => $tara_gramos / 1000.0,
                'peso_neto_gramos'  => $peso_gramos - $tara_gramos,
                'peso_neto_kg'      => ($peso_gramos - $tara_gramos) / 1000.0,
                'direccion'         => $dir,
                'func'              => $func,
                'peso_offset'       => $pesoOffset,
                'estable_char'      => sprintf('0x%02X', $rawStableByte),
                'crc'               => $crc,
                'raw'               => implode(' ', array_map(static fn($b) => sprintf('%02X', $b), $resp))
            ];
        } catch (Exception $e) {
            $this->lastError = 'Error parsing weight: ' . $e->getMessage();
            return null;
        }
    }
    
    /**
     * Parsea fecha/hora en formato "HH:MM:SS DD/MM/AA"
     */
    private function parseDateTimeString(string $str): ?string
    {
        // Formato esperado: "HH:MM:SS DD/MM/AA"
        if (strlen($str) >= 17) {
            return $str;
        }
        return null;
    }
    
    /**
     * Obtiene el último error
     */
    public function getLastError(): string
    {
        return $this->lastError;
    }
    
    /**
     * Log de debug
     */
    private function debug_log(string $msg): void
    {
        if ($this->debug) {
            echo "[DEBUG] $msg\n";
        }
    }
}
