<?php include('includes.php');

asegurarEstructuraStockUbicaciones();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'transferir_stock') {
    $resultadoTransferencia = transferirStockEntreUbicaciones(
        $_POST['idProducto'] ?? 0,
        $_POST['idUbicacionOrigen'] ?? 0,
        $_POST['idUbicacionDestino'] ?? 0,
        $_POST['cantidad'] ?? 0,
        $_SESSION['login']['idUsuario'] ?? 0,
        $_POST['detalle'] ?? '',
        $_POST['idProductoStock'] ?? null
    );

    if ($resultadoTransferencia['exito']) {
        alertar($resultadoTransferencia['mensaje'], 'success');
        redireccionarLento('pasaje_stock_sucursales');
        exit();
    }

    alertarNew('Error', $resultadoTransferencia['mensaje'], 'danger');
}

$productos = array_values(array_filter(getAllProductos(), function ($producto) {
    return isset($producto['activo']) && (int)$producto['activo'] === 1;
}));

usort($productos, function ($a, $b) {
    return strcasecmp($a['nombre'] ?? '', $b['nombre'] ?? '');
});

$ubicaciones = getUbicacionesStock();
$resumenUbicaciones = getResumenIngresadoPorUbicacion();
$transferenciasRecientes = getTransferenciasMercaderiaRecientes(20);
?>
<div class="content-wrapper">
  <div class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="m-0">Pasaje de stock entre sucursales y depósitos</h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="index">Inicio</a></li>
            <li class="breadcrumb-item active">Pasaje de stock</li>
          </ol>
        </div>
      </div>
    </div>
  </div>

  <section class="content">
    <div class="container-fluid">
      <div class="row">
        <div class="col-lg-7">
          <div class="card card-primary">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-exchange-alt mr-2"></i>Transferir stock</h3>
            </div>
            <form method="post" id="formTransferencia">
              <input type="hidden" name="accion" value="transferir_stock">
              <div class="card-body">
                <div class="alert alert-info mb-3">
                  Para productos con stock por pieza, el pasaje mueve una pieza específica entre ubicaciones.
                </div>
                <div class="form-group">
                  <label>Producto</label>
                  <select class="form-control" name="idProducto" id="idProducto" required>
                    <option value="">Seleccionar producto</option>
                    <?php foreach ($productos as $producto): ?>
                      <option value="<?=$producto['idProducto']?>" data-stock-pieza="<?=!empty($producto['stockPieza']) ? 1 : 0?>">
                        <?=$producto['nombre']?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                  <small id="ayudaProductoTransferencia" class="form-text text-muted">Elegí el origen y destino para mover mercadería.</small>
                </div>

                <div class="form-group">
                  <label>Ubicación origen</label>
                  <select class="form-control" name="idUbicacionOrigen" id="idUbicacionOrigen" required>
                    <option value="">Seleccionar origen</option>
                    <?php foreach ($ubicaciones as $ubicacion): ?>
                      <option value="<?=$ubicacion['idUbicacion']?>"><?=ucfirst($ubicacion['tipo'])?> - <?=$ubicacion['nombre']?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="form-group">
                  <label>Ubicación destino</label>
                  <select class="form-control" name="idUbicacionDestino" id="idUbicacionDestino" required>
                    <option value="">Seleccionar destino</option>
                    <?php foreach ($ubicaciones as $ubicacion): ?>
                      <option value="<?=$ubicacion['idUbicacion']?>"><?=ucfirst($ubicacion['tipo'])?> - <?=$ubicacion['nombre']?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="form-group d-none" id="grupoPieza">
                  <label>Pieza a transferir</label>
                  <select class="form-control" name="idProductoStock" id="idProductoStock">
                    <option value="">Seleccionar pieza</option>
                  </select>
                  <small class="form-text text-muted" id="ayudaPiezas">Seleccioná producto y origen para cargar piezas disponibles.</small>
                </div>

                <div class="form-group">
                  <label id="labelCantidadTransferencia">Cantidad a transferir</label>
                  <input type="number" step="0.001" min="0.001" class="form-control" name="cantidad" id="cantidad" required>
                </div>

                <div class="form-group">
                  <label>Detalle</label>
                  <textarea class="form-control" rows="3" name="detalle" placeholder="Ej: reposición sucursal centro, pedido interno, ajuste logístico"></textarea>
                </div>
              </div>

              <div class="card-footer">
                <button type="submit" class="btn btn-primary" id="btnTransferir"><i class="fas fa-save"></i> Guardar pasaje</button>
              </div>
            </form>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-map-marker-alt mr-2"></i>Stock cargado por ubicación</h3>
            </div>
            <div class="card-body table-responsive p-0">
              <table class="table table-hover text-nowrap mb-0">
                <thead>
                  <tr>
                    <th>Tipo</th>
                    <th>Nombre</th>
                    <th>Productos</th>
                    <th>Cantidad</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($resumenUbicaciones)): ?>
                    <tr><td colspan="4" class="text-center text-muted">No hay stock por ubicación para mostrar.</td></tr>
                  <?php else: ?>
                    <?php foreach ($resumenUbicaciones as $fila): ?>
                      <tr>
                        <td><?=ucfirst($fila['tipo'])?></td>
                        <td><?=$fila['nombre']?></td>
                        <td><?=intval($fila['productos'])?></td>
                        <td><?=number_format((float)($fila['cantidadTotal'] ?? 0), 3, ',', '.')?></td>
                      </tr>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <div class="row">
        <div class="col-12">
          <div class="card">
            <div class="card-header">
              <h3 class="card-title"><i class="fas fa-history mr-2"></i>Últimos pasajes</h3>
            </div>
            <div class="card-body table-responsive p-0">
              <table class="table table-striped table-hover mb-0">
                <thead>
                  <tr>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th>Origen</th>
                    <th>Destino</th>
                    <th>Tipo</th>
                    <th>Cantidad</th>
                    <th>Usuario</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if (empty($transferenciasRecientes)): ?>
                    <tr><td colspan="7" class="text-center text-muted">Todavía no se registraron pasajes.</td></tr>
                  <?php else: ?>
                    <?php foreach ($transferenciasRecientes as $mov): ?>
                      <tr>
                        <td><?=date('d/m/Y H:i', strtotime($mov['fechaAlta']))?></td>
                        <td><?=$mov['producto']?></td>
                        <td><?=ucfirst($mov['origenTipo'])?> - <?=$mov['origenNombre']?></td>
                        <td><?=ucfirst($mov['destinoTipo'])?> - <?=$mov['destinoNombre']?></td>
                        <td><?=ucfirst($mov['tipoStock'])?></td>
                        <td><?=number_format((float)$mov['cantidad'], 3, ',', '.')?></td>
                        <td><?=$mov['usuarioNombre']?></td>
                      </tr>
                      <?php if (!empty($mov['detalle'])): ?>
                        <tr>
                          <td colspan="7" class="text-muted small py-1 px-3"><?=$mov['detalle']?></td>
                        </tr>
                      <?php endif; ?>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</div>
