<?php
$sistema = 1;
require('includes.php');
require_once 'comprobantes_afip_integration.php';

// Verificar permisos (solo administradores)
if (!isset($_SESSION['login'])) {
    redireccionarLento('../login');
    exit();
}

// Procesar emisión de factura AFIP
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['emitir_factura'])) {
    $idComprobante = intval($_POST['idComprobante']);
    
    $resultado = emitirFacturaDesdeComprobante($idComprobante);
    
    if ($resultado['success']) {
        if (isset($resultado['already_exists'])) {
            alertarNew('Info', 'El comprobante ya tiene una factura AFIP emitida. CAE: ' . $resultado['cae'], 'info');
        } else {
            alertarNew('Éxito', 'Factura AFIP emitida correctamente. CAE: ' . $resultado['cae'], 'success');
        }
    } else {
        alertarNew('Error', 'Error al emitir factura: ' . $resultado['error'], 'danger');
    }
    
    redireccionarLento('comprobantes');
    exit();
}

// Procesar aprobación/rechazo
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['accion'])) {
    $idComprobante = intval($_POST['idComprobante']);
    $accion = $_POST['accion']; // 'aprobar' o 'rechazar'
    $observaciones = isset($_POST['observaciones']) ? $_POST['observaciones'] : '';
    $idUsuario = $_SESSION['login']['idUsuario'];
    
    $estado = ($accion == 'aprobar') ? 'aprobado' : 'rechazado';
    
    // Actualizar comprobante
    $data = [
        'estado' => $estado,
        'idUsuarioAprobador' => $idUsuario,
        'fechaAprobacion' => date('Y-m-d H:i:s'),
        'observaciones' => $observaciones
    ];
    
    insertarOActualizar($data, 'comprobantes_pago', 'idComprobante', $idComprobante);
    
    // Si se aprueba, actualizar el estado de la venta
    if ($accion == 'aprobar') {
        $sqlVenta = "SELECT idVenta FROM comprobantes_pago WHERE idComprobante = :id";
        $stmtVenta = $pdo->prepare($sqlVenta);
        $stmtVenta->execute(['id' => $idComprobante]);
        $comp = $stmtVenta->fetch(PDO::FETCH_ASSOC);
        
        if ($comp) {
            // Actualizar estado de venta a pagado (idEstadoVenta = 2 o el que uses para "pagado")
            $dataVenta = ['idEstadoVenta' => 2]; // Ajustar según tu sistema
            insertarOActualizar($dataVenta, 'ventas', 'idVenta', $comp['idVenta']);
        }
    }
    
    $mensaje = ($accion == 'aprobar') ? 'Comprobante aprobado correctamente' : 'Comprobante rechazado';
    alertarNew('Éxito', $mensaje, 'success');
    redireccionarLento('comprobantes');
    exit();
}

// Obtener filtro
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'pendiente';

// Obtener comprobantes
$sql = "SELECT c.*, v.codVenta, v.total, v.nombre, v.celular, v.fechaAlta, 
               u.nombre as aprobador, o.nombre as origenNombre,
               fa.idFacturaArca, fa.cae, fa.caeFchVto, fa.idTipoFactura
        FROM comprobantes_pago c
        INNER JOIN ventas v ON v.idVenta = c.idVenta
        LEFT JOIN usuario u ON u.idUsuario = c.idUsuarioAprobador
        LEFT JOIN origenes_comprobantes o ON o.idOrigenComprobante = c.idOrigenComprobante
        LEFT JOIN facturas_arca fa ON fa.idFacturaArca = c.idFacturaArca
        WHERE c.estado = :estado
        ORDER BY c.fechaSubida DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute(['estado' => $filtro]);
