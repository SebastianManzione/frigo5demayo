<?php
/**
 * ingreso_stock.php
 * Igual que caja.php pero solo con el modo ingreso de mercadería/stock.
 * Sin vendedores, sin carrito de ventas, sin modo mayorista/minorista.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/config_servidor.php';

$modoInterfazBoot = strtolower((string)(BALMANZ_MODO_INTERFAZ ?? $_SESSION['balmanz_modo_interfaz'] ?? 'teclado'));
$modoInterfazBoot = $modoInterfazBoot === 'neo' ? 'neo' : 'teclado';

$balanzaNumeroBoot = (int)(defined('BALMANZ_BALANZA_NUMERO') ? BALMANZ_BALANZA_NUMERO : 1);
if ($balanzaNumeroBoot < 1) {
    $balanzaNumeroBoot = 1;
}
$balanza2HabilitadaBoot = (int)(defined('BALMANZ_BALANZA_2_HABILITADA') ? BALMANZ_BALANZA_2_HABILITADA : 0) === 1;
$balanzaSecundariaDisponibleBoot = $balanza2HabilitadaBoot && defined('BALMANZ_PUERTO_SECUNDARIO') && trim((string)BALMANZ_PUERTO_SECUNDARIO) !== '';
$balanza2CacheBoot = $balanza2HabilitadaBoot && is_file(__DIR__ . '/tmp_peso_cache_b2.json');

// Dual hardware (B1+B2) solo si está habilitada la balanza 2.
if ($balanza2HabilitadaBoot && ($balanzaSecundariaDisponibleBoot || $balanza2CacheBoot)) {
    $balanzasDisponiblesBoot = [1, 2];
    if ($balanzaNumeroBoot !== 1 && $balanzaNumeroBoot !== 2) {
        $balanzaNumeroBoot = 1;
    }
} else {
    $balanzasDisponiblesBoot = [$balanzaNumeroBoot];
}
$balanzasDisponiblesBoot = array_values(array_unique(array_map('intval', $balanzasDisponiblesBoot)));
if (!$balanza2HabilitadaBoot && $balanzaNumeroBoot === 2) {
    $balanzaNumeroBoot = 1;
    $balanzasDisponiblesBoot = [1];
}

// Modo de venta activo para registrar el origen de cada ingreso de stock
$_modoVentaSession = strtolower(trim((string)($_SESSION['balmanz_modo_venta'] ?? '')));
$modoVentaBoot = ($_modoVentaSession === 'mayorista') ? 'mayorista' : 'minorista';
if ($modoVentaBoot !== 'mayorista' && defined('BALMANZ_MODO_VENTA_PREDETERMINADO')) {
    $modoVentaBoot = (BALMANZ_MODO_VENTA_PREDETERMINADO === 'mayorista') ? 'mayorista' : 'minorista';
}
$appClassesBoot = 'app sin-vendedor'
    . ($modoInterfazBoot === 'neo' ? ' neo-mode' : '')
    . ($modoVentaBoot === 'mayorista' ? ' modo-mayorista' : ' modo-minorista')
    . ' ingreso-stock-app';
$headerClassesBoot = 'header sin-vendedor';
$esModoCocinaBoot = balmanzEsModoPreparacionPedidos();
$volverUrlBoot = $esModoCocinaBoot ? 'cocina.php' : 'caja.php';
$volverTituloBoot = $esModoCocinaBoot ? 'Volver a Cocina' : 'Volver a Caja';
$volverSinClaveBoot = $esModoCocinaBoot;
$pcIdBoot = defined('PC_ID') ? PC_ID : '';
$idUsuarioBoot = 1;
$pesoManualDefaultBoot = (int)(defined('BALMANZ_PESO_MANUAL_DEFAULT') ? BALMANZ_PESO_MANUAL_DEFAULT : 0);
$claveSupervisorIngresoBoot = defined('BALMANZ_CLAVE_SUPERVISOR_INGRESO') ? (string)BALMANZ_CLAVE_SUPERVISOR_INGRESO : '';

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Ingreso de Stock · Balmanz</title>
    <link rel="stylesheet" href="caja.css?v=<?= (int)@filemtime(__DIR__ . '/caja.css') ?>">
    <style>
        /* === INGRESO STOCK: ajustes sobre el layout base de caja.css === */

        /* Botón peso manual: ancho completo */
        #btnPesoManualIngreso {
            display: inline-flex;
            width: 100%;
            margin-top: 8px;
            justify-content: center;
        }

        /* === LAYOUT: 2 columnas (panel-entrada izq + panel-carrito con numpad der) === */
        /* Anular sin-vendedor: restaurar contenido 2 col y mostrar panel-carrito */
        .ingreso-stock-app.neo-mode.sin-vendedor .contenido,
        .ingreso-stock-app.sin-vendedor .contenido {
            grid-template-columns: minmax(0, 1.55fr) minmax(280px, 0.45fr) !important;
        }
        .ingreso-stock-app.neo-mode.sin-vendedor .panel-carrito,
        .ingreso-stock-app.sin-vendedor .panel-carrito {
            display: flex !important;
            flex-direction: column;
            gap: 10px;
        }

        /* Panel entrada: grid 2 col interno — balanza col1 + código col2 en misma fila */
        .ingreso-stock-app .panel-entrada,
        .ingreso-stock-app.neo-mode.sin-vendedor .panel-entrada,
        .ingreso-stock-app.sin-vendedor .panel-entrada {
            display: grid !important;
            grid-template-columns: minmax(0, 2fr) minmax(110px, 1fr) !important;
            grid-template-rows: unset !important;
            grid-auto-rows: auto !important;
            align-content: start !important;
            gap: 10px !important;
            flex-direction: unset !important;
            overflow: hidden !important;
        }

        /* Balanza: col 1, row 1 */
        .ingreso-stock-app .weight-panel {
            grid-column: 1 !important;
            grid-row: 1 !important;
            margin-bottom: 0;
        }

        /* Código artículo: col 2, row 1 — misma fila que balanza */
        .ingreso-stock-app .codigo-section {
            grid-column: 2 !important;
            grid-row: 1 !important;
            display: flex !important;
            align-self: start;
        }

        /* Info artículo: col 1, row 2 */
        .ingreso-stock-app .articulo-info {
            grid-column: 1 !important;
            grid-row: 2 !important;
            display: block !important;
            min-height: 54px;
            max-height: 130px;
            overflow-y: auto;
        }

        /* Accesos directos: span full width, row 3 */
        .ingreso-stock-app #ingresoInlineAtajos {
            grid-column: 1 / -1 !important;
            grid-row: 3 !important;
            display: flex;
            flex-direction: column;
            gap: 8px;
            min-height: 0;
            overflow: hidden;
        }
        .ingreso-stock-app #accesosProductosDirectos {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
        }

        /* Panel carrito: flex column, numpad crece, botones al fondo */
        .ingreso-stock-app .panel-carrito {
            display: flex !important;
            flex-direction: column;
            gap: 8px;
            min-height: 0;
            overflow: hidden;
        }
        .ingreso-stock-app #ingresoAccionesLote {
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        /* Lista de últimos ingresos: visible entre Ver lote y el teclado */
        .ingreso-stock-app #carritoVacio {
            flex: 0 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 48px;
            padding: 10px 12px;
            border-radius: 12px;
            border: 1px dashed rgba(201, 162, 39, 0.35);
            color: #c4b58a;
            font-size: 13px;
            font-weight: 700;
            background: rgba(20, 16, 8, 0.45);
            text-align: center;
        }
        .ingreso-stock-app #carritoContenido {
            flex: 1 1 auto;
            min-height: 0;
            max-height: min(34vh, 320px);
            display: none;
            flex-direction: column;
            gap: 6px;
            overflow: hidden;
            border-radius: 12px;
            border: 1px solid rgba(201, 162, 39, 0.22);
            background: rgba(15, 12, 6, 0.55);
            padding: 8px;
        }
        .ingreso-stock-app #carritoContenido .carrito-items {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 6px;
            padding-right: 2px;
        }
        .ingreso-stock-app #carritoContenido .carrito-item {
            position: relative;
            display: grid;
            grid-template-columns: 28px minmax(0, 1fr) auto;
            gap: 8px;
            align-items: start;
            padding: 8px 28px 8px 8px;
            border-radius: 10px;
            border: 1px solid rgba(201, 162, 39, 0.18);
            background: rgba(32, 26, 14, 0.9);
        }
        .ingreso-stock-app #carritoContenido .item-icono {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(201, 162, 39, 0.16);
            font-size: 14px;
        }
        .ingreso-stock-app #carritoContenido .item-detalles {
            min-width: 0;
        }
        .ingreso-stock-app #carritoContenido .item-codigo {
            font-size: 11px;
            color: #a8a29e;
            font-weight: 700;
        }
        .ingreso-stock-app #carritoContenido .item-nombre {
            font-size: 13px;
            font-weight: 800;
            color: #f5f0e1;
            line-height: 1.2;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .ingreso-stock-app #carritoContenido .item-cantidad {
            font-size: 12px;
            color: #f5d87a;
            font-weight: 800;
            margin-top: 2px;
        }
        .ingreso-stock-app #carritoContenido .item-meta {
            display: none;
        }
        .ingreso-stock-app #carritoContenido .item-valores {
            text-align: right;
            align-self: center;
        }
        .ingreso-stock-app #carritoContenido .item-precio {
            font-size: 13px;
            font-weight: 900;
            color: #fbbf24;
        }
        .ingreso-stock-app #carritoContenido .item-subtexto {
            display: none;
        }
        .ingreso-stock-app #carritoContenido .item-remove {
            position: absolute;
            top: 4px;
            right: 4px;
            width: 24px;
            height: 24px;
            border: none;
            border-radius: 6px;
            background: rgba(239, 68, 68, 0.2);
            color: #fca5a5;
            font-size: 16px;
            line-height: 1;
            cursor: pointer;
        }
        .ingreso-stock-app #carritoContenido .carrito-resumen {
            display: flex !important;
            flex-wrap: wrap;
            gap: 8px 12px;
            padding-top: 6px;
            border-top: 1px solid rgba(201, 162, 39, 0.2);
            font-size: 12px;
            color: #d6d3d1;
        }
        .ingreso-stock-app #carritoContenido .resumen-row {
            display: flex;
            gap: 6px;
            align-items: baseline;
        }
        .ingreso-stock-app #carritoContenido .resumen-label {
            opacity: 0.75;
        }
        .ingreso-stock-app #carritoContenido .resumen-valor {
            font-weight: 900;
            color: #f5d87a;
        }
        .ingreso-stock-app .panel-carrito .carrito-keypad-wrap {
            display: grid !important;
            flex-shrink: 0;
            width: 100%;
            gap: 10px;
            padding: 10px;
            border-radius: 14px;
            border: 1px solid rgba(201, 162, 39, 0.24);
            background: linear-gradient(180deg, #141414 0%, #211a10 100%);
        }
        .ingreso-stock-app .panel-carrito .carrito-keypad-btn {
            min-height: clamp(62px, 8.2vh, 82px);
            font-size: clamp(18px, 2.5vh, 21px);
            border-radius: 12px;
        }
        .ingreso-stock-app .panel-carrito .carrito-keypad-btn.accion,
        .ingreso-stock-app .panel-carrito .carrito-keypad-btn.peligro {
            font-size: clamp(12px, 1.55vh, 14px);
        }
        .ingreso-stock-app .panel-carrito .carrito-keypad-btn.enter {
            min-height: clamp(74px, 9.4vh, 96px);
            font-size: clamp(15px, 2.05vh, 18px);
            letter-spacing: 0.45px;
            border: 1px solid rgba(212, 175, 55, 0.32);
            box-shadow: 0 10px 24px rgba(201, 162, 39, 0.2);
        }
        .ingreso-stock-app .panel-carrito .action-buttons {
            flex-direction: column;
            gap: 6px;
            padding: 0;
            border: none;
            flex-shrink: 0;
            margin-top: auto;
        }
        .btn-ver-lote {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 14px;
            border-radius: 8px;
            border: 1px solid rgba(201,162,39,0.45);
            background: rgba(201,162,39,0.12);
            color: #f5d87a;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            justify-content: center;
        }
        .btn-ver-lote:hover { background: rgba(201,162,39,0.24); }
        .btn-reimprimir-lote {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 9px 14px;
            border-radius: 8px;
            border: 1px solid rgba(59,130,246,0.45);
            background: linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%);
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            width: 100%;
            justify-content: center;
        }

        /* Modal lote ingreso */
        #neoModalLoteBody .neo-carrito-modal-list { max-height: 52vh; overflow-y: auto; }
        #neoModalLoteBody .neo-carrito-modal-item-main { min-width: 0; flex: 1 1 auto; }
        #neoModalLoteResumen {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            padding: 10px 0 0;
            font-size: 13px;
            color: #cbd5e1;
            border-top: 1px solid rgba(201,162,39,0.2);
            margin-top: 8px;
        }
        #neoModalLoteBody .neo-modal-tools {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: stretch;
        }
        #neoModalLoteBody .neo-modal-tools .neo-modal-btn {
            flex: 1 1 180px;
            min-height: 42px;
            justify-content: center;
        }
    </style>
