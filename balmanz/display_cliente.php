<?php
/**
 * Display Cliente – Pantalla secundaria para el cliente
 * Se abre en una ventana aparte de Chrome (mismo origen que caja.php)
 * Se comunica con caja.js mediante BroadcastChannel('balmanz_display')
 */
require_once __DIR__ . '/config_servidor.php';

$nombreEmpresa = defined('BALMANZ_NOMBRE_EMPRESA') ? (string)BALMANZ_NOMBRE_EMPRESA : 'Balmanz';
$logoEmpresaPath = __DIR__ . '/logo_frigo5demayo.png';
$logoEmpresaFallbackUrl = is_file($logoEmpresaPath) ? 'logo_frigo5demayo.png' : '';
$logoEmpresaUrl = defined('BALMANZ_LOGO_URL') ? (string)BALMANZ_LOGO_URL : '';
if ($logoEmpresaUrl === '') {
    $logoEmpresaUrl = $logoEmpresaFallbackUrl;
}

$tvIdDefault = defined('BALMANZ_DISPLAY_TV_ID') ? (string)BALMANZ_DISPLAY_TV_ID : 'tvsecundaria';
$tvIdRaw = strtolower(trim((string)($_GET['tv_id'] ?? $tvIdDefault)));
$tvId = preg_match('/^[a-z0-9_-]{1,60}$/', $tvIdRaw) ? $tvIdRaw : '';

$tvBaseUrl = '../sistema/lista_precios_tv.php';
if (defined('SERVIDOR_URL')) {
    $parsedServidor = @parse_url((string)SERVIDOR_URL);
    if (is_array($parsedServidor) && !empty($parsedServidor['scheme']) && !empty($parsedServidor['host'])) {
        $basePath = isset($parsedServidor['path']) ? rtrim(str_replace('\\', '/', dirname($parsedServidor['path'])), '/') : '';
        if ($basePath === '.' || $basePath === DIRECTORY_SEPARATOR) {
            $basePath = '';
        }
        $portPart = isset($parsedServidor['port']) ? (':' . (int)$parsedServidor['port']) : '';
        $tvBaseUrl = $parsedServidor['scheme'] . '://' . $parsedServidor['host'] . $portPart . $basePath . '/sistema/lista_precios_tv.php';
    }
}

$tvTemaRaw = strtolower(trim((string)($_GET['tema'] ?? 'oscuro')));
$tvTema = in_array($tvTemaRaw, ['oscuro', 'claro'], true) ? $tvTemaRaw : 'oscuro';

$tvQuery = [
    'hide_header' => '1',
    'tema' => $tvTema,
];
if ($tvId !== '') {
    $tvQuery['tv_id'] = $tvId;
}
$tvEmbedUrl = $tvBaseUrl . (strpos($tvBaseUrl, '?') === false ? '?' : '&') . http_build_query($tvQuery);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Display Cliente – <?= htmlspecialchars($nombreEmpresa) ?></title>
<link rel="icon" href="data:,">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;900&display=swap" rel="stylesheet">
<style>
/* ─── Reset y base ────────────────────────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
    --bg:           #060606;
    --panel:        #111111;
    --card:         #181818;
    --border:       rgba(203,160,72,.30);
    --text:         #f3ecd2;
    --muted:        #c9bb8a;
    --gold:         #d9b45f;
    --gold-bright:  #f0cc7a;
    --gold-dim:     rgba(217,180,95,.15);
    --green:        #34d399;
    --green-dim:    rgba(52,211,153,.15);
    --red:          #f87171;
    --red-dim:      rgba(248,113,113,.15);
    --shadow:       0 8px 32px rgba(0,0,0,.6);
    --radius:       16px;
    --radius-sm:    10px;
    --font:         'Nunito', system-ui, sans-serif;
}

html, body {
    width: 100%;
    height: 100%;
    overflow: hidden;
    background: var(--bg);
    color: var(--text);
    font-family: var(--font);
    -webkit-font-smoothing: antialiased;
}

body.is-standby .dc-header {
    display: flex;
}

/* ─── Pantall wrapper ─────────────────────────────────────── */
.display-wrap {
    width: 100vw;
    height: 100vh;
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
}

/* ─── Header persistente ──────────────────────────────────── */
.dc-header {
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 28px;
    background: linear-gradient(180deg, rgba(18,16,10,.98), rgba(12,10,5,.92));
    border-bottom: 1px solid var(--border);
    z-index: 10;
    gap: 16px;
}

.dc-header-standby {
    flex: 1;
    text-align: center;
    font-size: clamp(1.1rem, 2.8vw, 2.1rem);
    font-weight: 900;
    color: var(--gold-bright);
    letter-spacing: .08em;
    text-transform: uppercase;
    text-shadow: 0 0 16px rgba(217,180,95,.3);
    opacity: 0;
    transition: opacity .2s ease;
    white-space: nowrap;
}

.dc-header-modo {
    margin-top: 2px;
    text-align: center;
    font-size: clamp(.68rem, 1vw, .9rem);
    font-weight: 800;
    letter-spacing: .10em;
    text-transform: uppercase;
    color: rgba(203,187,138,.92);
    opacity: .95;
}

body.is-standby .dc-header-standby {
    opacity: 1;
}

.dc-header-brand {
    display: flex;
    align-items: center;
    gap: 12px;
}

.dc-header-logo {
    width: 58px;
    height: 58px;
    object-fit: contain;
    filter: drop-shadow(0 0 12px rgba(217,180,95,.28));
}

.dc-header-empresa {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--gold-bright);
    letter-spacing: .04em;
    text-transform: uppercase;
}

.dc-header-clock {
    font-size: 1.4rem;
    font-weight: 700;
    color: var(--gold-bright);
    letter-spacing: .08em;
    font-variant-numeric: tabular-nums;
    text-align: right;
}

.dc-header-fecha {
    font-size: .75rem;
    font-weight: 400;
    color: var(--muted);
    letter-spacing: .03em;
    text-align: right;
}

