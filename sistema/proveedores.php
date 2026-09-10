<?php include('includes.php');

// Estadísticas
$totalProveedores = consultar([], 'SELECT COUNT(*) as total FROM proveedores')[0]['total'] ?? 0;
$totalActivos     = consultar([], 'SELECT COUNT(*) as total FROM proveedores WHERE activo = 1')[0]['total'] ?? 0;

?>
  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-truck"></i> Gestión de Proveedores</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="index">Inicio</a></li>
              <li class="breadcrumb-item active">Proveedores</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <section class="content">
      <div class="container-fluid">

        <!-- Estadísticas -->
        <div class="row mb-3">
          <div class="col-lg-4 col-6">
            <div class="small-box bg-olive">
              <div class="inner">
                <h3><?= $totalProveedores ?></h3>
                <p>Total Proveedores</p>
              </div>
              <div class="icon"><i class="fas fa-truck"></i></div>
            </div>
          </div>
          <div class="col-lg-4 col-6">
            <div class="small-box bg-success">
              <div class="inner">
                <h3><?= $totalActivos ?></h3>
                <p>Activos</p>
              </div>
              <div class="icon"><i class="fas fa-check-circle"></i></div>
            </div>
          </div>
          <div class="col-lg-4 col-6">
            <div class="small-box bg-secondary">
              <div class="inner">
                <h3 style="color:white;"><?= $totalProveedores - $totalActivos ?></h3>
                <p style="color:white;">Inactivos</p>
              </div>
              <div class="icon"><i class="fas fa-ban"></i></div>
            </div>
          </div>
        </div>

        <!-- Tabla -->
        <div class="row">
          <div class="col-12">
            <div class="card card-olive card-outline">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-list"></i> Listado de Proveedores</h3>
                <div class="card-tools">
                  <a class="btn btn-success btn-sm" href="proveedor_alta">
                    <i class="fas fa-plus"></i> Nuevo Proveedor
                  </a>
                  <?php if ((int)($_SESSION['login']['rol'] ?? 0) === 22) { ?>
                  <a class="btn btn-warning btn-sm" href="ctacte_proveedor_saldo_inicial">
                    <i class="fas fa-balance-scale"></i> Saldo inicial cta. cte.
                  </a>
                  <?php } ?>
                </div>
              </div>
              <div class="card-body">
                <table id="tablaProveedoresListado" class="table table-sm table-bordered table-hover table-striped">
                  <thead class="thead-dark">
                    <tr>
                      <th><i class="fas fa-hashtag"></i> ID</th>
                      <th><i class="fas fa-building"></i> Nombre / Razón Social</th>
                      <th><i class="fas fa-user"></i> Contacto</th>
                      <th><i class="fas fa-phone"></i> Teléfono</th>
                      <th><i class="fas fa-envelope"></i> Email</th>
                      <th><i class="fas fa-id-card"></i> CUIT</th>
                      <th><i class="fas fa-tag"></i> Estado</th>
                      <th><i class="fas fa-balance-scale"></i> Saldo Cta Cte</th>
                      <th><i class="fas fa-cogs"></i> Acciones</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php
                    $datos = get('proveedores');
                    foreach ($datos as $value):
                      $id = $value['idProveedor'];
                      $badge = ($value['activo'] == 1)
                        ? '<span class="badge badge-success">Activo</span>'
                        : '<span class="badge badge-secondary">Inactivo</span>';
                      $saldoProv = (float)($value['saldoCtaCte'] ?? 0);
                      if ($value['ctaCte'] != 1) {
                        $saldoProvHtml  = '<span class="text-muted">—</span>';
                        $saldoProvOrder = 0;
                      } elseif ($saldoProv > 0) {
                        $saldoProvHtml  = '<span class="text-success font-weight-bold">' . fmtSaldoProveedorPantalla($saldoProv) . '</span>';
                        $saldoProvOrder = $saldoProv;
                      } elseif ($saldoProv < 0) {
                        $saldoProvHtml  = '<span class="text-danger font-weight-bold">' . fmtSaldoProveedorPantalla($saldoProv) . '</span>';
                        $saldoProvOrder = $saldoProv;
                      } else {
                        $saldoProvHtml  = '<span class="text-muted">$0</span>';
                        $saldoProvOrder = 0;
                      }
                    ?>
                    <tr>
                      <td data-order="<?= $id ?>"><small class="text-muted">#<?= $id ?></small></td>
                      <td><strong><?= htmlspecialchars($value['nombre']) ?></strong></td>
                      <td><?= htmlspecialchars($value['contacto'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($value['telefono'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($value['email'] ?? '-') ?></td>
                      <td><?= htmlspecialchars($value['cuit'] ?? '-') ?></td>
                      <td><?= $badge ?></td>
                      <td data-order="<?= $saldoProvOrder ?>"><?= $saldoProvHtml ?></td>
                      <td>
                        <a class="btn btn-info btn-sm" href="proveedor?idProveedor=<?= $id ?>" title="Ver / Editar">
                          <i class="fas fa-eye"></i>
                        </a>
                        <button type="button"
                                class="btn btn-warning btn-sm btn-ver-movimientos-proveedor"
                                data-id="<?= $id ?>"
                                data-nombre="<?= htmlspecialchars($value['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                title="Últimos movimientos">
                          <i class="fas fa-history"></i>
                        </button>
                      </td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

      </div><!-- /.container-fluid -->
    </section>
  </div>

<div class="modal fade" id="modal-movimientos-proveedor" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header bg-warning">
        <h5 class="modal-title"><i class="fas fa-history"></i> Últimos movimientos de <span id="mmp-nombre-proveedor"></span></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div id="mmp-resumen" class="mb-3 text-muted">Cargando movimientos...</div>
        <div id="mmp-msg" class="small mb-2"></div>
        <div class="table-responsive">
          <table class="table table-sm table-bordered table-hover mb-0">
            <thead class="thead-dark">
              <tr>
                <th>#</th>
                <th>Fecha</th>
                <th>Tipo</th>
                <th class="text-danger">Ingresos</th>
                <th class="text-success">Pagos</th>
                <th>Concepto</th>
                <th>Detalle</th>
              </tr>
            </thead>
            <tbody id="mmp-tbody">
              <tr><td colspan="7" class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer justify-content-between">
        <a href="#" id="mmp-link-cta" class="btn btn-outline-warning" target="_blank" rel="noopener"><i class="fas fa-file-invoice-dollar"></i> Abrir cuenta corriente</a>
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modal-lote-proveedor" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-xl" role="document">
    <div class="modal-content">
      <div class="modal-header bg-primary">
        <h5 class="modal-title"><i class="fas fa-box-open"></i> Detalle de ingreso <span id="mlp-titulo-lote"></span></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div id="mlp-resumen" class="mb-3 text-muted">Seleccione un movimiento con lote.</div>
        <div id="mlp-msg" class="small mb-2"></div>
        <div class="table-responsive">
          <table class="table table-sm table-bordered table-striped mb-0">
            <thead class="thead-dark">
              <tr>
                <th>Producto</th>
                <th>Código</th>
                <th class="text-right">Balanza</th>
                <th class="text-right">Kg Pago (Remito)</th>
                <th class="text-right">Costo</th>
                <th class="text-right">Subtotal</th>
                <th>Fecha / Hora</th>
                <th>Ubicación</th>
              </tr>
            </thead>
            <tbody id="mlp-tbody">
              <tr><td colspan="8" class="text-center text-muted">Sin detalle cargado</td></tr>
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cerrar</button>
      </div>
    </div>
  </div>
</div>

<?php include('inc/footer.php'); ?>

<script>
$(document).ready(function () {
  $('#tablaProveedoresListado').DataTable({
    stateSave: true,
    pageLength: 100,
    lengthMenu: [[25, 50, 100, 200, -1], [25, 50, 100, 200, 'Todos']],
    order: [[0, 'asc']],
    language: { url: 'plugins/datatables-i18n/es-AR.json' },
    columnDefs: [{ orderable: false, targets: 8 }],
    dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>Brtip',
    buttons: [
      {
        extend: 'excel',
        text: '<i class="fas fa-file-excel"></i> Excel',
        className: 'btn btn-success btn-sm',
        exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7] }
      },
      {
        extend: 'pdf',
        text: '<i class="fas fa-file-pdf"></i> PDF',
        className: 'btn btn-danger btn-sm',
        exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7] }
      },
      {
        extend: 'print',
        text: '<i class="fas fa-print"></i> Imprimir',
        className: 'btn btn-info btn-sm',
        exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7] }
      }
    ]
  });
});

