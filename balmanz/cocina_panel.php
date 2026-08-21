<?php
/**
 * cocina_panel.php — Vista general de cocina (tablero tipo panel central).
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/config_servidor.php';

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
    <title>Panel Cocina · Balmanz</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="cocina_panel.css?v=<?= (int)@filemtime(__DIR__ . '/cocina_panel.css') ?>">
</head>
<body>
<div class="cp-wrap">
    <header class="cp-topbar">
        <div>
            <h1><?= htmlspecialchars($nombreEmpresaBoot, ENT_QUOTES, 'UTF-8') ?></h1>
            <div class="cp-topbar-sub">Vista general de pedidos</div>
        </div>
        <span class="sep"></span>
        <span class="cp-meta" id="meta-refresh">Cargando...</span>
        <a href="cocina.php" class="cp-btn" title="Ir a preparación">🍳 Cocina</a>
        <button type="button" class="cp-btn" id="btn-fullscreen" title="Pantalla completa">⛶</button>
    </header>

    <main class="cp-main">
        <section class="cp-hero">
            <article class="cp-card">
                <div class="cp-card-title">Resumen del turno</div>
                <div class="cp-card-value" id="kpi-activos">0</div>
                <div class="cp-card-sub">pedidos activos en cocina</div>
            </article>
            <article class="cp-card cp-kpi-cola">
                <div class="cp-card-title">En cola</div>
                <div class="cp-card-value" id="kpi-cola">0</div>
                <div class="cp-card-sub">enviados, sin tomar</div>
            </article>
            <article class="cp-card cp-kpi-prep">
                <div class="cp-card-title">Preparando</div>
                <div class="cp-card-value" id="kpi-prep">0</div>
                <div class="cp-card-sub">en preparación</div>
            </article>
            <article class="cp-card cp-kpi-listos">
                <div class="cp-card-title">Listos</div>
                <div class="cp-card-value" id="kpi-listos">0</div>
                <div class="cp-card-sub" id="monto-listos">$0,00</div>
            </article>
            <article class="cp-card cp-kpi-caja">
                <div class="cp-card-title">En caja</div>
                <div class="cp-card-value" id="kpi-caja">0</div>
                <div class="cp-card-sub" id="monto-caja">$0,00</div>
            </article>
            <article class="cp-card cp-kpi-vendidos">
                <div class="cp-card-title">Cobrados hoy</div>
                <div class="cp-card-value" id="kpi-vendidos">0</div>
                <div class="cp-card-sub" id="monto-vendidos">$0,00</div>
            </article>
        </section>

        <section class="cp-board">
            <div class="cp-col cp-col-cola">
                <div class="cp-col-head">
                    <h2>Cola</h2>
                    <span class="cp-col-count" id="col-cola-body-count">0</span>
                </div>
                <div class="cp-col-body" id="col-cola-body"></div>
            </div>
            <div class="cp-col cp-col-prep">
                <div class="cp-col-head">
                    <h2>Preparando</h2>
                    <span class="cp-col-count" id="col-prep-body-count">0</span>
                </div>
                <div class="cp-col-body" id="col-prep-body"></div>
            </div>
            <div class="cp-col cp-col-listos">
                <div class="cp-col-head">
                    <h2>Listos para cobrar</h2>
                    <span class="cp-col-count" id="col-listos-body-count">0</span>
                </div>
                <div class="cp-col-body" id="col-listos-body"></div>
            </div>
            <div class="cp-col cp-col-caja">
                <div class="cp-col-head">
                    <h2>En caja</h2>
                    <span class="cp-col-count" id="col-caja-body-count">0</span>
                </div>
                <div class="cp-col-body" id="col-caja-body"></div>
            </div>
            <div class="cp-col cp-col-vendidos">
                <div class="cp-col-head">
                    <h2>Cobrados hoy</h2>
                    <span class="cp-col-count" id="col-vendidos-body-count">0</span>
                </div>
                <div class="cp-col-body" id="col-vendidos-body"></div>
            </div>
        </section>
    </main>

    <footer class="cp-footer">
        <div class="cp-legend">
            <span><i class="cp-dot" style="background:#f59e0b"></i> Cola</span>
            <span><i class="cp-dot" style="background:#3b82f6"></i> Preparando</span>
            <span><i class="cp-dot" style="background:#22c55e"></i> Listo</span>
            <span><i class="cp-dot" style="background:#8b5cf6"></i> En caja</span>
            <span><i class="cp-dot" style="background:#10b981"></i> Cobrado</span>
        </div>
        <div>Actualización automática cada 5 s</div>
    </footer>
</div>

<script>window.COCINA_PANEL_API = 'api_caja.php?action=prep_pedidos_panel';</script>
<script src="cocina_panel.js?v=<?= (int)@filemtime(__DIR__ . '/cocina_panel.js') ?>"></script>
</body>
</html>
