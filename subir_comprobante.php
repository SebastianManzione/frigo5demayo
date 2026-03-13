<?php 
$web=1;
include('sistema/includes.php');

// Obtener código de venta del parámetro GET
$codVenta = isset($_GET['codigo']) ? $_GET['codigo'] : '';

if (empty($codVenta)) {
    alertarNew('Error', 'Código de venta no proporcionado', 'error');
    redireccionarLento('index');
    exit();
}

// Buscar la venta
$venta = getVentaByCod($codVenta);
if (empty($venta)) {
    alertarNew('Error', 'Venta no encontrada', 'error');
    redireccionarLento('index');
    exit();
}

$idVenta = $venta[0]['idVenta'];
$metodoElegido = $venta[0]['metodoElegido'];

// Solo permitir subir comprobante si el método es transferencia (1)
if ($metodoElegido != 1) {
    alertarNew('Error', 'Esta venta no requiere comprobante de transferencia', 'error');
    redireccionarLento('pedido?codigo=' . $codVenta);
    exit();
}

// Procesar subida de archivo
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['comprobante'])) {
    $archivo = $_FILES['comprobante'];
    
    // Validar archivo
    $extensionesPermitidas = ['jpg', 'jpeg', 'png', 'pdf'];
    $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
    
    if (!in_array($extension, $extensionesPermitidas)) {
        alertarNew('Error', 'Solo se permiten archivos JPG, PNG o PDF', 'error');
    } elseif ($archivo['size'] > 5000000) { // 5MB
        alertarNew('Error', 'El archivo no debe superar los 5MB', 'error');
    } elseif ($archivo['error'] !== UPLOAD_ERR_OK) {
        alertarNew('Error', 'Error al subir el archivo', 'error');
    } else {
        // Crear directorio si no existe
        $dirComprobantes = 'comprobantes/';
        if (!is_dir($dirComprobantes)) {
            mkdir($dirComprobantes, 0755, true);
        }
        
        // Generar nombre único
        $nombreArchivo = time() . '_' . $idVenta . '.' . $extension;
        $rutaDestino = $dirComprobantes . $nombreArchivo;
        
        if (move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
            // Insertar en base de datos
            $data = [
                'idVenta' => $idVenta,
                'idOrigenComprobante' => 0, // 0 = Transferencia Bancaria
                'archivo' => $nombreArchivo,
                'monto' => $venta[0]['total'], // Monto total de la venta
                'estado' => 'pendiente'
            ];
            
            $idComprobante = insertarOActualizar($data, 'comprobantes_pago');
            
            if ($idComprobante > 0) {
                alertarNew('Éxito', 'Comprobante subido correctamente. Será revisado por un operador.', 'success');
                redireccionarLento('pedido?codigo=' . $codVenta);
                exit();
            } else {
                alertarNew('Error', 'Error al guardar el comprobante en la base de datos', 'error');
            }
        } else {
            alertarNew('Error', 'Error al guardar el archivo', 'error');
        }
    }
}

// Verificar si ya tiene comprobante
$sqlCheck = "SELECT * FROM comprobantes_pago WHERE idVenta = :idVenta ORDER BY fechaSubida DESC LIMIT 1";
$stmtCheck = $pdo->prepare($sqlCheck);
$stmtCheck->execute(['idVenta' => $idVenta]);
$comprobanteExistente = $stmtCheck->fetch(PDO::FETCH_ASSOC);

include('includes/header.php');
?>

<style>
.upload-container {
    max-width: 600px;
    margin: 50px auto;
    padding: 30px;
    background: white;
    border-radius: 10px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);
}

.upload-area {
    border: 2px dashed #ccc;
    border-radius: 10px;
    padding: 40px;
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
}

