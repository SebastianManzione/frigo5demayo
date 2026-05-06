<?php include('includes.php'); ?>

<style>
:root {
    --bg: #0f1720;
    --panel: #18232f;
    --panel-alt: #223243;
    --line: rgba(255,255,255,.08);
    --text: #ecf2f8;
    --muted: #9cb1c4;
    --accent: #f59e0b;
    --good: #22c55e;
    --danger: #ef4444;
}

.main-header {
    display: none !important;
}

.main-footer {
    display: none !important;
}

.content-wrapper {
    margin-top: 0 !important;
}

.panel-central-wrap {
    margin: 0;
    height: 100dvh;
    font-family: "Segoe UI", Tahoma, sans-serif;
    background:
        radial-gradient(circle at top left, rgba(245,158,11,.2), transparent 30%),
        radial-gradient(circle at bottom right, rgba(34,197,94,.12), transparent 30%),
        var(--bg);
    color: var(--text);
    overflow: hidden;
    display: flex;
    flex-direction: column;
}
.panel-central-wrap * { box-sizing: border-box; }
.panel-central-wrap .wrap {
    padding: 8px 10px 6px;
    display: grid;
    grid-template-rows: auto 1fr;
    gap: 7px;
    flex: 1;
    min-height: 0;
    overflow: hidden;
}
.panel-central-wrap .hero {
    display: grid;
    grid-template-columns: 1.8fr 1fr 1fr 1fr;
    gap: 7px;
}
.panel-central-wrap .card {
    background: linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.02));
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 8px 9px;
    box-shadow: 0 20px 50px rgba(0,0,0,.25);
}
.panel-central-wrap .title { font-size: 18px; font-weight: 800; letter-spacing: .01em; line-height: 1.1; }
.panel-central-wrap .subtitle { color: var(--muted); margin-top: 2px; font-size: 12px; }
.panel-central-wrap .metric-label { color: var(--muted); font-size: 11px; text-transform: uppercase; letter-spacing: .08em; }
.panel-central-wrap .metric-value { font-size: 24px; font-weight: 800; margin-top: 3px; line-height: 1; }
.panel-central-wrap .kpi-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 6px;
    margin-top: 5px;
}
.panel-central-wrap .kpi-item {
    padding: 7px;
    border-radius: 10px;
    background: rgba(255,255,255,.04);
    border: 1px solid rgba(255,255,255,.08);
}
.panel-central-wrap .kpi-item .metric-label { font-size: 10px; }
.panel-central-wrap .kpi-item .metric-value { font-size: 16px; margin-top: 2px; }
.panel-central-wrap .best-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 6px;
}
.panel-central-wrap .best-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 24px;
    padding: 0 9px;
    border-radius: 999px;
    background: rgba(245,158,11,.16);
    color: #fcd34d;
    border: 1px solid rgba(245,158,11,.35);
    font-size: 11px;
    font-weight: 900;
    letter-spacing: .05em;
}
.panel-central-wrap .best-name { font-size: 16px; font-weight: 800; line-height: 1.2; }
.panel-central-wrap .best-name i { margin-right: 6px; opacity: .9; }
.panel-central-wrap .best-meta { color: var(--muted); font-size: 12px; margin-top: 4px; }
.panel-central-wrap .best-total { margin-top: 6px; font-size: 21px; font-weight: 900; color: #fcd34d; line-height: 1; }
.panel-central-wrap .best-sep {
    height: 1px;
    background: rgba(255,255,255,.12);
    margin: 8px 0 7px;
}
.panel-central-wrap .collector-title {
    color: var(--muted);
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: .08em;
}
.panel-central-wrap .collector-name {
    font-size: 14px;
    font-weight: 800;
    margin-top: 3px;
    line-height: 1.2;
}
.panel-central-wrap .collector-name i {
    margin-right: 6px;
    opacity: .9;
}
.panel-central-wrap .collector-meta {
    color: var(--muted);
    font-size: 12px;
    margin-top: 3px;
}
.panel-central-wrap .collector-total {
    margin-top: 4px;
    font-size: 17px;
    font-weight: 800;
    color: #86efac;
    line-height: 1;
}
.panel-central-wrap .collector-top-list {
    margin: 7px 0 0;
    padding: 0;
    list-style: none;
    display: grid;
    gap: 5px;
}
.panel-central-wrap .collector-top-item {
    display: grid;
    grid-template-columns: auto 1fr auto;
    gap: 7px;
    align-items: center;
    font-size: 12px;
    color: var(--text);
}
.panel-central-wrap .collector-medal {
    width: 19px;
    height: 19px;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    font-weight: 900;
    color: #111827;
}
.panel-central-wrap .collector-medal.gold { background: #fcd34d; }
.panel-central-wrap .collector-medal.silver { background: #d1d5db; }
.panel-central-wrap .collector-medal.bronze { background: #fdba74; }
.panel-central-wrap .collector-top-total {
    color: #86efac;
    font-weight: 800;
}
.panel-central-wrap .layout {
    display: grid;
    grid-template-columns: 2.2fr 1fr;
    gap: 7px;
    min-height: 0;
    overflow: hidden;
}
.panel-central-wrap .layout > .card {
    display: flex;
    flex-direction: column;
    min-height: 0;
}
.panel-central-wrap .section-title { font-size: 15px; font-weight: 700; margin-bottom: 6px; line-height: 1.1; }
.panel-central-wrap .legend {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 8px;
}
.panel-central-wrap .legend-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(255,255,255,.07);
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 999px;
    padding: 4px 8px;
    color: var(--text);
    font-size: 12px;
    font-weight: 700;
}
.panel-central-wrap .legend-status {
    display: inline-flex;
    align-items: center;
    border-radius: 999px;
    padding: 2px 8px;
    font-size: 10px;
    font-weight: 900;
    letter-spacing: .06em;
    text-transform: uppercase;
}
.panel-central-wrap .legend-status.busy {
    background: rgba(245,158,11,.2);
    color: #fcd34d;
    border: 1px solid rgba(245,158,11,.35);
}
.panel-central-wrap .legend-status.free {
    background: rgba(34,197,94,.18);
    color: #86efac;
    border: 1px solid rgba(34,197,94,.35);
}
.panel-central-wrap .legend-dot {
    width: 12px;
    height: 12px;
    border-radius: 999px;
    border: 1px solid rgba(255,255,255,.25);
    display: inline-block;
}
.panel-central-wrap .vendor-icon {
    width: 18px;
    text-align: center;
    opacity: .9;
    margin-right: 5px;
}
.panel-central-wrap .vendors-carts { display: grid; grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); gap: 6px; }
.panel-central-wrap .vendor-cart {
    background: rgba(255,255,255,.03);
    border: 1px solid rgba(255,255,255,.08);
    border-left: 8px solid var(--accent);
    border-radius: 12px;
    padding: 6px;
}
.panel-central-wrap .vendor-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    margin-bottom: 6px;
    border-bottom: 1px solid rgba(255,255,255,.08);
    padding-bottom: 6px;
}
.panel-central-wrap .vendor-name { font-size: 14px; font-weight: 800; line-height: 1.15; }
.panel-central-wrap .vendor-meta { color: var(--muted); font-size: 11px; }
.panel-central-wrap .items {
    display: grid;
    gap: 6px;
    max-height: none;
    min-height: 0;
    overflow: hidden;
    padding-right: 4px;
}
.panel-central-wrap #carritoItems,
.panel-central-wrap #ventasRecientes {
    flex: 1;
    min-height: 0;
    overflow: hidden;
    padding-right: 4px;
}
.panel-central-wrap .item {
    display: grid;
    grid-template-columns: 1fr auto auto;
    gap: 6px;
    align-items: center;
    background: var(--panel-alt);
    border-radius: 10px;
    padding: 6px;
    border: 1px solid rgba(255,255,255,.05);
}
.panel-central-wrap .item-name { font-size: 13px; font-weight: 700; line-height: 1.15; }
.panel-central-wrap .item-meta { color: var(--muted); font-size: 10px; margin-top: 2px; }
.panel-central-wrap .item-qty { font-size: 13px; font-weight: 800; }
.panel-central-wrap .item-total { font-size: 14px; font-weight: 800; color: var(--accent); }
.panel-central-wrap .sales { display: grid; gap: 10px; }
.panel-central-wrap .sale {
    padding: 9px;
    border-radius: 12px;
    background: linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.02));
    border: 1px solid rgba(255,255,255,.08);
    border-left: 5px solid rgba(34,197,94,.75);
    cursor: pointer;
    transition: transform .12s ease, background .12s ease;
    position: relative;
}
.panel-central-wrap .sale.new-sale {
    animation: saleFlash 2s ease;
}
.panel-central-wrap .sale.new-sale::after {
    content: 'NUEVO';
    position: absolute;
    top: 8px;
    right: 8px;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 10px;
    font-weight: 900;
    letter-spacing: .06em;
    background: #22c55e;
    color: #06270f;
    border: 1px solid rgba(255,255,255,.3);
    animation: newBadgeFade 2.2s ease forwards;
}
.panel-central-wrap .sale:hover {
    background: rgba(255,255,255,.08);
    transform: translateY(-1px);
}
.panel-central-wrap .sale-id { font-size: 14px; font-weight: 800; }
.panel-central-wrap .sale-meta { margin-top: 4px; color: var(--muted); font-size: 12px; }
.panel-central-wrap .sale-total { margin-top: 6px; font-size: 21px; font-weight: 900; color: var(--good); }
.panel-central-wrap .sale-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
.panel-central-wrap .sale-chip {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 24px;
    padding: 0 9px;
    border-radius: 999px;
    background: rgba(34,197,94,.14);
    color: #86efac;
    border: 1px solid rgba(34,197,94,.3);
    font-size: 11px;
    font-weight: 900;
    text-transform: uppercase;
    letter-spacing: .06em;
}
.panel-central-wrap .sales.auto-scroll {
    overflow-y: auto;
    overflow-x: hidden;
    scrollbar-width: none;
}
.panel-central-wrap .sales.auto-scroll::-webkit-scrollbar {
    width: 0;
    height: 0;
}
.panel-central-wrap .empty {
    display: grid;
    place-items: center;
    min-height: 240px;
    color: var(--muted);
    font-size: 24px;
    border: 2px dashed rgba(255,255,255,.08);
    border-radius: 18px;
}
.panel-central-wrap .footer-links { display: flex; gap: 8px; margin-top: 8px; }
.panel-central-wrap .footer-links a {
    color: var(--text);
    text-decoration: none;
    background: rgba(255,255,255,.06);
    border: 1px solid var(--line);
    padding: 7px 10px;
    border-radius: 999px;
    font-size: 13px;
}
.panel-central-wrap .modal {
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.6);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 9999;
}
.panel-central-wrap .modal.show { display: flex; }
.panel-central-wrap .modal-content {
    width: min(960px, 92vw);
    max-height: 88vh;
    overflow: auto;
    background: #111b26;
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 14px;
}
.panel-central-wrap .modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 10px;
}
.panel-central-wrap .modal-title { font-size: 18px; font-weight: 800; }
.panel-central-wrap .modal-close {
    background: #ef4444;
    border: none;
    color: #fff;
    border-radius: 8px;
    padding: 6px 10px;
    cursor: pointer;
    font-weight: 700;
}
.panel-central-wrap .detail-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.panel-central-wrap .detail-table th, .panel-central-wrap .detail-table td { padding: 8px 6px; border-bottom: 1px solid rgba(255,255,255,.08); text-align: left; }
.panel-central-wrap .detail-block-title { margin: 10px 0 6px; font-size: 14px; font-weight: 800; color: var(--muted); }

