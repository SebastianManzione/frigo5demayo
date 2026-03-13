<?php 
$sistema=1;
include('includes.php');

// Verificar que el usuario esté logueado
if (!isset($_SESSION['login']['idUsuario'])) {
    alertar('Debe iniciar sesión', 'error');
    redireccionarLento('login');
    exit;
}

$idUsuarioChofer = $_SESSION['login']['idUsuario'];

// Obtener vehículo asignado al chofer (si existe)
// Por ahora permitimos seleccionar cualquier vehículo con stock
$vehiculos = get('vehiculos');

// Procesar venta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_venta'])) {
    if (empty($_POST['items']) || !is_array($_POST['items'])) {
        alertarNew("Error", "Debe seleccionar al menos un producto para vender", "error");
        redireccionarLento('conductor_ventas');
        exit;
    }

    $idVehiculo = $_POST['idVehiculo'] ?? 0;
    $cliente = trim($_POST['cliente'] ?? 'Cliente directo');
    $nota = trim($_POST['nota'] ?? '');
    $items = $_POST['items'];
    
    $totalVenta = 0;
    $itemsVendidos = [];
    $errores = [];

    foreach ($items as $idStockVehiculo => $data) {
        if (empty($data['cantidad']) || $data['cantidad'] <= 0) continue;
        
        $cantidad = floatval($data['cantidad']);
        $precio = floatval($data['precio'] ?? 0);
        
        // Validar que el stock exista y no esté vendido
        $stock = get('stock_vehiculo', $idStockVehiculo, 'idStockVehiculo');
        if (empty($stock)) {
            $errores[] = "Stock ID {$idStockVehiculo} no encontrado";
            continue;
        }
        $stock = $stock[0];
        
        if ($stock['vendido'] == 1) {
            $errores[] = "El producto ya fue vendido";
            continue;
        }
        
        if ($cantidad > $stock['unidades']) {
            $errores[] = "Cantidad excede el stock disponible";
            continue;
        }
        
        $subtotal = $cantidad * $precio;
        $totalVenta += $subtotal;
        
        $itemsVendidos[] = [
            'idStockVehiculo' => $idStockVehiculo,
            'idProducto' => $stock['idProducto'],
            'cantidad' => $cantidad,
            'precio' => $precio,
            'subtotal' => $subtotal
        ];
    }
    
    if (empty($itemsVendidos)) {
        alertarNew("Error", "No se pudo procesar ningún producto:<br>" . implode('<br>', $errores), "error");
        redireccionarLento('conductor_ventas');
        exit;
    }
    
    // Registrar venta
    try {
        require('clases/conexion.php');
        $pdo->beginTransaction();
        
    // Insertar registro de venta chofer
        $ventaData = [
            'idVehiculo' => $idVehiculo,
            'idUsuarioChofer' => $idUsuarioChofer,
            'cliente' => $cliente,
            'total' => $totalVenta,
            'nota' => $nota,
            'fecha' => date('Y-m-d H:i:s'),
            'origen' => 'reparto'
        ];
    $idVentaChofer = insertarOActualizar($ventaData, 'ventas_chofer');
        
        // Marcar stock como vendido y registrar detalle
        foreach ($itemsVendidos as $item) {
            // Actualizar stock_vehiculo
            $updateStock = [
                'vendido' => 1,
                'fechaVenta' => date('Y-m-d H:i:s')
            ];
            insertarOActualizar($updateStock, 'stock_vehiculo', 'idStockVehiculo', $item['idStockVehiculo']);
            
            // Insertar detalle de venta
            $detalleData = [
                'idVentaConductor' => $idVentaConductor,
                'idStockVehiculo' => $item['idStockVehiculo'],
                'idProducto' => $item['idProducto'],
                'cantidad' => $item['cantidad'],
                'precio' => $item['precio'],
                'subtotal' => $item['subtotal']
            ];
            insertarOActualizar($detalleData, 'detalle_venta_chofer');
            
            // Registrar movimiento
            $movimientoData = [
                'idVehiculo' => $idVehiculo,
                'idProducto' => $item['idProducto'],
                'idProductoStock' => null,
                'tipo' => 'venta',
                'cantidad' => $item['cantidad'],
                'precio' => $item['precio'],
                'idUsuario' => $idUsuarioChofer,
                'fecha' => date('Y-m-d H:i:s'),
                'nota' => "Venta chofer: {$cliente}"
            ];
            insertarOActualizar($movimientoData, 'movimientos_vehiculo');
        }
        
        $pdo->commit();
        
        alertarNew("Venta Registrada", "Se registró la venta por un total de $" . number_format($totalVenta, 2) . "<br>Productos vendidos: " . count($itemsVendidos), "success");
        redireccionarLento('conductor_ventas');
        exit;
        
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        alertarNew("Error", "No se pudo registrar la venta: " . $e->getMessage(), "error");
        redireccionarLento('conductor_ventas');
        exit;
    }
}

