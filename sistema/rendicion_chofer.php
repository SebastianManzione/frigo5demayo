<?php include('includes.php'); ?>
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-truck-loading"></i> Recibir rendicion de chofer</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="cajero">Cajero</a></li>
            <li class="breadcrumb-item active">Rendicion de chofer</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <div class="row mb-3">
        <div class="col-lg-4">
          <div class="card card-outline card-primary h-100">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-user-check"></i> Chofer / vehiculo</h3>
            </div>
            <div class="card-body">
              <div class="form-group mb-3">
                <label for="rp-select-rendicion">Seleccion</label>
                <select id="rp-select-rendicion" class="form-control"></select>
                <small class="form-text text-muted">Se listan choferes con ventas pendientes de rendicion, pedidos abiertos o devoluciones registradas.</small>
              </div>
              <div id="rp-resumen-chofer" class="border rounded p-3 bg-light text-sm text-muted">Cargando...</div>
              <div class="mt-3">
                <button type="button" id="rp-btn-refrescar" class="btn btn-outline-secondary btn-sm"><i class="fas fa-sync-alt"></i> Actualizar</button>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-8">
          <div class="row">
            <div class="col-sm-6 col-xl mb-3">
              <div class="small-box bg-info mb-0">
                <div class="inner">
                  <h3 id="rp-total-rendir">$0</h3>
                  <p>Total rendicion</p>
                  <small id="rp-cant-rendicion">0 ventas</small>
                </div>
                <div class="icon"><i class="fas fa-cash-register"></i></div>
              </div>
            </div>
            <div class="col-sm-6 col-xl mb-3">
              <div class="small-box bg-warning mb-0">
                <div class="inner">
                  <h3 id="rp-total-caja">$0</h3>
                  <p>Efectivo a caja</p>
                  <small id="rp-cant-efectivo">0 ventas</small>
                </div>
                <div class="icon"><i class="fas fa-money-bill-wave"></i></div>
              </div>
            </div>
            <div class="col-sm-6 col-xl mb-3">
              <div class="small-box bg-primary mb-0">
                <div class="inner">
                  <h3 id="rp-total-ctacte">$0</h3>
                  <p>Cuenta corriente</p>
                  <small id="rp-cant-ctacte">0 ventas</small>
                </div>
                <div class="icon"><i class="fas fa-file-invoice-dollar"></i></div>
              </div>
            </div>
            <div class="col-sm-6 col-xl mb-3">
              <div class="small-box bg-danger mb-0">
                <div class="inner">
                  <h3 id="rp-cant-pedidos">0</h3>
                  <p>Pedidos faltantes</p>
                </div>
                <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
              </div>
            </div>
            <div class="col-sm-6 col-xl mb-3">
              <div class="small-box bg-secondary mb-0">
                <div class="inner">
                  <h3 id="rp-total-devoluciones">$0</h3>
                  <p>Devoluciones</p>
                  <small id="rp-cant-devoluciones">0 ventas</small>
                </div>
                <div class="icon"><i class="fas fa-undo-alt"></i></div>
              </div>
            </div>
          </div>
          <div class="card card-outline card-success">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-box-open"></i> Cerrar rendicion del chofer</h3>
            </div>
            <div class="card-body">
              <div class="form-group mb-2">
                <label for="rp-observacion">Observacion</label>
                <textarea id="rp-observacion" class="form-control" rows="3" placeholder="Opcional: contado por caja, diferencias, observaciones del cierre..."></textarea>
              </div>
              <button type="button" id="rp-btn-rendir" class="btn btn-success"><i class="fas fa-check-circle"></i> Cerrar rendicion</button>
              <span id="rp-turno-estado" class="ml-2 text-muted small"></span>
            </div>
          </div>
        </div>
      </div>

      <div class="card card-outline card-success">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-money-check-alt"></i> Ventas incluidas en la rendicion</h3>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
              <thead class="thead-light">
                <tr>
                  <th>Fecha</th>
                  <th>Venta</th>
                  <th>Cliente</th>
                  <th>Direccion</th>
                  <th>Nota</th>
                  <th class="text-right">Total</th>
                  <th>Registrado</th>
                </tr>
              </thead>
              <tbody id="rp-tbody-cobros">
                <tr><td colspan="7" class="text-center text-muted py-3">Sin datos</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card card-outline card-warning">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-route"></i> Pedidos faltantes / pendientes</h3>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
              <thead class="thead-light">
                <tr>
                  <th>Fecha</th>
                  <th>Venta</th>
                  <th>Cliente</th>
                  <th>Estado</th>
                  <th>Direccion</th>
                  <th>Detalle</th>
                  <th class="text-right">A cobrar</th>
                  <th style="width:220px;">Devolucion</th>
                </tr>
              </thead>
              <tbody id="rp-tbody-pedidos">
                <tr><td colspan="8" class="text-center text-muted py-3">Sin datos</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card card-outline card-secondary">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-undo"></i> Devoluciones / no entregados</h3>
        </div>
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
              <thead class="thead-light">
                <tr>
                  <th>Fecha</th>
                  <th>Venta</th>
                  <th>Cliente</th>
                  <th>Motivo</th>
                  <th>Detalle</th>
                  <th>Nota</th>
                </tr>
              </thead>
              <tbody id="rp-tbody-devoluciones">
                <tr><td colspan="6" class="text-center text-muted py-3">Sin datos</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>