<?php include('inc/footer.php'); ?>
<script>
function productoUsaPieza() {
  var opcion = $('#idProducto option:selected');
  return Number(opcion.data('stock-pieza') || 0) === 1;
}

function resetPiezas() {
  $('#idProductoStock').html('<option value="">Seleccionar pieza</option>');
}

function cargarPiezasDisponibles() {
  var idProducto = $('#idProducto').val();
  var idUbicacionOrigen = $('#idUbicacionOrigen').val();

  if (!productoUsaPieza()) {
    return;
  }

  if (!idProducto || !idUbicacionOrigen) {
    resetPiezas();
    $('#ayudaPiezas').text('Seleccioná producto y origen para cargar piezas disponibles.');
    return;
  }

  $('#ayudaPiezas').text('Cargando piezas disponibles...');

  $.getJSON('ajax_stock_ubicacion_piezas', { idProducto: idProducto, idUbicacion: idUbicacionOrigen })
    .done(function(resp) {
      resetPiezas();
      if (!resp || !resp.ok) {
        $('#ayudaPiezas').text('No se pudieron obtener piezas para esta ubicación.');
        return;
      }

      if (!resp.piezas || resp.piezas.length === 0) {
        $('#ayudaPiezas').text('No hay piezas disponibles para transferir en la ubicación de origen.');
        return;
      }

      resp.piezas.forEach(function(pieza) {
        var detalle = pieza.detalle ? (' - ' + pieza.detalle) : '';
        var texto = '#' + pieza.idProductoStock + ' | ' + Number(pieza.unidades).toFixed(3) + detalle;
        var option = $('<option></option>')
          .val(pieza.idProductoStock)
          .attr('data-unidades', pieza.unidades)
          .text(texto);
        $('#idProductoStock').append(option);
      });

      $('#ayudaPiezas').text('Seleccioná una pieza para completar la transferencia.');
      $('#idProductoStock').trigger('change');
    })
    .fail(function() {
      $('#ayudaPiezas').text('Error al consultar piezas disponibles.');
    });
}

function actualizarFormularioTransferencia() {
  var usaPieza = productoUsaPieza();

  if (usaPieza) {
    $('#grupoPieza').removeClass('d-none');
    $('#labelCantidadTransferencia').text('Cantidad (automática por pieza)');
    $('#cantidad').prop('readonly', true);
    $('#ayudaProductoTransferencia').text('Este producto trabaja por pieza: se transfiere una pieza puntual del origen al destino.');
    cargarPiezasDisponibles();
  } else {
    $('#grupoPieza').addClass('d-none');
    $('#labelCantidadTransferencia').text('Cantidad a transferir');
    $('#cantidad').prop('readonly', false).val('');
    $('#idProductoStock').val('');
    $('#ayudaProductoTransferencia').text('Para stock normal se descuenta en origen y acredita en destino por la cantidad indicada.');
  }
}

$('#idProducto, #idUbicacionOrigen').on('change', function() {
  actualizarFormularioTransferencia();
});

$('#idProductoStock').on('change', function() {
  if (!productoUsaPieza()) {
    return;
  }
  var unidades = $('#idProductoStock option:selected').data('unidades');
  if (typeof unidades !== 'undefined' && unidades !== null && unidades !== '') {
    $('#cantidad').val(Number(unidades).toFixed(3));
  } else {
    $('#cantidad').val('');
  }
});

$('#formTransferencia').on('submit', function(e) {
  var origen = $('#idUbicacionOrigen').val();
  var destino = $('#idUbicacionDestino').val();
  if (origen && destino && origen === destino) {
    e.preventDefault();
    alert('Origen y destino no pueden ser la misma ubicación.');
    return;
  }

  if (productoUsaPieza() && !$('#idProductoStock').val()) {
    e.preventDefault();
    alert('Seleccioná una pieza para transferir.');
  }
});

actualizarFormularioTransferencia();
</script>