.panel-central-wrap .panel-tv-footer {
    flex-shrink: 0;
    height: 34px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-top: 1px solid var(--line);
    color: var(--muted);
    font-size: 13px;
    letter-spacing: .04em;
    background: rgba(255,255,255,.03);
}

.panel-central-wrap .panel-tv-footer strong {
    color: #6484BC;
    margin-left: 6px;
}

@keyframes saleFlash {
    0% {
        background: rgba(34,197,94,.28);
        box-shadow: 0 0 0 0 rgba(34,197,94,.45);
    }
    40% {
        background: rgba(34,197,94,.18);
        box-shadow: 0 0 0 8px rgba(34,197,94,0);
    }
    100% {
        background: linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.02));
        box-shadow: none;
    }
}

@keyframes newBadgeFade {
    0%, 70% { opacity: 1; transform: translateY(0); }
    100% { opacity: 0; transform: translateY(-4px); }
}

@media (max-width: 1200px) {
    .panel-central-wrap .hero,
    .panel-central-wrap .layout {
        grid-template-columns: 1fr;
    }
    .panel-central-wrap .items {
        max-height: none;
    }
    .panel-central-wrap {
        overflow-y: auto;
    }
}
</style>

<div class="content-wrapper" style="padding:0;overflow:hidden;height:100dvh;">
  <div class="panel-central-wrap">
    <div class="wrap">
        <div class="hero">
            <div class="card">
                <div class="title" id="negocioNombre">Frigo 5 de Mayo</div>
                <div class="subtitle">Panel gigante de carritos y cierres en tiempo real</div>
                <div class="legend" id="legendVendedores"></div>
                <div class="footer-links">
                    <a href="config#balmanz_tv">Configuración</a>
                    <a href="tvs_admin">Gestión TVs</a>
                    <a href="cajero">Abrir caja</a>
                    <a href="carritos_cerrados">Todos los carritos</a>
                    <a href="lista_precios_tv" target="_blank">📺 Lista de precios (TV)</a>
                </div>
            </div>
            <div class="card">
                <div class="metric-label">Actividad en vivo</div>
                <div class="kpi-grid">
                    <div class="kpi-item">
                        <div class="metric-label">Items en carrito</div>
                        <div class="metric-value" id="itemsCount">0</div>
                    </div>
                    <div class="kpi-item">
                        <div class="metric-label">Carritos activos</div>
                        <div class="metric-value" id="carritosActivos">0</div>
                    </div>
                    <div class="kpi-item">
                        <div class="metric-label">Vendedores activos</div>
                        <div class="metric-value" id="vendedoresActivos">0</div>
                    </div>
                    <div class="kpi-item">
                        <div class="metric-label">Kg en carritos</div>
                        <div class="metric-value" id="kgEnCarritos">0</div>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="metric-label">Resumen de hoy</div>
                <div class="kpi-grid">
                    <div class="kpi-item">
                        <div class="metric-label">Ventas hoy</div>
                        <div class="metric-value" id="ventasHoy">0</div>
                    </div>
                    <div class="kpi-item">
                        <div class="metric-label">Total vendido</div>
                        <div class="metric-value" id="totalHoy">$0.00</div>
                    </div>
                    <div class="kpi-item">
                        <div class="metric-label">Kg vendidos</div>
                        <div class="metric-value" id="kgHoy">0</div>
                    </div>
                    <div class="kpi-item">
                        <div class="metric-label">Ticket promedio</div>
                        <div class="metric-value" id="ticketPromedio">$0.00</div>
                    </div>
                </div>
            </div>
            <div class="card">
                <div class="best-head">
                    <div class="metric-label">Mejor vendedor del día</div>
                    <span class="best-badge">TOP</span>
                </div>
                <div class="best-name" id="bestSellerNombre">Sin ventas hoy</div>
                <div class="best-meta" id="bestSellerMeta">Esperando cierres...</div>
                <div class="best-total" id="bestSellerTotal">$0.00</div>

                <div class="best-sep"></div>
                <div class="collector-title">Mejor cobrador del día</div>
                <div class="collector-name" id="bestCollectorNombre"><i class="fas fa-cash-register"></i>Sin cobros hoy</div>
                <div class="collector-meta" id="bestCollectorMeta">Esperando cobros...</div>
                <div class="collector-total" id="bestCollectorTotal">$0.00</div>
                <ul class="collector-top-list" id="bestCollectorsTop">
                    <li class="collector-top-item"><span class="collector-medal gold">1</span><span>Sin datos</span><span class="collector-top-total">$0.00</span></li>
                </ul>
            </div>
        </div>

        <div class="layout">
            <div class="card">
                <div class="section-title">Carritos por vendedor (1 vendedor = 1 carrito)</div>
                <div class="items" id="carritoItems"></div>
            </div>
            <div class="card">
                <div class="section-title">Últimos carritos cerrados</div>
                <div class="sales auto-scroll" id="ventasRecientes"></div>
            </div>
        </div>
    </div>

    <div class="panel-tv-footer">Powered by <strong>SisteMANZ</strong></div>

    <div class="modal" id="ventaModal" onclick="if(event.target.id==='ventaModal'){cerrarVentaDetalle();}">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title" id="ventaModalTitle">Detalle de cierre</div>
                <button class="modal-close" onclick="cerrarVentaDetalle()">Cerrar</button>
            </div>
            <div id="ventaModalBody"></div>
        </div>
    </div>
  </div>
