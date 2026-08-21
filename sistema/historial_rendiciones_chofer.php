<?php include('includes.php'); ?>
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-route"></i> Historial de reparto</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="rendicion_chofer">Rendición de chofer</a></li>
            <li class="breadcrumb-item active">Historial de reparto</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <div class="card card-outline card-info">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-filter"></i> Filtros</h3>
        </div>
        <div class="card-body">
          <div class="form-row align-items-end">
            <div class="form-group col-md-3">
              <label for="hr-desde">Desde</label>
              <input type="date" id="hr-desde" class="form-control" value="<?= htmlspecialchars(date('Y-m-d', strtotime('-30 days'))) ?>">
            </div>
            <div class="form-group col-md-3">
              <label for="hr-hasta">Hasta</label>
              <input type="date" id="hr-hasta" class="form-control" value="<?= htmlspecialchars(date('Y-m-d')) ?>">
            </div>
            <div class="form-group col-md-3">
              <label for="hr-chofer">Chofer (opcional)</label>
              <select id="hr-chofer" class="form-control">
                <option value="0">Todos</option>
              </select>
            </div>
            <div class="form-group col-md-3">
              <button type="button" id="hr-btn-buscar" class="btn btn-primary"><i class="fas fa-search"></i> Buscar</button>
              <a href="rendicion_chofer" class="btn btn-outline-secondary ml-1"><i class="fas fa-truck-loading"></i> Rendir</a>
            </div>
          </div>
          <p class="mb-0 text-muted small">Acá ves los <strong>cierres de chofer completos</strong>: cobros rendidos, efectivo a caja y devoluciones archivadas.</p>
        </div>
      </div>

      <div class="card">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-list"></i> Cierres de chofer</h3>
          <div class="card-tools">
            <span id="hr-contador" class="badge badge-secondary">0</span>
          </div>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-striped table-hover mb-0">
              <thead>
                <tr>
                  <th>Fecha cierre</th>
                  <th>Chofer</th>
                  <th>Vehículo</th>
                  <th>Cajero</th>
                  <th class="text-right">Cobros</th>
                  <th class="text-right">Dev.</th>
                  <th class="text-right">Efectivo caja</th>
                  <th class="text-right">Total</th>
                  <th></th>
                </tr>
              </thead>
              <tbody id="hr-tbody">
                <tr><td colspan="9" class="text-center text-muted py-4">Cargando...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card d-none" id="hr-detalle-card">
        <div class="card-header bg-light">
          <h3 class="card-title"><i class="fas fa-receipt"></i> Cierre completo <span id="hr-detalle-titulo"></span></h3>
          <div class="card-tools">
            <button type="button" class="btn btn-tool" id="hr-btn-imprimir" title="Imprimir"><i class="fas fa-print"></i></button>
            <button type="button" class="btn btn-tool" id="hr-btn-cerrar-detalle"><i class="fas fa-times"></i></button>
          </div>
        </div>
        <div class="card-body" id="hr-detalle-print">
          <div id="hr-detalle-resumen" class="mb-3"></div>

          <div class="row mb-3" id="hr-detalle-metricas"></div>

          <h5 class="mb-2"><i class="fas fa-money-check-alt"></i> Cobros incluidos</h5>
          <div class="table-responsive mb-4">
            <table class="table table-sm table-bordered">
              <thead class="thead-light">
                <tr>
                  <th>Venta / Cliente</th>
                  <th>Dirección</th>
                  <th>Forma</th>
                  <th class="text-right">Monto</th>
                  <th>Productos</th>
                  <th>Nota</th>
                </tr>
              </thead>
              <tbody id="hr-tbody-cobros">
                <tr><td colspan="6" class="text-muted text-center">—</td></tr>
              </tbody>
            </table>
          </div>

          <h5 class="mb-2"><i class="fas fa-undo"></i> Devoluciones / no entregados</h5>
          <div class="table-responsive">
            <table class="table table-sm table-bordered">
              <thead class="thead-light">
                <tr>
                  <th>Pedido / Cliente</th>
                  <th>Dirección</th>
                  <th>Motivo</th>
                  <th>Productos</th>
                  <th>Nota</th>
                </tr>
              </thead>
              <tbody id="hr-tbody-devs">
                <tr><td colspan="5" class="text-muted text-center">—</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>