</head>
<body>

<a href="config_servidor.php" id="updateBadge" class="update-badge" style="display:none;" title="Hay una nueva versión disponible">Nueva versión disponible</a>

<div class="<?= htmlspecialchars($appClassesBoot, ENT_QUOTES, 'UTF-8') ?>">

    <!-- HEADER -->
    <div class="<?= htmlspecialchars($headerClassesBoot, ENT_QUOTES, 'UTF-8') ?>">
        <div class="header-top">
            <div class="header-brand">
                <img src="<?= htmlspecialchars($logoUrlBoot, ENT_QUOTES, 'UTF-8') ?>" alt="Frigo 5 de Mayo" class="header-brand-logo" onerror="this.style.display='none'">
                <div class="header-brand-text">Ingreso de Stock · Frigo5deMayo</div>
            </div>
            <div class="header-tools">
                <div class="vendedor-actual" id="vendedorActualInfo">Iniciando lote...</div>
                <button type="button" class="btn-volver-vendedor" id="btn-volver-app" onclick="IS.irACajaDesdeIngresoStock()" style="display:inline-flex;"><?= htmlspecialchars($esModoCocinaBoot ? '← Volver a Cocina' : '← Volver a Caja', ENT_QUOTES, 'UTF-8') ?></button>
                <div class="ingreso-stock-badge activo-siempre" id="badgeLoteIngreso">Lote #--</div>
                <div class="ingreso-stock-badge" id="badgeItemsIngreso" style="background:rgba(99,102,241,.22);color:#a5b4fc;">0 item(s)</div>
                <div class="header-clock" id="headerClock">--/--/---- --:--:--</div>
            </div>
        </div>
    </div>

    <!-- CONTENIDO -->
    <div class="contenido">

        <!-- PANEL ENTRADA (columna izquierda) -->
        <div class="panel-entrada">

            <!-- Balanza: grid col 1, row 1 -->
            <div class="weight-panel">
                <div class="weight-label" id="weightLabel">BALANZA #<?= (int)$balanzaNumeroBoot ?></div>
                <div class="weight-display" id="pesoDisplay">0,000</div>
                <div class="peso-unidad">kg</div>
                <div class="stability-indicator leyendo" id="estabilidadDisplay">⏳ Leyendo...</div>
                <div id="hintEsperaCeroBalanza" style="display:none;margin-top:8px;padding:8px 10px;border-radius:8px;background:rgba(245,158,11,.18);border:1px solid rgba(245,158,11,.45);color:#fcd34d;font-size:13px;font-weight:800;text-align:center;line-height:1.3;">
                    ⬇ Sacá la mercadería · esperando CERO en balanza
                </div>
                <button type="button" class="producto-touch-quick-btn" id="btnPesoManualIngreso" onclick="ejecutarAccionIngresoTouch('peso_manual')">⚖️ Peso manual</button>
            </div>

            <!-- Código artículo: grid col 2, row 1 (misma fila que balanza) -->
            <div class="codigo-section">
                <label class="codigo-label" for="codigoInput" id="codigoLabel">Código Artículo:</label>
                <input
                    type="text"
                    id="codigoInput"
                    class="codigo-input"
                    placeholder="001"
                    maxlength="20"
                    inputmode="numeric"
                    autofocus
                />
            </div>

            <!-- Info del producto: grid col 1, row 2 -->
            <div class="articulo-info" id="articuloInfo"></div>

            <!-- Accesos directos: grid col 1/-1 (full width), row 3 -->
            <div class="neo-inline-atajos" id="ingresoInlineAtajos">
                <div class="neo-inline-atajos-header">
                    <span class="neo-inline-atajos-titulo">ACCESOS DIRECTOS DE PRODUCTO</span>
                    <button type="button" class="neo-inline-config-btn" onclick="IS.abrirConfigAtajosIngreso()">⚙ Configurar</button>
                </div>
                <div class="neo-inline-atajos-grid" id="accesosProductosDirectos">
                    <div class="neo-inline-empty">Cargando...</div>
                </div>
            </div>

        </div>

        <!-- PANEL CARRITO (columna derecha: botones + numpad) -->
        <div class="panel-carrito">

            <!-- Ver lote -->
            <div id="ingresoAccionesLote">
                <button type="button" class="btn-ver-lote" onclick="IS.abrirModalLoteIngreso()">
                    📋 Ver lote (<span id="badgeItemsLoteModal">0</span> items)
                </button>
                <button type="button" class="btn-reimprimir-lote" onclick="IS.reimprimirUltimoTicketLote()">
                    🖨 Reimprimir ticket lote
                </button>
            </div>

            <!-- Últimos artículos del lote (visible) -->
            <div id="carritoVacio">Sin ingresos aún</div>
            <div id="carritoContenido" style="display:none;">
                <div class="carrito-items" id="carritoItems"></div>
                <div class="carrito-resumen">
                    <div class="resumen-row"><span class="resumen-label">Ingresos</span><span class="resumen-valor" id="resumenCantidad">0</span></div>
                    <div class="resumen-row"><span class="resumen-label">KG</span><span class="resumen-valor" id="resumenKg">0,000</span></div>
                    <div class="resumen-row"><span class="resumen-label">UN</span><span class="resumen-valor" id="resumenUN">0</span></div>
                </div>
            </div>

            <!-- Teclado numérico (clases de caja para heredar estilos grandes) -->
            <div class="carrito-keypad-wrap" id="ingresoTouchNumpad">
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaIngresoTouch('7')">7</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaIngresoTouch('8')">8</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaIngresoTouch('9')">9</button>
                <button type="button" class="carrito-keypad-btn peligro" onclick="presionarTeclaIngresoTouch('backspace')">Borrar</button>

                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaIngresoTouch('4')">4</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaIngresoTouch('5')">5</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaIngresoTouch('6')">6</button>
                <button type="button" class="carrito-keypad-btn accion" onclick="presionarTeclaIngresoTouch('clear')">Limpiar</button>

                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaIngresoTouch('1')">1</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaIngresoTouch('2')">2</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaIngresoTouch('3')">3</button>
                <button type="button" class="carrito-keypad-btn accion" onclick="presionarTeclaIngresoTouch('00')">00</button>

                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaIngresoTouch('0')">0</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaIngresoTouch(',')">,</button>
                <button type="button" class="carrito-keypad-btn accion enter" onclick="presionarTeclaIngresoTouch('enter')">Enter</button>
            </div>

            <!-- Botones de acción al fondo -->
            <div class="action-buttons">
                <button class="btn-action btn-finalizar" onclick="IS.cerrarLoteTactil()">
                    📤 CERRAR LOTE
                </button>
                <button class="btn-action btn-cancelar" onclick="IS.limpiarCarrito()">
                    🗑 BORRAR TODO
                </button>
            </div>

        </div>

    </div><!-- /contenido -->

    <div class="footer-brand">
        <img src="<?= htmlspecialchars($logoUrlBoot, ENT_QUOTES, 'UTF-8') ?>" alt="Frigo 5 de Mayo" class="footer-brand-logo" onerror="this.style.display='none'">
        <span>Frigo5deMayo · Ingreso de Stock</span>
    </div>