// Obtener stock disponible del vehículo seleccionado
$idVehiculoSel = $_GET['idVehiculo'] ?? ($_POST['idVehiculo'] ?? 0);
$stockDisponible = [];

if ($idVehiculoSel > 0) {
    // Consultar stock no vendido del vehículo
    $sql = "
        SELECT sv.*, p.nombre as nombreProducto
        FROM stock_vehiculo sv
        INNER JOIN productos p ON sv.idProducto = p.idProducto
        WHERE sv.idVehiculo = :idVehiculo AND sv.vendido = 0
        ORDER BY p.nombre ASC
    ";
    require('clases/conexion.php');
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['idVehiculo' => $idVehiculoSel]);
    $stockDisponible = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><i class="fas fa-cash-register"></i> Vender (Chofer)</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index">Inicio</a></li>
                        <li class="breadcrumb-item active">Vender (Chofer)</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            
            <!-- Selección de vehículo -->
            <div class="card card-info">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-truck"></i> Seleccionar Vehículo</h3>
                </div>
                <div class="card-body">
                    <form method="GET" action="" class="form-inline">
                        <label class="mr-2">Vehículo:</label>
                        <select name="idVehiculo" class="form-control mr-2" required>
                            <option value="">-- Seleccione --</option>
                            <?php foreach ($vehiculos as $v): ?>
                                <option value="<?=$v['idVehiculo']?>" <?=$idVehiculoSel==$v['idVehiculo']?'selected':''?>>
                                    <?=htmlspecialchars($v['patente'])?> - <?=htmlspecialchars($v['descripcion'])?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Ver Stock
                        </button>
                    </form>
                </div>
            </div>

            <?php if ($idVehiculoSel > 0): ?>
                
                <?php if (empty($stockDisponible)): ?>
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i> Este vehículo no tiene stock disponible para vender.
                    </div>
                <?php else: ?>
                
                <!-- Formulario de venta -->
                <form method="POST" action="" id="formVenta">
                    <input type="hidden" name="idVehiculo" value="<?=$idVehiculoSel?>">
                    <input type="hidden" name="registrar_venta" value="1">
                    
                    <div class="card card-success">
                        <div class="card-header">
                            <h3 class="card-title"><i class="fas fa-shopping-cart"></i> Registrar Venta</h3>
                        </div>
                        <div class="card-body">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label>Cliente / Destino:</label>
                                    <input type="text" name="cliente" class="form-control" placeholder="Ej: Cliente Juan Pérez, Entrega domicilio" required>
                                </div>
                                <div class="col-md-6">
                                    <label>Nota (opcional):</label>
                                    <input type="text" name="nota" class="form-control" placeholder="Observaciones de la venta">
                                </div>
                            </div>
                            
                            <h5 class="mb-2">Productos Disponibles:</h5>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-hover">
                                    <thead class="thead-dark">
                                        <tr>
                                            <th width="5%">
                                                <input type="checkbox" id="selectAll" title="Seleccionar/Deseleccionar todos">
                                            </th>
                                            <th>Producto</th>
                                            <th width="12%">Stock Disponible</th>
                                            <th width="12%">Precio Unit.</th>
                                            <th width="15%">Cantidad a Vender</th>
                                            <th width="12%">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($stockDisponible as $st): 
                                            $idStock = $st['idStockVehiculo'];
                                        ?>
                                        <tr class="item-row" data-stock="<?=$st['unidades']?>" data-precio="<?=$st['precio']?>">
                                            <td class="text-center">
                                                <input type="checkbox" class="item-checkbox" data-id="<?=$idStock?>">
                                            </td>
                                            <td>
                                                <strong><?=htmlspecialchars($st['nombreProducto'])?></strong>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge badge-info"><?=$st['unidades']?></span>
                                            </td>
                                            <td class="text-right">
                                                $<span class="precio-unitario"><?=number_format($st['precio'], 2)?></span>
                                                <input type="hidden" name="items[<?=$idStock?>][precio]" value="<?=$st['precio']?>">
                                            </td>
                                            <td>
                                                <input type="number" 
                                                       name="items[<?=$idStock?>][cantidad]" 
                                                       class="form-control form-control-sm cantidad-input" 
                                                       min="0" 
                                                       max="<?=$st['unidades']?>" 
                                                       step="0.01" 
                                                       value="0"
                                                       data-id="<?=$idStock?>">
                                            </td>
                                            <td class="text-right">
                                                <strong>$<span class="subtotal">0.00</span></strong>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="table-active">
                                            <td colspan="5" class="text-right"><strong>TOTAL:</strong></td>
                                            <td class="text-right">
                                                <strong class="text-success" style="font-size: 1.2em;">$<span id="totalVenta">0.00</span></strong>
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-success btn-lg" id="btnRegistrar" disabled>
                                <i class="fas fa-check"></i> Registrar Venta
                            </button>
                            <a href="vehiculos" class="btn btn-secondary">
                                <i class="fas fa-times"></i> Cancelar
                            </a>
                        </div>
                    </div>
                </form>
                
                <?php endif; ?>
            <?php endif; ?>
            
        </div>
    </section>
