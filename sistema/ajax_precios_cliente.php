<?php
ob_start();
include('includes.php');
ob_end_clean(); // descartar cualquier output accidental de includes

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
        $preciosAsignados = consultar(
            [':idProducto' => $idProducto],
            "SELECT ppc.idPrecioCliente, ppc.idCliente, ppc.precio, ppc.descuentoPct, ppc.notas,
                    c.nombre AS nombreCliente
             FROM producto_precio_cliente ppc
             JOIN clientes c ON c.idCliente = ppc.idCliente
             WHERE ppc.idProducto = :idProducto
             ORDER BY c.nombre ASC"
        );

        $clientes = consultarNodata(
            "SELECT idCliente, nombre FROM clientes WHERE COALESCE(activo, 1) = 1 ORDER BY nombre ASC"
        );

        $prod = consultar(
            [':id' => $idProducto],
            "SELECT nombre, precio, precioMayorista FROM productos WHERE idProducto = :id LIMIT 1"
        );

        echo json_encode([
            'ok'       => true,
            'precios'  => $preciosAsignados ?: [],
            'clientes' => $clientes ?: [],
            'producto' => $prod[0] ?? null,
        ]);
    } catch (Throwable $e) {
        echo json_encode(['ok' => false, 'msg' => 'Error al cargar: ' . $e->getMessage()]);
    }
    exit();
}

if ($accion === 'guardar') {
    $idProducto = (int)($_POST['idProducto'] ?? 0);
    $idCliente = (int)($_POST['idCliente'] ?? 0);
    $precio = $_POST['precio'] ?? null;
    $descuentoPct = (float)($_POST['descuentoPct'] ?? 0);
    $notas = trim($_POST['notas'] ?? '');

    if ($idProducto <= 0 || $idCliente <= 0) {
        echo json_encode(['ok' => false, 'msg' => 'Datos incompletos']);
        exit();
    }

    try {
        setPrecioCliente($idProducto, $idCliente, $precio, $descuentoPct, $notas);
        echo json_encode(['ok' => true]);
    } catch (Throwable $e) {
        echo json_encode(['ok' => false, 'msg' => 'Error al guardar: ' . $e->getMessage()]);
    }
    exit();
}

if ($accion === 'borrar') {
    $idPrecioCliente = (int)($_POST['idPrecioCliente'] ?? 0);
    if ($idPrecioCliente <= 0) {
        echo json_encode(['ok' => false, 'msg' => 'ID inválido']);
        exit();
    }

    try {
        eliminarPrecioCliente($idPrecioCliente);
        echo json_encode(['ok' => true]);
    } catch (Throwable $e) {
        echo json_encode(['ok' => false, 'msg' => 'Error al borrar: ' . $e->getMessage()]);
    }
    exit();
}

echo json_encode(['ok' => false, 'msg' => 'Acción no reconocida']);