<?php include('inc/footer.php'); ?>
<script>
const RP_API_BASE = '<?= $GLOBALS['pathJS'] ?>/api_servidor.php';
const RP_CAJERO = {
  id: <?= (int)($_SESSION['login']['idUsuario'] ?? 0) ?>,
  nombre: <?= json_encode((string)($_SESSION['login']['nombre'] ?? 'Cajero')) ?>
};
let rpTurnoActual = null;
let rpPanel = [];
let rpActual = null;

function rpFmt(num) {
  const n = parseFloat(num || 0) || 0;
  return n.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function rpEsc(str) {
  return String(str || '').replace(/[&<>\"]/g, function (s) {
    return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[s] || s;
  });
}

async function rpApi(action, data, method) {
  const httpMethod = (method || 'GET').toUpperCase();
  let url = RP_API_BASE + '?action=' + encodeURIComponent(action);
  const options = { method: httpMethod, credentials: 'same-origin', headers: {} };
  if (httpMethod === 'GET' && data) {
    Object.keys(data).forEach(function (key) {
      if (data[key] !== undefined && data[key] !== null && data[key] !== '') {
        url += '&' + encodeURIComponent(key) + '=' + encodeURIComponent(data[key]);
      }
    });
  } else if (data) {
    options.headers['Content-Type'] = 'application/json';
    options.body = JSON.stringify(data);
  }
  const res = await fetch(url, options);
  const json = await res.json();
  return json;
}

function rpVentaLabel(item) {
  const nro = parseInt(item.numero_venta_balmanz || 0, 10) || 0;
  if (nro > 0) return 'Venta N° ' + nro;
  const ventaId = String(item.venta_id_balmanz || '').trim();
  return ventaId !== '' ? ventaId : '#' + (parseInt(item.idVentaConductor || 0, 10) || 0);
}

function rpDetalleHtml(detalle) {
  if (!Array.isArray(detalle) || !detalle.length) return '<span class="text-muted">—</span>';
  return detalle.map(function (it) {
    const codigo = String(it.codigo_producto || '').trim();
    const nombre = String(it.nombre_producto || 'Producto').trim();
    const cantidad = rpFmt(it.cantidad || 0);
    return '<div><strong>' + rpEsc(cantidad) + '</strong> × ' + rpEsc(nombre) + (codigo ? ' <span class="text-muted">(' + rpEsc(codigo) + ')</span>' : '') + '</div>';
  }).join('');
}

function rpEstadoPedido(item) {
  const entregado = String(item.entregado_at || '').trim() !== '';
  const cobrado = String(item.cobrado_at || '').trim() !== '';
  if (!entregado) return '<span class="badge badge-danger">Falta entrega</span>';
  if (String(item.forma_cobro || 'efectivo') === 'efectivo' && !cobrado && parseFloat(item.monto_cobrar || 0) > 0) {
    return '<span class="badge badge-warning">Falta cobro</span>';
  }
  return '<span class="badge badge-secondary">En revision</span>';
}

function rpRenderPanelResumen(item) {
  const box = document.getElementById('rp-resumen-chofer');
  if (!item) {
    box.innerHTML = '<span class="text-muted">Sin chofer seleccionado</span>';
    return;
  }
  const vehiculo = String(item.patente || '').trim() || String(item.descripcion || '').trim() || ('Vehiculo #' + (parseInt(item.id_vehiculo || 0, 10) || 0));
  box.innerHTML = '<div><strong>' + rpEsc(item.nombre_chofer || 'Chofer') + '</strong></div>'
    + '<div class="text-muted">' + rpEsc(vehiculo) + '</div>'
    + '<hr class="my-2">'
    + '<div>Total rendicion: <strong>$' + rpEsc(rpFmt(item.total_rendicion || 0)) + '</strong> · ' + rpEsc(item.cantidad_cobros || 0) + ' ventas</div>'
    + '<div>Efectivo a caja: <strong>$' + rpEsc(rpFmt(item.total_pendiente || 0)) + '</strong> · ' + rpEsc(item.cantidad_efectivo || 0) + ' ventas</div>'
    + '<div>Cuenta corriente: <strong>$' + rpEsc(rpFmt(item.total_ctacte || 0)) + '</strong> · ' + rpEsc(item.cantidad_ctacte || 0) + ' ventas</div>'
    + '<div>Pedidos faltantes: <strong>' + rpEsc(item.pedidos_abiertos || 0) + '</strong></div>'
    + '<div>Devoluciones: <strong>' + rpEsc(item.devoluciones || 0) + '</strong> · $' + rpEsc(rpFmt(item.total_devoluciones || 0)) + '</div>';
}

function rpRenderSummary(data) {
  const resumen = data && data.resumen ? data.resumen : {};
  document.getElementById('rp-total-rendir').textContent = '$' + rpFmt(resumen.total_rendicion || 0);
  document.getElementById('rp-total-caja').textContent = '$' + rpFmt(resumen.total_pendiente || 0);
  document.getElementById('rp-total-ctacte').textContent = '$' + rpFmt(resumen.total_ctacte || 0);
  document.getElementById('rp-cant-rendicion').textContent = String(parseInt(resumen.cantidad_cobros || 0, 10) || 0) + ' ventas';
  document.getElementById('rp-cant-efectivo').textContent = String(parseInt(resumen.cantidad_efectivo || 0, 10) || 0) + ' ventas';
  document.getElementById('rp-cant-ctacte').textContent = String(parseInt(resumen.cantidad_ctacte || 0, 10) || 0) + ' ventas';
  document.getElementById('rp-cant-pedidos').textContent = String(parseInt(resumen.pedidos_abiertos || 0, 10) || 0);
  document.getElementById('rp-total-devoluciones').textContent = '$' + rpFmt(resumen.total_devoluciones || 0);
  document.getElementById('rp-cant-devoluciones').textContent = String(parseInt(resumen.devoluciones || 0, 10) || 0) + ' ventas';
}

function rpRenderCobros(items) {
  const tbody = document.getElementById('rp-tbody-cobros');
  if (!Array.isArray(items) || !items.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-3">No hay ventas pendientes de rendicion.</td></tr>';
    return;
  }
  tbody.innerHTML = items.map(function (item) {
    const totalRendicion = parseFloat(item.total_rendicion || item.total || item.monto_rendir || item.monto_cobrar || 0) || 0;
    const fechaCobro = String(item.cobrado_at || item.entregado_at || '').trim();
    const nota = String(item.nota || '').trim();
    const metodo = String(item.forma_cobro || 'efectivo') === 'cuenta_corriente' ? 'Cuenta corriente' : 'Efectivo';
    const notaRendicion = (nota ? nota + ' | ' : '') + metodo;
    return '<tr>'
      + '<td>' + rpEsc(item.fecha || '') + '</td>'
      + '<td>' + rpEsc(rpVentaLabel(item)) + '</td>'
      + '<td>' + rpEsc(item.cliente || 'Cliente') + '</td>'
      + '<td>' + rpEsc(item.direccion_entrega || '—') + '</td>'
      + '<td>' + rpEsc(notaRendicion) + '</td>'
      + '<td class="text-right font-weight-bold">$' + rpEsc(rpFmt(totalRendicion)) + '</td>'
      + '<td>' + rpEsc(fechaCobro || '—') + '</td>'
      + '</tr>';
  }).join('');
}

function rpRenderPedidos(items) {
  const tbody = document.getElementById('rp-tbody-pedidos');
  if (!Array.isArray(items) || !items.length) {
    tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-3">No hay pedidos abiertos para este chofer.</td></tr>';
    return;
  }
  tbody.innerHTML = items.map(function (item) {
    const puedeEntregar = String(item.entregado_at || '').trim() === '';
    const esEfectivo = String(item.forma_cobro || 'efectivo') === 'efectivo'
      && parseFloat(item.monto_cobrar || 0) > 0;
    const puedeCobrar = !puedeEntregar && esEfectivo
      && parseFloat(item.monto_cobrar || 0) > 0
      && String(item.cobrado_at || '').trim() === '';
    const textoEntregar = esEfectivo ? 'Entregar y cobrar' : 'Marcar entregado';
    const iconoEntregar = esEfectivo ? 'fas fa-cash-register' : 'fas fa-truck';
    return '<tr>'
      + '<td>' + rpEsc(item.fecha || '') + '</td>'
      + '<td>' + rpEsc(rpVentaLabel(item)) + '</td>'
      + '<td>' + rpEsc(item.cliente || 'Cliente') + '</td>'
      + '<td>' + rpEstadoPedido(item) + '</td>'
      + '<td>' + rpEsc(item.direccion_entrega || '—') + '</td>'
      + '<td>' + rpDetalleHtml(item.detalle) + '</td>'
      + '<td class="text-right">$' + rpEsc(rpFmt(item.monto_cobrar || 0)) + '</td>'
      + '<td>'
      + (puedeEntregar
        ? '<button type="button" class="btn btn-info btn-sm btn-block mb-1" onclick="rpMarcarEntregado(' + parseInt(item.idVentaConductor || 0, 10) + ', ' + rpEsc(JSON.stringify(rpVentaLabel(item))) + ', ' + (esEfectivo ? 'true' : 'false') + ')"><i class="' + iconoEntregar + '"></i> ' + textoEntregar + '</button>'
        : '')
      + (puedeCobrar
        ? '<button type="button" class="btn btn-success btn-sm btn-block mb-1" onclick="rpMarcarCobro(' + parseInt(item.idVentaConductor || 0, 10) + ', ' + rpEsc(JSON.stringify(rpVentaLabel(item))) + ')"><i class="fas fa-hand-holding-usd"></i> Cobrar ahora</button>'
        : '')
      + '<textarea class="form-control form-control-sm mb-1 rp-motivo-dev" data-id="' + rpEsc(item.idVentaConductor) + '" rows="2" placeholder="Motivo: cliente ausente, rechazo, direccion cerrada..."></textarea>'
      + '<button type="button" class="btn btn-outline-danger btn-sm btn-block" onclick="rpMarcarDevolucion(' + parseInt(item.idVentaConductor || 0, 10) + ')"><i class="fas fa-undo"></i> Marcar devolucion</button>'
      + '</td>'
      + '</tr>';
  }).join('');
}

async function rpMarcarEntregado(idVentaConductor, ventaLabel, cobraEfectivo) {
  if (!rpActual) return;
  const textoAccion = cobraEfectivo ? 'como entregado y cobrado' : 'como entregado';
  const conf = await Swal.fire({
    icon: 'question',
    title: cobraEfectivo ? 'Entregar y cobrar' : 'Marcar entregado',
    text: 'Se marcara el pedido ' + (ventaLabel || 'seleccionado') + ' ' + textoAccion + '.',
    showCancelButton: true,
    confirmButtonText: cobraEfectivo ? 'Entregar y cobrar' : 'Marcar entregado',
    cancelButtonText: 'Cancelar'
  });
  if (!conf.isConfirmed) return;

  const res = await rpApi('reparto_marcar_entregado', {
    id_venta_conductor: idVentaConductor,
    id_chofer: rpActual.id_chofer,
    id_vehiculo: rpActual.id_vehiculo
  }, 'POST');
  if (!res.success) {
    Swal.fire('Error', res.error || 'No se pudo marcar la entrega', 'error');
    return;
  }
  await Swal.fire({ icon: 'success', title: cobraEfectivo ? 'Entrega y cobro registrados' : 'Entrega registrada', timer: 1400, showConfirmButton: false });
  await rpCargarPanel();
}

async function rpMarcarCobro(idVentaConductor, ventaLabel) {
  if (!rpActual) return;
  const conf = await Swal.fire({
    icon: 'question',
    title: 'Registrar cobro',
    text: 'Se marcara el pedido ' + (ventaLabel || 'seleccionado') + ' como cobrado. Si no estaba entregado, tambien se cerrara la entrega.',
    showCancelButton: true,
    confirmButtonText: 'Registrar cobro',
    cancelButtonText: 'Cancelar'
  });
  if (!conf.isConfirmed) return;

  const res = await rpApi('reparto_marcar_cobro', {
    id_venta_conductor: idVentaConductor,
    id_chofer: rpActual.id_chofer,
    id_vehiculo: rpActual.id_vehiculo
  }, 'POST');
  if (!res.success) {
    Swal.fire('Error', res.error || 'No se pudo registrar el cobro', 'error');
    return;
  }
  await Swal.fire({ icon: 'success', title: 'Cobro registrado', timer: 1400, showConfirmButton: false });
  await rpCargarPanel();
}

function rpRenderDevoluciones(items) {
  const tbody = document.getElementById('rp-tbody-devoluciones');
  if (!Array.isArray(items) || !items.length) {
    tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">No hay devoluciones registradas.</td></tr>';
    return;
  }
  tbody.innerHTML = items.map(function (item) {
    return '<tr>'
      + '<td>' + rpEsc(item.devuelto_at || item.fecha || '') + '</td>'
      + '<td>' + rpEsc(rpVentaLabel(item)) + '</td>'
      + '<td>' + rpEsc(item.cliente || 'Cliente') + '</td>'
      + '<td>' + rpEsc(item.motivo_no_entrega || '—') + '</td>'
      + '<td>' + rpDetalleHtml(item.detalle) + '</td>'
      + '<td>' + rpEsc(item.nota || '—') + '</td>'
      + '</tr>';
  }).join('');
}

async function rpCargarTurno() {
  const estado = document.getElementById('rp-turno-estado');
  const res = await rpApi('estado_turno', { id_cajero: RP_CAJERO.id });
  rpTurnoActual = res && res.success ? res.data : null;
  if (rpTurnoActual) {
    estado.textContent = 'Turno abierto: ' + (rpTurnoActual.nombre_cajero || RP_CAJERO.nombre);
  } else {
    estado.textContent = 'No hay turno abierto';
  }
}

async function rpCargarPanel() {
  const select = document.getElementById('rp-select-rendicion');
  select.innerHTML = '<option value="">Cargando...</option>';
  const res = await rpApi('reparto_rendicion_panel');
  if (!res.success || !res.data) {
    select.innerHTML = '<option value="">Error al cargar</option>';
    rpRenderPanelResumen(null);
    return;
  }
  rpPanel = Array.isArray(res.data.items) ? res.data.items : [];
  if (!rpPanel.length) {
    select.innerHTML = '<option value="">Sin rendiciones activas</option>';
    rpRenderPanelResumen(null);
    rpRenderSummary({ resumen: {} });
    rpRenderCobros([]);
    rpRenderPedidos([]);
    rpRenderDevoluciones([]);
    return;
  }
  select.innerHTML = rpPanel.map(function (item, index) {
    const vehiculo = String(item.patente || '').trim() || String(item.descripcion || '').trim() || ('Vehiculo #' + item.id_vehiculo);
    const label = (item.nombre_chofer || 'Chofer') + ' · ' + vehiculo + ' · total $' + rpFmt(item.total_rendicion || 0) + ' · caja $' + rpFmt(item.total_pendiente || 0) + ' · pendientes ' + (item.pedidos_abiertos || 0);
    return '<option value="' + index + '">' + rpEsc(label) + '</option>';
  }).join('');
  rpRenderPanelResumen(rpPanel[0]);
  await rpCargarDetalle(0);
}

async function rpCargarDetalle(index) {
  const item = rpPanel[index] || null;
  rpActual = item;
  rpRenderPanelResumen(item);
  if (!item) {
    rpRenderSummary({ resumen: {} });
    rpRenderCobros([]);
    rpRenderPedidos([]);
    rpRenderDevoluciones([]);
    return;
  }
  const res = await rpApi('reparto_rendicion_detalle', { id_chofer: item.id_chofer, id_vehiculo: item.id_vehiculo });
  if (!res.success || !res.data) {
    Swal.fire('Error', res.error || 'No se pudo cargar el detalle', 'error');
    return;
  }
  rpActual = Object.assign({}, item, {
    total_rendicion: res.data && res.data.resumen ? res.data.resumen.total_rendicion : 0,
    total_pendiente: res.data && res.data.resumen ? res.data.resumen.total_pendiente : 0,
    cantidad_cobros: res.data && res.data.resumen ? res.data.resumen.cantidad_cobros : 0,
    cantidad_efectivo: res.data && res.data.resumen ? res.data.resumen.cantidad_efectivo : 0,
    total_ctacte: res.data && res.data.resumen ? res.data.resumen.total_ctacte : 0,
    cantidad_ctacte: res.data && res.data.resumen ? res.data.resumen.cantidad_ctacte : 0,
    pedidos_abiertos: res.data && res.data.resumen ? res.data.resumen.pedidos_abiertos : 0,
    devoluciones: res.data && res.data.resumen ? res.data.resumen.devoluciones : 0,
    total_devoluciones: res.data && res.data.resumen ? res.data.resumen.total_devoluciones : 0
  });
  rpRenderPanelResumen(rpActual);
  rpRenderSummary(res.data);
  rpRenderCobros(res.data.cobros_pendientes || []);
  rpRenderPedidos(res.data.pedidos_abiertos || []);
  rpRenderDevoluciones(res.data.devoluciones || []);
}

async function rpMarcarDevolucion(idVentaConductor) {
  if (!rpActual) return;
  const textarea = document.querySelector('.rp-motivo-dev[data-id="' + idVentaConductor + '"]');
  const motivo = String(textarea && textarea.value ? textarea.value : '').trim();
  if (!motivo) {
    Swal.fire('Falta motivo', 'Escribi por que no se pudo entregar el pedido.', 'warning');
    return;
  }
  const conf = await Swal.fire({
    icon: 'warning',
    title: 'Marcar devolucion',
    text: 'Este pedido dejara de figurar como pendiente de entrega y pasara a devoluciones.',
    showCancelButton: true,
    confirmButtonText: 'Marcar devolucion',
    cancelButtonText: 'Cancelar'
  });
  if (!conf.isConfirmed) return;
  const res = await rpApi('reparto_marcar_devolucion', {
    id_venta_conductor: idVentaConductor,
    id_chofer: rpActual.id_chofer,
    id_vehiculo: rpActual.id_vehiculo,
    motivo: motivo
  }, 'POST');
  if (!res.success) {
    Swal.fire('Error', res.error || 'No se pudo marcar la devolucion', 'error');
    return;
  }
  await Swal.fire({ icon: 'success', title: 'Devolucion registrada', timer: 1400, showConfirmButton: false });
  await rpCargarPanel();
}

async function rpIngresarCobros() {
  if (!rpActual) {
    Swal.fire('Sin seleccion', 'Selecciona un chofer para rendir.', 'warning');
    return;
  }
  if (!rpTurnoActual) {
    Swal.fire('Sin turno abierto', 'Abri un turno en cajero antes de recibir una rendicion.', 'warning');
    return;
  }
  const observacion = String((document.getElementById('rp-observacion') || {}).value || '').trim();
  const res = await rpApi('rendir_reparto_caja', {
    id_turno_caja: rpTurnoActual.id_turno_caja,
    id_cajero: RP_CAJERO.id,
    id_chofer: rpActual.id_chofer,
    id_vehiculo: rpActual.id_vehiculo,
    observacion: observacion
  }, 'POST');
  if (!res.success) {
    Swal.fire('Error', res.error || 'No se pudo ingresar la rendicion', 'error');
    return;
  }
  const data = res.data || {};
  Swal.fire('Rendicion ingresada', 'Se cerro una rendicion total de $' + rpFmt(data.total_rendicion || 0) + ' para ' + (data.chofer && data.chofer.nombre ? data.chofer.nombre : 'el chofer') + ', con $' + rpFmt(data.monto_caja || 0) + ' ingresados en caja.', 'success');
  document.getElementById('rp-observacion').value = '';
  await rpCargarTurno();
  await rpCargarPanel();
}

(async function initRendicionChofer() {
  const select = document.getElementById('rp-select-rendicion');
  document.getElementById('rp-btn-refrescar').addEventListener('click', function () {
    rpCargarTurno().then(rpCargarPanel);
  });
  document.getElementById('rp-btn-rendir').addEventListener('click', rpIngresarCobros);
  select.addEventListener('change', function () {
    const idx = parseInt(select.value || 0, 10) || 0;
    rpCargarDetalle(idx);
  });
  await rpCargarTurno();
  await rpCargarPanel();
})();
</script>