</div>

<?php include('inc/footer.php'); ?>

<script>
$(document).ready(function() {
    // Calcular subtotal y total
    function calcularTotales() {
        let total = 0;
        let haySeleccionados = false;
        
        $('.item-row').each(function() {
            const cantidad = parseFloat($(this).find('.cantidad-input').val()) || 0;
            const precio = parseFloat($(this).data('precio')) || 0;
            const subtotal = cantidad * precio;
            
            $(this).find('.subtotal').text(subtotal.toFixed(2));
            
            if (cantidad > 0) {
                total += subtotal;
                haySeleccionados = true;
                $(this).find('.item-checkbox').prop('checked', true);
            } else {
                $(this).find('.item-checkbox').prop('checked', false);
            }
        });
        
        $('#totalVenta').text(total.toFixed(2));
        $('#btnRegistrar').prop('disabled', !haySeleccionados);
    }
    
    // Listener de cambios en cantidad
    $('.cantidad-input').on('input change', calcularTotales);
    
    // Checkbox individual
    $('.item-checkbox').on('change', function() {
        const row = $(this).closest('.item-row');
        const input = row.find('.cantidad-input');
        const stock = parseFloat(row.data('stock'));
        
        if ($(this).is(':checked')) {
            input.val(stock);
        } else {
            input.val(0);
        }
        calcularTotales();
    });
    
    // Seleccionar/deseleccionar todos
    $('#selectAll').on('change', function() {
        const checked = $(this).is(':checked');
        $('.item-checkbox').each(function() {
            $(this).prop('checked', checked);
            const row = $(this).closest('.item-row');
            const input = row.find('.cantidad-input');
            const stock = parseFloat(row.data('stock'));
            input.val(checked ? stock : 0);
        });
        calcularTotales();
    });
    
    // Validar antes de enviar
    $('#formVenta').on('submit', function(e) {
        const total = parseFloat($('#totalVenta').text());
        if (total <= 0) {
            e.preventDefault();
            alert('Debe seleccionar al menos un producto con cantidad mayor a 0');
            return false;
        }
        return confirm('¿Confirmar registro de venta por $' + total.toFixed(2) + '?');
    });
});
</script>
