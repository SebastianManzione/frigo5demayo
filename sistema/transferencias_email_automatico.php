<?php

require_once dirname(__DIR__) . '/config_db_runtime.php';
require_once __DIR__ . '/clases/transferencias_email.php';

function transferAutoStatePath(): string
{
    return __DIR__ . '/cache/transfer_auto_state.json';
}

function transferAutoLockPath(): string
{
    return __DIR__ . '/cache/transfer_auto_import.lock';
}

function transferAutoReadState(): array
{
    $path = transferAutoStatePath();
    if (!is_file($path)) {
        return [];
    }
    $raw = @file_get_contents($path);
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function transferAutoWriteState(array $state): void
{
    $path = transferAutoStatePath();
    $dir = dirname($path);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    @file_put_contents($path, json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

if (isset($_GET['action'])) {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $rolActualApi = (int)($_SESSION['login']['rol'] ?? 0);

    header('Content-Type: application/json; charset=utf-8');

    if ($rolActualApi === 5 || $rolActualApi === 0) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'Acceso restringido'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }

    try {
        $pdo = frigoDbRuntimePdo();
        transferenciasEmailEnsureTable($pdo);
        transferenciasPendientesEnsureObjects($pdo);

        $action = trim((string)($_GET['action'] ?? 'status'));

        if ($action === 'status') {
            $maxId = (int)($pdo->query("SELECT COALESCE(MAX(id_transferencia_pendiente), 0) FROM transferencias_pendientes WHERE origen_notificacion = 'imap'")->fetchColumn() ?: 0);
            $cooldown = transferenciasEmailCooldownMessage();
            $state = transferAutoReadState();

            echo json_encode([
                'ok' => true,
                'max_id' => $maxId,
                'cooldown' => $cooldown,
                'last_import_at' => (int)($state['last_import_at'] ?? 0),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit();
        }

        if ($action === 'poll') {
            @set_time_limit(25);

            $sinceId = max(0, (int)($_GET['since_id'] ?? 0));
            $forceImport = ((int)($_GET['force'] ?? 0) === 1);
            $cfgImap = transferenciasEmailConfig();
            $limitImport = max(1, min(30, (int)($cfgImap['default_limit'] ?? 15)));

            $import = ['read' => 0, 'saved' => 0];
            $importAttempted = false;
            $importSkipped = '';
            $minImportSeconds = 3;
            $state = transferAutoReadState();
            $lastImportAt = (int)($state['last_import_at'] ?? 0);
            $now = time();
            $canImport = $forceImport || (($now - $lastImportAt) >= $minImportSeconds);

            if ($canImport) {
                $importAttempted = true;
                $lockPath = transferAutoLockPath();
                $lockDir = dirname($lockPath);
                if (!is_dir($lockDir)) {
                    @mkdir($lockDir, 0755, true);
                }

                $lockFp = @fopen($lockPath, 'c+');
                if ($lockFp && @flock($lockFp, LOCK_EX | LOCK_NB)) {
                    try {
                        $import = transferenciasEmailImport($pdo, $cfgImap, $limitImport, true, false);
                        $state['last_import_at'] = time();
                        $state['last_import_ok'] = true;
                        $state['last_import_error'] = '';
                        $state['last_import_read'] = (int)($import['read'] ?? 0);
                        $state['last_import_saved'] = (int)($import['saved'] ?? 0);
                        transferAutoWriteState($state);
                    } catch (Throwable $e) {
                        $state['last_import_at'] = time();
                        $state['last_import_ok'] = false;
                        $state['last_import_error'] = $e->getMessage();
                        transferAutoWriteState($state);
                        throw $e;
                    } finally {
                        @flock($lockFp, LOCK_UN);
                        @fclose($lockFp);
                    }
                } else {
                    if ($lockFp) {
                        @fclose($lockFp);
                    }
                    $importSkipped = 'import_in_progress';
                }
            } else {
                $importSkipped = 'throttled';
            }

            $stmt = $pdo->prepare("SELECT
                    id_transferencia_pendiente,
                    fuente,
                    subfuente,
                    fecha_notificacion,
                    monto,
                    moneda,
                    referencia,
                    ordenante_nombre,
                    ordenante_email,
                    asunto,
                    detalle
                FROM transferencias_pendientes
                WHERE origen_notificacion = 'imap'
                  AND id_transferencia_pendiente > :sinceId
                ORDER BY id_transferencia_pendiente ASC
                LIMIT 50");
            $stmt->execute([':sinceId' => $sinceId]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // Si el navegador quedó con un lastId viejo después de una limpieza o reinicio,
            // la importación puede traer filas nuevas pero esta consulta incremental no devolver nada.
            // En ese caso devolvemos las últimas transferencias recién importadas para re-sincronizar la UI.
            if (empty($rows) && $importAttempted && (int)($import['saved'] ?? 0) > 0) {
                $limitRows = max(1, min(50, (int)($import['saved'] ?? 0)));
                $stmtRecent = $pdo->prepare("SELECT
                        id_transferencia_pendiente,
                        fuente,
                        subfuente,
                        fecha_notificacion,
                        monto,
                        moneda,
                        referencia,
                        ordenante_nombre,
                        ordenante_email,
                        asunto,
                        detalle
                    FROM transferencias_pendientes
                    WHERE origen_notificacion = 'imap'
                    ORDER BY id_transferencia_pendiente DESC
                    LIMIT $limitRows");
                $stmtRecent->execute();
                $rows = array_reverse($stmtRecent->fetchAll(PDO::FETCH_ASSOC) ?: []);
            }

            $maxId = $sinceId;
            foreach ($rows as $row) {
                $idTmp = (int)($row['id_transferencia_pendiente'] ?? 0);
                if ($idTmp > $maxId) {
                    $maxId = $idTmp;
                }
            }

            $maxIdDb = (int)($pdo->query("SELECT COALESCE(MAX(id_transferencia_pendiente), 0) FROM transferencias_pendientes WHERE origen_notificacion = 'imap'")->fetchColumn() ?: 0);
            if ($maxIdDb > $maxId) {
                $maxId = $maxIdDb;
            }

            echo json_encode([
                'ok' => true,
                'import_read' => (int)($import['read'] ?? 0),
                'import_saved' => (int)($import['saved'] ?? 0),
                'import_attempted' => $importAttempted,
                'import_skipped' => $importSkipped,
                'last_import_at' => (int)($state['last_import_at'] ?? 0),
                'new_rows' => $rows,
                'last_id' => $maxId,
                'cooldown' => transferenciasEmailCooldownMessage(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit();
        }

        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Accion no soportada'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    } catch (Throwable $e) {
        http_response_code(500);
        echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }
}

include('includes.php');

$rolActual = (int)($_SESSION['login']['rol'] ?? 0);
if ($rolActual === 5) {
    alertar('Esta seccion es solo para administracion', 'warning');
    redireccionarLento('cajero');
    exit();
}
?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-8">
                    <h1 class="m-0">Transferencias Email Automatico</h1>
                </div>
                <div class="col-sm-4">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index">Inicio</a></li>
                        <li class="breadcrumb-item"><a href="transferencias_email">Transferencias</a></li>
                        <li class="breadcrumb-item active">Automatico</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row mb-3">
                <div class="col-lg-8">
                    <div class="card card-outline card-primary">
                        <div class="card-header">
                            <h3 class="card-title">Monitor en vivo</h3>
                        </div>
                        <div class="card-body">
                            <div class="form-row align-items-end">
                                <div class="col-md-3">
                                    <label>Intervalo (seg)</label>
                                    <select id="pollInterval" class="form-control">
                                        <option value="3">3</option>
                                        <option value="5">5</option>
                                        <option value="10">10</option>
                                        <option value="15">15</option>
                                        <option value="20">20</option>
                                        <option value="30">30</option>
                                        <option value="60">60</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <div class="custom-control custom-switch mt-4">
                                        <input type="checkbox" class="custom-control-input" id="voiceEnabled" checked>
                                        <label class="custom-control-label" for="voiceEnabled">Voz activa</label>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <label>Voz</label>
                                    <select id="voiceSelect" class="form-control"></select>
                                </div>
                                <div class="col-md-3 text-right">
                                    <button type="button" id="btnStart" class="btn btn-success"><i class="fas fa-play"></i> Iniciar</button>
                                    <button type="button" id="btnStop" class="btn btn-danger" disabled><i class="fas fa-stop"></i> Detener</button>
                                </div>
                            </div>
                            <hr>
                            <div class="d-flex align-items-center" style="gap:12px;">
                                <span id="estadoBadge" class="badge badge-secondary">Detenido</span>
                                <small id="estadoTexto" class="text-muted">Sin monitoreo activo</small>
                            </div>
                            <div class="mt-2">
                                <small id="imapMeta" class="text-muted d-block">Ultima importacion IMAP: -</small>
                                <small id="nextPollMeta" class="text-muted d-block">Proxima consulta: -</small>
                            </div>
                            <div id="cooldownMsg" class="alert alert-warning mt-3 d-none"></div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4">
                    <div class="card card-outline card-info">
                        <div class="card-header"><h3 class="card-title">Accesos</h3></div>
                        <div class="card-body">
                            <a href="transferencias_email" class="btn btn-outline-primary btn-block mb-2">Ver gestion completa</a>
                            <button type="button" class="btn btn-outline-secondary btn-block" id="btnPollNow">Importar ahora</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-outline card-warning">
                <div class="card-header">
                    <h3 class="card-title">Ultimas detectadas en vivo</h3>
                </div>
                <div class="card-body" style="max-height: 65vh; overflow-y: auto;">
                    <div id="streamList" class="timeline"></div>
                    <div id="streamEmpty" class="text-muted">Aun no se detectaron nuevas transferencias.</div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
(function () {
    const apiBase = 'transferencias_email_automatico.php';
    const pollIntervalEl = document.getElementById('pollInterval');
    const voiceEnabledEl = document.getElementById('voiceEnabled');
    const voiceSelectEl = document.getElementById('voiceSelect');
    const btnStart = document.getElementById('btnStart');
    const btnStop = document.getElementById('btnStop');
    const btnPollNow = document.getElementById('btnPollNow');
    const estadoBadge = document.getElementById('estadoBadge');
    const estadoTexto = document.getElementById('estadoTexto');
    const imapMeta = document.getElementById('imapMeta');
    const nextPollMeta = document.getElementById('nextPollMeta');
    const cooldownMsg = document.getElementById('cooldownMsg');
    const streamList = document.getElementById('streamList');
    const streamEmpty = document.getElementById('streamEmpty');

    let running = false;
    let timerId = null;
    let lastId = 0;
    let speechQueue = [];
    let speaking = false;
    let voices = [];
    let pollInFlight = false;
    let nextPollAt = 0;

    function fmtDateTimeFromTs(tsSec) {
        if (!tsSec || Number(tsSec) <= 0) {
            return '-';
        }
        const d = new Date(Number(tsSec) * 1000);
        return d.toLocaleString('es-AR');
    }

    function renderNextPollMeta() {
        if (!running || !nextPollAt) {
            nextPollMeta.textContent = 'Proxima consulta: -';
            return;
        }
        const leftMs = Math.max(0, nextPollAt - Date.now());
        const leftSec = Math.ceil(leftMs / 1000);
        nextPollMeta.textContent = 'Proxima consulta en: ' + leftSec + 's';
    }

    function fmtMoney(v) {
        const n = Number(v || 0);
        return n.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function setStatus(active, text, badgeClass) {
        estadoBadge.className = 'badge ' + badgeClass;
        estadoBadge.textContent = active ? 'Activo' : 'Detenido';
        estadoTexto.textContent = text;
    }

    function setCooldown(text) {
        if (text && String(text).trim() !== '') {
            cooldownMsg.classList.remove('d-none');
            cooldownMsg.textContent = text;
        } else {
            cooldownMsg.classList.add('d-none');
            cooldownMsg.textContent = '';
        }
    }

    function sanitize(s) {
        return String(s || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function labelFuente(f) {
        const v = String(f || '').toLowerCase();
        if (v === 'cuenta_dni') return 'Cuenta DNI';
        if (v === 'mercadopago') return 'MercadoPago';
        if (v === 'email') return 'Email';
        return v || 'Origen';
    }

    function buildSpeechText(row) {
        const fuente = labelFuente(row.fuente);
        const montoTxt = row.monto ? (' total ' + fmtMoney(row.monto) + ' pesos') : ' sin monto informado';
        return 'Transferencia recibida. ' + fuente + '.' + montoTxt + '.';
    }

    function selectedVoice() {
        const idx = parseInt(voiceSelectEl.value || '-1', 10);
        if (!Number.isNaN(idx) && idx >= 0 && voices[idx]) {
            return voices[idx];
        }
        return null;
    }

    function speakNext() {
        if (!voiceEnabledEl.checked || speaking || speechQueue.length === 0 || !window.speechSynthesis) {
            return;
        }

        const text = speechQueue.shift();
        const utter = new SpeechSynthesisUtterance(text);
        utter.lang = 'es-AR';
        utter.rate = 1;
        utter.pitch = 1;
        const v = selectedVoice();
        if (v) {
            utter.voice = v;
        }

        speaking = true;
        utter.onend = function () {
            speaking = false;
            speakNext();
        };
        utter.onerror = function () {
            speaking = false;
            speakNext();
        };

        window.speechSynthesis.speak(utter);
    }

    function addRowToStream(row) {
        const card = document.createElement('div');
        card.className = 'card card-body mb-2';
        const monto = row.monto ? ('$' + fmtMoney(row.monto)) : '-';
        const fecha = row.fecha_notificacion || '-';
        card.innerHTML = '' +
            '<div class="d-flex justify-content-between align-items-center">' +
                '<strong>' + sanitize(labelFuente(row.fuente)) + '</strong>' +
                '<span class="badge badge-warning">Nueva</span>' +
            '</div>' +
            '<div><small class="text-muted">' + sanitize(fecha) + '</small></div>' +
            '<div><strong>Monto:</strong> ' + sanitize(monto) + '</div>' +
            '<div><strong>Referencia:</strong> ' + sanitize(row.referencia || '-') + '</div>' +
            '<div><strong>Ordenante:</strong> ' + sanitize(row.ordenante_nombre || row.ordenante_email || '-') + '</div>';

        if (streamList.firstChild) {
            streamList.insertBefore(card, streamList.firstChild);
        } else {
            streamList.appendChild(card);
        }

        while (streamList.children.length > 120) {
            streamList.removeChild(streamList.lastChild);
        }

        streamEmpty.style.display = 'none';
    }

    async function fetchStatus() {
        const r = await fetch(apiBase + '?action=status', { credentials: 'same-origin', cache: 'no-store' });
        const d = await r.json();
        if (d && d.ok) {
            lastId = Number(d.max_id || 0);
            setCooldown(d.cooldown || '');
            imapMeta.textContent = 'Ultima importacion IMAP: ' + fmtDateTimeFromTs(d.last_import_at || 0);
        }
    }

    function scheduleNextPoll() {
        if (!running) {
            return;
        }
        const sec = Math.max(3, Number(pollIntervalEl.value || 3));
        nextPollAt = Date.now() + (sec * 1000);
        renderNextPollMeta();
        timerId = setTimeout(function () {
            pollNow(false);
        }, sec * 1000);
    }

    async function pollNow(forceImport) {
        if (pollInFlight) {
            return;
        }

        pollInFlight = true;
        let timeoutId = null;
        try {
            const controller = new AbortController();
            timeoutId = setTimeout(function () {
                controller.abort();
            }, 30000);

            const forceParam = forceImport ? '&force=1' : '';
            const r = await fetch(apiBase + '?action=poll&since_id=' + encodeURIComponent(lastId) + forceParam, {
                credentials: 'same-origin',
                cache: 'no-store',
                signal: controller.signal
            });
            if (timeoutId) {
                clearTimeout(timeoutId);
                timeoutId = null;
            }

            const d = await r.json();
            if (!d || !d.ok) {
                throw new Error((d && d.error) ? d.error : 'No se pudo consultar importacion automatica');
            }

            setCooldown(d.cooldown || '');
            imapMeta.textContent = 'Ultima importacion IMAP: ' + fmtDateTimeFromTs(d.last_import_at || 0);

            const rows = Array.isArray(d.new_rows) ? d.new_rows : [];
            rows.forEach(function (row) {
                addRowToStream(row);
                if (voiceEnabledEl.checked) {
                    speechQueue.push(buildSpeechText(row));
                }
            });

            lastId = Number(d.last_id || lastId || 0);
            speakNext();

            const txt = 'Leidos: ' + Number(d.import_read || 0) + ' | Guardados: ' + Number(d.import_saved || 0) + ' | Nuevos: ' + rows.length;
            setStatus(running, txt, running ? 'badge-success' : 'badge-secondary');
        } catch (err) {
            const isAbort = err && (err.name === 'AbortError' || String(err.message || '').toLowerCase().indexOf('aborted') !== -1);
            if (isAbort) {
                setStatus(running, 'Consulta demorada (timeout de 30s). Reintentando...', 'badge-warning');
            } else {
                setStatus(running, 'Error: ' + String(err.message || err), 'badge-danger');
            }
        } finally {
            if (timeoutId) {
                clearTimeout(timeoutId);
                timeoutId = null;
            }
            pollInFlight = false;
            scheduleNextPoll();
        }
    }

    function stopPolling() {
        running = false;
        if (timerId) {
            clearTimeout(timerId);
            timerId = null;
        }
        pollInFlight = false;
        nextPollAt = 0;
        renderNextPollMeta();
        btnStart.disabled = false;
        btnStop.disabled = true;
        setStatus(false, 'Monitoreo detenido', 'badge-secondary');
    }

    function startPolling() {
        if (running) {
            return;
        }
        running = true;
        btnStart.disabled = true;
        btnStop.disabled = false;
        setStatus(true, 'Monitoreo iniciado', 'badge-success');

        pollNow(true);
    }

    function loadVoices() {
        voices = window.speechSynthesis ? window.speechSynthesis.getVoices() : [];
        voiceSelectEl.innerHTML = '';

        if (!voices.length) {
            const opt = document.createElement('option');
            opt.value = '-1';
            opt.textContent = 'Voz del navegador';
            voiceSelectEl.appendChild(opt);
            return;
        }

        let preferredIdx = -1;
        voices.forEach(function (v, idx) {
            const opt = document.createElement('option');
            opt.value = String(idx);
            opt.textContent = v.name + ' (' + v.lang + ')';
            if (preferredIdx === -1 && String(v.lang || '').toLowerCase().indexOf('es') === 0) {
                preferredIdx = idx;
            }
            voiceSelectEl.appendChild(opt);
        });

        if (preferredIdx >= 0) {
            voiceSelectEl.value = String(preferredIdx);
        }
    }

    btnStart.addEventListener('click', startPolling);
    btnStop.addEventListener('click', stopPolling);
    btnPollNow.addEventListener('click', function () {
        pollNow(true);
    });

    if (window.speechSynthesis) {
        loadVoices();
        window.speechSynthesis.onvoiceschanged = loadVoices;
    }

    setInterval(renderNextPollMeta, 1000);

    fetchStatus().then(function () {
        setStatus(false, 'Listo para iniciar monitoreo', 'badge-secondary');
    }).catch(function () {
        setStatus(false, 'No se pudo leer estado inicial', 'badge-danger');
    });
})();
</script>

<?php require($_GLOBALS['path'] . '/sistema/inc/footer.php'); ?>
