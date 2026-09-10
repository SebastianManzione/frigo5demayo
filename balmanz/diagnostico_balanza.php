<?php
require_once __DIR__ . '/config_servidor.php';

$ps = <<<'PS'
$ports = [System.IO.Ports.SerialPort]::GetPortNames() | Sort-Object
if ($ports) { $ports | ConvertTo-Json -Compress }
PS;
$tmpPs = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR . 'balmanz_diag_ports_' . uniqid() . '.ps1';
@file_put_contents($tmpPs, $ps);
$cmd = 'powershell.exe -NoProfile -ExecutionPolicy Bypass -File ' . escapeshellarg($tmpPs) . ' 2>NUL';
$portsOut = trim((string)@shell_exec($cmd));
@unlink($tmpPs);

$puertosDetectados = [];
if ($portsOut !== '') {
    $dec = json_decode($portsOut, true);
    if (is_array($dec)) {
        $puertosDetectados = $dec;
    } elseif (is_string($dec)) {
        $puertosDetectados = [$dec];
    }
}
if (empty($puertosDetectados)) {
    $puertosDetectados = ['COM1', 'COM2', 'COM3', 'COM4', 'COM5', 'COM6', 'COM7', 'COM8'];
}

$cacheB1File = __DIR__ . '/tmp_peso_cache_b1.json';
$cacheB2File = __DIR__ . '/tmp_peso_cache_b2.json';

$cacheB1 = is_file($cacheB1File) ? json_decode(file_get_contents($cacheB1File), true) : null;
$cacheB2 = is_file($cacheB2File) ? json_decode(file_get_contents($cacheB2File), true) : null;

