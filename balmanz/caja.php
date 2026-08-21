<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/config_servidor.php';

if (balmanzEsModoPreparacionPedidos()) {
    header('Location: cocina.php', true, 302);
    exit;
}

$modoInterfazBoot = strtolower((string)(BALMANZ_MODO_INTERFAZ ?? $_SESSION['balmanz_modo_interfaz'] ?? 'teclado'));
$modoInterfazBoot = $modoInterfazBoot === 'neo' ? 'neo' : 'teclado';

$modoVentaBoot = strtolower((string)(BALMANZ_MODO_VENTA_PREDETERMINADO ?? $_SESSION['balmanz_modo_venta'] ?? 'minorista'));
$modoVentaBoot = $modoVentaBoot === 'mayorista' ? 'mayorista' : 'minorista';

$modoBadgeBoot = ($modoVentaBoot === 'mayorista' ? '🔓 ' : '🔒 ') . 'Modo: ' . strtoupper($modoVentaBoot);
$balanzaNumeroBoot = (int)(defined('BALMANZ_BALANZA_NUMERO') ? BALMANZ_BALANZA_NUMERO : 1);
if ($balanzaNumeroBoot < 1) {
    $balanzaNumeroBoot = 1;
}
$balanza2HabilitadaBoot = (int)(defined('BALMANZ_BALANZA_2_HABILITADA') ? BALMANZ_BALANZA_2_HABILITADA : 0) === 1;
$balanzaSecundariaDisponibleBoot = $balanza2HabilitadaBoot && defined('BALMANZ_PUERTO_SECUNDARIO') && trim((string)BALMANZ_PUERTO_SECUNDARIO) !== '';
$balanza2CacheBoot = $balanza2HabilitadaBoot && is_file(__DIR__ . '/tmp_peso_cache_b2.json');

// Dual hardware (B1+B2) solo si está habilitada la balanza 2.
// Si no, esta terminal usa únicamente su balanza_numero (ej. 3).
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
    // Config inválida: pedían B2 pero está deshabilitada
    $balanzaNumeroBoot = 1;
    $balanzasDisponiblesBoot = [1];
}
$pesoManualDefaultBoot = (int)(defined('BALMANZ_PESO_MANUAL_DEFAULT') ? BALMANZ_PESO_MANUAL_DEFAULT : 0);
$pesoManualModoBoot = defined('BALMANZ_PESO_MANUAL_MODO') ? (string)BALMANZ_PESO_MANUAL_MODO : 'con_clave';
$claveSupervisorIngresoBoot = defined('BALMANZ_CLAVE_SUPERVISOR_INGRESO') ? (string)BALMANZ_CLAVE_SUPERVISOR_INGRESO : '';

$logoUrlBoot = '';
$instanciaNombreBoot = 'Frigo5deMayo';
if (defined('SERVIDOR_URL')) {
    $parsedServidor = @parse_url(SERVIDOR_URL);
    if (is_array($parsedServidor) && !empty($parsedServidor['scheme']) && !empty($parsedServidor['host'])) {
        $pathServidor = trim((string)($parsedServidor['path'] ?? ''), '/');
        if ($pathServidor !== '') {
            $pathSegmentos = array_values(array_filter(explode('/', $pathServidor), static function ($segmento) {
                return $segmento !== '';
            }));
            if (!empty($pathSegmentos)) {
                $primerSegmento = (string)$pathSegmentos[0];
                if ($primerSegmento !== '' && strpos($primerSegmento, '.') === false) {
                    $instanciaNombreBoot = $primerSegmento;
                }
            }
        } else {
            $instanciaNombreBoot = (string)$parsedServidor['host'];
        }
        $basePath = isset($parsedServidor['path']) ? rtrim(str_replace('\\', '/', dirname($parsedServidor['path'])), '/') : '';
        if ($basePath === '.' || $basePath === DIRECTORY_SEPARATOR) {
            $basePath = '';
        }
        $portPart = isset($parsedServidor['port']) ? (':' . (int)$parsedServidor['port']) : '';
        $logoUrlBoot = $parsedServidor['scheme'] . '://' . $parsedServidor['host'] . $portPart . $basePath . '/sistema/img/logo.png';
    }
}

