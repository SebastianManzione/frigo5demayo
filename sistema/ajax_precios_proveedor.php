<?php
/**
 * ajax_precios_proveedor.php
 * Endpoint AJAX para guardar/borrar precios de costo por proveedor.
 * Requiere sesión activa.
 */
$mantenimiento = true;
ob_start();
include('includes.php');
ob_end_clean();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['login'])) {
    echo json_encode(['ok' => false, 'msg' => 'No autorizado']);
    exit();
}

$accion = $_POST['accion'] ?? $_GET['accion'] ?? '';

if ($accion === 'cargar_producto') {
    $idProducto = (int)($_GET['idProducto'] ?? $_POST['idProducto'] ?? 0);
    if ($idProducto <= 0) {
        echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
        exit();
    }
    try {
        $preciosAsignados = getPreciosProveedor($idProducto);
        $proveedores = consultarNodata(
            "SELECT idProveedor, nombre FROM proveedores WHERE activo = 1 ORDER BY nombre ASC"
        );
        $prod = consultar(
            [':id' => $idProducto],
            "SELECT nombre, precio, precioMayorista, precioCosto FROM productos WHERE idProducto = :id LIMIT 1"
        );
        echo json_encode([
            'ok'          => true,
            'precios'     => $preciosAsignados ?: [],
            'proveedores' => $proveedores ?: [],
            'producto'    => $prod[0] ?? null,
        ]);
    } catch (Throwable $e) {
        echo json_encode(['ok' => false, 'msg' => 'Error al cargar: ' . $e->getMessage()]);
    }
    exit();
}

if ($accion === 'guardar_costo') {
    try {
        $idProducto        = intval($_POST['idProducto'] ?? 0);
        $idProveedor       = intval($_POST['idProveedor'] ?? 0);
        $precio            = (float)($_POST['precio'] ?? 0);
        $precioUsd         = trim($_POST['precioUsd'] ?? '');
        $notas             = trim($_POST['notas'] ?? '');

        if ($idProducto <= 0 || $idProveedor <= 0 || $precio <= 0) {
            echo json_encode(['ok' => false, 'msg' => 'Datos incompletos']);
            exit();
        }

        setPrecioProveedor($idProducto, $idProveedor, $precio, $precioUsd === '' ? null : $precioUsd, $notas);
        echo json_encode(['ok' => true]);
    } catch (Throwable $e) {
        echo json_encode(['ok' => false, 'msg' => 'Error al guardar costo: ' . $e->getMessage()]);
    }
    exit();
}

if ($accion === 'borrar_costo') {
    $idPrecioProveedor = intval($_POST['idPrecioProveedor'] ?? 0);
    if ($idPrecioProveedor <= 0) {
        echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
        exit();
    }
    eliminarPrecioProveedor($idPrecioProveedor);
    echo json_encode(['ok' => true]);
    exit();
}

echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida']);
