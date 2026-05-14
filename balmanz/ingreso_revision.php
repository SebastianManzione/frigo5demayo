<?php
/**
 * ingreso_revision.php
 * Página del cajero: lista lotes cerrados y los procesa
 * asignando proveedor + depósito.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/config_servidor.php';

$balanzaNumeroBoot = (int)(defined('BALMANZ_BALANZA_NUMERO') ? BALMANZ_BALANZA_NUMERO : 1);
$pcIdBoot          = defined('PC_ID') ? PC_ID : '';
$idUsuarioBoot     = 1;

$logoUrlBoot = '';
if (defined('SERVIDOR_URL')) {
    $parsedServidor = @parse_url(SERVIDOR_URL);
    if (is_array($parsedServidor) && !empty($parsedServidor['scheme']) && !empty($parsedServidor['host'])) {
        $basePath = isset($parsedServidor['path']) ? rtrim(str_replace('\\', '/', dirname($parsedServidor['path'])), '/') : '';
        if ($basePath === '.' || $basePath === DIRECTORY_SEPARATOR) $basePath = '';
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
    <title>Revisión de Ingresos · Balmanz</title>
    <link rel="stylesheet" href="caja.css">
    <style>
        :root {
            --bg:#080808;--surface:#121212;--surface2:#1a1a1a;--surface3:#242424;
            --border:rgba(255,255,255,.10);--accent:#d4af37;--green:#16a34a;
            --red:#dc2626;--indigo:#6366f1;--text:#f0f0f0;--text-muted:#8a8a8a;
        }
        body { background:var(--bg); color:var(--text); font-family:'Segoe UI',sans-serif; margin:0; padding:0; }
        .ir-app { display:flex; flex-direction:column; min-height:100vh; }

        /* HEADER */
        .ir-header {
            display:flex; align-items:center; gap:12px;
            padding:10px 18px; background:var(--surface);
            border-bottom:1px solid var(--border);
        }
        .ir-header-logo { height:32px; object-fit:contain; }
        .ir-header-title { font-size:1rem; font-weight:700; margin-right:auto; }
        .ir-btn-volver {
            text-decoration:none; color:var(--text-muted); font-size:.82rem;
            padding:5px 12px; border:1px solid var(--border); border-radius:6px;
            transition:border-color .15s,color .15s;
        }
        .ir-btn-volver:hover { border-color:rgba(255,255,255,.25); color:var(--text); }
        .ir-clock { font-size:.78rem; color:var(--text-muted); min-width:120px; text-align:right; }

        /* CONTENIDO */
        .ir-main { display:flex; flex:1; gap:0; overflow:hidden; height:calc(100vh - 53px); }

        /* LISTA LOTES */
        .ir-lista {
            width:340px; min-width:280px; flex-shrink:0;
            background:var(--surface2); border-right:1px solid var(--border);
            display:flex; flex-direction:column; overflow:hidden;
        }
        .ir-lista-header {
            padding:12px 16px; border-bottom:1px solid var(--border);
            font-size:.82rem; color:var(--text-muted); text-transform:uppercase;
            letter-spacing:.06em; display:flex; align-items:center; justify-content:space-between;
        }
        .ir-lista-refresh {
            background:none; border:1px solid var(--border); color:var(--text-muted);
            border-radius:5px; padding:3px 9px; font-size:.75rem; cursor:pointer;
            transition:border-color .15s;
        }
        .ir-lista-refresh:hover { border-color:rgba(255,255,255,.3); color:var(--text); }
        .ir-lista-body { flex:1; overflow-y:auto; }
        .ir-lote-card {
            padding:12px 16px; border-bottom:1px solid var(--border);
            cursor:pointer; transition:background .1s;
        }
        .ir-lote-card:hover { background:var(--surface3); }
        .ir-lote-card.activo { background:rgba(212,175,55,.08); border-left:3px solid var(--accent); }
        .ir-lote-card-top { display:flex; align-items:center; gap:8px; margin-bottom:4px; }
        .ir-lote-num { font-size:.95rem; font-weight:700; }
        .ir-lote-pc { font-size:.78rem; color:var(--text-muted); margin-left:auto; }
        .ir-lote-meta { font-size:.76rem; color:var(--text-muted); display:flex; gap:10px; }
        .ir-lote-empty {
            padding:30px 16px; text-align:center; color:var(--text-muted); font-size:.9rem;
        }

        /* PANEL DERECHO */
        .ir-detalle {
            flex:1; display:flex; flex-direction:column; overflow:hidden;
        }
        .ir-detalle-placeholder {
            flex:1; display:flex; align-items:center; justify-content:center;
            color:var(--text-muted); flex-direction:column; gap:10px;
        }
        .ir-detalle-placeholder-icon { font-size:3rem; }

        /* Header del detalle */
        .ir-detalle-header {
            padding:12px 18px; border-bottom:1px solid var(--border);
            background:var(--surface); flex-shrink:0;
            display:flex; align-items:center; gap:12px;
        }
        .ir-detalle-titulo { font-weight:700; font-size:1rem; }

        /* Tabla de items */
        .ir-items-scroll { flex:1; overflow-y:auto; }
        .ir-items-table { width:100%; border-collapse:collapse; font-size:.85rem; }
        .ir-items-table th {
            text-align:left; padding:8px 14px; color:var(--text-muted);
            font-size:.76rem; text-transform:uppercase; letter-spacing:.05em;
            border-bottom:1px solid var(--border); background:var(--surface);
            position:sticky; top:0;
        }
        .ir-items-table td {
            padding:8px 14px; border-bottom:1px solid rgba(255,255,255,.05);
        }
        .ir-items-table tr:hover td { background:var(--surface2); }
        .ir-qty-kg { color:#4ade80; font-weight:600; }
        .ir-qty-un { color:#a5b4fc; font-weight:600; }

        /* Panel asignación */
        .ir-asignacion {
            border-top:1px solid var(--border); background:var(--surface);
            padding:14px 18px; flex-shrink:0; display:none;
        }
        .ir-asignacion.visible { display:block; }
        .ir-asig-titulo { font-size:.82rem; color:var(--text-muted); text-transform:uppercase; letter-spacing:.05em; margin-bottom:10px; }
        .ir-asig-row { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:10px; }
        .ir-asig-field { display:flex; flex-direction:column; gap:4px; flex:1; min-width:180px; }
        .ir-asig-label { font-size:.76rem; color:var(--text-muted); }
        .ir-asig-input {
            background:var(--surface3); border:1px solid var(--border);
            color:var(--text); padding:7px 10px; border-radius:6px; outline:none; font-size:.88rem;
        }
        .ir-asig-input:focus { border-color:var(--accent); }
        .ir-asig-select {
            background:var(--surface3); border:1px solid var(--border);
            color:var(--text); padding:7px 10px; border-radius:6px; outline:none; font-size:.88rem; width:100%;
        }
        .ir-asig-select:focus { border-color:var(--accent); }

        /* Proveedor busqueda */
        .ir-prov-lista {
            max-height:140px; overflow-y:auto; border:1px solid var(--border);
            border-radius:6px; margin-top:4px; background:var(--surface3); display:none;
        }
        .ir-prov-lista.visible { display:block; }
        .ir-prov-item {
            padding:7px 12px; cursor:pointer; font-size:.85rem;
            border-bottom:1px solid rgba(255,255,255,.05); transition:background .1s;
        }
        .ir-prov-item:hover { background:var(--surface2); }
        .ir-prov-item.seleccionado { background:rgba(212,175,55,.12); color:var(--accent); }

        /* Boton confirmar */
        .ir-btn-procesar {
            padding:12px 24px; border:none; border-radius:8px;
            background:var(--accent); color:#000; font-weight:700; font-size:.95rem;
            cursor:pointer; transition:opacity .15s; margin-top:6px;
        }
        .ir-btn-procesar:disabled { opacity:.35; cursor:not-allowed; }
        .ir-btn-procesar:not(:disabled):hover { opacity:.85; }

        /* Método de pago al proveedor */
        .ir-metodo-pago {
            display:flex; gap:10px; flex-wrap:wrap; margin-bottom:10px;
        }
        .ir-metodo-pago label {
            display:flex; align-items:center; gap:6px; cursor:pointer;
            padding:7px 14px; border:1px solid var(--border); border-radius:6px;
            font-size:.85rem; transition:border-color .15s, background .15s;
        }
        .ir-metodo-pago label:has(input:checked) {
            border-color:var(--accent); background:rgba(212,175,55,.1); color:var(--accent);
        }
        .ir-metodo-pago input[type="radio"] { accent-color:var(--accent); }

        /* Botón nuevo lote manual */
        .ir-btn-nuevo-lote {
            background:none; border:1px solid var(--border); color:var(--text-muted);
            border-radius:5px; padding:4px 10px; font-size:.78rem; cursor:pointer;
            transition:border-color .15s; white-space:nowrap;
        }
        .ir-btn-nuevo-lote:hover { border-color:var(--accent); color:var(--accent); }

        /* Modal lote manual */
        .ir-modal-bg {
            position:fixed; inset:0; background:rgba(0,0,0,.75); z-index:100;
            display:flex; align-items:center; justify-content:center; padding:20px;
        }
        .ir-modal-bg.hidden { display:none; }
        .ir-modal {
            background:var(--surface2); border:1px solid var(--border); border-radius:10px;
            width:min(540px, 100%); max-height:90vh; overflow-y:auto;
            display:flex; flex-direction:column; gap:0;
        }
        .ir-modal-header {
            padding:14px 18px; border-bottom:1px solid var(--border);
            font-weight:700; font-size:.95rem; display:flex; align-items:center; gap:10px;
        }
        .ir-modal-close {
            margin-left:auto; background:none; border:none; color:var(--text-muted);
            font-size:1.2rem; cursor:pointer; line-height:1;
        }
        .ir-modal-body { padding:16px 18px; display:flex; flex-direction:column; gap:12px; }
        .ir-modal-footer { padding:12px 18px; border-top:1px solid var(--border); display:flex; gap:10px; justify-content:flex-end; }
        .ir-modal-btn {
            padding:9px 20px; border:none; border-radius:7px; font-size:.88rem;
            font-weight:600; cursor:pointer; transition:opacity .15s;
        }
        .ir-modal-btn:hover { opacity:.85; }
        .ir-modal-btn-primary { background:var(--accent); color:#000; }
        .ir-modal-btn-sec { background:var(--surface3); color:var(--text); border:1px solid var(--border); }
        .ir-items-manual { display:flex; flex-direction:column; gap:6px; max-height:220px; overflow-y:auto; }
        .ir-item-manual-row {
            display:grid; grid-template-columns:1fr 80px 90px 32px;
            gap:6px; align-items:center; font-size:.83rem;
        }
        .ir-item-manual-row input {
            background:var(--surface3); border:1px solid var(--border); color:var(--text);
            padding:5px 8px; border-radius:5px; outline:none; width:100%;
        }
        .ir-item-manual-row input:focus { border-color:var(--accent); }
        .ir-item-del { background:none; border:none; color:#f87171; cursor:pointer; font-size:1rem; padding:2px; }
        .ir-add-item-row { display:flex; gap:6px; margin-top:4px; }
        .ir-add-item-row input {
            background:var(--surface3); border:1px solid var(--border); color:var(--text);
            padding:6px 9px; border-radius:5px; outline:none; flex:1; font-size:.84rem;
        }
        .ir-add-item-row input:focus { border-color:var(--accent); }
        .ir-btn-add-item {
            background:none; border:1px solid var(--accent); color:var(--accent);
            border-radius:5px; padding:5px 12px; font-size:.83rem; cursor:pointer;
            white-space:nowrap; transition:background .15s;
        }
        .ir-btn-add-item:hover { background:rgba(212,175,55,.15); }
    </style>
</head>
<body>
<div class="ir-app">

    <!-- HEADER -->
    <div class="ir-header">
        <img src="<?= htmlspecialchars($logoUrlBoot, ENT_QUOTES, 'UTF-8') ?>" alt="Logo" class="ir-header-logo" onerror="this.style.display='none'">
        <div class="ir-header-title">Revisión de Ingresos Pendientes</div>
        <a href="caja.php" class="ir-btn-volver">← Volver a Caja</a>
        <div class="ir-clock" id="irClock">--/--/---- --:--:--</div>
    </div>

    <!-- MAIN -->
    <div class="ir-main">

        <!-- LISTA DE LOTES -->
        <div class="ir-lista">
            <div class="ir-lista-header">
                <span>Lotes pendientes</span>
                <div style="display:flex;gap:6px;align-items:center;">
                    <button class="ir-btn-nuevo-lote" onclick="IR.abrirModalNuevoLote()">+ Nuevo manual</button>
                    <button class="ir-lista-refresh" onclick="IR.cargarLotes()">↻ Actualizar</button>
                </div>
            </div>
            <div class="ir-lista-body" id="irListaBody">
                <div class="ir-lote-empty" id="irListaVacia" style="display:none;">No hay lotes pendientes</div>
                <div id="irListaItems"></div>
            </div>
        </div>

        <!-- DETALLE -->
        <div class="ir-detalle" id="irDetalle">

            <!-- Placeholder -->
            <div class="ir-detalle-placeholder" id="irPlaceholder">
                <div class="ir-detalle-placeholder-icon">📋</div>
                <div>Seleccioná un lote para revisarlo</div>
            </div>

            <!-- Contenido activo -->
            <div id="irDetalleContenido" style="display:none; flex:1; flex-direction:column; overflow:hidden;">
                <div class="ir-detalle-header">
                    <div class="ir-detalle-titulo" id="irDetalleTitulo">Lote —</div>
                    <div style="margin-left:auto; display:flex; gap:8px; font-size:.8rem; color:var(--text-muted);">
                        <span id="irDetalleInfo">—</span>
                    </div>
                </div>

                <!-- Items -->
                <div class="ir-items-scroll">
                    <table class="ir-items-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Artículo</th>
                                <th>Código</th>
                                <th>Cantidad</th>
                                <th>P.Costo</th>
                            </tr>
                        </thead>
                        <tbody id="irItemsBody"></tbody>
                    </table>
                </div>

                <!-- Panel asignación -->
                <div class="ir-asignacion visible" id="irAsignacion">
                    <div class="ir-asig-titulo">Asignar proveedor y depósito</div>
                    <div class="ir-asig-row">
                        <!-- Depósito -->
                        <div class="ir-asig-field">
                            <label class="ir-asig-label">Depósito de destino</label>
                            <select id="irSelectDeposito" class="ir-asig-select">
                                <option value="">— Cargando… —</option>
                            </select>
                        </div>
                        <!-- Proveedor -->
                        <div class="ir-asig-field">
                            <label class="ir-asig-label">Proveedor / Prestador</label>
                            <input type="text" id="irBuscaProveedor" class="ir-asig-input" placeholder="Buscar proveedor…" oninput="IR.buscarProveedores(this.value)" autocomplete="off">
                            <div class="ir-prov-lista" id="irProvLista"></div>
                            <input type="hidden" id="irProveedorId" value="">
                        </div>
                        <!-- Método de pago al proveedor -->
                        <div class="ir-asig-field" style="min-width:100%;">
                            <label class="ir-asig-label">Pago al proveedor</label>
                            <div class="ir-metodo-pago" id="irMetodoPago">
                                <label>
                                    <input type="radio" name="metodo_pago_proveedor" value="" checked>
                                    Sin registrar
                                </label>
                                <label>
                                    <input type="radio" name="metodo_pago_proveedor" value="efectivo">
                                    💵 Efectivo (pagado)
                                </label>
                                <label>
                                    <input type="radio" name="metodo_pago_proveedor" value="ctacte">
                                    📒 Cuenta corriente
                                </label>
                            </div>
                        </div>
                        <!-- Observación -->
                        <div class="ir-asig-field" style="min-width:100%;">
                            <label class="ir-asig-label">Observación (opcional)</label>
                            <input type="text" id="irObservacion" class="ir-asig-input" placeholder="Ej: Compra semanal, factura #123…" maxlength="400">
                        </div>
                    </div>
                    <button class="ir-btn-procesar" id="irBtnProcesar" onclick="IR.procesarLote()" disabled>
                        ✓ Confirmar ingreso al stock
                    </button>
                </div>

            </div><!-- /irDetalleContenido -->
        </div><!-- /ir-detalle -->

    </div><!-- /ir-main -->
</div><!-- /ir-app -->

<!-- MODAL: Nuevo lote manual -->
<div class="ir-modal-bg hidden" id="irModalNuevoLote">
    <div class="ir-modal">
        <div class="ir-modal-header">
            ➕ Nuevo lote manual
            <button class="ir-modal-close" onclick="IR.cerrarModalNuevoLote()">✕</button>
        </div>
        <div class="ir-modal-body">
            <div style="font-size:.82rem;color:var(--text-muted);">
                Ingresá los artículos con su peso/cantidad manual. El lote quedará en estado <em>cerrado</em> listo para procesar.
            </div>

            <!-- Agregar item -->
            <div style="font-size:.8rem;color:var(--text-muted);margin-bottom:2px;">Agregar artículo:</div>
            <div class="ir-add-item-row">
                <input type="text" id="irNlNombre" placeholder="Nombre del artículo" maxlength="200" />
                <input type="number" id="irNlPeso" placeholder="KG / UN" step="0.001" min="0.001" style="max-width:90px;" />
                <input type="number" id="irNlPrecio" placeholder="$ Costo" step="0.01" min="0" style="max-width:90px;" />
                <button class="ir-btn-add-item" onclick="IR.nlAgregarFila()">+ Agregar</button>
            </div>
            <div style="display:grid;grid-template-columns:1fr 80px 90px 32px;gap:6px;font-size:.74rem;color:var(--text-muted);padding:0 2px;">
                <span>Artículo</span><span>KG/UN</span><span>$ Costo</span><span></span>
            </div>
            <div class="ir-items-manual" id="irNlItems">
                <div style="color:var(--text-muted);font-size:.83rem;padding:6px 0;" id="irNlVacio">Sin artículos. Agregá al menos uno.</div>
            </div>
            <div style="font-size:.8rem;color:var(--text-muted);margin-top:4px;" id="irNlTotalLabel"></div>
        </div>
        <div class="ir-modal-footer">
            <button class="ir-modal-btn ir-modal-btn-sec" onclick="IR.cerrarModalNuevoLote()">Cancelar</button>
            <button class="ir-modal-btn ir-modal-btn-primary" id="irNlBtnCrear" onclick="IR.nlCrearLote()" disabled>Crear lote</button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" crossorigin="anonymous"></script>
<script>
window.INGRESO_REVISION_BOOT = {
    idUsuario: <?= (int)$idUsuarioBoot ?>,
    pcId:      '<?= htmlspecialchars($pcIdBoot, ENT_QUOTES, 'UTF-8') ?>',
};
</script>
<script src="ingreso_revision.js"></script>
</body>
</html>