</div>

<!-- Modal Neo (info) -->
<div class="neo-modal-overlay" id="neoModalOverlay" style="display:none;">
    <div class="neo-modal" role="dialog" aria-modal="true" aria-labelledby="neoModalTitle">
        <div class="neo-modal-head">
            <div class="neo-modal-title" id="neoModalTitle">Información</div>
            <button type="button" class="neo-modal-close" onclick="IS.cerrarModal()">Cerrar</button>
        </div>

        <div class="neo-modal-body" id="neoModalDepositosBody">
            <div class="neo-modal-tools">
                <div class="neo-modal-input" style="display:flex;align-items:center;">El depósito se asigna al procesar el lote en Revisión de Ingresos.</div>
                <button type="button" class="neo-modal-btn secundario" onclick="IS.cerrarModal()">Cerrar</button>
            </div>
        </div>

        <div class="neo-modal-body" id="neoModalProveedoresBody" style="display:none;">
            <div class="neo-modal-tools">
                <div class="neo-modal-input" style="display:flex;align-items:center;">El proveedor se asigna al procesar el lote en Revisión de Ingresos.</div>
                <button type="button" class="neo-modal-btn secundario" onclick="IS.cerrarModal()">Cerrar</button>
            </div>
        </div>

        <div class="neo-modal-body" id="neoModalProductosBody" style="display:none;">
            <div class="neo-modal-tools">
                <input
                    type="text"
                    id="neoModalProductoInput"
                    class="neo-modal-input"
                    placeholder="Buscar por nombre o código"
                    oninput="IS.programarBusquedaProductosModalIngreso()"
                    onkeydown="if(event.key==='Enter'){event.preventDefault(); IS.buscarProductosModalIngresoManual();}"
                >
                <button type="button" class="neo-modal-btn" onclick="IS.buscarProductosModalIngresoManual()">Buscar</button>
                <button type="button" class="neo-modal-btn secundario" onclick="IS.cerrarModal()">Cerrar</button>
            </div>
            <div class="selector-productos-resultados" id="neoModalProductosGrid"></div>
        </div>

        <!-- Modal: lote de ingreso -->
        <div class="neo-modal-body" id="neoModalLoteBody" style="display:none;">
            <div class="neo-carrito-modal-vacio" id="neoModalLoteVacio">Sin ingresos en este lote</div>
            <div class="neo-carrito-modal-list" id="neoModalLoteList" style="display:none;"></div>
            <div class="neo-carrito-modal-resumen" id="neoModalLoteResumen" style="display:none;">
                <div>Ingresos: <strong id="neoModalLoteCantidad">0</strong></div>
                <div>KG: <strong id="neoModalLoteKg">0,000</strong></div>
                <div>UN: <strong id="neoModalLoteUN">0</strong></div>
            </div>
            <div class="neo-modal-tools" style="margin-top:10px;">
                <button type="button" class="neo-modal-btn" onclick="IS.reimprimirUltimoTicketLote()">🖨 Reimprimir ticket</button>
                <button type="button" class="neo-modal-btn btn-finalizar" onclick="IS.cerrarLoteTactil()">📤 Cerrar lote</button>
                <button type="button" class="neo-modal-btn secundario btn-cancelar" onclick="IS.limpiarCarrito()">🗑 Borrar todo</button>
                <button type="button" class="neo-modal-btn secundario" onclick="IS.cerrarModal()">Cerrar</button>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