$b1Edad = $cacheB1 && isset($cacheB1['timestamp_ms']) ? round((microtime(true)*1000 - $cacheB1['timestamp_ms'])/1000, 1) : null;
$b2Edad = $cacheB2 && isset($cacheB2['timestamp_ms']) ? round((microtime(true)*1000 - $cacheB2['timestamp_ms'])/1000, 1) : null;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnóstico de Balanzas · Balmanz</title>
    <style>
        * { box-sizing: border-box; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
        body { background: #0f172a; color: #f8fafc; margin: 0; padding: 20px; }
        .container { max-width: 900px; margin: 0 auto; }
        h1 { margin-top: 0; color: #38bdf8; display: flex; align-items: center; gap: 10px; }
        .grid-cards { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 24px; }
        .card { background: #1e293b; border-radius: 12px; padding: 18px; border: 1px solid #334155; }
        .card h2 { margin-top: 0; font-size: 16px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; }
        .card .val { font-size: 28px; font-weight: 800; color: #22c55e; margin: 8px 0; }
        .card .val.cero { color: #f59e0b; }
        .card .val.sin-lectura { color: #ef4444; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 12px; font-weight: 700; }
        .badge.ok { background: #15803d; color: #fff; }
        .badge.warn { background: #b45309; color: #fff; }
        .badge.err { background: #b91c1c; color: #fff; }

        .panel-test { background: #1e293b; border-radius: 12px; padding: 20px; border: 1px solid #3b82f6; margin-bottom: 24px; }
        .form-row { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; }
        .form-col { flex: 1; min-width: 140px; }
        label { display: block; font-size: 13px; font-weight: 600; color: #cbd5e1; margin-bottom: 6px; }
        select, input { width: 100%; padding: 10px; background: #0f172a; border: 1px solid #475569; color: #fff; border-radius: 8px; font-size: 14px; font-weight: 600; }
        select:focus, input:focus { outline: none; border-color: #38bdf8; }

        .btn { background: #2563eb; color: #fff; border: none; padding: 12px 20px; font-size: 15px; font-weight: 700; border-radius: 8px; cursor: pointer; transition: 0.15s; }
        .btn:hover { background: #1d4ed8; }
        .btn-success { background: #16a34a; }
        .btn-success:hover { background: #15803d; }
        .btn-danger { background: #dc2626; }
        .btn-danger:hover { background: #b91c1c; }

        .console-output { background: #020617; border: 1px solid #1e293b; border-radius: 8px; padding: 14px; font-family: Consolas, monospace; font-size: 13px; color: #38bdf8; min-height: 140px; max-height: 350px; overflow-y: auto; white-space: pre-wrap; line-height: 1.4; }
        .nav-links { margin-bottom: 20px; display: flex; gap: 12px; }
        .nav-links a { color: #38bdf8; text-decoration: none; font-size: 14px; font-weight: 600; }
        .nav-links a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="container">
    <div class="nav-links">
        <a href="caja.php">⬅ Volver a Caja</a>
        <a href="config_servidor.php">⚙ Configuración</a>
        <a href="ingreso_stock.php">📦 Ingreso Stock</a>
    </div>

    <h1>⚖️ Diagnóstico de Balanzas y Puertos COM</h1>
    <p style="color:#94a3b8;margin-bottom:20px;">Esta herramienta permite probar en tiempo real la comunicación serial con las balanzas conectadas por USB/COM para encontrar el protocolo, puerto y velocidad correctos.</p>

    <div class="grid-cards">
        <div class="card">
            <h2>Balanza 1 (Principal)</h2>
            <div style="font-size:13px;color:#cbd5e1;">Puerto: <strong><?= htmlspecialchars((string)($balmanzConfig['balanza_puerto'] ?? 'COM6'), ENT_QUOTES, 'UTF-8') ?></strong> &middot; <?= htmlspecialchars((string)($balmanzConfig['balanza_protocolo'] ?? 'CUORA_MAX'), ENT_QUOTES, 'UTF-8') ?> &middot; <?= (int)($balmanzConfig['balanza_baudrate'] ?? 115200) ?> baud</div>
            <?php if ($cacheB1 && isset($cacheB1['payload']['peso_kg'])): ?>
                <?php $p1 = (float)$cacheB1['payload']['peso_kg']; ?>
                <div class="val <?= $p1 > 0 ? '' : 'cero' ?>"><?= number_format($p1, 3, ',', '.') ?> kg</div>
                <div style="font-size:12px;color:#94a3b8;">
                    <span class="badge <?= $b1Edad <= 3 ? 'ok' : 'warn' ?>"><?= $b1Edad <= 3 ? 'EN VIVO' : ('Hace ' . $b1Edad . 's') ?></span>
                    <?= !empty($cacheB1['payload']['estable']) ? '⚖️ Estable' : '⏳ Inestable' ?>
                </div>
            <?php else: ?>
                <div class="val sin-lectura">Sin lectura</div>
                <span class="badge err">Desconectada o daemon apagado</span>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Balanza 2 (Secundaria)</h2>
            <div style="font-size:13px;color:#cbd5e1;">Puerto: <strong><?= htmlspecialchars((string)($balmanzConfig['balanza_puerto_secundario'] ?? 'COM5'), ENT_QUOTES, 'UTF-8') ?></strong> &middot; <?= htmlspecialchars((string)($balmanzConfig['balanza_protocolo_b2'] ?? 'SYSTEL_NEXA'), ENT_QUOTES, 'UTF-8') ?> &middot; <?= (int)($balmanzConfig['balanza_baudrate_secundario'] ?? 9600) ?> baud</div>
            <?php if ($cacheB2 && isset($cacheB2['payload']['peso_kg'])): ?>
                <?php $p2 = (float)$cacheB2['payload']['peso_kg']; ?>
                <div class="val <?= $p2 > 0 ? '' : 'cero' ?>"><?= number_format($p2, 3, ',', '.') ?> kg</div>
                <div style="font-size:12px;color:#94a3b8;">
                    <span class="badge <?= $b2Edad <= 3 ? 'ok' : 'warn' ?>"><?= $b2Edad <= 3 ? 'EN VIVO' : ('Hace ' . $b2Edad . 's') ?></span>
                    <?= !empty($cacheB2['payload']['estable']) ? '⚖️ Estable' : '⏳ Inestable' ?>
                </div>
            <?php else: ?>
                <div class="val sin-lectura">Sin lectura</div>
                <span class="badge err">Desconectada o daemon apagado</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel-test">
        <h2 style="color:#60a5fa;margin-top:0;">📡 Probador y Escáner Serial Directo</h2>
        <div class="form-row">
            <div class="form-col">
                <label for="diagPuerto">Puerto Serial</label>
                <select id="diagPuerto">
                    <?php foreach ($puertosDetectados as $p): ?>
                        <option value="<?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?>" <?= ($p === ($balmanzConfig['balanza_puerto_secundario'] ?? 'COM5')) ? 'selected' : '' ?>><?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-col">
                <label for="diagBaud">Velocidad (Baudrate)</label>
                <select id="diagBaud">
                    <option value="9600" selected>9600 baud (Systel, Kretz, Toledo)</option>
                    <option value="115200">115200 baud (Cuora Max)</option>
                    <option value="4800">4800 baud</option>
                    <option value="2400">2400 baud</option>
                    <option value="19200">19200 baud</option>
                </select>
            </div>
            <div class="form-col">
                <label for="diagProtocolo">Protocolo / Comando</label>
                <select id="diagProtocolo">
                    <option value="SYSTEL_NEXA">Systel Nexa / Croma (Envía ENQ 0x05)</option>
                    <option value="CUORA_MAX">Cuora Max (Envía FUNC_PESO 0x00 0x01 0x01)</option>
                    <option value="ASCII_P">Comando 'P' (Kretz / Report / Toledo)</option>
                    <option value="ASCII_CRLF">Comando CR/LF (0x0D 0x0A)</option>
                    <option value="STREAMING">Escucha continua (Streaming sin comando)</option>
                </select>
            </div>
            <div class="form-col">
                <label for="diagFrame">Bits / Paridad</label>
                <select id="diagFrame">
                    <option value="8N1" selected>8N1 (8 bits, Sin paridad, 1 stop)</option>
                    <option value="7E1">7E1 (7 bits, Paridad Par, 1 stop)</option>
                    <option value="8E1">8E1 (8 bits, Paridad Par, 1 stop)</option>
                </select>
            </div>
        </div>

        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:16px;">
            <button type="button" class="btn" onclick="ejecutarPruebaSerial()">🔍 Probar Lectura Serial</button>
            <button type="button" class="btn btn-success" onclick="ejecutarAutoScan()">⚡ Auto-Escanear Todo</button>
            <button type="button" class="btn btn-danger" onclick="reiniciarDaemonB2()">🔄 Reiniciar Lector B2</button>
        </div>

        <label>Registro y Respuesta de la Balanza:</label>
        <div class="console-output" id="consolaLog">Presioná "Probar Lectura Serial" o "Auto-Escanear Todo" para capturar los bytes de la balanza...</div>
    </div>
</div>

<script>
async function ejecutarPruebaSerial() {
    const puerto = document.getElementById('diagPuerto').value;
    const baud = document.getElementById('diagBaud').value;
    const proto = document.getElementById('diagProtocolo').value;
    const frame = document.getElementById('diagFrame').value;
    const log = document.getElementById('consolaLog');

    log.textContent = `Enviando consulta a ${puerto} a ${baud} baud (${frame}) con protocolo ${proto}...\n`;

    try {
        const res = await fetch('api_caja.php?action=diagnostico_serial', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ puerto: puerto, baudrate: parseInt(baud, 10), protocolo: proto, frame: frame })
        });
        const json = await res.json();
        if (json && json.success) {
            const d = json.data || {};
            log.textContent += `✓ RESPUESTA RECIBIDA:\n`;
            log.textContent += `  Bytes recibidos : ${d.bytes_count || 0}\n`;
            log.textContent += `  Hex             : ${d.hex || 'VACIO'}\n`;
            log.textContent += `  ASCII           : '${d.ascii || ''}'\n`;
            if (d.peso_detectado !== null && d.peso_detectado !== undefined) {
                log.textContent += `\n🎉 PESO DECODIFICADO: ${d.peso_detectado} KG (Estable: ${d.estable ? 'SI' : 'NO'})\n`;
            } else if (d.bytes_count > 0) {
                log.textContent += `\n⚠️ Llegaron datos pero no se decodificó peso exacto. Probá cambiar el divisor o protocolo.\n`;
            } else {
                log.textContent += `\n❌ 0 bytes recibidos. La balanza no respondió a este comando en ${puerto}.\n`;
            }
        } else {
            log.textContent += `✗ ERROR: ` + ((json && json.error) ? json.error : 'Fallo en la comunicación');
        }
    } catch (e) {
        log.textContent += `✗ Excepción: ` + (e.message || String(e));
    }
}

async function ejecutarAutoScan() {
    const log = document.getElementById('consolaLog');
    log.textContent = `Iniciando escaneo automático exhaustivo en todos los puertos y protocolos...\nPor favor esperá unos segundos...\n`;

    try {
        const res = await fetch('api_caja.php?action=diagnostico_autoscan', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({})
        });
        const json = await res.json();
        if (json && json.success) {
            log.textContent += json.data.log || 'Escaneo finalizado.';
        } else {
            log.textContent += `✗ Error: ` + ((json && json.error) ? json.error : 'Fallo en el escaneo');
        }
    } catch (e) {
        log.textContent += `✗ Excepción: ` + (e.message || String(e));
    }
}

async function reiniciarDaemonB2() {
    const log = document.getElementById('consolaLog');
    log.textContent = `Reiniciando lector de Balanza 2 en background...\n`;
    try {
        const res = await fetch('api_caja.php?action=reiniciar_daemon_b2', { method: 'POST' });
        const json = await res.json();
        log.textContent += json && json.success ? '✓ Lector B2 reiniciado correctamente. Esperá 2 segundos y recargá la página.' : ('✗ Error: ' + (json.error || 'No se pudo reiniciar'));
        setTimeout(() => { window.location.reload(); }, 2500);
    } catch (e) {
        log.textContent += `✗ Excepción: ` + (e.message || String(e));
    }
}
</script>
</body>
</html>