/* ─── Contenido principal ─────────────────────────────────── */
.dc-main {
    flex: 1;
    position: relative;
    overflow: hidden;
}

.dc-peso-panel {
    position: absolute;
    right: 22px;
    bottom: 22px;
    z-index: 20;
    min-width: 320px;
    padding: 18px 20px;
    border-radius: 22px;
    background: linear-gradient(180deg, rgba(14,14,14,.92), rgba(9,9,9,.88));
    border: 1px solid rgba(217,180,95,.26);
    box-shadow: 0 18px 42px rgba(0,0,0,.42);
    backdrop-filter: blur(10px);
    transition: opacity .25s ease, transform .25s ease, border-color .25s ease;
}

.dc-peso-panel.is-hidden {
    opacity: 0;
    transform: translateY(-8px);
    pointer-events: none;
}

.dc-peso-panel.is-estable {
    border-color: rgba(52,211,153,.44);
}

.dc-peso-label {
    font-size: .76rem;
    font-weight: 700;
    letter-spacing: .14em;
    text-transform: uppercase;
    color: rgba(203,187,138,.74);
}

.dc-peso-valor {
    margin-top: 6px;
    font-size: clamp(2.8rem, 5vw, 4.8rem);
    font-weight: 900;
    line-height: 1;
    color: var(--gold-bright);
    text-shadow: 0 0 16px rgba(217,180,95,.18);
    font-family: Consolas, 'Courier New', monospace;
}

.dc-peso-meta {
    margin-top: 7px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}

.dc-peso-estado {
    font-size: .82rem;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: #fbbf24;
}

.dc-peso-panel.is-estable .dc-peso-estado {
    color: var(--green);
}

.dc-peso-ayuda {
    font-size: .74rem;
    color: rgba(203,187,138,.62);
}

@media (max-width: 900px) {
    .dc-peso-panel {
        left: 14px;
        right: 14px;
        bottom: 14px;
        min-width: 0;
    }
}

/* Shared: cada screen cubre todo el main */
.dc-screen {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 32px;
    opacity: 0;
    pointer-events: none;
    transition: opacity .4s ease;
}

.dc-screen.active {
    opacity: 1;
    pointer-events: auto;
}

/* ════════════════════════════════════════════════════════════
   STANDBY
   ════════════════════════════════════════════════════════════ */
.screen-standby {
    background:
        radial-gradient(ellipse at 30% 20%, rgba(217,180,95,.12) 0%, transparent 55%),
        radial-gradient(ellipse at 75% 80%, rgba(217,180,95,.07) 0%, transparent 45%),
        var(--bg);
    align-items: stretch;
    justify-content: stretch;
    padding: 0;
    overflow: hidden;
}

.standby-glow {
    position: absolute;
    inset: 0;
    background: radial-gradient(ellipse 60% 40% at 50% 50%, rgba(217,180,95,.06) 0%, transparent 70%);
    animation: glowPulse 4s ease-in-out infinite;
}

@keyframes glowPulse {
    0%, 100% { opacity: .6; transform: scale(1); }
    50%       { opacity: 1;  transform: scale(1.08); }
}

.standby-inner {
    position: relative;
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: stretch;
    justify-content: stretch;
    animation: standbyFadeIn .8s ease both;
}

@keyframes standbyFadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to   { opacity: 1; transform: translateY(0); }
}

.standby-mensaje {
    display: none;
}


.standby-tv-wrap {
    position: relative;
    width: 100%;
    height: 100%;
    border-radius: 0;
    border: 0;
    box-shadow: none;
    overflow: hidden;
    background: #0b0b0b;
}

.standby-tv-frame {
    width: 100%;
    height: 100%;
    border: 0;
    display: block;
}

@media (max-width: 800px), (max-height: 620px) {
    .dc-header {
        padding: 10px 14px;
        gap: 10px;
    }

    .dc-header-logo {
        width: 44px;
        height: 44px;
    }

    .dc-header-empresa {
        font-size: .92rem;
    }

    .dc-header-standby {
        font-size: clamp(.92rem, 2.6vw, 1.35rem);
        letter-spacing: .05em;
    }

    .dc-header-modo {
        font-size: .62rem;
        letter-spacing: .07em;
    }

    .dc-header-clock {
        font-size: 1rem;
    }

    .dc-header-fecha {
        font-size: .64rem;
    }
}

@media (max-width: 900px) {
    .dc-header-standby {
        font-size: clamp(1rem, 2.3vw, 1.5rem);
    }
}

/* ════════════════════════════════════════════════════════════
   VENDEDOR (atención)
   ════════════════════════════════════════════════════════════ */
.screen-vendedor {
    background:
        radial-gradient(ellipse at 50% 30%, rgba(217,180,95,.10) 0%, transparent 60%),
        var(--bg);
}

.vendedor-saludo {
    font-size: clamp(.9rem, 1.8vw, 1.25rem);
    font-weight: 600;
    color: var(--muted);
    letter-spacing: .10em;
    text-transform: uppercase;
    margin-bottom: 24px;
    animation: slideDown .5s cubic-bezier(.22,1,.36,1) both;
}

@keyframes slideDown {
    from { opacity: 0; transform: translateY(-16px); }
    to   { opacity: 1; transform: translateY(0); }
}

.vendedor-card {
    background: linear-gradient(135deg, rgba(217,180,95,.12), rgba(217,180,95,.04));
    border: 1.5px solid rgba(217,180,95,.35);
    border-radius: var(--radius);
    padding: 36px 60px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 16px;
    box-shadow: 0 0 60px rgba(217,180,95,.12), var(--shadow);
    animation: vendedorCard .6s cubic-bezier(.22,1,.36,1) .1s both;
}

@keyframes vendedorCard {
    from { opacity: 0; transform: translateY(30px) scale(.96); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}

.vendedor-avatar {
    width: 72px;
    height: 72px;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(217,180,95,.25), rgba(217,180,95,.08));
    border: 2px solid rgba(217,180,95,.4);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
}