(function () {
  function mmpEsc(valor) {
    return String(valor == null ? '' : valor)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function mmpFmtMoney(valor) {
    var numero = Number(valor || 0);
    return '$' + numero.toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function mmpFmtSaldoProv(valor) {
    var numero = Number(valor || 0);
    var txt = Math.abs(numero).toLocaleString('es-AR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (numero < -0.009) {
      return '-$' + txt;
    }
    return '$' + txt;
  }

  function mmpFmtCantidad(valor) {
    var numero = Number(valor || 0);
    return numero.toLocaleString('es-AR', { minimumFractionDigits: 0, maximumFractionDigits: 3 });
  }

  function mmpFmtFecha(valor) {
    if (!valor) return '—';
    var fecha = new Date(String(valor).replace(' ', 'T'));
    if (isNaN(fecha.getTime())) return mmpEsc(valor);
    return fecha.toLocaleString('es-AR', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    });
  }

  function mmpBadge(tipo) {
    if (tipo === 'Ingreso mercaderia') return 'badge-danger';
    if (tipo === 'Pago proveedor') return 'badge-success';
    if (tipo === 'Ingreso y pago') return 'badge-warning';
    return 'badge-secondary';
  }

  function mmpMsg(texto, tipo) {
    var $msg = jQuery('#mmp-msg');
    $msg.html(texto ? '<span class="text-' + (tipo || 'danger') + '">' + mmpEsc(texto) + '</span>' : '');
  }

  function mlpMsg(texto, tipo) {
    var $msg = jQuery('#mlp-msg');
    $msg.html(texto ? '<span class="text-' + (tipo || 'danger') + '">' + mmpEsc(texto) + '</span>' : '');
  }

  function mmpRenderMovimientos(idProveedor, data) {
    var movimientos = Array.isArray(data.movimientos) ? data.movimientos : [];
    if (!movimientos.length) {
      jQuery('#mmp-tbody').html('<tr><td colspan="7" class="text-center text-muted">Sin movimientos</td></tr>');
      return;
    }

    var html = '';
    movimientos.forEach(function (mov) {
      var detalle = '<span class="text-muted">—</span>';
      if (mov.puede_ver_detalle && Number(mov.detalle_id || 0) > 0) {
        detalle = '<button type="button" class="btn btn-xs btn-outline-primary btn-ver-lote-proveedor" data-id-proveedor="' + Number(idProveedor || 0) + '" data-id-lote="' + Number(mov.detalle_id || 0) + '"><i class="fas fa-search"></i> Ver ingreso</button>';
      }

      html += '<tr class="' + ((Number(mov.debe || 0) > Number(mov.haber || 0)) ? 'table-danger' : ((Number(mov.haber || 0) > Number(mov.debe || 0)) ? 'table-success' : '')) + '">'
        + '<td><strong>#' + Number(mov.idMovimiento || 0) + '</strong></td>'
        + '<td>' + mmpFmtFecha(mov.fecha || '') + '</td>'
        + '<td><span class="badge ' + mmpBadge(mov.tipo_label || '') + '">' + mmpEsc(mov.tipo_label || 'Ajuste') + '</span></td>'
        + '<td class="text-right text-danger font-weight-bold">' + ((Number(mov.debe || 0) > 0) ? mmpFmtMoney(mov.debe) : '<span class="text-muted">—</span>') + '</td>'
        + '<td class="text-right text-success font-weight-bold">' + ((Number(mov.haber || 0) > 0) ? mmpFmtMoney(mov.haber) : '<span class="text-muted">—</span>') + '</td>'
        + '<td>' + mmpEsc(mov.concepto || '—') + '</td>'
        + '<td>' + detalle + '</td>'
        + '</tr>';
    });

    jQuery('#mmp-tbody').html(html);
  }

  function mlpRenderDetalle(data) {
    var items = Array.isArray(data.items) ? data.items : [];

    if (!items.length) {
      jQuery('#mlp-tbody').html('<tr><td colspan="8" class="text-center text-muted">El lote no tiene items registrados.</td></tr>');
      return;
    }

    var html = '';
    items.forEach(function (fila) {
      var producto = fila.nombreProducto || '—';
      var codigo = fila.codigoProducto || '—';
      var cantBalanza = Number(fila.cantidadBalanza || fila.cantidad || 0);
      var cantPago = Number(fila.cantidadPago || fila.cantidad || 0);
      var costo = Number(fila.precioCosto || 0);
      var subtotal = Number(fila.subtotalCosto || (cantPago * costo));
      var fecha = fila.fecha || data.lote.fechaProcesado || data.lote.fechaCierre || data.lote.fechaAlta || '—';

      var badgeMerma = '';
      if (fila.esPagoMerma || Math.abs(cantBalanza - cantPago) > 0.001) {
        badgeMerma = ' <span class="badge badge-warning ml-1" title="Merma de peso: Se liquidan los Kg del Remito y se stockea lo de Balanza">Merma</span>';
      }

      var esMan = fila.es_manual == 1 || String(fila.origen_peso || '').toLowerCase() === 'manual';
      var badgeModo = esMan
        ? ' <span class="badge badge-secondary ml-1" style="background:#fef3c7;color:#b45309;border:1px solid #fde68a;font-size:10px;" title="Peso ingresado manualmente">⌨️ Manual</span>'
        : ' <span class="badge badge-success ml-1" style="background:#dcfce7;color:#15803d;border:1px solid #bbf7d0;font-size:10px;" title="Pesaje de balanza">⚖️ Balanza</span>';

      html += '<tr>'
        + '<td><strong>' + mmpEsc(producto) + '</strong>' + badgeMerma + badgeModo + '</td>'
        + '<td>' + mmpEsc(codigo) + '</td>'
        + '<td class="text-right text-muted">' + mmpFmtCantidad(cantBalanza) + ' kg</td>'
        + '<td class="text-right font-weight-bold text-primary">' + mmpFmtCantidad(cantPago) + ' kg</td>'
        + '<td class="text-right">' + ((costo > 0) ? mmpFmtMoney(costo) : '<span class="text-muted">—</span>') + '</td>'
        + '<td class="text-right font-weight-bold text-success">' + ((subtotal > 0) ? mmpFmtMoney(subtotal) : '<span class="text-muted">—</span>') + '</td>'
        + '<td>' + mmpFmtFecha(fecha) + '</td>'
        + '<td>' + mmpEsc((data.lote && data.lote.ubicacion) || '—') + '</td>'
        + '</tr>';
    });

    jQuery('#mlp-tbody').html(html);
  }

  function mlpCargar(idProveedor, idLote) {
    jQuery('#mlp-titulo-lote').text('#' + Number(idLote || 0));
    jQuery('#mlp-resumen').html('<i class="fas fa-spinner fa-spin"></i> Cargando detalle del lote...');
    jQuery('#mlp-tbody').html('<tr><td colspan="8" class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</td></tr>');
    mlpMsg('');

    jQuery.get('ajax_proveedor_lote_detalle.php', { idProveedor: idProveedor, idLote: idLote }, function (data) {
      if (!data || !data.ok) {
        jQuery('#mlp-resumen').html('No se pudo cargar el detalle del ingreso.');
        jQuery('#mlp-tbody').html('<tr><td colspan="8" class="text-center text-danger">Error al cargar el lote</td></tr>');
        mlpMsg((data && data.msg) ? data.msg : 'Error desconocido', 'danger');
        return;
      }

      var cantPagoTot = Number((data.totales && (data.totales.cantidadPagoTotal || data.totales.cantidadTotal)) || 0);
      var cantBalTot = Number((data.totales && data.totales.cantidadBalanzaTotal) || 0);

      var resumen = '<strong>Proveedor:</strong> ' + mmpEsc((data.proveedor && data.proveedor.nombre) || '—');
      resumen += ' &nbsp;|&nbsp; <strong>Estado:</strong> ' + mmpEsc((data.lote && data.lote.estado) || '—');
      if (data.lote && (data.lote.pc_id || data.lote.fuente_sistema)) {
        var f = String(data.lote.fuente_sistema || '').toLowerCase();
        var pc = String(data.lote.pc_id || '').toLowerCase();
        var fLabel = (f === 'cocina' || pc.indexOf('cocina') !== -1) ? '🍳 Cocina'
          : ((f === 'tablet' || pc.indexOf('tablet') !== -1) ? '📱 Tablet' : (data.lote.fuente_sistema || 'Manual'));
        resumen += ' &nbsp;|&nbsp; <strong>Origen:</strong> ' + fLabel;
        if (data.lote.pc_id) {
          resumen += ' <small class="text-muted">(PC: ' + mmpEsc(data.lote.pc_id) + ')</small>';
        }
      }
      resumen += ' &nbsp;|&nbsp; <strong>Items:</strong> ' + Number((data.totales && data.totales.cantidadItems) || 0);
      resumen += ' &nbsp;|&nbsp; <strong>Kg Pago:</strong> <span class="text-primary font-weight-bold">' + mmpFmtCantidad(cantPagoTot) + ' kg</span>';
      if (cantBalTot > 0 && Math.abs(cantBalTot - cantPagoTot) > 0.001) {
        resumen += ' <small class="text-muted">(Balanza: ' + mmpFmtCantidad(cantBalTot) + ' kg)</small>';
      }
      resumen += ' &nbsp;|&nbsp; <strong>Total a Pagar:</strong> <span class="text-success font-weight-bold">' + mmpFmtMoney((data.totales && data.totales.totalCosto) || 0) + '</span>';
      if (data.lote && data.lote.ubicacion) {
        resumen += ' &nbsp;|&nbsp; <strong>Ubicación:</strong> ' + mmpEsc(data.lote.ubicacion);
      }
      jQuery('#mlp-resumen').html(resumen);
      mlpRenderDetalle(data);
    }, 'json').fail(function () {
      jQuery('#mlp-resumen').html('No se pudo cargar el detalle del ingreso.');
      jQuery('#mlp-tbody').html('<tr><td colspan="8" class="text-center text-danger">Error de red</td></tr>');
      mlpMsg('Error de red', 'danger');
    });
  }

  function mmpCargar(idProveedor, nombreProveedor) {
    jQuery('#mmp-nombre-proveedor').text(nombreProveedor || '');
    jQuery('#mmp-resumen').html('<i class="fas fa-spinner fa-spin"></i> Cargando movimientos...');
    jQuery('#mmp-tbody').html('<tr><td colspan="7" class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Cargando...</td></tr>');
    jQuery('#mmp-link-cta').attr('href', '#');
    mmpMsg('');

    jQuery.get('ajax_proveedor_movimientos.php', { idProveedor: idProveedor }, function (data) {
      if (!data || !data.ok) {
        jQuery('#mmp-resumen').html('No se pudo cargar el historial del proveedor.');
        jQuery('#mmp-tbody').html('<tr><td colspan="7" class="text-center text-danger">Error al cargar movimientos</td></tr>');
        mmpMsg((data && data.msg) ? data.msg : 'Error desconocido', 'danger');
        return;
      }

      var saldo = Number((data.proveedor && data.proveedor.saldoCtaCte) || 0);
      var saldoTexto = saldo < 0
        ? '<span class="text-danger">' + mmpFmtSaldoProv(saldo) + '</span>'
        : (saldo > 0 ? '<span class="text-success">' + mmpFmtSaldoProv(saldo) + '</span>' : 'Saldo al día');
      var resumen = '<strong>Movimientos cargados:</strong> ' + ((data.movimientos || []).length);
      resumen += ' &nbsp;|&nbsp; <strong>Saldo:</strong> ' + saldoTexto;
      jQuery('#mmp-resumen').html(resumen);
      jQuery('#mmp-link-cta').attr('href', data.cta_url || ('ctaCte_proveedor?idProveedor=' + Number(idProveedor || 0)));
      mmpRenderMovimientos(idProveedor, data);
    }, 'json').fail(function () {
      jQuery('#mmp-resumen').html('No se pudo cargar el historial del proveedor.');
      jQuery('#mmp-tbody').html('<tr><td colspan="7" class="text-center text-danger">Error de red</td></tr>');
      mmpMsg('Error de red', 'danger');
    });
  }

  jQuery(document).on('click', '.btn-ver-movimientos-proveedor', function () {
    var idProveedor = Number(jQuery(this).data('id') || 0);
    var nombreProveedor = jQuery(this).data('nombre') || '';
    if (!idProveedor) return;
    jQuery('#modal-movimientos-proveedor').modal('show');
    mmpCargar(idProveedor, nombreProveedor);
  });

  jQuery(document).on('click', '.btn-ver-lote-proveedor', function () {
    var idProveedor = Number(jQuery(this).data('id-proveedor') || 0);
    var idLote = Number(jQuery(this).data('id-lote') || 0);
    if (!idProveedor || !idLote) return;
    jQuery('#modal-lote-proveedor').modal('show');
    mlpCargar(idProveedor, idLote);
  });
})();
</script>
