<?php
require_once 'config_servidor.php';

header('Content-Type: text/html; charset=utf-8');

function balmanzListarPuertosCom(): array
{
    $script = '[System.IO.Ports.SerialPort]::GetPortNames() -join ","';
    $tmpDir = rtrim(sys_get_temp_dir(), '\\/');
    @mkdir($tmpDir, 0777, true);

    $uid = getmypid() . '_' . uniqid('', true);
    $psFile = $tmpDir . DIRECTORY_SEPARATOR . 'balmanz_ports_' . $uid . '.ps1';
    @file_put_contents($psFile, $script);

    $raw = shell_exec('powershell -NoProfile -ExecutionPolicy Bypass -File ' . escapeshellarg($psFile) . ' 2>&1');
    @unlink($psFile);

    $out = trim((string)$raw);
    if ($out === '' || stripos($out, 'error') !== false) {
        return [];
    }

    $items = array_values(array_filter(array_map('trim', explode(',', $out))));
    $items = array_values(array_unique(array_map(static fn($p) => strtoupper($p), $items)));
    sort($items, SORT_NATURAL);

    return $items;
}

$puertos = balmanzListarPuertosCom();
$puertoDefault = 'COM1';
$baudDefault = 2400;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Probador automático pantalla COM — Balmanz</title>
    <style>
        * { box-sizing: border-box; }
        body { margin:0; font-family: 'Segoe UI', sans-serif; background:#0f172a; color:#e2e8f0; padding:20px; }
        .wrap { max-width: 860px; margin:0 auto; }
        .card { background:#111827; border:1px solid #1f2937; border-radius:12px; padding:18px; margin-bottom:14px; }
        h1 { margin:0 0 6px 0; color:#f8fafc; font-size:24px; }
        .muted { color:#94a3b8; margin:0; }
        .grid { display:grid; grid-template-columns: repeat(auto-fit,minmax(220px,1fr)); gap:10px; }
        .field { display:flex; flex-direction:column; gap:6px; }
        label { font-size:13px; color:#cbd5e1; }
        input, select, textarea { width:100%; border-radius:8px; border:1px solid #374151; background:#0b1220; color:#f1f5f9; padding:10px; font:inherit; }
        textarea { min-height:250px; resize:vertical; }
        .row { display:flex; gap:8px; flex-wrap:wrap; }
        button, .btn-link { border:none; border-radius:8px; padding:9px 14px; font-weight:600; cursor:pointer; }
        button { background:#2563eb; color:#fff; }
        button.alt { background:#334155; }
        .btn-link { background:#0b1220; color:#93c5fd; border:1px solid #334155; text-decoration:none; display:inline-flex; align-items:center; }
        .log { white-space:pre-wrap; }
        .hint { font-size:12px; color:#94a3b8; margin-top:4px; }
        .tag { display:inline-block; font-size:12px; padding:3px 8px; border-radius:999px; background:#1e293b; color:#cbd5e1; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="card">
        <h1>Probador automático pantalla COM</h1>
        <p class="muted">Un solo flujo: detecta puerto, prueba perfiles compatibles y deja aplicado el mejor perfil base.</p>
        <div style="margin-top:8px;"><span class="tag">Modo recomendado: 1 línea · COM1 · 2400</span></div>
    </div>

    <div class="card">
        <div class="grid">
            <div class="field">
                <label for="linea_simple">Texto para mostrar</label>
                <input type="text" id="linea_simple" maxlength="40" placeholder="TOTAL 12500" value="TOTAL 12500">
                <div class="hint">En modo balanza se convierten a números y símbolos permitidos.</div>
            </div>
            <div class="field">
                <label for="tipo_display">Tipo de pantalla</label>
                <select id="tipo_display">
                    <option value="balanza" selected>Balanza / calculadora (numérica)</option>
                    <option value="texto">Cliente VFD (texto)</option>
                </select>
                <div class="hint">Si tiene luces TOTAL / PESO, elegí balanza.</div>
            </div>
            <div class="field">
                <label for="perfil_elegido">Perfil aplicado</label>
                <input type="text" id="perfil_elegido" value="(sin ejecutar)" readonly>
                <div class="hint">Se completa automáticamente al terminar el diagnóstico.</div>
            </div>
        </div>
        <div class="row" style="margin-top:10px;">
            <button type="button" id="btnAuto" onclick="ejecutarAutomatico()">Ejecutar diagnóstico automático</button>
            <button type="button" class="alt" onclick="reenviarUltimo()">Reenviar con perfil aplicado</button>
            <button type="button" class="alt" onclick="detenerAutomatico()">Detener</button>
            <a class="btn-link" href="config_servidor.php">Volver a configuración</a>
        </div>
        <div class="grid" style="margin-top:10px;">
            <div class="field">
                <label for="texto_marquesina">Texto marquesina (8 columnas)</label>
                <input type="text" id="texto_marquesina" maxlength="80" placeholder="BIENVENIDO" value="BIENVENIDO A CAJA">
                <div class="hint">Se desplaza de forma continua para validar lectura en pantalla.</div>
            </div>
            <div class="field">
                <label for="velocidad_marquesina">Velocidad (ms)</label>
                <input type="number" id="velocidad_marquesina" min="60" max="2000" step="20" value="180">
            </div>
            <div class="field">
                <label for="indicador_marquesina">Indicador LED</label>
                <select id="indicador_marquesina">
                    <option value="none" selected>Sin indicador</option>
                    <option value="total">TOTAL</option>
                    <option value="price">PRICE</option>
                    <option value="change">CHANGE</option>
                    <option value="collect">COLLECT</option>
                </select>
            </div>
        </div>
        <div class="row" style="margin-top:8px;">
            <button type="button" onclick="iniciarMarquesina()">Iniciar marquesina</button>
            <button type="button" class="alt" onclick="enviarTextoFijoBienvenida()">Enviar texto fijo</button>
            <button type="button" class="alt" onclick="detenerMarquesina()">Detener marquesina</button>
        </div>
    </div>

    <div class="card">
        <div class="grid">
            <div class="field">
                <label for="puerto">Puerto COM</label>
                <input list="listaPuertos" id="puerto" value="<?= htmlspecialchars($puertoDefault, ENT_QUOTES, 'UTF-8') ?>" placeholder="COM4">
                <datalist id="listaPuertos">
                    <?php foreach ($puertos as $p): ?>
                        <option value="<?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?>"></option>
                    <?php endforeach; ?>
                </datalist>
                <div class="hint">Detectados: <?= htmlspecialchars(count($puertos) ? implode(', ', $puertos) : 'ninguno', ENT_QUOTES, 'UTF-8') ?></div>
            </div>
            <div class="field">
                <label for="baudrate">Baudios</label>
                <input type="number" id="baudrate" min="1200" max="921600" step="1" value="<?= (int)$baudDefault ?>">
            </div>
            <div class="field">
                <label for="timeout_ms">Timeout (ms)</label>
                <input type="number" id="timeout_ms" min="100" max="5000" step="100" value="1200">
            </div>
        </div>
        <div class="hint">Opciones mínimas visibles. El resto se calcula solo durante el diagnóstico.</div>
    </div>

    <div class="card">
        <label for="salida">Resultado</label>
        <textarea id="salida" class="log" readonly>Listo. Presioná "Ejecutar diagnóstico automático".</textarea>
    </div>
</div>

<script>
var procesoActivo = false;
var perfilAplicado = null;
var marquesinaActiva = false;
var marquesinaTimer = null;
var marquesinaIndice = 0;
var marquesinaFuente = '';
var marquesinaPerfil = null;

function logLinea(txt) {
    var salida = document.getElementById('salida');
    if (!salida) return;
    salida.value = (salida.value ? salida.value + '\n' : '') + String(txt || '');
    salida.scrollTop = salida.scrollHeight;
}

function sinAcentos(str) {
    var s = String(str || '');
    try {
        return s.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
    } catch (e) {
        return s;
    }
}

function limpiarAsciiVisible(str) {
    var src = sinAcentos(String(str || '')).toUpperCase();
    var out = '';
    for (var i = 0; i < src.length; i++) {
        var c = src.charCodeAt(i);
        if (c >= 32 && c <= 126) {
            out += src.charAt(i);
        }
    }
    return out;
}

function textoAHex(texto) {
    var out = [];
    var src = String(texto || '');
    for (var i = 0; i < src.length; i++) {
        var code = src.charCodeAt(i) & 0xFF;
        out.push(code.toString(16).padStart(2, '0').toUpperCase());
    }
    return out.join(' ');
}

function construirHex1LineaConFin(texto, fin) {
    var t = limpiarAsciiVisible(texto || 'TOTAL 12345');
    var hex = textoAHex(t);
    var f = String(fin || 'CR').toUpperCase();
    if (f === 'CR') return [hex, '0D'].filter(Boolean).join(' ');
    if (f === 'LF') return [hex, '0A'].filter(Boolean).join(' ');
    if (f === 'CRLF') return [hex, '0D 0A'].filter(Boolean).join(' ');
    return hex;
}

function limpiarNumericoBalanza(str) {
    var src = sinAcentos(String(str || '')).toUpperCase();
    var out = '';
    for (var i = 0; i < src.length; i++) {
        var ch = src.charAt(i);
        if ((ch >= '0' && ch <= '9') || ch === ' ' || ch === '.' || ch === ',' || ch === '-') {
            out += ch;
        }
    }
    return out.trim();
}

function obtenerTipoDisplay() {
    return String((document.getElementById('tipo_display') || {}).value || 'balanza').toLowerCase();
}

function xorHexBytes(hex) {
    var parts = String(hex || '').trim().split(/\s+/).filter(Boolean);
    var acc = 0;
    for (var i = 0; i < parts.length; i++) {
        var n = parseInt(parts[i], 16);
        if (!isNaN(n)) acc = (acc ^ (n & 0xFF)) & 0xFF;
    }
    return acc.toString(16).toUpperCase().padStart(2, '0');
}

function construirMensajesBalanza(textoBase) {
    var limpio = limpiarNumericoBalanza(textoBase || '12345,67');
    if (!limpio) limpio = '12345,67';

    var soloDigitos = limpio.replace(/[^0-9]/g, '');
    if (!soloDigitos) soloDigitos = '123456';
    if (soloDigitos.length < 6) soloDigitos = soloDigitos.padStart(6, '0');
    soloDigitos = soloDigitos.slice(-6);

    var m1 = textoAHex(soloDigitos) + ' 0D';
    var m2Payload = textoAHex('P' + soloDigitos.slice(0, 3) + 'T' + soloDigitos.slice(3));
    var m2 = '02 ' + m2Payload + ' 03';
    var m3Payload = textoAHex('TOTAL ' + soloDigitos);
    var m3Core = '02 ' + m3Payload + ' 03';
    var m3 = m3Core + ' ' + xorHexBytes(m3Core);
    var m4 = '38 38 38 38 38 38 0D';

    return [m1, m2, m3, m4];
}

function limpiarTextoLed8(str) {
    var ancho = 8;
    var src = sinAcentos(String(str || '')).toUpperCase();
    var out = '';
    for (var i = 0; i < src.length; i++) {
        var ch = src.charAt(i);
        if (
            (ch >= 'A' && ch <= 'Z') ||
            (ch >= '0' && ch <= '9') ||
            ch === ' ' || ch === '.' || ch === ',' || ch === '-' || ch === '_' || ch === '/'
        ) {
            out += ch;
        }
    }
    out = out.replace(/\s+/g, ' ').trim();
    if (!out) out = 'BIENVENIDO';
    if (out.length > ancho) {
        out = out.slice(0, ancho);
    } else if (out.length < ancho) {
        out = out.padEnd(ancho, ' ');
    }
    return out;
}

function limpiarTextoLed8Ventana(str) {
    var ancho = 8;
    var src = sinAcentos(String(str || '')).toUpperCase();
    var out = '';
    for (var i = 0; i < src.length; i++) {
        var ch = src.charAt(i);
        if (
            (ch >= 'A' && ch <= 'Z') ||
            (ch >= '0' && ch <= '9') ||
            ch === ' ' || ch === '.' || ch === ',' || ch === '-' || ch === '_' || ch === '/'
        ) {
            out += ch;
        } else {
            out += ' ';
        }
    }
    if (out.length > ancho) {
        out = out.slice(0, ancho);
    } else if (out.length < ancho) {
        out = out.padEnd(ancho, ' ');
    }
    return out;
}

function construirMensajesLed8(textoBase) {
    var txt = limpiarTextoLed8(textoBase);
    var txtHex = textoAHex(txt);

    // Modo compatibilidad EXE: texto plano + CR (sin ESC)
    var base = txtHex + ' 0D';
    return [base];
}

function construirMensajesLed8Demo(textoBase) {
    var mensajes = construirMensajesLed8(textoBase);
    var testSegHex = textoAHex('8.8.8.8.8.8.8.8');
    var segTest = '0C 1B 73 34 1B 51 41 ' + testSegHex + ' 0D';
    return mensajes.concat([segTest]);
}

function construirMensajesCuora() {
    return ['00 17 17', '00 02 02', '00 01 01'];
}

function indicadorLed8Comando(indicador) {
    var key = String(indicador || 'none').toLowerCase();
    if (key === 'price') return '31';
    if (key === 'total') return '32';
    if (key === 'collect') return '33';
    if (key === 'change') return '34';
    return '';
}

function construirFrameLed8Texto(textoLed, indicador) {
    var limpio = limpiarTextoLed8Ventana(textoLed);
    return textoAHex(limpio);
}

function construirMensajesTexto(textoBase) {
    var t = limpiarAsciiVisible(textoBase || 'TOTAL 12345');
    if (!t) t = 'TOTAL 12345';
    return [
        construirHex1LineaConFin(t, 'CR'),
        construirHex1LineaConFin(t, 'CRLF'),
        construirHex1LineaConFin(t, 'RAW')
    ];
}

function analizarDetallePuerto(detalle) {
    var d = String(detalle || '').toLowerCase();
    if (!d) return 'sin_detalle';
    if (/access|denied|denegado|in use|ocupad|permiso|cannot access|cannot open|unauthorized/.test(d)) return 'ocupado';
    if (/cannot find|no se encuentra|no existe|does not exist|inexistente|not found|port name/.test(d)) return 'inexistente';
    if (/timeout|tiempo de espera|timed out/.test(d)) return 'timeout';
    if (/error|exception|invalidoperation|ioexception/.test(d)) return 'error';
    return 'ok';
}

function puntajeResultado(diagnostico, bytesRx, puerto, baudrate) {
    if (diagnostico === 'ok') return bytesRx > 0 ? 100 : 80;
    if (diagnostico === 'sin_detalle') return bytesRx > 0 ? 70 : 60;
    if (diagnostico === 'timeout') return 30;
    if (diagnostico === 'inexistente') return 10;
    if (diagnostico === 'ocupado') return 0;
    var base = 20;
    if (String(puerto || '').toUpperCase() === 'COM1') base += 3;
    if (Number(baudrate || 0) === 9600) base += 2;
    return base;
}

function puertosDetectadosDesdeUI() {
    var out = [];
    var list = document.getElementById('listaPuertos');
    if (!list) return out;
    var options = list.querySelectorAll('option');
    for (var i = 0; i < options.length; i++) {
        var v = String(options[i].value || '').trim().toUpperCase();
        if (v && out.indexOf(v) === -1) out.push(v);
    }
    return out;
}

async function ejecutarDebugPuerto(puerto, baudrate, timeoutMs, sendHex) {
    var perfil = arguments[4] || {};
    var response = await fetch('api_caja.php?action=debug_puerto', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            puerto: puerto,
            baudrate: baudrate,
            timeout_ms: timeoutMs,
            data_bits: perfil.data_bits || 8,
            parity: perfil.parity || 'none',
            stop_bits: perfil.stop_bits || '1',
            handshake: perfil.handshake || 'none',
            dtr_enable: !!perfil.dtr_enable,
            rts_enable: !!perfil.rts_enable,
            pre_send_delay_ms: perfil.pre_send_delay_ms || 250,
            inter_byte_delay_ms: perfil.inter_byte_delay_ms || 25,
            repeat_count: perfil.repeat_count || 1,
            repeat_delay_ms: perfil.repeat_delay_ms || 120,
            send_hex: sendHex
        })
    });
    var raw = await response.text();
    var parsed = null;
    try {
        parsed = JSON.parse(raw);
    } catch (e) {
        parsed = {
            success: false,
            error: 'Respuesta no JSON de api_caja.php',
            _status: response.status,
            _raw: raw
        };
    }
    if (typeof parsed._status === 'undefined') {
        parsed._status = response.status;
    }
    return parsed;
}

async function ejecutarDebugPuertoConTimeout(puerto, baudrate, timeoutMs, sendHex, perfil) {
    return await ejecutarDebugPuerto(puerto, baudrate, timeoutMs, sendHex, perfil || {});
}

function textoEstadoDiagnostico(diag) {
    if (diag === 'ocupado') return 'Puerto ocupado';
    if (diag === 'inexistente') return 'Puerto inexistente';
    if (diag === 'timeout') return 'Timeout';
    if (diag === 'error') return 'Error';
    if (diag === 'sin_detalle') return 'Sin detalle';
    return 'OK';
}

async function detectarPuertoAutomatico(textoHex) {
    var timeoutMs = parseInt((document.getElementById('timeout_ms') || {}).value || '1200', 10);
    var puertoPreferido = String(((document.getElementById('puerto') || {}).value || '').trim().toUpperCase());
    var baudConfigurado = parseInt((document.getElementById('baudrate') || {}).value || '2400', 10);
    var tipo = obtenerTipoDisplay();
    if (!puertoPreferido) return null;
    if (tipo === 'balanza') {
        baudConfigurado = 2400;
        var baudElFix = document.getElementById('baudrate');
        if (baudElFix) baudElFix.value = '2400';
    }

    var perfilBase = {
        data_bits: tipo === 'balanza' ? 8 : 8,
        parity: tipo === 'balanza' ? 'none' : 'none',
        stop_bits: '1',
        handshake: 'none',
        dtr_enable: false,
        rts_enable: false,
        pre_send_delay_ms: 220,
        inter_byte_delay_ms: 15,
        repeat_count: 1,
        repeat_delay_ms: 0
    };

    if (!procesoActivo) return null;
    logLinea('Probando puerto configurado ' + puertoPreferido + ' @ ' + baudConfigurado + '...');

    try {
        var data = await ejecutarDebugPuerto(puertoPreferido, baudConfigurado, timeoutMs, textoHex, perfilBase);
        if (!data.success || !data.data) {
            logLinea('  -> Error API');
            return null;
        }

        var d = data.data;
        var diag = analizarDetallePuerto(d.detalle || '');
        var bytesRx = parseInt(d.bytes_recibidos || 0, 10);
        logLinea('  -> ' + textoEstadoDiagnostico(diag) + ' · RX=' + bytesRx);
        if (!(diag === 'ok' || diag === 'sin_detalle')) return null;

        return {
            puerto: puertoPreferido,
            baudrate: baudConfigurado,
            bytesRx: bytesRx,
            detalle: String(d.detalle || ''),
            diagnostico: diag,
            puntaje: puntajeResultado(diag, bytesRx, puertoPreferido, baudConfigurado)
        };
    } catch (e) {
        logLinea('  -> Error de conexión con api_caja.php');
        return null;
    }
}

function limpiarLineaHex() {
    return textoAHex('                                        ') + ' 0D';
}

async function enviarConPerfil(perfil, texto) {
    var puerto = String(((document.getElementById('puerto') || {}).value || '').trim().toUpperCase());
    var baudrate = parseInt((document.getElementById('baudrate') || {}).value || '9600', 10);
    var timeoutMs = parseInt((document.getElementById('timeout_ms') || {}).value || '1200', 10);
    var tipo = obtenerTipoDisplay();
    var textoFinal = (tipo === 'balanza')
        ? (limpiarNumericoBalanza(texto || '12345,67') || '12345,67')
        : limpiarAsciiVisible(texto || 'TOTAL 12345');

    await ejecutarDebugPuerto(puerto, baudrate, timeoutMs, limpiarLineaHex(), perfil);
    await new Promise(function (resolve) { setTimeout(resolve, 140); });

    var mensajeHex = (tipo === 'balanza')
        ? (textoAHex(textoFinal.replace(/\s+/g, ' ')) + ((perfil.fin || 'CR') === 'RAW' ? '' : ((perfil.fin || 'CR') === 'CRLF' ? ' 0D 0A' : ' 0D')))
        : construirHex1LineaConFin(textoFinal, perfil.fin || 'CR');
    return await ejecutarDebugPuerto(puerto, baudrate, timeoutMs, mensajeHex, perfil);
}

async function enviarHexConPerfil(perfil, hex, limpiarAntes) {
    var puerto = String(((document.getElementById('puerto') || {}).value || '').trim().toUpperCase());
    var baudrate = parseInt((document.getElementById('baudrate') || {}).value || '9600', 10);
    var timeoutMs = parseInt((document.getElementById('timeout_ms') || {}).value || '1200', 10);
    var hacerLimpieza = (limpiarAntes !== false);

    if (hacerLimpieza) {
        await ejecutarDebugPuerto(puerto, baudrate, timeoutMs, limpiarLineaHex(), perfil);
        await new Promise(function (resolve) { setTimeout(resolve, 120); });
    }
    return await ejecutarDebugPuerto(puerto, baudrate, timeoutMs, hex, perfil);
}

async function barridoFinalForzado(texto) {
    var tipo = obtenerTipoDisplay();
    var mensajes = (tipo === 'balanza') ? construirMensajesLed8(texto) : construirMensajesTexto(texto);
    var perfiles = (tipo === 'balanza')
        ? [
            { nombre: 'LED8 2400', data_bits: 8, parity: 'none', stop_bits: '1', handshake: 'none', dtr_enable: false, rts_enable: false, fin: 'CR', pre_send_delay_ms: 260, inter_byte_delay_ms: 18, repeat_count: 1, repeat_delay_ms: 0, baudrate_forzado: 2400 }
        ]
        : [
            { nombre: '7E1', data_bits: 7, parity: 'even', stop_bits: '1', handshake: 'none', dtr_enable: false, rts_enable: false, fin: 'CR', pre_send_delay_ms: 260, inter_byte_delay_ms: 30, repeat_count: 2, repeat_delay_ms: 130 },
            { nombre: '8N1', data_bits: 8, parity: 'none', stop_bits: '1', handshake: 'none', dtr_enable: false, rts_enable: false, fin: 'CR', pre_send_delay_ms: 220, inter_byte_delay_ms: 22, repeat_count: 2, repeat_delay_ms: 120 }
        ];

    logLinea('Barrido final forzado (para evitar pantalla en blanco)...');
    for (var p = 0; p < perfiles.length; p++) {
        for (var v = 0; v < mensajes.length; v++) {
            if (!procesoActivo) return;
            var perf = Object.assign({}, perfiles[p]);
            logLinea('  -> ' + perfiles[p].nombre + ' + trama ' + (v + 1));
            await enviarHexConPerfil(perf, mensajes[v]);
            await new Promise(function (resolve) { setTimeout(resolve, 240); });
        }
    }
}

function detenerAutomatico() {
    procesoActivo = false;
    detenerMarquesina(false);
    logLinea('Proceso detenido por usuario.');
}

function obtenerPerfilLed8Base() {
    return {
        nombre: 'LED8 2400',
        data_bits: 8,
        parity: 'none',
        stop_bits: '1',
        handshake: 'none',
        dtr_enable: false,
        rts_enable: false,
        fin: 'CR',
        pre_send_delay_ms: 260,
        inter_byte_delay_ms: 18,
        repeat_count: 1,
        repeat_delay_ms: 0,
        baudrate_forzado: 2400
    };
}

function obtenerPerfilLed8Fijo() {
    return {
        nombre: 'LED8 2400 fijo',
        data_bits: 8,
        parity: 'none',
        stop_bits: '1',
        handshake: 'none',
        dtr_enable: false,
        rts_enable: false,
        fin: 'RAW',
        pre_send_delay_ms: 0,
        inter_byte_delay_ms: 0,
        repeat_count: 1,
        repeat_delay_ms: 0,
        baudrate_forzado: 2400
    };
}

async function pasoMarquesina() {
    if (!marquesinaActiva) return;
    var ancho = 8;
    var velocidad = parseInt((document.getElementById('velocidad_marquesina') || {}).value || '180', 10);
    if (isNaN(velocidad) || velocidad < 60) velocidad = 60;
    if (velocidad > 2000) velocidad = 2000;

    if (!marquesinaFuente) {
        marquesinaFuente = '   BALMANZ   ';
    }

    var indicador = 'none';
    var fuente = marquesinaFuente;
    if (fuente.length < ancho) fuente = fuente.padEnd(ancho, ' ');
    var cinta = fuente + '   ';
    var loop = cinta + cinta;
    var start = marquesinaIndice % cinta.length;
    var ventana = loop.substr(start, ancho);
    var frame = construirFrameLed8Texto(ventana, indicador);

    try {
        var puerto = String(((document.getElementById('puerto') || {}).value || '').trim().toUpperCase());
        var baudrate = parseInt((document.getElementById('baudrate') || {}).value || '2400', 10);
        var perfil = (marquesinaPerfil || obtenerPerfilLed8Fijo());
        await ejecutarDebugPuertoConTimeout(puerto, baudrate, 90, frame, perfil);
    } catch (e) {
        logLinea('Marquesina: error de envío.');
    }

    marquesinaIndice = (marquesinaIndice + 1) % cinta.length;
    if (!marquesinaActiva) return;
    marquesinaTimer = setTimeout(pasoMarquesina, velocidad);
}

function iniciarMarquesina() {
    if (marquesinaActiva) return;
    aplicarConfigFijaLed8();
    var tipo = obtenerTipoDisplay();
    if (tipo !== 'balanza') {
        logLinea('Marquesina disponible en modo balanza/LED8.');
        return;
    }

    var texto = String((document.getElementById('texto_marquesina') || {}).value || '').trim();
    if (!texto) texto = 'BALMANZ CAJA';
    texto = sinAcentos(texto).toUpperCase();
    texto = texto.replace(/[^A-Z0-9 .\-_/]/g, ' ');
    texto = texto.replace(/\s+/g, ' ').trim();
    if (!texto) texto = 'BALMANZ CAJA';

    marquesinaFuente = '   ' + texto + '   ';
    marquesinaIndice = 0;
    marquesinaPerfil = obtenerPerfilLed8Fijo();
    if (marquesinaPerfil.baudrate_forzado) {
        var baudEl = document.getElementById('baudrate');
        if (baudEl) baudEl.value = String(marquesinaPerfil.baudrate_forzado);
    }

    marquesinaActiva = true;
    logLinea('Marquesina iniciada.');
    pasoMarquesina();
}

async function enviarTextoFijoBienvenida() {
    detenerMarquesina(false);
    aplicarConfigFijaLed8();
    var tipo = obtenerTipoDisplay();
    if (tipo !== 'balanza') {
        logLinea('Texto fijo LED8 disponible en modo balanza.');
        return;
    }

    var texto = String((document.getElementById('texto_marquesina') || {}).value || '').trim();
    if (!texto) texto = 'BIENVENIDO A CAJA';
    texto = sinAcentos(texto).toUpperCase();
    texto = texto.replace(/[^A-Z0-9 .\-_/]/g, ' ');
    texto = texto.replace(/\s+/g, ' ').trim();
    if (!texto) texto = 'BIENVENIDO A CAJA';

    var perfil = obtenerPerfilLed8Fijo();
    var frame = textoAHex(limpiarTextoLed8(texto));
    try {
        await enviarHexConPerfil(perfil, frame, false);
        logLinea('Texto fijo enviado: ' + limpiarTextoLed8(texto));
    } catch (e) {
        logLinea('Error enviando texto fijo.');
    }
}

function detenerMarquesina(loggear) {
    if (marquesinaTimer) {
        clearTimeout(marquesinaTimer);
        marquesinaTimer = null;
    }
    var estaba = marquesinaActiva;
    marquesinaActiva = false;
    if (loggear !== false && estaba) {
        logLinea('Marquesina detenida.');
    }
}

function aplicarConfigFijaLed8() {
    var tipo = obtenerTipoDisplay();
    if (tipo !== 'balanza') return;
    var puertoEl = document.getElementById('puerto');
    var baudEl = document.getElementById('baudrate');
    if (puertoEl) puertoEl.value = 'COM1';
    if (baudEl) baudEl.value = '2400';
}

function perfilToLabel(perfil) {
    var flags = [];
    if (perfil.dtr_enable) flags.push('DTR');
    if (perfil.rts_enable) flags.push('RTS');
    return (perfil.nombre || 'Perfil') + ' [' + perfil.data_bits + String(perfil.parity || 'none').toUpperCase().charAt(0) + perfil.stop_bits + ', ' + String(perfil.handshake || 'none') + ', ' + (perfil.fin || 'CR') + (flags.length ? ', ' + flags.join('+') : '') + ']';
}

async function ejecutarAutomatico() {
    if (procesoActivo) return;
    procesoActivo = true;

    var salida = document.getElementById('salida');
    var perfilEl = document.getElementById('perfil_elegido');
    var btn = document.getElementById('btnAuto');
    var tipo = obtenerTipoDisplay();
    aplicarConfigFijaLed8();
    var texto = (document.getElementById('linea_simple') || {}).value || 'TOTAL 12500';
    texto = (tipo === 'balanza') ? (limpiarNumericoBalanza(texto) || '12345,67') : limpiarAsciiVisible(texto);
    if (salida) salida.value = '';
    if (btn) btn.disabled = true;

    logLinea('1/3 Validando puerto configurado...');
    var probe = (tipo === 'balanza') ? '1B 51 41 31 32 33 34 35 36 37 38 0D' : construirHex1LineaConFin('TEST PUERTO', 'CR');
    var candidato = await detectarPuertoAutomatico(probe);
    if (!procesoActivo) {
        if (btn) btn.disabled = false;
        return;
    }

    if (!candidato) {
        var pCfg = String(((document.getElementById('puerto') || {}).value || 'COM1').trim().toUpperCase());
        candidato = { puerto: pCfg || 'COM1', baudrate: 2400, diagnostico: 'fallback' };
        logLinea('No hubo respuesta clara. Se mantiene configuración fija: ' + candidato.puerto + ' @ 2400.');
    }

    var puertoEl = document.getElementById('puerto');
    var baudEl = document.getElementById('baudrate');
    if (puertoEl) puertoEl.value = candidato.puerto;
    if (baudEl) baudEl.value = String(candidato.baudrate);
    logLinea('Puerto detectado: ' + candidato.puerto + ' @ ' + candidato.baudrate + '.');

    var perfiles = (tipo === 'balanza')
        ? [
            { nombre: 'P1 LED8 2400', data_bits: 8, parity: 'none', stop_bits: '1', handshake: 'none', dtr_enable: false, rts_enable: false, fin: 'CR', pre_send_delay_ms: 260, inter_byte_delay_ms: 18, repeat_count: 1, repeat_delay_ms: 0, baudrate_forzado: 2400 }
        ]
        : [
            { nombre: 'P1 texto 7E1', data_bits: 7, parity: 'even', stop_bits: '1', handshake: 'none', dtr_enable: false, rts_enable: false, fin: 'CR', pre_send_delay_ms: 260, inter_byte_delay_ms: 30, repeat_count: 2, repeat_delay_ms: 130 },
            { nombre: 'P2 texto CRLF', data_bits: 7, parity: 'even', stop_bits: '1', handshake: 'none', dtr_enable: false, rts_enable: false, fin: 'CRLF', pre_send_delay_ms: 260, inter_byte_delay_ms: 30, repeat_count: 2, repeat_delay_ms: 130 },
            { nombre: 'P3 texto 8N1', data_bits: 8, parity: 'none', stop_bits: '1', handshake: 'none', dtr_enable: false, rts_enable: false, fin: 'CR', pre_send_delay_ms: 220, inter_byte_delay_ms: 22, repeat_count: 2, repeat_delay_ms: 120 }
        ];

    logLinea('2/3 Probando perfiles automáticos (mirá la pantalla física)...');
    var mejorPerfil = null;
    var mejorPuntaje = -1;
    var mensajes = (tipo === 'balanza') ? construirMensajesLed8(texto) : construirMensajesTexto(texto);
    for (var i = 0; i < perfiles.length; i++) {
        if (!procesoActivo) break;
        var p = perfiles[i];
        var baudOriginal = parseInt((document.getElementById('baudrate') || {}).value || '9600', 10);
        if (p.baudrate_forzado && baudEl) baudEl.value = String(p.baudrate_forzado);
        logLinea('  - Enviando ' + p.nombre + '...');
        var acumulado = 0;
        var ultimo = null;
        var mensajesPerfil = p.usa_cuora ? construirMensajesCuora() : mensajes;
        for (var m = 0; m < mensajesPerfil.length; m++) {
            if (!procesoActivo) break;
            ultimo = await enviarHexConPerfil(p, mensajesPerfil[m]);
            if (ultimo && ultimo.success && ultimo.data) {
                var d2 = analizarDetallePuerto(ultimo.data.detalle || '');
                acumulado += puntajeResultado(d2, parseInt(ultimo.data.bytes_recibidos || 0, 10), candidato.puerto, candidato.baudrate);
            }
            await new Promise(function (resolve) { setTimeout(resolve, 180); });
        }
        var puntaje = 0;
        if (ultimo && ultimo.success && ultimo.data) {
            var diag = analizarDetallePuerto(ultimo.data.detalle || '');
            puntaje = puntajeResultado(diag, parseInt(ultimo.data.bytes_recibidos || 0, 10), candidato.puerto, candidato.baudrate);
            puntaje += acumulado;
            logLinea('    ' + textoEstadoDiagnostico(diag) + ' · RX=' + (ultimo.data.bytes_recibidos || 0));
        } else {
            logLinea('    Error en envío');
        }
        if (puntaje > mejorPuntaje) {
            mejorPuntaje = puntaje;
            mejorPerfil = p;
        }
        if (baudEl) baudEl.value = String(baudOriginal);
        await new Promise(function (resolve) { setTimeout(resolve, 900); });
    }

    if (!procesoActivo) {
        if (btn) btn.disabled = false;
        return;
    }

    if (!mejorPerfil) mejorPerfil = perfiles[0];
    perfilAplicado = mejorPerfil;
    if (perfilEl) perfilEl.value = perfilToLabel(mejorPerfil);
    if (mejorPerfil.baudrate_forzado && baudEl) baudEl.value = String(mejorPerfil.baudrate_forzado);

    logLinea('3/3 Aplicando perfil final y reenviando...');
    var finalResp = null;
    var mensajesFinales = mejorPerfil.usa_cuora ? construirMensajesCuora() : mensajes;
    for (var z = 0; z < mensajesFinales.length; z++) {
        finalResp = await enviarHexConPerfil(mejorPerfil, mensajesFinales[z]);
        await new Promise(function (resolve) { setTimeout(resolve, 180); });
    }
    if (finalResp && finalResp.success && finalResp.data) {
        logLinea('Listo: ' + perfilToLabel(mejorPerfil));
        logLinea('Detalle: ' + (finalResp.data.detalle || 'sin detalle'));
    } else {
        logLinea('Perfil elegido: ' + perfilToLabel(mejorPerfil));
        logLinea('No se pudo confirmar respuesta API, pero el envío se intentó igual.');
    }

    if (procesoActivo) {
        await barridoFinalForzado(texto);
    }

    procesoActivo = false;
    if (btn) btn.disabled = false;
}

async function reenviarUltimo() {
    var texto = (document.getElementById('linea_simple') || {}).value || 'TOTAL 12500';
    var tipo = obtenerTipoDisplay();
    aplicarConfigFijaLed8();
    texto = (tipo === 'balanza') ? (limpiarNumericoBalanza(texto) || '12345,67') : limpiarAsciiVisible(texto);
    if (!perfilAplicado) {
        logLinea('Primero ejecutá el diagnóstico automático para definir un perfil.');
        return;
    }
    logLinea('Reenviando con perfil aplicado...');
    var mensajes = perfilAplicado.usa_cuora ? construirMensajesCuora() : ((tipo === 'balanza') ? construirMensajesLed8(texto) : construirMensajesTexto(texto));
    if (perfilAplicado.baudrate_forzado) {
        var baudEl = document.getElementById('baudrate');
        if (baudEl) baudEl.value = String(perfilAplicado.baudrate_forzado);
    }
    for (var i = 0; i < mensajes.length; i++) {
        await enviarHexConPerfil(perfilAplicado, mensajes[i]);
    }
    logLinea('Reenvío completo.');
}

var tipoDisplayEl = document.getElementById('tipo_display');
if (tipoDisplayEl) {
    tipoDisplayEl.addEventListener('change', function () {
        aplicarConfigFijaLed8();
    });
}

aplicarConfigFijaLed8();
</script>
</body>
</html>
