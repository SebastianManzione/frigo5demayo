<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

try {
    require __DIR__ . '/clases/sql.php';
    require __DIR__ . '/clases/conexion.php';
    require __DIR__ . '/clases/productos.php';
    require __DIR__ . '/clases/stockUbicaciones.php';

    if (!isset($_SESSION['login'])) {
        echo json_encode(['ok' => false, 'mensaje' => 'Sesion no iniciada']);
        exit;
    }

    $idProducto = isset($_GET['idProducto']) ? (int)$_GET['idProducto'] : 0;
    $idUbicacion = isset($_GET['idUbicacion']) ? (int)$_GET['idUbicacion'] : 0;

    if ($idProducto <= 0 || $idUbicacion <= 0) {
        echo json_encode(['ok' => false, 'mensaje' => 'Parametros invalidos']);
        exit;
    }

    $piezas = getPiezasDisponiblesUbicacionProducto($idUbicacion, $idProducto);
    echo json_encode(['ok' => true, 'piezas' => $piezas]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'mensaje' => 'Error interno', 'error' => $e->getMessage()]);
}
