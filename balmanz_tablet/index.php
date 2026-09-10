<?php
/**
 * BALMANZ TABLET - INGRESO DE STOCK Y MERCADERÍA
 * Frigorífico 5 de Mayo
 */
require_once __DIR__ . '/config.php';
$config = balmanzTabletConfig();
$tabletJsTime = file_exists(__DIR__ . '/tablet.js') ? filemtime(__DIR__ . '/tablet.js') : 0;
$tabletCssTime = file_exists(__DIR__ . '/tablet.css') ? filemtime(__DIR__ . '/tablet.css') : 0;
$indexTime = file_exists(__DIR__ . '/index.php') ? filemtime(__DIR__ . '/index.php') : 0;
$config['build_version'] = md5($tabletJsTime . '_' . $tabletCssTime . '_' . $indexTime);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>Balmanz Tablet · Ingreso de Stock</title>
  <link rel="stylesheet" href="../sistema/plugins/fontawesome-free/css/all.min.css">
  <link rel="stylesheet" href="tablet.css?v=<?= time() ?>">
</head>
<body>

  <!-- HEADER SUPERIOR -->
  <header class="tablet-header">
    <div class="brand-section">
      <img src="../sistema/img/logo.png" alt="Frigo 5 de Mayo" class="brand-logo" onerror="this.style.display='none'">
      <div class="brand-title">
        <h1>Balmanz Tablet</h1>
        <span>Ingreso de Stock y Mercadería</span>
      </div>
    </div>

    <div class="header-status-group">
      <div id="scaleStatusPill" class="scale-status-pill offline">
        <span class="status-dot"></span>
        <span id="scaleStatusText">Balanza #<?= htmlspecialchars((string)$config['id_balanza_default']) ?> OFFLINE</span>
      </div>

      <button id="btnOpenConfig" class="btn-header" title="Configuración de Balanza y Servidor">
        <i class="fas fa-cog"></i> Config
      </button>
    </div>
  </header>

  <!-- CONTENIDO PRINCIPAL (GRID 2 COLUMNAS) -->
  <main class="tablet-container">

    <!-- COLUMNA IZQUIERDA: PESAJE Y SELECCIÓN DE PRODUCTO -->
    <div style="display: flex; flex-direction: column; gap: 14px;">

      <!-- PANEL LCD DE PESAJE -->
      <div class="tablet-card weight-card">
        <div class="weight-header">
          <div class="weight-scale-title">
            <i class="fas fa-balance-scale"></i> Visor de Peso Remoto
          </div>
          <span id="weightStatusBadge" class="weight-badge badge-offline">SIN CONEXIÓN</span>
        </div>

        <div id="weightLcdDisplay" class="weight-lcd-display offline">
          <span id="weightDisplayNumber" class="weight-number">0.000</span>
          <span class="weight-unit">KG</span>
        </div>

        <div class="weight-controls">
          <button id="btnTara" class="btn-weight-ctrl">
            <i class="fas fa-compress-alt"></i> TARA / CERO
          </button>
          <button id="btnPesoManual" class="btn-weight-ctrl">
            <i class="fas fa-keyboard"></i> PESO MANUAL
          </button>
        </div>
      </div>

      <!-- TARJETA DEL PRODUCTO ACTIVO Y BOTÓN CONFIRMAR -->
      <div id="activeProductCard" class="active-product-card" style="display: none;">
        <div class="active-product-header">
          <div id="activeProductName" class="active-product-name">MEDIA RES</div>
          <div id="activeProductCode" class="active-product-code">CÓDIGO: #101</div>
        </div>

        <button id="btnConfirmWeight" class="btn-confirm-weight" disabled>
          <i class="fas fa-check-circle"></i> CONFIRMAR PESADA
        </button>
      </div>

      <!-- SELECCIÓN Y BUSCADOR DE PRODUCTOS -->
      <div class="tablet-card product-selection-section">
        <div class="search-input-wrapper">
          <i class="fas fa-search"></i>
          <input type="text" id="productSearchInput" class="product-search-input" placeholder="Buscar corte o teclear código..." autocomplete="off">
        </div>

        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 4px;">
          <div style="font-size: 0.8rem; font-weight: 800; text-transform: uppercase; color: var(--text-muted);">
            <i class="fas fa-th-large"></i> Cortes Rápidos / Accesos Directos
          </div>
          <button id="btnConfigAtajos" class="btn-sub-action" style="padding: 4px 10px; font-size: 0.75rem; min-height: 28px; border-radius: 999px;">
            <i class="fas fa-sliders-h"></i> Configurar Atajos
          </button>
        </div>

        <div id="shortcutsGrid" class="shortcuts-grid">
          <!-- Generado dinámicamente por tablet.js -->
        </div>
      </div>

    </div>

    <!-- COLUMNA DERECHA: PANEL DEL LOTE Y LISTA DE PESADAS -->
    <div class="batch-panel">

      <!-- CABECERA DEL LOTE -->
      <div class="batch-header-card">
        <div class="batch-title-row">
          <div style="font-size: 0.85rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase;">
            <i class="fas fa-boxes"></i> Lote Activo
          </div>
          <span id="batchNumberBadge" class="batch-number-badge"><span style="display:inline-flex;align-items:center;gap:6px;background:rgba(16,185,129,0.15);color:#34d399;padding:4px 10px;border-radius:20px;border:1px solid rgba(16,185,129,0.3);font-size:0.85rem;font-weight:800;"><i class="fas fa-circle" style="font-size:8px;color:#10b981;"></i> EN PESAJE</span></span>
        </div>

        <div class="batch-inputs-grid">
          <input type="text" id="batchProviderInput" class="batch-input" placeholder="Proveedor (Opcional)">
          <input type="text" id="batchRemitoInput" class="batch-input" placeholder="Nro Remito / Guía">
        </div>
      </div>

      <!-- LISTA DE ITEMS DEL LOTE -->
      <div class="batch-items-card">
        <div class="batch-items-header">
          <span>#</span>
          <span>Producto</span>
          <span style="text-align: right;">Peso</span>
          <span></span>
        </div>

        <div id="batchItemsList" class="batch-items-list">
          <!-- Generado dinámicamente por tablet.js -->
        </div>

        <!-- TOTALES DEL LOTE -->
        <div class="batch-totals-bar">
          <span id="batchTotalQty" class="total-qty-label">0 piezas</span>
          <span id="batchTotalKg" class="total-weight-display">0.000 KG</span>
        </div>
      </div>

      <!-- BOTONES DE ACCIÓN DEL LOTE -->
      <div class="batch-actions-bar">
        <button id="btnCloseBatch" class="btn-close-batch" disabled>
          <i class="fas fa-check-circle"></i> CERRAR LOTE (ENVIAR A CAJA)
        </button>

        <div class="batch-sub-actions">
          <button id="btnNewBatch" class="btn-sub-action">
            <i class="fas fa-plus-circle"></i> Nuevo Lote
          </button>
        </div>
      </div>

    </div>

  </main>

  <!-- MODAL: LOTE CERRADO (NÚMERO EN GRANDE) -->
  <div id="loteCerradoModal" class="modal-overlay">
    <div class="modal-content modal-lote-cerrado" style="max-width: 520px; text-align: center; padding: 24px 20px;">
      <div style="display: flex; justify-content: flex-end; width: 100%; margin-top: -10px; margin-bottom: -10px;">
        <button type="button" class="btn-close-modal" title="Cerrar">&times;</button>
      </div>
      
      <div style="display: flex; flex-direction: column; align-items: center; gap: 4px;">
        <div class="lote-cerrado-icon-wrap">
          <i class="fas fa-check-circle"></i>
        </div>
        <div style="font-size: 1.5rem; font-weight: 900; color: #10b981; text-transform: uppercase; letter-spacing: 0.5px;">
          ¡Lote Cerrado con Éxito!
        </div>
        <div style="font-size: 0.88rem; font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
          Enviado a Caja para su ingreso
        </div>
      </div>

      <!-- RECUADRO GIGANTE DE NÚMERO DE LOTE -->
      <div class="lote-cerrado-big-box">
        <div class="lote-cerrado-box-label">
          <i class="fas fa-boxes"></i> LOTE NÚMERO
        </div>
        <div id="loteCerradoNumeroDisplay" class="lote-cerrado-box-number">
          #---
        </div>
      </div>

      <!-- RESUMEN DE PESADAS Y KILOS -->
      <div class="lote-cerrado-stats-grid">
        <div class="lote-cerrado-stat-item">
          <span class="lote-stat-title">Piezas Pesadas</span>
          <span id="loteCerradoPiezasDisplay" class="lote-stat-val-qty">0</span>
        </div>
        <div class="lote-cerrado-stat-item border-left">
          <span class="lote-stat-title">Total Kilos</span>
          <span id="loteCerradoKilosDisplay" class="lote-stat-val-kg">0.000 KG</span>
        </div>
      </div>

      <!-- BOTÓN GIGANTE TÁCTIL -->
      <button id="btnAceptarLoteCerrado" type="button" class="btn-lote-cerrado-action">
        <i class="fas fa-plus-circle"></i> INICIAR SIGUIENTE LOTE
      </button>

    </div>
  </div>

  <!-- MODAL: PESO MANUAL (TECLADO NUMÉRICO EN PANTALLA) -->
  <div id="manualWeightModal" class="modal-overlay">
    <div class="modal-content">
      <div class="modal-header">
        <div class="modal-title"><i class="fas fa-keyboard"></i> Ingresar Peso Manual</div>
        <button class="btn-close-modal">&times;</button>
      </div>

      <div style="background: var(--lcd-bg); border: 2px solid rgba(255,255,255,0.1); border-radius: var(--radius-md); padding: 12px; text-align: center;">
        <span id="manualWeightDisplay" style="font-family: monospace; font-size: 2.8rem; font-weight: 900; color: #10b981;">0.000</span>
        <span style="font-size: 1.2rem; font-weight: 800; color: #94a3b8;">KG</span>
      </div>

      <div class="numpad-grid">
        <button type="button" class="btn-numpad" data-val="7">7</button>
        <button type="button" class="btn-numpad" data-val="8">8</button>
        <button type="button" class="btn-numpad" data-val="9">9</button>

        <button type="button" class="btn-numpad" data-val="4">4</button>
        <button type="button" class="btn-numpad" data-val="5">5</button>
        <button type="button" class="btn-numpad" data-val="6">6</button>

        <button type="button" class="btn-numpad" data-val="1">1</button>
        <button type="button" class="btn-numpad" data-val="2">2</button>
        <button type="button" class="btn-numpad" data-val="3">3</button>

        <button type="button" class="btn-numpad action-clear" data-val="C">C</button>
        <button type="button" class="btn-numpad" data-val="0">0</button>
        <button type="button" class="btn-numpad" data-val=".">.</button>

        <button type="button" class="btn-numpad action-clear" data-val="BACK" style="grid-column: span 1;"><i class="fas fa-backspace"></i></button>
        <button type="button" class="btn-numpad action-enter" data-val="ENTER" style="grid-column: span 2;"><i class="fas fa-check"></i> ASIGNAR</button>
      </div>
    </div>
  </div>

  <!-- MODAL: RESULTADOS DE BÚSQUEDA -->
  <div id="searchResultsModal" class="modal-overlay">
    <div class="modal-content" style="max-height: 80vh;">
      <div class="modal-header">
        <div class="modal-title"><i class="fas fa-search"></i> Seleccionar Producto</div>
        <button class="btn-close-modal">&times;</button>
      </div>
      <div id="searchResultsList" style="display: flex; flex-direction: column; gap: 6px; overflow-y: auto; max-height: 60vh;">
        <!-- Lista dinámica -->
      </div>
    </div>
  </div>

  <!-- MODAL: CONFIGURACIÓN -->
  <div id="configModal" class="modal-overlay">
    <div class="modal-content">
      <div class="modal-header">
        <div class="modal-title"><i class="fas fa-cog"></i> Configuración Balmanz Tablet</div>
        <button class="btn-close-modal">&times;</button>
      </div>

      <div style="display: flex; flex-direction: column; gap: 12px;">
        <div>
          <label style="font-size: 0.85rem; font-weight: 700; color: var(--text-muted); display: block; margin-bottom: 4px;">URL del Servidor API:</label>
          <input type="text" id="cfgServidorUrl" class="batch-input" style="padding: 10px; font-size: 0.95rem;">
        </div>

        <div>
          <label style="font-size: 0.85rem; font-weight: 700; color: var(--text-muted); display: block; margin-bottom: 4px;">ID de Balanza a Escuchar:</label>
          <input type="text" id="cfgIdBalanza" class="batch-input" style="padding: 10px; font-size: 0.95rem;" placeholder="1">
        </div>

        <div style="display: flex; align-items: center; gap: 10px; padding: 6px 0;">
          <input type="checkbox" id="cfgSonido" style="width: 20px; height: 20px; cursor: pointer;">
          <label for="cfgSonido" style="font-size: 0.95rem; font-weight: 700; cursor: pointer;">Sonidos de Confirmación y Alerta</label>
        </div>

        <div style="border-top: 1px solid var(--border-subtle); padding-top: 10px; margin-top: 4px;">
          <button id="btnOpenAtajosFromConfig" type="button" class="btn-sub-action" style="width: 100%; min-height: 44px;">
            <i class="fas fa-th-large"></i> Configurar Cortes / Accesos Directos
          </button>
        </div>

        <button id="btnSaveConfig" class="btn-confirm-weight" style="min-height: 48px; font-size: 1.1rem; margin-top: 6px;">
          <i class="fas fa-save"></i> GUARDAR PREFERENCIAS
        </button>
      </div>
    </div>
  </div>

  <!-- MODAL: CONFIGURAR ACCESOS DIRECTOS (ATAJOS) -->
  <div id="configAtajosModal" class="modal-overlay">
    <div class="modal-content" style="max-width: 600px; max-height: 88vh;">
      <div class="modal-header">
        <div class="modal-title"><i class="fas fa-sliders-h"></i> Configurar Accesos Directos</div>
        <button class="btn-close-modal">&times;</button>
      </div>

      <div style="display: flex; flex-direction: column; gap: 10px; overflow: hidden; flex: 1;">
        <!-- Buscador dentro del configurador -->
        <div class="search-input-wrapper">
          <i class="fas fa-search"></i>
          <input type="text" id="configAtajosSearchInput" class="product-search-input" placeholder="Filtrar productos para agregar..." style="padding: 10px 10px 10px 40px; font-size: 0.95rem;">
        </div>

        <!-- Atajos seleccionados actualmente -->
        <div style="display: flex; justify-content: space-between; align-items: baseline;">
          <span style="font-size: 0.8rem; font-weight: 800; text-transform: uppercase; color: var(--text-gold);">
            Atajos Seleccionados (<span id="configAtajosCount">0</span>)
          </span>
          <button id="btnResetDefaultAtajos" type="button" class="btn-sub-action" style="padding: 2px 8px; font-size: 0.72rem; min-height: 24px;">
            <i class="fas fa-undo"></i> Restablecer por Defecto
          </button>
        </div>

        <div id="configAtajosSeleccionadosContainer" style="display: flex; flex-wrap: wrap; gap: 6px; max-height: 120px; overflow-y: auto; background: rgba(0,0,0,0.25); padding: 8px; border-radius: var(--radius-sm); border: 1px dashed rgba(255,255,255,0.1);">
          <!-- Chips de atajos activos -->
        </div>

        <!-- Catálogo de productos disponibles para agregar -->
        <span style="font-size: 0.8rem; font-weight: 800; text-transform: uppercase; color: var(--text-muted); margin-top: 4px;">
          Toca un producto para agregar o quitar de la barra
        </span>

        <div id="configAtajosCatalogoList" style="flex: 1; overflow-y: auto; max-height: 250px; display: grid; grid-template-columns: 1fr 1fr; gap: 6px; padding-right: 4px;">
          <!-- Lista con toggle -->
        </div>

        <button id="btnSaveAtajosConfig" class="btn-confirm-weight" style="min-height: 48px; font-size: 1.1rem; margin-top: 6px;">
          <i class="fas fa-check"></i> GUARDAR ACCESOS DIRECTOS
        </button>
      </div>
    </div>
  </div>

  <!-- TOAST FLOTANTE -->
  <div id="toastMsg" class="toast-msg"></div>

  <!-- CONFIGURACIÓN INYECTADA DESDE PHP -->
  <script>
    window.BALMANZ_TABLET_CONFIG = <?= json_encode($config, JSON_UNESCAPED_UNICODE) ?>;
  </script>
  <script src="tablet.js?v=<?= time() ?>"></script>

</body>
</html>