<style>
  @media print {
    .main-sidebar, .main-header, .content-header, .card-outline, #hr-tbody, .breadcrumb,
    .card-tools, .btn, .navbar, .main-footer { display: none !important; }
    #hr-detalle-card { display: block !important; box-shadow: none !important; border: 0 !important; }
    .content-wrapper { margin: 0 !important; }
  }
  .hr-metric {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 14px;
  }
  .hr-metric .label { font-size: 12px; color: #64748b; margin-bottom: 4px; }
  .hr-metric .value { font-size: 20px; font-weight: 800; margin: 0; }
  .hr-prods { font-size: 12px; line-height: 1.35; }
  .hr-prods div + div { margin-top: 2px; }
</style>
<?php include('inc/footer.php'); ?>
<script>
const HR_API_BASE = '<?= $GLOBALS['pathJS'] ?>/api_servidor.php';

function hrFmt(num) {
  const n = parseFloat(num || 0) || 0;
  return n.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function hrFmtCant(num) {
  const n = parseFloat(num || 0) || 0;
  const s = n.toFixed(3);
  return s.replace(/\.?0+$/, '');
}

function hrEsc(str) {
  return String(str || '').replace(/[&<>\"]/g, function (s) {
    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[s] || s;
  });
}

function hrFmtFecha(val) {
  const s = String(val || '').trim();
  if (!s) return '—';
  const d = new Date(s.replace(' ', 'T'));
  if (isNaN(d.getTime())) return hrEsc(s);
  return d.toLocaleString('es-AR');
}

function hrFormaLabel(forma) {
  const f = String(forma || 'efectivo').toLowerCase();
  if (f === 'cuenta_corriente') return 'Cuenta corriente';
  return 'Efectivo';
}

async function hrApi(action, data) {
  let url = HR_API_BASE + '?action=' + encodeURIComponent(action);
  if (data) {
    Object.keys(data).forEach(function (key) {
      if (data[key] !== undefined && data[key] !== null && data[key] !== '') {
        url += '&' + encodeURIComponent(key) + '=' + encodeURIComponent(data[key]);
      }
    });
  }
  const res = await fetch(url, { method: 'GET', credentials: 'same-origin' });
  return await res.json();
}

async function hrCargarChoferes() {
  try {
    const json = await hrApi('reparto_catalogos', {});
    const choferes = (json && json.success && json.data && Array.isArray(json.data.choferes))
      ? json.data.choferes
      : ((json && json.success && json.data && Array.isArray(json.data.conductores)) ? json.data.conductores : []);
    const sel = document.getElementById('hr-chofer');
    choferes.forEach(function (it) {
      const id = parseInt(it.idUsuario || it.id_chofer || it.id || 0, 10) || 0;
      const nombre = String(it.nombre || it.nombre_chofer || 'Chofer').trim();
      if (id > 0) {
        const opt = document.createElement('option');
        opt.value = String(id);
        opt.textContent = nombre;
        sel.appendChild(opt);
      }
    });
  } catch (e) { /* opcional */ }
}

async function hrBuscar() {
  const tbody = document.getElementById('hr-tbody');
  tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Buscando...</td></tr>';
  document.getElementById('hr-detalle-card').classList.add('d-none');
  try {
    const json = await hrApi('reparto_rendiciones_historial', {
      fecha_desde: document.getElementById('hr-desde').value,
      fecha_hasta: document.getElementById('hr-hasta').value,
      id_chofer: document.getElementById('hr-chofer').value || 0,
      limit: 150
    });
    if (!json || !json.success) {
      throw new Error((json && json.error) || 'No se pudo cargar el historial');
    }
    const items = (json.data && Array.isArray(json.data.items)) ? json.data.items : [];
    document.getElementById('hr-contador').textContent = String(items.length);
    if (!items.length) {
      tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">No hay cierres de chofer en el período.</td></tr>';
      return;
    }
    tbody.innerHTML = items.map(function (it) {
      const idR = parseInt(it.id_rendicion || 0, 10) || 0;
      const idM = parseInt(it.id_movimiento_caja || 0, 10) || 0;
      const legacy = !!it.legacy || idR <= 0;
      const veh = [it.patente, it.descripcion_vehiculo].filter(Boolean).join(' · ') || '—';
      const btn = legacy
        ? '<button type="button" class="btn btn-xs btn-outline-secondary" data-mov="' + idM + '">Ver</button>'
        : '<button type="button" class="btn btn-xs btn-outline-primary" data-rend="' + idR + '">Ver cierre</button>';
      return '<tr>' +
        '<td>' + hrFmtFecha(it.created_at) + (legacy ? ' <span class="badge badge-secondary">legado</span>' : '') + '</td>' +
        '<td>' + hrEsc(it.nombre_chofer || 'Chofer') + '</td>' +
        '<td>' + hrEsc(veh) + '</td>' +
        '<td>' + hrEsc(it.nombre_cajero || 'Cajero') + '</td>' +
        '<td class="text-right">' + (parseInt(it.cantidad_cobros || 0, 10) || 0) + '</td>' +
        '<td class="text-right">' + (parseInt(it.cantidad_devoluciones || 0, 10) || 0) + '</td>' +
        '<td class="text-right">$' + hrFmt(it.monto_caja) + '</td>' +
        '<td class="text-right">$' + hrFmt(it.total_rendicion) + '</td>' +
        '<td class="text-nowrap">' + btn + '</td>' +
        '</tr>';
    }).join('');
  } catch (e) {
    tbody.innerHTML = '<tr><td colspan="9" class="text-center text-danger py-4">' + hrEsc(e.message || e) + '</td></tr>';
  }
}

function hrDetalleLinea(item) {
  const nro = parseInt(item.numero_venta_balmanz || 0, 10) || 0;
  const label = nro > 0 ? ('Venta N° ' + nro) : (String(item.venta_id_balmanz || '').trim() || ('#' + (item.idVentaConductor || '')));
  const cliente = String(item.cliente || item.nombre_cliente || '').trim();
  const tel = String(item.telefono_cliente || '').trim();
  return hrEsc(label)
    + (cliente ? '<br><strong>' + hrEsc(cliente) + '</strong>' : '')
    + (tel ? '<br><small class="text-muted">Tel: ' + hrEsc(tel) + '</small>' : '');
}

function hrDetalleProductos(detalle) {
  if (!Array.isArray(detalle) || !detalle.length) return '<span class="text-muted">—</span>';
  return '<div class="hr-prods">' + detalle.map(function (it) {
    const codigo = String(it.codigo_producto || '').trim();
    return '<div>'
      + hrEsc(hrFmtCant(it.cantidad || 0)) + ' × ' + hrEsc(it.nombre_producto || 'Producto')
      + (codigo ? ' <span class="text-muted">(' + hrEsc(codigo) + ')</span>' : '')
      + ' <span class="text-muted">$' + hrFmt(it.subtotal || 0) + '</span>'
      + '</div>';
  }).join('') + '</div>';
}

function hrMontoCobro(item) {
  const cobrado = parseFloat(item.monto_cobrado || 0) || 0;
  const cobrar = parseFloat(item.monto_cobrar || 0) || 0;
  const total = parseFloat(item.total || 0) || 0;
  if (String(item.forma_cobro || '').toLowerCase() === 'cuenta_corriente') {
    return total > 0 ? total : (cobrar > 0 ? cobrar : cobrado);
  }
  return cobrado > 0 ? cobrado : (cobrar > 0 ? cobrar : total);
}

async function hrVerDetalle(idRendicion, idMovimiento) {
  const card = document.getElementById('hr-detalle-card');
  card.classList.remove('d-none');
  document.getElementById('hr-detalle-titulo').textContent = idRendicion > 0 ? ('#' + idRendicion) : '(legado)';
  document.getElementById('hr-detalle-resumen').innerHTML = 'Cargando...';
  document.getElementById('hr-detalle-metricas').innerHTML = '';
  document.getElementById('hr-tbody-cobros').innerHTML = '<tr><td colspan="6" class="text-center text-muted">...</td></tr>';
  document.getElementById('hr-tbody-devs').innerHTML = '<tr><td colspan="5" class="text-center text-muted">...</td></tr>';
  try {
    const params = {};
    if (idRendicion > 0) params.id_rendicion = idRendicion;
    else params.id_movimiento = idMovimiento;
    const json = await hrApi('reparto_rendicion_historial_detalle', params);
    if (!json || !json.success) throw new Error((json && json.error) || 'Error al cargar detalle');
    const r = (json.data && json.data.rendicion) || {};
    const cobros = (json.data && json.data.cobros) || [];
    const devs = (json.data && json.data.devoluciones) || [];
    const veh = [r.patente, r.descripcion_vehiculo].filter(Boolean).join(' · ');

    document.getElementById('hr-detalle-resumen').innerHTML =
      '<div class="mb-1"><strong style="font-size:1.15rem">' + hrEsc(r.nombre_chofer || 'Chofer') + '</strong>'
      + (veh ? ' · ' + hrEsc(veh) : '') + '</div>'
      + '<div class="text-muted">Cajero: ' + hrEsc(r.nombre_cajero || '—')
      + ' · Cerrado: ' + hrFmtFecha(r.created_at)
      + (r.id_turno_caja ? (' · Turno #' + hrEsc(r.id_turno_caja)) : '')
      + '</div>'
      + (r.observacion ? '<div class="mt-2"><span class="badge badge-light border">Obs:</span> ' + hrEsc(r.observacion) + '</div>' : '')
      + (r.legacy ? '<div class="mt-2"><span class="badge badge-secondary">Registro legado (solo movimiento de caja)</span></div>' : '');

    document.getElementById('hr-detalle-metricas').innerHTML =
      '<div class="col-6 col-md-3 mb-2"><div class="hr-metric"><div class="label">Efectivo a caja</div><p class="value text-success">$' + hrFmt(r.monto_caja) + '</p></div></div>'
      + '<div class="col-6 col-md-3 mb-2"><div class="hr-metric"><div class="label">Total rendición</div><p class="value">$' + hrFmt(r.total_rendicion) + '</p></div></div>'
      + '<div class="col-6 col-md-3 mb-2"><div class="hr-metric"><div class="label">Cobros</div><p class="value">' + (parseInt(r.cantidad_cobros || cobros.length || 0, 10) || 0) + '</p></div></div>'
      + '<div class="col-6 col-md-3 mb-2"><div class="hr-metric"><div class="label">Devoluciones</div><p class="value">' + (parseInt(r.cantidad_devoluciones || devs.length || 0, 10) || 0) + '</p></div></div>'
      + ((parseFloat(r.total_ctacte || 0) || 0) > 0
        ? '<div class="col-6 col-md-3 mb-2"><div class="hr-metric"><div class="label">Cuenta corriente</div><p class="value">$' + hrFmt(r.total_ctacte) + '</p></div></div>'
        : '');

    if (!cobros.length) {
      document.getElementById('hr-tbody-cobros').innerHTML = '<tr><td colspan="6" class="text-center text-muted">' + (r.legacy ? 'Sin detalle de ítems en registros antiguos' : 'Sin cobros') + '</td></tr>';
    } else {
      document.getElementById('hr-tbody-cobros').innerHTML = cobros.map(function (it) {
        return '<tr>'
          + '<td>' + hrDetalleLinea(it) + '</td>'
          + '<td>' + hrEsc(it.direccion_entrega || '—') + '</td>'
          + '<td>' + hrEsc(hrFormaLabel(it.forma_cobro)) + '</td>'
          + '<td class="text-right font-weight-bold">$' + hrFmt(hrMontoCobro(it)) + '</td>'
          + '<td>' + hrDetalleProductos(it.detalle) + '</td>'
          + '<td>' + hrEsc(it.nota || '—') + '</td>'
          + '</tr>';
      }).join('');
    }

    if (!devs.length) {
      document.getElementById('hr-tbody-devs').innerHTML = '<tr><td colspan="5" class="text-center text-muted">' + (r.legacy ? 'Sin detalle' : 'Sin devoluciones') + '</td></tr>';
    } else {
      document.getElementById('hr-tbody-devs').innerHTML = devs.map(function (it) {
        return '<tr>'
          + '<td>' + hrDetalleLinea(it) + '</td>'
          + '<td>' + hrEsc(it.direccion_entrega || '—') + '</td>'
          + '<td>' + hrEsc(it.motivo_no_entrega || '—') + '</td>'
          + '<td>' + hrDetalleProductos(it.detalle) + '</td>'
          + '<td>' + hrEsc(it.nota || '—') + '</td>'
          + '</tr>';
      }).join('');
    }
    card.scrollIntoView({ behavior: 'smooth', block: 'start' });
  } catch (e) {
    document.getElementById('hr-detalle-resumen').innerHTML = '<span class="text-danger">' + hrEsc(e.message || e) + '</span>';
  }
}

document.getElementById('hr-btn-buscar').addEventListener('click', hrBuscar);
document.getElementById('hr-btn-cerrar-detalle').addEventListener('click', function () {
  document.getElementById('hr-detalle-card').classList.add('d-none');
});
document.getElementById('hr-btn-imprimir').addEventListener('click', function () {
  window.print();
});
document.getElementById('hr-tbody').addEventListener('click', function (ev) {
  const btn = ev.target.closest('button[data-rend], button[data-mov]');
  if (!btn) return;
  const idR = parseInt(btn.getAttribute('data-rend') || 0, 10) || 0;
  const idM = parseInt(btn.getAttribute('data-mov') || 0, 10) || 0;
  hrVerDetalle(idR, idM);
});

hrCargarChoferes().then(hrBuscar);
</script>