</div>

<script>
let panelRefresh = 1500;
let moneda = '$';
let ventasAutoScrollTimer = null;
let ventasRecientesPrevSet = new Set();
let ventasNuevasHasta = {};

const formatter2 = new Intl.NumberFormat('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const formatter3 = new Intl.NumberFormat('es-AR', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
const formatter0 = new Intl.NumberFormat('es-AR', { maximumFractionDigits: 0 });

function money(value) {
    return `${moneda}${formatter2.format(Number(value || 0))}`;
}

function qtyKg(value) {
    return formatter3.format(Number(value || 0));
}

function qtyInt(value) {
    return formatter0.format(Number(value || 0));
}

function safeIconClass(icono) {
    const t = String(icono || '').trim().toLowerCase();
    if (/^fa[srldb]?\s+fa-[a-z0-9-]+$/.test(t)) return t;
    if (/^fa-[a-z0-9-]+$/.test(t)) return `fas ${t}`;
    return 'fas fa-user-circle';
}

function renderCarrito(carritosPorVendedor, config) {
    const container = document.getElementById('carritoItems');
    if (!carritosPorVendedor.length) {
        container.innerHTML = '<div class="empty">Sin artículos en carritos activos</div>';
        return;
    }

    container.innerHTML = `<div class="vendors-carts">${carritosPorVendedor.map(grupo => `
        <div class="vendor-cart" style="border-left-color:${grupo.color_hex || '#667EEA'};">
            <div class="vendor-head">
                <div>
                    <div class="vendor-name"><i class="vendor-icon ${safeIconClass(grupo.icono)}"></i>Carrito de ${grupo.vendedor_nombre || 'Sin vendedor'} (#${grupo.codigo_vendedor || '-'})</div>
                    <div class="vendor-meta">${qtyInt(grupo.items_count || 0)} items | ${qtyKg(grupo.cantidad_total || 0)} kg</div>
                </div>
                <div class="item-total">${money(grupo.total)}</div>
            </div>
            <div class="vendors-items">
                ${(grupo.items || []).map(item => {
                    const unidad = String(item.unidad || 'KG').toUpperCase();
                    const cantidad = Number(item.cantidad || 0);
                    const cantidadTexto = (unidad === 'UN' || unidad === 'U' || unidad === 'UND' || unidad === 'UNIDAD')
                        ? `${qtyInt(Math.round(cantidad))} ${unidad}`
                        : `${qtyKg(cantidad)} ${unidad}`;
                    return `
                        <div class="item">
                            <div>
                                <div class="item-name">[${item.codigo_producto}] ${item.nombre}</div>
                                <div class="item-meta">${config.mostrar_pc_origen && item.pc_origen ? `PC: ${item.pc_origen}` : 'Carrito activo'}</div>
                            </div>
                            <div class="item-qty">${cantidadTexto}</div>
                            <div class="item-total">${money(item.subtotal)}</div>
                        </div>
                    `;
                }).join('')}
            </div>
        </div>
    `).join('')}</div>`;
}

function renderVentas(ventas) {
    const container = document.getElementById('ventasRecientes');
    if (!ventas.length) {
        container.innerHTML = '<div class="empty">Todavía no hay cierres</div>';
        detenerAutoScrollVentas();
        return;
    }

    const actualSet = new Set((ventas || []).map(v => String(v.venta_id || '')));
    const ahora = Date.now();

    Object.keys(ventasNuevasHasta).forEach((id) => {
        if (!actualSet.has(id) || ventasNuevasHasta[id] < (ahora - 3000)) {
            delete ventasNuevasHasta[id];
        }
    });

    container.innerHTML = ventas.map(venta => {
        const idVenta = String(venta.venta_id || '');
        if (idVenta !== '' && !ventasRecientesPrevSet.has(idVenta) && !ventasNuevasHasta[idVenta]) {
            ventasNuevasHasta[idVenta] = ahora + 2200;
        }
        const esNueva = idVenta !== '' && (ventasNuevasHasta[idVenta] || 0) > ahora;
        return `
        <div class="sale${esNueva ? ' new-sale' : ''}" onclick="abrirVentaDetalle('${venta.venta_id}')">
            <div class="sale-top">
                <div class="sale-id">${(parseInt(venta.numero_venta) > 0) ? `N° ${venta.numero_venta}` : venta.venta_id}</div>
                <span class="sale-chip">Cerrado</span>
            </div>
            <div class="sale-meta" style="font-size:11px;opacity:.85">${venta.venta_id}</div>
            <div class="sale-meta">#${venta.codigo_vendedor_cierre || '-'} ${venta.vendedor_cierre} | ${qtyInt(venta.items_count || 0)} items | ${qtyKg(venta.cantidad_total || 0)} kg</div>
            ${(Array.isArray(venta.detalle_preview) && venta.detalle_preview.length)
                ? `<div class="sale-meta">${venta.detalle_preview.map(d => `${d.codigo_producto ? `[${d.codigo_producto}] ` : ''}${d.nombre} (${qtyKg(d.cantidad || 0)})`).join(' · ')}</div>`
                : ''}
            ${(Number(venta.detalle_preview_restantes || 0) > 0)
                ? `<div class="sale-meta">+${qtyInt(venta.detalle_preview_restantes)} item(s) más…</div>`
                : ''}
            ${(Number(venta.anulados_count || 0) > 0) ? `<div class="sale-meta">Anulados: ${venta.anulados_count} | ${money(venta.anulados_total || 0)}</div>` : ''}
            <div class="sale-total">${money(venta.total)}</div>
            <div class="sale-meta">${venta.created_at}</div>
        </div>
    `;
    }).join('');

    detenerAutoScrollVentas();
    container.scrollTop = 0;
    ventasRecientesPrevSet = actualSet;
}

function detenerAutoScrollVentas() {
    if (ventasAutoScrollTimer) {
        clearInterval(ventasAutoScrollTimer);
        ventasAutoScrollTimer = null;
    }
}

function iniciarAutoScrollVentas() {
    const container = document.getElementById('ventasRecientes');
    if (!container) return;

    detenerAutoScrollVentas();

    if (container.scrollHeight <= container.clientHeight + 6) {
        container.scrollTop = 0;
        return;
    }

    let direccion = 1;
    let pausa = 0;

    ventasAutoScrollTimer = setInterval(() => {
        if (!container) return;
        if (pausa > 0) {
            pausa -= 1;
            return;
        }

        container.scrollTop += direccion;

        const maxScroll = container.scrollHeight - container.clientHeight;
        if (container.scrollTop >= maxScroll) {
            container.scrollTop = maxScroll;
            direccion = -1;
            pausa = 30;
        } else if (container.scrollTop <= 0) {
            container.scrollTop = 0;
            direccion = 1;
            pausa = 30;
        }
    }, 45);
}

async function abrirVentaDetalle(ventaId) {
    try {
        const response = await fetch(`<?= $GLOBALS['pathJS'] ?>/api_servidor.php?action=venta_detalle&venta_id=${encodeURIComponent(ventaId)}`);
        const data = await response.json();
        if (!data.success || !data.data) return;

        const venta = data.data;
        const activos = Array.isArray(venta.activos) ? venta.activos : [];
        const anulados = Array.isArray(venta.anulados) ? venta.anulados : [];

        const nro = (parseInt(venta.numero_venta) > 0) ? `N° ${venta.numero_venta}` : venta.venta_id;
        document.getElementById('ventaModalTitle').textContent = `Cierre ${nro} · #${venta.codigo_vendedor_cierre || '-'} ${venta.vendedor_cierre || ''}`;

        const tabla = (rows, mostrarAnulacion = false) => {
            if (!rows.length) return '<div class="sale-meta">Sin items</div>';
            return `
                <table class="detail-table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nombre</th>
                            <th>Cantidad</th>
                            <th>Subtotal</th>
                            ${mostrarAnulacion ? '<th>Anulado por</th><th>Fecha anulación</th>' : ''}
                        </tr>
                    </thead>
                    <tbody>
                        ${rows.map(r => `
                            <tr>
                                <td>${r.codigo_producto || '-'}</td>
                                <td>${r.nombre || '-'}</td>
                                <td>${qtyKg(r.cantidad || 0)}</td>
                                <td>${money(r.subtotal || 0)}</td>
                                ${mostrarAnulacion ? `<td>${r.anulado_por_nombre || '-'}</td><td>${r.anulado_at || '-'}</td>` : ''}
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        };

        document.getElementById('ventaModalBody').innerHTML = `
            <div class="sale-meta">Fecha: ${venta.created_at}</div>
            <div class="sale-meta">Total cierre: ${money(venta.total)} · Items: ${venta.items_count}</div>
            <div class="detail-block-title">Items vendidos</div>
            ${tabla(activos, false)}
            <div class="detail-block-title">Items anulados</div>
            ${tabla(anulados, true)}
        `;

        document.getElementById('ventaModal').classList.add('show');
    } catch (e) {
        console.error('No se pudo abrir detalle de venta', e);
    }
}

function cerrarVentaDetalle() {
    document.getElementById('ventaModal').classList.remove('show');
}

function renderLegend(vendedores, carritosPorVendedor = []) {
    const container = document.getElementById('legendVendedores');
    if (!container) return;

    if (!Array.isArray(vendedores) || !vendedores.length) {
        container.innerHTML = '';
        return;
    }

    const ocupados = new Set((carritosPorVendedor || []).map(c => String(c.codigo_vendedor || '').trim()));
    const vendedoresOrdenados = [...vendedores].sort((a, b) => {
        const aBusy = ocupados.has(String(a.codigo || '').trim()) ? 1 : 0;
        const bBusy = ocupados.has(String(b.codigo || '').trim()) ? 1 : 0;
        return bBusy - aBusy;
    });

    container.innerHTML = vendedoresOrdenados.map(v => `
        <span class="legend-chip">
            <span class="legend-dot" style="background:${v.color_hex || '#667EEA'}"></span>
            <i class="vendor-icon ${safeIconClass(v.icono)}"></i>
            #${v.codigo || '-'} ${v.nombre || 'Vendedor'}
            <span class="legend-status ${ocupados.has(String(v.codigo || '').trim()) ? 'busy' : 'free'}">${ocupados.has(String(v.codigo || '').trim()) ? 'Atendiendo' : 'Libre'}</span>
        </span>
    `).join('');
}

function renderResumenDia(resumen) {
    const r = resumen || {};
    const best = r.mejor_vendedor || null;
    const bestCollector = r.mejor_cobrador || null;
    const topCollectors = Array.isArray(r.top_cobradores) ? r.top_cobradores : [];
    const bestIcon = best ? safeIconClass(best.icono) : 'fas fa-user-circle';

    document.getElementById('ventasHoy').textContent = qtyInt(r.ventas_hoy || 0);
    document.getElementById('totalHoy').textContent = money(r.total_hoy || 0);
    document.getElementById('kgHoy').textContent = qtyKg(r.kg_hoy || 0);
    document.getElementById('ticketPromedio').textContent = money(r.ticket_promedio || 0);

    if (best) {
        const cod = best.codigo_vendedor ? `#${best.codigo_vendedor}` : '#-';
        document.getElementById('bestSellerNombre').innerHTML = `<i class="${bestIcon}"></i>${best.vendedor || 'Sin vendedor'} (${cod})`;
        document.getElementById('bestSellerMeta').textContent = `${qtyInt(best.ventas || 0)} cierres · ${qtyKg(best.kg || 0)} kg`;
        document.getElementById('bestSellerTotal').textContent = money(best.total || 0);
    } else {
        document.getElementById('bestSellerNombre').innerHTML = '<i class="fas fa-user-circle"></i>Sin ventas hoy';
        document.getElementById('bestSellerMeta').textContent = 'Esperando cierres...';
        document.getElementById('bestSellerTotal').textContent = money(0);
    }

    if (bestCollector && String(bestCollector.cobrador || '').trim() !== '') {
        document.getElementById('bestCollectorNombre').innerHTML = `<i class="fas fa-cash-register"></i>${bestCollector.cobrador}`;
        document.getElementById('bestCollectorMeta').textContent = `${qtyInt(bestCollector.cobros || 0)} cobros`;
        document.getElementById('bestCollectorTotal').textContent = money(bestCollector.total_cobrado || 0);
    } else {
        document.getElementById('bestCollectorNombre').innerHTML = '<i class="fas fa-cash-register"></i>Sin cobros hoy';
        document.getElementById('bestCollectorMeta').textContent = 'Esperando cobros...';
        document.getElementById('bestCollectorTotal').textContent = money(0);
    }

    const topEl = document.getElementById('bestCollectorsTop');
    if (!topCollectors.length) {
        topEl.innerHTML = '<li class="collector-top-item"><span class="collector-medal gold">1</span><span>Sin datos</span><span class="collector-top-total">$0.00</span></li>';
        return;
    }

    const medalClass = ['gold', 'silver', 'bronze'];
    topEl.innerHTML = topCollectors.slice(0, 3).map((c, idx) => `
        <li class="collector-top-item">
            <span class="collector-medal ${medalClass[idx] || 'bronze'}">${idx + 1}</span>
            <span>${c.cobrador || 'Sin nombre'} · ${qtyInt(c.cobros || 0)} cobros</span>
            <span class="collector-top-total">${money(c.total_cobrado || 0)}</span>
        </li>
    `).join('');
}

async function loadPanel() {
    try {
        const response = await fetch('<?= $GLOBALS['pathJS'] ?>/api_servidor.php?action=panel_estado', { cache: 'no-store' });
        const data = await response.json();
        if (!data.success || !data.data) return;

        const config = data.data.config || {};
        const vendedores = data.data.vendedores || [];
        const carrito = data.data.carrito || { items: [], items_count: 0, total: 0 };
        const carritosPorVendedor = data.data.carritos_por_vendedor || [];
        const ventas = data.data.ventas_recientes || [];
        const resumenDia = data.data.resumen_dia || {};

        document.getElementById('negocioNombre').textContent = config.nombre_negocio || 'Frigo 5 de Mayo';
        document.title = `${config.nombre_sistema || 'Balmanz Central'} | ${config.nombre_negocio || 'Frigo 5 de Mayo'}`;
        document.getElementById('itemsCount').textContent = qtyInt(carrito.items_count || 0);
        document.getElementById('carritosActivos').textContent = qtyInt(carritosPorVendedor.length || 0);
        document.getElementById('vendedoresActivos').textContent = qtyInt(vendedores.length || 0);
        document.getElementById('kgEnCarritos').textContent = qtyKg(carrito.cantidad_total || 0);
        moneda = config.moneda || '$';
        panelRefresh = parseInt(config.panel_refresh_ms || panelRefresh, 10);

        renderLegend(vendedores, carritosPorVendedor);
        renderResumenDia(resumenDia);
        renderCarrito(carritosPorVendedor, config);
        renderVentas(ventas);
    } catch (error) {
        console.error('Error cargando panel', error);
    }
}

loadPanel();
setInterval(loadPanel, panelRefresh);
</script>

<?php include('inc/footer.php'); ?>
