<?php  include('includes.php');



if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['activo']) ){

  setProductoActivo($_POST['activo'], $_POST['idProducto']);


}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tienda']) ){

  setProductoTienda($_POST['tienda'], $_POST['idProducto']);


}
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['destacado']) ){
  


  setProductoDestacado($_POST['destacado'], $_POST['idProducto']);

}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['eliminar']) ){


$resu=borraProducto($_POST['idProducto']);
if ($resu) {
  alertar("Producto eliminado correctamente", "success");
}
}


?>
<style>
  #example1 th.col-precio,
  #example1 td.col-precio {
    min-width: 170px;
    width: 170px;
    white-space: nowrap;
  }

  #example1 th.col-precio-costo,
  #example1 td.col-precio-costo {
    min-width: 120px;
    width: 120px;
    white-space: nowrap;
  }

  #example1 .precio-input-group {
    min-width: 150px;
    width: 100%;
    flex-wrap: nowrap;
  }

  #example1 .precio-input-group .input-group-text {
    min-width: 48px;
    justify-content: center;
    font-weight: 700;
  }

  #example1 .precio-input {
    min-width: 95px;
    width: 100%;
    text-align: right;
    font-weight: 700;
  }
</style>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-box"></i> Gestión de Productos</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item active">Productos</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content" >
      <div class="container-fluid">
        <!-- Small boxes (Stat box) -->
      <div class="row">
        <div class="col-12">
          <div class="card card-primary card-outline">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-list"></i> Listado de Productos</h3>
              <div class="card-tools">
                <a class="btn btn-success" href="producto_alta"> 
                  <i class="fas fa-plus"></i> Nuevo Producto
                </a>
                <a class="btn btn-warning" href="productos_precios"> 
                  <i class="fas fa-tags"></i> Precios masivos
                </a>
                <a class="btn btn-dark" href="historial_precios"> 
                  <i class="fas fa-history"></i> Historial Precios
                </a>
                <a class="btn btn-info" href="stock_general"> 
                  <i class="fas fa-warehouse"></i> Ver Stock
                </a>
              </div>
            </div>
            <!-- /.card-header -->
            <div class="card-body">
              <table id="example1" class="table table-sm table-bordered table-hover table-striped">
                <thead class="bg-dark">
                <tr>
                  <th style="width: 50px;">Foto</th>                    <th style="width: 110px;">Codigo</th>                  <th>Nombre</th>
                  <th>Detalle</th>
                  <th class="col-precio">Precio Minorista</th>
                  <th class="col-precio-costo">Precio costo</th>
                  <th style="width: 80px;">Stock</th>
                  <th style="width: 70px;">Activo</th>
                  <th style="width: 90px;">Destacado</th>
                  <th style="width: 70px;">Tienda</th>
                  <th style="width: 320px;">Acciones</th>
                </tr>
                </thead>
                <tbody></tbody>
             </table>
               <tfoot>
                </tfoot>
              </table>
            </div>
            <!-- /.card-body -->
          </div>
          <!-- /.card -->

          <!-- /.card -->
        </div>
        <!-- /.col -->
      </div>
        <!-- /.row -->
        <!-- Main row -->
       
        <!-- /.row (main row) -->
      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
<?php  include('inc/footer.php');
?>

