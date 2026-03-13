<?php
header('Location: /frigo5demayo/sistema/panel_central', true, 302);
exit;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Central | Frigo 5 de Mayo</title>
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
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", Tahoma, sans-serif;
            background:
                radial-gradient(circle at top left, rgba(245,158,11,.2), transparent 30%),
                radial-gradient(circle at bottom right, rgba(34,197,94,.12), transparent 30%),
                var(--bg);
            color: var(--text);
        }
        .wrap {
            padding: 14px;
            display: grid;
            gap: 12px;
        }
        .hero {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 10px;
        }
        .card {
            background: linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.02));
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 12px;
            box-shadow: 0 20px 50px rgba(0,0,0,.25);
        }
        .title { font-size: 30px; font-weight: 800; letter-spacing: .02em; }
        .subtitle { color: var(--muted); margin-top: 4px; font-size: 14px; }
        .metric-label { color: var(--muted); font-size: 14px; text-transform: uppercase; letter-spacing: .08em; }
        .metric-value { font-size: 38px; font-weight: 800; margin-top: 6px; }
        .layout {
            display: grid;
            grid-template-columns: 2.2fr 1fr;
            gap: 10px;
            min-height: calc(100vh - 140px);
        }
        .section-title { font-size: 18px; font-weight: 700; margin-bottom: 8px; }
        .legend {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
        }
        .legend-chip {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255,255,255,.07);
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 999px;
            padding: 6px 10px;
            color: var(--text);
            font-size: 13px;
            font-weight: 700;
        }
        .legend-dot {
            width: 12px;
            height: 12px;
            border-radius: 999px;
            border: 1px solid rgba(255,255,255,.25);
            display: inline-block;
        }
        .vendors-carts { display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 8px; }
        .vendor-cart {
            background: rgba(255,255,255,.03);
            border: 1px solid rgba(255,255,255,.08);
            border-left: 8px solid var(--accent);
            border-radius: 12px;
            padding: 8px;
        }
        .vendor-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 10px;
            border-bottom: 1px solid rgba(255,255,255,.08);
            padding-bottom: 8px;
        }
        .vendor-name { font-size: 15px; font-weight: 800; }
        .vendor-meta { color: var(--muted); font-size: 12px; }
        .items {
            display: grid;
            gap: 8px;
            max-height: calc(100vh - 180px);
            overflow: auto;
            padding-right: 4px;
        }
        .item {
            display: grid;
            grid-template-columns: 1fr auto auto;
            gap: 8px;
            align-items: center;
            background: var(--panel-alt);
            border-radius: 10px;
            padding: 8px;
            border: 1px solid rgba(255,255,255,.05);
        }
        .item-name { font-size: 16px; font-weight: 700; }
        .item-meta { color: var(--muted); font-size: 12px; margin-top: 3px; }
        .item-qty { font-size: 16px; font-weight: 800; }
        .item-total { font-size: 16px; font-weight: 800; color: var(--accent); }
        .sales { display: grid; gap: 10px; }
        .sale {
            padding: 10px;
            border-radius: 10px;
            background: rgba(255,255,255,.03);
            border: 1px solid rgba(255,255,255,.05);
            cursor: pointer;
            transition: transform .12s ease, background .12s ease;
        }
        .sale:hover {
            background: rgba(255,255,255,.08);
            transform: translateY(-1px);
        }
        .sale-id { font-size: 14px; font-weight: 700; }
        .sale-meta { margin-top: 4px; color: var(--muted); }
        .sale-total { margin-top: 6px; font-size: 18px; font-weight: 800; color: var(--good); }
        .empty {
            display: grid;
            place-items: center;
            min-height: 240px;
            color: var(--muted);
            font-size: 24px;
            border: 2px dashed rgba(255,255,255,.08);
            border-radius: 18px;
        }
        .footer-links { display: flex; gap: 14px; margin-top: 10px; }
        .footer-links a {
            color: var(--text);
            text-decoration: none;
            background: rgba(255,255,255,.06);
            border: 1px solid var(--line);
            padding: 10px 14px;
            border-radius: 999px;
        }
        .modal {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.6);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        .modal.show { display: flex; }
        .modal-content {
            width: min(960px, 92vw);
            max-height: 88vh;
            overflow: auto;
            background: #111b26;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 14px;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }
        .modal-title { font-size: 18px; font-weight: 800; }
        .modal-close {
            background: #ef4444;
            border: none;
            color: #fff;
            border-radius: 8px;
            padding: 6px 10px;
            cursor: pointer;
            font-weight: 700;
        }
        .detail-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .detail-table th, .detail-table td { padding: 8px 6px; border-bottom: 1px solid rgba(255,255,255,.08); text-align: left; }
        .detail-block-title { margin: 10px 0 6px; font-size: 14px; font-weight: 800; color: var(--muted); }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="hero">
            <div class="card">
                <div class="title" id="negocioNombre">Frigo 5 de Mayo</div>
                <div class="subtitle">Panel gigante de carritos y cierres en tiempo real</div>
                <div class="legend" id="legendVendedores"></div>
                <div class="footer-links">
                    <a href="/frigo5demayo/sistema/config#balmanz_tv">Configuracion</a>
                    <a href="/balmanz/caja.php">Abrir caja</a>
                </div>
            </div>
            <div class="card">
                <div class="metric-label">Items en carrito</div>
                <div class="metric-value" id="itemsCount">0</div>
            </div>
            <div class="card">
                <div class="metric-label">Total en todos los carritos</div>
                <div class="metric-value" id="totalActual">$0.00</div>
            </div>
        </div>

        <div class="layout">
            <div class="card">
                <div class="section-title">Carritos por vendedor (1 vendedor = 1 carrito)</div>
                <div class="items" id="carritoItems"></div>
            </div>
            <div class="card">
                <div class="section-title">Ultimos cierres</div>
                <div class="sales" id="ventasRecientes"></div>
            </div>
        </div>
    </div>

    <div class="modal" id="ventaModal" onclick="if(event.target.id==='ventaModal'){cerrarVentaDetalle();}">
        <div class="modal-content">
            <div class="modal-header">
                <div class="modal-title" id="ventaModalTitle">Detalle de cierre</div>
                <button class="modal-close" onclick="cerrarVentaDetalle()">Cerrar</button>
            </div>
            <div id="ventaModalBody"></div>
        </div>
    </div>

    <script>
        let panelRefresh = 1500;
        let moneda = '$';

        function money(value) {
            return `${moneda}${Number(value || 0).toFixed(2)}`;
        }

        function renderCarrito(carritosPorVendedor, config) {
            const container = document.getElementById('carritoItems');
            if (!carritosPorVendedor.length) {
                container.innerHTML = '<div class="empty">Sin articulos en carritos activos</div>';
                return;
            }

            container.innerHTML = `<div class="vendors-carts">${carritosPorVendedor.map(grupo => `
                <div class="vendor-cart" style="border-left-color:${grupo.color_hex || '#667EEA'};">
                    <div class="vendor-head">
                        <div>
                            <div class="vendor-name">Carrito de ${grupo.vendedor_nombre || 'Sin vendedor'} (#${grupo.codigo_vendedor || '-'})</div>
                            <div class="vendor-meta">${grupo.items_count || 0} items | ${Number(grupo.cantidad_total || 0).toFixed(3)} kg</div>
                        </div>
                        <div class="item-total">${money(grupo.total)}</div>
                    </div>
                    <div class="vendors-items">
                        ${(grupo.items || []).map(item => `
                            ${(() => {
                                const unidad = String(item.unidad || 'KG').toUpperCase();
                                const cantidad = Number(item.cantidad || 0);
                                const cantidadTexto = (unidad === 'UN' || unidad === 'U' || unidad === 'UND' || unidad === 'UNIDAD')
                                    ? `${Math.round(cantidad)} ${unidad}`
                                    : `${cantidad.toFixed(3)} ${unidad}`;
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
                            })()}
                        `).join('')}
                    </div>
                </div>
            `).join('')}</div>`;
        }

        function renderVentas(ventas) {
            const container = document.getElementById('ventasRecientes');
            if (!ventas.length) {
                container.innerHTML = '<div class="empty">Todavia no hay cierres</div>';
                return;
            }

            container.innerHTML = ventas.map(venta => `
                <div class="sale" onclick="abrirVentaDetalle('${venta.venta_id}')">
                    <div class="sale-id">${venta.venta_id}</div>
                    <div class="sale-meta">#${venta.codigo_vendedor_cierre || '-'} ${venta.vendedor_cierre} | ${venta.items_count} items | ${Number(venta.cantidad_total).toFixed(3)} kg</div>
                    ${(Number(venta.anulados_count || 0) > 0) ? `<div class="sale-meta">Anulados: ${venta.anulados_count} | ${money(venta.anulados_total || 0)}</div>` : ''}
                    <div class="sale-total">${money(venta.total)}</div>
                    <div class="sale-meta">${venta.created_at}</div>
                </div>
            `).join('');
        }

        async function abrirVentaDetalle(ventaId) {
            try {
                const response = await fetch(`api_servidor.php?action=venta_detalle&venta_id=${encodeURIComponent(ventaId)}`);
                const data = await response.json();
                if (!data.success || !data.data) return;

                const venta = data.data;
                const activos = Array.isArray(venta.activos) ? venta.activos : [];
                const anulados = Array.isArray(venta.anulados) ? venta.anulados : [];

                document.getElementById('ventaModalTitle').textContent = `Cierre ${venta.venta_id} · #${venta.codigo_vendedor_cierre || '-'} ${venta.vendedor_cierre || ''}`;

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
                                        <td>${Number(r.cantidad || 0).toFixed(3)}</td>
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

        function renderLegend(vendedores) {
            const container = document.getElementById('legendVendedores');
            if (!container) return;

            if (!Array.isArray(vendedores) || !vendedores.length) {
                container.innerHTML = '';
                return;
            }

            container.innerHTML = vendedores.map(v => `
                <span class="legend-chip">
                    <span class="legend-dot" style="background:${v.color_hex || '#667EEA'}"></span>
                    #${v.codigo || '-'} ${v.nombre || 'Vendedor'}
                </span>
            `).join('');
        }

        async function loadPanel() {
            try {
                const response = await fetch('api_servidor.php?action=panel_estado', { cache: 'no-store' });
                const data = await response.json();
                if (!data.success || !data.data) return;

                const config = data.data.config || {};
                const vendedores = data.data.vendedores || [];
                const carrito = data.data.carrito || { items: [], items_count: 0, total: 0 };
                const carritosPorVendedor = data.data.carritos_por_vendedor || [];
                const ventas = data.data.ventas_recientes || [];

                document.getElementById('negocioNombre').textContent = config.nombre_negocio || 'Frigo 5 de Mayo';
                document.title = `${config.nombre_sistema || 'Balmanz Central'} | ${config.nombre_negocio || 'Frigo 5 de Mayo'}`;
                document.getElementById('itemsCount').textContent = carrito.items_count || 0;
                moneda = config.moneda || '$';
                panelRefresh = parseInt(config.panel_refresh_ms || panelRefresh, 10);
                document.getElementById('totalActual').textContent = money(carrito.total);

                renderLegend(vendedores);
                renderCarrito(carritosPorVendedor, config);
                renderVentas(ventas);
            } catch (error) {
                console.error('Error cargando panel', error);
            }
        }

        loadPanel();
        setInterval(loadPanel, panelRefresh);
    </script>
</body>
</html>