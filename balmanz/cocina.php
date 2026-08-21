<?php

/**

 * cocina.php — Vista de cocina Balmanz con balanza e impresión de ticket.

 */

if (session_status() !== PHP_SESSION_ACTIVE) {

    session_start();

}

require_once __DIR__ . '/config_servidor.php';



$balanzaNumeroBoot = (int)(defined('BALMANZ_BALANZA_NUMERO') ? BALMANZ_BALANZA_NUMERO : 1);

if ($balanzaNumeroBoot < 1) {

    $balanzaNumeroBoot = 1;

}

$balanza2HabilitadaBoot = (int)(defined('BALMANZ_BALANZA_2_HABILITADA') ? BALMANZ_BALANZA_2_HABILITADA : 0) === 1;

$balanzaSecundariaDisponibleBoot = $balanza2HabilitadaBoot && defined('BALMANZ_PUERTO_SECUNDARIO') && trim((string)BALMANZ_PUERTO_SECUNDARIO) !== '';

$balanza2CacheBoot = $balanza2HabilitadaBoot && is_file(__DIR__ . '/tmp_peso_cache_b2.json');



if ($balanza2HabilitadaBoot && ($balanzaSecundariaDisponibleBoot || $balanza2CacheBoot)) {

    $balanzasDisponiblesBoot = [1, 2];

    if ($balanzaNumeroBoot !== 1 && $balanzaNumeroBoot !== 2) {

        $balanzaNumeroBoot = 1;

    }

} else {

    $balanzasDisponiblesBoot = [$balanzaNumeroBoot];

}

$balanzasDisponiblesBoot = array_values(array_unique(array_map('intval', $balanzasDisponiblesBoot)));

$balanzaDualBoot = count($balanzasDisponiblesBoot) > 1;



$pesoManualDefaultBoot = (int)(defined('BALMANZ_PESO_MANUAL_DEFAULT') ? BALMANZ_PESO_MANUAL_DEFAULT : 0);

$pesoManualModoBoot = defined('BALMANZ_PESO_MANUAL_MODO') ? (string)BALMANZ_PESO_MANUAL_MODO : 'con_clave';

$claveSupervisorIngresoBoot = defined('BALMANZ_CLAVE_SUPERVISOR_INGRESO') ? (string)BALMANZ_CLAVE_SUPERVISOR_INGRESO : '';



$nombreEmpresaBoot = 'Cocina';

$logoUrlBoot = '';

if (defined('SERVIDOR_URL')) {

    $parsedServidor = @parse_url(SERVIDOR_URL);

    if (is_array($parsedServidor) && !empty($parsedServidor['scheme']) && !empty($parsedServidor['host'])) {

        $basePath = isset($parsedServidor['path']) ? rtrim(str_replace('\\', '/', dirname($parsedServidor['path'])), '/') : '';

        if ($basePath === '.' || $basePath === DIRECTORY_SEPARATOR) {

            $basePath = '';

        }

        $portPart = isset($parsedServidor['port']) ? (':' . (int)$parsedServidor['port']) : '';

        $logoUrlBoot = $parsedServidor['scheme'] . '://' . $parsedServidor['host'] . $portPart . $basePath . '/sistema/img/logo.png';

    }

}

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">

    <title>Cocina · Balmanz</title>

    <link rel="icon" href="data:,">

    <link rel="stylesheet" href="cocina.css?v=<?= (int)@filemtime(__DIR__ . '/cocina.css') ?>">

</head>

<body>

<header class="ck-topbar">

    <div class="ck-topbar-brand">

        <?php if ($logoUrlBoot !== ''): ?>

            <img src="<?= htmlspecialchars($logoUrlBoot, ENT_QUOTES, 'UTF-8') ?>" alt="" class="ck-logo" onerror="this.style.display='none'">

        <?php endif; ?>

        <div>

            <h1><?= htmlspecialchars($nombreEmpresaBoot, ENT_QUOTES, 'UTF-8') ?></h1>

            <span class="ck-topbar-sub">Preparación de pedidos</span>

        </div>

    </div>

    <div class="ck-stats-bar" id="ck-stats-bar">

        <span class="ck-stat ck-stat-pend" id="stat-pendientes">0 pend.</span>

        <span class="ck-stat ck-stat-prep" id="stat-en-prep">0 prep.</span>

        <span class="ck-stat ck-stat-done" id="stat-preparados">0 listos</span>

    </div>

    <span class="badge-new" id="badge-new"></span>

    <span class="sep"></span>

    <span class="meta" id="meta-refresh">Actualizando...</span>

    <a href="cocina_panel.php" class="btn-panel-general" title="Vista general de pedidos">📊 Panel</a>
    <button type="button" class="btn-ingreso-stock" id="btn-ingreso-stock" title="Ingreso de mercadería / stock">📦 Stock</button>
    <button type="button" class="btn-apagar-pc" id="btn-apagar-pc" title="Apagar PC">⏻ Apagar</button>
    <button type="button" class="btn-activar-sonido" id="btn-activar-sonido" title="Tocá para habilitar alertas de pedidos">🔇 Activar sonido</button>
    <button type="button" class="btn-fs" id="btn-fullscreen" title="Pantalla completa">⛶</button>

</header>