<div class="modal fade" id="modal-precio-proveedor" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header bg-secondary text-white">
        <h5 class="modal-title"><i class="fas fa-truck"></i> Precios por proveedor: <span id="mpp-nombre-producto"></span></h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-light border mb-3" id="mpp-referencia" style="font-size:13px;"></div>

        <h6 class="font-weight-bold mb-2">Precios de costo asignados</h6>
        <div id="mpp-tabla-wrap">
          <table class="table table-sm table-bordered" id="mpp-tabla">
            <thead class="thead-light">
              <tr>
                <th>Proveedor</th>
                <th style="width:130px;">Precio $</th>
                <th style="width:120px;">Precio USD</th>
                <th>Notas</th>
                <th style="width:100px;">Modificado</th>
                <th style="width:60px;"></th>
              </tr>
            </thead>
            <tbody id="mpp-tbody">
              <tr><td colspan="6" class="text-center text-muted">Cargando...</td></tr>
            </tbody>
          </table>
        </div>

        <hr>

        <h6 class="font-weight-bold mb-2">Agregar / editar precio para un proveedor</h6>
        <div class="form-row align-items-end">
          <div class="col-md-4 form-group mb-2">
            <label class="small mb-1">Proveedor</label>
            <input type="text" class="form-control form-control-sm mb-1" id="mpp-buscar-proveedor" placeholder="Buscar proveedor..." autocomplete="off">
            <select class="form-control form-control-sm" id="mpp-select-proveedor" size="4" style="height:auto;">
              <option value="">Seleccionar...</option>
            </select>
          </div>
          <div class="col-md-2 form-group mb-2">
            <label class="small mb-1">Precio $ <small class="text-danger">*</small></label>
            <input type="number" class="form-control form-control-sm" id="mpp-precio" min="0" step="0.01" placeholder="0.00">
          </div>
          <div class="col-md-2 form-group mb-2">
            <label class="small mb-1">Precio USD <small class="text-muted">(opcional)</small></label>
            <input type="number" class="form-control form-control-sm" id="mpp-precio-usd" min="0" step="0.01" placeholder="0.00">
          </div>
          <div class="col-md-3 form-group mb-2">
            <label class="small mb-1">Notas</label>
            <input type="text" class="form-control form-control-sm" id="mpp-notas" maxlength="200" placeholder="Opcional">
          </div>
          <div class="col-md-1 form-group mb-2">
            <button class="btn btn-success btn-sm btn-block" id="mpp-btn-guardar" title="Guardar"><i class="fas fa-save"></i></button>
          </div>
        </div>
        <div class="alert alert-info py-1 px-2 mb-0" style="font-size:12px;">
          <i class="fas fa-info-circle"></i> Al guardar, el <strong>Precio Costo</strong> del producto se actualiza con el precio ingresado.
        </div>
        <div id="mpp-msg" class="mt-1" style="min-height:22px;font-size:13px;"></div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modal-precio-cliente" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header bg-warning">
        <h5 class="modal-title"><i class="fas fa-user-tag"></i> Precios por cliente: <span id="mpc-nombre-producto"></span></h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-light border mb-3" id="mpc-referencia" style="font-size:13px;"></div>

        <h6 class="font-weight-bold mb-2">Precios especiales asignados</h6>
        <div id="mpc-tabla-wrap">
          <table class="table table-sm table-bordered" id="mpc-tabla">
            <thead class="thead-light">
              <tr>
                <th>Cliente</th>
                <th style="width:130px;">Precio fijo</th>
                <th style="width:110px;">Descuento %</th>
                <th>Notas</th>
                <th style="width:60px;"></th>
              </tr>
            </thead>
            <tbody id="mpc-tbody">
              <tr><td colspan="5" class="text-center text-muted">Cargando...</td></tr>
            </tbody>
          </table>
        </div>

        <hr>

        <h6 class="font-weight-bold mb-2">Agregar / editar precio para un cliente</h6>
        <div class="form-row align-items-end">
          <div class="col-md-4 form-group mb-2">
            <label class="small mb-1">Cliente</label>
            <input type="text" class="form-control form-control-sm mb-1" id="mpc-buscar-cliente" placeholder="Buscar cliente..." autocomplete="off">
            <select class="form-control form-control-sm" id="mpc-select-cliente" size="4" style="height:auto;">
              <option value="">Seleccionar cliente...</option>
            </select>
          </div>
          <div class="col-md-2 form-group mb-2">
            <label class="small mb-1">Precio fijo <small class="text-muted">(vacío = no aplica)</small></label>
            <input type="number" class="form-control form-control-sm" id="mpc-precio" min="0" step="0.01" placeholder="0.00">
          </div>
          <div class="col-md-2 form-group mb-2">
            <label class="small mb-1">Descuento %</label>
            <input type="number" class="form-control form-control-sm" id="mpc-descuento" min="0" max="100" step="0.01" value="0">
          </div>
          <div class="col-md-3 form-group mb-2">
            <label class="small mb-1">Notas</label>
            <input type="text" class="form-control form-control-sm" id="mpc-notas" maxlength="200" placeholder="Opcional">
          </div>
          <div class="col-md-1 form-group mb-2">
            <button class="btn btn-success btn-sm btn-block" id="mpc-btn-guardar" title="Guardar"><i class="fas fa-save"></i></button>
          </div>
        </div>
        <div id="mpc-msg" class="mt-1" style="min-height:22px;font-size:13px;"></div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modal-ventas-producto" tabindex="-1" role="dialog">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title"><i class="fas fa-shopping-cart"></i> Ventas del producto: <span id="mvp-nombre-producto"></span></h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-light border mb-3" id="mvp-resumen" style="font-size:13px;"></div>
        <div class="table-responsive">
          <table class="table table-sm table-bordered table-hover mb-0">
            <thead class="thead-light">
              <tr>
                <th style="width:120px;">Fecha</th>
                <th style="width:90px;">Venta</th>
                <th style="width:120px;">Código</th>
                <th style="width:110px;">Origen</th>
                <th>Vendedor</th>
                <th>Cajero</th>
                <th>Reparto</th>
                <th class="text-right" style="width:90px;">Cantidad</th>
                <th class="text-right" style="width:110px;">Precio</th>
                <th class="text-right" style="width:110px;">Total</th>
              </tr>
            </thead>
            <tbody id="mvp-tbody">
              <tr><td colspan="10" class="text-center text-muted">Seleccioná un producto</td></tr>
            </tbody>
          </table>
        </div>
        <div id="mvp-msg" class="mt-2" style="min-height:22px;font-size:13px;"></div>
      </div>
    </div>
  </div>