$appClassesBoot = 'app sin-vendedor' . ($modoInterfazBoot === 'neo' ? ' neo-mode' : '') . ($modoVentaBoot === 'mayorista' ? ' modo-mayorista' : ' modo-minorista');
$headerClassesBoot = 'header sin-vendedor';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Balmanz Caja | <?= htmlspecialchars($instanciaNombreBoot, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="caja.css?v=<?= (int)@filemtime(__DIR__ . '/caja.css') ?>">
    <style>
        .app.modo-mayorista .neo-inline-atajos-grid,
        .app.modo-mayorista .neo-atajos-carrito-grid,
        .app.modo-mayorista .neo-modal-grid,
        .app.modo-mayorista .selector-productos-resultados,
        .app.modo-mayorista .selector-clientes-resultados {
            grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        }

        .app.modo-mayorista .neo-inline-atajos-grid {
            grid-auto-rows: 1fr;
        }

        .app.modo-mayorista .neo-inline-prod-btn,
        .app.modo-mayorista .neo-inline-cliente-btn {
            min-height: 104px;
            height: 100%;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 8px;
            gap: 4px;
        }

        .app.modo-mayorista .neo-inline-prod-nombre,
        .app.modo-mayorista .neo-inline-cliente-nombre {
            font-size: 13px;
            font-weight: 900;
            white-space: normal;
            display: -webkit-box;
            -webkit-box-orient: vertical;
            line-clamp: 2;
            -webkit-line-clamp: 2;
            text-align: center;
        }

        .app.modo-mayorista .neo-inline-prod-codigo,
        .app.modo-mayorista .neo-inline-prod-precio,
        .app.modo-mayorista .neo-inline-cliente-id {
            font-size: 12px;
            font-weight: 800;
            width: 100%;
            text-align: center;
        }

    </style>
</head>
<body>

<a href="config_servidor.php" id="updateBadge" class="update-badge" style="display:none;" title="Hay una nueva versión disponible">Nueva versión disponible</a>


<div class="<?= htmlspecialchars($appClassesBoot, ENT_QUOTES, 'UTF-8') ?>">
    <!-- HEADER VENDEDOR -->
    <div class="<?= htmlspecialchars($headerClassesBoot, ENT_QUOTES, 'UTF-8') ?>">
        <div class="header-top">
            <div class="header-brand">
                <img src="<?= htmlspecialchars($logoUrlBoot, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($instanciaNombreBoot, ENT_QUOTES, 'UTF-8') ?>" class="header-brand-logo" onerror="this.style.display='none'">
                <div class="header-brand-text">Balanza Caja · <?= htmlspecialchars($instanciaNombreBoot, ENT_QUOTES, 'UTF-8') ?></div>
            </div>
            <div class="header-tools">
                <button type="button" class="btn-llamar-cliente-header" id="btnLlamarClienteHeader" onclick="llamarClienteTurnero()" title="Llama el próximo número del rollo en esta balanza">
                    <span class="btn-llamar-cliente-texto">🔔 Llamar cliente</span>
                    <span class="btn-llamar-cliente-ultimo" id="btnLlamarClienteUltimo">Último: —</span>
                </button>
                <div class="vendedor-actual" id="vendedorActualInfo">Esperando vendedor</div>
                <button type="button" class="btn-volver-vendedor" id="btnVolverVendedor" onclick="limpiarVendedorActivo()">← Vendedor</button>
                <button type="button" class="modo-venta-badge" id="modoVentaBadge" title="Cambiar modo de venta (requiere clave admin)"><?= htmlspecialchars($modoBadgeBoot, ENT_QUOTES, 'UTF-8') ?></button>
                    <button type="button" class="modo-venta-badge" style="cursor:pointer;background:rgba(30,58,138,0.30);border-color:rgba(99,159,255,0.35);" title="Ingresar mercadería (requiere clave admin)" onclick="irAIngresoStockDesdeNavbar()">📦 Ingreso stock</button>
                    <button type="button" class="producto-touch-quick-btn" id="btnBuscarProductoTouch" onclick="abrirBuscadorProductoTouch()">Buscar producto</button>
                <div class="header-clock" id="headerClock">--/--/---- --:--:--</div>
            </div>
        </div>
    </div>
    
    <!-- CONTENIDO PRINCIPAL -->
    <div class="contenido">
        <!-- PANEL ENTRADA -->
        <div class="panel-entrada">
            <!-- Banner esperando vendedor -->
            <div class="banner-esperando activo" id="bannerEsperando">
                <div class="banner-esperando-emoji">👤</div>
                <div class="banner-esperando-titulo"><?= htmlspecialchars($instanciaNombreBoot, ENT_QUOTES, 'UTF-8') ?></div>
                <div class="banner-esperando-texto">Ingresá tu código de vendedor y presioná <strong>ENTER</strong> para abrir la caja</div>
                <div class="banner-esperando-chip">Modo espera activo</div>
            </div>

            <div class="neo-espera-vendedores-left" id="neoEsperaVendedoresLeft">
                <div class="neo-espera-left-head">Seleccioná vendedor</div>
                <div class="neo-espera-left-sub">Modo Neo activo · toque para abrir caja</div>
                <div class="neo-espera-left-grid" id="neoEsperaVendedoresGrid"></div>
                <div style="display:flex;justify-content:flex-end;margin:8px 0 10px;">
                    <button type="button" onclick="solicitarApagadoPc()" style="border:1px solid #7f1d1d;background:#3f1d1d;color:#fecaca;border-radius:8px;padding:7px 12px;font-size:12px;font-weight:700;cursor:pointer;">Apagar PC</button>
                </div>
                <div class="neo-atajos-espera" id="neoAtajosEspera">
                    <div class="neo-atajos-espera-titulo">⌨️ Atajos disponibles</div>
                    <div class="neo-atajo-row">
                        <span class="neo-atajo-key">Número + ENTER</span>
                        <span class="neo-atajo-desc">Abrir caja del vendedor por código</span>
                    </div>
                    <div class="neo-atajo-row">
                        <span class="neo-atajo-key">Borrar</span>
                        <span class="neo-atajo-desc">Borrar último dígito ingresado</span>
                    </div>
                    <div class="neo-atajo-row">
                        <span class="neo-atajo-key">Limpiar</span>
                        <span class="neo-atajo-desc">Borrar todo el campo actual</span>
                    </div>
                    <div class="neo-atajo-row">
                        <span class="neo-atajo-key">9999 + ENTER</span>
                        <span class="neo-atajo-desc">Finalizar venta activa</span>
                    </div>
                    <div class="neo-atajo-row">
                        <span class="neo-atajo-key">9998 + ENTER</span>
                        <span class="neo-atajo-desc">Cancelar / borrar carrito</span>
                    </div>
                    <div class="neo-atajo-row">
                        <span class="neo-atajo-key">8001 + ENTER</span>
                        <span class="neo-atajo-desc">Abrir pantalla de ingreso de stock</span>
                    </div>
                    <div class="neo-atajo-row" style="align-items:center;justify-content:space-between;gap:10px;">
                        <span class="neo-atajo-key">Sistema</span>
                        <button type="button" onclick="solicitarApagadoPc()" style="border:1px solid #7f1d1d;background:#3f1d1d;color:#fecaca;border-radius:8px;padding:6px 10px;font-size:12px;font-weight:700;cursor:pointer;">Apagar PC</button>
                    </div>
                </div>
            </div>
            
            <!-- Pantalla de peso -->
            <div class="weight-panel">
                <div class="weight-label" id="weightLabel">BALANZA #<?= (int)$balanzaNumeroBoot ?></div>
                <?php if (count($balanzasDisponiblesBoot) > 1): ?>
                <div class="weight-balanza-selector" style="display:flex;gap:8px;justify-content:center;margin:6px 0 8px;">
                    <?php foreach ($balanzasDisponiblesBoot as $nBal): ?>
                    <button type="button" id="btnSelBalanza<?= (int)$nBal ?>" class="producto-touch-quick-btn" style="min-width:120px;" data-balanza="<?= (int)$nBal ?>">
                        B<?= (int)$nBal ?> <span id="miniPesoB<?= (int)$nBal ?>">0,000</span>
                    </button>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <div class="weight-display" id="pesoDisplay">0,000</div>
                <div class="peso-unidad">kg</div>
                <div class="stability-indicator leyendo" id="estabilidadDisplay">⏳ Leyendo...</div>
                <button type="button" class="producto-touch-quick-btn" id="btnPesoManualVisible" onclick="activarPesoManualDesdeUI()">⚖️ Peso manual</button>
            </div>
            
            <!-- Input código -->
            <div class="codigo-section">
                <label class="codigo-label" for="codigoInput" id="codigoLabel">Código Vendedor:</label>
                <input 
                    type="text" 
                    id="codigoInput" 
                    class="codigo-input" 
                    placeholder="001"
                    maxlength="10"
                    inputmode="numeric"
                    autofocus
                />
            </div>

            <div class="neo-numpad" id="neoNumpad">
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('7')">7</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('8')">8</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('9')">9</button>
                <button type="button" class="carrito-keypad-btn peligro" onclick="presionarTeclaNeo('backspace')">Borrar</button>

                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('4')">4</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('5')">5</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('6')">6</button>
                <button type="button" class="carrito-keypad-btn accion" onclick="presionarTeclaNeo('clear')">Limpiar</button>

                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('1')">1</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('2')">2</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('3')">3</button>
                <button type="button" class="carrito-keypad-btn accion" onclick="presionarTeclaNeo('00')">00</button>

                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('0')">0</button>
                <button type="button" class="carrito-keypad-btn" id="neoNumpadPuntoCerrar" onclick="presionarTeclaNeo('.')">.</button>
                <button type="button" class="carrito-keypad-btn accion enter" onclick="presionarTeclaNeo('enter')">Enter</button>
            </div>
            
            <!-- Info artículo -->
            <div class="articulo-info" id="articuloInfo">
                Seleccioná vendedor para comenzar...
            </div>

            <!-- Accesos directos inline (Neo con vendedor activo) -->
            <div class="neo-inline-atajos" id="neoInlineAtajos" style="display:none;">
                <div class="neo-inline-atajos-header">
                    <span class="neo-inline-atajos-titulo" id="neoInlineAtatosTitulo">Accesos directos</span>
                    <button type="button" class="neo-inline-config-btn" id="neoInlineConfigBtn" onclick="abrirModalConfigAtajos()" title="Configurar atajos de producto" style="display:none;">⚙ Configurar</button>
                </div>
                <div class="neo-inline-atajos-grid" id="neoInlineAtajosGrid"></div>
            </div>

            <div class="neo-brand-stage" id="neoBrandStage">
                <img src="<?= htmlspecialchars($logoUrlBoot, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($instanciaNombreBoot, ENT_QUOTES, 'UTF-8') ?>" class="neo-brand-stage-logo" onerror="this.style.display='none'">
                <div class="neo-brand-stage-title"><?= htmlspecialchars($instanciaNombreBoot, ENT_QUOTES, 'UTF-8') ?></div>
                <div class="neo-brand-stage-sub">Seleccioná vendedor para comenzar. En modo Neo todo el flujo se hace con botones y modales táctiles.</div>
            </div>

            
            <div class="atajos-panel" id="atajosPanel">
                <div class="atajos-header">
                    <div class="atajos-titulo">Comandos · Teclado numérico</div>
                    <div class="atajos-badge">Modo teclado</div>
                </div>
                <div class="atajo-item">
                    <div class="atajo-tecla">ENTER</div>
                    <div class="atajo-texto">Confirmar el paso actual: vendedor → artículo → peso → garrón.</div>
                </div>
                <div class="atajo-item">
                    <div class="atajo-tecla">ENTER vacío</div>
                    <div class="atajo-texto">Con vendedor abierto y campo vacío: abre el buscador de productos.</div>
                </div>
                <div class="atajo-item">
                    <div class="atajo-tecla">ESC</div>
                    <div class="atajo-texto">Limpiar entrada / cerrar caja y volver a pantalla de vendedores.</div>
                </div>
                <div class="atajo-item">
                    <div class="atajo-tecla">//</div>
                    <div class="atajo-texto">Cambiar de vendedor sin usar el mouse (escribe // y presioná ENTER).</div>
                </div>
                <div class="atajo-item">
                    <div class="atajo-tecla">--</div>
                    <div class="atajo-texto">Activar modo anulación: luego ingresá el número de ítem y ENTER.</div>
                </div>
                <div class="atajo-item">
                    <div class="atajo-tecla">9999</div>
                    <div class="atajo-texto">Finalizar venta: cierra el ticket y reinicia el carrito.</div>
                </div>
                <div class="atajo-item">
                    <div class="atajo-tecla">9998</div>
                    <div class="atajo-texto">Cancelar venta: borra todos los ítems del carrito actual.</div>
                </div>
                <div class="atajo-item">
                    <div class="atajo-tecla">8001 + ENTER</div>
                    <div class="atajo-texto">Abrir la pantalla de ingreso de stock por lotes.</div>
                </div>
            </div>

            <div class="selector-productos-touch" id="selectorProductosTouch">
                <div class="selector-productos-header">
                    <div class="selector-productos-titulo">Productos</div>
                    <div class="selector-productos-tools">
                        <button type="button" class="selector-productos-config" onclick="abrirModalConfigAtajos()">Configurar atajos</button>
                        <div class="selector-productos-modo">Touch</div>
                    </div>
                </div>
                <div class="selector-productos-atajos" id="productoTouchAtajos"></div>
                <div class="selector-productos-busqueda">
                    <input
                        type="text"
                        id="productoTouchInput"
                        class="selector-productos-input"
                        placeholder="Buscar por nombre, código o barra..."
                        inputmode="search"
                    />
                    <button type="button" class="selector-productos-btn" onclick="buscarProductosTouchManual()">Buscar</button>
                    <button type="button" class="selector-productos-cerrar" onclick="cerrarBuscadorProductoTouch()">Cerrar</button>
                </div>
                <div class="selector-productos-resultados" id="productoTouchResultados"></div>
            </div>
        </div>
        
        <!-- PANEL CARRITO -->
        <div class="panel-carrito">
            <div class="carrito-header" id="carritoHeaderTituloWrap">
                <div class="carrito-header-icon" id="carritoHeaderIcon">🛒</div>
                <div class="carrito-header-texto" id="carritoHeaderTitulo">Carrito del vendedor</div>
            </div>

            <div class="carrito-top-tools" id="carritoTopTools">
                <div class="carrito-resumen-mini" id="carritoResumenMini">
                    <span>Ítems: <strong id="miniCantArticulos">0</strong></span>
                    <span>KG: <strong id="miniCantKg">0,000</strong></span>
                    <span>UN: <strong id="miniCantUnidades">0</strong></span>
                    <span>Total: $<strong id="miniTotalPrecio">0,00</strong></span>
                </div>
                <div class="carrito-top-actions">
                    <button type="button" class="btn-ver-carrito-modal" id="btnVerCarritoModal" onclick="abrirModalCarrito()">🛒 Ver carrito</button>
                    <button type="button" class="btn-ver-carrito-modal btn-reimprimir-ticket" id="btnReimprimirTicketTop" onclick="ejecutarAccionTouch('reimprimir')">🖨 Reimprimir</button>
                </div>
            </div>

            <div class="carrito-keypad-wrap" id="carritoKeypadWrap">
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('7')">7</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('8')">8</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('9')">9</button>
                <button type="button" class="carrito-keypad-btn peligro" onclick="presionarTeclaNeo('backspace')">Borrar</button>

                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('4')">4</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('5')">5</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('6')">6</button>
                <button type="button" class="carrito-keypad-btn accion" onclick="presionarTeclaNeo('clear')">Limpiar</button>

                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('1')">1</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('2')">2</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('3')">3</button>
                <button type="button" class="carrito-keypad-btn accion" onclick="presionarTeclaNeo('00')">00</button>

                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('0')">0</button>
                <button type="button" class="carrito-keypad-btn" onclick="presionarTeclaNeo('.')">.</button>
                <button type="button" class="carrito-keypad-btn accion enter" onclick="presionarTeclaNeo('enter')">Enter</button>
            </div>

            <div class="action-buttons action-buttons-neo" id="actionButtonsNeo">
                <button class="btn-action btn-llamar-cliente" id="btnLlamarClienteNeo" onclick="llamarClienteTurnero()">
                    🔔 LLAMAR CLIENTE
                    <span class="btn-llamar-cliente-ultimo-inline" id="btnLlamarClienteUltimoNeo">Último: —</span>
                </button>
                <button class="btn-action btn-finalizar" id="btnFinalizarNeo" onclick="finalizarVenta()">
                    ✓ FINALIZAR VENTA
                </button>
                <button class="btn-action btn-cancelar" onclick="cancelarVenta()">
                    ✗ CANCELAR
                </button>
                <button class="btn-action btn-volver-vendedores-neo" onclick="limpiarVendedorActivo()">
                    ← VOLVER A VENDEDORES
                </button>
            </div>

            <div class="acciones-touch-panel acciones-touch-right" id="accionesTouchPanelRight">
                <button type="button" class="accion-touch-btn secundario" onclick="ejecutarAccionTouch('volver_vendedores')">Volver a vendedores</button>
                <button type="button" class="accion-touch-btn turnero" onclick="ejecutarAccionTouch('llamar_cliente')">🔔 Llamar cliente</button>
                <button type="button" class="accion-touch-btn" onclick="ejecutarAccionTouch('repetir_cliente')">Repetir llamado</button>
                <button type="button" class="accion-touch-btn" onclick="ejecutarAccionTouch('buscar_producto')">Buscar producto</button>
                <button type="button" class="accion-touch-btn" onclick="ejecutarAccionTouch('peso_manual')">Peso manual</button>
                <button type="button" class="accion-touch-btn exito" id="btnConfirmarPesoTouchRight" onclick="ejecutarAccionTouch('confirmar_peso')" style="display:none;">Agregar con balanza</button>
                <button type="button" class="accion-touch-btn peligro" onclick="ejecutarAccionTouch('anular')">Anular item</button>
                <button type="button" class="accion-touch-btn exito" onclick="ejecutarAccionTouch('finalizar')">Finalizar venta</button>
                <button type="button" class="accion-touch-btn" onclick="ejecutarAccionTouch('reimprimir')">Reimprimir ticket</button>
            </div>

            <div class="atajos-panel atajos-panel-right" id="atajosPanelRight" style="display:none;">
                <div class="atajos-header">
                    <div class="atajos-titulo">Comandos rápidos</div>
                    <div class="atajos-badge">Modo teclado</div>
                </div>
                <div class="atajo-item">
                    <div class="atajo-tecla">//</div>
                    <div class="atajo-texto">Cambiar de vendedor (funciona siempre, en cualquier estado).</div>
                </div>
                <div class="atajo-item">
                    <div class="atajo-tecla">--</div>
                    <div class="atajo-texto">Modo anulación: ingresá el número de ítem + ENTER.</div>
                </div>
                <div class="atajo-item">
                    <div class="atajo-tecla">9999 + ENTER</div>
                    <div class="atajo-texto">Finalizar venta: cierra el ticket y reinicia el carrito.</div>
                </div>
                <div class="atajo-item">
                    <div class="atajo-tecla">9998 + ENTER</div>
                    <div class="atajo-texto">Cancelar venta: borra todos los ítems del carrito actual.</div>
                </div>
                <div class="atajo-item">
                    <div class="atajo-tecla">9997 + ENTER</div>
                    <div class="atajo-texto">Reimprimir último ticket de cobro generado.</div>
                </div>
                <div class="atajo-item">
                    <div class="atajo-tecla">8001 + ENTER</div>
                    <div class="atajo-texto">Abrir la pantalla de ingreso de stock por lotes.</div>
                </div>
                <div class="atajo-item" style="display:flex;align-items:center;justify-content:space-between;gap:10px;">
                    <div>
                        <div class="atajo-tecla">Sistema</div>
                        <div class="atajo-texto">Apagar la PC desde modo espera (requiere clave).</div>
                    </div>
                    <button type="button" onclick="solicitarApagadoPc()" style="border:1px solid #7f1d1d;background:#3f1d1d;color:#fecaca;border-radius:8px;padding:7px 12px;font-size:12px;font-weight:700;cursor:pointer;">Apagar PC</button>
                </div>
                <div class="atajo-item">
                    <div class="atajo-tecla">ENTER vacío</div>
                    <div class="atajo-texto">Con vendedor activo: abre el buscador de productos.</div>
                </div>
                <div class="atajo-item">
                    <div class="atajo-tecla">ESC</div>
                    <div class="atajo-texto">Limpiar entrada y volver a pantalla de vendedores.</div>
                </div>
            </div>

            <div id="esperaVendedores" class="espera-vendedores">
                <div class="espera-vendedores-descripcion">Seleccioná visualmente el vendedor activo. También podés escribir su código y presionar ENTER.</div>
                <div id="esperaVendedoresGrid" class="espera-vendedores-grid"></div>
            </div>
            
            <div id="carritoVacio" class="carrito-vacio">
                <div class="carrito-vacio-card">
                    <div class="carrito-vacio-icono">📦</div>
                    <div class="carrito-vacio-titulo">Carrito vacío</div>
                    <div class="carrito-vacio-texto">Todavía no hay artículos cargados. Abrí vendedor e ingresá un código para empezar a vender.</div>
                </div>
            </div>
            
            <div id="carritoContenido" class="carrito-contenido">
                <div class="carrito-items" id="carritoItems"></div>
                
                <div class="carrito-resumen">
                    <div class="resumen-row">
                        <span class="resumen-label"><span class="resumen-icono">#</span>Artículos</span>
                        <span class="resumen-valor" id="cantArticulos">0</span>
                    </div>
                    <div class="resumen-row">
                        <span class="resumen-label"><span class="resumen-icono">⚖</span>Kilos (KG)</span>
                        <span class="resumen-valor" id="cantKg">0,000</span>
                    </div>
                    <div class="resumen-row">
                        <span class="resumen-label"><span class="resumen-icono">◫</span>Unidades (UN)</span>
                        <span class="resumen-valor" id="cantUnidades">0</span>
                    </div>
                    <div class="resumen-total">
                        Total: $<span id="totalPrecio">0,00</span>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <button class="btn-action btn-llamar-cliente" id="btnLlamarCliente" onclick="llamarClienteTurnero()">
                        🔔 LLAMAR CLIENTE
                        <span class="btn-llamar-cliente-ultimo-inline" id="btnLlamarClienteUltimoClassic">Último: —</span>
                    </button>
                    <button class="btn-action btn-finalizar" id="btnFinalizar" onclick="finalizarVenta()">
                        ✓ FINALIZAR VENTA
                    </button>
                    <button class="btn-action btn-cancelar" onclick="cancelarVenta()">
                        ✗ CANCELAR
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="footer-brand">
        <img src="<?= htmlspecialchars($logoUrlBoot, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($instanciaNombreBoot, ENT_QUOTES, 'UTF-8') ?>" class="footer-brand-logo" onerror="this.style.display='none'">
        <span><?= htmlspecialchars($instanciaNombreBoot, ENT_QUOTES, 'UTF-8') ?> · Sistemanz</span>
    </div>
</div>

<div class="neo-modal-overlay" id="neoModalOverlay" style="display:none;">
    <div class="neo-modal" role="dialog" aria-modal="true" aria-labelledby="neoModalTitle">
        <div class="neo-modal-head">
            <div class="neo-modal-title" id="neoModalTitle">Neo</div>
            <button type="button" class="neo-modal-close" onclick="cerrarNeoModal()">Cerrar</button>
        </div>

        <div class="neo-modal-body" id="neoModalProductosBody">
            <div class="neo-modal-grid" id="neoModalProductosGrid"></div>
        </div>

        <div class="neo-modal-body" id="neoModalCarritoBody">
            <div class="neo-carrito-modal-vacio" id="neoModalCarritoVacio">Carrito vacío</div>
            <div class="neo-carrito-modal-list" id="neoModalCarritoList" style="display:none;"></div>
            <div class="neo-carrito-modal-resumen" id="neoModalCarritoResumen" style="display:none;">
                <div>Ítems: <strong id="neoModalCarritoCantArticulos">0</strong></div>
                <div>KG: <strong id="neoModalCarritoCantKg">0,000</strong></div>
                <div>UN: <strong id="neoModalCarritoCantUnidades">0</strong></div>
                <div>Total: $<strong id="neoModalCarritoTotal">0,00</strong></div>
            </div>
        </div>

        <div class="neo-modal-body" id="neoModalAtajosConfigBody">
            <div class="neo-config-atajos-header">
                <div class="neo-config-atajos-titulo">Elegí los productos de acceso directo</div>
                <div class="neo-config-modo-switch" id="neoConfigModoSwitch">
                    <button type="button" id="neoConfigModoMinorista" class="activo" onclick="setConfigAtajosModo('minorista')">Minorista</button>
                    <button type="button" id="neoConfigModoMayorista" onclick="setConfigAtajosModo('mayorista')">Mayorista</button>
                </div>
                <div class="neo-config-seleccionados-wrap">
                    <div class="neo-config-seleccionados-head">
                        <div class="neo-config-seleccionados-titulo">Seleccionados</div>
                        <div class="neo-config-seleccionados-ayuda">Arrastrá y soltá para ordenar</div>
                    </div>
                    <div class="neo-config-seleccionados-list" id="neoConfigSeleccionadosList">
                        <div class="neo-config-seleccionados-empty">Todavía no hay productos seleccionados.</div>
                    </div>
                </div>
            </div>
            <div class="neo-modal-grid neo-config-atajos-grid" id="neoConfigAtajosGrid">
                <div class="neo-modal-empty">Cargando productos...</div>
            </div>
            <div class="neo-config-atajos-footer">
                <span class="neo-config-atajos-contador" id="neoConfigAtajosContador">0 seleccionados</span>
                <button type="button" class="neo-modal-btn" onclick="guardarConfigAtajosNeoModal()">Guardar</button>
                <button type="button" class="neo-modal-btn secundario" onclick="cerrarNeoModal()">Cancelar</button>
            </div>
        </div>

    </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" crossorigin="anonymous"></script>
<script>
    window.BALMANZ_BOOT = {
        modoInterfaz: <?= json_encode($modoInterfazBoot, JSON_UNESCAPED_UNICODE) ?>,
        modoVenta: <?= json_encode($modoVentaBoot, JSON_UNESCAPED_UNICODE) ?>,
        balanzaNumero: <?= (int)$balanzaNumeroBoot ?>,
        balanzaSecundariaDisponible: <?= ($balanza2HabilitadaBoot && $balanzaSecundariaDisponibleBoot) ? 'true' : 'false' ?>,
        balanza2Habilitada: <?= $balanza2HabilitadaBoot ? 'true' : 'false' ?>,
        balanzasDisponibles: <?= json_encode($balanzasDisponiblesBoot, JSON_UNESCAPED_UNICODE) ?>,
        pesoManualDefault: <?= (int)$pesoManualDefaultBoot ?>,
        pesoManualModo: <?= json_encode($pesoManualModoBoot, JSON_UNESCAPED_UNICODE) ?>,
        claveSupervisorIngreso: <?= json_encode($claveSupervisorIngresoBoot, JSON_UNESCAPED_UNICODE) ?>,
        displayPuerto: <?= json_encode(defined('BALMANZ_DISPLAY_PUERTO') ? BALMANZ_DISPLAY_PUERTO : 'COM1', JSON_UNESCAPED_UNICODE) ?>,
        displayBaud: <?= defined('BALMANZ_DISPLAY_BAUD') ? (int)BALMANZ_DISPLAY_BAUD : 2400 ?>,
        displayConfig: {
            habilitado: <?= defined('BALMANZ_DISPLAY_HABILITADO') ? (int)BALMANZ_DISPLAY_HABILITADO : 1 ?>,
            mostrarPesoEstable: <?= defined('BALMANZ_DISPLAY_MOSTRAR_PESO_ESTABLE') ? (int)BALMANZ_DISPLAY_MOSTRAR_PESO_ESTABLE : 1 ?>,
            mostrarTotalCarrito: <?= defined('BALMANZ_DISPLAY_MOSTRAR_TOTAL_CARRITO') ? (int)BALMANZ_DISPLAY_MOSTRAR_TOTAL_CARRITO : 1 ?>,
            mostrarProductoAgregado: <?= defined('BALMANZ_DISPLAY_MOSTRAR_PRODUCTO_AGREGADO') ? (int)BALMANZ_DISPLAY_MOSTRAR_PRODUCTO_AGREGADO : 1 ?>,
            mostrarTotalCierre: <?= defined('BALMANZ_DISPLAY_MOSTRAR_TOTAL_CIERRE') ? (int)BALMANZ_DISPLAY_MOSTRAR_TOTAL_CIERRE : 1 ?>,
            textoBienvenida: <?= json_encode(defined('BALMANZ_DISPLAY_TEXTO_BIENVENIDA') ? BALMANZ_DISPLAY_TEXTO_BIENVENIDA : 'BALMANZ', JSON_UNESCAPED_UNICODE) ?>,
            textoGracias: <?= json_encode(defined('BALMANZ_DISPLAY_TEXTO_GRACIAS') ? BALMANZ_DISPLAY_TEXTO_GRACIAS : 'GRACIAS', JSON_UNESCAPED_UNICODE) ?>,
            textoCancelado: <?= json_encode(defined('BALMANZ_DISPLAY_TEXTO_CANCELADO') ? BALMANZ_DISPLAY_TEXTO_CANCELADO : 'CANCELA', JSON_UNESCAPED_UNICODE) ?>,
            msProducto: <?= defined('BALMANZ_DISPLAY_MS_PRODUCTO') ? (int)BALMANZ_DISPLAY_MS_PRODUCTO : 1400 ?>,
            msCierre: <?= defined('BALMANZ_DISPLAY_MS_CIERRE') ? (int)BALMANZ_DISPLAY_MS_CIERRE : 2800 ?>
        }
    };

    (function verificarActualizacionesSilencioso() {
        fetch('updater.php?action=check', { cache: 'no-store' })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (!data || !data.success || !data.data || !data.data.hay_actualizacion) {
                    return;
                }

                var badge = document.getElementById('updateBadge');
                if (!badge) return;
                var version = String(data.data.version_remota || '').trim();
                badge.textContent = version ? ('Actualizar a v' + version) : 'Nueva versión disponible';
                badge.style.display = 'inline-flex';
            })
            .catch(function () {});
    })();
</script>
<script src="balmanz_peso_manual_shared.js?v=<?= (int)@filemtime(__DIR__ . '/balmanz_peso_manual_shared.js') ?>"></script>
<script src="caja.js?v=<?= (int)@filemtime(__DIR__ . '/caja.js') ?>"></script>

</body>
</html>
