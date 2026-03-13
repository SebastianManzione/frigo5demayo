<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

try {
    require __DIR__ . '/clases/conexion.php';

    $idProducto = isset($_GET['idProducto']) ? (int)$_GET['idProducto'] : 0;
    if ($idProducto <= 0) {
        echo json_encode(['ok' => false, 'mensaje' => 'Parámetro inválido']);
        exit;
    }

    // Traer fraccionamientos habilitados para el producto
    // Estructura esperada: tabla producto_fraccionamiento que relaciona producto con fraccionamiento
    // y tabla fraccionamiento con campos (idFraccionamiento, nombre)
    $sql = "SELECT f.idFraccionamiento, f.nombre
            FROM producto_fraccionamiento pf
            INNER JOIN fraccionamiento f ON f.idFraccionamiento = pf.idFraccionamiento
            WHERE pf.idProducto = :id";
    // Si existiera un flag 'habilitado' en pf, puede agregarse AND pf.habilitado = 1

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $idProducto]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    echo json_encode(['ok' => true, 'fraccionamientos' => $rows]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error interno', 'error' => $e->getMessage()]);
}
