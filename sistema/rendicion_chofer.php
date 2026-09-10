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
                <small class="form-text text-muted">El chofer marca “no pude entregar” en el celular; acá el cajero confirma la devolución (cuenta corriente y stock) o la reabre.</small>
              </div>
              <div id="rp-resumen-chofer" class="border rounded p-3 bg-light text-sm text-muted">Cargando...</div>
              <div class="mt-3">
                <button type="button" id="rp-btn-refrescar" class="btn btn-outline-secondary btn-sm"><i class="fas fa-sync-alt"></i> Actualizar</button>
                <a href="historial_rendiciones_chofer" class="btn btn-outline-info btn-sm ml-2"><i class="fas fa-history"></i> Historial de reparto</a>
                <a href="cajero" class="btn btn-outline-primary btn-sm ml-2"><i class="fas fa-cash-register"></i> Ir a caja</a>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-8">
          <div class="row">
            <div class="col-sm-6 col-xl mb-3" id="rp-box-total-rendir-wrap">
              <div class="small-box bg-info mb-0">
                <div class="inner">
                  <h3 id="rp-total-rendir">$0</h3>
                  <p id="rp-label-total-rendir">Total rendicion</p>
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
            <div class="col-sm-6 col-xl mb-3">
              <div class="small-box bg-dark mb-0">
                <div class="inner">
                  <h3 id="rp-total-devoluciones-cerradas">$0</h3>
                  <p>Dev. cerradas</p>
                  <small id="rp-cant-devoluciones-cerradas">0 ventas</small>
                </div>
                <div class="icon"><i class="fas fa-history"></i></div>
              </div>
            </div>
            <div class="col-sm-6 col-xl mb-3">
              <div class="small-box bg-purple mb-0">
                <div class="inner">
                  <h3 id="rp-cant-recordatorios">0</h3>
                  <p>Recordatorios</p>
                  <small id="rp-total-recordatorios">$0 en deuda</small>
                </div>
                <div class="icon"><i class="fas fa-bell"></i></div>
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

      <div id="rp-alerta-devoluciones" class="alert alert-warning d-none" role="alert" style="display:none;"></div>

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
                  <th style="width:300px;">Acciones</th>
                </tr>
              </thead>
              <tbody id="rp-tbody-pedidos">
                <tr><td colspan="8" class="text-center text-muted py-3">Sin datos</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      <div class="card card-outline card-purple" id="rp-card-recordatorios">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-bell"></i> Recordatorios de cobro y compromisos del chofer</h3>
          <div class="card-tools">
            <span class="badge badge-purple" id="rp-badge-recordatorios-header">0 clientes</span>
          </div>
        </div>
        <div class="card-body p-0">
          <div class="px-3 pt-3 text-muted small">Clientes con deudas pendientes asignadas a este vehículo y compromisos de pago o fechas de aviso registradas por el chofer.</div>
          <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
              <thead class="thead-light">
                <tr>
                  <th>Cliente</th>
                  <th>Contacto</th>
                  <th>Dirección</th>
                  <th class="text-right">Deuda Cta. Cte.</th>
                  <th>Cuándo avisar</th>
                  <th>Compromiso / Nota chofer</th>
                  <th style="width:240px;" class="text-center">Acciones</th>
                </tr>
              </thead>
              <tbody id="rp-tbody-recordatorios">
                <tr><td colspan="7" class="text-center text-muted py-3">Sin recordatorios cargados para este chofer.</td></tr>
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
          <div class="px-3 pt-3 text-muted small">Quedan acá hasta <strong>cerrar la rendición</strong>; ahí pasan al historial con su motivo.</div>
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
                  <th style="width:150px;">Acción</th>
                </tr>
              </thead>
              <tbody id="rp-tbody-devoluciones">
                <tr><td colspan="7" class="text-center text-muted py-3">Sin datos</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card card-outline card-dark">
        <div class="card-header">
          <h3 class="card-title"><i class="fas fa-history"></i> Historial de devoluciones</h3>
        </div>
        <div class="card-body p-0">
          <div class="px-3 pt-3 text-muted small">Quedan acá hasta <strong>cerrar la rendición</strong>; ahí pasan al historial general y esta lista se limpia.</div>
          <div class="table-responsive">
            <table class="table table-sm table-hover mb-0">
              <thead class="thead-light">
                <tr>
                  <th>Cerrada</th>
                  <th>Venta</th>
                  <th>Cliente</th>
                  <th>Motivo</th>
                  <th>Detalle</th>
                  <th>Nota</th>
                </tr>
              </thead>
              <tbody id="rp-tbody-devoluciones-cerradas">
                <tr><td colspan="6" class="text-center text-muted py-3">Sin devoluciones confirmadas en esta rendición abierta.</td></tr>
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
  const soloCuentaCorriente = (parseFloat(item.total_rendicion || 0) || 0) <= 0
    && (parseInt(item.cantidad_efectivo || 0, 10) || 0) <= 0
    && (parseFloat(item.total_ctacte || 0) || 0) > 0;
  const vehiculo = String(item.patente || '').trim() || String(item.descripcion || '').trim() || ('Vehiculo #' + (parseInt(item.id_vehiculo || 0, 10) || 0));
  box.innerHTML = '<div><strong>' + rpEsc(item.nombre_chofer || 'Chofer') + '</strong></div>'
    + '<div class="text-muted">' + rpEsc(vehiculo) + '</div>'
    + '<hr class="my-2">'
    + (soloCuentaCorriente ? '' : ('<div>Total rendicion: <strong>$' + rpEsc(rpFmt(item.total_rendicion || 0)) + '</strong> · ' + rpEsc(item.cantidad_cobros || 0) + ' ventas</div>'))
    + '<div>Efectivo a caja: <strong>$' + rpEsc(rpFmt(item.total_pendiente || 0)) + '</strong> · ' + rpEsc(item.cantidad_efectivo || 0) + ' ventas</div>'
    + '<div>Cuenta corriente: <strong>$' + rpEsc(rpFmt(item.total_ctacte || 0)) + '</strong> · ' + rpEsc(item.cantidad_ctacte || 0) + ' ventas</div>'
    + '<div>Pedidos faltantes: <strong>' + rpEsc(item.pedidos_abiertos || 0) + '</strong></div>'
    + '<div>Devoluciones: <strong>' + rpEsc(item.devoluciones || 0) + '</strong> · $' + rpEsc(rpFmt(item.total_devoluciones || 0)) + '</div>'
    + '<div>Dev. cerradas: <strong>' + rpEsc(item.devoluciones_cerradas || 0) + '</strong></div>'
    + (item.recordatorios ? ('<div>Recordatorios chofer: <strong>' + rpEsc(item.recordatorios) + '</strong></div>') : '');
}

