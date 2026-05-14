<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuracion Balmanz | Frigo 5 de Mayo</title>
    <style>
        :root {
            --bg: #f3f4f6;
            --card: #ffffff;
            --text: #172033;
            --muted: #667085;
            --accent: #0f766e;
            --line: #d8dee8;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "Segoe UI", Tahoma, sans-serif; background: linear-gradient(180deg, #f8fafc, #eef2f7); color: var(--text); }
        .wrap { max-width: 980px; margin: 0 auto; padding: 32px 20px 60px; }
        .hero { margin-bottom: 20px; }
        .hero h1 { margin: 0; font-size: 40px; }
        .hero p { color: var(--muted); font-size: 18px; }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: 20px; padding: 24px; box-shadow: 0 18px 40px rgba(15, 23, 42, .08); }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .field { display: grid; gap: 8px; margin-bottom: 16px; }
        .field.full { grid-column: 1 / -1; }
        label { font-weight: 700; }
        input, textarea { width: 100%; padding: 14px; border-radius: 12px; border: 1px solid var(--line); font: inherit; }
        textarea { min-height: 90px; }
        .row { display: flex; gap: 12px; align-items: center; }
        .actions { margin-top: 12px; display: flex; gap: 12px; }
        button, a.button { padding: 14px 18px; border-radius: 12px; border: none; background: var(--accent); color: #fff; font-weight: 700; cursor: pointer; text-decoration: none; }
        a.button.alt { background: #1f2937; }
        .status { margin-top: 14px; font-weight: 700; }
        .hint { color: var(--muted); font-size: 14px; }
        .vendors-card { margin-top: 20px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: 12px 10px; border-bottom: 1px solid var(--line); }
        th { color: var(--muted); font-size: 13px; text-transform: uppercase; }
        .vendors-grid { display: grid; grid-template-columns: 90px 1fr 90px 220px auto auto; gap: 12px; align-items: end; }
        .color-dot { width: 18px; height: 18px; border-radius: 999px; border: 1px solid #00000020; display: inline-block; vertical-align: middle; margin-right: 8px; }
    </style>
</head>
<body>
    <div class="wrap">
        <div class="hero">
            <h1>Configuracion de Balmanz</h1>
            <p>Desde esta pantalla central definis negocio, vendedores y frecuencia de actualizacion para todas las cajas.</p>
        </div>

        <div class="card">
            <div class="grid">
                <div class="field">
                    <label for="nombre_negocio">Nombre del negocio</label>
                    <input id="nombre_negocio" type="text">
                </div>
                <div class="field">
                    <label for="nombre_sistema">Nombre del sistema</label>
                    <input id="nombre_sistema" type="text">
                </div>
                <div class="field">
                    <label for="caja_refresh_ms">Refresh cajas (ms)</label>
                    <input id="caja_refresh_ms" type="number" min="500">
                </div>
                <div class="field">
                    <label for="panel_refresh_ms">Refresh panel (ms)</label>
                    <input id="panel_refresh_ms" type="number" min="500">
                </div>
                <div class="field">
                    <label for="moneda">Simbolo moneda</label>
                    <input id="moneda" type="text" maxlength="3">
                </div>
                <div class="field">
                    <label class="row"><input id="mostrar_pc_origen" type="checkbox"> Mostrar PC origen en panel</label>
                </div>
            </div>
            <div class="actions">
                <button id="guardarBtn" type="button">Guardar configuracion</button>
                <a class="button alt" href="/frigo5demayo/sistema/panel_central">Abrir panel central</a>
            </div>
            <div class="status" id="status"></div>
        </div>

        <div class="card vendors-card">
            <h2>Vendedores</h2>
            <p class="hint">Cada vendedor tiene código numérico (1,2,3,4...) y un color único para diferenciar carritos en caja/panel.</p>
            <div class="vendors-grid">
                <div class="field">
                    <label for="vendorCodigo">Código</label>
                    <input id="vendorCodigo" type="number" min="1" step="1" placeholder="1">
                </div>
                <div class="field">
                    <label for="vendorNombre">Nombre</label>
                    <input id="vendorNombre" type="text">
                </div>
                <div class="field">
                    <label for="vendorColor">Color</label>
                    <input id="vendorColor" type="color" value="#667EEA" style="padding:4px; height:46px;">
                </div>
                <div class="field">
                    <label for="vendorIcon">Ícono</label>
                    <select id="vendorIcon">
                        <option value="fas fa-user-circle">👤 Usuario</option>
                        <option value="fas fa-user-tie">🧑‍💼 Vendedor</option>
                        <option value="fas fa-id-badge">🪪 Credencial</option>
                        <option value="fas fa-store">🏪 Tienda</option>
                        <option value="fas fa-cash-register">💵 Caja</option>
                        <option value="fas fa-clipboard-list">📋 Lista</option>
                        <option value="fas fa-shopping-basket">🛒 Canasta</option>
                        <option value="fas fa-shopping-cart">🛍️ Carrito</option>
                        <option value="fas fa-box-open">📦 Mercadería</option>
                        <option value="fas fa-dolly">🧱 Carga</option>
                        <option value="fas fa-truck">🚚 Reparto</option>
                        <option value="fas fa-truck-loading">🚛 Distribución</option>
                        <option value="fas fa-motorcycle">🏍️ Moto</option>
                        <option value="fas fa-warehouse">🏬 Depósito</option>
                        <option value="fas fa-star">⭐ Estrella</option>
                        <option value="fas fa-crown">👑 Top</option>
                    </select>
                </div>
                <div class="field">
                    <label class="row"><input id="vendorActivo" type="checkbox" checked> Activo</label>
                </div>
                <div class="field">
                    <label for="vendorTipo">Tipo de venta</label>
                    <select id="vendorTipo">
                        <option value="ambos">Ambos</option>
                        <option value="minorista">Solo minorista</option>
                        <option value="mayorista">Solo mayorista</option>
                    </select>
                </div>
                <div class="field">
                    <button id="guardarVendedorBtn" type="button">Guardar vendedor</button>
                </div>
            </div>
            <input id="vendorId" type="hidden">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Color</th>
                        <th>Ícono</th>
                        <th>Tipo</th>
                        <th>Activo</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody id="vendorsTableBody"></tbody>
            </table>
        </div>
    </div>

    <script>
        function renderVendedores(vendedores) {
            const body = document.getElementById('vendorsTableBody');
            body.innerHTML = (vendedores || []).map(v => `
                <tr>
                    <td>${v.id_vendedor}</td>
                    <td>${v.codigo}</td>
                    <td>${v.nombre}</td>
                    <td><span class="color-dot" style="background:${v.color_hex || '#667EEA'}"></span>${v.color_hex || '#667EEA'}</td>
                    <td><i class="${v.icono || 'fas fa-user-circle'}"></i> ${v.icono || 'fas fa-user-circle'}</td>
                    <td>${v.tipo === 'mayorista' ? '<b>Mayorista</b>' : v.tipo === 'minorista' ? '<b>Minorista</b>' : 'Ambos'}</td>
                    <td>${parseInt(v.activo, 10) ? 'Sí' : 'No'}</td>
                    <td><button type="button" class="edit-vendor-btn" data-json="${encodeURIComponent(JSON.stringify(v))}">Editar</button></td>
                </tr>
            `).join('');

            body.querySelectorAll('.edit-vendor-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    editarFila(decodeURIComponent(btn.dataset.json));
                });
            });
        }

        function editarFila(serialized) {
            const v = JSON.parse(serialized.replace(/&apos;/g, "'"));
            document.getElementById('vendorId').value = v.id_vendedor || '';
            document.getElementById('vendorCodigo').value = v.codigo || '';
            document.getElementById('vendorNombre').value = v.nombre || '';
            document.getElementById('vendorColor').value = v.color_hex || '#667EEA';
            document.getElementById('vendorIcon').value = v.icono || 'fas fa-user-circle';
            document.getElementById('vendorTipo').value = v.tipo || 'ambos';
            document.getElementById('vendorActivo').checked = !!parseInt(v.activo, 10);
        }

        async function cargarVendedores() {
            const response = await fetch('api_servidor.php?action=vendedores&include_inactive=1');
            const data = await response.json();
            if (data.success) {
                renderVendedores(data.data || []);
            }
        }

        async function cargar() {
            const response = await fetch('api_servidor.php?action=configuracion');
            const data = await response.json();
            if (!data.success || !data.data) return;

            document.getElementById('nombre_negocio').value = data.data.nombre_negocio || '';
            document.getElementById('nombre_sistema').value = data.data.nombre_sistema || '';
            document.getElementById('caja_refresh_ms').value = data.data.caja_refresh_ms || 700;
            document.getElementById('panel_refresh_ms').value = data.data.panel_refresh_ms || 1500;
            document.getElementById('moneda').value = data.data.moneda || '$';
            document.getElementById('mostrar_pc_origen').checked = !!data.data.mostrar_pc_origen;
            await cargarVendedores();
        }

        async function guardar() {
            const payload = {
                nombre_negocio: document.getElementById('nombre_negocio').value,
                nombre_sistema: document.getElementById('nombre_sistema').value,
                caja_refresh_ms: document.getElementById('caja_refresh_ms').value,
                panel_refresh_ms: document.getElementById('panel_refresh_ms').value,
                moneda: document.getElementById('moneda').value,
                mostrar_pc_origen: document.getElementById('mostrar_pc_origen').checked
            };

            const response = await fetch('api_servidor.php?action=guardar_configuracion', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await response.json();
            const status = document.getElementById('status');
            status.textContent = data.success ? 'Configuracion guardada correctamente.' : `Error: ${data.error || 'No se pudo guardar'}`;
            status.style.color = data.success ? '#0f766e' : '#b91c1c';
            if (data.success) {
                cargar();
            }
        }

        async function guardarVendedor() {
            const payload = {
                id_vendedor: document.getElementById('vendorId').value,
                codigo: document.getElementById('vendorCodigo').value,
                nombre: document.getElementById('vendorNombre').value,
                color_hex: document.getElementById('vendorColor').value,
                icono: document.getElementById('vendorIcon').value,
                tipo: document.getElementById('vendorTipo').value,
                activo: document.getElementById('vendorActivo').checked
            };

            const response = await fetch('api_servidor.php?action=guardar_vendedor', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await response.json();
            const status = document.getElementById('status');
            status.textContent = data.success ? 'Vendedor guardado correctamente.' : `Error: ${data.error || 'No se pudo guardar vendedor'}`;
            status.style.color = data.success ? '#0f766e' : '#b91c1c';

            if (data.success) {
                document.getElementById('vendorId').value = '';
                document.getElementById('vendorCodigo').value = '';
                document.getElementById('vendorNombre').value = '';
                document.getElementById('vendorColor').value = '#667EEA';
                document.getElementById('vendorIcon').value = 'fas fa-user-circle';
                document.getElementById('vendorTipo').value = 'ambos';
                document.getElementById('vendorActivo').checked = true;
                renderVendedores(data.data || []);
            }
        }

        document.getElementById('guardarBtn').addEventListener('click', guardar);
        document.getElementById('guardarVendedorBtn').addEventListener('click', guardarVendedor);
        cargar();
    </script>
</body>
</html>