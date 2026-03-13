<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

try {
    require __DIR__ . '/clases/conexion.php';
    require_once __DIR__ . '/clases/productos.php';

    $idProducto = isset($_GET['idProducto']) ? intval($_GET['idProducto']) : 0;
    if ($idProducto <= 0) {
        echo json_encode(['ok' => false, 'mensaje' => 'Parámetro inválido']);
        exit;
    }

    $stmt = $pdo->prepare("SELECT idProductoStock, idProducto, unidades, vendido FROM producto_stock WHERE idProducto = :id AND vendido = 0 ORDER BY idProductoStock ASC");
    $stmt->execute([':id' => $idProducto]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['ok' => true, 'piezas' => $rows]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error interno', 'error' => $e->getMessage()]);
}
