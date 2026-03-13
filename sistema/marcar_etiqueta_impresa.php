<?php
// No incluir includes.php para evitar salida HTML que corrompe el JSON
session_start();

// Verificar que se recibió el ID
if (!isset($_POST['idProductoStockImpresion']) || !is_numeric($_POST['idProductoStockImpresion'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'ID inválido']);
    exit();
}

$idProductoStockImpresion = intval($_POST['idProductoStockImpresion']);
$reimprimir = isset($_POST['reimprimir']) ? intval($_POST['reimprimir']) : 0;

try {
    require __DIR__ . "/clases/conexion.php";
    
    // Si reimprimir=1, marcar como NULL (pendiente), sino marcar como 1 (impreso)
    if ($reimprimir === 1) {
        $sql = "UPDATE producto_stock_impresion 
                SET impreso = NULL 
                WHERE idProductoStockImpresion = :id";
        $mensaje = 'Etiqueta marcada para reimpresión';
    } else {
        $sql = "UPDATE producto_stock_impresion 
                SET impreso = 1 
                WHERE idProductoStockImpresion = :id";
        $mensaje = 'Etiqueta marcada como impresa';
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':id', $idProductoStockImpresion, PDO::PARAM_INT);
    
    header('Content-Type: application/json');
    if ($stmt->execute()) {
        echo json_encode(['success' => true, 'message' => $mensaje]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Error al actualizar']);
    }
} catch (PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error en la base de datos: ' . $e->getMessage()]);
}
?>