.vendedor-nombre {
    font-size: clamp(2rem, 5vw, 4.5rem);
    font-weight: 900;
    color: var(--gold-bright);
    letter-spacing: .03em;
    text-transform: uppercase;
    text-shadow: 0 0 24px rgba(217,180,95,.5);
    text-align: center;
    line-height: 1.05;
    word-break: break-word;
    max-width: 80vw;
}

.vendedor-gracias {
    margin-top: 28px;
    font-size: clamp(.85rem, 1.5vw, 1.1rem);
    font-weight: 400;
    color: rgba(203,187,138,.55);
    letter-spacing: .08em;
    text-transform: uppercase;
    animation: slideDown .5s cubic-bezier(.22,1,.36,1) .3s both;
}

/* ════════════════════════════════════════════════════════════
   CARRITO
   ════════════════════════════════════════════════════════════ */
.screen-carrito {
    justify-content: flex-start;
    padding: 0;
    background: var(--bg);
}

.carrito-header {
    width: 100%;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 28px;
    background: linear-gradient(180deg, rgba(217,180,95,.10), rgba(217,180,95,.03));
    border-bottom: 1px solid var(--border);
}

.ch-empresa {
    font-size: .95rem;
    font-weight: 600;
    color: var(--muted);
    letter-spacing: .06em;
    text-transform: uppercase;
}

.ch-vendedor-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
}

.ch-vendedor-label {
    font-size: .78rem;
    color: rgba(203,187,138,.6);
    letter-spacing: .05em;
    text-transform: uppercase;
}

.ch-vendedor-nombre {
    font-size: 1rem;
    font-weight: 700;
    color: var(--gold-bright);
    letter-spacing: .04em;
    text-transform: uppercase;
}

.carrito-lista {
    flex: 1;
    width: 100%;
    overflow-y: auto;
    padding: 16px 24px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    scrollbar-width: thin;
    scrollbar-color: rgba(217,180,95,.25) transparent;
}

.carrito-lista::-webkit-scrollbar { width: 4px; }
.carrito-lista::-webkit-scrollbar-track { background: transparent; }
.carrito-lista::-webkit-scrollbar-thumb { background: rgba(217,180,95,.3); border-radius: 4px; }

.ci-item {
    display: grid;
    grid-template-columns: 1fr auto;
    align-items: center;
    gap: 12px;
    padding: 14px 18px;
    background: var(--card);
    border: 1px solid rgba(217,180,95,.12);
    border-left: 3px solid rgba(217,180,95,.5);
    border-radius: var(--radius-sm);
    animation: itemIn .35s cubic-bezier(.22,1,.36,1) calc(var(--i, 0) * .07s) both;
}

@keyframes itemIn {
    from { opacity: 0; transform: translateX(20px); }
    to   { opacity: 1; transform: translateX(0); }
}

.ci-left { min-width: 0; }

.ci-num {
    font-size: .72rem;
    font-weight: 600;
    color: rgba(203,187,138,.5);
    letter-spacing: .06em;
    margin-bottom: 3px;
}

.ci-nombre {
    font-size: clamp(1rem, 2vw, 1.35rem);
    font-weight: 700;
    color: var(--text);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    line-height: 1.2;
}

.ci-meta {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 4px;
}

.ci-chip {
    font-size: .75rem;
    font-weight: 600;
    color: var(--muted);
    background: rgba(203,187,138,.10);
    border: 1px solid rgba(203,187,138,.18);
    border-radius: 4px;
    padding: 2px 7px;
    letter-spacing: .03em;
    white-space: nowrap;
}

.ci-subtotal {
    font-size: clamp(1.1rem, 2.2vw, 1.6rem);
    font-weight: 900;
    color: var(--gold-bright);
    text-align: right;
    white-space: nowrap;
    line-height: 1;
}

.ci-subtotal-label {
    font-size: .68rem;
    font-weight: 400;
    color: rgba(203,187,138,.5);
    text-align: right;
    margin-top: 3px;
    letter-spacing: .05em;
}

/* Footer del carrito */
.carrito-footer {
    flex-shrink: 0;
    width: 100%;
    background: linear-gradient(180deg, rgba(12,10,5,.98), rgba(8,7,3,.99));
    border-top: 1px solid var(--border);
    padding: 14px 24px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
}

.cf-stats {
    display: flex;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}

.cf-stat-item {
    display: flex;
    flex-direction: column;
    align-items: center;
}

.cf-stat-valor {
    font-size: 1.3rem;
    font-weight: 800;
    color: var(--text);
    line-height: 1;
}

.cf-stat-label {
    font-size: .65rem;
    font-weight: 600;
    color: var(--muted);
    letter-spacing: .07em;
    text-transform: uppercase;
    margin-top: 2px;
}

.cf-sep {
    width: 1px;
    height: 32px;
    background: rgba(203,187,138,.2);
}

.cf-total-wrap {
    display: flex;
    flex-direction: column;
    align-items: flex-end;
}

.cf-total-label {
    font-size: .72rem;
    font-weight: 700;
    color: var(--muted);
    letter-spacing: .12em;
    text-transform: uppercase;
    margin-bottom: 2px;
}

.cf-total-monto {
    font-size: clamp(1.8rem, 4vw, 3.2rem);
    font-weight: 900;
    color: var(--green);
    letter-spacing: .02em;
    line-height: 1;
    white-space: nowrap;
    overflow-wrap: normal;
    word-break: keep-all;
    text-shadow: 0 0 20px rgba(52,211,153,.3);
}

/* ════════════════════════════════════════════════════════════
   VENTA CERRADA
   ════════════════════════════════════════════════════════════ */
.screen-cierre {
    background:
        radial-gradient(ellipse at 50% 40%, rgba(52,211,153,.08) 0%, transparent 60%),
        var(--bg);
}

.cierre-inner {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 20px;
    text-align: center;
    animation: cierrePop .6s cubic-bezier(.22,1,.36,1) both;
}

