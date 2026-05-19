<?php include('includes.php'); ?>

<style>
.carritos-wrap {
  padding: 12px;
}
.carritos-filtros {
  display: grid;
  grid-template-columns: repeat(6, minmax(140px, 1fr));
  gap: 8px;
  margin-bottom: 10px;
}
.carritos-filtros .form-group {
  margin-bottom: 0;
}
.carritos-filtros label {
  font-size: 12px;
  margin-bottom: 4px;
}
.stock-mini {
  font-size: 12px;
  color: #6c757d;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  max-width: 380px;
}
.badge-estado {
  font-size: 11px;
  font-weight: 700;
  padding: 4px 8px;
  border-radius: 999px;
  text-transform: uppercase;
}
.badge-estado.pagado { background: #d1fae5; color: #065f46; }
.badge-estado.parcial { background: #fef3c7; color: #92400e; }
.badge-estado.pendiente { background: #fee2e2; color: #991b1b; }
.ranking-cobro {
  display: grid;
  grid-template-columns: 1.2fr 1fr;
  gap: 8px;
  margin-bottom: 10px;
}
.ranking-card {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 10px;
  background: #f8fafc;
}
.ranking-title {
  font-size: 12px;
  text-transform: uppercase;
  color: #6b7280;
  font-weight: 700;
  margin-bottom: 4px;
}
.ranking-main {
  font-size: 20px;
  font-weight: 800;
  color: #0f172a;
}
.ranking-sub {
  font-size: 12px;
  color: #6b7280;
  margin-top: 2px;
}
.ranking-list {
  margin: 6px 0 0;
  padding-left: 18px;
  font-size: 13px;
}
#carritosTabla tbody td {
  vertical-align: middle;
}
@media (max-width: 1200px) {
  .carritos-filtros {
    grid-template-columns: repeat(2, minmax(140px, 1fr));
  }
  .ranking-cobro {
    grid-template-columns: 1fr;
  }
}
</style>

<div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1><i class="fas fa-clipboard-list mr-2"></i>Todos los carritos cerrados</h1>
        </div>
      </div>
    </div>
  </section>

  <section class="content">
    <div class="container-fluid carritos-wrap">
      <div class="card card-outline card-primary">
        <div class="card-header">
          <h3 class="card-title">Historial completo de cierres</h3>
        </div>
        <div class="card-body">
          <div class="carritos-filtros">
            <div class="form-group">
              <label>Desde</label>
              <input type="date" id="fDesde" class="form-control" />
            </div>
            <div class="form-group">
              <label>Hasta</label>
              <input type="date" id="fHasta" class="form-control" />
            </div>
            <div class="form-group">
              <label>Cód. vendedor</label>
              <input type="text" id="fVendedor" class="form-control" placeholder="Ej: 3" />
            </div>
            <div class="form-group">
              <label>Cobrador</label>
              <select id="fCobrador" class="form-control">
                <option value="">Todos</option>
              </select>
            </div>
            <div class="form-group">
              <label>Límite</label>
              <select id="fLimit" class="form-control">
                <option value="50">50</option>
                <option value="100" selected>100</option>
                <option value="200">200</option>
                <option value="500">500</option>
              </select>
            </div>
            <div class="form-group d-flex align-items-end">
              <button class="btn btn-primary btn-block" onclick="cargarHistorial(true)">
                <i class="fas fa-search mr-1"></i> Buscar
              </button>
            </div>
          </div>

          <div class="ranking-cobro">
            <div class="ranking-card">
              <div class="ranking-title">Mejor cobrador (filtro actual)</div>
              <div class="ranking-main" id="mejorCobradorNombre">Sin datos</div>
              <div class="ranking-sub" id="mejorCobradorMeta">Esperando datos…</div>
            </div>
            <div class="ranking-card">
              <div class="ranking-title">Top cobradores</div>
              <ol class="ranking-list" id="rankingCobradoresList">
                <li class="text-muted">Sin datos</li>
              </ol>
            </div>
          </div>

          <div class="table-responsive">
            <table class="table table-sm table-hover" id="carritosTabla">
              <thead>
                <tr>
                  <th>N°</th>
                  <th>Vendedor</th>
                  <th>Cobrado por</th>
                  <th>Items / Kg</th>
                  <th>Total</th>
                  <th>Cobro</th>
                  <th>Detalle</th>
                  <th>Fecha</th>
                </tr>
              </thead>
              <tbody>
                <tr><td colspan="8" class="text-center text-muted">Cargando…</td></tr>
              </tbody>
            </table>
          </div>

          <div class="d-flex justify-content-between align-items-center mt-2">
            <small class="text-muted" id="historialInfo">0 registros</small>
            <div>
              <button class="btn btn-sm btn-outline-secondary" id="btnPrev" onclick="cambiarPagina(-1)">Anterior</button>
              <button class="btn btn-sm btn-outline-secondary" id="btnNext" onclick="cambiarPagina(1)">Siguiente</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>

<div class="modal fade" id="modalDetalleVenta" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalDetalleTitle">Detalle de carrito cerrado</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body" id="modalDetalleBody">
        Cargando detalle…
      </div>
    </div>
  </div>
</div>

<script>
let historialOffset = 0;
let historialTotal = 0;

const fm2 = new Intl.NumberFormat('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const fm3 = new Intl.NumberFormat('es-AR', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
const fm0 = new Intl.NumberFormat('es-AR', { maximumFractionDigits: 0 });

function money(v) { return '$' + fm2.format(Number(v || 0)); }
function qty(v) { return fm3.format(Number(v || 0)); }
function qty0(v) { return fm0.format(Number(v || 0)); }

function estadoBadge(estado) {
  const e = String(estado || 'pendiente').toLowerCase();
  return `<span class="badge-estado ${e}">${e}</span>`;
}

function detallePreview(row) {
  const prev = Array.isArray(row.detalle_preview) ? row.detalle_preview : [];
  const anulCount = Number(row.anulados_count || 0);
  const anulTotal = Number(row.anulados_total || 0);
  if (!prev.length && !anulCount) return '<span class="text-muted">Sin preview</span>';
  const txt = prev.map(p => `${p.codigo_producto ? '[' + p.codigo_producto + '] ' : ''}${p.nombre} (${qty(p.cantidad)})`).join(' · ');
  const extra = Number(row.detalle_preview_restantes || 0) > 0 ? ` · +${qty0(row.detalle_preview_restantes)} más` : '';
  const anulHtml = anulCount > 0
    ? `<div class="mt-1"><span class="badge badge-danger" title="Total anulado: ${money(anulTotal)}" style="cursor:default;">✕ ${anulCount} anulado${anulCount > 1 ? 's' : ''} · ${money(anulTotal)}</span></div>`
    : '';
  return `<div class="stock-mini" title="${txt.replace(/"/g, '&quot;')}">${txt}${extra}</div>${anulHtml}`;
}

function renderResumenCobros(resumen) {
  const data = resumen || {};
  const mejor = data.mejor_cobrador || null;
  const ranking = Array.isArray(data.ranking) ? data.ranking : [];

  const nombreEl = document.getElementById('mejorCobradorNombre');
  const metaEl = document.getElementById('mejorCobradorMeta');
  const listEl = document.getElementById('rankingCobradoresList');

  if (mejor && mejor.cobrador) {
    nombreEl.textContent = mejor.cobrador;
    metaEl.textContent = `${qty0(mejor.ventas_cobradas || 0)} cobros · ${money(mejor.total_cobrado || 0)}`;
  } else {
    nombreEl.textContent = 'Sin datos';
    metaEl.textContent = 'No hay cobros para este filtro';
  }

  if (!ranking.length) {
    listEl.innerHTML = '<li class="text-muted">Sin datos</li>';
    return;
  }

  listEl.innerHTML = ranking.map(r =>
    `<li><strong>${r.cobrador || '-'}</strong> · ${qty0(r.ventas_cobradas || 0)} cobros · ${money(r.total_cobrado || 0)}</li>`
  ).join('');
}

function renderCobradoresFiltro(cobradores) {
  const select = document.getElementById('fCobrador');
  const actual = select.value;
  const lista = Array.isArray(cobradores) ? cobradores : [];

  select.innerHTML = '<option value="">Todos</option>' + lista.map(c => `<option value="${String(c).replace(/"/g, '&quot;')}">${c}</option>`).join('');
  if (actual && lista.includes(actual)) {
    select.value = actual;
  }
}

async function cargarHistorial(reset = false) {
  const limit = parseInt(document.getElementById('fLimit').value || '100', 10);
  if (reset) historialOffset = 0;

  const desde = document.getElementById('fDesde').value;
  const hasta = document.getElementById('fHasta').value;
  const vendedor = document.getElementById('fVendedor').value.trim();
  const cobrador = document.getElementById('fCobrador').value.trim();

  const params = new URLSearchParams({
    action: 'ventas_historial',
    limit: String(limit),
    offset: String(historialOffset)
  });
  if (desde) params.set('desde', desde);
  if (hasta) params.set('hasta', hasta);
  if (vendedor) params.set('codigo_vendedor', vendedor);
  if (cobrador) params.set('cobrador', cobrador);

  const tbody = document.querySelector('#carritosTabla tbody');
  tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">Cargando…</td></tr>';

  try {
    const resp = await fetch(`<?= $GLOBALS['pathJS'] ?>/api_servidor.php?${params.toString()}`, { cache: 'no-store' });
    const data = await resp.json();
    if (!data.success || !data.data) {
      tbody.innerHTML = `<tr><td colspan="7" class="text-center text-danger">${data.error || 'No se pudo cargar el historial'}</td></tr>`;
      return;
    }

    const rows = Array.isArray(data.data.rows) ? data.data.rows : [];
    historialTotal = Number(data.data.total || 0);
    renderCobradoresFiltro(data.data.cobradores || []);
    renderResumenCobros(data.data.resumen_cobros || {});

    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="8" class="text-center text-muted">Sin resultados</td></tr>';
    } else {
      tbody.innerHTML = rows.map(r => {
        const nro = Number(r.numero_venta || 0) > 0 ? `N° ${r.numero_venta}` : (r.venta_id || '-');
        const cobradorTxt = String(r.nombre_cajero_cobro || '').trim();
        const cobradoAt = String(r.cobrado_at || '').trim();
        const cobradorHtml = cobradorTxt
          ? `<strong>${cobradorTxt}</strong>${cobradoAt ? `<br><small class="text-muted">${cobradoAt}</small>` : ''}`
          : '<span class="text-muted">Sin cobrar</span>';
        return `
          <tr>
            <td><strong>${nro}</strong><br><small class="text-muted">${r.venta_id || '-'}</small></td>
            <td>#${r.codigo_vendedor_cierre || '-'} ${r.vendedor_cierre || '-'}</td>
            <td>${cobradorHtml}</td>
            <td>${qty0(r.items_count || 0)} items · ${qty(r.cantidad_total || 0)} kg</td>
            <td><strong>${money(r.total || 0)}</strong></td>
            <td>${estadoBadge(r.estado_cobro)}<br><small class="text-muted">Pagado: ${money(r.total_pagado || 0)} | Saldo: ${money(r.saldo_pendiente || 0)}</small></td>
            <td>${detallePreview(r)}
              <div><button class="btn btn-xs btn-outline-primary mt-1" onclick="verDetalle('${r.venta_id}')">Ver completo</button></div>
            </td>
            <td>${r.created_at || '-'}</td>
          </tr>
        `;
      }).join('');
    }

    const desdeN = rows.length ? (historialOffset + 1) : 0;
    const hastaN = historialOffset + rows.length;
    document.getElementById('historialInfo').textContent = `${desdeN}-${hastaN} de ${historialTotal} registros`;

    document.getElementById('btnPrev').disabled = historialOffset <= 0;
    document.getElementById('btnNext').disabled = (historialOffset + limit) >= historialTotal;
  } catch (e) {
    tbody.innerHTML = '<tr><td colspan="8" class="text-center text-danger">Error de conexión</td></tr>';
  }
}

function cambiarPagina(dir) {
  const limit = parseInt(document.getElementById('fLimit').value || '100', 10);
  historialOffset = Math.max(0, historialOffset + dir * limit);
  cargarHistorial(false);
}

async function verDetalle(ventaId) {
  try {
    const resp = await fetch(`<?= $GLOBALS['pathJS'] ?>/api_servidor.php?action=venta_detalle&venta_id=${encodeURIComponent(ventaId)}`, { cache: 'no-store' });
    const data = await resp.json();
    if (!data.success || !data.data) {
      document.getElementById('modalDetalleBody').innerHTML = `<div class="text-danger">${data.error || 'No se pudo cargar el detalle'}</div>`;
      $('#modalDetalleVenta').modal('show');
      return;
    }

    const v = data.data;
    const activos = Array.isArray(v.activos) ? v.activos : [];
    const anulados = Array.isArray(v.anulados) ? v.anulados : [];
    const pagos    = Array.isArray(v.pagos) ? v.pagos : [];
    const nro = Number(v.numero_venta || 0) > 0 ? `N° ${v.numero_venta}` : (v.venta_id || '-');

    document.getElementById('modalDetalleTitle').textContent = `Carrito cerrado ${nro} · #${v.codigo_vendedor_cierre || '-'} ${v.vendedor_cierre || ''}`;

    const todosItems = [
      ...activos.map(r => ({ ...r, _anulado: false })),
      ...anulados.map(r => ({ ...r, _anulado: true }))
    ];
    const hayAnulados = anulados.length > 0;

    const tablaItems = () => {
      if (!todosItems.length) return '<div class="text-muted">Sin items</div>';
      return `
        <div class="table-responsive">
          <table class="table table-sm table-bordered">
            <thead>
              <tr>
                <th>Código</th>
                <th>Producto</th>
                <th>Cantidad</th>
                <th>Subtotal</th>
                ${hayAnulados ? '<th>Anulado por</th>' : ''}
              </tr>
            </thead>
            <tbody>
              ${todosItems.map(r => r._anulado ? `
                <tr style="opacity:0.5;background:#f8f8f8;">
                  <td style="text-decoration:line-through;color:#999;">${r.codigo_producto || '-'}</td>
                  <td style="text-decoration:line-through;color:#999;">${r.nombre || '-'}</td>
                  <td style="text-decoration:line-through;color:#999;">${qty(r.cantidad || 0)}</td>
                  <td style="text-decoration:line-through;color:#999;">${money(r.subtotal || 0)}</td>
                  ${hayAnulados ? `<td style="color:#999;font-size:11px;">${r.anulado_por_nombre || '-'}</td>` : ''}
                </tr>
              ` : `
                <tr>
                  <td>${r.codigo_producto || '-'}</td>
                  <td>${r.nombre || '-'}</td>
                  <td>${qty(r.cantidad || 0)}</td>
                  <td>${money(r.subtotal || 0)}</td>
                  ${hayAnulados ? '<td>-</td>' : ''}
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      `;
    };

    document.getElementById('modalDetalleBody').innerHTML = `
      <div class="mb-2 text-muted">Fecha: ${v.created_at || '-'} · Total: <strong>${money(v.total || 0)}</strong> · Items: ${qty0(v.items_count || 0)}</div>
      ${pagos.length ? `
        <h6>Forma de pago</h6>
        <div class="table-responsive mb-3">
          <table class="table table-sm table-bordered">
            <thead><tr><th>Método</th><th class="text-right">Monto</th>${pagos.some(p => p.referencia) ? '<th>Referencia</th>' : ''}</tr></thead>
            <tbody>
              ${pagos.map(p => `
                <tr>
                  <td><span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:${p.color_metodo};margin-right:6px;"></span>${p.nombre_metodo}</td>
                  <td class="text-right"><strong>${money(p.monto)}</strong></td>
                  ${pagos.some(pp => pp.referencia) ? `<td>${p.referencia || '-'}</td>` : ''}
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div>
      ` : ''}
      <h6>Items</h6>
      ${tablaItems()}
    `;

    $('#modalDetalleVenta').modal('show');
  } catch (e) {
    document.getElementById('modalDetalleBody').innerHTML = '<div class="text-danger">Error de conexión</div>';
    $('#modalDetalleVenta').modal('show');
  }
}

cargarHistorial(true);
</script>

<?php include('inc/footer.php'); ?>