function rpRenderSummary(data) {
  const resumen = data && data.resumen ? data.resumen : {};
  const soloCuentaCorriente = (parseFloat(resumen.total_rendicion || 0) || 0) <= 0
    && (parseInt(resumen.cantidad_efectivo || 0, 10) || 0) <= 0
    && (parseFloat(resumen.total_ctacte || 0) || 0) > 0;
  const boxTotalRendir = document.getElementById('rp-box-total-rendir-wrap');
  const labelTotalRendir = document.getElementById('rp-label-total-rendir');
  if (boxTotalRendir) {
    boxTotalRendir.style.display = soloCuentaCorriente ? 'none' : '';
  }
  if (labelTotalRendir) {
    labelTotalRendir.textContent = 'Total rendicion';
  }
  document.getElementById('rp-total-rendir').textContent = '$' + rpFmt(resumen.total_rendicion || 0);
  document.getElementById('rp-total-caja').textContent = '$' + rpFmt(resumen.total_pendiente || 0);
  document.getElementById('rp-total-ctacte').textContent = '$' + rpFmt(resumen.total_ctacte || 0);
  document.getElementById('rp-cant-rendicion').textContent = String(parseInt(resumen.cantidad_cobros || 0, 10) || 0) + ' ventas';
  document.getElementById('rp-cant-efectivo').textContent = String(parseInt(resumen.cantidad_efectivo || 0, 10) || 0) + ' ventas';
  document.getElementById('rp-cant-ctacte').textContent = String(parseInt(resumen.cantidad_ctacte || 0, 10) || 0) + ' ventas';
  document.getElementById('rp-cant-pedidos').textContent = String(parseInt(resumen.pedidos_abiertos || 0, 10) || 0);
  document.getElementById('rp-total-devoluciones').textContent = '$' + rpFmt(resumen.total_devoluciones || 0);
  document.getElementById('rp-cant-devoluciones').textContent = String(parseInt(resumen.devoluciones || 0, 10) || 0) + ' ventas';
  document.getElementById('rp-total-devoluciones-cerradas').textContent = '$' + rpFmt(resumen.total_devoluciones_cerradas || 0);
  document.getElementById('rp-cant-devoluciones-cerradas').textContent = String(parseInt(resumen.devoluciones_cerradas || 0, 10) || 0) + ' ventas';
  const elCantRec = document.getElementById('rp-cant-recordatorios');
  if (elCantRec) elCantRec.textContent = String(parseInt(resumen.cant_recordatorios || 0, 10) || 0);
  const elTotRec = document.getElementById('rp-total-recordatorios');
  if (elTotRec) elTotRec.textContent = '$' + rpFmt(resumen.total_deuda_recordatorios || 0) + ' en deuda';
}