$comprobantes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><i class="fas fa-file-invoice"></i> Comprobantes de Pago</h1>
                </div>
                <div class="col-sm-6">
                    <a href="comprobantes_manuales" class="btn btn-success float-right">
                        <i class="fas fa-plus-circle"></i> Crear Comprobante Manual
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-pills">
                        <li class="nav-item">
                            <a class="nav-link <?= $filtro == 'pendiente' ? 'active' : '' ?>" href="?filtro=pendiente">
                                <i class="fas fa-clock"></i> Pendientes
                                <?php
                                $sqlCount = "SELECT COUNT(*) as total FROM comprobantes_pago WHERE estado = 'pendiente'";
                                $count = $pdo->query($sqlCount)->fetch()['total'];
                                if ($count > 0) echo "<span class='badge badge-warning ml-2'>$count</span>";
                                ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $filtro == 'aprobado' ? 'active' : '' ?>" href="?filtro=aprobado">
                                <i class="fas fa-check-circle"></i> Aprobados
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $filtro == 'rechazado' ? 'active' : '' ?>" href="?filtro=rechazado">
                                <i class="fas fa-times-circle"></i> Rechazados
                            </a>
                        </li>
                    </ul>
                </div>
                
                <div class="card-body">
                    <?php if (empty($comprobantes)): ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i> No hay comprobantes <?= $filtro ?>s
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Pedido</th>
                                        <th>Cliente</th>
                                        <th>Total</th>
                                        <th>Origen</th>
                                        <th>Fecha Subida</th>
                                        <th>Comprobante</th>
                                        <?php if ($filtro == 'aprobado'): ?>
                                            <th>Factura AFIP</th>
                                        <?php endif; ?>
                                        <?php if ($filtro != 'pendiente'): ?>
                                            <th>Aprobado por</th>
                                            <th>Fecha Aprobación</th>
                                        <?php endif; ?>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($comprobantes as $comp): ?>
                                        <tr>
                                            <td><?= $comp['idComprobante'] ?></td>
                                            <td>
                                                <a href="../pedido?codigo=<?= $comp['codVenta'] ?>" target="_blank">
                                                    <?= $comp['codVenta'] ?>
                                                </a>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($comp['nombre']) ?><br>
                                                <small class="text-muted"><?= $comp['celular'] ?></small>
                                            </td>
                                            <td>$<?= number_format($comp['total'], 2) ?></td>
                                            <td>
                                                <span class="badge badge-<?= $comp['idOrigenComprobante'] == 0 ? 'info' : ($comp['idOrigenComprobante'] == 2 ? 'primary' : 'secondary') ?>">
                                                    <?= htmlspecialchars($comp['origenNombre'] ?? 'N/A') ?>
                                                </span>
                                            </td>
                                            <td><?= date('d/m/Y H:i', strtotime($comp['fechaSubida'])) ?></td>
                                            <td>
                                                <?php if ($comp['archivo']): ?>
                                                    <?php
                                                    $extension = pathinfo($comp['archivo'], PATHINFO_EXTENSION);
                                                    $rutaArchivo = '../comprobantes/' . $comp['archivo'];
                                                    ?>
                                                    <?php if (in_array($extension, ['jpg', 'jpeg', 'png'])): ?>
                                                        <a href="<?= $rutaArchivo ?>" target="_blank">
                                                            <img src="<?= $rutaArchivo ?>" style="max-width: 100px; max-height: 100px; cursor: pointer;">
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="<?= $rutaArchivo ?>" target="_blank" class="btn btn-sm btn-secondary">
                                                            <i class="fas fa-file-pdf"></i> Ver PDF
                                                        </a>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="badge badge-info">Pago automático (MP)</span>
                                                <?php endif; ?>
                                            </td>
                                            <?php if ($filtro == 'aprobado'): ?>
                                                <td>
                                                    <?php if ($comp['cae']): ?>
                                                        <a href="facturas_arca?idFactura=<?= $comp['idFacturaArca'] ?>" target="_blank" class="badge badge-success">
                                                            <i class="fas fa-file-invoice"></i> CAE: <?= $comp['cae'] ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="badge badge-secondary">Sin factura</span>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endif; ?>
                                            <?php if ($filtro != 'pendiente'): ?>
                                                <td><?= htmlspecialchars($comp['aprobador'] ?? 'N/A') ?></td>
                                                <td><?= $comp['fechaAprobacion'] ? date('d/m/Y H:i', strtotime($comp['fechaAprobacion'])) : '' ?></td>
                                            <?php endif; ?>
                                            <td>
                                                <?php if ($filtro == 'pendiente'): ?>
                                                    <button class="btn btn-success btn-sm" onclick="aprobar(<?= $comp['idComprobante'] ?>)">
                                                        <i class="fas fa-check"></i> Aprobar
                                                    </button>
                                                    <button class="btn btn-danger btn-sm" onclick="rechazar(<?= $comp['idComprobante'] ?>)">
                                                        <i class="fas fa-times"></i> Rechazar
                                                    </button>
                                                <?php elseif ($filtro == 'aprobado'): ?>
                                                    <?php if (!$comp['cae']): ?>
                                                        <form method="POST" style="display: inline-block;" onsubmit="return confirm('¿Emitir factura AFIP para este comprobante?')">
                                                            <input type="hidden" name="idComprobante" value="<?= $comp['idComprobante'] ?>">
                                                            <button type="submit" name="emitir_factura" class="btn btn-primary btn-sm">
                                                                <i class="fas fa-file-invoice"></i> Emitir Factura AFIP
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <?php if ($comp['observaciones']): ?>
                                                        <button class="btn btn-info btn-sm" onclick="verObservaciones('<?= htmlspecialchars($comp['observaciones']) ?>')">
                                                            <i class="fas fa-eye"></i> Ver Obs.
                                                        </button>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <?php if ($comp['observaciones']): ?>
                                                        <button class="btn btn-info btn-sm" onclick="verObservaciones('<?= htmlspecialchars($comp['observaciones']) ?>')">
                                                            <i class="fas fa-eye"></i> Ver Obs.
                                                        </button>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal para aprobar -->
<div class="modal fade" id="modalAprobar">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-success">
                    <h4 class="modal-title"><i class="fas fa-check"></i> Aprobar Comprobante</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="idComprobante" id="idComprobanteAprobar">
                    <input type="hidden" name="accion" value="aprobar">
                    <p>¿Confirmar que el comprobante es válido y aprobar el pago?</p>
                    <div class="form-group">
                        <label>Observaciones (opcional)</label>
                        <textarea name="observaciones" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">Aprobar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal para rechazar -->
<div class="modal fade" id="modalRechazar">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header bg-danger">
                    <h4 class="modal-title"><i class="fas fa-times"></i> Rechazar Comprobante</h4>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="idComprobante" id="idComprobanteRechazar">
                    <input type="hidden" name="accion" value="rechazar">
                    <div class="form-group">
                        <label>Motivo del rechazo *</label>
                        <textarea name="observaciones" class="form-control" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-danger">Rechazar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function aprobar(id) {
    $('#idComprobanteAprobar').val(id);
    $('#modalAprobar').modal('show');
}

function rechazar(id) {
    $('#idComprobanteRechazar').val(id);
    $('#modalRechazar').modal('show');
}

function verObservaciones(obs) {
    Swal.fire({
        title: 'Observaciones',
        text: obs,
        icon: 'info'
    });
}
</script>

<?php include('inc/footer.php'); ?>
