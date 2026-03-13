<?php
$sistema = 1;
require('includes.php');

// Verificar permisos
if (!isset($_SESSION['login'])) {
    redireccionarLento('../login');
    exit();
}

// Procesar creación de comprobante manual
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['crear_comprobante'])) {
    $idVenta = intval($_POST['idVenta']);
    $idOrigenComprobante = intval($_POST['idOrigenComprobante']);
    $monto = floatval($_POST['monto']);
    $referenciaPago = $_POST['referenciaPago'] ?? '';
    $observaciones = $_POST['observaciones'] ?? '';
    $aprobarAutomaticamente = isset($_POST['aprobar_automaticamente']) ? 1 : 0;
    
    // Validar venta
    $venta = get('ventas', $idVenta, 'idVenta');
    if (empty($venta)) {
        alertarNew('Error', 'Venta no encontrada', 'danger');
        redireccionarLento('comprobantes_manuales');
        exit();
    }
    
    // Crear comprobante
    $comprobanteData = [
        'idVenta' => $idVenta,
        'idOrigenComprobante' => $idOrigenComprobante,
        'archivo' => null, // Comprobante manual no tiene archivo
        'referenciaPago' => $referenciaPago,
        'monto' => $monto,
        'fechaSubida' => date('Y-m-d H:i:s'),
        'estado' => $aprobarAutomaticamente ? 'aprobado' : 'pendiente',
        'idUsuarioAprobador' => $aprobarAutomaticamente ? $_SESSION['login']['idUsuario'] : null,
        'fechaAprobacion' => $aprobarAutomaticamente ? date('Y-m-d H:i:s') : null,
        'observaciones' => $observaciones
    ];
    
    $idComprobante = insertar('comprobantes_pago', $comprobanteData);
    
    // Si se aprueba automáticamente, marcar venta como pagada
    if ($aprobarAutomaticamente) {
        $dataVenta = ['idEstadoVenta' => 2]; // Pagado
        insertarOActualizar($dataVenta, 'ventas', 'idVenta', $idVenta);
    }
    
    $mensaje = $aprobarAutomaticamente 
        ? 'Comprobante creado y aprobado correctamente' 
        : 'Comprobante creado. Pendiente de aprobación';
    
    alertarNew('Éxito', $mensaje, 'success');
    redireccionarLento('comprobantes_manuales');
    exit();
}

// Obtener ventas recientes sin comprobante o con comprobante rechazado
$sql = "SELECT v.*, 
        (SELECT COUNT(*) FROM comprobantes_pago WHERE idVenta = v.idVenta AND estado = 'aprobado') as tiene_aprobado,
        (SELECT COUNT(*) FROM comprobantes_pago WHERE idVenta = v.idVenta AND estado = 'pendiente') as tiene_pendiente
        FROM ventas v
        WHERE v.idEstadoVenta != 2
        AND DATE(v.fechaAlta) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        ORDER BY v.fechaAlta DESC
        LIMIT 100";

$ventas = consultar([], $sql);