window.INGRESO_STOCK_BOOT = {
    balanzaNumero: <?= (int)$balanzaNumeroBoot ?>,
    balanzaSecundariaDisponible: <?= $balanzaSecundariaDisponibleBoot ? 'true' : 'false' ?>,
    balanzasDisponibles: <?= json_encode($balanzasDisponiblesBoot, JSON_UNESCAPED_UNICODE) ?>,
    modoVenta:     '<?= htmlspecialchars($modoVentaBoot, ENT_QUOTES, 'UTF-8') ?>',
    idUsuario:     <?= (int)$idUsuarioBoot ?>,
    pcId:          '<?= htmlspecialchars($pcIdBoot, ENT_QUOTES, 'UTF-8') ?>',
    pesoManualDefault: <?= (int)$pesoManualDefaultBoot ?>,
    claveSupervisorIngreso: '<?= htmlspecialchars($claveSupervisorIngresoBoot, ENT_QUOTES, 'UTF-8') ?>',
    volverUrl: '<?= htmlspecialchars($volverUrlBoot, ENT_QUOTES, 'UTF-8') ?>',
    volverTitulo: '<?= htmlspecialchars($volverTituloBoot, ENT_QUOTES, 'UTF-8') ?>',
    volverSinClave: <?= $volverSinClaveBoot ? 'true' : 'false' ?>,
};
</script>
<script src="balmanz_peso_manual_shared.js?v=<?= (int)@filemtime(__DIR__ . '/balmanz_peso_manual_shared.js') ?>"></script>
<script src="ingreso_stock.js?v=<?= (int)@filemtime(__DIR__ . '/ingreso_stock.js') ?>"></script>
</body>
</html>