@keyframes cierrePop {
    from { opacity: 0; transform: scale(.88); }
    to   { opacity: 1; transform: scale(1); }
}

.cierre-check {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(52,211,153,.20), rgba(52,211,153,.06));
    border: 2px solid rgba(52,211,153,.5);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.8rem;
    color: var(--green);
    box-shadow: 0 0 50px rgba(52,211,153,.20), var(--shadow);
}

.cierre-titulo {
    font-size: clamp(1.6rem, 4vw, 3rem);
    font-weight: 900;
    color: var(--green);
    letter-spacing: .04em;
    text-shadow: 0 0 24px rgba(52,211,153,.3);
}

.cierre-total-label {
    font-size: .85rem;
    font-weight: 600;
    color: var(--muted);
    letter-spacing: .12em;
    text-transform: uppercase;
}

.cierre-total-monto {
    font-size: clamp(2.2rem, 6vw, 5rem);
    font-weight: 900;
    color: var(--gold-bright);
    letter-spacing: .03em;
    text-shadow: 0 0 30px rgba(217,180,95,.4);
    line-height: 1;
    white-space: nowrap;
    overflow-wrap: normal;
    word-break: keep-all;
}

.cierre-compra-label {
    font-size: .8rem;
    font-weight: 700;
    color: rgba(203,187,138,.72);
    letter-spacing: .16em;
    text-transform: uppercase;
}

.cierre-compra-numero {
    font-size: clamp(1.8rem, 5vw, 4rem);
    font-weight: 900;
    color: var(--text);
    line-height: 1;
    text-shadow: 0 0 18px rgba(255,255,255,.08);
}

.cierre-resumen {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
    justify-content: center;
    margin-top: 2px;
}

.cierre-resumen-item {
    min-width: 120px;
    padding: 10px 12px;
    border-radius: 12px;
    border: 1px solid rgba(217,180,95,.24);
    background: rgba(12,10,6,.45);
    text-align: center;
}

.cierre-resumen-valor {
    font-size: 1.05rem;
    font-weight: 900;
    color: var(--gold-bright);
    line-height: 1.1;
}

.cierre-resumen-label {
    margin-top: 3px;
    font-size: .68rem;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: rgba(203,187,138,.7);
}

.cierre-gracias-sub {
    font-size: clamp(.85rem, 1.5vw, 1.1rem);
    font-weight: 400;
    color: rgba(203,187,138,.55);
    letter-spacing: .08em;
    text-transform: uppercase;
}

/* ════════════════════════════════════════════════════════════
   CANCELADA
   ════════════════════════════════════════════════════════════ */
.screen-cancelada {
    background:
        radial-gradient(ellipse at 50% 40%, rgba(248,113,113,.07) 0%, transparent 60%),
        var(--bg);
}

.cancelada-inner {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 20px;
    text-align: center;
    animation: cancelShake .5s cubic-bezier(.22,1,.36,1) both;
}

@keyframes cancelShake {
    0%, 100% { transform: translateX(0); opacity: 1; }
    10%, 50%  { transform: translateX(-8px); }
    30%, 70%  { transform: translateX(8px); }
    from      { opacity: 0; }
}

.cancelada-icon {
    width: 90px;
    height: 90px;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(248,113,113,.18), rgba(248,113,113,.05));
    border: 2px solid rgba(248,113,113,.4);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.5rem;
}

.cancelada-titulo {
    font-size: clamp(1.4rem, 3.5vw, 2.8rem);
    font-weight: 900;
    color: var(--red);
    letter-spacing: .04em;
}

.cancelada-sub {
    font-size: clamp(.85rem, 1.5vw, 1.1rem);
    color: rgba(248,113,113,.6);
    letter-spacing: .08em;
    text-transform: uppercase;
}

/* ─── Indicador de conexión ───────────────────────────────── */
.dc-status-dot {
    position: fixed;
    bottom: 12px;
    right: 16px;
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: rgba(203,187,138,.3);
    transition: background .4s;
    z-index: 100;
}

.dc-status-dot.conectado {
    background: var(--green);
    box-shadow: 0 0 8px rgba(52,211,153,.5);
}

/* ─── Utilities ───────────────────────────────────────────── */
.u-num { font-variant-numeric: tabular-nums; }
body.dc-low-resource *,
body.dc-low-resource *::before,
body.dc-low-resource *::after {
    animation: none !important;
    transition: none !important;
}
</style>
</head>
<body class="is-standby">