</div>
<script type="text/javascript" src="js/js.js">

</script>
<script>
(function () {
  function mvpEsc(str) {
    return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function mvpFmtMoney(value) {
    var num = parseFloat(value || 0);
    return '$' + num.toFixed(2);
  }

  function mvpFmtCantidad(value) {
    var num = parseFloat(value || 0);
    if (Math.abs(num - Math.round(num)) < 0.00001) {
      return String(Math.round(num));
    }
    return num.toFixed(2);
  }

  function mvpMsg(txt, tipo) {
    var cls = tipo ? 'text-' + tipo : 'text-muted';
    jQuery('#mvp-msg').html('<span class="' + cls + '">' + txt + '</span>');
  }

  function mvpRenderVentas(ventas) {
    if (!ventas.length) {
      jQuery('#mvp-tbody').html('<tr><td colspan="10" class="text-center text-muted">Sin ventas para este producto</td></tr>');
      return;
    }

    var html = '';
    jQuery.each(ventas, function (_, venta) {
      html += '<tr>'
        + '<td class="text-nowrap">' + mvpEsc(venta.fecha || '—') + '</td>'
        + '<td><a href="venta?idVenta=' + parseInt(venta.idVenta || 0, 10) + '" target="_blank">#' + parseInt(venta.idVenta || 0, 10) + '</a></td>'
        + '<td>' + mvpEsc(venta.codVenta || '—') + '</td>'
        + '<td>' + mvpEsc(venta.origen_label || '—') + '</td>'
        + '<td>' + mvpEsc(venta.vendedor || '—') + '</td>'
        + '<td>' + mvpEsc(venta.cajero || '—') + '</td>'
        + '<td>' + mvpEsc(venta.reparto || '—') + '</td>'
        + '<td class="text-right">' + mvpFmtCantidad(venta.cantidad) + '</td>'
        + '<td class="text-right">' + mvpFmtMoney(venta.precio) + '</td>'
        + '<td class="text-right font-weight-bold">' + mvpFmtMoney(venta.totalLinea) + '</td>'
        + '</tr>';
    });
    jQuery('#mvp-tbody').html(html);
  }

  function mvpCargar(idProducto, nombreProducto) {
    jQuery('#mvp-nombre-producto').text(nombreProducto || '');
    jQuery('#mvp-resumen').html('<i class="fas fa-spinner fa-spin"></i> Cargando ventas...');
    jQuery('#mvp-tbody').html('<tr><td colspan="10" class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</td></tr>');
    mvpMsg('');

    jQuery.get('ajax_producto_ventas.php', { idProducto: idProducto }, function (data) {
      if (!data || !data.ok) {
        jQuery('#mvp-resumen').html('No se pudo cargar el historial del producto.');
        jQuery('#mvp-tbody').html('<tr><td colspan="10" class="text-center text-danger">Error al cargar ventas</td></tr>');
        mvpMsg('Error: ' + ((data && data.msg) ? data.msg : 'desconocido'), 'danger');
        return;
      }

      var producto = data.producto || {};
      var ventas = data.ventas || [];
      var resumen = '<strong>Total ventas:</strong> ' + ventas.length;
      resumen += ' &nbsp;|&nbsp; <strong>Unidades vendidas:</strong> ' + mvpFmtCantidad(data.resumen ? data.resumen.cantidadTotal : 0);
      resumen += ' &nbsp;|&nbsp; <strong>Total facturado:</strong> ' + mvpFmtMoney(data.resumen ? data.resumen.totalFacturado : 0);
      if (producto.codProd) {
        resumen += ' &nbsp;|&nbsp; <strong>Código:</strong> ' + mvpEsc(producto.codProd);
      }
      jQuery('#mvp-resumen').html(resumen);
      mvpRenderVentas(ventas);
    }, 'json').fail(function () {
      jQuery('#mvp-resumen').html('No se pudo cargar el historial del producto.');
      jQuery('#mvp-tbody').html('<tr><td colspan="10" class="text-center text-danger">Error de red</td></tr>');
      mvpMsg('Error de red', 'danger');
    });
  }

  jQuery(document).on('click', '.btn-ver-ventas-producto', function () {
    var id = parseInt(jQuery(this).data('id') || 0, 10);
    var nombre = jQuery(this).data('nombre') || '';
    if (!id) return;
    jQuery('#modal-ventas-producto').modal('show');
    mvpCargar(id, nombre);
  });
})();
</script>
<script>
(function () {
  var mpcIdProducto = 0;
  var mpcClientesCache = [];

  function mpcMsg(txt, tipo) {
    var $m = jQuery('#mpc-msg');
    $m.html('<span class="text-' + (tipo || 'success') + '">' + txt + '</span>');
    if (tipo !== 'danger') setTimeout(function () { $m.html(''); }, 3000);
  }

  function mpcEsc(str) {
    return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function mpcRenderTabla(precios) {
    if (!precios.length) {
      jQuery('#mpc-tbody').html('<tr><td colspan="5" class="text-center text-muted">Sin precios especiales asignados</td></tr>');
      return;
    }
    var html = '';
    jQuery.each(precios, function (_, p) {
      html += '<tr data-id="' + p.idPrecioCliente + '">'
        + '<td>' + mpcEsc(p.nombreCliente) + '</td>'
        + '<td>' + (p.precio !== null && p.precio !== '' ? '$' + parseFloat(p.precio).toFixed(2) : '<span class="text-muted">—</span>') + '</td>'
        + '<td>' + (parseFloat(p.descuentoPct || 0) > 0 ? parseFloat(p.descuentoPct).toFixed(2) + '%' : '—') + '</td>'
        + '<td><small>' + mpcEsc(p.notas || '') + '</small></td>'
        + '<td class="text-center">'
        + '<button class="btn btn-xs btn-outline-primary mr-1 mpc-btn-editar" data-cliente="' + p.idCliente + '" data-precio="' + (p.precio || '') + '" data-descuento="' + (p.descuentoPct || 0) + '" data-notas="' + mpcEsc(p.notas || '') + '" title="Editar"><i class="fas fa-pen"></i></button>'
        + '<button class="btn btn-xs btn-outline-danger mpc-btn-borrar" data-precio-id="' + p.idPrecioCliente + '" title="Borrar"><i class="fas fa-trash"></i></button>'
        + '</td></tr>';
    });
    jQuery('#mpc-tbody').html(html);
  }

  function mpcCargar(idProducto, nombreProducto) {
    mpcIdProducto = idProducto;
    jQuery('#mpc-nombre-producto').text(nombreProducto);
    jQuery('#mpc-tbody').html('<tr><td colspan="5" class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</td></tr>');
    jQuery('#mpc-referencia').html('');
    jQuery('#mpc-select-cliente').html('<option value="">Seleccionar cliente...</option>');
    jQuery('#mpc-msg').html('');

    jQuery.get('ajax_precios_cliente.php', { accion: 'cargar_producto', idProducto: idProducto }, function (data) {
      if (!data.ok) {
        mpcMsg('Error: ' + (data.msg || 'Error desconocido'), 'danger');
        return;
      }

      if (data.producto) {
        jQuery('#mpc-referencia').html(
          '<strong>Precio minorista:</strong> $' + parseFloat(data.producto.precio || 0).toFixed(2)
          + ' &nbsp;|&nbsp; <strong>Mayorista:</strong> $' + parseFloat(data.producto.precioMayorista || 0).toFixed(2)
        );
      }

      mpcClientesCache = data.clientes || [];
      var opts = '';
      jQuery.each(mpcClientesCache, function (_, c) {
        opts += '<option value="' + c.idCliente + '">' + mpcEsc(c.nombre) + '</option>';
      });
      jQuery('#mpc-select-cliente').html(opts || '<option value="">Sin clientes</option>');
      jQuery('#mpc-buscar-cliente').val('');
      mpcRenderTabla(data.precios || []);
    }, 'json').fail(function () {
      mpcMsg('Error de red', 'danger');
    });
  }

  jQuery('#mpc-buscar-cliente').on('input', function () {
    var q = jQuery(this).val().toLowerCase().trim();
    var $sel = jQuery('#mpc-select-cliente');
    $sel.empty();
    var lista = q === '' ? mpcClientesCache : mpcClientesCache.filter(function (c) {
      return c.nombre.toLowerCase().indexOf(q) !== -1;
    });
    if (!lista.length) {
      $sel.append('<option value="">Sin resultados</option>');
      return;
    }
    jQuery.each(lista, function (_, c) {
      $sel.append('<option value="' + c.idCliente + '">' + mpcEsc(c.nombre) + '</option>');
    });
  });

  jQuery(document).on('click', '.btn-precio-cliente', function () {
    var id = jQuery(this).data('id');
    var nombre = jQuery(this).data('nombre');
    jQuery('#mpc-select-cliente').val('');
    jQuery('#mpc-precio').val('');
    jQuery('#mpc-descuento').val('0');
    jQuery('#mpc-notas').val('');
    jQuery('#modal-precio-cliente').modal('show');
    mpcCargar(id, nombre);
  });

  jQuery('#mpc-btn-guardar').on('click', function (e) {
    e.preventDefault();
    var idCliente = jQuery('#mpc-select-cliente').val();
    if (!idCliente) {
      mpcMsg('Seleccioná un cliente', 'warning');
      return;
    }
    var precio = jQuery('#mpc-precio').val();
    var descuento = jQuery('#mpc-descuento').val() || 0;
    var notas = jQuery('#mpc-notas').val();

    jQuery('#mpc-btn-guardar').prop('disabled', true);
    jQuery.post('ajax_precios_cliente.php', {
      accion: 'guardar',
      idProducto: mpcIdProducto,
      idCliente: idCliente,
      precio: precio,
      descuentoPct: descuento,
      notas: notas
    }, function (data) {
      jQuery('#mpc-btn-guardar').prop('disabled', false);
      if (!data.ok) {
        mpcMsg('Error: ' + (data.msg || '?'), 'danger');
        return;
      }
      mpcMsg('Guardado correctamente');
      jQuery('#mpc-select-cliente').val('');
      jQuery('#mpc-precio').val('');
      jQuery('#mpc-descuento').val('0');
      jQuery('#mpc-notas').val('');
      mpcCargar(mpcIdProducto, jQuery('#mpc-nombre-producto').text());
    }, 'json').fail(function () {
      jQuery('#mpc-btn-guardar').prop('disabled', false);
      mpcMsg('Error de red', 'danger');
    });
  });

  jQuery(document).on('click', '.mpc-btn-editar', function () {
    jQuery('#mpc-select-cliente').val(jQuery(this).data('cliente'));
    jQuery('#mpc-precio').val(jQuery(this).data('precio'));
    jQuery('#mpc-descuento').val(jQuery(this).data('descuento'));
    jQuery('#mpc-notas').val(jQuery(this).data('notas'));
  });

  jQuery(document).on('click', '.mpc-btn-borrar', function () {
    var idPrecioCliente = jQuery(this).data('precio-id');
    if (!confirm('¿Eliminar este precio especial?')) return;
    jQuery.post('ajax_precios_cliente.php', { accion: 'borrar', idPrecioCliente: idPrecioCliente }, function (data) {
      if (!data.ok) {
        mpcMsg('Error al borrar', 'danger');
        return;
      }
      mpcMsg('Eliminado');
      mpcCargar(mpcIdProducto, jQuery('#mpc-nombre-producto').text());
    }, 'json');
  });
})();
</script>
<script>
(function () {
  var mppIdProducto = 0;
  var mppProveedoresCache = [];

  function mppMsg(txt, tipo) {
    var $m = jQuery('#mpp-msg');
    $m.html('<span class="text-' + (tipo || 'success') + '">' + txt + '</span>');
    if (tipo !== 'danger') setTimeout(function () { $m.html(''); }, 3000);
  }

  function mppEsc(str) {
    return String(str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function mppRenderSelect(q) {
    var $sel = jQuery('#mpp-select-proveedor');
    $sel.empty();
    var lista = q === '' ? mppProveedoresCache : mppProveedoresCache.filter(function (p) {
      return p.nombre.toLowerCase().indexOf(q) !== -1;
    });
    if (!lista.length) {
      $sel.append('<option value="">Sin resultados</option>');
      return;
    }
    jQuery.each(lista, function (_, p) {
      $sel.append('<option value="' + p.idProveedor + '">' + mppEsc(p.nombre) + '</option>');
    });
  }

  function mppRenderTabla(precios) {
    if (!precios.length) {
      jQuery('#mpp-tbody').html('<tr><td colspan="6" class="text-center text-muted">Sin precios de costo asignados</td></tr>');
      return;
    }
    var html = '';
    jQuery.each(precios, function (_, p) {
      html += '<tr data-id="' + p.idPrecioProveedor + '">'
        + '<td>' + mppEsc(p.nombreProveedor) + '</td>'
        + '<td><strong>$' + parseFloat(p.precio || 0).toFixed(2) + '</strong></td>'
        + '<td>' + (p.precioUsd !== null && p.precioUsd !== '' ? 'USD ' + parseFloat(p.precioUsd).toFixed(2) : '<span class="text-muted">—</span>') + '</td>'
        + '<td><small>' + mppEsc(p.notas || '') + '</small></td>'
        + '<td><small>' + mppEsc(p.fechaModificacion || '') + '</small></td>'
        + '<td class="text-center">'
        + '<button class="btn btn-xs btn-outline-primary mr-1 mpp-btn-editar" data-proveedor="' + p.idProveedor + '" data-precio="' + (p.precio || '') + '" data-precio-usd="' + (p.precioUsd || '') + '" data-notas="' + mppEsc(p.notas || '') + '" title="Editar"><i class="fas fa-pen"></i></button>'
        + '<button class="btn btn-xs btn-outline-danger mpp-btn-borrar" data-precio-id="' + p.idPrecioProveedor + '" title="Borrar"><i class="fas fa-trash"></i></button>'
        + '</td></tr>';
    });
    jQuery('#mpp-tbody').html(html);
  }

  function mppCargar(idProducto, nombreProducto) {
    mppIdProducto = idProducto;
    jQuery('#mpp-nombre-producto').text(nombreProducto);
    jQuery('#mpp-tbody').html('<tr><td colspan="6" class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</td></tr>');
    jQuery('#mpp-referencia').html('');
    jQuery('#mpp-select-proveedor').html('<option value="">Seleccionar...</option>');
    jQuery('#mpp-msg').html('');

    jQuery.get('ajax_precios_proveedor.php', { accion: 'cargar_producto', idProducto: idProducto }, function (data) {
      if (!data.ok) {
        mppMsg('Error: ' + (data.msg || 'Error desconocido'), 'danger');
        return;
      }

      if (data.producto) {
        jQuery('#mpp-referencia').html(
          '<strong>Precio minorista:</strong> $' + parseFloat(data.producto.precio || 0).toFixed(2)
          + ' &nbsp;|&nbsp; <strong>Mayorista:</strong> $' + parseFloat(data.producto.precioMayorista || 0).toFixed(2)
          + ' &nbsp;|&nbsp; <strong>Costo actual:</strong> $' + parseFloat(data.producto.precioCosto || 0).toFixed(2)
        );
      }

      mppProveedoresCache = data.proveedores || [];
      mppRenderSelect('');
      jQuery('#mpp-buscar-proveedor').val('');
      mppRenderTabla(data.precios || []);
    }, 'json').fail(function () {
      mppMsg('Error de red', 'danger');
    });
  }

  jQuery('#mpp-buscar-proveedor').on('input', function () {
    mppRenderSelect(jQuery(this).val().toLowerCase().trim());
  });

  jQuery(document).on('click', '.btn-precio-proveedor', function () {
    var id = jQuery(this).data('id');
    var nombre = jQuery(this).data('nombre');
    jQuery('#mpp-select-proveedor').val('');
    jQuery('#mpp-precio').val('');
    jQuery('#mpp-precio-usd').val('');
    jQuery('#mpp-notas').val('');
    jQuery('#modal-precio-proveedor').modal('show');
    mppCargar(id, nombre);
  });

  jQuery('#mpp-btn-guardar').on('click', function (e) {
    e.preventDefault();
    var idProveedor = jQuery('#mpp-select-proveedor').val();
    if (!idProveedor) {
      mppMsg('Seleccioná un proveedor', 'warning');
      return;
    }
    var precio = jQuery('#mpp-precio').val();
    if (!precio || parseFloat(precio) <= 0) {
      mppMsg('El precio $ es obligatorio', 'warning');
      return;
    }
    var precioUsd = jQuery('#mpp-precio-usd').val();
    var notas = jQuery('#mpp-notas').val();

    jQuery('#mpp-btn-guardar').prop('disabled', true);
    jQuery.post('ajax_precios_proveedor.php', {
      accion: 'guardar_costo',
      idProducto: mppIdProducto,
      idProveedor: idProveedor,
      precio: precio,
      precioUsd: precioUsd,
      notas: notas
    }, function (data) {
      jQuery('#mpp-btn-guardar').prop('disabled', false);
      if (!data.ok) {
        mppMsg('Error: ' + (data.msg || '?'), 'danger');
        return;
      }
      mppMsg('Guardado. Precio costo del producto actualizado.');
      jQuery('#mpp-select-proveedor').val('');
      jQuery('#mpp-precio').val('');
      jQuery('#mpp-precio-usd').val('');
      jQuery('#mpp-notas').val('');
      mppCargar(mppIdProducto, jQuery('#mpp-nombre-producto').text());
    }, 'json').fail(function () {
      jQuery('#mpp-btn-guardar').prop('disabled', false);
      mppMsg('Error de red', 'danger');
    });
  });

  jQuery(document).on('click', '.mpp-btn-editar', function () {
    jQuery('#mpp-select-proveedor').val(jQuery(this).data('proveedor'));
    jQuery('#mpp-precio').val(jQuery(this).data('precio'));
    jQuery('#mpp-precio-usd').val(jQuery(this).data('precio-usd'));
    jQuery('#mpp-notas').val(jQuery(this).data('notas'));
  });

  jQuery(document).on('click', '.mpp-btn-borrar', function () {
    var idPrecioProveedor = jQuery(this).data('precio-id');
    if (!confirm('¿Eliminar este precio de costo?')) return;
    jQuery.post('ajax_precios_proveedor.php', { accion: 'borrar_costo', idPrecioProveedor: idPrecioProveedor }, function (data) {
      if (!data.ok) {
        mppMsg('Error al borrar', 'danger');
        return;
      }
      mppMsg('Eliminado');
      mppCargar(mppIdProducto, jQuery('#mpp-nombre-producto').text());
    }, 'json');
  });
})();
</script>
<script>
jQuery.fn.DataTable.ext.type.search.string = function ( data ) {
    return ! data ?
        '' :
        typeof data === 'string' ?
            data
                .replace( /έ/g, 'ε')
                .replace( /ύ/g, 'υ')
                .replace( /ό/g, 'ο')
                .replace( /ώ/g, 'ω')
                .replace( /ά/g, 'α')
                .replace( /ί/g, 'ι')
                .replace( /ή/g, 'η')
                .replace( /\n/g, ' ' )
                .replace( /[áÁ]/g, 'a' )
                .replace( /[éÉ]/g, 'e' )
                .replace( /[íÍ]/g, 'i' )
                .replace( /[óÓ]/g, 'o' )
                .replace( /[úÚ]/g, 'u' )
                .replace( /ê/g, 'e' )
                .replace( /î/g, 'i' )
                .replace( /ô/g, 'o' )
                .replace( /è/g, 'e' )
                .replace( /ï/g, 'i' )
                .replace( /ü/g, 'u' )
                .replace( /ã/g, 'a' )
                .replace( /õ/g, 'o' )
                .replace( /ç/g, 'c' )
                .replace( /ì/g, 'i' ) :
            data;
};

  jQuery(document).ready(function() {
      var table = jQuery('#example1').DataTable({
        processing: true,
        serverSide: true,
        stateSave: true,
        pageLength: 25,
        order: [[2, 'asc']],
        ajax: {
          url: './ctrl/ctrl_productos.php',
          type: 'POST',
          data: function(d){
            d.datatable_productos = 1;
          }
        },
        columnDefs: [
          { targets: [0,6,7,8,9,10], orderable: false, searchable: false },
          { targets: [0,5,6,7,8,9], className: 'text-center' }
        ],
      });

      if (jQuery.fn.dataTable && jQuery.fn.dataTable.Responsive) {
        new jQuery.fn.dataTable.Responsive(table);
      }
 
      // Remove accented character from search input as well
      jQuery('#example1_filter input').keyup( function () {
        table
          .search(
            jQuery.fn.DataTable.ext.type.search.string( this.value )
          )
          .draw();
      } );
      
      // Activar tooltips de Bootstrap
      jQuery('[data-toggle="tooltip"]').tooltip();

      jQuery('#example1').on('draw.dt', function() {
        jQuery('[data-toggle="tooltip"]').tooltip();
      });

      function renderEstadoFila($row, estado) {
        const id = parseInt(estado.idProducto || 0, 10);
        const activo = parseInt(estado.activo || 0, 10) === 1;
        const tienda = parseInt(estado.tienda || 0, 10) === 1;
        const destacado = parseInt(estado.destacado || 0, 10) === 1;

        const btnActivo = activo
          ? `<button type="button" class="btn btn-sm btn-success js-prod-action" data-action="activo" data-value="0" data-id="${id}" title="Activo - Click para desactivar"><i class="fas fa-check-circle"></i></button>`
          : `<button type="button" class="btn btn-sm btn-outline-secondary js-prod-action" data-action="activo" data-value="1" data-id="${id}" title="Inactivo - Click para activar"><i class="fas fa-times-circle"></i></button>`;

        const btnTienda = tienda
          ? `<button type="button" class="btn btn-sm btn-info js-prod-action" data-action="tienda" data-value="0" data-id="${id}" title="En tienda - Click para ocultar"><i class="fas fa-store"></i></button>`
          : `<button type="button" class="btn btn-sm btn-outline-secondary js-prod-action" data-action="tienda" data-value="1" data-id="${id}" title="No visible - Click para mostrar"><i class="fas fa-store-slash"></i></button>`;

        const btnDestacado = !tienda
          ? `<span class='text-muted'>-</span>`
          : (destacado
            ? `<button type="button" class="btn btn-sm btn-warning js-prod-action" data-action="destacado" data-value="0" data-id="${id}" title="Destacado - Click para quitar"><i class="fas fa-star"></i></button>`
            : `<button type="button" class="btn btn-sm btn-outline-warning js-prod-action" data-action="destacado" data-value="1" data-id="${id}" title="No destacado - Click para destacar"><i class="far fa-star"></i></button>`);

        const $cells = $row.children('td');
        if ($cells.length >= 11) {
          jQuery($cells[7]).html('<div class="col-ajax-activo">' + btnActivo + '</div>');
          jQuery($cells[8]).html('<div class="col-ajax-destacado">' + btnDestacado + '</div>');
          jQuery($cells[9]).html('<div class="col-ajax-tienda">' + btnTienda + '</div>');
        } else {
          $row.find('.col-ajax-activo').html(btnActivo);
          $row.find('.col-ajax-destacado').html(btnDestacado);
          $row.find('.col-ajax-tienda').html(btnTienda);
        }
      }

      function accionProductoAjax($btn) {
        const idProducto = parseInt($btn.data('id') || 0, 10);
        const accion = String($btn.data('action') || '');
        const valor = parseInt($btn.data('value') || 0, 10);
        if (!idProducto || !accion) return;

        let $row = $btn.closest('tr');
        if ($row.hasClass('child')) {
          $row = $row.prev();
        }
        $btn.prop('disabled', true);

        jQuery.ajax({
          url: './ctrl/ctrl_productos.php',
          method: 'POST',
          dataType: 'json',
          data: { accion, idProducto, valor },
          success: function(resp) {
            if (resp && resp.ok && resp.estado) {
              renderEstadoFila($row, resp.estado);
              if (!$row || !$row.length) {
                table.ajax.reload(null, false);
              }
            } else {
              Swal.fire('Error', (resp && resp.error) ? resp.error : 'No se pudo aplicar la acción', 'error');
              $btn.prop('disabled', false);
            }
          },
          error: function() {
            Swal.fire('Error', 'Fallo de conexión al guardar cambios', 'error');
            $btn.prop('disabled', false);
          }
        });
      }

      jQuery('#example1 tbody').on('click', '.js-prod-action', function() {
        accionProductoAjax(jQuery(this));
      });
  } );



  function updatePrecioMinoristaProducto(idProducto, precio){
    var parametros = { updatePrecioMinorista: idProducto, precio: precio };
    jQuery.post("./ctrl/ctrl_productos.php", parametros, function(data){
      if (String(data) === '1') {
        Swal.fire('Actualizado', 'Precio minorista (tienda online) actualizado', 'success');
      }
    });
  }

  function updatePrecioProducto(idProducto, precioMayorista){

var parametros={"updatePrecioProducto" : idProducto, "precioMayorista": precioMayorista}; 
  jQuery.post("./ctrl/ctrl_productos.php",
 parametros,
  function(data, status){
   console.log(data)
    if (data==1) {
    
  Swal.fire('Actualizado con exito', 'Producto actualizado con exito', 'success');
      }
  });
} 

 function updatePrecioProductoUsd(idProducto, precioUsdMayorista){

var parametros={"updatePrecioProducto" : idProducto, "precioUsdMayorista": precioUsdMayorista}; 
  jQuery.post("./ctrl/ctrl_productos.php",
 parametros,
  function(data, status){
   console.log(data)
    if (data==1) {
    
  Swal.fire('Actualizado con exito', 'Producto actualizado con exito', 'success');
      }
  });
}
</script>
<script type="text/javascript">
  function subir(){
jQuery('form#myForm').submit();

  }
</script>

<script type="text/javascript">

//esto es para que al apretar tab pase desde un txtPrecio a otro
// Selecciona todos los elementos <input> dentro del formulario
const inputs = document.querySelectorAll('.txtPrecio');

// Itera sobre cada <input> para agregar el listener
inputs.forEach(input => {
    input.addEventListener('keydown', function(e) {
        if (e.key === 'Tab') {
const inputs = document.querySelectorAll('.txtPrecio');
            e.preventDefault(); // Evita el comportamiento por defecto del Tab
            // Obtiene el siguiente <input> basado en el orden en el que aparecen en el HTML
            const nextIndex = Array.prototype.indexOf.call(inputs, input) + 1;
            console.log(nextIndex)
            if (nextIndex < inputs.length) {
              console.log(inputs[nextIndex] )
                inputs[nextIndex].focus(); // Cambia el foco al siguiente campo
            } else {
                inputs[0].focus(); // Si es el último campo, vuelve al primero
            }
        }
    });
});





</script>