function rpRenderCobros(items) {
  const tbody = document.getElementById('rp-tbody-cobros');
  if (!Array.isArray(items) || !items.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-3">No hay ventas pendientes de rendicion.</td></tr>';
    return;
  }
  tbody.innerHTML = items.map(function (item) {
    const esCobroCta = String(item.origen || '') === 'cobro_ctacte_chofer';
    const esCc = !esCobroCta && String(item.forma_cobro || 'efectivo') === 'cuenta_corriente';
    const totalVenta = parseFloat(item.total || 0) || 0;
    const efectivoRendir = parseFloat(item.monto_rendir || 0) || 0;
    const fechaCobro = String(item.cobrado_at || item.entregado_at || '').trim();
    const nota = String(item.nota || '').trim();
    let metodo = 'Efectivo';
    if (esCobroCta) {
      metodo = 'Cobro saldo cta.cte. (efectivo a caja)';
    } else if (esCc) {
      metodo = efectivoRendir > 0
        ? 'Cuenta corriente + cobro saldo'
        : 'Cuenta corriente (sin efectivo)';
    }
    const notaRendicion = (nota ? nota + ' | ' : '') + metodo;
    let notaHtml = rpEsc(notaRendicion);
    if (nota.indexOf('quedó debiendo') !== -1 || nota.indexOf('No pagó') !== -1 || nota.indexOf('Cta. Cte. habilitada') !== -1) {
      notaHtml = '<span class="badge badge-warning text-wrap text-left font-weight-normal mr-1 mb-1" style="font-size:11px;line-height:1.3;display:inline-block;"><i class="fas fa-bell text-danger"></i> ' + rpEsc(nota) + '</span><br><small class="text-muted">' + rpEsc(metodo) + '</small>';
    }
    let montoTxt;
    if (esCobroCta) {
      montoTxt = '$' + rpEsc(rpFmt(efectivoRendir));
    } else if (esCc && efectivoRendir > 0) {
      montoTxt = '$' + rpEsc(rpFmt(efectivoRendir))
        + ' <span class="text-muted" style="font-weight:600;font-size:12px;">efectivo saldo · venta $'
        + rpEsc(rpFmt(totalVenta)) + '</span>';
    } else if (esCc) {
      montoTxt = '$0 <span class="text-muted" style="font-weight:600;font-size:12px;">(venta $'
        + rpEsc(rpFmt(totalVenta)) + ')</span>';
    } else {
      montoTxt = '$' + rpEsc(rpFmt(efectivoRendir));
    }
    const labelVenta = esCobroCta
      ? ('Saldo · ' + rpVentaLabel(item))
      : rpVentaLabel(item);
    return '<tr' + (esCobroCta ? ' style="background:#f8fafc;"' : '') + '>'
      + '<td>' + rpEsc(item.fecha || '') + '</td>'
      + '<td>' + rpEsc(labelVenta) + '</td>'
      + '<td>' + rpEsc(item.cliente || 'Cliente') + '</td>'
      + '<td>' + rpEsc(item.direccion_entrega || '—') + '</td>'
      + '<td>' + notaHtml + '</td>'
      + '<td class="text-right font-weight-bold">' + montoTxt + '</td>'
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
      + '<button type="button" class="btn btn-outline-secondary btn-sm btn-block mb-1" onclick="rpDevolverACaja(' + parseInt(item.idVentaConductor || 0, 10) + ', ' + rpEsc(JSON.stringify(rpVentaLabel(item))) + ')"><i class="fas fa-store"></i> Regresar a caja</button>'
      + '<button type="button" class="btn btn-danger btn-sm btn-block mb-1" onclick="rpCancelarPedido(' + parseInt(item.idVentaConductor || 0, 10) + ', ' + rpEsc(JSON.stringify(rpVentaLabel(item))) + ')"><i class="fas fa-ban"></i> Cancelar pedido</button>'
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

function rpRenderAlertaDevoluciones(items) {
  const box = document.getElementById('rp-alerta-devoluciones');
  if (!box) return;
  if (!Array.isArray(items) || !items.length) {
    box.classList.add('d-none');
    box.style.display = 'none';
    box.innerHTML = '';
    return;
  }
  const lista = items.map(function (item) {
    const cliente = String(item.cliente || 'Cliente').trim() || 'Cliente';
    const motivo = String(item.motivo_no_entrega || '').trim();
    const venta = rpVentaLabel(item);
    return '<li class="mb-1"><strong>' + rpEsc(cliente) + '</strong> · ' + rpEsc(venta)
      + (motivo ? (': <em>' + rpEsc(motivo) + '</em>') : ' <span class="text-muted">(sin motivo)</span>')
      + '</li>';
  }).join('');
  box.classList.remove('d-none');
  box.style.display = '';
  box.innerHTML = '<h5 class="alert-heading mb-2"><i class="fas fa-undo"></i> Devoluciones / no entregados (' + items.length + ')</h5>'
    + '<p class="mb-2">El chofer marcó estos pedidos como no entregados. Confirmá cada uno para devolver stock y cuenta corriente, o se completa al cerrar la rendición:</p>'
    + '<ul class="mb-0 pl-3">' + lista + '</ul>';
}

function rpRenderDevoluciones(items) {
  const tbody = document.getElementById('rp-tbody-devoluciones');
  rpRenderAlertaDevoluciones(items);
  if (!Array.isArray(items) || !items.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-3">No hay devoluciones registradas.</td></tr>';
    return;
  }
  tbody.innerHTML = items.map(function (item) {
    const motivo = String(item.motivo_no_entrega || '').trim();
    const motivoHtml = motivo
      ? '<span class="badge badge-warning text-wrap text-left" style="white-space:normal;font-size:12px;font-weight:600;">' + rpEsc(motivo) + '</span>'
      : '<span class="text-muted">Sin motivo</span>';
    return '<tr class="table-warning">'
      + '<td>' + rpEsc(item.devuelto_at || item.fecha || '') + '</td>'
      + '<td>' + rpEsc(rpVentaLabel(item)) + '</td>'
      + '<td>' + rpEsc(item.cliente || 'Cliente') + '</td>'
      + '<td>' + motivoHtml + '</td>'
      + '<td>' + rpDetalleHtml(item.detalle) + '</td>'
      + '<td>' + rpEsc(item.nota || '—') + '</td>'
      + '<td>'
      + '<button type="button" class="btn btn-success btn-sm btn-block mb-1" onclick="rpCerrarDevolucion(' + parseInt(item.idVentaConductor || 0, 10) + ', ' + rpEsc(JSON.stringify(rpVentaLabel(item))) + ')"><i class="fas fa-check"></i> Confirmar devolución</button>'
      + '<button type="button" class="btn btn-info btn-sm btn-block mb-1" onclick="rpReintentarEntrega(' + parseInt(item.idVentaConductor || 0, 10) + ', ' + rpEsc(JSON.stringify(rpVentaLabel(item))) + ')"><i class="fas fa-redo"></i> Reintentar</button>'
      + '<button type="button" class="btn btn-outline-secondary btn-sm btn-block mb-1" onclick="rpDevolverACaja(' + parseInt(item.idVentaConductor || 0, 10) + ', ' + rpEsc(JSON.stringify(rpVentaLabel(item))) + ')"><i class="fas fa-store"></i> Regresar a caja</button>'
      + '<button type="button" class="btn btn-danger btn-sm btn-block" onclick="rpCancelarPedido(' + parseInt(item.idVentaConductor || 0, 10) + ', ' + rpEsc(JSON.stringify(rpVentaLabel(item))) + ')"><i class="fas fa-ban"></i> Cancelar pedido</button>'
      + '</td>'
      + '</tr>';
  }).join('');
}

function rpRenderDevolucionesCerradas(items) {
  const tbody = document.getElementById('rp-tbody-devoluciones-cerradas');
  if (!tbody) return;
  if (!Array.isArray(items) || !items.length) {
    tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">Sin devoluciones confirmadas en esta rendición abierta.</td></tr>';
    return;
  }
  tbody.innerHTML = items.map(function (item) {
    return '<tr>'
      + '<td>' + rpEsc(item.cerrado_at || item.devuelto_at || item.fecha || '') + '</td>'
      + '<td>' + rpEsc(rpVentaLabel(item)) + '</td>'
      + '<td>' + rpEsc(item.cliente || 'Cliente') + '</td>'
      + '<td>' + rpEsc(item.motivo_no_entrega || '—') + '</td>'
      + '<td>' + rpDetalleHtml(item.detalle) + '</td>'
      + '<td>' + rpEsc(item.nota || '—') + '</td>'
      + '</tr>';
  }).join('');
}

function rpRenderRecordatorios(items) {
  const tbody = document.getElementById('rp-tbody-recordatorios');
  const badgeHeader = document.getElementById('rp-badge-recordatorios-header');
  if (!tbody) return;
  const list = Array.isArray(items) ? items : [];
  if (badgeHeader) {
    badgeHeader.textContent = list.length + (list.length === 1 ? ' cliente' : ' clientes');
  }
  if (!list.length) {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-3"><i class="fas fa-check-circle text-success mr-1"></i> No hay clientes con deuda ni recordatorios para este chofer.</td></tr>';
    return;
  }
  tbody.innerHTML = list.map(function (item) {
    const idCli = parseInt(item.id_cliente || 0, 10) || 0;
    const nombre = String(item.nombre || 'Cliente').trim();
    const tel = String(item.telefono || '').trim();
    const dir = String(item.direccion || '').trim();
    const saldo = parseFloat(item.saldo || 0) || 0;
    const fechaAviso = String(item.fecha_aviso || '').trim();
    const nota = String(item.nota || '').trim();
    const estadoAviso = String(item.estado_aviso || 'hoy') === 'futuro' ? 'futuro' : 'hoy';
    const diasAviso = parseInt(item.dias_para_aviso || 0, 10) || 0;
    const urlWa = String(item.url_wa || '').trim();

    let avisoBadgeHtml = '';
    if (fechaAviso) {
      if (estadoAviso === 'futuro') {
        const parts = fechaAviso.split('-');
        const fStr = (parts.length === 3) ? (parts[2] + '/' + parts[1]) : fechaAviso;
        avisoBadgeHtml = '<span class="badge badge-info text-wrap" style="font-size:12px;padding:5px 8px;"><i class="fas fa-calendar-alt"></i> Avisar el ' + rpEsc(fStr) + ' (en ' + diasAviso + (diasAviso === 1 ? ' día' : ' días') + ')</span>';
      } else {
        avisoBadgeHtml = '<span class="badge badge-danger text-wrap" style="font-size:12px;padding:5px 8px;"><i class="fas fa-bell"></i> Avisar HOY</span>';
      }
    } else {
      avisoBadgeHtml = '<span class="badge badge-secondary text-wrap" style="font-size:12px;padding:5px 8px;"><i class="fas fa-clock"></i> Sin fecha programada</span>';
    }

    let contactoHtml = '<span class="text-muted">—</span>';
    if (tel) {
      contactoHtml = '<a href="tel:' + rpEsc(tel.replace(/\s+/g, '')) + '" class="text-dark font-weight-bold"><i class="fas fa-phone text-muted mr-1"></i>' + rpEsc(tel) + '</a>';
    }

    let accionesHtml = '<div class="btn-group btn-group-sm w-100" role="group">';
    if (urlWa) {
      accionesHtml += '<a href="' + rpEsc(urlWa) + '" target="_blank" class="btn btn-success" title="Enviar WhatsApp con recordatorio"><i class="fab fa-whatsapp"></i> WA</a>';
    }
    accionesHtml += '<button type="button" class="btn btn-info" onclick="rpEditarRecordatorio(' + idCli + ', ' + rpEsc(JSON.stringify(nombre)) + ', ' + rpEsc(JSON.stringify(fechaAviso)) + ', ' + rpEsc(JSON.stringify(nota)) + ')" title="Programar cuándo avisar o editar nota"><i class="fas fa-calendar-alt"></i> Avisar</button>';
    accionesHtml += '<a href="ctaCte?idCliente=' + idCli + '" target="_blank" class="btn btn-outline-primary" title="Ver cuenta corriente"><i class="fas fa-file-invoice-dollar"></i> Cta</a>';
    accionesHtml += '</div>';

    return '<tr' + (estadoAviso === 'hoy' && saldo > 0 ? ' class="table-warning"' : '') + '>'
      + '<td><strong>' + rpEsc(nombre) + '</strong></td>'
      + '<td>' + contactoHtml + '</td>'
      + '<td>' + rpEsc(dir || '—') + '</td>'
      + '<td class="text-right font-weight-bold text-danger">$' + rpEsc(rpFmt(saldo)) + '</td>'
      + '<td>' + avisoBadgeHtml + '</td>'
      + '<td>' + (nota ? ('<span class="text-dark"><i class="fas fa-comment-dots text-primary mr-1"></i>' + rpEsc(nota) + '</span>') : '<span class="text-muted font-italic">(Sin nota)</span>') + '</td>'
      + '<td class="text-center">' + accionesHtml + '</td>'
      + '</tr>';
  }).join('');
}

async function rpEditarRecordatorio(idCliente, nombre, fechaAvisoActual, notaActual) {
  if (!rpActual) return;
  const hoy = new Date().toISOString().split('T')[0];
  const valFecha = fechaAvisoActual || hoy;
  const valNota = notaActual || '';

  const swalResult = await Swal.fire({
    title: 'Aviso de deuda · ' + (nombre || 'Cliente'),
    html:
      '<div class="text-left">' +
      '<label class="small font-weight-bold text-muted mb-1">Fecha para avisar o cobrar:</label>' +
      '<input type="date" id="swal-rec-fecha" class="swal2-input mt-0 mb-2" style="width:100%;box-sizing:border-box;" value="' + rpEsc(valFecha) + '">' +
      '<div class="d-flex mb-3" style="gap:6px;flex-wrap:wrap;">' +
        '<button type="button" class="btn btn-xs btn-outline-primary" onclick="document.getElementById(\'swal-rec-fecha\').value=\'' + hoy + '\'"><i class="fas fa-bell"></i> Hoy</button>' +
        '<button type="button" class="btn btn-xs btn-outline-secondary" onclick="(function(){var d=new Date();d.setDate(d.getDate()+1);document.getElementById(\'swal-rec-fecha\').value=d.toISOString().split(\'T\')[0];})()">Mañana</button>' +
        '<button type="button" class="btn btn-xs btn-outline-secondary" onclick="(function(){var d=new Date();d.setDate(d.getDate()+3);document.getElementById(\'swal-rec-fecha\').value=d.toISOString().split(\'T\')[0];})()">En 3 días</button>' +
        '<button type="button" class="btn btn-xs btn-outline-secondary" onclick="(function(){var d=new Date();d.setDate(d.getDate()+7);document.getElementById(\'swal-rec-fecha\').value=d.toISOString().split(\'T\')[0];})()">En 1 semana</button>' +
      '</div>' +
      '<label class="small font-weight-bold text-muted mb-1">Compromiso / Nota del chofer o caja:</label>' +
      '<input type="text" id="swal-rec-nota" class="swal2-input mt-0" style="width:100%;box-sizing:border-box;" placeholder="Ej: pasa a pagar mañana a la tarde" value="' + rpEsc(valNota) + '">' +
      '</div>',
    focusConfirm: false,
    showCancelButton: true,
    confirmButtonText: '<i class="fas fa-save"></i> Guardar aviso',
    cancelButtonText: 'Cancelar',
    showDenyButton: !!fechaAvisoActual,
    denyButtonText: '<i class="fas fa-trash"></i> Quitar aviso',
    denyButtonColor: '#dc3545',
    preConfirm: function () {
      const f = document.getElementById('swal-rec-fecha').value;
      const n = document.getElementById('swal-rec-nota').value;
      if (!f) {
        Swal.showValidationMessage('Ingresá una fecha válida');
        return false;
      }
      return { fecha: f, nota: n };
    }
  });

  if (swalResult.isConfirmed && swalResult.value) {
    const res = await rpApi('reparto_guardar_recordatorio', {
      id_cliente: idCliente,
      id_vehiculo: rpActual.id_vehiculo,
      fecha_aviso: swalResult.value.fecha,
      nota: swalResult.value.nota
    }, 'POST');
    if (!res.success) {
      Swal.fire('Error', res.error || 'No se pudo guardar el recordatorio', 'error');
      return;
    }
    await Swal.fire({ icon: 'success', title: 'Recordatorio actualizado', timer: 1200, showConfirmButton: false });
    const select = document.getElementById('rp-select-rendicion');
    await rpCargarDetalle(select ? parseInt(select.value || 0, 10) : 0);
  } else if (swalResult.isDenied) {
    const resDel = await rpApi('reparto_eliminar_recordatorio', {
      id_cliente: idCliente,
      id_vehiculo: rpActual.id_vehiculo
    }, 'POST');
    if (!resDel.success) {
      Swal.fire('Error', resDel.error || 'No se pudo quitar el recordatorio', 'error');
      return;
    }
    await Swal.fire({ icon: 'success', title: 'Aviso quitado', timer: 1200, showConfirmButton: false });
    const select = document.getElementById('rp-select-rendicion');
    await rpCargarDetalle(select ? parseInt(select.value || 0, 10) : 0);
  }
}

async function rpCerrarDevolucion(idVentaConductor, ventaLabel) {
  if (!rpActual) return;
  const conf = await Swal.fire({
    icon: 'question',
    title: 'Confirmar devolución',
    text: 'Se devolverá stock y se descontará cuenta corriente (si corresponde) de ' + ventaLabel + '.',
    showCancelButton: true,
    confirmButtonText: 'Confirmar devolución',
    cancelButtonText: 'Cancelar'
  });
  if (!conf.isConfirmed) return;

  const res = await rpApi('reparto_cerrar_devolucion', {
    id_venta_conductor: idVentaConductor,
    id_chofer: rpActual.id_chofer,
    id_vehiculo: rpActual.id_vehiculo
  }, 'POST');
  if (!res.success) {
    Swal.fire('Error', res.error || 'No se pudo confirmar la devolución', 'error');
    return;
  }
  const data = res.data || {};
  const ctaTxt = (parseFloat(data.monto_ctacte_revertido || 0) || 0) > 0
    ? ('Se descontó $' + rpFmt(data.monto_ctacte_revertido) + ' de la cuenta corriente.')
    : 'Sin cargo de cuenta corriente para revertir.';
  const stockItems = Array.isArray(data.stock_restaurado) ? data.stock_restaurado : [];
  const stockTxt = stockItems.length
    ? (stockItems.length + ' producto' + (stockItems.length === 1 ? '' : 's') + ' devuelto' + (stockItems.length === 1 ? '' : 's') + ' a stock')
    : 'Sin ítems de stock pendientes de devolver';
  await Swal.fire({
    icon: 'success',
    title: 'Devolución confirmada',
    html: ctaTxt + '<br>' + stockTxt
  });
  await rpCargarPanel();
}

async function rpReintentarEntrega(idVentaConductor, ventaLabel) {
  if (!rpActual) return;
  const conf = await Swal.fire({
    icon: 'question',
    title: 'Reintentar entrega',
    text: 'La devolución ' + ventaLabel + ' volverá a pedidos pendientes para intentar entregarla otra vez.',
    showCancelButton: true,
    confirmButtonText: 'Reabrir entrega',
    cancelButtonText: 'Cancelar'
  });
  if (!conf.isConfirmed) return;

  const res = await rpApi('reparto_reintentar_entrega', {
    id_venta_conductor: idVentaConductor,
    id_chofer: rpActual.id_chofer,
    id_vehiculo: rpActual.id_vehiculo
  }, 'POST');
  if (!res.success) {
    Swal.fire('Error', res.error || 'No se pudo reabrir la entrega', 'error');
    return;
  }
  await Swal.fire({ icon: 'success', title: 'Entrega reabierta', timer: 1400, showConfirmButton: false });
  await rpCargarPanel();
}

async function rpDevolverACaja(idVentaConductor, ventaLabel) {
  if (!rpActual) return;
  const motivoPrompt = await Swal.fire({
    icon: 'question',
    title: 'Regresar pedido a caja',
    input: 'textarea',
    inputLabel: 'Motivo para caja',
    inputPlaceholder: 'Ej.: corregir items, cobrar en mostrador, cambiar cliente... ',
    inputValue: 'Revisar venta en caja',
    showCancelButton: true,
    confirmButtonText: 'Regresar a caja',
    cancelButtonText: 'Cancelar',
    inputValidator: function (value) {
      return String(value || '').trim() === '' ? 'Indicá un motivo para caja.' : null;
    }
  });
  if (!motivoPrompt.isConfirmed) return;

  const res = await rpApi('reparto_devolver_a_caja', {
    id_venta_conductor: idVentaConductor,
    id_chofer: rpActual.id_chofer,
    id_vehiculo: rpActual.id_vehiculo,
    motivo: String(motivoPrompt.value || '').trim()
  }, 'POST');
  if (!res.success) {
    Swal.fire('Error', res.error || 'No se pudo devolver el pedido a caja', 'error');
    return;
  }
  const seguirACaja = await Swal.fire({
    icon: 'success',
    title: 'Pedido regresado a caja',
    text: 'La venta volverá a pendientes para poder cobrarla o editarla desde caja.',
    showCancelButton: true,
    confirmButtonText: 'Ir a caja ahora',
    cancelButtonText: 'Seguir en rendición'
  });
  if (seguirACaja.isConfirmed) {
    window.location.href = 'cajero.php';
    return;
  }
  await rpCargarPanel();
}

async function rpCancelarPedido(idVentaConductor, ventaLabel) {
  if (!rpActual) return;
  const motivoPrompt = await Swal.fire({
    icon: 'warning',
    title: 'Cancelar pedido',
    html: 'Se cancelará <strong>' + rpEsc(ventaLabel || 'el pedido') + '</strong>.<br>'
      + 'Se revertirá el cargo de cuenta corriente (si había) y se devolverá el stock al depósito.',
    input: 'textarea',
    inputLabel: 'Motivo de cancelación',
    inputPlaceholder: 'Ej.: cliente canceló, no se pudo entregar, error de carga...',
    showCancelButton: true,
    confirmButtonText: 'Cancelar pedido',
    confirmButtonColor: '#dc3545',
    cancelButtonText: 'Volver',
    inputValidator: function (value) {
      return String(value || '').trim() === '' ? 'Indicá un motivo de cancelación.' : null;
    }
  });
  if (!motivoPrompt.isConfirmed) return;

  const res = await rpApi('reparto_cancelar_pedido', {
    id_venta_conductor: idVentaConductor,
    id_chofer: rpActual.id_chofer,
    id_vehiculo: rpActual.id_vehiculo,
    motivo: String(motivoPrompt.value || '').trim()
  }, 'POST');
  if (!res.success) {
    Swal.fire('Error', res.error || 'No se pudo cancelar el pedido', 'error');
    return;
  }
  const data = res.data || {};
  const stockItems = Array.isArray(data.stock_restaurado) ? data.stock_restaurado : [];
  const stockTxt = stockItems.length
    ? (stockItems.length + ' producto' + (stockItems.length === 1 ? '' : 's') + ' devuelto' + (stockItems.length === 1 ? '' : 's') + ' a stock')
    : 'Sin ítems de stock para devolver';
  const ctaTxt = (parseFloat(data.monto_ctacte_revertido || 0) || 0) > 0
    ? ('Se descontó $' + rpFmt(data.monto_ctacte_revertido) + ' de la cuenta corriente.')
    : 'No había cargo de cuenta corriente para revertir.';
  await Swal.fire({
    icon: 'success',
    title: 'Pedido cancelado',
    html: ctaTxt + '<br>' + stockTxt
  });
  await rpCargarPanel();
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
    rpRenderDevolucionesCerradas([]);
    rpRenderRecordatorios([]);
    return;
  }
  select.innerHTML = rpPanel.map(function (item, index) {
    const vehiculo = String(item.patente || '').trim() || String(item.descripcion || '').trim() || ('Vehiculo #' + item.id_vehiculo);
    const nDev = parseInt(item.devoluciones || 0, 10) || 0;
    const nRec = parseInt(item.recordatorios || 0, 10) || 0;
    const label = (item.nombre_chofer || 'Chofer') + ' · ' + vehiculo
      + ' · total $' + rpFmt(item.total_rendicion || 0)
      + ' · caja $' + rpFmt(item.total_pendiente || 0)
      + ' · pendientes ' + (item.pedidos_abiertos || 0)
      + (nDev > 0 ? (' · ' + nDev + ' devolucion' + (nDev === 1 ? '' : 'es')) : '')
      + (nRec > 0 ? (' · ' + nRec + ' recordatorio' + (nRec === 1 ? '' : 's')) : '');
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
    rpRenderDevolucionesCerradas([]);
    rpRenderRecordatorios([]);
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
    total_devoluciones: res.data && res.data.resumen ? res.data.resumen.total_devoluciones : 0,
    devoluciones_cerradas: res.data && res.data.resumen ? res.data.resumen.devoluciones_cerradas : 0,
    total_devoluciones_cerradas: res.data && res.data.resumen ? res.data.resumen.total_devoluciones_cerradas : 0,
    cant_recordatorios: res.data && res.data.resumen ? res.data.resumen.cant_recordatorios : 0,
    total_deuda_recordatorios: res.data && res.data.resumen ? res.data.resumen.total_deuda_recordatorios : 0
  });
  rpRenderPanelResumen(rpActual);
  rpRenderSummary(res.data);
  rpRenderCobros(res.data.cobros_pendientes || []);
  rpRenderPedidos(res.data.pedidos_abiertos || []);
  rpRenderDevoluciones(res.data.devoluciones || []);
  rpRenderDevolucionesCerradas(res.data.devoluciones_cerradas || []);
  rpRenderRecordatorios(res.data.recordatorios_chofer || []);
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
  const motivoOk = String((res.data && res.data.motivo_no_entrega) || motivo || '').trim();
  const ctaTxt = (parseFloat((res.data && res.data.monto_ctacte_revertido) || 0) || 0) > 0
    ? ('Se descontó $' + rpFmt(res.data.monto_ctacte_revertido) + ' de la cuenta corriente.')
    : 'No había cargo de cuenta corriente para revertir.';
  const stockItems = Array.isArray(res.data && res.data.stock_restaurado) ? res.data.stock_restaurado : [];
  const stockTxt = stockItems.length
    ? (stockItems.length + ' producto' + (stockItems.length === 1 ? '' : 's') + ' devuelto' + (stockItems.length === 1 ? '' : 's') + ' a stock')
    : 'Sin ítems de stock para devolver';
  await Swal.fire({
    icon: 'success',
    title: 'Devolucion registrada',
    html: (motivoOk
      ? ('Motivo: <strong>' + rpEsc(motivoOk) + '</strong><br>')
      : '')
      + ctaTxt + '<br>' + stockTxt + '<br>El pedido pasó a la sección de devoluciones.'
  });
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
  const nDev = parseInt(data.cantidad_devoluciones || 0, 10) || 0;
  const extraDev = nDev > 0
    ? (' Se archivaron ' + nDev + ' devolucion' + (nDev === 1 ? '' : 'es') + ' y se limpió el historial del panel.')
    : '';
  Swal.fire(
    'Rendicion ingresada',
    'Se cerro una rendicion total de $' + rpFmt(data.total_rendicion || 0)
      + ' para ' + (data.chofer && data.chofer.nombre ? data.chofer.nombre : 'el chofer')
      + ', con $' + rpFmt(data.monto_caja || 0) + ' ingresados en caja.'
      + extraDev,
    'success'
  );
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