// Obtener orígenes de comprobantes
$origenes = consultar([], "SELECT * FROM origenes_comprobantes ORDER BY idOrigenComprobante");
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><i class="fas fa-hand-holding-usd"></i> Crear Comprobante Manual</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index">Inicio</a></li>
                        <li class="breadcrumb-item"><a href="comprobantes">Comprobantes</a></li>
                        <li class="breadcrumb-item active">Crear Manual</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <!-- Formulario -->
                <div class="col-md-5">
                    <div class="card card-primary">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-plus-circle"></i> Nuevo Comprobante Manual</h3>
                        </div>
                        <form method="POST">
                            <div class="card-body">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> 
                                    <strong>¿Cuándo usar esto?</strong><br>
                                    Para registrar pagos en <strong>efectivo</strong>, <strong>cheques</strong>, 
                                    o cualquier pago que no tenga comprobante digital subido por el cliente.
                                </div>

                                <div class="form-group">
                                    <label>Venta / Pedido *</label>
                                    <select name="idVenta" id="selectVenta" class="form-control select2" required>
                                        <option value="">Seleccione una venta...</option>
                                        <?php foreach ($ventas as $venta): ?>
                                            <option value="<?= $venta['idVenta'] ?>" 
                                                    data-total="<?= $venta['total'] ?>"
                                                    data-nombre="<?= htmlspecialchars($venta['nombre']) ?>"
                                                    data-codigo="<?= $venta['codVenta'] ?>">
                                                #<?= $venta['codVenta'] ?> - <?= htmlspecialchars($venta['nombre']) ?> - $<?= number_format($venta['total'], 2) ?>
                                                <?php if ($venta['tiene_pendiente']): ?>
                                                    <span class="badge badge-warning">Con pendiente</span>
                                                <?php endif; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">Ventas de los últimos 30 días sin pago aprobado</small>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Tipo de Pago *</label>
                                            <select name="idOrigenComprobante" class="form-control" required>
                                                <?php foreach ($origenes as $origen): ?>
                                                    <?php if ($origen['idOrigenComprobante'] != 2): // Excluir MercadoPago ?>
                                                        <option value="<?= $origen['idOrigenComprobante'] ?>">
                                                            <?= htmlspecialchars($origen['nombre']) ?>
                                                        </option>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Monto *</label>
                                            <input type="number" step="0.01" name="monto" id="inputMonto" 
                                                   class="form-control" required placeholder="0.00">
                                        </div>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label>Referencia de Pago (opcional)</label>
                                    <input type="text" name="referenciaPago" class="form-control" 
                                           placeholder="Ej: Recibo Nº 123, Cheque 456, etc.">
                                    <small class="text-muted">Nro de recibo, cheque, transacción, etc.</small>
                                </div>

                                <div class="form-group">
                                    <label>Observaciones (opcional)</label>
                                    <textarea name="observaciones" class="form-control" rows="3" 
                                              placeholder="Detalles adicionales del pago..."></textarea>
                                </div>

                                <div class="form-group">
                                    <div class="custom-control custom-checkbox">
                                        <input type="checkbox" class="custom-control-input" 
                                               id="aprobarCheck" name="aprobar_automaticamente" value="1" checked>
                                        <label class="custom-control-label" for="aprobarCheck">
                                            Aprobar automáticamente
                                        </label>
                                        <small class="form-text text-muted">
                                            Si está marcado, el comprobante se aprobará inmediatamente y la venta se marcará como pagada.
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="submit" name="crear_comprobante" class="btn btn-success btn-lg btn-block">
                                    <i class="fas fa-check-circle"></i> Crear Comprobante
                                </button>
                                <a href="comprobantes" class="btn btn-secondary btn-block mt-2">
                                    <i class="fas fa-arrow-left"></i> Volver a Comprobantes
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Listado de ventas recientes -->
                <div class="col-md-7">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-list"></i> Ventas Recientes (últimos 30 días)</h3>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height: 600px; overflow-y: auto;">
                                <table class="table table-sm table-hover">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Código</th>
                                            <th>Cliente</th>
                                            <th>Fecha</th>
                                            <th>Total</th>
                                            <th>Estado Pago</th>
                                            <th>Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($ventas)): ?>
                                            <tr>
                                                <td colspan="6" class="text-center">
                                                    <em class="text-muted">No hay ventas pendientes de pago</em>
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($ventas as $venta): ?>
                                                <tr class="venta-row" data-venta-id="<?= $venta['idVenta'] ?>">
                                                    <td><strong><?= $venta['codVenta'] ?></strong></td>
                                                    <td><?= htmlspecialchars($venta['nombre']) ?></td>
                                                    <td><?= date('d/m/Y', strtotime($venta['fechaAlta'])) ?></td>
                                                    <td><strong>$<?= number_format($venta['total'], 2) ?></strong></td>
                                                    <td>
                                                        <?php if ($venta['tiene_aprobado']): ?>
                                                            <span class="badge badge-success">Pagado</span>
                                                        <?php elseif ($venta['tiene_pendiente']): ?>
                                                            <span class="badge badge-warning">Pendiente</span>
                                                        <?php else: ?>
                                                            <span class="badge badge-secondary">Sin comprobante</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <button class="btn btn-sm btn-primary btn-seleccionar" 
                                                                data-venta-id="<?= $venta['idVenta'] ?>"
                                                                data-total="<?= $venta['total'] ?>">
                                                            <i class="fas fa-hand-pointer"></i> Seleccionar
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
$(document).ready(function() {
    // Select2 para el selector de ventas
    $('.select2').select2({
        theme: 'bootstrap4',
        placeholder: 'Buscar por código o cliente...',
        allowClear: true
    });
    
    // Auto-completar monto cuando se selecciona una venta
    $('#selectVenta').on('change', function() {
        var selectedOption = $(this).find('option:selected');
        var total = selectedOption.data('total');
        if (total) {
            $('#inputMonto').val(parseFloat(total).toFixed(2));
        }
    });
    
    // Botón seleccionar en la tabla
    $('.btn-seleccionar').on('click', function() {
        var ventaId = $(this).data('venta-id');
        var total = $(this).data('total');
        
        // Seleccionar en el select2
        $('#selectVenta').val(ventaId).trigger('change');
        
        // Auto-completar monto
        $('#inputMonto').val(parseFloat(total).toFixed(2));
        
        // Scroll al formulario
        $('html, body').animate({
            scrollTop: $('.card-primary').offset().top - 20
        }, 500);
        
        // Highlight
        $('.venta-row').removeClass('table-active');
        $(this).closest('tr').addClass('table-active');
    });
});
</script>

<style>
.venta-row:hover {
    background-color: #f8f9fa;
    cursor: pointer;
}
.table-active {
    background-color: #d1ecf1 !important;
}
</style>

<?php include('inc/footer.php'); ?>