<div class="display-wrap" id="displayWrap">

    <!-- Header persistente -->
    <header class="dc-header">
        <div class="dc-header-brand">
            <?php if ($logoEmpresaUrl !== ''): ?>
                <img class="dc-header-logo" src="<?= htmlspecialchars($logoEmpresaUrl) ?>" alt="<?= htmlspecialchars($nombreEmpresa) ?>">
            <?php endif; ?>
            <div>
                <div class="dc-header-empresa"><?= htmlspecialchars($nombreEmpresa) ?></div>
            </div>
        </div>
        <div>
            <div class="dc-header-standby">Esperando ser atendido</div>
            <div class="dc-header-modo" id="dcModoVenta">Caja Minorista</div>
        </div>
        <div>
            <div class="dc-header-clock u-num" id="dcClock">--:--:--</div>
            <div class="dc-header-fecha" id="dcFecha"></div>
        </div>
    </header>

    <!-- Contenido principal -->
    <main class="dc-main">
        <aside class="dc-peso-panel is-hidden" id="pesoPanelEl">
            <div class="dc-peso-label">Peso actual balanza</div>
            <div class="dc-peso-valor u-num" id="pesoValorEl">0.000 kg</div>
            <div class="dc-peso-meta">
                <span class="dc-peso-estado" id="pesoEstadoEl">Inestable</span>
                <span class="dc-peso-ayuda">Lectura en vivo</span>
            </div>
        </aside>

        <!-- ── STANDBY ───────────────────────────────────── -->
        <section class="dc-screen screen-standby active" id="screenStandby">
            <div class="standby-glow"></div>
            <div class="standby-inner">
                <div class="standby-tv-wrap">
                    <iframe id="standbyTvFrame" class="standby-tv-frame" src="<?= htmlspecialchars($tvEmbedUrl) ?>" title="Ofertas TV"></iframe>
                </div>
            </div>
        </section>

        <!-- ── VENDEDOR ──────────────────────────────────── -->
        <section class="dc-screen screen-vendedor" id="screenVendedor">
            <p class="vendedor-saludo">Usted está siendo atendido por</p>
            <div class="vendedor-card">
                <div class="vendedor-avatar">👤</div>
                <div class="vendedor-nombre" id="vendedorNombreEl">—</div>
            </div>
            <p class="vendedor-gracias">Gracias por su preferencia · <?= htmlspecialchars($nombreEmpresa) ?></p>
        </section>

        <!-- ── CARRITO ───────────────────────────────────── -->
        <section class="dc-screen screen-carrito" id="screenCarrito">
            <div class="carrito-header">
                <span class="ch-empresa"><?= htmlspecialchars($nombreEmpresa) ?></span>
                <div class="ch-vendedor-wrap">
                    <span class="ch-vendedor-label">Vendedor</span>
                    <span class="ch-vendedor-nombre" id="carritoVendedorEl">—</span>
                </div>
            </div>
            <div class="carrito-lista" id="carritoListaEl"></div>
            <div class="carrito-footer">
                <div class="cf-stats" id="cfStatsEl">
                    <!-- generado por JS -->
                </div>
                <div class="cf-total-wrap">
                    <div class="cf-total-label">Total</div>
                    <div class="cf-total-monto u-num" id="cfTotalEl">$0,00</div>
                </div>
            </div>
        </section>

        <!-- ── VENTA CERRADA ─────────────────────────────── -->
        <section class="dc-screen screen-cierre" id="screenCierre">
            <div class="cierre-inner">
                <div class="cierre-check">✓</div>
                <h2 class="cierre-titulo">¡Gracias por su compra!</h2>
                <div class="cierre-compra-label">Número de compra</div>
                <div class="cierre-compra-numero u-num" id="cierreCompraEl">—</div>
                <div class="cierre-resumen" id="cierreResumenEl">
                    <div class="cierre-resumen-item">
                        <div class="cierre-resumen-valor u-num" id="cierreResumenTotalEl">$0,00</div>
                        <div class="cierre-resumen-label">Total</div>
                    </div>
                    <div class="cierre-resumen-item">
                        <div class="cierre-resumen-valor u-num" id="cierreResumenArtEl">0</div>
                        <div class="cierre-resumen-label">Artículos</div>
                    </div>
                    <div class="cierre-resumen-item">
                        <div class="cierre-resumen-valor u-num" id="cierreResumenKgEl">0 kg</div>
                        <div class="cierre-resumen-label">Peso</div>
                    </div>
                    <div class="cierre-resumen-item">
                        <div class="cierre-resumen-valor u-num" id="cierreResumenUnEl">0 un</div>
                        <div class="cierre-resumen-label">Unidades</div>
                    </div>
                </div>
                <p class="cierre-gracias-sub">Indíquele este número al cajero para ubicar su compra</p>
            </div>
        </section>

        <!-- ── CANCELADA ─────────────────────────────────── -->
        <section class="dc-screen screen-cancelada" id="screenCancelada">
            <div class="cancelada-inner">
                <div class="cancelada-icon">⚠</div>
                <h2 class="cancelada-titulo">Operación cancelada</h2>
                <p class="cancelada-sub">Sin cargo · Su pedido fue descartado</p>
            </div>
        </section>

    </main>
</div>

<!-- Indicador de conexión -->
<div class="dc-status-dot" id="statusDot" title="Esperando señal de caja..."></div>

