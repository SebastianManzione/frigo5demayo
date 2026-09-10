<?php
/**
 * pedidos_preparacion.php
 * Módulo: Ingreso de Pedidos de Preparación
 * Requiere login (include('includes.php') valida automáticamente).
 */
include('includes.php');

// Obtener productos activos para la búsqueda
$productos = consultar([], "SELECT idProducto, nombre, detalle, precio, precioMayorista, COALESCE(precioOferta, 0) AS precioOferta, codProd, stockPieza, idUnidad,
       COALESCE(unidadesMayorista1, 0) AS unidadesMayorista1, COALESCE(precioMayorista1, 0) AS precioMayorista1,
       COALESCE(unidadesMayorista2, 0) AS unidadesMayorista2, COALESCE(precioMayorista2, 0) AS precioMayorista2,
       COALESCE(unidadesMayorista3, 0) AS unidadesMayorista3, COALESCE(precioMayorista3, 0) AS precioMayorista3
FROM productos WHERE activo = 1 ORDER BY nombre ASC");
$clientes  = consultar([], "SELECT idCliente, nombre FROM clientes WHERE COALESCE(activo, 1) = 1 ORDER BY nombre ASC");
?>

<style>
.pp-producto-item {
  padding: 10px 12px;
  border-bottom: 1px solid #f0f0f0;
  cursor: pointer;
  transition: background .15s;
}
.pp-producto-item:hover { background: #f8f9fa; }
.pp-producto-item:last-child { border-bottom: none; }

.pp-carrito-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 0;
  border-bottom: 1px solid #f0f0f0;
  font-size: 14px;
}
.pp-carrito-item:last-child { border-bottom: none; }
.pp-carrito-item .pp-item-nombre { flex: 1; font-weight: 600; }
.pp-carrito-item .pp-item-precio { color: #28a745; font-weight: 700; white-space: nowrap; }
.pp-carrito-item .pp-item-qty    { display: flex; align-items: center; gap: 4px; }
.pp-carrito-item .pp-item-qty input {
  width: 60px; text-align: center;
  border: 1px solid #ced4da; border-radius: 4px; padding: 2px 4px; font-size: 13px;
}
.pp-carrito-item .pp-btn-rm {
  background: none; border: none; color: #dc3545; cursor: pointer; padding: 0 4px; font-size: 16px;
}
.pp-total-box {
  display: flex; justify-content: space-between; align-items: center;
  padding: 12px 0; font-size: 18px; font-weight: 800; border-top: 2px solid #dee2e6; margin-top: 8px;
}
.pp-empty { text-align: center; color: #adb5bd; padding: 30px 0; font-size: 14px; }
.pp-badge-estado {
  font-size: 12px; border-radius: 10px; padding: 3px 8px; display: inline-block;
}
.pp-pendientes-count { background: #fff3cd; color: #856404; }
</style>

<!-- Content Wrapper -->
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0"><i class="fas fa-utensils"></i> Ingresar Pedido de Preparación</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item"><a href="pedidos_preparacion">Preparación</a></li>
            <li class="breadcrumb-item active">Ingresar Pedido</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">

      <!-- Info rápida: pedidos pendientes -->
      <div class="row mb-3">
        <div class="col-12">
          <div class="callout callout-info" style="margin-bottom:0;">
            <h5><i class="fas fa-info-circle"></i> ¿Cómo funciona?</h5>
            Ingresá los productos del pedido, completá el nombre del cliente y las observaciones, y enviá a preparación. Los carniceros lo verán en la pantalla de cocina.
            &nbsp;<a href="pedidos_preparacion_cocina" target="_blank" class="btn btn-xs btn-outline-info">
              <i class="fas fa-eye"></i> Ver pantalla de cocina
            </a>
            &nbsp;<a href="pedidos_preparacion_panel" target="_blank" class="btn btn-xs btn-outline-warning">
              <i class="fas fa-th-large"></i> Panel general
            </a>
          </div>
        </div>
      </div>

      <div class="row">

        <!-- Panel Izquierdo: Búsqueda de productos -->
        <div class="col-md-7">
          <div class="card card-primary card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-search"></i> Buscar Producto</h3>
            </div>
            <div class="card-body">
              <div class="form-group mb-2">
                <input type="text" id="inputBuscarProducto"
                       class="form-control form-control-lg"
                       placeholder="Escriba el nombre del producto..."
                       autofocus
                       autocomplete="off">
              </div>
              <div id="listaProductosPP" style="max-height: 520px; overflow-y: auto;">
                <?php foreach ($productos as $prod): ?>
                <div class="pp-producto-item"
                     data-id="<?= (int)$prod['idProducto'] ?>"
                     data-nombre="<?= htmlspecialchars($prod['nombre'], ENT_QUOTES) ?>"
                     data-precio-minorista="<?= number_format((float)$prod['precio'], 2, '.', '') ?>"
                     data-precio-mayorista="<?= number_format((float)$prod['precioMayorista'], 2, '.', '') ?>"
                     data-precio-oferta="<?= number_format((float)$prod['precioOferta'], 2, '.', '') ?>"
                     data-u1="<?= number_format((float)$prod['unidadesMayorista1'], 3, '.', '') ?>"
                     data-p1="<?= number_format((float)$prod['precioMayorista1'], 2, '.', '') ?>"
                     data-u2="<?= number_format((float)$prod['unidadesMayorista2'], 3, '.', '') ?>"
                     data-p2="<?= number_format((float)$prod['precioMayorista2'], 2, '.', '') ?>"
                     data-u3="<?= number_format((float)$prod['unidadesMayorista3'], 3, '.', '') ?>"
                     data-p3="<?= number_format((float)$prod['precioMayorista3'], 2, '.', '') ?>"
                     data-texto="<?= strtolower(htmlspecialchars($prod['nombre'], ENT_QUOTES)) ?>"
                     onclick="agregarProducto(this)">
                  <div class="d-flex justify-content-between align-items-center">
                    <div>
                      <strong><?= htmlspecialchars($prod['nombre']) ?></strong>
                      <?php if (!empty($prod['detalle'])): ?>
                        <small class="text-muted d-block"><?= htmlspecialchars(substr($prod['detalle'], 0, 70)) ?></small>
                      <?php endif; ?>
                    </div>
                    <div class="text-right ml-3">
                      <span class="text-success font-weight-bold pp-precio-actual">$<?= number_format((float)$prod['precio'], 2) ?></span>
                      <?php if (!empty($prod['codProd'])): ?>
                        <small class="text-muted d-block"><?= htmlspecialchars($prod['codProd']) ?></small>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>

        <!-- Panel Derecho: Carrito + Formulario -->
        <div class="col-md-5">
          <div class="card card-success card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-clipboard-list"></i> Pedido</h3>
              <div class="card-tools">
                <button type="button" class="btn btn-sm btn-warning" onclick="limpiarCarritoPP()">
                  <i class="fas fa-trash"></i> Limpiar
                </button>
              </div>
            </div>
            <div class="card-body">

              <!-- Items del carrito -->
              <div id="carritoPP" style="min-height: 80px; margin-bottom: 12px;">
                <div class="pp-empty" id="carritoPPEmpty">
                  <i class="fas fa-clipboard" style="font-size:32px; opacity:.3;"></i><br>
                  Sin productos aún
                </div>
              </div>

              <!-- Total -->
              <div class="pp-total-box">
                <span>Total</span>
                <span id="totalPP" class="text-success">$0,00</span>
              </div>

              <!-- Formulario de datos del pedido -->
              <div class="form-group mt-3">
                <label>Tipo de pedido / Lista de precios</label>
                <select id="tipoPrecioPP" class="form-control" onchange="cambiarTipoPrecio(this.value)">
                  <option value="minorista" selected>Minorista</option>
                  <option value="mayorista">Mayorista</option>
                </select>
                <small class="text-muted">Define qué precio usar en el pedido de preparación.</small>
              </div>

              <div class="form-group mt-3">
                <label>Cliente</label>
                <select id="clientePP" class="form-control" onchange="cambiarClientePP(this.value)">
                  <option value="">Mostrador / Sin cliente</option>
                  <?php foreach ($clientes as $cli): ?>
                    <option value="<?= (int)$cli['idCliente'] ?>"><?= htmlspecialchars($cli['nombre']) ?> (ID <?= (int)$cli['idCliente'] ?>)</option>
                  <?php endforeach; ?>
                </select>
                <small class="text-muted">Elegí un cliente cargado para usar su lista/precio mayorista cuando corresponda.</small>
              </div>

              <div class="form-group mt-3">
                <label>Para el día</label>
                <input type="date" id="fechaProgramadaPP" class="form-control" />
                <small class="text-muted">Podés programar el pedido para otro día. Cocina verá la fecha.</small>
              </div>

              <div class="form-group">
                <label>Observaciones <span class="text-muted">(opcional)</span></label>
                <textarea id="observacionesPP" class="form-control" rows="3"
                          placeholder="Ej: Sin sal, bien cocido, pesar al kilo..." maxlength="1000"></textarea>
              </div>

              <button type="button" id="btnEnviarPedido" class="btn btn-success btn-block btn-lg mt-2" disabled
                      onclick="enviarPedido()">
                <i class="fas fa-paper-plane"></i> Enviar a Preparación
              </button>

            </div>
          </div>
        </div>

      </div>
    </div>
  </section>
</div>

<?php include('inc/footer.php'); ?>

<script>
// ── Estado del carrito ─────────────────────────────────────────────────────
let carritoPP = [];
let tipoPrecioPP = 'minorista';
let idClientePP = 0;
let timerRecalculoPP = null;
const preciosProductoPP = {};

(function initFechaProgramadaPP() {
  const el = document.getElementById('fechaProgramadaPP');
  if (!el) return;
  const d = new Date();
  const hoy = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  el.value = hoy;
  el.min = hoy;
})();

document.querySelectorAll('#listaProductosPP .pp-producto-item').forEach(function (el) {
  const id = parseInt(el.dataset.id, 10);
  if (!id) return;
  const tramos = [
    { desde: parseFloat(el.dataset.u1 || 0), precio: parseFloat(el.dataset.p1 || 0) },
    { desde: parseFloat(el.dataset.u2 || 0), precio: parseFloat(el.dataset.p2 || 0) },
    { desde: parseFloat(el.dataset.u3 || 0), precio: parseFloat(el.dataset.p3 || 0) }
  ].filter(function (t) { return t.desde > 0 && t.precio > 0; }).sort(function (a, b) { return b.desde - a.desde; });

  preciosProductoPP[id] = {
    minorista: parseFloat(el.dataset.precioMinorista || 0) || 0,
    mayorista: parseFloat(el.dataset.precioMayorista || 0) || 0,
    oferta: parseFloat(el.dataset.precioOferta || 0) || 0,
    tramos: tramos
  };
});

// ── Búsqueda de productos ──────────────────────────────────────────────────
document.getElementById('inputBuscarProducto').addEventListener('input', function () {
  const q = this.value.toLowerCase().trim();
  document.querySelectorAll('#listaProductosPP .pp-producto-item').forEach(function (el) {
    el.style.display = (!q || el.dataset.texto.includes(q)) ? '' : 'none';
  });
});

// ── Agregar producto al carrito ────────────────────────────────────────────
function agregarProducto(el) {
  const idProducto = parseInt(el.dataset.id, 10);
  const nombre     = el.dataset.nombre;
  const precio     = obtenerPrecioProducto(idProducto, 1);

  // Siempre agregar línea nueva: mismo artículo puede ir con distintos pesos
  // (ej. 1 nalga entera + 1 feteada).
  carritoPP.push({ idProducto: idProducto, nombre: nombre, cantidad: 1, precio: precio, subtotal: precio });
  programarRecalculoCarritoPP();
  renderCarritoPP();
}

function obtenerPrecioProducto(idProducto, cantidad) {
  const p = preciosProductoPP[idProducto] || { minorista: 0, mayorista: 0, oferta: 0, tramos: [] };
  if (p.oferta > 0) return p.oferta;
  const cant = parseFloat(cantidad) > 0 ? parseFloat(cantidad) : 1;
  if (Array.isArray(p.tramos) && p.tramos.length > 0) {
    for (let i = 0; i < p.tramos.length; i++) {
      if (cant >= p.tramos[i].desde) return p.tramos[i].precio;
    }
  }
  if (tipoPrecioPP === 'mayorista') {
    const precioMayorista = parseFloat(p.mayorista || 0) || 0;
    return precioMayorista > 0 ? precioMayorista : (parseFloat(p.minorista || 0) || 0);
  }
  return parseFloat(p.minorista || 0) || 0;
}

function cambiarTipoPrecio(nuevoTipo) {
  tipoPrecioPP = (nuevoTipo === 'mayorista') ? 'mayorista' : 'minorista';

  document.querySelectorAll('#listaProductosPP .pp-producto-item').forEach(function (el) {
    const id = parseInt(el.dataset.id, 10);
    const precio = obtenerPrecioProducto(id, 1);
    const spanPrecio = el.querySelector('.pp-precio-actual');
    if (spanPrecio) spanPrecio.textContent = '$' + fmtNum(precio);
  });

  carritoPP = carritoPP.map(function (item) {
    const precio = obtenerPrecioProducto(item.idProducto, item.cantidad);
    item.precio = precio;
    item.subtotal = parseFloat((item.cantidad * precio).toFixed(2));
    return item;
  });
  programarRecalculoCarritoPP();
  renderCarritoPP();
}

function cambiarClientePP(valor) {
  idClientePP = parseInt(valor || 0, 10) || 0;
  programarRecalculoCarritoPP();
}

function programarRecalculoCarritoPP() {
  if (timerRecalculoPP) clearTimeout(timerRecalculoPP);
  timerRecalculoPP = setTimeout(recalcularCarritoServidorPP, 180);
}

function recalcularCarritoServidorPP() {
  if (!carritoPP.length) return;
  const fd = new FormData();
  fd.append('action', 'obtener_precios_carrito');
  fd.append('tipoPrecio', tipoPrecioPP);
  fd.append('idCliente', String(idClientePP));
  fd.append('carritoData', JSON.stringify(carritoPP));

  fetch('ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fd })
    .then(function (r) { return r.json(); })
    .then(function (res) {
      if (!res || !res.success || !res.data || !Array.isArray(res.data.items)) return;
      const nuevo = res.data.items;
      if (!nuevo.length) return;
      carritoPP = nuevo.map(function (it) {
        return {
          idProducto: parseInt(it.idProducto || 0, 10) || 0,
          nombre: String(it.nombre || ''),
          cantidad: parseFloat(it.cantidad || 0) || 0,
          precio: parseFloat(it.precio || 0) || 0,
          subtotal: parseFloat(it.subtotal || 0) || 0,
        };
      });
      renderCarritoPP();
    })
    .catch(function () {});
}

// ── Render del carrito ─────────────────────────────────────────────────────
function renderCarritoPP() {
  const container = document.getElementById('carritoPP');
  const empty     = document.getElementById('carritoPPEmpty');
  const btnEnviar = document.getElementById('btnEnviarPedido');

  if (carritoPP.length === 0) {
    container.innerHTML = '<div class="pp-empty" id="carritoPPEmpty"><i class="fas fa-clipboard" style="font-size:32px;opacity:.3;"></i><br>Sin productos aún</div>';
    actualizarTotalPP();
    btnEnviar.disabled = true;
    return;
  }

  let html = '';
  carritoPP.forEach(function (item, idx) {
    html += '<div class="pp-carrito-item">'
      + '<div style="flex:1;min-width:0;">'
      +   '<div class="pp-item-nombre text-truncate">' + escapeHtml(item.nombre) + '</div>'
      +   '<small class="text-muted">$' + fmtNum(item.precio) + ' / u</small>'
      + '</div>'
      + '<span class="pp-item-qty">'
      +   '<button type="button" onclick="cambiarCantidad(' + idx + ', -1)" style="background:none;border:none;color:#6c757d;cursor:pointer;font-size:16px;padding:0 4px;">&#8722;</button>'
      +   '<input type="number" min="0.001" step="0.001" value="' + item.cantidad + '" onchange="setCantidad(' + idx + ', this.value)">'
      +   '<button type="button" onclick="cambiarCantidad(' + idx + ', 1)" style="background:none;border:none;color:#6c757d;cursor:pointer;font-size:16px;padding:0 4px;">&#43;</button>'
      + '</span>'
      + '<span class="pp-item-precio">$' + fmtNum(item.subtotal) + '</span>'
      + '<button type="button" class="pp-btn-rm" onclick="quitarItem(' + idx + ')">&#215;</button>'
      + '</div>';
  });

  container.innerHTML = html;
  actualizarTotalPP();
  btnEnviar.disabled = false;
}

function cambiarCantidad(idx, delta) {
  const nueva = parseFloat((carritoPP[idx].cantidad + delta).toFixed(3));
  if (nueva <= 0) { quitarItem(idx); return; }
  carritoPP[idx].cantidad = nueva;
  carritoPP[idx].subtotal = parseFloat((nueva * carritoPP[idx].precio).toFixed(2));
  programarRecalculoCarritoPP();
  renderCarritoPP();
}

function setCantidad(idx, val) {
  const nueva = parseFloat(val);
  if (isNaN(nueva) || nueva <= 0) { quitarItem(idx); return; }
  carritoPP[idx].cantidad = parseFloat(nueva.toFixed(3));
  carritoPP[idx].subtotal = parseFloat((carritoPP[idx].cantidad * carritoPP[idx].precio).toFixed(2));
  programarRecalculoCarritoPP();
  renderCarritoPP();
}

function quitarItem(idx) {
  carritoPP.splice(idx, 1);
  programarRecalculoCarritoPP();
  renderCarritoPP();
}

function limpiarCarritoPP() {
  carritoPP = [];
  renderCarritoPP();
}

function actualizarTotalPP() {
  const total = carritoPP.reduce(function (s, i) { return s + i.subtotal; }, 0);
  document.getElementById('totalPP').textContent = '$' + fmtNum(total);
}

// ── Enviar pedido ──────────────────────────────────────────────────────────
function enviarPedido() {
  if (carritoPP.length === 0) {
    Swal.fire({ icon: 'warning', title: 'Carrito vacío', text: 'Agregá al menos un producto.' });
    return;
  }

  const clienteSel = document.getElementById('clientePP');
  const idCliente  = parseInt(clienteSel.value || 0, 10) || 0;
  const nombreCliente = (idCliente > 0 && clienteSel.selectedIndex >= 0)
    ? String(clienteSel.options[clienteSel.selectedIndex].text || 'Cliente').replace(/\s*\(ID\s*\d+\)\s*$/i, '').trim()
    : 'Cliente';
  const observaciones  = document.getElementById('observacionesPP').value.trim();
  const fechaProgramada = String(document.getElementById('fechaProgramadaPP')?.value || '').slice(0, 10);
  const tipoPrecio     = (document.getElementById('tipoPrecioPP').value === 'mayorista') ? 'mayorista' : 'minorista';
  const totalPedido    = carritoPP.reduce(function (s, i) { return s + i.subtotal; }, 0);

  const btn = document.getElementById('btnEnviarPedido');
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Enviando...';

  const fd = new FormData();
  fd.append('action',       'crear_pedido');
  fd.append('nombreCliente', nombreCliente);
  fd.append('idCliente', idCliente > 0 ? String(idCliente) : '0');
  fd.append('tipoPrecio', tipoPrecio);
  fd.append('observaciones', observaciones);
  fd.append('fechaProgramada', fechaProgramada);
  fd.append('carritoData',   JSON.stringify(carritoPP));
  fd.append('totalPedido',   totalPedido.toFixed(2));

  fetch('ctrl/ctrl_pedidos_preparacion.php', { method: 'POST', body: fd })
    .then(function (r) { return r.json(); })
    .then(function (res) {
      if (res.success) {
        const fp = String((res.data && res.data.fechaProgramada) || fechaProgramada).slice(0, 10);
        const parts = fp.split('-');
        const fpTxt = parts.length === 3 ? (parts[2] + '/' + parts[1] + '/' + parts[0]) : fp;
        const hoy = (function () {
          const d = new Date();
          return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        })();
        const diaHtml = fp === hoy
          ? 'para hoy'
          : ('programado para el <strong>' + escapeHtml(fpTxt) + '</strong>');
        Swal.fire({
          icon: 'success',
          title: '¡Pedido enviado!',
          html: 'Código: <strong>' + escapeHtml(res.data.codPedido) + '</strong><br>'
              + 'Pedido ' + diaHtml + '. Cocina ya puede verlo.',
          confirmButtonText: 'Nuevo pedido',
        }).then(function () {
          limpiarCarritoPP();
          document.getElementById('clientePP').value = '';
          idClientePP = 0;
          document.getElementById('observacionesPP').value  = '';
          const fechaEl = document.getElementById('fechaProgramadaPP');
          if (fechaEl) fechaEl.value = hoy;
          document.getElementById('inputBuscarProducto').value = '';
          document.querySelectorAll('#listaProductosPP .pp-producto-item').forEach(function (el) { el.style.display = ''; });
          document.getElementById('inputBuscarProducto').focus();
        });
      } else {
        Swal.fire({ icon: 'error', title: 'Error', text: res.error || 'No se pudo guardar el pedido.' });
      }
    })
    .catch(function () {
      Swal.fire({ icon: 'error', title: 'Error de red', text: 'No se pudo conectar con el servidor.' });
    })
    .finally(function () {
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-paper-plane"></i> Enviar a Preparación';
    });
}

// ── Helpers ────────────────────────────────────────────────────────────────
function fmtNum(n) {
  return parseFloat(n || 0).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function escapeHtml(s) {
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
</script>