<div class="ck-layout">

    <aside class="ck-sidebar">

        <section class="ck-balanza-panel" id="balanza-panel">

            <div class="ck-balanza-panel-head">

                <span class="ck-balanza-label">Balanza</span>

                <span class="ck-balanza-num" id="visor-balanza-num">B<?= (int)$balanzaNumeroBoot ?></span>

            </div>

            <div class="ck-balanza-peso-wrap">

                <div class="ck-balanza-peso" id="visor-peso-valor">0,000</div>

                <div class="ck-balanza-unidad">kg</div>

            </div>

            <div class="ck-balanza-estado inestable" id="visor-peso-estado">⏳ Leyendo balanza...</div>

            <?php if ($balanzaDualBoot): ?>

            <div class="ck-balanza-chips" id="visor-balanza-chips">

                <?php foreach ($balanzasDisponiblesBoot as $bn): ?>

                <button type="button" class="ck-chip-balanza<?= $bn === $balanzaNumeroBoot ? ' activa' : '' ?>" data-balanza="<?= (int)$bn ?>">B<?= (int)$bn ?></button>

                <?php endforeach; ?>

            </div>

            <?php endif; ?>

            <p class="ck-balanza-hint">El peso se usa al tocar <strong>Pesar</strong> en un ítem.</p>

        </section>

    </aside>



    <main class="ck-workspace">

        <div class="ck-section-head">

            <h2>Pedidos activos</h2>

            <span class="ck-section-count" id="count-activos">0</span>

        </div>

        <div id="ck-grid" class="ck-grid">

            <div class="ck-empty">Cargando pedidos...</div>

        </div>

    </main>



    <aside class="ck-panel-preparados" id="seccion-preparados">

        <div class="ck-section-head">

            <h2>Listos para caja</h2>

            <span class="ck-section-count" id="count-preparados">0</span>

        </div>

        <div id="ck-list-preparados" class="ck-prep-list">

            <div class="ck-prep-empty">Sin pedidos preparados</div>

        </div>

        <div class="ck-section-head ck-section-head-sub">

            <h2>Cancelados</h2>

            <span class="ck-section-count" id="count-cancelados">0</span>

        </div>

        <div id="ck-list-cancelados" class="ck-prep-list ck-prep-list-cancelados">

            <div class="ck-prep-empty">Sin pedidos cancelados</div>

        </div>

    </aside>

</div>



<!-- Modal peso balanza -->

<div class="ck-modal-overlay" id="modal-peso-overlay">

    <div class="ck-modal" onclick="event.stopPropagation()">

        <h2 id="modal-peso-titulo">Confirmar peso</h2>

        <p class="ck-modal-sub" id="modal-peso-item"></p>

        <div class="ck-peso-display ck-peso-display-modal" id="modal-peso-valor">0,000</div>

        <div class="ck-peso-estado inestable" id="modal-peso-estado">⏳ INESTABLE</div>

        <div class="ck-modal-actions">

            <button type="button" class="ck-touch-btn cancel" id="btn-peso-cancelar">Cancelar</button>

            <button type="button" class="ck-touch-btn alt" id="btn-peso-manual">Teclado</button>

            <button type="button" class="ck-touch-btn ok" id="btn-peso-confirmar" disabled>Confirmar peso</button>

        </div>

    </div>

</div>



<!-- Modal táctil cantidad -->

<div class="ck-touch-overlay" id="ck-touch-overlay">

    <div class="ck-touch-modal" onclick="event.stopPropagation()">

        <div class="ck-touch-title" id="ck-touch-title">Ingresar cantidad</div>

        <div class="ck-touch-sub" id="ck-touch-sub"></div>

        <div class="ck-touch-display" id="ck-touch-display">0</div>

        <div class="ck-touch-grid">

            <button type="button" class="ck-touch-key" data-key="7">7</button>

            <button type="button" class="ck-touch-key" data-key="8">8</button>

            <button type="button" class="ck-touch-key" data-key="9">9</button>

            <button type="button" class="ck-touch-key" data-key="4">4</button>

            <button type="button" class="ck-touch-key" data-key="5">5</button>

            <button type="button" class="ck-touch-key" data-key="6">6</button>

            <button type="button" class="ck-touch-key" data-key="1">1</button>

            <button type="button" class="ck-touch-key" data-key="2">2</button>

            <button type="button" class="ck-touch-key" data-key="3">3</button>

            <button type="button" class="ck-touch-key alt" data-key=",">,</button>

            <button type="button" class="ck-touch-key" data-key="0">0</button>

            <button type="button" class="ck-touch-key danger" data-key="del">⌫</button>

        </div>

        <div class="ck-touch-actions">

            <button type="button" class="ck-touch-btn cancel" id="btn-touch-cancelar">Cancelar</button>

            <button type="button" class="ck-touch-btn ok" id="btn-touch-ok">Aceptar</button>

        </div>

    </div>

</div>



<audio id="ck-beep-audio" preload="auto" playsinline style="display:none">
    <source src="ck_beep.wav?v=<?= (int)@filemtime(__DIR__ . '/ck_beep.wav') ?>" type="audio/wav">
</audio>

<script>

window.COCINA_BOOT = {

    balanzaNumero: <?= (int)$balanzaNumeroBoot ?>,

    balanzasDisponibles: <?= json_encode($balanzasDisponiblesBoot, JSON_UNESCAPED_UNICODE) ?>,

    balanzaDual: <?= $balanzaDualBoot ? 'true' : 'false' ?>,

    pesoManualDefault: <?= (int)$pesoManualDefaultBoot ?>,

    pesoManualModo: <?= json_encode($pesoManualModoBoot, JSON_UNESCAPED_UNICODE) ?>,

    claveSupervisorIngreso: <?= json_encode($claveSupervisorIngresoBoot, JSON_UNESCAPED_UNICODE) ?>,

    nombreEmpresa: <?= json_encode($nombreEmpresaBoot, JSON_UNESCAPED_UNICODE) ?>

};

</script>

<script src="balmanz_peso_manual_shared.js?v=<?= (int)@filemtime(__DIR__ . '/balmanz_peso_manual_shared.js') ?>"></script>

<script src="cocina.js?v=<?= (int)@filemtime(__DIR__ . '/cocina.js') ?>"></script>

</body>

</html>