<script>
(function () {
    'use strict';

    // ── Formateo ──────────────────────────────────────────
    function fmtMoneda(n) {
        const num = Number(n) || 0;
        return num.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function fmtPeso(n) {
        const num = Number(n) || 0;
        // 3 decimales si tiene fracción, 0 si es entero
        if (num === Math.floor(num)) return num.toFixed(0);
        return num.toFixed(3).replace(/\.?0+$/, '');
    }

    function fmtEntero(n) {
        return String(Math.round(Number(n) || 0));
    }

    // ── Reloj ────────────────────────────────────────────
    const DISPLAY_LOW_RESOURCE_MODE = true;
    const DISPLAY_STANDBY_DESTACADOS_ENABLED = true;

    const clockEl = document.getElementById('dcClock');
    const fechaEl = document.getElementById('dcFecha');
    const standbyTvFrame = document.getElementById('standbyTvFrame');
    const standbyTvSrc = standbyTvFrame ? standbyTvFrame.getAttribute('src') : '';
    const pesoPanelEl = document.getElementById('pesoPanelEl');
    const pesoValorEl = document.getElementById('pesoValorEl');
    const pesoEstadoEl = document.getElementById('pesoEstadoEl');
    const cierreResumenTotalEl = document.getElementById('cierreResumenTotalEl');
    const cierreResumenArtEl = document.getElementById('cierreResumenArtEl');
    const cierreResumenKgEl = document.getElementById('cierreResumenKgEl');
    const cierreResumenUnEl = document.getElementById('cierreResumenUnEl');
    const modoVentaEl = document.getElementById('dcModoVenta');

    const DIAS  = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
    const MESES = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];

    function tickClock() {
        const now = new Date();
        const hh = String(now.getHours()).padStart(2,'0');
        const mm = String(now.getMinutes()).padStart(2,'0');
        const ss = String(now.getSeconds()).padStart(2,'0');
        clockEl.textContent = hh + ':' + mm + ':' + ss;
        fechaEl.textContent = DIAS[now.getDay()] + ' ' + now.getDate() + ' de ' + MESES[now.getMonth()];
    }

    if (DISPLAY_LOW_RESOURCE_MODE) {
        document.body.classList.add('dc-low-resource');
    }

    tickClock();
    setInterval(tickClock, DISPLAY_LOW_RESOURCE_MODE ? 5000 : 1000);

    // ── State machine ────────────────────────────────────
    const screens = {
        standby:      document.getElementById('screenStandby'),
        vendedor:     document.getElementById('screenVendedor'),
        carrito:      document.getElementById('screenCarrito'),
        cierre:       document.getElementById('screenCierre'),
        cancelada:    document.getElementById('screenCancelada'),
    };

    let estadoActual = 'standby';
    let autoTimer    = null;
    let ultimoPesoPayload = { visible: false, peso: 0, estable: false };
    let modoVentaActual = 'minorista';

    function normalizarModoVenta(valor) {
        return String(valor || '').toLowerCase() === 'mayorista' ? 'mayorista' : 'minorista';
    }

    function renderModoVenta() {
        if (!modoVentaEl) return;
        modoVentaEl.textContent = (modoVentaActual === 'mayorista') ? 'Caja Mayorista' : 'Caja Minorista';
    }

    function puedeMostrarPesoSegunEstado() {
        return estadoActual === 'vendedor' || estadoActual === 'carrito';
    }

    let tvStyleTimer = null;

    function activarStandbyTv() {
        if (!standbyTvFrame) return;
        if (!DISPLAY_STANDBY_DESTACADOS_ENABLED) {
            pausarStandbyTv();
            return;
        }
        if (standbyTvSrc && standbyTvFrame.getAttribute('src') !== standbyTvSrc) {
            standbyTvFrame.setAttribute('src', standbyTvSrc);
        }
        setTimeout(aplicarModoTvEmbebida, DISPLAY_LOW_RESOURCE_MODE ? 500 : 200);
        setTimeout(aplicarModoTvEmbebida, DISPLAY_LOW_RESOURCE_MODE ? 1800 : 700);
    }

    function pausarStandbyTv() {
        if (!standbyTvFrame) return;
        if (tvStyleTimer) {
            clearInterval(tvStyleTimer);
            tvStyleTimer = null;
        }
        if (standbyTvFrame.getAttribute('src') !== 'about:blank') {
            standbyTvFrame.setAttribute('src', 'about:blank');
        }
    }

    function cambiarEstado(nombre) {
        if (autoTimer) { clearTimeout(autoTimer); autoTimer = null; }
        Object.entries(screens).forEach(function([k, el]) {
            el.classList.toggle('active', k === nombre);
        });
        estadoActual = nombre;
        document.body.classList.toggle('is-standby', nombre === 'standby');
        if (nombre === 'standby') {
            activarStandbyTv();
        } else {
            pausarStandbyTv();
        }
        actualizarPesoPanel(ultimoPesoPayload);
    }

    function aplicarModoTvEmbebida() {
        if (!standbyTvFrame) return;
        try {
            const doc = standbyTvFrame.contentDocument || (standbyTvFrame.contentWindow && standbyTvFrame.contentWindow.document);
            if (!doc) return;
            const styleId = 'balmanzEmbedTvStyle';
            if (doc.getElementById(styleId)) return;

            const st = doc.createElement('style');
            st.id = styleId;
            st.textContent = [
                '.tv-header{display:none !important;}',
                '#tvWeather{display:none !important;}',
                '.tv-body{padding-top:8px !important;}',
                '.tv-lista tbody td{font-size:18px !important;padding:8px 6px !important;}',
                '.tv-prod{font-size:22px !important;line-height:1.05 !important;}',
                '.tv-precio{font-size:30px !important;white-space:nowrap !important;overflow-wrap:normal !important;word-break:normal !important;display:inline !important;}',
                '.tv-precio-old{font-size:14px !important;white-space:nowrap !important;display:inline !important;}',
                '.tv-precio-meta{font-size:11px !important;white-space:nowrap !important;}',
                '.tv-spotlight-price,.tv-spotlight-price *{white-space:nowrap !important;overflow-wrap:normal !important;word-break:keep-all !important;text-wrap:nowrap !important;display:block !important;line-height:1.08 !important;padding-bottom:.10em !important;transform:none !important;}',
                '.tv-spotlight-old{white-space:nowrap !important;overflow-wrap:normal !important;word-break:keep-all !important;text-wrap:nowrap !important;}',
                '.tv-spotlight-content{overflow:visible !important;}',
                '.tv-spotlight,.tv-spotlight *{animation:none !important;transition:none !important;}',
                '.tv-spotlight-media img,.tv-spotlight-media video{animation:none !important;transform:none !important;object-fit:contain !important;object-position:center !important;max-width:calc(100% - 8px) !important;max-height:calc(100% - 8px) !important;}',
                '.tv-spotlight-media-bg{display:none !important;}',
                '.tv-marquee-track,.tv-marquee-icon{animation:none !important;}',
                '@media (max-height:760px){.tv-prod-thumb{width:40px !important;height:40px !important;}.tv-prod{font-size:19px !important;}.tv-precio{font-size:26px !important;}}'
            ].join('');
            (doc.head || doc.documentElement).appendChild(st);
        } catch (_) {}
    }

    if (standbyTvFrame) {
        standbyTvFrame.addEventListener('load', function () {
            setTimeout(aplicarModoTvEmbebida, 120);
            setTimeout(aplicarModoTvEmbebida, 700);
        });
    }

    // ── Renderizado de cada estado ───────────────────────

    function mostrarStandby() {
        cambiarEstado('standby');
    }

    function actualizarPesoPanel(payload) {
        ultimoPesoPayload = payload || { visible: false, peso: 0, estable: false };
        const visible = puedeMostrarPesoSegunEstado();
        pesoPanelEl.classList.toggle('is-hidden', !visible);
        if (!visible) return;
        const hayLectura = !!(payload && payload.visible);
        // Si el panel muestra 0/sin señal, forzar re-render cuando llegue dato válido
        if (!hayLectura) ultimoPesoKey = '';
        const peso = hayLectura ? (Number(payload.peso) || 0) : 0;
        const estable = !!(hayLectura && payload.estable);
        pesoValorEl.textContent = fmtPeso(peso) + ' kg';
        pesoEstadoEl.textContent = hayLectura ? (estable ? 'Estable' : 'Inestable') : 'Sin señal';
        pesoPanelEl.classList.toggle('is-estable', estable);
    }

    function extraerPesoDisplayDesdeFuente(source) {
        if (!source || typeof source !== 'object') return 0;
        const neto = Number(source.peso_neto_kg);
        const bruto = Number(source.peso_kg);
        const simple = Number(source.peso);
        if (Number.isFinite(neto) && neto > 0) return neto;
        if (Number.isFinite(bruto) && bruto > 0) return bruto;
        if (Number.isFinite(simple) && simple > 0) return simple;
        if (Number.isFinite(neto) && neto >= 0) return neto;
        if (Number.isFinite(bruto) && bruto >= 0) return bruto;
        if (Number.isFinite(simple) && simple >= 0) return simple;
        return 0;
    }

    let pesoPollEnCurso = false;
    let ultimoPesoKey = '';
    let ultimoPesoBroadcastTs = 0;
    const DISPLAY_PESO_POLL_MS = DISPLAY_LOW_RESOURCE_MODE ? 2000 : 1200;
    const DISPLAY_STORAGE_POLL_MS = DISPLAY_LOW_RESOURCE_MODE ? 4000 : 2500;
    const DISPLAY_SERVER_POLL_MS = DISPLAY_LOW_RESOURCE_MODE ? 5000 : 3000;
    const DISPLAY_SOLICITAR_ESTADO_MS = DISPLAY_LOW_RESOURCE_MODE ? 7000 : 5000;
    const DISPLAY_SERVER_FALLBACK_MS = DISPLAY_LOW_RESOURCE_MODE ? 3500 : DISPLAY_SERVER_POLL_MS;
    const DISPLAY_PESO_FALLBACK_MS = DISPLAY_LOW_RESOURCE_MODE ? 5000 : DISPLAY_PESO_POLL_MS;

    async function leerPesoDirecto() {
        if (!puedeMostrarPesoSegunEstado()) {
            actualizarPesoPanel({ visible: false, peso: 0, estable: false });
            return;
        }
        // Si la caja local ya está emitiendo peso por BroadcastChannel,
        // evitar fetch directo para ahorrar CPU/red.
        if (ch && (Date.now() - ultimoPesoBroadcastTs) < 2500 && ultimoPesoPayload && ultimoPesoPayload.visible) {
            return;
        }
        if (pesoPollEnCurso) return;
        pesoPollEnCurso = true;
        try {
            const response = await fetch('api_caja.php?action=peso&_=' + Date.now(), { cache: 'no-store' });
            const data = await response.json();
            if (data && data.success && data.data) {
                const fuente = (data.data && typeof data.data === 'object') ? data.data : {};
                const peso = extraerPesoDisplayDesdeFuente(fuente);
                const estable = !!fuente.estable;
                const key = peso.toFixed(3) + '|' + (estable ? '1' : '0');
                if (key !== ultimoPesoKey) {
                    ultimoPesoKey = key;
                    actualizarPesoPanel({ visible: true, peso: peso, estable: estable });
                }
            } else {
                actualizarPesoPanel({ visible: false, peso: 0, estable: false });
            }
        } catch (e) {
            actualizarPesoPanel({ visible: false, peso: 0, estable: false });
        } finally {
            pesoPollEnCurso = false;
        }
    }

    function mostrarVendedor(payload) {
        document.getElementById('vendedorNombreEl').textContent =
            String(payload.nombre || '—').toUpperCase();
        cambiarEstado('vendedor');
    }

    function mostrarCarrito(payload) {
        const vendedor = String(payload.vendedor || '—').toUpperCase();
        document.getElementById('carritoVendedorEl').textContent = vendedor;

        // Items
        const lista = document.getElementById('carritoListaEl');
        lista.innerHTML = '';

        (payload.items || []).forEach(function(item, idx) {
            const unidad   = String(item.unidad || 'KG').toUpperCase();
            const esUnidad = ['UN','U','UND','UNIDAD'].includes(unidad);
            const cantTxt  = esUnidad
                ? fmtEntero(item.cantidad) + ' ' + unidad
                : fmtPeso(item.cantidad)   + ' ' + unidad;
            const precioTxt = '$' + fmtMoneda(item.precio) + '/' + unidad;

            const div = document.createElement('div');
            div.className = 'ci-item';
            div.style.setProperty('--i', idx);
            div.innerHTML =
                '<div class="ci-left">' +
                    '<div class="ci-num">#' + (idx + 1) + '</div>' +
                    '<div class="ci-nombre">' + escHtml(String(item.nombre || '')) + '</div>' +
                    '<div class="ci-meta">' +
                        '<span class="ci-chip">' + escHtml(cantTxt) + '</span>' +
                        '<span class="ci-chip">' + precioTxt + '</span>' +
                    '</div>' +
                '</div>' +
                '<div>' +
                    '<div class="ci-subtotal">$' + fmtMoneda(item.subtotal) + '</div>' +
                    '<div class="ci-subtotal-label">subtotal</div>' +
                '</div>';
            lista.appendChild(div);
        });

        // Footer stats
        const stats = document.getElementById('cfStatsEl');
        const parts = [];

        const art = Number(payload.articulos) || 0;
        parts.push({ valor: art + (art === 1 ? ' artículo' : ' artículos'), label: 'cant.' });

        const kg  = Number(payload.kg) || 0;
        if (kg > 0) {
            parts.push({ valor: fmtPeso(kg) + ' kg', label: 'peso' });
        }

        const uni = Number(payload.unidades) || 0;
        if (uni > 0) {
            parts.push({ valor: fmtEntero(uni) + ' un.', label: 'unidades' });
        }

        stats.innerHTML = parts.map(function(p, i) {
            return (i > 0 ? '<div class="cf-sep"></div>' : '') +
                '<div class="cf-stat-item">' +
                    '<span class="cf-stat-valor">' + escHtml(p.valor) + '</span>' +
                    '<span class="cf-stat-label">' + p.label + '</span>' +
                '</div>';
        }).join('');

        document.getElementById('cfTotalEl').textContent = '$' + fmtMoneda(payload.total);

        cambiarEstado('carrito');
        // Auto-scroll al final para que el item más nuevo se vea
        requestAnimationFrame(function() { lista.scrollTop = lista.scrollHeight; });
    }

    function mostrarCierre(payload) {
        document.getElementById('cierreCompraEl').textContent = payload.numeroCompra ? ('N° ' + payload.numeroCompra) : '—';
        cierreResumenTotalEl.textContent = '$' + fmtMoneda(payload.total || 0);
        cierreResumenArtEl.textContent = fmtEntero(payload.articulos || 0);
        cierreResumenKgEl.textContent = fmtPeso(payload.kg || 0) + ' kg';
        cierreResumenUnEl.textContent = fmtEntero(payload.unidades || 0) + ' un';
        cambiarEstado('cierre');
        autoTimer = setTimeout(mostrarStandby, 6000);
    }

    function mostrarCancelada(payload) {
        cambiarEstado('cancelada');
        // Si había vendedor, vuelve a vendedor; si no, a standby
        const nombreVendedor = payload && payload.vendedor;
        autoTimer = setTimeout(function() {
            if (nombreVendedor) {
                mostrarVendedor({ nombre: nombreVendedor });
            } else {
                mostrarStandby();
            }
        }, 3500);
    }

    // ── Seguridad: escape HTML ────────────────────────────
    function escHtml(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // ── BroadcastChannel ─────────────────────────────────
    const statusDot = document.getElementById('statusDot');
    const ch = window.BroadcastChannel ? new BroadcastChannel('balmanz_display') : null;
    const DISPLAY_BROADCAST_ONLY_MODE = !!(DISPLAY_LOW_RESOURCE_MODE && ch);
    if (!ch) {
        statusDot.title = 'Sin BroadcastChannel; usando sincronización por API/storage';
    } else if (DISPLAY_BROADCAST_ONLY_MODE) {
        statusDot.title = 'Sincronizacion liviana por BroadcastChannel';
    }

    const onDisplayPayload = function(msg) {
        if (!msg || typeof msg.type !== 'string') return;

        if (msg.modo_venta) {
            modoVentaActual = normalizarModoVenta(msg.modo_venta);
            renderModoVenta();
        }

        statusDot.classList.add('conectado');

        switch (msg.type) {
            case 'standby':
                mostrarStandby();
                break;
            case 'vendedor':
                mostrarVendedor(msg);
                break;
            case 'carrito':
                mostrarCarrito(msg);
                break;
            case 'venta_cerrada':
                mostrarCierre(msg);
                break;
            case 'cancelada':
                mostrarCancelada(msg);
                break;
            case 'peso':
                ultimoPesoBroadcastTs = Date.now();
                actualizarPesoPanel({
                    visible: Object.prototype.hasOwnProperty.call(msg, 'visible') ? !!msg.visible : true,
                    peso: extraerPesoDisplayDesdeFuente(msg),
                    estable: !!msg.estable
                });
                break;
            default:
                break;
        }
    };

    const onDisplayMessage = function(ev) {
        onDisplayPayload(ev && ev.data);
    };

    if (ch) {
        if (typeof ch.addEventListener === 'function') {
            ch.addEventListener('message', onDisplayMessage);
        } else {
            ch.onmessage = onDisplayMessage;
        }
    }

    function leerEstadoStorage() {
        try {
            const raw = localStorage.getItem('balmanz_display_state');
            if (!raw) return;
            const parsed = JSON.parse(raw);
            if (!parsed || !parsed.payload) return;
            onDisplayPayload(parsed.payload);
        } catch (e) {}
    }

    window.addEventListener('storage', function(ev) {
        if (!ev || ev.key !== 'balmanz_display_state' || !ev.newValue) return;
        try {
            const parsed = JSON.parse(ev.newValue);
            if (!parsed || !parsed.payload) return;
            onDisplayPayload(parsed.payload);
        } catch (e) {}
    });

    if (!DISPLAY_BROADCAST_ONLY_MODE) {
        leerEstadoStorage();
        setInterval(leerEstadoStorage, DISPLAY_STORAGE_POLL_MS);
    }

    // Pide el estado actual a caja (por si la página se abre tarde)
    if (ch) {
        ch.postMessage({ type: 'solicitar_estado' });
        setInterval(function() {
            try { ch.postMessage({ type: 'solicitar_estado' }); } catch (e) {}
        }, DISPLAY_SOLICITAR_ESTADO_MS);
    }

    let ultimoEstadoServidorTs = 0;
    async function leerEstadoServidor() {
        try {
            const res = await fetch('api_caja.php?action=get_display_estado&_=' + Date.now(), { cache: 'no-store' });
            const json = await res.json();
            if (!json || !json.success || !json.data || !json.data.payload) return;
            const ts = Number(json.data.timestamp_ms || 0);
            if (ts <= 0 || ts <= ultimoEstadoServidorTs) return;
            ultimoEstadoServidorTs = ts;
            onDisplayPayload(json.data.payload);
        } catch (e) {}
    }

    leerEstadoServidor();
    setInterval(leerEstadoServidor, DISPLAY_BROADCAST_ONLY_MODE ? DISPLAY_SERVER_FALLBACK_MS : DISPLAY_SERVER_POLL_MS);
    renderModoVenta();

    // Peso en vivo directo desde API para que funcione aunque la pantalla esté en otra máquina
    leerPesoDirecto();
    setInterval(leerPesoDirecto, DISPLAY_BROADCAST_ONLY_MODE ? DISPLAY_PESO_FALLBACK_MS : DISPLAY_PESO_POLL_MS);

})();
</script>
</body>
</html>
