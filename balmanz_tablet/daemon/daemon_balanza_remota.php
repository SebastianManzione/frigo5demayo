<?php
/**
 * DAEMON DE TRANSMISION DE BALANZA REMOTA (PHP CLI)
 * Frigorífico 5 de Mayo - Balmanz Tablet
 */

if (PHP_SAPI !== 'cli') {
    die("Este script debe ejecutarse desde la línea de comandos (PHP CLI).\n");
}

$baseDir = __DIR__;
$configFile = $baseDir . '/config_balanza_remota.json';

$defaults = [
    'servidor_url' => 'http://192.168.192.49/frigo5demayo/api_servidor.php',
    'id_balanza' => '1',
    'nombre_balanza' => 'Balanza Recepción',
    'puerto_com' => 'COM3',
    'baudrate' => 115200,
    'protocolo' => 'CUORA_MAX_V6.2',
    'intervalo_envio_ms' => 100,
];

if (is_file($configFile)) {
    $raw = @file_get_contents($configFile);
    $cfg = json_decode($raw, true);
    if (is_array($cfg)) {
        $defaults = array_merge($defaults, $cfg);
    }
}

$servidorUrl = rtrim($defaults['servidor_url'], '/');
$idBalanza = (string)$defaults['id_balanza'];
$puertoCom = strtoupper(trim((string)$defaults['puerto_com']));
$baudrate = (int)$defaults['baudrate'];
$protocolo = strtoupper(trim((string)$defaults['protocolo']));
$intervaloMs = max(50, min(1000, (int)$defaults['intervalo_envio_ms']));
$hostname = gethostname() ?: 'PC-REMOTA';

echo "========================================================\n";
echo "  DAEMON BALANZA REMOTA (PHP CLI) - FRIGO 5 DE MAYO\n";
echo "========================================================\n";
echo " Servidor URL : $servidorUrl\n";
echo " ID Balanza   : $idBalanza ({$defaults['nombre_balanza']})\n";
echo " Puerto COM   : $puertoCom ($baudrate bps, $protocolo)\n";
echo "========================================================\n\n";

// Configurar puerto COM en Windows mediante comando mode
if (stripos(PHP_OS, 'WIN') === 0) {
    @exec("mode $puertoCom: BAUD=$baudrate PARITY=N DATA=8 STOP=1 to=off dtr=on rts=on >nul 2>&1");
}

$fp = null;
$conteoEnvios = 0;

while (true) {
    if (!$fp || !is_resource($fp)) {
        $fp = @fopen($puertoCom, 'r+b');
        if (!$fp) {
            echo "\r[" . date('H:i:s') . "] Intentando abrir $puertoCom...                 ";
            sleep(1);
            continue;
        }
        @stream_set_blocking($fp, false);
        @stream_set_timeout($fp, 0, 250000);
        echo "\r[" . date('H:i:s') . "] Puerto $puertoCom abierto correctamente.\n";
    }

    // Solicitar peso
    if ($protocolo === 'CUORA_MAX_V6.2' || stripos($protocolo, 'CUORA') !== false) {
        @fwrite($fp, "\x020101\x03\x04");
        usleep(15000);
        $read = @fread($fp, 32);
        if (!$read || strlen($read) < 4) {
            @fwrite($fp, "\x05");
            usleep(15000);
            $read = @fread($fp, 32);
        }
    } else {
        @fwrite($fp, "\x05");
        usleep(20000);
        $read = @fread($fp, 32);
    }

    if ($read && strlen($read) >= 4) {
        if (preg_match('/([0-9]{4,7})/', $read, $m)) {
            $pesoRaw = (float)$m[1];
            $pesoKg = round($pesoRaw / 1000.0, 3);
            $estable = (stripos($read, 'M') === false && stripos($read, 'U') === false);
            
            $payload = [
                'id_balanza' => $idBalanza,
                'peso_kg' => $pesoKg,
                'peso_neto_kg' => $pesoKg,
                'estable' => $estable,
                'tara' => 0.0,
                'pc_origen' => $hostname,
                'protocolo' => $protocolo,
                'puerto' => $puertoCom,
                'timestamp_ms' => (int)round(microtime(true) * 1000),
            ];

            // Enviar POST HTTP al servidor
            $ctx = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => "Content-Type: application/json\r\n",
                    'content' => json_encode($payload),
                    'timeout' => 1.5,
                ]
            ]);
            $res = @file_get_contents($servidorUrl . '?action=guardar_peso_remoto', false, $ctx);
            if ($res !== false) {
                $conteoEnvios++;
                $statusTxt = $estable ? 'ESTABLE' : 'EN MOVIMIENTO';
                echo "\r[" . date('H:i:s') . "] PESO: " . sprintf("%06.3f", $pesoKg) . " kg | " . sprintf("%-13s", $statusTxt) . " | Envíos: $conteoEnvios -> Servidor OK  ";
            } else {
                echo "\r[" . date('H:i:s') . "] PESO: " . sprintf("%06.3f", $pesoKg) . " kg | Error al conectar con servidor ($servidorUrl)   ";
            }
        }
    }

    usleep($intervaloMs * 1000);
}