.upload-area:hover {
    border-color: var(--sm-primary, #d4af37);
    background: rgba(212, 175, 55, 0.05);
}

.upload-area i {
    font-size: 48px;
    color: var(--sm-primary, #d4af37);
    margin-bottom: 20px;
}

.btn-upload {
    background: var(--sm-primary, #d4af37);
    color: white;
    padding: 12px 30px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    font-size: 16px;
    margin-top: 20px;
}

.btn-upload:hover {
    opacity: 0.9;
}

.comprobante-status {
    padding: 15px;
    border-radius: 8px;
    margin: 20px 0;
}

.status-pendiente {
    background: #fff3cd;
    border-left: 4px solid #ffc107;
}

.status-aprobado {
    background: #d4edda;
    border-left: 4px solid #28a745;
}

.status-rechazado {
    background: #f8d7da;
    border-left: 4px solid #dc3545;
}
</style>

<div class="container">
    <div class="upload-container">
        <h2 style="text-align: center; margin-bottom: 30px;">
            <i class="fas fa-receipt"></i> Subir Comprobante de Transferencia
        </h2>
        
        <p style="text-align: center; color: #666; margin-bottom: 30px;">
            Pedido: <strong><?= $codVenta ?></strong>
        </p>

        <?php if ($comprobanteExistente): ?>
            <div class="comprobante-status status-<?= $comprobanteExistente['estado'] ?>">
                <h4>
                    <?php if ($comprobanteExistente['estado'] == 'pendiente'): ?>
                        <i class="fas fa-clock"></i> Comprobante en Revisión
                    <?php elseif ($comprobanteExistente['estado'] == 'aprobado'): ?>
                        <i class="fas fa-check-circle"></i> Comprobante Aprobado
                    <?php else: ?>
                        <i class="fas fa-times-circle"></i> Comprobante Rechazado
                    <?php endif; ?>
                </h4>
                <p style="margin: 10px 0 0 0;">
                    Subido el: <?= date('d/m/Y H:i', strtotime($comprobanteExistente['fechaSubida'])) ?>
                </p>
                <?php if ($comprobanteExistente['observaciones']): ?>
                    <p style="margin: 10px 0 0 0;">
                        <strong>Observaciones:</strong> <?= htmlspecialchars($comprobanteExistente['observaciones']) ?>
                    </p>
                <?php endif; ?>
                
                <?php if ($comprobanteExistente['estado'] == 'rechazado'): ?>
                    <p style="margin: 15px 0 0 0; font-weight: 600;">
                        Podés subir un nuevo comprobante a continuación:
                    </p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!$comprobanteExistente || $comprobanteExistente['estado'] == 'rechazado'): ?>
            <form method="POST" enctype="multipart/form-data" id="formComprobante">
                <div class="upload-area" onclick="document.getElementById('fileInput').click()">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <h3>Click para seleccionar archivo</h3>
                    <p style="color: #999; margin-top: 10px;">
                        Formatos permitidos: JPG, PNG, PDF (máx. 5MB)
                    </p>
                    <input type="file" name="comprobante" id="fileInput" accept=".jpg,.jpeg,.png,.pdf" style="display: none;" onchange="mostrarNombre(this)" required>
                    <p id="nombreArchivo" style="margin-top: 15px; font-weight: 600; color: var(--sm-primary, #d4af37);"></p>
                </div>
                
                <div style="text-align: center;">
                    <button type="submit" class="btn-upload">
                        <i class="fas fa-upload"></i> Subir Comprobante
                    </button>
                </div>
            </form>
        <?php endif; ?>

        <div style="margin-top: 30px; text-align: center;">
            <a href="pedido?codigo=<?= $codVenta ?>" style="color: var(--sm-primary, #d4af37);">
                <i class="fas fa-arrow-left"></i> Volver al pedido
            </a>
        </div>
    </div>
</div>

<script>
function mostrarNombre(input) {
    if (input.files && input.files[0]) {
        document.getElementById('nombreArchivo').textContent = input.files[0].name;
    }
}
</script>

<?php include('includes/footer.php'); ?>
