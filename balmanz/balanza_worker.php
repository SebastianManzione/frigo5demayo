<?php
/**
 * Worker persistente de balanza.
 * Lee peso en bucle y actualiza cache local para que api_caja.php responda rápido.
 */

require_once __DIR__ . '/config_servidor.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Solo CLI\n";
    exit(1);
}

ignore_user_abort(true);
@set_time_limit(0);

$balanzaNumero = (int)BALMANZ_BALANZA_NUMERO;
$cacheFile = __DIR__ . '/tmp_peso_cache_b' . $balanzaNumero . '.json';
$statusFile = __DIR__ . '/tmp_balanza_worker_status_b' . $balanzaNumero . '.json';
$lockFile = __DIR__ . '/tmp_balanza_worker_b' . $balanzaNumero . '.lock';
$serialLockFile = __DIR__ . '/tmp_peso_lock_b' . $balanzaNumero . '.lock';
$pidFile = __DIR__ . '/tmp_balanza_worker_b' . $balanzaNumero . '.pid';

$intervalMs = 110;
if (isset($argv[1])) {
    $arg = (int)$argv[1];
    if ($arg > 0) {
        $intervalMs = max(80, min(500, $arg));
    }
}

$lockHandle = @fopen($lockFile, 'c');
if ($lockHandle === false || !@flock($lockHandle, LOCK_EX | LOCK_NB)) {
    fwrite(STDERR, "Worker ya en ejecución para balanza #{$balanzaNumero}\n");
    exit(2);
}

@file_put_contents($pidFile, (string)getmypid(), LOCK_EX);

$running = true;
$lastOkMs = 0;
$erroresConsecutivos = 0;
$balanza = null;
$serialLockHandle = @fopen($serialLockFile, 'c');

$shutdown = function () use (&$running, $statusFile, $pidFile, &$lockHandle, &$serialLockHandle) {
    $running = false;
    $nowMs = (int)round(microtime(true) * 1000);
    @file_put_contents($statusFile, json_encode([
        'running' => false,
        'timestamp_ms' => $nowMs,
        'stopped' => true,
    ], JSON_UNESCAPED_UNICODE), LOCK_EX);
    @unlink($pidFile);
    if (is_resource($lockHandle)) {
        @flock($lockHandle, LOCK_UN);
        @fclose($lockHandle);
    }
    if (is_resource($serialLockHandle)) {
        @fclose($serialLockHandle);
    }
};

register_shutdown_function($shutdown);

if (function_exists('pcntl_async_signals')) {
    @pcntl_async_signals(true);
    @pcntl_signal(SIGTERM, function () use (&$running) { $running = false; });
    @pcntl_signal(SIGINT, function () use (&$running) { $running = false; });
}

while ($running) {
    $nowMs = (int)round(microtime(true) * 1000);

    try {
        if (!$balanza) {
            $balanza = balmanzCrearInstanciaBalanza(BALMANZ_PUERTO, false);
        }

        if (!is_resource($serialLockHandle)) {
            throw new RuntimeException('No se pudo abrir lock serial compartido');
        }

        $lockOk = false;
        $lockStart = microtime(true);
        do {
            $lockOk = @flock($serialLockHandle, LOCK_EX | LOCK_NB);
            if ($lockOk) break;
            usleep(15000);
        } while ((microtime(true) - $lockStart) < 0.18);

        if (!$lockOk) {
            @file_put_contents($statusFile, json_encode([
                'running' => true,
                'timestamp_ms' => $nowMs,
                'last_ok_ms' => $lastOkMs,
                'errores_consecutivos' => $erroresConsecutivos,
                'interval_ms' => $intervalMs,
                'lock_wait' => true,
            ], JSON_UNESCAPED_UNICODE), LOCK_EX);
            usleep(70 * 1000);
            continue;
        }

        try {
            $datos = $balanza->leerPeso();
        } finally {
            @flock($serialLockHandle, LOCK_UN);
        }
        if ($datos) {
            $payloadPeso = [
                'peso_kg' => round($datos['peso_kg'], 3),
                'peso_neto_kg' => round($datos['peso_neto_kg'], 3),
                'estable' => (bool)$datos['estable'],
                'balanza_numero' => $balanzaNumero,
                'fuente' => 'worker',
            ];

            @file_put_contents($cacheFile, json_encode([
                'timestamp_ms' => $nowMs,
                'payload' => $payloadPeso,
            ], JSON_UNESCAPED_UNICODE), LOCK_EX);

            $lastOkMs = $nowMs;
            $erroresConsecutivos = 0;

            @file_put_contents($statusFile, json_encode([
                'running' => true,
                'timestamp_ms' => $nowMs,
                'last_ok_ms' => $lastOkMs,
                'errores_consecutivos' => 0,
                'interval_ms' => $intervalMs,
                'estable' => (bool)$datos['estable'],
                'peso_neto_kg' => round($datos['peso_neto_kg'], 3),
            ], JSON_UNESCAPED_UNICODE), LOCK_EX);
        } else {
            $erroresConsecutivos++;
            $lastError = method_exists($balanza, 'getLastError') ? (string)$balanza->getLastError() : 'lectura nula';
            $balanza = null;
            @file_put_contents($statusFile, json_encode([
                'running' => true,
                'timestamp_ms' => $nowMs,
                'last_ok_ms' => $lastOkMs,
                'errores_consecutivos' => $erroresConsecutivos,
                'interval_ms' => $intervalMs,
                'error' => $lastError,
            ], JSON_UNESCAPED_UNICODE), LOCK_EX);
            usleep(160 * 1000);
        }
    } catch (Throwable $e) {
        $erroresConsecutivos++;
        $balanza = null;
        @file_put_contents($statusFile, json_encode([
            'running' => true,
            'timestamp_ms' => $nowMs,
            'last_ok_ms' => $lastOkMs,
            'errores_consecutivos' => $erroresConsecutivos,
            'interval_ms' => $intervalMs,
            'error' => $e->getMessage(),
        ], JSON_UNESCAPED_UNICODE), LOCK_EX);
        usleep(220 * 1000);
    }

    usleep($intervalMs * 1000);
}

exit(0);
